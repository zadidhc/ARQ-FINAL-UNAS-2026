<?php

namespace App\Http\Controllers;

use App\Models\Cuenta;
use App\Services\Almacen\LineasMovimiento;
use App\Services\Almacen\RegistrarTraslado;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Módulo de traslados de productos entre almacenes (REGISTRO TIPO_SESION = 30).
 */
class TrasladoController extends Controller
{
    public function index(Request $request): View
    {
        $linkOrigen = trim((string) ($request->query('cuenta_origen', $request->query('origen', ''))));
        $linkDestino = trim((string) ($request->query('cuenta_destino', $request->query('destino', ''))));

        return view('traslados.index', [
            'cuentaOrigen' => $linkOrigen,
            'cuentaDestino' => $linkDestino,
            'origenInfo' => $linkOrigen !== '' ? $this->obtenerDatosCuenta($linkOrigen) : null,
            'destinoInfo' => $linkDestino !== '' ? $this->obtenerDatosCuenta($linkDestino) : null,
            'fechaPorDefecto' => Carbon::today()->toDateString(),
        ]);
    }

    /** Resuelve almacén, descripción, unidad y stock para una cuenta recibida por parámetro. */
    public function consultarCuenta(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'cuenta' => ['required', 'string', 'max:'.Cuenta::LARGO_LINK],
        ]);

        $info = $this->obtenerDatosCuenta(trim($datos['cuenta']));

        if (! $info) {
            return response()->json([
                'message' => 'Cuenta no encontrada o no corresponde a un producto trasladable.',
            ], 404);
        }

        return response()->json($info);
    }

    public function store(Request $request, RegistrarTraslado $registrar): RedirectResponse|JsonResponse
    {
        $datos = $request->validate([
            'cuenta_origen' => ['required', 'string', 'max:'.Cuenta::LARGO_LINK],
            'cuenta_destino' => ['required', 'string', 'max:'.Cuenta::LARGO_LINK, 'different:cuenta_origen'],
            'cantidad_origen' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
            'cantidad_destino' => ['required', 'numeric', 'decimal:0,4', 'gt:0', 'max:999999'],
            'fecha' => ['nullable', 'date_format:Y-m-d'],
        ], [
            'cuenta_origen.required' => 'Ingresa la cuenta de origen.',
            'cuenta_destino.required' => 'Ingresa la cuenta de destino.',
            'cuenta_destino.different' => 'La cuenta destino debe ser distinta a la cuenta origen.',
            'cantidad_origen.gt' => 'La cantidad de origen debe ser mayor que cero.',
            'cantidad_destino.gt' => 'La cantidad de destino debe ser mayor que cero.',
            'cantidad_origen.decimal' => 'La cantidad admite hasta 4 decimales.',
            'cantidad_destino.decimal' => 'La cantidad admite hasta 4 decimales.',
        ]);

        $fecha = isset($datos['fecha']) ? Carbon::parse($datos['fecha']) : Carbon::today();
        $usuario = (string) $request->user()->username;

        try {
            $resultado = $registrar->ejecutar(
                $datos['cuenta_origen'],
                $datos['cuenta_destino'],
                $datos['cantidad_origen'],
                $datos['cantidad_destino'],
                $usuario,
                $fecha,
            );
        } catch (QueryException $e) {
            if (preg_match('/lock conflict|deadlock|update conflicts/i', $e->getMessage())) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'Otro usuario está modificando uno de los productos. Vuelve a intentarlo.',
                    ], 409);
                }

                return back()->withInput()->withErrors([
                    'cuenta_origen' => 'Otro usuario está modificando uno de los productos. Vuelve a intentarlo.',
                ]);
            }

            throw $e;
        }

        $url = route('registros.show', $resultado['dual']);

        if ($request->expectsJson()) {
            return response()->json($resultado + [
                'message' => sprintf('Traslado registrado correctamente (DUAL %d).', $resultado['dual']),
                'url' => $url,
            ], 201);
        }

        return redirect($url)->with('exito', sprintf('Traslado registrado correctamente (DUAL %d).', $resultado['dual']));
    }

    /**
     * @return array{link: string, almacen: string, detalle: string, unidad: string, stock: string}|null
     */
    private function obtenerDatosCuenta(string $link): ?array
    {
        if ($link === '' || mb_strlen($link) > Cuenta::LARGO_LINK) {
            return null;
        }

        $cuenta = Cuenta::query()
            ->select(['NOREG', 'LINK', 'ULINK', 'DETALLE', 'UNIDAD', 'CANTIDAD', 'ESPRODUCTO'])
            ->with('padre:NOREG,LINK,DETALLE')
            ->where('LINK', $link)
            ->where('ESPRODUCTO', Cuenta::TIPO_PRODUCTO)
            ->first();

        if (! $cuenta || Cuenta::where('ULINK', $link)->exists()) {
            return null;
        }

        return [
            'link' => trim((string) $cuenta->LINK),
            'almacen' => trim((string) ($cuenta->padre?->DETALLE ?? $cuenta->ULINK ?? '')),
            'detalle' => trim((string) $cuenta->DETALLE),
            'unidad' => trim((string) ($cuenta->UNIDAD ?? '')),
            'stock' => LineasMovimiento::texto((string) ($cuenta->CANTIDAD ?? '0')),
        ];
    }
}

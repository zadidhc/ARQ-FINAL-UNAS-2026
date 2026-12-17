<?php

namespace App\Http\Controllers;

use App\Services\Almacen\BuscadorProductos;
use App\Services\Almacen\RegistrarSalidaEntrada;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class MovimientoController extends Controller
{
    public function index(BuscadorProductos $buscador)
    {
        return view('movimientos.index', [
            'almacenes' => $buscador->almacenes(),
            'motivos' => config('movimientos.motivos'),
        ]);
    }

    public function buscar(Request $request, BuscadorProductos $buscador)
    {
        return response()->json($buscador->buscar((string) $request->query('q', ''), (string) $request->query('almacen', '')));
    }

    public function store(Request $request, RegistrarSalidaEntrada $servicio)
    {
        $datos = $request->validate([
            'direccion' => ['required', 'in:salida,entrada'],
            'motivo' => ['required', 'string', 'max:40'],
            'detalle' => ['nullable', 'string', 'max:100'],
            'doc' => ['nullable', 'string', 'max:20'],
            'fecha' => ['required', 'date'],
            'items' => ['required', 'array', 'min:1', 'max:'.config('inventario.max_productos', 100)],
            'items.*.producto' => ['required', 'integer'],
            'items.*.cantidad' => ['required', 'numeric', 'gt:0'],
        ]);

        $u = $request->user();
        $usuario = (string) ($u->username ?? $u->NICK ?? $u->nick ?? $u->name);

        try {
            $dual = $servicio->ejecutar($datos['direccion'], $datos['motivo'], $datos['detalle'] ?? null, $datos['doc'] ?? null,
                Carbon::parse($datos['fecha']), $datos['items'], $usuario);
        } catch (QueryException $e) {
            if (preg_match('/lock conflict|deadlock|update conflicts/i', $e->getMessage())) {
                return back()->withInput()->withErrors([
                    'items' => 'Otro usuario está modificando uno de los productos. Vuelve a intentarlo.',
                ]);
            }

            throw $e;
        }

        return redirect()->route('movimientos.index')->with('exito', "Movimiento registrado correctamente. DUAL $dual");
    }
}
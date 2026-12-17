<?php

namespace App\Http\Controllers;

use App\Services\Almacen\BuscadorProductos;
use App\Services\Almacen\RegistrarSalidaEntrada;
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
        $usuario = (string) ($u->nick ?? $u->name);

        $dual = $servicio->ejecutar($datos['direccion'], $datos['motivo'], $datos['detalle'] ?? null, $datos['doc'] ?? null,
            Carbon::parse($datos['fecha']), $datos['items'], $usuario);

        return redirect()->route('movimientos.index')->with('ok', "Registrado correctamente. DUAL $dual");
    }
}
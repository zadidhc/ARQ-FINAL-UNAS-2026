@extends('layouts.app')

@section('titulo', 'Traslados')

@section('contenido')
    <h1>Traslados entre almacenes</h1>
    <p class="suave">
        Registra tres filas en REGISTRO (TIPO_SESION = 30) dentro de una única transacción.
        <a href="{{ route('registros.index', ['sesion' => 30]) }}">Ver traslados registrados</a>
    </p>

    <form method="post" action="{{ route('traslados.store') }}" class="panel" id="form-traslados"
          data-consulta="{{ route('traslados.cuenta') }}">
        @csrf

        <h2>Origen</h2>
        <div class="filtros">
            <label>Almacén Origen
                <input type="text" id="almacen-origen" value="{{ $origenInfo['almacen'] ?? '' }}" readonly
                       placeholder="Se completa al verificar la cuenta">
            </label>
        </div>

        <div class="filtros">
            <label>Cuenta Origen
                <input type="text" name="cuenta_origen" id="cuenta_origen"
                       value="{{ old('cuenta_origen', $cuentaOrigen) }}"
                       maxlength="32" required placeholder="Ej. 2080100000053">
            </label>
            <button type="button" class="boton secundario" id="btn-verificar-origen" title="Verificar cuenta origen">✓ Verificar</button>
        </div>

        <div class="filtros">
            <label>Producto Origen
                <input type="text" id="producto-origen" value="{{ $origenInfo['detalle'] ?? '' }}" readonly
                       placeholder="Nombre del producto origen">
            </label>
            <label>Cantidad Origen (<span id="unidad-origen">{{ $origenInfo['unidad'] ?? 'UND' }}</span>)
                <input type="number" name="cantidad_origen" id="cantidad_origen"
                       value="{{ old('cantidad_origen') }}"
                       min="0.0001" step="any" inputmode="decimal" required>
            </label>
        </div>
        <p class="suave" id="stock-origen-info">
            @if ($origenInfo)
                Stock actual: {{ $origenInfo['stock'] }} {{ $origenInfo['unidad'] }}
            @endif
        </p>

        <h2>Destino</h2>
        <div class="filtros">
            <label>Almacén Destino
                <input type="text" id="almacen-destino" value="{{ $destinoInfo['almacen'] ?? '' }}" readonly
                       placeholder="Se completa al verificar la cuenta">
            </label>
        </div>

        <div class="filtros">
            <label>Cuenta Destino
                <input type="text" name="cuenta_destino" id="cuenta_destino"
                       value="{{ old('cuenta_destino', $cuentaDestino) }}"
                       maxlength="32" required placeholder="Ej. 2080100000054">
            </label>
            <button type="button" class="boton secundario" id="btn-verificar-destino" title="Verificar cuenta destino">✓ Verificar</button>
        </div>

        <div class="filtros">
            <label>Producto Destino
                <input type="text" id="producto-destino" value="{{ $destinoInfo['detalle'] ?? '' }}" readonly
                       placeholder="Nombre del producto destino">
            </label>
            <label>Cantidad Destino (<span id="unidad-destino">{{ $destinoInfo['unidad'] ?? 'UND' }}</span>)
                <input type="number" name="cantidad_destino" id="cantidad_destino"
                       value="{{ old('cantidad_destino') }}"
                       min="0.0001" step="any" inputmode="decimal" required>
            </label>
        </div>
        <p class="suave" id="stock-destino-info">
            @if ($destinoInfo)
                Stock actual: {{ $destinoInfo['stock'] }} {{ $destinoInfo['unidad'] }}
            @endif
        </p>

        <div class="filtros">
            <label>Fecha
                <input type="date" name="fecha" id="fecha" value="{{ old('fecha', $fechaPorDefecto) }}" required>
            </label>
        </div>

        <p class="errores" id="error-consulta" hidden></p>

        <div class="acciones">
            <button type="submit" class="boton">Trasladar</button>
            <a class="boton secundario" href="{{ route('traslados.index') }}">Limpiar</a>
            <a class="boton secundario" href="{{ route('estado') }}">Cerrar</a>
        </div>
    </form>

    <script>
    (() => {
        const form = document.getElementById('form-traslados');
        const urlConsulta = form.dataset.consulta;
        const errorBox = document.getElementById('error-consulta');

        async function consultar(lado) {
            const input = document.getElementById(`cuenta_${lado}`);
            const almacen = document.getElementById(`almacen-${lado}`);
            const producto = document.getElementById(`producto-${lado}`);
            const unidad = document.getElementById(`unidad-${lado}`);
            const stockInfo = document.getElementById(`stock-${lado}-info`);
            const cuenta = input.value.trim();

            errorBox.hidden = true;
            if (!cuenta) return;

            try {
                const r = await fetch(`${urlConsulta}?cuenta=${encodeURIComponent(cuenta)}`, {
                    headers: { Accept: 'application/json' },
                });
                const datos = await r.json().catch(() => ({}));

                if (!r.ok) {
                    almacen.value = '';
                    producto.value = '';
                    unidad.textContent = 'UND';
                    stockInfo.textContent = '';
                    errorBox.textContent = datos.message || `No se encontró la cuenta ${cuenta}.`;
                    errorBox.hidden = false;
                    return;
                }

                almacen.value = datos.almacen || '';
                producto.value = datos.detalle || '';
                unidad.textContent = datos.unidad || 'UND';
                stockInfo.textContent = `Stock actual: ${datos.stock} ${datos.unidad || ''}`;
            } catch {
                errorBox.textContent = 'No se pudo consultar la cuenta.';
                errorBox.hidden = false;
            }
        }

        document.getElementById('btn-verificar-origen').addEventListener('click', () => consultar('origen'));
        document.getElementById('btn-verificar-destino').addEventListener('click', () => consultar('destino'));
        document.getElementById('cuenta_origen').addEventListener('change', () => consultar('origen'));
        document.getElementById('cuenta_destino').addEventListener('change', () => consultar('destino'));
    })();
    </script>
@endsection

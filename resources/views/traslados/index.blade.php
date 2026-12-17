@extends('layouts.app')

@section('titulo', 'Traslados')

@section('contenido')
    <style>
        .trasl { max-width: 56rem; margin: 0 auto; }
        .trasl-cabecera { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: .5rem 1rem; margin-bottom: 1rem; }
        .trasl-cabecera h1 { margin: 0; }
        .trasl-subtitulo { margin: .25rem 0 0; font-size: .9rem; }

        .trasl-bloque { background: var(--panel); border: 1px solid var(--borde); border-radius: .6rem; padding: 1rem 1.1rem; margin-bottom: 1rem; }
        .trasl-bloque-titulo { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: .5rem; margin: 0 0 .85rem; padding-bottom: .5rem; border-bottom: 1px solid var(--borde); }
        .trasl-bloque-titulo h2 { margin: 0; font-size: 1.05rem; }
        .trasl-stock-chip { font-size: .82rem; font-weight: 600; color: var(--suave); background: var(--fondo); border: 1px solid var(--borde); border-radius: 999px; padding: .15rem .6rem; white-space: nowrap; }

        .trasl-grid { display: grid; grid-template-columns: minmax(0, 1fr); gap: .85rem 1rem; }
        @media (min-width: 640px) {
            .trasl-grid.dos { grid-template-columns: repeat(2, minmax(0, 1fr)); }
        }
        .trasl-campo { min-width: 0; }
        .trasl-campo label { display: block; font-size: .82rem; font-weight: 600; color: var(--suave); margin-bottom: .3rem; line-height: 1.25; }
        .trasl-campo input { width: 100%; max-width: 100%; box-sizing: border-box; font: inherit; font-size: .95rem; padding: .5rem .65rem; border: 1px solid var(--borde); border-radius: .4rem; background: var(--panel); color: var(--texto); min-height: 2.6rem; }
        .trasl-campo input[readonly] { background: var(--fondo); cursor: default; }

        .trasl-cuenta-fila { display: flex; flex-wrap: wrap; gap: .5rem; align-items: stretch; margin-bottom: .85rem; }
        .trasl-cuenta-fila .trasl-campo { flex: 1 1 15rem; }
        .trasl-cuenta-btns { display: flex; flex-wrap: wrap; gap: .5rem; align-items: flex-end; }
        .trasl-cuenta-btns .boton { min-height: 2.6rem; white-space: nowrap; padding: .5rem .85rem; font-size: .9rem; }
        @media (max-width: 480px) {
            .trasl-cuenta-btns { width: 100%; }
            .trasl-cuenta-btns .boton { flex: 1 1 0; text-align: center; }
        }

        .trasl-cant-wrap { display: flex; align-items: center; gap: .5rem; }
        .trasl-cant-wrap input { flex: 1 1 auto; min-width: 0; text-align: right; font-variant-numeric: tabular-nums; }
        .trasl-unidad { font-weight: 700; font-size: .9rem; color: var(--texto); background: var(--fondo); border: 1px solid var(--borde); border-radius: .4rem; padding: .48rem .65rem; white-space: nowrap; min-height: 2.6rem; display: inline-flex; align-items: center; }
        .trasl-unidad[hidden] { display: none; }

        .trasl-buscador { background: var(--fondo); border: 1px solid var(--borde); border-radius: .5rem; padding: .75rem; margin-bottom: .85rem; }
        .trasl-buscador-barra { display: flex; flex-wrap: wrap; gap: .5rem; }
        .trasl-buscador-barra input { flex: 1 1 12rem; min-width: 0; font: inherit; font-size: .95rem; padding: .45rem .65rem; border: 1px solid var(--borde); border-radius: .4rem; background: var(--panel); color: var(--texto); min-height: 2.5rem; }
        .trasl-buscador-barra .boton { min-height: 2.5rem; white-space: nowrap; padding: .45rem .8rem; font-size: .9rem; }
        .trasl-resultados { margin-top: .5rem; border: 1px solid var(--borde); border-radius: .4rem; background: var(--panel); max-height: 15rem; overflow-y: auto; }
        .trasl-res-item { display: block; width: 100%; text-align: left; background: transparent; color: var(--texto); border: 0; border-bottom: 1px solid var(--borde); padding: .55rem .7rem; cursor: pointer; font: inherit; }
        .trasl-res-item:last-child { border-bottom: 0; }
        .trasl-res-item:hover, .trasl-res-item:focus { background: var(--fondo); outline: none; }
        .trasl-res-titulo { font-weight: 600; font-size: .92rem; }
        .trasl-res-meta { font-size: .8rem; color: var(--suave); margin-top: .15rem; display: flex; flex-wrap: wrap; gap: .25rem .75rem; }

        .trasl-cierre { display: flex; flex-wrap: wrap; align-items: flex-end; justify-content: space-between; gap: 1rem; }
        .trasl-cierre .trasl-campo { flex: 0 1 14rem; }
        .trasl-cierre .trasl-acciones { display: flex; flex-wrap: wrap; gap: .5rem; margin-top: 0; }
        .trasl-cierre .trasl-acciones .boton { min-height: 2.6rem; display: inline-flex; align-items: center; justify-content: center; white-space: nowrap; }
        @media (max-width: 520px) {
            .trasl-cierre { flex-direction: column; align-items: stretch; }
            .trasl-cierre .trasl-campo { flex: 1 1 auto; }
            .trasl-cierre .trasl-acciones .boton { flex: 1 1 auto; }
        }
    </style>

    @php
        $tieneBuscador = \Illuminate\Support\Facades\Route::has('productos.buscar');
        $unidadOrigen = trim((string) ($origenInfo['unidad'] ?? ''));
        $unidadDestino = trim((string) ($destinoInfo['unidad'] ?? ''));
        $stockOrigenTexto = $origenInfo
            ? trim($origenInfo['stock'].($unidadOrigen !== '' ? ' '.$unidadOrigen : ''))
            : '';
        $stockDestinoTexto = $destinoInfo
            ? trim($destinoInfo['stock'].($unidadDestino !== '' ? ' '.$unidadDestino : ''))
            : '';
    @endphp

    <div class="trasl">
        <div class="trasl-cabecera">
            <div>
                <h1>Traslados entre almacenes</h1>
                <p class="suave trasl-subtitulo">
                    Registra tres filas en REGISTRO (TIPO_SESION = 30) dentro de una única transacción.
                </p>
            </div>
            <a href="{{ route('registros.index', ['sesion' => 30]) }}">Ver traslados registrados</a>
        </div>

        <form method="post" action="{{ route('traslados.store') }}" id="form-traslados"
              data-consulta="{{ route('traslados.cuenta') }}"
              data-buscar="{{ $tieneBuscador ? route('productos.buscar') : '' }}">
            @csrf

            <section class="trasl-bloque" aria-labelledby="titulo-origen">
                <div class="trasl-bloque-titulo">
                    <h2 id="titulo-origen">Origen</h2>
                    <span class="trasl-stock-chip" id="stock-origen-chip" @if ($stockOrigenTexto === '') hidden @endif>
                        @if ($stockOrigenTexto !== '')
                            Stock: {{ $stockOrigenTexto }}
                        @endif
                    </span>
                </div>

                <div class="trasl-cuenta-fila">
                    <div class="trasl-campo">
                        <label for="cuenta_origen">Cuenta Origen</label>
                        <input type="text" name="cuenta_origen" id="cuenta_origen"
                               value="{{ old('cuenta_origen', $cuentaOrigen) }}"
                               maxlength="32" required autocomplete="off" placeholder="Ej. 2080100000053">
                    </div>
                    <div class="trasl-cuenta-btns">
                        <button type="button" class="boton secundario" id="btn-verificar-origen">✓ Verificar</button>
                        @if ($tieneBuscador)
                            <button type="button" class="boton secundario" id="btn-buscar-origen">Buscar producto</button>
                        @endif
                    </div>
                </div>

                @if ($tieneBuscador)
                    <div class="trasl-buscador" id="panel-buscar-origen" hidden>
                        <div class="trasl-buscador-barra">
                            <input type="search" id="q-origen" placeholder="Buscar producto origen (ej. ajinomen;gallina)"
                                   autocomplete="off" aria-label="Buscar producto origen">
                            <button type="button" class="boton" id="ejecutar-buscar-origen">Buscar</button>
                            <button type="button" class="boton secundario" id="cerrar-buscar-origen">Cerrar</button>
                        </div>
                        <div class="trasl-resultados" id="resultados-origen" hidden></div>
                    </div>
                @endif

                <div class="trasl-grid dos">
                    <div class="trasl-campo">
                        <label for="producto-origen">Producto Origen</label>
                        <input type="text" id="producto-origen" value="{{ $origenInfo['detalle'] ?? '' }}" readonly
                               placeholder="Se completa al seleccionar o verificar">
                    </div>

                    <div class="trasl-campo">
                        <label for="almacen-origen">Almacén Origen</label>
                        <input type="text" id="almacen-origen" value="{{ $origenInfo['almacen'] ?? '' }}" readonly
                               placeholder="Se completa al verificar la cuenta">
                    </div>

                    <div class="trasl-campo">
                        <label for="stock-origen">Stock actual</label>
                        <input type="text" id="stock-origen" value="{{ $stockOrigenTexto }}" readonly
                               placeholder="—">
                    </div>

                    <div class="trasl-campo">
                        <label for="cantidad_origen">Cantidad Origen</label>
                        <div class="trasl-cant-wrap">
                            <input type="number" name="cantidad_origen" id="cantidad_origen"
                                   value="{{ old('cantidad_origen') }}"
                                   min="0.0001" step="any" inputmode="decimal" required placeholder="0">
                            <span class="trasl-unidad" id="unidad-origen" @if ($unidadOrigen === '') hidden @endif>{{ $unidadOrigen }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <section class="trasl-bloque" aria-labelledby="titulo-destino">
                <div class="trasl-bloque-titulo">
                    <h2 id="titulo-destino">Destino</h2>
                    <span class="trasl-stock-chip" id="stock-destino-chip" @if ($stockDestinoTexto === '') hidden @endif>
                        @if ($stockDestinoTexto !== '')
                            Stock: {{ $stockDestinoTexto }}
                        @endif
                    </span>
                </div>

                <div class="trasl-cuenta-fila">
                    <div class="trasl-campo">
                        <label for="cuenta_destino">Cuenta Destino</label>
                        <input type="text" name="cuenta_destino" id="cuenta_destino"
                               value="{{ old('cuenta_destino', $cuentaDestino) }}"
                               maxlength="32" required autocomplete="off" placeholder="Ej. 2080100000054">
                    </div>
                    <div class="trasl-cuenta-btns">
                        <button type="button" class="boton secundario" id="btn-verificar-destino">✓ Verificar</button>
                        @if ($tieneBuscador)
                            <button type="button" class="boton secundario" id="btn-buscar-destino">Buscar producto</button>
                        @endif
                    </div>
                </div>

                @if ($tieneBuscador)
                    <div class="trasl-buscador" id="panel-buscar-destino" hidden>
                        <div class="trasl-buscador-barra">
                            <input type="search" id="q-destino" placeholder="Buscar producto destino (ej. ajinomen;picante)"
                                   autocomplete="off" aria-label="Buscar producto destino">
                            <button type="button" class="boton" id="ejecutar-buscar-destino">Buscar</button>
                            <button type="button" class="boton secundario" id="cerrar-buscar-destino">Cerrar</button>
                        </div>
                        <div class="trasl-resultados" id="resultados-destino" hidden></div>
                    </div>
                @endif

                <div class="trasl-grid dos">
                    <div class="trasl-campo">
                        <label for="producto-destino">Producto Destino</label>
                        <input type="text" id="producto-destino" value="{{ $destinoInfo['detalle'] ?? '' }}" readonly
                               placeholder="Se completa al seleccionar o verificar">
                    </div>

                    <div class="trasl-campo">
                        <label for="almacen-destino">Almacén Destino</label>
                        <input type="text" id="almacen-destino" value="{{ $destinoInfo['almacen'] ?? '' }}" readonly
                               placeholder="Se completa al verificar la cuenta">
                    </div>

                    <div class="trasl-campo">
                        <label for="cantidad_destino">Cantidad Destino</label>
                        <div class="trasl-cant-wrap">
                            <input type="number" name="cantidad_destino" id="cantidad_destino"
                                   value="{{ old('cantidad_destino') }}"
                                   min="0.0001" step="any" inputmode="decimal" required placeholder="0">
                            <span class="trasl-unidad" id="unidad-destino" @if ($unidadDestino === '') hidden @endif>{{ $unidadDestino }}</span>
                        </div>
                    </div>
                </div>
            </section>

            <div class="panel errores" id="error-consulta" hidden></div>

            <section class="trasl-bloque">
                <div class="trasl-cierre">
                    <div class="trasl-campo">
                        <label for="fecha">Fecha</label>
                        <input type="date" name="fecha" id="fecha" value="{{ old('fecha', $fechaPorDefecto) }}" required>
                    </div>

                    <div class="trasl-acciones">
                        <button type="submit" class="boton">Trasladar</button>
                        <a class="boton secundario" href="{{ route('traslados.index') }}">Limpiar</a>
                        <a class="boton secundario" href="{{ route('estado') }}">Cerrar</a>
                    </div>
                </div>
            </section>
        </form>
    </div>

    <script>
    (() => {
        const form = document.getElementById('form-traslados');
        const urlConsulta = form.dataset.consulta;
        const urlBuscar = form.dataset.buscar;
        const errorBox = document.getElementById('error-consulta');

        function mostrarError(texto) {
            errorBox.textContent = texto;
            errorBox.hidden = !texto;
        }

        function actualizarUnidad(lado, unidad) {
            const el = document.getElementById(`unidad-${lado}`);
            const valor = (unidad || '').trim();
            el.textContent = valor;
            el.hidden = valor === '';
        }

        function actualizarStock(lado, stock, unidad) {
            const u = (unidad || '').trim();
            const texto = stock !== undefined && stock !== null && stock !== ''
                ? `${stock}${u !== '' ? ' ' + u : ''}`
                : '';

            const chip = document.getElementById(`stock-${lado}-chip`);
            if (chip) {
                chip.textContent = texto !== '' ? `Stock: ${texto}` : '';
                chip.hidden = texto === '';
            }

            const inputStock = document.getElementById(`stock-${lado}`);
            if (inputStock) {
                inputStock.value = texto;
            }
        }

        function limpiarInfo(lado) {
            document.getElementById(`almacen-${lado}`).value = '';
            document.getElementById(`producto-${lado}`).value = '';
            actualizarUnidad(lado, '');
            actualizarStock(lado, '', '');
        }

        async function consultar(lado) {
            const input = document.getElementById(`cuenta_${lado}`);
            const cuenta = input.value.trim();

            mostrarError('');
            if (!cuenta) {
                limpiarInfo(lado);
                return;
            }

            try {
                const r = await fetch(`${urlConsulta}?cuenta=${encodeURIComponent(cuenta)}`, {
                    headers: { Accept: 'application/json' },
                });
                const datos = await r.json().catch(() => ({}));

                if (!r.ok) {
                    limpiarInfo(lado);
                    mostrarError(datos.message || `No se encontró la cuenta ${cuenta}.`);
                    return;
                }

                document.getElementById(`cuenta_${lado}`).value = datos.link || cuenta;
                document.getElementById(`almacen-${lado}`).value = datos.almacen || '';
                document.getElementById(`producto-${lado}`).value = datos.detalle || '';
                actualizarUnidad(lado, datos.unidad || '');
                actualizarStock(lado, datos.stock, datos.unidad || '');
            } catch {
                mostrarError('No se pudo consultar la cuenta.');
            }
        }

        function configurarBuscador(lado) {
            if (!urlBuscar) return;
            const btnAbrir = document.getElementById(`btn-buscar-${lado}`);
            const panel = document.getElementById(`panel-buscar-${lado}`);
            const qInput = document.getElementById(`q-${lado}`);
            const btnEjecutar = document.getElementById(`ejecutar-buscar-${lado}`);
            const btnCerrar = document.getElementById(`cerrar-buscar-${lado}`);
            const resultados = document.getElementById(`resultados-${lado}`);
            if (!btnAbrir || !panel || !qInput || !resultados) return;

            async function ejecutarBusqueda() {
                const q = qInput.value.trim();
                if (!q) {
                    qInput.focus();
                    return;
                }
                mostrarError('');
                resultados.hidden = false;
                resultados.innerHTML = '<div class="vacio" style="padding:.75rem">Buscando...</div>';

                try {
                    const r = await fetch(`${urlBuscar}?q=${encodeURIComponent(q)}`, {
                        headers: { Accept: 'application/json' },
                    });
                    if (!r.ok) {
                        resultados.innerHTML = '<div class="vacio" style="padding:.75rem">No se pudo buscar productos.</div>';
                        return;
                    }
                    const lista = await r.json();
                    resultados.innerHTML = '';

                    if (!Array.isArray(lista) || !lista.length) {
                        resultados.innerHTML = '<div class="vacio" style="padding:.75rem">Sin resultados.</div>';
                        return;
                    }

                    lista.forEach(p => {
                        if (!p.link) return;
                        const btn = document.createElement('button');
                        btn.type = 'button';
                        btn.className = 'trasl-res-item';

                        const titulo = document.createElement('div');
                        titulo.className = 'trasl-res-titulo';
                        titulo.textContent = p.descripcion || p.link;

                        const meta = document.createElement('div');
                        meta.className = 'trasl-res-meta';
                        const unidad = (p.unidad || '').trim();
                        const partes = [
                            `Cuenta: ${p.link}`,
                            `Stock: ${p.stock}${unidad ? ' ' + unidad : ''}`,
                        ];
                        if (p.codigo) partes.push(`Cód: ${p.codigo}`);
                        meta.textContent = partes.join(' · ');

                        btn.append(titulo, meta);
                        btn.addEventListener('click', () => {
                            document.getElementById(`cuenta_${lado}`).value = p.link;
                            document.getElementById(`producto-${lado}`).value = p.descripcion || '';
                            actualizarUnidad(lado, unidad);
                            actualizarStock(lado, p.stock, unidad);
                            panel.hidden = true;
                            resultados.hidden = true;
                            consultar(lado);
                            document.getElementById(`cantidad_${lado}`).focus();
                        });
                        resultados.appendChild(btn);
                    });
                } catch {
                    resultados.innerHTML = '<div class="vacio" style="padding:.75rem">Error de conexión al buscar.</div>';
                }
            }

            btnAbrir.addEventListener('click', () => {
                panel.hidden = !panel.hidden;
                if (!panel.hidden) qInput.focus();
            });
            btnCerrar.addEventListener('click', () => {
                panel.hidden = true;
                resultados.hidden = true;
            });
            btnEjecutar.addEventListener('click', ejecutarBusqueda);
            qInput.addEventListener('keydown', e => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    ejecutarBusqueda();
                }
            });
        }

        document.getElementById('btn-verificar-origen').addEventListener('click', () => consultar('origen'));
        document.getElementById('btn-verificar-destino').addEventListener('click', () => consultar('destino'));
        document.getElementById('cuenta_origen').addEventListener('change', () => consultar('origen'));
        document.getElementById('cuenta_destino').addEventListener('change', () => consultar('destino'));

        configurarBuscador('origen');
        configurarBuscador('destino');

        // Si hubo old() tras error de validación, completa la ficha informativa de las cuentas cargadas.
        if (document.getElementById('cuenta_origen').value.trim() && !document.getElementById('producto-origen').value) {
            consultar('origen');
        }
        if (document.getElementById('cuenta_destino').value.trim() && !document.getElementById('producto-destino').value) {
            consultar('destino');
        }
    })();
    </script>
@endsection

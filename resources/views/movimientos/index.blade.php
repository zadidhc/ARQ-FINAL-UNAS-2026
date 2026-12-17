@extends('layouts.app')

@section('titulo', 'Entradas y salidas')

@section('contenido')
<style>
 .mov{max-width:960px;margin:0 auto}
 .mov h1{font-size:1.25rem;margin:0 0 12px}
 .mov h2{font-size:1rem;margin:16px 0 8px}
 .mov .grid{display:grid;grid-template-columns:minmax(0,1fr);gap:10px;margin:10px 0}
 @media(min-width:700px){.mov .grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
 .mov .grid>div{min-width:0}
 .mov label{display:block;font-size:.85rem;font-weight:600;margin-bottom:4px;color:var(--suave)}
 .mov input,.mov select,.mov button{width:100%;max-width:100%;min-height:44px;box-sizing:border-box;padding:8px 10px;font-size:1rem;border:1px solid var(--borde);border-radius:6px;background:var(--panel);color:var(--texto)}
 .mov button{cursor:pointer;background:var(--primario);color:#fff;border:0;font-weight:600}
 .mov button.sec{background:transparent;color:var(--texto);border:1px solid var(--borde)}
 .mov button.rojo{background:var(--err);color:#fff;min-height:36px;padding:4px 10px;font-size:.85rem;width:auto}
 .mov .tabs{display:flex;gap:8px;margin-bottom:10px}
 .mov .tabs button{flex:1 1 0;background:var(--fondo);color:var(--texto);border:1px solid var(--borde)}
 .mov .tabs button.on{background:var(--primario);color:#fff;border-color:var(--primario)}
 .mov .tabla{width:100%;max-width:100%;overflow-x:auto;-webkit-overflow-scrolling:touch;margin-top:10px;border:1px solid var(--borde);border-radius:6px;background:var(--panel)}
 .mov table{width:100%;border-collapse:collapse;font-size:.9rem}
 .mov th,.mov td{padding:8px;border-bottom:1px solid var(--borde);text-align:left;vertical-align:middle}
 .mov .num{text-align:right;white-space:nowrap}
 .mov .resultado{margin-top:8px;border:1px solid var(--borde);border-radius:6px;background:var(--panel);max-height:260px;overflow:auto}
 .mov .res-item{display:block;width:100%;text-align:left;background:transparent;color:var(--texto);border:0;border-bottom:1px solid var(--borde);border-radius:0;padding:10px;font-weight:400;min-height:44px;white-space:normal;word-break:break-word}
 .mov .res-item:last-child{border-bottom:0}
 .mov .res-item:hover,.mov .res-item:focus{background:var(--fondo)}
 .mov .res-meta{display:flex;flex-wrap:wrap;gap:6px 12px;font-size:.82rem;color:var(--suave);margin-top:2px}
 .mov .total{font-weight:700;text-align:right;margin:12px 0;font-size:1.05rem}
 .mov .acciones-form{display:grid;grid-template-columns:minmax(0,1fr);gap:8px;margin-top:10px}
 @media(min-width:520px){.mov .acciones-form{grid-template-columns:1fr 2fr}}
 .mov .vacio-tabla{padding:14px;text-align:center;color:var(--suave);font-size:.9rem}
</style>

<div class="mov">
 <h1>Entradas y salidas de productos</h1>

 <form method="POST" action="{{ route('movimientos.store') }}" id="frm">
  @csrf
  <input type="hidden" name="direccion" id="direccion" value="{{ old('direccion', 'salida') }}">

  <div class="tabs">
   <button type="button" data-dir="salida">Salida</button>
   <button type="button" data-dir="entrada">Entrada</button>
  </div>

  <div class="grid">
   <div>
    <label for="doc">Nº Doc</label>
    <input type="text" name="doc" id="doc" maxlength="20" value="{{ old('doc') }}" placeholder="123456">
   </div>
   <div>
    <label for="fecha">Fecha</label>
    <input type="date" name="fecha" id="fecha" value="{{ old('fecha', now()->toDateString()) }}" required>
   </div>
   <div>
    <label for="turno">Turno</label>
    <select id="turno" disabled><option>Mañana (0)</option></select>
   </div>
   <div>
    <label for="motivo">Detalle Mov.</label>
    <select name="motivo" id="motivo" required></select>
   </div>
   <div style="grid-column:1 / -1">
    <label for="detalle">Detalle (texto libre)</label>
    <input type="text" name="detalle" id="detalle" maxlength="100" value="{{ old('detalle') }}" placeholder="POR CONTEO EN PRODUCTOS">
   </div>
  </div>

  <h2>Buscador de producto</h2>
  <div class="grid">
   <div>
    <label for="almacen">Almacén / Sucursal</label>
    <select id="almacen">
     @foreach($almacenes as $a)
      <option value="{{ $a['link'] }}">{{ $a['link'] }} {{ $a['nombre'] }}</option>
     @endforeach
    </select>
   </div>
   <div>
    <label for="q">Buscar (términos separados por ;)</label>
    <input type="search" id="q" placeholder="ajinomen;gallina" autocomplete="off">
   </div>
  </div>
  <button type="button" id="btnBuscar">Buscar</button>
  <div class="resultado" id="resultado" hidden></div>

  <div class="grid">
   <div>
    <label for="elegido">Producto elegido</label>
    <input type="text" id="elegido" readonly placeholder="Selecciona un producto del buscador">
   </div>
   <div>
    <label for="cantidad">Cantidad</label>
    <input type="number" id="cantidad" step="any" min="0.0001" inputmode="decimal" placeholder="0">
   </div>
  </div>
  <button type="button" id="btnAgregar">Agregar</button>

  <div class="tabla">
   <table>
    <thead>
     <tr>
      <th>Producto</th>
      <th class="num">Cant.</th>
      <th class="num">Costo</th>
      <th class="num">Sub_Total</th>
      <th></th>
     </tr>
    </thead>
    <tbody id="filas"></tbody>
   </table>
   <div class="vacio-tabla" id="sinFilas">Agrega uno o más productos al documento.</div>
  </div>

  <div id="ocultos"></div>
  <div class="total">Total en Documento: <span id="total">0.00</span></div>

  <div class="acciones-form">
   <button type="button" class="sec" id="btnLimpiar">Borrar Todo</button>
   <button type="submit">Registrar</button>
  </div>
 </form>
</div>

<script>
(function () {
 const motivos = @json($motivos);
 const urlBuscar = @json(route('productos.buscar'));
 const motivoInicial = @json(old('motivo'));
 const items = [];
 let elegido = null;
 const $ = id => document.getElementById(id);

 function pintarDir(mantenerMotivo) {
  const d = $('direccion').value;
  document.querySelectorAll('[data-dir]').forEach(b => b.classList.toggle('on', b.dataset.dir === d));
  const sel = $('motivo');
  const previo = mantenerMotivo ? motivoInicial : sel.value;
  sel.innerHTML = '';
  Object.keys(motivos[d] || {}).forEach(k => {
   const o = document.createElement('option');
   o.value = k;
   o.textContent = k;
   if (previo && k === previo) o.selected = true;
   sel.appendChild(o);
  });
 }

 document.querySelectorAll('[data-dir]').forEach(b => {
  b.addEventListener('click', () => {
   $('direccion').value = b.dataset.dir;
   pintarDir(false);
  });
 });

 async function buscar() {
  const q = $('q').value.trim();
  if (!q) { $('q').focus(); return; }
  const c = $('resultado');
  c.hidden = false;
  c.innerHTML = '<div class="vacio-tabla">Buscando...</div>';
  try {
   const r = await fetch(urlBuscar + '?q=' + encodeURIComponent(q) + '&almacen=' + encodeURIComponent($('almacen').value), {
    headers: { 'Accept': 'application/json' }
   });
   if (!r.ok) { c.innerHTML = '<div class="vacio-tabla">Error al buscar productos.</div>'; return; }
   const datos = await r.json();
   c.innerHTML = '';
   if (!datos.length) {
    c.innerHTML = '<div class="vacio-tabla">Sin resultados.</div>';
    return;
   }
   datos.forEach(p => {
    const b = document.createElement('button');
    b.type = 'button';
    b.className = 'res-item';

    const titulo = document.createElement('div');
    titulo.style.fontWeight = '600';
    titulo.textContent = p.descripcion;

    const meta = document.createElement('div');
    meta.className = 'res-meta';
    const puTxt = p.pu !== null && p.pu !== '' ? 'PU: ' + p.pu : 'PC: ' + p.pc;
    meta.textContent = puTxt + ' · Stock: ' + p.stock + ' ' + p.unidad + (p.codigo ? ' · Cód: ' + p.codigo : '');

    b.appendChild(titulo);
    b.appendChild(meta);
    b.addEventListener('click', () => {
     elegido = p;
     $('elegido').value = p.descripcion + ' (' + p.unidad + ', stock ' + p.stock + ')';
     c.hidden = true;
     $('cantidad').focus();
    });
    c.appendChild(b);
   });
  } catch {
   c.innerHTML = '<div class="vacio-tabla">Error de conexión al buscar.</div>';
  }
 }

 $('btnBuscar').addEventListener('click', buscar);
 $('q').addEventListener('keydown', e => {
  if (e.key === 'Enter') { e.preventDefault(); buscar(); }
 });

 function agregarItem() {
  const cant = parseFloat($('cantidad').value);
  if (!elegido || !(cant > 0)) {
   alert('Elija un producto y una cantidad mayor que 0.');
   return;
  }
  const ya = items.find(i => i.noreg === elegido.noreg);
  if (ya) {
   ya.cantidad = Number((ya.cantidad + cant).toFixed(6));
  } else {
   items.push({
    noreg: elegido.noreg,
    descripcion: elegido.descripcion,
    pc: parseFloat(elegido.pc) || 0,
    cantidad: Number(cant.toFixed(6))
   });
  }
  elegido = null;
  $('elegido').value = '';
  $('cantidad').value = '';
  pintar();
 }

 $('btnAgregar').addEventListener('click', agregarItem);
 $('cantidad').addEventListener('keydown', e => {
  if (e.key === 'Enter') { e.preventDefault(); agregarItem(); }
 });

 $('btnLimpiar').addEventListener('click', () => {
  items.length = 0;
  elegido = null;
  $('elegido').value = '';
  $('cantidad').value = '';
  pintar();
 });

 function celda(tr, texto, clase) {
  const td = document.createElement('td');
  td.textContent = texto;
  if (clase) td.className = clase;
  tr.appendChild(td);
  return td;
 }

 function pintar() {
  const tb = $('filas');
  tb.innerHTML = '';
  $('ocultos').innerHTML = '';
  $('sinFilas').hidden = items.length > 0;
  let total = 0;
  items.forEach((it, i) => {
   const sub = it.cantidad * it.pc;
   total += sub;
   const tr = document.createElement('tr');
   celda(tr, it.descripcion);
   celda(tr, String(it.cantidad), 'num');
   celda(tr, it.pc.toFixed(4), 'num');
   celda(tr, sub.toFixed(4), 'num');

   const td = document.createElement('td');
   const b = document.createElement('button');
   b.type = 'button';
   b.className = 'rojo';
   b.textContent = 'Eliminar';
   b.addEventListener('click', () => { items.splice(i, 1); pintar(); });
   td.appendChild(b);
   tr.appendChild(td);
   tb.appendChild(tr);

   [['producto', it.noreg], ['cantidad', it.cantidad]].forEach(([k, v]) => {
    const h = document.createElement('input');
    h.type = 'hidden';
    h.name = 'items[' + i + '][' + k + ']';
    h.value = v;
    $('ocultos').appendChild(h);
   });
  });
  $('total').textContent = total.toFixed(4);
 }

 $('frm').addEventListener('submit', e => {
  if (!items.length) {
   e.preventDefault();
   alert('Agregue al menos un producto.');
  }
 });

 pintarDir(true);
 pintar();
})();
</script>
@endsection

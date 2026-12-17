@extends('layouts.app')

@section('content')
<style>
 .mov{max-width:960px;margin:0 auto;padding:12px}
 .mov h1{font-size:1.25rem;margin:0 0 12px}
 .mov .grid{display:grid;grid-template-columns:1fr;gap:10px;margin:10px 0}
 @media(min-width:700px){.mov .grid{grid-template-columns:1fr 1fr}}
 .mov label{display:block;font-size:.85rem;font-weight:600;margin-bottom:3px}
 .mov input,.mov select,.mov button{width:100%;box-sizing:border-box;padding:10px;font-size:1rem;border:1px solid #bbb;border-radius:6px}
 .mov button{cursor:pointer;background:#1f6feb;color:#fff;border:0}
 .mov button.rojo{background:#c0392b;padding:6px}
 .mov .tabs{display:flex;gap:8px}.mov .tabs button{background:#e5e7eb;color:#111}.mov .tabs button.on{background:#1f6feb;color:#fff}
 .mov .tabla{overflow-x:auto;margin-top:10px}.mov table{width:100%;border-collapse:collapse;font-size:.9rem}
 .mov th,.mov td{padding:6px;border-bottom:1px solid #ddd;text-align:left}.mov .num{text-align:right}
 .mov .ok{background:#d1fae5;color:#065f46;padding:10px;border-radius:6px;margin-bottom:10px}
 .mov .err{background:#fee2e2;color:#7f1d1d;padding:10px;border-radius:6px;margin-bottom:10px}
 .mov .resultado{max-height:240px;overflow:auto;border:1px solid #ddd;border-radius:6px;margin-top:8px}
 .mov .resultado button{display:block;text-align:left;background:#fff;color:#111;border:0;border-bottom:1px solid #eee;border-radius:0}
 .mov .total{font-weight:700;text-align:right;margin:10px 0}
</style>
<div class="mov">
 <h1>Entradas y salidas de productos</h1>
 @if(session('ok'))<div class="ok">{{ session('ok') }}</div>@endif
 @if($errors->any())<div class="err"><ul>@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div>@endif

 <form method="POST" action="{{ route('movimientos.store') }}" id="frm">
  @csrf
  <input type="hidden" name="direccion" id="direccion" value="{{ old('direccion','salida') }}">
  <div class="tabs">
   <button type="button" data-dir="salida">Salida</button>
   <button type="button" data-dir="entrada">Entrada</button>
  </div>
  <div class="grid">
   <div><label>Fecha</label><input type="date" name="fecha" value="{{ old('fecha', now()->toDateString()) }}" required></div>
   <div><label>Turno</label><select disabled><option>Mañana</option></select></div>
   <div><label>Detalle Mov.</label><select name="motivo" id="motivo"></select></div>
   <div><label>Detalle (texto libre)</label><input type="text" name="detalle" maxlength="100" value="{{ old('detalle') }}" placeholder="POR CONTEO EN PRODUCTOS"></div>
   <div><label>Nº Doc</label><input type="text" name="doc" maxlength="20" value="{{ old('doc') }}"></div>
  </div>

  <h2 style="font-size:1rem">Producto</h2>
  <div class="grid">
   <div><label>Almacén / Sucursal</label>
    <select id="almacen">@foreach($almacenes as $a)<option value="{{ $a['link'] }}">{{ $a['link'] }} {{ $a['nombre'] }}</option>@endforeach</select></div>
   <div><label>Buscar (separa con ;)</label><input type="text" id="q" placeholder="ajinomen;gallina" autocomplete="off"></div>
  </div>
  <button type="button" id="btnBuscar">Buscar</button>
  <div class="resultado" id="resultado" hidden></div>

  <div class="grid">
   <div><label>Producto elegido</label><input type="text" id="elegido" readonly></div>
   <div><label>Cantidad</label><input type="number" id="cantidad" step="any" min="0" inputmode="decimal"></div>
  </div>
  <button type="button" id="btnAgregar">Agregar</button>

  <div class="tabla">
   <table><thead><tr><th>Producto</th><th class="num">Cant.</th><th class="num">PU</th><th class="num">Sub_Total</th><th></th></tr></thead>
   <tbody id="filas"></tbody></table>
  </div>
  <div id="ocultos"></div>
  <div class="total">Total en Documento: <span id="total">0.00</span></div>
  <button type="submit">Registrar</button>
 </form>
</div>

<script>
(function () {
 const motivos = @json($motivos);
 const urlBuscar = @json(route('productos.buscar'));
 const items = [];
 let elegido = null;
 const $ = id => document.getElementById(id);

 function pintarDir() {
  const d = $('direccion').value;
  document.querySelectorAll('[data-dir]').forEach(b => b.classList.toggle('on', b.dataset.dir === d));
  const sel = $('motivo'); sel.innerHTML = '';
  Object.keys(motivos[d]).forEach(k => { const o = document.createElement('option'); o.value = k; o.textContent = k; sel.appendChild(o); });
 }
 document.querySelectorAll('[data-dir]').forEach(b => b.addEventListener('click', () => { $('direccion').value = b.dataset.dir; pintarDir(); }));

 async function buscar() {
  const q = $('q').value.trim(); if (!q) return;
  const r = await fetch(urlBuscar + '?q=' + encodeURIComponent(q) + '&almacen=' + encodeURIComponent($('almacen').value), { headers: { 'Accept': 'application/json' } });
  const datos = await r.json();
  const c = $('resultado'); c.hidden = false; c.innerHTML = '';
  if (!datos.length) { c.textContent = 'Sin resultados.'; return; }
  datos.forEach(p => {
   const b = document.createElement('button'); b.type = 'button';
   b.textContent = p.descripcion + ' | PC ' + p.pc + (p.pu ? ' | PU ' + p.pu : '') + ' | Stock ' + p.stock + ' ' + p.unidad;
   b.addEventListener('click', () => { elegido = p; $('elegido').value = p.descripcion; c.hidden = true; $('cantidad').focus(); });
   c.appendChild(b);
  });
 }
 $('btnBuscar').addEventListener('click', buscar);
 $('q').addEventListener('keydown', e => { if (e.key === 'Enter') { e.preventDefault(); buscar(); } });

 $('btnAgregar').addEventListener('click', () => {
  const cant = parseFloat($('cantidad').value);
  if (!elegido || !(cant > 0)) { alert('Elija un producto y una cantidad mayor que 0.'); return; }
  const ya = items.find(i => i.noreg === elegido.noreg);
  if (ya) { ya.cantidad += cant; } else { items.push({ noreg: elegido.noreg, descripcion: elegido.descripcion, pc: parseFloat(elegido.pc) || 0, cantidad: cant }); }
  elegido = null; $('elegido').value = ''; $('cantidad').value = ''; pintar();
 });

 function celda(tr, texto, clase) { const td = document.createElement('td'); td.textContent = texto; if (clase) td.className = clase; tr.appendChild(td); return td; }

 function pintar() {
  const tb = $('filas'); tb.innerHTML = ''; $('ocultos').innerHTML = '';
  let total = 0;
  items.forEach((it, i) => {
   const sub = it.cantidad * it.pc; total += sub;
   const tr = document.createElement('tr');
   celda(tr, it.descripcion); celda(tr, String(it.cantidad), 'num'); celda(tr, it.pc.toFixed(2), 'num'); celda(tr, sub.toFixed(2), 'num');
   const td = document.createElement('td'); const b = document.createElement('button'); b.type = 'button'; b.className = 'rojo'; b.textContent = 'Eliminar';
   b.addEventListener('click', () => { items.splice(i, 1); pintar(); }); td.appendChild(b); tr.appendChild(td); tb.appendChild(tr);
   [['producto', it.noreg], ['cantidad', it.cantidad]].forEach(([k, v]) => {
    const h = document.createElement('input'); h.type = 'hidden'; h.name = 'items[' + i + '][' + k + ']'; h.value = v; $('ocultos').appendChild(h);
   });
  });
  $('total').textContent = total.toFixed(2);
 }

 $('frm').addEventListener('submit', e => { if (!items.length) { e.preventDefault(); alert('Agregue al menos un producto.'); } });
 pintarDir(); pintar();
})();
</script>
@endsection
<?php
require 'config/conexion.php'; requerir_login();
// Guardado de la venta (JSON). Precios, descuento y stock se validan SIEMPRE en el servidor.
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $items = $in['items'] ?? [];
    try {
        if (!$items) throw new Exception('El carrito está vacío.');
        $pago = ($in['pago'] ?? '') === 'fiado' ? 'fiado' : 'contado';
        $cliente = trim($in['cliente'] ?? '');
        if ($pago === 'fiado' && $cliente === '') throw new Exception('Escribe el nombre del cliente para el fiado.');
        $ahora = date('Y-m-d H:i:s');
        $pdo->beginTransaction();
        $pdo->prepare("INSERT INTO ventas (fecha,subtotal,descuento,tipo_pago,total,costo_total,estado) VALUES (?,0,0,?,0,0,'activa')")->execute([$ahora, $pago]);
        $vid = (int)$pdo->lastInsertId(); $subtotal = 0; $costo = 0;
        $ins = $pdo->prepare('INSERT INTO detalle_venta (venta_id,producto_id,nombre_producto,tipo_venta,cantidad,precio_venta,precio_compra,subtotal) VALUES (?,?,?,?,?,?,?,?)');
        $pedido = [];
        foreach ($items as $it) {
            $k = (int)$it['id'] . '|' . ($it['tipo'] === 'paquete' ? 'paquete' : 'unidad');
            $pedido[$k] = ($pedido[$k] ?? 0) + max(0, (int)$it['cant']);
        }
        foreach ($pedido as $k => $cant) {
            [$pid, $tipo] = explode('|', $k);
            $p = $pdo->prepare('SELECT * FROM productos WHERE id=? FOR UPDATE'); $p->execute([$pid]); $p = $p->fetch();
            if (!$p || $cant < 1) throw new Exception('Producto no válido en el carrito.');
            if ($tipo === 'paquete' && $p['presentacion'] !== 'Paquete') throw new Exception("«{$p['nombre']}» no se vende por paquete.");
            $col = $tipo === 'paquete' ? 'stock_paquetes' : 'stock_unidades';
            if ($cant > $p[$col]) throw new Exception("Stock insuficiente de «{$p['nombre']}»: quedan {$p[$col]} " . ($tipo === 'paquete' ? 'paquete(s)' : 'unidad(es)') . '.');
            $pv = $tipo === 'paquete' ? $p['precio_venta'] : $p['precio_venta_unidad'];
            $pc = $tipo === 'paquete' ? $p['precio_compra'] : $p['precio_compra'] / $p['unidades_por_paquete'];
            $sub = round($cant * $pv, 2);
            $ins->execute([$vid, $p['id'], $p['nombre'], $tipo, $cant, $pv, $pc, $sub]); // precios congelados
            $pdo->prepare("UPDATE productos SET $col=$col-? WHERE id=?")->execute([$cant, $p['id']]);
            $subtotal += $sub; $costo += $cant * $pc;
        }
        $subtotal = round($subtotal, 2);
        $val = max(0, (float)($in['desc_valor'] ?? 0));
        $desc = ($in['desc_tipo'] ?? '') === 'porcentaje' ? round($subtotal * min(100, $val) / 100, 2) : min($subtotal, round($val, 2));
        $total = round($subtotal - $desc, 2);
        $pdo->prepare('UPDATE ventas SET subtotal=?, descuento=?, total=?, costo_total=? WHERE id=?')->execute([$subtotal, $desc, $total, round($costo, 2), $vid]);
        if ($pago === 'fiado')
            $pdo->prepare("INSERT INTO fiados (venta_id,cliente,telefono,monto,pagado,estado,fecha) VALUES (?,?,?,?,0,'pendiente',?)")
                ->execute([$vid, mb_substr($cliente, 0, 100), mb_substr(trim($in['telefono'] ?? ''), 0, 30), $total, $ahora]);
        $pdo->commit();
        actualizar_reportes($pdo, date('Y-m-d'));
        echo json_encode(['ok' => true, 'id' => $vid, 'total' => number_format($total, 2), 'fiado' => $pago === 'fiado']);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        echo json_encode(['ok' => false, 'msg' => $e->getMessage()]);
    }
    exit;
}
$titulo = 'Nueva Venta';
require 'includes/header.php';
$cats = $pdo->query('SELECT * FROM categorias ORDER BY id')->fetchAll();
$prods = $pdo->query('SELECT p.id,p.nombre,p.categoria_id,c.nombre categoria,p.presentacion,p.unidades_por_paquete upp,p.precio_venta pv,p.precio_venta_unidad pvu,p.stock_paquetes sp,p.stock_unidades su FROM productos p JOIN categorias c ON c.id=p.categoria_id ORDER BY p.nombre')->fetchAll();
?>
<div class="pos"><section>
  <div class="tools"><input class="grow" id="q" placeholder="Buscar mientras escribes..." autofocus>
  <select id="fc"><option value="">Todas las categorías</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
  <div class="pgrid" id="grid"></div>
</section>
<aside class="panel cart"><h2><i class="bi bi-cart3"></i> Carrito</h2><div id="lines"><p class="empty">Agrega productos para empezar.</p></div>
<div class="fgrid" style="margin:12px 0">
  <div><label>Descuento</label><select id="dt"><option value="monto">En S/</option><option value="porcentaje">En %</option></select></div>
  <div><label>Valor</label><input type="number" id="dv" min="0" step="0.01" value="0"></div>
  <div class="full"><label>Forma de pago</label><select id="pg"><option value="contado">Contado</option><option value="fiado">Fiado (a crédito)</option></select></div>
  <div class="full hide" id="fcl"><label>Cliente</label><input id="cn" placeholder="Nombre del cliente" maxlength="100"><input id="ct" placeholder="Teléfono (opcional)" maxlength="30" style="margin-top:6px"></div>
</div>
<div class="tl"><span>Subtotal</span><span id="sub">S/ 0.00</span></div>
<div class="tl"><span>Descuento</span><span id="dsc">- S/ 0.00</span></div>
<div class="total"><span>Total</span><span id="tot">S/ 0.00</span></div>
<button class="btn pink" id="cobrar" style="width:100%;justify-content:center" disabled><i class="bi bi-check2-circle"></i> Cobrar</button></aside></div>
<?php include 'includes/footer.php'; ?>
<script>
const P = <?= json_encode($prods, JSON_NUMERIC_CHECK) ?>;
const cart = {};
const $ = s => document.querySelector(s), S = n => 'S/ ' + Number(n).toFixed(2), R = n => Math.round(n * 100) / 100;
const byId = id => P.find(p => p.id === id);
const maxOf = (p, t) => t === 'paquete' ? p.sp : p.su;
const priceOf = (p, t) => t === 'paquete' ? p.pv : p.pvu;
const nom = t => t === 'paquete' ? 'paquete(s)' : 'unidad(es)';

function render() {
  const q = $('#q').value.toLowerCase().trim(), c = $('#fc').value;
  const list = P.filter(p => p.nombre.toLowerCase().includes(q) && (!c || p.categoria_id == c));
  $('#grid').innerHTML = list.map(p => {
    const paq = p.presentacion === 'Paquete';
    return `<div class="pcard"><h3>${p.nombre}</h3><div class="meta">${p.categoria}</div>
    <div>${paq ? `<span class="badge ${p.sp ? 'ok' : 'low'}">${p.sp} paq. · ${S(p.pv)}</span> ` : ''}<span class="badge ${p.su ? 'ok' : 'low'}">${p.su} u. · ${S(p.pvu)}</span></div>
    <div class="row">${paq ? `<button class="btn teal" onclick="add(${p.id},'paquete')" ${p.sp ? '' : 'disabled'}>+ Paquete</button>` : ''}
    <button class="btn pink" onclick="add(${p.id},'unidad')" ${p.su ? '' : 'disabled'}>+ Unidad</button></div></div>`;
  }).join('') || '<p class="empty">Sin resultados.</p>';
}
function alerta(p, t, max) {
  Swal.fire({icon: 'warning', title: 'Stock insuficiente', text: `De «${p.nombre}» solo hay ${max} ${nom(t)} disponibles.`, confirmButtonColor: '#ff4d8d'});
}
function add(id, t) {
  const p = byId(id), k = id + '|' + t, cur = cart[k]?.cant || 0;
  if (cur + 1 > maxOf(p, t)) return alerta(p, t, maxOf(p, t));
  cart[k] = {id, tipo: t, cant: cur + 1}; draw();
}
function setQty(k, v) {
  const it = cart[k], p = byId(it.id); v = parseInt(v) || 0;
  if (v < 1) delete cart[k];
  else if (v > maxOf(p, it.tipo)) { alerta(p, it.tipo, maxOf(p, it.tipo)); it.cant = maxOf(p, it.tipo); }
  else it.cant = v;
  draw();
}
function totales() {
  let sub = 0;
  Object.values(cart).forEach(it => sub += it.cant * priceOf(byId(it.id), it.tipo));
  sub = R(sub);
  const v = Math.max(0, parseFloat($('#dv').value) || 0);
  const desc = $('#dt').value === 'porcentaje' ? R(sub * Math.min(100, v) / 100) : Math.min(sub, R(v));
  return {sub, desc, tot: R(sub - desc)};
}
function draw() {
  const ks = Object.keys(cart);
  $('#lines').innerHTML = ks.map(k => {
    const it = cart[k], p = byId(it.id), sub = it.cant * priceOf(p, it.tipo);
    return `<div class="line"><div><b>${p.nombre}</b><br><small>${it.tipo === 'paquete' ? 'Paquete' : 'Unidad'} · ${S(priceOf(p, it.tipo))}</small></div>
    <div style="text-align:right"><b>${S(sub)}</b></div>
    <input type="number" min="0" value="${it.cant}" onchange="setQty('${k}',this.value)"><button class="btn red sm" onclick="setQty('${k}',0)"><i class="bi bi-trash3-fill"></i></button></div>`;
  }).join('') || '<p class="empty">Agrega productos para empezar.</p>';
  const t = totales();
  $('#sub').textContent = S(t.sub); $('#dsc').textContent = '- ' + S(t.desc); $('#tot').textContent = S(t.tot);
  $('#cobrar').disabled = !ks.length;
}
$('#q').oninput = render; $('#fc').onchange = render;
$('#dt').onchange = $('#dv').oninput = draw;
$('#pg').onchange = () => $('#fcl').classList.toggle('hide', $('#pg').value !== 'fiado');
$('#cobrar').onclick = async () => {
  const fiado = $('#pg').value === 'fiado';
  if (fiado && !$('#cn').value.trim()) return Swal.fire({icon: 'warning', title: 'Falta el cliente', text: 'Escribe el nombre del cliente para registrar el fiado.', confirmButtonColor: '#ff4d8d'});
  const t = totales();
  const r = await Swal.fire({title: fiado ? '¿Registrar venta fiada?' : '¿Confirmar venta?', text: 'Total: ' + S(t.tot), icon: 'question', showCancelButton: true, confirmButtonText: 'Cobrar', cancelButtonText: 'Volver', confirmButtonColor: '#ff4d8d'});
  if (!r.isConfirmed) return;
  const body = {items: Object.values(cart).map(i => ({id: i.id, tipo: i.tipo, cant: i.cant})), desc_tipo: $('#dt').value, desc_valor: $('#dv').value, pago: $('#pg').value, cliente: $('#cn').value, telefono: $('#ct').value};
  const res = await fetch('nueva_venta.php', {method: 'POST', headers: {'Content-Type': 'application/json'}, body: JSON.stringify(body)}).then(r => r.json());
  if (res.ok) Swal.fire({icon: 'success', title: 'Venta #' + res.id + ' registrada', text: 'Total S/ ' + res.total + (res.fiado ? ' (queda por cobrar)' : ''), confirmButtonColor: '#16a34a'}).then(() => location.reload());
  else Swal.fire({icon: 'error', title: 'No se pudo cobrar', text: res.msg, confirmButtonColor: '#e5484d'});
};
render();
</script>

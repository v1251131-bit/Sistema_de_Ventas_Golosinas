<?php
require 'config/conexion.php'; requerir_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['accion'] ?? ''; $ahora = date('Y-m-d H:i:s');
    try {
        if ($a === 'guardar') {
            $id = (int)($_POST['id'] ?? 0);
            $nombre = trim($_POST['nombre'] ?? ''); $cat = (int)($_POST['categoria_id'] ?? 0);
            if ($id) {
                // CORRECCIÓN: al editar, el select de presentación está deshabilitado y NO se envía.
                // La presentación se lee de la base de datos para no convertir paquetes en unidades.
                $q = $pdo->prepare('SELECT presentacion FROM productos WHERE id=?'); $q->execute([$id]);
                $pres = $q->fetchColumn();
                if (!$pres) throw new Exception('El producto ya no existe.');
            } else {
                $pres = ($_POST['presentacion'] ?? '') === 'Paquete' ? 'Paquete' : 'Unidad';
            }
            $upp = $pres === 'Paquete' ? max(2, (int)($_POST['unidades_por_paquete'] ?? 0)) : 1;
            $pc = (float)($_POST['precio_compra'] ?? 0); $pv = (float)($_POST['precio_venta'] ?? 0);
            $pvu = $pres === 'Paquete'
                ? (($_POST['precio_venta_unidad'] ?? '') !== '' ? (float)$_POST['precio_venta_unidad'] : round($pv / $upp, 2))
                : $pv;
            $min = max(0, (int)($_POST['stock_minimo'] ?? 5));
            // precio_compra debe ser > 0: con 0 todo el precio de venta contaría como ganancia
            if ($nombre === '' || $cat < 1 || $pc <= 0 || $pv <= 0) throw new Exception('Revisa los datos: los precios de compra y venta deben ser mayores a 0.');
            if ($id) {
                $pdo->prepare('UPDATE productos SET nombre=?,categoria_id=?,unidades_por_paquete=?,precio_compra=?,precio_venta=?,precio_venta_unidad=?,stock_minimo=? WHERE id=?')
                    ->execute([$nombre, $cat, $upp, $pc, $pv, $pvu, $min, $id]);
                flash('success', 'Producto actualizado.');
            } else {
                $stock = max(0, (int)($_POST['stock'] ?? 0));
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO productos (nombre,categoria_id,presentacion,unidades_por_paquete,precio_compra,precio_venta,precio_venta_unidad,stock_paquetes,stock_unidades,stock_minimo) VALUES (?,?,?,?,?,?,?,?,?,?)')
                    ->execute([$nombre, $cat, $pres, $upp, $pc, $pv, $pvu, $pres === 'Paquete' ? $stock : 0, $pres === 'Unidad' ? $stock : 0, $min]);
                $pid = $pdo->lastInsertId();
                if ($stock > 0)
                    $pdo->prepare("INSERT INTO compras (producto_id,nombre_producto,tipo,cantidad,costo_unitario,total,motivo,fecha) VALUES (?,?,?,?,?,?,'inicial',?)")
                        ->execute([$pid, $nombre, strtolower($pres), $stock, $pc, $stock * $pc, $ahora]);
                $pdo->commit();
                flash('success', 'Producto registrado.');
            }
        } elseif ($a === 'reponer') {
            $p = $pdo->prepare('SELECT * FROM productos WHERE id=?'); $p->execute([(int)$_POST['id']]); $p = $p->fetch();
            $cant = (int)($_POST['cantidad'] ?? 0);
            if (!$p || $cant < 1) throw new Exception('Indica una cantidad válida.');
            $tipo = ($_POST['tipo'] ?? '') === 'paquete' && $p['presentacion'] === 'Paquete' ? 'paquete' : 'unidad';
            $costo = $tipo === 'paquete' ? $p['precio_compra'] : $p['precio_compra'] / $p['unidades_por_paquete'];
            $col = $tipo === 'paquete' ? 'stock_paquetes' : 'stock_unidades';
            $pdo->beginTransaction();
            $pdo->prepare("UPDATE productos SET $col=$col+? WHERE id=?")->execute([$cant, $p['id']]);
            $pdo->prepare("INSERT INTO compras (producto_id,nombre_producto,tipo,cantidad,costo_unitario,total,motivo,fecha) VALUES (?,?,?,?,?,?,'reposicion',?)")
                ->execute([$p['id'], $p['nombre'], $tipo, $cant, $costo, round($cant * $costo, 2), $ahora]);
            $pdo->commit();
            flash('success', "Se agregaron $cant $tipo(s) a {$p['nombre']}. Registrado en egresos.");
        } elseif ($a === 'abrir') {
            $cant = (int)($_POST['cantidad'] ?? 0);
            $p = $pdo->prepare('SELECT * FROM productos WHERE id=?'); $p->execute([(int)$_POST['id']]); $p = $p->fetch();
            if (!$p || $p['presentacion'] !== 'Paquete' || $cant < 1 || $cant > $p['stock_paquetes']) throw new Exception('No hay suficientes paquetes para abrir.');
            $pdo->prepare('UPDATE productos SET stock_paquetes=stock_paquetes-?, stock_unidades=stock_unidades+? WHERE id=?')
                ->execute([$cant, $cant * $p['unidades_por_paquete'], $p['id']]);
            flash('success', "Se abrieron $cant paquete(s): +" . ($cant * $p['unidades_por_paquete']) . ' unidades.');
        } elseif ($a === 'eliminar') {
            $pdo->prepare('DELETE FROM productos WHERE id=?')->execute([(int)$_POST['id']]);
            flash('success', 'Producto eliminado.');
        }
    } catch (Exception $ex) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', $ex->getMessage()); }
    header('Location: productos.php'); exit;
}
$titulo = 'Productos e Inventario';
require 'includes/header.php';
$cats = $pdo->query('SELECT * FROM categorias ORDER BY id')->fetchAll();
$prods = $pdo->query('SELECT p.*, c.nombre categoria, (' . stock_bajo_sql() . ') bajo FROM productos p JOIN categorias c ON c.id=p.categoria_id ORDER BY p.nombre')->fetchAll();
?>
<div class="tools">
  <input class="grow" id="q" placeholder="Buscar producto...">
  <select id="fc"><option value="">Todas las categorías</option><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select>
  <button class="btn teal" id="nuevo" data-open="m-prod"><i class="bi bi-plus-circle-fill"></i> Nuevo producto</button>
</div>
<div class="panel tw"><table><thead><tr><th>Producto</th><th>Presentación</th><th>Compra</th><th>Venta</th><th>Stock</th><th>Acciones</th></tr></thead><tbody id="tb">
<?php foreach ($prods as $p): $paq = $p['presentacion'] === 'Paquete'; ?>
<tr data-n="<?= e(mb_strtolower($p['nombre'])) ?>" data-c="<?= $p['categoria_id'] ?>">
 <td><b><?= e($p['nombre']) ?></b><br><span class="badge"><?= e($p['categoria']) ?></span></td>
 <td><?= $p['presentacion'] ?><?= $paq ? '<br><small>' . $p['unidades_por_paquete'] . ' u. por paquete</small>' : '' ?></td>
 <td><?= money($p['precio_compra']) ?></td>
 <td><?= money($p['precio_venta']) ?><?= $paq ? '<br><small>unidad: ' . money($p['precio_venta_unidad']) . '</small>' : '' ?></td>
 <td><?php if ($paq): ?><b><?= $p['stock_paquetes'] ?></b> paq. · <?php endif; ?><b><?= $p['stock_unidades'] ?></b> u.
   <?= $p['bajo'] ? '<br><span class="badge low"><i class="bi bi-exclamation-triangle-fill"></i> Stock bajo</span>' : '' ?></td>
 <td><div class="acts">
  <button class="btn green sm" data-rep='<?= e(json_encode(['id' => $p['id'], 'nombre' => $p['nombre'], 'paq' => $paq])) ?>'><i class="bi bi-plus-lg"></i> Stock</button>
  <?php if ($paq): ?><button class="btn amber sm" data-abrir='<?= e(json_encode(['id' => $p['id'], 'nombre' => $p['nombre'], 'max' => $p['stock_paquetes']])) ?>'><i class="bi bi-box2-open"></i> Abrir</button><?php endif; ?>
  <button class="btn sm" data-edit='<?= e(json_encode($p)) ?>'><i class="bi bi-pencil-fill"></i></button>
  <form method="post" data-confirm="¿Eliminar «<?= e($p['nombre']) ?>»?" data-text="Las ventas ya registradas se conservan." data-btn="Sí, eliminar"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $p['id'] ?>"><button class="btn red sm"><i class="bi bi-trash3-fill"></i></button></form>
 </div></td></tr>
<?php endforeach; if (!$prods) echo '<tr><td colspan="6" class="empty">Registra tu primer producto con «Nuevo producto».</td></tr>'; ?>
</tbody></table></div>

<div class="modal" id="m-prod"><form class="box" method="post"><h2 id="t-prod">Nuevo producto</h2>
<input type="hidden" name="accion" value="guardar"><input type="hidden" name="id" value="0">
<div class="fgrid">
 <div class="full"><label>Nombre</label><input name="nombre" required></div>
 <div class="full"><label>Categoría</label><select name="categoria_id" required><?php foreach ($cats as $c): ?><option value="<?= $c['id'] ?>"><?= e($c['nombre']) ?></option><?php endforeach; ?></select></div>
 <div><label>Presentación</label><select name="presentacion"><option>Unidad</option><option>Paquete</option></select></div>
 <div class="paq"><label>Unidades por paquete</label><input type="number" name="unidades_por_paquete" min="2" value="12"></div>
 <div><label id="l-pc">Precio compra (S/)</label><input type="number" step="0.01" min="0.01" name="precio_compra" required></div>
 <div><label id="l-pv">Precio venta (S/)</label><input type="number" step="0.01" min="0.01" name="precio_venta" required></div>
 <div class="paq"><label>Precio venta por unidad suelta</label><input type="number" step="0.01" min="0" name="precio_venta_unidad" placeholder="Auto"></div>
 <div class="solo-nuevo"><label>Stock inicial</label><input type="number" name="stock" min="0" value="0"></div>
 <div><label>Aviso de stock mínimo</label><input type="number" name="stock_minimo" min="0" value="5"></div>
</div><div class="acts" style="margin-top:16px"><button class="btn teal">Guardar</button><button type="button" class="btn ghost" data-close>Cancelar</button></div></form></div>

<div class="modal" id="m-rep"><form class="box" method="post"><h2>Agregar stock</h2><p id="n-rep" style="margin-top:0"></p>
<input type="hidden" name="accion" value="reponer"><input type="hidden" name="id">
<div class="fgrid"><div><label>Cantidad</label><input type="number" name="cantidad" min="1" value="1" required></div>
<div id="tipo-rep"><label>Como</label><select name="tipo"><option value="paquete">Paquetes</option><option value="unidad">Unidades</option></select></div></div>
<p style="color:var(--muted);font-size:.85rem">Se registrará como egreso según el precio de compra.</p>
<div class="acts"><button class="btn green">Agregar</button><button type="button" class="btn ghost" data-close>Cancelar</button></div></form></div>

<div class="modal" id="m-abrir"><form class="box" method="post"><h2>Abrir paquetes</h2><p id="n-abrir" style="margin-top:0"></p>
<input type="hidden" name="accion" value="abrir"><input type="hidden" name="id">
<label>Paquetes a abrir</label><input type="number" name="cantidad" min="1" value="1" required style="width:100%">
<div class="acts" style="margin-top:16px"><button class="btn amber">Convertir a unidades</button><button type="button" class="btn ghost" data-close>Cancelar</button></div></form></div>
<?php include 'includes/footer.php'; ?>
<script>
const $ = s => document.querySelector(s), M = id => document.getElementById(id);
function filtrar() {
  const q = $('#q').value.toLowerCase().trim(), c = $('#fc').value;
  document.querySelectorAll('#tb tr[data-n]').forEach(r => r.classList.toggle('hide', !(r.dataset.n.includes(q) && (!c || r.dataset.c === c))));
}
$('#q').oninput = filtrar; $('#fc').onchange = filtrar;
const f = $('#m-prod form');
function togglePaq() {
  const p = f.presentacion.value === 'Paquete';
  // Los campos de paquete ocultos se deshabilitan: así no bloquean el envío (p. ej. unidades=1 en productos por unidad)
  f.querySelectorAll('.paq').forEach(x => { x.classList.toggle('hide', !p); x.querySelectorAll('input').forEach(i => i.disabled = !p); });
  $('#l-pc').textContent = p ? 'Precio compra por paquete (S/)' : 'Precio compra (S/)';
  $('#l-pv').textContent = p ? 'Precio venta por paquete (S/)' : 'Precio venta (S/)';
}
f.presentacion.onchange = togglePaq;
$('#nuevo').onclick = () => { f.reset(); f.id.value = 0; $('#t-prod').textContent = 'Nuevo producto'; f.presentacion.disabled = false; f.querySelector('.solo-nuevo').classList.remove('hide'); togglePaq(); };
document.addEventListener('click', ev => {
  const b = ev.target.closest('button'); if (!b) return;
  if (b.dataset.edit) {
    const p = JSON.parse(b.dataset.edit); f.reset();
    ['id','nombre','categoria_id','presentacion','unidades_por_paquete','precio_compra','precio_venta','precio_venta_unidad','stock_minimo'].forEach(k => f[k].value = p[k]);
    f.presentacion.disabled = true; f.querySelector('.solo-nuevo').classList.add('hide');
    $('#t-prod').textContent = 'Editar producto'; togglePaq(); M('m-prod').classList.add('open');
  }
  if (b.dataset.rep) {
    const p = JSON.parse(b.dataset.rep), m = $('#m-rep form'); m.id.value = p.id; $('#n-rep').textContent = p.nombre;
    $('#tipo-rep').classList.toggle('hide', !p.paq); m.tipo.value = p.paq ? 'paquete' : 'unidad'; M('m-rep').classList.add('open');
  }
  if (b.dataset.abrir) {
    const p = JSON.parse(b.dataset.abrir), m = $('#m-abrir form'); m.id.value = p.id; m.cantidad.max = p.max;
    $('#n-abrir').textContent = p.nombre + ' — paquetes disponibles: ' + p.max; M('m-abrir').classList.add('open');
  }
});
togglePaq();
</script>

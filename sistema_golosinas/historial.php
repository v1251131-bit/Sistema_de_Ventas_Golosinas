<?php
require 'config/conexion.php'; requerir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id = (int)($_POST['id'] ?? 0);
    try {
        if (!es_admin()) throw new Exception('Solo el administrador puede anular ventas.');
        $pdo->beginTransaction();
        $v = $pdo->prepare('SELECT * FROM ventas WHERE id=? FOR UPDATE'); $v->execute([$id]); $v = $v->fetch();
        if (!$v || $v['estado'] !== 'activa') throw new Exception('Esa venta no se puede anular.');
        $f = $pdo->prepare('SELECT * FROM fiados WHERE venta_id=? FOR UPDATE'); $f->execute([$id]); $f = $f->fetch();
        if ($f && (float)$f['pagado'] > 0) throw new Exception('Esta venta fiada ya tiene abonos registrados, no se puede anular.');
        $det = $pdo->prepare('SELECT * FROM detalle_venta WHERE venta_id=?'); $det->execute([$id]);
        foreach ($det->fetchAll() as $d) {
            if (!$d['producto_id']) continue; // producto eliminado: no hay stock al cual devolver
            $col = $d['tipo_venta'] === 'paquete' ? 'stock_paquetes' : 'stock_unidades';
            $pdo->prepare("UPDATE productos SET $col=$col+? WHERE id=?")->execute([$d['cantidad'], $d['producto_id']]);
        }
        if ($f) $pdo->prepare("UPDATE fiados SET estado='anulado' WHERE id=?")->execute([$f['id']]);
        $pdo->prepare("UPDATE ventas SET estado='anulada', fecha_anulacion=? WHERE id=?")->execute([date('Y-m-d H:i:s'), $id]);
        $pdo->commit();
        actualizar_reportes($pdo, $v['fecha']);
        flash('success', "Venta #$id anulada y stock devuelto.");
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', $e->getMessage()); }
    header('Location: historial.php'); exit;
}
$titulo = 'Historial de Ventas';
require 'includes/header.php';
$ventas = $pdo->query('SELECT * FROM ventas ORDER BY fecha DESC LIMIT 200')->fetchAll();
$det = $pdo->query('SELECT * FROM detalle_venta WHERE venta_id IN (SELECT id FROM (SELECT id FROM ventas ORDER BY fecha DESC LIMIT 200) x)')->fetchAll();
$por = []; foreach ($det as $d) $por[$d['venta_id']][] = $d;
?>
<?php foreach ($ventas as $v): $an = $v['estado'] === 'anulada'; ?>
<details class="venta <?= $an ? 'anulada' : '' ?>"><summary>
  <b>#<?= $v['id'] ?></b><span><?= date('d/m/Y H:i', strtotime($v['fecha'])) ?></span>
  <span class="badge <?= $an ? 'off' : 'ok' ?>"><?= $an ? 'Anulada' : 'Activa' ?></span>
  <?php if ($v['tipo_pago'] === 'fiado'): ?><span class="badge">Fiado</span><?php endif; ?>
  <span class="mt"><?= money($v['total']) ?></span></summary>
  <div class="body tw"><table><thead><tr><th>Producto</th><th>Tipo</th><th>Cant.</th><th>P. venta</th><th>Subtotal</th></tr></thead><tbody>
  <?php foreach ($por[$v['id']] ?? [] as $d): ?>
  <tr><td><?= e($d['nombre_producto']) ?></td><td><?= $d['tipo_venta'] ?></td><td><?= $d['cantidad'] ?></td><td><?= money($d['precio_venta']) ?></td><td><?= money($d['subtotal']) ?></td></tr>
  <?php endforeach; ?></tbody></table>
  <?php if ((float)$v['descuento'] > 0): ?><p style="margin:8px 0 0;color:var(--muted)">Subtotal <?= money($v['subtotal']) ?> − descuento <?= money($v['descuento']) ?> = <b><?= money($v['total']) ?></b></p><?php endif; ?>
  <?php if (!$an && es_admin()): ?><form method="post" data-confirm="¿Anular la venta #<?= $v['id'] ?>?" data-text="El stock volverá al inventario y dejará de sumar en ingresos y ganancias." data-btn="Sí, anular" style="margin-top:10px">
    <input type="hidden" name="id" value="<?= $v['id'] ?>"><button class="btn red sm"><i class="bi bi-x-octagon-fill"></i> Anular</button></form>
  <?php elseif ($an): ?><p style="color:var(--muted)">Anulada el <?= date('d/m/Y H:i', strtotime($v['fecha_anulacion'])) ?></p><?php endif; ?>
  </div></details>
<?php endforeach; if (!$ventas) echo '<div class="empty panel">Todavía no hay ventas.</div>'; ?>
<?php include 'includes/footer.php'; ?>

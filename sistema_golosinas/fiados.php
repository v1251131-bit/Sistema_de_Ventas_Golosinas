<?php
require 'config/conexion.php'; requerir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $pdo->beginTransaction();
        $f = $pdo->prepare('SELECT * FROM fiados WHERE id=? FOR UPDATE'); $f->execute([(int)($_POST['id'] ?? 0)]); $f = $f->fetch();
        if (!$f || $f['estado'] !== 'pendiente') throw new Exception('Ese fiado ya no está pendiente.');
        $saldo = round($f['monto'] - $f['pagado'], 2); $m = round((float)($_POST['monto'] ?? 0), 2);
        if ($m <= 0 || $m > $saldo) throw new Exception('El abono debe ser mayor a 0 y no pasar de S/ ' . number_format($saldo, 2) . '.');
        $nuevo = round($f['pagado'] + $m, 2);
        $pdo->prepare('INSERT INTO abonos (fiado_id,monto,fecha) VALUES (?,?,?)')->execute([$f['id'], $m, date('Y-m-d H:i:s')]);
        $pdo->prepare('UPDATE fiados SET pagado=?, estado=? WHERE id=?')->execute([$nuevo, $nuevo >= $f['monto'] ? 'pagado' : 'pendiente', $f['id']]);
        $pdo->commit();
        flash('success', $nuevo >= $f['monto'] ? "Fiado de {$f['cliente']} pagado por completo." : 'Abono registrado. Saldo: S/ ' . number_format($f['monto'] - $nuevo, 2));
    } catch (Exception $e) { if ($pdo->inTransaction()) $pdo->rollBack(); flash('error', $e->getMessage()); }
    header('Location: fiados.php' . (isset($_GET['ver']) ? '?ver=todos' : '')); exit;
}
$titulo = 'Fiados';
require 'includes/header.php';
$todos = ($_GET['ver'] ?? '') === 'todos';
$rows = $pdo->query("SELECT * FROM fiados WHERE estado<>'anulado'" . ($todos ? '' : " AND estado='pendiente'") . ' ORDER BY fecha DESC LIMIT 200')->fetchAll();
$ab = []; foreach ($pdo->query('SELECT * FROM abonos ORDER BY fecha') as $a) $ab[$a['fiado_id']][] = $a;
$deuda = (float)$pdo->query("SELECT COALESCE(SUM(monto-pagado),0) FROM fiados WHERE estado='pendiente'")->fetchColumn();
?>
<div class="tools"><div class="sc" style="--c:#f5a300;margin:0;min-width:240px;padding-bottom:26px"><div class="ic"><i class="bi bi-journal-check"></i></div><small>Total por cobrar</small><div class="v"><?= money($deuda) ?></div></div>
  <a class="btn ghost" style="align-self:center" href="fiados.php<?= $todos ? '' : '?ver=todos' ?>"><?= $todos ? 'Ver solo pendientes' : 'Ver también los pagados' ?></a></div>
<div class="panel tw"><table><thead><tr><th>Cliente</th><th>Venta</th><th>Fecha</th><th>Monto</th><th>Pagado</th><th>Saldo</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): $saldo = $r['monto'] - $r['pagado']; ?>
<tr><td><b><?= e($r['cliente']) ?></b><?= $r['telefono'] ? '<br><small>' . e($r['telefono']) . '</small>' : '' ?></td>
<td>#<?= $r['venta_id'] ?></td><td><?= date('d/m/Y', strtotime($r['fecha'])) ?></td><td><?= money($r['monto']) ?></td><td><?= money($r['pagado']) ?></td>
<td><b><?= money($saldo) ?></b> <?= $r['estado'] === 'pagado' ? '<span class="badge ok">Pagado</span>' : '' ?></td>
<td><?php if ($r['estado'] === 'pendiente'): ?><button class="btn green sm" data-abonar='<?= e(json_encode(['id' => $r['id'], 'c' => $r['cliente'], 's' => round($saldo, 2)])) ?>'><i class="bi bi-cash"></i> Abonar</button><?php endif; ?></td></tr>
<?php if (!empty($ab[$r['id']])): ?><tr><td colspan="7" style="font-size:.82rem;color:var(--muted);padding-top:0">Abonos:
  <?php foreach ($ab[$r['id']] as $a) echo date('d/m', strtotime($a['fecha'])) . ' ' . money($a['monto']) . ' · '; ?></td></tr><?php endif; ?>
<?php endforeach; if (!$rows) echo '<tr><td colspan="7" class="empty">No hay fiados ' . ($todos ? '' : 'pendientes') . '.</td></tr>'; ?>
</tbody></table></div>
<div class="modal" id="m-ab"><form class="box" method="post"><h2>Registrar abono</h2><p id="n-ab" style="margin-top:0"></p>
<input type="hidden" name="id"><label>Monto (S/)</label><input type="number" name="monto" step="0.01" min="0.01" required style="width:100%">
<div class="acts" style="margin-top:16px"><button class="btn green">Guardar abono</button><button type="button" class="btn ghost" data-close>Cancelar</button></div></form></div>
<?php include 'includes/footer.php'; ?>
<script>
document.addEventListener('click', ev => {
  const b = ev.target.closest('[data-abonar]'); if (!b) return;
  const d = JSON.parse(b.dataset.abonar), f = document.querySelector('#m-ab form');
  f.id.value = d.id; f.monto.value = d.s; f.monto.max = d.s;
  document.getElementById('n-ab').textContent = d.c + ' · saldo S/ ' + d.s.toFixed(2);
  document.getElementById('m-ab').classList.add('open');
});
</script>

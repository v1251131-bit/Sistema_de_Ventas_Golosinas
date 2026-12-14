<?php
$titulo = 'Reporte de Ganancias';
require_once 'config/conexion.php'; requerir_admin();
require 'includes/header.php';
$fecha = preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['fecha'] ?? '') ? $_GET['fecha'] : date('Y-m-d');
[$lun, $vie] = semana_lv($fecha);

// Guarda los días lun–vie ya transcurridos de esa semana, el día consultado y la semana
for ($t = strtotime($lun); $t <= strtotime($vie) && $t <= time(); $t += 86400) guardar_reporte($pdo, 'dia', date('Y-m-d', $t), date('Y-m-d', $t));
$dia = guardar_reporte($pdo, 'dia', $fecha, $fecha);
$sem = guardar_reporte($pdo, 'semana', $lun, $vie);
// Refresca los reportes ya guardados para que no queden desactualizados
foreach ($pdo->query('SELECT tipo,fecha_inicio,fecha_fin FROM reportes_ganancia')->fetchAll() as $h)
    guardar_reporte($pdo, $h['tipo'], $h['fecha_inicio'], $h['fecha_fin']);
$hist = $pdo->query("SELECT * FROM reportes_ganancia ORDER BY fecha_inicio DESC, tipo LIMIT 80")->fetchAll();
function tarjetas($r, $tit) { ob_start(); ?>
<h2 class="sec-title"><?= $tit ?></h2>
<div class="rep3">
 <div class="stat ven"><small>Ventas</small><div class="v"><?= money($r['ingresos']) ?></div></div>
 <div class="stat egr"><small>Costo de lo vendido</small><div class="v"><?= money($r['costos']) ?></div></div>
 <div class="stat ing"><small>Otros gastos</small><div class="v"><?= money($r['gastos']) ?></div></div>
 <div class="stat gan"><small>Ganancia</small><div class="v"><?= money($r['ganancia']) ?></div></div>
</div><?php return ob_get_clean(); }
?>
<form class="tools" method="get"><input type="date" name="fecha" value="<?= e($fecha) ?>" max="<?= date('Y-m-d') ?>">
<button class="btn teal"><i class="bi bi-search"></i> Ver reporte</button></form>
<?= tarjetas($dia, 'Día ' . date('d/m/Y', strtotime($fecha))) ?>
<?= tarjetas($sem, 'Semana lun–vie: ' . date('d/m', strtotime($lun)) . ' al ' . date('d/m/Y', strtotime($vie))) ?>
<h2 class="sec-title">Historial guardado</h2>
<div class="panel tw"><table><thead><tr><th>Tipo</th><th>Período</th><th>Ventas</th><th>Costos</th><th>Otros gastos</th><th>Ganancia</th></tr></thead><tbody>
<?php foreach ($hist as $h): ?>
<tr><td><span class="badge"><?= $h['tipo'] === 'dia' ? 'Día' : 'Semana' ?></span></td>
<td><?= date('d/m/Y', strtotime($h['fecha_inicio'])) ?><?= $h['tipo'] === 'semana' ? ' – ' . date('d/m/Y', strtotime($h['fecha_fin'])) : '' ?></td>
<td><?= money($h['ventas']) ?></td><td><?= money($h['costos']) ?></td><td><?= money($h['otros_gastos']) ?></td><td><b><?= money($h['ganancia']) ?></b></td></tr>
<?php endforeach; ?></tbody></table></div>
<?php include 'includes/footer.php'; ?>

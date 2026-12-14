<?php
$titulo = 'Panel principal';
require 'includes/header.php';
$hoy = date('Y-m-d');
[$lun, $vie] = semana_lv($hoy);
$d = resumen($pdo, $hoy, $hoy);
$s = resumen($pdo, $lun, $vie);
$adm = es_admin();
$porCobrar = (float)$pdo->query("SELECT COALESCE(SUM(monto-pagado),0) FROM fiados WHERE estado='pendiente'")->fetchColumn();
$bajo = (int)$pdo->query('SELECT COUNT(*) FROM productos WHERE ' . stock_bajo_sql())->fetchColumn();
$crit = $pdo->query("SELECT nombre, presentacion, IF(presentacion='Paquete',stock_paquetes,stock_unidades) stock, stock_minimo
                     FROM productos WHERE " . stock_bajo_sql() . " ORDER BY stock ASC, nombre LIMIT 8")->fetchAll();
$q = $pdo->prepare("SELECT d.nombre_producto n, SUM(d.subtotal) monto,
        SUM(IF(d.tipo_venta='paquete',d.cantidad,0)) paq, SUM(IF(d.tipo_venta='unidad',d.cantidad,0)) uni
        FROM detalle_venta d JOIN ventas v ON v.id=d.venta_id
        WHERE v.estado='activa' AND v.fecha>=? GROUP BY d.nombre_producto ORDER BY monto DESC LIMIT 5");
$q->execute([date('Y-m-d 00:00:00', strtotime('-30 days'))]);
$top = $q->fetchAll();

$cards = [
  ['Ingresos de hoy', money($d['ingresos']), 'bi-cash-coin', '#12b76a', 'Calculado de lo vendido'],
  ['Ventas de hoy', $d['num_ventas'], 'bi-receipt', '#2e90fa', 'Sin contar anuladas'],
];
if ($adm) {
  $cards[] = ['Egresos de hoy', money($d['egresos']), 'bi-box-arrow-up', '#f79009', 'Mercadería ' . money($d['compras']) . ' · gastos ' . money($d['gastos'])];
  $cards[] = ['Ganancia de hoy', money($d['ganancia']), 'bi-graph-up-arrow', '#d444b4', 'Semana lun–vie: ' . money($s['ganancia'])];
  $cards[] = ['Caja del día', money($d['caja']), 'bi-safe2-fill', '#0e9f9f', 'Cobrado ' . money($d['cobrado']) . ' − egresos'];
}
$cards[] = ['Por cobrar (fiados)', money($porCobrar), 'bi-journal-check', '#f5a300', 'Saldo pendiente de clientes'];
?>
<section class="sgrid">
<?php foreach ($cards as [$lab, $val, $ico, $col, $sub]): ?>
  <div class="sc" style="--c:<?= $col ?>"><div class="ic"><i class="bi <?= $ico ?>"></i></div>
    <small><?= e($lab) ?></small><div class="v"><?= e($val) ?></div><div class="sub"><?= e($sub) ?></div></div>
<?php endforeach; ?>
</section>

<section class="pgrid2">
  <div class="pn"><div class="pn-h a">Productos con stock crítico</div><div class="in">
    <?php if ($crit): ?><div class="cv"><canvas id="cStock"></canvas></div>
      <?php foreach ($crit as $c): ?><div class="li"><span><?= e($c['nombre']) ?></span>
        <b style="color:<?= $c['stock'] == 0 ? '#c62828' : '#b45309' ?>"><?= $c['stock'] ?> <?= $c['presentacion'] === 'Paquete' ? 'paq.' : 'u.' ?> <small>(mín. <?= $c['stock_minimo'] ?>)</small></b></div><?php endforeach; ?>
    <?php else: ?><p class="empty">Todo el stock está por encima del mínimo.</p><?php endif; ?></div></div>
  <div class="pn"><div class="pn-h b">Productos más vendidos <small style="font-weight:400">(30 días, por monto)</small></div><div class="in">
    <?php if ($top): ?><div class="cv"><canvas id="cTop"></canvas></div>
      <?php foreach ($top as $t): ?><div class="li"><span><?= e($t['n']) ?></span>
        <b><?= money($t['monto']) ?> <small>(<?= (int)$t['paq'] ?> paq · <?= (int)$t['uni'] ?> u)</small></b></div><?php endforeach; ?>
    <?php else: ?><p class="empty">Aún no hay ventas en los últimos 30 días.</p><?php endif; ?></div></div>
</section>

<h2 class="sec-title">Módulos</h2>
<section class="mods">
  <a class="mod principal" href="nueva_venta.php"><i class="bi bi-cart-plus-fill"></i>Nueva Venta</a>
  <?php if ($adm): ?><a class="mod m-prod" href="productos.php"><i class="bi bi-box-seam-fill"></i>Productos</a><?php endif; ?>
  <a class="mod m-hist" href="historial.php"><i class="bi bi-clock-history"></i>Historial Ventas</a>
  <a class="mod m-gast" style="background:#7a5af8" href="fiados.php"><i class="bi bi-journal-check"></i>Fiados</a>
  <?php if ($adm): ?>
  <a class="mod m-gast" href="gastos.php"><i class="bi bi-wallet2"></i>Registrar Otros Gastos</a>
  <a class="mod m-rep" href="reportes.php"><i class="bi bi-bar-chart-line-fill"></i>Reporte Ganancias</a>
  <form method="post" action="reiniciar.php" data-confirm="¿Estás seguro de esta decisión?" data-text="Se borrarán productos, ventas, fiados, compras, gastos y reportes. No se puede deshacer." data-btn="Sí, eliminar todo">
    <button class="mod m-reset" style="width:100%"><i class="bi bi-exclamation-triangle-fill"></i>Reiniciar / Eliminar todos los datos</button></form>
  <?php endif; ?>
</section>
<?php include 'includes/footer.php'; ?>
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
const pal = ['#d444b4', '#2e90fa', '#f79009', '#12b76a', '#7a5af8', '#e5484d'];
const dStock = <?= json_encode(array_map(fn($c) => ['n' => $c['nombre'], 'v' => (int)$c['stock']], $crit)) ?>;
const dTop = <?= json_encode(array_map(fn($t) => ['n' => $t['n'], 'v' => (float)$t['monto']], $top)) ?>;
if (window.Chart) {
  if (dStock.length) new Chart(document.getElementById('cStock'), {type: 'bar',
    data: {labels: dStock.map(x => x.n), datasets: [{label: 'Stock actual', data: dStock.map(x => x.v), backgroundColor: dStock.map(x => x.v === 0 ? '#e5484d' : '#f79009'), borderRadius: 6}]},
    options: {indexAxis: 'y', maintainAspectRatio: false, plugins: {legend: {display: false}}, scales: {x: {beginAtZero: true, ticks: {precision: 0}}}}});
  if (dTop.length) new Chart(document.getElementById('cTop'), {type: 'doughnut',
    data: {labels: dTop.map(x => x.n), datasets: [{data: dTop.map(x => x.v), backgroundColor: pal}]},
    options: {maintainAspectRatio: false, plugins: {legend: {position: 'bottom', labels: {boxWidth: 12}}}}});
}
<?php if ($bajo > 0): ?>toast('warning', '<?= $bajo ?> producto(s) con stock bajo.');<?php endif; ?>
</script>

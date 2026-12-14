<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set('America/Lima');

try {
    $pdo = new PDO('mysql:host=localhost;dbname=sistema_golosinas;charset=utf8mb4', 'root', '', [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
    $pdo->exec("SET time_zone = '-05:00'");
} catch (PDOException $e) {
    die('No se pudo conectar a la base de datos. ¿Importaste sql/sistema_golosinas.sql y MySQL está activo en XAMPP?');
}

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function money($n) { return 'S/ ' . number_format((float)$n, 2); }
function flash($tipo, $msg) { $_SESSION['flash'] = ['t' => $tipo, 'm' => $msg]; }
function requerir_login() {
    if (empty($_SESSION['uid'])) { header('Location: login.php'); exit; }
}
function stock_bajo_sql() {
    return "IF(presentacion='Paquete', stock_paquetes, stock_unidades) <= stock_minimo";
}

/** Resumen financiero entre dos fechas (Y-m-d, inclusivas). Ignora ventas anuladas. */
function resumen(PDO $pdo, string $desde, string $hasta): array {
    $ini = $desde . ' 00:00:00';
    $fin = date('Y-m-d', strtotime($hasta . ' +1 day')) . ' 00:00:00';
    $q = $pdo->prepare("SELECT COUNT(*) n, COALESCE(SUM(total),0) t, COALESCE(SUM(costo_total),0) c
                        FROM ventas WHERE estado='activa' AND fecha>=? AND fecha<?");
    $q->execute([$ini, $fin]); $v = $q->fetch();
    $q = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM compras WHERE fecha>=? AND fecha<?");
    $q->execute([$ini, $fin]); $compras = (float)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COALESCE(SUM(monto),0) FROM gastos WHERE fecha>=? AND fecha<?");
    $q->execute([$ini, $fin]); $gastos = (float)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COALESCE(SUM(total),0) FROM ventas WHERE estado='activa' AND tipo_pago='contado' AND fecha>=? AND fecha<?");
    $q->execute([$ini, $fin]); $contado = (float)$q->fetchColumn();
    $q = $pdo->prepare("SELECT COALESCE(SUM(a.monto),0) FROM abonos a JOIN fiados f ON f.id=a.fiado_id WHERE f.estado<>'anulado' AND a.fecha>=? AND a.fecha<?");
    $q->execute([$ini, $fin]); $abonos = (float)$q->fetchColumn();
    return [
        // Caja = dinero realmente cobrado (ventas al contado + abonos de fiados) menos egresos
        'caja'       => $contado + $abonos - ($compras + $gastos),
        'cobrado'    => $contado + $abonos,
        'num_ventas' => (int)$v['n'],
        'ingresos'   => (float)$v['t'],
        'costos'     => (float)$v['c'],
        'compras'    => $compras,
        'gastos'     => $gastos,
        'egresos'    => $compras + $gastos,
        // La reposición NO se resta: ya figura en Egresos y su costo se descuenta al vender.
        'ganancia'   => (float)$v['t'] - (float)$v['c'] - $gastos,
    ];
}
function semana_lv(string $fecha): array {
    $lun = date('Y-m-d', strtotime('monday this week', strtotime($fecha)));
    return [$lun, date('Y-m-d', strtotime($lun . ' +4 days'))];
}
/** Calcula y guarda (inserta o actualiza) un reporte de ganancia. */
function guardar_reporte(PDO $pdo, string $tipo, string $a, string $b): array {
    $r = resumen($pdo, $a, $b);
    $pdo->prepare("INSERT INTO reportes_ganancia (tipo,fecha_inicio,fecha_fin,ventas,costos,otros_gastos,ganancia,generado_en)
      VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE fecha_fin=VALUES(fecha_fin),ventas=VALUES(ventas),costos=VALUES(costos),
      otros_gastos=VALUES(otros_gastos),ganancia=VALUES(ganancia),generado_en=VALUES(generado_en)")
        ->execute([$tipo, $a, $b, $r['ingresos'], $r['costos'], $r['gastos'], $r['ganancia'], date('Y-m-d H:i:s')]);
    return $r;
}
/** Recalcula el reporte del día y de la semana (lun–vie) de una fecha. Se llama al vender, anular y registrar gastos. */
function actualizar_reportes(PDO $pdo, string $fecha): void {
    try {
        $d = date('Y-m-d', strtotime($fecha));
        guardar_reporte($pdo, 'dia', $d, $d);
        [$l, $v] = semana_lv($d);
        guardar_reporte($pdo, 'semana', $l, $v);
    } catch (Exception $e) { /* se regenera al abrir Reportes */ }
}

function es_admin(): bool { return ($_SESSION['rol'] ?? '') === 'admin'; }
function requerir_admin() {
    requerir_login();
    if (!es_admin()) { flash('error', 'No tienes permiso para entrar a esa sección.'); header('Location: index.php'); exit; }
}

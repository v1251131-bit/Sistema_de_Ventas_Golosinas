<?php
require_once __DIR__ . '/../config/conexion.php';
requerir_login();
$titulo = $titulo ?? 'Golosinas';
$cur = basename($_SERVER['PHP_SELF']);
$menu = [
  ['index.php', 'Panel', 'bi-speedometer2', 0], ['nueva_venta.php', 'Nueva Venta', 'bi-cart-plus-fill', 0],
  ['productos.php', 'Productos', 'bi-box-seam-fill', 1], ['historial.php', 'Historial Ventas', 'bi-clock-history', 0],
  ['fiados.php', 'Fiados', 'bi-journal-check', 0], ['gastos.php', 'Otros Gastos', 'bi-wallet2', 1],
  ['reportes.php', 'Reporte Ganancias', 'bi-bar-chart-line-fill', 1], ['usuarios.php', 'Usuarios', 'bi-people-fill', 1],
  ['perfil.php', 'Mi cuenta', 'bi-person-gear', 0],
];
?><!DOCTYPE html>
<html lang="es"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($titulo) ?> · Sistema Golosinas</title>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?>">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head><body>
<div class="app">
<aside class="side" id="side">
  <div class="side-brand"><i class="bi bi-basket2-fill"></i> GOLOSINAS</div>
  <nav>
  <?php foreach ($menu as [$href, $txt, $ico, $solo]): if ($solo && !es_admin()) continue; ?>
    <a href="<?= $href ?>" class="<?= $cur === $href ? 'on' : '' ?>"><i class="bi <?= $ico ?>"></i><span><?= $txt ?></span></a>
  <?php endforeach; ?>
  </nav>
  <div class="side-foot"><div><i class="bi bi-person-circle"></i> <?= e($_SESSION['nombre'] ?? '') ?><small><?= es_admin() ? 'Administrador' : 'Vendedor' ?></small></div>
  <a href="logout.php"><i class="bi bi-box-arrow-right"></i> Salir</a></div>
</aside>
<div class="scrim" id="scrim"></div>
<div class="main">
<header class="topbar"><button class="burger" id="burger" aria-label="Menú"><i class="bi bi-list"></i></button>
  <span class="tb-title">Sistema de Venta</span><span class="tb-user"><i class="bi bi-person-circle"></i> <?= e($_SESSION['nombre'] ?? '') ?></span></header>
<main class="wrap">
<?php if ($cur !== 'index.php'): ?><div class="pagehead"><h1><?= e($titulo) ?></h1></div><?php endif; ?>

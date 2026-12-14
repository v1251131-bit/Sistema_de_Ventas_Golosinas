<?php
require 'config/conexion.php'; requerir_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tablas = ['abonos','fiados','detalle_venta','ventas','compras','gastos','reportes_ganancia','productos'];
    try {
        $pdo->exec('SET FOREIGN_KEY_CHECKS=0');
        foreach ($tablas as $t) {
            try { $pdo->exec("TRUNCATE TABLE $t"); }
            catch (Exception $x) { $pdo->exec("DELETE FROM $t"); $pdo->exec("ALTER TABLE $t AUTO_INCREMENT = 1"); }
        }
        $pdo->exec('SET FOREIGN_KEY_CHECKS=1');
        flash('success', 'Todos los datos fueron eliminados.');
    } catch (Exception $e) {
        try { $pdo->exec('SET FOREIGN_KEY_CHECKS=1'); } catch (Exception $x) {}
        flash('error', 'No se pudo reiniciar: ' . $e->getMessage());
    }
}
header('Location: index.php');

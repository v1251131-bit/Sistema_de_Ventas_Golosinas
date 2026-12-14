<?php
require 'config/conexion.php'; requerir_login();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $u = $pdo->prepare('SELECT * FROM usuarios WHERE id=?'); $u->execute([$_SESSION['uid']]); $u = $u->fetch();
        $nueva = $_POST['nueva'] ?? '';
        if (!$u || !password_verify($_POST['actual'] ?? '', $u['password'])) throw new Exception('La contraseña actual no es correcta.');
        if (strlen($nueva) < 6) throw new Exception('La nueva contraseña debe tener al menos 6 caracteres.');
        if ($nueva !== ($_POST['confirmar'] ?? '')) throw new Exception('La confirmación no coincide con la nueva contraseña.');
        $pdo->prepare('UPDATE usuarios SET password=? WHERE id=?')->execute([password_hash($nueva, PASSWORD_DEFAULT), $u['id']]);
        flash('success', 'Contraseña actualizada.');
    } catch (Exception $e) { flash('error', $e->getMessage()); }
    header('Location: perfil.php'); exit;
}
$titulo = 'Mi cuenta';
require 'includes/header.php';
?>
<div class="panel" style="max-width:460px"><p style="margin-top:0">Sesión iniciada como <b><?= e($_SESSION['nombre']) ?></b> (<?= es_admin() ? 'administrador' : 'vendedor' ?>).</p>
<h3 style="margin-bottom:12px">Cambiar contraseña</h3>
<form method="post" class="fgrid">
  <div class="full"><label>Contraseña actual</label><input type="password" name="actual" required autocomplete="current-password"></div>
  <div class="full"><label>Nueva contraseña</label><input type="password" name="nueva" required minlength="6" autocomplete="new-password"></div>
  <div class="full"><label>Repite la nueva contraseña</label><input type="password" name="confirmar" required minlength="6" autocomplete="new-password"></div>
  <div class="full"><button class="btn teal"><i class="bi bi-shield-lock-fill"></i> Guardar contraseña</button></div>
</form></div>
<?php include 'includes/footer.php'; ?>

<?php
require 'config/conexion.php'; requerir_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $a = $_POST['accion'] ?? '';
    try {
        if ($a === 'crear') {
            $u = trim($_POST['usuario'] ?? ''); $n = trim($_POST['nombre'] ?? ''); $p = $_POST['password'] ?? '';
            $rol = ($_POST['rol'] ?? '') === 'admin' ? 'admin' : 'vendedor';
            if ($u === '' || $n === '' || strlen($p) < 6) throw new Exception('Completa usuario y nombre. La contraseña debe tener al menos 6 caracteres.');
            $x = $pdo->prepare('SELECT COUNT(*) FROM usuarios WHERE usuario=?'); $x->execute([$u]);
            if ($x->fetchColumn()) throw new Exception('Ese usuario ya existe.');
            $pdo->prepare('INSERT INTO usuarios (usuario,password,nombre,rol) VALUES (?,?,?,?)')->execute([$u, password_hash($p, PASSWORD_DEFAULT), $n, $rol]);
            flash('success', "Usuario «$u» creado como " . ($rol === 'admin' ? 'administrador' : 'vendedor') . '.');
        } elseif ($a === 'clave') {
            $p = $_POST['password'] ?? '';
            if (strlen($p) < 6) throw new Exception('La contraseña debe tener al menos 6 caracteres.');
            $pdo->prepare('UPDATE usuarios SET password=? WHERE id=?')->execute([password_hash($p, PASSWORD_DEFAULT), (int)$_POST['id']]);
            flash('success', 'Contraseña restablecida.');
        } elseif ($a === 'eliminar') {
            $id = (int)$_POST['id'];
            if ($id === (int)$_SESSION['uid']) throw new Exception('No puedes eliminar tu propio usuario.');
            $t = $pdo->prepare('SELECT rol FROM usuarios WHERE id=?'); $t->execute([$id]); $rol = $t->fetchColumn();
            if ($rol === 'admin' && (int)$pdo->query("SELECT COUNT(*) FROM usuarios WHERE rol='admin'")->fetchColumn() <= 1) throw new Exception('Debe quedar al menos un administrador.');
            $pdo->prepare('DELETE FROM usuarios WHERE id=?')->execute([$id]);
            flash('success', 'Usuario eliminado.');
        }
    } catch (Exception $e) { flash('error', $e->getMessage()); }
    header('Location: usuarios.php'); exit;
}
$titulo = 'Usuarios';
require 'includes/header.php';
$us = $pdo->query('SELECT * FROM usuarios ORDER BY rol, usuario')->fetchAll();
?>
<div class="panel"><h3 style="margin-bottom:10px">Crear usuario</h3><form method="post" class="tools">
  <input type="hidden" name="accion" value="crear">
  <input name="usuario" placeholder="Usuario" required maxlength="50" autocomplete="off">
  <input name="nombre" placeholder="Nombre completo" required maxlength="100" class="grow">
  <input type="password" name="password" placeholder="Contraseña (mín. 6)" required minlength="6" autocomplete="new-password">
  <select name="rol"><option value="vendedor">Vendedor</option><option value="admin">Administrador</option></select>
  <button class="btn teal"><i class="bi bi-person-plus-fill"></i> Crear</button></form>
<p style="color:var(--muted);margin:0"><b>Vendedor:</b> vende, ve el historial y registra abonos de fiados. <b>Administrador:</b> todo el sistema.</p></div>
<div class="panel tw"><table><thead><tr><th>Usuario</th><th>Nombre</th><th>Rol</th><th></th></tr></thead><tbody>
<?php foreach ($us as $u): ?>
<tr><td><b><?= e($u['usuario']) ?></b></td><td><?= e($u['nombre']) ?></td>
<td><span class="badge <?= $u['rol'] === 'admin' ? '' : 'ok' ?>"><?= $u['rol'] === 'admin' ? 'Administrador' : 'Vendedor' ?></span></td>
<td><div class="acts"><button class="btn amber sm" data-clave="<?= $u['id'] ?>" data-nom="<?= e($u['usuario']) ?>"><i class="bi bi-key-fill"></i> Contraseña</button>
<?php if ((int)$u['id'] !== (int)$_SESSION['uid']): ?><form method="post" data-confirm="¿Eliminar a «<?= e($u['usuario']) ?>»?" data-btn="Sí, eliminar"><input type="hidden" name="accion" value="eliminar"><input type="hidden" name="id" value="<?= $u['id'] ?>"><button class="btn red sm"><i class="bi bi-trash3-fill"></i></button></form><?php endif; ?></div></td></tr>
<?php endforeach; ?></tbody></table></div>
<div class="modal" id="m-cl"><form class="box" method="post"><h2>Restablecer contraseña</h2><p id="n-cl" style="margin-top:0"></p>
<input type="hidden" name="accion" value="clave"><input type="hidden" name="id">
<label>Nueva contraseña</label><input type="password" name="password" required minlength="6" style="width:100%" autocomplete="new-password">
<div class="acts" style="margin-top:16px"><button class="btn amber">Guardar</button><button type="button" class="btn ghost" data-close>Cancelar</button></div></form></div>
<?php include 'includes/footer.php'; ?>
<script>
document.addEventListener('click', ev => {
  const b = ev.target.closest('[data-clave]'); if (!b) return;
  const f = document.querySelector('#m-cl form'); f.id.value = b.dataset.clave; f.password.value = '';
  document.getElementById('n-cl').textContent = 'Usuario: ' + b.dataset.nom;
  document.getElementById('m-cl').classList.add('open');
});
</script>

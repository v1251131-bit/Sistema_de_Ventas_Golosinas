<?php
require 'config/conexion.php';
// Primer arranque: crea el usuario admin / admin123
if ((int)$pdo->query('SELECT COUNT(*) FROM usuarios')->fetchColumn() === 0) {
    $pdo->prepare('INSERT INTO usuarios (usuario,password,nombre) VALUES (?,?,?)')
        ->execute(['admin', password_hash('admin123', PASSWORD_DEFAULT), 'Administrador']);
}
if (!empty($_SESSION['uid'])) { header('Location: index.php'); exit; }
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $st = $pdo->prepare('SELECT * FROM usuarios WHERE usuario=?');
    $st->execute([trim($_POST['usuario'] ?? '')]);
    $u = $st->fetch();
    if ($u && password_verify($_POST['password'] ?? '', $u['password'])) {
        session_regenerate_id(true);
        $_SESSION['uid'] = $u['id']; $_SESSION['nombre'] = $u['nombre']; $_SESSION['rol'] = $u['rol'] ?? 'admin';
        header('Location: index.php'); exit;
    }
    $error = 'Usuario o contraseña incorrectos.';
}
?><!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Ingresar · Sistema Golosinas</title>
<link href="https://fonts.googleapis.com/css2?family=Fredoka:wght@500;600;700&family=Nunito:wght@400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<style>
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;font-family:'Nunito',sans-serif;color:#2a1a4a;
background:linear-gradient(135deg,#ff9ec4 0%,#b69bff 50%,#7cc5ff 100%);overflow:hidden;padding:16px}
.dot{position:fixed;border-radius:50%;opacity:.35;background:#fff;animation:float 9s ease-in-out infinite}
@keyframes float{50%{transform:translateY(-30px)}}
.card{position:relative;width:100%;max-width:400px;background:#fff;border-radius:24px;padding:36px 30px;box-shadow:0 24px 60px rgba(42,26,74,.3)}
.logo{width:72px;height:72px;margin:-70px auto 14px;border-radius:50%;display:grid;place-items:center;font-size:2rem;color:#fff;background:linear-gradient(135deg,#ff4d8d,#ff8a3d);box-shadow:0 10px 24px rgba(255,77,141,.5)}
h1{font:600 1.7rem 'Fredoka';text-align:center;margin:0 0 4px}p{text-align:center;color:#7a6f99;margin:0 0 22px}
.f{position:relative;margin-bottom:16px}
.f i.l{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#9b8fc0;transition:color .2s}
.f input{width:100%;padding:13px 44px;border:2px solid #e6e0f5;border-radius:14px;font:inherit;transition:border-color .2s,box-shadow .2s}
.f input:focus{outline:0;border-color:#7a5af8;box-shadow:0 0 0 4px rgba(122,90,248,.15)}
.f:focus-within i.l{color:#7a5af8}
.eye{position:absolute;right:8px;top:50%;transform:translateY(-50%);background:0;border:0;cursor:pointer;font-size:1.1rem;color:#9b8fc0;padding:6px}
.go{width:100%;padding:13px;border:0;border-radius:14px;font:600 1.1rem 'Fredoka';color:#fff;cursor:pointer;background:linear-gradient(120deg,#ff4d8d,#7a5af8);transition:transform .15s,box-shadow .15s}
.go:hover{transform:translateY(-2px);box-shadow:0 10px 22px rgba(122,90,248,.45)}
</style></head><body>
<span class="dot" style="width:120px;height:120px;left:8%;top:12%"></span>
<span class="dot" style="width:70px;height:70px;right:12%;top:20%;animation-delay:-3s"></span>
<span class="dot" style="width:160px;height:160px;right:6%;bottom:8%;animation-delay:-5s"></span>
<span class="dot" style="width:50px;height:50px;left:18%;bottom:14%;animation-delay:-1s"></span>
<form class="card" method="post" id="frm">
  <div class="logo"><i class="bi bi-basket2-fill"></i></div>
  <h1>Sistema Golosinas</h1><p>Ingresa para abrir la tienda</p>
  <div class="f"><i class="bi bi-person-fill l"></i><input name="usuario" placeholder="Usuario" autocomplete="username" required autofocus></div>
  <div class="f"><i class="bi bi-lock-fill l"></i><input type="password" name="password" id="pw" placeholder="Contraseña" autocomplete="current-password" required>
    <button type="button" class="eye" id="eye" aria-label="Mostrar u ocultar contraseña"><i class="bi bi-eye-fill"></i></button></div>
  <button class="go">Entrar</button>
</form>
<script>
document.getElementById('eye').onclick = function () {
  const p = document.getElementById('pw'), show = p.type === 'password';
  p.type = show ? 'text' : 'password';
  this.innerHTML = '<i class="bi bi-eye' + (show ? '-slash' : '') + '-fill"></i>';
};
<?php if ($error): ?>
Swal.fire({icon:'error',title:'No pudimos ingresar',text:<?= json_encode($error) ?>,confirmButtonColor:'#7a5af8'});
<?php endif; ?>
</script></body></html>

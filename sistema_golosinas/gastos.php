<?php
require 'config/conexion.php'; requerir_admin();
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['accion'] ?? '') === 'borrar') {
        $f = $pdo->prepare('SELECT fecha FROM gastos WHERE id=?'); $f->execute([(int)$_POST['id']]); $f = $f->fetchColumn();
        $pdo->prepare('DELETE FROM gastos WHERE id=?')->execute([(int)$_POST['id']]);
        if ($f) actualizar_reportes($pdo, $f);
        flash('success', 'Gasto eliminado.');
    } else {
        $desc = trim($_POST['descripcion'] ?? ''); $monto = (float)($_POST['monto'] ?? 0);
        if ($desc === '' || $monto <= 0) flash('error', 'Escribe una descripción y un monto mayor a 0.');
        else {
            $pdo->prepare('INSERT INTO gastos (descripcion,monto,fecha) VALUES (?,?,?)')->execute([$desc, $monto, date('Y-m-d H:i:s')]);
            actualizar_reportes($pdo, date('Y-m-d'));
            flash('success', 'Gasto registrado.');
        }
    }
    header('Location: gastos.php'); exit;
}
$titulo = 'Registrar Otros Gastos';
require 'includes/header.php';
$rows = $pdo->query('SELECT * FROM gastos ORDER BY fecha DESC LIMIT 100')->fetchAll();
?>
<div class="panel"><form method="post" class="tools">
  <input class="grow" name="descripcion" placeholder="Ej: bolsas, luz, pasajes" maxlength="160" required>
  <input type="number" name="monto" step="0.01" min="0.01" placeholder="Monto S/" required>
  <button class="btn amber"><i class="bi bi-plus-circle-fill"></i> Registrar gasto</button>
</form>
<p style="color:var(--muted);margin:0">Estos gastos se restan de la ganancia. Las reposiciones de mercadería se registran desde Productos.</p></div>
<div class="panel tw"><table><thead><tr><th>Fecha</th><th>Descripción</th><th>Monto</th><th></th></tr></thead><tbody>
<?php foreach ($rows as $r): ?>
<tr><td><?= date('d/m/Y H:i', strtotime($r['fecha'])) ?></td><td><?= e($r['descripcion']) ?></td><td><b><?= money($r['monto']) ?></b></td>
<td><form method="post" data-confirm="¿Eliminar este gasto?"><input type="hidden" name="accion" value="borrar"><input type="hidden" name="id" value="<?= $r['id'] ?>">
<button class="btn red sm"><i class="bi bi-trash3-fill"></i></button></form></td></tr>
<?php endforeach; if (!$rows) echo '<tr><td colspan="4" class="empty">Aún no hay gastos registrados.</td></tr>'; ?>
</tbody></table></div>
<?php include 'includes/footer.php'; ?>

</main></div></div>
<script src="assets/js/app.js?v=<?= @filemtime(__DIR__ . '/../assets/js/app.js') ?>"></script>
<?php if (!empty($_SESSION['flash'])): $f = $_SESSION['flash']; unset($_SESSION['flash']); ?>
<script>toast(<?= json_encode($f['t']) ?>, <?= json_encode($f['m']) ?>);</script>
<?php endif; ?>
</body></html>

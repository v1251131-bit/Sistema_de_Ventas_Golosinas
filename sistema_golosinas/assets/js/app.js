function toast(icon, title) {
  Swal.fire({ toast: true, position: 'top-end', icon, title, showConfirmButton: false, timer: 3200, timerProgressBar: true });
}
// Confirmación interactiva en cualquier <form data-confirm="...">
document.addEventListener('submit', ev => {
  const f = ev.target, msg = f.dataset.confirm;
  if (!msg || f.dataset.ok) return;
  ev.preventDefault();
  Swal.fire({
    title: msg, text: f.dataset.text || '', icon: 'warning', showCancelButton: true,
    confirmButtonText: f.dataset.btn || 'Sí, continuar', cancelButtonText: 'Cancelar',
    confirmButtonColor: '#e5484d', reverseButtons: true, focusCancel: true
  }).then(r => { if (r.isConfirmed) { f.dataset.ok = 1; f.submit(); } });
});
// Modales
document.addEventListener('click', ev => {
  const o = ev.target.closest('[data-open]');
  if (o) document.getElementById(o.dataset.open).classList.add('open');
  if (ev.target.closest('[data-close]') || ev.target.classList.contains('modal'))
    document.querySelectorAll('.modal.open').forEach(m => m.classList.remove('open'));
});
// Menú lateral en celular
(() => {
  const b = document.getElementById('burger'), s = document.getElementById('scrim');
  if (b) b.onclick = () => document.body.classList.toggle('nav-open');
  if (s) s.onclick = () => document.body.classList.remove('nav-open');
})();

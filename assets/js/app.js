document.querySelector('.menu-toggle')?.addEventListener('click', function () {
  const open = document.querySelector('header').classList.toggle('menu-open');
  this.setAttribute('aria-expanded', String(open));
});
document.querySelectorAll('.show-password').forEach(button => button.addEventListener('click', () => {
  const input = button.previousElementSibling;
  input.type = input.type === 'password' ? 'text' : 'password';
  button.textContent = input.type === 'password' ? 'Lihat' : 'Tutup';
  button.setAttribute('aria-label', input.type === 'password' ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
}));

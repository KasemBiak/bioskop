// Konfirmasi sebelum aksi berbahaya: <form data-confirm="Yakin?">
document.querySelectorAll('form[data-confirm]').forEach(function (f) {
  f.addEventListener('submit', function (ev) {
    if (!confirm(f.dataset.confirm)) ev.preventDefault();
  });
});

// Banner utama: ganti slide otomatis tiap 5 detik, bisa diklik lewat titik
(function () {
  var hero = document.getElementById('hero');
  if (!hero) return;
  var slides = hero.querySelectorAll('.hero-slide');
  var dots = hero.querySelectorAll('.hero-dots button');
  if (slides.length < 2) return;
  var idx = 0, timer;
  function show(n) {
    idx = (n + slides.length) % slides.length;
    slides.forEach(function (s, i) { s.classList.toggle('active', i === idx); });
    dots.forEach(function (d, i) { d.classList.toggle('active', i === idx); });
  }
  function start() { timer = setInterval(function () { show(idx + 1); }, 5000); }
  dots.forEach(function (d, i) {
    d.addEventListener('click', function () { clearInterval(timer); show(i); start(); });
  });
  start();
})();

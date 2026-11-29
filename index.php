<?php
require_once __DIR__ . '/includes/auth.php';
// Admin diarahkan ke dashboard-nya
if (($_SESSION['role'] ?? '') === 'admin') go('/admin/index.php');

$sedang = $pdo->query("SELECT * FROM films WHERE status_tayang='sedang_tayang' ORDER BY id_film ASC")->fetchAll();
$segera = $pdo->query("SELECT * FROM films WHERE status_tayang='segera_tayang' ORDER BY id_film ASC")->fetchAll();

function kartu_film($f) { ?>
  <a class="film" href="<?= BASE_URL ?>/film.php?id=<?= (int)$f['id_film'] ?>">
    <div class="poster" <?php if ($f['poster_url']): ?>style="background-image:url('<?= e(poster_src($f['poster_url'])) ?>')"<?php endif; ?>>
      <?= $f['poster_url'] ? '' : '🎞️' ?>
    </div>
    <div class="info">
      <h3><?= e($f['judul']) ?></h3>
      <span class="badge"><?= e($f['genre']) ?></span>
      <span class="badge"><?= e($f['rating_usia']) ?></span>
      <span class="badge"><?= (int)$f['durasi_menit'] ?> mnt</span>
    </div>
  </a>
<?php }

// Banner utama: film yang sedang tayang (maks 5), kalau kosong pakai yang segera tayang
$unggulan = array_slice($sedang ?: $segera, 0, 5);
$labelUnggulan = $sedang ? 'Sedang Tayang' : 'Segera Tayang';

$judul = 'Film';
require __DIR__ . '/includes/header.php';
?>
<?php if ($unggulan): ?>
<section class="hero" id="hero">
  <?php foreach ($unggulan as $i => $f): $img = poster_src($f['poster_url']); ?>
    <div class="hero-slide<?= $i === 0 ? ' active' : '' ?>">
      <?php if ($img): ?><div class="hero-bg" style="background-image:url('<?= e($img) ?>')"></div><?php endif; ?>
      <div class="hero-body">
        <div class="hero-poster" <?php if ($img): ?>style="background-image:url('<?= e($img) ?>')"<?php endif; ?>><?= $img ? '' : '🎞️' ?></div>
        <div class="hero-text">
          <span class="badge"><?= e($labelUnggulan) ?></span>
          <h1><?= e($f['judul']) ?></h1>
          <p>
            <span class="badge"><?= e($f['genre']) ?></span>
            <span class="badge"><?= e($f['rating_usia']) ?></span>
            <span class="badge"><?= (int)$f['durasi_menit'] ?> mnt</span>
          </p>
          <p class="hero-sinopsis"><?= e(mb_strimwidth((string)$f['sinopsis'], 0, 180, '...')) ?></p>
          <a class="btn" href="<?= BASE_URL ?>/film.php?id=<?= (int)$f['id_film'] ?>">Lihat Jadwal &amp; Pesan Tiket</a>
        </div>
      </div>
    </div>
  <?php endforeach; ?>
  <?php if (count($unggulan) > 1): ?>
    <button type="button" class="hero-nav prev" aria-label="Slide sebelumnya">&#10094;</button>
    <button type="button" class="hero-nav next" aria-label="Slide berikutnya">&#10095;</button>
    <div class="hero-dots">
      <?php foreach ($unggulan as $i => $f): ?><button type="button" class="<?= $i === 0 ? 'active' : '' ?>" aria-label="Slide <?= $i + 1 ?>"></button><?php endforeach; ?>
    </div>
    <script>
      (function () {
        const hero = document.getElementById('hero');
        if (!hero) return;
        const slides = hero.querySelectorAll('.hero-slide');
        const dots = hero.querySelectorAll('.hero-dots button');
        const prevBtn = hero.querySelector('.hero-nav.prev');
        const nextBtn = hero.querySelector('.hero-nav.next');
        if (slides.length <= 1) return;

        let idx = 0;
        const showSlide = (n) => {
          idx = (n + slides.length) % slides.length;
          slides.forEach((s, i) => s.classList.toggle('active', i === idx));
          dots.forEach((d, i) => d.classList.toggle('active', i === idx));
        };

        let timer = setInterval(() => showSlide(idx + 1), 5000);
        const resetTimer = () => {
          clearInterval(timer);
          timer = setInterval(() => showSlide(idx + 1), 5000);
        };

        prevBtn?.addEventListener('click', () => { showSlide(idx - 1); resetTimer(); });
        nextBtn?.addEventListener('click', () => { showSlide(idx + 1); resetTimer(); });
        dots.forEach((d, i) => d.addEventListener('click', () => { showSlide(i); resetTimer(); }));
      })();
    </script>
  <?php endif; ?>
</section>
<?php endif; ?>

<h1>Sedang Tayang</h1>
<div class="grid">
  <?php foreach ($sedang as $f) kartu_film($f); ?>
  <?php if (!$sedang): ?><p>Belum ada film yang tayang.</p><?php endif; ?>
</div>

<?php if ($segera): ?>
<h1 style="margin-top:32px">Segera Tayang</h1>
<div class="grid"><?php foreach ($segera as $f) kartu_film($f); ?></div>
<?php endif; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
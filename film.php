<?php
require_once __DIR__ . '/includes/auth.php';
bersihkan_kadaluarsa($pdo);

$id = (int)($_GET['id'] ?? 0);
$st = $pdo->prepare('SELECT * FROM films WHERE id_film = ?');
$st->execute([$id]);
$f = $st->fetch();
if (!$f) { flash('err', 'Film tidak ditemukan.'); go('/index.php'); }

$now = date('Y-m-d H:i:s');
$q = $pdo->prepare("SELECT j.*, s.nama_studio, s.tipe_studio,
        (s.kapasitas - (SELECT COUNT(*) FROM detail_tiket d WHERE d.id_jadwal = j.id_jadwal)) AS sisa
    FROM jadwal_tayang j JOIN studios s ON s.id_studio = j.id_studio
    WHERE j.id_film = ? AND CONCAT(j.tanggal_tayang, ' ', j.jam_mulai) > ?
    ORDER BY j.tanggal_tayang, j.jam_mulai");
$q->execute([$id, $now]);
$perTanggal = [];
foreach ($q->fetchAll() as $j) $perTanggal[$j['tanggal_tayang']][] = $j;

$role = $_SESSION['role'] ?? null;
$judul = $f['judul'];
require __DIR__ . '/includes/header.php';
?>
<div class="row2">
  <div class="film" style="width:220px;flex:none">
    <div class="poster" <?php if ($f['poster_url']): ?>style="background-image:url('<?= e(poster_src($f['poster_url'])) ?>')"<?php endif; ?>><?= $f['poster_url'] ? '' : '🎞️' ?></div>
  </div>
  <div style="flex:1;min-width:260px">
    <h1><?= e($f['judul']) ?></h1>
    <p>
      <span class="badge"><?= e($f['genre']) ?></span>
      <span class="badge"><?= e($f['rating_usia']) ?></span>
      <span class="badge"><?= (int)$f['durasi_menit'] ?> menit</span>
      <span class="badge"><?= e(str_replace('_', ' ', $f['status_tayang'])) ?></span>
    </p>
    <p><?= nl2br(e($f['sinopsis'] ?: 'Sinopsis belum tersedia.')) ?></p>
  </div>
</div>

<h2 style="margin-top:28px">Jadwal Tayang</h2>
<?php if (!$perTanggal): ?>
  <p class="muted">Belum ada jadwal yang tersedia.</p>
<?php endif; ?>
<?php foreach ($perTanggal as $tgl => $list): ?>
  <div class="card" style="margin-bottom:14px">
    <b><?= e(date('d-m-Y', strtotime($tgl))) ?></b>
    <?php foreach ($list as $j): ?>
      <div class="jadwal-item">
        <div>
          <?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?>
          &middot; <?= e($j['nama_studio']) ?> <span class="badge"><?= e(strtoupper($j['tipe_studio'])) ?></span>
          &middot; <?= rupiah($j['harga_tiket']) ?>
          <span class="muted">(sisa <?= (int)$j['sisa'] ?> kursi)</span>
        </div>
        <?php if ($role === 'penonton'): ?>
          <?php if ($f['status_tayang'] !== 'sedang_tayang'): ?>
            <span class="badge"><?= e(str_replace('_', ' ', $f['status_tayang'])) ?></span>
          <?php elseif ((int)$j['sisa'] > 0): ?>
            <a class="btn small" href="<?= BASE_URL ?>/penonton/pesan.php?jadwal=<?= (int)$j['id_jadwal'] ?>">Pilih Kursi</a>
          <?php else: ?>
            <span class="badge">Penuh</span>
          <?php endif; ?>
        <?php elseif (!$role): ?>
          <a class="btn small" href="<?= BASE_URL ?>/auth/login.php">Masuk untuk memesan</a>
        <?php endif; ?>
      </div>
    <?php endforeach; ?>
  </div>
<?php endforeach; ?>
<?php require __DIR__ . '/includes/footer.php'; ?>
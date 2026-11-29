<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penonton');

$id  = (int)($_GET['id'] ?? 0);
$uid = (int)$_SESSION['user_id'];
$st = $pdo->prepare("SELECT t.*, f.judul, j.tanggal_tayang, j.jam_mulai, j.jam_selesai, s.nama_studio, u.nama_lengkap
    FROM transaksi t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
    JOIN films f ON f.id_film = j.id_film JOIN studios s ON s.id_studio = j.id_studio
    JOIN users u ON u.id_user = t.id_user
    WHERE t.id_transaksi = ? AND t.id_user = ? AND t.status_pembayaran = 'lunas'");
$st->execute([$id, $uid]);
$t = $st->fetch();
if (!$t) { flash('err', 'Tiket tidak ditemukan atau belum dibayar.'); go('/penonton/riwayat.php'); }

$kq = $pdo->prepare('SELECT k.kode_kursi FROM detail_tiket d JOIN kursi k ON k.id_kursi = d.id_kursi WHERE d.id_transaksi = ? ORDER BY k.kode_kursi');
$kq->execute([$id]);
$kursi = array_column($kq->fetchAll(), 'kode_kursi');

$judul = 'Tiket';
require __DIR__ . '/../includes/header.php';
?>
<div class="card ticket">
  <p class="muted" style="margin:0">E-TIKET-BEBAS Studio</p>
  <h2><?= e($t['judul']) ?></h2>
  <p><?= e(date('d-m-Y', strtotime($t['tanggal_tayang']))) ?>, <?= e(substr($t['jam_mulai'], 0, 5)) ?> - <?= e(substr($t['jam_selesai'], 0, 5)) ?><br>
     <?= e($t['nama_studio']) ?></p>
  <p>Kursi: <b><?= e(implode(', ', $kursi)) ?></b><br>Atas nama: <?= e($t['nama_lengkap']) ?></p>
  <p class="muted" style="margin-bottom:0">Kode booking</p>
  <p class="kode"><?= e($t['kode_booking']) ?></p>
  <p>Total dibayar: <?= rupiah($t['total_bayar']) ?></p>
</div>
<p class="noprint" style="text-align:center">
  <button class="btn" onclick="window.print()">Cetak Tiket</button>
  <a class="btn gray" href="riwayat.php">Kembali</a>
</p>
<?php require __DIR__ . '/../includes/footer.php'; ?>

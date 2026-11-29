<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penonton');
bersihkan_kadaluarsa($pdo);

$id  = (int)($_GET['id'] ?? $_POST['id'] ?? 0);
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';
    if ($op === 'bayar') {
        // Pembayaran disimulasikan: pesanan pending yang belum lewat batas langsung lunas
        $st = $pdo->prepare("UPDATE transaksi SET status_pembayaran='lunas' WHERE id_transaksi=? AND id_user=? AND status_pembayaran='pending' AND batas_bayar >= ?");
        $st->execute([$id, $uid, date('Y-m-d H:i:s')]);
        if ($st->rowCount() === 1) { flash('ok', 'Pembayaran berhasil. Tiket Anda sudah aktif.'); go('/penonton/tiket.php?id=' . $id); }
        flash('err', 'Pembayaran gagal. Pesanan mungkin sudah kadaluarsa atau dibatalkan.');
    } elseif ($op === 'batal') {
        if (batal_transaksi($pdo, $id, $uid)) flash('ok', 'Pesanan dibatalkan.');
        else flash('err', 'Pesanan tidak bisa dibatalkan.');
        go('/penonton/riwayat.php');
    }
    go('/penonton/bayar.php?id=' . $id);
}

// Hanya milik sendiri (cegah akses ke transaksi user lain)
$st = $pdo->prepare('SELECT t.*, f.judul, j.tanggal_tayang, j.jam_mulai, s.nama_studio
    FROM transaksi t JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
    JOIN films f ON f.id_film = j.id_film JOIN studios s ON s.id_studio = j.id_studio
    WHERE t.id_transaksi = ? AND t.id_user = ?');
$st->execute([$id, $uid]);
$t = $st->fetch();
if (!$t) { http_response_code(404); die('Pesanan tidak ditemukan.'); }

$kq = $pdo->prepare('SELECT k.kode_kursi FROM detail_tiket d JOIN kursi k ON k.id_kursi = d.id_kursi WHERE d.id_transaksi = ? ORDER BY k.kode_kursi');
$kq->execute([$id]);
$kursi = array_column($kq->fetchAll(), 'kode_kursi');
$sisaDetik = max(0, strtotime($t['batas_bayar']) - time());

$judul = 'Pembayaran';
require __DIR__ . '/../includes/header.php';
?>
<h1>Pembayaran</h1>
<div class="card" style="max-width:520px">
  <p class="muted">Kode booking</p>
  <p style="font-size:1.3rem;font-weight:700;letter-spacing:2px;margin:0"><?= e($t['kode_booking']) ?></p>
  <hr style="border-color:var(--line)">
  <p><b><?= e($t['judul']) ?></b><br>
    <?= e(date('d-m-Y', strtotime($t['tanggal_tayang']))) ?>, <?= e(substr($t['jam_mulai'], 0, 5)) ?> &middot; <?= e($t['nama_studio']) ?><br>
    Kursi: <?= $kursi ? e(implode(', ', $kursi)) : '-' ?></p>
  <p>Metode: <?= e(str_replace('_', ' ', $t['metode_pembayaran'])) ?><br>
    <?php if ((float)$t['diskon_member'] > 0): ?>Diskon member: <?= rupiah($t['diskon_member']) ?><br><?php endif; ?>
    <b>Total: <?= rupiah($t['total_bayar']) ?></b></p>
  <p>Status: <span class="badge"><?= e($t['status_pembayaran']) ?></span></p>

  <?php if ($t['status_pembayaran'] === 'pending'): ?>
    <p>Sisa waktu bayar: <b id="sisa"><?= (int)$sisaDetik ?></b></p>
    <div class="actions">
      <form method="post"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="bayar">
        <button class="btn" type="submit">Bayar Sekarang (simulasi)</button></form>
      <form method="post" data-confirm="Batalkan pesanan ini?"><?= csrf_field() ?><input type="hidden" name="id" value="<?= $id ?>"><input type="hidden" name="op" value="batal">
        <button class="btn gray" type="submit">Batalkan</button></form>
    </div>
    <script>
      (function () {
        var s = <?= (int)$sisaDetik ?>, el = document.getElementById('sisa');
        function tampil() { var m = Math.floor(s / 60), d = s % 60; el.textContent = m + ':' + (d < 10 ? '0' : '') + d; }
        tampil();
        var iv = setInterval(function () { s--; if (s <= 0) { clearInterval(iv); location.reload(); } else tampil(); }, 1000);
      })();
    </script>
  <?php elseif ($t['status_pembayaran'] === 'lunas'): ?>
    <a class="btn" href="tiket.php?id=<?= $id ?>">Lihat Tiket</a>
  <?php else: ?>
    <a class="btn gray" href="<?= BASE_URL ?>/index.php">Pesan Lagi</a>
  <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

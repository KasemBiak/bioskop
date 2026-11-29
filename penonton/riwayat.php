<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penonton');
bersihkan_kadaluarsa($pdo);
$uid = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (($_POST['op'] ?? '') === 'batal') {
        if (batal_transaksi($pdo, (int)($_POST['id'] ?? 0), $uid)) flash('ok', 'Pesanan dibatalkan.');
        else flash('err', 'Pesanan tidak bisa dibatalkan.');
    }
    go('/penonton/riwayat.php');
}

$st = $pdo->prepare("SELECT t.*, f.judul, j.tanggal_tayang, j.jam_mulai, s.nama_studio,
        (SELECT GROUP_CONCAT(k.kode_kursi ORDER BY k.kode_kursi SEPARATOR ', ')
           FROM detail_tiket d JOIN kursi k ON k.id_kursi = d.id_kursi WHERE d.id_transaksi = t.id_transaksi) AS kursi
    FROM transaksi t
    JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
    JOIN films f ON f.id_film = j.id_film
    JOIN studios s ON s.id_studio = j.id_studio
    WHERE t.id_user = ? ORDER BY t.id_transaksi DESC");
$st->execute([$uid]);
$rows = $st->fetchAll();

$judul = 'Pesanan Saya';
require __DIR__ . '/../includes/header.php';
?>
<h1>Pesanan Saya</h1>
<div class="table-wrap">
<table>
  <tr><th>Kode</th><th>Film</th><th>Jadwal</th><th>Kursi</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= e($r['kode_booking']) ?></td>
      <td><?= e($r['judul']) ?><br><span class="muted"><?= e($r['nama_studio']) ?></span></td>
      <td><?= e(date('d-m-Y', strtotime($r['tanggal_tayang']))) ?><br><?= e(substr($r['jam_mulai'], 0, 5)) ?></td>
      <td><?= e($r['kursi'] ?: '-') ?></td>
      <td><?= rupiah($r['total_bayar']) ?></td>
      <td><span class="badge"><?= e($r['status_pembayaran']) ?></span></td>
      <td class="actions">
        <?php if ($r['status_pembayaran'] === 'pending'): ?>
          <a class="btn small" href="bayar.php?id=<?= (int)$r['id_transaksi'] ?>">Bayar</a>
          <form method="post" data-confirm="Batalkan pesanan ini?"><?= csrf_field() ?>
            <input type="hidden" name="op" value="batal"><input type="hidden" name="id" value="<?= (int)$r['id_transaksi'] ?>">
            <button class="btn small danger" type="submit">Batal</button></form>
        <?php elseif ($r['status_pembayaran'] === 'lunas'): ?>
          <a class="btn small gray" href="tiket.php?id=<?= (int)$r['id_transaksi'] ?>">Tiket</a>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">Belum ada pesanan. <a href="<?= BASE_URL ?>/index.php">Pilih film</a></td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

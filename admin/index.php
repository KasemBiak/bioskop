<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$n = fn($sql) => (int)$pdo->query($sql)->fetchColumn();
$stat = [
  'Film'      => $n('SELECT COUNT(*) FROM films'),
  'Studio'    => $n('SELECT COUNT(*) FROM studios'),
  'Jadwal'    => $n('SELECT COUNT(*) FROM jadwal_tayang'),
  'Penonton'  => $n("SELECT COUNT(*) FROM users WHERE role='penonton'"),
  'Transaksi' => $n('SELECT COUNT(*) FROM transaksi'),
  'Pendapatan' => rupiah($pdo->query("SELECT COALESCE(SUM(total_bayar),0) FROM transaksi WHERE status_pembayaran='lunas'")->fetchColumn()),
];
$judul = 'Dashboard Admin';
require __DIR__ . '/../includes/header.php';
?>
<h1>Dashboard Admin</h1>
<div class="stats">
  <?php foreach ($stat as $label => $val): ?>
    <div class="card stat"><b><?= $val ?></b><?= e($label) ?></div>
  <?php endforeach; ?>
</div>
<p class="actions"><a class="btn" href="film.php">Kelola Film</a> <a class="btn" href="studio.php">Kelola Studio</a> <a class="btn" href="jadwal.php">Kelola Jadwal</a> <a class="btn" href="transaksi.php">Transaksi</a> <a class="btn" href="user.php">Kelola User</a></p>
<?php require __DIR__ . '/../includes/footer.php'; ?>

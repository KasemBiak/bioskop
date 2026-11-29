<?php
require_once __DIR__ . '/auth.php';
$flash = get_flash();
$role = $_SESSION['role'] ?? null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title><?= e($judul ?? 'Bioskop') ?> - BEBAS Studio</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>
<header class="nav">
  <div class="nav-inner">
    <a class="brand" href="<?= BASE_URL ?>/index.php">🎬 BEBAS Studio</a>
    <nav>
      <?php if ($role !== 'admin'): ?>
        <a href="<?= BASE_URL ?>/index.php">Film</a>
      <?php endif; ?>
      <?php if ($role === 'admin'): ?>
        <a href="<?= BASE_URL ?>/admin/index.php">Dashboard</a>
        <a href="<?= BASE_URL ?>/admin/film.php">Film</a>
        <a href="<?= BASE_URL ?>/admin/studio.php">Studio</a>
        <a href="<?= BASE_URL ?>/admin/jadwal.php">Jadwal</a>
        <a href="<?= BASE_URL ?>/admin/transaksi.php">Transaksi</a>
        <a href="<?= BASE_URL ?>/admin/user.php">User</a>
      <?php endif; ?>
      <?php if ($role === 'penonton'): ?>
        <a href="<?= BASE_URL ?>/penonton/riwayat.php">Pesanan Saya</a>
      <?php endif; ?>
      <?php if (is_login()): ?>
        <span class="who"><?= e($_SESSION['nama']) ?> (<?= e($role) ?>)</span>
        <a class="btn small" href="<?= BASE_URL ?>/auth/logout.php">Keluar</a>
      <?php else: ?>
        <a href="<?= BASE_URL ?>/auth/login.php">Masuk</a>
        <a class="btn small" href="<?= BASE_URL ?>/auth/register.php">Daftar</a>
      <?php endif; ?>
    </nav>
  </div>
</header>
<main class="container">
<?php if ($flash): ?>
  <div class="alert <?= $flash[0] === 'ok' ? 'ok' : 'err' ?>"><?= e($flash[1]) ?></div>
<?php endif; ?>

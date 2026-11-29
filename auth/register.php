<?php
require_once __DIR__ . '/../includes/auth.php';
if (is_login()) go(home_by_role());

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $nama  = trim($_POST['nama'] ?? '');
    $email = strtolower(trim($_POST['email'] ?? ''));
    $hp    = trim($_POST['no_hp'] ?? '');
    $pass  = $_POST['password'] ?? '';
    $pass2 = $_POST['password2'] ?? '';

    if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = 'Nama dan email yang valid wajib diisi.';
    } elseif (strlen($pass) < 6) {
        $err = 'Password minimal 6 karakter.';
    } elseif ($pass !== $pass2) {
        $err = 'Konfirmasi password tidak sama.';
    } else {
        $cek = $pdo->prepare('SELECT 1 FROM users WHERE email = ?');
        $cek->execute([$email]);
        if ($cek->fetch()) {
            $err = 'Email sudah terdaftar.';
        } else {
            // Role SELALU 'penonton' untuk pendaftaran publik (admin dibuat lewat database)
            $pdo->prepare('INSERT INTO users (nama_lengkap,email,password,no_hp,role) VALUES (?,?,?,?,"penonton")')
                ->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT), $hp ?: null]);
            flash('ok', 'Registrasi berhasil. Silakan masuk.');
            go('/auth/login.php');
        }
    }
}
$judul = 'Daftar';
require __DIR__ . '/../includes/header.php';
?>
<div class="card form-narrow">
  <h2>Daftar Akun</h2>
  <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Nama Lengkap</label><input name="nama" required value="<?= e($_POST['nama'] ?? '') ?>">
    <label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <label>No. HP</label><input name="no_hp" value="<?= e($_POST['no_hp'] ?? '') ?>">
    <label>Password</label><input type="password" name="password" required>
    <label>Ulangi Password</label><input type="password" name="password2" required>
    <p><button class="btn" type="submit">Daftar</button></p>
  </form>
  <p>Sudah punya akun? <a href="login.php">Masuk</a></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

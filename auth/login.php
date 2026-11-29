<?php
require_once __DIR__ . '/../includes/auth.php';
if (is_login()) go(home_by_role());

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $email = strtolower(trim($_POST['email'] ?? ''));
    $pass  = $_POST['password'] ?? '';

    $st = $pdo->prepare('SELECT * FROM users WHERE email = ?');
    $st->execute([$email]);
    $u = $st->fetch();

    if ($u && password_verify($pass, $u['password'])) {
        session_regenerate_id(true);               // cegah session fixation
        $_SESSION['user_id'] = (int)$u['id_user'];
        $_SESSION['nama']    = $u['nama_lengkap'];
        $_SESSION['role']    = $u['role'];
        go(home_by_role());
    }
    $err = 'Email atau password salah.';
}
$judul = 'Masuk';
require __DIR__ . '/../includes/header.php';
?>
<div class="card form-narrow">
  <h2>Masuk</h2>
  <?php if ($err): ?><div class="alert err"><?= e($err) ?></div><?php endif; ?>
  <form method="post">
    <?= csrf_field() ?>
    <label>Email</label><input type="email" name="email" required value="<?= e($_POST['email'] ?? '') ?>">
    <label>Password</label><input type="password" name="password" required>
    <p><button class="btn" type="submit">Masuk</button></p>
  </form>
  <p>Belum punya akun? <a href="register.php">Daftar</a></p>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

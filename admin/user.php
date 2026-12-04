<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$aksi = $_GET['aksi'] ?? 'list';
$id   = (int)($_GET['id'] ?? 0);
$me   = (int)$_SESSION['user_id'];
$roleList = ['admin', 'penonton'];
$tipeList = ['reguler', 'vip'];

// ---------- PROSES POST (Create, Update, Delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'hapus') {
        $idu = (int)($_POST['id_user'] ?? 0);
        if ($idu === $me) {
            flash('err', 'Akun yang sedang dipakai tidak bisa dihapus.');
        } else {
            try {
                $pdo->prepare('DELETE FROM users WHERE id_user = ?')->execute([$idu]);
                flash('ok', 'User berhasil dihapus.');
            } catch (PDOException $e) {
                flash('err', 'User tidak bisa dihapus karena sudah punya transaksi.');
            }
        }
        header('Location: user.php'); exit;
    }

    if ($op === 'simpan') {
        $idu   = (int)($_POST['id_user'] ?? 0);
        $nama  = trim($_POST['nama_lengkap'] ?? '');
        $email = strtolower(trim($_POST['email'] ?? ''));
        $hpRaw = trim($_POST['no_hp'] ?? '');
        $hp    = $hpRaw !== '' ? $hpRaw : null;
        $role  = $_POST['role'] ?? '';
        $tipe  = $_POST['tipe_member'] ?? '';
        $pass  = $_POST['password'] ?? '';
        $back  = 'Location: user.php?aksi=' . ($idu ? "edit&id=$idu" : 'tambah');

        $err = '';
        if ($nama === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $err = 'Nama dan email yang valid wajib diisi.';
        } elseif ($hpRaw !== '' && !preg_match('/^[0-9]{8,15}$/', $hpRaw)) {
            $err = 'No. HP harus berupa angka saja (8-15 digit).';
        } elseif (!in_array($role, $roleList, true) || !in_array($tipe, $tipeList, true)) {
            $err = 'Role atau tipe member tidak valid.';
        } elseif (($idu === 0 || $pass !== '') && strlen($pass) < 6) {
            $err = 'Password minimal 6 karakter.';
        } elseif ($idu === $me && $role !== 'admin') {
            $err = 'Anda tidak bisa menurunkan role akun sendiri.';
        } else {
            $cek = $pdo->prepare('SELECT 1 FROM users WHERE email = ? AND id_user <> ?');
            $cek->execute([$email, $idu]);
            if ($cek->fetch()) $err = 'Email sudah dipakai user lain.';
        }
        if ($err) { flash('err', $err); header($back); exit; }

        if ($idu) {
            if ($pass !== '') {
                $pdo->prepare('UPDATE users SET nama_lengkap=?,email=?,no_hp=?,role=?,tipe_member=?,password=? WHERE id_user=?')
                    ->execute([$nama, $email, $hp, $role, $tipe, password_hash($pass, PASSWORD_DEFAULT), $idu]);
            } else {
                $pdo->prepare('UPDATE users SET nama_lengkap=?,email=?,no_hp=?,role=?,tipe_member=? WHERE id_user=?')
                    ->execute([$nama, $email, $hp, $role, $tipe, $idu]);
            }
            if ($idu === $me) $_SESSION['nama'] = $nama;
            flash('ok', 'User berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO users (nama_lengkap,email,password,no_hp,role,tipe_member) VALUES (?,?,?,?,?,?)')
                ->execute([$nama, $email, password_hash($pass, PASSWORD_DEFAULT), $hp, $role, $tipe]);
            flash('ok', 'User berhasil ditambahkan.');
        }
        header('Location: user.php'); exit;
    }
}

// ---------- TAMPILAN ----------
$judul = 'Kelola User';
require __DIR__ . '/../includes/header.php';

if ($aksi === 'tambah' || $aksi === 'edit') {
    $u = ['id_user'=>0,'nama_lengkap'=>'','email'=>'','no_hp'=>'','role'=>'penonton','tipe_member'=>'reguler'];
    if ($aksi === 'edit') {
        $st = $pdo->prepare('SELECT * FROM users WHERE id_user = ?');
        $st->execute([$id]);
        $u = $st->fetch();
        if (!$u) { echo '<div class="alert err">User tidak ditemukan.</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
    }
    ?>
    <h1><?= $aksi === 'edit' ? 'Edit' : 'Tambah' ?> User</h1>
    <div class="card" style="max-width:520px">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="simpan">
        <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
        <label>Nama Lengkap</label><input name="nama_lengkap" required value="<?= e($u['nama_lengkap']) ?>">
        <label>Email</label><input type="email" name="email" required value="<?= e($u['email']) ?>">
        <label>No. HP</label>
        <input
          type="text"
          name="no_hp"
          inputmode="numeric"
          pattern="[0-9]{8,15}"
          maxlength="15"
          title="Masukkan 8-15 digit angka saja"
          value="<?= e($u['no_hp']) ?>"
          oninput="this.value = this.value.replace(/[^0-9]/g, '')"
        >
        <label>Role</label>
        <select name="role">
          <?php foreach ($roleList as $r): ?><option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst($r) ?></option><?php endforeach; ?>
        </select>
        <label>Tipe Member (VIP dapat diskon 10%)</label>
        <select name="tipe_member">
          <?php foreach ($tipeList as $t): ?><option value="<?= $t ?>" <?= $u['tipe_member'] === $t ? 'selected' : '' ?>><?= strtoupper($t) ?></option><?php endforeach; ?>
        </select>
        <label>Password<?= $aksi === 'edit' ? ' (kosongkan jika tidak diubah)' : '' ?></label>
        <input type="password" name="password" <?= $aksi === 'tambah' ? 'required' : '' ?>>
        <p><button class="btn" type="submit">Simpan</button> <a class="btn gray" href="user.php">Batal</a></p>
      </form>
    </div>
    <?php
} else {
    $users = $pdo->query('SELECT * FROM users ORDER BY role, id_user')->fetchAll();
    ?>
    <h1>Kelola User</h1>
    <p><a class="btn" href="user.php?aksi=tambah">+ Tambah User</a></p>
    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>Nama</th><th>Email</th><th>No. HP</th><th>Role</th><th>Member</th><th>Aksi</th></tr>
      <?php foreach ($users as $i => $u): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($u['nama_lengkap']) ?></td>
          <td><?= e($u['email']) ?></td>
          <td><?= e($u['no_hp'] ?: '-') ?></td>
          <td><span class="badge"><?= e($u['role']) ?></span></td>
          <td><span class="badge"><?= e(strtoupper($u['tipe_member'])) ?></span></td>
          <td class="actions">
            <a class="btn small gray" href="user.php?aksi=edit&id=<?= (int)$u['id_user'] ?>">Edit</a>
            <?php if ((int)$u['id_user'] !== $me): ?>
            <form method="post" data-confirm="Hapus user ini?">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="hapus">
              <input type="hidden" name="id_user" value="<?= (int)$u['id_user'] ?>">
              <button class="btn small danger" type="submit">Hapus</button>
            </form>
            <?php endif; ?>
          </td>
        </tr>
      <?php endforeach; ?>
    </table>
    </div>
    <?php
}
require __DIR__ . '/../includes/footer.php';
<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$aksi = $_GET['aksi'] ?? 'list';
$id   = (int)($_GET['id'] ?? 0);
$tipeList = ['reguler', 'vip', 'imax'];

// ---------- PROSES POST (Create, Update, Delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'hapus') {
        try {
            $pdo->prepare('DELETE FROM studios WHERE id_studio = ?')->execute([(int)$_POST['id_studio']]);
            flash('ok', 'Studio berhasil dihapus (beserta kursi dan jadwalnya).');
        } catch (PDOException $e) {
            flash('err', 'Studio tidak bisa dihapus karena jadwalnya sudah punya tiket terjual.');
        }
        header('Location: studio.php'); exit;
    }

    if ($op === 'simpan') {
        $ids  = (int)($_POST['id_studio'] ?? 0);
        $nama = trim($_POST['nama_studio'] ?? '');
        $tipe = $_POST['tipe_studio'] ?? '';
        $baris = (int)($_POST['jumlah_baris'] ?? 0);
        $perBaris = (int)($_POST['kursi_per_baris'] ?? 0);

        $err = '';
        if ($nama === '' || !in_array($tipe, $tipeList, true)) {
            $err = 'Nama dan tipe studio wajib diisi.';
        } elseif ($ids === 0 && ($baris < 1 || $baris > 26 || $perBaris < 1 || $perBaris > 30)) {
            $err = 'Jumlah baris harus 1-26 dan kursi per baris 1-30.';
        }
        if ($err) {
            flash('err', $err);
            header('Location: studio.php?aksi=' . ($ids ? "edit&id=$ids" : 'tambah')); exit;
        }

        try {
            if ($ids) {
                $pdo->prepare('UPDATE studios SET nama_studio=?, tipe_studio=? WHERE id_studio=?')->execute([$nama, $tipe, $ids]);
                flash('ok', 'Studio berhasil diperbarui.');
            } else {
                $pdo->beginTransaction();
                $pdo->prepare('INSERT INTO studios (nama_studio,tipe_studio,kapasitas) VALUES (?,?,?)')
                    ->execute([$nama, $tipe, $baris * $perBaris]);
                $newId = (int)$pdo->lastInsertId();
                // Kursi otomatis: A1..A{n}, B1..B{n}, dst.
                $ins = $pdo->prepare('INSERT INTO kursi (id_studio,kode_kursi) VALUES (?,?)');
                for ($b = 0; $b < $baris; $b++) {
                    for ($n = 1; $n <= $perBaris; $n++) {
                        $ins->execute([$newId, chr(65 + $b) . $n]);
                    }
                }
                $pdo->commit();
                flash('ok', "Studio ditambahkan dengan " . ($baris * $perBaris) . " kursi.");
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            flash('err', (($e->errorInfo[1] ?? 0) == 1062) ? 'Nama studio sudah dipakai.' : 'Gagal menyimpan studio.');
            header('Location: studio.php?aksi=' . ($ids ? "edit&id=$ids" : 'tambah')); exit;
        }
        header('Location: studio.php'); exit;
    }
}

// ---------- TAMPILAN ----------
$judul = 'Kelola Studio';
require __DIR__ . '/../includes/header.php';

if ($aksi === 'tambah' || $aksi === 'edit') {
    $s = ['id_studio' => 0, 'nama_studio' => '', 'tipe_studio' => 'reguler', 'kapasitas' => 0];
    if ($aksi === 'edit') {
        $st = $pdo->prepare('SELECT * FROM studios WHERE id_studio = ?');
        $st->execute([$id]);
        $s = $st->fetch();
        if (!$s) { echo '<div class="alert err">Studio tidak ditemukan.</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
    }
    ?>
    <h1><?= $aksi === 'edit' ? 'Edit' : 'Tambah' ?> Studio</h1>
    <div class="card" style="max-width:520px">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="simpan">
        <input type="hidden" name="id_studio" value="<?= (int)$s['id_studio'] ?>">
        <label>Nama Studio</label><input name="nama_studio" required value="<?= e($s['nama_studio']) ?>">
        <label>Tipe Studio</label>
        <select name="tipe_studio">
          <?php foreach ($tipeList as $t): ?>
            <option value="<?= $t ?>" <?= $s['tipe_studio'] === $t ? 'selected' : '' ?>><?= strtoupper($t) ?></option>
          <?php endforeach; ?>
        </select>
        <?php if ($aksi === 'tambah'): ?>
          <label>Jumlah Baris (A, B, C, ...)</label><input type="number" name="jumlah_baris" min="1" max="26" value="5" required>
          <label>Kursi per Baris</label><input type="number" name="kursi_per_baris" min="1" max="30" value="10" required>
          <p class="muted">Kursi dibuat otomatis, contoh: A1 sampai A10, B1 sampai B10.</p>
        <?php else: ?>
          <p class="muted">Kapasitas: <?= (int)$s['kapasitas'] ?> kursi (tidak dapat diubah setelah studio dibuat).</p>
        <?php endif; ?>
        <p><button class="btn" type="submit">Simpan</button> <a class="btn gray" href="studio.php">Batal</a></p>
      </form>
    </div>
    <?php
} else {
    $studios = $pdo->query('SELECT s.*, (SELECT COUNT(*) FROM kursi k WHERE k.id_studio = s.id_studio) AS jml_kursi FROM studios s ORDER BY id_studio')->fetchAll();
    ?>
    <h1>Kelola Studio</h1>
    <p><a class="btn" href="studio.php?aksi=tambah">+ Tambah Studio</a></p>
    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>Nama</th><th>Tipe</th><th>Kapasitas</th><th>Kursi Terdaftar</th><th>Aksi</th></tr>
      <?php foreach ($studios as $i => $s): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($s['nama_studio']) ?></td>
          <td><span class="badge"><?= e(strtoupper($s['tipe_studio'])) ?></span></td>
          <td><?= (int)$s['kapasitas'] ?></td>
          <td><?= (int)$s['jml_kursi'] ?></td>
          <td class="actions">
            <a class="btn small gray" href="studio.php?aksi=edit&id=<?= (int)$s['id_studio'] ?>">Edit</a>
            <form method="post" data-confirm="Hapus studio ini beserta kursi dan jadwalnya?">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="hapus">
              <input type="hidden" name="id_studio" value="<?= (int)$s['id_studio'] ?>">
              <button class="btn small danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$studios): ?><tr><td colspan="6">Belum ada studio.</td></tr><?php endif; ?>
    </table>
    </div>
    <?php
}
require __DIR__ . '/../includes/footer.php';

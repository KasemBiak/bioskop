<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$aksi = $_GET['aksi'] ?? 'list';
$id   = (int)($_GET['id'] ?? 0);
$statusList = ['segera_tayang', 'sedang_tayang', 'selesai'];

// ---------- PROSES POST (Create, Update, Delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'hapus') {
        try {
            $pdo->prepare('DELETE FROM films WHERE id_film = ?')->execute([(int)$_POST['id_film']]);
            flash('ok', 'Film berhasil dihapus.');
        } catch (PDOException $e) {
            flash('err', 'Film tidak bisa dihapus karena jadwalnya sudah punya transaksi. Ubah status menjadi "selesai".');
        }
        header('Location: film.php'); exit;
    }

    if ($op === 'simpan') {
        $idf    = (int)($_POST['id_film'] ?? 0);
        $judulF = trim($_POST['judul'] ?? '');
        $genre  = trim($_POST['genre'] ?? '');
        $durasi = (int)($_POST['durasi_menit'] ?? 0);
        $rating = trim($_POST['rating_usia'] ?? '');
        $sinop  = trim($_POST['sinopsis'] ?? '');
        $poster = trim($_POST['poster_url'] ?? '') ?: null;
        $status = $_POST['status_tayang'] ?? '';

        if ($judulF === '' || $genre === '' || $rating === '' || $durasi <= 0 || !in_array($status, $statusList, true)) {
            flash('err', 'Data tidak valid. Judul, genre, rating, durasi (>0), dan status wajib diisi.');
            header('Location: film.php?aksi=' . ($idf ? "edit&id=$idf" : 'tambah')); exit;
        }
        $v = [$judulF, $genre, $durasi, $rating, $sinop, $poster, $status];
        if ($idf) {
            $v[] = $idf;
            $pdo->prepare('UPDATE films SET judul=?,genre=?,durasi_menit=?,rating_usia=?,sinopsis=?,poster_url=?,status_tayang=? WHERE id_film=?')->execute($v);
            flash('ok', 'Film berhasil diperbarui.');
        } else {
            $pdo->prepare('INSERT INTO films (judul,genre,durasi_menit,rating_usia,sinopsis,poster_url,status_tayang) VALUES (?,?,?,?,?,?,?)')->execute($v);
            flash('ok', 'Film berhasil ditambahkan.');
        }
        header('Location: film.php'); exit;
    }
}

// ---------- TAMPILAN ----------
$judul = 'Kelola Film';
require __DIR__ . '/../includes/header.php';

if ($aksi === 'tambah' || $aksi === 'edit') {
    $f = ['id_film'=>0,'judul'=>'','genre'=>'','durasi_menit'=>'','rating_usia'=>'SU','sinopsis'=>'','poster_url'=>'','status_tayang'=>'sedang_tayang'];
    if ($aksi === 'edit') {
        $st = $pdo->prepare('SELECT * FROM films WHERE id_film = ?');
        $st->execute([$id]);
        $f = $st->fetch();
        if (!$f) { echo '<div class="alert err">Film tidak ditemukan.</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
    }
    ?>
    <h1><?= $aksi === 'edit' ? 'Edit' : 'Tambah' ?> Film</h1>
    <div class="card" style="max-width:640px">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="simpan">
        <input type="hidden" name="id_film" value="<?= (int)$f['id_film'] ?>">
        <label>Judul</label><input name="judul" required value="<?= e($f['judul']) ?>">
        <label>Genre</label><input name="genre" required value="<?= e($f['genre']) ?>">
        <label>Durasi (menit)</label><input type="number" min="1" name="durasi_menit" required value="<?= e($f['durasi_menit']) ?>">
        <label>Rating Usia</label><input name="rating_usia" required value="<?= e($f['rating_usia']) ?>">
        <label>URL / Path Poster (opsional, mis. https://... atau assets/img/poster.jpg)</label><input name="poster_url" value="<?= e($f['poster_url']) ?>">
        <label>Sinopsis</label><textarea name="sinopsis"><?= e($f['sinopsis']) ?></textarea>
        <label>Status Tayang</label>
        <select name="status_tayang">
          <?php foreach ($statusList as $s): ?>
            <option value="<?= $s ?>" <?= $f['status_tayang'] === $s ? 'selected' : '' ?>><?= ucwords(str_replace('_', ' ', $s)) ?></option>
          <?php endforeach; ?>
        </select>
        <p><button class="btn" type="submit">Simpan</button> <a class="btn gray" href="film.php">Batal</a></p>
      </form>
    </div>
    <?php
} else {
    $films = $pdo->query('SELECT * FROM films ORDER BY id_film DESC')->fetchAll();
    ?>
    <h1>Kelola Film</h1>
    <p><a class="btn" href="film.php?aksi=tambah">+ Tambah Film</a></p>
    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>Judul</th><th>Genre</th><th>Durasi</th><th>Rating</th><th>Status</th><th>Aksi</th></tr>
      <?php foreach ($films as $i => $f): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($f['judul']) ?></td>
          <td><?= e($f['genre']) ?></td>
          <td><?= (int)$f['durasi_menit'] ?> mnt</td>
          <td><?= e($f['rating_usia']) ?></td>
          <td><span class="badge"><?= e(str_replace('_', ' ', $f['status_tayang'])) ?></span></td>
          <td class="actions">
            <a class="btn small gray" href="film.php?aksi=edit&id=<?= (int)$f['id_film'] ?>">Edit</a>
            <form method="post" data-confirm="Hapus film ini?">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="hapus">
              <input type="hidden" name="id_film" value="<?= (int)$f['id_film'] ?>">
              <button class="btn small danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$films): ?><tr><td colspan="7">Belum ada film.</td></tr><?php endif; ?>
    </table>
    </div>
    <?php
}
require __DIR__ . '/../includes/footer.php';

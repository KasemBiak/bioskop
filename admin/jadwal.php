<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');

$aksi = $_GET['aksi'] ?? 'list';
$id   = (int)($_GET['id'] ?? 0);

function jam_penuh($j) { return strlen($j) === 5 ? $j . ':00' : $j; }

// ---------- PROSES POST (Create, Update, Delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';

    if ($op === 'hapus') {
        try {
            $pdo->prepare('DELETE FROM jadwal_tayang WHERE id_jadwal = ?')->execute([(int)$_POST['id_jadwal']]);
            flash('ok', 'Jadwal berhasil dihapus.');
        } catch (PDOException $e) {
            flash('err', 'Jadwal tidak bisa dihapus karena sudah ada transaksi.');
        }
        header('Location: jadwal.php'); exit;
    }

    if ($op === 'simpan') {
        $idj    = (int)($_POST['id_jadwal'] ?? 0);
        $idFilm = (int)($_POST['id_film'] ?? 0);
        $idStu  = (int)($_POST['id_studio'] ?? 0);
        $tgl    = $_POST['tanggal_tayang'] ?? '';
        $mulai  = jam_penuh(trim($_POST['jam_mulai'] ?? ''));
        $selesai = trim($_POST['jam_selesai'] ?? '');
        $harga  = (float)($_POST['harga_tiket'] ?? -1);

        $back = 'Location: jadwal.php?aksi=' . ($idj ? "edit&id=$idj" : 'tambah');
        $film = $pdo->prepare('SELECT durasi_menit FROM films WHERE id_film = ?');
        $film->execute([$idFilm]);
        $film = $film->fetch();
        $stu = $pdo->prepare('SELECT 1 FROM studios WHERE id_studio = ?');
        $stu->execute([$idStu]);

        // Saat edit: jika tanggal dan jam mulai tidak diubah, boleh lolos (misal hanya ganti harga)
        $tidakBerubah = false;
        if ($idj) {
            $lama = $pdo->prepare('SELECT tanggal_tayang, jam_mulai FROM jadwal_tayang WHERE id_jadwal = ?');
            $lama->execute([$idj]);
            $lama = $lama->fetch();
            $tidakBerubah = $lama && $lama['tanggal_tayang'] === $tgl && $lama['jam_mulai'] === $mulai;
        }

        $err = '';
        $d = explode('-', $tgl);
        if (!$film || !$stu->fetch()) {
            $err = 'Film dan studio wajib dipilih.';
        } elseif (count($d) !== 3 || !checkdate((int)$d[1], (int)$d[2], (int)$d[0])) {
            $err = 'Tanggal tayang tidak valid.';
        } elseif (!preg_match('/^\d{2}:\d{2}:\d{2}$/', $mulai)) {
            $err = 'Jam mulai wajib diisi.';
        } elseif ($harga < 0) {
            $err = 'Harga tiket tidak valid.';
        } elseif (!$tidakBerubah && strtotime($tgl . ' ' . $mulai) <= time()) {
            $err = 'Jadwal tidak boleh di masa lalu. Pilih tanggal dan jam yang belum lewat.';
        } else {
            // Jam selesai kosong => otomatis dari durasi film
            $selesai = $selesai === '' ? date('H:i:s', strtotime($mulai) + $film['durasi_menit'] * 60) : jam_penuh($selesai);
            if ($selesai <= $mulai) {
                $err = 'Jam selesai harus setelah jam mulai (jadwal tidak boleh melewati tengah malam).';
            } else {
                // Cek bentrok di studio dan tanggal yang sama
                $cek = $pdo->prepare('SELECT COUNT(*) FROM jadwal_tayang WHERE id_studio=? AND tanggal_tayang=? AND id_jadwal<>? AND jam_mulai < ? AND jam_selesai > ?');
                $cek->execute([$idStu, $tgl, $idj, $selesai, $mulai]);
                if ($cek->fetchColumn() > 0) $err = 'Jadwal bentrok dengan jadwal lain di studio yang sama.';
            }
        }
        if ($err) { flash('err', $err); header($back); exit; }

        try {
            $v = [$idFilm, $idStu, $tgl, $mulai, $selesai, $harga];
            if ($idj) {
                $v[] = $idj;
                $pdo->prepare('UPDATE jadwal_tayang SET id_film=?,id_studio=?,tanggal_tayang=?,jam_mulai=?,jam_selesai=?,harga_tiket=? WHERE id_jadwal=?')->execute($v);
                flash('ok', 'Jadwal berhasil diperbarui.');
            } else {
                $pdo->prepare('INSERT INTO jadwal_tayang (id_film,id_studio,tanggal_tayang,jam_mulai,jam_selesai,harga_tiket) VALUES (?,?,?,?,?,?)')->execute($v);
                flash('ok', 'Jadwal berhasil ditambahkan.');
            }
        } catch (PDOException $e) {
            flash('err', 'Gagal menyimpan. Jika jadwal sudah punya tiket terjual, studionya tidak bisa diubah.');
            header($back); exit;
        }
        header('Location: jadwal.php'); exit;
    }
}

// ---------- TAMPILAN ----------
$judul = 'Kelola Jadwal';
require __DIR__ . '/../includes/header.php';

if ($aksi === 'tambah' || $aksi === 'edit') {
    $j = ['id_jadwal'=>0,'id_film'=>0,'id_studio'=>0,'tanggal_tayang'=>date('Y-m-d', strtotime('+1 day')),'jam_mulai'=>'','jam_selesai'=>'','harga_tiket'=>40000];
    if ($aksi === 'edit') {
        $st = $pdo->prepare('SELECT * FROM jadwal_tayang WHERE id_jadwal = ?');
        $st->execute([$id]);
        $j = $st->fetch();
        if (!$j) { echo '<div class="alert err">Jadwal tidak ditemukan.</div>'; require __DIR__ . '/../includes/footer.php'; exit; }
    }
    $films   = $pdo->query('SELECT id_film, judul, durasi_menit FROM films ORDER BY judul')->fetchAll();
    $studios = $pdo->query('SELECT id_studio, nama_studio FROM studios ORDER BY nama_studio')->fetchAll();
    ?>
    <h1><?= $aksi === 'edit' ? 'Edit' : 'Tambah' ?> Jadwal</h1>
    <div class="card" style="max-width:560px">
      <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="simpan">
        <input type="hidden" name="id_jadwal" value="<?= (int)$j['id_jadwal'] ?>">
        <label>Film</label>
        <select name="id_film" required>
          <option value="">- pilih film -</option>
          <?php foreach ($films as $f): ?>
            <option value="<?= (int)$f['id_film'] ?>" <?= (int)$j['id_film'] === (int)$f['id_film'] ? 'selected' : '' ?>><?= e($f['judul']) ?> (<?= (int)$f['durasi_menit'] ?> mnt)</option>
          <?php endforeach; ?>
        </select>
        <label>Studio</label>
        <select name="id_studio" required>
          <option value="">- pilih studio -</option>
          <?php foreach ($studios as $s): ?>
            <option value="<?= (int)$s['id_studio'] ?>" <?= (int)$j['id_studio'] === (int)$s['id_studio'] ? 'selected' : '' ?>><?= e($s['nama_studio']) ?></option>
          <?php endforeach; ?>
        </select>
        <label>Tanggal Tayang</label><input type="date" name="tanggal_tayang" required value="<?= e($j['tanggal_tayang']) ?>" <?= $aksi === 'tambah' ? 'min="' . date('Y-m-d') . '"' : '' ?>>
        <label>Jam Mulai</label><input type="time" name="jam_mulai" required value="<?= e(substr($j['jam_mulai'], 0, 5)) ?>">
        <label>Jam Selesai (kosongkan = otomatis dari durasi film)</label><input type="time" name="jam_selesai" value="<?= e(substr($j['jam_selesai'], 0, 5)) ?>">
        <label>Harga Tiket (Rp)</label><input type="number" name="harga_tiket" min="0" step="1000" required value="<?= e((int)$j['harga_tiket']) ?>">
        <p><button class="btn" type="submit">Simpan</button> <a class="btn gray" href="jadwal.php">Batal</a></p>
      </form>
    </div>
    <?php
} else {
    $rows = $pdo->query('SELECT j.*, f.judul, s.nama_studio,
                (SELECT COUNT(*) FROM detail_tiket d WHERE d.id_jadwal = j.id_jadwal) AS terjual
            FROM jadwal_tayang j
            JOIN films f ON f.id_film = j.id_film
            JOIN studios s ON s.id_studio = j.id_studio
            ORDER BY j.tanggal_tayang DESC, j.jam_mulai')->fetchAll();
    ?>
    <h1>Kelola Jadwal Tayang</h1>
    <p><a class="btn" href="jadwal.php?aksi=tambah">+ Tambah Jadwal</a></p>
    <div class="table-wrap">
    <table>
      <tr><th>#</th><th>Film</th><th>Studio</th><th>Tanggal</th><th>Jam</th><th>Harga</th><th>Terjual</th><th>Aksi</th></tr>
      <?php foreach ($rows as $i => $r): ?>
        <tr>
          <td><?= $i + 1 ?></td>
          <td><?= e($r['judul']) ?></td>
          <td><?= e($r['nama_studio']) ?></td>
          <td><?= e(date('d-m-Y', strtotime($r['tanggal_tayang']))) ?></td>
          <td><?= e(substr($r['jam_mulai'], 0, 5)) ?> - <?= e(substr($r['jam_selesai'], 0, 5)) ?></td>
          <td>Rp <?= number_format((float)$r['harga_tiket'], 0, ',', '.') ?></td>
          <td><?= (int)$r['terjual'] ?></td>
          <td class="actions">
            <a class="btn small gray" href="jadwal.php?aksi=edit&id=<?= (int)$r['id_jadwal'] ?>">Edit</a>
            <form method="post" data-confirm="Hapus jadwal ini?">
              <?= csrf_field() ?>
              <input type="hidden" name="op" value="hapus">
              <input type="hidden" name="id_jadwal" value="<?= (int)$r['id_jadwal'] ?>">
              <button class="btn small danger" type="submit">Hapus</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$rows): ?><tr><td colspan="8">Belum ada jadwal.</td></tr><?php endif; ?>
    </table>
    </div>
    <?php
}
require __DIR__ . '/../includes/footer.php';
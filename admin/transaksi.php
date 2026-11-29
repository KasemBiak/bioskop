<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('admin');
bersihkan_kadaluarsa($pdo);

$statusList = ['pending', 'lunas', 'batal', 'kadaluarsa'];
// Perubahan status yang diizinkan admin: dari => [tujuan]
$boleh = ['pending' => ['lunas', 'batal'], 'lunas' => ['batal']];

// ---------- PROSES POST (Update status, Delete) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $op = $_POST['op'] ?? '';
    $idt = (int)($_POST['id'] ?? 0);

    if ($op === 'ubah') {
        $baru = $_POST['status'] ?? '';
        $st = $pdo->prepare('SELECT status_pembayaran FROM transaksi WHERE id_transaksi = ?');
        $st->execute([$idt]);
        $lama = $st->fetchColumn();
        if ($lama === false || !in_array($baru, $boleh[$lama] ?? [], true)) {
            flash('err', 'Perubahan status tidak diizinkan.');
        } else {
            try {
                $pdo->beginTransaction();
                $pdo->prepare('UPDATE transaksi SET status_pembayaran = ? WHERE id_transaksi = ? AND status_pembayaran = ?')->execute([$baru, $idt, $lama]);
                if ($baru === 'batal') $pdo->prepare('DELETE FROM detail_tiket WHERE id_transaksi = ?')->execute([$idt]); // bebaskan kursi
                $pdo->commit();
                flash('ok', 'Status transaksi diperbarui.');
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) $pdo->rollBack();
                flash('err', 'Gagal memperbarui status.');
            }
        }
    } elseif ($op === 'hapus') {
        // Hanya transaksi batal/kadaluarsa yang boleh dihapus (data penjualan tetap aman)
        $st = $pdo->prepare("DELETE FROM transaksi WHERE id_transaksi = ? AND status_pembayaran IN ('batal','kadaluarsa')");
        $st->execute([$idt]);
        flash($st->rowCount() ? 'ok' : 'err', $st->rowCount() ? 'Transaksi dihapus.' : 'Hanya transaksi batal/kadaluarsa yang bisa dihapus.');
    }
    $qs = isset($_POST['filter']) && in_array($_POST['filter'], $statusList, true) ? '?status=' . $_POST['filter'] : '';
    header('Location: transaksi.php' . $qs); exit;
}

// ---------- DATA ----------
$filter = $_GET['status'] ?? '';
$where = in_array($filter, $statusList, true) ? 'WHERE t.status_pembayaran = ' . $pdo->quote($filter) : '';
$rows = $pdo->query("SELECT t.*, u.nama_lengkap, u.email, f.judul, j.tanggal_tayang, j.jam_mulai, s.nama_studio,
        (SELECT GROUP_CONCAT(k.kode_kursi ORDER BY k.kode_kursi SEPARATOR ', ')
           FROM detail_tiket d JOIN kursi k ON k.id_kursi = d.id_kursi WHERE d.id_transaksi = t.id_transaksi) AS kursi
    FROM transaksi t
    JOIN users u ON u.id_user = t.id_user
    JOIN jadwal_tayang j ON j.id_jadwal = t.id_jadwal
    JOIN films f ON f.id_film = j.id_film
    JOIN studios s ON s.id_studio = j.id_studio
    $where ORDER BY t.id_transaksi DESC")->fetchAll();

$pendapatan = (float)$pdo->query("SELECT COALESCE(SUM(total_bayar),0) FROM transaksi WHERE status_pembayaran = 'lunas'")->fetchColumn();
$tiketTerjual = (int)$pdo->query("SELECT COUNT(*) FROM detail_tiket d JOIN transaksi t ON t.id_transaksi = d.id_transaksi WHERE t.status_pembayaran = 'lunas'")->fetchColumn();

$judul = 'Transaksi';
require __DIR__ . '/../includes/header.php';
?>
<h1>Transaksi &amp; Laporan</h1>
<div class="stats">
  <div class="card stat"><b><?= rupiah($pendapatan) ?></b>Total pendapatan (lunas)</div>
  <div class="card stat"><b><?= $tiketTerjual ?></b>Tiket terjual</div>
</div>

<form method="get" class="actions" style="margin-bottom:14px;max-width:320px">
  <select name="status" onchange="this.form.submit()">
    <option value="">Semua status</option>
    <?php foreach ($statusList as $s): ?><option value="<?= $s ?>" <?= $filter === $s ? 'selected' : '' ?>><?= ucfirst($s) ?></option><?php endforeach; ?>
  </select>
</form>

<div class="table-wrap">
<table>
  <tr><th>Kode</th><th>Penonton</th><th>Film / Jadwal</th><th>Kursi</th><th>Total</th><th>Status</th><th>Aksi</th></tr>
  <?php foreach ($rows as $r): $st = $r['status_pembayaran']; ?>
    <tr>
      <td><?= e($r['kode_booking']) ?><br><span class="muted"><?= e(date('d-m-Y H:i', strtotime($r['waktu_transaksi']))) ?></span></td>
      <td><?= e($r['nama_lengkap']) ?><br><span class="muted"><?= e($r['email']) ?></span></td>
      <td><?= e($r['judul']) ?><br><span class="muted"><?= e(date('d-m-Y', strtotime($r['tanggal_tayang']))) ?> <?= e(substr($r['jam_mulai'], 0, 5)) ?> &middot; <?= e($r['nama_studio']) ?></span></td>
      <td><?= e($r['kursi'] ?: '-') ?></td>
      <td><?= rupiah($r['total_bayar']) ?></td>
      <td><span class="badge"><?= e($st) ?></span></td>
      <td class="actions">
        <?php foreach ($boleh[$st] ?? [] as $tujuan): ?>
          <form method="post" data-confirm="Ubah status menjadi <?= $tujuan ?>?"><?= csrf_field() ?>
            <input type="hidden" name="op" value="ubah"><input type="hidden" name="id" value="<?= (int)$r['id_transaksi'] ?>">
            <input type="hidden" name="status" value="<?= $tujuan ?>"><input type="hidden" name="filter" value="<?= e($filter) ?>">
            <button class="btn small <?= $tujuan === 'batal' ? 'danger' : '' ?>" type="submit"><?= $tujuan === 'lunas' ? 'Tandai Lunas' : 'Batalkan' ?></button>
          </form>
        <?php endforeach; ?>
        <?php if (in_array($st, ['batal', 'kadaluarsa'], true)): ?>
          <form method="post" data-confirm="Hapus transaksi ini?"><?= csrf_field() ?>
            <input type="hidden" name="op" value="hapus"><input type="hidden" name="id" value="<?= (int)$r['id_transaksi'] ?>">
            <input type="hidden" name="filter" value="<?= e($filter) ?>">
            <button class="btn small gray" type="submit">Hapus</button>
          </form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="7">Belum ada transaksi.</td></tr><?php endif; ?>
</table>
</div>
<?php require __DIR__ . '/../includes/footer.php'; ?>

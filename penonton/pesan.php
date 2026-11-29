<?php
require_once __DIR__ . '/../includes/auth.php';
require_role('penonton');
bersihkan_kadaluarsa($pdo);

$MAX = 6;
$metodeList = ['qris' => 'QRIS', 'transfer_bank' => 'Transfer Bank', 'ewallet' => 'E-Wallet', 'kartu_kredit' => 'Kartu Kredit'];

$idj = (int)($_GET['jadwal'] ?? $_POST['id_jadwal'] ?? 0);
$st = $pdo->prepare('SELECT j.*, f.judul, s.nama_studio, s.tipe_studio
    FROM jadwal_tayang j JOIN films f ON f.id_film = j.id_film JOIN studios s ON s.id_studio = j.id_studio
    WHERE j.id_jadwal = ?');
$st->execute([$idj]);
$j = $st->fetch();
if (!$j) { flash('err', 'Jadwal tidak ditemukan.'); go('/index.php'); }

$mulaiTs = strtotime($j['tanggal_tayang'] . ' ' . $j['jam_mulai']);
$u = $pdo->prepare('SELECT tipe_member FROM users WHERE id_user = ?');
$u->execute([$_SESSION['user_id']]);
$diskonPersen = (($u->fetchColumn()) === 'vip') ? 10 : 0;   // member VIP diskon 10%

// ---------- PROSES PEMESANAN ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $kursi  = array_values(array_unique(array_map('intval', (array)($_POST['kursi'] ?? []))));
    $metode = $_POST['metode'] ?? '';
    $err = '';

    if ($mulaiTs <= time()) {
        $err = 'Jadwal ini sudah dimulai.';
    } elseif (count($kursi) < 1 || count($kursi) > $MAX) {
        $err = "Pilih 1 sampai $MAX kursi.";
    } elseif (!isset($metodeList[$metode])) {
        $err = 'Pilih metode pembayaran.';
    } else {
        // Kursi harus milik studio jadwal ini
        $ph = implode(',', array_fill(0, count($kursi), '?'));
        $c = $pdo->prepare("SELECT COUNT(*) FROM kursi WHERE id_studio = ? AND id_kursi IN ($ph)");
        $c->execute(array_merge([$j['id_studio']], $kursi));
        if ((int)$c->fetchColumn() !== count($kursi)) $err = 'Kursi tidak valid.';
    }

    if (!$err) {
        $harga  = (float)$j['harga_tiket'];
        $sub    = $harga * count($kursi);
        $diskon = round($sub * $diskonPersen / 100);
        $total  = $sub - $diskon;
        $kode   = 'BK' . date('ymd') . strtoupper(bin2hex(random_bytes(3)));
        $batas  = date('Y-m-d H:i:s', time() + 15 * 60);   // batas bayar 15 menit

        try {
            $pdo->beginTransaction();
            $pdo->prepare("INSERT INTO transaksi (kode_booking,id_user,id_jadwal,total_bayar,diskon_member,metode_pembayaran,status_pembayaran,batas_bayar) VALUES (?,?,?,?,?,?,'pending',?)")
                ->execute([$kode, $_SESSION['user_id'], $idj, $total, $diskon, $metode, $batas]);
            $idT = (int)$pdo->lastInsertId();
            $ins = $pdo->prepare('INSERT INTO detail_tiket (id_transaksi,id_jadwal,id_studio,id_kursi,harga_satuan) VALUES (?,?,?,?,?)');
            foreach ($kursi as $k) $ins->execute([$idT, $idj, $j['id_studio'], $k, $harga]);
            $pdo->commit();
            flash('ok', 'Pesanan dibuat. Selesaikan pembayaran sebelum batas waktu.');
            go('/penonton/bayar.php?id=' . $idT);
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            // 1062 = duplikat (jadwal, kursi): kursi sudah diambil orang lain
            $err = (($e->errorInfo[1] ?? 0) == 1062)
                ? 'Ada kursi yang baru saja dipesan orang lain. Silakan pilih kursi lain.'
                : 'Gagal membuat pesanan.';
        }
    }
    flash('err', $err);
}

// ---------- DATA DENAH KURSI ----------
$ks = $pdo->prepare('SELECT id_kursi, kode_kursi FROM kursi WHERE id_studio = ? ORDER BY LEFT(kode_kursi,1), CAST(SUBSTRING(kode_kursi,2) AS UNSIGNED)');
$ks->execute([$j['id_studio']]);
$baris = [];
foreach ($ks->fetchAll() as $k) $baris[substr($k['kode_kursi'], 0, 1)][] = $k;

$tk = $pdo->prepare('SELECT id_kursi FROM detail_tiket WHERE id_jadwal = ?');
$tk->execute([$idj]);
$terisi = array_map('intval', array_column($tk->fetchAll(), 'id_kursi'));

$judul = 'Pilih Kursi';
require __DIR__ . '/../includes/header.php';
?>
<h1><?= e($j['judul']) ?></h1>
<p class="muted">
  <?= e(date('d-m-Y', strtotime($j['tanggal_tayang']))) ?>, <?= e(substr($j['jam_mulai'], 0, 5)) ?> - <?= e(substr($j['jam_selesai'], 0, 5)) ?>
  &middot; <?= e($j['nama_studio']) ?> &middot; <?= rupiah($j['harga_tiket']) ?> / kursi
</p>

<?php if ($mulaiTs <= time()): ?>
  <div class="alert err">Jadwal ini sudah dimulai dan tidak bisa dipesan.</div>
<?php else: ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <input type="hidden" name="id_jadwal" value="<?= (int)$idj ?>">
  <div class="screen">LAYAR</div>
  <div class="seat-map">
    <?php foreach ($baris as $huruf => $list): ?>
      <div class="seat-row"><b><?= e($huruf) ?></b>
        <?php foreach ($list as $k): $t = in_array((int)$k['id_kursi'], $terisi, true); ?>
          <label class="seat<?= $t ? ' taken' : '' ?>">
            <input type="checkbox" name="kursi[]" value="<?= (int)$k['id_kursi'] ?>" <?= $t ? 'disabled' : '' ?>>
            <span title="<?= e($k['kode_kursi']) ?>"><?= e(substr($k['kode_kursi'], 1)) ?></span>
          </label>
        <?php endforeach; ?>
      </div>
    <?php endforeach; ?>
  </div>
  <div class="legend"><span>⬜ Tersedia</span><span>🟥 Dipilih</span><span>⬛ Terisi</span></div>

  <label>Metode Pembayaran</label>
  <select name="metode" required>
    <option value="">- pilih -</option>
    <?php foreach ($metodeList as $v => $label): ?><option value="<?= $v ?>"><?= e($label) ?></option><?php endforeach; ?>
  </select>

  <p style="margin-top:16px">
    Kursi dipilih: <b id="daftar">-</b><br>
    Subtotal: <span id="sub">Rp 0</span>
    <?php if ($diskonPersen): ?><br>Diskon member VIP (<?= $diskonPersen ?>%): <span id="disk">Rp 0</span><?php endif; ?><br>
    <b>Total: <span id="total">Rp 0</span></b>
  </p>
  <button class="btn" type="submit">Pesan Sekarang</button>
  <span class="muted">Maksimal <?= $MAX ?> kursi. Bayar dalam 15 menit.</span>
</form>

<script>
(function () {
  var MAX = <?= $MAX ?>, HARGA = <?= (float)$j['harga_tiket'] ?>, DISK = <?= (int)$diskonPersen ?>;
  var boxes = document.querySelectorAll('input[name="kursi[]"]');
  function rp(n) { return 'Rp ' + Math.round(n).toLocaleString('id-ID'); }
  function update() {
    var dipilih = document.querySelectorAll('input[name="kursi[]"]:checked');
    var sub = dipilih.length * HARGA, disk = Math.round(sub * DISK / 100);
    var nama = [];
    dipilih.forEach(function (b) { nama.push(b.nextElementSibling.title); });
    document.getElementById('daftar').textContent = nama.length ? nama.join(', ') : '-';
    document.getElementById('sub').textContent = rp(sub);
    var d = document.getElementById('disk'); if (d) d.textContent = '- ' + rp(disk);
    document.getElementById('total').textContent = rp(sub - disk);
  }
  boxes.forEach(function (b) {
    b.addEventListener('change', function () {
      if (document.querySelectorAll('input[name="kursi[]"]:checked').length > MAX) {
        b.checked = false; alert('Maksimal ' + MAX + ' kursi per pesanan.');
      }
      update();
    });
  });
  update();
})();
</script>
<?php endif; ?>
<?php require __DIR__ . '/../includes/footer.php'; ?>

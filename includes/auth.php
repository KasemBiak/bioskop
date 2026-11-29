<?php
// Dipanggil di SEMUA halaman: session, koneksi DB, dan fungsi bantu.
date_default_timezone_set('Asia/Jakarta');
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/db.php';

// BASE_URL otomatis: '' untuk http://bioskop.test, '/bioskop' untuk http://localhost/bioskop
$docRoot = str_replace('\\', '/', realpath($_SERVER['DOCUMENT_ROOT']));
$projDir = str_replace('\\', '/', realpath(__DIR__ . '/..'));
define('BASE_URL', stripos($projDir, $docRoot) === 0 ? rtrim(substr($projDir, strlen($docRoot)), '/') : '');

function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }

function is_login() { return isset($_SESSION['user_id']); }

function go($path) { header('Location: ' . BASE_URL . $path); exit; }

function home_by_role() {
    return (($_SESSION['role'] ?? '') === 'admin') ? '/admin/index.php' : '/index.php';
}

// Wajib login
function require_login() {
    if (!is_login()) go('/auth/login.php');
}

// Wajib login DAN role tertentu (admin / penonton)
function require_role($role) {
    require_login();
    if ($_SESSION['role'] !== $role) {
        http_response_code(403);
        die('403 - Anda tidak punya akses ke halaman ini.');
    }
}

// Flash message
function flash($tipe, $pesan) { $_SESSION['flash'] = [$tipe, $pesan]; }
function get_flash() {
    $f = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $f;
}

// CSRF
function csrf_token() {
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}
function csrf_field() { return '<input type="hidden" name="csrf" value="' . csrf_token() . '">'; }
function csrf_check() {
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(419);
        die('Token tidak valid. Muat ulang halaman.');
    }
}

// URL poster: mendukung link penuh (https://...) maupun path lokal (mis. assets/img/poster.jpg)
function poster_src($p) {
    $p = trim((string)$p);
    if ($p === '') return '';
    if (!preg_match('~^(https?:)?//|^data:~i', $p)) $p = BASE_URL . '/' . ltrim($p, '/');
    return str_replace("'", '%27', $p);
}

function rupiah($n) { return 'Rp ' . number_format((float)$n, 0, ',', '.'); }

// Transaksi pending yang lewat batas bayar => kadaluarsa, kursi dibebaskan.
function bersihkan_kadaluarsa($pdo) {
    $now = date('Y-m-d H:i:s');
    try {
        $pdo->beginTransaction();
        $pdo->prepare("DELETE d FROM detail_tiket d JOIN transaksi t ON t.id_transaksi = d.id_transaksi WHERE t.status_pembayaran = 'pending' AND t.batas_bayar < ?")->execute([$now]);
        $pdo->prepare("UPDATE transaksi SET status_pembayaran = 'kadaluarsa' WHERE status_pembayaran = 'pending' AND batas_bayar < ?")->execute([$now]);
        $pdo->commit();
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
    }
}

// Batalkan transaksi pending milik user, lalu bebaskan kursinya. Return true bila berhasil.
function batal_transaksi($pdo, $idTransaksi, $idUser) {
    try {
        $pdo->beginTransaction();
        $st = $pdo->prepare("UPDATE transaksi SET status_pembayaran = 'batal' WHERE id_transaksi = ? AND id_user = ? AND status_pembayaran = 'pending'");
        $st->execute([$idTransaksi, $idUser]);
        $ok = $st->rowCount() === 1;
        if ($ok) $pdo->prepare('DELETE FROM detail_tiket WHERE id_transaksi = ?')->execute([$idTransaksi]);
        $pdo->commit();
        return $ok;
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        return false;
    }
}

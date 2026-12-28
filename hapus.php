<?php
session_start();
if (!isset($_SESSION['id_user'])) {
    header('Location: login.php');
    exit;
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Metode permintaan tidak diizinkan.');
}

$idBarang = filter_input(INPUT_POST, 'id_barang', FILTER_VALIDATE_INT);
if (!$idBarang || $idBarang < 1) {
    http_response_code(400);
    exit('ID barang tidak valid.');
}

$token = (string) filter_input(INPUT_POST, 'token');
if (!isset($_SESSION['token_hapus_barang'])
    || !hash_equals($_SESSION['token_hapus_barang'], $token)) {
    http_response_code(403);
    exit('Form tidak valid. Silakan buka kembali daftar barang.');
}

require __DIR__ . '/config/koneksi.php';

try {
    $hapus = $pdo->prepare('DELETE FROM barang WHERE id_barang = ?');
    $hapus->execute([$idBarang]);

    if ($hapus->rowCount() === 1) {
        $_SESSION['pesan_hapus_barang'] = 'Barang berhasil dihapus.';
    } else {
        $_SESSION['pesan_hapus_barang'] = 'Barang tidak ditemukan.';
    }
} catch (PDOException $e) {
    $kodeError = (int) ($e->errorInfo[1] ?? 0);

    if ($kodeError === 1451) {
        $_SESSION['pesan_hapus_barang'] = 'Barang masih digunakan pada data lain sehingga tidak dapat dihapus.';
    } else {
        $_SESSION['pesan_hapus_barang'] = 'Barang gagal dihapus. Coba lagi.';
    }
}

header('Location: indeks.php', true, 303);
exit;
?>
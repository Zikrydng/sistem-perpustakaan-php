<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID buku tidak valid.');
    header('Location: buku.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id_buku, judul, sampul FROM buku WHERE id_buku = ? LIMIT 1");
$stmt->execute([$id]);
$buku = $stmt->fetch();

if (!$buku) {
    set_flash('error', 'Data buku tidak ditemukan.');
    header('Location: buku.php');
    exit;
}

try {
    $stmtDel = $pdo->prepare("DELETE FROM buku WHERE id_buku = ?");
    $stmtDel->execute([$id]);

    // Hapus file sampul dari folder uploads jika ada
    if (!empty($buku['sampul']) && file_exists('../uploads/' . $buku['sampul'])) {
        @unlink('../uploads/' . $buku['sampul']);
    }

    set_flash('success', 'Buku "' . $buku['judul'] . '" berhasil dihapus.');
} catch (PDOException $e) {
    set_flash('error', 'Buku tidak dapat dihapus karena masih memiliki riwayat transaksi peminjaman.');
}

header('Location: buku.php');
exit;

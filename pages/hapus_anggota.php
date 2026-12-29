<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID anggota tidak valid.');
    header('Location: anggota.php');
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM anggota WHERE id_anggota = ?");
    $stmt->execute([$id]);
    set_flash('success', 'Data anggota berhasil dihapus.');
} catch (PDOException $e) {
    set_flash('error', 'Anggota tidak dapat dihapus karena masih memiliki riwayat peminjaman.');
}

header('Location: anggota.php');
exit;

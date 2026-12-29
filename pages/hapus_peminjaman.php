<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID transaksi tidak valid.');
    header('Location: peminjaman.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id_buku, jumlah_pinjam, status FROM peminjaman WHERE id_peminjaman = ? LIMIT 1");
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    set_flash('error', 'Data transaksi tidak ditemukan.');
    header('Location: peminjaman.php');
    exit;
}

try {
    $pdo->beginTransaction();

    // Jika transaksi yang dihapus masih berstatus Dipinjam, kembalikan stok bukunya
    if ($trx['status'] === 'Dipinjam') {
        $stmtStok = $pdo->prepare("UPDATE buku SET stok = stok + ? WHERE id_buku = ?");
        $stmtStok->execute([(int)$trx['jumlah_pinjam'], (int)$trx['id_buku']]);
    }

    $stmtDel = $pdo->prepare("DELETE FROM peminjaman WHERE id_peminjaman = ?");
    $stmtDel->execute([$id]);

    $pdo->commit();
    set_flash('success', 'Catatan transaksi peminjaman berhasil dihapus.');
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    set_flash('error', 'Gagal menghapus transaksi.');
}

header('Location: peminjaman.php');
exit;

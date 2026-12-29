<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

// Statistik utama perpustakaan
$totalBuku      = (int)$pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$totalStok      = (int)$pdo->query("SELECT COALESCE(SUM(stok), 0) FROM buku")->fetchColumn();
$totalAnggota   = (int)$pdo->query("SELECT COUNT(*) FROM anggota")->fetchColumn();
$sedangDipinjam = (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam'")->fetchColumn();
$terlambat      = (int)$pdo->query("SELECT COUNT(*) FROM peminjaman WHERE status = 'Dipinjam' AND tanggal_jatuh_tempo < CURDATE()")->fetchColumn();

// 5 Transaksi peminjaman terbaru
$stmtRecent = $pdo->query(
    "SELECT p.*, b.judul AS judul_buku, b.kode_buku, a.nama_anggota, a.kode_anggota
     FROM peminjaman p
     INNER JOIN buku b ON p.id_buku = b.id_buku
     INNER JOIN anggota a ON p.id_anggota = a.id_anggota
     ORDER BY p.created_at DESC
     LIMIT 5"
);
$transaksiTerbaru = $stmtRecent->fetchAll();

$pageTitle  = 'Dashboard Petugas';
$activeMenu = 'dashboard';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Dashboard Perpustakaan</h1>
            <p>Halo, <strong><?= e($_SESSION['nama_lengkap'] ?? 'Petugas') ?></strong>! Berikut ringkasan aktivitas perpustakaan hari ini.</p>
        </div>
        <div class="action-group">
            <a href="tambah.php" class="btn btn-primary">+ Tambah Buku</a>
            <a href="tambah_peminjaman.php" class="btn btn-secondary">+ Transaksi Pinjam</a>
        </div>
    </div>

    <div class="stats-grid">
        <article class="stat-card">
            <div class="stat-label">Total Judul Buku</div>
            <div class="stat-value"><?= $totalBuku ?></div>
            <div class="stat-desc">Total <?= $totalStok ?> eksemplar fisik tersedia</div>
        </article>

        <article class="stat-card accent-blue">
            <div class="stat-label">Total Anggota</div>
            <div class="stat-value"><?= $totalAnggota ?></div>
            <div class="stat-desc">Anggota terdaftar di perpustakaan</div>
        </article>

        <article class="stat-card accent-amber">
            <div class="stat-label">Sedang Dipinjam</div>
            <div class="stat-value"><?= $sedangDipinjam ?></div>
            <div class="stat-desc">Transaksi peminjaman aktif</div>
        </article>

        <article class="stat-card accent-rose">
            <div class="stat-label">Jatuh Tempo / Terlambat</div>
            <div class="stat-value"><?= $terlambat ?></div>
            <div class="stat-desc">Buku melewati batas pengembalian</div>
        </article>
    </div>

    <div class="card">
        <div class="card-title">
            <span>Transaksi Peminjaman Terbaru</span>
            <a href="peminjaman.php" class="btn btn-outline btn-sm">Lihat Semua Transaksi &rarr;</a>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>Kode Transaksi</th>
                        <th>Peminjam</th>
                        <th>Judul Buku</th>
                        <th>Tgl Pinjam</th>
                        <th>Jatuh Tempo</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($transaksiTerbaru)): ?>
                        <tr>
                            <td colspan="7" style="text-align:center;">Belum ada data transaksi peminjaman.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($transaksiTerbaru as $trx): ?>
                            <?php
                            $isLate = ($trx['status'] === 'Dipinjam' && $trx['tanggal_jatuh_tempo'] < date('Y-m-d'));
                            ?>
                            <tr>
                                <td><strong><?= e($trx['kode_transaksi']) ?></strong></td>
                                <td><?= e($trx['nama_anggota']) ?> <small>(<?= e($trx['kode_anggota']) ?>)</small></td>
                                <td><?= e($trx['judul_buku']) ?></td>
                                <td><?= format_tanggal($trx['tanggal_pinjam']) ?></td>
                                <td><?= format_tanggal($trx['tanggal_jatuh_tempo']) ?></td>
                                <td>
                                    <?php if ($trx['status'] === 'Dikembalikan'): ?>
                                        <span class="badge badge-success">Dikembalikan</span>
                                    <?php elseif ($isLate): ?>
                                        <span class="badge badge-danger">Terlambat</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Dipinjam</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($trx['status'] === 'Dipinjam'): ?>
                                        <a href="kembali_peminjaman.php?id=<?= (int)$trx['id_peminjaman'] ?>" class="btn btn-primary btn-sm">
                                            Proses Kembali
                                        </a>
                                    <?php else: ?>
                                        <span class="form-hint">Selesai</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

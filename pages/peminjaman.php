<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$keyword = trim($_GET['q'] ?? '');
$status  = trim($_GET['status'] ?? '');

$sql = "SELECT p.*, b.kode_buku, b.judul AS judul_buku, a.kode_anggota, a.nama_anggota, u.nama_lengkap AS nama_petugas
        FROM peminjaman p
        INNER JOIN buku b ON p.id_buku = b.id_buku
        INNER JOIN anggota a ON p.id_anggota = a.id_anggota
        INNER JOIN users u ON p.id_user = u.id_user
        WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (p.kode_transaksi LIKE ? OR b.judul LIKE ? OR a.nama_anggota LIKE ? OR a.kode_anggota LIKE ?)";
    $like = "%{$keyword}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($status === 'Dipinjam' || $status === 'Dikembalikan') {
    $sql .= " AND p.status = ?";
    $params[] = $status;
}

$sql .= " ORDER BY p.id_peminjaman DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarTransaksi = $stmt->fetchAll();

$pageTitle  = 'Pencatatan Peminjaman & Pengembalian';
$activeMenu = 'peminjaman';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Peminjaman &amp; Pengembalian Buku</h1>
            <p>Catat sirkulasi peminjaman buku baru dan proses pengembalian beserta perhitungan denda otomatis.</p>
        </div>
        <a href="tambah_peminjaman.php" class="btn btn-primary">+ Catat Peminjaman Baru</a>
    </div>

    <form method="GET" action="peminjaman.php" class="filter-bar">
        <input
            type="text"
            name="q"
            placeholder="Cari kode transaksi, judul buku, atau nama anggota..."
            value="<?= e($keyword) ?>"
        >
        <select name="status" aria-label="Filter Status Peminjaman">
            <option value="">-- Semua Status --</option>
            <option value="Dipinjam" <?= $status === 'Dipinjam' ? 'selected' : '' ?>>Dipinjam</option>
            <option value="Dikembalikan" <?= $status === 'Dikembalikan' ? 'selected' : '' ?>>Dikembalikan</option>
        </select>
        <button type="submit" class="btn btn-secondary">Filter &amp; Cari</button>
        <?php if ($keyword !== '' || $status !== ''): ?>
            <a href="peminjaman.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Transaksi</th>
                    <th>Anggota</th>
                    <th>Buku (Jml)</th>
                    <th>Tgl Pinjam</th>
                    <th>Jatuh Tempo</th>
                    <th>Tgl Kembali</th>
                    <th>Denda</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarTransaksi)): ?>
                    <tr>
                        <td colspan="10" style="text-align:center;">Belum ada catatan peminjaman yang sesuai.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarTransaksi as $i => $trx): ?>
                        <?php
                        $isLate = ($trx['status'] === 'Dipinjam' && $trx['tanggal_jatuh_tempo'] < date('Y-m-d'));
                        ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td>
                                <strong><?= e($trx['kode_transaksi']) ?></strong><br>
                                <small class="form-hint">Petugas: <?= e($trx['nama_petugas']) ?></small>
                            </td>
                            <td>
                                <strong><?= e($trx['nama_anggota']) ?></strong><br>
                                <small class="form-hint"><?= e($trx['kode_anggota']) ?></small>
                            </td>
                            <td>
                                <strong><?= e($trx['judul_buku']) ?></strong><br>
                                <small class="form-hint"><?= e($trx['kode_buku']) ?> &bull; <?= (int)$trx['jumlah_pinjam'] ?> eks</small>
                            </td>
                            <td><?= format_tanggal($trx['tanggal_pinjam']) ?></td>
                            <td><?= format_tanggal($trx['tanggal_jatuh_tempo']) ?></td>
                            <td><?= format_tanggal($trx['tanggal_kembali']) ?></td>
                            <td><?= format_rupiah((int)$trx['denda']) ?></td>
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
                                <div class="action-group">
                                    <?php if ($trx['status'] === 'Dipinjam'): ?>
                                        <a href="kembali_peminjaman.php?id=<?= (int)$trx['id_peminjaman'] ?>" class="btn btn-primary btn-sm">
                                            Kembalikan
                                        </a>
                                    <?php endif; ?>
                                    <a
                                        href="hapus_peminjaman.php?id=<?= (int)$trx['id_peminjaman'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Hapus catatan transaksi <?= e($trx['kode_transaksi']) ?>?');"
                                    >
                                        Hapus
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

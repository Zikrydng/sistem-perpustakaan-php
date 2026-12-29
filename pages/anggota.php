<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$keyword = trim($_GET['q'] ?? '');
$status  = trim($_GET['status'] ?? '');

$sql = "SELECT * FROM anggota WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (nama_anggota LIKE ? OR kode_anggota LIKE ? OR no_hp LIKE ?)";
    $like = "%{$keyword}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($status === 'Aktif' || $status === 'Nonaktif') {
    $sql .= " AND status_aktif = ?";
    $params[] = $status;
}

$sql .= " ORDER BY id_anggota DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarAnggota = $stmt->fetchAll();

$pageTitle  = 'Manajemen Data Anggota';
$activeMenu = 'anggota';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Manajemen Data Anggota</h1>
            <p>Kelola data anggota perpustakaan yang berhak melakukan peminjaman buku.</p>
        </div>
        <a href="tambah_anggota.php" class="btn btn-primary">+ Tambah Anggota</a>
    </div>

    <form method="GET" action="anggota.php" class="filter-bar">
        <input
            type="text"
            name="q"
            placeholder="Cari kode anggota, nama, atau nomor HP..."
            value="<?= e($keyword) ?>"
        >
        <select name="status" aria-label="Filter Status Keanggotaan">
            <option value="">-- Semua Status --</option>
            <option value="Aktif" <?= $status === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
            <option value="Nonaktif" <?= $status === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
        </select>
        <button type="submit" class="btn btn-secondary">Cari Anggota</button>
        <?php if ($keyword !== '' || $status !== ''): ?>
            <a href="anggota.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Kode Anggota</th>
                    <th>Nama Lengkap</th>
                    <th>Jenis Kelamin</th>
                    <th>No. HP</th>
                    <th>Alamat</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarAnggota)): ?>
                    <tr>
                        <td colspan="8" style="text-align:center;">Tidak ada data anggota ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarAnggota as $i => $agt): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><strong><?= e($agt['kode_anggota']) ?></strong></td>
                            <td><strong><?= e($agt['nama_anggota']) ?></strong></td>
                            <td><?= e($agt['jenis_kelamin']) ?></td>
                            <td><?= e($agt['no_hp']) ?></td>
                            <td><?= e($agt['alamat']) ?></td>
                            <td>
                                <?php if ($agt['status_aktif'] === 'Aktif'): ?>
                                    <span class="badge badge-success">Aktif</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">Nonaktif</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="edit_anggota.php?id=<?= (int)$agt['id_anggota'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a
                                        href="hapus_anggota.php?id=<?= (int)$agt['id_anggota'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus anggota "<?= e($agt['nama_anggota']) ?>"?');"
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

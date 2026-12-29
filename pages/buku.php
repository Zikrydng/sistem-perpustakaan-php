<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$keyword    = trim($_GET['q'] ?? '');
$kategoriId = trim($_GET['kategori'] ?? '');

$daftarKategori = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetchAll();

// Query relasi tabel buku dan kategori menggunakan Prepared Statement
$sql = "SELECT b.*, k.nama_kategori
        FROM buku b
        INNER JOIN kategori k ON b.id_kategori = k.id_kategori
        WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ? OR b.penerbit LIKE ?)";
    $like = "%{$keyword}%";
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
    $params[] = $like;
}

if ($kategoriId !== '' && ctype_digit($kategoriId)) {
    $sql .= " AND b.id_kategori = ?";
    $params[] = (int)$kategoriId;
}

$sql .= " ORDER BY b.id_buku DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$daftarBuku = $stmt->fetchAll();

$pageTitle  = 'Manajemen Data Buku';
$activeMenu = 'buku';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Manajemen Data Buku</h1>
            <p>Kelola katalog buku perpustakaan, stok eksemplar, kategori, dan sampul buku.</p>
        </div>
        <a href="tambah.php" class="btn btn-primary">+ Tambah Buku Baru</a>
    </div>

    <form method="GET" action="buku.php" class="filter-bar">
        <input
            type="text"
            name="q"
            placeholder="Cari kode buku, judul, penulis, atau penerbit..."
            value="<?= e($keyword) ?>"
        >
        <select name="kategori" aria-label="Filter Kategori">
            <option value="">-- Semua Kategori --</option>
            <?php foreach ($daftarKategori as $kat): ?>
                <option value="<?= (int)$kat['id_kategori'] ?>" <?= $kategoriId === (string)$kat['id_kategori'] ? 'selected' : '' ?>>
                    <?= e($kat['nama_kategori']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-secondary">Filter &amp; Cari</button>
        <?php if ($keyword !== '' || $kategoriId !== ''): ?>
            <a href="buku.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <div class="table-responsive">
        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Sampul</th>
                    <th>Kode</th>
                    <th>Judul Buku</th>
                    <th>Kategori</th>
                    <th>Penulis &amp; Penerbit</th>
                    <th>Tahun</th>
                    <th>Stok</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($daftarBuku)): ?>
                    <tr>
                        <td colspan="9" style="text-align:center;">Tidak ada data buku yang ditemukan.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($daftarBuku as $index => $buku): ?>
                        <tr>
                            <td><?= $index + 1 ?></td>
                            <td>
                                <?php if (!empty($buku['sampul']) && file_exists('../uploads/' . $buku['sampul'])): ?>
                                    <img src="../uploads/<?= e($buku['sampul']) ?>" alt="Sampul" class="table-thumb">
                                <?php else: ?>
                                    <span class="form-hint">Tanpa foto</span>
                                <?php endif; ?>
                            </td>
                            <td><strong><?= e($buku['kode_buku']) ?></strong></td>
                            <td><strong><?= e($buku['judul']) ?></strong></td>
                            <td><span class="badge badge-info"><?= e($buku['nama_kategori']) ?></span></td>
                            <td>
                                <?= e($buku['penulis']) ?><br>
                                <small class="form-hint"><?= e($buku['penerbit']) ?></small>
                            </td>
                            <td><?= e($buku['tahun_terbit']) ?></td>
                            <td>
                                <?php if ((int)$buku['stok'] > 0): ?>
                                    <span class="badge badge-success"><?= (int)$buku['stok'] ?> eks</span>
                                <?php else: ?>
                                    <span class="badge badge-danger">0 eks</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="action-group">
                                    <a href="edit.php?id=<?= (int)$buku['id_buku'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                    <a
                                        href="hapus.php?id=<?= (int)$buku['id_buku'] ?>"
                                        class="btn btn-danger btn-sm"
                                        onclick="return confirm('Yakin ingin menghapus buku "<?= e($buku['judul']) ?>"?');"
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

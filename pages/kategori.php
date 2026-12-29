<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$errors   = [];
$editData = null;

// Mode Edit jika ada parameter ?edit=ID
if (isset($_GET['edit']) && ctype_digit($_GET['edit'])) {
    $stmtEdit = $pdo->prepare("SELECT * FROM kategori WHERE id_kategori = ? LIMIT 1");
    $stmtEdit->execute([(int)$_GET['edit']]);
    $editData = $stmtEdit->fetch();
}

// Proses Hapus Kategori
if (isset($_GET['hapus']) && ctype_digit($_GET['hapus'])) {
    $hapusId = (int)$_GET['hapus'];
    try {
        $stmtDel = $pdo->prepare("DELETE FROM kategori WHERE id_kategori = ?");
        $stmtDel->execute([$hapusId]);
        set_flash('success', 'Kategori berhasil dihapus.');
    } catch (PDOException $e) {
        set_flash('error', 'Kategori tidak dapat dihapus karena masih digunakan oleh data buku.');
    }
    header('Location: kategori.php');
    exit;
}

// Proses Tambah / Update Kategori
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idKategori   = trim($_POST['id_kategori'] ?? '');
    $namaKategori = trim($_POST['nama_kategori'] ?? '');
    $deskripsi    = trim($_POST['deskripsi'] ?? '');

    if ($namaKategori === '') {
        $errors[] = 'Nama kategori wajib diisi.';
    }

    if (empty($errors)) {
        if ($idKategori !== '' && ctype_digit($idKategori)) {
            // Update
            $stmtCek = $pdo->prepare("SELECT id_kategori FROM kategori WHERE nama_kategori = ? AND id_kategori != ?");
            $stmtCek->execute([$namaKategori, (int)$idKategori]);
            if ($stmtCek->fetch()) {
                $errors[] = 'Nama kategori sudah ada.';
            } else {
                $stmtUpd = $pdo->prepare("UPDATE kategori SET nama_kategori = ?, deskripsi = ? WHERE id_kategori = ?");
                $stmtUpd->execute([$namaKategori, $deskripsi, (int)$idKategori]);
                set_flash('success', 'Kategori berhasil diperbarui.');
                header('Location: kategori.php');
                exit;
            }
        } else {
            // Create
            $stmtCek = $pdo->prepare("SELECT id_kategori FROM kategori WHERE nama_kategori = ?");
            $stmtCek->execute([$namaKategori]);
            if ($stmtCek->fetch()) {
                $errors[] = 'Nama kategori sudah terdaftar.';
            } else {
                $stmtIns = $pdo->prepare("INSERT INTO kategori (nama_kategori, deskripsi) VALUES (?, ?)");
                $stmtIns->execute([$namaKategori, $deskripsi]);
                set_flash('success', 'Kategori baru berhasil ditambahkan.');
                header('Location: kategori.php');
                exit;
            }
        }
    }
}

// Ambil semua kategori beserta jumlah bukunya (LEFT JOIN + GROUP BY)
$daftarKategori = $pdo->query(
    "SELECT k.*, COUNT(b.id_buku) AS jumlah_buku
     FROM kategori k
     LEFT JOIN buku b ON k.id_kategori = b.id_kategori
     GROUP BY k.id_kategori
     ORDER BY k.nama_kategori ASC"
)->fetchAll();

$pageTitle  = 'Manajemen Kategori Buku';
$activeMenu = 'kategori';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Manajemen Kategori Buku</h1>
            <p>Kelola pengelompokan kategori koleksi buku perpustakaan.</p>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error" role="alert">
            <?php foreach ($errors as $err): ?>
                <div><?= e($err) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <div class="split-grid">
        <div class="card">
            <h2 class="card-title">
                <span><?= $editData ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></span>
            </h2>
            <form method="POST" action="kategori.php">
                <?php if ($editData): ?>
                    <input type="hidden" name="id_kategori" value="<?= (int)$editData['id_kategori'] ?>">
                <?php endif; ?>

                <div class="form-group">
                    <label for="nama_kategori">Nama Kategori *</label>
                    <input
                        type="text"
                        id="nama_kategori"
                        name="nama_kategori"
                        required
                        placeholder="Contoh: Teknologi Informasi"
                        value="<?= e($_POST['nama_kategori'] ?? ($editData['nama_kategori'] ?? '')) ?>"
                    >
                </div>

                <div class="form-group">
                    <label for="deskripsi">Deskripsi Singkat</label>
                    <textarea
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        placeholder="Keterangan ruang lingkup kategori..."
                    ><?= e($_POST['deskripsi'] ?? ($editData['deskripsi'] ?? '')) ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">
                        <?= $editData ? 'Update Kategori' : 'Simpan Kategori' ?>
                    </button>
                    <?php if ($editData): ?>
                        <a href="kategori.php" class="btn btn-outline">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="table-responsive">
            <table>
                <thead>
                    <tr>
                        <th>No</th>
                        <th>Nama Kategori</th>
                        <th>Deskripsi</th>
                        <th>Jumlah Buku</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($daftarKategori)): ?>
                        <tr>
                            <td colspan="5" style="text-align:center;">Belum ada data kategori.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($daftarKategori as $i => $kat): ?>
                            <tr>
                                <td><?= $i + 1 ?></td>
                                <td><strong><?= e($kat['nama_kategori']) ?></strong></td>
                                <td><?= e($kat['deskripsi'] ?: '-') ?></td>
                                <td><span class="badge badge-info"><?= (int)$kat['jumlah_buku'] ?> judul</span></td>
                                <td>
                                    <div class="action-group">
                                        <a href="kategori.php?edit=<?= (int)$kat['id_kategori'] ?>" class="btn btn-warning btn-sm">Edit</a>
                                        <a
                                            href="kategori.php?hapus=<?= (int)$kat['id_kategori'] ?>"
                                            class="btn btn-danger btn-sm"
                                            onclick="return confirm('Yakin ingin menghapus kategori "<?= e($kat['nama_kategori']) ?>"?');"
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
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

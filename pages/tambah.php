<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$daftarKategori = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC")->fetchAll();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeBuku    = strtoupper(trim($_POST['kode_buku'] ?? ''));
    $judul       = trim($_POST['judul'] ?? '');
    $penulis     = trim($_POST['penulis'] ?? '');
    $penerbit    = trim($_POST['penerbit'] ?? '');
    $tahunTerbit = trim($_POST['tahun_terbit'] ?? '');
    $idKategori  = trim($_POST['id_kategori'] ?? '');
    $stok        = (int)($_POST['stok'] ?? 0);

    if ($kodeBuku === '') {
        $errors[] = 'Kode buku wajib diisi.';
    }
    if ($judul === '') {
        $errors[] = 'Judul buku wajib diisi.';
    }
    if ($penulis === '') {
        $errors[] = 'Nama penulis wajib diisi.';
    }
    if ($penerbit === '') {
        $errors[] = 'Nama penerbit wajib diisi.';
    }
    if (!ctype_digit($tahunTerbit) || (int)$tahunTerbit < 1900 || (int)$tahunTerbit > (int)date('Y') + 1) {
        $errors[] = 'Tahun terbit tidak valid.';
    }
    if (!ctype_digit($idKategori)) {
        $errors[] = 'Kategori buku wajib dipilih.';
    }
    if ($stok < 0) {
        $errors[] = 'Stok buku tidak boleh bernilai negatif.';
    }

    // Cek keunikan kode buku
    if (empty($errors)) {
        $stmtCek = $pdo->prepare("SELECT id_buku FROM buku WHERE kode_buku = ? LIMIT 1");
        $stmtCek->execute([$kodeBuku]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Kode buku sudah digunakan. Gunakan kode buku lain.';
        }
    }

    // Proses upload sampul jika tidak ada error validasi form
    $namaFileSampul = null;
    if (empty($errors) && isset($_FILES['sampul'])) {
        $uploadResult = upload_sampul_buku($_FILES['sampul'], '../uploads/');
        if (!$uploadResult['success']) {
            $errors[] = $uploadResult['error'];
        } else {
            $namaFileSampul = $uploadResult['filename'];
        }
    }

    if (empty($errors)) {
        $stmtInsert = $pdo->prepare(
            "INSERT INTO buku (kode_buku, judul, penulis, penerbit, tahun_terbit, id_kategori, stok, sampul)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );
        $stmtInsert->execute([
            $kodeBuku,
            $judul,
            $penulis,
            $penerbit,
            (int)$tahunTerbit,
            (int)$idKategori,
            $stok,
            $namaFileSampul,
        ]);

        set_flash('success', 'Data buku baru berhasil ditambahkan.');
        header('Location: buku.php');
        exit;
    }
}

$pageTitle  = 'Tambah Buku Baru';
$activeMenu = 'buku';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Tambah Data Buku</h1>
            <p>Isi formulir berikut untuk menambahkan koleksi buku baru ke perpustakaan.</p>
        </div>
        <a href="buku.php" class="btn btn-outline">&larr; Kembali ke Data Buku</a>
    </div>

    <div class="card">
        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul style="margin-left: 1.1rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="tambah.php" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_buku">Kode Buku *</label>
                    <input type="text" id="kode_buku" name="kode_buku" required placeholder="Contoh: BK-007" value="<?= e($_POST['kode_buku'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="id_kategori">Kategori Buku *</label>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($daftarKategori as $kat): ?>
                            <option value="<?= (int)$kat['id_kategori'] ?>" <?= ($_POST['id_kategori'] ?? '') === (string)$kat['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="judul">Judul Buku *</label>
                    <input type="text" id="judul" name="judul" required placeholder="Masukkan judul lengkap buku" value="<?= e($_POST['judul'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="penulis">Penulis *</label>
                    <input type="text" id="penulis" name="penulis" required placeholder="Nama pengarang / penulis" value="<?= e($_POST['penulis'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="penerbit">Penerbit *</label>
                    <input type="text" id="penerbit" name="penerbit" required placeholder="Nama penerbit" value="<?= e($_POST['penerbit'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="tahun_terbit">Tahun Terbit *</label>
                    <input type="number" id="tahun_terbit" name="tahun_terbit" required min="1900" max="<?= date('Y') + 1 ?>" value="<?= e($_POST['tahun_terbit'] ?? date('Y')) ?>">
                </div>

                <div class="form-group">
                    <label for="stok">Jumlah Stok (Eksemplar) *</label>
                    <input type="number" id="stok" name="stok" required min="0" value="<?= e($_POST['stok'] ?? '1') ?>">
                </div>

                <div class="form-group full-width">
                    <label for="sampul">Foto Sampul Buku (Opsional)</label>
                    <input type="file" id="sampul" name="sampul" accept=".jpg,.jpeg,.png,.webp">
                    <span class="form-hint">Format yang diizinkan: JPG, JPEG, PNG, WEBP. Ukuran maksimal 2 MB.</span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Data Buku</button>
                <a href="buku.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

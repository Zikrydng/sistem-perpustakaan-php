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

$stmtBuku = $pdo->prepare("SELECT * FROM buku WHERE id_buku = ? LIMIT 1");
$stmtBuku->execute([$id]);
$buku = $stmtBuku->fetch();

if (!$buku) {
    set_flash('error', 'Data buku tidak ditemukan.');
    header('Location: buku.php');
    exit;
}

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

    if ($kodeBuku === '') $errors[] = 'Kode buku wajib diisi.';
    if ($judul === '') $errors[] = 'Judul buku wajib diisi.';
    if ($penulis === '') $errors[] = 'Nama penulis wajib diisi.';
    if ($penerbit === '') $errors[] = 'Nama penerbit wajib diisi.';
    if (!ctype_digit($tahunTerbit) || (int)$tahunTerbit < 1900 || (int)$tahunTerbit > (int)date('Y') + 1) {
        $errors[] = 'Tahun terbit tidak valid.';
    }
    if (!ctype_digit($idKategori)) $errors[] = 'Kategori buku wajib dipilih.';
    if ($stok < 0) $errors[] = 'Stok tidak boleh negatif.';

    // Cek duplikasi kode buku kecuali milik buku ini sendiri
    if (empty($errors)) {
        $stmtCek = $pdo->prepare("SELECT id_buku FROM buku WHERE kode_buku = ? AND id_buku != ? LIMIT 1");
        $stmtCek->execute([$kodeBuku, $id]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Kode buku sudah dipakai oleh buku lain.';
        }
    }

    $namaFileSampul = $buku['sampul'];
    if (empty($errors) && isset($_FILES['sampul']) && $_FILES['sampul']['error'] !== UPLOAD_ERR_NO_FILE) {
        $uploadResult = upload_sampul_buku($_FILES['sampul'], '../uploads/');
        if (!$uploadResult['success']) {
            $errors[] = $uploadResult['error'];
        } else {
            // Hapus sampul lama jika ada
            if (!empty($buku['sampul']) && file_exists('../uploads/' . $buku['sampul'])) {
                @unlink('../uploads/' . $buku['sampul']);
            }
            $namaFileSampul = $uploadResult['filename'];
        }
    }

    if (empty($errors)) {
        $stmtUpdate = $pdo->prepare(
            "UPDATE buku
             SET kode_buku = ?, judul = ?, penulis = ?, penerbit = ?, tahun_terbit = ?, id_kategori = ?, stok = ?, sampul = ?
             WHERE id_buku = ?"
        );
        $stmtUpdate->execute([
            $kodeBuku,
            $judul,
            $penulis,
            $penerbit,
            (int)$tahunTerbit,
            (int)$idKategori,
            $stok,
            $namaFileSampul,
            $id,
        ]);

        set_flash('success', 'Data buku berhasil diperbarui.');
        header('Location: buku.php');
        exit;
    }
}

$pageTitle  = 'Edit Data Buku';
$activeMenu = 'buku';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Edit Data Buku</h1>
            <p>Perbarui informasi detail atau sampul untuk buku <strong><?= e($buku['judul']) ?></strong>.</p>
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

        <form method="POST" action="edit.php?id=<?= (int)$buku['id_buku'] ?>" enctype="multipart/form-data">
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_buku">Kode Buku *</label>
                    <input type="text" id="kode_buku" name="kode_buku" required value="<?= e($_POST['kode_buku'] ?? $buku['kode_buku']) ?>">
                </div>

                <div class="form-group">
                    <label for="id_kategori">Kategori Buku *</label>
                    <?php $selectedKat = (string)($_POST['id_kategori'] ?? $buku['id_kategori']); ?>
                    <select id="id_kategori" name="id_kategori" required>
                        <option value="">-- Pilih Kategori --</option>
                        <?php foreach ($daftarKategori as $kat): ?>
                            <option value="<?= (int)$kat['id_kategori'] ?>" <?= $selectedKat === (string)$kat['id_kategori'] ? 'selected' : '' ?>>
                                <?= e($kat['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="judul">Judul Buku *</label>
                    <input type="text" id="judul" name="judul" required value="<?= e($_POST['judul'] ?? $buku['judul']) ?>">
                </div>

                <div class="form-group">
                    <label for="penulis">Penulis *</label>
                    <input type="text" id="penulis" name="penulis" required value="<?= e($_POST['penulis'] ?? $buku['penulis']) ?>">
                </div>

                <div class="form-group">
                    <label for="penerbit">Penerbit *</label>
                    <input type="text" id="penerbit" name="penerbit" required value="<?= e($_POST['penerbit'] ?? $buku['penerbit']) ?>">
                </div>

                <div class="form-group">
                    <label for="tahun_terbit">Tahun Terbit *</label>
                    <input type="number" id="tahun_terbit" name="tahun_terbit" required min="1900" max="<?= date('Y') + 1 ?>" value="<?= e($_POST['tahun_terbit'] ?? $buku['tahun_terbit']) ?>">
                </div>

                <div class="form-group">
                    <label for="stok">Jumlah Stok *</label>
                    <input type="number" id="stok" name="stok" required min="0" value="<?= e($_POST['stok'] ?? $buku['stok']) ?>">
                </div>

                <div class="form-group full-width">
                    <label for="sampul">Ganti Sampul Buku (Opsional)</label>
                    <?php if (!empty($buku['sampul']) && file_exists('../uploads/' . $buku['sampul'])): ?>
                        <div style="margin-bottom: 0.6rem;">
                            <img src="../uploads/<?= e($buku['sampul']) ?>" alt="Sampul saat ini" class="table-thumb" style="width: 80px; height: 110px;">
                        </div>
                    <?php endif; ?>
                    <input type="file" id="sampul" name="sampul" accept=".jpg,.jpeg,.png,.webp">
                    <span class="form-hint">Biarkan kosong jika tidak ingin mengganti sampul. Maksimal 2 MB (JPG/PNG/WEBP).</span>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="buku.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

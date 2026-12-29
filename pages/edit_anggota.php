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

$stmt = $pdo->prepare("SELECT * FROM anggota WHERE id_anggota = ? LIMIT 1");
$stmt->execute([$id]);
$anggota = $stmt->fetch();

if (!$anggota) {
    set_flash('error', 'Data anggota tidak ditemukan.');
    header('Location: anggota.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeAnggota  = strtoupper(trim($_POST['kode_anggota'] ?? ''));
    $namaAnggota  = trim($_POST['nama_anggota'] ?? '');
    $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
    $noHp         = trim($_POST['no_hp'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');
    $statusAktif  = $_POST['status_aktif'] ?? 'Aktif';

    if ($kodeAnggota === '') $errors[] = 'Kode anggota wajib diisi.';
    if ($namaAnggota === '') $errors[] = 'Nama lengkap wajib diisi.';
    if (!in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
        $errors[] = 'Jenis kelamin wajib dipilih.';
    }
    if ($noHp === '') $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';

    if (empty($errors)) {
        $stmtCek = $pdo->prepare("SELECT id_anggota FROM anggota WHERE kode_anggota = ? AND id_anggota != ? LIMIT 1");
        $stmtCek->execute([$kodeAnggota, $id]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Kode anggota sudah dipakai anggota lain.';
        }
    }

    if (empty($errors)) {
        $stmtUpd = $pdo->prepare(
            "UPDATE anggota
             SET kode_anggota = ?, nama_anggota = ?, jenis_kelamin = ?, no_hp = ?, alamat = ?, status_aktif = ?
             WHERE id_anggota = ?"
        );
        $stmtUpd->execute([$kodeAnggota, $namaAnggota, $jenisKelamin, $noHp, $alamat, $statusAktif, $id]);

        set_flash('success', 'Data anggota berhasil diperbarui.');
        header('Location: anggota.php');
        exit;
    }
}

$pageTitle  = 'Edit Data Anggota';
$activeMenu = 'anggota';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Edit Data Anggota</h1>
            <p>Perbarui data anggota <strong><?= e($anggota['nama_anggota']) ?></strong>.</p>
        </div>
        <a href="anggota.php" class="btn btn-outline">&larr; Kembali ke Data Anggota</a>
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

        <form method="POST" action="edit_anggota.php?id=<?= (int)$anggota['id_anggota'] ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_anggota">Kode Anggota *</label>
                    <input type="text" id="kode_anggota" name="kode_anggota" required value="<?= e($_POST['kode_anggota'] ?? $anggota['kode_anggota']) ?>">
                </div>

                <div class="form-group">
                    <label for="nama_anggota">Nama Lengkap *</label>
                    <input type="text" id="nama_anggota" name="nama_anggota" required value="<?= e($_POST['nama_anggota'] ?? $anggota['nama_anggota']) ?>">
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin *</label>
                    <?php $jk = $_POST['jenis_kelamin'] ?? $anggota['jenis_kelamin']; ?>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="Laki-laki" <?= $jk === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="Perempuan" <?= $jk === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP / WhatsApp *</label>
                    <input type="text" id="no_hp" name="no_hp" required value="<?= e($_POST['no_hp'] ?? $anggota['no_hp']) ?>">
                </div>

                <div class="form-group">
                    <label for="status_aktif">Status Keanggotaan *</label>
                    <?php $st = $_POST['status_aktif'] ?? $anggota['status_aktif']; ?>
                    <select id="status_aktif" name="status_aktif" required>
                        <option value="Aktif" <?= $st === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= $st === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="alamat">Alamat Lengkap *</label>
                    <textarea id="alamat" name="alamat" rows="3" required><?= e($_POST['alamat'] ?? $anggota['alamat']) ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                <a href="anggota.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

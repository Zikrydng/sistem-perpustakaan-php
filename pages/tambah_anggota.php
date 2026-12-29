<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeAnggota  = strtoupper(trim($_POST['kode_anggota'] ?? ''));
    $namaAnggota  = trim($_POST['nama_anggota'] ?? '');
    $jenisKelamin = $_POST['jenis_kelamin'] ?? '';
    $noHp         = trim($_POST['no_hp'] ?? '');
    $alamat       = trim($_POST['alamat'] ?? '');
    $statusAktif  = $_POST['status_aktif'] ?? 'Aktif';

    if ($kodeAnggota === '') $errors[] = 'Kode anggota wajib diisi.';
    if ($namaAnggota === '') $errors[] = 'Nama lengkap anggota wajib diisi.';
    if (!in_array($jenisKelamin, ['Laki-laki', 'Perempuan'], true)) {
        $errors[] = 'Jenis kelamin wajib dipilih.';
    }
    if ($noHp === '') $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';
    if (!in_array($statusAktif, ['Aktif', 'Nonaktif'], true)) {
        $statusAktif = 'Aktif';
    }

    if (empty($errors)) {
        $stmtCek = $pdo->prepare("SELECT id_anggota FROM anggota WHERE kode_anggota = ? LIMIT 1");
        $stmtCek->execute([$kodeAnggota]);
        if ($stmtCek->fetch()) {
            $errors[] = 'Kode anggota sudah digunakan.';
        }
    }

    if (empty($errors)) {
        $stmtIns = $pdo->prepare(
            "INSERT INTO anggota (kode_anggota, nama_anggota, jenis_kelamin, no_hp, alamat, status_aktif)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmtIns->execute([$kodeAnggota, $namaAnggota, $jenisKelamin, $noHp, $alamat, $statusAktif]);

        set_flash('success', 'Anggota baru berhasil didaftarkan.');
        header('Location: anggota.php');
        exit;
    }
}

$pageTitle  = 'Tambah Anggota Baru';
$activeMenu = 'anggota';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Tambah Anggota Baru</h1>
            <p>Daftarkan anggota baru ke dalam sistem perpustakaan.</p>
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

        <form method="POST" action="tambah_anggota.php">
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_anggota">Kode Anggota *</label>
                    <input type="text" id="kode_anggota" name="kode_anggota" required placeholder="Contoh: AGT-005" value="<?= e($_POST['kode_anggota'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="nama_anggota">Nama Lengkap *</label>
                    <input type="text" id="nama_anggota" name="nama_anggota" required placeholder="Masukkan nama lengkap anggota" value="<?= e($_POST['nama_anggota'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="jenis_kelamin">Jenis Kelamin *</label>
                    <select id="jenis_kelamin" name="jenis_kelamin" required>
                        <option value="">-- Pilih Jenis Kelamin --</option>
                        <option value="Laki-laki" <?= ($_POST['jenis_kelamin'] ?? '') === 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="Perempuan" <?= ($_POST['jenis_kelamin'] ?? '') === 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="no_hp">Nomor HP / WhatsApp *</label>
                    <input type="text" id="no_hp" name="no_hp" required placeholder="Contoh: 081234567890" value="<?= e($_POST['no_hp'] ?? '') ?>">
                </div>

                <div class="form-group">
                    <label for="status_aktif">Status Keanggotaan *</label>
                    <select id="status_aktif" name="status_aktif" required>
                        <option value="Aktif" <?= ($_POST['status_aktif'] ?? 'Aktif') === 'Aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="Nonaktif" <?= ($_POST['status_aktif'] ?? '') === 'Nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="form-group full-width">
                    <label for="alamat">Alamat Lengkap *</label>
                    <textarea id="alamat" name="alamat" rows="3" required placeholder="Masukkan alamat lengkap tempat tinggal"><?= e($_POST['alamat'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Data Anggota</button>
                <a href="anggota.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

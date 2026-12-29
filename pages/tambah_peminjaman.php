<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

// Ambil buku yang stoknya tersedia (> 0)
$daftarBuku = $pdo->query(
    "SELECT id_buku, kode_buku, judul, stok FROM buku WHERE stok > 0 ORDER BY judul ASC"
)->fetchAll();

// Ambil anggota yang berstatus Aktif
$daftarAnggota = $pdo->query(
    "SELECT id_anggota, kode_anggota, nama_anggota FROM anggota WHERE status_aktif = 'Aktif' ORDER BY nama_anggota ASC"
)->fetchAll();

$errors = [];
$defaultKode = 'TRX-' . date('Ymd') . '-' . str_pad((string)random_int(1, 999), 3, '0', STR_PAD_LEFT);
$defaultPinjam = date('Y-m-d');
$defaultJatuhTempo = date('Y-m-d', strtotime('+7 days'));

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $kodeTransaksi     = strtoupper(trim($_POST['kode_transaksi'] ?? ''));
    $idAnggota         = filter_input(INPUT_POST, 'id_anggota', FILTER_VALIDATE_INT);
    $idBuku            = filter_input(INPUT_POST, 'id_buku', FILTER_VALIDATE_INT);
    $jumlahPinjam      = filter_input(INPUT_POST, 'jumlah_pinjam', FILTER_VALIDATE_INT);
    $tanggalPinjam     = trim($_POST['tanggal_pinjam'] ?? '');
    $tanggalJatuhTempo = trim($_POST['tanggal_jatuh_tempo'] ?? '');
    $catatan           = trim($_POST['catatan'] ?? '');

    if ($kodeTransaksi === '') $errors[] = 'Kode transaksi wajib diisi.';
    if (!$idAnggota) $errors[] = 'Anggota peminjam wajib dipilih.';
    if (!$idBuku) $errors[] = 'Buku yang dipinjam wajib dipilih.';
    if (!$jumlahPinjam || $jumlahPinjam < 1) $errors[] = 'Jumlah pinjam minimal 1 eksemplar.';
    if ($tanggalPinjam === '' || $tanggalJatuhTempo === '') {
        $errors[] = 'Tanggal pinjam dan jatuh tempo wajib diisi.';
    } elseif ($tanggalJatuhTempo < $tanggalPinjam) {
        $errors[] = 'Tanggal jatuh tempo tidak boleh lebih awal dari tanggal pinjam.';
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Kunci baris buku untuk memeriksa stok secara aman
            $stmtBuku = $pdo->prepare("SELECT stok, judul FROM buku WHERE id_buku = ? FOR UPDATE");
            $stmtBuku->execute([$idBuku]);
            $bukuData = $stmtBuku->fetch();

            if (!$bukuData || (int)$bukuData['stok'] < $jumlahPinjam) {
                throw new Exception('Stok buku tidak mencukupi untuk jumlah peminjaman yang diminta.');
            }

            // Simpan transaksi peminjaman
            $stmtInsert = $pdo->prepare(
                "INSERT INTO peminjaman (kode_transaksi, id_buku, id_anggota, id_user, tanggal_pinjam, tanggal_jatuh_tempo, jumlah_pinjam, status, catatan)
                 VALUES (?, ?, ?, ?, ?, ?, ?, 'Dipinjam', ?)"
            );
            $stmtInsert->execute([
                $kodeTransaksi,
                $idBuku,
                $idAnggota,
                (int)$_SESSION['user_id'],
                $tanggalPinjam,
                $tanggalJatuhTempo,
                $jumlahPinjam,
                $catatan,
            ]);

            // Kurangi stok buku
            $stmtStok = $pdo->prepare("UPDATE buku SET stok = stok - ? WHERE id_buku = ?");
            $stmtStok->execute([$jumlahPinjam, $idBuku]);

            $pdo->commit();

            set_flash('success', 'Transaksi peminjaman berhasil dicatat dan stok buku otomatis diperbarui.');
            header('Location: peminjaman.php');
            exit;
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $e->getMessage();
        }
    }
}

$pageTitle  = 'Catat Peminjaman Buku';
$activeMenu = 'peminjaman';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Catat Peminjaman Buku Baru</h1>
            <p>Pilih anggota aktif dan buku yang tersedia. Stok buku akan otomatis berkurang saat disimpan.</p>
        </div>
        <a href="peminjaman.php" class="btn btn-outline">&larr; Kembali ke Peminjaman</a>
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

        <form method="POST" action="tambah_peminjaman.php">
            <div class="form-grid">
                <div class="form-group">
                    <label for="kode_transaksi">Kode Transaksi *</label>
                    <input type="text" id="kode_transaksi" name="kode_transaksi" required value="<?= e($_POST['kode_transaksi'] ?? $defaultKode) ?>">
                </div>

                <div class="form-group">
                    <label for="id_anggota">Anggota Peminjam (Aktif) *</label>
                    <select id="id_anggota" name="id_anggota" required>
                        <option value="">-- Pilih Anggota --</option>
                        <?php foreach ($daftarAnggota as $agt): ?>
                            <option value="<?= (int)$agt['id_anggota'] ?>" <?= ($_POST['id_anggota'] ?? '') === (string)$agt['id_anggota'] ? 'selected' : '' ?>>
                                <?= e($agt['kode_anggota']) ?> - <?= e($agt['nama_anggota']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="id_buku">Buku yang Dipinjam *</label>
                    <select id="id_buku" name="id_buku" required>
                        <option value="">-- Pilih Buku Tersedia --</option>
                        <?php foreach ($daftarBuku as $bk): ?>
                            <option value="<?= (int)$bk['id_buku'] ?>" <?= ($_POST['id_buku'] ?? '') === (string)$bk['id_buku'] ? 'selected' : '' ?>>
                                <?= e($bk['kode_buku']) ?> - <?= e($bk['judul']) ?> (Stok: <?= (int)$bk['stok'] ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="jumlah_pinjam">Jumlah Eksemplar *</label>
                    <input type="number" id="jumlah_pinjam" name="jumlah_pinjam" required min="1" max="5" value="<?= e($_POST['jumlah_pinjam'] ?? '1') ?>">
                </div>

                <div class="form-group">
                    <label for="tanggal_pinjam">Tanggal Pinjam *</label>
                    <input type="date" id="tanggal_pinjam" name="tanggal_pinjam" required value="<?= e($_POST['tanggal_pinjam'] ?? $defaultPinjam) ?>">
                </div>

                <div class="form-group">
                    <label for="tanggal_jatuh_tempo">Tanggal Jatuh Tempo *</label>
                    <input type="date" id="tanggal_jatuh_tempo" name="tanggal_jatuh_tempo" required value="<?= e($_POST['tanggal_jatuh_tempo'] ?? $defaultJatuhTempo) ?>">
                </div>

                <div class="form-group full-width">
                    <label for="catatan">Catatan Peminjaman (Opsional)</label>
                    <textarea id="catatan" name="catatan" rows="2" placeholder="Catatan kondisi buku atau keperluan peminjaman..."><?= e($_POST['catatan'] ?? '') ?></textarea>
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Simpan Peminjaman</button>
                <a href="peminjaman.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

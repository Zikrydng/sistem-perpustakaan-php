<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

require_login();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if (!$id) {
    set_flash('error', 'ID transaksi tidak valid.');
    header('Location: peminjaman.php');
    exit;
}

$stmt = $pdo->prepare(
    "SELECT p.*, b.kode_buku, b.judul AS judul_buku, a.kode_anggota, a.nama_anggota
     FROM peminjaman p
     INNER JOIN buku b ON p.id_buku = b.id_buku
     INNER JOIN anggota a ON p.id_anggota = a.id_anggota
     WHERE p.id_peminjaman = ? LIMIT 1"
);
$stmt->execute([$id]);
$trx = $stmt->fetch();

if (!$trx) {
    set_flash('error', 'Data transaksi peminjaman tidak ditemukan.');
    header('Location: peminjaman.php');
    exit;
}

if ($trx['status'] === 'Dikembalikan') {
    set_flash('error', 'Transaksi ini sudah berstatus Dikembalikan.');
    header('Location: peminjaman.php');
    exit;
}

// Tarif denda Rp 2.000 per hari keterlambatan
$tarifDendaPerHari = 2000;
$hariIni = date('Y-m-d');

$tglJatuhTempo = new DateTime($trx['tanggal_jatuh_tempo']);
$tglKembaliObj = new DateTime($hariIni);
$hariTerlambat = 0;
if ($tglKembaliObj > $tglJatuhTempo) {
    $hariTerlambat = (int)$tglJatuhTempo->diff($tglKembaliObj)->days;
}
$estimasiDenda = $hariTerlambat * $tarifDendaPerHari;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tanggalKembali = $_POST['tanggal_kembali'] ?? $hariIni;
    $catatan        = trim($_POST['catatan'] ?? $trx['catatan']);

    // Hitung ulang denda berdasarkan tanggal kembali yang diinput petugas
    $dtTempo   = new DateTime($trx['tanggal_jatuh_tempo']);
    $dtKembali = new DateTime($tanggalKembali);
    $telatHari = ($dtKembali > $dtTempo) ? (int)$dtTempo->diff($dtKembali)->days : 0;
    $totalDenda = $telatHari * $tarifDendaPerHari;

    try {
        $pdo->beginTransaction();

        // Update status transaksi menjadi Dikembalikan
        $stmtUpd = $pdo->prepare(
            "UPDATE peminjaman
             SET tanggal_kembali = ?, denda = ?, status = 'Dikembalikan', catatan = ?
             WHERE id_peminjaman = ?"
        );
        $stmtUpd->execute([$tanggalKembali, $totalDenda, $catatan, $id]);

        // Kembalikan stok buku sesuai jumlah yang dipinjam
        $stmtStok = $pdo->prepare("UPDATE buku SET stok = stok + ? WHERE id_buku = ?");
        $stmtStok->execute([(int)$trx['jumlah_pinjam'], (int)$trx['id_buku']]);

        $pdo->commit();

        set_flash('success', 'Pengembalian buku berhasil diproses dan stok buku telah ditambahkan kembali.');
        header('Location: peminjaman.php');
        exit;
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        set_flash('error', 'Gagal memproses pengembalian: ' . $e->getMessage());
    }
}

$pageTitle  = 'Proses Pengembalian Buku';
$activeMenu = 'peminjaman';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section>
    <div class="page-header">
        <div>
            <h1>Proses Pengembalian Buku</h1>
            <p>Konfirmasi pengembalian buku untuk transaksi <strong><?= e($trx['kode_transaksi']) ?></strong>.</p>
        </div>
        <a href="peminjaman.php" class="btn btn-outline">&larr; Kembali ke Peminjaman</a>
    </div>

    <div class="card">
        <div class="form-grid" style="margin-bottom: 1.25rem; padding-bottom: 1rem; border-bottom: 1px solid var(--border-color);">
            <div>
                <div class="stat-label">Peminjam</div>
                <p><strong><?= e($trx['nama_anggota']) ?></strong> (<?= e($trx['kode_anggota']) ?>)</p>
            </div>
            <div>
                <div class="stat-label">Buku Dipinjam</div>
                <p><strong><?= e($trx['judul_buku']) ?></strong> (<?= (int)$trx['jumlah_pinjam'] ?> eksemplar)</p>
            </div>
            <div>
                <div class="stat-label">Tanggal Pinjam &amp; Jatuh Tempo</div>
                <p><?= format_tanggal($trx['tanggal_pinjam']) ?> s/d <strong><?= format_tanggal($trx['tanggal_jatuh_tempo']) ?></strong></p>
            </div>
            <div>
                <div class="stat-label">Status Keterlambatan (Hari Ini)</div>
                <p>
                    <?php if ($hariTerlambat > 0): ?>
                        <span class="badge badge-danger">Terlambat <?= $hariTerlambat ?> hari (Denda: <?= format_rupiah($estimasiDenda) ?>)</span>
                    <?php else: ?>
                        <span class="badge badge-success">Tepat Waktu (Denda: Rp 0)</span>
                    <?php endif; ?>
                </p>
            </div>
        </div>

        <form method="POST" action="kembali_peminjaman.php?id=<?= (int)$trx['id_peminjaman'] ?>">
            <div class="form-grid">
                <div class="form-group">
                    <label for="tanggal_kembali">Tanggal Dikembalikan *</label>
                    <input type="date" id="tanggal_kembali" name="tanggal_kembali" required value="<?= e($hariIni) ?>">
                    <span class="form-hint">Denda keterlambatan otomatis dihitung Rp 2.000 / hari setelah jatuh tempo.</span>
                </div>

                <div class="form-group">
                    <label for="catatan">Catatan Kondisi Buku</label>
                    <input type="text" id="catatan" name="catatan" value="<?= e($trx['catatan'] ?? '') ?>" placeholder="Contoh: Buku kembali dalam kondisi baik">
                </div>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Konfirmasi Pengembalian Buku</button>
                <a href="peminjaman.php" class="btn btn-outline">Batal</a>
            </div>
        </form>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

<?php
require_once 'config/koneksi.php';
require_once 'config/helpers.php';

$keyword    = trim($_GET['q'] ?? '');
$kategoriId = trim($_GET['kategori'] ?? '');

// Ambil semua kategori untuk dropdown filter
$stmtKat = $pdo->query("SELECT id_kategori, nama_kategori FROM kategori ORDER BY nama_kategori ASC");
$daftarKategori = $stmtKat->fetchAll();

// Query buku berelasi dengan kategori (Prepared Statement untuk Pencarian & Filter)
$sql = "SELECT b.*, k.nama_kategori
        FROM buku b
        INNER JOIN kategori k ON b.id_kategori = k.id_kategori
        WHERE 1=1";
$params = [];

if ($keyword !== '') {
    $sql .= " AND (b.judul LIKE ? OR b.penulis LIKE ? OR b.kode_buku LIKE ?)";
    $likeParam = "%{$keyword}%";
    $params[] = $likeParam;
    $params[] = $likeParam;
    $params[] = $likeParam;
}

if ($kategoriId !== '' && ctype_digit($kategoriId)) {
    $sql .= " AND b.id_kategori = ?";
    $params[] = (int)$kategoriId;
}

$sql .= " ORDER BY b.created_at DESC";
$stmtBuku = $pdo->prepare($sql);
$stmtBuku->execute($params);
$daftarBuku = $stmtBuku->fetchAll();

// Statistik ringkas publik
$totalJudulBuku = (int)$pdo->query("SELECT COUNT(*) FROM buku")->fetchColumn();
$totalEksemplar = (int)$pdo->query("SELECT COALESCE(SUM(stok), 0) FROM buku")->fetchColumn();
$totalAnggota   = (int)$pdo->query("SELECT COUNT(*) FROM anggota WHERE status_aktif = 'Aktif'")->fetchColumn();

$pageTitle  = 'Katalog Publik Perpustakaan';
$activeMenu = 'beranda';
$baseUrl    = '';
require_once 'partials/header.php';
?>

<section class="hero-section">
    <div class="hero-text">
        <span class="hero-badge">Sistem Informasi Perpustakaan Digital</span>
        <h1>Selamat Datang di E-Pustaka</h1>
        <p>
            Telusuri koleksi buku perpustakaan secara cepat berdasarkan judul, penulis, atau kategori.
            Petugas perpustakaan dapat masuk untuk mengelola data buku, anggota, serta transaksi peminjaman dan pengembalian.
        </p>
        <div class="hero-actions">
            <?php if (isset($_SESSION['user_id'])): ?>
                <a href="pages/dashboard.php" class="btn btn-light">Buka Dashboard Petugas</a>
                <a href="pages/tambah_peminjaman.php" class="btn btn-primary">+ Catat Peminjaman</a>
            <?php else: ?>
                <a href="auth/login.php" class="btn btn-light">Login Petugas</a>
                <a href="auth/register.php" class="btn btn-primary">Daftar Akun Petugas</a>
            <?php endif; ?>
        </div>
    </div>

    <aside class="hero-stats-box" aria-label="Ringkasan Koleksi">
        <h3>Ringkasan Koleksi</h3>
        <ul>
            <li><strong><?= $totalJudulBuku ?></strong> Judul Buku Terdaftar</li>
            <li><strong><?= $totalEksemplar ?></strong> Eksemplar Tersedia</li>
            <li><strong><?= $totalAnggota ?></strong> Anggota Aktif</li>
        </ul>
    </aside>
</section>

<section aria-labelledby="judul-katalog">
    <div class="page-header">
        <div>
            <h2 id="judul-katalog">Katalog Koleksi Buku</h2>
            <p>Gunakan kolom pencarian atau filter kategori untuk menemukan buku yang Anda butuhkan.</p>
        </div>
    </div>

    <form method="GET" action="index.php" class="filter-bar">
        <input
            type="text"
            name="q"
            placeholder="Cari judul buku, penulis, atau kode buku..."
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
        <button type="submit" class="btn btn-primary">Cari Buku</button>
        <?php if ($keyword !== '' || $kategoriId !== ''): ?>
            <a href="index.php" class="btn btn-outline">Reset</a>
        <?php endif; ?>
    </form>

    <?php if (count($daftarBuku) === 0): ?>
        <div class="card">
            <p>Tidak ditemukan buku yang sesuai dengan kriteria pencarian Anda.</p>
        </div>
    <?php else: ?>
        <div class="book-grid">
            <?php foreach ($daftarBuku as $buku): ?>
                <article class="book-card">
                    <div class="book-cover">
                        <?php if (!empty($buku['sampul']) && file_exists('uploads/' . $buku['sampul'])): ?>
                            <img src="uploads/<?= e($buku['sampul']) ?>" alt="Sampul <?= e($buku['judul']) ?>">
                        <?php else: ?>
                            <div class="book-cover-placeholder">
                                <span><?= e($buku['kode_buku']) ?></span>
                                <strong><?= e($buku['judul']) ?></strong>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="book-body">
                        <div class="book-category"><?= e($buku['nama_kategori']) ?></div>
                        <h3 class="book-title"><?= e($buku['judul']) ?></h3>
                        <div class="book-meta">
                            <p>Penulis: <strong><?= e($buku['penulis']) ?></strong></p>
                            <p>Penerbit: <?= e($buku['penerbit']) ?> (<?= e($buku['tahun_terbit']) ?>)</p>
                        </div>
                        <div class="book-footer">
                            <span>Kode: <strong><?= e($buku['kode_buku']) ?></strong></span>
                            <?php if ((int)$buku['stok'] > 0): ?>
                                <span class="badge badge-success">Tersedia (<?= (int)$buku['stok'] ?>)</span>
                            <?php else: ?>
                                <span class="badge badge-danger">Stok Habis</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<?php require_once 'partials/footer.php'; ?>

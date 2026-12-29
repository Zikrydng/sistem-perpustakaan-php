<?php
// Parameter: $pageTitle (string), $activeMenu (string), $baseUrl (string: '' atau '../')
$pageTitle  = $pageTitle ?? 'E-Pustaka';
$activeMenu = $activeMenu ?? '';
$baseUrl    = $baseUrl ?? '../';
$isLoggedIn = isset($_SESSION['user_id']);
$flash      = get_flash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | Sistem Perpustakaan Sederhana</title>
    <link rel="stylesheet" href="<?= e($baseUrl) ?>assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container">
            <nav class="navbar" aria-label="Navigasi Utama">
                <a href="<?= e($baseUrl) ?>index.php" class="brand">
                    <span class="brand-icon">EP</span>
                    <span>E-Pustaka</span>
                </a>

                <ul class="nav-links">
                    <li>
                        <a href="<?= e($baseUrl) ?>index.php" class="<?= $activeMenu === 'beranda' ? 'active' : '' ?>">
                            Katalog Publik
                        </a>
                    </li>
                    <?php if ($isLoggedIn): ?>
                        <li>
                            <a href="<?= e($baseUrl) ?>pages/dashboard.php" class="<?= $activeMenu === 'dashboard' ? 'active' : '' ?>">
                                Dashboard
                            </a>
                        </li>
                        <li>
                            <a href="<?= e($baseUrl) ?>pages/buku.php" class="<?= $activeMenu === 'buku' ? 'active' : '' ?>">
                                Data Buku
                            </a>
                        </li>
                        <li>
                            <a href="<?= e($baseUrl) ?>pages/kategori.php" class="<?= $activeMenu === 'kategori' ? 'active' : '' ?>">
                                Kategori
                            </a>
                        </li>
                        <li>
                            <a href="<?= e($baseUrl) ?>pages/anggota.php" class="<?= $activeMenu === 'anggota' ? 'active' : '' ?>">
                                Anggota
                            </a>
                        </li>
                        <li>
                            <a href="<?= e($baseUrl) ?>pages/peminjaman.php" class="<?= $activeMenu === 'peminjaman' ? 'active' : '' ?>">
                                Peminjaman
                            </a>
                        </li>
                        <li>
                            <a href="<?= e($baseUrl) ?>auth/logout.php" class="nav-logout" onclick="return confirm('Yakin ingin keluar dari sistem?');">
                                Logout (<?= e($_SESSION['username'] ?? 'Admin') ?>)
                            </a>
                        </li>
                    <?php else: ?>
                        <li>
                            <a href="<?= e($baseUrl) ?>auth/login.php" class="<?= $activeMenu === 'login' ? 'active' : '' ?>">
                                Login Petugas
                            </a>
                        </li>
                        <li>
                            <a href="<?= e($baseUrl) ?>auth/register.php" class="nav-cta <?= $activeMenu === 'register' ? 'active' : '' ?>">
                                Register
                            </a>
                        </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </header>

    <main class="main-content">
        <div class="container">
            <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="alert">
                    <?= e($flash['message']) ?>
                </div>
            <?php endif; ?>

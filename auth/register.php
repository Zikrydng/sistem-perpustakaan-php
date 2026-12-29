<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

if (isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $namaLengkap = trim($_POST['nama_lengkap'] ?? '');
    $username    = trim($_POST['username'] ?? '');
    $email       = trim($_POST['email'] ?? '');
    $password    = $_POST['password'] ?? '';
    $konfirmasi  = $_POST['konfirmasi_password'] ?? '';

    if ($namaLengkap === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    }
    if ($username === '' || !preg_match('/^[a-zA-Z0-9_]{4,30}$/', $username)) {
        $errors[] = 'Username harus 4-30 karakter (huruf, angka, atau garis bawah).';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Format alamat email tidak valid.';
    }
    if (strlen($password) < 6) {
        $errors[] = 'Password minimal 6 karakter.';
    }
    if ($password !== $konfirmasi) {
        $errors[] = 'Konfirmasi password tidak cocok.';
    }

    if (empty($errors)) {
        // Cek apakah username atau email sudah terdaftar
        $stmtCek = $pdo->prepare("SELECT id_user FROM users WHERE username = ? OR email = ? LIMIT 1");
        $stmtCek->execute([$username, $email]);

        if ($stmtCek->fetch()) {
            $errors[] = 'Username atau email sudah digunakan oleh akun lain.';
        } else {
            // Enkripsi password dengan password_hash()
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

            $stmtInsert = $pdo->prepare(
                "INSERT INTO users (nama_lengkap, username, email, password, role) VALUES (?, ?, ?, ?, 'petugas')"
            );
            $stmtInsert->execute([$namaLengkap, $username, $email, $hashedPassword]);

            set_flash('success', 'Registrasi berhasil! Silakan login menggunakan akun baru Anda.');
            header('Location: login.php');
            exit;
        }
    }
}

$pageTitle  = 'Registrasi Petugas';
$activeMenu = 'register';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Registrasi Akun Petugas</h1>
            <p>Buat akun baru untuk mengelola sistem perpustakaan.</p>
        </div>

        <?php if (!empty($errors)): ?>
            <div class="alert alert-error" role="alert">
                <ul style="margin-left: 1.1rem;">
                    <?php foreach ($errors as $err): ?>
                        <li><?= e($err) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <form method="POST" action="register.php">
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input
                    type="text"
                    id="nama_lengkap"
                    name="nama_lengkap"
                    required
                    value="<?= e($_POST['nama_lengkap'] ?? '') ?>"
                    placeholder="Contoh: Zikry Dwi Nur Ghani"
                >
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    value="<?= e($_POST['username'] ?? '') ?>"
                    placeholder="Minimal 4 karakter tanpa spasi"
                >
            </div>

            <div class="form-group">
                <label for="email">Alamat Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    required
                    value="<?= e($_POST['email'] ?? '') ?>"
                    placeholder="petugas@perpustakaan.local"
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    placeholder="Minimal 6 karakter"
                >
            </div>

            <div class="form-group">
                <label for="konfirmasi_password">Konfirmasi Password</label>
                <input
                    type="password"
                    id="konfirmasi_password"
                    name="konfirmasi_password"
                    required
                    placeholder="Ulangi password"
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Daftar Akun</button>
        </form>

        <div class="auth-footer">
            Sudah memiliki akun? <a href="login.php">Login di sini</a>
        </div>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

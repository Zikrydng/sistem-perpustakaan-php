<?php
require_once '../config/koneksi.php';
require_once '../config/helpers.php';

// Jika sudah login, langsung arahkan ke dashboard
if (isset($_SESSION['user_id'])) {
    header('Location: ../pages/dashboard.php');
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        // Prepared Statement untuk mencegah SQL Injection
        $stmt = $pdo->prepare("SELECT id_user, nama_lengkap, username, password, role FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$username]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']      = $user['id_user'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            $_SESSION['username']     = $user['username'];
            $_SESSION['role']         = $user['role'];

            set_flash('success', 'Selamat datang kembali, ' . $user['nama_lengkap'] . '!');
            header('Location: ../pages/dashboard.php');
            exit;
        } else {
            $error = 'Username atau password salah.';
        }
    }
}

$pageTitle  = 'Login Petugas';
$activeMenu = 'login';
$baseUrl    = '../';
require_once '../partials/header.php';
?>

<section class="auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h1>Login Petugas</h1>
            <p>Masuk untuk mengelola buku, anggota, dan sirkulasi peminjaman.</p>
        </div>

        <?php if ($error !== ''): ?>
            <div class="alert alert-error" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="login.php">
            <div class="form-group">
                <label for="username">Username</label>
                <input
                    type="text"
                    id="username"
                    name="username"
                    required
                    autofocus
                    value="<?= e($_POST['username'] ?? '') ?>"
                    placeholder="Masukkan username Anda"
                >
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input
                    type="password"
                    id="password"
                    name="password"
                    required
                    placeholder="Masukkan password Anda"
                >
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%;">Masuk ke Sistem</button>
        </form>

        <div class="demo-info">
            <strong>Akun Demo Admin:</strong><br>
            Username: <code>admin</code> &bull; Password: <code>admin123</code>
        </div>

        <div class="auth-footer">
            Belum memiliki akun petugas? <a href="register.php">Daftar di sini</a>
        </div>
    </div>
</section>

<?php require_once '../partials/footer.php'; ?>

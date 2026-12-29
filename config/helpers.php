<?php
/**
 * Fungsi-fungsi pembantu untuk keamanan (XSS, Session Auth),
 * flash message, format tanggal/rupiah, dan validasi upload file.
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Mencegah serangan Cross-Site Scripting (XSS) saat menampilkan data ke HTML.
 */
function e($value): string
{
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Memastikan pengguna sudah login sebelum mengakses halaman terproteksi.
 */
function require_login(string $redirectPath = '../auth/login.php'): void
{
    if (!isset($_SESSION['user_id'])) {
        set_flash('error', 'Silakan login terlebih dahulu untuk mengakses halaman tersebut.');
        header("Location: {$redirectPath}");
        exit;
    }
}

/**
 * Menyimpan pesan notifikasi sementara (Flash Message) di Session.
 */
function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
}

/**
 * Mengambil dan menghapus Flash Message dari Session.
 */
function get_flash(): ?array
{
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Format angka ke mata uang Rupiah.
 */
function format_rupiah(int $angka): string
{
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

/**
 * Format tanggal YYYY-MM-DD menjadi format Indonesia (DD/MM/YYYY).
 */
function format_tanggal(?string $tanggal): string
{
    if (empty($tanggal)) {
        return '-';
    }
    return date('d/m/Y', strtotime($tanggal));
}

/**
 * Validasi dan proses unggah gambar sampul buku.
 * Mengembalikan array ['success' => bool, 'filename' => ?string, 'error' => ?string]
 */
function upload_sampul_buku(array $file, string $uploadDir = '../uploads/'): array
{
    // Jika tidak ada file yang diunggah
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return ['success' => true, 'filename' => null, 'error' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'filename' => null, 'error' => 'Terjadi kesalahan saat mengunggah file gambar.'];
    }

    // 1. Validasi ukuran file (Maksimal 2 MB)
    $maxSize = 2 * 1024 * 1024;
    if ($file['size'] > $maxSize) {
        return ['success' => false, 'filename' => null, 'error' => 'Ukuran gambar maksimal 2 MB.'];
    }

    // 2. Validasi ekstensi file
    $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) {
        return ['success' => false, 'filename' => null, 'error' => 'Format gambar harus JPG, JPEG, PNG, atau WEBP.'];
    }

    // 3. Validasi konten gambar asli (mencegah file berbahaya yang diubah ekstensinya)
    $imageInfo = @getimagesize($file['tmp_name']);
    if ($imageInfo === false) {
        return ['success' => false, 'filename' => null, 'error' => 'File yang diunggah bukan file gambar yang valid.'];
    }

    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    // 4. Buat nama file acak yang aman
    $newFilename = 'sampul_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = rtrim($uploadDir, '/') . '/' . $newFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'filename' => null, 'error' => 'Gagal menyimpan gambar ke folder uploads.'];
    }

    return ['success' => true, 'filename' => $newFilename, 'error' => null];
}

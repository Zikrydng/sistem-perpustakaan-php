Aplikasi Perpustakaan Sederhana

Aplikasi berbasis web untuk mengelola data koleksi buku, kategori buku, data anggota perpustakaan, serta pencatatan sirkulasi peminjaman dan pengembalian buku beserta perhitungan denda keterlambatan otomatis.

Proyek ini dibuat untuk memenuhi Tugas Proyek Mata Kuliah **Pemrograman Web Dasar** dengan menerapkan standar **HTML5 Semantik**, **CSS3 Native (Flexbox, Grid & Media Queries)** tanpa framework CSS, **PHP Native** tanpa framework, serta **MySQL (PDO Prepared Statements)**.

---

## Fitur Utama

1. **Autentikasi & Keamanan Sesi**
   - Halaman **Register** dan **Login** petugas menggunakan `$_SESSION`.
   - Password dienkripsi menggunakan `password_hash()` dan diverifikasi dengan `password_verify()`.
   - Proteksi seluruh halaman manajemen (`pages/*`) agar hanya dapat diakses oleh petugas yang sudah login.
   - Menggunakan **PDO Prepared Statements** untuk mencegah *SQL Injection* dan `htmlspecialchars()` untuk mencegah *XSS*.

2. **Manajemen Data Buku & Kategori (CRUD Relasional + Upload File)**
   - Relasi tabel `buku` dan `kategori` menggunakan `FOREIGN KEY`.
   - Unggah foto sampul buku ke folder `uploads/` lengkap dengan validasi ekstensi (`JPG`, `JPEG`, `PNG`, `WEBP`), validasi ukuran maksimal `2 MB`, serta pengecekan keaslian gambar (`getimagesize()`).
   - Pencarian buku berdasarkan judul, penulis, penerbit, atau kode buku (`LIKE`) serta filter berdasarkan kategori.

3. **Manajemen Data Anggota (CRUD + Pencarian & Filter)**
   - Pendaftaran anggota baru, pembaruan data, penghapusan, serta filter berdasarkan status keanggotaan (`Aktif` / `Nonaktif`).

4. **Pencatatan Peminjaman & Pengembalian Buku**
   - Pencatatan peminjaman otomatis mengurangi stok buku menggunakan *Database Transaction*.
   - Proses pengembalian otomatis menghitung denda keterlambatan (`Rp 2.000/hari` setelah tanggal jatuh tempo) dan mengembalikan stok buku secara otomatis.

---

## Struktur Direktori

```text
project-web/
├── assets/
│   └── css/
│       └── style.css             # Stylesheet CSS3 Native (Grid, Flexbox, Media Queries)
├── uploads/                      # Folder penyimpanan gambar sampul buku
├── config/
│   ├── koneksi.php               # Konfigurasi koneksi PDO MySQL
│   └── helpers.php               # Fungsi keamanan (XSS, Session), flash message & upload
├── auth/
│   ├── login.php                 # Halaman login petugas
│   ├── register.php              # Halaman registrasi petugas
│   └── logout.php                # Proses logout & hapus session
├── pages/
│   ├── dashboard.php             # Ringkasan statistik & transaksi terbaru
│   ├── buku.php                  # Daftar buku, pencarian & filter kategori
│   ├── tambah.php                # Tambah buku baru + upload sampul
│   ├── edit.php                  # Edit data buku & ganti sampul
│   ├── hapus.php                 # Hapus buku & file sampul
│   ├── kategori.php              # CRUD master kategori buku
│   ├── anggota.php               # Daftar anggota, pencarian & filter status
│   ├── tambah_anggota.php        # Tambah anggota baru
│   ├── edit_anggota.php          # Edit data anggota
│   ├── hapus_anggota.php         # Hapus data anggota
│   ├── peminjaman.php            # Daftar transaksi peminjaman & pengembalian
│   ├── tambah_peminjaman.php     # Catat peminjaman baru (stok otomatis berkurang)
│   ├── kembali_peminjaman.php    # Proses pengembalian & hitung denda otomatis
│   └── hapus_peminjaman.php      # Hapus catatan transaksi
├── partials/
│   ├── header.php                # Elemen semantik <header>, <nav>, dan <main>
│   └── footer.php                # Elemen semantik <footer>
├── database.sql                  # Skema tabel & data awal (seed)
├── README.md                     # Dokumentasi proyek
└── index.php                     # Halaman beranda & katalog publik
```

---



## Akun Demo Petugas / Admin

Gunakan akun berikut untuk masuk ke halaman **Login Petugas**:

- **Username**: `admin`
- **Password**: `admin123`

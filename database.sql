-- ==========================================================
-- Database: db_perpustakaan
-- Tema: Aplikasi Perpustakaan Sederhana
-- Teknologi: MySQL / MariaDB (InnoDB, UTF8MB4)
-- ==========================================================

CREATE DATABASE IF NOT EXISTS `db_perpustakaan`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_perpustakaan`;

-- ----------------------------------------------------------
-- 1. Tabel users (Petugas / Admin Perpustakaan)
-- ----------------------------------------------------------
DROP TABLE IF EXISTS `peminjaman`;
DROP TABLE IF EXISTS `buku`;
DROP TABLE IF EXISTS `kategori`;
DROP TABLE IF EXISTS `anggota`;
DROP TABLE IF EXISTS `users`;

CREATE TABLE `users` (
  `id_user` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_lengkap` VARCHAR(100) NOT NULL,
  `username` VARCHAR(50) NOT NULL UNIQUE,
  `email` VARCHAR(100) NOT NULL UNIQUE,
  `password` VARCHAR(255) NOT NULL,
  `role` ENUM('admin', 'petugas') NOT NULL DEFAULT 'petugas',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Akun Demo Default:
-- Username : admin
-- Password : admin123
INSERT INTO `users` (`nama_lengkap`, `username`, `email`, `password`, `role`) VALUES
('Administrator Perpustakaan', 'admin', 'admin@perpustakaan.local', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin');

-- ----------------------------------------------------------
-- 2. Tabel kategori (Master Kategori Buku)
-- ----------------------------------------------------------
CREATE TABLE `kategori` (
  `id_kategori` INT AUTO_INCREMENT PRIMARY KEY,
  `nama_kategori` VARCHAR(100) NOT NULL UNIQUE,
  `deskripsi` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `kategori` (`nama_kategori`, `deskripsi`) VALUES
('Pemrograman & Teknologi', 'Buku seputar rekayasa perangkat lunak, pemrograman web, basis data, dan jaringan komputer.'),
('Sains & Matematika', 'Buku referensi ilmu pengetahuan alam, kalkulus, statistika, dan fisika terapan.'),
('Sastra & Fiksi', 'Novel, kumpulan cerpen, puisi, dan karya sastra klasik maupun modern.'),
('Sejarah & Budaya', 'Buku sejarah nusantara, sejarah dunia, antropologi, dan kebudayaan.'),
('Ekonomi & Bisnis', 'Buku manajemen, kewirausahaan, akuntansi, dan ekonomi pembangunan.');

-- ----------------------------------------------------------
-- 3. Tabel buku (Berelasi ke tabel kategori)
-- ----------------------------------------------------------
CREATE TABLE `buku` (
  `id_buku` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_buku` VARCHAR(20) NOT NULL UNIQUE,
  `judul` VARCHAR(200) NOT NULL,
  `penulis` VARCHAR(150) NOT NULL,
  `penerbit` VARCHAR(150) NOT NULL,
  `tahun_terbit` YEAR NOT NULL,
  `id_kategori` INT NOT NULL,
  `stok` INT NOT NULL DEFAULT 1,
  `sampul` VARCHAR(255) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_buku_kategori`
    FOREIGN KEY (`id_kategori`) REFERENCES `kategori`(`id_kategori`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO `buku` (`kode_buku`, `judul`, `penulis`, `penerbit`, `tahun_terbit`, `id_kategori`, `stok`, `sampul`) VALUES
('BK-001', 'Pemrograman Web Dasar dengan HTML5, CSS3 & PHP', 'Budi Raharjo', 'Informatika Bandung', 2024, 1, 5, NULL),
('BK-002', 'Desain & Implementasi Basis Data Relasional MySQL', 'Abdul Kadir', 'Andi Publisher', 2023, 1, 4, NULL),
('BK-003', 'Kalkulus dan Geometri Analitik Jilid 1', 'Edwin J. Purcell', 'Erlangga', 2022, 2, 3, NULL),
('BK-004', 'Laskar Pelangi', 'Andrea Hirata', 'Bentang Pustaka', 2005, 3, 6, NULL),
('BK-005', 'Sejarah Nusantara yang Disembunyikan', 'Fatimah Azzahra', 'Pustaka Narasi', 2021, 4, 2, NULL),
('BK-006', 'Prinsip-Prinsip Manajemen Keuangan Modern', 'Brigham & Houston', 'Salemba Empat', 2023, 5, 4, NULL);

-- ----------------------------------------------------------
-- 4. Tabel anggota (Data Anggota Perpustakaan)
-- ----------------------------------------------------------
CREATE TABLE `anggota` (
  `id_anggota` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_anggota` VARCHAR(20) NOT NULL UNIQUE,
  `nama_anggota` VARCHAR(150) NOT NULL,
  `jenis_kelamin` ENUM('Laki-laki', 'Perempuan') NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `status_aktif` ENUM('Aktif', 'Nonaktif') NOT NULL DEFAULT 'Aktif',
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `anggota` (`kode_anggota`, `nama_anggota`, `jenis_kelamin`, `no_hp`, `alamat`, `status_aktif`) VALUES
('AGT-001', 'Ahmad Fauzan', 'Laki-laki', '081234567890', 'Jl. Ahmad Yani No. 12, Samarinda', 'Aktif'),
('AGT-002', 'Siti Nurhaliza', 'Perempuan', '082198765432', 'Jl. Antasari No. 45, Samarinda', 'Aktif'),
('AGT-003', 'Rizky Pratama', 'Laki-laki', '085211223344', 'Jl. Juanda No. 8, Samarinda', 'Aktif'),
('AGT-004', 'Dewi Kartika', 'Perempuan', '081355667788', 'Jl. Mulawarman No. 21, Samarinda', 'Nonaktif');

-- ----------------------------------------------------------
-- 5. Tabel peminjaman (Transaksi Peminjaman & Pengembalian)
-- Berelasi ke tabel buku, anggota, dan users
-- ----------------------------------------------------------
CREATE TABLE `peminjaman` (
  `id_peminjaman` INT AUTO_INCREMENT PRIMARY KEY,
  `kode_transaksi` VARCHAR(30) NOT NULL UNIQUE,
  `id_buku` INT NOT NULL,
  `id_anggota` INT NOT NULL,
  `id_user` INT NOT NULL,
  `tanggal_pinjam` DATE NOT NULL,
  `tanggal_jatuh_tempo` DATE NOT NULL,
  `tanggal_kembali` DATE NULL,
  `jumlah_pinjam` INT NOT NULL DEFAULT 1,
  `denda` INT NOT NULL DEFAULT 0,
  `status` ENUM('Dipinjam', 'Dikembalikan') NOT NULL DEFAULT 'Dipinjam',
  `catatan` TEXT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT `fk_peminjaman_buku`
    FOREIGN KEY (`id_buku`) REFERENCES `buku`(`id_buku`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_peminjaman_anggota`
    FOREIGN KEY (`id_anggota`) REFERENCES `anggota`(`id_anggota`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT,
  CONSTRAINT `fk_peminjaman_user`
    FOREIGN KEY (`id_user`) REFERENCES `users`(`id_user`)
    ON UPDATE CASCADE
    ON DELETE RESTRICT
) ENGINE=InnoDB;

INSERT INTO `peminjaman` (`kode_transaksi`, `id_buku`, `id_anggota`, `id_user`, `tanggal_pinjam`, `tanggal_jatuh_tempo`, `tanggal_kembali`, `jumlah_pinjam`, `denda`, `status`, `catatan`) VALUES
('TRX-20261201-001', 1, 1, 1, '2026-12-01', '2026-12-08', '2026-12-07', 1, 0, 'Dikembalikan', 'Dikembalikan tepat waktu dalam kondisi baik.'),
('TRX-20261209-002', 4, 2, 1, '2026-12-09', '2026-12-16', NULL, 1, 0, 'Dipinjam', 'Peminjaman bacaan akhir pekan.'),
('TRX-20261203-003', 2, 3, 1, '2026-12-03', '2026-12-10', NULL, 1, 0, 'Dipinjam', 'Referensi tugas basis data.');

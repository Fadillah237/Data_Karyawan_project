-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 07 Agu 2026 pada 04.40
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_karyawan`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `karyawan`
--

CREATE TABLE `karyawan` (
  `id` int(11) NOT NULL,
  `nip` varchar(20) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) NOT NULL,
  `jabatan` varchar(100) DEFAULT NULL,
  `departemen` varchar(100) DEFAULT NULL,
  `tanggal_masuk` date DEFAULT NULL,
  `alamat` text NOT NULL,
  `status` enum('Aktif','Nonaktif') DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `karyawan`
--

INSERT INTO `karyawan` (`id`, `nip`, `nama`, `email`, `no_hp`, `jabatan`, `departemen`, `tanggal_masuk`, `alamat`, `status`, `foto`, `created_at`) VALUES
(1, '123345', 'Asep Japar', 'Asepjapar@gmail.com', '083892458854', 'Bupati Sukabumi', 'Pemerintah', '2026-08-05', 'Kp.Cikukulu Rt.18 Rw.05 Des.Cisande Kec.Cicantayan Kab.Sukabumi Jawabarat 43155', 'Aktif', 'krywn_6a72b5e741d75.jpeg', '2026-08-05 04:00:12'),
(3, '1218817', 'Ayep Jaki', 'Ayepjaki@gmail.com', '0895337009616', 'Wali Kota Sukabumi', 'Pemerintah', '2026-08-05', 'Kp.Sukabumi', 'Aktif', 'krywn_6a72c1644a51a.jpg', '2026-08-05 04:51:48'),
(7, '12r112r51', 'Bucer', 'Bucerramdan@gmail.com', '98789786', 'Ayah Ramdan', 'Kepala Keluarga', '2026-07-10', 'Jampang kulon', 'Aktif', 'krywn_6a74312dcd56d.png', '2026-08-06 07:01:01'),
(8, '131233', 'Ade Gelar', 'Adegelar@gmail.com', '8782683', 'Kepala Rumah Tangga', 'Keluarga Babas', '2022-07-30', 'Jampang Kulon', 'Aktif', 'krywn_6a74319223b96.jpeg', '2026-08-06 07:02:42');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tugas`
--

CREATE TABLE `tugas` (
  `id` int(11) NOT NULL,
  `karyawan_id` int(11) NOT NULL,
  `judul` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `status` enum('Belum Dikerjakan','Proses','Selesai','Revisi') NOT NULL DEFAULT 'Belum Dikerjakan',
  `deadline` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `catatan_karyawan` text DEFAULT NULL,
  `berkas_tugas` varchar(255) DEFAULT NULL,
  `berkas_revisi` varchar(255) DEFAULT NULL,
  `catatan_admin` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `tugas`
--

INSERT INTO `tugas` (`id`, `karyawan_id`, `judul`, `deskripsi`, `status`, `deadline`, `created_at`, `updated_at`, `catatan_karyawan`, `berkas_tugas`, `berkas_revisi`, `catatan_admin`) VALUES
(1, 1, 'Ngaspal Jalan', 'Jalan Kabupaten jelek', 'Selesai', '2026-08-30', '2026-08-05 07:52:30', '2026-08-06 06:48:38', 'tydtydtdkokok', 'tugas_6a742994eb354.png', 'tugas_6a742e3f78230.png', 'JALAN NYA MASIH JELEK'),
(4, 8, 'Berishkan halaman depan rumah', 'Sapu dapur dan pel dapur, bersihkan halaman belakang', 'Selesai', '2026-08-30', '2026-08-06 07:20:01', '2026-08-06 07:21:43', NULL, 'tugas_6a7435c44401d.png', 'tugas_6a74360749ae3.png', 'Halaman belakang belum anda rapihkan');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `karyawan_id` int(11) DEFAULT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','user','karyawan') NOT NULL DEFAULT 'user'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `karyawan_id`, `nama`, `email`, `password`, `role`) VALUES
(1, NULL, 'Fadillah', 'fadillahmuhammad222@gmail.com', '$2y$10$HLp4JZWF7.4XdHQ0AKgp2uINLmJfkQ02PxNEY7uiuNpZrwaJBS09G', 'admin'),
(2, NULL, 'Asep Japar', 'Asepjapar@gmail.com', '$2y$10$1qrJgAfqz/WLZweDmByBdejlZ/YKdt3ggocZYXUdnXcG2m0H3M7ci', 'karyawan'),
(7, NULL, 'Bucer', 'Bucerramdan@gmail.com', '$2y$10$YNgmc162zdjccQ7RKrPNo.m1178blqX01V.T8GkcduDOdrgYqCA.C', 'admin'),
(8, NULL, 'Ade Gelar', 'Adegelar@gmail.com', '$2y$10$K15L3D4H7agJ0JTyWQ1jm.sHKPabnNdcHEM8OsrWTgGQQiPUJneGG', 'karyawan');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `karyawan`
--
ALTER TABLE `karyawan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `tugas`
--
ALTER TABLE `tugas`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_tugas_karyawan` (`karyawan_id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `fk_users_karyawan` (`karyawan_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `karyawan`
--
ALTER TABLE `karyawan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `tugas`
--
ALTER TABLE `tugas`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `tugas`
--
ALTER TABLE `tugas`
  ADD CONSTRAINT `fk_tugas_karyawan` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_karyawan` FOREIGN KEY (`karyawan_id`) REFERENCES `karyawan` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;

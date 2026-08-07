<?php

// Kembalikan mysqli ke mode lama: fungsi mysqli_* mengembalikan `false` saat gagal,
// bukan melempar exception. Ini WAJIB dipanggil SEBELUM mysqli_connect(), supaya cocok
// dengan gaya pengecekan error (if (!$conn), if ($stmt === false)) yang dipakai di
// seluruh kode proses.php / index.php. Tanpa ini, di PHP 8.1+ error mysqli akan
// melempar exception yang tidak tertangkap -> fatal error -> halaman blank putih.
mysqli_report(MYSQLI_REPORT_OFF);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_karyawan";

$conn = mysqli_connect($host, $user, $pass, $db);

if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
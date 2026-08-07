<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$uploadDir = __DIR__ . "/../../uploads/tugas/";
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tugasId = (int) ($_POST['tugas_id'] ?? 0);
    $catatan = trim($_POST['catatan'] ?? '');
    $action  = trim($_POST['submit_action'] ?? 'draf');

    // Tentukan status berdasarkan tombol yang diklik karyawan
    $status = ($action === 'kirim') ? 'selesai' : 'proses';

    if ($tugasId <= 0) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Data tugas tidak valid!'];
        header("Location: index.php");
        exit;
    }

    // 1. Ambil data berkas lama
    $stmtCheck = mysqli_prepare($conn, "SELECT berkas_tugas FROM tugas WHERE id = ? LIMIT 1");
    if ($stmtCheck === false) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Kesalahan struktur database: ' . mysqli_error($conn)];
        header("Location: index.php");
        exit;
    }

    mysqli_stmt_bind_param($stmtCheck, "i", $tugasId);
    mysqli_stmt_execute($stmtCheck);
    $resultCheck = mysqli_stmt_get_result($stmtCheck);
    $tugasLama = mysqli_fetch_assoc($resultCheck);

    $namaFileBaru = $tugasLama['berkas_tugas'] ?? null;

    // 2. Unggah file baru jika ada dikirim
    if (isset($_FILES['berkas_tugas']) && $_FILES['berkas_tugas']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['berkas_tugas'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'zip'];

        if (in_array($ext, $allowedExt, true) && $file['size'] <= 5 * 1024 * 1024) { // Max 5MB
            $fileName = uniqid('tugas_') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
                if ($namaFileBaru && file_exists($uploadDir . $namaFileBaru)) {
                    unlink($uploadDir . $namaFileBaru);
                }
                $namaFileBaru = $fileName;
            }
        }
    }

    // 3. Update status pengerjaan
    $stmtUpdate = mysqli_prepare($conn, "UPDATE tugas SET catatan_karyawan = ?, berkas_tugas = ?, status = ? WHERE id = ?");
    if ($stmtUpdate === false) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Query update gagal, periksa struktur kolom tabel tugas: ' . mysqli_error($conn)];
        header("Location: index.php");
        exit;
    }

    mysqli_stmt_bind_param($stmtUpdate, "sssi", $catatan, $namaFileBaru, $status, $tugasId);

    if (mysqli_stmt_execute($stmtUpdate)) {
        if ($status === 'selesai') {
            $msg = 'Hasil tugas berhasil terkirim ke Admin (Status: Selesai).';
        } else {
            $msg = 'Pengerjaan tugas berhasil disimpan sebagai draf (Status: Proses).';
        }
        $_SESSION['flash'] = ['type' => 'success', 'msg' => $msg];
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui data tugas: ' . mysqli_stmt_error($stmtUpdate)];
    }
}

header("Location: index.php");
exit;
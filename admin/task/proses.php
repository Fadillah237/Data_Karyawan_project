<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$aksi = $_POST['aksi'] ?? '';
// 1. TAMBAHKAN 'Revisi' KE DALAM STATUS VALID
$statusValid = ['Belum Dikerjakan', 'Proses', 'Selesai', 'Revisi'];

// ================= TAMBAH =================
if ($aksi === 'tambah') {

    try {
        $karyawan_id  = (int) ($_POST['karyawan_id'] ?? 0);
        $judul        = trim($_POST['judul'] ?? '');
        $deskripsi    = trim($_POST['deskripsi'] ?? '');
        $status       = $_POST['status'] ?? 'Belum Dikerjakan';
        $deadline     = trim($_POST['deadline'] ?? '');
        $catatanAdmin = trim($_POST['catatan_admin'] ?? ''); // 2. AMBIL CATATAN ADMIN

        if ($karyawan_id <= 0 || $judul === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Karyawan dan judul tugas wajib diisi!'];
            header("Location: index.php");
            exit;
        }

        if (!in_array($status, $statusValid, true)) {
            $status = 'Belum Dikerjakan';
        }

        // Pastikan karyawan memang ada
        $cekStmt = mysqli_prepare($conn, "SELECT id FROM karyawan WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($cekStmt, "i", $karyawan_id);
        mysqli_stmt_execute($cekStmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($cekStmt)) === 0) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Karyawan tidak ditemukan.'];
            header("Location: index.php");
            exit;
        }

        $deadline = $deadline !== '' ? $deadline : null;

        // 3. MASUKKAN KOLOM catatan_admin KE QUERY INSERT
        $stmt = mysqli_prepare($conn, "INSERT INTO tugas (karyawan_id, judul, deskripsi, status, deadline, catatan_admin) VALUES (?,?,?,?,?,?)");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query INSERT tugas: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "isssss", $karyawan_id, $judul, $deskripsi, $status, $deadline, $catatanAdmin);

        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Gagal eksekusi query INSERT tugas: ' . mysqli_stmt_error($stmt));
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas berhasil ditambahkan.'];

    } catch (Throwable $e) {
        error_log('[tugas/proses.php][tambah] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menambahkan tugas. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// ================= EDIT =================
if ($aksi === 'edit') {

    try {
        $id           = (int) ($_POST['id'] ?? 0);
        $karyawan_id  = (int) ($_POST['karyawan_id'] ?? 0);
        $judul        = trim($_POST['judul'] ?? '');
        $deskripsi    = trim($_POST['deskripsi'] ?? '');
        $status       = $_POST['status'] ?? 'Belum Dikerjakan';
        $deadline     = trim($_POST['deadline'] ?? '');
        $catatanAdmin = trim($_POST['catatan_admin'] ?? ''); // 4. AMBIL CATATAN ADMIN

        if ($id <= 0 || $karyawan_id <= 0 || $judul === '') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Karyawan dan judul tugas wajib diisi!'];
            header("Location: index.php");
            exit;
        }

        if (!in_array($status, $statusValid, true)) {
            $status = 'Belum Dikerjakan';
        }

        $cekStmt = mysqli_prepare($conn, "SELECT id FROM karyawan WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($cekStmt, "i", $karyawan_id);
        mysqli_stmt_execute($cekStmt);
        if (mysqli_num_rows(mysqli_stmt_get_result($cekStmt)) === 0) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Karyawan tidak ditemukan.'];
            header("Location: index.php");
            exit;
        }

        $deadline = $deadline !== '' ? $deadline : null;

        // 5. UPDATE KOLOM catatan_admin KE QUERY UPDATE
        $stmt = mysqli_prepare($conn, "UPDATE tugas SET karyawan_id=?, judul=?, deskripsi=?, status=?, deadline=?, catatan_admin=? WHERE id=?");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query UPDATE tugas: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "isssssi", $karyawan_id, $judul, $deskripsi, $status, $deadline, $catatanAdmin, $id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Gagal eksekusi query UPDATE tugas: ' . mysqli_stmt_error($stmt));
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas & catatan revisi berhasil diperbarui.'];

    } catch (Throwable $e) {
        error_log('[tugas/proses.php][edit] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui tugas. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// ================= APPROVE (TANDAI SELESAI) =================
if ($aksi === 'approve') {

    try {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Data tugas tidak ditemukan.'];
            header("Location: index.php");
            exit;
        }

        $stmt = mysqli_prepare($conn, "UPDATE tugas SET status = 'Selesai' WHERE id = ?");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query APPROVE tugas: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas disetujui dan ditandai selesai.'];
        } else {
            throw new RuntimeException('Gagal eksekusi query APPROVE tugas: ' . mysqli_stmt_error($stmt));
        }
    } catch (Throwable $e) {
        error_log('[tugas/proses.php][approve] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menyetujui tugas. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// ================= HAPUS =================
if ($aksi === 'hapus') {

    try {
        $id = (int) ($_POST['id'] ?? 0);

        if ($id <= 0) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Data tugas tidak ditemukan.'];
            header("Location: index.php");
            exit;
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM tugas WHERE id=?");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query DELETE tugas: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas berhasil dihapus.'];
        } else {
            throw new RuntimeException('Gagal eksekusi query DELETE tugas: ' . mysqli_stmt_error($stmt));
        }
    } catch (Throwable $e) {
        error_log('[tugas/proses.php][hapus] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menghapus tugas. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// Jika aksi tidak dikenali
header("Location: index.php");
exit;
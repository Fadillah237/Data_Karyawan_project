<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$aksi      = $_POST['aksi'] ?? '';
$userEmail = $_SESSION['email'] ?? '';

// ---------- UBAH PROFIL ----------
if ($aksi === 'edit_profil') {
    $id       = (int) ($_POST['id'] ?? 0);
    $nama     = trim($_POST['nama'] ?? '');
    $noHp     = trim($_POST['no_hp'] ?? '');
    $alamat   = trim($_POST['alamat'] ?? '');
    $fotoLama = $_POST['foto_lama'] ?? '';

    $uploadDir = __DIR__ . "/../../admin/uploads/karyawan/";
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }

    $fotoBaru = $fotoLama;
    if (!empty($_FILES['foto']['name']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto'];
        $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $allowedExt = ['jpg', 'jpeg', 'png'];

        if (in_array($ext, $allowedExt, true) && $file['size'] <= 2 * 1024 * 1024) {
            $fileName = uniqid('krywn_') . '.' . $ext;
            if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
                if ($fotoLama && file_exists($uploadDir . $fotoLama)) {
                    unlink($uploadDir . $fotoLama);
                }
                $fotoBaru = $fileName;
            }
        }
    }

    // Update tabel karyawan & users
    $stmt1 = mysqli_prepare($conn, "UPDATE karyawan SET nama = ?, no_hp = ?, alamat = ?, foto = ? WHERE email = ?");
    mysqli_stmt_bind_param($stmt1, "sssss", $nama, $noHp, $alamat, $fotoBaru, $userEmail);
    mysqli_stmt_execute($stmt1);

    $stmt2 = mysqli_prepare($conn, "UPDATE users SET nama = ? WHERE email = ?");
    mysqli_stmt_bind_param($stmt2, "ss", $nama, $userEmail);
    mysqli_stmt_execute($stmt2);

    $_SESSION['nama']  = $nama;
    $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Profil berhasil diperbarui!'];

    header("Location: index.php");
    exit;
}

// ---------- GANTI PASSWORD ----------
if ($aksi === 'ganti_password') {
    $passLama = $_POST['password_lama'] ?? '';
    $passBaru = $_POST['password_baru'] ?? '';
    $konfPass = $_POST['konfirmasi_password'] ?? '';

    if ($passBaru !== $konfPass) {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Konfirmasi password baru tidak cocok!'];
        header("Location: password.php");
        exit;
    }

    $stmtUser = mysqli_prepare($conn, "SELECT password FROM users WHERE email = ? LIMIT 1");
    mysqli_stmt_bind_param($stmtUser, "s", $userEmail);
    mysqli_stmt_execute($stmtUser);
    $user = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtUser));

    if ($user && password_verify($passLama, $user['password'])) {
        $hashBaru = password_hash($passBaru, PASSWORD_DEFAULT);
        $stmtUp = mysqli_prepare($conn, "UPDATE users SET password = ? WHERE email = ?");
        mysqli_stmt_bind_param($stmtUp, "ss", $hashBaru, $userEmail);
        mysqli_stmt_execute($stmtUp);

        $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Password berhasil diperbarui!'];
        header("Location: index.php");
        exit;
    } else {
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Password saat ini salah!'];
        header("Location: password.php");
        exit;
    }
}

header("Location: index.php");
exit;
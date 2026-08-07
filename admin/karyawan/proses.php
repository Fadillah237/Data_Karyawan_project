<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$uploadDir = __DIR__ . "/../uploads/karyawan/"; // pastikan direktori ini ada dan bisa ditulis oleh server
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$aksi = $_POST['aksi'] ?? '';

/**
 * Menangani upload foto. Mengembalikan nama file baru,
 * atau null jika tidak ada file valid yang diunggah.
 *
 * CATATAN: finfo_open() bisa mengembalikan `false` jika ekstensi PHP
 * "fileinfo" tidak aktif di server -> ada fallback validasi ekstensi
 * supaya tidak fatal error / blank putih.
 */
function uploadFoto(array $file, string $uploadDir): ?string
{
    if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
        return null;
    }

    $allowedTypes = ['image/jpeg', 'image/png', 'image/jpg'];
    $allowedExt   = ['jpg', 'jpeg', 'png'];
    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    $mime = null;
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo !== false) {
            $mime = finfo_file($finfo, $file['tmp_name']);
            finfo_close($finfo);
        }
    }

    if ($mime !== null) {
        if (!in_array($mime, $allowedTypes, true)) {
            return null;
        }
    } else {
        if (!in_array($ext, $allowedExt, true)) {
            return null;
        }
    }

    if ($file['size'] > 2 * 1024 * 1024) { // maks 2MB
        return null;
    }

    if ($ext === '') {
        return null;
    }

    $namaFile = uniqid('krywn_') . '.' . $ext;

    if (!move_uploaded_file($file['tmp_name'], $uploadDir . $namaFile)) {
        return null;
    }

    return $namaFile;
}

/**
 * Membuat password acak yang mudah dibaca (tanpa karakter ambigu 0/O, 1/l/I).
 */
function generatePasswordAkun(int $length = 10): string
{
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnopqrstuvwxyz23456789';
    $max = strlen($chars) - 1;
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $chars[random_int(0, $max)];
    }
    return $password;
}

/**
 * Membuat atau memperbarui akun login di tabel `users`.
 *
 * @return array{status:string,password:?string,error:?string}
 *   status: 'created' | 'updated' | 'exists' | 'failed'
 */
function buatAkunKaryawan($conn, string $nama, string $email, ?string $passwordInput, string $role = 'karyawan'): array
{
    // Normalisasi string role ke lowercase
    $role = strtolower(trim($role));

    // Cek apakah email sudah ada di tabel users
    $checkStmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ? LIMIT 1");
    if ($checkStmt === false) {
        return ['status' => 'failed', 'password' => null, 'error' => mysqli_error($conn)];
    }
    mysqli_stmt_bind_param($checkStmt, "s", $email);
    mysqli_stmt_execute($checkStmt);
    $checkResult = mysqli_stmt_get_result($checkStmt);

    if ($checkResult && mysqli_num_rows($checkResult) > 0) {
        // Jika akun sudah ada, perbarui nama dan role akunnya
        $user = mysqli_fetch_assoc($checkResult);
        $updateStmt = mysqli_prepare($conn, "UPDATE users SET nama = ?, role = ? WHERE id = ?");
        if ($updateStmt === false) {
            return ['status' => 'failed', 'password' => null, 'error' => mysqli_error($conn)];
        }
        mysqli_stmt_bind_param($updateStmt, "ssi", $nama, $role, $user['id']);
        if (!mysqli_stmt_execute($updateStmt)) {
            return ['status' => 'failed', 'password' => null, 'error' => mysqli_stmt_error($updateStmt)];
        }
        return ['status' => 'updated', 'password' => null, 'error' => null];
    }

    // Jika akun belum ada, buat akun baru
    $passwordPlain = ($passwordInput !== null && $passwordInput !== '')
        ? $passwordInput
        : generatePasswordAkun();

    $passwordHash = password_hash($passwordPlain, PASSWORD_DEFAULT);

    $insertStmt = mysqli_prepare($conn, "INSERT INTO users (nama, email, password, role) VALUES (?,?,?,?)");
    if ($insertStmt === false) {
        return ['status' => 'failed', 'password' => null, 'error' => mysqli_error($conn)];
    }
    mysqli_stmt_bind_param($insertStmt, "ssss", $nama, $email, $passwordHash, $role);

    if (!mysqli_stmt_execute($insertStmt)) {
        return ['status' => 'failed', 'password' => null, 'error' => mysqli_stmt_error($insertStmt)];
    }

    return ['status' => 'created', 'password' => $passwordPlain, 'error' => null];
}

// ================= TAMBAH =================
if ($aksi === 'tambah') {

    $fotoUntukCleanup = null;

    try {
        $nip           = trim($_POST['nip'] ?? '');
        $nama          = trim($_POST['nama'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $no_hp         = trim($_POST['no_hp'] ?? '');
        $jabatan       = trim($_POST['jabatan'] ?? '');
        $departemen    = trim($_POST['departemen'] ?? '');
        $tanggal_masuk = trim($_POST['tanggal_masuk'] ?? '');
        $alamat        = trim($_POST['alamat'] ?? '');
        $status        = $_POST['status'] ?? 'Aktif';

        $buatAkun          = isset($_POST['buat_akun']) && $_POST['buat_akun'] === '1';
        $passwordAkunInput = trim($_POST['password_akun'] ?? '');
        $roleAkun          = trim($_POST['role_akun'] ?? 'karyawan'); // Menerima pilihan role dari form

        if (empty($nip) || empty($nama) || empty($email) || empty($jabatan) || empty($departemen)) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Semua field wajib diisi!'];
            header("Location: index.php");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Format email tidak valid!'];
            header("Location: index.php");
            exit;
        }

        // Validasi password akun: jika diisi, minimal 8 karakter.
        // Kalau dikosongkan, tidak perlu divalidasi karena akan digenerate otomatis.
        if ($buatAkun && $passwordAkunInput !== '' && strlen($passwordAkunInput) < 8) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Password akun minimal 8 karakter!'];
            header("Location: index.php");
            exit;
        }

        // tanggal_masuk bertipe DATE: kirim null (bukan string kosong) jika tidak diisi
        $tanggal_masuk = $tanggal_masuk !== '' ? $tanggal_masuk : null;

        $foto = null;
        if (!empty($_FILES['foto']['name'])) {
            $foto = uploadFoto($_FILES['foto'], $uploadDir);
            $fotoUntukCleanup = $foto;
        }

        mysqli_begin_transaction($conn);

        $stmt = mysqli_prepare($conn, "INSERT INTO karyawan (nip, nama, email, no_hp, jabatan, departemen, tanggal_masuk, alamat, status, foto) VALUES (?,?,?,?,?,?,?,?,?,?)");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query INSERT karyawan: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "ssssssssss", $nip, $nama, $email, $no_hp, $jabatan, $departemen, $tanggal_masuk, $alamat, $status, $foto);

        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Gagal eksekusi query INSERT karyawan: ' . mysqli_stmt_error($stmt));
        }

        $pesan = 'Data karyawan berhasil ditambahkan.';

        if ($buatAkun) {
            $akun = buatAkunKaryawan($conn, $nama, $email, $passwordAkunInput, $roleAkun);

            if ($akun['status'] === 'created') {
                $pesan .= ' Akun login (' . htmlspecialchars($roleAkun) . ') juga berhasil dibuat — Email: ' . $email . ', Password: ' . $akun['password'] . '. Segera berikan ke user terkait.';
            } elseif ($akun['status'] === 'updated') {
                $pesan .= ' Email sudah terdaftar, role & nama akun user berhasil diperbarui menjadi ' . htmlspecialchars($roleAkun) . '.';
            } else {
                throw new RuntimeException('Gagal membuat/memperbarui akun user: ' . $akun['error']);
            }
        }

        mysqli_commit($conn);
        $_SESSION['flash'] = ['type' => 'success', 'msg' => $pesan];

    } catch (Throwable $e) {
        mysqli_rollback($conn);
        // bersihkan file foto yang sudah terlanjur terupload jika transaksi dibatalkan
        if ($fotoUntukCleanup && file_exists($uploadDir . $fotoUntukCleanup)) {
            unlink($uploadDir . $fotoUntukCleanup);
        }
        error_log('[karyawan/proses.php][tambah] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menambahkan data karyawan. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// ================= EDIT =================
if ($aksi === 'edit') {

    try {
        $id            = (int) ($_POST['id'] ?? 0);
        $nip           = trim($_POST['nip'] ?? '');
        $nama          = trim($_POST['nama'] ?? '');
        $email         = trim($_POST['email'] ?? '');
        $no_hp         = trim($_POST['no_hp'] ?? '');
        $jabatan       = trim($_POST['jabatan'] ?? '');
        $departemen    = trim($_POST['departemen'] ?? '');
        $tanggal_masuk = trim($_POST['tanggal_masuk'] ?? '');
        $alamat        = trim($_POST['alamat'] ?? '');
        $status        = $_POST['status'] ?? 'Aktif';
        $fotoLama      = $_POST['foto_lama'] ?? '';

        $buatAkun          = isset($_POST['buat_akun']) && $_POST['buat_akun'] === '1';
        $passwordAkunInput = trim($_POST['password_akun'] ?? '');
        $roleAkun          = trim($_POST['role_akun'] ?? 'karyawan'); // Menerima pilihan role dari form

        if ($id <= 0 || empty($nip) || empty($nama) || empty($email) || empty($jabatan) || empty($departemen)) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Semua field wajib diisi!'];
            header("Location: index.php");
            exit;
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Format email tidak valid!'];
            header("Location: index.php");
            exit;
        }

        // Validasi password akun: jika diisi, minimal 8 karakter.
        // Kalau dikosongkan, tidak perlu divalidasi karena akan digenerate otomatis.
        if ($buatAkun && $passwordAkunInput !== '' && strlen($passwordAkunInput) < 8) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Password akun minimal 8 karakter!'];
            header("Location: index.php");
            exit;
        }

        // tanggal_masuk bertipe DATE: kirim null (bukan string kosong) jika tidak diisi
        $tanggal_masuk = $tanggal_masuk !== '' ? $tanggal_masuk : null;

        $foto = $fotoLama;
        if (!empty($_FILES['foto']['name'])) {
            $fotoBaru = uploadFoto($_FILES['foto'], $uploadDir);
            if ($fotoBaru) {
                if ($fotoLama && file_exists($uploadDir . $fotoLama)) {
                    unlink($uploadDir . $fotoLama);
                }
                $foto = $fotoBaru;
            }
        }

        $stmt = mysqli_prepare($conn, "UPDATE karyawan SET nip=?, nama=?, email=?, no_hp=?, jabatan=?, departemen=?, tanggal_masuk=?, alamat=?, status=?, foto=? WHERE id=?");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query UPDATE: ' . mysqli_error($conn));
        }
        mysqli_stmt_bind_param($stmt, "ssssssssssi", $nip, $nama, $email, $no_hp, $jabatan, $departemen, $tanggal_masuk, $alamat, $status, $foto, $id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new RuntimeException('Gagal eksekusi query UPDATE: ' . mysqli_stmt_error($stmt));
        }

        $pesan = 'Data karyawan berhasil diperbarui.';

        if ($buatAkun) {
            $akun = buatAkunKaryawan($conn, $nama, $email, $passwordAkunInput, $roleAkun);

            if ($akun['status'] === 'created') {
                $pesan .= ' Akun login (' . htmlspecialchars($roleAkun) . ') juga berhasil dibuat — Email: ' . $email . ', Password: ' . $akun['password'] . '.';
            } elseif ($akun['status'] === 'updated') {
                $pesan .= ' Role akun login berhasil diperbarui menjadi ' . htmlspecialchars($roleAkun) . '.';
            } else {
                $pesan = 'Data karyawan berhasil diperbarui, namun gagal memperbarui/membuat akun login: ' . $akun['error'];
            }
        }

        $_SESSION['flash'] = ['type' => 'success', 'msg' => $pesan];

    } catch (Throwable $e) {
        error_log('[karyawan/proses.php][edit] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui data karyawan. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// ================= HAPUS =================
if ($aksi === 'hapus') {

    try {
        $id   = (int) ($_POST['id'] ?? 0);
        $foto = $_POST['foto'] ?? '';

        if ($id <= 0) {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Data tidak ditemukan.'];
            header("Location: index.php");
            exit;
        }

        // Ambil dulu email karyawan SEBELUM dihapus, supaya nanti bisa dipakai
        // untuk mencari & menghapus akun login terkait di tabel users.
        $emailKaryawan = null;
        $emailStmt = mysqli_prepare($conn, "SELECT email FROM karyawan WHERE id=?");
        if ($emailStmt !== false) {
            mysqli_stmt_bind_param($emailStmt, "i", $id);
            mysqli_stmt_execute($emailStmt);
            $emailResult = mysqli_stmt_get_result($emailStmt);
            $row = $emailResult ? mysqli_fetch_assoc($emailResult) : null;
            $emailKaryawan = $row['email'] ?? null;
        }

        $stmt = mysqli_prepare($conn, "DELETE FROM karyawan WHERE id=?");
        if ($stmt === false) {
            throw new RuntimeException('Gagal menyiapkan query DELETE: ' . mysqli_error($conn));
        }

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (mysqli_stmt_execute($stmt)) {
            // PENTING: execute() bisa return TRUE walau tidak ada baris yang
            // benar-benar terhapus (misal id tidak cocok dengan baris manapun).
            // Karena itu kita WAJIB cek affected_rows sebelum menganggapnya sukses.
            $affected = mysqli_stmt_affected_rows($stmt);

            if ($affected > 0) {
                if ($foto && file_exists($uploadDir . $foto)) {
                    unlink($uploadDir . $foto);
                }

                $pesan = 'Data karyawan berhasil dihapus.';

                // Hapus juga akun login terkait (kalau ada) berdasarkan email karyawan.
                if ($emailKaryawan) {
                    $userStmt = mysqli_prepare($conn, "DELETE FROM users WHERE email=?");
                    if ($userStmt !== false) {
                        mysqli_stmt_bind_param($userStmt, "s", $emailKaryawan);
                        if (mysqli_stmt_execute($userStmt)) {
                            $userAffected = mysqli_stmt_affected_rows($userStmt);
                            if ($userAffected > 0) {
                                $pesan .= ' Akun login terkait juga ikut dihapus.';
                            }
                        } else {
                            // Karyawan tetap terhapus meski hapus akun user gagal;
                            // catat di error log supaya bisa ditelusuri manual.
                            error_log('[karyawan/proses.php][hapus] Gagal hapus akun users terkait: ' . mysqli_stmt_error($userStmt));
                        }
                    }
                }

                $_SESSION['flash'] = ['type' => 'success', 'msg' => $pesan];
            } else {
                // Query berhasil dijalankan tapi tidak ada baris yang cocok dengan id ini.
                // Ini kemungkinan penyebab data "kelihatan terhapus" tapi sebenarnya
                // masih ada di database (id tidak match, atau row sudah terhapus sebelumnya).
                error_log('[karyawan/proses.php][hapus] DELETE dieksekusi tapi 0 baris terhapus. id=' . $id);
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Data tidak ditemukan atau sudah terhapus sebelumnya (id: ' . $id . ').'];
            }
        } else {
            throw new RuntimeException('Gagal eksekusi query DELETE: ' . mysqli_stmt_error($stmt));
        }
    } catch (Throwable $e) {
        error_log('[karyawan/proses.php][hapus] ' . $e->getMessage());
        $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal menghapus data karyawan. Silakan cek error log server untuk detail.'];
    }

    header("Location: index.php");
    exit;
}

// Jika aksi tidak dikenali
header("Location: index.php");
exit;
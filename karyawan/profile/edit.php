<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$userEmail = $_SESSION['email'] ?? '';

// Ambil data profil karyawan
$stmtKaryawan = mysqli_prepare($conn, "SELECT * FROM karyawan WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmtKaryawan, "s", $userEmail);
mysqli_stmt_execute($stmtKaryawan);
$karyawan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKaryawan));

$pageTitle  = 'Edit Profil';
$activePage = 'profile';

require_once __DIR__ . "/../layout/navbar.php";
?>

<div class="card" style="max-width: 680px; margin: 0 auto;">
    <div class="card-body">
        <h5 style="font-size:18px; font-weight:700; color:var(--ink); margin-bottom: 20px;">Edit Informasi Profil</h5>

        <form method="POST" action="proses.php" enctype="multipart/form-data">
            <input type="hidden" name="aksi" value="edit_profil">
            <input type="hidden" name="id" value="<?= (int) ($karyawan['id'] ?? 0); ?>">
            <input type="hidden" name="foto_lama" value="<?= htmlspecialchars($karyawan['foto'] ?? ''); ?>">

            <div class="field">
                <label>Nama Lengkap <span class="req">*</span></label>
                <input type="text" name="nama" class="input" value="<?= htmlspecialchars($karyawan['nama'] ?? $_SESSION['nama']); ?>" required>
            </div>

            <div class="field-row">
                <div class="field">
                    <label>No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" class="input" value="<?= htmlspecialchars($karyawan['no_hp'] ?? ''); ?>">
                </div>
                <div class="field">
                    <label>Email (Tidak dapat diubah)</label>
                    <input type="email" class="input" value="<?= htmlspecialchars($karyawan['email'] ?? $_SESSION['email']); ?>" readonly style="background:#f8f9fd;">
                </div>
            </div>

            <div class="field">
                <label>Alamat</label>
                <textarea name="alamat" class="input" rows="3"><?= htmlspecialchars($karyawan['alamat'] ?? ''); ?></textarea>
            </div>

            <div class="field">
                <label>Foto Profil Baru <span style="font-weight:400;color:var(--slate);">(JPG/PNG maks 2MB)</span></label>
                <input type="file" name="foto" class="input" accept="image/png, image/jpeg">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                <a href="index.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . "/../layout/footer.php";
?>
<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$pageTitle  = 'Ganti Password';
$activePage = 'profile';

require_once __DIR__ . "/../layout/navbar.php";
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class="alert <?= $_SESSION['flash']['type']; ?>" style="margin-bottom: 20px;">
        <span><?= htmlspecialchars($_SESSION['flash']['msg']); ?></span>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="card" style="max-width: 520px; margin: 0 auto;">
    <div class="card-body">
        <h5 style="font-size:18px; font-weight:700; color:var(--ink); margin-bottom: 20px;">Ganti Password Akun</h5>

        <form method="POST" action="proses.php">
            <input type="hidden" name="aksi" value="ganti_password">

            <div class="field">
                <label>Password Saat Ini <span class="req">*</span></label>
                <input type="password" name="password_lama" class="input" required>
            </div>

            <div class="field">
                <label>Password Baru <span class="req">*</span></label>
                <input type="password" name="password_baru" class="input" required minlength="6">
            </div>

            <div class="field">
                <label>Konfirmasi Password Baru <span class="req">*</span></label>
                <input type="password" name="konfirmasi_password" class="input" required minlength="6">
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:20px;">
                <a href="index.php" class="btn btn-outline">Batal</a>
                <button type="submit" class="btn btn-primary">Perbarui Password</button>
            </div>
        </form>
    </div>
</div>

<?php
require_once __DIR__ . "/../layout/footer.php";
?>
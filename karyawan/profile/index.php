<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$userEmail = $_SESSION['email'] ?? '';

// Ambil data profil karyawan berdasarkan email
$stmtKaryawan = mysqli_prepare($conn, "SELECT * FROM karyawan WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmtKaryawan, "s", $userEmail);
mysqli_stmt_execute($stmtKaryawan);
$karyawan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKaryawan));

$pageTitle  = 'Profil Saya';
$activePage = 'profile';

// Path foto profil karyawan
$fotoKaryawan   = $karyawan['foto'] ?? '';
$pathFotoServer = __DIR__ . '/../../admin/uploads/karyawan/' . $fotoKaryawan;
$pathFotoWeb    = '../../admin/uploads/karyawan/' . htmlspecialchars($fotoKaryawan);
$fotoAda        = !empty($fotoKaryawan) && file_exists($pathFotoServer);

require_once __DIR__ . "/../layout/navbar.php";
?>

<?php if (isset($_SESSION['flash'])): ?>
    <div class="alert <?= $_SESSION['flash']['type']; ?>" style="margin-bottom: 20px;">
        <span><?= htmlspecialchars($_SESSION['flash']['msg']); ?></span>
    </div>
    <?php unset($_SESSION['flash']); ?>
<?php endif; ?>

<div class="card">
    <div class="card-body">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
            <h5 style="font-size:18px; font-weight:700; color:var(--ink);">Informasi Profil Karyawan</h5>
            <div style="display:flex; gap:8px;">
                <a href="edit.php" class="btn btn-outline btn-sm">Edit Profil</a>
                <a href="password.php" class="btn btn-primary btn-sm">Ganti Password</a>
            </div>
        </div>

        <div style="display:flex; gap:24px; align-items:flex-start; flex-wrap:wrap;">
            <div style="text-align:center;">
                <?php if ($fotoAda): ?>
                    <img src="<?= $pathFotoWeb; ?>" alt="Foto Profil" style="width:120px; height:120px; border-radius:18px; object-fit:cover; border:2px solid var(--line);">
                <?php else: ?>
                    <div style="width:120px; height:120px; border-radius:18px; background:var(--indigo,#4338ca); color:#fff; display:flex; align-items:center; justify-content:center; font-size:42px; font-weight:700;">
                        <?= htmlspecialchars(strtoupper(substr($_SESSION['nama'] ?? 'K', 0, 1))); ?>
                    </div>
                <?php endif; ?>
            </div>

            <div style="flex:1; min-width:280px;">
                <table class="tbl" style="border:none;">
                    <tr>
                        <td style="width:140px; font-weight:600; color:var(--slate);">Nama Lengkap</td>
                        <td>: <strong><?= htmlspecialchars($karyawan['nama'] ?? $_SESSION['nama']); ?></strong></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">NIP</td>
                        <td>: <?= htmlspecialchars($karyawan['nip'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">Email</td>
                        <td>: <?= htmlspecialchars($karyawan['email'] ?? $_SESSION['email']); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">No. HP / WhatsApp</td>
                        <td>: <?= htmlspecialchars($karyawan['no_hp'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">Jabatan</td>
                        <td>: <?= htmlspecialchars($karyawan['jabatan'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">Departemen</td>
                        <td>: <?= htmlspecialchars($karyawan['departemen'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">Tanggal Masuk</td>
                        <td>: <?= htmlspecialchars($karyawan['tanggal_masuk'] ?? '-'); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">Alamat</td>
                        <td>: <?= nl2br(htmlspecialchars($karyawan['alamat'] ?? '-')); ?></td>
                    </tr>
                    <tr>
                        <td style="font-weight:600; color:var(--slate);">Status Pegawai</td>
                        <td>: <span class="badge <?= strtolower($karyawan['status'] ?? '') === 'aktif' ? 'aktif' : 'nonaktif'; ?>"><?= htmlspecialchars($karyawan['status'] ?? 'Aktif'); ?></span></td>
                    </tr>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . "/../layout/footer.php";
?>
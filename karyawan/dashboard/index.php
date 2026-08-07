<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$userEmail = $_SESSION['email'] ?? '';

// 1. Ambil data profil karyawan berdasarkan email login
$stmtKaryawan = mysqli_prepare($conn, "SELECT * FROM karyawan WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmtKaryawan, "s", $userEmail);
mysqli_stmt_execute($stmtKaryawan);
$karyawan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKaryawan));

$karyawanId = $karyawan['id'] ?? 0;

// 2. Ambil ringkasan hitungan tugas karyawan ini
$statResult = mysqli_prepare($conn, "SELECT 
    COUNT(*) AS total,
    SUM(CASE WHEN status = 'Belum Dikerjakan' THEN 1 ELSE 0 END) AS belum,
    SUM(CASE WHEN status = 'Proses' THEN 1 ELSE 0 END) AS proses,
    SUM(CASE WHEN status = 'Revisi' THEN 1 ELSE 0 END) AS revisi,
    SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM tugas WHERE karyawan_id = ?");
mysqli_stmt_bind_param($statResult, "i", $karyawanId);
mysqli_stmt_execute($statResult);
$stat = mysqli_fetch_assoc(mysqli_stmt_get_result($statResult)) ?: ['total' => 0, 'belum' => 0, 'proses' => 0, 'revisi' => 0, 'selesai' => 0];

// 3. Ambil 5 tugas terbaru yang butuh perhatian
$tugasList = [];
if ($karyawanId > 0) {
    $stmtTugas = mysqli_prepare($conn, "SELECT id, judul, deskripsi, deadline, status, catatan_admin FROM tugas WHERE karyawan_id = ? ORDER BY id DESC LIMIT 5");
    if ($stmtTugas) {
        mysqli_stmt_bind_param($stmtTugas, "i", $karyawanId);
        mysqli_stmt_execute($stmtTugas);
        $tugasList = mysqli_stmt_get_result($stmtTugas);
    }
}

$pageTitle  = 'Dashboard Karyawan';
$activePage = 'dashboard';

$fotoKaryawan   = $karyawan['foto'] ?? '';
$pathFotoServer = __DIR__ . '/../../admin/uploads/karyawan/' . $fotoKaryawan;
$pathFotoWeb    = '../../admin/uploads/karyawan/' . htmlspecialchars($fotoKaryawan);
$fotoAda        = !empty($fotoKaryawan) && file_exists($pathFotoServer);

require_once __DIR__ . "/../layout/navbar.php";
?>

<!-- KARTU PROFIL KARYAWAN -->
<div class="card" style="margin-bottom: 20px;">
    <div class="profile-card">
        <?php if ($fotoAda): ?>
            <img class="profile-avatar-lg" src="<?= $pathFotoWeb; ?>" alt="Foto Profil">
        <?php else: ?>
            <div class="profile-avatar-lg">
                <?= htmlspecialchars(strtoupper(substr($_SESSION['nama'] ?? 'K', 0, 1))); ?>
            </div>
        <?php endif; ?>

        <div>
            <h3 style="margin: 0 0 4px 0; color: var(--ink);"><?= htmlspecialchars($karyawan['nama'] ?? $_SESSION['nama']); ?></h3>
            <div style="color: var(--slate); font-size: 14px;">
                NIP: <strong><?= htmlspecialchars($karyawan['nip'] ?? '-'); ?></strong> &bull; 
                Jabatan: <strong><?= htmlspecialchars($karyawan['jabatan'] ?? '-'); ?></strong> &bull; 
                Departemen: <strong><?= htmlspecialchars($karyawan['departemen'] ?? '-'); ?></strong>
            </div>
            <div style="margin-top: 8px;">
                <span class="badge <?= strtolower($karyawan['status'] ?? '') === 'aktif' ? 'aktif' : 'nonaktif'; ?>">
                    <?= htmlspecialchars($karyawan['status'] ?? 'Aktif'); ?>
                </span>
            </div>
        </div>
    </div>
</div>

<!-- STATISTIK RINGKASAN TUGAS -->
<div class="stat-grid" style="margin-bottom: 20px;">
    <div class="card stat-card">
        <div class="stat-label">Total Tugas</div>
        <div class="stat-value"><?= (int) $stat['total']; ?></div>
    </div>
    <div class="card stat-card">
        <div class="stat-label">Belum Dikerjakan</div>
        <div class="stat-value"><?= (int) $stat['belum']; ?></div>
    </div>
    <div class="card stat-card">
        <div class="stat-label">Sedang Diproses</div>
        <div class="stat-value"><?= (int) $stat['proses']; ?></div>
    </div>
    <div class="card stat-card">
        <div class="stat-label" style="color:#b42318;">Perlu Revisi</div>
        <div class="stat-value" style="color:#b42318;"><?= (int) $stat['revisi']; ?></div>
    </div>
</div>

<!-- DAFTAR TUGAS REVISI / TERBARU -->
<div class="card">
    <div class="card-body">
        <div class="toolbar" style="margin-bottom: 16px; display:flex; justify-content:space-between; align-items:center;">
            <h5 style="font-size:16px; font-weight:700; color:var(--ink);">Tugas Terbaru & Perlu Perhatian</h5>
            <a href="../tugas/index.php" class="btn btn-outline btn-sm">Lihat Semua Tugas →</a>
        </div>

        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th>Judul Tugas</th>
                        <th>Deskripsi & Pesan Revisi</th>
                        <th>Deadline</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tugasList && mysqli_num_rows($tugasList) > 0): ?>
                        <?php while ($t = mysqli_fetch_assoc($tugasList)): 
                            $st = $t['status'] ?? 'Belum Dikerjakan';
                            $isRevisi = strtolower($st) === 'revisi';
                        ?>
                            <tr style="<?= $isRevisi ? 'background: #fff5f5;' : ''; ?>">
                                <td><strong><?= htmlspecialchars($t['judul']); ?></strong></td>
                                <td>
                                    <div><?= nl2br(htmlspecialchars($t['deskripsi'] ?? '-')); ?></div>
                                    <?php if (!empty($t['catatan_admin'])): ?>
                                        <div style="margin-top:6px; padding:6px 10px; background:#fef2f2; border-left:3px solid #b42318; border-radius:4px; font-size:12px; color:#b42318;">
                                            <strong>Catatan Admin:</strong> <?= htmlspecialchars($t['catatan_admin']); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['deadline'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge-status status-<?= strtolower(str_replace(' ', '-', $st)); ?>">
                                        <?= htmlspecialchars($st); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="text-align:center; padding: 30px 15px;">
                                <div style="color: var(--slate); font-size: 14px;">Belum ada tugas dari admin untuk Anda.</div>
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php
require_once __DIR__ . "/../layout/footer.php";
?>
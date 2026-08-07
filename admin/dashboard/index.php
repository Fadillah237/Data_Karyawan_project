<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

// Statistik ringkas
$totalKaryawan = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM karyawan"))['total'] ?? 0;
$totalAktif    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM karyawan WHERE status='Aktif'"))['total'] ?? 0;
$totalUser     = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS total FROM users"))['total'] ?? 0;

// 5 karyawan terbaru
$recent = mysqli_query($conn, "SELECT * FROM karyawan ORDER BY created_at DESC LIMIT 5");

$active = 'dashboard';
$namaUser = $_SESSION['nama'] ?? 'Pengguna';
$inisial = strtoupper(substr($namaUser, 0, 1));
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Dashboard — Sistem Data Karyawan</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="../../assets/css/app.css" rel="stylesheet">
<style>
    body { display: block !important; }
    .content { margin-left: 0 !important; width: 100%; max-width: 100%; }
    .logout-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        border: 1px solid var(--border, #e2e5ee);
        color: var(--slate, #5b6178);
        text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }
    .logout-link:hover {
        background: #3A1F24;
        color: #F3B4B4;
        border-color: #3A1F24;
    }
    .logout-link svg { width: 18px; height: 18px; }
</style>
</head>
<body>

<div class="content">

    <nav class="topbar">
        <div>
            <h4>Dashboard</h4>
            <div class="page-sub">Ringkasan data kepegawaian</div>
        </div>
        <div class="topbar-user">
            <div class="who">
                <div class="name"><?= htmlspecialchars($namaUser); ?></div>
                <div class="role"><?= htmlspecialchars($_SESSION['role'] ?? '-'); ?></div>
            </div>
            <div class="avatar-circle"><?= htmlspecialchars($inisial); ?></div>
            <a href="../../auth/logout.php" class="logout-link" title="Logout">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><path d="M16 17l5-5-5-5"/><path d="M21 12H9"/></svg>
            </a>
        </div>
    </nav>

    <nav class="subnav">
        <a href="index.php" class="<?= $active === 'dashboard' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
            Dashboard
        </a>
        <a href="../karyawan/index.php" class="<?= $active === 'karyawan' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 20v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Karyawan
        </a>
        <a href="../task/index.php" class="<?= $active === 'tugas' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            Tugas
        </a>
    </nav>

    <div class="page">

        <div class="stat-grid">

            <div class="card stat-card">
                <div class="stat-icon tint-indigo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 20v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                </div>
                <div>
                    <div class="stat-label">Total Karyawan</div>
                    <div class="stat-value"><?= (int) $totalKaryawan; ?></div>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon tint-green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L4 5.5V11c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V5.5L12 2Z"/><path d="M9 12l2 2 4-4"/></svg>
                </div>
                <div>
                    <div class="stat-label">Karyawan Aktif</div>
                    <div class="stat-value"><?= (int) $totalAktif; ?></div>
                </div>
            </div>

            <div class="card stat-card">
                <div class="stat-icon tint-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 3.6-7 8-7s8 3 8 7"/></svg>
                </div>
                <div>
                    <div class="stat-label">Total Akun User</div>
                    <div class="stat-value"><?= (int) $totalUser; ?></div>
                </div>
            </div>

        </div>

        <div class="card">
            <div class="card-body">
                <div class="toolbar" style="margin-bottom:14px;">
                    <h5 style="font-size:16px;font-weight:700;color:var(--ink);">Karyawan Terbaru</h5>
                    <a href="../karyawan/index.php" class="btn btn-outline btn-sm">Lihat Semua</a>
                </div>

                <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Jabatan</th>
                            <th>Departemen</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($recent) > 0): ?>
                        <?php while ($k = mysqli_fetch_assoc($recent)): ?>
                        <tr>
                            <td>
                                <div class="cell-person">
                                    <?php if (!empty($k['foto']) && file_exists(__DIR__ . '/../uploads/karyawan/' . $k['foto'])): ?>
                                        <img class="thumb" src="../uploads/karyawan/<?= htmlspecialchars($k['foto']); ?>" alt="">
                                    <?php else: ?>
                                        <div class="thumb-fallback"><?= htmlspecialchars(strtoupper(substr($k['nama'], 0, 1))); ?></div>
                                    <?php endif; ?>
                                    <div class="meta">
                                        <div class="nama"><?= htmlspecialchars($k['nama']); ?></div>
                                        <div class="nip">NIP <?= htmlspecialchars($k['nip']); ?></div>
                                    </div>
                                </div>
                            </td>
                            <td><?= htmlspecialchars($k['jabatan']); ?></td>
                            <td><?= htmlspecialchars($k['departemen']); ?></td>
                            <td><span class="badge <?= strtolower($k['status']) === 'aktif' ? 'aktif' : 'nonaktif' ?>"><?= htmlspecialchars($k['status']); ?></span></td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="4">
                            <div class="empty-state">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                <p>Belum ada data karyawan.</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>
            </div>
        </div>

        <!-- PEMANGGILAN FOOTER LISENSI DARI LAYOUT -->
        <?php 
        $pathFooter = __DIR__ . "/../layout/footer.php";
        if (file_exists($pathFooter)) {
            require_once $pathFooter;
        } else {
        ?>
            <footer class="app-footer" style="margin-top: 40px; padding: 20px 0; border-top: 1px solid var(--border, #e2e5ee); color: var(--slate, #6b7280); font-size: 13px;">
                <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px;">
                    <div>&copy; <?= date('Y'); ?> <strong>Sistem Data Karyawan</strong>. All rights reserved.</div>
                    <div style="display: flex; gap: 16px;">
                        <span style="font-weight: 500;">Versi 1.0.0</span>
                        <span>&bull;</span>
                        <span>Lisensi Terdaftar</span>
                    </div>
                </div>
            </footer>
        <?php } ?>

    </div>
</div>

</body>
</html>
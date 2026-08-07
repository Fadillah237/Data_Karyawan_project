<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

// ---------- Ambil data karyawan & role akun login dari tabel users ----------
$id = (int) ($_GET['id'] ?? 0);

$stmt = mysqli_prepare($conn, "
    SELECT k.*, u.role AS role_akun 
    FROM karyawan k 
    LEFT JOIN users u ON k.email = u.email 
    WHERE k.id = ? 
    LIMIT 1
");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$k = mysqli_fetch_assoc($result);

if (!$k) {
    // Data tidak ditemukan -> kembali ke daftar
    header("Location: index.php");
    exit;
}

$active = 'karyawan';
$namaUser = $_SESSION['nama'] ?? 'Pengguna';
$inisial = strtoupper(substr($namaUser, 0, 1));

// ---------- Helper format tanggal (versi PHP, pengganti JS formatTanggal) ----------
function formatTanggalID(?string $str): string
{
    if (!$str) {
        return '-';
    }
    $ts = strtotime($str);
    if (!$ts) {
        return $str;
    }
    $bulan = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    return date('j', $ts) . ' ' . $bulan[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

function formatTanggalWaktuID(?string $str): string
{
    if (!$str) {
        return '-';
    }
    $ts = strtotime($str);
    if (!$ts) {
        return $str;
    }
    return formatTanggalID($str) . ', ' . date('H:i', $ts);
}

$fotoAda = !empty($k['foto']) && file_exists(__DIR__ . '/../uploads/karyawan/' . $k['foto']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Detail Karyawan — Sistem Data Karyawan</title>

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

    .back-link {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--slate, #5b6178);
        text-decoration: none;
        margin-bottom: 16px;
    }
    .back-link:hover { color: var(--ink, #14213D); }
    .back-link svg { width: 16px; height: 16px; }

    /* ---------- Detail Karyawan ---------- */
    .detail-head {
        display: flex;
        align-items: center;
        gap: 14px;
        padding: 20px 24px;
        border-bottom: 1px solid var(--border, #eceef4);
    }
    .detail-avatar {
        width: 64px;
        height: 64px;
        border-radius: 14px;
        object-fit: cover;
        flex-shrink: 0;
    }
    .detail-avatar-fallback {
        width: 64px;
        height: 64px;
        border-radius: 14px;
        background: var(--indigo, #4338ca);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-family: 'Space Grotesk', sans-serif;
        font-weight: 700;
        font-size: 22px;
        flex-shrink: 0;
    }
    .detail-head-meta .detail-nama {
        font-size: 17px;
        font-weight: 700;
        color: var(--ink, #14213D);
    }
    .detail-head-meta .detail-nip {
        font-size: 12.5px;
        color: var(--slate, #6b7280);
        margin-top: 2px;
    }
    .detail-head-meta .badge-wrapper {
        margin-top: 6px;
        display: flex;
        gap: 6px;
        align-items: center;
    }
    .badge-role {
        display: inline-block;
        padding: 2px 8px;
        font-size: 11px;
        font-weight: 600;
        border-radius: 6px;
        text-transform: uppercase;
        background: #eef2ff;
        color: #4338ca;
        border: 1px solid #c7d2fe;
    }
    .badge-role.admin {
        background: #fef2f2;
        color: #991b1b;
        border-color: #fecaca;
    }
    .badge-role.none {
        background: #f3f4f6;
        color: #6b7280;
        border-color: #e5e7eb;
    }
    .detail-list {
        margin: 0;
        padding: 20px 24px 24px;
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px 24px;
    }
    .detail-list .full-width { grid-column: 1 / -1; }
    .detail-list dt {
        font-size: 11.5px;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        color: var(--slate, #6b7280);
        font-weight: 600;
        margin-bottom: 3px;
    }
    .detail-list dd {
        margin: 0;
        font-size: 14px;
        color: var(--ink, #14213D);
        word-break: break-word;
    }
</style>
</head>
<body>

<div class="content">

    <nav class="topbar">
        <div>
            <h4>Detail Karyawan</h4>
            <div class="page-sub">Informasi lengkap data pegawai</div>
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
        <a href="../dashboard/index.php" class="<?= $active === 'dashboard' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11l9-7 9 7"/><path d="M5 10v10h14V10"/><path d="M9 20v-6h6v6"/></svg>
            Dashboard
        </a>
        <a href="index.php" class="<?= $active === 'karyawan' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 20v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Karyawan
        </a>
    </nav>

    <div class="page">

        <a href="index.php" class="back-link">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 12H5"/><path d="M12 19l-7-7 7-7"/></svg>
            Kembali ke Data Karyawan
        </a>

        <div class="card">

            <div class="detail-head">
                <?php if ($fotoAda): ?>
                    <img class="detail-avatar" src="../uploads/karyawan/<?= htmlspecialchars($k['foto']); ?>" alt="">
                <?php else: ?>
                    <div class="detail-avatar-fallback"><?= htmlspecialchars(strtoupper(substr($k['nama'], 0, 1))); ?></div>
                <?php endif; ?>
                <div class="detail-head-meta">
                    <div class="detail-nama"><?= htmlspecialchars($k['nama']); ?></div>
                    <div class="detail-nip">NIP <?= htmlspecialchars($k['nip']); ?></div>
                    <div class="badge-wrapper">
                        <span class="badge <?= strtolower($k['status']) === 'aktif' ? 'aktif' : 'nonaktif' ?>"><?= htmlspecialchars($k['status']); ?></span>
                        
                        <!-- Badge Role Akun Login -->
                        <?php if (!empty($k['role_akun'])): ?>
                            <span class="badge-role <?= strtolower($k['role_akun']) === 'admin' ? 'admin' : '' ?>">
                                Role: <?= htmlspecialchars($k['role_akun']); ?>
                            </span>
                        <?php else: ?>
                            <span class="badge-role none">Belum Memiliki Akun</span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <dl class="detail-list">
                <div>
                    <dt>Email</dt>
                    <dd><?= htmlspecialchars($k['email'] ?: '-'); ?></dd>
                </div>
                <div>
                    <dt>Role Akun Login</dt>
                    <dd>
                        <?php if (!empty($k['role_akun'])): ?>
                            <strong style="text-transform: capitalize;"><?= htmlspecialchars($k['role_akun']); ?></strong>
                        <?php else: ?>
                            <span style="color: var(--slate, #6b7280);">Tidak Ada Akun</span>
                        <?php endif; ?>
                    </dd>
                </div>
                <div>
                    <dt>No. HP</dt>
                    <dd><?= htmlspecialchars($k['no_hp'] ?: '-'); ?></dd>
                </div>
                <div>
                    <dt>Jabatan</dt>
                    <dd><?= htmlspecialchars($k['jabatan'] ?: '-'); ?></dd>
                </div>
                <div>
                    <dt>Departemen</dt>
                    <dd><?= htmlspecialchars($k['departemen'] ?: '-'); ?></dd>
                </div>
                <div>
                    <dt>Tanggal Masuk</dt>
                    <dd><?= formatTanggalID($k['tanggal_masuk']); ?></dd>
                </div>
                <div>
                    <dt>Terdaftar Sejak</dt>
                    <dd><?= formatTanggalWaktuID($k['created_at']); ?></dd>
                </div>
                <div class="full-width">
                    <dt>Alamat</dt>
                    <dd><?= nl2br(htmlspecialchars($k['alamat'] ?: '-')); ?></dd>
                </div>
            </dl>

        </div>

    </div>
</div>

</body>
</html>
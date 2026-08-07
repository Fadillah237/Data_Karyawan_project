<?php
if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

$namaUser = $_SESSION['nama'] ?? 'Pengguna';
$inisial = strtoupper(substr($namaUser, 0, 1));
$roleUser = $_SESSION['role'] ?? 'karyawan';
$active = $activePage ?? 'dashboard';

// Pilihan Ikon Header Sesuai Halaman
$headerIcon = match($active) {
    'tugas' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>',
    'profile' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>',
    default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>'
};

// Sub-deskripsi Otomatis
$headerSub = match($active) {
    'tugas' => 'Daftar penugasan dan status pengerjaan Anda',
    'profile' => 'Kelola informasi data diri dan akun Anda',
    default => 'Ringkasan aktivitas dan informasi kepegawaian Anda'
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle ?? 'Portal Karyawan'); ?> — Sistem Data Karyawan</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="../../assets/css/app.css" rel="stylesheet">
<style>
    body { display: block !important; }
    .content { margin-left: 0 !important; width: 100%; max-width: 100%; }
    
    /* Topbar Custom Branding */
    .topbar-brand {
        display: flex;
        align-items: center;
        gap: 14px;
    }
    
    .topbar-brand .brand-icon {
        width: 44px;
        height: 44px;
        border-radius: 12px;
        background: linear-gradient(135deg, var(--indigo) 0%, #312e81 100%);
        color: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 8px 18px -4px rgba(67, 56, 202, 0.45);
        flex-shrink: 0;
    }
    .topbar-brand .brand-icon svg { width: 22px; height: 22px; }

    /* Judul Header Diperbesar & Efek Gradient Text */
    .topbar h4 {
        font-size: 24px !important;
        font-weight: 700;
        letter-spacing: -0.02em;
        background: linear-gradient(135deg, var(--ink) 0%, var(--indigo) 100%);
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        line-height: 1.2;
    }
    .topbar .page-sub {
        font-size: 13.5px;
        color: var(--slate);
        margin-top: 2px;
    }

    .logout-link {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        width: 38px;
        height: 38px;
        border-radius: 10px;
        border: 1px solid var(--line, #e6e8f0);
        color: var(--slate, #6b7280);
        text-decoration: none;
        transition: background .15s ease, color .15s ease;
    }
    .logout-link:hover {
        background: #3A1F24;
        color: #F3B4B4;
        border-color: #3A1F24;
    }
    .logout-link svg { width: 18px; height: 18px; }

    /* Component Styling */
    .profile-card { display: flex; gap: 20px; align-items: center; padding: 20px; }
    .profile-avatar-lg {
        width: 72px; height: 72px; border-radius: 16px; object-fit: cover;
        background: var(--indigo, #4338ca); color: #fff; display: flex;
        align-items: center; justify-content: center; font-size: 28px; font-weight: 700;
        flex-shrink: 0;
    }
    .task-status { font-weight: 600; padding: 4px 10px; border-radius: 6px; font-size: 12px; display: inline-block; }
    .status-pending { background: #fef3c7; color: #92400e; }
    .status-proses { background: #e0f2fe; color: #075985; }
    .status-selesai { background: #dcfce7; color: #166534; }
</style>
</head>
<body>

<div class="content">

    <nav class="topbar">
        <div class="topbar-brand">
            <div class="brand-icon">
                <?= $headerIcon; ?>
            </div>
            <div>
                <h4><?= htmlspecialchars($pageTitle ?? 'Portal Karyawan'); ?></h4>
                <div class="page-sub"><?= htmlspecialchars($pageSub ?? $headerSub); ?></div>
            </div>
        </div>
        <div class="topbar-user">
            <div class="who">
                <div class="name"><?= htmlspecialchars($namaUser); ?></div>
                <div class="role"><?= htmlspecialchars($roleUser); ?></div>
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
        <a href="../tugas/index.php" class="<?= $active === 'tugas' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            Detail Tugas Saya
        </a>
        <a href="../profile/index.php" class="<?= $active === 'profile' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
            Profil
        </a>
    </nav>

    <div class="page">
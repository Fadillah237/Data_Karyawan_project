<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: /../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$cari           = trim($_GET['cari'] ?? '');
$filterStatus   = trim($_GET['status'] ?? '');
$filterKaryawan = (int) ($_GET['karyawan_id'] ?? 0);

$statusValid = ['Belum Dikerjakan', 'Proses', 'Selesai', 'Revisi'];

$where  = [];
$params = [];
$types  = "";

if ($cari !== "") {
    $where[] = "(t.judul LIKE ? OR k.nama LIKE ? OR k.nip LIKE ?)";
    $like    = "%{$cari}%";
    $params  = array_merge($params, [$like, $like, $like]);
    $types  .= "sss";
}

if ($filterStatus !== "" && in_array($filterStatus, $statusValid, true)) {
    $where[]  = "t.status = ?";
    $params[] = $filterStatus;
    $types   .= "s";
}

if ($filterKaryawan > 0) {
    $where[]  = "t.karyawan_id = ?";
    $params[] = $filterKaryawan;
    $types   .= "i";
}

$whereClause = $where ? "WHERE " . implode(" AND ", $where) : "";

$perPage = 8;
$page    = max(1, (int) ($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$countSql  = "SELECT COUNT(*) AS total FROM tugas t LEFT JOIN karyawan k ON k.id = t.karyawan_id $whereClause";
$countStmt = mysqli_prepare($conn, $countSql);
if ($types) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$totalRows  = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'] ?? 0;
$totalPages = max(1, ceil($totalRows / $perPage));

$dataSql = "SELECT t.*, k.nama AS nama_karyawan, k.nip AS nip_karyawan
            FROM tugas t
            LEFT JOIN karyawan k ON k.id = t.karyawan_id
            $whereClause
            ORDER BY t.created_at DESC
            LIMIT ? OFFSET ?";
$dataStmt       = mysqli_prepare($conn, $dataSql);
$paramsWithPage   = $params;
$paramsWithPage[] = $perPage;
$paramsWithPage[] = $offset;
$typesWithPage    = $types . "ii";
mysqli_stmt_bind_param($dataStmt, $typesWithPage, ...$paramsWithPage);
mysqli_stmt_execute($dataStmt);
$tugasList = mysqli_stmt_get_result($dataStmt);

$statResult = mysqli_query($conn, "SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Belum Dikerjakan' THEN 1 ELSE 0 END) AS belum,
        SUM(CASE WHEN status = 'Proses' THEN 1 ELSE 0 END) AS proses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
        SUM(CASE WHEN status = 'Revisi' THEN 1 ELSE 0 END) AS revisi
    FROM tugas");
$stat = mysqli_fetch_assoc($statResult) ?: ['total' => 0, 'belum' => 0, 'proses' => 0, 'selesai' => 0, 'revisi' => 0];

$karyawanOptions = mysqli_query($conn, "SELECT id, nama, nip FROM karyawan ORDER BY nama ASC");

$active   = 'tugas';
$namaUser = $_SESSION['nama'] ?? 'Pengguna';
$inisial  = strtoupper(substr($namaUser, 0, 1));

$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

function statusClass(string $status): string
{
    return match ($status) {
        'Proses'  => 'status-proses',
        'Selesai' => 'status-selesai',
        'Revisi'  => 'status-revisi',
        default   => 'status-belum',
    };
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Tugas Karyawan — Sistem Data Karyawan</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
<link href="../../assets/css/app.css" rel="stylesheet">
<style>
    body { display: block !important; }
    .content { margin-left: 0 !important; width: 100%; max-width: 100%; }
    .logout-link {
        display: inline-flex; align-items: center; justify-content: center;
        width: 38px; height: 38px; border-radius: 10px;
        border: 1px solid var(--border, #e2e5ee); color: var(--slate, #5b6178);
        text-decoration: none; transition: background .15s ease, color .15s ease;
    }
    .logout-link:hover { background: #3A1F24; color: #F3B4B4; border-color: #3A1F24; }
    .logout-link svg { width: 18px; height: 18px; }

    .filter-bar { display: flex; flex-wrap: wrap; gap: 10px; margin-bottom: 14px; }
    .filter-bar select.input { max-width: 220px; }

    .badge-status {
        display: inline-flex; align-items: center; gap: 6px;
        padding: 4px 10px; border-radius: 999px; font-size: 12px; font-weight: 600;
    }
    .badge-status.status-belum   { background: #F1F2F6; color: #5b6178; }
    .badge-status.status-proses  { background: #FFF3DC; color: #92660B; }
    .badge-status.status-selesai { background: #E4F7EC; color: #14804A; }
    .badge-status.status-revisi  { background: #FEF2F2; color: #B42318; }

    .status-dot { width: 7px; height: 7px; border-radius: 50%; background: currentColor; }

    .task-title { font-weight: 700; color: var(--ink, #14213D); }
    .task-desc {
        font-size: 12.5px; color: var(--slate, #6b7280); margin-top: 2px;
        max-width: 260px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;
    }
    .deadline-tag { font-size: 12.5px; color: var(--slate, #6b7280); }

    .btn-link-file {
        display: inline-flex; align-items: center; gap: 4px;
        color: var(--indigo, #4338ca); font-weight: 600; text-decoration: none; font-size: 12px;
    }
    .btn-link-file:hover { text-decoration: underline; }
</style>
</head>
<body>

<div class="content">

    <nav class="topbar">
        <div>
            <h4>Tugas Karyawan</h4>
            <div class="page-sub">Kelola penugasan — tambah, ubah status, dan berikan revisi</div>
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
        <a href="../karyawan/index.php" class="<?= $active === 'karyawan' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 20v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
            Karyawan
        </a>
        <a href="index.php" class="<?= $active === 'tugas' ? 'active' : ''; ?>">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
            Tugas
        </a>
    </nav>

    <div class="page">

        <div class="stat-grid">
            <div class="card stat-card">
                <div class="stat-icon tint-indigo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                </div>
                <div>
                    <div class="stat-label">Total Tugas</div>
                    <div class="stat-value"><?= (int) $stat['total']; ?></div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
                </div>
                <div>
                    <div class="stat-label">Belum Dikerjakan</div>
                    <div class="stat-value"><?= (int) $stat['belum']; ?></div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-indigo">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 12l4-4 4 4 6-6 4 4"/></svg>
                </div>
                <div>
                    <div class="stat-label">Proses</div>
                    <div class="stat-value"><?= (int) $stat['proses']; ?></div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon" style="background:#fef2f2; color:#b42318;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                </div>
                <div>
                    <div class="stat-label">Revisi</div>
                    <div class="stat-value" style="color:#b42318;"><?= (int) $stat['revisi']; ?></div>
                </div>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="alert <?= $flash['type']; ?>">
            <span><?= htmlspecialchars($flash['msg']); ?></span>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">

                <div class="toolbar">
                    <form method="GET" class="search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                        <input type="text" name="cari" class="input" placeholder="Cari judul tugas, nama, NIP..." value="<?= htmlspecialchars($cari); ?>">
                    </form>

                    <button class="btn btn-primary" onclick="bukaModalTambah()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Tugas
                    </button>
                </div>

                <form method="GET" class="filter-bar">
                    <?php if ($cari !== ''): ?><input type="hidden" name="cari" value="<?= htmlspecialchars($cari); ?>"><?php endif; ?>

                    <select name="status" class="input" onchange="this.form.submit()">
                        <option value="">Semua Status</option>
                        <?php foreach ($statusValid as $sv): ?>
                            <option value="<?= htmlspecialchars($sv); ?>" <?= $filterStatus === $sv ? 'selected' : ''; ?>><?= htmlspecialchars($sv); ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="karyawan_id" class="input" onchange="this.form.submit()">
                        <option value="0">Semua Karyawan</option>
                        <?php
                        mysqli_data_seek($karyawanOptions, 0);
                        while ($opt = mysqli_fetch_assoc($karyawanOptions)):
                        ?>
                            <option value="<?= (int) $opt['id']; ?>" <?= $filterKaryawan === (int) $opt['id'] ? 'selected' : ''; ?>>
                                <?= htmlspecialchars($opt['nama']); ?> — <?= htmlspecialchars($opt['nip']); ?>
                            </option>
                        <?php endwhile; ?>
                    </select>

                    <?php if ($filterStatus !== '' || $filterKaryawan > 0 || $cari !== ''): ?>
                        <a href="index.php" class="btn btn-outline btn-sm">Reset Filter</a>
                    <?php endif; ?>
                </form>

                <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Tugas & Catatan Revisi Admin</th>
                            <th>Karyawan</th>
                            <th>Deadline</th>
                            <th>Detail Lampiran Berkas</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($tugasList) > 0): ?>
                        <?php while ($t = mysqli_fetch_assoc($tugasList)):
                            $dataJson = json_encode([
                                "id"            => $t['id'],
                                "karyawan_id"   => $t['karyawan_id'],
                                "nama_karyawan" => $t['nama_karyawan'] ?? '-',
                                "judul"         => $t['judul'],
                                "deskripsi"     => $t['deskripsi'],
                                "status"        => $t['status'],
                                "deadline"      => $t['deadline'],
                                "berkas_tugas"  => $t['berkas_tugas'] ?? '',
                                "berkas_revisi" => $t['berkas_revisi'] ?? '',
                                "catatan_admin" => $t['catatan_admin'] ?? '',
                            ], JSON_HEX_APOS | JSON_HEX_QUOT);

                            $hasCatatan = !empty(trim($t['catatan_admin'] ?? ''));
                        ?>
                        <tr>
                            <td>
                                <div class="task-title"><?= htmlspecialchars($t['judul']); ?></div>
                                <?php if (!empty($t['deskripsi'])): ?>
                                    <div class="task-desc"><?= htmlspecialchars($t['deskripsi']); ?></div>
                                <?php endif; ?>

                                <!-- TAMPILKAN CATATAN REVISI DI TABEL UTAMA -->
                                <?php if ($hasCatatan): ?>
                                    <div style="margin-top: 6px; padding: 6px 10px; background: #fef2f2; border-left: 3px solid #b42318; border-radius: 4px; font-size: 11.5px; color: #991b1b; max-width: 280px;">
                                        <strong>Catatan Revisi Admin:</strong><br>
                                        <?= nl2br(htmlspecialchars($t['catatan_admin'])); ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($t['nama_karyawan']): ?>
                                    <div class="nama"><?= htmlspecialchars($t['nama_karyawan']); ?></div>
                                    <div class="nip">NIP <?= htmlspecialchars($t['nip_karyawan']); ?></div>
                                <?php else: ?>
                                    <span class="task-desc">Karyawan tidak ditemukan</span>
                                <?php endif; ?>
                            </td>
                            <td class="deadline-tag"><?= $t['deadline'] ? date('d M Y', strtotime($t['deadline'])) : '-'; ?></td>
                            
                            <td>
                                <?php if (!empty($t['berkas_tugas']) || !empty($t['berkas_revisi'])): ?>
                                    <button type="button" class="btn btn-outline btn-sm" onclick='bukaModalDetailHasil(<?= $dataJson; ?>)'>
                                        🔍 Lihat Detail Berkas
                                    </button>
                                <?php else: ?>
                                    <span style="color:var(--slate,#6b7280); font-style:italic; font-size:12px;">Belum ada berkas</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <span class="badge-status <?= statusClass($t['status']); ?>">
                                    <span class="status-dot"></span><?= htmlspecialchars($t['status']); ?>
                                </span>
                            </td>
                            <td>
                                <div class="row-actions">
                                    <button class="btn btn-outline btn-sm btn-icon" title="Edit / Minta Revisi" onclick='bukaModalEdit(<?= $dataJson; ?>)'>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>

                                    <form method="POST" action="proses.php" onsubmit="return confirm('Hapus tugas ini?');">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int) $t['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm btn-icon" title="Hapus">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6h18"/><path d="M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6">
                            <div class="empty-state">
                                <p>Belum ada tugas yang ditemukan.</p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php
                    $qs = [];
                    if ($cari !== '') $qs['cari'] = $cari;
                    if ($filterStatus !== '') $qs['status'] = $filterStatus;
                    if ($filterKaryawan > 0) $qs['karyawan_id'] = $filterKaryawan;
                    for ($i = 1; $i <= $totalPages; $i++):
                        $qs['page'] = $i;
                    ?>
                        <a href="?<?= http_build_query($qs); ?>" class="<?= $i === $page ? 'active' : ''; ?>"><?= $i; ?></a>
                    <?php endfor; ?>
                </div>
                <?php endif; ?>

            </div>
        </div>

        <!-- FOOTER LISENSI POSISI TENGAH -->
        <?php 
        $pathFooter = __DIR__ . "/../layout/footer.php";
        if (file_exists($pathFooter)) {
            require_once $pathFooter;
        } else {
        ?>
            <footer class="app-footer" style="margin-top: 40px; padding: 24px 0; border-top: 1px solid var(--border, #e2e5ee); color: var(--slate, #6b7280); font-size: 13px; text-align: center;">
                <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 8px;">
                    <div>
                        &copy; 2026 <strong>Sistem Data Karyawan</strong> &bull; License by <strong>Fadillah</strong>. All rights reserved.
                    </div>
                    <div style="display: flex; gap: 12px; align-items: center; font-size: 12px;">
                        <span style="font-weight: 500;">Versi 1.0.0</span>
                        <span>&bull;</span>
                        <span style="background: #e0e7ff; color: #4338ca; padding: 2px 10px; border-radius: 999px; font-weight: 600; font-size: 11px;">Registered License</span>
                    </div>
                </div>
            </footer>
        <?php } ?>

    </div>
</div>

<!-- MODAL TAMBAH / EDIT TUGAS DENGAN FORM CATATAN ADMIN -->
<div class="modal-overlay" id="modalForm">
    <div class="modal-box">
        <form method="POST" action="proses.php" id="formTugas">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Tugas</h3>
                <button type="button" class="modal-close" onclick="tutupModal()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="aksi" id="aksi" value="tambah">
                <input type="hidden" name="id" id="fId">

                <div class="field">
                    <label>Karyawan <span class="req">*</span></label>
                    <select name="karyawan_id" id="fKaryawanId" class="input" required>
                        <option value="">-- Pilih Karyawan --</option>
                        <?php
                        mysqli_data_seek($karyawanOptions, 0);
                        while ($opt = mysqli_fetch_assoc($karyawanOptions)):
                        ?>
                            <option value="<?= (int) $opt['id']; ?>"><?= htmlspecialchars($opt['nama']); ?> — <?= htmlspecialchars($opt['nip']); ?></option>
                        <?php endwhile; ?>
                    </select>
                </div>

                <div class="field">
                    <label>Judul Tugas <span class="req">*</span></label>
                    <input type="text" name="judul" id="fJudul" class="input" required>
                </div>

                <div class="field">
                    <label>Deskripsi Tugas <span style="font-weight:400;color:var(--slate);">(opsional)</span></label>
                    <textarea name="deskripsi" id="fDeskripsi" class="input" rows="3"></textarea>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Status <span class="req">*</span></label>
                        <select name="status" id="fStatus" class="input" required>
                            <option value="Belum Dikerjakan">Belum Dikerjakan</option>
                            <option value="Proses">Proses</option>
                            <option value="Revisi">Revisi (Minta Perbaikan)</option>
                            <option value="Selesai">Selesai (Disetujui)</option>
                        </select>
                    </div>
                    <div class="field">
                        <label>Deadline <span style="font-weight:400;color:var(--slate);">(opsional)</span></label>
                        <input type="date" name="deadline" id="fDeadline" class="input">
                    </div>
                </div>

                <div class="field">
                    <label>Pesan / Catatan Revisi Admin <span style="font-weight:400;color:var(--slate);">(Tampil di Karyawan jika status Revisi)</span></label>
                    <textarea name="catatan_admin" id="fCatatanAdmin" class="input" rows="3" placeholder="Tuliskan petunjuk perbaikan revisi disini..."></textarea>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-outline" onclick="tutupModal()">Batal</button>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL DETAIL LAPORAN HISTORI BERKAS -->
<div class="modal-overlay" id="modalDetailHasil">
    <div class="modal-box">
        <div class="modal-head">
            <h3>Detail Lampiran & Histori Berkas</h3>
            <button type="button" class="modal-close" onclick="tutupModalDetailHasil()">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
            </button>
        </div>
        <div class="modal-body">
            <div class="field">
                <label>Judul Tugas</label>
                <input type="text" id="vJudul" class="input" readonly style="background:#f8f9fd;">
            </div>
            <div class="field">
                <label>Nama Karyawan</label>
                <input type="text" id="vKaryawan" class="input" readonly style="background:#f8f9fd;">
            </div>
            <div class="field">
                <label>Catatan / Pesan Revisi Admin</label>
                <textarea id="vCatatanAdmin" class="input" rows="3" readonly style="background:#f8f9fd;"></textarea>
            </div>
            <div class="field">
                <label>Berkas Pertama (Sebelum Revisi)</label>
                <div id="vBerkasAwalBox" style="padding:10px; background:#f8f9fd; border-radius:8px; font-size:13px;"></div>
            </div>
            <div class="field">
                <label>Berkas Perbaikan (Sesudah Revisi)</label>
                <div id="vBerkasRevisiBox" style="padding:10px; background:#f8f9fd; border-radius:8px; font-size:13px;"></div>
            </div>
        </div>
        <div class="modal-foot">
            <button type="button" class="btn btn-outline" onclick="tutupModalDetailHasil()">Tutup</button>
        </div>
    </div>
</div>

<script>
const modal = document.getElementById('modalForm');
const modalHasil = document.getElementById('modalDetailHasil');

function bukaModalTambah(){
    document.getElementById('formTugas').reset();
    document.getElementById('modalTitle').textContent = 'Tambah Tugas';
    document.getElementById('aksi').value = 'tambah';
    document.getElementById('fId').value = '';
    document.getElementById('fCatatanAdmin').value = '';
    modal.classList.add('show');
}

function bukaModalEdit(data){
    document.getElementById('formTugas').reset();
    document.getElementById('modalTitle').textContent = 'Edit / Minta Revisi Tugas';
    document.getElementById('aksi').value = 'edit';
    document.getElementById('fId').value = data.id;
    document.getElementById('fKaryawanId').value = data.karyawan_id;
    document.getElementById('fJudul').value = data.judul;
    document.getElementById('fDeskripsi').value = data.deskripsi || '';
    document.getElementById('fStatus').value = data.status;
    document.getElementById('fDeadline').value = data.deadline || '';
    document.getElementById('fCatatanAdmin').value = data.catatan_admin || '';
    modal.classList.add('show');
}

function bukaModalDetailHasil(data){
    document.getElementById('vJudul').value = data.judul;
    document.getElementById('vKaryawan').value = data.nama_karyawan;
    
    // MENAMPILKAN PESAN ADMIN KE INPUT POPUP DETAIL
    const catatan = data.catatan_admin && data.catatan_admin.trim() !== '' ? data.catatan_admin : 'Tidak ada catatan revisi.';
    document.getElementById('vCatatanAdmin').value = catatan;

    const boxAwal = document.getElementById('vBerkasAwalBox');
    if (data.berkas_tugas) {
        boxAwal.innerHTML = '<a href="../../uploads/tugas/' + data.berkas_tugas + '" target="_blank" class="btn-link-file">📂 Buka Berkas Awal: ' + data.berkas_tugas + '</a>';
    } else {
        boxAwal.innerHTML = '<span style="color:var(--slate,#6b7280);">Belum ada berkas awal dikirim.</span>';
    }

    const boxRevisi = document.getElementById('vBerkasRevisiBox');
    if (data.berkas_revisi) {
        boxRevisi.innerHTML = '<a href="../../uploads/tugas/' + data.berkas_revisi + '" target="_blank" class="btn-link-file" style="color:var(--green,#059669);">📂 Buka Berkas Perbaikan: ' + data.berkas_revisi + '</a>';
    } else {
        boxRevisi.innerHTML = '<span style="color:var(--slate,#6b7280);">Belum ada berkas perbaikan revisi.</span>';
    }

    modalHasil.classList.add('show');
}

function tutupModalDetailHasil(){
    modalHasil.classList.remove('show');
}

function tutupModal(){
    modal.classList.remove('show');
}

modal.addEventListener('click', function(e){
    if (e.target === modal) tutupModal();
});
modalHasil.addEventListener('click', function(e){
    if (e.target === modalHasil) tutupModalDetailHasil();
});
</script>

</body>
</html>
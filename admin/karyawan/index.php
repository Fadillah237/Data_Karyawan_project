<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: /../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

// ---------- Pencarian ----------
$cari = trim($_GET['cari'] ?? '');
$whereClause = "";
$params = [];
$types = "";

if ($cari !== "") {
    $whereClause = "WHERE nama LIKE ? OR nip LIKE ? OR jabatan LIKE ? OR departemen LIKE ?";
    $like = "%{$cari}%";
    $params = [$like, $like, $like, $like];
    $types = "ssss";
}

// ---------- Pagination ----------
$perPage = 8;
$page = max(1, (int) ($_GET['page'] ?? 1));
$offset = ($page - 1) * $perPage;

$countSql = "SELECT COUNT(*) AS total FROM karyawan $whereClause";
$countStmt = mysqli_prepare($conn, $countSql);
if ($types) {
    mysqli_stmt_bind_param($countStmt, $types, ...$params);
}
mysqli_stmt_execute($countStmt);
$totalRows = mysqli_fetch_assoc(mysqli_stmt_get_result($countStmt))['total'] ?? 0;
$totalPages = max(1, ceil($totalRows / $perPage));

$dataSql = "SELECT * FROM karyawan $whereClause ORDER BY created_at DESC LIMIT ? OFFSET ?";
$dataStmt = mysqli_prepare($conn, $dataSql);
$paramsWithPage = $params;
$paramsWithPage[] = $perPage;
$paramsWithPage[] = $offset;
$typesWithPage = $types . "ii";
mysqli_stmt_bind_param($dataStmt, $typesWithPage, ...$paramsWithPage);
mysqli_stmt_execute($dataStmt);
$karyawanList = mysqli_stmt_get_result($dataStmt);

// ---------- Ringkasan singkat (strip statistik) ----------
$statResult = mysqli_query($conn, "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN status = 'Aktif' THEN 1 ELSE 0 END) AS aktif,
                    SUM(CASE WHEN status <> 'Aktif' THEN 1 ELSE 0 END) AS nonaktif
                FROM karyawan");
$stat = mysqli_fetch_assoc($statResult) ?: ['total' => 0, 'aktif' => 0, 'nonaktif' => 0];

$active = 'karyawan';
$namaUser = $_SESSION['nama'] ?? 'Pengguna';
$inisial = strtoupper(substr($namaUser, 0, 1));

// ---------- Flash message dari proses.php ----------
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Data Karyawan — Sistem Data Karyawan</title>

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

    .field-checkbox {
        display: flex;
        align-items: center;
        gap: 8px;
        padding: 10px 12px;
        border: 1px dashed var(--border, #d8dce8);
        border-radius: 10px;
        background: #f8f9fd;
    }
    .field-checkbox input[type="checkbox"] {
        width: 16px;
        height: 16px;
        flex-shrink: 0;
    }
    .field-checkbox label {
        margin: 0;
        font-size: 13.5px;
        font-weight: 600;
        color: var(--ink, #14213D);
        cursor: pointer;
    }
    .field-help {
        margin-top: 4px;
        font-size: 12px;
        color: var(--slate, #6b7280);
    }

    /* Validasi password realtime */
    .input.is-invalid {
        border-color: #dc2626 !important;
        background: #fef2f2;
    }
    .field-error {
        margin-top: 4px;
        font-size: 12px;
        color: #dc2626;
        font-weight: 600;
        display: none;
    }
    .field-error.show {
        display: block;
    }
    .btn:disabled {
        opacity: 0.55;
        cursor: not-allowed;
    }
</style>
</head>
<body>

<div class="content">

    <nav class="topbar">
        <div>
            <h4>Data Karyawan</h4>
            <div class="page-sub">Kelola data pegawai — tambah, ubah, dan hapus</div>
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
        <a href="../task/index.php" class="<?= $active === 'task' ? 'active' : ''; ?>">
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
                    <div class="stat-value"><?= (int) $stat['total']; ?></div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-green">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2L4 5.5V11c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V5.5L12 2Z"/><path d="M9 12l2 2 4-4"/></svg>
                </div>
                <div>
                    <div class="stat-label">Aktif</div>
                    <div class="stat-value"><?= (int) $stat['aktif']; ?></div>
                </div>
            </div>
            <div class="card stat-card">
                <div class="stat-icon tint-amber">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v4l2.5 2.5"/></svg>
                </div>
                <div>
                    <div class="stat-label">Nonaktif</div>
                    <div class="stat-value"><?= (int) $stat['nonaktif']; ?></div>
                </div>
            </div>
        </div>

        <?php if ($flash): ?>
        <div class="alert <?= $flash['type']; ?>">
            <?php if ($flash['type'] === 'success'): ?>
                <svg viewBox="0 0 24 24" fill="none"><path d="M12 2L4 5.5V11c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V5.5L12 2Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 12l2 2 4-4" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
            <?php else: ?>
                <svg viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.6"/><path d="M12 8v5" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><circle cx="12" cy="16" r="1" fill="currentColor"/></svg>
            <?php endif; ?>
            <span><?= htmlspecialchars($flash['msg']); ?></span>
        </div>
        <?php endif; ?>

        <div class="card">
            <div class="card-body">

                <div class="toolbar">
                    <form method="GET" class="search-box">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
                        <input type="text" name="cari" class="input" placeholder="Cari nama, NIP, jabatan..." value="<?= htmlspecialchars($cari); ?>">
                    </form>

                    <button class="btn btn-primary" onclick="bukaModalTambah()">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M12 5v14M5 12h14"/></svg>
                        Tambah Karyawan
                    </button>
                </div>

                <div class="table-wrap">
                <table class="tbl">
                    <thead>
                        <tr>
                            <th>Karyawan</th>
                            <th>Email</th>
                            <th>Jabatan</th>
                            <th>Departemen</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if (mysqli_num_rows($karyawanList) > 0): ?>
                        <?php while ($k = mysqli_fetch_assoc($karyawanList)):
                            $dataJson = json_encode([
                                "id" => $k['id'],
                                "nip" => $k['nip'],
                                "nama" => $k['nama'],
                                "email" => $k['email'],
                                "no_hp" => $k['no_hp'],
                                "jabatan" => $k['jabatan'],
                                "departemen" => $k['departemen'],
                                "tanggal_masuk" => $k['tanggal_masuk'],
                                "alamat" => $k['alamat'],
                                "status" => $k['status'],
                                "foto" => $k['foto'],
                                "created_at" => $k['created_at'],
                            ], JSON_HEX_APOS | JSON_HEX_QUOT);
                        ?>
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
                            <td><?= htmlspecialchars($k['email']); ?></td>
                            <td><?= htmlspecialchars($k['jabatan']); ?></td>
                            <td><?= htmlspecialchars($k['departemen']); ?></td>
                            <td><span class="badge <?= strtolower($k['status']) === 'aktif' ? 'aktif' : 'nonaktif' ?>"><?= htmlspecialchars($k['status']); ?></span></td>
                            <td>
                                <div class="row-actions">
                                    <a
                                        href="view.php?id=<?= (int) $k['id']; ?>"
                                        class="btn btn-outline btn-sm btn-icon"
                                        title="Detail">
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>

                                    <button
                                        class="btn btn-outline btn-sm btn-icon"
                                        title="Edit"
                                        onclick='bukaModalEdit(<?= $dataJson; ?>)'>
                                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/></svg>
                                    </button>

                                    <form method="POST" action="proses.php" onsubmit="return confirm('Hapus data karyawan ini?');">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int) $k['id']; ?>">
                                        <input type="hidden" name="foto" value="<?= htmlspecialchars($k['foto']); ?>">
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
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M16 20v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                <p><?= $cari !== '' ? 'Tidak ada karyawan yang cocok dengan pencarian.' : 'Belum ada data karyawan. Klik "Tambah Karyawan" untuk mulai.'; ?></p>
                            </div>
                        </td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
                </div>

                <?php if ($totalPages > 1): ?>
                <div class="pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="?page=<?= $i; ?><?= $cari !== '' ? '&cari=' . urlencode($cari) : ''; ?>" class="<?= $i === $page ? 'active' : ''; ?>"><?= $i; ?></a>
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

<!-- ================= MODAL TAMBAH / EDIT ================= -->
<div class="modal-overlay" id="modalForm">
    <div class="modal-box">
        <form method="POST" action="proses.php" enctype="multipart/form-data" id="formKaryawan">
            <div class="modal-head">
                <h3 id="modalTitle">Tambah Karyawan</h3>
                <button type="button" class="modal-close" onclick="tutupModal()">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M18 6 6 18M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="modal-body">
                <input type="hidden" name="aksi" id="aksi" value="tambah">
                <input type="hidden" name="id" id="fId">
                <input type="hidden" name="foto_lama" id="fFotoLama">

                <div class="field-row">
                    <div class="field">
                        <label>NIP <span class="req">*</span></label>
                        <input type="text" name="nip" id="fNip" class="input" required>
                    </div>
                    <div class="field">
                        <label>Status <span class="req">*</span></label>
                        <select name="status" id="fStatus" class="input" required>
                            <option value="Aktif">Aktif</option>
                            <option value="Nonaktif">Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="field">
                    <label>Nama Lengkap <span class="req">*</span></label>
                    <input type="text" name="nama" id="fNama" class="input" required>
                </div>

                <div class="field">
                    <label>Email <span class="req">*</span></label>
                    <input type="email" name="email" id="fEmail" class="input" required>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>No. HP <span style="font-weight:400;color:var(--slate);">(opsional)</span></label>
                        <input type="text" name="no_hp" id="fNoHp" class="input">
                    </div>
                    <div class="field">
                        <label>Tanggal Masuk <span style="font-weight:400;color:var(--slate);">(opsional)</span></label>
                        <input type="date" name="tanggal_masuk" id="fTanggalMasuk" class="input">
                    </div>
                </div>

                <div class="field-row">
                    <div class="field">
                        <label>Jabatan <span class="req">*</span></label>
                        <input type="text" name="jabatan" id="fJabatan" class="input" required>
                    </div>
                    <div class="field">
                        <label>Departemen <span class="req">*</span></label>
                        <input type="text" name="departemen" id="fDepartemen" class="input" required>
                    </div>
                </div>

                <div class="field">
                    <label>Alamat <span style="font-weight:400;color:var(--slate);">(opsional)</span></label>
                    <textarea name="alamat" id="fAlamat" class="input" rows="2"></textarea>
                </div>

                <div class="field" id="wrapFotoLama" style="display:none;">
                    <div class="current-photo" id="fotoLamaPreview"></div>
                </div>

                <div class="field">
                    <label>Foto <span id="fotoOptionalLabel" style="font-weight:400;color:var(--slate);">(opsional, JPG/PNG)</span></label>
                    <input type="file" name="foto" class="input" accept="image/png, image/jpeg">
                </div>

                <div class="field">
                    <div class="field-checkbox">
                        <input type="checkbox" name="buat_akun" id="fBuatAkun" value="1" onchange="toggleAkunFields()">
                        <label for="fBuatAkun">Buat akun login untuk karyawan ini</label>
                    </div>
                    <div class="field-help" id="akunHelpText">Akun dibuat pakai email di atas. Kalau email ini sudah punya akun, akun baru tidak akan dibuat.</div>
                </div>

                <!-- Role Akun Login (Ditampilkan saat fBuatAkun dicentang) -->
                <div class="field" id="wrapRoleAkun" style="display:none;">
                    <label>Role Akun Login <span class="req">*</span></label>
                    <select name="role_akun" id="fRoleAkun" class="input">
                        <option value="karyawan">Karyawan</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>

                <!-- Password Akun Login (Ditampilkan saat fBuatAkun dicentang) -->
                <div class="field" id="wrapPasswordAkun" style="display:none;">
                    <label>Password Akun <span style="font-weight:400;color:var(--slate);">(opsional, kosongkan untuk password otomatis)</span></label>
                    <input type="password" name="password_akun" id="fPasswordAkun" class="input" autocomplete="new-password" minlength="8" oninput="validasiPasswordAkun()">
                    <div class="field-error" id="fPasswordAkunError">Kata sandi tidak boleh kurang dari 8 karakter.</div>
                </div>
            </div>

            <div class="modal-foot">
                <button type="button" class="btn btn-outline" onclick="tutupModal()">Batal</button>
                <button type="submit" class="btn btn-primary" id="btnSimpan">Simpan</button>
            </div>
        </form>
    </div>
</div>

<script>
const modal = document.getElementById('modalForm');
const PASSWORD_MIN_LENGTH = 8;

function bukaModalTambah(){
    document.getElementById('formKaryawan').reset();
    document.getElementById('modalTitle').textContent = 'Tambah Karyawan';
    document.getElementById('aksi').value = 'tambah';
    document.getElementById('fId').value = '';
    document.getElementById('fFotoLama').value = '';
    document.getElementById('wrapFotoLama').style.display = 'none';
    document.getElementById('fBuatAkun').checked = false;
    document.getElementById('fRoleAkun').value = 'karyawan';
    toggleAkunFields();
    validasiPasswordAkun();
    modal.classList.add('show');
}

function bukaModalEdit(data){
    document.getElementById('formKaryawan').reset();
    document.getElementById('modalTitle').textContent = 'Edit Karyawan';
    document.getElementById('aksi').value = 'edit';
    document.getElementById('fId').value = data.id;
    document.getElementById('fNip').value = data.nip;
    document.getElementById('fNama').value = data.nama;
    document.getElementById('fEmail').value = data.email;
    document.getElementById('fNoHp').value = data.no_hp || '';
    document.getElementById('fJabatan').value = data.jabatan;
    document.getElementById('fDepartemen').value = data.departemen;
    document.getElementById('fTanggalMasuk').value = data.tanggal_masuk || '';
    document.getElementById('fAlamat').value = data.alamat || '';
    document.getElementById('fStatus').value = data.status;
    document.getElementById('fFotoLama').value = data.foto || '';

    const wrap = document.getElementById('wrapFotoLama');
    const preview = document.getElementById('fotoLamaPreview');
    if (data.foto) {
        preview.innerHTML = '<img src="../uploads/karyawan/' + data.foto + '" alt=""><span>Foto saat ini. Unggah file baru untuk menggantinya.</span>';
        wrap.style.display = 'block';
    } else {
        wrap.style.display = 'none';
    }

    document.getElementById('fBuatAkun').checked = false;
    document.getElementById('fRoleAkun').value = 'karyawan';
    toggleAkunFields();
    validasiPasswordAkun();

    modal.classList.add('show');
}

function toggleAkunFields(){
    const checked = document.getElementById('fBuatAkun').checked;
    document.getElementById('wrapRoleAkun').style.display = checked ? 'block' : 'none';
    document.getElementById('wrapPasswordAkun').style.display = checked ? 'block' : 'none';
    if (!checked) {
        document.getElementById('fPasswordAkun').value = '';
    }
    validasiPasswordAkun();
}

// Validasi realtime: dicek setiap kali user mengetik di field password akun.
// Kalau isinya 1-7 karakter -> tampilkan alert merah & kunci tombol Simpan.
// Kalau kosong (mau pakai password otomatis) atau >= 8 karakter -> tombol Simpan aktif lagi.
function validasiPasswordAkun(){
    const buatAkunChecked = document.getElementById('fBuatAkun').checked;
    const passInput = document.getElementById('fPasswordAkun');
    const errorEl = document.getElementById('fPasswordAkunError');
    const btnSimpan = document.getElementById('btnSimpan');

    const nilai = passInput.value;
    const kurangDariMin = buatAkunChecked && nilai.length > 0 && nilai.length < PASSWORD_MIN_LENGTH;

    if (kurangDariMin) {
        passInput.classList.add('is-invalid');
        errorEl.classList.add('show');
        btnSimpan.disabled = true;
    } else {
        passInput.classList.remove('is-invalid');
        errorEl.classList.remove('show');
        btnSimpan.disabled = false;
    }
}

document.getElementById('formKaryawan').addEventListener('submit', function(e){
    // Jaga-jaga: validasi ulang sebelum submit (misal user paste password lewat klik kanan
    // tanpa memicu event 'input' di beberapa browser lama).
    validasiPasswordAkun();
    if (document.getElementById('btnSimpan').disabled) {
        e.preventDefault();
        alert('Kata sandi tidak boleh kurang dari 8 karakter.');
        return;
    }

    const aksi = document.getElementById('aksi').value;
    const nama = document.getElementById('fNama').value || 'karyawan ini';

    let pesan = '';
    if (aksi === 'tambah') {
        pesan = 'Yakin ingin menambahkan data karyawan "' + nama + '"?';
    } else if (aksi === 'edit') {
        pesan = 'Yakin ingin menyimpan perubahan data "' + nama + '"?';
    }

    if (pesan) {
        const yakin = confirm(pesan);
        if (!yakin) {
            e.preventDefault();
        }
    }
});

function tutupModal(){
    modal.classList.remove('show');
}

modal.addEventListener('click', function(e){
    if (e.target === modal) tutupModal();
});

document.addEventListener('keydown', function(e){
    if (e.key === 'Escape') {
        tutupModal();
    }
});
</script>

</body>
</html>
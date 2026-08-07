<?php
session_start();

if (!isset($_SESSION['login'])) {
    header("Location: ../../auth/login.php");
    exit;
}

require_once __DIR__ . "/../../config/database.php";

$userEmail = $_SESSION['email'] ?? '';

// 1. Ambil ID karyawan berdasarkan email login
$stmtKaryawan = mysqli_prepare($conn, "SELECT id FROM karyawan WHERE email = ? LIMIT 1");
mysqli_stmt_bind_param($stmtKaryawan, "s", $userEmail);
mysqli_stmt_execute($stmtKaryawan);
$karyawan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtKaryawan));
$karyawanId = $karyawan['id'] ?? 0;

// ---------- PROSES SIMPAN TUGAS INLINE (STATUS & UPLOAD BERKAS) ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_tugas_inline'])) {
    $tugasId = (int) ($_POST['tugas_id'] ?? 0);
    $status  = trim($_POST['status'] ?? 'Proses');

    if ($tugasId > 0) {
        $stmtCheck = mysqli_prepare($conn, "SELECT status, berkas_tugas, berkas_revisi FROM tugas WHERE id = ? LIMIT 1");
        mysqli_stmt_bind_param($stmtCheck, "i", $tugasId);
        mysqli_stmt_execute($stmtCheck);
        $tugasLama = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtCheck));

        if ($tugasLama && strtolower($tugasLama['status']) === 'selesai') {
            $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Tugas sudah selesai & terkunci!'];
            header("Location: index.php");
            exit;
        }

        $statusAwal = strtolower($tugasLama['status'] ?? '');
        $fileAwal   = $tugasLama['berkas_tugas'] ?? null;
        $fileRevisi = $tugasLama['berkas_revisi'] ?? null;
        $uploadDir  = __DIR__ . "/../../uploads/tugas/";

        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        // Upload berkas jika ada file baru dikirim
        if (isset($_FILES['berkas_tugas']) && $_FILES['berkas_tugas']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['berkas_tugas'];
            $ext  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
            $allowedExt = ['jpg', 'jpeg', 'png', 'pdf', 'doc', 'docx', 'zip'];

            if (in_array($ext, $allowedExt, true) && $file['size'] <= 5 * 1024 * 1024) {
                $fileName = uniqid('tugas_') . '.' . $ext;
                if (move_uploaded_file($file['tmp_name'], $uploadDir . $fileName)) {
                    // Jika status awal Revisi atau sudah pernah upload file awal, simpan ke berkas_revisi
                    if ($statusAwal === 'revisi' || !empty($fileAwal)) {
                        if ($fileRevisi && file_exists($uploadDir . $fileRevisi)) {
                            unlink($uploadDir . $fileRevisi);
                        }
                        $fileRevisi = $fileName;
                    } else {
                        // Pengiriman berkas pertama kali
                        if ($fileAwal && file_exists($uploadDir . $fileAwal)) {
                            unlink($uploadDir . $fileAwal);
                        }
                        $fileAwal = $fileName;
                    }
                }
            }
        }

        // Update status dan berkas ke database
        $stmtUpdate = mysqli_prepare($conn, "UPDATE tugas SET berkas_tugas = ?, berkas_revisi = ?, status = ? WHERE id = ?");
        if ($stmtUpdate) {
            mysqli_stmt_bind_param($stmtUpdate, "sssi", $fileAwal, $fileRevisi, $status, $tugasId);
            if (mysqli_stmt_execute($stmtUpdate)) {
                $_SESSION['flash'] = ['type' => 'success', 'msg' => 'Tugas berhasil diperbarui!'];
            } else {
                $_SESSION['flash'] = ['type' => 'error', 'msg' => 'Gagal memperbarui tugas.'];
            }
        }
    }

    header("Location: index.php");
    exit;
}

// 2. Ambil seluruh data tugas karyawan
$tugasList = [];
if ($karyawanId > 0) {
    $stmtTugas = mysqli_prepare($conn, "SELECT id, karyawan_id, judul, deskripsi, deadline, status, berkas_tugas, berkas_revisi, catatan_admin FROM tugas WHERE karyawan_id = ? ORDER BY id DESC");
    if ($stmtTugas) {
        mysqli_stmt_bind_param($stmtTugas, "i", $karyawanId);
        mysqli_stmt_execute($stmtTugas);
        $tugasList = mysqli_stmt_get_result($stmtTugas);
    }
}

$pageTitle  = 'Tugas Saya & Revisi';
$activePage = 'tugas';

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
        <div class="toolbar" style="margin-bottom: 16px;">
            <h5 style="font-size:16px; font-weight:700; color:var(--ink);">Daftar Penugasan Saya</h5>
        </div>

        <div class="table-wrap">
            <table class="tbl">
                <thead>
                    <tr>
                        <th style="width:200px;">Judul Tugas</th>
                        <th>Deskripsi & Catatan Revisi Admin</th>
                        <th style="width:110px;">Deadline</th>
                        <th style="width:150px;">Status</th>
                        <th style="width:280px;">Kirim Berkas & Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($tugasList && mysqli_num_rows($tugasList) > 0): ?>
                        <?php while ($t = mysqli_fetch_assoc($tugasList)): 
                            $st         = $t['status'] ?? 'Belum Dikerjakan';
                            $isSelesai  = strtolower($st) === 'selesai';
                            $isRevisi   = strtolower($st) === 'revisi';
                            $hasCatatan = !empty(trim($t['catatan_admin'] ?? ''));
                        ?>
                            <tr style="<?= $isRevisi ? 'background: #fff5f5;' : ''; ?>">
                                <td>
                                    <strong><?= htmlspecialchars($t['judul']); ?></strong>
                                    <?php if ($isRevisi): ?>
                                        <div style="font-size:11px; color:#b42318; font-weight:700; margin-top:3px;">
                                            ⚠️ Perlu Revisi!
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div><?= nl2br(htmlspecialchars($t['deskripsi'] ?? '-')); ?></div>

                                    <!-- KOTAK CATATAN REVISI DARI ADMIN -->
                                    <?php if ($hasCatatan): ?>
                                        <div style="margin-top:8px; padding:8px 12px; background:#fef2f2; border-left:3px solid #b42318; border-radius:4px; font-size:12px; color:#b42318;">
                                            <strong>Catatan Revisi Admin:</strong><br>
                                            <?= nl2br(htmlspecialchars($t['catatan_admin'])); ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($t['deadline'] ?? '-'); ?></td>

                                <?php if ($isSelesai): ?>
                                    <!-- JIKA SUDAH SELESAI: TERKUNCI -->
                                    <td>
                                        <span class="badge-status status-selesai" style="background:#E4F7EC; color:#14804A; padding:4px 10px; border-radius:999px; font-weight:600; font-size:12px;">Selesai</span>
                                    </td>
                                    <td>
                                        <div style="font-size:12px; color: var(--green); font-weight: 600;">✓ Tugas Selesai & Terkunci</div>
                                        <?php if (!empty($t['berkas_tugas'])): ?>
                                            <div style="font-size:11.5px; margin-top:4px;">
                                                📄 File Awal: 
                                                <a href="../../uploads/tugas/<?= htmlspecialchars($t['berkas_tugas']); ?>" target="_blank" style="color:var(--indigo,#4338ca); font-weight:600;">
                                                    <?= htmlspecialchars($t['berkas_tugas']); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                        <?php if (!empty($t['berkas_revisi'])): ?>
                                            <div style="font-size:11.5px; margin-top:2px;">
                                                📄 File Perbaikan: 
                                                <a href="../../uploads/tugas/<?= htmlspecialchars($t['berkas_revisi']); ?>" target="_blank" style="color:var(--green,#059669); font-weight:600;">
                                                    <?= htmlspecialchars($t['berkas_revisi']); ?>
                                                </a>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                <?php else: ?>
                                    <!-- FORM INLINE: DENGAN DROPDOWN STATUS (Belum Dikerjakan, Proses, Selesai) -->
                                    <form method="POST" enctype="multipart/form-data">
                                        <input type="hidden" name="simpan_tugas_inline" value="1">
                                        <input type="hidden" name="tugas_id" value="<?= (int) $t['id']; ?>">

                                        <!-- DROPDOWN STATUS -->
                                        <td>
                                            <select name="status" class="input" style="padding:6px 10px; font-size:12.5px; width: 100%;">
                                                <option value="Belum Dikerjakan" <?= strtolower($st) === 'belum dikerjakan' ? 'selected' : ''; ?>>Belum Dikerjakan</option>
                                                <option value="Proses" <?= (strtolower($st) === 'proses' || $isRevisi) ? 'selected' : ''; ?>>Proses</option>
                                                <option value="Selesai">Selesai</option>
                                            </select>
                                        </td>

                                        <!-- INPUT FILE & BUTTON SIMPAN -->
                                        <td>
                                            <div style="display:flex; gap:6px; align-items:center;">
                                                <input type="file" name="berkas_tugas" class="input" style="padding:5px 8px; font-size:11px; flex:1;" accept="image/*,.pdf,.doc,.docx,.zip">
                                                <button type="submit" class="btn btn-primary btn-sm">Simpan</button>
                                            </div>

                                            <?php if (!empty($t['berkas_tugas'])): ?>
                                                <div style="font-size:11px; margin-top:4px;">
                                                    📄 File Awal: 
                                                    <a href="../../uploads/tugas/<?= htmlspecialchars($t['berkas_tugas']); ?>" target="_blank" style="color:var(--indigo,#4338ca); font-weight:600;">
                                                        <?= htmlspecialchars($t['berkas_tugas']); ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                            <?php if (!empty($t['berkas_revisi'])): ?>
                                                <div style="font-size:11px; margin-top:2px;">
                                                    📄 File Perbaikan Terakhir: 
                                                    <a href="../../uploads/tugas/<?= htmlspecialchars($t['berkas_revisi']); ?>" target="_blank" style="color:var(--green,#059669); font-weight:600;">
                                                        <?= htmlspecialchars($t['berkas_revisi']); ?>
                                                    </a>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                    </form>
                                <?php endif; ?>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5">
                                <div class="empty-state">
                                    <p>Belum ada tugas yang diberikan oleh admin untuk Anda.</p>
                                </div>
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
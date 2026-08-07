<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Jika sudah login
if (isset($_SESSION['login'])) {
    header("Location: ../admin/dashboard/index.php");
    exit;
}

// Proses Register
if (isset($_POST['register'])) {

    $nama     = trim($_POST['nama']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm  = $_POST['confirm'];

    // Validasi
    if (empty($nama) || empty($email) || empty($password) || empty($confirm)) {
        echo "<script>alert('Semua data wajib diisi!');</script>";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Format email tidak valid!');</script>";
    } elseif (strlen($password) < 8) {
        echo "<script>alert('Password minimal 8 karakter!');</script>";
    } elseif ($password != $confirm) {
        echo "<script>alert('Konfirmasi password tidak sama!');</script>";
    } else {

        // Cek email
        $stmt = mysqli_prepare($conn, "SELECT id FROM users WHERE email=?");
        mysqli_stmt_bind_param($stmt, "s", $email);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);

        if (mysqli_num_rows($result) > 0) {

            echo "<script>alert('Email sudah digunakan!');</script>";

        } else {

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $role = "user";

            $insert = mysqli_prepare($conn, "INSERT INTO users(nama,email,password,role) VALUES(?,?,?,?)");
            mysqli_stmt_bind_param($insert, "ssss", $nama, $email, $passwordHash, $role);

            if (mysqli_stmt_execute($insert)) {

                echo "<script>
                    alert('Registrasi Berhasil');
                    window.location='login.php';
                </script>";

                exit;

            } else {

                echo "<script>alert('Registrasi gagal!');</script>";

            }

        }

    }

}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Register — Sistem Data Karyawan</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>

:root{
    --ink: #12121f;
    --indigo-deep: #1c1b3a;
    --indigo: #4338ca;
    --indigo-soft: #818cf8;
    --lilac: #c7d2fe;
    --paper: #ffffff;
    --slate: #6b7280;
    --slate-dark: #1f2937;
    --line: #e5e7eb;
    --amber: #f5b95c;
}

*{ box-sizing: border-box; }

body{
    margin:0;
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    background: #eef0f7;
    font-family:'Inter', sans-serif;
    color: var(--slate-dark);
    padding: 24px;
}

.stage{
    width:100%;
    max-width: 980px;
    display:grid;
    grid-template-columns: 1fr 1fr;
    background: var(--paper);
    border-radius: 28px;
    overflow:hidden;
    box-shadow: 0 30px 70px -25px rgba(28, 27, 58, 0.35);
}

/* ---------- LEFT PANEL ---------- */
.panel{
    position:relative;
    background:
        radial-gradient(circle at 80% 15%, rgba(129,140,248,0.35), transparent 45%),
        linear-gradient(160deg, var(--indigo-deep) 0%, #100f26 100%);
    color: #fff;
    padding: 48px 42px;
    display:flex;
    flex-direction:column;
    justify-content:space-between;
    overflow:hidden;
}

.panel::before{
    content:"";
    position:absolute;
    inset:0;
    background-image: radial-gradient(rgba(255,255,255,0.09) 1px, transparent 1px);
    background-size: 22px 22px;
    mask-image: linear-gradient(180deg, transparent, rgba(0,0,0,0.9) 55%, transparent);
    pointer-events:none;
}

.brand{
    position:relative;
    display:flex;
    align-items:center;
    gap:10px;
    font-family:'Space Grotesk', sans-serif;
    font-weight:600;
    letter-spacing:0.02em;
    font-size:15px;
    color: var(--lilac);
    text-transform:uppercase;
}

.brand .dot{
    width:8px; height:8px; border-radius:50%;
    background: var(--amber);
    box-shadow: 0 0 0 4px rgba(245,185,92,0.18);
}

.panel-copy{
    position:relative;
    margin-top: 30px;
}

.panel-copy h1{
    font-family:'Space Grotesk', sans-serif;
    font-size: 32px;
    line-height:1.18;
    font-weight:700;
    margin:0 0 14px;
}

.panel-copy p{
    font-size: 14.5px;
    line-height:1.6;
    color: rgba(255,255,255,0.65);
    max-width: 320px;
    margin:0;
}

/* Signature element: checklist of what new account unlocks */
.perks{
    position:relative;
    margin-top: 34px;
    display:flex;
    flex-direction:column;
    gap:14px;
}

.perks .perk{
    display:flex;
    align-items:flex-start;
    gap:12px;
    font-size: 13.5px;
    color: rgba(255,255,255,0.78);
}

.perks .perk svg{
    width:20px; height:20px;
    flex-shrink:0;
    margin-top:1px;
}

.step-track{
    position:relative;
    margin-top: 30px;
    display:flex;
    align-items:center;
    gap:8px;
}

.step-track .seg{
    height:4px;
    border-radius:4px;
    flex:1;
    background: rgba(255,255,255,0.16);
}
.step-track .seg.active{ background: var(--amber); }

.step-label{
    position:relative;
    font-size:12px;
    color: rgba(255,255,255,0.5);
    margin-top:8px;
}

.panel-foot{
    position:relative;
    font-size:12.5px;
    color: rgba(255,255,255,0.4);
}

/* ---------- RIGHT PANEL (FORM) ---------- */
.form-side{
    padding: 44px 46px;
    display:flex;
    flex-direction:column;
    justify-content:center;
}

.form-side h2{
    font-family:'Space Grotesk', sans-serif;
    font-size: 26px;
    font-weight:700;
    margin: 0 0 6px;
    color: var(--ink);
}

.form-side .sub{
    color: var(--slate);
    font-size: 14px;
    margin: 0 0 26px;
}

.grid-2{
    display:grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

.field{
    margin-bottom: 16px;
}

.field label{
    display:block;
    font-size: 13px;
    font-weight:600;
    color: var(--slate-dark);
    margin-bottom: 7px;
}

.hint{
    font-size: 12px;
    color: var(--slate);
    margin-top: 6px;
}

.input-wrap{
    position:relative;
    display:flex;
    align-items:center;
}

.input-wrap input{
    width:100%;
    padding: 12px 14px;
    font-size: 14.5px;
    font-family:'Inter', sans-serif;
    border: 1.5px solid var(--line);
    border-radius: 12px;
    outline:none;
    color: var(--ink);
    background: #fafafa;
    transition: border-color .15s ease, background .15s ease, box-shadow .15s ease;
}

.input-wrap input::placeholder{ color:#b3b7c2; }

.input-wrap input:focus{
    border-color: var(--indigo);
    background:#fff;
    box-shadow: 0 0 0 4px rgba(67,56,202,0.12);
}

.input-wrap.has-toggle input{ padding-right: 44px; }

.toggle-eye{
    position:absolute;
    right: 10px;
    background:none;
    border:none;
    cursor:pointer;
    padding:6px;
    color: var(--slate);
    display:flex;
    align-items:center;
    justify-content:center;
    border-radius: 8px;
}

.toggle-eye:hover{ color: var(--indigo); background: #f0f1fb; }
.toggle-eye svg{ width:18px; height:18px; }

.btn-register{
    width:100%;
    margin-top: 6px;
    padding: 13px 14px;
    border:none;
    border-radius: 12px;
    background: linear-gradient(135deg, var(--indigo) 0%, #312e81 100%);
    color:#fff;
    font-family:'Inter', sans-serif;
    font-weight:600;
    font-size: 14.5px;
    cursor:pointer;
    transition: transform .12s ease, box-shadow .12s ease, filter .12s ease;
    box-shadow: 0 10px 22px -8px rgba(67,56,202,0.55);
}

.btn-register:hover{ filter: brightness(1.06); }
.btn-register:active{ transform: translateY(1px); }

.form-foot{
    text-align:center;
    margin-top: 20px;
    font-size: 13.5px;
    color: var(--slate);
}

.form-foot a{
    color: var(--indigo);
    font-weight:600;
    text-decoration:none;
}
.form-foot a:hover{ text-decoration:underline; }

/* Focus visibility for accessibility */
button:focus-visible, input:focus-visible, a:focus-visible{
    outline: 2px solid var(--indigo-soft);
    outline-offset: 2px;
}

@media (max-width: 780px){
    .stage{ grid-template-columns: 1fr; max-width: 440px; }
    .panel{ padding: 34px 30px; }
    .perks{ display:none; }
    .step-track, .step-label{ display:none; }
    .form-side{ padding: 36px 30px; }
    .grid-2{ grid-template-columns: 1fr; }
}

@media (prefers-reduced-motion: reduce){
    *{ transition:none !important; }
}

</style>
</head>
<body>

<div class="stage">

    <!-- LEFT: brand / identity panel -->
    <div class="panel">
        <div class="brand">
            <span class="dot"></span>
            Sistem Data Karyawan
        </div>

        <div class="panel-copy">
            <h1>Buat akun<br>untuk mulai<br>mengelola data.</h1>
            <p>Daftar sekali, akses semua fitur pencatatan dan pengelolaan data kepegawaian.</p>

            <div class="perks">
                <div class="perk">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 2L4 5.5V11c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V5.5L12 2Z" stroke="#a7f3d0" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 12l2 2 4-4" stroke="#a7f3d0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Data tersimpan aman &amp; terenkripsi
                </div>
                <div class="perk">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 2L4 5.5V11c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V5.5L12 2Z" stroke="#a7f3d0" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 12l2 2 4-4" stroke="#a7f3d0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Akses dashboard sesuai peran
                </div>
                <div class="perk">
                    <svg viewBox="0 0 24 24" fill="none"><path d="M12 2L4 5.5V11c0 5 3.4 8.7 8 10 4.6-1.3 8-5 8-10V5.5L12 2Z" stroke="#a7f3d0" stroke-width="1.6" stroke-linejoin="round"/><path d="M9 12l2 2 4-4" stroke="#a7f3d0" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    Proses pendaftaran kurang dari 1 menit
                </div>
            </div>

            <div class="step-track">
                <div class="seg active"></div>
                <div class="seg"></div>
            </div>
            <div class="step-label">Langkah 1 dari 2 — Buat akun, lalu login</div>
        </div>

        <div class="panel-foot">&copy; <?= date('Y'); ?> Sistem Data Karyawan</div>
    </div>

    <!-- RIGHT: register form -->
    <div class="form-side">

        <h2>Buat akun baru</h2>
        <p class="sub">Lengkapi data di bawah untuk mendaftar.</p>

        <form method="POST" novalidate>

            <div class="field">
                <label for="nama">Nama Lengkap</label>
                <div class="input-wrap">
                    <input type="text" id="nama" name="nama" placeholder="Masukkan nama lengkap" required>
                </div>
            </div>

            <div class="field">
                <label for="email">Email</label>
                <div class="input-wrap">
                    <input type="email" id="email" name="email" placeholder="nama@perusahaan.com" required>
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap has-toggle">
                    <input type="password" id="password" name="password" placeholder="Minimal 8 karakter" required>
                    <button class="toggle-eye" type="button" onclick="togglePassword('password','eyePassword')" aria-label="Tampilkan password">
                        <svg id="eyePassword" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/>
                        </svg>
                    </button>
                </div>
                <div class="hint">Gunakan minimal 8 karakter, kombinasi huruf dan angka.</div>
            </div>

            <div class="field">
                <label for="confirm">Konfirmasi Password</label>
                <div class="input-wrap has-toggle">
                    <input type="password" id="confirm" name="confirm" placeholder="Ulangi password" required>
                    <button class="toggle-eye" type="button" onclick="togglePassword('confirm','eyeConfirm')" aria-label="Tampilkan konfirmasi password">
                        <svg id="eyeConfirm" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" name="register" class="btn-register">Daftar</button>

            <div class="form-foot">
                Sudah punya akun? <a href="login.php">Login di sini</a>
            </div>

        </form>

    </div>

</div>

<script>
function togglePassword(inputId, iconId){
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    const isHidden = input.type === "password";
    input.type = isHidden ? "text" : "password";
    icon.innerHTML = isHidden
        ? '<path d="M3 3l18 18" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M10.6 10.6a3 3 0 0 0 4.24 4.24" stroke="currentColor" stroke-width="1.6" stroke-linecap="round"/><path d="M6.6 6.7C3.9 8.3 1 12 1 12s4 7 11 7c2 0 3.7-.5 5.1-1.3M17.4 17.3C20.1 15.7 23 12 23 12s-1.6-2.8-4.4-4.9" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"/>'
        : '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.6"/>';
}
</script>

</body>
</html>
<?php
session_start();

require_once __DIR__ . "/../config/database.php";

// Jika user sudah login sebelumnya, langsung arahkan ke dashboard masing-masing
if (isset($_SESSION['login']) && $_SESSION['login'] === true) {

    $roleSession = strtolower($_SESSION['role'] ?? '');

    if ($roleSession === 'admin') {
        header("Location: ../admin/dashboard/index.php");
        exit;
    }

    if ($roleSession === 'user' || $roleSession === 'karyawan') {
        header("Location: ../karyawan/dashboard/index.php");
        exit;
    }

    session_unset();
    session_destroy();
}

$error = '';

if (isset($_POST['login'])) {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Email dan password wajib diisi.";
    } else {

        $stmt = mysqli_prepare($conn, "SELECT * FROM users WHERE email = ? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "s", $email);
            mysqli_stmt_execute($stmt);

            $result = mysqli_stmt_get_result($stmt);

            if ($result && mysqli_num_rows($result) === 1) {

                $user = mysqli_fetch_assoc($result);

                if (password_verify($password, $user['password'])) {

                    $role = strtolower($user['role'] ?? '');

                    $_SESSION['login'] = true;
                    $_SESSION['id']    = $user['id'];
                    $_SESSION['nama']  = $user['nama'];
                    $_SESSION['email'] = $user['email'];
                    $_SESSION['role']  = $role;

                    // Login sebagai Admin
                    if ($role === 'admin') {
                        header("Location: ../admin/dashboard/index.php");
                        exit;
                    }

                    // Login sebagai Karyawan / User
                    if ($role === 'user' || $role === 'karyawan') {
                        header("Location: ../karyawan/dashboard/index.php");
                        exit;
                    }

                    session_unset();
                    session_destroy();
                    $error = "Role akun tidak dikenali.";

                } else {
                    $error = "Password salah.";
                }

            } else {
                $error = "Email tidak ditemukan.";
            }

            mysqli_stmt_close($stmt);
        } else {
            $error = "Terjadi kesalahan pada sistem kueri database.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Login — Aplikasi Data Karyawan</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Space+Grotesk:wght@500;600;700&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
:root {
    --bg-main: #0b0f19;
    --ink: #0f172a;
    --indigo: #6366f1;
    --indigo-hover: #4f46e5;
    --indigo-glow: rgba(99, 102, 241, 0.35);
    --amber: #f59e0b;
    --paper: #ffffff;
    --slate: #64748b;
    --line: #e2e8f0;
    --danger-bg: #fef2f2;
    --danger-text: #991b1b;
    --danger-line: #fecaca;
}

* { box-sizing: border-box; }

body {
    margin: 0;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    background: radial-gradient(circle at 50% 0%, #1e1b4b 0%, #0f172a 100%);
    font-family: 'Inter', sans-serif;
    color: #334155;
    padding: 24px;
    overflow-x: hidden;
}

.stage {
    width: 100%;
    max-width: 980px;
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    background: var(--paper);
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 25px 60px -15px rgba(0, 0, 0, 0.5), 0 0 0 1px rgba(255, 255, 255, 0.1);
    transition: transform 0.3s ease;
}

/* ---------- LEFT PANEL (INTERACTIVE GRAPHICS) ---------- */
.panel {
    position: relative;
    background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 50%, #311042 100%);
    color: #fff;
    padding: 48px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
}

/* Dynamic Interactive Glow Spotlight */
.panel-glow {
    position: absolute;
    width: 350px;
    height: 350px;
    background: radial-gradient(circle, var(--indigo-glow) 0%, transparent 70%);
    border-radius: 50%;
    pointer-events: none;
    transform: translate(-50%, -50%);
    transition: left 0.1s ease, top 0.1s ease;
    mix-blend-mode: screen;
}

.panel-grid-pattern {
    position: absolute;
    inset: 0;
    background-image: linear-gradient(rgba(255, 255, 255, 0.05) 1px, transparent 1px),
                      linear-gradient(90deg, rgba(255, 255, 255, 0.05) 1px, transparent 1px);
    background-size: 30px 30px;
    mask-image: radial-gradient(circle at 50% 50%, rgba(0,0,0,1), transparent 80%);
    pointer-events: none;
}

.brand-eyebrow {
    position: relative;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 600;
    letter-spacing: 0.18em;
    font-size: 11px;
    color: var(--amber);
    text-transform: uppercase;
    background: rgba(245, 158, 11, 0.12);
    border: 1px solid rgba(245, 158, 11, 0.25);
    padding: 6px 14px;
    border-radius: 999px;
    width: fit-content;
}

.brand-eyebrow .dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: var(--amber);
    box-shadow: 0 0 10px var(--amber);
    animation: pulse 2s infinite;
}

@keyframes pulse {
    0%, 100% { opacity: 1; transform: scale(1); }
    50% { opacity: 0.4; transform: scale(0.8); }
}

.brand-wordmark {
    position: relative;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 42px;
    line-height: 1.05;
    letter-spacing: -0.02em;
    margin: 24px 0 0;
}

.brand-wordmark span { display: block; }
.brand-wordmark .dim {
    background: linear-gradient(135deg, #a5b4fc, #c084fc);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}

/* Floating Animated ID Card Graphic */
.card-wrapper {
    position: relative;
    margin-top: 40px;
    perspective: 1000px;
}

.idcard {
    position: relative;
    width: 100%;
    max-width: 280px;
    height: 160px;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.07);
    backdrop-filter: blur(16px);
    border: 1px solid rgba(255, 255, 255, 0.18);
    box-shadow: 0 20px 40px rgba(0, 0, 0, 0.4);
    padding: 20px;
    overflow: hidden;
    animation: float 6s ease-in-out infinite;
}

@keyframes float {
    0%, 100% { transform: translateY(0) rotate(0deg); }
    50% { transform: translateY(-10px) rotate(1deg); }
}

.idcard .chip {
    width: 32px;
    height: 22px;
    border-radius: 6px;
    background: linear-gradient(135deg, var(--amber), #d97706);
    position: relative;
}

.idcard .user-badge {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-top: 18px;
}

.idcard .photo {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: linear-gradient(135deg, #6366f1, #a855f7);
    display: flex;
    align-items: center;
    justify-content: center;
    font-family: 'Space Grotesk', sans-serif;
    font-weight: 700;
    font-size: 16px;
    color: #fff;
    box-shadow: 0 8px 16px rgba(99, 102, 241, 0.4);
}

.idcard .info .name-line {
    width: 90px;
    height: 8px;
    background: rgba(255, 255, 255, 0.8);
    border-radius: 4px;
    margin-bottom: 6px;
}
.idcard .info .sub-line {
    width: 60px;
    height: 6px;
    background: rgba(255, 255, 255, 0.3);
    border-radius: 4px;
}

.idcard .scan-laser {
    position: absolute;
    left: 0;
    right: 0;
    height: 2px;
    background: linear-gradient(90deg, transparent, var(--amber), transparent);
    box-shadow: 0 0 15px var(--amber);
    animation: laserScan 3.5s ease-in-out infinite;
}

@keyframes laserScan {
    0%, 100% { top: 0%; opacity: 0; }
    15%, 85% { opacity: 1; }
    50% { top: 100%; opacity: 1; }
}

/* ---------- RIGHT PANEL (FORM) ---------- */
.form-side {
    padding: 52px 48px;
    display: flex;
    flex-direction: column;
    justify-content: center;
}

.form-header {
    margin-bottom: 32px;
}

.form-header h2 {
    font-family: 'Space Grotesk', sans-serif;
    font-size: 28px;
    font-weight: 700;
    color: var(--ink);
    margin: 0 0 6px;
}

.form-header p {
    margin: 0;
    color: var(--slate);
    font-size: 14px;
}

.alert {
    display: flex;
    gap: 10px;
    align-items: center;
    background: var(--danger-bg);
    border: 1px solid var(--danger-line);
    color: var(--danger-text);
    font-size: 13.5px;
    padding: 12px 16px;
    border-radius: 14px;
    margin-bottom: 24px;
    animation: shake 0.4s ease;
}

@keyframes shake {
    0%, 100% { transform: translateX(0); }
    25% { transform: translateX(-4px); }
    75% { transform: translateX(4px); }
}

.field {
    margin-bottom: 20px;
}

.field label {
    display: block;
    font-size: 13px;
    font-weight: 600;
    color: var(--ink);
    margin-bottom: 8px;
}

.input-wrap {
    position: relative;
    display: flex;
    align-items: center;
}

.input-wrap input {
    width: 100%;
    padding: 13px 16px;
    font-size: 14.5px;
    font-family: 'Inter', sans-serif;
    border: 1.5px solid var(--line);
    border-radius: 14px;
    outline: none;
    color: var(--ink);
    background: #f8fafc;
    transition: all 0.2s ease;
}

.input-wrap input::placeholder { color: #94a3b8; }

.input-wrap input:focus {
    border-color: var(--indigo);
    background: #fff;
    box-shadow: 0 0 0 4px var(--indigo-glow);
}

.input-wrap.has-toggle input { padding-right: 48px; }

.toggle-eye {
    position: absolute;
    right: 12px;
    background: none;
    border: none;
    cursor: pointer;
    padding: 6px;
    color: var(--slate);
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 8px;
    transition: color 0.2s ease;
}

.toggle-eye:hover { color: var(--indigo); }
.toggle-eye svg { width: 20px; height: 20px; }

.btn-login {
    width: 100%;
    margin-top: 10px;
    padding: 14px 16px;
    border: none;
    border-radius: 14px;
    background: linear-gradient(135deg, var(--indigo) 0%, var(--indigo-hover) 100%);
    color: #fff;
    font-family: 'Inter', sans-serif;
    font-weight: 600;
    font-size: 15px;
    cursor: pointer;
    transition: all 0.2s ease;
    box-shadow: 0 10px 20px -5px var(--indigo-glow);
}

.btn-login:hover {
    transform: translateY(-2px);
    box-shadow: 0 14px 24px -4px var(--indigo-glow);
}

.btn-login:active { transform: translateY(0); }

.form-foot {
    text-align: center;
    margin-top: 24px;
    font-size: 13.5px;
    color: var(--slate);
}

.form-foot a {
    color: var(--indigo);
    font-weight: 600;
    text-decoration: none;
    transition: color 0.2s ease;
}

.form-foot a:hover { text-decoration: underline; }

@media (max-width: 820px) {
    .stage { grid-template-columns: 1fr; max-width: 440px; }
    .panel { padding: 36px 32px; }
    .brand-wordmark { font-size: 32px; }
    .card-wrapper { display: none; }
    .form-side { padding: 38px 32px; }
}
</style>
</head>
<body>

<div class="stage">

    <!-- LEFT PANEL -->
    <div class="panel" id="interactivePanel">
        <div class="panel-glow" id="spotlight"></div>
        <div class="panel-grid-pattern"></div>

        <div>
            <div class="brand-eyebrow">
                <span class="dot"></span>
                Portal Akses
            </div>

            <h1 class="brand-wordmark">
                <span>Sistem Data</span>
                <span class="dim">Karyawan</span>
            </h1>
        </div>

        <div class="card-wrapper">
            <div class="idcard">
                <div class="chip"></div>
                <div class="user-badge">
                    <div class="photo">SDK</div>
                    <div class="info">
                        <div class="name-line"></div>
                        <div class="sub-line"></div>
                    </div>
                </div>
                <div class="scan-laser"></div>
            </div>
        </div>
    </div>

    <!-- RIGHT PANEL (FORM) -->
    <div class="form-side">

        <div class="form-header">
            <h2>Selamat Datang 👋</h2>
            <p>Silakan masuk menggunakan akun Anda</p>
        </div>

        <?php if(!empty($error)): ?>
        <div class="alert">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="9" stroke="currentColor" stroke-width="1.8"/>
                <path d="M12 8v5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                <circle cx="12" cy="16" r="1" fill="currentColor"/>
            </svg>
            <span><?= htmlspecialchars($error); ?></span>
        </div>
        <?php endif; ?>

        <form method="POST" novalidate>

            <div class="field">
                <label for="email">Alamat Email</label>
                <div class="input-wrap">
                    <input type="email" id="email" name="email" placeholder="nama@perusahaan.com" value="<?= htmlspecialchars($_POST['email'] ?? ''); ?>" required>
                </div>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <div class="input-wrap has-toggle">
                    <input type="password" id="password" name="password" placeholder="Masukkan password" required>
                    <button class="toggle-eye" type="button" onclick="togglePassword()" aria-label="Tampilkan password">
                        <svg id="eyeIcon" viewBox="0 0 24 24" fill="none">
                            <path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
                            <circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>
                        </svg>
                    </button>
                </div>
            </div>

            <button type="submit" name="login" class="btn-login">Masuk ke Sistem</button>

            <div class="form-foot">
                Belum punya akun? <a href="register.php">Daftar di sini</a>
            </div>

        </form>

    </div>

</div>

<script>
// Toggle Password Input Visibility
function togglePassword() {
    const input = document.getElementById("password");
    const icon = document.getElementById("eyeIcon");
    const isHidden = input.type === "password";
    
    input.type = isHidden ? "text" : "password";
    icon.innerHTML = isHidden
        ? '<path d="M3 3l18 18" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M10.6 10.6a3 3 0 0 0 4.24 4.24" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/><path d="M6.6 6.7C3.9 8.3 1 12 1 12s4 7 11 7c2 0 3.7-.5 5.1-1.3M17.4 17.3C20.1 15.7 23 12 23 12s-1.6-2.8-4.4-4.9" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>'
        : '<path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7-11-7-11-7Z" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><circle cx="12" cy="12" r="3" stroke="currentColor" stroke-width="1.8"/>';
}

// Interactive Spotlight Effect Following Mouse Cursor
const panel = document.getElementById('interactivePanel');
const spotlight = document.getElementById('spotlight');

if (panel && spotlight) {
    panel.addEventListener('mousemove', (e) => {
        const rect = panel.getBoundingClientRect();
        const x = e.clientX - rect.left;
        const y = e.clientY - rect.top;
        
        spotlight.style.left = `${x}px`;
        spotlight.style.top = `${y}px`;
    });
}
</script>

</body>
</html>
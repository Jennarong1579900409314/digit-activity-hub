<?php
require_once '../config/security.php';

$adminLoginFlash = digit_prg_pull_flash('admin_login');
$error = $adminLoginFlash['error'] ?? null;
$oldUsername = (string)($adminLoginFlash['username'] ?? '');
$success = !empty($_GET['reset_success']) ? "ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว ท่านสามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้ทันที" : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['username']) && isset($_POST['password'])) {
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $csrf_token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($csrf_token)) {
            $error = "Invalid security token. Please refresh and try again.";
        } elseif (!check_login_rate_limit($ip)) {
            $data = read_secure_json(LOGIN_ATTEMPTS_FILE);
            $lockout_time = $data[$ip]['lockout_time'] ?? 0;
            if (function_exists('record_security_event')) {
                record_security_event('ADMIN LOGIN LOCKED', 'บัญชี/IP ถูกระงับชั่วคราวจากการล็อกอินแอดมินผิดพลาดหลายครั้ง (ผู้ใช้: ' . trim((string)($_POST['username'] ?? '')) . ')', 'high', 'LOCKED 429', ['username' => trim((string)($_POST['username'] ?? ''))]);
            }
            $error = "คุณพยายามเข้าสู่ระบบผิดพลาดหลายครั้งเกินไป กรุณารอ " . ceil((300 - (time() - $lockout_time)) / 60) . " นาที";
        }

        if (!$error) {
            require_once '../config/database.php';
            // Verify CAPTCHA
            $captcha_input = $_POST['captcha'] ?? '';
            $expected_captcha = $_SESSION['captcha_sum'] ?? null;
            if ($expected_captcha !== null && (int) $captcha_input === (int) $expected_captcha) {
                // Clear CAPTCHA
                unset($_SESSION['captcha_sum']);

                try {
                    $loginInput = trim($_POST['username'] ?? '');
                    $hasEmail = false;
                    try {
                        $check = $pdo->query("SHOW COLUMNS FROM users LIKE 'email'")->fetch();
                        $hasEmail = !empty($check);
                    } catch (\Throwable $t) {
                    }

                    if ($hasEmail) {
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? OR (email IS NOT NULL AND email = ?) LIMIT 1");
                        $stmt->execute([$loginInput, $loginInput]);
                    } else {
                        $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ? LIMIT 1");
                        $stmt->execute([$loginInput]);
                    }
                    $admin = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($admin && password_verify($_POST['password'], $admin['password'])) {
                        $accStatus = strtolower(trim((string)($admin['status'] ?? 'active')));
                        if (in_array($accStatus, ['suspended', 'inactive', 'disabled'], true)) {
                            record_failed_login($ip);
                            $error = "บัญชีผู้ดูแลระบบนี้ถูกระงับการใช้งานชั่วคราว กรุณาติดต่อผู้ดูแลระบบหลัก";
                        } else {
                        // Success
                        session_regenerate_id(true);
                        $_SESSION['admin_logged_in'] = true;
                        $_SESSION['admin_id'] = $admin['id'];
                        $_SESSION['admin_user'] = $admin['username'];
                        $_SESSION['admin_username'] = $admin['username'];
                        $_SESSION['admin_email'] = $admin['email'] ?? '';
                        $_SESSION['admin_fullname'] = $admin['fullname'] ?? $admin['username'];
                        $_SESSION['admin_role'] = !empty($admin['role']) ? $admin['role'] : ($admin['username'] === 'D.crru' ? 'superadmin' : 'admin');

                        $perms = [];
                        if (!empty($admin['permissions'])) {
                            $decoded = json_decode($admin['permissions'], true);
                            $perms = is_array($decoded) ? $decoded : [];
                        }
                        $_SESSION['admin_permissions'] = $perms;

                        $mustChange = !empty($admin['must_change_password']);
                        $_SESSION['admin_must_change_password'] = $mustChange;
                        reset_login_attempts($ip);

                        // Record Admin Usage History (Login)
                        if (file_exists(__DIR__ . '/../includes/admin_usage_log.php')) {
                            require_once __DIR__ . '/../includes/admin_usage_log.php';
                            record_admin_usage($pdo, [
                                'admin_id' => $admin['id'],
                                'username' => $admin['username'],
                                'fullname' => $admin['fullname'] ?? $admin['username'],
                                'role' => $_SESSION['admin_role'],
                                'event_type' => 'login',
                                'module' => 'เข้าสู่ระบบ',
                                'action_label' => 'เข้าสู่ระบบผู้ดูแลสำเร็จ',
                                'method' => 'POST',
                                'request_path' => '/admin/login.php',
                                'ip_address' => $ip,
                                'force' => true,
                            ]);
                        }

                        // Notify via LINE
                        require_once '../config/line_notify.php';
                        $loginTime = date('Y-m-d H:i:s');
                        $message = "\n🔐 มีการเข้าสู่ระบบแอดมิน\n👤 ผู้ใช้: {$admin['username']}\n⏰ เวลา: {$loginTime}\n🌐 IP: {$ip}";
                        try {
                            sendLineAlert($message, 'admin/login.php', $pdo);
                        } catch (\Throwable $t) {
                            error_log("LINE Notify Error: " . $t->getMessage());
                        }

                        // If first login / must change password, force redirect to change_password
                        if ($mustChange) {
                            header("Location: change_password.php?first_login=1");
                            exit;
                        }

                        // Intelligent redirect: If user only has grievance permissions
                        $isOnlyGrievance = !in_array('all', $perms) && !in_array('dashboard', $perms) && (
                            in_array('grievance', $perms) || in_array('grievance_academic', $perms) ||
                            in_array('grievance_coop', $perms) || in_array('grievance_it', $perms) ||
                            in_array('grievance_student_affairs', $perms)
                        );
                        if ($isOnlyGrievance && $admin['role'] !== 'superadmin') {
                            header("Location: grievance/");
                            exit;
                        }

                        header("Location: dashboard.php");
                        exit;
                        }
                    } else {
                        $fails = record_failed_login($ip);
                        if (function_exists('record_security_event')) {
                            record_security_event('ADMIN LOGIN FAILED', "ล็อกอินแอดมินไม่สำเร็จครั้งที่ {$fails} (ผู้ใช้: {$loginInput})", $fails >= 4 ? 'high' : 'medium', 'DENIED', ['username' => $loginInput]);
                        }
                        if ($fails >= LOGIN_MAX_FAILED_ATTEMPTS && function_exists('auto_ban_attacking_ip')) {
                            auto_ban_attacking_ip("สุ่มรหัสผ่านหน้าแอดมินผิด {$fails} ครั้งติดกัน (ผู้ใช้: {$loginInput})", 60, true);
                        }
                        $error = "ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง";
                    }
                } catch (PDOException $e) {
                    error_log("Login DB Error: " . $e->getMessage());
                    $error = "เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล กรุณาติดต่อผู้ดูแลระบบ";
                }
            } else {
                $fails = record_failed_login($ip);
                if (function_exists('record_security_event')) {
                    record_security_event('ADMIN LOGIN FAILED', "กรอกรหัส CAPTCHA หน้าแอดมินไม่ถูกต้อง ครั้งที่ {$fails} (ผู้ใช้: " . trim((string)($_POST['username'] ?? '')) . ")", 'medium', 'DENIED', ['username' => trim((string)($_POST['username'] ?? ''))]);
                }
                if ($fails >= LOGIN_MAX_FAILED_ATTEMPTS && function_exists('auto_ban_attacking_ip')) {
                    auto_ban_attacking_ip("กรอก CAPTCHA หน้าแอดมินผิด {$fails} ครั้งติดกัน (ผู้ใช้: " . trim((string)($_POST['username'] ?? '')) . ")", 60, true);
                }
                $error = "รหัสป้องกันสแปม (ผลรวมตัวเลข) ไม่ถูกต้อง!";
            }
        }
    }
    if ($error !== null) {
        digit_prg_redirect('login.php', 'admin_login', [
            'error' => $error,
            'username' => trim((string)($_POST['username'] ?? ''))
        ]);
    }
}
$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - DIGIT.CRRU</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasalongkham.css">
    <style>
        body {
            font-family: 'Prompt', sans-serif;
        }

        .custom-input {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }

        .custom-input:focus {
            background: #ffffff;
            border-color: #f97316;
            /* orange-500 */
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
        }

        /* Loading spinner */
        .spinner {
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 3px solid white;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }

        @keyframes spin {
            0% {
                transform: rotate(0deg);
            }

            100% {
                transform: rotate(360deg);
            }
        }
    </style>
</head>

<body class="min-h-screen bg-slate-50 lg:bg-white text-slate-800 flex flex-col">

    <div class="flex-1 flex flex-col lg:flex-row w-full">

        <!-- Left Side: Pure Building Image with Typography -->
        <div class="hidden lg:flex lg:w-[45%] xl:w-[50%] relative overflow-hidden shadow-[20px_0_40px_-15px_rgba(0,0,0,0.1)] z-10 flex-col justify-center px-12 xl:px-20"
            style="background-image: url('../assets/images/bg-splash.jpg'); background-size: cover; background-position: center;">

            <!-- Dark overlay for better text readability -->
            <div class="absolute inset-0 bg-slate-900/50 mix-blend-multiply"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-slate-900/30 to-transparent"></div>

            <!-- Content Overlay -->
            <div class="relative z-20 text-white animate-fade-in-up">

                <!-- Secure Portal Tag -->
                <div
                    class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 mb-8 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                    <span class="text-xs font-light tracking-[0.2em] uppercase text-white/90">Secure Portal</span>
                </div>

                <!-- Main Typography -->
                <h1 class="text-5xl xl:text-7xl font-bold tracking-tight mb-2 text-white drop-shadow-md">
                    DIGIT.<span class="font-light text-[#f15927]">CRRU</span>
                </h1>

                <!-- Sub Typography -->
                <p class="text-2xl xl:text-3xl font-light text-white/80 tracking-wide drop-shadow-sm">
                    Activity System
                </p>

                <!-- Accent Line -->
                <div class="mt-12 w-16 h-1 bg-gradient-to-r from-[#f15927] to-orange-400 rounded-full"></div>

            </div>

            <!-- Copyright text at bottom -->
            <div class="absolute bottom-8 left-12 xl:left-20 z-20">
                <p class="text-white/60 font-light text-sm tracking-wider">&copy; <?= date('Y') ?> Faculty of Digital
                    Technology</p>
            </div>
        </div>

        <!-- Right Side: White Login Form & Branding -->
        <div
            class="flex-1 lg:w-[55%] xl:w-[50%] flex flex-col justify-center items-center bg-white p-6 sm:p-12 xl:px-20 relative overflow-y-auto">

            <div class="w-full max-w-[420px] mx-auto relative z-10 py-10">

                <!-- Combined Branding & Form Header -->
                <div class="mb-8 text-center lg:text-left">
                    <p class="text-slate-500 font-light text-sm leading-relaxed mb-6">
                        ระบบจัดการกิจกรรม คณะเทคโนโลยีดิจิทัล<br>
                        มหาวิทยาลัยราชภัฏเชียงราย
                    </p>

                    <hr class="border-slate-100">
                </div>

                <?php if ($success): ?>
                    <div
                        class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-2xl text-sm font-light mb-6 flex items-start gap-3 shadow-sm">
                        <i class="ph-fill ph-check-circle text-lg mt-0.5 shrink-0 text-emerald-500"></i>
                        <p class="leading-snug"><?= htmlspecialchars($success) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div
                        class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-2xl text-sm font-light mb-6 flex items-start gap-3 animate-[bounce_0.5s_ease-out]">
                        <i class="ph-fill ph-warning-circle text-lg mt-0.5 shrink-0"></i>
                        <p class="leading-snug"><?= htmlspecialchars($error) ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-5" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                    <!-- Username / Email -->
                    <div>
                        <label
                            class="block text-xs font-light text-slate-700 mb-2 uppercase tracking-wider">ชื่อผู้ใช้งาน
                            หรือ อีเมล (Username / Email)</label>
                        <div class="relative group">
                            <i
                                class="ph-bold ph-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                            <input type="text" name="username"
                                value="<?= htmlspecialchars($oldUsername, ENT_QUOTES, 'UTF-8') ?>"
                                class="w-full h-14 pl-12 pr-4 rounded-2xl custom-input text-slate-900 font-light outline-none placeholder:text-slate-400 placeholder:font-normal"
                                placeholder="Username" required autofocus autocomplete="username">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <div class="flex justify-between items-center mb-2">
                            <label class="block text-xs font-light text-slate-700 uppercase tracking-wider">รหัสผ่าน</label>
                            <a href="forgot_password.php"
                                class="text-xs font-normal text-orange-600 hover:text-orange-700 hover:underline transition-colors flex items-center gap-1">
                                <i class="ph-bold ph-key text-xs"></i>
                                <span>ลืมรหัสผ่าน?</span>
                            </a>
                        </div>
                        <div class="relative group">
                            <i
                                class="ph-bold ph-lock-key absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                            <input type="password" name="password" id="passwordInput"
                                class="w-full h-14 pl-12 pr-12 rounded-2xl custom-input text-slate-900 font-light outline-none placeholder:text-slate-400 placeholder:font-normal tracking-wide"
                                placeholder="••••••••••••" required autocomplete="current-password">
                            <button type="button" id="togglePassword"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500 w-8 h-8 rounded-xl hover:bg-slate-100 flex items-center justify-center transition-all"
                                tabindex="-1">
                                <i class="ph-bold ph-eye text-lg" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- CAPTCHA -->
                    <div class="pt-2">
                        <label class="flex justify-between items-center mb-2">
                            <span
                                class="block text-xs font-light text-slate-700 uppercase tracking-wider">ยืนยันตัวตน</span>
                            <span
                                class="text-[9px] text-orange-600 font-light tracking-wider bg-orange-50 px-2 py-0.5 rounded-full border border-orange-100">ผลรวมเลขในภาพ</span>
                        </label>

                        <div class="flex gap-3 w-full">
                            <div class="relative group flex-shrink-0">
                                <div
                                    class="w-44 h-14 bg-slate-50 rounded-2xl overflow-hidden border border-slate-200 shadow-inner flex items-center justify-center p-1">
                                    <img src="captcha.php" id="captchaImage" alt="CAPTCHA"
                                        class="w-full h-full object-fill rounded-xl cursor-pointer hover:opacity-80 transition-opacity mix-blend-multiply filter contrast-125"
                                        title="คลิกเปลี่ยนรูป">
                                </div>
                                <button type="button" id="refreshCaptcha"
                                    class="absolute -right-2 -top-2 w-7 h-7 bg-white text-orange-500 rounded-full border border-slate-200 flex items-center justify-center shadow-sm transition-transform hover:rotate-180 duration-500 hover:scale-110">
                                    <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                                </button>
                            </div>

                            <div class="flex-1 relative group">
                                <i
                                    class="ph-bold ph-math-operations absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                                <input type="number" name="captcha"
                                    class="w-full h-14 pl-11 pr-4 text-center text-xl font-light rounded-2xl custom-input text-slate-900 outline-none placeholder:text-slate-300 placeholder:font-normal placeholder:text-sm tracking-widest"
                                    placeholder="กรอกผลลัพธ์..." required autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <!-- Submit -->
                    <div class="pt-4 pb-2">
                        <button type="submit" id="submitBtn"
                            class="w-full bg-orange-500 hover:bg-orange-600 text-white font-light py-4 rounded-2xl shadow-lg shadow-orange-500/25 transition-all transform hover:-translate-y-1 active:translate-y-0 active:scale-[0.98] flex items-center justify-center gap-2 overflow-hidden group">
                            <span id="btnText" class="tracking-wide text-[15px]">เข้าสู่ระบบ</span>
                            <i id="btnIcon"
                                class="ph-bold ph-arrow-right text-lg transform group-hover:translate-x-1 transition-transform"></i>
                            <div id="btnSpinner" class="spinner hidden"></div>
                        </button>
                    </div>
                </form>

                <?php
                require_once '../includes/quotes_data.php';
                $randomJoke = $RANDOM_QUOTES[array_rand($RANDOM_QUOTES)];
                ?>
                <div
                    class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-center lg:justify-start gap-2 text-[11px] text-slate-500 font-light text-center lg:text-left">
                    <i class="ph-fill ph-coffee text-orange-400 text-sm"></i>
                    <span id="workJokeSpan"
                        class="italic cursor-pointer hover:text-orange-600 transition-colors select-none line-clamp-1"
                        title="<?= htmlspecialchars($randomJoke) ?>"><?= htmlspecialchars($randomJoke) ?></span>
                </div>

                <div class="mt-4 text-center lg:text-left">
                    <a href="../"
                        class="inline-flex items-center justify-center gap-1.5 text-xs font-light text-slate-400 hover:text-orange-500 transition-colors group">
                        <i class="ph-bold ph-arrow-left transition-transform group-hover:-translate-x-1"></i>
                        <span>กลับสู่หน้าเว็บหลัก</span>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            // Password Toggle
            const togglePassword = document.getElementById('togglePassword');
            const passwordInput = document.getElementById('passwordInput');
            const eyeIcon = document.getElementById('eyeIcon');

            if (togglePassword && passwordInput) {
                togglePassword.addEventListener('click', () => {
                    const isPassword = passwordInput.type === 'password';
                    passwordInput.type = isPassword ? 'text' : 'password';
                    eyeIcon.className = isPassword ? 'ph-bold ph-eye-slash text-lg text-orange-500' : 'ph-bold ph-eye text-lg';
                });
            }

            // CAPTCHA Refresh
            const captchaImage = document.getElementById('captchaImage');
            const refreshCaptcha = document.getElementById('refreshCaptcha');

            const updateCaptcha = () => {
                if (captchaImage) captchaImage.src = 'captcha.php?t=' + new Date().getTime();
                if (refreshCaptcha) {
                    const icon = refreshCaptcha.querySelector('i');
                    if (icon) {
                        icon.classList.add('animate-spin');
                        setTimeout(() => icon.classList.remove('animate-spin'), 500);
                    }
                }
            };
            if (captchaImage) captchaImage.addEventListener('click', updateCaptcha);
            if (refreshCaptcha) refreshCaptcha.addEventListener('click', updateCaptcha);

            // Random Joke
            const jokeSpan = document.getElementById('workJokeSpan');
            const workJokes = <?= json_encode($RANDOM_QUOTES, JSON_UNESCAPED_UNICODE) ?>;
            if (jokeSpan) {
                jokeSpan.addEventListener('click', () => {
                    let newJoke;
                    do { newJoke = workJokes[Math.floor(Math.random() * workJokes.length)]; }
                    while (newJoke === jokeSpan.textContent && workJokes.length > 1);

                    jokeSpan.style.opacity = '0';
                    jokeSpan.style.transform = 'translateY(5px)';
                    setTimeout(() => {
                        jokeSpan.textContent = newJoke;
                        jokeSpan.title = newJoke;
                        jokeSpan.style.transition = 'all 0.3s ease';
                        jokeSpan.style.opacity = '1';
                        jokeSpan.style.transform = 'translateY(0)';
                    }, 200);
                });
            }

            // Submit Loading State
            const loginForm = document.getElementById('loginForm');
            if (loginForm) {
                loginForm.addEventListener('submit', function () {
                    const btnText = document.getElementById('btnText');
                    const btnIcon = document.getElementById('btnIcon');
                    const btnSpinner = document.getElementById('btnSpinner');
                    const submitBtn = document.getElementById('submitBtn');

                    btnText.textContent = 'กำลังเข้าสู่ระบบ...';
                    btnIcon.classList.add('hidden');
                    btnSpinner.classList.remove('hidden');
                    submitBtn.style.pointerEvents = 'none';
                    submitBtn.style.opacity = '0.9';
                });
            }
        });
    </script>
</body>

</html>
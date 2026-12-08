<?php
require_once __DIR__ . '/config/security.php';

$raw_redirect = trim((string)($_GET['redirect'] ?? $_POST['redirect'] ?? ''));
$safe_redirect = 'portfolio.php';
if ($raw_redirect !== '' && preg_match('/^[a-zA-Z0-9_\-\.]+(\?[a-zA-Z0-9_\-\=&%]+)?$/', $raw_redirect) && strpos($raw_redirect, '..') === false) {
    $redirectParts = explode('?', $raw_redirect, 2);
    $redirectPath = $redirectParts[0];
    $redirectQuery = isset($redirectParts[1]) ? ('?' . $redirectParts[1]) : '';
    $extensionlessMap = [
        'portfolio' => 'portfolio.php',
        'request-activity' => 'request_activity.php',
        'request_activity' => 'request_activity.php',
        'student-hub' => 'student_hub.php',
        'student_hub' => 'student_hub.php',
        'shirt-order' => 'shirt_order.php',
        'shirt_order' => 'shirt_order.php',
        'card' => 'freshman_card.php',
        'freshman-card' => 'freshman_card.php',
        'freshman_card' => 'freshman_card.php',
        'activity' => 'activity.php',
        'certificate' => 'certificate.php',
        'eligibility' => 'eligibility.php',
        'news' => 'news.php',
        'reports' => 'reports.php',
        'manual' => 'manual.php',
        'grievance' => 'grievance.php',
        'jobs' => 'jobs.php',
        'alumni' => 'alumni.php',
    ];
    if (isset($extensionlessMap[$redirectPath])) {
        $redirectPath = $extensionlessMap[$redirectPath];
    } elseif (substr(strtolower($redirectPath), -4) !== '.php' && is_file(__DIR__ . '/' . $redirectPath . '.php')) {
        $redirectPath .= '.php';
    }
    $safe_redirect = $redirectPath . $redirectQuery;
}

// Remember Me Auto-Login Logic
if (!isset($_SESSION['portfolio_student_id']) && isset($_COOKIE['portfolio_remember'])) {
    $parts = explode('|', $_COOKIE['portfolio_remember']);
    if (count($parts) === 2 && !empty($parts[0])) {
        $student_id = $parts[0];
        require_once __DIR__ . '/config/database.php';
        $stmt = $pdo->prepare("SELECT student_id, first_name, last_name, major, password FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($student && verify_portfolio_remember_token($_COOKIE['portfolio_remember'], $student['student_id'], $student['password'] ?? '')) {
            set_portfolio_student_session(
                $student['student_id'],
                trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')),
                $student['major'] ?? ''
            );
            header('Location: ' . $safe_redirect);
            exit;
        } else {
            clear_student_sessions();
        }
    }
}

if (isset($_SESSION['portfolio_student_id'])) {
    header('Location: ' . $safe_redirect);
    exit;
}

require_once __DIR__ . '/includes/quotes_data.php';

$prgFlash = digit_prg_pull_flash('portfolio_login');
$error = (string)($prgFlash['error'] ?? '');
$oldStudentId = (string)($prgFlash['student_id'] ?? '');
$loginSelfUrl = 'portfolio_login.php' . ($raw_redirect !== '' ? ('?redirect=' . urlencode($safe_redirect)) : '');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Check Rate Limiting (Student-aware for Campus Wi-Fi / Mobile CGNAT shared NAT)
    $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $login_id = trim($_POST['student_id'] ?? '');
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $error = 'พบข้อผิดพลาดด้านความปลอดภัย (CSRF Token ไม่ถูกต้อง) กรุณารีเฟรชหน้าเว็บ';
    } elseif (!check_login_rate_limit($ip, $login_id)) {
        if (function_exists('record_security_event')) {
            record_security_event('PORTFOLIO LOGIN LOCKED', "ล็อกอิน e-Portfolio ผิดหลายครั้งเกินกำหนด (รหัส: {$login_id})", 'medium', 'LOCKED 429');
        }
        $error = 'คุณพยายามเข้าสู่ระบบผิดพลาดหลายครั้งเกินไป กรุณารอ 3 นาทีแล้วลองใหม่';
    } else {
        require_once __DIR__ . '/config/database.php';

        $password = trim($_POST['password'] ?? '');
        $captcha_input = $_POST['captcha'] ?? '';
        $expected_captcha = $_SESSION['captcha_answer'] ?? null;
        
        if (empty($login_id) || empty($password) || empty($captcha_input)) {
            $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
        } elseif ($expected_captcha === null || (int)$captcha_input !== (int)$expected_captcha) {
            record_failed_login($ip, $login_id);
            $error = 'รหัสป้องกันสแปมไม่ถูกต้อง!';
        } else {
            unset($_SESSION['captcha_answer']);
            $login_digits = preg_replace('/\D+/', '', $login_id);
            $cid_lookup = (strlen($login_digits) === 13) ? cid_lookup_hash($login_digits) : $login_id;

            $stmt = $pdo->prepare("
            SELECT student_id, first_name, last_name, major, faculty, cid, password
            FROM students
            WHERE is_deleted = 0
              AND (
                student_id = ?
                OR student_id = ?
                OR cid = ?
                OR cid_hash = ?
              )
            LIMIT 1
        ");
            $stmt->execute([$login_id, $login_digits, $login_id, $cid_lookup]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($student) {
                // Check if the student is a Walk-in (has faculty filled in)
                if (!empty($student['faculty'])) {
                    $error = 'ไม่สามารถเข้าใช้งานระบบได้ เนื่องจากเป็นบัญชีสำหรับลงทะเบียน Walk-in (บุคคลภายนอก/คณะอื่น)';
                } else {
                    $is_valid = false;
                    $needs_hash_update = false;

                    if (empty($student['password'])) {
                        $error = 'บัญชีนี้ยังไม่ได้ลงทะเบียนตั้งรหัสผ่าน เพื่อความปลอดภัยกรุณากด "สมัครใช้งานครั้งแรก" เพื่อยืนยันตัวตนด้วยเลขบัตรประชาชนก่อนเข้าสู่ระบบ';
                    } else {
                        if (password_verify($password, $student['password'])) {
                            $is_valid = true;
                        }
                    }

                    if ($is_valid) {
                        // Successful login -> reset attempts
                        reset_login_attempts($ip, $login_id);

                        $activePasswordHash = $student['password'] ?? '';
                        if ($needs_hash_update) {
                            $activePasswordHash = password_hash($password, PASSWORD_DEFAULT);
                            $upd = $pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?");
                            $upd->execute([$activePasswordHash, $student['student_id']]);
                        }

                        session_regenerate_id(true);

                        if (!empty($_POST['remember_me'])) {
                            set_portfolio_remember_cookie($student['student_id'], $activePasswordHash);
                        }

                        set_portfolio_student_session(
                            $student['student_id'],
                            trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? '')),
                            $student['major'] ?? ''
                        );

                        // If they are using their default password, prompt them to change it
                        $cid = trim($student['cid'] ?? '');
                        $defaultPass = $student['student_id'];

                        if ($password === $defaultPass || $password === $student['student_id']) {
                            $_SESSION['require_password_change'] = true;
                        }

                        $loginFullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
                        $loginMajor = trim((string)($student['major'] ?? '')) ?: '-';
                        $loginTime = date('d/m/Y H:i:s');
                        $loginMsg = "🔐 มีการเข้าสู่ระบบ e-Portfolio\n"
                                  . "👤 นักศึกษา: {$loginFullName} ({$student['student_id']})\n"
                                  . "🎓 สาขา: {$loginMajor}\n"
                                  . "🌐 IP: {$ip}\n"
                                  . "⏰ เวลา: {$loginTime}";
                        digit_send_line_alert_safe($loginMsg, 'portfolio_login.php', $pdo);

                        header('Location: ' . $safe_redirect);
                        exit;
                    } else {
                        $attempts = record_failed_login($ip, $login_id);
                        $error = 'รหัสผ่านไม่ถูกต้อง (ผิดครั้งที่ ' . $attempts . '/5)';
                        if ($attempts >= LOGIN_MAX_FAILED_ATTEMPTS) {
                            $maskedLoginId = (strlen($login_digits) === 13 && function_exists('mask_cid')) ? mask_cid($login_digits) : $login_id;
                            $lockMsg = "🚨 แจ้งเตือนเข้าสู่ระบบ e-Portfolio ไม่สำเร็จ (ครบ {$attempts}/5 ครั้ง)\n"
                                     . "🪪 รหัสที่กรอก: {$maskedLoginId}\n"
                                     . "❌ สาเหตุ: รหัสผ่านไม่ถูกต้อง (ระบบระงับชั่วคราว 3 นาที)\n"
                                     . "🌐 IP: {$ip}\n"
                                     . "⏰ เวลา: " . date('d/m/Y H:i:s');
                            digit_send_line_alert_safe($lockMsg, 'portfolio_login.php', $pdo);
                        }
                    }
                } // End of Walk-in check 'else' block
            } else {
                $attempts = record_failed_login($ip, $login_id);
                $error = 'ไม่พบรหัสนักศึกษานี้ในระบบ (ผิดครั้งที่ ' . $attempts . '/5)';
                if ($attempts >= LOGIN_MAX_FAILED_ATTEMPTS) {
                    $maskedLoginId = (strlen($login_digits) === 13 && function_exists('mask_cid')) ? mask_cid($login_digits) : $login_id;
                    $lockMsg = "🚨 แจ้งเตือนเข้าสู่ระบบ e-Portfolio ไม่สำเร็จ (ครบ {$attempts}/5 ครั้ง)\n"
                             . "🪪 รหัสที่กรอก: {$maskedLoginId}\n"
                             . "❌ สาเหตุ: ไม่พบรหัสนักศึกษานี้ในระบบ (ระบบระงับชั่วคราว 3 นาที)\n"
                             . "🌐 IP: {$ip}\n"
                             . "⏰ เวลา: " . date('d/m/Y H:i:s');
                    digit_send_line_alert_safe($lockMsg, 'portfolio_login.php', $pdo);
                }
        }


        }
    } // End of Rate Limit 'else' block

    if ($error !== '') {
        digit_prg_redirect($loginSelfUrl, 'portfolio_login', [
            'error' => $error,
            'student_id' => $login_id
        ]);
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student e-Portfolio - DIGIT.CRRU</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/kasalongkham.css">
    <style>
        body { font-family: 'Prompt', sans-serif; }
        
        .custom-input {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        
        .custom-input:focus {
            background: #ffffff;
            border-color: #f97316; /* orange-500 */
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
        }

        /* Loading spinner */
        .spinner {
            border: 3px solid rgba(255,255,255,0.3);
            border-radius: 50%;
            border-top: 3px solid white;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
    </style>
</head>
<body class="min-h-screen bg-slate-50 lg:bg-white text-slate-800 flex flex-col">

    <div class="flex-1 flex flex-col lg:flex-row w-full">
        
                <!-- Left Side: Student Branding Banner -->
        <div class="hidden lg:flex lg:w-[45%] xl:w-[50%] relative overflow-hidden shadow-2xl z-10 flex-col justify-end p-12" 
             style="background-image: url('assets/images/bg-splash.jpg'); background-size: cover; background-position: center;">
             
             <!-- Overlay Gradient -->
             <div class="absolute inset-0 bg-gradient-to-t from-slate-900/95 via-slate-900/40 to-transparent"></div>
             <div class="absolute inset-0 bg-[#f15927]/10 mix-blend-overlay"></div>
             
             <!-- Content -->
             <div class="relative z-10 w-full max-w-xl mb-8">
                 <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 text-white text-[10px] font-bold tracking-widest uppercase mb-6 shadow-sm">
                     <i class="ph-fill ph-student text-[#f15927] text-sm"></i> Student Portal
                 </div>
                 
                 <h1 class="text-5xl xl:text-6xl font-black text-white leading-[1.15] tracking-tight mb-6 drop-shadow-lg">
                     e-Portfolio <br>
                     <span class="text-transparent bg-clip-text bg-gradient-to-r from-[#f15927] to-orange-400">Student</span> System.
                 </h1>
                 
                 <p class="text-lg text-slate-200 font-medium leading-relaxed max-w-md drop-shadow">
                     ระบบจัดการแฟ้มสะสมผลงานและกิจกรรมนักศึกษา คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                 </p>
                 
                 <!-- Users Stats -->
                 <div class="mt-10 flex items-center gap-4 bg-black/30 p-4 rounded-2xl backdrop-blur-md border border-white/10 w-max shadow-xl">
                     <div class="flex -space-x-3">
                         <div class="w-10 h-10 rounded-full border-2 border-slate-800 bg-slate-700 flex items-center justify-center text-white/60 shadow-md">
                             <i class="ph-fill ph-user"></i>
                         </div>
                         <div class="w-10 h-10 rounded-full border-2 border-slate-800 bg-slate-600 flex items-center justify-center text-white/60 shadow-md">
                             <i class="ph-fill ph-user-focus"></i>
                         </div>
                         <div class="w-10 h-10 rounded-full border-2 border-slate-800 bg-[#f15927] flex items-center justify-center text-white font-bold text-xs shadow-md">
                             +1k
                         </div>
                     </div>
                     <div class="flex flex-col">
                         <span class="text-sm font-bold text-white">นักศึกษาที่ใช้งาน</span>
                         <span class="text-xs font-medium text-slate-400">เข้าสู่ระบบเพื่อเก็บสะสมผลงาน</span>
                     </div>
                 </div>
             </div>

             <!-- Copyright text at bottom -->
             <div class="relative z-10 mt-8 text-white/50 text-[10px] font-bold tracking-[0.2em] uppercase">
                &copy; <?= date('Y') ?> DIGIT CRRU.
             </div>
        </div>

        <!-- Right Side: White Login Form & Branding -->
        <div class="flex-1 lg:w-[55%] xl:w-[50%] flex flex-col justify-center items-center bg-white p-6 sm:p-12 xl:px-20 relative overflow-y-auto">
            
            <div class="w-full max-w-[420px] mx-auto relative z-10 py-10">
                
                <!-- Combined Branding & Form Header -->
                <div class="mb-8 text-center lg:text-left">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[10px] font-bold tracking-widest text-orange-600 uppercase mb-6 border border-orange-100 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-orange-500 animate-pulse"></span>
                        Secure Portal
                    </div>
                    
                    <div class="flex flex-col lg:flex-row items-center lg:items-start gap-4 mb-5">
                        <div class="w-16 h-16 bg-gradient-to-br from-orange-500 to-orange-600 rounded-2xl flex items-center justify-center text-white shadow-lg shadow-orange-500/30 flex-shrink-0 transform -rotate-3 hover:rotate-0 transition-transform">
                            <i class="ph-bold ph-bank text-3xl"></i>
                        </div>
                        <div>
                            <h1 class="text-4xl font-black text-slate-900 tracking-tight leading-none mb-1">
                                DIGIT<span class="text-orange-500">.CRRU</span>
                            </h1>
                            <p class="text-[11px] font-bold text-slate-500 tracking-[0.2em] uppercase mt-2">
                                Activity System
                            </p>
                        </div>
                    </div>
                    
                    <p class="text-slate-500 font-medium text-sm leading-relaxed mb-6">
                        ระบบจัดการกิจกรรม คณะเทคโนโลยีดิจิทัล <br>มหาวิทยาลัยราชภัฏเชียงราย
                    </p>
                    
                    <hr class="border-slate-100">
                </div>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-2xl text-sm font-semibold mb-6 flex items-start gap-3 animate-[bounce_0.5s_ease-out]">
                        <i class="ph-fill ph-warning-circle text-lg mt-0.5 shrink-0"></i>
                        <p class="leading-snug"><?= htmlspecialchars($error) ?></p>
                    </div>
                <?php endif; ?>

                <form method="POST" action="" class="space-y-5" id="loginForm">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($safe_redirect, ENT_QUOTES, 'UTF-8') ?>">
                    
                    <!-- Username -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wider">รหัสนักศึกษา</label>
                        <div class="relative group">
                            <i class="ph-bold ph-user absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                            <input type="text" name="student_id" 
                                   value="<?= htmlspecialchars($oldStudentId, ENT_QUOTES, 'UTF-8') ?>"
                                   class="w-full h-14 pl-12 pr-4 rounded-2xl custom-input text-slate-900 font-semibold outline-none placeholder:text-slate-400 placeholder:font-normal" 
                                   placeholder="รหัสนักศึกษา" 
                                   required autofocus autocomplete="off">
                        </div>
                    </div>

                    <!-- Password -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2 uppercase tracking-wider">รหัสผ่าน (เริ่มต้นใช้: รหัสนักศึกษา)</label>
                        <div class="relative group">
                            <i class="ph-bold ph-lock-key absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                            <input type="password" name="password" id="passwordInput"
                                   class="w-full h-14 pl-12 pr-12 rounded-2xl custom-input text-slate-900 font-semibold outline-none placeholder:text-slate-400 placeholder:font-normal tracking-wide" 
                                   placeholder="••••••••••••" 
                                   required autocomplete="current-password">
                            <button type="button" id="togglePassword" 
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500 w-8 h-8 rounded-xl hover:bg-slate-100 flex items-center justify-center transition-all" 
                                    tabindex="-1">
                                <i class="ph-bold ph-eye text-lg" id="eyeIcon"></i>
                            </button>
                        </div>
                    </div>

                    
                    <!-- Remember Me -->
                    <div class="flex items-center pt-1 pb-1">
                        <input type="checkbox" id="remember_me" name="remember_me" class="w-4 h-4 text-orange-500 bg-slate-100 border-slate-300 rounded focus:ring-orange-500 focus:ring-2 cursor-pointer transition-all">
                        <label for="remember_me" class="ml-2 text-[13px] font-bold text-slate-600 cursor-pointer select-none">จดจำฉันไว้ในระบบ</label>
                    </div>

                    <!-- CAPTCHA -->
                    <div class="pt-2">
                        <label class="flex justify-between items-center mb-2">
                            <span class="block text-xs font-bold text-slate-700 uppercase tracking-wider">ยืนยันตัวตน</span>
                            <span class="text-[9px] text-orange-600 font-bold tracking-wider bg-orange-50 px-2 py-0.5 rounded-full border border-orange-100">ผลรวมเลขในภาพ</span>
                        </label>
                        
                        <div class="flex gap-3 w-full">
                            <div class="relative group flex-shrink-0">
                                <div class="w-44 h-14 bg-slate-50 rounded-2xl overflow-hidden border border-slate-200 shadow-inner flex items-center justify-center p-1">
                                    <img src="admin/captcha.php" id="captchaImage" alt="CAPTCHA" 
                                         class="w-full h-full object-fill rounded-xl cursor-pointer hover:opacity-80 transition-opacity mix-blend-multiply filter contrast-125" 
                                         title="คลิกเปลี่ยนรูป">
                                </div>
                                <button type="button" id="refreshCaptcha" 
                                        class="absolute -right-2 -top-2 w-7 h-7 bg-white text-orange-500 rounded-full border border-slate-200 flex items-center justify-center shadow-sm transition-transform hover:rotate-180 duration-500 hover:scale-110">
                                    <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                                </button>
                            </div>
                            
                            <div class="flex-1 relative group">
                                <i class="ph-bold ph-math-operations absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                                <input type="number" name="captcha" 
                                       class="w-full h-14 pl-11 pr-4 text-center text-xl font-black rounded-2xl custom-input text-slate-900 outline-none placeholder:text-slate-300 placeholder:font-normal placeholder:text-sm tracking-widest" 
                                       placeholder="กรอกผลลัพธ์..." 
                                       required autocomplete="off">
                            </div>
                        </div>
                    </div>
                    
                    <!-- Submit -->
                    <div class="pt-4 pb-2">
                        <button type="submit" id="submitBtn"
                                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-black py-4 rounded-2xl shadow-lg shadow-orange-500/25 transition-all transform hover:-translate-y-1 active:translate-y-0 active:scale-[0.98] flex items-center justify-center gap-2 overflow-hidden group">
                            <span id="btnText" class="tracking-wide text-[15px]">เข้าสู่ระบบ</span>
                            <i id="btnIcon" class="ph-bold ph-arrow-right text-lg transform group-hover:translate-x-1 transition-transform"></i>
                            <div id="btnSpinner" class="spinner hidden"></div>
                        </button>
                    </div>

                    <div class="flex justify-between items-center mt-6 w-full">
                        <a href="#" onclick="forgotPassword(); return false;" class="text-sm font-semibold text-orange-500 hover:text-orange-600 transition-colors">ลืมรหัสผ่าน?</a>
                        <a href="portfolio_register.php" class="text-sm font-bold text-orange-500 hover:text-orange-600 transition-colors">สมัครใช้งาน</a>
                    </div>

                </form>

                <?php
                require_once 'includes/quotes_data.php';
                $randomJoke = $RANDOM_QUOTES[array_rand($RANDOM_QUOTES)];
                ?>
                <div class="mt-8 pt-6 border-t border-slate-100 flex items-center justify-center lg:justify-start gap-2 text-[11px] text-slate-500 font-medium text-center lg:text-left">
                    <i class="ph-fill ph-coffee text-orange-400 text-sm"></i>
                    <span id="workJokeSpan" class="italic cursor-pointer hover:text-orange-600 transition-colors select-none line-clamp-1" title="<?= htmlspecialchars($randomJoke) ?>"><?= htmlspecialchars($randomJoke) ?></span>
                </div>
                
                <div class="mt-4 text-center lg:text-left">
                    <a href="./" class="inline-flex items-center justify-center gap-1.5 text-xs font-bold text-slate-400 hover:text-orange-500 transition-colors group">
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
                if (captchaImage) captchaImage.src = 'admin/captcha.php?t=' + new Date().getTime();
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
                loginForm.addEventListener('submit', function() {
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

    <!-- SweetAlert2 for Forgot Password with Identity Verification -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script>
        function forgotPassword() {
            Swal.fire({
                title: 'ยืนยันตัวตนเพื่อรีเซ็ตรหัสผ่าน',
                html: `
                <div class="text-left mt-2 space-y-3 font-sans">
                    <div class="bg-orange-50/80 border border-orange-200/80 p-3 rounded-2xl flex items-start gap-2.5 text-xs text-orange-800">
                        <i class="ph-fill ph-shield-check text-orange-600 text-lg shrink-0 mt-0.5"></i>
                        <div class="leading-relaxed">
                            <span class="font-bold text-orange-950 block">ระบบยืนยันตัวตนความปลอดภัย</span>
                            กรุณากรอกรหัสนักศึกษาและเลขบัตรประชาชน เพื่อยืนยันตัวตนเจ้าของบัญชีก่อนส่งคำขอ
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                            <i class="ph-bold ph-student text-orange-500"></i>
                            <span>รหัสนักศึกษา</span>
                            <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="reset_student_id" 
                            class="w-full h-11 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-slate-900 font-semibold text-sm outline-none transition-all placeholder:text-slate-400 placeholder:font-normal" 
                            placeholder="เช่น 671760026" maxlength="15" autocomplete="username">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <i class="ph-bold ph-identification-card text-emerald-600"></i>
                                <span>เลขบัตรประชาชน (13 หลัก) / รหัสแลกเปลี่ยน</span>
                                <span class="text-rose-500">*</span>
                            </span>
                            <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200">ยืนยันตัวตน</span>
                        </label>
                        <div class="relative">
                            <input type="password" id="reset_citizen_id" 
                                class="w-full h-11 pl-3.5 pr-10 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-slate-900 font-semibold text-sm outline-none transition-all placeholder:text-slate-400 placeholder:font-normal" 
                                placeholder="เลขบัตรประชาชน 13 หลัก หรือรหัสแลกเปลี่ยน" maxlength="32" autocomplete="off">
                            <button type="button" onclick="toggleResetCidVisibility()" 
                                class="absolute right-2 top-1/2 -translate-y-1/2 w-7 h-7 text-slate-400 hover:text-slate-600 flex items-center justify-center rounded-lg hover:bg-slate-200/50 transition-colors" title="แสดง/ซ่อนเลขบัตร">
                                <i class="ph-bold ph-eye text-base" id="toggleResetCidIcon"></i>
                            </button>
                        </div>
                        <p class="text-[11px] text-slate-400 mt-1">ใช้เพื่อตรวจสอบความถูกต้องกับฐานข้อมูลนักศึกษา</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1 flex items-center gap-1.5">
                            <i class="ph-bold ph-envelope text-blue-500"></i>
                            <span>อีเมลสำหรับรับลิงก์รีเซ็ตรหัสผ่าน</span>
                            <span class="text-rose-500">*</span>
                        </label>
                        <input type="email" id="reset_contact" 
                            class="w-full h-11 px-3.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-orange-500 focus:ring-2 focus:ring-orange-500/20 text-slate-900 font-semibold text-sm outline-none transition-all placeholder:text-slate-400 placeholder:font-normal" 
                            placeholder="เช่น student@crru.ac.th หรือ gmail" autocomplete="email">
                        <p class="text-[11px] text-slate-400 mt-1">สามารถใช้อีเมลใดก็ได้ที่ใช้งานได้จริง เพื่อรับลิงก์สำหรับตั้งรหัสผ่านใหม่</p>
                    </div>
                </div>
                `,
                confirmButtonText: '<i class="ph-bold ph-shield-check mr-1.5"></i> ยืนยันตัวตน & ส่งคำขอ',
                confirmButtonColor: '#f97316',
                showCancelButton: true,
                cancelButtonText: 'ยกเลิก',
                focusConfirm: false,
                customClass: {
                    popup: 'rounded-3xl p-6 sm:p-7 shadow-2xl border border-slate-100',
                    confirmButton: '!rounded-xl !px-5 !py-2.5 !font-semibold !text-sm !shadow-md !shadow-orange-500/20',
                    cancelButton: '!rounded-xl !px-5 !py-2.5 !font-semibold !text-sm !bg-slate-100 !text-slate-700 hover:!bg-slate-200'
                },
                didOpen: () => {
                    const sidInput = Swal.getPopup().querySelector('#reset_student_id');
                    if (sidInput) sidInput.focus();
                },
                preConfirm: () => {
                    const student_id = Swal.getPopup().querySelector('#reset_student_id').value.trim();
                    const citizen_id_raw = Swal.getPopup().querySelector('#reset_citizen_id').value.trim();
                    const contact_info = Swal.getPopup().querySelector('#reset_contact').value.trim();
                    
                    if (!student_id) {
                        Swal.showValidationMessage('กรุณากรอกรหัสนักศึกษา');
                        return false;
                    }
                    const compactDoc = citizen_id_raw.replace(/\s+/g, '');
                    let cleanCid = '';
                    if (/^[\d-]+$/.test(compactDoc)) {
                        cleanCid = compactDoc.replace(/\D/g, '');
                        if (cleanCid.length !== 13) {
                            Swal.showValidationMessage('กรุณากรอกเลขบัตรประชาชนให้ครบ 13 หลักเพื่อยืนยันตัวตน');
                            return false;
                        }
                    } else if (/^(?=.*[A-Za-z])[A-Za-z0-9][A-Za-z0-9\-\/]{3,31}$/.test(compactDoc)) {
                        cleanCid = compactDoc;
                    } else {
                        Swal.showValidationMessage('กรุณากรอกเลขบัตรประชาชน 13 หลัก หรือรหัสนักเรียนแลกเปลี่ยนให้ถูกต้อง');
                        return false;
                    }
                    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
                    if (!contact_info || !emailRegex.test(contact_info)) {
                        Swal.showValidationMessage('กรุณากรอกรูปแบบอีเมลให้ถูกต้องเพื่อรับลิงก์');
                        return false;
                    }
                    return { student_id, citizen_id: cleanCid, contact_info };
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    const { student_id, citizen_id, contact_info } = result.value;
                    Swal.fire({
                        title: 'กำลังตรวจสอบข้อมูลยืนยันตัวตน...',
                        html: '<p class="text-sm text-slate-500">ระบบกำลังตรวจสอบความถูกต้องกับฐานข้อมูลนักศึกษา กรุณารอสักครู่</p>',
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                            fetch('api/request_password_reset.php', {
                                method: 'POST',
                                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                                body: 'student_id=' + encodeURIComponent(student_id) + 
                                      '&citizen_id=' + encodeURIComponent(citizen_id) + 
                                      '&contact_info=' + encodeURIComponent(contact_info)
                            })
                            .then(r => r.json())
                            .then(data => {
                                if (data.success) {
                                    Swal.fire({
                                        icon: 'success',
                                        title: 'ยืนยันตัวตนสำเร็จ!',
                                        html: `<div class="text-slate-600 text-sm leading-relaxed mt-2">${data.message}</div>`,
                                        confirmButtonText: 'ตกลง',
                                        confirmButtonColor: '#f97316',
                                        customClass: { popup: 'rounded-3xl p-6 sm:p-7 shadow-2xl' }
                                    });
                                } else {
                                    Swal.fire({
                                        icon: 'error',
                                        title: 'การยืนยันตัวตนไม่สำเร็จ',
                                        html: `<div class="text-slate-600 text-sm leading-relaxed mt-2">${data.message}</div>`,
                                        confirmButtonText: 'ลองใหม่อีกครั้ง',
                                        confirmButtonColor: '#ef4444',
                                        customClass: { popup: 'rounded-3xl p-6 sm:p-7 shadow-2xl' }
                                    });
                                }
                            })
                            .catch(e => {
                                Swal.fire({
                                    icon: 'error',
                                    title: 'เกิดข้อผิดพลาด',
                                    text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง',
                                    confirmButtonText: 'ตกลง',
                                    confirmButtonColor: '#ef4444'
                                });
                            });
                        }
                    });
                }
            });
        }

        window.toggleResetCidVisibility = function() {
            const input = document.getElementById('reset_citizen_id');
            const icon = document.getElementById('toggleResetCidIcon');
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'ph-bold ph-eye-slash text-base';
            } else {
                input.type = 'password';
                icon.className = 'ph-bold ph-eye text-base';
            }
        };
    </script>
</body>
</html>

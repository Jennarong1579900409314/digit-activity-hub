<?php
/**
 * DIGIT - Admin Forgot Password (Request Reset Link via Email)
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 */
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

// Helper function to mask email address for display
function maskEmailAddress($email) {
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return 'อีเมลของคุณ';
    }
    list($user, $domain) = explode('@', $email);
    $len = strlen($user);
    if ($len <= 2) {
        $maskedUser = substr($user, 0, 1) . '*';
    } elseif ($len <= 4) {
        $maskedUser = substr($user, 0, 2) . '**';
    } else {
        $maskedUser = substr($user, 0, 2) . str_repeat('*', min(6, $len - 4)) . substr($user, -2);
    }
    return $maskedUser . '@' . $domain;
}

// Ensure admin_password_resets table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS admin_password_resets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            email VARCHAR(255) NOT NULL,
            token VARCHAR(64) NOT NULL UNIQUE,
            expires_at DATETIME NOT NULL,
            used_at DATETIME NULL,
            ip_address VARCHAR(45) NOT NULL,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_token (token),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (\Throwable $t) {
    error_log("Failed to ensure admin_password_resets table: " . $t->getMessage());
}

$forgotFlash = digit_prg_pull_flash('admin_forgot');
$error = $forgotFlash['error'] ?? null;
$success = $forgotFlash['success'] ?? null;
$ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "โทเค็นความปลอดภัยไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บและลองใหม่อีกครั้ง";
    } elseif (function_exists('check_api_rate_limit') && !check_api_rate_limit($ip, 'admin_forgot', 5)) {
        if (function_exists('record_security_event')) {
            record_security_event('ADMIN FORGOT RATE LIMIT', 'ส่งคำขอลืมรหัสผ่านแอดมินถี่เกินกำหนด (>5 ครั้ง/นาที)', 'high', 'LOCKED 429');
        }
        $error = "คุณส่งคำขอบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่อีกครั้ง";
    } else {
        // Verify CAPTCHA
        $captcha_input = trim($_POST['captcha'] ?? '');
        $expected_captcha = $_SESSION['captcha_sum'] ?? ($_SESSION['captcha_answer'] ?? null);
        
        if ($expected_captcha === null || (int)$captcha_input !== (int)$expected_captcha) {
            $error = "รหัสป้องกันสแปม (ผลรวมตัวเลข) ไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง";
        } else {
            // Clear CAPTCHA
            unset($_SESSION['captcha_sum'], $_SESSION['captcha_answer']);

            $identity = trim($_POST['identity'] ?? '');
            if (empty($identity)) {
                $error = "กรุณาระบุชื่อผู้ใช้งาน หรือ อีเมล";
            } else {
                try {
                    // Check user in database
                    $stmt = $pdo->prepare("SELECT id, username, email, fullname, role, status FROM users WHERE (username = ? OR (email IS NOT NULL AND email = ?)) LIMIT 1");
                    $stmt->execute([$identity, $identity]);
                    $user = $stmt->fetch(PDO::FETCH_ASSOC);

                    if (!$user) {
                        $success = "หากข้อมูลบัญชีและอีเมลถูกต้อง ระบบได้ส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ไปยังอีเมลที่ลงทะเบียนไว้แล้ว กรุณาตรวจสอบกล่องจดหมาย";
                    } elseif (isset($user['status']) && in_array(strtolower((string)$user['status']), ['inactive', 'suspended', 'disabled'], true)) {
                        $success = "หากข้อมูลบัญชีและอีเมลถูกต้อง ระบบได้ส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ไปยังอีเมลที่ลงทะเบียนไว้แล้ว กรุณาตรวจสอบกล่องจดหมาย";
                    } elseif (empty($user['email']) || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
                        $success = "หากข้อมูลบัญชีและอีเมลถูกต้อง ระบบได้ส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ไปยังอีเมลที่ลงทะเบียนไว้แล้ว กรุณาตรวจสอบกล่องจดหมาย";
                        
                        // Notify via LINE
                        try {
                            if (file_exists(__DIR__ . '/../config/line_notify.php')) {
                                require_once __DIR__ . '/../config/line_notify.php';
                                if (function_exists('sendLineAlert')) {
                                    $msg = "\n⚠️ มีการขอรีเซ็ตรหัสผ่านแอดมินแต่ไม่มีอีเมลในระบบ\n👤 ผู้ใช้: {$user['username']}\n🌐 IP: {$ip}\n⏰ เวลา: " . date('Y-m-d H:i:s');
                                    sendLineAlert($msg);
                                }
                            }
                        } catch (\Throwable $t) {}
                    } else {
                        $targetEmail = trim($user['email']);
                        $displayName = !empty($user['fullname']) ? $user['fullname'] : $user['username'];

                        // Check cooldown: prevent sending more than once every 60 seconds
                        $stmtCheck = $pdo->prepare("SELECT created_at FROM admin_password_resets WHERE user_id = ? AND used_at IS NULL AND created_at > DATE_SUB(NOW(), INTERVAL 1 MINUTE) ORDER BY id DESC LIMIT 1");
                        $stmtCheck->execute([$user['id']]);
                        if ($stmtCheck->fetch()) {
                            $error = "ระบบเพิ่งส่งลิงก์รีเซ็ตรหัสผ่านไปยังอีเมลของคุณเมื่อสักครู่ กรุณารออย่างน้อย 1 นาทีก่อนขอใหม่ หรือตรวจสอบกล่องจดหมายของคุณ";
                        } else {
                            // Generate token & expiry (15 mins)
                            $token = bin2hex(random_bytes(32));
                            $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

                            $stmtInsert = $pdo->prepare("INSERT INTO admin_password_resets (user_id, email, token, expires_at, ip_address) VALUES (?, ?, ?, ?, ?)");
                            $stmtInsert->execute([$user['id'], $targetEmail, $token, $expiresAt, $ip]);

                            $resetLink = "https://act.digit.crru.ac.th/admin/reset_password.php?token=" . urlencode($token);

                            // Send Email via PHPMailer
                            require_once __DIR__ . '/../includes/mail_helper.php';

                            $mailSent = false;
                            $mailErrorMsg = '';

                            try {
                                $nowFormatted = date('d/m/Y H:i');
                                $maskedEmail = maskEmailAddress($targetEmail);

                                $emailHtml = <<<HTML
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รีเซ็ตรหัสผ่านผู้ดูแลระบบ</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f8fafc; font-family: 'Prompt', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color: #334155; line-height: 1.6;">
    <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="background-color: #f8fafc; padding: 30px 15px;">
        <tr>
            <td align="center">
                <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="max-width: 580px; background-color: #ffffff; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 25px rgba(0,0,0,0.06); border: 1px solid #e2e8f0;">
                    <!-- Brand Header -->
                    <tr>
                        <td style="background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%); padding: 36px 30px; text-align: center; border-bottom: 4px solid #f15927;">
                            <h1 style="margin: 0; color: #ffffff; font-size: 26px; font-weight: 700; letter-spacing: -0.5px;">
                                DIGIT.<span style="color: #f15927;">CRRU</span>
                            </h1>
                            <p style="margin: 6px 0 0 0; color: #94a3b8; font-size: 13px; font-weight: 300; letter-spacing: 0.5px; text-transform: uppercase;">
                                Activity Management System &bull; Admin Portal
                            </p>
                        </td>
                    </tr>

                    <!-- Body Content -->
                    <tr>
                        <td style="padding: 36px 32px;">
                            <h2 style="margin: 0 0 16px 0; color: #0f172a; font-size: 20px; font-weight: 600;">
                                คำขอรีเซ็ตรหัสผ่านเข้าสู่ระบบผู้ดูแลระบบ
                            </h2>

                            <p style="margin: 0 0 16px 0; font-size: 15px; color: #475569;">
                                เรียนคุณ <strong>{$displayName}</strong>,
                            </p>

                            <p style="margin: 0 0 20px 0; font-size: 14px; color: #475569;">
                                ระบบได้รับคำร้องขอตั้งรหัสผ่านใหม่สำหรับบัญชีผู้ดูแลระบบ (Username: <strong style="color: #0f172a;">{$user['username']}</strong>) เมื่อเวลา {$nowFormatted} น. (IP: {$ip})
                            </p>

                            <div style="background-color: #fff7ed; border-left: 4px solid #f97316; padding: 14px 18px; border-radius: 8px; margin-bottom: 24px;">
                                <p style="margin: 0; font-size: 13px; color: #9a3412;">
                                    <strong>ข้อควรระวัง:</strong> ลิงก์นี้มีอายุการใช้งาน <strong>15 นาที</strong> นับจากเวลาที่ได้รับคำขอ และสามารถใช้งานได้เพียง 1 ครั้งเท่านั้น
                                </p>
                            </div>

                            <!-- CTA Button -->
                            <table role="presentation" border="0" cellpadding="0" cellspacing="0" width="100%" style="margin: 28px 0;">
                                <tr>
                                    <td align="center">
                                        <a href="{$resetLink}" target="_blank" rel="noopener noreferrer" style="display: inline-block; background-color: #f15927; color: #ffffff; text-decoration: none; font-size: 15px; font-weight: 600; padding: 14px 34px; border-radius: 12px; box-shadow: 0 4px 12px rgba(241, 89, 39, 0.35); letter-spacing: 0.3px;">
                                            ตั้งรหัสผ่านใหม่ &rarr;
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin: 24px 0 8px 0; font-size: 13px; color: #64748b;">
                                หากปุ่มด้านบนไม่ทำงาน สามารถคัดลอกลิงก์ด้านล่างไปวางในเบราว์เซอร์ได้โดยตรง:
                            </p>
                            <p style="margin: 0 0 24px 0; word-break: break-all; font-size: 12px; background: #f1f5f9; padding: 10px 14px; border-radius: 8px; color: #0f172a; font-family: monospace;">
                                {$resetLink}
                            </p>

                            <hr style="border: 0; border-top: 1px solid #e2e8f0; margin: 24px 0;">

                            <p style="margin: 0; font-size: 12px; color: #94a3b8; line-height: 1.5;">
                                * หากท่านไม่ได้เป็นผู้ทำรายการนี้ กรุณาละเว้นอีเมลฉบับนี้ หรือติดต่อผู้ดูแลระบบหลักทันที รหัสผ่านเดิมของท่านจะยังคงปลอดภัยและไม่มีการเปลี่ยนแปลงใดๆ
                            </p>
                        </td>
                    </tr>

                    <!-- Footer -->
                    <tr>
                        <td style="background-color: #f8fafc; padding: 20px 30px; text-align: center; border-top: 1px solid #e2e8f0;">
                            <p style="margin: 0; color: #94a3b8; font-size: 12px;">
                                &copy; 2026 Faculty of Digital Technology, Chiang Rai Rajabhat University.<br>
                                คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
HTML;

                                $altText = "เรียนคุณ {$displayName},\n\nระบบได้รับคำขอตั้งรหัสผ่านใหม่สำหรับบัญชีผู้ดูแลระบบ ({$user['username']})\nกรุณาคลิกลิงก์ด้านล่างเพื่อตั้งรหัสผ่านใหม่ (ลิงก์มีอายุ 15 นาที):\n\n{$resetLink}\n\nหากท่านไม่ได้เป็นผู้ทำรายการ กรุณาละเว้นอีเมลนี้";

                                digit_send_smtp_mail('DIGIT.CRRU Activity System', function ($mail) use ($targetEmail, $displayName, $emailHtml, $altText) {
                                    $mail->addAddress($targetEmail, $displayName);
                                    $mail->Subject = '=?UTF-8?B?' . base64_encode('ลิงก์รีเซ็ตรหัสผ่านผู้ดูแลระบบ (Admin) - DIGIT.CRRU') . '?=';
                                    $mail->isHTML(true);
                                    $mail->Body = $emailHtml;
                                    $mail->AltBody = $altText;
                                }, 8);
                                $mailSent = true;
                            } catch (\Throwable $mailEx) {
                                $mailErrorMsg = $mailEx->getMessage();
                                error_log("Admin reset password mail error: " . $mailErrorMsg);
                            }

                            // Send LINE Alert
                            try {
                                if (file_exists(__DIR__ . '/../config/line_notify.php')) {
                                    require_once __DIR__ . '/../config/line_notify.php';
                                    if (function_exists('sendLineAlert')) {
                                        $msg = "\n🔑 มีการขอรีเซ็ตรหัสผ่านแอดมิน\n👤 ผู้ใช้: {$user['username']}\n📧 อีเมล: " . maskEmailAddress($targetEmail) . "\n🌐 IP: {$ip}\n⏰ เวลา: " . date('Y-m-d H:i:s');
                                        sendLineAlert($msg);
                                    }
                                }
                            } catch (\Throwable $t) {}

                            if ($mailSent) {
                                $masked = maskEmailAddress($targetEmail);
                                $success = "ระบบได้จัดส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ไปยังอีเมล <strong>{$masked}</strong> เรียบร้อยแล้ว (ลิงก์มีอายุ 15 นาที กรุณาตรวจสอบในกล่องจดหมายหรือโฟลเดอร์ Junk/Spam)";
                            } else {
                                $error = "เกิดข้อผิดพลาดในการส่งอีเมล กรุณาลองใหม่อีกครั้ง หรือติดต่อผู้ดูแลระบบหลัก (" . htmlspecialchars($mailErrorMsg) . ")";
                            }
                        }
                    }
                } catch (\Throwable $dbEx) {
                    error_log("Forgot password DB error: " . $dbEx->getMessage());
                    $error = "เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล กรุณาลองใหม่อีกครั้ง";
                }
            }
        }
    }

    digit_prg_redirect('forgot_password.php', 'admin_forgot', [
        'error' => $error,
        'success' => $success
    ]);
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ลืมรหัสผ่านผู้ดูแลระบบ - DIGIT.CRRU</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasalongkham.css">
    <style>
        body { font-family: 'Prompt', sans-serif; }
        .custom-input {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: all 0.3s ease;
        }
        .custom-input:focus {
            background: #ffffff;
            border-color: #f97316;
            box-shadow: 0 0 0 4px rgba(249, 115, 22, 0.1);
        }
        .spinner {
            border: 3px solid rgba(255, 255, 255, 0.3);
            border-radius: 50%;
            border-top: 3px solid white;
            width: 20px;
            height: 20px;
            animation: spin 1s linear infinite;
        }
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
    </style>
</head>
<body class="min-h-screen bg-slate-50 lg:bg-white text-slate-800 flex flex-col">

    <div class="flex-1 flex flex-col lg:flex-row w-full">

        <!-- Left Side: Faculty Splash Image -->
        <div class="hidden lg:flex lg:w-[45%] xl:w-[50%] relative overflow-hidden shadow-[20px_0_40px_-15px_rgba(0,0,0,0.1)] z-10 flex-col justify-center px-12 xl:px-20"
            style="background-image: url('../assets/images/bg-splash.jpg'); background-size: cover; background-position: center;">

            <div class="absolute inset-0 bg-slate-900/50 mix-blend-multiply"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-slate-900/30 to-transparent"></div>

            <div class="relative z-20 text-white">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 mb-8 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-orange-400 animate-pulse"></span>
                    <span class="text-xs font-light tracking-[0.2em] uppercase text-white/90">Security Recovery</span>
                </div>

                <h1 class="text-5xl xl:text-7xl font-bold tracking-tight mb-2 text-white drop-shadow-md">
                    DIGIT.<span class="font-light text-[#f15927]">CRRU</span>
                </h1>

                <p class="text-2xl xl:text-3xl font-light text-white/80 tracking-wide drop-shadow-sm">
                    Activity System
                </p>

                <div class="mt-12 w-16 h-1 bg-gradient-to-r from-[#f15927] to-orange-400 rounded-full"></div>
            </div>

            <div class="absolute bottom-8 left-12 xl:left-20 z-20">
                <p class="text-white/60 font-light text-sm tracking-wider">&copy; <?= date('Y') ?> Faculty of Digital Technology</p>
            </div>
        </div>

        <!-- Right Side: Request Reset Form -->
        <div class="flex-1 lg:w-[55%] xl:w-[50%] flex flex-col justify-center items-center bg-white p-6 sm:p-12 xl:px-20 relative overflow-y-auto">

            <div class="w-full max-w-[440px] mx-auto relative z-10 py-10">

                <!-- Header -->
                <div class="mb-8 text-center lg:text-left">
                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-orange-50 border border-orange-100 text-orange-600 mb-4 shadow-sm">
                        <i class="ph-bold ph-key text-2xl"></i>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mb-2">ลืมรหัสผ่าน?</h2>
                    <p class="text-slate-500 font-light text-sm leading-relaxed">
                        ระบุชื่อผู้ใช้งาน หรือ อีเมลที่ลงทะเบียนไว้ในระบบ<br>ระบบจะจัดส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ไปยังอีเมลของคุณ
                    </p>
                    <hr class="border-slate-100 mt-6">
                </div>

                <?php if ($success): ?>
                    <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-5 rounded-2xl text-sm font-light mb-6 flex items-start gap-3 shadow-sm">
                        <i class="ph-fill ph-check-circle text-2xl mt-0.5 shrink-0 text-emerald-600"></i>
                        <div class="leading-relaxed">
                            <p class="font-medium text-emerald-900 mb-1">ส่งลิงก์สำเร็จแล้ว!</p>
                            <p><?= $success ?></p>
                            <div class="mt-4 pt-3 border-t border-emerald-200/60 flex items-center gap-2">
                                <a href="login.php" class="inline-flex items-center gap-1.5 text-xs font-medium text-emerald-700 hover:text-emerald-900 underline">
                                    <i class="ph-bold ph-arrow-left"></i>
                                    <span>กลับสู่หน้าเข้าสู่ระบบ</span>
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-2xl text-sm font-light mb-6 flex items-start gap-3 animate-[bounce_0.5s_ease-out]">
                        <i class="ph-fill ph-warning-circle text-lg mt-0.5 shrink-0"></i>
                        <p class="leading-snug"><?= htmlspecialchars($error) ?></p>
                    </div>
                <?php endif; ?>

                <?php if (!$success): ?>
                    <form method="POST" action="" class="space-y-5" id="forgotForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                        <!-- Username or Email -->
                        <div>
                            <label class="block text-xs font-light text-slate-700 mb-2 uppercase tracking-wider">
                                ชื่อผู้ใช้งาน หรือ อีเมล (Username / Email)
                            </label>
                            <div class="relative group">
                                <i class="ph-bold ph-user-focus absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                                <input type="text" name="identity" required autofocus autocomplete="username"
                                    value="<?= htmlspecialchars($_POST['identity'] ?? '') ?>"
                                    class="w-full h-14 pl-12 pr-4 rounded-2xl custom-input text-slate-900 font-light outline-none placeholder:text-slate-400 placeholder:font-normal"
                                    placeholder="เช่น admin_01 หรือ email@crru.ac.th">
                            </div>
                        </div>

                        <!-- CAPTCHA -->
                        <div class="pt-2">
                            <label class="flex justify-between items-center mb-2">
                                <span class="block text-xs font-light text-slate-700 uppercase tracking-wider">ยืนยันตัวตน</span>
                                <span class="text-[9px] text-orange-600 font-light tracking-wider bg-orange-50 px-2 py-0.5 rounded-full border border-orange-100">ผลรวมเลขในภาพ</span>
                            </label>

                            <div class="flex gap-3 w-full">
                                <div class="relative group flex-shrink-0">
                                    <div class="w-44 h-14 bg-slate-50 rounded-2xl overflow-hidden border border-slate-200 shadow-inner flex items-center justify-center p-1">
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
                                    <i class="ph-bold ph-math-operations absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                                    <input type="number" name="captcha" required autocomplete="off"
                                        class="w-full h-14 pl-11 pr-4 text-center text-xl font-light rounded-2xl custom-input text-slate-900 outline-none placeholder:text-slate-300 placeholder:font-normal placeholder:text-sm tracking-widest"
                                        placeholder="กรอกผลลัพธ์...">
                                </div>
                            </div>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-4 pb-2">
                            <button type="submit" id="submitBtn"
                                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-light py-4 rounded-2xl shadow-lg shadow-orange-500/25 transition-all transform hover:-translate-y-1 active:translate-y-0 active:scale-[0.98] flex items-center justify-center gap-2 overflow-hidden group">
                                <span id="btnText" class="tracking-wide text-[15px]">ส่งลิงก์รีเซ็ตรหัสผ่าน</span>
                                <i id="btnIcon" class="ph-bold ph-paper-plane-tilt text-lg transform group-hover:translate-x-1 transition-transform"></i>
                                <div id="btnSpinner" class="spinner hidden"></div>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Back to Login Link -->
                <div class="mt-8 pt-6 border-t border-slate-100 text-center lg:text-left flex items-center justify-between">
                    <a href="login.php" class="inline-flex items-center gap-1.5 text-xs font-light text-slate-500 hover:text-orange-500 transition-colors group">
                        <i class="ph-bold ph-arrow-left transition-transform group-hover:-translate-x-1"></i>
                        <span>กลับสู่หน้าเข้าสู่ระบบ (Login)</span>
                    </a>

                    <a href="../" class="inline-flex items-center gap-1.5 text-xs font-light text-slate-400 hover:text-slate-600 transition-colors">
                        <i class="ph-bold ph-house text-xs"></i>
                        <span>หน้าหลัก</span>
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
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

            // Form Submit Loading State
            const forgotForm = document.getElementById('forgotForm');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');
            const btnSpinner = document.getElementById('btnSpinner');

            if (forgotForm && submitBtn) {
                forgotForm.addEventListener('submit', () => {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                    if (btnText) btnText.textContent = 'กำลังส่งข้อมูล...';
                    if (btnIcon) btnIcon.classList.add('hidden');
                    if (btnSpinner) btnSpinner.classList.remove('hidden');
                });
            }
        });
    </script>
</body>
</html>

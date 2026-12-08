<?php
/**
 * DIGIT - Admin Reset Password (Submit New Password)
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 */
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

$resetFlash = digit_prg_pull_flash('admin_reset_pwd');
$token = trim($_GET['token'] ?? '');
$error = $resetFlash['error'] ?? null;
$success = null;
$tokenValid = false;
$resetRecord = null;
$ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

if (empty($token)) {
    $error = "ไม่พบโทเค็นสำหรับการตั้งรหัสผ่านใหม่";
} else {
    try {
        // Find reset request
        $stmt = $pdo->prepare("
            SELECT r.*, u.id AS uid, u.username, u.fullname, u.email AS user_email 
            FROM admin_password_resets r
            JOIN users u ON r.user_id = u.id
            WHERE r.token = ? AND r.used_at IS NULL
            LIMIT 1
        ");
        $stmt->execute([$token]);
        $resetRecord = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$resetRecord) {
            $error = "ลิงก์สำหรับตั้งรหัสผ่านใหม่นี้ไม่ถูกต้อง หรือถูกใช้งานไปแล้ว";
        } elseif (strtotime($resetRecord['expires_at']) < time()) {
            $error = "ลิงก์นี้หมดอายุการใช้งานแล้ว (มีอายุ 15 นาที) กรุณาทำรายการขอรีเซ็ตรหัสผ่านใหม่อีกครั้ง";
        } else {
            $tokenValid = true;
        }
    } catch (\Throwable $e) {
        error_log("Reset password token check error: " . $e->getMessage());
        $error = "เกิดข้อผิดพลาดในการตรวจสอบข้อมูล กรุณาลองใหม่อีกครั้ง";
    }
}

// Handle Form Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $tokenValid && $resetRecord) {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "โทเค็นความปลอดภัยไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บและลองใหม่อีกครั้ง";
    } else {
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($newPass === '' || $confirmPass === '') {
            $error = "กรุณากรอกรหัสผ่านใหม่และยืนยันรหัสผ่านให้ครบถ้วน";
        } elseif (mb_strlen($newPass) < 8) {
            $error = "รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร";
        } elseif ($newPass !== $confirmPass) {
            $error = "รหัสผ่านใหม่และรหัสผ่านยืนยันไม่ตรงกัน";
        } else {
            try {
                $pdo->beginTransaction();

                // 1. Update user password
                $hashed = password_hash($newPass, PASSWORD_DEFAULT);
                $stmtUpdate = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0, password_changed_at = NOW(), updated_at = NOW() WHERE id = ?");
                $stmtUpdate->execute([$hashed, $resetRecord['uid']]);

                // 2. Mark this token as used
                $stmtMark = $pdo->prepare("UPDATE admin_password_resets SET used_at = NOW() WHERE id = ?");
                $stmtMark->execute([$resetRecord['id']]);

                // 3. Invalidate any other pending tokens for this user
                $stmtClean = $pdo->prepare("UPDATE admin_password_resets SET used_at = NOW() WHERE user_id = ? AND used_at IS NULL AND id != ?");
                $stmtClean->execute([$resetRecord['uid'], $resetRecord['id']]);

                $pdo->commit();

                // Send LINE Alert
                try {
                    if (file_exists(__DIR__ . '/../config/line_notify.php')) {
                        require_once __DIR__ . '/../config/line_notify.php';
                        if (function_exists('sendLineAlert')) {
                            $msg = "\n✅ แอดมินตั้งรหัสผ่านใหม่สำเร็จ\n👤 ผู้ใช้: {$resetRecord['username']}\n🌐 IP: {$ip}\n⏰ เวลา: " . date('Y-m-d H:i:s');
                            sendLineAlert($msg);
                        }
                    }
                } catch (\Throwable $t) {}

                // Send confirmation email to user
                try {
                    $confirmEmail = !empty($resetRecord['user_email']) ? $resetRecord['user_email'] : $resetRecord['email'];
                    if (!empty($confirmEmail) && filter_var($confirmEmail, FILTER_VALIDATE_EMAIL)) {
                        require_once __DIR__ . '/../includes/mail_helper.php';

                        $nowTime = date('d/m/Y H:i:s');
                        $displayName = !empty($resetRecord['fullname']) ? $resetRecord['fullname'] : $resetRecord['username'];

                        $confirmBody = <<<HTML
<!DOCTYPE html>
<html lang="th">
<body style="margin: 0; padding: 25px; background-color: #f8fafc; font-family: 'Prompt', sans-serif; color: #334155;">
    <div style="max-width: 540px; margin: 0 auto; background: #ffffff; border-radius: 16px; padding: 30px; border: 1px solid #e2e8f0;">
        <h2 style="color: #059669; margin-top: 0;">เปลี่ยนรหัสผ่านสำเร็จ</h2>
        <p>เรียนคุณ <strong>{$displayName}</strong>,</p>
        <p>รหัสผ่านสำหรับเข้าสู่ระบบผู้ดูแลระบบ (Username: <strong>{$resetRecord['username']}</strong>) ได้รับการเปลี่ยนแปลงใหม่เรียบร้อยแล้ว เมื่อวันที่ {$nowTime} น. (IP: {$ip})</p>
        <p style="color: #64748b; font-size: 13px;">หากคุณไม่ได้เป็นผู้ทำรายการนี้ โปรดติดต่อผู้ดูแลระบบหลักทันที</p>
    </div>
</body>
</html>
HTML;
                        digit_send_smtp_mail('DIGIT.CRRU Activity System', function ($mail) use ($confirmEmail, $confirmBody) {
                            $mail->addAddress($confirmEmail);
                            $mail->Subject = '=?UTF-8?B?' . base64_encode('แจ้งเตือน: บัญชีผู้ดูแลระบบได้เปลี่ยนรหัสผ่านใหม่สำเร็จ - DIGIT.CRRU') . '?=';
                            $mail->isHTML(true);
                            $mail->Body = $confirmBody;
                        }, 8);
                    }
                } catch (\Throwable $mEx) {
                    error_log("Confirmation mail error: " . $mEx->getMessage());
                }

                // Redirect to login with success flag
                header("Location: login.php?reset_success=1");
                exit;

            } catch (\Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                error_log("Password update error: " . $e->getMessage());
                $error = "เกิดข้อผิดพลาดในการบันทึกรหัสผ่านใหม่ กรุณาลองใหม่อีกครั้ง";
            }
        }
    }

    if ($error !== null) {
        digit_prg_redirect('reset_password.php?token=' . urlencode($token), 'admin_reset_pwd', [
            'error' => $error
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
    <title>ตั้งรหัสผ่านใหม่ - DIGIT.CRRU</title>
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

        <!-- Left Side: Banner -->
        <div class="hidden lg:flex lg:w-[45%] xl:w-[50%] relative overflow-hidden shadow-[20px_0_40px_-15px_rgba(0,0,0,0.1)] z-10 flex-col justify-center px-12 xl:px-20"
            style="background-image: url('../assets/images/bg-splash.jpg'); background-size: cover; background-position: center;">

            <div class="absolute inset-0 bg-slate-900/50 mix-blend-multiply"></div>
            <div class="absolute inset-0 bg-gradient-to-t from-slate-900/90 via-slate-900/30 to-transparent"></div>

            <div class="relative z-20 text-white">
                <div class="inline-flex items-center gap-2 px-4 py-1.5 rounded-full bg-white/10 backdrop-blur-md border border-white/20 mb-8 shadow-sm">
                    <span class="w-2 h-2 rounded-full bg-orange-400 animate-pulse"></span>
                    <span class="text-xs font-light tracking-[0.2em] uppercase text-white/90">Reset Password</span>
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

        <!-- Right Side: Reset Password Form -->
        <div class="flex-1 lg:w-[55%] xl:w-[50%] flex flex-col justify-center items-center bg-white p-6 sm:p-12 xl:px-20 relative overflow-y-auto">

            <div class="w-full max-w-[440px] mx-auto relative z-10 py-10">

                <div class="mb-8 text-center lg:text-left">
                    <div class="inline-flex items-center justify-center w-14 h-14 rounded-2xl bg-orange-50 border border-orange-100 text-orange-600 mb-4 shadow-sm">
                        <i class="ph-bold ph-lock-key text-2xl"></i>
                    </div>
                    <h2 class="text-2xl sm:text-3xl font-bold text-slate-900 tracking-tight mb-2">ตั้งรหัสผ่านใหม่</h2>
                    <p class="text-slate-500 font-light text-sm leading-relaxed">
                        กำหนดรหัสผ่านใหม่สำหรับเข้าสู่ระบบผู้ดูแลระบบ (Admin)
                    </p>
                    <hr class="border-slate-100 mt-6">
                </div>

                <?php if ($error): ?>
                    <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-2xl text-sm font-light mb-6 flex items-start gap-3">
                        <i class="ph-fill ph-warning-circle text-lg mt-0.5 shrink-0"></i>
                        <p class="leading-snug"><?= htmlspecialchars($error) ?></p>
                    </div>
                    <?php if (!$tokenValid): ?>
                        <div class="text-center lg:text-left pt-2">
                            <a href="forgot_password.php"
                                class="inline-flex items-center justify-center gap-2 px-5 py-3 rounded-xl bg-orange-500 hover:bg-orange-600 text-white text-sm font-light shadow-md transition-all">
                                <i class="ph-bold ph-arrow-counter-clockwise"></i>
                                <span>ขอรับลิงก์รีเซ็ตรหัสผ่านใหม่</span>
                            </a>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>

                <?php if ($tokenValid && $resetRecord): ?>
                    <!-- Account Info Badge -->
                    <div class="bg-slate-50 border border-slate-200/80 rounded-2xl p-4 mb-6 flex items-center gap-3">
                        <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center font-bold text-base">
                            <?= strtoupper(substr($resetRecord['username'], 0, 1)) ?>
                        </div>
                        <div class="text-left leading-tight">
                            <p class="text-xs text-slate-400 font-light">บัญชีผู้ดูแลระบบ</p>
                            <p class="text-sm font-medium text-slate-800">
                                <?= htmlspecialchars($resetRecord['username']) ?>
                                <?php if (!empty($resetRecord['fullname'])): ?>
                                    <span class="text-slate-500 font-light text-xs">(<?= htmlspecialchars($resetRecord['fullname']) ?>)</span>
                                <?php endif; ?>
                            </p>
                        </div>
                    </div>

                    <form method="POST" action="" class="space-y-5" id="resetForm">
                        <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

                        <!-- New Password -->
                        <div>
                            <label class="block text-xs font-light text-slate-700 mb-2 uppercase tracking-wider">
                                รหัสผ่านใหม่ (New Password)
                            </label>
                            <div class="relative group">
                                <i class="ph-bold ph-lock-key absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                                <input type="password" name="new_password" id="newPassword" required minlength="8" autocomplete="new-password" autofocus
                                    class="w-full h-14 pl-12 pr-12 rounded-2xl custom-input text-slate-900 font-light outline-none placeholder:text-slate-400 placeholder:font-normal tracking-wide"
                                    placeholder="อย่างน้อย 8 ตัวอักษร">
                                <button type="button" id="toggleNewPass"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500 w-8 h-8 rounded-xl hover:bg-slate-100 flex items-center justify-center transition-all"
                                    tabindex="-1">
                                    <i class="ph-bold ph-eye text-lg" id="eyeIconNew"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Confirm New Password -->
                        <div>
                            <label class="block text-xs font-light text-slate-700 mb-2 uppercase tracking-wider">
                                ยืนยันรหัสผ่านใหม่ (Confirm Password)
                            </label>
                            <div class="relative group">
                                <i class="ph-bold ph-lock-key absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                                <input type="password" name="confirm_password" id="confirmPassword" required minlength="8" autocomplete="new-password"
                                    class="w-full h-14 pl-12 pr-12 rounded-2xl custom-input text-slate-900 font-light outline-none placeholder:text-slate-400 placeholder:font-normal tracking-wide"
                                    placeholder="กรอกรหัสผ่านใหม่อีกครั้ง">
                                <button type="button" id="toggleConfirmPass"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-orange-500 w-8 h-8 rounded-xl hover:bg-slate-100 flex items-center justify-center transition-all"
                                    tabindex="-1">
                                    <i class="ph-bold ph-eye text-lg" id="eyeIconConfirm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Password Rule Hint -->
                        <div class="text-[12px] text-slate-500 font-light flex items-center gap-1.5 pt-1">
                            <i class="ph-bold ph-shield-check text-emerald-500 text-sm"></i>
                            <span>รหัสผ่านต้องมีความยาวอย่างน้อย 8 ตัวอักษร</span>
                        </div>

                        <!-- Submit Button -->
                        <div class="pt-3 pb-2">
                            <button type="submit" id="submitBtn"
                                class="w-full bg-orange-500 hover:bg-orange-600 text-white font-light py-4 rounded-2xl shadow-lg shadow-orange-500/25 transition-all transform hover:-translate-y-1 active:translate-y-0 active:scale-[0.98] flex items-center justify-center gap-2 overflow-hidden group">
                                <span id="btnText" class="tracking-wide text-[15px]">บันทึกรหัสผ่านใหม่</span>
                                <i id="btnIcon" class="ph-bold ph-check text-lg transform group-hover:scale-110 transition-transform"></i>
                                <div id="btnSpinner" class="spinner hidden"></div>
                            </button>
                        </div>
                    </form>
                <?php endif; ?>

                <!-- Bottom Back link -->
                <div class="mt-8 pt-6 border-t border-slate-100 text-center lg:text-left flex items-center justify-between">
                    <a href="login.php" class="inline-flex items-center gap-1.5 text-xs font-light text-slate-500 hover:text-orange-500 transition-colors group">
                        <i class="ph-bold ph-arrow-left transition-transform group-hover:-translate-x-1"></i>
                        <span>กลับสู่หน้าเข้าสู่ระบบ (Login)</span>
                    </a>
                </div>

            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const setupToggle = (btnId, inputId, iconId) => {
                const btn = document.getElementById(btnId);
                const input = document.getElementById(inputId);
                const icon = document.getElementById(iconId);
                if (btn && input && icon) {
                    btn.addEventListener('click', () => {
                        const isPass = input.type === 'password';
                        input.type = isPass ? 'text' : 'password';
                        icon.className = isPass ? 'ph-bold ph-eye-slash text-lg text-orange-500' : 'ph-bold ph-eye text-lg';
                    });
                }
            };

            setupToggle('toggleNewPass', 'newPassword', 'eyeIconNew');
            setupToggle('toggleConfirmPass', 'confirmPassword', 'eyeIconConfirm');

            const resetForm = document.getElementById('resetForm');
            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const btnIcon = document.getElementById('btnIcon');
            const btnSpinner = document.getElementById('btnSpinner');

            if (resetForm && submitBtn) {
                resetForm.addEventListener('submit', () => {
                    submitBtn.disabled = true;
                    submitBtn.classList.add('opacity-80', 'cursor-not-allowed');
                    if (btnText) btnText.textContent = 'กำลังบันทึก...';
                    if (btnIcon) btnIcon.classList.add('hidden');
                    if (btnSpinner) btnSpinner.classList.remove('hidden');
                });
            }
        });
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';

$prgFlash = digit_prg_pull_flash('student_reset_pwd');
$token = trim((string)($_GET['token'] ?? ''));
$error = (string)($prgFlash['error'] ?? '');
$success = (string)($prgFlash['success'] ?? '');
$student_id = '';
$request_id = 0;
$contact_email = '';

if ($success !== '') {
    // Password reset already succeeded on previous POST; preserve completion banner cleanly on GET
} elseif (empty($token)) {
    $error = "ไม่พบลิงก์รีเซ็ตรหัสผ่าน";
} else {
    // Validate token
    $stmt = $pdo->prepare("SELECT * FROM password_reset_requests WHERE token = ? AND status = 'pending' LIMIT 1");
    $stmt->execute([$token]);
    $req = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$req) {
        $error = "ลิงก์นี้ไม่ถูกต้อง หรือถูกใช้งานไปแล้ว";
    } else {
        // Check expiration
        $expires = strtotime($req['expires_at']);
        if (time() > $expires) {
            $error = "ลิงก์นี้หมดอายุแล้ว กรุณาทำรายการขอรีเซ็ตรหัสผ่านใหม่";
        } else {
            $student_id = $req['student_id'];
            $request_id = (int)$req['id'];
            $contact_email = trim((string)($req['contact_info'] ?? ''));
        }
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($error)) {
        $csrf_token = $_POST['csrf_token'] ?? '';
        $new_password = $_POST['new_password'] ?? '';
        $confirm_password = $_POST['confirm_password'] ?? '';

        if (!verify_csrf_token($csrf_token)) {
            $error = "พบข้อผิดพลาดด้านความปลอดภัย (CSRF Token ไม่ถูกต้อง) กรุณารีเฟรชหน้าเว็บแล้วลองใหม่";
        } elseif (empty($new_password) || empty($confirm_password)) {
            $error = "กรุณากรอกรหัสผ่านให้ครบถ้วน";
        } elseif ($new_password !== $confirm_password) {
            $error = "รหัสผ่านไม่ตรงกัน";
        } elseif (strlen($new_password) < 6) {
            $error = "รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร";
        } else {
            try {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?")->execute([$hashed_password, $student_id]);

                // Auto-save verified email if student record currently has no email and email isn't used by someone else
                if (filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
                    try {
                        $stmtEmailCheck = $pdo->prepare("SELECT id FROM students WHERE LOWER(TRIM(email)) = LOWER(?) AND student_id <> ? AND is_deleted = 0 LIMIT 1");
                        $stmtEmailCheck->execute([$contact_email, $student_id]);
                        if (!$stmtEmailCheck->fetch()) {
                            $pdo->prepare("UPDATE students SET email = ? WHERE student_id = ? AND (email IS NULL OR TRIM(email) = '')")->execute([$contact_email, $student_id]);
                        }
                    } catch (Exception $e) {}
                }

                // Sync password to alumni table if student also has an alumni profile
                try {
                    $pdo->prepare("UPDATE alumni SET password_hash = ? WHERE student_id = ?")->execute([$hashed_password, $student_id]);
                } catch (Exception $e) {}

                // Mark reset request as resolved
                $pdo->prepare("UPDATE password_reset_requests SET status = 'resolved', resolved_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$request_id]);

                $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
                // Clear any login or password-reset rate limit lockouts for this IP and student
                if (function_exists('reset_login_attempts')) {
                    reset_login_attempts($ip);
                    reset_login_attempts('pwd_reset_ip_' . $ip);
                    reset_login_attempts('pwd_reset_sid_' . preg_replace('/[^A-Za-z0-9_-]/', '', $student_id));
                }

                $resetDoneMsg = "✅ นักศึกษาตั้งรหัสผ่านใหม่สำเร็จ (ผ่านลิงก์อีเมล)\n"
                              . "👤 รหัสนักศึกษา: {$student_id}\n"
                              . "📧 อีเมลรับลิงก์: " . ($contact_email !== '' ? $contact_email : '-') . "\n"
                              . "🌐 IP: {$ip}\n"
                              . "⏰ เวลา: " . date('d/m/Y H:i:s');
                digit_send_line_alert_safe($resetDoneMsg, 'reset_password.php', $pdo);
                
                $success = "เปลี่ยนรหัสผ่านเรียบร้อยแล้ว คุณสามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้ทันที";
            } catch (Exception $e) {
                $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage();
            }
        }
    }

    $redirUrl = $token !== '' ? ('reset_password.php?token=' . urlencode($token)) : 'reset_password.php';
    digit_prg_redirect($redirUrl, 'student_reset_pwd', [
        'error' => $error,
        'success' => $success
    ]);
}

$csrfToken = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งรหัสผ่านใหม่ | DIGIT.CRRU</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style> body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; } </style>
</head>
<body class="flex items-center justify-center min-h-screen p-4">
    <div class="bg-white rounded-3xl shadow-xl w-full max-w-md p-6 sm:p-8 border border-slate-100 relative overflow-hidden">
        <!-- Decoration -->
        <div class="absolute -top-16 -right-16 w-32 h-32 bg-[#f15927]/10 rounded-full blur-2xl"></div>
        <div class="absolute -bottom-16 -left-16 w-32 h-32 bg-[#333333]/10 rounded-full blur-2xl"></div>

        <div class="relative z-10">
            <div class="text-center mb-8">
                <div style="background: linear-gradient(to top right, #f15927, #d94a1d) !important; color: white !important;" class="w-16 h-16 rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-lg shadow-[#f15927]/30">
                    <i class="ph-fill ph-lock-key text-3xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-slate-800">ตั้งรหัสผ่านใหม่</h2>
                <?php if ($student_id && !$success): ?>
                    <p class="text-slate-500 mt-2 text-sm">สำหรับรหัสนักศึกษา: <span class="font-bold text-[#f15927]"><?= htmlspecialchars($student_id) ?></span></p>
                <?php endif; ?>
            </div>

            <?php if ($error): ?>
                <div class="bg-red-50 border border-red-200 text-red-600 px-4 py-3 rounded-xl text-sm mb-6 flex gap-2 items-start">
                    <i class="ph-fill ph-warning-circle text-lg mt-0.5 shrink-0"></i>
                    <p><?= htmlspecialchars($error) ?></p>
                </div>
                <div class="text-center">
                    <a href="portfolio_login.php" class="text-[#f15927] hover:underline font-semibold text-sm transition-colors inline-flex items-center gap-1.5">
                        <i class="ph-bold ph-arrow-left"></i>
                        <span>กลับไปหน้าเข้าสู่ระบบ</span>
                    </a>
                </div>
            <?php elseif ($success): ?>
                <script>
                    document.addEventListener('DOMContentLoaded', function() {
                        Swal.fire({
                            icon: 'success',
                            title: 'เปลี่ยนรหัสผ่านสำเร็จ!',
                            text: 'คุณสามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้ทันที',
                            confirmButtonText: 'ไปหน้าเข้าสู่ระบบ',
                            confirmButtonColor: '#f15927',
                            allowOutsideClick: false
                        }).then(() => {
                            window.location.href = 'portfolio_login.php';
                        });
                    });
                </script>
            <?php else: ?>
                <form method="POST" action="?token=<?= htmlspecialchars($token) ?>" class="space-y-5">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken) ?>">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">รหัสผ่านใหม่</label>
                        <div class="relative">
                            <input type="password" id="new_password" name="new_password" required minlength="6" class="w-full pl-10 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-1 focus:ring-[#f15927] transition-colors text-sm" placeholder="อย่างน้อย 6 ตัวอักษร">
                            <i class="ph-bold ph-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                            <button type="button" onclick="togglePassword('new_password', 'eye_icon_1')" class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/50 rounded-lg focus:outline-none transition-all">
                                <i id="eye_icon_1" class="ph-bold ph-eye text-xl"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">ยืนยันรหัสผ่านใหม่</label>
                        <div class="relative">
                            <input type="password" id="confirm_password" name="confirm_password" required minlength="6" class="w-full pl-10 pr-12 py-3 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-1 focus:ring-[#f15927] transition-colors text-sm" placeholder="กรอกรหัสผ่านอีกครั้ง">
                            <i class="ph-bold ph-check-circle absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                            <button type="button" onclick="togglePassword('confirm_password', 'eye_icon_2')" class="absolute right-2 top-1/2 -translate-y-1/2 w-10 h-10 flex items-center justify-center text-slate-400 hover:text-slate-700 hover:bg-slate-200/50 rounded-lg focus:outline-none transition-all">
                                <i id="eye_icon_2" class="ph-bold ph-eye text-xl"></i>
                            </button>
                        </div>
                    </div>
                    <button type="submit" style="background: linear-gradient(to right, #f15927, #d94a1d) !important; color: white !important;" class="w-full py-3 font-bold rounded-xl hover:shadow-lg hover:shadow-[#f15927]/30 transition-all mt-8 text-base sm:text-lg">
                        เปลี่ยนรหัสผ่าน
                    </button>
                </form>
                <script>
                    function togglePassword(inputId, iconId) {
                        const input = document.getElementById(inputId);
                        const icon = document.getElementById(iconId);
                        if (input.type === 'password') {
                            input.type = 'text';
                            icon.classList.remove('ph-eye');
                            icon.classList.add('ph-eye-slash');
                        } else {
                            input.type = 'password';
                            icon.classList.remove('ph-eye-slash');
                            icon.classList.add('ph-eye');
                        }
                    }
                </script>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>

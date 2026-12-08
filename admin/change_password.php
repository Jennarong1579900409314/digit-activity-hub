<?php
/**
 * DIGIT - Admin Change Password & Forced First-Login Reset
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 */
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/app.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$userId = (int)($_SESSION['admin_id'] ?? 0);
$username = $_SESSION['admin_user'] ?? '';
$isForced = !empty($_SESSION['admin_must_change_password']) || isset($_GET['first_login']);

$chgFlash = digit_prg_pull_flash('admin_change_pwd');
$error = $chgFlash['error'] ?? null;
$success = $chgFlash['success'] ?? null;
if (!empty($chgFlash['redirect_to'])) {
    header("refresh:2;url=" . $chgFlash['redirect_to']);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf)) {
        $error = "โทเค็นความปลอดภัยไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บและลองใหม่อีกครั้ง";
    } else {
        $currentPass = (string)($_POST['current_password'] ?? '');
        $newPass = (string)($_POST['new_password'] ?? '');
        $confirmPass = (string)($_POST['confirm_password'] ?? '');

        if ($currentPass === '' || $newPass === '' || $confirmPass === '') {
            $error = "กรุณากรอกข้อมูลให้ครบทุกช่อง";
        } elseif (mb_strlen($newPass) < 8) {
            $error = "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 8 ตัวอักษร";
        } elseif ($newPass !== $confirmPass) {
            $error = "รหัสผ่านใหม่และรหัสผ่านยืนยันไม่ตรงกัน";
        } elseif ($currentPass === $newPass) {
            $error = "รหัสผ่านใหม่ต้องไม่ซ้ำกับรหัสผ่านปัจจุบัน";
        } else {
            try {
                // Fetch current user from database
                $stmt = $pdo->prepare("SELECT id, username, password FROM users WHERE id = ? OR username = ? LIMIT 1");
                $stmt->execute([$userId, $username]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if (!$user || !password_verify($currentPass, $user['password'])) {
                    $error = "รหัสผ่านปัจจุบัน (รหัสเริ่มต้น) ไม่ถูกต้อง";
                } else {
                    $hashedNew = password_hash($newPass, PASSWORD_DEFAULT);
                    $upd = $pdo->prepare("UPDATE users SET password = ?, must_change_password = 0, password_changed_at = NOW() WHERE id = ?");
                    $upd->execute([$hashedNew, $user['id']]);

                    $_SESSION['admin_must_change_password'] = false;
                    $success = "เปลี่ยนรหัสผ่านสำเร็จเรียบร้อยแล้ว! กำลังนำท่านเข้าสู่ระบบ...";

                    // Determine redirection target
                    $perms = $_SESSION['admin_permissions'] ?? [];
                    $role = $_SESSION['admin_role'] ?? 'admin';
                    $isOnlyGrievance = !in_array('all', $perms) && !in_array('dashboard', $perms) && (
                        in_array('grievance', $perms) || in_array('grievance_academic', $perms) || 
                        in_array('grievance_coop', $perms) || in_array('grievance_it', $perms) || 
                        in_array('grievance_student_affairs', $perms)
                    );
                    $targetUrl = ($isOnlyGrievance && $role !== 'superadmin') ? 'grievance/' : 'dashboard.php';
                }
            } catch (\Throwable $e) {
                $error = "เกิดข้อผิดพลาดของฐานข้อมูล: " . $e->getMessage();
            }
        }
    }

    $chgRedir = 'change_password.php' . ($isForced ? '?first_login=1' : '');
    digit_prg_redirect($chgRedir, 'admin_change_pwd', [
        'error' => $error,
        'success' => $success,
        'redirect_to' => $targetUrl ?? ''
    ]);
}

$csrf_token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เปลี่ยนรหัสผ่าน | DIGIT.CRRU</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&family=Outfit:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/kasalongkham.css">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="min-h-screen bg-slate-50 flex items-center justify-center p-4 sm:p-6 text-slate-800 relative overflow-x-hidden">

    <!-- Decorative Top Background Glow -->
    <div class="absolute top-0 left-1/2 -translate-x-1/2 w-[700px] h-[350px] bg-gradient-to-b from-orange-400/10 via-blue-500/5 to-transparent blur-3xl pointer-events-none"></div>

    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-200/80 p-6 sm:p-8 relative z-10">
        
        <!-- Header Brand & Icon -->
        <div class="text-center mb-6">
            <div class="w-16 h-16 rounded-2xl bg-orange-100 text-[#f15927] flex items-center justify-center text-3xl mx-auto shadow-inner mb-3.5">
                <i class="ph-bold ph-shield-check"></i>
            </div>
            <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">
                <?= $isForced ? 'กำหนดรหัสผ่านใหม่' : 'เปลี่ยนรหัสผ่านผู้ดูแล' ?>
            </h1>
            <p class="text-xs text-slate-500 font-light mt-1">
                บัญชีผู้ใช้งาน: <strong class="text-slate-800 font-medium"><?= htmlspecialchars($_SESSION['admin_user'] ?? '') ?></strong>
                <?php if (!empty($_SESSION['admin_email'])): ?>
                    <span class="text-slate-400">(<?= htmlspecialchars($_SESSION['admin_email']) ?>)</span>
                <?php endif; ?>
            </p>
        </div>

        <!-- Forced Warning Banner if first login -->
        <?php if ($isForced): ?>
            <div class="p-4 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 text-xs leading-relaxed mb-6 flex items-start gap-3">
                <i class="ph-fill ph-warning text-lg text-amber-600 mt-0.5 shrink-0"></i>
                <div>
                    <strong class="font-bold block text-amber-900">กรุณาเปลี่ยนรหัสผ่านสำหรับการเข้าใช้งานครั้งแรก</strong>
                    เพื่อความปลอดภัยของข้อมูลในระบบ DIGIT คณะเทคโนโลยีดิจิทัล กรุณากำหนดรหัสผ่านใหม่ที่จำได้เฉพาะตัวท่านเอง
                </div>
            </div>
        <?php endif; ?>

        <!-- Error Message -->
        <?php if ($error): ?>
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium mb-6 flex items-center gap-2.5 animate-shake">
                <i class="ph-fill ph-x-circle text-lg text-rose-600 shrink-0"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <!-- Success Message -->
        <?php if ($success): ?>
            <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold mb-6 flex items-center gap-2.5">
                <i class="ph-fill ph-check-circle text-lg text-emerald-600 shrink-0"></i>
                <span><?= htmlspecialchars($success) ?></span>
            </div>
        <?php endif; ?>

        <!-- Form -->
        <form method="POST" action="" class="space-y-4" id="changePasswordForm">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">

            <!-- Current Password -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                    รหัสผ่านปัจจุบัน (รหัสเริ่มต้นชั่วคราว)
                </label>
                <div class="relative">
                    <input type="password" name="current_password" id="currentPass" required placeholder="••••••••"
                           class="w-full px-4 py-3 pr-11 rounded-2xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#f15927] focus:outline-none bg-slate-50 focus:bg-white">
                    <button type="button" onclick="togglePass('currentPass', 'eyeCurrent')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="ph-bold ph-eye text-base" id="eyeCurrent"></i>
                    </button>
                </div>
            </div>

            <!-- New Password -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                    รหัสผ่านใหม่ (อย่างน้อย 8 ตัวอักษร)
                </label>
                <div class="relative">
                    <input type="password" name="new_password" id="newPass" required oninput="checkStrength(this.value)" placeholder="••••••••"
                           class="w-full px-4 py-3 pr-11 rounded-2xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#f15927] focus:outline-none bg-slate-50 focus:bg-white">
                    <button type="button" onclick="togglePass('newPass', 'eyeNew')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="ph-bold ph-eye text-base" id="eyeNew"></i>
                    </button>
                </div>

                <!-- Password Strength Checklist -->
                <div class="mt-2 p-2.5 rounded-xl bg-slate-50 border border-slate-100 space-y-1 text-[11px] text-slate-500">
                    <div id="ruleLength" class="flex items-center gap-1.5 text-slate-400">
                        <i class="ph-bold ph-circle text-[10px]"></i>
                        <span>ความยาวอย่างน้อย 8 ตัวอักษร</span>
                    </div>
                    <div id="ruleChar" class="flex items-center gap-1.5 text-slate-400">
                        <i class="ph-bold ph-circle text-[10px]"></i>
                        <span>มีตัวอักษรภาษาอังกฤษ (a-z หรือ A-Z)</span>
                    </div>
                    <div id="ruleNumber" class="flex items-center gap-1.5 text-slate-400">
                        <i class="ph-bold ph-circle text-[10px]"></i>
                        <span>มีตัวเลข (0-9) อย่างน้อย 1 ตัว</span>
                    </div>
                </div>
            </div>

            <!-- Confirm New Password -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5 uppercase tracking-wider">
                    ยืนยันรหัสผ่านใหม่อีกครั้ง
                </label>
                <div class="relative">
                    <input type="password" name="confirm_password" id="confirmPass" required placeholder="••••••••"
                           class="w-full px-4 py-3 pr-11 rounded-2xl border border-slate-200 text-xs sm:text-sm focus:ring-2 focus:ring-[#f15927] focus:outline-none bg-slate-50 focus:bg-white">
                    <button type="button" onclick="togglePass('confirmPass', 'eyeConfirm')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                        <i class="ph-bold ph-eye text-base" id="eyeConfirm"></i>
                    </button>
                </div>
            </div>

            <!-- Submit Button -->
            <div class="pt-2">
                <button type="submit" id="btnSubmit" class="w-full py-3.5 rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold shadow-lg shadow-orange-500/25 transition-all flex items-center justify-center gap-2">
                    <i class="ph-bold ph-floppy-disk text-base"></i>
                    <span>บันทึกรหัสผ่านใหม่</span>
                </button>
            </div>

            <!-- Cancel if not forced -->
            <?php if (!$isForced): ?>
                <div class="text-center pt-2">
                    <a href="dashboard.php" class="text-xs text-slate-400 hover:text-slate-600 font-medium">ยกเลิกและกลับสู่หน้าแดชบอร์ด</a>
                </div>
            <?php endif; ?>

        </form>

    </div>

    <script>
        function togglePass(inputId, iconId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById(iconId);
            if (!input || !icon) return;
            if (input.type === 'password') {
                input.type = 'text';
                icon.className = 'ph-bold ph-eye-slash text-base text-[#f15927]';
            } else {
                input.type = 'password';
                icon.className = 'ph-bold ph-eye text-base text-slate-400';
            }
        }

        function checkStrength(val) {
            const ruleLength = document.getElementById('ruleLength');
            const ruleChar = document.getElementById('ruleChar');
            const ruleNumber = document.getElementById('ruleNumber');

            const hasLen = val.length >= 8;
            const hasChar = /[a-zA-Z]/.test(val);
            const hasNum = /[0-9]/.test(val);

            updateRuleUI(ruleLength, hasLen);
            updateRuleUI(ruleChar, hasChar);
            updateRuleUI(ruleNumber, hasNum);
        }

        function updateRuleUI(el, passed) {
            if (!el) return;
            if (passed) {
                el.className = 'flex items-center gap-1.5 text-emerald-600 font-medium';
                el.querySelector('i').className = 'ph-fill ph-check-circle text-xs text-emerald-600';
            } else {
                el.className = 'flex items-center gap-1.5 text-slate-400';
                el.querySelector('i').className = 'ph-bold ph-circle text-[10px]';
            }
        }
    </script>

</body>
</html>
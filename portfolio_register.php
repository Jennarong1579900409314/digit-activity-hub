<?php
require_once __DIR__ . '/config/security.php';
if (isset($_SESSION['portfolio_student_id'])) {
    header('Location: portfolio.php');
    exit;
}
require_once 'config/database.php';
require_once 'includes/thai_cid.php';
require_once 'includes/student_profile_helpers.php';

$regFlash = digit_prg_pull_flash('portfolio_register');
$error = (string)($regFlash['error'] ?? '');
$success = (string)($regFlash['success'] ?? '');
$oldReg = is_array($regFlash['old'] ?? null) ? $regFlash['old'] : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $csrf_token = $_POST['csrf_token'] ?? '';
    $student_id = trim($_POST['student_id'] ?? '');
    $cid = trim($_POST['cid'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $first_name = trim($_POST['first_name'] ?? '');
    $last_name = trim($_POST['last_name'] ?? '');
    $faculty = trim($_POST['faculty'] ?? '');
    if ($faculty === 'ต่างคณะ/บุคคลภายนอก') {
        $other = trim($_POST['other_faculty'] ?? '');
        if (!empty($other)) $faculty = $other;
    }
    $faculty = normalize_student_major($faculty);
    $program_type = trim($_POST['program_type'] ?? '');
    $password = trim($_POST['password'] ?? '');
    $confirm_password = trim($_POST['confirm_password'] ?? '');
    $captcha_input = trim($_POST['captcha'] ?? '');
    $expected_captcha = $_SESSION['captcha_answer'] ?? ($_SESSION['captcha_sum'] ?? null);
    
    if (!empty($_POST['website_url'])) {
        $error = 'ตรวจพบพฤติกรรมอัตโนมัติที่ไม่อนุญาต';
    } elseif (!verify_csrf_token($csrf_token)) {
        $error = 'พบข้อผิดพลาดด้านความปลอดภัย (CSRF Token ไม่ถูกต้อง) กรุณารีเฟรชหน้าเว็บ';
    } elseif (!check_api_rate_limit($ip, $student_id ?: 'register', 30)) {
        $error = 'คุณส่งคำขอถี่เกินไป กรุณารอสักครู่แล้วลองใหม่อีกครั้ง';
    } elseif ($expected_captcha === null || $captcha_input === '' || (int)$captcha_input !== (int)$expected_captcha) {
        $error = 'รหัสยืนยันความเป็นมนุษย์ (CAPTCHA) ไม่ถูกต้อง กรุณาคำนวณผลลัพธ์ในภาพใหม่อีกครั้ง';
    } elseif (empty($student_id) || empty($cid) || empty($email) || empty($phone) || empty($first_name) || empty($last_name) || empty($password) || empty($faculty) || empty($program_type)) {
        $error = 'กรุณากรอกข้อมูลให้ครบถ้วน';
    } 
    elseif ($faculty === 'external') {
        // Person is outsider, block them immediately
        $error = 'ระบบ e-Portfolio นี้สงวนสิทธิ์เฉพาะนักศึกษาคณะเราเท่านั้น สำหรับบุคคลภายนอก (Walk-in) ไม่ต้องสมัครสมาชิกระบบนี้ คุณสามารถใช้ **รหัสบัตรประชาชน 13 หลัก** ในการสแกน QR Code เข้าร่วมกิจกรรมที่หน้างานเพื่อสะสมคะแนนได้เลยครับ';
    }
    elseif ($password !== $confirm_password) {
        $error = 'รหัสผ่านและการยืนยันรหัสผ่านไม่ตรงกัน';
    }
    elseif (validate_thai_cid($cid) !== null) {
        $error = 'เลขบัตรประชาชน 13 หลักไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง';
    }
    else {
        // It's an internal student
        try {
            $cid_hash = cid_lookup_hash($cid);
            $encrypted_cid = encrypt_cid($cid);

            // Check if student_id, cid, cid_hash, or email already exists
            $stmt = $pdo->prepare("SELECT student_id FROM students WHERE student_id = ? OR cid = ? OR cid_hash = ? OR email = ? LIMIT 1");
            $stmt->execute([$student_id, $cid, $cid_hash, $email]);
            if ($stmt->fetch()) {
                $error = 'รหัสนักศึกษา, รหัสบัตรประชาชน หรือ อีเมลนี้ มีในระบบแล้ว';
            } else {
                // Insert into DB
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                // If it's internal, faculty is empty and major is the selected dropdown value
                $db_faculty = '';
                $db_major = $faculty; // The exact string from the dropdown
                
                $insert = $pdo->prepare("INSERT INTO students (student_id, cid, cid_hash, email, phone, first_name, last_name, faculty, major, program_type, password, nationality_type, pdpa_accepted, pdpa_accepted_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'thai', 1, NOW())");
                $insert->execute([$student_id, $encrypted_cid, $cid_hash, $email, $phone, $first_name, $last_name, $db_faculty, $db_major, $program_type, $hashed_password]);
                unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);
                
                $regMsg = "🆕 มีนักศึกษาสมัครสมาชิก e-Portfolio ใหม่\n"
                        . "👤 นักศึกษา: {$first_name} {$last_name} ({$student_id})\n"
                        . "🎓 สาขา: {$db_major} ({$program_type})\n"
                        . "📧 อีเมล: {$email}\n"
                        . "🌐 IP: {$ip}\n"
                        . "⏰ เวลา: " . date('d/m/Y H:i:s');
                digit_send_line_alert_safe($regMsg, 'portfolio_register.php', $pdo);

                $success = 'สมัครสมาชิกสำเร็จ! คุณสามารถเข้าสู่ระบบได้ทันที';
            }
        } catch (Exception $e) {
            error_log('Portfolio Register Error: ' . $e->getMessage());
            $error = 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาตรวจสอบข้อมูลหรือติดต่อผู้ดูแลระบบ';
        }
    }

    digit_prg_redirect('portfolio_register.php', 'portfolio_register', [
        'error' => $error,
        'success' => $success,
        'old' => $error !== '' ? [
            'student_id' => $student_id,
            'email' => $email,
            'phone' => $phone,
            'first_name' => $first_name,
            'last_name' => $last_name,
            'program_type' => $program_type,
            'faculty' => trim($_POST['faculty'] ?? ''),
            'other_faculty' => trim($_POST['other_faculty'] ?? ''),
        ] : []
    ]);
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สมัครสมาชิก e-Portfolio</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/kasalongkham.css">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #fafafa; }
    </style>
</head>
<body class="min-h-screen flex items-center justify-center p-4 relative overflow-x-hidden bg-slate-50 md:py-12 py-8">
    <!-- Background Decor -->
    <div class="absolute top-[-20%] left-[-10%] w-96 h-96 bg-orange-500/10 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-pulse"></div>
    <div class="absolute bottom-[-20%] right-[-10%] w-96 h-96 bg-blue-500/10 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-pulse" style="animation-delay: 2s"></div>
    
    <div class="w-full max-w-2xl bg-white/80 backdrop-blur-xl rounded-[2rem] md:rounded-[2.5rem] p-6 sm:p-8 md:p-12 shadow-2xl shadow-orange-500/10 border border-white relative z-10 my-auto">
        
        <div class="text-center mb-8">
            <div class="w-20 h-20 bg-gradient-to-br from-orange-400 to-orange-600 rounded-3xl mx-auto flex items-center justify-center shadow-lg shadow-orange-500/30 mb-6 transform rotate-3">
                <i class="ph-bold ph-user-plus text-4xl text-white -rotate-3"></i>
            </div>
            <h1 class="text-3xl font-light text-slate-800 tracking-tight">สมัครใช้งานระบบ</h1>
            <p class="text-slate-500 font-light mt-2">Student e-Portfolio System</p>
        </div>

        <?php if ($error): ?>
        <div class="mb-6 p-4 bg-red-50 border border-red-200 rounded-2xl flex items-start gap-3">
            <i class="ph-fill ph-warning-circle text-red-500 text-xl shrink-0 mt-0.5"></i>
            <p class="text-sm font-light text-red-700 leading-relaxed"><?= str_replace('**', '', $error) ?></p>
        </div>
        <?php endif; ?>

        <?php if ($success): ?>
        <script>
            Swal.fire({
                title: 'สำเร็จ!',
                text: '<?= $success ?>',
                icon: 'success',
                confirmButtonColor: '#f97316',
                confirmButtonText: 'ไปหน้าเข้าสู่ระบบ'
            }).then(() => {
                window.location.href = 'portfolio_login.php';
            });
        </script>
        <?php endif; ?>

        <form action="" method="POST" class="space-y-5">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token()) ?>">
            <!-- Anti-Bot Honeypot -->
            <div style="display:none !important;" aria-hidden="true">
                <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <!-- รหัสนักศึกษา -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">รหัสนักศึกษา <span class="text-red-500">*</span></label>
                    <input type="text" name="student_id" required value="<?= htmlspecialchars($oldReg['student_id'] ?? $_POST['student_id'] ?? '') ?>" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm">
                </div>
                <!-- รหัสบัตรประชาชน -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">เลขบัตรประชาชน 13 หลัก <span class="text-red-500">*</span></label>
                    <input type="text" name="cid" required maxlength="13" value="" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm" placeholder="1xxxxxxxxxxxx">
                </div>
                <!-- ชื่อ -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">คำนำหน้า และ ชื่อ <span class="text-red-500">*</span></label>
                    <input type="text" name="first_name" required value="<?= htmlspecialchars($oldReg['first_name'] ?? $_POST['first_name'] ?? '') ?>" placeholder="เช่น นายสมชาย, นางสาวใจดี" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm text-sm md:text-base">
                </div>
                <!-- นามสกุล -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">นามสกุล <span class="text-red-500">*</span></label>
                    <input type="text" name="last_name" required value="<?= htmlspecialchars($oldReg['last_name'] ?? $_POST['last_name'] ?? '') ?>" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm">
                </div>
                <!-- E-mail -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">E-mail <span class="text-red-500">*</span></label>
                    <input type="email" name="email" required value="<?= htmlspecialchars($oldReg['email'] ?? $_POST['email'] ?? '') ?>" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm" placeholder="example@email.com">
                </div>
                <!-- Phone -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">เบอร์โทรศัพท์ <span class="text-red-500">*</span></label>
                    <input type="tel" name="phone" required value="<?= htmlspecialchars($oldReg['phone'] ?? $_POST['phone'] ?? '') ?>" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm" placeholder="08X-XXX-XXXX">
                </div>
                <!-- ประเภทนักศึกษา (ภาคปกติ/เทียบโอน) -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">ประเภทนักศึกษา <span class="text-red-500">*</span></label>
                    <?php $oldProgType = $oldReg['program_type'] ?? $_POST['program_type'] ?? ''; ?>
                    <select id="program_type" name="program_type" required class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light shadow-sm appearance-none" onchange="updateMajors()">
                        <option value="">-- กรุณาเลือกประเภทนักศึกษา --</option>
                        <option value="ภาคปกติ" <?= ($oldProgType === 'ภาคปกติ') ? 'selected' : '' ?>>ภาคปกติ</option>
                        <option value="ภาคเทียบโอน 4 ปี" <?= ($oldProgType === 'ภาคเทียบโอน 4 ปี') ? 'selected' : '' ?>>ภาคเทียบโอน 4 ปี</option>
                    </select>
                </div>
                
                <!-- สาขา/คณะ -->
                <div class="md:col-span-2">
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">สาขาวิชา <span class="text-red-500">*</span></label>
                    <select id="faculty" name="faculty" required class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light shadow-sm appearance-none" onchange="checkOtherFaculty()">
                        <option value="">-- กรุณาเลือกสาขาวิชา --</option>
                        <!-- Options will be populated by JS -->
                    </select>
                    
                    <div id="other_faculty_container" class="mt-3 hidden">
                        <label class="block text-xs font-light text-slate-500 mb-1 ml-1">ระบุคณะ/สาขาวิชา <span class="text-red-500">*</span></label>
                        <input type="text" id="other_faculty" name="other_faculty" onchange="syncRegMajorFromOther()" placeholder="เช่น บริหารธุรกิจ, นิติศาสตร์" class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm text-sm">
                    </div>
                </div>

                <script>
                    const canonicalRegMajors = [
                        "วิศวกรรมคอมพิวเตอร์",
                        "วิทยาการคอมพิวเตอร์",
                        "เทคโนโลยีสื่อดิจิทัล",
                        "เทคโนโลยีสารสนเทศ",
                        "สื่อศิลปะและการออกแบบ",
                        "เทคโนโลยีดิจิทัลเพื่อธุรกิจ"
                    ];

                    const majorOptions = {
                        "ภาคปกติ": [
                            ...canonicalRegMajors,
                            "ต่างคณะ/บุคคลภายนอก"
                        ],
                        "ภาคเทียบโอน 4 ปี": [
                            "เทคโนโลยีสารสนเทศ",
                            "สื่อศิลปะและการออกแบบ",
                            "เทคโนโลยีดิจิทัลเพื่อธุรกิจ"
                        ]
                    };

                    function resolveCanonicalMajor(rawMajor) {
                        const cleaned = String(rawMajor || '').replace(/\s+/g, ' ').trim();
                        if (!cleaned || cleaned === 'ต่างคณะ/บุคคลภายนอก') return cleaned;
                        if (canonicalRegMajors.includes(cleaned)) return cleaned;

                        const parenMatch = cleaned.match(/\(([^)]+)\)/);
                        if (parenMatch && parenMatch[1]) {
                            const inner = parenMatch[1].trim();
                            for (const cm of canonicalRegMajors) {
                                if (inner === cm || inner.includes(cm)) return cm;
                            }
                        }

                        if (cleaned.includes('เทคโนโลยีสื่อดิจิทัล')) return 'เทคโนโลยีสื่อดิจิทัล';
                        if (
                            cleaned.includes('สื่อศิลปะและการออกแบบ') ||
                            cleaned.includes('ศิลปะและการออกแบบ') ||
                            cleaned.includes('สื่อกราฟิกดีไซน์') ||
                            cleaned.includes('กราฟิกดีไซน์')
                        ) {
                            return 'สื่อศิลปะและการออกแบบ';
                        }
                        if (cleaned.includes('เทคโนโลยีสารสนเทศ') || cleaned.includes('เทคโนโลยีสานสนเทศ')) {
                            return 'เทคโนโลยีสารสนเทศ';
                        }
                        if (cleaned.includes('เทคโนโลยีดิจิทัลเพื่อธุรกิจ') || cleaned.includes('คอมพิวเตอร์ธุรกิจ')) {
                            return 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ';
                        }
                        if (cleaned.includes('วิศวกรรมคอมพิวเตอร์')) return 'วิศวกรรมคอมพิวเตอร์';
                        if (cleaned.includes('วิทยาการคอมพิวเตอร์')) return 'วิทยาการคอมพิวเตอร์';

                        return cleaned;
                    }

                    let oldSelectedMajor = resolveCanonicalMajor("<?= htmlspecialchars($oldReg['faculty'] ?? $_POST['faculty'] ?? '') ?>");
                    let oldOtherFaculty = "<?= htmlspecialchars($oldReg['other_faculty'] ?? $_POST['other_faculty'] ?? '') ?>";
                    if (oldOtherFaculty) {
                        const resolvedOther = resolveCanonicalMajor(oldOtherFaculty);
                        if (canonicalRegMajors.includes(resolvedOther)) {
                            oldSelectedMajor = resolvedOther;
                            oldOtherFaculty = '';
                        }
                    }

                    function updateMajors() {
                        const programType = document.getElementById('program_type').value;
                        const facultySelect = document.getElementById('faculty');
                        
                        // Clear current options
                        facultySelect.innerHTML = '<option value="">-- กรุณาเลือกสาขาวิชา --</option>';

                        if (majorOptions[programType]) {
                            majorOptions[programType].forEach(function(major) {
                                const option = document.createElement('option');
                                option.value = major;
                                option.textContent = major;
                                
                                if (oldSelectedMajor === major) {
                                    option.selected = true;
                                } else if (oldOtherFaculty !== '' && major === 'ต่างคณะ/บุคคลภายนอก') {
                                    option.selected = true;
                                }
                                
                                facultySelect.appendChild(option);
                            });
                        }
                        checkOtherFaculty();
                    }
                    
                    function checkOtherFaculty() {
                        const val = document.getElementById('faculty').value;
                        const container = document.getElementById('other_faculty_container');
                        const input = document.getElementById('other_faculty');
                        if (val === 'ต่างคณะ/บุคคลภายนอก') {
                            container.classList.remove('hidden');
                            input.required = true;
                            if (oldOtherFaculty) input.value = oldOtherFaculty;
                        } else {
                            container.classList.add('hidden');
                            input.required = false;
                        }
                    }

                    function syncRegMajorFromOther() {
                        const input = document.getElementById('other_faculty');
                        if (!input) return;
                        const resolved = resolveCanonicalMajor(input.value);
                        if (canonicalRegMajors.includes(resolved)) {
                            oldSelectedMajor = resolved;
                            oldOtherFaculty = '';
                            input.value = '';
                            updateMajors();
                        }
                    }

                    // Run once on load to populate if validation failed
                    document.addEventListener('DOMContentLoaded', updateMajors);
                </script>
                <!-- รหัสผ่าน -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">ตั้งรหัสผ่าน <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="password" id="reg_password" name="password" required class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm pr-12">
                        <button type="button" onclick="togglePassword('reg_password', 'icon_pw1')" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <i id="icon_pw1" class="ph-bold ph-eye text-xl"></i>
                        </button>
                    </div>
                </div>
                <!-- ยืนยันรหัสผ่าน -->
                <div>
                    <label class="block text-sm font-light text-slate-700 mb-1.5 ml-1">ยืนยันรหัสผ่าน <span class="text-red-500">*</span></label>
                    <div class="relative">
                        <input type="password" id="reg_confirm_password" name="confirm_password" required class="w-full px-4 py-3 bg-slate-50 border-2 border-transparent focus:border-orange-500 focus:bg-white rounded-2xl outline-none transition-all text-slate-700 font-light placeholder:font-light placeholder:text-slate-400 shadow-sm pr-12">
                        <button type="button" onclick="togglePassword('reg_confirm_password', 'icon_pw2')" class="absolute right-4 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 focus:outline-none">
                            <i id="icon_pw2" class="ph-bold ph-eye text-xl"></i>
                        </button>
                    </div>
                </div>
            </div>

            
            <!-- ยืนยันความเป็นมนุษย์ (Human Verification / CAPTCHA) -->
            <div class="mt-4 bg-slate-50 p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between mb-3">
                    <label class="flex items-center gap-2 text-sm font-medium text-slate-700">
                        <i class="ph-bold ph-shield-check text-orange-500 text-lg"></i>
                        <span>ยืนยันความเป็นมนุษย์ <span class="text-red-500">*</span></span>
                    </label>
                    <span class="text-[11px] text-orange-600 font-medium bg-orange-100/70 px-2.5 py-0.5 rounded-full border border-orange-200">
                        คำนวณผลลัพธ์เลขในภาพ
                    </span>
                </div>

                <div class="flex flex-col sm:flex-row items-center gap-3">
                    <!-- Captcha Image Container -->
                    <div class="relative group w-full sm:w-auto flex-shrink-0">
                        <div class="w-full sm:w-44 h-12 bg-white rounded-xl overflow-hidden border border-slate-200 shadow-inner flex items-center justify-center p-1">
                            <img src="admin/captcha.php" id="captchaImage" alt="CAPTCHA" 
                                 class="w-full h-full object-fill rounded-lg cursor-pointer hover:opacity-85 transition-opacity mix-blend-multiply filter contrast-125" 
                                 title="คลิกเพื่อเปลี่ยนโจทย์คำนวณใหม่">
                        </div>
                        <button type="button" id="refreshCaptcha" 
                                title="เปลี่ยนโจทย์คำนวณ"
                                class="absolute -right-2 -top-2 w-7 h-7 bg-white text-orange-500 rounded-full border border-slate-200 flex items-center justify-center shadow-md transition-transform hover:rotate-180 duration-500 hover:scale-110">
                            <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                        </button>
                    </div>

                    <!-- Captcha Input -->
                    <div class="w-full flex-1 relative group">
                        <i class="ph-bold ph-math-operations absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-orange-500 transition-colors text-lg"></i>
                        <input type="number" name="captcha" id="captchaInput"
                               class="w-full h-12 pl-11 pr-4 text-center text-lg font-bold rounded-xl bg-white border-2 border-transparent focus:border-orange-500 outline-none text-slate-800 placeholder:text-slate-400 placeholder:font-light placeholder:text-sm shadow-sm transition-all" 
                               placeholder="กรอกผลลัพธ์..." 
                               required autocomplete="off">
                    </div>
                </div>
            </div>

            <div class="mt-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
                <label class="flex items-start gap-3 cursor-pointer group">
                    <div class="relative flex items-center justify-center shrink-0 mt-0.5">
                        <input type="checkbox" name="pdpa_accept" required class="peer sr-only">
                        <div class="w-5 h-5 bg-white border-2 border-slate-300 rounded peer-checked:bg-orange-500 peer-checked:border-orange-500 transition-all flex items-center justify-center group-hover:border-orange-400">
                            <i class="ph-bold ph-check text-white text-xs opacity-0 peer-checked:opacity-100 transition-opacity"></i>
                        </div>
                    </div>
                    <div class="text-[13px] text-slate-600 leading-relaxed font-light">
                        ข้าพเจ้ายินยอมให้จัดเก็บข้อมูลส่วนบุคคล (รหัสนักศึกษา, ชื่อ-นามสกุล, เลขบัตรประชาชน, อีเมล และข้อมูลอื่นๆ) เพื่อวัตถุประสงค์ในการลงทะเบียนและใช้งานระบบ e-Portfolio ตามพ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)
                    </div>
                </label>
            </div>
            
            <button type="submit" class="w-full py-4 mt-4 bg-gradient-to-r from-orange-500 to-orange-600 hover:from-orange-400 hover:to-orange-500 text-white font-light rounded-2xl shadow-lg transition-all duration-300 transform hover:-translate-y-1">
                สมัครสมาชิก
            </button>
        </form>

        <div class="mt-8 text-center pt-6 border-t border-slate-100">
            <a href="portfolio_login.php" class="text-sm font-light text-slate-400 hover:text-slate-600 transition-colors inline-flex items-center gap-1.5">
                <i class="ph-bold ph-arrow-left"></i> กลับไปหน้าเข้าสู่ระบบ
            </a>
        </div>
    </div>
    <script>
        // CAPTCHA Refresh
        const captchaImage = document.getElementById('captchaImage');
        const refreshCaptcha = document.getElementById('refreshCaptcha');
        const updateCaptcha = () => {
            if (captchaImage) {
                captchaImage.src = 'admin/captcha.php?r=' + Date.now();
            }
            if (refreshCaptcha) {
                const icon = refreshCaptcha.querySelector('i');
                if (icon) {
                    icon.classList.add('animate-spin');
                    setTimeout(() => icon.classList.remove('animate-spin'), 500);
                }
            }
            const captchaInput = document.getElementById('captchaInput');
            if (captchaInput) {
                captchaInput.value = '';
                captchaInput.focus();
            }
        };

        if (captchaImage) captchaImage.addEventListener('click', updateCaptcha);
        if (refreshCaptcha) refreshCaptcha.addEventListener('click', updateCaptcha);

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
</body>
</html>

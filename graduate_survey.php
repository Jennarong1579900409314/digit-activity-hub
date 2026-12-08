<?php
/**
 * graduate_survey.php
 * ระบบขึ้นทะเบียนศิษย์เก่าและสำรวจภาวะการมีงานทำของบัณฑิต (Unified Portal)
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/config/graduate_survey_db.php';
require_once __DIR__ . '/includes/maintenance_check.php';

ensureGraduateSurveyTables($pdo);

// ตรวจสอบข้อมูลล็อกอินปัจจุบัน (ถ้ามี)
// ตรวจสอบตัวตนบัณฑิต (Session จากการล็อกอินที่ยืนยันตัวตนแล้วเท่านั้น)
$loggedInStudent = null;
$stdId = null;
$isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$hasVerifiedSession = false;

if (!empty($_SESSION['portfolio_student_id'])) {
    $stdId = preg_replace('/[^0-9A-Za-z]/', '', $_SESSION['portfolio_student_id']);
    $hasVerifiedSession = true;
} elseif (!empty($_SESSION['student_id'])) {
    $stdId = preg_replace('/[^0-9A-Za-z]/', '', $_SESSION['student_id']);
    $hasVerifiedSession = true;
} elseif (!empty($_SESSION['alumni_verified_student']) && is_array($_SESSION['alumni_verified_student'])) {
    $validStudents = array_keys(array_filter($_SESSION['alumni_verified_student'], function($exp) {
        return $exp > time();
    }));
    if (!empty($validStudents)) {
        $stdId = end($validStudents);
        $hasVerifiedSession = true;
    }
}

// อนุญาตให้ระบุรหัสผ่าน URL เฉพาะ Admin หรือผู้ที่ยืนยัน Session ตรงกับรหัสนั้นเท่านั้น
if (!empty($_GET['student_id'])) {
    $paramSid = preg_replace('/[^0-9A-Za-z]/', '', $_GET['student_id']);
    if ($isAdmin || ($hasVerifiedSession && $paramSid === $stdId)) {
        $stdId = $paramSid;
    }
} elseif (!empty($_GET['sid'])) {
    $paramSid = preg_replace('/[^0-9A-Za-z]/', '', $_GET['sid']);
    if ($isAdmin || ($hasVerifiedSession && $paramSid === $stdId)) {
        $stdId = $paramSid;
    }
}

$alreadySubmittedSurvey = false;
$lastSurveyTime = null;

if ($stdId) {
    try {
        // ตรวจสอบประวัติการตอบแบบสอบถาม
        $chkS = $pdo->prepare("SELECT id, created_at FROM graduate_surveys WHERE student_id = ? ORDER BY id DESC LIMIT 1");
        $chkS->execute([$stdId]);
        $sRow = $chkS->fetch(PDO::FETCH_ASSOC);
        if ($sRow) {
            $alreadySubmittedSurvey = true;
            $lastSurveyTime = $sRow['created_at'];
        }

        // ดึงข้อมูลโปรไฟล์จากทำเนียบศิษย์เก่า (alumni) - สงวนสิทธิ์เฉพาะผู้ที่ขึ้นทะเบียนแล้วเท่านั้น
        $stmt = $pdo->prepare("SELECT id, student_id, citizen_id, prefix, first_name, last_name, nickname, major, grad_year, work_status, address, career_field, contact_phone, contact_email, position, company, work_province, salary_range, skills, can_mentor, can_speaker, mentor_topics, social_facebook, social_line, social_linkedin FROM alumni WHERE student_id = ? LIMIT 1");
        $stmt->execute([$stdId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $loggedInStudent = [
                'id' => $row['id'],
                'student_id' => $row['student_id'],
                'citizen_id' => $row['citizen_id'] ?? '',
                'prefix' => $row['prefix'] ?? '',
                'title' => $row['prefix'] ?? '',
                'first_name' => $row['first_name'] ?? '',
                'last_name' => $row['last_name'] ?? '',
                'firstname' => $row['first_name'] ?? '',
                'lastname' => $row['last_name'] ?? '',
                'nickname' => $row['nickname'] ?? '',
                'major' => $row['major'] ?? '',
                'graduation_year' => $row['grad_year'] ?? '',
                'gpa' => '',
                'work_status' => $row['work_status'] ?? 'employed',
                'workplace_address' => $row['address'] ?? '',
                'career_field' => $row['career_field'] ?? '',
                'phone' => $row['contact_phone'] ?? '',
                'email' => $row['contact_email'] ?? '',
                'current_job_title' => $row['position'] ?? '',
                'current_company' => $row['company'] ?? '',
                'work_province' => $row['work_province'] ?? '',
                'salary_range' => $row['salary_range'] ?? '',
                'skills' => $row['skills'] ?? '',
                'can_mentor' => $row['can_mentor'] ?? 0,
                'can_speaker' => $row['can_speaker'] ?? 0,
                'mentor_topics' => $row['mentor_topics'] ?? '',
                'social_facebook' => $row['social_facebook'] ?? '',
                'social_line' => $row['social_line'] ?? '',
                'social_linkedin' => $row['social_linkedin'] ?? '',
                'gender' => ($row['prefix'] === 'นาย') ? 'male' : (($row['prefix'] === 'นาง' || $row['prefix'] === 'นางสาว') ? 'female' : '')
            ];
        } elseif ($isAdmin) {
            // อนุญาตให้ Admin พรีวิวแบบฟอร์มได้
            $stmt2 = $pdo->prepare("SELECT id, student_id, cid, first_name, last_name, nickname, major, phone, email FROM students WHERE student_id = ? LIMIT 1");
            $stmt2->execute([$stdId]);
            $row2 = $stmt2->fetch(PDO::FETCH_ASSOC);
            if ($row2) {
                $rawFirst = $row2['first_name'] ?? '';
                $prefix = '';
                if (str_starts_with($rawFirst, 'นาย')) {
                    $prefix = 'นาย';
                    $rawFirst = mb_substr($rawFirst, 3);
                } elseif (str_starts_with($rawFirst, 'นางสาว')) {
                    $prefix = 'นางสาว';
                    $rawFirst = mb_substr($rawFirst, 6);
                } elseif (str_starts_with($rawFirst, 'นาง')) {
                    $prefix = 'นาง';
                    $rawFirst = mb_substr($rawFirst, 3);
                }
                $loggedInStudent = [
                    'id' => '',
                    'student_id' => $row2['student_id'],
                    'citizen_id' => $row2['cid'] ?? '',
                    'prefix' => $prefix,
                    'title' => $prefix,
                    'first_name' => $rawFirst,
                    'last_name' => $row2['last_name'] ?? '',
                    'firstname' => $rawFirst,
                    'lastname' => $row2['last_name'] ?? '',
                    'nickname' => $row2['nickname'] ?? '',
                    'major' => $row2['major'] ?? '',
                    'graduation_year' => '',
                    'gpa' => '',
                    'work_status' => 'employed',
                    'workplace_address' => '',
                    'career_field' => '',
                    'phone' => $row2['phone'] ?? '',
                    'email' => $row2['email'] ?? '',
                    'current_job_title' => '',
                    'current_company' => '',
                    'work_province' => '',
                    'salary_range' => '',
                    'skills' => '',
                    'can_mentor' => 0,
                    'can_speaker' => 0,
                    'mentor_topics' => '',
                    'social_facebook' => '',
                    'social_line' => '',
                    'social_linkedin' => '',
                    'gender' => ($prefix === 'นาย') ? 'male' : (($prefix === 'นาง' || $prefix === 'นางสาว') ? 'female' : '')
                ];
            }
        }
    } catch (PDOException $e) {
        error_log("graduate_survey session lookup error: " . $e->getMessage());
    }
}

// แมปสถานะการทำงานจาก alumni ไปยังฟอร์มแบบสอบถาม
$rawWs = $loggedInStudent['work_status'] ?? 'employed';
$mappedEmploymentStatus = 'employed';
if ($rawWs === 'study' || $rawWs === 'studying') {
    $mappedEmploymentStatus = 'studying';
} elseif ($rawWs === 'business' || $rawWs === 'business_owner') {
    $mappedEmploymentStatus = 'business_owner';
} elseif ($rawWs === 'freelance') {
    $mappedEmploymentStatus = 'freelance';
} elseif ($rawWs === 'looking' || $rawWs === 'unemployed') {
    $mappedEmploymentStatus = 'unemployed';
}

// ดึงรายการคำถามตอนที่ 3
$qStmt = $pdo->query("SELECT id, category, question_text, order_num FROM graduate_survey_questions WHERE is_active = 1 ORDER BY order_num ASC, id ASC");
$allQuestions = $qStmt->fetchAll(PDO::FETCH_ASSOC);
$groupedQuestions = [];
foreach ($allQuestions as $q) {
    $groupedQuestions[$q['category']][] = $q;
}

$pageTitle = "ระบบขึ้นทะเบียนศิษย์เก่าและสำรวจภาวะการมีงานทำของบัณฑิต | คณะเทคโนโลยีดิจิทัล มรภ.เชียงราย";
?>
<!DOCTYPE html>
<html lang="th" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <!-- Precompiled Production CSS -->
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: '1' ?>">
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Mitr:wght@400;500;600&display=swap" rel="stylesheet">
    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>

    <style>
        body { font-family: 'Prompt', sans-serif; }
        .font-display { font-family: 'Mitr', 'Prompt', sans-serif; }
        @media (min-width: 1536px) {
            .gs-max-w { max-width: 80rem; }
        }
        .custom-radio:checked + label {
            border-color: #ea580c;
            background-color: #fff7ed;
            color: #c2410c;
        }
        .likert-pill:checked + div,
        .peer:checked + div.likert-btn {
            background-color: #ea580c !important;
            color: #ffffff !important;
            border-color: #ea580c !important;
            box-shadow: 0 4px 12px rgba(234, 88, 12, 0.35) !important;
            transform: translateY(-1px);
        }
        .likert-pill:checked + div span,
        .peer:checked + div.likert-btn span {
            color: #ffffff !important;
        }
        .likert-pill:focus-visible + div {
            outline: 2px solid #ea580c;
            outline-offset: 2px;
        }
        .step-transition {
            transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }
    </style>
</head>
<body class="min-h-full flex flex-col font-sans text-slate-800 antialiased selection:bg-orange-500 selection:text-white">

    <!-- Navbar Minimal -->
    <header class="bg-white/90 backdrop-blur-md sticky top-0 z-40 border-b border-slate-200">
        <div class="max-w-4xl lg:max-w-5xl xl:max-w-6xl gs-max-w mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 h-16 flex items-center justify-between">
            <a href="alumni.php" class="flex items-center gap-2.5 sm:gap-3 group min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-gradient-to-tr from-orange-600 to-amber-500 flex items-center justify-center text-white shadow-md shadow-orange-500/20 group-hover:scale-105 transition-transform shrink-0">
                    <i class="ph-bold ph-graduation-cap text-xl sm:text-2xl"></i>
                </div>
                <div class="min-w-0">
                    <div class="font-display font-semibold text-slate-900 leading-tight flex items-center gap-1.5 sm:gap-2">
                        <span class="truncate text-sm sm:text-base">DIGIT Alumni & Career</span>
                        <span class="text-[9px] sm:text-[10px] font-sans font-bold px-1.5 sm:px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 border border-emerald-200 shrink-0 hidden xs:inline-block sm:inline-block">All-in-One</span>
                    </div>
                    <p class="text-[10px] sm:text-xs text-slate-500 truncate">คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</p>
                </div>
            </a>
            <div class="flex items-center gap-3 shrink-0">
                <a href="alumni.php" class="text-xs sm:text-sm font-medium text-slate-600 hover:text-orange-600 flex items-center gap-1 sm:gap-1.5 transition-colors px-2.5 py-1.5 rounded-lg hover:bg-slate-100/70">
                    <i class="ph-bold ph-arrow-left text-sm sm:text-base"></i>
                    <span class="hidden sm:inline">กลับทำเนียบศิษย์เก่า</span>
                    <span class="sm:hidden">กลับทำเนียบ</span>
                </a>
            </div>
        </div>
    </header>

    <!-- Main Container -->
    <main class="flex-1 py-5 sm:py-8 lg:py-10 px-3.5 sm:px-6 lg:px-8 xl:px-10">
        <div class="max-w-4xl lg:max-w-5xl xl:max-w-6xl gs-max-w mx-auto space-y-6">

            <!-- Banner Header Card -->
            <div class="relative overflow-hidden rounded-3xl bg-gradient-to-br from-slate-900 via-slate-800 to-orange-950 p-5 sm:p-8 lg:p-10 text-white shadow-xl shadow-slate-900/10 border border-slate-700/50">
                <div class="absolute -right-12 -bottom-12 w-64 h-64 bg-orange-500/20 rounded-full blur-3xl pointer-events-none"></div>
                <div class="absolute -left-12 -top-12 w-64 h-64 bg-amber-500/15 rounded-full blur-3xl pointer-events-none"></div>

                <div class="relative z-10">
                    <div class="flex flex-wrap items-center gap-2 mb-3">
                        <span class="px-2.5 sm:px-3 py-1 rounded-full bg-orange-500/20 text-orange-300 text-[11px] sm:text-xs font-semibold border border-orange-400/30 flex items-center gap-1.5">
                            <i class="ph-bold ph-sparkle"></i> 1 ช่องทางครบวงจร (Single Portal)
                        </span>
                        <span class="px-2.5 sm:px-3 py-1 rounded-full bg-emerald-500/20 text-emerald-300 text-[11px] sm:text-xs font-semibold border border-emerald-400/30 flex items-center gap-1.5">
                            <i class="ph-bold ph-check"></i> ขึ้นทะเบียนทำเนียบ + รายงาน AUN-QA
                        </span>
                    </div>

                    <h1 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-display font-bold text-white tracking-tight leading-snug">
                        ระบบขึ้นทะเบียนศิษย์เก่าและสำรวจภาวะการมีงานทำของบัณฑิต
                    </h1>
                    <p class="mt-2 text-xs sm:text-sm lg:text-base text-slate-300 max-w-3xl leading-relaxed">
                        กรอกข้อมูลครั้งเดียว บันทึกเข้าสู่<strong>ทำเนียบศิษย์เก่า คณะเทคโนโลยีดิจิทัล</strong> และร่วมประเมินคุณภาพหลักสูตรตามเกณฑ์มาตรฐาน AUN-QA เพื่อพัฒนาการศึกษาของคณะ
                    </p>

                    <div class="mt-5 flex flex-wrap items-center gap-3 sm:gap-6 text-xs text-slate-300/80 pt-4 border-t border-white/10">
                        <div class="flex items-center gap-1.5">
                            <i class="ph-bold ph-shield-check text-emerald-400 text-base"></i>
                            <span>คุ้มครองข้อมูลส่วนบุคคล (PDPA)</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="ph-bold ph-clock text-amber-400 text-base"></i>
                            <span>ใช้เวลาประมาณ 3–4 นาที</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="ph-bold ph-lightning text-yellow-300 text-base"></i>
                            <span>ดึงข้อมูลอัตโนมัติด้วยรหัสนักศึกษา</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Anchor for auto scroll -->
            <div id="stepIndicatorAnchor" class="scroll-mt-20"></div>

            <?php if (empty($loggedInStudent)): ?>
            <!-- ======================================================== -->
            <!-- SECURITY GATE: ป้องกันบุคคลอื่นตอบโดยไม่ทำการลงทะเบียน -->
            <!-- ======================================================== -->
            <div class="bg-white rounded-3xl p-6 sm:p-10 md:p-12 border border-slate-200/90 shadow-xl text-center max-w-xl mx-auto my-8 space-y-6">
                <div class="w-20 h-20 mx-auto rounded-3xl bg-amber-50 text-amber-600 flex items-center justify-center text-4xl shadow-inner border border-amber-200/80">
                    <i class="ph-bold ph-shield-warning"></i>
                </div>
                <div class="space-y-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800">
                        <i class="ph-bold ph-lock-key"></i> สงวนสิทธิ์เฉพาะศิษย์เก่าที่ขึ้นทะเบียนแล้ว
                    </span>
                    <h2 class="text-xl sm:text-2xl font-bold text-slate-800">กรุณาขึ้นทะเบียนศิษย์เก่าก่อนตอบแบบสอบถาม</h2>
                    <p class="text-xs sm:text-sm text-slate-500 leading-relaxed max-w-md mx-auto">
                        แบบสอบถามภาวะการมีงานทำของบัณฑิต คณะเทคโนโลยีดิจิทัล เปิดให้ตอบเฉพาะศิษย์เก่าที่ได้ทำการยืนยันตัวตนและขึ้นทะเบียนศิษย์เก่าเรียบร้อยแล้ว เพื่อความถูกต้องของข้อมูลและป้องกันบุคคลอื่นตอบแบบสอบถาม
                    </p>
                </div>

                <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200 text-left text-xs text-orange-950 space-y-2">
                    <div class="font-bold flex items-center gap-1.5 text-orange-800">
                        <i class="ph-bold ph-info text-base"></i>
                        <span>ขั้นตอนดำเนินการ:</span>
                    </div>
                    <ol class="list-decimal list-inside space-y-1 text-slate-600 pl-1 leading-relaxed">
                        <li>ไปที่หน้า <strong>ทำเนียบศิษย์เก่า</strong> เพื่อยืนยันตัวตนด้วยรหัสนักศึกษา (หรือระบบ ThaID)</li>
                        <li>กรอกและบันทึกข้อมูลประวัติการทำงานในทำเนียบศิษย์เก่า</li>
                        <li>ระบบจะพาท่านกลับมายังแบบสอบถามนี้โดยอัตโนมัติ พร้อมดึงข้อมูลมากรอกให้ทันที</li>
                    </ol>
                </div>

                <div class="pt-2 space-y-3">
                    <a href="alumni.php" class="w-full py-3.5 px-6 rounded-2xl bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 text-white font-bold text-sm shadow-lg shadow-orange-500/25 transition-all flex items-center justify-center gap-2">
                        <i class="ph-bold ph-user-plus text-lg"></i>
                        <span>ไปขึ้นทะเบียนศิษย์เก่า (alumni)</span>
                    </a>
                    <a href="./" class="inline-block text-xs text-slate-400 hover:text-slate-600 transition-colors">
                        กลับสู่หน้าหลักเว็บไซต์
                    </a>
                </div>
            </div>
            <?php else: ?>

            <!-- ======================================================== -->
            <!-- STEPPER PROGRESS BAR (แสดงสถานะขั้นตอนอย่างชัดเจน) -->
            <!-- ======================================================== -->
            <div class="sticky top-16 z-30 bg-white/95 backdrop-blur-md border border-slate-200/90 rounded-2xl shadow-md p-3 sm:p-4 mb-6 sm:mb-8">
                <div class="flex items-center justify-between gap-2 mb-2 text-xs">
                    <div class="flex items-center gap-2 min-w-0 flex-1">
                        <span class="w-6 h-6 rounded-lg bg-orange-600 text-white flex items-center justify-center text-xs font-bold shrink-0" id="currentStepNumBadge">1</span>
                        <span class="font-bold text-slate-800 text-xs sm:text-sm truncate" id="currentStepTitleText">ขั้นตอนที่ 1 จาก 4: ข้อมูลขึ้นทะเบียนศิษย์เก่าและที่ทำงาน</span>
                    </div>
                    <span class="font-mono font-bold text-orange-600 bg-orange-50 px-2.5 py-0.5 rounded-full border border-orange-200 shrink-0 text-xs" id="stepPercentText">25%</span>
                </div>

                <!-- Animated Progress Bar -->
                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden mb-3">
                    <div id="stepProgressBar" class="h-full bg-gradient-to-r from-orange-500 via-amber-500 to-emerald-500 rounded-full transition-all duration-500" style="width: 25%;"></div>
                </div>

                <!-- Clickable Stepper Tabs (4 ขั้นตอน) -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-xs">
                    <button type="button" onclick="goToStep(1)" id="stepTab1" class="step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-orange-50 border-orange-500 text-orange-800 font-bold shadow-xs min-w-0">
                        <span class="step-badge w-6 h-6 rounded-full bg-orange-600 text-white flex items-center justify-center text-[11px] font-bold shrink-0">1</span>
                        <div class="truncate min-w-0">
                            <div class="truncate text-[10.5px] sm:text-[11px] leading-tight font-semibold">1. ข้อมูลศิษย์เก่า</div>
                            <div class="text-[9px] text-orange-600/80 truncate">โปรไฟล์ & ที่ทำงาน</div>
                        </div>
                    </button>

                    <button type="button" onclick="goToStep(2)" id="stepTab2" class="step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-white border-slate-200 text-slate-600 hover:border-slate-300 min-w-0">
                        <span class="step-badge w-6 h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px] font-bold shrink-0">2</span>
                        <div class="truncate min-w-0">
                            <div class="truncate text-[10.5px] sm:text-[11px] leading-tight font-semibold">2. การทำงาน</div>
                            <div class="text-[9px] text-slate-400 truncate">การสมัคร & ความตรงสาย</div>
                        </div>
                    </button>

                    <button type="button" onclick="goToStep(3)" id="stepTab3" class="step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-white border-slate-200 text-slate-600 hover:border-slate-300 min-w-0">
                        <span class="step-badge w-6 h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px] font-bold shrink-0">3</span>
                        <div class="truncate min-w-0">
                            <div class="truncate text-[10.5px] sm:text-[11px] leading-tight font-semibold">3. ประเมินสมรรถนะ</div>
                            <div class="text-[9px] text-slate-400 truncate">เกณฑ์ AUN-QA 25 ข้อ</div>
                        </div>
                    </button>

                    <button type="button" onclick="goToStep(4)" id="stepTab4" class="step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-white border-slate-200 text-slate-600 hover:border-slate-300 min-w-0">
                        <span class="step-badge w-6 h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px] font-bold shrink-0">4</span>
                        <div class="truncate min-w-0">
                            <div class="truncate text-[10.5px] sm:text-[11px] leading-tight font-semibold">4. ข้อเสนอแนะ</div>
                            <div class="text-[9px] text-slate-400 truncate">สรุป & บันทึกส่ง</div>
                        </div>
                    </button>
                </div>
            </div>

            <!-- FORM START -->
            <form id="graduateSurveyForm" onsubmit="handleSurveySubmit(event)" novalidate>
                <input type="hidden" name="alumni_id" id="field_alumni_id" value="<?= htmlspecialchars($loggedInStudent['id'] ?? '') ?>">

                <!-- ======================================================== -->
                <!-- ขั้นตอนที่ 1: ข้อมูลขึ้นทะเบียนศิษย์เก่าและที่ทำงาน -->
                <!-- ======================================================== -->
                <div id="stepSection1" class="step-container space-y-6">

                    <?php if ($alreadySubmittedSurvey): ?>
                    <!-- แจ้งเตือนกรณีเคยทำแบบสอบถามแล้ว -->
                    <div class="p-4 sm:p-5 rounded-3xl bg-emerald-50 border border-emerald-200 text-emerald-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-emerald-600 text-white flex items-center justify-center text-xl shrink-0 shadow-xs">
                                <i class="ph-bold ph-check"></i>
                            </span>
                            <div>
                                <span class="font-bold text-sm block">ท่านเคยตอบแบบสอบถามภาวะการมีงานทำรอบนี้เรียบร้อยแล้ว</span>
                                <span class="text-xs text-emerald-800">บันทึกข้อมูลเมื่อวันที่ <?= date('d/m/Y H:i', strtotime($lastSurveyTime)) ?> น. (ท่านสามารถตรวจทานและอัปเดตข้อมูลใหม่ได้)</span>
                            </div>
                        </div>
                        <span class="px-3 py-1 rounded-full bg-emerald-200 text-emerald-900 font-bold text-xs shrink-0 self-start sm:self-center">ส่งแบบสอบถามแล้ว</span>
                    </div>
                    <?php elseif (!empty($loggedInStudent) && !empty($_GET['from']) && $_GET['from'] === 'alumni_reg'): ?>
                    <!-- แจ้งเตือนกรณีเด้งมาจากหน้าขึ้นทะเบียนศิษย์เก่า (alumni.php) -->
                    <div class="p-4 sm:p-5 rounded-3xl bg-gradient-to-r from-orange-50 via-amber-50 to-orange-50 border border-orange-200/90 text-orange-950 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 shadow-xs">
                        <div class="flex items-center gap-3">
                            <span class="w-10 h-10 rounded-2xl bg-gradient-to-tr from-orange-600 to-amber-500 text-white flex items-center justify-center text-xl shrink-0 shadow-xs">
                                <i class="ph-bold ph-sparkle"></i>
                            </span>
                            <div>
                                <span class="font-bold text-sm block">ดึงข้อมูลจากทำเนียบศิษย์เก่าสำเร็จ! 🎉</span>
                                <span class="text-xs text-orange-900 leading-relaxed">ระบบได้กรอกข้อมูลส่วนตัวและสถานที่ทำงานที่ท่านเพิ่งบันทึกมาให้เรียบร้อยแล้ว โปรดตรวจทานแล้วคลิก <strong>ถัดไป</strong> เพื่อตอบแบบสอบถามได้เลยครับ</span>
                            </div>
                        </div>
                        <button type="button" onclick="goToStep(2)" class="px-4 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white font-bold text-xs shrink-0 shadow-xs flex items-center gap-1.5 transition-all self-start sm:self-center">
                            <span>ไปสเต็ป 2 ทันที</span>
                            <i class="ph-bold ph-arrow-right"></i>
                        </button>
                    </div>
                    <?php endif; ?>

                    <?php if ($isAdmin): ?>
                    <!-- Auto-fill Quick Search (Admin only) -->
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-5 sm:p-6 shadow-sm">
                        <div class="flex items-start justify-between gap-4 flex-col sm:flex-row">
                            <div>
                                <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                                    <i class="ph-bold ph-magic-wand text-orange-600 text-lg"></i>
                                    <span>ค้นหาและดึงข้อมูลเดิมอัตโนมัติ (Fast-Track - สำหรับเจ้าหน้าที่)</span>
                                </h3>
                                <p class="text-xs text-slate-500 mt-1">กรอกรหัสนักศึกษาหรือเลขบัตรประชาชน ระบบจะดึงข้อมูลประวัติขึ้นมาให้ตรวจสอบทันที</p>
                            </div>
                            <div class="w-full sm:w-auto flex items-center gap-2">
                                <input type="text" id="lookupQuery" placeholder="รหัสนักศึกษา / เลขบัตร ปชช." 
                                       value="<?= htmlspecialchars($loggedInStudent['student_id'] ?? '') ?>"
                                       onkeydown="if(event.key==='Enter'){event.preventDefault();performStudentLookup();}"
                                       class="w-full sm:w-56 px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                <button type="button" onclick="performStudentLookup()" id="btnLookup"
                                        class="px-4 py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs sm:text-sm font-medium transition-colors shrink-0 flex items-center gap-1.5 shadow-sm">
                                    <i class="ph-bold ph-magnifying-glass"></i>
                                    <span>ค้นหา</span>
                                </button>
                            </div>
                        </div>
                        <div id="lookupNotice" class="hidden mt-3 text-xs p-3 rounded-xl"></div>
                    </div>
                    <?php endif; ?>

                    <!-- Fast-Track Verified Summary Card -->
                    <div id="fastTrackCard" class="<?= $loggedInStudent ? '' : 'hidden' ?> bg-gradient-to-br from-emerald-500/10 via-teal-500/10 to-emerald-500/5 border-2 border-emerald-500/40 rounded-3xl p-6 shadow-sm transition-all duration-300">
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3.5">
                                <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-emerald-600 to-teal-500 text-white flex items-center justify-center text-2xl shadow-md shrink-0">
                                    <i class="ph-bold ph-seal-check"></i>
                                </div>
                                <div>
                                    <div class="flex items-center gap-2 mb-1">
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-bold flex items-center gap-1">
                                            <i class="ph-bold ph-check"></i> ดึงข้อมูลสำเร็จ
                                        </span>
                                        <span class="text-xs text-slate-500 font-mono" id="cardStudentId"><?= htmlspecialchars($loggedInStudent['student_id'] ?? '-') ?></span>
                                    </div>
                                    <h3 class="text-base sm:text-xl font-bold text-slate-900" id="cardStudentName"><?= htmlspecialchars(($loggedInStudent['prefix'] ?? '') . ' ' . ($loggedInStudent['first_name'] ?? '') . ' ' . ($loggedInStudent['last_name'] ?? '')) ?></h3>
                                    <p class="text-xs text-slate-600 font-medium" id="cardMajor"><?= htmlspecialchars(!empty($loggedInStudent['major']) ? 'สาขาวิชา ' . $loggedInStudent['major'] : 'คณะเทคโนโลยีดิจิทัล') ?></p>
                                </div>
                            </div>

                            <button type="button" onclick="goToStep(2)"
                                    class="px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white font-bold text-xs shadow-md shadow-emerald-600/20 flex items-center justify-center gap-2 transition-all shrink-0">
                                <i class="ph-bold ph-arrow-right"></i>
                                <span>ข้อมูลถูกต้อง ไปสเต็ป 2 ทันที ⚡</span>
                            </button>
                        </div>
                    </div>

                    <!-- Form Card: ข้อมูลส่วนตัวและขึ้นทะเบียนศิษย์เก่า -->
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-orange-600 text-white text-xs font-bold flex items-center justify-center">1.1</span>
                                <h2 class="font-display font-semibold text-slate-900 text-base sm:text-lg">ข้อมูลส่วนตัวและขึ้นทะเบียนศิษย์เก่า</h2>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">สเต็ป 1 จาก 4</span>
                        </div>

                        <div class="p-6 sm:p-8 space-y-6">
                            <!-- เพศ & คำนำหน้า & ชื่อ-สกุล & ชื่อเล่น -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-12 gap-3 sm:gap-4">
                                <div class="sm:col-span-1 md:col-span-3 xl:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">เพศ <span class="text-rose-500">*</span></label>
                                    <div class="grid grid-cols-2 gap-2">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="gender" value="male" class="sr-only peer" checked>
                                            <div class="py-2 text-center text-xs rounded-xl border border-slate-200 peer-checked:border-orange-600 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-medium transition-all">
                                                ชาย
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="gender" value="female" class="sr-only peer">
                                            <div class="py-2 text-center text-xs rounded-xl border border-slate-200 peer-checked:border-orange-600 peer-checked:bg-orange-50 peer-checked:text-orange-700 font-medium transition-all">
                                                หญิง
                                            </div>
                                        </label>
                                    </div>
                                </div>
                                <div class="sm:col-span-1 md:col-span-2 xl:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">คำนำหน้า</label>
                                    <select name="prefix" id="field_prefix" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                        <option value="นาย">นาย</option>
                                        <option value="นาง">นาง</option>
                                        <option value="นางสาว">นางสาว</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-1 md:col-span-3 xl:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ชื่อจริง <span class="text-rose-500">*</span></label>
                                    <input type="text" name="first_name" id="field_first_name"
                                           value="<?= htmlspecialchars($loggedInStudent['firstname'] ?? '') ?>"
                                           placeholder="ชื่อจริง"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div class="sm:col-span-1 md:col-span-4 xl:col-span-3">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">นามสกุล <span class="text-rose-500">*</span></label>
                                    <input type="text" name="last_name" id="field_last_name"
                                           value="<?= htmlspecialchars($loggedInStudent['lastname'] ?? '') ?>"
                                           placeholder="นามสกุล"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div class="sm:col-span-2 md:col-span-12 xl:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ชื่อเล่น</label>
                                    <input type="text" name="nickname" id="field_nickname"
                                           value="<?= htmlspecialchars($loggedInStudent['nickname'] ?? '') ?>"
                                           placeholder="เช่น บอล, แนน"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                            </div>

                            <!-- รหัสนักศึกษา & เลขบัตรประชาชน -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">รหัสนักศึกษา (ยืนยันจากทำเนียบศิษย์เก่า)</label>
                                    <input type="text" name="student_id" id="field_student_id"
                                           value="<?= htmlspecialchars($loggedInStudent['student_id'] ?? '') ?>"
                                           <?= !empty($loggedInStudent['student_id']) ? 'readonly' : '' ?>
                                           placeholder="เช่น 651413006"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 <?= !empty($loggedInStudent['student_id']) ? 'bg-slate-50 cursor-not-allowed font-semibold text-slate-700' : '' ?> focus:outline-none focus:ring-2 focus:ring-orange-500 font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">เลขประจำตัวประชาชน (13 หลัก)</label>
                                    <input type="text" name="citizen_id" id="field_citizen_id" maxlength="13"
                                           value="<?= htmlspecialchars($loggedInStudent['citizen_id'] ?? '') ?>"
                                           <?= !empty($loggedInStudent['citizen_id']) ? 'readonly' : '' ?>
                                           placeholder="13 หลัก เพื่อยืนยันตัวตนในทำเนียบศิษย์เก่า"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 <?= !empty($loggedInStudent['citizen_id']) ? 'bg-slate-50 cursor-not-allowed font-semibold text-slate-700' : '' ?> focus:outline-none focus:ring-2 focus:ring-orange-500 font-mono">
                                </div>
                            </div>

                            <!-- ภาคการศึกษา & สาขาวิชา & วุฒิ & หลักสูตร -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ประเภทการศึกษา <span class="text-rose-500">*</span></label>
                                    <select name="study_type" id="field_study_type" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                        <option value="regular">ภาคปกติ</option>
                                        <option value="special">ภาคสมทบ (เรียน ส.-อา.)</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">สาขาวิชาที่สำเร็จการศึกษา <span class="text-rose-500">*</span></label>
                                    <?php $curMajor = $loggedInStudent['major'] ?? ''; ?>
                                    <select name="major" id="field_major" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                        <option value="">-- เลือกสาขาวิชา --</option>
                                        <optgroup label="หลักสูตรปัจจุบัน (คณะเทคโนโลยีดิจิทัล)">
                                            <option value="วิศวกรรมคอมพิวเตอร์" <?= (stripos($curMajor, 'วิศวกรรมคอมพิวเตอร์') !== false) ? 'selected' : '' ?>>วิศวกรรมคอมพิวเตอร์</option>
                                            <option value="วิทยาการคอมพิวเตอร์" <?= (stripos($curMajor, 'วิทยาการคอมพิวเตอร์') !== false) ? 'selected' : '' ?>>วิทยาการคอมพิวเตอร์</option>
                                            <option value="เทคโนโลยีสารสนเทศ" <?= (stripos($curMajor, 'เทคโนโลยีสารสนเทศ') !== false) ? 'selected' : '' ?>>เทคโนโลยีสารสนเทศ</option>
                                            <option value="เทคโนโลยีสื่อดิจิทัล" <?= (stripos($curMajor, 'เทคโนโลยีสื่อดิจิทัล') !== false) ? 'selected' : '' ?>>เทคโนโลยีสื่อดิจิทัล</option>
                                            <option value="สื่อศิลปะและการออกแบบ" <?= (stripos($curMajor, 'สื่อศิลปะและการออกแบบ') !== false) ? 'selected' : '' ?>>สื่อศิลปะและการออกแบบ</option>
                                            <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ" <?= (stripos($curMajor, 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ') !== false) ? 'selected' : '' ?>>เทคโนโลยีดิจิทัลเพื่อธุรกิจ</option>
                                            <option value="เทคโนโลยีปัญญาประดิษฐ์" <?= (stripos($curMajor, 'เทคโนโลยีปัญญาประดิษฐ์') !== false) ? 'selected' : '' ?>>เทคโนโลยีปัญญาประดิษฐ์</option>
                                        </optgroup>
                                        <optgroup label="หลักสูตรเดิม / อื่นๆ">
                                            <option value="กราฟิกดีไซน์" <?= (stripos($curMajor, 'กราฟิกดีไซน์') !== false) ? 'selected' : '' ?>>กราฟิกดีไซน์</option>
                                            <option value="คอมพิวเตอร์ธุรกิจ" <?= (stripos($curMajor, 'คอมพิวเตอร์ธุรกิจ') !== false) ? 'selected' : '' ?>>คอมพิวเตอร์ธุรกิจ</option>
                                            <option value="เทคโนโลยีคอมพิวเตอร์อุตสาหกรรม" <?= (stripos($curMajor, 'เทคโนโลยีคอมพิวเตอร์อุตสาหกรรม') !== false) ? 'selected' : '' ?>>เทคโนโลยีคอมพิวเตอร์อุตสาหกรรม</option>
                                            <option value="เทคโนโลยีสารสนเทศ (มหาบัณฑิต)" <?= (stripos($curMajor, 'มหาบัณฑิต') !== false) ? 'selected' : '' ?>>เทคโนโลยีสารสนเทศ (มหาบัณฑิต)</option>
                                            <option value="อื่นๆ" <?= ($curMajor === 'อื่นๆ') ? 'selected' : '' ?>>อื่นๆ</option>
                                        </optgroup>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">วุฒิการศึกษา</label>
                                    <input type="text" name="degree" value="วท.บ." class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 bg-slate-50 font-medium">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">หลักสูตร</label>
                                    <input type="text" name="curriculum_type" value="ปริญญาตรี 4 ปี" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 bg-slate-50 font-medium">
                                </div>
                            </div>

                            <!-- เกรดเฉลี่ย & ปีที่สำเร็จการศึกษา -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">เกรดเฉลี่ยสะสม (GPA)</label>
                                    <input type="number" step="0.01" min="0" max="4.00" name="gpa" id="field_gpa"
                                           value="<?= htmlspecialchars($loggedInStudent['gpa'] ?? '') ?>"
                                           placeholder="เช่น 3.25"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ปีที่สำเร็จการศึกษา (พ.ศ.)</label>
                                    <input type="text" name="graduation_year" id="field_graduation_year"
                                           value="<?= htmlspecialchars($loggedInStudent['graduation_year'] ?? (date('Y') + 543)) ?>"
                                           placeholder="เช่น 2566, 2567"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 font-mono">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Card: ข้อมูลการทำงานปัจจุบันสำหรับทำเนียบศิษย์เก่า -->
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-orange-600 text-white text-xs font-bold flex items-center justify-center">1.2</span>
                                <h2 class="font-display font-semibold text-slate-900 text-base sm:text-lg">ข้อมูลการประกอบอาชีพและที่ทำงาน</h2>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">ทำเนียบศิษย์เก่า</span>
                        </div>

                        <div class="p-6 sm:p-8 space-y-6">
                            <!-- สถานะการทำงานปัจจุบัน -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-2">สถานะการทำงานปัจจุบัน <span class="text-rose-500">*</span></label>
                                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2 sm:gap-2.5">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="employment_status" value="employed" <?= ($mappedEmploymentStatus === 'employed') ? 'checked' : '' ?> onchange="toggleEmploymentStatus(this.value)" class="sr-only peer">
                                        <div class="p-3 text-center rounded-xl border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 font-medium text-xs transition-all h-full flex flex-col items-center justify-center">
                                            <span class="text-base mb-1">💼</span>
                                            <span>มีงานทำแล้ว</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="employment_status" value="business_owner" <?= ($mappedEmploymentStatus === 'business_owner') ? 'checked' : '' ?> onchange="toggleEmploymentStatus(this.value)" class="sr-only peer">
                                        <div class="p-3 text-center rounded-xl border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 font-medium text-xs transition-all h-full flex flex-col items-center justify-center">
                                            <span class="text-base mb-1">🏢</span>
                                            <span>ธุรกิจส่วนตัว</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="employment_status" value="freelance" <?= ($mappedEmploymentStatus === 'freelance') ? 'checked' : '' ?> onchange="toggleEmploymentStatus(this.value)" class="sr-only peer">
                                        <div class="p-3 text-center rounded-xl border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 font-medium text-xs transition-all h-full flex flex-col items-center justify-center">
                                            <span class="text-base mb-1">💻</span>
                                            <span>อาชีพอิสระ (Freelance)</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="employment_status" value="studying" <?= ($mappedEmploymentStatus === 'studying') ? 'checked' : '' ?> onchange="toggleEmploymentStatus(this.value)" class="sr-only peer">
                                        <div class="p-3 text-center rounded-xl border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 font-medium text-xs transition-all h-full flex flex-col items-center justify-center">
                                            <span class="text-base mb-1">🎓</span>
                                            <span>กำลังศึกษาต่อ</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer col-span-2 sm:col-span-1 lg:col-span-1">
                                        <input type="radio" name="employment_status" value="unemployed" <?= ($mappedEmploymentStatus === 'unemployed') ? 'checked' : '' ?> onchange="toggleEmploymentStatus(this.value)" class="sr-only peer">
                                        <div class="p-3 text-center rounded-xl border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 peer-checked:text-emerald-800 font-medium text-xs transition-all h-full flex flex-col items-center justify-center">
                                            <span class="text-base mb-1">⏳</span>
                                            <span>กำลังหางานทำ</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- ชื่อที่ทำงาน & ตำแหน่งงาน -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ชื่อหน่วยงาน / บริษัท / องค์กรที่ทำงาน</label>
                                    <input type="text" name="workplace_name" id="field_workplace_name"
                                           value="<?= htmlspecialchars($loggedInStudent['current_company'] ?? '') ?>"
                                           placeholder="เช่น บริษัท ดิจิทัล โซลูชั่น จำกัด"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ตำแหน่งงานปัจจุบัน</label>
                                    <input type="text" name="job_position" id="field_job_position"
                                           value="<?= htmlspecialchars($loggedInStudent['current_job_title'] ?? '') ?>"
                                           placeholder="เช่น Software Engineer, UX/UI Designer"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                            </div>

                            <!-- จังหวัดที่ทำงาน & ช่วงเงินเดือน -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">จังหวัดที่ปฏิบัติงาน</label>
                                    <input type="text" name="work_province" id="field_work_province"
                                           value="<?= htmlspecialchars($loggedInStudent['work_province'] ?? '') ?>"
                                           placeholder="เช่น เชียงราย, เชียงใหม่, กรุงเทพฯ"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ช่วงเงินเดือนแรกรับ / ปัจจุบัน</label>
                                    <select name="salary_range" id="field_salary_range" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                        <option value="">-- ระบุช่วงเงินเดือน --</option>
                                        <?php
                                        $salaries = ['ต่ำกว่า 15,000 บาท', '15,001 - 20,000 บาท', '20,001 - 30,000 บาท', '30,001 - 50,000 บาท', 'มากกว่า 50,000 บาท'];
                                        $curSal = $loggedInStudent['salary_range'] ?? '';
                                        foreach ($salaries as $sal) {
                                            $sel = ($curSal === $sal) ? 'selected' : '';
                                            echo "<option value=\"$sal\" $sel>$sal</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">สายอาชีพ (Career Field)</label>
                                    <select name="career_field" id="field_career_field" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                        <option value="">-- เลือกสายอาชีพ --</option>
                                        <?php
                                        $cFields = [
                                            'Software Development' => 'Software & App Development',
                                            'Network & Infrastructure' => 'Network & Cloud Infrastructure',
                                            'Data & AI' => 'Data Analytics & AI',
                                            'Digital Media & Creative' => 'Digital Media & Graphic Creative',
                                            'IT Support & Management' => 'IT Support & Systems',
                                            'Business & Marketing' => 'Digital Business & Marketing',
                                            'Other' => 'สายงานอื่นๆ'
                                        ];
                                        $curCf = $loggedInStudent['career_field'] ?? '';
                                        foreach ($cFields as $val => $label) {
                                            $sel = ($curCf === $val) ? 'selected' : '';
                                            echo "<option value=\"$val\" $sel>$label</option>";
                                        }
                                        ?>
                                    </select>
                                </div>
                            </div>

                            <!-- ที่อยู่องค์กร & เบอร์โทรที่ทำงาน -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div class="sm:col-span-2">
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">ที่อยู่ที่ทำงาน (ตำบล อำเภอ จังหวัด)</label>
                                    <input type="text" name="workplace_address" id="field_workplace_address"
                                           value="<?= htmlspecialchars($loggedInStudent['workplace_address'] ?? '') ?>"
                                           placeholder="เช่น ต.บ้านดู่ อ.เมือง จ.เชียงราย"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">เบอร์โทรศัพท์ที่ทำงาน</label>
                                    <input type="text" name="workplace_phone" id="field_workplace_phone"
                                           placeholder="เช่น 053-123456"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Form Card: ช่องทางติดต่อ & เครือข่ายศิษย์เก่า (Alumni Network) -->
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-orange-600 text-white text-xs font-bold flex items-center justify-center">1.3</span>
                                <h2 class="font-display font-semibold text-slate-900 text-base sm:text-lg">ช่องทางติดต่อ & การมีส่วนร่วมในเครือข่ายศิษย์เก่า</h2>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">Mentorship & Network</span>
                        </div>

                        <div class="p-6 sm:p-8 space-y-6">
                            <!-- เบอร์โทร & อีเมลส่วนตัว -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">เบอร์โทรศัพท์มือถือส่วนตัว <span class="text-rose-500">*</span></label>
                                    <input type="text" name="contact_phone" id="field_contact_phone"
                                           value="<?= htmlspecialchars($loggedInStudent['phone'] ?? '') ?>"
                                           placeholder="เช่น 081-234-5678"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500 font-mono">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">อีเมลติดต่อ (E-mail) <span class="text-rose-500">*</span></label>
                                    <input type="email" name="contact_email" id="field_contact_email"
                                           value="<?= htmlspecialchars($loggedInStudent['email'] ?? '') ?>"
                                           placeholder="เช่น example@crru.ac.th"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                            </div>

                            <!-- โซเชียลมีเดีย -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Facebook</label>
                                    <input type="text" name="social_facebook" id="field_social_facebook"
                                           value="<?= htmlspecialchars($loggedInStudent['social_facebook'] ?? '') ?>"
                                           placeholder="Facebook URL หรือชื่อโปรไฟล์"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">Line ID</label>
                                    <input type="text" name="social_line" id="field_social_line"
                                           value="<?= htmlspecialchars($loggedInStudent['social_line'] ?? '') ?>"
                                           placeholder="Line ID สำหรับติดต่อ"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-slate-700 mb-1.5">LinkedIn</label>
                                    <input type="text" name="social_linkedin" id="field_social_linkedin"
                                           value="<?= htmlspecialchars($loggedInStudent['social_linkedin'] ?? '') ?>"
                                           placeholder="LinkedIn Profile URL"
                                           class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                            </div>

                            <!-- ทักษะความเชี่ยวชาญ -->
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 mb-1.5">ทักษะ / เทคโนโลยีที่มีความเชี่ยวชาญ (Skills)</label>
                                <input type="text" name="skills" id="field_skills"
                                       value="<?= htmlspecialchars($loggedInStudent['skills'] ?? '') ?>"
                                       placeholder="เช่น JavaScript, React, PHP, Python, Docker, Figma, Data Analysis"
                                       class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                            </div>

                            <!-- Mentorship Checkbox -->
                            <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200/80 space-y-3">
                                <div class="text-xs font-bold text-orange-950 flex items-center gap-1.5">
                                    <i class="ph-bold ph-handshake text-orange-600 text-base"></i>
                                    <span>ความร่วมมือกับคณะและเครือข่ายรุ่นน้อง (Alumni Engagement)</span>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="can_mentor" value="1" <?= (!empty($loggedInStudent['can_mentor'])) ? 'checked' : '' ?> class="rounded text-orange-600 focus:ring-orange-500">
                                        <span class="text-slate-800 font-medium">ยินดีเป็นพี่เลี้ยง (Mentor) ให้คำปรึกษารุ่นน้อง</span>
                                    </label>
                                    <label class="flex items-center gap-2 cursor-pointer">
                                        <input type="checkbox" name="can_speaker" value="1" <?= (!empty($loggedInStudent['can_speaker'])) ? 'checked' : '' ?> class="rounded text-orange-600 focus:ring-orange-500">
                                        <span class="text-slate-800 font-medium">ยินดีเป็นวิทยากรบรรยายพิเศษ / แชร์ประสบการณ์</span>
                                    </label>
                                </div>
                                <div>
                                    <input type="text" name="mentor_topics" id="field_mentor_topics"
                                           value="<?= htmlspecialchars($loggedInStudent['mentor_topics'] ?? '') ?>"
                                           placeholder="หัวข้อที่พร้อมให้คำแนะนำ เช่น การเตรียม Portfolio, สัมภาษณ์งานสาย Dev"
                                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-orange-200 bg-white">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 1 Navigation Action Bar -->
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4 pt-4 border-t border-slate-100">
                        <div class="text-xs text-slate-500 flex items-center justify-center sm:justify-start gap-1.5">
                            <i class="ph-bold ph-shield-check text-emerald-600"></i>
                            <span>ตรวจสอบข้อมูลเรียบร้อย คลิกถัดไปเพื่อตอบข้อมูลการทำงาน</span>
                        </div>
                        <button type="button" onclick="goToStep(2)"
                                class="w-full sm:w-auto px-7 py-3.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 text-white font-bold text-sm rounded-2xl transition-all shadow-md shadow-orange-500/20 flex items-center justify-center gap-2">
                            <span>ถัดไป: สเต็ป 2 (ภาวะการมีงานทำ)</span>
                            <i class="ph-bold ph-arrow-right text-base"></i>
                        </button>
                    </div>

                </div>
                <!-- END STEP 1 -->


                <!-- ======================================================== -->
                <!-- ขั้นตอนที่ 2: การสมัครงานและภาวะการมีงานทำ -->
                <!-- ======================================================== -->
                <div id="stepSection2" class="step-container hidden space-y-6">

                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-orange-600 text-white text-xs font-bold flex items-center justify-center">2</span>
                                <h2 class="font-display font-semibold text-slate-900 text-base sm:text-lg">ข้อมูลการสมัครงานและภาวะการมีงานทำ</h2>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">สเต็ป 2 จาก 4</span>
                        </div>

                        <div class="p-6 sm:p-8 space-y-8">
                            <!-- ข้อ 9: ได้ไปสมัครงานหรือไม่ -->
                            <div class="space-y-3">
                                <label class="block text-sm font-bold text-slate-900">
                                    9. เมื่อสำเร็จการศึกษาแล้ว ท่านได้ไปสมัครงานหรือไม่ <span class="text-rose-500">*</span>
                                </label>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <label class="cursor-pointer">
                                        <input type="radio" name="applied_job" id="applied_job_yes" value="yes" checked onchange="toggleAppliedJobSection(this.value)" class="sr-only peer">
                                        <div class="p-3.5 rounded-xl border border-slate-200 peer-checked:border-orange-600 peer-checked:bg-orange-50 peer-checked:text-orange-900 text-xs font-medium transition-colors flex items-center justify-between">
                                            <span>✅ ได้ไปสมัครงาน</span>
                                            <i class="ph-bold ph-check text-orange-600"></i>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="applied_job" id="applied_job_no" value="no" onchange="toggleAppliedJobSection(this.value)" class="sr-only peer">
                                        <div class="p-3.5 rounded-xl border border-slate-200 peer-checked:border-orange-600 peer-checked:bg-orange-50 peer-checked:text-orange-900 text-xs font-medium transition-colors flex items-center justify-between">
                                            <span>❌ ไม่ได้ไปสมัครงาน (เช่น ศึกษาต่อ / ช่วยธุรกิจที่บ้าน / รอสอบ)</span>
                                            <i class="ph-bold ph-check text-orange-600 hidden peer-checked:inline"></i>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- รายละเอียดการสมัครงาน (จำนวนแห่ง & ระยะเวลา) - แสดงเมื่อเลือก "ได้ไปสมัครงาน" -->
                            <div id="appliedDetailsBlock" class="p-5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-5">
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">จำนวนแห่งที่ได้ยื่นใบสมัคร:</label>
                                        <select name="applied_places_count" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300">
                                            <option value="1">1 แห่ง</option>
                                            <option value="2-3">2 - 3 แห่ง</option>
                                            <option value="4-5">4 - 5 แห่ง</option>
                                            <option value="more_than_5">มากกว่า 5 แห่ง</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1.5">ระยะเวลาที่ใช้ในการหางานทำ:</label>
                                        <select name="job_search_duration" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300">
                                            <option value="before_grad">ได้งานทำก่อนสำเร็จการศึกษา / ได้งานทันที</option>
                                            <option value="1-3_months">1 - 3 เดือน</option>
                                            <option value="4-6_months">4 - 6 เดือน</option>
                                            <option value="7-12_months">7 - 12 เดือน</option>
                                            <option value="more_than_1_year">มากกว่า 1 ปี</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- ข้อ 10: ปัญหาในการหางานทำ - แสดงเมื่อเลือก "ได้ไปสมัครงาน" -->
                            <div id="jobSearchProblemBlock" class="space-y-3">
                                <label class="block text-sm font-bold text-slate-900">
                                    10. ในการหางานทำ ท่านพบปัญหาอุปสรรคหรือไม่
                                </label>
                                <div class="space-y-2 text-xs">
                                    <label class="flex items-center gap-2.5 cursor-pointer p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors">
                                        <input type="checkbox" name="job_search_has_problems" id="noProblemChk" value="no" onchange="handleNoProblemCheckbox(this)" class="rounded text-orange-600 focus:ring-orange-500">
                                        <span class="font-semibold text-emerald-700">ไม่พบปัญหาอุปสรรค</span>
                                    </label>
                                    <div id="jobProblemsList" class="grid grid-cols-1 sm:grid-cols-2 gap-2 pt-1">
                                        <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                            <input type="checkbox" name="job_search_problems[]" value="ขาดประสบการณ์" class="problem-chk rounded text-orange-600">
                                            <span>ขาดประสบการณ์ในการทำงาน</span>
                                        </label>
                                        <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                            <input type="checkbox" name="job_search_problems[]" value="ทักษะภาษาต่างประเทศ" class="problem-chk rounded text-orange-600">
                                            <span>ทักษะภาษาต่างประเทศยังไม่เพียงพอ</span>
                                        </label>
                                        <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                            <input type="checkbox" name="job_search_problems[]" value="ค่าตอบแทนต่ำ" class="problem-chk rounded text-orange-600">
                                            <span>ค่าตอบแทนต่ำกว่าที่คาดหวัง</span>
                                        </label>
                                        <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                            <input type="checkbox" name="job_search_problems[]" value="แหล่งงานไกลบ้าน" class="problem-chk rounded text-orange-600">
                                            <span>แหล่งงานอยู่ไกลภูมิลำเนา</span>
                                        </label>
                                    </div>
                                    <input type="text" name="job_search_problem_other" placeholder="ปัญหาอื่นๆ (ถ้ามี โปรดระบุ)"
                                           class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300">
                                </div>
                            </div>

                            <!-- กรณีเลือก "ไม่ได้ไปสมัครงาน": ระบุเหตุผล -->
                            <div id="notAppliedReasonBlock" class="hidden p-5 rounded-2xl bg-amber-50/60 border border-amber-200/80 space-y-4">
                                <div>
                                    <label class="block text-xs font-bold text-amber-950 mb-1">
                                        โปรดระบุเหตุผลที่ไม่ได้ไปสมัครงาน: <span class="text-rose-500">*</span>
                                    </label>
                                    <p class="text-[11px] text-amber-800/80 mb-3">
                                        (เลือกเหตุผลหลักของท่าน กล่องข้อมูลศึกษาต่อจะแสดงเฉพาะกรณีที่เลือกศึกษาต่อเท่านั้น)
                                    </p>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2.5">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="not_applied_reason" value="studying" onchange="toggleNotAppliedReason(this.value)" class="sr-only peer">
                                            <div class="p-3 rounded-xl border border-amber-200/90 bg-white hover:bg-amber-100/50 peer-checked:border-amber-600 peer-checked:bg-amber-100/80 font-semibold text-xs text-slate-800 transition-all flex items-center justify-between">
                                                <span>🎓 กำลังศึกษาต่อในระดับที่สูงขึ้น</span>
                                                <i class="ph-bold ph-check text-amber-700 hidden peer-checked:inline"></i>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="not_applied_reason" value="family_business" onchange="toggleNotAppliedReason(this.value)" class="sr-only peer">
                                            <div class="p-3 rounded-xl border border-amber-200/90 bg-white hover:bg-amber-100/50 peer-checked:border-amber-600 peer-checked:bg-amber-100/80 font-semibold text-xs text-slate-800 transition-all flex items-center justify-between">
                                                <span>🏢 ช่วยกิจการ / ธุรกิจครอบครัว</span>
                                                <i class="ph-bold ph-check text-amber-700 hidden peer-checked:inline"></i>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="not_applied_reason" value="exam_prep" onchange="toggleNotAppliedReason(this.value)" class="sr-only peer">
                                            <div class="p-3 rounded-xl border border-amber-200/90 bg-white hover:bg-amber-100/50 peer-checked:border-amber-600 peer-checked:bg-amber-100/80 font-semibold text-xs text-slate-800 transition-all flex items-center justify-between">
                                                <span>📚 เตรียมตัวสอบบรรจุ / สอบ ก.พ. / สอบราชการ</span>
                                                <i class="ph-bold ph-check text-amber-700 hidden peer-checked:inline"></i>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="not_applied_reason" value="military" onchange="toggleNotAppliedReason(this.value)" class="sr-only peer">
                                            <div class="p-3 rounded-xl border border-amber-200/90 bg-white hover:bg-amber-100/50 peer-checked:border-amber-600 peer-checked:bg-amber-100/80 font-semibold text-xs text-slate-800 transition-all flex items-center justify-between">
                                                <span>🎖️ รอเกณฑ์ทหาร / รับราชการทหาร</span>
                                                <i class="ph-bold ph-check text-amber-700 hidden peer-checked:inline"></i>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="not_applied_reason" value="resting" onchange="toggleNotAppliedReason(this.value)" class="sr-only peer">
                                            <div class="p-3 rounded-xl border border-amber-200/90 bg-white hover:bg-amber-100/50 peer-checked:border-amber-600 peer-checked:bg-amber-100/80 font-semibold text-xs text-slate-800 transition-all flex items-center justify-between">
                                                <span>🏖️ ยังไม่ประสงค์จะทำงาน / อยู่ระหว่างพักผ่อน</span>
                                                <i class="ph-bold ph-check text-amber-700 hidden peer-checked:inline"></i>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="not_applied_reason" value="other" onchange="toggleNotAppliedReason(this.value)" class="sr-only peer">
                                            <div class="p-3 rounded-xl border border-amber-200/90 bg-white hover:bg-amber-100/50 peer-checked:border-amber-600 peer-checked:bg-amber-100/80 font-semibold text-xs text-slate-800 transition-all flex items-center justify-between">
                                                <span>📝 อื่นๆ (โปรดระบุ)</span>
                                                <i class="ph-bold ph-check text-amber-700 hidden peer-checked:inline"></i>
                                            </div>
                                        </label>
                                    </div>
                                    <div id="notAppliedOtherDetail" class="hidden pt-3">
                                        <input type="text" name="not_applied_reason_other" id="field_not_applied_other"
                                               placeholder="ระบุเหตุผลอื่นๆ เช่น บวชเรียน, มีภารกิจส่วนตัว ฯลฯ"
                                               class="w-full px-3.5 py-2 text-xs rounded-xl border border-amber-300 bg-white focus:outline-none focus:ring-2 focus:ring-amber-500">
                                    </div>
                                </div>
                            </div>

                            <!-- กล่องข้อมูลการศึกษาต่อ: จะแสดง "เฉพาะ" เมื่อเลือกเหตุผลเป็น "กำลังศึกษาต่อ" เท่านั้น -->
                            <div id="studyingDetailsBlock" class="hidden p-5 rounded-2xl bg-amber-50/80 border border-amber-300/80 space-y-4">
                                <h3 class="text-xs font-bold text-amber-950 flex items-center gap-2">
                                    <i class="ph-bold ph-graduation-cap text-base text-amber-600"></i>
                                    <span>ข้อมูลการศึกษาต่อ</span>
                                    <span class="text-[11px] font-normal text-amber-800">(ระบุข้อมูลสถาบันและสาขาวิชาที่ท่านกำลังศึกษาต่อ)</span>
                                </h3>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">สาขาวิชาที่ศึกษาต่อ:</label>
                                        <input type="text" name="study_new_major" placeholder="เช่น วิทยาการข้อมูล, MBA, วิศวกรรมคอมพิวเตอร์"
                                               class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">สถาบันการศึกษา:</label>
                                        <input type="text" name="study_institution" placeholder="เช่น มหาวิทยาลัยราชภัฏเชียงราย, มช., มฟล."
                                               class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">ระดับการศึกษา:</label>
                                        <select name="study_degree_level" class="w-full px-3 py-2 text-xs rounded-xl border border-slate-300 focus:outline-none">
                                            <option value="ปริญญาโท">ปริญญาโท</option>
                                            <option value="ปริญญาเอก">ปริญญาเอก</option>
                                            <option value="ประกาศนียบัตรบัณฑิต">ประกาศนียบัตรบัณฑิต</option>
                                            <option value="อื่นๆ">อื่นๆ</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <!-- กล่องแจ้งเตือนเมื่อข้ามคำถามเกี่ยวกับการทำงาน -->
                            <div id="noJobNoticeBlock" class="hidden p-5 rounded-2xl bg-sky-50 border border-sky-200 text-sky-900 space-y-2">
                                <div class="flex items-center gap-2 font-bold text-xs sm:text-sm text-sky-900">
                                    <i class="ph-bold ph-info text-sky-600 text-base"></i>
                                    <span>ข้ามคำถามเกี่ยวกับการทำงาน</span>
                                </div>
                                <p class="text-xs text-sky-700 leading-relaxed">
                                    เนื่องจากท่านอยู่ระหว่างศึกษาต่อ หรือเตรียมสอบ / ยังไม่ได้เริ่มทำงาน ระบบจึงข้ามคำถามเกี่ยวกับความตรงสายของงาน เงินเดือน และปัญหาในการทำงาน เพื่อให้ท่านไปยัง <strong>สเต็ป 3 (แบบประเมินสมรรถนะตามมาตรฐานหลักสูตร 25 ข้อ)</strong> ได้ทันที
                                </p>
                            </div>

                            <!-- ส่วนคำถามเกี่ยวกับการทำงาน (ข้อ 11 ถึง 15) - สำหรับผู้ที่มีงานทำ -->
                            <div id="employedWorkDetailsBlock" class="space-y-8">
                                <!-- ข้อ 11: ความตรงสายกับวิชาที่เรียน -->
                                <div class="space-y-3 pt-3 border-t border-slate-100">
                                    <label class="block text-sm font-bold text-slate-900">
                                        11. งานที่ท่านทำตรงกับสาขาวิชาที่สำเร็จการศึกษาหรือไม่
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <label class="cursor-pointer">
                                            <input type="radio" name="job_relevance" value="direct" checked onchange="toggleRelevance(this.value)" class="sr-only peer">
                                            <div class="p-3.5 rounded-xl border border-slate-200 peer-checked:border-emerald-600 peer-checked:bg-emerald-50 text-xs font-medium">
                                                <div class="font-bold text-slate-900 peer-checked:text-emerald-900">✅ สอดคล้องกับสาขาที่สำเร็จการศึกษา</div>
                                                <div class="text-slate-500 mt-1">ทำงานตรงกับสายคอมพิวเตอร์, เทคโนโลยี, สื่อดิจิทัล ฯลฯ</div>
                                            </div>
                                        </label>
                                        <label class="cursor-pointer">
                                            <input type="radio" name="job_relevance" value="indirect" onchange="toggleRelevance(this.value)" class="sr-only peer">
                                            <div class="p-3.5 rounded-xl border border-slate-200 peer-checked:border-orange-600 peer-checked:bg-orange-50 text-xs font-medium">
                                                <div class="font-bold text-slate-900 peer-checked:text-orange-900">⚠️ ไม่สอดคล้องกับสาขาที่สำเร็จการศึกษา</div>
                                                <div class="text-slate-500 mt-1">ทำงานในสายงานอื่นๆ นอกเหนือจากคอมพิวเตอร์</div>
                                            </div>
                                        </label>
                                    </div>
                                    <div id="directCategoryBlock" class="pt-2">
                                        <label class="block text-xs font-semibold text-slate-700 mb-1">หมวดหมู่งานที่ทำ:</label>
                                        <select name="job_relevance_category" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300">
                                            <option value="คอมพิวเตอร์และเทคโนโลยีสารสนเทศ">คอมพิวเตอร์และเทคโนโลยีสารสนเทศ (โปรแกรมเมอร์, ช่างคอม, IT Support, Data, Cloud)</option>
                                            <option value="สื่อสารมวลชน">สื่อสารมวลชน / ครีเอทีฟ (กราฟิก, ช่างภาพ, ตัดต่อ, คอนเทนต์)</option>
                                            <option value="การศึกษา">การศึกษา (ครู, อาจารย์, นักวิชาการคอมพิวเตอร์)</option>
                                            <option value="อุตสาหกรรม">อุตสาหกรรม (อิเล็กทรอนิกส์, การผลิต, IoT)</option>
                                            <option value="บริหารจัดการ">บริหารจัดการ (ธุรการ, บัญชี, การตลาด, ธุรกิจดิจิทัล)</option>
                                            <option value="บริการ">บริการ (งานขาย, การเงิน, ท่องเที่ยว)</option>
                                            <option value="อื่นๆ">อื่นๆ</option>
                                        </select>
                                    </div>
                                    <div id="indirectDetailBlock" class="hidden pt-2">
                                        <input type="text" name="job_relevance_detail" placeholder="โปรดระบุลักษณะงานที่ไม่สอดคล้อง เช่น งานบริการลูกค้า, ธุรกิจส่วนตัวขายอาหาร"
                                               class="w-full px-3.5 py-2 text-xs sm:text-sm rounded-xl border border-slate-300">
                                    </div>
                                </div>

                                <!-- กล่องแจ้งเตือนเมื่อเลือก "งานไม่สอดคล้องกับสาขาที่สำเร็จการศึกษา" -> ข้ามข้อ 12 - 15 -->
                                <div id="indirectNoticeBlock" class="hidden p-5 rounded-2xl bg-amber-50/90 border border-amber-200/90 text-amber-950 space-y-2">
                                    <div class="flex items-center gap-2 font-bold text-xs sm:text-sm text-amber-900">
                                        <i class="ph-bold ph-info text-amber-600 text-base"></i>
                                        <span>ข้ามคำถามข้อ 12 – 15 (เหตุผลที่ได้งานและปัญหาในการทำงาน)</span>
                                    </div>
                                    <p class="text-xs text-amber-800 leading-relaxed">
                                        เนื่องจากลักษณะงานของท่านไม่สอดคล้องกับสาขาที่สำเร็จการศึกษา ระบบจึงข้ามคำถามเฉพาะทาง (ข้อ 12 – 15) เพื่อความกระชับ ท่านสามารถคลิกปุ่ม <strong>"ถัดไป: สเต็ป 3 (ประเมินสมรรถนะ 25 ข้อ)"</strong> ด้านล่างเพื่อดำเนินการต่อได้ทันทีครับ
                                    </p>
                                </div>

                                <!-- บล็อกคำถามข้อ 12 ถึง 15: แสดงเฉพาะเมื่อเลือก "สอดคล้องกับสาขาที่สำเร็จการศึกษา" -->
                                <div id="directWorkQuestionsBlock" class="space-y-8">
                                    <!-- ข้อ 12: เหตุผลที่ได้งานทำ -->
                                    <div class="space-y-3 pt-3 border-t border-slate-100">
                                        <label class="block text-sm font-bold text-slate-900">
                                            12. ท่านคิดว่า ท่านได้งานทำด้วยเหตุผลข้อใด (เลือกได้มากกว่า 1 ข้อ)
                                        </label>
                                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 text-xs text-slate-700">
                                            <?php
                                            $reasons = [
                                                'ผลจากการฝึกประสบการณ์วิชาชีพ / สหกิจศึกษา',
                                                'ทักษะทางคอมพิวเตอร์และเทคโนโลยีที่เชี่ยวชาญ',
                                                'งานที่ทำตรงกับวิชาที่เรียนมา',
                                                'กิจกรรมที่ทำระหว่างเป็นนักศึกษาสอดคล้องกับงาน',
                                                'ทักษะการพูด อ่าน เขียน และการสื่อสาร',
                                                'ทักษะภาษาต่างประเทศ',
                                                'รุ่นพี่ศิษย์เก่าแนะนำให้การช่วยเหลือ',
                                                'ทักษะด้านกีฬา นันทนาการ และบุคลิกภาพ'
                                            ];
                                            foreach ($reasons as $rs): ?>
                                                <label class="flex items-center gap-2.5 p-2 rounded-xl border border-slate-200 hover:bg-slate-50 cursor-pointer">
                                                    <input type="checkbox" name="job_acquisition_reasons[]" value="<?= $rs ?>" class="rounded text-orange-600">
                                                    <span><?= $rs ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>

                                    <!-- ข้อ 13: ประเภทหน่วยงาน & ข้อ 14: ความเหมาะสมของเงินเดือน -->
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-3 border-t border-slate-100">
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">13. ประเภทหน่วยงานที่ทำงาน:</label>
                                            <select name="workplace_type" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300">
                                                <option value="เอกชน">บริษัทเอกชน / องค์กรธุรกิจ</option>
                                                <option value="ราชการ">ส่วนราชการ / ข้าราชการ</option>
                                                <option value="รัฐวิสาหกิจ">รัฐวิสาหกิจ</option>
                                                <option value="ธุรกิจส่วนตัว">ธุรกิจส่วนตัว / ครอบครัว</option>
                                                <option value="องค์กรอิสระ">องค์กรอิสระ / องค์กรไม่แสวงหากำไร (NGO)</option>
                                            </select>
                                        </div>
                                        <div>
                                            <label class="block text-xs font-semibold text-slate-700 mb-1.5">14. ความเหมาะสมของเงินเดือนกับวุฒิ:</label>
                                            <select name="salary_vs_degree" class="w-full px-3 py-2 text-xs sm:text-sm rounded-xl border border-slate-300">
                                                <option value="เหมาะสม">เหมาะสมกับวุฒิการศึกษา</option>
                                                <option value="ต่ำกว่าวุฒิ">ต่ำกว่าวุฒิการศึกษา</option>
                                                <option value="สูงกว่าวุฒิ">สูงกว่าวุฒิการศึกษา</option>
                                            </select>
                                        </div>
                                    </div>

                                    <!-- ข้อ 15: ปัญหาในการทำงาน -->
                                    <div class="space-y-3 pt-3 border-t border-slate-100">
                                        <label class="block text-sm font-bold text-slate-900">
                                            15. ในการทำงานท่านพบปัญหาอุปสรรคหรือไม่
                                        </label>
                                        <div class="space-y-2 text-xs">
                                            <label class="flex items-center gap-2.5 cursor-pointer p-2.5 rounded-xl border border-slate-200 hover:bg-slate-50 transition-colors">
                                                <input type="checkbox" name="work_has_problems" id="noWorkProblemChk" value="no" onchange="handleNoWorkProblemCheckbox(this)" class="rounded text-orange-600 focus:ring-orange-500">
                                                <span class="font-semibold text-emerald-700">ไม่พบปัญหาในการทำงาน</span>
                                            </label>
                                            <div id="workProblemsList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2 pt-1">
                                                <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                                    <input type="checkbox" name="work_problems[]" value="ความรู้ความสามารถไม่พอกับงาน" class="work-chk rounded text-orange-600">
                                                    <span>ความรู้ความสามารถไม่เพียงพอกับงาน</span>
                                                </label>
                                                <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                                    <input type="checkbox" name="work_problems[]" value="งานไม่สอดคล้องกับวิชาที่เรียน" class="work-chk rounded text-orange-600">
                                                    <span>งานที่ทำไม่สอดคล้องกับวิชาที่เรียนมา</span>
                                                </label>
                                                <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                                    <input type="checkbox" name="work_problems[]" value="เพื่อนร่วมงาน" class="work-chk rounded text-orange-600">
                                                    <span>ปัญหาการปรับตัวกับเพื่อนร่วมงาน</span>
                                                </label>
                                                <label class="flex items-center gap-2.5 cursor-pointer p-2 rounded-xl border border-slate-200 hover:bg-slate-50">
                                                    <input type="checkbox" name="work_problems[]" value="ผู้บังคับบัญชา" class="work-chk rounded text-orange-600">
                                                    <span>ปัญหาการสื่อสารกับผู้บังคับบัญชา</span>
                                                </label>
                                            </div>
                                            <input type="text" name="work_problem_other" placeholder="ปัญหาอื่นๆ (ถ้ามี โปรดระบุ)"
                                                   class="w-full px-3.5 py-2 text-xs rounded-xl border border-slate-300">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 2 Navigation Action Bar -->
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4 pt-4 border-t border-slate-100">
                        <button type="button" onclick="goToStep(1)"
                                class="w-full sm:w-auto px-5 py-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-all">
                            <i class="ph-bold ph-arrow-left"></i>
                            <span>ย้อนกลับไปสเต็ป 1</span>
                        </button>
                        <button type="button" onclick="goToStep(3)"
                                class="w-full sm:w-auto px-7 py-3.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 text-white font-bold text-sm rounded-2xl transition-all shadow-md shadow-orange-500/20 flex items-center justify-center gap-2">
                            <span>ถัดไป: สเต็ป 3 (ประเมินสมรรถนะ 25 ข้อ)</span>
                            <i class="ph-bold ph-arrow-right text-base"></i>
                        </button>
                    </div>
                        </button>
                    </div>

                </div>
                <!-- END STEP 2 -->


                <!-- ======================================================== -->
                <!-- ขั้นตอนที่ 3: แบบประเมินสมรรถนะตามมาตรฐานหลักสูตร (25 ข้อ) -->
                <!-- ======================================================== -->
                <div id="stepSection3" class="step-container hidden space-y-6">

                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden" id="part3Section">
                        <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-orange-600 text-white text-xs font-bold flex items-center justify-center">3</span>
                                <div>
                                    <h2 class="font-display font-semibold text-slate-900 text-base sm:text-lg">ตอนที่ 3: การประเมินสมรรถนะของตนเองตามมาตรฐานหลักสูตร</h2>
                                    <p class="text-xs text-slate-500">18. ท่านคิดว่าคุณลักษณะต่อไปนี้มีผลต่อการได้งานทำมากน้อยเพียงใด</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2">
                                <span id="step3CounterBadge" class="px-3 py-1 rounded-full bg-orange-100 text-orange-800 font-mono font-bold text-xs border border-orange-200">
                                    ตอบแล้ว 0/<?= count($allQuestions) ?> ข้อ (0%)
                                </span>
                            </div>
                        </div>

                        <div class="p-6 sm:p-8 space-y-6">
                            <!-- Rating Scale Legend -->
                            <div class="p-3.5 rounded-2xl bg-orange-50/70 border border-orange-200 flex flex-wrap items-center justify-between gap-3 text-xs text-slate-700">
                                <span class="font-semibold text-orange-950 flex items-center gap-1.5">
                                    <i class="ph-bold ph-info text-orange-600"></i> เกณฑ์ระดับคะแนน:
                                </span>
                                <div class="flex items-center gap-3 text-xs font-medium">
                                    <span><strong class="text-orange-700 font-bold">4</strong> = มากที่สุด</span>
                                    <span><strong class="text-orange-700 font-bold">3</strong> = มาก</span>
                                    <span><strong class="text-orange-700 font-bold">2</strong> = น้อย</span>
                                    <span><strong class="text-orange-700 font-bold">1</strong> = น้อยที่สุด</span>
                                </div>
                            </div>

                            <?php 
                            $qIndex = 1;
                            foreach ($groupedQuestions as $catTitle => $qItems): ?>
                                <div class="space-y-4">
                                    <h3 class="text-sm font-bold text-slate-900 flex items-center gap-2 pb-2 border-b border-slate-100">
                                        <span class="w-2.5 h-2.5 rounded-full bg-orange-500"></span>
                                        <span><?= htmlspecialchars($catTitle) ?></span>
                                    </h3>

                                    <div class="space-y-3">
                                        <?php foreach ($qItems as $q): ?>
                                            <div id="q_block_<?= $q['id'] ?>" class="question-row p-3.5 sm:p-4 rounded-2xl border border-slate-200 hover:border-slate-300 transition-colors bg-white flex flex-col md:flex-row md:items-center justify-between gap-3">
                                                <div class="text-xs sm:text-sm font-medium text-slate-800 leading-relaxed flex-1">
                                                    <span class="text-slate-400 font-mono mr-1.5 font-bold"><?= $qIndex ?>.</span>
                                                    <?= htmlspecialchars($q['question_text']) ?>
                                                </div>

                                                <div class="grid grid-cols-4 w-full md:flex md:w-auto items-center gap-1.5 sm:gap-2 shrink-0">
                                                    <?php foreach ([4 => 'มากที่สุด', 3 => 'มาก', 2 => 'น้อย', 1 => 'น้อยที่สุด'] as $sc => $scLbl): ?>
                                                        <label class="cursor-pointer group select-none">
                                                            <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $sc ?>"
                                                                   onchange="updateAnsweredCount(<?= $q['id'] ?>)" class="sr-only peer likert-pill">
                                                            <div class="likert-btn w-full md:w-20 lg:w-22 py-2 text-center text-xs rounded-xl border border-slate-200 bg-white group-hover:bg-slate-50 font-medium text-slate-700 transition-all flex flex-col items-center peer-checked:bg-orange-600 peer-checked:text-white peer-checked:border-orange-600 peer-checked:shadow-md peer-checked:shadow-orange-600/30">
                                                                <span class="font-bold text-sm sm:text-base leading-none"><?= $sc ?></span>
                                                                <span class="text-[9px] sm:text-[10px] text-slate-400 group-hover:text-slate-500 peer-checked:text-white/90 mt-0.5 sm:mt-1 truncate w-full px-1"><?= $scLbl ?></span>
                                                            </div>
                                                        </label>
                                                    <?php endforeach; ?>
                                                </div>
                                            </div>
                                        <?php 
                                        $qIndex++;
                                        endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Step 3 Navigation Action Bar -->
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4 pt-4 border-t border-slate-100">
                        <button type="button" onclick="goToStep(2)"
                                class="w-full sm:w-auto px-5 py-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-all">
                            <i class="ph-bold ph-arrow-left"></i>
                            <span>ย้อนกลับไปสเต็ป 2</span>
                        </button>
                        <button type="button" onclick="goToStep(4)"
                                class="w-full sm:w-auto px-7 py-3.5 bg-gradient-to-r from-orange-600 to-amber-600 hover:from-orange-500 hover:to-amber-500 text-white font-bold text-sm rounded-2xl transition-all shadow-md shadow-orange-500/20 flex items-center justify-center gap-2">
                            <span>ถัดไป: สเต็ป 4 (ข้อเสนอแนะ & สรุป)</span>
                            <i class="ph-bold ph-arrow-right text-base"></i>
                        </button>
                    </div>

                </div>
                <!-- END STEP 3 -->


                <!-- ======================================================== -->
                <!-- ขั้นตอนที่ 4: ข้อเสนอแนะและสรุปการขึ้นทะเบียน -->
                <!-- ======================================================== -->
                <div id="stepSection4" class="step-container hidden space-y-6">

                    <!-- Form Card: ข้อเสนอแนะ -->
                    <div class="bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="bg-slate-50/80 px-6 py-4 border-b border-slate-200 flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <span class="w-7 h-7 rounded-lg bg-orange-600 text-white text-xs font-bold flex items-center justify-center">4</span>
                                <h2 class="font-display font-semibold text-slate-900 text-base sm:text-lg">ตอนที่ 4: ข้อเสนอแนะเพื่อพัฒนาหลักสูตรและรุ่นน้อง</h2>
                            </div>
                            <span class="text-xs text-slate-500 font-medium">สเต็ป 4 จาก 4</span>
                        </div>

                        <div class="p-6 sm:p-8 space-y-6">
                            <!-- ข้อ 19: ข้อเสนอแนะต่อรุ่นน้อง -->
                            <div>
                                <label class="block text-sm font-bold text-slate-900 mb-1.5">
                                    19. ข้อเสนอแนะที่เป็นประโยชน์ต่อรุ่นน้องเพื่อช่วยให้ได้งานทำง่ายขึ้น
                                </label>
                                <p class="text-xs text-slate-500 mb-2">เช่น การเตรียมความพร้อมด้านทักษะภาษา, Portfolio, การฝึกสหกิจศึกษา, เทคโนโลยีใหม่ที่ควรเรียนรู้</p>
                                <textarea name="junior_suggestions" rows="3"
                                          placeholder="1. ...&#10;2. ...&#10;3. ..."
                                          class="w-full px-4 py-3 text-xs sm:text-sm rounded-2xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
                            </div>

                            <!-- ข้อ 20: ข้อเสนอแนะต่อคณะ -->
                            <div>
                                <label class="block text-sm font-bold text-slate-900 mb-1.5">
                                    20. ข้อเสนอแนะต่อคณะเทคโนโลยีดิจิทัล ในการปรับปรุงหลักสูตรให้ตอบโจทย์ตลาดงาน
                                </label>
                                <p class="text-xs text-slate-500 mb-2">เช่น รายวิชาที่ควรเพิ่ม, การฝึกอบรมทักษะเฉพาะด้าน, เครื่องมือในห้องปฏิบัติการ</p>
                                <textarea name="faculty_suggestions" rows="3"
                                          placeholder="1. ...&#10;2. ...&#10;3. ..."
                                          class="w-full px-4 py-3 text-xs sm:text-sm rounded-2xl border border-slate-300 focus:outline-none focus:ring-2 focus:ring-orange-500"></textarea>
                            </div>
                        </div>
                    </div>

                    <!-- Final Review Summary Card (สรุปข้อมูลก่อนส่ง) -->
                    <div class="bg-gradient-to-br from-slate-900 via-slate-800 to-slate-900 rounded-3xl p-5 sm:p-8 text-white shadow-xl border border-slate-700/80 space-y-5">
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-xl bg-orange-500/20 text-orange-400 flex items-center justify-center text-xl shrink-0 border border-orange-500/30">
                                <i class="ph-bold ph-check-circle"></i>
                            </div>
                            <div>
                                <h3 class="font-display font-bold text-base sm:text-lg text-white">สรุปข้อมูลการขึ้นทะเบียนและแบบสอบถาม</h3>
                                <p class="text-xs text-slate-400">โปรดตรวจทานข้อมูลสำคัญก่อนกดยืนยันเพื่อบันทึกเข้าสู่ 2 ระบบพร้อมกัน</p>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5 text-xs">
                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10">
                                <span class="text-slate-400 block text-[11px] mb-1">ศิษย์เก่า / บัณฑิต</span>
                                <span class="font-bold text-sm sm:text-base text-white block" id="summaryAlumniName">-</span>
                                <span class="text-orange-300 block text-[11px] font-mono mt-0.5" id="summaryStudentId">-</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10">
                                <span class="text-slate-400 block text-[11px] mb-1">สาขาวิชา & ปีที่จบ</span>
                                <span class="font-bold text-sm sm:text-base text-white block" id="summaryMajor">-</span>
                                <span class="text-slate-300 block text-[11px] mt-0.5" id="summaryGradYear">-</span>
                            </div>
                            <div class="p-4 rounded-2xl bg-white/5 border border-white/10 sm:col-span-2 lg:col-span-1">
                                <span class="text-slate-400 block text-[11px] mb-1">สถานที่ทำงาน & ตำแหน่ง</span>
                                <span class="font-bold text-sm sm:text-base text-white block" id="summaryWorkplace">-</span>
                                <span class="text-emerald-400 block text-[11px] mt-0.5" id="summaryPosition">-</span>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-emerald-950/40 border border-emerald-500/30 flex items-center gap-3 text-xs text-emerald-200">
                            <i class="ph-bold ph-shield-check text-emerald-400 text-2xl shrink-0"></i>
                            <div>
                                <span class="font-bold text-white block mb-0.5">บันทึกเพียงคลิกเดียว (Single Submit):</span>
                                ข้อมูลจะถูกอัปเดตเข้าสู่<strong>ทำเนียบศิษย์เก่า คณะเทคโนโลยีดิจิทัล</strong> และบันทึกผลการสำรวจภาวะการมีงานทำเพื่อการประกันคุณภาพการศึกษา AUN-QA อัตโนมัติ
                            </div>
                        </div>
                    </div>

                    <!-- Step 4 Navigation Action Bar (Final Submit Button) -->
                    <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-3 sm:gap-4 pt-4 border-t border-slate-100">
                        <button type="button" onclick="goToStep(3)"
                                class="w-full sm:w-auto px-5 py-3 rounded-2xl bg-white hover:bg-slate-50 border border-slate-300 text-slate-700 font-semibold text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-all">
                            <i class="ph-bold ph-arrow-left"></i>
                            <span>ย้อนกลับไปสเต็ป 3</span>
                        </button>
                        <button type="submit" id="btnSubmitSurvey"
                                class="w-full sm:w-auto px-8 sm:px-10 py-3.5 sm:py-4 bg-gradient-to-r from-orange-600 via-amber-600 to-emerald-600 hover:from-orange-500 hover:to-emerald-500 text-white font-bold text-sm sm:text-base rounded-2xl transition-all shadow-xl shadow-orange-500/30 flex items-center justify-center gap-2.5">
                            <i class="ph-bold ph-paper-plane-right text-xl"></i>
                            <span>ขึ้นทะเบียนศิษย์เก่าและส่งแบบสอบถาม (บันทึกข้อมูล)</span>
                        </button>
                    </div>

                </div>
                <!-- END STEP 4 -->

            </form>
            <!-- FORM END -->
            <?php endif; ?>

        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-slate-200 py-6 text-center text-xs text-slate-500">
        <div class="max-w-4xl lg:max-w-5xl xl:max-w-6xl gs-max-w mx-auto px-4">
            <p>© <?= date('Y') ?> คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</p>
            <p class="text-[11px] text-slate-400 mt-1">School of Digital Technology, Chiang Rai Rajabhat University</p>
        </div>
    </footer>

    <!-- Interactive JS Scripts -->
    <script>
        const TOTAL_QUESTIONS = <?= count($allQuestions) ?>;
        let currentStep = 1;

        const stepTitles = {
            1: "ขั้นตอนที่ 1 จาก 4: ข้อมูลขึ้นทะเบียนศิษย์เก่าและที่ทำงาน",
            2: "ขั้นตอนที่ 2 จาก 4: ข้อมูลการสมัครงานและภาวะการมีงานทำ",
            3: "ขั้นตอนที่ 3 จาก 4: การประเมินสมรรถนะตามมาตรฐานหลักสูตร (25 ข้อ)",
            4: "ขั้นตอนที่ 4 จาก 4: ข้อเสนอแนะและสรุปการส่งข้อมูล"
        };

        const stepPercentages = {
            1: "25%",
            2: "50%",
            3: "75%",
            4: "100%"
        };

        // Navigation between Steps
        function goToStep(targetStep) {
            // Validation before going forward
            if (targetStep > currentStep) {
                if (currentStep === 1) {
                    const fName = document.getElementById('field_first_name').value.trim();
                    const lName = document.getElementById('field_last_name').value.trim();
                    const major = document.getElementById('field_major').value.trim();

                    if (!fName || !lName) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'กรุณากรอกชื่อและนามสกุล',
                            text: 'โปรดระบุชื่อและนามสกุลของท่านในสเต็ป 1 เพื่อใช้ขึ้นทะเบียนศิษย์เก่า',
                            confirmButtonColor: '#ea580c'
                        });
                        document.getElementById('field_first_name').focus();
                        return;
                    }

                    if (!major) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'กรุณาเลือกสาขาวิชา',
                            text: 'โปรดระบุสาขาวิชาที่ท่านสำเร็จการศึกษา',
                            confirmButtonColor: '#ea580c'
                        });
                        document.getElementById('field_major').focus();
                        return;
                    }
                }

                if (currentStep === 2) {
                    const appliedVal = document.querySelector('input[name="applied_job"]:checked')?.value;
                    if (appliedVal === 'no') {
                        const notAppliedReason = document.querySelector('input[name="not_applied_reason"]:checked')?.value;
                        if (!notAppliedReason) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'โปรดระบุเหตุผลที่ไม่ได้สมัครงาน',
                                text: 'กรุณาเลือกเหตุผลที่ท่านไม่ได้ไปสมัครงาน (เช่น กำลังศึกษาต่อ, ช่วยธุรกิจครอบครัว ฯลฯ)',
                                confirmButtonColor: '#ea580c'
                            });
                            return;
                        }
                    }
                }

                if (currentStep === 3) {
                    const answered = document.querySelectorAll('#part3Section input[type="radio"]:checked').length;
                    if (answered < TOTAL_QUESTIONS) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'ตอบแบบประเมินตอนที่ 3 ไม่ครบ',
                            text: `ท่านยังตอบแบบประเมินไม่ครบ (ตอบแล้ว ${answered} จาก ${TOTAL_QUESTIONS} ข้อ) โปรดตอบให้ครบทุกข้อก่อนไปขั้นตอนสรุปครับ`,
                            confirmButtonColor: '#ea580c'
                        });

                        // Scroll to first unanswered question
                        const rows = document.querySelectorAll('#part3Section .question-row');
                        for (let row of rows) {
                            if (!row.querySelector('input[type="radio"]:checked')) {
                                row.classList.add('border-rose-400', 'bg-rose-50/50');
                                row.scrollIntoView({ behavior: 'smooth', block: 'center' });
                                break;
                            }
                        }
                        return;
                    }
                }
            }

            // Update Review Summary if going to Step 4
            if (targetStep === 4) {
                updateSummaryReviewCard();
            }

            // Switch visibility
            for (let i = 1; i <= 4; i++) {
                const sec = document.getElementById(`stepSection${i}`);
                if (sec) {
                    if (i === targetStep) {
                        sec.classList.remove('hidden');
                    } else {
                        sec.classList.add('hidden');
                    }
                }
            }

            currentStep = targetStep;

            // Update Progress Bar & Labels
            document.getElementById('stepProgressBar').style.width = stepPercentages[currentStep];
            document.getElementById('currentStepNumBadge').textContent = currentStep;
            document.getElementById('currentStepTitleText').textContent = stepTitles[currentStep];
            document.getElementById('stepPercentText').textContent = stepPercentages[currentStep];

            // Update Tab states
            for (let i = 1; i <= 4; i++) {
                const tab = document.getElementById(`stepTab${i}`);
                const badge = tab.querySelector('.step-badge');
                if (!tab) continue;

                if (i === currentStep) {
                    tab.className = 'step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-orange-50 border-orange-500 text-orange-800 font-bold shadow-xs min-w-0';
                    badge.className = 'step-badge w-6 h-6 rounded-full bg-orange-600 text-white flex items-center justify-center text-[11px] font-bold shrink-0';
                    badge.innerHTML = i;
                } else if (i < currentStep) {
                    tab.className = 'step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-emerald-50 border-emerald-300 text-emerald-800 hover:border-emerald-400 font-semibold min-w-0';
                    badge.className = 'step-badge w-6 h-6 rounded-full bg-emerald-600 text-white flex items-center justify-center text-[11px] font-bold shrink-0';
                    badge.innerHTML = '<i class="ph-bold ph-check text-xs"></i>';
                } else {
                    tab.className = 'step-tab px-2.5 sm:px-3 py-2 rounded-xl border text-left flex items-center gap-2 sm:gap-2.5 transition-all bg-white border-slate-200 text-slate-500 hover:border-slate-300 font-medium min-w-0';
                    badge.className = 'step-badge w-6 h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[11px] font-bold shrink-0';
                    badge.innerHTML = i;
                }
            }

            // Smooth scroll to top of step
            const anchor = document.getElementById('stepIndicatorAnchor');
            if (anchor) {
                anchor.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        }

        // Update Review Summary Card in Step 4
        function updateSummaryReviewCard() {
            const prefix = document.getElementById('field_prefix').value;
            const fn = document.getElementById('field_first_name').value.trim();
            const ln = document.getElementById('field_last_name').value.trim();
            const sid = document.getElementById('field_student_id').value.trim();
            const major = document.getElementById('field_major').value.trim();
            const gradYear = document.getElementById('field_graduation_year').value.trim();
            const company = document.getElementById('field_workplace_name').value.trim();
            const position = document.getElementById('field_job_position').value.trim();
            const province = document.getElementById('field_work_province').value.trim();

            document.getElementById('summaryAlumniName').textContent = (prefix ? prefix + ' ' : '') + fn + ' ' + ln;
            document.getElementById('summaryStudentId').textContent = sid ? 'รหัสนักศึกษา: ' + sid : 'ไม่ระบุรหัส';
            document.getElementById('summaryMajor').textContent = major || 'ไม่ระบุสาขา';
            document.getElementById('summaryGradYear').textContent = gradYear ? 'สำเร็จการศึกษาปี พ.ศ. ' + gradYear : '-';
            document.getElementById('summaryWorkplace').textContent = company || 'ยังไม่ระบุที่ทำงาน';
            document.getElementById('summaryPosition').textContent = position ? position + (province ? ` (${province})` : '') : 'ยังไม่ระบุตำแหน่ง';
        }

        // Auto-Fill Lookup Function
        async function performStudentLookup() {
            const query = document.getElementById('lookupQuery').value.trim();
            const btn = document.getElementById('btnLookup');
            const notice = document.getElementById('lookupNotice');

            if (!query) {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณากรอกข้อมูล',
                    text: 'โปรดระบุรหัสนักศึกษา หรือเลขประจำตัวประชาชน',
                    confirmButtonColor: '#ea580c'
                });
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> ค้นหา...';

            try {
                const res = await fetch('api/index.php?action=lookupGraduateStudent&query=' + encodeURIComponent(query));
                const json = await res.json();

                if (json.success && json.found && json.student) {
                    const s = json.student;
                    applyStudentData(s);

                    notice.className = "mt-3 text-xs p-3 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 flex items-center gap-2";
                    notice.innerHTML = `<i class="ph-bold ph-check-circle text-base text-emerald-600"></i><span>พบข้อมูลของ <strong>${s.firstname || s.first_name} ${s.lastname || s.last_name}</strong> (${s.major || 'สาขาวิชาในคณะ'}) ระบบดึงข้อมูลให้อัตโนมัติแล้วครับ</span>`;
                    notice.classList.remove('hidden');

                    if (json.already_submitted) {
                        Swal.fire({
                            icon: 'info',
                            title: 'พบประวัติการขึ้นทะเบียนและส่งแบบสอบถาม',
                            text: 'ท่านเคยบันทึกข้อมูลไว้แล้ว หากส่งซ้ำ ระบบจะอัปเดตข้อมูลเป็นชุดล่าสุดให้ครับ',
                            confirmButtonColor: '#ea580c'
                        });
                    }
                } else {
                    notice.className = "mt-3 text-xs p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 flex items-center gap-2";
                    notice.innerHTML = `<i class="ph-bold ph-info text-base text-amber-600"></i><span>ไม่พบข้อมูลในระบบศิษย์เก่า แต่ท่านสามารถกรอกข้อมูลด้วยตนเองได้ตามปกติครับ</span>`;
                    notice.classList.remove('hidden');
                }
            } catch (err) {
                console.error(err);
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="ph-bold ph-magnifying-glass"></i> ค้นหา';
            }
        }

        // Apply student data to form and Fast-Track Card
        function applyStudentData(s) {
            if (!s) return;
            const fn = s.firstname || s.first_name || '';
            const ln = s.lastname || s.last_name || '';
            if (fn) document.getElementById('field_first_name').value = fn;
            if (ln) document.getElementById('field_last_name').value = ln;
            if (s.nickname) document.getElementById('field_nickname').value = s.nickname;
            if (s.title || s.prefix) document.getElementById('field_prefix').value = s.title || s.prefix;
            if (s.student_id) document.getElementById('field_student_id').value = s.student_id;
            if (s.citizen_id) document.getElementById('field_citizen_id').value = s.citizen_id;
            if (s.gpa) document.getElementById('field_gpa').value = s.gpa;
            if (s.graduation_year) document.getElementById('field_graduation_year').value = s.graduation_year;
            if (s.phone) document.getElementById('field_contact_phone').value = s.phone;
            if (s.email) document.getElementById('field_contact_email').value = s.email;
            if (s.id) document.getElementById('field_alumni_id').value = s.id;
            if (s.current_company) document.getElementById('field_workplace_name').value = s.current_company;
            if (s.current_job_title) document.getElementById('field_job_position').value = s.current_job_title;
            if (s.study_type) document.getElementById('field_study_type').value = s.study_type;
            if (s.work_province) document.getElementById('field_work_province').value = s.work_province;
            if (s.salary_range) document.getElementById('field_salary_range').value = s.salary_range;
            if (s.skills) document.getElementById('field_skills').value = s.skills;
            if (s.social_facebook) document.getElementById('field_social_facebook').value = s.social_facebook;
            if (s.social_line) document.getElementById('field_social_line').value = s.social_line;
            if (s.social_linkedin) document.getElementById('field_social_linkedin').value = s.social_linkedin;
            if (s.mentor_topics) document.getElementById('field_mentor_topics').value = s.mentor_topics;
            if (s.workplace_address || s.address) {
                const wpAddr = document.getElementById('field_workplace_address');
                if (wpAddr) wpAddr.value = s.workplace_address || s.address;
            }
            if (s.career_field) {
                const cf = document.getElementById('field_career_field');
                if (cf) cf.value = s.career_field;
            }

            if (s.gender) {
                const genderRadio = document.querySelector(`input[name="gender"][value="${s.gender}"]`);
                if (genderRadio) genderRadio.checked = true;
            }

            // Match work_status to employment_status
            if (s.work_status) {
                const mapStatus = {
                    'employed': 'employed',
                    'business': 'business_owner',
                    'freelance': 'freelance',
                    'study': 'studying',
                    'looking': 'unemployed'
                };
                const mappedVal = mapStatus[s.work_status] || s.work_status;
                const r = document.querySelector(`input[name="employment_status"][value="${mappedVal}"]`);
                if (r) {
                    r.checked = true;
                    if (typeof toggleEmploymentStatus === 'function') {
                        toggleEmploymentStatus(mappedVal);
                    }
                }
            }

            // Match major
            if (s.major) {
                const majorSelect = document.getElementById('field_major');
                for (let opt of majorSelect.options) {
                    if (opt.value && s.major.includes(opt.value)) {
                        majorSelect.value = opt.value;
                        break;
                    }
                }
            }

            // Populate Fast-Track Card
            const ftCard = document.getElementById('fastTrackCard');
            document.getElementById('cardStudentId').textContent = s.student_id || '-';
            document.getElementById('cardStudentName').textContent = (s.prefix || s.title || '') + ' ' + fn + ' ' + ln;
            document.getElementById('cardMajor').textContent = s.major ? `สาขาวิชา ${s.major}` : 'คณะเทคโนโลยีดิจิทัล';

            ftCard.classList.remove('hidden');
        }

        // Toggle ข้อ 9 ได้ไปสมัครงานหรือไม่
        function toggleAppliedJobSection(val) {
            const block = document.getElementById('appliedDetailsBlock');
            const problemBlock = document.getElementById('jobSearchProblemBlock');
            const notAppliedReasonBlock = document.getElementById('notAppliedReasonBlock');
            const studyingBlock = document.getElementById('studyingDetailsBlock');
            const workBlock = document.getElementById('employedWorkDetailsBlock');
            const noJobNotice = document.getElementById('noJobNoticeBlock');
            const currentEmployment = document.querySelector('input[name="employment_status"]:checked')?.value || 'employed';

            if (val === 'no') {
                // ซ่อนรายละเอียดการสมัครงาน และปัญหาการสมัครงาน
                if (block) block.classList.add('hidden');
                if (problemBlock) problemBlock.classList.add('hidden');

                // แสดงกล่องระบุเหตุผลที่ไม่สมัครงาน
                if (notAppliedReasonBlock) notAppliedReasonBlock.classList.remove('hidden');

                // ตรวจสอบเหตุผลที่ไม่สมัครงานที่ถูกเลือกไว้
                const selectedReason = document.querySelector('input[name="not_applied_reason"]:checked')?.value;
                if (selectedReason === 'studying') {
                    if (studyingBlock) studyingBlock.classList.remove('hidden');
                } else {
                    if (studyingBlock) studyingBlock.classList.add('hidden');
                }

                // จัดการบล็อกข้อมูลการทำงาน (ข้อ 11 ถึง 15)
                if (selectedReason && ['studying', 'exam_prep', 'military', 'resting', 'other'].includes(selectedReason)) {
                    if (workBlock) workBlock.classList.add('hidden');
                    if (noJobNotice) noJobNotice.classList.remove('hidden');
                } else if (currentEmployment === 'unemployed') {
                    if (workBlock) workBlock.classList.add('hidden');
                    if (noJobNotice) noJobNotice.classList.remove('hidden');
                }
            } else {
                // ได้ไปสมัครงาน
                if (block) block.classList.remove('hidden');
                if (problemBlock) problemBlock.classList.remove('hidden');
                if (notAppliedReasonBlock) notAppliedReasonBlock.classList.add('hidden');
                if (studyingBlock) studyingBlock.classList.add('hidden');

                // ตรวจสอบสถานะการทำงานจาก Step 1: ถ้ายังว่างงาน/กำลังศึกษาต่อ ให้ข้ามข้อ 11 ถึง 15
                if (currentEmployment === 'unemployed' || currentEmployment === 'studying') {
                    if (workBlock) workBlock.classList.add('hidden');
                    if (noJobNotice) noJobNotice.classList.remove('hidden');
                } else {
                    if (workBlock) workBlock.classList.remove('hidden');
                    if (noJobNotice) noJobNotice.classList.add('hidden');
                }
            }
        }

        // Toggle เหตุผลที่ไม่ได้ไปสมัครงาน
        function toggleNotAppliedReason(val) {
            const studyingBlock = document.getElementById('studyingDetailsBlock');
            const otherBlock = document.getElementById('notAppliedOtherDetail');
            const workBlock = document.getElementById('employedWorkDetailsBlock');
            const noJobNotice = document.getElementById('noJobNoticeBlock');

            // กล่องข้อมูลการศึกษาต่อ: แสดง "เฉพาะ" กรณีที่เลือก "กำลังศึกษาต่อ" เท่านั้น!
            if (val === 'studying') {
                if (studyingBlock) studyingBlock.classList.remove('hidden');
            } else {
                if (studyingBlock) studyingBlock.classList.add('hidden');
            }

            // ช่องกรอกเหตุผลอื่นๆ
            if (val === 'other') {
                if (otherBlock) otherBlock.classList.remove('hidden');
            } else {
                if (otherBlock) otherBlock.classList.add('hidden');
            }

            // ถ้าไม่ได้ทำงาน (ศึกษาต่อ / สอบ / ทหาร / พักผ่อน) ให้ข้ามคำถามการทำงาน
            if (['studying', 'exam_prep', 'military', 'resting', 'other'].includes(val)) {
                if (workBlock) workBlock.classList.add('hidden');
                if (noJobNotice) noJobNotice.classList.remove('hidden');
            } else {
                // ช่วยธุรกิจครอบครัว อาจทำงานอยู่
                if (workBlock) workBlock.classList.remove('hidden');
                if (noJobNotice) noJobNotice.classList.add('hidden');
            }
        }

        // Toggle สถานะการทำงานใน Step 1
        function toggleEmploymentStatus(val) {
            const studyingBlock = document.getElementById('studyingDetailsBlock');
            const notAppliedRadio = document.getElementById('applied_job_no');
            const appliedRadio = document.getElementById('applied_job_yes');
            const studyReasonRadio = document.querySelector('input[name="not_applied_reason"][value="studying"]');
            const workBlock = document.getElementById('employedWorkDetailsBlock');
            const noJobNotice = document.getElementById('noJobNoticeBlock');

            if (val === 'studying') {
                // ปรับ Step 2 ให้สอดคล้องกัน: เลือก "ไม่ได้ไปสมัครงาน" และเหตุผลเป็น "กำลังศึกษาต่อ"
                if (notAppliedRadio) notAppliedRadio.checked = true;
                if (studyReasonRadio) studyReasonRadio.checked = true;
                toggleAppliedJobSection('no');
                toggleNotAppliedReason('studying');
            } else if (val === 'unemployed') {
                // ว่างงาน / กำลังหางาน: ให้ซ่อนบล็อกศึกษาต่อ และซ่อนบล็อกคำถามการทำงาน (ข้อ 11 ถึง 15)
                if (studyingBlock) studyingBlock.classList.add('hidden');
                if (workBlock) workBlock.classList.add('hidden');
                if (noJobNotice) noJobNotice.classList.remove('hidden');
            } else {
                // มีงานทำ / ธุรกิจ / ฟรีแลนซ์
                if (studyingBlock) studyingBlock.classList.add('hidden');
                const appliedVal = document.querySelector('input[name="applied_job"]:checked')?.value || 'yes';
                const notAppliedReason = document.querySelector('input[name="not_applied_reason"]:checked')?.value;
                if (appliedVal === 'yes' || notAppliedReason === 'family_business') {
                    if (workBlock) workBlock.classList.remove('hidden');
                    if (noJobNotice) noJobNotice.classList.add('hidden');
                }
            }
        }

        // Checkbox: ไม่พบปัญหาในการทำงาน
        function handleNoWorkProblemCheckbox(el) {
            const chks = document.querySelectorAll('.work-chk');
            chks.forEach(c => {
                c.disabled = el.checked;
                if (el.checked) c.checked = false;
            });
        }

        // Toggle ความตรงสายของงาน (ทางเลือกที่ 1: ถ้าไม่ตรงสาย ให้ข้ามข้อ 12 ถึง 15)
        function toggleRelevance(val) {
            const direct = document.getElementById('directCategoryBlock');
            const indirect = document.getElementById('indirectDetailBlock');
            const directQuestions = document.getElementById('directWorkQuestionsBlock');
            const indirectNotice = document.getElementById('indirectNoticeBlock');

            if (val === 'direct') {
                if (direct) direct.classList.remove('hidden');
                if (indirect) indirect.classList.add('hidden');
                if (directQuestions) directQuestions.classList.remove('hidden');
                if (indirectNotice) indirectNotice.classList.add('hidden');
            } else {
                if (direct) direct.classList.add('hidden');
                if (indirect) indirect.classList.remove('hidden');
                if (directQuestions) directQuestions.classList.add('hidden');
                if (indirectNotice) indirectNotice.classList.remove('hidden');
            }
        }

        // Real-time counter for Step 3 Likert questions
        function updateAnsweredCount(qId) {
            if (qId) {
                const row = document.getElementById('q_block_' + qId);
                if (row) {
                    row.classList.remove('border-rose-400', 'bg-rose-50/50');
                    row.classList.add('border-emerald-300', 'bg-emerald-50/20');
                }
            }
            const answered = document.querySelectorAll('#part3Section input[type="radio"]:checked').length;
            const pct = TOTAL_QUESTIONS > 0 ? Math.round((answered / TOTAL_QUESTIONS) * 100) : 0;
            const badge = document.getElementById('step3CounterBadge');
            if (badge) {
                badge.textContent = `ตอบแล้ว ${answered}/${TOTAL_QUESTIONS} ข้อ (${pct}%)`;

                if (answered === TOTAL_QUESTIONS) {
                    badge.className = "px-3 py-1 rounded-full bg-emerald-100 text-emerald-800 font-mono font-bold text-xs border border-emerald-300";
                } else {
                    badge.className = "px-3 py-1 rounded-full bg-orange-100 text-orange-800 font-mono font-bold text-xs border border-orange-200";
                }
            }
        }

        // Form Submission
        async function handleSurveySubmit(e) {
            e.preventDefault();
            const form = document.getElementById('graduateSurveyForm');
            const submitBtn = document.getElementById('btnSubmitSurvey');

            // 1. ตรวจสอบชื่อ-นามสกุล และสาขา
            const fName = document.getElementById('field_first_name').value.trim();
            const lName = document.getElementById('field_last_name').value.trim();
            const major = document.getElementById('field_major').value.trim();

            if (!fName || !lName) {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณากรอกชื่อและนามสกุล',
                    text: 'โปรดระบุชื่อและนามสกุลของท่านในสเต็ป 1',
                    confirmButtonColor: '#ea580c'
                });
                goToStep(1);
                return;
            }

            if (!major) {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณาเลือกสาขาวิชา',
                    text: 'โปรดระบุสาขาวิชาที่ท่านสำเร็จการศึกษา',
                    confirmButtonColor: '#ea580c'
                });
                goToStep(1);
                return;
            }

            // 2. ตรวจสอบการตอบตอนที่ 3 ให้ครบทุกข้อ
            const answered = document.querySelectorAll('#part3Section input[type="radio"]:checked').length;
            if (answered < TOTAL_QUESTIONS) {
                Swal.fire({
                    icon: 'warning',
                    title: 'ตอบแบบประเมินตอนที่ 3 ไม่ครบ',
                    text: `ท่านยังตอบแบบประเมินไม่ครบ (ตอบแล้ว ${answered} จาก ${TOTAL_QUESTIONS} ข้อ) โปรดตอบให้ครบทุกข้อครับ`,
                    confirmButtonColor: '#ea580c'
                });
                goToStep(3);
                return;
            }

            // ยืนยันการส่ง
            const confirmResult = await Swal.fire({
                title: 'ยืนยันการขึ้นทะเบียนและส่งแบบสอบถาม',
                text: 'ข้อมูลของท่านจะได้รับการบันทึกขึ้นทำเนียบศิษย์เก่า และส่งแบบสอบถามภาวะการมีงานทำเพื่อการประกันคุณภาพการศึกษา AUN-QA ใช่หรือไม่?',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันและบันทึกข้อมูล',
                cancelButtonText: 'กลับไปตรวจทาน',
                confirmButtonColor: '#ea580c',
                cancelButtonColor: '#64748b'
            });

            if (!confirmResult.isConfirmed) return;

            // Prepare FormData
            const formData = new FormData(form);
            formData.append('action', 'submitGraduateSurvey');

            submitBtn.disabled = true;
            submitBtn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> กำลังบันทึกข้อมูล...';

            try {
                const res = await fetch('api/index.php?action=submitGraduateSurvey', {
                    method: 'POST',
                    body: formData
                });
                const json = await res.json();

                if (json.success) {
                    await Swal.fire({
                        icon: 'success',
                        title: 'ขึ้นทะเบียนและบันทึกสำเร็จ!',
                        html: `
                            <p class="text-sm text-slate-600 mb-3">${json.message}</p>
                            <div class="p-3 bg-slate-50 border border-slate-200 rounded-xl text-xs text-slate-500 font-mono">
                                รหัสอ้างอิง: <strong>${json.token || ''}</strong>
                            </div>
                        `,
                        confirmButtonText: 'เข้าสู่หน้าทำเนียบศิษย์เก่า',
                        confirmButtonColor: '#ea580c'
                    });
                    window.location.href = 'alumni.php';
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่สามารถบันทึกได้',
                        text: json.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล',
                        confirmButtonColor: '#ea580c'
                    });
                }
            } catch (err) {
                console.error(err);
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                    text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ในขณะนี้ โปรดลองใหม่อีกครั้ง',
                    confirmButtonColor: '#ea580c'
                });
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="ph-bold ph-paper-plane-right text-xl"></i> <span>ขึ้นทะเบียนศิษย์เก่าและส่งแบบสอบถาม (บันทึกข้อมูล)</span>';
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            <?php if (!empty($loggedInStudent)): ?>
            applyStudentData(<?= json_encode($loggedInStudent, JSON_UNESCAPED_UNICODE) ?>);
            <?php endif; ?>
            const initialRel = document.querySelector('input[name="job_relevance"]:checked')?.value || 'direct';
            toggleRelevance(initialRel);
            const initialEmp = document.querySelector('input[name="employment_status"]:checked')?.value;
            if (initialEmp) {
                toggleEmploymentStatus(initialEmp);
            }

            // Sync visual highlights for Step 3 Likert if any are already selected
            document.querySelectorAll('#part3Section input[type="radio"]:checked').forEach(radio => {
                const qBlock = radio.closest('.question-row');
                if (qBlock) {
                    qBlock.classList.add('border-emerald-300', 'bg-emerald-50/20');
                }
            });
            updateAnsweredCount();
        });
    </script>
</body>
</html>

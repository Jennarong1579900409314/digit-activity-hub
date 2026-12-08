<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'config/employer_survey_db.php';
require_once 'includes/maintenance_check.php';

ensureEmployerSurveyTables($pdo);

// Self-contained direct survey submission processor (independent of api router)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && (($_POST['action'] ?? '') === 'submitEmployerSurvey' || ($_GET['action'] ?? '') === 'submitEmployerSurvey')) {
    header('Content-Type: application/json; charset=utf-8');
    
    // Check if controller exists
    if (file_exists(__DIR__ . '/api/controllers/EmployerSurveyController.php')) {
        require_once __DIR__ . '/api/controllers/EmployerSurveyController.php';
        $ctrl = new EmployerSurveyController($pdo);
        $ctrl->submitEmployerSurvey($_POST);
        exit;
    }

    // Direct standalone processor fallback
    $companyName     = trim((string)($_POST['company_name'] ?? ''));
    $companyProvince = trim((string)($_POST['company_province'] ?? ''));
    $evaluatorName   = trim((string)($_POST['evaluator_name'] ?? ''));
    $evaluatorPos    = trim((string)($_POST['evaluator_position'] ?? ''));
    $evaluatorEmail  = trim((string)($_POST['evaluator_email'] ?? ''));
    $evaluatorPhone  = trim((string)($_POST['evaluator_phone'] ?? ''));
    $workDuration    = trim((string)($_POST['work_duration'] ?? ''));

    $alumniId   = !empty($_POST['alumni_id']) ? (int)$_POST['alumni_id'] : null;
    $studentId  = trim((string)($_POST['student_id'] ?? '')) ?: null;
    $alumniName = trim((string)($_POST['alumni_name'] ?? '')) ?: null;
    $alumniMajor = trim((string)($_POST['alumni_major'] ?? '')) ?: null;

    $strengths    = trim((string)($_POST['strengths'] ?? ''));
    $improvements = trim((string)($_POST['improvements'] ?? ''));
    $willingToHire = trim((string)($_POST['willing_to_hire_again'] ?? ''));
    $coopInterest = isset($_POST['coop_interest']) ? (int)$_POST['coop_interest'] : 0;
    $feedback     = trim((string)($_POST['feedback'] ?? ''));

    if ($companyName === '') {
        echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อสถานประกอบการ / หน่วยงาน"]);
        exit;
    }
    if ($evaluatorName === '') {
        echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อ-นามสกุลของผู้ประเมิน"]);
        exit;
    }

    $rawAnswers = $_POST['answers'] ?? [];
    if (is_string($rawAnswers)) {
        $rawAnswers = json_decode($rawAnswers, true) ?? [];
    }

    if (empty($rawAnswers) || !is_array($rawAnswers)) {
        echo json_encode(["success" => false, "message" => "กรุณาตอบแบบประเมินให้ครบถ้วนทุกข้อ"]);
        exit;
    }

    $stmtActive = $pdo->query("SELECT id FROM employer_survey_questions WHERE is_active = 1");
    $activeQids = $stmtActive->fetchAll(PDO::FETCH_COLUMN);

    $scores = [];
    $validAnswers = [];
    foreach ($activeQids as $qid) {
        if (!isset($rawAnswers[$qid]) || !is_numeric($rawAnswers[$qid])) {
            echo json_encode(["success" => false, "message" => "กรุณาตอบแบบประเมินให้ครบทุกข้อก่อนส่งข้อมูลครับ"]);
            exit;
        }
        $scoreVal = (int)$rawAnswers[$qid];
        if ($scoreVal < 1 || $scoreVal > 5) {
            echo json_encode(["success" => false, "message" => "คะแนนการประเมินต้องอยู่ระหว่าง 1 ถึง 5"]);
            exit;
        }
        $scores[] = $scoreVal;
        $validAnswers[$qid] = $scoreVal;
    }

    $overallScore = count($scores) > 0 ? round(array_sum($scores) / count($scores), 2) : 0.00;
    $token = bin2hex(random_bytes(16));
    $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
    $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

    try {
        $pdo->beginTransaction();

        $stmtIns = $pdo->prepare("INSERT INTO employer_surveys 
            (token, alumni_id, student_id, alumni_name, alumni_major, company_name, company_province, evaluator_name, evaluator_position, evaluator_email, evaluator_phone, work_duration, overall_score, strengths, improvements, willing_to_hire_again, coop_interest, feedback, ip_address, user_agent, created_at) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $stmtIns->execute([
            $token,
            $alumniId,
            $studentId,
            $alumniName,
            $alumniMajor,
            $companyName,
            $companyProvince,
            $evaluatorName,
            $evaluatorPos,
            $evaluatorEmail,
            $evaluatorPhone,
            $workDuration,
            $overallScore,
            $strengths,
            $improvements,
            $willingToHire,
            $coopInterest,
            $feedback,
            $ip,
            $ua
        ]);
        $surveyId = (int)$pdo->lastInsertId();

        $stmtAns = $pdo->prepare("INSERT INTO employer_survey_answers (survey_id, question_id, score) VALUES (?, ?, ?)");
        foreach ($validAnswers as $qid => $sc) {
            $stmtAns->execute([$surveyId, $qid, $sc]);
        }

        $pdo->commit();

        echo json_encode([
            "success" => true,
            "message" => "บันทึกผลการประเมินความพึงพอใจเรียบร้อยแล้ว คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ขอขอบพระคุณเป็นอย่างยิ่งครับ",
            "token" => $token,
            "survey_id" => $surveyId,
            "overall_score" => $overallScore
        ]);
    } catch (Exception $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage()]);
    }
    exit;
}

$page_title = "แบบประเมินความพึงพอใจของผู้ใช้บัณฑิต | คณะเทคโนโลยีดิจิทัล มรภ.เชียงราย";
$page_description = "แบบประเมินความพึงพอใจของนายจ้างและสถานประกอบการต่อบัณฑิต คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย เพื่อการประกันคุณภาพการศึกษาและพัฒนาหลักสูตร";
$og_title = "แบบประเมินความพึงพอใจของผู้ใช้บัณฑิต (Employer Satisfaction Survey) | DIGIT.CRRU";
$og_description = $page_description;

include 'includes/header.php';
include 'includes/navbar.php';

// Check if specific graduate is being evaluated
$targetAlumni = null;
$prefillAlumniId = !empty($_GET['alumni_id']) ? (int)$_GET['alumni_id'] : 0;
$prefillSid = trim((string)($_GET['sid'] ?? ''));

if ($prefillAlumniId > 0) {
    $stmt = $pdo->prepare("SELECT id, student_id, prefix, first_name, last_name, major, company, work_province FROM alumni WHERE id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
    $stmt->execute([$prefillAlumniId]);
    $targetAlumni = $stmt->fetch(PDO::FETCH_ASSOC);
} elseif ($prefillSid !== '') {
    $stmt = $pdo->prepare("SELECT id, student_id, prefix, first_name, last_name, major, company, work_province FROM alumni WHERE student_id = ? AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
    $stmt->execute([$prefillSid]);
    $targetAlumni = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$targetAlumni) {
        // Fallback to students table
        $stmtStd = $pdo->prepare("SELECT id, student_id, first_name, last_name, major FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmtStd->execute([$prefillSid]);
        $targetAlumni = $stmtStd->fetch(PDO::FETCH_ASSOC);
    }
}

// Fetch active questions grouped by category
$stmtQ = $pdo->query("SELECT id, category, question_text, description, order_num FROM employer_survey_questions WHERE is_active = 1 ORDER BY order_num ASC, id ASC");
$allQuestions = $stmtQ->fetchAll(PDO::FETCH_ASSOC);

$groupedQuestions = [];
foreach ($allQuestions as $q) {
    $cat = $q['category'];
    if (!isset($groupedQuestions[$cat])) {
        $groupedQuestions[$cat] = [];
    }
    $groupedQuestions[$cat][] = $q;
}

$totalQuestions = count($allQuestions);
?>

<div class="min-h-screen bg-slate-50 pb-20">

    <!-- Hero Header (Solid Navy Blue, 5-Tier Responsive) -->
    <section class="bg-[#0c1a40] text-white pt-8 sm:pt-12 md:pt-14 lg:pt-16 xl:pt-18 2xl:pt-20 pb-12 sm:pb-14 md:pb-16 lg:pb-18 2xl:pb-24 border-b border-slate-800">
        <div class="max-w-4xl lg:max-w-5xl xl:max-w-6xl 2xl:max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 2xl:px-10 text-center">
            <!-- Faculty Pill -->
            <div class="inline-flex items-center gap-1.5 sm:gap-2 px-3 sm:px-3.5 2xl:px-4.5 py-1 sm:py-1.5 2xl:py-2 rounded-full bg-slate-800/90 border border-slate-700 text-[11px] sm:text-xs md:text-sm 2xl:text-base font-medium text-slate-200 mb-3 sm:mb-4 2xl:mb-5 shadow-xs">
                <i class="ph-bold ph-buildings text-[#f15927] text-xs sm:text-sm 2xl:text-base"></i>
                <span>คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</span>
            </div>

            <!-- Main Title (5-Tier Responsive, Single Line Guaranteed) -->
            <h1 class="text-[16px] min-[360px]:text-[17.5px] min-[400px]:text-lg sm:text-2xl md:text-3xl lg:text-4xl xl:text-4xl 2xl:text-5xl font-black tracking-tight leading-tight mb-2 sm:mb-3 2xl:mb-4 text-white whitespace-nowrap overflow-hidden text-ellipsis sm:overflow-visible">
                แบบประเมินความพึงพอใจของผู้ใช้บัณฑิต
            </h1>
            <p class="text-xs sm:text-sm md:text-base 2xl:text-lg text-slate-300 max-w-2xl lg:max-w-3xl 2xl:max-w-4xl mx-auto font-normal leading-relaxed">
                แบบประเมินทักษะและความพึงพอใจต่อบัณฑิต DIGIT เพื่อนำความคิดเห็นไปพัฒนาหลักสูตรให้ตอบโจทย์การทำงานจริง
            </p>

            <!-- Standard Tag -->
            <div class="mt-3.5 sm:mt-4 2xl:mt-5 flex flex-wrap items-center justify-center gap-2 text-[11px] sm:text-xs 2xl:text-sm text-slate-300">
                <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 2xl:px-4 py-1 sm:py-1.5 2xl:py-2 rounded-lg 2xl:rounded-xl bg-slate-800 border border-slate-700">
                    <i class="ph-fill ph-clock text-amber-400 text-xs sm:text-sm 2xl:text-base"></i>
                    <span>ใช้เวลาประเมินประมาณ 3-5 นาที</span>
                </span>
            </div>
        </div>
    </section>

    <!-- Main Container -->
    <main class="max-w-4xl lg:max-w-5xl xl:max-w-6xl 2xl:max-w-7xl mx-auto px-3.5 sm:px-6 lg:px-8 2xl:px-10 -mt-6 sm:-mt-7 2xl:-mt-8 relative z-20">

        <!-- Progress Tracker Floating Pill (5-Tier Responsive) -->
        <div class="sticky top-16 sm:top-20 2xl:top-24 z-30 mb-5 sm:mb-6 2xl:mb-8 bg-white dark:bg-slate-900 rounded-xl sm:rounded-2xl 2xl:rounded-3xl p-3 sm:p-4 2xl:p-5 shadow-sm border border-slate-200 dark:border-slate-800 flex items-center justify-between gap-3 flex-wrap">
            <div class="flex items-center gap-2.5 sm:gap-3 2xl:gap-4">
                <div class="w-8 h-8 sm:w-9 sm:h-9 2xl:w-11 2xl:h-11 rounded-lg sm:rounded-xl 2xl:rounded-2xl bg-orange-50 dark:bg-orange-950/40 text-[#f15927] border border-orange-200 dark:border-orange-900/40 flex items-center justify-center text-base sm:text-lg 2xl:text-2xl font-bold shrink-0">
                    <i class="ph-bold ph-check-square-offset"></i>
                </div>
                <div>
                    <div class="text-[10px] sm:text-[11px] 2xl:text-xs font-semibold text-slate-500 uppercase tracking-wider">ความคืบหน้าการตอบ</div>
                    <div class="text-xs sm:text-sm md:text-base 2xl:text-lg font-bold text-slate-900 dark:text-white">
                        ตอบแล้ว <span id="progress-answered-count" class="text-[#f15927]">0</span> / <?= $totalQuestions ?> ข้อ
                        <span id="progress-percent" class="text-[11px] sm:text-xs 2xl:text-sm text-slate-500 ml-1 font-medium">(0%)</span>
                    </div>
                </div>
            </div>
            <div class="w-full sm:w-52 lg:w-64 2xl:w-80 bg-slate-100 dark:bg-slate-800 rounded-full h-2 sm:h-2.5 2xl:h-3 overflow-hidden border border-slate-200 dark:border-slate-700">
                <div id="progress-bar-fill" class="bg-[#f15927] h-full rounded-full transition-all duration-300" style="width: 0%"></div>
            </div>
        </div>

        <form id="employer-survey-form" onsubmit="handleSurveySubmit(event)" class="space-y-5 sm:space-y-7 2xl:space-y-9">
            <input type="hidden" name="alumni_id" value="<?= htmlspecialchars((string)($targetAlumni['id'] ?? '')) ?>">
            <input type="hidden" name="student_id" value="<?= htmlspecialchars((string)($targetAlumni['student_id'] ?? '')) ?>">

            <!-- SECTION 1: ข้อมูลสถานประกอบการและผู้ประเมิน (5-Tier Responsive) -->
            <div class="bg-white rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] p-4 sm:p-6 md:p-8 2xl:p-10 border border-slate-200 shadow-xs space-y-5 sm:space-y-6 2xl:space-y-8">
                <div class="flex items-center gap-2.5 sm:gap-3.5 2xl:gap-4 pb-3.5 sm:pb-4 border-b border-slate-100">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl sm:rounded-2xl bg-orange-50 text-[#f15927] border border-orange-200 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0">
                        <i class="ph-bold ph-buildings"></i>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base md:text-lg lg:text-xl xl:text-xl 2xl:text-2xl font-bold text-slate-900 leading-snug">
                            ส่วนที่ 1: ข้อมูลสถานประกอบการและผู้ประเมิน
                        </h2>
                        <p class="text-[11px] sm:text-xs md:text-sm 2xl:text-base text-slate-500 mt-0.5 leading-relaxed">
                            ข้อมูลนี้จะถูกเก็บรักษาเป็นความลับตามนโยบาย PDPA และใช้เพื่อการพัฒนาหลักสูตรเท่านั้น
                        </p>
                    </div>
                </div>

                <!-- Alert if prefilled for specific graduate -->
                <?php if ($targetAlumni): ?>
                <div class="p-3.5 sm:p-4 rounded-xl 2xl:rounded-2xl bg-blue-50 border border-blue-200 text-blue-950 flex items-start gap-2.5 sm:gap-3">
                    <div class="w-8 h-8 sm:w-9 sm:h-9 2xl:w-10 2xl:h-10 rounded-lg sm:rounded-xl bg-blue-600 text-white flex items-center justify-center shrink-0 mt-0.5 text-base sm:text-lg 2xl:text-xl">
                        <i class="ph-bold ph-student"></i>
                    </div>
                    <div>
                        <div class="text-[10px] sm:text-xs 2xl:text-sm font-bold text-blue-700 uppercase tracking-wider">กำลังประเมินบัณฑิตเฉพาะบุคคล</div>
                        <div class="text-xs sm:text-sm md:text-base 2xl:text-lg font-bold text-slate-900 mt-0.5">
                            <?= htmlspecialchars(trim(($targetAlumni['prefix'] ?? '') . ' ' . ($targetAlumni['first_name'] ?? '') . ' ' . ($targetAlumni['last_name'] ?? ''))) ?>
                            <span class="text-[11px] sm:text-xs font-normal text-slate-600 font-mono">(รหัส: <?= htmlspecialchars($targetAlumni['student_id'] ?? '-') ?>)</span>
                        </div>
                        <?php if (!empty($targetAlumni['major'])): ?>
                        <div class="text-[11px] sm:text-xs 2xl:text-sm text-slate-700 mt-0.5">สาขาวิชา: <strong><?= htmlspecialchars($targetAlumni['major']) ?></strong></div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 md:gap-5 2xl:gap-6">
                    <!-- Company Name -->
                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="company_name" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            ชื่อสถานประกอบการ / องค์กร / หน่วยงาน <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="company_name" name="company_name" required
                            value="<?= htmlspecialchars($targetAlumni['company'] ?? '') ?>"
                            placeholder="เช่น บริษัท ดิจิทัล โซลูชั่น จำกัด หรือ สำนักงานพัฒนาดิจิทัล"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>

                    <!-- Company Province -->
                    <div class="space-y-1.5">
                        <label for="company_province" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            จังหวัดที่ตั้งสถานประกอบการ
                        </label>
                        <input type="text" id="company_province" name="company_province"
                            value="<?= htmlspecialchars($targetAlumni['work_province'] ?? '') ?>"
                            placeholder="เช่น เชียงราย, เชียงใหม่, กรุงเทพมหานคร"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>

                    <!-- Work Duration -->
                    <div class="space-y-1.5">
                        <label for="work_duration" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            ระยะเวลาที่บัณฑิตร่วมงานกับองค์กร
                        </label>
                        <select id="work_duration" name="work_duration"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 cursor-pointer">
                            <option value="">-- เลือกระยะเวลา --</option>
                            <option value="น้อยกว่า 6 เดือน">น้อยกว่า 6 เดือน (บัณฑิตใหม่ / สหกิจศึกษา)</option>
                            <option value="6 เดือน - 1 ปี">6 เดือน - 1 ปี</option>
                            <option value="1 - 2 ปี">1 - 2 ปี</option>
                            <option value="มากกว่า 2 ปี">มากกว่า 2 ปี</option>
                            <option value="ประเมินภาพรวมบัณฑิตหลายคน">ประเมินภาพรวมบัณฑิต DIGIT หลายคนในองค์กร</option>
                        </select>
                    </div>

                    <!-- Evaluator Name -->
                    <div class="space-y-1.5">
                        <label for="evaluator_name" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            ชื่อ-นามสกุล ผู้ประเมิน <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="evaluator_name" name="evaluator_name" required
                            placeholder="เช่น นายสมชาย มั่นคง"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>

                    <!-- Evaluator Position -->
                    <div class="space-y-1.5">
                        <label for="evaluator_position" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            ตำแหน่งของผู้ประเมิน <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" id="evaluator_position" name="evaluator_position" required
                            placeholder="เช่น ผู้จัดการฝ่ายบุคคล (HRM), Lead Engineer, กรรมการผู้จัดการ"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>

                    <!-- Evaluator Email -->
                    <div class="space-y-1.5">
                        <label for="evaluator_email" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            อีเมลสำหรับติดต่อ
                        </label>
                        <input type="email" id="evaluator_email" name="evaluator_email"
                            placeholder="your.email@company.com"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>

                    <!-- Evaluator Phone -->
                    <div class="space-y-1.5">
                        <label for="evaluator_phone" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            เบอร์โทรศัพท์ติดต่อ
                        </label>
                        <input type="tel" id="evaluator_phone" name="evaluator_phone"
                            placeholder="08X-XXX-XXXX"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>

                    <?php if (!$targetAlumni): ?>
                    <!-- Optional Alumni Name if not prefilled -->
                    <div class="sm:col-span-2 space-y-1.5">
                        <label for="alumni_name" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                            ชื่อบัณฑิตที่ประเมิน (กรณีประเมินเฉพาะบุคคล)
                        </label>
                        <input type="text" id="alumni_name" name="alumni_name"
                            placeholder="ระบุชื่อ-สกุล หรือเว้นว่างหากประเมินภาพรวมบัณฑิตของคณะที่ร่วมงาน"
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400">
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- SECTION 2: แบบประเมินสมรรถนะรายด้าน (5-Point Likert Scale - 5-Tier Responsive) -->
            <div class="space-y-5 sm:space-y-6 2xl:space-y-8">
                <div class="flex items-center justify-between gap-3 px-1">
                    <div>
                        <h2 class="text-sm sm:text-base md:text-lg lg:text-xl xl:text-xl 2xl:text-2xl font-bold text-slate-900 leading-snug">
                            ส่วนที่ 2: การประเมินสมรรถนะและความพึงพอใจ
                        </h2>
                        <p class="text-[11px] sm:text-xs md:text-sm 2xl:text-base text-slate-500 mt-0.5 leading-relaxed">
                            กรุณาเลือกระดับความพึงพอใจในแต่ละหัวข้อ (5 = มากที่สุด, 1 = น้อยที่สุด)
                        </p>
                    </div>
                </div>

                <!-- Rating Legend Banner (5-Tier Responsive - Always Single Line for Ratings) -->
                <div class="bg-slate-100 rounded-xl sm:rounded-2xl 2xl:rounded-3xl p-3 sm:p-4 2xl:p-5 border border-slate-200 text-xs 2xl:text-sm text-slate-700 flex flex-col md:flex-row md:items-center justify-between gap-2.5 sm:gap-3">
                    <span class="font-bold text-slate-900 flex items-center gap-1.5 shrink-0 text-xs sm:text-sm 2xl:text-base">
                        <i class="ph-bold ph-info text-[#f15927] text-sm sm:text-base 2xl:text-lg"></i> เกณฑ์ระดับคะแนน:
                    </span>
                    <div class="grid grid-cols-5 sm:flex sm:items-center gap-1 sm:gap-2.5 lg:gap-3 font-medium text-[10.5px] sm:text-xs 2xl:text-sm whitespace-nowrap">
                        <span class="inline-flex items-center justify-center sm:justify-start gap-1 sm:gap-1.5"><span class="w-5 h-5 2xl:w-6 2xl:h-6 rounded bg-emerald-600 text-white flex items-center justify-center font-bold text-[11px] 2xl:text-xs shrink-0">5</span> <span>มากที่สุด</span></span>
                        <span class="inline-flex items-center justify-center sm:justify-start gap-1 sm:gap-1.5"><span class="w-5 h-5 2xl:w-6 2xl:h-6 rounded bg-teal-600 text-white flex items-center justify-center font-bold text-[11px] 2xl:text-xs shrink-0">4</span> <span>มาก</span></span>
                        <span class="inline-flex items-center justify-center sm:justify-start gap-1 sm:gap-1.5"><span class="w-5 h-5 2xl:w-6 2xl:h-6 rounded bg-amber-500 text-white flex items-center justify-center font-bold text-[11px] 2xl:text-xs shrink-0">3</span> <span>ปานกลาง</span></span>
                        <span class="inline-flex items-center justify-center sm:justify-start gap-1 sm:gap-1.5"><span class="w-5 h-5 2xl:w-6 2xl:h-6 rounded bg-orange-500 text-white flex items-center justify-center font-bold text-[11px] 2xl:text-xs shrink-0">2</span> <span>น้อย</span></span>
                        <span class="inline-flex items-center justify-center sm:justify-start gap-1 sm:gap-1.5"><span class="w-5 h-5 2xl:w-6 2xl:h-6 rounded bg-rose-500 text-white flex items-center justify-center font-bold text-[11px] 2xl:text-xs shrink-0">1</span> <span>น้อยที่สุด</span></span>
                    </div>
                </div>

                <!-- Questions by Category -->
                <?php 
                $categoryIndex = 1;
                foreach ($groupedQuestions as $catTitle => $questions): 
                ?>
                <div class="bg-white rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] p-4 sm:p-6 md:p-7 2xl:p-9 border border-slate-200 shadow-xs space-y-4 2xl:space-y-5">
                    <!-- Category Header -->
                    <div class="flex items-center gap-2.5 sm:gap-3 2xl:gap-3.5 pb-3 border-b border-slate-100">
                        <span class="w-6 h-6 sm:w-7 sm:h-7 2xl:w-8 2xl:h-8 rounded-lg bg-slate-900 text-white flex items-center justify-center font-bold text-xs 2xl:text-sm shrink-0 font-outfit">
                            <?= $categoryIndex++ ?>
                        </span>
                        <h3 class="text-sm sm:text-base md:text-lg 2xl:text-xl font-bold text-slate-900 leading-snug">
                            <?= htmlspecialchars($catTitle) ?>
                        </h3>
                    </div>

                    <!-- Question Rows -->
                    <div class="space-y-3.5 sm:space-y-4 pt-1">
                        <?php foreach ($questions as $q): ?>
                        <div id="q-card-<?= $q['id'] ?>" class="p-3.5 sm:p-4 md:p-5 2xl:p-6 rounded-xl sm:rounded-2xl bg-white border border-slate-200 hover:border-slate-300 transition-all space-y-2.5 sm:space-y-3">
                            <div>
                                <div class="text-xs sm:text-sm md:text-base 2xl:text-lg font-semibold text-slate-900 leading-relaxed">
                                    <span class="text-[#f15927] font-bold font-mono mr-1.5"><?= $q['order_num'] ?>.</span>
                                    <?= htmlspecialchars($q['question_text']) ?>
                                    <span class="text-rose-500">*</span>
                                </div>
                                <?php if (!empty($q['description'])): ?>
                                <p class="text-[11px] sm:text-xs md:text-sm 2xl:text-base text-slate-500 mt-1 pl-4 sm:pl-5 leading-relaxed">
                                    <?= htmlspecialchars($q['description']) ?>
                                </p>
                                <?php endif; ?>
                            </div>

                            <!-- Rating Radios (5 to 1 - Solid Flat Colors, Responsive 5-Tier) -->
                            <div class="grid grid-cols-5 gap-1.5 sm:gap-2.5 2xl:gap-3 pt-1">
                                <?php 
                                $scoresDesc = [
                                    5 => ['title' => 'มากที่สุด', 'color' => 'peer-checked:bg-emerald-600 peer-checked:text-white peer-checked:border-emerald-600'],
                                    4 => ['title' => 'มาก', 'color' => 'peer-checked:bg-teal-600 peer-checked:text-white peer-checked:border-teal-600'],
                                    3 => ['title' => 'ปานกลาง', 'color' => 'peer-checked:bg-amber-500 peer-checked:text-white peer-checked:border-amber-500'],
                                    2 => ['title' => 'น้อย', 'color' => 'peer-checked:bg-orange-500 peer-checked:text-white peer-checked:border-orange-500'],
                                    1 => ['title' => 'น้อยที่สุด', 'color' => 'peer-checked:bg-rose-500 peer-checked:text-white peer-checked:border-rose-500']
                                ];
                                for ($s = 5; $s >= 1; $s--): 
                                ?>
                                <label class="cursor-pointer select-none">
                                    <input type="radio" name="answers[<?= $q['id'] ?>]" value="<?= $s ?>" required
                                        onchange="onQuestionAnswered(<?= $q['id'] ?>)"
                                        class="peer sr-only">
                                    <div class="h-11 sm:h-13 md:h-14 2xl:h-16 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-slate-50 hover:bg-slate-100 flex flex-col items-center justify-center transition-all cursor-pointer <?= $scoresDesc[$s]['color'] ?>">
                                        <span class="text-sm sm:text-base md:text-lg 2xl:text-xl font-bold font-outfit leading-none"><?= $s ?></span>
                                        <span class="text-[9.5px] sm:text-[10.5px] md:text-xs 2xl:text-sm font-medium mt-1 leading-none"><?= $scoresDesc[$s]['title'] ?></span>
                                    </div>
                                </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- SECTION 3: ข้อเสนอแนะเชิงคุณภาพ (Strengths & Skill Gap) (5-Tier Responsive) -->
            <div class="bg-white rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] p-4 sm:p-6 md:p-8 2xl:p-10 border border-slate-200 shadow-xs space-y-5 sm:space-y-6 2xl:space-y-8">
                <div class="flex items-center gap-2.5 sm:gap-3.5 2xl:gap-4 pb-3.5 sm:pb-4 border-b border-slate-100">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl sm:rounded-2xl bg-amber-50 text-amber-700 border border-amber-200 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0">
                        <i class="ph-bold ph-chat-text"></i>
                    </div>
                    <div>
                        <h2 class="text-sm sm:text-base md:text-lg lg:text-xl xl:text-xl 2xl:text-2xl font-bold text-slate-900 leading-snug">ส่วนที่ 3: จุดเด่นและข้อเสนอแนะเพื่อการพัฒนาหลักสูตร</h2>
                        <p class="text-[11px] sm:text-xs md:text-sm 2xl:text-base text-slate-500 mt-0.5 leading-relaxed">ข้อมูลนี้จะมีค่ายิ่งต่อการปรับปรุงรายวิชาให้ตอบโจทย์ภาคอุตสาหกรรมในอนาคต</p>
                    </div>
                </div>

                <div class="space-y-4 sm:space-y-5 2xl:space-y-6">
                    <!-- Strengths -->
                    <div class="space-y-1.5">
                        <label for="strengths" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700 flex items-center gap-1.5">
                            <i class="ph-bold ph-thumbs-up text-emerald-600"></i>
                            <span>จุดเด่นของบัณฑิตที่ท่านประทับใจ (Strengths)</span>
                        </label>
                        <textarea id="strengths" name="strengths" rows="3"
                            placeholder="เช่น มีความกระตือรือร้นในการเรียนรู้, มีทักษะด้าน Full-Stack และ AI ดีมาก, อัธยาศัยดีเข้ากับทีมได้เร็ว..."
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400"></textarea>
                    </div>

                    <!-- Improvements / Skill Gaps -->
                    <div class="space-y-1.5">
                        <label for="improvements" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700 flex items-center gap-1.5">
                            <i class="ph-bold ph-lightbulb text-amber-600"></i>
                            <span>สิ่งที่ควรพัฒนาเพิ่มเติม หรือทักษะที่ต้องการให้หลักสูตรเน้นย้ำ (Skill Gaps / Curricular Needs)</span>
                        </label>
                        <textarea id="improvements" name="improvements" rows="3"
                            placeholder="เช่น ต้องการให้เพิ่มทักษะภาษาอังกฤษเพื่อการทำงาน, การเขียน Unit Test, ความรู้ด้าน Cloud / Docker, หรือการบริหารจัดการโปรเจกต์..."
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400"></textarea>
                    </div>

                    <!-- Future Hiring & Coop Interest (Solid UI) -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4 md:gap-5 2xl:gap-6 pt-1">
                        <div class="space-y-1.5 sm:space-y-2">
                            <label class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700 flex items-center gap-1.5">
                                <i class="ph-bold ph-user-check text-blue-600"></i>
                                <span>ความยินดีรับบัณฑิตสาขานี้เข้าทำงานในอนาคต</span>
                            </label>
                            <select name="willing_to_hire_again"
                                class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 cursor-pointer">
                                <option value="ยินดีรับเข้าทำงานอย่างแน่นอน">ยินดีรับเข้าทำงานอย่างแน่นอน</option>
                                <option value="ยินดีพิจารณาเป็นลำดับต้นๆ">ยินดีพิจารณาเป็นลำดับต้นๆ</option>
                                <option value="พิจารณาตามคุณสมบัติเฉพาะตำแหน่ง">พิจารณาตามคุณสมบัติเฉพาะตำแหน่ง</option>
                                <option value="ยังไม่มีแผนการรับสมัคร">ยังไม่มีแผนการรับสมัครในขณะนี้</option>
                            </select>
                        </div>

                        <div class="space-y-1.5 sm:space-y-2">
                            <label class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700 flex items-center gap-1.5">
                                <i class="ph-bold ph-handshake text-emerald-600"></i>
                                <span>การรับนักศึกษาฝึกงาน / สหกิจศึกษา (Co-op)</span>
                            </label>
                            <select name="coop_interest"
                                class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 cursor-pointer">
                                <option value="1">ยินดีรับนักศึกษาฝึกงาน / สหกิจศึกษา</option>
                                <option value="0">ยังไม่พร้อมรับนักศึกษาในขณะนี้</option>
                            </select>
                        </div>
                    </div>

                    <!-- General Feedback -->
                    <div class="space-y-1.5">
                        <label for="feedback" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700 flex items-center gap-1.5">
                            <i class="ph-bold ph-chat-circle-dots text-slate-500"></i>
                            <span>ข้อเสนอแนะอื่นๆ สำหรับคณะเทคโนโลยีดิจิทัล</span>
                        </label>
                        <textarea id="feedback" name="feedback" rows="2"
                            placeholder="ข้อเสนอแนะทั่วไป ความร่วมมือทางวิชาการ หรือการรับนักศึกษาฝึกงาน/สหกิจศึกษา..."
                            class="w-full px-3.5 sm:px-4 2xl:px-5 py-2.5 sm:py-3 2xl:py-3.5 rounded-xl 2xl:rounded-2xl border border-slate-200 bg-white hover:border-slate-300 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-xs sm:text-sm 2xl:text-base transition-all text-slate-800 placeholder:text-slate-400"></textarea>
                    </div>
                </div>
            </div>

            <!-- Submit Button Bar (Solid Orange Button - 5-Tier Responsive) -->
            <div class="pt-2">
                <button type="submit" id="btn-submit-survey"
                    class="w-full py-3.5 sm:py-4 md:py-4.5 2xl:py-5 px-6 sm:px-8 2xl:px-10 rounded-xl 2xl:rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] active:bg-[#c43f16] active:scale-[0.99] text-white font-bold text-sm sm:text-base md:text-lg 2xl:text-xl shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-2 sm:gap-2.5 2xl:gap-3 cursor-pointer">
                    <i class="ph-bold ph-paper-plane-tilt text-lg sm:text-xl 2xl:text-2xl"></i>
                    <span>ส่งแบบประเมินความพึงพอใจ (Submit Evaluation)</span>
                </button>
                <p class="text-center text-[11px] sm:text-xs md:text-sm 2xl:text-base text-slate-500 mt-2.5 2xl:mt-3 leading-relaxed">
                    คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ขอขอบพระคุณทุกข้อคิดเห็นเพื่อการพัฒนาอย่างยั่งยืน
                </p>
            </div>
        </form>

    </main>
</div>

<script>
    const TOTAL_QUESTIONS = <?= $totalQuestions ?>;
    const answeredSet = new Set();

    function onQuestionAnswered(qid) {
        answeredSet.add(qid);
        const card = document.getElementById(`q-card-${qid}`);
        if (card) {
            card.classList.remove('border-rose-400', 'bg-rose-50');
            card.classList.add('border-emerald-300', 'bg-emerald-50/40');
        }
        updateProgress();
    }

    function updateProgress() {
        const count = answeredSet.size;
        const percent = TOTAL_QUESTIONS > 0 ? Math.round((count / TOTAL_QUESTIONS) * 100) : 0;
        
        const countEl = document.getElementById('progress-answered-count');
        const percentEl = document.getElementById('progress-percent');
        const fillEl = document.getElementById('progress-bar-fill');

        if (countEl) countEl.textContent = count;
        if (percentEl) percentEl.textContent = `(${percent}%)`;
        if (fillEl) {
            fillEl.style.width = `${percent}%`;
            if (percent === 100) {
                fillEl.classList.remove('bg-[#f15927]');
                fillEl.classList.add('bg-emerald-600');
            } else {
                fillEl.classList.add('bg-[#f15927]');
                fillEl.classList.remove('bg-emerald-600');
            }
        }
    }

    async function handleSurveySubmit(e) {
        e.preventDefault();

        // Check if all questions answered
        if (answeredSet.size < TOTAL_QUESTIONS) {
            // Find first unanswered question card
            const allRadios = document.querySelectorAll('input[type="radio"][name^="answers["]');
            const qIds = new Set();
            allRadios.forEach(r => {
                const match = r.name.match(/answers\[(\d+)\]/);
                if (match) qIds.add(parseInt(match[1]));
            });

            for (const qid of qIds) {
                if (!answeredSet.has(qid)) {
                    const card = document.getElementById(`q-card-${qid}`);
                    if (card) {
                        card.classList.add('border-rose-400', 'bg-rose-50/40');
                        card.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    }
                    break;
                }
            }

            Swal.fire({
                icon: 'warning',
                title: 'กรุณาตอบแบบประเมินให้ครบถ้วน',
                text: `ท่านตอบไปแล้ว ${answeredSet.size} จาก ${TOTAL_QUESTIONS} ข้อ กรุณาเลือกระดับคะแนนให้ครบทุกข้อก่อนส่งข้อมูลครับ`,
                confirmButtonColor: '#f15927',
                confirmButtonText: 'กลับไปตอบข้อที่เหลือ'
            });
            return;
        }

        const confirmRes = await Swal.fire({
            icon: 'question',
            title: 'ยืนยันการส่งแบบประเมิน?',
            text: 'ข้อมูลความคิดเห็นของท่านจะถูกส่งไปยังคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย เพื่อการปรับปรุงหลักสูตร',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันส่งข้อมูล',
            cancelButtonText: 'ตรวจสอบอีกครั้ง',
            confirmButtonColor: '#f15927'
        });

        if (!confirmRes.isConfirmed) return;

        const btn = document.getElementById('btn-submit-survey');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-2xl"></i> <span>กำลังบันทึกข้อมูล...</span>`;

        try {
            const form = document.getElementById('employer-survey-form');
            const formData = new FormData(form);
            formData.append('action', 'submitEmployerSurvey');

            // Submit directly to employer-survey (self-contained) with automatic fallback
            let res = await fetch('employer_survey.php?action=submitEmployerSurvey', {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            let json;
            try {
                json = await res.json();
            } catch (parseErr) {
                // If response was not JSON, fallback to api/index.php
                const apiRes = await fetch('<?= app_url("api/index.php?action=submitEmployerSurvey") ?>', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
                json = await apiRes.json();
            }

            // If standalone returned Invalid action or failed, retry with api/index.php
            if (json && !json.success && json.message && json.message.includes('Invalid action')) {
                const apiRes = await fetch('<?= app_url("api/index.php?action=submitEmployerSurvey") ?>', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin'
                });
                json = await apiRes.json();
            }

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'บันทึกไม่สำเร็จ',
                    text: json.message || 'เกิดข้อผิดพลาดในการส่งข้อมูล กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            // Success Display
            await Swal.fire({
                icon: 'success',
                title: 'ส่งแบบประเมินสำเร็จ!',
                html: `
                    <div class="space-y-3 text-left p-3 rounded-2xl bg-emerald-50 text-emerald-950 border border-emerald-200 text-sm">
                        <div class="font-bold flex items-center gap-1.5 text-emerald-800">
                            <i class="ph-fill ph-check-circle text-lg"></i>
                            <span>บันทึกผลการประเมินความพึงพอใจเรียบร้อยแล้ว</span>
                        </div>
                        <p class="text-xs text-emerald-900 leading-relaxed">
                            คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ขอขอบพระคุณท่านและสถานประกอบการเป็นอย่างสูงสำหรับข้อมูลอันทรงคุณค่า เพื่อนำไปยกระดับคุณภาพบัณฑิตให้ดียิ่งขึ้นครับ
                        </p>
                    </div>
                `,
                confirmButtonColor: '#f15927',
                confirmButtonText: 'ตกลง'
            });

            // Redirect to home or jobs
            window.location.href = '<?= app_url("alumni.php") ?>';

        } catch (err) {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: 'การเชื่อมต่อขัดข้อง',
                text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ กรุณาตรวจสอบการเชื่อมต่ออินเทอร์เน็ตแล้วลองใหม่อีกครั้งครับ',
                confirmButtonColor: '#f15927'
            });
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }
</script>

<?php include 'includes/footer.php'; ?>

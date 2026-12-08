<?php
/**
 * ReportExecutiveController.php
 * คอนโทรลเลอร์สรุปรายงานต่อผู้บริหาร (Executive Strategic Report)
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย (DIGIT.CRRU)
 */
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasAccess = $isSuperAdmin || empty($perms) || in_array('all', $perms) || in_array('reports', $perms) || in_array('alumni', $perms) || in_array('students', $perms);

if (!$hasAccess) {
    $_SESSION['flash_error'] = "คุณไม่มีสิทธิ์เข้าถึงส่วนงานสรุปรายงานต่อผู้บริหาร";
    header("Location: ../dashboard.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/project_report_db.php';
require_once __DIR__ . '/../../config/project_report_helper.php';
global $pdo;

ensureProjectReportTable($pdo);

// Filters
$filter_year = trim($_GET['year'] ?? '');
$filter_major = trim($_GET['major'] ?? '');
$active_tab = trim($_GET['tab'] ?? 'alumni');
if (!in_array($active_tab, ['alumni', 'curriculum', 'policy'])) {
    $active_tab = 'alumni';
}

// 1. Fetch filter options (Majors and Graduation Years)
$distinctMajors = $pdo->query("SELECT DISTINCT major FROM alumni WHERE (is_deleted = 0 OR is_deleted IS NULL) AND major IS NOT NULL AND major != '' ORDER BY major ASC")->fetchAll(PDO::FETCH_COLUMN);
$distinctGradYears = $pdo->query("SELECT DISTINCT grad_year FROM alumni WHERE (is_deleted = 0 OR is_deleted IS NULL) AND grad_year IS NOT NULL AND grad_year != '' ORDER BY grad_year DESC")->fetchAll(PDO::FETCH_COLUMN);

$current_thai_year = (int)date('Y') + 543;
$all_years = array_unique(array_filter(array_merge($distinctGradYears, [$current_thai_year, $current_thai_year - 1, $current_thai_year - 2, $current_thai_year - 3])));
rsort($all_years);

// 2. Build Alumni Query
$alumniWhere = " (a.is_deleted = 0 OR a.is_deleted IS NULL) ";
$params = [];

if ($filter_major !== '') {
    $alumniWhere .= " AND a.major = :major ";
    $params['major'] = $filter_major;
}
if ($filter_year !== '') {
    $alumniWhere .= " AND (a.grad_year = :year OR a.batch_gen LIKE :year_batch) ";
    $params['year'] = $filter_year;
    $params['year_batch'] = "%" . $filter_year . "%";
}

// Base alumni dataset
$stmtAlumni = $pdo->prepare("SELECT a.* FROM alumni a WHERE {$alumniWhere} ORDER BY a.updated_at DESC");
$stmtAlumni->execute($params);
$alumniList = $stmtAlumni->fetchAll(PDO::FETCH_ASSOC);

// Key Metrics Calculation
$totalAlumni = count($alumniList);
$publicAlumniCount = 0;
$employedCount = 0;
$businessCount = 0;
$freelanceCount = 0;
$studyingCount = 0;
$lookingCount = 0;
$mentorCount = 0;
$speakerCount = 0;
$vacancyCount = 0;
$salaryRanges = [];
$careerFields = [];
$workModes = ['onsite' => 0, 'hybrid' => 0, 'remote' => 0];
$provincesCount = [];
$companiesCount = [];
$skillsCount = [];
$majorBreakdown = [];

// Thai labels mapping
$careerTitles = [
    'software_dev' => 'Software & AI Development (วิศวกรรมซอฟต์แวร์และปัญญาประดิษฐ์)',
    'network_cloud' => 'Network & Cloud Infrastructure (ระบบเครือข่ายและคลาวด์)',
    'digital_media' => 'Digital Media & Animation (สื่อดิจิทัลและแอนิเมชัน)',
    'data_ai' => 'Data Science & Analytics (วิทยาศาสตร์ข้อมูลและการวิเคราะห์)',
    'ecommerce' => 'E-Commerce & Digital Business (ธุรกิจดิจิทัลและพาณิชย์อิเล็กทรอนิกส์)',
    'gov_edu' => 'Government & Education (รับราชการ / สถาบันการศึกษา)',
    'startup' => 'Startup & Tech Entrepreneur (ผู้ประกอบการเทคโนโลยี / ธุรกิจส่วนตัว)',
    'cybersecurity' => 'Cybersecurity (ความมั่นคงปลอดภัยไซเบอร์)',
    'other' => 'Other Tech Fields (สายงานดิจิทัลและเทคโนโลยีอื่นๆ)'
];

$careerShortTitles = [
    'software_dev' => 'Software & AI',
    'network_cloud' => 'Network & Cloud',
    'digital_media' => 'Digital Media',
    'data_ai' => 'Data & Analytics',
    'ecommerce' => 'E-Commerce & Biz',
    'gov_edu' => 'ข้าราชการ/การศึกษา',
    'startup' => 'Startup/ธุรกิจส่วนตัว',
    'cybersecurity' => 'Cybersecurity',
    'other' => 'อื่นๆ'
];

foreach ($alumniList as $a) {
    if (!empty($a['is_public']) && !empty($a['is_verified'])) {
        $publicAlumniCount++;
    }

    $workStatuses = array_map('trim', explode(',', (string)($a['work_status'] ?? '')));
    $isEmployedFlag = false;

    if (in_array('employed', $workStatuses)) {
        $employedCount++;
        $isEmployedFlag = true;
    }
    if (in_array('business', $workStatuses)) {
        $businessCount++;
        $isEmployedFlag = true;
    }
    if (in_array('freelance', $workStatuses)) {
        $freelanceCount++;
        $isEmployedFlag = true;
    }
    if (in_array('studying', $workStatuses)) {
        $studyingCount++;
    }
    if (in_array('looking', $workStatuses)) {
        $lookingCount++;
    }

    if (!empty($a['can_mentor'])) $mentorCount++;
    if (!empty($a['can_speaker'])) $speakerCount++;
    if (!empty($a['has_job_vacancy'])) $vacancyCount++;

    // Salary range
    $sal = trim((string)($a['salary_range'] ?? ''));
    if ($sal !== '') {
        $salaryRanges[$sal] = ($salaryRanges[$sal] ?? 0) + 1;
    }

    // Career field
    $cf = trim((string)($a['career_field'] ?? ''));
    if ($cf === '') $cf = 'other';
    $careerFields[$cf] = ($careerFields[$cf] ?? 0) + 1;

    // Work mode
    $wm = trim((string)($a['work_mode'] ?? ''));
    if (isset($workModes[$wm])) {
        $workModes[$wm]++;
    }

    // Provinces
    $prov = trim((string)($a['work_province'] ?? ''));
    if ($prov !== '') {
        $provincesCount[$prov] = ($provincesCount[$prov] ?? 0) + 1;
    }

    // Companies
    $comp = trim((string)($a['company'] ?? ''));
    if ($comp !== '') {
        $companiesCount[$comp] = ($companiesCount[$comp] ?? 0) + 1;
    }

    // Skills
    $rawSkills = (string)($a['skills'] ?? '');
    if ($rawSkills !== '') {
        $skArr = array_map('trim', explode(',', $rawSkills));
        foreach ($skArr as $sk) {
            if ($sk !== '') {
                $skillsCount[$sk] = ($skillsCount[$sk] ?? 0) + 1;
            }
        }
    }

    // Major Breakdown
    $maj = trim((string)($a['major'] ?? ''));
    if ($maj === '') $maj = 'ไม่ระบุสาขา';
    if (!isset($majorBreakdown[$maj])) {
        $majorBreakdown[$maj] = [
            'total' => 0,
            'employed' => 0,
            'business' => 0,
            'freelance' => 0,
            'looking' => 0,
            'mentors' => 0,
            'speakers' => 0,
            'vacancies' => 0
        ];
    }
    $majorBreakdown[$maj]['total']++;
    if ($isEmployedFlag) $majorBreakdown[$maj]['employed']++;
    if (in_array('business', $workStatuses)) $majorBreakdown[$maj]['business']++;
    if (in_array('freelance', $workStatuses)) $majorBreakdown[$maj]['freelance']++;
    if (in_array('looking', $workStatuses)) $majorBreakdown[$maj]['looking']++;
    if (!empty($a['can_mentor'])) $majorBreakdown[$maj]['mentors']++;
    if (!empty($a['can_speaker'])) $majorBreakdown[$maj]['speakers']++;
    if (!empty($a['has_job_vacancy'])) $majorBreakdown[$maj]['vacancies']++;
}

// Calculate total working and rate
$totalWorkingAlumni = $employedCount + $businessCount + $freelanceCount;
$employmentRate = $totalAlumni > 0 ? round(($totalWorkingAlumni / $totalAlumni) * 100, 1) : 0;

// Sort breakdowns
arsort($careerFields);
arsort($provincesCount);
arsort($companiesCount);
arsort($skillsCount);

// Executive metadata
$facultyName = "คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย";
$deanPosition = "คณบดีคณะเทคโนโลยีดิจิทัล";
$reportOfficerPosition = "รองคณบดีด้านการจัดการศึกษาและกิจการนักศึกษา";

$thaiMonthNames = ["", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];
$reportDateThai = date('j') . " " . $thaiMonthNames[(int)date('n')] . " " . ((int)date('Y') + 543);

$pageTitle = "สรุปรายงานสถานการณ์ศิษย์เก่าและตลาดแรงงานดิจิทัล ต่อผู้บริหาร (Alumni & Career Executive Insights)";
require_once __DIR__ . '/../views/reports_executive.php';

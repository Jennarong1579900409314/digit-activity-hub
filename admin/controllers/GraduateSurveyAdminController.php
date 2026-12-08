<?php
/**
 * admin/controllers/GraduateSurveyAdminController.php
 * คอนโทรลเลอร์สำหรับผู้ดูแลระบบ/ผู้บริหาร/ประธานหลักสูตร ในการติดตามภาวะการมีงานทำของบัณฑิต
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

// ตรวจสอบสิทธิ์การเข้าถึง (Admin, Superadmin, หรือผู้ได้รับมอบหมายสิทธิ์ alumni, students, reports)
$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasAccess = $isSuperAdmin || empty($perms) || in_array('all', $perms) || in_array('alumni', $perms) || in_array('students', $perms) || in_array('reports', $perms) || in_array('grievance_academic', $perms);

if (!$hasAccess) {
    $_SESSION['flash_error'] = "ท่านไม่มีสิทธิ์ในการเข้าถึงระบบติดตามภาวะการมีงานทำของบัณฑิต";
    header("Location: ../dashboard.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/graduate_survey_db.php';
global $pdo;

ensureGraduateSurveyTables($pdo);

// Direct AJAX router สำหรับการเรียก API ฝั่งแอดมิน
if (($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['action'])) && !empty($_REQUEST['action'])) {
    $action = trim((string)$_REQUEST['action']);
    $readOnlyActions = [
        'adminGetGraduateSurveyStats',
        'adminGetGraduateSurveys',
        'adminGetGraduateSurveyDetail'
    ];
    $mutatingActions = [
        'adminDeleteGraduateSurvey'
    ];
    if (in_array($action, $readOnlyActions, true) || in_array($action, $mutatingActions, true)) {
        header('Content-Type: application/json; charset=utf-8');
        if (in_array($action, $mutatingActions, true)) {
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                http_response_code(405);
                echo json_encode(['success' => false, 'message' => 'Method not allowed']);
                exit;
            }
            $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            if (!verify_csrf_token($token)) {
                http_response_code(403);
                echo json_encode(['success' => false, 'csrf_error' => true, 'message' => 'CSRF token validation failed']);
                exit;
            }
        }
        require_once __DIR__ . '/../../api/controllers/GraduateSurveyController.php';
        $ctrl = new GraduateSurveyController($pdo);
        if (method_exists($ctrl, $action)) {
            $payload = ($_SERVER['REQUEST_METHOD'] === 'POST') ? array_merge($_GET, $_POST) : $_GET;
            $ctrl->$action($payload);
            exit;
        }
    }
}

// ดึงสถิติพื้นฐานสำหรับการเรนเดอร์หน้าแรก (SSR)
$totalSurveys = (int)$pdo->query("SELECT COUNT(*) FROM graduate_surveys")->fetchColumn();
$employedCount = (int)$pdo->query("SELECT COUNT(*) FROM graduate_surveys WHERE employment_status = 'employed'")->fetchColumn();
$unemployedCount = (int)$pdo->query("SELECT COUNT(*) FROM graduate_surveys WHERE employment_status = 'unemployed_searching'")->fetchColumn();
$studyingCount = (int)$pdo->query("SELECT COUNT(*) FROM graduate_surveys WHERE employment_status = 'studying'")->fetchColumn();

$employedPct = $totalSurveys > 0 ? round(($employedCount / $totalSurveys) * 100, 1) : 0;
$directCount = (int)$pdo->query("SELECT COUNT(*) FROM graduate_surveys WHERE employment_status = 'employed' AND job_relevance = 'direct'")->fetchColumn();
$directPct = $employedCount > 0 ? round(($directCount / $employedCount) * 100, 1) : 0;

$overallMean = $totalSurveys > 0 ? round((float)$pdo->query("SELECT AVG(overall_score) FROM graduate_surveys")->fetchColumn(), 2) : 0.00;

// ดึงปีการศึกษาและสาขาวิชาที่มี
$availableYears = $pdo->query("SELECT DISTINCT graduation_year FROM graduate_surveys WHERE graduation_year IS NOT NULL AND graduation_year != '' ORDER BY graduation_year DESC")->fetchAll(PDO::FETCH_COLUMN);
$availableMajors = $pdo->query("SELECT DISTINCT major FROM graduate_surveys WHERE major IS NOT NULL AND major != '' ORDER BY major ASC")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle = "ระบบติดตามภาวะการมีงานทำของบัณฑิต (Graduate Employment Tracking) | DIGIT Admin";
require_once __DIR__ . '/../views/graduate_survey_admin.php';

<?php
/**
 * admin/controllers/EmployerSurveyAdminController.php
 * คอนโทรลเลอร์หน้าจัดการระบบประเมินความพึงพอใจของผู้ใช้บัณฑิต
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */

require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

// Permission check
$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasAccess = $isSuperAdmin || empty($perms) || in_array('all', $perms) || in_array('alumni', $perms) || in_array('students', $perms) || in_array('evaluations', $perms) || in_array('reports', $perms);

if (!$hasAccess) {
    $_SESSION['flash_error'] = "คุณไม่มีสิทธิ์เข้าถึงส่วนงานประเมินความพึงพอใจของผู้ใช้บัณฑิต";
    header("Location: ../dashboard.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/employer_survey_db.php';
global $pdo;

ensureEmployerSurveyTables($pdo);

// Direct AJAX router for Admin Employer Survey actions (Instant processor)
if (($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['action'])) && !empty($_REQUEST['action'])) {
    $action = trim((string)$_REQUEST['action']);
    $readOnlyActions = [
        'adminGetEmployerSurveyStats',
        'adminGetEmployerSurveyList',
        'adminGetEmployerSurveyDetail',
        'adminGetQuestions'
    ];
    $mutatingActions = [
        'adminDeleteEmployerSurvey',
        'adminSaveQuestion',
        'adminDeleteQuestion',
        'adminToggleQuestionStatus',
        'adminResetDefaultQuestions'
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
        require_once __DIR__ . '/../../api/controllers/EmployerSurveyController.php';
        $ctrl = new EmployerSurveyController($pdo);
        if (method_exists($ctrl, $action)) {
            $payload = ($_SERVER['REQUEST_METHOD'] === 'POST') ? array_merge($_GET, $_POST) : $_GET;
            $ctrl->$action($payload);
            exit;
        }
    }
}

// Fetch basic summary stats for instant SSR render
$totalSurveys = (int)$pdo->query("SELECT COUNT(*) FROM employer_surveys")->fetchColumn();
$overallMean = $totalSurveys > 0 ? round((float)$pdo->query("SELECT AVG(overall_score) FROM employer_surveys")->fetchColumn(), 2) : 0.00;
$totalQuestions = (int)$pdo->query("SELECT COUNT(*) FROM employer_survey_questions")->fetchColumn();
$activeQuestions = (int)$pdo->query("SELECT COUNT(*) FROM employer_survey_questions WHERE is_active = 1")->fetchColumn();

// Fetch sample alumni for specific invitation generation
$recentAlumni = $pdo->query("SELECT id, student_id, prefix, first_name, last_name, major, company FROM alumni WHERE (is_deleted = 0 OR is_deleted IS NULL) AND company IS NOT NULL AND company != '' ORDER BY id DESC LIMIT 50")->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "ประเมินความพึงพอใจของผู้ใช้บัณฑิต (Employer Satisfaction Survey) | DIGIT Admin";
require_once __DIR__ . '/../views/employer_survey_admin.php';

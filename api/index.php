<?php
$origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$currentHost = $_SERVER['HTTP_HOST'] ?? '';
$allowedOrigins = array_filter([
    $currentHost !== '' ? ($scheme . '://' . $currentHost) : '',
    'https://act.digit.crru.ac.th',
    'http://act.digit.local',
    'http://localhost'
]);
if ($origin !== '' && in_array($origin, $allowedOrigins, true)) {
    header("Access-Control-Allow-Origin: " . $origin);
    header("Access-Control-Allow-Credentials: true");
    header("Vary: Origin");
}
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, X-CSRF-TOKEN, X-Requested-With");
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit;
}

require_once __DIR__ . '/../config/security.php';
$apiActions = require __DIR__ . '/../config/api_actions.php';

// Check if POST was exceeded (PHP clears $_POST and $_FILES if post_max_size is exceeded for form-data)
$cType = $_SERVER['CONTENT_TYPE'] ?? '';
$isJsonRequest = stripos($cType, 'application/json') !== false;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !$isJsonRequest && empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
    $maxPost = ini_get('post_max_size') ?: '8M';
    echo json_encode([
        'success' => false,
        'message' => "ขนาดข้อมูลหรือไฟล์รูปภาพที่ส่งมีขนาดใหญ่เกินกว่าที่เซิร์ฟเวอร์กำหนด (สูงสุด {$maxPost}) กรุณาเลือกรูปภาพที่มีขนาดเล็กลงครับ"
    ]);
    exit;
}

// Get action from GET or POST or REQUEST
$action = $_GET['action'] ?? $_POST['action'] ?? $_REQUEST['action'] ?? null;
$requestData = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');
    $parsedJson = json_decode($rawBody, true) ?? [];
    $requestData = array_merge($_GET, $_POST, $parsedJson);
    if (!$action && isset($requestData['action'])) {
        $action = $requestData['action'];
    }
} else {
    $requestData = $_GET;
}
if ($action !== null) {
    $action = trim((string)$action);
}
unset(
    $requestData['_internal_trusted'],
    $requestData['_trusted_cloud_sync'],
    $requestData['wifi_assist'],
    $requestData['is_walkin']
);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (function_exists('generate_csrf_token') && empty($_SESSION['csrf_token'])) {
    generate_csrf_token();
}

if ($action === 'getCsrfToken') {
    echo json_encode([
        'success' => true,
        'csrf_token' => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
    ]);
    exit;
}

// --- DEBUG LOGGING REMOVED ---

if (
    isset($_SESSION['portfolio_student_id'])
    && (
        !isset($_SESSION['student_logged_in'], $_SESSION['student_id'])
        || $_SESSION['student_logged_in'] !== true
    )
) {
    set_student_api_session($_SESSION['portfolio_student_id']);
}

$actionLower = ($action !== null) ? strtolower($action) : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $exempt_actions = [
        'getActivities', 'getPublicSettings', 'getNews', 'submitContact',
        'getAlumniList', 'getAlumniStats', 'checkAlumniStudent', 'sendAlumniOtp',
        'verifyAlumniOtp', 'directAlumniAccess', 'initiateThaidAuth',
        'checkThaidAuthStatus', 'simulateThaidAuth', 'getJobList', 'getJobDetail',
        'getJobStats', 'submitJobPosting', 'sendMentorshipRequest',
        'requestPasswordResetOtp', 'verifyPasswordResetOtp',
        'getEmployerSurveyQuestions', 'submitEmployerSurvey',
        'registerEmployer', 'loginEmployer', 'logoutEmployer', 'getEmployerSession',
        'getMyJobs',
        'getInternshipPlaces', 'getInternships', 'getInternshipList', 'getInternshipStats',
        'submitGrievance', 'trackGrievance', 'rateGrievance', 'acknowledgeGrievance', 'disputeGrievance',
        'getGraduateSurveyQuestions', 'submitGraduateSurvey',
        'getActivityQuestions',
        // Public student check-in / evaluation / lookup actions (Captive Portal / WebView compatibility)
        'getStudentData', 'getCheckinStatus', 'checkPdpa', 'checkin',
        'submitCheckin', 'submitRegistration', 'walkinCheckin', 'submitEvaluation',
        'loginStudent', 'getMyActivities'
    ];
    $exemptLower = array_map('strtolower', $exempt_actions);
    $isAdminSession = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
    if (!in_array($actionLower, $exemptLower, true)) {
        $token = !empty($requestData['csrf_token']) ? (string)$requestData['csrf_token'] : (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($token === '' || empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
            $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
            http_response_code(403);
            die(json_encode([
                "success" => false, 
                "csrf_error" => true,
                "csrf_token" => $freshToken,
                "message" => "เซสชันหมดอายุหรือข้อมูลไม่ถูกต้อง กรุณารีเฟรชหน้าเว็บ (Refresh) หรือลองบันทึกใหม่อีกครั้ง"
            ]));
        }
    }
}

// --- API Rate Limiting for BOTH GET and POST (prevents GET scraping & POST abuse) ---
$isAdminSession = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
if (!$isAdminSession && function_exists('check_api_rate_limit')) {
    $client_ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    $student_id = trim((string)($requestData['student_id'] ?? $_POST['student_id'] ?? $_GET['student_id'] ?? $_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? ''));
    if (!check_api_rate_limit($client_ip, $student_id, API_RATE_LIMIT_MAX_REQUESTS)) {
        http_response_code(429);
        die(json_encode(["success" => false, "message" => "คุณทำรายการเร็วเกินไป กรุณารอสักครู่แล้วลองใหม่ครับ ⏱️"]));
    }
    $enumActions = ['getstudentdata', 'getmyactivities', 'checkalumnistudent', 'checkorderstatus'];
    if (in_array($actionLower, $enumActions, true) && !check_api_rate_limit($client_ip, 'api_lookup', 60)) {
        http_response_code(429);
        die(json_encode(["success" => false, "message" => "คุณค้นหาข้อมูลถี่เกินไป กรุณารอสักครู่แล้วลองใหม่ครับ ⏱️"]));
    }
}

// Strict case-insensitive action lookup against canonical whitelist
$apiActionsLower = [];
foreach ($apiActions as $key => $def) {
    $lowerKey = strtolower($key);
    $def['canonical'] = $key;
    $apiActionsLower[$lowerKey] = $def;
}
$actionDefinition = ($actionLower !== '' && isset($apiActionsLower[$actionLower])) ? $apiActionsLower[$actionLower] : null;
$canonicalAction = $actionDefinition['canonical'] ?? $action;

$accessLevel = $actionDefinition['access'] ?? 'public';

if ($actionDefinition) {
    $allowedMethods = $actionDefinition['methods'] ?? ['POST'];
    if (!in_array($_SERVER['REQUEST_METHOD'], $allowedMethods, true)) {
        echo json_encode(["success" => false, "message" => "Method not allowed for this action."]);
        exit;
    }
}

// Student Check (Requires Student Login, or Admin session for controller-authorized student actions)
if ($accessLevel === 'student') {
    $hasStudentSession = (isset($_SESSION['student_logged_in']) && $_SESSION['student_logged_in'] === true);
    $hasAdminSession = (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
    if (!$hasStudentSession && !$hasAdminSession) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "Unauthorized access. Student login required."]);
        exit;
    }
}

// Admin Check
if ($accessLevel === 'admin') {
    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        http_response_code(401);
        echo json_encode(["success" => false, "message" => "เซสชันแอดมินหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง"]);
        exit;
    }
}

if ($actionDefinition) {
    $matchedController = $actionDefinition['controller'];
    require_once __DIR__ . '/../config/database.php';
    require_once __DIR__ . "/controllers/$matchedController.php";
    $instance = new $matchedController($pdo);
    // Resolve canonical action method cleanly (never arbitrary case variations)
    $callableMethod = null;
    if (!empty($canonicalAction) && method_exists($instance, $canonicalAction)) {
        $callableMethod = $canonicalAction;
    } elseif (!empty($canonicalAction) && method_exists($instance, $canonicalAction . 'Place')) {
        $callableMethod = $canonicalAction . 'Place';
    } elseif (!empty($canonicalAction) && method_exists($instance, $canonicalAction . 'Places')) {
        $callableMethod = $canonicalAction . 'Places';
    } elseif (!empty($canonicalAction) && substr($canonicalAction, -6) === 'Places' && method_exists($instance, substr($canonicalAction, 0, -6))) {
        $callableMethod = substr($canonicalAction, 0, -6);
    } elseif (!empty($canonicalAction) && substr($canonicalAction, -5) === 'Place' && method_exists($instance, substr($canonicalAction, 0, -5))) {
        $callableMethod = substr($canonicalAction, 0, -5);
    }

    if ($callableMethod !== null) {
        // Record state-changing admin API actions automatically (skips read-only getters & usage-log queries)
        if (
            $isAdminSession
            && $_SERVER['REQUEST_METHOD'] === 'POST'
            && !empty($canonicalAction)
            && !preg_match('/^(get|check|fetch|poll|list|search|verify|unlock|lock)/i', $canonicalAction)
            && !in_array(strtolower($canonicalAction), ['getadminusagelogs', 'deleteadminusagelog', 'clearadminusagelogs', 'unlockadminusagelogs', 'lockadminusagelogs'], true)
        ) {
            try {
                if (file_exists(__DIR__ . '/../includes/admin_usage_log.php')) {
                    require_once __DIR__ . '/../includes/admin_usage_log.php';
                    $actMeta = admin_usage_log_resolve_action_meta($canonicalAction);
                    record_admin_usage($pdo, [
                        'event_type' => 'api_action',
                        'module' => $actMeta['module'],
                        'action_label' => $actMeta['label'],
                        'method' => 'POST',
                        'request_path' => '/api/index.php?action=' . $canonicalAction,
                        'details' => $requestData,
                        'force' => true,
                    ]);
                }
            } catch (\Throwable $e) {}
        }
        $instance->$callableMethod($requestData);
    } else {
        echo json_encode(["success" => false, "message" => "Action method missing in controller."]);
    }
} else {
    echo json_encode(["success" => false, "message" => "Invalid action specified ($action)"]);
}

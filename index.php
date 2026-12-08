<?php
// ==========================================
// FRONT CONTROLLER (Router)
// ==========================================

// รับค่า url จาก .htaccess หรือ Nginx (เช่น /activity หรือ ?url=activity)
require_once __DIR__ . '/config/security.php';
$url = isset($_GET['url']) ? trim($_GET['url'], '/') : '';
if (empty($url) && isset($_SERVER['REQUEST_URI'])) {
    $reqPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '/' && $scriptDir !== '.' && !empty($scriptDir) && strpos($reqPath, $scriptDir) === 0) {
        $reqPath = substr($reqPath, strlen($scriptDir));
    }
    $url = trim($reqPath, '/');
}

// 1. ตารางจับคู่ URL กับไฟล์ (Routing Table)
$routes = [
    ''              => 'views/home.php',          // หน้าแรก
    'index.php'     => 'views/home.php',
    'index'         => 'views/home.php',
    'home'          => 'views/home.php',
    'shirt-order' => ['controller' => 'ShirtOrderController', 'method' => 'index', 'file' => 'controllers/ShirtOrderController.php'],
    'shirt-order.php' => ['controller' => 'ShirtOrderController', 'method' => 'index', 'file' => 'controllers/ShirtOrderController.php'],
    'shirt_order' => ['controller' => 'ShirtOrderController', 'method' => 'index', 'file' => 'controllers/ShirtOrderController.php'],
    'shirt_order.php' => ['controller' => 'ShirtOrderController', 'method' => 'index', 'file' => 'controllers/ShirtOrderController.php'],
    'student-hub'   => ['controller' => 'StudentHubController', 'method' => 'index', 'file' => 'controllers/StudentHubController.php'],
    'student-hub.php' => ['controller' => 'StudentHubController', 'method' => 'index', 'file' => 'controllers/StudentHubController.php'],
    'student_hub'   => ['controller' => 'StudentHubController', 'method' => 'index', 'file' => 'controllers/StudentHubController.php'],
    'student_hub.php' => ['controller' => 'StudentHubController', 'method' => 'index', 'file' => 'controllers/StudentHubController.php'],
    'portfolio' => ['controller' => 'PortfolioController', 'method' => 'index', 'file' => 'controllers/PortfolioController.php'],
    'portfolio.php' => ['controller' => 'PortfolioController', 'method' => 'index', 'file' => 'controllers/PortfolioController.php'],
    'card' => ['controller' => 'CardController', 'method' => 'index', 'file' => 'controllers/CardController.php'],
    'card.php' => ['controller' => 'CardController', 'method' => 'index', 'file' => 'controllers/CardController.php'],
    'freshman_card' => ['controller' => 'CardController', 'method' => 'index', 'file' => 'controllers/CardController.php'],
    'freshman_card.php' => ['controller' => 'CardController', 'method' => 'index', 'file' => 'controllers/CardController.php'],
    'activity' => ['controller' => 'ActivityPageController', 'method' => 'index', 'file' => 'controllers/ActivityPageController.php'],
    'activity.php' => ['controller' => 'ActivityPageController', 'method' => 'index', 'file' => 'controllers/ActivityPageController.php'],
    'news' => 'news.php',
    'news.php' => 'news.php',
    'eligibility' => 'eligibility.php',
    'eligibility.php' => 'eligibility.php',
    'reports' => 'reports.php',
    'reports.php' => 'reports.php',
    'request-activity' => 'request_activity.php',
    'request_activity' => 'request_activity.php',
    'request_activity.php' => 'request_activity.php',
    'manual' => 'manual.php',
    'manual.php' => 'manual.php',
    'checkin' => 'checkin.php',
    'checkin.php' => 'checkin.php',
    'certificate' => 'certificate.php',
    'certificate.php' => 'certificate.php',
    'portfolio-login' => 'portfolio_login.php',
    'portfolio_login' => 'portfolio_login.php',
    'portfolio_login.php' => 'portfolio_login.php',
    'portfolio-register' => 'portfolio_register.php',
    'portfolio_register' => 'portfolio_register.php',
    'portfolio_register.php' => 'portfolio_register.php',
    'about' => 'about.php',
    'about.php' => 'about.php',
    'contact' => 'contact.php',
    'contact.php' => 'contact.php',
    'alumni' => 'alumni.php',
    'alumni.php' => 'alumni.php',
    'employment' => 'alumni.php',
    'employment.php' => 'alumni.php',
    'graduate-employment' => 'alumni.php',
    'graduate-employment.php' => 'alumni.php',
    'jobs' => 'jobs.php',
    'jobs.php' => 'jobs.php',
    'grievance' => 'grievance.php',
    'grievance.php' => 'grievance.php',
    'graduate_survey' => 'graduate_survey.php',
    'graduate_survey.php' => 'graduate_survey.php',
    'graduate-survey' => 'graduate_survey.php',
    'graduate-survey.php' => 'graduate_survey.php',
    'employer_survey' => 'employer_survey.php',
    'employer_survey.php' => 'employer_survey.php',
    'employer-survey' => 'employer_survey.php',
    'employer-survey.php' => 'employer_survey.php',
    'reset-password' => 'reset_password.php',
    'reset-password.php' => 'reset_password.php',
    'reset_password' => 'reset_password.php',
    'reset_password.php' => 'reset_password.php',
    'maintenance' => 'maintenance.php',
    'maintenance.php' => 'maintenance.php',
    'request-activity.php' => 'request_activity.php',
    'portfolio-login.php' => 'portfolio_login.php',
    'portfolio-register.php' => 'portfolio_register.php',
];

// 2. ตรวจสอบว่า URL ตรงกับตารางที่ตั้งไว้หรือไม่
if (array_key_exists($url, $routes)) {
    $target = $routes[$url];

    // Pre-fill mode parameter for employment routes
    if (in_array($url, ['employment', 'employment.php', 'graduate-employment', 'graduate-employment.php']) && !isset($_GET['mode'])) {
        $_GET['mode'] = 'employment';
    }
    
    // 2.1 ตรวจสอบว่าเป็น Object-Oriented Controller (แบบใหม่) หรือไม่
    if (is_array($target)) {
        require_once $target['file'];
        
        // ต้องการ Database Connection เพื่อส่งให้ Controller (Dependency Injection)
        require_once 'config/database.php';
        
        $className = $target['controller'];
        $method = $target['method'];
        
        // สร้าง Object และเรียกใช้งาน Method
        $controller = new $className($pdo);
        $controller->$method();
    } 
    // 2.2 รองรับ Procedural Controller (แบบเก่า)
    else {
        require_once $target;
    }
} 
else {
    // 3. Fallback (ระบบช่วยเหลือ): 
    // ถ้าพิมพ์ URL มาแบบไม่มี .php แต่ไฟล์มีอยู่จริง (เช่น /digit/about ไปหา about.php)
    $file_path = $url . '.php';
    $extensionlessWhitelist = ['about', 'activity', 'alumni', 'certificate', 'checkin', 'contact', 'eligibility', 'employer_survey', 'freshman_card', 'graduate_survey', 'grievance', 'jobs', 'maintenance', 'manual', 'news', 'portfolio', 'portfolio_login', 'portfolio_register', 'reports', 'request_activity', 'reset_password', 'shirt_order'];
    if (!empty($url) && in_array($url, $extensionlessWhitelist, true) && file_exists(__DIR__ . '/' . $file_path)) {
        require_once $file_path;
    } else {
        // 4. ถ้าไม่พบหน้าที่ต้องการเลย (404 Not Found)
        http_response_code(404);
        require_once 'includes/header.php'; // โหลด header เพื่อความสวยงาม
        echo '<div class="min-h-screen flex flex-col items-center justify-center bg-slate-50">';
        echo '<h1 class="text-6xl font-light text-slate-300 mb-4">404</h1>';
        echo '<h2 class="text-2xl font-light text-slate-800 mb-2">ไม่พบหน้าเว็บที่คุณต้องการ</h2>';
        echo '<p class="text-slate-500 mb-6">ขออภัย หน้าเว็บนี้อาจถูกลบ หรือคุณพิมพ์ URL ผิดครับ</p>';
        echo '<a href="' . htmlspecialchars(function_exists('app_url') ? app_url('') : '/') . '" class="px-6 py-3 bg-blue-600 text-white rounded-xl font-light hover:bg-blue-700 transition">กลับหน้าหลัก</a>';
        echo '</div>';
    }
}

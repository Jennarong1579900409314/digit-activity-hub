<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
require_once __DIR__ . '/app.php';
if (PHP_SAPI !== 'cli') {
    @ini_set('display_errors', '0');
    @ini_set('display_startup_errors', '0');
}

if (!function_exists('is_https_request')) {
    function is_https_request() {
        if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
            return true;
        }
        $fwdProto = strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')));
        if ($fwdProto === 'https') {
            return true;
        }
        if (strtolower(trim((string)($_SERVER['HTTP_X_FORWARDED_SSL'] ?? ''))) === 'on') {
            return true;
        }
        return isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443;
    }
}

// Baseline HTTP Security Headers (works on both Apache & Nginx)
if (PHP_SAPI !== 'cli' && !headers_sent()) {
    @header_remove('X-Powered-By');
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: geolocation=(self), camera=(self), microphone=()');
    if (is_https_request()) {
        header('Strict-Transport-Security: max-age=31536000');
    }
    $isAdminPath = strpos((string)($_SERVER['PHP_SELF'] ?? $_SERVER['REQUEST_URI'] ?? ''), '/admin/') !== false;
    $cspScriptSrc = $isAdminPath
        ? "'self' 'unsafe-inline' 'unsafe-eval' https://unpkg.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://cdn.tailwindcss.com"
        : "'self' 'unsafe-inline' https://unpkg.com https://cdn.jsdelivr.net https://cdnjs.cloudflare.com";
    $cspMediaSrc = $isAdminPath
        ? "'self' data: blob: https://assets.mixkit.co"
        : "'self' data: blob:";
    $csp = "default-src 'self'; "
         . "base-uri 'self'; "
         . "object-src 'none'; "
         . "frame-ancestors 'self'; "
         . "form-action 'self'; "
         . "script-src {$cspScriptSrc}; "
         . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net https://unpkg.com; "
         . "font-src 'self' data: https://fonts.gstatic.com https://cdn.jsdelivr.net https://unpkg.com; "
         . "img-src 'self' data: blob: https:; "
         . "media-src {$cspMediaSrc}; "
         . "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://docs.google.com https://www.canva.com https://view.officeapps.live.com https://onedrive.live.com; "
         . "connect-src 'self' data: blob: https://cdn.jsdelivr.net https://unpkg.com https://cdnjs.cloudflare.com https://onesignal.com https://*.onesignal.com; "
         . "worker-src 'self' blob: https://cdnjs.cloudflare.com https://cdn.jsdelivr.net; "
         . "manifest-src 'self'";
    header('Content-Security-Policy: ' . $csp);
}

// ============================================================================
// SYSTEM TIMINGS & RATE LIMIT CONFIGURATION (ตั้งค่าระบบหน่วงเวลาและจำกัดความถี่)
// ============================================================================
define('API_RATE_LIMIT_MAX_REQUESTS', 1200); // 1200 req/min for shared campus NAT IP
define('API_RATE_LIMIT_PER_STUDENT', 120);   // 120 req/min per student identifier    // จำนวนเรียกใช้ API สูงสุดต่อนาที (เพิ่มเป็น 60 ครั้ง/นาที ไม่หน่วงเวลาผู้ใช้ทั่วไป)
define('API_RATE_LIMIT_WINDOW_SECONDS', 60);  // ระยะเวลาคำนวณโควตา (วินาที)
define('LOGIN_MAX_FAILED_ATTEMPTS', 5);       // จำนวนครั้งที่เข้าสู่ระบบผิดพลาดได้ก่อนระงับ
define('LOGIN_LOCKOUT_DURATION_SECONDS', 180);// ระยะเวลาระงับการเข้าสู่ระบบ (วินาที) (ปรับลดเหลือ 3 นาที/180 วินาที)
define('ADMIN_SESSION_TIMEOUT_SECONDS', 28800);// ระยะเวลาเซสชันแอดมิน (วินาที) (8 ชั่วโมง เพื่อความต่อเนื่องในการทำงานของแอดมิน)

// --- Secure Session Cookie Defaults & Admin Idle Session Timeout ---
if (!function_exists('ensure_secure_session_started')) {
    function ensure_secure_session_started() {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = is_https_request();
            @ini_set('session.use_strict_mode', '1');
            @ini_set('session.cookie_httponly', '1');
            @ini_set('session.cookie_samesite', 'Lax');
            if ($isHttps) {
                @ini_set('session.cookie_secure', '1');
            }
            @session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax'
            ]);
            session_start();
        }
    }
}
ensure_secure_session_started();
if (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) {
    if (isset($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > ADMIN_SESSION_TIMEOUT_SECONDS) {
        session_unset();
        session_destroy();
        ensure_secure_session_started();
    } else {
        $_SESSION['last_activity'] = time();
    }
}
// ============================================================================

/**
 * Security Helper Functions
 */

// Generate CSRF Token
function generate_csrf_token() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

// Verify CSRF Token
function verify_csrf_token($token) {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_student_api_session($studentId, $studentName = '', $studentMajor = '') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['student_logged_in'] = true;
    $_SESSION['student_id'] = $studentId;
    $_SESSION['student_name'] = $studentName;
    $_SESSION['student_major'] = $studentMajor;
}

function set_portfolio_student_session($studentId, $studentName = '', $studentMajor = '') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    $_SESSION['portfolio_student_id'] = $studentId;
    set_student_api_session($studentId, $studentName, $studentMajor);
}

function clear_student_sessions() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    
    // Clear Remember Me Cookie
    if (isset($_COOKIE['portfolio_remember'])) {
        $isSecure = is_https_request();
        setcookie('portfolio_remember', '', [
            'expires' => time() - 3600,
            'path' => '/',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }
    
    unset(
        $_SESSION['portfolio_student_id'],
        $_SESSION['student_logged_in'],
        $_SESSION['student_id'],
        $_SESSION['student_name'],
        $_SESSION['student_major']
    );
}

if (file_exists(__DIR__ . '/env.php')) {
    require_once __DIR__ . '/env.php';
}
$portfolioRememberSecret = trim((string)($_ENV['PORTFOLIO_REMEMBER_SECRET'] ?? getenv('PORTFOLIO_REMEMBER_SECRET') ?: ''));
if ($portfolioRememberSecret === '') {
    error_log('[Security] Missing PORTFOLIO_REMEMBER_SECRET in environment.');
    $portfolioRememberSecret = hash('sha256', __FILE__ . php_uname('n') . ':ephemeral-remember-key');
}
define('PORTFOLIO_REMEMBER_SECRET', $portfolioRememberSecret);

function set_portfolio_remember_cookie($studentId, $passwordHash = '') {
    $isSecure = is_https_request();
    $payload = $studentId . ':' . substr((string)$passwordHash, 0, 16);
    $sig = hash_hmac('sha256', $payload, PORTFOLIO_REMEMBER_SECRET);
    $token = $studentId . '|' . $sig;
    setcookie('portfolio_remember', $token, [
        'expires' => time() + (86400 * 30),
        'path' => '/',
        'secure' => $isSecure,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
}

function verify_portfolio_remember_token($cookieValue, $studentId, $passwordHash = '') {
    $passwordHash = (string)$passwordHash;
    if ($passwordHash === '' || strlen($passwordHash) < 16) {
        return false;
    }
    $parts = explode('|', (string)$cookieValue);
    if (count($parts) !== 2 || $parts[0] !== (string)$studentId) {
        return false;
    }
    $hash = $parts[1];
    $payloadNew = $studentId . ':' . substr($passwordHash, 0, 16);
    return hash_equals(hash_hmac('sha256', $payloadNew, PORTFOLIO_REMEMBER_SECRET), $hash);
}

function require_admin_post_csrf($errorKey = 'message') {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }

    if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
        echo json_encode(['success' => false, $errorKey => 'Unauthorized']);
        exit;
    }

    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        echo json_encode(['success' => false, $errorKey => 'Invalid request method']);
        exit;
    }

    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($token)) {
        echo json_encode(['success' => false, $errorKey => 'CSRF Token validation failed. Request blocked.']);
        exit;
    }
}

// XSS Mitigation Helper
function h($string) {
    return htmlspecialchars($string ?? '', ENT_QUOTES, 'UTF-8');
}

// CID Encryption Helpers
$cidSalt = trim((string)($_ENV['CID_SALT'] ?? getenv('CID_SALT') ?: ''));
$cidEncKey = trim((string)($_ENV['CID_ENCRYPTION_KEY'] ?? getenv('CID_ENCRYPTION_KEY') ?: ''));
if ($cidSalt === '' || $cidEncKey === '') {
    error_log('[Security] CID_SALT or CID_ENCRYPTION_KEY missing in environment.');
}
define('CID_SALT', $cidSalt); // Used for deterministic lookup hash
define('CID_ENCRYPTION_KEY', $cidEncKey);
define('CID_ENCRYPTION_METHOD', 'AES-256-CBC');

function encrypt_cid($cid) {
    if (empty($cid)) return '';
    $key = hash('sha256', CID_ENCRYPTION_KEY);
    $iv = openssl_random_pseudo_bytes(openssl_cipher_iv_length(CID_ENCRYPTION_METHOD));
    $encrypted = openssl_encrypt($cid, CID_ENCRYPTION_METHOD, $key, 0, $iv);
    return base64_encode($encrypted . '::' . $iv);
}

function decrypt_cid($encrypted_cid) {
    if (empty($encrypted_cid)) return '';
    
    // Check if it's the old SHA-256 hash (64 hex characters)
    if (preg_match('/^[a-f0-9]{64}$/i', $encrypted_cid)) {
        return $encrypted_cid; // Cannot decrypt old hashes
    }

    $decoded = base64_decode($encrypted_cid);
    if ($decoded === false || strpos($decoded, '::') === false) {
        return $encrypted_cid; // Return as is if format doesn't match
    }

    list($encrypted_data, $iv) = explode('::', $decoded, 2);
    $key = hash('sha256', CID_ENCRYPTION_KEY);
    $decrypted = openssl_decrypt($encrypted_data, CID_ENCRYPTION_METHOD, $key, 0, $iv);
    
    return $decrypted !== false ? $decrypted : $encrypted_cid;
}

function cid_lookup_hash($cid) {
    if (empty($cid)) return '';
    return hash('sha256', trim((string)$cid) . CID_SALT);
}

// Map old hash_cid to new encrypt_cid for seamless backwards compatibility
function hash_cid($cid) {
    return encrypt_cid($cid);
}

// Map export_cid to decrypt_cid for seamless backwards compatibility
function export_cid($encrypted_cid) {
    return decrypt_cid($encrypted_cid);
}

function mask_cid($cid) {
    if (empty($cid)) return '';
    $cid = preg_replace('/[^0-9]/', '', (string)$cid);
    if (strlen($cid) === 13) {
        return substr($cid, 0, 1) . '-' . substr($cid, 1, 4) . '-XXXXX-' . substr($cid, 10, 2) . '-' . substr($cid, 12, 1);
    }
    if (strlen($cid) > 4) {
        return str_repeat('X', strlen($cid) - 4) . substr($cid, -4);
    }
    return $cid;
}

// Rate Limiting Helper (IP & Student-aware for Shared Campus Wi-Fi NAT)
if (!defined('LOGIN_ATTEMPTS_FILE')) {
    define('LOGIN_ATTEMPTS_FILE', __DIR__ . '/login_attempts.php');
}

function read_secure_json($file) {
    if (!file_exists($file)) return [];
    $fp = @fopen($file, 'rb');
    if (!$fp) return [];
    $raw = '';
    if (@flock($fp, LOCK_SH)) {
        $raw = stream_get_contents($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    if ($raw === false || $raw === '') return [];
    $json = preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw);
    return json_decode($json, true) ?? [];
}

function write_secure_json($file, $data) {
    $raw = "<?php http_response_code(403); exit; ?>\n" . json_encode($data);
    @file_put_contents($file, $raw, LOCK_EX);
}

function resolve_login_rate_key($ip = null, $student_id = '') {
    if (!$ip) {
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }
    $clean_std = trim((string)$student_id);
    if ($clean_std !== '') {
        return 'login_' . $ip . '_' . $clean_std;
    }
    return $ip;
}

function check_login_rate_limit($ip = null, $student_id = '') {
    $key = resolve_login_rate_key($ip, $student_id);
    $maxAttempts = (empty($student_id) && function_exists('is_campus_network_request') && is_campus_network_request())
        ? (LOGIN_MAX_FAILED_ATTEMPTS * 10)
        : LOGIN_MAX_FAILED_ATTEMPTS;

    $data = read_secure_json(LOGIN_ATTEMPTS_FILE);
    if (isset($data[$key])) {
        $attempts = $data[$key]['attempts'] ?? 0;
        $lockout_time = $data[$key]['lockout_time'] ?? 0;
        
        if ($attempts >= $maxAttempts) {
            if (time() - $lockout_time < LOGIN_LOCKOUT_DURATION_SECONDS) {
                return false; // Blocked
            } else {
                unset($data[$key]);
                write_secure_json(LOGIN_ATTEMPTS_FILE, $data);
                return true;
            }
        }
    }
    return true;
}

function record_failed_login($ip = null, $student_id = '') {
    $key = resolve_login_rate_key($ip, $student_id);
    $data = read_secure_json(LOGIN_ATTEMPTS_FILE);
    
    // Garbage collection: clear older than 1 hour
    $now = time();
    foreach ($data as $k => $val) {
        if (($now - ($val['lockout_time'] ?? 0)) > 3600) {
            unset($data[$k]);
        }
    }
    
    if (!isset($data[$key])) {
        $data[$key] = ['attempts' => 0, 'lockout_time' => 0];
    }
    
    $data[$key]['attempts']++;
    $data[$key]['lockout_time'] = $now;
    
    write_secure_json(LOGIN_ATTEMPTS_FILE, $data);
    return $data[$key]['attempts'];
}

function reset_login_attempts($ip = null, $student_id = '') {
    $key = resolve_login_rate_key($ip, $student_id);
    $data = read_secure_json(LOGIN_ATTEMPTS_FILE);
    $changed = false;
    if (isset($data[$key])) {
        unset($data[$key]);
        $changed = true;
    }
    if ($ip && isset($data[$ip])) {
        unset($data[$ip]);
        $changed = true;
    }
    if ($changed) {
        write_secure_json(LOGIN_ATTEMPTS_FILE, $data);
    }
}

// API Rate Limiting (Student-Friendly Soft Block)
// Stores hits per minute for IP_StudentID combination
if (!defined('API_RATE_LIMIT_FILE')) {
    define('API_RATE_LIMIT_FILE', __DIR__ . '/api_rate_limits.php');
}

function check_api_rate_limit($ip = null, $student_id = '', $limit = API_RATE_LIMIT_MAX_REQUESTS) {
    if (empty($ip)) {
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    }
    $clean_std = trim((string)$student_id);
    $isRealStudentId = ($clean_std !== '' && preg_match('/^\d{6,15}$/', $clean_std) === 1);
    $isCustomScope = ($clean_std !== '' && !$isRealStudentId);
    $isCampus = (function_exists('is_campus_network_request') && is_campus_network_request());

    // Always enforce a per-IP bucket so random student_id values cannot bypass IP rate limits
    if ($isCustomScope && $limit < API_RATE_LIMIT_MAX_REQUESTS) {
        $ipIdentifier = 'ip_' . $ip . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $clean_std);
        $ipLimit = $isCampus ? max((int)$limit, (int)$limit * 2) : max(1, (int)$limit);
    } else {
        $ipIdentifier = 'ip_' . $ip;
        $ipLimit = $isCampus ? max((int)$limit, 3000) : max((int)$limit, 1800);
    }

    $stdIdentifier = $isRealStudentId ? ('std_' . $clean_std) : '';
    $stdLimit = defined('API_RATE_LIMIT_PER_STUDENT') ? API_RATE_LIMIT_PER_STUDENT : 120;

    $fp = @fopen(API_RATE_LIMIT_FILE, 'c+b');
    if (!$fp) {
        return true; // Fail-open so file permission or lock issues never block students
    }

    $is_blocked = false;
    $justCrossedThreshold = false;
    $blockedReason = '';
    if (@flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $json = $raw ? preg_replace('/^<\?php exit;\s*\?>\s*/i', '', $raw) : '';
        $data = ($json ? json_decode($json, true) : null) ?? [];

        $now = time();
        $minute_bucket = floor($now / 60);

        // Garbage collection
        foreach ($data as $key => $info) {
            if (($now - ($info['last_time'] ?? 0)) > 120) {
                unset($data[$key]);
            }
        }

        // Increment per-IP bucket
        if (!isset($data[$ipIdentifier]) || ($data[$ipIdentifier]['bucket'] ?? 0) != $minute_bucket) {
            $data[$ipIdentifier] = ['bucket' => $minute_bucket, 'hits' => 1, 'last_time' => $now];
        } else {
            $data[$ipIdentifier]['hits']++;
            $data[$ipIdentifier]['last_time'] = $now;
        }
        if ($data[$ipIdentifier]['hits'] > $ipLimit) {
            $is_blocked = true;
            if ($data[$ipIdentifier]['hits'] === ($ipLimit + 1)) {
                $justCrossedThreshold = true;
                $blockedReason = "เกินลิมิต API ต่อ IP ({$ipLimit} ครั้ง/นาที" . ($isCustomScope ? ", scope: {$clean_std}" : '') . ")";
            }
        }

        // Also enforce per-student bucket when a valid numeric student_id is present
        if ($stdIdentifier !== '') {
            if (!isset($data[$stdIdentifier]) || ($data[$stdIdentifier]['bucket'] ?? 0) != $minute_bucket) {
                $data[$stdIdentifier] = ['bucket' => $minute_bucket, 'hits' => 1, 'last_time' => $now];
            } else {
                $data[$stdIdentifier]['hits']++;
                $data[$stdIdentifier]['last_time'] = $now;
            }
            if ($data[$stdIdentifier]['hits'] > $stdLimit) {
                $is_blocked = true;
                if (!$justCrossedThreshold && $data[$stdIdentifier]['hits'] === ($stdLimit + 1)) {
                    $justCrossedThreshold = true;
                    $blockedReason = "เกินลิมิต API ต่อรหัสนักศึกษา ({$stdLimit} ครั้ง/นาที)";
                }
            }
        }

        $out = "<?php exit; ?>\n" . json_encode($data);
        @ftruncate($fp, 0);
        @rewind($fp);
        @fwrite($fp, $out);
        @fflush($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);

    if ($justCrossedThreshold && function_exists('record_security_event')) {
        record_security_event('RATE LIMIT EXCEEDED', $blockedReason, 'medium', 'BLOCKED 429');
    }

    return !$is_blocked; // true means allowed, false means blocked
}

if (!function_exists('digit_prg_redirect')) {
    function digit_prg_redirect($url, $flashKey = '', array $flashData = []) {
        if (session_status() === PHP_SESSION_NONE && function_exists('ensure_secure_session_started')) {
            ensure_secure_session_started();
        }
        if ($flashKey !== '' && !empty($flashData)) {
            if (!isset($_SESSION['_digit_prg_flash']) || !is_array($_SESSION['_digit_prg_flash'])) {
                $_SESSION['_digit_prg_flash'] = [];
            }
            $_SESSION['_digit_prg_flash'][$flashKey] = $flashData;
        }
        header('Location: ' . $url, true, 303);
        exit;
    }
}

if (!function_exists('digit_prg_pull_flash')) {
    function digit_prg_pull_flash($flashKey) {
        if ($flashKey !== '' && !empty($_SESSION['_digit_prg_flash'][$flashKey]) && is_array($_SESSION['_digit_prg_flash'][$flashKey])) {
            $data = $_SESSION['_digit_prg_flash'][$flashKey];
            unset($_SESSION['_digit_prg_flash'][$flashKey]);
            return $data;
        }
        return [];
    }
}

if (!function_exists('digit_send_line_alert_safe')) {
    function digit_send_line_alert_safe(string $message, string $source = '', $pdo = null): bool {
        try {
            $lineNotifyFile = __DIR__ . '/line_notify.php';
            if (is_file($lineNotifyFile)) {
                require_once $lineNotifyFile;
                if (function_exists('sendLineAlert')) {
                    return (bool)sendLineAlert($message, $source, $pdo);
                }
            }
        } catch (\Throwable $t) {
            error_log('[LINE Alert Safe] ' . ($source ?: 'unknown') . ': ' . $t->getMessage());
        }
        return false;
    }
}

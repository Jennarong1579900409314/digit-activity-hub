<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Derive a server-local 32-byte encryption key for encrypted DB config fallback.
 */
function getLineConfigCryptoKey(): string {
    if (file_exists(__DIR__ . '/env.php')) {
        require_once __DIR__ . '/env.php';
        if (function_exists('load_project_env')) {
            load_project_env(false);
        }
    }

    $parts = [];
    foreach (['CID_ENCRYPTION_KEY', 'PORTFOLIO_REMEMBER_SECRET', 'DB_PASS', 'DB_USER'] as $k) {
        $v = trim((string)($_ENV[$k] ?? $_SERVER[$k] ?? getenv($k) ?: ''));
        if ($v !== '') {
            $parts[] = $k . '=' . $v;
        }
    }

    if (!empty($parts)) {
        $material = implode('|', $parts) . '|' . (realpath(__DIR__) ?: __DIR__);
        return hash('sha256', 'digit_line_cfg_v1:' . $material, true);
    }

    // Per-server fallback key when .env has no secrets at all
    $sealFile = dirname(__DIR__) . '/cache/.line_seal.php';
    if (@is_file($sealFile) && @is_readable($sealFile)) {
        $hex = @include $sealFile;
        if (is_string($hex) && strlen($hex) >= 64) {
            return hash('sha256', 'digit_line_cfg_v1:' . $hex, true);
        }
    }

    $cacheDir = dirname($sealFile);
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    $randHex = bin2hex(random_bytes(32));
    @file_put_contents($sealFile, "<?php\nreturn " . var_export($randHex, true) . ";\n", LOCK_EX);
    @chmod($sealFile, 0600);
    return hash('sha256', 'digit_line_cfg_v1:' . $randHex, true);
}

/**
 * Encrypt sensitive LINE settings (AES-256-CBC + HMAC-SHA256) before saving to DB.
 */
function encryptLineConfigPayload(array $payload): string {
    $json = json_encode($payload, JSON_UNESCAPED_UNICODE);
    $key = getLineConfigCryptoKey();
    $ivLen = openssl_cipher_iv_length('AES-256-CBC');
    $iv = random_bytes($ivLen);
    $cipher = openssl_encrypt($json, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($cipher === false) {
        return '';
    }
    $mac = hash_hmac('sha256', $iv . $cipher, $key, true);
    return 'v1:' . base64_encode($iv . $mac . $cipher);
}

/**
 * Decrypt and verify HMAC of LINE settings stored in DB.
 */
function decryptLineConfigPayload(?string $stored): array {
    if (!is_string($stored) || strpos($stored, 'v1:') !== 0) {
        return [];
    }
    $raw = base64_decode(substr($stored, 3), true);
    $ivLen = openssl_cipher_iv_length('AES-256-CBC');
    if ($raw === false || strlen($raw) <= ($ivLen + 32)) {
        return [];
    }
    $key = getLineConfigCryptoKey();
    $iv = substr($raw, 0, $ivLen);
    $mac = substr($raw, $ivLen, 32);
    $cipher = substr($raw, $ivLen + 32);
    $expectedMac = hash_hmac('sha256', $iv . $cipher, $key, true);
    if (!hash_equals($expectedMac, $mac)) {
        return [];
    }
    $plain = openssl_decrypt($cipher, 'AES-256-CBC', $key, OPENSSL_RAW_DATA, $iv);
    if ($plain === false) {
        return [];
    }
    $decoded = json_decode($plain, true);
    return is_array($decoded) ? $decoded : [];
}

/**
 * Resolve PDO safely without causing recursive database bootstrap loops.
 */
function resolveLineNotifyPdo($pdo = null) {
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!empty($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
        return $GLOBALS['pdo'];
    }
    if (!empty($GLOBALS['__digit_db_connecting'])) {
        return null;
    }
    $dbFile = __DIR__ . '/database.php';
    if (@is_file($dbFile)) {
        try {
            require_once $dbFile;
            if (!empty($GLOBALS['pdo']) && $GLOBALS['pdo'] instanceof PDO) {
                return $GLOBALS['pdo'];
            }
        } catch (\Throwable $t) {
            error_log('[LINE Notify] DB resolve error: ' . $t->getMessage());
        }
    }
    return null;
}

/**
 * Read raw environment value from $_ENV, $_SERVER, or getenv().
 */
function readLineEnvValue(string $key): string {
    foreach ([$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)] as $cand) {
        if (is_string($cand) && trim($cand) !== '') {
            return trim($cand);
        }
    }
    return '';
}

/**
 * Read LINE credentials from .env / environment first, then encrypted DB fallback.
 */
function resolveLineNotifyCredentials($pdo = null): array {
    if (file_exists(__DIR__ . '/env.php')) {
        require_once __DIR__ . '/env.php';
        if (function_exists('load_project_env')) {
            load_project_env(false);
        }
    }

    $token = readLineEnvValue('LINE_CHANNEL_ACCESS_TOKEN');
    $userId = readLineEnvValue('LINE_USER_ID');

    if (($token === '' || $userId === '') && function_exists('load_project_env')) {
        load_project_env(true);
        if ($token === '') $token = readLineEnvValue('LINE_CHANNEL_ACCESS_TOKEN');
        if ($userId === '') $userId = readLineEnvValue('LINE_USER_ID');
    }

    $hasEnvToken = ($token !== '');
    $hasEnvUser = ($userId !== '');

    if (!$hasEnvToken || !$hasEnvUser) {
        $dbPdo = resolveLineNotifyPdo($pdo);
        if ($dbPdo instanceof PDO) {
            try {
                $stmt = $dbPdo->query("SELECT setting_value FROM settings WHERE setting_key = 'line_notify_config' LIMIT 1");
                $rawCfg = $stmt ? $stmt->fetchColumn() : false;
                if (is_string($rawCfg) && $rawCfg !== '') {
                    $cfg = decryptLineConfigPayload($rawCfg);
                    if (!$hasEnvToken && !empty($cfg['token'])) {
                        $token = trim((string)$cfg['token']);
                    }
                    if (!$hasEnvUser && !empty($cfg['user_id'])) {
                        $userId = trim((string)$cfg['user_id']);
                    }
                }
            } catch (\Throwable $t) {
                error_log('[LINE Notify] DB config read error: ' . $t->getMessage());
            }
        }
    }

    $hasDbToken = ($token !== '' && !$hasEnvToken);
    $hasDbUser = ($userId !== '' && !$hasEnvUser);
    $source = 'none';
    if ($token !== '' && $userId !== '') {
        if ($hasEnvToken && $hasEnvUser) $source = 'env';
        elseif ($hasDbToken && $hasDbUser) $source = 'db_encrypted';
        else $source = 'mixed';
    } elseif ($hasEnvToken || $hasEnvUser) {
        $source = 'env_partial';
    } elseif ($hasDbToken || $hasDbUser) {
        $source = 'db_partial';
    }

    return [
        'token' => $token,
        'user_id' => $userId,
        'source' => $source,
    ];
}

/**
 * Safely update or append key=value entries in .env without losing DB/SMTP keys.
 */
function updateProjectDotEnvKeys(string $envPath, array $updates): bool {
    if ($updates === [] || @is_link($envPath)) {
        return false;
    }

    foreach ($updates as $k => $v) {
        if (!preg_match('/^[A-Z0-9_]+$/', (string)$k)) {
            return false;
        }
        if (preg_match('/[\r\n\0]/', (string)$v)) {
            return false;
        }
    }

    $dir = dirname($envPath);
    $canWrite = @is_file($envPath) ? @is_writable($envPath) : @is_writable($dir);
    if (!$canWrite) {
        return false;
    }

    $lines = [];
    if (@is_file($envPath)) {
        $content = @file_get_contents($envPath);
        if ($content === false) {
            return false;
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $lines = preg_split("/\r\n|\n|\r/", rtrim($content, "\r\n"));
        if ($lines === [ '' ]) {
            $lines = [];
        }
    }

    $seen = [];
    $outLines = [];
    foreach ($lines as $line) {
        $replaced = false;
        $trimmed = trim($line);
        if ($trimmed !== '' && strpos($trimmed, '#') !== 0 && strpos($trimmed, '=') !== false) {
            list($kPart) = explode('=', $trimmed, 2);
            $kName = trim($kPart);
            if (array_key_exists($kName, $updates)) {
                $safeVal = str_replace('"', '', (string)$updates[$kName]);
                $outLines[] = $kName . '="' . $safeVal . '"';
                $seen[$kName] = true;
                $replaced = true;
            }
        }
        if (!$replaced) {
            $outLines[] = $line;
        }
    }

    $needHeader = false;
    foreach ($updates as $k => $v) {
        if (empty($seen[$k])) {
            $needHeader = true;
            break;
        }
    }
    if ($needHeader && !empty($outLines)) {
        $outLines[] = '';
        $outLines[] = '# LINE Messaging API Alerts';
    }
    foreach ($updates as $k => $v) {
        if (empty($seen[$k])) {
            $safeVal = str_replace('"', '', (string)$v);
            $outLines[] = $k . '="' . $safeVal . '"';
        }
    }

    $finalContent = implode("\n", $outLines) . "\n";
    $ok = (@file_put_contents($envPath, $finalContent, LOCK_EX) !== false);
    if ($ok) {
        @chmod($envPath, 0600);
        $projectEnvReal = @realpath(__DIR__ . '/..');
        $targetDirReal = @realpath(dirname($envPath));
        if ($projectEnvReal !== false && $targetDirReal === $projectEnvReal && basename($envPath) === '.env') {
            foreach ($updates as $k => $v) {
                $_ENV[$k] = $v;
                $_SERVER[$k] = $v;
            }
        }
    }
    return $ok;
}

/**
 * Save LINE credentials to .env (when writable) and AES-256 encrypted DB fallback.
 */
function saveLineNotifyCredentials(string $token, string $userId, $pdo = null): array {
    $token = preg_replace('/\s+/', '', trim($token, " \t\n\r\0\x0B\"'"));
    $userId = trim($userId, " \t\n\r\0\x0B\"'");

    if (strlen($token) < 20 || preg_match('/[\r\n\0]/', $token)) {
        return ['ok' => false, 'message' => 'รูปแบบ LINE Channel Access Token ไม่ถูกต้อง'];
    }
    if (!preg_match('/^[UCR][A-Za-z0-9]{10,80}$/', $userId)) {
        return ['ok' => false, 'message' => 'รูปแบบ LINE User ID ไม่ถูกต้อง (ต้องขึ้นต้นด้วย U, C หรือ R เช่น Uacbaec...)'];
    }

    $envPath = __DIR__ . '/../.env';
    $envWritten = updateProjectDotEnvKeys($envPath, [
        'LINE_CHANNEL_ACCESS_TOKEN' => $token,
        'LINE_USER_ID' => $userId,
    ]);

    $dbSaved = false;
    $dbPdo = resolveLineNotifyPdo($pdo);
    if ($dbPdo instanceof PDO) {
        try {
            $enc = encryptLineConfigPayload([
                'token' => $token,
                'user_id' => $userId,
                'updated_at' => date('c'),
                'updated_by' => $_SESSION['admin_user'] ?? 'admin',
            ]);
            if ($enc !== '') {
                $stmt = $dbPdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('line_notify_config', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stmt->execute([$enc]);
                $dbSaved = true;
            }
        } catch (\Throwable $t) {
            error_log('[LINE Notify] DB config save error: ' . $t->getMessage());
        }
    }

    if (!$envWritten && !$dbSaved) {
        return [
            'ok' => false,
            'env_written' => false,
            'db_saved' => false,
            'message' => 'ไม่สามารถบันทึกค่าลงทั้ง .env และฐานข้อมูลได้',
        ];
    }

    return [
        'ok' => true,
        'env_written' => $envWritten,
        'db_saved' => $dbSaved,
        'message' => 'บันทึกการตั้งค่า LINE เรียบร้อยแล้ว',
    ];
}

/**
 * Ordered list of verified SSL CA options compatible with both Linux/aaPanel and Windows.
 */
function buildLineCaCandidates(): array {
    $candidates = [];
    $bundledCa = __DIR__ . '/cacert.pem';
    if (@is_file($bundledCa) && @is_readable($bundledCa)) {
        $candidates[] = ['source' => 'bundled_cacert', 'cainfo' => $bundledCa, 'native' => false];
    }

    $iniCurlCa = trim((string)ini_get('curl.cainfo'));
    $iniSslCa = trim((string)ini_get('openssl.cafile'));
    if ($iniCurlCa !== '' && @is_readable($iniCurlCa)) {
        $candidates[] = ['source' => 'php_ini', 'cainfo' => $iniCurlCa, 'native' => false];
    } elseif ($iniSslCa !== '' && @is_readable($iniSslCa)) {
        $candidates[] = ['source' => 'php_ini', 'cainfo' => $iniSslCa, 'native' => false];
    }

    if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
        $candidates[] = ['source' => 'windows_native', 'cainfo' => '', 'native' => true];
    } else {
        foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/ca-bundle.pem'] as $caPath) {
            if (@is_readable($caPath)) {
                $candidates[] = ['source' => 'system_ca', 'cainfo' => $caPath, 'native' => false];
                break;
            }
        }
    }

    $candidates[] = ['source' => 'curl_default', 'cainfo' => '', 'native' => false];
    return $candidates;
}

/**
 * Configure strict TLS verification on a cURL handle using the selected CA candidate.
 */
function applyLineCurlCaOption($ch, array $caOption): void {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    if (!empty($caOption['cainfo'])) {
        curl_setopt($ch, CURLOPT_CAINFO, $caOption['cainfo']);
    } elseif (!empty($caOption['native']) && defined('CURLSSLOPT_NATIVE_CA')) {
        curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    }
}

/**
 * Backwards-compatible helper applying primary TLS CA option on a cURL handle.
 */
function configureLineCurlSsl($ch): string {
    $candidates = buildLineCaCandidates();
    $primary = $candidates[0] ?? ['source' => 'curl_default', 'cainfo' => '', 'native' => false];
    applyLineCurlCaOption($ch, $primary);
    return $primary['source'];
}

/**
 * Execute an HTTP request against LINE Messaging API with strict TLS & IPv4/CA resilience.
 */
function executeLineHttpRequest(string $url, string $method, string $token, ?string $jsonBody = null, int $timeoutSec = 8): array {
    if (!function_exists('curl_init')) {
        return [
            'ok' => false,
            'http_code' => 0,
            'curl_errno' => 0,
            'curl_error' => 'PHP cURL extension is not enabled',
            'body' => '',
            'ca_source' => 'none',
            'ip_mode' => 'default',
        ];
    }

    $caList = buildLineCaCandidates();
    $plans = [
        ['ca' => $caList[0], 'ipv4' => false],
    ];
    if (defined('CURL_IPRESOLVE_V4')) {
        $plans[] = ['ca' => $caList[0], 'ipv4' => true];
    }
    if (count($caList) > 1) {
        $plans[] = ['ca' => $caList[1], 'ipv4' => defined('CURL_IPRESOLVE_V4')];
    }

    $last = [];
    foreach ($plans as $idx => $plan) {
        $ch = curl_init($url);
        $headers = [
            'Authorization: Bearer ' . $token,
            'Expect:',
        ];
        if (strtoupper($method) === 'POST') {
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, (string)$jsonBody);
            $headers[] = 'Content-Type: application/json; charset=utf-8';
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, min(4, max(2, $timeoutSec - 1)));
        curl_setopt($ch, CURLOPT_TIMEOUT, $timeoutSec);
        applyLineCurlCaOption($ch, $plan['ca']);
        if (!empty($plan['ipv4']) && defined('CURL_IPRESOLVE_V4')) {
            curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
        }

        $res = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $errno = curl_errno($ch);
        $error = curl_error($ch);
        curl_close($ch);

        $last = [
            'ok' => ($res !== false && $httpCode >= 200 && $httpCode < 300),
            'http_code' => $httpCode,
            'curl_errno' => $errno,
            'curl_error' => $error,
            'body' => ($res !== false) ? (string)$res : '',
            'ca_source' => $plan['ca']['source'],
            'ip_mode' => !empty($plan['ipv4']) ? 'ipv4' : 'auto',
        ];

        // Received an actual HTTP response from LINE — no transport retry needed
        if ($res !== false && $httpCode > 0) {
            return $last;
        }

        // Only retry on transport / CA failures (DNS/connect/timeout/TLS CA)
        if ($idx === 0 && !in_array($errno, [6, 7, 28, 35, 56, 60, 77], true)) {
            return $last;
        }
    }

    return $last;
}

/**
 * Verify Channel Access Token (and optionally User ID friendship) via read-only LINE GET APIs.
 */
function verifyLineBotCredentials(string $token, string $userId = ''): array {
    $botRes = executeLineHttpRequest('https://api.line.me/v2/bot/info', 'GET', $token, null, 6);
    if (!$botRes['ok']) {
        $decoded = json_decode($botRes['body'], true);
        $apiMsg = is_array($decoded) && !empty($decoded['message']) ? (string)$decoded['message'] : '';
        return [
            'ok' => false,
            'http_code' => $botRes['http_code'],
            'curl_errno' => $botRes['curl_errno'],
            'curl_error' => $botRes['curl_error'],
            'api_message' => $apiMsg,
            'ca_source' => $botRes['ca_source'],
        ];
    }

    $botInfo = json_decode($botRes['body'], true) ?: [];
    $profileOk = null;
    if ($userId !== '' && strpos($userId, 'U') === 0) {
        $profRes = executeLineHttpRequest('https://api.line.me/v2/bot/profile/' . rawurlencode($userId), 'GET', $token, null, 5);
        $profileOk = $profRes['ok'];
    }

    return [
        'ok' => true,
        'http_code' => $botRes['http_code'],
        'bot_name' => (string)($botInfo['displayName'] ?? ''),
        'basic_id' => (string)($botInfo['basicId'] ?? ''),
        'profile_ok' => $profileOk,
        'ca_source' => $botRes['ca_source'],
    ];
}

/**
 * Save sanitized last delivery attempt snapshot for Admin Settings diagnostics.
 */
/**
 * Intercept security & auth alerts passing through LINE Notify and persist them into Security & Attack Logs.
 * Deduplicates WAF events that were already logged by send_security_alert(), updating their LINE delivery status instead.
 */
function captureSecurityEventFromLineAlert(string $text, string $source, array $result): void {
    try {
        if (!function_exists('record_security_event')) {
            $monFile = __DIR__ . '/security_monitor.php';
            if (is_file($monFile)) {
                require_once $monFile;
            }
        }
        if (!function_exists('record_security_event')) {
            return;
        }

        $lineOk = !empty($result['ok']);
        $lineHttp = (int)($result['http_code'] ?? 0);
        $srcLower = strtolower(trim($source));

        // Never log manual test pings from Settings page as security incidents
        if ($srcLower === 'admin_settings_test') {
            return;
        }

        // Case 1: Already logged by send_security_alert() in this same request -> just attach LINE delivery status (no duplicate!)
        $lastWafId = (string)($GLOBALS['__digit_last_waf_event_id'] ?? '');
        $lastWafTs = (int)($GLOBALS['__digit_last_waf_event_ts'] ?? 0);
        if ($lastWafId !== '' && (time() - $lastWafTs) <= 10 && stripos($source, 'WAF:') === 0) {
            if (function_exists('update_security_event_line_status')) {
                update_security_event_line_status($lastWafId, $lineOk, $lineHttp, $source);
            }
            return;
        }

        // Case 2: Detect security / intrusion / auth / lockout alerts sent through LINE from ANY module
        $isSecuritySource = (
            stripos($srcLower, 'waf:') === 0 ||
            strpos($srcLower, 'login') !== false ||
            strpos($srcLower, 'password') !== false ||
            strpos($srcLower, 'reset') !== false ||
            strpos($srcLower, 'security') !== false
        );
        $isSecurityKeyword = (bool)preg_match('/(SECURITY\s+ALERT|INTRUSION|DANGEROUS\s+FILE|BANNED\s+IP|WAF|พยายามอัปโหลด|ไฟล์อันตราย|ถูกแบน|ล็อกชั่วคราว|ระงับชั่วคราว|ผิดพลาดหลายครั้ง|เข้าสู่ระบบแอดมิน|รีเซ็ตรหัสผ่าน|โจมตี|Payload|ถูกบล็อก)/iu', $text);

        if (!$isSecuritySource && !$isSecurityKeyword) {
            return; // Regular business notification (e.g. new job post, grievance ack, activity request)
        }

        // Classify event type, severity, and defense action automatically
        $type = 'LINE SECURITY ALERT';
        $severity = 'high';
        $actionTaken = 'ALERTED';

        if (preg_match('/DANGEROUS\s+FILE|ไฟล์อันตราย|พยายามอัปโหลด/iu', $text)) {
            $type = 'DANGEROUS FILE UPLOAD';
            $severity = 'critical';
            $actionTaken = 'BLOCKED 403';
        } elseif (preg_match('/INTRUSION|Payload\s*อันตราย|\bWAF\b/iu', $text)) {
            $type = 'INTRUSION DETECTED (WAF)';
            $severity = 'critical';
            $actionTaken = 'BLOCKED 403';
        } elseif (preg_match('/BANNED\s+IP|ถูกแบน/iu', $text)) {
            $type = 'BANNED IP';
            $severity = 'critical';
            $actionTaken = 'BANNED 15m';
        } elseif (preg_match('/ล็อกชั่วคราว|ระงับ|ผิดพลาดหลายครั้ง|ถูกบล็อก|LOCKED|BRUTE/iu', $text)) {
            $type = 'ACCOUNT / IP LOCKED';
            $severity = 'high';
            $actionTaken = 'LOCKED 429';
        } elseif (strpos($srcLower, 'admin/login') !== false || preg_match('/มีการเข้าสู่ระบบแอดมิน/u', $text)) {
            $type = 'ADMIN LOGIN';
            $severity = 'low';
            $actionTaken = 'LOGGED IN';
        } elseif (strpos($srcLower, 'portfolio_login') !== false) {
            $type = preg_match('/ล็อก|ผิดพลาด|ระงับ/u', $text) ? 'STUDENT LOGIN LOCKED' : 'STUDENT LOGIN ALERT';
            $severity = preg_match('/ล็อก|ผิดพลาด|ระงับ/u', $text) ? 'high' : 'low';
            $actionTaken = preg_match('/ล็อก|ผิดพลาด|ระงับ/u', $text) ? 'LOCKED 429' : 'LOGGED IN';
        } elseif (strpos($srcLower, 'password') !== false || strpos($srcLower, 'reset') !== false || preg_match('/รหัสผ่าน/u', $text)) {
            $isFail = (bool)preg_match('/ผิดพลาด|ล้มเหลว|ไม่ตรง|ล็อก|ระงับ/u', $text);
            $type = $isFail ? 'PASSWORD RESET ALERT' : 'PASSWORD RESET EVENT';
            $severity = $isFail ? 'high' : 'medium';
            $actionTaken = $isFail ? 'DENIED / MONITORED' : 'LOGGED';
        }

        // Compact single-line readable summary of the LINE alert message
        $cleanSummary = trim((string)preg_replace('/\s+/u', ' ', str_replace(["\r", "\n"], ' | ', trim($text))));
        if (function_exists('mb_substr')) {
            $cleanSummary = mb_substr($cleanSummary, 0, 360, 'UTF-8');
        } else {
            $cleanSummary = substr($cleanSummary, 0, 360);
        }

        record_security_event($type, $cleanSummary, $severity, $actionTaken, [
            'source' => 'line_hook',
            'line_source' => $source !== '' ? $source : 'line_notify',
            'line_notified' => $lineOk,
            'line_http_code' => $lineHttp,
        ]);
    } catch (\Throwable $t) {
        error_log('[LINE Security Hook] ' . $t->getMessage());
    }
}

function recordLineLastAttempt(array $result, string $source = ''): void {
    $cacheDir = dirname(__DIR__) . '/cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    $statusFile = $cacheDir . '/line_last_status.php';
    $snapshot = [
        'time' => date('Y-m-d H:i:s'),
        'source' => $source !== '' ? $source : 'system',
        'ok' => !empty($result['ok']),
        'reason' => (string)($result['reason'] ?? ''),
        'http_code' => (int)($result['http_code'] ?? 0),
        'curl_errno' => (int)($result['curl_errno'] ?? 0),
        'curl_error' => substr((string)($result['curl_error'] ?? ''), 0, 160),
        'api_message' => substr((string)($result['api_message'] ?? ''), 0, 160),
        'ca_source' => (string)($result['ca_source'] ?? ''),
        'cred_source' => (string)($result['diagnostics']['cred_source'] ?? ''),
    ];
    $raw = "<?php http_response_code(403); exit; ?>\n" . json_encode($snapshot, JSON_UNESCAPED_UNICODE);
    @file_put_contents($statusFile, $raw, LOCK_EX);
}

/**
 * Read sanitized last delivery attempt snapshot (without secrets).
 */
function getLineLastAttempt(): ?array {
    $statusFile = dirname(__DIR__) . '/cache/line_last_status.php';
    if (!@is_file($statusFile) || !@is_readable($statusFile)) {
        return null;
    }
    $raw = @file_get_contents($statusFile);
    if (!is_string($raw) || $raw === '') {
        return null;
    }
    $json = preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw);
    $decoded = json_decode((string)$json, true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Mask a secret string cleanly for admin status display (never reveals usable token).
 */
function maskLineSecretPreview(string $value): string {
    if ($value === '') {
        return '';
    }
    $len = strlen($value);
    if ($len <= 8) {
        return str_repeat('*', $len);
    }
    return substr($value, 0, 4) . '...' . substr($value, -4);
}

/**
 * Return non-sensitive diagnostic status for LINE Messaging API readiness.
 */
function getLineNotifyConfigStatus($pdo = null): array {
    $resolved = resolveLineNotifyCredentials($pdo);
    $token = $resolved['token'];
    $userId = $resolved['user_id'];

    $envPath = __DIR__ . '/../.env';
    $bundledCa = __DIR__ . '/cacert.pem';
    $envExists = @is_file($envPath);

    return [
        'env_file_exists' => $envExists,
        'env_file_readable' => @is_readable($envPath),
        'env_file_writable' => $envExists ? @is_writable($envPath) : @is_writable(dirname($envPath)),
        'cred_source' => $resolved['source'],
        'has_token' => ($token !== ''),
        'token_len' => strlen($token),
        'token_masked' => maskLineSecretPreview($token),
        'has_user_id' => ($userId !== ''),
        'user_id_masked' => maskLineSecretPreview($userId),
        'bundled_ca_exists' => (@is_file($bundledCa) && @is_readable($bundledCa)),
        'curl_loaded' => function_exists('curl_init'),
        'open_basedir_active' => (trim((string)ini_get('open_basedir')) !== ''),
        'php_version' => PHP_VERSION,
        'os_family' => PHP_OS_FAMILY,
        'last_attempt' => getLineLastAttempt(),
    ];
}

/**
 * Send a LINE push alert and return structured diagnostics + record telemetry.
 */
function sendLineAlertDetailed($text, string $source = '', $pdo = null): array {
    $diag = getLineNotifyConfigStatus($pdo);
    if (!$diag['curl_loaded']) {
        error_log('[LINE Notify] Failed: PHP cURL extension is not enabled.');
        $res = [
            'ok' => false,
            'reason' => 'curl_missing',
            'http_code' => 0,
            'curl_errno' => 0,
            'curl_error' => 'PHP cURL extension is not enabled',
            'api_message' => '',
            'ca_source' => 'none',
            'diagnostics' => $diag,
        ];
        recordLineLastAttempt($res, $source);
        captureSecurityEventFromLineAlert((string)$text, $source, $res);
        return $res;
    }

    $resolved = resolveLineNotifyCredentials($pdo);
    $line_access_token = $resolved['token'];
    $line_user_id = $resolved['user_id'];

    if ($line_access_token === '' || $line_user_id === '') {
        error_log('[LINE Notify] Skipped: LINE_CHANNEL_ACCESS_TOKEN or LINE_USER_ID is not configured.');
        $res = [
            'ok' => false,
            'reason' => 'missing_config',
            'http_code' => 0,
            'curl_errno' => 0,
            'curl_error' => '',
            'api_message' => 'LINE_CHANNEL_ACCESS_TOKEN or LINE_USER_ID is missing in .env and DB',
            'ca_source' => 'none',
            'diagnostics' => $diag,
        ];
        recordLineLastAttempt($res, $source);
        captureSecurityEventFromLineAlert((string)$text, $source, $res);
        return $res;
    }

    $line_data = [
        'to' => $line_user_id,
        'messages' => [['type' => 'text', 'text' => (string)$text]],
    ];
    $flags = defined('JSON_INVALID_UTF8_SUBSTITUTE') ? (JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE) : JSON_UNESCAPED_UNICODE;
    $payload = json_encode($line_data, $flags);
    if ($payload === false) {
        $payload = json_encode(['to' => $line_user_id, 'messages' => [['type' => 'text', 'text' => preg_replace('/[^\P{C}\n\t]/u', '', (string)$text)]]]);
    }

    $timeoutSec = ($source === 'admin_settings_test') ? 10 : 6;
    $http = executeLineHttpRequest('https://api.line.me/v2/bot/message/push', 'POST', $line_access_token, (string)$payload, $timeoutSec);

    if ($http['http_code'] === 0) {
        error_log('[LINE Notify] cURL #' . $http['curl_errno'] . ' (' . $http['ca_source'] . '/' . $http['ip_mode'] . '): ' . $http['curl_error']);
        $res = [
            'ok' => false,
            'reason' => 'curl_error',
            'http_code' => 0,
            'curl_errno' => $http['curl_errno'],
            'curl_error' => $http['curl_error'],
            'api_message' => '',
            'ca_source' => $http['ca_source'],
            'diagnostics' => $diag,
        ];
        recordLineLastAttempt($res, $source);
        captureSecurityEventFromLineAlert((string)$text, $source, $res);
        return $res;
    }

    if ($http['http_code'] >= 400) {
        $decoded = json_decode($http['body'], true);
        $apiMessage = (is_array($decoded) && !empty($decoded['message']))
            ? (string)$decoded['message']
            : substr($http['body'], 0, 200);
        error_log('[LINE Notify] HTTP ' . $http['http_code'] . ' (' . $http['ca_source'] . '): ' . $apiMessage);
        $res = [
            'ok' => false,
            'reason' => 'http_error',
            'http_code' => $http['http_code'],
            'curl_errno' => 0,
            'curl_error' => '',
            'api_message' => $apiMessage,
            'ca_source' => $http['ca_source'],
            'diagnostics' => $diag,
        ];
        recordLineLastAttempt($res, $source);
        captureSecurityEventFromLineAlert((string)$text, $source, $res);
        return $res;
    }

    $res = [
        'ok' => $http['ok'],
        'reason' => $http['ok'] ? 'ok' : 'http_error',
        'http_code' => $http['http_code'],
        'curl_errno' => 0,
        'curl_error' => '',
        'api_message' => '',
        'ca_source' => $http['ca_source'],
        'diagnostics' => $diag,
    ];
    recordLineLastAttempt($res, $source);
    captureSecurityEventFromLineAlert((string)$text, $source, $res);
    return $res;
}

/**
 * Send a LINE push alert (backwards-compatible wrapper returning bool).
 */
function sendLineAlert($text, string $source = '', $pdo = null): bool {
    if ($source === '') {
        $trace = debug_backtrace(DEBUG_BACKTRACE_IGNORE_ARGS, 2);
        if (!empty($trace[0]['file'])) {
            $root = str_replace('\\', '/', dirname(__DIR__)) . '/';
            $caller = str_replace('\\', '/', (string)$trace[0]['file']);
            $rel = (strpos($caller, $root) === 0) ? substr($caller, strlen($root)) : basename($caller);
            $source = $rel . (!empty($trace[0]['line']) ? ':' . $trace[0]['line'] : '');
        }
    }
    $result = sendLineAlertDetailed($text, $source, $pdo);
    return !empty($result['ok']);
}
?>
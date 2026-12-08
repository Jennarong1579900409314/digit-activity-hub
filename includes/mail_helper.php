<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Load env & shared line_notify crypto/CA/.env helpers without duplicating code.
 */
function digit_load_mail_support_helpers(): void {
    $envFile = __DIR__ . '/../config/env.php';
    if (is_file($envFile)) {
        require_once $envFile;
    }
    if (function_exists('load_project_env')) {
        load_project_env(false);
    }

    $lineFile = __DIR__ . '/../config/line_notify.php';
    if (is_file($lineFile)) {
        require_once $lineFile;
    }
}

/**
 * Resolve SMTP settings from .env / environment first, then encrypted DB fallback.
 */
function digit_resolve_mail_credentials($pdo = null): array {
    digit_load_mail_support_helpers();

    $readEnv = static function (string $key): string {
        foreach ([$_ENV[$key] ?? null, $_SERVER[$key] ?? null, getenv($key)] as $cand) {
            if (is_string($cand) && trim($cand) !== '') {
                return trim($cand);
            }
        }
        return '';
    };

    $host = $readEnv('MAIL_HOST');
    $portRaw = $readEnv('MAIL_PORT');
    $user = $readEnv('MAIL_USER');
    $pass = $readEnv('MAIL_PASS');

    if (($user === '' || $pass === '') && function_exists('load_project_env')) {
        load_project_env(true);
        if ($host === '') $host = $readEnv('MAIL_HOST');
        if ($portRaw === '') $portRaw = $readEnv('MAIL_PORT');
        if ($user === '') $user = $readEnv('MAIL_USER');
        if ($pass === '') $pass = $readEnv('MAIL_PASS');
    }

    $hasEnvHost = ($host !== '');
    $hasEnvUser = ($user !== '');
    $hasEnvPass = ($pass !== '');

    $usedDb = false;
    if ((!$hasEnvUser || !$hasEnvPass || !$hasEnvHost) && function_exists('resolveLineNotifyPdo') && function_exists('decryptLineConfigPayload')) {
        $dbPdo = resolveLineNotifyPdo($pdo);
        if ($dbPdo instanceof PDO) {
            try {
                $stmt = $dbPdo->query("SELECT setting_value FROM settings WHERE setting_key = 'smtp_mail_config' LIMIT 1");
                $rawCfg = $stmt ? $stmt->fetchColumn() : false;
                if (is_string($rawCfg) && $rawCfg !== '') {
                    $cfg = decryptLineConfigPayload($rawCfg);
                    if (!$hasEnvHost && !empty($cfg['host'])) {
                        $host = trim((string)$cfg['host']);
                        $usedDb = true;
                    }
                    if ($portRaw === '' && !empty($cfg['port'])) {
                        $portRaw = (string)(int)$cfg['port'];
                        $usedDb = true;
                    }
                    if (!$hasEnvUser && !empty($cfg['user'])) {
                        $user = trim((string)$cfg['user']);
                        $usedDb = true;
                    }
                    if (!$hasEnvPass && !empty($cfg['pass'])) {
                        $pass = (string)$cfg['pass'];
                        $usedDb = true;
                    }
                }
            } catch (\Throwable $t) {
                error_log('[Mail Helper] DB config read error: ' . $t->getMessage());
            }
        }
    }

    if ($host === '') {
        $host = 'smtp.gmail.com';
    }
    if ($user === '') {
        $user = 'act.digit.v1@gmail.com';
    }
    $port = (int)$portRaw;
    if ($port <= 0 || $port > 65535) {
        $port = 587;
    }

    if (stripos($host, 'gmail') !== false) {
        $pass = preg_replace('/\s+/', '', $pass);
    }

    $source = 'none';
    if ($hasEnvUser && $hasEnvPass) {
        $source = 'env';
    } elseif ($usedDb && $user !== '' && $pass !== '') {
        $source = ($hasEnvUser || $hasEnvPass) ? 'mixed' : 'db_encrypted';
    } elseif ($hasEnvUser || $hasEnvPass) {
        $source = 'env_partial';
    }

    return [
        'host' => $host,
        'port' => $port,
        'user' => $user,
        'pass' => $pass,
        'source' => $source,
    ];
}

/**
 * Save SMTP credentials to .env (when writable) and AES-256 encrypted DB fallback.
 */
function digit_save_mail_credentials(array $input, $pdo = null): array {
    digit_load_mail_support_helpers();

    $existing = digit_resolve_mail_credentials($pdo);
    $host = trim((string)($input['host'] ?? $existing['host'] ?? 'smtp.gmail.com'));
    if ($host === '') {
        $host = 'smtp.gmail.com';
    }
    $port = (int)($input['port'] ?? $existing['port'] ?? 587);
    if ($port <= 0 || $port > 65535) {
        $port = 587;
    }
    $user = trim((string)($input['user'] ?? $existing['user'] ?? ''));
    $rawPass = (string)($input['pass'] ?? '');
    $pass = (trim($rawPass) !== '') ? trim($rawPass) : (string)$existing['pass'];

    if (stripos($host, 'gmail') !== false) {
        $pass = preg_replace('/\s+/', '', $pass);
    }

    if ($host === '' || preg_match('/[\r\n\0\s]/', $host)) {
        return ['ok' => false, 'message' => 'รูปแบบ SMTP Host ไม่ถูกต้อง'];
    }
    if (!filter_var($user, FILTER_VALIDATE_EMAIL)) {
        return ['ok' => false, 'message' => 'รูปแบบอีเมลผู้ส่ง (MAIL_USER) ไม่ถูกต้อง'];
    }
    if ($pass === '' || preg_match('/[\r\n\0]/', $pass)) {
        return ['ok' => false, 'message' => 'กรุณากรอกรหัสผ่าน SMTP / Gmail App Password'];
    }

    $envWritten = false;
    if (function_exists('updateProjectDotEnvKeys')) {
        $envPath = __DIR__ . '/../.env';
        $envWritten = updateProjectDotEnvKeys($envPath, [
            'MAIL_HOST' => $host,
            'MAIL_PORT' => (string)$port,
            'MAIL_USER' => $user,
            'MAIL_PASS' => $pass,
        ]);
    }

    $dbSaved = false;
    $dbPdo = function_exists('resolveLineNotifyPdo') ? resolveLineNotifyPdo($pdo) : null;
    if ($dbPdo instanceof PDO && function_exists('encryptLineConfigPayload')) {
        try {
            $enc = encryptLineConfigPayload([
                'host' => $host,
                'port' => $port,
                'user' => $user,
                'pass' => $pass,
                'updated_at' => date('c'),
                'updated_by' => $_SESSION['admin_user'] ?? 'admin',
            ]);
            if ($enc !== '') {
                $stmt = $dbPdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('smtp_mail_config', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
                $stmt->execute([$enc]);
                $dbSaved = true;
            }
        } catch (\Throwable $t) {
            error_log('[Mail Helper] DB config save error: ' . $t->getMessage());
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
        'message' => 'บันทึกการตั้งค่าอีเมล SMTP เรียบร้อยแล้ว',
    ];
}

/**
 * Save sanitized last email delivery attempt metadata (never stores secrets).
 */
function digit_record_mail_last_attempt(array $telemetry): void {
    $cacheDir = __DIR__ . '/../cache';
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    $statusFile = $cacheDir . '/mail_last_status.php';
    $snapshot = [
        'time' => date('Y-m-d H:i:s'),
        'ok' => !empty($telemetry['ok']),
        'host' => (string)($telemetry['host'] ?? ''),
        'port' => (int)($telemetry['port'] ?? 0),
        'ip_mode' => (string)($telemetry['ip_mode'] ?? 'hostname'),
        'ca_source' => (string)($telemetry['ca_source'] ?? ''),
        'cred_source' => (string)($telemetry['cred_source'] ?? ''),
        'to_masked' => (string)($telemetry['to_masked'] ?? ''),
        'error' => mb_substr((string)($telemetry['error'] ?? ''), 0, 220, 'UTF-8'),
    ];
    $raw = "<?php http_response_code(403); exit; ?>\n" . json_encode($snapshot, JSON_UNESCAPED_UNICODE);
    @file_put_contents($statusFile, $raw, LOCK_EX);
}

/**
 * Read last email delivery attempt snapshot.
 */
function digit_get_mail_last_attempt(): ?array {
    $statusFile = __DIR__ . '/../cache/mail_last_status.php';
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
 * Mask email address safely for diagnostic telemetry.
 */
function digit_mask_email_preview(string $email): string {
    $email = trim($email);
    if ($email === '' || strpos($email, '@') === false) {
        return $email;
    }
    list($local, $domain) = explode('@', $email, 2);
    $len = mb_strlen($local, 'UTF-8');
    $prefix = mb_substr($local, 0, min(2, $len), 'UTF-8');
    return $prefix . '***@' . $domain;
}

/**
 * Return non-sensitive SMTP diagnostics for Admin Settings.
 */
function digit_get_mail_config_status($pdo = null): array {
    $cred = digit_resolve_mail_credentials($pdo);
    $envPath = __DIR__ . '/../.env';
    $bundledCa = __DIR__ . '/../config/cacert.pem';
    $userMasked = function_exists('maskLineSecretPreview') ? maskLineSecretPreview($cred['user']) : digit_mask_email_preview($cred['user']);

    return [
        'env_file_exists' => @is_file($envPath),
        'env_file_writable' => @is_file($envPath) ? @is_writable($envPath) : @is_writable(dirname($envPath)),
        'cred_source' => $cred['source'],
        'mail_host' => $cred['host'],
        'mail_port' => $cred['port'],
        'has_user' => ($cred['user'] !== ''),
        'user_display' => $cred['user'],
        'user_masked' => $userMasked,
        'has_pass' => ($cred['pass'] !== ''),
        'pass_len' => strlen($cred['pass']),
        'bundled_ca_exists' => (@is_file($bundledCa) && @is_readable($bundledCa)),
        'openssl_loaded' => extension_loaded('openssl'),
        'open_basedir_active' => (trim((string)ini_get('open_basedir')) !== ''),
        'php_version' => PHP_VERSION,
        'os_family' => PHP_OS_FAMILY,
        'last_attempt' => digit_get_mail_last_attempt(),
    ];
}

/**
 * Build strict TLS socket options for PHPMailer using explicit CA bundle & peer_name.
 */
function digit_build_smtp_ca_options(string $peerHost, array $caOption): array {
    $ssl = [
        'verify_peer' => true,
        'verify_peer_name' => true,
        'allow_self_signed' => false,
        'peer_name' => $peerHost,
    ];
    if (!empty($caOption['cainfo']) && @is_readable($caOption['cainfo'])) {
        $ssl['cafile'] = $caOption['cainfo'];
    }
    return ['ssl' => $ssl];
}

/**
 * Create a preconfigured PHPMailer SMTP instance.
 */
function digit_create_smtp_mailer(
    $fromName = 'DIGIT.CRRU Activity System',
    $timeoutSeconds = 10,
    $overridePort = null,
    $overrideHost = null,
    ?array $caOption = null,
    $peerName = null,
    $pdo = null
) {
    digit_load_mail_support_helpers();

    require_once __DIR__ . '/PHPMailer/Exception.php';
    require_once __DIR__ . '/PHPMailer/PHPMailer.php';
    require_once __DIR__ . '/PHPMailer/SMTP.php';

    $cred = digit_resolve_mail_credentials($pdo);
    $logicalHost = $cred['host'];
    $connectHost = ($overrideHost !== null && trim((string)$overrideHost) !== '') ? trim((string)$overrideHost) : $logicalHost;
    $mailPort = ($overridePort !== null) ? (int)$overridePort : $cred['port'];
    if ($mailPort <= 0 || $mailPort > 65535) {
        $mailPort = 587;
    }

    if ($caOption === null) {
        $bundledCa = __DIR__ . '/../config/cacert.pem';
        if (@is_file($bundledCa) && @is_readable($bundledCa)) {
            $caOption = ['source' => 'bundled_cacert', 'cainfo' => $bundledCa];
        } elseif (function_exists('buildLineCaCandidates')) {
            $cands = buildLineCaCandidates();
            $caOption = $cands[0] ?? ['source' => 'php_default', 'cainfo' => ''];
        } else {
            $caOption = ['source' => 'php_default', 'cainfo' => ''];
        }
    }

    $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
    $mail->isSMTP();
    $mail->Host       = $connectHost;
    $mail->SMTPAuth   = true;
    $mail->Username   = $cred['user'];
    $mail->Password   = $cred['pass'];
    $mail->Port       = $mailPort;
    $mail->SMTPSecure = ($mailPort === 465)
        ? \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS
        : \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
    $mail->CharSet    = 'UTF-8';
    $mail->Timeout    = max(1, (int)$timeoutSeconds);
    $mail->SMTPOptions = digit_build_smtp_ca_options($peerName ?: $logicalHost, $caOption);

    if ($fromName !== '') {
        $mail->setFrom($cred['user'], $fromName);
    }

    return $mail;
}

/**
 * Check if SMTP error indicates bad credentials (should not retry multiple ports).
 */
function digit_is_smtp_auth_error(string $message): bool {
    return stripos($message, 'authenticate') !== false
        || stripos($message, '535') !== false
        || stripos($message, 'Username and Password not accepted') !== false
        || stripos($message, 'Invalid credentials') !== false;
}

/**
 * Send email via SMTP with CA-bundle, alternate Gmail port (587/465), and IPv4 fallback resilience.
 *
 * @param string $fromName Display name for From header.
 * @param callable $configureMessage Receives PHPMailer instance to configure recipients/Subject/Body.
 * @param int $timeoutSeconds Timeout per attempt in seconds.
 * @param array $options Optional keys: pdo, capture_debug (bool), debug_lines (passed by ref via array return on mail? use property or &$debugLog).
 * @return \PHPMailer\PHPMailer\PHPMailer
 */
function digit_send_smtp_mail($fromName, callable $configureMessage, $timeoutSeconds = 8, array $options = []) {
    digit_load_mail_support_helpers();
    $pdo = $options['pdo'] ?? null;
    $cred = digit_resolve_mail_credentials($pdo);
    $logicalHost = $cred['host'];
    $primaryPort = $cred['port'];

    $caList = function_exists('buildLineCaCandidates') ? buildLineCaCandidates() : [['source' => 'php_default', 'cainfo' => '']];
    $primaryCa = $caList[0] ?? ['source' => 'php_default', 'cainfo' => ''];
    $defaultCa = ['source' => 'php_default', 'cainfo' => ''];

    $plans = [
        ['host' => $logicalHost, 'port' => $primaryPort, 'ca' => $primaryCa, 'ip_mode' => 'hostname'],
    ];

    $isGmail = stripos($logicalHost, 'gmail') !== false;
    $altPort = ($primaryPort === 465) ? 587 : 465;
    if ($isGmail && in_array($primaryPort, [465, 587], true)) {
        $plans[] = ['host' => $logicalHost, 'port' => $altPort, 'ca' => $primaryCa, 'ip_mode' => 'hostname'];
    }

    // Add IPv4 transport fallback with strict peer_name verification in case VPS IPv6 routes fail
    $ipv4 = @gethostbyname($logicalHost);
    if (is_string($ipv4) && $ipv4 !== $logicalHost && filter_var($ipv4, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
        $plans[] = ['host' => $ipv4, 'port' => $primaryPort, 'ca' => $primaryCa, 'ip_mode' => 'ipv4'];
        if ($isGmail && in_array($primaryPort, [465, 587], true)) {
            $plans[] = ['host' => $ipv4, 'port' => $altPort, 'ca' => $primaryCa, 'ip_mode' => 'ipv4'];
        }
    }

    if (!empty($primaryCa['cainfo'])) {
        $plans[] = ['host' => $logicalHost, 'port' => $primaryPort, 'ca' => $defaultCa, 'ip_mode' => 'hostname_default_ca'];
    }

    $attemptErrors = [];
    $captureDebug = !empty($options['capture_debug']);
    $lastToMasked = '';

    foreach ($plans as $plan) {
        $debugLines = [];
        $mail = digit_create_smtp_mailer(
            $fromName,
            $timeoutSeconds,
            $plan['port'],
            $plan['host'],
            $plan['ca'],
            $logicalHost,
            $pdo
        );

        if ($captureDebug) {
            $mail->SMTPDebug = 2;
            $mail->Debugoutput = static function ($str, $level) use (&$debugLines) {
                $clean = trim((string)$str);
                if ($clean !== '' && count($debugLines) < 30) {
                    // Redact base64 auth lines if any appear
                    if (preg_match('/^(AUTH |CLIENT -> SERVER: [A-Za-z0-9+\/=]{16,}$)/', $clean)) {
                        $debugLines[] = '[AUTH DATA REDACTED]';
                    } else {
                        $debugLines[] = mb_substr($clean, 0, 200, 'UTF-8');
                    }
                }
            };
        }

        $configureMessage($mail);

        $toAddrs = $mail->getToAddresses();
        if (!empty($toAddrs[0][0])) {
            $lastToMasked = digit_mask_email_preview((string)$toAddrs[0][0]);
        }

        try {
            $mail->send();
            digit_record_mail_last_attempt([
                'ok' => true,
                'host' => $logicalHost,
                'port' => $plan['port'],
                'ip_mode' => $plan['ip_mode'],
                'ca_source' => $plan['ca']['source'] ?? 'php_default',
                'cred_source' => $cred['source'],
                'to_masked' => $lastToMasked,
                'error' => '',
            ]);
            return $mail;
        } catch (\Throwable $e) {
            $errMsg = !empty($mail->ErrorInfo) ? $mail->ErrorInfo : $e->getMessage();
            $attemptErrors[] = "Port {$plan['port']} ({$plan['ip_mode']}/" . ($plan['ca']['source'] ?? 'default') . "): {$errMsg}";

            // Authentication errors won't be fixed by trying another port/IP
            if (digit_is_smtp_auth_error($errMsg)) {
                break;
            }
        }
    }

    $combined = implode(' | ', $attemptErrors);
    digit_record_mail_last_attempt([
        'ok' => false,
        'host' => $logicalHost,
        'port' => $primaryPort,
        'ip_mode' => 'failed',
        'ca_source' => $primaryCa['source'] ?? 'php_default',
        'cred_source' => $cred['source'],
        'to_masked' => $lastToMasked,
        'error' => $combined,
    ]);

    throw new \RuntimeException($combined);
}

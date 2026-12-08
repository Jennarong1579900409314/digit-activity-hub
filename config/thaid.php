<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * ThaID (DOPA Digital ID) Integration Configuration & Helper
 * Department of Provincial Administration (DOPA), Ministry of Interior, Thailand
 * OpenID Connect / OAuth 2.0 Provider
 */

if (!defined('THAID_ENABLED')) {
    define('THAID_ENABLED', true);
}

// Mode: 'mock' (Testing & Simulation without DOPA keys) | 'sandbox' | 'production'
if (!defined('THAID_MODE')) {
    define('THAID_MODE', $_ENV['THAID_MODE'] ?? 'mock');
}

// DOPA ThaID OpenID Connect Endpoints
if (!defined('THAID_AUTH_ENDPOINT')) {
    define('THAID_AUTH_ENDPOINT', $_ENV['THAID_AUTH_ENDPOINT'] ?? 'https://imauth.bora.dopa.go.th/api/v2/oauth2/auth/');
}
if (!defined('THAID_TOKEN_ENDPOINT')) {
    define('THAID_TOKEN_ENDPOINT', $_ENV['THAID_TOKEN_ENDPOINT'] ?? 'https://imauth.bora.dopa.go.th/api/v2/oauth2/token/');
}
if (!defined('THAID_USERINFO_ENDPOINT')) {
    define('THAID_USERINFO_ENDPOINT', $_ENV['THAID_USERINFO_ENDPOINT'] ?? 'https://imauth.bora.dopa.go.th/api/v2/oauth2/userinfo/');
}

// University Client Credentials (provided by DOPA after official registration)
if (!defined('THAID_CLIENT_ID')) {
    define('THAID_CLIENT_ID', $_ENV['THAID_CLIENT_ID'] ?? '');
}
if (!defined('THAID_CLIENT_SECRET')) {
    define('THAID_CLIENT_SECRET', $_ENV['THAID_CLIENT_SECRET'] ?? '');
}
if (!defined('THAID_REDIRECT_URI')) {
    define('THAID_REDIRECT_URI', $_ENV['THAID_REDIRECT_URI'] ?? '');
}

/**
 * Get current ThaID configuration details
 */
function thaid_get_config() {
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'act.digit.local';
    $defaultRedirect = $scheme . '://' . $host . '/api/index.php?action=thaidCallback';

    return [
        'enabled'       => THAID_ENABLED,
        'mode'          => THAID_MODE, // 'mock' or 'production'
        'client_id'     => THAID_CLIENT_ID,
        'redirect_uri'  => !empty(THAID_REDIRECT_URI) ? THAID_REDIRECT_URI : $defaultRedirect,
        'auth_endpoint' => THAID_AUTH_ENDPOINT,
        'scope'         => 'openid pid name birthdate',
        'is_mock'       => (THAID_MODE === 'mock' || empty(THAID_CLIENT_ID))
    ];
}

/**
 * Create a new ThaID authentication session
 */
function thaid_create_auth_session($pdo, $studentId = null, $ip = '', $userAgent = '') {
    $config = thaid_get_config();
    $sessionId = 'thaid_' . bin2hex(random_bytes(16));
    $state = 'st_' . bin2hex(random_bytes(16));
    $nonce = 'nc_' . bin2hex(random_bytes(16));
    $expiresAt = date('Y-m-d H:i:s', time() + 300); // 5 minutes validity

    // Build real or simulated Auth URL / QR Data
    if ($config['is_mock']) {
        // Deep link or mock QR payload
        $qrData = "thaid://auth?client_id=digit_crru_demo&state={$state}&session_id={$sessionId}&scope=openid+pid+name";
        $authUrl = "api/index.php?action=simulateThaidAuth&session_id={$sessionId}";
    } else {
        $queryParams = http_build_query([
            'response_type' => 'code',
            'client_id'     => $config['client_id'],
            'redirect_uri'  => $config['redirect_uri'],
            'scope'         => $config['scope'],
            'state'         => $state,
            'nonce'         => $nonce,
            'prompt'        => 'consent'
        ]);
        $authUrl = rtrim($config['auth_endpoint'], '?') . '?' . $queryParams;
        $qrData = $authUrl;
    }

    $stmt = $pdo->prepare("INSERT INTO thaid_auth_sessions 
        (session_id, student_id, state, nonce, qr_data, status, ip_address, user_agent, expires_at, created_at)
        VALUES (?, ?, ?, ?, ?, 'pending', ?, ?, ?, NOW())");
    $stmt->execute([
        $sessionId,
        $studentId,
        $state,
        $nonce,
        $qrData,
        $ip,
        substr((string)$userAgent, 0, 500),
        $expiresAt
    ]);

    return [
        'session_id'      => $sessionId,
        'state'           => $state,
        'qr_data'         => $qrData,
        'auth_url'        => $authUrl,
        'expires_seconds' => 300,
        'is_mock'         => $config['is_mock']
    ];
}

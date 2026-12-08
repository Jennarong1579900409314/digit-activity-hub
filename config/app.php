<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
date_default_timezone_set('Asia/Bangkok');
require_once __DIR__ . '/security_monitor.php';


function app_base_url() {
    $script = $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '';
    $script = str_replace('\\', '/', $script);

    foreach (['/admin/', '/api/'] as $marker) {
        $pos = strpos($script, $marker);
        if ($pos !== false) {
            $dir = substr($script, 0, $pos);
            return $dir === '' ? '/' : rtrim($dir, '/') . '/';
        }
    }

    $dir = str_replace('\\', '/', dirname($script));

    if ($dir === '/' || $dir === '.' || $dir === '\\') {
        return '/';
    }

    return rtrim($dir, '/') . '/';
}

function app_url($path = '') {
    return app_base_url() . ltrim($path, '/');
}

function app_absolute_url($path = '') {
    if (empty($path)) return '';
    if (preg_match('#^https?://#i', $path) || preg_match('#^data:#i', $path)) {
        return $path;
    }
    $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
    
    // If $path is already a root-relative URI (e.g., $_SERVER['REQUEST_URI'])
    if (str_starts_with($path, '/')) {
        return $scheme . '://' . $host . $path;
    }
    
    $rel = app_url($path);
    return $scheme . '://' . $host . '/' . ltrim($rel, '/');
}

/**
 * Retrieve global system settings from database (cached statically per request)
 *
 * @param string|null $key Specific setting key, or null for all settings
 * @param mixed $default Fallback value if key not found
 * @param bool $force_refresh Force re-query from database (bypasses static cache)
 * @return mixed
 */
function get_system_settings($key = null, $default = null, $force_refresh = false) {
    static $cached_settings = null;
    if ($cached_settings === null || $force_refresh) {
        $cached_settings = [];
        try {
            global $pdo;
            if (!isset($pdo) && file_exists(__DIR__ . '/database.php')) {
                require_once __DIR__ . '/database.php';
            }
            if (isset($pdo) && is_object($pdo)) {
                $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
                if ($stmt) {
                    $val = $stmt->fetchColumn();
                    if ($val) {
                        $decoded = json_decode($val, true);
                        if (is_array($decoded)) {
                            $cached_settings = $decoded;
                        }
                    }
                }
            }
        } catch (Throwable $e) {}
    }
    if ($key === null) {
        return $cached_settings;
    }
    return array_key_exists($key, $cached_settings) ? $cached_settings[$key] : $default;
}

/**
 * Check if a public module/feature is enabled
 *
 * @param string $module Module key (e.g. 'alumni', 'jobs', 'alumni_register', 'jobs_post')
 * @param bool $default Default state if not explicitly configured
 * @return bool
 */
function is_module_enabled($module, $default = true) {
    $clean = str_starts_with($module, 'enable_') ? substr($module, 7) : $module;
    $key = 'enable_' . $clean;
    if (!str_ends_with($key, '_module') && !str_contains($key, '_register') && !str_contains($key, '_post')) {
        $key .= '_module';
    }
    $val = get_system_settings($key, $default);
    if ($val === null) return (bool)$default;
    if (is_bool($val)) return $val;
    if ($val === 'false' || $val === '0' || $val === 0) return false;
    if ($val === 'true' || $val === '1' || $val === 1) return true;
    return filter_var($val, FILTER_VALIDATE_BOOLEAN);
}
?>

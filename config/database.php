<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
date_default_timezone_set('Asia/Bangkok');
require_once __DIR__ . '/env.php'; // Load Environment Variables before security constants
require_once __DIR__ . '/security.php';

$host = $_ENV['DB_HOST'] ?? 'localhost';
$db = $_ENV['DB_NAME'] ?? 'digit69_db';

$GLOBALS['__digit_db_connecting'] = true;
try {
    try {
        // Try Production server credentials first
        $db_user = $_ENV['DB_USER'] ?? 'digit69_db';
        $db_pass = $_ENV['DB_PASS'] ?? '';
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $db_user, $db_pass);
    } catch (PDOException $e_prod) {
        // Fallback to local development credentials
        $local_user = $_ENV['DB_LOCAL_USER'] ?? 'root';
        $local_pass = $_ENV['DB_LOCAL_PASS'] ?? '';
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $local_user, $local_pass);
    }
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $GLOBALS['pdo'] = $pdo;
    try {
        $pdo->exec("SET time_zone = '+07:00'");
    } catch (Exception $tzErr) {
        // Ignore if server does not permit timezone override
    }
    if (!is_file(__DIR__ . '/../cache/db_indexes_v1.php')) {
        require_once __DIR__ . '/ensure_indexes.php';
    }
    $schemaFlagFile = __DIR__ . '/../cache/schema_v2.php';
    if (!is_file($schemaFlagFile)) {
        require_once __DIR__ . '/ensure_schema.php';
        if (is_dir(dirname($schemaFlagFile)) || @mkdir(dirname($schemaFlagFile), 0755, true)) {
            @file_put_contents($schemaFlagFile, "<?php exit; ?>\n" . date('c'), LOCK_EX);
        }
    }
} catch (PDOException $e) {
    error_log("Database connection failed: " . $e->getMessage());
    die("Database connection failed. Please contact the system administrator.");
} finally {
    $GLOBALS['__digit_db_connecting'] = false;
}

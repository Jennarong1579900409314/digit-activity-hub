<?php
declare(strict_types=1);

$secBootstrap = dirname(__DIR__, 3) . '/config/security.php';
if (is_file($secBootstrap)) {
    require_once $secBootstrap;
    if (session_status() === PHP_SESSION_ACTIVE) {
        @session_write_close();
    }
}

function send_json(int $statusCode, mixed $payload): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store');
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function env_value(string $name): ?string
{
    $value = getenv($name);
    return $value === false || $value === '' ? null : $value;
}

function require_env(string $name): string
{
    $value = env_value($name);
    if ($value === null) {
        send_json(500, ['error' => 'SERVER_NOT_CONFIGURED']);
    }
    return $value;
}

function local_config(): array
{
    $path = __DIR__ . '/config.php';
    if (!is_file($path)) {
        return [];
    }

    $config = require $path;
    return is_array($config) ? $config : [];
}

function config_value(array $config, string $envName, ?string $configKey = null): ?string
{
    if ($configKey !== null && isset($config[$configKey]) && $config[$configKey] !== '') {
        return (string) $config[$configKey];
    }

    return env_value($envName);
}

function db_config_value(array $config, string $envName, string $dbKey): ?string
{
    if (isset($config['db'][$dbKey]) && $config['db'][$dbKey] !== '') {
        return (string) $config['db'][$dbKey];
    }

    return env_value($envName);
}

function require_config_value(?string $value): string
{
    if ($value === null) {
        send_json(500, ['error' => 'SERVER_NOT_CONFIGURED']);
    }
    return $value;
}

function bearer_token(): ?string
{
    $header = $_SERVER['HTTP_AUTHORIZATION'] ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '';
    if (preg_match('/^Bearer\s+(.+)$/i', $header, $matches) !== 1) {
        return null;
    }
    return trim($matches[1]);
}

function require_bearer_auth(array $config): void
{
    $clientIp = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (function_exists('check_api_rate_limit') && !check_api_rate_limit($clientIp, 'advisor_api', 120)) {
        send_json(429, ['error' => 'RATE_LIMITED']);
    }

    $expectedToken = require_config_value(config_value($config, 'ACT_ADVISOR_API_TOKEN', 'token'));
    $actualToken = bearer_token();
    if ($actualToken === null || !hash_equals($expectedToken, $actualToken)) {
        if (function_exists('record_security_event')) {
            record_security_event('ADVISOR API UNAUTHORIZED', 'พยายามเรียก Advisor API ด้วย Bearer Token ไม่ถูกต้องหรือไม่ระบุ Token', 'high', 'DENIED 401');
        }
        if (function_exists('check_api_rate_limit') && !check_api_rate_limit($clientIp, 'advisor_bad_token', 10)) {
            if (function_exists('auto_ban_attacking_ip')) {
                auto_ban_attacking_ip('สุ่ม Bearer Token ระบบ Advisor API ผิดเกิน 10 ครั้ง/นาที', 1440, true);
            }
            send_json(429, ['error' => 'TOO_MANY_FAILED_AUTH']);
        }
        send_json(401, ['error' => 'UNAUTHORIZED']);
    }
}

function open_act_database(array $config): PDO
{
    $host = require_config_value(db_config_value($config, 'ACT_DB_HOST', 'host'));
    $port = db_config_value($config, 'ACT_DB_PORT', 'port') ?? '3306';
    $database = require_config_value(db_config_value($config, 'ACT_DB_NAME', 'name'));
    $user = require_config_value(db_config_value($config, 'ACT_DB_USER', 'user'));
    $password = require_config_value(db_config_value($config, 'ACT_DB_PASS', 'pass'));

    $dsn = "mysql:host={$host};port={$port};dbname={$database};charset=utf8mb4";

    return new PDO($dsn, $user, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
}

function endpoint_path(): string
{
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $prefix = '/api/advisor/v1';

    if (str_starts_with($path, $prefix)) {
        $path = substr($path, strlen($prefix)) ?: '/';
    }

    $path = rtrim($path, '/');
    return $path === '' ? '/' : $path;
}

function fetch_all(PDO $pdo, string $sql): array
{
    $statement = $pdo->query($sql);
    return $statement->fetchAll();
}

try {
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
        send_json(405, ['error' => 'METHOD_NOT_ALLOWED']);
    }

    $config = local_config();
    require_bearer_auth($config);

    $pdo = open_act_database($config);
    $endpoint = endpoint_path();

    if ($endpoint === '/students') {
        send_json(200, fetch_all($pdo, <<<'SQL'
select student_id, first_name, last_name, email, status, major, program_type
from students
where is_deleted = 0
SQL));
    }

    if ($endpoint === '/activities') {
        send_json(200, fetch_all($pdo, <<<'SQL'
select id, title, date, hours, points, status, approval_status, is_deleted, is_archived
from activities
SQL));
    }

    if ($endpoint === '/checkins') {
        send_json(200, fetch_all($pdo, <<<'SQL'
select id, activity_id, student_id, student_name, student_major, program_type, checkin_time
from checkins
where is_archived = 0
SQL));
    }

    send_json(404, ['error' => 'NOT_FOUND']);
} catch (PDOException $exception) {
    error_log('ACT advisor read-only API database error: ' . $exception->getMessage());
    send_json(500, ['error' => 'DATABASE_ERROR']);
} catch (Throwable $exception) {
    error_log('ACT advisor read-only API error: ' . $exception->getMessage());
    send_json(500, ['error' => 'SERVER_ERROR']);
}

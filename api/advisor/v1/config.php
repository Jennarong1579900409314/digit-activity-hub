<?php
declare(strict_types=1);
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

require_once dirname(__DIR__, 3) . '/config/env.php';

return [
    'token' => (string)($_ENV['ADVISOR_API_TOKEN'] ?? $_ENV['ACT_ADVISOR_API_TOKEN'] ?? ''),
    'db' => [
        'host' => (string)($_ENV['ADVISOR_DB_HOST'] ?? $_ENV['ACT_DB_HOST'] ?? '127.0.0.1'),
        'port' => '3306',
        'name' => (string)($_ENV['ADVISOR_DB_NAME'] ?? $_ENV['ACT_DB_NAME'] ?? 'digit69_db'),
        'user' => (string)($_ENV['ADVISOR_DB_USER'] ?? $_ENV['ACT_DB_USER'] ?? 'root'),
        'pass' => (string)($_ENV['ADVISOR_DB_PASS'] ?? $_ENV['ACT_DB_PASS'] ?? ''),
    ],
];

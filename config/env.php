<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Simple .env loader for parsing environment variables
 */

if (!function_exists('load_project_env')) {
    function load_project_env($force = false) {
        static $loaded = false;
        if ($loaded && !$force) {
            return;
        }
        $loaded = true;

        $envFilePath = __DIR__ . '/../.env';
        if (!@is_file($envFilePath) || !@is_readable($envFilePath)) {
            return;
        }

        $lines = @file($envFilePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }

        foreach ($lines as $idx => $line) {
            if ($idx === 0) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
            }
            $trimmed = trim($line);
            if ($trimmed === '' || strpos($trimmed, '#') === 0) {
                continue;
            }
            if (strpos($trimmed, 'export ') === 0) {
                $trimmed = trim(substr($trimmed, 7));
            }
            if (strpos($trimmed, '=') === false) {
                continue;
            }

            list($name, $value) = explode('=', $trimmed, 2);
            $name = trim($name);
            $value = trim($value);
            if ($name === '') {
                continue;
            }

            // Remove surrounding straight or curly quotes if present
            if (preg_match('/^"(.*)"$/s', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/s", $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match('/^\x{201C}(.*)\x{201D}$/su', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match('/^\x{2018}(.*)\x{2019}$/su', $value, $matches)) {
                $value = $matches[1];
            }

            // Populate when unset or blank (avoids empty server vars or earlier blank lines shadowing real values)
            $existingEnv = isset($_ENV[$name]) ? trim((string)$_ENV[$name]) : '';
            $existingSrv = isset($_SERVER[$name]) ? trim((string)$_SERVER[$name]) : '';
            if ($force || ($existingEnv === '' && $existingSrv === '')) {
                // Avoid putenv() as it is disabled on some servers (aaPanel)
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

load_project_env(false);


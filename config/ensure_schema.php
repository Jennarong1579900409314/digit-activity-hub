<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Idempotent Database Schema Updater
 * Automatically ensures necessary columns exist across system tables.
 */
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $checkCol = $pdo->query("SHOW COLUMNS FROM `activities` LIKE 'target_majors'");
        if (!$checkCol || !$checkCol->fetch()) {
            $pdo->exec("ALTER TABLE `activities` ADD COLUMN `target_majors` TEXT NULL DEFAULT NULL AFTER `remark`");
        }
        $checkExtCol = $pdo->query("SHOW COLUMNS FROM `activities` LIKE 'allow_external'");
        if (!$checkExtCol || !$checkExtCol->fetch()) {
            $pdo->exec("ALTER TABLE `activities` ADD COLUMN `allow_external` TINYINT(1) NOT NULL DEFAULT 0 AFTER `reg_enabled`");
            $pdo->exec("UPDATE `activities` SET `allow_external` = 1 WHERE `target_majors` LIKE '%บุคคลภายนอก%' OR `target_majors` LIKE '%ต่างคณะ%'");
        }
        $transcriptHelper = dirname(__DIR__) . '/includes/transcript_number_helper.php';
        if (file_exists($transcriptHelper)) {
            require_once $transcriptHelper;
            if (function_exists('transcript_number_ensure_tables')) {
                transcript_number_ensure_tables($pdo);
            }
        }
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS shirt_orders (
                id INT AUTO_INCREMENT PRIMARY KEY,
                order_no VARCHAR(20) NOT NULL UNIQUE,
                student_id VARCHAR(20) NOT NULL,
                polo_size VARCHAR(10) DEFAULT NULL,
                polo_qty INT DEFAULT 0,
                activity_size VARCHAR(10) DEFAULT NULL,
                activity_qty INT DEFAULT 0,
                total_amount DECIMAL(10,2) DEFAULT 0,
                status ENUM('pending_payment', 'paid', 'producing', 'ready', 'completed', 'cancelled') DEFAULT 'pending_payment',
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY (student_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    } catch (Throwable $e) {
        // Safe failover
    }
}

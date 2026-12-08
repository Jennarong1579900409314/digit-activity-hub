<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Idempotent Database Index Optimizer
 * Ensures high-traffic lookup columns have proper indexes on students, checkins, activities, and activity_evaluations.
 */
if (!isset($pdo)) {
    if (php_sapi_name() !== 'cli') {
        http_response_code(403);
        exit('Forbidden');
    }
    require_once __DIR__ . '/database.php';
}

function ensure_system_database_indexes(PDO $pdo): void {
    $stampFile = dirname(__DIR__) . '/cache/db_indexes_v1.php';
    if (is_file($stampFile)) {
        return;
    }

    $desiredIndexes = [
        'students' => [
            'idx_students_sid_del' => '(`student_id`, `is_deleted`)',
            'idx_students_cid_hash' => '(`cid_hash`)',
            'idx_students_major_del' => '(`major`, `is_deleted`)',
        ],
        'checkins' => [
            'idx_checkins_act_sid' => '(`activity_id`, `student_id`)',
            'idx_checkins_sid' => '(`student_id`)',
        ],
        'activities' => [
            'idx_activities_status_del_date' => '(`status`, `is_deleted`, `date`)',
        ],
        'evaluations' => [
            'idx_evaluations_act_id' => '(`activity_id`)',
        ],
        'evaluation_answers' => [
            'idx_eval_answers_eval_id' => '(`evaluation_id`)',
        ],
        'activity_evaluations' => [
            'idx_eval_act_sid' => '(`activity_id`, `student_id`)',
        ],
    ];

    foreach ($desiredIndexes as $table => $indexes) {
        try {
            $stmt = $pdo->query("SHOW INDEX FROM `{$table}`");
            if (!$stmt) continue;
            $existingRows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            $existingIndexNames = [];
            $existingFirstCols = [];
            foreach ($existingRows as $row) {
                $keyName = $row['Key_name'] ?? '';
                $colName = $row['Column_name'] ?? '';
                $seq = (int)($row['Seq_in_index'] ?? 1);
                if ($keyName !== '') {
                    $existingIndexNames[$keyName] = true;
                }
                if ($seq === 1 && $colName !== '') {
                    $existingFirstCols[$colName] = true;
                }
            }

            foreach ($indexes as $indexName => $colsDef) {
                if (isset($existingIndexNames[$indexName])) {
                    continue;
                }
                try {
                    $pdo->exec("ALTER TABLE `{$table}` ADD INDEX `{$indexName}` {$colsDef}");
                } catch (Throwable $idxErr) {
                    // Ignore if column doesn't exist or duplicate index
                }
            }
        } catch (Throwable $tableErr) {
            // Table might not exist yet, ignore safely
        }
    }

    $cacheDir = dirname($stampFile);
    if (!is_dir($cacheDir)) {
        @mkdir($cacheDir, 0755, true);
    }
    @file_put_contents($stampFile, "<?php exit; ?>\n" . date('c'), LOCK_EX);
}

ensure_system_database_indexes($pdo);

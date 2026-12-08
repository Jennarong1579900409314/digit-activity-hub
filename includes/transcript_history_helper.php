<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

$transcriptNumberHelperPath = __DIR__ . '/transcript_number_helper.php';
if (is_file($transcriptNumberHelperPath)) {
    require_once $transcriptNumberHelperPath;
}

/**
 * Format an ISO date/datetime string into Thai long date (Buddhist Era).
 */
function transcript_history_format_thai_date(string $dateStr): string {
    $dateStr = trim($dateStr);
    if ($dateStr === '') {
        return '-';
    }

    try {
        $tz = new DateTimeZone('Asia/Bangkok');
        $dt = new DateTimeImmutable($dateStr, $tz);
    } catch (Throwable $e) {
        return '-';
    }

    static $thaiMonths = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];

    $day = (int)$dt->format('j');
    $month = (int)$dt->format('n');
    $buddhistYear = (int)$dt->format('Y') + 543;

    return $day . ' ' . ($thaiMonths[$month] ?? '') . ' ' . $buddhistYear;
}

/**
 * Format created_at datetime into HH:MM น. Thai time label.
 */
function transcript_history_format_thai_time(string $dateTimeStr): string {
    $dateTimeStr = trim($dateTimeStr);
    if ($dateTimeStr === '') {
        return '';
    }

    try {
        $tz = new DateTimeZone('Asia/Bangkok');
        $dt = new DateTimeImmutable($dateTimeStr, $tz);
        return $dt->format('H:i') . ' น.';
    } catch (Throwable $e) {
        return '';
    }
}

/**
 * Fetch a student's certificate/transcript request history within the past N days (default: 90 days / 3 months).
 * Records come from transcript_cert_numbers logged on every PDF export.
 */
function transcript_history_get_student_recent(
    PDO $pdo,
    string $studentId,
    int $months = 3,
    ?string $todayOverride = null
): array {
    $studentId = trim($studentId);
    $months = max(1, min(24, $months));
    $windowDays = $months * 30;
    $tz = new DateTimeZone('Asia/Bangkok');

    try {
        $today = ($todayOverride !== null && trim($todayOverride) !== '')
            ? new DateTimeImmutable(trim($todayOverride), $tz)
            : new DateTimeImmutable('today', $tz);
    } catch (Throwable $e) {
        $today = new DateTimeImmutable('today', $tz);
    }
    $today = $today->setTime(0, 0, 0);

    $cutoffDt = $today->modify("-{$windowDays} days");
    $cutoffDate = $cutoffDt->format('Y-m-d');

    $emptyResult = [
        'student_id' => $studentId,
        'window_months' => $months,
        'window_days' => $windowDays,
        'cutoff_date' => $cutoffDate,
        'cutoff_date_thai' => transcript_history_format_thai_date($cutoffDate),
        'today_date' => $today->format('Y-m-d'),
        'total_recent' => 0,
        'active_count' => 0,
        'total_all_time' => 0,
        'latest_request' => null,
        'latest_active' => null,
        'items' => [],
    ];

    if ($studentId === '') {
        return $emptyResult;
    }

    try {
        if (function_exists('transcript_number_ensure_tables')) {
            transcript_number_ensure_tables($pdo);
        } else {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `transcript_cert_numbers` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
                    `doc_no` VARCHAR(100) NOT NULL,
                    `buddhist_year` SMALLINT UNSIGNED NOT NULL,
                    `seq_no` INT UNSIGNED NOT NULL,
                    `student_id` VARCHAR(32) NOT NULL,
                    `student_name` VARCHAR(255) NOT NULL DEFAULT '',
                    `major` VARCHAR(255) NOT NULL DEFAULT '',
                    `issued_date` DATE NOT NULL,
                    `mandatory_count` INT UNSIGNED NOT NULL DEFAULT 0,
                    `elective_count` INT UNSIGNED NOT NULL DEFAULT 0,
                    `other_count` INT UNSIGNED NOT NULL DEFAULT 0,
                    `total_activities` INT UNSIGNED NOT NULL DEFAULT 0,
                    `content_hash` CHAR(64) NOT NULL,
                    `issued_by_role` VARCHAR(20) NOT NULL DEFAULT 'student',
                    `issued_by_user` VARCHAR(100) NOT NULL DEFAULT '',
                    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    UNIQUE KEY `uniq_year_seq` (`buddhist_year`, `seq_no`),
                    KEY `idx_student_lookup` (`student_id`, `issued_date`, `content_hash`),
                    KEY `idx_doc_no` (`doc_no`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
        }

        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM transcript_cert_numbers WHERE student_id = ?");
        $stmtCount->execute([$studentId]);
        $totalAllTime = (int)$stmtCount->fetchColumn();

        $stmt = $pdo->prepare("
            SELECT id, doc_no, buddhist_year, seq_no, student_id, student_name, major,
                   issued_date, mandatory_count, elective_count, other_count, total_activities,
                   issued_by_role, issued_by_user, created_at
            FROM transcript_cert_numbers
            WHERE student_id = ?
              AND issued_date >= ?
            ORDER BY issued_date DESC, created_at DESC, id DESC
            LIMIT 100
        ");
        $stmt->execute([$studentId, $cutoffDate]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        error_log('transcript_history_get_student_recent error: ' . $e->getMessage());
        return $emptyResult;
    }

    $items = [];
    $activeCount = 0;
    $latestActive = null;

    foreach ($rows as $row) {
        $issuedDateStr = trim((string)($row['issued_date'] ?? ''));
        try {
            $issuedDt = new DateTimeImmutable($issuedDateStr !== '' ? $issuedDateStr : $today->format('Y-m-d'), $tz);
        } catch (Throwable $e) {
            $issuedDt = $today;
        }
        $issuedDt = $issuedDt->setTime(0, 0, 0);
        $expiresDt = $issuedDt->modify("+{$windowDays} days");
        $daysRemaining = (int)$today->diff($expiresDt)->format('%r%a');
        $isActive = $daysRemaining >= 0;

        if ($isActive) {
            $activeCount++;
        }

        $role = trim((string)($row['issued_by_role'] ?? 'student'));
        $item = [
            'id' => (int)($row['id'] ?? 0),
            'doc_no' => (string)($row['doc_no'] ?? ''),
            'issued_date' => $issuedDt->format('Y-m-d'),
            'issued_date_thai' => transcript_history_format_thai_date($issuedDt->format('Y-m-d')),
            'issued_time_text' => transcript_history_format_thai_time((string)($row['created_at'] ?? '')),
            'created_at' => (string)($row['created_at'] ?? ''),
            'expires_date' => $expiresDt->format('Y-m-d'),
            'expires_date_thai' => transcript_history_format_thai_date($expiresDt->format('Y-m-d')),
            'days_remaining' => $daysRemaining,
            'is_active' => $isActive,
            'total_activities' => (int)($row['total_activities'] ?? 0),
            'mandatory_count' => (int)($row['mandatory_count'] ?? 0),
            'elective_count' => (int)($row['elective_count'] ?? 0),
            'other_count' => (int)($row['other_count'] ?? 0),
            'issued_by_role' => $role,
            'issued_by_label' => ($role === 'admin') ? 'เจ้าหน้าที่/ผู้ดูแลระบบออกให้' : 'นักศึกษาขอผ่านระบบ',
        ];

        $items[] = $item;
        if ($isActive && $latestActive === null) {
            $latestActive = $item;
        }
    }

    return [
        'student_id' => $studentId,
        'window_months' => $months,
        'window_days' => $windowDays,
        'cutoff_date' => $cutoffDate,
        'cutoff_date_thai' => transcript_history_format_thai_date($cutoffDate),
        'today_date' => $today->format('Y-m-d'),
        'total_recent' => count($items),
        'active_count' => $activeCount,
        'total_all_time' => $totalAllTime,
        'latest_request' => $items[0] ?? null,
        'latest_active' => $latestActive,
        'items' => $items,
    ];
}

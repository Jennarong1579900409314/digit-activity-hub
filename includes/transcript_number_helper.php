<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * Auto-running document numbering & control register helper
 * for student activity transcript certificates (หนังสือรับรองประวัติการเข้าร่วมกิจกรรม).
 */

function transcript_number_ensure_tables(PDO $pdo): void {
    static $initialized = [];
    $key = spl_object_id($pdo);
    if (!empty($initialized[$key])) {
        return;
    }

    $pdo->exec("
        CREATE TABLE IF NOT EXISTS `transcript_cert_sequences` (
            `buddhist_year` SMALLINT UNSIGNED NOT NULL PRIMARY KEY,
            `last_seq` INT UNSIGNED NOT NULL DEFAULT 0,
            `prefix` VARCHAR(64) NOT NULL DEFAULT '',
            `pad_digits` TINYINT UNSIGNED NOT NULL DEFAULT 4,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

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
            UNIQUE KEY `uniq_doc_no` (`doc_no`),
            UNIQUE KEY `uniq_year_seq` (`buddhist_year`, `seq_no`),
            KEY `idx_student_lookup` (`student_id`, `issued_date`, `content_hash`),
            KEY `idx_year_created` (`buddhist_year`, `created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $initialized[$key] = true;
}

function transcript_number_to_thai_digits(string $str): string {
    return strtr($str, [
        '0' => '๐', '1' => '๑', '2' => '๒', '3' => '๓', '4' => '๔',
        '5' => '๕', '6' => '๖', '7' => '๗', '8' => '๘', '9' => '๙',
    ]);
}

function transcript_number_default_config(): array {
    return [
        'prefix' => 'DIGIT.CRRU',
        'pad_digits' => 4,
        'include_year' => true,
        'use_thai_digits' => false,
    ];
}

function transcript_number_format(int $seqNo, int $buddhistYear, array $config): string {
    $prefix = trim((string)($config['prefix'] ?? ''));
    $padDigits = max(2, min(6, (int)($config['pad_digits'] ?? 4)));
    $includeYear = !isset($config['include_year']) || (bool)$config['include_year'];
    $useThaiDigits = !empty($config['use_thai_digits']);

    $paddedSeq = str_pad((string)max(1, $seqNo), $padDigits, '0', STR_PAD_LEFT);
    $body = $includeYear ? ($paddedSeq . '/' . $buddhistYear) : $paddedSeq;

    if ($prefix !== '') {
        $lastChar = mb_substr($prefix, -1, 1, 'UTF-8');
        $docNo = in_array($lastChar, ['/', '-', ' '], true)
            ? ($prefix . $body)
            : ($prefix . ' ' . $body);
    } else {
        $docNo = $body;
    }

    return $useThaiDigits ? transcript_number_to_thai_digits($docNo) : $docNo;
}

function transcript_number_get_config(PDO $pdo, ?int $buddhistYear = null): array {
    transcript_number_ensure_tables($pdo);
    $buddhistYear = ($buddhistYear && $buddhistYear >= 2500) ? $buddhistYear : ((int)date('Y') + 543);
    $config = transcript_number_default_config();

    try {
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'transcript_cert_config' LIMIT 1");
        $stmt->execute();
        $raw = $stmt->fetchColumn();
        if (is_string($raw) && $raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $config['prefix'] = trim((string)($decoded['prefix'] ?? ''));
                $config['pad_digits'] = max(2, min(6, (int)($decoded['pad_digits'] ?? 4)));
                $config['include_year'] = isset($decoded['include_year']) ? (bool)$decoded['include_year'] : true;
                $config['use_thai_digits'] = !empty($decoded['use_thai_digits']);
            }
        }
    } catch (Throwable $e) {
        // Fallback to defaults cleanly
    }

    $seqLast = 0;
    $maxIssued = 0;
    $yearIssuedCount = 0;
    try {
        $stmt = $pdo->prepare("SELECT last_seq FROM transcript_cert_sequences WHERE buddhist_year = ? LIMIT 1");
        $stmt->execute([$buddhistYear]);
        $val = $stmt->fetchColumn();
        if ($val !== false) {
            $seqLast = (int)$val;
        }

        $stmt = $pdo->prepare("SELECT COALESCE(MAX(seq_no), 0) AS max_seq, COUNT(*) AS cnt FROM transcript_cert_numbers WHERE buddhist_year = ?");
        $stmt->execute([$buddhistYear]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $maxIssued = (int)$row['max_seq'];
            $yearIssuedCount = (int)$row['cnt'];
        }
    } catch (Throwable $e) {
        // Fallback safely
    }

    $effectiveLastSeq = max($seqLast, $maxIssued);
    $nextSeq = $effectiveLastSeq + 1;

    return array_merge($config, [
        'buddhist_year' => $buddhistYear,
        'last_seq' => $effectiveLastSeq,
        'max_issued_seq' => $maxIssued,
        'year_issued_count' => $yearIssuedCount,
        'next_seq' => $nextSeq,
        'next_preview' => transcript_number_format($nextSeq, $buddhistYear, $config),
    ]);
}

function transcript_number_save_config(PDO $pdo, array $input): array {
    transcript_number_ensure_tables($pdo);
    $buddhistYear = isset($input['buddhist_year']) && (int)$input['buddhist_year'] >= 2500
        ? (int)$input['buddhist_year']
        : ((int)date('Y') + 543);

    $prefix = trim((string)($input['prefix'] ?? ''));
    $prefix = preg_replace('/[\x00-\x1F\x7F<>"]+/u', '', $prefix);
    $prefix = mb_substr(trim((string)$prefix), 0, 40, 'UTF-8');

    $padDigits = max(2, min(6, (int)($input['pad_digits'] ?? 4)));
    $includeYear = !isset($input['include_year']) || filter_var($input['include_year'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false;
    $useThaiDigits = !empty($input['use_thai_digits']) && filter_var($input['use_thai_digits'], FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) !== false;

    $hasNextSeq = isset($input['next_seq']) && $input['next_seq'] !== '' && $input['next_seq'] !== null;
    $targetNextSeq = $hasNextSeq ? (int)$input['next_seq'] : null;

    if ($targetNextSeq !== null) {
        if ($targetNextSeq < 1 || $targetNextSeq > 999999) {
            return ['ok' => false, 'message' => 'เลขลำดับถัดไปต้องอยู่ระหว่าง 1 ถึง 999,999'];
        }
        $stmt = $pdo->prepare("SELECT COALESCE(MAX(seq_no), 0) FROM transcript_cert_numbers WHERE buddhist_year = ?");
        $stmt->execute([$buddhistYear]);
        $maxIssued = (int)$stmt->fetchColumn();
        $minAllowed = $maxIssued + 1;
        if ($targetNextSeq < $minAllowed) {
            return [
                'ok' => false,
                'message' => "ไม่สามารถตั้งเลขถัดไปต่ำกว่า {$minAllowed} ได้ เนื่องจากปี {$buddhistYear} ออกเลขไปแล้วถึงลำดับที่ {$maxIssued}",
            ];
        }
    }

    $payload = [
        'prefix' => $prefix,
        'pad_digits' => $padDigits,
        'include_year' => $includeYear,
        'use_thai_digits' => $useThaiDigits,
    ];

    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('transcript_cert_config', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $stmt->execute([json_encode($payload, JSON_UNESCAPED_UNICODE)]);

    if ($targetNextSeq !== null) {
        $targetLastSeq = $targetNextSeq - 1;
        $stmtSeq = $pdo->prepare("
            INSERT INTO transcript_cert_sequences (buddhist_year, last_seq, prefix, pad_digits)
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE last_seq = VALUES(last_seq), prefix = VALUES(prefix), pad_digits = VALUES(pad_digits)
        ");
        $stmtSeq->execute([$buddhistYear, $targetLastSeq, $prefix, $padDigits]);
    } else {
        $stmtSeq = $pdo->prepare("UPDATE transcript_cert_sequences SET prefix = ?, pad_digits = ? WHERE buddhist_year = ?");
        $stmtSeq->execute([$prefix, $padDigits, $buddhistYear]);
    }

    return [
        'ok' => true,
        'message' => 'บันทึกการตั้งค่ารูปแบบเลขหนังสือรับรองเรียบร้อยแล้ว',
        'config' => transcript_number_get_config($pdo, $buddhistYear),
    ];
}

function transcript_number_issue(PDO $pdo, array $ctx): array {
    transcript_number_ensure_tables($pdo);

    $studentId = trim((string)($ctx['student_id'] ?? ''));
    $studentName = trim((string)($ctx['student_name'] ?? ''));
    $major = trim((string)($ctx['major'] ?? ''));
    $issuedDate = trim((string)($ctx['issued_date'] ?? date('Y-m-d')));
    $buddhistYear = isset($ctx['buddhist_year']) && (int)$ctx['buddhist_year'] >= 2500
        ? (int)$ctx['buddhist_year']
        : ((int)date('Y', strtotime($issuedDate) ?: time()) + 543);

    $mandatoryCount = max(0, (int)($ctx['mandatory_count'] ?? 0));
    $electiveCount = max(0, (int)($ctx['elective_count'] ?? 0));
    $otherCount = max(0, (int)($ctx['other_count'] ?? 0));
    $totalActivities = max(0, (int)($ctx['total_activities'] ?? ($mandatoryCount + $electiveCount + $otherCount)));

    $activityIds = array_values(array_map('intval', (array)($ctx['activity_ids'] ?? [])));
    sort($activityIds, SORT_NUMERIC);

    $issuedByRole = trim((string)($ctx['issued_by_role'] ?? 'student'));
    $issuedByUser = mb_substr(trim((string)($ctx['issued_by_user'] ?? $studentId)), 0, 100, 'UTF-8');
    $forceNew = !empty($ctx['force_new']);

    $config = transcript_number_get_config($pdo, $buddhistYear);

    $contentHash = hash('sha256', json_encode([
        'student_id' => $studentId,
        'student_name' => $studentName,
        'major' => $major,
        'issued_date' => $issuedDate,
        'activity_ids' => $activityIds,
        'mandatory_count' => $mandatoryCount,
        'elective_count' => $electiveCount,
        'other_count' => $otherCount,
        'prefix' => $config['prefix'],
        'pad_digits' => $config['pad_digits'],
        'include_year' => $config['include_year'],
        'use_thai_digits' => $config['use_thai_digits'],
    ], JSON_UNESCAPED_UNICODE));

    // Reuse same document number if identical snapshot is downloaded again on the same day
    if (!$forceNew) {
        $stmtFind = $pdo->prepare("
            SELECT id, doc_no, buddhist_year, seq_no, issued_date, created_at
            FROM transcript_cert_numbers
            WHERE student_id = ? AND issued_date = ? AND content_hash = ?
            ORDER BY id DESC
            LIMIT 1
        ");
        $stmtFind->execute([$studentId, $issuedDate, $contentHash]);
        $existing = $stmtFind->fetch(PDO::FETCH_ASSOC);
        if ($existing) {
            return [
                'id' => (int)$existing['id'],
                'doc_no' => $existing['doc_no'],
                'buddhist_year' => (int)$existing['buddhist_year'],
                'seq_no' => (int)$existing['seq_no'],
                'issued_date' => $existing['issued_date'],
                'reused' => true,
            ];
        }
    }

    // Seed year counter row before locking
    $stmtSeed = $pdo->prepare("
        INSERT IGNORE INTO transcript_cert_sequences (buddhist_year, last_seq, prefix, pad_digits)
        VALUES (?, 0, ?, ?)
    ");
    $stmtSeed->execute([$buddhistYear, $config['prefix'], $config['pad_digits']]);

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        $stmtLock = $pdo->prepare("SELECT last_seq FROM transcript_cert_sequences WHERE buddhist_year = ? FOR UPDATE");
        $stmtLock->execute([$buddhistYear]);
        $seqLast = (int)$stmtLock->fetchColumn();

        $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(seq_no), 0) FROM transcript_cert_numbers WHERE buddhist_year = ?");
        $stmtMax->execute([$buddhistYear]);
        $maxIssued = (int)$stmtMax->fetchColumn();

        $nextSeq = max($seqLast, $maxIssued) + 1;
        $docNo = transcript_number_format($nextSeq, $buddhistYear, $config);

        // Guard against formatted doc_no collision if prefix/year rules changed historically
        $stmtCheckDoc = $pdo->prepare("SELECT 1 FROM transcript_cert_numbers WHERE doc_no = ? LIMIT 1");
        $guard = 0;
        while ($guard < 50) {
            $stmtCheckDoc->execute([$docNo]);
            if (!$stmtCheckDoc->fetchColumn()) {
                break;
            }
            $nextSeq++;
            $docNo = transcript_number_format($nextSeq, $buddhistYear, $config);
            $guard++;
        }

        $stmtUpd = $pdo->prepare("
            UPDATE transcript_cert_sequences
            SET last_seq = ?, prefix = ?, pad_digits = ?
            WHERE buddhist_year = ?
        ");
        $stmtUpd->execute([$nextSeq, $config['prefix'], $config['pad_digits'], $buddhistYear]);

        $stmtIns = $pdo->prepare("
            INSERT INTO transcript_cert_numbers (
                doc_no, buddhist_year, seq_no, student_id, student_name, major,
                issued_date, mandatory_count, elective_count, other_count, total_activities,
                content_hash, issued_by_role, issued_by_user
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtIns->execute([
            $docNo,
            $buddhistYear,
            $nextSeq,
            $studentId,
            mb_substr($studentName, 0, 255, 'UTF-8'),
            mb_substr($major, 0, 255, 'UTF-8'),
            $issuedDate,
            $mandatoryCount,
            $electiveCount,
            $otherCount,
            $totalActivities,
            $contentHash,
            mb_substr($issuedByRole, 0, 20, 'UTF-8'),
            $issuedByUser,
        ]);

        $insertId = (int)$pdo->lastInsertId();
        if ($startedTx) {
            $pdo->commit();
        }

        return [
            'id' => $insertId,
            'doc_no' => $docNo,
            'buddhist_year' => $buddhistYear,
            'seq_no' => $nextSeq,
            'issued_date' => $issuedDate,
            'reused' => false,
        ];
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

function transcript_number_list_register(PDO $pdo, array $filters = []): array {
    transcript_number_ensure_tables($pdo);
    $currentYear = (int)date('Y') + 543;
    $filterYear = isset($filters['buddhist_year']) ? (int)$filters['buddhist_year'] : $currentYear;
    $search = trim((string)($filters['search'] ?? ''));
    $limit = max(1, min(200, (int)($filters['limit'] ?? 50)));

    $where = [];
    $params = [];
    if ($filterYear >= 2500) {
        $where[] = "buddhist_year = ?";
        $params[] = $filterYear;
    }
    if ($search !== '') {
        $where[] = "(doc_no LIKE ? OR student_id LIKE ? OR student_name LIKE ? OR major LIKE ?)";
        $like = '%' . $search . '%';
        array_push($params, $like, $like, $like, $like);
    }

    $whereSql = $where ? ('WHERE ' . implode(' AND ', $where)) : '';

    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM transcript_cert_numbers {$whereSql}");
    $stmtCount->execute($params);
    $totalCount = (int)$stmtCount->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT id, doc_no, buddhist_year, seq_no, student_id, student_name, major,
               issued_date, mandatory_count, elective_count, other_count, total_activities,
               issued_by_role, issued_by_user, created_at
        FROM transcript_cert_numbers
        {$whereSql}
        ORDER BY buddhist_year DESC, seq_no DESC, id DESC
        LIMIT {$limit}
    ");
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $yearsStmt = $pdo->query("
        SELECT DISTINCT buddhist_year FROM (
            SELECT buddhist_year FROM transcript_cert_numbers
            UNION
            SELECT buddhist_year FROM transcript_cert_sequences
        ) y ORDER BY buddhist_year DESC
    ");
    $years = array_map('intval', $yearsStmt->fetchAll(PDO::FETCH_COLUMN));
    if (!in_array($currentYear, $years, true)) {
        array_unshift($years, $currentYear);
    }

    $configYear = ($filterYear >= 2500) ? $filterYear : $currentYear;

    return [
        'config' => transcript_number_get_config($pdo, $configYear),
        'records' => $records,
        'total_count' => $totalCount,
        'years' => $years,
        'current_year' => $currentYear,
    ];
}

/**
 * Delete a transcript certificate register record by ID and roll back last_seq
 * when deleting the latest issued sequence in that Buddhist year.
 */
function transcript_number_delete_record(PDO $pdo, int $recordId): array {
    transcript_number_ensure_tables($pdo);

    if ($recordId <= 0) {
        return ['ok' => false, 'message' => 'รหัสรายการไม่ถูกต้อง'];
    }

    $startedTx = !$pdo->inTransaction();
    if ($startedTx) {
        $pdo->beginTransaction();
    }

    try {
        $stmtFind = $pdo->prepare("
            SELECT id, doc_no, buddhist_year, seq_no, student_id
            FROM transcript_cert_numbers
            WHERE id = ?
            LIMIT 1
            FOR UPDATE
        ");
        $stmtFind->execute([$recordId]);
        $row = $stmtFind->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            if ($startedTx && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'message' => 'ไม่พบรายการเลขที่หนังสือที่ต้องการลบ'];
        }

        $buddhistYear = (int)$row['buddhist_year'];
        $deletedSeq = (int)$row['seq_no'];
        $docNo = (string)$row['doc_no'];

        $stmtDel = $pdo->prepare("DELETE FROM transcript_cert_numbers WHERE id = ? LIMIT 1");
        $stmtDel->execute([$recordId]);

        // Lock sequence row for that year to safely reconcile last_seq
        $stmtSeq = $pdo->prepare("SELECT last_seq FROM transcript_cert_sequences WHERE buddhist_year = ? LIMIT 1 FOR UPDATE");
        $stmtSeq->execute([$buddhistYear]);
        $seqLast = (int)$stmtSeq->fetchColumn();

        $stmtMax = $pdo->prepare("SELECT COALESCE(MAX(seq_no), 0) FROM transcript_cert_numbers WHERE buddhist_year = ?");
        $stmtMax->execute([$buddhistYear]);
        $maxRemaining = (int)$stmtMax->fetchColumn();

        $rolledBackSeq = false;
        if ($seqLast > 0 && $deletedSeq === $seqLast) {
            $stmtUpd = $pdo->prepare("UPDATE transcript_cert_sequences SET last_seq = ? WHERE buddhist_year = ?");
            $stmtUpd->execute([$maxRemaining, $buddhistYear]);
            $rolledBackSeq = true;
        }

        if ($startedTx) {
            $pdo->commit();
        }

        return [
            'ok' => true,
            'message' => "ลบรายการ {$docNo} เรียบร้อยแล้ว" . ($rolledBackSeq ? " (ปรับลำดับถัดไปเป็น " . ($maxRemaining + 1) . ")" : ''),
            'deleted_id' => $recordId,
            'deleted_doc_no' => $docNo,
            'buddhist_year' => $buddhistYear,
            'rolled_back_seq' => $rolledBackSeq,
            'next_seq' => ($rolledBackSeq ? $maxRemaining : max($seqLast, $maxRemaining)) + 1,
        ];
    } catch (Throwable $e) {
        if ($startedTx && $pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }
}

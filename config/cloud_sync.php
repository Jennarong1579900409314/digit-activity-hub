<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * Real-Time Cloud Sync Bridge for Mobile Clients
 * Ensures newly opened activities and check-ins/evaluations sync automatically.
 */

if (!defined('DIGIT_CLOUD_SYNC_TOPIC_ACT')) {
    define('DIGIT_CLOUD_SYNC_TOPIC_ACT', 'crru_digit_live_act_v2');
}
if (!defined('DIGIT_CLOUD_SYNC_TOPIC_CHK')) {
    define('DIGIT_CLOUD_SYNC_TOPIC_CHK', 'crru_digit_chk_queue_4f5e6d7c8b9a');
}

function getDigitOpenActivitiesSnapshot(PDO $pdo): array {
    $today = date('Y-m-d');
    $now = date('Y-m-d H:i:s');

    $nowOpenCase = "CASE 
        WHEN a.status = 'open' 
             AND (a.open_time IS NOT NULL AND a.open_time > '2000-01-01 00:00:00' AND a.open_time <= '$now')
             AND (a.close_time IS NULL OR a.close_time < '2000-01-01 00:00:00' OR a.close_time >= '$now')
        THEN 0
        WHEN a.status = 'open' 
             AND (a.open_time IS NULL OR a.open_time < '2000-01-01 00:00:00')
             AND (LEFT(COALESCE(a.date, ''), 10) <= '$today' OR a.date IS NULL OR a.date = '')
        THEN 0
        ELSE 1
    END";

    $effectiveOpenExpr = "CASE
        WHEN a.open_time IS NOT NULL AND a.open_time > '2000-01-01 00:00:00' THEN a.open_time
        WHEN a.date IS NOT NULL AND a.date != '' AND LEFT(a.date, 10) >= '2000-01-01' THEN CONCAT(LEFT(a.date, 10), ' 00:00:00')
        ELSE '9999-12-31 23:59:59'
    END";

    $effectiveCloseExpr = "CASE
        WHEN a.close_time IS NOT NULL AND a.close_time > '2000-01-01 00:00:00' THEN a.close_time
        WHEN a.end_date IS NOT NULL AND a.end_date > '2000-01-01' THEN CONCAT(LEFT(a.end_date, 10), ' 23:59:59')
        WHEN a.date IS NOT NULL AND a.date != '' AND LEFT(a.date, 10) >= '2000-01-01' THEN CONCAT(LEFT(a.date, 10), ' 23:59:59')
        ELSE '9999-12-31 23:59:59'
    END";

    $stmt = $pdo->query("SELECT a.*, 
        CONCAT(s.first_name, ' ', s.last_name) as requested_by_name,
        s.major as requested_by_major,
        (
            SELECT COUNT(DISTINCT student_id) FROM (
                SELECT student_id COLLATE utf8mb4_unicode_ci as student_id, activity_id FROM checkins
                UNION ALL
                SELECT student_id COLLATE utf8mb4_unicode_ci as student_id, activity_id FROM registrations
            ) p WHERE p.activity_id = a.id
        ) as participant_count 
        FROM activities a 
        LEFT JOIN students s ON a.requested_by = s.student_id
        WHERE a.status = 'open' AND (a.is_history = 0 OR a.is_history IS NULL) AND a.is_deleted = 0
        ORDER BY $nowOpenCase ASC, CASE WHEN $nowOpenCase = 0 THEN $effectiveCloseExpr ELSE $effectiveOpenExpr END ASC, a.id ASC");
    $activities = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

    $questionsMap = [];
    if (!empty($activities)) {
        $actIds = array_values(array_filter(array_map(function($r) { return (int)($r['id'] ?? 0); }, $activities)));
        if (!empty($actIds)) {
            $placeholders = implode(',', array_fill(0, count($actIds), '?'));
            $stmtQ = $pdo->prepare("SELECT * FROM evaluation_questions WHERE activity_id IN ($placeholders) ORDER BY order_num ASC, id ASC");
            $stmtQ->execute($actIds);
            while ($qRow = $stmtQ->fetch(PDO::FETCH_ASSOC)) {
                $aid = (string)$qRow['activity_id'];
                if (isset($qRow['question_text']) && strpos($qRow['question_text'], 'กโกอ') !== false) {
                    $qRow['question_text'] = '2.1 เอกสาร';
                }
                if (!isset($questionsMap[$aid])) {
                    $questionsMap[$aid] = [];
                }
                $questionsMap[$aid][] = $qRow;
            }
        }
    }

    return [
        'activities' => $activities,
        'questions' => $questionsMap,
    ];
}

function syncOpenActivitiesToCloud(PDO $pdo, bool $force = false): void {
    try {
        $snapshot = getDigitOpenActivitiesSnapshot($pdo);
        $hashSource = json_encode($snapshot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $currentHash = md5($hashSource ?: '');

        $cacheDir = dirname(__DIR__) . '/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $hashFile = $cacheDir . '/cloud_sync_state.json';
        $prevState = is_file($hashFile) ? (@json_decode((string)@file_get_contents($hashFile), true) ?: []) : [];
        $prevHash = $prevState['hash'] ?? '';
        $prevTime = (int)($prevState['ts'] ?? 0);

        // Save static JSON snapshot locally in uploads/news_cache/open_activities_sync.json
        $publicSyncDir = dirname(__DIR__) . '/uploads/news_cache';
        if (!is_dir($publicSyncDir)) {
            @mkdir($publicSyncDir, 0775, true);
        }
        $payloadObj = [
            'ts' => time(),
            'hash' => $currentHash,
            'activities' => $snapshot['activities'],
            'questions' => $snapshot['questions'],
        ];
        $payloadJson = json_encode($payloadObj, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        @file_put_contents($publicSyncDir . '/open_activities_sync.json', $payloadJson, LOCK_EX);

        // Push to cloud relay if force=true, hash changed, or older than 180 seconds
        if (!$force && $currentHash === $prevHash && (time() - $prevTime) < 180) {
            return;
        }

        @file_put_contents($hashFile, json_encode(['hash' => $currentHash, 'ts' => time()]), LOCK_EX);

        // Build compact inline payload (< 3800 bytes so ntfy.sh embeds it directly in evt.message for 1-RTT fetch & SSE)
        $allowedFrontendKeys = [
            'id', 'title', 'date', 'end_date', 'location', 'hours', 'points',
            'status', 'max_participants', 'reg_enabled', 'allow_external', 'eval_enabled',
            'open_time', 'close_time', 'conditions', 'remark', 'target_majors',
            'lat', 'lng', 'radius', 'participant_count'
        ];
        $compactActivities = [];
        foreach ($snapshot['activities'] as $actRow) {
            $item = [];
            foreach ($allowedFrontendKeys as $k) {
                if (array_key_exists($k, $actRow) && $actRow[$k] !== null && $actRow[$k] !== '') {
                    $item[$k] = $actRow[$k];
                }
            }
            $compactActivities[] = $item;
        }
        $inlinePayloadJson = json_encode([
            'ts' => time(),
            'hash' => $currentHash,
            'activities' => $compactActivities,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if (strlen((string)$inlinePayloadJson) > 3900) {
            $inlinePayloadJson = $payloadJson;
        }

        // Save local JSON cache only - external ntfy relay omitted to ensure 0ms network latency
        /*
        if (function_exists('curl_init')) {
            $ch = curl_init('https://ntfy.sh/' . DIGIT_CLOUD_SYNC_TOPIC_ACT);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $inlinePayloadJson);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Content-Type: text/plain; charset=utf-8',
                'Cache: yes',
            ]);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
            @curl_exec($ch);
            @curl_close($ch);
        }
        */
    } catch (Throwable $e) {
        // Ignore cloud sync errors so main request never fails
    }
}

function ingestCloudRelayCheckins(PDO $pdo, $activityController = null): void {
    // External cloud relay ingestion disabled to ensure zero network blocking and 0ms latency
    return;
    try {
        if (!function_exists('curl_init')) {
            return;
        }
        $cacheDir = dirname(__DIR__) . '/cache';
        if (!is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }
        $stateFile = $cacheDir . '/cloud_ingest_state.json';
        $state = is_file($stateFile) ? (@json_decode((string)@file_get_contents($stateFile), true) ?: []) : [];
        $lastPoll = (int)($state['last_poll'] ?? 0);
        if ((time() - $lastPoll) < 6) {
            return;
        }
        $sinceParam = !empty($state['last_id']) ? urlencode((string)$state['last_id']) : 'all';
        $processedIds = isset($state['processed']) && is_array($state['processed']) ? $state['processed'] : [];

        $state['last_poll'] = time();
        @file_put_contents($stateFile, json_encode($state), LOCK_EX);

        $url = 'https://ntfy.sh/' . DIGIT_CLOUD_SYNC_TOPIC_CHK . '/json?poll=1&since=' . $sinceParam;
        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 1);
        curl_setopt($ch, CURLOPT_TIMEOUT, 2);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $raw = @curl_exec($ch);
        $httpCode = (int)@curl_getinfo($ch, CURLINFO_HTTP_CODE);
        @curl_close($ch);

        if ($httpCode !== 200 || empty($raw)) {
            return;
        }

        $lines = explode("\n", trim((string)$raw));
        $ingestedAny = false;
        $lastId = $state['last_id'] ?? '';

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $evt = @json_decode($line, true);
            if (!is_array($evt) || ($evt['event'] ?? '') !== 'message') continue;
            $msgId = (string)($evt['id'] ?? '');
            if ($msgId === '' || in_array($msgId, $processedIds, true)) continue;

            $lastId = $msgId;
            $processedIds[] = $msgId;
            if (count($processedIds) > 200) {
                $processedIds = array_slice($processedIds, -200);
            }

            $item = @json_decode((string)($evt['message'] ?? ''), true);
            if (!is_array($item)) continue;

            $action = trim((string)($item['action'] ?? ''));
            $activityId = (int)($item['activity_id'] ?? 0);
            $studentId = trim((string)($item['student_id'] ?? ''));
            if ($activityId <= 0 || $studentId === '') continue;

            if ($activityController !== null && method_exists($activityController, $action)) {
                if (method_exists($activityController, 'setTrustedInternalBypass')) {
                    $activityController->setTrustedInternalBypass(true);
                }
                ob_start();
                try {
                    $activityController->$action($item);
                } catch (Throwable $ignore) {
                } finally {
                    if (method_exists($activityController, 'setTrustedInternalBypass')) {
                        $activityController->setTrustedInternalBypass(false);
                    }
                }
                ob_end_clean();
                $ingestedAny = true;
            }
        }

        $state['last_poll'] = time();
        if ($lastId !== '') {
            $state['last_id'] = $lastId;
        }
        $state['processed'] = $processedIds;
        @file_put_contents($stateFile, json_encode($state), LOCK_EX);

        if ($ingestedAny) {
            syncOpenActivitiesToCloud($pdo, true);
        }
    } catch (Throwable $e) {
        // Ignore cloud ingest errors
    }
}

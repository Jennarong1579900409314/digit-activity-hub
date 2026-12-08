<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
require_once dirname(__DIR__, 2) . '/config/line_notify.php';
require_once dirname(__DIR__, 2) . '/config/cloud_sync.php';
require_once dirname(__DIR__, 2) . '/includes/activity_points.php';
require_once dirname(__DIR__, 2) . '/includes/thai_cid.php';
require_once dirname(__DIR__, 2) . '/includes/student_profile_helpers.php';
require_once dirname(__DIR__, 2) . '/config/evaluation_helper.php';

class ActivityController {
    private $pdo;
    private bool $trustedInternalBypass = false;
    private bool $allowExternalSchemaChecked = false;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function setTrustedInternalBypass(bool $flag): void {
        $this->trustedInternalBypass = $flag;
    }

    private function ensureAllowExternalColumn(): void {
        if ($this->allowExternalSchemaChecked) {
            return;
        }
        $this->allowExternalSchemaChecked = true;
        try {
            $chk = $this->pdo->query("SHOW COLUMNS FROM `activities` LIKE 'allow_external'");
            if (!$chk || !$chk->fetch()) {
                $this->pdo->exec("ALTER TABLE `activities` ADD COLUMN `allow_external` TINYINT(1) NOT NULL DEFAULT 0 AFTER `reg_enabled`");
                $this->pdo->exec("UPDATE `activities` SET `allow_external` = 1 WHERE `target_majors` LIKE '%บุคคลภายนอก%' OR `target_majors` LIKE '%ต่างคณะ%'");
            }
        } catch (\Throwable $e) {
            // Safe failover on restricted DB permissions
        }
    }

    private function isActivityAllowExternal(array $activity): bool {
        if (array_key_exists('allow_external', $activity) && $activity['allow_external'] !== null) {
            return (int)$activity['allow_external'] === 1;
        }
        $tm = trim((string)($activity['target_majors'] ?? ''));
        return ($tm !== '' && (mb_stripos($tm, 'บุคคลภายนอก', 0, 'UTF-8') !== false || mb_stripos($tm, 'ต่างคณะ', 0, 'UTF-8') !== false));
    }

    private function isExternalStudentRecord(array $studentRow): bool {
        $sid = trim((string)($studentRow['student_id'] ?? ''));
        if (stripos($sid, 'EXT-') === 0 || stripos($sid, 'WALKIN-') === 0) {
            return true;
        }
        $major = trim((string)($studentRow['major'] ?? ''));
        if ($major === 'บุคคลภายนอก' || $major === 'ต่างคณะ/บุคคลภายนอก') {
            return true;
        }
        $fac = trim((string)($studentRow['faculty'] ?? ''));
        if ($fac !== '' && mb_stripos($fac, 'เทคโนโลยีดิจิทัล', 0, 'UTF-8') === false) {
            return true;
        }
        return false;
    }

    private function generateExternalParticipantId(): string {
        for ($i = 0; $i < 15; $i++) {
            try {
                $num = random_int(10000000, 99999999);
            } catch (\Throwable $e) {
                $num = mt_rand(10000000, 99999999);
            }
            $candidate = 'EXT-' . $num;
            $stmt = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ? LIMIT 1");
            $stmt->execute([$candidate]);
            if (!$stmt->fetchColumn()) {
                return $candidate;
            }
        }
        return 'EXT-' . substr(strtoupper(md5(uniqid('', true))), 0, 8);
    }

    private function requireAdmin(): void {
        if (empty($_SESSION['admin_logged_in'])) {
            http_response_code(401);
            echo json_encode(['success' => false, 'message' => 'Unauthorized: กรุณาเข้าสู่ระบบผู้ดูแลระบบ']);
            exit;
        }
    }
    public function parseAllowedMajors($targetMajors): array {
        if (empty($targetMajors)) {
            return [];
        }
        if (is_array($targetMajors)) {
            $rawList = $targetMajors;
        } else {
            $decoded = json_decode((string)$targetMajors, true);
            if (is_array($decoded)) {
                $rawList = $decoded;
            } else {
                $rawList = explode(',', (string)$targetMajors);
            }
        }
        $result = [];
        foreach ($rawList as $m) {
            $clean = trim((string)$m);
            if ($clean === '' || $clean === 'all' || $clean === 'ทุกสาขาวิชา') {
                continue;
            }
            $normalized = normalize_student_major($clean);
            if ($normalized !== '' && !in_array($normalized, $result, true)) {
                $result[] = $normalized;
            }
        }
        return $result;
    }

    public function isStudentMajorAllowed(?string $studentMajor, $targetMajors, bool $isWalkin = false): bool {
        $allowed = $this->parseAllowedMajors($targetMajors);
        if (empty($allowed)) {
            return true; // No restrictions, open to all majors
        }
        if ($isWalkin && in_array('ต่างคณะ/บุคคลภายนอก', $allowed, true)) {
            return true;
        }
        $normalizedStudent = normalize_student_major((string)$studentMajor);
        if ($normalizedStudent === '') {
            return false;
        }
        foreach ($allowed as $item) {
            if ($item === $normalizedStudent) {
                return true;
            }
            if (mb_stripos($normalizedStudent, $item, 0, 'UTF-8') !== false || mb_stripos($item, $normalizedStudent, 0, 'UTF-8') !== false) {
                return true;
            }
        }
        return false;
    }


    public function getActivities($requestData) {
        $this->ensureAllowExternalColumn();
        $includeHistory = !empty($requestData['include_history']);

        if (function_exists('ingestCloudRelayCheckins')) {
            ingestCloudRelayCheckins($this->pdo, $this);
        }
        
        $today = date('Y-m-d');
        $now = date('Y-m-d H:i:s');

        // Throttle auto-close UPDATE queries to run at most once every 60 seconds to prevent table lock contention
        $autoCloseStampFile = dirname(__DIR__, 2) . '/cache/auto_close_ts.php';
        $lastAutoClose = is_file($autoCloseStampFile) ? (int)@filemtime($autoCloseStampFile) : 0;
        if ((time() - $lastAutoClose) >= 60) {
            @file_put_contents($autoCloseStampFile, "<?php exit; ?>\n" . time(), LOCK_EX);
            // Auto-close activities that have passed their explicit close_time
            $this->pdo->exec("UPDATE activities SET status = 'closed' WHERE status = 'open' AND close_time IS NOT NULL AND close_time > '2000-01-01 00:00:00' AND close_time <= '$now' AND is_deleted = 0");
            
            // Auto-close activities that have no explicit close_time but whose valid activity date (or end_date if multi-day) is in the past
            $this->pdo->exec("UPDATE activities SET status = 'closed' WHERE status = 'open' AND (close_time IS NULL OR close_time < '2000-01-01 00:00:00') AND date IS NOT NULL AND date != '' AND LEFT(date, 10) >= '2000-01-01' AND (end_date IS NOT NULL AND end_date < '$today') AND is_deleted = 0");
        }

        // When fetching for Homepage ($includeHistory is false), ONLY return active open activities
        $where = $includeHistory ? "a.is_deleted = 0" : "a.status = 'open' AND (a.is_history = 0 OR a.is_history IS NULL) AND a.is_deleted = 0";

        // Prioritize currently open activities to the very top for public lists,
        // and sort upcoming / soon-to-open activities chronologically (soonest first)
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

        $adminPriorityCase = "CASE
            WHEN COALESCE(a.approval_status, '') != 'rejected'
                 AND a.status = 'open'
                 AND ($effectiveOpenExpr) > '$now'
                 AND ($effectiveOpenExpr) != '9999-12-31 23:59:59'
            THEN 0
            WHEN COALESCE(a.approval_status, '') != 'rejected'
                 AND a.status = 'open'
                 AND ($effectiveCloseExpr) >= '$now'
            THEN 1
            WHEN a.approval_status = 'pending'
                 OR (COALESCE(a.approval_status, '') != 'rejected' AND ($effectiveOpenExpr) > '$now' AND ($effectiveOpenExpr) != '9999-12-31 23:59:59')
            THEN 2
            ELSE 3
        END";

        $orderBy = $includeHistory
            ? "$adminPriorityCase ASC, CASE WHEN $adminPriorityCase < 3 THEN $effectiveOpenExpr ELSE '9999-12-31 23:59:59' END ASC, CASE WHEN $adminPriorityCase = 3 THEN COALESCE(a.date, '') ELSE '' END DESC, a.id DESC"
            : "$nowOpenCase ASC, CASE WHEN $nowOpenCase = 0 THEN $effectiveCloseExpr ELSE $effectiveOpenExpr END ASC, a.id ASC";
        $participantCountSql = $includeHistory
            ? "COUNT(c.id)"
            : "(
                SELECT COUNT(DISTINCT student_id) FROM (
                    SELECT student_id COLLATE utf8mb4_unicode_ci as student_id, activity_id FROM checkins
                    UNION ALL
                    SELECT student_id COLLATE utf8mb4_unicode_ci as student_id, activity_id FROM registrations
                ) p WHERE p.activity_id = a.id
            )";
        $joinCheckins = $includeHistory ? "LEFT JOIN checkins c ON a.id = c.activity_id" : "";
        $groupBy = $includeHistory ? "GROUP BY a.id" : "";

        $stmt = $this->pdo->prepare("SELECT a.*, 
            CONCAT(s.first_name, ' ', s.last_name) as requested_by_name,
            s.major as requested_by_major,
            (SELECT COUNT(*) FROM registrations r WHERE r.activity_id = a.id) as registration_count,
            $participantCountSql as participant_count 
            FROM activities a 
            $joinCheckins 
            LEFT JOIN students s ON a.requested_by = s.student_id
            WHERE $where 
            $groupBy 
            ORDER BY $orderBy");
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (function_exists('syncOpenActivitiesToCloud')) {
            syncOpenActivitiesToCloud($this->pdo, false);
        }

        echo json_encode(["success" => true, "data" => $activities, "server_ts" => time()]);
        return;
    }

    public function requestActivity($requestData) {
        if (!isset($_SESSION['portfolio_student_id'])) {
            echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบก่อนทำรายการ"]);
            return;
        }

        $student_id = trim((string)$_SESSION['portfolio_student_id']);
        $title = trim((string)($requestData['activity_name'] ?? ''));
        $aspect = trim((string)($requestData['activity_aspect'] ?? ''));
        $major = trim((string)($requestData['major'] ?? ''));
        $objective = trim((string)($requestData['objective'] ?? $requestData['desc'] ?? ''));
        $location = trim((string)($requestData['location'] ?? ''));

        $start_date = $this->normalizeActivityDateValue($requestData['start_date'] ?? null, null);
        $rawEndDate = $this->normalizeActivityDateValue($requestData['end_date'] ?? null, null);
        if (empty($title) || empty($start_date) || empty($location) || empty($aspect) || empty($major) || empty($objective)) {
            echo json_encode(["success" => false, "message" => "กรุณากรอกข้อมูลที่จำเป็นให้ครบถ้วน"]);
            return;
        }
        if ($rawEndDate !== null && $rawEndDate < $start_date) {
            echo json_encode(["success" => false, "message" => "วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มกิจกรรม"]);
            return;
        }
        $end_date = ($rawEndDate !== null && $rawEndDate !== $start_date) ? $rawEndDate : null;

        // Accept both lat/lng and form field names latitude/longitude
        $rawLat = $requestData['lat'] ?? $requestData['latitude'] ?? null;
        $rawLng = $requestData['lng'] ?? $requestData['longitude'] ?? null;
        $latStr = trim((string)$rawLat);
        $lngStr = trim((string)$rawLng);
        $lat = null;
        $lng = null;
        if ($latStr !== '' && $lngStr !== '') {
            if (!is_numeric($latStr) || !is_numeric($lngStr) || (float)$latStr < -90 || (float)$latStr > 90 || (float)$lngStr < -180 || (float)$lngStr > 180) {
                echo json_encode(["success" => false, "message" => "ค่าพิกัด GPS (ละติจูด/ลองจิจูด) ไม่ถูกต้อง"]);
                return;
            }
            $lat = $latStr;
            $lng = $lngStr;
        } elseif ($latStr !== '' || $lngStr !== '') {
            echo json_encode(["success" => false, "message" => "กรุณากรอกพิกัดละติจูดและลองจิจูดให้ครบทั้งคู่"]);
            return;
        }

        $open_time = $this->normalizeActivityDateTimeValue($requestData['open_time'] ?? null);
        $close_time = $this->normalizeActivityDateTimeValue($requestData['close_time'] ?? null);
        if ($open_time !== null && $close_time !== null && $close_time < $open_time) {
            echo json_encode(["success" => false, "message" => "เวลาปิดรับประเมินต้องไม่อยู่ก่อนเวลาเปิดรับประเมิน"]);
            return;
        }

        $conditions = "ด้าน: $aspect, สาขา: $major";
        $dateDisplay = $end_date ? ($start_date . ' ถึง ' . $end_date) : $start_date;

        try {
            $stmt = $this->pdo->prepare("INSERT INTO activities (title, `desc`, date, end_date, location, lat, lng, open_time, close_time, status, approval_status, requested_by, eval_enabled, conditions) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'closed', 'pending', ?, 0, ?)");
            $stmt->execute([$title, $objective, $start_date, $end_date, $location, $lat, $lng, $open_time, $close_time, $student_id, $conditions]);
            $newActivityId = (int)$this->pdo->lastInsertId();

            // Send LINE Notification
            try {
                $line_notify_path = __DIR__ . '/../../config/line_notify.php';
                if (file_exists($line_notify_path)) {
                    require_once $line_notify_path;
                    if (function_exists('sendLineAlert')) {
                        $date_time = date('d/m/Y H:i');
                        $message = "🎉 แจ้งเตือน: มีการส่งคำร้องขอเปิดกิจกรรมใหม่\n"
                                 . "📋 ชื่อกิจกรรม: " . $title . "\n"
                                 . "🏷️ ด้าน: " . $aspect . "\n"
                                 . "🎓 สาขา: " . $major . "\n"
                                 . "📍 สถานที่: " . $location . "\n"
                                 . "👤 ผู้ส่งคำร้อง (รหัสนักศึกษา): " . $student_id . "\n"
                                 . "📅 วันที่จัด: " . $dateDisplay . "\n"
                                 . "🕒 เวลาที่ส่งคำร้อง: " . $date_time;
                        sendLineAlert($message, 'requestActivity', $this->pdo);
                    }
                }
            } catch (\Throwable $e) {
                error_log("LINE Notify Error in requestActivity: " . $e->getMessage());
            }

            $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
            echo json_encode([
                "success" => true,
                "activity_id" => $newActivityId,
                "message" => "ส่งคำร้องสำเร็จ",
                "csrf_token" => $freshToken,
            ]);
        } catch (\Throwable $e) {
            error_log("Error in requestActivity: " . $e->getMessage());
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกคำร้อง กรุณาลองใหม่อีกครั้ง"]);
        }
        return;
    }

    public function approveActivityRequest($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? null;
        $points = (int)($requestData['points'] ?? 0);
        $hours = (int)($requestData['hours'] ?? 0);

        if (!$id) {
            echo json_encode(["success" => false, "message" => "Missing Activity ID"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("SELECT * FROM activities WHERE id = ?");
            $stmt->execute([$id]);
            $act = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$act) {
                echo json_encode(["success" => false, "message" => "Activity not found"]);
                return;
            }

            // Update activity approval status, points and hours.
            // Note: Registration/participant count starts at 0 and counts only when registration opens and students check in.
            $update = $this->pdo->prepare("UPDATE activities SET approval_status = 'approved', status = 'closed', points = ?, hours = ? WHERE id = ?");
            $update->execute([$points, $hours, $id]);

            echo json_encode(["success" => true, "message" => "Approved successfully"]);
        } catch (Exception $e) {
            error_log("Error in approveActivityRequest: " . $e->getMessage());
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
        }
        return;
    }

    public function getActivityCheckins($requestData) {
        $this->requireAdmin();
        $this->ensureAllowExternalColumn();
        // ACTION: getActivityCheckins
        $activity_id = $requestData['activity_id'] ?? '';
                if (!$activity_id) {
                    echo json_encode(["success" => false, "message" => "Missing activity ID"]);
                    return;
                }

                $stmtMeta = $this->pdo->prepare("SELECT id, title, reg_enabled, allow_external, max_participants FROM activities WHERE id = ? LIMIT 1");
                $stmtMeta->execute([$activity_id]);
                $actMeta = $stmtMeta->fetch(PDO::FETCH_ASSOC) ?: [];
        
                $stmt = $this->pdo->prepare("
                    SELECT 
                        COALESCE(e.created_at, c.checkin_time) as time, 
                        c.student_id as id, 
                        COALESCE(NULLIF(c.student_name, ''), CONCAT(s.first_name, ' ', s.last_name)) as name,
                        COALESCE(NULLIF(c.student_cid, ''), s.cid) as cid,
                        COALESCE(NULLIF(s.major, ''), c.student_major) as major,
                        s.faculty as faculty,
                        s.phone as phone
                    FROM checkins c 
                    LEFT JOIN students s ON c.student_id = s.student_id 
                    LEFT JOIN evaluations e ON c.activity_id = e.activity_id AND c.student_id = e.student_id
                    WHERE c.activity_id = ? 
                    ORDER BY COALESCE(e.created_at, c.checkin_time) DESC
                ");
                $stmt->execute([$activity_id]);
                $checkins = $stmt->fetchAll(PDO::FETCH_ASSOC);
                $checkedInMap = [];
        
                foreach ($checkins as &$chk) {
                    $checkedInMap[(string)$chk['id']] = true;
                    $chk['is_external'] = $this->isExternalStudentRecord([
                        'student_id' => $chk['id'] ?? '',
                        'major' => $chk['major'] ?? '',
                        'faculty' => $chk['faculty'] ?? '',
                    ]);
                    if ($chk['time']) {
                        $chk['time'] = date('d/m/Y H:i', strtotime($chk['time']));
                    }
                    if (!empty($chk['cid'])) {
                        $decrypted = decrypt_cid($chk['cid']);
                        $chk['cid'] = mask_cid($decrypted ?: $chk['cid']);
                    }
                    if (!empty($chk['major']) && $chk['major'] !== 'ไม่ระบุ') {
                        $chk['major'] = normalize_student_major($chk['major']);
                    }
                }
                unset($chk);

                $registrations = [];
                try {
                    $stmtReg = $this->pdo->prepare("
                        SELECT
                            r.registered_at as time,
                            r.student_id as id,
                            CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, '')) as name,
                            s.cid as cid,
                            s.major as major,
                            s.faculty as faculty,
                            s.phone as phone
                        FROM registrations r
                        LEFT JOIN students s ON r.student_id COLLATE utf8mb4_unicode_ci = s.student_id COLLATE utf8mb4_unicode_ci
                        WHERE r.activity_id = ?
                        ORDER BY r.registered_at DESC
                    ");
                    $stmtReg->execute([$activity_id]);
                    $registrations = $stmtReg->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($registrations as &$reg) {
                        $reg['name'] = trim((string)($reg['name'] ?? '')) ?: ('รหัส ' . ($reg['id'] ?? '-'));
                        $reg['is_external'] = $this->isExternalStudentRecord([
                            'student_id' => $reg['id'] ?? '',
                            'major' => $reg['major'] ?? '',
                            'faculty' => $reg['faculty'] ?? '',
                        ]);
                        $reg['has_checked_in'] = isset($checkedInMap[(string)$reg['id']]);
                        if (!empty($reg['time'])) {
                            $reg['time'] = date('d/m/Y H:i', strtotime($reg['time']));
                        }
                        if (!empty($reg['cid'])) {
                            $decrypted = decrypt_cid($reg['cid']);
                            $reg['cid'] = mask_cid($decrypted ?: $reg['cid']);
                        }
                        if (!empty($reg['major']) && $reg['major'] !== 'ไม่ระบุ') {
                            $reg['major'] = normalize_student_major($reg['major']);
                        }
                    }
                    unset($reg);
                } catch (\Throwable $e) {
                    error_log('getActivityCheckins registrations query error: ' . $e->getMessage());
                    $registrations = [];
                }
                
                echo json_encode([
                    "success" => true,
                    "data" => $checkins,
                    "registrations" => $registrations,
                    "activity_meta" => [
                        "reg_enabled" => (int)($actMeta['reg_enabled'] ?? 0),
                        "allow_external" => $this->isActivityAllowExternal($actMeta) ? 1 : 0,
                        "max_participants" => $actMeta['max_participants'] ?? null,
                    ],
                ]);
                return;
    }

    public function uploadAttendanceCSV($requestData) {
        $this->requireAdmin();
        $fileInfo = $_FILES['csvFile'] ?? $_FILES['excelFile'] ?? null;

        if (!$fileInfo) {
            echo json_encode(["success" => false, "message" => "ไม่พบไฟล์ที่อัปโหลด"]);
            return;
        }

        $file = $fileInfo['tmp_name'] ?? '';
        if (!$file || !is_uploaded_file($file)) {
            echo json_encode(["success" => false, "message" => "อัปโหลดไฟล์ล้มเหลว"]);
            return;
        }

        $filename = $fileInfo['name'] ?? '';
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $lines = $this->readAttendanceImportRows($file, $ext);

        if ($lines === false) {
            echo json_encode(["success" => false, "message" => "รองรับเฉพาะไฟล์ CSV หรือ Excel (.xlsx, .xlsm)"]);
            return;
        }

        $dataRows = $this->prepareAttendanceImportRows($lines);
        if ($dataRows === null) {
            echo json_encode(["success" => false, "message" => "ไฟล์ไม่มีข้อมูล"]);
            return;
        }

        $successCount = 0;
        $skipCount = 0;

        foreach ($dataRows as $data) {
            if (empty($data) || count($data) === 0) {
                continue;
            }

            $row = $this->prepareAttendanceImportRow($data);
            $timestamp = trim((string)$row['timestamp']);
            $eventName = trim((string)$row['event_name']);
            $studentId = trim((string)$row['student_id']);
            $citizenId = trim((string)$row['citizen_id']);
            $name = trim((string)$row['name']);
            $major = trim((string)$row['major']);

            if ($eventName === '' || $studentId === '') {
                $skipCount++;
                continue;
            }

            try {
                $activityId = $this->findOrCreateHistoryActivity($eventName, $timestamp);
                $this->findOrCreateAttendanceStudent($studentId, $citizenId, $name, $major);
                $checkinTime = $this->parseAttendanceTimestamp($timestamp);

                if ($this->hasCheckin($activityId, $studentId)) {
                    $skipCount++;
                    continue;
                }

                $stmt = $this->pdo->prepare("INSERT INTO checkins (activity_id, student_id, checkin_time) VALUES (?, ?, ?)");
                $stmt->execute([$activityId, $studentId, $checkinTime]);
                $successCount++;
            } catch (Exception $e) {
                $skipCount++;
            }
        }

        echo json_encode([
            "success" => true,
            "message" => "นำเข้าสำเร็จ {$successCount} รายการ" . ($skipCount > 0 ? " (ข้าม {$skipCount} รายการ)" : "")
        ]);
        return;
    }


    
    public function checkPdpa($requestData) {
        $student_id = trim($requestData['student_id'] ?? '');
        if (empty($student_id)) {
            echo json_encode(['success' => false, 'message' => 'รหัสนักศึกษาไม่ถูกต้อง']);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT pdpa_accepted FROM students WHERE student_id = ?");
        $stmt->execute([$student_id]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student) {
            echo json_encode(['success' => true, 'accepted' => (bool)$student['pdpa_accepted']]);
        } else {
            // Student doesn't exist yet, we will create them in checkin and we need their consent.
            echo json_encode(['success' => true, 'accepted' => false]);
        }
    }

    public function rejectActivityRequest($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? '';
        $reason = $requestData['reason'] ?? '';
        if (empty($id) || empty($reason)) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบถ้วน"]);
            return;
        }
        
        try {
            // Check if column exists first to avoid PHP warnings
            $check = $this->pdo->query("SHOW COLUMNS FROM activities LIKE 'reject_reason'");
            if ($check->rowCount() === 0) {
                @$this->pdo->exec("ALTER TABLE activities ADD COLUMN reject_reason TEXT NULL AFTER approval_status");
            }
            
            $update = $this->pdo->prepare("UPDATE activities SET approval_status = 'rejected', status = 'closed', reject_reason = ? WHERE id = ?");
            $update->execute([$reason, $id]);
            echo json_encode(["success" => true, "message" => "ปฏิเสธคำร้องแล้ว"]);
        } catch (Exception $e) {
            error_log("Error in rejectActivityRequest: " . $e->getMessage());
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดของระบบหลังบ้าน"]);
        }
        return;
    }

    private function isValidActivityTimestamp(?string $dateTime): bool {
        $val = trim((string)$dateTime);
        return $val !== '' && !str_starts_with($val, '0000-00-00') && strtotime($val) !== false;
    }

    private function resolveEffectiveCheckinTimestamp(array $requestData): int {
        $current_time = time();
        if ($this->trustedInternalBypass && !empty($requestData['client_checkin_ts'])) {
            $clientTs = (int)$requestData['client_checkin_ts'];
            if ($clientTs > 1000000000000) {
                $clientTs = (int)floor($clientTs / 1000);
            }
            if ($clientTs > ($current_time - 172800) && $clientTs <= ($current_time + 300)) {
                $current_time = $clientTs;
            }
        }
        return $current_time;
    }

    private function validateCheckinWindowAndGps(array $activity, array $requestData, int $current_time): ?array {
        if (($activity['status'] ?? '') === 'closed' && !$this->trustedInternalBypass) {
            return ["success" => false, "message" => "กิจกรรมนี้ปิดรับการเช็กชื่อแล้ว"];
        }
        if ($this->isValidActivityTimestamp($activity['open_time'] ?? null) && strtotime($activity['open_time']) > $current_time) {
            return ["success" => false, "message" => "กิจกรรมนี้ยังไม่ถึงเวลาเปิดให้เช็กชื่อ/ประเมิน (เปิดเวลา: " . date('d/m/Y H:i', strtotime($activity['open_time'])) . ")"];
        }
        if ($this->isValidActivityTimestamp($activity['close_time'] ?? null) && strtotime($activity['close_time']) < $current_time) {
            return ["success" => false, "message" => "กิจกรรมนี้เลยกำหนดเวลาปิดรับประเมิน/เช็กชื่อแล้ว (ปิดเวลา: " . date('d/m/Y H:i', strtotime($activity['close_time'])) . ")"];
        }

        // Security: Never trust HTTP-supplied is_walkin or wifi_assist flags; evaluate admin bypass server-side
        $is_trusted_bypass = $this->trustedInternalBypass || !empty($_SESSION['admin_logged_in']);
        $lat = $requestData['lat'] ?? '';
        $lng = $requestData['lng'] ?? '';

        if (!$is_trusted_bypass && $this->hasActivityCoordinates($activity['lat'] ?? null, $activity['lng'] ?? null)) {
            if (!$this->hasActivityCoordinates($lat, $lng)) {
                return ["success" => false, "message" => "กรุณาเปิดการระบุตำแหน่ง (GPS) ในเบราว์เซอร์ของคุณเพื่อยืนยันพิกัดเข้าร่วมกิจกรรม"];
            }

            $distance = $this->haversineGreatCircleDistance(
                floatval(trim((string)$activity['lat'])),
                floatval(trim((string)$activity['lng'])),
                floatval(trim((string)$lat)),
                floatval(trim((string)$lng))
            );

            $allowed_radius = $this->resolveCheckinRadius($activity);
            $distance_rounded = round($distance);
            $allowed_radius_rounded = round($allowed_radius);
            $raw_accuracy = $requestData['accuracy'] ?? null;
            $reported_accuracy = ($raw_accuracy !== null && $raw_accuracy !== '' && is_numeric($raw_accuracy))
                ? round(max(0.0, floatval($raw_accuracy)))
                : 0.0;
            // Bounded indoor GPS jitter buffer matching frontend computeBoundedGpsAccuracyBuffer:
            // applies only to realistic GPS fixes (<= 500m), capped at min(150m, 30% of radius)
            $accuracy_buffer = ($reported_accuracy > 0.0 && $reported_accuracy <= 500.0)
                ? round(min($reported_accuracy, 150.0, $allowed_radius_rounded * 0.3))
                : 0.0;
            $effective_radius_rounded = $allowed_radius_rounded + $accuracy_buffer;
            if ($distance_rounded > $effective_radius_rounded) {
                $over_distance = $distance_rounded - $allowed_radius_rounded;
                return [
                    "success" => false,
                    "code" => "outside_radius",
                    "distance" => $distance_rounded,
                    "allowed_radius" => $allowed_radius_rounded,
                    "accuracy_buffer" => $accuracy_buffer,
                    "message" => "คุณอยู่นอกพิกัดที่กิจกรรมกำหนด (อยู่ห่าง " . $distance_rounded . " ม. / กำหนดไม่เกิน " . $allowed_radius_rounded . " ม. เกินระยะ " . $over_distance . " ม.) กรุณาเข้าใกล้สถานที่จัดงานแล้วดึงพิกัดใหม่"
                ];
            }
        }

        return null;
    }

    public function checkin($requestData, bool $isWalkinCall = false) {
        $this->ensureAllowExternalColumn();
        $activity_id = $requestData['activity_id'] ?? '';
        $student_id = trim((string)($requestData['student_id'] ?? ($_SESSION['student_id'] ?? '')));
        $raw_major = trim((string)($_SESSION['student_major'] ?? $requestData['student_major'] ?? ''));
        $normalized_input_major = ($raw_major !== '' && $raw_major !== 'ไม่ระบุ') ? normalize_student_major($raw_major) : '';
        $student_major = $normalized_input_major !== '' ? $normalized_input_major : 'ไม่ระบุ';
        $program_type = $requestData['program_type'] ?? null;

        if (!$activity_id || !$student_id) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบถ้วน"]);
            return;
        }

        $stmtAct = $this->pdo->prepare("SELECT title, location, hours, points, status, is_deleted, lat, lng, radius, open_time, close_time, max_participants, target_majors, allow_external FROM activities WHERE id = ?");
        $stmtAct->execute([$activity_id]);
        $activity = $stmtAct->fetch(PDO::FETCH_ASSOC);

        if (!$activity || !empty($activity['is_deleted'])) {
            echo json_encode(["success" => false, "message" => "ไม่พบกิจกรรมที่ต้องการเช็กชื่อ"]);
            return;
        }

        $allowExternal = $this->isActivityAllowExternal($activity);

        $current_time = $this->resolveEffectiveCheckinTimestamp($requestData);
        $preErr = $this->validateCheckinWindowAndGps($activity, $requestData, $current_time);
        if ($preErr !== null) {
            echo json_encode($preErr);
            return;
        }

        // Check if student exists
        $stmtStudent = $this->pdo->prepare("SELECT student_id, first_name, last_name, major, faculty, cid FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmtStudent->execute([$student_id]);
        $studentInfo = $stmtStudent->fetch(PDO::FETCH_ASSOC);
        
        if (!$studentInfo) {
            echo json_encode([
                "success" => false, 
                "code" => "student_not_found",
                "allow_external" => $allowExternal,
                "message" => $allowExternal
                    ? "ไม่พบข้อมูลนักศึกษาในระบบคณะ DIGIT สามารถลงทะเบียนแบบบุคคลภายนอก (Walk-in) ได้"
                    : "ไม่พบข้อมูลรหัสนักศึกษานี้ในระบบ (กิจกรรมนี้เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล)"
            ]);
            return;
        }

        $isExternalStudent = $isWalkinCall || $this->isExternalStudentRecord($studentInfo);
        if ($isExternalStudent && !$allowExternal) {
            echo json_encode([
                "success" => false,
                "code" => "external_not_allowed",
                "message" => "ขออภัย กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก (เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัลเท่านั้น)"
            ]);
            return;
        }
        
        $studentFullName = trim(($studentInfo['first_name'] ?? '') . ' ' . ($studentInfo['last_name'] ?? ''));
        if (empty($studentFullName)) {
            $studentFullName = "นักศึกษารหัส " . $student_id;
        }
        $dbMajor = trim((string)($studentInfo['major'] ?? ''));
        $normalizedDbMajor = ($dbMajor !== '' && $dbMajor !== 'ไม่ระบุ') ? normalize_student_major($dbMajor) : '';
        $resolvedMajor = $normalizedDbMajor !== '' ? $normalizedDbMajor : $student_major;
        $studentFaculty = trim((string)($studentInfo['faculty'] ?? ''));

        // Validate Major Restrictions (external participants are authorized when allow_external = 1)
        if (!empty($activity['target_majors']) && !($isExternalStudent && $allowExternal)) {
            if (!$this->isStudentMajorAllowed($resolvedMajor, $activity['target_majors'], $isExternalStudent)) {
                $allowedList = $this->parseAllowedMajors($activity['target_majors']);
                echo json_encode([
                    "success" => false,
                    "message" => "ขออภัย กิจกรรมนี้เปิดรับเฉพาะนักศึกษาสาขาวิชา:\n• " . implode("\n• ", $allowedList) . "\n\n(สาขาวิชาของคุณคือ: " . ($resolvedMajor ?: 'ไม่ระบุ') . ")"
                ]);
                return;
            }
        }

        // Check if already checked in (before capacity check so already-checked-in students still get their slip)
        if ($this->hasCheckin($activity_id, $student_id)) {
            // Get existing checkin info
            $stmtExist = $this->pdo->prepare("SELECT checkin_time FROM checkins WHERE activity_id = ? AND student_id = ? ORDER BY id DESC LIMIT 1");
            $stmtExist->execute([$activity_id, $student_id]);
            $existCheckin = $stmtExist->fetch(PDO::FETCH_ASSOC);

            $existingTime = $existCheckin ? $existCheckin['checkin_time'] : date('Y-m-d H:i:s');
            $ref_no = 'CHK-' . date('Ymd', strtotime($existingTime)) . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($student_id . $existingTime), 0, 4);

            echo json_encode([
                "success" => false, 
                "code" => "already_checked_in", 
                "message" => "คุณได้ลงทะเบียนเข้าร่วมกิจกรรมนี้เรียบร้อยแล้ว ไม่สามารถลงทะเบียนซ้ำได้",
                "slip_data" => [
                    "ref_no" => strtoupper($ref_no),
                    "activity_id" => $activity_id,
                    "activity_title" => $activity['title'] ?? 'กิจกรรม',
                    "student_id" => $student_id,
                    "student_name" => $studentFullName,
                    "student_major" => $resolvedMajor,
                    "student_faculty" => $studentFaculty,
                    "is_external" => $isExternalStudent,
                    "hours" => $activity['hours'] ?? 3,
                    "points" => $activity['points'] ?? 0,
                    "checkin_time" => $existingTime,
                    "location" => $activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย',
                    "is_already" => true
                ]
            ]);
            return;
        }

        if (!empty($activity['max_participants'])) {
            $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id = ?");
            $stmtCount->execute([$activity_id]);
            $current_participants = (int)$stmtCount->fetchColumn();
            if ($current_participants >= $activity['max_participants']) {
                echo json_encode(["success" => false, "message" => "จำนวนผู้เข้าร่วมเต็มแล้ว (จำกัดที่ " . $activity['max_participants'] . " คน)"]);
                return;
            }
        }

        
        // Update program_type and major in students table if provided (never overwrite with 'ไม่ระบุ')
        $majorToSave = $normalized_input_major !== ''
            ? $normalized_input_major
            : ($normalizedDbMajor !== '' && $normalizedDbMajor !== $dbMajor ? $normalizedDbMajor : '');
        if ($program_type || $majorToSave !== '') {
            $updateFields = [];
            $updateVals = [];
            if ($program_type) {
                $updateFields[] = "program_type = ?";
                $updateVals[] = $program_type;
            }
            if ($majorToSave !== '') {
                $updateFields[] = "major = ?";
                $updateVals[] = $majorToSave;
            }
            if (!empty($updateFields)) {
                $updateVals[] = $student_id;
                $sql = "UPDATE students SET " . implode(", ", $updateFields) . " WHERE student_id = ?";
                $stmtUpdate = $this->pdo->prepare($sql);
                $stmtUpdate->execute($updateVals);
            }
        }

        // --- UPDATE PDPA ACCEPTED IN STUDENTS TABLE ---
        $pdpa_consent = $requestData['pdpa_consent'] ?? '0';
        if ($pdpa_consent === '1') {
            $stmtUpdatePdpa = $this->pdo->prepare("UPDATE students SET pdpa_accepted = 1, pdpa_accepted_at = COALESCE(pdpa_accepted_at, NOW()) WHERE student_id = ?");
            $stmtUpdatePdpa->execute([$student_id]);
        }


        // Insert checkin
        try {
            
            $now = date('Y-m-d H:i:s', $current_time);
            $studentCid = $studentInfo['cid'] ?? null;
            $pdpaVal = ($pdpa_consent === '1') ? 1 : 0;
            $stmt = $this->pdo->prepare("INSERT INTO checkins (activity_id, student_id, student_name, student_cid, student_major, checkin_time, program_type, pdpa_accepted) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$activity_id, $student_id, $studentFullName, $studentCid, $resolvedMajor, $now, $program_type, $pdpaVal]);

            $checkinId = $this->pdo->lastInsertId();
            if (function_exists('syncOpenActivitiesToCloud')) {
                syncOpenActivitiesToCloud($this->pdo, true);
            }

            $ref_no = 'CHK-' . date('Ymd') . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($student_id . $now . $checkinId), 0, 4);

            echo json_encode([
                "success" => true, 
                "message" => "เช็กชื่อเข้าร่วมกิจกรรมสำเร็จ",
                "slip_data" => [
                    "ref_no" => strtoupper($ref_no),
                    "activity_id" => $activity_id,
                    "activity_title" => $activity['title'] ?? 'กิจกรรม',
                    "student_id" => $student_id,
                    "student_name" => $studentFullName,
                    "student_major" => $resolvedMajor,
                    "student_faculty" => $studentFaculty,
                    "is_external" => $isExternalStudent,
                    "hours" => $activity['hours'] ?? 3,
                    "points" => $activity['points'] ?? 0,
                    "checkin_time" => $now,
                    "location" => $activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย',
                    "is_already" => false
                ]
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "Database Error: " . $e->getMessage()]);
        }
    }

    public function submitCheckin($requestData) {
        $this->checkin($requestData);
    }

    
    private function resolveOrCreateExternalParticipant(array $requestData, array $activity, string $capacityTable, bool $validateOnly = false): array {
        $activity_id = $requestData['activity_id'] ?? '';
        $hasPdpa = !empty($requestData['walkin_pdpa']) || (($requestData['pdpa_consent'] ?? '') === '1');
        if (!$hasPdpa) {
            return ["success" => false, "message" => "กรุณายอมรับเงื่อนไขการจัดเก็บข้อมูลส่วนบุคคล (PDPA) ก่อนลงทะเบียน"];
        }

        $external_type = trim((string)($requestData['external_type'] ?? 'other_faculty'));
        if (!in_array($external_type, ['other_faculty', 'general'], true)) {
            $external_type = 'other_faculty';
        }

        $first_name = trim((string)($requestData['first_name'] ?? ''));
        $last_name = trim((string)($requestData['last_name'] ?? ''));
        $student_id = trim((string)($requestData['student_id'] ?? ''));
        $phone = trim((string)($requestData['phone'] ?? ''));
        $email = trim((string)($requestData['email'] ?? ''));
        $organization = trim((string)($requestData['organization'] ?? ''));
        $faculty = trim((string)($requestData['faculty'] ?? ''));
        $raw_major = trim((string)($requestData['major'] ?? ''));
        $cid = preg_replace('/\D+/', '', trim((string)($requestData['cid'] ?? '')));

        if ($external_type === 'general') {
            $faculty = $organization !== '' ? $organization : ($faculty !== '' ? $faculty : 'บุคคลภายนอก');
            $major = $raw_major !== '' ? normalize_student_major($raw_major) : 'บุคคลภายนอก';
            if ($first_name === '' || $last_name === '' || $cid === '') {
                return ["success" => false, "message" => "กรุณากรอกชื่อ-นามสกุล และเลขประจำตัวประชาชน 13 หลักให้ครบถ้วน"];
            }
        } else {
            if ($faculty === 'อื่นๆ' && $organization !== '') {
                $faculty = $organization;
            }
            $major = $raw_major !== '' ? normalize_student_major($raw_major) : '';
            if ($first_name === '' || $last_name === '' || $faculty === '' || $major === '' || $cid === '') {
                return ["success" => false, "message" => "กรุณากรอกข้อมูล ชื่อ-นามสกุล คณะ สาขาวิชา และเลขประจำตัวประชาชนให้ครบถ้วน"];
            }
        }

        $cidErr = validate_thai_cid($cid);
        if ($cidErr === 'format') {
            return ["success" => false, "message" => "กรุณากรอกเลขประจำตัวประชาชน 13 หลักให้ถูกต้อง"];
        }
        if ($cidErr === 'checksum') {
            return ["success" => false, "message" => "เลขประจำตัวประชาชน 13 หลักไม่ถูกต้องตามหลักการตรวจสอบ กรุณาตรวจสอบอีกครั้ง"];
        }

        if ($student_id !== '' && mb_strlen($student_id, 'UTF-8') > 20) {
            return ["success" => false, "message" => "รหัสนักศึกษาต้องมีความยาวไม่เกิน 20 ตัวอักษร"];
        }

        $protectedCid = encrypt_cid($cid);
        $cidHash = cid_lookup_hash($cid);

        $existingRow = null;
        if ($student_id !== '') {
            $stmt = $this->pdo->prepare("SELECT id, student_id, first_name, last_name, major, faculty, cid_hash, is_deleted FROM students WHERE student_id = ? LIMIT 1");
            $stmt->execute([$student_id]);
            $existingBySid = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($existingBySid) {
                if (!empty($existingBySid['cid_hash']) && !hash_equals((string)$existingBySid['cid_hash'], $cidHash)) {
                    return [
                        "success" => false,
                        "message" => "รหัสนักศึกษานี้มีข้อมูลอยู่ในระบบแล้ว หากท่านเป็นนักศึกษา DIGIT กรุณาลงทะเบียนผ่านเมนู 'สำหรับนักศึกษา DIGIT' หรือตรวจสอบเลขประจำตัวประชาชนให้ถูกต้อง"
                    ];
                }
                $existingRow = $existingBySid;
            }
        }

        if (!$existingRow) {
            $stmtCid = $this->pdo->prepare("SELECT id, student_id, first_name, last_name, major, faculty, cid_hash, is_deleted FROM students WHERE cid_hash = ? ORDER BY is_deleted ASC, id DESC LIMIT 1");
            $stmtCid->execute([$cidHash]);
            $existingCid = $stmtCid->fetch(PDO::FETCH_ASSOC);
            if ($existingCid) {
                $existingRow = $existingCid;
                $student_id = (string)$existingCid['student_id'];
            }
        }

        $resolvedSid = $existingRow ? (string)$existingRow['student_id'] : $student_id;

        // Check if already present in target table (registrations or checkins)
        $alreadyExists = false;
        $existingTime = null;
        if ($resolvedSid !== '') {
            if ($capacityTable === 'registrations') {
                $stmtEx = $this->pdo->prepare("SELECT registered_at FROM registrations WHERE activity_id = ? AND student_id = ? LIMIT 1");
                $stmtEx->execute([$activity_id, $resolvedSid]);
                $rowEx = $stmtEx->fetch(PDO::FETCH_ASSOC);
                if ($rowEx) {
                    $alreadyExists = true;
                    $existingTime = $rowEx['registered_at'] ?? null;
                }
            } else {
                $stmtEx = $this->pdo->prepare("SELECT checkin_time FROM checkins WHERE activity_id = ? AND student_id = ? ORDER BY id DESC LIMIT 1");
                $stmtEx->execute([$activity_id, $resolvedSid]);
                $rowEx = $stmtEx->fetch(PDO::FETCH_ASSOC);
                if ($rowEx) {
                    $alreadyExists = true;
                    $existingTime = $rowEx['checkin_time'] ?? null;
                }
            }
        }

        // Capacity check (only if not already registered/checked in)
        if (!$alreadyExists && !empty($activity['max_participants'])) {
            $tbl = ($capacityTable === 'registrations') ? 'registrations' : 'checkins';
            $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM `{$tbl}` WHERE activity_id = ?");
            $stmtCount->execute([$activity_id]);
            if ((int)$stmtCount->fetchColumn() >= (int)$activity['max_participants']) {
                return ["success" => false, "message" => "จำนวนผู้เข้าร่วมเต็มแล้ว (จำกัดที่ " . $activity['max_participants'] . " คน)"];
            }
        }

        if ($validateOnly) {
            $fullName = $existingRow
                ? trim(($existingRow['first_name'] ?? '') . ' ' . ($existingRow['last_name'] ?? ''))
                : trim($first_name . ' ' . $last_name);
            return [
                "success" => true,
                "validated" => true,
                "already_exists" => $alreadyExists,
                "existing_time" => $existingTime,
                "student_id" => $resolvedSid,
                "student_name" => $fullName,
                "major" => $major,
                "faculty" => $faculty,
            ];
        }

        if ($existingRow) {
            $existingIsInternal = !$this->isExternalStudentRecord($existingRow);
            $updFields = ["is_deleted = 0", "pdpa_accepted = 1", "pdpa_accepted_at = COALESCE(pdpa_accepted_at, NOW())"];
            $updParams = [];
            if ($phone !== '') {
                $updFields[] = "phone = COALESCE(NULLIF(phone, ''), ?)";
                $updParams[] = $phone;
            }
            if ($email !== '') {
                $updFields[] = "email = COALESCE(NULLIF(email, ''), ?)";
                $updParams[] = $email;
            }
            if (!$existingIsInternal) {
                if ($major !== '' && empty($existingRow['major'])) {
                    $updFields[] = "major = ?";
                    $updParams[] = $major;
                }
                if ($faculty !== '' && empty($existingRow['faculty'])) {
                    $updFields[] = "faculty = ?";
                    $updParams[] = $faculty;
                }
            }
            $updParams[] = $existingRow['id'];
            $this->pdo->prepare("UPDATE students SET " . implode(", ", $updFields) . " WHERE id = ?")->execute($updParams);

            $resolvedSid = (string)$existingRow['student_id'];
            $resolvedName = trim(($existingRow['first_name'] ?? '') . ' ' . ($existingRow['last_name'] ?? '')) ?: trim($first_name . ' ' . $last_name);
            $resolvedMajor = !empty($existingRow['major']) ? normalize_student_major((string)$existingRow['major']) : $major;
            $resolvedFaculty = $existingIsInternal
                ? trim((string)($existingRow['faculty'] ?? ''))
                : (!empty($existingRow['faculty']) ? (string)$existingRow['faculty'] : $faculty);
        } else {
            if ($resolvedSid === '') {
                $resolvedSid = $this->generateExternalParticipantId();
            }
            $stmtIns = $this->pdo->prepare("INSERT INTO students (first_name, last_name, student_id, cid, cid_hash, phone, email, status, major, faculty, nationality_type, pdpa_accepted, pdpa_accepted_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'ปกติ', ?, ?, 'thai', 1, NOW())");
            $stmtIns->execute([
                $first_name,
                $last_name,
                $resolvedSid,
                $protectedCid,
                $cidHash,
                $phone !== '' ? $phone : null,
                $email !== '' ? $email : null,
                $major,
                $faculty
            ]);
            $resolvedName = trim($first_name . ' ' . $last_name);
            $resolvedMajor = $major;
            $resolvedFaculty = $faculty;
        }

        return [
            "success" => true,
            "already_exists" => $alreadyExists,
            "existing_time" => $existingTime,
            "student_id" => $resolvedSid,
            "student_name" => $resolvedName,
            "major" => $resolvedMajor,
            "faculty" => $resolvedFaculty,
        ];
    }

    public function submitRegistration($requestData) {
        $this->ensureAllowExternalColumn();
        $activity_id = $requestData['activity_id'] ?? '';
        $participant_type = trim((string)($requestData['participant_type'] ?? 'student'));
        $isExternalMode = ($participant_type === 'external');
        $student_id = trim((string)($requestData['student_id'] ?? ''));

        if (!$activity_id || (!$isExternalMode && !$student_id)) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบถ้วน"]);
            return;
        }

        $stmtAct = $this->pdo->prepare("SELECT title, location, hours, points, max_participants, reg_enabled, allow_external, target_majors, status, is_deleted, close_time FROM activities WHERE id = ?");
        $stmtAct->execute([$activity_id]);
        $activity = $stmtAct->fetch(PDO::FETCH_ASSOC);

        if (!$activity || !empty($activity['is_deleted']) || empty($activity['reg_enabled'])) {
            echo json_encode(["success" => false, "message" => "กิจกรรมนี้ไม่ได้เปิดให้ลงทะเบียนล่วงหน้า"]);
            return;
        }

        $allowExternal = $this->isActivityAllowExternal($activity);

        if ($isExternalMode) {
            if (!$allowExternal) {
                echo json_encode([
                    "success" => false,
                    "code" => "external_not_allowed",
                    "message" => "ขออภัย กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก (เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัลเท่านั้น)"
                ]);
                return;
            }

            // First validate & look up existing registration BEFORE status/close_time checks so already-registered guests can still retrieve their slip
            $preview = $this->resolveOrCreateExternalParticipant($requestData, $activity, 'registrations', true);
            if (empty($preview['success'])) {
                echo json_encode($preview);
                return;
            }

            if (!empty($preview['already_exists']) && !empty($preview['student_id'])) {
                $sidEx = (string)$preview['student_id'];
                $regTime = $preview['existing_time'] ?: date('Y-m-d H:i:s');
                $ref_no = strtoupper('PRE-' . date('Ymd', strtotime($regTime)) . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($sidEx . $activity_id), 0, 4));
                echo json_encode([
                    "success" => true,
                    "code" => "already_registered",
                    "message" => "ท่านได้ลงทะเบียนล่วงหน้าเรียบร้อยแล้ว ไม่ต้องกดซ้ำครับ",
                    "slip_data" => [
                        "ref_no" => $ref_no,
                        "activity_id" => (int)$activity_id,
                        "activity_title" => $activity['title'] ?? 'กิจกรรม',
                        "student_id" => $sidEx,
                        "student_name" => $preview['student_name'] ?? '',
                        "student_major" => $preview['major'] ?: 'บุคคลภายนอก',
                        "student_faculty" => $preview['faculty'] ?: 'บุคคลภายนอก',
                        "is_external" => true,
                        "hours" => $activity['hours'] ?? 3,
                        "points" => $activity['points'] ?? 0,
                        "checkin_time" => $regTime,
                        "location" => $activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย',
                        "is_pre_registration" => true
                    ]
                ]);
                return;
            }

            if (($activity['status'] ?? '') !== 'open') {
                echo json_encode(["success" => false, "message" => "กิจกรรมนี้ปิดรับลงทะเบียนแล้ว"]);
                return;
            }
            if ($this->isValidActivityTimestamp($activity['close_time'] ?? null) && strtotime($activity['close_time']) < time()) {
                echo json_encode(["success" => false, "message" => "กิจกรรมนี้หมดเวลาลงทะเบียนแล้ว"]);
                return;
            }

            $resolved = $this->resolveOrCreateExternalParticipant($requestData, $activity, 'registrations', false);
            if (empty($resolved['success'])) {
                echo json_encode($resolved);
                return;
            }

            $student_id = (string)$resolved['student_id'];
            $studentFullName = (string)$resolved['student_name'];
            $studentMajorDisplay = $resolved['major'] ?: 'บุคคลภายนอก';
            $studentFacultyDisplay = $resolved['faculty'] ?: 'บุคคลภายนอก';
            $ref_no = strtoupper('PRE-' . date('Ymd') . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($student_id . $activity_id), 0, 4));
            $slipData = [
                "ref_no" => $ref_no,
                "activity_id" => (int)$activity_id,
                "activity_title" => $activity['title'] ?? 'กิจกรรม',
                "student_id" => $student_id,
                "student_name" => $studentFullName,
                "student_major" => $studentMajorDisplay,
                "student_faculty" => $studentFacultyDisplay,
                "is_external" => true,
                "hours" => $activity['hours'] ?? 3,
                "points" => $activity['points'] ?? 0,
                "checkin_time" => date('Y-m-d H:i:s'),
                "location" => $activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย',
                "is_pre_registration" => true
            ];

            try {
                $stmt = $this->pdo->prepare("INSERT INTO registrations (activity_id, student_id) VALUES (?, ?)");
                $stmt->execute([$activity_id, $student_id]);
                if (function_exists('syncOpenActivitiesToCloud')) {
                    syncOpenActivitiesToCloud($this->pdo, true);
                }
                echo json_encode([
                    "success" => true,
                    "message" => "ลงทะเบียนล่วงหน้าสำเร็จแล้ว!\nยินดีต้อนรับ " . $studentFullName,
                    "slip_data" => $slipData
                ]);
            } catch (PDOException $e) {
                if ($e->getCode() == 23000) {
                    echo json_encode([
                        "success" => true,
                        "code" => "already_registered",
                        "message" => "ท่านได้ลงทะเบียนล่วงหน้าเรียบร้อยแล้ว ไม่ต้องกดซ้ำครับ",
                        "slip_data" => $slipData
                    ]);
                } else {
                    echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
                }
            }
            return;
        }

        // Standard DIGIT Student Pre-Registration
        $stmtStu = $this->pdo->prepare("SELECT student_id, first_name, last_name, major, faculty FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmtStu->execute([$student_id]);
        $student = $stmtStu->fetch(PDO::FETCH_ASSOC);

        if (!$student) {
            echo json_encode([
                "success" => false,
                "code" => "student_not_found",
                "allow_external" => $allowExternal,
                "message" => $allowExternal
                    ? "ไม่พบรหัสนักศึกษานี้ในระบบคณะ DIGIT หากท่านเป็นบุคคลภายนอกหรือนักศึกษาต่างคณะ กรุณาเลือกแท็บ \"บุคคลภายนอก / ต่างคณะ\" เพื่อลงทะเบียนครับ"
                    : "ไม่พบรหัสนักศึกษานี้ในระบบ กรุณาตรวจสอบอีกครั้ง (กิจกรรมนี้เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล)"
            ]);
            return;
        }

        $isExternalStudent = $this->isExternalStudentRecord($student);
        if ($isExternalStudent && !$allowExternal) {
            echo json_encode([
                "success" => false,
                "code" => "external_not_allowed",
                "message" => "ขออภัย กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก (เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัลเท่านั้น)"
            ]);
            return;
        }

        $studentFullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
        $ref_no = 'PRE-' . date('Ymd') . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($student_id . $activity_id), 0, 4);
        $slipData = [
            "ref_no" => strtoupper($ref_no),
            "activity_id" => (int)$activity_id,
            "activity_title" => $activity['title'] ?? 'กิจกรรม',
            "student_id" => $student_id,
            "student_name" => $studentFullName,
            "student_major" => normalize_student_major($student['major'] ?? '') ?: 'คณะเทคโนโลยีดิจิทัล',
            "student_faculty" => trim((string)($student['faculty'] ?? '')),
            "is_external" => $isExternalStudent,
            "hours" => $activity['hours'] ?? 3,
            "points" => $activity['points'] ?? 0,
            "checkin_time" => date('Y-m-d H:i:s'),
            "location" => $activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย',
            "is_pre_registration" => true
        ];

        // Check if already registered BEFORE max_participants/close_time checks so registered students can always retrieve their queue slip
        $stmtExistingReg = $this->pdo->prepare("SELECT registered_at FROM registrations WHERE activity_id = ? AND student_id = ? LIMIT 1");
        $stmtExistingReg->execute([$activity_id, $student_id]);
        $existingReg = $stmtExistingReg->fetch(PDO::FETCH_ASSOC);
        if ($existingReg) {
            if (!empty($existingReg['registered_at'])) {
                $slipData['checkin_time'] = $existingReg['registered_at'];
                $slipData['ref_no'] = strtoupper('PRE-' . date('Ymd', strtotime($existingReg['registered_at'])) . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($student_id . $activity_id), 0, 4));
            }
            echo json_encode([
                "success" => true,
                "code" => "already_registered",
                "message" => "ท่านได้ลงทะเบียนล่วงหน้าเรียบร้อยแล้ว ไม่ต้องกดซ้ำครับ",
                "slip_data" => $slipData
            ]);
            return;
        }

        if (($activity['status'] ?? '') !== 'open') {
            echo json_encode(["success" => false, "message" => "กิจกรรมนี้ปิดรับลงทะเบียนแล้ว"]);
            return;
        }
        if ($this->isValidActivityTimestamp($activity['close_time'] ?? null) && strtotime($activity['close_time']) < time()) {
            echo json_encode(["success" => false, "message" => "กิจกรรมนี้หมดเวลาลงทะเบียนแล้ว"]);
            return;
        }

        // Check max participants
        if (!empty($activity['max_participants'])) {
            $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM registrations WHERE activity_id = ?");
            $stmtCount->execute([$activity_id]);
            $current_participants = (int)$stmtCount->fetchColumn();
            
            if ($current_participants >= $activity['max_participants']) {
                echo json_encode(["success" => false, "message" => "จำนวนผู้ลงทะเบียนเต็มแล้ว (จำกัดที่ " . $activity['max_participants'] . " คน)"]);
                return;
            }
        }

        if (!empty($activity['target_majors']) && !($isExternalStudent && $allowExternal)) {
            $studentMajor = normalize_student_major($student['major'] ?? '');
            if (!$this->isStudentMajorAllowed($studentMajor, $activity['target_majors'], $isExternalStudent)) {
                $allowedList = $this->parseAllowedMajors($activity['target_majors']);
                echo json_encode([
                    "success" => false,
                    "message" => "กิจกรรมนี้เปิดรับเฉพาะนักศึกษาสาขาวิชา:\n• " . implode("\n• ", $allowedList) . "\n\n(สาขาวิชาของคุณคือ: " . ($studentMajor ?: 'ไม่ระบุ') . ")"
                ]);
                return;
            }
        }

        try {
            $stmt = $this->pdo->prepare("INSERT INTO registrations (activity_id, student_id) VALUES (?, ?)");
            $stmt->execute([$activity_id, $student_id]);
            if (function_exists('syncOpenActivitiesToCloud')) {
                syncOpenActivitiesToCloud($this->pdo, true);
            }
            echo json_encode([
                "success" => true,
                "message" => "ลงทะเบียนล่วงหน้าสำเร็จแล้ว!\nยินดีต้อนรับ " . $studentFullName,
                "slip_data" => $slipData
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                echo json_encode([
                    "success" => true,
                    "code" => "already_registered",
                    "message" => "ท่านได้ลงทะเบียนล่วงหน้าเรียบร้อยแล้ว ไม่ต้องกดซ้ำครับ",
                    "slip_data" => $slipData
                ]);
            } else {
                echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
            }
        }
    }

    public function walkinCheckin($requestData) {
        $this->ensureAllowExternalColumn();
        $activity_id = $requestData['activity_id'] ?? '';
        $validateOnly = !empty($requestData['validate_only']) && (string)$requestData['validate_only'] === '1';

        if (!$activity_id) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสกิจกรรม"]);
            return;
        }

        // Validate activity, allow_external, timing, GPS, and capacity BEFORE modifying students table
        $stmtAct = $this->pdo->prepare("SELECT title, location, hours, points, status, is_deleted, lat, lng, radius, open_time, close_time, max_participants, target_majors, allow_external FROM activities WHERE id = ?");
        $stmtAct->execute([$activity_id]);
        $activity = $stmtAct->fetch(PDO::FETCH_ASSOC);

        if (!$activity || !empty($activity['is_deleted'])) {
            echo json_encode(["success" => false, "message" => "ไม่พบกิจกรรมที่ต้องการเช็กชื่อ"]);
            return;
        }

        if (!$this->isActivityAllowExternal($activity)) {
            echo json_encode([
                "success" => false,
                "code" => "external_not_allowed",
                "message" => "ขออภัย กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก (เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัลเท่านั้น)"
            ]);
            return;
        }

        $current_time = $this->resolveEffectiveCheckinTimestamp($requestData);
        $preErr = $this->validateCheckinWindowAndGps($activity, $requestData, $current_time);
        if ($preErr !== null) {
            echo json_encode($preErr);
            return;
        }

        if ($validateOnly) {
            $check = $this->resolveOrCreateExternalParticipant($requestData, $activity, 'checkins', true);
            if (empty($check['success'])) {
                echo json_encode($check);
                return;
            }
            if (!empty($check['already_exists']) && !empty($check['student_id'])) {
                $existingTime = $check['existing_time'] ?: date('Y-m-d H:i:s');
                $sidEx = (string)$check['student_id'];
                $ref_no = strtoupper('CHK-' . date('Ymd', strtotime($existingTime)) . '-' . str_pad($activity_id, 3, '0', STR_PAD_LEFT) . '-' . substr(md5($sidEx . $existingTime), 0, 4));
                echo json_encode([
                    "success" => false,
                    "code" => "already_checked_in",
                    "message" => "คุณได้ลงทะเบียนเข้าร่วมกิจกรรมนี้เรียบร้อยแล้ว ไม่สามารถลงทะเบียนซ้ำได้",
                    "slip_data" => [
                        "ref_no" => $ref_no,
                        "activity_id" => $activity_id,
                        "activity_title" => $activity['title'] ?? 'กิจกรรม',
                        "student_id" => $sidEx,
                        "student_name" => $check['student_name'] ?? '',
                        "student_major" => $check['major'] ?: 'บุคคลภายนอก',
                        "student_faculty" => $check['faculty'] ?: 'บุคคลภายนอก',
                        "is_external" => true,
                        "hours" => $activity['hours'] ?? 3,
                        "points" => $activity['points'] ?? 0,
                        "checkin_time" => $existingTime,
                        "location" => $activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย',
                        "is_already" => true
                    ]
                ]);
                return;
            }
            echo json_encode([
                "success" => true,
                "validated" => true
            ]);
            return;
        }

        $resolved = $this->resolveOrCreateExternalParticipant($requestData, $activity, 'checkins', false);
        if (empty($resolved['success'])) {
            echo json_encode($resolved);
            return;
        }

        // Proceed to normal check-in (geofence / timing checks still apply unless staff/admin)
        $requestData['student_id'] = $resolved['student_id'];
        $requestData['student_major'] = $resolved['major'];
        $requestData['pdpa_consent'] = '1';
        $this->checkin($requestData, true);
    }

    private function haversineGreatCircleDistance($latitudeFrom, $longitudeFrom, $latitudeTo, $longitudeTo, $earthRadius = 6371000) {
        $latFrom = deg2rad($latitudeFrom);
        $lonFrom = deg2rad($longitudeFrom);
        $latTo = deg2rad($latitudeTo);
        $lonTo = deg2rad($longitudeTo);

        $latDelta = $latTo - $latFrom;
        $lonDelta = $lonTo - $lonFrom;

        $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
        return $angle * $earthRadius;
    }

    private function hasActivityCoordinates($lat, $lng) {
        if ($lat === null || $lng === null) {
            return false;
        }
        $latStr = trim((string)$lat);
        $lngStr = trim((string)$lng);
        if ($latStr === '' || $lngStr === '' || !is_numeric($latStr) || !is_numeric($lngStr)) {
            return false;
        }
        $latVal = floatval($latStr);
        $lngVal = floatval($lngStr);
        return is_finite($latVal) && is_finite($lngVal)
            && $latVal >= -90.0 && $latVal <= 90.0
            && $lngVal >= -180.0 && $lngVal <= 180.0;
    }

    private function resolveCheckinRadius($activity) {
        return isset($activity['radius']) && $activity['radius'] > 0 ? floatval($activity['radius']) : 500.0;
    }

    private function normalizeActivityRadius($radius) {
        return !empty($radius) ? intval($radius) : 500;
    }

    private function normalizeActivityHours($hours) {
        return $hours !== null && $hours !== '' ? intval($hours) : 3;
    }

    private function nullableActivityValue($value) {
        return $value !== null && $value !== '' ? $value : null;
    }

    private function ensureDefaultEvaluationQuestions($activity_id) {
        if (!$activity_id) return;
        try {
            $this->pdo->exec("UPDATE evaluation_questions SET question_text = '2.1 เอกสาร' WHERE question_text LIKE '%กโกอ%'");
        } catch (Exception $e) {}
        $stmt_check = $this->pdo->prepare("SELECT COUNT(*) FROM evaluation_questions WHERE activity_id = ?");
        $stmt_check->execute([$activity_id]);
        if ($stmt_check->fetchColumn() == 0) {
            $stmt_defaults = $this->pdo->query("SELECT category, question_text, order_num FROM evaluation_defaults WHERE is_active = 1 ORDER BY order_num ASC, id ASC");
            $def_questions = $stmt_defaults ? $stmt_defaults->fetchAll(PDO::FETCH_ASSOC) : [];
            if (empty($def_questions)) {
                $stmt_def = $this->pdo->query("SELECT category, question_text, order_num FROM evaluation_questions WHERE activity_id = (SELECT activity_id FROM evaluation_questions GROUP BY activity_id ORDER BY activity_id DESC LIMIT 1) ORDER BY order_num ASC, id ASC");
                $def_questions = $stmt_def ? $stmt_def->fetchAll(PDO::FETCH_ASSOC) : [];
            }
            if (!empty($def_questions)) {
                $stmt_ins_q = $this->pdo->prepare("INSERT INTO evaluation_questions (activity_id, category, question_text, order_num) VALUES (?, ?, ?, ?)");
                foreach ($def_questions as $dq) {
                    $stmt_ins_q->execute([$activity_id, $dq['category'], $dq['question_text'], $dq['order_num']]);
                }
            }
        }
    }
    public function getDefaultQuestions($requestData) {
        try {
            header("Cache-Control: no-store, no-cache, must-revalidate");
            $stmtAll = $this->pdo->query("SELECT * FROM evaluation_defaults ORDER BY order_num ASC, id ASC");
            $allRows = $stmtAll ? $stmtAll->fetchAll(PDO::FETCH_ASSOC) : [];

            $templates = [];
            $activeKey = null;
            foreach ($allRows as $r) {
                $tKey = !empty($r['template_key']) ? $r['template_key'] : 'standard_13';
                $tName = !empty($r['template_name']) ? $r['template_name'] : 'แม่แบบที่ 1: โครงการ/กิจกรรมทั่วไป (13 ข้อ)';
                if (!isset($templates[$tKey])) {
                    $templates[$tKey] = [
                        'template_key' => $tKey,
                        'template_name' => $tName,
                        'is_active' => (int)($r['is_active'] ?? 0) === 1 ? 1 : 0,
                        'questions' => []
                    ];
                }
                if ((int)($r['is_active'] ?? 0) === 1) {
                    $templates[$tKey]['is_active'] = 1;
                    $activeKey = $tKey;
                }
                $templates[$tKey]['questions'][] = [
                    'cat' => $r['category'],
                    'text' => $r['question_text']
                ];
            }

            // Sort questions inside each template by order_num already if we sort or keep order
            $reqKey = trim($requestData['template_key'] ?? '');
            if ($reqKey !== '' && isset($templates[$reqKey])) {
                $defaults = $templates[$reqKey]['questions'];
                $selectedKey = $reqKey;
            } elseif ($activeKey && isset($templates[$activeKey])) {
                $defaults = $templates[$activeKey]['questions'];
                $selectedKey = $activeKey;
            } elseif (!empty($templates)) {
                $firstTpl = reset($templates);
                $defaults = $firstTpl['questions'];
                $selectedKey = $firstTpl['template_key'];
            } else {
                $defaults = [];
                $selectedKey = '';
            }

            echo json_encode([
                "success" => true,
                "data" => $defaults,
                "selected_template_key" => $selectedKey,
                "active_template_key" => $activeKey ?: $selectedKey,
                "templates" => array_values($templates)
            ]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    public function getActivityQuestions($requestData) {
        if (!headers_sent()) {
            header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
            header("Pragma: no-cache");
        }
        $activity_id = $requestData['activity_id'] ?? '';
        if (!$activity_id) {
            echo json_encode(["success" => false, "message" => "Missing activity ID"]);
            return;
        }

        $this->ensureDefaultEvaluationQuestions($activity_id);
        $stmt = $this->pdo->prepare("SELECT * FROM evaluation_questions WHERE activity_id = ? ORDER BY order_num ASC, id ASC");
        $stmt->execute([$activity_id]);
        $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($questions as &$q) {
            if (isset($q['question_text']) && strpos($q['question_text'], 'กโกอ') !== false) {
                $q['question_text'] = '2.1 เอกสาร';
            }
        }
        unset($q);
        
        echo json_encode(["success" => true, "data" => $questions]);
    }

    private function normalizeActivityDateValue($value, ?string $fallback = null): ?string {
        $val = trim((string)($value ?? ''));
        if ($val === '' || $val === '0000-00-00') {
            return $fallback;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $val, $m)) {
            $year = (int)$m[3];
            if ($year > 2400) {
                $year -= 543;
            }
            $val = sprintf('%04d-%02d-%02d', $year, (int)$m[2], (int)$m[1]);
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $val);
        if ($dt && $dt->format('Y-m-d') === $val) {
            return $val;
        }
        return $fallback;
    }

    private function normalizeActivityDateTimeValue($value): ?string {
        $val = trim(str_replace('T', ' ', (string)($value ?? '')));
        if ($val === '' || str_starts_with($val, '0000-00-00')) {
            return null;
        }
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $fmt) {
            $dt = DateTimeImmutable::createFromFormat($fmt, $val);
            if ($dt) {
                return $dt->format('Y-m-d H:i:s');
            }
        }
        return null;
    }

    private function safeBroadcastActivityOpen(string $title): void {
        try {
            $helperPath = dirname(__DIR__, 2) . '/includes/OneSignalHelper.php';
            if (is_file($helperPath)) {
                require_once $helperPath;
                if (class_exists('OneSignalHelper')) {
                    $pusher = new OneSignalHelper();
                    $pusher->sendToAll("📢 กิจกรรมใหม่: " . $title, "เปิดให้เข้าร่วม/ลงทะเบียนแล้ววันนี้ รีบกดเข้ามาดูเลย!");
                }
            }
        } catch (\Throwable $e) {
            error_log('OneSignal notify error in editActivity: ' . $e->getMessage());
        }
    }

    public function editActivity($requestData) {
        $this->requireAdmin();
        $this->ensureAllowExternalColumn();
        // ACTION: editActivity
        $id = $requestData['id'] ?? '';
        $title = trim((string)($requestData['title'] ?? ''));
        if ($title === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อกิจกรรม"]);
            return;
        }
        $date = $this->normalizeActivityDateValue($requestData['date'] ?? null, date('Y-m-d')) ?? date('Y-m-d');
        $end_date = $this->normalizeActivityDateValue($requestData['end_date'] ?? null, null);
        if ($end_date === $date || empty($end_date)) {
            $end_date = null;
        }
        $location = trim((string)($requestData['location'] ?? ''));
        $hours = $this->normalizeActivityHours($requestData['hours'] ?? null);
        $points = normalize_activity_points($requestData['points'] ?? null);
        $rawStatus = trim((string)($requestData['status'] ?? 'open'));
        $status = in_array($rawStatus, ['open', 'closed'], true) ? $rawStatus : 'open';
        $reg_enabled = isset($requestData['reg_enabled']) ? intval($requestData['reg_enabled']) : 0;
        $maxPartRaw = trim((string)($requestData['max_participants'] ?? ''));
        $max_participants = ($maxPartRaw !== '' && is_numeric($maxPartRaw) && (int)$maxPartRaw > 0) ? (int)$maxPartRaw : null;

        $open_time = $this->normalizeActivityDateTimeValue($requestData['open_time'] ?? null);
        $close_time = $this->normalizeActivityDateTimeValue($requestData['close_time'] ?? null);
        $conditions = $this->nullableActivityValue($requestData['conditions'] ?? null);
        $remark = $this->nullableActivityValue($requestData['remark'] ?? null);
        $target_majors_raw = $requestData['target_majors'] ?? null;
        if (is_array($target_majors_raw)) {
            $target_majors_raw = implode(',', array_filter(array_map('trim', $target_majors_raw)));
        }
        $target_majors = $this->nullableActivityValue($target_majors_raw);
        if (array_key_exists('allow_external', $requestData) && $requestData['allow_external'] !== '') {
            $allow_external = ((int)$requestData['allow_external'] === 1) ? 1 : 0;
        } else {
            $allow_external = ($target_majors !== null && (mb_stripos($target_majors, 'บุคคลภายนอก', 0, 'UTF-8') !== false || mb_stripos($target_majors, 'ต่างคณะ', 0, 'UTF-8') !== false)) ? 1 : 0;
        }
        if ($allow_external === 0 && $target_majors !== null) {
            $filteredMajors = array_values(array_filter(array_map('trim', explode(',', $target_majors)), static function ($m) {
                return $m !== '' && $m !== 'ต่างคณะ/บุคคลภายนอก' && $m !== 'บุคคลภายนอก';
            }));
            $target_majors = !empty($filteredMajors) ? implode(',', $filteredMajors) : null;
        }
        $latRaw = trim((string)($requestData['lat'] ?? ''));
        $lngRaw = trim((string)($requestData['lng'] ?? ''));
        $lat = ($latRaw !== '' && is_numeric($latRaw)) ? $latRaw : null;
        $lng = ($lngRaw !== '' && is_numeric($lngRaw)) ? $lngRaw : null;
        if ($lat === null || $lng === null) {
            $lat = null;
            $lng = null;
        }
        $radius = $this->normalizeActivityRadius($requestData['radius'] ?? null);
        $eval_enabled = isset($requestData['eval_enabled']) ? intval($requestData['eval_enabled']) : 1;

        try {
            $this->pdo->beginTransaction();
            $exists = false;
            $old_status = null;
            if (!empty($id)) {
                $stmt = $this->pdo->prepare("SELECT status FROM activities WHERE id = ?");
                $stmt->execute([$id]);
                $old_status = $stmt->fetchColumn();
                $exists = $old_status !== false;
            }

            if ($exists) {
                $stmt = $this->pdo->prepare("UPDATE activities SET title=?, date=?, end_date=?, location=?, hours=?, points=?, status=?, max_participants=?, reg_enabled=?, allow_external=?, eval_enabled=?, open_time=?, close_time=?, conditions=?, remark=?, target_majors=?, lat=?, lng=?, radius=?, is_history=0 WHERE id=?");
                $stmt->execute([$title, $date, $end_date, $location, $hours, $points, $status, $max_participants, $reg_enabled, $allow_external, $eval_enabled, $open_time, $close_time, $conditions, $remark, $target_majors, $lat, $lng, $radius, $id]);
                $activity_id = $id;

                if ($old_status !== 'open' && $status === 'open') {
                    $this->safeBroadcastActivityOpen($title);
                }
            } else {
                $stmt = $this->pdo->prepare("INSERT INTO activities (title, date, end_date, location, hours, points, status, max_participants, reg_enabled, allow_external, eval_enabled, open_time, close_time, conditions, remark, target_majors, lat, lng, radius, is_history) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0)");
                $stmt->execute([$title, $date, $end_date, $location, $hours, $points, $status, $max_participants, $reg_enabled, $allow_external, $eval_enabled, $open_time, $close_time, $conditions, $remark, $target_majors, $lat, $lng, $radius]);
                $activity_id = $this->pdo->lastInsertId();

                if ($status === 'open') {
                    $this->safeBroadcastActivityOpen($title);
                }
            }

            // Handle Dynamic Questions (skip blank text entries; never wipe existing questions on accidental empty payload)
            $savedQuestionCount = null;
            if (isset($requestData['questions']) && $requestData['questions'] !== '' && $requestData['questions'] !== null) {
                $questions = is_array($requestData['questions']) ? $requestData['questions'] : json_decode((string)$requestData['questions'], true);
                if (is_array($questions)) {
                    $validQuestions = [];
                    foreach ($questions as $q) {
                        if (!is_array($q)) {
                            continue;
                        }
                        $txt = trim((string)($q['text'] ?? $q['question_text'] ?? ''));
                        if ($txt !== '') {
                            $cat = trim((string)($q['category'] ?? $q['cat'] ?? ''));
                            $validQuestions[] = [
                                'category' => $cat !== '' ? $cat : 'ทั่วไป',
                                'text' => $txt,
                            ];
                        }
                    }

                    $allowEmptyReplace = !empty($requestData['allow_empty_questions']) && (string)$requestData['allow_empty_questions'] === '1';
                    if (!empty($validQuestions) || $allowEmptyReplace) {
                        $stmt_ex = $this->pdo->prepare("SELECT id FROM evaluation_questions WHERE activity_id = ? ORDER BY order_num ASC, id ASC");
                        $stmt_ex->execute([$activity_id]);
                        $existing = array_map('intval', $stmt_ex->fetchAll(PDO::FETCH_COLUMN));

                        $stmt_upd = $this->pdo->prepare("UPDATE evaluation_questions SET category = ?, question_text = ?, order_num = ? WHERE id = ?");
                        $stmt_ins = $this->pdo->prepare("INSERT INTO evaluation_questions (activity_id, category, question_text, order_num) VALUES (?, ?, ?, ?)");

                        $kept_ids = [];
                        foreach ($validQuestions as $index => $q) {
                            $order = $index + 1;
                            if (isset($existing[$index])) {
                                $q_id = (int)$existing[$index];
                                $stmt_upd->execute([$q['category'], $q['text'], $order, $q_id]);
                                $kept_ids[] = $q_id;
                            } else {
                                $stmt_ins->execute([$activity_id, $q['category'], $q['text'], $order]);
                                $kept_ids[] = (int)$this->pdo->lastInsertId();
                            }
                        }

                        if (!empty($existing)) {
                            $ids_to_delete = array_values(array_diff($existing, $kept_ids));
                            if (!empty($ids_to_delete)) {
                                $inQuery = implode(',', array_fill(0, count($ids_to_delete), '?'));
                                $stmt_del = $this->pdo->prepare("DELETE FROM evaluation_questions WHERE id IN ($inQuery)");
                                $stmt_del->execute($ids_to_delete);
                            }
                        }
                        $savedQuestionCount = count($validQuestions);
                    }
                }
            }

            // ถ้าเปิดการประเมิน (eval_enabled == 1) แต่ยังไม่มีคำถามประเมินในฐานข้อมูลสำหรับกิจกรรมนี้ ให้ใส่คำถามมาตรฐานให้อัตโนมัติ ไม่ว่าจะตั้งค่าเวลาเปิด-ปิดรับประเมินหรือไม่ก็ตาม
            if ($eval_enabled == 1) {
                $this->ensureDefaultEvaluationQuestions($activity_id);
            }

            if ($savedQuestionCount === null) {
                $stmtCntQ = $this->pdo->prepare("SELECT COUNT(*) FROM evaluation_questions WHERE activity_id = ?");
                $stmtCntQ->execute([$activity_id]);
                $savedQuestionCount = (int)$stmtCntQ->fetchColumn();
            }

            $this->pdo->commit();
            if (function_exists('syncOpenActivitiesToCloud')) {
                syncOpenActivitiesToCloud($this->pdo, true);
            }
            echo json_encode(["success" => true, "id" => $activity_id, "question_count" => $savedQuestionCount]);
        } catch (\Throwable $e) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            error_log('Error in editActivity: ' . $e->getMessage());
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูลกิจกรรม: " . $e->getMessage()]);
        }
        return;
    }

    public function deleteActivity($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? null;
        if (!$id) {
            echo json_encode(["success" => false, "message" => "ไม่ระบุกิจกรรม"]);
            return;
        }

        // Soft delete
        $stmt = $this->pdo->prepare("UPDATE activities SET is_deleted = 1 WHERE id = ?");
        $stmt->execute([$id]);
        if (function_exists('syncOpenActivitiesToCloud')) {
            syncOpenActivitiesToCloud($this->pdo, true);
        }
        
        echo json_encode(["success" => true]);
        return;
    }

    public function getDeletedActivities($requestData) {
        $this->requireAdmin();
        $stmt = $this->pdo->prepare("SELECT a.*, COUNT(c.id) as participant_count FROM activities a LEFT JOIN checkins c ON a.id = c.activity_id WHERE a.is_deleted = 1 GROUP BY a.id ORDER BY a.date DESC, a.id DESC");
        $stmt->execute();
        echo json_encode(["success" => true, "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        return;
    }

    public function restoreActivity($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? null;
        if (!$id) {
            echo json_encode(["success" => false, "message" => "ไม่ระบุกิจกรรม"]);
            return;
        }

        $stmt = $this->pdo->prepare("UPDATE activities SET is_deleted = 0 WHERE id = ?");
        $stmt->execute([$id]);
        if (function_exists('syncOpenActivitiesToCloud')) {
            syncOpenActivitiesToCloud($this->pdo, true);
        }
        
        echo json_encode(["success" => true, "message" => "กู้คืนกิจกรรมเรียบร้อยแล้ว"]);
        return;
    }

    public function permanentDeleteActivity($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? null;
        if (!$id) {
            echo json_encode(["success" => false, "message" => "ไม่ระบุกิจกรรม"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("DELETE FROM activities WHERE id = ? AND is_deleted = 1");
            $stmt->execute([$id]);
            echo json_encode(["success" => true, "message" => "ลบกิจกรรมถาวรเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }

    public function emptyTrash($requestData) {
        $this->requireAdmin();
        try {
            $stmt = $this->pdo->prepare("DELETE FROM activities WHERE is_deleted = 1");
            $stmt->execute();
            echo json_encode(["success" => true, "message" => "ล้างถังขยะเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
        return;
    }

    public function deleteAllActivities($requestData) {
        $this->requireAdmin();
        // ACTION: deleteAllActivities
        // Soft delete current activities
                $this->pdo->exec("UPDATE activities SET is_deleted = 1 WHERE is_history = 0 AND is_deleted = 0");
                if (function_exists('syncOpenActivitiesToCloud')) {
                    syncOpenActivitiesToCloud($this->pdo, true);
                }
                
                echo json_encode(["success" => true]);
                return;
    }

    public function toggleActivity($requestData) {
        $this->requireAdmin();
        // ACTION: toggleActivity
        $id = $requestData['id'] ?? '';
        $status = $requestData['status'] ?? 'closed';
        if ($status === 'open') {
            // When manually opening an activity, ensure empty or past date / expired close_time does not immediately trigger auto-close,
            // and adjust future open_time so checkin is not blocked
            $stmt = $this->pdo->prepare("UPDATE activities SET 
                status = 'open',
                is_history = 0,
                date = CASE WHEN (date IS NULL OR date = '' OR date = '0000-00-00' OR COALESCE(NULLIF(NULLIF(end_date, ''), '0000-00-00'), date) < CURDATE()) THEN CURDATE() ELSE date END,
                open_time = CASE WHEN (open_time IS NOT NULL AND open_time > NOW()) THEN NOW() ELSE open_time END,
                close_time = CASE WHEN (close_time IS NOT NULL AND close_time > '2000-01-01 00:00:00' AND close_time <= NOW()) THEN NULL ELSE close_time END
                WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            $stmt = $this->pdo->prepare("UPDATE activities SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
        }
        if (function_exists('syncOpenActivitiesToCloud')) {
            syncOpenActivitiesToCloud($this->pdo, true);
        }
        echo json_encode(["success" => true]);
        return;
    }

    public function submitEvaluation($requestData) {
        $this->ensureAllowExternalColumn();
        // ACTION: submitEvaluation
        $activity_id = $requestData['activity_id'] ?? '';
                $student_id = trim((string)($requestData['student_id'] ?? ($_SESSION['student_id'] ?? '')));
                $suggestion = $requestData['suggestion'] ?? '';
        
        if (!$activity_id || !$student_id) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบถ้วน"]);
            return;
        }

        $stmtAct = $this->pdo->prepare("SELECT id, open_time, close_time, status, is_deleted, max_participants, lat, lng, radius, target_majors, allow_external FROM activities WHERE id = ?");
        $stmtAct->execute([$activity_id]);
        $activity = $stmtAct->fetch(PDO::FETCH_ASSOC);

        if (!$activity || !empty($activity['is_deleted'])) {
            echo json_encode(["success" => false, "message" => "ไม่พบกิจกรรมที่ต้องการทำแบบประเมิน"]);
            return;
        }

        $alreadyCheckedIn = $this->hasCheckin($activity_id, $student_id);
        $current_time = $this->resolveEffectiveCheckinTimestamp($requestData);
        $is_trusted_bypass = $this->trustedInternalBypass || !empty($_SESSION['admin_logged_in']);

        if (!$alreadyCheckedIn) {
            $windowOrGpsError = $this->validateCheckinWindowAndGps($activity, $requestData, $current_time);
            if ($windowOrGpsError !== null) {
                echo json_encode($windowOrGpsError);
                return;
            }
            if (!empty($activity['max_participants'])) {
                $stmtCount = $this->pdo->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id = ?");
                $stmtCount->execute([$activity_id]);
                $current_participants = (int)$stmtCount->fetchColumn();

                if ($current_participants >= (int)$activity['max_participants']) {
                    echo json_encode(["success" => false, "message" => "จำนวนผู้เข้าร่วมเต็มแล้ว (จำกัดที่ " . $activity['max_participants'] . " คน)"]);
                    return;
                }
            }
        } else {
            if (!empty($activity['status']) && $activity['status'] === 'closed' && !$this->trustedInternalBypass) {
                echo json_encode(["success" => false, "message" => "กิจกรรมนี้ปิดรับทำแบบประเมินแล้ว"]);
                return;
            }
            if ($this->isValidActivityTimestamp($activity['open_time'] ?? null) && strtotime($activity['open_time']) > $current_time) {
                echo json_encode(["success" => false, "message" => "กิจกรรมนี้ยังไม่ถึงเวลาเปิดให้ทำแบบประเมิน"]);
                return;
            }
            if ($this->isValidActivityTimestamp($activity['close_time'] ?? null) && strtotime($activity['close_time']) < $current_time) {
                echo json_encode(["success" => false, "message" => "กิจกรรมนี้หมดเวลาทำแบบประเมินแล้ว"]);
                return;
            }
        }

        // ดึงข้อมูลนักศึกษาเพื่อตรวจสอบสิทธิ์และบันทึกข้อมูลเช็คอินให้ครบถ้วน
        $stmtStu = $this->pdo->prepare("SELECT student_id, first_name, last_name, major, faculty, cid, program_type, pdpa_accepted FROM students WHERE student_id = ?");
        $stmtStu->execute([$student_id]);
        $stuRow = $stmtStu->fetch(PDO::FETCH_ASSOC);

        if (!$alreadyCheckedIn && !$stuRow && !$is_trusted_bypass) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลผู้ลงทะเบียนในระบบ กรุณายืนยันตัวตนหรือลงทะเบียนก่อนทำแบบประเมิน"]);
            return;
        }

        $allowExternal = $this->isActivityAllowExternal($activity);
        $stuMajorForCheck = trim((string)($stuRow['major'] ?? $_SESSION['student_major'] ?? $requestData['student_major'] ?? ''));
        $isWalkinStudent = $stuRow
            ? $this->isExternalStudentRecord($stuRow)
            : (stripos($student_id, 'EXT-') === 0 || stripos($student_id, 'WALKIN-') === 0 || $stuMajorForCheck === 'บุคคลภายนอก');
        if (!$alreadyCheckedIn && !$is_trusted_bypass && $isWalkinStudent && !$allowExternal) {
            echo json_encode(["success" => false, "message" => "ขออภัย กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก"]);
            return;
        }
        if (!$alreadyCheckedIn && !$is_trusted_bypass && !($isWalkinStudent && $allowExternal) && !$this->isStudentMajorAllowed($stuMajorForCheck, $activity['target_majors'] ?? '', $isWalkinStudent)) {
            echo json_encode(["success" => false, "message" => "กิจกรรมนี้เปิดรับเฉพาะสาขาวิชาที่กำหนดไว้เท่านั้น"]);
            return;
        }

                $answers = json_decode($requestData['answers'] ?? '', true);
                if (!is_array($answers) || empty($answers)) {
                    echo json_encode(["success" => false, "message" => "กรุณาตอบแบบประเมินให้ครบถ้วน"]);
                    return;
                }

                $this->ensureDefaultEvaluationQuestions($activity_id);
                $stmtQuestions = $this->pdo->prepare("SELECT id FROM evaluation_questions WHERE activity_id = ? ORDER BY order_num ASC, id ASC");
                $stmtQuestions->execute([$activity_id]);
                $validQuestionIds = array_map('intval', $stmtQuestions->fetchAll(PDO::FETCH_COLUMN));
                $validQuestionMap = array_flip($validQuestionIds);

                if (empty($validQuestionMap)) {
                    echo json_encode(["success" => false, "message" => "ไม่พบคำถามแบบประเมินสำหรับกิจกรรมนี้"]);
                    return;
                }

                $normalizedAnswers = [];
                $answeredQuestionMap = [];
                $validQuestionIdList = array_values($validQuestionIds);
                $index = 0;
                foreach ($answers as $ans) {
                    $questionId = isset($ans['question_id']) ? (int)$ans['question_id'] : 0;
                    $score = isset($ans['score']) ? (int)$ans['score'] : 0;

                    // ถ้า question_id จากหน้าเว็บไม่ตรงกับใน DB ให้แมปตามลำดับข้อ (index) อัตโนมัติ
                    if (!isset($validQuestionMap[$questionId]) && isset($validQuestionIdList[$index])) {
                        $questionId = (int)$validQuestionIdList[$index];
                    }

                    if (!isset($validQuestionMap[$questionId]) || $score < 1 || $score > 5 || isset($answeredQuestionMap[$questionId])) {
                        echo json_encode(["success" => false, "message" => "ข้อมูลคำตอบไม่ถูกต้อง กรุณาโหลดหน้าใหม่แล้วประเมินอีกครั้ง"]);
                        return;
                    }

                    $answeredQuestionMap[$questionId] = true;
                    $normalizedAnswers[] = [
                        'question_id' => $questionId,
                        'score' => $score,
                    ];
                    $index++;
                }

                if (count($answeredQuestionMap) !== count($validQuestionMap)) {
                    echo json_encode(["success" => false, "message" => "กรุณาตอบแบบประเมินให้ครบถ้วน"]);
                    return;
                }

                // --- Fail-Fast Duplicate Check (Reduces DB Load) ---
                $stmtCheckDuplicate = $this->pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE activity_id = ? AND student_id = ?");
                $stmtCheckDuplicate->execute([$activity_id, $student_id]);
                if ($stmtCheckDuplicate->fetchColumn() > 0) {
                    echo json_encode(["success" => false, "message" => "คุณได้ทำแบบประเมินสำหรับกิจกรรมนี้ไปแล้ว"]);
                    return;
                }
                // ---------------------------------------------------

                // เตรียมข้อมูลนักศึกษาจาก $stuRow ที่ดึงไว้แล้วสำหรับบันทึกเช็คอินให้ครบถ้วน

                $stuFullName = null;
                $stuCid = null;
                $stuMajor = null;
                $stuProgramType = $requestData['program_type'] ?? null;
                $stuPdpa = (!empty($requestData['pdpa_consent']) && $requestData['pdpa_consent'] === '1') ? 1 : 0;

                if ($stuRow) {
                    $fullName = trim(($stuRow['first_name'] ?? '') . ' ' . ($stuRow['last_name'] ?? ''));
                    $stuFullName = $fullName !== '' ? $fullName : ("นักศึกษารหัส " . $student_id);
                    $stuCid = $stuRow['cid'] ?? null;
                    $rawStuMajor = trim((string)($stuRow['major'] ?? ''));
                    if ($rawStuMajor !== '' && $rawStuMajor !== 'ไม่ระบุ') {
                        $stuMajor = normalize_student_major($rawStuMajor);
                    }
                    if (!$stuProgramType && !empty($stuRow['program_type'])) {
                        $stuProgramType = $stuRow['program_type'];
                    }
                    if (!empty($stuRow['pdpa_accepted'])) {
                        $stuPdpa = 1;
                    }
                    if ($stuPdpa === 1) {
                        try {
                            $this->pdo->prepare("UPDATE students SET pdpa_accepted = 1, pdpa_accepted_at = COALESCE(pdpa_accepted_at, NOW()) WHERE student_id = ?")->execute([$student_id]);
                        } catch (\Throwable $thPdpa) {}
                    }
                }
                if (!$stuMajor) {
                    $reqMajor = trim((string)($_SESSION['student_major'] ?? $requestData['student_major'] ?? ''));
                    $stuMajor = ($reqMajor !== '' && $reqMajor !== 'ไม่ระบุ') ? normalize_student_major($reqMajor) : 'ไม่ระบุ';
                }

                $transactionStarted = false;
                try {
                    $this->pdo->beginTransaction();
                    $transactionStarted = true;
                    $stmt = $this->pdo->prepare("INSERT INTO evaluations (activity_id, student_id, suggestion) VALUES (?, ?, ?)");
                    $stmt->execute([$activity_id, $student_id, $suggestion]);
                    $eval_id = $this->pdo->lastInsertId();
        
                    $stmt_ans = $this->pdo->prepare("INSERT INTO evaluation_answers (evaluation_id, question_id, score) VALUES (?, ?, ?)");
                    foreach ($normalizedAnswers as $ans) {
                        $stmt_ans->execute([$eval_id, $ans['question_id'], $ans['score']]);
                    }
        
                    // อัปเดตหรือบันทึกข้อมูลเช็กชื่อใน checkins ให้ครบถ้วนและเป็นเวลาปัจจุบัน (NOW())
                    if ($this->hasCheckin($activity_id, $student_id)) {
                        $stmt_chk = $this->pdo->prepare("
                            UPDATE checkins
                            SET checkin_time = NOW(),
                                student_name = COALESCE(NULLIF(student_name, ''), ?),
                                student_cid = COALESCE(NULLIF(student_cid, ''), ?),
                                student_major = CASE WHEN student_major IS NULL OR student_major = '' OR student_major = 'ไม่ระบุ' THEN ? ELSE student_major END,
                                program_type = COALESCE(NULLIF(program_type, ''), ?),
                                pdpa_accepted = GREATEST(COALESCE(pdpa_accepted, 0), ?)
                            WHERE activity_id = ? AND student_id = ?
                        ");
                        $stmt_chk->execute([$stuFullName, $stuCid, $stuMajor, $stuProgramType, $stuPdpa, $activity_id, $student_id]);
                    } else {
                        $stmt_chk = $this->pdo->prepare("
                            INSERT INTO checkins (activity_id, student_id, student_name, student_cid, student_major, checkin_time, program_type, pdpa_accepted) 
                            VALUES (?, ?, ?, ?, ?, NOW(), ?, ?)
                        ");
                        $stmt_chk->execute([$activity_id, $student_id, $stuFullName, $stuCid, $stuMajor, $stuProgramType, $stuPdpa]);
                    }

                    $this->pdo->commit();
                    if (function_exists('syncOpenActivitiesToCloud')) {
                        syncOpenActivitiesToCloud($this->pdo, true);
                    }
                    echo json_encode(["success" => true]);
                } catch (PDOException $e) {
                    if ($transactionStarted) {
                        $this->pdo->rollBack();
                    }
                    if (isset($e->errorInfo) && $e->errorInfo[1] == 1062) {
                        echo json_encode(["success" => false, "message" => "คุณได้ทำแบบประเมินสำหรับกิจกรรมนี้ไปแล้ว"]);
                    } else {
                        echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการตรวจสอบสิทธิ์การประเมิน กรุณาลองใหม่อีกครั้ง"]);
                    }
                }
                return;
    }

    public function getHistoryActivities($requestData) {
        // ACTION: getHistoryActivities
        $stmt = $this->pdo->prepare("SELECT a.*, COUNT(c.id) as participant_count FROM activities a LEFT JOIN checkins c ON a.id = c.activity_id WHERE a.is_deleted = 0 AND (COALESCE(a.is_history, 0) = 1 OR c.id IS NOT NULL) GROUP BY a.id ORDER BY a.date DESC, a.id DESC");
        $stmt->execute();
        $activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Fetch major counts for all checkins
        $stmtCounts = $this->pdo->prepare("
            SELECT ch.activity_id, COALESCE(NULLIF(ch.student_major, ''), s.major) as major, COUNT(*) as cnt
            FROM checkins ch
            LEFT JOIN students s ON ch.student_id = s.student_id
            GROUP BY ch.activity_id, COALESCE(NULLIF(ch.student_major, ''), s.major)
        ");
        $stmtCounts->execute();
        $majorCounts = $stmtCounts->fetchAll(PDO::FETCH_ASSOC);
        
        $breakdown = [];
        foreach ($majorCounts as $row) {
            $actId = $row['activity_id'];
            $rawMajor = trim((string)$row['major']);
            $major = ($rawMajor !== '' && $rawMajor !== 'ไม่ระบุ')
                ? normalize_student_major($rawMajor)
                : 'ไม่ระบุ';
            if ($major === '') {
                $major = 'ไม่ระบุ';
            }

            if (!isset($breakdown[$actId])) {
                $breakdown[$actId] = [];
            }
            if (!isset($breakdown[$actId][$major])) {
                $breakdown[$actId][$major] = 0;
            }
            $breakdown[$actId][$major] += (int)$row['cnt'];
        }

        foreach($activities as &$act) {
            $act['rawDate'] = $act['date'];
            $act['rawEndDate'] = $act['end_date'] ?? null;
            if($act['date']) {
                $act['date'] = date('d/m/Y', strtotime($act['date']));
            }
            if(!empty($act['end_date']) && $act['end_date'] !== '0000-00-00') {
                $act['formatted_end_date'] = date('d/m/Y', strtotime($act['end_date']));
            } else {
                $act['formatted_end_date'] = null;
            }
            $act['major_breakdown'] = $breakdown[$act['id']] ?? [];
        }
        echo json_encode(["success" => true, "data" => $activities]);
        return;
    }

    public function uploadHistoryExcel($requestData) {
        $this->requireAdmin();
        // ACTION: uploadHistoryExcel
        if (!isset($_FILES['excelFile'])) {
                    echo json_encode(["success" => false, "message" => "ไม่พบไฟล์ที่อัปโหลด"]);
                    return;
                }
                
                $file = $_FILES['excelFile']['tmp_name'];
                if (!is_uploaded_file($file)) {
                    echo json_encode(["success" => false, "message" => "อัปโหลดไฟล์ล้มเหลว"]);
                    return;
                }
        
                $filename = $_FILES['excelFile']['name'];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        
                if (!in_array($ext, ['xlsx', 'xlsm'], true)) {
                    echo json_encode(["success" => false, "message" => "รองรับเฉพาะไฟล์ Excel (.xlsx, .xls, .xlsm) เท่านั้น"]);
                    return;
                }

                $lines = $this->readAttendanceImportRows($file, $ext);
                if ($lines === false) {
                    $message = "ไม่สามารถอ่านไฟล์ Excel ได้";
                    if (class_exists('\Shuchkin\SimpleXLSX')) {
                        $parseError = \Shuchkin\SimpleXLSX::parseError();
                        if ($parseError) {
                            $message .= ": " . $parseError;
                        }
                    }
                    echo json_encode(["success" => false, "message" => $message]);
                    return;
                }
        
                $dataRows = $this->prepareAttendanceImportRows($lines);
                if ($dataRows === null) {
                    echo json_encode(["success" => false, "message" => "ไฟล์ไม่มีข้อมูล"]);
                    return;
                }
        
                $successCount = 0;
                
                foreach ($dataRows as $data) {
                    if (empty($data) || count($data) === 0) continue;

                    $row = $this->prepareAttendanceImportRow($data);
                    $timestamp = $row['timestamp'];
                    $eventName = $row['event_name'];
                    $studentId = $row['student_id'];
                    $citizenId = $row['citizen_id'];
                    $name = $row['name'];
                    $major = $row['major'];
        
                    if (!$eventName || !$studentId) continue;
        
                    // 1. Get or Create Activity
                    $activityId = $this->findOrCreateHistoryActivity($eventName, $timestamp);
        
                    // 2. Auto-Create Student if missing
                    $this->findOrCreateAttendanceStudent($studentId, $citizenId, trim($name), $major);
        
                    // 3. Insert Checkin
                    $checkinTime = $this->parseAttendanceTimestamp($timestamp);
        
                    try {
                        $stmt = $this->pdo->prepare("INSERT INTO checkins (activity_id, student_id, checkin_time) VALUES (?, ?, ?)");
                        $stmt->execute([$activityId, $studentId, $checkinTime]);
                        $successCount++;
                    } catch (PDOException $e) {
                        // Ignore duplicates
                    }
                }
        
                echo json_encode(["success" => true, "message" => "นำเข้าสำเร็จ $successCount รายการ!"]);
                return;
    }

    public function deleteAllHistoryActivities($requestData) {
        $this->requireAdmin();
        // Soft delete history activities
        $this->pdo->exec("UPDATE activities SET is_deleted = 1 WHERE is_history = 1 AND is_deleted = 0");
        
        echo json_encode(["success" => true]);
        return;
    }

    public function deleteEvaluationsByActivity($requestData) {
        $this->requireAdmin();
        $activity_id = $requestData['activity_id'] ?? null;
        if (!$activity_id) {
            echo json_encode(["success" => false, "message" => "ไม่ระบุกิจกรรม"]);
            return;
        }

        try {
            deleteActivityEvaluations($this->pdo, (int)$activity_id);
            echo json_encode(["success" => true, "message" => "ลบข้อมูลประเมินเรียบร้อยแล้ว"]);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Database error. Please try again."]);
        }
    }

    public function importEvaluationsExcel($requestData) {
        $this->requireAdmin();
        $fileName = $_FILES['excelFile']['name'];
        $tmpName = $_FILES['excelFile']['tmp_name'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        $rows = [];
        $parseError = '';

        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            require_once dirname(__DIR__, 2) . '/includes/SimpleXLSX.php';
            if ($xlsx = \Shuchkin\SimpleXLSX::parse($tmpName)) {
                $rows = $xlsx->rows();
            } else {
                $parseError = \Shuchkin\SimpleXLSX::parseError();
            }
        } else {
            $parseError = "รองรับเฉพาะไฟล์ Excel (.xlsx, .xlsm) เท่านั้น";
        }

        if (empty($rows)) {
            echo json_encode(["success" => false, "message" => "อ่านไฟล์ไม่สำเร็จ: " . $parseError]);
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $header = array_map(function($col) {
                return trim((string)$col);
            }, $rows[0]);

            $studentIdIdx = -1;
            $eventIdIdx = -1;
            $eventNameIdx = -1;
            $suggestionIdx = -1;
            $qCols = [];
            $targetActivityId = isset($requestData['activity_id']) ? (int)$requestData['activity_id'] : 0;

            foreach ($header as $i => $col) {
                $normCol = strtolower(preg_replace('/[^a-z0-9]+/i', '', $col));

                if (
                    in_array($normCol, ['studentid', 'studentcode', 'studentno', 'stdid'], true) ||
                    (strpos($normCol, 'student') !== false && strpos($normCol, 'id') !== false) ||
                    strpos($col, 'รหัสนักศึกษา') !== false
                ) {
                    $studentIdIdx = $i;
                }

                if (
                    in_array($normCol, ['eventid', 'activityid'], true) ||
                    (strpos($normCol, 'event') !== false && strpos($normCol, 'id') !== false) ||
                    (strpos($normCol, 'activity') !== false && strpos($normCol, 'id') !== false) ||
                    strpos($col, 'รหัสกิจกรรม') !== false
                ) {
                    $eventIdIdx = $i;
                }

                if (
                    in_array($normCol, ['eventname', 'activityname'], true) ||
                    (strpos($normCol, 'event') !== false && strpos($normCol, 'name') !== false) ||
                    (strpos($normCol, 'activity') !== false && strpos($normCol, 'name') !== false) ||
                    strpos($col, 'ชื่อกิจกรรม') !== false
                ) {
                    $eventNameIdx = $i;
                }

                if (
                    in_array($normCol, ['suggestion', 'suggestions', 'comment', 'comments', 'feedback'], true) ||
                    strpos($col, 'ข้อเสนอแนะ') !== false ||
                    strpos($col, 'เสนอแนะ') !== false
                ) {
                    $suggestionIdx = $i;
                }

                if (preg_match('/\d+\.\d+/', $col)) {
                    $qCols[$i] = $col;
                }
            }

            // Template order: Timestamp, Student ID, Event ID, Event Name, questions..., Suggestion.
            if ($studentIdIdx === -1 && count($header) > 1) {
                $studentIdIdx = 1;
            }
            if (!$targetActivityId && $eventIdIdx === -1 && count($header) > 2) {
                $eventIdIdx = 2;
            }
            if (!$targetActivityId && $eventNameIdx === -1 && count($header) > 3) {
                $eventNameIdx = 3;
            }

            $qCols = $this->resolveEvaluationScoreColumns($header, $qCols, $studentIdIdx, $eventIdIdx, $eventNameIdx, $suggestionIdx);

            if ($studentIdIdx === -1 || (!$targetActivityId && $eventIdIdx === -1 && $eventNameIdx === -1)) {
                $this->pdo->rollBack();
                echo json_encode(["success" => false, "message" => "ไม่พบคอลัมน์ Student ID หรือ Event ID"]);
                return;
            }

            $successCount = 0;

            for ($i = 1; $i < count($rows); $i++) {
                $row = $rows[$i];
                if (empty(array_filter($row, function($value) {
                    return trim((string)$value) !== '';
                }))) {
                    continue;
                }

                $student_id = trim((string)($row[$studentIdIdx] ?? ''));
                $activity_id = $targetActivityId;

                if (!$activity_id && $eventIdIdx !== -1) {
                    $activity_id = (int)($row[$eventIdIdx] ?? 0);
                }

                if (!$activity_id && $eventNameIdx !== -1) {
                    $eventName = trim((string)($row[$eventNameIdx] ?? ''));
                    if ($eventName !== '') {
                        $stmt = $this->pdo->prepare("SELECT id FROM activities WHERE TRIM(title) = ? AND is_deleted = 0 ORDER BY id DESC LIMIT 1");
                        $stmt->execute([$eventName]);
                        $activity_id = (int)$stmt->fetchColumn();
                        if (!$activity_id) {
                            $normEventName = preg_replace('/\s+/u', ' ', $eventName);
                            $stmtAllActs = $this->pdo->query("SELECT id, title FROM activities WHERE is_deleted = 0 ORDER BY id DESC");
                            if ($stmtAllActs) {
                                foreach ($stmtAllActs->fetchAll(PDO::FETCH_ASSOC) as $candAct) {
                                    $candNorm = preg_replace('/\s+/u', ' ', trim((string)$candAct['title']));
                                    if ($candNorm === $normEventName) {
                                        $activity_id = (int)$candAct['id'];
                                        break;
                                    }
                                }
                            }
                        }
                    }
                }

                if ($student_id === '' || !$activity_id) {
                    continue;
                }

                $stmt = $this->pdo->prepare("
                    SELECT e.id
                    FROM evaluations e
                    WHERE e.activity_id = ? AND e.student_id = ?
                    ORDER BY e.id DESC
                    LIMIT 1
                ");
                $stmt->execute([$activity_id, $student_id]);
                $existingEvalId = (int)$stmt->fetchColumn();

                ensureDefaultEvaluationQuestionsForReport($this->pdo, (int)$activity_id);
                $stmt = $this->pdo->prepare("SELECT id, question_text FROM evaluation_questions WHERE activity_id = ? ORDER BY order_num ASC, id ASC");
                $stmt->execute([$activity_id]);
                $existingQuestions = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);

                $suggestion = ($suggestionIdx !== -1 && isset($row[$suggestionIdx])) ? trim((string)$row[$suggestionIdx]) : '';
                $answersToInsert = [];
                $fallbackQuestionPosition = 0;
                foreach ($qCols as $colIdx => $qText) {
                    $currentQuestionPosition = $fallbackQuestionPosition++;
                    if (!isset($row[$colIdx])) {
                        continue;
                    }

                    $scoreText = trim((string)$row[$colIdx]);
                    if ($scoreText === '' || !is_numeric($scoreText)) {
                        continue;
                    }

                    $score = (int)$scoreText;
                    if ($score < 1 || $score > 5) {
                        continue;
                    }

                    $qId = $this->resolveEvaluationQuestionId($qText, $existingQuestions, $currentQuestionPosition);

                    if ($qId) {
                        $answersToInsert[] = [$qId, $score];
                    }
                }

                if (empty($answersToInsert)) {
                    continue;
                }
                
                try {
                    // Auto-create student if not exists to prevent foreign key errors
                    $this->findOrCreateAttendanceStudent($student_id, '', '', '');
                
                    if ($existingEvalId) {
                        $stmt = $this->pdo->prepare("UPDATE evaluations SET suggestion = ? WHERE id = ?");
                        $stmt->execute([$suggestion, $existingEvalId]);
                        $delStmt = $this->pdo->prepare("DELETE FROM evaluation_answers WHERE evaluation_id = ?");
                        $delStmt->execute([$existingEvalId]);
                        $eval_id = $existingEvalId;
                    } else {
                        $stmt = $this->pdo->prepare("INSERT INTO evaluations (activity_id, student_id, suggestion) VALUES (?, ?, ?)");
                        $stmt->execute([$activity_id, $student_id, $suggestion]);
                        $eval_id = $this->pdo->lastInsertId();
                    }

                    $ansStmt = $this->pdo->prepare("INSERT INTO evaluation_answers (evaluation_id, question_id, score) VALUES (?, ?, ?)");
                    foreach ($answersToInsert as $answer) {
                        $ansStmt->execute([$eval_id, $answer[0], $answer[1]]);
                    }

                    $successCount++;
                } catch (Exception $e) {
                    // Log error and continue to the next row instead of rolling back the entire file
                    error_log("Failed to insert evaluation for student {$student_id}: " . $e->getMessage());
                }
            }

            $this->pdo->commit();
            if ($successCount === 0) {
                echo json_encode(["success" => false, "message" => "ไม่พบรายการที่ตรงกับกิจกรรมในระบบ หรือยังไม่มีคะแนนประเมินที่ถูกต้อง (นำเข้า 0 รายการ) — กรุณาตรวจสอบคอลัมน์ Event ID / ชื่อกิจกรรม หรือเลือกนำเข้าจากปุ่มของกิจกรรมนั้นโดยตรง"]);
            } else {
                echo json_encode(["success" => true, "message" => "นำเข้าสำเร็จ {$successCount} รายการ"]);
            }
        } catch (Exception $e) {
            $this->pdo->rollBack();
            error_log($e->getMessage());
            echo json_encode(["success" => false, "message" => "Import failed. Please try again."]);
        }
    }

    private function resolveEvaluationScoreColumns($header, $detectedQuestionColumns, $studentIdIdx, $eventIdIdx, $eventNameIdx, $suggestionIdx) {
        if (!empty($detectedQuestionColumns)) {
            return $detectedQuestionColumns;
        }

        $metaIndexes = array_filter([$studentIdIdx, $eventIdIdx, $eventNameIdx], function($idx) {
            return is_int($idx) && $idx >= 0;
        });

        if (empty($metaIndexes)) {
            return [];
        }

        $start = max($metaIndexes) + 1;
        $end = ($suggestionIdx > $start) ? $suggestionIdx : count($header);
        $scoreColumns = [];

        for ($i = $start; $i < $end; $i++) {
            $label = trim((string)($header[$i] ?? ''));
            if ($label === '') {
                continue;
            }

            $normCol = strtolower(preg_replace('/[^a-z0-9]+/i', '', $label));
            if (in_array($normCol, ['timestamp', 'studentid', 'studentcode', 'studentno', 'stdid', 'eventid', 'activityid', 'eventname', 'activityname', 'suggestion', 'comments', 'feedback'], true)) {
                continue;
            }

            $scoreColumns[$i] = $label;
        }

        return $scoreColumns;
    }

    private function resolveEvaluationQuestionId($questionText, $existingQuestions, $fallbackQuestionPosition) {
        if (preg_match('/(\d+\.\d+)/', $questionText, $m)) {
            $questionNumber = $m[1];
            foreach ($existingQuestions as $id => $text) {
                if (strpos($text, $questionNumber) !== false) {
                    return $id;
                }
            }
        }

        foreach ($existingQuestions as $id => $text) {
            if (trim($text) === trim($questionText)) {
                return $id;
            }
        }

        $questionIds = array_keys($existingQuestions);
        return $questionIds[$fallbackQuestionPosition] ?? null;
    }

    public function getCheckinStatus($requestData) {
        $this->ensureAllowExternalColumn();
        $activity_id = $requestData['activity_id'] ?? '';
        $student_id = $requestData['student_id'] ?? '';

        $pdpa_consent = $requestData['pdpa_consent'] ?? '0';
        $walkin_pdpa = $requestData['walkin_pdpa'] ?? '0';
        if ($pdpa_consent == '1' || $walkin_pdpa == 'on') {
            $pdpa_consent = 1;
        } else {
            $pdpa_consent = 0;
        }

        
        if (!$activity_id || !$student_id) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไม่ครบถ้วน"]);
            return;
        }

        $stmt_act = $this->pdo->prepare("SELECT title, lat, lng, radius, status, open_time, close_time, target_majors, max_participants, allow_external FROM activities WHERE id = ?");
        $stmt_act->execute([$activity_id]);
        $activity = $stmt_act->fetch(PDO::FETCH_ASSOC);

        if (!$activity) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลกิจกรรม"]);
            return;
        }

        $allowExternal = $this->isActivityAllowExternal($activity);

        $current_time = time();
        $is_closed_by_time = false;
        $time_message = "";
        
        if (!empty($activity['open_time']) && strtotime($activity['open_time']) > $current_time) {
            $is_closed_by_time = true;
            $time_message = "กิจกรรมนี้ยังไม่ถึงเวลาเปิดให้เช็กชื่อ/ประเมิน (เปิดเวลา: " . date('d/m/Y H:i', strtotime($activity['open_time'])) . ")";
        }
        
        if (!empty($activity['close_time']) && strtotime($activity['close_time']) < $current_time) {
            $is_closed_by_time = true;
            $time_message = "กิจกรรมนี้เลยกำหนดเวลาปิดรับประเมินแล้ว (ปิดเวลา: " . date('d/m/Y H:i', strtotime($activity['close_time'])) . ")";
        }

        if ($activity['status'] === 'closed' || $is_closed_by_time) {
            echo json_encode([
                "success" => false, 
                "message" => $time_message ?: "กิจกรรมนี้ปิดรับสมัคร/เช็กชื่อแล้ว"
            ]);
            return;
        }

        $stmt_chk = $this->pdo->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id = ? AND student_id = ?");
        $stmt_chk->execute([$activity_id, $student_id]);
        $has_checked_in = $stmt_chk->fetchColumn() > 0;

        $stmt_eval = $this->pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE activity_id = ? AND student_id = ?");
        $stmt_eval->execute([$activity_id, $student_id]);
        $has_evaluated = $stmt_eval->fetchColumn() > 0;

        // Validate external & major restrictions in getCheckinStatus
        $stmt_stu = $this->pdo->prepare("SELECT student_id, major, faculty FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
        $stmt_stu->execute([$student_id]);
        $stu = $stmt_stu->fetch(PDO::FETCH_ASSOC);
        if ($stu) {
            $isExternalStudent = $this->isExternalStudentRecord($stu);
            if ($isExternalStudent && !$allowExternal) {
                echo json_encode([
                    "success" => false,
                    "code" => "external_not_allowed",
                    "message" => "ขออภัย กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก (เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัลเท่านั้น)"
                ]);
                return;
            }
            if (!empty($activity['target_majors']) && !($isExternalStudent && $allowExternal)) {
                $studentMajor = normalize_student_major($stu['major'] ?? '');
                if (!$this->isStudentMajorAllowed($studentMajor, $activity['target_majors'], $isExternalStudent)) {
                    $allowedList = $this->parseAllowedMajors($activity['target_majors']);
                    echo json_encode([
                        "success" => false,
                        "message" => "กิจกรรมนี้เปิดรับเฉพาะนักศึกษาสาขาวิชา:\n• " . implode("\n• ", $allowedList) . "\n\n(สาขาวิชาของคุณคือ: " . ($studentMajor ?: 'ไม่ระบุ') . ")"
                    ]);
                    return;
                }
            }
        }

        if (!$has_checked_in && !empty($activity['max_participants'])) {
            $stmtCap = $this->pdo->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id = ?");
            $stmtCap->execute([$activity_id]);
            if ((int)$stmtCap->fetchColumn() >= (int)$activity['max_participants']) {
                echo json_encode([
                    "success" => false,
                    "message" => "จำนวนผู้เข้าร่วมเต็มแล้ว (จำกัดที่ " . $activity['max_participants'] . " คน)"
                ]);
                return;
            }
        }

        echo json_encode([
            "success" => true,
            "data" => [
                "activity_title" => $activity['title'],
                "lat" => $activity['lat'],
                "lng" => $activity['lng'],
                "radius" => $this->resolveCheckinRadius($activity),
                "has_checked_in" => $has_checked_in,
                "has_evaluated" => $has_evaluated,
                "allow_external" => $allowExternal,
                "is_campus_wifi" => (function_exists('is_campus_network_request') && is_campus_network_request()),
                "activity_status" => 'open'
            ]
        ]);
    }

    private function readAttendanceImportRows($file, $ext) {
        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            require_once dirname(__DIR__, 2) . '/includes/SimpleXLSX.php';
            if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
                return $xlsx->rows();
            }
            return false;
        }

        if ($ext === 'csv') {
            $rows = [];
            $handle = fopen($file, 'r');
            if (!$handle) {
                return false;
            }

            while (($row = fgetcsv($handle)) !== false) {
                if (isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
                }
                $rows[] = $row;
            }

            fclose($handle);
            return $rows;
        }

        return false;
    }

    private function prepareAttendanceImportRows($lines) {
        if (count($lines) < 2) {
            return null;
        }

        return array_slice($lines, 1);
    }

    private function prepareAttendanceImportRow($data) {
        $rawMajor = trim((string)($data[6] ?? ''));
        $normalizedMajor = ($rawMajor !== '' && $rawMajor !== 'ไม่ระบุ') ? normalize_student_major($rawMajor) : 'ไม่ระบุ';
        return [
            'timestamp' => $data[0] ?? '',
            'event_name' => $data[1] ?? '',
            'student_id' => $data[2] ?? '',
            'citizen_id' => $data[3] ?? '',
            'name' => $data[4] ?? '',
            'major' => $normalizedMajor ?: 'ไม่ระบุ',
        ];
    }

    private function findOrCreateHistoryActivity($eventName, $timestamp) {
        $stmt = $this->pdo->prepare("SELECT id FROM activities WHERE title = ? AND is_history = 1");
        $stmt->execute([$eventName]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($activity) {
            return $activity['id'];
        }

        $activityDate = date('Y-m-d');
        $parsedTime = $this->parseAttendanceTimestamp($timestamp);
        if ($parsedTime) {
            $activityDate = date('Y-m-d', strtotime($parsedTime));
        }

        $stmt = $this->pdo->prepare("INSERT INTO activities (title, date, location, hours, points, status, open_time, close_time, conditions, lat, lng, is_history) VALUES (?, ?, '', 0, ?, 'closed', NULL, NULL, '', NULL, NULL, 1)");
        $stmt->execute([$eventName, $activityDate, default_activity_points()]);

        return $this->pdo->lastInsertId();
    }

    private function findOrCreateAttendanceStudent($studentId, $citizenId, $name, $major) {
        $stmt = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ?");
        $stmt->execute([$studentId]);

        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            return;
        }

        $rawMajor = trim((string)$major);
        $normalizedMajor = ($rawMajor !== '' && $rawMajor !== 'ไม่ระบุ') ? normalize_student_major($rawMajor) : 'ไม่ระบุ';
        $protectedCid = encrypt_cid($citizenId);
        $cidHash = cid_lookup_hash($citizenId);
        $stmt = $this->pdo->prepare("INSERT INTO students (first_name, last_name, student_id, cid, cid_hash, status, major) VALUES (?, '', ?, ?, ?, 'ปกติ', ?)");
        $stmt->execute([$name, $studentId, $protectedCid, $cidHash, $normalizedMajor ?: 'ไม่ระบุ']);
    }

    private function hasCheckin($activityId, $studentId) {
        $stmt = $this->pdo->prepare("SELECT id FROM checkins WHERE activity_id = ? AND student_id = ?");
        $stmt->execute([$activityId, $studentId]);
        return (bool)$stmt->fetch(PDO::FETCH_ASSOC);
    }

    private function parseAttendanceTimestamp($timestamp) {
        $cleanTimestamp = str_replace("\0", "", trim((string)$timestamp));

        if ($cleanTimestamp === '') {
            return date('Y-m-d H:i:s');
        }

        foreach (['d/m/Y H:i:s', 'm/d/Y H:i:s', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            $date = date_create_from_format($format, $cleanTimestamp);
            if ($date) {
                return $date->format('Y-m-d H:i:s');
            }
        }

        $fallback = strtotime($cleanTimestamp);
        return $fallback ? date('Y-m-d H:i:s', $fallback) : date('Y-m-d H:i:s');
    }
}

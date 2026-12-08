<?php
require_once __DIR__ . '/../../config/security.php';
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../includes/admin_usage_log.php';
if (!admin_usage_log_is_root_developer()) {
    http_response_code(403);
    exit('คุณไม่มีสิทธิ์เข้าถึงหน้าตรวจสุขภาพฐานข้อมูล (สงวนสิทธิ์เฉพาะไอดี D.crru เท่านั้น)');
}

require_once __DIR__ . '/../../config/database.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$flash = null;
$pinError = null;
$isUnlocked = admin_usage_log_is_unlocked();

// Handle POST Actions (PIN Unlock / Lock / Safe Maintenance Actions)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin_post_csrf();
    $act = trim((string)($_POST['action'] ?? ''));

    if ($act === 'unlock_pin') {
        $pinRes = admin_usage_log_verify_pin($_POST['access_code'] ?? '');
        if (!empty($pinRes['ok'])) {
            $isUnlocked = true;
            $flash = ['type' => 'success', 'msg' => 'ยืนยันรหัสผู้พัฒนาระบบเรียบร้อยแล้ว'];
        } else {
            $pinError = $pinRes['message'] ?? 'รหัสการเข้าถึงไม่ถูกต้อง';
        }
    } elseif ($act === 'lock_pin') {
        admin_usage_log_lock();
        $isUnlocked = false;
        $flash = ['type' => 'success', 'msg' => 'ล็อกหน้าตรวจสุขภาพฐานข้อมูลแล้ว'];
    } elseif ($isUnlocked && $act === 'add_missing_indexes') {
        $added = [];
        $skipped = [];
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
        foreach ($desiredIndexes as $tbl => $defs) {
            try {
                $existing = $pdo->query("SHOW INDEX FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
                $haveNames = [];
                foreach ($existing as $r) {
                    if (!empty($r['Key_name'])) $haveNames[$r['Key_name']] = true;
                }
                foreach ($defs as $idxName => $colsDef) {
                    if (isset($haveNames[$idxName])) continue;
                    try {
                        $pdo->exec("ALTER TABLE `{$tbl}` ADD INDEX `{$idxName}` {$colsDef}");
                        $added[] = "{$tbl}.{$idxName}";
                    } catch (Throwable $e) {
                        $skipped[] = "{$tbl}.{$idxName}";
                    }
                }
            } catch (Throwable $e) {}
        }
        if (!empty($added)) {
            $flash = ['type' => 'success', 'msg' => 'สร้าง Index เพิ่มเรียบร้อยแล้ว (' . count($added) . ' รายการ): ' . implode(', ', $added)];
        } else {
            $flash = ['type' => 'info', 'msg' => 'Index สำคัญทั้งหมดมีครบอยู่แล้ว ไม่จำเป็นต้องเพิ่ม'];
        }
    } elseif ($isUnlocked && $act === 'optimize_fragmented') {
        $optimized = [];
        try {
            $allT = $pdo->query("SHOW TABLE STATUS")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($allT as $t) {
                $freeMb = ((int)$t['Data_free']) / 1048576;
                $tName = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$t['Name']);
                if ($tName !== '' && $freeMb >= 1.0) {
                    try {
                        $pdo->query("OPTIMIZE TABLE `{$tName}`")->fetchAll();
                        $optimized[] = $tName;
                    } catch (Throwable $e) {}
                }
            }
        } catch (Throwable $e) {}
        $flash = !empty($optimized)
            ? ['type' => 'success', 'msg' => 'จัดเรียงพื้นที่ฐานข้อมูล (OPTIMIZE TABLE) สำเร็จ ' . count($optimized) . ' ตาราง: ' . implode(', ', $optimized)]
            : ['type' => 'info', 'msg' => 'ไม่มีตารางที่เกิดพื้นที่ว่างค้างเกิน 1 MB'];
    }
}

// Collect Live Production DB Diagnostics (ONLY when unlocked by D.crru + PIN 9999)
$dbInfo = [];
$tableRows = [];
$integrityIssues = [];
$anomalies = [];
$adminAudit = [];
$indexReport = [];
$healthScore = 100;
$healthAlerts = [];

if ($isUnlocked) {
    try {
        $ver = (string)$pdo->query("SELECT VERSION()")->fetchColumn();
        $tzRow = $pdo->query("SELECT @@session.time_zone, @@global.time_zone, NOW(), DATABASE()")->fetch(PDO::FETCH_NUM);
        $dbInfo = [
            'version'   => $ver,
            'session_tz'=> (string)($tzRow[0] ?? '-'),
            'global_tz' => (string)($tzRow[1] ?? '-'),
            'db_now'    => (string)($tzRow[2] ?? '-'),
            'php_now'   => date('Y-m-d H:i:s'),
            'db_name'   => (string)($tzRow[3] ?? '-'),
        ];

        $rawTables = $pdo->query("SHOW TABLE STATUS")->fetchAll(PDO::FETCH_ASSOC);
        $totalBytes = 0;
        $totalFree = 0;
        $totalRows = 0;
        $nonInnoCount = 0;
        $nonUtf8mb4Count = 0;

        foreach ($rawTables as $t) {
            $name = preg_replace('/[^a-zA-Z0-9_]/', '', (string)$t['Name']);
            $dataBytes = (int)($t['Data_length'] ?? 0);
            $idxBytes  = (int)($t['Index_length'] ?? 0);
            $freeBytes = (int)($t['Data_free'] ?? 0);
            $rows      = (int)($t['Rows'] ?? 0);
            $engine    = (string)($t['Engine'] ?? '-');
            $collation = (string)($t['Collation'] ?? '-');

            $totalBytes += ($dataBytes + $idxBytes);
            $totalFree  += $freeBytes;
            $totalRows  += $rows;

            if (strtoupper($engine) !== 'INNODB') $nonInnoCount++;
            if (stripos($collation, 'utf8mb4') !== 0) $nonUtf8mb4Count++;

            // Run lightweight CHECK TABLE QUICK
            $chkStatus = 'OK';
            try {
                $chk = $pdo->query("CHECK TABLE `{$name}` QUICK")->fetchAll(PDO::FETCH_ASSOC);
                foreach ($chk as $cr) {
                    if (strtolower((string)($cr['Msg_type'] ?? '')) === 'status' && strtolower((string)($cr['Msg_text'] ?? '')) !== 'ok') {
                        $chkStatus = (string)$cr['Msg_text'];
                        $integrityIssues[] = "{$name}: {$chkStatus}";
                    }
                }
            } catch (Throwable $e) {
                $chkStatus = 'N/A';
            }

            $tableRows[] = [
                'name'       => $name,
                'rows'       => $rows,
                'data_mb'    => $dataBytes / 1048576,
                'index_mb'   => $idxBytes / 1048576,
                'total_mb'   => ($dataBytes + $idxBytes) / 1048576,
                'free_mb'    => $freeBytes / 1048576,
                'engine'     => $engine,
                'collation'  => $collation,
                'check'      => $chkStatus,
            ];
        }

        usort($tableRows, static fn($a, $b) => $b['total_mb'] <=> $a['total_mb']);

        $dbInfo['table_count'] = count($tableRows);
        $dbInfo['total_rows']  = $totalRows;
        $dbInfo['total_mb']    = $totalBytes / 1048576;
        $dbInfo['free_mb']     = $totalFree / 1048576;
        $dbInfo['non_inno']    = $nonInnoCount;
        $dbInfo['non_utf8mb4'] = $nonUtf8mb4Count;

        if (!empty($integrityIssues)) {
            $healthScore -= 40;
            $healthAlerts[] = ['level' => 'danger', 'text' => 'พบตารางที่ไม่ผ่าน CHECK TABLE: ' . implode(', ', $integrityIssues)];
        }
        if ($nonInnoCount > 0) {
            $healthScore -= 5;
            $healthAlerts[] = ['level' => 'warn', 'text' => "มีตารางที่ไม่ใช่ InnoDB จำนวน {$nonInnoCount} ตาราง"];
        }
        if ($nonUtf8mb4Count > 0) {
            $healthScore -= 5;
            $healthAlerts[] = ['level' => 'warn', 'text' => "มีตารางที่ Collation ไม่ใช่ utf8mb4 จำนวน {$nonUtf8mb4Count} ตาราง"];
        }

        // Data Integrity & Operational Checks
        $anomalyDefs = [
            ['group' => 'นักศึกษา', 'label' => 'นักศึกษาใช้งานอยู่ (is_deleted = 0)', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM students WHERE is_deleted = 0"],
            ['group' => 'นักศึกษา', 'label' => 'นักศึกษาในถังขยะ (is_deleted = 1)', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM students WHERE is_deleted = 1"],
            ['group' => 'นักศึกษา', 'label' => 'รหัสนักศึกษาซ้ำกันในตาราง students', 'warn_if' => 'gt0', 'sql' => "SELECT COUNT(*) FROM (SELECT student_id FROM students GROUP BY student_id HAVING COUNT(*) > 1) x"],
            ['group' => 'นักศึกษา', 'label' => 'ข้อมูลนักศึกษาที่รหัสหรือชื่อว่างเปล่า', 'warn_if' => 'gt0', 'sql' => "SELECT COUNT(*) FROM students WHERE is_deleted = 0 AND (TRIM(COALESCE(student_id,'')) = '' OR TRIM(COALESCE(first_name,'')) = '')"],
            ['group' => 'กิจกรรม', 'label' => 'กิจกรรมทั้งหมด (ยังไม่ลบ)', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM activities WHERE is_deleted = 0"],
            ['group' => 'กิจกรรม', 'label' => 'กิจกรรมที่กำลังเปิดรับเช็คชื่อ (open)', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM activities WHERE is_deleted = 0 AND status = 'open'"],
            ['group' => 'กิจกรรม', 'label' => 'คำขอจัดกิจกรรมที่รออนุมัติ (pending)', 'warn_if' => 'info_gt0', 'sql' => "SELECT COUNT(*) FROM activities WHERE is_deleted = 0 AND approval_status = 'pending'"],
            ['group' => 'การเช็คชื่อ', 'label' => 'ยอดเช็คชื่อสะสมทั้งหมด', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM checkins"],
            ['group' => 'การเช็คชื่อ', 'label' => 'เช็คชื่อซ้ำซ้อน (นักศึกษาคนเดิม+กิจกรรมเดิม)', 'warn_if' => 'gt0', 'sql' => "SELECT COUNT(*) FROM (SELECT activity_id, student_id FROM checkins GROUP BY activity_id, student_id HAVING COUNT(*) > 1) x"],
            ['group' => 'การเช็คชื่อ', 'label' => 'เช็คชื่อกำพร้า (ไม่พบ activity_id ในตารางกิจกรรม)', 'warn_if' => 'gt0', 'sql' => "SELECT COUNT(*) FROM checkins c LEFT JOIN activities a ON c.activity_id = a.id WHERE a.id IS NULL"],
            ['group' => 'การเช็คชื่อ', 'label' => 'เช็คชื่อที่รหัสนักศึกษาไม่อยู่ในตาราง students', 'warn_if' => 'info_gt0', 'sql' => "SELECT COUNT(*) FROM checkins c LEFT JOIN students s ON c.student_id = s.student_id WHERE s.student_id IS NULL"],
            ['group' => 'แบบประเมิน', 'label' => 'แบบประเมินกิจกรรมทั้งหมด', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM evaluations"],
            ['group' => 'แบบประเมิน', 'label' => 'คำตอบประเมินกำพร้า (evaluation_answers ไม่มีหัวข้อแม่)', 'warn_if' => 'gt0', 'sql' => "SELECT COUNT(*) FROM evaluation_answers ea LEFT JOIN evaluations e ON ea.evaluation_id = e.id WHERE e.id IS NULL"],
            ['group' => 'งานค้างแอดมิน', 'label' => 'คำขอรีเซ็ตรหัสนักศึกษารอดำเนินการ', 'warn_if' => 'info_gt0', 'sql' => "SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'"],
            ['group' => 'งานค้างแอดมิน', 'label' => 'ข้อความติดต่อที่ยังไม่ได้อ่าน', 'warn_if' => 'info_gt0', 'sql' => "SELECT COUNT(*) FROM contact_messages WHERE is_read = 0"],
            ['group' => 'งานค้างแอดมิน', 'label' => 'เรื่องร้องเรียน/อุทธรณ์ที่ยังเปิดอยู่', 'warn_if' => 'info_gt0', 'sql' => "SELECT COUNT(*) FROM student_grievances WHERE status IN ('pending','in_progress','open','submitted')"],
            ['group' => 'งานค้างแอดมิน', 'label' => 'คำสั่งจองเสื้อที่รอตรวจสลิป (pending_payment)', 'warn_if' => 'info_gt0', 'sql' => "SELECT COUNT(*) FROM shirt_orders WHERE status = 'pending_payment'"],
            ['group' => 'ระบบผู้พัฒนา', 'label' => 'ประวัติการใช้งานรายไอดี (admin_usage_logs)', 'warn_if' => null, 'sql' => "SELECT COUNT(*) FROM admin_usage_logs"],
        ];

        foreach ($anomalyDefs as $def) {
            try {
                $val = (int)$pdo->query($def['sql'])->fetchColumn();
                $status = 'ok';
                if ($def['warn_if'] === 'gt0' && $val > 0) {
                    $status = 'warn';
                    $healthScore -= 6;
                    $healthAlerts[] = ['level' => 'warn', 'text' => "{$def['label']}: พบ {$val} รายการ"];
                } elseif ($def['warn_if'] === 'info_gt0' && $val > 0) {
                    $status = 'info';
                }
                $anomalies[] = [
                    'group'  => $def['group'],
                    'label'  => $def['label'],
                    'value'  => $val,
                    'status' => $status,
                ];
            } catch (Throwable $e) {
                $anomalies[] = [
                    'group'  => $def['group'],
                    'label'  => $def['label'],
                    'value'  => null,
                    'status' => 'na',
                ];
            }
        }

        // Index Audit on Key High-Traffic Tables
        $expectedIndexes = [
            'students'             => ['idx_students_sid_del', 'idx_students_cid_hash', 'idx_students_major_del'],
            'checkins'             => ['idx_checkins_act_sid', 'idx_checkins_sid'],
            'activities'           => ['idx_activities_status_del_date'],
            'evaluations'          => ['idx_evaluations_act_id'],
            'evaluation_answers'   => ['idx_eval_answers_eval_id'],
            'activity_evaluations' => ['idx_eval_act_sid'],
            'admin_usage_logs'     => ['idx_aul_username_created', 'idx_aul_created_at'],
        ];
        $missingIdxTotal = 0;
        foreach ($expectedIndexes as $tbl => $wantNames) {
            try {
                $rowsIdx = $pdo->query("SHOW INDEX FROM `{$tbl}`")->fetchAll(PDO::FETCH_ASSOC);
                $existingNames = array_values(array_unique(array_column($rowsIdx, 'Key_name')));
                $missing = array_values(array_diff($wantNames, $existingNames));
                $missingIdxTotal += count($missing);
                $indexReport[] = [
                    'table'    => $tbl,
                    'existing' => $existingNames,
                    'missing'  => $missing,
                ];
            } catch (Throwable $e) {
                // Table does not exist on this install
            }
        }
        if ($missingIdxTotal > 0) {
            $healthScore -= min(15, $missingIdxTotal * 3);
            $healthAlerts[] = ['level' => 'info', 'text' => "มี Index เพิ่มความเร็วที่ยังไม่ได้สร้าง {$missingIdxTotal} รายการ (กดปุ่มสร้างอัตโนมัติได้ด้านล่าง)"];
        }

        // Admin Accounts Hash Audit (No Secrets Printed)
        try {
            $admins = $pdo->query("SELECT id, username, fullname, role, status, LEFT(password, 4) AS hash_prefix, created_at FROM users ORDER BY id ASC")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($admins as $u) {
                $isStrong = in_array($u['hash_prefix'], ['$2y$', '$2a$', '$2b$', '$arg'], true);
                if (!$isStrong) {
                    $healthScore -= 15;
                    $healthAlerts[] = ['level' => 'danger', 'text' => "บัญชีแอดมิน {$u['username']} ใช้รูปแบบรหัสผ่านเก่าที่ไม่ใช่ bcrypt/argon2"];
                }
                $adminAudit[] = [
                    'id'        => (int)$u['id'],
                    'username'  => (string)$u['username'],
                    'fullname'  => (string)($u['fullname'] ?? ''),
                    'role'      => (string)($u['role'] ?? 'admin'),
                    'status'    => (string)($u['status'] ?? 'active'),
                    'strong'    => $isStrong,
                    'created'   => substr((string)($u['created_at'] ?? ''), 0, 10),
                ];
            }
        } catch (Throwable $e) {}

        $healthScore = max(0, min(100, $healthScore));
    } catch (Throwable $e) {
        $healthScore = 0;
        $healthAlerts[] = ['level' => 'danger', 'text' => 'เกิดข้อผิดพลาดระหว่างตรวจฐานข้อมูล: ' . $e->getMessage()];
    }
}

$csrfToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตรวจสุขภาพฐานข้อมูล (DB Health) | DIGIT.ADMIN</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; font-weight: 300; }
        .dbh-pin-card {
            max-width: 460px;
            margin: 2rem auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 2rem 1.75rem;
            box-shadow: 0 10px 30px -12px rgba(15, 23, 42, 0.12);
            text-align: center;
        }
        .dbh-pin-input {
            width: 100%;
            text-align: center;
            letter-spacing: 0.45em;
            font-size: 1.35rem;
            font-weight: 600;
            padding: 0.75rem 2rem;
            border-radius: 0.85rem;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            outline: none;
        }
        .dbh-pin-input:focus { background: #fff; border-color: #0284c7; box-shadow: 0 0 0 3px rgba(2,132,199,0.14); }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-700 font-light antialiased">
    <?php include '../../includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden relative">
        <header class="md:hidden bg-slate-900 text-white p-4 flex justify-between items-center z-30">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-lg font-normal text-white tracking-wide">DIGIT<span class="text-blue-400">.DB</span></h1>
            </div>
            <a href="../logout.php" class="p-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition-colors" title="ออกจากระบบ">
                <i class="ph-bold ph-sign-out text-lg"></i>
            </a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3.5 sm:p-5 md:p-6 lg:p-8 bg-[#f8fafc]">
            <div class="w-full max-w-7xl mx-auto space-y-5">

                <!-- Header -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 pb-4 border-b border-slate-200/80">
                    <div>
                        <nav class="flex items-center gap-1.5 text-xs font-light text-slate-400 mb-1.5">
                            <a href="../dashboard.php" class="hover:text-blue-600">Admin Dashboard</a>
                            <i class="ph-bold ph-caret-right text-[10px]"></i>
                            <span class="text-slate-700 font-normal">ตรวจสุขภาพฐานข้อมูล (Production DB)</span>
                        </nav>
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-normal text-slate-900 tracking-tight flex items-center gap-2.5">
                            <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 border border-sky-200 flex items-center justify-center text-xl shrink-0">
                                <i class="ph-fill ph-database"></i>
                            </span>
                            <span>ศูนย์ตรวจสุขภาพฐานข้อมูล (DB Health)</span>
                            <span class="text-[11px] font-bold px-2.5 py-0.5 rounded-full bg-purple-100 text-purple-700">D.crru ONLY</span>
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 font-light mt-1">
                            ตรวจสอบความสมบูรณ์ของตาราง (CHECK TABLE), ข้อมูลซ้ำ/กำพร้า, Index, ขนาดพื้นที่ และสถานะฐานข้อมูลบนเซิร์ฟเวอร์จริงแบบเรียลไทม์
                        </p>
                    </div>

                    <?php if ($isUnlocked): ?>
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="<?= htmlspecialchars($_SERVER['PHP_SELF'], ENT_QUOTES, 'UTF-8') ?>" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs sm:text-sm font-normal inline-flex items-center gap-1.5 shadow-2xs">
                            <i class="ph-bold ph-arrows-clockwise text-blue-600"></i>
                            <span>สแกนใหม่</span>
                        </a>
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="add_missing_indexes">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-normal inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
                                <i class="ph-bold ph-lightning"></i>
                                <span>สร้าง Index ที่ขาด</span>
                            </button>
                        </form>
                        <form method="POST" class="inline" onsubmit="return confirm('ยืนยันการจัดเรียงพื้นที่ (OPTIMIZE TABLE) สำหรับตารางที่มีพื้นที่ว่างเกิน 1 MB?')">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="optimize_fragmented">
                            <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-normal inline-flex items-center gap-1.5 cursor-pointer shadow-xs">
                                <i class="ph-bold ph-broom"></i>
                                <span>Optimize ตาราง</span>
                            </button>
                        </form>
                        <form method="POST" class="inline">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="lock_pin">
                            <button type="submit" class="px-3 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs sm:text-sm font-normal inline-flex items-center gap-1.5 cursor-pointer">
                                <i class="ph-bold ph-lock-simple"></i>
                                <span>ล็อก</span>
                            </button>
                        </form>
                    </div>
                    <?php endif; ?>
                </div>

                <?php if ($flash): ?>
                <div class="p-3.5 rounded-2xl border text-xs sm:text-sm flex items-center gap-2.5 <?= $flash['type'] === 'success' ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-blue-50 border-blue-200 text-blue-800' ?>">
                    <i class="ph-fill <?= $flash['type'] === 'success' ? 'ph-check-circle text-emerald-600' : 'ph-info text-blue-600' ?> text-lg shrink-0"></i>
                    <span><?= htmlspecialchars($flash['msg'], ENT_QUOTES, 'UTF-8') ?></span>
                </div>
                <?php endif; ?>

                <?php if (!$isUnlocked): ?>
                <!-- PIN Gate -->
                <div class="dbh-pin-card">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-sky-50 text-sky-600 border border-sky-200 flex items-center justify-center text-3xl mb-4 shadow-xs">
                        <i class="ph-fill ph-database"></i>
                    </div>
                    <h2 class="text-lg sm:text-xl font-normal text-slate-900">ยืนยันรหัสผู้พัฒนาระบบ</h2>
                    <p class="text-xs sm:text-sm text-slate-500 font-light mt-1.5">
                        กรุณากรอกรหัสการเข้าถึงเพื่อตรวจสอบสุขภาพและโครงสร้างฐานข้อมูลบนเซิร์ฟเวอร์จริง
                    </p>
                    <form method="POST" class="mt-5 space-y-3.5">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="unlock_pin">
                        <input type="password" name="access_code" inputmode="numeric" autocomplete="off" maxlength="12" placeholder="••••" required autofocus class="dbh-pin-input">
                        <?php if ($pinError): ?>
                            <p class="text-xs text-rose-600 bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"><?= htmlspecialchars($pinError, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <button type="submit" class="w-full py-2.5 px-5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-normal cursor-pointer inline-flex items-center justify-center gap-2">
                            <i class="ph-bold ph-lock-open"></i>
                            <span>ยืนยันและเริ่มตรวจฐานข้อมูล</span>
                        </button>
                    </form>
                </div>
                <?php else: ?>

                <!-- Health Score + Key Server KPIs -->
                <div class="grid grid-cols-2 lg:grid-cols-5 gap-3">
                    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                        <span class="text-[11px] text-slate-400 uppercase block">คะแนนสุขภาพ DB</span>
                        <span class="text-2xl sm:text-3xl font-mono font-semibold mt-1 block <?= $healthScore >= 90 ? 'text-emerald-600' : ($healthScore >= 70 ? 'text-amber-600' : 'text-rose-600') ?>">
                            <?= $healthScore ?>/100
                        </span>
                        <span class="text-[11px] text-slate-500"><?= empty($integrityIssues) ? 'CHECK TABLE ผ่านทุกตาราง' : 'พบตารางต้องตรวจสอบ!' ?></span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                        <span class="text-[11px] text-slate-400 uppercase block">ฐานข้อมูล / เวอร์ชัน</span>
                        <span class="text-sm font-mono font-medium text-slate-900 mt-1 block truncate"><?= htmlspecialchars($dbInfo['db_name'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-[11px] font-mono text-slate-500 truncate block">MySQL <?= htmlspecialchars($dbInfo['version'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                        <span class="text-[11px] text-slate-400 uppercase block">จำนวนตาราง / แถวรวม</span>
                        <span class="text-2xl font-mono font-normal text-slate-900 mt-1 block"><?= number_format($dbInfo['table_count'] ?? 0) ?> <span class="text-xs text-slate-400 font-sans">ตาราง</span></span>
                        <span class="text-[11px] font-mono text-slate-500"><?= number_format($dbInfo['total_rows'] ?? 0) ?> แถว (โดยประมาณ)</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs">
                        <span class="text-[11px] text-slate-400 uppercase block">ขนาดฐานข้อมูลรวม</span>
                        <span class="text-2xl font-mono font-normal text-blue-700 mt-1 block"><?= number_format($dbInfo['total_mb'] ?? 0, 2) ?> <span class="text-xs text-slate-400 font-sans">MB</span></span>
                        <span class="text-[11px] font-mono text-slate-500">พื้นที่ว่างค้าง: <?= number_format($dbInfo['free_mb'] ?? 0, 2) ?> MB</span>
                    </div>

                    <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs col-span-2 lg:col-span-1">
                        <span class="text-[11px] text-slate-400 uppercase block">เวลา DB / โซนเวลา</span>
                        <span class="text-xs font-mono font-medium text-slate-900 mt-1 block"><?= htmlspecialchars($dbInfo['db_now'] ?? '-', ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="text-[11px] font-mono text-slate-500">TZ: <?= htmlspecialchars($dbInfo['session_tz'] ?? '-', ENT_QUOTES, 'UTF-8') ?> (PHP: <?= htmlspecialchars(substr($dbInfo['php_now'] ?? '', 11, 8), ENT_QUOTES, 'UTF-8') ?>)</span>
                    </div>
                </div>

                <!-- Alert Summary -->
                <?php if (!empty($healthAlerts)): ?>
                <div class="p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-2">
                    <h2 class="text-sm font-medium text-slate-800 flex items-center gap-2">
                        <i class="ph-fill ph-warning-circle text-amber-500 text-lg"></i>
                        <span>รายการแจ้งเตือนและข้อสังเกต (<?= count($healthAlerts) ?> รายการ)</span>
                    </h2>
                    <div class="space-y-1.5">
                        <?php foreach ($healthAlerts as $al): ?>
                        <div class="px-3 py-2 rounded-xl text-xs border flex items-center gap-2 <?= $al['level'] === 'danger' ? 'bg-rose-50 border-rose-200 text-rose-800' : ($al['level'] === 'warn' ? 'bg-amber-50 border-amber-200 text-amber-800' : 'bg-blue-50 border-blue-200 text-blue-800') ?>">
                            <i class="ph-bold <?= $al['level'] === 'danger' ? 'ph-x-circle' : ($al['level'] === 'warn' ? 'ph-warning' : 'ph-info') ?> shrink-0"></i>
                            <span><?= htmlspecialchars($al['text'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php else: ?>
                <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs sm:text-sm flex items-center gap-2.5">
                    <i class="ph-fill ph-seal-check text-emerald-600 text-xl shrink-0"></i>
                    <span>ยอดเยี่ยม! ไม่พบตารางเสียหาย ไม่พบข้อมูลซ้ำ/กำพร้า และ Index สำคัญครบถ้วนทุกจุดครับ</span>
                </div>
                <?php endif; ?>

                <!-- 2-Column Grid: Data Integrity & Index Audit -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                    <!-- Data Integrity & Anomalies -->
                    <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                        <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                            <h2 class="text-sm font-medium text-slate-800 flex items-center gap-2">
                                <i class="ph-fill ph-shield-check text-emerald-600 text-lg"></i>
                                <span>ตรวจความสมบูรณ์ของข้อมูล & งานค้าง</span>
                            </h2>
                            <span class="text-[11px] text-slate-400">Live Query</span>
                        </div>
                        <div class="divide-y divide-slate-100 text-xs">
                            <?php foreach ($anomalies as $an): ?>
                            <div class="px-4 py-2.5 flex items-center justify-between gap-3 hover:bg-slate-50/70">
                                <div class="min-w-0">
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] mr-1.5"><?= htmlspecialchars($an['group'], ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="text-slate-700"><?= htmlspecialchars($an['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <?php if ($an['status'] === 'na'): ?>
                                    <span class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-400 font-mono text-[11px] shrink-0">ไม่มีตาราง</span>
                                <?php elseif ($an['status'] === 'warn'): ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-mono font-semibold text-xs shrink-0"><?= number_format($an['value']) ?> ⚠</span>
                                <?php elseif ($an['status'] === 'info'): ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-mono font-semibold text-xs shrink-0"><?= number_format($an['value']) ?></span>
                                <?php else: ?>
                                    <span class="px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 font-mono text-xs shrink-0"><?= number_format($an['value']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Index Audit + Admin Accounts Hash Audit -->
                    <div class="space-y-4">
                        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                            <div class="p-4 border-b border-slate-100 flex items-center justify-between">
                                <h2 class="text-sm font-medium text-slate-800 flex items-center gap-2">
                                    <i class="ph-fill ph-lightning text-blue-600 text-lg"></i>
                                    <span>ตรวจสอบ Index ตารางหลัก (Performance)</span>
                                </h2>
                            </div>
                            <div class="divide-y divide-slate-100 text-xs">
                                <?php foreach ($indexReport as $ir): ?>
                                <div class="px-4 py-2.5 flex items-start justify-between gap-3">
                                    <div>
                                        <div class="font-mono font-medium text-slate-800"><?= htmlspecialchars($ir['table'], ENT_QUOTES, 'UTF-8') ?></div>
                                        <div class="text-[11px] text-slate-400 mt-0.5">มีแล้ว: <?= htmlspecialchars(implode(', ', $ir['existing']), ENT_QUOTES, 'UTF-8') ?></div>
                                    </div>
                                    <?php if (empty($ir['missing'])): ?>
                                        <span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] shrink-0">ครบถ้วน</span>
                                    <?php else: ?>
                                        <span class="px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200 text-[11px] shrink-0">ขาด <?= count($ir['missing']) ?></span>
                                    <?php endif; ?>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                            <div class="p-4 border-b border-slate-100">
                                <h2 class="text-sm font-medium text-slate-800 flex items-center gap-2">
                                    <i class="ph-fill ph-key text-indigo-600 text-lg"></i>
                                    <span>ตรวจความปลอดภัยบัญชีแอดมิน (users)</span>
                                </h2>
                            </div>
                            <div class="divide-y divide-slate-100 text-xs">
                                <?php foreach ($adminAudit as $ad): ?>
                                <div class="px-4 py-2.5 flex items-center justify-between gap-2">
                                    <div>
                                        <span class="font-medium text-slate-900"><?= htmlspecialchars($ad['username'], ENT_QUOTES, 'UTF-8') ?></span>
                                        <span class="text-[11px] text-slate-400 ml-1.5">(<?= htmlspecialchars($ad['role'], ENT_QUOTES, 'UTF-8') ?> • <?= htmlspecialchars($ad['status'], ENT_QUOTES, 'UTF-8') ?>)</span>
                                    </div>
                                    <span class="px-2 py-0.5 rounded-full text-[11px] <?= $ad['strong'] ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?>">
                                        <?= $ad['strong'] ? 'Hash แข็งแรง (bcrypt)' : 'รหัสผ่านรูปแบบเก่า!' ?>
                                    </span>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- All Tables Breakdown -->
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                    <div class="p-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                        <h2 class="text-sm font-medium text-slate-800 flex items-center gap-2">
                            <i class="ph-fill ph-table text-sky-600 text-lg"></i>
                            <span>รายละเอียดทุกตารางในฐานข้อมูล (เรียงตามขนาดใหญ่สุด)</span>
                        </h2>
                        <span class="text-xs font-mono text-slate-400"><?= count($tableRows) ?> ตาราง</span>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-xs">
                            <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 uppercase text-[11px]">
                                <tr>
                                    <th class="py-3 px-4">ชื่อตาราง</th>
                                    <th class="py-3 px-3 text-right">จำนวนแถว</th>
                                    <th class="py-3 px-3 text-right">ขนาดรวม (MB)</th>
                                    <th class="py-3 px-3 text-right">พื้นที่ว่าง (MB)</th>
                                    <th class="py-3 px-3">Engine</th>
                                    <th class="py-3 px-3">Collation</th>
                                    <th class="py-3 px-4 text-right">CHECK TABLE</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php foreach ($tableRows as $tr): ?>
                                <tr class="hover:bg-slate-50/70">
                                    <td class="py-2.5 px-4 font-mono font-medium text-slate-800"><?= htmlspecialchars($tr['name'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-600"><?= number_format($tr['rows']) ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono text-slate-800"><?= number_format($tr['total_mb'], 2) ?></td>
                                    <td class="py-2.5 px-3 text-right font-mono <?= $tr['free_mb'] >= 1.0 ? 'text-amber-600 font-semibold' : 'text-slate-400' ?>"><?= number_format($tr['free_mb'], 2) ?></td>
                                    <td class="py-2.5 px-3 font-mono <?= strtoupper($tr['engine']) === 'INNODB' ? 'text-slate-600' : 'text-amber-600 font-semibold' ?>"><?= htmlspecialchars($tr['engine'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="py-2.5 px-3 font-mono text-[11px] <?= stripos($tr['collation'], 'utf8mb4') === 0 ? 'text-slate-500' : 'text-amber-600 font-semibold' ?>"><?= htmlspecialchars($tr['collation'], ENT_QUOTES, 'UTF-8') ?></td>
                                    <td class="py-2.5 px-4 text-right">
                                        <span class="px-2 py-0.5 rounded-full text-[11px] font-mono <?= $tr['check'] === 'OK' ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-100 text-rose-700 font-bold' ?>">
                                            <?= htmlspecialchars($tr['check'], ENT_QUOTES, 'UTF-8') ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>

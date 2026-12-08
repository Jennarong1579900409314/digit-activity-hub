<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require '../../config/database.php';
require '../../includes/SimpleXLSXGen.php';
require_once '../../includes/student_profile_helpers.php';

$activity_id = $_GET['activity_id'] ?? '';
if (!$activity_id) {
    die("Missing activity_id");
}

// Get Activity details
$stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();

if (!$activity) {
    die("Activity not found");
}

// Fetch Checkins
$stmt = $pdo->prepare("
    SELECT 
        COALESCE(e.created_at, c.checkin_time) as checkin_time, 
        c.student_id, 
        COALESCE(c.student_name, CONCAT(s.first_name, ' ', s.last_name)) as student_name,
        COALESCE(c.student_cid, s.cid) as student_cid,
        COALESCE(NULLIF(s.major, ''), c.student_major) as student_major,
        s.faculty as student_faculty
    FROM checkins c 
    LEFT JOIN students s ON c.student_id = s.student_id 
    LEFT JOIN evaluations e ON c.activity_id = e.activity_id AND c.student_id = e.student_id
    WHERE c.activity_id = ? 
    ORDER BY COALESCE(e.created_at, c.checkin_time) ASC
");
$stmt->execute([$activity_id]);
$checkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

$safeExportCell = function ($value): string {
    $text = trim((string)($value ?? ''));
    if ($text === '') {
        return '-';
    }
    if (preg_match('/^[=+\-@]/', $text)) {
        return "'" . $text;
    }
    return $text;
};

$exportData = [
    ['ลำดับ', 'ชื่อกิจกรรม', 'เวลาเช็คชื่อ', 'รหัสนักศึกษา', 'ชื่อ-สกุล', 'คณะ', 'สาขาวิชา', 'บัตรประชาชน']
];

$i = 1;
foreach ($checkins as $chk) {
    $time = date('d/m/Y H:i:s', strtotime($chk['checkin_time']));
    $rawMajor = trim((string)($chk['student_major'] ?? ''));
    $majorDisplay = ($rawMajor !== '' && $rawMajor !== 'ไม่ระบุ') ? normalize_student_major($rawMajor) : '-';
    $exportData[] = [
        $i++,
        $safeExportCell($activity['title']),
        $safeExportCell($time),
        $safeExportCell($chk['student_id']),
        $safeExportCell($chk['student_name'] ?: 'ไม่ระบุ'),
        $safeExportCell($chk['student_faculty'] ?: '-'),
        $safeExportCell($majorDisplay),
        $safeExportCell(export_cid($chk['student_cid']) ?: '-')
    ];
}

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray( $exportData );
$filename = "Checkins_Activity_{$activity_id}_" . date('Ymd_His') . ".xlsx";
$xlsx->downloadAs($filename);

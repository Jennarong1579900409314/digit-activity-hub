<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../includes/SimpleXLSXGen.php';
require __DIR__ . '/../../includes/student_profile_helpers.php';

function student_export_text($value, $forceText = false) {
    $text = trim((string)($value ?? ''));
    if ($text === '') {
        return '-';
    }

    if (preg_match('/^[=+\-@]/', $text)) {
        $text = "'" . $text;
    }

    return $forceText ? "\0" . $text : $text;
}

function student_export_nationality_label($value) {
    $type = trim((string)($value ?? ''));
    if ($type === 'foreign') {
        return 'ต่างชาติ';
    }
    if ($type === 'thai') {
        return 'ไทย';
    }
    return '-';
}

function student_export_program_type($value) {
    $prog = trim((string)($value ?? ''));
    if (in_array($prog, ['ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน'], true)) {
        return 'ภาคเทียบโอน 4 ปี';
    }
    return $prog !== '' ? $prog : '-';
}

$stmt = $pdo->query("
    SELECT *
    FROM students
    WHERE is_deleted = 0
    ORDER BY student_id ASC
");
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$exportData = [
    ['ลำดับ', 'รหัสนักศึกษา', 'เลขบัตร/เอกสาร', 'ชื่อ', 'นามสกุล', 'ชื่อ-สกุล', 'สาขาวิชา', 'หลักสูตร', 'สถานะ', 'สัญชาติ', 'กลุ่มเรียน', 'อีเมล']
];

$i = 1;
foreach ($students as $student) {
    $firstName = student_export_text($student['first_name'] ?? '');
    $lastName = student_export_text($student['last_name'] ?? '');
    $fullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));
    $cid = export_cid($student['cid'] ?? '');
    $normalizedMajor = normalize_student_major($student['major'] ?? '');

    $exportData[] = [
        $i++,
        student_export_text($student['student_id'] ?? '', true),
        student_export_text($cid ?: '-', true),
        $firstName,
        $lastName,
        student_export_text($fullName),
        student_export_text($normalizedMajor),
        student_export_program_type($student['program_type'] ?? ''),
        student_export_text($student['status'] ?? ''),
        student_export_nationality_label($student['nationality_type'] ?? ''),
        student_export_text($student['group_name'] ?? ''),
        student_export_text($student['email'] ?? ''),
    ];
}

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($exportData, 'Students');
$xlsx->freezePanes('A2');
$xlsx->setColWidth('A:L', 22);

$filename = "Students_" . date('Ymd_His') . ".xlsx";
$xlsx->downloadAs($filename);

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require '../../config/database.php';

$activity_id = $_GET['activity_id'] ?? '';
if (!$activity_id) {
    die("Activity ID is required");
}

// Fetch Activity Title
$stmt = $pdo->prepare("SELECT title FROM activities WHERE id = ?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetchColumn();

if (!$activity) {
    die("Activity not found");
}

// Fetch Questions
$q_stmt = $pdo->prepare("SELECT id, question_text FROM evaluation_questions WHERE activity_id = ? ORDER BY id ASC");
$q_stmt->execute([$activity_id]);
$questions = $q_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch Evaluations
$stmt = $pdo->prepare("
    SELECT 
        e.id as eval_id,
        e.student_id,
        COALESCE(NULLIF(TRIM(CONCAT(COALESCE(s.first_name, ''), ' ', COALESCE(s.last_name, ''))), ''), c.student_name) as student_name,
        e.suggestion, e.created_at
    FROM evaluations e
    LEFT JOIN students s ON e.student_id = s.student_id
    LEFT JOIN checkins c ON e.activity_id = c.activity_id AND e.student_id = c.student_id
    WHERE e.activity_id = ?
    ORDER BY e.created_at ASC
");
$stmt->execute([$activity_id]);
$evaluations = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Output as UTF-8 for Excel (Thai Support via BOM)
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="SPSS_Evaluation_Activity_' . $activity_id . '.csv"');

$out = fopen('php://output', 'w');
// Add UTF-8 BOM for Excel
fprintf($out, chr(0xEF).chr(0xBB).chr(0xBF));

function fputcsv_utf8($handle, $fields) {
    fputcsv($handle, $fields);
}

// Column Headers for SPSS
$headers = ['Student_ID', 'Name'];
foreach ($questions as $q) {
    if (preg_match('/^(\d+\.\d+)/', $q['question_text'], $m)) {
        $headers[] = 'Q' . str_replace('.', '_', $m[1]);
    } else {
        $headers[] = 'Q_' . $q['id'];
    }
}
$headers[] = 'Suggestion';
$headers[] = 'Timestamp';

fputcsv_utf8($out, $headers);

$ans_stmt = $pdo->prepare("SELECT question_id, score FROM evaluation_answers WHERE evaluation_id = ?");

foreach ($evaluations as $row) {
    $name = trim($row['student_name'] ?: 'ไม่ระบุ');
    
    $ans_stmt->execute([$row['eval_id']]);
    $answers = $ans_stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    
    $csvRow = [
        $row['student_id'],
        $name
    ];
    
    foreach ($questions as $q) {
        $csvRow[] = $answers[$q['id']] ?? '';
    }
    
    $csvRow[] = $row['suggestion'];
    $csvRow[] = $row['created_at'];
    
    fputcsv_utf8($out, $csvRow);
}

fclose($out);
exit;

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';
require_once '../../includes/SimpleXLSXGen.php';

try {
    global $pdo;
    
    ini_set('memory_limit', '512M');
    ini_set('max_execution_time', '300');
    
    $activity_id = isset($_GET['activity_id']) ? (int)$_GET['activity_id'] : 0;
    $whereSql = $activity_id > 0 ? 'WHERE e.activity_id = ?' : '';

    $query = "
        SELECT 
            a.id AS activity_id,
            a.title AS activity_title,
            e.student_id,
            CONCAT(s.first_name, ' ', s.last_name) AS student_name,
            s.major,
            COALESCE(eq.id, ea.question_id) AS question_id,
            COALESCE(eq.category, '-') AS category,
            COALESCE(eq.question_text, CONCAT('คำถามรหัส #', ea.question_id)) AS question_text,
            ea.score,
            e.suggestion,
            e.created_at
        FROM evaluations e
        JOIN activities a ON e.activity_id = a.id
        LEFT JOIN students s ON e.student_id = s.student_id
        JOIN evaluation_answers ea ON e.id = ea.evaluation_id
        LEFT JOIN evaluation_questions eq ON ea.question_id = eq.id
        {$whereSql}
        ORDER BY a.id ASC, e.student_id ASC, COALESCE(eq.order_num, 9999) ASC, ea.id ASC
    ";
    
    $stmt = $pdo->prepare($query);
    $stmt->execute($activity_id > 0 ? [$activity_id] : []);
    
    $data = [];
    $data[] = [
        'รหัสกิจกรรม',
        'ชื่อกิจกรรม',
        'รหัสนักศึกษา',
        'ชื่อ-สกุล',
        'สาขาวิชา',
        'รหัสคำถาม',
        'หมวดหมู่คำถาม',
        'คำถาม',
        'คะแนนที่ได้',
        'ข้อเสนอแนะเพิ่มเติม',
        'วันที่ประเมิน'
    ];
    
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $data[] = [
            $row['activity_id'],
            $row['activity_title'],
            $row['student_id'],
            $row['student_name'],
            $row['major'],
            $row['question_id'],
            $row['category'],
            $row['question_text'],
            $row['score'],
            $row['suggestion'],
            $row['created_at']
        ];
    }
    
    $filename = 'raw_evaluations_export_' . date('Ymd_His') . '.xlsx';
    Shuchkin\SimpleXLSXGen::fromArray($data)->downloadAs($filename);
    exit;
    
} catch(Exception $e) {
    die("Error exporting data: " . $e->getMessage());
}
?>

<?php
header('Content-Type: application/json');

require_once '../../config/security.php';
require_admin_post_csrf();

require_once '../../config/database.php';

$activity_id = $_POST['activity_id'] ?? null;
$student_id = $_POST['student_id'] ?? null;
$record_type = trim((string)($_POST['record_type'] ?? 'checkin'));

if (!$activity_id || !$student_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    if ($record_type === 'registration') {
        $stmt = $pdo->prepare("DELETE FROM registrations WHERE activity_id = ? AND student_id = ?");
        $stmt->execute([$activity_id, $student_id]);
    } else {
        $stmt = $pdo->prepare("DELETE FROM checkins WHERE activity_id = ? AND student_id = ?");
        $stmt->execute([$activity_id, $student_id]);
    }
    
    if ($stmt->rowCount() > 0) {
        echo json_encode(['success' => true, 'message' => 'ลบข้อมูลสำเร็จ']);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลที่ต้องการลบ']);
    }
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}
?>

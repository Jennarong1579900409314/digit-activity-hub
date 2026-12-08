<?php
header('Content-Type: application/json');

require_once '../../config/security.php';
require_admin_post_csrf();

require_once '../../config/database.php';

$activity_id = $_POST['activity_id'] ?? null;

if (!$activity_id) {
    echo json_encode(['success' => false, 'message' => 'Invalid parameters']);
    exit;
}

try {
    $stmt = $pdo->prepare("DELETE FROM checkins WHERE activity_id = ?");
    $stmt->execute([$activity_id]);
    
    echo json_encode(['success' => true, 'message' => 'ลบข้อมูลผู้ออกแบบทั้งหมดเรียบร้อยแล้ว']);
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}
?>

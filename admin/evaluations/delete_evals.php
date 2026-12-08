<?php
header('Content-Type: application/json');

require_once '../../config/security.php';
require_admin_post_csrf();

require_once '../../config/database.php';
require_once '../../config/evaluation_helper.php';

$activity_id = isset($_POST['activity_id']) ? (int)$_POST['activity_id'] : 0;
if ($activity_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid activity ID']);
    exit;
}

try {
    deleteActivityEvaluations($pdo, $activity_id);
    echo json_encode(['success' => true, 'message' => 'ลบข้อมูลผลประเมินเรียบร้อยแล้ว']);
} catch (Exception $e) {
    error_log($e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Database error. Please try again.']);
}
?>

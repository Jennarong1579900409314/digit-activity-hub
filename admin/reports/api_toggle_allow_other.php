<?php
header('Content-Type: application/json');

require_once '../../config/security.php';
require_admin_post_csrf();
require_once '../../config/database.php';

$student_id = trim((string)($_POST['student_id'] ?? ''));
$allow = (int)($_POST['allow'] ?? 0) === 1 ? 1 : 0;

if ($student_id === '') {
    echo json_encode(['success' => false, 'message' => 'Missing student ID']);
    exit;
}

try {
    $stmt = $pdo->prepare("UPDATE students SET allow_other_as_elective = ? WHERE student_id = ?");
    $stmt->execute([$allow, $student_id]);
    echo json_encode(['success' => true, 'message' => 'อัปเดตสิทธิ์สำเร็จ']);
} catch (Exception $e) {
    error_log("api_toggle_allow_other error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปเดตข้อมูล กรุณาลองใหม่อีกครั้ง']);
}

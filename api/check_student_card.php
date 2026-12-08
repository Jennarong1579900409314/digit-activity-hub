<?php
require_once '../config/database.php';
require_once '../config/security.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_api_rate_limit($ip, 'check_card', 20)) {
        echo json_encode(['success' => false, 'message' => 'คุณตรวจสอบข้อมูลถี่เกินไป กรุณารอสักครู่แล้วลองใหม่']);
        exit;
    }

    $sid = trim($_POST['student_id'] ?? '');
    
    if (empty($sid)) {
        echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสนักศึกษา']);
        exit;
    }
    
    $stmt = $pdo->prepare("SELECT student_id, first_name, last_name FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$sid]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        $isOwnerOrAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)
            || (trim((string)($_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? '')) === (string)$student['student_id']);
        $rawLast = trim((string)($student['last_name'] ?? ''));
        $student['last_name'] = $isOwnerOrAdmin
            ? $rawLast
            : ($rawLast !== '' ? mb_substr($rawLast, 0, 1, 'UTF-8') . '***' : '');
        echo json_encode(['success' => true, 'data' => $student]);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสนักศึกษานี้ในระบบ กรุณาตรวจสอบอีกครั้ง']);
    }
}

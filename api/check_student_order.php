<?php
require_once '../config/database.php';
require_once '../config/security.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
    if (!check_api_rate_limit($ip, 'check_order', 20)) {
        echo json_encode(['success' => false, 'message' => 'คุณตรวจสอบข้อมูลถี่เกินไป กรุณารอสักครู่แล้วลองใหม่']);
        exit;
    }

    $search_id = trim($_POST['search_id'] ?? '');
    
    if (empty($search_id)) {
        echo json_encode(['success' => false, 'message' => 'กรุณากรอกรหัสนักศึกษา หรือบาร์โค้ด']);
        exit;
    }
    
    $digits = preg_replace('/\D+/', '', $search_id);
    $cid_lookup = (strlen($digits) === 13) ? cid_lookup_hash($digits) : $search_id;

    // Check if this student exists in DB (by student_id, cid, or cid_hash)
    $stmt = $pdo->prepare("SELECT student_id, first_name FROM students WHERE (student_id = ? OR cid = ? OR cid_hash = ?) AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$search_id, $search_id, $cid_lookup]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($student) {
        echo json_encode([
            'success' => true, 
            'student_id' => $student['student_id'],
            'first_name' => $student['first_name']
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูล หรือรหัสนักศึกษาไม่ถูกต้อง']);
    }
}

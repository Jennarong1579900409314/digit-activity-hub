<?php
header('Content-Type: application/json; charset=utf-8');

try {
    require_once __DIR__ . '/../config/security.php';
    require_once __DIR__ . '/../config/database.php';

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $ip_address = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: null) : ($_SERVER['REMOTE_ADDR'] ?? null);
    if (!check_api_rate_limit($ip_address, 'feedback', 5)) {
        throw new Exception('คุณส่งข้อเสนอแนะถี่เกินไป กรุณารอสักครู่แล้วลองใหม่');
    }

    $input = json_decode(file_get_contents('php://input'), true);
    
    $rating = isset($input['rating']) ? (int)$input['rating'] : 0;
    $comment = isset($input['comment']) ? mb_substr(trim((string)$input['comment']), 0, 1000, 'UTF-8') : '';
    $student_id = $_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? null;

    if ($rating < 1 || $rating > 5) {
        throw new Exception('กรุณาเลือกระดับคะแนนความพึงพอใจ');
    }

    try {
        $stmt = $pdo->prepare("INSERT INTO system_feedback (rating, comment, student_id, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$rating, $comment, $student_id, $ip_address]);
    } catch (PDOException $dbEx) {
        // Only create table if it does not exist yet (SQLSTATE 42S02)
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS system_feedback (
                id INT AUTO_INCREMENT PRIMARY KEY,
                rating INT NOT NULL,
                comment TEXT,
                student_id VARCHAR(20) DEFAULT NULL,
                ip_address VARCHAR(45) DEFAULT NULL,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        ");
        $stmt = $pdo->prepare("INSERT INTO system_feedback (rating, comment, student_id, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$rating, $comment, $student_id, $ip_address]);
    }

    echo json_encode(['success' => true, 'message' => 'บันทึกข้อมูลสำเร็จ ขอบคุณสำหรับคำติชมครับ']);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

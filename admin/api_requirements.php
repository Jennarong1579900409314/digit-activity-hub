<?php
require_once '../config/security.php';
header('Content-Type: application/json');

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once '../config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? ($data['csrf_token'] ?? '');
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'CSRF Token validation failed. Request blocked.']);
        exit;
    }
    
    if (!$data || !isset($data['program_type'])) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        exit;
    }
    
    $program_type = $data['program_type'];
    $mandatory_count = (int)($data['mandatory_count'] ?? 0);
    $elective_count = (int)($data['elective_count'] ?? 0);
    $mandatory_list = $data['mandatory_list'] ?? [];
    $elective_list = $data['elective_list'] ?? [];
    
    // Clean up lists (remove empty strings)
    $mandatory_list = array_values(array_filter(array_map('trim', $mandatory_list)));
    $elective_list = array_values(array_filter(array_map('trim', $elective_list)));

    try {
        $stmt = $pdo->prepare("
            UPDATE activity_requirements 
            SET mandatory_count = ?, 
                elective_count = ?, 
                mandatory_list = ?, 
                elective_list = ? 
            WHERE program_type = ?
        ");
        
        $stmt->execute([
            $mandatory_count,
            $elective_count,
            json_encode($mandatory_list, JSON_UNESCAPED_UNICODE),
            json_encode($elective_list, JSON_UNESCAPED_UNICODE),
            $program_type
        ]);
        
        echo json_encode(['success' => true, 'message' => 'บันทึกข้อมูลสำเร็จ']);
    } catch (PDOException $e) {
        error_log("Failed to update requirements: " . $e->getMessage());
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        $stmt = $pdo->query("SELECT * FROM activity_requirements");
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $data = [];
        foreach ($results as $row) {
            $data[$row['program_type']] = [
                'mandatory_count' => (int)$row['mandatory_count'],
                'elective_count' => (int)$row['elective_count'],
                'mandatory_list' => json_decode($row['mandatory_list'], true) ?: [],
                'elective_list' => json_decode($row['elective_list'], true) ?: []
            ];
        }
        
        echo json_encode(['success' => true, 'data' => $data]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
}

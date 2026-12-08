<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once '../../config/database.php';
require_once '../../config/app.php';

// Handle Delete Card Action (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_card') {
    header('Content-Type: application/json; charset=utf-8');
    
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        echo json_encode(['status' => 'error', 'message' => 'ความปลอดภัยไม่ถูกต้อง (CSRF Token ไม่ถูกต้องหรือหมดอายุ)']);
        exit;
    }
    
    $studentId = trim($_POST['student_id'] ?? '');
    if (empty($studentId)) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบรหัสนักศึกษา']);
        exit;
    }
    
    // Fetch student to get existing profile_image
    $stmt = $pdo->prepare("SELECT student_id, first_name, last_name, profile_image FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$studentId]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$student) {
        echo json_encode(['status' => 'error', 'message' => 'ไม่พบข้อมูลนักศึกษาในระบบ']);
        exit;
    }
    
    // Delete image file from server if exists
    if (!empty($student['profile_image'])) {
        $photoPath = dirname(__DIR__, 2) . '/uploads/profiles/' . $student['profile_image'];
        if (file_exists($photoPath) && is_file($photoPath)) {
            @unlink($photoPath);
        }
    }
    
    // Reset card fields
    $upd = $pdo->prepare("UPDATE students SET profile_image = NULL, nickname = NULL WHERE student_id = ?");
    $upd->execute([$studentId]);
    
    echo json_encode([
        'status' => 'success', 
        'message' => 'ลบบัตรแนะนำตัวของ ' . $student['first_name'] . ' ' . $student['last_name'] . ' สำเร็จแล้ว'
    ]);
    exit;
}

$major = $_GET['major'] ?? '';
$program_type = $_GET['program_type'] ?? 'ภาคปกติ';

// Self-healing: Ensure 'nickname' column exists
try {
    $pdo->exec("ALTER TABLE students ADD COLUMN nickname VARCHAR(100) DEFAULT NULL AFTER last_name");
} catch (Exception $e) {}

// Fetch all students for this major who have a profile image set
$progExpr = "CASE WHEN TRIM(COALESCE(NULLIF(program_type, ''), 'ภาคปกติ')) IN ('ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน') THEN 'ภาคเทียบโอน 4 ปี' ELSE TRIM(COALESCE(NULLIF(program_type, ''), 'ภาคปกติ')) END";
$normalizedProgType = in_array(trim($program_type), ['ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน'], true) ? 'ภาคเทียบโอน 4 ปี' : trim($program_type ?: 'ภาคปกติ');
$sql = "SELECT student_id, first_name, last_name, nickname, major, program_type, profile_image 
        FROM students 
        WHERE TRIM(major) = ? AND {$progExpr} = ? AND is_deleted = 0 AND profile_image IS NOT NULL AND profile_image != ''
        ORDER BY student_id ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute([$major, $normalizedProgType]);
$students = $stmt->fetchAll(PDO::FETCH_ASSOC);

$compliments = [
    "น่ารักฝุดๆ ไปเลย! 💖", "รอยยิ้มละลายใจมาก 😊", "เฟรชชี่คนนี้น่ารักจัง",
    "สดใสกว่าพระอาทิตย์ก็คนนี้แหละ ☀️", "ออร่าความน่ารักกระจาย ✨", "สวยหล่อทะลุจอเลย!",
    "พกความน่ารักมาเต็มกระเป๋า 🎒", "คิ้วท์ตี้เฟรชชี่ตัวท็อป 🌟", "หน้าตาดีแถมมีสไตล์ 😎"
];

require_once '../views/cards_print.php';
?>

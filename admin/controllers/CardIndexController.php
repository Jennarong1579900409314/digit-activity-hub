<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once '../../config/database.php';
require_once '../../config/app.php';

// Handle Toggle Freshman Service Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'toggle_freshman_service') {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $_SESSION['flash_error'] = "พบข้อผิดพลาดด้านความปลอดภัย (CSRF Token ไม่ถูกต้อง) กรุณารีเฟรชแล้วลองใหม่";
        header("Location: ./");
        exit;
    }

    $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
    $res = $stmt->fetchColumn();
    $globalSettings = $res ? json_decode($res, true) : [];
    
    $globalSettings['isFreshmanServiceOpen'] = isset($_POST['is_open']) ? true : false;
    
    $upd = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('global_settings', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
    $upd->execute([json_encode($globalSettings)]);
    
    $_SESSION['flash_msg'] = "บันทึกสถานะเปิด/ปิดศูนย์บริการปี 1 เรียบร้อยแล้ว";
    header("Location: ./");
    exit;
}

// Handle Delete Major or Reset Major Cards Action (AJAX)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && in_array($_POST['action'], ['delete_major', 'delete_major_cards'], true)) {
    header('Content-Type: application/json; charset=utf-8');
    
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        echo json_encode(['status' => 'error', 'message' => 'ความปลอดภัยไม่ถูกต้อง (CSRF Token ไม่ถูกต้องหรือหมดอายุ)']);
        exit;
    }

    $major = trim($_POST['major'] ?? '');
    $program_type = trim($_POST['program_type'] ?? 'ภาคปกติ');
    $deleteType = trim($_POST['delete_type'] ?? ($_POST['action'] === 'delete_major' ? 'delete_major' : 'reset_cards'));
    $normalizedProgType = in_array($program_type, ['ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน'], true) ? 'ภาคเทียบโอน 4 ปี' : ($program_type ?: 'ภาคปกติ');
    
    $progExpr = "CASE WHEN TRIM(COALESCE(NULLIF(program_type, ''), 'ภาคปกติ')) IN ('ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน') THEN 'ภาคเทียบโอน 4 ปี' ELSE TRIM(COALESCE(NULLIF(program_type, ''), 'ภาคปกติ')) END";

    // 1. Fetch all student profile photos in this major to delete from server disk
    $stmt = $pdo->prepare("SELECT profile_image FROM students WHERE TRIM(major) = ? AND {$progExpr} = ? AND is_deleted = 0 AND profile_image IS NOT NULL AND profile_image != ''");
    $stmt->execute([$major, $normalizedProgType]);
    $photos = $stmt->fetchAll(PDO::FETCH_COLUMN);

    $deletedFiles = 0;
    foreach ($photos as $photo) {
        if (!empty($photo)) {
            $photoPath = dirname(__DIR__, 2) . '/uploads/profiles/' . $photo;
            if (file_exists($photoPath) && is_file($photoPath)) {
                @unlink($photoPath);
                $deletedFiles++;
            }
        }
    }

    if ($deleteType === 'delete_major') {
        // Soft delete all students of this major (is_deleted = 1)
        $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM students WHERE TRIM(major) = ? AND {$progExpr} = ? AND is_deleted = 0");
        $stmtCount->execute([$major, $normalizedProgType]);
        $affected = (int)$stmtCount->fetchColumn();

        $upd = $pdo->prepare("UPDATE students SET is_deleted = 1, profile_image = NULL, nickname = NULL WHERE TRIM(major) = ? AND {$progExpr} = ? AND is_deleted = 0");
        $upd->execute([$major, $normalizedProgType]);

        echo json_encode([
            'status' => 'success',
            'action_taken' => 'delete_major',
            'message' => "ลบสาขา {$major} ({$normalizedProgType}) จำนวน {$affected} คนเรียบร้อยแล้ว",
            'affected' => $affected
        ]);
        exit;
    } else {
        // Reset only digital cards
        $upd = $pdo->prepare("UPDATE students SET profile_image = NULL, nickname = NULL WHERE TRIM(major) = ? AND {$progExpr} = ? AND is_deleted = 0");
        $upd->execute([$major, $normalizedProgType]);
        $resetCount = count($photos);

        echo json_encode([
            'status' => 'success',
            'action_taken' => 'reset_cards',
            'message' => "ล้างข้อมูลบัตรแนะนำตัวของสาขา {$major} ({$normalizedProgType}) จำนวน {$resetCount} ใบเรียบร้อยแล้ว",
            'reset_count' => $resetCount
        ]);
        exit;
    }
}

// Fetch Global Settings
$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
$res = $stmt->fetchColumn();
$globalSettings = $res ? json_decode($res, true) : [];
$isFreshmanServiceOpen = isset($globalSettings['isFreshmanServiceOpen']) ? filter_var($globalSettings['isFreshmanServiceOpen'], FILTER_VALIDATE_BOOLEAN) : true;

// Self-healing: Clean up inconsistent spacing in major names to prevent duplicates
try {
    // Fix spaces around parentheses e.g. "กราฟิกดีไซน์(สื่อศิลปะ...)" vs "กราฟิกดีไซน์ (สื่อศิลปะ...)"
    $pdo->exec("UPDATE students SET major = REPLACE(major, ' (', '(')");
    $pdo->exec("UPDATE students SET major = REPLACE(major, '(', ' (')");
    $pdo->exec("UPDATE students SET major = REPLACE(major, '( ', '(')");
    
    // Explicitly merge major variants into canonical major names
    $pdo->exec("UPDATE students SET major = 'สื่อศิลปะและการออกแบบ' WHERE major IN ('ศิลปะและการออกแบบ', 'สื่อกราฟิกดีไซน์', 'กราฟิกดีไซน์ (สื่อศิลปะและการออกแบบ)')");
    $pdo->exec("UPDATE students SET major = 'สื่อศิลปะและการออกแบบ' WHERE major LIKE 'กราฟิกดีไซน์%' AND major LIKE '%สื่อศิลปะและการออกแบบ%'");
    
    $pdo->exec("UPDATE students SET major = 'เทคโนโลยีสื่อดิจิทัล' WHERE major = 'กราฟิกดีไซน์ (เทคโนโลยีสื่อดิจิทัล)'");
    $pdo->exec("UPDATE students SET major = 'เทคโนโลยีสื่อดิจิทัล' WHERE major LIKE 'กราฟิกดีไซน์%' AND major LIKE '%เทคโนโลยีสื่อดิจิทัล%'");
    
    $pdo->exec("UPDATE students SET major = 'เทคโนโลยีสารสนเทศ' WHERE major = 'เทคโนโลยีสานสนเทศ'");
    $pdo->exec("UPDATE students SET major = 'เทคโนโลยีสารสนเทศ' WHERE major LIKE 'เทคโนโลยีสารสนเทศ%' AND major NOT LIKE '%สื่อสาร%' AND major NOT LIKE '%(%)%'");
    
    // Fix zero-width spaces, invisible characters, or non-breaking spaces
    $pdo->exec("UPDATE students SET major = REPLACE(major, ' ', ' ')");
    $pdo->exec("UPDATE students SET major = REPLACE(major, _utf8mb4 0xE2808B, '')");
    $pdo->exec("UPDATE students SET major = REPLACE(major, '\r', '')");
    $pdo->exec("UPDATE students SET major = REPLACE(major, '\n', '')");
    
    // Reduce multiple spaces to single spaces
    $pdo->exec("UPDATE students SET major = REPLACE(major, '  ', ' ')");
    $pdo->exec("UPDATE students SET major = REPLACE(major, '  ', ' ')");
    
    // Trim ends
    $pdo->exec("UPDATE students SET major = TRIM(major)");
} catch (Exception $e) {}

// Fetch summary of students by major
$progExpr = "CASE WHEN TRIM(COALESCE(NULLIF(program_type, ''), 'ภาคปกติ')) IN ('ภาคเทียบโอน', 'ภาคเทียบโอน 4 ปี', 'เทียบโอน') THEN 'ภาคเทียบโอน 4 ปี' ELSE TRIM(COALESCE(NULLIF(program_type, ''), 'ภาคปกติ')) END";
$stmt = $pdo->query("SELECT {$progExpr} as program_type, TRIM(major) as major, COUNT(*) as total_students, SUM(CASE WHEN profile_image IS NOT NULL AND profile_image != '' THEN 1 ELSE 0 END) as ready_cards 
                     FROM students WHERE is_deleted = 0 
                     AND {$progExpr} IN ('ภาคปกติ', 'ภาคเทียบโอน 4 ปี')
                     GROUP BY {$progExpr}, TRIM(major) 
                     ORDER BY program_type ASC, major ASC");
$majors = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = "จัดการบัตรแนะนำตัว (Digital Card)";

require_once '../views/cards_index.php';
?>

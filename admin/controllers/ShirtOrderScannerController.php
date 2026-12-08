<?php
require_once '../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once '../../config/database.php';

// Run one-time schema check (cached so ALTER TABLE does not fire on every page load)
$shirtColFlag = __DIR__ . '/../../cache/shirt_payment_date_v1.php';
if (!is_file($shirtColFlag)) {
    try {
        $checkCol = $pdo->query("SHOW COLUMNS FROM `shirt_orders` LIKE 'payment_date'");
        if (!$checkCol || !$checkCol->fetch()) {
            $pdo->exec("ALTER TABLE shirt_orders ADD COLUMN payment_date DATE DEFAULT NULL AFTER status");
        }
        @file_put_contents($shirtColFlag, "<?php exit; ?>\n" . date('c'), LOCK_EX);
    } catch (Exception $e) {}
}

// Handle AJAX Request for fetching order
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'fetch_order') {
    header('Content-Type: application/json');
    $order_no = trim((string)($_POST['order_no'] ?? ''));
    
    $stmt = $pdo->prepare("SELECT o.*, s.first_name, s.last_name, s.major, s.program_type 
                           FROM shirt_orders o 
                           JOIN students s ON o.student_id = s.student_id 
                           WHERE o.order_no = ? LIMIT 1");
    $stmt->execute([$order_no]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($order) {
        echo json_encode(['success' => true, 'order' => $order]);
    } else {
        echo json_encode(['success' => false, 'message' => 'ไม่พบข้อมูลใบเสร็จเลขที่: ' . htmlspecialchars($order_no, ENT_QUOTES, 'UTF-8')]);
    }
    exit;
}

// Handle AJAX Request for updating status (CSRF Protected)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!verify_csrf_token($token)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'CSRF Token validation failed. Request blocked.']);
        exit;
    }

    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = trim((string)($_POST['status'] ?? ''));
    $allowed_statuses = ['paid', 'ready', 'completed'];
    if ($order_id <= 0 || !in_array($new_status, $allowed_statuses, true)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'ข้อมูลคำสั่งซื้อหรือสถานะไม่ถูกต้อง']);
        exit;
    }
    $payment_date = $_POST['payment_date'] ?? null;
    
    if ($new_status === 'paid' && !empty($payment_date)) {
        $stmt = $pdo->prepare("UPDATE shirt_orders SET status = ?, payment_date = ?, updated_at = NOW() WHERE id = ?");
        $success = $stmt->execute([$new_status, $payment_date, $order_id]);
    } else {
        $stmt = $pdo->prepare("UPDATE shirt_orders SET status = ?, updated_at = NOW() WHERE id = ?");
        $success = $stmt->execute([$new_status, $order_id]);
    }
    
    if($success) {
        echo json_encode(['success' => true, 'message' => 'อัปเดตสถานะสำเร็จ']);
    } else {
        echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดในการอัปเดต']);
    }
    exit;
}

require_once '../views/shirt_orders_scanner.php';
?>

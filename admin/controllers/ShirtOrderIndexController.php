<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';
require_once __DIR__ . '/../../includes/thai_baht_helper.php';

// Auto-create shirt_orders table if it doesn't exist
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS shirt_orders (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_no VARCHAR(20) NOT NULL UNIQUE,
            student_id VARCHAR(20) NOT NULL,
            polo_size VARCHAR(10) DEFAULT NULL,
            polo_qty INT DEFAULT 0,
            activity_size VARCHAR(10) DEFAULT NULL,
            activity_qty INT DEFAULT 0,
            total_amount DECIMAL(10,2) DEFAULT 0,
            status ENUM('pending_payment', 'paid', 'producing', 'ready', 'completed', 'cancelled') DEFAULT 'pending_payment',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY (student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (Exception $e) {}

// Handle Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($token)) {
        $_SESSION['flash_error'] = "พบข้อผิดพลาดด้านความปลอดภัย (CSRF Token ไม่ถูกต้อง) กรุณารีเฟรชแล้วลองใหม่";
        header("Location: ./");
        exit;
    }

    if ($_POST['action'] === 'update_status') {
        $allowedStatuses = ['pending_payment', 'paid', 'producing', 'ready', 'completed', 'cancelled'];
        $order_id = (int)($_POST['order_id'] ?? 0);
        $new_status = trim($_POST['status'] ?? '');
        
        if ($order_id > 0 && in_array($new_status, $allowedStatuses, true)) {
            $stmt = $pdo->prepare("UPDATE shirt_orders SET status = ?, updated_at = NOW() WHERE id = ?");
            if ($stmt->execute([$new_status, $order_id])) {
                $_SESSION['flash_msg'] = "อัปเดตสถานะเป็น " . htmlspecialchars($new_status) . " เรียบร้อยแล้ว";
            }
        }
        header("Location: ./");
        exit;
    } elseif ($_POST['action'] === 'update_order_amount') {
        $order_id = (int)($_POST['order_id'] ?? 0);
        $new_amount = floatval($_POST['total_amount'] ?? -1);
        
        $polo_size = trim($_POST['polo_size'] ?? '');
        $polo_qty = isset($_POST['polo_qty']) && $_POST['polo_qty'] !== '' ? max(0, (int)$_POST['polo_qty']) : null;
        $activity_size = trim($_POST['activity_size'] ?? '');
        $activity_qty = isset($_POST['activity_qty']) && $_POST['activity_qty'] !== '' ? max(0, (int)$_POST['activity_qty']) : null;

        if ($order_id > 0 && $new_amount >= 0) {
            $stmt = $pdo->prepare("SELECT order_no, student_id FROM shirt_orders WHERE id = ? LIMIT 1");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($order) {
                if ($polo_qty !== null && $activity_qty !== null && $polo_size !== '' && $activity_size !== '') {
                    $upd = $pdo->prepare("UPDATE shirt_orders SET total_amount = ?, polo_size = ?, polo_qty = ?, activity_size = ?, activity_qty = ?, updated_at = NOW() WHERE id = ?");
                    $upd->execute([$new_amount, $polo_size, $polo_qty, $activity_size, $activity_qty, $order_id]);
                } else {
                    $upd = $pdo->prepare("UPDATE shirt_orders SET total_amount = ?, updated_at = NOW() WHERE id = ?");
                    $upd->execute([$new_amount, $order_id]);
                }
                $_SESSION['flash_msg'] = "บันทึกจำนวนเงินสำหรับบิล " . htmlspecialchars($order['order_no']) . " เป็น ฿" . number_format($new_amount, 2) . " เรียบร้อยแล้ว (เชื่อมต่อกับใบเสร็จแล้ว)";
            } else {
                $_SESSION['flash_error'] = "ไม่พบข้อมูลคำสั่งจองที่ต้องการแก้ไข";
            }
        } else {
            $_SESSION['flash_error'] = "กรุณาระบุจำนวนเงินที่ถูกต้อง (ต้องไม่น้อยกว่า 0 บาท)";
        }
        header("Location: ./");
        exit;
    } elseif ($_POST['action'] === 'delete_order') {
        $order_id = (int)($_POST['order_id'] ?? 0);
        if ($order_id > 0) {
            $stmt = $pdo->prepare("DELETE FROM shirt_orders WHERE id = ?");
            if ($stmt->execute([$order_id])) {
                $_SESSION['flash_msg'] = "ลบคำสั่งจองเรียบร้อยแล้ว";
            }
        }
        header("Location: ./");
        exit;
    } elseif ($_POST['action'] === 'toggle_shop') {
        $stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
        $res = $stmt->fetchColumn();
        $globalSettings = $res ? json_decode($res, true) : [];
        
        $globalSettings['isShirtShopOpen'] = isset($_POST['is_open']) ? true : false;
        
        $upd = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('global_settings', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $upd->execute([json_encode($globalSettings)]);
        
        $_SESSION['flash_msg'] = "บันทึกสถานะระบบสั่งจองเสื้อเรียบร้อยแล้ว";
        header("Location: ./");
        exit;
    } elseif ($_POST['action'] === 'save_showcase') {
        // Fetch current showcase settings
        $stmtShow = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'shirt_showcase_settings'");
        $rawShow = $stmtShow->fetchColumn();
        $showcase = $rawShow ? json_decode($rawShow, true) : [
            'polo' => ['name' => '1. โปโลคณะ', 'price' => 250, 'desc' => 'เสื้อโปโลทางการ คณะเทคโนโลยีดิจิทัล', 'images' => []],
            'activity' => ['name' => '2. เสื้อกิจกรรม', 'price' => 250, 'desc' => 'เสื้อยืดกิจกรรม คณะเทคโนโลยีดิจิทัล', 'images' => []]
        ];

        $showcase['polo']['name'] = trim($_POST['polo_name'] ?? '1. โปโลคณะ');
        $showcase['polo']['price'] = max(0, floatval($_POST['polo_price'] ?? 250));
        $showcase['polo']['desc'] = trim($_POST['polo_desc'] ?? '');

        $showcase['activity']['name'] = trim($_POST['activity_name'] ?? '2. เสื้อกิจกรรม');
        $showcase['activity']['price'] = max(0, floatval($_POST['activity_price'] ?? 250));
        $showcase['activity']['desc'] = trim($_POST['activity_desc'] ?? '');

        // Handle image removals if requested
        if (!empty($_POST['remove_images']) && is_array($_POST['remove_images'])) {
            foreach ($_POST['remove_images'] as $type => $imgsToRemove) {
                if (isset($showcase[$type]['images']) && is_array($imgsToRemove)) {
                    $showcase[$type]['images'] = array_values(array_filter($showcase[$type]['images'], function($img) use ($imgsToRemove) {
                        return !in_array($img, $imgsToRemove, true);
                    }));
                }
            }
        }

        // Upload directory
        $uploadDir = __DIR__ . '/../../uploads/shirts/';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $saveValidatedShirtImages = function (array $filesGroup, string $prefix, string $uploadDir): array {
            $savedPaths = [];
            if (empty($filesGroup['name'][0]) || !is_array($filesGroup['tmp_name'])) {
                return $savedPaths;
            }
            $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            foreach ($filesGroup['tmp_name'] as $tmpPath) {
                if (!$tmpPath || !is_uploaded_file($tmpPath)) {
                    continue;
                }
                $imgInfo = @getimagesize($tmpPath);
                $mime = $finfo->file($tmpPath);
                if (!$imgInfo || !isset($mimeMap[$mime])) {
                    continue;
                }
                $newFileName = $prefix . time() . '_' . bin2hex(random_bytes(4)) . '.' . $mimeMap[$mime];
                if (move_uploaded_file($tmpPath, $uploadDir . $newFileName)) {
                    $savedPaths[] = 'uploads/shirts/' . $newFileName;
                }
            }
            return $savedPaths;
        };

        $showcase['polo']['images'] = array_merge($showcase['polo']['images'], $saveValidatedShirtImages($_FILES['polo_images'] ?? [], 'polo_', $uploadDir));
        $showcase['activity']['images'] = array_merge($showcase['activity']['images'], $saveValidatedShirtImages($_FILES['activity_images'] ?? [], 'act_', $uploadDir));

        $upd = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('shirt_showcase_settings', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
        $upd->execute([json_encode($showcase, JSON_UNESCAPED_UNICODE)]);

        $_SESSION['flash_msg'] = "บันทึกการตั้งค่าแบบเสื้อและรูปภาพตัวอย่างเรียบร้อยแล้ว";
        header("Location: ./");
        exit;
    }
}

// Fetch global settings for shirt shop
$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
$res = $stmt->fetchColumn();
$globalSettings = $res ? json_decode($res, true) : [];
$isShirtShopOpen = isset($globalSettings['isShirtShopOpen']) ? filter_var($globalSettings['isShirtShopOpen'], FILTER_VALIDATE_BOOLEAN) : false;

// Fetch Showcase Settings (Images, Prices, Names)
$stmtShowcase = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'shirt_showcase_settings'");
$rawShowcase = $stmtShowcase->fetchColumn();
$shirtShowcase = $rawShowcase ? json_decode($rawShowcase, true) : [
    'polo' => [
        'name' => '1. โปโลคณะ',
        'price' => 250,
        'desc' => 'เสื้อโปโลทางการ คณะเทคโนโลยีดิจิทัล • ผ้า Micro Dry-Tech 240gsm',
        'images' => []
    ],
    'activity' => [
        'name' => '2. เสื้อกิจกรรม',
        'price' => 250,
        'desc' => 'เสื้อยืดกิจกรรม คณะเทคโนโลยีดิจิทัล • ผ้า Cotton Comb 100%',
        'images' => []
    ]
];
$polo_unit_price = floatval($shirtShowcase['polo']['price'] ?? 250);
$act_unit_price  = floatval($shirtShowcase['activity']['price'] ?? 250);

// Fetch basic stats
$stats = $pdo->query("SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'pending_payment' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid,
    SUM(CASE WHEN status != 'pending_payment' AND status != 'cancelled' THEN total_amount ELSE 0 END) as revenue
FROM shirt_orders")->fetch(PDO::FETCH_ASSOC);

// Fetch summary by size
// Polo
$polo_sizes = $pdo->query("SELECT polo_size, SUM(polo_qty) as qty FROM shirt_orders WHERE polo_qty > 0 AND status != 'cancelled' GROUP BY polo_size")->fetchAll(PDO::FETCH_ASSOC);
// Activity
$act_sizes = $pdo->query("SELECT activity_size, SUM(activity_qty) as qty FROM shirt_orders WHERE activity_qty > 0 AND status != 'cancelled' GROUP BY activity_size")->fetchAll(PDO::FETCH_ASSOC);

// Fetch summary by major
$major_summary = $pdo->query("SELECT COALESCE(s.program_type, 'ภาคปกติ') as program_type, s.major, SUM(o.polo_qty) as total_polo, SUM(o.activity_qty) as total_activity 
                              FROM shirt_orders o 
                              JOIN students s ON o.student_id = s.student_id 
                              WHERE o.status != 'cancelled' 
                              GROUP BY program_type, s.major
                              ORDER BY program_type ASC, s.major ASC")->fetchAll(PDO::FETCH_ASSOC);

// Fetch all orders with student info
$search = $_GET['q'] ?? '';
$status_filter = $_GET['status'] ?? '';

$sql = "SELECT o.*, s.first_name, s.last_name, s.major, s.program_type 
        FROM shirt_orders o 
        JOIN students s ON o.student_id = s.student_id 
        WHERE 1=1";
$params = [];

if ($search) {
    $sql .= " AND (o.order_no LIKE ? OR o.student_id LIKE ? OR s.first_name LIKE ?)";
    $params[] = "%$search%"; $params[] = "%$search%"; $params[] = "%$search%";
}
if ($status_filter) {
    $sql .= " AND o.status = ?";
    $params[] = $status_filter;
}

$sql .= " ORDER BY o.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);

$status_badges = [
    'pending_payment' => '<span class="px-2.5 py-1 bg-amber-100 text-amber-700 rounded-lg text-xs font-bold border border-amber-200">รอรับเงิน</span>',
    'paid' => '<span class="px-2.5 py-1 bg-green-100 text-green-700 rounded-lg text-xs font-bold border border-green-200">ชำระแล้ว</span>',
    'producing' => '<span class="px-2.5 py-1 bg-blue-100 text-blue-700 rounded-lg text-xs font-bold border border-blue-200">กำลังผลิต</span>',
    'ready' => '<span class="px-2.5 py-1 bg-purple-100 text-purple-700 rounded-lg text-xs font-bold border border-purple-200">พร้อมรับ</span>',
    'completed' => '<span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-bold border border-slate-200">รับแล้ว (เสร็จสิ้น)</span>',
];

$pageTitle = "จัดการสั่งจองเสื้อคณะ";

require_once __DIR__ . '/../views/shirt_orders_index.php';
?>

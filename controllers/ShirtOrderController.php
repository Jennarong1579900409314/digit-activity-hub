<?php
// Extracted Functions
if (!function_exists('formatDateThaiFull')) {
function formatDateThaiFull($timestamp) {
    if (!$timestamp) return '';
    $months = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
    $d = date('j', $timestamp);
    $m = $months[date('n', $timestamp)];
    $y = date('Y', $timestamp) + 543;
    $time = date('H:i', $timestamp);
    return "$d $m $y $time น.";
}
}

class ShirtOrderController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $pdo = $this->pdo;
        
require_once __DIR__ . '/../config/security.php';
require_once 'config/database.php';
require_once 'config/app.php';
require_once 'includes/maintenance_check.php';
require_once 'includes/thai_baht_helper.php';
$csrfToken = generate_csrf_token();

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

// Fetch Shop Setting
$stmt = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
$res = $stmt->fetchColumn();
$globalSettings = $res ? json_decode($res, true) : [];
$isShirtShopOpen = isset($globalSettings['isShirtShopOpen']) ? filter_var($globalSettings['isShirtShopOpen'], FILTER_VALIDATE_BOOLEAN) : false;

// Fetch Showcase Settings (Images, Prices, Names)
$stmtShowcase = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'shirt_showcase_settings'");
$rawShowcase = $stmtShowcase->fetchColumn();
if ($rawShowcase) {
    $shirtShowcase = json_decode($rawShowcase, true);
} else {
    $shirtShowcase = [
        'polo' => [
            'name' => '1. โปโลคณะ (Official Polo)',
            'price' => 280,
            'desc' => 'เสื้อโปโลทางการ คณะเทคโนโลยีดิจิทัล • ผ้า Micro Dry-Tech 240gsm นุ่ม เบา ระบายอากาศดีเยี่ยม',
            'images' => ['uploads/shirts/polo_1794536128_8da498e4.jpg']
        ],
        'activity' => [
            'name' => '2. เสื้อกิจกรรม (Activity T-Shirt)',
            'price' => 250,
            'desc' => 'เสื้อยืดกิจกรรม คณะเทคโนโลยีดิจิทัล • ผ้า Cotton Comb 100% สัมผัสนุ่ม สกรีนคมชัด',
            'images' => ['uploads/shirts/act_1794536138_c03289e4.jpg']
        ]
    ];
    try {
        $initJson = json_encode($shirtShowcase, JSON_UNESCAPED_UNICODE);
        $stmtInit = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('shirt_showcase_settings', ?) ON DUPLICATE KEY UPDATE setting_value = ?");
        $stmtInit->execute([$initJson, $initJson]);
    } catch (Exception $e) {
        // Fallback gracefully
    }
}
$polo_unit_price = floatval($shirtShowcase['polo']['price'] ?? 280);
$act_unit_price  = floatval($shirtShowcase['activity']['price'] ?? 250);

$student_id = $_GET['student_id'] ?? ($_POST['student_id'] ?? '');
$search_id = trim($_GET['search_id'] ?? '');

$student = null;
$order = null;
$error = '';
$success = '';

if ($search_id) {
    // Check if this student exists in DB
    $stmt = $pdo->prepare("SELECT student_id FROM students WHERE student_id = ? OR cid = ? LIMIT 1");
    $stmt->execute([$search_id, $search_id]);
    $found = $stmt->fetchColumn();
    if ($found) {
        header("Location: shirt_order.php?student_id=" . $found);
        exit;
    } else {
        $error = 'ไม่พบข้อมูลการสั่งจอง หรือรหัสนักศึกษาไม่ถูกต้อง';
    }
}

// Check student existence
$isShirtOwnerVerified = false;
if ($student_id) {
    $stmt = $pdo->prepare("SELECT student_id, first_name, last_name, email, major, program_type, cid, password FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        $error = 'ไม่พบข้อมูลนักศึกษาในระบบ';
        $student_id = '';
    } else {
        $isShirtOwnerVerified = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)
            || (trim((string)($_SESSION['student_id'] ?? '')) === (string)$student['student_id'])
            || (trim((string)($_SESSION['portfolio_student_id'] ?? '')) === (string)$student['student_id']);

        // Fetch existing order
        $stmt = $pdo->prepare("SELECT * FROM shirt_orders WHERE student_id = ? LIMIT 1");
        $stmt->execute([$student_id]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$order && !$isShirtShopOpen) {
            $error = 'ไม่พบข้อมูลการสั่งจองในระบบ (และขณะนี้ปิดรับการสั่งจองใหม่แล้ว)';
            $student_id = '';
            $student = null;
        }
    }
}

// Handle Form Submission (CSRF + Identity Ownership Verification to prevent IDOR)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student && !$order && $isShirtShopOpen) {
    $postCsrf = (string)($_POST['csrf_token'] ?? '');
    if (!verify_csrf_token($postCsrf)) {
        $error = 'โทเค็นความปลอดภัยไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่อีกครั้ง';
    } else {
        $verifiedIdentity = $isShirtOwnerVerified;
        if (!$verifiedIdentity) {
            $verifyInput = trim((string)($_POST['verify_secret'] ?? ''));
            if ($verifyInput !== '') {
                if (!empty($student['password']) && password_verify($verifyInput, (string)$student['password'])) {
                    $verifiedIdentity = true;
                } else {
                    $decryptedCid = !empty($student['cid']) ? preg_replace('/\D/', '', (string)decrypt_cid($student['cid'])) : '';
                    $cleanVerify = preg_replace('/\D/', '', $verifyInput);
                    if ($decryptedCid !== '' && (
                        (strlen($cleanVerify) === 13 && hash_equals($decryptedCid, $cleanVerify))
                        || (strlen($cleanVerify) === 4 && empty($student['password']) && hash_equals(substr($decryptedCid, -4), $cleanVerify))
                    )) {
                        $verifiedIdentity = true;
                    }
                }
            }
        }
        if (!$verifiedIdentity) {
            $error = !empty($student['password'])
                ? 'กรุณายืนยันตัวตนด้วยรหัสผ่าน e-Portfolio หรือเลขบัตรประชาชน 13 หลักให้ถูกต้องก่อนยืนยันการสั่งจอง'
                : 'กรุณายืนยันตัวตนด้วยเลขบัตรประชาชน 4 หลักสุดท้าย หรือ 13 หลักให้ถูกต้องก่อนยืนยันการสั่งจอง';
        }
    }

    if ($error === '') {
    $validSizes = ['ไม่รับ', 'SS', 'XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL', '7XL', '8XL'];
    $polo_size = trim((string)($_POST['polo_size'] ?? 'ไม่รับ'));
    if (!in_array($polo_size, $validSizes, true)) $polo_size = 'ไม่รับ';
    $polo_qty = max(0, min(10, (int)($_POST['polo_qty'] ?? 0)));
    $activity_size = trim((string)($_POST['activity_size'] ?? 'ไม่รับ'));
    if (!in_array($activity_size, $validSizes, true)) $activity_size = 'ไม่รับ';
    $activity_qty = max(0, min(10, (int)($_POST['activity_qty'] ?? 0)));
    
    if ($polo_size === 'ไม่รับ') $polo_qty = 0;
    if ($activity_size === 'ไม่รับ') $activity_qty = 0;
    
    // Update profile info if submitted (only allowed after ownership verification above)
    $update_program_type = trim($_POST['program_type'] ?? '');
    $update_faculty = trim($_POST['faculty'] ?? '');
    if ($update_faculty === 'ต่างคณะ/บุคคลภายนอก') {
        $update_faculty = trim($_POST['other_faculty'] ?? '');
    }
    
    if (!empty($update_program_type) && !empty($update_faculty) && in_array($update_program_type, ['ภาคปกติ', 'ภาคเทียบโอน 4 ปี'], true)) {
        $upd_stmt = $pdo->prepare("UPDATE students SET program_type = ?, major = ? WHERE student_id = ?");
        $upd_stmt->execute([$update_program_type, $update_faculty, $student_id]);
        
        // Update local student array for receipt rendering
        $student['program_type'] = $update_program_type;
        $student['major'] = $update_faculty;
    }
    
    $total_amount = ($polo_qty * $polo_unit_price) + ($activity_qty * $act_unit_price);
    
    if ($total_amount > 0) {
        // Generate Order No (e.g. ORD-26-XXXX)
        $year_prefix = date('y') + 43; // 2569 -> 69 (actually year is 2026 -> 2569 -> 69. Let's just use current year + 43)
        // More robust:
        $year2 = substr(date('Y') + 543, 2, 2);
        
        $stmt = $pdo->query("SELECT COUNT(*) FROM shirt_orders");
        $count = $stmt->fetchColumn() + 1;
        $order_no = "ORD-" . $year2 . "-" . str_pad($count, 4, '0', STR_PAD_LEFT);
        
        $stmt = $pdo->prepare("INSERT INTO shirt_orders (order_no, student_id, polo_size, polo_qty, activity_size, activity_qty, total_amount, status) VALUES (?, ?, ?, ?, ?, ?, ?, 'pending_payment')");
        if ($stmt->execute([$order_no, $student_id, $polo_size, $polo_qty, $activity_size, $activity_qty, $total_amount])) {
            
            // Send Email Notification
            if (empty($student['email'])) {
                error_log("Shirt Order Email Skipped: No email address found for student " . $student_id);
            } elseif (!filter_var($student['email'], FILTER_VALIDATE_EMAIL)) {
                error_log("Shirt Order Email Skipped: Invalid email format ({$student['email']}) for student " . $student_id);
            } else {
                error_log("Shirt Order Email: Attempting to send to " . $student['email']);
                require_once __DIR__ . '/../includes/mail_helper.php';

                try {
                    // Build HTML Email
                    $emailBody = "<div style='font-family: sans-serif; max-width: 600px; margin: 0 auto; border: 1px solid #e2e8f0; border-radius: 12px; overflow: hidden;'>";
                    $emailBody .= "<div style='background-color: #f97316; padding: 20px; text-align: center; color: white;'>";
                    $emailBody .= "<h1 style='margin: 0; font-size: 24px;'>ยืนยันการสั่งจองเสื้อ</h1>";
                    $emailBody .= "</div>";
                    $emailBody .= "<div style='padding: 30px;'>";
                    $emailBody .= "<p>เรียนคุณ <strong>{$student['first_name']} {$student['last_name']}</strong>,</p>";
                    $emailBody .= "<p>ระบบได้รับคำสั่งจองเสื้อของคุณเรียบร้อยแล้วครับ</p>";
                    $emailBody .= "<div style='margin-bottom: 20px;'>";
                    $emailBody .= "<strong>ขั้นตอนการชำระเงินสด:</strong><br>";
                    $emailBody .= "- นำรหัสการสั่งจอง หรือ ใบเสร็จรับเงิน (ที่ดาวน์โหลดจากระบบ) ไปติดต่อชำระเงิน<br>";
                    $emailBody .= "- กรุณาชำระเงิน <strong>ภายใน 3 วันทำการ</strong><br>";
                    $emailBody .= "- ติดต่อที่ <strong>ห้องฝ่ายกิจการนักศึกษา</strong> (เวลาทำการ 09:00 - 16:30 น.)";
                    $emailBody .= "</div>";
                    
                    $emailBody .= "<div style='background-color: #f8fafc; padding: 20px; border-radius: 8px; margin: 20px 0;'>";
                    $emailBody .= "<h3 style='margin-top: 0;'>รายละเอียดการสั่งจอง:</h3>";
                    $emailBody .= "<p><strong>Order ID:</strong> {$order_no}</p>";
                    $emailBody .= "<ul>";
                    if ($polo_qty > 0) $emailBody .= "<li>โปโลคณะ (Size {$polo_size}) จำนวน {$polo_qty} ตัว</li>";
                    if ($activity_qty > 0) $emailBody .= "<li>เสื้อกิจกรรม (Size {$activity_size}) จำนวน {$activity_qty} ตัว</li>";
                    $emailBody .= "</ul>";
                    $emailBody .= "<h2 style='color: #f97316; border-top: 1px solid #e2e8f0; padding-top: 15px;'>ยอดที่ต้องชำระสุทธิ: ฿" . number_format($total_amount) . "</h2>";
                    $emailBody .= "</div>";
                    
                    $emailBody .= "<p>ขอบคุณที่ใช้บริการครับ<br><strong>ทีมงาน DIGIT.CRRU</strong></p>";
                    $emailBody .= "</div></div>";

                    $emailAlt = "เรียนคุณ {$student['first_name']} {$student['last_name']}\n\nระบบได้รับคำสั่งจองเสื้อของคุณเรียบร้อยแล้วครับ\n\nขั้นตอนการชำระเงินสด:\n- นำรหัสการสั่งจอง หรือ ใบเสร็จรับเงิน ไปติดต่อชำระเงิน\n- กรุณาชำระเงิน ภายใน 3 วันทำการ\n- ติดต่อที่ ห้องฝ่ายกิจการนักศึกษา (เวลาทำการ 09:00 - 16:30 น.)\n\nรายละเอียดการสั่งจอง:\nOrder ID: {$order_no}\nยอดที่ต้องชำระสุทธิ: " . number_format($total_amount) . " บาท\n\nขอบคุณที่ใช้บริการครับ\nทีมงาน DIGIT.CRRU";

                    digit_send_smtp_mail('DIGIT.CRRU Shop', function ($mail) use ($student, $order_no, $emailBody, $emailAlt) {
                        $mail->SMTPDebug = 0;
                        $mail->addAddress($student['email'], $student['first_name'] . ' ' . $student['last_name']);
                        $mail->Subject = 'ยืนยันการสั่งจองเสื้อคณะ (Order: ' . $order_no . ')';
                        $mail->isHTML(true);
                        $mail->Body = $emailBody;
                        $mail->AltBody = $emailAlt;
                    }, 8);
                    error_log("Shirt Order Email Sent Successfully to " . $student['email']);
                } catch (\Throwable $e) {
                    error_log("Shirt Order Email Failed to {$student['email']}. Error: " . $e->getMessage());
                }
            }

            header("Location: shirt_order.php?student_id=" . $student_id . "&success=1");
            exit;
        } else {
            $error = "เกิดข้อผิดพลาดในการบันทึกข้อมูล";
        }
    } else {
        $error = "กรุณาเลือกเสื้ออย่างน้อย 1 รายการ";
    }
    }

    if (!empty($error)) {
        digit_prg_redirect('shirt_order.php?student_id=' . urlencode($student_id), 'shirt_order', [
            'error' => $error
        ]);
    }
}

$hasShirtPassword = !empty($student['password']);
if (is_array($student)) {
    unset($student['password'], $student['cid']);
}

$shirtFlash = digit_prg_pull_flash('shirt_order');
if (!empty($shirtFlash['error'])) {
    $error = (string)$shirtFlash['error'];
}

if (isset($_GET['success'])) {
    $success = "บันทึกการสั่งจองสำเร็จ กรุณาพิมพ์ใบเสร็จและชำระเงินตามกำหนด";
}



$sizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL', 'ไม่รับ'];

require_once 'views/shirt_order.php';

    }
}

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
require_once '../../config/database.php';

// Ensure password_reset_failed_logs table exists
try {
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_reset_failed_logs (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(50) NOT NULL,
            student_name VARCHAR(255) NULL,
            contact_info VARCHAR(255) NULL,
            masked_cid_input VARCHAR(50) NULL,
            reason VARCHAR(150) NOT NULL,
            attempt_count INT DEFAULT 1,
            is_blocked TINYINT(1) DEFAULT 0,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");
} catch (Exception $e) {}

// Handle Reset Action
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $_SESSION['error_msg'] = "พบข้อผิดพลาดด้านความปลอดภัย (CSRF Token ไม่ถูกต้อง) กรุณาลองใหม่อีกครั้ง";
        header("Location: reset_requests.php");
        exit;
    }

    $request_id = (int)($_POST['request_id'] ?? 0);
    
    if ($_POST['action'] === 'edit_contact' && isset($_POST['new_contact'])) {
        $new_contact = trim($_POST['new_contact']);
        if (!empty($new_contact)) {
            $pdo->prepare("UPDATE password_reset_requests SET contact_info = ? WHERE id = ?")->execute([$new_contact, $request_id]);
            $_SESSION['success_msg'] = "แก้ไขช่องทางติดต่อเรียบร้อยแล้ว";
        }
    }
    
    if ($_POST['action'] === 'resolve') {
        try {
            // Get student_id from request
            $stmt = $pdo->prepare("SELECT student_id, contact_info FROM password_reset_requests WHERE id = ?");
            $stmt->execute([$request_id]);
            $req = $stmt->fetch();
            if ($req) {
                // Reset password with a cryptographically secure random 8-character string
                $student_id = $req['student_id'];
                $chars = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
                $charsLen = strlen($chars);
                $new_password = '';
                for ($i = 0; $i < 8; $i++) {
                    $new_password .= $chars[random_int(0, $charsLen - 1)];
                }
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                
                $pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?")->execute([$hashed_password, $student_id]);
                try {
                    $pdo->prepare("UPDATE alumni SET password_hash = ? WHERE student_id = ?")->execute([$hashed_password, $student_id]);
                } catch (Exception $e) {}
                $pdo->prepare("UPDATE password_reset_requests SET status = 'resolved', resolved_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$request_id]);
                
                if (function_exists('reset_login_attempts')) {
                    reset_login_attempts('pwd_reset_sid_' . preg_replace('/[^A-Za-z0-9_-]/', '', $student_id));
                }
                
                // --- ระบบส่งอีเมลอัตโนมัติ (PHPMailer) ---
                require_once __DIR__ . '/../../includes/mail_helper.php';

                $mailSent = false;
                $mailError = '';
                $contact_email = trim((string)($req['contact_info'] ?? '')); // อีเมลที่นักศึกษากรอกมา

                // เช็คว่าใช่อีเมลจริงๆ หรือไม่ (ถ้าเป็นเบอร์โทร จะไม่ส่งเมล)
                if (filter_var($contact_email, FILTER_VALIDATE_EMAIL)) {
                    $safeSid = htmlspecialchars($student_id, ENT_QUOTES, 'UTF-8');
                    $safePwd = htmlspecialchars($new_password, ENT_QUOTES, 'UTF-8');
                    $emailBody = "
                        <h3>สวัสดีครับ</h3>
                        <p>แอดมินได้ทำการรีเซ็ตรหัสผ่านให้คุณเรียบร้อยแล้วครับ</p>
                        <p><b>รหัสนักศึกษา:</b> {$safeSid}</p>
                        <p><b>รหัสผ่านใหม่:</b> <span style='font-size:18px; color:#e65100; font-weight:bold; background:#fff3e0; padding:4px 8px; border-radius:4px;'>{$safePwd}</span></p>
                        <p style='color:red; font-size:14px;'>* นี่คือรหัสผ่านสุ่มอัตโนมัติ กรุณาเข้าสู่ระบบและเปลี่ยนรหัสผ่านใหม่ทันทีครับ</p>
                        <br>
                        <p>กรุณาเข้าสู่ระบบและเปลี่ยนรหัสผ่านใหม่เพื่อความปลอดภัยครับ</p>
                        <a href='https://act.digit.crru.ac.th/portfolio_login.php'>คลิกที่นี่เพื่อเข้าสู่ระบบ</a>
                    ";
                    $emailAlt = "สวัสดีครับ\nแอดมินได้ทำการรีเซ็ตรหัสผ่านให้คุณเรียบร้อยแล้วครับ\nรหัสนักศึกษา: {$student_id}\nรหัสผ่านใหม่: {$new_password}\n* นี่คือรหัสผ่านสุ่มอัตโนมัติ กรุณาเข้าสู่ระบบและเปลี่ยนรหัสผ่านใหม่ทันทีครับ\nเข้าสู่ระบบ: https://act.digit.crru.ac.th/portfolio_login.php";

                    try {
                        digit_send_smtp_mail('Admin DIGIT.CRRU', function ($mail) use ($contact_email, $emailBody, $emailAlt) {
                            $mail->addAddress($contact_email);
                            $mail->Subject = 'แจ้งผลการรีเซ็ตรหัสผ่าน ระบบกิจกรรม DIGIT.CRRU';
                            $mail->isHTML(true);
                            $mail->Body = $emailBody;
                            $mail->AltBody = $emailAlt;
                        }, 8);
                        $mailSent = true;
                    } catch (\Throwable $e) {
                        $errDetail = $e->getMessage();
                        error_log("StudentResetController SMTP failed for {$student_id} ({$contact_email}): " . $errDetail);
                        $mailError = " (แต่ส่งเมลไม่สำเร็จ: " . $errDetail . ")";
                    }
                } else {
                    $mailError = " (ไม่ได้ส่งอีเมลเนื่องจากช่องทางติดต่อไม่ใช่รูปแบบอีเมล)";
                }
                // ------------------------------------

                $msg = "รีเซ็ตรหัสผ่านของ $student_id เรียบร้อยแล้ว (รหัสผ่านใหม่: $new_password)";
                if ($mailSent) {
                    $msg .= " และระบบได้ส่งอีเมลแจ้งนักศึกษาเรียบร้อยแล้ว!";
                } else {
                    $msg .= $mailError;
                }
                
                $_SESSION['success_msg'] = $msg;
            }
        } catch(Exception $e) {
            $_SESSION['error_msg'] = "Error: " . $e->getMessage();
        }
    } elseif ($_POST['action'] === 'reject') {
        // Just resolve without changing password
        $pdo->prepare("UPDATE password_reset_requests SET status = 'resolved', resolved_at = CURRENT_TIMESTAMP WHERE id = ?")->execute([$request_id]);
        $_SESSION['success_msg'] = "ยกเลิกคำร้องเรียบร้อยแล้ว";
    } elseif ($_POST['action'] === 'delete') {
        // Delete request from history
        $pdo->prepare("DELETE FROM password_reset_requests WHERE id = ?")->execute([$request_id]);
        $_SESSION['success_msg'] = "ลบประวัติเรียบร้อยแล้ว";
    } elseif ($_POST['action'] === 'delete_failed_log') {
        $stmtFailRow = $pdo->prepare("SELECT student_id, ip_address FROM password_reset_failed_logs WHERE id = ?");
        $stmtFailRow->execute([$request_id]);
        $failRow = $stmtFailRow->fetch(PDO::FETCH_ASSOC);
        if ($failRow && function_exists('reset_login_attempts')) {
            if (!empty($failRow['ip_address'])) {
                reset_login_attempts('pwd_reset_ip_' . $failRow['ip_address']);
            }
            if (!empty($failRow['student_id'])) {
                reset_login_attempts('pwd_reset_sid_' . preg_replace('/[^A-Za-z0-9_-]/', '', $failRow['student_id']));
            }
        }
        $pdo->prepare("DELETE FROM password_reset_failed_logs WHERE id = ?")->execute([$request_id]);
        $_SESSION['success_msg'] = "ปลดล็อกและลบประวัติการยืนยันตัวตนไม่สำเร็จเรียบร้อยแล้ว";
    } elseif ($_POST['action'] === 'clear_all_failed_logs') {
        $stmtAllFails = $pdo->query("SELECT DISTINCT student_id, ip_address FROM password_reset_failed_logs");
        if ($stmtAllFails && function_exists('reset_login_attempts')) {
            while ($fr = $stmtAllFails->fetch(PDO::FETCH_ASSOC)) {
                if (!empty($fr['ip_address'])) {
                    reset_login_attempts('pwd_reset_ip_' . $fr['ip_address']);
                }
                if (!empty($fr['student_id'])) {
                    reset_login_attempts('pwd_reset_sid_' . preg_replace('/[^A-Za-z0-9_-]/', '', $fr['student_id']));
                }
            }
        }
        $pdo->exec("DELETE FROM password_reset_failed_logs");
        $_SESSION['success_msg'] = "ปลดล็อกและล้างประวัติการยืนยันตัวตนไม่สำเร็จทั้งหมดเรียบร้อยแล้ว";
    }
    
    $return_url = !empty($_POST['return_url']) ? $_POST['return_url'] : 'reset_requests.php';
    header("Location: " . $return_url);
    exit;
}

// Fetch KPI Stats
$stats = [
    'total' => 0,
    'pending' => 0,
    'resolved' => 0,
    'failed' => 0,
];

try {
    $statStmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status != 'resolved' OR status IS NULL THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'resolved' THEN 1 ELSE 0 END) as resolved
        FROM password_reset_requests");
    $statsRow = $statStmt->fetch(PDO::FETCH_ASSOC);
    if ($statsRow) {
        $stats['total'] = (int)($statsRow['total'] ?? 0);
        $stats['pending'] = (int)($statsRow['pending'] ?? 0);
        $stats['resolved'] = (int)($statsRow['resolved'] ?? 0);
    }
    $stats['failed'] = (int)$pdo->query("SELECT COUNT(*) FROM password_reset_failed_logs")->fetchColumn();
} catch (Exception $e) {}

// Fetch requests with search & status filter
$search = trim($_GET['search'] ?? '');
$status = trim($_GET['status'] ?? 'all');
if (!in_array($status, ['all', 'pending', 'resolved', 'failed'])) {
    $status = 'all';
}

$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 10;
$offset = ($page - 1) * $limit;
$requests = [];
$failed_logs = [];
$total_items = 0;
$total_pages = 1;

if ($status === 'failed') {
    $whereConditions = [];
    $params = [];
    if (!empty($search)) {
        $whereConditions[] = "(student_id LIKE ? OR student_name LIKE ? OR contact_info LIKE ? OR ip_address LIKE ? OR reason LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }
    $whereClause = !empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "";

    $countQuery = "SELECT COUNT(*) FROM password_reset_failed_logs" . $whereClause;
    $stmtCount = $pdo->prepare($countQuery);
    $stmtCount->execute($params);
    $total_items = (int)$stmtCount->fetchColumn();
    $total_pages = max(1, (int)ceil($total_items / $limit));

    $query = "SELECT * FROM password_reset_failed_logs" . $whereClause . " ORDER BY created_at DESC, id DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $failed_logs = $stmt->fetchAll(PDO::FETCH_ASSOC);
} else {
    $whereConditions = [];
    $params = [];

    if (!empty($search)) {
        $whereConditions[] = "(s.student_id LIKE ? OR s.first_name LIKE ? OR s.last_name LIKE ? OR r.contact_info LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($status === 'pending') {
        $whereConditions[] = "(r.status != 'resolved' OR r.status IS NULL)";
    } elseif ($status === 'resolved') {
        $whereConditions[] = "r.status = 'resolved'";
    }

    $whereClause = !empty($whereConditions) ? " WHERE " . implode(" AND ", $whereConditions) : "";

    // Count total
    $countQuery = "SELECT COUNT(*) FROM password_reset_requests r JOIN students s ON r.student_id = s.student_id" . $whereClause;
    $stmtCount = $pdo->prepare($countQuery);
    $stmtCount->execute($params);
    $total_items = (int)$stmtCount->fetchColumn();
    $total_pages = max(1, (int)ceil($total_items / $limit));

    $query = "SELECT r.*, s.first_name, s.last_name, s.major 
              FROM password_reset_requests r 
              JOIN students s ON r.student_id = s.student_id" . $whereClause . " ORDER BY r.created_at DESC LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $requests = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

function maskContactInfo($contact) {
    $contact = trim((string)$contact);
    if (empty($contact)) return "-";
    if (strpos($contact, '@') !== false) {
        $parts = explode('@', $contact, 2);
        $first = $parts[0];
        $last = $parts[1];
        $len = mb_strlen($first);
        if ($len > 5) {
            $masked_first = mb_substr($first, 0, 3) . '***' . mb_substr($first, -2);
        } elseif ($len > 3) {
            $masked_first = mb_substr($first, 0, 2) . '***' . mb_substr($first, -1);
        } elseif ($len > 1) {
            $masked_first = mb_substr($first, 0, 1) . '***';
        } else {
            $masked_first = '***';
        }
        return $masked_first . '@' . $last;
    } else {
        $digits = preg_replace('/[^0-9]/', '', $contact);
        if (strlen($digits) >= 9) {
            return substr($digits, 0, 3) . '-***-' . substr($digits, -4);
        }
        $len = mb_strlen($contact);
        if ($len > 3) {
            return mb_substr($contact, 0, 3) . '***';
        }
        return $contact;
    }
}

require_once '../views/students_reset.php';
?>

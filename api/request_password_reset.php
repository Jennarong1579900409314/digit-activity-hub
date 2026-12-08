<?php
header('Content-Type: application/json; charset=utf-8');
require_once '../config/database.php';
require_once '../config/security.php';
require_once '../includes/thai_cid.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    exit;
}

$student_id = trim($_POST['student_id'] ?? '');
$citizen_id_raw = trim($_POST['citizen_id'] ?? '');
$contact_info = trim($_POST['contact_info'] ?? '');
$ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$user_agent = substr(trim($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);

// Normalize Citizen ID or Exchange / Passport Document ID
$compact_doc = preg_replace('/\s+/', '', $citizen_id_raw);
if (preg_match('/^[\d-]+$/', $compact_doc)) {
    $citizen_id = preg_replace('/\D/', '', $compact_doc);
    $is_exchange_doc = false;
} else {
    $citizen_id = $compact_doc;
    $is_exchange_doc = true;
}

// 1. Basic validation
if (empty($student_id) || empty($citizen_id) || empty($contact_info)) {
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกข้อมูลให้ครบถ้วน ทั้งรหัสนักศึกษา เลขบัตรประชาชน/รหัสแลกเปลี่ยน และอีเมล']);
    exit;
}

if (!$is_exchange_doc && strlen($citizen_id) !== 13) {
    echo json_encode(['success' => false, 'message' => 'เลขประจำตัวประชาชนต้องเป็นตัวเลข 13 หลัก']);
    exit;
}

if ($is_exchange_doc && (!function_exists('is_exchange_student_document') || !is_exchange_student_document($citizen_id))) {
    echo json_encode(['success' => false, 'message' => 'รูปแบบเลขบัตรประชาชน 13 หลัก หรือรหัสนักเรียนแลกเปลี่ยนไม่ถูกต้อง']);
    exit;
}

if (!filter_var($contact_info, FILTER_VALIDATE_EMAIL)) {
    echo json_encode(['success' => false, 'message' => 'กรุณากรอกรูปแบบอีเมลให้ถูกต้อง เพื่อรับลิงก์รีเซ็ตรหัสผ่าน']);
    exit;
}

// 2. Rate limiting & Brute-force protection (Per-IP and Per-Student ID)
$ipLockKey = 'pwd_reset_ip_' . $ip;
$sidLockKey = 'pwd_reset_sid_' . preg_replace('/[^A-Za-z0-9_-]/', '', $student_id);
$maxAllowedAttempts = defined('LOGIN_MAX_FAILED_ATTEMPTS') ? LOGIN_MAX_FAILED_ATTEMPTS : 5;

if (function_exists('check_login_rate_limit')) {
    if (!check_login_rate_limit($ipLockKey) || !check_login_rate_limit($sidLockKey)) {
        echo json_encode([
            'success' => false,
            'message' => 'ระงับการส่งคำขอชั่วคราวเนื่องจากยืนยันตัวตนผิดพลาดเกินจำนวนครั้งที่กำหนด กรุณารอ 3 นาทีแล้วลองใหม่อีกครั้ง'
        ]);
        exit;
    }
}

if (function_exists('check_api_rate_limit')) {
    if (!check_api_rate_limit($ip, 'pwd_reset_req', 5)) {
        echo json_encode(['success' => false, 'message' => 'คุณส่งคำขอบ่อยเกินไป กรุณารอสักครู่แล้วลองใหม่อีกครั้ง']);
        exit;
    }
}

/**
 * Helper to log failed identity verification and send LINE security alert
 */
function log_and_alert_failed_reset($pdo, $student_id, $student_name, $contact_info, $citizen_id, $reason, $attempt_count, $max_attempts, $ip, $user_agent) {
    $masked_cid = function_exists('mask_cid') ? mask_cid($citizen_id) : (strlen($citizen_id) > 4 ? substr($citizen_id, 0, 2) . '***' . substr($citizen_id, -2) : '***');
    $is_blocked = ($attempt_count >= $max_attempts) ? 1 : 0;

    if ($is_blocked === 1 && function_exists('auto_ban_attacking_ip')) {
        auto_ban_attacking_ip("สุ่มยืนยันตัวตนขอรีเซ็ตรหัสผ่านผิดครบ {$attempt_count} ครั้ง (รหัส นศ.: {$student_id})", 60, false);
    }

    // 1. Save to password_reset_failed_logs table for Admin view
    try {
        $stmtFail = $pdo->prepare("
            INSERT INTO password_reset_failed_logs 
            (student_id, student_name, contact_info, masked_cid_input, reason, attempt_count, is_blocked, ip_address, user_agent)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmtFail->execute([
            $student_id,
            $student_name ?: null,
            $contact_info,
            $masked_cid,
            $reason,
            $attempt_count,
            $is_blocked,
            $ip,
            $user_agent
        ]);
    } catch (Exception $e) {}

    // 2. Send LINE Alert to Admin
    try {
        if (file_exists('../config/line_notify.php')) {
            require_once '../config/line_notify.php';
            if (function_exists('sendLineAlert')) {
                $date_time = date('d/m/Y H:i');
                $studentDisplay = $student_name ? ($student_name . " (" . $student_id . ")") : ($student_id . " (ไม่พบรหัสในระบบ)");
                $statusText = $is_blocked
                    ? "⛔ ผิดครบ {$attempt_count}/{$max_attempts} ครั้ง (ระบบบล็อกชั่วคราวแล้ว)"
                    : "⚠️ ครั้งที่ {$attempt_count}/{$max_attempts}";

                $message = "🚨 แจ้งเตือน: ยืนยันตัวตนรีเซ็ตรหัสผ่านไม่สำเร็จ!\n"
                         . "👤 รหัสที่ระบุ: " . $studentDisplay . "\n"
                         . "❌ สาเหตุ: " . $reason . "\n"
                         . "🪪 เลขที่กรอก: " . $masked_cid . "\n"
                         . "📧 อีเมลที่กรอก: " . $contact_info . "\n"
                         . "🔢 สถานะ: " . $statusText . "\n"
                         . "🌐 IP: " . $ip . "\n"
                         . "🕒 เวลา: " . $date_time;
                sendLineAlert($message);
            }
        }
    } catch (Exception $e) {}
}

/**
 * Verify submitted Citizen ID or Exchange Document ID against stored database values.
 */
function verify_reset_document_match($citizen_id, $stored_enc_or_raw, $stored_hash, $is_exchange_doc) {
    $stored_enc_or_raw = trim((string)($stored_enc_or_raw ?? ''));
    $stored_hash = trim((string)($stored_hash ?? ''));

    // Method A: Deterministic lookup hash
    if ($stored_hash !== '' && function_exists('cid_lookup_hash')) {
        if (hash_equals($stored_hash, cid_lookup_hash($citizen_id)) ||
            hash_equals($stored_hash, cid_lookup_hash(strtoupper($citizen_id))) ||
            hash_equals($stored_hash, cid_lookup_hash(strtolower($citizen_id)))) {
            return true;
        }
    }

    // Method B: AES-256 decrypted value
    if ($stored_enc_or_raw !== '' && function_exists('decrypt_cid')) {
        $decrypted = trim((string)decrypt_cid($stored_enc_or_raw));
        if (!$is_exchange_doc) {
            $decrypted_digits = preg_replace('/\D/', '', $decrypted);
            if (($decrypted_digits !== '' && hash_equals($decrypted_digits, $citizen_id)) || hash_equals($decrypted, $citizen_id)) {
                return true;
            }
        } else {
            if (strcasecmp($decrypted, $citizen_id) === 0) {
                return true;
            }
        }
    }

    // Method C & D: Legacy unsalted SHA-256 or raw plaintext fallback
    if ($stored_enc_or_raw !== '') {
        if (preg_match('/^[a-f0-9]{64}$/i', $stored_enc_or_raw)) {
            $raw_lower = strtolower($stored_enc_or_raw);
            if (!$is_exchange_doc) {
                if (hash_equals($raw_lower, hash('sha256', $citizen_id))) {
                    return true;
                }
            } else {
                if (hash_equals($raw_lower, hash('sha256', $citizen_id)) ||
                    hash_equals($raw_lower, hash('sha256', strtoupper($citizen_id))) ||
                    hash_equals($raw_lower, hash('sha256', strtolower($citizen_id)))) {
                    return true;
                }
            }
        }

        if (!$is_exchange_doc) {
            $raw_digits = preg_replace('/\D/', '', $stored_enc_or_raw);
            if ($raw_digits !== '' && hash_equals($raw_digits, $citizen_id)) {
                return true;
            }
        } else {
            if (strcasecmp($stored_enc_or_raw, $citizen_id) === 0) {
                return true;
            }
        }
    }

    return false;
}

try {
    // Ensure tables exist
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS password_reset_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            student_id VARCHAR(20) NOT NULL,
            contact_info VARCHAR(255) NOT NULL,
            token VARCHAR(64) NULL,
            expires_at TIMESTAMP NULL,
            status ENUM('pending', 'resolved') DEFAULT 'pending',
            verified_by VARCHAR(50) NULL DEFAULT 'citizen_id',
            is_verified TINYINT(1) DEFAULT 1,
            mail_sent TINYINT(1) DEFAULT 0,
            ip_address VARCHAR(45) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            resolved_at TIMESTAMP NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    ");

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
    
    // Attempt to add columns if table existed before (safe try-catch)
    try { $pdo->exec("ALTER TABLE password_reset_requests ADD COLUMN token VARCHAR(64) NULL AFTER contact_info"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE password_reset_requests ADD COLUMN expires_at TIMESTAMP NULL AFTER token"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE password_reset_requests ADD COLUMN verified_by VARCHAR(50) NULL AFTER status"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE password_reset_requests ADD COLUMN is_verified TINYINT(1) DEFAULT 1 AFTER status"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE password_reset_requests ADD COLUMN mail_sent TINYINT(1) DEFAULT 0 AFTER is_verified"); } catch(Exception $e) {}
    try { $pdo->exec("ALTER TABLE password_reset_requests ADD COLUMN ip_address VARCHAR(45) NULL AFTER verified_by"); } catch(Exception $e) {}

    // Check if student exists
    $stmt = $pdo->prepare("SELECT id, student_id, first_name, last_name, cid, cid_hash, email FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$student_id]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) {
        $attempts = 1;
        if (function_exists('record_failed_login')) {
            $attempts = (int)record_failed_login($ipLockKey);
        }
        log_and_alert_failed_reset(
            $pdo,
            $student_id,
            '',
            $contact_info,
            $citizen_id,
            'ไม่พบรหัสนักศึกษาในระบบ',
            $attempts,
            $maxAllowedAttempts,
            $ip,
            $user_agent
        );
        echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสนักศึกษานี้ในระบบ กรุณาตรวจสอบรหัสนักศึกษาอีกครั้ง']);
        exit;
    }

    $fullName = trim(($student['first_name'] ?? '') . ' ' . ($student['last_name'] ?? ''));

    // 3. Identity Verification: Verify Citizen ID / Exchange ID against student record
    $hasStudentCid = trim((string)($student['cid'] ?? '')) !== '' || trim((string)($student['cid_hash'] ?? '')) !== '';
    $isVerified = verify_reset_document_match(
        $citizen_id,
        $student['cid'] ?? '',
        $student['cid_hash'] ?? '',
        $is_exchange_doc
    );

    // Fallback to alumni record only if students record has no stored Citizen ID at all
    if (!$isVerified && !$hasStudentCid) {
        try {
            $stmtAlumni = $pdo->prepare("SELECT citizen_id FROM alumni WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
            $stmtAlumni->execute([$student_id]);
            $alumniCid = trim((string)($stmtAlumni->fetchColumn() ?: ''));
            if ($alumniCid !== '') {
                $hasStudentCid = true;
                $isVerified = verify_reset_document_match($citizen_id, $alumniCid, '', $is_exchange_doc);
            }
        } catch (Exception $e) {}
    }

    if (!$isVerified) {
        $ipAtt = 1;
        $sidAtt = 1;
        if (function_exists('record_failed_login')) {
            $ipAtt = (int)record_failed_login($ipLockKey);
            $sidAtt = (int)record_failed_login($sidLockKey);
        }
        $currentAttempts = max($ipAtt, $sidAtt);
        if (!$hasStudentCid) {
            $failReason = 'ไม่พบข้อมูลเลขบัตรประชาชน/รหัสแลกเปลี่ยนในฐานข้อมูลของรหัสนักศึกษานี้';
        } else {
            $failReason = $is_exchange_doc ? 'รหัสนักเรียนแลกเปลี่ยนไม่ตรงกับฐานข้อมูล' : 'เลขบัตรประชาชน 13 หลักไม่ตรงกับฐานข้อมูล';
        }

        log_and_alert_failed_reset(
            $pdo,
            $student_id,
            $fullName,
            $contact_info,
            $citizen_id,
            $failReason,
            $currentAttempts,
            $maxAllowedAttempts,
            $ip,
            $user_agent
        );

        $remaining = max(0, $maxAllowedAttempts - $currentAttempts);
        $extraWarn = $remaining > 0
            ? "<br><span class='text-xs text-rose-500 mt-1 block'>(ยืนยันผิดพลาดครั้งที่ {$currentAttempts}/{$maxAllowedAttempts} — เหลือโอกาสอีก {$remaining} ครั้งก่อนระงับชั่วคราว)</span>"
            : "<br><span class='text-xs text-rose-600 font-bold mt-1 block'>(ยืนยันผิดพลาดครบ {$maxAllowedAttempts} ครั้ง ระบบได้ระงับการทำรายการชั่วคราว 3 นาที)</span>";

        echo json_encode([
            'success' => false, 
            'message' => 'การยืนยันตัวตนไม่สำเร็จ: เลขบัตรประชาชนหรือรหัสแลกเปลี่ยนไม่ตรงกับข้อมูลของรหัสนักศึกษานี้ กรุณาตรวจสอบและลองใหม่อีกครั้ง' . $extraWarn
        ]);
        exit;
    }

    // Verification passed: clear failed attempt counters for this IP & student
    if (function_exists('reset_login_attempts')) {
        reset_login_attempts($ipLockKey);
        reset_login_attempts($sidLockKey);
    }

    $verifiedByType = $is_exchange_doc ? 'exchange_id' : 'citizen_id';

    // After Citizen ID / Exchange ID verification passes, allow delivery to any valid email provided by the student
    $registeredEmail = trim((string)($student['email'] ?? ''));

    // Check if there's already a very recent successfully-emailed pending request (within 2 minutes)
    $stmtRecent = $pdo->prepare("SELECT id FROM password_reset_requests WHERE student_id = ? AND status = 'pending' AND mail_sent = 1 AND created_at > DATE_SUB(NOW(), INTERVAL 2 MINUTE)");
    $stmtRecent->execute([$student_id]);
    if ($stmtRecent->fetch()) {
        echo json_encode(['success' => false, 'message' => 'คุณเพิ่งส่งคำขอรีเซ็ตรหัสผ่านไป กรุณารอ 2 นาทีแล้วลองใหม่อีกครั้ง หรือตรวจสอบอีเมลของคุณ']);
        exit;
    }

    // Invalidate any older pending requests for this student
    $pdo->prepare("UPDATE password_reset_requests SET status = 'resolved', resolved_at = NOW() WHERE student_id = ? AND status = 'pending'")->execute([$student_id]);

    // 4. Generate Token & Expiration (15 minutes)
    $token = bin2hex(random_bytes(32));
    $expires_at = date('Y-m-d H:i:s', strtotime('+15 minutes'));

    // 5. Send Email with Reset Link first so mail_sent status is accurate
    $reset_link = "https://act.digit.crru.ac.th/reset_password.php?token=" . $token;
    
    $mailSent = false;
    $mailError = '';
    $mailFromUsed = '';
    $mailPortUsed = 0;

    if (is_file(__DIR__ . '/../includes/mail_helper.php')) {
        require_once __DIR__ . '/../includes/mail_helper.php';

        $safeName = htmlspecialchars($fullName, ENT_QUOTES, 'UTF-8');
        $safeStudentId = htmlspecialchars($student_id, ENT_QUOTES, 'UTF-8');
        $safeResetLink = htmlspecialchars($reset_link, ENT_QUOTES, 'UTF-8');
        $safeRecipient = htmlspecialchars($contact_info, ENT_QUOTES, 'UTF-8');
        $mailTimeTag = date('H:i:s');

        $emailHtml = "<!DOCTYPE html>
<html lang='th'>
<head><meta charset='UTF-8'></head>
<body style='margin:0; padding:16px; background-color:#f8fafc; font-family: sans-serif; color:#333;'>
    <div style='line-height: 1.6; color: #333; max-width: 600px; margin: 0 auto; background-color:#ffffff; border: 1px solid #e2e8f0; border-radius: 16px; padding: 24px;'>
        <div style='text-align: center; margin-bottom: 20px;'>
            <h2 style='color: #f15927; margin: 0;'>DIGIT.CRRU</h2>
            <p style='color: #64748b; font-size: 14px; margin-top: 4px;'>แจ้งตั้งรหัสผ่านใหม่ e-Portfolio</p>
        </div>
        <p>สวัสดีครับ <b>{$safeName}</b></p>
        <p>ระบบได้รับการยืนยันตัวตนและคำขอตั้งรหัสผ่านใหม่สำหรับรหัสนักศึกษา: <b>{$safeStudentId}</b> ({$safeRecipient}) เรียบร้อยแล้ว</p>
        <p>กรุณากดปุ่มด้านล่างเพื่อตั้งรหัสผ่านใหม่ด้วยตัวคุณเอง:</p>
        <div style='text-align: center; margin: 24px 0;'>
            <a href='{$safeResetLink}' style='display:inline-block; padding:12px 28px; background-color:#f15927; color:#ffffff; text-decoration:none; border-radius:12px; font-weight:bold; font-size: 15px;'>ตั้งรหัสผ่านใหม่ (e-Portfolio DIGIT.CRRU)</a>
        </div>
        <p style='color:#475569; font-size:12px; word-break:break-all; background:#f8fafc; padding:10px 12px; border-radius:8px; border:1px solid #e2e8f0;'>
            หากปุ่มด้านบนไม่สามารถกดได้ กรุณาคัดลอกลิงก์นี้ไปเปิดในเบราว์เซอร์:<br>
            <a href='{$safeResetLink}' style='color:#2563eb;'>{$safeResetLink}</a>
        </p>
        <p style='color:#dc2626; font-size:13px;'>* ลิงก์นี้จะหมดอายุภายใน 15 นาที เพื่อความปลอดภัยของข้อมูล</p>
        <p style='color:#94a3b8; font-size:12px; border-top: 1px solid #f1f5f9; padding-top: 12px; margin-top: 20px;'>ส่งอัตโนมัติจากระบบกิจกรรม DIGIT.CRRU (เวลา {$mailTimeTag}) — หากคุณไม่ได้เป็นผู้ทำรายการนี้ กรุณาติดต่อผู้ดูแลระบบทันที</p>
    </div>
</body>
</html>";
        $emailAlt = "สวัสดีครับ {$fullName}\n\nระบบได้รับการยืนยันตัวตนและคำขอตั้งรหัสผ่านใหม่สำหรับรหัสนักศึกษา: {$student_id} เรียบร้อยแล้ว\nกรุณาเปิดลิงก์ด้านล่างเพื่อตั้งรหัสผ่านใหม่ (ลิงก์หมดอายุภายใน 15 นาที):\n{$reset_link}\n\nหากคุณไม่ได้เป็นผู้ทำรายการนี้ กรุณาติดต่อผู้ดูแลระบบทันที";

        try {
            $sentMailer = digit_send_smtp_mail('Admin DIGIT.CRRU', function ($mail) use ($contact_info, $emailHtml, $emailAlt, $student_id, $mailTimeTag) {
                $mail->addAddress($contact_info);
                if (!empty($mail->From) && filter_var($mail->From, FILTER_VALIDATE_EMAIL)) {
                    $mail->addReplyTo($mail->From, 'Admin DIGIT.CRRU');
                }
                $mail->Subject = 'ลิงก์ตั้งรหัสผ่านใหม่ ระบบกิจกรรม DIGIT.CRRU [' . $student_id . ' · ' . $mailTimeTag . ']';
                $mail->isHTML(true);
                $mail->Body = $emailHtml;
                $mail->AltBody = $emailAlt;
            }, 8, ['pdo' => $pdo]);
            $mailSent = true;
            $mailFromUsed = (string)($sentMailer->From ?? '');
            $mailPortUsed = (int)($sentMailer->Port ?? 0);
        } catch (\Throwable $e) {
            $mailError = $e->getMessage();
            error_log('request_password_reset SMTP failed for ' . $student_id . ' (' . $contact_info . '): ' . $mailError);
        }
    }

    // 6. Insert request as 'pending' with verified + mail_sent status
    $stmtInsert = $pdo->prepare("INSERT INTO password_reset_requests (student_id, contact_info, token, expires_at, status, is_verified, mail_sent, verified_by, ip_address) VALUES (?, ?, ?, ?, 'pending', 1, ?, ?, ?)");
    $stmtInsert->execute([$student_id, $contact_info, $token, $expires_at, $mailSent ? 1 : 0, $verifiedByType, $ip]);

    // 7. LINE Notification to Admin
    try {
        if (file_exists('../config/line_notify.php')) {
            require_once '../config/line_notify.php';
            if (function_exists('sendLineAlert')) {
                $date_time = date('d/m/Y H:i');
                $verifyLabel = $is_exchange_doc ? 'รหัสนักเรียนแลกเปลี่ยน ถูกต้อง' : 'เลขบัตร ปชช. 13 หลัก ถูกต้อง';
                $emailLine = $contact_info;
                if ($registeredEmail !== '' && strcasecmp($contact_info, $registeredEmail) !== 0) {
                    $emailLine .= " (อีเมลเดิมในระบบ: " . $registeredEmail . ")";
                }
                $sentMeta = ($mailFromUsed !== '' && $mailPortUsed > 0) ? " (ผู้ส่ง: {$mailFromUsed} · พอร์ต {$mailPortUsed})" : "";
                $mailStatusLine = $mailSent
                    ? "✅ ส่งอีเมลสำเร็จ{$sentMeta}"
                    : "⚠️ ส่งอีเมลไม่สำเร็จ (" . mb_substr($mailError !== '' ? $mailError : 'SMTP Error', 0, 140, 'UTF-8') . ")\n👉 แอดมินจัดการ/คัดลอกลิงก์ได้ที่: https://act.digit.crru.ac.th/admin/students/reset_requests.php";
                $message = "🔐 มีคำขอรีเซ็ตรหัสผ่าน (ยืนยันตัวตนแล้ว)\n"
                         . "👤 นักศึกษา: " . $fullName . " (" . $student_id . ")\n"
                         . "📧 อีเมลรับลิงก์: " . $emailLine . "\n"
                         . "🛡️ ยืนยันตัวตน: " . $verifyLabel . "\n"
                         . "📨 สถานะส่งเมล: " . $mailStatusLine . "\n"
                         . "🕒 เวลา: " . $date_time;
                sendLineAlert($message);
            }
        }
    } catch (Exception $e) { }

    if ($mailSent) {
        echo json_encode([
            'success' => true, 
            'message' => 'ยืนยันตัวตนสำเร็จสำหรับ <b>' . htmlspecialchars($fullName) . '</b><br><br>ระบบได้ส่งลิงก์สำหรับตั้งรหัสผ่านใหม่ไปยังอีเมล <b>' . htmlspecialchars($contact_info) . '</b> แล้ว (ลิงก์มีอายุ 15 นาที)'
        ]);
    } else {
        echo json_encode([
            'success' => true, 
            'message' => 'ยืนยันตัวตนสำเร็จสำหรับ <b>' . htmlspecialchars($fullName) . '</b><br><br>ระบบได้บันทึกคำร้องขอรีเซ็ตรหัสผ่านของคุณเรียบร้อยแล้ว แอดมินจะดำเนินการตรวจสอบและส่งรหัสผ่านใหม่ให้ทางอีเมล <b>' . htmlspecialchars($contact_info) . '</b> โดยเร็วครับ'
        ]);
    }

} catch (Exception $e) {
    error_log('request_password_reset error: ' . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาดของระบบ กรุณาลองใหม่อีกครั้ง']);
}
?>

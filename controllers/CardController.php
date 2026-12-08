<?php
// Extracted Functions


class CardController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function index() {
        $pdo = $this->pdo;
        
require_once 'config/database.php';
require_once 'config/app.php';
require_once 'config/security.php';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once 'includes/maintenance_check.php';

$cardFlash = digit_prg_pull_flash('freshman_card');
$student = null;
$error = (string)($cardFlash['error'] ?? '');
$success = !empty($cardFlash['success']);

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_GET['student_id'])) {
    $sid = trim($_GET['student_id']);
    $stmt = $pdo->prepare("SELECT student_id, first_name, last_name, nickname, major, profile_image FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$sid]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$student) $error = 'ไม่พบรหัสนักศึกษานี้ในระบบ กรุณาตรวจสอบอีกครั้ง';
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['student_id'])) {
    $sid = trim($_POST['student_id']);
    $nickname = trim($_POST['nickname'] ?? '');
    $csrfToken = (string)($_POST['csrf_token'] ?? '');

    if (!verify_csrf_token($csrfToken)) {
        $error = 'CSRF token ไม่ถูกต้องหรือหมดอายุ กรุณารีเฟรชหน้าเว็บแล้วลองใหม่';
    }

    // Re-fetch student
    $stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
    $stmt->execute([$sid]);
    $student = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($error === '' && $student) {
        $isSessionOwner = (!empty($_SESSION['admin_logged_in']))
            || (($_SESSION['student_id'] ?? '') === $sid)
            || (($_SESSION['portfolio_student_id'] ?? '') === $sid);

        $verifiedIdentity = $isSessionOwner;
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
                ? 'กรุณายืนยันตัวตนด้วยรหัสผ่าน Portfolio หรือเลขบัตรประชาชน 13 หลักให้ถูกต้องก่อนอัปเดตข้อมูล'
                : 'กรุณายืนยันตัวตนด้วยเลขบัตรประชาชน 4 หลักสุดท้าย หรือ 13 หลักให้ถูกต้องก่อนอัปเดตข้อมูล';
        }
    }

    if ($error === '' && $student) {
        $profile_image = $student['profile_image'];

        // Handle photo upload with strict MIME + getimagesize validation
        if (!empty($_FILES['photo']['tmp_name']) && is_uploaded_file($_FILES['photo']['tmp_name'])) {
            $tmpPath = $_FILES['photo']['tmp_name'];
            $imgInfo = @getimagesize($tmpPath);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($tmpPath);
            $mimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            if ($imgInfo && isset($mimeMap[$mime])) {
                $ext = $mimeMap[$mime];
                $uploadDir = dirname(__DIR__) . '/uploads/profiles/';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $safeSid = preg_replace('/[^A-Za-z0-9_-]/', '', $sid);
                $filename = $safeSid . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
                $dest = $uploadDir . $filename;
                if (move_uploaded_file($tmpPath, $dest)) {
                    $profile_image = $filename;
                }
            } else {
                $error = 'ไฟล์รูปภาพไม่ถูกต้อง รองรับเฉพาะ JPG, PNG และ WebP เท่านั้น';
            }
        }

        if ($error === '') {
            // Save to DB
            $upd = $pdo->prepare("UPDATE students SET nickname = ?, profile_image = ? WHERE student_id = ?");
            $upd->execute([$nickname ?: null, $profile_image, $sid]);

            $student['nickname'] = $nickname;
            $student['profile_image'] = $profile_image;
            $success = true;
        }
    }

    digit_prg_redirect('freshman_card.php?student_id=' . urlencode($sid), 'freshman_card', [
        'error' => $error,
        'success' => $success
    ]);
}

require_once 'views/freshman_card.php';

    }
}

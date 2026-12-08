<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
class AuthController {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function loginStudent($requestData) {
        // ACTION: loginStudent
        $id = trim((string)($requestData['student_id'] ?? ''));
        
        if ($id === '') {
            echo json_encode(["success" => false, "message" => "กรุณากรอกรหัสนักศึกษา"]);
            return;
        }

        // Rate Limiting (Brute-Force Protection) for student login (IP + Session)
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if (function_exists('check_login_rate_limit') && !check_login_rate_limit($ip)) {
            echo json_encode(["success" => false, "message" => "คุณพยายามตรวจสอบข้อมูลผิดพลาดหลายครั้งเกินไป กรุณารอ 3 นาทีแล้วลองใหม่"]);
            return;
        }

        if (isset($_SESSION['student_login_attempts']) && $_SESSION['student_login_attempts'] >= 5) {
            $lockout_time = $_SESSION['student_lockout_time'] ?? 0;
            if (time() - $lockout_time < 180) {
                echo json_encode(["success" => false, "message" => "คุณพยายามเข้าสู่ระบบผิดพลาดหลายครั้งเกินไป กรุณารอ " . ceil((180 - (time() - $lockout_time)) / 60) . " นาที"]);
                return;
            } else {
                $_SESSION['student_login_attempts'] = 0;
            }
        }
        
        // Search in local students table by student_id or cid_hash
        $digits = preg_replace('/\D+/', '', $id);
        $cid_lookup = (strlen($digits) === 13 && function_exists('cid_lookup_hash')) ? cid_lookup_hash($digits) : $id;

        $stmt = $this->pdo->prepare("SELECT * FROM students WHERE (student_id = ? OR cid = ? OR cid_hash = ?) AND is_deleted = 0 LIMIT 1");
        $stmt->execute([$id, $id, $cid_lookup]);
        $student = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($student) {
            $faculty = trim((string)($student['faculty'] ?? ''));
            if ($faculty !== '' && $faculty !== 'คณะเทคโนโลยีดิจิทัล') {
                echo json_encode(["success" => false, "message" => "ระบบนี้สงวนสิทธิ์การใช้งานสำหรับนักศึกษาคณะเทคโนโลยีดิจิทัลเท่านั้น"]);
                return;
            }

            if (empty($student['password'])) {
                echo json_encode(["success" => false, "errorCode" => "not_registered", "message" => "บัญชีนี้ยังไม่ได้ลงทะเบียนใช้งานระบบ (ไม่มีรหัสผ่าน) ไม่อนุญาตให้เข้าดูประวัติเพื่อความปลอดภัยทางข้อมูลส่วนบุคคล"]);
                return;
            }
            $alreadyVerifiedSession = (
                (!empty($_SESSION['student_logged_in']) && ($_SESSION['student_id'] ?? '') === $student['student_id'])
                || (($_SESSION['portfolio_student_id'] ?? '') === $student['student_id'])
            );
            if (!$alreadyVerifiedSession) {
                $password = (string)($requestData['password'] ?? '');
                if ($password === '' || !password_verify($password, (string)$student['password'])) {
                    $_SESSION['student_login_attempts'] = ($_SESSION['student_login_attempts'] ?? 0) + 1;
                    http_response_code(401);
                    echo json_encode(["success" => false, "errorCode" => "invalid_credentials", "message" => "รหัสผ่านไม่ถูกต้อง กรุณาระบุรหัสนักศึกษาและรหัสผ่านให้ถูกต้อง"]);
                    return;
                }
            }
            $_SESSION['student_login_attempts'] = 0;
            if (function_exists('reset_login_attempts')) {
                reset_login_attempts($ip);
            }
            session_regenerate_id(true);
            set_student_api_session(
                $student['student_id'],
                trim($student['first_name'] . ' ' . $student['last_name']),
                $student['major'] ?: 'ไม่ระบุสาขา'
            );

            $studentData = [
                'id' => $_SESSION['student_id'],
                'name' => $_SESSION['student_name'],
                'major' => $_SESSION['student_major'],
                'avatar_index' => $student['avatar_index'] ?? 0
            ];
            echo json_encode([
                "success" => true,
                "data" => $studentData,
                "csrf_token" => $_SESSION['csrf_token'] ?? ''
            ]);
        } else {
            $_SESSION['student_login_attempts'] = ($_SESSION['student_login_attempts'] ?? 0) + 1;
            $_SESSION['student_lockout_time'] = time();
            if (function_exists('record_failed_login')) {
                record_failed_login($ip);
            }
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสนักศึกษานี้ในระบบ (โปรดติดต่อแอดมิน)"]);
        }
        return;
    }
}

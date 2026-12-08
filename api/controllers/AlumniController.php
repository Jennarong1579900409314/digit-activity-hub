<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

class AlumniController {
    private $pdo;
    private static $schemaChecked = false;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->ensureSchema();
    }

    /**
     * Automatically ensure all professional alumni columns exist in `alumni` table
     */
    private function ensureSchema() {
        if (self::$schemaChecked) {
            return;
        }
        self::$schemaChecked = true;

        try {
            $cols = $this->pdo->query("SHOW COLUMNS FROM alumni")->fetchAll(PDO::FETCH_COLUMN);
            if (!$cols) {
                return;
            }
            $colMap = array_flip($cols);

            $alterations = [
                'citizen_id'       => "ADD COLUMN citizen_id VARCHAR(30) DEFAULT NULL AFTER student_id",
                'prefix'           => "ADD COLUMN prefix VARCHAR(40) DEFAULT NULL AFTER student_id",
                'address'          => "ADD COLUMN address TEXT DEFAULT NULL AFTER higher_education",
                'batch_gen'        => "ADD COLUMN batch_gen VARCHAR(30) DEFAULT NULL AFTER program_type",
                'career_field'     => "ADD COLUMN career_field VARCHAR(80) DEFAULT NULL AFTER work_status",
                'work_mode'        => "ADD COLUMN work_mode VARCHAR(30) DEFAULT NULL AFTER work_province",
                'experience_years' => "ADD COLUMN experience_years VARCHAR(40) DEFAULT NULL AFTER work_mode",
                'portfolio_url'    => "ADD COLUMN portfolio_url VARCHAR(255) DEFAULT NULL AFTER skills",
                'can_speaker'      => "ADD COLUMN can_speaker TINYINT(1) NOT NULL DEFAULT 0 AFTER can_mentor",
                'mentor_topics'    => "ADD COLUMN mentor_topics VARCHAR(255) DEFAULT NULL AFTER can_speaker",
                'achievements'     => "ADD COLUMN achievements TEXT DEFAULT NULL AFTER alumni_quote",
                'alumni_role'      => "ADD COLUMN alumni_role VARCHAR(80) DEFAULT NULL AFTER is_verified",
                'is_deleted'       => "ADD COLUMN is_deleted TINYINT(1) NOT NULL DEFAULT 0 AFTER is_verified",
                'pdpa_consent'      => "ADD COLUMN pdpa_consent TINYINT(1) NOT NULL DEFAULT 1 AFTER is_deleted",
                'pdpa_consent_date' => "ADD COLUMN pdpa_consent_date DATETIME DEFAULT NULL AFTER pdpa_consent",
            ];

            foreach ($alterations as $colName => $sqlFragment) {
                if (!isset($colMap[$colName])) {
                    try {
                        $this->pdo->exec("ALTER TABLE alumni {$sqlFragment}");
                    } catch (PDOException $e) {
                        // Ignore if concurrent request already added column
                    }
                }
            }

            // Ensure alumni_mentorship_requests table exists
            $this->pdo->exec("CREATE TABLE IF NOT EXISTS alumni_mentorship_requests (
                id INT AUTO_INCREMENT PRIMARY KEY,
                alumni_id INT NOT NULL,
                sender_name VARCHAR(120) NOT NULL,
                sender_role VARCHAR(50) DEFAULT 'student',
                sender_student_id VARCHAR(40) DEFAULT NULL,
                sender_major VARCHAR(100) DEFAULT NULL,
                sender_email VARCHAR(120) NOT NULL,
                sender_phone VARCHAR(50) DEFAULT NULL,
                sender_line VARCHAR(50) DEFAULT NULL,
                topic VARCHAR(150) NOT NULL,
                message TEXT NOT NULL,
                status VARCHAR(30) DEFAULT 'pending',
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                INDEX(alumni_id),
                INDEX(sender_email),
                INDEX(status)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");
        } catch (PDOException $e) {
            // Ignore schema check errors gracefully
        }
    }

    /**
     * Verify if the requester has legitimate authorization to access/modify alumni record (ThaID, OTP, or Session)
     */
    private function isAlumniAuthorized($studentId, $editToken = '') {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if ($isAdmin) {
            return true;
        }

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        if (!empty($_SESSION['alumni_verified_student'][$studentId]) && $_SESSION['alumni_verified_student'][$studentId] > time()) {
            return true;
        }

        if ($editToken !== '') {
            $stmtCheckThaid = $this->pdo->prepare("SELECT id FROM thaid_auth_sessions WHERE student_id = ? AND edit_token = ? AND status = 'verified' AND verified_at >= NOW() - INTERVAL 1 HOUR LIMIT 1");
            $stmtCheckThaid->execute([$studentId, $editToken]);
            if ($stmtCheckThaid->fetch()) {
                return true;
            }

            $stmtCheckToken = $this->pdo->prepare("SELECT id FROM alumni_otp_requests WHERE student_id = ? AND token = ? AND status = 'verified' AND verified_at >= NOW() - INTERVAL 1 HOUR LIMIT 1");
            $stmtCheckToken->execute([$studentId, $editToken]);
            if ($stmtCheckToken->fetch()) {
                return true;
            }
        }

        return false;
    }

    /**
     * Extract prefix (นาย, นางสาว, นาง, ฯลฯ) if embedded in first_name from students table
     */
    private function splitThaiPrefix($rawFirstName) {
        $raw = trim((string)$rawFirstName);
        $prefixes = ['นางสาว', 'ว่าที่ ร.ต.หญิง', 'ว่าที่ ร.ต.', 'ผศ.ดร.', 'อ.ดร.', 'ดร.', 'ผศ.', 'นาย', 'นาง', 'น.ส.'];
        foreach ($prefixes as $p) {
            if (mb_strpos($raw, $p) === 0) {
                $clean = trim(mb_substr($raw, mb_strlen($p)));
                $normPrefix = ($p === 'น.ส.') ? 'นางสาว' : $p;
                return [$normPrefix, $clean !== '' ? $clean : $raw];
            }
        }
        return ['', $raw];
    }

    /**
     * Infer career field from position/skills if career_field is not explicitly set
     */
    private function inferCareerField($careerField, $position, $skills) {
        $cf = trim((string)$careerField);
        if ($cf !== '') {
            return $cf;
        }
        $haystack = mb_strtolower(trim((string)$position . ' ' . (string)$skills));
        if ($haystack === '') {
            return 'other';
        }
        if (preg_match('/(data|ai|machine learning|analytics|bi|power bi|tableau|scientist|สถิติ|วิเคราะห์ข้อมูล)/u', $haystack)) {
            return 'data_ai';
        }
        if (preg_match('/(network|security|cyber|cloud|devops|infra|system|server|cisco|linux|เครือข่าย|ระบบ)/u', $haystack)) {
            return 'network_sec';
        }
        if (preg_match('/(ux|ui|design|graphic|media|video|3d|animation|art|game|กราฟิก|สื่อ|ออกแบบ|ตัดต่อ)/u', $haystack)) {
            return 'ux_media';
        }
        if (preg_match('/(support|helpdesk|it support|technic|ซ่อม|เทคนิค|ดูแลระบบ)/u', $haystack)) {
            return 'it_support';
        }
        if (preg_match('/(marketing|business|sales|project manager|pm|ba|analyst|ecommerce|seo|การตลาด|ธุรกิจ|ประสานงาน)/u', $haystack)) {
            return 'digital_biz';
        }
        if (preg_match('/(ราชการ|ครู|อาจารย์|นักวิชาการ|เทศบาล|อบต|อบจ|รัฐวิสาหกิจ|เจ้าหน้าที่|พนักงานราชการ)/u', $haystack)) {
            return 'gov_edu';
        }
        if (preg_match('/(เจ้าของ|ธุรกิจส่วนตัว|founder|ceo|owner|freelance|ค้าขาย|ผู้ประกอบการ)/u', $haystack)) {
            return 'entrepreneur';
        }
        if (preg_match('/(developer|programmer|software|web|mobile|frontend|backend|fullstack|full-stack|react|php|python|java|flutter|โปรแกรมเมอร์|พัฒนาเว็บ)/u', $haystack)) {
            return 'software_dev';
        }
        return 'other';
    }


    /**
     * Mask an email for privacy display (e.g. em_jennarong_y@crru.ac.th -> em*******_y@crru.ac.th)
     */
    private function maskEmail($email) {
        $email = trim((string)$email);
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'อีเมลไม่ถูกต้อง';
        }
        list($user, $domain) = explode('@', $email, 2);
        $len = mb_strlen($user, 'UTF-8');
        if ($len <= 2) {
            $maskedUser = mb_substr($user, 0, 1, 'UTF-8') . '*';
        } elseif ($len <= 4) {
            $maskedUser = mb_substr($user, 0, 1, 'UTF-8') . str_repeat('*', $len - 1);
        } else {
            $prefix = mb_substr($user, 0, 2, 'UTF-8');
            $suffix = mb_substr($user, -2, 2, 'UTF-8');
            $maskedUser = $prefix . str_repeat('*', max(3, $len - 4)) . $suffix;
        }
        return $maskedUser . '@' . $domain;
    }

    /**
     * Check alumni in existing alumni table OR students table and prefill data
     */
    public function checkAlumniStudent($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));

        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษา"]);
            return;
        }

        // 0. Check if student has expelled/dismissed status in students table
        try {
            $stmtStdDel = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ? AND status IN ('พ้นสภาพ', 'ลาออก', 'คัดชื่อออก') LIMIT 1");
            $stmtStdDel->execute([$studentId]);
            if ($stmtStdDel->fetch(PDO::FETCH_ASSOC)) {
                echo json_encode([
                    "success" => false,
                    "message" => "รหัสนักศึกษานี้มีสถานะพ้นสภาพในระบบ ไม่สามารถขึ้นทะเบียนทำเนียบศิษย์เก่าได้"
                ]);
                return;
            }
        } catch (PDOException $e) {}

        // Fetch student record from students table early
        $studentData = null;
        $stdRow = null;
        try {
            $stmtStd = $this->pdo->prepare("SELECT * FROM students WHERE student_id = ? LIMIT 1");
            $stmtStd->execute([$studentId]);
            $stdRow = $stmtStd->fetch(PDO::FETCH_ASSOC);
            if ($stdRow) {
                $decryptedCid = '';
                if (!empty($stdRow['cid'])) {
                    require_once dirname(__DIR__, 2) . '/config/security.php';
                    $decryptedCid = decrypt_cid($stdRow['cid']);
                }
                $rawPrefix = trim((string)($stdRow['prefix'] ?? ($stdRow['pname_th'] ?? '')));
                list($extractedPrefix, $cleanFirst) = $this->splitThaiPrefix($stdRow['first_name'] ?? '');
                $prefix = $rawPrefix ?: $extractedPrefix;
                $firstName = $cleanFirst ?: trim((string)($stdRow['first_name'] ?? ''));
                $lastName = trim((string)($stdRow['last_name'] ?? ''));
                $fullNameParts = array_filter([$prefix, $firstName, $lastName]);
                $studentData = [
                    'student_id'   => $stdRow['student_id'],
                    'prefix'       => $prefix,
                    'first_name'   => $firstName,
                    'last_name'    => $lastName,
                    'nickname'     => trim((string)($stdRow['nickname'] ?? '')),
                    'full_name'    => implode(' ', $fullNameParts),
                    'citizen_id'   => $decryptedCid,
                    'email'        => trim((string)($stdRow['email'] ?? '')),
                    'major'        => trim((string)($stdRow['major'] ?? '')),
                    'program_type' => trim((string)($stdRow['program_type'] ?? ''))
                ];
            }
        } catch (PDOException $e) {}

        // 1. Check if already registered in alumni table
        $stmtAlumni = $this->pdo->prepare("SELECT * FROM alumni WHERE student_id = ? LIMIT 1");
        $stmtAlumni->execute([$studentId]);
        $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);

        if ($alumni && !empty($alumni['is_deleted'])) {
            echo json_encode([
                "success" => false,
                "message" => "ข้อมูลทำเนียบศิษย์เก่าของรหัสนี้ถูกระงับหรือยกเลิกการแสดงผล กรุณาติดต่อผู้ดูแลระบบ"
            ]);
            return;
        }

        // Estimate batch & graduation year from student_id (first 2 digits)
        $suggestedGradYear = '';
        $suggestedBatchGen = '';
        if (preg_match('/^(\d{2})/', $studentId, $matches)) {
            $entryYear = (int)$matches[1];
            $suggestedBatchGen = 'รหัส ' . $matches[1];
            $program = $alumni['program_type'] ?? ($stdRow['program_type'] ?? '');
            $yearsToAdd = (strpos((string)$program, 'เทียบโอน') !== false) ? 2 : 4;
            $suggestedGradYear = '25' . ($entryYear + $yearsToAdd);
        }

        $csrfToken = $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '');
        $isAdminSession = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);

        // Redacted public view to prevent unauthenticated PII / citizen_id harvesting
        $rawLast = $studentData['last_name'] ?? '';
        $maskedLast = ($rawLast !== '') ? mb_substr($rawLast, 0, 1, 'UTF-8') . '***' : '';
        $publicStudentData = $studentData ? [
            'student_id'   => $studentData['student_id'],
            'prefix'       => '',
            'first_name'   => $studentData['first_name'],
            'last_name'    => $maskedLast,
            'nickname'     => '',
            'full_name'    => trim($studentData['first_name'] . ' ' . $maskedLast),
            'citizen_id'   => '',
            'email'        => '',
            'major'        => $studentData['major'],
            'program_type' => $studentData['program_type']
        ] : null;

        if ($alumni) {
            if ($studentData) {
                if (empty($alumni['citizen_id']) && !empty($studentData['citizen_id'])) {
                    $alumni['citizen_id'] = $studentData['citizen_id'];
                }
                if (empty($alumni['contact_email']) && !empty($studentData['email'])) {
                    $alumni['contact_email'] = $studentData['email'];
                }
            }

            // Check if user is already verified via OTP in this session or via valid edit token
            $isVerified = $isAdminSession;
            if (!$isVerified) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                if (!empty($_SESSION['alumni_verified_student'][$studentId]) && $_SESSION['alumni_verified_student'][$studentId] > time()) {
                    $isVerified = true;
                } else {
                    $editToken = trim((string)($requestData['edit_token'] ?? ''));
                    if ($editToken !== '') {
                        $stmtCheckToken = $this->pdo->prepare("SELECT id FROM alumni_otp_requests WHERE student_id = ? AND token = ? AND status = 'verified' AND verified_at >= NOW() - INTERVAL 1 HOUR LIMIT 1");
                        $stmtCheckToken->execute([$studentId, $editToken]);
                        if ($stmtCheckToken->fetch()) {
                            $isVerified = true;
                            $_SESSION['alumni_verified_student'][$studentId] = time() + 3600;
                        } else {
                            $stmtCheckThaid = $this->pdo->prepare("SELECT id FROM thaid_auth_sessions WHERE student_id = ? AND edit_token = ? AND status = 'verified' AND verified_at >= NOW() - INTERVAL 1 HOUR LIMIT 1");
                            $stmtCheckThaid->execute([$studentId, $editToken]);
                            if ($stmtCheckThaid->fetch()) {
                                $isVerified = true;
                                $_SESSION['alumni_verified_student'][$studentId] = time() + 3600;
                            }
                        }
                    }
                }
            }

            if (!$isVerified) {
                $contactEmail = trim((string)($alumni['contact_email'] ?? ''));
                $hasValidEmail = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) !== false;
                if (!$hasValidEmail && $studentData && filter_var($studentData['email'], FILTER_VALIDATE_EMAIL)) {
                    $contactEmail = $studentData['email'];
                    $hasValidEmail = true;
                }
                echo json_encode([
                    "success" => true,
                    "is_registered" => true,
                    "requires_otp" => true,
                    "has_email" => $hasValidEmail,
                    "has_thaid" => false,
                    "masked_email" => $hasValidEmail ? $this->maskEmail($contactEmail) : null,
                    "student_id" => $studentId,
                    "first_name" => $alumni['first_name'] ?? ($studentData['first_name'] ?? ''),
                    "citizen_id" => '',
                    "student_data" => $publicStudentData,
                    "csrf_token" => $csrfToken,
                    "message" => "พบข้อมูลในระบบทำเนียบศิษย์เก่า เพื่อความปลอดภัยตามมาตรฐาน PDPA ท่านสามารถเข้าสู่ระบบด้วยรหัสนักศึกษาและรหัสผ่านได้เลยครับ"
                ]);
                return;
            }

            if (!empty($alumni['profile_image'])) {
                $alumni['display_image'] = $alumni['profile_image'];
            }
            echo json_encode([
                "success" => true,
                "is_registered" => true,
                "requires_otp" => false,
                "is_verified_editor" => true,
                "found_in_students" => !empty($studentData),
                "citizen_id" => $alumni['citizen_id'] ?? ($studentData['citizen_id'] ?? ''),
                "student_data" => $studentData,
                "alumni" => $alumni,
                "suggested_grad_year" => $suggestedGradYear,
                "suggested_batch_gen" => $suggestedBatchGen,
                "csrf_token" => $csrfToken,
                "message" => "ยืนยันตัวตนสำเร็จ! ระบบดึงข้อมูลเดิมของคุณเพื่อเปิดโหมดแก้ไขข้อมูลเรียบร้อยแล้วครับ"
            ]);
            return;
        }

        // 2. Fallback: Check if student exists in `students` table without exposing sensitive PII publicly
        if ($stdRow) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $isStudentVerified = $isAdminSession || (!empty($_SESSION['alumni_verified_student'][$studentId]) && $_SESSION['alumni_verified_student'][$studentId] > time());
            $contactEmail = trim((string)($stdRow['email'] ?? ''));
            $hasValidEmail = filter_var($contactEmail, FILTER_VALIDATE_EMAIL) !== false;

            if (!$isStudentVerified) {
                echo json_encode([
                    "success" => true,
                    "is_registered" => false,
                    "requires_otp" => true,
                    "has_email" => $hasValidEmail,
                    "masked_email" => $hasValidEmail ? $this->maskEmail($contactEmail) : null,
                    "found_in_students" => true,
                    "citizen_id" => '',
                    "student_data" => $publicStudentData,
                    "alumni" => null,
                    "suggested_grad_year" => $suggestedGradYear,
                    "suggested_batch_gen" => $suggestedBatchGen,
                    "csrf_token" => $csrfToken,
                    "message" => "พบข้อมูลรหัสนักศึกษาในระบบ กรุณายืนยันตัวตนด้วยรหัสผ่าน เลขบัตรประชาชน หรือ Email OTP ก่อนกรอกข้อมูลลงทะเบียน"
                ]);
                return;
            }

            $studentPrefill = [
                'student_id'    => $stdRow['student_id'],
                'citizen_id'    => $studentData['citizen_id'] ?? '',
                'prefix'        => $studentData['prefix'] ?? '',
                'first_name'    => $studentData['first_name'] ?? '',
                'last_name'     => $studentData['last_name'] ?? '',
                'nickname'      => trim((string)($stdRow['nickname'] ?? '')),
                'major'         => '', // ให้ผู้สมัครตอบเอง
                'program_type'  => '', // ให้ผู้สมัครตอบเอง
                'contact_email' => $contactEmail,
                'display_image' => trim((string)($stdRow['profile_image'] ?? '')),
                'batch_gen'     => '',
                'grad_year'     => '',
                'address'       => ''
            ];
            echo json_encode([
                "success" => true,
                "is_registered" => false,
                "found_in_students" => true,
                "citizen_id" => $studentData['citizen_id'] ?? '',
                "student_data" => $studentData,
                "alumni" => $studentPrefill,
                "suggested_grad_year" => $suggestedGradYear,
                "suggested_batch_gen" => $suggestedBatchGen,
                "csrf_token" => $csrfToken,
                "message" => "ยืนยันตัวตนสำเร็จ พบข้อมูลจากฐานข้อมูลนักศึกษา กรุณาระบุสาขาวิชาและข้อมูลการทำงานเพิ่มเติมครับ"
            ]);
        } else {
            echo json_encode([
                "success" => true,
                "is_registered" => false,
                "found_in_students" => false,
                "student_data" => null,
                "alumni" => null,
                "suggested_grad_year" => '',
                "suggested_batch_gen" => '',
                "csrf_token" => $csrfToken,
                "message" => "รหัสนักศึกษานี้ยังไม่ได้ลงทะเบียนในทำเนียบ ท่านสามารถกรอกข้อมูลเพื่อขึ้นทะเบียนศิษย์เก่าใหม่ได้เลยครับ"
            ]);
        }
    }

    /**
     * Send 6-digit OTP code to registered alumni email
     */
    public function sendAlumniOtp($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && (!is_module_enabled('alumni', true) || !is_module_enabled('alumni_register', true))) {
            echo json_encode(["success" => false, "message" => "ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว"]);
            return;
        }

        $studentId = trim((string)($requestData['student_id'] ?? ''));
        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษา"]);
            return;
        }

        // Find alumni
        $stmt = $this->pdo->prepare("SELECT id, first_name, last_name, contact_email, is_deleted FROM alumni WHERE student_id = ? LIMIT 1");
        $stmt->execute([$studentId]);
        $alumni = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$alumni) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลศิษย์เก่าของรหัสนักศึกษานี้ในระบบ"]);
            return;
        }

        if (!empty($alumni['is_deleted'])) {
            echo json_encode(["success" => false, "message" => "ข้อมูลนี้ถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ"]);
            return;
        }

        $email = trim((string)($alumni['contact_email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                $stmtStdMail = $this->pdo->prepare("SELECT email FROM students WHERE student_id = ? LIMIT 1");
                $stmtStdMail->execute([$studentId]);
                $fallbackMail = trim((string)$stmtStdMail->fetchColumn());
                if (filter_var($fallbackMail, FILTER_VALIDATE_EMAIL)) {
                    $email = $fallbackMail;
                }
            } catch (PDOException $e) {}
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["success" => false, "message" => "ไม่พบที่อยู่อีเมลในระบบสำหรับรหัสนี้ ท่านสามารถเลือกยืนยันตัวตนด้วยข้อมูลประจำตัว (ไม่ใช้ ThaID) แทนได้ครับ"]);
            return;
        }

        // Rate Limit check: max 1 request every 60 seconds
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
        $stmtThrottle = $this->pdo->prepare("SELECT created_at FROM alumni_otp_requests WHERE student_id = ? AND created_at > NOW() - INTERVAL 60 SECOND ORDER BY id DESC LIMIT 1");
        $stmtThrottle->execute([$studentId]);
        if ($stmtThrottle->fetch()) {
            echo json_encode(["success" => false, "message" => "ระบบเพิ่งส่งรหัส OTP ไป กรุณารออย่างน้อย 60 วินาทีก่อนขอรหัสใหม่อีกครั้ง"]);
            return;
        }

        // Rate Limit check: max 6 requests per hour per student
        $stmtHour = $this->pdo->prepare("SELECT COUNT(*) FROM alumni_otp_requests WHERE student_id = ? AND created_at > NOW() - INTERVAL 1 HOUR");
        $stmtHour->execute([$studentId]);
        if ((int)$stmtHour->fetchColumn() >= 6) {
            echo json_encode(["success" => false, "message" => "คุณขอรหัส OTP เกินจำนวนครั้งที่กำหนดต่อชั่วโมง กรุณาลองใหม่ในภายหลัง"]);
            return;
        }

        // Invalidate previous pending OTPs
        $stmtExp = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired' WHERE student_id = ? AND status = 'pending'");
        $stmtExp->execute([$studentId]);

        // Generate 6-digit OTP
        $otp = sprintf('%06d', random_int(100000, 999999));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+10 minutes'));

        // Save in DB
        $stmtInsert = $this->pdo->prepare("INSERT INTO alumni_otp_requests (student_id, email, otp_code, status, expires_at, ip_address, created_at) VALUES (?, ?, ?, 'pending', ?, ?, NOW())");
        $stmtInsert->execute([$studentId, $email, $otp, $expiresAt, $ip]);

        // Send Email via PHPMailer
        require_once __DIR__ . '/../../includes/mail_helper.php';

        $fullName = trim(($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? ''));

        try {
            $emailBody = "
                <div style='max-width: 560px; margin: 0 auto; background: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.05);'>
                    <div style='background: linear-gradient(135deg, #333333 0%, #1e1e1e 100%); padding: 28px 24px; text-align: center; border-bottom: 4px solid #f15927;'>
                        <div style='color: #f15927; font-size: 13px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase;'>FACULTY OF DIGITAL TECHNOLOGY • CRRU</div>
                        <h2 style='color: #ffffff; margin: 8px 0 0 0; font-size: 20px; font-weight: 800;'>ระบบทำเนียบและเครือข่ายศิษย์เก่า</h2>
                    </div>
                    <div style='padding: 32px 24px;'>
                        <p style='color: #333333; font-size: 15px; margin: 0 0 16px 0;'>เรียน <strong>คุณ{$fullName}</strong> (รหัสนักศึกษา: {$studentId})</p>
                        <p style='color: #64748b; font-size: 14px; line-height: 1.6; margin: 0 0 24px 0;'>
                            ระบบได้รับการร้องขอ <strong>แก้ไขข้อมูลโปรไฟล์ในทำเนียบศิษย์เก่า</strong> ของท่าน เพื่อความปลอดภัยในการเข้าถึงข้อมูลส่วนตัวตามมาตรฐาน PDPA กรุณานำรหัสความปลอดภัย OTP 6 หลักด้านล่างนี้ไปกรอกในหน้าเว็บไซต์เพื่อยืนยันตัวตน:
                        </p>
                        
                        <div style='background: #fff8f5; border: 2px dashed #f15927; border-radius: 16px; padding: 24px; text-align: center; margin: 24px 0;'>
                            <div style='color: #64748b; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;'>รหัสยืนยันตัวตน (OTP) ของคุณคือ</div>
                            <div style='font-size: 38px; font-weight: 900; letter-spacing: 8px; color: #f15927; margin: 10px 0; font-family: Consolas, monospace;'>{$otp}</div>
                            <div style='color: #d94a1d; font-size: 12px; font-weight: bold;'>* รหัสนี้มีอายุการใช้งาน 10 นาที (ใช้ได้เพียง 1 ครั้ง)</div>
                        </div>

                        <div style='background: #f8fafc; border-left: 4px solid #333333; padding: 14px 16px; border-radius: 8px; margin: 24px 0;'>
                            <div style='font-size: 12px; color: #333333; font-weight: bold; margin-bottom: 4px;'>🔒 ข้อแนะนำด้านความปลอดภัย:</div>
                            <div style='font-size: 12px; color: #64748b; line-height: 1.5;'>
                                หากท่านไม่ได้เป็นผู้ทำรายการร้องขอแก้ไขข้อมูลนี้ กรุณาละเว้นอีเมลฉบับนี้ ข้อมูลโปรไฟล์ของท่านจะยังคงปลอดภัยและไม่มีการเปลี่ยนแปลงใดๆ ทั้งสิ้น
                            </div>
                        </div>

                        <p style='color: #94a3b8; font-size: 12px; text-align: center; margin: 28px 0 0 0; line-height: 1.5;'>
                            คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย<br>
                            DIGIT Alumni & Career Network System
                        </p>
                    </div>
                </div>
            ";
            digit_send_smtp_mail('คณะเทคโนโลยีดิจิทัล มรภ.เชียงราย (DIGIT CRRU)', function ($mail) use ($email, $fullName, $otp, $emailBody) {
                $mail->addAddress($email, $fullName ?: 'ศิษย์เก่า DIGIT');
                $mail->Subject = "รหัสยืนยันตัวตน OTP สำหรับแก้ไขข้อมูลศิษย์เก่า: [{$otp}]";
                $mail->isHTML(true);
                $mail->Body = $emailBody;
            }, 8);
            
            echo json_encode([
                "success" => true,
                "message" => "ส่งรหัส OTP ไปยังอีเมล " . $this->maskEmail($email) . " เรียบร้อยแล้ว กรุณาตรวจสอบกล่องข้อความหรืออีเมลขยะ (Spam/Junk)",
                "masked_email" => $this->maskEmail($email),
                "expires_seconds" => 600,
                "csrf_token" => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
            ]);
        } catch (\Throwable $e) {
            $errDetail = $e->getMessage();
            error_log("Alumni OTP SMTP failed for {$studentId} ({$email}): " . $errDetail);
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถส่งอีเมลได้ในขณะนี้: " . $errDetail . " กรุณาลองใหม่อีกครั้ง หรือติดต่อผู้ดูแลระบบ"
            ]);
        }
    }

    /**
     * Verify submitted 6-digit OTP code and unlock edit session
     */
    public function verifyAlumniOtp($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && (!is_module_enabled('alumni', true) || !is_module_enabled('alumni_register', true))) {
            echo json_encode(["success" => false, "message" => "ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว"]);
            return;
        }

        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $otpCode = trim((string)($requestData['otp_code'] ?? ''));

        if ($studentId === '' || $otpCode === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษาและรหัส OTP ให้ครบถ้วน"]);
            return;
        }

        // Find latest pending OTP
        $stmt = $this->pdo->prepare("SELECT * FROM alumni_otp_requests WHERE student_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            echo json_encode(["success" => false, "message" => "ไม่พบคำขอรหัส OTP หรือรหัสหมดอายุแล้ว กรุณากดขอรหัส OTP ใหม่"]);
            return;
        }

        if (strtotime($row['expires_at']) < time()) {
            $stmtExp = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired' WHERE id = ?");
            $stmtExp->execute([$row['id']]);
            echo json_encode(["success" => false, "message" => "รหัส OTP นี้หมดอายุแล้ว (อายุ 10 นาที) กรุณากดขอรหัส OTP ใหม่"]);
            return;
        }

        if ((int)$row['attempts'] >= 5) {
            $stmtExp = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired' WHERE id = ?");
            $stmtExp->execute([$row['id']]);
            echo json_encode(["success" => false, "message" => "คุณกรอกรหัส OTP ผิดเกิน 5 ครั้ง คำขอนี้ถูกยกเลิกแล้ว กรุณากดขอรหัส OTP ใหม่"]);
            return;
        }

        if ($row['otp_code'] !== $otpCode) {
            $newAttempts = (int)$row['attempts'] + 1;
            $remaining = 5 - $newAttempts;
            $stmtInc = $this->pdo->prepare("UPDATE alumni_otp_requests SET attempts = ? WHERE id = ?");
            $stmtInc->execute([$newAttempts, $row['id']]);
            echo json_encode([
                "success" => false,
                "message" => "รหัส OTP ไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง (เหลือโอกาสกรอกอีก {$remaining} ครั้ง)"
            ]);
            return;
        }

        // Verification SUCCESS!
        $editToken = bin2hex(random_bytes(32));
        $stmtSuccess = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'verified', token = ?, verified_at = NOW() WHERE id = ?");
        $stmtSuccess->execute([$editToken, $row['id']]);

        // Set session
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['alumni_verified_student'][$studentId] = time() + 3600; // 1 hour edit session

        // Fetch full alumni record to prefill
        $stmtAlumni = $this->pdo->prepare("SELECT * FROM alumni WHERE student_id = ? LIMIT 1");
        $stmtAlumni->execute([$studentId]);
        $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);

        if (!empty($alumni['profile_image'])) {
            $alumni['display_image'] = $alumni['profile_image'];
        }

        // Estimate batch & grad_year
        $suggestedGradYear = '';
        $suggestedBatchGen = '';
        if (preg_match('/^(\d{2})/', $studentId, $matches)) {
            $entryYear = (int)$matches[1];
            $suggestedBatchGen = 'รหัส ' . $matches[1];
            $program = $alumni['program_type'] ?? '';
            $yearsToAdd = (strpos((string)$program, 'เทียบโอน') !== false) ? 2 : 4;
            $suggestedGradYear = '25' . ($entryYear + $yearsToAdd);
        }

        unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);

        echo json_encode([
            "success" => true,
            "message" => "ยืนยันรหัส OTP สำเร็จแล้ว! ระบบเปิดโหมดแก้ไขข้อมูลโปรไฟล์ให้คุณเรียบร้อยแล้ว",
            "edit_token" => $editToken,
            "is_registered" => true,
            "is_verified_editor" => true,
            "alumni" => $alumni,
            "suggested_grad_year" => $suggestedGradYear,
            "suggested_batch_gen" => $suggestedBatchGen,
            "csrf_token" => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
        ]);
    }

    /**
     * Non-ThaID: Alternative identity verification via Name/Surname or Citizen ID last 4 digits
     */
    public function verifyAlumniByIdentity($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && (!is_module_enabled('alumni', true) || !is_module_enabled('alumni_register', true))) {
            echo json_encode(["success" => false, "message" => "ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว"]);
            return;
        }

        require_once dirname(__DIR__, 2) . '/config/security.php';
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '0.0.0.0') : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $rateKey = $ip . '|alumni_identity';
        if (function_exists('check_login_rate_limit')) {
            $rl = check_login_rate_limit($rateKey);
            if ($rl === false || (is_array($rl) && !empty($rl['locked']))) {
                http_response_code(429);
                echo json_encode(["success" => false, "message" => "มีการตรวจสอบผิดพลาดเกินกำหนด กรุณารอสักครู่แล้วลองใหม่"]);
                return;
            }
        }

        if (!$isAdmin) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $captchaInput = trim((string)($requestData['captcha'] ?? ''));
            $expectedCaptcha = $_SESSION['captcha_answer'] ?? ($_SESSION['captcha_sum'] ?? null);
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);
            if ($expectedCaptcha === null || $captchaInput === '' || (int)$captchaInput !== (int)$expectedCaptcha) {
                if (function_exists('record_failed_login')) record_failed_login($rateKey);
                echo json_encode(["success" => false, "message" => "รหัสยืนยัน CAPTCHA ไม่ถูกต้อง กรุณากรอกใหม่อีกครั้ง"]);
                return;
            }
        }

        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $verifyType = trim((string)($requestData['verify_type'] ?? '')); // requires 'cid13'
        $verifyValue = trim((string)($requestData['verify_value'] ?? ''));

        if ($studentId === '' || $verifyValue === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุข้อมูลสำหรับยืนยันตัวตนให้ครบถ้วน"]);
            return;
        }

        // Reject weak partial-name or cid_last4 authentication bypasses
        if ($verifyType !== 'cid13') {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "เพื่อความปลอดภัย ปิดรับการยืนยันตัวตนด้วยชื่อบางส่วนหรือเลขท้าย 4 หลักแล้ว กรุณาเข้าสู่ระบบด้วยรหัสผ่าน เลขบัตรประชาชน 13 หลัก Email OTP หรือ ThaID"
            ]);
            return;
        }

        // Fetch alumni record
        $stmt = $this->pdo->prepare("SELECT * FROM alumni WHERE student_id = ? LIMIT 1");
        $stmt->execute([$studentId]);
        $alumni = $stmt->fetch(PDO::FETCH_ASSOC);

        // Fetch student record if available
        $studentRow = null;
        try {
            $stmtStd = $this->pdo->prepare("SELECT * FROM students WHERE student_id = ? LIMIT 1");
            $stmtStd->execute([$studentId]);
            $studentRow = $stmtStd->fetch(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {}

        if (!$alumni && !$studentRow) {
            if (function_exists('record_failed_login')) record_failed_login($rateKey);
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลของรหัสนักศึกษานี้ในระบบ กรุณาตรวจสอบรหัสนักศึกษาอีกครั้ง"]);
            return;
        }

        $cleanDigits = preg_replace('/\D/', '', $verifyValue);
        $isMatched = false;
        if (strlen($cleanDigits) === 13) {
            $decryptedCid = '';
            if (!empty($studentRow['cid'])) {
                $decryptedCid = preg_replace('/\D/', '', (string)decrypt_cid($studentRow['cid']));
            }
            if ($decryptedCid === '' && !empty($alumni['citizen_id'])) {
                $decryptedCid = preg_replace('/\D/', '', (string)$alumni['citizen_id']);
            }
            if (strlen($decryptedCid) === 13 && hash_equals($decryptedCid, $cleanDigits)) {
                $isMatched = true;
            }
        }

        if (!$isMatched) {
            if (function_exists('record_failed_login')) record_failed_login($rateKey);
            echo json_encode([
                "success" => false,
                "message" => "ข้อมูลเลขบัตรประชาชน 13 หลักไม่ตรงกับบันทึกในระบบมหาวิทยาลัย"
            ]);
            return;
        }
        if (function_exists('clear_login_attempts')) clear_login_attempts($rateKey);

        // Generate verified edit token and record in alumni_otp_requests
        $editToken = bin2hex(random_bytes(32));
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        try {
            $stmtInsert = $this->pdo->prepare("INSERT INTO alumni_otp_requests (student_id, email, otp_code, token, status, expires_at, verified_at, ip_address, created_at) VALUES (?, 'identity_verified', 'ID_VERIFIED', ?, 'verified', ?, NOW(), ?, NOW())");
            $stmtInsert->execute([$studentId, $editToken, $expiresAt, $ip]);
        } catch (PDOException $e) {}

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['alumni_verified_student'][$studentId] = time() + 3600;

        $targetAlumni = $alumni ?: $studentRow;
        if (!empty($targetAlumni['profile_image'])) {
            $targetAlumni['display_image'] = $targetAlumni['profile_image'];
        }

        $suggestedGradYear = '';
        $suggestedBatchGen = '';
        if (preg_match('/^(\d{2})/', $studentId, $matches)) {
            $entryYear = (int)$matches[1];
            $suggestedBatchGen = 'รหัส ' . $matches[1];
            $program = $targetAlumni['program_type'] ?? '';
            $yearsToAdd = (strpos((string)$program, 'เทียบโอน') !== false) ? 2 : 4;
            $suggestedGradYear = '25' . ($entryYear + $yearsToAdd);
        }

        unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);

        echo json_encode([
            "success" => true,
            "message" => "ยืนยันตัวตนสำเร็จแล้ว! ระบบเปิดโหมดบันทึกข้อมูลให้ท่านเรียบร้อยแล้วครับ",
            "edit_token" => $editToken,
            "is_registered" => !empty($alumni),
            "is_verified_editor" => true,
            "alumni" => $targetAlumni,
            "suggested_grad_year" => $suggestedGradYear,
            "suggested_batch_gen" => $suggestedBatchGen,
            "csrf_token" => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
        ]);
    }

    /**
     * Direct Alumni Access: Register or Edit profile with Student ID + Email without OTP and without ThaID
     * Auto-populates student_id and email into form, issues edit session & token
     */
    public function directAlumniAccess($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && (!is_module_enabled('alumni', true) || !is_module_enabled('alumni_register', true))) {
            echo json_encode(["success" => false, "message" => "ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว"]);
            return;
        }

        $rawIdent = trim((string)($requestData['student_id'] ?? $requestData['email'] ?? ''));
        $studentId = $rawIdent;
        $password = trim((string)($requestData['password'] ?? ''));
        $email = trim((string)($requestData['email'] ?? ''));

        require_once dirname(__DIR__, 2) . '/config/security.php';
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '0.0.0.0') : ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        $rateKeyIp = $ip . '|alumni_login';
        $rateKeyUser = $ip . '|alumni_login|' . $studentId;
        if (!$isAdmin && function_exists('check_login_rate_limit')) {
            $rlIp = check_login_rate_limit($rateKeyIp);
            $rlUser = check_login_rate_limit($rateKeyUser);
            if ($rlIp === false || $rlUser === false) {
                if (function_exists('record_security_event')) {
                    record_security_event('ALUMNI LOGIN LOCKED', "ล็อกอินศิษย์เก่าผิดพลาดหลายครั้ง (รหัส: {$studentId})", 'medium', 'LOCKED 429');
                }
                http_response_code(429);
                echo json_encode([
                    "success" => false,
                    "message" => "พยายามเข้าสู่ระบบผิดพลาดหลายครั้ง กรุณารอสักครู่แล้วลองใหม่อีกครั้ง"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        // Validate Human Verification (CAPTCHA) and consume one-time CAPTCHA answer
        if (!$isAdmin) {
            if (session_status() === PHP_SESSION_NONE) {
                @session_start();
            }
            $captchaInput = trim((string)($requestData['captcha'] ?? ''));
            $expectedCaptcha = $_SESSION['captcha_answer'] ?? ($_SESSION['captcha_sum'] ?? null);
            unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);

            if ($expectedCaptcha === null || $captchaInput === '' || (int)$captchaInput !== (int)$expectedCaptcha) {
                if (function_exists('record_failed_login')) {
                    record_failed_login($rateKeyIp);
                }
                echo json_encode([
                    "success" => false,
                    "message" => "รหัสยืนยันความเป็นมนุษย์ (CAPTCHA) ไม่ถูกต้อง กรุณาคำนวณผลลัพธ์ในภาพใหม่อีกครั้ง"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
        }

        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษาเพื่อเข้าสู่ระบบ"]);
            return;
        }

        // Support CRRU email (e.g. 651413006@crru.ac.th) or student ID
        $cleanId = $studentId;
        $emailPrefix = '';
        $cleanPrefixDigits = '';
        if (strpos($cleanId, '@') !== false) {
            $parts = explode('@', $cleanId);
            $emailPrefix = trim($parts[0]);
            $cleanPrefixDigits = preg_replace('/\D+/', '', $emailPrefix);
        } else {
            $cleanPrefixDigits = preg_replace('/\D+/', '', $cleanId);
        }
        $loginDigits = $cleanPrefixDigits;
        $crruMail = ($emailPrefix !== '') ? ($emailPrefix . '@crru.ac.th') : ($cleanId . '@crru.ac.th');

        // 0. Check if student has expelled/dismissed status in students table
        if (!$isAdmin) {
            try {
                $stmtStdDel = $this->pdo->prepare("SELECT id FROM students WHERE (student_id = ? OR student_id = ? OR email = ? OR email = ?) AND status IN ('พ้นสภาพ', 'ลาออก', 'คัดชื่อออก') LIMIT 1");
                $stmtStdDel->execute([$cleanId, $loginDigits, $cleanId, $crruMail]);
                if ($stmtStdDel->fetch(PDO::FETCH_ASSOC)) {
                    echo json_encode([
                        "success" => false,
                        "message" => "รหัสนักศึกษานี้มีสถานะพ้นสภาพในระบบ ไม่สามารถเข้าใช้งานระบบได้"
                    ]);
                    return;
                }
            } catch (PDOException $e) {}
        }

        // Look up student in students table (by student_id, clean digits, email, or cid hash)
        $cidLookup = (strlen($loginDigits) === 13) ? (function_exists('cid_lookup_hash') ? cid_lookup_hash($loginDigits) : hash('sha256', $loginDigits)) : $cleanId;

        $stmtStd = $this->pdo->prepare("SELECT * FROM students WHERE is_deleted = 0 AND (student_id = ? OR student_id = ? OR student_id = ? OR email = ? OR email = ? OR cid = ? OR cid_hash = ?) LIMIT 1");
        $stmtStd->execute([$cleanId, $loginDigits, $emailPrefix, $cleanId, $crruMail, $cleanId, $cidLookup]);
        $studentRow = $stmtStd->fetch(PDO::FETCH_ASSOC);

        // Also check alumni table for existence / fallback citizen_id / student_id / email
        $almCheck = null;
        try {
            $stmtAlmCheck = $this->pdo->prepare("SELECT * FROM alumni WHERE is_deleted = 0 AND (student_id = ? OR student_id = ? OR student_id = ? OR contact_email = ? OR contact_email = ? OR citizen_id = ? OR citizen_id = ?) LIMIT 1");
            $stmtAlmCheck->execute([$cleanId, $loginDigits, $emailPrefix, $cleanId, $crruMail, $cleanId, $loginDigits]);
            $almCheck = $stmtAlmCheck->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {}

        if (!$studentRow && !$almCheck) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลรหัสนักศึกษานี้ในระบบ กรุณาตรวจสอบข้อมูลอีกครั้ง"]);
            return;
        }

        // Real student ID
        $realStudentId = $studentRow ? (string)$studentRow['student_id'] : ($almCheck ? (string)$almCheck['student_id'] : ($loginDigits ?: ($emailPrefix ?: $cleanId)));

        // Decrypt citizen ID upfront
        $decryptedCid = '';
        if ($studentRow && !empty($studentRow['cid'])) {
            require_once dirname(__DIR__, 2) . '/config/security.php';
            $decryptedCid = decrypt_cid($studentRow['cid']);
        }
        if (empty($decryptedCid) && !empty($studentRow['citizen_id'])) {
            $decryptedCid = preg_replace('/\D+/', '', (string)$studentRow['citizen_id']);
        }
        if (empty($decryptedCid) && $almCheck && !empty($almCheck['citizen_id'])) {
            $decryptedCid = preg_replace('/\D+/', '', (string)$almCheck['citizen_id']);
        }

        $isInitialLogin = false;

        // Verify credentials strictly
        if ($password !== '') {
            $trimmedPass = trim((string)$password);
            $cleanPassDigits = preg_replace('/\D+/', '', $password);

            $isFullCidMatch = (
                strlen($decryptedCid) === 13 &&
                strlen($cleanPassDigits) === 13 &&
                hash_equals($decryptedCid, $cleanPassDigits)
            );

            $valid = false;
            $dbPass = $studentRow ? trim((string)($studentRow['password'] ?? '')) : '';

            if ($dbPass !== '') {
                // Account has password configured: NEVER bypass with student_id or CID
                if (password_verify($password, $dbPass) || password_verify($trimmedPass, $dbPass)) {
                    $valid = true;
                } elseif (strpos($dbPass, '$2') !== 0 && strpos($dbPass, '$argon2') !== 0 && (hash_equals($dbPass, $password) || hash_equals($dbPass, $trimmedPass))) {
                    $valid = true;
                    // Upgrade legacy plaintext to secure bcrypt
                    $this->pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?")
                              ->execute([password_hash($password, PASSWORD_DEFAULT), $realStudentId]);
                }
            } else {
                // Initial account activation (no password set yet): require full 13-digit Thai National ID
                if ($isFullCidMatch) {
                    $valid = true;
                    $isInitialLogin = true;
                }
            }

            if (!$valid) {
                if (function_exists('record_failed_login')) {
                    record_failed_login($rateKeyIp);
                    record_failed_login($rateKeyUser);
                }
                http_response_code(401);
                echo json_encode([
                    "success" => false,
                    "message" => $dbPass !== ''
                        ? "รหัสผ่านไม่ถูกต้อง กรุณาตรวจสอบรหัสผ่านอีกครั้ง หรือกด 'ลืมรหัสผ่าน' เพื่อส่ง OTP ไปยังอีเมลครับ"
                        : "บัญชีนี้ยังไม่ได้ตั้งรหัสผ่าน กรุณากรอกเลขประจำตัวประชาชน 13 หลักให้ถูกต้อง หรือยืนยันตัวตนผ่าน Email OTP / ThaID"
                ]);
                return;
            }
            if (function_exists('clear_login_attempts')) {
                clear_login_attempts($rateKeyIp);
                clear_login_attempts($rateKeyUser);
            }
        } else {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "กรุณากรอกรหัสผ่าน (หากเข้าใช้งานครั้งแรก กรุณากรอกเลขประจำตัวประชาชน 13 หลัก หรือยืนยันผ่าน Email OTP / ThaID)"
            ]);
            return;
        }

        // Generate verified edit token valid for 1 hour
        $editToken = bin2hex(random_bytes(32));
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));
        $targetEmail = $email ?: ($studentRow['email'] ?? ($almCheck['contact_email'] ?? ''));

        try {
            $stmtInsert = $this->pdo->prepare("INSERT INTO alumni_otp_requests (student_id, email, otp_code, token, status, expires_at, verified_at, ip_address, created_at) VALUES (?, ?, 'DIRECT_ACCESS', ?, 'verified', ?, NOW(), ?, NOW())");
            $stmtInsert->execute([$realStudentId, $targetEmail ?: 'no-email', $editToken, $expiresAt, $ip]);
            if ($studentId !== $realStudentId) {
                $stmtInsert->execute([$studentId, $targetEmail ?: 'no-email', $editToken, $expiresAt, $ip]);
            }
        } catch (PDOException $e) {}

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['alumni_verified_student'][$realStudentId] = time() + 3600;
        if ($studentId !== $realStudentId) {
            $_SESSION['alumni_verified_student'][$studentId] = time() + 3600;
        }
        $_SESSION['alumni_verified_email'][$realStudentId] = $targetEmail;
        $_SESSION['alumni_edit_token'][$realStudentId] = $editToken;
        $_SESSION['alumni_auth_method'] = 'direct';

        // Student Data block
        $studentData = null;
        if ($studentRow) {
            list($extractedPrefix, $cleanFirst) = $this->splitThaiPrefix($studentRow['first_name'] ?? '');
            $studentData = [
                'student_id'   => $studentRow['student_id'],
                'prefix'       => $extractedPrefix,
                'first_name'   => $cleanFirst ?: trim((string)($studentRow['first_name'] ?? '')),
                'last_name'    => trim((string)($studentRow['last_name'] ?? '')),
                'nickname'     => trim((string)($studentRow['nickname'] ?? '')),
                'full_name'    => trim(($cleanFirst ?: ($studentRow['first_name'] ?? '')) . ' ' . ($studentRow['last_name'] ?? '')),
                'citizen_id'   => $decryptedCid,
                'email'        => trim((string)($studentRow['email'] ?? '')),
                'major'        => trim((string)($studentRow['major'] ?? '')),
                'program_type' => trim((string)($studentRow['program_type'] ?? ''))
            ];
        }

        // Check if existing in alumni table
        $stmtAlumni = $this->pdo->prepare("SELECT * FROM alumni WHERE student_id = ? LIMIT 1");
        $stmtAlumni->execute([$realStudentId]);
        $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);

        $isExisting = false;
        $targetAlumni = null;

        if ($alumni) {
            $isExisting = true;
            $targetAlumni = $alumni;
            if (empty($targetAlumni['contact_email'])) {
                $targetAlumni['contact_email'] = $targetEmail;
            }
            if (empty($targetAlumni['citizen_id']) && !empty($decryptedCid)) {
                $targetAlumni['citizen_id'] = $decryptedCid;
            }
            if (empty($targetAlumni['first_name']) && $studentData) {
                $targetAlumni['first_name'] = $studentData['first_name'];
                $targetAlumni['last_name']  = $studentData['last_name'];
            }
        } else {
            // New alumni registration prefilled from student database
            $targetAlumni = [
                'student_id'    => $realStudentId,
                'citizen_id'    => $decryptedCid,
                'contact_email' => $targetEmail,
                'prefix'        => $studentData['prefix'] ?? '',
                'first_name'    => $studentData['first_name'] ?? '',
                'last_name'     => $studentData['last_name'] ?? '',
                'nickname'      => $studentRow['nickname'] ?? '',
                'major'         => '',
                'program_type'  => '',
                'batch_gen'     => '',
                'grad_year'     => '',
                'address'       => '',
                'display_image' => $studentRow['profile_image'] ?? ''
            ];
        }

        if (!empty($targetAlumni['profile_image'])) {
            $targetAlumni['display_image'] = $targetAlumni['profile_image'];
        }

        $suggestedGradYear = '';
        $suggestedBatchGen = '';
        if (preg_match('/^(\d{2})/', $realStudentId, $matches)) {
            $entryYear = (int)$matches[1];
            $suggestedBatchGen = 'รหัส ' . $matches[1];
            $program = $targetAlumni['program_type'] ?? ($studentRow['program_type'] ?? '');
            $yearsToAdd = (strpos((string)$program, 'เทียบโอน') !== false) ? 2 : 4;
            $suggestedGradYear = '25' . ($entryYear + $yearsToAdd);
        }

        unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);

        echo json_encode([
            "success"             => true,
            "status"              => "verified",
            "message"             => $isExisting 
                ? "พบประวัติเดิมในทำเนียบศิษย์เก่า! เข้าสู่โหมดปรับปรุงข้อมูลเรียบร้อยแล้วครับ" 
                : "ยินดีต้อนรับสู่ระบบทำเนียบศิษย์เก่า! พร้อมบันทึกประวัติทันทีครับ",
            "edit_token"          => $editToken,
            "student_id"          => $realStudentId,
            "citizen_id"          => $decryptedCid,
            "email"               => $targetEmail,
            "is_registered"       => $isExisting,
            "is_initial_login"    => $isInitialLogin,
            "force_change_password" => $isInitialLogin,
            "is_verified_editor"  => true,
            "auth_method"         => "direct",
            "student_data"        => $studentData,
            "alumni"              => $targetAlumni,
            "suggested_grad_year" => $suggestedGradYear,
            "suggested_batch_gen" => $suggestedBatchGen,
            "csrf_token"          => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
        ]);
    }

    /**
     * ThaID: Initiate Digital ID authentication session and return QR code data
     */
    public function initiateThaidAuth($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && (!is_module_enabled('alumni', true) || !is_module_enabled('alumni_register', true))) {
            echo json_encode(["success" => false, "message" => "ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว"]);
            return;
        }

        require_once __DIR__ . '/../../config/thaid.php';

        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $alumni = null;
        if ($studentId !== '') {
            // Check if student exists in alumni or students
            $stmtAlumni = $this->pdo->prepare("SELECT id, first_name, last_name FROM alumni WHERE student_id = ? LIMIT 1");
            $stmtAlumni->execute([$studentId]);
            $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);
        }

        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        try {
            $authSession = thaid_create_auth_session($this->pdo, $studentId ?: null, $ip, $userAgent);
            echo json_encode([
                "success"          => true,
                "session_id"       => $authSession['session_id'],
                "qr_data"          => $authSession['qr_data'],
                "auth_url"         => $authSession['auth_url'],
                "expires_seconds"  => $authSession['expires_seconds'],
                "is_mock"          => $authSession['is_mock'],
                "student_id"       => $studentId,
                "student_name"     => $alumni ? trim(($alumni['first_name'] ?? '') . ' ' . ($alumni['last_name'] ?? '')) : '',
                "message"          => "สร้างรหัส QR Code สำหรับ ThaID สำเร็จ"
            ]);
        } catch (Exception $e) {
            echo json_encode(["success" => false, "message" => "ไม่สามารถสร้างเซสชัน ThaID ได้: " . $e->getMessage()]);
        }
    }

    /**
     * ThaID: Polling endpoint to check if QR code has been verified on mobile
     */
    public function checkThaidAuthStatus($requestData) {
        $sessionId = trim((string)($requestData['session_id'] ?? ''));
        if ($sessionId === '') {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสเซสชัน"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM thaid_auth_sessions WHERE session_id = ? LIMIT 1");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            echo json_encode(["success" => false, "status" => "not_found", "message" => "ไม่พบเซสชันการยืนยันตัวตน"]);
            return;
        }

        // Check expiry
        if (strtotime($session['expires_at']) < time() && $session['status'] === 'pending') {
            $this->pdo->prepare("UPDATE thaid_auth_sessions SET status = 'expired' WHERE id = ?")->execute([$session['id']]);
            echo json_encode(["success" => false, "status" => "expired", "message" => "QR Code หมดอายุแล้ว กรุณาสร้าง QR Code ใหม่"]);
            return;
        }

        if ($session['status'] !== 'verified') {
            echo json_encode(["success" => true, "status" => $session['status']]);
            return;
        }

        // Verified! Setup authenticated editor session
        $studentId = $session['student_id'];
        $editToken = $session['edit_token'] ?: bin2hex(random_bytes(32));

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if ($studentId) {
            $_SESSION['alumni_verified_student'][$studentId] = time() + 3600;
        }

        // Fetch alumni record
        $alumni = null;
        $isExistingAlumni = false;
        if ($studentId) {
            $stmtAlumni = $this->pdo->prepare("SELECT * FROM alumni WHERE student_id = ? LIMIT 1");
            $stmtAlumni->execute([$studentId]);
            $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);

            if ($alumni) {
                $isExistingAlumni = true;
                if (!empty($alumni['profile_image'])) {
                    $alumni['display_image'] = $alumni['profile_image'];
                }
            }
        }

        // Estimate batch & grad_year
        $suggestedGradYear = '';
        $suggestedBatchGen = '';
        if ($studentId && preg_match('/^(\d{2})/', $studentId, $matches)) {
            $entryYear = (int)$matches[1];
            $suggestedBatchGen = 'รหัส ' . $matches[1];
            $program = $alumni['program_type'] ?? '';
            $yearsToAdd = (strpos((string)$program, 'เทียบโอน') !== false) ? 2 : 4;
            $suggestedGradYear = '25' . ($entryYear + $yearsToAdd);
        }

        // Fallback to students table if not registered in alumni yet
        if (!$alumni && $studentId) {
            try {
                $stmtStd = $this->pdo->prepare("SELECT student_id, first_name, last_name, nickname, major, program_type, email, profile_image FROM students WHERE student_id = ? LIMIT 1");
                $stmtStd->execute([$studentId]);
                $stdRow = $stmtStd->fetch(PDO::FETCH_ASSOC);
                if ($stdRow) {
                    list($extractedPrefix, $cleanFirst) = $this->splitThaiPrefix($stdRow['first_name'] ?? '');
                    $alumni = [
                        'student_id'    => $stdRow['student_id'],
                        'prefix'        => $extractedPrefix,
                        'first_name'    => $cleanFirst,
                        'last_name'     => trim((string)($stdRow['last_name'] ?? '')),
                        'nickname'      => trim((string)($stdRow['nickname'] ?? '')),
                        'major'         => '', // ให้ผู้สมัครตอบเอง
                        'program_type'  => '', // ให้ผู้สมัครตอบเอง
                        'contact_email' => trim((string)($stdRow['email'] ?? '')),
                        'display_image' => trim((string)($stdRow['profile_image'] ?? '')),
                        'batch_gen'     => '', // ให้ผู้สมัครตอบเอง
                        'grad_year'     => ''  // ให้ผู้สมัครตอบเอง
                    ];
                }
            } catch (PDOException $e) {}
        }

        echo json_encode([
            "success"             => true,
            "status"              => "verified",
            "message"             => $isExistingAlumni ? "ยืนยันตัวตนผ่านแอป ThaID สำเร็จแล้ว! ยินดีต้อนรับเข้าสู่โหมดแก้ไขข้อมูล" : "ยืนยันตัวตนผ่านแอป ThaID สำเร็จแล้ว! กรุณาระบุสาขาวิชาและข้อมูลการศึกษาด้านล่างครับ",
            "edit_token"          => $editToken,
            "student_id"          => $studentId,
            "is_registered"       => $isExistingAlumni,
            "is_verified_editor"  => true,
            "thaid_verified"      => true,
            "alumni"              => $alumni,
            "suggested_grad_year" => $isExistingAlumni ? $suggestedGradYear : '',
            "suggested_batch_gen" => $isExistingAlumni ? $suggestedBatchGen : '',
            "csrf_token"          => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
        ]);
    }

    /**
     * ThaID: Simulate instant verification for development / demonstration mode
     */
    public function simulateThaidAuth($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        $allowMock = strtolower(trim((string)($_ENV['THAID_ALLOW_MOCK_ENDPOINTS'] ?? 'false'))) === 'true';
        if (!$allowMock && !$isAdmin) {
            http_response_code(403);
            echo json_encode(["success" => false, "message" => "ThaID simulation endpoint is disabled in this environment."]);
            return;
        }

        $sessionId = trim((string)($requestData['session_id'] ?? ''));
        if ($sessionId === '') {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสเซสชัน"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM thaid_auth_sessions WHERE session_id = ? AND expires_at > NOW() LIMIT 1");
        $stmt->execute([$sessionId]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            echo json_encode(["success" => false, "message" => "ไม่พบเซสชันหรือเซสชันหมดอายุ"]);
            return;
        }

        $studentId = trim((string)($session['student_id'] ?? ''));
        if ($studentId === '') {
            $reqStudentId = trim((string)($requestData['student_id'] ?? ''));
            if ($reqStudentId !== '') {
                $studentId = $reqStudentId;
            } else {
                echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษาสำหรับจำลอง ThaID"]);
                return;
            }
        }

        $editToken = bin2hex(random_bytes(32));

        // Mark session as verified with studentId
        $stmtUp = $this->pdo->prepare("UPDATE thaid_auth_sessions SET 
            status = 'verified', 
            student_id = ?,
            edit_token = ?, 
            verified_at = NOW() 
            WHERE id = ?");
        $stmtUp->execute([$studentId, $editToken, $session['id']]);

        // Mark alumni as thaid_verified if exists
        $this->pdo->prepare("UPDATE alumni SET thaid_verified = 1, thaid_verified_at = NOW() WHERE student_id = ?")->execute([$studentId]);

        // If called directly in browser, show a friendly success page
        if ($_SERVER['REQUEST_METHOD'] === 'GET') {
            echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>ThaID Verified</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc;color:#1e293b}.card{background:#fff;padding:2.5rem;border-radius:1.5rem;box-shadow:0 10px 25px rgba(0,0,0,0.06);text-align:center;max-width:380px}h2{color:#059669;margin-top:0}</style></head><body><div class="card"><h2>✓ ยืนยันตัวตน ThaID สำเร็จ</h2><p style="color:#64748b;font-size:14px;line-height:1.6">ระบบ ThaID ยืนยันตัวตนศิษย์เก่าเรียบร้อยแล้ว หน้าจอหลักบนคอมพิวเตอร์ของคุณจะเข้าสู่ระบบโดยอัตโนมัติ</p><button onclick="window.close()" style="background:#f15927;color:#fff;border:none;padding:12px 24px;border-radius:12px;cursor:pointer;font-weight:bold;margin-top:12px">ปิดหน้าต่างนี้</button></div><script>setTimeout(function(){ if(window.opener){ window.close(); } }, 2000);</script></body></html>';
            return;
        }

        echo json_encode([
            "success"    => true,
            "message"    => "จำลองการยืนยันตัวตนผ่าน ThaID สำเร็จ",
            "session_id" => $sessionId,
            "student_id" => $studentId,
            "edit_token" => $editToken
        ]);
    }

    /**
     * ThaID: Real OAuth2 / OpenID Connect callback from DOPA server
     */
    public function thaidCallback($requestData) {
        require_once __DIR__ . '/../../config/thaid.php';

        $code = trim((string)($requestData['code'] ?? ''));
        $state = trim((string)($requestData['state'] ?? ''));

        if ($code === '' || $state === '') {
            echo "ThaID Error: Missing code or state parameter.";
            return;
        }

        // Find session by state
        $stmt = $this->pdo->prepare("SELECT * FROM thaid_auth_sessions WHERE state = ? AND status = 'pending' LIMIT 1");
        $stmt->execute([$state]);
        $session = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$session) {
            echo "ThaID Error: Session expired or invalid.";
            return;
        }

        $config = thaid_get_config();

        // Exchange code for token with DOPA endpoint
        $ch = curl_init($config['token_endpoint'] ?? THAID_TOKEN_ENDPOINT);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'grant_type'    => 'authorization_code',
            'code'          => $code,
            'redirect_uri'  => $config['redirect_uri'],
            'client_id'     => $config['client_id'],
            'client_secret' => THAID_CLIENT_SECRET
        ]));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $res = curl_exec($ch);
        curl_close($ch);

        $tokenData = json_decode($res, true);
        $accessToken = $tokenData['access_token'] ?? '';

        if (!$accessToken) {
            echo "ThaID Error: Failed to obtain access token from DOPA.";
            return;
        }

        // Request UserInfo (PID, name, birthdate)
        $chInfo = curl_init(THAID_USERINFO_ENDPOINT);
        curl_setopt($chInfo, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($chInfo, CURLOPT_HTTPHEADER, [
            "Authorization: Bearer {$accessToken}"
        ]);
        curl_setopt($chInfo, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($chInfo, CURLOPT_TIMEOUT, 15);
        $resInfo = curl_exec($chInfo);
        curl_close($chInfo);

        $userInfo = json_decode($resInfo, true);
        $pid = trim((string)($userInfo['pid'] ?? ''));

        $editToken = bin2hex(random_bytes(32));
        $cidHash = function_exists('cid_lookup_hash') ? cid_lookup_hash($pid) : hash('sha256', $pid);

        // Update session
        $stmtUp = $this->pdo->prepare("UPDATE thaid_auth_sessions SET 
            status = 'verified', 
            edit_token = ?, 
            citizen_id_hash = ?, 
            thaid_sub = ?, 
            verified_at = NOW() 
            WHERE id = ?");
        $stmtUp->execute([
            $editToken,
            $cidHash,
            $userInfo['sub'] ?? null,
            $session['id']
        ]);

        // Update alumni
        $this->pdo->prepare("UPDATE alumni SET thaid_verified = 1, thaid_verified_at = NOW() WHERE student_id = ?")->execute([$session['student_id']]);

        // Show friendly success redirect
        echo '<!DOCTYPE html><html><head><meta charset="utf-8"><title>ThaID Verified</title><style>body{font-family:sans-serif;display:flex;align-items:center;justify-content:center;height:100vh;margin:0;background:#f8fafc;color:#1e293b}.card{background:#fff;padding:2.5rem;border-radius:1.5rem;box-shadow:0 10px 25px rgba(0,0,0,0.06);text-align:center;max-width:380px}h2{color:#059669;margin-top:0}</style></head><body><div class="card"><h2>✓ ยืนยันตัวตน ThaID สำเร็จ</h2><p style="color:#64748b;font-size:14px;line-height:1.6">ระบบ ThaID ยืนยันตัวตนศิษย์เก่าเรียบร้อยแล้ว หน้าจอหลักบนคอมพิวเตอร์ของคุณจะเข้าสู่ระบบโดยอัตโนมัติ</p><button onclick="window.close()" style="background:#f15927;color:#fff;border:none;padding:12px 24px;border-radius:12px;cursor:pointer;font-weight:bold;margin-top:12px">ปิดหน้าต่างนี้</button></div><script>setTimeout(function(){ if(window.opener){ window.close(); } }, 2000);</script></body></html>';
    }

    /**
     * Save or update alumni profile directly in alumni table
     */
    public function saveAlumniProfile($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && !is_module_enabled('alumni_register', true)) {
            echo json_encode(["success" => false, "message" => "ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว"]);
            return;
        }

        $studentId = trim((string)($requestData['student_id'] ?? ''));
        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษา"]);
            return;
        }

        $prefix = trim((string)($requestData['prefix'] ?? ''));
        $firstName = trim((string)($requestData['first_name'] ?? ''));
        $lastName = trim((string)($requestData['last_name'] ?? ''));
        $nickname = trim((string)($requestData['nickname'] ?? ''));
        $major = trim((string)($requestData['major'] ?? ''));
        $programType = trim((string)($requestData['program_type'] ?? 'ภาคปกติ'));
        $batchGen = trim((string)($requestData['batch_gen'] ?? ''));
        if ($batchGen === '') {
            $studentCode = trim((string)($requestData['student_code'] ?? ''));
            $batchNum = trim((string)($requestData['batch_number'] ?? ''));
            $parts = [];
            if ($studentCode !== '') {
                $bare = preg_replace('/^รหัส\s*/u', '', $studentCode);
                $parts[] = 'รหัส ' . $bare;
            }
            if ($batchNum !== '') {
                $bare = preg_replace('/^รุ่น(ที่)?\s*/u', '', $batchNum);
                $parts[] = 'รุ่นที่ ' . $bare;
            }
            if (!empty($parts)) {
                $batchGen = implode(' ', $parts);
            }
        }

        // Fallback: If firstName or lastName is empty, retrieve from students table or existing alumni record
        if ($firstName === '' || $lastName === '') {
            try {
                $stmtStd = $this->pdo->prepare("SELECT first_name, last_name, prefix, nickname FROM students WHERE student_id = ? LIMIT 1");
                $stmtStd->execute([$studentId]);
                $stdRow = $stmtStd->fetch(PDO::FETCH_ASSOC);
                if ($stdRow) {
                    if ($firstName === '') {
                        list($extractedPrefix, $cleanFirst) = $this->splitThaiPrefix($stdRow['first_name'] ?? '');
                        $firstName = $cleanFirst ?: trim((string)($stdRow['first_name'] ?? ''));
                        if ($prefix === '' && $extractedPrefix) {
                            $prefix = $extractedPrefix;
                        }
                    }
                    if ($lastName === '') {
                        $lastName = trim((string)($stdRow['last_name'] ?? ''));
                    }
                    if ($prefix === '' && !empty($stdRow['prefix'])) {
                        $prefix = trim((string)$stdRow['prefix']);
                    }
                    if ($nickname === '' && !empty($stdRow['nickname'])) {
                        $nickname = trim((string)$stdRow['nickname']);
                    }
                }
            } catch (PDOException $e) {}
        }

        if ($firstName === '' || $lastName === '') {
            try {
                $stmtAlm = $this->pdo->prepare("SELECT first_name, last_name, prefix, nickname FROM alumni WHERE student_id = ? LIMIT 1");
                $stmtAlm->execute([$studentId]);
                $almRow = $stmtAlm->fetch(PDO::FETCH_ASSOC);
                if ($almRow) {
                    if ($firstName === '') $firstName = trim((string)($almRow['first_name'] ?? ''));
                    if ($lastName === '') $lastName = trim((string)($almRow['last_name'] ?? ''));
                    if ($prefix === '' && !empty($almRow['prefix'])) $prefix = trim((string)$almRow['prefix']);
                    if ($nickname === '' && !empty($almRow['nickname'])) $nickname = trim((string)$almRow['nickname']);
                }
            } catch (PDOException $e) {}
        }

        if ($firstName === '' || $lastName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อจริงและนามสกุล"]);
            return;
        }

        if (!$isAdmin) {
            try {
                $stmtStdDel = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ? AND status IN ('พ้นสภาพ', 'ลาออก', 'คัดชื่อออก') LIMIT 1");
                $stmtStdDel->execute([$studentId]);
                if ($stmtStdDel->fetch(PDO::FETCH_ASSOC)) {
                    echo json_encode(["success" => false, "message" => "รหัสนักศึกษานี้มีสถานะพ้นสภาพในระบบ ไม่สามารถบันทึกข้อมูลได้"]);
                    return;
                }
            } catch (PDOException $e) {}
        }

        $hasBatchField = isset($requestData['batch_gen']) || isset($requestData['student_code']) || isset($requestData['batch_number']);
        if (!$hasBatchField && $batchGen === '' && preg_match('/^(\d{2})/', $studentId, $m)) {
            $batchGen = 'รหัส ' . $m[1];
        }

        // Check existing alumni record
        $stmtExisting = $this->pdo->prepare("SELECT * FROM alumni WHERE student_id = ? LIMIT 1");
        $stmtExisting->execute([$studentId]);
        $existing = $stmtExisting->fetch(PDO::FETCH_ASSOC);

        // Security Check: Require verified session or edit_token for both creating and updating alumni profiles
        $editToken = trim((string)($requestData['edit_token'] ?? ''));
        if (!$isAdmin) {
            if (!$this->isAlumniAuthorized($studentId, $editToken)) {
                http_response_code(401);
                echo json_encode([
                    "success" => false,
                    "requires_otp" => true,
                    "message" => "เซสชันการแก้ไขข้อมูลหมดอายุหรือไม่ได้รับอนุญาต กรุณายืนยันตัวตนผ่าน ThaID หรือรหัส OTP ทางอีเมลใหม่อีกครั้งเพื่อความปลอดภัยในการบันทึกข้อมูล"
                ]);
                return;
            }
        }

        if ($existing) {
            if (!isset($requestData['prefix']) && !empty($existing['prefix'])) $prefix = $existing['prefix'];
            if (!isset($requestData['nickname']) && !empty($existing['nickname'])) $nickname = $existing['nickname'];
            if (!isset($requestData['major']) && !empty($existing['major'])) $major = $existing['major'];
            if (!isset($requestData['program_type']) && !empty($existing['program_type'])) $programType = $existing['program_type'];
            if (!isset($requestData['batch_gen']) && !empty($existing['batch_gen'])) $batchGen = $existing['batch_gen'];
        }

        $gradYear = isset($requestData['grad_year']) ? trim((string)$requestData['grad_year']) : ($existing['grad_year'] ?? '');
        $higherEducation = isset($requestData['higher_education']) ? trim((string)$requestData['higher_education']) : ($existing['higher_education'] ?? '');
        $address = isset($requestData['address']) ? trim((string)$requestData['address']) : ($existing['address'] ?? '');
        $citizenId = isset($requestData['citizen_id']) ? trim((string)$requestData['citizen_id']) : ($existing['citizen_id'] ?? '');
        if ($citizenId === '') {
            try {
                $stmtC = $this->pdo->prepare("SELECT cid FROM students WHERE student_id = ? LIMIT 1");
                $stmtC->execute([$studentId]);
                $rawC = $stmtC->fetchColumn();
                if (!empty($rawC)) {
                    require_once dirname(__DIR__, 2) . '/config/security.php';
                    $citizenId = decrypt_cid($rawC);
                }
            } catch (PDOException $e) {}
        }
        
        if (isset($requestData['work_status'])) {
            $rawStatus = $requestData['work_status'];
            $validStatuses = ['employed', 'business', 'study', 'freelance', 'looking'];
            if (is_array($rawStatus)) {
                $statusList = array_values(array_intersect($rawStatus, $validStatuses));
            } else {
                $parts = array_map('trim', explode(',', (string)$rawStatus));
                $statusList = array_values(array_intersect($parts, $validStatuses));
            }
            $workStatus = !empty($statusList) ? implode(',', $statusList) : 'employed';
        } else {
            $workStatus = $existing['work_status'] ?? 'employed';
        }

        $careerField = isset($requestData['career_field']) ? trim((string)$requestData['career_field']) : ($existing['career_field'] ?? '');
        $company = isset($requestData['company']) ? trim((string)$requestData['company']) : ($existing['company'] ?? '');
        $position = isset($requestData['position']) ? trim((string)$requestData['position']) : ($existing['position'] ?? '');
        $workProvince = isset($requestData['work_province']) ? trim((string)$requestData['work_province']) : ($existing['work_province'] ?? '');
        $workMode = isset($requestData['work_mode']) ? trim((string)$requestData['work_mode']) : ($existing['work_mode'] ?? '');
        $experienceYears = isset($requestData['experience_years']) ? trim((string)$requestData['experience_years']) : ($existing['experience_years'] ?? '');
        $companyLat = isset($requestData['company_lat']) ? trim((string)$requestData['company_lat']) : ($existing['company_lat'] ?? '');
        $companyLng = isset($requestData['company_lng']) ? trim((string)$requestData['company_lng']) : ($existing['company_lng'] ?? '');
        $salaryRange = isset($requestData['salary_range']) ? trim((string)$requestData['salary_range']) : ($existing['salary_range'] ?? '');
        $skills = isset($requestData['skills']) ? trim((string)$requestData['skills']) : ($existing['skills'] ?? '');
        $portfolioUrl = isset($requestData['portfolio_url']) ? trim((string)$requestData['portfolio_url']) : ($existing['portfolio_url'] ?? '');

        if (isset($requestData['can_mentor'])) {
            $canMentor = !empty($requestData['can_mentor']) ? 1 : 0;
        } else {
            $canMentor = isset($existing['can_mentor']) ? (int)$existing['can_mentor'] : 0;
        }

        if (isset($requestData['can_speaker'])) {
            $canSpeaker = !empty($requestData['can_speaker']) ? 1 : 0;
        } else {
            $canSpeaker = isset($existing['can_speaker']) ? (int)$existing['can_speaker'] : 0;
        }

        if (isset($requestData['mentor_topics'])) {
            $rawMentorTopics = $requestData['mentor_topics'];
            if (is_array($rawMentorTopics)) {
                $mentorTopics = implode(', ', array_filter(array_map('trim', $rawMentorTopics)));
            } else {
                $mentorTopics = trim((string)$rawMentorTopics);
            }
        } else {
            $mentorTopics = $existing['mentor_topics'] ?? '';
        }

        if (isset($requestData['has_job_vacancy'])) {
            $hasJobVacancy = !empty($requestData['has_job_vacancy']) ? 1 : 0;
        } else {
            $hasJobVacancy = isset($existing['has_job_vacancy']) ? (int)$existing['has_job_vacancy'] : 0;
        }

        $jobVacancyDetail = isset($requestData['job_vacancy_detail']) ? trim((string)$requestData['job_vacancy_detail']) : ($existing['job_vacancy_detail'] ?? '');
        $alumniQuote = isset($requestData['alumni_quote']) ? trim((string)$requestData['alumni_quote']) : ($existing['alumni_quote'] ?? '');
        $achievements = isset($requestData['achievements']) ? trim((string)$requestData['achievements']) : ($existing['achievements'] ?? '');

        $contactEmail = isset($requestData['contact_email']) ? trim((string)$requestData['contact_email']) : ($existing['contact_email'] ?? '');
        $contactPhone = isset($requestData['contact_phone']) ? trim((string)$requestData['contact_phone']) : ($existing['contact_phone'] ?? '');
        $socialLinkedin = isset($requestData['social_linkedin']) ? trim((string)$requestData['social_linkedin']) : ($existing['social_linkedin'] ?? '');
        $socialFacebook = isset($requestData['social_facebook']) ? trim((string)$requestData['social_facebook']) : ($existing['social_facebook'] ?? '');
        $socialLine = isset($requestData['social_line']) ? trim((string)$requestData['social_line']) : ($existing['social_line'] ?? '');
        $isPublic = isset($requestData['is_public']) ? ((int)$requestData['is_public'] ? 1 : 0) : (isset($existing['is_public']) ? (int)$existing['is_public'] : 1);

        $profileImage = $existing['profile_image'] ?? null;
        if (!empty($requestData['remove_photo'])) {
            $profileImage = null;
        }

        // Handle profile photo upload with server-side auto-adjustment (1:1 Smart Crop & Optimization)
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] !== UPLOAD_ERR_NO_FILE) {
            if ($_FILES['profile_photo']['error'] === UPLOAD_ERR_INI_SIZE || $_FILES['profile_photo']['error'] === UPLOAD_ERR_FORM_SIZE) {
                echo json_encode(["success" => false, "message" => "ขนาดไฟล์รูปภาพเกินขีดจำกัดที่เซิร์ฟเวอร์กำหนด กรุณาเลือกรูปภาพที่มีขนาดเล็กลงครับ"]);
                return;
            }
            if ($_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
                $file = $_FILES['profile_photo'];
                $maxSize = 10 * 1024 * 1024; // รองรับสูงสุด 10 MB เพื่อนำมาปรับย่อขนาดและสัดส่วนอัตโนมัติ
                if ($file['size'] > $maxSize) {
                    echo json_encode(["success" => false, "message" => "ขนาดไฟล์รูปภาพต้องไม่เกิน 10 MB"]);
                    return;
                }

                $uploadedName = $this->processProfileImageUpload($file, $studentId);
                if ($uploadedName) {
                    $profileImage = $uploadedName;
                } else {
                    echo json_encode(["success" => false, "message" => "ไม่สามารถประมวลผลรูปภาพได้ รองรับเฉพาะไฟล์รูปภาพ JPG, PNG, WEBP เท่านั้น"]);
                    return;
                }
            }
        }

        if ($existing) {
            $sql = "UPDATE alumni SET 
                citizen_id = :citizen_id,
                prefix = :prefix,
                first_name = :first_name,
                last_name = :last_name,
                nickname = :nickname,
                major = :major,
                program_type = :program_type,
                batch_gen = :batch_gen,
                grad_year = :grad_year,
                higher_education = :higher_education,
                address = :address,
                work_status = :work_status,
                career_field = :career_field,
                company = :company,
                position = :position,
                work_province = :work_province,
                work_mode = :work_mode,
                experience_years = :experience_years,
                company_lat = :company_lat,
                company_lng = :company_lng,
                salary_range = :salary_range,
                skills = :skills,
                portfolio_url = :portfolio_url,
                can_mentor = :can_mentor,
                can_speaker = :can_speaker,
                mentor_topics = :mentor_topics,
                has_job_vacancy = :has_job_vacancy,
                job_vacancy_detail = :job_vacancy_detail,
                alumni_quote = :alumni_quote,
                achievements = :achievements,
                profile_image = :profile_image,
                contact_email = :contact_email,
                contact_phone = :contact_phone,
                social_linkedin = :social_linkedin,
                social_facebook = :social_facebook,
                social_line = :social_line,
                is_public = :is_public,
                is_deleted = 0,
                pdpa_consent = 1,
                pdpa_consent_date = NOW(),
                updated_at = NOW()
                WHERE student_id = :student_id";
        } else {
            $sql = "INSERT INTO alumni (
                student_id, citizen_id, prefix, first_name, last_name, nickname, major, program_type, batch_gen, grad_year,
                higher_education, address, work_status, career_field, company, position, work_province, work_mode, experience_years,
                company_lat, company_lng, salary_range, skills, portfolio_url,
                can_mentor, can_speaker, mentor_topics, has_job_vacancy, job_vacancy_detail,
                alumni_quote, achievements, profile_image,
                contact_email, contact_phone, social_linkedin, social_facebook, social_line, is_public,
                is_verified, is_deleted, pdpa_consent, pdpa_consent_date, created_at, updated_at
            ) VALUES (
                :student_id, :citizen_id, :prefix, :first_name, :last_name, :nickname, :major, :program_type, :batch_gen, :grad_year,
                :higher_education, :address, :work_status, :career_field, :company, :position, :work_province, :work_mode, :experience_years,
                :company_lat, :company_lng, :salary_range, :skills, :portfolio_url,
                :can_mentor, :can_speaker, :mentor_topics, :has_job_vacancy, :job_vacancy_detail,
                :alumni_quote, :achievements, :profile_image,
                :contact_email, :contact_phone, :social_linkedin, :social_facebook, :social_line, :is_public,
                1, 0, 1, NOW(), NOW(), NOW()
            )";
        }

        $stmtSave = $this->pdo->prepare($sql);
        $params = [
            ':student_id'         => $studentId,
            ':citizen_id'         => $citizenId ?: null,
            ':prefix'             => $prefix ?: null,
            ':first_name'         => $firstName,
            ':last_name'          => $lastName,
            ':nickname'           => $nickname ?: null,
            ':major'              => $major ?: null,
            ':program_type'       => $programType,
            ':batch_gen'          => $batchGen ?: null,
            ':grad_year'          => $gradYear ?: null,
            ':higher_education'   => $higherEducation ?: null,
            ':address'            => $address ?: null,
            ':work_status'        => $workStatus,
            ':career_field'       => $careerField ?: null,
            ':company'            => $company ?: null,
            ':position'           => $position ?: null,
            ':work_province'      => $workProvince ?: null,
            ':work_mode'          => $workMode ?: null,
            ':experience_years'   => $experienceYears ?: null,
            ':company_lat'        => $companyLat ?: null,
            ':company_lng'        => $companyLng ?: null,
            ':salary_range'       => $salaryRange ?: null,
            ':skills'             => $skills ?: null,
            ':portfolio_url'      => $portfolioUrl ?: null,
            ':can_mentor'         => $canMentor,
            ':can_speaker'        => $canSpeaker,
            ':mentor_topics'      => $mentorTopics ?: null,
            ':has_job_vacancy'    => $hasJobVacancy,
            ':job_vacancy_detail' => $jobVacancyDetail ?: null,
            ':alumni_quote'       => $alumniQuote ?: null,
            ':achievements'       => $achievements ?: null,
            ':profile_image'      => $profileImage,
            ':contact_email'      => $contactEmail ?: null,
            ':contact_phone'      => $contactPhone ?: null,
            ':social_linkedin'    => $socialLinkedin ?: null,
            ':social_facebook'    => $socialFacebook ?: null,
            ':social_line'        => $socialLine ?: null,
            ':is_public'          => $isPublic
        ];

        // Determine if authenticated via ThaID
        $isThaidAuth = false;
        if (!empty($_SESSION['alumni_thaid_verified'][$studentId])) {
            $isThaidAuth = true;
        } elseif ($editToken !== '') {
            try {
                $stmtCheckThaid = $this->pdo->prepare("SELECT id FROM thaid_auth_sessions WHERE student_id = ? AND edit_token = ? AND status = 'verified' LIMIT 1");
                $stmtCheckThaid->execute([$studentId, $editToken]);
                if ($stmtCheckThaid->fetch()) {
                    $isThaidAuth = true;
                }
            } catch (PDOException $e) {}
        }

        try {
            $stmtSave->execute($params);
            if ($isThaidAuth) {
                try {
                    $this->pdo->prepare("UPDATE alumni SET thaid_verified = 1, thaid_verified_at = NOW() WHERE student_id = ?")->execute([$studentId]);
                } catch (PDOException $e) {}
            }

            // ซิงค์ข้อมูลศิษย์เก่าและบันทึกการยินยอม PDPA เข้าสู่ตาราง students โดยอัตโนมัติ
            try {
                require_once dirname(__DIR__, 2) . '/includes/thai_cid.php';
                require_once dirname(__DIR__, 2) . '/includes/student_profile_helpers.php';
                
                $protectedCid = null;
                $cidHash = null;
                if (!empty($citizenId)) {
                    $protectedCid = encrypt_cid($citizenId);
                    $cidHash = cid_lookup_hash($citizenId);
                }
                
                $checkStu = $this->pdo->prepare("SELECT id, first_name, last_name, cid, status, major, email, phone FROM students WHERE student_id = ? LIMIT 1");
                $checkStu->execute([$studentId]);
                $existingStudent = $checkStu->fetch(PDO::FETCH_ASSOC);
                $normMajor = normalize_student_major($major ?? '');

                if ($existingStudent) {
                    $upFields = ["pdpa_accepted = 1", "pdpa_accepted_at = COALESCE(pdpa_accepted_at, NOW())"];
                    $upParams = [];
                    if (empty($existingStudent['first_name']) && !empty($firstName)) {
                        $upFields[] = "first_name = ?";
                        $upParams[] = $firstName;
                    }
                    if (empty($existingStudent['last_name']) && !empty($lastName)) {
                        $upFields[] = "last_name = ?";
                        $upParams[] = $lastName;
                    }
                    if (!empty($normMajor) && empty($existingStudent['major'])) {
                        $upFields[] = "major = ?";
                        $upParams[] = $normMajor;
                    }
                    if (!empty($email) && empty($existingStudent['email'])) {
                        $upFields[] = "email = ?";
                        $upParams[] = $email;
                    }
                    if (!empty($phone) && empty($existingStudent['phone'])) {
                        $upFields[] = "phone = ?";
                        $upParams[] = $phone;
                    }
                    if (!empty($protectedCid) && empty($existingStudent['cid'])) {
                        $upFields[] = "cid = ?, cid_hash = ?";
                        $upParams[] = $protectedCid;
                        $upParams[] = $cidHash;
                    }
                    if (empty($existingStudent['status']) || $existingStudent['status'] === 'ปกติ') {
                        $upFields[] = "status = 'สำเร็จการศึกษา'";
                    }
                    $upParams[] = $existingStudent['id'];
                    $this->pdo->prepare("UPDATE students SET " . implode(", ", $upFields) . " WHERE id = ?")->execute($upParams);
                } else {
                    $insStmt = $this->pdo->prepare("INSERT INTO students 
                        (student_id, first_name, last_name, nickname, email, phone, cid, cid_hash, status, faculty, major, program_type, profile_image, pdpa_accepted, pdpa_accepted_at, is_deleted)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'สำเร็จการศึกษา', 'คณะเทคโนโลยีดิจิทัล', ?, ?, ?, 1, NOW(), 0)");
                    $insStmt->execute([
                        $studentId,
                        $firstName ?: 'ศิษย์เก่า',
                        $lastName ?: 'รหัส ' . $studentId,
                        $nickname ?: null,
                        $email ?: null,
                        $phone ?: null,
                        $protectedCid,
                        $cidHash,
                        $normMajor,
                        $programType ?: '4_year',
                        $profileImage ?: null
                    ]);
                }
            } catch (\Throwable $eStu) {
                error_log("Alumni auto-sync to students error: " . $eStu->getMessage());
            }

            // จดจำตัวตนลง Session เพื่อให้ graduate_survey สามารถดึงข้อมูลอัตโนมัติได้ทันที
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            $_SESSION['portfolio_student_id'] = $studentId;
            $_SESSION['student_id'] = $studentId;

            // ตรวจสอบว่าเคยตอบแบบสอบถามภาวะการมีงานทำไปแล้วหรือไม่
            $surveySubmitted = false;
            try {
                $chkSurvey = $this->pdo->prepare("SELECT id FROM graduate_surveys WHERE student_id = ? LIMIT 1");
                $chkSurvey->execute([$studentId]);
                if ($chkSurvey->fetch()) {
                    $surveySubmitted = true;
                }
            } catch (PDOException $e) {}

            if (ob_get_length()) {
                ob_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode([
                "success" => true,
                "is_update" => (bool)$existing,
                "message" => $existing
                    ? "อัปเดตข้อมูลโปรไฟล์ศิษย์เก่าเรียบร้อยแล้ว ขอบคุณที่ร่วมเป็นส่วนหนึ่งของทำเนียบศิษย์เก่า คณะเทคโนโลยีดิจิทัล!"
                    : "ลงทะเบียนศิษย์เก่าสำเร็จแล้ว ยินดีต้อนรับสู่ทำเนียบศิษย์เก่า คณะเทคโนโลยีดิจิทัล!",
                "student_id" => $studentId,
                "survey_submitted" => $surveySubmitted,
                "csrf_token" => $_SESSION['csrf_token'] ?? (function_exists('generate_csrf_token') ? generate_csrf_token() : '')
            ]);
        } catch (PDOException $e) {
            if (ob_get_length()) {
                ob_clean();
            }
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * Get public alumni directory list with comprehensive filters, sorting, and search
     */
    public function getAlumniList($requestData) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && !is_module_enabled('alumni', true)) {
            echo json_encode(["success" => false, "closed" => true, "message" => "ระบบทำเนียบศิษย์เก่าปิดให้บริการชั่วคราว"]);
            return;
        }

        $search = trim((string)($requestData['search'] ?? ''));
        $major = trim((string)($requestData['major'] ?? ''));
        $gradYear = trim((string)($requestData['grad_year'] ?? ''));
        $workStatus = trim((string)($requestData['work_status'] ?? ''));
        $careerField = trim((string)($requestData['career_field'] ?? ''));
        $workProvince = trim((string)($requestData['work_province'] ?? ''));
        $workMode = trim((string)($requestData['work_mode'] ?? ''));
        $skillFilter = trim((string)($requestData['skill'] ?? ''));
        $batchGen = trim((string)($requestData['batch_gen'] ?? ''));
        $sortBy = trim((string)($requestData['sort_by'] ?? 'recommended'));

        $canMentor = isset($requestData['can_mentor']) && $requestData['can_mentor'] !== '' ? (int)$requestData['can_mentor'] : null;
        $canSpeaker = isset($requestData['can_speaker']) && $requestData['can_speaker'] !== '' ? (int)$requestData['can_speaker'] : null;
        $hasJobVacancy = isset($requestData['has_job_vacancy']) && $requestData['has_job_vacancy'] !== '' ? (int)$requestData['has_job_vacancy'] : null;

        $page = max(1, (int)($requestData['page'] ?? 1));
        $limit = max(1, min(100, (int)($requestData['limit'] ?? 12)));
        $offset = ($page - 1) * $limit;

        $conditions = [
            "a.is_public = 1",
            "a.is_verified = 1",
            "(a.is_deleted = 0 OR a.is_deleted IS NULL)"
        ];
        $params = [];

        if ($search !== '') {
            $conditions[] = "(
                a.first_name LIKE :s1 OR 
                a.last_name LIKE :s2 OR 
                a.nickname LIKE :s3 OR 
                a.student_id LIKE :s4 OR 
                a.company LIKE :s5 OR 
                a.position LIKE :s6 OR 
                a.skills LIKE :s7 OR 
                a.work_province LIKE :s8 OR 
                a.achievements LIKE :s9 OR 
                a.mentor_topics LIKE :s10
            )";
            $searchTerm = "%{$search}%";
            for ($i = 1; $i <= 10; $i++) {
                $params[":s{$i}"] = $searchTerm;
            }
        }

        if ($major !== '') {
            $conditions[] = "a.major = :major";
            $params[':major'] = $major;
        }

        if ($gradYear !== '') {
            $conditions[] = "a.grad_year = :grad_year";
            $params[':grad_year'] = $gradYear;
        }

        if ($batchGen !== '') {
            $cleanBatch = preg_replace('/[^\d]/', '', $batchGen);
            if (!empty($cleanBatch)) {
                $conditions[] = "(a.batch_gen LIKE :batch_gen_text OR a.student_id LIKE :batch_gen_sid)";
                $params[':batch_gen_text'] = "%{$cleanBatch}%";
                $params[':batch_gen_sid'] = "{$cleanBatch}%";
            } else {
                $conditions[] = "a.batch_gen LIKE :batch_gen";
                $params[':batch_gen'] = "%{$batchGen}%";
            }
        }

        if ($workStatus !== '') {
            if ($workStatus === 'employed') {
                $conditions[] = "FIND_IN_SET('employed', a.work_status) > 0";
            } elseif ($workStatus === 'business') {
                $conditions[] = "FIND_IN_SET('business', a.work_status) > 0";
            } else {
                $conditions[] = "FIND_IN_SET(:work_status, a.work_status) > 0";
                $params[':work_status'] = $workStatus;
            }
        }

        if ($careerField !== '') {
            $conditions[] = "a.career_field = :career_field";
            $params[':career_field'] = $careerField;
        }

        if ($workProvince !== '') {
            $conditions[] = "a.work_province LIKE :work_province";
            $params[':work_province'] = "%{$workProvince}%";
        }

        if ($workMode !== '') {
            if ($workMode === 'flexible') {
                $conditions[] = "a.work_mode IN ('hybrid', 'remote')";
            } else {
                $conditions[] = "a.work_mode = :work_mode";
                $params[':work_mode'] = $workMode;
            }
        }

        if ($skillFilter !== '') {
            $conditions[] = "a.skills LIKE :skill_filter";
            $params[':skill_filter'] = "%{$skillFilter}%";
        }

        if ($canMentor !== null && $canMentor === 1) {
            $conditions[] = "a.can_mentor = 1";
        }

        if ($canSpeaker !== null && $canSpeaker === 1) {
            $conditions[] = "a.can_speaker = 1";
        }

        if ($hasJobVacancy !== null && $hasJobVacancy === 1) {
            $conditions[] = "a.has_job_vacancy = 1";
        }

        $whereClause = implode(" AND ", $conditions);

        // Determine sort order (Leadership roles pinned first on recommended & leadership sort)
        $rolePriorityCase = "CASE 
            WHEN a.alumni_role = 'president' THEN 1
            WHEN a.alumni_role = 'vice_president' THEN 2
            WHEN a.alumni_role = 'committee' THEN 3
            WHEN a.alumni_role = 'batch_rep' THEN 4
            WHEN a.alumni_role = 'advisor' THEN 5
            WHEN a.alumni_role IS NOT NULL AND a.alumni_role != '' THEN 6
            ELSE 99
        END ASC";

        switch ($sortBy) {
            case 'latest':
                $orderBy = "a.updated_at DESC, a.id DESC";
                break;
            case 'grad_desc':
                $orderBy = "CAST(COALESCE(NULLIF(a.grad_year, ''), '0') AS UNSIGNED) DESC, a.id DESC";
                break;
            case 'grad_asc':
                $orderBy = "CASE WHEN a.grad_year IS NULL OR a.grad_year = '' THEN 9999 ELSE CAST(a.grad_year AS UNSIGNED) END ASC, a.id DESC";
                break;
            case 'name_asc':
                $orderBy = "a.first_name ASC, a.last_name ASC";
                break;
            case 'leadership':
                $orderBy = "{$rolePriorityCase}, a.can_mentor DESC, a.can_speaker DESC, a.updated_at DESC, a.id DESC";
                break;
            case 'recommended':
            default:
                $orderBy = "{$rolePriorityCase}, a.can_mentor DESC, a.has_job_vacancy DESC, a.can_speaker DESC, a.updated_at DESC, a.id DESC";
                break;
        }

        // Count total
        $countSql = "SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$whereClause}";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        // Fetch data (excluding sensitive salary_range, phone, and private social channels for public privacy)
        $sql = "SELECT 
                    a.id, a.student_id, a.prefix, a.first_name, a.last_name, a.nickname,
                    a.major, a.program_type, a.batch_gen, a.grad_year, a.higher_education,
                    a.work_status, a.career_field, a.company, a.position,
                    a.work_province, a.work_mode, a.experience_years,
                    a.skills, a.portfolio_url,
                    a.can_mentor, a.can_speaker, a.mentor_topics,
                    a.has_job_vacancy, a.job_vacancy_detail,
                    a.alumni_quote, a.achievements,
                    a.contact_email, a.social_linkedin,
                    a.is_verified, a.thaid_verified, a.alumni_role, a.updated_at,
                    COALESCE(NULLIF(a.profile_image, ''), '') AS display_image
                FROM alumni a 
                LEFT JOIN students s ON a.student_id = s.student_id
                WHERE {$whereClause}
                ORDER BY {$orderBy}
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $alumniList = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Enrich inferred career_field, batch_gen, masked_student_id & linkedin if blank on legacy rows
        foreach ($alumniList as &$row) {
            if (empty($row['career_field'])) {
                $row['inferred_career_field'] = $this->inferCareerField('', $row['position'] ?? '', $row['skills'] ?? '');
            } else {
                $row['inferred_career_field'] = $row['career_field'];
            }
            if (empty($row['batch_gen']) && preg_match('/^(\d{2})/', (string)($row['student_id'] ?? ''), $m)) {
                $row['batch_gen'] = 'รหัส ' . $m[1];
            }

            // LinkedIn URL normalize
            if (!empty($row['social_linkedin'])) {
                $lnk = trim($row['social_linkedin']);
                if (!preg_match('~^https?://~i', $lnk)) {
                    $row['social_linkedin'] = 'https://' . ltrim($lnk, '/');
                } else {
                    $row['social_linkedin'] = $lnk;
                }
            } else {
                $row['social_linkedin'] = '';
            }

            // PDPA Masked student ID (e.g., 601413***) - Privacy by Design: Never expose raw student ID in public API response
            $sid = (string)($row['student_id'] ?? '');
            if (strlen($sid) >= 6) {
                $row['masked_student_id'] = substr($sid, 0, strlen($sid) - 3) . '***';
            } else {
                $row['masked_student_id'] = $sid;
            }
            // Overwrite student_id with masked version to guarantee privacy protection on wire
            $row['student_id'] = $row['masked_student_id'];
        }
        unset($row);

        echo json_encode([
            "success" => true,
            "data" => $alumniList,
            "total" => $total,
            "page" => $page,
            "limit" => $limit,
            "total_pages" => max(1, (int)ceil($total / $limit))
        ]);
    }

    /**
     * Get aggregate alumni network statistics, analytics breakdowns, and workplace map pins
     */
    public function getAlumniStats($requestData = []) {
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin && function_exists('is_module_enabled') && !is_module_enabled('alumni', true)) {
            echo json_encode(["success" => false, "closed" => true, "message" => "ระบบทำเนียบศิษย์เก่าปิดให้บริการชั่วคราว"]);
            return;
        }

        $publicWhere = "a.is_public = 1 AND a.is_verified = 1 AND (a.is_deleted = 0 OR a.is_deleted IS NULL)";

        $totalAlumni = (int)$this->pdo->query("SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere}")->fetchColumn();
        
        $employedCount = (int)$this->pdo->query("SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND (FIND_IN_SET('employed', a.work_status) > 0 OR FIND_IN_SET('business', a.work_status) > 0 OR FIND_IN_SET('freelance', a.work_status) > 0)")->fetchColumn();
        
        $mentorCount = (int)$this->pdo->query("SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND a.can_mentor = 1")->fetchColumn();

        $speakerCount = (int)$this->pdo->query("SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND a.can_speaker = 1")->fetchColumn();
        
        $jobVacancyCount = (int)$this->pdo->query("SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND a.has_job_vacancy = 1")->fetchColumn();

        $employmentRate = $totalAlumni > 0 ? round(($employedCount / $totalAlumni) * 100, 1) : 0;

        // Distinct majors, graduation years, batches, and provinces
        $majors = $this->pdo->query("SELECT DISTINCT a.major FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND a.major IS NOT NULL AND a.major != '' ORDER BY a.major ASC")->fetchAll(PDO::FETCH_COLUMN);
        $gradYears = $this->pdo->query("SELECT DISTINCT a.grad_year FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND a.grad_year IS NOT NULL AND a.grad_year != '' ORDER BY a.grad_year DESC")->fetchAll(PDO::FETCH_COLUMN);
        $provinces = $this->pdo->query("SELECT DISTINCT a.work_province FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere} AND a.work_province IS NOT NULL AND a.work_province != '' ORDER BY a.work_province ASC")->fetchAll(PDO::FETCH_COLUMN);

        $batchRows = $this->pdo->query("SELECT DISTINCT a.batch_gen, a.student_id FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$publicWhere}")->fetchAll(PDO::FETCH_ASSOC);
        $batchSet = [];
        foreach ($batchRows as $bRow) {
            $bg = trim((string)($bRow['batch_gen'] ?? ''));
            if ($bg !== '') {
                $batchSet[$bg] = true;
            }
            if (preg_match('/^(\d{2})/', (string)($bRow['student_id'] ?? ''), $mB)) {
                $batchSet['รหัส ' . $mB[1]] = true;
            }
        }
        $batches = array_keys($batchSet);
        rsort($batches);

        // Fetch public rows for rich insights (skills, career fields, provinces, featured quotes, leadership)
        $stmtAll = $this->pdo->query("
            SELECT a.id, a.student_id, a.prefix, a.first_name, a.last_name, a.nickname, a.major, a.batch_gen, a.grad_year,
                   a.work_status, a.career_field, a.company, a.position, a.work_province, a.work_mode,
                   a.salary_range,
                   a.skills, a.can_mentor, a.can_speaker, a.has_job_vacancy,
                   a.alumni_role, a.thaid_verified,
                   a.alumni_quote, COALESCE(NULLIF(a.profile_image, ''), '') AS display_image
            FROM alumni a
            LEFT JOIN students s ON a.student_id = s.student_id
            WHERE {$publicWhere}
            ORDER BY a.updated_at DESC
        ");
        $allPublic = $stmtAll->fetchAll(PDO::FETCH_ASSOC);

        $careerCounts = [];
        $majorCounts = [];
        $provinceCounts = [];
        $workModeCounts = ['onsite' => 0, 'hybrid' => 0, 'remote' => 0];
        $employmentStatusCounts = [
            'employed'      => 0,
            'business'      => 0,
            'freelance'     => 0,
            'further_study' => 0,
            'seeking'       => 0
        ];
        $salaryCounts = [
            '<15000'      => 0,
            '15000-25000' => 0,
            '25001-35000' => 0,
            '35001-50000' => 0,
            '>50000'      => 0
        ];
        $majorEmployment = [];
        $skillCounts = [];
        $skillOriginalNames = [];
        $mapLocations = [];
        $featuredQuotes = [];
        $leadershipMembers = [];
        $rolePriorityMap = [
            'president'      => 1,
            'vice_president' => 2,
            'committee'      => 3,
            'batch_rep'      => 4,
            'advisor'        => 5,
            'volunteer'      => 6
        ];

        foreach ($allPublic as $row) {
            // Leadership / Network Drivers collection
            $aRole = trim((string)($row['alumni_role'] ?? ''));
            if ($aRole !== '') {
                $batchLabel = trim((string)($row['batch_gen'] ?? ''));
                if ($batchLabel === '' && preg_match('/^(\d{2})/', (string)($row['student_id'] ?? ''), $mBatch)) {
                    $batchLabel = 'รหัส ' . $mBatch[1];
                }
                $leadershipMembers[] = [
                    'id'             => (int)$row['id'],
                    'name'           => trim(($row['prefix'] ?? '') . ($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                    'nickname'       => $row['nickname'] ?? '',
                    'major'          => $row['major'] ?? 'คณะเทคโนโลยีดิจิทัล',
                    'batch_gen'      => $batchLabel,
                    'grad_year'      => $row['grad_year'] ?? '',
                    'position'       => $row['position'] ?? '',
                    'company'        => $row['company'] ?? '',
                    'alumni_role'    => $aRole,
                    'role_priority'  => $rolePriorityMap[$aRole] ?? 6,
                    'thaid_verified' => (int)($row['thaid_verified'] ?? 0),
                    'can_mentor'     => (int)($row['can_mentor'] ?? 0),
                    'can_speaker'    => (int)($row['can_speaker'] ?? 0),
                    'display_image'  => $row['display_image'] ?? ''
                ];
            }

            // Career field
            $cf = $this->inferCareerField($row['career_field'] ?? '', $row['position'] ?? '', $row['skills'] ?? '');
            $careerCounts[$cf] = ($careerCounts[$cf] ?? 0) + 1;

            // Employment status aggregation
            $ws = trim((string)($row['work_status'] ?? ''));
            if (strpos($ws, 'employed') !== false) {
                $employmentStatusCounts['employed']++;
            } elseif (strpos($ws, 'business') !== false) {
                $employmentStatusCounts['business']++;
            } elseif (strpos($ws, 'freelance') !== false) {
                $employmentStatusCounts['freelance']++;
            } elseif (strpos($ws, 'further_study') !== false) {
                $employmentStatusCounts['further_study']++;
            } else {
                $employmentStatusCounts['seeking']++;
            }

            // Salary range aggregation
            $sal = trim((string)($row['salary_range'] ?? ''));
            if ($sal !== '' && isset($salaryCounts[$sal])) {
                $salaryCounts[$sal]++;
            } elseif (strpos($sal, '50000') !== false || strpos($sal, '80000') !== false) {
                $salaryCounts['>50000']++;
            }

            // Major & major employment aggregation
            $mj = trim((string)($row['major'] ?? ''));
            if ($mj !== '') {
                $majorCounts[$mj] = ($majorCounts[$mj] ?? 0) + 1;
                if (!isset($majorEmployment[$mj])) {
                    $majorEmployment[$mj] = ['total' => 0, 'employed' => 0];
                }
                $majorEmployment[$mj]['total']++;
                if (strpos($ws, 'employed') !== false || strpos($ws, 'business') !== false || strpos($ws, 'freelance') !== false) {
                    $majorEmployment[$mj]['employed']++;
                }
            }

            // Province
            $prov = trim((string)($row['work_province'] ?? ''));
            if ($prov !== '') {
                $provinceCounts[$prov] = ($provinceCounts[$prov] ?? 0) + 1;
            }

            // Work mode
            $wm = trim((string)($row['work_mode'] ?? ''));
            if (isset($workModeCounts[$wm])) {
                $workModeCounts[$wm]++;
            }

            // Skills
            $rawSkills = trim((string)($row['skills'] ?? ''));
            if ($rawSkills !== '') {
                foreach (explode(',', $rawSkills) as $sk) {
                    $cleanSk = trim($sk);
                    if ($cleanSk !== '' && mb_strlen($cleanSk) <= 35) {
                        $normKey = mb_strtolower($cleanSk);
                        $skillCounts[$normKey] = ($skillCounts[$normKey] ?? 0) + 1;
                        if (!isset($skillOriginalNames[$normKey])) {
                            $skillOriginalNames[$normKey] = $cleanSk;
                        }
                    }
                }
            }

            // Map locations omitted to protect alumni privacy & comply with PDPA (anonymized province aggregation used instead)
            // Featured quotes
            $quote = trim((string)($row['alumni_quote'] ?? ''));
            if ($quote !== '' && count($featuredQuotes) < 6) {
                $featuredQuotes[] = [
                    'id'            => (int)$row['id'],
                    'name'          => trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? '')),
                    'nickname'      => $row['nickname'] ?? '',
                    'major'         => $row['major'] ?? '',
                    'grad_year'     => $row['grad_year'] ?? '',
                    'position'      => $row['position'] ?? '',
                    'company'       => $row['company'] ?? '',
                    'quote'         => $quote,
                    'display_image' => $row['display_image'] ?? ''
                ];
            }
        }

        usort($leadershipMembers, function($a, $b) {
            if ($a['role_priority'] !== $b['role_priority']) {
                return $a['role_priority'] <=> $b['role_priority'];
            }
            return $b['id'] <=> $a['id'];
        });

        arsort($careerCounts);
        arsort($majorCounts);
        arsort($provinceCounts);
        arsort($skillCounts);

        $topSkills = [];
        foreach (array_slice($skillCounts, 0, 16, true) as $k => $cnt) {
            $topSkills[] = [
                'name'  => $skillOriginalNames[$k],
                'count' => $cnt
            ];
        }

        $topProvinces = [];
        foreach (array_slice($provinceCounts, 0, 12, true) as $pName => $cnt) {
            $topProvinces[] = [
                'province' => $pName,
                'count'    => $cnt
            ];
        }

        // -------------------------------------------------------------
        // Graduate Employment Survey (graduate_surveys) Real-time Stats
        // -------------------------------------------------------------
        $surveyStats = [
            'has_survey_data'   => false,
            'total_respondents' => 0,
            'employment_rate'   => 0.0,
            'match_rate'        => 0.0,
            'entrepreneur_rate' => 0.0,
            'avg_salary'        => 0,
            'avg_salary_text'   => '-',
            'status_breakdown'  => [
                'employed'      => 0,
                'business'      => 0,
                'freelance'     => 0,
                'further_study' => 0,
                'seeking'       => 0
            ],
            'status_pct' => [
                'employed'      => 0,
                'business'      => 0,
                'freelance'     => 0,
                'further_study' => 0,
                'seeking'       => 0
            ],
            'salary_breakdown' => [
                '<15000'      => 0,
                '15001-20000' => 0,
                '20001-30000' => 0,
                '30001-50000' => 0,
                '>50000'      => 0
            ],
            'salary_pct' => [
                '<15000'      => 0,
                '15001-20000' => 0,
                '20001-30000' => 0,
                '30001-50000' => 0,
                '>50000'      => 0
            ],
            'employer_score' => null,
            'employer_count' => 0
        ];

        try {
            $stmtGCount = $this->pdo->query("SELECT COUNT(*) FROM graduate_surveys");
            $gTotal = $stmtGCount ? (int)$stmtGCount->fetchColumn() : 0;

            if ($gTotal > 0) {
                $surveyStats['has_survey_data'] = true;
                $surveyStats['total_respondents'] = $gTotal;

                // 1. Employment Status Breakdown
                $stmtEmp = $this->pdo->query("SELECT employment_status, COUNT(*) as cnt FROM graduate_surveys GROUP BY employment_status");
                $empRows = $stmtEmp ? $stmtEmp->fetchAll(PDO::FETCH_ASSOC) : [];

                $cEmployed = 0;
                $cBusiness = 0;
                $cFreelance = 0;
                $cStudy = 0;
                $cSeeking = 0;

                foreach ($empRows as $er) {
                    $st = trim((string)($er['employment_status'] ?? ''));
                    $cnt = (int)($er['cnt'] ?? 0);
                    if ($st === 'employed') {
                        $cEmployed += $cnt;
                    } elseif ($st === 'business_owner' || $st === 'business') {
                        $cBusiness += $cnt;
                    } elseif ($st === 'freelance') {
                        $cFreelance += $cnt;
                    } elseif ($st === 'studying' || $st === 'further_study') {
                        $cStudy += $cnt;
                    } else {
                        $cSeeking += $cnt;
                    }
                }

                $surveyStats['status_breakdown'] = [
                    'employed'      => $cEmployed,
                    'business'      => $cBusiness,
                    'freelance'     => $cFreelance,
                    'further_study' => $cStudy,
                    'seeking'       => $cSeeking
                ];

                $surveyStats['status_pct'] = [
                    'employed'      => round(($cEmployed / $gTotal) * 100),
                    'business'      => round(($cBusiness / $gTotal) * 100),
                    'freelance'     => round(($cFreelance / $gTotal) * 100),
                    'further_study' => round(($cStudy / $gTotal) * 100),
                    'seeking'       => round(($cSeeking / $gTotal) * 100)
                ];

                $totalWorking = $cEmployed + $cBusiness + $cFreelance;
                $surveyStats['employment_rate'] = round(($totalWorking / $gTotal) * 100, 1);
                $surveyStats['entrepreneur_rate'] = round((($cBusiness + $cFreelance) / $gTotal) * 100, 1);

                // 2. Job Relevance
                $stmtRel = $this->pdo->query("SELECT job_relevance, COUNT(*) as cnt FROM graduate_surveys WHERE employment_status IN ('employed', 'business_owner', 'business', 'freelance') GROUP BY job_relevance");
                $relRows = $stmtRel ? $stmtRel->fetchAll(PDO::FETCH_KEY_PAIR) : [];
                $directCount = (int)($relRows['direct'] ?? 0);
                if ($totalWorking > 0) {
                    $surveyStats['match_rate'] = round(($directCount / $totalWorking) * 100, 1);
                }

                // 3. Salary Range Breakdown & Average
                $stmtSal = $this->pdo->query("SELECT salary_range, COUNT(*) as cnt FROM graduate_surveys WHERE employment_status IN ('employed', 'business_owner', 'business', 'freelance') AND salary_range IS NOT NULL AND salary_range != '' GROUP BY salary_range");
                $salRows = $stmtSal ? $stmtSal->fetchAll(PDO::FETCH_ASSOC) : [];

                $salMap = [
                    '<15000'      => 0,
                    '15001-20000' => 0,
                    '20001-30000' => 0,
                    '30001-50000' => 0,
                    '>50000'      => 0
                ];
                $salMidpoints = [
                    '<15000'      => 13500,
                    '15001-20000' => 17500,
                    '20001-30000' => 25000,
                    '30001-50000' => 40000,
                    '>50000'      => 55000
                ];

                $sumSalaryWeighted = 0;
                $totalSalaryResp = 0;

                foreach ($salRows as $sr) {
                    $rawRange = trim((string)$sr['salary_range']);
                    $cnt = (int)$sr['cnt'];
                    $matchedKey = '';

                    if (mb_strpos($rawRange, 'ต่ำกว่า 15') !== false || mb_strpos($rawRange, '<15') !== false) {
                        $matchedKey = '<15000';
                    } elseif (mb_strpos($rawRange, '15,001') !== false || mb_strpos($rawRange, '15001') !== false || mb_strpos($rawRange, '15,000 - 20,000') !== false || mb_strpos($rawRange, '15000-25000') !== false) {
                        $matchedKey = '15001-20000';
                    } elseif (mb_strpos($rawRange, '20,001') !== false || mb_strpos($rawRange, '20001') !== false || mb_strpos($rawRange, '25,001') !== false || mb_strpos($rawRange, '25001') !== false) {
                        $matchedKey = '20001-30000';
                    } elseif (mb_strpos($rawRange, '30,001') !== false || mb_strpos($rawRange, '30001') !== false || mb_strpos($rawRange, '35,001') !== false) {
                        $matchedKey = '30001-50000';
                    } elseif (mb_strpos($rawRange, 'มากกว่า 50') !== false || mb_strpos($rawRange, '>50') !== false) {
                        $matchedKey = '>50000';
                    } else {
                        $digits = preg_replace('/\D+/', '', $rawRange);
                        if ((int)$digits < 18000) $matchedKey = '<15000';
                        elseif ((int)$digits <= 25000) $matchedKey = '15001-20000';
                        elseif ((int)$digits <= 35000) $matchedKey = '20001-30000';
                        elseif ((int)$digits <= 50000) $matchedKey = '30001-50000';
                        else $matchedKey = '>50000';
                    }

                    if ($matchedKey) {
                        $salMap[$matchedKey] += $cnt;
                        $sumSalaryWeighted += ($salMidpoints[$matchedKey] * $cnt);
                        $totalSalaryResp += $cnt;
                    }
                }

                $surveyStats['salary_breakdown'] = $salMap;
                if ($totalSalaryResp > 0) {
                    $avgSal = round($sumSalaryWeighted / $totalSalaryResp);
                    $surveyStats['avg_salary'] = $avgSal;
                    $surveyStats['avg_salary_text'] = number_format($avgSal);
                    foreach ($salMap as $k => $c) {
                        $surveyStats['salary_pct'][$k] = round(($c / $totalSalaryResp) * 100);
                    }
                }
            }

            // 4. Employer Satisfaction (employer_surveys)
            $stmtEmpSurvey = $this->pdo->query("SELECT COUNT(*) as cnt, AVG(overall_score) as avg_score FROM employer_surveys");
            if ($stmtEmpSurvey) {
                $eRow = $stmtEmpSurvey->fetch(PDO::FETCH_ASSOC);
                $eCount = (int)($eRow['cnt'] ?? 0);
                if ($eCount > 0 && $eRow['avg_score'] !== null) {
                    $surveyStats['employer_score'] = round((float)$eRow['avg_score'], 2);
                    $surveyStats['employer_count'] = $eCount;
                }
            }
        } catch (\Exception $e) {
            // Graceful handling
        }

        echo json_encode([
            "success" => true,
            "stats" => [
                "total_alumni"       => $totalAlumni,
                "employed_count"     => $employedCount,
                "employment_rate"    => $employmentRate,
                "mentor_count"       => $mentorCount,
                "speaker_count"      => $speakerCount,
                "job_vacancy_count"  => $jobVacancyCount,
                "province_count"     => count($provinceCounts),
                "leadership_count"   => count($leadershipMembers)
            ],
            "insights" => [
                "career_breakdown"            => $careerCounts,
                "major_breakdown"             => $majorCounts,
                "work_mode_breakdown"         => $workModeCounts,
                "employment_status_breakdown" => $employmentStatusCounts,
                "salary_breakdown"            => $salaryCounts,
                "major_employment"            => $majorEmployment,
                "top_provinces"               => $topProvinces,
                "top_skills"                  => $topSkills,
                "map_locations"               => $mapLocations,
                "featured_quotes"             => $featuredQuotes,
                "leadership_members"          => $leadershipMembers
            ],
            "survey_stats" => $surveyStats,
            "filter_options" => [
                "majors"     => $majors,
                "grad_years" => $gradYears,
                "batches"    => $batches,
                "provinces"  => $provinces
            ]
        ]);
    }

    /**
     * Admin: Get paginated list of all alumni with comprehensive filters & stats
     */
    private function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Unauthorized: Admin access required."]);
            exit;
        }
    }

    public function adminGetAlumniList($requestData) {
        $this->requireAdmin();
        $search = trim((string)($requestData['search'] ?? ''));
        $workStatus = trim((string)($requestData['work_status'] ?? ''));
        $major = trim((string)($requestData['major'] ?? ''));
        $gradYear = trim((string)($requestData['grad_year'] ?? ''));
        $careerField = trim((string)($requestData['career_field'] ?? ''));
        $isVerified = isset($requestData['is_verified']) && $requestData['is_verified'] !== '' ? $requestData['is_verified'] : null;
        $isPublic = isset($requestData['is_public']) && $requestData['is_public'] !== '' ? $requestData['is_public'] : null;
        $canMentor = isset($requestData['can_mentor']) && $requestData['can_mentor'] !== '' ? $requestData['can_mentor'] : null;
        $canSpeaker = isset($requestData['can_speaker']) && $requestData['can_speaker'] !== '' ? $requestData['can_speaker'] : null;
        $hasJobVacancy = isset($requestData['has_job_vacancy']) && $requestData['has_job_vacancy'] !== '' ? $requestData['has_job_vacancy'] : null;

        $statusDeleted = trim((string)($requestData['status_deleted'] ?? 'active'));

        $page = max(1, (int)($requestData['page'] ?? 1));
        $limit = max(1, min(100, (int)($requestData['limit'] ?? 15)));
        $offset = ($page - 1) * $limit;

        $conditions = ["1 = 1"];
        $params = [];

        if ($statusDeleted === 'deleted' || $statusDeleted === 'trash') {
            $conditions[] = "a.is_deleted = 1";
        } elseif ($statusDeleted === 'all') {
            // Include both active and deleted
        } else {
            // Default: active only
            $conditions[] = "(a.is_deleted = 0 OR a.is_deleted IS NULL)";
        }

        if ($search !== '') {
            $conditions[] = "(a.student_id LIKE :s1 OR a.first_name LIKE :s2 OR a.last_name LIKE :s3 OR a.nickname LIKE :s4 OR a.company LIKE :s5 OR a.position LIKE :s6 OR a.skills LIKE :s7 OR a.contact_email LIKE :s8 OR a.contact_phone LIKE :s9 OR a.work_province LIKE :s10)";
            $searchTerm = "%{$search}%";
            for ($i = 1; $i <= 10; $i++) {
                $params[":s{$i}"] = $searchTerm;
            }
        }

        if ($workStatus !== '') {
            if ($workStatus === 'employed') {
                $conditions[] = "FIND_IN_SET('employed', a.work_status) > 0";
            } elseif ($workStatus === 'business') {
                $conditions[] = "FIND_IN_SET('business', a.work_status) > 0";
            } else {
                $conditions[] = "FIND_IN_SET(:work_status, a.work_status) > 0";
                $params[':work_status'] = $workStatus;
            }
        }

        if ($major !== '') {
            $conditions[] = "a.major = :major";
            $params[':major'] = $major;
        }

        if ($gradYear !== '') {
            $conditions[] = "a.grad_year = :grad_year";
            $params[':grad_year'] = $gradYear;
        }

        if ($careerField !== '') {
            $conditions[] = "a.career_field = :career_field";
            $params[':career_field'] = $careerField;
        }

        if ($isVerified !== null && $isVerified !== 'all') {
            $conditions[] = "a.is_verified = :is_verified";
            $params[':is_verified'] = (int)$isVerified;
        }

        if ($isPublic !== null && $isPublic !== 'all') {
            $conditions[] = "a.is_public = :is_public";
            $params[':is_public'] = (int)$isPublic;
        }

        if ($canMentor !== null && $canMentor !== 'all') {
            $conditions[] = "a.can_mentor = :can_mentor";
            $params[':can_mentor'] = (int)$canMentor;
        }

        if ($canSpeaker !== null && $canSpeaker !== 'all') {
            $conditions[] = "a.can_speaker = :can_speaker";
            $params[':can_speaker'] = (int)$canSpeaker;
        }

        if ($hasJobVacancy !== null && $hasJobVacancy !== 'all') {
            $conditions[] = "a.has_job_vacancy = :has_job_vacancy";
            $params[':has_job_vacancy'] = (int)$hasJobVacancy;
        }

        $whereClause = implode(" AND ", $conditions);

        // Count total filtered
        $countSql = "SELECT COUNT(*) FROM alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE {$whereClause}";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        // Fetch paginated data
        $sql = "SELECT 
                    a.*,
                    s.is_deleted AS student_is_deleted,
                    COALESCE(NULLIF(a.profile_image, ''), '') AS display_image
                FROM alumni a 
                LEFT JOIN students s ON a.student_id = s.student_id
                WHERE {$whereClause}
                ORDER BY a.id DESC
                LIMIT :limit OFFSET :offset";

        $stmt = $this->pdo->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        $list = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $activeCond = "alumni a LEFT JOIN students s ON a.student_id = s.student_id WHERE (a.is_deleted = 0 OR a.is_deleted IS NULL)";
 
        // Global admin overview stats
        $stats = [
            'total_all'       => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond}")->fetchColumn(),
            'total_verified'  => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND a.is_verified = 1")->fetchColumn(),
            'total_pending'   => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND a.is_verified = 0")->fetchColumn(),
            'total_public'    => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND a.is_public = 1")->fetchColumn(),
            'total_deleted'   => (int)$this->pdo->query("SELECT COUNT(*) FROM alumni a WHERE a.is_deleted = 1")->fetchColumn(),
            'total_employed'  => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND FIND_IN_SET('employed', a.work_status) > 0")->fetchColumn(),
            'total_business'  => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND FIND_IN_SET('business', a.work_status) > 0")->fetchColumn(),
            'total_study'     => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND FIND_IN_SET('study', a.work_status) > 0")->fetchColumn(),
            'total_freelance' => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND FIND_IN_SET('freelance', a.work_status) > 0")->fetchColumn(),
            'total_looking'   => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND FIND_IN_SET('looking', a.work_status) > 0")->fetchColumn(),
            'total_mentors'   => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND a.can_mentor = 1")->fetchColumn(),
            'total_speakers'  => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND a.can_speaker = 1")->fetchColumn(),
            'total_vacancies' => (int)$this->pdo->query("SELECT COUNT(*) FROM {$activeCond} AND a.has_job_vacancy = 1")->fetchColumn(),
        ];

        // Available majors and years for filters
        $majors = $this->pdo->query("SELECT DISTINCT major FROM alumni WHERE major IS NOT NULL AND major != '' ORDER BY major ASC")->fetchAll(PDO::FETCH_COLUMN);
        $gradYears = $this->pdo->query("SELECT DISTINCT grad_year FROM alumni WHERE grad_year IS NOT NULL AND grad_year != '' ORDER BY grad_year DESC")->fetchAll(PDO::FETCH_COLUMN);

        echo json_encode([
            "success" => true,
            "data" => $list,
            "total" => $total,
            "page" => $page,
            "limit" => $limit,
            "total_pages" => max(1, (int)ceil($total / $limit)),
            "stats" => $stats,
            "filter_options" => [
                "majors" => $majors,
                "grad_years" => $gradYears
            ]
        ]);
    }

    /**
     * Admin: Get single alumni detail for view/edit modal
     */
    public function adminGetAlumniDetail($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $studentId = trim((string)($requestData['student_id'] ?? ''));

        if ($id <= 0 && $studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่ระบุรหัสข้อมูลศิษย์เก่า"]);
            return;
        }

        if ($id > 0) {
            $stmt = $this->pdo->prepare("SELECT a.*, COALESCE(NULLIF(a.profile_image, ''), '') AS display_image FROM alumni a WHERE a.id = ? LIMIT 1");
            $stmt->execute([$id]);
        } else {
            $stmt = $this->pdo->prepare("SELECT a.*, COALESCE(NULLIF(a.profile_image, ''), '') AS display_image FROM alumni a WHERE a.student_id = ? LIMIT 1");
            $stmt->execute([$studentId]);
        }

        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลศิษย์เก่า"]);
            return;
        }

        if (empty($row['citizen_id']) && !empty($row['student_id'])) {
            try {
                $stmtC = $this->pdo->prepare("SELECT cid FROM students WHERE student_id = ? LIMIT 1");
                $stmtC->execute([$row['student_id']]);
                $rawC = $stmtC->fetchColumn();
                if (!empty($rawC)) {
                    require_once dirname(__DIR__, 2) . '/config/security.php';
                    $row['citizen_id'] = decrypt_cid($rawC);
                }
            } catch (PDOException $e) {}
        }

        echo json_encode([
            "success" => true,
            "data" => $row
        ]);
    }

    /**
     * Admin: Fast AJAX toggle of status (is_public or is_verified)
     */
    public function adminToggleAlumniStatus($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $field = trim((string)($requestData['field'] ?? ''));
        $value = isset($requestData['value']) ? (int)$requestData['value'] : 0;

        if ($id <= 0 || !in_array($field, ['is_public', 'is_verified'], true)) {
            echo json_encode(["success" => false, "message" => "พารามิเตอร์ไม่ถูกต้อง"]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("UPDATE alumni SET {$field} = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$value, $id]);

            $label = ($field === 'is_public') ? 'การแสดงผลในทำเนียบ' : 'การยืนยันตัวตน';
            $statusText = $value ? 'เปิดใช้งานแล้ว' : 'ปิดใช้งานแล้ว';

            echo json_encode([
                "success" => true,
                "message" => "ปรับสถานะ{$label}เป็น \"{$statusText}\" สำเร็จ",
                "field" => $field,
                "value" => $value
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการปรับสถานะ: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: Save or edit alumni & student profile from modal
     */
    public function adminSaveAlumni($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $prefix = trim((string)($requestData['prefix'] ?? ''));
        $firstName = trim((string)($requestData['first_name'] ?? ''));
        $lastName = trim((string)($requestData['last_name'] ?? ''));
        $nickname = trim((string)($requestData['nickname'] ?? ''));
        $major = trim((string)($requestData['major'] ?? ''));
        $programType = trim((string)($requestData['program_type'] ?? 'ภาคปกติ'));
        $batchGen = trim((string)($requestData['batch_gen'] ?? ''));
        if ($batchGen === '') {
            $studentCode = trim((string)($requestData['student_code'] ?? ''));
            $batchNum = trim((string)($requestData['batch_number'] ?? ''));
            $parts = [];
            if ($studentCode !== '') {
                $bare = preg_replace('/^รหัส\s*/u', '', $studentCode);
                $parts[] = 'รหัส ' . $bare;
            }
            if ($batchNum !== '') {
                $bare = preg_replace('/^รุ่น(ที่)?\s*/u', '', $batchNum);
                $parts[] = 'รุ่นที่ ' . $bare;
            }
            if (!empty($parts)) {
                $batchGen = implode(' ', $parts);
            }
        }

        if ($studentId === '' || $firstName === '' || $lastName === '') {
            echo json_encode(["success" => false, "message" => "กรุณากรอกรหัสนักศึกษา, ชื่อ และนามสกุลให้ครบถ้วน"]);
            return;
        }

        $hasBatchField = isset($requestData['batch_gen']) || isset($requestData['student_code']) || isset($requestData['batch_number']);
        if (!$hasBatchField && $batchGen === '' && preg_match('/^(\d{2})/', $studentId, $m)) {
            $batchGen = 'รหัส ' . $m[1];
        }

        // Alumni fields
        $citizenId = trim((string)($requestData['citizen_id'] ?? ''));
        if ($citizenId === '' && !empty($existing['citizen_id'])) {
            $citizenId = $existing['citizen_id'];
        }
        $gradYear = trim((string)($requestData['grad_year'] ?? ''));
        $higherEducation = trim((string)($requestData['higher_education'] ?? ''));
        $address = trim((string)($requestData['address'] ?? ''));
        $rawStatus = $requestData['work_status'] ?? 'employed';
        $validStatuses = ['employed', 'business', 'study', 'freelance', 'looking'];
        if (is_array($rawStatus)) {
            $statusList = array_values(array_intersect($rawStatus, $validStatuses));
        } else {
            $parts = array_map('trim', explode(',', (string)$rawStatus));
            $statusList = array_values(array_intersect($parts, $validStatuses));
        }
        $workStatus = !empty($statusList) ? implode(',', $statusList) : 'employed';

        $careerField = trim((string)($requestData['career_field'] ?? ''));
        $company = trim((string)($requestData['company'] ?? ''));
        $position = trim((string)($requestData['position'] ?? ''));
        $workProvince = trim((string)($requestData['work_province'] ?? ''));
        $workMode = trim((string)($requestData['work_mode'] ?? ''));
        $experienceYears = trim((string)($requestData['experience_years'] ?? ''));
        $companyLat = trim((string)($requestData['company_lat'] ?? ''));
        $companyLng = trim((string)($requestData['company_lng'] ?? ''));
        $salaryRange = trim((string)($requestData['salary_range'] ?? ''));
        $skills = trim((string)($requestData['skills'] ?? ''));
        $portfolioUrl = trim((string)($requestData['portfolio_url'] ?? ''));

        $canMentor = !empty($requestData['can_mentor']) ? 1 : 0;
        $canSpeaker = !empty($requestData['can_speaker']) ? 1 : 0;
        $rawMentorTopics = $requestData['mentor_topics'] ?? '';
        if (is_array($rawMentorTopics)) {
            $mentorTopics = implode(', ', array_filter(array_map('trim', $rawMentorTopics)));
        } else {
            $mentorTopics = trim((string)$rawMentorTopics);
        }

        $hasJobVacancy = !empty($requestData['has_job_vacancy']) ? 1 : 0;
        $jobVacancyDetail = trim((string)($requestData['job_vacancy_detail'] ?? ''));
        $alumniQuote = trim((string)($requestData['alumni_quote'] ?? ''));
        $achievements = trim((string)($requestData['achievements'] ?? ''));

        $contactEmail = trim((string)($requestData['contact_email'] ?? ''));
        $contactPhone = trim((string)($requestData['contact_phone'] ?? ''));
        $socialLinkedin = trim((string)($requestData['social_linkedin'] ?? ''));
        $socialFacebook = trim((string)($requestData['social_facebook'] ?? ''));
        $socialLine = trim((string)($requestData['social_line'] ?? ''));
        $isPublic = isset($requestData['is_public']) ? ((int)$requestData['is_public'] ? 1 : 0) : 1;
        $isVerified = isset($requestData['is_verified']) ? ((int)$requestData['is_verified'] ? 1 : 0) : 1;
        $alumniRole = trim((string)($requestData['alumni_role'] ?? ''));

        // Existing alumni record
        if ($id > 0) {
            $stmtExisting = $this->pdo->prepare("SELECT id, profile_image, alumni_role, citizen_id FROM alumni WHERE id = ? LIMIT 1");
            $stmtExisting->execute([$id]);
        } else {
            $stmtExisting = $this->pdo->prepare("SELECT id, profile_image, alumni_role, citizen_id FROM alumni WHERE student_id = ? LIMIT 1");
            $stmtExisting->execute([$studentId]);
        }
        $existing = $stmtExisting->fetch(PDO::FETCH_ASSOC);

        if ($citizenId === '' && !empty($existing['citizen_id'])) {
            $citizenId = $existing['citizen_id'];
        }

        // If user already had a high-level executive appointment (president, vice_president) and did not specify role, retain it
        if ($alumniRole === '' && !empty($existing['alumni_role']) && in_array($existing['alumni_role'], ['president', 'vice_president'])) {
            $alumniRole = $existing['alumni_role'];
        }

        $profileImage = $existing['profile_image'] ?? null;

        // Handle uploaded image with server-side auto-adjustment (1:1 Smart Crop & Optimization)
        if (isset($_FILES['profile_photo']) && $_FILES['profile_photo']['error'] === UPLOAD_ERR_OK) {
            $file = $_FILES['profile_photo'];
            $maxSize = 10 * 1024 * 1024;
            if ($file['size'] <= $maxSize) {
                $uploadedName = $this->processProfileImageUpload($file, $studentId);
                if ($uploadedName) {
                    $profileImage = $uploadedName;
                }
            }
        }

        if ($existing) {
            $sql = "UPDATE alumni SET 
                student_id = :student_id,
                citizen_id = :citizen_id,
                prefix = :prefix,
                first_name = :first_name,
                last_name = :last_name,
                nickname = :nickname,
                major = :major,
                program_type = :program_type,
                batch_gen = :batch_gen,
                grad_year = :grad_year,
                higher_education = :higher_education,
                address = :address,
                work_status = :work_status,
                career_field = :career_field,
                company = :company,
                position = :position,
                work_province = :work_province,
                work_mode = :work_mode,
                experience_years = :experience_years,
                company_lat = :company_lat,
                company_lng = :company_lng,
                salary_range = :salary_range,
                skills = :skills,
                portfolio_url = :portfolio_url,
                can_mentor = :can_mentor,
                can_speaker = :can_speaker,
                mentor_topics = :mentor_topics,
                has_job_vacancy = :has_job_vacancy,
                job_vacancy_detail = :job_vacancy_detail,
                alumni_quote = :alumni_quote,
                achievements = :achievements,
                profile_image = :profile_image,
                contact_email = :contact_email,
                contact_phone = :contact_phone,
                social_linkedin = :social_linkedin,
                social_facebook = :social_facebook,
                social_line = :social_line,
                is_public = :is_public,
                is_verified = :is_verified,
                alumni_role = :alumni_role,
                updated_at = NOW()
                WHERE id = :existing_id";
        } else {
            $sql = "INSERT INTO alumni (
                student_id, citizen_id, prefix, first_name, last_name, nickname, major, program_type, batch_gen, grad_year,
                higher_education, address, work_status, career_field, company, position, work_province, work_mode, experience_years,
                company_lat, company_lng, salary_range, skills, portfolio_url,
                can_mentor, can_speaker, mentor_topics, has_job_vacancy, job_vacancy_detail,
                alumni_quote, achievements, profile_image,
                contact_email, contact_phone, social_linkedin, social_facebook, social_line, is_public,
                is_verified, alumni_role, created_at, updated_at
            ) VALUES (
                :student_id, :citizen_id, :prefix, :first_name, :last_name, :nickname, :major, :program_type, :batch_gen, :grad_year,
                :higher_education, :address, :work_status, :career_field, :company, :position, :work_province, :work_mode, :experience_years,
                :company_lat, :company_lng, :salary_range, :skills, :portfolio_url,
                :can_mentor, :can_speaker, :mentor_topics, :has_job_vacancy, :job_vacancy_detail,
                :alumni_quote, :achievements, :profile_image,
                :contact_email, :contact_phone, :social_linkedin, :social_facebook, :social_line, :is_public,
                :is_verified, :alumni_role, NOW(), NOW()
            )";
        }

        $stmtSave = $this->pdo->prepare($sql);
        $params = [
            ':student_id'         => $studentId,
            ':citizen_id'         => $citizenId ?: null,
            ':prefix'             => $prefix ?: null,
            ':first_name'         => $firstName,
            ':last_name'          => $lastName,
            ':nickname'           => $nickname ?: null,
            ':major'              => $major ?: null,
            ':program_type'       => $programType,
            ':batch_gen'          => $batchGen ?: null,
            ':grad_year'          => $gradYear ?: null,
            ':higher_education'   => $higherEducation ?: null,
            ':address'            => $address ?: null,
            ':work_status'        => $workStatus,
            ':career_field'       => $careerField ?: null,
            ':company'            => $company ?: null,
            ':position'           => $position ?: null,
            ':work_province'      => $workProvince ?: null,
            ':work_mode'          => $workMode ?: null,
            ':experience_years'   => $experienceYears ?: null,
            ':company_lat'        => $companyLat ?: null,
            ':company_lng'        => $companyLng ?: null,
            ':salary_range'       => $salaryRange ?: null,
            ':skills'             => $skills ?: null,
            ':portfolio_url'      => $portfolioUrl ?: null,
            ':can_mentor'         => $canMentor,
            ':can_speaker'        => $canSpeaker,
            ':mentor_topics'      => $mentorTopics ?: null,
            ':has_job_vacancy'    => $hasJobVacancy,
            ':job_vacancy_detail' => $jobVacancyDetail ?: null,
            ':alumni_quote'       => $alumniQuote ?: null,
            ':achievements'       => $achievements ?: null,
            ':profile_image'      => $profileImage,
            ':contact_email'      => $contactEmail ?: null,
            ':contact_phone'      => $contactPhone ?: null,
            ':social_linkedin'    => $socialLinkedin ?: null,
            ':social_facebook'    => $socialFacebook ?: null,
            ':social_line'        => $socialLine ?: null,
            ':is_public'          => $isPublic,
            ':is_verified'        => $isVerified,
            ':alumni_role'        => $alumniRole ?: null
        ];

        if ($existing) {
            $params[':existing_id'] = (int)$existing['id'];
        }

        try {
            $stmtSave->execute($params);
            echo json_encode([
                "success" => true,
                "message" => "บันทึกข้อมูลศิษย์เก่าสำเร็จเรียบร้อย",
                "student_id" => $studentId
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: Soft-delete (cancel) alumni record
     */
    public function adminDeleteAlumni($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $studentId = trim((string)($requestData['student_id'] ?? ''));

        if ($id <= 0 && $studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่ระบุรหัสข้อมูลศิษย์เก่าที่ต้องการยกเลิก"]);
            return;
        }

        try {
            if ($id > 0) {
                $stmt = $this->pdo->prepare("UPDATE alumni SET is_deleted = 1, is_public = 0, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                $stmt = $this->pdo->prepare("UPDATE alumni SET is_deleted = 1, is_public = 0, updated_at = NOW() WHERE student_id = ?");
                $stmt->execute([$studentId]);
            }

            echo json_encode([
                "success" => true,
                "message" => "ยกเลิกการแสดงผลข้อมูลศิษย์เก่าและย้ายลงถังขยะเรียบร้อยแล้ว"
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการยกเลิกข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: Restore soft-deleted alumni record
     */
    public function adminRestoreAlumni($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $studentId = trim((string)($requestData['student_id'] ?? ''));

        if ($id <= 0 && $studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่ระบุรหัสข้อมูลศิษย์เก่าที่ต้องการกู้คืน"]);
            return;
        }

        try {
            if ($id > 0) {
                $stmt = $this->pdo->prepare("UPDATE alumni SET is_deleted = 0, is_public = 1, updated_at = NOW() WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                $stmt = $this->pdo->prepare("UPDATE alumni SET is_deleted = 0, is_public = 1, updated_at = NOW() WHERE student_id = ?");
                $stmt->execute([$studentId]);
            }

            echo json_encode([
                "success" => true,
                "message" => "กู้คืนข้อมูลศิษย์เก่ากลับมาแสดงผลเรียบร้อยแล้ว"
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการกู้คืนข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * Admin: Permanently delete alumni record from database
     */
    public function adminPermanentDeleteAlumni($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);
        $studentId = trim((string)($requestData['student_id'] ?? ''));

        if ($id <= 0 && $studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่ระบุรหัสข้อมูลศิษย์เก่าที่ต้องการลบถาวร"]);
            return;
        }

        try {
            if ($id > 0) {
                $stmt = $this->pdo->prepare("DELETE FROM alumni WHERE id = ?");
                $stmt->execute([$id]);
            } else {
                $stmt = $this->pdo->prepare("DELETE FROM alumni WHERE student_id = ?");
                $stmt->execute([$studentId]);
            }

            echo json_encode([
                "success" => true,
                "message" => "ลบข้อมูลศิษย์เก่าออกจากฐานข้อมูลอย่างถาวรแล้ว"
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการลบข้อมูลถาวร: " . $e->getMessage()]);
        }
    }

    /**
     * Public: Send mentorship consultation request to an alumni mentor
     */
    public function sendMentorshipRequest($requestData) {
        $alumniId = (int)($requestData['alumni_id'] ?? 0);
        $senderName = trim((string)($requestData['sender_name'] ?? ''));
        $senderRole = trim((string)($requestData['sender_role'] ?? 'student'));
        $senderStudentId = trim((string)($requestData['sender_student_id'] ?? ''));
        $senderMajor = trim((string)($requestData['sender_major'] ?? ''));
        $senderEmail = trim((string)($requestData['sender_email'] ?? ''));
        $senderPhone = trim((string)($requestData['sender_phone'] ?? ''));
        $senderLine = trim((string)($requestData['sender_line'] ?? ''));
        $topic = trim((string)($requestData['topic'] ?? ''));
        $message = trim((string)($requestData['message'] ?? ''));

        if ($alumniId <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลรุ่นพี่ศิษย์เก่าที่ต้องการขอคำปรึกษา"]);
            return;
        }

        if ($senderName === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุชื่อ-นามสกุลของคุณ"]);
            return;
        }

        if ($senderEmail === '' || !filter_var($senderEmail, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["success" => false, "message" => "กรุณาระบุอีเมลที่ถูกต้องเพื่อให้รุ่นพี่สามารถติดต่อกลับได้"]);
            return;
        }

        if ($topic === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุหรือเลือกหัวข้อที่ต้องการขอคำปรึกษา"]);
            return;
        }

        if ($message === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรายละเอียดคำถามหรือสิ่งที่ต้องการขอคำแนะนำ"]);
            return;
        }

        try {
            // Verify alumni exists and is active
            $stmtAlumni = $this->pdo->prepare("SELECT id, first_name, last_name, nickname, can_mentor, contact_email FROM alumni WHERE id = ? AND is_verified = 1 AND is_public = 1 AND (is_deleted = 0 OR is_deleted IS NULL) LIMIT 1");
            $stmtAlumni->execute([$alumniId]);
            $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);

            if (!$alumni) {
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลรุ่นพี่ศิษย์เก่าในระบบ หรือข้อมูลนี้ยังไม่ได้เปิดเผยต่อสาธารณะ"]);
                return;
            }

            // Ensure table exists
            $this->ensureSchema();

            $insertSql = "INSERT INTO alumni_mentorship_requests 
                (alumni_id, sender_name, sender_role, sender_student_id, sender_major, sender_email, sender_phone, sender_line, topic, message, status, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())";
            
            $stmtInsert = $this->pdo->prepare($insertSql);
            $stmtInsert->execute([
                $alumniId,
                $senderName,
                $senderRole ?: 'student',
                $senderStudentId ?: null,
                $senderMajor ?: null,
                $senderEmail,
                $senderPhone ?: null,
                $senderLine ?: null,
                $topic,
                $message
            ]);

            $mentorName = trim(($alumni['nickname'] ? "พี่" . $alumni['nickname'] . " (" : "") . $alumni['first_name'] . ' ' . $alumni['last_name'] . ($alumni['nickname'] ? ")" : ""));

            echo json_encode([
                "success" => true,
                "message" => "ส่งคำขอคำปรึกษาไปยัง {$mentorName} เรียบร้อยแล้ว ระบบได้บันทึกคำขอของคุณ และพี่ศิษย์เก่าจะติดต่อกลับทางอีเมล {$senderEmail}",
                "request_id" => (int)$this->pdo->lastInsertId()
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึกคำขอ: " . $e->getMessage()]);
        }
    }

    /**
     * PDPA Data Subject Rights (มาตรา 33 & 36): Alumni self-service request to erase profile / withdraw consent
     */
    public function deleteAlumniSelfProfile($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $editToken = trim((string)($requestData['edit_token'] ?? ''));

        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่ระบุรหัสนักศึกษา"]);
            return;
        }

        if (!$this->isAlumniAuthorized($studentId, $editToken)) {
            echo json_encode([
                "success" => false,
                "requires_otp" => true,
                "message" => "เซสชันหมดอายุหรือไม่ได้รับอนุญาต กรุณายืนยันตัวตนใหม่อีกครั้งเพื่อดำเนินการจัดการสิทธิข้อมูลส่วนบุคคล"
            ]);
            return;
        }

        try {
            // Soft delete & withdraw PDPA consent
            $stmt = $this->pdo->prepare("UPDATE alumni SET is_deleted = 1, is_public = 0, pdpa_consent = 0, updated_at = NOW() WHERE student_id = ?");
            $stmt->execute([$studentId]);

            // Clear session tokens for this student
            if (session_status() === PHP_SESSION_NONE) {
                session_start();
            }
            unset($_SESSION['alumni_verified_student'][$studentId]);
            unset($_SESSION['alumni_verified_email'][$studentId]);
            unset($_SESSION['alumni_edit_token'][$studentId]);

            echo json_encode([
                "success" => true,
                "message" => "ระบบได้ดำเนินการถอนความยินยอมและลบข้อมูลโปรไฟล์ของคุณออกจากทำเนียบศิษย์เก่าเรียบร้อยแล้ว ตามสิทธิของเจ้าของข้อมูลส่วนบุคคล (PDPA)"
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการลบข้อมูล: " . $e->getMessage()]);
        }
    }

    /**
     * PDPA Data Subject Rights (มาตรา 34 & 36): Alumni self-service toggle public visibility (Unpublish / Publish)
     */
    public function toggleAlumniSelfVisibility($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $editToken = trim((string)($requestData['edit_token'] ?? ''));
        $isPublic = !empty($requestData['is_public']) ? 1 : 0;

        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่ระบุรหัสนักศึกษา"]);
            return;
        }

        if (!$this->isAlumniAuthorized($studentId, $editToken)) {
            echo json_encode([
                "success" => false,
                "requires_otp" => true,
                "message" => "เซสชันหมดอายุหรือไม่ได้รับอนุญาต"
            ]);
            return;
        }

        try {
            $stmt = $this->pdo->prepare("UPDATE alumni SET is_public = ?, updated_at = NOW() WHERE student_id = ?");
            $stmt->execute([$isPublic, $studentId]);

            $statusText = $isPublic ? "เผยแพร่โปรไฟล์ในทำเนียบศิษย์เก่าสาธารณะ" : "ระงับการเผยแพร่โปรไฟล์ (ซ่อนจากทำเนียบสาธารณะ)";
            echo json_encode([
                "success" => true,
                "is_public" => $isPublic,
                "message" => "ปรับสถานะเป็น \"{$statusText}\" สำเร็จเรียบร้อยแล้ว"
            ]);
        } catch (PDOException $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()]);
        }
    }

    /**
     * Process and auto-adjust uploaded profile photo:
     * - Auto-corrects EXIF orientation
     * - Auto-crops to 1:1 square (smart face/upper-third bias for portrait photos)
     * - Resamples to optimal high-resolution square (max 800x800 px)
     * - Compresses to WebP / JPEG (quality 88)
     * - Returns filename on success, or null on failure
     */
    private function processProfileImageUpload(array $file, string $studentId): ?string
    {
        $allowedMimes = [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ];

        if (!isset($file['tmp_name']) || !file_exists($file['tmp_name'])) {
            return null;
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowedMimes[$mime])) {
            return null;
        }

        $uploadDir = __DIR__ . '/../../uploads/profiles/';
        if (!is_dir($uploadDir)) {
            @mkdir($uploadDir, 0755, true);
        }

        $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', $studentId);
        $ext = $allowedMimes[$mime];
        $newFileName = 'alumni_' . $cleanId . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $ext;
        $targetPath = $uploadDir . $newFileName;

        // If GD extension is available, perform server-side auto-adjustment
        if (extension_loaded('gd')) {
            try {
                $srcImg = null;
                switch ($mime) {
                    case 'image/jpeg':
                        $srcImg = @imagecreatefromjpeg($file['tmp_name']);
                        break;
                    case 'image/png':
                        $srcImg = @imagecreatefrompng($file['tmp_name']);
                        break;
                    case 'image/webp':
                        if (function_exists('imagecreatefromwebp')) {
                            $srcImg = @imagecreatefromwebp($file['tmp_name']);
                        }
                        break;
                }

                if ($srcImg) {
                    // Check and auto-correct EXIF orientation for JPEG
                    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                        $exif = @exif_read_data($file['tmp_name']);
                        if (!empty($exif['Orientation'])) {
                            switch ((int)$exif['Orientation']) {
                                case 3:
                                    $rotated = imagerotate($srcImg, 180, 0);
                                    if ($rotated) { imagedestroy($srcImg); $srcImg = $rotated; }
                                    break;
                                case 6:
                                    $rotated = imagerotate($srcImg, -90, 0);
                                    if ($rotated) { imagedestroy($srcImg); $srcImg = $rotated; }
                                    break;
                                case 8:
                                    $rotated = imagerotate($srcImg, 90, 0);
                                    if ($rotated) { imagedestroy($srcImg); $srcImg = $rotated; }
                                    break;
                            }
                        }
                    }

                    $origW = imagesx($srcImg);
                    $origH = imagesy($srcImg);

                    // 1:1 Smart Profile Crop
                    if ($origW > $origH) {
                        // Landscape: center crop horizontally
                        $cropSize = $origH;
                        $srcX = (int)(($origW - $origH) / 2);
                        $srcY = 0;
                    } elseif ($origH > $origW) {
                        // Portrait: 22% offset from top for ideal face framing
                        $cropSize = $origW;
                        $srcX = 0;
                        $srcY = (int)(($origH - $origW) * 0.22);
                        if ($srcY + $cropSize > $origH) {
                            $srcY = $origH - $cropSize;
                        }
                    } else {
                        $cropSize = $origW;
                        $srcX = 0;
                        $srcY = 0;
                    }

                    $targetDim = min(800, max($cropSize, 400));
                    $dstImg = imagecreatetruecolor($targetDim, $targetDim);

                    // Handle transparency or white background
                    if ($mime === 'image/png' || $mime === 'image/webp') {
                        imagealphablending($dstImg, false);
                        imagesavealpha($dstImg, true);
                        $transparent = imagecolorallocatealpha($dstImg, 255, 255, 255, 127);
                        imagefilledrectangle($dstImg, 0, 0, $targetDim, $targetDim, $transparent);
                    } else {
                        $white = imagecolorallocate($dstImg, 255, 255, 255);
                        imagefilledrectangle($dstImg, 0, 0, $targetDim, $targetDim, $white);
                    }

                    imagecopyresampled($dstImg, $srcImg, 0, 0, $srcX, $srcY, $targetDim, $targetDim, $cropSize, $cropSize);

                    $saved = false;
                    if ($mime === 'image/webp' && function_exists('imagewebp')) {
                        $saved = @imagewebp($dstImg, $targetPath, 88);
                    } elseif ($mime === 'image/png') {
                        $saved = @imagepng($dstImg, $targetPath, 8);
                    } else {
                        $saved = @imagejpeg($dstImg, $targetPath, 88);
                    }

                    imagedestroy($srcImg);
                    imagedestroy($dstImg);

                    if ($saved && file_exists($targetPath)) {
                        return $newFileName;
                    }
                }
            } catch (\Throwable $e) {
                error_log("Profile image auto-adjust failed: " . $e->getMessage());
            }
        }

        // Security: Never fall back to raw move_uploaded_file; only GD-validated re-encoded images are accepted
        return null;
    }

    // =========================================================================
    // FORGOT PASSWORD VIA EMAIL OTP
    // =========================================================================

    /**
     * Step 1: Request 6-digit OTP for password reset sent to registered email
     */
    public function requestPasswordResetOtp($requestData) {
        $identifier = trim((string)($requestData['student_id'] ?? $requestData['identifier'] ?? ''));

        if ($identifier === '') {
            echo json_encode([
                "success" => false,
                "message" => "กรุณาระบุรหัสนักศึกษาหรืออีเมลที่ลงทะเบียนไว้"
            ]);
            return;
        }

        $loginDigits = preg_replace('/\D+/', '', $identifier);
        $cidLookup = (strlen($loginDigits) === 13) ? (function_exists('cid_lookup_hash') ? cid_lookup_hash($loginDigits) : hash('sha256', $loginDigits)) : $identifier;

        // 1. Search in students table
        $student = null;
        try {
            $stmt = $this->pdo->prepare("SELECT student_id, first_name, last_name, email, password, cid FROM students WHERE (student_id = ? OR student_id = ? OR email = ? OR cid = ? OR cid_hash = ?) AND is_deleted = 0 LIMIT 1");
            $stmt->execute([$identifier, $loginDigits, $identifier, $identifier, $cidLookup]);
            $student = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {}

        // 2. Search or fallback to alumni table
        $alumni = null;
        try {
            $stmtAlumni = $this->pdo->prepare("SELECT student_id, first_name, last_name, contact_email, citizen_id FROM alumni WHERE (student_id = ? OR student_id = ? OR contact_email = ? OR citizen_id = ? OR citizen_id = ?) AND is_deleted = 0 LIMIT 1");
            $stmtAlumni->execute([$identifier, $loginDigits, $identifier, $identifier, $loginDigits]);
            $alumni = $stmtAlumni->fetch(PDO::FETCH_ASSOC);
        } catch (\PDOException $e) {}

        if (!$student && !$alumni) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่พบข้อมูลรหัสนักศึกษาหรืออีเมลนี้ในระบบ กรุณาตรวจสอบข้อมูลอีกครั้งครับ"
            ]);
            return;
        }

        // Determine student_id, email, and full name
        $studentId = $student['student_id'] ?? $alumni['student_id'] ?? $identifier;
        $email = trim((string)($student['email'] ?? ''));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $email = trim((string)($alumni['contact_email'] ?? ''));
        }
        // If still empty and student existed, also check if alumni record exists for this student_id
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) && $student) {
            try {
                $stmtCheckAlumni = $this->pdo->prepare("SELECT contact_email FROM alumni WHERE student_id = ? AND is_deleted = 0 LIMIT 1");
                $stmtCheckAlumni->execute([$studentId]);
                $altMail = trim((string)$stmtCheckAlumni->fetchColumn());
                if (filter_var($altMail, FILTER_VALIDATE_EMAIL)) {
                    $email = $altMail;
                }
            } catch (\PDOException $e) {}
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่พบที่อยู่อีเมลในระบบสำหรับรหัสนี้ กรุณาติดต่อผู้ดูแลระบบเพื่อเพิ่มข้อมูลอีเมลครับ"
            ]);
            return;
        }

        $fullName = trim(($student['first_name'] ?? $alumni['first_name'] ?? '') . ' ' . ($student['last_name'] ?? $alumni['last_name'] ?? ''));

        // Rate Limit check: 1 request every 60 seconds
        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: '') : ($_SERVER['REMOTE_ADDR'] ?? '');
        $stmtThrottle = $this->pdo->prepare("SELECT created_at FROM alumni_otp_requests WHERE student_id = ? AND token = 'PASSWORD_RESET_PENDING' AND created_at > NOW() - INTERVAL 60 SECOND ORDER BY id DESC LIMIT 1");
        $stmtThrottle->execute([$studentId]);
        if ($stmtThrottle->fetch()) {
            echo json_encode([
                "success" => false,
                "message" => "ระบบเพิ่งส่งรหัส OTP ไปยังอีเมลของท่าน กรุณารออย่างน้อย 60 วินาทีก่อนขอรหัสใหม่อีกครั้ง"
            ]);
            return;
        }

        // Rate Limit check: max 6 requests per hour
        $stmtHour = $this->pdo->prepare("SELECT COUNT(*) FROM alumni_otp_requests WHERE student_id = ? AND token = 'PASSWORD_RESET_PENDING' AND created_at > NOW() - INTERVAL 1 HOUR");
        $stmtHour->execute([$studentId]);
        if ((int)$stmtHour->fetchColumn() >= 6) {
            echo json_encode([
                "success" => false,
                "message" => "คุณขอรหัส OTP เกินจำนวนครั้งที่กำหนดต่อชั่วโมง กรุณาลองใหม่ในภายหลัง"
            ]);
            return;
        }

        // Invalidate previous pending password reset OTPs
        $stmtExp = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired' WHERE student_id = ? AND token = 'PASSWORD_RESET_PENDING' AND status = 'pending'");
        $stmtExp->execute([$studentId]);

        // Generate 6-digit OTP
        $otp = sprintf('%06d', random_int(100000, 999999));
        $expiresAt = date('Y-m-d H:i:s', strtotime('+15 minutes'));

        // Save in DB
        $stmtInsert = $this->pdo->prepare("INSERT INTO alumni_otp_requests (student_id, email, otp_code, token, status, expires_at, ip_address, created_at) VALUES (?, ?, ?, 'PASSWORD_RESET_PENDING', 'pending', ?, ?, NOW())");
        $stmtInsert->execute([$studentId, $email, $otp, $expiresAt, $ip]);

        // Send Email via PHPMailer
        require_once __DIR__ . '/../../includes/mail_helper.php';

        try {
            $emailBody = "
                <div style='max-width: 560px; margin: 0 auto; background: #ffffff; font-family: -apple-system, BlinkMacSystemFont, \"Segoe UI\", Roboto, Helvetica, Arial, sans-serif; border: 1px solid #e2e8f0; border-radius: 16px; overflow: hidden; box-shadow: 0 4px 16px rgba(0,0,0,0.06);'>
                    <div style='background: linear-gradient(135deg, #1b3e85 0%, #0c1a40 100%); padding: 28px 24px; text-align: center; border-bottom: 4px solid #f15927;'>
                        <div style='color: #f15927; font-size: 12px; font-weight: bold; letter-spacing: 2px; text-transform: uppercase;'>FACULTY OF DIGITAL TECHNOLOGY • CRRU</div>
                        <h2 style='color: #ffffff; margin: 8px 0 0 0; font-size: 20px; font-weight: 800;'>บริการรีเซ็ตรหัสผ่าน (Reset Password)</h2>
                    </div>
                    <div style='padding: 32px 24px;'>
                        <p style='color: #333333; font-size: 15px; margin: 0 0 16px 0;'>เรียน <strong>คุณ{$fullName}</strong> (รหัสนักศึกษา: <code>{$studentId}</code>)</p>
                        <p style='color: #64748b; font-size: 14px; line-height: 1.6; margin: 0 0 24px 0;'>
                            ระบบได้รับการร้องขอ <strong>รีเซ็ตรหัสผ่านบัญชีเข้าใช้งาน</strong> ของท่าน กรุณานำรหัสความปลอดภัย OTP 6 หลักด้านล่างนี้ไปกรอกในหน้าเว็บไซต์เพื่อยืนยันตัวตนและตั้งรหัสผ่านใหม่:
                        </p>
                        
                        <div style='background: #fff8f5; border: 2px dashed #f15927; border-radius: 16px; padding: 24px; text-align: center; margin: 24px 0;'>
                            <div style='color: #64748b; font-size: 12px; font-weight: bold; text-transform: uppercase; letter-spacing: 1px;'>รหัสยืนยันตัวตน (OTP) สำหรับรีเซ็ตรหัสผ่าน</div>
                            <div style='font-size: 40px; font-weight: 900; letter-spacing: 10px; color: #f15927; margin: 12px 0; font-family: Consolas, monospace;'>{$otp}</div>
                            <div style='color: #d94a1d; font-size: 12px; font-weight: bold;'>* รหัสนี้มีอายุการใช้งาน 15 นาที (ใช้ได้เพียง 1 ครั้ง)</div>
                        </div>

                        <div style='background: #f8fafc; border-left: 4px solid #f15927; padding: 14px 16px; border-radius: 8px; margin: 24px 0;'>
                            <div style='font-size: 12px; color: #333333; font-weight: bold; margin-bottom: 4px;'>🔒 ข้อแนะนำด้านความปลอดภัย:</div>
                            <div style='font-size: 12px; color: #64748b; line-height: 1.5;'>
                                หากท่านไม่ได้เป็นผู้ทำรายการขอรีเซ็ตรหัสผ่าน กรุณาละเว้นอีเมลฉบับนี้ รหัสผ่านเดิมของท่านจะยังคงปลอดภัยและไม่มีการเปลี่ยนแปลงใดๆ ทั้งสิ้น
                            </div>
                        </div>

                        <p style='color: #94a3b8; font-size: 12px; text-align: center; margin: 28px 0 0 0; line-height: 1.5;'>
                            คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย<br>
                            Faculty of Digital Technology, Chiang Rai Rajabhat University
                        </p>
                    </div>
                </div>
            ";
            digit_send_smtp_mail('คณะเทคโนโลยีดิจิทัล มรภ.เชียงราย (DIGIT CRRU)', function ($mail) use ($email, $fullName, $otp, $emailBody) {
                $mail->addAddress($email, $fullName ?: 'นักศึกษา/ศิษย์เก่า DIGIT');
                $mail->Subject = "รหัส OTP สำหรับรีเซ็ตรหัสผ่าน: [{$otp}] - คณะเทคโนโลยีดิจิทัล มร.ชร.";
                $mail->isHTML(true);
                $mail->Body = $emailBody;
            }, 8);

            echo json_encode([
                "success" => true,
                "message" => "ส่งรหัส OTP ไปยังอีเมล " . $this->maskEmail($email) . " เรียบร้อยแล้ว กรุณาตรวจสอบกล่องข้อความหรืออีเมลขยะ (Spam/Junk)",
                "student_id" => $studentId,
                "masked_email" => $this->maskEmail($email),
                "expires_seconds" => 900
            ]);
        } catch (\Throwable $e) {
            $errDetail = $e->getMessage();
            error_log("Alumni OTP SMTP failed for {$studentId} ({$email}): " . $errDetail);
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถส่งอีเมลได้ในขณะนี้: " . $errDetail . " กรุณาลองใหม่อีกครั้ง หรือติดต่อผู้ดูแลระบบ"
            ]);
        }
    }

    /**
     * Step 2: Verify 6-digit OTP code for password reset and issue secure reset_token
     */
    public function verifyPasswordResetOtp($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $otpCode = trim((string)($requestData['otp_code'] ?? $requestData['otp'] ?? ''));

        if ($studentId === '' || $otpCode === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษาและรหัส OTP ให้ครบถ้วน"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM alumni_otp_requests WHERE student_id = ? AND token = 'PASSWORD_RESET_PENDING' AND status = 'pending' ORDER BY id DESC LIMIT 1");
        $stmt->execute([$studentId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            echo json_encode(["success" => false, "message" => "ไม่พบคำขอรีเซ็ตรหัสผ่าน หรือรหัสหมดอายุแล้ว กรุณากดขอรหัส OTP ใหม่อีกครั้ง"]);
            return;
        }

        if (strtotime($row['expires_at']) < time()) {
            $stmtExp = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired' WHERE id = ?");
            $stmtExp->execute([$row['id']]);
            echo json_encode(["success" => false, "message" => "รหัส OTP นี้หมดอายุแล้ว (อายุ 15 นาที) กรุณากดขอรหัส OTP ใหม่"]);
            return;
        }

        if ((int)$row['attempts'] >= 5) {
            $stmtExp = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired' WHERE id = ?");
            $stmtExp->execute([$row['id']]);
            echo json_encode(["success" => false, "message" => "คุณกรอกรหัส OTP ผิดเกิน 5 ครั้ง คำขอนี้ถูกยกเลิกแล้ว กรุณากดขอรหัสใหม่"]);
            return;
        }

        if ($row['otp_code'] !== $otpCode) {
            $newAttempts = (int)$row['attempts'] + 1;
            $remaining = 5 - $newAttempts;
            $stmtInc = $this->pdo->prepare("UPDATE alumni_otp_requests SET attempts = ? WHERE id = ?");
            $stmtInc->execute([$newAttempts, $row['id']]);
            echo json_encode([
                "success" => false,
                "message" => "รหัส OTP ไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง (เหลือโอกาสกรอกอีก {$remaining} ครั้ง)"
            ]);
            return;
        }

        // Verified! Generate unique reset_token
        $resetToken = bin2hex(random_bytes(32));
        $stmtSuccess = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'verified', token = ?, verified_at = NOW() WHERE id = ?");
        $stmtSuccess->execute([$resetToken, $row['id']]);

        echo json_encode([
            "success" => true,
            "message" => "ยืนยันรหัส OTP ถูกต้อง กรุณากำหนดรหัสผ่านใหม่",
            "student_id" => $studentId,
            "reset_token" => $resetToken
        ]);
    }

    /**
     * Step 3: Submit new password with validated reset_token
     */
    public function submitPasswordReset($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $resetToken = trim((string)($requestData['reset_token'] ?? ''));
        $newPassword = (string)($requestData['new_password'] ?? '');
        $confirmPassword = (string)($requestData['confirm_password'] ?? '');

        if ($studentId === '' || $resetToken === '' || $newPassword === '') {
            echo json_encode(["success" => false, "message" => "กรุณากรอกข้อมูลให้ครบถ้วน"]);
            return;
        }

        if (mb_strlen($newPassword) < 6) {
            echo json_encode(["success" => false, "message" => "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร"]);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            echo json_encode(["success" => false, "message" => "รหัสผ่านใหม่และการยืนยันรหัสผ่านไม่ตรงกัน"]);
            return;
        }

        // Verify resetToken in alumni_otp_requests
        $stmt = $this->pdo->prepare("SELECT * FROM alumni_otp_requests WHERE student_id = ? AND token = ? AND status = 'verified' AND verified_at >= NOW() - INTERVAL 30 MINUTE ORDER BY id DESC LIMIT 1");
        $stmt->execute([$studentId, $resetToken]);
        $otpRow = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$otpRow) {
            echo json_encode(["success" => false, "message" => "เซสชันการรีเซ็ตรหัสผ่านหมดอายุหรือข้อมูลไม่ถูกต้อง กรุณาทำรายการขอ OTP ใหม่อีกครั้ง"]);
            return;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update password in students table
        $stmtUpd = $this->pdo->prepare("UPDATE students SET password = ? WHERE student_id = ?");
        $stmtUpd->execute([$hashedPassword, $studentId]);

        // If student row didn't exist in students table yet, check alumni table and insert base student record
        if ($stmtUpd->rowCount() === 0) {
            $stmtCheck = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ? LIMIT 1");
            $stmtCheck->execute([$studentId]);
            if (!$stmtCheck->fetch()) {
                $stmtAlumni = $this->pdo->prepare("SELECT first_name, last_name, major, contact_email FROM alumni WHERE student_id = ? LIMIT 1");
                $stmtAlumni->execute([$studentId]);
                $alumniRow = $stmtAlumni->fetch(PDO::FETCH_ASSOC);
                if ($alumniRow) {
                    $stmtIns = $this->pdo->prepare("INSERT INTO students (student_id, first_name, last_name, major, email, password, is_deleted, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
                    $stmtIns->execute([
                        $studentId,
                        $alumniRow['first_name'] ?? '',
                        $alumniRow['last_name'] ?? '',
                        $alumniRow['major'] ?? '',
                        $alumniRow['contact_email'] ?? $otpRow['email'],
                        $hashedPassword
                    ]);
                }
            }
        }

        // Invalidate the reset token
        $stmtConsume = $this->pdo->prepare("UPDATE alumni_otp_requests SET status = 'expired', token = NULL WHERE id = ?");
        $stmtConsume->execute([$otpRow['id']]);

        // Sync password_reset_requests if any pending
        try {
            $stmtPrr = $this->pdo->prepare("UPDATE password_reset_requests SET status = 'resolved', resolved_at = NOW() WHERE student_id = ? AND status = 'pending'");
            $stmtPrr->execute([$studentId]);
        } catch (\PDOException $e) {}

        echo json_encode([
            "success" => true,
            "message" => "ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว คุณสามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้ทันทีครับ",
            "student_id" => $studentId
        ]);
    }

    /**
     * Set or Change Alumni Password after logging in
     */
    public function changeAlumniPassword($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $editToken = trim((string)($requestData['edit_token'] ?? ''));
        $email = trim((string)($requestData['email'] ?? ''));
        $newPassword = (string)($requestData['new_password'] ?? '');
        $confirmPassword = (string)($requestData['confirm_password'] ?? '');

        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสนักศึกษา"]);
            return;
        }

        // Check authorization (Session or Edit Token)
        if (!$this->isAlumniAuthorized($studentId, $editToken)) {
            echo json_encode(["success" => false, "message" => "เซสชันไม่ถูกต้องหรือหมดอายุ กรุณาเข้าสู่ระบบใหม่อีกครั้ง"]);
            return;
        }

        // 1. Auto-complete & fallback resolution for E-mail
        // If user typed pure student ID digits (e.g. 651413001), auto-complete to @crru.ac.th
        if ($email !== '' && preg_match('/^\d{7,13}$/', $email)) {
            $email = $email . '@crru.ac.th';
        }

        // If email is empty or invalid, fallback gracefully to existing student/alumni email or default CRRU email
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            // Check student record in database
            $stmtMail = $this->pdo->prepare("SELECT email FROM students WHERE student_id = ? LIMIT 1");
            $stmtMail->execute([$studentId]);
            $existingMail = trim((string)($stmtMail->fetchColumn() ?: ''));

            if ($existingMail !== '' && filter_var($existingMail, FILTER_VALIDATE_EMAIL)) {
                $email = $existingMail;
            } else {
                // Check alumni record
                $stmtAlmMail = $this->pdo->prepare("SELECT contact_email FROM alumni WHERE student_id = ? LIMIT 1");
                $stmtAlmMail->execute([$studentId]);
                $existingAlmMail = trim((string)($stmtAlmMail->fetchColumn() ?: ''));

                if ($existingAlmMail !== '' && filter_var($existingAlmMail, FILTER_VALIDATE_EMAIL)) {
                    $email = $existingAlmMail;
                } elseif (preg_match('/^\d{7,13}$/', $studentId)) {
                    $email = $studentId . '@crru.ac.th';
                }
            }
        }

        // Last-resort fallback from student ID digits if still empty
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $cleanSidDigits = preg_replace('/\D+/', '', $studentId);
            if (!empty($cleanSidDigits)) {
                $email = $cleanSidDigits . '@crru.ac.th';
            }
        }

        // Final verification of email
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(["success" => false, "message" => "กรุณาระบุ E-mail ที่ถูกต้อง (เช่น example@crru.ac.th หรืออีเมลส่วนตัว) เพื่อความปลอดภัยและใช้สำหรับกู้คืนรหัสผ่านครับ"]);
            return;
        }

        if (strlen($newPassword) < 6) {
            echo json_encode(["success" => false, "message" => "รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย 6 ตัวอักษร"]);
            return;
        }

        if ($newPassword !== $confirmPassword) {
            echo json_encode(["success" => false, "message" => "รหัสผ่านทั้งสองช่องไม่ตรงกัน กรุณาตรวจสอบอีกครั้ง"]);
            return;
        }

        $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);

        // Update in students table (both password and email)
        $stmtUpd = $this->pdo->prepare("UPDATE students SET password = ?, email = ? WHERE student_id = ?");
        $stmtUpd->execute([$hashedPassword, $email, $studentId]);

        // Update in alumni table (contact_email)
        try {
            $this->pdo->prepare("UPDATE alumni SET contact_email = ? WHERE student_id = ?")->execute([$email, $studentId]);
        } catch (\PDOException $e) {}

        // Update session verified email
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['alumni_verified_email'][$studentId] = $email;

        // If student row didn't exist in students table yet, check alumni table and insert base student record
        if ($stmtUpd->rowCount() === 0) {
            $stmtCheck = $this->pdo->prepare("SELECT id FROM students WHERE student_id = ? LIMIT 1");
            $stmtCheck->execute([$studentId]);
            if (!$stmtCheck->fetch()) {
                $stmtAlumni = $this->pdo->prepare("SELECT first_name, last_name, major, contact_email FROM alumni WHERE student_id = ? LIMIT 1");
                $stmtAlumni->execute([$studentId]);
                $alumniRow = $stmtAlumni->fetch(PDO::FETCH_ASSOC);
                $stmtIns = $this->pdo->prepare("INSERT INTO students (student_id, first_name, last_name, major, email, password, is_deleted, created_at) VALUES (?, ?, ?, ?, ?, ?, 0, NOW())");
                $stmtIns->execute([
                    $studentId,
                    $alumniRow['first_name'] ?? '',
                    $alumniRow['last_name'] ?? '',
                    $alumniRow['major'] ?? '',
                    $email,
                    $hashedPassword
                ]);
            }
        }

        // Also resolve any pending password reset requests
        try {
            $stmtPrr = $this->pdo->prepare("UPDATE password_reset_requests SET status = 'resolved', resolved_at = NOW() WHERE student_id = ? AND status = 'pending'");
            $stmtPrr->execute([$studentId]);
        } catch (\PDOException $e) {}

        echo json_encode([
            "success" => true,
            "message" => "ตั้งรหัสผ่านใหม่เรียบร้อยแล้ว! ท่านสามารถใช้รหัสผ่านนี้สำหรับเข้าสู่ระบบในครั้งต่อไปได้ทันทีครับ",
            "student_id" => $studentId,
            "email" => $email
        ]);
    }
}


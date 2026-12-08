<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
/**
 * GrievanceController.php
 * Handles Student Voice, Academic Grievance & Appeal System
 * Aligned with AUN-QA Criterion 3.5 & 6.3 and University Governance
 */

class GrievanceController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
        $this->ensureTableExists();
    }

    /**
     * Self-healing: Ensure student_grievances table exists
     */
    private function ensureTableExists() {
        try {
            $check = $this->pdo->query("SHOW TABLES LIKE 'student_grievances'")->fetchColumn();
            if (!$check) {
                $sql = "CREATE TABLE IF NOT EXISTS `student_grievances` (
                    `id` INT AUTO_INCREMENT PRIMARY KEY,
                    `ticket_code` VARCHAR(30) NOT NULL UNIQUE,
                    `student_id` VARCHAR(50) NULL,
                    `student_name` VARCHAR(150) NULL,
                    `student_email` VARCHAR(150) NULL,
                    `student_phone` VARCHAR(50) NULL,
                    `is_anonymous` TINYINT(1) NOT NULL DEFAULT 0,
                    `category` ENUM(
                        'academic_grading',
                        'curriculum_teaching',
                        'internship_coop',
                        'facilities_it',
                        'student_affairs',
                        'general_feedback'
                    ) NOT NULL DEFAULT 'academic_grading',
                    `subject` VARCHAR(255) NOT NULL,
                    `description` TEXT NOT NULL,
                    `related_course` VARCHAR(150) NULL,
                    `related_instructor` VARCHAR(150) NULL,
                    `related_company` VARCHAR(255) NULL,
                    `evidence_file` VARCHAR(255) NULL,
                    `ip_address` VARCHAR(45) NULL,
                    `user_agent` VARCHAR(255) NULL,
                    `priority` ENUM('normal', 'urgent', 'critical') NOT NULL DEFAULT 'normal',
                    `status` ENUM('submitted', 'under_review', 'investigating', 'resolved', 'closed') NOT NULL DEFAULT 'submitted',
                    `assigned_role` VARCHAR(100) NULL,
                    `assigned_to` VARCHAR(150) NULL,
                    `resolution_note` TEXT NULL,
                    `resolved_by` VARCHAR(150) NULL,
                    `resolved_at` DATETIME NULL,
                    `student_rating` TINYINT(1) NULL,
                    `student_rating_comment` TEXT NULL,
                    `is_acknowledged` TINYINT(1) NOT NULL DEFAULT 0,
                    `acknowledged_at` DATETIME NULL,
                    `acknowledged_ip` VARCHAR(45) NULL,
                    `dispute_reason` TEXT NULL,
                    `dispute_attachment` VARCHAR(255) NULL,
                    `disputed_at` DATETIME NULL,
                    `disputed_ip` VARCHAR(45) NULL,
                    `dispute_count` INT NOT NULL DEFAULT 0,
                    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                    INDEX `idx_ticket` (`ticket_code`),
                    INDEX `idx_category` (`category`),
                    INDEX `idx_status` (`status`),
                    INDEX `idx_student` (`student_id`),
                    INDEX `idx_ip` (`ip_address`),
                    INDEX `idx_created` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";
                $this->pdo->exec($sql);
            } else {
                // Ensure ip_address & user_agent columns exist
                $cols = $this->pdo->query("SHOW COLUMNS FROM `student_grievances` LIKE 'ip_address'")->fetchAll();
                if (empty($cols)) {
                    $this->pdo->exec("ALTER TABLE `student_grievances` ADD COLUMN `ip_address` VARCHAR(45) NULL AFTER `evidence_file`");
                    $this->pdo->exec("ALTER TABLE `student_grievances` ADD COLUMN `user_agent` VARCHAR(255) NULL AFTER `ip_address`");
                    $this->pdo->exec("ALTER TABLE `student_grievances` ADD INDEX `idx_ip` (`ip_address`)");
                }
                // Ensure is_acknowledged, acknowledged_at, acknowledged_ip exist
                $ackCols = $this->pdo->query("SHOW COLUMNS FROM `student_grievances` LIKE 'is_acknowledged'")->fetchAll();
                if (empty($ackCols)) {
                    $this->pdo->exec("ALTER TABLE `student_grievances`
                        ADD COLUMN `is_acknowledged` TINYINT(1) NOT NULL DEFAULT 0 AFTER `student_rating_comment`,
                        ADD COLUMN `acknowledged_at` DATETIME NULL AFTER `is_acknowledged`,
                        ADD COLUMN `acknowledged_ip` VARCHAR(45) NULL AFTER `acknowledged_at`");
                }
                // Ensure dispute columns exist
                $dispCols = $this->pdo->query("SHOW COLUMNS FROM `student_grievances` LIKE 'dispute_reason'")->fetchAll();
                if (empty($dispCols)) {
                    $this->pdo->exec("ALTER TABLE `student_grievances`
                        ADD COLUMN `dispute_reason` TEXT NULL AFTER `acknowledged_ip`,
                        ADD COLUMN `dispute_attachment` VARCHAR(255) NULL AFTER `dispute_reason`,
                        ADD COLUMN `disputed_at` DATETIME NULL AFTER `dispute_attachment`,
                        ADD COLUMN `disputed_ip` VARCHAR(45) NULL AFTER `disputed_at`,
                        ADD COLUMN `dispute_count` INT NOT NULL DEFAULT 0 AFTER `disputed_ip`");
                }
            }
        } catch (\Throwable $t) {
            // Error ignored if already existing
        }
    }

    /**
     * Public / Student: Submit a new grievance or feedback
     */
    public function submitGrievance($requestData) {
        try {
            // 1. Anti-Bot Honeypot Protection
            if (!empty($requestData['website_url']) || !empty($_POST['website_url'])) {
                echo json_encode([
                    "success" => true,
                    "ticket_code" => "VOC-" . (date('Y') + 543) . "-" . mt_rand(10000, 99999),
                    "is_anonymous" => true,
                    "message" => "ส่งเรื่องร้องเรียน/ข้อเสนอแนะเรียบร้อยแล้ว"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            // 2. Extract Client IP and User-Agent
            $clientIp = function_exists('resolve_client_ip')
                ? (resolve_client_ip() ?: 'unknown')
                : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            if (strpos($clientIp, ',') !== false) {
                $clientIp = trim(explode(',', $clientIp)[0]);
            }
            $userAgent = mb_substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 250);

            // 3. Flood & Rate Limiting Protection (Max 5 submissions per 5 minutes)
            if ($clientIp !== 'unknown' && filter_var($clientIp, FILTER_VALIDATE_IP)) {
                try {
                    $stmtRl = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE `ip_address` = ? AND `created_at` > NOW() - INTERVAL 5 MINUTE");
                    $stmtRl->execute([$clientIp]);
                    if ((int)$stmtRl->fetchColumn() >= 5) {
                        http_response_code(429);
                        echo json_encode([
                            "success" => false,
                            "message" => "คุณส่งเรื่องถี่เกินไป เพื่อความปลอดภัยของระบบกรุณารอ 5 นาทีก่อนทำรายการใหม่อีกครั้ง"
                        ], JSON_UNESCAPED_UNICODE);
                        return;
                    }
                } catch (\Throwable $tRl) {}
            }

            if (session_status() === PHP_SESSION_NONE) session_start();
            $now = time();
            $submits = $_SESSION['grievance_submits'] ?? [];
            if (!is_array($submits)) $submits = [];
            $submits = array_filter($submits, function($ts) use ($now) { return ($now - $ts) < 300; });
            if (count($submits) >= 5) {
                http_response_code(429);
                echo json_encode([
                    "success" => false,
                    "message" => "คุณส่งเรื่องถี่เกินไป เพื่อความปลอดภัยของระบบกรุณารอ 5 นาทีก่อนทำรายการใหม่อีกครั้ง"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }
            $submits[] = $now;
            $_SESSION['grievance_submits'] = $submits;

            // 4. Human Verification (CAPTCHA)
            $captchaInput = trim((string)($requestData['captcha'] ?? $_POST['captcha'] ?? ''));
            $expectedCaptcha = $_SESSION['captcha_answer'] ?? ($_SESSION['captcha_sum'] ?? null);

            if ($expectedCaptcha === null || $captchaInput === '' || (int)$captchaInput !== (int)$expectedCaptcha) {
                echo json_encode([
                    "success" => false,
                    "message" => "รหัสยืนยันความเป็นมนุษย์ (CAPTCHA) ไม่ถูกต้อง กรุณาคำนวณผลลัพธ์ในภาพใหม่อีกครั้ง"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $subject = trim((string)($requestData['subject'] ?? ''));
            $description = trim((string)($requestData['description'] ?? ''));
            $category = trim((string)($requestData['category'] ?? 'academic_grading'));

            $validCategories = [
                'academic_grading',
                'curriculum_teaching',
                'internship_coop',
                'facilities_it',
                'student_affairs',
                'general_feedback'
            ];
            if (!in_array($category, $validCategories, true)) {
                $category = 'academic_grading';
            }

            if ($subject === '' || $description === '') {
                echo json_encode([
                    "success" => false,
                    "message" => "กรุณากรอกหัวข้อเรื่องและรายละเอียดให้ครบถ้วน"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $isAnonymous = !empty($requestData['is_anonymous']) ? 1 : 0;
            $studentId = null;
            $studentName = null;
            $studentEmail = null;
            $studentPhone = null;

            if ($isAnonymous === 0) {
                $studentId = trim((string)($requestData['student_id'] ?? '')) ?: null;
                $studentName = trim((string)($requestData['student_name'] ?? '')) ?: null;
                $studentEmail = trim((string)($requestData['student_email'] ?? '')) ?: null;
                $studentPhone = trim((string)($requestData['student_phone'] ?? '')) ?: null;
            }

            $relatedCourse = trim((string)($requestData['related_course'] ?? '')) ?: null;
            $relatedInstructor = trim((string)($requestData['related_instructor'] ?? '')) ?: null;
            $relatedCompany = trim((string)($requestData['related_company'] ?? '')) ?: null;

            // Handle file upload if present
            $evidenceFile = null;
            if (!empty($_FILES['evidence_file']['name'])) {
                $evidenceFile = $this->handleFileUpload($_FILES['evidence_file']);
            } elseif (!empty($requestData['evidence_base64']) && !empty($requestData['evidence_filename'])) {
                $evidenceFile = $this->handleBase64Upload($requestData['evidence_base64'], $requestData['evidence_filename']);
            }

            // Generate Unique Ticket Code (e.g. VOC-2569-XXXXX)
            $thaiYear = date('Y') + 543;
            $ticketCode = '';
            for ($i = 0; $i < 5; $i++) {
                $randomDigits = str_pad(mt_rand(1, 99999), 5, '0', STR_PAD_LEFT);
                $candidate = "VOC-{$thaiYear}-{$randomDigits}";
                $exists = $this->pdo->prepare("SELECT id FROM student_grievances WHERE ticket_code = ? LIMIT 1");
                $exists->execute([$candidate]);
                if (!$exists->fetchColumn()) {
                    $ticketCode = $candidate;
                    break;
                }
            }
            if ($ticketCode === '') {
                $ticketCode = "VOC-{$thaiYear}-" . substr(uniqid(), -6);
            }

            // Determine Priority based on keywords
            $priority = 'normal';
            $urgentKeywords = ['ด่วน', 'โกง', 'คุกคาม', 'ทำร้าย', 'รังแก', 'ไม่เป็นธรรมอย่างยิ่ง', 'หมดสิทธิ์สอบ', 'พ้นสภาพ'];
            foreach ($urgentKeywords as $kw) {
                if (mb_strpos($subject, $kw) !== false || mb_strpos($description, $kw) !== false) {
                    $priority = 'urgent';
                    break;
                }
            }

            // Suggest responsible authority role
            $assignedRole = 'คณะกรรมการบริหารคณะ';
            switch ($category) {
                case 'academic_grading':
                case 'curriculum_teaching':
                    $assignedRole = ($priority === 'normal') 
                        ? 'เจ้าหน้าที่ฝ่ายวิชาการ' 
                        : 'ประธานหลักสูตร & รองคณบดีฝ่ายวิชาการ';
                    break;
                case 'internship_coop':
                    $assignedRole = 'หัวหน้างานสหกิจศึกษา & อาจารย์นิเทศก์';
                    break;
                case 'facilities_it':
                    $assignedRole = 'ผู้ดูแลห้องปฏิบัติการคอมพิวเตอร์ & หัวหน้าสำนักงาน';
                    break;
                case 'student_affairs':
                    $assignedRole = ($priority === 'normal') 
                        ? 'เจ้าหน้าที่ฝ่ายกิจกรรมนักศึกษา' 
                        : 'รองคณบดีฝ่ายพัฒนานักศึกษา';
                    break;
                default:
                    $assignedRole = 'คณะกรรมการบริหารคณะ';
                    break;
            }

            $stmt = $this->pdo->prepare("INSERT INTO `student_grievances`
                (`ticket_code`, `student_id`, `student_name`, `student_email`, `student_phone`, `is_anonymous`,
                 `category`, `subject`, `description`, `related_course`, `related_instructor`, `related_company`,
                 `evidence_file`, `ip_address`, `user_agent`, `priority`, `status`, `assigned_role`)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'submitted', ?)");

            $stmt->execute([
                $ticketCode, $studentId, $studentName, $studentEmail, $studentPhone, $isAnonymous,
                $category, $subject, $description, $relatedCourse, $relatedInstructor, $relatedCompany,
                $evidenceFile, $clientIp, $userAgent, $priority, $assignedRole
            ]);

            // ซิงค์ข้อมูลนักศึกษาและบันทึกการยินยอม PDPA เข้าสู่ตาราง students โดยอัตโนมัติ
            if ($isAnonymous === 0 && !empty($studentId)) {
                try {
                    $checkStu = $this->pdo->prepare("SELECT id, first_name, last_name, email, phone, pdpa_accepted FROM students WHERE student_id = ? LIMIT 1");
                    $checkStu->execute([$studentId]);
                    $stu = $checkStu->fetch(\PDO::FETCH_ASSOC);

                    $nameParts = preg_split('/\s+/', trim((string)$studentName), 2);
                    $fn = $nameParts[0] ?? '';
                    $ln = $nameParts[1] ?? '';

                    if ($stu) {
                        $upFields = ["pdpa_accepted = 1", "pdpa_accepted_at = COALESCE(pdpa_accepted_at, NOW())"];
                        $upParams = [];
                        if (!empty($studentEmail) && empty($stu['email'])) {
                            $upFields[] = "email = ?";
                            $upParams[] = $studentEmail;
                        }
                        if (!empty($studentPhone) && empty($stu['phone'])) {
                            $upFields[] = "phone = ?";
                            $upParams[] = $studentPhone;
                        }
                        $upParams[] = $stu['id'];
                        $this->pdo->prepare("UPDATE students SET " . implode(", ", $upFields) . " WHERE id = ?")->execute($upParams);
                    } elseif ($fn !== '') {
                        $insStmt = $this->pdo->prepare("INSERT INTO students 
                            (student_id, first_name, last_name, email, phone, status, faculty, pdpa_accepted, pdpa_accepted_at, is_deleted)
                            VALUES (?, ?, ?, ?, ?, 'ปกติ', 'คณะเทคโนโลยีดิจิทัล', 1, NOW(), 0)");
                        $insStmt->execute([$studentId, $fn, $ln ?: 'รหัส ' . $studentId, $studentEmail, $studentPhone]);
                    }
                } catch (\Throwable $th) {
                    error_log("Grievance auto-sync to students error: " . $th->getMessage());
                }
            }

            // ส่งแจ้งเตือนผ่าน LINE Alert (แบบเดียวกับการเข้าสู่ระบบ)
            try {
                $lineNotifyPath = dirname(__DIR__, 2) . '/config/line_notify.php';
                if (file_exists($lineNotifyPath)) {
                    require_once $lineNotifyPath;
                    if (function_exists('sendLineAlert')) {
                        $categoryTitles = [
                            'academic_grading'    => 'ผลการเรียน & การประเมินผล',
                            'curriculum_teaching' => 'หลักสูตรและการจัดการเรียนการสอน',
                            'internship_coop'     => 'การฝึกงานและสหกิจศึกษา',
                            'facilities_it'       => 'ห้องปฏิบัติการและระบบไอที',
                            'student_affairs'     => 'ทุนการศึกษาและกิจการนักศึกษา',
                            'general_feedback'    => 'ข้อเสนอแนะทั่วไป'
                        ];
                        $catName = $categoryTitles[$category] ?? $category;

                        $priorityLabels = [
                            'normal'   => '🟢 ทั่วไป (Normal)',
                            'urgent'   => '🔴 เร่งด่วน (Urgent)',
                            'critical' => '🔥 วิกฤต (Critical)'
                        ];
                        $prioName = $priorityLabels[$priority] ?? $priority;

                        $reporterText = ($isAnonymous === 1)
                            ? "👤 ผู้ส่งเรื่อง: 🔒 ไม่เปิดเผยตัวตน (นิรนาม / Anonymous)"
                            : "👤 ผู้ส่งเรื่อง: {$studentName} (รหัส {$studentId})\n📞 โทร: " . ($studentPhone ?: '-') . "\n📧 อีเมล: " . ($studentEmail ?: '-');

                        $ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'Unknown IP') : ($_SERVER['REMOTE_ADDR'] ?? 'Unknown IP');
                        $dateTime = date('d/m/Y H:i:s');

                        $shortDesc = mb_substr(strip_tags($description), 0, 150, 'UTF-8');
                        if (mb_strlen(strip_tags($description), 'UTF-8') > 150) {
                            $shortDesc .= '...';
                        }

                        $lineMsg = "📢 [Student Voice] มีการแจ้งเรื่องใหม่ในระบบ!\n\n"
                                 . "🎫 Ticket: {$ticketCode}\n"
                                 . "📌 หมวดหมู่: {$catName}\n"
                                 . "🏷️ ความสำคัญ: {$prioName}\n"
                                 . "📝 หัวข้อ: {$subject}\n"
                                 . "{$reporterText}\n";

                        if (!empty($relatedCourse)) {
                            $lineMsg .= "📚 รายวิชา: {$relatedCourse}\n";
                        }
                        if (!empty($relatedInstructor)) {
                            $lineMsg .= "👨‍🏫 ผู้สอน: {$relatedInstructor}\n";
                        }
                        if (!empty($relatedCompany)) {
                            $lineMsg .= "🏢 สถานประกอบการ: {$relatedCompany}\n";
                        }
                        if (!empty($evidenceFile)) {
                            $lineMsg .= "📎 หลักฐานแนบ: มีไฟล์แนบ\n";
                        }

                        $lineMsg .= "🏢 ผู้รับผิดชอบเบื้องต้น: {$assignedRole}\n"
                                 . "⏰ เวลาที่แจ้ง: {$dateTime}\n"
                                 . "🌐 IP: {$ip}\n\n"
                                 . "📄 รายละเอียด:\n\"{$shortDesc}\"\n\n"
                                 . "🔗 เข้าสู่ระบบเพื่อตรวจสอบและดำเนินการ:\n"
                                 . "https://act.digit.crru.ac.th/admin/grievance/";

                        sendLineAlert($lineMsg);
                    }
                }
            } catch (\Throwable $tLine) {
                error_log("Grievance LINE Alert Error: " . $tLine->getMessage());
            }

            unset($_SESSION['captcha_answer'], $_SESSION['captcha_sum']);

            echo json_encode([
                "success" => true,
                "ticket_code" => $ticketCode,
                "is_anonymous" => $isAnonymous === 1,
                "message" => "ส่งเรื่องร้องเรียน/ข้อเสนอแนะเรียบร้อยแล้ว กรุณาบันทึกรหัสติดตาม Ticket เพื่อใช้ตรวจสอบความคืบหน้า"
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "เกิดข้อผิดพลาดในการบันทึกข้อมูล: " . $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Public / Student: Track status by Ticket Code
     */
    public function trackGrievance($requestData) {
        try {
            $ticketCode = trim((string)($requestData['ticket_code'] ?? ''));
            if ($ticketCode === '') {
                echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสติดตาม Ticket"]);
                return;
            }

            $stmt = $this->pdo->prepare("SELECT `ticket_code`, `category`, `subject`, `description`,
                `related_course`, `related_instructor`, `related_company`, `evidence_file`,
                `priority`, `status`, `assigned_role`, `resolution_note`, `resolved_by`,
                `resolved_at`, `student_rating`, `student_rating_comment`, `is_acknowledged`, `acknowledged_at`,
                `dispute_reason`, `dispute_attachment`, `disputed_at`, `dispute_count`, `created_at`, `updated_at`, `is_anonymous`
                FROM `student_grievances` WHERE `ticket_code` = ? LIMIT 1");
            $stmt->execute([$ticketCode]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลสำหรับรหัสติดตาม {$ticketCode}"]);
                return;
            }

            echo json_encode([
                "success" => true,
                "data" => $item
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Public / Student: Acknowledge official resolution note
     */
    public function acknowledgeGrievance($requestData) {
        try {
            $ticketCode = trim((string)($requestData['ticket_code'] ?? ''));
            if ($ticketCode === '') {
                echo json_encode(["success" => false, "message" => "รหัสติดตาม Ticket ไม่ถูกต้อง"], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $this->pdo->prepare("SELECT id, ticket_code, subject, resolution_note, is_acknowledged, acknowledged_at FROM `student_grievances` WHERE `ticket_code` = ? LIMIT 1");
            $stmt->execute([$ticketCode]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลสำหรับรหัสติดตาม {$ticketCode}"], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (empty($item['resolution_note'])) {
                echo json_encode(["success" => false, "message" => "ยังไม่มีข้อความชี้แจงอย่างเป็นทางการสำหรับเรื่องนี้"], JSON_UNESCAPED_UNICODE);
                return;
            }

            if ((int)$item['is_acknowledged'] === 1) {
                echo json_encode([
                    "success" => true,
                    "already_acknowledged" => true,
                    "acknowledged_at" => $item['acknowledged_at'],
                    "message" => "ท่านได้ยืนยันการรับทราบข้อมูลคำชี้แจงนี้เรียบร้อยแล้ว"
                ], JSON_UNESCAPED_UNICODE);
                return;
            }

            $clientIp = function_exists('resolve_client_ip')
                ? (resolve_client_ip() ?: 'unknown')
                : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            if (strpos($clientIp, ',') !== false) {
                $clientIp = trim(explode(',', $clientIp)[0]);
            }

            $now = date('Y-m-d H:i:s');
            $upStmt = $this->pdo->prepare("UPDATE `student_grievances` SET 
                `is_acknowledged` = 1,
                `acknowledged_at` = ?,
                `acknowledged_ip` = ?,
                `status` = 'closed'
                WHERE `ticket_code` = ?");
            $upStmt->execute([$now, $clientIp, $ticketCode]);

            // ส่งแจ้งเตือนผ่าน LINE Alert เมื่อผู้ยื่นเรื่องยืนยันรับทราบ
            try {
                $lineNotifyPath = dirname(__DIR__, 2) . '/config/line_notify.php';
                if (file_exists($lineNotifyPath)) {
                    require_once $lineNotifyPath;
                    if (function_exists('sendLineAlert')) {
                        $ackMsg = "✅ [Student Voice] ผู้ยื่นเรื่องยืนยันรับทราบคำชี้แจงแล้ว!\n\n"
                                . "🎫 Ticket: {$ticketCode}\n"
                                . "📝 เรื่อง: " . mb_substr($item['subject'], 0, 80) . "\n"
                                . "📌 สถานะ: ปรับเป็น \"ยุติเรื่อง / ปิดเคส (Closed)\" เรียบร้อยแล้ว\n"
                                . "⏰ เวลารับทราบ: " . date('d/m/Y H:i:s') . "\n"
                                . "🌐 IP: {$clientIp}";
                        sendLineAlert($ackMsg);
                    }
                }
            } catch (\Throwable $tLine) {
                error_log("Grievance acknowledge LINE Alert Error: " . $tLine->getMessage());
            }

            echo json_encode([
                "success" => true,
                "status" => "closed",
                "acknowledged_at" => $now,
                "message" => "บันทึกการยืนยันรับทราบและยุติเรื่อง (Closed) เรียบร้อยแล้ว ขอบคุณครับ"
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Public / Student: Rate resolved grievance
     */
    public function rateGrievance($requestData) {
        try {
            $ticketCode = trim((string)($requestData['ticket_code'] ?? ''));
            $rating = max(1, min(5, (int)($requestData['rating'] ?? 5)));
            $comment = trim((string)($requestData['comment'] ?? ''));

            if ($ticketCode === '') {
                echo json_encode(["success" => false, "message" => "รหัสติดตามไม่ถูกต้อง"]);
                return;
            }

            $stmt = $this->pdo->prepare("UPDATE `student_grievances`
                SET `student_rating` = ?,
                    `student_rating_comment` = ?,
                    `is_acknowledged` = 1,
                    `acknowledged_at` = COALESCE(`acknowledged_at`, NOW()),
                    `status` = 'closed'
                WHERE `ticket_code` = ? AND `status` IN ('resolved', 'closed')");
            $stmt->execute([$rating, $comment, $ticketCode]);

            // ส่งแจ้งเตือนเมื่อมีการประเมินผล
            try {
                $lineNotifyPath = dirname(__DIR__, 2) . '/config/line_notify.php';
                if (file_exists($lineNotifyPath)) {
                    require_once $lineNotifyPath;
                    if (function_exists('sendLineAlert')) {
                        $stars = str_repeat('⭐', $rating);
                        $rateMsg = "⭐ [Student Voice] มีการประเมินความพึงพอใจการแก้ปัญหา\n\n"
                                 . "🎫 Ticket: {$ticketCode}\n"
                                 . "คะแนน: {$rating}/5 ({$stars})\n"
                                 . ($comment ? "💬 ข้อเสนอแนะ: \"{$comment}\"\n" : "")
                                 . "⏰ เวลา: " . date('d/m/Y H:i:s');
                        sendLineAlert($rateMsg);
                    }
                }
            } catch (\Throwable $tRate) {}

            echo json_encode([
                "success" => true,
                "message" => "บันทึกผลการประเมินความพึงพอใจเรียบร้อยแล้ว ขอบคุณสำหรับข้อเสนอแนะ"
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Public / Student: Dispute / Appeal resolution note (Max 1 dispute per ticket)
     */
    public function disputeGrievance($requestData) {
        try {
            $ticketCode = trim((string)($requestData['ticket_code'] ?? ''));
            $reason = trim((string)($requestData['dispute_reason'] ?? ''));

            if ($ticketCode === '') {
                echo json_encode(["success" => false, "message" => "รหัสติดตามไม่ถูกต้อง"], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (mb_strlen($reason) < 10) {
                echo json_encode(["success" => false, "message" => "กรุณาระบุเหตุผลหรือข้อเท็จจริงในการโต้แย้งอย่างน้อย 10 ตัวอักษร"], JSON_UNESCAPED_UNICODE);
                return;
            }

            $stmt = $this->pdo->prepare("SELECT id, ticket_code, subject, status, resolution_note, is_acknowledged, dispute_count FROM `student_grievances` WHERE `ticket_code` = ? LIMIT 1");
            $stmt->execute([$ticketCode]);
            $item = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$item) {
                echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลสำหรับรหัสติดตาม {$ticketCode}"], JSON_UNESCAPED_UNICODE);
                return;
            }

            if (empty($item['resolution_note'])) {
                echo json_encode(["success" => false, "message" => "ยังไม่มีข้อความชี้แจงสำหรับเรื่องนี้ จึงยังไม่สามารถยื่นข้อโต้แย้งได้"], JSON_UNESCAPED_UNICODE);
                return;
            }

            if ((int)$item['is_acknowledged'] === 1 || $item['status'] === 'closed') {
                echo json_encode(["success" => false, "message" => "เรื่องนี้ได้ถูกยืนยันรับทราบและยุติเรื่อง (Closed) แล้ว ไม่สามารถยื่นข้อโต้แย้งได้"], JSON_UNESCAPED_UNICODE);
                return;
            }

            if ((int)($item['dispute_count'] ?? 0) >= 1) {
                echo json_encode(["success" => false, "message" => "ท่านได้ใช้สิทธิ์ยื่นข้อโต้แย้งสำหรับเรื่องนี้ครบตามเกณฑ์ที่กำหนดแล้ว (สูงสุด 1 ครั้ง)"], JSON_UNESCAPED_UNICODE);
                return;
            }

            // Handle optional file upload using strict MIME/magic validation helper
            $attachmentName = null;
            if (isset($_FILES['dispute_file']) && $_FILES['dispute_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $attachmentName = $this->handleFileUpload(
                    $_FILES['dispute_file'],
                    ['jpg', 'jpeg', 'png', 'pdf', 'zip'],
                    'dispute_',
                    true
                );
            }

            $clientIp = function_exists('resolve_client_ip')
                ? (resolve_client_ip() ?: 'unknown')
                : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
            if (strpos($clientIp, ',') !== false) {
                $clientIp = trim(explode(',', $clientIp)[0]);
            }

            $now = date('Y-m-d H:i:s');
            // Revert status to 'investigating', save dispute reason, increment dispute_count
            $upStmt = $this->pdo->prepare("UPDATE `student_grievances` SET
                `status` = 'investigating',
                `dispute_reason` = ?,
                `dispute_attachment` = COALESCE(?, `dispute_attachment`),
                `disputed_at` = ?,
                `disputed_ip` = ?,
                `dispute_count` = `dispute_count` + 1
                WHERE `ticket_code` = ?");
            $upStmt->execute([$reason, $attachmentName, $now, $clientIp, $ticketCode]);

            // ส่งแจ้งเตือนผ่าน LINE Alert
            try {
                $lineNotifyPath = dirname(__DIR__, 2) . '/config/line_notify.php';
                if (file_exists($lineNotifyPath)) {
                    require_once $lineNotifyPath;
                    if (function_exists('sendLineAlert')) {
                        $dispMsg = "⚠️ [Student Voice] มีการยื่นข้อโต้แย้งคำชี้แจง!\n\n"
                                 . "🎫 Ticket: {$ticketCode}\n"
                                 . "📝 เรื่อง: " . mb_substr($item['subject'], 0, 80) . "\n"
                                 . "💬 ข้อโต้แย้ง: " . mb_substr($reason, 0, 100) . (mb_strlen($reason) > 100 ? '...' : '') . "\n"
                                 . ($attachmentName ? "📎 มีไฟล์แนบหลักฐานเพิ่มเติม\n" : "")
                                 . "📌 สถานะ: ปรับเป็น \"กำลังไต่สวนข้อเท็จจริง (Investigating)\"\n"
                                 . "⏰ เวลา: " . date('d/m/Y H:i:s');
                        sendLineAlert($dispMsg);
                    }
                }
            } catch (\Throwable $tLine) {
                error_log("Dispute LINE Alert Error: " . $tLine->getMessage());
            }

            echo json_encode([
                "success" => true,
                "message" => "ส่งข้อโต้แย้งเรียบร้อยแล้ว คณะกรรมการ/เจ้าหน้าที่จะนำข้อเท็จจริงเข้าตรวจสอบเพิ่มเติมโดยเร็ว",
                "disputed_at" => $now
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาด: " . $e->getMessage()], JSON_UNESCAPED_UNICODE);
        }
    }

    /**
     * Determine permitted grievance categories based on admin role/permissions
     * Returns null if user has full access (superadmin / all / grievance / grievance_all)
     * Returns array of permitted category strings
     */
    private function getAllowedCategoriesForCurrentAdmin() {
        if (session_status() === PHP_SESSION_NONE) session_start();

        $role = $_SESSION['admin_role'] ?? '';
        $user = $_SESSION['admin_username'] ?? $_SESSION['admin_user'] ?? '';
        $userId = (int)($_SESSION['admin_id'] ?? 0);

        // Always query fresh permissions from database for active admin user
        $perms = [];
        if ($userId > 0 || $user !== '') {
            try {
                if ($userId > 0) {
                    $uStmt = $this->pdo->prepare("SELECT id, username, role, permissions FROM users WHERE id = ? LIMIT 1");
                    $uStmt->execute([$userId]);
                } else {
                    $uStmt = $this->pdo->prepare("SELECT id, username, role, permissions FROM users WHERE username = ? LIMIT 1");
                    $uStmt->execute([$user]);
                }
                $userRow = $uStmt->fetch(PDO::FETCH_ASSOC);
                if ($userRow) {
                    $user = $userRow['username'];
                    $role = !empty($userRow['role']) ? $userRow['role'] : ($user === 'D.crru' ? 'superadmin' : 'admin');
                    $_SESSION['admin_role'] = $role;
                    $_SESSION['admin_user'] = $user;
                    $_SESSION['admin_username'] = $user;
                    if (!empty($userRow['permissions'])) {
                        $decoded = json_decode($userRow['permissions'], true);
                        if (is_array($decoded)) {
                            $perms = $decoded;
                        }
                    }
                    $_SESSION['admin_permissions'] = $perms;
                }
            } catch (\Throwable $t) {
                $perms = $_SESSION['admin_permissions'] ?? [];
            }
        } else {
            $perms = $_SESSION['admin_permissions'] ?? [];
        }
        if (!is_array($perms)) $perms = [];

        // Full access for Superadmin, D.crru, or explicit 'all' / 'grievance' / 'grievance_all'
        if ($role === 'superadmin' || $user === 'D.crru' || in_array('all', $perms, true) || in_array('grievance', $perms, true) || in_array('grievance_all', $perms, true)) {
            return null; // Full access to all categories
        }

        $allowed = [];
        if (in_array('grievance_academic', $perms, true)) {
            $allowed[] = 'academic_grading';
            $allowed[] = 'curriculum_teaching';
        }
        if (in_array('grievance_coop', $perms, true)) {
            $allowed[] = 'internship_coop';
        }
        if (in_array('grievance_it', $perms, true)) {
            $allowed[] = 'facilities_it';
        }
        if (in_array('grievance_student_affairs', $perms, true)) {
            $allowed[] = 'student_affairs';
        }

        return array_values(array_unique($allowed));
    }

    /**
     * Admin: Get all grievances with filters, search and stats
     */
    public function adminGetGrievances($requestData) {
        $this->requireAdmin();

        try {
            $page = max(1, (int)($requestData['page'] ?? 1));
            $limit = max(1, min(100, (int)($requestData['limit'] ?? 20)));
            $offset = ($page - 1) * $limit;

            $search = trim((string)($requestData['search'] ?? ''));
            $category = trim((string)($requestData['category'] ?? ''));
            $status = trim((string)($requestData['status'] ?? ''));
            $priority = trim((string)($requestData['priority'] ?? ''));

            $allowedCats = $this->getAllowedCategoriesForCurrentAdmin();

            $where = ["1=1"];
            $params = [];

            // Enforce Role-Based Category Access
            if ($allowedCats !== null) {
                if (empty($allowedCats)) {
                    echo json_encode([
                        "success" => true,
                        "data" => [],
                        "pagination" => ["page" => 1, "limit" => $limit, "total" => 0, "total_pages" => 0],
                        "stats" => ['total' => 0, 'submitted' => 0, 'investigating' => 0, 'resolved' => 0, 'avg_rating' => 0],
                        "allowed_categories" => [],
                        "user" => [
                            "username" => $_SESSION['admin_username'] ?? $_SESSION['admin_user'] ?? '',
                            "role" => $_SESSION['admin_role'] ?? 'admin',
                            "is_full_access" => false
                        ]
                    ], JSON_UNESCAPED_UNICODE);
                    return;
                }

                if ($category !== '') {
                    if (in_array($category, $allowedCats, true)) {
                        $where[] = "`category` = ?";
                        $params[] = $category;
                    } else {
                        $placeholders = implode(',', array_fill(0, count($allowedCats), '?'));
                        $where[] = "`category` IN ($placeholders)";
                        $params = array_merge($params, $allowedCats);
                    }
                } else {
                    $placeholders = implode(',', array_fill(0, count($allowedCats), '?'));
                    $where[] = "`category` IN ($placeholders)";
                    $params = array_merge($params, $allowedCats);
                }
            } elseif ($category !== '') {
                $where[] = "`category` = ?";
                $params[] = $category;
            }

            if ($search !== '') {
                $where[] = "(`ticket_code` LIKE ? OR `subject` LIKE ? OR `description` LIKE ? OR `related_course` LIKE ? OR `student_id` LIKE ? OR `student_name` LIKE ?)";
                $searchWild = "%{$search}%";
                $params[] = $searchWild;
                $params[] = $searchWild;
                $params[] = $searchWild;
                $params[] = $searchWild;
                $params[] = $searchWild;
                $params[] = $searchWild;
            }

            if ($status !== '') {
                $where[] = "`status` = ?";
                $params[] = $status;
            }

            if ($priority !== '') {
                $where[] = "`priority` = ?";
                $params[] = $priority;
            }

            $isAck = trim((string)($requestData['is_acknowledged'] ?? ''));
            if ($isAck === '1') {
                $where[] = "`is_acknowledged` = 1";
            } elseif ($isAck === '0') {
                $where[] = "(`is_acknowledged` = 0 AND `resolution_note` IS NOT NULL AND `resolution_note` != '' AND `dispute_count` = 0)";
            } elseif ($isAck === 'disputed') {
                $where[] = "`dispute_count` > 0";
            }

            $whereSql = implode(' AND ', $where);

            // Total count
            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE {$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            // Fetch records
            $dataStmt = $this->pdo->prepare("SELECT * FROM `student_grievances`
                WHERE {$whereSql}
                ORDER BY
                    CASE `priority` WHEN 'critical' THEN 1 WHEN 'urgent' THEN 2 ELSE 3 END ASC,
                    CASE `status` WHEN 'submitted' THEN 1 WHEN 'under_review' THEN 2 WHEN 'investigating' THEN 3 ELSE 4 END ASC,
                    `id` DESC
                LIMIT {$limit} OFFSET {$offset}");
            $dataStmt->execute($params);
            $rows = $dataStmt->fetchAll(PDO::FETCH_ASSOC);

            // Overall Stats Scoped to Allowed Categories
            $statsWhere = "1=1";
            $statsParams = [];
            if ($allowedCats !== null) {
                $placeholders = implode(',', array_fill(0, count($allowedCats), '?'));
                $statsWhere = "`category` IN ($placeholders)";
                $statsParams = $allowedCats;
            }

            $st1 = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE {$statsWhere}");
            $st1->execute($statsParams);
            $statTotal = (int)$st1->fetchColumn();

            $st2 = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE {$statsWhere} AND `status` = 'submitted'");
            $st2->execute($statsParams);
            $statSubmitted = (int)$st2->fetchColumn();

            $st3 = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE {$statsWhere} AND `status` IN ('under_review', 'investigating')");
            $st3->execute($statsParams);
            $statInvestigating = (int)$st3->fetchColumn();

            $st4 = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE {$statsWhere} AND `status` IN ('resolved', 'closed')");
            $st4->execute($statsParams);
            $statResolved = (int)$st4->fetchColumn();

            $st5 = $this->pdo->prepare("SELECT AVG(student_rating) FROM `student_grievances` WHERE {$statsWhere} AND student_rating IS NOT NULL");
            $st5->execute($statsParams);
            $statRating = round((float)$st5->fetchColumn(), 1);

            $st6 = $this->pdo->prepare("SELECT COUNT(*) FROM `student_grievances` WHERE {$statsWhere} AND `is_acknowledged` = 1");
            $st6->execute($statsParams);
            $statAcknowledged = (int)$st6->fetchColumn();

            $stats = [
                'total' => $statTotal,
                'submitted' => $statSubmitted,
                'investigating' => $statInvestigating,
                'resolved' => $statResolved,
                'acknowledged' => $statAcknowledged,
                'avg_rating' => $statRating
            ];

            echo json_encode([
                "success" => true,
                "data" => $rows,
                "pagination" => [
                    "page" => $page,
                    "limit" => $limit,
                    "total" => $total,
                    "total_pages" => ceil($total / $limit)
                ],
                "stats" => $stats,
                "allowed_categories" => $allowedCats,
                "user" => [
                    "username" => $_SESSION['admin_username'] ?? $_SESSION['admin_user'] ?? '',
                    "role" => $_SESSION['admin_role'] ?? 'admin',
                    "is_full_access" => ($allowedCats === null)
                ]
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Admin: Update grievance status, assignment, resolution note
     */
    public function adminUpdateGrievance($requestData) {
        $this->requireAdmin();

        try {
            $id = (int)($requestData['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(["success" => false, "message" => "รหัสไม่ถูกต้อง"]);
                return;
            }

            // Check permitted category access
            $allowedCats = $this->getAllowedCategoriesForCurrentAdmin();
            if ($allowedCats !== null) {
                $checkStmt = $this->pdo->prepare("SELECT category FROM `student_grievances` WHERE id = ?");
                $checkStmt->execute([$id]);
                $itemCat = $checkStmt->fetchColumn();
                if (!$itemCat || !in_array($itemCat, $allowedCats, true)) {
                    echo json_encode(["success" => false, "message" => "คุณไม่มีสิทธิ์แก้ไขหรือตอบข้อร้องเรียนในหมวดหมู่นี้"]);
                    return;
                }
            }

            $status = trim((string)($requestData['status'] ?? 'submitted'));
            $priority = trim((string)($requestData['priority'] ?? 'normal'));
            $assignedRole = trim((string)($requestData['assigned_role'] ?? ''));
            $assignedTo = trim((string)($requestData['assigned_to'] ?? ''));
            $resolutionNote = trim((string)($requestData['resolution_note'] ?? ''));

            $validStatuses = ['submitted', 'under_review', 'investigating', 'resolved', 'closed'];
            if (!in_array($status, $validStatuses, true)) $status = 'submitted';

            $resolvedAt = null;
            $resolvedBy = null;
            if (in_array($status, ['resolved', 'closed'], true)) {
                $resolvedAt = date('Y-m-d H:i:s');
                if (session_status() === PHP_SESSION_NONE) session_start();
                $resolvedBy = $_SESSION['admin_user'] ?? 'ผู้ดูแลระบบ';
            }

            $stmt = $this->pdo->prepare("UPDATE `student_grievances` SET
                `status` = ?,
                `priority` = ?,
                `assigned_role` = ?,
                `assigned_to` = ?,
                `resolution_note` = ?,
                `resolved_by` = COALESCE(?, `resolved_by`),
                `resolved_at` = COALESCE(?, `resolved_at`)
                WHERE `id` = ?");

            $stmt->execute([
                $status, $priority, $assignedRole, $assignedTo,
                $resolutionNote, $resolvedBy, $resolvedAt, $id
            ]);

            echo json_encode([
                "success" => true,
                "message" => "อัพเดตสถานะและบันทึกข้อความชี้แจงเรียบร้อยแล้ว"
            ], JSON_UNESCAPED_UNICODE);

        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Admin: Delete grievance record
     */
    public function adminDeleteGrievance($requestData) {
        $this->requireAdmin();

        try {
            $id = (int)($requestData['id'] ?? 0);
            if ($id <= 0) {
                echo json_encode(["success" => false, "message" => "รหัสไม่ถูกต้อง"]);
                return;
            }

            // Check permitted category access
            $allowedCats = $this->getAllowedCategoriesForCurrentAdmin();
            if ($allowedCats !== null) {
                $checkStmt = $this->pdo->prepare("SELECT category FROM `student_grievances` WHERE id = ?");
                $checkStmt->execute([$id]);
                $itemCat = $checkStmt->fetchColumn();
                if (!$itemCat || !in_array($itemCat, $allowedCats, true)) {
                    echo json_encode(["success" => false, "message" => "คุณไม่มีสิทธิ์ลบข้อมูลเรื่องร้องเรียนในหมวดหมู่นี้"]);
                    return;
                }
            }

            // Also check and delete file if any
            $stmtFile = $this->pdo->prepare("SELECT evidence_file FROM `student_grievances` WHERE id = ?");
            $stmtFile->execute([$id]);
            $filePath = $stmtFile->fetchColumn();
            if ($filePath && file_exists(__DIR__ . '/../../' . $filePath)) {
                @unlink(__DIR__ . '/../../' . $filePath);
            }

            $stmt = $this->pdo->prepare("DELETE FROM `student_grievances` WHERE `id` = ?");
            $stmt->execute([$id]);

            echo json_encode(["success" => true, "message" => "ลบข้อมูลเรื่องร้องเรียนเรียบร้อยแล้ว"]);
        } catch (\Throwable $e) {
            echo json_encode(["success" => false, "message" => $e->getMessage()]);
        }
    }

    /**
     * Helper: Handle multipart file upload with deep security inspection
     */
    private function handleFileUpload($file, array $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx'], string $prefix = 'griev_', bool $returnBasename = false) {
        if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new \Exception("เกิดข้อผิดพลาดในการอัปโหลดไฟล์ (รหัสข้อผิดพลาด: {$file['error']})");
        }

        // 1. Max size check: 10MB
        if (!empty($file['size']) && $file['size'] > 10 * 1024 * 1024) {
            throw new \Exception("ขนาดไฟล์แนบต้องไม่เกิน 10MB");
        }

        // 2. Strict Whitelist of File Extensions
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (!in_array($ext, $allowedExts, true)) {
            throw new \Exception("ไม่อนุญาตให้อัปโหลดไฟล์นามสกุล .{$ext}");
        }

        $tmpName = $file['tmp_name'];
        if (!is_uploaded_file($tmpName) || !file_exists($tmpName) || !is_readable($tmpName)) {
            throw new \Exception("ไม่พบไฟล์ที่อัปโหลด กรุณาลองใหม่อีกครั้ง");
        }

        // 3. MIME Type Verification via finfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mimeType = finfo_file($finfo, $tmpName);
        finfo_close($finfo);

        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $imageExts, true)) {
            if (strpos($mimeType, 'image/') !== 0) {
                throw new \Exception("รูปแบบไฟล์ไม่ถูกต้อง หรือไม่ใช่รูปภาพจริง (ตรวจพบ MIME: {$mimeType})");
            }
            // Strict image dimension & structure verification
            $imgInfo = @getimagesize($tmpName);
            if ($imgInfo === false) {
                throw new \Exception("โครงสร้างไฟล์รูปภาพไม่ถูกต้องหรือมีความเสียหาย");
            }
        } elseif ($ext === 'pdf') {
            if ($mimeType !== 'application/pdf') {
                throw new \Exception("รูปแบบไฟล์ไม่ใช่ PDF ที่ถูกต้อง (ตรวจพบ MIME: {$mimeType})");
            }
            // Verify %PDF- magic header
            $header = file_get_contents($tmpName, false, null, 0, 5);
            if ($header !== '%PDF-') {
                throw new \Exception("ไฟล์ PDF เสียหายหรือไม่ถูกต้องตามมาตรฐาน");
            }
        } elseif ($ext === 'zip') {
            $allowedZipMimes = ['application/zip', 'application/x-zip-compressed', 'application/octet-stream'];
            if (!in_array($mimeType, $allowedZipMimes, true)) {
                throw new \Exception("รูปแบบไฟล์ ZIP ไม่ถูกต้อง (ตรวจพบ MIME: {$mimeType})");
            }
            $zipHeader = file_get_contents($tmpName, false, null, 0, 2);
            if ($zipHeader !== 'PK') {
                throw new \Exception("โครงสร้างไฟล์ ZIP ไม่ถูกต้องตามมาตรฐาน");
            }
        } elseif (in_array($ext, ['doc', 'docx'], true)) {
            $allowedDocMimes = [
                'application/msword',
                'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
                'application/zip',
                'application/octet-stream'
            ];
            if (!in_array($mimeType, $allowedDocMimes, true)) {
                throw new \Exception("รูปแบบไฟล์เอกสารไม่ถูกต้อง (ตรวจพบ MIME: {$mimeType})");
            }
        }

        // 4. Deep Script & Web Shell Signature Scan
        $contentSample = file_get_contents($tmpName, false, null, 0, 8192);
        if ($this->detectMaliciousScript($contentSample)) {
            throw new \Exception("ตรวจพบเนื้อหาหรือคำสั่งสคริปต์ที่ไม่อนุญาตในไฟล์แนบ ระบบจึงปฏิเสธการอัปโหลดเพื่อความปลอดภัย");
        }

        $targetDir = __DIR__ . '/../../uploads/grievance/';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $newFileName = $prefix . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $targetDir . $newFileName;

        if (move_uploaded_file($tmpName, $targetPath)) {
            @chmod($targetPath, 0644);
            return $returnBasename ? $newFileName : ('uploads/grievance/' . $newFileName);
        }

        throw new \Exception("ไม่สามารถบันทึกไฟล์แนบลงในระบบได้ กรุณาลองใหม่อีกครั้ง");
    }

    /**
     * Helper: Handle base64 upload with deep security inspection
     */
    private function handleBase64Upload($base64Data, $filename) {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $allowedExts = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx'];
        if (!in_array($ext, $allowedExts, true)) {
            throw new \Exception("ไม่อนุญาตให้อัปโหลดไฟล์นามสกุล .{$ext}");
        }

        if (preg_match('/^data:.*?;base64,/', $base64Data, $match)) {
            $base64Data = substr($base64Data, strlen($match[0]));
        }

        $decoded = base64_decode($base64Data);
        if (!$decoded) {
            throw new \Exception("ข้อมูลไฟล์ Base64 ไม่ถูกต้อง");
        }

        if (strlen($decoded) > 10 * 1024 * 1024) {
            throw new \Exception("ขนาดไฟล์แนบต้องไม่เกิน 10MB");
        }

        // Deep Script Scan
        if ($this->detectMaliciousScript(substr($decoded, 0, 8192))) {
            throw new \Exception("ตรวจพบเนื้อหาหรือคำสั่งสคริปต์ที่ไม่อนุญาตในไฟล์แนบ");
        }

        $imageExts = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (in_array($ext, $imageExts, true)) {
            $img = @imagecreatefromstring($decoded);
            if (!$img) {
                throw new \Exception("ไฟล์รูปภาพเสียหายหรือไม่ถูกต้องตามมาตรฐาน");
            }
            imagedestroy($img);
        }

        $targetDir = __DIR__ . '/../../uploads/grievance/';
        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0775, true);
        }

        $newFileName = 'griev_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $targetPath = $targetDir . $newFileName;

        if (file_put_contents($targetPath, $decoded)) {
            @chmod($targetPath, 0644);
            return 'uploads/grievance/' . $newFileName;
        }

        throw new \Exception("ไม่สามารถบันทึกไฟล์แนบลงในระบบได้");
    }

    /**
     * Deep inspection for PHP/ASP/Perl/Bash/CGI tags and execution signatures
     */
    private function detectMaliciousScript($content) {
        if (empty($content)) return false;

        $patterns = [
            '/<\?(?:php|=)/i',                // PHP open tags: <?php, <?=
            '/<script[\s>]/i',                 // HTML script tag
            '/<%/i',                           // ASP tag
            '/<!DOCTYPE\s+html/i',             // HTML disguised as image
            '/<svg[\s>]/i',                    // SVG embedded in raster image
            '/\b(eval|system|passthru|shell_exec|exec|assert)\s*\(/i',
            '/X-TEST-/i'                       // Penetration test markers
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $content)) {
                return true;
            }
        }
        return false;
    }

    private function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
        if (!$isAdmin) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "ไม่มีสิทธิ์เข้าถึงข้อมูลส่วนนี้"]);
            exit;
        }
    }
}

<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

if (!defined('ADMIN_USAGE_LOG_ACCESS_CODE')) {
    $configuredPin = function_exists('env') ? trim((string)env('ADMIN_USAGE_LOG_PIN', '9999')) : '9999';
    define('ADMIN_USAGE_LOG_ACCESS_CODE', $configuredPin !== '' ? $configuredPin : '9999');
}

if (!defined('ADMIN_USAGE_LOG_UNLOCK_TTL')) {
    define('ADMIN_USAGE_LOG_UNLOCK_TTL', 1800); // 30 minutes
}

if (!function_exists('admin_usage_log_is_root_developer')) {
    function admin_usage_log_is_root_developer() {
        if (session_status() === PHP_SESSION_NONE && function_exists('ensure_secure_session_started')) {
            ensure_secure_session_started();
        }
        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            return false;
        }
        $u = trim((string)($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? ''));
        return ($u === 'D.crru');
    }
}

if (!function_exists('admin_usage_log_ensure_table')) {
    function admin_usage_log_ensure_table($pdo) {
        static $ensured = false;
        if ($ensured || !($pdo instanceof PDO)) {
            return $ensured;
        }
        try {
            $pdo->exec("
                CREATE TABLE IF NOT EXISTS `admin_usage_logs` (
                    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `admin_id` INT NULL,
                    `username` VARCHAR(100) NOT NULL,
                    `fullname` VARCHAR(191) NULL,
                    `role` VARCHAR(50) NULL,
                    `event_type` VARCHAR(40) NOT NULL DEFAULT 'page_view',
                    `module` VARCHAR(100) NOT NULL DEFAULT '',
                    `action_label` VARCHAR(255) NOT NULL DEFAULT '',
                    `method` VARCHAR(10) NOT NULL DEFAULT 'GET',
                    `request_path` VARCHAR(255) NOT NULL DEFAULT '',
                    `details` TEXT NULL,
                    `ip_address` VARCHAR(64) NOT NULL DEFAULT '',
                    `user_agent` VARCHAR(255) NULL,
                    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                    PRIMARY KEY (`id`),
                    INDEX `idx_aul_username_created` (`username`, `created_at`),
                    INDEX `idx_aul_admin_created` (`admin_id`, `created_at`),
                    INDEX `idx_aul_event_created` (`event_type`, `created_at`),
                    INDEX `idx_aul_created_at` (`created_at`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
            ");
            $ensured = true;
        } catch (\Throwable $e) {
            return false;
        }
        return true;
    }
}

if (!function_exists('admin_usage_log_is_unlocked')) {
    function admin_usage_log_is_unlocked() {
        if (session_status() === PHP_SESSION_NONE && function_exists('ensure_secure_session_started')) {
            ensure_secure_session_started();
        }
        $ts = (int)($_SESSION['dev_usage_log_unlocked_at'] ?? 0);
        if ($ts <= 0) {
            return false;
        }
        if ((time() - $ts) > ADMIN_USAGE_LOG_UNLOCK_TTL) {
            unset($_SESSION['dev_usage_log_unlocked_at']);
            return false;
        }
        return true;
    }
}

if (!function_exists('admin_usage_log_lock')) {
    function admin_usage_log_lock() {
        if (session_status() === PHP_SESSION_NONE && function_exists('ensure_secure_session_started')) {
            ensure_secure_session_started();
        }
        unset($_SESSION['dev_usage_log_unlocked_at']);
    }
}

if (!function_exists('admin_usage_log_verify_pin')) {
    function admin_usage_log_verify_pin($pinInput) {
        if (session_status() === PHP_SESSION_NONE && function_exists('ensure_secure_session_started')) {
            ensure_secure_session_started();
        }
        $now = time();
        $lockUntil = (int)($_SESSION['dev_usage_log_pin_lock_until'] ?? 0);
        if ($lockUntil > $now) {
            $remain = (int)ceil(($lockUntil - $now) / 60);
            return [
                'ok' => false,
                'locked' => true,
                'message' => "กรอกรหัสการเข้าถึงผิดหลายครั้งเกินไป กรุณารอ {$remain} นาทีแล้วลองใหม่"
            ];
        }

        $pin = trim((string)$pinInput);
        $expected = (string)ADMIN_USAGE_LOG_ACCESS_CODE;
        if ($pin !== '' && hash_equals($expected, $pin)) {
            $_SESSION['dev_usage_log_unlocked_at'] = $now;
            unset($_SESSION['dev_usage_log_pin_fails'], $_SESSION['dev_usage_log_pin_lock_until']);
            return ['ok' => true, 'locked' => false, 'message' => 'ยืนยันรหัสผู้พัฒนาระบบสำเร็จ'];
        }

        $fails = (int)($_SESSION['dev_usage_log_pin_fails'] ?? 0) + 1;
        $_SESSION['dev_usage_log_pin_fails'] = $fails;
        if ($fails >= 8) {
            $_SESSION['dev_usage_log_pin_lock_until'] = $now + 300;
            $_SESSION['dev_usage_log_pin_fails'] = 0;
            return [
                'ok' => false,
                'locked' => true,
                'message' => 'กรอกรหัสการเข้าถึงผิดครบ 8 ครั้ง ระบบระงับการกรอกชั่วคราว 5 นาที'
            ];
        }

        return [
            'ok' => false,
            'locked' => false,
            'message' => "รหัสการเข้าถึงไม่ถูกต้อง (ผิดครั้งที่ {$fails}/8)"
        ];
    }
}

if (!function_exists('admin_usage_log_resolve_page_meta')) {
    function admin_usage_log_resolve_page_meta($scriptPath) {
        $p = strtolower(str_replace('\\', '/', (string)$scriptPath));
        $map = [
            '/admin/dashboard.php'            => ['แดชบอร์ด', 'เปิดหน้าแดชบอร์ดภาพรวม'],
            '/admin/activity/view.php'        => ['กิจกรรม', 'ดูรายละเอียดกิจกรรม / ผู้เข้าร่วม'],
            '/admin/activity/'                => ['กิจกรรม', 'จัดการกิจกรรม & เช็คชื่อ'],
            '/admin/students/reset_requests'  => ['นักศึกษา', 'ตรวจสอบคำขอรีเซ็ตรหัสนักศึกษา'],
            '/admin/students/'                => ['นักศึกษา', 'จัดการข้อมูลนักศึกษา'],
            '/admin/history/'                 => ['ประวัติกิจกรรม', 'ตรวจสอบประวัติเข้าร่วมกิจกรรม'],
            '/admin/alumni/employer_survey'   => ['ศิษย์เก่า', 'ดูผลประเมินความพึงพอใจนายจ้าง'],
            '/admin/alumni/graduate_survey'   => ['ศิษย์เก่า', 'ดูผลสำรวจภาวะการมีงานทำบัณฑิต'],
            '/admin/alumni/'                  => ['ศิษย์เก่า', 'จัดการทำเนียบศิษย์เก่า'],
            '/admin/jobs/'                    => ['งาน & ฝึกงาน', 'จัดการตำแหน่งงานและแหล่งฝึกงาน'],
            '/admin/evaluations/view.php'     => ['ผลประเมิน', 'ดูรายละเอียดผลประเมินกิจกรรม'],
            '/admin/evaluations/'             => ['ผลประเมิน', 'ดูสรุปผลประเมินกิจกรรม'],
            '/admin/evaluation_settings/'     => ['ตั้งค่าระบบ', 'จัดการแม่แบบประเมิน'],
            '/admin/reports/edit.php'         => ['รายงานโครงการ', 'แก้ไขรายงานโครงการ'],
            '/admin/reports/eligibility.php'  => ['สิทธิฝึกงาน', 'ตรวจสอบสิทธิฝึกประสบการณ์วิชาชีพ'],
            '/admin/reports/executive.php'    => ['รายงานผู้บริหาร', 'ดูรายงานสรุปผู้บริหาร'],
            '/admin/reports/'                 => ['รายงานโครงการ', 'จัดการรายงานโครงการ'],
            '/admin/certificates/'            => ['ใบประกาศฯ', 'จัดการใบประกาศนียบัตร'],
            '/admin/shirt_orders/scanner.php' => ['สั่งจองเสื้อ', 'สแกนรับเสื้อคณะ'],
            '/admin/shirt_orders/'            => ['สั่งจองเสื้อ', 'จัดการรายการสั่งจองเสื้อคณะ'],
            '/admin/cards/'                   => ['บัตรนักศึกษา', 'จัดการและพิมพ์บัตรนักศึกษา'],
            '/admin/lucky_draw_winners/'      => ['สุ่มรางวัล', 'ดูรายชื่อผู้ได้รับรางวัล'],
            '/admin/lucky_draw.php'           => ['สุ่มรางวัล', 'เปิดหน้าสุ่มรางวัลรวม'],
            '/admin/grievance/'               => ['รับฟังเสียง', 'จัดการเรื่องร้องเรียนและอุทธรณ์'],
            '/admin/messages/'                => ['ข้อความติดต่อ', 'ตรวจสอบข้อความติดต่อ'],
            '/admin/system_feedback/'         => ['ข้อเสนอแนะ', 'ตรวจสอบข้อเสนอแนะระบบ'],
            '/admin/news/'                    => ['ข่าวสาร', 'จัดการข่าวสารประชาสัมพันธ์'],
            '/admin/cast/'                    => ['จอ Cast', 'เปิดแผงควบคุมจอ Cast'],
            '/admin/users/'                   => ['จัดการผู้ใช้', 'เปิดหน้าจัดการผู้ใช้และสิทธิ์'],
            '/admin/security_logs/'           => ['ความปลอดภัย', 'ตรวจสอบประวัติการโจมตี (WAF)'],
            '/admin/db_health/'               => ['ฐานข้อมูล', 'ตรวจสอบสุขภาพฐานข้อมูล (DB Health)'],
            '/admin/settings_requirements'    => ['ตั้งค่าระบบ', 'ตั้งค่าเกณฑ์กิจกรรม'],
            '/admin/settings/'                => ['ตั้งค่าระบบ', 'เปิดหน้าตั้งค่าระบบ'],
            '/admin/trash/'                   => ['ถังขยะ', 'เปิดหน้าถังขยะ / กู้คืนข้อมูล'],
            '/admin/change_password.php'      => ['บัญชีผู้ใช้', 'เปิดหน้าเปลี่ยนรหัสผ่าน'],
        ];
        foreach ($map as $needle => $meta) {
            if (strpos($p, $needle) !== false) {
                return ['module' => $meta[0], 'label' => $meta[1]];
            }
        }
        $base = basename($p ?: 'admin');
        return ['module' => 'ระบบแอดมิน', 'label' => 'เปิดหน้า ' . $base];
    }
}

if (!function_exists('admin_usage_log_resolve_action_meta')) {
    function admin_usage_log_resolve_action_meta($action) {
        $act = trim((string)$action);
        $lower = strtolower($act);

        $exactMap = [
            'addadminuser'                => ['จัดการผู้ใช้', 'เพิ่มบัญชีผู้ดูแลระบบใหม่'],
            'updateadminuser'             => ['จัดการผู้ใช้', 'แก้ไขข้อมูล/สิทธิ์ผู้ดูแลระบบ'],
            'deleteadminuser'             => ['จัดการผู้ใช้', 'ลบบัญชีผู้ดูแลระบบ'],
            'admintoggleuserstatus'       => ['จัดการผู้ใช้', 'เปลี่ยนสถานะบัญชีผู้ดูแลระบบ'],
            'savesettings'                => ['ตั้งค่าระบบ', 'บันทึกการตั้งค่าระบบ'],
            'savelineconfig'              => ['ตั้งค่าระบบ', 'บันทึกการตั้งค่า LINE Notify'],
            'savemailconfig'              => ['ตั้งค่าระบบ', 'บันทึกการตั้งค่าอีเมล (SMTP)'],
            'savetranscriptnumberconfig'  => ['รายงาน/เอกสาร', 'บันทึกการตั้งค่าเลขที่ใบรับรอง'],
            'deletetranscriptnumberrecord'=> ['รายงาน/เอกสาร', 'ลบรายการเลขที่ใบรับรอง'],
            'createnews'                  => ['ข่าวสาร', 'สร้างข่าวประชาสัมพันธ์'],
            'updatenews'                  => ['ข่าวสาร', 'แก้ไขข่าวประชาสัมพันธ์'],
            'deletenews'                  => ['ข่าวสาร', 'ลบข่าวประชาสัมพันธ์'],
            'deletecontact'               => ['ข้อความติดต่อ', 'ลบข้อความติดต่อ'],
            'markcontactread'             => ['ข้อความติดต่อ', 'ทำเครื่องหมายอ่านข้อความติดต่อ'],
            'deletefeedback'              => ['ข้อเสนอแนะ', 'ลบข้อเสนอแนะระบบ'],
            'createactivity'              => ['กิจกรรม', 'สร้างกิจกรรมใหม่'],
            'updateactivity'              => ['กิจกรรม', 'แก้ไขข้อมูลกิจกรรม'],
            'deleteactivity'              => ['กิจกรรม', 'ลบกิจกรรม'],
            'approveactivity'             => ['กิจกรรม', 'อนุมัติคำขอจัดกิจกรรม'],
            'rejectactivity'              => ['กิจกรรม', 'ปฏิเสธคำขอจัดกิจกรรม'],
            'addstudent'                  => ['นักศึกษา', 'เพิ่มข้อมูลนักศึกษา'],
            'updatestudent'               => ['นักศึกษา', 'แก้ไขข้อมูลนักศึกษา'],
            'deletestudent'               => ['นักศึกษา', 'ลบข้อมูลนักศึกษา'],
            'importstudents'              => ['นักศึกษา', 'นำเข้าข้อมูลนักศึกษา'],
            'updatestudentstatus'         => ['นักศึกษา', 'ปรับสถานะนักศึกษา'],
            'approveorder'                => ['สั่งจองเสื้อ', 'อนุมัติคำสั่งซื้อเสื้อ'],
            'rejectorder'                 => ['สั่งจองเสื้อ', 'ปฏิเสธคำสั่งซื้อเสื้อ'],
            'updateorderstatus'           => ['สั่งจองเสื้อ', 'อัปเดตสถานะสั่งจองเสื้อ'],
            'deleteorder'                 => ['สั่งจองเสื้อ', 'ลบรายการสั่งจองเสื้อ'],
            'updategrievancestatus'       => ['รับฟังเสียง', 'อัปเดตสถานะเรื่องร้องเรียน'],
            'replygrievance'              => ['รับฟังเสียง', 'ตอบกลับเรื่องร้องเรียน'],
            'deletegrievance'             => ['รับฟังเสียง', 'ลบเรื่องร้องเรียน'],
            'restoretrash'                => ['ถังขยะ', 'กู้คืนข้อมูลจากถังขยะ'],
            'emptytrash'                  => ['ถังขยะ', 'ล้างถังขยะถาวร'],
        ];
        if (isset($exactMap[$lower])) {
            return ['module' => $exactMap[$lower][0], 'label' => $exactMap[$lower][1]];
        }

        // Heuristic mapping by action name keywords
        $module = 'API แอดมิน';
        if (strpos($lower, 'activity') !== false || strpos($lower, 'checkin') !== false) $module = 'กิจกรรม';
        elseif (strpos($lower, 'student') !== false) $module = 'นักศึกษา';
        elseif (strpos($lower, 'alumni') !== false) $module = 'ศิษย์เก่า';
        elseif (strpos($lower, 'job') !== false || strpos($lower, 'intern') !== false) $module = 'งาน & ฝึกงาน';
        elseif (strpos($lower, 'grievance') !== false) $module = 'รับฟังเสียง';
        elseif (strpos($lower, 'order') !== false || strpos($lower, 'shirt') !== false) $module = 'สั่งจองเสื้อ';
        elseif (strpos($lower, 'cert') !== false) $module = 'ใบประกาศฯ';
        elseif (strpos($lower, 'eval') !== false || strpos($lower, 'survey') !== false) $module = 'ผลประเมิน';
        elseif (strpos($lower, 'news') !== false) $module = 'ข่าวสาร';
        elseif (strpos($lower, 'report') !== false) $module = 'รายงานโครงการ';
        elseif (strpos($lower, 'cast') !== false) $module = 'จอ Cast';
        elseif (strpos($lower, 'user') !== false) $module = 'จัดการผู้ใช้';
        elseif (strpos($lower, 'setting') !== false) $module = 'ตั้งค่าระบบ';
        elseif (strpos($lower, 'trash') !== false) $module = 'ถังขยะ';

        $verb = 'ดำเนินการ';
        if (preg_match('/^(create|add|insert|submit|register|issue)/i', $act)) $verb = 'เพิ่ม/สร้าง';
        elseif (preg_match('/^(update|edit|save|set|toggle|change|move|reorder|mark|approve|reject|reply|assign)/i', $act)) $verb = 'แก้ไข/อัปเดต';
        elseif (preg_match('/^(delete|remove|clear|purge|revoke)/i', $act)) $verb = 'ลบข้อมูล';
        elseif (preg_match('/^(import|upload)/i', $act)) $verb = 'นำเข้า/อัปโหลด';
        elseif (preg_match('/^(export|download|print)/i', $act)) $verb = 'ส่งออก/พิมพ์';
        elseif (preg_match('/^(restore)/i', $act)) $verb = 'กู้คืน';

        return ['module' => $module, 'label' => "{$verb} ({$act})"];
    }
}

if (!function_exists('admin_usage_log_sanitize_details')) {
    function admin_usage_log_sanitize_details($input) {
        if ($input === null || $input === '') {
            return null;
        }
        if (is_string($input)) {
            $trimmed = trim($input);
            return $trimmed === '' ? null : mb_substr($trimmed, 0, 500, 'UTF-8');
        }
        if (!is_array($input)) {
            return mb_substr((string)$input, 0, 500, 'UTF-8');
        }
        $blockedKeys = [
            'password', 'new_password', 'current_password', 'confirm_password', 'pass',
            'csrf_token', 'token', 'access_code', 'pin', 'secret', 'api_key',
            'channel_access_token', 'smtp_pass', 'captcha', 'image_data', 'base64', 'file_data'
        ];
        $clean = [];
        foreach ($input as $k => $v) {
            $kl = strtolower((string)$k);
            if ($kl === 'action') continue;
            $isSecret = false;
            foreach ($blockedKeys as $bk) {
                if (strpos($kl, $bk) !== false) {
                    $isSecret = true;
                    break;
                }
            }
            if ($isSecret) continue;

            if (is_scalar($v)) {
                $sv = trim((string)$v);
                if ($sv === '') continue;
                if (strlen($sv) > 120) {
                    $sv = mb_substr($sv, 0, 117, 'UTF-8') . '...';
                }
                $clean[$k] = $sv;
            } elseif (is_array($v)) {
                $clean[$k] = '[array:' . count($v) . ']';
            }
            if (count($clean) >= 8) {
                break;
            }
        }
        if (empty($clean)) {
            return null;
        }
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json ? mb_substr($json, 0, 500, 'UTF-8') : null;
    }
}

if (!function_exists('record_admin_usage')) {
    function record_admin_usage($pdo, array $opts = []) {
        try {
            if (!($pdo instanceof PDO)) {
                return false;
            }
            if (session_status() === PHP_SESSION_NONE && function_exists('ensure_secure_session_started')) {
                ensure_secure_session_started();
            }

            $username = trim((string)($opts['username'] ?? ($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? '')));
            if ($username === '') {
                return false;
            }

            $eventType = trim((string)($opts['event_type'] ?? 'page_view'));
            $method = strtoupper(trim((string)($opts['method'] ?? ($_SERVER['REQUEST_METHOD'] ?? 'GET'))));
            $requestPath = trim((string)($opts['request_path'] ?? ($_SERVER['REQUEST_URI'] ?? $_SERVER['PHP_SELF'] ?? '')));
            if (strlen($requestPath) > 250) {
                $requestPath = substr($requestPath, 0, 250);
            }

            // Lightweight dedupe for rapid GET page refreshes (within 10s on exact same path)
            if ($eventType === 'page_view' && $method === 'GET' && empty($opts['force'])) {
                $last = $_SESSION['_last_admin_page_log'] ?? null;
                $now = time();
                if (is_array($last)
                    && ($last['u'] ?? '') === $username
                    && ($last['p'] ?? '') === $requestPath
                    && ($now - (int)($last['t'] ?? 0)) < 10
                ) {
                    return false;
                }
                $_SESSION['_last_admin_page_log'] = ['u' => $username, 'p' => $requestPath, 't' => $now];
            }

            if (!admin_usage_log_ensure_table($pdo)) {
                return false;
            }

            $adminId = isset($opts['admin_id'])
                ? (int)$opts['admin_id']
                : (isset($_SESSION['admin_id']) ? (int)$_SESSION['admin_id'] : null);
            $fullname = trim((string)($opts['fullname'] ?? ($_SESSION['admin_fullname'] ?? '')));
            $role = trim((string)($opts['role'] ?? ($_SESSION['admin_role'] ?? 'admin')));
            $module = mb_substr(trim((string)($opts['module'] ?? '')), 0, 100, 'UTF-8');
            $actionLabel = mb_substr(trim((string)($opts['action_label'] ?? '')), 0, 255, 'UTF-8');
            $details = admin_usage_log_sanitize_details($opts['details'] ?? null);

            $ip = '';
            if (!empty($opts['ip_address'])) {
                $ip = (string)$opts['ip_address'];
            } elseif (function_exists('resolve_client_ip')) {
                $ip = (string)(resolve_client_ip() ?: ($_SERVER['REMOTE_ADDR'] ?? ''));
            } else {
                $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
            }
            $ip = substr($ip, 0, 64);

            $ua = substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 250);
            $nowTh = date('Y-m-d H:i:s');

            $stmt = $pdo->prepare("
                INSERT INTO admin_usage_logs
                    (admin_id, username, fullname, role, event_type, module, action_label, method, request_path, details, ip_address, user_agent, created_at)
                VALUES
                    (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $adminId ?: null,
                mb_substr($username, 0, 100, 'UTF-8'),
                $fullname !== '' ? mb_substr($fullname, 0, 191, 'UTF-8') : null,
                $role !== '' ? mb_substr($role, 0, 50, 'UTF-8') : null,
                mb_substr($eventType, 0, 40, 'UTF-8'),
                $module,
                $actionLabel,
                substr($method, 0, 10),
                $requestPath,
                $details,
                $ip,
                $ua !== '' ? $ua : null,
                $nowTh
            ]);

            return true;
        } catch (\Throwable $e) {
            return false;
        }
    }
}

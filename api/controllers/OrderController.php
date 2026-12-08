<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

class OrderController {
    private $pdo;
    private $validStatuses = ['pending', 'paid', 'producing', 'ready', 'received', 'rejected'];
    private $validSizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL'];

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    public function checkOrderStatus($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));

        if ($studentId === '') {
            echo json_encode(["success" => false, "message" => "กรุณาระบุรหัสนักศึกษา"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT * FROM orders WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$studentId]);
        $order = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$order) {
            echo json_encode(["success" => false, "message" => "ไม่พบข้อมูลการสั่งซื้อ"]);
            return;
        }

        $isOwnerOrAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)
            || (trim((string)($_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? '')) === $studentId);
        if (!$isOwnerOrAdmin && isset($order['student_name'])) {
            $parts = preg_split('/\s+/', trim((string)$order['student_name']));
            if (count($parts) >= 2) {
                $last = array_pop($parts);
                $order['student_name'] = implode(' ', $parts) . ' ' . mb_substr($last, 0, 1, 'UTF-8') . '***';
            }
        }

        echo json_encode(["success" => true, "data" => $order]);
    }

    public function submitShirtOrder($requestData) {
        $studentId = trim((string)($requestData['student_id'] ?? ''));
        $isOwnerOrAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true)
            || ($studentId !== '' && trim((string)($_SESSION['student_id'] ?? $_SESSION['portfolio_student_id'] ?? '')) === $studentId);
        if (!$isOwnerOrAdmin) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "กรุณาเข้าสู่ระบบด้วยบัญชีนักศึกษาของคุณก่อนทำรายการสั่งจอง"]);
            return;
        }
        $studentName = trim((string)($requestData['student_name'] ?? ''));
        $poloSize = strtoupper(trim((string)($requestData['polo_size'] ?? '')));
        $activitySize = strtoupper(trim((string)($requestData['activity_size'] ?? '')));
        $poloQty = max(1, min(10, (int)($requestData['polo_qty'] ?? 1)));
        $activityQty = max(1, min(10, (int)($requestData['activity_qty'] ?? 1)));
        $paymentMethod = $this->normalizePaymentMethod($requestData['payment_method'] ?? 'cash');

        if ($studentId === '' || $studentName === '') {
            echo json_encode(["success" => false, "message" => "ข้อมูลนักศึกษาไม่ครบถ้วน"]);
            return;
        }

        if (!$this->isValidSize($poloSize) || !$this->isValidSize($activitySize)) {
            echo json_encode(["success" => false, "message" => "ข้อมูลไซส์เสื้อไม่ถูกต้อง"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT id FROM orders WHERE student_id = ? ORDER BY created_at DESC LIMIT 1");
        $stmt->execute([$studentId]);
        if ($stmt->fetch(PDO::FETCH_ASSOC)) {
            echo json_encode(["success" => false, "message" => "รหัสนักศึกษานี้มีคำสั่งซื้อแล้ว"]);
            return;
        }

        $totalAmount = ($poloQty + $activityQty) * 250;
        $stmt = $this->pdo->prepare("
            INSERT INTO orders (student_id, student_name, polo_size, polo_qty, activity_size, activity_qty, payment_method, status, total_amount)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending', ?)
        ");
        $stmt->execute([$studentId, $studentName, $poloSize, $poloQty, $activitySize, $activityQty, $paymentMethod, $totalAmount]);

        echo json_encode([
            "success" => true,
            "data" => [
                "id" => $this->pdo->lastInsertId(),
                "total_amount" => $totalAmount
            ]
        ]);
    }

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

    public function uploadOrderCSV($requestData) {
        $this->requireAdmin();
        $totpResult = $this->verifyAdminTotp($requestData['totp_code'] ?? '');
        if ($totpResult !== true) {
            echo json_encode(["success" => false, "message" => $totpResult]);
            return;
        }

        $fileInfo = $_FILES['csvFile'] ?? $_FILES['excelFile'] ?? null;

        if (!$fileInfo) {
            echo json_encode(["success" => false, "message" => "ไม่พบไฟล์ที่อัปโหลด"]);
            return;
        }

        $file = $fileInfo['tmp_name'] ?? '';
        if (!$file || !is_uploaded_file($file)) {
            echo json_encode(["success" => false, "message" => "อัปโหลดไฟล์ล้มเหลว"]);
            return;
        }

        $rows = $this->readImportRows($file, strtolower(pathinfo($fileInfo['name'] ?? '', PATHINFO_EXTENSION)));
        if ($rows === false) {
            echo json_encode(["success" => false, "message" => "รองรับเฉพาะไฟล์ CSV หรือ Excel (.xlsx, .xlsm)"]);
            return;
        }

        if (count($rows) < 2) {
            echo json_encode(["success" => false, "message" => "ไฟล์ไม่มีข้อมูล"]);
            return;
        }

        array_shift($rows);
        $successCount = 0;
        $skipCount = 0;

        foreach ($rows as $row) {
            if (empty($row)) {
                continue;
            }

            $studentId = trim((string)($row[2] ?? ''));
            $studentName = trim((string)($row[3] ?? ''));
            $items = trim((string)($row[4] ?? ''));
            $totalAmount = (int)preg_replace('/[^\d]/', '', (string)($row[5] ?? '0'));
            $paymentMethod = $this->normalizePaymentMethod($row[6] ?? 'cash');
            $status = $this->normalizeStatus($row[7] ?? 'pending');
            $sizes = $this->parseOrderItems($items);

            if ($studentId === '' || $studentName === '' || !$sizes) {
                $skipCount++;
                continue;
            }

            try {
                $stmt = $this->pdo->prepare("SELECT id FROM orders WHERE student_id = ? LIMIT 1");
                $stmt->execute([$studentId]);
                if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                    $skipCount++;
                    continue;
                }

                $poloQty = $sizes['polo_qty'] ?: 1;
                $activityQty = $sizes['activity_qty'] ?: 1;
                if ($totalAmount <= 0) {
                    $totalAmount = ($poloQty + $activityQty) * 250;
                }

                $stmt = $this->pdo->prepare("
                    INSERT INTO orders (student_id, student_name, polo_size, polo_qty, activity_size, activity_qty, payment_method, status, total_amount)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $studentId,
                    $studentName,
                    $sizes['polo_size'],
                    $poloQty,
                    $sizes['activity_size'],
                    $activityQty,
                    $paymentMethod,
                    $status,
                    $totalAmount
                ]);
                $successCount++;
            } catch (Exception $e) {
                $skipCount++;
            }
        }

        echo json_encode([
            "success" => true,
            "message" => "นำเข้าสำเร็จ {$successCount} รายการ" . ($skipCount > 0 ? " (ข้าม {$skipCount} รายการ)" : "")
        ]);
    }

    public function deleteOrder($requestData) {
        $this->requireAdmin();
        $id = (int)($requestData['id'] ?? 0);

        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสคำสั่งซื้อ"]);
            return;
        }

        $totpResult = $this->verifyAdminTotp($requestData['totp_code'] ?? '');
        if ($totpResult !== true) {
            echo json_encode(["success" => false, "message" => $totpResult]);
            return;
        }

        $stmt = $this->pdo->prepare("DELETE FROM orders WHERE id = ?");
        $stmt->execute([$id]);

        echo json_encode(["success" => true]);
    }

    private function readImportRows($file, $ext) {
        if (in_array($ext, ['xlsx', 'xlsm'], true)) {
            require_once dirname(__DIR__, 2) . '/includes/SimpleXLSX.php';
            if ($xlsx = \Shuchkin\SimpleXLSX::parse($file)) {
                return $xlsx->rows();
            }
            return false;
        }

        if ($ext === 'csv') {
            $rows = [];
            $handle = fopen($file, 'r');
            if (!$handle) {
                return false;
            }

            while (($row = fgetcsv($handle)) !== false) {
                if (isset($row[0])) {
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]);
                }
                $rows[] = $row;
            }

            fclose($handle);
            return $rows;
        }

        return false;
    }

    private function parseOrderItems($items) {
        $result = [
            'polo_size' => null,
            'polo_qty' => 1,
            'activity_size' => null,
            'activity_qty' => 1,
        ];

        if (preg_match('/โปโล.*?(XS|S|M|L|XL|2XL|3XL|4XL|5XL|6XL).*?(\d+)?/iu', $items, $match)) {
            $result['polo_size'] = strtoupper($match[1]);
            $result['polo_qty'] = isset($match[2]) && $match[2] !== '' ? (int)$match[2] : 1;
        }

        if (preg_match('/กิจกรรม.*?(XS|S|M|L|XL|2XL|3XL|4XL|5XL|6XL).*?(\d+)?/iu', $items, $match)) {
            $result['activity_size'] = strtoupper($match[1]);
            $result['activity_qty'] = isset($match[2]) && $match[2] !== '' ? (int)$match[2] : 1;
        }

        if (!$this->isValidSize($result['polo_size']) || !$this->isValidSize($result['activity_size'])) {
            return null;
        }

        return $result;
    }

    private function normalizePaymentMethod($value) {
        $value = trim((string)$value);
        if ($value === 'transfer' || strpos($value, 'โอน') !== false) {
            return 'transfer';
        }
        return 'cash';
    }

    private function normalizeStatus($value) {
        $value = trim((string)$value);
        $thaiMap = [
            'รอตรวจสอบ' => 'pending',
            'ชำระแล้ว' => 'paid',
            'ชำระเงินเรียบร้อยแล้ว' => 'paid',
            'กำลังผลิต' => 'producing',
            'พร้อมรับ' => 'ready',
            'รับแล้ว' => 'received',
            'แก้ไข' => 'rejected',
        ];

        if (isset($thaiMap[$value])) {
            return $thaiMap[$value];
        }

        return in_array($value, $this->validStatuses, true) ? $value : 'pending';
    }

    private function isValidSize($size) {
        return in_array($size, $this->validSizes, true);
    }

    private function verifyAdminTotp($code) {
        if (isset($_SESSION['2fa_last_verified']) && (time() - $_SESSION['2fa_last_verified'] <= 900)) {
            return true;
        }

        if (trim((string)$code) === '') {
            return 'require_2fa';
        }

        require_once dirname(__DIR__, 2) . '/includes/Totp.php';

        $currentUser = $_SESSION['admin_user'] ?? '';
        if ($currentUser === '') {
            return 'ชื่อผู้ใช้ไม่ถูกต้อง';
        }

        $stmt = $this->pdo->prepare("SELECT two_factor_secret FROM users WHERE username = ?");
        $stmt->execute([$currentUser]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            return 'ไม่พบผู้ใช้ในระบบ';
        }

        $secret = $user['two_factor_secret'] ?? '';
        if ($secret === '') {
            return 'ผู้ใช้นี้ยังไม่ได้ตั้งค่า 2FA';
        }

        if (Totp::verifyCode($secret, trim((string)$code))) {
            $_SESSION['2fa_last_verified'] = time();
            return true;
        }

        return 'รหัส 2FA ไม่ถูกต้อง';
    }
}

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require_once '../../includes/SimpleXLSXGen.php';

$data = [
    ['เวลาลงทะเบียน', 'ชื่อกิจกรรม', 'รหัสนักศึกษา', 'บัตรประชาชน', 'ชื่อ-นามสกุล', 'คณะ', 'สาขาวิชา'],
    ['14/07/2026 09:00:00', 'กิจกรรมปฐมนิเทศ', '6600001', '1100000000001', 'สมชาย ดูดี', 'เทคโนโลยีดิจิทัล', 'วิทยการคอมพิวเตอร์']
];

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($data);
$xlsx->downloadAs('history_import_template.xlsx');
exit;
?>

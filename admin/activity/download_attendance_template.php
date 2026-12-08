<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require_once '../../includes/SimpleXLSXGen.php';

$data = [
    ['Timestamp', 'Event Name', 'Student ID', 'Citizen ID', 'Name'],
    ['14/07/2026 09:00:00', 'กิจกรรมปฐมนิเทศ', '671011001', '1100000000000', 'สมชาย ดูดี']
];

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($data);
$xlsx->downloadAs('attendance_import_template.xlsx');
exit;

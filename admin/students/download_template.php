<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require_once '../../includes/SimpleXLSXGen.php';

$data = [
    ['std_id', 'citizen_id', 'pname_th', 'std_fname_th', 'std_lname_th', 'pname_thstd_fname_th  std_lname_th', 'maj_name_th', 'std_status_name_th', 'email'],
    ['671011001', '1100000000000', 'นาย', 'สมชาย', 'ดูดี', 'นายสมชาย ดูดี', 'วิทยาการคอมพิวเตอร์', 'ปกติ', '671011001@crru.ac.th']
];

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($data);
$xlsx->downloadAs('student_import_template.xlsx');
exit;

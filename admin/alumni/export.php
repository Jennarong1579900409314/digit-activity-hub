<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require __DIR__ . '/../../config/database.php';
require __DIR__ . '/../../includes/SimpleXLSXGen.php';

function alumni_export_text($value, $forceText = false) {
    $text = trim((string)($value ?? ''));
    if ($text === '') {
        return '-';
    }

    if (preg_match('/^[=+\-@]/', $text)) {
        $text = "'" . $text;
    }

    return $forceText ? "\0" . $text : $text;
}

function alumni_status_label($status) {
    if (!$status) return '-';
    $labels = [
        'employed' => 'ทำงานแล้ว (Employed)',
        'business' => 'ธุรกิจส่วนตัว (Business)',
        'study'    => 'ศึกษาต่อ (Further Studies)',
        'freelance'=> 'ฟรีแลนซ์ (Freelance)',
        'looking'  => 'กำลังหางาน (Open to Work)',
    ];
    $parts = array_map('trim', explode(',', $status));
    $res = [];
    foreach ($parts as $p) {
        if ($p !== '') {
            $res[] = $labels[$p] ?? $p;
        }
    }
    return !empty($res) ? implode(', ', $res) : '-';
}

// Build query with optional filters
$conditions = ["1 = 1"];
$params = [];

$statusDeleted = trim((string)($_GET['status_deleted'] ?? 'active'));
if ($statusDeleted === 'deleted' || $statusDeleted === 'trash') {
    $conditions[] = "(a.is_deleted = 1 OR s.is_deleted = 1)";
} elseif ($statusDeleted === 'all') {
    // all
} else {
    $conditions[] = "(a.is_deleted = 0 OR a.is_deleted IS NULL) AND (s.is_deleted = 0 OR s.is_deleted IS NULL)";
}

$search = trim((string)($_GET['search'] ?? ''));
$workStatus = trim((string)($_GET['work_status'] ?? ''));
$major = trim((string)($_GET['major'] ?? ''));
$gradYear = trim((string)($_GET['grad_year'] ?? ''));

if ($search !== '') {
    $conditions[] = "(a.student_id LIKE :s1 OR a.first_name LIKE :s2 OR a.last_name LIKE :s3 OR a.company LIKE :s4 OR a.position LIKE :s5 OR a.skills LIKE :s6)";
    $st = "%{$search}%";
    $params[':s1'] = $st;
    $params[':s2'] = $st;
    $params[':s3'] = $st;
    $params[':s4'] = $st;
    $params[':s5'] = $st;
    $params[':s6'] = $st;
}

if ($workStatus !== '') {
    $conditions[] = "FIND_IN_SET(:ws, a.work_status) > 0";
    $params[':ws'] = $workStatus;
}

if ($major !== '') {
    $conditions[] = "a.major = :mj";
    $params[':mj'] = $major;
}

if ($gradYear !== '') {
    $conditions[] = "a.grad_year = :gy";
    $params[':gy'] = $gradYear;
}

$whereClause = implode(" AND ", $conditions);

$sql = "SELECT a.*, s.cid AS student_raw_cid
        FROM alumni a
        LEFT JOIN students s ON a.student_id = s.student_id
        WHERE {$whereClause}
        ORDER BY a.grad_year DESC, a.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

$exportData = [
    [
        'ลำดับ',
        'รหัสนักศึกษา',
        'เลขประจำตัวประชาชน',
        'คำนำหน้า',
        'ชื่อ-สกุล',
        'ชื่อเล่น',
        'สาขาวิชา',
        'หลักสูตร',
        'รุ่นรหัสนักศึกษา',
        'ปีที่จบการศึกษา (พ.ศ.)',
        'การศึกษาต่อ (สูงกว่า ป.ตรี)',
        'ที่อยู่',
        'สถานะการทำงาน',
        'สายงานหลัก (Career Field)',
        'หน่วยงาน/บริษัท',
        'ตำแหน่งงาน',
        'จังหวัดที่ทำงาน',
        'รูปแบบการทำงาน',
        'ประสบการณ์ทำงาน',
        'ละติจูด (Lat)',
        'ลองจิจูด (Lng)',
        'ลิงก์แผนที่ (Google Maps)',
        'ช่วงเงินเดือน',
        'ทักษะความเชี่ยวชาญ',
        'Portfolio / GitHub / Website',
        'ผลงานเด่น / รางวัล',
        'ให้คำปรึกษารุ่นน้อง (Mentor)',
        'หัวข้อที่ยินดีให้คำปรึกษา',
        'ยินดีเป็นวิทยากรพิเศษ (Speaker)',
        'มีตำแหน่งงานว่างแนะนำ',
        'รายละเอียดตำแหน่งงานว่าง',
        'คำคมฝากถึงน้องๆ',
        'เบอร์ติดต่อ',
        'อีเมล',
        'LinkedIn',
        'Facebook',
        'LINE ID',
        'แสดงผลสาธารณะ',
        'สถานะยืนยันตัวตน',
        'วันที่ลงทะเบียน/ปรับปรุง'
    ]
];

$i = 1;
foreach ($rows as $r) {
    $fullName = trim(($r['first_name'] ?? '') . ' ' . ($r['last_name'] ?? ''));
    $cidVal = trim((string)($r['citizen_id'] ?? ''));
    if ($cidVal === '' && !empty($r['student_raw_cid'])) {
        $cidVal = decrypt_cid($r['student_raw_cid']);
    }
    $mapsLink = (!empty($r['company_lat']) && !empty($r['company_lng'])) ? "https://www.google.com/maps?q=" . rawurlencode($r['company_lat'] . ',' . $r['company_lng']) : '-';
    $exportData[] = [
        $i++,
        alumni_export_text($r['student_id'] ?? '', true),
        alumni_export_text($cidVal, true),
        alumni_export_text($r['prefix'] ?? ''),
        alumni_export_text($fullName),
        alumni_export_text($r['nickname'] ?? ''),
        alumni_export_text($r['major'] ?? ''),
        alumni_export_text($r['program_type'] ?? ''),
        alumni_export_text($r['batch_gen'] ?? ''),
        alumni_export_text($r['grad_year'] ?? ''),
        alumni_export_text($r['higher_education'] ?? ''),
        alumni_export_text($r['address'] ?? ''),
        alumni_status_label($r['work_status'] ?? ''),
        alumni_export_text($r['career_field'] ?? ''),
        alumni_export_text($r['company'] ?? ''),
        alumni_export_text($r['position'] ?? ''),
        alumni_export_text($r['work_province'] ?? ''),
        alumni_export_text($r['work_mode'] ?? ''),
        alumni_export_text($r['experience_years'] ?? ''),
        alumni_export_text($r['company_lat'] ?? '', true),
        alumni_export_text($r['company_lng'] ?? '', true),
        $mapsLink,
        alumni_export_text($r['salary_range'] ?? ''),
        alumni_export_text($r['skills'] ?? ''),
        alumni_export_text($r['portfolio_url'] ?? ''),
        alumni_export_text($r['achievements'] ?? ''),
        !empty($r['can_mentor']) ? 'ยินดีเป็น Mentor' : 'ไม่สะดวก',
        alumni_export_text($r['mentor_topics'] ?? ''),
        !empty($r['can_speaker']) ? 'ยินดีเป็นวิทยากร' : 'ไม่สะดวก',
        !empty($r['has_job_vacancy']) ? 'มีตำแหน่งงานว่าง' : 'ไม่มี',
        alumni_export_text($r['job_vacancy_detail'] ?? ''),
        alumni_export_text($r['alumni_quote'] ?? ''),
        alumni_export_text($r['contact_phone'] ?? '', true),
        alumni_export_text($r['contact_email'] ?? ''),
        alumni_export_text($r['social_linkedin'] ?? ''),
        alumni_export_text($r['social_facebook'] ?? ''),
        alumni_export_text($r['social_line'] ?? ''),
        !empty($r['is_public']) ? 'เปิดเผย' : 'ซ่อน',
        !empty($r['is_verified']) ? 'ยืนยันแล้ว' : 'รอยืนยัน',
        alumni_export_text($r['updated_at'] ?? $r['created_at'] ?? '')
    ];
}

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($exportData, 'Alumni');
$xlsx->freezePanes('A2');
$xlsx->setColWidth('A', 8);
$xlsx->setColWidth('B', 16);
$xlsx->setColWidth('C', 12);
$xlsx->setColWidth('D', 24);
$xlsx->setColWidth('E', 12);
$xlsx->setColWidth('F', 26);
$xlsx->setColWidth('G', 18);
$xlsx->setColWidth('H', 16);
$xlsx->setColWidth('I', 16);
$xlsx->setColWidth('J', 24);
$xlsx->setColWidth('K', 24);
$xlsx->setColWidth('L', 26);
$xlsx->setColWidth('M', 24);
$xlsx->setColWidth('N', 18);
$xlsx->setColWidth('O:P', 18);
$xlsx->setColWidth('Q:S', 20);
$xlsx->setColWidth('T', 18);
$xlsx->setColWidth('U:W', 26);

$filename = "DIGIT_Alumni_" . date('Ymd_His') . ".xlsx";
$xlsx->downloadAs($filename);
exit;

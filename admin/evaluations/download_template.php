<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("HTTP/1.1 401 Unauthorized");
    exit;
}

require __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/SimpleXLSXGen.php';

$activity_id = isset($_GET['activity_id']) ? (int)$_GET['activity_id'] : 0;
$title = 'กิจกรรม';

$headers = ['Timestamp', 'Student ID', 'Event ID', 'Event Name'];

$defaultQuestions = [
    '1.1 การประชาสัมพันธ์โครงการ',
    '1.2 ความเหมาะสมของสถานที่',
    '1.3 ความเหมาะสมของระยะเวลา',
    '1.4 การจัดลำดับขั้นตอนของกิจกรรม',
    '2.1 เอกสารประกอบกิจกรรม',
    '2.2 โสตทัศนูปกรณ์',
    '2.3 เจ้าหน้าที่สนับสนุน',
    '2.4 อาหาร เครื่องดื่ม และสถานที่',
    '3.1 ได้รับความรู้หรือประสบการณ์ใหม่',
    '3.2 นำสิ่งที่ได้รับไปประยุกต์ใช้ได้',
    '3.3 สิ่งที่ได้รับตรงตามความคาดหวัง',
    '3.4 กิจกรรมเอื้อต่อการเรียนรู้',
    '3.5 ประโยชน์ที่ได้รับจากกิจกรรม',
];

if ($activity_id > 0) {
    $stmt = $pdo->prepare("SELECT title FROM activities WHERE id = ?");
    $stmt->execute([$activity_id]);
    if ($t = $stmt->fetchColumn()) {
        $title = $t;
    }

    $stmt = $pdo->prepare("SELECT question_text FROM evaluation_questions WHERE activity_id = ? ORDER BY order_num ASC, id ASC");
    $stmt->execute([$activity_id]);
    $questions = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $headers = array_merge($headers, $questions ?: $defaultQuestions);
} else {
    $headers = array_merge($headers, $defaultQuestions);
}

$headers[] = 'Suggestion';

$data = [$headers];

$sampleRows = [
    ['15/07/2026 13:00:00', '661768039', $activity_id ?: '4096', $title],
    ['15/07/2026 13:10:00', '661768040', $activity_id ?: '4096', $title],
];

$questionCount = count($headers) - 5;
foreach ($sampleRows as $index => $row) {
    for ($i = 0; $i < $questionCount; $i++) {
        $row[] = $index === 0 ? 5 : 4;
    }
    $row[] = $index === 0 ? 'ดีมาก' : 'ควรเพิ่มเวลา';
    $data[] = $row;
}

$xlsx = \Shuchkin\SimpleXLSXGen::fromArray($data);
$xlsx->downloadAs('evaluation_template_' . ($activity_id ?: 'import') . '.xlsx');
exit;

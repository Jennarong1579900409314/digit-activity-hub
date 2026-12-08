<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';
require_once '../../config/evaluation_helper.php';

$activity_id = $_GET['id'] ?? null;
if (!$activity_id) {
    echo "Invalid Activity ID";
    exit;
}

// Fetch Activity Info
$stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$activity) {
    echo "Activity not found";
    exit;
}

// Helper to format date to Thai full format
function getThaiDate($date_str) {
    if (!$date_str) return 'ผู้ใช้งานที่ระบุวันที่ ';
    $timestamp = strtotime($date_str);
    if (!$timestamp) return $date_str;
    
    $thai_months = [
        1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];
    
    $d = date('j', $timestamp);
    $m = $thai_months[(int)date('n', $timestamp)];
    $y = date('Y', $timestamp) + 543;
    
    return "$d $m $y";
}

// Calculate Male/Female
// Assuming first_name starts with "นาย" for male, otherwise female
$stmt_gender = $pdo->prepare("
    SELECT 
        SUM(CASE WHEN s.first_name LIKE 'นาย%' THEN 1 ELSE 0 END) as male_count,
        SUM(CASE WHEN s.first_name NOT LIKE 'นาย%' AND s.first_name IS NOT NULL THEN 1 ELSE 0 END) as female_count,
        COUNT(e.id) as total_count
    FROM evaluations e
    LEFT JOIN students s ON e.student_id = s.student_id
    WHERE e.activity_id = ?
");
$stmt_gender->execute([$activity_id]);
$gender_stats = $stmt_gender->fetch(PDO::FETCH_ASSOC);

$total_evals = $gender_stats['total_count'] ?? 0;
$male = $gender_stats['male_count'] ?? 0;
$female = $gender_stats['female_count'] ?? 0;

$male_percent = $total_evals > 0 ? number_format(($male / $total_evals) * 100, 2) : 0;
$female_percent = $total_evals > 0 ? number_format(($female / $total_evals) * 100, 2) : 0;

// 1. Ensure evaluation_questions exist for this activity so Table 2 is never empty
ensureDefaultEvaluationQuestionsForReport($pdo, (int)$activity_id);

// Calculate Mean and SD for dynamic questions (recovers orphaned/reordered question_id answers)
$stats = fetchActivityEvaluationStats($pdo, (int)$activity_id, true);

function getLevel($mean) {
    if ($mean >= 4.51) return ['text' => 'มากที่สุด', 'color' => 'emerald', 'bg' => 'emerald-50'];
    if ($mean >= 3.51) return ['text' => 'มาก', 'color' => 'blue', 'bg' => 'blue-50'];
    if ($mean >= 2.51) return ['text' => 'ปานกลาง', 'color' => 'amber', 'bg' => 'amber-50'];
    if ($mean >= 1.51) return ['text' => 'น้อย', 'color' => 'orange', 'bg' => 'orange-50'];
    return ['text' => 'น้อยที่สุด', 'color' => 'red', 'bg' => 'red-50'];
}

$sum_mean = 0;
$sum_sd = 0;
$valid_q_count = 0;
$ranking = [];

foreach ($stats as $row) {
    if ($row['m'] !== null) {
        $m = (float)$row['m'];
        $sum_mean += $m;
        $sum_sd += (float)$row['sd'];
        $valid_q_count++;
        $ranking[] = [
            'name' => $row['question_text'],
            'mean' => $m
        ];
    }
}

$overall_mean = $valid_q_count > 0 ? ($sum_mean / $valid_q_count) : 0;
$overall_sd = $valid_q_count > 0 ? ($sum_sd / $valid_q_count) : 0;
$overall_level = getLevel($overall_mean);

// Calculate Table 1 Summary
if ($male > $female) {
    $table1_summary = "ตารางที่ 1 พบว่า ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศชาย จำนวน $male คน คิดเป็นร้อยละ $male_percent และเพศหญิง จำนวน $female คน คิดเป็นร้อยละ $female_percent";
} else if ($female > $male) {
    $table1_summary = "ตารางที่ 1 พบว่า ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศหญิง จำนวน $female คน คิดเป็นร้อยละ $female_percent และเพศชาย จำนวน $male คน คิดเป็นร้อยละ $male_percent";
} else {
    $table1_summary = "ตารางที่ 1 พบว่า ผู้ตอบแบบสอบถามมีเพศชาย จำนวน $male คน คิดเป็นร้อยละ $male_percent และเพศหญิง จำนวน $female คน คิดเป็นร้อยละ $female_percent";
}

// Calculate Table 2 Summary
usort($ranking, function($a, $b) {
    return $b['mean'] <=> $a['mean'];
});
$top_details = [];
if(isset($ranking[0])) $top_details[] = "{$ranking[0]['name']}(ค่าเฉลี่ย " . number_format($ranking[0]['mean'], 2) . ")";
if(isset($ranking[1])) $top_details[] = "รองลงมาคือ {$ranking[1]['name']}(ค่าเฉลี่ย " . number_format($ranking[1]['mean'], 2) . ")";
if(isset($ranking[2])) $top_details[] = "อันดับที่ 3 คือ {$ranking[2]['name']} (ค่าเฉลี่ย " . number_format($ranking[2]['mean'], 2) . ")";
$top_str = empty($top_details) ? "ไม่มีข้อมูล" : implode(" ", $top_details);

$table2_summary = "ตารางที่ 2 ผลการสำรวจความพึงพอใจการจัดการกิจกรรม พบว่า ผู้ตอบแบบสอบถามส่วนใหญ่มีความพึงพอใจ ระดับ{$overall_level['text']} โดยมีค่าเฉลี่ย (" . number_format($overall_mean, 2) . ") ซึ่งเมื่อพิจารณาเป็นรายข้อ พบว่า {$top_str}<br><br><span class=\"font-black text-slate-800\">สรุป: ความพึงพอใจในภาพรวมของการจัดกิจกรรมครั้งนี้ ระดับ{$overall_level['text']} โดยมีค่าเฉลี่ย " . number_format($overall_mean, 2) . "</span>";


// Fetch suggestions
$stmt_sug = $pdo->prepare("SELECT e.suggestion FROM evaluations e WHERE e.activity_id = ? AND e.suggestion IS NOT NULL AND TRIM(e.suggestion) != ''");
$stmt_sug->execute([$activity_id]);
$suggestions = $stmt_sug->fetchAll(PDO::FETCH_ASSOC);


require_once '../views/evaluations_view.php';
?>

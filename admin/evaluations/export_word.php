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

// Helper to format date
function getThaiDate($date_str) {
    if (!$date_str) return 'ไม่ระบุวันที่';
    $timestamp = strtotime($date_str);
    if (!$timestamp) return $date_str;
    $thai_months = [
        1 => 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];
    return date('j', $timestamp) . " " . $thai_months[(int)date('n', $timestamp)] . " " . (date('Y', $timestamp) + 543);
}

// Gender stats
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

// Stats for dynamic questions (recovers orphaned/reordered question_id answers)
$stats = fetchActivityEvaluationStats($pdo, (int)$activity_id, true);

function getLevel($mean) {
    if ($mean >= 4.51) return 'มากที่สุด';
    if ($mean >= 3.51) return 'มาก';
    if ($mean >= 2.51) return 'ปานกลาง';
    if ($mean >= 1.51) return 'น้อย';
    return 'น้อยที่สุด';
}

$sum_mean = 0; $sum_sd = 0; $valid_q_count = 0; $ranking = [];
foreach ($stats as $row) {
    if ($row['m'] !== null) {
        $m = (float)$row['m'];
        $sum_mean += $m;
        $sum_sd += (float)$row['sd'];
        $valid_q_count++;
        $ranking[] = ['name' => $row['question_text'], 'mean' => $m];
    }
}
$overall_mean = $valid_q_count > 0 ? ($sum_mean / $valid_q_count) : 0;
$overall_sd = $valid_q_count > 0 ? ($sum_sd / $valid_q_count) : 0;
$overall_level = getLevel($overall_mean);

if ($male > $female) {
    $table1_summary = "ตารางที่ 1 พบว่า ผู้ตอบแบบสอบถามเป็นเพศชาย จำนวน $male คน คิดเป็นร้อยละ $male_percent และเพศหญิง จำนวน $female คน คิดเป็นร้อยละ $female_percent";
} else if ($female > $male) {
    $table1_summary = "ตารางที่ 1 พบว่า ผู้ตอบแบบสอบถามเป็นเพศหญิง จำนวน $female คน คิดเป็นร้อยละ $female_percent และเพศชาย จำนวน $male คน คิดเป็นร้อยละ $male_percent";
} else {
    $table1_summary = "ตารางที่ 1 พบว่า ผู้ตอบแบบสอบถามมีสัดส่วนเพศชาย จำนวน $male คน คิดเป็นร้อยละ $male_percent และเพศหญิง จำนวน $female คน คิดเป็นร้อยละ $female_percent";
}

usort($ranking, function($a, $b) { return $b['mean'] <=> $a['mean']; });
$top1 = $ranking[0] ?? ['name' => '-', 'mean' => 0]; 
$top2 = $ranking[1] ?? ['name' => '-', 'mean' => 0]; 
$top3 = $ranking[2] ?? ['name' => '-', 'mean' => 0];
$table2_summary = "ตารางที่ 2 ผลการสำรวจความพึงพอใจการจัดการกิจกรรม พบว่า ผู้ตอบแบบสอบถามส่วนใหญ่มีความพึงพอใจระดับ{$overall_level} โดยมีค่าเฉลี่ย (" . number_format($overall_mean, 2) . ") ซึ่งเมื่อพิจารณาเป็นรายข้อ พบว่า {$top1['name']} (ค่าเฉลี่ย " . number_format($top1['mean'], 2) . ") รองลงมาคือ {$top2['name']} (ค่าเฉลี่ย " . number_format($top2['mean'], 2) . ") อันดับที่ 3 คือ {$top3['name']} (ค่าเฉลี่ย " . number_format($top3['mean'], 2) . ")<br><br><b>สรุป: ความพึงพอใจในภาพรวมของการจัดกิจกรรมครั้งนี้ระดับ{$overall_level} โดยมีค่าเฉลี่ย " . number_format($overall_mean, 2) . "</b>";

$stmt_sug = $pdo->prepare("SELECT e.suggestion FROM evaluations e WHERE e.activity_id = ? AND e.suggestion IS NOT NULL AND TRIM(e.suggestion) != ''");
$stmt_sug->execute([$activity_id]);
$suggestions = $stmt_sug->fetchAll(PDO::FETCH_ASSOC);

header("Content-Type: application/vnd.ms-word; charset=utf-8");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
header("Content-Disposition: attachment; filename=\"Evaluation_Report.doc\"");
?>
<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:w="urn:schemas-microsoft-com:office:word" xmlns="http://www.w3.org/TR/REC-html40">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
<meta charset="utf-8">
<style>
    body { font-family: 'TH SarabunPSK', 'TH Sarabun New', Tahoma, sans-serif; font-size: 16pt; }
    table { border-collapse: collapse; width: 100%; margin-bottom: 20px; }
    th, td { border: 1px solid black; padding: 5px; text-align: center; }
    .text-left { text-align: left; }
    h1, h2, h3 { text-align: center; }
    .summary-text { text-indent: 1.5em; margin-bottom: 20px; line-height: 1.5; }
</style>
</head>
<body>
    <h3>รายงานผลประเมิน</h3>
    <h2><?= htmlspecialchars($activity['title']) ?></h2>
    <p style="text-align: center;">วันที่จัดกิจกรรม: <?= getThaiDate($activity['date']) ?></p>
    <p style="text-align: center;">ผู้ตอบแบบสอบถามทั้งหมด <?= $total_evals ?> คน</p>
    
    <br>
    <div style="text-align: center;">
        <b>เกณฑ์ในการแปลความหมายของคะแนนเฉลี่ย (แบ่งออกเป็น 5 ระดับ)</b><br>
        ค่าเฉลี่ย ระหว่าง 4.51 - 5.00 หมายถึง มีความพึงพอใจ มากที่สุด<br>
        ค่าเฉลี่ย ระหว่าง 3.51 - 4.50 หมายถึง มีความพึงพอใจ มาก<br>
        ค่าเฉลี่ย ระหว่าง 2.51 - 3.50 หมายถึง มีความพึงพอใจ ปานกลาง<br>
        ค่าเฉลี่ย ระหว่าง 1.51 - 2.50 หมายถึง มีความพึงพอใจ น้อย<br>
        ค่าเฉลี่ย ระหว่าง 1.00 - 1.50 หมายถึง มีความพึงพอใจ น้อยที่สุด
    </div>
    <br>

    <h4>ตารางที่ 1 จำนวนและร้อยละของผู้ตอบแบบสอบถาม จำแนกตามเพศ</h4>
    <table>
        <tr>
            <th>เพศ</th>
            <th>จำนวน (คน)</th>
            <th>ร้อยละ (%)</th>
        </tr>
        <tr>
            <td class="text-left">ชาย</td>
            <td><?= $male ?></td>
            <td><?= $male_percent ?>%</td>
        </tr>
        <tr>
            <td class="text-left">หญิง</td>
            <td><?= $female ?></td>
            <td><?= $female_percent ?>%</td>
        </tr>
        <tr>
            <td class="text-left"><b>รวม</b></td>
            <td><b><?= $total_evals ?></b></td>
            <td><b>100.00%</b></td>
        </tr>
    </table>
    <p class="summary-text"><?= $table1_summary ?></p>

    <br>
    <h4>ตารางที่ 2 แสดงค่าเฉลี่ย และค่าเบี่ยงเบนมาตรฐานความพึงพอใจการจัดการกิจกรรม</h4>
    <table>
        <tr>
            <th rowspan="2">ข้อ</th>
            <th rowspan="2">ความพึงพอใจการจัดการกิจกรรม</th>
            <th colspan="3">ระดับการประเมิน</th>
        </tr>
        <tr>
            <th>ค่าเฉลี่ย</th>
            <th>S.D.</th>
            <th>ระดับความคิดเห็น</th>
        </tr>
        <?php 
        $num = 1;
        foreach($stats as $row): 
            $m = $row['m'] ?? 0;
            $sd = $row['sd'] ?? 0;
            $lvl = getLevel($m);
        ?>
        <tr>
            <td><?= $num++ ?></td>
            <td class="text-left">
                <span style="font-size: 12pt; color: gray;">[<?= htmlspecialchars($row['category']) ?>]</span><br>
                <?= htmlspecialchars($row['question_text']) ?>
            </td>
            <td><?= number_format($m, 2) ?></td>
            <td><?= number_format($sd, 2) ?></td>
            <td><?= $lvl ?></td>
        </tr>
        <?php endforeach; ?>
        <tr>
            <td colspan="2" style="text-align: right;"><b>รวมเฉลี่ย</b></td>
            <td><b><?= number_format($overall_mean, 2) ?></b></td>
            <td><b><?= number_format($overall_sd, 2) ?></b></td>
            <td><b><?= $overall_level ?></b></td>
        </tr>
    </table>
    <p class="summary-text"><?= $table2_summary ?></p>
    
    <br>
    <h4>ส่วนที่ 3: ข้อเสนอแนะ</h4>
    <ul>
        <?php if(!empty($suggestions)): ?>
            <?php foreach($suggestions as $sug): ?>
                <li><?= nl2br(htmlspecialchars($sug['suggestion'])) ?></li>
            <?php endforeach; ?>
        <?php else: ?>
            <li>ไม่มีผู้ที่มีข้อเสนอแนะเพิ่มเติม</li>
        <?php endif; ?>
    </ul>
</body>
</html>

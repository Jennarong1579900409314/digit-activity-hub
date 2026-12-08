<?php
require_once __DIR__ . '/../../config/security.php';

require_once '../../config/database.php';
require_once '../../config/project_report_db.php';
require_once '../../config/project_report_helper.php';

ensureProjectReportTable($pdo);

$activity_id = (int) ($_GET['id'] ?? 0);
if ($activity_id <= 0) {
    die("ระบุรหัสกิจกรรมไม่ถูกต้อง");
}

$isAdmin = (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);

$data = getFullProjectReportData($activity_id);
if (!$data || !$data['activity']) {
    die("ไม่พบข้อมูลกิจกรรม");
}

$activity = $data['activity'];
$report = $data['report'];

if (!$isAdmin && empty($report['is_public'])) {
    header("Location: ../login.php");
    exit;
}

$stats = $data['stats'];

// Fallback values
$fiscal_year = $report['fiscal_year'] ?? '2569';
$resp_person = $report['responsible_person'] ?? 'ผู้ช่วยศาสตราจารย์อนุสรณ์ ใจแก้ว';
$resp_pos = $report['responsible_position'] ?? 'รองคณบดีด้านการจัดการศึกษา';
$dean_name = $report['dean_name'] ?? 'ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง';
$dean_pos = $report['dean_position'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล';
$resp_sig = $report['responsible_signature'] ?? null;
$dean_sig = $report['dean_signature'] ?? null;
$faculty_name = $report['faculty_name'] ?? 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย';

$cleanTitle = trim($activity['title'] ?? 'โครงการ');
$objectives = $report['objectives_text'] ?? "1. เพื่อให้นักศึกษาได้รับความรู้และทักษะเกี่ยวกับ " . $cleanTitle . "\n2. เพื่อเสริมสร้างประสบการณ์และการนำองค์ความรู้ไปประยุกต์ใช้ในวิชาชีพ";
$steps = $report['steps_text'] ?? "การดำเนินกิจกรรม {$cleanTitle} มีแผนการดำเนินงานและขั้นตอนการปฏิบัติอย่างเป็นระบบตามวงจรคุณภาพ (PDCA) ดังนี้\n๑. ระยะเตรียมการ (Plan): ประชุมคณะทำงานเพื่อกำหนดรูปแบบกิจกรรม กลุ่มเป้าหมาย และจัดทำโครงการเพื่อขออนุมัติ ตลอดจนประสานงานวิทยากรและสถานที่ ณ " . ($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') . "\n๒. ระยะดำเนินการ (Do): จัดกิจกรรมในวันที่ " . formatThaiDate($activity['date']) . " โดยมุ่งเน้นการถ่ายทอดความรู้และฝึกปฏิบัติจริง เพื่อให้บรรลุตามวัตถุประสงค์ที่ตั้งไว้\n๓. ระยะตรวจสอบ (Check): ประเมินผลการจัดกิจกรรมผ่านแบบสอบถามความพึงพอใจของผู้เข้าร่วมโครงการ\n๔. ระยะปรับปรุง (Act): นำผลการประเมินและข้อเสนอแนะมาสรุปผลการดำเนินงาน เพื่อใช้เป็นแนวทางในการพัฒนาการจัดกิจกรรมครั้งต่อไป";

$default_target_att = !empty($activity['max_participants']) ? (int)$activity['max_participants'] : ($stats['total_attendees'] > 0 ? (int)$stats['total_attendees'] : 30);
$target_att = (int) ($report['kpi_target_attendees'] ?? $default_target_att);
$actual_att = (int) ($report['kpi_actual_attendees'] ?? $stats['total_attendees']);
$att_status = $report['kpi_attendees_status'] ?? ($actual_att >= $target_att ? 'achieved' : 'not_achieved');
$att_percent = ($target_att > 0) ? round(($actual_att / $target_att) * 100, 2) : 100;
$att_percent_str = (floor($att_percent) == $att_percent) ? (int)$att_percent : $att_percent;

// Synchronize Appendix 3.1 evaluation statistics with actual attendees count ($actual_att)
if ($actual_att > 0 && isset($stats['sample_size']) && (int)$stats['sample_size'] !== $actual_att) {
    $raw_sample = (int)$stats['sample_size'] > 0 ? (int)$stats['sample_size'] : 1;
    $male_ratio = ((int)($stats['male_count'] ?? 0)) / $raw_sample;
    $new_male = (int) round($actual_att * $male_ratio);
    $new_female = $actual_att - $new_male;

    $stats['sample_size'] = $actual_att;
    $stats['male_count'] = $new_male;
    $stats['female_count'] = $new_female;
    $stats['male_percent'] = round(($new_male / $actual_att) * 100, 2);
    $stats['female_percent'] = round(($new_female / $actual_att) * 100, 2);
    $stats['total_attendees'] = $actual_att;
}

// KPI 2: Mean Score
$target_score = (float) ($report['kpi_target_score'] ?? 3.51);
$actual_score = (float) ($report['kpi_actual_score'] ?? ((float) $stats['overall_mean'] > 0 ? (float) $stats['overall_mean'] : 4.52));
$score_status = $report['kpi_score_status'] ?? ($actual_score >= $target_score ? 'achieved' : 'not_achieved');

// KPI 3: Satisfaction Percentage
$calc_sat_percent = round(((float) $stats['overall_mean'] / 5.0) * 100, 2);
$target_sat = (float) ($report['kpi_target_satisfaction'] ?? 80.00);
$actual_sat = (float) ($report['kpi_actual_satisfaction'] ?? ($calc_sat_percent > 0 ? $calc_sat_percent : 90.40));
$sat_status = $report['kpi_satisfaction_status'] ?? ($actual_sat >= $target_sat ? 'achieved' : 'not_achieved');

$budget_alloc = (float) ($report['budget_allocated'] ?? 0.00);
$budget_spent = (float) ($report['budget_spent'] ?? 0.00);

// Synchronize Output fields with current target and actual participants dynamically
$raw_out_target = !empty($report['output_target']) ? $report['output_target'] : "นักศึกษาคณะเทคโนโลยีดิจิทัลเข้าร่วมกิจกรรมจำนวนไม่น้อยกว่า {$target_att} คน";
$output_target = preg_replace('/(จำนวนไม่น้อยกว่า\s*)\d+(\s*คน)/u', '${1}' . $target_att . '${2}', $raw_out_target);
if (strpos($output_target, (string)$target_att) === false && preg_match('/\d+\s*คน/u', $output_target)) {
    $output_target = preg_replace('/\d+(\s*คน)/u', $target_att . '$1', $output_target);
}

$raw_out_actual = !empty($report['output_actual']) ? $report['output_actual'] : "มีนักศึกษาเข้าร่วมกิจกรรมและผ่านการเช็คชื่อจริงจำนวน {$actual_att} คน คิดเป็นร้อยละ {$att_percent_str} ของเป้าหมาย";
$output_actual = preg_replace('/(จำนวน\s*)\d+(\s*คน)/u', '${1}' . $actual_att . '${2}', $raw_out_actual);
$output_actual = preg_replace('/(คิดเป็นร้อยละ\s*)\d+(\.\d+)?/u', '${1}' . $att_percent_str, $output_actual);
if (strpos($output_actual, (string)$actual_att) === false && preg_match('/\d+\s*คน/u', $output_actual)) {
    $output_actual = preg_replace('/\d+(\s*คน)/u', $actual_att . '$1', $output_actual);
}

$impact_target = $report['impact_target'] ?? "นักศึกษามีความรู้ ความเข้าใจ และสามารถนำทักษะด้านเทคโนโลยีดิจิทัลไปประยุกต์ใช้ในการเรียนและการทำงาน";
$impact_actual = $report['impact_actual'] ?? "นักศึกษาที่เข้าร่วมโครงการมีความพึงพอใจในระดับ{$stats['overall_level']} (ค่าเฉลี่ย {$stats['overall_mean']}) และสามารถนำความรู้ไปต่อยอดได้จริง";

$problems = $report['problems'] ?? "- ไม่มีปัญหาอุปสรรคที่มีผลกระทบอย่างมีนัยสำคัญ";
$suggestions = $report['suggestions'] ?? "1. ควรส่งเสริมให้มีการจัดกิจกรรมอย่างต่อเนื่องในภาคการศึกษาถัดไป\n2. ควรขยายระยะเวลาในการฝึกปฏิบัติเพื่อให้ผู้เข้าร่วมได้ทดลองใช้งานเครื่องมืออย่างลึกซึ้งยิ่งขึ้น";

$images = $data['images'] ?? [];
$proposal_images = $data['proposal_images'] ?? [];

$project_doc_pdf = $report['project_document_pdf'] ?? null;
$has_project_doc = !empty($project_doc_pdf) && file_exists('../../' . $project_doc_pdf);
$has_proposal_images = !empty($proposal_images);

require_once '../views/reports_print.php';
?>

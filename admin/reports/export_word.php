<?php
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';
require_once '../../config/project_report_db.php';
require_once '../../config/project_report_helper.php';

ensureProjectReportTable($pdo);

$activity_id = (int)($_GET['id'] ?? 0);
if ($activity_id <= 0) {
    die("ระบุรหัสกิจกรรมไม่ถูกต้อง");
}

$data = getFullProjectReportData($activity_id);
if (!$data || !$data['activity']) {
    die("ไม่พบข้อมูลกิจกรรม");
}

$activity = $data['activity'];
$report = $data['report'];
$stats = $data['stats'];

$fiscal_year = $report['fiscal_year'] ?? '2569';
$resp_person = $report['responsible_person'] ?? 'อาจารย์ผู้รับผิดชอบกิจกรรม';
$resp_pos = $report['responsible_position'] ?? 'อาจารย์ประจำสาขาวิชา';
$dean_name = $report['dean_name'] ?? 'ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง';
$dean_pos = $report['dean_position'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล';
$resp_sig = $report['responsible_signature'] ?? null;
$dean_sig = $report['dean_signature'] ?? null;
$faculty_name = $report['faculty_name'] ?? 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย';

$cleanTitle = trim($activity['title'] ?? 'โครงการ');
$objectives = $report['objectives_text'] ?? "1. เพื่อให้นักศึกษาได้รับความรู้และทักษะเกี่ยวกับ " . $cleanTitle . "\n2. เพื่อเสริมสร้างประสบการณ์และการนำองค์ความรู้ไปประยุกต์ใช้ในวิชาชีพ";
$steps = $report['steps_text'] ?? "ตามที่ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ได้กำหนดจัด " . $cleanTitle . " ในวันที่ " . formatThaiDate($activity['date']) . " ณ " . ($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') . " โดยมีวัตถุประสงค์เพื่อพัฒนาศักยภาพและทักษะความรู้ของนักศึกษา";

$default_target_att = !empty($activity['max_participants']) ? (int)$activity['max_participants'] : ($stats['total_attendees'] > 0 ? (int)$stats['total_attendees'] : 30);
$target_att = (int)($report['kpi_target_attendees'] ?? $default_target_att);
$actual_att = (int)($report['kpi_actual_attendees'] ?? $stats['total_attendees']);
$att_status = $report['kpi_attendees_status'] ?? ($actual_att >= $target_att ? 'achieved' : 'not_achieved');
$att_percent = ($target_att > 0) ? round(($actual_att / $target_att) * 100, 2) : 100;
$att_percent_str = (floor($att_percent) == $att_percent) ? (int)$att_percent : $att_percent;

// KPI 2: Mean Score
$target_score = (float)($report['kpi_target_score'] ?? 3.51);
$actual_score = (float)($report['kpi_actual_score'] ?? ((float)$stats['overall_mean'] > 0 ? (float)$stats['overall_mean'] : 4.52));
$score_status = $report['kpi_score_status'] ?? ($actual_score >= $target_score ? 'achieved' : 'not_achieved');

// KPI 3: Satisfaction Percentage
$calc_sat_percent = round(((float)$stats['overall_mean'] / 5.0) * 100, 2);
$target_sat = (float)($report['kpi_target_satisfaction'] ?? 80.00);
$actual_sat = (float)($report['kpi_actual_satisfaction'] ?? ($calc_sat_percent > 0 ? $calc_sat_percent : 90.40));
$sat_status = $report['kpi_satisfaction_status'] ?? ($actual_sat >= $target_sat ? 'achieved' : 'not_achieved');

$problems = $report['problems'] ?? "- ไม่มีปัญหาอุปสรรคที่มีผลกระทบอย่างมีนัยสำคัญ";
$suggestions = $report['suggestions'] ?? "1. ควรส่งเสริมให้มีการจัดกิจกรรมอย่างต่อเนื่องในภาคการศึกษาถัดไป\n2. ควรขยายระยะเวลาในการฝึกปฏิบัติเพื่อให้ผู้เข้าร่วมได้ทดลองใช้งานเครื่องมืออย่างลึกซึ้งยิ่งขึ้น";

$images = $data['images'] ?? [];
$proposal_images = $data['proposal_images'] ?? [];

$project_doc_pdf = $report['project_document_pdf'] ?? null;
$has_project_doc = !empty($project_doc_pdf) && file_exists('../../' . $project_doc_pdf);
$has_proposal_images = !empty($proposal_images);

$budget_alloc = (float)($report['budget_allocated'] ?? 0.00);
$budget_spent = (float)($report['budget_spent'] ?? 0.00);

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

// File header for Word export
$clean_title = preg_replace('/[^\p{L}\p{M}\p{N}\-_]+/u', '_', $activity['title'] ?? 'โครงการ');
$clean_title = trim(preg_replace('/_+/', '_', $clean_title), '_');
$filename = "รายงานผลตามแผนปฏิบัติการ_" . $clean_title . "_" . $fiscal_year . ".doc";
$fallback_filename = "report_" . $activity_id . "_" . $fiscal_year . ".doc";
$encoded_filename = rawurlencode($filename);

header("Content-Type: application/vnd.ms-word; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"{$fallback_filename}\"; filename*=UTF-8''{$encoded_filename}");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
?>
<html xmlns:o='urn:schemas-microsoft-com:office:office' xmlns:w='urn:schemas-microsoft-com:office:word' xmlns='http://www.w3.org/TR/REC-html40'>
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8">
    <title>รายงานผลโครงการ</title>
    <!--[if gte mso 9]>
    <xml>
    <w:WordDocument>
    <w:View>Print</w:View>
    <w:Zoom>100</w:Zoom>
    <w:DoNotOptimizeForBrowser/>
    </w:WordDocument>
    </xml>
    <![endif]-->
    <style>
        @page Section1 {
            size: 595.3pt 841.9pt; /* A4 */
            margin: 70.85pt 56.7pt 56.7pt 85.05pt; /* Top: 2.5cm, Right: 2.0cm, Bottom: 2.0cm, Left: 3.0cm */
            mso-header-margin: 35.4pt;
            mso-footer-margin: 35.4pt;
            mso-paper-source: 0;
        }
        div.Section1 { page: Section1; }
        body, p, span, div, table, tr, td, th { 
            font-family: 'TH SarabunPSK', 'TH Sarabun PSK', 'TH Sarabun New', 'Angsana New', sans-serif; 
            mso-ascii-font-family: 'TH SarabunPSK';
            mso-hansi-font-family: 'TH SarabunPSK';
            mso-bidi-font-family: 'TH SarabunPSK';
        }
        body { 
            font-size: 16pt; 
            line-height: 1.2; 
            color: #000000; 
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .font-bold { font-weight: bold; }
        .indent { text-indent: 1.5cm; text-align: justify; margin-top: 6pt; margin-bottom: 0; line-height: 1.2; }
        table { width: 100%; border-collapse: collapse; margin-top: 6pt; margin-bottom: 8pt; }
        table, th, td { border: 1px solid #000; padding: 5px 8px; font-size: 15pt; line-height: 1.2; }
        th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
        .page-break { page-break-before: always; }
        .no-border, .no-border td { border: none !important; }
        table.formal-table { border: none; margin-top: 6pt; margin-bottom: 8pt; }
        table.formal-table th { border-top: 3px double #000; border-bottom: 1px solid #000; border-left: none; border-right: none; background: transparent; padding: 6px 8px; }
        table.formal-table td { border: none; padding: 4px 8px; }
        table.formal-table tr.total-row td { border-top: 1px solid #000; border-bottom: 3px double #000; font-weight: bold; }
        .space-enter-4 { margin-top: 64pt; }
    </style>
</head>
<body>
<div class="Section1">

    <!-- ================= หน้าปก ================= -->
    <div class="text-center" style="margin-top: 40px;">
        <p class="font-bold" style="font-size: 22pt; line-height: 1.25;">
            รายงานผลการดำเนินโครงการตามแผนปฏิบัติการ<br>
            ประจำปีงบประมาณ พ.ศ. <?= thNum($fiscal_year) ?>
        </p>

        <p class="font-bold" style="font-size: 20pt; margin-top: 50px; margin-bottom: 60px; line-height: 1.25;">
            <?= htmlspecialchars($activity['title']) ?>
        </p>

        <div style="margin-top: 80px;">
            <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; text-align: center;">
                <tr>
                    <td style="width: 50%; border: 1px solid #000; padding: 12px 10px; vertical-align: top; text-align: center; line-height: 1.2;">
                        <p style="text-align: left; font-weight: bold; margin: 0 0 10pt 0;">ลงชื่อผู้รับผิดชอบกิจกรรม</p>
                        <?php 
                        $resp_sig_uri = !empty($resp_sig) ? imageToBase64DataUri('../../' . ltrim($resp_sig, '/')) : '';
                        if (!empty($resp_sig_uri)): 
                        ?>
                            <div style="height: 50px; margin: 4pt 0 -8pt 0;">
                                <img src="<?= $resp_sig_uri ?>" style="max-height: 50px; max-width: 150px;">
                            </div>
                            <p style="margin: 0;">...................................................................</p>
                        <?php else: ?>
                            <p style="margin: 30pt 0 0 0;">...................................................................</p>
                        <?php endif; ?>
                        <p style="margin: 4pt 0 0 0;">(<?= htmlspecialchars($resp_person ?: 'อาจารย์กฤษณะ สมควร') ?>)</p>
                        <p style="margin: 2pt 0 0 0;">ตำแหน่ง <?= htmlspecialchars($resp_pos ?: 'รองคณบดี') ?></p>
                        <p style="margin: 2pt 0 0 0;"><?= htmlspecialchars($faculty_name) ?></p>
                    </td>
                    <td style="width: 50%; border: 1px solid #000; padding: 12px 10px; vertical-align: top; text-align: center; line-height: 1.2;">
                        <p style="text-align: left; font-weight: bold; margin: 0 0 10pt 0;">ลงชื่อหัวหน้าหน่วยงาน</p>
                        <?php 
                        $dean_sig_uri = !empty($dean_sig) ? imageToBase64DataUri('../../' . ltrim($dean_sig, '/')) : '';
                        if (!empty($dean_sig_uri)): 
                        ?>
                            <div style="height: 50px; margin: 4pt 0 -8pt 0;">
                                <img src="<?= $dean_sig_uri ?>" style="max-height: 50px; max-width: 150px;">
                            </div>
                            <p style="margin: 0;">...................................................................</p>
                        <?php else: ?>
                            <p style="margin: 30pt 0 0 0;">...................................................................</p>
                        <?php endif; ?>
                        <p style="margin: 4pt 0 0 0;">(<?= htmlspecialchars($dean_name) ?>)</p>
                        <p style="margin: 2pt 0 0 0;">ตำแหน่ง <?= htmlspecialchars($dean_pos) ?></p>
                        <p style="margin: 2pt 0 0 0;"><?= htmlspecialchars($faculty_name) ?></p>
                    </td>
                </tr>
            </table>
        </div>
    </div>

    <!-- ================= คำนำ ================= -->
    <div class="page-break"></div>
    <p class="text-center font-bold" style="font-size: 20pt; margin-bottom: 24pt;">คำนำ</p>
    
    <p class="indent">
        รายงานผลการดำเนินงานฉบับนี้ จัดทำขึ้นเพื่อสรุปผลและประเมินสัมฤทธิผลของ <?= htmlspecialchars($activity['title']) ?> ที่จัดขึ้นเมื่อวันที่ <?= formatThaiDate($activity['date'], true) ?> โดยรวบรวมข้อมูลสำคัญ ได้แก่ วัตถุประสงค์ ผลการดำเนินงาน และการวิเคราะห์ความพึงพอใจของผู้เข้าร่วม ทั้งนี้ <?= htmlspecialchars($faculty_name) ?> หวังเป็นอย่างยิ่งว่า รายงานฉบับนี้จะเป็นประโยชน์ต่อการนำข้อมูลไปใช้เป็นแนวทางในการวางแผนและพัฒนาการจัดกิจกรรมในครั้งต่อไปให้มีประสิทธิภาพยิ่งขึ้น ขอขอบคุณทุกฝ่ายที่มีส่วนสนับสนุนให้การดำเนินกิจกรรมสำเร็จลุล่วงด้วยดี
    </p>

    <!-- ระยะห่างคำลงท้ายและชื่อสกุล 4 Enter (64pt) -->
    <div class="text-right space-enter-4" style="margin-right: 1.0cm; line-height: 1.35;">
        <p style="margin: 0; font-size: 16pt;">คณะเทคโนโลยีดิจิทัล</p>
        <p style="margin: 4pt 0 0 0; font-size: 16pt;"><?= formatThaiDate($activity['date'], true) ?></p>
    </div>

    <!-- ================= สารบัญ ================= -->
    <div class="page-break"></div>
    <p class="text-center font-bold" style="font-size: 20pt; margin-bottom: 25px;">สารบัญ</p>
    
    <table class="no-border" style="width: 100%; font-size: 16pt;">
        <tr><td class="font-bold">เรื่อง</td><td class="text-right font-bold" style="width: 80px;">หน้า</td></tr>
        <tr><td>1. ส่วนที่ 1 &nbsp;&nbsp;&nbsp;&nbsp; ข้อมูลโครงการ</td><td class="text-right">4</td></tr>
        <tr><td>2. ส่วนที่ 2 &nbsp;&nbsp;&nbsp;&nbsp; ผลการดำเนินงาน</td><td class="text-right">12</td></tr>
        <tr><td>3. ภาคผนวก</td><td class="text-right">16</td></tr>
        <tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;3.1 ผลการประเมินแบบสำรวจ</td><td class="text-right"></td></tr>
        <tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;3.2 รูปภาพ</td><td class="text-right"></td></tr>
        <tr><td>&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;3.3 ตัวอย่างแบบสอบถาม</td><td class="text-right"></td></tr>
    </table>

    <!-- ================= ส่วนที่ 1 ข้อมูลโครงการ (สำเนาโครงการที่ได้รับการอนุมัติ) ================= -->
    <div class="page-break"></div>
    <div class="text-center font-bold" style="font-size: 18pt;">
        ส่วนที่ 1: ข้อมูลโครงการ (สำเนาโครงการที่ได้รับการอนุมัติ)<br>
        โครงการตามแผนปฏิบัติการ ประจำปีงบประมาณ พ.ศ. <?= thNum($fiscal_year) ?><br>
        <?= htmlspecialchars($activity['title']) ?><br>
        ********************************************
    </div>

    <?php if (!empty($proposal_images)): ?>
        <?php 
            $firstDataUri = imageToBase64DataUri($proposal_images[0]);
            if ($firstDataUri):
        ?>
            <div class="text-center" style="margin-top: 10px; margin-bottom: 10px;">
                <p class="font-bold" style="font-size: 14pt; margin-bottom: 8px;">สำเนาโครงการที่ได้รับอนุมัติ (หน้าที่ 1)</p>
                <img src="<?= $firstDataUri ?>" style="max-width: 100%; max-height: 750px; border: 1px solid #000;">
            </div>
        <?php endif; ?>

        <?php if (count($proposal_images) > 1): ?>
            <?php for ($pIdx = 1; $pIdx < count($proposal_images); $pIdx++): 
                $pDataUri = imageToBase64DataUri($proposal_images[$pIdx]);
                if ($pDataUri):
            ?>
                <div class="page-break"></div>
                <div class="text-center" style="margin-top: 10px; margin-bottom: 10px;">
                    <p class="font-bold" style="font-size: 14pt; margin-bottom: 8px;">สำเนาโครงการที่ได้รับอนุมัติ (หน้าที่ <?= thNum($pIdx + 1) ?>)</p>
                    <img src="<?= $pDataUri ?>" style="max-width: 100%; max-height: 800px; border: 1px solid #000;">
                </div>
            <?php endif; endfor; ?>
        <?php endif; ?>
    <?php elseif ($has_project_doc): ?>
        <p class="indent" style="margin-top: 15px;">ตามระเบียบงานสารบรรณและมาตรฐานการจัดทำเล่มรายงานผลการดำเนินโครงการตามแผนปฏิบัติการ <?= htmlspecialchars($faculty_name) ?> ได้แนบ <strong>"สำเนาโครงการฉบับที่ได้รับอนุมัติแล้ว"</strong> (ประกอบด้วยบันทึกข้อความขออนุมัติโครงการ แบบเสนอโครงการ และประมาณการค่าใช้จ่ายที่ผ่านการลงนามอนุมัติ) ไว้เป็นส่วนที่ 1 ของเล่มรายงานฉบับนี้</p>
        <p class="font-bold" style="margin-top: 15px;">สาระสำคัญของโครงการโดยสรุป</p>
        <p class="indent"><strong>วัตถุประสงค์โครงการ:</strong> <?= nl2br(htmlspecialchars($objectives)) ?></p>
        <p class="indent"><strong>แผนการดำเนินงานโดยสรุป:</strong> <?= nl2br(htmlspecialchars($steps)) ?></p>
    <?php else: ?>
        <p class="font-bold" style="margin-top: 20px;">1. แผนการดำเนินงาน / ขั้นตอนการดำเนินงาน</p>
        <p class="indent">ตามที่ <?= htmlspecialchars($faculty_name) ?> ได้กำหนดจัด <?= htmlspecialchars($activity['title']) ?> ในวันที่ <?= formatThaiDate($activity['date'], true) ?> ณ <?= htmlspecialchars($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') ?> โดยมีวัตถุประสงค์เพื่อ <?= nl2br(htmlspecialchars($objectives)) ?></p>
        <div style="margin-left: 1.5cm; line-height: 1.8; margin-top: 10px;">
            <p>1. ประชุมวางแผนและขออนุมัติโครงการตามแผนปฏิบัติการ</p>
            <p>2. จัดเตรียมสถานที่ อุปกรณ์ และระบบลงทะเบียนดิจิทัล</p>
            <p>3. ดำเนินการจัดกิจกรรมและเปิดระบบเช็คชื่อด้วย QR Code</p>
            <p>4. ประเมินความพึงพอใจของผู้เข้าร่วมโครงการผ่านระบบออนไลน์</p>
            <p>5. สรุปและรายงานผลการดำเนินโครงการ</p>
        </div>
    <?php endif; ?>

    <!-- ================= ส่วนที่ 2 ผลการดำเนินงาน ================= -->
    <div class="page-break"></div>
    <div class="text-center font-bold" style="font-size: 18pt;">
        ส่วนที่ 2: ผลการดำเนินงาน<br>
        โครงการตามแผนปฏิบัติการ ประจำปีงบประมาณ พ.ศ. <?= thNum($fiscal_year) ?><br>
        <?= htmlspecialchars($activity['title']) ?><br>
        ********************************************
    </div>

    <p class="font-bold" style="margin-top: 20px; font-size: 16pt;">1. แผนการดำเนินงาน / ขั้นตอนการดำเนินงาน</p>
    <p class="indent" style="line-height: 1.6; text-align: justify;">
        ตามที่ <?= htmlspecialchars($faculty_name) ?> ได้ดำเนินโครงการ/กิจกรรม <strong><?= htmlspecialchars($activity['title']) ?></strong> เมื่อวันที่ <?= formatThaiDate($activity['date'], true) ?> ณ <?= htmlspecialchars($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') ?> โดยมีกลุ่มเป้าหมายเป็นนักศึกษาคณะเทคโนโลยีดิจิทัล จำนวน <?= thNum($target_att) ?> คน ซึ่งการจัดกิจกรรมในครั้งนี้มีวัตถุประสงค์สำคัญเพื่อ<?= formatObjectivesProse($objectives) ?> ทั้งนี้ เพื่อมุ่งเน้นการส่งเสริมและพัฒนาศักยภาพของผู้เข้าร่วมโครงการให้มีความรู้ ความเข้าใจ ตลอดจนทักษะที่จำเป็นและสามารถนำองค์ความรู้ไปประยุกต์ใช้ในการเรียนและการประกอบวิชาชีพได้อย่างมีประสิทธิภาพ และเพื่อให้การขับเคลื่อนโครงการบรรลุผลสำเร็จตามวัตถุประสงค์ที่กำหนดไว้อย่างเป็นรูปธรรม คณะผู้รับผิดชอบโครงการได้ประยุกต์ใช้วงจรการบริหารงานคุณภาพ (PDCA) ในการดำเนินงานอย่างเป็นระบบ โดยใน <strong>ขั้นเตรียมการและวางแผน (Plan)</strong> ได้จัดประชุมคณะทำงานเพื่อร่วมกันกำหนดรูปแบบกิจกรรม วางแผนการดำเนินงาน และจัดเตรียมความพร้อมด้านสถานที่ สื่ออุปกรณ์ ตลอดจนประสานงานวิทยากรและกลุ่มเป้าหมายให้สอดคล้องกับวัตถุประสงค์โครงการ ต่อมาใน <strong>ขั้นดำเนินการ (Do)</strong> ได้ดำเนินการจัดกิจกรรมตามกำหนดการและแผนงานที่วางไว้ โดยมุ่งเน้นการมีส่วนร่วมและการฝึกปฏิบัติจริง พร้อมทั้งมีการติดตามและสนับสนุนการเรียนรู้อย่างใกล้ชิด สำหรับ <strong>ขั้นการตรวจสอบและประเมินผล (Check)</strong> ได้ดำเนินการสำรวจและประเมินผลความพึงพอใจตลอดจนผลสัมฤทธิ์ของผู้เข้าร่วมโครงการผ่านระบบประเมินออนไลน์ และใน <strong>ขั้นสรุปผลและปรับปรุงพัฒนา (Act)</strong> คณะทำงานได้นำข้อมูล ผลการประเมิน ตลอดจนข้อเสนอแนะที่ได้รับมาวิเคราะห์สังเคราะห์เพื่อจัดทำรายงานสรุปผลการดำเนินงาน และนำองค์ความรู้ที่ได้ไปใช้เป็นแนวทางในการพัฒนาปรับปรุงการดำเนินงานในครั้งต่อไปให้มีคุณภาพยิ่งขึ้น
    </p>

    <!-- ================= ส่วนที่ 2: 2. ตารางเปรียบเทียบ KPI, 5. งบประมาณ, 6. ผลลัพธ์ ================= -->
    <div class="page-break"></div>
    <p class="font-bold" style="margin-top: 10px;">2. ผลการดำเนินงานเปรียบเทียบกับเป้าหมายที่ระบุไว้ในโครงการ</p>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 30%;">วัตถุประสงค์</th>
                <th rowspan="2" style="width: 25%;">ตัวชี้วัด</th>
                <th colspan="2" style="width: 25%;">ค่าเป้าหมาย</th>
                <th rowspan="2" style="width: 20%;">การบรรลุ<br>เป้าหมาย</th>
            </tr>
            <tr>
                <th style="width: 12.5%;">แผน</th>
                <th style="width: 12.5%;">ผล</th>
            </tr>
        </thead>
        <tbody>
            <?php
            $tableObjList = getProjectObjectivesList($objectives);
            $tableObjCount = count($tableObjList);
            ?>
            <tr>
                <?php if ($tableObjCount === 1): ?>
                    <td rowspan="3">1. <?= htmlspecialchars($tableObjList[0]) ?></td>
                <?php else: ?>
                    <td rowspan="1">1. <?= htmlspecialchars($tableObjList[0]) ?></td>
                <?php endif; ?>
                <td>1. จำนวนนักศึกษาที่เข้าร่วมกิจกรรม</td>
                <td class="text-center"><?= thNum($target_att) ?> คน</td>
                <td class="text-center font-bold"><?= thNum($actual_att) ?> คน</td>
                <td class="text-center"><?= $att_status == 'achieved' ? '( / ) บรรลุ<br>( &nbsp; ) ไม่บรรลุ' : '( &nbsp; ) บรรลุ<br>( / ) ไม่บรรลุ' ?></td>
            </tr>
            <tr>
                <?php if ($tableObjCount === 2): ?>
                    <td rowspan="2">2. <?= htmlspecialchars($tableObjList[1]) ?></td>
                <?php elseif ($tableObjCount >= 3): ?>
                    <td rowspan="1">2. <?= htmlspecialchars($tableObjList[1]) ?></td>
                <?php endif; ?>
                <td>2. ระดับความพึงพอใจในการจัดกิจกรรม</td>
                <td class="text-center">ไม่น้อยกว่า<br><?= thNum(number_format($target_score, 2)) ?></td>
                <td class="text-center font-bold"><?= thNum(number_format($actual_score, 2)) ?></td>
                <td class="text-center"><?= $score_status == 'achieved' ? '( / ) บรรลุ<br>( &nbsp; ) ไม่บรรลุ' : '( &nbsp; ) บรรลุ<br>( / ) ไม่บรรลุ' ?></td>
            </tr>
            <tr>
                <?php if ($tableObjCount >= 3): ?>
                    <td rowspan="1">
                        <?php for ($oi = 2; $oi < $tableObjCount; $oi++): ?>
                            <?= thNum($oi + 1) ?>. <?= htmlspecialchars($tableObjList[$oi]) ?><?= ($oi < $tableObjCount - 1) ? '<br>' : '' ?>
                        <?php endfor; ?>
                    </td>
                <?php endif; ?>
                <td>3. ร้อยละของผู้เข้าร่วมโครงการที่ได้รับความรู้ความเข้าใจ</td>
                <td class="text-center">ไม่ต่ำกว่า<br><?= thNum($target_sat) ?>%</td>
                <td class="text-center font-bold"><?= thNum($actual_sat) ?>%</td>
                <td class="text-center"><?= $sat_status == 'achieved' ? '( / ) บรรลุ<br>( &nbsp; ) ไม่บรรลุ' : '( &nbsp; ) บรรลุ<br>( / ) ไม่บรรลุ' ?></td>
            </tr>
        </tbody>
    </table>

    <p class="font-bold" style="margin-top: 20px;">5. ผลการใช้จ่ายงบประมาณ</p>
    <table>
        <thead>
            <tr>
                <th>งบประมาณตามแผนปฏิบัติการที่ได้รับอนุมัติ</th>
                <th>ผลการใช้จ่ายจริง หลังจากดำเนินโครงการ</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td class="text-center font-bold"><?= thNum(number_format($budget_alloc)) ?> บาท</td>
                <td class="text-center font-bold"><?= thNum(number_format($budget_spent)) ?> บาท</td>
            </tr>
        </tbody>
    </table>

    <!-- ================= 6. ผลลัพธ์, 7. ปัญหา, 8. ข้อเสนอแนะ ================= -->
    <div class="page-break"></div>
    <p class="font-bold" style="margin-top: 10px;">6. ผลลัพธ์ที่ได้จากการดำเนินโครงการ</p>
    <table>
        <thead>
            <tr>
                <th style="width: 50%;">ผลผลิต (Output) ตามโครงการ</th>
                <th style="width: 50%;">ผลผลิต (Output) ที่ได้รับจริงจากการดำเนินงาน</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1. <?= nl2br(htmlspecialchars(thNum($output_target))) ?></td>
                <td>1. <?= nl2br(htmlspecialchars(thNum($output_actual))) ?></td>
            </tr>
        </tbody>
        <thead>
            <tr>
                <th style="width: 50%;">ผลกระทบที่เกิดประโยชน์และสร้างคุณค่า (Impact)<br>ตามแผนปฏิบัติการ</th>
                <th style="width: 50%;">ผลกระทบที่เกิดประโยชน์และสร้างคุณค่า (Impact)<br>ที่ได้รับจริงจากการดำเนินงาน</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1. <?= nl2br(htmlspecialchars(thNum($impact_target))) ?></td>
                <td>1. <?= nl2br(htmlspecialchars(thNum($impact_actual))) ?></td>
            </tr>
        </tbody>
    </table>

    <p class="font-bold" style="margin-top: 20px; margin-bottom: 6px;">7. ปัญหาอุปสรรค</p>
    <p class="indent"><?= nl2br(htmlspecialchars($problems ?: '-')) ?></p>

    <p class="font-bold" style="margin-top: 20px; margin-bottom: 6px;">8. แนวทางการพัฒนา / ข้อเสนอแนะ</p>
    <p class="indent"><?= nl2br(htmlspecialchars($suggestions ?: '-')) ?></p>

    <div style="margin-top: 40px;">
        <table style="width: 100%; border-collapse: collapse; border: 1px solid #000; text-align: center;">
            <tr>
                <td style="width: 50%; border: 1px solid #000; padding: 12px 10px; vertical-align: top; text-align: center; line-height: 1.2;">
                    <p style="text-align: left; font-weight: bold; margin: 0 0 10pt 0;">ลงชื่อผู้รับผิดชอบกิจกรรม</p>
                    <?php if (!empty($resp_sig_uri)): ?>
                        <div style="height: 50px; margin: 4pt 0 -8pt 0;">
                            <img src="<?= $resp_sig_uri ?>" style="max-height: 50px; max-width: 150px;">
                        </div>
                        <p style="margin: 0;">...................................................................</p>
                    <?php else: ?>
                        <p style="margin: 30pt 0 0 0;">...................................................................</p>
                    <?php endif; ?>
                    <p style="margin: 4pt 0 0 0;">(<?= htmlspecialchars($resp_person ?: 'อาจารย์กฤษณะ สมควร') ?>)</p>
                    <p style="margin: 2pt 0 0 0;">ตำแหน่ง <?= htmlspecialchars($resp_pos ?: 'รองคณบดี') ?></p>
                    <p style="margin: 2pt 0 0 0;"><?= htmlspecialchars($faculty_name) ?></p>
                </td>
                <td style="width: 50%; border: 1px solid #000; padding: 12px 10px; vertical-align: top; text-align: center; line-height: 1.2;">
                    <p style="text-align: left; font-weight: bold; margin: 0 0 10pt 0;">ลงชื่อหัวหน้าหน่วยงาน</p>
                    <?php if (!empty($dean_sig_uri)): ?>
                        <div style="height: 50px; margin: 4pt 0 -8pt 0;">
                            <img src="<?= $dean_sig_uri ?>" style="max-height: 50px; max-width: 150px;">
                        </div>
                        <p style="margin: 0;">...................................................................</p>
                    <?php else: ?>
                        <p style="margin: 30pt 0 0 0;">...................................................................</p>
                    <?php endif; ?>
                    <p style="margin: 4pt 0 0 0;">(<?= htmlspecialchars($dean_name) ?>)</p>
                    <p style="margin: 2pt 0 0 0;">ตำแหน่ง <?= htmlspecialchars($dean_pos) ?></p>
                    <p style="margin: 2pt 0 0 0;"><?= htmlspecialchars($faculty_name) ?></p>
                </td>
            </tr>
        </table>
    </div>

    <!-- ================= หน้าคั่น ภาคผนวก ================= -->
    <div class="page-break"></div>
    <div style="margin-top: 250px; text-align: center;">
        <table style="width: 450px; margin: 0 auto; border: 3px double #000; padding: 25px; text-align: center;">
            <tr>
                <td style="border: none;">
                    <p class="font-bold" style="font-size: 26pt;">ภาคผนวก</p>
                </td>
            </tr>
        </table>
    </div>

    <!-- ================= ภาคผนวก ตอนที่ 1 ================= -->
    <div class="page-break"></div>
    <div class="text-center font-bold" style="font-size: 16pt; margin-bottom: 20px;">
        ผลการประเมินความพึงพอใจผู้เข้าร่วม<br>
        <?= htmlspecialchars($activity['title']) ?>
    </div>

    <p class="font-bold" style="font-size: 16pt; margin-bottom: 10px;">ตอนที่ 1 สถานภาพทั่วไป</p>

    <table class="no-border" style="width: 100%; margin-bottom: 15px;">
        <tr>
            <td style="width: 25%; font-weight: bold;">กลุ่มเป้าหมาย</td>
            <td>นักศึกษา<?= htmlspecialchars($faculty_name) ?> &nbsp;&nbsp;&nbsp;&nbsp; จำนวน <?= thNum($stats['sample_size']) ?> คน</td>
        </tr>
    </table>

    <p class="font-bold" style="font-size: 16pt; margin-top: 15px; margin-bottom: 4px;">เกณฑ์ในการแปลความหมายของค่าคะแนนเฉลี่ย</p>
    <p style="margin-left: 20px; margin-bottom: 8px;">ทั้งนี้ในการวิเคราะห์ข้อมูล แบ่งออกเป็น 5 ระดับ คือ</p>

    <table class="no-border" style="width: 85%; margin-left: 30px; margin-bottom: 15px;">
        <tr>
            <td style="font-weight: bold; width: 45%;">คะแนน</td>
            <td style="font-weight: bold; width: 55%;">ระดับความคิดเห็น</td>
        </tr>
        <tr>
            <td>ค่าเฉลี่ยระหว่าง 4.51-5.00</td>
            <td>หมายถึงมีความพึงพอใจมากที่สุด</td>
        </tr>
        <tr>
            <td>ค่าเฉลี่ยระหว่าง 3.51-4.50</td>
            <td>หมายถึงมีความพึงพอใจมาก</td>
        </tr>
        <tr>
            <td>ค่าเฉลี่ยระหว่าง 2.51-3.50</td>
            <td>หมายถึงมีความพึงพอใจปานกลาง</td>
        </tr>
        <tr>
            <td>ค่าเฉลี่ยระหว่าง 1.51-2.50</td>
            <td>หมายถึงมีความพึงพอใจน้อย</td>
        </tr>
        <tr>
            <td>ค่าเฉลี่ยระหว่าง 1.00-1.50</td>
            <td>หมายถึงมีความพึงพอใจน้อยที่สุด</td>
        </tr>
    </table>

    <p class="font-bold" style="font-size: 15pt; margin-top: 15px; margin-bottom: 6px;">ตารางที่ 1 จำนวนและร้อยละของผู้ตอบแบบสอบถาม จำแนกตามลักษณะเพศ</p>
    <table class="formal-table">
        <thead>
            <tr>
                <th style="width: 50%; text-align: left;">ลักษณะเพศ</th>
                <th style="width: 25%; text-align: center;">จำนวน</th>
                <th style="width: 25%; text-align: center;">ร้อยละ</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>1. หญิง</td>
                <td class="text-center"><?= thNum($stats['female_count']) ?></td>
                <td class="text-center"><?= thNum($stats['female_percent']) ?></td>
            </tr>
            <tr>
                <td>2. ชาย</td>
                <td class="text-center"><?= thNum($stats['male_count']) ?></td>
                <td class="text-center"><?= thNum($stats['male_percent']) ?></td>
            </tr>
            <tr class="total-row">
                <td class="text-center">รวม</td>
                <td class="text-center"><?= thNum($stats['sample_size']) ?></td>
                <td class="text-center">100</td>
            </tr>
        </tbody>
    </table>

    <?php
    if ($stats['male_count'] > $stats['female_count']) {
        $genderSummaryWord = 'ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศชาย จำนวน ' . thNum($stats['male_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['male_percent']) . ' และเพศหญิง จำนวน ' . thNum($stats['female_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['female_percent']);
    } elseif ($stats['female_count'] > $stats['male_count']) {
        $genderSummaryWord = 'ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศหญิง จำนวน ' . thNum($stats['female_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['female_percent']) . ' และเพศชาย จำนวน ' . thNum($stats['male_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['male_percent']);
    } else {
        $genderSummaryWord = 'ผู้ตอบแบบสอบถามเป็นเพศชาย จำนวน ' . thNum($stats['male_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['male_percent']) . ' และเพศหญิง จำนวน ' . thNum($stats['female_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['female_percent']) . ' ในสัดส่วนที่เท่ากัน';
    }
    ?>
    <p class="indent" style="margin-top: 15px;">จากตารางที่ 1 พบว่า <span style="white-space: nowrap;"><?= $genderSummaryWord ?></span></p>

    <!-- ================= ภาคผนวก ตอนที่ 2 & 3 ================= -->
    <?php
    $sortedQs = $stats['questions'] ?? [];
    usort($sortedQs, function($a, $b) {
        return ($b['mean_val'] ?? (float)$b['mean']) <=> ($a['mean_val'] ?? (float)$a['mean']);
    });
    $topQ1 = $sortedQs[0] ?? null;
    $topQ2 = $sortedQs[1] ?? null;
    $topQ3 = $sortedQs[2] ?? null;
    ?>
    <p class="doc-heading" style="margin-top: 16pt; margin-bottom: 8pt;">ตอนที่ 2 ความพึงพอใจในการจัดกิจกรรม</p>
    <p class="font-bold">
        ตารางที่ 2 แสดงค่าเฉลี่ย และค่าเบี่ยงเบนมาตรฐาน ความพึงพอใจในการจัดกิจกรรม
    </p>

    <table class="doc-table" style="font-size: 14pt; width: 100%; border-collapse: collapse;">
        <thead>
            <tr style="background-color: #ffffff;">
                <th rowspan="2" colspan="2" style="width: 54%; text-align: center; font-weight: bold; vertical-align: middle; background-color: #ffffff;">ความพึงพอใจในการจัดกิจกรรม</th>
                <th colspan="3" style="width: 46%; text-align: center; font-weight: bold; background-color: #ffffff;">ลำดับการประเมิน</th>
            </tr>
            <tr style="background-color: #ffffff;">
                <th style="width: 15%; text-align: center; font-weight: bold; background-color: #ffffff;">ค่าเฉลี่ย</th>
                <th style="width: 15%; text-align: center; font-weight: bold; background-color: #ffffff;">S.D.</th>
                <th style="width: 16%; text-align: center; font-weight: bold; background-color: #ffffff;">ระดับความคิดเห็น</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stats['questions'] as $qIdx => $q): 
                $cleanQText = preg_replace('/^\s*(?:[0-9]+|[๐-๙]+)(?:\.(?:[0-9]+|[๐-๙]+))*[\.\)]?\s*/u', '', $q['question_text']);
                $orderNo = thNum($qIdx + 1) . '.';
            ?>
                <tr style="background-color: #ffffff;">
                    <td align="center" style="width: 7%; vertical-align: middle;"><?= $orderNo ?></td>
                    <td style="padding-left: 8pt; width: 47%; vertical-align: middle;"><?= htmlspecialchars($cleanQText) ?></td>
                    <td align="center" style="width: 15%; vertical-align: middle;"><?= thNum($q['mean']) ?></td>
                    <td align="center" style="width: 15%; vertical-align: middle;"><?= thNum($q['sd']) ?></td>
                    <td align="center" style="width: 16%; vertical-align: middle;"><?= $q['level'] ?></td>
                </tr>
            <?php endforeach; ?>

            <tr style="background-color: #ffffff;">
                <td colspan="2" align="center" style="font-weight: bold; vertical-align: middle;"><b>ภาพรวม</b></td>
                <td align="center" style="font-weight: bold; vertical-align: middle;"><b><?= thNum($stats['overall_mean']) ?></b></td>
                <td align="center" style="font-weight: bold; vertical-align: middle;"><b><?= thNum($stats['overall_sd']) ?></b></td>
                <td align="center" style="font-weight: bold; vertical-align: middle;"><b><?= $stats['overall_level'] ?></b></td>
            </tr>
        </tbody>
    </table>

    <p class="indent" style="margin-top: 10pt; margin-bottom: 15px;">
        จากตารางที่ 2 แสดงว่าผลการประเมินโครงการหลังการดำเนินโครงการโดยรวมอยู่ในระดับ<?= $stats['overall_level'] ?> มีค่าเฉลี่ย <?= thNum($stats['overall_mean']) ?><?php if ($topQ1): ?> และเมื่อพิจารณาเป็นรายข้อ พบว่า ข้อที่มีผลการประเมินสูงกว่าข้ออื่นอันดับที่ 1 คือ <?= htmlspecialchars(preg_replace('/^\s*(?:[0-9]+|[๐-๙]+)(?:\.(?:[0-9]+|[๐-๙]+))*[\.\)]?\s*/u', '', $topQ1['question_text'])) ?> (ค่าเฉลี่ย <?= thNum($topQ1['mean']) ?>)<?php if ($topQ2): ?> รองลงมาอันดับที่ 2 คือ <?= htmlspecialchars(preg_replace('/^\s*(?:[0-9]+|[๐-๙]+)(?:\.(?:[0-9]+|[๐-๙]+))*[\.\)]?\s*/u', '', $topQ2['question_text'])) ?> (ค่าเฉลี่ย <?= thNum($topQ2['mean']) ?>)<?php endif; ?><?php if ($topQ3): ?> และอันดับที่ 3 คือ <?= htmlspecialchars(preg_replace('/^\s*(?:[0-9]+|[๐-๙]+)(?:\.(?:[0-9]+|[๐-๙]+))*[\.\)]?\s*/u', '', $topQ3['question_text'])) ?> (ค่าเฉลี่ย <?= thNum($topQ3['mean']) ?>)<?php endif; ?><?php endif; ?>
    </p>

    <p class="indent font-bold">สรุปภาพรวมทั้งหมด ความพึงพอใจของการจัดกิจกรรมครั้งนี้ในระดับ<?= $stats['overall_level'] ?> โดยมีค่าเฉลี่ยเท่ากับ <?= thNum($stats['overall_mean']) ?></p>

    <?php 
    $raw_suggestions = trim($report['suggestions_part3'] ?? '');
    $valid_suggs = [];
    
    if (!empty($raw_suggestions)) {
        $sugg_lines = explode("\n", $raw_suggestions);
        foreach ($sugg_lines as $s) {
            $s = trim(preg_replace('/^\d+\.\s*/', '', $s));
            if ($s !== '') {
                $valid_suggs[] = $s;
            }
        }
    }
    ?>

    <?php if (!empty($valid_suggs)): ?>
        <div class="page-break"></div>
    <?php endif; ?>

    <p class="font-bold" style="margin-top: <?= empty($valid_suggs) ? '14px' : '0' ?>;">ตอนที่ 3 ข้อเสนอแนะ (ภาคผนวก)</p>
    <?php if (empty($valid_suggs)): ?>
        <p class="indent" style="margin-top: 6px; line-height: 1.6; text-align: justify; color: #475569;">
            - ไม่มีผู้แสดงความคิดเห็นเพิ่มเติมในส่วนนี้ หรือยังไม่มีการสรุปข้อมูล -
        </p>
    <?php else: ?>
        <?php foreach ($valid_suggs as $index => $sug_text): ?>
            <p style="margin-top: 4px; margin-bottom: 4px; line-height: 1.6; text-align: justify; padding-left: 2.5cm; text-indent: -0.5cm;">
                <?= ($index + 1) ?>. <?= nl2br(htmlspecialchars($sug_text)) ?>
            </p>
        <?php endforeach; ?>
    <?php endif; ?>

    <!-- ================= 3.2 ภาพถ่ายกิจกรรม ================= -->
    <?php 
    $image_chunks = !empty($images) ? array_chunk($images, 4) : [[]];
    foreach ($image_chunks as $cIdx => $chunk):
    ?>
    <div class="page-break"></div>
    <p class="text-center font-bold" style="font-size: 18pt; margin-bottom: 20px;">
        ภาพประกอบการ<?= htmlspecialchars($activity['title']) ?><br>
        วันที่ <?= formatThaiDate($activity['date'], true) ?>
        <?= count($image_chunks) > 1 ? '<span style="font-size: 14pt; font-weight: normal;"><br>(ชุดที่ ' . thNum($cIdx + 1) . ')</span>' : '' ?>
    </p>
    
    <?php if (!empty($chunk)): ?>
        <table class="no-border" style="width: 100%; border: none; margin-top: 10px;">
            <tr>
                <?php 
                $imgCount = 0;
                foreach ($chunk as $idx => $imgSrc): 
                    $dataUri = imageToBase64DataUri($imgSrc);
                    $src = !empty($dataUri) ? $dataUri : (strpos($imgSrc, 'http') === 0 ? $imgSrc : '../../' . ltrim($imgSrc, '/'));
                    $imgCount++;
                ?>
                    <td style="width: 50%; border: none; padding: 6px; text-align: center; vertical-align: middle;">
                        <img src="<?= $src ?>" style="width: 280px; height: 190px; object-fit: cover; border: 1px solid #999;">
                    </td>
                <?php 
                    if ($imgCount % 2 == 0 && $imgCount < count($chunk)):
                        echo "</tr><tr>";
                    endif;
                endforeach; 
                if ($imgCount % 2 != 0) {
                    echo "<td style='width: 50%; border: none;'></td>";
                }
                ?>
            </tr>
        </table>
    <?php else: ?>
        <p class="indent">[ ภาพประกอบการจัดกิจกรรม 4 ภาพ จัดวางแบบ 2x2 ]</p>
    <?php endif; ?>
    <?php endforeach; ?>

    <!-- ================= 3.3 ตัวอย่างแบบสอบถาม ================= -->
    <div class="page-break"></div>
    <p class="text-center font-bold" style="font-size: 18pt; margin-bottom: 14pt;">
        ตัวอย่างแบบสอบถาม
    </p>
    
    <div style="border: 1.5px solid #000000; padding: 10px 14px; text-align: center; line-height: 1.25; margin-bottom: 10pt;">
        <p class="font-bold" style="font-size: 16pt;">แบบประเมินผล</p>
        <p class="font-bold" style="font-size: 16pt; margin-top: 2pt;"><?= htmlspecialchars($activity['title']) ?></p>
        <p style="font-size: 15pt; margin-top: 2pt;">วันที่ <?= formatThaiDate($activity['date'], true) ?></p>
        <?php if (!empty($activity['location'])): ?>
        <p style="font-size: 15pt; margin-top: 2pt;">ณ <?= htmlspecialchars($activity['location']) ?></p>
        <?php endif; ?>
    </div>

    <p style="font-size: 15pt; line-height: 1.25;">
        <u><strong>คำอธิบาย</strong></u> &nbsp;แบบประเมินฉบับนี้มีทั้งหมด 3 ตอน โดยขอความอนุเคราะห์ผู้ตอบแบบประเมินตอบให้ครบทั้ง 3 ตอน เพื่อให้การดำเนินกิจกรรมเป็นไปตามวัตถุประสงค์และเพื่อการพัฒนาการจัดกิจกรรมในครั้งต่อไป
    </p>
    <p style="font-size: 15pt; margin-top: 4pt; line-height: 1.25;">
        <u><strong>คำชี้แจง</strong></u> &nbsp;เติมเครื่องหมาย &radic; ลงในช่องที่ตรงกับความคิดเห็นของท่านมากที่สุด
    </p>

    <p class="font-bold" style="font-size: 15pt; margin-top: 6pt;">ตอนที่ 1 สถานภาพทั่วไป</p>
    <p style="font-size: 15pt; margin-left: 15px;">1. เพศ &nbsp;&nbsp;&nbsp;&nbsp; [ &nbsp; ] หญิง &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp; [ &nbsp; ] ชาย</p>

    <p class="font-bold" style="font-size: 15pt; margin-top: 6pt;">ตอนที่ 2 ความพึงพอใจในการจัดกิจกรรม</p>
    <table>
        <thead>
            <tr>
                <th rowspan="2" style="width: 8%;">ที่</th>
                <th rowspan="2" style="width: 52%;">ประเด็นความคิดเห็น</th>
                <th colspan="5" style="width: 40%;">ระดับความพึงพอใจ</th>
            </tr>
            <tr>
                <th style="width: 8%;">มากที่สุด</th>
                <th style="width: 8%;">มาก</th>
                <th style="width: 8%;">ปานกลาง</th>
                <th style="width: 8%;">น้อย</th>
                <th style="width: 8%;">น้อยที่สุด</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($stats['questions'] as $q): ?>
                <tr>
                    <td class="text-center"><?= $q['order'] ?></td>
                    <td><?= htmlspecialchars(preg_replace('/^\d+\.\s*/', '', $q['question_text'])) ?></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                    <td></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <p class="font-bold" style="font-size: 15pt; margin-top: 6pt;">ตอนที่ 3 ข้อเสนอแนะอื่น ๆ</p>
    <p style="margin-top: 4pt; border-bottom: 1px dotted #666; height: 16px;"></p>
    <p style="margin-top: 6pt; border-bottom: 1px dotted #666; height: 16px;"></p>
    
    <p class="text-right" style="font-size: 13pt; margin-top: 8pt; color: #333;">
        ขอบพระคุณเป็นอย่างยิ่งที่กรุณาตอบแบบสอบถาม
    </p>

</div>
</body>
</html>

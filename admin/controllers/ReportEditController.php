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
    header("Location: ./");
    exit;
}

$data = getFullProjectReportData($activity_id);
if (!$data || !$data['activity']) {
    die("ไม่พบข้อมูลกิจกรรม");
}

$activity = $data['activity'];
$report = $data['report'];
$stats = $data['stats'];

// Process Save Request
$success_msg = '';
$error_msg = '';

function report_save_validated_image(string $tmpPath, string $destDir, string $filePrefix, array $mimeMap): ?string {
    if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
        return null;
    }
    $imgInfo = @getimagesize($tmpPath);
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpPath);
    if (!$imgInfo || !isset($mimeMap[$mime])) {
        return null;
    }
    $newName = $filePrefix . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.' . $mimeMap[$mime];
    if (move_uploaded_file($tmpPath, $destDir . $newName)) {
        return 'uploads/project_docs/' . $newName;
    }
    return null;
}

function report_is_safe_remote_image_url(string $url): bool {
    $parts = @parse_url($url);
    if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
        return false;
    }
    $scheme = strtolower($parts['scheme']);
    if (!in_array($scheme, ['http', 'https'], true)) {
        return false;
    }
    if (isset($parts['port']) && !in_array((int)$parts['port'], [80, 443], true)) {
        return false;
    }
    $host = trim($parts['host'], '[]');
    if (strcasecmp($host, 'localhost') === 0 || substr(strtolower($host), -6) === '.local') {
        return false;
    }
    $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (@gethostbynamel($host) ?: []);
    if (empty($ips)) {
        return false;
    }
    foreach ($ips as $ip) {
        if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return false;
        }
    }
    return true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        http_response_code(403);
        die("Invalid or expired CSRF token.");
    }
    $fiscal_year = trim($_POST['fiscal_year'] ?? '2569');
    $responsible_person = trim($_POST['responsible_person'] ?? '');
    $responsible_position = trim($_POST['responsible_position'] ?? 'อาจารย์ประจำสาขาวิชา');
    $dean_name = trim($_POST['dean_name'] ?? 'ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง');
    $dean_position = trim($_POST['dean_position'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล');
    $faculty_name = trim($_POST['faculty_name'] ?? 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย');
    $objectives_text = trim($_POST['objectives_text'] ?? '');
    $steps_text = trim($_POST['steps_text'] ?? '');

    $kpi_target_attendees = (int)($_POST['kpi_target_attendees'] ?? 0);
    $kpi_actual_attendees = (int)($_POST['kpi_actual_attendees'] ?? 0);
    $kpi_attendees_status = $_POST['kpi_attendees_status'] ?? 'achieved';

    $kpi_target_score = (float)($_POST['kpi_target_score'] ?? 3.51);
    $kpi_actual_score = (float)($_POST['kpi_actual_score'] ?? 0.00);
    $kpi_score_status = $_POST['kpi_score_status'] ?? 'achieved';

    $kpi_target_satisfaction = (float)($_POST['kpi_target_satisfaction'] ?? 80.00);
    $kpi_actual_satisfaction = (float)($_POST['kpi_actual_satisfaction'] ?? 0.00);
    $kpi_satisfaction_status = $_POST['kpi_satisfaction_status'] ?? 'achieved';

    $budget_allocated = (float)($_POST['budget_allocated'] ?? 0.00);
    $budget_spent = (float)($_POST['budget_spent'] ?? 0.00);

    $output_target = trim($_POST['output_target'] ?? '');
    $output_actual = trim($_POST['output_actual'] ?? '');
    $impact_target = trim($_POST['impact_target'] ?? '');
    $impact_actual = trim($_POST['impact_actual'] ?? '');

    $problems = trim($_POST['problems'] ?? '');
    $suggestions = trim($_POST['suggestions'] ?? '');
    $suggestions_part3 = trim($_POST['suggestions_part3'] ?? '');

    // Handle Appendix Images (uploaded files + existing retained URLs)
    $existing_report_images = $_POST['existing_report_images'] ?? [];
    $final_report_images = [];
    
    // Ensure upload dir exists
    $reportImgDir = '../../uploads/project_docs/';
    if (!is_dir($reportImgDir)) {
        mkdir($reportImgDir, 0755, true);
    }

    // Process 4 appendix photo slots
    $appendixMimeMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
    for ($i = 0; $i < 4; $i++) {
        $hasNewUpload = isset($_FILES['appendix_photo_files']['name'][$i]) && 
                        $_FILES['appendix_photo_files']['error'][$i] === UPLOAD_ERR_OK &&
                        !empty($_FILES['appendix_photo_files']['tmp_name'][$i]);

        if ($hasNewUpload) {
            $savedPath = report_save_validated_image(
                $_FILES['appendix_photo_files']['tmp_name'][$i],
                $reportImgDir,
                'activity_' . $activity_id . '_photo_' . ($i + 1),
                $appendixMimeMap
            );
            if ($savedPath !== null) {
                $final_report_images[] = $savedPath;
                continue;
            }
        }
        
        // Keep existing if present (or save Base64/Remote image as local file)
        if (!empty($existing_report_images[$i])) {
            $imgVal = trim($existing_report_images[$i]);
            if (strpos($imgVal, 'data:image/') === 0) {
                if (preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,/i', $imgVal, $type)) {
                    $data = base64_decode(substr($imgVal, strpos($imgVal, ',') + 1), true);
                    $info = ($data !== false) ? @getimagesizefromstring($data) : false;
                    $mime = $info['mime'] ?? '';
                    if ($info !== false && isset($appendixMimeMap[$mime])) {
                        $newPhotoName = 'activity_' . $activity_id . '_photo_' . ($i + 1) . '_' . time() . '_' . bin2hex(random_bytes(2)) . '.' . $appendixMimeMap[$mime];
                        $dest = $reportImgDir . $newPhotoName;
                        if (file_put_contents($dest, $data)) {
                            $final_report_images[] = 'uploads/project_docs/' . $newPhotoName;
                            continue;
                        }
                    }
                }
            } elseif (strpos($imgVal, 'http://') === 0 || strpos($imgVal, 'https://') === 0) {
                if (report_is_safe_remote_image_url($imgVal)) {
                    $ctx = stream_context_create(['http' => ['timeout' => 5, 'follow_location' => 0, 'max_redirects' => 0]]);
                    $imgContent = @file_get_contents($imgVal, false, $ctx, 0, 10 * 1024 * 1024);
                    $info = ($imgContent !== false && strlen($imgContent) > 100) ? @getimagesizefromstring($imgContent) : false;
                    $mime = $info['mime'] ?? '';
                    if ($info !== false && isset($appendixMimeMap[$mime])) {
                        $newPhotoName = 'activity_' . $activity_id . '_photo_' . ($i + 1) . '_' . time() . '_' . bin2hex(random_bytes(2)) . '.' . $appendixMimeMap[$mime];
                        $dest = $reportImgDir . $newPhotoName;
                        if (file_put_contents($dest, $imgContent)) {
                            $final_report_images[] = 'uploads/project_docs/' . $newPhotoName;
                            continue;
                        }
                    }
                }
                continue;
            } elseif (preg_match('#^uploads/[A-Za-z0-9._/-]+$#', $imgVal) && strpos($imgVal, '..') === false) {
                $final_report_images[] = $imgVal;
            }
        }
    }
    $report_images_json = json_encode(array_values(array_filter($final_report_images)), JSON_UNESCAPED_UNICODE);

    // Handle Proposal Images (Uploaded image pages for Section 1)
    $existing_proposal_images = $_POST['existing_proposal_images'] ?? [];
    $final_proposal_images = [];

    // Keep valid existing proposal images
    if (is_array($existing_proposal_images)) {
        foreach ($existing_proposal_images as $img) {
            $imgClean = trim((string)$img);
            if ($imgClean !== '' && preg_match('#^uploads/[A-Za-z0-9._/-]+$#', $imgClean) && strpos($imgClean, '..') === false) {
                $final_proposal_images[] = $imgClean;
            }
        }
    }

    // Process newly uploaded proposal image files
    $strictImgMap = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (isset($_FILES['proposal_images_files']) && is_array($_FILES['proposal_images_files']['name'])) {
        $fileCount = count($_FILES['proposal_images_files']['name']);
        for ($fi = 0; $fi < $fileCount; $fi++) {
            if ($_FILES['proposal_images_files']['error'][$fi] === UPLOAD_ERR_OK && !empty($_FILES['proposal_images_files']['tmp_name'][$fi])) {
                $savedPath = report_save_validated_image(
                    $_FILES['proposal_images_files']['tmp_name'][$fi],
                    $reportImgDir,
                    'proposal_' . $activity_id . '_p' . (count($final_proposal_images) + 1),
                    $strictImgMap
                );
                if ($savedPath !== null) {
                    $final_proposal_images[] = $savedPath;
                }
            }
        }
    }
    $project_document_images_json = json_encode(array_values(array_filter($final_proposal_images)), JSON_UNESCAPED_UNICODE);

    // Current PDF path
    $current_project_doc = $report['project_document_pdf'] ?? null;
    $project_document_pdf = $current_project_doc;

    // Check if user requested to delete existing PDF
    if (!empty($_POST['delete_project_doc']) && $_POST['delete_project_doc'] === '1') {
        if ($current_project_doc && file_exists('../../' . $current_project_doc)) {
            @unlink('../../' . $current_project_doc);
        }
        $project_document_pdf = null;
    }

    // Handle new PDF upload
    if (isset($_FILES['project_document_pdf']) && $_FILES['project_document_pdf']['error'] === UPLOAD_ERR_OK) {
        $fileTmp = $_FILES['project_document_pdf']['tmp_name'];
        $fileName = $_FILES['project_document_pdf']['name'];
        $fileSize = $_FILES['project_document_pdf']['size'];
        $ext = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        $finfoPdf = new finfo(FILEINFO_MIME_TYPE);
        $pdfMime = is_uploaded_file($fileTmp) ? $finfoPdf->file($fileTmp) : '';
        $pdfHeader = (is_uploaded_file($fileTmp) && ($fp = @fopen($fileTmp, 'rb'))) ? fread($fp, 5) : '';
        if (isset($fp) && is_resource($fp)) fclose($fp);

        if ($ext !== 'pdf' || !in_array($pdfMime, ['application/pdf', 'application/x-pdf'], true) || $pdfHeader !== '%PDF-') {
            $error_msg = "ไฟล์สำเนาโครงการต้องเป็นไฟล์ PDF ที่ถูกต้องเท่านั้น";
        } elseif ($fileSize > 35 * 1024 * 1024) { // Max 35MB
            $error_msg = "ขนาดไฟล์ PDF เกินขีดจำกัด (สูงสุด 35MB)";
        } else {
            // Delete old file if exists
            if ($current_project_doc && file_exists('../../' . $current_project_doc)) {
                @unlink('../../' . $current_project_doc);
            }

            $newFileName = 'project_' . $activity_id . '_' . time() . '_' . bin2hex(random_bytes(3)) . '.pdf';
            $destPath = $reportImgDir . $newFileName;

            if (move_uploaded_file($fileTmp, $destPath)) {
                $project_document_pdf = 'uploads/project_docs/' . $newFileName;
            } else {
                $error_msg = "เกิดข้อผิดพลาดในการอัปโหลดไฟล์ PDF";
            }
        }
    }

    // Handle Responsible Signature Upload
    $current_resp_sig = $report['responsible_signature'] ?? null;
    $responsible_signature = $current_resp_sig;

    if (!empty($_POST['delete_responsible_sig']) && $_POST['delete_responsible_sig'] === '1') {
        if ($current_resp_sig && file_exists('../../' . $current_resp_sig)) {
            @unlink('../../' . $current_resp_sig);
        }
        $responsible_signature = null;
    }
    if (isset($_FILES['responsible_sig_file']) && $_FILES['responsible_sig_file']['error'] === UPLOAD_ERR_OK) {
        $savedSig = report_save_validated_image(
            $_FILES['responsible_sig_file']['tmp_name'],
            $reportImgDir,
            'sig_resp_' . $activity_id,
            $strictImgMap
        );
        if ($savedSig !== null) {
            if ($current_resp_sig && file_exists('../../' . $current_resp_sig)) {
                @unlink('../../' . $current_resp_sig);
            }
            $responsible_signature = $savedSig;
        }
    }

    // Handle Dean Signature Upload
    $current_dean_sig = $report['dean_signature'] ?? null;
    $dean_signature = $current_dean_sig;

    if (!empty($_POST['delete_dean_sig']) && $_POST['delete_dean_sig'] === '1') {
        if ($current_dean_sig && file_exists('../../' . $current_dean_sig)) {
            @unlink('../../' . $current_dean_sig);
        }
        $dean_signature = null;
    }
    if (isset($_FILES['dean_sig_file']) && $_FILES['dean_sig_file']['error'] === UPLOAD_ERR_OK) {
        $savedDean = report_save_validated_image(
            $_FILES['dean_sig_file']['tmp_name'],
            $reportImgDir,
            'sig_dean_' . $activity_id,
            $strictImgMap
        );
        if ($savedDean !== null) {
            if ($current_dean_sig && file_exists('../../' . $current_dean_sig)) {
                @unlink('../../' . $current_dean_sig);
            }
            $dean_signature = $savedDean;
        }
    }

    if (empty($error_msg)) {
        try {
            // Auto-migrate schema
            try {
                $pdo->exec("ALTER TABLE project_operational_reports ADD COLUMN suggestions_part3 TEXT NULL AFTER suggestions");
            } catch (PDOException $e) {}
            
            $stmtSave = $pdo->prepare("
                INSERT INTO project_operational_reports (
                    activity_id, fiscal_year, responsible_person, responsible_position, responsible_signature,
                    dean_name, dean_position, dean_signature, faculty_name, objectives_text, steps_text,
                    kpi_target_attendees, kpi_actual_attendees, kpi_attendees_status,
                    kpi_target_score, kpi_actual_score, kpi_score_status,
                    kpi_target_satisfaction, kpi_actual_satisfaction, kpi_satisfaction_status,
                    budget_allocated, budget_spent, output_target, output_actual,
                    impact_target, impact_actual, problems, suggestions, suggestions_part3, report_images, project_document_pdf, project_document_images
                ) VALUES (
                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                )
                ON DUPLICATE KEY UPDATE
                    fiscal_year = VALUES(fiscal_year),
                    responsible_person = VALUES(responsible_person),
                    responsible_position = VALUES(responsible_position),
                    responsible_signature = VALUES(responsible_signature),
                    dean_name = VALUES(dean_name),
                    dean_position = VALUES(dean_position),
                    dean_signature = VALUES(dean_signature),
                    faculty_name = VALUES(faculty_name),
                    objectives_text = VALUES(objectives_text),
                    steps_text = VALUES(steps_text),
                    kpi_target_attendees = VALUES(kpi_target_attendees),
                    kpi_actual_attendees = VALUES(kpi_actual_attendees),
                    kpi_attendees_status = VALUES(kpi_attendees_status),
                    kpi_target_score = VALUES(kpi_target_score),
                    kpi_actual_score = VALUES(kpi_actual_score),
                    kpi_score_status = VALUES(kpi_score_status),
                    kpi_target_satisfaction = VALUES(kpi_target_satisfaction),
                    kpi_actual_satisfaction = VALUES(kpi_actual_satisfaction),
                    kpi_satisfaction_status = VALUES(kpi_satisfaction_status),
                    budget_allocated = VALUES(budget_allocated),
                    budget_spent = VALUES(budget_spent),
                    output_target = VALUES(output_target),
                    output_actual = VALUES(output_actual),
                    impact_target = VALUES(impact_target),
                    impact_actual = VALUES(impact_actual),
                    problems = VALUES(problems),
                    suggestions = VALUES(suggestions),
                    suggestions_part3 = VALUES(suggestions_part3),
                    report_images = VALUES(report_images),
                    project_document_pdf = VALUES(project_document_pdf),
                    project_document_images = VALUES(project_document_images),
                    updated_at = NOW()
            ");

            $stmtSave->execute([
                $activity_id, $fiscal_year, $responsible_person, $responsible_position, $responsible_signature,
                $dean_name, $dean_position, $dean_signature, $faculty_name, $objectives_text, $steps_text,
                $kpi_target_attendees, $kpi_actual_attendees, $kpi_attendees_status,
                $kpi_target_score, $kpi_actual_score, $kpi_score_status,
                $kpi_target_satisfaction, $kpi_actual_satisfaction, $kpi_satisfaction_status,
                $budget_allocated, $budget_spent, $output_target, $output_actual,
                $impact_target, $impact_actual, $problems, $suggestions, $suggestions_part3, 
                $report_images_json, $project_document_pdf, $project_document_images_json
            ]);

            $success_msg = "บันทึกข้อมูลรายงานผลโครงการเรียบร้อยแล้ว!";
            // Reload updated data
            $data = getFullProjectReportData($activity_id);
            $report = $data['report'];
        } catch (PDOException $e) {
            $error_msg = "เกิดข้อผิดพลาดในการบันทึก: " . $e->getMessage();
        }
    }
}

// Default values if empty
$val_year = $report['fiscal_year'] ?? '2569';
$val_fiscal_year = $val_year;
$val_resp_person = $report['responsible_person'] ?? '';
$val_resp_pos = $report['responsible_position'] ?? 'อาจารย์ประจำสาขาวิชา';
$val_dean_name = $report['dean_name'] ?? 'ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง';
$val_dean_pos = $report['dean_position'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล';
$val_resp_sig = $report['responsible_signature'] ?? null;
$val_dean_sig = $report['dean_signature'] ?? null;

$cleanTitle = trim($activity['title'] ?? 'โครงการ');
$val_obj = $report['objectives_text'] ?? "1. เพื่อให้นักศึกษาได้รับความรู้และทักษะเกี่ยวกับ " . $cleanTitle . "\n2. เพื่อเสริมสร้างประสบการณ์และการนำองค์ความรู้ไปประยุกต์ใช้ในวิชาชีพ";
$val_steps = $report['steps_text'] ?? "ตามที่ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ได้กำหนดจัด " . $cleanTitle . " ในวันที่ " . formatThaiDate($activity['date']) . " ณ " . ($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') . " โดยมีการดำเนินงานตามขั้นตอนการเตรียมงาน การประสานงานวิทยากร การจัดเตรียมสถานที่ และการดำเนินกิจกรรมตามกำหนดการ";

$default_target_att = !empty($activity['max_participants']) ? (int)$activity['max_participants'] : ($stats['total_attendees'] > 0 ? (int)$stats['total_attendees'] : 30);
$val_target_att = (int)($report['kpi_target_attendees'] ?? $default_target_att);
$val_actual_att = (int)($report['kpi_actual_attendees'] ?? $stats['total_attendees']);
$val_att_status = $report['kpi_attendees_status'] ?? ($val_actual_att >= $val_target_att ? 'achieved' : 'not_achieved');
$att_percent = ($val_target_att > 0) ? round(($val_actual_att / $val_target_att) * 100, 2) : 100;
$att_percent_str = (floor($att_percent) == $att_percent) ? (int)$att_percent : $att_percent;

// KPI 2: Mean score (default target: 3.51)
$val_target_score = (float)($report['kpi_target_score'] ?? 3.51);
$val_actual_score = (float)($report['kpi_actual_score'] ?? ((float)$stats['overall_mean'] > 0 ? (float)$stats['overall_mean'] : 4.52));
$val_score_status = $report['kpi_score_status'] ?? ($val_actual_score >= $val_target_score ? 'achieved' : 'not_achieved');

// KPI 3: Satisfaction percentage (default target: 80.00%)
$calc_sat_percent = round(((float)$stats['overall_mean'] / 5.0) * 100, 2);
$val_target_sat = (float)($report['kpi_target_satisfaction'] ?? 80.00);
$val_actual_sat = (float)($report['kpi_actual_satisfaction'] ?? ($calc_sat_percent > 0 ? $calc_sat_percent : 90.40));
$val_sat_status = $report['kpi_satisfaction_status'] ?? ($val_actual_sat >= $val_target_sat ? 'achieved' : 'not_achieved');

$val_budget_alloc = (float)($report['budget_allocated'] ?? 0.00);
$val_budget_spent = (float)($report['budget_spent'] ?? 0.00);

$val_output_target = $report['output_target'] ?? "นักศึกษาคณะเทคโนโลยีดิจิทัลเข้าร่วมกิจกรรมจำนวนไม่น้อยกว่า {$val_target_att} คน";
$val_output_actual = $report['output_actual'] ?? "มีนักศึกษาเข้าร่วมกิจกรรมและผ่านการเช็คชื่อจริงจำนวน {$val_actual_att} คน คิดเป็นร้อยละ {$att_percent_str} ของเป้าหมาย";

$val_impact_target = $report['impact_target'] ?? "นักศึกษามีความรู้ ความเข้าใจ และสามารถนำทักษะด้านเทคโนโลยีดิจิทัลไปประยุกต์ใช้ในการเรียนและการทำงาน";
$val_impact_actual = $report['impact_actual'] ?? "นักศึกษาที่เข้าร่วมโครงการมีความพึงพอใจในระดับ{$stats['overall_level']} (ค่าเฉลี่ย {$stats['overall_mean']}) และสามารถนำความรู้ไปต่อยอดได้จริง";

$val_problems = $report['problems'] ?? "- (ไม่มีปัญหาอุปสรรคที่มีผลกระทบอย่างมีนัยสำคัญ)";
$val_suggestions = $report['suggestions'] ?? "1. ควรส่งเสริมให้มีการจัดกิจกรรมอย่างต่อเนื่องในภาคการศึกษาถัดไป\n2. ควรขยายระยะเวลาในการฝึกปฏิบัติเพื่อให้ผู้เข้าร่วมได้ทดลองใช้งานเครื่องมืออย่างลึกซึ้งยิ่งขึ้น";

// Generate default suggestions_part3 from stats if empty
$default_sugg_part3 = "";
if (!empty($stats['suggestions'])) {
    $sugg_lines = [];
    $idx = 1;
    foreach ($stats['suggestions'] as $s) {
        $clean_s = trim((string)$s);
        if ($clean_s !== '' && $clean_s !== '-' && mb_strlen($clean_s, 'UTF-8') >= 2) {
            $sugg_lines[] = $idx . ". " . $clean_s;
            $idx++;
        }
    }
    if (!empty($sugg_lines)) {
        $default_sugg_part3 = implode("\n", $sugg_lines);
    }
}
$val_suggestions_part3 = !empty($report['suggestions_part3']) ? $report['suggestions_part3'] : $default_sugg_part3;

$val_project_doc = $report['project_document_pdf'] ?? null;
$val_proposal_images = $data['proposal_images'] ?? [];
$val_appendix_images = $data['images'] ?? [];


require_once '../views/reports_edit.php';
?>

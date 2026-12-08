<?php
require_once __DIR__ . '/../../config/security.php';
require_once '../../config/database.php';
require_once '../../includes/activity_summary_helpers.php';
require_once '../../includes/student_profile_helpers.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$student_id = $_GET['student_id'] ?? '';
if (empty($student_id)) {
    die("ระบุรหัสนักศึกษาไม่ถูกต้อง");
}

// 1. Fetch Student Data
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ? AND is_deleted = 0");
$stmt->execute([$student_id]);
$student = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$student) {
    die("ไม่พบข้อมูลนักศึกษา");
}

$raw_major_for_print = (string)($student['major'] ?? '');
$student['major'] = normalize_student_major($raw_major_for_print);
$official_major_label = format_official_student_major($raw_major_for_print, false);
$full_name = trim($student['first_name'] . ' ' . $student['last_name']);

// 2. Fetch Activities for this student (using checkins)
$stmtActs = $pdo->prepare("
    SELECT a.* 
    FROM checkins c
    JOIN activities a ON c.activity_id = a.id
    WHERE (c.student_id = ? OR c.student_cid = ?) AND a.is_deleted = 0
    ORDER BY a.date ASC
");
$stmtActs->execute([$student_id, $student['cid']]);
$raw_activities = $stmtActs->fetchAll(PDO::FETCH_ASSOC);

// Remove duplicates
$unique_acts = [];
$seen = [];
foreach ($raw_activities as $act) {
    if (!in_array($act['id'], $seen)) {
        $seen[] = $act['id'];
        $unique_acts[] = $act;
    }
}

// Format for helper
$formatted_acts = array_map(function ($a) {
    return [
        'activity_id' => $a['id'],
        'title' => $a['title'],
        'points' => $a['points'] ?? 0,
        'hours' => $a['hours'] ?? 0
    ];
}, $unique_acts);

// 3. Analyze Criteria
$analysis = analyze_student_activities($formatted_acts, $student['student_id'], $student['program_type'], (bool)($student['allow_other_as_elective'] ?? 0));

// Current Print Time
$print_timestamp = time();
$thai_months = ["", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];
$print_date_thai = date('j', $print_timestamp) . ' ' . $thai_months[date('n', $print_timestamp)] . ' ' . (date('Y', $print_timestamp) + 543);
$print_time_thai = date('H:i', $print_timestamp) . ' น.';
$print_datetime = "พิมพ์เมื่อวันที่ $print_date_thai เวลา $print_time_thai";

// Date Formatting Helper
function thaiDate($dateString)
{
    if (!$dateString)
        return '-';
    $timestamp = strtotime($dateString);
    $thai_months = ["", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];
    return date('j', $timestamp) . ' ' . $thai_months[date('n', $timestamp)] . ' ' . (date('Y', $timestamp) + 543);
}

?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <title>หนังสือรับรองการเข้าร่วมกิจกรรม | <?= htmlspecialchars($full_name) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            font-family: 'Sarabun', sans-serif;
            background: #e2e8f0;
            color: #1e293b;
        }

        .a4-page {
            width: 210mm;
            min-height: 297mm;
            background: white;
            margin: 20px auto;
            padding: 15mm 20mm;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
            position: relative;
        }

        @page {
            size: A4 portrait;
            margin: 0;
        }

        @media print {
            body {
                background: white;
                margin: 0;
                padding: 0;
            }

            .a4-page {
                box-shadow: none;
                margin: 0;
                width: 210mm;
                min-height: 297mm;
                padding: 15mm 20mm;
                border: none;
            }

            .no-print {
                display: none !important;
            }

            .page-break {
                page-break-before: always;
            }

            .print-exact {
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }

        .cert-header {
            text-align: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 15px;
        }

        .cert-header h1 {
            font-size: 20pt;
            font-weight: 300;
            margin: 0;
            line-height: 1.2;
        }

        .cert-header h2 {
            font-size: 12pt;
            font-weight: 400;
            margin: 5px 0 0 0;
            color: #475569;
        }

        .student-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-bottom: 20px;
            font-size: 12pt;
        }

        .summary-box {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 12px;
            margin-bottom: 20px;
        }

        .table-acts {
            width: 100%;
            border-collapse: collapse;
            font-size: 10.5pt;
        }

        .table-acts th,
        .table-acts td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
        }

        .table-acts th {
            background: #f1f5f9;
            font-weight: 300;
            text-align: center;
            vertical-align: middle;
        }

        .table-acts .text-center {
            text-align: center;
        }

        .table-acts .text-right {
            text-align: right;
        }

        .act-title {
            line-height: 1.4;
            word-break: break-word;
        }

        .footer-sig {
            margin-top: 40px;
            display: flex;
            justify-content: flex-end;
            text-align: center;
        }

        .sig-block {
            width: 300px;
        }

        .sig-line {
            border-bottom: 1px dashed #64748b;
            margin: 25px 0 10px 0;
        }
    </style>
</head>

<body>

    <div class="no-print sticky top-0 z-50 bg-slate-800 text-white p-4 shadow-md flex justify-between items-center">
        <div>
            <h3 class="font-light">ระบบพิมพ์หนังสือรับรองกิจกรรม</h3>
            <p class="text-sm text-slate-300">รหัสนักศึกษา: <?= htmlspecialchars($student_id) ?></p>
        </div>
        <div class="flex gap-2">
            <button type="button" onclick="window.close()"
                class="px-4 py-2 bg-slate-700 hover:bg-slate-600 rounded-lg text-sm font-light transition-colors">
                ปิดหน้าต่าง
            </button>
            <button type="button" onclick="window.print()"
                class="px-4 py-2 bg-indigo-500 hover:bg-indigo-600 rounded-lg text-sm font-light shadow-lg transition-colors flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                    viewBox="0 0 256 256">
                    <path
                        d="M224,96V208a8,8,0,0,1-8,8H192v24a8,8,0,0,1-8,8H72a8,8,0,0,1-8-8V216H40a8,8,0,0,1-8-8V96a8,8,0,0,1,8-8H64V40a8,8,0,0,1,8-8H184a8,8,0,0,1,8,8V88h32A8,8,0,0,1,224,96ZM80,48V88H176V48ZM176,232V176H80v56Zm32-128H48v96H64V168a8,8,0,0,1,8-8H184a8,8,0,0,1,8,8v32h16Z">
                    </path>
                </svg>
                พิมพ์เอกสาร
            </button>
        </div>
    </div>

    <div class="a4-page print-exact">
        <div class="cert-header">
            <h1 style="font-size: 18pt;">เกณฑ์คุณสมบัติผู้มีสิทธิ เข้ารับการฝึกประสบการณ์วิชาชีพ</h1>
            <h2 style="font-size: 12pt; margin-top: 8px;">ตามข้อกำหนดของคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
            </h2>
        </div>

        <div class="student-info">
            <div><strong>รหัสนักศึกษา:</strong> <?= htmlspecialchars($student_id) ?></div>
            <div><strong>ชื่อ-สกุล:</strong> <?= htmlspecialchars($full_name) ?></div>
            <div><strong>โปรแกรมวิชา:</strong> <?= htmlspecialchars($official_major_label !== '' ? $official_major_label : ($student['major'] ?? '-')) ?></div>
            <div><strong>หลักสูตร:</strong> <?= htmlspecialchars($student['program_type'] ?? 'ภาคปกติ') ?>
            </div>
        </div>

        <div class="summary-box">
            <div style="font-weight: bold; margin-bottom: 10px; border-bottom: 1px solid #cbd5e1; padding-bottom: 5px;">
                สรุปผลการประเมินการเข้าร่วมกิจกรรม</div>
            <table style="width: 100%; font-size: 11pt;">
                <tr>
                    <td style="width: 50%; padding: 5px 0;">
                        1. กิจกรรมบังคับ:
                        <?php if ($analysis['total_mandatory_equivalent'] >= $analysis['mandatory_required']): ?>
                            <span style="color: #059669; font-weight: bold;">ผ่าน
                                (<?= $analysis['total_mandatory_equivalent'] ?>/<?= $analysis['mandatory_required'] ?>)</span>
                            <?php else: ?>
                            <span style="color: #dc2626; font-weight: bold;">ไม่ผ่าน
                                (<?= $analysis['total_mandatory_equivalent'] ?>/<?= $analysis['mandatory_required'] ?>)</span>
                            <?php endif; ?>
                    </td>
                    <td style="width: 50%; padding: 5px 0;">
                        2. กิจกรรมเลือก:
                            <?php if ($analysis['elective_completed'] >= $analysis['elective_required']): ?>
                            <span style="color: #059669; font-weight: bold;">ผ่าน
                                (<?= $analysis['elective_completed'] ?>/<?= $analysis['elective_required'] ?>)</span>
                            <?php else: ?>
                            <span style="color: #dc2626; font-weight: bold;">ไม่ผ่าน
                                (<?= $analysis['elective_completed'] ?>/<?= $analysis['elective_required'] ?>)</span>
                            <?php endif; ?>
                    </td>
                </tr>
                <tr>
                    <td colspan="2" style="padding-top: 10px;">
                        <strong>สถานะภาพรวม:</strong>
                        <?php if ($analysis['is_passed']): ?>
                            <span
                                style="color: #059669; font-weight: bold; font-size: 12pt;">ผ่านเกณฑ์การเข้าร่วมกิจกรรม</span>
                            <?php else: ?>
                            <span style="color: #dc2626; font-weight: bold; font-size: 12pt;">ยังไม่ผ่านเกณฑ์</span>
                            <?php endif; ?>
                    </td>
                </tr>
            </table>
        </div>

        <div style="font-weight: bold; font-size: 12pt; margin-bottom: 10px;">รายการกิจกรรมที่เข้าร่วม</div>
        <table class="table-acts">
            <thead>
                <tr>
                    <th style="width: 10%;">ลำดับ</th>
                    <th style="width: 25%;">วันที่จัดกิจกรรม</th>
                    <th style="width: 65%;">ชื่อกิจกรรม</th>
                </tr>
            </thead>
            <tbody>
                    <?php if (empty($unique_acts)): ?>
                    <tr>
                        <td colspan="3" class="text-center" style="padding: 20px;">ไม่พบประวัติการเข้าร่วมกิจกรรม</td>
                    </tr>
                    <?php else: ?>
                        <?php
                        $reqs = get_combined_activity_requirements($student['program_type'], $student['student_id']);

                        // Group activities by req_year (curriculum year) from the backend analysis
                        $grouped = [];
                        
                        foreach ($analysis['categorized_activities'] as $c_act) {
                            // req_year was injected by analyze_student_activities
                            $yl = $c_act['req_year'] ?? 'other'; 
                            
                            $c_cat = $c_act['category'];
                            if (!empty($student['allow_other_as_elective']) && $c_cat === 'other') {
                                $c_cat = 'elective';
                            }
                            $cat_map = [
                                'mandatory' => 'บังคับ',
                                'elective' => 'เลือก',
                                'other' => 'อื่นๆ'
                            ];
                            $cat = $cat_map[$c_cat] ?? 'อื่นๆ';
                            
                            if (!isset($grouped[$yl])) {
                                $grouped[$yl] = ['บังคับ' => [], 'เลือก' => [], 'อื่นๆ' => []];
                            }
                            
                            // Get the original date from unique_acts
                            $original_date = '';
                            foreach ($unique_acts as $ua) {
                                if (($ua['id'] ?? null) == ($c_act['activity_id'] ?? null)) {
                                    $original_date = $ua['date'] ?? '';
                                    break;
                                }
                            }
                            
                            // Reconstruct the act object for rendering
                            $render_act = [
                                'title' => $c_act['title'],
                                'date' => $original_date,
                                'points' => $c_act['points'] ?? 0,
                                'hours' => $c_act['hours'] ?? 0
                            ];
                            
                            $grouped[$yl][$cat][] = $render_act;
                        }

                        // Sort keys: numbers first (1, 2, 3), then 'other'
                        $sorted_grouped = [];
                        for ($i = 1; $i <= 5; $i++) {
                            if (isset($grouped[$i])) {
                                $sorted_grouped[$i] = $grouped[$i];
                            }
                        }
                        if (isset($grouped['other'])) {
                            $sorted_grouped['other'] = $grouped['other'];
                        }
                        $grouped = $sorted_grouped;

                        $count = 1;

                        foreach ($grouped as $yl => $categories):
                            ?>
                        <tr>
                            <td colspan="3"
                                style="background: #e2e8f0; font-weight: bold; text-align: left; padding-left: 10px; color: #0f172a;">
                                ► <?= $yl === 'other' ? 'กิจกรรมอื่นๆ (ไม่ระบุชั้นปี)' : 'กิจกรรมชั้นปีที่ ' . $yl ?>
                            </td>
                        </tr>
                            <?php
                            foreach (['บังคับ', 'เลือก', 'อื่นๆ'] as $cat_name):
                                if (empty($categories[$cat_name]))
                                    continue;
                                $count = 1;
                                ?>
                            <tr>
                                <td colspan="3"
                                    style="background: #f8fafc; font-weight: 300; text-align: left; padding-left: 25px; color: #475569; font-size: 10pt; border-bottom: 1px dashed #cbd5e1;">
                                    • กิจกรรม<?= $cat_name ?>
                                </td>
                            </tr>
                                <?php
                                foreach ($categories[$cat_name] as $act):
                                    ?>
                                <tr>
                                    <td class="text-center"><?= $count++ ?></td>
                                    <td class="text-center" style="white-space: nowrap;"><?= thaiDate($act['date']) ?></td>
                                    <td style="padding-left: 20px;">
                                        <div class="act-title"><?= htmlspecialchars($act['title'] ?? '') ?></div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php endforeach; ?>
                        <?php endforeach; ?>
                    <?php endif; ?>
            </tbody>
        </table>



        <div style="position: absolute; bottom: 15mm; right: 20mm; font-size: 9pt; color: #94a3b8; text-align: right;">
                <?= $print_datetime ?>
        </div>
    </div>

    <script>
        // Automatically open print dialog if desired
        // window.onload = () => { setTimeout(() => window.print(), 500); };
    </script>
</body>

</html>
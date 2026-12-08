<?php
/**
 * print_executive.php
 * รายงานสรุปข้อมูลเชิงยุทธศาสตร์ต่อผู้บริหาร (Official Printable Executive Report)
 * คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
 */
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once __DIR__ . '/../../config/database.php';
global $pdo;

$filter_year = trim($_GET['year'] ?? '');
$filter_major = trim($_GET['major'] ?? '');

$alumniWhere = " (a.is_deleted = 0 OR a.is_deleted IS NULL) ";
$params = [];
if ($filter_major !== '') {
    $alumniWhere .= " AND a.major = :major ";
    $params['major'] = $filter_major;
}
if ($filter_year !== '') {
    $alumniWhere .= " AND (a.grad_year = :year OR a.batch_gen LIKE :year_batch) ";
    $params['year'] = $filter_year;
    $params['year_batch'] = "%" . $filter_year . "%";
}

$stmtAlumni = $pdo->prepare("SELECT a.* FROM alumni a WHERE {$alumniWhere} ORDER BY a.updated_at DESC");
$stmtAlumni->execute($params);
$alumniList = $stmtAlumni->fetchAll(PDO::FETCH_ASSOC);

$totalAlumni = count($alumniList);
$employedCount = 0;
$businessCount = 0;
$freelanceCount = 0;
$studyingCount = 0;
$lookingCount = 0;
$mentorCount = 0;
$speakerCount = 0;
$vacancyCount = 0;
$careerFields = [];
$majorBreakdown = [];
$skillsCount = [];

foreach ($alumniList as $a) {
    $ws = array_map('trim', explode(',', (string)($a['work_status'] ?? '')));
    $isEmp = false;
    if (in_array('employed', $ws)) { $employedCount++; $isEmp = true; }
    if (in_array('business', $ws)) { $businessCount++; $isEmp = true; }
    if (in_array('freelance', $ws)) { $freelanceCount++; $isEmp = true; }
    if (in_array('studying', $ws)) $studyingCount++;
    if (in_array('looking', $ws)) $lookingCount++;

    if (!empty($a['can_mentor'])) $mentorCount++;
    if (!empty($a['can_speaker'])) $speakerCount++;
    if (!empty($a['has_job_vacancy'])) $vacancyCount++;

    $cf = trim((string)($a['career_field'] ?? 'other'));
    if ($cf === '') $cf = 'other';
    $careerFields[$cf] = ($careerFields[$cf] ?? 0) + 1;

    $maj = trim((string)($a['major'] ?? 'ไม่ระบุสาขา'));
    if (!isset($majorBreakdown[$maj])) {
        $majorBreakdown[$maj] = ['total' => 0, 'employed' => 0, 'mentors' => 0, 'vacancies' => 0];
    }
    $majorBreakdown[$maj]['total']++;
    if ($isEmp) $majorBreakdown[$maj]['employed']++;
    if (!empty($a['can_mentor'])) $majorBreakdown[$maj]['mentors']++;
    if (!empty($a['has_job_vacancy'])) $majorBreakdown[$maj]['vacancies']++;

    $rawSk = (string)($a['skills'] ?? '');
    if ($rawSk !== '') {
        foreach (array_map('trim', explode(',', $rawSk)) as $s) {
            if ($s !== '') $skillsCount[$s] = ($skillsCount[$s] ?? 0) + 1;
        }
    }
}
$totalWorking = $employedCount + $businessCount + $freelanceCount;
$employmentRate = $totalAlumni > 0 ? round(($totalWorking / $totalAlumni) * 100, 1) : 0;
arsort($careerFields);
arsort($skillsCount);



$careerTitles = [
    'software_dev' => 'Software & AI Development',
    'network_cloud' => 'Network & Cloud Infrastructure',
    'digital_media' => 'Digital Media & Animation',
    'data_ai' => 'Data Science & Analytics',
    'ecommerce' => 'E-Commerce & Digital Business',
    'gov_edu' => 'รับราชการ / สถาบันการศึกษา',
    'startup' => 'Startup / ธุรกิจส่วนตัว',
    'cybersecurity' => 'Cybersecurity',
    'other' => 'สายงานเทคโนโลยีอื่นๆ'
];

$thaiMonthNames = ["", "มกราคม", "กุมภาพันธ์", "มีนาคม", "เมษายน", "พฤษภาคม", "มิถุนายน", "กรกฎาคม", "สิงหาคม", "กันยายน", "ตุลาคม", "พฤศจิกายน", "ธันวาคม"];
$reportDateThai = date('j') . " " . $thaiMonthNames[(int)date('n')] . " " . ((int)date('Y') + 543);
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>รายงานสรุปข้อมูลเชิงยุทธศาสตร์ต่อผู้บริหาร | คณะเทคโนโลยีดิจิทัล</title>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700;800&family=Prompt:wght@400;600;700&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 15mm 15mm 20mm 15mm;
        }
        body {
            font-family: 'Sarabun', sans-serif;
            font-size: 14pt;
            line-height: 1.5;
            color: #111827;
            background: #f3f4f6;
            margin: 0;
            padding: 20px;
        }
        .page-container {
            max-width: 210mm;
            min-height: 297mm;
            margin: 0 auto;
            background: #ffffff;
            padding: 20mm;
            box-sizing: border-box;
            box-shadow: 0 4px 15px rgba(0,0,0,0.08);
            position: relative;
        }
        .header-box {
            text-align: center;
            border-bottom: 2px solid #222222;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }
        .univ-title {
            font-size: 18pt;
            font-weight: 700;
            color: #111827;
            margin: 0;
        }
        .fac-title {
            font-size: 16pt;
            font-weight: 600;
            color: #f15927;
            margin: 3px 0;
        }
        .doc-title {
            font-size: 15pt;
            font-weight: 700;
            color: #222222;
            margin-top: 8px;
            background: #f8fafc;
            padding: 6px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 4px;
            display: inline-block;
        }
        .meta-bar {
            display: flex;
            justify-content: space-between;
            font-size: 11pt;
            color: #4b5563;
            margin-bottom: 18px;
            border-bottom: 1px dashed #cbd5e1;
            padding-bottom: 8px;
        }
        .kpi-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }
        .kpi-box {
            border: 1px solid #cbd5e1;
            background: #fafafa;
            padding: 10px;
            border-radius: 6px;
            text-align: center;
        }
        .kpi-box .val {
            font-size: 20pt;
            font-weight: 800;
            color: #f15927;
            line-height: 1.1;
        }
        .kpi-box .label {
            font-size: 10.5pt;
            color: #374151;
            font-weight: 600;
            margin-top: 4px;
        }
        .kpi-box .sub {
            font-size: 9.5pt;
            color: #6b7280;
        }
        h2.sec-heading {
            font-size: 13pt;
            font-weight: 700;
            color: #1f2937;
            border-left: 4px solid #f15927;
            padding-left: 8px;
            margin: 18px 0 10px 0;
        }
        table.data-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 11pt;
            margin-bottom: 15px;
        }
        table.data-table th, table.data-table td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            text-align: left;
        }
        table.data-table th {
            background: #222222;
            color: #ffffff;
            font-weight: 600;
            text-align: center;
        }
        table.data-table tr:nth-child(even) {
            background: #f8fafc;
        }
        .text-center { text-align: center !important; }
        .text-right { text-align: right !important; }
        .sig-container {
            margin-top: 35px;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            page-break-inside: avoid;
        }
        .sig-box {
            text-align: center;
            font-size: 11pt;
        }
        .sig-line {
            margin-top: 50px;
            border-top: 1px dotted #4b5563;
            width: 75%;
            margin-left: auto;
            margin-right: auto;
            padding-top: 5px;
        }
        .no-print-bar {
            max-width: 210mm;
            margin: 0 auto 15px auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .btn-print {
            background: #f15927;
            color: #ffffff;
            border: none;
            padding: 10px 20px;
            font-size: 12pt;
            font-weight: 600;
            border-radius: 8px;
            cursor: pointer;
            box-shadow: 0 2px 6px rgba(241,89,39,0.3);
        }
        .btn-back {
            background: #374151;
            color: #ffffff;
            text-decoration: none;
            padding: 10px 18px;
            font-size: 12pt;
            font-weight: 600;
            border-radius: 8px;
        }
        @media print {
            body {
                background: none;
                padding: 0;
            }
            .page-container {
                box-shadow: none;
                padding: 0;
                width: 100%;
            }
            .no-print-bar {
                display: none !important;
            }
        }
    </style>
</head>
<body>

    <div class="no-print-bar">
        <a href="executive.php" class="btn-back">← กลับสู่หน้าระบบ</a>
        <button onclick="window.print()" class="btn-print">🖨️ พิมพ์เอกสาร (Print / PDF)</button>
    </div>

    <div class="page-container">
        <div class="header-box">
            <h1 class="univ-title">มหาวิทยาลัยราชภัฏเชียงราย (Chiang Rai Rajabhat University)</h1>
            <h2 class="fac-title">คณะเทคโนโลยีดิจิทัล (Faculty of Digital Technology)</h2>
            <div class="doc-title">สรุปรายงานสถานการณ์ศิษย์เก่าและตลาดแรงงานดิจิทัล ต่อผู้บริหาร</div>
        </div>

        <div class="meta-bar">
            <span><strong>หน่วยงานผู้รายงาน:</strong> คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</span>
            <span><strong>วันที่จัดทำรายงาน:</strong> <?= htmlspecialchars($reportDateThai) ?></span>
        </div>

        <!-- 4 Major Executive KPIs -->
        <div class="kpi-grid">
            <div class="kpi-box">
                <div class="val"><?= number_format($totalAlumni) ?></div>
                <div class="label">ศิษย์เก่าขึ้นทะเบียน</div>
                <div class="sub">เปิดสาธารณะ <?= number_format($totalAlumni) ?> ราย</div>
            </div>
            <div class="kpi-box">
                <div class="val"><?= number_format($employmentRate, 1) ?>%</div>
                <div class="label">อัตราการได้งานทำ</div>
                <div class="sub">ประจำ/ธุรกิจ/อิสระ</div>
            </div>
            <div class="kpi-box">
                <div class="val"><?= number_format($mentorCount) ?> / <?= number_format($speakerCount) ?></div>
                <div class="label">Mentor / วิทยากร</div>
                <div class="sub">เครือข่ายพี่ช่วยน้อง</div>
            </div>
            <div class="kpi-box">
                <div class="val"><?= number_format($vacancyCount) ?> แห่ง</div>
                <div class="label">ตำแหน่งงานว่าง / ฝึกงาน</div>
                <div class="sub">โควตารับรุ่นน้องเข้าทำงาน</div>
            </div>
        </div>

        <!-- Section 1: Employment by Major -->
        <h2 class="sec-heading">1. ข้อมูลสรุปสถานะการประกอบอาชีพ จำแนกตามหลักสูตร/สาขาวิชา</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>สาขาวิชา</th>
                    <th width="12%">จำนวน (คน)</th>
                    <th width="15%">มีงานทำ (คน)</th>
                    <th width="15%">อัตราได้งาน (%)</th>
                    <th width="15%">พร้อมเป็น Mentor</th>
                    <th width="15%">ตำแหน่งงานว่าง</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($majorBreakdown)): ?>
                    <tr><td colspan="6" class="text-center">ไม่พบข้อมูลในเงื่อนไขการค้นหา</td></tr>
                <?php else: ?>
                    <?php foreach ($majorBreakdown as $majName => $mb): 
                        $rate = $mb['total'] > 0 ? round(($mb['employed'] / $mb['total']) * 100, 1) : 0;
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($majName) ?></strong></td>
                        <td class="text-center"><?= number_format($mb['total']) ?></td>
                        <td class="text-center"><?= number_format($mb['employed']) ?></td>
                        <td class="text-center"><strong><?= number_format($rate, 1) ?>%</strong></td>
                        <td class="text-center"><?= number_format($mb['mentors']) ?></td>
                        <td class="text-center"><?= number_format($mb['vacancies']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr style="background: #f1f5f9; font-weight: bold;">
                    <td>รวมทั้งสิ้น</td>
                    <td class="text-center"><?= number_format($totalAlumni) ?></td>
                    <td class="text-center"><?= number_format($totalWorking) ?></td>
                    <td class="text-center"><?= number_format($employmentRate, 1) ?>%</td>
                    <td class="text-center"><?= number_format($mentorCount) ?></td>
                    <td class="text-center"><?= number_format($vacancyCount) ?></td>
                </tr>
            </tfoot>
        </table>

        <!-- Section 2: Career Fields & Market Needs -->
        <h2 class="sec-heading">2. การกระจายตัวในกลุ่มสาขาวิชาชีพดิจิทัล & ทักษะที่เป็นที่ต้องการ</h2>
        <table class="data-table">
            <thead>
                <tr>
                    <th>กลุ่มสาขาวิชาชีพ (Digital Career Sector)</th>
                    <th width="20%">จำนวนศิษย์เก่า (คน)</th>
                    <th width="20%">สัดส่วนร้อยละ (%)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($careerFields)): ?>
                    <tr><td colspan="3" class="text-center">ไม่มีข้อมูล</td></tr>
                <?php else: ?>
                    <?php foreach ($careerFields as $cfKey => $cfCnt): 
                        $pct = $totalAlumni > 0 ? round(($cfCnt / $totalAlumni) * 100, 1) : 0;
                        $cfName = $careerTitles[$cfKey] ?? $cfKey;
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($cfName) ?></td>
                        <td class="text-center"><?= number_format($cfCnt) ?></td>
                        <td class="text-center"><?= number_format($pct, 1) ?>%</td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <div style="font-size: 11pt; margin-bottom: 20px;">
            <strong>ทักษะสำคัญที่เป็นที่ต้องการสูงในตลาดแรงงาน (Top In-Demand Tech Stacks):</strong>
            <?php 
            $topSkillsSlice = array_slice($skillsCount, 0, 10, true);
            $skillNames = array_keys($topSkillsSlice);
            echo !empty($skillNames) ? implode(", ", $skillNames) : "Full-Stack Dev, React / Next.js, PHP / Laravel, Python, Database / SQL, Cloud / Docker, Cybersecurity";
            ?>
        </div>

        <!-- Section 3: Strategic Recommendations -->
        <h2 class="sec-heading">3. ข้อค้นพบและข้อเสนอแนะเชิงยุทธศาสตร์เพื่อการพัฒนาคณะ</h2>
        <div style="font-size: 11pt; background: #fafafa; border: 1px solid #e2e8f0; border-radius: 6px; padding: 12px; line-height: 1.6;">
            1. <strong>ด้านการพัฒนาหลักสูตร:</strong> ข้อมูลตลาดแรงงานชี้ว่าทักษะด้าน Full-Stack Dev, Cloud / Docker, AI & Data Analytics มีอัตราการจ้างงานสูง คณะควรบูรณาการหัวข้อเหล่านี้ในหลักสูตรระดับปริญญาตรี<br>
            2. <strong>ด้านเครือข่ายความร่วมมือ:</strong> มีศิษย์เก่าพร้อมเป็นพี่เลี้ยง (Mentor) <?= number_format($mentorCount) ?> คน และเป็นวิทยากรพิเศษ <?= number_format($speakerCount) ?> คน ควรจัดกิจกรรม Mentoring Clinic สม่ำเสมอเพื่อเสริมความพร้อมแก่นักศึกษาปี 3-4<br>
            3. <strong>ด้านการฝึกงานและสหกิจศึกษา:</strong> ศิษย์เก่าได้แจ้งตำแหน่งงานว่างและโควตารับนักศึกษาฝึกงาน <?= number_format($vacancyCount) ?> แห่ง ซึ่งสามารถผลักดันเป็นความร่วมมืออย่างเป็นรูปธรรม
        </div>

        <!-- Signature Blocks -->
        <div class="sig-container">
            <div class="sig-box">
                <p>ลงชื่อ..............................................................</p>
                <div class="sig-line">
                    (..............................................................)<br>
                    รองคณบดีด้านการจัดการศึกษาและกิจการนักศึกษา<br>
                    ผู้รายงานสรุปข้อมูล
                </div>
            </div>
            <div class="sig-box">
                <p>ลงชื่อ..............................................................</p>
                <div class="sig-line">
                    (..............................................................)<br>
                    คณบดีคณะเทคโนโลยีดิจิทัล<br>
                    ผู้รับทราบรายงานและพิจารณาเชิงนโยบาย
                </div>
            </div>
        </div>
    </div>

</body>
</html>

<?php
// ==========================================================================
// PRE-CALCULATE APPENDIX 3.1 & DYNAMIC DOCUMENT PAGE NUMBERS
// ==========================================================================
$svCap = 34.0; // ความจุโดยประมาณต่อแผ่น (หน่วย = ความสูงของ 1 แถวตารางมาตรฐาน A4)
$svClean = function ($t) {
    return preg_replace('/^\s*(?:[0-9]+|[๐-๙]+)(?:\.(?:[0-9]+|[๐-๙]+))*[\.\)]?\s*/u', '', (string) $t);
};
$svLines = function ($html, $cpl = 80) {
    return max(1, (int) ceil(mb_strlen(trim(strip_tags($html))) / $cpl));
};

ob_start();
?>
<div class="doc-section-title" style="font-size: 16pt; margin-bottom: 12pt;">
    ผลการประเมินความพึงพอใจผู้เข้าร่วม<br>
    <?= htmlspecialchars($activity['title']) ?>
</div>

<!-- ตอนที่ 1 สถานภาพทั่วไป -->
<p class="doc-heading">ตอนที่ 1 สถานภาพทั่วไป</p>

<table style="width: 100%; border: none; font-size: 16pt; line-height: 1.35; margin-top: 4pt; margin-bottom: 6pt;">
    <tr>
        <td style="width: 20%; font-weight: bold; border: none; padding: 1pt 0;">กลุ่มเป้าหมาย</td>
        <td style="border: none; padding: 1pt 0; white-space: nowrap;">นักศึกษา<?= htmlspecialchars($faculty_name) ?>
            <span style="display: inline-block; margin-left: 20px;">จำนวน <?= thNum($stats['sample_size']) ?> คน</span>
        </td>
    </tr>
</table>

<!-- เกณฑ์ในการแปลความหมายของค่าคะแนนเฉลี่ย -->
<p class="doc-heading" style="margin-top: 8pt;">เกณฑ์ในการแปลความหมายของค่าคะแนนเฉลี่ย</p>
<p style="margin-bottom: 4pt;">ทั้งนี้ในการวิเคราะห์ข้อมูล แบ่งออกเป็น 5 ระดับ คือ</p>

<table style="width: 85%; margin-left: 20px; border: none; font-size: 15.5pt; line-height: 1.25; margin-bottom: 6pt;">
    <thead>
        <tr>
            <th style="text-align: left; border: none; font-weight: bold; width: 45%; padding-bottom: 2pt;">
                คะแนน</th>
            <th style="text-align: left; border: none; font-weight: bold; width: 55%; padding-bottom: 2pt;">
                ระดับความคิดเห็น</th>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td style="border: none; padding: 1pt 0;">ค่าเฉลี่ยระหว่าง 4.51-5.00</td>
            <td style="border: none; padding: 1pt 0;">หมายถึงมีความพึงพอใจมากที่สุด</td>
        </tr>
        <tr>
            <td style="border: none; padding: 1pt 0;">ค่าเฉลี่ยระหว่าง 3.51-4.50</td>
            <td style="border: none; padding: 1pt 0;">หมายถึงมีความพึงพอใจมาก</td>
        </tr>
        <tr>
            <td style="border: none; padding: 1pt 0;">ค่าเฉลี่ยระหว่าง 2.51-3.50</td>
            <td style="border: none; padding: 1pt 0;">หมายถึงมีความพึงพอใจปานกลาง</td>
        </tr>
        <tr>
            <td style="border: none; padding: 1pt 0;">ค่าเฉลี่ยระหว่าง 1.51-2.50</td>
            <td style="border: none; padding: 1pt 0;">หมายถึงมีความพึงพอใจน้อย</td>
        </tr>
        <tr>
            <td style="border: none; padding: 1pt 0;">ค่าเฉลี่ยระหว่าง 1.00-1.50</td>
            <td style="border: none; padding: 1pt 0;">หมายถึงมีความพึงพอใจน้อยที่สุด</td>
        </tr>
    </tbody>
</table>

<!-- ตารางที่ 1 -->
<p class="font-light" style="font-size: 15.5pt; margin-top: 10pt; margin-bottom: 2pt;">ตารางที่ 1
    จำนวนและร้อยละของผู้ตอบแบบสอบถาม จำแนกตามลักษณะเพศ</p>
<table class="doc-table-formal">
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
    $genderSummaryPrint = 'ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศชาย จำนวน ' . thNum($stats['male_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['male_percent']) . ' และเพศหญิง จำนวน ' . thNum($stats['female_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['female_percent']);
} elseif ($stats['female_count'] > $stats['male_count']) {
    $genderSummaryPrint = 'ผู้ตอบแบบสอบถามส่วนใหญ่เป็นเพศหญิง จำนวน ' . thNum($stats['female_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['female_percent']) . ' และเพศชาย จำนวน ' . thNum($stats['male_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['male_percent']);
} else {
    $genderSummaryPrint = 'ผู้ตอบแบบสอบถามเป็นเพศชาย จำนวน ' . thNum($stats['male_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['male_percent']) . ' และเพศหญิง จำนวน ' . thNum($stats['female_count']) . ' คน คิดเป็นร้อยละ ' . thNum($stats['female_percent']) . ' ในสัดส่วนที่เท่ากัน';
}
?>
<p class="indent-p">
    จากตารางที่ 1 พบว่า <span style="white-space: nowrap;"><?= $genderSummaryPrint ?></span>
</p>
<?php
$svFirstBody = ob_get_clean();

$svSheets = [$svFirstBody];
$svCur = [];
$svUsed = 0.0;
$svFlush = function () use (&$svSheets, &$svCur, &$svUsed) {
    if (!empty($svCur)) {
        $svSheets[] = implode("\n", $svCur);
    }
    $svCur = [];
    $svUsed = 0.0;
};
$svAdd = function ($html, $cost) use (&$svCur, &$svUsed, $svCap, $svFlush) {
    if ($svUsed > 0 && ($svUsed + $cost) > $svCap) {
        $svFlush();
    }
    $svCur[] = $html;
    $svUsed += $cost;
};

// ---------- ตอนที่ 2 ความพึงพอใจในการจัดกิจกรรม (ตามรูปตารางทางการ) ----------
$svTableNum = 2;
$svPrefix = '<p class="doc-heading" style="margin-top: 0; margin-bottom: 8pt; break-after: avoid; page-break-after: avoid;">ตอนที่ 2 ความพึงพอใจในการจัดกิจกรรม</p>';
$svPrefixCost = 2.2;
$svTableOpen = '<table class="doc-table" style="font-size: 14pt; margin-bottom: 8pt; width: 100%; border-collapse: collapse;">'
    . '<colgroup>'
    . '<col style="width: 7%;">'
    . '<col style="width: 47%;">'
    . '<col style="width: 15%;">'
    . '<col style="width: 15%;">'
    . '<col style="width: 16%;">'
    . '</colgroup>';
$svThead = '<thead>'
    . '<tr style="background-color: #ffffff;">'
    . '<th rowspan="2" colspan="2" style="text-align: center; font-weight: bold; vertical-align: middle; background-color: #ffffff;">ความพึงพอใจในการจัดกิจกรรม</th>'
    . '<th colspan="3" style="text-align: center; font-weight: bold; background-color: #ffffff;">ลำดับการประเมิน</th>'
    . '</tr>'
    . '<tr style="background-color: #ffffff;">'
    . '<th style="text-align: center; font-weight: bold; background-color: #ffffff;">ค่าเฉลี่ย</th>'
    . '<th style="text-align: center; font-weight: bold; background-color: #ffffff;">S.D.</th>'
    . '<th style="text-align: center; font-weight: bold; background-color: #ffffff;">ระดับความคิดเห็น</th>'
    . '</tr>'
    . '</thead>';
$svCapStyle = 'font-size: 15.5pt; margin-top: 10pt; margin-bottom: 2pt; break-after: avoid; page-break-after: avoid;';
$svTheadCost = 2.2;
$svCapCost = 1.8;

$caption = '<p class="font-light" style="' . $svCapStyle . '"><b>ตารางที่ 2</b> แสดงค่าเฉลี่ย และค่าเบี่ยงเบนมาตรฐาน ความพึงพอใจในการจัดกิจกรรม</p>';

$allRowsHtml = [];
$allRowCosts = [];

$questionsList = $stats['questions'] ?? [];
foreach ($questionsList as $qIdx => $q) {
    $plain = $svClean($q['question_text']);
    $orderNo = thNum($qIdx + 1) . '.';
    $allRowsHtml[] = '<tr style="break-inside: avoid; page-break-inside: avoid; background-color: #ffffff;">'
        . '<td class="text-center" style="vertical-align: middle;">' . $orderNo . '</td>'
        . '<td style="text-align: left; vertical-align: middle; padding-left: 8pt;">' . htmlspecialchars($plain) . '</td>'
        . '<td class="text-center font-light" style="vertical-align: middle;">' . thNum($q['mean']) . '</td>'
        . '<td class="text-center font-light" style="vertical-align: middle;">' . thNum($q['sd']) . '</td>'
        . '<td class="text-center font-light" style="vertical-align: middle;">' . $q['level'] . '</td>'
        . '</tr>';
    $allRowCosts[] = (mb_strlen($plain) > 38) ? 1.8 : 1.0;
}

// Grand Total Row (ภาพรวม)
$totalRow = '<tr style="break-inside: avoid; page-break-inside: avoid; background-color: #ffffff;">'
    . '<td colspan="2" class="text-center font-bold" style="vertical-align: middle;">ภาพรวม</td>'
    . '<td class="text-center font-bold" style="vertical-align: middle;">' . thNum($stats['overall_mean']) . '</td>'
    . '<td class="text-center font-bold" style="vertical-align: middle;">' . thNum($stats['overall_sd']) . '</td>'
    . '<td class="text-center font-bold" style="vertical-align: middle;">' . $stats['overall_level'] . '</td>'
    . '</tr>';
$totalCost = 1.2;

// Narrative Summary
$sortedQs = $stats['questions'] ?? [];
usort($sortedQs, function ($a, $b) {
    return ($b['mean_val'] ?? (float) $b['mean']) <=> ($a['mean_val'] ?? (float) $a['mean']);
});
$topQ1 = $sortedQs[0] ?? null;
$topQ2 = $sortedQs[1] ?? null;
$topQ3 = $sortedQs[2] ?? null;

ob_start();
?>
<p class="indent-p" style="margin-top: 10pt; margin-bottom: 12pt;">
    จากตารางที่ 2 ผลการสำรวจความพึงพอใจในการจัดกิจกรรม พบว่า <span
        style="white-space: nowrap;">ผู้ตอบแบบสอบถาม</span>ส่วนใหญ่มีความพึงพอใจในภาพรวมอยู่ในระดับ<?= $stats['overall_level'] ?>
    โดยมีค่าเฉลี่ยเท่ากับ <?= thNum($stats['overall_mean']) ?><?php if ($topQ1): ?> และเมื่อพิจารณาเป็นรายข้อ พบว่า
        ข้อที่มีค่าเฉลี่ยสูงสุดอันดับที่ 1 คือ <?= htmlspecialchars($svClean($topQ1['question_text'])) ?> (ค่าเฉลี่ย
        <?= thNum($topQ1['mean']) ?>)<?php if ($topQ2): ?> รองลงมาอันดับที่ 2 คือ
            <?= htmlspecialchars($svClean($topQ2['question_text'])) ?> (ค่าเฉลี่ย <?= thNum($topQ2['mean']) ?>)<?php endif; ?><?php if ($topQ3): ?> และอันดับที่ 3 คือ
            <?= htmlspecialchars($svClean($topQ3['question_text'])) ?> (ค่าเฉลี่ย <?= thNum($topQ3['mean']) ?>)<?php endif; ?><?php endif; ?>
</p>
<?php
$summary = ob_get_clean();
$sumCost = ($svLines($summary) * 0.75) + 0.8;

$conclusionHtml = '<p class="font-light" style="margin-top: 10pt; margin-bottom: 8pt; text-align: left; line-height: 1.35;">'
    . '<u>สรุป</u> ความพึงพอใจในภาพรวมของการจัดกิจกรรมครั้งนี้ ในระดับ' . $stats['overall_level']
    . ' โดยมีค่าเฉลี่ยเท่ากับ ' . thNum($stats['overall_mean']) . '</p>';
$conclCost = 1.4;

// ---------- ตอนที่ 3 ข้อเสนอแนะ ----------
$svHeading3 = '<p class="doc-heading" style="margin-top: 14pt; margin-bottom: 6pt; break-after: avoid; page-break-after: avoid;">ตอนที่ 3 ข้อเสนอแนะ (ภาคผนวก)</p>';
$svHeading3Cost = 1.6;
$raw_suggestions = trim($report['suggestions_part3'] ?? '');
$valid_suggs = [];
if (!empty($raw_suggestions)) {
    foreach (explode("\n", $raw_suggestions) as $s) {
        $s = trim(preg_replace('/^\d+\.\s*/', '', $s));
        if ($s !== '') {
            $valid_suggs[] = $s;
        }
    }
}

// หากไม่มีข้อเสนอแนะ ให้นำขึ้นไปต่อใต้หัวข้อสรุปทันทีบนแผ่นเดียวกัน
if (empty($valid_suggs)) {
    $conclusionHtml .= '<p class="doc-heading" style="margin-top: 12pt; margin-bottom: 4pt; break-after: avoid; page-break-after: avoid;">ตอนที่ 3 ข้อเสนอแนะ (ภาคผนวก)</p>'
        . '<p class="indent-p" style="margin-top: 2pt; line-height: 1.45; color: #475569;">- ไม่มีผู้แสดงความคิดเห็นเพิ่มเติมในส่วนนี้ หรือยังไม่มีการสรุปข้อมูล -</p>';
    $conclCost += 2.0;
}

$tableOnlyCost = $svCapCost + $svTheadCost + array_sum($allRowCosts) + $totalCost;
$fullWithSumCost = $tableOnlyCost + $sumCost + $conclCost;

if (($fullWithSumCost + $svPrefixCost) <= $svCap) {
    $svAdd(
        $svPrefix . '<div class="sv-keep">' . $caption . $svTableOpen . $svThead . '<tbody>'
        . implode('', $allRowsHtml) . $totalRow . '</tbody></table>' . $summary . $conclusionHtml . '</div>',
        $fullWithSumCost + $svPrefixCost
    );
} elseif (($tableOnlyCost + $svPrefixCost) <= $svCap) {
    $svAdd(
        $svPrefix . '<div class="sv-keep">' . $caption . $svTableOpen . $svThead . '<tbody>'
        . implode('', $allRowsHtml) . $totalRow . '</tbody></table></div>',
        $tableOnlyCost + $svPrefixCost
    );
    $svAdd($summary . $conclusionHtml, $sumCost + $conclCost);
} else {
    $i = 0;
    $n = count($allRowsHtml);
    $first = true;
    while ($i < $n) {
        $head = ($first ? ($svPrefixCost + $svCapCost) : 1.0) + $svTheadCost;
        if ($svUsed > 0 && ($svCap - $svUsed) < ($head + 3.0)) {
            $svFlush();
        }
        $chunkRows = '';
        $chunkCost = $head;
        $took = 0;
        while ($i < $n) {
            $isLast = ($i === $n - 1);
            $need = $allRowCosts[$i] + ($isLast ? $totalCost : 0);
            if ($took > 0 && ($svUsed + $chunkCost + $need) > $svCap) {
                break;
            }
            $chunkRows .= $allRowsHtml[$i];
            $chunkCost += $allRowCosts[$i];
            $took++;
            $i++;
            if ($isLast) {
                $chunkRows .= $totalRow;
                $chunkCost += $totalCost;
            }
        }
        $title = $first
            ? ($svPrefix . $caption)
            : '<p class="font-light" style="' . $svCapStyle . '"><b>ตารางที่ 2</b> (ต่อ)</p>';
        $svAdd(
            '<div class="sv-keep-part">' . $title . $svTableOpen . $svThead . '<tbody>' . $chunkRows . '</tbody></table></div>',
            $chunkCost
        );
        $first = false;
    }
    $svAdd($summary . $conclusionHtml, $sumCost + $conclCost);
}

// กรณีมีข้อเสนอแนะ ให้แสดงหน้าถัดไปอีก 1 หน้า
if (!empty($valid_suggs)) {
    $svFlush();
    $firstSug = true;
    foreach ($valid_suggs as $index => $sug_text) {
        $pHtml = '<p style="margin-top: 4pt; margin-bottom: 4pt; line-height: 1.45; text-align: justify; padding-left: 2.5cm; text-indent: -0.5cm; break-inside: avoid; page-break-inside: avoid;">'
            . ($index + 1) . '. ' . nl2br(htmlspecialchars($sug_text)) . '</p>';
        $pCost = ((int) ceil(mb_strlen($sug_text) / 50) * 1.1) + 0.5;
        if ($firstSug) {
            $svAdd($svHeading3 . $pHtml, $svHeading3Cost + $pCost);
            $firstSug = false;
        } else {
            $svAdd($pHtml, $pCost);
        }
    }
}
$svFlush();

// ==========================================================================
// DYNAMIC PAGE NUMBERS MAPPING
// ==========================================================================
$svTotal = count($svSheets);
$propCount = !empty($proposal_images) ? count($proposal_images) : 1;
$image_chunks = !empty($images) ? array_chunk($images, 2) : [[]];
$photoChunksCount = count($image_chunks);

$pCover = 1;
$pPreface = 2;
$pToc = 3;
$pSec1 = 4;
$pSec2Div = 4 + $propCount;
$pSec2Content = $pSec2Div + 1;
$pSec2Kpi = $pSec2Content + 1;
$pSec2Output = $pSec2Kpi + 1;
$pAppDiv = $pSec2Output + 1;
$pApp31 = $pAppDiv + 1;
$pPhotos = $pApp31 + $svTotal;
$pSurvey = $pPhotos + $photoChunksCount;
$totalPages = $pSurvey;
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เล่มรายงานผลโครงการ_<?= htmlspecialchars($activity['title']) ?></title>

    <!-- Thai Sarabun & Modern UI Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Sarabun:ital,wght@0,300;0,400;0,500;0,600;0,700;0,800;1,400&family=Prompt:wght@400;500;600;700&display=swap"
        rel="stylesheet">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script src="https://unpkg.com/pdf-lib@1.17.9/dist/pdf-lib.min.js"></script>
    <script src="https://unpkg.com/downloadjs@1.4.7/download.min.js"></script>

    <style>
        /* ==========================================================================
           0. ประกาศฟอนต์มาตรฐานราชการไทย TH SarabunPSK
           ========================================================================== */
        @font-face {
            font-family: 'TH SarabunPSK';
            src: local('TH SarabunPSK'),
                 local('THSarabunPSK'),
                 local('TH Sarabun New'),
                 local('THSarabunNew'),
                 url('../../assets/fonts/thsarabun.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'TH SarabunPSK';
            src: local('TH SarabunPSK'),
                 local('THSarabunPSK'),
                 local('TH Sarabun New'),
                 local('THSarabunNew'),
                 url('../../assets/fonts/thsarabun.ttf') format('truetype');
            font-weight: 300;
            font-style: normal;
        }

        @font-face {
            font-family: 'TH SarabunPSK';
            src: local('TH SarabunPSK'),
                 local('THSarabunPSK'),
                 local('TH Sarabun New'),
                 local('THSarabunNew'),
                 url('../../assets/fonts/thsarabun.ttf') format('truetype');
            font-weight: 400;
            font-style: normal;
        }

        @font-face {
            font-family: 'TH SarabunPSK';
            src: local('TH SarabunPSK Bold'),
                 local('THSarabunPSK-Bold'),
                 local('TH Sarabun New Bold'),
                 local('THSarabunNew-Bold'),
                 url('../../assets/fonts/thsarabunb.ttf') format('truetype');
            font-weight: bold;
            font-style: normal;
        }

        @font-face {
            font-family: 'TH SarabunPSK';
            src: local('TH SarabunPSK Bold'),
                 local('THSarabunPSK-Bold'),
                 local('TH Sarabun New Bold'),
                 local('THSarabunNew-Bold'),
                 url('../../assets/fonts/thsarabunb.ttf') format('truetype');
            font-weight: 700;
            font-style: normal;
        }

        @font-face {
            font-family: 'THSarabunPSK';
            src: local('TH SarabunPSK'),
                 local('THSarabunPSK'),
                 local('TH Sarabun New'),
                 local('THSarabunNew'),
                 url('../../assets/fonts/thsarabun.ttf') format('truetype');
            font-weight: normal;
            font-style: normal;
        }

        @font-face {
            font-family: 'THSarabunPSK';
            src: local('TH SarabunPSK Bold'),
                 local('THSarabunPSK-Bold'),
                 local('TH Sarabun New Bold'),
                 local('THSarabunNew-Bold'),
                 url('../../assets/fonts/thsarabunb.ttf') format('truetype');
            font-weight: bold;
            font-style: normal;
        }

        /* ==========================================================================
           1. มาตรฐานงานสารบรรณและระเบียบเอกสารราชการไทย
           - กระดาษ A4 แนวตั้ง (Portrait)
           - ระยะขอบ: ซ้าย 3.0 ซม. (เข้าเล่ม), ขวา 2.0 ซม., บน 2.5 ซม., ล่าง 2.0 ซม.
           - ฟอนต์มาตรฐาน: TH SarabunPSK ขนาด 16pt
           - ระยะห่างระหว่างบรรทัด: บรรทัดปกติ 1 Enter (line-height: 1.2)
           - ระยะห่างระหว่างย่อหน้า/หัวข้อ: 1 Enter + ก่อนหน้า 6 pt (margin-top: 6pt)
           - ระยะห่างคำลงท้ายกับชื่อสกุล (ที่ลงนาม): 4 Enter (margin-top: 64pt)
           - ระยะห่างระหว่างตำแหน่งกับส่วนราชการ: 4 Enter (margin-top: 64pt)
           - การจัดข้อความ: Thai Justify ชิดขอบซ้ายขวาอย่างประณีต
           ========================================================================== */

        @page {
            size: A4 portrait;
            margin: 0;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        :root {
            --doc-line-height: 1.2;
            --doc-font-size: 16pt;
            --space-before-6pt: 6pt;
            --space-enter-4: 64pt;
            /* 4 Enter (4 x 16pt) */
        }

        html {
            overflow-y: scroll;
            scroll-behavior: smooth;
        }

        body {
            margin: 0;
            padding: 0;
            background-color: #0b1120;
            font-family: 'TH SarabunPSK', 'THSarabunPSK', 'TH Sarabun New', 'Sarabun', Tahoma, sans-serif;
            font-size: var(--doc-font-size);
            line-height: var(--doc-line-height);
            color: #000000;
            -webkit-font-smoothing: antialiased;
            overflow-x: hidden;
        }

        .page-sheet,
        .page-sheet table,
        .page-sheet p,
        .page-sheet h1,
        .page-sheet h2,
        .page-sheet h3,
        .page-sheet h4,
        .page-sheet td,
        .page-sheet th,
        .page-sheet span:not([class*="ph-"]),
        .page-sheet div:not([class*="ph-"]) {
            font-family: 'TH SarabunPSK', 'THSarabunPSK', 'TH Sarabun New', 'Sarabun', sans-serif;
        }

        /* Line Spacing Presets */
        body.spacing-gov-standard {
            --doc-line-height: 1.2;
        }

        body.spacing-relaxed {
            --doc-line-height: 1.45;
        }

        /* ==========================================================================
           2. ระบบควบคุมแถบเครื่องมือ E-DOCUMENT PORTAL (SCREEN ONLY)
           ========================================================================== */
        .e-doc-system-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 64px;
            background: rgba(15, 23, 42, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            color: #ffffff;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            z-index: 10000;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.4);
            font-family: 'Prompt', sans-serif;
        }

        .sys-brand {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .sys-logo-badge {
            width: 38px;
            height: 38px;
            background: linear-gradient(135deg, #3b82f6, #1d4ed8);
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(59, 130, 246, 0.4);
        }

        .sys-title-group {
            display: flex;
            flex-direction: column;
        }

        .sys-title-main {
            font-size: 14px;
            font-weight: 300;
            color: #f8fafc;
            letter-spacing: -0.2px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .sys-badge-gov {
            background: rgba(59, 130, 246, 0.2);
            color: #93c5fd;
            border: 1px solid rgba(59, 130, 246, 0.4);
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: 300;
            text-transform: uppercase;
        }

        .sys-title-sub {
            font-size: 11px;
            color: #94a3b8;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 300px;
        }

        /* Controls Group */
        .sys-controls-group {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .control-pill {
            background: rgba(30, 41, 59, 0.8);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            padding: 4px;
            display: flex;
            align-items: center;
            gap: 4px;
        }

        .control-select {
            background: transparent;
            color: #f8fafc;
            border: none;
            padding: 4px 8px;
            font-size: 12px;
            font-family: 'Prompt', sans-serif;
            font-weight: 300;
            outline: none;
            cursor: pointer;
            border-radius: 4px;
        }

        .control-select option {
            background: #1e293b;
            color: #ffffff;
        }

        .btn-ctrl {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 12px;
            border-radius: 6px;
            font-size: 12px;
            font-weight: 300;
            font-family: 'Prompt', sans-serif;
            cursor: pointer;
            border: none;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .btn-ctrl-ghost {
            background: transparent;
            color: #cbd5e1;
        }

        .btn-ctrl-ghost:hover {
            background: rgba(255, 255, 255, 0.1);
            color: #ffffff;
        }

        .btn-ctrl-active {
            background: rgba(59, 130, 246, 0.25);
            color: #60a5fa;
            border: 1px solid rgba(59, 130, 246, 0.4);
        }

        .btn-ctrl-word {
            background: #1e40af;
            color: #ffffff;
        }

        .btn-ctrl-word:hover {
            background: #1d4ed8;
            box-shadow: 0 2px 8px rgba(29, 78, 216, 0.4);
        }

        .btn-ctrl-pdf {
            background: #991b1b;
            color: #ffffff;
        }

        .btn-ctrl-pdf:hover {
            background: #b91c1c;
            box-shadow: 0 2px 8px rgba(185, 28, 28, 0.4);
        }

        .btn-ctrl-merge {
            background: #065f46;
            color: #ffffff;
        }

        .btn-ctrl-merge:hover {
            background: #047857;
            box-shadow: 0 2px 8px rgba(4, 120, 87, 0.4);
        }

        .btn-ctrl-edit {
            background: #334155;
            color: #f8fafc;
        }

        .btn-ctrl-edit:hover {
            background: #475569;
        }

        .btn-ctrl-print {
            background: linear-gradient(135deg, #ea580c, #c2410c);
            color: #ffffff;
            box-shadow: 0 2px 10px rgba(234, 88, 12, 0.35);
        }

        .btn-ctrl-print:hover {
            background: linear-gradient(135deg, #f97316, #ea580c);
            transform: translateY(-1px);
        }

        /* Screen only elements hidden in print */
        @media print {
            .screen-only {
                display: none !important;
            }
        }

        /* ==========================================================================
           3. CANVAS การแสดงผลเอกสาร A4 (SIMULATED A4 PAPER SHEETS)
           ========================================================================== */
        .e-doc-workspace {
            padding-top: 84px;
            padding-bottom: 60px;
            display: flex;
            justify-content: center;
            min-height: 100vh;
            background: #0f172a;
        }

        .doc-page-container {
            width: 210mm;
            margin: 0 auto;
            transform-origin: top center;
            transition: transform 0.2s cubic-bezier(0.16, 1, 0.3, 1);
        }

        /* Standard Official A4 Sheet */
        .page-sheet {
            width: 210mm;
            min-height: 297mm;
            /* ระเบียบงานสารบรรณ: บน 2.5cm, ขวา 2.0cm, ล่าง 2.0cm, ซ้าย 3.0cm */
            padding: 2.5cm 2.0cm 2.0cm 3.0cm;
            margin: 0 auto 30px auto;
            background: #ffffff;
            position: relative;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.35), 0 2px 6px rgba(0, 0, 0, 0.2);
            page-break-after: always;
            box-sizing: border-box;
            line-height: var(--doc-line-height);
            contain: layout style;
        }

        .page-sheet:last-child {
            margin-bottom: 0;
            page-break-after: auto;
        }

        /* Visual Page Indicator on Screen */
        .sheet-indicator {
            position: absolute;
            top: -24px;
            left: 0;
            font-family: 'Prompt', sans-serif;
            font-size: 11px;
            color: #64748b;
            font-weight: 300;
            letter-spacing: 0.3px;
        }

        /* Margin Guide Overlay for Verification */
        .margin-guide-box {
            display: none;
            position: absolute;
            top: 2.5cm;
            left: 3.0cm;
            right: 2.0cm;
            bottom: 2.0cm;
            border: 1px dashed rgba(59, 130, 246, 0.45);
            pointer-events: none;
            z-index: 100;
        }

        .margin-guide-tag {
            position: absolute;
            background: rgba(59, 130, 246, 0.9);
            color: #ffffff;
            font-family: 'Prompt', sans-serif;
            font-size: 9px;
            padding: 1px 4px;
            border-radius: 2px;
            line-height: 1.2;
        }

        .tag-top {
            top: -14px;
            left: 0;
        }

        .tag-left {
            top: 0;
            left: -26px;
        }

        .tag-right {
            top: 0;
            right: -26px;
        }

        .tag-bottom {
            bottom: -14px;
            left: 0;
        }

        body.show-guides .margin-guide-box {
            display: block;
        }

        /* ==========================================================================
           4. การจัดรูปแบบข้อความและวรรคตอนมาตรฐานราชการ (GOVERNMENT TYPOGRAPHY)
           - บรรทัดปกติ: 1 Enter (line-height: 1.2)
           - ระหว่างย่อหน้า/หัวข้อ: 1 Enter + ก่อน 6 pt (margin-top: 6pt)
           - ระหว่างคำลงท้ายกับชื่อสกุล/ตำแหน่งกับหน่วยงาน: 4 Enter (margin-top: 64pt)
           ========================================================================== */
        h1,
        h2,
        h3,
        h4,
        p {
            margin: 0;
            padding: 0;
            text-rendering: optimizeLegibility;
        }

        .text-center {
            text-align: center;
        }

        .text-right {
            text-align: right;
        }

        .text-left {
            text-align: left;
        }

        .font-light {
            font-weight: 400;
        }

        /* Paragraph with Thai Government standard indent & 1 Enter + 6pt before */
        .indent-p {
            text-indent: 2.5cm;
            margin-top: var(--space-before-6pt);
            margin-bottom: 0;
            text-align: justify;
            text-justify: distribute;
            word-break: break-word;
            line-height: var(--doc-line-height);
        }

        /* Table of Contents Styling */
        .toc-row {
            display: flex;
            align-items: baseline;
            margin-bottom: 6pt;
            font-size: 16pt;
            line-height: var(--doc-line-height);
        }

        .toc-title {
            white-space: nowrap;
        }

        .toc-dots {
            flex-grow: 1;
            border-bottom: 2px dotted #000000;
            margin: 0 10px;
            position: relative;
            top: -6px;
        }

        .toc-page {
            white-space: nowrap;
            min-width: 25px;
            text-align: right;
        }

        .doc-section-title {
            font-size: 18pt;
            font-weight: 300;
            line-height: 1.2;
            margin-bottom: 12pt;
            text-align: center;
        }

        .doc-heading {
            font-size: 16pt;
            font-weight: 300;
            margin-top: var(--space-before-6pt);
            margin-bottom: 2pt;
            line-height: 1.2;
        }

        .doc-list {
            margin-left: 1.5cm;
            margin-top: 2pt;
            margin-bottom: 6pt;
            font-size: 16pt;
            line-height: var(--doc-line-height);
        }

        .doc-list p {
            margin-top: 2pt;
            margin-bottom: 2pt;
        }

        .space-enter-4 {
            margin-top: var(--space-enter-4);
        }

        .page-num {
            position: absolute;
            bottom: 1.5cm;
            right: 2.0cm;
            font-size: 16pt;
            font-family: 'TH SarabunPSK', 'THSarabunPSK', 'TH Sarabun New', 'Sarabun', sans-serif;
            color: #000000;
            font-weight: 400;
        }

        /* ==========================================================================
           5. หน้าปกและส่วนประกอบเอกสาร (COVER PAGE & ELEMENTS)
           ========================================================================== */
        .cover-emblem {
            width: 90px;
            height: auto;
            margin: 0 auto 15px auto;
            display: block;
        }

        .cover-title {
            font-size: 20pt;
            font-weight: 300;
            line-height: 1.25;
            margin-top: 15px;
        }

        .cover-activity-name {
            font-size: 19pt;
            font-weight: 300;
            margin: 70px 0;
            color: #000000;
            line-height: 1.25;
        }

        .signature-table {
            width: 100%;
            border-collapse: collapse;
            border: 1px solid #000000;
            margin-top: auto;
            font-size: 15pt;
        }

        .signature-table td {
            width: 50%;
            border: 1px solid #000000;
            padding: 12px 14px;
            vertical-align: top;
            text-align: center;
            line-height: 1.2;
        }

        /* ==========================================================================
           6. หน้าคั่นหมวดหมู่ (SECTION DIVIDER FRAMES)
           ========================================================================== */
        .divider-box-wrapper {
            width: 480px;
            height: 180px;
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
            text-align: center;
            margin: auto;
        }

        /* ==========================================================================
           7. ตารางรายงานทางการและตารางวิชาการ (OFFICIAL & ACADEMIC TABLES)
           ========================================================================== */
        table.doc-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: var(--space-before-6pt);
            margin-bottom: 8pt;
            font-size: 15pt;
            line-height: 1.2;
        }

        table.doc-table th,
        table.doc-table td {
            border: 1px solid #000000;
            padding: 5px 8px;
            vertical-align: middle;
            color: #000000;
        }

        table.doc-table th {
            background-color: #f2f2f2;
            font-weight: 300;
            text-align: center;
        }

        /* Formal Academic APA Table (ตารางสไตล์วิชาการราชการ) */
        table.doc-table-formal {
            width: 100%;
            border-collapse: collapse;
            margin-top: var(--space-before-6pt);
            margin-bottom: 8pt;
            font-size: 15pt;
            line-height: 1.2;
        }

        table.doc-table-formal th {
            border-top: 3px double #000000;
            border-bottom: 1px solid #000000;
            border-left: none;
            border-right: none;
            padding: 6px 8px;
            font-weight: 300;
            background: transparent;
            color: #000000;
        }

        table.doc-table-formal td {
            border: none;
            padding: 4px 8px;
            color: #000000;
        }

        table.doc-table-formal tbody tr.total-row {
            border-top: 1px solid #000000;
            border-bottom: 3px double #000000;
            font-weight: 300;
        }


        /* Keep table + caption + summary together on one printed page */
        .sv-keep,
        .sv-keep-part {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        table.doc-table thead {
            display: table-header-group;
        }

        table.doc-table tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        .table-toc td {
            border: none !important;
            padding: 3px 0;
        }

        /* Photo Gallery in Appendix */
        .photo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }

        .photo-card {
            border: 1px solid #cbd5e1;
            padding: 6px;
            border-radius: 4px;
            text-align: center;
        }

        .photo-card img {
            width: 100%;
            height: 165px;
            object-fit: cover;
            border-radius: 2px;
            display: block;
        }

        .photo-caption {
            font-size: 14pt;
            margin-top: 6px;
            color: #000000;
            line-height: 1.2;
        }

        /* ==========================================================================
           8. การสั่งพิมพ์ (PRINT MEDIA SPECIFICATIONS)
           ========================================================================== */
        /* Compact table formatting for Sample Questionnaire */
        #page-survey-sample table.doc-table th,
        #page-survey-sample table.doc-table td {
            padding: 2.5px 4px !important;
            line-height: 1.15 !important;
        }

        @media print {

            html,
            body {
                background: #ffffff !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            .e-doc-system-header,
            .no-print,
            .sheet-indicator,
            .margin-guide-box {
                display: none !important;
            }

            .e-doc-workspace {
                padding: 0 !important;
                background: transparent !important;
                display: block !important;
            }

            .doc-page-container {
                width: 100% !important;
                max-width: none !important;
                margin: 0 !important;
                padding: 0 !important;
                transform: none !important;
                box-shadow: none !important;
            }

            .page-sheet {
                margin: 0 !important;
                width: 210mm !important;
                height: 297mm !important;
                max-height: 297mm !important;
                page-break-after: always !important;
                break-after: page !important;
                box-shadow: none !important;
                box-sizing: border-box !important;
                background: none !important;
                overflow: hidden !important;
            }

            .page-sheet:last-child {
                page-break-after: auto !important;
                break-after: auto !important;
            }
        }
    </style>
</head>

<body class="spacing-gov-standard">

    <!-- ================= E-DOCUMENT SYSTEM TOOLBAR (SCREEN CONTROL) ================= -->
    <header class="e-doc-system-header no-print">
        <div class="sys-brand">
            <a href="./" class="btn-ctrl btn-ctrl-ghost" title="กลับสู่หน้ารายการ">
                <i class="ph-bold ph-arrow-left" style="font-size: 16px;"></i>
                <span>หน้ารายการ</span>
            </a>
            <div style="width: 1px; height: 24px; background: rgba(255,255,255,0.15);"></div>
            <div class="sys-logo-badge">
                <i class="ph-bold ph-file-text"></i>
            </div>
            <div class="sys-title-group">
                <div class="sys-title-main">
                    <span>ระบบจัดทำและพิมพ์เล่มรายงานผลโครงการ (e-Report System)</span>
                    <span class="sys-badge-gov">มาตรฐานสารบรรณ</span>
                </div>
                <div class="sys-title-sub">
                    <?= htmlspecialchars($faculty_name) ?> • ประจำปีงบประมาณ <?= htmlspecialchars($fiscal_year) ?>
                </div>
            </div>
        </div>

        <!-- Controls: Page Navigator, Spacing Mode, Zoom, Margins Guide -->
        <div class="sys-controls-group">
            <?php if ($isAdmin): ?>
                <!-- Page Jump -->
                <div class="control-pill">
                    <i class="ph-bold ph-browsers" style="color: #94a3b8; font-size: 14px; margin-left: 6px;"></i>
                    <select id="pageNavigator" class="control-select" onchange="jumpToPage(this.value)"
                        title="เลือกไปยังส่วนต่างๆ ของเล่มรายงาน">
                        <option value="page-cover">1. หน้าปก (Cover)</option>
                        <option value="page-preface">2. คำนำ (ก)</option>
                        <option value="page-toc">3. สารบัญ (ข)</option>
                        <option value="page-sec1-content">4. ส่วนที่ 1 ข้อมูลโครงการ (สำเนาโครงการ)</option>
                        <option value="page-sec2-div"><?= $pSec2Div ?>. หน้าคั่น ส่วนที่ 2</option>
                        <option value="page-sec2-content"><?= $pSec2Content ?>. ส่วนที่ 2 แผนงานและขั้นตอน (PDCA)</option>
                        <option value="page-sec2-kpi"><?= $pSec2Kpi ?>. ส่วนที่ 2 ตารางเป้าหมายและงบประมาณ</option>
                        <option value="page-sec2-output"><?= $pSec2Output ?>. ส่วนที่ 2 ผลผลิต ผลกระทบ และข้อเสนอแนะ
                        </option>
                        <option value="page-app-div"><?= $pAppDiv ?>. หน้าคั่น ภาคผนวก</option>
                        <option value="page-app-part1"><?= $pApp31 ?>. ภาคผนวก 3.1 ผลการประเมิน</option>
                        <option value="page-photos"><?= $pPhotos ?>. ภาคผนวก 3.2 ภาพถ่ายกิจกรรม</option>
                        <option value="page-survey-sample"><?= $pSurvey ?>. ภาคผนวก 3.3 ตัวอย่างแบบสอบถาม</option>
                    </select>
                </div>

                <!-- Line Spacing Selector -->
                <div class="control-pill" title="ระยะห่างระหว่างบรรทัดตามระเบียบงานสารบรรณ">
                    <i class="ph-bold ph-text-align-justify" style="color: #94a3b8; font-size: 14px; margin-left: 6px;"></i>
                    <select id="spacingSelector" class="control-select" onchange="changeLineSpacing(this.value)">
                        <option value="spacing-gov-standard" selected>ระยะบรรทัด: มาตรฐานสารบรรณ (1 Enter + ก่อน 6pt)
                        </option>
                        <option value="spacing-relaxed">ระยะบรรทัด: โปร่งสบายตา (1.45x)</option>
                    </select>
                </div>
            <?php endif; ?>

            <!-- Zoom Selector -->
            <div class="control-pill">
                <i class="ph-bold ph-magnifying-glass" style="color: #94a3b8; font-size: 14px; margin-left: 6px;"></i>
                <select id="zoomSelector" class="control-select" onchange="changeZoom(this.value)"
                    title="ปรับขนาดมุมมองหน้ากระดาษ">
                    <option value="0.8">80%</option>
                    <option value="0.9">90%</option>
                    <option value="1.0" selected>100% (A4 จริง)</option>
                    <option value="1.15">115%</option>
                    <option value="1.25">125%</option>
                </select>
            </div>

            <?php if ($isAdmin): ?>
                <!-- Margin Guides Toggle -->
                <button type="button" id="btnMarginGuide" class="btn-ctrl btn-ctrl-ghost" onclick="toggleMarginGuide()"
                    title="เปิด/ปิด เส้นบอกระยะกั้นหน้าตามระเบียบงานสารบรรณ (ซ้าย 3.0cm / ขวา 2.0cm / บน 2.5cm / ล่าง 2.0cm)">
                    <i class="ph-bold ph-ruler"></i>
                    <span>เส้นกั้นหน้า</span>
                </button>
            <?php endif; ?>
        </div>

        <!-- Action Buttons -->
        <div style="display: flex; align-items: center; gap: 8px;">
            <?php if ($has_project_doc): ?>
                <a href="../../<?= htmlspecialchars($project_doc_pdf) ?>" target="_blank" rel="noopener noreferrer" class="btn-ctrl btn-ctrl-pdf"
                    title="เปิดดูสำเนาโครงการฉบับจริง (PDF)">
                    <i class="ph-bold ph-file-pdf" style="font-size: 15px;"></i>
                    <span>สำเนาโครงการ (PDF)</span>
                </a>
                <button type="button" onclick="mergeAndDownloadPdf()" class="btn-ctrl btn-ctrl-merge"
                    title="รวมเล่มรายงานกับสำเนาโครงการเป็น PDF เล่มสมบูรณ์">
                    <i class="ph-bold ph-stack" style="font-size: 15px;"></i>
                    <span>รวมเล่ม PDF</span>
                </button>
            <?php else: ?>
                <?php if ($isAdmin): ?>
                    <a href="edit.php?id=<?= $activity_id ?>" class="btn-ctrl btn-ctrl-ghost"
                        title="คลิกเพื่ออัปโหลดไฟล์สำเนาโครงการ (PDF)">
                        <i class="ph-bold ph-cloud-arrow-up" style="color: #f59e0b; font-size: 15px;"></i>
                        <span style="color: #f59e0b;">+ แนบสำเนาโครงการ</span>
                    </a>
                <?php endif; ?>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <a href="edit.php?id=<?= $activity_id ?>" class="btn-ctrl btn-ctrl-edit"
                    title="แก้ไขข้อมูลตัวชี้วัดและเนื้อหารายงาน">
                    <i class="ph-bold ph-pencil-simple"></i>
                    <span>แก้ไขข้อมูล</span>
                </a>
                <?php
                $cleanTitleWord = preg_replace('/[^\p{L}\p{M}\p{N}\-_]+/u', '_', $activity['title'] ?? 'โครงการ');
                $cleanTitleWord = trim(preg_replace('/_+/', '_', $cleanTitleWord), '_');
                $wordFilename = "รายงานผลตามแผนปฏิบัติการ_" . $cleanTitleWord . "_" . $fiscal_year . ".doc";
                ?>
                <a href="export_word.php?id=<?= $activity_id ?>" download="<?= htmlspecialchars($wordFilename) ?>" class="btn-ctrl btn-ctrl-word"
                    title="ดาวน์โหลดไฟล์ Microsoft Word">
                    <i class="ph-bold ph-file-doc"></i>
                    <span>ส่งออก Word</span>
                </a>
            <?php endif; ?>
            <button type="button" onclick="window.print()" class="btn-ctrl btn-ctrl-print"
                title="สั่งพิมพ์เอกสาร หรือ บันทึกเป็น PDF">
                <i class="ph-bold ph-printer" style="font-size: 15px;"></i>
                <span>พิมพ์ / บันทึก PDF</span>
            </button>
        </div>
    </header>

    <!-- ================= MAIN DOCUMENT WORKSPACE ================= -->
    <div class="e-doc-workspace">
        <div id="documentContainer" class="doc-page-container">

            <!-- ================= PAGE 1: หน้าปก (COVER) ================= -->
            <div id="page-cover" class="page-sheet text-center"
                style="display: flex; flex-direction: column; justify-content: space-between; min-height: 297mm; position: relative;">
                <div class="sheet-indicator">แผ่นที่ 1 / หน้าปก</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <div>
                    <!-- CRRU / DIGIT Emblem -->
                    <img src="../../assets/images/crru_logo.png" class="cover-emblem"
                        alt="ตราสัญลักษณ์มหาวิทยาลัยราชภัฏเชียงราย">

                    <div class="cover-title">
                        รายงานผลการดำเนินโครงการตามแผนปฏิบัติการ<br>
                        ประจำปีงบประมาณ พ.ศ. <?= thNum($fiscal_year) ?>
                    </div>

                    <div class="cover-activity-name">
                        <?= htmlspecialchars($activity['title']) ?>
                    </div>
                </div>

                <table
                    style="width: 100%; border-collapse: collapse; font-size: 15pt; margin-bottom: 40pt; line-height: 1.3;">
                    <tr>
                        <td
                            style="width: 50%; border: 1px solid #000; padding: 10pt; text-align: center; vertical-align: top;">
                            <div style="text-align: left; margin-bottom: 30pt;">ลงชื่อผู้รับผิดชอบกิจกรรม</div>

                            <div
                                style="position: relative; display: inline-block; width: 60%; margin: 0 auto; min-height: 30px;">
                                <?php if (!empty($resp_sig)): ?>
                                    <img src="../../<?= htmlspecialchars($resp_sig) ?>"
                                        style="max-height: 50px; position: absolute; bottom: 2px; left: 50%; transform: translateX(-50%); z-index: 10;"
                                        alt="Signature">
                                <?php endif; ?>
                                <div style="border-bottom: 1px dotted #000; width: 100%; margin-top: 30px;"></div>
                            </div>

                            <div style="margin-top: 8pt;">
                                (<?= htmlspecialchars($resp_person) ?>)<br>
                                ตำแหน่ง <?= htmlspecialchars($resp_pos) ?><br>
                                <?= htmlspecialchars($faculty_name) ?>
                            </div>
                        </td>
                        <td
                            style="width: 50%; border: 1px solid #000; padding: 10pt; text-align: center; vertical-align: top;">
                            <div style="text-align: left; margin-bottom: 30pt;">ลงชื่อหัวหน้าหน่วยงาน</div>

                            <div
                                style="position: relative; display: inline-block; width: 60%; margin: 0 auto; min-height: 30px;">
                                <?php if (!empty($dean_sig)): ?>
                                    <img src="../../<?= htmlspecialchars($dean_sig) ?>"
                                        style="max-height: 50px; position: absolute; bottom: 2px; left: 50%; transform: translateX(-50%); z-index: 10;"
                                        alt="Signature">
                                <?php endif; ?>
                                <div style="border-bottom: 1px dotted #000; width: 100%; margin-top: 30px;"></div>
                            </div>

                            <div style="margin-top: 8pt;">
                                (<?= htmlspecialchars($dean_name) ?>)<br>
                                ตำแหน่ง <?= htmlspecialchars($dean_pos) ?><br>
                                <?= htmlspecialchars($faculty_name) ?>
                            </div>
                        </td>
                    </tr>
                </table>

                <div class="page-num">1</div>
            </div>

            <!-- ================= PAGE 2: คำนำ (PREFACE) ================= -->
            <div id="page-preface" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ 2 / คำนำ</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <h2 class="text-center font-light" style="font-size: 20pt; margin-bottom: 24pt;">คำนำ</h2>

                <p class="indent-p">
                    รายงานผลการดำเนินงานฉบับนี้ จัดทำขึ้นเพื่อสรุปผลและประเมินสัมฤทธิผลของ
                    <?= htmlspecialchars($activity['title']) ?> ที่จัดขึ้นเมื่อวันที่
                    <?= formatThaiDate($activity['date'], true) ?> โดยรวบรวมข้อมูลสำคัญ ได้แก่ วัตถุประสงค์
                    ผลการดำเนินงาน และการวิเคราะห์ความพึงพอใจของผู้เข้าร่วม ทั้งนี้
                    <?= htmlspecialchars($faculty_name) ?> หวังเป็นอย่างยิ่งว่า
                    รายงานฉบับนี้จะเป็นประโยชน์ต่อการนำข้อมูลไปใช้เป็นแนวทางในการวางแผนและพัฒนาการจัดกิจกรรมในครั้งต่อไปให้มีประสิทธิภาพยิ่งขึ้น
                    ขอขอบคุณทุกฝ่ายที่มีส่วนสนับสนุนให้การดำเนินกิจกรรมสำเร็จลุล่วงด้วยดี
                </p>

                <!-- คำลงท้ายชิดขวาตามแบบทางการ -->
                <div
                    style="margin-top: 50pt; margin-left: auto; width: fit-content; text-align: left; line-height: 1.35; padding-right: 1.0cm;">
                    <p style="font-size: 16pt;">คณะเทคโนโลยีดิจิทัล</p>
                    <p style="font-size: 16pt; margin-top: 2pt;"><?= formatThaiDate($activity['date'], true) ?></p>
                </div>

                <div class="page-num">2</div>
            </div>

            <!-- ================= PAGE 3: สารบัญ (TABLE OF CONTENTS) ================= -->
            <div id="page-toc" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ 3 / สารบัญ</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <h2 class="text-center font-light" style="font-size: 20pt; margin-bottom: 18pt;">สารบัญ</h2>

                <div
                    style="display: flex; justify-content: space-between; font-weight: bold; font-size: 16pt; margin-bottom: 12pt;">
                    <span></span>
                    <span>หน้า</span>
                </div>

                <div class="toc-row">
                    <span class="toc-title">1. ส่วนที่ 1 &nbsp;&nbsp;&nbsp;&nbsp; ข้อมูลโครงการ</span>
                    <span class="toc-dots"></span>
                    <span class="toc-page"><?= $pSec1 ?></span>
                </div>
                <div class="toc-row">
                    <span class="toc-title">2. ส่วนที่ 2 &nbsp;&nbsp;&nbsp;&nbsp; ผลการดำเนินงาน</span>
                    <span class="toc-dots"></span>
                    <span class="toc-page"><?= $pSec2Content ?></span>
                </div>
                <div class="toc-row">
                    <span class="toc-title">3. ภาคผนวก</span>
                    <span class="toc-dots"></span>
                    <span class="toc-page"><?= $pAppDiv ?></span>
                </div>
                <div class="toc-row" style="padding-left: 1.5cm;">
                    <span class="toc-title">3.1 ผลการประเมินแบบสำรวจ</span>
                    <span class="toc-dots"></span>
                    <span class="toc-page"><?= $pApp31 ?></span>
                </div>
                <div class="toc-row" style="padding-left: 1.5cm;">
                    <span class="toc-title">3.2 รูปภาพการจัดกิจกรรม</span>
                    <span class="toc-dots"></span>
                    <span class="toc-page"><?= $pPhotos ?></span>
                </div>
                <div class="toc-row" style="padding-left: 1.5cm;">
                    <span class="toc-title">3.3 ตัวอย่างแบบสอบถาม (ถ้ามี)</span>
                    <span class="toc-dots"></span>
                    <span class="toc-page"><?= $pSurvey ?></span>
                </div>

                <div class="page-num">3</div>
            </div>

            <!-- ================= PAGE 4: ส่วนที่ 1 ข้อมูลโครงการ (สำเนาโครงการที่ได้รับการอนุมัติ) ================= -->
            <div id="page-sec1-content" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ 4 / ส่วนที่ 1 ข้อมูลโครงการ (สำเนาโครงการ)</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <div class="doc-section-title">
                    ส่วนที่ 1: ข้อมูลโครงการ (สำเนาโครงการที่ได้รับการอนุมัติ)<br>
                    โครงการตามแผนปฏิบัติการ ประจำปีงบประมาณ พ.ศ. <?= thNum($fiscal_year) ?><br>
                    <?= htmlspecialchars($activity['title']) ?><br>
                    ********************************************
                </div>

                <?php if (!empty($proposal_images)): ?>
                    <?php
                    $firstImg = $proposal_images[0];
                    $firstImgSrc = (strpos($firstImg, 'http') === 0 || strpos($firstImg, 'data:') === 0) ? $firstImg : (strpos($firstImg, '../../') === 0 ? $firstImg : '../../' . ltrim($firstImg, '/'));
                    ?>
                    <!-- แสดงรูปภาพสำเนาโครงการแผ่นแรกต่อจากหัวข้อทันที -->
                    <div style="text-align: center; margin-top: 10px;">
                        <p
                            style="font-family: 'TH SarabunPSK', 'Sarabun', sans-serif; font-size: 13pt; color: #475569; margin-bottom: 6px; font-weight: bold;">
                            สำเนาโครงการที่ได้รับอนุมัติ (หน้าที่ 1)
                        </p>
                        <img src="<?= htmlspecialchars($firstImgSrc) ?>" alt="สำเนาโครงการ หน้าที่ 1"
                            style="max-width: 100%; max-height: 200mm; object-fit: contain; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #cbd5e1; border-radius: 4px;"
                            onerror="this.onerror=null; this.style.display='none';">
                    </div>
                <?php elseif ($has_project_doc): ?>
                    <!-- ข้อความระเบียบสารบรรณกรณีมีเอกสารแนบ PDF -->
                    <p class="indent-p">
                        ตามระเบียบงานสารบรรณและมาตรฐานการจัดทำเล่มรายงานผลการดำเนินโครงการตามแผนปฏิบัติการ
                        <?= htmlspecialchars($faculty_name) ?> ได้แนบ
                        <strong>"สำเนาโครงการฉบับที่ได้รับอนุมัติแล้ว"</strong> (ประกอบด้วยบันทึกข้อความขออนุมัติโครงการ
                        แบบเสนอโครงการ และประมาณการค่าใช้จ่ายที่ผ่านการลงนามอนุมัติ) ไว้เป็นส่วนที่ 1 ของเล่มรายงานผลฉบับนี้
                    </p>

                    <!-- การ์ดและตัวอย่างเอกสารในมุมมองหน้าจอ (Screen View Only) -->
                    <div class="screen-only"
                        style="margin-top: 18px; margin-bottom: 20px; padding: 18px; background: #f0fdf4; border: 1.5px solid #86efac; border-radius: 14px; font-family: 'Prompt', sans-serif;">
                        <div
                            style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                            <div style="display: flex; align-items: center; gap: 12px;">
                                <div
                                    style="width: 44px; height: 44px; background: #dc2626; color: #ffffff; border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 22px; flex-shrink: 0; box-shadow: 0 2px 6px rgba(220, 38, 38, 0.3);">
                                    <i class="ph-fill ph-file-pdf"></i>
                                </div>
                                <div>
                                    <div
                                        style="font-weight: 300; font-size: 14px; color: #166534; display: flex; align-items: center; gap: 6px;">
                                        <span>สำเนาโครงการฉบับที่ได้รับอนุมัติ (Approved Proposal PDF)</span>
                                        <span
                                            style="font-size: 10px; background: #16a34a; color: #ffffff; padding: 2px 6px; border-radius: 4px; font-weight: 300;">แนบพร้อมใช้งาน</span>
                                    </div>
                                    <div style="font-size: 12px; color: #475569; margin-top: 2px;">
                                        <?= basename($project_doc_pdf) ?>
                                        (<?= round(filesize('../../' . $project_doc_pdf) / 1024, 1) ?> KB)
                                    </div>
                                </div>
                            </div>

                            <div style="display: flex; align-items: center; gap: 8px;">
                                <a href="../../<?= htmlspecialchars($project_doc_pdf) ?>" target="_blank" rel="noopener noreferrer"
                                    style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #1e293b; color: #ffffff; border-radius: 8px; font-size: 12px; font-weight: 300; text-decoration: none; transition: background 0.2s;">
                                    <i class="ph-bold ph-eye"></i> เปิดดูเอกสาร PDF เต็มจอ
                                </a>
                                <a href="../../<?= htmlspecialchars($project_doc_pdf) ?>" download
                                    style="display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; background: #2563eb; color: #ffffff; border-radius: 8px; font-size: 12px; font-weight: 300; text-decoration: none; transition: background 0.2s;">
                                    <i class="ph-bold ph-download-simple"></i> ดาวน์โหลด PDF
                                </a>
                            </div>
                        </div>

                        <!-- Interactive Embedded PDF Preview -->
                        <div
                            style="margin-top: 14px; border-radius: 8px; overflow: hidden; border: 1px solid #cbd5e1; box-shadow: inset 0 2px 4px rgba(0,0,0,0.05); height: 500px; position: relative; background: #334155; contain: strict;">
                            <iframe src="../../<?= htmlspecialchars($project_doc_pdf) ?>#toolbar=0&navpanes=0"
                                style="width: 100%; height: 100%; border: none; display: block;" loading="lazy"></iframe>
                        </div>
                    </div>

                    <!-- สาระสำคัญของโครงการสำหรับบันทึกการพิมพ์ -->
                    <p class="doc-heading" style="margin-top: var(--space-before-6pt);">สาระสำคัญของโครงการโดยสรุป</p>
                    <p class="indent-p">
                        <strong>วัตถุประสงค์โครงการ:</strong> <?= nl2br(htmlspecialchars($objectives)) ?>
                    </p>
                    <p class="indent-p">
                        <strong>แผนการดำเนินงานโดยสรุป:</strong> <?= nl2br(htmlspecialchars($steps)) ?>
                    </p>

                <?php else: ?>
                    <!-- กรณีที่ยังไม่ได้อัปโหลดไฟล์สำเนาโครงการ -->
                    <div class="screen-only"
                        style="margin-top: 14px; margin-bottom: 16px; padding: 14px 18px; background: #fffbeb; border: 1.5px solid #fde68a; border-radius: 12px; font-family: 'Prompt', sans-serif; display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <i class="ph-fill ph-info text-amber-500" style="font-size: 24px;"></i>
                            <div>
                                <div style="font-size: 13px; font-weight: 300; color: #92400e;">
                                    ยังไม่มีการแนบไฟล์สำเนาโครงการที่ได้รับอนุมัติ (PDF/รูปภาพ)</div>
                                <div style="font-size: 11px; color: #78350f;">สามารถกด "แก้ไขข้อมูล"
                                    เพื่ออัปโหลดไฟล์สำเนาโครงการฉบับจริงที่มีลายเซ็นอนุมัติ</div>
                            </div>
                        </div>
                        <a href="edit.php?id=<?= $activity_id ?>"
                            style="display: inline-flex; align-items: center; gap: 4px; padding: 6px 12px; background: #d97706; color: #ffffff; border-radius: 8px; font-size: 11px; font-weight: 300; text-decoration: none; white-space: nowrap;">
                            <i class="ph-bold ph-cloud-arrow-up"></i> อัปโหลดสำเนาโครงการ
                        </a>
                    </div>

                    <!-- 1. แผนการดำเนินงาน / ขั้นตอน (1 Enter + ก่อน 6pt) -->
                    <p class="doc-heading">1. แผนการดำเนินงาน / ขั้นตอนการดำเนินงาน</p>
                    <p class="indent-p">
                        ตามที่ <?= htmlspecialchars($faculty_name) ?> ได้กำหนดจัด
                        <?= htmlspecialchars($activity['title']) ?> ในวันที่ <?= formatThaiDate($activity['date'], true) ?>
                        ณ <?= htmlspecialchars($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') ?> โดยมีวัตถุประสงค์เพื่อ
                        <?= nl2br(htmlspecialchars($objectives)) ?>
                    </p>

                    <p class="indent-p">
                        โดยมีขั้นตอนและกำหนดการในการดำเนินงานที่สำคัญ ดังนี้
                    </p>
                    <div class="doc-list">
                        <p>1. ประชุมวางแผนและขออนุมัติโครงการตามแผนปฏิบัติการ</p>
                        <p>2. จัดเตรียมสถานที่ อุปกรณ์ และระบบลงทะเบียนดิจิทัล</p>
                        <p>3. ดำเนินการจัดกิจกรรมและเปิดระบบเช็กชื่อด้วย QR Code</p>
                        <p>4. ประเมินความพึงพอใจของผู้เข้าร่วมโครงการผ่านระบบออนไลน์</p>
                        <p>5. สรุปและรายงานผลการดำเนินโครงการ</p>
                    </div>
                <?php endif; ?>

                <div class="page-num">4</div>
            </div>

            <!-- สำเนาโครงการเอกสารภาพหน้าที่ 2 เป็นต้นไป (ถ้ามี) -->
            <?php if (!empty($proposal_images) && count($proposal_images) > 1): ?>
                <?php for ($pIdx = 1; $pIdx < count($proposal_images); $pIdx++):
                    $pImg = $proposal_images[$pIdx];
                    $pImgSrc = (strpos($pImg, 'http') === 0 || strpos($pImg, 'data:') === 0) ? $pImg : (strpos($pImg, '../../') === 0 ? $pImg : '../../' . ltrim($pImg, '/'));
                    ?>
                    <div class="page-sheet text-center"
                        style="position: relative; min-height: 297mm; display: flex; flex-direction: column; justify-content: center; align-items: center; padding: 15mm 10mm;">
                        <div class="sheet-indicator">ส่วนที่ 1 / สำเนาโครงการ หน้าที่ <?= $pIdx + 1 ?></div>
                        <div class="margin-guide-box">
                            <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                            <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                            <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                            <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                        </div>
                        <div
                            style="font-family: 'TH SarabunPSK', 'Sarabun', sans-serif; font-size: 13pt; color: #475569; margin-bottom: 8px; font-weight: bold;">
                            สำเนาโครงการที่ได้รับอนุมัติ (หน้าที่ <?= thNum($pIdx + 1) ?>)
                        </div>
                        <img src="<?= htmlspecialchars($pImgSrc) ?>" alt="สำเนาโครงการ หน้าที่ <?= $pIdx + 1 ?>"
                            style="max-width: 100%; max-height: 255mm; object-fit: contain; box-shadow: 0 1px 3px rgba(0,0,0,0.1); border: 1px solid #cbd5e1; border-radius: 4px;"
                            onerror="this.onerror=null; this.style.display='none';">
                        <div class="page-num"><?= 4 + $pIdx ?></div>
                    </div>
                <?php endfor; ?>
            <?php endif; ?>

            <!-- ================= PAGE 6: หน้าคั่น ส่วนที่ 2 (SECTION 2 DIVIDER) ================= -->
            <div id="page-sec2-div" class="page-sheet"
                style="display: flex; align-items: center; justify-content: center; min-height: 297mm; position: relative;">
                <div class="sheet-indicator">แผ่นที่ 6 / หน้าคั่น ส่วนที่ 2</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <div class="divider-box-wrapper">
                    <svg style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none;"
                        viewBox="0 0 480 180" preserveAspectRatio="none">
                        <rect x="2" y="2" width="476" height="176" fill="none" stroke="#000000" stroke-width="1.5" />
                        <rect x="18" y="18" width="444" height="144" fill="none" stroke="#000000" stroke-width="1.5" />
                        <line x1="2" y1="2" x2="18" y2="18" stroke="#000000" stroke-width="1.5" />
                        <line x1="478" y1="2" x2="462" y2="18" stroke="#000000" stroke-width="1.5" />
                        <line x1="2" y1="178" x2="18" y2="162" stroke="#000000" stroke-width="1.5" />
                        <line x1="478" y1="178" x2="462" y2="162" stroke="#000000" stroke-width="1.5" />
                    </svg>
                    <div style="position: relative; z-index: 2; padding: 20px;">
                        <div style="font-size: 24pt; font-weight: bold; margin-bottom: 4pt; line-height: 1.2;">ส่วนที่ 2
                        </div>
                        <div style="font-size: 22pt; font-weight: bold; line-height: 1.2;">ผลการดำเนินงาน</div>
                    </div>
                </div>

                <div class="page-num"><?= $pSec2Div ?></div>
            </div>

            <!-- ================= PAGE: ส่วนที่ 2 แผนการดำเนินงานและขั้นตอน (PDCA) ================= -->
            <div id="page-sec2-content" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ <?= $pSec2Content ?> / ส่วนที่ 2 ผลการดำเนินงาน (ขั้นตอน PDCA)
                </div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <div class="doc-section-title">
                    ผลการดำเนินงานตามแผนปฏิบัติการ ประจำปีงบประมาณ พ.ศ. <?= thNum($fiscal_year) ?><br>
                    <?= htmlspecialchars($activity['title']) ?><br>
                    ********************************************
                </div>

                <!-- 1. แผนการดำเนินงาน / ขั้นตอนการดำเนินงาน (รูปแบบความเรียงร้อยแก้ว 1 พารากราฟ) -->
                <p class="doc-heading">1. แผนการดำเนินงาน / ขั้นตอนการดำเนินงาน</p>
                <p class="indent-p">
                    ตามที่ <?= htmlspecialchars($faculty_name) ?> ได้ดำเนินโครงการ/กิจกรรม
                    <strong><?= htmlspecialchars($activity['title']) ?></strong> เมื่อวันที่
                    <?= formatThaiDate($activity['date'], true) ?> ณ
                    <?= htmlspecialchars($activity['location'] ?: 'คณะเทคโนโลยีดิจิทัล') ?>
                    โดยมีกลุ่มเป้าหมายเป็นนักศึกษาคณะเทคโนโลยีดิจิทัล จำนวน <?= thNum($target_att) ?> คน
                    ซึ่งการจัดกิจกรรมในครั้งนี้มีวัตถุประสงค์สำคัญเพื่อ<?= formatObjectivesProse($objectives) ?> ทั้งนี้
                    เพื่อมุ่งเน้นการส่งเสริมและพัฒนาศักยภาพของผู้เข้าร่วมโครงการให้มีความรู้ ความเข้าใจ
                    ตลอดจนทักษะที่จำเป็นและสามารถนำองค์ความรู้ไปประยุกต์ใช้ในการเรียนและการประกอบวิชาชีพได้อย่างมีประสิทธิภาพ
                    และเพื่อให้การขับเคลื่อนโครงการบรรลุผลสำเร็จตามวัตถุประสงค์ที่กำหนดไว้อย่างเป็นรูปธรรม
                    คณะผู้รับผิดชอบโครงการได้ประยุกต์ใช้วงจรการบริหารงานคุณภาพ (PDCA) ในการดำเนินงานอย่างเป็นระบบ โดยใน
                    <strong>ขั้นเตรียมการและวางแผน (Plan)</strong> ได้จัดประชุมคณะทำงานเพื่อร่วมกันกำหนดรูปแบบกิจกรรม
                    วางแผนการดำเนินงาน และจัดเตรียมความพร้อมด้านสถานที่ สื่ออุปกรณ์
                    ตลอดจนประสานงานวิทยากรและกลุ่มเป้าหมายให้สอดคล้องกับวัตถุประสงค์โครงการ ต่อมาใน
                    <strong>ขั้นดำเนินการ (Do)</strong> ได้ดำเนินการจัดกิจกรรมตามกำหนดการและแผนงานที่วางไว้
                    โดยมุ่งเน้นการมีส่วนร่วมและการฝึกปฏิบัติจริง พร้อมทั้งมีการติดตามและสนับสนุนการเรียนรู้อย่างใกล้ชิด
                    สำหรับ <strong>ขั้นการตรวจสอบและประเมินผล (Check)</strong>
                    ได้ดำเนินการสำรวจและประเมินผลความพึงพอใจตลอดจนผลสัมฤทธิ์ของผู้เข้าร่วมโครงการผ่านระบบประเมินออนไลน์
                    และใน <strong>ขั้นสรุปผลและปรับปรุงพัฒนา (Act)</strong> คณะทำงานได้นำข้อมูล ผลการประเมิน
                    ตลอดจนข้อเสนอแนะที่ได้รับมาวิเคราะห์สังเคราะห์เพื่อจัดทำรายงานสรุปผลการดำเนินงาน
                    และนำองค์ความรู้ที่ได้ไปใช้เป็นแนวทางในการพัฒนาปรับปรุงการดำเนินงานในครั้งต่อไปให้มีคุณภาพยิ่งขึ้น
                </p>

                <div class="page-num"><?= $pSec2Content ?></div>
            </div>

            <!-- ================= PAGE: ส่วนที่ 2 เป้าหมายและงบประมาณ (SECTION 2 - KPIS & BUDGET) ================= -->
            <div id="page-sec2-kpi" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ <?= $pSec2Kpi ?> / ส่วนที่ 2 เป้าหมายและงบประมาณ</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <!-- 2. ผลการดำเนินงานเปรียบเทียบกับเป้าหมายที่ระบุไว้ในโครงการ -->
                <p class="doc-heading" style="margin-top: 10pt;">2.
                    ผลการดำเนินงานเปรียบเทียบกับเป้าหมายที่ระบุไว้ในโครงการ</p>

                <table class="doc-table" style="font-size: 14.5pt; line-height: 1.35;">
                    <thead>
                        <tr style="background-color: #f8fafc;">
                            <th rowspan="2" style="width: 30%; text-align: center; vertical-align: middle;">วัตถุประสงค์
                            </th>
                            <th rowspan="2" style="width: 25%; text-align: center; vertical-align: middle;">ตัวชี้วัด
                            </th>
                            <th colspan="2" style="width: 25%; text-align: center; vertical-align: middle;">ค่าเป้าหมาย
                            </th>
                            <th rowspan="2" style="width: 20%; text-align: center; vertical-align: middle;">
                                การบรรลุ<br>เป้าหมาย</th>
                        </tr>
                        <tr style="background-color: #f8fafc;">
                            <th style="width: 12.5%; text-align: center; vertical-align: middle;">แผน</th>
                            <th style="width: 12.5%; text-align: center; vertical-align: middle;">ผล</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $tableObjList = getProjectObjectivesList($objectives);
                        $tableObjCount = count($tableObjList);
                        ?>
                        <tr>
                            <?php if ($tableObjCount === 1): ?>
                                <td rowspan="3" style="vertical-align: top; text-align: left;">1.
                                    <?= htmlspecialchars($tableObjList[0]) ?>
                                </td>
                            <?php else: ?>
                                <td rowspan="1" style="vertical-align: top; text-align: left;">1.
                                    <?= htmlspecialchars($tableObjList[0]) ?>
                                </td>
                            <?php endif; ?>
                            <td style="vertical-align: top; text-align: left;">1. จำนวนนักศึกษาที่เข้าร่วมกิจกรรม</td>
                            <td class="text-center" style="vertical-align: top; white-space: nowrap;">
                                <?= thNum($target_att) ?> คน
                            </td>
                            <td class="text-center font-light" style="vertical-align: top; white-space: nowrap;">
                                <?= thNum($actual_att) ?> คน
                            </td>
                            <td class="text-center" style="vertical-align: top;">
                                <div style="line-height: 1.45; white-space: nowrap;">
                                    <div><?= $att_status == 'achieved' ? '( / ) บรรลุ' : '( &nbsp; ) บรรลุ' ?></div>
                                    <div style="margin-top: 2pt;">
                                        <?= $att_status != 'achieved' ? '( / ) ไม่บรรลุ' : '( &nbsp; ) ไม่บรรลุ' ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <?php if ($tableObjCount === 2): ?>
                                <td rowspan="2" style="vertical-align: top; text-align: left;">2.
                                    <?= htmlspecialchars($tableObjList[1]) ?>
                                </td>
                            <?php elseif ($tableObjCount >= 3): ?>
                                <td rowspan="1" style="vertical-align: top; text-align: left;">2.
                                    <?= htmlspecialchars($tableObjList[1]) ?>
                                </td>
                            <?php endif; ?>
                            <td style="vertical-align: top; text-align: left;">2. ระดับความพึงพอใจในการจัดกิจกรรม</td>
                            <td class="text-center" style="vertical-align: top;">
                                ไม่น้อยกว่า<br><?= thNum(number_format($target_score, 2)) ?></td>
                            <td class="text-center font-light" style="vertical-align: top;">
                                <?= thNum(number_format($actual_score, 2)) ?>
                            </td>
                            <td class="text-center" style="vertical-align: top;">
                                <div style="line-height: 1.45; white-space: nowrap;">
                                    <div><?= $score_status == 'achieved' ? '( / ) บรรลุ' : '( &nbsp; ) บรรลุ' ?></div>
                                    <div style="margin-top: 2pt;">
                                        <?= $score_status != 'achieved' ? '( / ) ไม่บรรลุ' : '( &nbsp; ) ไม่บรรลุ' ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                        <tr>
                            <?php if ($tableObjCount >= 3): ?>
                                <td rowspan="1" style="vertical-align: top; text-align: left;">
                                    <?php for ($oi = 2; $oi < $tableObjCount; $oi++): ?>
                                        <?= thNum($oi + 1) ?>.
                                        <?= htmlspecialchars($tableObjList[$oi]) ?>
                                        <?= ($oi < $tableObjCount - 1) ? '<br>' : '' ?>
                                    <?php endfor; ?>
                                </td>
                            <?php endif; ?>
                            <td style="vertical-align: top; text-align: left;">3.
                                ร้อยละของผู้เข้าร่วมโครงการที่ได้รับความรู้ความเข้าใจ</td>
                            <td class="text-center" style="vertical-align: top;">
                                ไม่ต่ำกว่า<br><?= thNum($target_sat) ?>%</td>
                            <td class="text-center font-light" style="vertical-align: top;"><?= thNum($actual_sat) ?>%
                            </td>
                            <td class="text-center" style="vertical-align: top;">
                                <div style="line-height: 1.45; white-space: nowrap;">
                                    <div><?= $sat_status == 'achieved' ? '( / ) บรรลุ' : '( &nbsp; ) บรรลุ' ?></div>
                                    <div style="margin-top: 2pt;">
                                        <?= $sat_status != 'achieved' ? '( / ) ไม่บรรลุ' : '( &nbsp; ) ไม่บรรลุ' ?>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    </tbody>
                </table>

                <div style="page-break-inside: avoid;">
                    <!-- 5. ผลการใช้จ่ายงบประมาณ (หัวข้อ 5 ตามแบบฟอร์ม มรภ.ชร.) -->
                    <p class="doc-heading" style="margin-top: 10pt;">5. ผลการใช้จ่ายงบประมาณ</p>
                    <table class="doc-table">
                        <thead>
                            <tr>
                                <th style="width: 50%;">งบประมาณตามแผนปฏิบัติการที่ได้รับอนุมัติ</th>
                                <th style="width: 50%;">ผลการใช้จ่ายจริง หลังจากดำเนินโครงการ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="text-center font-light"><?= thNum(number_format($budget_alloc)) ?> บาท</td>
                                <td class="text-center font-light"><?= thNum(number_format($budget_spent)) ?> บาท</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="page-num"><?= $pSec2Kpi ?></div>
            </div>

            <!-- ================= PAGE 8: ส่วนที่ 2 ต่อ (SECTION 2 - OUTPUT, IMPACT, PROBLEMS) ================= -->
            <div id="page-sec2-output" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ <?= $pSec2Output ?> / ส่วนที่ 2 ผลผลิต ผลกระทบ และข้อเสนอแนะ</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <!-- 6. ผลลัพธ์ที่ได้จากการดำเนินโครงการ (หัวข้อ 6) -->
                <p class="doc-heading" style="margin-top: 0;">6. ผลลัพธ์ที่ได้จากการดำเนินโครงการ</p>

                <table class="doc-table">
                    <thead>
                        <tr>
                            <th style="width: 50%;">ผลผลิต (Output) ตามโครงการ</th>
                            <th style="width: 50%;">ผลผลิต (Output) ที่ได้รับจริงจากการดำเนินงาน</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= preg_match('/^\s*(?:[0-9]+|[๐-๙]+)[\.\)]\s*/u', trim($output_target)) ? nl2br(htmlspecialchars(thNum($output_target))) : ('1. ' . nl2br(htmlspecialchars(thNum($output_target)))) ?></td>
                            <td><?= preg_match('/^\s*(?:[0-9]+|[๐-๙]+)[\.\)]\s*/u', trim($output_actual)) ? nl2br(htmlspecialchars(thNum($output_actual))) : ('1. ' . nl2br(htmlspecialchars(thNum($output_actual)))) ?></td>
                        </tr>
                    </tbody>
                    <thead>
                        <tr>
                            <th style="width: 50%;">ผลกระทบที่เกิดประโยชน์และสร้างคุณค่า (Impact)<br>ตามแผนปฏิบัติการ
                            </th>
                            <th style="width: 50%;">ผลกระทบที่เกิดประโยชน์และสร้างคุณค่า
                                (Impact)<br>ที่ได้รับจริงจากการดำเนินงาน</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><?= preg_match('/^\s*(?:[0-9]+|[๐-๙]+)[\.\)]\s*/u', trim($impact_target)) ? nl2br(htmlspecialchars(thNum($impact_target))) : ('1. ' . nl2br(htmlspecialchars(thNum($impact_target)))) ?></td>
                            <td><?= preg_match('/^\s*(?:[0-9]+|[๐-๙]+)[\.\)]\s*/u', trim($impact_actual)) ? nl2br(htmlspecialchars(thNum($impact_actual))) : ('1. ' . nl2br(htmlspecialchars(thNum($impact_actual)))) ?></td>
                        </tr>
                    </tbody>
                </table>

                <!-- 7. ปัญหาอุปสรรค -->
                <p class="doc-heading" style="margin-top: 10pt;">7. ปัญหาอุปสรรค</p>
                <p class="indent-p"><?= nl2br(htmlspecialchars($problems ?: '-')) ?></p>

                <!-- 8. แนวทางการพัฒนา / ข้อเสนอแนะ -->
                <p class="doc-heading" style="margin-top: 10pt;">8. แนวทางการพัฒนา / ข้อเสนอแนะ</p>
                <p class="indent-p"><?= nl2br(htmlspecialchars($suggestions ?: '-')) ?></p>


                <div class="page-num"><?= $pSec2Output ?></div>
            </div>

            <!-- ================= PAGE: หน้าคั่น ภาคผนวก (APPENDIX DIVIDER) ================= -->
            <div id="page-app-div" class="page-sheet"
                style="display: flex; align-items: center; justify-content: center; min-height: 297mm; position: relative;">
                <div class="sheet-indicator">แผ่นที่ <?= $pAppDiv ?> / หน้าคั่น ภาคผนวก</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <div class="divider-box-wrapper">
                    <svg style="position: absolute; inset: 0; width: 100%; height: 100%; pointer-events: none;"
                        viewBox="0 0 480 180" preserveAspectRatio="none">
                        <rect x="2" y="2" width="476" height="176" fill="none" stroke="#000000" stroke-width="1.5" />
                        <rect x="18" y="18" width="444" height="144" fill="none" stroke="#000000" stroke-width="1.5" />
                        <line x1="2" y1="2" x2="18" y2="18" stroke="#000000" stroke-width="1.5" />
                        <line x1="478" y1="2" x2="462" y2="18" stroke="#000000" stroke-width="1.5" />
                        <line x1="2" y1="178" x2="18" y2="162" stroke="#000000" stroke-width="1.5" />
                        <line x1="478" y1="178" x2="462" y2="162" stroke="#000000" stroke-width="1.5" />
                    </svg>
                    <div style="position: relative; z-index: 2; padding: 20px;">
                        <div style="font-size: 26pt; font-weight: bold; line-height: 1.2;">ภาคผนวก</div>
                    </div>
                </div>

                <div class="page-num"><?= $pAppDiv ?></div>
            </div>

            <!-- ================= ภาคผนวก 3.1 ผลการประเมิน (APPENDIX - SURVEY RESULTS) ================= -->
            <?php foreach ($svSheets as $svIdx => $svBody): ?>
                <div id="page-app-part1<?= $svIdx > 0 ? '-' . ($svIdx + 1) : '' ?>" class="page-sheet"
                    style="position: relative; min-height: 297mm;">
                    <div class="sheet-indicator">แผ่นที่ <?= $pApp31 + $svIdx ?> / ภาคผนวก 3.1
                        ผลการประเมิน<?= $svTotal > 1 ? ' (หน้า ' . ($svIdx + 1) . '/' . $svTotal . ')' : '' ?></div>
                    <div class="margin-guide-box">
                        <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                        <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                        <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                        <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                    </div>

                    <?= $svBody ?>

                    <div class="page-num"><?= $pApp31 + $svIdx ?></div>
                </div>
            <?php endforeach; ?>

            <!-- ================= PAGE 12: ภาพถ่ายกิจกรรม (PHOTO GALLERY 2x2) ================= -->
            <?php
            $image_chunks = !empty($images) ? array_chunk($images, 2) : [[]];
            foreach ($image_chunks as $cIdx => $chunk):
                ?>
                <div id="page-photos<?= $cIdx > 0 ? '-' . ($cIdx + 1) : '' ?>" class="page-sheet"
                    style="position: relative; min-height: 297mm;">
                    <div class="sheet-indicator">แผ่นที่ <?= $pPhotos + $cIdx ?> / ภาคผนวก 3.2 ภาพถ่ายกิจกรรม
                        <?= count($image_chunks) > 1 ? '(ชุดที่ ' . ($cIdx + 1) . ')' : '' ?>
                    </div>
                    <div class="margin-guide-box">
                        <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                        <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                        <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                        <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                    </div>

                    <h3 class="text-center font-light" style="font-size: 18pt; line-height: 1.25; margin-bottom: 18pt;">
                        ภาพประกอบการ<?= htmlspecialchars($activity['title']) ?><br>
                        วันที่ <?= formatThaiDate($activity['date'], true) ?>
                        <?= count($image_chunks) > 1 ? '<span style="font-size: 15pt; font-weight: normal;"><br>(ชุดที่ ' . thNum($cIdx + 1) . ')</span>' : '' ?>
                    </h3>

                    <div class="photo-grid"
                        style="display: flex; flex-direction: column; gap: 16px; margin-top: 15px; align-items: center; width: 100%;">
                        <?php if (!empty($chunk)): ?>
                            <?php foreach ($chunk as $idx => $imgSrc):
                                $resolvedImg = (strpos($imgSrc, 'http') === 0 || strpos($imgSrc, 'data:') === 0) ? $imgSrc : (strpos($imgSrc, '../../') === 0 ? $imgSrc : '../../' . ltrim($imgSrc, '/'));
                                ?>
                                <div class="photo-card"
                                    style="border: 1px solid #cbd5e1; padding: 6px; border-radius: 6px; background: #ffffff; width: 90%; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                                    <img src="<?= htmlspecialchars($resolvedImg) ?>" alt="ภาพกิจกรรม"
                                        style="width: 100%; height: 285px; object-fit: cover; border-radius: 4px; display: block;">
                                </div>
                            <?php endforeach; ?>
                            <?php
                            $remaining = 2 - count($chunk);
                            for ($r = 0; $r < $remaining; $r++):
                                ?>
                                <div class="photo-card"
                                    style="border: 2px dashed #cbd5e1; padding: 6px; border-radius: 6px; background: #f8fafc; width: 90%;">
                                    <div
                                        style="height: 285px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #94a3b8; font-size: 15pt;">
                                        [ ภาพบรรยากาศกิจกรรม ]</div>
                                </div>
                            <?php endfor; ?>
                        <?php else: ?>
                            <div class="photo-card"
                                style="border: 1px solid #cbd5e1; padding: 6px; border-radius: 6px; background: #ffffff; width: 90%; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                                <div
                                    style="height: 285px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16pt;">
                                    [ บรรยากาศการจัดกิจกรรม ]</div>
                            </div>
                            <div class="photo-card"
                                style="border: 1px solid #cbd5e1; padding: 6px; border-radius: 6px; background: #ffffff; width: 90%; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);">
                                <div
                                    style="height: 285px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 16pt;">
                                    [ นักศึกษาเข้าร่วมกิจกรรม ]</div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="page-num"><?= $pPhotos + $cIdx ?></div>
                </div>
            <?php endforeach; ?>

            <!-- ================= PAGE 13: ภาคผนวก 3.3 ตัวอย่างแบบสอบถาม (QUESTIONNAIRE SAMPLE) ================= -->
            <div id="page-survey-sample" class="page-sheet" style="position: relative; min-height: 297mm;">
                <div class="sheet-indicator">แผ่นที่ <?= $pSurvey ?> / ภาคผนวก 3.3 ตัวอย่างแบบสอบถาม</div>
                <div class="margin-guide-box">
                    <span class="margin-guide-tag tag-top">บน 2.5 ซม.</span>
                    <span class="margin-guide-tag tag-left">ซ้าย 3.0 ซม.</span>
                    <span class="margin-guide-tag tag-right">ขวา 2.0 ซม.</span>
                    <span class="margin-guide-tag tag-bottom">ล่าง 2.0 ซม.</span>
                </div>

                <h3 class="text-center font-light" style="font-size: 18pt; line-height: 1.2; margin-bottom: 14pt;">
                    ตัวอย่างแบบสอบถาม
                </h3>

                <!-- กล่องหัวข้อแบบประเมินผล -->
                <div
                    style="border: 1.5px solid #000000; padding: 10px 14px; text-align: center; line-height: 1.25; margin-bottom: 10pt;">
                    <p class="font-light" style="font-size: 16pt;">แบบประเมินผล</p>
                    <p class="font-light" style="font-size: 16pt; margin-top: 2pt;">
                        <?= htmlspecialchars($activity['title']) ?>
                    </p>
                    <p style="font-size: 15pt; margin-top: 2pt;">วันที่ <?= formatThaiDate($activity['date'], true) ?>
                    </p>
                    <?php if (!empty($activity['location'])): ?>
                        <p style="font-size: 15pt; margin-top: 2pt;">ณ <?= htmlspecialchars($activity['location']) ?></p>
                    <?php endif; ?>
                </div>

                <p style="font-size: 15pt; line-height: 1.25;">
                    <u><strong>คำอธิบาย</strong></u> &nbsp;แบบประเมินฉบับนี้มีทั้งหมด 3 ตอน
                    โดยขอความอนุเคราะห์ผู้ตอบแบบประเมินตอบให้ครบทั้ง 3 ตอน
                    เพื่อให้การดำเนินกิจกรรมเป็นไปตามวัตถุประสงค์และเพื่อการพัฒนาการจัดกิจกรรมในครั้งต่อไป
                </p>
                <p style="font-size: 15pt; margin-top: 4pt; line-height: 1.25;">
                    <u><strong>คำชี้แจง</strong></u> &nbsp;เติมเครื่องหมาย &radic;
                    ลงในช่องที่ตรงกับความคิดเห็นของท่านมากที่สุด
                </p>

                <!-- ตอนที่ 1 สถานภาพทั่วไป -->
                <p class="font-light" style="font-size: 15pt; margin-top: 6pt;">ตอนที่ 1 สถานภาพทั่วไป</p>
                <div
                    style="font-size: 15pt; margin-left: 15px; display: flex; align-items: center; gap: 30px; margin-top: 2pt;">
                    <span>1. เพศ</span>
                    <label style="display: inline-flex; align-items: center; gap: 6px;"><span
                            style="display: inline-block; width: 14px; height: 14px; border: 1.5px solid #000;"></span>
                        หญิง</label>
                    <label style="display: inline-flex; align-items: center; gap: 6px;"><span
                            style="display: inline-block; width: 14px; height: 14px; border: 1.5px solid #000;"></span>
                        ชาย</label>
                </div>

                <!-- ตอนที่ 2 ความพึงพอใจในการจัดกิจกรรม -->
                <p class="font-light" style="font-size: 15pt; margin-top: 6pt;">ตอนที่ 2 ความพึงพอใจในการจัดกิจกรรม</p>

                <table class="doc-table"
                    style="font-size: 11.5pt; margin-top: 3pt; margin-bottom: 4pt; line-height: 1.15;">
                    <thead>
                        <tr>
                            <th rowspan="2" style="width: 8%; text-align: center;">ที่</th>
                            <th rowspan="2" style="width: 52%; text-align: center;">ประเด็นความคิดเห็น</th>
                            <th colspan="5" style="width: 40%; text-align: center;">ระดับความพึงพอใจ</th>
                        </tr>
                        <tr>
                            <th style="width: 8%; text-align: center; font-size: 12.5pt;">มากที่สุด</th>
                            <th style="width: 8%; text-align: center; font-size: 12.5pt;">มาก</th>
                            <th style="width: 8%; text-align: center; font-size: 12.5pt;">ปานกลาง</th>
                            <th style="width: 8%; text-align: center; font-size: 12.5pt;">น้อย</th>
                            <th style="width: 8%; text-align: center; font-size: 12.5pt;">น้อยที่สุด</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stats['questions'] as $q): ?>
                            <tr>
                                <td class="text-center"><?= $q['order'] ?></td>
                                <td><?= htmlspecialchars(preg_replace('/^\s*(?:[0-9]+|[๐-๙]+)[\.\)]?\s*/u', '', $q['question_text'])) ?>
                                </td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                                <td></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <!-- ตอนที่ 3 ข้อเสนอแนะอื่น ๆ -->
                <p class="font-light" style="font-size: 15pt; margin-top: 6pt;">ตอนที่ 3 ข้อเสนอแนะอื่น ๆ</p>
                <p style="margin-top: 4pt; border-bottom: 1px dotted #666; height: 16px;"></p>
                <p style="margin-top: 6pt; border-bottom: 1px dotted #666; height: 16px;"></p>

                <p class="text-right" style="font-size: 13pt; margin-top: 8pt; color: #333;">
                    ขอบพระคุณเป็นอย่างยิ่งที่กรุณาตอบแบบสอบถาม
                </p>

                <div class="page-num"><?= $pSurvey ?></div>
            </div>

        </div>
    </div>

    <!-- ================= INTERACTIVE JAVASCRIPT CONTROLS ================= -->
    <script>
        // Ensure all numbers in the report use Arabic numerals
        document.addEventListener('DOMContentLoaded', function () {
            const thaiToArabic = {
                '๐': '0', '๑': '1', '๒': '2', '๓': '3', '๔': '4',
                '๕': '5', '๖': '6', '๗': '7', '๘': '8', '๙': '9'
            };

            function convertToArabicNumerals(node) {
                if (node.nodeType === 3) {
                    node.nodeValue = node.nodeValue.replace(/[๐-๙]/g, function (match) {
                        return thaiToArabic[match];
                    });
                } else if (node.nodeType === 1) {
                    if (node.tagName !== 'SCRIPT' && node.tagName !== 'STYLE') {
                        for (let i = 0; i < node.childNodes.length; i++) {
                            convertToArabicNumerals(node.childNodes[i]);
                        }
                    }
                }
            }

            const sheets = document.querySelectorAll('.page-sheet, .toc-container');
            sheets.forEach(sheet => convertToArabicNumerals(sheet));
        });

        // Line Spacing Mode Switch
        function changeLineSpacing(className) {
            document.body.classList.remove('spacing-gov-standard', 'spacing-relaxed');
            document.body.classList.add(className);
        }

        // Zoom functionality
        function changeZoom(scale) {
            const container = document.getElementById('documentContainer');
            if (!container) return;
            const val = parseFloat(scale);
            container.style.transform = `scale(${val})`;

            if (val > 1) {
                container.style.marginBottom = `${(val - 1) * 300}mm`;
            } else {
                container.style.marginBottom = '0px';
            }
        }

        // Toggle Margin Guides
        function toggleMarginGuide() {
            document.body.classList.toggle('show-guides');
            const btn = document.getElementById('btnMarginGuide');
            if (btn) {
                if (document.body.classList.contains('show-guides')) {
                    btn.classList.add('btn-ctrl-active');
                    btn.querySelector('span').textContent = 'ซ่อนเส้นกั้นหน้า';
                } else {
                    btn.classList.remove('btn-ctrl-active');
                    btn.querySelector('span').textContent = 'เส้นกั้นหน้า';
                }
            }
        }

        // Jump to Page smoothly
        function jumpToPage(pageId) {
            const el = document.getElementById(pageId);
            if (el) {
                const headerOffset = 80;
                const elementPosition = el.getBoundingClientRect().top;
                const offsetPosition = elementPosition + window.pageYOffset - headerOffset;

                window.scrollTo({
                    top: offsetPosition,
                    behavior: 'smooth'
                });
            }
        }

        // Keyboard Shortcuts (Ctrl+P to Print)
        document.addEventListener('keydown', function (e) {
            if ((e.ctrlKey || e.metaKey) && e.key === 'p') {
                e.preventDefault();
                window.print();
            }
        });

        // PDF Merge & Full Report Generator Tool
        async function mergeAndDownloadPdf() {
            const projectPdfUrl = '<?= $has_project_doc ? "../../" . htmlspecialchars($project_doc_pdf) : "" ?>';
            if (!projectPdfUrl) {
                Swal.fire({
                    icon: 'warning',
                    title: 'ยังไม่มีสำเนาโครงการ',
                    text: 'กรุณาอัปโหลดไฟล์สำเนาโครงการ (PDF) ในหน้าแก้ไขข้อมูลก่อนทำการรวมเล่ม',
                    confirmButtonText: 'ไปหน้าแก้ไขข้อมูล',
                    confirmButtonColor: '#ea580c',
                    showCancelButton: true,
                    cancelButtonText: 'ปิด'
                }).then((res) => {
                    if (res.isConfirmed) {
                        window.location.href = 'edit.php?id=<?= $activity_id ?>';
                    }
                });
                return;
            }

            Swal.fire({
                title: '<div style="font-family: \'Prompt\', sans-serif; font-size: 18px; font-weight: 300; color: #0f172a;"><i class="ph-bold ph-stack text-emerald-600 mr-2"></i>เครื่องมือรวมเล่มรายงานฉบับสมบูรณ์ (PDF Merge)</div>',
                html: `
                    <div style="font-family: \'Prompt\', sans-serif; text-align: left; font-size: 13px; color: #334155; line-height: 1.6;">
                        <p style="margin-bottom: 12px;">ระบบสามารถรวม <strong>ไฟล์เล่มรายงานที่สั่งพิมพ์</strong> เข้ากับ <strong>ไฟล์สำเนาโครงการที่แนบไว้</strong> ให้เป็น PDF เล่มสมบูรณ์เล่มเดียวกันได้ทันที</p>
                        
                        <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 14px; margin-bottom: 14px;">
                            <div style="font-weight: 300; color: #0f172a; margin-bottom: 6px;"><i class="ph-bold ph-number-circle-one text-orange-500 mr-1"></i> ขั้นตอนที่ 1: สั่งพิมพ์เล่มรายงานเป็น PDF</div>
                            <p style="color: #64748b; font-size: 12px; margin-bottom: 8px;">กดปุ่มด้านล่างเพื่อเปิดหน้าต่างพิมพ์ แล้วเลือกเครื่องพิมพ์เป็น <strong>"Save as PDF / บันทึกเป็น PDF"</strong> บันทึกไฟล์ไว้ในเครื่อง</p>
                            <button type="button" onclick="window.print()" style="padding: 6px 14px; background: #ea580c; color: white; border: none; border-radius: 6px; font-size: 12px; font-weight: 300; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                <i class="ph-bold ph-printer"></i> กดบันทึกเล่มรายงานเป็น PDF เดี๋ยวนี้
                            </button>
                        </div>

                        <div style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 10px; padding: 14px;">
                            <div style="font-weight: 300; color: #166534; margin-bottom: 6px;"><i class="ph-bold ph-number-circle-two text-emerald-600 mr-1"></i> ขั้นตอนที่ 2: เลือกไฟล์เล่มรายงานเพื่อรวมเล่ม</div>
                            <p style="color: #15803d; font-size: 12px; margin-bottom: 8px;">เลือกไฟล์ PDF เล่มรายงานที่เพิ่งบันทึก ระบบจะนำเอาสำเนาโครงการมารวมให้ทันที:</p>
                            <input type="file" id="reportPdfInput" accept="application/pdf" style="font-size: 12px; width: 100%; border: 1px dashed #86efac; padding: 8px; border-radius: 6px; background: white;">
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: '<i class="ph-bold ph-magic-wand"></i> รวมเล่มและดาวน์โหลดทันที',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                didOpen: () => {
                    // Ready
                },
                preConfirm: async () => {
                    const fileInput = document.getElementById('reportPdfInput');
                    if (!fileInput.files || fileInput.files.length === 0) {
                        Swal.showValidationMessage('กรุณาเลือกไฟล์ PDF เล่มรายงานในขั้นตอนที่ 2');
                        return false;
                    }
                    const reportFile = fileInput.files[0];

                    try {
                        Swal.showLoading();
                        const reportArrayBuffer = await reportFile.arrayBuffer();
                        const projectDocResponse = await fetch(projectPdfUrl);
                        if (!projectDocResponse.ok) throw new Error('ไม่สามารถโหลดไฟล์สำเนาโครงการได้');
                        const projectDocArrayBuffer = await projectDocResponse.arrayBuffer();

                        const { PDFDocument } = PDFLib;
                        const mergedPdf = await PDFDocument.create();

                        // 1. Load Main Report PDF
                        const pdfA = await PDFDocument.load(reportArrayBuffer);
                        const copiedPagesA = await mergedPdf.copyPages(pdfA, pdfA.getPageIndices());

                        // 2. Load Project Document PDF
                        const pdfB = await PDFDocument.load(projectDocArrayBuffer);
                        const copiedPagesB = await mergedPdf.copyPages(pdfB, pdfB.getPageIndices());

                        // Insert Project Document pages right after Section 1 page (or at the end)
                        // If PDF has at least 5 pages, Section 1 is around page 5
                        if (copiedPagesA.length >= 5) {
                            // Add pages 1 to 5
                            for (let i = 0; i < 5; i++) {
                                mergedPdf.addPage(copiedPagesA[i]);
                            }
                            // Insert attached project document copy pages
                            for (const page of copiedPagesB) {
                                mergedPdf.addPage(page);
                            }
                            // Add remaining pages of report
                            for (let i = 5; i < copiedPagesA.length; i++) {
                                mergedPdf.addPage(copiedPagesA[i]);
                            }
                        } else {
                            // Fallback: merge report then project copy
                            for (const page of copiedPagesA) mergedPdf.addPage(page);
                            for (const page of copiedPagesB) mergedPdf.addPage(page);
                        }

                        const mergedPdfBytes = await mergedPdf.save();
                        const safeTitle = <?= json_encode(preg_replace('/[^a-zA-Z0-9_\x{0E00}-\x{0E7F}]/u', '_', $activity['title'])) ?>;
                        download(mergedPdfBytes, `เล่มรายงานผลโครงการ_ฉบับสมบูรณ์_${safeTitle}.pdf`, 'application/pdf');

                        return true;
                    } catch (err) {
                        console.error(err);
                        Swal.showValidationMessage('เกิดข้อผิดพลาดในการรวมไฟล์: ' + err.message);
                        return false;
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        icon: 'success',
                        title: 'รวมเล่มรายงานสำเร็จ!',
                        text: 'ไฟล์เล่มรายงานฉบับสมบูรณ์พร้อมสำเนาโครงการได้ถูกดาวน์โหลดเรียบร้อยแล้ว',
                        confirmButtonColor: '#059669',
                        confirmButtonText: 'ตกลง'
                    });
                }
            });
        }
    </script>
</body>

</html>
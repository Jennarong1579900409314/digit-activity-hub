<?php
require_once __DIR__ . '/../../config/security.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';
require_once '../../config/project_report_db.php';
require_once '../../config/project_report_helper.php';

$year = $_GET['year'] ?? '';

// FILTER: Only activities starting with "กิจกรรม"
$query = "
    SELECT 
        a.id, 
        a.title, 
        a.date, 
        a.location, 
        r.fiscal_year,
        r.responsible_person,
        r.budget_allocated,
        r.budget_spent,
        r.kpi_target_attendees,
        r.kpi_actual_attendees,
        r.kpi_actual_score,
        r.kpi_actual_satisfaction,
        r.objectives_text,
        r.output_actual,
        (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = a.id) as checkin_count
    FROM activities a
    LEFT JOIN project_operational_reports r ON a.id = r.activity_id
    WHERE a.is_deleted = 0
";

$params = [];
if (!empty($year)) {
    $query .= " AND (r.fiscal_year = ? OR (r.fiscal_year IS NULL AND '2569' = ?))";
    $params[] = $year;
    $params[] = $year;
}
$query .= " ORDER BY a.date ASC, a.id ASC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$projects = $stmt->fetchAll(PDO::FETCH_ASSOC);

$total_projects = count($projects);
$total_allocated = 0;
$total_spent = 0;
$total_attendees = 0;

foreach ($projects as $p) {
    $total_allocated += (float)($p['budget_allocated'] ?: 0);
    $total_spent += (float)($p['budget_spent'] ?: 0);
    $actualAttendees = $p['kpi_actual_attendees'] > 0 ? $p['kpi_actual_attendees'] : $p['checkin_count'];
    $total_attendees += $actualAttendees;
}

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <meta charset="UTF-8">
    <title>รายงานสรุปผลการดำเนินกิจกรรม</title>
    <style>
        * {
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            color-adjust: exact !important;
        }
        
        body {
            font-family: 'TH Sarabun New', 'Sarabun', Tahoma, sans-serif;
            background-color: #e2e8f0;
            margin: 0;
            padding: 2rem;
            color: #1e293b;
        }

        .summary-page {
            page-break-after: always;
            width: 100%;
            margin: 0;
            padding: 0;
        }
        .a4-landscape { display: flex; flex-direction: column;
            width: 297mm;
            min-height: 210mm;
            background: white;
            margin: 0 auto;
            padding: 15mm 20mm;
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
            border-radius: 8px;
            box-sizing: border-box;
            margin-bottom: 20px;
        }

        @media print {
            body { background: none; padding: 0; }
            .summary-page {
            page-break-after: always;
            width: 100%;
            margin: 0;
            padding: 0;
        }
        .a4-landscape { display: flex; flex-direction: column; box-shadow: none; padding: 0; margin: 0; width: 100%; border-radius: 0; page-break-after: always; min-height: 100%; height: 185mm; overflow: hidden; }
            .a4-landscape:last-child { page-break-after: auto; }
            .no-print { display: none !important; }
            @page { size: A4 landscape; margin: 10mm 15mm; }
        }

        .header-container { text-align: center; margin-bottom: 10px; border-bottom: 2px solid #1e293b; padding-bottom: 10px; }
        .header-title { font-size: 24pt; font-weight: bold; margin: 0 0 5px 0; color: #0f172a; }
        .header-subtitle { font-size: 18pt; font-weight: 500; margin: 0 0 5px 0; color: #334155; }
        .header-dept { font-size: 16pt; color: #475569; margin: 0; }

        .summary-stats { display: flex; justify-content: space-between; margin-bottom: 10px; font-size: 16pt; background: #f8fafc; padding: 10px 15px; border-radius: 6px; border: 1px solid #e2e8f0; }

        table { width: 100%; border-collapse: collapse; font-size: 16pt; table-layout: auto; }
        th, td { border: 1px solid #cbd5e1; padding: 6px 6px; vertical-align: middle; line-height: 1.3; }
        th { background-color: #1e293b; color: white; font-weight: 600; text-align: center; border-color: #1e293b; font-size: 16pt; }
        tbody tr:nth-child(even) { background-color: #f8fafc; }
        .text-center { text-align: center; }
        .text-left { text-align: left; }
        .text-right { text-align: right; }
        
        .badge { display: inline-block; white-space: nowrap; padding: 4px 12px; border-radius: 12px; font-size: 16pt; font-weight: bold; }
        .badge-green { background: #dcfce7; color: #166534; }
        .badge-gray { background: #f1f5f9; color: #64748b; }

        tfoot th, tfoot td { background-color: #f1f5f9; font-weight: bold; color: #0f172a; border-top: 2px solid #94a3b8; }
        .page-footer { margin-top: auto; padding-top: 8px; display: flex; justify-content: space-between; font-size: 16pt; color: #64748b; border-top: 1px solid #cbd5e1; }
                .no-print {
            position: fixed; 
            bottom: 40px; 
            right: 40px; 
            z-index: 9999;
            display: flex;
            flex-direction: column;
            gap: 15px;
            align-items: flex-end;
        }
        .btn-action { 
            color: white; 
            border: none; 
            border-radius: 50px; 
            font-size: 16pt; 
            font-weight: bold; 
            cursor: pointer; 
            display: flex; 
            flex-direction: row-reverse;
            align-items: center; 
            height: 60px;
            max-width: 60px;
            padding: 0 19px;
            overflow: hidden;
            transition: all 0.4s cubic-bezier(0.25, 1, 0.5, 1);
        }
        .btn-action:hover { 
            max-width: 300px; 
            transform: translateY(-2px); 
        }
        .btn-action svg { flex-shrink: 0; margin-left: 15px; }
        .btn-action-text { white-space: nowrap; opacity: 0; transition: opacity 0.3s ease; }
        .btn-action:hover .btn-action-text { opacity: 1; transition-delay: 0.1s; }
        
        .btn-print { background: #ea580c; box-shadow: 0 10px 25px -5px rgba(234, 88, 12, 0.6); }
        .btn-print:hover { background: #c2410c; box-shadow: 0 12px 20px -5px rgba(234, 88, 12, 0.6); }
        
        .btn-download { background: #2563eb; box-shadow: 0 10px 25px -5px rgba(37, 99, 235, 0.6); }
        .btn-download:hover { background: #1d4ed8; box-shadow: 0 12px 20px -5px rgba(37, 99, 235, 0.6); }
        

        /* Detail Page UI (Landscape Grid Layout) */
        .detail-header {
            font-size: 20pt;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 3px solid #f97316;
            padding-bottom: 8px;
            margin-bottom: 10px;
            text-align: left;
        }
        
        .detail-grid {
            display: grid;
            display: flex; flex-direction: column;
            gap: 10px;
            flex-grow: 1;
            overflow: hidden;
        }

        .info-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 12px 15px;
            box-sizing: border-box;
            display: flex;
            flex-direction: column;
        }

        .info-card h4 {
            font-size: 16pt;
            color: #334155;
            margin: 0 0 10px 0;
            border-bottom: 2px solid #cbd5e1;
            padding-bottom: 5px;
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }

        .info-row {
            margin-bottom: 8px;
            font-size: 14pt;
            display: flex;
        }
        .info-label {
            font-weight: bold;
            color: #475569;
            width: 120px;
            flex-shrink: 0;
        }
        .info-value {
            color: #0f172a;
            flex-grow: 1;
        }
        
        .text-content {
            font-size: 14pt;
            line-height: 1.5;
            color: #1e293b;
            white-space: pre-wrap;
            flex-grow: 1;
            overflow: hidden;
        }

        .img-container {
            display: flex;
            flex-direction: column;
            gap: 10px;
            height: 100%;
        }
        
        .activity-img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            border-radius: 6px;
            border: 1px solid #cbd5e1;
        }
    </style>
</head>
<body>
    
    <div class="no-print">
        <button type="button" onclick="window.print()" class="btn-action btn-download" title="บันทึกเป็น PDF">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
            <span class="btn-action-text">ดาวน์โหลดเป็น PDF</span>
        </button>
        <button type="button" onclick="window.print()" class="btn-action btn-print" title="พิมพ์รายงาน (แนวนอน)">
            <svg xmlns="http://www.w3.org/2000/svg" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
            <span class="btn-action-text">พิมพ์รายงาน</span>
        </button>
    </div>

    <!-- SUMMARY PAGES (Chunked) -->
      <?php 
          $chunks = array_chunk($projects, 7); 
          $total_chunks = count($chunks);
          foreach ($chunks as $chunk_index => $chunk): 
      ?>
      <div class="summary-page">
          <div class="header-container">
              <h1 class="header-title">รายงานสรุปผลการดำเนินกิจกรรม</h1>
              <h2 class="header-subtitle">ประจำปีงบประมาณ <?= !empty($year) ? htmlspecialchars($year) : 'ทั้งหมด' ?></h2>
              <h3 class="header-dept">คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</h3>
          </div>
  
          <div class="summary-stats">
              <div><strong style="color:#0f172a;">จำนวนกิจกรรมทั้งหมด:</strong> <span style="color:#2563eb; font-weight:bold;"><?= number_format($total_projects) ?></span> กิจกรรม</div>
              <div><strong style="color:#0f172a;">จำนวนผู้เข้าร่วมรวม:</strong> <span style="color:#059669; font-weight:bold;"><?= number_format($total_attendees) ?></span> คน</div>
          </div>
  
          <table>
              <thead>
                  <tr>
                      <th style="white-space: nowrap;">ลำดับ</th>
                      <th>ชื่อกิจกรรม</th>
                      <th style="white-space: nowrap;">วันที่จัด</th>
                      <th>ผู้รับผิดชอบ</th>
                      <th style="white-space: nowrap;">ผู้เข้าร่วม</th>
                      <th style="white-space: nowrap;">ความพึงพอใจ</th>
                      <th style="white-space: nowrap;">งบที่ใช้ (บาท)</th>
                  </tr>
              </thead>
              <tbody>
                  <?php if (empty($chunk)): ?>
                      <tr><td colspan="7" class="text-center" style="padding: 30px;">ไม่พบข้อมูลกิจกรรมตามเงื่อนไขที่เลือก</td></tr>
                  <?php else: ?>
                      <?php foreach ($chunk as $idx => $p): ?>
                          <?php 
                              $dynData = getFullProjectReportData($p['id']);
                              $dynStats = $dynData['stats'] ?? [];
                              $actual = floatval($p['kpi_actual_attendees'] ?? 0);
                              if ($actual == 0) { $actual = floatval($p['checkin_count'] ?? 0); }
                              if ($actual == 0) { $actual = floatval($dynStats['actual_attendees'] ?? 0); }
                              
                              $satisfaction = floatval($p['kpi_actual_satisfaction'] ?? 0);
                              if ($satisfaction == 0) { $satisfaction = floatval($dynStats['satisfaction_percent'] ?? 0); }
                              
                              // Calculate overall index
                              $real_index = ($chunk_index * 7) + $idx + 1;
                          ?>
                          <tr>
                              <td class="text-center" style="white-space: nowrap;"><?= $real_index ?></td>
                              <td class="text-left" style="font-weight: 500;"><div style="white-space: normal; line-height: 1.4;"><?= htmlspecialchars($p['title']) ?></div></td>
                              <td class="text-center" style="white-space: nowrap;"><?= formatThaiDate($p['date']) ?></td>
                              <td class="text-left" style="white-space: nowrap;"><?= preg_replace('/(ผู้ช่วยศาสตราจารย์\s*ดร\.|ผู้ช่วยศาสตราจารย์)\s*/u', '$1<br>', htmlspecialchars($p['responsible_person'] ?: '-')) ?></td>
                              <td class="text-center font-bold text-slate-700" style="white-space: nowrap;"><?= number_format($actual) ?></td>
                              <td class="text-center">
                                  <?php if ($satisfaction > 0): ?>
                                      <span class="badge badge-green"><?= number_format($satisfaction, 2) ?>%</span>
                                  <?php else: ?>
                                      <span class="badge badge-gray">-</span>
                                  <?php endif; ?>
                              </td>
                              <td class="text-right" style="white-space: nowrap;"><?= number_format((float)($p['budget_spent'] ?: 0), 2) ?></td>
                          </tr>
                      <?php endforeach; ?>
                  <?php endif; ?>
                  
                  <?php if ($chunk_index === $total_chunks - 1): ?>
                  <tr>
                      <td colspan="4" class="text-right" style="background-color: #f1f5f9; font-weight: bold; color: #0f172a; border-top: 2px solid #94a3b8;">รวมทั้งสิ้น</td>
                      <td class="text-center" style="background-color: #f1f5f9; font-weight: bold; color: #0f172a; border-top: 2px solid #94a3b8;"><?= number_format($total_attendees) ?></td>
                      <td class="text-center" style="background-color: #f1f5f9; font-weight: bold; color: #0f172a; border-top: 2px solid #94a3b8;">-</td>
                      <td class="text-right" style="background-color: #f1f5f9; font-weight: bold; color: #0f172a; border-top: 2px solid #94a3b8;"><?= number_format($total_spent, 2) ?></td>
                  </tr>
                  <?php endif; ?>
              </tbody>
          </table>
          <div class="page-footer">
              <div>คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</div>
              <div>พิมพ์เมื่อ: <?= date('d/m/Y H:i') ?> น.</div>
          </div>
      </div>
      <?php endforeach; ?>
        <div class="page-footer">
            <div>คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</div>
            <div>พิมพ์เมื่อ: <?= date('d/m/Y H:i') ?> น.</div>
        </div>
    </div>

    <!-- PAGE 2+: Individual Activity Details -->
    <?php foreach ($projects as $i => $p): ?>
        <?php 
            $dynData = getFullProjectReportData($p['id']);
            $dynStats = $dynData['stats'] ?? [];
            $actual = $p['kpi_actual_attendees'] > 0 ? $p['kpi_actual_attendees'] : $p['checkin_count'];
            $score = (float)($p['kpi_actual_score'] ?: 0);
            $satisfaction = (float)($p['kpi_actual_satisfaction'] ?: 0);
            if ($score == 0 && !empty($dynStats['overall_mean'])) {
                $score = (float)$dynStats['overall_mean'];
                $satisfaction = ($score / 5.0) * 100;
            }
            
            $objectives = $p['objectives_text'] ?: "เพื่อให้บรรลุวัตถุประสงค์ของการจัดกิจกรรม " . $p['title'];
            $results = $p['output_actual'] ?: "ผู้เข้าร่วมกิจกรรมทั้งหมด $actual คน\nผลการประเมินความพึงพอใจอยู่ในระดับที่น่าพึงพอใจ และบรรลุเป้าหมายที่ตั้งไว้";
        ?>
        <div class="a4-landscape">
            <div class="detail-header">
                กิจกรรมที่ <?= $i + 1 ?>: <?= htmlspecialchars($p['title']) ?>
            </div>
            
                                                <div class="detail-grid">
                
                <!-- General Info (Horizontal Grid) -->
                <div class="info-card" style="flex-shrink: 0; padding: 10px 15px;">
                    <h4 style="margin-bottom: 8px;">ข้อมูลทั่วไปของกิจกรรม</h4>
                    <div style="display: grid; grid-template-columns: 1fr 1.2fr 1fr; gap: 8px 25px;">
                        <div class="info-row" style="margin:0;">
                            <div class="info-label" style="width: 110px; white-space: nowrap;">วันที่จัด:</div>
                            <div class="info-value" style="font-size: 16pt; white-space: nowrap;"><?= formatThaiDate($p['date']) ?></div>
                        </div>
                        <div class="info-row" style="margin:0;">
                            <div class="info-label" style="width: 110px; white-space: nowrap;">สถานที่:</div>
                            <div class="info-value" style="font-size: 16pt;"><?= str_replace(' มหาวิทยาลัย', '<br>มหาวิทยาลัย', htmlspecialchars($p['location'] ?: 'ไม่ระบุ')) ?></div>
                        </div>
                        <div class="info-row" style="margin:0;">
                            <div class="info-label" style="width: 110px; white-space: nowrap;">ผู้รับผิดชอบ:</div>
                            <div class="info-value" style="font-size: 16pt;"><?= htmlspecialchars($p['responsible_person'] ?: 'ไม่ระบุ') ?></div>
                        </div>
                        <div class="info-row" style="margin:0;">
                            <div class="info-label" style="width: 110px; white-space: nowrap;">ผู้เข้าร่วม:</div>
                            <div class="info-value" style="font-size: 16pt;"><?= number_format($actual) ?> คน</div>
                        </div>
                        <div class="info-row" style="margin:0;">
                            <div class="info-label" style="width: 110px; white-space: nowrap;">ความพึงพอใจ:</div>
                            <div class="info-value" style="font-size: 16pt; white-space:nowrap;">
                                <strong style="color:#059669;"><?= number_format($score, 2) ?></strong> 
                                (ร้อยละ <?= number_format($satisfaction, 2) ?>)
                            </div>
                        </div>
                        <div class="info-row" style="margin:0;">
                            <div class="info-label" style="width: 110px; white-space: nowrap;">งบที่ใช้:</div>
                            <div class="info-value" style="font-size: 16pt;">
                                <strong style="color:#e11d48;"><?= number_format((float)($p['budget_spent'] ?: 0), 2) ?></strong> บาท
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Objectives and Results (Side by Side) -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; flex-shrink: 0;">
                    <div class="info-card" style="padding: 10px 15px;">
                        <h4 style="margin-bottom: 8px;">วัตถุประสงค์</h4>
                        <div class="text-content" style="font-size: 16pt; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden;"><?= htmlspecialchars($objectives) ?></div>
                    </div>
                    
                    <div class="info-card" style="padding: 10px 15px;">
                        <h4 style="margin-bottom: 8px;">สรุปผลการดำเนินงาน</h4>
                        <div class="text-content" style="font-size: 16pt; line-height: 1.5; display: -webkit-box; -webkit-line-clamp: 4; -webkit-box-orient: vertical; overflow: hidden;"><?= htmlspecialchars($results) ?></div>
                    </div>
                </div>

                <!-- Bottom Row: Images -->
                <div style="margin-top: 5px; display: flex; flex-direction: column; flex-grow: 1; min-height: 140px;">
                    <h4 style="font-size: 18pt; color: #334155; margin: 0 0 8px 0; border-bottom: 2px solid #cbd5e1; padding-bottom: 4px; font-weight: bold;">ภาพประกอบกิจกรรม</h4>
                    <div style="display: flex; gap: 10px; flex-grow: 1; min-height: 0;">
                        <?php 
                        $imgs = $dynData['images'] ?? [];
                        $showImgs = array_slice($imgs, 0, 4);
                        
                        for ($k=0; $k<4; $k++):
                        ?>
                            <div style="flex: 1; border: 1px solid #cbd5e1; border-radius: 8px; overflow: hidden; background: #f8fafc; display: flex; align-items: center; justify-content: center; height: 100%; min-height: 0;">
                                <?php if(isset($showImgs[$k]) && !empty(trim($showImgs[$k]))): ?>
                                    <?php 
                                        $rawUrl = $showImgs[$k];
                                        if (str_starts_with($rawUrl, 'http')) {
                                            $src = $rawUrl;
                                        } else {
                                            $cleanPath = preg_replace('/^(\.\.\/)+/', '', ltrim($rawUrl, '/'));
                                            $src = '../../' . $cleanPath;
                                        }
                                    ?>
                                    <img src="<?= htmlspecialchars($src) ?>" style="width: 100%; height: 100%; object-fit: cover;" alt="ภาพกิจกรรม">
                                <?php else: ?>
                                    <span style="color: #94a3b8; font-size: 16pt;">ไม่มีภาพประกอบ</span>
                                <?php endif; ?>
                            </div>
                        <?php endfor; ?>
                    </div>
                </div>

            </div>
          <div class="page-footer">
            <div>คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</div>
            <div>พิมพ์เมื่อ: <?= date('d/m/Y H:i') ?> น.</div>
        </div>
        </div>
    <?php endforeach; ?>

</body>
</html>
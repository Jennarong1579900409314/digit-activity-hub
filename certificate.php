<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';

if (!isset($_SESSION['portfolio_student_id'])) {
    header('Location: portfolio_login.php');
    exit;
}

$activity_id = $_GET['id'] ?? 0;
$student_id = $_SESSION['portfolio_student_id'];

// Get activity & check access
$stmt = $pdo->prepare("
    SELECT a.*, 
           COALESCE(
               NULLIF(TRIM(CONCAT_WS(' ', NULLIF(TRIM(s.first_name), ''), NULLIF(TRIM(s.last_name), ''))), ''),
               NULLIF(TRIM(c.student_name), ''),
               c.student_id
           ) as student_name 
    FROM activities a
    JOIN checkins c ON a.id = c.activity_id
    JOIN evaluations e ON a.id = e.activity_id AND c.student_id = e.student_id
    LEFT JOIN students s ON c.student_id = s.student_id
    WHERE a.id = ? AND c.student_id = ? AND a.cert_status = 'open'
");
$stmt->execute([$activity_id, $student_id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
    die("ไม่พบข้อมูลใบประกาศนียบัตร หรือคุณยังไม่ได้รับสิทธิ์");
}

$student_name = trim($data['student_name'] ?? '');
if (empty($student_name)) $student_name = 'นักศึกษาไม่ทราบชื่อ';

// XSS Protection
$student_name = htmlspecialchars($student_name, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ใบประกาศนียบัตร | <?= htmlspecialchars($student_name) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    
    <!-- Libraries for Export (Local Bundled Engines) -->
    <script src="assets/js/html2canvas-pro.min.js"></script>
    <script src="assets/js/jspdf.umd.min.js"></script>
    
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700;800&display=swap');
        
        body { font-family: 'Prompt', sans-serif; background-color: #f1f5f9; }
        
        /* Fixed A4-like aspect ratio (sqrt(2):1) for certificate wrapper */
        .cert-container {
            width: 100%;
            max-width: 1100px;
            margin: 0 auto;
            position: relative;
        }
        
        #certLayout {
            width: 100%;
            aspect-ratio: 1.414 / 1;
            background-color: white;
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            position: relative;
            overflow: hidden;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1);
        }
        
        /* Scaling text relative to container */
        .cert-text-layer {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: flex-start;
            padding-top: 18%; /* Adjusted to leave space for top logo */
            padding-bottom: 2%;
            text-align: center;
        }
    </style>
</head>
<body class="py-8 px-4">

    <!-- Controls -->
    <div class="max-w-4xl mx-auto mb-6 flex flex-col sm:flex-row items-center justify-between gap-4 bg-white p-4 rounded-2xl shadow-sm border border-slate-200">
        <a href="portfolio.php" class="text-slate-500 font-bold hover:text-slate-800 transition-colors flex items-center gap-2">
            <i class="ph-bold ph-arrow-left"></i> กลับหน้ารวม
        </a>
        
        <div class="flex gap-2">
            <button type="button" onclick="downloadImage()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl flex items-center gap-2 transition-colors">
                <i class="ph-bold ph-image text-lg"></i> โหลดรูปภาพ
            </button>
            <button type="button" onclick="downloadPDF()" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl flex items-center gap-2 shadow-md transition-colors">
                <i class="ph-bold ph-file-pdf text-lg"></i> โหลด PDF
            </button>
        </div>
    </div>

    <!-- Certificate Render Area -->
    <div class="cert-container" style="overflow-x: auto; padding-bottom: 20px;">
        <div id="certLayout" style="position:relative;width:1123px;height:794px;background:#fff;font-family:'Prompt',sans-serif;overflow:hidden;box-sizing:border-box;color:#0f172a;margin:0 auto;box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.1); flex-shrink: 0;">
            <?php if (!empty($data['cert_template'])): ?>
            <img src="<?= htmlspecialchars($data['cert_template'], ENT_QUOTES, 'UTF-8') ?>" style="position:absolute;top:0;left:0;width:100%;height:100%;object-fit:fill;z-index:1;" crossorigin="anonymous" onerror="this.style.display='none'">
            <?php endif; ?>
            <div style="position:relative;z-index:10;width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:flex-start;text-align:center;box-sizing:border-box;padding:210px 0px 0px 0px;">
                <p style="font-size:30px;font-weight:600;color:#1e3a5f;margin:0 0 5px 0;letter-spacing:0.2px;font-family:'Prompt',sans-serif; line-height: 1.5; padding-top: 5px;"><?= htmlspecialchars($data['cert_title'] ?? 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย') ?></p>
                <p style="font-size:20px;font-weight:400;color:#94a3b8;margin:0 0 20px 0;font-family:'Prompt',sans-serif; line-height: 1.5; padding-top: 2px;"><?= htmlspecialchars($data['cert_subtitle'] ?? 'ขอมอบวุฒิบัตรฉบับนี้ให้ไว้เพื่อแสดงว่า') ?></p>
                
                <h2 style="font-size:48px;font-weight:800;color:#0f172a;margin:0 0 20px 0;line-height:1.5;letter-spacing:1px;font-family:'Prompt',sans-serif; padding-top: 8px;"><?= htmlspecialchars($student_name) ?></h2>
                <div style="width:400px;height:2px;background:linear-gradient(90deg,transparent 0%,#d97706 30%,#f59e0b 50%,#d97706 70%,transparent 100%);margin:0 0 20px 0;"></div>
                
                <p style="font-size:20px;font-weight:450;color:#475569;margin:0 0 5px 0;font-family:'Prompt',sans-serif; line-height: 1.5; padding-top: 2px;"><?= htmlspecialchars($data['cert_desc1'] ?? 'ได้ผ่านการฝึกอบรมเชิงปฏิบัติการ') ?></p>
                <?php
                    $display_title = htmlspecialchars($data['title']);
                    $title_len = mb_strlen($data['title'], 'UTF-8');
                    
                    // ปรับขนาดตัวอักษรให้เล็กลงอัตโนมัติหากชื่อยาวมาก เพื่อไม่ให้บรรทัดตกแบบผิดรูป
                    $font_size = '28px';
                    if ($title_len > 80) {
                        $font_size = '20px';
                    } elseif ($title_len > 60) {
                        $font_size = '22px';
                    } elseif ($title_len > 45) {
                        $font_size = '24px';
                    }

                    // จัดการการขึ้นบรรทัดใหม่ให้สวยงามสำหรับชื่อกิจกรรมที่ยาว
                    $display_title = str_replace(
                        'สำหรับนักศึกษาแรกรับเข้าให้แก่นักศึกษาคณะเทคโนโลยีดิจิทัล',
                        'สำหรับนักศึกษาแรกรับเข้า<br>ให้แก่นักศึกษาคณะเทคโนโลยีดิจิทัล',
                        $display_title
                    );
                    $display_title = str_replace(
                        'เพื่อส่งเสริมและพัฒนาทักษะทางเทคโนโลยีสารสนเทศสำหรับนักศึกษาแรกรับเข้า',
                        'เพื่อส่งเสริมและพัฒนาทักษะทางเทคโนโลยีสารสนเทศ<br>สำหรับนักศึกษาแรกรับเข้า',
                        $display_title
                    );
                ?>
                <h3 style="font-size:<?= $font_size ?>;font-weight:700;color:#b45309;margin:0 0 25px 0;max-width:94%;line-height:1.5;font-family:'Prompt',sans-serif; padding-top: 4px;"><?= $display_title ?></h3>
                
                <p style="font-size:16px;font-weight:400;color:#475569;margin:0 0 5px 0; line-height: 1.5; padding-top: 2px;"><?= htmlspecialchars($data['cert_footer'] ?? 'ขอให้ประสบความสุขสวัสดิ์ ความเจริญ และรักษาคุณความดีไว้ตลอดไป') ?></p>
                <p style="font-size:16px;font-weight:500;color:#1e3a5f;margin:0 0 0 0; line-height: 1.5; padding-top: 2px;"><?= htmlspecialchars($data['cert_date_text'] ?? 'ให้ไว้ ณ ...') ?></p>
                
                <!-- Signature Block -->
                <div style="margin-top: 10px; display: flex; flex-direction: column; align-items: center;">
                    <?php if (!empty($data['cert_signature'])): ?>
                        <img src="<?= htmlspecialchars($data['cert_signature']) ?>" style="height: 85px; object-fit: contain; margin-bottom: 2px; margin-left: 30px; mix-blend-mode: multiply;" crossorigin="anonymous">
                    <?php else: ?>
                        <div style="height: 85px; margin-bottom: 2px;"></div>
                    <?php endif; ?>
                    <p style="font-size: 16px; font-weight: 600; color: #1e293b; margin: 0 0 2px 0; line-height: 1.5; padding-top: 2px;">
                        <?= htmlspecialchars($data['cert_signer_name'] ?? '(ผู้ช่วยศาสตราจารย์ ดร.ภูมิพงษ์ ดวงตั้ง)') ?>
                    </p>
                    <p style="font-size: 14px; font-weight: 400; color: #64748b; margin: 0; line-height: 1.5; padding-top: 2px;">
                        <?= htmlspecialchars($data['cert_signer_pos'] ?? 'คณบดีคณะเทคโนโลยีดิจิทัล') ?>
                    </p>
                </div>
            </div>
            <div style="position:absolute;z-index:10;bottom:55px;right:62px;text-align:right;">
                <span style="font-size:11px;font-weight:600;color:#94a3b8;letter-spacing:0.5px; line-height: 1.5; padding-top: 2px;"> DIGIT-ACT-<?= htmlspecialchars($activity_id) ?></span>
            </div>
        </div>
    </div>

    <!-- Script for Export -->
    <script>
        // Setup jsPDF
        window.jsPDF = window.jspdf.jsPDF;

        async function generateCanvas() {
            const certLayout = document.getElementById('certLayout');
            
            // html2canvas settings for high quality
            return await html2canvas(certLayout, {
                scale: 3, // High resolution (3x)
                useCORS: true,
                allowTaint: true,
                backgroundColor: '#ffffff'
            });
        }

        async function downloadImage() {
            try {
                Swal.fire({ title: 'กำลังสร้างรูปภาพ...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => { Swal.showLoading() } });
                
                const canvas = await generateCanvas();
                const image = canvas.toDataURL("image/png");
                
                const link = document.createElement('a');
                link.download = `Certificate_<?= htmlspecialchars($data['id']) ?>.png`;
                link.href = image;
                link.click();
                
                Swal.close();
            } catch (err) {
                console.error(err);
                Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถสร้างรูปภาพได้', 'error');
            }
        }

        async function downloadPDF() {
            try {
                Swal.fire({ title: 'กำลังสร้าง PDF...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => { Swal.showLoading() } });
                
                const canvas = await generateCanvas();
                const imgData = canvas.toDataURL("image/png");
                
                // Calculate dimensions for A4 Landscape
                // A4 size: 297mm x 210mm
                const pdf = new jsPDF({
                    orientation: "landscape",
                    unit: "mm",
                    format: "a4"
                });
                
                const pdfWidth = pdf.internal.pageSize.getWidth();
                const pdfHeight = (canvas.height * pdfWidth) / canvas.width;
                
                pdf.addImage(imgData, 'PNG', 0, 0, pdfWidth, pdfHeight);
                pdf.save(`Certificate_<?= htmlspecialchars($data['id']) ?>.pdf`);
                
                Swal.close();
            } catch (err) {
                console.error(err);
                Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถสร้าง PDF ได้', 'error');
            }
        }
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
</body>
</html>














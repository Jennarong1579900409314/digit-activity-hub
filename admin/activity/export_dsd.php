<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';

$activity_id = $_GET['activity_id'] ?? '';
if (!$activity_id) {
    die("Missing activity_id");
}

$unlocked = $_SESSION['dsd_export_unlocked_' . $activity_id] ?? false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['export_password'])) {
    if (!verify_csrf_token($_POST['csrf_token'] ?? '')) {
        $error = "โทเคนความปลอดภัยไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่";
    } else {
        $stmt = $pdo->prepare("SELECT password FROM users WHERE username = ?");
        $stmt->execute([$_SESSION['admin_user']]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($_POST['export_password'], $user['password'])) {
            $_SESSION['dsd_export_unlocked_' . $activity_id] = true;
            $unlocked = true;
        } else {
            $error = "รหัสผ่านไม่ถูกต้อง";
        }
    }
}

// Get Activity details
$stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ?");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();

if (!$activity) {
    die("Activity not found");
}

$dsd_text = "";
$checkins = [];

if ($unlocked) {
    // Fetch Checkins
    $stmt = $pdo->prepare("
        SELECT c.student_id, COALESCE(c.student_cid, s.cid) as student_cid
        FROM checkins c 
        LEFT JOIN students s ON c.student_id = s.student_id 
        WHERE c.activity_id = ? 
        ORDER BY c.checkin_time ASC
    ");
    $stmt->execute([$activity_id]);
    $checkins = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $hours = (int)($activity['hours'] ?? 3);
    $points = (int)($activity['points'] ?? 0);

    foreach ($checkins as $c) {
        $decrypted_cid = decrypt_cid($c['student_cid']);
        // Format: หมายเลขบัตรประชาชน,คะแนนความดี,จำนวนชั่วโมง,
        $dsd_text .= $decrypted_cid . "," . $points . "," . $hours . ",\n";
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Export for DSD - <?= htmlspecialchars($activity['title']) ?></title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        @import url('https://fonts.googleapis.com/css2?family=Fira+Code:wght@400;500&display=swap');
        body { font-family: 'Prompt', sans-serif; }
        .font-mono { font-family: 'Fira Code', monospace; }
        
        /* Custom Scrollbar for Textarea */
        textarea::-webkit-scrollbar {
            width: 8px;
        }
        textarea::-webkit-scrollbar-track {
            background: rgba(15, 23, 42, 0.5);
            border-radius: 8px;
        }
        textarea::-webkit-scrollbar-thumb {
            background: rgba(56, 189, 248, 0.3);
            border-radius: 8px;
        }
        textarea::-webkit-scrollbar-thumb:hover {
            background: rgba(56, 189, 248, 0.6);
        }
    </style>
</head>
<body class="bg-slate-50 min-h-screen relative overflow-x-hidden selection:bg-orange-500 selection:text-white">

    <!-- Decorative Background -->
    <div class="fixed inset-0 z-0 pointer-events-none overflow-hidden">
        <div class="absolute top-[-10%] left-[-10%] w-[40%] h-[40%] rounded-full bg-orange-400/20 blur-[120px]"></div>
        <div class="absolute bottom-[-10%] right-[-10%] w-[50%] h-[50%] rounded-full bg-slate-400/20 blur-[120px]"></div>
        <div class="absolute top-[40%] left-[60%] w-[30%] h-[30%] rounded-full bg-amber-400/10 blur-[100px]"></div>
    </div>

    <div class="max-w-5xl mx-auto px-4 py-8 relative z-10">
        
        <!-- Header & Back Button -->
        <div class="mb-8 flex items-center justify-between">
            <a href="view.php?id=<?= $activity_id ?>" class="group flex items-center gap-2 px-4 py-2 bg-white/60 hover:bg-white backdrop-blur-md border border-white/80 rounded-full text-slate-600 hover:text-orange-600 shadow-sm transition-all hover:shadow-md">
                <div class="w-8 h-8 rounded-full bg-slate-100 group-hover:bg-orange-100 flex items-center justify-center transition-colors">
                    <i class="ph-bold ph-arrow-left text-lg"></i>
                </div>
                <span class="font-bold text-sm pr-2">กลับไปหน้ากิจกรรม</span>
            </a>
        </div>

        <div class="bg-white/80 backdrop-blur-xl rounded-[2rem] shadow-[0_8px_30px_rgb(0,0,0,0.04)] border border-white/80 overflow-hidden ring-1 ring-slate-900/5">
            
            <!-- Hero Header Section -->
            <div class="p-8 md:p-10 bg-slate-900 text-white relative overflow-hidden border-b-4 border-orange-500">
                <!-- Abstract Shapes in Header -->
                <div class="absolute top-0 right-0 w-[500px] h-[500px] bg-gradient-to-bl from-orange-500/20 via-orange-500/5 to-transparent rounded-full blur-[80px] translate-x-1/3 -translate-y-1/3 pointer-events-none"></div>
                <div class="absolute bottom-0 left-0 w-[300px] h-[300px] bg-slate-800/50 rounded-full blur-[60px] -translate-x-1/2 translate-y-1/2 pointer-events-none"></div>
                
                <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-6 relative z-10">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 bg-orange-500/20 text-orange-300 rounded-full text-xs font-bold tracking-wide mb-4 border border-orange-500/30 shadow-inner">
                            <i class="ph-fill ph-check-circle"></i> ระบบประมวลผลข้อมูล
                        </div>
                        <h1 class="text-3xl md:text-4xl font-black mb-2 tracking-tight flex items-center gap-3 drop-shadow-md">
                            ส่งออกข้อมูล DSD
                            <i class="ph-fill ph-export text-orange-400 animate-pulse drop-shadow-[0_0_8px_rgba(249,115,22,0.5)]"></i>
                        </h1>
                        <p class="text-slate-300 font-medium line-clamp-1 max-w-2xl">
                            กิจกรรม: <span class="text-white"><?= htmlspecialchars($activity['title']) ?></span>
                        </p>
                    </div>
                    
                    <!-- Stats Badge -->
                    <div class="flex items-center gap-4 bg-slate-800/80 backdrop-blur-md border border-slate-700/50 p-4 rounded-2xl shrink-0 shadow-lg">
                        <div class="w-12 h-12 bg-gradient-to-br from-orange-400 to-orange-600 text-white rounded-xl flex items-center justify-center shadow-inner shadow-white/20">
                            <i class="ph-fill ph-users-three text-2xl"></i>
                        </div>
                        <div>
                            <div class="text-xs text-slate-400 font-medium mb-0.5">จำนวนผู้เข้าร่วม</div>
                            <div class="text-2xl font-black text-white drop-shadow-sm"><?= $unlocked ? count($checkins) : '?' ?> <span class="text-sm font-normal text-slate-500">คน</span></div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="p-6 md:p-10">
                <?php if (!$unlocked): ?>
                
                <!-- Password Protection Form -->
                <div class="max-w-md mx-auto py-12">
                    <div class="text-center mb-8">
                        <div class="w-20 h-20 bg-gradient-to-br from-rose-100 to-red-100 text-rose-500 rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-sm border border-rose-200">
                            <i class="ph-fill ph-lock-key text-4xl"></i>
                        </div>
                        <h2 class="text-2xl font-black text-slate-800 tracking-tight mb-2">ยืนยันตัวตนก่อนเข้าถึงข้อมูล</h2>
                        <p class="text-sm text-slate-500 font-medium px-4">ข้อมูลในส่วนนี้เป็นข้อมูลส่วนบุคคล (หมายเลขบัตรประชาชน 13 หลัก) กรุณาใส่รหัสผ่านแอดมินของท่านเพื่อปลดล็อค</p>
                    </div>

                    <?php if (isset($error)): ?>
                        <div class="bg-rose-50 text-rose-600 p-4 rounded-xl text-sm mb-6 border border-rose-200 flex items-center justify-center gap-2 font-bold animate-shake">
                            <i class="ph-fill ph-warning-circle text-lg"></i> <?= $error ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-6">
                            <label class="block text-sm font-bold text-slate-700 mb-2">รหัสผ่านแอดมิน</label>
                            <div class="relative">
                                <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none">
                                    <i class="ph-bold ph-key text-slate-400 text-lg"></i>
                                </div>
                                <input type="password" name="export_password" class="w-full pl-11 pr-4 py-3.5 bg-white border border-slate-200 rounded-xl focus:ring-4 focus:ring-orange-500/20 focus:border-orange-500 outline-none transition-all shadow-sm font-medium" required autofocus placeholder="กรอกรหัสผ่านของคุณ">
                            </div>
                        </div>
                        <button type="submit" class="w-full bg-slate-900 hover:bg-slate-800 text-white font-bold py-3.5 rounded-xl transition-all shadow-md hover:shadow-lg flex items-center justify-center gap-2 group">
                            ปลดล็อคข้อมูล <i class="ph-bold ph-arrow-right group-hover:translate-x-1 transition-transform"></i>
                        </button>
                    </form>
                </div>

                <?php else: ?>

                <!-- Instructions -->
                <div class="bg-gradient-to-r from-amber-50 to-orange-50 border border-amber-200/60 rounded-2xl p-5 md:p-6 mb-8 flex flex-col md:flex-row gap-4 md:gap-5">
                    <div class="w-12 h-12 bg-amber-100 text-amber-600 rounded-xl flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-lightbulb text-2xl"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-amber-900 mb-2">วิธีการนำไปใช้งาน:</h3>
                        <ol class="list-decimal list-inside text-sm text-amber-800 space-y-1 font-medium mb-3">
                            <li>กดปุ่ม <span class="bg-amber-200/50 px-2 py-0.5 rounded text-amber-900">คัดลอกข้อมูล</span> ด้านล่างนี้</li>
                            <li>นำไปวางในช่อง <span class="bg-amber-200/50 px-2 py-0.5 rounded text-amber-900">Upload Multiple Records</span> ของระบบ DSD (ระบบมหาลัย)</li>
                        </ol>
                        <div class="text-[13px] text-amber-700 bg-amber-200/30 px-3 py-2 rounded-lg inline-block border border-amber-200/50">
                            <i class="ph-bold ph-info"></i> รูปแบบที่ระบบคัดลอกให้: <span class="font-bold text-amber-900">เว้นวรรคด้วย Tab (ตามที่ DSD ต้องการจริงๆ)</span>
                        </div>
                    </div>
                </div>

                <?php if (empty($checkins)): ?>
                <div class="bg-rose-50 text-rose-600 p-6 rounded-2xl text-center border border-rose-200">
                    <i class="ph-fill ph-warning-circle text-4xl mb-2"></i>
                    <h3 class="text-lg font-bold">ยังไม่มีข้อมูลผู้เข้าร่วม</h3>
                    <p class="text-sm mt-1">กิจกรรมนี้ยังไม่มีนักศึกษาเช็คอิน จึงไม่สามารถส่งออกข้อมูลได้ครับ</p>
                </div>
                <?php else: ?>
                <!-- Data Output Block -->
                <div class="bg-white rounded-[24px] shadow-xl overflow-hidden border border-slate-200 ring-1 ring-black/5">
                    <!-- Terminal Header -->
                    <div class="bg-emerald-600 px-4 py-3 flex items-center justify-between border-b border-emerald-700">
                        <div class="flex items-center gap-2">
                            <div class="w-3 h-3 rounded-full bg-rose-500"></div>
                            <div class="w-3 h-3 rounded-full bg-amber-500"></div>
                            <div class="w-3 h-3 rounded-full bg-orange-500"></div>
                        </div>
                        <div class="text-sm font-bold text-white select-none flex items-center gap-2"><i class="ph-bold ph-microsoft-excel logo-icon"></i> dsd_export_data.csv</div>
                        <div class="w-12"></div> <!-- Spacer for center alignment -->
                    </div>

                    <!-- Excel-like Table -->
                    <div class="overflow-y-auto max-h-[400px] bg-white">
                        <table class="w-full text-sm text-slate-700 border-collapse" id="dsdTable">
                            <thead class="bg-slate-100 text-slate-600 sticky top-0 shadow-sm z-10">
                                <tr>
                                    <th class="border border-slate-200 px-4 py-2 font-bold text-center w-12 bg-slate-200">#</th>
                                    <th class="border border-slate-200 px-4 py-2 font-bold text-left bg-slate-100">A</th>
                                    <th class="border border-slate-200 px-4 py-2 font-bold text-center bg-slate-100">B</th>
                                    <th class="border border-slate-200 px-4 py-2 font-bold text-center bg-slate-100">C</th>
                                </tr>
                            </thead>
                            <tbody class="font-mono text-[13px]">
                                <?php 
                                $rowNum = 1;
                                foreach ($checkins as $c): 
                                    $decrypted_cid = decrypt_cid($c['student_cid']);
                                ?>
                                <tr class="hover:bg-blue-50/50">
                                    <td class="border border-slate-200 px-4 py-1.5 text-center text-slate-400 bg-slate-50 font-sans"><?= $rowNum++ ?></td>
                                    <td class="border border-slate-200 px-4 py-1.5 text-slate-800"><?= htmlspecialchars($decrypted_cid) ?></td>
                                    <td class="border border-slate-200 px-4 py-1.5 text-center text-slate-800"><?= $points ?></td>
                                    <td class="border border-slate-200 px-4 py-1.5 text-center text-slate-800"><?= $hours ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <!-- Hidden textarea for raw tab-separated text to be copied/downloaded -->
                        <textarea id="dsdData" class="hidden"><?= htmlspecialchars($dsd_text) ?></textarea>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="mt-8 flex flex-col sm:flex-row items-center justify-center gap-4">
                    <button type="button" onclick="copyToClipboard()" id="copyBtn" class="w-full sm:w-auto px-8 py-3.5 bg-orange-500 hover:bg-orange-600 text-white font-bold rounded-xl shadow-lg hover:shadow-xl shadow-orange-500/30 hover:-translate-y-1 transition-all flex items-center justify-center gap-2 group">
                        <i class="ph-bold ph-copy text-xl group-hover:scale-110 transition-transform"></i>
                        <span class="text-base tracking-wide">คัดลอกข้อมูลทั้งหมด</span>
                    </button>
                    
                    <button type="button" onclick="downloadExcel()" class="w-full sm:w-auto px-8 py-3.5 bg-emerald-500 hover:bg-emerald-600 text-white font-bold rounded-xl shadow-lg hover:shadow-xl shadow-emerald-500/30 hover:-translate-y-1 transition-all flex items-center justify-center gap-2 group">
                        <i class="ph-bold ph-microsoft-excel text-xl group-hover:-translate-y-1 transition-transform"></i>
                        <span class="text-base tracking-wide">โหลดเป็น Excel</span>
                    </button>
                    <button type="button" onclick="downloadTxt()" class="w-full sm:w-auto px-8 py-3.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl border border-slate-200 hover:border-slate-300 transition-all flex items-center justify-center gap-2 group">
                        <i class="ph-bold ph-download-simple text-xl group-hover:-translate-y-1 transition-transform"></i>
                        <span class="text-base tracking-wide">ดาวน์โหลดไฟล์ .txt</span>
                    </button>
                </div>

                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

            <script>
        function copyToClipboard() {
            // Generate TAB separated data exactly like Excel
            let textToCopy = '';
            <?php foreach ($checkins as $c): 
                $decrypted_cid = decrypt_cid($c['student_cid']);
            ?>
            textToCopy += '<?= $decrypted_cid ?>' + '\t' + '<?= $points ?>' + '\t' + '<?= $hours ?>' + '\n';
            <?php endforeach; ?>
            
            // Remove the very last newline to prevent empty rows
            textToCopy = textToCopy.replace(/[\r\n]+$/, '');
            
            navigator.clipboard.writeText(textToCopy).then(() => {
                const btn = document.getElementById('copyBtn');
                const originalHtml = btn.innerHTML;
                
                btn.innerHTML = '<i class="ph-bold ph-check-circle text-xl"></i><span class="text-base tracking-wide">คัดลอกสำเร็จ!</span>';
                btn.classList.remove('bg-orange-500', 'hover:bg-orange-600', 'shadow-orange-500/30');
                btn.classList.add('bg-blue-600', 'hover:bg-blue-700', 'shadow-blue-600/30');
                
                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.classList.remove('bg-blue-600', 'hover:bg-blue-700', 'shadow-blue-600/30');
                    btn.classList.add('bg-orange-500', 'hover:bg-orange-600', 'shadow-orange-500/30');
                }, 3000);
            }).catch(err => {
                alert('ไม่สามารถคัดลอกได้อัตโนมัติ กรุณากด Ctrl+C เพื่อคัดลอก');
            });
        }

        function downloadTxt() {
            const text = document.getElementById('dsdData').value.replace(/[\r\n]+$/, '').trim();
            const blob = new Blob([text], { type: 'text/plain;charset=utf-8' });
            const anchor = document.createElement('a');
            anchor.download = 'dsd_export_<?= date("Ymd_His") ?>.txt';
            anchor.href = window.URL.createObjectURL(blob);
            anchor.target = '_blank';
            anchor.style.display = 'none';
            document.body.appendChild(anchor);
            anchor.click();
            document.body.removeChild(anchor);
        }
        
        function downloadExcel() {
            let tableHtml = '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
            tableHtml += '<head><meta charset="utf-8"><style> td { mso-number-format:"\\@"; } </style></head>';
            tableHtml += '<body><table>';
            
            <?php foreach ($checkins as $c): 
                $decrypted_cid = decrypt_cid($c['student_cid']);
            ?>
            tableHtml += '<tr><td><?= htmlspecialchars($decrypted_cid) ?></td><td><?= $points ?></td><td><?= $hours ?></td></tr>';
            <?php endforeach; ?>
            
            tableHtml += '</table></body></html>';
            
            const blob = new Blob([tableHtml], { type: 'application/vnd.ms-excel' });
            const anchor = document.createElement('a');
            anchor.download = 'dsd_export_<?= date("Ymd_His") ?>.xls';
            anchor.href = window.URL.createObjectURL(blob);
            anchor.target = '_blank';
            anchor.style.display = 'none';
            document.body.appendChild(anchor);
            anchor.click();
            document.body.removeChild(anchor);
        }
    </script>
</body>
</html>

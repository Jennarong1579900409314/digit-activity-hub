<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student e-Portfolio | <?= htmlspecialchars($student_name) ?></title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        .font-light { font-weight: 300 !important; }
        .font-normal { font-weight: 400 !important; }
        .glass-panel-dark { background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(16px); border: 1px solid rgba(255, 255, 255, 0.15); box-shadow: 0 4px 30px rgba(0, 0, 0, 0.1); }

        /* 5-Tier Responsive Architecture: Mobile -> Tablet -> Notebook -> Desktop -> Large Display */
        .pf-shell {
            width: 100%;
            max-width: 100%;
            margin-left: auto;
            margin-right: auto;
            padding-left: 14px;
            padding-right: 14px;
        }
        .pf-summary-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
            width: 100%;
            margin-bottom: 2.5rem;
        }
        .pf-hero-card {
            padding: 20px;
            border-radius: 1.5rem;
        }
        .pf-score-card {
            width: 100%;
        }
        .pf-responsive-table {
            width: 100%;
            border-collapse: collapse;
        }
        @media (min-width: 640px) {
            .pf-shell { padding-left: 24px; padding-right: 24px; }
            .pf-hero-card { padding: 28px; border-radius: 2rem; }
            .pf-score-card { width: auto; min-width: 180px; }
            .pf-summary-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 18px; }
            .pf-summary-grid > :last-child { grid-column: span 2 / span 2; }
        }
        @media (min-width: 768px) {
            .pf-summary-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; }
            .pf-summary-grid > :last-child { grid-column: auto; }
            .pf-hero-card { padding: 34px 38px; }
        }
        @media (min-width: 1024px) {
            .pf-shell { max-width: 1180px; padding-left: 28px; padding-right: 28px; }
            .pf-summary-grid { gap: 24px; }
        }
        @media (min-width: 1280px) {
            .pf-shell { max-width: 1400px; padding-left: 36px; padding-right: 36px; }
        }
        @media (min-width: 1536px) {
            .pf-shell { max-width: 1640px; padding-left: 44px; padding-right: 44px; }
            .pf-hero-card { padding: 40px 46px; }
        }
        @media (max-width: 767px) {
            .pf-responsive-table thead { display: none; }
            .pf-responsive-table,
            .pf-responsive-table tbody,
            .pf-responsive-table tr,
            .pf-responsive-table td {
                display: block;
                width: 100% !important;
                min-width: 0 !important;
            }
            .pf-responsive-table tbody tr {
                padding: 14px 16px;
                border-bottom: 1px solid #f1f5f9;
            }
            .pf-responsive-table tbody tr:last-child { border-bottom: none; }
            .pf-responsive-table tbody td:not([colspan]) {
                padding: 3px 0 !important;
                text-align: left !important;
                white-space: normal !important;
            }
            .pf-responsive-table tbody td:first-child:not([colspan]) {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                width: auto !important;
                min-width: 26px !important;
                padding: 2px 9px !important;
                border-radius: 999px;
                background: #f1f5f9;
                font-size: 12px;
                margin-right: 8px;
                margin-bottom: 4px;
            }
            .pf-responsive-table tbody td:first-child:not([colspan]) > div { display: none; }
            .pf-responsive-table tbody td:nth-child(2):not([colspan]) {
                display: inline-block;
                width: auto !important;
                font-size: 12.5px;
            }
            .pf-responsive-table tbody td:nth-child(3):not([colspan]) {
                padding: 6px 0 10px 0 !important;
                font-size: 14px;
            }
            .pf-responsive-table tbody td:nth-child(4):not([colspan]) > a,
            .pf-responsive-table tbody td:nth-child(4):not([colspan]) > span {
                width: 100%;
                justify-content: center;
            }
        }
    </style>
</head>
<body class="text-slate-800 pb-20">

    <!-- Navbar -->
    <nav class="bg-white border-b border-slate-200 sticky top-0 z-50 shadow-sm">
        <div class="pf-shell h-16 flex items-center justify-between">
            <div class="flex items-center gap-2">
                <div class="w-8 h-8 bg-gradient-to-tr from-blue-600 to-purple-600 rounded-lg flex items-center justify-center">
                    <i class="ph-bold ph-student text-white"></i>
                </div>
                <span class="font-light text-lg tracking-tight">e-Portfolio</span>
            </div>
            <div class="flex items-center gap-1 sm:gap-2">
                <a href="api/index.php?action=exportTranscriptPDF&student_id=<?= urlencode($student_id) ?>" target="_blank" rel="noopener noreferrer" onclick="return handlePortfolioTranscriptClick(event, this.href)" class="text-sm font-light text-blue-600 hover:text-blue-700 hover:bg-blue-50 px-2 sm:px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                    <i class="ph-bold ph-printer text-lg sm:text-base"></i> <span class="hidden sm:inline-block">พิมพ์ Transcript</span>
                </a>
                <a href="request_activity.php" class="text-sm font-light text-amber-600 hover:text-amber-700 hover:bg-amber-50 px-2 sm:px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                    <i class="ph-bold ph-lightbulb text-lg sm:text-base"></i> <span class="hidden sm:inline-block">เปิดกิจกรรม</span>
                </a>
                <button type="button" onclick="openPasswordModal()" class="text-sm font-light text-slate-600 hover:text-slate-900 hover:bg-slate-100 px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1 hidden sm:flex">
                    <i class="ph-bold ph-key"></i> เปลี่ยนรหัสผ่าน
                </button>
                <button type="button" onclick="openPasswordModal()" class="text-xl font-light text-slate-600 hover:text-slate-900 hover:bg-slate-100 p-2 rounded-lg transition-colors flex items-center justify-center sm:hidden">
                    <i class="ph-bold ph-key"></i>
                </button>
                <a href="?logout=1" class="text-sm font-light text-red-500 hover:text-red-700 hover:bg-red-50 px-3 py-1.5 rounded-lg transition-colors flex items-center gap-1">
                    <i class="ph-bold ph-sign-out hidden sm:inline-block"></i> <span class="hidden sm:inline-block">ออกจากระบบ</span>
                    <i class="ph-bold ph-sign-out text-xl sm:hidden inline-block"></i>
                </a>
            </div>
        </div>
    </nav>

    <main class="pf-shell pt-5 sm:pt-8">
        
        <!-- Action Buttons -->
        <div class="flex flex-wrap gap-3 mb-6">
            <a href="./" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-slate-600 hover:bg-slate-50 hover:text-slate-800 font-light text-sm border border-slate-200 shadow-sm transition-all duration-300 group hover:shadow-md">
                <i class="ph-bold ph-arrow-left group-hover:-translate-x-1 transition-transform"></i>
                กลับหน้าแรก
            </a>
            
            <?php 
            // Fetch global settings to check if Freshman Service is enabled
            $stmtSet = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
            $resSet = $stmtSet->fetchColumn();
            $globalSettings = $resSet ? json_decode($resSet, true) : [];
            $isFreshmanServiceOpen = isset($globalSettings['isFreshmanServiceOpen']) ? filter_var($globalSettings['isFreshmanServiceOpen'], FILTER_VALIDATE_BOOLEAN) : true;
            
            // เช็คว่าเป็นน้องปี 1 หรือไม่ (คร่าวๆ จากรหัสนักศึกษา 2 ตัวแรกเทียบกับปีปัจจุบัน)
            $prefix = (int)substr($student_id, 0, 2);
            $current_month = (int)date('n');
            $current_year_ad = (int)date('Y');
            $current_be = $current_year_ad + 543;
            $academic_year_be = ($current_month >= 6) ? $current_be : $current_be - 1; // อิงตามปฏิทินที่เปิดเทอม 1 ในเดือนมิถุนายน (6)
            $academic_prefix = (int)substr((string)$academic_year_be, 2, 2);
            $year_num = $academic_prefix - $prefix + 1;
            
            // ถ้าเป็นน้องปี 1 (หรือปี 2 ที่เพิ่งเปิดเทอม) โชว์ปุ่มสร้างบัตร (และต้องเปิดระบบอยู่)
            if ($isFreshmanServiceOpen && ($year_num === 1 || $year_num === 0)): 
            ?>
            <a href="student_hub.php?student_id=<?= htmlspecialchars($student_id) ?>" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-gradient-to-r from-blue-500 to-purple-600 text-white font-light text-sm shadow-md hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300">
                <i class="ph-bold ph-squares-four"></i>
                ศูนย์บริการนักศึกษาปี 1 (สร้างบัตร/จองเสื้อ)
            </a>
            <?php endif; ?>
        </div>
        <!-- Profile Header -->
        <div class="pf-hero-card bg-slate-900 relative overflow-hidden shadow-xl mb-8">
            <div class="absolute top-0 right-0 w-64 h-64 bg-blue-500 rounded-full mix-blend-screen filter blur-3xl opacity-30 translate-x-1/3 -translate-y-1/3"></div>
            <div class="absolute bottom-0 left-0 w-64 h-64 bg-purple-500 rounded-full mix-blend-screen filter blur-3xl opacity-30 -translate-x-1/3 translate-y-1/3"></div>
            
            <div class="relative z-10 flex flex-col md:flex-row items-center gap-8 text-white">
                
                <div class="profile-avatar-card relative group shrink-0">
                    <div class="absolute inset-0 bg-blue-400/30 rounded-full blur-2xl opacity-70 group-hover:opacity-100 transition-opacity"></div>
                    <div id="student-avatar-container" aria-label="Student avatar" class="relative w-32 h-32 bg-slate-800 rounded-full border-4 border-slate-600 shadow-inner flex items-center justify-center shrink-0 select-none overflow-hidden ring-4 ring-white/10" data-student-id="<?= htmlspecialchars($student['student_id'], ENT_QUOTES, 'UTF-8') ?>">
                        <?php if (!empty($student['profile_image']) && file_exists(dirname(__DIR__) . '/uploads/profiles/' . $student['profile_image'])): ?>
                            <img src="uploads/profiles/<?= htmlspecialchars($student['profile_image'], ENT_QUOTES, 'UTF-8') ?>" class="w-full h-full object-cover" alt="Profile Image">
                        <?php else: ?>
                            <i class="ph-fill ph-user-circle text-6xl text-slate-500"></i>
                        <?php endif; ?>
                    </div>
                    <div id="student-avatar-job-label" class="absolute -bottom-2 left-1/2 -translate-x-1/2 px-3 py-1 bg-white text-slate-800 rounded-full shadow-lg border border-slate-100 text-[11px] font-light whitespace-nowrap">
                        Avatar
                    </div>
                </div>
                
                <div class="text-center md:text-left flex-1">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-slate-800 border border-slate-700 text-xs font-light text-slate-300 mb-3">
                        <i class="ph-fill ph-identification-card"></i>
                        <?= htmlspecialchars($student_id) ?>
                    </div>
                    <h1 class="text-3xl md:text-4xl font-light mb-2"><?= htmlspecialchars($student_name) ?></h1>
                    <p class="text-slate-400 font-light text-lg"><i class="ph-fill ph-graduation-cap"></i> <?= htmlspecialchars($student_major) ?></p>
                </div>
                
                <div class="pf-score-card glass-panel-dark rounded-[1.5rem] p-5 sm:p-6 text-center shrink-0 relative overflow-hidden group hover:scale-105 transition-transform duration-300 cursor-default">
                    <div class="absolute -top-10 -right-10 w-20 h-20 bg-yellow-400 rounded-full mix-blend-screen filter blur-xl opacity-50 group-hover:opacity-80 transition-opacity"></div>
                    <div class="absolute -bottom-10 -left-10 w-20 h-20 bg-emerald-400 rounded-full mix-blend-screen filter blur-xl opacity-30 group-hover:opacity-60 transition-opacity"></div>
                    
                    <p class="text-white/70 font-light text-xs mb-2 tracking-wider uppercase">คะแนนสะสมรวม</p>
                    <div class="flex justify-center items-end gap-1.5 mb-3">
                        <span class="text-5xl font-light text-white leading-none drop-shadow-md"><?= $total_points ?></span>
                        <span class="text-white/80 font-light text-sm mb-1">แต้ม</span>
                    </div>
                    <div class="inline-flex items-center justify-center gap-1.5 px-4 py-1.5 bg-white/20 text-white rounded-full text-xs font-light shadow-inner">
                        <i class="ph-fill ph-medal text-yellow-300 text-sm"></i> ระดับ <?= $rank ?>
                    </div>
                </div>
                
            </div>
        </div>
        
        <!-- Activity Summary Widget -->
        <h2 class="text-xl font-light text-slate-800 mb-6 flex items-center gap-2">
            <i class="ph-fill ph-chart-pie-slice text-purple-600"></i>
            สรุปความคืบหน้ากิจกรรมที่เข้าร่วม
            <?php 
                $is_transfer = ($activity_summary['year_level'] === 'transfer');
                $badge_text = $is_transfer ? 'ภาคเทียบโอน' : 'ภาคปกติ';
                $badge_bg = $is_transfer ? 'bg-orange-100 text-orange-600 border-orange-200' : 'bg-blue-100 text-blue-600 border-blue-200';
            ?>
            <span class="text-xs font-light px-2.5 py-1 rounded-full border <?= $badge_bg ?> ml-1"><?= $badge_text ?></span>
        </h2>
        
        <div class="pf-summary-grid">
            <!-- Mandatory Card -->
            <div class="bg-white rounded-[24px] p-6 shadow-[0_2px_15px_-3px_rgba(0,0,0,0.07),0_10px_20px_-2px_rgba(0,0,0,0.04)] border border-slate-100 hover:-translate-y-1 hover:shadow-[0_10px_25px_-3px_rgba(225,29,72,0.15)] transition-all duration-300 relative overflow-hidden group">
                <div class="flex justify-between items-start mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-red-50 text-red-500 flex items-center justify-center shadow-inner group-hover:scale-110 group-hover:bg-red-500 group-hover:text-white transition-all duration-300">
                        <i class="ph-fill ph-push-pin text-2xl"></i>
                    </div>
                    <div class="text-right">
                        <h3 class="text-slate-500 font-extrabold text-xs tracking-wider uppercase mb-1">กิจกรรมบังคับ</h3>
                        <p class="text-slate-400 text-[11px] font-light">กำหนด <?= htmlspecialchars($activity_summary['mandatory_required']) ?> กิจกรรม</p>
                    </div>
                </div>
                
                <?php 
                    $man_pct = min(100, ($activity_summary['total_mandatory_equivalent'] / max(1, $activity_summary['mandatory_required'])) * 100); 
                ?>
                <div class="flex items-end justify-between mb-3">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-5xl font-light text-slate-800 tracking-tighter"><?= htmlspecialchars($activity_summary['total_mandatory_equivalent']) ?></span>
                        <span class="text-xl font-light text-slate-300">/ <?= htmlspecialchars($activity_summary['mandatory_required']) ?></span>
                    </div>
                    <span class="text-red-600 font-light text-[11px] bg-red-50 px-2.5 py-1 rounded-lg border border-red-100"><?= round($man_pct) ?>%</span>
                </div>
                
                <div class="w-full bg-slate-100 rounded-full h-2 shadow-inner overflow-hidden">
                    <div class="bg-gradient-to-r from-red-500 to-rose-500 h-full rounded-full transition-all duration-1000 ease-out relative" style="width: <?= $man_pct ?>%">
                        <div class="absolute inset-0 bg-white/20 w-full h-full transform -skew-x-12 translate-x-[-100%] group-hover:translate-x-[200%] transition-transform duration-1000"></div>
                    </div>
                </div>
            </div>

            <!-- Elective Card -->
            <div class="bg-white rounded-[24px] p-6 shadow-[0_2px_15px_-3px_rgba(0,0,0,0.07),0_10px_20px_-2px_rgba(0,0,0,0.04)] border border-slate-100 hover:-translate-y-1 hover:shadow-[0_10px_25px_-3px_rgba(59,130,246,0.15)] transition-all duration-300 relative overflow-hidden group">
                <div class="flex justify-between items-start mb-6">
                    <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center shadow-inner group-hover:scale-110 group-hover:bg-blue-500 group-hover:text-white transition-all duration-300">
                        <i class="ph-fill ph-star text-2xl"></i>
                    </div>
                    <div class="text-right">
                        <h3 class="text-slate-500 font-extrabold text-xs tracking-wider uppercase mb-1">กิจกรรมทางเลือก</h3>
                        <p class="text-slate-400 text-[11px] font-light">กำหนด <?= htmlspecialchars($activity_summary['elective_required']) ?> กิจกรรม</p>
                    </div>
                </div>
                
                <?php 
                    $ele_pct = min(100, ($activity_summary['elective_completed'] / max(1, $activity_summary['elective_required'])) * 100); 
                ?>
                <div class="flex items-end justify-between mb-3">
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-5xl font-light text-slate-800 tracking-tighter"><?= htmlspecialchars($activity_summary['elective_completed']) ?></span>
                        <span class="text-xl font-light text-slate-300">/ <?= htmlspecialchars($activity_summary['elective_required']) ?></span>
                    </div>
                    <span class="text-blue-600 font-light text-[11px] bg-blue-50 px-2.5 py-1 rounded-lg border border-blue-100"><?= round($ele_pct) ?>%</span>
                </div>
                
                <div class="w-full bg-slate-100 rounded-full h-2 shadow-inner overflow-hidden">
                    <div class="bg-gradient-to-r from-blue-500 to-indigo-500 h-full rounded-full transition-all duration-1000 ease-out relative" style="width: <?= $ele_pct ?>%">
                        <div class="absolute inset-0 bg-white/20 w-full h-full transform -skew-x-12 translate-x-[-100%] group-hover:translate-x-[200%] transition-transform duration-1000"></div>
                    </div>
                </div>
            </div>
            
            <!-- Status Card -->
            <div class="bg-gradient-to-br <?= $activity_summary['is_passed'] ? 'from-emerald-400 to-teal-500 shadow-[0_10px_25px_-3px_rgba(16,185,129,0.4)]' : 'from-orange-400 to-rose-500 shadow-[0_10px_25px_-3px_rgba(249,115,22,0.4)]' ?> rounded-[24px] p-6 relative overflow-hidden text-white flex flex-col justify-between group hover:-translate-y-1 transition-transform duration-300">
                <div class="absolute -right-16 -top-16 w-48 h-48 bg-white/10 rounded-full blur-2xl group-hover:scale-125 transition-transform duration-700"></div>
                
                <div class="flex justify-between items-start mb-6 relative z-10">
                    <div class="w-12 h-12 rounded-2xl bg-white/20 backdrop-blur-md flex items-center justify-center border border-white/30 shadow-inner group-hover:rotate-12 transition-transform duration-300">
                        <i class="ph-bold <?= $activity_summary['is_passed'] ? 'ph-check-circle' : 'ph-hourglass-high' ?> text-2xl text-white"></i>
                    </div>
                    <span class="bg-white/20 text-white text-[10px] uppercase tracking-widest font-light px-3 py-1.5 rounded-full backdrop-blur-sm border border-white/20 shadow-sm">
                        <?= $activity_summary['is_passed'] ? 'Passed' : 'In Progress' ?>
                    </span>
                </div>
                
                <div class="relative z-10">
                    <h3 class="text-2xl font-light tracking-wide drop-shadow-sm mb-1.5">
                        <?= $activity_summary['is_passed'] ? 'ผ่านเกณฑ์กิจกรรม' : 'ยังไม่ผ่านเกณฑ์' ?>
                    </h3>
                    <p class="text-white/90 text-xs font-light leading-relaxed opacity-95">
                        <?= $activity_summary['is_passed'] ? 'ยินดีด้วย! คุณทำกิจกรรมครบตามกำหนดแล้ว' : 'เข้าร่วมกิจกรรมเพิ่มเติมเพื่อให้ครบตามข้อกำหนด' ?>
                    </p>
                </div>
            </div>
        </div>

        <!-- 3-Month Transcript Certificate Request History -->
        <div id="portfolio-transcript-history-box" class="hidden"></div>
        
        <!-- Mandatory Activities List -->
        <h2 class="text-xl font-light text-slate-800 mb-4 flex items-center gap-2">
            <i class="ph-fill ph-push-pin text-red-500"></i>
            กิจกรรมภาคบังคับที่เข้าร่วม
        </h2>
        
        <div class="bg-white border border-slate-100 rounded-3xl shadow-[0_8px_30px_rgb(0,0,0,0.04)] overflow-hidden mb-10">
            <div class="overflow-x-auto">
                <table class="pf-responsive-table text-left">
                    <thead class="bg-white border-b border-slate-100">
                        <tr>
                            <th class="w-16 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">#</th>
                            <th class="w-36 px-4 py-4 text-left text-xs font-light text-slate-400 tracking-wider uppercase">วันที่</th>
                            <th class="w-full px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">กิจกรรม</th>
                            <th class="w-40 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">ใบประกาศ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if(empty($man_acts)): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-16 text-center text-slate-400 font-light bg-slate-50/30">
                                    <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-3 shadow-sm border border-slate-100">
                                        <i class="ph-duotone ph-folder-open text-3xl text-slate-300"></i>
                                    </div>
                                    ยังไม่มีกิจกรรมภาคบังคับที่เข้าร่วม
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($man_acts as $index => $act): ?>
                                <tr class="bg-white hover:bg-slate-50/80 transition-colors group cursor-default">
                                    <td class="px-4 py-5 text-center text-sm font-light text-red-500 relative">
                                        <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-8 bg-red-500 rounded-r-full opacity-0 group-hover:opacity-100 transition-all duration-300"></div>
                                        <?= $index + 1 ?>
                                    </td>
                                    <td class="px-4 py-5 text-left text-sm font-light text-slate-500 whitespace-nowrap"><?= getThaiDateFull($act['date']) ?></td>
                                    <td class="px-4 py-5 text-left" style="min-width: 280px;">
                                        <div class="font-light text-slate-700 leading-snug"><?= htmlspecialchars($act['title']) ?></div>
                                    </td>
                                    <td class="px-4 py-5 text-center whitespace-nowrap">
                                        <?php if (($act['cert_status'] ?? '') === 'open'): ?>
                                            <a href="certificate.php?id=<?= $act['id'] ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-light text-xs rounded-full transition-all shadow-md shadow-indigo-500/20 hover:shadow-lg hover:shadow-indigo-500/40 hover:-translate-y-0.5">
                                                <i class="ph-bold ph-download-simple text-sm"></i> ดาวน์โหลด
                                            </a>
                                        <?php else: ?>
                                            <span class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-slate-50 text-slate-400 font-light text-xs rounded-full border border-slate-200 shadow-inner">
                                                <i class="ph-bold ph-lock-key text-sm"></i> ยังไม่เปิด
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Elective Activities List -->
        <h2 class="text-xl font-light text-slate-800 mb-4 flex items-center gap-2">
            <i class="ph-fill ph-star text-blue-500"></i>
            กิจกรรมทางเลือกที่เข้าร่วม
        </h2>
        
        <div class="bg-white border border-slate-100 rounded-3xl shadow-lg overflow-hidden mb-10">
            <div class="overflow-x-auto">
                <table class="pf-responsive-table text-left">
                    <thead class="bg-white border-b border-slate-100">
                        <tr>
                            <th class="w-16 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">#</th>
                            <th class="w-36 px-4 py-4 text-left text-xs font-light text-slate-400 tracking-wider uppercase">วันที่</th>
                            <th class="w-full px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">กิจกรรม</th>
                            <th class="w-40 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">ใบประกาศ</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-50">
                        <?php if(empty($ele_acts)): ?>
                            <tr>
                                <td colspan="4" class="px-4 py-16 text-center text-slate-400 font-light bg-slate-50/30">
                                    <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-3 shadow-sm border border-slate-100">
                                        <i class="ph-duotone ph-folder-open text-3xl text-slate-300"></i>
                                    </div>
                                    ยังไม่มีกิจกรรมทางเลือกที่เข้าร่วม
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach($ele_acts as $index => $act): ?>
                                <tr class="bg-white hover:bg-slate-50/80 transition-colors group cursor-default">
                                    <td class="px-4 py-5 text-center text-sm font-light text-blue-500 relative">
                                        <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-8 bg-blue-500 rounded-r-full opacity-0 group-hover:opacity-100 transition-all duration-300"></div>
                                        <?= $index + 1 ?>
                                    </td>
                                    <td class="px-4 py-5 text-left text-sm font-light text-slate-500 whitespace-nowrap"><?= getThaiDateFull($act['date']) ?></td>
                                    <td class="px-4 py-5 text-left" style="min-width: 280px;">
                                        <div class="font-light text-slate-700 leading-snug"><?= htmlspecialchars($act['title']) ?></div>
                                    </td>
                                    <td class="px-4 py-5 text-center whitespace-nowrap">
                                        <?php if (($act['cert_status'] ?? '') === 'open'): ?>
                                            <a href="certificate.php?id=<?= $act['id'] ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-light text-xs rounded-full transition-all shadow-md shadow-indigo-500/20 hover:shadow-lg hover:shadow-indigo-500/40 hover:-translate-y-0.5">
                                                <i class="ph-bold ph-download-simple text-sm"></i> ดาวน์โหลด
                                            </a>
                                        <?php else: ?>
                                            <span class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-slate-50 text-slate-400 font-light text-xs rounded-full border border-slate-200 shadow-inner">
                                                <i class="ph-bold ph-lock-key text-sm"></i> ยังไม่เปิด
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Other Activities List -->
        <?php if(!empty($other_acts) || true): // Always show heading to make it clear ?>
            <h2 class="text-xl font-light text-slate-800 mb-4 flex items-center gap-2">
                <i class="ph-fill ph-dots-three-circle text-purple-500"></i>
                กิจกรรมอื่นๆ
            </h2>
            
            <div class="bg-white border border-slate-100 rounded-3xl shadow-lg overflow-hidden mb-10">
                <div class="overflow-x-auto">
                    <table class="pf-responsive-table text-left">
                        <thead class="bg-white border-b border-slate-100">
                            <tr>
                                <th class="w-16 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">#</th>
                                <th class="w-36 px-4 py-4 text-left text-xs font-light text-slate-400 tracking-wider uppercase">วันที่</th>
                                <th class="w-full px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">กิจกรรม</th>
                                <th class="w-40 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">ใบประกาศ</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php if(empty($other_acts)): ?>
                                <tr>
                                    <td colspan="4" class="px-4 py-16 text-center text-slate-400 font-light bg-slate-50/30">
                                        <div class="w-16 h-16 bg-white rounded-full flex items-center justify-center mx-auto mb-3 shadow-sm border border-slate-100">
                                            <i class="ph-duotone ph-folder-open text-3xl text-slate-300"></i>
                                        </div>
                                        ยังไม่มีกิจกรรมอื่นๆ ที่เข้าร่วม
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach($other_acts as $index => $act): ?>
                                    <tr class="bg-white hover:bg-slate-50/80 transition-colors group cursor-default">
                                        <td class="px-4 py-5 text-center text-sm font-light text-purple-500 relative">
                                            <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-8 bg-purple-500 rounded-r-full opacity-0 group-hover:opacity-100 transition-all duration-300"></div>
                                            <?= $index + 1 ?>
                                        </td>
                                        <td class="px-4 py-5 text-left text-sm font-light text-slate-500 whitespace-nowrap"><?= getThaiDateFull($act['date']) ?></td>
                                        <td class="px-4 py-5 text-left" style="min-width: 280px;">
                                            <div class="font-light text-slate-700 leading-snug"><?= htmlspecialchars($act['title']) ?></div>
                                        </td>
                                        <td class="px-4 py-5 text-center whitespace-nowrap">
                                            <?php if (($act['cert_status'] ?? '') === 'open'): ?>
                                                <a href="certificate.php?id=<?= $act['id'] ?>" target="_blank" rel="noopener noreferrer" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-500 hover:to-indigo-500 text-white font-light text-xs rounded-full transition-all shadow-md shadow-indigo-500/20 hover:shadow-lg hover:shadow-indigo-500/40 hover:-translate-y-0.5">
                                                    <i class="ph-bold ph-download-simple text-sm"></i> ดาวน์โหลด
                                                </a>
                                            <?php else: ?>
                                                <span class="inline-flex items-center justify-center gap-2 px-5 py-2.5 bg-slate-50 text-slate-400 font-light text-xs rounded-full border border-slate-200 shadow-inner">
                                                    <i class="ph-bold ph-lock-key text-sm"></i> ยังไม่เปิด
                                                </span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
        <!-- Requested Activities Section -->
        <?php if (!empty($my_requested_activities)): ?>
            <h2 class="text-xl font-light text-slate-800 mb-4 flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <i class="ph-fill ph-lightbulb text-amber-500"></i>
                    สถานะคำร้องขอเปิดกิจกรรมของฉัน
                </div>
                <span class="text-xs font-light text-slate-400 bg-slate-100 px-3 py-1 rounded-full">
                    ทั้งหมด <?= count($my_requested_activities) ?> รายการ
                </span>
            </h2>
            
            <div class="bg-white border border-slate-100 rounded-3xl shadow-lg overflow-hidden mb-10">
                <div class="overflow-x-auto">
                    <table class="pf-responsive-table text-left">
                        <thead class="bg-white border-b border-slate-100">
                            <tr>
                                <th class="w-16 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">#</th>
                                <th class="w-36 px-4 py-4 text-left text-xs font-light text-slate-400 tracking-wider uppercase">วันที่จัด</th>
                                <th class="w-full px-4 py-4 text-left text-xs font-light text-slate-400 tracking-wider uppercase">ชื่อกิจกรรม / เงื่อนไข</th>
                                <th class="w-48 px-4 py-4 text-center text-xs font-light text-slate-400 tracking-wider uppercase">สถานะคำร้อง</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-50">
                            <?php foreach($my_requested_activities as $index => $req_act): ?>
                                <tr class="bg-white hover:bg-slate-50/80 transition-colors group cursor-default">
                                    <td class="px-4 py-5 text-center text-sm font-light text-amber-500 relative">
                                        <div class="absolute left-0 top-1/2 -translate-y-1/2 w-1.5 h-8 bg-amber-500 rounded-r-full opacity-0 group-hover:opacity-100 transition-all duration-300"></div>
                                        <?= $index + 1 ?>
                                    </td>
                                    <td class="px-4 py-5 text-left text-sm font-light text-slate-500 whitespace-nowrap">
                                        <?= getThaiDateFull($req_act['date']) ?>
                                    </td>
                                    <td class="px-4 py-5 text-left" style="min-width: 280px;">
                                        <div class="font-light text-slate-800 leading-snug"><?= htmlspecialchars($req_act['title']) ?></div>
                                        <?php if (!empty($req_act['conditions'])): ?>
                                            <div class="text-xs text-slate-400 mt-1 flex items-center gap-1">
                                                <i class="ph-bold ph-info"></i> <?= htmlspecialchars($req_act['conditions']) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="px-4 py-5 text-center whitespace-nowrap">
                                        <?php if ($req_act['approval_status'] === 'approved'): ?>
                                            <div class="flex flex-col items-center gap-2">
                                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-light bg-emerald-50 text-emerald-600 border border-emerald-200 shadow-sm">
                                                    <i class="ph-fill ph-check-circle text-sm"></i> อนุมัติแล้ว (+<?= (int)$req_act['points'] ?> แต้ม)
                                                </span>
                                                <button type="button" onclick="showQRCode('<?= $req_act['id'] ?>', '<?= htmlspecialchars(addslashes($req_act['title'])) ?>')" class="w-full justify-center inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl text-xs font-light bg-slate-900 hover:bg-black text-white shadow-md hover:shadow-lg transition-all group">
                                                    <i class="ph-bold ph-qr-code text-sm group-hover:scale-110 transition-transform"></i> เปิดคิวอาร์โค้ด
                                                </button>
                                            </div>
                                        <?php elseif ($req_act['approval_status'] === 'rejected'): ?>
                                            <div class="flex flex-col items-center gap-2">
                                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-light bg-rose-50 text-rose-600 border border-rose-200 shadow-sm">
                                                    <i class="ph-fill ph-x-circle text-sm"></i> ไม่อนุมัติ
                                                </span>
                                                <?php if(!empty($req_act['reject_reason'])): ?>
                                                    <div class="text-[11px] text-rose-500 bg-white px-2.5 py-1.5 rounded-lg border border-rose-100 max-w-[200px] break-words text-left leading-relaxed shadow-sm w-full relative mt-1">
                                                        <div class="absolute -top-1.5 left-1/2 -translate-x-1/2 w-3 h-3 bg-white border-l border-t border-rose-100 rotate-45"></div>
                                                        <span class="font-light block mb-0.5 relative z-10"><i class="ph-fill ph-info"></i> เหตุผลจากแอดมิน:</span>
                                                        <span class="relative z-10 block"><?= nl2br(htmlspecialchars($req_act['reject_reason'])) ?></span>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-light bg-amber-50 text-amber-600 border border-amber-200 shadow-sm animate-pulse">
                                                <i class="ph-fill ph-hourglass text-sm"></i> รอการอนุมัติ
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Change Password Modal -->
    <div id="passwordModal" class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm z-50 hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-sm overflow-hidden transform scale-95 opacity-0 transition-all duration-300" id="passwordModalContent">
            <div class="p-5 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-light text-slate-800 flex items-center gap-2">
                    <i class="ph-fill ph-key text-blue-500"></i> เปลี่ยนรหัสผ่าน
                </h3>
                <button type="button" onclick="closePasswordModal()" class="w-8 h-8 flex items-center justify-center rounded-full hover:bg-slate-200 text-slate-500 transition-colors"><i class="ph-bold ph-x"></i></button>
            </div>
            
            <form id="passwordForm" onsubmit="changePassword(event)" class="p-5">
                <input type="hidden" id="password_csrf_token" value="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <div class="space-y-4">
                    <div>
                    <!-- เพิ่มช่อง E-mail สำหรับนักศึกษาที่นำเข้าข้อมูล -->
                    <div>
                        <label class="block text-sm font-light text-slate-700 mb-1">E-mail <span class="text-red-500">*</span></label>
                        <input type="email" id="update_email" required value="<?= htmlspecialchars($student['email'] ?? '') ?>" placeholder="example@email.com" class="w-full border border-slate-200 rounded-xl p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                        <?php if (empty($student['email'])): ?>
                            <p class="text-xs text-orange-600 mt-1 font-light">กรุณาระบุอีเมลเพื่อใช้ในการติดต่อ/ลืมรหัสผ่าน</p>
                        <?php endif; ?>
                    </div>
                    
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mt-2">
                        <div>
                            <label class="block text-sm font-light text-slate-700 mb-1">ประเภทนักศึกษา <span class="text-red-500">*</span></label>
                            <select id="update_program_type" required onchange="updateProfileMajors()" class="w-full border border-slate-200 rounded-xl p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                                <option value="">-- เลือกประเภท --</option>
                                <option value="ภาคปกติ" <?= ($student['program_type'] == 'ภาคปกติ') ? 'selected' : '' ?>>ภาคปกติ</option>
                                <option value="ภาคเทียบโอน 4 ปี" <?= ($student['program_type'] == 'ภาคเทียบโอน 4 ปี' || $student['program_type'] == 'เทียบโอน') ? 'selected' : '' ?>>ภาคเทียบโอน 4 ปี</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-sm font-light text-slate-700 mb-1">สาขาวิชา <span class="text-red-500">*</span></label>
                            <select id="update_faculty" required onchange="checkUpdateOtherFaculty()" class="w-full border border-slate-200 rounded-xl p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                                <option value="">-- เลือกสาขาวิชา --</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="update_other_faculty_container" class="mt-2 hidden">
                        <label class="block text-sm font-light text-slate-700 mb-1">ระบุคณะ/สาขาวิชา <span class="text-red-500">*</span></label>
                        <input type="text" id="update_other_faculty" onchange="syncProfileMajorFromOther()" placeholder="เช่น บริหารธุรกิจ, นิติศาสตร์" class="w-full border border-slate-200 rounded-xl p-2.5 focus:ring-2 focus:ring-blue-500 outline-none text-sm">
                    </div>

                    <script>
                        const canonicalProfileMajors = [
                            "วิศวกรรมคอมพิวเตอร์",
                            "วิทยาการคอมพิวเตอร์",
                            "เทคโนโลยีสื่อดิจิทัล",
                            "เทคโนโลยีสารสนเทศ",
                            "สื่อศิลปะและการออกแบบ",
                            "เทคโนโลยีดิจิทัลเพื่อธุรกิจ"
                        ];

                        const profileMajorOptions = {
                            "ภาคปกติ": [
                                ...canonicalProfileMajors,
                                "ต่างคณะ/บุคคลภายนอก"
                            ],
                            "ภาคเทียบโอน 4 ปี": [
                                "เทคโนโลยีสารสนเทศ",
                                "สื่อศิลปะและการออกแบบ",
                                "เทคโนโลยีดิจิทัลเพื่อธุรกิจ"
                            ]
                        };

                        function resolveCanonicalMajor(rawMajor) {
                            const cleaned = String(rawMajor || '').replace(/\s+/g, ' ').trim();
                            if (!cleaned || cleaned === 'ต่างคณะ/บุคคลภายนอก') return cleaned;
                            if (canonicalProfileMajors.includes(cleaned)) return cleaned;

                            const parenMatch = cleaned.match(/\(([^)]+)\)/);
                            if (parenMatch && parenMatch[1]) {
                                const inner = parenMatch[1].trim();
                                for (const cm of canonicalProfileMajors) {
                                    if (inner === cm || inner.includes(cm)) return cm;
                                }
                            }

                            if (cleaned.includes('เทคโนโลยีสื่อดิจิทัล')) return 'เทคโนโลยีสื่อดิจิทัล';
                            if (
                                cleaned.includes('สื่อศิลปะและการออกแบบ') ||
                                cleaned.includes('ศิลปะและการออกแบบ') ||
                                cleaned.includes('สื่อกราฟิกดีไซน์') ||
                                cleaned.includes('กราฟิกดีไซน์')
                            ) {
                                return 'สื่อศิลปะและการออกแบบ';
                            }
                            if (cleaned.includes('เทคโนโลยีสารสนเทศ') || cleaned.includes('เทคโนโลยีสานสนเทศ')) {
                                return 'เทคโนโลยีสารสนเทศ';
                            }
                            if (cleaned.includes('เทคโนโลยีดิจิทัลเพื่อธุรกิจ') || cleaned.includes('คอมพิวเตอร์ธุรกิจ')) {
                                return 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ';
                            }
                            if (cleaned.includes('วิศวกรรมคอมพิวเตอร์')) return 'วิศวกรรมคอมพิวเตอร์';
                            if (cleaned.includes('วิทยาการคอมพิวเตอร์')) return 'วิทยาการคอมพิวเตอร์';

                            return cleaned;
                        }

                        let oldProfileMajor = resolveCanonicalMajor("<?= htmlspecialchars($student['major'] ?? '') ?>");

                        function updateProfileMajors() {
                            const programType = document.getElementById('update_program_type').value;
                            const facultySelect = document.getElementById('update_faculty');
                            const otherInput = document.getElementById('update_other_faculty');
                            const resolvedMajor = resolveCanonicalMajor(oldProfileMajor || (otherInput ? otherInput.value : ''));
                            
                            facultySelect.innerHTML = '<option value="">-- เลือกสาขาวิชา --</option>';
                            let foundMatch = false;

                            const optionsList = profileMajorOptions[programType]
                                ? [...profileMajorOptions[programType]]
                                : [];

                            if (resolvedMajor && canonicalProfileMajors.includes(resolvedMajor) && optionsList.length > 0 && !optionsList.includes(resolvedMajor)) {
                                optionsList.unshift(resolvedMajor);
                            }

                            optionsList.forEach(function(major) {
                                const option = document.createElement('option');
                                option.value = major;
                                option.textContent = major;
                                if (resolvedMajor === major) {
                                    option.selected = true;
                                    foundMatch = true;
                                }
                                facultySelect.appendChild(option);
                            });
                            
                            if (resolvedMajor && !foundMatch && programType === 'ภาคปกติ') {
                                const exOpt = Array.from(facultySelect.options).find(o => o.value === 'ต่างคณะ/บุคคลภายนอก');
                                if (exOpt) exOpt.selected = true;
                            } else if (foundMatch) {
                                oldProfileMajor = resolvedMajor;
                            }
                            checkUpdateOtherFaculty();
                        }
                        
                        function checkUpdateOtherFaculty() {
                            const val = document.getElementById('update_faculty').value;
                            const container = document.getElementById('update_other_faculty_container');
                            const input = document.getElementById('update_other_faculty');
                            if (val === 'ต่างคณะ/บุคคลภายนอก') {
                                container.classList.remove('hidden');
                                input.required = true;
                                if (oldProfileMajor && oldProfileMajor !== 'ต่างคณะ/บุคคลภายนอก' && !canonicalProfileMajors.includes(resolveCanonicalMajor(oldProfileMajor))) {
                                    input.value = oldProfileMajor;
                                }
                            } else {
                                container.classList.add('hidden');
                                input.required = false;
                            }
                        }

                        function syncProfileMajorFromOther() {
                            const input = document.getElementById('update_other_faculty');
                            if (!input) return;
                            const resolved = resolveCanonicalMajor(input.value);
                            if (canonicalProfileMajors.includes(resolved)) {
                                oldProfileMajor = resolved;
                                updateProfileMajors();
                            }
                        }
                        
                        document.addEventListener('DOMContentLoaded', updateProfileMajors);
                    </script>

                    <div class="mt-4 pt-4 border-t border-slate-100">
                        <label class="block text-sm font-light text-slate-700 mb-1">รหัสผ่านเดิม</label>
                        <div class="relative">
                            <input type="password" id="old_password" required class="w-full border border-slate-200 rounded-xl p-2.5 pr-10 focus:ring-2 focus:ring-blue-500 outline-none">
                            <button type="button" onclick="togglePasswordVisibility('old_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <i class="ph-bold ph-eye text-lg" id="icon_old_password"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-light text-slate-700 mb-1">รหัสผ่านใหม่</label>
                        <div class="relative">
                            <input type="password" id="new_password" required placeholder="อย่างน้อย 6 ตัวอักษร มีตัวพิมพ์เล็กและใหญ่" class="w-full border border-slate-200 rounded-xl p-2.5 pr-10 focus:ring-2 focus:ring-blue-500 outline-none">
                            <button type="button" onclick="togglePasswordVisibility('new_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <i class="ph-bold ph-eye text-lg" id="icon_new_password"></i>
                            </button>
                        </div>
                    </div>
                    <div>
                        <label class="block text-sm font-light text-slate-700 mb-1">ยืนยันรหัสผ่านใหม่</label>
                        <div class="relative">
                            <input type="password" id="confirm_new_password" required class="w-full border border-slate-200 rounded-xl p-2.5 pr-10 focus:ring-2 focus:ring-blue-500 outline-none">
                            <button type="button" onclick="togglePasswordVisibility('confirm_new_password')" class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <i class="ph-bold ph-eye text-lg" id="icon_confirm_new_password"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" onclick="closePasswordModal()" class="px-4 py-2 rounded-xl font-light text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors text-sm">ยกเลิก</button>
                    <button type="submit" id="btn-change-pw" class="px-4 py-2 rounded-xl font-light text-white bg-blue-600 hover:bg-blue-700 shadow-md transition-colors text-sm">บันทึกรหัสผ่าน</button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script>
        const passModal = document.getElementById('passwordModal');
        const passModalContent = document.getElementById('passwordModalContent');
        
        function openPasswordModal() {
            document.getElementById('passwordForm').reset();
            passModal.classList.remove('hidden');
            setTimeout(() => {
                passModalContent.classList.remove('scale-95', 'opacity-0');
                passModalContent.classList.add('scale-100', 'opacity-100');
            }, 10);
        }

        function closePasswordModal() {
            passModalContent.classList.remove('scale-100', 'opacity-100');
            passModalContent.classList.add('scale-95', 'opacity-0');
            setTimeout(() => {
                passModal.classList.add('hidden');
            }, 300);
        }

        async function changePassword(e) {
            e.preventDefault();
            const old_pass = document.getElementById('old_password').value;
            const new_pass = document.getElementById('new_password').value;
            const confirm_pass = document.getElementById('confirm_new_password').value;

            if (new_pass !== confirm_pass) {
                Swal.fire('ผิดพลาด', 'รหัสผ่านใหม่และการยืนยันไม่ตรงกัน', 'error');
                return;
            }
            if (new_pass.length < 6) {
                Swal.fire('ผิดพลาด', 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร', 'warning');
                return;
            }
            if (!/[a-z]/.test(new_pass) || !/[A-Z]/.test(new_pass)) {
                Swal.fire('ผิดพลาด', 'รหัสผ่านต้องประกอบด้วยตัวพิมพ์ใหญ่และตัวพิมพ์เล็กภาษาอังกฤษอย่างน้อย 1 ตัวอักษร', 'warning');
                return;
            }

            const btn = document.getElementById('btn-change-pw');
            btn.disabled = true;
            btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin"></i> รอสักครู่...';

            const fd = new FormData();
            fd.append('action', 'change_password');
            fd.append('csrf_token', document.getElementById('password_csrf_token').value);
            fd.append('old_password', old_pass);
            fd.append('new_password', new_pass);
            const emailInput = document.getElementById('update_email');
            if (emailInput) { fd.append('email', emailInput.value); }
            
            const progInput = document.getElementById('update_program_type');
            if (progInput) { fd.append('program_type', progInput.value); }
            
            const facInput = document.getElementById('update_faculty');
            const otherFacInput = document.getElementById('update_other_faculty');
            if (facInput) {
                let facVal = facInput.value;
                if (facVal === 'ต่างคณะ/บุคคลภายนอก' && otherFacInput) {
                    facVal = otherFacInput.value;
                }
                fd.append('faculty', facVal);
            }

            try {
                const res = await fetch('', { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success) {
                    closePasswordModal();
                    Swal.fire('สำเร็จ', result.message, 'success');
                } else {
                    Swal.fire('ผิดพลาด', result.message, 'error');
                }
            } catch (err) {
                Swal.fire('ผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อ', 'error');
            }

            btn.disabled = false;
            btn.innerHTML = 'บันทึกรหัสผ่าน';
        }

        <?php if (isset($_SESSION['require_password_change']) && $_SESSION['require_password_change']): ?>
        document.addEventListener('DOMContentLoaded', () => {
            Swal.fire({
                title: 'เปลี่ยนรหัสผ่าน',
                text: 'เพื่อความปลอดภัย กรุณาตั้งรหัสผ่านใหม่ของคุณครับ (เนื่องจากขณะนี้คุณใช้รหัสนักศึกษาเป็นรหัสผ่าน) โดยควรมีตัวพิมพ์ใหญ่และเล็กภาษาอังกฤษด้วยครับ',
                icon: 'info',
                confirmButtonText: 'เปลี่ยนรหัสผ่านเดี๋ยวนี้',
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonColor: '#f97316'
            }).then((result) => {
                if (result.isConfirmed) {
                    openPasswordModal();
                }
            });
        });
        <?php 
            unset($_SESSION['require_password_change']); 
        elseif ($needs_profile_update): 
        ?>
        document.addEventListener('DOMContentLoaded', () => {
            const oldProg = <?= json_encode($student['program_type'] ?? '') ?>;
            const oldFac = resolveCanonicalMajor(<?= json_encode($student['major'] ?? '') ?>);
            
            Swal.fire({
                title: 'อัปเดตข้อมูลนักศึกษา',
                html: `
                    <div class="text-left text-sm text-slate-600 mb-4">
                        เนื่องจากมีการปรับปรุงระบบ กรุณาอัปเดตข้อมูล <b>ประเภทนักศึกษา</b> และ <b>สาขาวิชา</b> ของท่านให้เป็นปัจจุบันครับ
                    </div>
                    <div class="mb-3 text-left">
                        <label class="block text-sm font-light text-slate-700 mb-1">ประเภทนักศึกษา <span class="text-red-500">*</span></label>
                        <select id="swal_program_type" onchange="updateSwalMajors()" class="w-full border border-slate-200 rounded-xl p-2.5 outline-none swal2-input m-0 h-auto text-sm">
                            <option value="">-- เลือกประเภท --</option>
                            <option value="ภาคปกติ" ${oldProg === 'ภาคปกติ' ? 'selected' : ''}>ภาคปกติ</option>
                            <option value="ภาคเทียบโอน 4 ปี" ${oldProg === 'เทียบโอน' || oldProg === 'ภาคเทียบโอน' || oldProg === 'ภาคเทียบโอน 4 ปี' ? 'selected' : ''}>ภาคเทียบโอน 4 ปี</option>
                        </select>
                    </div>
                    <div class="mb-3 text-left">
                        <label class="block text-sm font-light text-slate-700 mb-1">สาขาวิชา <span class="text-red-500">*</span></label>
                        <select id="swal_faculty" onchange="checkSwalOtherFaculty()" class="w-full border border-slate-200 rounded-xl p-2.5 outline-none swal2-input m-0 h-auto text-sm">
                            <option value="">-- เลือกสาขาวิชา --</option>
                        </select>
                    </div>
                    <div id="swal_other_faculty_container" class="mb-3 hidden text-left">
                        <label class="block text-sm font-light text-slate-700 mb-1">ระบุคณะ/สาขาวิชา <span class="text-red-500">*</span></label>
                        <input type="text" id="swal_other_faculty" placeholder="เช่น บริหารธุรกิจ" class="w-full border border-slate-200 rounded-xl p-2.5 outline-none swal2-input m-0 h-auto text-sm">
                    </div>
                `,
                confirmButtonText: 'บันทึกข้อมูล',
                allowOutsideClick: false,
                allowEscapeKey: false,
                confirmButtonColor: '#2563eb',
                showLoaderOnConfirm: true,
                didOpen: () => {
                    window.updateSwalMajors = function(initialLoad = false) {
                        const pt = document.getElementById('swal_program_type').value;
                        const fac = document.getElementById('swal_faculty');
                        fac.innerHTML = '<option value="">-- เลือกสาขาวิชา --</option>';
                        let foundMatch = false;
                        const resolvedOld = resolveCanonicalMajor(oldFac);
                        if (typeof profileMajorOptions !== 'undefined' && profileMajorOptions[pt]) {
                            profileMajorOptions[pt].forEach(m => {
                                const isSelected = (initialLoad && resolvedOld === m) ? 'selected' : '';
                                if (isSelected) foundMatch = true;
                                fac.innerHTML += `<option value="${m}" ${isSelected}>${m}</option>`;
                            });
                        }
                        
                        // If it's the initial load and the old major isn't in the predefined list for ภาคปกติ, select "ต่างคณะ"
                        if (initialLoad && resolvedOld && !foundMatch && pt === 'ภาคปกติ') {
                            const exOpt = Array.from(fac.options).find(o => o.value === 'ต่างคณะ/บุคคลภายนอก');
                            if (exOpt) exOpt.selected = true;
                            document.getElementById('swal_other_faculty').value = resolvedOld;
                        }
                        checkSwalOtherFaculty();
                    };
                    window.checkSwalOtherFaculty = function() {
                        const val = document.getElementById('swal_faculty').value;
                        const container = document.getElementById('swal_other_faculty_container');
                        if (val === 'ต่างคณะ/บุคคลภายนอก') {
                            container.classList.remove('hidden');
                        } else {
                            container.classList.add('hidden');
                        }
                    };
                    
                    // Trigger population on load
                    if (document.getElementById('swal_program_type').value) {
                        window.updateSwalMajors(true);
                    }
                },
                preConfirm: () => {
                    const pt = document.getElementById('swal_program_type').value;
                    let fac = document.getElementById('swal_faculty').value;
                    if (fac === 'ต่างคณะ/บุคคลภายนอก') {
                        fac = resolveCanonicalMajor(document.getElementById('swal_other_faculty').value);
                    }
                    if (!pt || !fac) {
                        Swal.showValidationMessage('กรุณากรอกข้อมูลให้ครบถ้วน');
                        return false;
                    }
                    const fd = new FormData();
                    fd.append('action', 'update_profile');
                    fd.append('csrf_token', '<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>');
                    fd.append('program_type', pt);
                    fd.append('faculty', fac);
                    
                    return fetch('', { method: 'POST', body: fd })
                        .then(res => res.json())
                        .then(data => {
                            if (!data.success) throw new Error(data.message);
                            return data;
                        })
                        .catch(err => {
                            Swal.showValidationMessage(err.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อ');
                        });
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire('สำเร็จ', 'อัปเดตข้อมูลเรียบร้อยแล้ว', 'success').then(() => {
                        window.location.reload();
                    });
                }
            });
        });
        <?php endif; ?>
    </script>
    <script src="assets/js/avatarGenerator.js?v=<?= time() ?>"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const container = document.getElementById('student-avatar-container');
            if (
                container &&
                typeof AvatarGenerator !== 'undefined' &&
                typeof AvatarGenerator.renderStudentAvatar === 'function'
            ) {
                const hasImg = container.querySelector('img') !== null;
                const studentId = container.getAttribute('data-student-id');
                
                if (!hasImg) {
                    container.innerHTML = AvatarGenerator.renderStudentAvatar(studentId, 112);
                }

                const label = document.getElementById('student-avatar-job-label');
                if (label && typeof AvatarGenerator.getJobName === 'function') {
                    label.textContent = AvatarGenerator.getJobName(studentId);
                }
            }
        });
    </script>

    <script src="assets/js/qrcode.min.js"></script>
    <script>
        let qrCodeInstance = null;
        function showQRCode(activityId, title) {
            document.getElementById('qrModalTitle').innerText = title;
            document.getElementById('qrModal').classList.remove('hidden');
            
            const qrContainer = document.getElementById('qrcode');
            qrContainer.innerHTML = '';
            
            const checkinUrl = <?= json_encode(app_absolute_url('checkin.php')) ?> + '?id=' + activityId;
            document.getElementById('qrLinkUrl').innerText = checkinUrl;
            document.getElementById('qrLinkUrl').href = checkinUrl;
            
            qrCodeInstance = new QRCode(qrContainer, {
                text: checkinUrl,
                width: 256,
                height: 256,
                colorDark : "#0f172a",
                colorLight : "#ffffff",
                correctLevel : QRCode.CorrectLevel.H
            });
        }
        
        function closeQRCodeModal() {
            document.getElementById('qrModal').classList.add('hidden');
        }
    </script>

    <!-- QR Code Modal -->
    <div id="qrModal" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeQRCodeModal()"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm">
            <div class="bg-white rounded-3xl shadow-2xl p-6 sm:p-8 flex flex-col items-center text-center mx-4">
                <h3 class="text-xl font-light text-slate-800 mb-2" id="qrModalTitle">QR Code</h3>
                <p class="text-sm text-slate-500 font-light mb-6">แสดงหน้านี้ให้ผู้เข้าร่วมกิจกรรมสแกนเพื่อเช็กชื่อ</p>
                
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 mb-6 relative">
                    <div id="qrcode"></div>
                    <i class="ph-fill ph-scan absolute -top-4 -right-4 text-4xl text-orange-500 drop-shadow-md"></i>
                </div>
                
                <div class="w-full bg-slate-50 rounded-xl p-3 mb-6 hidden">
                    <a id="qrLinkUrl" href="#" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-600 hover:text-blue-700 break-all font-light"></a>
                </div>
                
                <button type="button" onclick="closeQRCodeModal()" class="w-full py-3.5 bg-slate-900 hover:bg-black text-white font-light rounded-xl transition-all shadow-md">
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>

<script>

function togglePasswordVisibility(fieldId) {
    const input = document.getElementById(fieldId);
    const icon = document.getElementById('icon_' + fieldId);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('ph-eye');
        icon.classList.add('ph-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('ph-eye-slash');
        icon.classList.add('ph-eye');
    }
}


</script>
<script src="assets/js/transcriptHistory.js?v=<?= time() ?>"></script>
<script>
const portfolioTranscriptState = {
    studentId: <?= json_encode((string)$student_id, JSON_UNESCAPED_UNICODE) ?>,
    pdfUrl: 'api/index.php?action=exportTranscriptPDF&student_id=' + encodeURIComponent(<?= json_encode((string)$student_id, JSON_UNESCAPED_UNICODE) ?>),
    apiUrl: 'api/index.php',
    csrfToken: <?= json_encode(generate_csrf_token()) ?>,
    history: <?= json_encode($transcript_recent_history ?? null, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
};

function renderPortfolioTranscriptBox() {
    if (typeof TranscriptHistoryHelper === 'undefined') return;
    const container = document.getElementById('portfolio-transcript-history-box');
    TranscriptHistoryHelper.renderPanel(container, portfolioTranscriptState.history, {
        theme: 'portfolio',
        isAuthenticated: true,
        pdfUrl: portfolioTranscriptState.pdfUrl,
        onTriggerPdf: handlePortfolioTranscriptClick
    });
}

function handlePortfolioTranscriptClick(event, urlOverride) {
    if (typeof TranscriptHistoryHelper === 'undefined') return true;
    return TranscriptHistoryHelper.handleTrigger({
        event: event,
        pdfUrl: urlOverride || portfolioTranscriptState.pdfUrl,
        historyData: portfolioTranscriptState.history,
        apiUrl: portfolioTranscriptState.apiUrl,
        studentId: portfolioTranscriptState.studentId,
        csrfToken: portfolioTranscriptState.csrfToken,
        onUpdated: function (newHistory) {
            portfolioTranscriptState.history = newHistory;
            renderPortfolioTranscriptBox();
        }
    });
}

document.addEventListener('DOMContentLoaded', renderPortfolioTranscriptBox);
</script>
</body>
</html>














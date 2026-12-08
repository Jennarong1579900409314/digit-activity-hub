<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'สรุปรายงานต่อผู้บริหาร | DIGIT.ADMIN' ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            500: '#f15927',
                            600: '#d94a1d',
                            700: '#b83b14',
                        },
                        charcoal: {
                            800: '#333333',
                            900: '#222222',
                            950: '#171717',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f8fafc; font-family: 'Prompt', sans-serif; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800 antialiased">

    <!-- Admin Sidebar -->
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Mobile Header -->
        <header class="md:hidden bg-white/95 backdrop-blur-md border-b border-slate-200 p-4 flex justify-between items-center z-20 shadow-sm sticky top-0">
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-1.5">
                    <i class="ph-bold ph-presentation-chart text-[#f15927] text-xl"></i>
                    <h1 class="text-lg font-bold text-[#333333]">สรุปรายงานต่อผู้บริหาร</h1>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 p-4 md:p-8 max-w-7xl w-full mx-auto">
            
            <!-- Breadcrumbs -->
            <div class="flex items-center gap-2 text-xs text-slate-400 mb-3 font-medium">
                <a href="../dashboard.php" class="hover:text-[#f15927]">แดชบอร์ด</a>
                <span>/</span>
                <a href="../alumni/" class="hover:text-[#f15927]">ศิษย์เก่า</a>
                <span>/</span>
                <span class="text-slate-600">สรุปรายงานต่อผู้บริหาร</span>
            </div>

            <!-- Page Header -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-8 bg-white border border-slate-200/90 rounded-2xl p-6 shadow-sm">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-orange-50 border border-orange-200/60 text-[#f15927] text-xs font-semibold uppercase tracking-wider mb-2">
                        <i class="ph-fill ph-presentation-chart"></i>
                        <span>Executive Strategic Analytics • ข้อมูลเชิงยุทธศาสตร์ผู้บริหาร</span>
                    </div>
                    <h1 class="text-2xl md:text-3xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                        <span>สรุปรายงานต่อผู้บริหาร</span>
                    </h1>
                    <p class="text-slate-500 text-xs md:text-sm mt-1.5 font-normal max-w-2xl leading-relaxed">
                        รายงานวิเคราะห์เชิงยุทธศาสตร์ด้านผลสัมฤทธิ์บัณฑิต ทิศทางตลาดแรงงานดิจิทัล และผลการดำเนินงานโครงการ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                    </p>
                </div>

                <div class="flex items-center gap-2.5 flex-wrap">
                    <!-- Filter Form -->
                    <form method="GET" class="flex items-center gap-2 m-0 flex-wrap">
                        <input type="hidden" name="tab" value="<?= htmlspecialchars($active_tab) ?>">
                        
                        <!-- Year filter -->
                        <select name="year" onchange="this.form.submit()" class="px-3.5 py-2.5 bg-slate-50 border border-slate-200 hover:border-[#f15927] rounded-xl text-xs md:text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#f15927]/20 transition-all cursor-pointer">
                            <option value="">ทุกปีการศึกษา / ปีงบฯ</option>
                            <?php foreach ($all_years as $yr): ?>
                                <option value="<?= htmlspecialchars($yr) ?>" <?= $filter_year == $yr ? 'selected' : '' ?>>ปี พ.ศ. <?= htmlspecialchars($yr) ?></option>
                            <?php endforeach; ?>
                        </select>

                        <!-- Major filter -->
                        <select name="major" onchange="this.form.submit()" class="px-3.5 py-2.5 bg-slate-50 border border-slate-200 hover:border-[#f15927] rounded-xl text-xs md:text-sm font-medium text-slate-700 focus:outline-none focus:ring-2 focus:ring-[#f15927]/20 transition-all cursor-pointer max-w-[200px] truncate">
                            <option value="">ทุกสาขาวิชา</option>
                            <?php foreach ($distinctMajors as $m): ?>
                                <option value="<?= htmlspecialchars($m) ?>" <?= $filter_major == $m ? 'selected' : '' ?>><?= htmlspecialchars($m) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </form>

                    <!-- Cast to TV / Projector Button -->
                    <a href="../cast/?slide=alumni<?= $filter_year ? '&year='.urlencode($filter_year) : '' ?>" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-semibold rounded-xl text-xs md:text-sm shadow-sm hover:shadow-md transition-all flex items-center gap-2">
                        <i class="ph-bold ph-screencast text-base"></i>
                        <span>Cast ขึ้นจอผู้บริหาร</span>
                    </a>

                    <!-- Print Button -->
                    <a href="print_executive.php<?= ($filter_year || $filter_major) ? ('?year='.urlencode($filter_year).'&major='.urlencode($filter_major)) : '' ?>" target="_blank" rel="noopener noreferrer" class="px-4 py-2.5 bg-[#f15927] hover:bg-[#d94a1d] text-white font-semibold rounded-xl text-xs md:text-sm shadow-sm hover:shadow-md transition-all flex items-center gap-2">
                        <i class="ph-bold ph-printer text-base"></i>
                        <span>พิมพ์รายงานทางการ (A4)</span>
                    </a>

                    <!-- Back to Alumni Admin -->
                    <a href="../alumni/" class="px-4 py-2.5 bg-white border border-slate-200 hover:border-slate-300 text-slate-700 font-semibold rounded-xl text-xs md:text-sm shadow-sm transition-all flex items-center gap-2">
                        <i class="ph-bold ph-arrow-left text-base"></i>
                        <span>กลับหน้าทำเนียบ</span>
                    </a>
                </div>
            </div>

            <!-- Top Executive Scorecard (4 Solid Flat Alumni Cards) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3.5 md:gap-4 mb-8">
                <!-- Card 1: Total Alumni -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-[#f15927]/40 transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">ศิษย์เก่าในระบบ</span>
                        <div class="w-8 h-8 rounded-xl bg-orange-50 text-[#f15927] flex items-center justify-center text-lg">
                            <i class="ph-bold ph-users-three"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl md:text-3xl font-black font-outfit text-slate-900"><?= number_format($totalAlumni) ?></span>
                        <span class="text-xs text-slate-400 font-medium">คน</span>
                    </div>
                    <div class="mt-2 text-[11px] text-emerald-600 font-medium flex items-center gap-1">
                        <i class="ph-fill ph-check-circle"></i>
                        <span>เปิดเผยสาธารณะ <?= number_format($publicAlumniCount) ?> คน</span>
                    </div>
                </div>

                <!-- Card 2: Employment Rate -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-emerald-300 transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">อัตราการมีงานทำ</span>
                        <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                            <i class="ph-bold ph-trend-up"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl md:text-3xl font-black font-outfit text-emerald-600"><?= number_format($employmentRate, 1) ?>%</span>
                    </div>
                    <div class="mt-2 text-[11px] text-slate-500 font-medium truncate">
                        มีงานทำ <?= number_format($totalWorkingAlumni) ?> จาก <?= number_format($totalAlumni) ?> คน
                    </div>
                </div>

                <!-- Card 3: Mentors & Speakers -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-amber-300 transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">เครือข่ายพี่ช่วยน้อง</span>
                        <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                            <i class="ph-bold ph-hand-heart"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl md:text-3xl font-black font-outfit text-amber-600"><?= number_format($mentorCount) ?></span>
                        <span class="text-xs text-slate-400 font-medium">Mentor / <?= number_format($speakerCount) ?> วิทยากร</span>
                    </div>
                    <div class="mt-2 text-[11px] text-slate-400">
                        <span>พร้อมให้คำปรึกษาแก่นักศึกษา</span>
                    </div>
                </div>

                <!-- Card 4: Job Vacancies -->
                <div class="bg-white p-5 rounded-2xl border border-slate-200/90 shadow-sm relative overflow-hidden group hover:border-purple-300 transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs font-semibold text-slate-500">โอกาสงาน & ฝึกงาน</span>
                        <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-lg">
                            <i class="ph-bold ph-buildings"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span class="text-2xl md:text-3xl font-black font-outfit text-purple-600"><?= number_format($vacancyCount) ?></span>
                        <span class="text-xs text-slate-400 font-medium">แห่ง</span>
                    </div>
                    <div class="mt-2 text-[11px] text-slate-400">
                        <span>รับสมัครงานจากเครือข่ายศิษย์เก่า</span>
                    </div>
                </div>
            </div>

            <!-- Executive Tabs Navigation (3 Strategic Dimensions) -->
            <div class="flex border-b border-slate-200 mb-6 gap-2 overflow-x-auto">
                <a href="?tab=alumni<?= $filter_year ? '&year='.urlencode($filter_year) : '' ?><?= $filter_major ? '&major='.urlencode($filter_major) : '' ?>" class="pb-3 px-4 font-semibold text-sm flex items-center gap-2 border-b-2 transition-all whitespace-nowrap <?= $active_tab === 'alumni' ? 'border-[#f15927] text-[#f15927]' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                    <i class="ph-bold ph-student text-base"></i>
                    <span>1. รายงานเชิงลึกศิษย์เก่า & ตลาดแรงงานดิจิทัล</span>
                </a>
                <a href="?tab=curriculum<?= $filter_year ? '&year='.urlencode($filter_year) : '' ?><?= $filter_major ? '&major='.urlencode($filter_major) : '' ?>" class="pb-3 px-4 font-semibold text-sm flex items-center gap-2 border-b-2 transition-all whitespace-nowrap <?= $active_tab === 'curriculum' ? 'border-[#f15927] text-[#f15927]' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                    <i class="ph-bold ph-lightbulb-filament text-base"></i>
                    <span>2. ทักษะที่ตลาดต้องการ & ข้อเสนอแนะหลักสูตร</span>
                </a>
                <a href="?tab=policy<?= $filter_year ? '&year='.urlencode($filter_year) : '' ?><?= $filter_major ? '&major='.urlencode($filter_major) : '' ?>" class="pb-3 px-4 font-semibold text-sm flex items-center gap-2 border-b-2 transition-all whitespace-nowrap <?= $active_tab === 'policy' ? 'border-[#f15927] text-[#f15927]' : 'border-transparent text-slate-500 hover:text-slate-800' ?>">
                    <i class="ph-bold ph-seal-check text-base"></i>
                    <span>3. ข้อเสนอแนะเชิงนโยบายเพื่อการพัฒนาคณะ</span>
                </a>
            </div>

            <!-- Tab 1: Alumni & Career Strategic Insights -->
            <?php if ($active_tab === 'alumni'): ?>
            <div class="space-y-6">
                
                <!-- Work Status & Career Sectors Bento -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
                    
                    <!-- Work Status Distribution -->
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                                <i class="ph-bold ph-pie-chart text-[#f15927]"></i>
                                <span>สัดส่วนสถานะการมีงานทำ</span>
                            </h3>
                            <span class="text-xs text-slate-400 font-medium">รวม <?= number_format($totalAlumni) ?> คน</span>
                        </div>
                        <div class="space-y-3.5">
                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-700">พนักงานประจำ / ข้าราชการ</span>
                                    <span class="text-slate-900 font-outfit"><?= number_format($employedCount) ?> คน (<?= $totalAlumni > 0 ? round(($employedCount / $totalAlumni) * 100, 1) : 0 ?>%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-emerald-500 rounded-full" style="width: <?= $totalAlumni > 0 ? ($employedCount / $totalAlumni) * 100 : 0 ?>%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-700">เจ้าของกิจการ / ผู้ประกอบการ</span>
                                    <span class="text-slate-900 font-outfit"><?= number_format($businessCount) ?> คน (<?= $totalAlumni > 0 ? round(($businessCount / $totalAlumni) * 100, 1) : 0 ?>%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-amber-500 rounded-full" style="width: <?= $totalAlumni > 0 ? ($businessCount / $totalAlumni) * 100 : 0 ?>%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-700">ฟรีแลนซ์ / ผู้ประกอบอาชีพอิสระ</span>
                                    <span class="text-slate-900 font-outfit"><?= number_format($freelanceCount) ?> คน (<?= $totalAlumni > 0 ? round(($freelanceCount / $totalAlumni) * 100, 1) : 0 ?>%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-indigo-500 rounded-full" style="width: <?= $totalAlumni > 0 ? ($freelanceCount / $totalAlumni) * 100 : 0 ?>%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-700">กำลังศึกษาต่อระดับสูงกว่า ป.ตรี</span>
                                    <span class="text-slate-900 font-outfit"><?= number_format($studyingCount) ?> คน (<?= $totalAlumni > 0 ? round(($studyingCount / $totalAlumni) * 100, 1) : 0 ?>%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-blue-500 rounded-full" style="width: <?= $totalAlumni > 0 ? ($studyingCount / $totalAlumni) * 100 : 0 ?>%"></div>
                                </div>
                            </div>

                            <div>
                                <div class="flex justify-between text-xs font-semibold mb-1">
                                    <span class="text-slate-700">กำลังมองหางาน</span>
                                    <span class="text-slate-900 font-outfit"><?= number_format($lookingCount) ?> คน (<?= $totalAlumni > 0 ? round(($lookingCount / $totalAlumni) * 100, 1) : 0 ?>%)</span>
                                </div>
                                <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-rose-400 rounded-full" style="width: <?= $totalAlumni > 0 ? ($lookingCount / $totalAlumni) * 100 : 0 ?>%"></div>
                                </div>
                            </div>
                        </div>

                        <!-- Work Mode Breakdown -->
                        <div class="mt-6 pt-5 border-t border-slate-100">
                            <span class="text-xs font-bold text-slate-700 block mb-2.5">รูปแบบการทำงาน (Work Mode)</span>
                            <div class="grid grid-cols-3 gap-2 text-center">
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <span class="text-[11px] text-slate-500 block">On-site</span>
                                    <span class="text-base font-bold text-slate-800 font-outfit"><?= number_format($workModes['onsite']) ?></span>
                                </div>
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <span class="text-[11px] text-slate-500 block">Hybrid</span>
                                    <span class="text-base font-bold text-slate-800 font-outfit"><?= number_format($workModes['hybrid']) ?></span>
                                </div>
                                <div class="p-2.5 bg-slate-50 rounded-xl border border-slate-100">
                                    <span class="text-[11px] text-slate-500 block">Remote</span>
                                    <span class="text-base font-bold text-slate-800 font-outfit"><?= number_format($workModes['remote']) ?></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Career Field Sectors (2 Columns) -->
                    <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-base font-bold text-slate-900 flex items-center gap-2">
                                <i class="ph-bold ph-briefcase text-[#f15927]"></i>
                                <span>การกระจายตัวใน 9 กลุ่มสาขาวิชาชีพดิจิทัล (Digital Career Fields)</span>
                            </h3>
                            <span class="text-xs text-slate-400 font-medium">สอดคล้องกับกรอบมาตรฐานทักษะดิจิทัล</span>
                        </div>

                        <div class="space-y-3">
                            <?php foreach ($careerTitles as $cfKey => $cfFullName): 
                                $count = $careerFields[$cfKey] ?? 0;
                                $pct = $totalAlumni > 0 ? round(($count / $totalAlumni) * 100, 1) : 0;
                            ?>
                            <div>
                                <div class="flex justify-between text-xs font-medium mb-1">
                                    <span class="text-slate-800 font-semibold"><?= htmlspecialchars($cfFullName) ?></span>
                                    <span class="text-slate-600 font-outfit"><strong><?= number_format($count) ?></strong> คน (<?= number_format($pct, 1) ?>%)</span>
                                </div>
                                <div class="w-full h-2 bg-slate-100 rounded-full overflow-hidden">
                                    <div class="h-full bg-[#f15927] rounded-full" style="width: <?= $pct ?>%"></div>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Major Performance Table -->
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="p-5 border-b border-slate-100 flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-bold text-slate-900">ตารางจำแนกผลสัมฤทธิ์ตามสาขาวิชา / หลักสูตร</h3>
                            <p class="text-xs text-slate-500 mt-0.5">ข้อมูลวิเคราะห์เพื่อการประกันคุณภาพการศึกษาระดับหลักสูตร</p>
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-sm border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200 text-xs font-semibold text-slate-600 uppercase">
                                    <th class="p-4">สาขาวิชาในคณะเทคโนโลยีดิจิทัล</th>
                                    <th class="p-4 text-center">ศิษย์เก่าในระบบ</th>
                                    <th class="p-4 text-center">มีงานทำ (คน)</th>
                                    <th class="p-4 text-center">อัตราได้งาน (%)</th>
                                    <th class="p-4 text-center">พร้อมเป็น Mentor</th>
                                    <th class="p-4 text-center">แจ้งตำแหน่งงานว่าง</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                <?php if (empty($majorBreakdown)): ?>
                                    <tr><td colspan="6" class="p-6 text-center text-slate-400">ไม่พบข้อมูลตามเงื่อนไขที่เลือก</td></tr>
                                <?php else: ?>
                                    <?php foreach ($majorBreakdown as $majName => $mb): 
                                        $rate = $mb['total'] > 0 ? round(($mb['employed'] / $mb['total']) * 100, 1) : 0;
                                    ?>
                                    <tr class="hover:bg-slate-50/70 transition-colors">
                                        <td class="p-4 font-semibold text-slate-900 flex items-center gap-2.5">
                                            <span class="w-2 h-2 rounded-full bg-[#f15927]"></span>
                                            <span><?= htmlspecialchars($majName) ?></span>
                                        </td>
                                        <td class="p-4 text-center font-outfit text-slate-700"><?= number_format($mb['total']) ?></td>
                                        <td class="p-4 text-center font-outfit text-emerald-600 font-bold"><?= number_format($mb['employed']) ?></td>
                                        <td class="p-4 text-center">
                                            <span class="px-2.5 py-1 rounded-full text-xs font-bold font-outfit <?= $rate >= 80 ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-amber-50 text-amber-700 border border-amber-200' ?>">
                                                <?= number_format($rate, 1) ?>%
                                            </span>
                                        </td>
                                        <td class="p-4 text-center font-outfit text-slate-700"><?= number_format($mb['mentors']) ?> คน</td>
                                        <td class="p-4 text-center font-outfit text-slate-700"><?= number_format($mb['vacancies']) ?> แห่ง</td>
                                    </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Geographic & Top Employers Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- Top Employers -->
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6">
                        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2 mb-4">
                            <i class="ph-bold ph-buildings text-[#f15927]"></i>
                            <span>องค์กรและสถานที่ทำงานของศิษย์เก่า (Top Employers)</span>
                        </h3>
                        <div class="space-y-2.5">
                            <?php if (empty($companiesCount)): ?>
                                <p class="text-xs text-slate-400">ยังไม่มีข้อมูลสถานที่ทำงาน</p>
                            <?php else: ?>
                                <?php 
                                $topCompanies = array_slice($companiesCount, 0, 7, true);
                                foreach ($topCompanies as $cName => $cCount): 
                                ?>
                                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-100">
                                    <span class="text-xs font-semibold text-slate-800 truncate mr-2"><?= htmlspecialchars($cName) ?></span>
                                    <span class="text-xs font-bold text-[#f15927] font-outfit shrink-0"><?= number_format($cCount) ?> คน</span>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Geographic Distribution -->
                    <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6">
                        <h3 class="text-base font-bold text-slate-900 flex items-center gap-2 mb-4">
                            <i class="ph-bold ph-map-pin text-[#f15927]"></i>
                            <span>การกระจายตัวเชิงภูมิภาคและจังหวัดปฏิบัติงาน</span>
                        </h3>
                        <div class="space-y-2.5">
                            <?php if (empty($provincesCount)): ?>
                                <p class="text-xs text-slate-400">ยังไม่มีข้อมูลจังหวัดปฏิบัติงาน</p>
                            <?php else: ?>
                                <?php 
                                $topProvinces = array_slice($provincesCount, 0, 7, true);
                                foreach ($topProvinces as $pName => $pCount): 
                                    $pPct = $totalAlumni > 0 ? round(($pCount / $totalAlumni) * 100, 1) : 0;
                                ?>
                                <div class="flex items-center justify-between p-3 bg-slate-50 rounded-xl border border-slate-100">
                                    <div class="flex items-center gap-2">
                                        <i class="ph-bold ph-compass text-slate-400 text-sm"></i>
                                        <span class="text-xs font-semibold text-slate-800"><?= htmlspecialchars($pName) ?></span>
                                    </div>
                                    <span class="text-xs font-bold text-slate-900 font-outfit"><?= number_format($pCount) ?> คน (<?= $pPct ?>%)</span>
                                </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

            </div>
            <?php endif; ?>

            <!-- Tab 2: Top In-Demand Tech Stacks & Curriculum Advice -->
            <?php if ($active_tab === 'curriculum'): ?>
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6">
                    <div class="mb-6">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] text-xs font-bold mb-2">
                            <i class="ph-bold ph-code"></i> Data-Driven Curriculum Insights
                        </div>
                        <h3 class="text-lg font-bold text-slate-900">ทักษะที่ตลาดแรงงานดิจิทัลต้องการสูงสุด (Top In-Demand Tech Stacks)</h3>
                        <p class="text-xs md:text-sm text-slate-500 mt-1">
                            รวบรวมจากทักษะที่ศิษย์เก่าของคณะใช้ในการทำงานจริงในสถานประกอบการชั้นนำ เพื่อเป็นข้อมูลอ้างอิงสำหรับคณะกรรมการพัฒนาและปรับปรุงหลักสูตร
                        </p>
                    </div>

                    <!-- Skills Matrix -->
                    <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3 mb-8">
                        <?php if (empty($skillsCount)): ?>
                            <p class="col-span-4 text-center text-slate-400 py-6">ยังไม่มีข้อมูลทักษะในระบบ</p>
                        <?php else: ?>
                            <?php 
                            $i = 1;
                            foreach (array_slice($skillsCount, 0, 16, true) as $skName => $skFreq): 
                            ?>
                            <div class="p-3.5 bg-slate-50 hover:bg-orange-50/50 rounded-xl border border-slate-200/80 hover:border-[#f15927]/40 transition-all flex items-center justify-between">
                                <div class="flex items-center gap-2 min-w-0">
                                    <span class="w-6 h-6 rounded-lg bg-white border border-slate-200 text-slate-700 text-xs font-bold flex items-center justify-center shrink-0 font-outfit">
                                        <?= $i++ ?>
                                    </span>
                                    <span class="text-xs font-semibold text-slate-800 truncate"><?= htmlspecialchars($skName) ?></span>
                                </div>
                                <span class="text-xs font-black text-[#f15927] font-outfit ml-2"><?= number_format($skFreq) ?></span>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>

                    <!-- Recommendations Box -->
                    <div class="bg-slate-50 rounded-2xl border border-slate-200 p-6 space-y-4">
                        <h4 class="text-sm font-bold text-slate-900 flex items-center gap-2">
                            <i class="ph-bold ph-lightbulb text-amber-500"></i>
                            <span>ข้อเสนอแนะเชิงวิชาการเพื่อการปรับปรุงหลักสูตร (Academic Recommendations)</span>
                        </h4>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 text-xs leading-relaxed text-slate-700">
                            <div class="bg-white p-4 rounded-xl border border-slate-200/70">
                                <strong class="text-slate-900 block mb-1.5 font-bold">1. เสริมทักษะ Full-Stack & Modern Frameworks</strong>
                                การพัฒนาแอปพลิเคชันยุคใหม่ต้องการทักษะร่วมทั้ง Frontend (React, Flutter) และ Backend/Cloud ควรบูรณาการ Project-based Learning ตั้งแต่ชั้นปีที่ 2
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200/70">
                                <strong class="text-slate-900 block mb-1.5 font-bold">2. มุ่งเน้น Cloud & Cybersecurity</strong>
                                ตลาดมีความต้องการผู้เชี่ยวชาญด้านระบบคลาวด์ Docker, Linux Server และความมั่นคงปลอดภัยสูง ควรสนับสนุนการสอบ Certifications มาตรฐานสากล
                            </div>
                            <div class="bg-white p-4 rounded-xl border border-slate-200/70">
                                <strong class="text-slate-900 block mb-1.5 font-bold">3. ดึงรุ่นพี่ร่วม Co-Teaching & Mentorship</strong>
                                มีศิษย์เก่าพร้อมเป็น Mentor <?= number_format($mentorCount) ?> คน และวิทยากร <?= number_format($speakerCount) ?> คน ควรจัดทำเป็นวิทยากรบรรยายพิเศษร่วมในวิชาสัมมนาและเตรียมสหกิจศึกษา
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Tab 3: Executive Policy & Action Plan -->
            <?php if ($active_tab === 'policy'): ?>
            <div class="space-y-6">
                <div class="bg-white rounded-2xl border border-slate-200/90 shadow-sm p-6 space-y-6">
                    <div class="border-b border-slate-100 pb-4">
                        <h3 class="text-lg font-bold text-slate-900">กรอบการดำเนินงานเชิงนโยบายเพื่อนำเสนอต่อผู้บริหารคณะ</h3>
                        <p class="text-xs text-slate-500 mt-1">ข้อสรุปและแนวทางปฏิบัติการขับเคลื่อนเครือข่ายศิษย์เก่าและพันธกิจคณะเทคโนโลยีดิจิทัล</p>
                    </div>

                    <div class="space-y-4 text-xs md:text-sm text-slate-700 leading-relaxed">
                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                            <h4 class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                                <i class="ph-bold ph-check-square text-emerald-600"></i>
                                <span>1. การสนับสนุนบัณฑิตที่กำลังมองหางาน (Immediate Placement Assistance)</span>
                            </h4>
                            <p>
                                สำหรับศิษย์เก่าที่ยังอยู่ในสถานะ "กำลังมองหางาน" คณะสามารถนำตำแหน่งงานว่างที่ศิษย์เก่ารุ่นพี่ได้แจ้งไว้ (จำนวน <?= number_format($vacancyCount) ?> แห่ง) มาเชื่อมโยงและส่งต่อนักศึกษา พร้อมทั้งจัดคลินิกตรวจเรซูเม่และ Portfolio
                            </p>
                        </div>

                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                            <h4 class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                                <i class="ph-bold ph-check-square text-emerald-600"></i>
                                <span>2. โครงการ "DIGIT Alumni Mentor & Speaker Forum"</span>
                            </h4>
                            <p>
                                จัดเวทีแบ่งปันประสบการณ์และหัวข้อสัมมนาโดยเชิญศิษย์เก่าที่มีความพร้อมเป็น Mentor (<?= number_format($mentorCount) ?> คน) และวิทยากรพิเศษ (<?= number_format($speakerCount) ?> คน) เพื่อสร้างแรงบันดาลใจและเชื่อมโยงโอกาสการฝึกงานจริงในอุตสาหกรรม
                            </p>
                        </div>

                        <div class="p-4 bg-slate-50 rounded-xl border border-slate-200">
                            <h4 class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                                <i class="ph-bold ph-check-square text-emerald-600"></i>
                                <span>3. การรายงานเพื่อการประกันคุณภาพการศึกษา (Quality Assurance & Accreditation)</span>
                            </h4>
                            <p>
                                ข้อมูลในรายงานนี้ถูกรวบรวมอย่างเป็นระบบและสามารถนำไปใช้เป็นหลักฐานประกอบตัวบ่งชี้การมีงานทำของบัณฑิต (Graduate Employability) และการติดตามผลลัพธ์การเรียนรู้ (PLO/CLO) ตามเกณฑ์มาตรฐานได้ทันที
                            </p>
                        </div>
                    </div>

                    <!-- Signatures Box -->
                    <div class="pt-6 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-2 gap-6 text-center text-xs text-slate-600">
                        <div class="p-4 bg-slate-50/70 rounded-xl border border-slate-100">
                            <p class="font-semibold text-slate-900 mb-8">ผู้จัดทำและสรุปรายงาน</p>
                            <p class="font-bold text-slate-800 tracking-wider">(..............................................................)</p>
                            <p class="text-slate-500 mt-1"><?= htmlspecialchars($reportOfficerPosition) ?></p>
                        </div>
                        <div class="p-4 bg-slate-50/70 rounded-xl border border-slate-100">
                            <p class="font-semibold text-slate-900 mb-8">ผู้รับทราบรายงานและพิจารณาเชิงนโยบาย</p>
                            <p class="font-bold text-slate-800 tracking-wider">(..............................................................)</p>
                            <p class="text-slate-500 mt-1"><?= htmlspecialchars($deanPosition) ?></p>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </main>
    </div>

</body>
</html>

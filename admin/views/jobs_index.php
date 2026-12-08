<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <title><?= $pageTitle ?? 'จัดการประกาศรับสมัครงาน & ฝึกงาน | DIGIT Admin' ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif']
                    },
                    screens: {
                        'xs': '475px',
                        '3xl': '1920px',
                        '4xl': '2400px'
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            500: '#f97316',
                            600: '#ea580c',
                            700: '#c2410c',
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
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800 antialiased">

    <!-- Admin Sidebar -->
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Mobile Header -->
        <header class="md:hidden bg-white/95 backdrop-blur-md border-b border-slate-100 p-3.5 sm:p-4 flex justify-between items-center z-20 shadow-sm sticky top-0">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors shrink-0">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-2 min-w-0">
                    <div class="w-8 h-8 rounded-lg bg-orange-600 text-white flex items-center justify-center shrink-0 text-base">
                        <i class="ph-bold ph-briefcase"></i>
                    </div>
                    <h1 class="text-base sm:text-lg font-bold text-slate-800 truncate">จัดการตำแหน่งงาน</h1>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors shrink-0"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 p-3.5 sm:p-6 md:p-8 2xl:p-10 max-w-[1720px] 2xl:max-w-[1920px] 3xl:max-w-[2400px] w-full mx-auto transition-all">
            
            <!-- Top Nav & Actions -->
            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 mb-6 sm:mb-8">
                <div>
                    <div class="flex items-center gap-2 text-[11px] sm:text-xs font-semibold text-orange-600 uppercase tracking-widest mb-1">
                        <i class="ph-fill ph-briefcase text-orange-500"></i>
                        <span>Career & Internship Hub</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black text-slate-900 tracking-tight flex items-center flex-wrap gap-2.5 sm:gap-3">
                        <span class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-2xl bg-gradient-to-tr from-orange-600 to-amber-500 text-white flex items-center justify-center shadow-lg shadow-orange-500/20 text-lg sm:text-xl 2xl:text-2xl shrink-0">
                            <i class="ph-bold ph-briefcase"></i>
                        </span>
                        <span>จัดการประกาศรับสมัครงาน & ฝึกงาน</span>
                    </h1>
                    <p class="text-slate-500 text-xs sm:text-sm 2xl:text-base mt-1.5 font-normal">
                        ตรวจสอบ อนุมัติ และบริหารจัดการตำแหน่งงาน สหกิจศึกษา จากสถานประกอบการและเครือข่ายศิษย์เก่า
                    </p>
                </div>
                
                <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
                    <?php
                    $isJobsModuleActive = function_exists('is_module_enabled') ? is_module_enabled('jobs', true) : true;
                    ?>
                    <a href="../settings/" title="คลิกเพื่อไปที่หน้าตั้งค่าเปิด/ปิดโมดูลในระบบ" class="px-2.5 sm:px-3 py-2 2xl:py-2.5 rounded-xl text-xs 2xl:text-sm font-semibold flex items-center gap-1.5 border <?= $isJobsModuleActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' ?> transition-all shadow-xs">
                        <span class="w-2 h-2 rounded-full <?= $isJobsModuleActive ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' ?>"></span>
                        <span>หน้าเว็บ: <?= $isJobsModuleActive ? 'เปิดแสดงผล' : 'ปิดอยู่' ?></span>
                        <i class="ph-bold ph-gear text-xs opacity-75"></i>
                    </a>
                    <a href="../../jobs.php" target="_blank" rel="noopener noreferrer" class="px-3 sm:px-4 py-2 sm:py-2.5 2xl:py-3 bg-white border border-slate-200 hover:border-orange-300 hover:bg-orange-50/50 text-slate-700 hover:text-orange-600 font-semibold rounded-xl text-xs sm:text-sm 2xl:text-base shadow-sm transition-all flex items-center gap-2">
                        <i class="ph-bold ph-arrow-square-out text-base text-orange-600"></i>
                        <span class="hidden sm:inline">ดูหน้าประกาศงาน (Public)</span>
                        <span class="inline sm:hidden">ดูหน้าเว็บ</span>
                    </a>
                    <button type="button" onclick="openJobModal()" class="px-3.5 sm:px-4 py-2 sm:py-2.5 2xl:py-3 bg-orange-600 hover:bg-orange-700 text-white font-semibold rounded-xl text-xs sm:text-sm 2xl:text-base shadow-sm hover:shadow-md hover:shadow-orange-600/20 transition-all flex items-center gap-2 active:scale-95">
                        <i class="ph-bold ph-plus-circle text-base"></i>
                        <span>เพิ่มตำแหน่งงาน</span>
                    </button>
                </div>
            </div>

            <?php
            $currentAdminTab = $_GET['tab'] ?? 'jobs';
            if (!in_array($currentAdminTab, ['jobs', 'employers', 'internships'], true)) {
                $currentAdminTab = 'jobs';
            }
            $tabActiveCls = "px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center gap-2 bg-white text-orange-600 shadow-xs cursor-pointer whitespace-nowrap";
            $tabInactiveCls = "px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2 text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap";
            ?>

            <!-- Main Category Switcher (Jobs vs Employers vs Internships) -->
            <div class="flex items-center gap-1.5 sm:gap-2 p-1.5 bg-slate-200/80 rounded-2xl w-full sm:w-fit mb-6 overflow-x-auto max-w-full no-scrollbar pb-1">
                <button type="button" id="tab-btn-jobs" onclick="switchAdminMainTab('jobs')" class="<?= $currentAdminTab === 'jobs' ? $tabActiveCls : $tabInactiveCls ?>">
                    <i class="ph-bold ph-briefcase text-base"></i>
                    <span>จัดการตำแหน่งงาน (Jobs)</span>
                    <span id="tab-badge-jobs-count" class="px-2 py-0.5 rounded-full text-[10px] bg-orange-100 text-orange-700 font-black">-</span>
                </button>
                <button type="button" id="tab-btn-employers" onclick="switchAdminMainTab('employers')" class="<?= $currentAdminTab === 'employers' ? $tabActiveCls : $tabInactiveCls ?>">
                    <i class="ph-bold ph-buildings text-base"></i>
                    <span>สถานประกอบการที่ลงทะเบียน (Employers)</span>
                    <span id="tab-badge-employers-count" class="px-2 py-0.5 rounded-full text-[10px] bg-slate-300/70 text-slate-700 font-black">-</span>
                </button>
                <button type="button" id="tab-btn-internships" onclick="switchAdminMainTab('internships')" class="<?= $currentAdminTab === 'internships' ? $tabActiveCls : $tabInactiveCls ?>">
                    <i class="ph-bold ph-graduation-cap text-base"></i>
                    <span>สถานประกอบการฝึกประสบการณ์</span>
                    <span id="tab-badge-internships-count" class="px-2 py-0.5 rounded-full text-[10px] bg-slate-300/70 text-slate-700 font-black">-</span>
                </button>
            </div>

            <!-- PANE 1: JOBS MANAGEMENT -->
            <div id="pane-admin-jobs" class="<?= $currentAdminTab === 'jobs' ? '' : 'hidden' ?>">
                <!-- Stats Overview Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 2xl:gap-8 mb-6 sm:mb-8">
                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">ตำแหน่งงานทั้งหมด</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-slate-800 mt-1" id="admin-stat-total">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-briefcase"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">เปิดรับสมัครอยู่</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-emerald-600 mt-1" id="admin-stat-approved">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-check-circle"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">รอการตรวจสอบ</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-amber-600 mt-1" id="admin-stat-pending">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-clock"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">ปิดรับสมัครแล้ว</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-slate-500 mt-1" id="admin-stat-closed">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-slate-100 text-slate-500 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-archive"></i>
                        </div>
                    </div>
                </div>

                <!-- Filters & Search -->
                <div class="bg-white p-4 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm mb-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 sm:gap-3.5 items-center">
                        <!-- Search Input -->
                        <div class="sm:col-span-2 lg:col-span-5 relative">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                            <input type="text" id="admin-filter-search" oninput="debounceAdminSearch()" placeholder="ค้นหาชื่อบริษัท, ตำแหน่ง, อีเมลติดต่อ..." class="w-full pl-10 pr-4 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 focus:bg-white transition-all">
                        </div>

                        <!-- Status Filter -->
                        <div class="lg:col-span-3">
                            <select id="admin-filter-status" onchange="fetchAdminJobs(1)" class="w-full px-3 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 bg-white">
                                <option value="all">สถานะทั้งหมด</option>
                                <option value="approved">เผยแพร่ / กำลังรับสมัคร (Approved)</option>
                                <option value="pending">รออนุมัติ (Pending)</option>
                                <option value="closed">ปิดรับสมัครแล้ว (Closed)</option>
                                <option value="rejected">ปฏิเสธ (Rejected)</option>
                            </select>
                        </div>

                        <!-- Job Type Filter -->
                        <div class="lg:col-span-3">
                            <select id="admin-filter-type" onchange="fetchAdminJobs(1)" class="w-full px-3 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 bg-white">
                                <option value="">ประเภทงานทั้งหมด</option>
                                <option value="fulltime">งานประจำ (Full-time)</option>
                                <option value="internship">นักศึกษาฝึกงาน (Internship)</option>
                                <option value="parttime">พาร์ทไทม์ (Part-time)</option>
                                <option value="freelance">ฟรีแลนซ์/สัญญาจ้าง (Contract)</option>
                            </select>
                        </div>

                        <!-- Reset Button -->
                        <div class="sm:col-span-2 lg:col-span-1">
                            <button type="button" onclick="resetAdminFilters()" class="w-full py-2 2xl:py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs 2xl:text-sm font-semibold transition-colors flex items-center justify-center gap-1.5 active:scale-95" title="ล้างตัวกรอง">
                                <i class="ph-bold ph-arrow-counter-clockwise"></i>
                                <span class="inline sm:hidden lg:hidden">รีเซ็ต</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Table Container -->
                <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm overflow-hidden mb-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs 2xl:text-sm min-w-[880px] 2xl:min-w-full">
                            <thead>
                                <tr class="bg-slate-50/75 border-b border-slate-100 text-slate-500 font-semibold text-[11px] 2xl:text-xs uppercase tracking-wider">
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">บริษัท / สถานประกอบการ</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">ตำแหน่งงาน & ประเภท</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">สถานที่ & เงินเดือน</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">กำหนดปิดรับ</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center">เข้าชม</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center">สถานะ</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-right">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="admin-jobs-tbody" class="divide-y divide-slate-100">
                                <tr><td colspan="7" class="text-center py-10 text-slate-400">กำลังโหลดข้อมูล...</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="p-3.5 sm:p-4 2xl:p-5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs 2xl:text-sm text-slate-500" id="admin-pagination-wrapper">
                        <span id="admin-page-info">กำลังแสดงข้อมูล...</span>
                        <div id="admin-page-buttons" class="flex items-center flex-wrap gap-1"></div>
                    </div>
                </div>
            </div>

            <!-- PANE 2: EMPLOYERS MANAGEMENT -->
            <div id="pane-admin-employers" class="<?= $currentAdminTab === 'employers' ? '' : 'hidden' ?>">
                <!-- Employers Stats Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4 lg:gap-6 2xl:gap-8 mb-6 sm:mb-8">
                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">สถานประกอบการทั้งหมด</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-slate-800 mt-1" id="admin-emp-stat-total">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-buildings"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">ใช้งานปกติ (Active)</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-emerald-600 mt-1" id="admin-emp-stat-active">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-check-circle"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">ระงับการใช้งาน (Suspended)</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-rose-600 mt-1" id="admin-emp-stat-suspended">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-prohibit"></i>
                        </div>
                    </div>
                </div>

                <!-- Employers Filters & Search -->
                <div class="bg-white p-4 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm mb-6">
                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 sm:gap-3.5 items-center">
                        <div class="sm:col-span-7 lg:col-span-8 relative">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                            <input type="text" id="admin-filter-emp-search" oninput="debounceAdminEmpSearch()" placeholder="ค้นหาชื่อสถานประกอบการ, ผู้ติดต่อ, เบอร์โทร, อีเมล, จังหวัด..." class="w-full pl-10 pr-4 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 focus:bg-white transition-all">
                        </div>

                        <div class="sm:col-span-4 lg:col-span-3">
                            <select id="admin-filter-emp-status" onchange="fetchAdminEmployers(1)" class="w-full px-3 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 bg-white">
                                <option value="all">สถานะทั้งหมด</option>
                                <option value="active">ใช้งานปกติ (Active)</option>
                                <option value="suspended">ระงับการใช้งาน (Suspended)</option>
                            </select>
                        </div>

                        <div class="sm:col-span-1 lg:col-span-1">
                            <button type="button" onclick="resetAdminEmpFilters()" class="w-full py-2 2xl:py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs 2xl:text-sm font-semibold transition-colors flex items-center justify-center active:scale-95" title="ล้างตัวกรอง">
                                <i class="ph-bold ph-arrow-counter-clockwise"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Employers Table -->
                <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm overflow-hidden mb-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse text-xs 2xl:text-sm min-w-[920px] 2xl:min-w-full">
                            <thead>
                                <tr class="bg-slate-50/75 border-b border-slate-100 text-slate-500 font-semibold text-[11px] 2xl:text-xs uppercase tracking-wider">
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">สถานประกอบการ / บริษัท</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">ผู้ประสานงาน / HR</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">เบอร์โทร & อีเมล</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5">จังหวัด</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center">ประกาศงานที่ลง</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center">วันที่ลงทะเบียน</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center">สถานะ</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-right">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="admin-employers-tbody" class="divide-y divide-slate-100">
                                <tr><td colspan="8" class="text-center py-10 text-slate-400">กำลังโหลดข้อมูล...</td></tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="p-3.5 sm:p-4 2xl:p-5 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs 2xl:text-sm text-slate-500" id="admin-emp-pagination-wrapper">
                        <span id="admin-emp-page-info">กำลังแสดงข้อมูล...</span>
                        <div id="admin-emp-page-buttons" class="flex items-center flex-wrap gap-1"></div>
                    </div>
                </div>
            </div>

            <!-- PANE 3: INTERNSHIP PLACES -->
            <div id="pane-admin-internships" class="<?= $currentAdminTab === 'internships' ? '' : 'hidden' ?>">
                <!-- Action Toolbar & Info -->
                <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-4 p-4 md:p-5 2xl:p-6 bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200 shadow-sm mb-6">
                    <div class="flex items-start sm:items-center gap-3">
                        <div class="w-10 h-10 sm:w-11 sm:h-11 2xl:w-13 2xl:h-13 rounded-xl 2xl:rounded-2xl bg-orange-600 text-white flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0 mt-0.5 sm:mt-0">
                            <i class="ph-bold ph-graduation-cap"></i>
                        </div>
                        <div>
                            <h3 class="font-bold text-slate-800 text-sm sm:text-base 2xl:text-lg">ฐานข้อมูลสถานประกอบการฝึกประสบการณ์</h3>
                            <p class="text-xs 2xl:text-sm text-slate-500 mt-0.5">จัดการข้อมูลการฝึกงาน/สหกิจศึกษา และนำเข้าไฟล์ข้อมูล Excel</p>
                        </div>
                    </div>
                    <!-- Action Buttons: Responsive across Mobile, Tablet, Notebook, Desktop, Large Screen -->
                    <div class="grid grid-cols-2 sm:flex sm:flex-wrap items-center gap-2">
                        <button type="button" onclick="downloadInternshipTemplate()" class="col-span-1 px-3 py-2 2xl:py-2.5 bg-slate-50 hover:bg-slate-100 text-slate-700 border border-slate-200 font-semibold rounded-xl text-xs 2xl:text-sm transition-all flex items-center justify-center gap-1.5" title="ดาวน์โหลดไฟล์แม่แบบ Excel สำหรับเตรียมข้อมูล">
                            <i class="ph-bold ph-download-simple text-sm text-slate-500"></i>
                            <span class="truncate">แม่แบบ Excel (.xlsx)</span>
                        </button>
                        <button type="button" onclick="openInternshipImportModal()" class="col-span-1 px-3 py-2 2xl:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl text-xs 2xl:text-sm transition-all flex items-center justify-center gap-1.5 shadow-xs">
                            <i class="ph-bold ph-file-arrow-up text-sm"></i>
                            <span class="truncate">นำเข้า Excel</span>
                        </button>
                        <button type="button" onclick="openInternshipModal(0)" class="col-span-1 px-3.5 py-2 2xl:py-2.5 bg-orange-600 hover:bg-orange-700 text-white font-semibold rounded-xl text-xs 2xl:text-sm transition-all flex items-center justify-center gap-1.5 shadow-xs">
                            <i class="ph-bold ph-plus-circle text-sm"></i>
                            <span class="truncate">เพิ่มสถานประกอบการ</span>
                        </button>
                        <button type="button" onclick="adminDeleteAllInternships()" class="col-span-1 px-3 py-2 2xl:py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 border border-rose-200 font-semibold rounded-xl text-xs 2xl:text-sm transition-all flex items-center justify-center gap-1.5 shadow-xs" title="ลบข้อมูลสถานประกอบการทั้งหมดในฐานข้อมูล">
                            <i class="ph-bold ph-trash text-sm"></i>
                            <span class="truncate">ลบข้อมูลทั้งหมด</span>
                        </button>
                    </div>
                </div>

                <!-- Stats Overview Cards (Responsive: Mobile 2 cols, Tablet 2-4 cols, Notebook/Desktop 4 cols, Large Screen 4 cols spacious) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 lg:gap-6 2xl:gap-8 mb-6 sm:mb-8">
                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">สถานประกอบการทั้งหมด</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-slate-800 mt-1" id="admin-intern-stat-companies">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-orange-50 text-orange-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-buildings"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">นศ.ฝึกประสบการณ์ รวม</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-emerald-600 mt-1" id="admin-intern-stat-students">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-student"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">มีบันทึกข้อตกลง (MOU)</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-blue-600 mt-1" id="admin-intern-stat-mou">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-certificate"></i>
                        </div>
                    </div>

                    <div class="bg-white p-3.5 sm:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
                        <div class="min-w-0">
                            <div class="text-[11px] sm:text-xs 2xl:text-sm font-medium text-slate-400 truncate">บันทึกประวัติทั้งหมด</div>
                            <div class="text-xl sm:text-2xl 2xl:text-3xl font-black text-slate-700 mt-1" id="admin-intern-stat-total">-</div>
                        </div>
                        <div class="w-10 h-10 sm:w-12 sm:h-12 2xl:w-14 2xl:h-14 rounded-xl 2xl:rounded-2xl bg-slate-100 text-slate-600 flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shrink-0">
                            <i class="ph-bold ph-list-numbers"></i>
                        </div>
                    </div>
                </div>

                <!-- Filters & Search (Responsive: Mobile stack, Tablet 3-col grid, Desktop/Large Screen sleek inline) -->
                <div class="bg-white p-3.5 sm:p-4 2xl:p-5 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm mb-6 flex flex-col xl:flex-row gap-3 items-stretch xl:items-center justify-between">
                    <div class="flex-1 flex flex-col md:flex-row gap-2.5">
                        <div class="relative flex-1 min-w-[200px]">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                            <input type="text" id="admin-filter-intern-search" oninput="debounceAdminInternSearch()" placeholder="ค้นหาชื่อสถานประกอบการ, รายชื่อนักศึกษา, จังหวัด..." class="w-full pl-10 pr-4 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 focus:bg-white transition-all">
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <select id="admin-filter-intern-year" onchange="fetchAdminInternships(1)" class="w-full px-3 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 font-medium text-slate-600 bg-white">
                                <option value="">ทุกปีการศึกษา</option>
                            </select>
                            <select id="admin-filter-intern-type" onchange="fetchAdminInternships(1)" class="w-full px-3 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 font-medium text-slate-600 bg-white">
                                <option value="">ทุกรูปแบบ (ฝึกงาน/สหกิจ)</option>
                                <option value="internship">ฝึกงานทั่วไป (Internship)</option>
                                <option value="coop">สหกิจศึกษา (Co-op)</option>
                            </select>
                            <select id="admin-filter-intern-mou" onchange="fetchAdminInternships(1)" class="w-full px-3 py-2 2xl:py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs 2xl:text-sm focus:outline-none focus:border-orange-500 font-medium text-slate-600 bg-white">
                                <option value="">สถานะ MOU ทั้งหมด</option>
                                <option value="1">มี MOU บันทึกข้อตกลง</option>
                                <option value="0">ยังไม่มี MOU</option>
                            </select>
                        </div>
                    </div>
                    <button type="button" onclick="resetAdminInternFilters()" class="px-3.5 py-2 2xl:py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs 2xl:text-sm font-semibold rounded-xl transition-colors flex items-center justify-center gap-1.5 self-end sm:self-auto shrink-0 active:scale-95">
                        <i class="ph-bold ph-arrows-counter-clockwise"></i>
                        <span>รีเซ็ตตัวกรอง</span>
                    </button>
                </div>

                <!-- DUAL VIEW: Mobile & Tablet Cards (<1024px) vs Notebook & Desktop Table (>=1024px) -->
                
                <!-- 1. Mobile & Tablet Card View (Visible on Mobile & Tablet, Hidden on Desktop/Notebook lg:hidden) -->
                <div class="block lg:hidden mb-6">
                    <div id="admin-internships-cards" class="grid grid-cols-1 md:grid-cols-2 gap-3.5">
                        <div class="col-span-full text-center py-10 text-slate-400 bg-white rounded-2xl border border-slate-100 p-6">กำลังโหลดข้อมูล...</div>
                    </div>
                </div>

                <!-- 2. Notebook, Desktop & Large Screen Data Table (Hidden on Mobile/Tablet, Visible lg:block) -->
                <div class="hidden lg:block bg-white rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm overflow-hidden mb-6">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs 2xl:text-sm text-slate-600 min-w-[960px] 2xl:min-w-full">
                            <thead class="bg-slate-50/75 border-b border-slate-100 font-bold text-slate-500 uppercase tracking-wider text-[11px] 2xl:text-xs">
                                <tr>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 min-w-[200px]">สถานประกอบการ</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center min-w-[85px]">ปี / ภาค</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 min-w-[140px]">ประเภท & สาขาวิชา</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center min-w-[100px]">จำนวน นศ.</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 min-w-[110px]">จังหวัด</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center min-w-[75px]">MOU</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 min-w-[160px]">ผู้ติดต่อ</th>
                                    <th class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-right min-w-[85px]">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="admin-internships-tbody" class="divide-y divide-slate-100">
                                <tr><td colspan="8" class="text-center py-10 text-slate-400">กำลังโหลดข้อมูล...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Responsive Pagination (Shared by both Views) -->
                <div class="bg-white p-3.5 sm:p-4 2xl:p-5 rounded-2xl 2xl:rounded-3xl border border-slate-100 shadow-sm flex flex-col sm:flex-row items-center justify-between gap-3 text-xs 2xl:text-sm text-slate-500" id="admin-intern-pagination-wrapper">
                    <span id="admin-intern-page-info" class="text-center sm:text-left">กำลังแสดงข้อมูล...</span>
                    <div id="admin-intern-page-buttons" class="flex items-center gap-1 flex-wrap justify-center"></div>
                </div>
            </div>

        </main>
    </div>

    <!-- ================= MODAL: ADD / EDIT JOB ================= -->
    <div id="modal-job-form" class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-slate-900/60 backdrop-blur-sm hidden">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-2xl 2xl:max-w-3xl w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 md:p-8 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <h3 class="text-sm sm:text-base 2xl:text-lg font-bold text-slate-800" id="modal-job-title">เพิ่มตำแหน่งงานใหม่</h3>
                <button type="button" onclick="closeJobModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>

            <form id="form-job-modal" onsubmit="saveJobSubmit(event)" class="space-y-4">
                <input type="hidden" id="edit-job-id" value="0">
                <input type="hidden" name="csrf_token" value="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">ชื่อบริษัท / สถานประกอบการ <span class="text-red-500">*</span></label>
                        <input type="text" id="edit-company-name" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ตำแหน่งงาน <span class="text-red-500">*</span></label>
                        <input type="text" id="edit-title" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ประเภทงาน <span class="text-red-500">*</span></label>
                        <select id="edit-job-type" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                            <option value="fulltime">งานประจำ (Full-time)</option>
                            <option value="internship">นักศึกษาฝึกงาน (Internship)</option>
                            <option value="parttime">พาร์ทไทม์ (Part-time)</option>
                            <option value="freelance">ฟรีแลนซ์/สัญญาจ้าง (Contract)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">สถานที่ทำงาน (จังหวัด / พื้นที่)</label>
                        <input type="text" id="edit-work-location" placeholder="เช่น เชียงราย, กทม." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">เงินเดือน / เบี้ยเลี้ยง</label>
                        <input type="text" id="edit-salary-display" placeholder="เช่น 25,000 - 35,000 บาท" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">จำนวนที่รับ (อัตรา)</label>
                        <input type="number" id="edit-positions" min="1" value="1" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">วันปิดรับสมัคร</label>
                        <input type="date" id="edit-deadline" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">สาขาวิชาที่เปิดรับ</label>
                        <input type="text" id="edit-target-majors" placeholder="เช่น วิทยาการคอมพิวเตอร์, เทคโนโลยีสารสนเทศ" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ชื่อผู้ติดต่อ / HR</label>
                        <input type="text" id="edit-contact-name" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">อีเมลติดต่อ</label>
                        <input type="email" id="edit-contact-email" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">เบอร์โทรศัพท์</label>
                        <input type="tel" id="edit-contact-phone" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ลิงก์สมัครงานภายนอก (URL)</label>
                        <input type="url" id="edit-apply-url" placeholder="https://..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">สถานะประกาศ</label>
                        <select id="edit-status" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                            <option value="approved">เผยแพร่ (Approved)</option>
                            <option value="pending">รอการตรวจสอบ (Pending)</option>
                            <option value="closed">ปิดรับสมัครแล้ว (Closed)</option>
                            <option value="rejected">ปฏิเสธ (Rejected)</option>
                        </select>
                    </div>

                    <div class="flex items-center pt-5">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" id="edit-is-remote" class="w-4 h-4 text-orange-600 rounded border-slate-300">
                            <span class="text-xs font-semibold text-slate-700">ทำงานจากที่บ้านได้ (Remote / WFH)</span>
                        </label>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">รายละเอียดงาน & หน้าที่ความรับผิดชอบ <span class="text-red-500">*</span></label>
                        <textarea id="edit-description" required rows="3" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">คุณสมบัติผู้สมัคร</label>
                        <textarea id="edit-qualifications" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">สวัสดิการ & สิทธิประโยชน์</label>
                        <textarea id="edit-benefits" rows="2" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeJobModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 text-xs font-semibold">ยกเลิก</button>
                    <button type="submit" id="btn-save-job" class="px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition-all flex items-center gap-1.5">
                        <i class="ph-bold ph-floppy-disk"></i>
                        <span>บันทึกข้อมูล</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: ADD / EDIT INTERNSHIP PLACE ================= -->
    <div id="modal-internship-form" class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-slate-900/60 backdrop-blur-sm hidden">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-2xl 2xl:max-w-3xl w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 md:p-8 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-orange-100 text-orange-600 flex items-center justify-center text-lg">
                        <i class="ph-bold ph-buildings"></i>
                    </span>
                    <h3 class="text-sm sm:text-base 2xl:text-lg font-bold text-slate-800" id="modal-internship-title">เพิ่มสถานประกอบการฝึกประสบการณ์</h3>
                </div>
                <button type="button" onclick="closeInternshipModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>

            <form id="form-internship-modal" onsubmit="saveInternshipSubmit(event)" class="space-y-4">
                <input type="hidden" id="intern-edit-id" value="0">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">ชื่อสถานประกอบการ / องค์กร <span class="text-red-500">*</span></label>
                        <input type="text" id="intern-company-name" required placeholder="เช่น บริษัท กานต์ นิธิ จำกัด, Agoda, KBTG" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ปีการศึกษา <span class="text-red-500">*</span></label>
                        <input type="number" id="intern-academic-year" required value="2567" min="2550" max="2600" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ภาคเรียน <span class="text-red-500">*</span></label>
                        <select id="intern-semester" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                            <option value="ภาคเรียนที่ 1">ภาคเรียนที่ 1</option>
                            <option value="ภาคเรียนที่ 2">ภาคเรียนที่ 2</option>
                            <option value="ภาคฤดูร้อน">ภาคฤดูร้อน</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ประเภทการฝึก <span class="text-red-500">*</span></label>
                        <select id="intern-internship-type" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                            <option value="internship">ฝึกงานทั่วไป (Internship)</option>
                            <option value="coop">สหกิจศึกษา (Co-operative Education)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">สาขาวิชา</label>
                        <input type="text" id="intern-major" placeholder="เช่น วิทยาการคอมพิวเตอร์, เทคโนโลยีสารสนเทศ" value="ทุกสาขาวิชา" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ประเภทธุรกิจ / อุตสาหกรรม</label>
                        <input type="text" id="intern-business-type" placeholder="เช่น ซอฟต์แวร์, ดิจิทัลมีเดีย, โทรคมนาคม" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">จังหวัด <span class="text-red-500">*</span></label>
                        <input type="text" id="intern-province" required value="เชียงราย" placeholder="เช่น เชียงราย, เชียงใหม่, กทม." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">ที่ตั้ง / สถานที่ปฏิบัติงาน</label>
                        <input type="text" id="intern-address" placeholder="เช่น 99/9 หมู่ 1 ต.ริมกก อ.เมือง จ.เชียงราย" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">จำนวนนักศึกษา (คน) <span class="text-red-500">*</span></label>
                        <input type="number" id="intern-student-count" min="1" value="1" required class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">สถานะบันทึกข้อตกลง (MOU)</label>
                        <select id="intern-has-mou" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                            <option value="0">ยังไม่มี MOU บันทึกข้อตกลง</option>
                            <option value="1">มีข้อตกลงความร่วมมือทางวิชาการ (MOU)</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">รายชื่อ / รหัสนักศึกษา (สำหรับบันทึกประวัติภายในคณะ)</label>
                        <textarea id="intern-student-names" rows="2" placeholder="เช่น 641463001 นายสมชาย ใจดี, 641463002 นางสาวสุดา มีสุข" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500"></textarea>
                        <p class="text-[10px] text-slate-400 mt-0.5">* ข้อมูลรายชื่อนักศึกษาจะแสดงเฉพาะในระบบผู้ดูแลเท่านั้น ตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)</p>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">ผู้ประสานงาน / พี่เลี้ยงสถานประกอบการ</label>
                        <input type="text" id="intern-contact-person" placeholder="ชื่อ-นามสกุล หรือ แผนก HR" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">เบอร์โทรศัพท์ติดต่อ</label>
                        <input type="text" id="intern-contact-phone" placeholder="053-xxx-xxx" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">อีเมลติดต่อ</label>
                        <input type="email" id="intern-contact-email" placeholder="hr@company.com" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">เว็บไซต์สถานประกอบการ</label>
                        <input type="url" id="intern-website" placeholder="https://..." class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">สถานะการแสดงผล</label>
                        <select id="intern-status" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500">
                            <option value="active">เปิดแสดงผล (Active)</option>
                            <option value="inactive">ปิดการแสดงผล (Inactive)</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">หมายเหตุ / ELO Notes</label>
                        <textarea id="intern-notes" rows="2" placeholder="เช่น การประเมินผลการเรียนรู้ตามผลลัพธ์การเรียนรู้ (Expected Learning Outcomes), ทักษะที่นักศึกษาได้รับ" class="w-full px-3 py-2 border border-slate-200 rounded-xl text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeInternshipModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 text-xs font-semibold">ยกเลิก</button>
                    <button type="submit" id="btn-save-internship" class="px-5 py-2 bg-orange-600 hover:bg-orange-700 text-white rounded-xl text-xs font-bold transition-all flex items-center gap-1.5 shadow-xs">
                        <i class="ph-bold ph-floppy-disk"></i>
                        <span>บันทึกข้อมูล</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ================= MODAL: EXCEL / CSV IMPORT ================= -->
    <div id="modal-internship-import" class="fixed inset-0 z-50 flex items-center justify-center p-3.5 sm:p-4 bg-slate-900/60 backdrop-blur-sm hidden">
        <div class="bg-white rounded-2xl sm:rounded-3xl max-w-2xl 2xl:max-w-3xl w-full max-h-[90vh] overflow-y-auto p-4 sm:p-6 md:p-8 shadow-2xl border border-slate-200">
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 mb-5">
                <div class="flex items-center gap-2">
                    <span class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center text-lg">
                        <i class="ph-bold ph-file-arrow-up"></i>
                    </span>
                    <div>
                        <h3 class="text-sm sm:text-base 2xl:text-lg font-bold text-slate-800">นำเข้าข้อมูลสถานประกอบการจากไฟล์ Excel / CSV</h3>
                        <p class="text-xs text-slate-400">ระบบรองรับไฟล์ .xlsx, .xls และ .csv โดยจับคู่หัวตารางอัตโนมัติ</p>
                    </div>
                </div>
                <button type="button" onclick="closeInternshipImportModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 flex items-center justify-center">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>

            <div class="space-y-4">
                <!-- Smart Settings & Default Year -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200 text-xs">
                    <div>
                        <label for="import-default-year" class="block font-semibold text-slate-700 mb-1">ปีการศึกษาเริ่มต้น (กรณีในไฟล์ไม่ระบุ)</label>
                        <select id="import-default-year" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs text-slate-700 font-medium">
                            <option value="2568">2568</option>
                            <option value="2567">2567</option>
                            <option value="2566">2566</option>
                            <option value="2565">2565</option>
                            <option value="2564" selected>2564</option>
                            <option value="2563">2563</option>
                            <option value="2562">2562</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">ระบบวิเคราะห์ข้อมูลอัตโนมัติ (AI-Smart Parser)</label>
                        <div class="inline-flex items-center gap-1.5 text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-lg font-medium border border-emerald-200/60 w-full">
                            <i class="ph-bold ph-magic-wand text-sm text-emerald-600 shrink-0"></i>
                            <span class="text-[11px] truncate">ตรวจจับหัวตาราง, แปลงเลขไทย & จังหวัดให้อัตโนมัติ</span>
                        </div>
                    </div>
                </div>

                <!-- Template download helper -->
                <div class="p-3.5 bg-slate-50 rounded-2xl border border-slate-200 flex items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-2 text-slate-600">
                        <i class="ph-bold ph-info text-orange-500 text-base"></i>
                        <span>ต้องการแม่แบบตารางสำหรับเตรียมข้อมูลหรือไม่?</span>
                    </div>
                    <button type="button" onclick="downloadInternshipTemplate()" class="px-3 py-1.5 bg-white border border-slate-200 hover:border-orange-400 text-slate-700 font-semibold rounded-lg text-xs transition-colors shrink-0 flex items-center gap-1 shadow-xs">
                        <i class="ph-bold ph-file-xls text-emerald-600"></i>
                        <span>ดาวน์โหลดแม่แบบ Excel (.xlsx)</span>
                    </button>
                </div>

                <!-- Dropzone -->
                <div id="internship-dropzone" onclick="document.getElementById('internship-excel-file-input').click()" class="border-2 border-dashed border-slate-300 hover:border-orange-500 rounded-2xl p-6 text-center cursor-pointer transition-all bg-slate-50/50 hover:bg-orange-50/30">
                    <input type="file" id="internship-excel-file-input" accept=".xlsx, .xls, .csv" onchange="handleExcelFileInput(event)" class="hidden">
                    <div class="w-12 h-12 mx-auto rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl mb-3">
                        <i class="ph-bold ph-file-xls"></i>
                    </div>
                    <div class="font-bold text-slate-700 text-sm mb-1">คลิกเพื่อเลือกไฟล์ หรือลากไฟล์มาวางที่นี่</div>
                    <div class="text-xs text-slate-400 mb-3">รองรับไฟล์ Excel (.xlsx, .xls) หรือ CSV (.csv) ขนาดไม่เกิน 10MB</div>
                    <div class="flex flex-col gap-1.5 text-[11px] font-medium text-slate-600 bg-white p-2.5 rounded-xl border border-slate-200 text-left">
                        <div class="flex items-center gap-1.5 font-bold text-slate-700">
                            <i class="ph-bold ph-check text-emerald-600"></i>
                            <span>รองรับทั้ง 2 รูปแบบตาราง:</span>
                        </div>
                        <div class="pl-5 text-slate-500 space-y-0.5">
                            <div>• <span class="font-bold text-slate-700">แบบตารางข้อมูลสถานประกอบการ (แนะนำ):</span> <code class="text-emerald-700">ชื่อสถานประกอบการ</code>, <code class="text-emerald-700">ปีการศึกษา</code>, <code class="text-emerald-700">สาขาวิชา</code>, <code class="text-emerald-700">จำนวน</code>, <code class="text-emerald-700">รายชื่อ</code>, <code class="text-emerald-700">สถานที่ฝึกงาน</code>, <code class="text-emerald-700">ผู้ติดต่อ</code></div>
                            <div>• <span class="font-bold text-slate-700">แบบตารางส่งตัวฝึกงานราชการ:</span> <code class="text-orange-600">ที่</code>, <code class="text-orange-600">วันที่</code>, <code class="text-orange-600">เรียน</code>, <code class="text-orange-600">รายชื่อนักศึกษา</code>, <code class="text-orange-600">จำนวน</code>, <code class="text-orange-600">สถานที่ฝึกงาน</code>, <code class="text-orange-600">ระยะเวลา</code>, <code class="text-orange-600">โปรแกรมวิชา</code></div>
                        </div>
                    </div>
                </div>

                <!-- Preview Area (Hidden until file selected) -->
                <div id="internship-import-preview-box" class="hidden space-y-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="font-bold text-slate-800 flex items-center gap-1.5">
                            <i class="ph-bold ph-check-circle text-emerald-600"></i>
                            <span id="internship-import-file-info">ตรวจพบข้อมูล</span>
                        </span>
                        <span id="internship-import-row-count" class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 font-bold text-[11px]">0 รายการ</span>
                    </div>

                    <div class="max-h-48 overflow-y-auto border border-slate-200 rounded-xl overflow-x-auto">
                        <table class="w-full text-left text-[11px] text-slate-600">
                            <thead class="bg-slate-100 sticky top-0 font-bold text-slate-700">
                                <tr>
                                    <th class="py-2 px-3">#</th>
                                    <th class="py-2 px-3">สถานประกอบการ</th>
                                    <th class="py-2 px-3">ปีการศึกษา</th>
                                    <th class="py-2 px-3">จังหวัด</th>
                                    <th class="py-2 px-3">สาขาวิชา/โปรแกรม</th>
                                    <th class="py-2 px-3 text-center">จำนวน</th>
                                    <th class="py-2 px-3">หมายเหตุ / หนังสือ</th>
                                </tr>
                            </thead>
                            <tbody id="internship-import-preview-tbody" class="divide-y divide-slate-100"></tbody>
                        </table>
                    </div>

                    <!-- Replace All Option -->
                    <div class="p-3 bg-amber-50/60 rounded-xl border border-amber-200 flex items-start gap-2.5">
                        <input type="checkbox" id="import-clear-existing" class="w-4 h-4 text-orange-600 rounded border-amber-300 mt-0.5">
                        <label for="import-clear-existing" class="text-xs text-amber-900 cursor-pointer">
                            <span class="font-bold">ล้างข้อมูลสถานประกอบการเดิมทั้งหมดก่อนนำเข้า (Replace All)</span>
                            <span class="block text-[11px] text-amber-700 mt-0.5">หากไม่เลือก ระบบจะนำเข้ารายการใหม่เพิ่มต่อท้ายข้อมูลเดิม</span>
                        </label>
                    </div>
                </div>

                <!-- Error Message -->
                <div id="internship-import-error" class="hidden p-3 bg-rose-50 text-rose-700 rounded-xl text-xs border border-rose-200 flex items-center gap-2">
                    <i class="ph-bold ph-warning-circle text-base text-rose-500"></i>
                    <span id="internship-import-error-text">เกิดข้อผิดพลาด</span>
                </div>

                <!-- Actions -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2">
                    <button type="button" onclick="closeInternshipImportModal()" class="px-4 py-2 border border-slate-200 rounded-xl text-slate-600 text-xs font-semibold">ยกเลิก</button>
                    <button type="button" id="btn-execute-import" onclick="executeInternshipImport()" disabled class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 disabled:opacity-50 disabled:cursor-not-allowed text-white rounded-xl text-xs font-bold transition-all flex items-center gap-2 shadow-xs">
                        <i class="ph-bold ph-cloud-arrow-up text-base"></i>
                        <span>ยืนยันการนำเข้าข้อมูล</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Script -->
    <script>
    let currentAdminPage = 1;
    let adminSearchTimer = null;
    let cachedJobs = [];

    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const initialTab = urlParams.get('tab');
        if (initialTab === 'internships' || initialTab === 'internship') {
            switchAdminMainTab('internships');
        } else if (initialTab === 'employers' || initialTab === 'employer') {
            switchAdminMainTab('employers');
        } else {
            fetchAdminJobs(1);
        }

        // Pre-fetch employer count for badge
        fetch('../../api/index.php?action=adminGetEmployerList&limit=1')
            .then(r => r.json())
            .then(json => {
                if (json.success && json.stats) {
                    const b = document.getElementById('tab-badge-employers-count');
                    if (b) b.textContent = json.stats.total_employers || 0;
                }
            }).catch(() => {});

        // Pre-fetch internship count for badge
        fetch('../../api/index.php?action=adminGetInternshipPlaces&limit=1')
            .then(r => r.json())
            .then(json => {
                if (json.success && json.stats) {
                    const b = document.getElementById('tab-badge-internships-count');
                    if (b) b.textContent = json.stats.total_records || 0;
                }
            }).catch(() => {});

        // Attach Dropzone Drag & Drop
        setupInternshipDropzone();
    });

    function debounceAdminSearch() {
        clearTimeout(adminSearchTimer);
        adminSearchTimer = setTimeout(() => fetchAdminJobs(1), 350);
    }

    function resetAdminFilters() {
        document.getElementById('admin-filter-search').value = '';
        document.getElementById('admin-filter-status').value = 'all';
        document.getElementById('admin-filter-type').value = '';
        fetchAdminJobs(1);
    }

    async function fetchAdminJobs(page = 1) {
        currentAdminPage = page;
        const tbody = document.getElementById('admin-jobs-tbody');
        tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-slate-400"><i class="ph-bold ph-spinner animate-spin text-lg"></i> กำลังโหลดข้อมูล...</td></tr>`;

        const search = document.getElementById('admin-filter-search').value.trim();
        const status = document.getElementById('admin-filter-status').value;
        const jobType = document.getElementById('admin-filter-type').value;

        const params = new URLSearchParams({
            action: 'adminGetJobList',
            page: page,
            limit: 20
        });

        if (search) params.append('search', search);
        if (status !== 'all') params.append('status', status);
        if (jobType) params.append('job_type', jobType);

        try {
            const res = await fetch(`../../api/index.php?${params.toString()}`);
            const json = await res.json();

            if (json.success && json.jobs) {
                cachedJobs = json.jobs;
                updateStatsOverview(json.jobs);

                if (json.jobs.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="7" class="text-center py-10 text-slate-400">ไม่พบข้อมูลประกาศงาน</td></tr>`;
                    document.getElementById('admin-page-info').textContent = 'แสดง 0 รายการ';
                    document.getElementById('admin-page-buttons').innerHTML = '';
                    return;
                }

                tbody.innerHTML = json.jobs.map(j => renderAdminRow(j)).join('');
                renderAdminPagination(json.pagination);
            }
        } catch (e) {
            console.error(e);
            tbody.innerHTML = `<tr><td colspan="7" class="text-center py-8 text-rose-500">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`;
        }
    }

    function updateStatsOverview(jobs) {
        // Can be fetched or counted
        const total = jobs.length;
        const approved = jobs.filter(j => j.status === 'approved').length;
        const pending = jobs.filter(j => j.status === 'pending').length;
        const closed = jobs.filter(j => j.status === 'closed').length;

        document.getElementById('admin-stat-total').textContent = total;
        document.getElementById('admin-stat-approved').textContent = approved;
        document.getElementById('admin-stat-pending').textContent = pending;
        document.getElementById('admin-stat-closed').textContent = closed;

        const tabBadgeJobs = document.getElementById('tab-badge-jobs-count');
        if (tabBadgeJobs) tabBadgeJobs.textContent = total;
    }

    function renderAdminRow(j) {
        const logo = j.company_logo || `https://ui-avatars.com/api/?name=${encodeURIComponent(j.company_name.substring(0, 4))}&background=ea580c&color=fff&size=128`;
        
        // Status Badge
        let statusBadge = '';
        if (j.status === 'approved') {
            statusBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">เปิดรับสมัคร</span>`;
        } else if (j.status === 'pending') {
            statusBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">รออนุมัติ</span>`;
        } else if (j.status === 'closed') {
            statusBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-600 border border-slate-200">ปิดรับแล้ว</span>`;
        } else {
            statusBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">ปฏิเสธ</span>`;
        }

        // Job type label
        let typeLabel = 'งานประจำ';
        if (j.job_type === 'internship') typeLabel = 'นักศึกษาฝึกงาน';
        if (j.job_type === 'parttime') typeLabel = 'พาร์ทไทม์';
        if (j.job_type === 'freelance') typeLabel = 'สัญญาจ้าง/ฟรีแลนซ์';

        return `
            <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5">
                    <div class="flex items-center gap-3">
                        <img src="${logo}" class="w-10 h-10 2xl:w-12 2xl:h-12 rounded-xl object-cover border border-slate-200 shrink-0">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 text-xs sm:text-sm 2xl:text-base truncate max-w-xs 2xl:max-w-sm">${escapeHtml(j.company_name)}</div>
                            <div class="text-[11px] 2xl:text-xs text-slate-400 truncate max-w-xs 2xl:max-w-sm">${escapeHtml(j.contact_email || j.contact_phone || '-')}</div>
                        </div>
                    </div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5">
                    <div class="font-semibold text-slate-800 text-xs sm:text-sm 2xl:text-base">${escapeHtml(j.title)}</div>
                    <div class="flex items-center gap-1.5 mt-0.5">
                        <span class="text-[10px] 2xl:text-xs px-2 py-0.5 rounded bg-slate-100 text-slate-600 font-medium">${typeLabel}</span>
                        ${j.is_remote == 1 ? '<span class="text-[10px] 2xl:text-xs px-1.5 py-0.5 rounded bg-purple-50 text-purple-600 font-medium">WFH</span>' : ''}
                    </div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5">
                    <div class="text-slate-700 font-medium text-xs 2xl:text-sm">${escapeHtml(j.work_location || 'ไม่ระบุ')}</div>
                    <div class="text-[11px] 2xl:text-xs text-emerald-600 font-semibold">${escapeHtml(j.salary_display || 'ตามตกลง')}</div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-slate-500 whitespace-nowrap text-xs 2xl:text-sm">
                    ${j.application_deadline ? escapeHtml(j.application_deadline) : '<span class="text-slate-400">เปิดรับเรื่อยๆ</span>'}
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center font-bold text-slate-600 text-xs 2xl:text-sm">
                    ${Number(j.views_count || 0).toLocaleString()}
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center gap-1">
                        ${statusBadge}
                        <button type="button" onclick="quickToggleStatus(${j.id}, '${j.status}')" class="p-1 rounded-md text-slate-400 hover:text-slate-700" title="เปลี่ยนสถานะ">
                            <i class="ph-bold ph-pencil-simple text-xs 2xl:text-sm"></i>
                        </button>
                    </div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-right whitespace-nowrap">
                    <div class="flex items-center justify-end gap-1.5">
                        <button type="button" onclick="editJob(${j.id})" class="p-2 2xl:p-2.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors" title="แก้ไข">
                            <i class="ph-bold ph-note-pencil text-sm 2xl:text-base"></i>
                        </button>
                        <button type="button" onclick="deleteJob(${j.id})" class="p-2 2xl:p-2.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors" title="ลบ">
                            <i class="ph-bold ph-trash text-sm 2xl:text-base"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    function renderAdminPagination(pag) {
        document.getElementById('admin-page-info').textContent = `แสดงหน้า ${pag.page} จากทั้งหมด ${pag.total_pages} หน้า (รวม ${pag.total} รายการ)`;
        const container = document.getElementById('admin-page-buttons');
        container.innerHTML = '';
        if (pag.total_pages <= 1) return;

        let html = '';
        if (pag.page > 1) {
            html += `<button type="button" onclick="fetchAdminJobs(${pag.page - 1})" class="px-2.5 py-1 border rounded text-xs">&laquo;</button>`;
        }
        for (let p = 1; p <= pag.total_pages; p++) {
            if (p === pag.page) {
                html += `<span class="px-2.5 py-1 bg-orange-600 text-white rounded text-xs font-bold">${p}</span>`;
            } else if (p === 1 || p === pag.total_pages || Math.abs(p - pag.page) <= 1) {
                html += `<button type="button" onclick="fetchAdminJobs(${p})" class="px-2.5 py-1 border rounded text-xs">${p}</button>`;
            }
        }
        if (pag.page < pag.total_pages) {
            html += `<button type="button" onclick="fetchAdminJobs(${pag.page + 1})" class="px-2.5 py-1 border rounded text-xs">&raquo;</button>`;
        }
        container.innerHTML = html;
    }

    function openJobModal() {
        document.getElementById('form-job-modal').reset();
        document.getElementById('edit-job-id').value = 0;
        document.getElementById('modal-job-title').textContent = 'เพิ่มตำแหน่งงานใหม่';
        document.getElementById('modal-job-form').classList.remove('hidden');
    }

    function closeJobModal() {
        document.getElementById('modal-job-form').classList.add('hidden');
    }

    function editJob(id) {
        const j = cachedJobs.find(item => item.id == id);
        if (!j) return;

        document.getElementById('edit-job-id').value = j.id;
        document.getElementById('modal-job-title').textContent = 'แก้ไขประกาศงาน: ' + j.title;
        document.getElementById('edit-company-name').value = j.company_name || '';
        document.getElementById('edit-title').value = j.title || '';
        document.getElementById('edit-job-type').value = j.job_type || 'fulltime';
        document.getElementById('edit-work-location').value = j.work_location || '';
        document.getElementById('edit-salary-display').value = j.salary_display || '';
        document.getElementById('edit-positions').value = j.positions_available || 1;
        document.getElementById('edit-deadline').value = j.application_deadline || '';
        document.getElementById('edit-target-majors').value = j.target_majors || '';
        document.getElementById('edit-contact-name').value = j.contact_name || '';
        document.getElementById('edit-contact-email').value = j.contact_email || '';
        document.getElementById('edit-contact-phone').value = j.contact_phone || '';
        document.getElementById('edit-apply-url').value = j.apply_url || '';
        document.getElementById('edit-status').value = j.status || 'approved';
        document.getElementById('edit-is-remote').checked = (j.is_remote == 1);
        document.getElementById('edit-description').value = j.description || '';
        document.getElementById('edit-qualifications').value = j.qualifications || '';
        document.getElementById('edit-benefits').value = j.benefits || '';

        document.getElementById('modal-job-form').classList.remove('hidden');
    }

    async function saveJobSubmit(e) {
        e.preventDefault();
        const id = document.getElementById('edit-job-id').value;
        const btn = document.getElementById('btn-save-job');
        btn.disabled = true;

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const fd = new FormData();
        fd.append('action', 'adminSaveJob');
        fd.append('csrf_token', csrfToken);
        fd.append('id', id);
        fd.append('company_name', document.getElementById('edit-company-name').value.trim());
        fd.append('title', document.getElementById('edit-title').value.trim());
        fd.append('job_type', document.getElementById('edit-job-type').value);
        fd.append('work_location', document.getElementById('edit-work-location').value.trim());
        fd.append('salary_display', document.getElementById('edit-salary-display').value.trim());
        fd.append('positions_available', document.getElementById('edit-positions').value);
        fd.append('application_deadline', document.getElementById('edit-deadline').value);
        fd.append('target_majors', document.getElementById('edit-target-majors').value.trim());
        fd.append('contact_name', document.getElementById('edit-contact-name').value.trim());
        fd.append('contact_email', document.getElementById('edit-contact-email').value.trim());
        fd.append('contact_phone', document.getElementById('edit-contact-phone').value.trim());
        fd.append('apply_url', document.getElementById('edit-apply-url').value.trim());
        fd.append('status', document.getElementById('edit-status').value);
        fd.append('is_remote', document.getElementById('edit-is-remote').checked ? 1 : 0);
        fd.append('description', document.getElementById('edit-description').value.trim());
        fd.append('qualifications', document.getElementById('edit-qualifications').value.trim());
        fd.append('benefits', document.getElementById('edit-benefits').value.trim());

        try {
            const res = await fetch('../../api/index.php?action=adminSaveJob', {
                method: 'POST',
                body: fd
            });
            const json = await res.json();
            if (json.success) {
                closeJobModal();
                Swal.fire({ icon: 'success', title: 'สำเร็จ', text: json.message, timer: 1500, showConfirmButton: false });
                fetchAdminJobs(currentAdminPage);
            } else {
                Swal.fire('ข้อผิดพลาด', json.message, 'error');
            }
        } catch (err) {
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถบันทึกข้อมูลได้', 'error');
        } finally {
            btn.disabled = false;
        }
    }

    async function quickToggleStatus(id, currentStatus) {
        const { value: newStatus } = await Swal.fire({
            title: 'เปลี่ยนสถานะประกาศงาน',
            input: 'select',
            inputOptions: {
                'approved': 'เผยแพร่ / กำลังรับสมัคร (Approved)',
                'pending': 'รออนุมัติ (Pending)',
                'closed': 'ปิดรับสมัครแล้ว (Closed)',
                'rejected': 'ปฏิเสธ (Rejected)'
            },
            inputValue: currentStatus,
            showCancelButton: true,
            confirmButtonText: 'บันทึก',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-2xl' }
        });

        if (newStatus && newStatus !== currentStatus) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'adminToggleJobStatus');
            fd.append('csrf_token', csrfToken);
            fd.append('id', id);
            fd.append('status', newStatus);

            try {
                const res = await fetch('../../api/index.php?action=adminToggleJobStatus', {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (json.success) {
                    Swal.fire({ icon: 'success', title: 'สำเร็จ', text: json.message, timer: 1200, showConfirmButton: false });
                    fetchAdminJobs(currentAdminPage);
                } else {
                    Swal.fire('ข้อผิดพลาด', json.message, 'error');
                }
            } catch (e) {
                Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเปลี่ยนสถานะ', 'error');
            }
        }
    }

    async function deleteJob(id) {
        const confirm = await Swal.fire({
            title: 'ยืนยันการลบประกาศงาน?',
            text: 'ข้อมูลประกาศงานนี้จะถูกลบออกจากระบบอย่างถาวร',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'ใช่, ลบเลย',
            cancelButtonText: 'ยกเลิก',
            customClass: { popup: 'rounded-2xl' }
        });

        if (confirm.isConfirmed) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'adminDeleteJob');
            fd.append('csrf_token', csrfToken);
            fd.append('id', id);

            try {
                const res = await fetch('../../api/index.php?action=adminDeleteJob', {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (json.success) {
                    Swal.fire({ icon: 'success', title: 'ลบสำเร็จ', text: json.message, timer: 1200, showConfirmButton: false });
                    fetchAdminJobs(currentAdminPage);
                } else {
                    Swal.fire('ข้อผิดพลาด', json.message, 'error');
                }
            } catch (e) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถลบข้อมูลได้', 'error');
            }
        }
    }

    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // ================= ADMIN EMPLOYER MANAGEMENT =================
    let currentAdminEmpPage = 1;
    let adminEmpSearchTimer = null;
    let cachedEmployers = [];

    function switchAdminMainTab(tab) {
        const btnJobs = document.getElementById('tab-btn-jobs');
        const btnEmp = document.getElementById('tab-btn-employers');
        const btnIntern = document.getElementById('tab-btn-internships');
        const paneJobs = document.getElementById('pane-admin-jobs');
        const paneEmp = document.getElementById('pane-admin-employers');
        const paneIntern = document.getElementById('pane-admin-internships');

        const activeCls = "px-4 py-2 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center gap-2 bg-white text-orange-600 shadow-xs cursor-pointer whitespace-nowrap";
        const inactiveCls = "px-4 py-2 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center gap-2 text-slate-600 hover:text-slate-900 cursor-pointer whitespace-nowrap";

        if (btnJobs) btnJobs.className = inactiveCls;
        if (btnEmp) btnEmp.className = inactiveCls;
        if (btnIntern) btnIntern.className = inactiveCls;

        if (paneJobs) paneJobs.classList.add('hidden');
        if (paneEmp) paneEmp.classList.add('hidden');
        if (paneIntern) paneIntern.classList.add('hidden');

        if (tab === 'jobs') {
            if (btnJobs) btnJobs.className = activeCls;
            if (paneJobs) paneJobs.classList.remove('hidden');
            fetchAdminJobs(currentAdminPage);
        } else if (tab === 'employers') {
            if (btnEmp) btnEmp.className = activeCls;
            if (paneEmp) paneEmp.classList.remove('hidden');
            fetchAdminEmployers(1);
        } else if (tab === 'internships') {
            if (btnIntern) btnIntern.className = activeCls;
            if (paneIntern) paneIntern.classList.remove('hidden');
            fetchAdminInternships(1);
        }

        try {
            history.replaceState(null, '', '?tab=' + tab);
        } catch (e) {}
    }

    function debounceAdminEmpSearch() {
        clearTimeout(adminEmpSearchTimer);
        adminEmpSearchTimer = setTimeout(() => fetchAdminEmployers(1), 350);
    }

    function resetAdminEmpFilters() {
        document.getElementById('admin-filter-emp-search').value = '';
        document.getElementById('admin-filter-emp-status').value = 'all';
        fetchAdminEmployers(1);
    }

    async function fetchAdminEmployers(page = 1) {
        currentAdminEmpPage = page;
        const tbody = document.getElementById('admin-employers-tbody');
        tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-slate-400"><i class="ph-bold ph-spinner animate-spin text-lg"></i> กำลังโหลดข้อมูลสถานประกอบการ...</td></tr>`;

        const search = document.getElementById('admin-filter-emp-search').value.trim();
        const status = document.getElementById('admin-filter-emp-status').value;

        const params = new URLSearchParams({
            action: 'adminGetEmployerList',
            page: page,
            limit: 20
        });

        if (search) params.append('search', search);
        if (status !== 'all') params.append('status', status);

        try {
            const res = await fetch(`../../api/index.php?${params.toString()}`);
            const json = await res.json();

            if (json.success && Array.isArray(json.employers)) {
                cachedEmployers = json.employers;

                // Update Stats
                if (json.stats) {
                    const totalEl = document.getElementById('admin-emp-stat-total');
                    const activeEl = document.getElementById('admin-emp-stat-active');
                    const suspEl = document.getElementById('admin-emp-stat-suspended');
                    const tabBadge = document.getElementById('tab-badge-employers-count');
                    if (totalEl) totalEl.textContent = json.stats.total_employers || 0;
                    if (activeEl) activeEl.textContent = json.stats.active_employers || 0;
                    if (suspEl) suspEl.textContent = json.stats.suspended_employers || 0;
                    if (tabBadge) tabBadge.textContent = json.stats.total_employers || 0;
                }

                if (json.employers.length === 0) {
                    tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-slate-400">ไม่พบข้อมูลสถานประกอบการที่ค้นหา</td></tr>`;
                    document.getElementById('admin-emp-page-info').textContent = 'แสดง 0 จาก 0 รายการ';
                    document.getElementById('admin-emp-page-buttons').innerHTML = '';
                    return;
                }

                tbody.innerHTML = json.employers.map(e => renderAdminEmployerRow(e)).join('');
                renderAdminEmpPagination(json.pagination);
            } else {
                tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${escapeHtml(json.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล')}</td></tr>`;
            }
        } catch (err) {
            console.error(err);
            tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้</td></tr>`;
        }
    }

    function renderAdminEmployerRow(e) {
        const logo = e.company_logo || `https://ui-avatars.com/api/?name=${encodeURIComponent((e.company_name || '').substring(0, 4))}&background=f15927&color=fff&size=64`;
        
        let statusBadge = '';
        if (e.status === 'active') {
            statusBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>ใช้งานปกติ</span>`;
        } else {
            statusBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200 flex items-center justify-center gap-1"><span class="w-1.5 h-1.5 rounded-full bg-rose-500"></span>ระงับการใช้งาน</span>`;
        }

        const jobsCountBadge = (parseInt(e.jobs_count) > 0)
            ? `<span class="px-2.5 py-1 rounded-full text-xs font-bold bg-orange-100 text-orange-700 border border-orange-200">${e.jobs_count} ตำแหน่ง</span>`
            : `<span class="px-2.5 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-500">ยังไม่ลงประกาศ</span>`;

        return `
            <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5">
                    <div class="flex items-center gap-3">
                        <img src="${escapeHtml(logo)}" alt="" class="w-10 h-10 2xl:w-12 2xl:h-12 rounded-xl object-cover border border-slate-200 shrink-0 bg-white" onerror="this.src='https://ui-avatars.com/api/?name=C&background=f15927&color=fff'">
                        <div class="min-w-0">
                            <div class="font-bold text-slate-800 text-xs sm:text-sm 2xl:text-base truncate max-w-xs 2xl:max-w-sm">${escapeHtml(e.company_name)}</div>
                            <div class="text-[11px] 2xl:text-xs text-slate-400 flex items-center gap-1.5">
                                <span>${escapeHtml(e.business_type || 'ทั่วไป')}</span>
                                ${e.website ? `<a href="${escapeHtml(e.website)}" target="_blank" rel="noopener noreferrer" class="text-orange-500 hover:underline flex items-center gap-0.5"><i class="ph-bold ph-arrow-square-out"></i>เว็บ</a>` : ''}
                            </div>
                        </div>
                    </div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5">
                    <div class="font-semibold text-slate-700 text-xs sm:text-sm 2xl:text-base">${escapeHtml(e.contact_name)}</div>
                    <div class="text-[11px] 2xl:text-xs text-slate-400">${escapeHtml(e.contact_position || '-')}</div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5">
                    <div class="text-slate-700 font-mono text-[11px] 2xl:text-xs"><i class="ph-bold ph-phone text-slate-400 mr-1"></i>${escapeHtml(e.phone || '-')}</div>
                    <div class="text-slate-500 text-[11px] 2xl:text-xs truncate max-w-[180px] 2xl:max-w-[220px]"><i class="ph-bold ph-envelope text-slate-400 mr-1"></i>${escapeHtml(e.email || '-')}</div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-slate-600 text-xs 2xl:text-sm whitespace-nowrap">
                    <i class="ph-bold ph-map-pin text-orange-500 mr-0.5"></i> ${escapeHtml(e.province || 'ไม่ระบุ')}
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center whitespace-nowrap">
                    ${jobsCountBadge}
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center text-slate-500 text-[11px] 2xl:text-xs whitespace-nowrap">
                    ${escapeHtml(e.created_at ? e.created_at.substring(0, 10) : '-')}
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-center whitespace-nowrap">
                    <div class="inline-flex items-center gap-1">
                        ${statusBadge}
                        <button type="button" onclick="quickToggleEmployerStatus(${e.id}, '${e.status}')" class="p-1 rounded-md text-slate-400 hover:text-slate-700" title="เปลี่ยนสถานะ">
                            <i class="ph-bold ph-pencil-simple text-xs 2xl:text-sm"></i>
                        </button>
                    </div>
                </td>
                <td class="py-3.5 px-4 2xl:py-4 2xl:px-5 text-right whitespace-nowrap">
                    <div class="flex items-center justify-end gap-1.5">
                        <button type="button" onclick="viewEmployerDetail(${e.id})" class="p-1.5 2xl:p-2 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors" title="ดูรายละเอียดเต็ม">
                            <i class="ph-bold ph-eye text-sm 2xl:text-base"></i>
                        </button>
                        <button type="button" onclick="adminDeleteEmployer(${e.id}, '${escapeHtml(e.company_name)}')" class="p-1.5 2xl:p-2 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors" title="ลบสถานประกอบการ">
                            <i class="ph-bold ph-trash text-sm 2xl:text-base"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    function renderAdminEmpPagination(p) {
        if (!p) return;
        const info = document.getElementById('admin-emp-page-info');
        const btns = document.getElementById('admin-emp-page-buttons');

        const start = ((p.page - 1) * p.limit) + 1;
        const end = Math.min(p.page * p.limit, p.total_items);
        info.textContent = `แสดง ${p.total_items > 0 ? start : 0} ถึง ${end} จากทั้งหมด ${p.total_items} สถานประกอบการ`;

        let html = '';
        if (p.page > 1) {
            html += `<button type="button" onclick="fetchAdminEmployers(${p.page - 1})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="ph-bold ph-caret-left"></i></button>`;
        }
        for (let i = 1; i <= p.total_pages; i++) {
            if (i === 1 || i === p.total_pages || (i >= p.page - 1 && i <= p.page + 1)) {
                const active = (i === p.page) ? 'bg-orange-600 text-white font-bold' : 'border border-slate-200 text-slate-600 hover:bg-slate-50';
                html += `<button type="button" onclick="fetchAdminEmployers(${i})" class="px-3 py-1 rounded-lg text-xs ${active}">${i}</button>`;
            } else if (i === p.page - 2 || i === p.page + 2) {
                html += `<span class="px-1 text-slate-400">...</span>`;
            }
        }
        if (p.page < p.total_pages) {
            html += `<button type="button" onclick="fetchAdminEmployers(${p.page + 1})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="ph-bold ph-caret-right"></i></button>`;
        }
        btns.innerHTML = html;
    }

    async function quickToggleEmployerStatus(id, currentStatus) {
        const nextStatus = (currentStatus === 'active') ? 'suspended' : 'active';
        const nextText = (nextStatus === 'active') ? 'เปิดใช้งานปกติ' : 'ระงับการใช้งาน';

        const confirm = await Swal.fire({
            title: 'เปลี่ยนสถานะสถานประกอบการ?',
            text: `ท่านต้องการเปลี่ยนสถานะเป็น "${nextText}" ใช่หรือไม่`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#f15927'
        });

        if (confirm.isConfirmed) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'adminToggleEmployerStatus');
            fd.append('csrf_token', csrfToken);
            fd.append('id', id);
            fd.append('status', nextStatus);

            try {
                const res = await fetch('../../api/index.php?action=adminToggleEmployerStatus', {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (json.success) {
                    Swal.fire({ icon: 'success', title: 'สำเร็จ', text: json.message, timer: 1200, showConfirmButton: false });
                    fetchAdminEmployers(currentAdminEmpPage);
                } else {
                    Swal.fire('ข้อผิดพลาด', json.message, 'error');
                }
            } catch (e) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเปลี่ยนสถานะได้', 'error');
            }
        }
    }

    async function adminDeleteEmployer(id, companyName) {
        const confirm = await Swal.fire({
            title: 'ยืนยันการลบสถานประกอบการ?',
            html: `ท่านต้องการลบ <strong>${escapeHtml(companyName)}</strong> ใช่หรือไม่<br><span class="text-xs text-rose-500">บัญชีนี้จะไม่สามารถเข้าสู่ระบบได้อีก</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'ใช่, ลบเลย',
            cancelButtonText: 'ยกเลิก'
        });

        if (confirm.isConfirmed) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'adminDeleteEmployer');
            fd.append('csrf_token', csrfToken);
            fd.append('id', id);

            try {
                const res = await fetch('../../api/index.php?action=adminDeleteEmployer', {
                    method: 'POST',
                    body: fd
                });
                const json = await res.json();
                if (json.success) {
                    Swal.fire({ icon: 'success', title: 'ลบสำเร็จ', text: json.message, timer: 1200, showConfirmButton: false });
                    fetchAdminEmployers(currentAdminEmpPage);
                } else {
                    Swal.fire('ข้อผิดพลาด', json.message, 'error');
                }
            } catch (e) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถลบข้อมูลได้', 'error');
            }
        }
    }

    function viewEmployerDetail(id) {
        const emp = cachedEmployers.find(e => parseInt(e.id) === parseInt(id));
        if (!emp) return;

        Swal.fire({
            title: `<div class="text-left text-base font-bold text-slate-800 flex items-center gap-2"><i class="ph-bold ph-buildings text-orange-600"></i> ${escapeHtml(emp.company_name)}</div>`,
            html: `
                <div class="text-left text-xs space-y-2.5 pt-2">
                    <div class="p-3 bg-slate-50 rounded-xl space-y-1">
                        <div><strong>ประเภทธุรกิจ:</strong> ${escapeHtml(emp.business_type || 'ไม่ระบุ')}</div>
                        <div><strong>จังหวัด:</strong> ${escapeHtml(emp.province || 'ไม่ระบุ')}</div>
                        <div><strong>ที่อยู่:</strong> ${escapeHtml(emp.address || '-')}</div>
                        <div><strong>เว็บไซต์:</strong> ${emp.website ? `<a href="${escapeHtml(emp.website)}" target="_blank" rel="noopener noreferrer" class="text-blue-600 underline">${escapeHtml(emp.website)}</a>` : '-'}</div>
                    </div>
                    <div class="p-3 bg-orange-50/50 rounded-xl space-y-1 border border-orange-100">
                        <div><strong>ผู้ประสานงาน / HR:</strong> ${escapeHtml(emp.contact_name)} ${emp.contact_position ? `(${escapeHtml(emp.contact_position)})` : ''}</div>
                        <div><strong>เบอร์โทรศัพท์:</strong> <a href="tel:${escapeHtml(emp.phone)}" class="text-orange-600 font-mono font-bold">${escapeHtml(emp.phone)}</a></div>
                        <div><strong>อีเมล:</strong> <a href="mailto:${escapeHtml(emp.email)}" class="text-blue-600 underline">${escapeHtml(emp.email)}</a></div>
                    </div>
                    <div class="text-[11px] text-slate-400 flex items-center justify-between pt-1">
                        <span>วันที่สมัคร: ${escapeHtml(emp.created_at || '-')}</span>
                        <span>จำนวนงานที่ลง: <strong>${emp.jobs_count || 0}</strong> ตำแหน่ง</span>
                    </div>
                </div>
            `,
            showCloseButton: true,
            confirmButtonText: 'ปิดหน้าต่าง',
            confirmButtonColor: '#f15927',
            customClass: { popup: 'rounded-2xl max-w-lg' }
        });
    }

    // ================= ADMIN INTERNSHIP PLACES MANAGEMENT =================
    let currentAdminInternPage = 1;
    let adminInternSearchTimer = null;
    let cachedInternships = [];
    let parsedExcelRows = [];

    function debounceAdminInternSearch() {
        clearTimeout(adminInternSearchTimer);
        adminInternSearchTimer = setTimeout(() => fetchAdminInternships(1), 350);
    }

    function resetAdminInternFilters() {
        document.getElementById('admin-filter-intern-search').value = '';
        document.getElementById('admin-filter-intern-year').value = '';
        document.getElementById('admin-filter-intern-type').value = '';
        document.getElementById('admin-filter-intern-mou').value = '';
        fetchAdminInternships(1);
    }

    async function fetchAdminInternships(page = 1) {
        currentAdminInternPage = page;
        const tbody = document.getElementById('admin-internships-tbody');
        const cardContainer = document.getElementById('admin-internships-cards');

        if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-slate-400"><i class="ph-bold ph-spinner animate-spin text-lg"></i> กำลังโหลดข้อมูลสถานประกอบการ...</td></tr>`;
        if (cardContainer) cardContainer.innerHTML = `<div class="col-span-full text-center py-10 text-slate-400 bg-white rounded-2xl border border-slate-100 p-6 flex items-center justify-center gap-2"><i class="ph-bold ph-spinner animate-spin text-lg text-orange-600"></i> กำลังโหลดข้อมูลสถานประกอบการ...</div>`;

        const search = document.getElementById('admin-filter-intern-search').value.trim();
        const year = document.getElementById('admin-filter-intern-year').value;
        const type = document.getElementById('admin-filter-intern-type').value;
        const mou = document.getElementById('admin-filter-intern-mou').value;

        const params = new URLSearchParams({
            action: 'adminGetInternshipPlaces',
            page: page,
            limit: 20
        });

        if (search) params.append('search', search);
        if (year) params.append('academic_year', year);
        if (type) params.append('internship_type', type);
        if (mou !== '') params.append('has_mou', mou);

        try {
            const res = await fetch(`../../api/index.php?${params.toString()}`);
            let json;
            const text = await res.text();
            try {
                json = JSON.parse(text);
            } catch (parseErr) {
                console.error("Non-JSON API response:", text);
                const parseErrMsg = `การตอบกลับจากเซิร์ฟเวอร์ไม่ถูกต้อง (${res.status}): ${escapeHtml(text.substring(0, 150).replace(/<[^>]+>/g, ''))}`;
                if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${parseErrMsg}</td></tr>`;
                if (cardContainer) cardContainer.innerHTML = `<div class="col-span-full text-center py-8 text-rose-500 bg-white rounded-2xl border border-rose-200 p-6">${parseErrMsg}</div>`;
                return;
            }

            if (json.table_missing) {
                const missingHtml = `
                    <div class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-amber-100 text-amber-600 mb-3 text-2xl"><i class="ph-bold ph-database"></i></div>
                    <div class="text-slate-800 font-bold mb-1">ยังไม่พบตาราง internship_places ในฐานข้อมูล</div>
                    <div class="text-slate-500 text-xs mb-4">กรุณานำเข้าไฟล์ฐานข้อมูล database/alumni_module_setup.sql หรือติดต่อผู้ดูแลระบบ</div>
                `;
                if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 bg-amber-50/50">${missingHtml}</td></tr>`;
                if (cardContainer) cardContainer.innerHTML = `<div class="col-span-full text-center py-10 bg-amber-50/50 rounded-2xl border border-amber-200 p-6 text-slate-700">${missingHtml}</div>`;
                return;
            }

            if (json.success && Array.isArray(json.data)) {
                cachedInternships = json.data;

                // Update Stats
                if (json.stats) {
                    const compEl = document.getElementById('admin-intern-stat-companies');
                    const studEl = document.getElementById('admin-intern-stat-students');
                    const mouEl = document.getElementById('admin-intern-stat-mou');
                    const totEl = document.getElementById('admin-intern-stat-total');
                    const tabBadge = document.getElementById('tab-badge-internships-count');

                    if (compEl) compEl.textContent = Number(json.stats.total_companies || 0).toLocaleString();
                    if (studEl) studEl.textContent = Number(json.stats.total_students || 0).toLocaleString();
                    if (mouEl) mouEl.textContent = Number(json.stats.total_mou || 0).toLocaleString();
                    if (totEl) totEl.textContent = Number(json.stats.total_records || 0).toLocaleString();
                    if (tabBadge) tabBadge.textContent = json.stats.total_records || 0;
                }

                // Update Years Dropdown if not yet filled
                if (Array.isArray(json.years)) {
                    const yearSelect = document.getElementById('admin-filter-intern-year');
                    const currentVal = yearSelect.value;
                    const defaultOption = `<option value="">ทุกปีการศึกษา</option>`;
                    const options = json.years.map(y => `<option value="${y}" ${String(y) === String(currentVal) ? 'selected' : ''}>ปีการศึกษา ${y}</option>`).join('');
                    yearSelect.innerHTML = defaultOption + options;
                }

                if (json.data.length === 0) {
                    if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-10 text-slate-400">ไม่พบข้อมูลสถานประกอบการที่ตรงกับเงื่อนไข</td></tr>`;
                    if (cardContainer) cardContainer.innerHTML = `<div class="col-span-full text-center py-12 text-slate-400 bg-white rounded-2xl border border-slate-100 p-6">ไม่พบข้อมูลสถานประกอบการที่ตรงกับเงื่อนไข</div>`;
                    document.getElementById('admin-intern-page-info').textContent = 'แสดง 0 จาก 0 รายการ';
                    document.getElementById('admin-intern-page-buttons').innerHTML = '';
                    return;
                }

                if (tbody) tbody.innerHTML = json.data.map(item => renderAdminInternshipRow(item)).join('');
                if (cardContainer) cardContainer.innerHTML = json.data.map(item => renderAdminInternshipCard(item)).join('');
                renderAdminInternPagination(json.pagination);
            } else {
                const errMsg = escapeHtml(json.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล');
                if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${errMsg}</td></tr>`;
                if (cardContainer) cardContainer.innerHTML = `<div class="col-span-full text-center py-8 text-rose-500 bg-white rounded-2xl border border-rose-200 p-6">${errMsg}</div>`;
            }
        } catch (err) {
            console.error(err);
            const netErr = `ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ (${escapeHtml(err.message || 'Network Error')})`;
            if (tbody) tbody.innerHTML = `<tr><td colspan="8" class="text-center py-8 text-rose-500">${netErr}</td></tr>`;
            if (cardContainer) cardContainer.innerHTML = `<div class="col-span-full text-center py-8 text-rose-500 bg-white rounded-2xl border border-rose-200 p-6">${netErr}</div>`;
        }
    }

    function renderAdminInternshipRow(item) {
        const typeBadge = (item.internship_type === 'coop')
            ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">สหกิจศึกษา (Co-op)</span>`
            : `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">ฝึกงานทั่วไป</span>`;

        const mouBadge = (parseInt(item.has_mou) === 1)
            ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 text-blue-700 border border-blue-200"><i class="ph-bold ph-check text-xs"></i>มี MOU</span>`
            : `<span class="inline-flex items-center px-2 py-0.5 rounded text-[10px] text-slate-400 bg-slate-100">ไม่มี</span>`;

        const hasStudents = item.student_names && item.student_names.trim().length > 0;
        const studentDetailBtn = hasStudents
            ? `<button type="button" onclick="viewStudentNames(${item.id})" class="mt-1 text-[10px] text-orange-600 hover:text-orange-700 font-semibold underline block flex items-center gap-0.5"><i class="ph-bold ph-identification-badge"></i>ดูรายชื่อ นศ.</button>`
            : '';

        return `
            <tr class="hover:bg-slate-50/80 transition-colors">
                <td class="py-3.5 px-4">
                    <div class="font-bold text-slate-800 text-xs sm:text-sm">${escapeHtml(item.company_name)}</div>
                    <div class="text-[11px] text-slate-400 flex items-center gap-1.5 mt-0.5">
                        <span>${escapeHtml(item.business_type || 'ไม่ระบุประเภท')}</span>
                        ${item.website ? `<a href="${escapeHtml(item.website)}" target="_blank" rel="noopener noreferrer" class="text-orange-500 hover:underline flex items-center gap-0.5"><i class="ph-bold ph-arrow-square-out"></i>เว็บ</a>` : ''}
                    </div>
                </td>
                <td class="py-3.5 px-4 text-center">
                    <div class="font-bold text-slate-700">${escapeHtml(item.academic_year || '-')}</div>
                    <div class="text-[10px] text-slate-400">${escapeHtml(item.semester || '')}</div>
                </td>
                <td class="py-3.5 px-4">
                    <div>${typeBadge}</div>
                    <div class="text-[11px] text-slate-600 font-medium mt-1">${escapeHtml(item.major || 'ทุกสาขาวิชา')}</div>
                </td>
                <td class="py-3.5 px-4 text-center">
                    <span class="inline-block px-2.5 py-1 rounded-lg bg-emerald-50 text-emerald-700 font-black text-xs border border-emerald-200">
                        ${Number(item.student_count || 1)} คน
                    </span>
                    ${studentDetailBtn}
                </td>
                <td class="py-3.5 px-4 text-slate-600">
                    <div class="flex items-center gap-1">
                        <i class="ph-bold ph-map-pin text-orange-500"></i>
                        <span>${escapeHtml(item.province || 'เชียงราย')}</span>
                    </div>
                    ${item.address ? `<div class="text-[10px] text-slate-400 truncate max-w-[150px]">${escapeHtml(item.address)}</div>` : ''}
                </td>
                <td class="py-3.5 px-4 text-center">
                    ${mouBadge}
                </td>
                <td class="py-3.5 px-4 text-slate-600">
                    <div class="font-medium text-slate-700">${escapeHtml(item.contact_person || '-')}</div>
                    <div class="text-[11px] text-slate-400 font-mono">${escapeHtml(item.contact_phone || item.contact_email || '')}</div>
                </td>
                <td class="py-3.5 px-4 text-right">
                    <div class="flex items-center justify-end gap-1.5">
                        <button type="button" onclick="openInternshipModal(${item.id})" class="p-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 transition-colors" title="แก้ไข">
                            <i class="ph-bold ph-note-pencil text-sm"></i>
                        </button>
                        <button type="button" onclick="adminDeleteInternship(${item.id}, '${escapeHtml(item.company_name)}')" class="p-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 transition-colors" title="ลบข้อมูล">
                            <i class="ph-bold ph-trash text-sm"></i>
                        </button>
                    </div>
                </td>
            </tr>
        `;
    }

    function renderAdminInternshipCard(item) {
        const typeBadge = (item.internship_type === 'coop')
            ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">สหกิจศึกษา (Co-op)</span>`
            : `<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-50 text-amber-700 border border-amber-200">ฝึกงานทั่วไป</span>`;

        const mouBadge = (parseInt(item.has_mou) === 1)
            ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-blue-50 text-blue-700 border border-blue-200"><i class="ph-bold ph-check"></i>มี MOU</span>`
            : `<span class="inline-flex items-center px-1.5 py-0.5 rounded text-[10px] text-slate-400 bg-slate-100">ไม่มี MOU</span>`;

        const hasStudents = item.student_names && item.student_names.trim().length > 0;
        const studentDetailBtn = hasStudents
            ? `<button type="button" onclick="viewStudentNames(${item.id})" class="text-[11px] text-orange-600 hover:text-orange-700 font-semibold flex items-center gap-1 hover:underline">
                <i class="ph-bold ph-identification-badge text-sm"></i>
                <span>ดูรายชื่อ นศ.</span>
               </button>`
            : `<span class="text-[11px] text-slate-400">-</span>`;

        return `
            <div class="bg-white rounded-2xl border border-slate-200/80 p-4 shadow-xs hover:shadow-sm hover:border-orange-300 transition-all flex flex-col justify-between gap-3">
                <!-- Top Row: Company & Year -->
                <div class="flex items-start justify-between gap-2.5">
                    <div class="min-w-0 flex-1">
                        <div class="font-bold text-slate-800 text-sm leading-snug break-words">${escapeHtml(item.company_name)}</div>
                        <div class="text-[11px] text-slate-400 flex items-center gap-1.5 mt-0.5 flex-wrap">
                            <span>${escapeHtml(item.business_type || 'ไม่ระบุประเภท')}</span>
                            ${item.website ? `<a href="${escapeHtml(item.website)}" target="_blank" rel="noopener noreferrer" class="text-orange-500 hover:underline flex items-center gap-0.5"><i class="ph-bold ph-arrow-square-out"></i>เว็บ</a>` : ''}
                        </div>
                    </div>
                    <div class="shrink-0 text-right">
                        <span class="inline-block px-2.5 py-1 rounded-lg bg-slate-100 font-bold text-slate-700 text-xs">${escapeHtml(item.academic_year || '-')}</span>
                        <div class="text-[10px] text-slate-400 mt-0.5">${escapeHtml(item.semester || '')}</div>
                    </div>
                </div>

                <!-- Badges -->
                <div class="flex items-center gap-1.5 flex-wrap">
                    ${typeBadge}
                    ${mouBadge}
                    <span class="px-2 py-0.5 rounded bg-slate-100 text-slate-600 text-[10px] font-medium truncate max-w-[220px]" title="${escapeHtml(item.major || 'ทุกสาขาวิชา')}">
                        <i class="ph-bold ph-book-open text-[9px] mr-0.5"></i>${escapeHtml(item.major || 'ทุกสาขาวิชา')}
                    </span>
                </div>

                <!-- Info Box -->
                <div class="p-3 bg-slate-50/80 rounded-xl space-y-1.5 text-xs border border-slate-100">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1 text-slate-600 min-w-0 truncate">
                            <i class="ph-bold ph-map-pin text-orange-500 shrink-0"></i>
                            <span class="font-medium truncate">${escapeHtml(item.province || 'เชียงราย')}</span>
                            ${item.address ? `<span class="text-slate-400 text-[10px] truncate hidden sm:inline">(${escapeHtml(item.address)})</span>` : ''}
                        </div>
                        <div class="shrink-0">
                            <span class="inline-block px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 font-bold text-[11px] border border-emerald-200">
                                นศ. ${Number(item.student_count || 1)} คน
                            </span>
                        </div>
                    </div>
                    ${item.contact_person ? `
                    <div class="pt-1.5 border-t border-slate-200/50 flex items-start gap-1.5 text-slate-600 text-[11px]">
                        <i class="ph-bold ph-user text-slate-400 shrink-0 mt-0.5"></i>
                        <div class="min-w-0 flex-1">
                            <div class="font-medium text-slate-700 break-words leading-tight">${escapeHtml(item.contact_person)}</div>
                            ${(item.contact_phone || item.contact_email) ? `<div class="text-[10px] text-slate-400 font-mono mt-0.5">${escapeHtml(item.contact_phone || item.contact_email)}</div>` : ''}
                        </div>
                    </div>` : ''}
                </div>

                <!-- Action Footer -->
                <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                    <div>
                        ${studentDetailBtn}
                    </div>
                    <div class="flex items-center gap-1.5">
                        <button type="button" onclick="openInternshipModal(${item.id})" class="px-2.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1 transition-colors">
                            <i class="ph-bold ph-note-pencil text-xs"></i> <span>แก้ไข</span>
                        </button>
                        <button type="button" onclick="adminDeleteInternship(${item.id}, '${escapeHtml(item.company_name)}')" class="px-2.5 py-1.5 rounded-lg bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs font-semibold flex items-center gap-1 transition-colors">
                            <i class="ph-bold ph-trash text-xs"></i> <span>ลบ</span>
                        </button>
                    </div>
                </div>
            </div>
        `;
    }

    function renderAdminInternPagination(p) {
        if (!p) return;
        const info = document.getElementById('admin-intern-page-info');
        const btns = document.getElementById('admin-intern-page-buttons');

        const start = ((p.page - 1) * p.limit) + 1;
        const end = Math.min(p.page * p.limit, p.total);
        info.textContent = `แสดง ${p.total > 0 ? start : 0} ถึง ${end} จากทั้งหมด ${p.total} รายการ`;

        let html = '';
        if (p.page > 1) {
            html += `<button type="button" onclick="fetchAdminInternships(${p.page - 1})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="ph-bold ph-caret-left"></i></button>`;
        }
        for (let i = 1; i <= p.total_pages; i++) {
            if (i === 1 || i === p.total_pages || (i >= p.page - 1 && i <= p.page + 1)) {
                const active = (i === p.page) ? 'bg-orange-600 text-white font-bold' : 'border border-slate-200 text-slate-600 hover:bg-slate-50';
                html += `<button type="button" onclick="fetchAdminInternships(${i})" class="px-3 py-1 rounded-lg text-xs ${active}">${i}</button>`;
            } else if (i === p.page - 2 || i === p.page + 2) {
                html += `<span class="px-1 text-slate-400">...</span>`;
            }
        }
        if (p.page < p.total_pages) {
            html += `<button type="button" onclick="fetchAdminInternships(${p.page + 1})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"><i class="ph-bold ph-caret-right"></i></button>`;
        }
        btns.innerHTML = html;
    }

    function viewStudentNames(id) {
        const item = cachedInternships.find(x => parseInt(x.id) === parseInt(id));
        if (!item) return;

        Swal.fire({
            title: `<div class="text-left text-base font-bold text-slate-800 flex items-center gap-2"><i class="ph-bold ph-student text-orange-600"></i> รายชื่อนักศึกษาฝึกงาน/สหกิจศึกษา</div>`,
            html: `
                <div class="text-left text-xs space-y-3 pt-2">
                    <div class="p-3 bg-slate-50 rounded-xl space-y-1">
                        <div><strong>สถานประกอบการ:</strong> ${escapeHtml(item.company_name)}</div>
                        <div><strong>ปีการศึกษา:</strong> ${escapeHtml(item.academic_year)} (${escapeHtml(item.semester)})</div>
                        <div><strong>ประเภท:</strong> ${item.internship_type === 'coop' ? 'สหกิจศึกษา' : 'ฝึกงานทั่วไป'} | <strong>สาขา:</strong> ${escapeHtml(item.major || '-')}</div>
                        <div><strong>จำนวนทั้งหมด:</strong> <span class="font-bold text-emerald-600">${Number(item.student_count || 1)} คน</span></div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">รายชื่อ / รหัสนักศึกษา (บันทึกภายใน):</label>
                        <div class="p-3 bg-slate-100 rounded-xl font-mono text-slate-700 whitespace-pre-wrap leading-relaxed">${escapeHtml(item.student_names || 'ไม่มีข้อมูลรายชื่อ')}</div>
                    </div>
                    <div class="text-[10px] text-slate-400 italic">
                        * หมายเหตุ: รายชื่อนักศึกษานี้ถูกจัดเก็บเพื่อการตรวจสอบภายในเท่านั้น จะไม่แสดงต่อสาธารณะตามระเบียบ PDPA
                    </div>
                </div>
            `,
            showCloseButton: true,
            confirmButtonText: 'ปิดหน้าต่าง',
            confirmButtonColor: '#f15927',
            customClass: { popup: 'rounded-2xl max-w-lg' }
        });
    }

    function openInternshipModal(id = 0) {
        document.getElementById('intern-edit-id').value = id;
        const modalTitle = document.getElementById('modal-internship-title');

        if (id > 0) {
            const item = cachedInternships.find(x => parseInt(x.id) === parseInt(id));
            if (!item) return;

            modalTitle.textContent = 'แก้ไขข้อมูลสถานประกอบการ';
            document.getElementById('intern-company-name').value = item.company_name || '';
            document.getElementById('intern-academic-year').value = item.academic_year || 2567;
            document.getElementById('intern-semester').value = item.semester || 'ภาคเรียนที่ 1';
            document.getElementById('intern-internship-type').value = item.internship_type || 'internship';
            document.getElementById('intern-major').value = item.major || 'ทุกสาขาวิชา';
            document.getElementById('intern-business-type').value = item.business_type || '';
            document.getElementById('intern-province').value = item.province || 'เชียงราย';
            document.getElementById('intern-address').value = item.address || '';
            document.getElementById('intern-student-count').value = item.student_count || 1;
            document.getElementById('intern-has-mou').value = item.has_mou ? '1' : '0';
            document.getElementById('intern-student-names').value = item.student_names || '';
            document.getElementById('intern-contact-person').value = item.contact_person || '';
            document.getElementById('intern-contact-phone').value = item.contact_phone || '';
            document.getElementById('intern-contact-email').value = item.contact_email || '';
            document.getElementById('intern-website').value = item.website || '';
            document.getElementById('intern-status').value = item.status || 'active';
            document.getElementById('intern-notes').value = item.notes || '';
        } else {
            modalTitle.textContent = 'เพิ่มสถานประกอบการฝึกประสบการณ์ใหม่';
            document.getElementById('intern-company-name').value = '';
            document.getElementById('intern-academic-year').value = new Date().getFullYear() + 543;
            document.getElementById('intern-semester').value = 'ภาคเรียนที่ 1';
            document.getElementById('intern-internship-type').value = 'internship';
            document.getElementById('intern-major').value = 'ทุกสาขาวิชา';
            document.getElementById('intern-business-type').value = '';
            document.getElementById('intern-province').value = 'เชียงราย';
            document.getElementById('intern-address').value = '';
            document.getElementById('intern-student-count').value = 1;
            document.getElementById('intern-has-mou').value = '0';
            document.getElementById('intern-student-names').value = '';
            document.getElementById('intern-contact-person').value = '';
            document.getElementById('intern-contact-phone').value = '';
            document.getElementById('intern-contact-email').value = '';
            document.getElementById('intern-website').value = '';
            document.getElementById('intern-status').value = 'active';
            document.getElementById('intern-notes').value = '';
        }

        document.getElementById('modal-internship-form').classList.remove('hidden');
    }

    function closeInternshipModal() {
        document.getElementById('modal-internship-form').classList.add('hidden');
    }

    async function saveInternshipSubmit(event) {
        event.preventDefault();

        const id = parseInt(document.getElementById('intern-edit-id').value) || 0;
        const companyName = document.getElementById('intern-company-name').value.trim();
        if (!companyName) {
            Swal.fire('ข้อผิดพลาด', 'กรุณาระบุชื่อสถานประกอบการ', 'warning');
            return;
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const payload = {
            id: id,
            company_name: companyName,
            academic_year: document.getElementById('intern-academic-year').value.trim(),
            semester: document.getElementById('intern-semester').value,
            internship_type: document.getElementById('intern-internship-type').value,
            major: document.getElementById('intern-major').value.trim(),
            business_type: document.getElementById('intern-business-type').value.trim(),
            province: document.getElementById('intern-province').value.trim(),
            address: document.getElementById('intern-address').value.trim(),
            student_count: parseInt(document.getElementById('intern-student-count').value) || 1,
            has_mou: document.getElementById('intern-has-mou').value === '1' ? 1 : 0,
            student_names: document.getElementById('intern-student-names').value.trim(),
            contact_person: document.getElementById('intern-contact-person').value.trim(),
            contact_phone: document.getElementById('intern-contact-phone').value.trim(),
            contact_email: document.getElementById('intern-contact-email').value.trim(),
            website: document.getElementById('intern-website').value.trim(),
            status: document.getElementById('intern-status').value,
            notes: document.getElementById('intern-notes').value.trim(),
            csrf_token: csrfToken
        };

        const btnSave = document.getElementById('btn-save-internship');
        btnSave.disabled = true;
        btnSave.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> กำลังบันทึก...`;

        try {
            const res = await fetch('../../api/index.php?action=adminSaveInternshipPlace', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify(payload)
            });
            let json;
            const text = await res.text();
            try {
                json = JSON.parse(text);
            } catch (parseErr) {
                console.error("Non-JSON API response:", text);
                Swal.fire('ข้อผิดพลาด', `การตอบกลับจากเซิร์ฟเวอร์ไม่ถูกต้อง (${res.status}): ${text.substring(0, 150).replace(/<[^>]+>/g, '')}`, 'error');
                return;
            }

            if (json.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'บันทึกสำเร็จ',
                    text: json.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                closeInternshipModal();
                fetchAdminInternships(currentAdminInternPage);
            } else {
                Swal.fire('ข้อผิดพลาด', json.message || 'ไม่สามารถบันทึกข้อมูลได้', 'error');
            }
        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', `เกิดข้อผิดพลาดในการเชื่อมต่อ: ${err.message || 'Network Error'}`, 'error');
        } finally {
            btnSave.disabled = false;
            btnSave.innerHTML = `<i class="ph-bold ph-floppy-disk"></i> <span>บันทึกข้อมูล</span>`;
        }
    }

    async function adminDeleteInternship(id, companyName) {
        const confirm = await Swal.fire({
            title: 'ยืนยันการลบข้อมูลสถานประกอบการ?',
            html: `ท่านต้องการลบ <strong>${escapeHtml(companyName)}</strong> ออกจากระบบใช่หรือไม่`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            confirmButtonText: 'ใช่, ลบเลย',
            cancelButtonText: 'ยกเลิก'
        });

        if (confirm.isConfirmed) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch('../../api/index.php?action=adminDeleteInternshipPlace', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ id: id, csrf_token: csrfToken })
                });
                let json;
                const text = await res.text();
                try {
                    json = JSON.parse(text);
                } catch (parseErr) {
                    console.error("Non-JSON API response:", text);
                    Swal.fire('ข้อผิดพลาด', `การตอบกลับจากเซิร์ฟเวอร์ไม่ถูกต้อง (${res.status}): ${text.substring(0, 150).replace(/<[^>]+>/g, '')}`, 'error');
                    return;
                }

                if (json.success) {
                    Swal.fire({ icon: 'success', title: 'ลบสำเร็จ', text: json.message, timer: 1200, showConfirmButton: false });
                    fetchAdminInternships(currentAdminInternPage);
                } else {
                    Swal.fire('ข้อผิดพลาด', json.message || 'ไม่สามารถลบข้อมูลได้', 'error');
                }
            } catch (e) {
                Swal.fire('ข้อผิดพลาด', `เกิดข้อผิดพลาดในการเชื่อมต่อ: ${e.message || 'Network Error'}`, 'error');
            }
        }
    }

    async function adminDeleteAllInternships() {
        const confirmResult = await Swal.fire({
            title: 'ยืนยันการลบข้อมูลสถานประกอบการทั้งหมด?',
            html: `
                <div class="text-left text-xs space-y-2.5 text-slate-600 pt-1">
                    <p class="text-rose-600 font-bold flex items-center gap-1.5 text-sm">
                        <i class="ph-bold ph-warning-octagon text-lg"></i>
                        คำเตือน: การกระทำนี้ไม่สามารถย้อนกลับได้!
                    </p>
                    <p>ระบบจะทำการ <strong>ลบข้อมูลสถานประกอบการทั้งหมด</strong> ออกจากฐานข้อมูลอย่างถาวร</p>
                    <div class="p-2.5 bg-amber-50 rounded-xl border border-amber-200 text-amber-800 text-[11px] leading-relaxed">
                        💡 หากต้องการสำรองข้อมูลไว้ก่อน กรุณาตรวจสอบหรือส่งออกข้อมูลก่อนดำเนินการ
                    </div>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#e11d48',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="ph-bold ph-trash"></i> ใช่, ลบข้อมูลทั้งหมด',
            cancelButtonText: 'ยกเลิก',
            focusCancel: true
        });

        if (!confirmResult.isConfirmed) return;

        Swal.fire({
            title: 'กำลังลบข้อมูลทั้งหมด...',
            text: 'กรุณารอสักครู่ ระบบกำลังเคลียร์ข้อมูลสถานประกอบการ',
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const res = await fetch('../../api/index.php?action=adminDeleteAllInternships', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ csrf_token: csrfToken })
            });

            let json;
            const text = await res.text();
            try {
                json = JSON.parse(text);
            } catch (parseErr) {
                console.error("Non-JSON API response:", text);
                Swal.fire('ข้อผิดพลาด', `การตอบกลับจากเซิร์ฟเวอร์ไม่ถูกต้อง (${res.status}): ${text.substring(0, 150).replace(/<[^>]+>/g, '')}`, 'error');
                return;
            }

            if (json.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'ลบข้อมูลสำเร็จ',
                    text: json.message || 'ลบข้อมูลสถานประกอบการทั้งหมดเรียบร้อยแล้ว',
                    confirmButtonColor: '#f15927'
                });
                fetchAdminInternships(1);
            } else {
                Swal.fire('ข้อผิดพลาด', json.message || 'ไม่สามารถลบข้อมูลได้', 'error');
            }
        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', `เกิดข้อผิดพลาดในการเชื่อมต่อ: ${err.message || 'Network Error'}`, 'error');
        }
    }

    // ================= EXCEL / CSV IMPORT (SheetJS) =================
    function openInternshipImportModal() {
        document.getElementById('internship-excel-file-input').value = '';
        document.getElementById('internship-import-preview-box').classList.add('hidden');
        document.getElementById('internship-import-error').classList.add('hidden');
        document.getElementById('btn-execute-import').disabled = true;
        document.getElementById('import-clear-existing').checked = false;
        parsedExcelRows = [];

        document.getElementById('modal-internship-import').classList.remove('hidden');
    }

    function closeInternshipImportModal() {
        document.getElementById('modal-internship-import').classList.add('hidden');
    }

    function setupInternshipDropzone() {
        const dropzone = document.getElementById('internship-dropzone');
        if (!dropzone) return;

        ['dragenter', 'dragover'].forEach(name => {
            dropzone.addEventListener(name, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.add('border-orange-500', 'bg-orange-50/50');
            });
        });

        ['dragleave', 'drop'].forEach(name => {
            dropzone.addEventListener(name, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropzone.classList.remove('border-orange-500', 'bg-orange-50/50');
            });
        });

        dropzone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files.length > 0) {
                parseExcelFile(files[0]);
            }
        });
    }

    function handleExcelFileInput(event) {
        const files = event.target.files;
        if (files.length > 0) {
            parseExcelFile(files[0]);
        }
    }

    function thaiToArabic(str) {
        if (!str && str !== 0) return '';
        const thaiDigits = ['๐','๑','๒','๓','๔','๕','๖','๗','๘','๙'];
        return String(str).replace(/[๐-๙]/g, ch => thaiDigits.indexOf(ch));
    }

    function detectProvinceFromText(text) {
        if (!text) return 'เชียงราย';
        const provinces = [
            'เชียงราย', 'เชียงใหม่', 'พะเยา', 'ลำปาง', 'ลำพูน', 'แพร่', 'น่าน', 'แม่ฮ่องสอน',
            'พิษณุโลก', 'สุโขทัย', 'อุตรดิตถ์', 'ตาก', 'กำแพงเพชร', 'พิจิตร', 'เพชรบูรณ์', 'นครสวรรค์', 'อุทัยธานี',
            'กรุงเทพ', 'กทม', 'นนทบุรี', 'ปทุมธานี', 'สมุทรปราการ', 'สมุทรสาคร', 'สมุทรสงคราม', 'นครปฐม',
            'อยุธยา', 'สระบุรี', 'ลพบุรี', 'ชลบุรี', 'ระยอง', 'จันทบุรี', 'ขอนแก่น', 'โคราช', 'นครราชสีมา',
            'อุบลราชธานี', 'อุดรธานี', 'ภูเก็ต', 'สงขลา', 'สุราษฎร์ธานี'
        ];
        for (const p of provinces) {
            if (text.includes(p)) {
                return (p === 'กทม' || p === 'กรุงเทพ') ? 'กรุงเทพมหานคร' : p;
            }
        }
        return 'เชียงราย';
    }

    function normalizeInternshipRowClient(row, defaultYear) {
        if (!row || typeof row !== 'object') return null;

        // Clean lookup table with trimmed keys
        const cleanRow = {};
        for (const k in row) {
            if (Object.prototype.hasOwnProperty.call(row, k)) {
                const cleanKey = String(k).trim();
                cleanRow[cleanKey] = String(row[k] || '').trim();
            }
        }

        const getVal = (aliases) => {
            for (const a of aliases) {
                const target = a.toLowerCase().replace(/[\s\-_]/g, '');
                for (const k in cleanRow) {
                    const actual = k.toLowerCase().replace(/[\s\-_]/g, '');
                    if (actual === target) {
                        if (cleanRow[k]) return cleanRow[k];
                    }
                }
            }
            return '';
        };

        // 1. Company Name & Contact Person
        let companyName = getVal([
            'company_name', 'ชื่อสถานประกอบการ', 'สถานประกอบการ', 'ชื่อหน่วยงาน',
            'หน่วยงาน', 'ชื่อบริษัท', 'บริษัท', 'องค์กร', 'ชื่อสถานที่', 'สถานที่'
        ]);
        let contactPerson = getVal(['contact_person', 'ผู้ติดต่อ', 'พี่เลี้ยง', 'ผู้ประสานงาน']);

        // Check "เรียน" column (e.g. เรียน ผู้จัดการบริษัท...)
        if (!companyName) {
            const rawTo = getVal(['เรียน', 'ผู้รับ', 'ถึง', 'เรียน/ผู้ติดต่อ']);
            if (rawTo) {
                const m = rawTo.match(/^(?:เรียน\s*)?(ผู้จัดการ|ผู้อำนวยการ|กรรมการผู้จัดการ|หัวหน้าฝ่าย|ฝ่ายบุคคล)?\s*(.+)$/);
                if (m) {
                    if (m[1] && !contactPerson) contactPerson = m[1];
                    companyName = m[2].trim();
                } else {
                    companyName = rawTo;
                }
            }
        }

        // Check "สถานที่ฝึกงาน" / "สถานที่ฝึกประสบการณ์"
        if (!companyName) {
            const rawPlace = getVal(['สถานที่ฝึกงาน', 'สถานที่ฝึกประสบการณ์', 'สถานที่ฝึก', 'แหล่งฝึก']);
            if (rawPlace) {
                const lines = rawPlace.split(/[\r\n]+/);
                if (lines.length > 0 && lines[0].trim()) {
                    companyName = lines[0].trim();
                }
            }
        }

        // Fallback: Check "ที่อยู่" (addresses that start with company name or contains company keywords)
        if (!companyName) {
            const rawAddr = getVal(['address', 'ที่อยู่', 'ที่ตั้ง']);
            if (rawAddr) {
                const lines = rawAddr.split(/[\r\n]+/);
                const firstLine = (lines[0] || '').trim();
                if (firstLine.match(/(บริษัท|ห้างหุ้นส่วน|หจก|บจก|ร้าน|สำนักงาน|กลุ่มงาน|โรงพยาบาล|ศูนย์|เทศบาล|อบต|Co\.,?\s*Ltd|จำกัด)/i)) {
                    companyName = firstLine;
                } else if (firstLine.match(/^([^\d]+?)(?:\s+\d+|\s+เลขที่|\s+หมู่)/)) {
                    const m = firstLine.match(/^([^\d]+?)(?:\s+\d+|\s+เลขที่|\s+หมู่)/);
                    companyName = m[1].trim();
                } else if (firstLine.length >= 3 && !firstLine.match(/^(ตำบล|ต\.|อำเภอ|อ\.|จังหวัด|จ\.)/)) {
                    companyName = firstLine;
                }
            }
        }

        // Deep fallback: Scan any column in the row for company indicators
        if (!companyName) {
            for (const k in cleanRow) {
                const val = cleanRow[k];
                if (val && val.match(/(บริษัท|ห้างหุ้นส่วน|หจก|บจก|ร้าน|สำนักงาน|กลุ่มงาน|โรงพยาบาล|ศูนย์|เทศบาล|อบต|Co\.,?\s*Ltd|จำกัด)/i)) {
                    const lines = val.split(/[\r\n]+/);
                    companyName = lines[0].trim();
                    break;
                }
            }
        }

        if (!companyName) return null;

        // Clean company name if attached to house/street address (e.g. Book2.xlsx)
        const mSuffix = companyName.match(/^(.+?(?:จำกัด|\(มหาชน\)|Co\.,?\s*Ltd\.?|Inc\.?))\s*(?:เลขที่|\d+[\d\/\-]*|หมู่|ถ\.|ตำบล|ต\.|อำเภอ|อ\.|จ\.|จังหวัด|\(|$)/i);
        if (mSuffix) {
            companyName = mSuffix[1].trim();
        } else {
            const mHouse = companyName.match(/^([^\d]+?)\s+(?:เลขที่|\d+[\d\/\-]*\s+).*$/);
            if (mHouse && mHouse[1].trim().length > 3) {
                companyName = mHouse[1].trim();
            }
        }

        // Preserve full contact person name/title as provided (e.g. ผู้จัดการห้างหุ้นส่วนจำกัด เควีซี คอมพิวเตอร์ เชียงราย)
        if (contactPerson) {
            contactPerson = contactPerson.replace(/^(?:เรียน\s*)/, '').trim();
        }

        // 2. Major (โปรแกรมวิชา / สาขาวิชา)
        let major = getVal(['major', 'โปรแกรมวิชา', 'สาขาวิชา', 'สาขา', 'หลักสูตร', 'สาขาวิชาเอก']) || 'ทุกสาขาวิชา';

        // 3. Student Count & Names
        let studentNames = getVal(['student_names', 'รายชื่อนักศึกษา', 'นักศึกษา', 'ชื่อ-สกุล', 'ชื่อนักศึกษา', 'รายชื่อ']);
        let rawCount = getVal(['student_count', 'จำนวน', 'จำนวนนักศึกษา', 'จำนวนคน']);
        let countNum = parseInt(thaiToArabic(rawCount), 10);
        if (isNaN(countNum) || countNum <= 0) {
            if (studentNames) {
                const lines = studentNames.split(/[\r\n]+/).filter(l => l.trim().length > 0);
                countNum = lines.length;
            } else {
                countNum = 1;
            }
        }

        // 4. Address & Province
        let rawAddr = getVal(['address', 'ที่อยู่', 'ที่ตั้ง', 'สถานที่ฝึกงาน', 'สถานที่ฝึกประสบการณ์', 'สถานที่']);
        let address = thaiToArabic(rawAddr);
        let province = getVal(['province', 'จังหวัด']);
        if (!province) {
            province = detectProvinceFromText(rawAddr + ' ' + companyName);
        }

        // 5. Contact Phone
        let phone = getVal(['contact_phone', 'เบอร์โทร', 'โทรศัพท์', 'เบอร์ติดต่อ', 'โทร']);
        if (!phone && rawAddr) {
            const pm = rawAddr.match(/(?:Tel\.?|โทร\.?)\s*([0-9\s\-๐-๙]+)/i);
            if (pm) {
                phone = thaiToArabic(pm[1]).replace(/[^\d]/g, '');
            }
        }

        // 6. Academic Year
        let academicYear = getVal(['academic_year', 'ปีการศึกษา', 'ปี']);
        if (!academicYear) {
            const dateText = thaiToArabic(getVal(['วันที่', 'ระยะเวลา', 'ช่วงเวลา']));
            const ym = dateText.match(/(\d{2,4})$/) || dateText.match(/[\s\.\-](\d{2})\b/);
            if (ym) {
                const y = parseInt(ym[1], 10);
                academicYear = (y < 100) ? String(2500 + y) : String(y);
            } else if (defaultYear) {
                academicYear = defaultYear;
            } else {
                academicYear = String(new Date().getFullYear() + 543);
            }
        } else {
            academicYear = thaiToArabic(academicYear);
        }

        // 7. Notes: Record document number & period
        const docNo = getVal(['ที่', 'เลขที่หนังสือ', 'เลขที่']);
        const period = getVal(['ระยะเวลา', 'ช่วงเวลา', 'เวลา']);
        const extraNotes = getVal(['notes', 'หมายเหตุ']);
        const noteParts = [];
        if (docNo) noteParts.push('เลขที่หนังสือ: ' + thaiToArabic(docNo));
        if (period) noteParts.push('ระยะเวลา: ' + thaiToArabic(period));
        if (extraNotes) noteParts.push(extraNotes);
        const notes = noteParts.join(' | ');

        // 8. Other Fields
        const rawType = getVal(['internship_type', 'ประเภทการฝึก', 'ประเภท']).toLowerCase();
        const internshipType = (rawType.includes('coop') || rawType.includes('สหกิจ')) ? 'coop' : 'internship';
        const rawMou = getVal(['has_mou', 'mou']);
        const hasMou = (rawMou == 1 || rawMou.includes('มี') || rawMou.toLowerCase().includes('yes')) ? 1 : 0;

        return {
            company_name: companyName,
            academic_year: academicYear,
            semester: getVal(['semester', 'ภาคเรียน']) || 'ภาคเรียนที่ 1',
            business_type: getVal(['business_type', 'ประเภทธุรกิจ']),
            province: province,
            address: address,
            internship_type: internshipType,
            major: major,
            student_count: countNum,
            student_names: studentNames,
            has_mou: hasMou,
            contact_person: contactPerson,
            contact_phone: phone,
            contact_email: getVal(['contact_email', 'อีเมล', 'email']),
            website: getVal(['website', 'เว็บไซต์', 'web']),
            notes: notes
        };
    }

    function parseExcelFile(file) {
        const errorBox = document.getElementById('internship-import-error');
        const errorText = document.getElementById('internship-import-error-text');
        const previewBox = document.getElementById('internship-import-preview-box');
        const previewTbody = document.getElementById('internship-import-preview-tbody');
        const btnImport = document.getElementById('btn-execute-import');

        errorBox.classList.add('hidden');
        previewBox.classList.add('hidden');
        btnImport.disabled = true;

        if (!file.name.match(/\.(xlsx|xls|csv|txt)$/i)) {
            errorText.textContent = 'กรุณาเลือกไฟล์สกุล .xlsx, .xls หรือ .csv เท่านั้น';
            errorBox.classList.remove('hidden');
            return;
        }

        const reader = new FileReader();
        reader.onload = function(e) {
            try {
                const data = new Uint8Array(e.target.result);

                // Check for corrupted CSV encoding (All Thai converted to ?)
                if (file.name.match(/\.(csv|txt)$/i)) {
                    const sampleDecoder = new TextDecoder('utf-8');
                    const sampleText = sampleDecoder.decode(data.slice(0, 800));
                    if (sampleText.includes('??????????') || (sampleText.match(/\?{4,}/g) || []).length >= 2) {
                        errorText.innerHTML = `
                            <div class="font-bold text-red-600 mb-1">⚠️ ตรวจพบว่าไฟล์ CSV มีปัญหาการเข้ารหัส (ตัวอักษรภาษาไทยกลายเป็นเครื่องหมาย ???)</div>
                            <div class="text-[11px] text-slate-600 leading-relaxed mb-2">
                                เกิดจากการบันทึกไฟล์จาก Excel ด้วยรูปแบบ CSV (ANSI/MS-DOS) ซึ่งไม่รองรับภาษาไทย
                            </div>
                            <div class="text-[11px] bg-white p-2.5 rounded-lg border border-red-200 text-slate-700">
                                💡 <strong>วิธีแก้ไขที่ง่ายที่สุด:</strong><br>
                                1. แนะนำให้ใช้ไฟล์ต้นฉบับที่เป็นสกุล <strong>.xlsx</strong> โดยตรง หรือ<br>
                                2. กดปุ่ม <strong>"ดาวน์โหลดแม่แบบ Excel (.xlsx)"</strong> ด้านบน เพื่อนำไฟล์แม่แบบ Excel มาวางข้อมูล จะไม่เกิดปัญหานี้ครับ
                            </div>
                        `;
                        errorBox.classList.remove('hidden');
                        return;
                    }
                }

                const workbook = XLSX.read(data, { type: 'array' });

                // Smart Sheet Selection: Find the sheet with the most rows/data
                let worksheet = null;
                let activeSheetName = '';
                for (const sName of workbook.SheetNames) {
                    const ws = workbook.Sheets[sName];
                    const testRows = XLSX.utils.sheet_to_json(ws, { header: 1, defval: '' });
                    if (testRows && testRows.length > 1) {
                        worksheet = ws;
                        activeSheetName = sName;
                        break;
                    }
                }
                if (!worksheet) {
                    activeSheetName = workbook.SheetNames[0];
                    worksheet = workbook.Sheets[activeSheetName];
                }

                // Convert sheet to 2D array to smartly find the real header row
                const sheetRows = XLSX.utils.sheet_to_json(worksheet, { header: 1, defval: '' });
                if (!sheetRows || sheetRows.length === 0) {
                    errorText.textContent = 'ไม่พบข้อมูลในไฟล์ Excel ที่เลือก';
                    errorBox.classList.remove('hidden');
                    return;
                }

                // Detect header row (first 15 rows)
                const headerKeywords = ['ชื่อ', 'สถานประกอบการ', 'เรียน', 'สถานที่', 'ที่อยู่', 'บริษัท', 'หน่วยงาน', 'ที่', 'ลำดับ', 'รายชื่อ', 'ปีการศึกษา', 'สาขา', 'company'];
                let headerRowIdx = -1;
                let headers = [];

                for (let i = 0; i < Math.min(15, sheetRows.length); i++) {
                    const r = sheetRows[i];
                    if (!Array.isArray(r)) continue;
                    const matchCount = r.filter(c => {
                        const s = String(c || '').trim();
                        return headerKeywords.some(kw => s.toLowerCase().includes(kw));
                    }).length;

                    if (matchCount >= 2 || (matchCount >= 1 && r.some(c => {
                        const s = String(c || '');
                        return s.includes('เรียน') || s.includes('สถานประกอบการ') || s.includes('สถานที่');
                    }))) {
                        headerRowIdx = i;
                        headers = r.map(c => String(c || '').trim());
                        break;
                    }
                }

                let rawJson = [];
                if (headerRowIdx !== -1 && headers.length > 0) {
                    for (let i = headerRowIdx + 1; i < sheetRows.length; i++) {
                        const r = sheetRows[i];
                        if (!Array.isArray(r) || r.every(c => String(c || '').trim() === '')) continue;
                        const rowObj = {};
                        headers.forEach((h, colIdx) => {
                            if (h) rowObj[h] = r[colIdx] !== undefined ? String(r[colIdx]).trim() : '';
                        });
                        rawJson.push(rowObj);
                    }
                } else {
                    rawJson = XLSX.utils.sheet_to_json(worksheet, { defval: '' });
                }

                if (!rawJson || rawJson.length === 0) {
                    errorText.textContent = 'ไม่พบข้อมูลแถวในไฟล์ Excel ที่เลือก';
                    errorBox.classList.remove('hidden');
                    return;
                }

                // Smart Normalize all rows
                const defaultYear = document.getElementById('import-default-year')?.value || '2564';
                const validRows = [];

                rawJson.forEach(row => {
                    const normalized = normalizeInternshipRowClient(row, defaultYear);
                    if (normalized && normalized.company_name) {
                        validRows.push(normalized);
                    }
                });

                if (validRows.length === 0) {
                    errorText.innerHTML = `
                        ไม่พบคอลัมน์ข้อมูลสถานประกอบการในไฟล์<br>
                        <span class="text-[11px] text-slate-500 font-normal">
                            กรุณาตรวจสอบว่ามีคอลัมน์ เช่น <strong>"ชื่อสถานประกอบการ"</strong>, <strong>"สถานประกอบการ"</strong>, <strong>"เรียน"</strong>, <strong>"สถานที่ฝึกงาน"</strong> หรือ <strong>"ที่อยู่"</strong> หรือใช้ไฟล์แม่แบบ Excel จากระบบ
                        </span>
                    `;
                    errorBox.classList.remove('hidden');
                    return;
                }

                parsedExcelRows = validRows;

                // Render Preview Table (Top 5 rows)
                document.getElementById('internship-import-file-info').textContent = `ตรวจพบข้อมูลจากไฟล์: ${file.name} (Sheet: ${activeSheetName})`;
                document.getElementById('internship-import-row-count').textContent = `${validRows.length.toLocaleString()} รายการ`;

                const previewRows = validRows.slice(0, 5);
                previewTbody.innerHTML = previewRows.map((r, i) => {
                    return `
                        <tr>
                            <td class="py-1.5 px-3 font-mono text-slate-400">${i + 1}</td>
                            <td class="py-1.5 px-3 font-bold text-slate-800">
                                <div>${escapeHtml(r.company_name)}</div>
                                ${r.contact_person ? `<span class="text-[10px] text-slate-400 font-normal">เรียน/ผู้ติดต่อ: ${escapeHtml(r.contact_person)}</span>` : ''}
                            </td>
                            <td class="py-1.5 px-3 font-medium text-slate-700">${escapeHtml(r.academic_year)}</td>
                            <td class="py-1.5 px-3 text-slate-600">${escapeHtml(r.province)}</td>
                            <td class="py-1.5 px-3 text-slate-600">${escapeHtml(r.major)}</td>
                            <td class="py-1.5 px-3 text-center font-bold text-emerald-600">${r.student_count}</td>
                            <td class="py-1.5 px-3 text-[10px] text-slate-500 max-w-[150px] truncate" title="${escapeHtml(r.notes || '-')}">${escapeHtml(r.notes || '-')}</td>
                        </tr>
                    `;
                }).join('');

                previewBox.classList.remove('hidden');
                btnImport.disabled = false;
                btnImport.innerHTML = `<i class="ph-bold ph-cloud-arrow-up text-base"></i> <span>ยืนยันการนำเข้าข้อมูล (${validRows.length} รายการ)</span>`;
            } catch (err) {
                console.error(err);
                errorText.textContent = 'ไม่สามารถอ่านไฟล์ได้: ' + err.message;
                errorBox.classList.remove('hidden');
            }
        };
        reader.readAsArrayBuffer(file);
    }

    async function executeInternshipImport() {
        if (!parsedExcelRows || parsedExcelRows.length === 0) {
            Swal.fire('ข้อผิดพลาด', 'ไม่มีข้อมูลสำหรับนำเข้า', 'warning');
            return;
        }

        const clearExisting = document.getElementById('import-clear-existing').checked;
        const defaultYear = document.getElementById('import-default-year')?.value || '';
        const btnImport = document.getElementById('btn-execute-import');

        btnImport.disabled = true;
        btnImport.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-base"></i> กำลังประมวลผลข้อมูล...`;

        Swal.fire({
            title: 'กำลังนำเข้าข้อมูล...',
            text: `กรุณารอสักครู่ ระบบกำลังบันทึก ${parsedExcelRows.length} รายการ`,
            allowOutsideClick: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        try {
            const res = await fetch('../../api/index.php?action=adminImportInternshipPlaces', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    items: parsedExcelRows,
                    clear_existing: clearExisting,
                    default_year: defaultYear,
                    csrf_token: csrfToken
                })
            });
            let json;
            const text = await res.text();
            try {
                json = JSON.parse(text);
            } catch (parseErr) {
                console.error("Non-JSON API response:", text);
                Swal.fire('ข้อผิดพลาด', `การตอบกลับจากเซิร์ฟเวอร์ไม่ถูกต้อง (${res.status}): ${text.substring(0, 150).replace(/<[^>]+>/g, '')}`, 'error');
                return;
            }

            if (json.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'นำเข้าข้อมูลสำเร็จ!',
                    text: json.message || `นำเข้าสำเร็จทั้งหมด ${json.count || parsedExcelRows.length} รายการ`,
                    confirmButtonColor: '#f15927'
                });
                closeInternshipImportModal();
                fetchAdminInternships(1);
            } else {
                Swal.fire('ข้อผิดพลาด', json.message || 'ไม่สามารถนำเข้าข้อมูลได้', 'error');
            }
        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', `เกิดข้อผิดพลาดในการเชื่อมต่อ: ${err.message || 'Network Error'}`, 'error');
        } finally {
            btnImport.disabled = false;
            btnImport.innerHTML = `<i class="ph-bold ph-cloud-arrow-up text-base"></i> <span>ยืนยันการนำเข้าข้อมูล</span>`;
        }
    }

    function downloadInternshipTemplate() {
        if (typeof XLSX !== 'undefined') {
            const data = [
                ['ชื่อสถานประกอบการ', 'ปีการศึกษา', 'สาขาวิชา', 'จำนวน', 'รายชื่อ', 'สถานที่ฝึกงาน', 'ผู้ติดต่อ'],
                ['ห้างหุ้นส่วนจำกัด เควีซี คอมพิวเตอร์ เชียงราย', '2569', 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ', 2, "1. นายนันทพงษ์  วีรชัยวัฒน์\n2. นายนินราวีร์  ลอนิ", '124/13 หมู่ที่ 14 ถนนวันโค้งหลวง ตำบลรอบเวียง อำเภอเมือง จังหวัดเชียงราย 57000', 'ผู้จัดการห้างหุ้นส่วนจำกัด เควีซี คอมพิวเตอร์ เชียงราย'],
                ['บริษัท ไอที-แคท จำกัด', '2569', 'เทคโนโลยีสารสนเทศ', 4, "1. นายปิฐาโชค ศรีสิงห์\n2. นายธนภัทร เตียนต๊ะนันท์\n3. นายทวีชัย นามแสง\n4. นายวีระชัย รุ่งโรจน์ประชาชื่น", '101 คอนโดมิเนียมฮิลไซต์ 9350 หมู่ 4 ต.หนองป่าครั่ง อ.เมือง จ.เชียงใหม่ 50000', 'ผู้จัดการบริษัท ไอที-แคท จำกัด'],
                ['บริษัท PaperLess Co.,Ltd.', '2569', 'เทคโนโลยีสารสนเทศ', 3, "1. นายณัฐวุธ วัฒนอำพรรณ\n2. นายธีรเทพ เทพสุภา\n3. นายชินกร กาติ๊บ", 'ตำบลป่าแดด อำเภอเมืองเชียงใหม่ เชียงใหม่ 50100', 'ผู้จัดการบริษัท PaperLess Co.,Ltd.'],
                ['บริษัท ไรซ์ กรุ๊ป เอเซีย จำกัด', '2569', 'เทคโนโลยีสารสนเทศ', 3, "1. นายสุทธิภัทร สหัสสะ\n2. นายกฤษณะ เพ็ชรงาม\n3. นายพีรวิชญ์ เมืองแก้ว", '682 หมู่ 2 ถ.อยู่เย็น เชียงใหม่', 'ผู้จัดการบริษัท ไรซ์ กรุ๊ป เอเซีย จำกัด']
            ];
            const ws = XLSX.utils.aoa_to_sheet(data);
            ws['!cols'] = [
                {wch: 35}, {wch: 12}, {wch: 26}, {wch: 10}, {wch: 40}, {wch: 55}, {wch: 35}
            ];
            const wb = XLSX.utils.book_new();
            XLSX.utils.book_append_sheet(wb, ws, "internship_places_template");
            XLSX.writeFile(wb, "internship_places_template.xlsx");
            return;
        }

        // Fallback to CSV if XLSX not loaded
        const BOM = '\uFEFF';
        const headers = ['ชื่อสถานประกอบการ', 'ปีการศึกษา', 'สาขาวิชา', 'จำนวน', 'รายชื่อ', 'สถานที่ฝึกงาน', 'ผู้ติดต่อ'].join(',');

        const row1 = [
            '"ห้างหุ้นส่วนจำกัด เควีซี คอมพิวเตอร์ เชียงราย"',
            '2569',
            '"เทคโนโลยีดิจิทัลเพื่อธุรกิจ"',
            '2',
            '"1. นายนันทพงษ์ วีรชัยวัฒน์, 2. นายนินราวีร์ ลอนิ"',
            '"124/13 หมู่ที่ 14 ถนนวันโค้งหลวง ตำบลรอบเวียง อำเภอเมือง จังหวัดเชียงราย 57000"',
            '"ผู้จัดการห้างหุ้นส่วนจำกัด เควีซี คอมพิวเตอร์ เชียงราย"'
        ].join(',');

        const csvContent = BOM + headers + '\r\n' + row1 + '\r\n';
        const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
        const link = document.createElement('a');
        const url = URL.createObjectURL(blob);
        link.setAttribute('href', url);
        link.setAttribute('download', 'internship_places_template.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
        URL.revokeObjectURL(url);
    }
    </script>
</body>
</html>

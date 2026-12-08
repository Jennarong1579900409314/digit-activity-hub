<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุปสิทธิฝึกประสบการณ์วิชาชีพ | DIGIT Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>

    <style>
        body {
            font-family: 'Prompt', sans-serif;
            background-color: #f8fafc;
        }
        .font-outfit {
            font-family: 'Outfit', sans-serif;
        }
        .custom-scrollbar::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 9999px;
        }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="flex h-screen overflow-hidden text-slate-800 bg-slate-50">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">

        <!-- Mobile Header (Sticky) -->
        <header class="md:hidden bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-xs">
            <div class="flex items-center gap-3">
                <button type="button"
                    onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')"
                    class="w-10 h-10 flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-blue-600 to-indigo-600 flex items-center justify-center text-white shadow-xs">
                        <i class="ph-bold ph-certificate text-base"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">สิทธิฝึกงาน</span>
                </div>
            </div>
            <a href="../logout.php" class="w-9 h-9 flex items-center justify-center bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-xl transition-all" title="ออกจากระบบ">
                <i class="ph-bold ph-sign-out text-lg"></i>
            </a>
        </header>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-6 lg:p-8 xl:p-10 custom-scrollbar">
            <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto space-y-6">

                <!-- Page Header & Actions -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-1">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-indigo-600 text-white flex items-center justify-center text-xl sm:text-2xl shadow-md shadow-indigo-500/20 shrink-0">
                            <i class="ph-bold ph-certificate"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">สรุปสิทธิฝึกประสบการณ์วิชาชีพ</h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-800 font-bold text-[11px] border border-blue-200 hidden sm:inline-block">Internship Eligibility</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">วิเคราะห์เกณฑ์การเข้าร่วมกิจกรรมเพื่อออกฝึกประสบการณ์วิชาชีพของนักศึกษา</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                        <a href="../cast/?slide=eligibility" class="px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-all inline-flex items-center gap-2">
                            <i class="ph-bold ph-screencast text-base"></i>
                            <span>Cast ขึ้นจอผู้บริหาร</span>
                        </a>
                        <button type="button" onclick="loadReportData(true)" class="px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-all flex items-center gap-2">
                            <i class="ph-bold ph-arrows-clockwise text-blue-600" id="refreshIcon"></i>
                            <span>รีเฟรชข้อมูล</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Metric Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                    <!-- 1. Total Students -->
                    <div onclick="filterByQuickStatus('')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">นักศึกษาทั้งหมด</span>
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-users"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-blue-600 font-outfit" id="stat-total">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 2. Passed Criteria -->
                    <div onclick="filterByQuickStatus('passed')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="ph-bold ph-check text-emerald-500"></i>
                                <span>ผ่านเกณฑ์ / มีสิทธิ</span>
                            </span>
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-check-circle"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-emerald-600 font-outfit" id="stat-passed">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 3. Failed Criteria -->
                    <div onclick="filterByQuickStatus('failed')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-rose-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="ph-bold ph-x text-rose-500"></i>
                                <span>ยังไม่ผ่านเกณฑ์</span>
                            </span>
                            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-x-circle"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-rose-600 font-outfit" id="stat-failed">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>
                </div>

                <!-- Major Breakdown (Dynamic Accordion / Grid) -->
                <div class="space-y-3">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm sm:text-base font-bold text-slate-800 flex items-center gap-2">
                            <i class="ph-bold ph-chart-pie-slice text-blue-600"></i>
                            <span>สรุปแยกตามสาขาวิชา (คลิกการ์ดหรือชั้นปีเพื่อกรองข้อมูล)</span>
                        </h2>
                    </div>
                    <div id="major-summary-container" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3 sm:gap-4">
                        <div class="col-span-full p-8 text-center text-slate-400 text-sm bg-white rounded-2xl border border-slate-200">
                            <i class="ph-duotone ph-spinner-gap animate-spin mb-2 text-3xl text-blue-500"></i>
                            <p class="font-medium text-xs text-slate-500">กำลังประมวลผลข้อมูลสาขาวิชา...</p>
                        </div>
                    </div>
                </div>

                <!-- Filters & Search Toolbar Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 flex-1">
                            <!-- Major Filter -->
                            <div class="relative">
                                <i class="ph-bold ph-funnel absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <select id="filterMajor" class="w-full pl-9 pr-7 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all appearance-none cursor-pointer">
                                    <option value="">ทุกสาขาวิชา</option>
                                </select>
                                <i class="ph-bold ph-caret-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                            </div>
                            
                            <!-- Year Level Filter -->
                            <div class="relative">
                                <i class="ph-bold ph-student absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <select id="filterYear" class="w-full pl-9 pr-7 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all appearance-none cursor-pointer">
                                    <option value="">ทุกชั้นปี</option>
                                    <option value="ปี 1">ชั้นปีที่ 1</option>
                                    <option value="ปี 2">ชั้นปีที่ 2</option>
                                    <option value="ปี 3">ชั้นปีที่ 3</option>
                                    <option value="ปี 4 ขึ้นไป">ชั้นปีที่ 4 ขึ้นไป</option>
                                    <option value="เทียบโอน">ภาคเทียบโอน</option>
                                </select>
                                <i class="ph-bold ph-caret-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                            </div>

                            <!-- Status Filter -->
                            <div class="relative">
                                <i class="ph-bold ph-check-square absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <select id="filterStatus" class="w-full pl-9 pr-7 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all appearance-none cursor-pointer">
                                    <option value="">ทุกสถานะสิทธิ</option>
                                    <option value="passed">ผ่านเกณฑ์แล้ว</option>
                                    <option value="failed">ยังไม่ผ่านเกณฑ์</option>
                                </select>
                                <i class="ph-bold ph-caret-down absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 pointer-events-none text-xs"></i>
                            </div>
                        </div>

                        <!-- Search Box -->
                        <div class="relative w-full lg:w-72">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="searchInput" placeholder="ค้นหารหัสนักศึกษา หรือชื่อ-สกุล..."
                                   class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all">
                            <button type="button" onclick="clearSearch()" id="clearSearchBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <i class="ph-bold ph-x text-sm"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Content Area: Dual-View (Table for Desktop / Cards for Mobile & Tablet) -->

                <!-- 1. Desktop & Notebook Table View (md:block) -->
                <div id="desktop-table-container" class="hidden md:block bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                                <tr>
                                    <th class="py-4 px-4 w-36 whitespace-nowrap">รหัสนักศึกษา</th>
                                    <th class="py-4 px-5 whitespace-nowrap">ชื่อ-นามสกุล</th>
                                    <th class="py-4 px-5 w-48 whitespace-nowrap">สาขาวิชา / ชั้นปี</th>
                                    <th class="py-4 px-4 text-center w-36 whitespace-nowrap">กิจกรรมบังคับ<br><span class="text-[10px] text-slate-400 font-normal">(รวมชดเชย)</span></th>
                                    <th class="py-4 px-4 text-center w-32 whitespace-nowrap">กิจกรรมเลือก</th>
                                    <th class="py-4 px-4 text-center w-28 whitespace-nowrap">กิจกรรมอื่นๆ</th>
                                    <th class="py-4 px-4 text-center w-36 whitespace-nowrap">สถานะสิทธิ</th>
                                    <th class="py-4 px-4 text-center w-28 whitespace-nowrap">รายละเอียด</th>
                                </tr>
                            </thead>
                            <tbody id="report-tbody" class="text-sm divide-y divide-slate-100 bg-white">
                                <tr>
                                    <td colspan="8" class="py-16 text-center text-slate-400">
                                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500 mb-2"></i>
                                        <p class="text-xs text-slate-500 font-medium">กำลังโหลดข้อมูลประมวลผล...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Mobile & Tablet Card View (md:hidden) -->
                <div id="report-mobile-cards" class="md:hidden space-y-3">
                    <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500 mb-2"></i>
                        <p class="text-xs text-slate-500 font-medium">กำลังโหลดข้อมูลประมวลผล...</p>
                    </div>
                </div>

                <!-- Empty State Block -->
                <div id="empty-state" class="hidden bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-blue-50 text-blue-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                        <i class="ph-bold ph-certificate"></i>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบข้อมูลตามเงื่อนไข</h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1" id="empty-desc">
                        ไม่พบข้อมูลนักศึกษาที่ตรงกับตัวกรองหรือคำค้นหาที่ระบุ
                    </p>
                </div>

                <!-- Pagination -->
                <div id="pagination" class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 flex items-center justify-between shadow-xs hidden">
                    <button type="button" id="btn-prev" class="px-4 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-xs sm:text-sm transition-colors disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5">
                        <i class="ph-bold ph-caret-left"></i>
                        <span>ก่อนหน้า</span>
                    </button>
                    <span class="text-xs sm:text-sm font-semibold text-slate-600 font-mono" id="page-info">แสดง 0 ถึง 0 จาก 0 รายการ</span>
                    <button type="button" id="btn-next" class="px-4 py-2 rounded-xl border border-slate-200 bg-slate-50 hover:bg-slate-100 text-slate-700 font-semibold text-xs sm:text-sm transition-colors disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5">
                        <span>ถัดไป</span>
                        <i class="ph-bold ph-caret-right"></i>
                    </button>
                </div>

            </div>
        </main>
    </div>

    <!-- Activity Details Modal -->
    <div id="activityModal" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[100] hidden flex items-center justify-center p-3 sm:p-4 opacity-0 transition-opacity duration-300">
        <div class="bg-white rounded-3xl shadow-2xl w-full max-w-2xl transform scale-95 transition-transform duration-300 flex flex-col max-h-[92vh] overflow-hidden border border-slate-100">
            <!-- Modal Header -->
            <div class="px-5 py-4 sm:px-6 sm:py-5 border-b border-slate-100 flex items-center justify-between shrink-0 bg-slate-50/80">
                <div class="min-w-0 pr-2">
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 truncate" id="modalStudentName">ชื่อนักศึกษา</h3>
                    <p class="text-xs text-slate-500 font-mono mt-0.5" id="modalStudentInfo">รหัสนักศึกษา • สาขา</p>
                </div>
                <button type="button" onclick="closeActivityDetails()" class="w-8 h-8 flex items-center justify-center rounded-xl bg-white hover:bg-slate-200 text-slate-400 hover:text-slate-600 transition-colors shrink-0">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>
            
            <!-- Modal Body (Scrollable) -->
            <div class="p-4 sm:p-6 overflow-y-auto flex-1 custom-scrollbar space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 pb-2 border-b border-slate-100">
                    <h4 class="font-bold text-slate-800 text-xs sm:text-sm flex items-center gap-2">
                        <i class="ph-bold ph-list-checks text-blue-600"></i>
                        <span>กิจกรรมที่เข้าร่วมแล้ว</span>
                    </h4>
                    <div class="flex items-center gap-2">
                        <select id="modalYearFilter" onchange="renderModalActivities()" class="px-3 py-1.5 bg-slate-50 border border-slate-200 rounded-xl text-xs font-medium focus:outline-none focus:border-blue-500 text-slate-700 cursor-pointer shadow-2xs">
                            <option value="all">รวมทั้งหมด 3 ปี</option>
                            <option value="1">เฉพาะปี 1</option>
                            <option value="2">เฉพาะปี 2</option>
                            <option value="3">เฉพาะปี 3</option>
                        </select>
                        <span class="text-xs font-bold font-mono bg-blue-50 text-blue-700 px-2.5 py-1 rounded-lg border border-blue-200" id="modalTotalActivities">รวม 0 กิจกรรม</span>
                    </div>
                </div>
                
                <div id="modalActivitiesList" class="space-y-3">
                    <!-- Activities will be injected here -->
                </div>
            </div>
            
            <!-- Modal Footer -->
            <div class="px-4 py-3.5 sm:px-6 sm:py-4 border-t border-slate-100 bg-slate-50/90 rounded-b-3xl shrink-0 flex flex-col-reverse sm:flex-row justify-end items-stretch sm:items-center gap-2.5">
                <button type="button" onclick="closeActivityDetails()" class="w-full sm:w-auto px-5 py-2.5 bg-white border border-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl hover:bg-slate-100 transition-colors flex items-center justify-center shadow-2xs">
                    ปิดหน้าต่าง
                </button>
                <button type="button" id="btnToggleAllowOther" onclick="toggleAllowOther()" class="w-full sm:w-auto px-4 py-2.5 bg-amber-600 text-white font-semibold text-xs sm:text-sm rounded-xl hover:bg-amber-700 transition-all flex items-center justify-center gap-1.5 shadow-md shadow-amber-600/20" style="display:none;">
                    <i class="ph-bold ph-shield-check text-base" id="iconToggleAllowOther"></i> 
                    <span id="textToggleAllowOther">อนุมัตินับรวมกิจกรรมอื่นๆ (ปิดอยู่)</span>
                </button>
                <button type="button" id="btnPrintTranscript" class="w-full sm:w-auto px-5 py-2.5 bg-indigo-600 text-white font-semibold text-xs sm:text-sm rounded-xl hover:bg-indigo-700 transition-colors flex items-center justify-center gap-1.5 shadow-md shadow-indigo-600/20">
                    <i class="ph-bold ph-printer text-base"></i>
                    <span>พิมพ์หนังสือรับรอง</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Interactive JavaScript -->
    <script>
        let allData = [];
        let filteredData = [];
        let currentPage = 1;
        const itemsPerPage = 10;

        function escapeHTML(str) {
            if (typeof str !== 'string') return '';
            return str.replace(/[&<>'"]/g,
                tag => ({
                    '&': '&amp;',
                    '<': '&lt;',
                    '>': '&gt;',
                    "'": '&#39;',
                    '"': '&quot;'
                }[tag])
            );
        }

        // Load Data from API
        async function loadReportData(isManualRefresh = false) {
            const refreshIcon = document.getElementById('refreshIcon');
            if (refreshIcon) refreshIcon.classList.add('animate-spin');

            try {
                const response = await fetch('api_eligibility.php');
                const result = await response.json();
                
                if (result.success) {
                    allData = result.data || [];
                    
                    // Normalize Majors
                    function resolveCanonicalMajor(val) {
                        const raw = (val || '').trim();
                        if (!raw) return '';
                        if (raw.includes('วิศวกรรมคอมพิวเตอร์') || raw.includes('วิศวกรรมคอม')) return 'วิศวกรรมคอมพิวเตอร์';
                        if (raw.includes('วิทยาการคอมพิวเตอร์') || raw.includes('วิทยาการคอม')) return 'วิทยาการคอมพิวเตอร์';
                        if (raw.includes('เทคโนโลยีสารสนเทศ') || raw.includes('เทคโนโลยีสานสนเทศ') || raw.toUpperCase() === 'IT') return 'เทคโนโลยีสารสนเทศ';
                        if (raw.includes('เทคโนโลยีดิจิทัลเพื่อธุรกิจ') || raw.includes('คอมพิวเตอร์ธุรกิจ')) return 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ';
                        if (raw.includes('เทคโนโลยีสื่อดิจิทัล')) return 'เทคโนโลยีสื่อดิจิทัล';
                        if (raw.includes('สื่อศิลปะและการออกแบบ') || raw.includes('ศิลปะและการออกแบบ') || raw.includes('สื่อกราฟิกดีไซน์') || raw.includes('กราฟิกดีไซน์')) return 'สื่อศิลปะและการออกแบบ';
                        return raw;
                    }

                    allData.forEach(item => {
                        item.original_major = item.major;
                        item.major = resolveCanonicalMajor(item.major);
                    });

                    // FILTER: Keep only Digital Technology Faculty majors
                    const allowedMajors = [
                        'วิศวกรรมคอมพิวเตอร์',
                        'วิทยาการคอมพิวเตอร์',
                        'เทคโนโลยีสารสนเทศ',
                        'เทคโนโลยีดิจิทัลเพื่อธุรกิจ',
                        'เทคโนโลยีสื่อดิจิทัล',
                        'สื่อศิลปะและการออกแบบ',
                        'กราฟิกดีไซน์'
                    ];
                    
                    allData = allData.filter(item => allowedMajors.includes(item.major));
                    
                    populateMajorFilter();
                    renderMajorSummary();
                    applyFilters();

                    if (isManualRefresh) {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'top-end',
                            showConfirmButton: false,
                            timer: 1500
                        });
                        Toast.fire({
                            icon: 'success',
                            title: 'อัปเดตข้อมูลล่าสุดเรียบร้อย'
                        });
                    }
                } else {
                    document.getElementById('report-tbody').innerHTML = `
                        <tr>
                            <td colspan="8" class="p-8 text-center text-rose-500 font-medium bg-rose-50">
                                <i class="ph-fill ph-warning-circle text-2xl mb-1"></i><br>
                                เกิดข้อผิดพลาด: ${escapeHTML(result.message)}
                            </td>
                        </tr>`;
                    document.getElementById('report-mobile-cards').innerHTML = `
                        <div class="p-6 text-center text-rose-500 font-medium bg-white rounded-2xl border border-rose-200">
                            <i class="ph-fill ph-warning-circle text-2xl mb-1"></i><br>
                            เกิดข้อผิดพลาด: ${escapeHTML(result.message)}
                        </div>`;
                }
            } catch (error) {
                console.error("Error loading data:", error);
                document.getElementById('report-tbody').innerHTML = `
                    <tr>
                        <td colspan="8" class="p-8 text-center text-rose-500 font-medium bg-rose-50">
                            <i class="ph-fill ph-warning-circle text-2xl mb-1"></i><br>
                            ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้
                        </td>
                    </tr>`;
                document.getElementById('report-mobile-cards').innerHTML = `
                    <div class="p-6 text-center text-rose-500 font-medium bg-white rounded-2xl border border-rose-200">
                        <i class="ph-fill ph-warning-circle text-2xl mb-1"></i><br>
                        ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้
                    </div>`;
            } finally {
                if (refreshIcon) {
                    setTimeout(() => refreshIcon.classList.remove('animate-spin'), 400);
                }
            }
        }

        function populateMajorFilter() {
            const majors = [...new Set(allData.map(item => item.major))].filter(Boolean).sort();
            const select = document.getElementById('filterMajor');
            const currentVal = select.value;
            select.innerHTML = '<option value="">ทุกสาขาวิชา</option>';
            majors.forEach(m => {
                const option = document.createElement('option');
                option.value = m;
                option.textContent = m;
                if (m === currentVal) option.selected = true;
                select.appendChild(option);
            });
        }

        function filterByQuickStatus(statusVal) {
            document.getElementById('filterStatus').value = statusVal;
            applyFilters();
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            applyFilters();
            document.getElementById('searchInput').focus();
        }

        function applyFilters() {
            const search = document.getElementById('searchInput').value.toLowerCase().trim();
            const major = document.getElementById('filterMajor').value;
            const year = document.getElementById('filterYear').value;
            const status = document.getElementById('filterStatus').value;

            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) clearBtn.classList.toggle('hidden', search.length === 0);

            filteredData = allData.filter(item => {
                const matchSearch = search === '' || 
                                    (item.student_id && item.student_id.toLowerCase().includes(search)) || 
                                    (item.full_name && item.full_name.toLowerCase().includes(search));
                const matchMajor = major === '' || item.major === major;
                const matchYear = year === '' || (item.year_level && item.year_level.includes(year));
                
                let matchStatus = true;
                if (status === 'passed') matchStatus = item.is_passed === true;
                if (status === 'failed') matchStatus = item.is_passed === false;

                return matchSearch && matchMajor && matchYear && matchStatus;
            });

            updateStats();
            currentPage = 1;
            renderTable();
        }

        function updateStats() {
            document.getElementById('stat-total').textContent = filteredData.length.toLocaleString();
            document.getElementById('stat-passed').textContent = filteredData.filter(i => i.is_passed).length.toLocaleString();
            document.getElementById('stat-failed').textContent = filteredData.filter(i => !i.is_passed).length.toLocaleString();
        }

        function renderMajorSummary() {
            const container = document.getElementById('major-summary-container');
            const majors = [...new Set(allData.map(item => item.major))].filter(Boolean).sort();
            
            if(majors.length === 0) {
                container.innerHTML = '<div class="col-span-full p-6 bg-white rounded-2xl border border-slate-200 text-center text-slate-400 text-sm">ไม่มีข้อมูลสาขาวิชา</div>';
                return;
            }

            let html = '';

            majors.forEach(major => {
                const students = allData.filter(i => i.major === major);
                const passed = students.filter(i => i.is_passed).length;
                const failed = students.length - passed;
                const passedPct = Math.round((passed / (students.length || 1)) * 100);

                // Calculate Year Breakdown
                const years = [...new Set(students.map(s => s.year_level))].sort();
                let yearHtml = '<div class="mt-2.5 space-y-1">';
                years.forEach(yr => {
                    const yrStudents = students.filter(s => s.year_level === yr);
                    const yrPassed = yrStudents.filter(s => s.is_passed).length;
                    const yrFailed = yrStudents.length - yrPassed;
                    yearHtml += `
                        <div onclick="event.stopPropagation(); document.getElementById('filterMajor').value='${escapeHTML(major)}'; document.getElementById('filterYear').value='${escapeHTML(yr)}'; applyFilters();" 
                             class="flex justify-between items-center text-xs py-1.5 px-2.5 rounded-xl bg-slate-50 hover:bg-blue-50 border border-slate-100 hover:border-blue-200 cursor-pointer transition-all group/yr">
                            <span class="font-medium text-slate-700 group-hover/yr:text-blue-700 transition-colors text-[11px]">${escapeHTML(yr)} <span class="text-slate-400 font-normal">(${yrStudents.length})</span></span>
                            <div class="flex items-center gap-1 font-mono text-[10px]">
                                <span class="inline-flex items-center gap-0.5 bg-emerald-100/70 text-emerald-800 px-1.5 py-0.5 rounded-md font-bold"><i class="ph-bold ph-check"></i>${yrPassed}</span>
                                <span class="inline-flex items-center gap-0.5 bg-rose-100/70 text-rose-800 px-1.5 py-0.5 rounded-md font-bold"><i class="ph-bold ph-x"></i>${yrFailed}</span>
                            </div>
                        </div>
                    `;
                });
                yearHtml += '</div>';

                html += `
                <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all cursor-pointer group flex flex-col justify-between"
                     onclick="document.getElementById('filterMajor').value='${escapeHTML(major)}'; document.getElementById('filterYear').value=''; applyFilters();">
                    
                    <div>
                        <div class="mb-3">
                            <h3 class="font-bold text-slate-900 text-sm truncate group-hover:text-blue-600 transition-colors" title="${escapeHTML(major)}">${escapeHTML(major)}</h3>
                            <p class="text-[11px] text-slate-400 mt-0.5">นักศึกษาทั้งหมด <strong class="text-slate-700 font-outfit text-xs">${students.length}</strong> คน</p>
                        </div>

                        <!-- Mini Stats Grid -->
                        <div class="grid grid-cols-2 gap-2 mb-3">
                            <div class="bg-emerald-50 rounded-xl p-2.5 text-center border border-emerald-100">
                                <span class="text-[10px] font-bold text-emerald-700 uppercase tracking-wider block">ผ่าน</span>
                                <span class="text-lg font-extrabold text-emerald-700 font-outfit leading-none mt-1 block">${passed}</span>
                            </div>
                            <div class="bg-rose-50 rounded-xl p-2.5 text-center border border-rose-100">
                                <span class="text-[10px] font-bold text-rose-700 uppercase tracking-wider block">ไม่ผ่าน</span>
                                <span class="text-lg font-extrabold text-rose-700 font-outfit leading-none mt-1 block">${failed}</span>
                            </div>
                        </div>

                        <div class="w-full bg-slate-100 rounded-full h-2 mb-2 overflow-hidden">
                            <div class="bg-gradient-to-r from-emerald-500 to-teal-400 h-2 rounded-full transition-all duration-700" style="width: ${passedPct}%"></div>
                        </div>
                    </div>
                    
                    <div class="pt-1 border-t border-slate-100">
                        ${yearHtml}
                    </div>
                </div>
                `;
            });
            container.innerHTML = html;
        }

        // Render Desktop Table and Mobile Cards
        function renderTable() {
            const tbody = document.getElementById('report-tbody');
            const mobileCards = document.getElementById('report-mobile-cards');
            const emptyState = document.getElementById('empty-state');
            const desktopTableWrapper = document.getElementById('desktop-table-container');
            const pagination = document.getElementById('pagination');

            const totalPages = Math.ceil(filteredData.length / itemsPerPage) || 1;
            
            if (filteredData.length === 0) {
                tbody.innerHTML = '';
                mobileCards.innerHTML = '';
                emptyState.classList.remove('hidden');
                if (desktopTableWrapper) desktopTableWrapper.classList.add('md:hidden');
                pagination.classList.add('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            if (desktopTableWrapper) desktopTableWrapper.classList.remove('md:hidden');
            pagination.classList.remove('hidden');

            const start = (currentPage - 1) * itemsPerPage;
            const end = Math.min(start + itemsPerPage, filteredData.length);
            const paginated = filteredData.slice(start, end);

            document.getElementById('page-info').textContent = `แสดง ${start + 1} ถึง ${end} จาก ${filteredData.length} รายการ`;
            document.getElementById('btn-prev').disabled = currentPage === 1;
            document.getElementById('btn-next').disabled = currentPage === totalPages;

            let tableHtml = '';
            let mobileHtml = '';

            paginated.forEach(student => {
                const isPassed = student.is_passed === true;
                
                // Badge Logic for Mandatory
                const mandPass = student.total_mandatory_equivalent >= student.mandatory_required;
                const mandClass = mandPass ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200';
                const mandSubtext = student.substituted_mandatory > 0 ? `<br><span class="text-[10px] text-emerald-600 font-normal">(ชดเชย +${student.substituted_mandatory})</span>` : '';
                
                // Badge Logic for Elective
                const elecPass = student.elective_completed >= student.elective_required;
                const elecClass = elecPass ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-rose-50 text-rose-700 border-rose-200';
                
                // Other Activities Count
                const otherCount = student.activities ? student.activities.filter(a => a.category === 'other' || !a.category).length : 0;

                // Status Badge
                const statusBadge = isPassed 
                    ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-xs font-bold">
                         <i class="ph-bold ph-check"></i>
                         <span>ผ่านเกณฑ์</span>
                       </span>`
                    : `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-xs font-bold">
                         <i class="ph-bold ph-x"></i>
                         <span>ยังไม่ผ่านเกณฑ์</span>
                       </span>`;

                // 1. Desktop Table Row
                tableHtml += `
                    <tr class="hover:bg-slate-50/80 transition-colors group">
                        <td class="py-4 px-4 font-mono font-bold text-xs text-slate-900 whitespace-nowrap">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 border border-slate-200">
                                ${escapeHTML(student.student_id)}
                            </span>
                        </td>
                        <td class="py-4 px-5">
                            <div class="font-bold text-slate-900 text-xs sm:text-sm">${escapeHTML(student.full_name)}</div>
                        </td>
                        <td class="py-4 px-5 whitespace-nowrap">
                            <div class="font-semibold text-blue-700 text-xs">${escapeHTML(student.major)}</div>
                            <div class="text-[11px] text-slate-400 mt-0.5">${escapeHTML(student.year_level)}</div>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs border ${mandClass}">
                                ${student.total_mandatory_equivalent} / ${student.mandatory_required}
                                ${mandSubtext}
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs border ${elecClass}">
                                ${student.elective_completed} / ${student.elective_required}
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <span class="inline-block px-2.5 py-1 rounded-lg font-mono font-bold text-xs bg-purple-50 text-purple-700 border border-purple-200">
                                ${otherCount}
                            </span>
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            ${statusBadge}
                        </td>
                        <td class="py-4 px-4 text-center whitespace-nowrap">
                            <button type="button" onclick="showActivityDetails('${escapeHTML(student.student_id)}')"
                                    class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all text-xs font-semibold inline-flex items-center gap-1 shadow-2xs"
                                    title="ดูรายการกิจกรรม">
                                <i class="ph-bold ph-list-magnifying-glass text-sm"></i>
                                <span>ดูประวัติ</span>
                            </button>
                        </td>
                    </tr>
                `;

                // 2. Mobile Card View
                mobileHtml += `
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs hover:shadow-sm transition-all space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div>
                                <h4 class="font-bold text-slate-900 text-sm leading-snug">${escapeHTML(student.full_name)}</h4>
                                <div class="flex items-center gap-1.5 mt-1">
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-mono font-bold text-[11px] border border-slate-200">
                                        ${escapeHTML(student.student_id)}
                                    </span>
                                    <span class="text-xs text-blue-700 font-medium truncate max-w-[170px]">${escapeHTML(student.major)} (${escapeHTML(student.year_level)})</span>
                                </div>
                            </div>
                            <div class="shrink-0">
                                ${statusBadge}
                            </div>
                        </div>

                        <!-- Activity Status Chips -->
                        <div class="grid grid-cols-3 gap-2 text-center text-xs">
                            <div class="p-2 rounded-xl border ${mandClass}">
                                <span class="text-[10px] uppercase font-bold tracking-wider block opacity-75">บังคับ</span>
                                <span class="font-mono font-bold text-xs mt-0.5 block">${student.total_mandatory_equivalent}/${student.mandatory_required}</span>
                            </div>
                            <div class="p-2 rounded-xl border ${elecClass}">
                                <span class="text-[10px] uppercase font-bold tracking-wider block opacity-75">เลือก</span>
                                <span class="font-mono font-bold text-xs mt-0.5 block">${student.elective_completed}/${student.elective_required}</span>
                            </div>
                            <div class="p-2 rounded-xl bg-purple-50 text-purple-700 border border-purple-200">
                                <span class="text-[10px] uppercase font-bold tracking-wider block opacity-75">อื่นๆ</span>
                                <span class="font-mono font-bold text-xs mt-0.5 block">${otherCount}</span>
                            </div>
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                            <button type="button" onclick="window.open('print_transcript.php?student_id=${escapeHTML(student.student_id)}', '_blank')"
                                    class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs transition-colors flex items-center gap-1">
                                <i class="ph-bold ph-printer"></i>
                                <span>พิมพ์หนังสือ</span>
                            </button>
                            <button type="button" onclick="showActivityDetails('${escapeHTML(student.student_id)}')"
                                    class="px-3.5 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs shadow-xs transition-all flex items-center gap-1">
                                <i class="ph-bold ph-list-magnifying-glass"></i>
                                <span>ดูประวัติกิจกรรม</span>
                            </button>
                        </div>
                    </div>
                `;
            });

            tbody.innerHTML = tableHtml;
            mobileCards.innerHTML = mobileHtml;
        }

        // Event Listeners for Filters
        document.getElementById('searchInput').addEventListener('input', applyFilters);
        document.getElementById('filterMajor').addEventListener('change', applyFilters);
        document.getElementById('filterYear').addEventListener('change', applyFilters);
        document.getElementById('filterStatus').addEventListener('change', applyFilters);
        
        document.getElementById('btn-prev').addEventListener('click', () => {
            if (currentPage > 1) { 
                currentPage--; 
                renderTable(); 
            }
        });
        document.getElementById('btn-next').addEventListener('click', () => {
            const totalPages = Math.ceil(filteredData.length / itemsPerPage);
            if (currentPage < totalPages) { 
                currentPage++; 
                renderTable(); 
            }
        });

        // Modal Functions
        let currentModalStudentId = null;
        function showActivityDetails(studentId) {
            currentModalStudentId = studentId;
            const student = allData.find(s => s.student_id === studentId);
            if (!student) return;

            document.getElementById('modalStudentName').textContent = student.full_name;
            document.getElementById('modalStudentInfo').textContent = `${student.student_id} • ${student.major} (${student.year_level})`;
            
            // Set Print Button link
            document.getElementById('btnPrintTranscript').onclick = function() {
                window.open('print_transcript.php?student_id=' + studentId, '_blank');
            };

            // Reset dropdown
            const prefix = parseInt(student.student_id.substring(0, 2), 10);
            let startYear = 1;
            if (prefix === 68) startYear = 2;
            else if (prefix <= 67 && prefix > 0) startYear = 3;
            
            const yearFilter = document.getElementById('modalYearFilter');
            if (yearFilter) {
                let optionsHtml = '<option value="all">รวมทั้งหมด 3 ปี</option>';
                
                let maxYear = 3;
                if (student.year_level && student.year_level.includes('ปี ')) {
                    let parsedYear = parseInt(student.year_level.replace('ปี ', ''));
                    if (!isNaN(parsedYear)) {
                        maxYear = parsedYear > 3 ? 3 : parsedYear;
                    }
                }
                for (let y = startYear; y <= maxYear; y++) {
                    optionsHtml += `<option value="${y}">เฉพาะปี ${y}</option>`;
                }
                yearFilter.innerHTML = optionsHtml;
                yearFilter.value = 'all';
            }

            renderModalActivities();

            document.getElementById('activityModal').classList.remove('hidden');
              
            // Handle Allow Other Button visibility
            const btnAllow = document.getElementById('btnToggleAllowOther');
            const textAllow = document.getElementById('textToggleAllowOther');
            if (btnAllow && textAllow) {
                btnAllow.style.display = 'flex';
                if (student.allow_other_as_elective) {
                    textAllow.innerText = 'ยกเลิกการนับรวมกิจกรรมอื่นๆ (เปิดอยู่)';
                    btnAllow.className = 'w-full sm:w-auto px-4 py-2.5 bg-slate-700 hover:bg-slate-800 text-white font-semibold text-xs sm:text-sm rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-md shadow-slate-700/20';
                    const icon = document.getElementById('iconToggleAllowOther');
                    if(icon) icon.className = 'ph-bold ph-shield-x text-base';
                } else {
                    textAllow.innerText = 'อนุมัตินับรวมกิจกรรมอื่นๆ (ปิดอยู่)';
                    btnAllow.className = 'w-full sm:w-auto px-4 py-2.5 bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs sm:text-sm rounded-xl transition-all flex items-center justify-center gap-1.5 shadow-md shadow-amber-600/20';
                    const icon = document.getElementById('iconToggleAllowOther');
                    if(icon) icon.className = 'ph-bold ph-shield-check text-base';
                }
            }

            setTimeout(() => {
                document.getElementById('activityModal').classList.remove('opacity-0');
                document.getElementById('activityModal').children[0].classList.remove('scale-95');
            }, 10);
        }

        function toggleAllowOther() {
            if (!currentModalStudentId) return;
            
            const student = allData.find(s => s.student_id === currentModalStudentId);
            if (!student) return;
            
            const isCurrentlyAllowed = student.allow_other_as_elective ? true : false;
            const newValue = isCurrentlyAllowed ? 0 : 1;
            const text = isCurrentlyAllowed ? 'ยกเลิกการนับรวมกิจกรรมอื่นๆ' : 'อนุมัตินับรวมกิจกรรมอื่นๆ';
            
            Swal.fire({
                title: 'ยืนยันการดำเนินการ',
                text: `คุณต้องการ${text} ใช่หรือไม่?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ตกลง',
                cancelButtonText: 'ยกเลิก'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    try {
                        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || <?= json_encode(function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '')) ?>;
                        const fd = new FormData();
                        fd.append('student_id', currentModalStudentId);
                        fd.append('allow', newValue);
                        if (csrfToken) fd.append('csrf_token', csrfToken);
                        
                        const res = await fetch('api_toggle_allow_other.php', {
                            method: 'POST',
                            headers: csrfToken ? { 'X-CSRF-TOKEN': csrfToken } : {},
                            body: fd
                        });
                        const resData = await res.json();
                        
                        if (resData.success) {
                            Swal.fire({
                                title: 'สำเร็จ',
                                text: resData.message,
                                icon: 'success',
                                timer: 1500,
                                showConfirmButton: false
                            });
                            await loadReportData();
                            showActivityDetails(currentModalStudentId);
                        } else {
                            Swal.fire('ข้อผิดพลาด', resData.message || 'ไม่สามารถอัปเดตได้', 'error');
                        }
                    } catch (e) {
                        Swal.fire('ข้อผิดพลาด', 'การเชื่อมต่อขัดข้อง', 'error');
                    }
                }
            });
        }

        function renderModalActivities() {
            if (!currentModalStudentId) return;
            const student = allData.find(s => s.student_id === currentModalStudentId);
            if (!student) return;
            
            const listContainer = document.getElementById('modalActivitiesList');
            const yearFilter = document.getElementById('modalYearFilter') ? document.getElementById('modalYearFilter').value : 'all';
            
            if (student.activities && student.activities.length > 0) {
                let filteredActivities = student.activities;
                if (yearFilter !== 'all') {
                    filteredActivities = student.activities.filter(a => a.req_year == yearFilter);
                }
                
                document.getElementById('modalTotalActivities').textContent = `รวม ${filteredActivities.length} กิจกรรม`;

                const mandatoryActs = filteredActivities.filter(a => a.category === 'mandatory');
                const electiveActs = filteredActivities.filter(a => a.category === 'elective');
                const otherActs = filteredActivities.filter(a => a.category === 'other' || !a.category);

                let html = '';

                if (mandatoryActs.length > 0) {
                    html += `<div class="mb-4">
                        <h5 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>กิจกรรมบังคับ (${mandatoryActs.length})</span>
                        </h5>
                        <div class="space-y-2">
                            ${mandatoryActs.map((act, index) => `
                                <div class="flex items-start gap-3 p-3 rounded-xl border border-emerald-100 bg-emerald-50/40">
                                    <div class="bg-emerald-100 text-emerald-800 font-bold w-6 h-6 rounded-lg flex items-center justify-center shrink-0 text-xs font-mono">${index + 1}</div>
                                    <p class="font-medium text-emerald-950 text-xs sm:text-sm mt-0.5 leading-relaxed">${escapeHTML(act.title)}</p>
                                </div>
                            `).join('')}
                        </div>
                    </div>`;
                }

                if (electiveActs.length > 0) {
                    html += `<div class="mb-4">
                        <h5 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                            <span>กิจกรรมเลือก (${electiveActs.length})</span>
                        </h5>
                        <div class="space-y-2">
                            ${electiveActs.map((act, index) => `
                                <div class="flex items-start gap-3 p-3 rounded-xl border border-blue-100 bg-blue-50/40">
                                    <div class="bg-blue-100 text-blue-800 font-bold w-6 h-6 rounded-lg flex items-center justify-center shrink-0 text-xs font-mono">${index + 1}</div>
                                    <p class="font-medium text-blue-950 text-xs sm:text-sm mt-0.5 leading-relaxed">${escapeHTML(act.title)}</p>
                                </div>
                            `).join('')}
                        </div>
                    </div>`;
                }

                if (otherActs.length > 0) {
                    html += `<div class="mb-4">
                        <h5 class="text-xs font-bold text-slate-500 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-purple-500"></span>
                            <span>กิจกรรมอื่นๆ (${otherActs.length})</span>
                        </h5>
                        <div class="space-y-2">
                            ${otherActs.map((act, index) => `
                                <div class="flex items-start gap-3 p-3 rounded-xl border border-slate-200 bg-slate-50/60">
                                    <div class="bg-purple-100 text-purple-800 font-bold w-6 h-6 rounded-lg flex items-center justify-center shrink-0 text-xs font-mono">${index + 1}</div>
                                    <p class="font-medium text-slate-800 text-xs sm:text-sm mt-0.5 leading-relaxed">${escapeHTML(act.title)}</p>
                                </div>
                            `).join('')}
                        </div>
                    </div>`;
                }

                if (html === '') {
                    listContainer.innerHTML = `<div class="text-center py-10 bg-slate-50 rounded-2xl border border-slate-200">
                        <i class="ph-bold ph-ghost text-3xl text-slate-400 mb-2"></i>
                        <p class="text-slate-500 font-medium text-xs">ไม่มีกิจกรรมในชั้นปีที่เลือก</p>
                    </div>`;
                } else {
                    listContainer.innerHTML = html;
                }

            } else {
                document.getElementById('modalTotalActivities').textContent = `รวม 0 กิจกรรม`;
                listContainer.innerHTML = `<div class="text-center py-10 bg-slate-50 rounded-2xl border border-slate-200">
                    <i class="ph-bold ph-ghost text-3xl text-slate-400 mb-2"></i>
                    <p class="text-slate-500 font-medium text-xs">ยังไม่มีประวัติการเข้าร่วมกิจกรรม</p>
                </div>`;
            }
        }

        function closeActivityDetails() {
            const modal = document.getElementById('activityModal');
            modal.classList.add('opacity-0');
            modal.querySelector('div').classList.add('scale-95');
            setTimeout(() => {
                modal.classList.add('hidden');
            }, 300);
        }

        // Close modal on Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !document.getElementById('activityModal').classList.contains('hidden')) {
                closeActivityDetails();
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', () => loadReportData(false));
    </script>
</body>

</html>

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการเข้าร่วมกิจกรรม | DIGIT Admin</title>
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
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-indigo-600 to-purple-600 flex items-center justify-center text-white shadow-xs">
                        <i class="ph-bold ph-clock-counter-clockwise text-base"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">ประวัติกิจกรรม</span>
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
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-tr from-indigo-600 to-purple-600 text-white flex items-center justify-center text-xl sm:text-2xl shadow-md shadow-indigo-500/20 shrink-0">
                            <i class="ph-bold ph-clock-counter-clockwise"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">ประวัติการเข้าร่วมกิจกรรม</h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-indigo-100 text-indigo-800 font-bold text-[11px] border border-indigo-200 hidden sm:inline-block">Activity History</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">ค้นหา ดูรายชื่อผู้เข้าร่วม และจัดการนำเข้าประวัติกิจกรรมย้อนหลัง</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                        <button type="button" onclick="toggleImportForm()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2">
                            <i class="ph-bold ph-file-xls"></i>
                            <span>นำเข้าประวัติ Excel</span>
                        </button>
                        <button type="button" onclick="deleteAllHistoryActivities()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 text-xs sm:text-sm font-semibold rounded-xl transition-all flex items-center gap-2 shadow-2xs">
                            <i class="ph-bold ph-trash"></i>
                            <span class="hidden sm:inline">ล้างประวัติทั้งหมด</span>
                            <span class="sm:hidden">ล้างทั้งหมด</span>
                        </button>
                        <button type="button" onclick="loadActivities(true)" class="p-2 sm:px-3 sm:py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-all flex items-center gap-2" title="รีเฟรชข้อมูล">
                            <i class="ph-bold ph-arrows-clockwise text-indigo-600" id="refreshIcon"></i>
                            <span class="hidden sm:inline">รีเฟรช</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Metric Summary Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <!-- 1. Total History Activities -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-indigo-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">กิจกรรมทั้งหมด</span>
                            <div class="w-8 h-8 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-calendar-check"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-indigo-600 font-outfit" id="stat-total-activities">0</span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </div>

                    <!-- 2. Total Participants -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-purple-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ผู้เข้าร่วมสะสม</span>
                            <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-users"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-purple-600 font-outfit" id="stat-total-participants">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 3. Avg Participants -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">เฉลี่ย / กิจกรรม</span>
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-chart-bar"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-emerald-600 font-outfit" id="stat-avg-participants">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 4. Max Participants in 1 Activity -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">สูงสุดต่อกิจกรรม</span>
                            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-trophy"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-amber-600 font-outfit" id="stat-max-participants">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>
                </div>

                <!-- Import Container (Collapsible) -->
                <div id="importContainer" class="hidden bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden transition-all duration-300">
                    <div class="p-4 sm:p-6 border-b border-slate-100 flex items-center justify-between bg-emerald-50/50">
                        <div class="flex items-center gap-2.5">
                            <div class="w-9 h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg">
                                <i class="ph-bold ph-file-xls"></i>
                            </div>
                            <div>
                                <h2 class="text-base sm:text-lg font-bold text-slate-900">นำเข้าประวัติกิจกรรม (Excel)</h2>
                                <p class="text-xs text-slate-500">นำเข้าข้อมูลการเข้าร่วมกิจกรรมย้อนหลังเข้าสู่ระบบ</p>
                            </div>
                        </div>
                        <button type="button" onclick="toggleImportForm()" class="w-8 h-8 flex items-center justify-center rounded-xl bg-white hover:bg-slate-100 text-slate-400 hover:text-slate-600 transition-colors">
                            <i class="ph-bold ph-x text-base"></i>
                        </button>
                    </div>
                    <div class="p-4 sm:p-6 space-y-4">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-3 p-3.5 bg-slate-50 rounded-2xl border border-slate-200/80">
                            <div class="text-xs text-slate-600">
                                <span class="font-bold text-slate-700">รูปแบบคอลัมน์ Excel:</span><br>
                                <code class="bg-white border border-slate-200 text-indigo-700 px-2 py-0.5 rounded mt-1 inline-block text-[11px] font-mono break-all">
                                    เวลาลงทะเบียน, ชื่อกิจกรรม, รหัสนักศึกษา, บัตรประชาชน, ชื่อ-นามสกุล, คณะ, สาขาวิชา
                                </code>
                            </div>
                            <a href="download_template.php" class="self-start md:self-center px-3.5 py-2 bg-white text-indigo-600 hover:bg-indigo-50 border border-indigo-200 font-semibold rounded-xl text-xs transition-all flex items-center gap-1.5 shrink-0 shadow-2xs">
                                <i class="ph-bold ph-download-simple"></i>
                                <span>ดาวน์โหลดไฟล์ตัวอย่าง</span>
                            </a>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <input type="file" id="excelFile" accept=".xlsx,.xls,.xlsm" class="flex-1 text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-700 hover:file:bg-emerald-200 transition-colors bg-slate-50 border border-slate-200 rounded-xl p-1">
                            <button type="button" onclick="processHistoryExcel()" id="btn-process-excel" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-2 whitespace-nowrap">
                                <i class="ph-bold ph-upload-simple"></i>
                                <span>นำเข้าข้อมูล Excel</span>
                            </button>
                        </div>
                        <div id="importStatus" class="text-xs sm:text-sm font-semibold hidden p-3 rounded-xl"></div>
                    </div>
                </div>

                <!-- Filter & Search Toolbar Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                    <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
                        <!-- Search Box -->
                        <div class="relative flex-1">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="searchInput" oninput="filterActivities()"
                                   placeholder="ค้นหาชื่อกิจกรรม หรือ สถานที่จัดกิจกรรม..."
                                   class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-indigo-500 focus:bg-white focus:ring-2 focus:ring-indigo-100 transition-all">
                            <button type="button" onclick="clearSearch()" id="clearSearchBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <i class="ph-bold ph-x text-sm"></i>
                            </button>
                        </div>
                        
                        <!-- Counter -->
                        <div class="text-xs text-slate-500 font-medium shrink-0 self-end sm:self-center">
                            พบกิจกรรม: <strong class="text-indigo-600 font-bold font-outfit" id="totalHistoryCount">0</strong> รายการ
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
                                    <th class="py-4 px-5">ชื่อกิจกรรม & สถานที่</th>
                                    <th class="py-4 px-5 w-44">วันที่ / เวลา</th>
                                    <th class="py-4 px-5 w-36 text-center">จำนวนผู้เข้าร่วม</th>
                                    <th class="py-4 px-5 w-40 text-center">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="admin-activity-tbody" class="text-sm divide-y divide-slate-100 bg-white">
                                <tr>
                                    <td colspan="4" class="py-16 text-center text-slate-400">
                                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-indigo-500 mb-2"></i>
                                        <p class="text-xs text-slate-500 font-medium">กำลังโหลดประวัติกิจกรรม...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Mobile & Tablet Card View (md:hidden) -->
                <div id="history-mobile-cards" class="md:hidden space-y-3">
                    <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-indigo-500 mb-2"></i>
                        <p class="text-xs text-slate-500 font-medium">กำลังโหลดประวัติกิจกรรม...</p>
                    </div>
                </div>

                <!-- Empty State Block -->
                <div id="empty-state" class="hidden bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                        <i class="ph-bold ph-calendar-blank"></i>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบประวัติกิจกรรม</h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1" id="empty-desc">
                        ยังไม่มีข้อมูลประวัติกิจกรรมในระบบ หรือไม่พบผลลัพธ์ที่ตรงกับคำค้นหา
                    </p>
                </div>

                <!-- Pagination Controls -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 flex items-center justify-between shadow-xs hidden" id="paginationControls">
                    <button type="button" onclick="prevPage()" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5" id="btn-prev">
                        <i class="ph-bold ph-caret-left"></i>
                        <span>ก่อนหน้า</span>
                    </button>
                    <span class="text-xs sm:text-sm font-semibold text-slate-600 font-mono" id="pageInfo">หน้า 1 / 1</span>
                    <button type="button" onclick="nextPage()" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 transition-colors disabled:opacity-40 disabled:cursor-not-allowed flex items-center gap-1.5" id="btn-next">
                        <span>ถัดไป</span>
                        <i class="ph-bold ph-caret-right"></i>
                    </button>
                </div>

            </div>
        </main>
    </div>

    <!-- JavaScript Interactive Logic -->
    <script>
        const API_URL = '../../api/index.php';
        let allHistoryActivities = [];
        let filteredActivities = [];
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

        function toggleImportForm() {
            const container = document.getElementById('importContainer');
            container.classList.toggle('hidden');
        }

        // Load Activities from API
        async function loadActivities(isManualRefresh = false) {
            const tbody = document.getElementById('admin-activity-tbody');
            const mobileCards = document.getElementById('history-mobile-cards');
            const refreshIcon = document.getElementById('refreshIcon');

            if (refreshIcon) refreshIcon.classList.add('animate-spin');

            try {
                const fd = new FormData();
                fd.append('action', 'getHistoryActivities');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                
                if (result.success && Array.isArray(result.data)) {
                    allHistoryActivities = result.data;
                    updateStats();
                    filterActivities();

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
                    allHistoryActivities = [];
                    updateStats();
                    renderTable();
                }
            } catch(e) {
                console.error(e);
                tbody.innerHTML = `<tr><td colspan="4" class="p-10 text-center text-rose-500 font-medium">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`;
                mobileCards.innerHTML = `<div class="p-8 text-center text-rose-500 bg-white rounded-2xl border border-rose-200 font-medium">เกิดข้อผิดพลาดในการโหลดข้อมูล</div>`;
                document.getElementById('paginationControls').classList.add('hidden');
            } finally {
                if (refreshIcon) {
                    setTimeout(() => refreshIcon.classList.remove('animate-spin'), 400);
                }
            }
        }

        // Update KPI Summary Stats
        function updateStats() {
            const total = allHistoryActivities.length;
            let sumParticipants = 0;
            let maxParticipants = 0;

            allHistoryActivities.forEach(act => {
                const cnt = parseInt(act.participant_count, 10) || 0;
                sumParticipants += cnt;
                if (cnt > maxParticipants) maxParticipants = cnt;
            });

            const avgParticipants = total > 0 ? Math.round(sumParticipants / total) : 0;

            document.getElementById('stat-total-activities').textContent = total.toLocaleString();
            document.getElementById('stat-total-participants').textContent = sumParticipants.toLocaleString();
            document.getElementById('stat-avg-participants').textContent = avgParticipants.toLocaleString();
            document.getElementById('stat-max-participants').textContent = maxParticipants.toLocaleString();
        }

        // Search & Filter
        function filterActivities() {
            const term = document.getElementById('searchInput').value.toLowerCase().trim();
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) clearBtn.classList.toggle('hidden', term.length === 0);

            if (!term) {
                filteredActivities = [...allHistoryActivities];
            } else {
                filteredActivities = allHistoryActivities.filter(act => {
                    const title = String(act.title || '').toLowerCase();
                    const loc = String(act.location || '').toLowerCase();
                    return title.includes(term) || loc.includes(term);
                });
            }

            document.getElementById('totalHistoryCount').textContent = filteredActivities.length.toLocaleString();
            currentPage = 1;
            renderTable();
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            filterActivities();
            document.getElementById('searchInput').focus();
        }

        // Render Desktop Table and Mobile Cards
        function renderTable() {
            const tbody = document.getElementById('admin-activity-tbody');
            const mobileCards = document.getElementById('history-mobile-cards');
            const emptyState = document.getElementById('empty-state');
            const desktopTableWrapper = document.getElementById('desktop-table-container');
            const paginationControls = document.getElementById('paginationControls');

            const totalPages = Math.ceil(filteredActivities.length / itemsPerPage) || 1;
            
            if (filteredActivities.length === 0) {
                tbody.innerHTML = '';
                mobileCards.innerHTML = '';
                emptyState.classList.remove('hidden');
                if (desktopTableWrapper) desktopTableWrapper.classList.add('md:hidden');
                paginationControls.classList.add('hidden');
                return;
            }

            emptyState.classList.add('hidden');
            if (desktopTableWrapper) desktopTableWrapper.classList.remove('md:hidden');
            paginationControls.classList.remove('hidden');

            document.getElementById('pageInfo').innerText = `หน้า ${currentPage} / ${totalPages}`;
            document.getElementById('btn-prev').disabled = currentPage === 1;
            document.getElementById('btn-next').disabled = currentPage === totalPages;

            const start = (currentPage - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const paginatedData = filteredActivities.slice(start, end);

            let tableHtml = '';
            let mobileHtml = '';

            paginatedData.forEach(act => {
                const title = act.title || 'ไม่ระบุชื่อกิจกรรม';
                const location = act.location || 'ไม่ระบุสถานที่';
                const dateText = act.date || '-';
                const participantCount = parseInt(act.participant_count, 10) || 0;

                // 1. Desktop Table Row
                tableHtml += `
                <tr class="hover:bg-slate-50/80 transition-colors group">
                    <td class="py-4 px-5">
                        <div class="font-bold text-slate-900 text-xs sm:text-sm">${escapeHTML(title)}</div>
                        <div class="text-[11px] text-slate-400 font-medium flex items-center gap-1 mt-0.5">
                            <i class="ph-bold ph-map-pin text-slate-400"></i>
                            <span>${escapeHTML(location)}</span>
                        </div>
                    </td>
                    <td class="py-4 px-5 text-xs text-slate-600 whitespace-nowrap">
                        <div class="font-medium text-slate-800">${escapeHTML(dateText)}</div>
                    </td>
                    <td class="py-4 px-5 text-center whitespace-nowrap">
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-purple-50 text-purple-700 border border-purple-200">
                            <i class="ph-bold ph-users text-purple-500"></i>
                            <span class="font-bold font-outfit text-sm">${participantCount.toLocaleString()}</span>
                            <span class="text-[11px] text-purple-600">คน</span>
                        </div>
                    </td>
                    <td class="py-4 px-5 text-center whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1.5">
                            <a href="../activity/view.php?id=${act.id}"
                               class="px-3 py-1.5 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all text-xs font-semibold inline-flex items-center gap-1 shadow-2xs">
                                <i class="ph-bold ph-users-three"></i>
                                <span>ดูรายชื่อ</span>
                            </a>
                            <button type="button" onclick="deleteHistoryActivity(${act.id})"
                                    class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white transition-all flex items-center justify-center shadow-2xs"
                                    title="ลบกิจกรรม">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;

                // 2. Mobile Card View
                mobileHtml += `
                <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs hover:shadow-sm transition-all space-y-3">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <h4 class="font-bold text-slate-900 text-sm leading-snug">${escapeHTML(title)}</h4>
                            <p class="text-xs text-slate-400 flex items-center gap-1 mt-1">
                                <i class="ph-bold ph-map-pin text-slate-400 shrink-0"></i>
                                <span class="truncate">${escapeHTML(location)}</span>
                            </p>
                        </div>
                        <div class="shrink-0">
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-xl bg-purple-50 text-purple-700 border border-purple-200 font-outfit font-bold text-xs">
                                <i class="ph-bold ph-users text-purple-500"></i>
                                <span>${participantCount.toLocaleString()} คน</span>
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                        <span class="text-[11px] text-slate-400 flex items-center gap-1">
                            <i class="ph-bold ph-calendar text-slate-400"></i>
                            <span>${escapeHTML(dateText)}</span>
                        </span>
                        <div class="flex items-center gap-1.5">
                            <a href="../activity/view.php?id=${act.id}"
                               class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 font-semibold text-xs transition-colors flex items-center gap-1">
                                <i class="ph-bold ph-users-three"></i>
                                <span>ดูรายชื่อ</span>
                            </a>
                            <button type="button" onclick="deleteHistoryActivity(${act.id})"
                                    class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white transition-all flex items-center justify-center"
                                    title="ลบกิจกรรม">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>`;
            });

            tbody.innerHTML = tableHtml;
            mobileCards.innerHTML = mobileHtml;
        }

        function prevPage() { 
            if (currentPage > 1) { 
                currentPage--; 
                renderTable(); 
            } 
        }

        function nextPage() { 
            const totalPages = Math.ceil(filteredActivities.length / itemsPerPage); 
            if (currentPage < totalPages) { 
                currentPage++; 
                renderTable(); 
            } 
        }

        // Upload Excel Process
        async function processHistoryExcel() {
            const fileInput = document.getElementById('excelFile');
            const file = fileInput.files[0];
            const btn = document.getElementById('btn-process-excel');
            const statusDiv = document.getElementById('importStatus');

            if (!file) {
                Swal.fire({
                    icon: 'warning',
                    title: 'แจ้งเตือน',
                    text: 'กรุณาเลือกไฟล์ Excel (.xlsx, .xls) ที่ต้องการนำเข้า',
                    confirmButtonColor: '#2563eb'
                });
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> กำลังอัปโหลด...';
            statusDiv.classList.remove('hidden', 'text-rose-700', 'bg-rose-50', 'text-emerald-700', 'bg-emerald-50');
            statusDiv.classList.add('text-slate-600', 'bg-slate-50');
            statusDiv.innerText = 'กำลังประมวลผลไฟล์ Excel เข้าสู่ระบบ...';

            const fd = new FormData();
            fd.append('action', 'uploadHistoryExcel');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('excelFile', file);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                
                if (result.success) {
                    statusDiv.className = 'text-xs sm:text-sm font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 p-3 rounded-xl flex items-center gap-2';
                    statusDiv.innerHTML = `<i class="ph-bold ph-check-circle text-base"></i> <span>${result.message || 'นำเข้าข้อมูลเรียบร้อยแล้ว'}</span>`;
                    fileInput.value = '';
                    loadActivities();
                } else {
                    statusDiv.className = 'text-xs sm:text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl';
                    statusDiv.innerText = result.message || 'เกิดข้อผิดพลาดในการนำเข้าข้อมูล';
                }
            } catch(e) {
                statusDiv.className = 'text-xs sm:text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl';
                statusDiv.innerText = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="ph-bold ph-upload-simple"></i> <span>นำเข้าข้อมูล Excel</span>';
            }
        }

        // Delete All History Activities
        async function deleteAllHistoryActivities() {
            const res = await Swal.fire({
                title: 'ยืนยันการล้างประวัติทั้งหมด?',
                text: 'คุณแน่ใจหรือไม่ที่จะลบประวัติกิจกรรมทั้งหมด? ข้อมูลการเข้าร่วมทั้งหมดจะถูกลบและไม่สามารถกู้คืนได้อีก',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ใช่, ลบทั้งหมด',
                cancelButtonText: 'ยกเลิก'
            });

            if (!res.isConfirmed) return;

            const fd = new FormData();
            fd.append('action', 'deleteAllHistoryActivities');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            
            try {
                const response = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await response.json();
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: 'ล้างข้อมูลประวัติกิจกรรมทั้งหมดเรียบร้อยแล้ว',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadActivities();
                } else {
                    Swal.fire('ข้อผิดพลาด', result.message || 'เกิดข้อผิดพลาดในการลบข้อมูล', 'error');
                }
            } catch(e) {
                Swal.fire('แจ้งเตือน', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
            }
        }

        // Delete Single History Activity
        async function deleteHistoryActivity(id) {
            const res = await Swal.fire({
                title: 'ยืนยันการลบกิจกรรม?',
                text: 'คุณแน่ใจหรือไม่ที่จะลบกิจกรรมนี้? ข้อมูลการเข้าร่วมทั้งหมดในกิจกรรมนี้จะถูกลบไปด้วย',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ใช่, ลบกิจกรรม',
                cancelButtonText: 'ยกเลิก'
            });

            if (!res.isConfirmed) return;

            const fd = new FormData();
            fd.append('action', 'deleteActivity');
            fd.append('id', id);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const response = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await response.json();
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลบสำเร็จ',
                        text: 'ลบข้อมูลกิจกรรมเรียบร้อยแล้ว',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadActivities();
                } else {
                    Swal.fire('แจ้งเตือน', result.message || 'เกิดข้อผิดพลาดในการลบ', 'error');
                }
            } catch (error) {
                Swal.fire('แจ้งเตือน', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
            }
        }

        document.addEventListener('DOMContentLoaded', () => loadActivities(false));
    </script>
</body>

</html>

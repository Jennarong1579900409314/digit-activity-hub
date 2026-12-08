<?php
require_once '../../config/database.php';

$student_stats = [
    'total' => 0,
    'pdpa_accepted' => 0,
    'pdpa_pending' => 0,
    'majors_count' => 0
];

try {
    $row = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN pdpa_accepted = 1 THEN 1 ELSE 0 END) as pdpa_accepted,
        SUM(CASE WHEN pdpa_accepted = 0 OR pdpa_accepted IS NULL THEN 1 ELSE 0 END) as pdpa_pending,
        COUNT(DISTINCT major) as majors_count
        FROM students WHERE is_deleted = 0")->fetch(PDO::FETCH_ASSOC);
    if ($row) {
        $student_stats = [
            'total' => (int)($row['total'] ?? 0),
            'pdpa_accepted' => (int)($row['pdpa_accepted'] ?? 0),
            'pdpa_pending' => (int)($row['pdpa_pending'] ?? 0),
            'majors_count' => (int)($row['majors_count'] ?? 0)
        ];
    }
} catch(Exception $e) {}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูลนักศึกษา | DIGIT Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <!-- PapaParse -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/PapaParse/5.3.2/papaparse.min.js"></script>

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
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-blue-600 to-cyan-500 flex items-center justify-center text-white shadow-xs">
                        <i class="ph-bold ph-student text-base"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">ข้อมูลนักศึกษา</span>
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
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-tr from-blue-600 to-cyan-500 text-white flex items-center justify-center text-xl sm:text-2xl shadow-md shadow-blue-500/20 shrink-0">
                            <i class="ph-bold ph-student"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">ข้อมูลนักศึกษา</h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-bold text-[11px] border border-blue-200 hidden sm:inline-block">Student Management</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">จัดการและนำเข้าข้อมูลรายชื่อนักศึกษาเข้าสู่ระบบ</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                        <a href="export.php" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-all flex items-center gap-2">
                            <i class="ph-bold ph-download-simple text-blue-600"></i>
                            <span>ส่งออก Excel</span>
                        </a>
                        <button type="button" onclick="syncPdpaStudents()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-indigo-600/20 transition-all flex items-center gap-2">
                            <i class="ph-bold ph-shield-check text-base"></i>
                            <span>นำเข้า/ซิงค์จาก PDPA</span>
                        </button>
                        <button type="button" onclick="toggleImportForm()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-emerald-600/20 transition-all flex items-center gap-2">
                            <i class="ph-bold ph-file-xls"></i>
                            <span>นำเข้า Excel</span>
                        </button>
                        <button type="button" onclick="openStudentModal()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-blue-600/20 transition-all flex items-center gap-2">
                            <i class="ph-bold ph-plus"></i>
                            <span>เพิ่มนักศึกษา</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Metric Summary Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <!-- 1. Total Students -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">นักศึกษาทั้งหมด</span>
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-users"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-blue-600 font-outfit" id="stat-total-students"><?= number_format($student_stats['total']) ?></span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 2. PDPA Accepted -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ยินยอม PDPA แล้ว</span>
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-shield-check"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-emerald-600 font-outfit" id="stat-pdpa-accepted"><?= number_format($student_stats['pdpa_accepted']) ?></span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 3. PDPA Pending -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ยังไม่ยอมรับ PDPA</span>
                            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-clock"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-amber-600 font-outfit" id="stat-pdpa-pending"><?= number_format($student_stats['pdpa_pending']) ?></span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>

                    <!-- 4. Majors Count -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-purple-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">สาขาวิชาในระบบ</span>
                            <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-graduation-cap"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-purple-600 font-outfit"><?= number_format($student_stats['majors_count']) ?></span>
                            <span class="text-xs text-slate-400">สาขา</span>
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
                                <h2 class="text-base sm:text-lg font-bold text-slate-900">นำเข้าข้อมูลนักศึกษา (Excel)</h2>
                                <p class="text-xs text-slate-500">รองรับไฟล์ .xlsx, .xls, .xlsm ตามรูปแบบหัวตารางของระบบ</p>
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
                                <code class="bg-white border border-slate-200 text-blue-700 px-2 py-0.5 rounded mt-1 inline-block text-[11px] font-mono break-all">
                                    std_id, citizen_id, pname_th, std_fname_th, std_lname_th, maj_name_th, std_status_name_th, email
                                </code>
                            </div>
                            <a href="download_template.php" class="self-start md:self-center px-3.5 py-2 bg-white text-blue-600 hover:bg-blue-50 border border-blue-200 font-semibold rounded-xl text-xs transition-all flex items-center gap-1.5 shrink-0 shadow-2xs">
                                <i class="ph-bold ph-download-simple"></i>
                                <span>ดาวน์โหลดไฟล์ตัวอย่าง</span>
                            </a>
                        </div>
                        
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-3">
                            <input type="file" id="excelFile" accept=".xlsx,.xls,.xlsm" class="flex-1 text-xs text-slate-500 file:mr-3 file:py-2 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-emerald-100 file:text-emerald-700 hover:file:bg-emerald-200 transition-colors bg-slate-50 border border-slate-200 rounded-xl p-1">
                            <button type="button" onclick="processExcel()" id="btn-process-excel" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold text-xs sm:text-sm rounded-xl shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-2 whitespace-nowrap">
                                <i class="ph-bold ph-upload-simple"></i>
                                <span>ประมวลผลไฟล์ Excel</span>
                            </button>
                        </div>
                        <div id="importStatus" class="text-xs sm:text-sm font-semibold hidden p-3 rounded-xl"></div>
                    </div>
                </div>

                <!-- Search & Filter Toolbar Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs space-y-3">
                    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                        <!-- Search Box & Major Filter -->
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 flex-1">
                            <div class="relative flex-1">
                                <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                <input type="text" id="searchInput"
                                       placeholder="ค้นหารหัสนักศึกษา, ชื่อ-สกุล, อีเมล หรือสาขาวิชา..."
                                       class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all">
                                <button type="button" onclick="clearSearch()" id="clearSearchBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                    <i class="ph-bold ph-x text-sm"></i>
                                </button>
                            </div>
                            <div class="w-full sm:w-64 shrink-0">
                                <select id="majorFilterSelect" onchange="filterStudents()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all">
                                    <option value="">ทุกสาขาวิชา</option>
                                    <option value="วิศวกรรมคอมพิวเตอร์">วิศวกรรมคอมพิวเตอร์</option>
                                    <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์</option>
                                    <option value="เทคโนโลยีสื่อดิจิทัล">เทคโนโลยีสื่อดิจิทัล</option>
                                    <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ</option>
                                    <option value="สื่อศิลปะและการออกแบบ">สื่อศิลปะและการออกแบบ</option>
                                    <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ">เทคโนโลยีดิจิทัลเพื่อธุรกิจ</option>
                                </select>
                            </div>
                            <div class="w-full sm:w-52 shrink-0">
                                <select id="pdpaFilterSelect" onchange="filterStudents()" class="w-full px-3 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all">
                                    <option value="">ทุกสถานะ PDPA</option>
                                    <option value="accepted">ยินยอม PDPA แล้ว</option>
                                    <option value="pending">ยังไม่ยอมรับ PDPA</option>
                                </select>
                            </div>
                        </div>

                        <!-- Action & Stats Counter -->
                        <div class="flex items-center justify-between lg:justify-end gap-3 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                            <button type="button" onclick="handleDynamicDelete()" id="mainDeleteBtn" class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 shadow-2xs">
                                <i class="ph-bold ph-trash"></i>
                                <span id="mainDeleteBtnText">ล้างข้อมูลนักศึกษาทั้งหมด</span>
                            </button>
                            <span class="text-xs text-slate-500 font-medium">
                                พบ: <strong class="text-blue-600 font-bold font-outfit" id="totalStudents">0</strong> คน
                            </span>
                        </div>
                    </div>

                    <!-- Mobile Bulk Selection Toolbar (Visible only on mobile/tablet) -->
                    <div class="md:hidden flex items-center justify-between pt-2 border-t border-slate-100 text-xs">
                        <label class="flex items-center gap-2 cursor-pointer font-medium text-slate-600 select-none">
                            <input type="checkbox" id="mobileSelectAllCheckbox" onchange="toggleSelectAll(this.checked)" class="select-all-cb w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                            <span>เลือกทั้งหมดในหน้านี้</span>
                        </label>
                        <span id="mobileSelectedCountText" class="text-slate-400 text-[11px]">เลือกแล้ว 0 คน</span>
                    </div>
                </div>

                <!-- Content Area: Dual-View (Table for Desktop / Cards for Mobile & Tablet) -->

                <!-- 1. Desktop & Notebook Table View (md:block) -->
                <div id="desktop-table-container" class="hidden md:block bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                                <tr>
                                    <th class="py-4 px-4 w-12 text-center">
                                        <input type="checkbox" id="selectAllCheckbox" onchange="toggleSelectAll(this.checked)" class="select-all-cb w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer" title="เลือกทั้งหมด">
                                    </th>
                                    <th class="py-4 px-4 w-36 whitespace-nowrap">รหัสนักศึกษา</th>
                                    <th class="py-4 px-5 whitespace-nowrap">ชื่อ-นามสกุล & อีเมล</th>
                                    <th class="py-4 px-5 w-52 whitespace-nowrap">สาขาวิชา</th>
                                    <th class="py-4 px-4 w-32 text-center whitespace-nowrap">PDPA</th>
                                    <th class="py-4 px-4 w-28 text-center whitespace-nowrap">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="students-tbody" class="text-sm divide-y divide-slate-100">
                                <tr>
                                    <td colspan="6" class="py-16 text-center text-slate-400">
                                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500"></i>
                                        <p class="text-xs text-slate-500 mt-2 font-medium">กำลังโหลดข้อมูลนักศึกษา...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Mobile & Tablet Card View (md:hidden) -->
                <div id="students-mobile-cards" class="md:hidden space-y-3">
                    <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500"></i>
                        <p class="text-xs text-slate-500 mt-2 font-medium">กำลังโหลดข้อมูลนักศึกษา...</p>
                    </div>
                </div>

                <!-- Empty State Block -->
                <div id="empty-state" class="hidden bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-blue-50 text-blue-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                        <i class="ph-bold ph-student"></i>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบข้อมูลนักศึกษา</h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1" id="empty-desc">
                        ยังไม่มีข้อมูลนักศึกษาในระบบ หรือไม่พบผลลัพธ์ที่ตรงกับคำค้นหา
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

    <!-- Student Modal (Add / Edit) -->
    <div id="studentModal" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[100] flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-3xl max-w-2xl w-full relative shadow-2xl border border-slate-100 max-h-[92vh] flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="p-4 sm:p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/80">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-blue-100 text-blue-700 flex items-center justify-center text-lg">
                        <i class="ph-bold ph-student"></i>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900" id="studentModalTitle">เพิ่มข้อมูลนักศึกษาใหม่</h3>
                </div>
                <button type="button" onclick="closeStudentModal()" class="w-8 h-8 flex items-center justify-center rounded-xl bg-white hover:bg-slate-200 text-slate-500 transition-colors">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>
            
            <!-- Modal Body (Scrollable) -->
            <form id="studentForm" onsubmit="saveStudent(event)" class="flex-1 flex flex-col overflow-hidden">
                <div class="flex-1 overflow-y-auto p-4 sm:p-6 space-y-4 custom-scrollbar">
                    <input type="hidden" id="form_student_id">
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">รหัสนักศึกษา <span class="text-red-500">*</span></label>
                            <input type="text" id="input_sid" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm font-mono focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all" placeholder="เช่น 651413006">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">เลขบัตร ปชช. / รหัสแลกเปลี่ยน</label>
                            <input type="text" id="input_cid" maxlength="32" placeholder="เลขบัตร 13 หลัก หรือรหัสต่างชาติ" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm font-mono focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ชื่อ <span class="text-red-500">*</span></label>
                            <input type="text" id="input_first_name" required class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all" placeholder="ชื่อจริง">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">นามสกุล</label>
                            <input type="text" id="input_last_name" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all" placeholder="นามสกุล">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">หมายเลขโทรศัพท์</label>
                            <input type="tel" id="input_phone" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all" placeholder="08X-XXX-XXXX">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">อีเมล (E-mail)</label>
                            <input type="email" id="input_email" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all" placeholder="student@crru.ac.th">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ตั้งรหัสผ่านใหม่ <span class="text-slate-400 font-normal">(เว้นว่างหากไม่เปลี่ยน)</span></label>
                            <input type="password" id="input_password" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all" placeholder="รหัสผ่าน 6 ตัวอักษรขึ้นไป">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">สถานะนักศึกษา</label>
                            <input type="text" id="input_status" placeholder="เช่น ปกติ, สำเร็จการศึกษา" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ประเภทเอกสาร</label>
                            <select id="input_nationality_type" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                                <option value="thai">ไทย</option>
                                <option value="foreign">ต่างชาติ</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ประเภทนักศึกษา</label>
                            <select id="input_program_type" onchange="updateAdminMajors()" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                                <option value="">ไม่ระบุ</option>
                                <option value="ภาคปกติ">ภาคปกติ</option>
                                <option value="ภาคเทียบโอน 4 ปี">ภาคเทียบโอน 4 ปี</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">สาขาวิชา</label>
                            <select id="input_major" onchange="checkAdminOtherFaculty()" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                                <option value="">เลือกสาขาวิชา</option>
                            </select>
                        </div>
                    </div>
                    
                    <div id="admin_other_faculty_container" class="hidden">
                        <label class="block text-xs font-bold text-slate-700 mb-1">ระบุคณะ / สาขาวิชา</label>
                        <input type="text" id="input_other_major" onchange="syncAdminMajorFromOther()" placeholder="เช่น บริหารธุรกิจ" class="w-full bg-slate-50 border border-slate-200 rounded-xl p-2.5 text-xs sm:text-sm focus:ring-2 focus:ring-blue-100 focus:border-blue-500 outline-none transition-all">
                    </div>

                    <!-- PDPA Consent Switch -->
                    <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-2xl flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <div class="w-8 h-8 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-base shrink-0">
                                <i class="ph-bold ph-shield-check"></i>
                            </div>
                            <div>
                                <div class="text-xs font-bold text-slate-800">การยินยอมข้อมูลส่วนบุคคล (PDPA Consent)</div>
                                <div class="text-[11px] text-slate-500" id="modal_pdpa_desc">สถานะความยินยอมในการจัดเก็บและใช้ข้อมูลนักศึกษา</div>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="input_pdpa_accepted" class="sr-only peer">
                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-600"></div>
                        </label>
                    </div>
                </div>

                <!-- Modal Footer -->
                <div class="p-4 sm:p-5 border-t border-slate-100 flex flex-col-reverse sm:flex-row justify-end gap-2.5 bg-slate-50/50">
                    <button type="button" onclick="closeStudentModal()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl font-semibold text-xs sm:text-sm text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">
                        ยกเลิก
                    </button>
                    <button type="submit" class="w-full sm:w-auto px-6 py-2.5 rounded-xl font-semibold text-xs sm:text-sm text-white bg-blue-600 hover:bg-blue-700 shadow-md shadow-blue-500/20 transition-all flex items-center justify-center gap-1.5">
                        <i class="ph-bold ph-check"></i>
                        <span>บันทึกข้อมูล</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- JavaScript Interactive Logic -->
    <script>
        const API_URL = '../../api/index.php';
        let allStudents = [];
        let majorOptions = [];
        let currentPage = 1;
        const itemsPerPage = 15;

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

        async function loadMajors() {
            const fd = new FormData();
            fd.append('action', 'getMajors');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                majorOptions = result.success && Array.isArray(result.data) ? result.data : [];
            } catch (e) {
                majorOptions = [];
            }
            renderMajorOptions();
        }

        function renderMajorOptions(selectedMajor = '') {
            currentAdminMajor = selectedMajor;
            updateAdminMajors();
        }

        async function loadStudents() {
            const tbody = document.getElementById('students-tbody');
            const mobileCards = document.getElementById('students-mobile-cards');
            const search = document.getElementById('searchInput').value.trim();
            const majorFilter = document.getElementById('majorFilterSelect')?.value || '';
            const pdpaFilter = document.getElementById('pdpaFilterSelect')?.value || '';

            const fd = new FormData(); 
            fd.append('action', 'getStudents');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('page', currentPage);
            fd.append('limit', itemsPerPage);
            fd.append('search', search);
            fd.append('major_filter', majorFilter);
            fd.append('pdpa_filter', pdpaFilter);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                
                if (result.success) {
                    allStudents = result.data || [];
                    const total = parseInt(result.total, 10) || 0;
                    document.getElementById('totalStudents').innerText = total.toLocaleString();
                    if (result.stats) {
                        const totalEl = document.getElementById('stat-total-students');
                        const accEl = document.getElementById('stat-pdpa-accepted');
                        const pendEl = document.getElementById('stat-pdpa-pending');
                        if (totalEl) totalEl.innerText = (parseInt(result.stats.total, 10) || 0).toLocaleString();
                        if (accEl) accEl.innerText = (parseInt(result.stats.pdpa_accepted, 10) || 0).toLocaleString();
                        if (pendEl) pendEl.innerText = (parseInt(result.stats.pdpa_pending, 10) || 0).toLocaleString();
                    }
                    renderTable(total);
                    
                    document.querySelectorAll('.select-all-cb').forEach(cb => cb.checked = false);
                    updateSelectedCount();
                } else {
                    tbody.innerHTML = `<tr><td colspan="6" class="p-10 text-center text-rose-500 font-medium">ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้</td></tr>`;
                    mobileCards.innerHTML = `<div class="p-8 text-center text-rose-500 bg-white rounded-2xl border border-rose-200 font-medium">ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้</div>`;
                }
            } catch(e) {
                console.error(e);
                tbody.innerHTML = `<tr><td colspan="6" class="p-10 text-center text-rose-500 font-medium">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`;
                mobileCards.innerHTML = `<div class="p-8 text-center text-rose-500 bg-white rounded-2xl border border-rose-200 font-medium">เกิดข้อผิดพลาดในการโหลดข้อมูล</div>`;
            }
        }

        let searchTimeout;
        function filterStudents() {
            clearTimeout(searchTimeout);
            searchTimeout = setTimeout(() => {
                currentPage = 1;
                const q = document.getElementById('searchInput').value.trim();
                const clearBtn = document.getElementById('clearSearchBtn');
                if (clearBtn) clearBtn.classList.toggle('hidden', q.length === 0);
                loadStudents();
            }, 300);
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) clearBtn.classList.add('hidden');
            currentPage = 1;
            loadStudents();
            document.getElementById('searchInput').focus();
        }

        document.getElementById('searchInput').addEventListener('input', filterStudents);

        // Render Desktop Table and Mobile Cards
        function renderTable(totalItems) {
            const tbody = document.getElementById('students-tbody');
            const mobileCards = document.getElementById('students-mobile-cards');
            const emptyState = document.getElementById('empty-state');
            const desktopTableWrapper = document.getElementById('desktop-table-container');
            const paginationControls = document.getElementById('paginationControls');

            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;
            document.getElementById('pageInfo').innerText = `หน้า ${currentPage} / ${totalPages}`;
            document.getElementById('btn-prev').disabled = currentPage === 1;
            document.getElementById('btn-next').disabled = currentPage === totalPages;

            if (allStudents.length === 0) {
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

            let tableHtml = '';
            let cardsHtml = '';

            allStudents.forEach(s => {
                const name = ((s.first_name || '') + ' ' + (s.last_name || '')).trim() || 'ไม่ระบุชื่อ';
                const sJson = JSON.stringify(s).replace(/'/g, "&#39;").replace(/"/g, "&quot;");
                const majorClean = (typeof resolveCanonicalMajor === 'function' ? resolveCanonicalMajor(s.major || '') : (s.major || '')) || 'ไม่ระบุสาขา';
                const isPdpaAccepted = (String(s.pdpa_accepted) === '1');

                // Avatar
                let avatarHtml = '<i class="ph-fill ph-user text-xl text-slate-400"></i>';
                if (s.profile_image) {
                    avatarHtml = `<img src="../../uploads/profiles/${escapeHTML(s.profile_image)}" class="w-full h-full object-cover">`;
                } else if (s.prefix === 'นาย' || name.startsWith('นาย')) {
                    avatarHtml = '<span class="text-xl">👨</span>';
                } else if (s.prefix === 'นาง' || s.prefix === 'นางสาว' || name.startsWith('นาง')) {
                    avatarHtml = '<span class="text-xl">👩</span>';
                }

                // Interactive PDPA Badge
                const pdpaBadge = `
                    <button type="button" onclick="toggleStudentPdpa('${escapeHTML(s.student_id)}', ${isPdpaAccepted ? 0 : 1}, '${escapeHTML(name)}')" 
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold ${isPdpaAccepted ? 'bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-emerald-100' : 'bg-amber-50 text-amber-700 border border-amber-200 hover:bg-amber-100'} transition-all cursor-pointer shadow-2xs group/pdpa" 
                            title="คลิกเพื่อสลับสถานะ PDPA (${isPdpaAccepted ? 'ยินยอมแล้ว' : 'ยังไม่ยอมรับ'})">
                        <i class="ph-bold ${isPdpaAccepted ? 'ph-check-circle text-emerald-600' : 'ph-clock text-amber-600'} group-hover/pdpa:scale-110 transition-transform"></i>
                        <span>${isPdpaAccepted ? 'ยินยอมแล้ว' : 'ยังไม่ยอมรับ'}</span>
                    </button>`;

                // 1. Desktop Table Row
                tableHtml += `
                <tr class="hover:bg-slate-50/80 transition-colors group">
                    <td class="py-4 px-4 text-center">
                        <input type="checkbox" value="${escapeHTML(s.student_id)}" onchange="onStudentCheckChange('${escapeHTML(s.student_id)}', this.checked)" class="student-checkbox w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer">
                    </td>
                    <td class="py-4 px-4 font-mono font-bold text-xs sm:text-sm text-slate-900 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 border border-slate-200">
                            ${escapeHTML(s.student_id)}
                        </span>
                    </td>
                    <td class="py-4 px-5">
                        <div class="flex items-center gap-3">
                            <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                ${avatarHtml}
                            </div>
                            <div class="min-w-0">
                                <div class="font-bold text-slate-900 text-xs sm:text-sm truncate">${escapeHTML(name)}</div>
                                ${s.email ? `<div class="text-[11px] text-slate-400 font-mono flex items-center gap-1 mt-0.5 truncate"><i class="ph-bold ph-envelope-simple text-slate-400 shrink-0"></i> <span>${escapeHTML(s.email)}</span></div>` : ''}
                            </div>
                        </div>
                    </td>
                    <td class="py-4 px-5 text-xs text-slate-600 whitespace-nowrap">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50/60 text-blue-800 font-medium text-xs border border-blue-100">
                            ${escapeHTML(majorClean)}
                        </span>
                    </td>
                    <td class="py-4 px-4 text-center whitespace-nowrap">
                        ${pdpaBadge}
                    </td>
                    <td class="py-4 px-4 text-center whitespace-nowrap">
                        <div class="flex items-center justify-center gap-1.5">
                            <button type="button" onclick='openStudentModal(${sJson})' class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all flex items-center justify-center shadow-2xs" title="แก้ไข">
                                <i class="ph-bold ph-pencil-simple"></i>
                            </button>
                            <button type="button" onclick="deleteStudent('${escapeHTML(s.student_id)}')" class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white transition-all flex items-center justify-center shadow-2xs" title="ลบ">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;

                // 2. Mobile Card View
                cardsHtml += `
                <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs hover:shadow-sm transition-all space-y-3">
                    <div class="flex items-start justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-0">
                            <input type="checkbox" value="${escapeHTML(s.student_id)}" onchange="onStudentCheckChange('${escapeHTML(s.student_id)}', this.checked)" class="student-checkbox w-4 h-4 rounded border-slate-300 text-blue-600 focus:ring-blue-500 cursor-pointer shrink-0 mt-0.5">
                            <div class="w-10 h-10 rounded-full bg-slate-100 border border-slate-200 overflow-hidden shrink-0 flex items-center justify-center">
                                ${avatarHtml}
                            </div>
                            <div class="min-w-0">
                                <h4 class="font-bold text-slate-900 text-sm truncate leading-snug">${escapeHTML(name)}</h4>
                                <span class="inline-flex items-center gap-1 text-[11px] font-mono font-bold text-slate-600 mt-0.5">
                                    <i class="ph-bold ph-identification-badge text-slate-400"></i>
                                    <span>${escapeHTML(s.student_id)}</span>
                                </span>
                            </div>
                        </div>
                        <div class="shrink-0">
                            ${pdpaBadge}
                        </div>
                    </div>

                    <div class="space-y-1.5 pt-1 text-xs text-slate-600">
                        <div class="flex items-center gap-1.5">
                            <i class="ph-bold ph-graduation-cap text-blue-500 shrink-0"></i>
                            <span class="truncate font-medium">${escapeHTML(majorClean)}</span>
                        </div>
                        ${s.email ? `
                        <div class="flex items-center gap-1.5 text-slate-400 font-mono text-[11px]">
                            <i class="ph-bold ph-envelope-simple text-slate-400 shrink-0"></i>
                            <span class="truncate">${escapeHTML(s.email)}</span>
                        </div>` : ''}
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2.5 border-t border-slate-100 text-xs">
                        <button type="button" onclick='openStudentModal(${sJson})' class="flex-1 py-2 px-3 rounded-xl bg-blue-50 hover:bg-blue-100 text-blue-600 font-semibold transition-colors flex items-center justify-center gap-1.5">
                            <i class="ph-bold ph-pencil-simple"></i>
                            <span>แก้ไข</span>
                        </button>
                        <button type="button" onclick="deleteStudent('${escapeHTML(s.student_id)}')" class="py-2 px-3 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-600 font-semibold transition-colors flex items-center justify-center gap-1.5" title="ลบ">
                            <i class="ph-bold ph-trash"></i>
                            <span>ลบ</span>
                        </button>
                    </div>
                </div>`;
            });

            tbody.innerHTML = tableHtml;
            mobileCards.innerHTML = cardsHtml;
        }

        function prevPage() { 
            if (currentPage > 1) { 
                currentPage--; 
                loadStudents(); 
            } 
        }

        function nextPage() { 
            currentPage++; 
            loadStudents(); 
        }

        // Checkbox Synchronizer
        function onStudentCheckChange(studentId, isChecked) {
            document.querySelectorAll(`.student-checkbox[value="${studentId}"]`).forEach(cb => {
                cb.checked = isChecked;
            });
            updateSelectedCount();
        }

        function toggleSelectAll(isChecked) {
            document.querySelectorAll('.student-checkbox').forEach(cb => {
                cb.checked = isChecked;
            });
            document.querySelectorAll('.select-all-cb').forEach(cb => {
                cb.checked = isChecked;
            });
            updateSelectedCount();
        }

        function getSelectedStudentIds() {
            const checked = document.querySelectorAll('.student-checkbox:checked');
            const ids = new Set();
            checked.forEach(cb => ids.add(cb.value));
            return Array.from(ids);
        }

        function updateSelectedCount() {
            const selectedIds = getSelectedStudentIds();
            const count = selectedIds.length;
            const btn = document.getElementById('mainDeleteBtn');
            const btnText = document.getElementById('mainDeleteBtnText');
            const mobileText = document.getElementById('mobileSelectedCountText');
            
            if (mobileText) mobileText.textContent = `เลือกแล้ว ${count} คน`;

            if (count > 0) {
                btnText.innerText = `ลบที่เลือก (${count} คน)`;
                btn.className = 'px-3.5 py-2 bg-rose-600 text-white rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 shadow-md shadow-rose-600/20';
            } else {
                const searchVal = document.getElementById('searchInput').value.trim();
                if (searchVal.length > 0) {
                    btnText.innerText = `ลบข้อมูล "${searchVal}" ทั้งหมด`;
                    btn.className = 'px-3.5 py-2 bg-rose-600 text-white rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 shadow-md shadow-rose-600/20';
                } else {
                    btnText.innerText = 'ล้างข้อมูลนักศึกษาทั้งหมด';
                    btn.className = 'px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-semibold transition-all flex items-center gap-1.5 shadow-2xs';
                }
            }
            
            const totalOnPage = allStudents.length;
            const isAllSelected = (count === totalOnPage && totalOnPage > 0);
            document.querySelectorAll('.select-all-cb').forEach(cb => {
                cb.checked = isAllSelected;
            });
        }

        function handleDynamicDelete() {
            const selectedIds = getSelectedStudentIds();
            if (selectedIds.length > 0) {
                deleteSelectedStudents();
            } else {
                const searchVal = document.getElementById('searchInput').value.trim();
                if (searchVal.length > 0) {
                    deleteSearchResults();
                } else {
                    deleteAllStudents();
                }
            }
        }

        async function confirmProtectedStudentDelete({ title, html, icon = 'warning', confirmButtonText = 'ใช่, ตกลงลบ', buildFormData }) {
            return Swal.fire({
                title,
                html: `
                    ${html}
                    <p class="text-xs text-slate-500 mt-3">กรุณากรอกรหัสผ่านยืนยันก่อนลบข้อมูล</p>
                `,
                icon,
                input: 'password',
                inputPlaceholder: 'กรอกรหัสผ่านยืนยัน',
                inputAttributes: {
                    autocomplete: 'off',
                    inputmode: 'numeric',
                    maxlength: '32'
                },
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b',
                confirmButtonText,
                cancelButtonText: 'ยกเลิก',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: async (pin) => {
                    const cleanPin = String(pin || '').trim();
                    if (!cleanPin) {
                        Swal.showValidationMessage('กรุณากรอกรหัสผ่านยืนยัน');
                        return false;
                    }
                    try {
                        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        const fd = buildFormData();
                        fd.append('security_pin', cleanPin);
                        if (csrfMeta && csrfMeta.content) fd.append('csrf_token', csrfMeta.content);

                        const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                        const data = await res.json();
                        if (data.csrf_token && csrfMeta) csrfMeta.content = data.csrf_token;
                        if (!data.success) {
                            Swal.showValidationMessage(data.message || 'รหัสผ่านยืนยันไม่ถูกต้อง');
                            return false;
                        }
                        return data;
                    } catch (err) {
                        Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
                        return false;
                    }
                }
            });
        }

        async function deleteStudent(id) {
            const confirmRes = await confirmProtectedStudentDelete({
                title: 'ยืนยันการลบนักศึกษา?',
                html: `<div class="text-sm text-slate-600">คุณต้องการลบข้อมูลรหัสนักศึกษา <strong class="font-mono text-slate-800">${escapeHTML(id)}</strong> ใช่หรือไม่?</div>`,
                icon: 'warning',
                confirmButtonText: 'ใช่, ตกลงลบ',
                buildFormData: () => {
                    const fd = new FormData();
                    fd.append('action', 'deleteStudent');
                    fd.append('student_id', id);
                    return fd;
                }
            });

            if (!confirmRes.isConfirmed || !confirmRes.value) return;

            const Toast = Swal.mixin({
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                timer: 1500
            });
            Toast.fire({
                icon: 'success',
                title: 'ลบข้อมูลนักศึกษาเรียบร้อย'
            });
            loadStudents();
        }

        async function deleteSelectedStudents() {
            const idsToDelete = getSelectedStudentIds();
            if (idsToDelete.length === 0) return;

            const result = await confirmProtectedStudentDelete({
                title: 'ยืนยันการลบที่เลือก?',
                html: `<div class="text-sm text-slate-600">คุณกำลังจะลบข้อมูลนักศึกษาจำนวน <strong class="text-rose-600">${idsToDelete.length}</strong> คน ที่เลือกไว้</div>`,
                icon: 'warning',
                confirmButtonText: 'ใช่, ลบเลย',
                buildFormData: () => {
                    const fd = new FormData();
                    fd.append('action', 'deleteStudentsByIds');
                    idsToDelete.forEach(id => {
                        fd.append('ids[]', id);
                    });
                    return fd;
                }
            });

            if (!result.isConfirmed || !result.value) return;

            const data = result.value;
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: `ลบข้อมูลนักศึกษาจำนวน ${data.count} คน เรียบร้อยแล้ว`,
                timer: 1500,
                showConfirmButton: false
            });
            document.querySelectorAll('.select-all-cb').forEach(cb => cb.checked = false);
            loadStudents();
        }

        async function deleteSearchResults() {
            const searchVal = document.getElementById('searchInput').value.trim();
            if (!searchVal) return;

            const totalCount = document.getElementById('totalStudents').innerText;
            if (totalCount == 0) return;

            const result = await confirmProtectedStudentDelete({
                title: 'ยืนยันการลบ?',
                html: `<div class="text-sm text-slate-600">คุณกำลังจะลบนักศึกษาทั้งหมด <strong class="text-rose-600">${escapeHTML(totalCount)}</strong> คน<br>ที่ตรงกับคำค้นหา "<strong>${escapeHTML(searchVal)}</strong>"<br><span class="text-rose-500 text-xs font-semibold">ข้อมูลนี้จะไม่สามารถกู้คืนได้</span></div>`,
                icon: 'warning',
                confirmButtonText: 'ใช่, ลบทิ้งทั้งหมด',
                buildFormData: () => {
                    const fd = new FormData();
                    fd.append('action', 'deleteStudentsBySearch');
                    fd.append('search', searchVal);
                    return fd;
                }
            });

            if (!result.isConfirmed || !result.value) return;

            const data = result.value;
            Swal.fire({
                icon: 'success',
                title: 'สำเร็จ',
                text: `ลบนักศึกษาจำนวน ${data.count} คน เรียบร้อยแล้ว`,
                timer: 1500,
                showConfirmButton: false
            });
            loadStudents();
        }

        async function deleteAllStudents() {
            const res = await confirmProtectedStudentDelete({
                title: 'ยืนยันล้างข้อมูลทั้งหมด?',
                html: `<div class="text-sm text-slate-600">ข้อมูลนักศึกษาทั้งหมดจะถูกลบและไม่สามารถกู้คืนได้</div>`,
                icon: 'error',
                confirmButtonText: 'ตกลงล้างข้อมูล',
                buildFormData: () => {
                    const fd = new FormData();
                    fd.append('action', 'deleteAllStudents');
                    return fd;
                }
            });

            if (!res.isConfirmed || !res.value) return;

            Swal.fire({
                title: 'ล้างข้อมูลสำเร็จ',
                text: 'ข้อมูลนักศึกษาทั้งหมดถูกลบแล้ว',
                icon: 'success',
                showConfirmButton: false,
                timer: 1500
            }).then(() => location.reload());
        }

        async function processExcel() {
            const fileInput = document.getElementById('excelFile');
            const file = fileInput.files[0];
            const statusDiv = document.getElementById('importStatus');
            const btn = document.getElementById('btn-process-excel');
            
            if (!file) {
                Swal.fire('แจ้งเตือน', 'กรุณาเลือกไฟล์ Excel ที่ต้องการนำเข้า', 'warning');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> กำลังอัปโหลด...';
            statusDiv.classList.remove('hidden', 'text-rose-600', 'bg-rose-50', 'text-emerald-600', 'bg-emerald-50');
            statusDiv.classList.add('text-slate-600', 'bg-slate-50');
            statusDiv.innerText = 'กำลังประมวลผลไฟล์ Excel เข้าสู่ระบบ...';

            const fd = new FormData();
            fd.append('action', 'uploadStudentExcel');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('excelFile', file);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();

                if(result.success) {
                    statusDiv.className = 'text-xs sm:text-sm font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 p-3 rounded-xl flex items-center gap-2';
                    statusDiv.innerHTML = `<i class="ph-bold ph-check-circle text-base"></i> <span>${result.message}</span>`;
                    fileInput.value = '';
                    currentPage = 1;
                    const sInput = document.getElementById('searchInput');
                    if (sInput) sInput.value = '';
                    const mSelect = document.getElementById('majorFilterSelect');
                    if (mSelect) mSelect.value = '';
                    loadStudents();
                } else {
                    statusDiv.className = 'text-xs sm:text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl';
                    statusDiv.innerText = result.message || 'เกิดข้อผิดพลาดในการนำเข้าข้อมูล';
                }
            } catch(e) {
                statusDiv.className = 'text-xs sm:text-sm font-semibold text-rose-700 bg-rose-50 border border-rose-200 p-3 rounded-xl';
                statusDiv.innerText = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
            }
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-upload-simple"></i> <span>ประมวลผลไฟล์ Excel</span>';
        }

        // ==========================================
        // STUDENT MODAL (ADD / EDIT)
        // ==========================================
        let pendingStudentEditPin = '';

        async function openStudentModal(student = null) {
            const form = document.getElementById('studentForm');
            const title = document.getElementById('studentModalTitle');
            pendingStudentEditPin = '';

            if (student) {
                const labelName = escapeHTML(`${student.first_name || ''} ${student.last_name || ''}`.trim() || '-');
                const labelSid = escapeHTML(student.student_id || '');
                const pinModal = await Swal.fire({
                    icon: 'warning',
                    title: 'ยืนยันรหัสผ่านเพื่อแก้ไขข้อมูล',
                    html: `
                        <div class="text-sm text-slate-600 mb-2">
                            นักศึกษา: <strong class="text-slate-800">${labelName}</strong>
                            ${labelSid ? `<span class="font-mono text-xs text-slate-500">(${labelSid})</span>` : ''}
                        </div>
                        <p class="text-xs text-slate-500">กรุณากรอกรหัสผ่านยืนยันก่อนเข้าแก้ไขข้อมูลนักศึกษา</p>
                    `,
                    input: 'password',
                    inputPlaceholder: 'กรอกรหัสผ่านยืนยัน',
                    inputAttributes: {
                        autocomplete: 'off',
                        inputmode: 'numeric',
                        maxlength: '32'
                    },
                    showCancelButton: true,
                    confirmButtonText: 'ยืนยัน',
                    cancelButtonText: 'ยกเลิก',
                    confirmButtonColor: '#2563eb',
                    showLoaderOnConfirm: true,
                    allowOutsideClick: () => !Swal.isLoading(),
                    preConfirm: async (pin) => {
                        const cleanPin = String(pin || '').trim();
                        if (!cleanPin) {
                            Swal.showValidationMessage('กรุณากรอกรหัสผ่านยืนยัน');
                            return false;
                        }
                        try {
                            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                            const fdPin = new FormData();
                            fdPin.append('action', 'verifyStudentEditPasscode');
                            fdPin.append('security_pin', cleanPin);
                            if (csrfMeta) fdPin.append('csrf_token', csrfMeta.content);

                            const res = await fetch(API_URL, { method: 'POST', body: fdPin, credentials: 'same-origin' });
                            const result = await res.json();
                            if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                            if (!result.success) {
                                Swal.showValidationMessage(result.message || 'รหัสผ่านไม่ถูกต้อง');
                                return false;
                            }
                            return cleanPin;
                        } catch (err) {
                            Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
                            return false;
                        }
                    }
                });

                if (!pinModal.isConfirmed || !pinModal.value) {
                    return;
                }
                pendingStudentEditPin = String(pinModal.value);
            }

            form.reset();
            
            if (student) {
                title.innerText = 'แก้ไขข้อมูลนักศึกษา';
                document.getElementById('form_student_id').value = student.id;
                document.getElementById('input_first_name').value = student.first_name || '';
                document.getElementById('input_last_name').value = student.last_name || '';
                document.getElementById('input_phone').value = student.phone || '';
                document.getElementById('input_email').value = student.email || '';
                document.getElementById('input_sid').value = student.student_id || '';
                document.getElementById('input_cid').value = student.cid || '';
                document.getElementById('input_status').value = student.status || '';
                document.getElementById('input_nationality_type').value = student.nationality_type || (/[A-Za-z]/.test(student.cid || '') ? 'foreign' : 'thai');
                let progType = (student.program_type || '').trim();
                if (progType === 'ภาคเทียบโอน' || progType === 'เทียบโอน') {
                    progType = 'ภาคเทียบโอน 4 ปี';
                }
                document.getElementById('input_program_type').value = progType;
                document.getElementById('input_other_major').value = '';
                document.getElementById('input_pdpa_accepted').checked = (student && String(student.pdpa_accepted) === '1');
                const pdpaDesc = document.getElementById('modal_pdpa_desc');
                if (pdpaDesc) {
                    pdpaDesc.innerText = (student && student.pdpa_accepted_at) 
                        ? 'ยินยอมเมื่อ: ' + student.pdpa_accepted_at 
                        : 'สถานะความยินยอมในการจัดเก็บและใช้ข้อมูลนักศึกษา';
                }
                renderMajorOptions(student.major || '');
            } else {
                title.innerText = 'เพิ่มข้อมูลนักศึกษาใหม่';
                document.getElementById('form_student_id').value = '';
                document.getElementById('input_phone').value = '';
                document.getElementById('input_email').value = '';
                document.getElementById('input_nationality_type').value = 'thai';
                document.getElementById('input_program_type').value = '';
                document.getElementById('input_other_major').value = '';
                document.getElementById('input_pdpa_accepted').checked = false;
                const pdpaDesc = document.getElementById('modal_pdpa_desc');
                if (pdpaDesc) pdpaDesc.innerText = 'สถานะความยินยอมในการจัดเก็บและใช้ข้อมูลนักศึกษา';
                renderMajorOptions('');
            }
            
            document.getElementById('studentModal').classList.remove('hidden');
        }

        function closeStudentModal() {
            pendingStudentEditPin = '';
            document.getElementById('studentModal').classList.add('hidden');
        }

        async function saveStudent(e) {
            e.preventDefault();
            
            const fd = new FormData();
            fd.append('action', 'saveStudent');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            const editId = document.getElementById('form_student_id').value;
            fd.append('id', editId);
            if (editId && pendingStudentEditPin) {
                fd.append('security_pin', pendingStudentEditPin);
            }
            fd.append('first_name', document.getElementById('input_first_name').value);
            fd.append('last_name', document.getElementById('input_last_name').value);
            fd.append('student_id', document.getElementById('input_sid').value);
            fd.append('phone', document.getElementById('input_phone').value);
            fd.append('email', (document.getElementById('input_email').value || '').trim());
            fd.append('cid', document.getElementById('input_cid').value);
            fd.append('password', document.getElementById('input_password').value);
            fd.append('status', document.getElementById('input_status').value);
            fd.append('nationality_type', document.getElementById('input_nationality_type').value);
            fd.append('program_type', document.getElementById('input_program_type').value);
            
            let adminFacVal = document.getElementById('input_major').value;
            const otherFacVal = (document.getElementById('input_other_major').value || '').trim();
            if (adminFacVal === 'ต่างคณะ/บุคคลภายนอก' || (!adminFacVal && otherFacVal)) {
                adminFacVal = resolveCanonicalMajor(otherFacVal) || otherFacVal;
            } else {
                adminFacVal = resolveCanonicalMajor(adminFacVal) || adminFacVal;
            }
            fd.append('major', adminFacVal);
            fd.append('pdpa_accepted', document.getElementById('input_pdpa_accepted').checked ? 1 : 0);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if(result.success) {
                    closeStudentModal();
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ',
                        text: 'บันทึกข้อมูลนักศึกษาเรียบร้อยแล้ว',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    loadStudents();
                } else {
                    Swal.fire('ผิดพลาด', result.message || 'เกิดข้อผิดพลาดในการบันทึก', 'error');
                }
            } catch(e) {
                Swal.fire('ผิดพลาด', 'ข้อผิดพลาดการเชื่อมต่อ', 'error');
            }
        }

        
        // ==========================================
        // PDPA CONSENT MANAGEMENT & SYNC FUNCTIONS
        // ==========================================
        async function toggleStudentPdpa(studentId, targetStatus, studentName) {
            const statusLabel = targetStatus === 1 ? 'ยินยอม PDPA' : 'ยังไม่ยินยอม PDPA';
            const confirmRes = await Swal.fire({
                title: 'ปรับสถานะ PDPA?',
                html: `ต้องการเปลี่ยนสถานะ PDPA ของ <strong>${escapeHTML(studentName)}</strong> (รหัส ${escapeHTML(studentId)}) เป็น <strong class="${targetStatus === 1 ? 'text-emerald-600' : 'text-amber-600'}">${statusLabel}</strong> ใช่หรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: targetStatus === 1 ? '#059669' : '#d97706',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ใช่, เปลี่ยนสถานะ',
                cancelButtonText: 'ยกเลิก'
            });

            if (!confirmRes.isConfirmed) return;

            const fd = new FormData();
            fd.append('action', 'toggleStudentPdpa');
            fd.append('student_id', studentId);
            fd.append('pdpa_accepted', targetStatus);
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            if (token) fd.append('csrf_token', token);

            try {
                const response = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await response.json();

                if (result.success) {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 2000
                    });
                    Toast.fire({
                        icon: 'success',
                        title: result.message || 'บันทึกสถานะ PDPA เรียบร้อยแล้ว'
                    });
                    loadStudents();
                } else {
                    Swal.fire('เกิดข้อผิดพลาด', result.message || 'ไม่สามารถปรับสถานะได้', 'error');
                }
            } catch(e) {
                Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
            }
        }

        async function syncPdpaStudents() {
            const confirmRes = await Swal.fire({
                title: 'นำเข้าและซิงค์ข้อมูล PDPA',
                html: `<div class="text-left text-xs sm:text-sm text-slate-600 space-y-2">
                    <p>ระบบจะทำการตรวจสอบและนำเข้ารายชื่อนักศึกษาที่กดยินยอม PDPA จากทุกช่องทางเข้าสู่ระบบ ได้แก่:</p>
                    <ul class="list-disc pl-5 space-y-1 text-slate-700 font-medium">
                        <li><strong>ทำเนียบศิษย์เก่า (Alumni Network)</strong>: นำเข้า/อัปเดตข้อมูลศิษย์เก่าที่ยืนยันความยินยอม</li>
                        <li><strong>การเช็กชื่อกิจกรรม (Activity Check-in & Walk-in)</strong>: นำเข้า/อัปเดตผู้เข้าร่วมกิจกรรมที่ยินยอม PDPA</li>
                        <li><strong>ข้อร้องเรียนและข้อเสนอแนะ (Student Voice Appeals)</strong>: นำเข้า/อัปเดตผู้ยื่นเรื่องที่ไม่ระบุตัวตนแบบนิรนาม</li>
                    </ul>
                    <p class="text-slate-500 pt-1 text-[11px]">* รายชื่อที่มีอยู่แล้วจะได้รับการปรับสถานะ PDPA เป็นยินยอม พร้อมเติมข้อมูลการติดต่อที่ยังขาดให้สมบูรณ์</p>
                </div>`,
                icon: 'info',
                showCancelButton: true,
                confirmButtonColor: '#4f46e5',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'เริ่มการซิงค์ข้อมูล',
                cancelButtonText: 'ยกเลิก'
            });

            if (!confirmRes.isConfirmed) return;

            Swal.fire({
                title: 'กำลังซิงค์ข้อมูล...',
                text: 'กรุณารอสักครู่ ระบบกำลังประมวลผลข้อมูลความยินยอม PDPA',
                allowOutsideClick: false,
                didOpen: () => {
                    Swal.showLoading();
                }
            });

            const fd = new FormData();
            fd.append('action', 'syncStudentsFromPdpa');
            const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
            if (token) fd.append('csrf_token', token);

            try {
                const response = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await response.json();

                if (result.success) {
                    const data = result.data || {};
                    const breakdown = data.breakdown || {};
                    const alumniInfo = breakdown.alumni || { imported: 0, updated: 0 };
                    const checkinInfo = breakdown.checkins || { imported: 0, updated: 0 };
                    const grievanceInfo = breakdown.grievances || { imported: 0, updated: 0 };

                    Swal.fire({
                        title: 'ซิงค์ข้อมูลสำเร็จ!',
                        html: `<div class="text-left text-xs sm:text-sm text-slate-700 space-y-3">
                            <div class="p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-emerald-800 font-semibold text-center">
                                ${result.message}
                            </div>
                            <div class="grid grid-cols-2 gap-2 text-center">
                                <div class="p-2.5 bg-blue-50 border border-blue-200 rounded-xl">
                                    <div class="text-[11px] text-blue-600 font-bold uppercase">นำเข้าใหม่</div>
                                    <div class="text-xl font-extrabold text-blue-700 font-outfit">${data.imported_count || 0} คน</div>
                                </div>
                                <div class="p-2.5 bg-indigo-50 border border-indigo-200 rounded-xl">
                                    <div class="text-[11px] text-indigo-600 font-bold uppercase">อัปเดตข้อมูล</div>
                                    <div class="text-xl font-extrabold text-indigo-700 font-outfit">${data.updated_count || 0} คน</div>
                                </div>
                            </div>
                            <div class="text-xs text-slate-500 space-y-1 pt-1 border-t border-slate-100">
                                <div>• ทำเนียบศิษย์เก่า: ใหม่ ${alumniInfo.imported} คน, อัปเดต ${alumniInfo.updated} คน</div>
                                <div>• เช็กชื่อกิจกรรม: ใหม่ ${checkinInfo.imported} คน, อัปเดต ${checkinInfo.updated} คน</div>
                                <div>• ข้อร้องเรียน: ใหม่ ${grievanceInfo.imported} คน, อัปเดต ${grievanceInfo.updated} คน</div>
                            </div>
                        </div>`,
                        icon: 'success',
                        confirmButtonColor: '#4f46e5',
                        confirmButtonText: 'ตกลง'
                    });
                    loadStudents();
                } else {
                    Swal.fire('เกิดข้อผิดพลาด', result.message || 'ไม่สามารถซิงค์ข้อมูลได้', 'error');
                }
            } catch(e) {
                Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
            }
        }

        // ==========================================
        // MAJOR NORMALIZATION & DROPDOWN LOGIC
        // ==========================================
        const canonicalAdminMajors = [
            "วิศวกรรมคอมพิวเตอร์",
            "วิทยาการคอมพิวเตอร์",
            "เทคโนโลยีสื่อดิจิทัล",
            "เทคโนโลยีสารสนเทศ",
            "สื่อศิลปะและการออกแบบ",
            "เทคโนโลยีดิจิทัลเพื่อธุรกิจ"
        ];

        const adminMajorOptions = {
            "ภาคปกติ": [
                ...canonicalAdminMajors,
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
            if (canonicalAdminMajors.includes(cleaned)) return cleaned;

            const parenMatch = cleaned.match(/\(([^)]+)\)/);
            if (parenMatch && parenMatch[1]) {
                const inner = parenMatch[1].trim();
                for (const cm of canonicalAdminMajors) {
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

        let currentAdminMajor = '';

        function updateAdminMajors() {
            const programType = document.getElementById('input_program_type').value;
            const facultySelect = document.getElementById('input_major');
            const otherInput = document.getElementById('input_other_major');

            const sourceMajor = (currentAdminMajor && currentAdminMajor !== 'ต่างคณะ/บุคคลภายนอก')
                ? currentAdminMajor
                : (otherInput && otherInput.value.trim() ? otherInput.value.trim() : currentAdminMajor);
            const resolvedMajor = resolveCanonicalMajor(sourceMajor);
            
            facultySelect.innerHTML = '<option value="">เลือกสาขาวิชา</option>';
            let foundMatch = false;

            const optionsList = adminMajorOptions[programType]
                ? [...adminMajorOptions[programType]]
                : [...adminMajorOptions['ภาคปกติ']];

            if (resolvedMajor && canonicalAdminMajors.includes(resolvedMajor) && !optionsList.includes(resolvedMajor)) {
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
            
            if (resolvedMajor && !foundMatch) {
                let exOpt = Array.from(facultySelect.options).find(o => o.value === 'ต่างคณะ/บุคคลภายนอก');
                if (!exOpt) {
                    exOpt = document.createElement('option');
                    exOpt.value = 'ต่างคณะ/บุคคลภายนอก';
                    exOpt.textContent = 'ต่างคณะ/บุคคลภายนอก';
                    facultySelect.appendChild(exOpt);
                }
                exOpt.selected = true;
            } else if (foundMatch) {
                currentAdminMajor = resolvedMajor;
            }
            checkAdminOtherFaculty();
        }
        
        function checkAdminOtherFaculty() {
            const val = document.getElementById('input_major').value;
            const container = document.getElementById('admin_other_faculty_container');
            const input = document.getElementById('input_other_major');
            if (val === 'ต่างคณะ/บุคคลภายนอก') {
                container.classList.remove('hidden');
                if (currentAdminMajor && currentAdminMajor !== 'ต่างคณะ/บุคคลภายนอก' && !canonicalAdminMajors.includes(resolveCanonicalMajor(currentAdminMajor))) {
                    input.value = currentAdminMajor;
                } else if (canonicalAdminMajors.includes(resolveCanonicalMajor(input.value))) {
                    input.value = '';
                }
            } else {
                container.classList.add('hidden');
                input.value = '';
                if (val) currentAdminMajor = val;
            }
        }

        function syncAdminMajorFromOther() {
            const input = document.getElementById('input_other_major');
            if (!input) return;
            const rawVal = input.value.trim();
            if (!rawVal) return;
            const resolved = resolveCanonicalMajor(rawVal);
            if (canonicalAdminMajors.includes(resolved)) {
                currentAdminMajor = resolved;
                updateAdminMajors();
            } else {
                currentAdminMajor = rawVal;
            }
        }

        // Close modal on Escape
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !document.getElementById('studentModal').classList.contains('hidden')) {
                closeStudentModal();
            }
        });

        // Initialize on DOM Ready
        document.addEventListener('DOMContentLoaded', () => {
            loadMajors();
            loadStudents();
        });
    </script>
</body>
</html>

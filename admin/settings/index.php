<?php
require_once '../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
// Lock sensitive LINE & SMTP panels on every fresh page load until passcode verified
$_SESSION['settings_unlocked_line'] = false;
$_SESSION['settings_unlocked_mail'] = false;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ตั้งค่าระบบ | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }

        /* Fallbacks for utilities omitted from precompiled stylesheet */
        .text-\[\#f15927\] { color: #f15927; }
        .peer:checked ~ .peer-checked\:bg-\[\#f15927\] { background-color: #f15927; }
        .bg-teal-50\/70 { background-color: rgba(240, 253, 250, 0.7); }
        .text-teal-900 { color: #134e4a; }
        .hover\:bg-teal-600:hover { background-color: #0d9488; }
        .hover\:bg-teal-700:hover { background-color: #0f766e; }
        .hover\:border-rose-600:hover { border-color: #e11d48; }
        .focus\:border-teal-500:focus { border-color: #14b8a6; }

        /* 5-Tier Responsive Architecture: Mobile -> Tablet -> Notebook -> Desktop -> Large Display */
        .settings-main {
            padding: 14px;
        }
        .settings-shell {
            width: 100%;
            max-width: 100%;
            margin-left: auto;
            margin-right: auto;
        }
        .settings-modules-grid,
        .settings-comms-grid,
        .settings-cert-top-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }
        .settings-status-4grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 10px;
        }
        .settings-form-2grid,
        .settings-form-3grid,
        .settings-form-4grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
        .settings-slides-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 12px;
            padding-top: 2px;
        }
        .settings-register-table-wrap {
            display: none;
        }
        .settings-register-mobile {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }
        .settings-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            width: 100%;
        }

        @media (max-width: 639px) {
            .settings-mobile-full {
                width: 100%;
                justify-content: center;
            }
            .settings-filter-bar > select,
            .settings-filter-bar > div,
            .settings-filter-bar > button {
                width: 100%;
            }
        }

        /* Tablet (640px - 1023px) */
        @media (min-width: 640px) {
            .settings-main { padding: 20px 24px; }
            .settings-form-2grid,
            .settings-form-4grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .settings-form-3grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .settings-slides-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .settings-filter-bar { width: auto; }
            .sm\:gap-3\.5 { gap: 0.875rem; }
            .sm\:h-6\.5 { height: 1.625rem; }
        }
        @media (min-width: 768px) {
            .settings-status-4grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .settings-register-table-wrap { display: block; }
            .settings-register-mobile { display: none; }
        }

        /* Notebook (1024px - 1279px) */
        @media (min-width: 1024px) {
            .settings-main { padding: 26px 28px; }
            .settings-shell { max-width: 1180px; }
            .settings-modules-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 18px;
            }
            .settings-module-span-2 {
                grid-column: span 2 / span 2;
            }
            .settings-form-4grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
            .settings-slides-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); }
        }

        /* Desktop (1280px - 1535px) */
        @media (min-width: 1280px) {
            .settings-main { padding: 30px 36px; }
            .settings-shell { max-width: 1440px; }
            .settings-comms-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 24px;
                align-items: stretch;
            }
            /* Keep 2x2 internal grids inside side-by-side LINE & SMTP cards so fields stay spacious */
            .settings-comms-grid .settings-status-4grid,
            .settings-comms-grid .settings-form-4grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }

        /* Large Displays & Ultrawide (>= 1536px / 1920px+) */
        @media (min-width: 1536px) {
            .settings-main { padding: 36px 44px; }
            .settings-shell { max-width: 1760px; }
            .settings-modules-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 20px;
            }
            .settings-module-span-2 {
                grid-column: auto;
            }
            .settings-cert-top-grid {
                grid-template-columns: 4fr 8fr;
                gap: 20px;
                align-items: stretch;
                margin-bottom: 20px;
            }
            .settings-cert-top-grid #cert-num-status-pills {
                grid-template-columns: minmax(0, 1fr) !important;
                margin-bottom: 0 !important;
            }
            .settings-cert-top-grid .settings-cert-config-box {
                margin-bottom: 0 !important;
            }
            .settings-slides-grid { grid-template-columns: repeat(5, minmax(0, 1fr)); }
        }
        @media (min-width: 1760px) {
            .settings-comms-grid .settings-status-4grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden relative w-full h-full min-w-0">
        <!-- Mobile & Tablet Header -->
        <header class="md:hidden bg-slate-900 text-white p-3.5 sm:p-4 flex justify-between items-center z-20 shadow-sm shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors focus:outline-none" aria-label="Open Menu">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-black text-white leading-tight">DIGIT<span class="text-blue-400">.ADMIN</span></h1>
                    <p class="text-[10px] text-slate-400 font-medium">ตั้งค่าระบบ</p>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-500/90 hover:bg-red-600 text-white rounded-xl transition-colors flex items-center justify-center" title="ออกจากระบบ"><i class="ph-bold ph-sign-out text-base"></i></a>
        </header>

        <!-- Main Body -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto settings-main">
            <div class="settings-shell space-y-5 sm:space-y-6 lg:space-y-7">
                
                <!-- Page Title -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-xs sm:text-sm font-bold mb-2">
                            <i class="ph-bold ph-sliders"></i> System Settings
                        </div>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight">ตั้งค่าระบบ (Settings)</h1>
                        <p class="text-slate-500 font-medium text-xs sm:text-sm lg:text-base mt-1">จัดการการตั้งค่าระบบ ข้อมูลเว็บไซต์ และเปิด-ปิดฟังก์ชันต่างๆ</p>
                    </div>
                </div>

                <!-- CARD 1: Maintenance Mode -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-6 lg:p-8 transition-all hover:border-slate-300">
                    <h2 class="text-lg sm:text-xl font-black text-slate-800 mb-4 sm:mb-6 flex items-center gap-2.5">
                        <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-red-100 text-red-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                            <i class="ph-fill ph-gear"></i>
                        </span>
                        <span>ตั้งค่าระบบ (System Settings)</span>
                    </h2>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-4 sm:p-5 rounded-2xl bg-gradient-to-br from-slate-50/70 to-white border border-slate-200">
                        <div class="flex items-start sm:items-center gap-3.5">
                            <div class="w-11 h-11 sm:w-14 sm:h-14 bg-red-100 text-red-600 rounded-xl sm:rounded-2xl flex items-center justify-center text-2xl sm:text-3xl shrink-0 shadow-sm">
                                <i class="ph-fill ph-warning-octagon"></i>
                            </div>
                            <div class="flex-1 min-w-0">
                                <h3 class="text-sm sm:text-base font-bold text-slate-800 leading-snug">โหมดปิดปรับปรุงระบบ (Maintenance Mode)</h3>
                                <p class="text-xs sm:text-sm text-slate-500 mt-0.5">ปิดการเข้าถึงระบบสำหรับผู้ใช้ทั่วไป (แอดมินยังคงเข้าใช้งานได้ตามปกติ)</p>
                            </div>
                        </div>
                        <label for="toggleMaintenance" class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center">
                            <input type="checkbox" id="toggleMaintenance" class="sr-only peer" onchange="toggleMaintenanceTime()">
                            <div class="w-12 h-6 sm:w-14 sm:h-7 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 sm:after:h-6 sm:after:w-6 after:transition-all peer-checked:bg-red-600"></div>
                        </label>
                    </div>

                    <div id="maintenance-time-container" class="mt-4 pt-4 border-t border-slate-100 hidden">
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">กำหนดเวลาเปิดระบบ (เวลานับถอยหลัง)</label>
                        <input type="datetime-local" id="maintenanceEndTime" onchange="saveSettings(false)" class="w-full sm:w-auto px-4 py-2.5 sm:py-3 rounded-xl border border-slate-200 bg-white focus:border-red-500 focus:ring-2 focus:ring-red-100 outline-none text-xs sm:text-sm font-medium">
                        <p class="text-xs text-slate-500 mt-2">* หากไม่ต้องการแสดงเวลานับถอยหลัง ให้ปล่อยช่องนี้ว่างไว้</p>
                    </div>
                </div>

                <!-- CARD 2: Public Modules Control -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-6 lg:p-8 transition-all hover:border-slate-300">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 sm:mb-6 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-lg sm:text-xl font-black text-slate-800 flex items-center gap-2.5">
                                <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-orange-100 text-[#f15927] flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-bold ph-sliders"></i>
                                </span>
                                <span>เปิด/ปิด การแสดงผลหน้าเพจและเมนูบนเว็บไซต์</span>
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">ควบคุมการเปิดหรือปิดการเข้าถึงหน้าเว็บและเมนูสำหรับบุคคลทั่วไป (แอดมินยังคงเข้าดูเพื่อทดสอบได้เสมอ)</p>
                        </div>
                        <span class="inline-flex items-center gap-1.5 px-3 py-1 bg-emerald-50 text-emerald-700 text-xs font-semibold rounded-full border border-emerald-200 shrink-0 self-start sm:self-auto">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                            <span>บันทึกอัตโนมัติ</span>
                        </span>
                    </div>

                    <div class="settings-modules-grid">
                        <!-- Module 1: Alumni Network -->
                        <div class="rounded-2xl border border-slate-200 p-4 sm:p-5 bg-gradient-to-br from-slate-50/70 to-white hover:border-indigo-300 transition-all flex flex-col justify-between h-full">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                                <div class="flex items-start sm:items-center gap-3 sm:gap-3.5">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-indigo-100/80 text-indigo-600 flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                                        <i class="ph-fill ph-student"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm sm:text-base font-bold text-slate-800">เครือข่ายและทำเนียบศิษย์เก่า (Alumni Network)</h3>
                                            <span id="badge-alumni-status" class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-100 text-emerald-700 transition-colors">เปิดใช้งาน</span>
                                        </div>
                                        <p class="text-xs text-slate-500 mt-0.5">เปิด/ปิด การแสดงผลหน้าทำเนียบศิษย์เก่า (alumni.php) และเมนูในแถบนำทางหลัก</p>
                                        <div class="mt-2.5 flex items-center gap-2 flex-wrap">
                                            <a href="../../alumni.php" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700 transition-colors">
                                                <i class="ph-bold ph-lock-key"></i> มุมมองทั่วไป (Public)
                                            </a>
                                            <a href="../../alumni.php?preview=1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-[11px] font-semibold text-indigo-700 transition-colors">
                                                <i class="ph-bold ph-eye"></i> มุมมองแอดมิน (Preview)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center">
                                    <input type="checkbox" id="toggleAlumniModule" class="sr-only peer" checked onchange="updateModuleStatusBadges(); saveSettings(true);">
                                    <div class="w-12 h-6 sm:w-13 sm:h-6.5 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                </label>
                            </div>

                            <!-- Sub-Option: Alumni Registration -->
                            <div id="alumni-suboptions" class="mt-4 pt-3.5 border-t border-slate-200/80 transition-all">
                                <div class="rounded-xl border border-indigo-100 bg-indigo-50/40 p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center text-base sm:text-lg shrink-0 mt-0.5 sm:mt-0 shadow-xs">
                                            <i class="ph-bold ph-identification-badge"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-xs sm:text-sm font-bold text-slate-800">เปิดรับลงทะเบียน / อัปเดตข้อมูลศิษย์เก่า</span>
                                                <span id="badge-alumni-reg-status" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700 transition-colors">เปิดรับลงทะเบียน</span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">เมื่อปิด บุคคลทั่วไปจะไม่สามารถส่งฟอร์มลงทะเบียนศิษย์เก่าใหม่ได้ และหน้าเว็บ alumni.php จะซ่อนปุ่มและแบบฟอร์มลงทะเบียนทั้งหมด</p>
                                        </div>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center ml-2">
                                        <input type="checkbox" id="toggleAlumniRegister" class="sr-only peer" checked onchange="updateModuleStatusBadges(); saveSettings(true);">
                                        <div class="w-11 h-5.5 sm:w-12 sm:h-6 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4.5 after:w-4.5 sm:after:h-5 sm:after:w-5 after:transition-all peer-checked:bg-indigo-600"></div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Module 2: Career & Internship Hub -->
                        <div class="rounded-2xl border border-slate-200 p-4 sm:p-5 bg-gradient-to-br from-slate-50/70 to-white hover:border-orange-300 transition-all flex flex-col justify-between h-full">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                                <div class="flex items-start sm:items-center gap-3 sm:gap-3.5">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-orange-100/80 text-[#f15927] flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                                        <i class="ph-fill ph-briefcase"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm sm:text-base font-bold text-slate-800">ศูนย์รวมงานและฝึกงาน (Career & Internship Hub)</h3>
                                            <span id="badge-jobs-status" class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-100 text-emerald-700 transition-colors">เปิดใช้งาน</span>
                                        </div>
                                        <p class="text-xs text-slate-500 mt-0.5">เปิด/ปิด การแสดงผลหน้าประกาศงาน (jobs.php) และเมนูในแถบนำทางหลัก</p>
                                        <div class="mt-2.5 flex items-center gap-2 flex-wrap">
                                            <a href="../../jobs.php" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700 transition-colors">
                                                <i class="ph-bold ph-lock-key"></i> มุมมองทั่วไป (Public)
                                            </a>
                                            <a href="../../jobs.php?preview=1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-[11px] font-semibold text-[#f15927] transition-colors">
                                                <i class="ph-bold ph-eye"></i> มุมมองแอดมิน (Preview)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center">
                                    <input type="checkbox" id="toggleJobsModule" class="sr-only peer" checked onchange="updateModuleStatusBadges(); saveSettings(true);">
                                    <div class="w-12 h-6 sm:w-13 sm:h-6.5 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[#f15927]"></div>
                                </label>
                            </div>

                            <!-- Sub-Option: Job Posting -->
                            <div id="jobs-suboptions" class="mt-4 pt-3.5 border-t border-slate-200/80 transition-all">
                                <div class="rounded-xl border border-orange-100 bg-orange-50/40 p-3 sm:p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div class="flex items-start gap-3">
                                        <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-orange-100 text-[#f15927] flex items-center justify-center text-base sm:text-lg shrink-0 mt-0.5 sm:mt-0 shadow-xs">
                                            <i class="ph-bold ph-plus-circle"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-2 flex-wrap">
                                                <span class="text-xs sm:text-sm font-bold text-slate-800">เปิดรับฝากประกาศงานจากสถานประกอบการ</span>
                                                <span id="badge-jobs-post-status" class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700 transition-colors">เปิดรับประกาศงาน</span>
                                            </div>
                                            <p class="text-[11px] text-slate-500 mt-0.5 leading-relaxed">เมื่อปิด บุคคลทั่วไปหรือสถานประกอบการจะไม่สามารถส่งแบบฟอร์มประกาศงานใหม่ได้ และหน้าเว็บ jobs.php จะซ่อนหัวข้อฝากประกาศงานทั้งหมด</p>
                                        </div>
                                    </div>
                                    <label class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center ml-2">
                                        <input type="checkbox" id="toggleJobsPost" class="sr-only peer" checked onchange="updateModuleStatusBadges(); saveSettings(true);">
                                        <div class="w-11 h-5.5 sm:w-12 sm:h-6 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4.5 after:w-4.5 sm:after:h-5 sm:after:w-5 after:transition-all peer-checked:bg-[#f15927]"></div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        <!-- Module 3: Student Voice & Academic Grievance -->
                        <div class="settings-module-span-2 rounded-2xl border border-slate-200 p-4 sm:p-5 bg-gradient-to-br from-slate-50/70 to-white hover:border-amber-300 transition-all flex flex-col justify-between h-full">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4">
                                <div class="flex items-start sm:items-center gap-3 sm:gap-3.5">
                                    <div class="w-10 h-10 sm:w-12 sm:h-12 rounded-xl sm:rounded-2xl bg-amber-100/80 text-amber-600 flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                                        <i class="ph-fill ph-megaphone-simple"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <h3 class="text-sm sm:text-base font-bold text-slate-800">ระบบรับฟังเสียงนักศึกษาและเรื่องร้องทุกข์ (Student Voice)</h3>
                                            <span id="badge-grievance-status" class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-100 text-emerald-700 transition-colors">เปิดใช้งาน</span>
                                        </div>
                                        <p class="text-xs text-slate-500 mt-0.5">เปิด/ปิด การแสดงผลหน้ารับเรื่องร้องเรียน (grievance.php) และเมนูในแถบนำทางหลัก</p>
                                        <div class="mt-2.5 flex items-center gap-2 flex-wrap">
                                            <a href="../../grievance.php" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-[11px] font-semibold text-slate-700 transition-colors">
                                                <i class="ph-bold ph-lock-key"></i> มุมมองทั่วไป (Public)
                                            </a>
                                            <a href="../../grievance.php?preview=1" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-amber-50 hover:bg-amber-100 text-[11px] font-semibold text-amber-700 transition-colors">
                                                <i class="ph-bold ph-eye"></i> มุมมองแอดมิน (Preview)
                                            </a>
                                        </div>
                                    </div>
                                </div>
                                <label class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center">
                                    <input type="checkbox" id="toggleGrievanceModule" class="sr-only peer" checked onchange="updateModuleStatusBadges(); saveSettings(true);">
                                    <div class="w-12 h-6 sm:w-13 sm:h-6.5 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-amber-500"></div>
                                </label>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- CARD 3: Popup Announcement -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-6 lg:p-8 transition-all hover:border-slate-300">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 sm:mb-6">
                        <h2 class="text-lg sm:text-xl font-black text-slate-800 flex items-center gap-2.5">
                            <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-blue-100 text-blue-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                <i class="ph-fill ph-chat-centered-text"></i>
                            </span>
                            <span>กล่องประกาศป๊อปอัปหน้าแรก (Popup Modal)</span>
                        </h2>
                        <button type="button" onclick="openAdminPopupPreview()" class="px-4 py-2 bg-indigo-50 hover:bg-indigo-600 text-indigo-600 hover:text-white border border-indigo-200 font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 shrink-0 active:scale-95 shadow-2xs">
                            <i class="ph-bold ph-play-circle text-base"></i>
                            <span>ดูตัวอย่าง Popup สไลด์</span>
                        </button>
                    </div>

                    <!-- Toggle Section -->
                    <div class="bg-blue-50/60 rounded-2xl p-4 sm:p-5 mb-6 flex flex-col sm:flex-row sm:items-center justify-between gap-3 border border-blue-100">
                        <div>
                            <span class="font-bold text-blue-900 text-sm sm:text-base block">เปิดใช้งาน Popup แจ้งเตือนหน้าแรก</span>
                            <span class="text-xs text-blue-700/80 mt-0.5 block">แสดงหน้าต่างข่าวสารสำคัญทันทีที่ผู้ใช้เปิดเข้ามายังหน้าแรกของเว็บไซต์</span>
                        </div>
                        <label for="togglePopup" class="relative inline-flex items-center cursor-pointer shrink-0 self-end sm:self-center">
                            <input type="checkbox" id="togglePopup" class="sr-only peer">
                            <div class="w-12 h-6 sm:w-14 sm:h-7 bg-slate-300 rounded-full peer peer-checked:after:translate-x-full after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 sm:after:h-6 sm:after:w-6 after:transition-all peer-checked:bg-blue-600"></div>
                        </label>
                    </div>

                    <div id="popup-content-container" class="space-y-5 sm:space-y-6 hidden">
                        <!-- Title -->
                        <div>
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-2">หัวข้อประกาศ</label>
                            <textarea id="popup-title" rows="2" class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all font-bold text-slate-800 text-xs sm:text-sm" placeholder="(กิจกรรมบังคับ) อบรมโครงการเสริมสร้างความรู้..."></textarea>
                        </div>

                        <!-- Messages List -->
                        <div>
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                <label class="block text-xs sm:text-sm font-bold text-slate-700">รายละเอียดหรือเนื้อหา (ข้อความประกาศ)</label>
                                <span id="popup-pair-hint" class="text-[11px] text-blue-600 bg-blue-50 border border-blue-200 px-2.5 py-0.5 rounded-full font-medium">
                                    ข้อความ #1 จะแสดงคู่กับ สไลด์ #1 อัตโนมัติ
                                </span>
                            </div>
                            <div id="popup-messages-list" class="space-y-3 mb-3">
                                <!-- JS will populate items here -->
                            </div>
                            <button type="button" onclick="addPopupMessage()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-all flex items-center gap-2 text-xs sm:text-sm active:scale-98">
                                <i class="ph-bold ph-plus"></i> เพิ่มข้อความ
                            </button>
                        </div>

                        <!-- Image Upload & URL (Multi-Slide & Auto-Loop) -->
                        <div>
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3 pb-2 border-b border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span class="w-7 h-7 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center text-base shrink-0">
                                        <i class="ph-bold ph-images"></i>
                                    </span>
                                    <label class="block text-xs sm:text-sm font-bold text-slate-800">
                                        รูปภาพประกอบประกาศ (Popup Slide Banner)
                                    </label>
                                    <span id="popup-slide-count-badge" class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 text-[11px] font-bold">0 รูป</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none bg-emerald-50 hover:bg-emerald-100 px-3 py-1.5 rounded-xl border border-emerald-200 transition-colors" title="แสดงข้อความ #1 คู่กับสไลด์ #1, ข้อความ #2 คู่กับสไลด์ #2">
                                        <input type="checkbox" id="popup-sync-message" checked onchange="onPopupSyncToggleChange()" class="w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500">
                                        <span>จับคู่ข้อความตามสไลด์ (1:1)</span>
                                    </label>
                                    <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-700 cursor-pointer select-none bg-blue-50/80 hover:bg-blue-100/80 px-3 py-1.5 rounded-xl border border-blue-200 transition-colors">
                                        <input type="checkbox" id="popup-auto-loop" checked onchange="restartAdminPreviewLoop()" class="w-4 h-4 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                                        <span>เลื่อนสไลด์วนลูปอัตโนมัติ</span>
                                    </label>
                                    <div class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 bg-slate-100 px-3 py-1.5 rounded-xl border border-slate-200">
                                        <i class="ph-bold ph-timer text-blue-600"></i>
                                        <span class="text-[11px] text-slate-500">ความเร็ว:</span>
                                        <select id="popup-slide-interval" onchange="restartAdminPreviewLoop()" class="bg-transparent font-bold text-slate-700 outline-none cursor-pointer text-xs">
                                            <option value="2500">ทุก 2.5 วินาที</option>
                                            <option value="3500" selected>ทุก 3.5 วินาที</option>
                                            <option value="5000">ทุก 5 วินาที</option>
                                            <option value="7000">ทุก 7 วินาที</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <input type="file" id="popup-image-file" accept="image/*" multiple class="hidden" onchange="handlePopupFileSelect(this)">

                            <!-- Main Layout: 2-Column on Desktop (Preview Left, Management Right) -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 p-4 sm:p-5 rounded-2xl bg-slate-50/60 border border-slate-200">
                                
                                <!-- Left Column: Live Interactive Preview Box (lg:col-span-4) -->
                                <div class="lg:col-span-4 flex flex-col gap-2">
                                    <div class="flex items-center justify-between text-xs font-bold text-slate-600">
                                        <span class="flex items-center gap-1.5"><i class="ph-bold ph-eye text-blue-500"></i> พรีวิวสไลด์</span>
                                        <span class="text-[11px] text-slate-400 font-medium">(คลิกที่รูปเพื่อดูภาพขยาย 🔍)</span>
                                    </div>

                                    <!-- Preview Display Card -->
                                    <div class="relative w-full h-64 sm:h-72 rounded-2xl bg-white border border-slate-200 shadow-xs overflow-hidden flex items-center justify-center group select-none transition-all">
                                        
                                        <!-- Active Image with zoom click -->
                                        <img id="popup-image-preview" src="" onclick="openAdminImageLightbox(adminPreviewIdx)" class="w-full h-full object-contain p-2 bg-slate-50/50 hidden transition-all duration-300 group-hover:scale-[1.02]" style="cursor: pointer;" alt="Preview" title="คลิกเพื่อดูภาพขนาดเต็ม (Zoom)">
                                        
                                        <!-- Slide Index Pill -->
                                        <div id="popup-preview-counter" class="hidden absolute top-3 left-3 px-2.5 py-1 rounded-full bg-black/60 backdrop-blur-md text-white text-[11px] font-bold z-10 pointer-events-none shadow-sm">
                                            1 / 1
                                        </div>

                                        <!-- Quick Zoom Button Top-Right -->
                                        <button type="button" id="popup-preview-zoom-btn" onclick="openAdminImageLightbox(adminPreviewIdx)" class="hidden absolute top-3 right-3 px-2.5 py-1 rounded-full bg-black/60 hover:bg-blue-600 backdrop-blur-md text-white text-[11px] font-bold z-10 flex items-center gap-1 transition-all shadow-sm" title="คลิกดูภาพขนาดเต็ม">
                                            <i class="ph-bold ph-magnifying-glass-plus text-sm"></i>
                                            <span>ขยาย</span>
                                        </button>

                                        <!-- Previous Button -->
                                        <button type="button" id="popup-preview-prev" onclick="stepAdminPreviewSlide(-1)" class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-slate-900 text-white flex items-center justify-center transition-all z-10 shadow-sm" aria-label="Previous Slide">
                                            <i class="ph-bold ph-caret-left text-sm"></i>
                                        </button>

                                        <!-- Next Button -->
                                        <button type="button" id="popup-preview-next" onclick="stepAdminPreviewSlide(1)" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 rounded-full bg-black/50 hover:bg-slate-900 text-white flex items-center justify-center transition-all z-10 shadow-sm" aria-label="Next Slide">
                                            <i class="ph-bold ph-caret-right text-sm"></i>
                                        </button>

                                        <!-- Click to Zoom Hover Prompt Bar -->
                                        <div id="popup-preview-hover-hint" onclick="openAdminImageLightbox(adminPreviewIdx)" class="hidden absolute bottom-0 inset-x-0 py-2 bg-gradient-to-t from-black/75 via-black/50 to-transparent text-white text-xs font-semibold text-center group-hover:flex items-center justify-center gap-1.5 transition-all cursor-pointer z-10">
                                            <i class="ph-bold ph-magnifying-glass-plus text-sm"></i>
                                            <span>คลิกเพื่อดูรูปภาพขนาดเต็ม</span>
                                        </div>

                                        <!-- Empty Dropzone State -->
                                        <div id="popup-image-icon" onclick="document.getElementById('popup-image-file').click()" class="flex flex-col items-center justify-center text-slate-400 hover:text-blue-600 p-6 text-center cursor-pointer w-full h-full transition-colors">
                                            <div class="w-14 h-14 rounded-2xl bg-blue-50 text-blue-500 flex items-center justify-center text-3xl mb-2.5 shadow-2xs">
                                                <i class="ph-duotone ph-cloud-arrow-up"></i>
                                            </div>
                                            <span class="text-sm font-bold text-slate-700">คลิกเพื่อแนบรูปภาพสไลด์</span>
                                            <span class="text-xs text-slate-400 mt-0.5">รองรับไฟล์ JPG, PNG, WebP, GIF (เลือกได้หลายรูป)</span>
                                        </div>
                                    </div>

                                    <!-- Live Paired Message Preview for Active Slide -->
                                    <div id="popup-preview-caption-box" class="hidden rounded-xl bg-white border border-slate-200 p-2.5 shadow-2xs">
                                        <div class="flex items-center justify-between gap-2 mb-1">
                                            <span id="popup-preview-caption-label" class="text-[11px] font-bold text-blue-600 flex items-center gap-1">
                                                <i class="ph-fill ph-chat-text"></i> ข้อความคู่กับสไลด์ #1
                                            </span>
                                        </div>
                                        <p id="popup-preview-caption-text" class="text-xs text-slate-700 leading-relaxed whitespace-pre-wrap line-clamp-3"></p>
                                    </div>

                                    <!-- Bottom Helper Text / Button -->
                                    <div class="flex items-center justify-between text-[11px] text-slate-400 pt-0.5">
                                        <span>* รูปภาพจะไม่ถูกตัดขอบ (Fit Ratio)</span>
                                        <button type="button" onclick="document.getElementById('popup-image-file').click()" class="text-blue-600 hover:text-blue-800 font-bold inline-flex items-center gap-1">
                                            <i class="ph-bold ph-plus"></i> เพิ่มรูปภาพ
                                        </button>
                                    </div>
                                </div>

                                <!-- Right Column: Image Management & Thumbnails (lg:col-span-8) -->
                                <div class="lg:col-span-8 flex flex-col justify-between gap-4">
                                    <div class="space-y-4">
                                        
                                        <!-- Actions Toolbar & URL Add -->
                                        <div class="bg-white p-3.5 sm:p-4 rounded-xl border border-slate-200 shadow-2xs space-y-3">
                                            <div class="flex flex-wrap items-center justify-between gap-2.5">
                                                <button type="button" onclick="document.getElementById('popup-image-file').click()" class="px-4 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center gap-2 active:scale-95 shadow-sm">
                                                    <i class="ph-bold ph-upload-simple text-base"></i>
                                                    <span>+ แนบรูปภาพจากเครื่อง (เลือกได้หลายรูป)</span>
                                                </button>
                                                <button type="button" id="popup-remove-img-btn" onclick="clearPopupImage()" class="hidden px-3.5 py-2.5 bg-red-50 hover:bg-red-600 text-red-600 hover:text-white border border-red-200 font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center gap-1.5 active:scale-95">
                                                    <i class="ph-bold ph-trash text-sm"></i>
                                                    <span>ล้างทั้งหมด</span>
                                                </button>
                                            </div>

                                            <!-- Add Image via URL -->
                                            <div class="flex flex-col sm:flex-row gap-2 pt-1 border-t border-slate-100">
                                                <div class="relative flex-1">
                                                    <i class="ph-bold ph-link absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                                    <input type="text" id="popup-image-url" onkeydown="if(event.key==='Enter'){event.preventDefault();addPopupUrlToSlide();}" class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50/60 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-xs sm:text-sm font-medium" placeholder="หรือวางลิงก์รูปภาพ https://example.com/image.jpg แล้วกดเพิ่ม">
                                                </div>
                                                <button type="button" onclick="addPopupUrlToSlide()" class="px-4 py-2.5 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 shrink-0 active:scale-95 shadow-2xs">
                                                    <i class="ph-bold ph-plus text-sm"></i>
                                                    <span>เพิ่มลิงก์รูป</span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Thumbnails Grid -->
                                        <div>
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-xs font-bold text-slate-700 flex items-center gap-1.5">
                                                    <i class="ph-bold ph-list-numbers text-blue-600"></i>
                                                    <span>รายการรูปภาพในสไลด์</span>
                                                </span>
                                                <span class="text-[11px] text-slate-400">(คลิกที่ภาพเพื่อดูภาพขยาย 🔍)</span>
                                            </div>
                                            
                                            <div id="popup-slides-strip" class="settings-slides-grid">
                                                <!-- Populated by JS -->
                                            </div>
                                        </div>

                                    </div>

                                    <div class="p-3 bg-blue-50/60 rounded-xl border border-blue-100 text-[11px] text-blue-900 leading-relaxed flex items-start gap-2">
                                        <i class="ph-fill ph-info text-blue-600 text-sm shrink-0 mt-0.5"></i>
                                        <div>
                                            <b>คำแนะนำ:</b> สามารถคลิกที่รูปภาพสไลด์เพื่อเปิดดูภาพขนาดเต็มแบบคมชัดได้ตลอดเวลา และหากเพิ่มภาพตั้งแต่ 2 รูปขึ้นไป ระบบจะเล่นสไลด์วนลูปอัตโนมัติบนหน้าแรกให้อัตโนมัติครับ
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="settings-comms-grid">
                <!-- CARD 4: LINE Messaging API Diagnostics, Config & Test -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-6 lg:p-8 transition-all hover:border-slate-300 flex flex-col justify-between h-full">
                    <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 sm:mb-5">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg sm:text-xl font-black text-slate-800 flex items-center gap-2.5">
                                    <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                        <i class="ph-fill ph-chat-circle-dots"></i>
                                    </span>
                                    <span>การแจ้งเตือนผ่าน LINE (LINE Messaging API)</span>
                                </h2>
                                <span id="line-lock-badge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <i class="ph-bold ph-lock-key"></i> ล็อกอยู่
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">ตั้งค่า Token / User ID โดยตรงจากหน้านี้ได้ทันที (ไม่ต้องแก้ <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">.env</code> เอง) พร้อมตรวจสถานะและทดสอบส่งจากเซิร์ฟเวอร์จริง</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" id="testLineBtn" onclick="testLineNotification()" class="hidden settings-mobile-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-2 shrink-0 active:scale-95 shadow-sm">
                                <i class="ph-bold ph-paper-plane-tilt text-base"></i>
                                <span>ทดสอบส่งข้อความ LINE</span>
                            </button>
                            <button type="button" id="lockLineBtn" onclick="lockSensitiveSection('line')" class="hidden px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 shrink-0" title="ล็อกส่วนตั้งค่า LINE">
                                <i class="ph-bold ph-lock-key text-base"></i>
                                <span>ล็อก</span>
                            </button>
                        </div>
                    </div>

                    <div id="line-locked-gate" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/80 p-6 sm:p-7 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-2xl shadow-xs">
                            <i class="ph-fill ph-lock-key"></i>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-800">ส่วนตั้งค่า LINE Messaging API ถูกล็อกด้วยรหัสผ่าน</h3>
                            <p class="text-xs text-slate-500 mt-1">กรุณากรอกรหัสผ่านเพื่อดูสถานะ แก้ไข Token / User ID หรือทดสอบส่งข้อความ</p>
                        </div>
                        <button type="button" onclick="unlockSensitiveSection('line')" class="settings-mobile-full px-5 py-2.5 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                            <i class="ph-bold ph-lock-key-open text-base"></i>
                            <span>ปลดล็อกด้วยรหัสผ่าน</span>
                        </button>
                    </div>

                    <div id="line-unlocked-body" class="hidden">
                    <div id="line-status-grid" class="settings-status-4grid">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">แหล่งเก็บค่า LINE</div>
                            <div id="line-stat-env" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">LINE Token</div>
                            <div id="line-stat-token" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">LINE User ID</div>
                            <div id="line-stat-userid" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">SSL CA Bundle</div>
                            <div id="line-stat-ca" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                    </div>

                    <div id="line-last-attempt" class="hidden mt-3 p-3 rounded-xl border text-xs leading-relaxed"></div>

                    <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="ph-bold ph-key text-indigo-600"></i>
                                <span>ตั้งค่า / อัปเดต Token และ User ID ผ่านหน้าเว็บ</span>
                            </h3>
                            <span class="text-[11px] text-slate-500">บันทึกลงทั้ง .env และฐานข้อมูลเข้ารหัสอัตโนมัติ</span>
                        </div>
                        <div class="settings-form-2grid">
                            <div>
                                <label for="lineTokenInput" class="block text-xs font-bold text-slate-700 mb-1">LINE Channel Access Token (long-lived)</label>
                                <div class="relative">
                                    <input type="text" id="lineTokenInput" name="cfg_line_api_token_nonce" autocomplete="off" data-lpignore="true" data-1p-ignore="true" readonly onfocus="this.removeAttribute('readonly')" style="-webkit-text-security: disc;" class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="เว้นว่างถ้าใช้ Token เดิม หรือวาง Token ใหม่...">
                                    <button type="button" onclick="toggleLineTokenVisibility()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1" title="แสดง/ซ่อน Token">
                                        <i id="lineTokenEyeIcon" class="ph-bold ph-eye text-base"></i>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <label for="lineUserIdInput" class="block text-xs font-bold text-slate-700 mb-1">LINE User ID ผู้รับแจ้งเตือน (ขึ้นต้นด้วย U... / C...)</label>
                                <input type="search" id="lineUserIdInput" name="cfg_line_recipient_nonce" autocomplete="off" data-lpignore="true" data-1p-ignore="true" readonly onfocus="this.removeAttribute('readonly')" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="เช่น Uacbaec986578826591b4e5de5d291f35">
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                            <span class="text-[11px] text-slate-500">เพื่อความปลอดภัย ระบบจะไม่ส่ง Token เต็มกลับมายังเบราว์เซอร์หลังบันทึก</span>
                            <button type="button" id="saveLineConfigBtn" onclick="saveLineConfig(true)" class="settings-mobile-full px-4 py-2 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 active:scale-95 shadow-sm">
                                <i class="ph-bold ph-floppy-disk text-base"></i>
                                <span>บันทึกและทดสอบส่ง LINE</span>
                            </button>
                        </div>
                    </div>
                    </div>

                    <div id="line-test-result" class="hidden mt-4 p-3.5 rounded-xl border text-xs sm:text-sm leading-relaxed"></div>
                    </div>
                </div>

                <!-- CARD 5: SMTP Email Diagnostics, Config & Test -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-6 lg:p-8 transition-all hover:border-slate-300 flex flex-col justify-between h-full">
                    <div>
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-4 sm:mb-5">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg sm:text-xl font-black text-slate-800 flex items-center gap-2.5">
                                    <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                        <i class="ph-fill ph-envelope-simple"></i>
                                    </span>
                                    <span>การส่งอีเมลแจ้งเตือนและรีเซ็ตรหัสผ่าน (SMTP / Gmail)</span>
                                </h2>
                                <span id="mail-lock-badge" class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                    <i class="ph-bold ph-lock-key"></i> ล็อกอยู่
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">ตรวจสถานะการส่งอีเมลจริงบนโฮสต์ ทดสอบส่งไปยัง <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">@gmail.com</code> / <code class="px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-semibold">@crru.ac.th</code> และอัปเดต Gmail App Password ได้จากหน้านี้ทันที</p>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" id="testMailBtn" onclick="testMailNotification()" class="hidden settings-mobile-full px-4 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-2 shrink-0 active:scale-95 shadow-sm">
                                <i class="ph-bold ph-paper-plane-tilt text-base"></i>
                                <span>ทดสอบส่งอีเมล</span>
                            </button>
                            <button type="button" id="lockMailBtn" onclick="lockSensitiveSection('mail')" class="hidden px-3 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 shrink-0" title="ล็อกส่วนตั้งค่า SMTP / Gmail">
                                <i class="ph-bold ph-lock-key text-base"></i>
                                <span>ล็อก</span>
                            </button>
                        </div>
                    </div>

                    <div id="mail-locked-gate" class="rounded-2xl border border-dashed border-slate-300 bg-slate-50/80 p-6 sm:p-7 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-amber-100 text-amber-600 flex items-center justify-center text-2xl shadow-xs">
                            <i class="ph-fill ph-lock-key"></i>
                        </div>
                        <div>
                            <h3 class="text-sm sm:text-base font-bold text-slate-800">ส่วนตั้งค่า SMTP / Gmail ถูกล็อกด้วยรหัสผ่าน</h3>
                            <p class="text-xs text-slate-500 mt-1">กรุณากรอกรหัสผ่านเพื่อดูสถานะ แก้ไขรหัสผ่าน Gmail App Password หรือทดสอบส่งอีเมล</p>
                        </div>
                        <button type="button" onclick="unlockSensitiveSection('mail')" class="settings-mobile-full px-5 py-2.5 bg-slate-900 hover:bg-black text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-2 shadow-sm cursor-pointer">
                            <i class="ph-bold ph-lock-key-open text-base"></i>
                            <span>ปลดล็อกด้วยรหัสผ่าน</span>
                        </button>
                    </div>

                    <div id="mail-unlocked-body" class="hidden">
                    <div id="mail-status-grid" class="settings-status-4grid">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">แหล่งเก็บค่า SMTP</div>
                            <div id="mail-stat-env" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">ผู้ส่ง (MAIL_USER)</div>
                            <div id="mail-stat-user" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">รหัสผ่าน (MAIL_PASS)</div>
                            <div id="mail-stat-pass" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-[11px] text-slate-500 font-medium">SSL CA Bundle</div>
                            <div id="mail-stat-ca" class="text-xs sm:text-sm font-bold text-slate-700 mt-0.5">กำลังตรวจ...</div>
                        </div>
                    </div>

                    <div id="mail-last-attempt" class="hidden mt-3 p-3 rounded-xl border text-xs leading-relaxed"></div>

                    <div class="mt-4 p-4 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <h3 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="ph-bold ph-key text-indigo-600"></i>
                                <span>ตั้งค่า / ทดสอบบัญชีส่งอีเมล (รองรับ Gmail App Password 16 หลัก)</span>
                            </h3>
                            <span class="text-[11px] text-slate-500">บันทึกลงทั้ง .env และฐานข้อมูลเข้ารหัสอัตโนมัติ</span>
                        </div>

                        <div class="settings-form-4grid">
                            <div>
                                <label for="mailHostInput" class="block text-xs font-bold text-slate-700 mb-1">SMTP Host</label>
                                <input type="text" id="mailHostInput" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="smtp.gmail.com">
                            </div>
                            <div>
                                <label for="mailPortInput" class="block text-xs font-bold text-slate-700 mb-1">SMTP Port</label>
                                <input type="number" id="mailPortInput" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="587">
                            </div>
                            <div>
                                <label for="mailUserInput" class="block text-xs font-bold text-slate-700 mb-1">อีเมลผู้ส่ง (MAIL_USER)</label>
                                <input type="email" id="mailUserInput" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="act.digit.v1@gmail.com">
                            </div>
                            <div>
                                <label for="mailPassInput" class="block text-xs font-bold text-slate-700 mb-1">App Password (MAIL_PASS)</label>
                                <div class="relative">
                                    <input type="text" id="mailPassInput" name="cfg_smtp_pass_nonce" autocomplete="off" data-lpignore="true" data-1p-ignore="true" readonly onfocus="this.removeAttribute('readonly')" style="-webkit-text-security: disc;" class="w-full px-3.5 py-2.5 pr-10 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="เว้นว่างถ้าใช้รหัสเดิม หรือวางรหัสใหม่">
                                    <button type="button" onclick="toggleMailPassVisibility()" class="absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-700 p-1" title="แสดง/ซ่อนรหัสผ่าน">
                                        <i id="mailPassEyeIcon" class="ph-bold ph-eye text-base"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="settings-form-2grid items-end pt-1">
                            <div>
                                <label for="mailTestRecipientInput" class="block text-xs font-bold text-slate-700 mb-1">อีเมลปลายทางสำหรับทดสอบส่ง</label>
                                <input type="email" id="mailTestRecipientInput" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm font-medium" placeholder="เช่น yourname@gmail.com หรือ @crru.ac.th">
                            </div>
                            <div class="flex flex-wrap items-center justify-end gap-2">
                                <button type="button" id="saveMailConfigBtn" onclick="saveMailConfig(true)" class="settings-mobile-full px-4 py-2.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 active:scale-95 shadow-sm">
                                    <i class="ph-bold ph-floppy-disk text-base"></i>
                                    <span>บันทึกและทดสอบส่งอีเมล</span>
                                </button>
                            </div>
                        </div>
                    </div>
                    </div>

                    <div id="mail-test-result" class="hidden mt-4 p-3.5 rounded-xl border text-xs sm:text-sm leading-relaxed"></div>
                    </div>
                </div>
                </div>

                <!-- CARD 6: Auto Certificate Numbering & Control Register -->
                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200 shadow-sm p-4 sm:p-6 lg:p-8 transition-all hover:border-slate-300">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5 pb-4 border-b border-slate-100">
                        <div>
                            <h2 class="text-lg sm:text-xl font-black text-slate-800 flex items-center gap-2.5">
                                <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-teal-100 text-teal-600 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-bold ph-hash"></i>
                                </span>
                                <span>ทะเบียนคุมเลขหนังสือรับรองอัตโนมัติ (PDF)</span>
                            </h2>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">ระบบรันเลขที่เอกสาร <b>DIGIT.CRRU 0001/พ.ศ.</b> อัตโนมัติทุกครั้งที่ออกใบรับรอง PDF พร้อมบันทึกประวัติคุมเลขและไม่เปลืองเลขเมื่อดาวน์โหลดซ้ำในวันเดียวกัน</p>
                        </div>
                        <button type="button" onclick="loadTranscriptNumberRegister()" class="settings-mobile-full px-3.5 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 shrink-0 self-start sm:self-auto">
                            <i class="ph-bold ph-arrows-clockwise text-base"></i>
                            <span>รีเฟรชทะเบียนคุม</span>
                        </button>
                    </div>

                    <div class="settings-cert-top-grid">
                    <div id="cert-num-status-pills" class="settings-cert-pills settings-form-3grid mb-5">
                        <div class="p-3 rounded-xl border border-slate-200 bg-slate-50 text-xs text-slate-500">กำลังโหลดข้อมูลทะเบียนคุม...</div>
                    </div>

                    <!-- Config Form -->
                    <div class="settings-cert-config-box p-4 sm:p-5 rounded-2xl bg-slate-50/80 border border-slate-200 space-y-4 mb-5">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm sm:text-base font-bold text-slate-800 flex items-center gap-2">
                                <i class="ph-bold ph-sliders-horizontal text-teal-600 text-lg"></i>
                                <span>ตั้งค่ารูปแบบเลขที่หนังสือ &amp; เลขเริ่มต้น</span>
                            </h3>
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-lg bg-teal-50 border border-teal-200 text-teal-800 text-xs sm:text-sm font-bold">
                                <span>ตัวอย่างฉบับถัดไป:</span>
                                <span id="certNumLivePreview" class="font-mono">DIGIT.CRRU 0001/2569</span>
                            </div>
                        </div>

                        <div class="settings-form-3grid">
                            <div>
                                <label for="certPrefixInput" class="block text-xs font-bold text-slate-700 mb-1">คำนำหน้าเลขหนังสือ (Prefix)</label>
                                <input type="text" id="certPrefixInput" oninput="updateCertNumPreview()" maxlength="40" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none text-xs sm:text-sm font-medium" placeholder="ค่าเริ่มต้น: DIGIT.CRRU">
                            </div>
                            <div>
                                <label for="certPadDigitsSelect" class="block text-xs font-bold text-slate-700 mb-1">จำนวนหลักเลขลำดับ</label>
                                <select id="certPadDigitsSelect" onchange="updateCertNumPreview()" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none text-xs sm:text-sm font-medium">
                                    <option value="3">3 หลัก (001)</option>
                                    <option value="4" selected>4 หลัก (0001)</option>
                                    <option value="5">5 หลัก (00001)</option>
                                    <option value="6">6 หลัก (000001)</option>
                                </select>
                            </div>
                            <div>
                                <label for="certNextSeqInput" class="block text-xs font-bold text-slate-700 mb-1">เลขลำดับถัดไป (ประจำปีที่เลือก)</label>
                                <input type="number" id="certNextSeqInput" oninput="updateCertNumPreview()" min="1" max="999999" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-white focus:border-teal-500 focus:ring-2 focus:ring-teal-100 outline-none text-xs sm:text-sm font-medium" placeholder="1">
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pt-1">
                            <div class="flex flex-wrap items-center gap-4 text-xs sm:text-sm text-slate-700">
                                <label class="inline-flex items-center gap-2 cursor-pointer font-medium">
                                    <input type="checkbox" id="certIncludeYearCheck" onchange="updateCertNumPreview()" checked class="w-4 h-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                    <span>แสดงปี พ.ศ. ต่อท้าย (/พ.ศ.)</span>
                                </label>
                                <label class="inline-flex items-center gap-2 cursor-pointer font-medium">
                                    <input type="checkbox" id="certThaiDigitsCheck" onchange="updateCertNumPreview()" class="w-4 h-4 rounded border-slate-300 text-teal-600 focus:ring-teal-500">
                                    <span>แสดงเป็นเลขไทย (๐-๙)</span>
                                </label>
                            </div>
                            <button type="button" id="saveCertNumConfigBtn" onclick="saveTranscriptNumberConfig()" class="settings-mobile-full px-4 py-2.5 bg-teal-600 hover:bg-teal-700 text-white font-bold rounded-xl text-xs sm:text-sm transition-all inline-flex items-center justify-center gap-1.5 active:scale-95 shadow-sm">
                                <i class="ph-bold ph-floppy-disk text-base"></i>
                                <span>บันทึกการตั้งค่าเลขหนังสือ</span>
                            </button>
                        </div>
                        <div id="cert-num-feedback" class="hidden p-3 rounded-xl border text-xs sm:text-sm"></div>
                    </div>
                    </div>

                    <!-- Control Register Table -->
                    <div class="space-y-3">
                        <div class="flex flex-col md:flex-row md:items-center justify-between gap-2.5">
                            <h3 class="text-sm sm:text-base font-bold text-slate-800 flex items-center gap-2">
                                <i class="ph-bold ph-list-numbers text-teal-600 text-lg"></i>
                                <span>ทะเบียนคุมเลขที่ออกไปแล้ว</span>
                                <span id="certRegisterCountBadge" class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 text-xs font-bold">0 รายการ</span>
                            </h3>
                            <div class="settings-filter-bar">
                                <select id="certRegisterYearFilter" onchange="loadTranscriptNumberRegister()" class="px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-medium text-slate-700 outline-none focus:border-teal-500"></select>
                                <div class="relative flex-1 sm:flex-initial">
                                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                    <input type="text" id="certRegisterSearch" onkeydown="if(event.key==='Enter'){event.preventDefault();loadTranscriptNumberRegister();}" placeholder="ค้นหาเลขที่ / รหัส / ชื่อ..." class="w-full sm:w-56 pl-8 pr-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm outline-none focus:border-teal-500">
                                </div>
                                <button type="button" onclick="loadTranscriptNumberRegister()" class="px-3.5 py-2 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl text-xs sm:text-sm transition-all">ค้นหา</button>
                            </div>
                        </div>

                        <div class="settings-register-table-wrap overflow-x-auto rounded-2xl border border-slate-200">
                            <table class="w-full text-left border-collapse text-xs sm:text-sm">
                                <thead class="bg-slate-50 text-slate-600 border-b border-slate-200">
                                    <tr>
                                        <th class="px-3.5 py-2.5 font-bold whitespace-nowrap">เลขที่หนังสือ</th>
                                        <th class="px-3.5 py-2.5 font-bold whitespace-nowrap">วันที่ออก</th>
                                        <th class="px-3.5 py-2.5 font-bold">นักศึกษา</th>
                                        <th class="px-3.5 py-2.5 font-bold text-center whitespace-nowrap">กิจกรรม (บ/ล/อ)</th>
                                        <th class="px-3.5 py-2.5 font-bold whitespace-nowrap">ผู้ออก</th>
                                        <th class="px-3.5 py-2.5 font-bold text-right whitespace-nowrap">จัดการ</th>
                                    </tr>
                                </thead>
                                <tbody id="certRegisterTableBody" class="divide-y divide-slate-100 bg-white">
                                    <tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">กำลังโหลดข้อมูล...</td></tr>
                                </tbody>
                            </table>
                        </div>
                        <div id="certRegisterMobileList" class="settings-register-mobile">
                            <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-400">กำลังโหลดข้อมูล...</div>
                        </div>
                    </div>
                </div>

                <!-- Floating/Fixed Save Bar -->
                <div class="flex justify-end pt-2 pb-12 sm:pb-16">
                    <button id="saveBtn" onclick="saveSettings()" class="w-full sm:w-auto px-8 py-3.5 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-lg shadow-blue-500/25 hover:shadow-xl hover:shadow-blue-500/35 transition-all flex items-center justify-center gap-2 text-sm sm:text-base active:scale-98">
                        <i class="ph-bold ph-floppy-disk text-lg"></i> บันทึกการตั้งค่าทั้งหมด
                    </button>
                </div>
            </div>
        </main>
    </div>

    <script>
        const API_URL = '<?= app_url("api/index.php") ?>';
        let currentSettings = {};
        let popupMessages = [];
        let popupImages = [];
        let adminPreviewIdx = 0;
        let adminPreviewTimer = null;

        function isTruthy(val, defaultVal = true) {
            if (val === undefined || val === null) return defaultVal;
            if (typeof val === 'boolean') return val;
            if (val === 'false' || val === '0' || val === 0) return false;
            if (val === 'true' || val === '1' || val === 1) return true;
            return defaultVal;
        }

        async function loadSettings() {
            try {
                const fd = new FormData();
                fd.append('action', 'getSettings');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) {
                    csrfMeta.content = result.csrf_token;
                }
                
                if (result.success && result.data) {
                    currentSettings = result.data.settings || result.data;
                    document.getElementById('toggleMaintenance').checked = isTruthy(currentSettings.isMaintenanceMode, false);
                    document.getElementById('maintenanceEndTime').value = currentSettings.maintenanceEndTime || '';
                    toggleMaintenanceTime(true);

                    // Public Module Toggles with strict boolean normalization
                    const alumniOn = isTruthy(currentSettings.enable_alumni_module, true);
                    const alumniRegOn = isTruthy(currentSettings.enable_alumni_register, true);
                    const jobsOn = isTruthy(currentSettings.enable_jobs_module, true);
                    const jobsPostOn = isTruthy(currentSettings.enable_jobs_post, true);

                    const elAlumni = document.getElementById('toggleAlumniModule');
                    const elAlumniReg = document.getElementById('toggleAlumniRegister');
                    const elJobs = document.getElementById('toggleJobsModule');
                    const elJobsPost = document.getElementById('toggleJobsPost');
                    const elGrievance = document.getElementById('toggleGrievanceModule');
                    const grievanceOn = isTruthy(currentSettings.enable_grievance_module, true);
                    if (elGrievance) elGrievance.checked = grievanceOn;

                    if (elAlumni) elAlumni.checked = alumniOn;
                    if (elAlumniReg) elAlumniReg.checked = alumniRegOn;
                    if (elJobs) elJobs.checked = jobsOn;
                    if (elJobsPost) elJobsPost.checked = jobsPostOn;
                    updateModuleStatusBadges();

                    if (currentSettings.popupSettings) {
                        document.getElementById('togglePopup').checked = isTruthy(currentSettings.popupSettings.enabled, false);
                        document.getElementById('popup-title').value = currentSettings.popupSettings.title || '';
                        document.getElementById('popup-image-url').value = '';

                        if (Array.isArray(currentSettings.popupSettings.imageUrls) && currentSettings.popupSettings.imageUrls.length > 0) {
                            popupImages = currentSettings.popupSettings.imageUrls.filter(Boolean);
                        } else if (currentSettings.popupSettings.imageUrl) {
                            popupImages = [currentSettings.popupSettings.imageUrl];
                        } else {
                            popupImages = [];
                        }

                        const autoLoopEl = document.getElementById('popup-auto-loop');
                        if (autoLoopEl) autoLoopEl.checked = isTruthy(currentSettings.popupSettings.autoLoop, true);
                        const syncMsgEl = document.getElementById('popup-sync-message');
                        if (syncMsgEl) syncMsgEl.checked = isTruthy(currentSettings.popupSettings.syncMessageWithSlide, true);
                        const intervalEl = document.getElementById('popup-slide-interval');
                        if (intervalEl && currentSettings.popupSettings.slideInterval) {
                            intervalEl.value = String(currentSettings.popupSettings.slideInterval);
                        }
                        
                        popupMessages = currentSettings.popupSettings.messages || [];
                        adminPreviewIdx = 0;
                        renderPopupMessages();
                        updateImagePreview();
                        onPopupSyncToggleChange();
                        restartAdminPreviewLoop();
                    }
                    
                    togglePopupField();
                } else {
                    if (res.status === 401 || res.status === 403 || (result.message && (result.message.includes('Unauthorized') || result.message.includes('เซสชัน')))) {
                        Swal.fire({
                            title: 'เซสชันหมดอายุ',
                            text: result.message || 'เซสชันการเข้าสู่ระบบหมดอายุแล้ว กรุณาเข้าสู่ระบบใหม่อีกครั้ง',
                            icon: 'warning',
                            confirmButtonText: 'เข้าสู่ระบบใหม่',
                            confirmButtonColor: '#3b82f6',
                            allowOutsideClick: false
                        }).then(() => {
                            window.location.href = '../login.php';
                        });
                    }
                }
            } catch(e) {
                console.error("Failed to load settings", e);
            }
        }

        function updateModuleStatusBadges() {
            const elAlumni = document.getElementById('toggleAlumniModule');
            const badgeAlumni = document.getElementById('badge-alumni-status');
            const subAlumni = document.getElementById('alumni-suboptions');
            const elAlumniReg = document.getElementById('toggleAlumniRegister');
            const badgeAlumniReg = document.getElementById('badge-alumni-reg-status');

            if (elAlumni && badgeAlumni) {
                if (elAlumni.checked) {
                    badgeAlumni.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-100 text-emerald-700 transition-colors';
                    badgeAlumni.textContent = 'เปิดใช้งาน (ทุกคนเข้าถึงได้)';
                    if (subAlumni) subAlumni.classList.remove('opacity-40', 'pointer-events-none');
                    if (elAlumniReg) elAlumniReg.disabled = false;
                } else {
                    badgeAlumni.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-rose-100 text-rose-700 transition-colors';
                    badgeAlumni.textContent = 'ปิดระบบแล้ว (บุคคลภายนอกเข้าไม่ได้)';
                    if (subAlumni) subAlumni.classList.add('opacity-40', 'pointer-events-none');
                    if (elAlumniReg) elAlumniReg.disabled = true;
                }
            }

            if (elAlumniReg && badgeAlumniReg) {
                if (!elAlumni || elAlumni.checked) {
                    if (elAlumniReg.checked) {
                        badgeAlumniReg.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700 transition-colors';
                        badgeAlumniReg.textContent = 'เปิดรับลงทะเบียน (ปกติ)';
                    } else {
                        badgeAlumniReg.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700 transition-colors';
                        badgeAlumniReg.textContent = 'ปิดรับชั่วคราว (ซ่อนปุ่มและแบบฟอร์ม)';
                    }
                } else {
                    badgeAlumniReg.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500 transition-colors';
                    badgeAlumniReg.textContent = 'ปิดอยู่ (โมดูลหลักปิด)';
                }
            }

            const elJobs = document.getElementById('toggleJobsModule');
            const badgeJobs = document.getElementById('badge-jobs-status');
            const subJobs = document.getElementById('jobs-suboptions');
            const elJobsPost = document.getElementById('toggleJobsPost');
            const badgeJobsPost = document.getElementById('badge-jobs-post-status');

            if (elJobs && badgeJobs) {
                if (elJobs.checked) {
                    badgeJobs.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-100 text-emerald-700 transition-colors';
                    badgeJobs.textContent = 'เปิดใช้งาน (ทุกคนเข้าถึงได้)';
                    if (subJobs) subJobs.classList.remove('opacity-40', 'pointer-events-none');
                    if (elJobsPost) elJobsPost.disabled = false;
                } else {
                    badgeJobs.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-rose-100 text-rose-700 transition-colors';
                    badgeJobs.textContent = 'ปิดระบบแล้ว (บุคคลภายนอกเข้าไม่ได้)';
                    if (subJobs) subJobs.classList.add('opacity-40', 'pointer-events-none');
                    if (elJobsPost) elJobsPost.disabled = true;
                }
            }

            if (elJobsPost && badgeJobsPost) {
                if (!elJobs || elJobs.checked) {
                    if (elJobsPost.checked) {
                        badgeJobsPost.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-100 text-emerald-700 transition-colors';
                        badgeJobsPost.textContent = 'เปิดรับประกาศงาน (ปกติ)';
                    } else {
                        badgeJobsPost.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-700 transition-colors';
                        badgeJobsPost.textContent = 'ปิดรับชั่วคราว (ซ่อนหัวข้อและแบบฟอร์ม)';
                    }
                } else {
                    badgeJobsPost.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-500 transition-colors';
                    badgeJobsPost.textContent = 'ปิดอยู่ (โมดูลหลักปิด)';
                }
            }

            const elGrievance = document.getElementById('toggleGrievanceModule');
            const badgeGrievance = document.getElementById('badge-grievance-status');
            if (elGrievance && badgeGrievance) {
                if (elGrievance.checked) {
                    badgeGrievance.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-emerald-100 text-emerald-700 transition-colors';
                    badgeGrievance.textContent = 'เปิดใช้งาน (ทุกคนเข้าถึงได้)';
                } else {
                    badgeGrievance.className = 'px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-semibold bg-rose-100 text-rose-700 transition-colors';
                    badgeGrievance.textContent = 'ปิดระบบแล้ว (ซ่อนจากเมนู)';
                }
            }
        }

        function togglePopupField() {
            if(document.getElementById('togglePopup').checked) {
                document.getElementById('popup-content-container').classList.remove('hidden');
            } else {
                document.getElementById('popup-content-container').classList.add('hidden');
            }
        }

        function toggleMaintenanceTime(silent = false) {
            if(document.getElementById('toggleMaintenance').checked) {
                document.getElementById('maintenance-time-container').classList.remove('hidden');
            } else {
                document.getElementById('maintenance-time-container').classList.add('hidden');
            }
            if(!silent) saveSettings(false);
        }

        document.getElementById('togglePopup').addEventListener('change', togglePopupField);

        function isPopupSyncEnabled() {
            const el = document.getElementById('popup-sync-message');
            return el ? Boolean(el.checked) : true;
        }

        function onPopupSyncToggleChange() {
            const hint = document.getElementById('popup-pair-hint');
            const synced = isPopupSyncEnabled();
            if (hint) {
                if (synced) {
                    hint.className = 'text-[11px] text-blue-600 bg-blue-50 border border-blue-200 px-2.5 py-0.5 rounded-full font-medium';
                    hint.textContent = 'โหมดจับคู่ 1:1 — ข้อความ #1 แสดงคู่กับ สไลด์ #1, ข้อความ #2 คู่กับ สไลด์ #2';
                } else {
                    hint.className = 'text-[11px] text-slate-600 bg-slate-100 border border-slate-200 px-2.5 py-0.5 rounded-full font-medium';
                    hint.textContent = 'โหมดแสดงรวม — แสดงทุกข้อความพร้อมกันในทุกสไลด์';
                }
            }
            renderPopupMessages();
            updateImagePreview();
        }

        function updateAdminPreviewCaption() {
            const box = document.getElementById('popup-preview-caption-box');
            const labelEl = document.getElementById('popup-preview-caption-label');
            const textEl = document.getElementById('popup-preview-caption-text');
            if (!box || !labelEl || !textEl) return;

            if (popupImages.length === 0) {
                box.classList.add('hidden');
                return;
            }
            box.classList.remove('hidden');

            const synced = isPopupSyncEnabled();
            // Highlight paired message card cleanly without stealing textarea focus
            const msgRows = document.querySelectorAll('#popup-messages-list > div');
            msgRows.forEach((row, i) => {
                const isActive = synced && i === adminPreviewIdx && popupImages.length > 0;
                row.classList.toggle('border-blue-400', isActive);
                row.classList.toggle('ring-2', isActive);
                row.classList.toggle('ring-blue-500/20', isActive);
                row.classList.toggle('border-slate-200', !isActive);
            });
            const nonEmptyMsgs = popupMessages.filter(m => typeof m === 'string' && m.trim() !== '');
            if (synced && popupImages.length > 1 && nonEmptyMsgs.length > 1) {
                const curMsg = (typeof popupMessages[adminPreviewIdx] === 'string') ? popupMessages[adminPreviewIdx].trim() : '';
                labelEl.innerHTML = `<i class="ph-fill ph-chat-text"></i> ข้อความคู่กับสไลด์ #${adminPreviewIdx + 1}`;
                if (curMsg !== '') {
                    textEl.className = 'text-xs text-slate-700 leading-relaxed whitespace-pre-wrap line-clamp-3';
                    textEl.textContent = curMsg;
                } else {
                    textEl.className = 'text-xs text-amber-600 italic';
                    textEl.textContent = `(ยังไม่ได้กรอกข้อความที่ #${adminPreviewIdx + 1} สำหรับสไลด์นี้)`;
                }
            } else {
                labelEl.innerHTML = `<i class="ph-fill ph-chat-text"></i> ข้อความที่แสดงใต้ภาพ`;
                if (nonEmptyMsgs.length > 0) {
                    textEl.className = 'text-xs text-slate-700 leading-relaxed whitespace-pre-wrap line-clamp-3';
                    textEl.textContent = nonEmptyMsgs.join('\n');
                } else {
                    textEl.className = 'text-xs text-slate-400 italic';
                    textEl.textContent = '(ยังไม่มีข้อความประกาศ)';
                }
            }
        }

        function renderPopupMessages() {
            const list = document.getElementById('popup-messages-list');
            if (!list) return;
            list.innerHTML = '';
            const synced = isPopupSyncEnabled();

            popupMessages.forEach((msg, idx) => {
                const pairedImg = popupImages[idx] ? resolvePopupPreviewUrl(popupImages[idx]) : '';
                const isActivePair = synced && idx === adminPreviewIdx && popupImages.length > 0;
                const item = document.createElement('div');
                item.className = `flex items-start gap-2.5 sm:gap-3 border rounded-xl p-3 bg-white shadow-2xs transition-all ${isActivePair ? 'border-blue-400 ring-2 ring-blue-500/20' : 'border-slate-200'}`;

                // Index + paired thumbnail indicator
                const leftCol = document.createElement('div');
                leftCol.className = 'flex flex-col items-center gap-1 shrink-0';
                leftCol.innerHTML = `
                    <div class="w-8 h-8 ${isActivePair ? 'bg-blue-600 text-white' : 'bg-blue-50 text-blue-600'} rounded-lg flex items-center justify-center font-bold text-sm">
                        ${idx + 1}
                    </div>
                    ${synced ? (pairedImg
                        ? `<button type="button" onclick="selectAdminPreviewSlide(${idx})" class="w-10 h-10 rounded-lg overflow-hidden border border-slate-200 bg-slate-50 hover:border-blue-500 transition-colors cursor-pointer" title="คู่กับสไลด์ #${idx + 1} (คลิกเพื่อดูพรีวิว)"><img src="${pairedImg}" class="w-full h-full object-cover" alt="คู่สไลด์ ${idx + 1}"></button>`
                        : `<span class="text-[9px] text-amber-600 bg-amber-50 border border-amber-200 px-1 py-0.5 rounded text-center leading-tight whitespace-nowrap" title="ยังไม่มีรูปภาพสไลด์ที่ #${idx + 1}">ไม่มีรูป #${idx + 1}</span>`
                    ) : ''}
                `;

                const taWrap = document.createElement('div');
                taWrap.className = 'flex-1 min-w-0';
                if (synced && popupImages.length > 0) {
                    const pairTag = document.createElement('div');
                    pairTag.className = 'text-[11px] font-semibold mb-1 ' + (pairedImg ? 'text-blue-600' : 'text-amber-600');
                    pairTag.textContent = pairedImg ? `คู่กับ สไลด์ #${idx + 1}` : `ยังไม่มีรูปภาพสำหรับ สไลด์ #${idx + 1}`;
                    taWrap.appendChild(pairTag);
                }
                const ta = document.createElement('textarea');
                ta.className = 'w-full border-none bg-transparent outline-none resize-none text-xs sm:text-sm text-slate-700 leading-relaxed';
                ta.rows = 2;
                ta.placeholder = `ข้อความที่ ${idx + 1}${synced ? ` (แสดงคู่กับสไลด์ #${idx + 1})` : ''}`;
                ta.value = typeof msg === 'string' ? msg : '';
                ta.addEventListener('input', () => {
                    popupMessages[idx] = ta.value;
                    updateAdminPreviewCaption();
                    const capEl = document.getElementById(`popup-slide-cap-${idx}`);
                    if (capEl) {
                        const clean = ta.value.trim();
                        capEl.textContent = clean || `ยังไม่มีข้อความ #${idx + 1}`;
                        capEl.className = clean
                            ? 'px-2.5 py-1.5 text-[11px] text-slate-600 bg-slate-50 border-t border-slate-100 truncate'
                            : 'px-2.5 py-1.5 text-[11px] text-amber-600 bg-amber-50/60 border-t border-amber-100 truncate italic';
                    }
                });
                ta.addEventListener('focus', () => {
                    if (popupImages[idx]) {
                        selectAdminPreviewSlide(idx);
                    }
                });
                taWrap.appendChild(ta);

                const actions = document.createElement('div');
                actions.className = 'flex flex-col items-center gap-1 shrink-0';
                actions.innerHTML = `
                    <div class="flex items-center gap-0.5">
                        ${idx > 0 ? `<button type="button" onclick="movePopupMessage(${idx}, -1)" class="w-6 h-6 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center transition-colors cursor-pointer" title="เลื่อนขึ้น"><i class="ph-bold ph-caret-up text-xs"></i></button>` : ''}
                        ${idx < popupMessages.length - 1 ? `<button type="button" onclick="movePopupMessage(${idx}, 1)" class="w-6 h-6 rounded-lg text-slate-400 hover:text-blue-600 hover:bg-blue-50 flex items-center justify-center transition-colors cursor-pointer" title="เลื่อนลง"><i class="ph-bold ph-caret-down text-xs"></i></button>` : ''}
                        <button type="button" onclick="removePopupMessage(${idx})" class="w-6 h-6 text-slate-300 hover:text-red-500 rounded-lg hover:bg-red-50 flex items-center justify-center transition-colors cursor-pointer" title="ลบข้อความ"><i class="ph-bold ph-x text-sm"></i></button>
                    </div>
                `;

                item.appendChild(leftCol);
                item.appendChild(taWrap);
                item.appendChild(actions);
                list.appendChild(item);
            });
        }

        function movePopupMessage(idx, dir) {
            const msgTAs = document.querySelectorAll('#popup-messages-list textarea');
            popupMessages = Array.from(msgTAs).map(ta => ta.value);
            const target = idx + dir;
            if (target < 0 || target >= popupMessages.length) return;
            const tmp = popupMessages[idx];
            popupMessages[idx] = popupMessages[target];
            popupMessages[target] = tmp;
            if (popupImages[target]) adminPreviewIdx = target;
            renderPopupMessages();
            updateImagePreview();
        }

        function addPopupMessage() {
            const msgTAs = document.querySelectorAll('#popup-messages-list textarea');
            popupMessages = Array.from(msgTAs).map(ta => ta.value);
            popupMessages.push('');
            renderPopupMessages();
            updateImagePreview();
        }

        function removePopupMessage(idx) {
            const msgTAs = document.querySelectorAll('#popup-messages-list textarea');
            popupMessages = Array.from(msgTAs).map(ta => ta.value);
            popupMessages.splice(idx, 1);
            renderPopupMessages();
            updateImagePreview();
        }

        function resolvePopupPreviewUrl(rawUrl) {
            if (!rawUrl) return '';
            if (rawUrl.startsWith('http://') || rawUrl.startsWith('https://') || rawUrl.startsWith('data:') || rawUrl.startsWith('/') || rawUrl.startsWith('../')) {
                return rawUrl;
            }
            return '../../' + rawUrl.replace(/^\/+/, '');
        }

        function updateImagePreview() {
            const preview = document.getElementById('popup-image-preview');
            const icon = document.getElementById('popup-image-icon');
            const removeBtn = document.getElementById('popup-remove-img-btn');
            const countBadge = document.getElementById('popup-slide-count-badge');
            const counterEl = document.getElementById('popup-preview-counter');
            const zoomBtn = document.getElementById('popup-preview-zoom-btn');
            const hoverHint = document.getElementById('popup-preview-hover-hint');
            const prevBtn = document.getElementById('popup-preview-prev');
            const nextBtn = document.getElementById('popup-preview-next');
            const strip = document.getElementById('popup-slides-strip');

            if (countBadge) {
                countBadge.textContent = `${popupImages.length} รูป`;
            }

            if (popupImages.length > 0) {
                if (adminPreviewIdx >= popupImages.length) adminPreviewIdx = 0;
                if (adminPreviewIdx < 0) adminPreviewIdx = popupImages.length - 1;

                preview.src = resolvePopupPreviewUrl(popupImages[adminPreviewIdx]);
                preview.classList.remove('hidden');
                icon.classList.add('hidden');
                if (removeBtn) removeBtn.classList.remove('hidden');
                if (zoomBtn) zoomBtn.classList.remove('hidden');
                if (hoverHint) hoverHint.classList.remove('hidden');

                if (counterEl) {
                    counterEl.textContent = `สไลด์ ${adminPreviewIdx + 1} / ${popupImages.length}`;
                    counterEl.classList.remove('hidden');
                }
                if (prevBtn && nextBtn) {
                    if (popupImages.length > 1) {
                        prevBtn.classList.remove('hidden');
                        nextBtn.classList.remove('hidden');
                    } else {
                        prevBtn.classList.add('hidden');
                        nextBtn.classList.add('hidden');
                    }
                }
            } else {
                preview.src = '';
                preview.classList.add('hidden');
                icon.classList.remove('hidden');
                if (removeBtn) removeBtn.classList.add('hidden');
                if (zoomBtn) zoomBtn.classList.add('hidden');
                if (hoverHint) hoverHint.classList.add('hidden');
                if (counterEl) counterEl.classList.add('hidden');
                if (prevBtn) prevBtn.classList.add('hidden');
                if (nextBtn) nextBtn.classList.add('hidden');
            }

            if (strip) {
                if (popupImages.length === 0) {
                    strip.innerHTML = '<div class="col-span-full text-xs text-slate-400 py-4 text-center bg-slate-50 rounded-xl border border-dashed border-slate-200">ยังไม่มีรูปภาพในสไลด์ (กดปุ่ม "+ แนบรูปภาพ" หรือวางลิงก์ด้านบน)</div>';
                } else {
                    strip.innerHTML = popupImages.map((imgSrc, idx) => {
                        const isActive = idx === adminPreviewIdx;
                        const resolved = resolvePopupPreviewUrl(imgSrc);
                        return `
                        <div class="relative group rounded-2xl overflow-hidden border-2 transition-all bg-white shadow-2xs hover:shadow-md ${isActive ? 'border-blue-500 ring-2 ring-blue-500/20' : 'border-slate-200 hover:border-slate-300'}">
                            <!-- Thumbnail with click to view lightbox -->
                            <div onclick="openAdminImageLightbox(${idx})" class="h-28 w-full bg-slate-100/70 flex items-center justify-center cursor-pointer overflow-hidden relative group/img p-1.5" title="คลิกเพื่อดูภาพขนาดเต็ม (Zoom)">
                                <img src="${resolved}" class="w-full h-full object-contain transition-transform duration-300 group-hover/img:scale-105" alt="Slide ${idx + 1}">
                                <div class="absolute inset-0 bg-black/45 opacity-0 group-hover/img:opacity-100 transition-opacity flex items-center justify-center text-white text-xs font-bold gap-1 backdrop-blur-xs">
                                    <i class="ph-bold ph-magnifying-glass-plus text-base"></i>
                                    <span>ดูภาพเต็ม</span>
                                </div>
                            </div>
                            <!-- Card footer -->
                            <div class="flex items-center justify-between px-2.5 py-1.5 bg-slate-900/90 text-white text-[11px]">
                                <button type="button" onclick="selectAdminPreviewSlide(${idx})" class="font-bold flex items-center gap-1.5 hover:text-blue-300 transition-colors" title="เลือกแสดงสไลด์นี้ในพรีวิว">
                                    <span class="w-2 h-2 rounded-full ${isActive ? 'bg-blue-400' : 'bg-slate-400'}"></span>
                                    <span>สไลด์ #${idx + 1}</span>
                                </button>
                                <div class="flex items-center gap-1">
                                    ${idx > 0 ? `<button type="button" onclick="movePopupSlide(${idx}, -1)" class="w-5 h-5 rounded hover:bg-white/20 flex items-center justify-center text-slate-300 hover:text-white transition-colors" title="เลื่อนไปก่อนหน้า"><i class="ph-bold ph-caret-left"></i></button>` : ''}
                                    ${idx < popupImages.length - 1 ? `<button type="button" onclick="movePopupSlide(${idx}, 1)" class="w-5 h-5 rounded hover:bg-white/20 flex items-center justify-center text-slate-300 hover:text-white transition-colors" title="เลื่อนไปถัดไป"><i class="ph-bold ph-caret-right"></i></button>` : ''}
                                    <button type="button" onclick="openAdminImageLightbox(${idx})" class="w-5 h-5 rounded hover:bg-white/20 flex items-center justify-center text-blue-300 hover:text-blue-100 transition-colors" title="ดูภาพขนาดเต็ม"><i class="ph-bold ph-magnifying-glass-plus"></i></button>
                                    <button type="button" onclick="removePopupSlide(${idx})" class="w-5 h-5 rounded hover:bg-white/20 flex items-center justify-center text-red-300 hover:text-red-200 transition-colors" title="ลบรูปนี้"><i class="ph-bold ph-trash"></i></button>
                                </div>
                            </div>
                            ${isPopupSyncEnabled() ? (() => {
                                const capRaw = (typeof popupMessages[idx] === 'string') ? popupMessages[idx].trim() : '';
                                const safeCap = escapeHTML(capRaw || `ยังไม่มีข้อความ #${idx + 1}`);
                                const capCls = capRaw
                                    ? 'px-2.5 py-1.5 text-[11px] text-slate-600 bg-slate-50 border-t border-slate-100 truncate'
                                    : 'px-2.5 py-1.5 text-[11px] text-amber-600 bg-amber-50/60 border-t border-amber-100 truncate italic';
                                return `<div id="popup-slide-cap-${idx}" class="${capCls}" title="${safeCap}">${safeCap}</div>`;
                            })() : ''}
                        </div>`;
                    }).join('');
                }
            }
            updateAdminPreviewCaption();
        }

        /* Lightbox Viewer (Full Resolution with Navigation) */
        function openAdminImageLightbox(idx) {
            if (!popupImages || popupImages.length === 0) return;
            if (idx < 0 || idx >= popupImages.length) idx = 0;

            let lightbox = document.getElementById('admin-image-lightbox-modal');
            if (!lightbox) {
                lightbox = document.createElement('div');
                lightbox.id = 'admin-image-lightbox-modal';
                lightbox.className = 'fixed inset-0 z-[200] bg-slate-950/95 backdrop-blur-md flex flex-col justify-between p-3 sm:p-6 transition-all duration-300 select-none';
                document.body.appendChild(lightbox);
            }

            lightbox._currentIdx = idx;

            function renderLightboxContent() {
                const curIdx = lightbox._currentIdx;
                const total = popupImages.length;
                const rawSrc = popupImages[curIdx];
                const resolvedSrc = resolvePopupPreviewUrl(rawSrc);

                lightbox.innerHTML = `
                    <!-- Top Bar -->
                    <div class="flex items-center justify-between text-white z-20 shrink-0 mb-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs sm:text-sm font-bold backdrop-blur-xs flex items-center gap-1.5">
                                <i class="ph-bold ph-images text-blue-400"></i>
                                <span>รูปภาพที่ ${curIdx + 1} จาก ${total}</span>
                            </span>
                            <a href="${resolvedSrc}" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-xs sm:text-sm font-semibold transition-colors flex items-center gap-1.5" title="เปิดดูภาพต้นฉบับในแท็บใหม่">
                                <i class="ph-bold ph-arrow-square-out text-sm"></i>
                                <span>เปิดแท็บใหม่</span>
                            </a>
                        </div>
                        <button type="button" onclick="closeAdminImageLightbox()" class="w-10 h-10 rounded-full bg-white/10 hover:bg-red-600 text-white flex items-center justify-center transition-colors shadow-lg active:scale-95" title="ปิดหน้าต่าง (Esc)">
                            <i class="ph-bold ph-x text-xl"></i>
                        </button>
                    </div>

                    <!-- Image Viewport -->
                    <div class="flex-1 flex items-center justify-center relative overflow-hidden my-auto w-full px-2" onclick="if(event.target===this) closeAdminImageLightbox()">
                        ${total > 1 ? `
                        <button type="button" onclick="stepAdminImageLightbox(-1)" class="absolute left-2 sm:left-4 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-13 sm:h-13 rounded-full bg-black/60 hover:bg-blue-600 text-white flex items-center justify-center transition-all z-20 shadow-xl active:scale-95" title="ภาพก่อนหน้า (ลูกศรซ้าย)">
                            <i class="ph-bold ph-caret-left text-xl sm:text-2xl"></i>
                        </button>
                        <button type="button" onclick="stepAdminImageLightbox(1)" class="absolute right-2 sm:right-4 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-13 sm:h-13 rounded-full bg-black/60 hover:bg-blue-600 text-white flex items-center justify-center transition-all z-20 shadow-xl active:scale-95" title="ภาพถัดไป (ลูกศรขวา)">
                            <i class="ph-bold ph-caret-right text-xl sm:text-2xl"></i>
                        </button>
                        ` : ''}

                        <img id="admin-lightbox-main-img" src="${resolvedSrc}" class="max-h-[82vh] max-w-[94vw] object-contain rounded-2xl shadow-2xl transition-all duration-200" alt="Full Image">
                    </div>

                    <!-- Bottom Indicator / Controls -->
                    <div class="flex items-center justify-center gap-2 pt-2 z-20 shrink-0">
                        ${total > 1 ? `
                        <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-xs border border-white/10">
                            ${popupImages.map((_, i) => `
                                <button type="button" onclick="setAdminImageLightbox(${i})" class="h-2 rounded-full transition-all ${i === curIdx ? 'w-6 bg-blue-500' : 'w-2 bg-white/40 hover:bg-white/80'}" title="สไลด์ ${i + 1}"></button>
                            `).join('')}
                        </div>
                        ` : '<div class="text-[11px] text-white/60">กดปุ่ม Esc หรือกากบาทด้านบนเพื่อปิด</div>'}
                    </div>
                `;
            }

            lightbox._render = renderLightboxContent;
            renderLightboxContent();
            lightbox.classList.remove('hidden');

            // Keyboard navigation
            if (lightbox._keyHandler) {
                window.removeEventListener('keydown', lightbox._keyHandler);
            }
            lightbox._keyHandler = function(e) {
                if (e.key === 'Escape') closeAdminImageLightbox();
                else if (e.key === 'ArrowLeft') stepAdminImageLightbox(-1);
                else if (e.key === 'ArrowRight') stepAdminImageLightbox(1);
            };
            window.addEventListener('keydown', lightbox._keyHandler);
        }

        function stepAdminImageLightbox(delta) {
            const lightbox = document.getElementById('admin-image-lightbox-modal');
            if (!lightbox || !popupImages.length) return;
            lightbox._currentIdx = (lightbox._currentIdx + delta + popupImages.length) % popupImages.length;
            lightbox._render();
        }

        function setAdminImageLightbox(idx) {
            const lightbox = document.getElementById('admin-image-lightbox-modal');
            if (!lightbox || !popupImages.length) return;
            lightbox._currentIdx = idx;
            lightbox._render();
        }

        function closeAdminImageLightbox() {
            const lightbox = document.getElementById('admin-image-lightbox-modal');
            if (lightbox) {
                lightbox.classList.add('hidden');
                if (lightbox._keyHandler) {
                    window.removeEventListener('keydown', lightbox._keyHandler);
                }
            }
        }

        function selectAdminPreviewSlide(idx) {
            adminPreviewIdx = idx;
            updateImagePreview();
            restartAdminPreviewLoop();
        }

        function stepAdminPreviewSlide(delta) {
            if (popupImages.length <= 1) return;
            adminPreviewIdx = (adminPreviewIdx + delta + popupImages.length) % popupImages.length;
            updateImagePreview();
            restartAdminPreviewLoop();
        }

        function restartAdminPreviewLoop() {
            if (adminPreviewTimer) {
                clearInterval(adminPreviewTimer);
                adminPreviewTimer = null;
            }
            const autoLoopEl = document.getElementById('popup-auto-loop');
            const intervalEl = document.getElementById('popup-slide-interval');
            const isAuto = autoLoopEl ? autoLoopEl.checked : true;
            const ms = intervalEl ? parseInt(intervalEl.value, 10) || 3500 : 3500;

            if (isAuto && popupImages.length > 1) {
                adminPreviewTimer = setInterval(() => {
                    adminPreviewIdx = (adminPreviewIdx + 1) % popupImages.length;
                    updateImagePreview();
                }, ms);
            }
        }

        function movePopupSlide(idx, dir) {
            const target = idx + dir;
            if (target < 0 || target >= popupImages.length) return;
            const tmp = popupImages[idx];
            popupImages[idx] = popupImages[target];
            popupImages[target] = tmp;
            adminPreviewIdx = target;
            renderPopupMessages();
            updateImagePreview();
        }

        function removePopupSlide(idx) {
            popupImages.splice(idx, 1);
            if (adminPreviewIdx >= popupImages.length) {
                adminPreviewIdx = Math.max(0, popupImages.length - 1);
            }
            renderPopupMessages();
            updateImagePreview();
            restartAdminPreviewLoop();
        }

        function addPopupUrlToSlide() {
            const urlInput = document.getElementById('popup-image-url');
            const val = (urlInput ? urlInput.value : '').trim();
            if (!val) {
                Swal.fire({ title: 'แจ้งเตือน', text: 'กรุณาวางลิงก์ URL รูปภาพก่อนกดเพิ่มครับ', icon: 'info', confirmButtonText: 'ตกลง' });
                return;
            }
            popupImages.push(val);
            urlInput.value = '';
            adminPreviewIdx = popupImages.length - 1;
            renderPopupMessages();
            updateImagePreview();
            restartAdminPreviewLoop();
        }

        function compressOrReadImageFile(file) {
            return new Promise((resolve) => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const rawDataUrl = e.target.result;
                    if (file.type === 'image/gif' || file.size <= 800 * 1024) {
                        resolve(rawDataUrl);
                        return;
                    }
                    const img = new Image();
                    img.onload = function() {
                        const maxDim = 1600;
                        let w = img.width;
                        let h = img.height;
                        if (w > maxDim || h > maxDim) {
                            if (w > h) {
                                h = Math.round(h * (maxDim / w));
                                w = maxDim;
                            } else {
                                w = Math.round(w * (maxDim / h));
                                h = maxDim;
                            }
                        }
                        const canvas = document.createElement('canvas');
                        canvas.width = w;
                        canvas.height = h;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, w, h);
                        const outMime = file.type === 'image/png' ? 'image/png' : 'image/jpeg';
                        resolve(canvas.toDataURL(outMime, 0.88));
                    };
                    img.onerror = function() {
                        resolve(rawDataUrl);
                    };
                    img.src = rawDataUrl;
                };
                reader.readAsDataURL(file);
            });
        }

        async function handlePopupFileSelect(input) {
            if (!input.files || input.files.length === 0) return;
            const files = Array.from(input.files);
            for (const file of files) {
                if (!file.type.startsWith('image/')) continue;
                const dataUrl = await compressOrReadImageFile(file);
                if (dataUrl) {
                    popupImages.push(dataUrl);
                }
            }
            input.value = '';
            adminPreviewIdx = Math.max(0, popupImages.length - 1);
            renderPopupMessages();
            updateImagePreview();
            restartAdminPreviewLoop();
        }

        function clearPopupImage() {
            popupImages = [];
            adminPreviewIdx = 0;
            const fileInput = document.getElementById('popup-image-file');
            if (fileInput) fileInput.value = '';
            document.getElementById('popup-image-url').value = '';
            renderPopupMessages();
            updateImagePreview();
            restartAdminPreviewLoop();
        }

        async function saveSettings(silent = false) {
            const btn = document.getElementById('saveBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-lg"></i> <span>กำลังบันทึก...</span>';
            btn.disabled = true;
            currentSettings.isMaintenanceMode = Boolean(document.getElementById('toggleMaintenance').checked);
            currentSettings.maintenanceEndTime = document.getElementById('maintenanceEndTime').value;
            
            // Public Modules settings
            const elAlumni = document.getElementById('toggleAlumniModule');
            const elAlumniReg = document.getElementById('toggleAlumniRegister');
            const elJobs = document.getElementById('toggleJobsModule');
            const elJobsPost = document.getElementById('toggleJobsPost');
            const elGrievance = document.getElementById('toggleGrievanceModule');

            if (elAlumni) currentSettings.enable_alumni_module = Boolean(elAlumni.checked);
            if (elAlumniReg) currentSettings.enable_alumni_register = Boolean(elAlumniReg.checked);
            if (elJobs) currentSettings.enable_jobs_module = Boolean(elJobs.checked);
            if (elJobsPost) currentSettings.enable_jobs_post = Boolean(elJobsPost.checked);
            if (elGrievance) currentSettings.enable_grievance_module = Boolean(elGrievance.checked);

            // Collect latest messages from DOM directly
            const msgTAs = document.querySelectorAll('#popup-messages-list textarea');
            popupMessages = Array.from(msgTAs).map(ta => ta.value);

            // If user typed a URL in the input box without clicking "+ เพิ่มลิงก์รูป", include it automatically
            const pendingUrlInput = document.getElementById('popup-image-url');
            if (pendingUrlInput && pendingUrlInput.value.trim() !== '') {
                popupImages.push(pendingUrlInput.value.trim());
                pendingUrlInput.value = '';
            }

            const autoLoopEl = document.getElementById('popup-auto-loop');
            const intervalEl = document.getElementById('popup-slide-interval');

            if(!currentSettings.popupSettings) currentSettings.popupSettings = {};
            currentSettings.popupSettings.enabled = Boolean(document.getElementById('togglePopup').checked);
            currentSettings.popupSettings.title = document.getElementById('popup-title').value;
            currentSettings.popupSettings.messages = popupMessages;
            currentSettings.popupSettings.imageUrls = popupImages;
            currentSettings.popupSettings.imageUrl = popupImages[0] || '';
            currentSettings.popupSettings.autoLoop = autoLoopEl ? Boolean(autoLoopEl.checked) : true;
            currentSettings.popupSettings.slideInterval = intervalEl ? parseInt(intervalEl.value, 10) || 3500 : 3500;
            currentSettings.popupSettings.syncMessageWithSlide = isPopupSyncEnabled();

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';

                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'saveSettings',
                        csrf_token: csrfToken,
                        settings: currentSettings
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) {
                    csrfMeta.content = result.csrf_token;
                }
                if(result.success) {
                    if (result.data && result.data.popupSettings) {
                        const ps = result.data.popupSettings;
                        if (Array.isArray(ps.imageUrls)) {
                            popupImages = ps.imageUrls.filter(Boolean);
                        } else if (ps.imageUrl) {
                            popupImages = [ps.imageUrl];
                        } else {
                            popupImages = [];
                        }
                        const fileInput = document.getElementById('popup-image-file');
                        if (fileInput) fileInput.value = '';
                        document.getElementById('popup-image-url').value = '';
                        renderPopupMessages();
                        updateImagePreview();
                        restartAdminPreviewLoop();
                    }
                    if(!silent) {
                        Swal.fire({ title: 'สำเร็จ', text: 'บันทึกการตั้งค่าเรียบร้อยแล้ว!', icon: 'success', confirmButtonText: 'ตกลง', confirmButtonColor: '#2563eb' });
                    } else {
                        const Toast = Swal.mixin({
                            toast: true,
                            position: 'bottom-end',
                            showConfirmButton: false,
                            timer: 2500,
                            timerProgressBar: true,
                            background: '#0f172a',
                            color: '#ffffff',
                            customClass: { popup: 'rounded-2xl shadow-2xl text-xs font-sans' }
                        });
                        Toast.fire({ icon: 'success', title: 'อัปเดตสถานะเรียบร้อยแล้ว' });
                    }
                } else {
                    if (res.status === 401 || res.status === 403 || (result.message && (result.message.includes('Unauthorized') || result.message.includes('เซสชัน')))) {
                        Swal.fire({
                            title: 'เซสชันหมดอายุ',
                            text: result.message || 'เซสชันการเข้าสู่ระบบหมดอายุแล้ว กรุณาเข้าสู่ระบบใหม่อีกครั้งเพื่อดำเนินการต่อ',
                            icon: 'warning',
                            confirmButtonText: 'เข้าสู่ระบบใหม่',
                            confirmButtonColor: '#3b82f6',
                            allowOutsideClick: false
                        }).then(() => {
                            window.location.href = '../login.php';
                        });
                        return;
                    }

                    const errText = result.message || 'เกิดข้อผิดพลาดในการบันทึก';
                    Swal.fire({ title: 'แจ้งเตือน', text: errText, icon: 'error', confirmButtonText: 'ตกลง' });
                    if (silent) loadSettings();
                }
            } catch(e) {
                console.error("Save settings error", e);
                Swal.fire({ title: 'แจ้งเตือน', text: 'การเชื่อมต่อเซิร์ฟเวอร์ล้มเหลว หรือเซสชันหมดอายุ', icon: 'error', confirmButtonText: 'ตกลง' });
                if (silent) loadSettings();
            }

            btn.innerHTML = originalText;
            btn.disabled = false;
        }

        let fullModalPreviewIdx = 0;
        let fullModalPreviewTimer = null;

        function openAdminPopupPreview() {
            const title = document.getElementById('popup-title').value || 'ประกาศจากระบบ';
            const msgTAs = document.querySelectorAll('#popup-messages-list textarea');
            const msgs = Array.from(msgTAs).map(ta => ta.value.trim()).filter(Boolean);
            const pendingUrl = (document.getElementById('popup-image-url')?.value || '').trim();
            const imgs = pendingUrl ? [...popupImages, pendingUrl] : [...popupImages];
            const autoLoop = document.getElementById('popup-auto-loop')?.checked ?? true;
            const intervalMs = parseInt(document.getElementById('popup-slide-interval')?.value || '3500', 10) || 3500;

            let modal = document.getElementById('admin-popup-preview-modal');
            if (!modal) {
                modal = document.createElement('div');
                modal.id = 'admin-popup-preview-modal';
                modal.className = 'fixed inset-0 bg-slate-900/80 backdrop-blur-md z-[250] flex items-center justify-center p-4';
                document.body.appendChild(modal);
            }

            fullModalPreviewIdx = 0;
            const hasImages = imgs.length > 0;
            const hasMulti = imgs.length > 1;

            const dotsHtml = hasMulti
                ? `<div id="admin-full-preview-dots" class="absolute bottom-3 left-1/2 -translate-x-1/2 flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/40 backdrop-blur-xs z-10">
                    ${imgs.map((_, i) => `<button type="button" onclick="setFullModalSlide(${i})" class="w-2 h-2 rounded-full transition-all ${i === 0 ? 'w-5 bg-white' : 'bg-white/50 hover:bg-white/80'}"></button>`).join('')}
                   </div>`
                : '';

            const msgsHtml = msgs.map(m => `<div class="text-slate-700 text-base leading-relaxed whitespace-pre-wrap font-medium">${m}</div>`).join('');

            modal.innerHTML = `
                <div class="bg-white rounded-[32px] overflow-hidden max-w-lg w-full max-h-[90vh] flex flex-col relative shadow-2xl border border-slate-100">
                    <button type="button" onclick="closeAdminPopupPreview()" class="absolute top-4 right-4 w-10 h-10 bg-black/50 hover:bg-slate-900 backdrop-blur-md rounded-full text-white flex items-center justify-center transition-colors z-20"><i class="ph-bold ph-x"></i></button>
                    <div class="overflow-y-auto flex-1">
                        ${hasImages ? `
                        <div class="w-full bg-slate-900/5 relative flex items-center justify-center select-none overflow-hidden">
                            <img id="admin-full-preview-img" src="${resolvePopupPreviewUrl(imgs[0])}" class="w-full max-h-[55vh] object-contain transition-opacity duration-300" alt="Popup Preview">
                            ${hasMulti ? `
                                <div id="admin-full-preview-counter" class="absolute top-4 left-4 px-3 py-1 rounded-full bg-black/50 backdrop-blur-md text-white text-xs font-bold z-10">1 / ${imgs.length}</div>
                                <button type="button" onclick="stepFullModalSlide(-1)" class="absolute left-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/50 hover:bg-slate-900 backdrop-blur-md text-white flex items-center justify-center transition-all z-10"><i class="ph-bold ph-caret-left text-lg"></i></button>
                                <button type="button" onclick="stepFullModalSlide(1)" class="absolute right-3 top-1/2 -translate-y-1/2 w-10 h-10 rounded-full bg-black/50 hover:bg-slate-900 backdrop-blur-md text-white flex items-center justify-center transition-all z-10"><i class="ph-bold ph-caret-right text-lg"></i></button>
                                ${dotsHtml}
                            ` : ''}
                        </div>` : ''}
                        <div class="p-6 sm:p-8">
                            <h3 class="text-xl font-bold text-slate-800 mb-4 whitespace-pre-wrap leading-relaxed">${title.replace(/</g, '&lt;')}</h3>
                            <div class="space-y-2 mb-6">${msgsHtml}</div>
                            <button type="button" onclick="closeAdminPopupPreview()" class="w-full py-3.5 sm:py-4 bg-slate-800 hover:bg-slate-900 text-white font-bold rounded-xl transition-colors">รับทราบ (ปิดตัวอย่าง)</button>
                        </div>
                    </div>
                </div>
            `;
            modal.classList.remove('hidden');
            modal._imgs = imgs;
            modal._autoLoop = autoLoop;
            modal._intervalMs = intervalMs;
            startFullModalLoop();
        }

        function renderFullModalSlide() {
            const modal = document.getElementById('admin-popup-preview-modal');
            if (!modal || !modal._imgs || modal._imgs.length === 0) return;
            const imgs = modal._imgs;
            const imgEl = document.getElementById('admin-full-preview-img');
            const counterEl = document.getElementById('admin-full-preview-counter');
            const dotsEl = document.getElementById('admin-full-preview-dots');
            if (imgEl) {
                imgEl.style.opacity = '0.25';
                setTimeout(() => {
                    imgEl.src = resolvePopupPreviewUrl(imgs[fullModalPreviewIdx]);
                    imgEl.style.opacity = '1';
                }, 120);
            }
            if (counterEl) {
                counterEl.textContent = `${fullModalPreviewIdx + 1} / ${imgs.length}`;
            }
            if (dotsEl) {
                dotsEl.innerHTML = imgs.map((_, i) => `<button type="button" onclick="setFullModalSlide(${i})" class="w-2 h-2 rounded-full transition-all ${i === fullModalPreviewIdx ? 'w-5 bg-white' : 'bg-white/50 hover:bg-white/80'}"></button>`).join('');
            }
        }

        function setFullModalSlide(i) {
            const modal = document.getElementById('admin-popup-preview-modal');
            if (!modal || !modal._imgs) return;
            fullModalPreviewIdx = i;
            renderFullModalSlide();
            startFullModalLoop();
        }

        function stepFullModalSlide(delta) {
            const modal = document.getElementById('admin-popup-preview-modal');
            if (!modal || !modal._imgs || modal._imgs.length <= 1) return;
            fullModalPreviewIdx = (fullModalPreviewIdx + delta + modal._imgs.length) % modal._imgs.length;
            renderFullModalSlide();
            startFullModalLoop();
        }

        function startFullModalLoop() {
            if (fullModalPreviewTimer) {
                clearInterval(fullModalPreviewTimer);
                fullModalPreviewTimer = null;
            }
            const modal = document.getElementById('admin-popup-preview-modal');
            if (!modal || !modal._imgs || modal._imgs.length <= 1 || !modal._autoLoop) return;
            fullModalPreviewTimer = setInterval(() => {
                fullModalPreviewIdx = (fullModalPreviewIdx + 1) % modal._imgs.length;
                renderFullModalSlide();
            }, modal._intervalMs || 3500);
        }

        function closeAdminPopupPreview() {
            if (fullModalPreviewTimer) {
                clearInterval(fullModalPreviewTimer);
                fullModalPreviewTimer = null;
            }
            const modal = document.getElementById('admin-popup-preview-modal');
            if (modal) modal.classList.add('hidden');
        }

        function toggleLineTokenVisibility() {
            const inp = document.getElementById('lineTokenInput');
            const ico = document.getElementById('lineTokenEyeIcon');
            if (!inp || !ico) return;
            const isHidden = (inp.style.webkitTextSecurity !== 'none');
            inp.style.webkitTextSecurity = isHidden ? 'none' : 'disc';
            ico.className = isHidden ? 'ph-bold ph-eye-slash text-base' : 'ph-bold ph-eye text-base';
        }

        function renderLineStatusPills(d) {
            if (!d || typeof d !== 'object') return;
            const setStat = (id, ok, okText, failText) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.textContent = ok ? okText : failText;
                el.className = 'text-xs sm:text-sm font-bold mt-0.5 ' + (ok ? 'text-emerald-700' : 'text-rose-700');
            };

            const srcMap = {
                env: 'ไฟล์ .env พร้อม',
                db_encrypted: 'ฐานข้อมูลเข้ารหัสพร้อม',
                mixed: '.env + ฐานข้อมูลพร้อม',
                env_partial: '.env (ตั้งค่าไม่ครบ)',
                db_partial: 'ฐานข้อมูล (ตั้งค่าไม่ครบ)',
                none: d.env_file_exists ? 'พบ .env (ยังไม่มีค่า LINE)' : 'ยังไม่ได้ตั้งค่า'
            };
            const srcOk = ['env', 'db_encrypted', 'mixed'].includes(d.cred_source || '');
            setStat('line-stat-env', srcOk, srcMap[d.cred_source] || 'พร้อมใช้งาน', srcMap[d.cred_source] || 'ยังไม่ได้ตั้งค่า');

            const tokOkText = 'พร้อม (' + (d.token_len || 0) + ' ตัว: ' + (d.token_masked || '-') + ')';
            setStat('line-stat-token', Boolean(d.has_token), tokOkText, 'ยังไม่ได้ตั้งค่า');
            setStat('line-stat-userid', Boolean(d.has_user_id), 'พร้อม (' + (d.user_id_masked || '-') + ')', 'ยังไม่ได้ตั้งค่า');
            setStat('line-stat-ca', Boolean(d.bundled_ca_exists), 'cacert.pem พร้อม', 'ใช้ CA ระบบ');

            const lastBox = document.getElementById('line-last-attempt');
            if (lastBox) {
                const la = d.last_attempt;
                if (la && typeof la === 'object' && la.time) {
                    lastBox.classList.remove('hidden');
                    if (la.ok) {
                        lastBox.className = 'mt-3 p-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs leading-relaxed font-medium';
                        lastBox.textContent = '📌 ประวัติการส่งล่าสุด (' + la.time + ' จาก ' + (la.source || 'system') + '): สำเร็จ (HTTP ' + (la.http_code || 200) + ', CA: ' + (la.ca_source || '-') + ')';
                    } else {
                        const errDetail = la.api_message || la.curl_error || la.reason || 'Unknown';
                        lastBox.className = 'mt-3 p-3 rounded-xl border border-amber-200 bg-amber-50 text-amber-700 text-xs leading-relaxed font-medium';
                        lastBox.textContent = '⚠️ ประวัติการส่งล่าสุด (' + la.time + ' จาก ' + (la.source || 'system') + '): ไม่สำเร็จ — ' + errDetail + (la.http_code ? ' (HTTP ' + la.http_code + ')' : '');
                    }
                } else {
                    lastBox.classList.add('hidden');
                }
            }
        }

        async function loadLineNotifyStatus() {
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const fd = new FormData();
                fd.append('action', 'getLineNotifyStatus');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (result.success && result.data) {
                    renderLineStatusPills(result.data);
                }
            } catch (e) {
                console.error('Failed to load LINE status', e);
            }
        }

        function showLineResultBanner(ok, message, diag, httpCode, caSource) {
            const box = document.getElementById('line-test-result');
            if (!box) return;
            const metaParts = [];
            if (httpCode) metaParts.push('HTTP ' + httpCode);
            if (caSource && caSource !== 'none') metaParts.push('SSL CA: ' + caSource);
            if (diag) {
                metaParts.push('PHP ' + (diag.php_version || '') + ' (' + (diag.os_family || '') + ')');
                if (diag.open_basedir_active) metaParts.push('open_basedir: ON');
                if (diag.cred_source) metaParts.push('Source: ' + diag.cred_source);
            }
            const detailLine = metaParts.length ? '\n[' + metaParts.join(' • ') + ']' : '';
            box.className = 'mt-4 p-3.5 rounded-xl border text-xs sm:text-sm leading-relaxed whitespace-pre-line font-medium ' +
                (ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800');
            box.textContent = (ok ? '✅ ' : '❌ ') + message + detailLine;
        }

        const SENSITIVE_SECTION_CONFIG = {
            line: {
                title: 'LINE Messaging API',
                badgeId: 'line-lock-badge',
                gateId: 'line-locked-gate',
                bodyId: 'line-unlocked-body',
                testBtnId: 'testLineBtn',
                lockBtnId: 'lockLineBtn',
                onUnlocked: () => loadLineNotifyStatus()
            },
            mail: {
                title: 'SMTP / Gmail',
                badgeId: 'mail-lock-badge',
                gateId: 'mail-locked-gate',
                bodyId: 'mail-unlocked-body',
                testBtnId: 'testMailBtn',
                lockBtnId: 'lockMailBtn',
                onUnlocked: () => loadMailConfigStatus()
            }
        };

        function setSensitiveLockState(scope, unlocked) {
            const cfg = SENSITIVE_SECTION_CONFIG[scope];
            if (!cfg) return;
            const badgeEl = document.getElementById(cfg.badgeId);
            const gateEl = document.getElementById(cfg.gateId);
            const bodyEl = document.getElementById(cfg.bodyId);
            const testBtn = document.getElementById(cfg.testBtnId);
            const lockBtn = document.getElementById(cfg.lockBtnId);

            if (gateEl) gateEl.classList.toggle('hidden', unlocked);
            if (bodyEl) bodyEl.classList.toggle('hidden', !unlocked);
            if (testBtn) testBtn.classList.toggle('hidden', !unlocked);
            if (lockBtn) lockBtn.classList.toggle('hidden', !unlocked);
            if (badgeEl) {
                if (unlocked) {
                    badgeEl.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
                    badgeEl.innerHTML = '<i class="ph-bold ph-lock-key-open"></i> ปลดล็อกแล้ว';
                } else {
                    badgeEl.className = 'inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200';
                    badgeEl.innerHTML = '<i class="ph-bold ph-lock-key"></i> ล็อกอยู่';
                }
            }
        }

        async function unlockSensitiveSection(scope) {
            const cfg = SENSITIVE_SECTION_CONFIG[scope];
            if (!cfg) return;
            const resModal = await Swal.fire({
                icon: 'question',
                title: `ปลดล็อก ${cfg.title}`,
                text: 'กรุณากรอกรหัสผ่านเพื่อเข้าถึงการตั้งค่าและการทดสอบส่ง',
                input: 'password',
                inputPlaceholder: 'กรอกรหัสผ่านยืนยัน',
                inputAttributes: {
                    autocomplete: 'off',
                    inputmode: 'numeric',
                    maxlength: '32'
                },
                showCancelButton: true,
                confirmButtonText: 'ปลดล็อก',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#0f172a',
                showLoaderOnConfirm: true,
                allowOutsideClick: () => !Swal.isLoading(),
                preConfirm: async (pin) => {
                    const cleanPin = String(pin || '').trim();
                    if (!cleanPin) {
                        Swal.showValidationMessage('กรุณากรอกรหัสผ่าน');
                        return false;
                    }
                    try {
                        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                        const csrfToken = csrfMeta ? csrfMeta.content : '';
                        const res = await fetch(API_URL, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': csrfToken
                            },
                            credentials: 'same-origin',
                            body: JSON.stringify({
                                action: 'unlockSensitiveSettings',
                                csrf_token: csrfToken,
                                scope: scope,
                                security_pin: cleanPin
                            })
                        });
                        const data = await res.json();
                        if (data.csrf_token && csrfMeta) csrfMeta.content = data.csrf_token;
                        if (!data.success) {
                            Swal.showValidationMessage(data.message || 'รหัสผ่านไม่ถูกต้อง');
                            return false;
                        }
                        return data;
                    } catch (e) {
                        Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
                        return false;
                    }
                }
            });

            if (resModal.isConfirmed && resModal.value && resModal.value.success) {
                setSensitiveLockState(scope, true);
                if (typeof cfg.onUnlocked === 'function') {
                    await cfg.onUnlocked();
                }
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: `ปลดล็อก ${cfg.title} สำเร็จ`,
                    showConfirmButton: false,
                    timer: 2000
                });
            }
        }

        async function lockSensitiveSection(scope, silent = false) {
            setSensitiveLockState(scope, false);
            if (silent) return;
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'lockSensitiveSettings',
                        csrf_token: csrfToken,
                        scope: scope
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
            } catch (e) {}
        }

        async function saveLineConfig(testAfterSave = true) {
            const btn = document.getElementById('saveLineConfigBtn');
            const box = document.getElementById('line-test-result');
            const tokInput = document.getElementById('lineTokenInput');
            const uidInput = document.getElementById('lineUserIdInput');
            const lineToken = tokInput ? tokInput.value.trim() : '';
            const lineUserId = uidInput ? uidInput.value.trim() : '';

            if (!lineToken && !lineUserId) {
                Swal.fire({ title: 'แจ้งเตือน', text: 'กรุณากรอก LINE Token หรือ LINE User ID อย่างน้อย 1 ช่องก่อนบันทึกครับ', icon: 'info', confirmButtonText: 'ตกลง' });
                return;
            }

            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-base"></i> <span>กำลังตรวจสอบและบันทึก...</span>';
            }
            if (box) {
                box.className = 'mt-4 p-3.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs sm:text-sm leading-relaxed';
                box.textContent = 'กำลังยืนยัน Token กับ LINE API และบันทึกการตั้งค่า...';
            }

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'saveLineConfig',
                        csrf_token: csrfToken,
                        line_token: lineToken,
                        line_user_id: lineUserId,
                        test_after_save: Boolean(testAfterSave)
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (result.requires_passcode) {
                    setSensitiveLockState('line', false);
                    showLineResultBanner(false, result.message || 'กรุณาปลดล็อกด้วยรหัสผ่านก่อนบันทึก', null, 0, '');
                } else {
                    const d = result.data || {};
                    if (d.diagnostics) renderLineStatusPills(d.diagnostics);

                    if (result.success) {
                        if (tokInput) tokInput.value = '';
                        const tr = d.test_result || {};
                        showLineResultBanner(true, result.message || 'บันทึกและทดสอบสำเร็จ', d.diagnostics, tr.http_code, tr.ca_source);
                    } else {
                        const tr = d.test_result || d.verify || {};
                        showLineResultBanner(false, result.message || 'บันทึกไม่สำเร็จ', d.diagnostics, tr.http_code, tr.ca_source);
                    }
                }
            } catch (e) {
                showLineResultBanner(false, 'เกิดข้อผิดพลาดในการบันทึกการตั้งค่า LINE (กรุณารีเฟรชหน้าเว็บหรือเข้าสู่ระบบใหม่)', null, 0, '');
            }

            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        async function testLineNotification() {
            const btn = document.getElementById('testLineBtn');
            const box = document.getElementById('line-test-result');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-base"></i> <span>กำลังส่งทดสอบ...</span>';
            }
            if (box) {
                box.className = 'mt-4 p-3.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs sm:text-sm leading-relaxed';
                box.textContent = 'กำลังเชื่อมต่อ LINE Messaging API...';
            }

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'testLineNotify',
                        csrf_token: csrfToken
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (result.requires_passcode) {
                    setSensitiveLockState('line', false);
                    showLineResultBanner(false, result.message || 'กรุณาปลดล็อกด้วยรหัสผ่านก่อนทดสอบส่ง', null, 0, '');
                } else {
                    const d = result.data || {};
                    if (d.diagnostics) renderLineStatusPills(d.diagnostics);

                    if (result.success) {
                        showLineResultBanner(true, result.message || 'ส่งข้อความทดสอบ LINE สำเร็จ', d.diagnostics, d.http_code, d.ca_source);
                    } else {
                        showLineResultBanner(false, result.message || 'ส่งข้อความทดสอบ LINE ไม่สำเร็จ', d.diagnostics, d.http_code, d.ca_source);
                    }
                }
            } catch (e) {
                showLineResultBanner(false, 'เกิดข้อผิดพลาดในการเรียก API ทดสอบ LINE (กรุณารีเฟรชหน้าเว็บหรือเข้าสู่ระบบใหม่)', null, 0, '');
            }

            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        function toggleMailPassVisibility() {
            const inp = document.getElementById('mailPassInput');
            const ico = document.getElementById('mailPassEyeIcon');
            if (!inp || !ico) return;
            const isHidden = (inp.style.webkitTextSecurity !== 'none');
            inp.style.webkitTextSecurity = isHidden ? 'none' : 'disc';
            ico.className = isHidden ? 'ph-bold ph-eye-slash text-base' : 'ph-bold ph-eye text-base';
        }

        function renderMailStatusPills(d) {
            if (!d || typeof d !== 'object') return;
            const setStat = (id, ok, okText, failText) => {
                const el = document.getElementById(id);
                if (!el) return;
                el.textContent = ok ? okText : failText;
                el.className = 'text-xs sm:text-sm font-bold mt-0.5 ' + (ok ? 'text-emerald-700' : 'text-rose-700');
            };

            const srcMap = {
                env: 'ไฟล์ .env พร้อม',
                db_encrypted: 'ฐานข้อมูลเข้ารหัสพร้อม',
                mixed: '.env + ฐานข้อมูลพร้อม',
                env_partial: '.env (ตั้งค่าไม่ครบ)',
                none: d.env_file_exists ? 'พบ .env (ยังไม่มีค่า MAIL)' : 'ยังไม่ได้ตั้งค่า'
            };
            const srcOk = ['env', 'db_encrypted', 'mixed'].includes(d.cred_source || '');
            setStat('mail-stat-env', srcOk, (srcMap[d.cred_source] || 'พร้อม') + ' (' + (d.mail_host || '-') + ':' + (d.mail_port || 587) + ')', srcMap[d.cred_source] || 'ยังไม่ได้ตั้งค่า');
            setStat('mail-stat-user', Boolean(d.has_user), d.user_display || d.user_masked || 'ตั้งค่าแล้ว', 'ยังไม่ได้ตั้งค่า');
            setStat('mail-stat-pass', Boolean(d.has_pass), 'พร้อม (' + (d.pass_len || 0) + ' ตัวอักษร)', 'ยังไม่ได้ตั้งค่า');
            setStat('mail-stat-ca', Boolean(d.bundled_ca_exists), 'cacert.pem พร้อม', 'ใช้ CA ระบบ');

            const hostInp = document.getElementById('mailHostInput');
            const portInp = document.getElementById('mailPortInput');
            const userInp = document.getElementById('mailUserInput');
            if (hostInp && !hostInp.value && d.mail_host) hostInp.value = d.mail_host;
            if (portInp && !portInp.value && d.mail_port) portInp.value = d.mail_port;
            if (userInp && !userInp.value && d.user_display) userInp.value = d.user_display;

            const lastBox = document.getElementById('mail-last-attempt');
            if (lastBox) {
                const la = d.last_attempt;
                if (la && typeof la === 'object' && la.time) {
                    lastBox.classList.remove('hidden');
                    if (la.ok) {
                        lastBox.className = 'mt-3 p-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs leading-relaxed font-medium';
                        lastBox.textContent = '📌 ประวัติส่งเมลล่าสุด (' + la.time + ' ไปยัง ' + (la.to_masked || '-') + '): สำเร็จ (' + (la.host || '') + ':' + (la.port || '') + ', ' + (la.ip_mode || '') + ', CA: ' + (la.ca_source || '-') + ')';
                    } else {
                        lastBox.className = 'mt-3 p-3 rounded-xl border border-amber-200 bg-amber-50 text-amber-700 text-xs leading-relaxed font-medium';
                        lastBox.textContent = '⚠️ ประวัติส่งเมลล่าสุด (' + la.time + ' ไปยัง ' + (la.to_masked || '-') + '): ไม่สำเร็จ — ' + (la.error || 'SMTP Error');
                    }
                } else {
                    lastBox.classList.add('hidden');
                }
            }
        }

        async function loadMailConfigStatus() {
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const fd = new FormData();
                fd.append('action', 'getMailConfigStatus');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (result.success && result.data) {
                    renderMailStatusPills(result.data);
                }
            } catch (e) {
                console.error('Failed to load mail status', e);
            }
        }

        function showMailResultBanner(ok, message, rawError, diag) {
            const box = document.getElementById('mail-test-result');
            if (!box) return;
            const metaParts = [];
            if (diag) {
                if (diag.mail_host) metaParts.push(diag.mail_host + ':' + (diag.mail_port || 587));
                if (diag.cred_source) metaParts.push('Source: ' + diag.cred_source);
                if (diag.php_version) metaParts.push('PHP ' + diag.php_version);
            }
            let text = (ok ? '✅ ' : '❌ ') + message;
            if (metaParts.length) text += '\n[' + metaParts.join(' • ') + ']';
            if (!ok && rawError) text += '\nรายละเอียดเทคนิค: ' + rawError;
            box.className = 'mt-4 p-3.5 rounded-xl border text-xs sm:text-sm leading-relaxed whitespace-pre-line font-medium ' +
                (ok ? 'border-emerald-200 bg-emerald-50 text-emerald-800' : 'border-rose-200 bg-rose-50 text-rose-800');
            box.textContent = text;
        }

        async function saveMailConfig(testAfterSave = true) {
            const btn = document.getElementById('saveMailConfigBtn');
            const box = document.getElementById('mail-test-result');
            const mailHost = (document.getElementById('mailHostInput')?.value || '').trim();
            const mailPort = (document.getElementById('mailPortInput')?.value || '').trim();
            const mailUser = (document.getElementById('mailUserInput')?.value || '').trim();
            const mailPass = (document.getElementById('mailPassInput')?.value || '').trim();
            const testRecipient = (document.getElementById('mailTestRecipientInput')?.value || '').trim();

            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-base"></i> <span>กำลังบันทึกและทดสอบ...</span>';
            }
            if (box) {
                box.className = 'mt-4 p-3.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs sm:text-sm leading-relaxed';
                box.textContent = 'กำลังบันทึกการตั้งค่าและเชื่อมต่อ SMTP...';
            }

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'saveMailConfig',
                        csrf_token: csrfToken,
                        mail_host: mailHost,
                        mail_port: mailPort,
                        mail_user: mailUser,
                        mail_pass: mailPass,
                        test_recipient: testRecipient,
                        test_after_save: Boolean(testAfterSave)
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (result.requires_passcode) {
                    setSensitiveLockState('mail', false);
                    showMailResultBanner(false, result.message || 'กรุณาปลดล็อกด้วยรหัสผ่านก่อนบันทึก', '', null);
                } else {
                    const d = result.data || {};
                    if (d.diagnostics) renderMailStatusPills(d.diagnostics);
                    if (result.success) {
                        const passEl = document.getElementById('mailPassInput');
                        if (passEl) passEl.value = '';
                    }
                    showMailResultBanner(Boolean(result.success), result.message || (result.success ? 'สำเร็จ' : 'ไม่สำเร็จ'), d.raw_error || '', d.diagnostics);
                }
            } catch (e) {
                showMailResultBanner(false, 'เกิดข้อผิดพลาดในการเรียก API ตั้งค่าอีเมล', '', null);
            }

            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        async function testMailNotification() {
            const btn = document.getElementById('testMailBtn');
            const box = document.getElementById('mail-test-result');
            const testRecipient = (document.getElementById('mailTestRecipientInput')?.value || '').trim();
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-base"></i> <span>กำลังทดสอบส่ง...</span>';
            }
            if (box) {
                box.className = 'mt-4 p-3.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 text-xs sm:text-sm leading-relaxed';
                box.textContent = 'กำลังเชื่อมต่อเซิร์ฟเวอร์ SMTP และส่งอีเมลทดสอบ...';
            }

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'testMailSend',
                        csrf_token: csrfToken,
                        test_recipient: testRecipient
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (result.requires_passcode) {
                    setSensitiveLockState('mail', false);
                    showMailResultBanner(false, result.message || 'กรุณาปลดล็อกด้วยรหัสผ่านก่อนทดสอบส่ง', '', null);
                } else {
                    const d = result.data || {};
                    if (d.diagnostics) renderMailStatusPills(d.diagnostics);
                    showMailResultBanner(Boolean(result.success), result.message || (result.success ? 'สำเร็จ' : 'ไม่สำเร็จ'), d.raw_error || '', d.diagnostics);
                }
            } catch (e) {
                showMailResultBanner(false, 'เกิดข้อผิดพลาดในการเรียก API ทดสอบอีเมล', '', null);
            }

            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        let certNumActiveYear = new Date().getFullYear() + 543;

        function toThaiDigitsJs(str) {
            const map = { '0': '๐', '1': '๑', '2': '๒', '3': '๓', '4': '๔', '5': '๕', '6': '๖', '7': '๗', '8': '๘', '9': '๙' };
            return String(str).replace(/[0-9]/g, ch => map[ch] || ch);
        }

        function formatCertNumberPreview(seqNo, buddhistYear, prefix, padDigits, includeYear, useThaiDigits) {
            const safeSeq = Math.max(1, parseInt(seqNo, 10) || 1);
            const safePad = Math.max(2, Math.min(6, parseInt(padDigits, 10) || 4));
            const padded = String(safeSeq).padStart(safePad, '0');
            const body = includeYear ? `${padded}/${buddhistYear}` : padded;
            const cleanPrefix = String(prefix || '').trim();
            let docNo = body;
            if (cleanPrefix !== '') {
                const lastCh = cleanPrefix.slice(-1);
                docNo = (lastCh === '/' || lastCh === '-' || lastCh === ' ') ? `${cleanPrefix}${body}` : `${cleanPrefix} ${body}`;
            }
            return useThaiDigits ? toThaiDigitsJs(docNo) : docNo;
        }

        function updateCertNumPreview() {
            const previewEl = document.getElementById('certNumLivePreview');
            if (!previewEl) return;
            const prefix = document.getElementById('certPrefixInput')?.value || '';
            const padDigits = document.getElementById('certPadDigitsSelect')?.value || '4';
            const nextSeq = document.getElementById('certNextSeqInput')?.value || '1';
            const includeYear = Boolean(document.getElementById('certIncludeYearCheck')?.checked);
            const useThaiDigits = Boolean(document.getElementById('certThaiDigitsCheck')?.checked);
            const yrSel = document.getElementById('certRegisterYearFilter');
            const yrVal = yrSel && parseInt(yrSel.value, 10) >= 2500 ? parseInt(yrSel.value, 10) : certNumActiveYear;
            previewEl.textContent = formatCertNumberPreview(nextSeq, yrVal, prefix, padDigits, includeYear, useThaiDigits);
        }

        function formatThaiShortDateJs(dateStr) {
            if (!dateStr) return '-';
            const parts = String(dateStr).split('-');
            if (parts.length !== 3) return String(dateStr);
            const months = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            const y = parseInt(parts[0], 10) + 543;
            const m = parseInt(parts[1], 10);
            const d = parseInt(parts[2], 10);
            return `${d} ${months[m] || m} ${y}`;
        }

        async function loadTranscriptNumberRegister() {
            const tbody = document.getElementById('certRegisterTableBody');
            const pillsEl = document.getElementById('cert-num-status-pills');
            const yrSel = document.getElementById('certRegisterYearFilter');
            const searchVal = (document.getElementById('certRegisterSearch')?.value || '').trim();
            const selectedYear = yrSel && yrSel.value !== '' ? parseInt(yrSel.value, 10) : (new Date().getFullYear() + 543);

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'getTranscriptNumberRegister',
                        csrf_token: csrfToken,
                        buddhist_year: selectedYear,
                        search: searchVal,
                        limit: 50
                    })
                });
                const result = await res.json();
                const tbody = document.getElementById('certRegisterTableBody');
                const mobileList = document.getElementById('certRegisterMobileList');
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (!result.success || !result.data) {
                    const errMsg = escapeHTML(result.message || 'โหลดข้อมูลไม่สำเร็จ');
                    if (tbody) tbody.innerHTML = `<tr><td colspan="6" class="px-4 py-6 text-center text-red-500">${errMsg}</td></tr>`;
                    if (mobileList) mobileList.innerHTML = `<div class="p-4 rounded-2xl border border-red-200 bg-red-50 text-center text-xs text-red-500">${errMsg}</div>`;
                    return;
                }

                const d = result.data;
                const cfg = d.config || {};
                certNumActiveYear = d.current_year || (new Date().getFullYear() + 543);

                if (yrSel) {
                    const years = Array.isArray(d.years) ? d.years : [certNumActiveYear];
                    const curVal = yrSel.value !== '' ? String(selectedYear) : String(certNumActiveYear);
                    yrSel.innerHTML = `<option value="0">ทุกปี พ.ศ.</option>` + years.map(y => `<option value="${y}">ปี พ.ศ. ${y}</option>`).join('');
                    yrSel.value = curVal;
                }

                const prefixEl = document.getElementById('certPrefixInput');
                const padEl = document.getElementById('certPadDigitsSelect');
                const nextSeqEl = document.getElementById('certNextSeqInput');
                const incYearEl = document.getElementById('certIncludeYearCheck');
                const thaiDigEl = document.getElementById('certThaiDigitsCheck');
                if (prefixEl) prefixEl.value = cfg.prefix || '';
                if (padEl) padEl.value = String(cfg.pad_digits || 4);
                if (nextSeqEl) {
                    nextSeqEl.value = String(cfg.next_seq || 1);
                    nextSeqEl.min = String((cfg.max_issued_seq || 0) + 1);
                }
                if (incYearEl) incYearEl.checked = cfg.include_year !== false;
                if (thaiDigEl) thaiDigEl.checked = Boolean(cfg.use_thai_digits);
                updateCertNumPreview();

                if (pillsEl) {
                    pillsEl.innerHTML = `
                        <div class="p-3.5 rounded-xl border border-teal-200 bg-teal-50/70">
                            <div class="text-[11px] font-bold text-teal-700 uppercase">เลขที่ฉบับถัดไป (ปี ${escapeHTML(cfg.buddhist_year || certNumActiveYear)})</div>
                            <div class="text-base sm:text-lg font-black text-teal-900 mt-0.5 font-mono">${escapeHTML(cfg.next_preview || '-')}</div>
                        </div>
                        <div class="p-3.5 rounded-xl border border-slate-200 bg-slate-50">
                            <div class="text-[11px] font-bold text-slate-500 uppercase">ออกเลขแล้วในปี ${escapeHTML(cfg.buddhist_year || certNumActiveYear)}</div>
                            <div class="text-base sm:text-lg font-black text-slate-800 mt-0.5">${Number(cfg.year_issued_count || 0).toLocaleString()} ฉบับ <span class="text-xs font-medium text-slate-500">(ล่าสุด #${Number(cfg.last_seq || 0)})</span></div>
                        </div>
                        <div class="p-3.5 rounded-xl border border-blue-200 bg-blue-50/70">
                            <div class="text-[11px] font-bold text-blue-700 uppercase">การคุมเลขซ้ำอัตโนมัติ</div>
                            <div class="text-xs sm:text-sm font-bold text-blue-900 mt-1">เปิดใช้งาน (ไม่เปลืองเลขเมื่อโหลดซ้ำวันเดิม)</div>
                        </div>
                    `;
                }

                const countBadge = document.getElementById('certRegisterCountBadge');
                if (countBadge) countBadge.textContent = `${Number(d.total_count || 0).toLocaleString()} รายการ`;

                const rows = Array.isArray(d.records) ? d.records : [];
                const buildActionsHtml = (r, pdfUrl) => `
                    <div class="inline-flex items-center justify-end gap-1.5">
                        <a href="${pdfUrl}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-teal-600 hover:text-white text-slate-700 text-xs font-bold transition-colors">
                            <i class="ph-bold ph-file-pdf text-sm"></i>
                            <span>เปิด PDF</span>
                        </a>
                        <button type="button" onclick="deleteTranscriptNumberRecord(this)" data-id="${Number(r.id)}" data-doc-no="${escapeHTML(r.doc_no || '')}" data-student-name="${escapeHTML(r.student_name || '-')}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white border border-rose-200 hover:border-rose-600 text-xs font-bold transition-colors cursor-pointer" title="ลบรายการเลขที่หนังสือนี้">
                            <i class="ph-bold ph-trash text-sm"></i>
                            <span>ลบ</span>
                        </button>
                    </div>
                `;
                if (tbody) {
                    if (rows.length === 0) {
                        tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-slate-400">ยังไม่มีรายการออกเลขหนังสือรับรองในปีที่เลือก (ระบบจะเริ่มรันเลขอัตโนมัติทันทีที่มีการพิมพ์/ดาวน์โหลดใบรับรอง PDF)</td></tr>';
                    } else {
                        tbody.innerHTML = rows.map(r => {
                            const roleBadge = r.issued_by_role === 'admin'
                                ? '<span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold">แอดมิน</span>'
                                : '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">นักศึกษา</span>';
                            const pdfUrl = `${API_URL}?action=exportTranscriptPDF&student_id=${encodeURIComponent(r.student_id || '')}`;
                            return `
                                <tr class="hover:bg-slate-50/70 transition-colors">
                                    <td class="px-3.5 py-2.5 font-mono font-bold text-teal-700 whitespace-nowrap">${escapeHTML(r.doc_no)}</td>
                                    <td class="px-3.5 py-2.5 text-slate-600 whitespace-nowrap">${escapeHTML(formatThaiShortDateJs(r.issued_date))}</td>
                                    <td class="px-3.5 py-2.5">
                                        <div class="font-bold text-slate-800">${escapeHTML(r.student_name || '-')}</div>
                                        <div class="text-[11px] text-slate-500">${escapeHTML(r.student_id || '')}${r.major ? ' • ' + escapeHTML(r.major) : ''}</div>
                                    </td>
                                    <td class="px-3.5 py-2.5 text-center whitespace-nowrap text-slate-700 font-medium">${Number(r.mandatory_count || 0)} / ${Number(r.elective_count || 0)} / ${Number(r.other_count || 0)}</td>
                                    <td class="px-3.5 py-2.5 whitespace-nowrap">${roleBadge}</td>
                                    <td class="px-3.5 py-2.5 text-right whitespace-nowrap">${buildActionsHtml(r, pdfUrl)}</td>
                                </tr>
                            `;
                        }).join('');
                    }
                }
                if (mobileList) {
                    if (rows.length === 0) {
                        mobileList.innerHTML = '<div class="p-4 rounded-2xl border border-slate-200 bg-slate-50 text-center text-xs text-slate-400">ยังไม่มีรายการออกเลขหนังสือรับรองในปีที่เลือก</div>';
                    } else {
                        mobileList.innerHTML = rows.map(r => {
                            const roleBadge = r.issued_by_role === 'admin'
                                ? '<span class="px-2 py-0.5 rounded-full bg-indigo-50 text-indigo-700 text-[11px] font-bold">แอดมิน</span>'
                                : '<span class="px-2 py-0.5 rounded-full bg-emerald-50 text-emerald-700 text-[11px] font-bold">นักศึกษา</span>';
                            const pdfUrl = `${API_URL}?action=exportTranscriptPDF&student_id=${encodeURIComponent(r.student_id || '')}`;
                            return `
                                <div class="p-3.5 rounded-2xl border border-slate-200 bg-slate-50/70 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="font-mono font-bold text-teal-700 text-xs">${escapeHTML(r.doc_no)}</span>
                                        <div class="flex items-center gap-1.5">${roleBadge}<span class="text-[11px] text-slate-500">${escapeHTML(formatThaiShortDateJs(r.issued_date))}</span></div>
                                    </div>
                                    <div>
                                        <div class="font-bold text-slate-800 text-sm">${escapeHTML(r.student_name || '-')}</div>
                                        <div class="text-[11px] text-slate-500 mt-0.5">${escapeHTML(r.student_id || '')}${r.major ? ' • ' + escapeHTML(r.major) : ''}</div>
                                    </div>
                                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-200/80">
                                        <span class="text-[11px] font-medium text-slate-600">กิจกรรม: ${Number(r.mandatory_count || 0)} / ${Number(r.elective_count || 0)} / ${Number(r.other_count || 0)}</span>
                                        ${buildActionsHtml(r, pdfUrl)}
                                    </div>
                                </div>
                            `;
                        }).join('');
                    }
                }
            } catch (e) {
                if (tbody) tbody.innerHTML = '<tr><td colspan="6" class="px-4 py-6 text-center text-red-500">เกิดข้อผิดพลาดในการเชื่อมต่อ API ทะเบียนคุมเลขหนังสือ</td></tr>';
                const mobileList = document.getElementById('certRegisterMobileList');
                if (mobileList) mobileList.innerHTML = '<div class="p-4 rounded-2xl border border-red-200 bg-red-50 text-center text-xs text-red-500">เกิดข้อผิดพลาดในการเชื่อมต่อ API ทะเบียนคุมเลขหนังสือ</div>';
            }
        }

        async function saveTranscriptNumberConfig() {
            const btn = document.getElementById('saveCertNumConfigBtn');
            const fb = document.getElementById('cert-num-feedback');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-base"></i> <span>กำลังบันทึก...</span>';
            }
            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const yrSel = document.getElementById('certRegisterYearFilter');
                const yrVal = yrSel && parseInt(yrSel.value, 10) >= 2500 ? parseInt(yrSel.value, 10) : certNumActiveYear;
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'saveTranscriptNumberConfig',
                        csrf_token: csrfToken,
                        buddhist_year: yrVal,
                        prefix: (document.getElementById('certPrefixInput')?.value || '').trim(),
                        pad_digits: parseInt(document.getElementById('certPadDigitsSelect')?.value || '4', 10),
                        next_seq: parseInt(document.getElementById('certNextSeqInput')?.value || '1', 10),
                        include_year: Boolean(document.getElementById('certIncludeYearCheck')?.checked),
                        use_thai_digits: Boolean(document.getElementById('certThaiDigitsCheck')?.checked)
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;
                if (fb) {
                    fb.className = result.success
                        ? 'p-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs sm:text-sm font-medium'
                        : 'p-3 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs sm:text-sm font-medium';
                    fb.textContent = result.message || (result.success ? 'บันทึกสำเร็จ' : 'บันทึกไม่สำเร็จ');
                }
                if (result.success) {
                    await loadTranscriptNumberRegister();
                }
            } catch (e) {
                if (fb) {
                    fb.className = 'p-3 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs sm:text-sm font-medium';
                    fb.textContent = 'เกิดข้อผิดพลาดในการบันทึกการตั้งค่าเลขหนังสือ';
                }
            }
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        async function deleteTranscriptNumberRecord(btn) {
            const recordId = parseInt(btn?.dataset?.id || '0', 10);
            const docNo = btn?.dataset?.docNo || '';
            const studentName = btn?.dataset?.studentName || '-';
            if (!recordId || recordId <= 0) return;

            const confirmRes = await Swal.fire({
                icon: 'warning',
                title: 'ยืนยันการลบเลขที่หนังสือ?',
                html: `
                    <div class="text-sm text-slate-600 space-y-2 text-left">
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 space-y-1">
                            <div>เลขที่หนังสือ: <strong class="font-mono text-rose-600">${escapeHTML(docNo)}</strong></div>
                            <div>นักศึกษา: <strong>${escapeHTML(studentName)}</strong></div>
                        </div>
                        <div class="text-xs text-slate-500">หากรายการนี้เป็นเลขลำดับล่าสุด ระบบจะปรับเลขถัดไปให้อัตโนมัติ</div>
                        <div class="pt-1">
                            <label for="swal-delete-cert-pin" class="block text-xs font-bold text-slate-700 mb-1">รหัสผ่านยืนยันการลบ <span class="text-rose-500">*</span></label>
                            <input type="password" id="swal-delete-cert-pin" inputmode="numeric" autocomplete="off" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 focus:border-rose-500 focus:ring-2 focus:ring-rose-100 outline-none text-sm font-medium" placeholder="กรอกรหัสผ่านเพื่อยืนยัน">
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'ยืนยันการลบ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                didOpen: () => {
                    const pinInp = document.getElementById('swal-delete-cert-pin');
                    if (pinInp) {
                        pinInp.focus();
                        pinInp.addEventListener('keydown', (e) => {
                            if (e.key === 'Enter') {
                                e.preventDefault();
                                Swal.clickConfirm();
                            }
                        });
                    }
                },
                preConfirm: () => {
                    const pinVal = (document.getElementById('swal-delete-cert-pin')?.value || '').trim();
                    if (!pinVal) {
                        Swal.showValidationMessage('กรุณากรอกรหัสผ่านยืนยันก่อนลบ');
                        return false;
                    }
                    return pinVal;
                }
            });
            if (!confirmRes.isConfirmed || !confirmRes.value) return;

            const fb = document.getElementById('cert-num-feedback');
            const origHtml = btn ? btn.innerHTML : '';
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-sm"></i> <span>กำลังลบ...</span>';
            }

            try {
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    credentials: 'same-origin',
                    body: JSON.stringify({
                        action: 'deleteTranscriptNumberRecord',
                        csrf_token: csrfToken,
                        id: recordId,
                        security_pin: confirmRes.value
                    })
                });
                const result = await res.json();
                if (result.csrf_token && csrfMeta) csrfMeta.content = result.csrf_token;

                if (fb) {
                    fb.className = result.success
                        ? 'p-3 rounded-xl border border-emerald-200 bg-emerald-50 text-emerald-800 text-xs sm:text-sm font-medium'
                        : 'p-3 rounded-xl border border-red-200 bg-red-50 text-red-700 text-xs sm:text-sm font-medium';
                    fb.textContent = result.message || (result.success ? 'ลบรายการสำเร็จ' : 'ลบรายการไม่สำเร็จ');
                }

                if (result.success) {
                    await loadTranscriptNumberRegister();
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'success',
                        title: result.message || 'ลบรายการสำเร็จ',
                        showConfirmButton: false,
                        timer: 2500
                    });
                } else {
                    Swal.fire({ title: 'แจ้งเตือน', text: result.message || 'ไม่สามารถลบรายการได้', icon: 'error', confirmButtonText: 'ตกลง' });
                }
            } catch (e) {
                Swal.fire({ title: 'แจ้งเตือน', text: 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', icon: 'error', confirmButtonText: 'ตกลง' });
            }

            if (btn && btn.isConnected) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadSettings();
            loadTranscriptNumberRegister();
        });
    </script>
</body>
</html>

<?php

require_once '../../config/database.php';
require_once '../../includes/activity_summary_helpers.php';
$reqs = get_combined_activity_requirements('');
$mandatory_list = $reqs['mandatory_list'];
$elective_list = $reqs['elective_list'];
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการกิจกรรม | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script src="../../assets/js/qrcode.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/th.js"></script>
    <script>
        if (typeof tailwind !== 'undefined') {
            tailwind.config = {
                theme: {
                    extend: {
                        fontFamily: { sans: ['Prompt', 'sans-serif'] },
                        animation: {
                            'slide-in-right': 'slideInRight 0.3s cubic-bezier(0.16, 1, 0.3, 1) forwards',
                            'fade-in': 'fadeIn 0.2s ease-out forwards',
                            'blob': "blob 7s infinite"
                        },
                        keyframes: {
                            slideInRight: {
                                '0%': { transform: 'translateX(100%)' },
                                '100%': { transform: 'translateX(0)' }
                            },
                            fadeIn: {
                                '0%': { opacity: '0' },
                                '100%': { opacity: '1' }
                            },
                            blob: {
                                "0%": { transform: "translate(0px, 0px) scale(1)" },
                                "33%": { transform: "translate(30px, -50px) scale(1.1)" },
                                "66%": { transform: "translate(-20px, 20px) scale(0.9)" },
                                "100%": { transform: "translate(0px, 0px) scale(1)" }
                            }
                        }
                    }
                }
            };
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap');
        body { background-color: #f8fafc; overflow: hidden; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .glass-panel { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); }

        /* Activity Access Tabs (Open vs Closed + Pending) */
        .act-tabs-wrap {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.875rem;
        }
        .act-tabs-wrap.has-pending {
            grid-template-columns: repeat(3, minmax(0, 1fr));
        }
        @media (max-width: 767px) {
            .act-tabs-wrap,
            .act-tabs-wrap.has-pending {
                grid-template-columns: 1fr;
            }
        }
        .act-tab-btn {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            padding: 0.9rem 1.15rem;
            border-radius: 1.125rem;
            background: rgba(255, 255, 255, 0.92);
            border: 1.5px solid #e2e8f0;
            text-align: left;
            cursor: pointer;
            transition: all 0.18s ease;
            box-shadow: 0 2px 8px -4px rgba(15, 23, 42, 0.07);
        }
        .act-tab-btn.hidden,
        .act-tab-btn[hidden] {
            display: none !important;
        }
        .act-tab-btn:hover {
            border-color: #cbd5e1;
            transform: translateY(-1px);
            box-shadow: 0 8px 18px -8px rgba(15, 23, 42, 0.13);
        }
        .act-tab-btn.is-active-open {
            background: linear-gradient(135deg, #ecfdf5 0%, #ffffff 100%);
            border-color: #10b981;
            box-shadow: 0 10px 22px -10px rgba(16, 185, 129, 0.34);
        }
        .act-tab-btn.is-active-closed {
            background: linear-gradient(135deg, #f1f5f9 0%, #ffffff 100%);
            border-color: #334155;
            box-shadow: 0 10px 22px -10px rgba(15, 23, 42, 0.25);
        }
        .act-tab-btn.is-active-pending {
            background: linear-gradient(135deg, #fffbeb 0%, #ffffff 100%);
            border-color: #f59e0b;
            box-shadow: 0 10px 22px -10px rgba(245, 158, 11, 0.34);
        }
        .act-tab-icon {
            width: 2.65rem;
            height: 2.65rem;
            border-radius: 0.875rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 1.25rem;
        }
        .act-tab-count {
            padding: 0.3rem 0.8rem;
            border-radius: 9999px;
            font-size: 0.8125rem;
            font-weight: 700;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
            flex-shrink: 0;
        }

        /* Unified Search & Calendar Filter Bar (equal 42px height across all controls) */
        .act-filter-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.625rem;
            padding: 0.75rem;
            border-radius: 1.125rem;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(226, 232, 240, 0.85);
            box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.06);
        }
        .act-search-box {
            flex: 1 1 260px;
            min-width: 0;
            height: 42px;
            display: flex;
            align-items: center;
            gap: 0.55rem;
            padding: 0 0.85rem;
            border-radius: 0.75rem;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .act-search-box:focus-within {
            background: #ffffff;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }
        .act-filters-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        @media (max-width: 767px) {
            .act-filters-group {
                width: 100%;
                display: grid;
                grid-template-columns: 1fr;
            }
        }
        .act-select-wrap {
            position: relative;
            height: 42px;
            display: flex;
            align-items: center;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            padding: 0 0.75rem 0 2.15rem;
            transition: background-color 0.15s ease, border-color 0.15s ease, box-shadow 0.15s ease;
        }
        .act-select-wrap:hover {
            border-color: #cbd5e1;
            background: #ffffff;
        }
        .act-select-wrap:focus-within {
            background: #ffffff;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.12);
        }
        .act-select-wrap > i {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            pointer-events: none;
            font-size: 1rem;
        }
        .act-select-wrap select {
            width: 100%;
            height: 100%;
            background: transparent;
            border: none;
            outline: none;
            font-size: 0.8125rem;
            color: #334155;
            cursor: pointer;
            padding-right: 0.25rem;
        }
        .act-perpage-select {
            height: 32px;
            padding: 0 0.65rem;
            border-radius: 0.55rem;
            background: #ffffff;
            border: 1px solid #cbd5e1;
            color: #334155;
            font-size: 0.75rem;
            font-weight: 500;
            outline: none;
            cursor: pointer;
        }
        .act-perpage-select:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 2px rgba(99, 102, 241, 0.15);
        }

        /* Calendar Month Divider & Activity Cards */
        .act-cards-list {
            display: flex;
            flex-direction: column;
            gap: 0.875rem;
        }
        .act-month-divider {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-top: 0.5rem;
            margin-bottom: 0.125rem;
            padding: 0.5rem 0.95rem;
            border-radius: 0.875rem;
            background: linear-gradient(90deg, #eef2ff 0%, rgba(248, 250, 252, 0.85) 100%);
            border: 1px solid #e0e7ff;
        }
        .act-card-side-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            height: 100%;
            position: relative;
            z-index: 10;
        }
        @media (min-width: 768px) {
            .act-card-side-inner {
                flex-direction: column;
                align-items: stretch;
                justify-content: space-between;
            }
            .act-card-side-footer {
                margin-top: auto;
                width: 100%;
            }
        }
        .act-cal-tile {
            background: rgba(255, 255, 255, 0.18);
            border: 1px solid rgba(255, 255, 255, 0.3);
            border-radius: 0.9rem;
            padding: 0.5rem 0.7rem;
            text-align: center;
            min-width: 4.5rem;
            backdrop-filter: blur(4px);
        }
        .act-card-meta-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.375rem 0.75rem;
            border-radius: 0.75rem;
            font-size: 0.78rem;
            line-height: 1.25;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #475569;
        }
        .act-card-meta-pill.is-date {
            background: #eff6ff;
            border-color: #dbeafe;
            color: #1e40af;
            font-weight: 500;
        }
        .act-card-meta-pill.is-major {
            background: #eef2ff;
            border-color: #c7d2fe;
            color: #4338ca;
            font-weight: 500;
        }
        .act-card-meta-pill.is-external {
            background: #f0fdfa;
            border-color: #99f6e4;
            color: #0f766e;
            font-weight: 500;
        }
        .act-card-meta-pill.is-prereg {
            background: #faf5ff;
            border-color: #e9d5ff;
            color: #7e22ce;
            font-weight: 500;
        }
        .act-card-meta-loc {
            max-width: 240px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }
        .act-card-actions-col {
            display: flex;
            flex-direction: column;
            justify-content: center;
            gap: 0.5rem;
            flex-shrink: 0;
            width: 100%;
            padding-top: 0.75rem;
            border-top: 1px solid #f1f5f9;
        }
        @media (min-width: 1280px) {
            .act-card-actions-col {
                width: auto;
                padding-top: 0;
                border-top: none;
                padding-left: 1.25rem;
                border-left: 1px solid #f1f5f9;
            }
        }
        .act-actions-grid {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 0.45rem;
            min-width: 268px;
        }
        @media (max-width: 767px) {
            .act-actions-grid {
                min-width: 0;
                width: 100%;
            }
        }
        .act-action-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.32rem;
            padding: 0.5rem 0.62rem;
            border-radius: 0.72rem;
            font-size: 0.75rem;
            font-weight: 500;
            white-space: nowrap;
            transition: all 0.15s ease;
            border: 1px solid transparent;
            cursor: pointer;
            text-decoration: none;
        }
        .act-action-btn.is-view { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
        .act-action-btn.is-view:hover { background: #2563eb; color: #ffffff; border-color: #2563eb; }
        .act-action-btn.is-qr { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .act-action-btn.is-qr:hover { background: #059669; color: #ffffff; border-color: #059669; }
        .act-action-btn.is-edit { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .act-action-btn.is-edit:hover { background: #f59e0b; color: #ffffff; border-color: #f59e0b; }
        .act-action-btn.is-report { background: #f8fafc; color: #334155; border-color: #e2e8f0; }
        .act-action-btn.is-report:hover { background: #059669; color: #ffffff; border-color: #059669; }
        .act-action-btn.is-spss { background: #f8fafc; color: #334155; border-color: #e2e8f0; }
        .act-action-btn.is-spss:hover { background: #7c3aed; color: #ffffff; border-color: #7c3aed; }
        .act-action-btn.is-delete { background: #fef2f2; color: #dc2626; border-color: #fecaca; }
        .act-action-btn.is-delete:hover { background: #ef4444; color: #ffffff; border-color: #ef4444; }
    </style>
</head>
<body class="flex h-screen text-slate-800">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col relative w-full h-full">
        <!-- Abstract Background Blobs -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-indigo-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob pointer-events-none z-0"></div>
        <div class="absolute top-0 right-48 w-72 h-72 bg-purple-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob animation-delay-2000 pointer-events-none z-0"></div>
        <div class="absolute -bottom-32 left-20 w-80 h-80 bg-blue-300 rounded-full mix-blend-multiply filter blur-3xl opacity-30 animate-blob animation-delay-4000 pointer-events-none z-0"></div>

        <header class="md:hidden bg-white/80 backdrop-blur-md border-b border-slate-100 text-slate-800 p-4 flex justify-between items-center z-20 shadow-sm relative">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light bg-clip-text text-transparent bg-gradient-to-r from-blue-600 to-indigo-600">DIGIT.ADMIN</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-8 z-10">
            <div class="max-w-7xl mx-auto">
                <!-- Header Section -->
                <div class="mb-6 flex flex-col lg:flex-row lg:justify-between lg:items-end gap-5 relative">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-indigo-50 border border-indigo-100 text-indigo-600 text-sm font-light mb-2.5">
                            <i class="ph-fill ph-calendar-star"></i> ระบบจัดการกิจกรรม
                        </div>
                        <h1 class="text-4xl font-light text-slate-900 tracking-tight">กิจกรรมทั้งหมด</h1>
                        <p class="text-slate-500 font-light mt-1.5 max-w-2xl">จัดการข้อมูลกิจกรรม เช็กชื่อนักศึกษา นำเข้า/ส่งออกข้อมูล และสร้างแบบประเมินความพึงพอใจ</p>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-3">
                        <button type="button" onclick="toggleActivityForm()" class="px-5 py-2.5 bg-gradient-to-r from-indigo-600 to-indigo-500 text-white font-light rounded-2xl shadow-lg shadow-indigo-200 hover:shadow-indigo-300 hover:-translate-y-0.5 transition-all flex items-center gap-2 whitespace-nowrap border border-indigo-500/50">
                            <i class="ph-bold ph-plus text-lg"></i> เพิ่มกิจกรรม
                        </button>
                        
                        <div class="flex items-center bg-white border border-slate-200/60 shadow-sm rounded-2xl p-1.5 gap-2 backdrop-blur-sm">
                            <label class="cursor-pointer group flex items-center gap-2 px-3 py-1.5 rounded-xl border border-dashed border-slate-300 hover:bg-slate-50 hover:border-indigo-300 transition-all">
                                <i class="ph-bold ph-file-csv text-slate-400 group-hover:text-indigo-500 text-lg"></i>
                                <span class="text-xs font-light text-slate-500 group-hover:text-indigo-600">เลือกไฟล์ CSV/Excel</span>
                                <input type="file" id="csvFile" accept=".csv,.xlsx,.xlsm" class="hidden">
                            </label>
                            <button type="button" onclick="processAttendanceCSV()" id="btn-process-csv" class="px-4 py-2 bg-slate-900 text-white font-light text-sm rounded-xl shadow-md hover:bg-black transition-all flex items-center gap-2 whitespace-nowrap">
                                <i class="ph-bold ph-upload-simple"></i> นำเข้า
                            </button>
                            <div class="w-px h-6 bg-slate-200 mx-1"></div>
                            <a href="download_attendance_template.php" class="w-9 h-9 flex items-center justify-center bg-slate-50 text-slate-500 font-light text-sm rounded-xl hover:bg-indigo-50 hover:text-indigo-600 transition-colors" title="ดาวน์โหลด Template">
                                <i class="ph-bold ph-download-simple text-lg"></i>
                            </a>
                            <div class="w-px h-6 bg-slate-200 mx-1"></div>
                            <button type="button" onclick="deleteAllActivities()" class="w-9 h-9 flex items-center justify-center bg-red-50 text-red-500 font-light text-sm rounded-xl hover:bg-red-500 hover:text-white transition-colors" title="ลบข้อมูลทั้งหมด">
                                <i class="ph-bold ph-trash text-lg"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Split Access Tabs: กิจกรรมที่เปิด vs กิจกรรมที่ปิด (+ รออนุมัติอัตโนมัติเมื่อมีคำร้อง) -->
                <div id="activityStatusTabs" class="act-tabs-wrap mb-4" role="tablist" aria-label="หมวดสถานะกิจกรรม">
                    <button type="button" id="tab-btn-open" role="tab" aria-selected="true" onclick="switchActivityTab('open')" class="act-tab-btn is-active-open">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="act-tab-icon bg-emerald-100 text-emerald-700">
                                <i class="ph-fill ph-calendar-check"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse shrink-0"></span>
                                    <span class="text-base font-semibold text-slate-900 truncate">กิจกรรมที่เปิด</span>
                                </div>
                                <p class="text-xs text-slate-500 font-light mt-0.5 truncate">กำลังเปิดรับสมัคร / เรียงตามปฏิทินใกล้สุดก่อน</p>
                            </div>
                        </div>
                        <span id="tab-count-open" class="act-tab-count bg-emerald-600 text-white">0</span>
                    </button>

                    <button type="button" id="tab-btn-closed" role="tab" aria-selected="false" onclick="switchActivityTab('closed')" class="act-tab-btn">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="act-tab-icon bg-slate-100 text-slate-600">
                                <i class="ph-fill ph-archive"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-slate-400 shrink-0"></span>
                                    <span class="text-base font-semibold text-slate-900 truncate">กิจกรรมที่ปิด</span>
                                </div>
                                <p class="text-xs text-slate-500 font-light mt-0.5 truncate">ปิดรับสมัครแล้ว / เรียงปฏิทินล่าสุด → เก่าสุด</p>
                            </div>
                        </div>
                        <span id="tab-count-closed" class="act-tab-count bg-slate-200 text-slate-700">0</span>
                    </button>

                    <button type="button" id="tab-btn-pending" role="tab" aria-selected="false" onclick="switchActivityTab('pending')" class="act-tab-btn hidden" hidden>
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="act-tab-icon bg-amber-100 text-amber-700">
                                <i class="ph-fill ph-clock-countdown"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse shrink-0"></span>
                                    <span class="text-base font-semibold text-slate-900 truncate">รออนุมัติคำร้อง</span>
                                </div>
                                <p class="text-xs text-slate-500 font-light mt-0.5 truncate">คำร้องขอเปิดกิจกรรมจากนักศึกษา</p>
                            </div>
                        </div>
                        <span id="tab-count-pending" class="act-tab-count bg-amber-500 text-white">0</span>
                    </button>
                </div>

                <!-- Search and Calendar Filter Bar -->
                <div class="act-filter-bar mb-3">
                    <!-- Search Input -->
                    <div class="act-search-box">
                        <i class="ph-bold ph-magnifying-glass text-lg text-slate-400 shrink-0"></i>
                        <input type="text" id="searchInput" oninput="handleSearchInput()" placeholder="ค้นหาชื่อกิจกรรม, รหัส ID, สถานที่ หรือวันที่ (เช่น 4222, ธ.ค. 2569)..." class="w-full bg-transparent border-none outline-none text-sm text-slate-700 font-light placeholder:text-slate-400 placeholder:font-normal">
                        <button type="button" id="btnClearSearch" onclick="clearSearchInput()" class="hidden w-6 h-6 rounded-full bg-slate-200 hover:bg-slate-300 text-slate-600 flex items-center justify-center shrink-0 transition-colors cursor-pointer" title="ล้างคำค้นหา">
                            <i class="ph-bold ph-x text-xs"></i>
                        </button>
                    </div>

                    <div class="act-filters-group">
                        <!-- Calendar Month Filter -->
                        <div class="act-select-wrap" style="min-width: 175px;">
                            <i class="ph-bold ph-calendar-blank text-indigo-500"></i>
                            <select id="monthFilter" onchange="currentPage = 1; renderTable();">
                                <option value="all">ทุกเดือนในปฏิทิน</option>
                            </select>
                        </div>

                        <!-- Category Filter -->
                        <div class="act-select-wrap" style="min-width: 160px;">
                            <i class="ph-bold ph-funnel text-slate-400"></i>
                            <select id="categoryFilter" onchange="currentPage = 1; renderTable();">
                                <option value="all">ทุกประเภทกิจกรรม</option>
                                <option value="mandatory">กิจกรรมบังคับ</option>
                                <option value="elective">กิจกรรมทางเลือก</option>
                                <option value="other">กิจกรรมทั่วไป</option>
                            </select>
                        </div>

                        <!-- Calendar Sort Filter -->
                        <div class="act-select-wrap" style="min-width: 205px;">
                            <i class="ph-bold ph-sort-ascending text-indigo-500"></i>
                            <select id="sortFilter" onchange="currentPage = 1; renderTable();">
                                <option value="calendar_auto" selected>ปฏิทินอัตโนมัติ (แนะนำ)</option>
                                <option value="calendar_asc">ปฏิทิน: วันเก่า → วันใหม่</option>
                                <option value="calendar_desc">ปฏิทิน: วันใหม่ → วันเก่า</option>
                                <option value="id_desc">รหัสกิจกรรมล่าสุด</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Active Tab Summary & Per-Page Bar -->
                <div class="mb-4 flex flex-wrap items-center justify-between gap-3 px-1">
                    <div class="flex items-center flex-wrap gap-2 text-xs sm:text-sm text-slate-600">
                        <span id="activeTabSummaryText" class="font-medium text-slate-700">กำลังโหลดรายการกิจกรรม...</span>
                        <button type="button" id="btnResetFilters" onclick="resetActivityFilters()" class="hidden px-2.5 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-medium transition-colors cursor-pointer">
                            <i class="ph-bold ph-arrow-counter-clockwise mr-1"></i>ล้างตัวกรอง
                        </button>
                    </div>
                    <div class="flex items-center gap-2 text-xs text-slate-500">
                        <span>แสดงต่อหน้า:</span>
                        <select id="perPageFilter" onchange="changeItemsPerPage(this.value)" class="act-perpage-select">
                            <option value="10" selected>10 รายการ</option>
                            <option value="20">20 รายการ</option>
                            <option value="50">50 รายการ</option>
                            <option value="9999">ทั้งหมด</option>
                        </select>
                    </div>
                </div>

                <!-- Activity Grid -->
                <div id="admin-activity-list" class="mb-8">
                    <!-- Cards rendered by JS -->
                </div>
                
                <!-- Pagination Controls -->
                <div id="paginationControls" class="bg-white/80 backdrop-blur-md rounded-2xl p-4 border border-slate-200/60 shadow-sm flex flex-col sm:flex-row justify-between items-center hidden mb-8 gap-4">
                    <span class="text-sm font-light text-slate-500 bg-slate-100 px-4 py-2 rounded-xl" id="pageInfo">หน้า 1 / 1</span>
                    <div class="flex gap-2">
                        <button type="button" id="btn-prev" onclick="prevPage()" class="px-6 py-2 bg-white border border-slate-200 rounded-xl text-sm font-light text-slate-600 hover:bg-slate-50 hover:border-slate-300 disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">ก่อนหน้า</button>
                        <button type="button" id="btn-next" onclick="nextPage()" class="px-6 py-2 bg-slate-900 border border-slate-900 rounded-xl text-sm font-light text-white hover:bg-black disabled:opacity-40 disabled:cursor-not-allowed transition-all shadow-sm">ถัดไป</button>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <!-- Sliding Drawer Form (Hidden by default using translate-x-full) -->
    <div id="activityFormContainer" class="fixed inset-0 z-[100] hidden">
        <!-- Backdrop -->
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm transition-opacity" onclick="toggleActivityForm()"></div>
        
        <!-- Drawer Panel -->
        <div id="activityFormPanel" class="absolute inset-y-0 right-0 w-full max-w-2xl bg-white shadow-2xl flex flex-col transform translate-x-full transition-transform duration-300 ease-in-out">
            <div class="px-6 py-5 border-b border-slate-100 flex items-center justify-between bg-white/80 backdrop-blur-md sticky top-0 z-20">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-indigo-50 flex items-center justify-center">
                        <i class="ph-fill ph-calendar-plus text-indigo-600 text-xl"></i>
                    </div>
                    <h2 class="text-2xl font-light text-slate-800 tracking-tight" id="formContainerTitle">สร้างกิจกรรมใหม่</h2>
                </div>
                <button type="button" onclick="toggleActivityForm()" class="w-10 h-10 rounded-full bg-slate-50 hover:bg-slate-100 text-slate-500 flex items-center justify-center transition-colors">
                    <i class="ph-bold ph-x text-lg"></i>
                </button>
            </div>
            
            <div class="flex-1 overflow-y-auto p-6 custom-scrollbar">
                <form id="activityForm" onsubmit="saveActivity(event)" novalidate class="space-y-8">
                    <input type="hidden" id="act-id">
                    <input type="hidden" id="act-hours" value="3">
                    
                    <!-- Basic Info Section -->
                    <div class="space-y-5">
                        <div class="flex items-center gap-2 text-indigo-600 mb-4 border-b border-indigo-50 pb-2">
                            <i class="ph-bold ph-info text-lg"></i>
                            <h3 class="font-light text-sm tracking-wide">ข้อมูลพื้นฐาน</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div class="sm:col-span-2">
                                <label class="block text-sm font-light text-slate-700 mb-2">ชื่อกิจกรรม <span class="text-red-500">*</span></label>
                                <input type="text" id="act-title" required class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800 placeholder:font-normal">
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">สถานะกิจกรรม <span class="text-red-500">*</span></label>
                                <select id="act-status" onchange="toggleMaxParticipants()" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800 bg-white">
                                    <option value="open">เปิดรับสมัคร</option>
                                    <option value="closed">ปิดรับสมัคร</option>
                                </select>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">เปิดลงทะเบียนล่วงหน้า</label>
                                <select id="act-reg-enabled" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800 bg-white">
                                    <option value="0">ปิด (เช็กชื่อหน้างานเท่านั้น)</option>
                                    <option value="1">เปิด (ให้ลงทะเบียนจองสิทธิ์ล่วงหน้าได้)</option>
                                </select>
                            </div>

                            <div class="sm:col-span-2 bg-emerald-50/70 border border-emerald-200/80 rounded-2xl p-4">
                                <label for="act-allow-external" class="flex items-center gap-2 text-sm font-medium text-emerald-900 mb-2">
                                    <i class="ph-bold ph-globe-hemisphere-east text-lg text-teal-600"></i>
                                    <span>เปิดรับคนนอก (บุคคลภายนอก / นักศึกษาต่างคณะ)</span>
                                </label>
                                <select id="act-allow-external" onchange="syncAllowExternalWithMajors()" class="w-full px-4 py-3 rounded-xl border border-emerald-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800 bg-white">
                                    <option value="0">🔒 ปิดรับคนนอก (เฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล)</option>
                                    <option value="1">🌐 เปิดรับคนนอกได้ (รับนักศึกษาต่างคณะ / บุคคลทั่วไป ทั้งลงทะเบียนล่วงหน้าและหน้างาน)</option>
                                </select>
                                <p class="text-xs text-teal-700 font-light mt-2">
                                    <i class="ph-bold ph-info mr-1"></i>
                                    หากเปิดรับคนนอก หน้าเช็กชื่อและหน้าลงทะเบียนล่วงหน้าจะแสดงตัวเลือกสำหรับบุคคลภายนอก/ต่างคณะให้ลงทะเบียนได้ทันที
                                </p>
                            </div>
                            
                            <div id="max-participants-container">
                                <label class="block text-sm font-light text-slate-700 mb-2">จำนวนที่รับสมัคร <span class="text-slate-400 text-xs">(เว้นว่างถ้าไม่จำกัด)</span></label>
                                <input type="number" id="act-max-participants" min="1" placeholder="เช่น 50" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800 placeholder:font-normal">
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">แบบประเมิน <span class="text-red-500">*</span></label>
                                <select id="act-eval-enabled" class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800 bg-white">
                                    <option value="1">🟢 เปิด (แสดง)</option>
                                    <option value="0">⚪ ปิด (ไม่ต้องแสดง)</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">วันที่เริ่มจัดกิจกรรม <span class="text-red-500">*</span></label>
                                <div class="relative">
                                    <i class="ph-bold ph-calendar-blank absolute left-4 top-3.5 text-slate-400"></i>
                                    <input type="text" id="act-date" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none bg-white transition-all font-light text-slate-800" placeholder="เลือกวันที่เริ่ม">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2 flex items-center justify-between">
                                    <span>ถึงวันที่ <span class="text-slate-400 font-normal text-xs">(กรณีจัด 2 วันขึ้นไป)</span></span>
                                    <button type="button" onclick="clearEndDate()" id="btn-clear-end-date" class="hidden text-xs text-rose-500 hover:text-rose-600 transition-colors">ล้างวันที่</button>
                                </label>
                                <div class="relative">
                                    <i class="ph-bold ph-calendar-plus absolute left-4 top-3.5 text-slate-400"></i>
                                    <input type="text" id="act-end-date" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none bg-white transition-all font-light text-slate-800" placeholder="เว้นว่างได้ถ้าจัดวันเดียว">
                                </div>
                            </div>
                        </div>

                        <div>
                            <label class="block text-sm font-light text-slate-700 mb-2">สถานที่ <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i class="ph-bold ph-map-pin absolute left-4 top-3.5 text-slate-400"></i>
                                <input type="text" id="act-location" required class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800" placeholder="ระบุสถานที่">
                            </div>
                        </div>
                        

                        
                        <div>
                            <label class="block text-sm font-light text-slate-700 mb-2">ชั่วโมงสะสม / คะแนน (แต้ม) <span class="text-red-500">*</span></label>
                            <div class="relative">
                                <i class="ph-bold ph-star absolute left-4 top-3.5 text-amber-400"></i>
                                <input type="number" id="act-points" required min="0" value="0" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 outline-none transition-all font-light text-slate-800">
                            </div>
                        </div>
                    </div>

                    <!-- Setup Form Section -->
                    <div class="space-y-5">
                        <div class="flex items-center gap-2 text-purple-600 mb-4 border-b border-purple-50 pb-2">
                            <i class="ph-bold ph-sliders-horizontal text-lg"></i>
                            <h3 class="font-light text-sm tracking-wide">ตั้งค่าการประเมิน</h3>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">เวลาเปิดรับประเมิน</label>
                                <div class="relative">
                                    <i class="ph-bold ph-clock absolute left-4 top-3.5 text-purple-400"></i>
                                    <input type="text" id="act-open-time" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none bg-white transition-all font-light" placeholder="เลือกวัน/เวลา">
                                </div>
                            </div>
                            <div>
                                <label class="block text-sm font-light text-slate-700 mb-2">เวลาปิดรับประเมิน</label>
                                <div class="relative">
                                    <i class="ph-bold ph-clock absolute left-4 top-3.5 text-purple-400"></i>
                                    <input type="text" id="act-close-time" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none bg-white transition-all font-light" placeholder="เลือกวัน/เวลา">
                                </div>
                            </div>
                        </div>
                        
                        <!-- Target Majors Section (กำหนดสาขาวิชาที่มีสิทธิ์เข้าร่วม) -->
                        <div class="bg-gradient-to-br from-indigo-50/80 to-purple-50/60 rounded-2xl p-5 border border-indigo-100">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                <label class="flex items-center gap-2 text-sm font-medium text-indigo-950">
                                    <i class="ph-bold ph-graduation-cap text-xl text-indigo-600"></i>
                                    <span>กำหนดสาขาวิชาที่มีสิทธิ์เข้าร่วม</span>
                                </label>
                                <div class="flex items-center gap-2 text-xs">
                                    <button type="button" onclick="selectAllMajors()" class="px-3 py-1 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-white font-light transition-all shadow-sm">
                                        เปิดรับทุกสาขา
                                    </button>
                                    <button type="button" onclick="clearAllMajors()" class="px-2.5 py-1 rounded-lg bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 font-light transition-all">
                                        ล้างการเลือก
                                    </button>
                                </div>
                            </div>
                            
                            <p class="text-xs text-slate-500 mb-3 font-light">
                                <i class="ph-bold ph-info text-indigo-500 mr-1"></i>
                                หากไม่ติ๊กเลือกสาขาใดเลย หรือกด "เปิดรับทุกสาขา" ระบบจะอนุญาตให้นักศึกษาทุกสาขาเข้าร่วมได้ตามปกติ
                            </p>

                            <!-- Hidden input to store compiled target_majors -->
                            <input type="hidden" id="act-target-majors" name="target_majors" value="">
                            <input type="hidden" id="act-conditions" name="conditions" value="">

                            <!-- Major Checkboxes Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2" id="majorsCheckboxesContainer">
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">เทคโนโลยีดิจิทัลเพื่อธุรกิจ</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="วิศวกรรมคอมพิวเตอร์" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">วิศวกรรมคอมพิวเตอร์</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="วิทยาการคอมพิวเตอร์" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">วิทยาการคอมพิวเตอร์</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="เทคโนโลยีสารสนเทศ" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">เทคโนโลยีสารสนเทศ</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="เทคโนโลยีสื่อดิจิทัล" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">เทคโนโลยีสื่อดิจิทัล</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="สื่อศิลปะและการออกแบบ" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">สื่อศิลปะและการออกแบบ</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="เทคโนโลยีปัญญาประดิษฐ์" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">เทคโนโลยีปัญญาประดิษฐ์</span>
                                </label>
                                <label class="major-option-card flex items-center gap-2.5 p-3 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 hover:bg-indigo-50/30 cursor-pointer transition-all select-none">
                                    <input type="checkbox" value="ต่างคณะ/บุคคลภายนอก" class="act-major-cb rounded text-indigo-600 focus:ring-indigo-500 h-4 w-4 border-slate-300" onchange="syncTargetMajorsInput()">
                                    <span class="text-xs sm:text-sm text-slate-700 font-medium">ต่างคณะ / บุคคลภายนอก</span>
                                </label>
                            </div>
                        </div>
                        <div>
                            <label class="block text-sm font-light text-slate-700 mb-2">หมายเหตุ (ข้อความแจ้งเตือน / ระเบียบการ)</label>
                            <div class="relative">
                                <i class="ph-bold ph-warning-circle absolute left-4 top-3.5 text-slate-400"></i>
                                <input type="text" id="act-remark" class="w-full pl-11 pr-4 py-3 rounded-xl border border-slate-200 focus:border-purple-500 focus:ring-4 focus:ring-purple-500/10 outline-none transition-all font-light placeholder:font-normal" placeholder="เช่น การแต่งกาย, สิ่งที่ต้องเตรียมมา, หรือข้อความแจ้งเตือนพิเศษ">
                            </div>
                        </div>
                    </div>

                    <!-- GPS Section -->
                    <div class="bg-red-50/50 rounded-2xl p-6 border border-red-100">
                        <div class="flex items-center justify-between mb-5">
                            <div class="flex items-center gap-2 text-red-600">
                                <i class="ph-bold ph-crosshair text-lg"></i>
                                <h3 class="font-light text-sm tracking-wide">พิกัดสถานที่ (GPS)</h3>
                            </div>
                            <button type="button" onclick="getLocation()" class="px-4 py-2 bg-red-500 hover:bg-red-600 text-white text-xs font-light rounded-lg shadow-sm transition-all flex items-center gap-1.5">
                                <i class="ph-bold ph-navigation-arrow"></i> ดึงพิกัดปัจจุบัน
                            </button>
                        </div>
                        
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-5">
                            <div>
                                <label class="block text-xs font-light text-slate-500 mb-2 uppercase tracking-wider">Latitude</label>
                                <input type="text" id="act-lat" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 outline-none bg-white transition-all font-mono text-sm" placeholder="19.xxx">
                            </div>
                            <div>
                                <label class="block text-xs font-light text-slate-500 mb-2 uppercase tracking-wider">Longitude</label>
                                <input type="text" id="act-lng" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 outline-none bg-white transition-all font-mono text-sm" placeholder="99.xxx">
                            </div>
                            <div>
                                <label class="block text-xs font-light text-slate-500 mb-2 uppercase tracking-wider">ระยะทาง (เมตร)</label>
                                <input type="number" id="act-radius" value="500" class="w-full px-4 py-2.5 rounded-xl border border-slate-200 focus:border-red-500 focus:ring-4 focus:ring-red-500/10 outline-none bg-white transition-all font-mono text-sm" placeholder="500">
                            </div>
                        </div>
                    </div>

                    <!-- Questionnaire Section -->
                    <div class="bg-blue-50/50 rounded-2xl p-6 border border-blue-100 mb-8">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-3">
                            <div class="flex items-center gap-2 text-blue-600">
                                <i class="ph-bold ph-list-numbers text-lg"></i>
                                <h3 class="font-light text-sm tracking-wide">แบบประเมิน</h3>
                                <span id="evalQuestionsCountBadge" class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 text-blue-700">0 ข้อ</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <select id="evalTemplateSelect" onchange="applyEvaluationTemplate(this.value)" class="px-3 py-1.5 bg-white border border-blue-200 text-slate-700 text-xs font-light rounded-lg shadow-sm focus:border-blue-500 outline-none disabled:opacity-50 disabled:cursor-wait">
                                    <option value="">-- เลือกโหลดจากแม่แบบประเมิน --</option>
                                </select>
                                <button type="button" onclick="addQuestion()" class="px-3 py-1.5 bg-blue-500 hover:bg-blue-600 text-white text-xs font-light rounded-lg shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                                    <i class="ph-bold ph-plus"></i> เพิ่มคำถาม
                                </button>
                            </div>
                        </div>
                        <div id="evalTemplateStatusHint" class="text-xs text-slate-500 font-light mb-4 flex items-center gap-1.5"></div>
                        
                        <div id="questionsList" class="space-y-3">
                            <!-- Dynamic questions here -->
                        </div>
                    </div>

                </form>
            </div>
            
            <!-- Sticky Footer for Save button -->
            <div class="p-6 border-t border-slate-100 bg-white z-20">
                <button type="submit" id="btn-save-activity" form="activityForm" class="w-full py-4 bg-slate-900 hover:bg-black text-white font-light rounded-xl shadow-lg hover:shadow-xl transition-all transform hover:-translate-y-0.5 flex justify-center items-center gap-2 text-lg disabled:opacity-60 disabled:cursor-not-allowed disabled:transform-none">
                    <i class="ph-bold ph-floppy-disk"></i> บันทึกข้อมูลกิจกรรม
                </button>
            </div>
        </div>
    </div>


<script>

    // Eligibility Categories
    const mandatoryList = <?= json_encode(array_values($mandatory_list)) ?>;
    const electiveList = <?= json_encode(array_values($elective_list)) ?>;
    
    const ADMIN_THAI_MONTHS_SHORT = [
        'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
    ];
    const ADMIN_THAI_MONTHS_FULL = [
        'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];
    const ADMIN_THAI_WEEKDAYS_SHORT = ['อา.', 'จ.', 'อ.', 'พ.', 'พฤ.', 'ศ.', 'ส.'];

    function parseIsoYmdParts(dateStr) {
        if (!dateStr) return null;
        const clean = String(dateStr).trim().slice(0, 10);
        if (!clean || clean === '0000-00-00') return null;
        const m = clean.match(/^(\d{4})-(\d{2})-(\d{2})$/);
        if (!m) return null;
        const y = Number(m[1]);
        const mo = Number(m[2]);
        const d = Number(m[3]);
        if (y < 1900 || mo < 1 || mo > 12 || d < 1 || d > 31) return null;
        return { y, mo, d, iso: clean, ym: `${m[1]}-${m[2]}`, buddhistYear: y + 543 };
    }

    function getActivityCalendarDateKey(act) {
        const candidates = [act && act.rawDate, act && act.date, act && act.open_time, act && act.created_at];
        for (const c of candidates) {
            const parsed = parseIsoYmdParts(c);
            if (parsed) return parsed.iso;
        }
        return '';
    }

    function getThaiMonthYearLabel(ymKey) {
        if (!ymKey) return 'ไม่ระบุวันที่';
        const m = String(ymKey).match(/^(\d{4})-(\d{2})$/);
        if (!m) return ymKey;
        const y = Number(m[1]);
        const mo = Number(m[2]);
        if (mo < 1 || mo > 12) return ymKey;
        return `${ADMIN_THAI_MONTHS_FULL[mo - 1]} ${y + 543}`;
    }

    function getCalendarBadgeParts(dateStr) {
        const p = parseIsoYmdParts(dateStr);
        if (!p) {
            return { day: '--', monthYear: 'ไม่ระบุวัน', weekday: '' };
        }
        const utcDate = new Date(Date.UTC(p.y, p.mo - 1, p.d));
        return {
            day: String(p.d),
            monthYear: `${ADMIN_THAI_MONTHS_SHORT[p.mo - 1]} ${p.buddhistYear}`,
            weekday: ADMIN_THAI_WEEKDAYS_SHORT[utcDate.getUTCDay()] || ''
        };
    }

    function formatAdminDateRange(startDate, endDate) {
        const s = parseIsoYmdParts(startDate);
        if (!s) return startDate || '-';
        const e = parseIsoYmdParts(endDate);
        if (!e || e.iso === s.iso) {
            return `${s.d} ${ADMIN_THAI_MONTHS_SHORT[s.mo - 1]} ${s.buddhistYear}`;
        }
        if (s.y === e.y && s.mo === e.mo) {
            return `${s.d} – ${e.d} ${ADMIN_THAI_MONTHS_SHORT[s.mo - 1]} ${s.buddhistYear}`;
        }
        if (s.y === e.y) {
            return `${s.d} ${ADMIN_THAI_MONTHS_SHORT[s.mo - 1]} – ${e.d} ${ADMIN_THAI_MONTHS_SHORT[e.mo - 1]} ${s.buddhistYear}`;
        }
        return `${s.d} ${ADMIN_THAI_MONTHS_SHORT[s.mo - 1]} ${s.buddhistYear} – ${e.d} ${ADMIN_THAI_MONTHS_SHORT[e.mo - 1]} ${e.buddhistYear}`;
    }

        function clearEndDate() {
            const el = document.getElementById('act-end-date');
            if (el) {
                if (el._flatpickr) el._flatpickr.clear();
                else el.value = '';
            }
            const clearBtn = document.getElementById('btn-clear-end-date');
            if (clearBtn) clearBtn.classList.add('hidden');
        }

        function getActivityCategory(title) {
        let strTitle = String(title || '');
        let cleanTitle = strTitle.toLowerCase().replace(/[\s\(\)\-]/g, '');
        for (let kw of mandatoryList) {
            let cleanKw = String(kw || '').toLowerCase().replace(/[\s\(\)\-]/g, '');
            if (cleanKw && cleanTitle.includes(cleanKw)) return 'mandatory';
        }
        for (let kw of electiveList) {
            let cleanKw = String(kw || '').toLowerCase().replace(/[\s\(\)\-]/g, '');
            if (cleanKw && cleanTitle.includes(cleanKw)) return 'elective';
        }
        return 'other';
    }

        const API_URL = <?= json_encode(function_exists('app_url') ? app_url('api/index.php') : '../../api/index.php') ?>;
        let allActivities = [];
        let currentPage = 1;
        let itemsPerPage = 10;
        let activeStatusTab = (() => {
            try {
                const t = new URLSearchParams(window.location.search).get('tab');
                if (t === 'open' || t === 'closed' || t === 'pending') return t;
            } catch (e) {}
            return 'open';
        })();
        let drawerCloseTimer = null;
        let serverClockOffsetMs = 0;

        function getActivityStatusGroup(act) {
            if (act && act.approval_status === 'pending') return 'pending';
            if (act && act.approval_status === 'rejected') return 'closed';
            return (act && act.status === 'open') ? 'open' : 'closed';
        }

        function updateStatusTabUI() {
            const counts = { open: 0, closed: 0, pending: 0 };
            allActivities.forEach((act) => {
                const g = getActivityStatusGroup(act);
                counts[g] = (counts[g] || 0) + 1;
            });

            if (activeStatusTab === 'pending' && counts.pending === 0) {
                activeStatusTab = 'open';
            }

            const wrap = document.getElementById('activityStatusTabs');
            const btnOpen = document.getElementById('tab-btn-open');
            const btnClosed = document.getElementById('tab-btn-closed');
            const btnPending = document.getElementById('tab-btn-pending');
            const cntOpen = document.getElementById('tab-count-open');
            const cntClosed = document.getElementById('tab-count-closed');
            const cntPending = document.getElementById('tab-count-pending');

            if (cntOpen) cntOpen.textContent = `${counts.open} กิจกรรม`;
            if (cntClosed) cntClosed.textContent = `${counts.closed} กิจกรรม`;
            if (cntPending) cntPending.textContent = `${counts.pending} รายการ`;

            if (btnPending && wrap) {
                if (counts.pending > 0) {
                    btnPending.hidden = false;
                    btnPending.classList.remove('hidden');
                    wrap.classList.add('has-pending');
                } else {
                    btnPending.hidden = true;
                    btnPending.classList.add('hidden');
                    wrap.classList.remove('has-pending');
                }
            }

            const applyBtnState = (el, isActive, activeClass, countEl, activeBadgeCls, idleBadgeCls) => {
                if (!el) return;
                el.classList.remove('is-active-open', 'is-active-closed', 'is-active-pending');
                el.setAttribute('aria-selected', isActive ? 'true' : 'false');
                if (isActive) el.classList.add(activeClass);
                if (countEl) {
                    countEl.className = `act-tab-count ${isActive ? activeBadgeCls : idleBadgeCls}`;
                }
            };

            applyBtnState(btnOpen, activeStatusTab === 'open', 'is-active-open', cntOpen, 'bg-emerald-600 text-white', 'bg-emerald-50 text-emerald-700');
            applyBtnState(btnClosed, activeStatusTab === 'closed', 'is-active-closed', cntClosed, 'bg-slate-800 text-white', 'bg-slate-100 text-slate-600');
            applyBtnState(btnPending, activeStatusTab === 'pending', 'is-active-pending', cntPending, 'bg-amber-500 text-white', 'bg-amber-50 text-amber-700');
        }

        function populateMonthFilterForActiveTab() {
            const monthSelect = document.getElementById('monthFilter');
            if (!monthSelect) return;
            const prevVal = monthSelect.value || 'all';
            const monthCounts = new Map();
            allActivities.forEach((act) => {
                if (getActivityStatusGroup(act) !== activeStatusTab) return;
                const key = getActivityCalendarDateKey(act);
                const ym = key ? key.slice(0, 7) : '__nodate__';
                monthCounts.set(ym, (monthCounts.get(ym) || 0) + 1);
            });

            const keys = Array.from(monthCounts.keys()).sort((a, b) => {
                if (a === '__nodate__') return 1;
                if (b === '__nodate__') return -1;
                return activeStatusTab === 'open' ? a.localeCompare(b) : b.localeCompare(a);
            });

            let optsHtml = '<option value="all">ทุกเดือนในปฏิทิน</option>';
            keys.forEach((ym) => {
                const label = ym === '__nodate__' ? 'ไม่ระบุวันที่' : getThaiMonthYearLabel(ym);
                optsHtml += `<option value="${ym}">${label} (${monthCounts.get(ym)})</option>`;
            });
            monthSelect.innerHTML = optsHtml;
            monthSelect.value = monthCounts.has(prevVal) ? prevVal : 'all';
        }

        function switchActivityTab(tab) {
            if (tab !== 'open' && tab !== 'closed' && tab !== 'pending') return;
            activeStatusTab = tab;
            currentPage = 1;
            const monthSelect = document.getElementById('monthFilter');
            if (monthSelect) monthSelect.value = 'all';
            try {
                const url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            } catch (e) {}
            updateStatusTabUI();
            populateMonthFilterForActiveTab();
            renderTable();
        }

        function handleSearchInput() {
            const input = document.getElementById('searchInput');
            const clearBtn = document.getElementById('btnClearSearch');
            if (clearBtn && input) {
                clearBtn.classList.toggle('hidden', input.value.trim() === '');
            }
            currentPage = 1;
            renderTable();
        }

        function clearSearchInput() {
            const input = document.getElementById('searchInput');
            const clearBtn = document.getElementById('btnClearSearch');
            if (input) {
                input.value = '';
                input.focus();
            }
            if (clearBtn) clearBtn.classList.add('hidden');
            currentPage = 1;
            renderTable();
        }

        function resetActivityFilters() {
            const input = document.getElementById('searchInput');
            const clearBtn = document.getElementById('btnClearSearch');
            const monthSelect = document.getElementById('monthFilter');
            const catSelect = document.getElementById('categoryFilter');
            if (input) input.value = '';
            if (clearBtn) clearBtn.classList.add('hidden');
            if (monthSelect) monthSelect.value = 'all';
            if (catSelect) catSelect.value = 'all';
            currentPage = 1;
            renderTable();
        }

        function changeItemsPerPage(val) {
            const parsed = parseInt(val, 10);
            itemsPerPage = (Number.isFinite(parsed) && parsed > 0) ? parsed : 10;
            currentPage = 1;
            renderTable();
        }

        function parseBangkokMs(dtStr) {
            if (!dtStr) return 0;
            const s = String(dtStr).trim();
            if (!s || s.startsWith('0000-00-00') || s.startsWith('1970-01-01')) return 0;
            const m = s.match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2})(?::(\d{2}))?)?/);
            if (!m) return 0;
            return Date.UTC(
                Number(m[1]),
                Number(m[2]) - 1,
                Number(m[3]),
                Number(m[4] || 0) - 7,
                Number(m[5] || 0),
                Number(m[6] || 0)
            );
        }

        function getSyncedNowMs() {
            return Date.now() + serverClockOffsetMs;
        }

        function getActivityScheduleMeta(act, nowMs) {
            const openTimeMs = parseBangkokMs(act.open_time);
            const eventStartMs = parseBangkokMs(act.date ? (String(act.date).slice(0, 10) + ' 00:00:00') : '');
            const closeTimeMs = parseBangkokMs(act.close_time);
            const endDateStr = (act.end_date && !String(act.end_date).startsWith('0000-00-00'))
                ? String(act.end_date).slice(0, 10)
                : (act.date ? String(act.date).slice(0, 10) : '');
            const eventEndMs = closeTimeMs > 0
                ? closeTimeMs
                : parseBangkokMs(endDateStr ? (endDateStr + ' 23:59:59') : '');
            const effectiveOpenMs = openTimeMs > 0 ? openTimeMs : eventStartMs;
            const isRejected = act.approval_status === 'rejected';
            const isPending = act.approval_status === 'pending';
            const isOpenStatus = act.status === 'open';
            const isUpcomingOpen = !isRejected && !isPending && isOpenStatus && effectiveOpenMs > nowMs;
            const isActiveOpen = !isRejected && !isPending && isOpenStatus && effectiveOpenMs <= nowMs && (eventEndMs === 0 || eventEndMs >= nowMs);
            const isScheduledClosed = !isRejected && !isPending && !isOpenStatus && effectiveOpenMs > nowMs;
            return {
                openTimeMs,
                eventStartMs,
                eventEndMs,
                effectiveOpenMs,
                isRejected,
                isPending,
                isOpenStatus,
                isUpcomingOpen,
                isActiveOpen,
                isScheduledClosed
            };
        }

        function formatUpcomingCountdownBadge(effectiveOpenMs, nowMs) {
            const diffMs = effectiveOpenMs - nowMs;
            if (diffMs <= 0) return '';
            const totalMinutes = Math.max(1, Math.ceil(diffMs / 60000));
            const totalHours = Math.floor(diffMs / 3600000);
            const days = Math.floor(diffMs / 86400000);
            let label = '';
            if (totalMinutes < 60) {
                label = `ใกล้เปิดในอีก ${totalMinutes} นาที`;
            } else if (totalHours < 24) {
                label = `ใกล้เปิดในอีก ${totalHours} ชม.`;
            } else {
                label = `ใกล้เปิดในอีก ${days} วัน`;
            }
            return `
                <div class="flex items-center gap-1.5 text-amber-700 text-xs font-medium bg-amber-50 px-3 py-2 rounded-xl border border-amber-200">
                    <i class="ph-bold ph-hourglass-medium text-base"></i>
                    <span>${label}</span>
                </div>
            `;
        }

        function getLocalDateString(d = new Date()) {
            const y = d.getFullYear();
            const m = String(d.getMonth() + 1).padStart(2, '0');
            const day = String(d.getDate()).padStart(2, '0');
            return `${y}-${m}-${day}`;
        }

        function toggleMaxParticipants() {
            // Keep max participants container accessible for both open and closed status
            const container = document.getElementById('max-participants-container');
            if (container) {
                container.classList.remove('hidden');
            }
        }
        

        async function loadActivities() {
            const listContainer = document.getElementById('admin-activity-list');
            try {
                const fd = new FormData();
                fd.append('action', 'getActivities');
                fd.append('include_history', '1');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                if (result && result.server_ts) {
                    serverClockOffsetMs = (Number(result.server_ts) * 1000) - Date.now();
                }
                
                if (result.success && result.data && result.data.length > 0) {
                    allActivities = result.data;
                    updateStatusTabUI();
                    populateMonthFilterForActiveTab();
                    renderTable();
                } else {
                    allActivities = [];
                    updateStatusTabUI();
                    populateMonthFilterForActiveTab();
                    listContainer.innerHTML = `<div class="py-20 text-center bg-white rounded-3xl border border-slate-200"><i class="ph-duotone ph-calendar-x text-6xl text-slate-300 mb-4 block"></i><p class="text-slate-500 font-light text-lg">ไม่มีกิจกรรมในระบบ</p></div>`;
                    const summaryEl = document.getElementById('activeTabSummaryText');
                    if (summaryEl) summaryEl.textContent = 'ยังไม่มีกิจกรรมในระบบ';
                    document.getElementById('paginationControls').classList.add('hidden');
                }
            } catch(e) {
                listContainer.innerHTML = `<div class="py-20 text-center bg-white rounded-3xl border border-red-200"><i class="ph-duotone ph-warning-circle text-6xl text-red-300 mb-4 block"></i><p class="text-red-500 font-light text-lg">ไม่สามารถโหลดข้อมูลกิจกรรมได้ กรุณาลองใหม่อีกครั้ง</p></div>`;
                document.getElementById('paginationControls').classList.add('hidden');
            }
        }

        function sortActivitiesForAdmin(list, sortMode, tabContext) {
            const sorted = list.slice();
            const effectiveMode = (sortMode === 'calendar_auto')
                ? (tabContext === 'open' ? 'calendar_asc' : 'calendar_desc')
                : sortMode;

            sorted.sort((a, b) => {
                const idA = Number(a.id) || 0;
                const idB = Number(b.id) || 0;
                if (effectiveMode === 'id_desc') {
                    return idB - idA;
                }

                const dateA = getActivityCalendarDateKey(a);
                const dateB = getActivityCalendarDateKey(b);
                if (!dateA && !dateB) return idB - idA;
                if (!dateA) return 1;
                if (!dateB) return -1;

                if (dateA !== dateB) {
                    return effectiveMode === 'calendar_asc'
                        ? dateA.localeCompare(dateB)
                        : dateB.localeCompare(dateA);
                }

                // Same calendar day: sort by open_time (earliest first for open, latest first for closed)
                const openA = parseBangkokMs(a.open_time) || 0;
                const openB = parseBangkokMs(b.open_time) || 0;
                if (openA !== openB) {
                    return effectiveMode === 'calendar_asc' ? (openA - openB) : (openB - openA);
                }
                return effectiveMode === 'calendar_asc' ? (idA - idB) : (idB - idA);
            });
            return sorted;
        }

        function matchesActivitySearchTerm(act, searchTerm) {
            if (!searchTerm) return true;
            const title = String(act.title || '').toLowerCase();
            const id = String(act.id || '').toLowerCase();
            const location = String(act.location || '').toLowerCase();
            const desc = String(act.desc || '').toLowerCase();
            const remark = String(act.remark || '').toLowerCase();
            const reqBy = String(act.requested_by || '').toLowerCase();
            const reqName = String(act.requested_by_name || '').toLowerCase();
            const dateIso = getActivityCalendarDateKey(act).toLowerCase();
            const thaiDate = formatAdminDateRange(act.date || act.rawDate, act.formatted_end_date || act.end_date).toLowerCase();
            const ymLabel = dateIso ? getThaiMonthYearLabel(dateIso.slice(0, 7)).toLowerCase() : '';
            return title.includes(searchTerm) ||
                id.includes(searchTerm) ||
                location.includes(searchTerm) ||
                desc.includes(searchTerm) ||
                remark.includes(searchTerm) ||
                reqBy.includes(searchTerm) ||
                reqName.includes(searchTerm) ||
                dateIso.includes(searchTerm) ||
                thaiDate.includes(searchTerm) ||
                ymLabel.includes(searchTerm);
        }

        function getFilteredActivities(overrideTab = null, ignoreMonthFilter = false) {
            const targetTab = overrideTab || activeStatusTab;
            const searchInput = document.getElementById('searchInput');
            const monthFilter = document.getElementById('monthFilter');
            const categoryFilter = document.getElementById('categoryFilter');
            const sortFilter = document.getElementById('sortFilter');

            const searchTerm = searchInput ? searchInput.value.trim().toLowerCase() : '';
            const monthVal = (!ignoreMonthFilter && monthFilter) ? monthFilter.value : 'all';
            const cat = categoryFilter ? categoryFilter.value : 'all';
            const sortMode = sortFilter ? sortFilter.value : 'calendar_auto';

            const filtered = allActivities.filter(act => {
                if (getActivityStatusGroup(act) !== targetTab) return false;
                if (!matchesActivitySearchTerm(act, searchTerm)) return false;

                if (monthVal !== 'all') {
                    const key = getActivityCalendarDateKey(act);
                    const ym = key ? key.slice(0, 7) : '__nodate__';
                    if (ym !== monthVal) return false;
                }

                if (cat !== 'all' && getActivityCategory(act.title || '') !== cat) {
                    return false;
                }

                return true;
            });

            return sortActivitiesForAdmin(filtered, sortMode, targetTab);
        }

        function renderTable() {
            const listContainer = document.getElementById('admin-activity-list');
            const filteredActivities = getFilteredActivities();
            const searchInput = document.getElementById('searchInput');
            const monthFilter = document.getElementById('monthFilter');
            const categoryFilter = document.getElementById('categoryFilter');
            const sortFilter = document.getElementById('sortFilter');
            const summaryEl = document.getElementById('activeTabSummaryText');
            const resetBtn = document.getElementById('btnResetFilters');

            const hasActiveFilters = Boolean(
                (searchInput && searchInput.value.trim() !== '') ||
                (monthFilter && monthFilter.value !== 'all') ||
                (categoryFilter && categoryFilter.value !== 'all')
            );
            if (resetBtn) {
                resetBtn.classList.toggle('hidden', !hasActiveFilters);
            }

            const tabLabelMap = {
                open: 'กิจกรรมที่เปิด',
                closed: 'กิจกรรมที่ปิด',
                pending: 'รออนุมัติคำร้อง'
            };
            const currentTabLabel = tabLabelMap[activeStatusTab] || 'กิจกรรม';

            const totalItems = filteredActivities.length;
            const totalPages = Math.ceil(totalItems / itemsPerPage) || 1;
            if (currentPage > totalPages) currentPage = totalPages;

            const start = (currentPage - 1) * itemsPerPage;
            const end = Math.min(start + itemsPerPage, totalItems);
            const paginatedData = filteredActivities.slice(start, end);

            if (summaryEl) {
                summaryEl.textContent = totalItems > 0
                    ? `${currentTabLabel} • แสดง ${start + 1}–${end} จาก ${totalItems} กิจกรรม`
                    : `${currentTabLabel} • 0 กิจกรรม`;
            }

            const pagWrap = document.getElementById('paginationControls');
            if (totalItems > itemsPerPage) {
                document.getElementById('pageInfo').innerText = `หน้า ${currentPage} / ${totalPages} (${totalItems} กิจกรรม)`;
                document.getElementById('btn-prev').disabled = currentPage === 1;
                document.getElementById('btn-next').disabled = currentPage === totalPages;
                pagWrap.classList.remove('hidden');
            } else {
                pagWrap.classList.add('hidden');
            }

            if (paginatedData.length === 0) {
                // Cross-tab search hint so users never hit a dead end when searching open vs closed
                const otherTabs = ['open', 'closed', 'pending'].filter(t => t !== activeStatusTab);
                const otherHits = otherTabs
                    .map(t => ({ tab: t, label: tabLabelMap[t], count: getFilteredActivities(t, true).length }))
                    .filter(item => item.count > 0);
                const crossTabHintHtml = (hasActiveFilters && otherHits.length > 0)
                    ? `<div class="mt-4 flex flex-wrap items-center justify-center gap-2">
                        ${otherHits.map(h => `
                            <button type="button" onclick="switchActivityTab('${h.tab}')" class="px-4 py-2 rounded-xl bg-indigo-50 hover:bg-indigo-100 text-indigo-700 border border-indigo-200 text-sm font-medium transition-colors cursor-pointer inline-flex items-center gap-1.5">
                                <i class="ph-bold ph-arrow-right"></i>
                                <span>พบ ${h.count} รายการใน "${h.label}" — คลิกเพื่อดู</span>
                            </button>
                        `).join('')}
                       </div>`
                    : '';

                listContainer.innerHTML = `
                    <div class="py-20 px-6 text-center bg-white/85 backdrop-blur-md rounded-3xl border border-slate-200/70 shadow-sm flex flex-col items-center justify-center">
                        <i class="ph-duotone ${hasActiveFilters ? 'ph-magnifying-glass' : 'ph-calendar-blank'} text-6xl text-slate-300 mb-3"></i>
                        <p class="text-slate-700 font-medium text-lg">${hasActiveFilters ? `ไม่พบกิจกรรมที่ตรงกับการค้นหาใน "${currentTabLabel}"` : `ยังไม่มีรายการใน "${currentTabLabel}"`}</p>
                        ${hasActiveFilters ? '<p class="text-xs text-slate-400 mt-1">ลองเปลี่ยนคำค้นหา หรือกดล้างตัวกรอง</p>' : ''}
                        ${crossTabHintHtml}
                    </div>`;
                return;
            }

            const sortMode = sortFilter ? sortFilter.value : 'calendar_auto';
            const showMonthDividers = sortMode !== 'id_desc';
            const monthTotalMap = new Map();
            if (showMonthDividers) {
                filteredActivities.forEach(a => {
                    const dk = getActivityCalendarDateKey(a);
                    const ym = dk ? dk.slice(0, 7) : '__nodate__';
                    monthTotalMap.set(ym, (monthTotalMap.get(ym) || 0) + 1);
                });
            }

            let html = '<div class="act-cards-list">';
            const nowMs = getSyncedNowMs();
            let lastMonthGroup = null;

            paginatedData.forEach(act => {
                const dateKey = getActivityCalendarDateKey(act);
                const ymKey = dateKey ? dateKey.slice(0, 7) : '__nodate__';
                if (showMonthDividers && ymKey !== lastMonthGroup) {
                    lastMonthGroup = ymKey;
                    const monthTitle = ymKey === '__nodate__' ? 'ไม่ระบุวันที่ในปฏิทิน' : getThaiMonthYearLabel(ymKey);
                    const monthCount = monthTotalMap.get(ymKey) || 0;
                    html += `
                    <div class="act-month-divider">
                        <div class="flex items-center gap-2 text-indigo-800 font-semibold text-sm">
                            <i class="ph-fill ph-calendar-dots text-indigo-600 text-base"></i>
                            <span>${escapeHTML(monthTitle)}</span>
                        </div>
                        <span class="text-xs font-medium text-indigo-600 bg-white px-2.5 py-0.5 rounded-full border border-indigo-100">${monthCount} กิจกรรม</span>
                    </div>`;
                }

                const isOpen = act.status === 'open';
                const isPending = act.approval_status === 'pending';
                const isRejected = act.approval_status === 'rejected';
                const schedMeta = getActivityScheduleMeta(act, nowMs);
                const upcomingBadgeHtml = (schedMeta.isUpcomingOpen || schedMeta.isScheduledClosed)
                    ? formatUpcomingCountdownBadge(schedMeta.effectiveOpenMs, nowMs)
                    : '';
                const calBadge = getCalendarBadgeParts(dateKey);

                let sideBg = 'bg-slate-800';
                if (isPending) sideBg = 'bg-amber-600';
                else if (isRejected) sideBg = 'bg-rose-600';
                else if (isOpen) sideBg = 'bg-indigo-600';

                let borderColor = 'border-slate-200';
                if (isPending) borderColor = 'border-amber-200';
                if (isRejected) borderColor = 'border-rose-200';

                const safeTitleForJs = String(act.title || '').replace(/\\/g, '\\\\').replace(/'/g, "\\'").replace(/\r?\n/g, ' ');

                html += `
                <div class="bg-white rounded-2xl shadow-sm hover:shadow-lg hover:-translate-y-0.5 transition-all duration-300 overflow-hidden border ${borderColor} flex flex-col md:flex-row group relative">
                    <!-- Calendar Date & Status Side Bar -->
                    <div class="md:w-52 ${sideBg} relative p-4 sm:p-5 flex flex-col justify-between shrink-0">
                        <div class="act-card-side-inner">
                            <div class="flex items-center gap-2.5">
                                <div class="act-cal-tile text-white shrink-0">
                                    <div class="text-[10px] uppercase tracking-wider text-white/80 leading-none">${escapeHTML(calBadge.weekday || 'วันที่')}</div>
                                    <div class="text-2xl font-bold leading-tight mt-0.5 tabular-nums">${escapeHTML(calBadge.day)}</div>
                                    <div class="text-[11px] font-medium text-white/90 leading-none mt-0.5 whitespace-nowrap">${escapeHTML(calBadge.monthYear)}</div>
                                </div>
                                <div class="flex flex-col gap-1.5 min-w-0">
                                    <span class="bg-white/20 text-white text-xs font-medium px-2.5 py-1 rounded-full border border-white/30 shadow-sm w-fit">ID: ${act.id}</span>
                                    <span class="bg-white/20 text-white text-[10px] font-medium px-2.5 py-0.5 rounded-full border border-white/30 shadow-sm whitespace-nowrap w-fit">${getActivityCategory(act.title || '') === 'mandatory' ? 'บังคับ' : (getActivityCategory(act.title || '') === 'elective' ? 'ทางเลือก' : 'ทั่วไป')}</span>
                                </div>
                            </div>

                            <div class="act-card-side-footer shrink-0">
                                ${isRejected ? `
                                <span class="w-full justify-center px-3 py-2 rounded-xl text-xs font-medium flex items-center gap-1.5 bg-rose-900/60 border border-rose-300/30 text-white shadow-sm">
                                    <i class="ph-bold ph-x-circle"></i> ปฏิเสธแล้ว
                                </span>
                                ` : isPending ? `
                                <span class="w-full justify-center px-3 py-2 rounded-xl text-xs font-medium flex items-center gap-1.5 bg-amber-900/60 border border-amber-300/30 text-white shadow-sm">
                                    <i class="ph-bold ph-clock"></i> รอการอนุมัติ
                                </span>
                                ` : `
                                <button type="button" onclick="toggleStatus('${act.id}', '${act.status}')" class="w-full justify-center px-3 py-2 rounded-xl text-xs font-medium flex items-center gap-1.5 border shadow-sm transition-all cursor-pointer ${isOpen ? 'bg-emerald-500/40 border-emerald-300/50 text-white hover:bg-emerald-500/60' : 'bg-slate-900/50 border-slate-700 text-slate-200 hover:bg-slate-900/80'}" title="คลิกเพื่อสลับสถานะเปิด/ปิดรับสมัคร">
                                    <div class="w-2 h-2 rounded-full ${isOpen ? 'bg-emerald-400 animate-pulse' : 'bg-slate-400'}"></div>
                                    ${isOpen ? 'เปิดรับสมัคร' : 'ปิดรับสมัคร'}
                                </button>
                                `}
                            </div>
                        </div>
                        <div class="absolute -right-4 -bottom-4 opacity-10 pointer-events-none transform transition-transform group-hover:scale-110 duration-500">
                            <i class="ph-fill ${isPending ? 'ph-lightbulb' : isRejected ? 'ph-x-circle' : 'ph-ticket'} text-white" style="font-size:110px;"></i>
                        </div>
                    </div>

                    <!-- Content -->
                    <div class="p-5 sm:p-6 flex-1 flex flex-col xl:flex-row bg-white justify-between gap-5">
                        <div class="flex-1 flex flex-col min-w-0">
                            <h3 class="font-medium text-lg sm:text-xl text-slate-800 line-clamp-2 mb-2 group-hover:text-indigo-600 transition-colors leading-snug">${escapeHTML(act.title)}</h3>

                            ${act.requested_by ? `
                            <div class="mb-3 flex items-center gap-3 bg-slate-50/70 p-2.5 rounded-2xl border border-slate-100 max-w-fit">
                                <div class="w-8 h-8 rounded-full bg-gradient-to-tr from-indigo-500 to-purple-500 flex items-center justify-center text-white shadow-sm shrink-0">
                                    <i class="ph-bold ph-student text-base"></i>
                                </div>
                                <div class="flex flex-col justify-center">
                                    <span class="text-[10px] text-slate-400 font-light tracking-wide uppercase mb-0.5">ขอเปิดกิจกรรมโดย</span>
                                    <div class="flex items-center flex-wrap gap-1.5 text-xs leading-none">
                                        <span class="font-medium text-slate-800">${escapeHTML(act.requested_by_name || act.requested_by)}</span>
                                        <span class="text-indigo-600 font-mono bg-indigo-50 px-1.5 py-0.5 rounded-md border border-indigo-100/50">${escapeHTML(act.requested_by)}</span>
                                        <span class="text-slate-500 act-card-meta-loc" title="${escapeHTML(act.requested_by_major || 'ไม่ระบุสาขา')}">${escapeHTML(act.requested_by_major || 'ไม่ระบุสาขา')}</span>
                                    </div>
                                </div>
                            </div>
                            ` : ''}

                            <div class="flex flex-wrap items-center gap-2 mt-auto pt-2">
                                <div class="act-card-meta-pill is-date">
                                    <i class="ph-bold ph-calendar-blank text-blue-600 text-base shrink-0"></i>
                                    <span>${escapeHTML(formatAdminDateRange(act.date || act.rawDate, act.formatted_end_date || act.end_date))}</span>
                                </div>
                                <div class="act-card-meta-pill">
                                    <i class="ph-bold ph-map-pin text-orange-500 text-base shrink-0"></i>
                                    <span class="act-card-meta-loc" title="${escapeHTML(act.location || '-')}">${escapeHTML(act.location || '-')}</span>
                                </div>
                                <div class="act-card-meta-pill">
                                    <i class="ph-bold ph-clock text-purple-500 text-base shrink-0"></i>
                                    <span>${act.hours || 0} ชม.</span>
                                </div>
                                <div class="act-card-meta-pill">
                                    <i class="ph-bold ph-users text-indigo-500 text-base shrink-0"></i>
                                    <span>${Number(act.participant_count || 0)} คน</span>
                                </div>
                                <div class="act-card-meta-pill ${act.target_majors ? 'is-major' : ''}">
                                    <i class="ph-bold ph-graduation-cap text-base shrink-0 ${act.target_majors ? 'text-indigo-600' : 'text-slate-400'}"></i>
                                    <span class="act-card-meta-loc" title="${act.target_majors ? escapeHTML(act.target_majors) : 'ทุกสาขาวิชา'}">${act.target_majors ? 'เฉพาะสาขา: ' + escapeHTML(act.target_majors) : 'ทุกสาขาวิชา'}</span>
                                </div>
                                ${Number(act.allow_external) === 1 ? `
                                <div class="act-card-meta-pill is-external">
                                    <i class="ph-bold ph-globe-hemisphere-east text-base text-teal-600 shrink-0"></i>
                                    <span>เปิดรับคนนอก</span>
                                </div>
                                ` : ''}
                                ${Number(act.reg_enabled) === 1 ? `
                                <div class="act-card-meta-pill is-prereg">
                                    <i class="ph-bold ph-note-pencil text-base text-purple-600 shrink-0"></i>
                                    <span>ลงทะเบียนล่วงหน้า (${Number(act.registration_count || 0)} คน)</span>
                                </div>
                                ` : ''}
                                ${upcomingBadgeHtml}
                            </div>
                        </div>

                        <!-- Clear Labeled Actions -->
                        <div class="act-card-actions-col">
                            ${isPending ? `
                            <div class="flex items-center gap-2 w-full">
                                <button type="button" onclick="approveRequest('${act.id}')" class="flex-1 px-4 h-10 rounded-xl bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center justify-center hover:bg-emerald-600 hover:text-white transition-all shadow-sm font-medium text-sm gap-1.5 cursor-pointer">
                                    <i class="ph-bold ph-check-circle text-lg"></i> อนุมัติและให้คะแนน
                                </button>
                                <button type="button" onclick="rejectRequest('${act.id}')" class="flex-1 px-4 h-10 rounded-xl bg-red-50 text-red-600 border border-red-200 flex items-center justify-center hover:bg-red-500 hover:text-white transition-all shadow-sm font-medium text-sm gap-1.5 cursor-pointer">
                                    <i class="ph-bold ph-x-circle text-lg"></i> ปฏิเสธ
                                </button>
                            </div>
                            ` : isRejected ? `
                            <div class="w-full flex flex-col text-left justify-center h-full" style="max-width:16rem;">
                                <div class="bg-rose-50 border border-rose-100 rounded-xl p-3 w-full relative mb-2">
                                    <span class="text-xs font-medium text-rose-600 block mb-1"><i class="ph-bold ph-info"></i> เหตุผลที่ปฏิเสธ:</span>
                                    <p class="text-xs text-rose-500 leading-relaxed break-words">${act.reject_reason ? escapeHTML(act.reject_reason).replace(/\n/g, '<br>') : 'ไม่ระบุ'}</p>
                                </div>
                                <button type="button" onclick="deleteActivity('${act.id}')" class="act-action-btn is-delete w-full">
                                    <i class="ph-bold ph-trash text-base"></i><span>ลบรายการนี้</span>
                                </button>
                            </div>
                            ` : `
                            <div class="act-actions-grid">
                                <a href="view.php?id=${act.id}" class="act-action-btn is-view" title="ดูรายชื่อผู้เข้าร่วมและรายละเอียด">
                                    <i class="ph-bold ph-eye text-base"></i><span>รายชื่อ/ดู</span>
                                </a>
                                <button type="button" onclick="showQRCode('${act.id}', '${safeTitleForJs}')" class="act-action-btn is-qr" title="แสดง QR Code เช็กชื่อ">
                                    <i class="ph-bold ph-qr-code text-base"></i><span>QR เช็กชื่อ</span>
                                </button>
                                <button type="button" onclick="editActivity('${act.id}')" class="act-action-btn is-edit" title="แก้ไขข้อมูลกิจกรรม">
                                    <i class="ph-bold ph-pencil-simple text-base"></i><span>แก้ไข</span>
                                </button>
                                <a href="../reports/edit.php?id=${act.id}" class="act-action-btn is-report" title="รายงานผลโครงการ">
                                    <i class="ph-bold ph-file-text text-base"></i><span>รายงานผล</span>
                                </a>
                                <a href="export_spss.php?activity_id=${act.id}" class="act-action-btn is-spss" title="ส่งออกไฟล์ SPSS">
                                    <i class="ph-bold ph-file-csv text-base"></i><span>SPSS</span>
                                </a>
                                <button type="button" onclick="deleteActivity('${act.id}')" class="act-action-btn is-delete" title="ลบกิจกรรมนี้">
                                    <i class="ph-bold ph-trash text-base"></i><span>ลบ</span>
                                </button>
                            </div>
                            `}
                        </div>
                    </div>
                </div>
                `;
            });
            html += '</div>';
            listContainer.innerHTML = html;
        }

        function prevPage() { if (currentPage > 1) { currentPage--; renderTable(); } }
        function nextPage() { const totalPages = Math.ceil(getFilteredActivities().length / itemsPerPage) || 1; if (currentPage < totalPages) { currentPage++; renderTable(); } }

        function toggleActivityForm(id = null, data = null) {
            const container = document.getElementById('activityFormContainer');
            const panel = document.getElementById('activityFormPanel');
            
            if (!id && !container.classList.contains('hidden')) {
                questionsLoadSeq++;
                isQuestionsLoading = false;
                panel.classList.remove('translate-x-0');
                panel.classList.add('translate-x-full');
                clearTimeout(drawerCloseTimer);
                drawerCloseTimer = setTimeout(() => { container.classList.add('hidden'); }, 300);
                return;
            }
            
            clearTimeout(drawerCloseTimer);
            container.classList.remove('hidden');
            setTimeout(() => { 
                panel.classList.remove('translate-x-full');
                panel.classList.add('translate-x-0');
            }, 10);
            
            document.getElementById('act-id').value = id || '';
            document.getElementById('formContainerTitle').textContent = id ? 'แก้ไขกิจกรรม' : 'สร้างกิจกรรมใหม่ ';
            
            if(!id) {
                document.getElementById('activityForm').reset();
                document.getElementById('act-id').value = '';
                document.getElementById('act-status').value = 'open';
                document.getElementById('act-reg-enabled').value = '0';
                document.getElementById('act-allow-external').value = '0';
                document.getElementById('act-eval-enabled').value = '1';
                document.getElementById('act-hours').value = '3';
                document.getElementById('act-points').value = '0';
                document.getElementById('act-radius').value = '500';
                const todayDefault = getLocalDateString();
                const dateEl = document.getElementById('act-date');
                if(dateEl && dateEl._flatpickr) {
                    dateEl._flatpickr.setDate(todayDefault, true);
                } else if (dateEl) {
                    dateEl.value = todayDefault;
                }
                const endDateEl = document.getElementById('act-end-date');
                if (endDateEl) {
                    if (endDateEl._flatpickr) endDateEl._flatpickr.clear();
                    else endDateEl.value = '';
                }
                const clearEndBtn = document.getElementById('btn-clear-end-date');
                if (clearEndBtn) clearEndBtn.classList.add('hidden');
                const openTimeEl = document.getElementById('act-open-time');
                if (openTimeEl) {
                    if (openTimeEl._flatpickr) openTimeEl._flatpickr.clear();
                    else openTimeEl.value = '';
                }
                const closeTimeEl = document.getElementById('act-close-time');
                if (closeTimeEl) {
                    if (closeTimeEl._flatpickr) closeTimeEl._flatpickr.clear();
                    else closeTimeEl.value = '';
                }
                clearAllMajors();
                renderDefaultQuestions();
            } else if (data) {
                document.getElementById('act-title').value = data.title || '';
                document.getElementById('act-status').value = data.status || 'open';
                document.getElementById('act-max-participants').value = data.max_participants ?? '';
                document.getElementById('act-reg-enabled').value = (data.reg_enabled !== undefined && data.reg_enabled !== null) ? String(data.reg_enabled) : '0';
                const inferredAllowExt = (data.allow_external !== undefined && data.allow_external !== null)
                    ? String(Number(data.allow_external) === 1 ? 1 : 0)
                    : ((String(data.target_majors || '').includes('บุคคลภายนอก') || String(data.target_majors || '').includes('ต่างคณะ')) ? '1' : '0');
                document.getElementById('act-allow-external').value = inferredAllowExt;
                document.getElementById('act-eval-enabled').value = (data.eval_enabled !== undefined && data.eval_enabled !== null) ? String(data.eval_enabled) : '1';
                document.getElementById('act-hours').value = data.hours ?? 3;
                document.getElementById('act-points').value = data.points ?? 0;
                
                const startDateVal = data.rawDate || data.date || '';
                if(document.getElementById('act-date')._flatpickr) {
                    document.getElementById('act-date')._flatpickr.setDate(startDateVal);
                } else {
                    document.getElementById('act-date').value = startDateVal;
                }

                const endDateVal = data.rawEndDate || data.end_date || '';
                const clearEndBtn = document.getElementById('btn-clear-end-date');
                if (document.getElementById('act-end-date')) {
                    if (endDateVal && endDateVal !== '0000-00-00' && endDateVal !== startDateVal) {
                        if (document.getElementById('act-end-date')._flatpickr) {
                            document.getElementById('act-end-date')._flatpickr.setDate(endDateVal);
                        } else {
                            document.getElementById('act-end-date').value = endDateVal;
                        }
                        if (clearEndBtn) clearEndBtn.classList.remove('hidden');
                    } else {
                        if (document.getElementById('act-end-date')._flatpickr) {
                            document.getElementById('act-end-date')._flatpickr.clear();
                        } else {
                            document.getElementById('act-end-date').value = '';
                        }
                        if (clearEndBtn) clearEndBtn.classList.add('hidden');
                    }
                }
                
                document.getElementById('act-location').value = data.location || '';
                
                if(document.getElementById('act-open-time')._flatpickr) {
                    document.getElementById('act-open-time')._flatpickr.setDate(data.open_time || '');
                } else {
                    document.getElementById('act-open-time').value = data.open_time || '';
                }
                
                if(document.getElementById('act-close-time')._flatpickr) {
                    document.getElementById('act-close-time')._flatpickr.setDate(data.close_time || '');
                } else {
                    document.getElementById('act-close-time').value = data.close_time || '';
                }
                
                document.getElementById('act-conditions').value = data.conditions || '';
                setTargetMajorsInForm(data.target_majors || '');
                document.getElementById('act-remark').value = data.remark || '';
                document.getElementById('act-lat').value = data.lat ?? '';
                document.getElementById('act-lng').value = data.lng ?? '';
                document.getElementById('act-radius').value = data.radius ?? 500;
                
                // Fetch dynamic questions
                fetchActivityQuestions(id);
            }
        }
        
        let _adminGpsWatchId = null;
        let _adminGpsTimer = null;
        function getLocation() {
            if (!navigator.geolocation) {
                Swal.fire('แจ้งเตือน', 'เบราว์เซอร์ของคุณไม่รองรับ Geolocation', 'info');
                return;
            }
            const btn = document.querySelector('button[onclick="getLocation()"]');
            const originalText = btn ? btn.innerHTML : '';
            if (_adminGpsWatchId !== null) {
                try { navigator.geolocation.clearWatch(_adminGpsWatchId); } catch (e) {}
                _adminGpsWatchId = null;
            }
            if (_adminGpsTimer !== null) {
                clearTimeout(_adminGpsTimer);
                _adminGpsTimer = null;
            }
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังจับดาวเทียม GPS...';
            }

            let finished = false;
            let bestPos = null;
            let attempts = 0;

            const finalize = (pos, err) => {
                if (finished) return;
                finished = true;
                if (_adminGpsWatchId !== null) {
                    try { navigator.geolocation.clearWatch(_adminGpsWatchId); } catch (e) {}
                    _adminGpsWatchId = null;
                }
                if (_adminGpsTimer !== null) {
                    clearTimeout(_adminGpsTimer);
                    _adminGpsTimer = null;
                }
                if (btn) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
                if (pos && pos.coords) {
                    const lat = Number(pos.coords.latitude).toFixed(7);
                    const lng = Number(pos.coords.longitude).toFixed(7);
                    const acc = Math.round(Number(pos.coords.accuracy) || 0);
                    document.getElementById('act-lat').value = lat;
                    document.getElementById('act-lng').value = lng;
                    if (acc > 200) {
                        Swal.fire({
                            icon: 'warning',
                            title: 'ดึงพิกัดแล้ว แต่ความแม่นยำต่ำ',
                            html: `<div class="text-sm text-slate-600">พิกัด: <b>${lat}, ${lng}</b><br>ความคลาดเคลื่อน: <b class="text-amber-600">± ${acc.toLocaleString()} ม.</b><br><span class="text-xs text-slate-500">แนะนำคัดลอกพิกัดจาก Google Maps หรือใช้มือถือที่เปิด GPS แทน เพื่อให้จุดปักหมุดตรงสถานที่จริง</span></div>`,
                            confirmButtonText: 'รับทราบ'
                        });
                    } else {
                        Swal.fire({
                            toast: true,
                            position: 'top-end',
                            icon: 'success',
                            title: `ดึงพิกัดสำเร็จ (± ${acc} ม.)`,
                            showConfirmButton: false,
                            timer: 2600
                        });
                    }
                } else {
                    const msg = (err && err.code === 1)
                        ? 'เบราว์เซอร์ถูกปฏิเสธสิทธิ์เข้าถึงตำแหน่ง กรุณาอนุญาต Location แล้วลองใหม่'
                        : 'ไม่สามารถดึงพิกัดได้ กรุณาเปิด GPS/Location หรือคัดลอกพิกัดจาก Google Maps มาวาง';
                    Swal.fire('แจ้งเตือน', msg, 'info');
                }
            };

            _adminGpsTimer = setTimeout(() => {
                finalize(bestPos, { code: 3 });
            }, 12000);

            const geoOpts = { enableHighAccuracy: true, timeout: 12000, maximumAge: 0 };
            if (typeof navigator.geolocation.watchPosition === 'function') {
                _adminGpsWatchId = navigator.geolocation.watchPosition(
                    (position) => {
                        attempts += 1;
                        const acc = Number(position.coords.accuracy) || Infinity;
                        const bestAcc = bestPos ? (Number(bestPos.coords.accuracy) || Infinity) : Infinity;
                        if (!bestPos || acc < bestAcc) {
                            bestPos = position;
                        }
                        if (acc <= 30 || (acc <= 80 && attempts >= 2)) {
                            finalize(bestPos, null);
                        }
                    },
                    (error) => {
                        if (bestPos) {
                            finalize(bestPos, null);
                        } else {
                            finalize(null, error);
                        }
                    },
                    geoOpts
                );
            } else {
                navigator.geolocation.getCurrentPosition(
                    (position) => finalize(position, null),
                    (error) => finalize(null, error),
                    geoOpts
                );
            }
        }
        

        
        // --- Questionnaire Builder JS ---
        let evalTemplatesCache = [];
        let questionsLoadSeq = 0;
        let isQuestionsLoading = false;
        let questionsLoadFailed = false;
        let questionsDirtyByUser = false;

        function normalizeQuestionPair(cat, text) {
            const c = String(cat || '').replace(/\s+/g, ' ').trim();
            let t = String(text || '').replace(/\s+/g, ' ').trim();
            if (t.includes('กโกอ')) t = '2.1 เอกสาร';
            return `${c}||${t}`;
        }

        function getCurrentFormQuestions() {
            const qList = document.getElementById('questionsList');
            if (!qList) return [];
            const items = [];
            qList.querySelectorAll('.q-item').forEach(item => {
                const cat = (item.querySelector('.q-cat')?.value || '').trim();
                const txt = (item.querySelector('.q-text')?.value || '').trim();
                if (txt !== '') {
                    items.push({ category: cat || 'ทั่วไป', text: txt });
                }
            });
            return items;
        }

        function detectMatchingTemplateKey(questionsArr, templates) {
            if (!Array.isArray(questionsArr) || questionsArr.length === 0 || !Array.isArray(templates) || templates.length === 0) {
                return '';
            }
            const targetPairs = questionsArr.map(q => normalizeQuestionPair(q.category ?? q.cat, q.text ?? q.question_text));
            for (const tpl of templates) {
                if (!Array.isArray(tpl.questions) || tpl.questions.length !== targetPairs.length) continue;
                let allMatch = true;
                for (let i = 0; i < targetPairs.length; i++) {
                    const tplPair = normalizeQuestionPair(tpl.questions[i].cat ?? tpl.questions[i].category, tpl.questions[i].text ?? tpl.questions[i].question_text);
                    if (tplPair !== targetPairs[i]) {
                        allMatch = false;
                        break;
                    }
                }
                if (allMatch) {
                    return tpl.template_key || '';
                }
            }
            return '';
        }

        function updateEvalQuestionsMeta(explicitHint = '') {
            const currentQs = getCurrentFormQuestions();
            const countBadge = document.getElementById('evalQuestionsCountBadge');
            if (countBadge) {
                countBadge.textContent = `${currentQs.length} ข้อ`;
            }
            const matchedKey = detectMatchingTemplateKey(currentQs, evalTemplatesCache);
            const sel = document.getElementById('evalTemplateSelect');
            if (sel && !isQuestionsLoading) {
                sel.value = matchedKey || '';
            }
            const hintEl = document.getElementById('evalTemplateStatusHint');
            if (hintEl) {
                if (explicitHint) {
                    hintEl.innerHTML = explicitHint;
                } else if (currentQs.length === 0) {
                    hintEl.innerHTML = '<i class="ph-bold ph-warning text-amber-500"></i> <span>ยังไม่มีข้อคำถาม (เลือกแม่แบบด้านบนหรือกดเพิ่มคำถาม)</span>';
                } else if (matchedKey) {
                    const matchedTpl = evalTemplatesCache.find(t => t.template_key === matchedKey);
                    const tplName = matchedTpl ? escapeHTML(matchedTpl.template_name) : escapeHTML(matchedKey);
                    const dirtySuffix = questionsDirtyByUser ? ' <span class="text-amber-600 font-medium">• ยังไม่ได้บันทึก (กด "บันทึกข้อมูลกิจกรรม" ด้านล่าง)</span>' : '';
                    hintEl.innerHTML = `<i class="ph-fill ph-check-circle text-emerald-500"></i> <span>ตรงกับแม่แบบ: <strong class="font-medium text-slate-700">${tplName}</strong>${dirtySuffix}</span>`;
                } else {
                    const dirtySuffix = questionsDirtyByUser ? ' <span class="text-amber-600 font-medium">• มีการแก้ไข (กด "บันทึกข้อมูลกิจกรรม" เพื่อบันทึก)</span>' : '';
                    hintEl.innerHTML = `<i class="ph-bold ph-sliders-horizontal text-indigo-500"></i> <span>ชุดคำถามกำหนดเอง (${currentQs.length} ข้อ)${dirtySuffix}</span>`;
                }
            }
        }

        function populateEvalTemplateSelect(templates, selectedKey = '') {
            const sel = document.getElementById('evalTemplateSelect');
            if (!sel) return;
            if (Array.isArray(templates) && templates.length > 0) {
                evalTemplatesCache = templates;
            }
            let html = '<option value="">-- เลือกโหลดจากแม่แบบประเมิน --</option>';
            evalTemplatesCache.forEach(tpl => {
                const isSel = selectedKey && tpl.template_key === selectedKey ? 'selected' : '';
                const defaultBadge = Number(tpl.is_active) === 1 ? ' [ค่าเริ่มต้น]' : '';
                html += `<option value="${escapeHTML(tpl.template_key)}" ${isSel}>${escapeHTML(tpl.template_name)}${defaultBadge}</option>`;
            });
            sel.innerHTML = html;
            if (selectedKey) {
                sel.value = selectedKey;
            }
        }

        async function fetchFreshTemplates(templateKey = '') {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'getDefaultQuestions');
            if (templateKey) fd.append('template_key', templateKey);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            const res = await fetch(API_URL, { method: 'POST', body: fd, cache: 'no-store' });
            return await res.json();
        }

        async function applyEvaluationTemplate(templateKey) {
            if (!templateKey) return;
            // Cancel any in-flight activity questions load so it can NEVER overwrite the user's selected template
            const mySeq = ++questionsLoadSeq;
            isQuestionsLoading = false;
            questionsLoadFailed = false;
            questionsDirtyByUser = true;

            const sel = document.getElementById('evalTemplateSelect');
            if (sel) sel.disabled = true;

            try {
                // Fetch fresh template definition from server so edits made in evaluation_settings are always reflected
                const fresh = await fetchFreshTemplates(templateKey);
                if (mySeq !== questionsLoadSeq) return;
                if (fresh && fresh.templates) {
                    populateEvalTemplateSelect(fresh.templates, templateKey);
                }
                const targetQuestions = (fresh && fresh.success && Array.isArray(fresh.data) && fresh.data.length > 0)
                    ? fresh.data
                    : (evalTemplatesCache.find(t => t.template_key === templateKey)?.questions || []);

                const list = document.getElementById('questionsList');
                list.innerHTML = '';
                if (targetQuestions.length > 0) {
                    targetQuestions.forEach(q => addQuestion(q.cat ?? q.category ?? '', q.text ?? q.question_text ?? '', false));
                } else {
                    addQuestion('คำถามใหม่', '', false);
                }
                updateEvalQuestionsMeta();
                const tplObj = evalTemplatesCache.find(t => t.template_key === templateKey);
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        toast: true,
                        position: 'top-end',
                        icon: 'info',
                        title: `โหลด "${tplObj ? tplObj.template_name : templateKey}" (${targetQuestions.length} ข้อ) แล้ว — กรุณากดบันทึก`,
                        showConfirmButton: false,
                        timer: 2400
                    });
                }
            } catch (err) {
                if (mySeq !== questionsLoadSeq) return;
                const found = evalTemplatesCache.find(t => t.template_key === templateKey);
                if (found && Array.isArray(found.questions) && found.questions.length > 0) {
                    const list = document.getElementById('questionsList');
                    list.innerHTML = '';
                    found.questions.forEach(q => addQuestion(q.cat ?? q.category ?? '', q.text ?? q.question_text ?? '', false));
                    updateEvalQuestionsMeta();
                } else {
                    Swal.fire('โหลดแม่แบบไม่สำเร็จ', 'ไม่สามารถดึงข้อมูลแม่แบบประเมินได้ กรุณาลองใหม่อีกครั้ง', 'error');
                }
            } finally {
                if (sel && mySeq === questionsLoadSeq) sel.disabled = false;
            }
        }

        async function renderDefaultQuestions(templateKey = '') {
            const mySeq = ++questionsLoadSeq;
            isQuestionsLoading = true;
            questionsLoadFailed = false;
            questionsDirtyByUser = false;

            const sel = document.getElementById('evalTemplateSelect');
            if (sel) sel.disabled = true;
            const list = document.getElementById('questionsList');
            list.innerHTML = '<div class="text-slate-500 text-sm text-center py-4"><i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังโหลดข้อมูลแม่แบบ...</div>';
            
            try {
                const result = await fetchFreshTemplates(templateKey);
                if (mySeq !== questionsLoadSeq) return;
                
                if (result.templates) {
                    populateEvalTemplateSelect(result.templates, result.selected_template_key || templateKey);
                }

                list.innerHTML = '';
                if (result.success && Array.isArray(result.data) && result.data.length > 0) {
                    result.data.forEach(q => addQuestion(q.cat ?? q.category ?? '', q.text ?? q.question_text ?? '', false));
                } else {
                    addQuestion('คำถามใหม่', '', false);
                }
                isQuestionsLoading = false;
                updateEvalQuestionsMeta();
            } catch (e) {
                if (mySeq !== questionsLoadSeq) return;
                isQuestionsLoading = false;
                list.innerHTML = '';
                addQuestion('คำถามใหม่', '', false);
                updateEvalQuestionsMeta();
            } finally {
                if (sel && mySeq === questionsLoadSeq) sel.disabled = false;
            }
        }

        function addQuestion(cat = '', text = '', markDirty = true) {
            const list = document.getElementById('questionsList');
            const div = document.createElement('div');
            div.className = 'q-item flex gap-2 items-start bg-white p-3 rounded-xl border border-blue-100 shadow-sm';
            div.innerHTML = `
                <div class="flex-1 space-y-2">
                    <input type="text" class="q-cat w-full px-3 py-2 rounded-lg border border-slate-200 text-sm focus:border-blue-500 outline-none" placeholder="หมวดหมู่ (เช่น กระบวนการ, ความพึงพอใจ)">
                    <input type="text" class="q-text w-full px-3 py-2 rounded-lg border border-slate-200 text-sm font-light focus:border-blue-500 outline-none" placeholder="ข้อคำถาม (เช่น 1.1 การประชาสัมพันธ์โครงการ ฯ)">
                </div>
                <button type="button" class="q-remove-btn w-10 h-10 shrink-0 bg-red-50 text-red-500 hover:bg-red-100 rounded-lg flex items-center justify-center transition-colors">
                    <i class="ph-bold ph-trash"></i>
                </button>
            `;
            const catInput = div.querySelector('.q-cat');
            const txtInput = div.querySelector('.q-text');
            const rmBtn = div.querySelector('.q-remove-btn');
            catInput.value = cat ?? '';
            txtInput.value = text ?? '';
            const onFieldEdit = () => {
                questionsDirtyByUser = true;
                updateEvalQuestionsMeta();
            };
            catInput.addEventListener('input', onFieldEdit);
            txtInput.addEventListener('input', onFieldEdit);
            rmBtn.addEventListener('click', () => {
                div.remove();
                questionsDirtyByUser = true;
                updateEvalQuestionsMeta();
            });
            list.appendChild(div);
            if (markDirty) {
                questionsDirtyByUser = true;
                updateEvalQuestionsMeta();
            }
        }

        async function fetchActivityQuestions(activityId) {
            const mySeq = ++questionsLoadSeq;
            isQuestionsLoading = true;
            questionsLoadFailed = false;
            questionsDirtyByUser = false;

            const sel = document.getElementById('evalTemplateSelect');
            if (sel) sel.disabled = true;

            const list = document.getElementById('questionsList');
            list.innerHTML = '<div class="text-slate-500 text-sm text-center py-4"><i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังโหลดแบบประเมิน...</div>';
            updateEvalQuestionsMeta('<i class="ph-bold ph-spinner-gap animate-spin text-blue-500"></i> <span>กำลังโหลดข้อคำถามที่บันทึกไว้...</span>');

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'getActivityQuestions');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('activity_id', activityId);

            try {
                // Load fresh templates + activity's saved questions in parallel so dropdown is ready and accurate without race overwrite
                const [tplRes, qRes] = await Promise.all([
                    fetchFreshTemplates('').catch(() => null),
                    fetch(API_URL, { method: 'POST', body: fd, cache: 'no-store' }).then(r => r.json())
                ]);

                if (mySeq !== questionsLoadSeq) return;

                if (tplRes && tplRes.templates) {
                    populateEvalTemplateSelect(tplRes.templates, '');
                } else if (evalTemplatesCache.length > 0) {
                    populateEvalTemplateSelect(evalTemplatesCache, '');
                }

                list.innerHTML = '';
                if (qRes && qRes.success && Array.isArray(qRes.data) && qRes.data.length > 0) {
                    qRes.data.forEach(q => {
                        let text = q.question_text || '';
                        if (text.includes('กโกอ')) text = '2.1 เอกสาร';
                        addQuestion(q.category, text, false);
                    });
                    isQuestionsLoading = false;
                    updateEvalQuestionsMeta();
                } else if (qRes && qRes.success && Array.isArray(qRes.data) && qRes.data.length === 0) {
                    isQuestionsLoading = false;
                    await renderDefaultQuestions();
                } else {
                    isQuestionsLoading = false;
                    questionsLoadFailed = true;
                    list.innerHTML = `<div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center justify-between gap-2">
                        <span>โหลดข้อคำถามไม่สำเร็จ กรุณาลองโหลดใหม่เพื่อป้องกันการทับข้อมูลเดิม</span>
                        <button type="button" onclick="fetchActivityQuestions(${Number(activityId)})" class="px-3 py-1 bg-rose-600 text-white rounded-lg hover:bg-rose-700 shrink-0">โหลดใหม่</button>
                    </div>`;
                    updateEvalQuestionsMeta('<i class="ph-bold ph-warning-circle text-rose-500"></i> <span class="text-rose-600">โหลดข้อคำถามไม่สำเร็จ</span>');
                }
            } catch (e) {
                if (mySeq !== questionsLoadSeq) return;
                isQuestionsLoading = false;
                questionsLoadFailed = true;
                list.innerHTML = `<div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-700 text-xs flex items-center justify-between gap-2">
                    <span>เชื่อมต่อโหลดข้อคำถามไม่สำเร็จ กรุณาลองใหม่</span>
                    <button type="button" onclick="fetchActivityQuestions(${Number(activityId)})" class="px-3 py-1 bg-rose-600 text-white rounded-lg hover:bg-rose-700 shrink-0">โหลดใหม่</button>
                </div>`;
                updateEvalQuestionsMeta('<i class="ph-bold ph-warning-circle text-rose-500"></i> <span class="text-rose-600">โหลดข้อคำถามไม่สำเร็จ</span>');
            } finally {
                if (sel && mySeq === questionsLoadSeq) sel.disabled = false;
            }
        }
        
        async function editActivity(id) {
            const data = allActivities.find(a => a.id == id);
            toggleActivityForm(id, data);
        }

        
        async function rejectRequest(id) {
            const act = allActivities.find(a => a.id == id);
            if (!act) return;

            const { value: reason } = await Swal.fire({
                title: 'ปฏิเสธคำร้องขอเปิดกิจกรรม',
                input: 'textarea',
                inputLabel: 'ระบุเหตุผลที่ปฏิเสธ (นักศึกษาจะเห็นเหตุผลนี้)',
                inputPlaceholder: 'เช่น ข้อมูลไม่ครบถ้วน, ไม่อนุมัติให้จัดกิจกรรม...',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonText: 'ยกเลิก',
                confirmButtonText: 'ยืนยันการปฏิเสธ',
                inputValidator: (value) => {
                    if (!value || value.trim() === '') {
                        return 'กรุณาระบุเหตุผลที่ปฏิเสธ';
                    }
                }
            });

            if (reason) {
                try {
                    const fd = new FormData();
                    fd.append('action', 'rejectActivityRequest');
                    fd.append('id', id);
                    fd.append('reason', reason);
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if(csrfMeta) fd.append('csrf_token', csrfMeta.content);

                    const response = await fetch(API_URL, { method: 'POST', body: fd });
                    const rawText = await response.text();
                    let res;
                    try {
                        res = JSON.parse(rawText);
                    } catch(e) {
                        console.error("RAW RESPONSE:", rawText);
                        Swal.fire({ icon: 'error', title: 'เซิร์ฟเวอร์ตอบกลับผิดพลาด', text: rawText.substring(0, 100) });
                        return;
                    }

                    if (res.success) {
                        Swal.fire({ icon: 'success', title: 'สำเร็จ', text: 'ปฏิเสธคำร้องเรียบร้อยแล้ว' });
                        loadActivities();
                    } else {
                        Swal.fire({ icon: 'error', title: 'ผิดพลาด', text: res.message || 'ไม่สามารถปฏิเสธคำร้องได้' });
                    }
                } catch (e) {
                    Swal.fire({ icon: 'error', title: 'ข้อผิดพลาด', text: e.message || 'Unknown Error' });
                }
            }
        }

        async function approveRequest(id) {
            const act = allActivities.find(a => a.id == id);
            if (!act) return;

            const { value: formValues } = await Swal.fire({
                title: 'อนุมัติกิจกรรมและให้คะแนน',
                html: `
                    <div class="text-left mb-4 bg-slate-50 p-4 rounded-xl border border-slate-200">
                        <div class="font-light text-slate-800 text-base mb-2 pb-2 border-b border-slate-200">${escapeHTML(act.title)}</div>
                        <div class="space-y-1 text-sm text-slate-600">
                            <div><span class="font-light text-slate-700">ชื่อ-สกุล:</span> ${escapeHTML(act.requested_by_name || 'ไม่ระบุ')}</div>
                            <div><span class="font-light text-slate-700">สาขาวิชา:</span> ${escapeHTML(act.requested_by_major || 'ไม่ระบุ')}</div>
                            <div><span class="font-light text-slate-700">รหัสนักศึกษา:</span> <span class="font-mono text-blue-600 font-light">${escapeHTML(act.requested_by || 'ไม่ระบุ')}</span></div>
                        </div>
                    </div>
                    <label class="block text-left text-sm font-light text-slate-700 mb-1">ให้คะแนน:</label>
                    <input id="swal-input1" type="number" class="w-full border border-slate-300 rounded-xl px-4 py-2 mb-4" value="10">
                    <label class="block text-left text-sm font-light text-slate-700 mb-1">จำนวนชั่วโมง:</label>
                    <input id="swal-input2" type="number" class="w-full border border-slate-300 rounded-xl px-4 py-2" value="3">
                `,
                focusConfirm: false,
                showCancelButton: true,
                confirmButtonText: 'อนุมัติและบันทึกคะแนน',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#10b981',
                preConfirm: () => {
                    return [
                        document.getElementById('swal-input1').value,
                        document.getElementById('swal-input2').value
                    ]
                }
            });

            if (formValues) {
                const points = formValues[0];
                const hours = formValues[1];
                
                try {
                    const fd = new FormData();
                    fd.append('action', 'approveActivityRequest');
                    fd.append('id', id);
                    fd.append('points', points);
                    fd.append('hours', hours);
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                    
                    Swal.fire({title: 'กำลังบันทึก...', allowOutsideClick: false});
                    Swal.showLoading();
                    
                    const res = await fetch(API_URL, { method: 'POST', body: fd });
                    const result = await res.json();
                                        if (result.success) {
                          showPushNotification('อนุมัติกิจกรรมสำเร็จ', 'กิจกรรมถูกอนุมัติเรียบร้อยแล้ว');
                          loadActivities();
                      } else {
                        throw new Error(result.message || 'เกิดข้อผิดพลาด');
                    }
                } catch (e) {
                    Swal.fire('ข้อผิดพลาด', e.message, 'error');
                }
            }
        }

        function normalizeDateInput(val) {
            const s = String(val || '').trim();
            if (/^\d{4}-\d{2}-\d{2}$/.test(s)) return s;
            const dmy = s.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
            if (dmy) {
                let y = parseInt(dmy[3], 10);
                if (y > 2400) y -= 543;
                return `${y}-${dmy[2].padStart(2, '0')}-${dmy[1].padStart(2, '0')}`;
            }
            return s;
        }

        async function saveActivity(e) {
            e.preventDefault();
            const titleEl = document.getElementById('act-title');
            const locationEl = document.getElementById('act-location');
            const maxPartEl = document.getElementById('act-max-participants');
            const pointsEl = document.getElementById('act-points');
            const dateEl = document.getElementById('act-date');
            const saveBtn = document.getElementById('btn-save-activity');

            const titleVal = (titleEl?.value || '').trim();
            const locationVal = (locationEl?.value || '').trim();
            if (!titleVal) {
                await Swal.fire({ icon: 'warning', title: 'กรุณาระบุชื่อกิจกรรม', confirmButtonText: 'ตกลง' });
                titleEl?.focus();
                return;
            }
            if (!locationVal) {
                await Swal.fire({ icon: 'warning', title: 'กรุณาระบุสถานที่จัดกิจกรรม', confirmButtonText: 'ตกลง' });
                locationEl?.focus();
                return;
            }

            const maxPartRaw = (maxPartEl?.value || '').trim();
            if (maxPartRaw !== '' && (!Number.isFinite(Number(maxPartRaw)) || Number(maxPartRaw) < 1)) {
                await Swal.fire({ icon: 'warning', title: 'จำนวนที่รับสมัครต้องเป็น 1 คนขึ้นไป หรือเว้นว่างหากไม่จำกัด', confirmButtonText: 'ตกลง' });
                maxPartEl?.focus();
                return;
            }

            const pointsRaw = (pointsEl?.value || '').trim();
            const pointsVal = pointsRaw === '' ? '0' : pointsRaw;
            if (!Number.isFinite(Number(pointsVal)) || Number(pointsVal) < 0) {
                await Swal.fire({ icon: 'warning', title: 'ชั่วโมงสะสม / คะแนน ต้องไม่น้อยกว่า 0', confirmButtonText: 'ตกลง' });
                pointsEl?.focus();
                return;
            }

            let rawDateVal = (dateEl?.value || '').trim();
            if (!rawDateVal && dateEl?._flatpickr?.selectedDates?.length) {
                rawDateVal = getLocalDateString(dateEl._flatpickr.selectedDates[0]);
            }
            rawDateVal = normalizeDateInput(rawDateVal) || getLocalDateString();

            const endDateInput = document.getElementById('act-end-date');
            let endDateVal = (endDateInput?.value || '').trim();
            if (!endDateVal && endDateInput?._flatpickr?.selectedDates?.length) {
                endDateVal = getLocalDateString(endDateInput._flatpickr.selectedDates[0]);
            }
            endDateVal = normalizeDateInput(endDateVal);

            const isEditing = Boolean(document.getElementById('act-id').value);
            const fd = new FormData();
            fd.append('action', 'editActivity');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta && csrfMeta.content) fd.append('csrf_token', csrfMeta.content);
            fd.append('id', document.getElementById('act-id').value);
            fd.append('title', titleVal);
            fd.append('status', document.getElementById('act-status').value);
            fd.append('max_participants', maxPartRaw);
            fd.append('reg_enabled', document.getElementById('act-reg-enabled').value);
            fd.append('allow_external', document.getElementById('act-allow-external').value);
            fd.append('eval_enabled', document.getElementById('act-eval-enabled').value);
            fd.append('date', rawDateVal);
            fd.append('end_date', endDateVal);
            fd.append('location', locationVal);
            fd.append('hours', document.getElementById('act-hours').value || '3');
            fd.append('points', pointsVal);
            fd.append('open_time', document.getElementById('act-open-time').value);
            fd.append('close_time', document.getElementById('act-close-time').value);
            fd.append('conditions', document.getElementById('act-conditions').value);
            fd.append('target_majors', document.getElementById('act-target-majors').value);
            fd.append('remark', document.getElementById('act-remark').value);
            fd.append('lat', document.getElementById('act-lat').value);
            fd.append('lng', document.getElementById('act-lng').value);
            fd.append('radius', document.getElementById('act-radius').value || 500);

            if (isQuestionsLoading) {
                await Swal.fire({
                    icon: 'info',
                    title: 'กำลังโหลดข้อคำถามแบบประเมิน',
                    text: 'กรุณารอให้ข้อคำถามโหลดเสร็จก่อนกดบันทึก เพื่อป้องกันข้อมูลแบบประเมินสูญหาย',
                    confirmButtonText: 'ตกลง'
                });
                return;
            }

            // Gather non-empty Questions (only send questions payload if loaded cleanly or edited by user)
            const questions = getCurrentFormQuestions();
            if (!questionsLoadFailed || questionsDirtyByUser) {
                if (questions.length > 0) {
                    fd.append('questions', JSON.stringify(questions));
                }
            }

            const origBtnHtml = saveBtn ? saveBtn.innerHTML : '';
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังบันทึกข้อมูล...';
            }

            const submitOnce = async (formData) => {
                const res = await fetch(API_URL, {
                    method: 'POST',
                    body: formData,
                    headers: csrfMeta?.content ? { 'X-CSRF-TOKEN': csrfMeta.content } : {}
                });
                const text = await res.text();
                let parsed = null;
                try {
                    parsed = JSON.parse(text);
                } catch (parseErr) {
                    throw new Error(`เซิร์ฟเวอร์ตอบกลับไม่ถูกต้อง (HTTP ${res.status})`);
                }
                return { res, result: parsed };
            };

            try {
                let { res, result } = await submitOnce(fd);
                if (res.status === 403 && result?.csrf_error && result?.csrf_token) {
                    if (csrfMeta) csrfMeta.content = result.csrf_token;
                    fd.set('csrf_token', result.csrf_token);
                    ({ res, result } = await submitOnce(fd));
                }

                if (result && result.success) {
                    questionsDirtyByUser = false;
                    const qSavedNote = (typeof result.question_count === 'number') ? ` • แบบประเมิน ${result.question_count} ข้อ` : '';
                    toggleActivityForm();
                    loadActivities();
                    showPushNotification(
                        isEditing ? 'แก้ไขกิจกรรมสำเร็จ' : 'สร้างกิจกรรมสำเร็จ',
                        isEditing ? `อัปเดตข้อมูล "${escapeHTML(titleVal)}"${qSavedNote} เรียบร้อยแล้ว` : `เพิ่มกิจกรรม "${escapeHTML(titleVal)}"${qSavedNote} เรียบร้อยแล้ว`
                    );
                } else {
                    await Swal.fire({
                        icon: 'error',
                        title: 'บันทึกไม่สำเร็จ',
                        text: (result && result.message) ? result.message : 'ไม่สามารถบันทึกข้อมูลกิจกรรมได้',
                        confirmButtonText: 'ตกลง'
                    });
                }
            } catch (err) {
                await Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                    text: err.message || 'Unknown error',
                    confirmButtonText: 'ตกลง'
                });
            } finally {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = origBtnHtml;
                }
            }
        }
        
        async function toggleStatus(id, currentStatus) {
            const nextStatus = currentStatus === 'open' ? 'closed' : 'open';
            const fd = new FormData();
            fd.append('action', 'toggleActivity');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('id', id);
            fd.append('status', nextStatus);
            await fetch(API_URL, { method: 'POST', body: fd });
            await loadActivities();
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: nextStatus === 'open'
                    ? 'เปิดรับสมัครแล้ว — ย้ายไปแท็บ "กิจกรรมที่เปิด"'
                    : 'ปิดรับสมัครแล้ว — ย้ายไปแท็บ "กิจกรรมที่ปิด"',
                showConfirmButton: false,
                timer: 2200
            });
        }

        async function deleteActivity(id) {
            const res = await Swal.fire({
            title: 'ยืนยัน',
            text: 'ยืนยันการลบกิจกรรมนี้?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก'
        });
        if(!res.isConfirmed) return;
            const fd = new FormData();
            fd.append('action', 'deleteActivity');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('id', id);
            await fetch(API_URL, { method: 'POST', body: fd });
            loadActivities();
        }

        async function deleteAllActivities() {
            const res = await Swal.fire({
            title: 'ยืนยัน',
            text: 'เพิ่มข้อมูลเลือกไป คุณแน่ใจหรือไม่ที่จะ "ลบกิจกรรมทั้งหมด" ?\n\nการกระทำนี้จะไม่สามารถกู้คืนข้อมูลกลับมาได้อีก',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: 'ตกลง',
            cancelButtonText: 'ยกเลิก'
        });
        if(!res.isConfirmed) return;
            
            const btn = document.querySelector('button[onclick="deleteAllActivities()"]');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังลบ...';
            btn.disabled = true;

            const fd = new FormData();
            fd.append('action', 'deleteAllActivities');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            
            try {
                await fetch(API_URL, { method: 'POST', body: fd });
                loadActivities();
            } catch(e) {
                Swal.fire('แจ้งเตือน', 'เกิดข้อผิดพลาดในการลบข้อมูล', 'info');
            }
            
            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }

        async function processAttendanceCSV() {
            const fileInput = document.getElementById('csvFile');
            const file = fileInput.files[0];
            const btn = document.getElementById('btn-process-csv');

            if(!file) {
                Swal.fire('แจ้งเตือน', 'กรุณาเลือกไฟล์ CSV หรือ Excel', 'info');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin"></i> รอสักครู่ ...';

            const fd = new FormData();
            fd.append('action', 'uploadAttendanceCSV');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('csvFile', file);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                
                if(result.success) {
                    alert(result.message);
                    fileInput.value = '';
                    loadActivities();
                } else {
                    alert(result.message || 'ข้อมูล');
                }
            } catch(e) {
                Swal.fire('แจ้งเตือน', 'ข้อผิดพลาดการเชื่อมต่อ', 'info');
            }
            
            btn.disabled = false;
            btn.innerHTML = 'นำเข้าไฟล์';
        }

        // Initialize Flatpickr Datepickers
        document.addEventListener('DOMContentLoaded', () => {
            if (typeof flatpickr === 'function') {
                const fpLocale = (flatpickr.l10ns && flatpickr.l10ns.th) ? 'th' : 'default';
                flatpickr("#act-date", {
                    locale: fpLocale,
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "d/m/Y",
                    onChange: function(selectedDates, dateStr) {
                        const endPicker = document.getElementById('act-end-date')?._flatpickr;
                        if (endPicker) {
                            endPicker.set('minDate', dateStr);
                        }
                    }
                });
                flatpickr("#act-end-date", {
                    locale: fpLocale,
                    dateFormat: "Y-m-d",
                    altInput: true,
                    altFormat: "d/m/Y",
                    onChange: function(selectedDates, dateStr) {
                        const clearBtn = document.getElementById('btn-clear-end-date');
                        if (clearBtn) {
                            if (dateStr) clearBtn.classList.remove('hidden');
                            else clearBtn.classList.add('hidden');
                        }
                    }
                });
                flatpickr("#act-open-time", {
                    locale: fpLocale,
                    enableTime: true,
                    dateFormat: "Y-m-d H:i",
                    altInput: true,
                    altFormat: "d/m/Y H:i",
                    time_24hr: true
                });
                flatpickr("#act-close-time", {
                    locale: fpLocale,
                    enableTime: true,
                    dateFormat: "Y-m-d H:i",
                    altInput: true,
                    altFormat: "d/m/Y H:i",
                    time_24hr: true
                });
            }
            
            loadActivities();
        });

        let qrCodeInstance = null;
        function showQRCode(activityId, title) {
            document.getElementById('qrModalTitle').innerText = title;
            document.getElementById('qrModal').classList.remove('hidden');
            
            const qrContainer = document.getElementById('qrcode');
            qrContainer.innerHTML = ''; // clear previous
            
            // Build the URL to checkin.php
            const checkinUrl = <?= json_encode(app_absolute_url('checkin.php')) ?> + '?id=' + activityId;
            document.getElementById('qrLinkUrl').innerText = checkinUrl;
            document.getElementById('qrLinkUrl').href = checkinUrl;
            const castQrBtn = document.getElementById('qrCastBtn');
            if (castQrBtn) {
                castQrBtn.href = '../cast/?slide=live_board&activity_id=' + encodeURIComponent(activityId);
            }
            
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

        function showPushNotification(title, message) {
            const notif = document.createElement('div');
            const now = new Date();
            const timeString = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }) + ' น.';
            const dateString = now.toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: '2-digit' });

            notif.className = 'fixed top-0 left-0 right-0 z-[9999] flex justify-center pointer-events-none px-4 transition-all duration-500 transform -translate-y-full opacity-0';
            notif.innerHTML = `
                <div class="mt-4 sm:mt-6 max-w-md w-full bg-slate-900/95 dark:bg-slate-800/95 backdrop-blur-xl shadow-2xl rounded-[20px] p-4 flex items-start gap-4 pointer-events-auto border border-slate-700/50">
                    <div class="flex-shrink-0 w-12 h-12 bg-emerald-500 rounded-full flex items-center justify-center shadow-lg shadow-emerald-500/30">
                        <i class="ph-bold ph-check text-2xl text-white"></i>
                    </div>
                    <div class="flex-1 pt-0.5">
                        <div class="flex justify-between items-start mb-1 gap-2">
                            <h4 class="font-light text-white text-[15px] leading-tight">${title}</h4>
                            <span class="text-[11px] font-light text-slate-400 mt-0.5 shrink-0">${timeString}</span>
                        </div>
                        <p class="text-[13px] text-slate-300 leading-snug line-clamp-2">${message}</p>
                        <div class="mt-2 text-[11px] text-slate-400 font-light tracking-wide">วันที่ ${dateString} ${timeString}</div>
                    </div>
                </div>
            `;
            
            document.body.appendChild(notif);
            
            setTimeout(() => {
                notif.classList.remove('-translate-y-full', 'opacity-0');
                notif.classList.add('translate-y-0', 'opacity-100');
            }, 50);
            
            setTimeout(() => {
                notif.classList.remove('translate-y-0', 'opacity-100');
                notif.classList.add('-translate-y-full', 'opacity-0');
                setTimeout(() => notif.remove(), 500);
            }, 5000);
        }

    
        // --- Target Majors Functions ---
        function setTargetMajorsInForm(majorsStr) {
            const hiddenInput = document.getElementById('act-target-majors');
            if (!hiddenInput) return;
            hiddenInput.value = majorsStr || '';
            
            let selectedMajors = [];
            if (majorsStr) {
                if (typeof majorsStr === 'string' && majorsStr.startsWith('[') && majorsStr.endsWith(']')) {
                    try { selectedMajors = JSON.parse(majorsStr); } catch(e) { selectedMajors = majorsStr.split(','); }
                } else if (typeof majorsStr === 'string') {
                    selectedMajors = majorsStr.split(',').map(s => s.trim());
                } else if (Array.isArray(majorsStr)) {
                    selectedMajors = majorsStr;
                }
            }
            
            document.querySelectorAll('.act-major-cb').forEach(cb => {
                cb.checked = selectedMajors.includes(cb.value);
                updateMajorCardStyle(cb);
            });
        }

        function syncTargetMajorsInput() {
            const checked = [];
            let externalChecked = false;
            document.querySelectorAll('.act-major-cb').forEach(cb => {
                if (cb.checked) {
                    checked.push(cb.value);
                    if (cb.value === 'ต่างคณะ/บุคคลภายนอก') externalChecked = true;
                }
                updateMajorCardStyle(cb);
            });
            const hiddenInput = document.getElementById('act-target-majors');
            if (hiddenInput) {
                hiddenInput.value = checked.join(',');
            }
            const extSelect = document.getElementById('act-allow-external');
            if (extSelect && externalChecked) {
                extSelect.value = '1';
            }
        }

        function syncAllowExternalWithMajors() {
            const extSelect = document.getElementById('act-allow-external');
            if (!extSelect) return;
            const extCb = document.querySelector('.act-major-cb[value="ต่างคณะ/บุคคลภายนอก"]');
            if (extCb && extSelect.value === '0' && extCb.checked) {
                extCb.checked = false;
                updateMajorCardStyle(extCb);
                syncTargetMajorsInput();
            }
        }

        function selectAllMajors() {
            document.querySelectorAll('.act-major-cb').forEach(cb => {
                cb.checked = false;
                updateMajorCardStyle(cb);
            });
            const hiddenInput = document.getElementById('act-target-majors');
            if (hiddenInput) hiddenInput.value = '';
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'ตั้งค่าเป็น "เปิดรับทุกสาขาวิชา"',
                showConfirmButton: false,
                timer: 1500
            });
        }

        function clearAllMajors() {
            document.querySelectorAll('.act-major-cb').forEach(cb => {
                cb.checked = false;
                updateMajorCardStyle(cb);
            });
            const hiddenInput = document.getElementById('act-target-majors');
            if (hiddenInput) hiddenInput.value = '';
        }

        function updateMajorCardStyle(cb) {
            const card = cb.closest('.major-option-card');
            if (!card) return;
            if (cb.checked) {
                card.classList.add('border-indigo-500', 'bg-indigo-50/70', 'ring-2', 'ring-indigo-500/20');
                card.classList.remove('border-slate-200', 'bg-white');
            } else {
                card.classList.remove('border-indigo-500', 'bg-indigo-50/70', 'ring-2', 'ring-indigo-500/20');
                card.classList.add('border-slate-200', 'bg-white');
            }
        }
</script>

    <!-- QR Code Modal -->
    <div id="qrModal" class="fixed inset-0 z-[100] hidden">
        <div class="absolute inset-0 bg-slate-900/40 backdrop-blur-sm" onclick="closeQRCodeModal()"></div>
        <div class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 w-full max-w-sm">
            <div class="bg-white rounded-3xl shadow-2xl p-6 sm:p-8 flex flex-col items-center text-center mx-4">
                <h3 class="text-xl font-light text-slate-800 mb-2" id="qrModalTitle">QR Code</h3>
                <p class="text-sm text-slate-500 font-light mb-6">สแกนเพื่อเช็กชื่อเข้าร่วมกิจกรรม</p>
                
                <div class="bg-white p-4 rounded-2xl shadow-sm border border-slate-100 mb-6 relative">
                    <div id="qrcode"></div>
                    <i class="ph-fill ph-scan absolute -top-4 -right-4 text-4xl text-orange-500 drop-shadow-md"></i>
                </div>
                
                <div class="w-full bg-slate-50 rounded-xl p-3 mb-6">
                    <a id="qrLinkUrl" href="#" target="_blank" rel="noopener noreferrer" class="text-xs text-blue-600 hover:text-blue-700 break-all font-light"></a>
                </div>
                
                <div class="w-full space-y-2.5">
                    <a id="qrCastBtn" href="../cast/?slide=live_board" class="w-full py-3 bg-indigo-600 hover:bg-indigo-700 text-white font-light rounded-xl transition-all shadow-md inline-flex items-center justify-center gap-2">
                        <i class="ph-bold ph-screencast text-lg"></i> Cast QR เช็กชื่อขึ้นจอ TV
                    </a>
                    <button type="button" onclick="closeQRCodeModal()" class="w-full py-3.5 bg-slate-900 hover:bg-black text-white font-light rounded-xl transition-all shadow-md">
                        ปิดหน้าต่าง
                    </button>
                </div>
            </div>
        </div>
    </div>
</body>
</html>















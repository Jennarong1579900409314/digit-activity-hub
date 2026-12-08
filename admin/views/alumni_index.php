<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <title><?= $pageTitle ?? 'จัดการทำเนียบศิษย์เก่า | DIGIT Admin' ?></title>
    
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
                            200: '#fed7aa',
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
        
        /* Custom scrollbar */
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }

        /* Toggle switch transition */
        .toggle-checkbox:checked { right: 0; border-color: #f15927; }
        .toggle-checkbox:checked + .toggle-label { background-color: #f15927; }
        
        /* Modal animation */
        .modal-enter { opacity: 0; transform: scale(0.96) translateY(8px); }
        .modal-enter-active { opacity: 1; transform: scale(1) translateY(0); transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1); }
        .modal-exit { opacity: 1; transform: scale(1); }
        .modal-exit-active { opacity: 0; transform: scale(0.96) translateY(8px); transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1); }

        /* Hide scrollbars but allow scrolling */
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        /* Responsive Table */
        @media (max-width: 1024px) {
            .res-table thead { display: none; }
            .res-table, .res-table tbody, .res-table tr, .res-table td { display: block; width: 100%; }
            .res-table tr { 
                margin-bottom: 1rem; 
                background: #fff; 
                border: 1px solid #e2e8f0; 
                border-radius: 1.25rem; 
                box-shadow: 0 2px 8px -2px rgba(0,0,0,0.04); 
                padding: 1rem; 
                transition: all 0.2s ease;
            }
            .res-table tr:hover { 
                border-color: rgba(241, 89, 39, 0.4); 
                box-shadow: 0 6px 20px -3px rgba(241, 89, 39, 0.08); 
            }
            .res-table td { 
                padding: 0.65rem 0.25rem !important; 
                text-align: right; 
                border-bottom: 1px solid #f1f5f9; 
                display: flex; 
                justify-content: space-between; 
                align-items: center; 
                gap: 0.75rem;
            }
            .res-table td:last-child { 
                border-bottom: 0; 
                justify-content: flex-end; 
                padding-top: 0.85rem !important; 
            }
            .res-table td::before { 
                content: attr(data-label); 
                font-weight: 600; 
                font-size: 0.75rem; 
                color: #64748b; 
                text-align: left; 
                flex-shrink: 0;
            }
            /* Special card presentation for Alumni Column on mobile/tablet */
            .res-table td[data-label="ศิษย์เก่า"] {
                display: block;
                text-align: left;
                padding-bottom: 0.75rem !important;
                border-bottom: 1px solid #e2e8f0;
            }
            .res-table td[data-label="ศิษย์เก่า"]::before {
                display: none;
            }
            .res-table td[data-label="ลำดับ"] {
                display: none;
            }
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800 antialiased">

    <!-- Admin Sidebar -->
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Mobile Header -->
        <header class="md:hidden bg-white/90 backdrop-blur-md border-b border-slate-100 p-4 flex justify-between items-center z-20 shadow-sm sticky top-0">
            <div class="flex items-center gap-2">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-1.5">
                    <i class="ph-bold ph-student text-[#f15927] text-xl"></i>
                    <h1 class="text-lg font-bold text-[#333333]">จัดการทำเนียบศิษย์เก่า</h1>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 p-3.5 sm:p-5 md:p-6 lg:p-8 xl:p-10 2xl:p-12 w-full max-w-[1720px] 2xl:max-w-[1920px] 3xl:max-w-[2400px] mx-auto transition-all">
            
            <!-- Top Nav & Actions -->
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 mb-6 sm:mb-8">
                <div>
                    <div class="flex items-center gap-2 text-xs font-semibold text-[#f15927] uppercase tracking-widest mb-1">
                        <i class="ph-fill ph-circles-four text-[#f15927]"></i>
                        <span>Alumni Management System</span>
                    </div>
                    <h1 class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black text-slate-900 tracking-tight flex items-center gap-3">
                        <span class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-2xl bg-gradient-to-tr from-[#333333] to-[#f15927] text-white flex items-center justify-center shadow-lg shadow-[#f15927]/20 text-lg sm:text-xl 2xl:text-2xl shrink-0">
                            <i class="ph-bold ph-student"></i>
                        </span>
                        <span>จัดการทำเนียบศิษย์เก่า</span>
                    </h1>
                    <p class="text-slate-500 text-xs sm:text-sm 2xl:text-base mt-1.5 font-normal">
                        ระบบบริหารข้อมูลศิษย์เก่า อนุมัติสถานะการแสดงผล ตรวจสอบตำแหน่งงาน และสนับสนุนเครือข่ายรุ่นพี่สู่น้อง
                    </p>
                </div>
                
                <div class="w-full md:w-auto flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-2.5 flex-wrap">
                    <?php
                    $isAlumniModuleActive = function_exists('is_module_enabled') ? is_module_enabled('alumni', true) : true;
                    ?>
                    <!-- Top Action Group: Module Status & Nav -->
                    <div class="grid grid-cols-2 sm:flex sm:items-center gap-2 sm:gap-2.5 w-full sm:w-auto">
                        <a href="../settings/" title="คลิกเพื่อไปที่หน้าตั้งค่าเปิด/ปิดโมดูลในระบบ" class="px-3 py-2 sm:py-2.5 rounded-xl text-xs sm:text-sm font-semibold flex items-center justify-center gap-1.5 border <?= $isAlumniModuleActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200 hover:bg-emerald-100' : 'bg-rose-50 text-rose-700 border-rose-200 hover:bg-rose-100' ?> transition-all shadow-xs">
                            <span class="w-2 h-2 rounded-full <?= $isAlumniModuleActive ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' ?>"></span>
                            <span class="truncate">หน้าเว็บ: <?= $isAlumniModuleActive ? 'เปิดแสดงผล' : 'ปิดอยู่' ?></span>
                            <i class="ph-bold ph-gear text-xs opacity-75"></i>
                        </a>
                        <a href="../../alumni.php" target="_blank" rel="noopener noreferrer" class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-white border border-slate-200 hover:border-[#f15927] hover:bg-orange-50/50 text-slate-700 hover:text-[#f15927] font-semibold rounded-xl text-xs sm:text-sm shadow-sm transition-all flex items-center justify-center gap-1.5 sm:gap-2">
                            <i class="ph-bold ph-arrow-square-out text-base text-[#f15927]"></i>
                            <span>ดูหน้าทำเนียบ</span>
                        </a>
                        <a href="../reports/executive.php?tab=alumni" class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-slate-900 hover:bg-black text-white font-semibold rounded-xl text-xs sm:text-sm shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-1.5 sm:gap-2">
                            <i class="ph-bold ph-presentation-chart text-base text-amber-400"></i>
                            <span>สรุปรายงานผู้บริหาร</span>
                        </a>
                        <button type="button" onclick="exportAlumniExcel()" class="px-3.5 sm:px-4 py-2 sm:py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-semibold rounded-xl text-xs sm:text-sm shadow-sm hover:shadow-md hover:shadow-emerald-600/20 transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer">
                            <i class="ph-bold ph-file-xls text-base"></i>
                            <span>ส่งออก Excel</span>
                        </button>
                    </div>

                    <!-- Primary Action CTA -->
                    <button type="button" onclick="openAddAlumniModal()" class="w-full sm:w-auto px-4 sm:px-5 py-2.5 bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold rounded-xl text-xs sm:text-sm shadow-sm hover:shadow-md hover:shadow-[#f15927]/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                        <i class="ph-bold ph-plus-circle text-base sm:text-lg"></i>
                        <span>เพิ่มศิษย์เก่า</span>
                    </button>
                </div>
            </div>

            <!-- Stats Metric Cards (5 Cards Responsive Grid) -->
            <div class="grid grid-cols-2 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-3 sm:gap-3.5 md:gap-4 2xl:gap-5 mb-6 sm:mb-8">
                <!-- Total Alumni -->
                <div class="bg-white p-3.5 sm:p-4 md:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-[#f15927]/40 hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs 2xl:text-sm font-semibold text-slate-500">ศิษย์เก่าทั้งหมด</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-xl 2xl:rounded-2xl bg-orange-50 text-[#f15927] flex items-center justify-center text-base sm:text-lg 2xl:text-xl">
                            <i class="ph-bold ph-users-three"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span id="stat-total-all" class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black font-outfit text-slate-900">...</span>
                        <span class="text-xs text-slate-400 font-medium">คน</span>
                    </div>
                    <div class="mt-2 text-[11px] 2xl:text-xs text-slate-400 flex items-center justify-between gap-1.5">
                        <div class="flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span id="stat-public-count">เปิดเผยสาธารณะ -</span>
                        </div>
                        <span id="stat-deleted-count" class="text-rose-500 font-semibold cursor-pointer hover:underline" onclick="filterDeletedOnly()" title="คลิกเพื่อดูกลุ่มข้อมูลที่ยกเลิก/พ้นสภาพ">ยกเลิก 0</span>
                    </div>
                </div>

                <!-- Verified / Pending -->
                <div class="bg-white p-3.5 sm:p-4 md:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-emerald-300 hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs 2xl:text-sm font-semibold text-slate-500">ยืนยันตัวตนแล้ว</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-xl 2xl:rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base sm:text-lg 2xl:text-xl">
                            <i class="ph-bold ph-check-circle"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span id="stat-total-verified" class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black font-outfit text-emerald-600">...</span>
                        <span class="text-xs text-slate-400 font-medium">คน</span>
                    </div>
                    <div class="mt-2 text-[11px] 2xl:text-xs text-amber-600 flex items-center gap-1.5 font-medium">
                        <i class="ph-fill ph-clock"></i>
                        <span id="stat-pending-count">รอยืนยัน 0 คน</span>
                    </div>
                </div>

                <!-- Employed / Business / Freelance -->
                <div class="bg-white p-3.5 sm:p-4 md:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-indigo-300 hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs 2xl:text-sm font-semibold text-slate-500">มีงานทำ / ผู้ประกอบการ</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-xl 2xl:rounded-2xl bg-indigo-50 text-indigo-600 flex items-center justify-center text-base sm:text-lg 2xl:text-xl">
                            <i class="ph-bold ph-briefcase"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span id="stat-total-working" class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black font-outfit text-indigo-600">...</span>
                        <span class="text-xs text-slate-400 font-medium">คน</span>
                    </div>
                    <div class="mt-2 text-[11px] 2xl:text-xs text-slate-400 flex items-center gap-1">
                        <span id="stat-employed-breakdown">ประจำ - | ธุรกิจ -</span>
                    </div>
                </div>

                <!-- Mentors -->
                <div class="bg-white p-3.5 sm:p-4 md:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-amber-300 hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs 2xl:text-sm font-semibold text-slate-500">พร้อมเป็น Mentor</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-xl 2xl:rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-base sm:text-lg 2xl:text-xl">
                            <i class="ph-bold ph-hand-heart"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span id="stat-total-mentors" class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black font-outfit text-amber-600">...</span>
                        <span class="text-xs text-slate-400 font-medium">คน</span>
                    </div>
                    <div class="mt-2 text-[11px] 2xl:text-xs text-slate-400">
                        <span>ให้คำปรึกษาแก่น้องๆ</span>
                    </div>
                </div>

                <!-- Vacancies -->
                <div class="col-span-2 sm:col-span-2 md:col-span-1 lg:col-span-1 bg-white p-3.5 sm:p-4 md:p-5 2xl:p-6 rounded-2xl 2xl:rounded-3xl border border-slate-200/80 shadow-sm relative overflow-hidden group hover:border-purple-300 hover:shadow-md transition-all">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xs 2xl:text-sm font-semibold text-slate-500">ตำแหน่งงานว่างแนะนำ</span>
                        <div class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-xl 2xl:rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-base sm:text-lg 2xl:text-xl">
                            <i class="ph-bold ph-buildings"></i>
                        </div>
                    </div>
                    <div class="flex items-baseline gap-1.5">
                        <span id="stat-total-vacancies" class="text-xl sm:text-2xl md:text-3xl 2xl:text-4xl font-black font-outfit text-purple-600">...</span>
                        <span class="text-xs text-slate-400 font-medium">แห่ง</span>
                    </div>
                    <div class="mt-2 text-[11px] 2xl:text-xs text-slate-400">
                        <span>โอกาสงานสำหรับรุ่นน้อง</span>
                    </div>
                </div>
            </div>

            <!-- Search, Filter & Quick Options Card -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 shadow-sm p-4 sm:p-5 2xl:p-6 mb-6">
                <!-- Row 1: Search & Reset -->
                <div class="flex flex-col sm:flex-row gap-2.5 sm:gap-3 items-stretch sm:items-center mb-3 sm:mb-3.5">
                    <!-- Search Input -->
                    <div class="relative flex-1 min-w-0">
                        <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-base"></i>
                        <input type="text" id="filter-search" oninput="debounceFilter()" placeholder="ค้นหารหัส, ชื่อ-สกุล, ตำแหน่ง, บริษัท, ทักษะ หรือเบอร์โทร..." class="w-full pl-10 pr-10 py-2.5 bg-slate-50/80 hover:bg-slate-50 focus:bg-white border border-slate-200 focus:border-[#f15927] rounded-xl text-xs sm:text-sm font-medium text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-[#f15927]/15 transition-all">
                        <button type="button" id="btn-clear-search" onclick="clearSearchInput()" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 cursor-pointer">
                            <i class="ph-bold ph-x-circle text-base"></i>
                        </button>
                    </div>

                    <!-- Reset Filters Button -->
                    <button type="button" onclick="resetFilters()" class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-600 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-1.5 shrink-0 cursor-pointer shadow-2xs" title="ล้างตัวกรองทั้งหมด">
                        <i class="ph-bold ph-arrow-counter-clockwise text-base"></i>
                        <span>ล้างตัวกรอง</span>
                    </button>
                </div>

                <!-- Row 2: 5 Dropdown Filters Grid (Responsive for Mobile, Tablet, Notebook, Desktop, Ultrawide) -->
                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3">
                    <!-- Work Status Dropdown -->
                    <div class="w-full">
                        <select id="filter-work-status" onchange="applyFilters()" class="w-full px-3 py-2 sm:py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-[#f15927] cursor-pointer">
                            <option value="">ทุกสถานะงาน</option>
                            <option value="employed">พนักงานประจำ</option>
                            <option value="business">ธุรกิจส่วนตัว</option>
                            <option value="freelance">ฟรีแลนซ์/อิสระ</option>
                            <option value="study">กำลังศึกษาต่อ</option>
                            <option value="looking">กำลังมองหางาน</option>
                        </select>
                    </div>

                    <!-- Major Dropdown -->
                    <div class="w-full">
                        <select id="filter-major" onchange="applyFilters()" class="w-full px-3 py-2 sm:py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-[#f15927] cursor-pointer">
                            <option value="">ทุกสาขาวิชา</option>
                            <option value="วิศวกรรมคอมพิวเตอร์">วิศวกรรมคอมพิวเตอร์</option>
                            <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์</option>
                            <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ</option>
                            <option value="เทคโนโลยีสื่อดิจิทัล">เทคโนโลยีสื่อดิจิทัล</option>
                            <option value="สื่อศิลปะและการออกแบบ">สื่อศิลปะและการออกแบบ</option>
                            <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ">เทคโนโลยีดิจิทัลเพื่อธุรกิจ</option>
                            <option value="เทคโนโลยีปัญญาประดิษฐ์">เทคโนโลยีปัญญาประดิษฐ์</option>
                        </select>
                    </div>

                    <!-- Grad Year Dropdown -->
                    <div class="w-full">
                        <select id="filter-grad-year" onchange="applyFilters()" class="w-full px-3 py-2 sm:py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-[#f15927] cursor-pointer">
                            <option value="">ทุกปีจบ</option>
                        </select>
                    </div>

                    <!-- Verification Status Dropdown -->
                    <div class="w-full">
                        <select id="filter-is-verified" onchange="applyFilters()" class="w-full px-3 py-2 sm:py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-[#f15927] cursor-pointer">
                            <option value="all">การยืนยัน: ทั้งหมด</option>
                            <option value="1">ยืนยันตัวตนแล้ว</option>
                            <option value="0">ยังไม่ยืนยัน</option>
                        </select>
                    </div>

                    <!-- Status Active / Cancelled Dropdown -->
                    <div class="col-span-2 sm:col-span-1 w-full">
                        <select id="filter-status-deleted" onchange="applyFilters()" class="w-full px-3 py-2 sm:py-2.5 bg-slate-50/80 border border-slate-200 rounded-xl text-xs sm:text-sm font-medium text-slate-700 focus:outline-none focus:border-[#f15927] cursor-pointer">
                            <option value="active" selected>แสดง: ข้อมูลปกติ</option>
                            <option value="deleted">แสดง: ข้อมูลที่ยกเลิก</option>
                            <option value="all">แสดง: ทั้งหมด</option>
                        </select>
                    </div>
                </div>

                <!-- Secondary Filter Pills (Mentor & Vacancy) -->
                <div class="mt-4 pt-3.5 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                    <div class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto pb-1 sm:pb-0 no-scrollbar flex-nowrap sm:flex-wrap">
                        <span class="text-slate-400 font-medium shrink-0">กรองเฉพาะ:</span>
                        <button type="button" id="pill-mentor" onclick="togglePillFilter('can_mentor')" class="px-3 py-1 rounded-full border border-slate-200 bg-white text-slate-600 font-medium hover:border-amber-400 transition-all flex items-center gap-1.5 shrink-0 whitespace-nowrap text-xs cursor-pointer shadow-2xs">
                            <i class="ph-fill ph-hand-heart text-amber-500"></i>
                            <span>พร้อมเป็น Mentor</span>
                        </button>
                        <button type="button" id="pill-vacancy" onclick="togglePillFilter('has_job_vacancy')" class="px-3 py-1 rounded-full border border-slate-200 bg-white text-slate-600 font-medium hover:border-purple-400 transition-all flex items-center gap-1.5 shrink-0 whitespace-nowrap text-xs cursor-pointer shadow-2xs">
                            <i class="ph-fill ph-buildings text-purple-500"></i>
                            <span>มีตำแหน่งงานว่าง</span>
                        </button>
                        <button type="button" id="pill-public" onclick="togglePillFilter('is_public')" class="px-3 py-1 rounded-full border border-slate-200 bg-white text-slate-600 font-medium hover:border-[#f15927] hover:text-[#f15927] transition-all flex items-center gap-1.5 shrink-0 whitespace-nowrap text-xs cursor-pointer shadow-2xs">
                            <i class="ph-bold ph-eye text-[#f15927]"></i>
                            <span>เปิดเผยสาธารณะ</span>
                        </button>
                        <button type="button" id="pill-deleted" onclick="filterDeletedOnly()" class="px-3 py-1 rounded-full border border-slate-200 bg-white text-slate-600 font-medium hover:border-rose-400 hover:text-rose-600 transition-all flex items-center gap-1.5 shrink-0 whitespace-nowrap text-xs cursor-pointer shadow-2xs">
                            <i class="ph-bold ph-trash text-rose-500"></i>
                            <span>ข้อมูลที่ยกเลิก (<span id="pill-deleted-count">0</span>)</span>
                        </button>
                    </div>

                    <div class="text-slate-500 font-medium flex items-center gap-1.5 shrink-0 self-end sm:self-auto">
                        <i class="ph-bold ph-list-numbers text-slate-400"></i>
                        <span>พบ <span id="filtered-count" class="font-bold text-[#f15927]">0</span> รายการ</span>
                    </div>
                </div>
            </div>

            <!-- Alumni Datatable Card -->
            <div class="bg-white rounded-2xl 2xl:rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden mb-8">
                <div class="overflow-x-auto">
                    <table class="w-full text-left res-table border-collapse min-w-[960px] 2xl:min-w-full">
                        <thead class="bg-slate-50/90 border-b border-slate-200 text-slate-500 text-xs 2xl:text-sm uppercase font-semibold">
                            <tr>
                                <th class="p-3.5 2xl:p-4 pl-4 2xl:pl-6 w-14 2xl:w-16 text-center">ลำดับ</th>
                                <th class="p-3.5 2xl:p-4 w-72 2xl:w-80">ศิษย์เก่า</th>
                                <th class="p-3.5 2xl:p-4 w-72 2xl:w-80">สถานะ & ที่ทำงาน</th>
                                <th class="p-3.5 2xl:p-4 w-40 2xl:w-48 text-center">ช่วยเหลือน้อง</th>
                                <th class="p-3.5 2xl:p-4 w-24 2xl:w-28 text-center">เปิดเผย</th>
                                <th class="p-3.5 2xl:p-4 w-24 2xl:w-28 text-center">ยืนยัน</th>
                                <th class="p-3.5 2xl:p-4 pr-4 2xl:pr-6 w-32 2xl:w-36 text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody id="alumni-table-body" class="divide-y divide-slate-100 text-xs sm:text-sm bg-white">
                            <tr>
                                <td colspan="7" class="py-20 text-center">
                                    <div class="flex flex-col items-center justify-center">
                                        <i class="ph-duotone ph-circle-notch animate-spin text-4xl text-blue-500 mb-3"></i>
                                        <p class="text-sm font-semibold text-slate-500">กำลังโหลดข้อมูลทำเนียบศิษย์เก่า...</p>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Pagination Footer -->
                <div id="pagination-container" class="p-3.5 sm:p-4 2xl:p-5 border-t border-slate-100 bg-slate-50/60 flex flex-col sm:flex-row items-center justify-between gap-3 sm:gap-4">
                    <div class="flex items-center gap-2 text-xs md:text-sm text-slate-500 font-medium">
                        <span>แสดงแถวต่อหน้า:</span>
                        <select id="page-limit-select" onchange="changeLimit(this.value)" class="px-2.5 py-1.5 bg-white border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 focus:outline-none focus:border-blue-500 cursor-pointer">
                            <option value="15">15</option>
                            <option value="30">30</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span id="page-range-info" class="ml-2 text-slate-400">...</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <button type="button" id="btn-prev-page" onclick="goToPage(currentPage - 1)" class="px-3 sm:px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="ph-bold ph-caret-left"></i>
                            <span>ก่อนหน้า</span>
                        </button>
                        
                        <div id="page-numbers-container" class="flex items-center gap-1 overflow-x-auto max-w-[260px] sm:max-w-none py-1 no-scrollbar">
                            <!-- Dynamic page buttons -->
                        </div>

                        <button type="button" id="btn-next-page" onclick="goToPage(currentPage + 1)" class="px-3 sm:px-3.5 py-2 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-600 hover:bg-slate-100 disabled:opacity-40 disabled:cursor-not-allowed shadow-sm transition-all flex items-center gap-1.5 cursor-pointer">
                            <span>ถัดไป</span>
                            <i class="ph-bold ph-caret-right"></i>
                        </button>
                    </div>
                </div>
            </div>

        </main>
    </div>

    <!-- DETAIL VIEW MODAL -->
    <div id="modal-detail" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4 md:p-6 overflow-y-auto">
        <div id="modal-detail-card" class="bg-white w-full max-w-2xl 2xl:max-w-3xl rounded-2xl sm:rounded-3xl shadow-2xl border border-slate-100 overflow-hidden my-auto sm:my-8 modal-enter transition-all duration-300 max-h-[92vh] sm:max-h-[88vh] flex flex-col">
            <!-- Modal Header -->
            <div class="p-4 sm:p-6 text-white flex items-center justify-between relative border-b border-white/10 shrink-0" style="background-color: #222222; background: linear-gradient(135deg, #262626 0%, #1a1a1a 100%);">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#f15927] flex items-center justify-center text-white text-lg sm:text-xl shadow-lg shadow-[#f15927]/30 shrink-0">
                        <i class="ph-bold ph-identification-badge"></i>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold">ข้อมูลศิษย์เก่าฉบับเต็ม</h3>
                        <p class="text-xs text-slate-300 font-light">รายละเอียดการทำงาน และช่องทางการติดต่อ</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal('modal-detail')" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors cursor-pointer">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div id="modal-detail-content" class="p-4 sm:p-6 md:p-8 2xl:p-10 overflow-y-auto space-y-5 sm:space-y-6 flex-1">
                <!-- Injected via JavaScript -->
            </div>

            <!-- Modal Footer -->
            <div class="p-3.5 sm:p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between shrink-0">
                <button type="button" id="btn-edit-from-detail" class="px-3.5 sm:px-4 py-2 bg-orange-50 text-[#f15927] hover:bg-orange-100 font-semibold text-xs sm:text-sm rounded-xl transition-colors flex items-center gap-1.5 sm:gap-2 border border-orange-200 cursor-pointer">
                    <i class="ph-bold ph-note-pencil"></i>
                    <span>แก้ไขข้อมูลนี้</span>
                </button>
                <button type="button" onclick="closeModal('modal-detail')" class="px-4 sm:px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-pointer">
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>

    <!-- ADD / EDIT MODAL -->
    <div id="modal-edit" class="fixed inset-0 z-50 hidden bg-slate-900/60 backdrop-blur-sm flex items-center justify-center p-3 sm:p-4 md:p-6 overflow-y-auto">
        <div id="modal-edit-card" class="bg-white w-full max-w-3xl 2xl:max-w-4xl rounded-2xl sm:rounded-3xl shadow-2xl border border-slate-100 overflow-hidden my-auto sm:my-8 modal-enter transition-all duration-300 max-h-[92vh] sm:max-h-[88vh] flex flex-col">
            <!-- Modal Header -->
            <div class="p-4 sm:p-6 bg-[#1c1c1c] text-white flex items-center justify-between border-b border-white/10 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-2xl bg-[#f15927] flex items-center justify-center text-lg sm:text-xl text-white shadow-lg shadow-[#f15927]/30 shrink-0">
                        <i id="edit-modal-icon" class="ph-bold ph-note-pencil"></i>
                    </div>
                    <div>
                        <h3 id="edit-modal-title" class="text-base sm:text-lg font-bold">แก้ไขข้อมูลศิษย์เก่า</h3>
                        <p class="text-xs text-slate-400">กรอกข้อมูลให้ครบถ้วนเพื่อปรับปรุงข้อมูลในทำเนียบ</p>
                    </div>
                </div>
                <button type="button" onclick="closeModal('modal-edit')" class="w-8 h-8 rounded-full bg-slate-800 hover:bg-slate-700 flex items-center justify-center text-slate-300 hover:text-white transition-colors cursor-pointer">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="form-alumni" onsubmit="saveAlumniForm(event)" class="p-4 sm:p-6 md:p-8 2xl:p-10 overflow-y-auto space-y-5 sm:space-y-6 flex-1">
                <input type="hidden" id="edit-id" name="id" value="">

                <!-- Section 1: ข้อมูลนักศึกษา -->
                <div>
                    <h4 class="text-xs font-bold text-[#f15927] uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i class="ph-bold ph-user"></i>
                        <span>1. ข้อมูลส่วนตัวและรหัสนักศึกษา</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">รหัสนักศึกษา <span class="text-red-500">*</span></label>
                            <input type="text" id="edit-student-id" name="student_id" required placeholder="เช่น 621463001" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-[#f15927] focus:outline-none focus:ring-2 focus:ring-[#f15927]/15">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">เลขประจำตัวประชาชน (13 หลัก)</label>
                            <input type="text" id="edit-citizen-id" name="citizen_id" placeholder="เช่น 1560300012345" maxlength="20" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-[#f15927] focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">คำนำหน้า</label>
                            <select id="edit-prefix" name="prefix" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-[#f15927] focus:outline-none">
                                <option value="">ไม่ระบุ</option>
                                <option value="นาย">นาย</option>
                                <option value="นางสาว">นางสาว</option>
                                <option value="นาง">นาง</option>
                                <option value="ว่าที่ ร.ต.">ว่าที่ ร.ต.</option>
                                <option value="ว่าที่ ร.ต.หญิง">ว่าที่ ร.ต.หญิง</option>
                                <option value="ดร.">ดร.</option>
                                <option value="ผศ.">ผศ.</option>
                                <option value="ผศ.ดร.">ผศ.ดร.</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ชื่อเล่น</label>
                            <input type="text" id="edit-nickname" name="nickname" placeholder="เช่น เจน" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-3.5 mt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ชื่อจริง <span class="text-red-500">*</span></label>
                            <input type="text" id="edit-first-name" name="first_name" required placeholder="เช่น เจนณรงค์" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">นามสกุล <span class="text-red-500">*</span></label>
                            <input type="text" id="edit-last-name" name="last_name" required placeholder="เช่น ยศมูล" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none focus:ring-2 focus:ring-blue-100">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">สาขาวิชา</label>
                            <select id="edit-major" name="major" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                                <option value="วิศวกรรมคอมพิวเตอร์">วิศวกรรมคอมพิวเตอร์</option>
                                <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์</option>
                                <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ</option>
                                <option value="เทคโนโลยีสื่อดิจิทัล">เทคโนโลยีสื่อดิจิทัล</option>
                                <option value="สื่อศิลปะและการออกแบบ">สื่อศิลปะและการออกแบบ</option>
                                <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ">เทคโนโลยีดิจิทัลเพื่อธุรกิจ</option>
                                <option value="เทคโนโลยีปัญญาประดิษฐ์">เทคโนโลยีปัญญาประดิษฐ์</option>
                                <option value="คณะเทคโนโลยีดิจิทัล">คณะเทคโนโลยีดิจิทัล (รวม)</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">หลักสูตร</label>
                            <select id="edit-program-type" name="program_type" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                                <option value="ภาคปกติ">ภาคปกติ</option>
                                <option value="ภาคเทียบโอน 4 ปี">ภาคเทียบโอน 4 ปี</option>
                                <option value="ภาคเสาร์-อาทิตย์">ภาคเสาร์-อาทิตย์</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5 mt-3">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-600">รหัสเข้าศึกษา</label>
                                <span class="text-[10px] font-normal text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded">เลือกตอบได้</span>
                            </div>
                            <input type="text" id="edit-student-code" name="student_code" placeholder="เช่น 62 หรือ รหัส 62" oninput="syncEditBatchGenInputs()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-600">รุ่นที่</label>
                                <span class="text-[10px] font-normal text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded">เลือกตอบได้</span>
                            </div>
                            <input type="text" id="edit-batch-number" name="batch_number" placeholder="เช่น 15 หรือ รุ่นที่ 15" oninput="syncEditBatchGenInputs()" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                            <input type="hidden" id="edit-batch-gen" name="batch_gen" value="">
                        </div>
                    </div>
                </div>

                <!-- Section 2: ข้อมูลการทำงานและอาชีพ -->
                <div class="pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-bold text-indigo-600 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i class="ph-bold ph-briefcase"></i>
                        <span>2. สถานะปัจจุบันและอาชีพ</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ปีที่จบการศึกษา (พ.ศ.)</label>
                            <input type="text" id="edit-grad-year" name="grad_year" placeholder="เช่น 2566" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div class="col-span-1 sm:col-span-2">
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">
                                สถานะการทำงาน <span class="text-xs font-normal text-slate-400">(เลือกได้มากกว่า 1 ข้อ)</span>
                            </label>
                            <div class="flex flex-wrap gap-2 pt-1" id="box-edit-work-status">
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium cursor-pointer bg-slate-50 hover:bg-slate-100 has-[:checked]:border-blue-500 has-[:checked]:bg-blue-50 has-[:checked]:text-blue-700">
                                    <input type="checkbox" name="work_status[]" value="employed" class="rounded text-blue-600"> พนักงานประจำ/ราชการ
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium cursor-pointer bg-slate-50 hover:bg-slate-100 has-[:checked]:border-indigo-500 has-[:checked]:bg-indigo-50 has-[:checked]:text-indigo-700">
                                    <input type="checkbox" name="work_status[]" value="business" class="rounded text-indigo-600"> ธุรกิจส่วนตัว
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium cursor-pointer bg-slate-50 hover:bg-slate-100 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50 has-[:checked]:text-amber-700">
                                    <input type="checkbox" name="work_status[]" value="freelance" class="rounded text-amber-600"> ฟรีแลนซ์
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium cursor-pointer bg-slate-50 hover:bg-slate-100 has-[:checked]:border-emerald-500 has-[:checked]:bg-emerald-50 has-[:checked]:text-emerald-700">
                                    <input type="checkbox" name="work_status[]" value="study" class="rounded text-emerald-600"> ศึกษาต่อ
                                </label>
                                <label class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl border border-slate-200 text-xs font-medium cursor-pointer bg-slate-50 hover:bg-slate-100 has-[:checked]:border-slate-500 has-[:checked]:bg-slate-100 has-[:checked]:text-slate-700">
                                    <input type="checkbox" name="work_status[]" value="looking" class="rounded text-slate-600"> กำลังมองหางาน
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5 flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <i class="ph-bold ph-graduation-cap text-indigo-600"></i>
                                <span>การศึกษาต่อระดับที่สูงกว่าปริญญาตรี (ถ้ามี)</span>
                            </span>
                            <span class="text-xs text-slate-400 font-normal">ไม่บังคับระบุ</span>
                        </label>
                        <input type="text" id="edit-higher-education" name="higher_education" placeholder="เช่น ปริญญาโท สาขาวิทยาการข้อมูล มหาวิทยาลัยเชียงใหม่ หรือ กำลังศึกษาต่อปริญญาเอก" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                    </div>
                    <div class="mt-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5 flex items-center justify-between">
                            <span class="flex items-center gap-1.5">
                                <i class="ph-bold ph-house-line text-[#f15927]"></i>
                                <span>ที่อยู่ปัจจุบัน / ที่อยู่ติดต่อได้</span>
                            </span>
                            <span class="text-xs text-slate-400 font-normal">ความลับเฉพาะคณะ (PDPA)</span>
                        </label>
                        <textarea id="edit-address" name="address" rows="2" placeholder="ระบุที่อยู่ปัจจุบันของศิษย์เก่า เช่น บ้านเลขที่, หมู่, ตำบล, อำเภอ, จังหวัด, รหัสไปรษณีย์" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none resize-none"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5 mt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">สายงานหลัก (Career Field)</label>
                            <select id="edit-career-field" name="career_field" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                                <option value="">-- เลือกสายงาน --</option>
                                <option value="software_dev">Software / Web / Mobile Dev</option>
                                <option value="data_ai">Data Science / AI / Analytics</option>
                                <option value="network_sec">Network / Cloud / Cybersecurity</option>
                                <option value="ux_media">UX/UI / Digital Media / Graphic</option>
                                <option value="it_support">IT Support / System Admin</option>
                                <option value="digital_biz">Digital Business / PM / Marketing</option>
                                <option value="gov_edu">ราชการ / รัฐวิสาหกิจ / การศึกษา</option>
                                <option value="entrepreneur">ธุรกิจส่วนตัว / ผู้ประกอบการ</option>
                                <option value="other">สายงานอื่นๆ</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ตำแหน่งงาน / อาชีพ</label>
                            <input type="text" id="edit-position" name="position" placeholder="เช่น Full-Stack Developer" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ชื่อบริษัท / องค์กร / ร้าน</label>
                            <input type="text" id="edit-company" name="company" placeholder="เช่น บริษัท ซอฟต์แวร์ไทย จำกัด" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-3.5 mt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">จังหวัดที่ทำงาน</label>
                            <input type="text" id="edit-work-province" name="work_province" placeholder="เช่น เชียงราย, กรุงเทพฯ" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">รูปแบบการทำงาน</label>
                            <select id="edit-work-mode" name="work_mode" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                                <option value="">ไม่ระบุ</option>
                                <option value="onsite">On-site (ประจำออฟฟิศ)</option>
                                <option value="hybrid">Hybrid</option>
                                <option value="remote">Remote / WFH</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ประสบการณ์ทำงาน</label>
                            <select id="edit-experience-years" name="experience_years" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                                <option value="">ไม่ระบุ</option>
                                <option value="น้อยกว่า 1 ปี (จบใหม่)">น้อยกว่า 1 ปี (จบใหม่)</option>
                                <option value="1 - 3 ปี">1 - 3 ปี</option>
                                <option value="3 - 5 ปี">3 - 5 ปี</option>
                                <option value="5 - 10 ปี">5 - 10 ปี</option>
                                <option value="มากกว่า 10 ปี">มากกว่า 10 ปี</option>
                            </select>
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ช่วงเงินเดือน / รายได้</label>
                            <select id="edit-salary-range" name="salary_range" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                                <option value="">ไม่ระบุ / ปกปิด</option>
                                <option value="ต่ำกว่า 15,000">ต่ำกว่า 15,000 บาท</option>
                                <option value="15,000 - 25,000">15,000 - 25,000 บาท</option>
                                <option value="25,001 - 40,000">25,001 - 40,000 บาท</option>
                                <option value="40,001 - 60,000">40,001 - 60,000 บาท</option>
                                <option value="60,001 - 100,000">60,001 - 100,000 บาท</option>
                                <option value="มากกว่า 100,000">มากกว่า 100,000 บาท</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 mt-3 p-3.5 bg-blue-50/50 border border-blue-100 rounded-2xl">
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-700 flex items-center gap-1">
                                    <i class="ph-bold ph-map-pin text-rose-500"></i> ละติจูด (Latitude)
                                </label>
                                <button type="button" onclick="getAdminCurrentLocation()" class="text-[11px] font-bold text-blue-600 hover:text-blue-800 flex items-center gap-1 cursor-pointer">
                                    <i class="ph-bold ph-crosshair"></i> พิกัดปัจจุบัน
                                </button>
                            </div>
                            <input type="text" id="edit-company-lat" name="company_lat" placeholder="เช่น 18.790388" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-mono focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label class="text-xs font-semibold text-slate-700 flex items-center gap-1">
                                    <i class="ph-bold ph-map-pin text-rose-500"></i> ลองจิจูด (Longitude)
                                </label>
                                <button type="button" onclick="previewAdminCompanyMap()" class="text-[11px] font-bold text-slate-600 hover:text-blue-600 flex items-center gap-1 cursor-pointer">
                                    <i class="ph-bold ph-arrow-square-out"></i> ทดสอบแผนที่
                                </button>
                            </div>
                            <input type="text" id="edit-company-lng" name="company_lng" placeholder="เช่น 98.984680" class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm font-mono focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5 mt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ทักษะ / ความเชี่ยวชาญ (คั่นด้วย ,)</label>
                            <input type="text" id="edit-skills" name="skills" placeholder="เช่น PHP, Python, UI/UX, Docker, Marketing" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">ลิงก์ Portfolio / GitHub / Website</label>
                            <input type="text" id="edit-portfolio-url" name="portfolio_url" placeholder="เช่น github.com/username" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">ผลงานเด่น / รางวัล / ใบรับรองวิชาชีพ</label>
                        <input type="text" id="edit-achievements" name="achievements" placeholder="เช่น รางวัลสหกิจศึกษาดีเด่น, AWS Certified" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                    </div>
                </div>

                <!-- Section 3: การช่วยเหลือน้องและตำแหน่งงาน -->
                <div class="pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-bold text-amber-600 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i class="ph-bold ph-hand-heart"></i>
                        <span>3. เครือข่ายศิษย์เก่า & ช่วยเหลือน้อง</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5">
                        <div class="p-3.5 rounded-2xl bg-amber-50/60 border border-amber-200/80">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" id="edit-can-mentor" name="can_mentor" value="1" class="w-4 h-4 text-amber-600 rounded border-slate-300 focus:ring-amber-500">
                                <div>
                                    <span class="text-sm font-bold text-slate-800">ยินดีเป็นพี่เลี้ยง (Mentor)</span>
                                    <p class="text-[11px] text-slate-500">ให้คำปรึกษาแก่น้องๆ</p>
                                </div>
                            </label>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-sky-50/60 border border-sky-200/80">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" id="edit-can-speaker" name="can_speaker" value="1" class="w-4 h-4 text-sky-600 rounded border-slate-300 focus:ring-sky-500">
                                <div>
                                    <span class="text-sm font-bold text-slate-800">ยินดีเป็นวิทยากรพิเศษ</span>
                                    <p class="text-[11px] text-slate-500">ร่วมบรรยาย/แชร์ประสบการณ์</p>
                                </div>
                            </label>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-purple-50/60 border border-purple-200/80">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" id="edit-has-job-vacancy" name="has_job_vacancy" value="1" onchange="toggleJobVacancyDetail()" class="w-4 h-4 text-purple-600 rounded border-slate-300 focus:ring-purple-500">
                                <div>
                                    <span class="text-sm font-bold text-slate-800">มีตำแหน่งงานว่างแนะนำ</span>
                                    <p class="text-[11px] text-slate-500">เปิดรับสมัครงาน/ฝึกงาน</p>
                                </div>
                            </label>
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">หัวข้อที่ยินดีให้คำปรึกษา (Mentor Topics)</label>
                        <input type="text" id="edit-mentor-topics" name="mentor_topics" placeholder="เช่น แนะแนวสายงาน, รีวิวเรซูเม่, แนะนำที่ฝึกงาน" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                    </div>
                    <div id="box-edit-job-vacancy-detail" class="mt-3 hidden">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">รายละเอียดตำแหน่งงานว่าง</label>
                        <textarea id="edit-job-vacancy-detail" name="job_vacancy_detail" rows="2" placeholder="ระบุตำแหน่ง คุณสมบัติ หรือช่องทางยื่นเรซูเม่..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none"></textarea>
                    </div>
                    <div class="mt-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">คำคม / ข้อความฝากถึงน้องๆ รุ่นหลัง</label>
                        <textarea id="edit-alumni-quote" name="alumni_quote" rows="2" placeholder="ข้อคิด หรือแรงบันดาลใจ..." class="w-full p-3 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none"></textarea>
                    </div>
                </div>

                <!-- Section 4: ช่องทางติดต่อ & รูปภาพ -->
                <div class="pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-bold text-emerald-600 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i class="ph-bold ph-phone-call"></i>
                        <span>4. ช่องทางการติดต่อและโซเชียลมีเดีย</span>
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-3.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">เบอร์โทรศัพท์</label>
                            <input type="text" id="edit-contact-phone" name="contact_phone" placeholder="เช่น 081-234-5678" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">อีเมลติดต่อ</label>
                            <input type="email" id="edit-contact-email" name="contact_email" placeholder="เช่น alumni@example.com" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-3.5 mt-3">
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">LinkedIn Profile</label>
                            <input type="text" id="edit-social-linkedin" name="social_linkedin" placeholder="เช่น linkedin.com/in/username" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">Facebook Profile</label>
                            <input type="text" id="edit-social-facebook" name="social_facebook" placeholder="เช่น facebook.com/profile" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-600 mb-1.5">LINE ID</label>
                            <input type="text" id="edit-social-line" name="social_line" placeholder="เช่น @lineid" class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm font-medium focus:bg-white focus:border-blue-500 focus:outline-none">
                        </div>
                    </div>
                    <div class="mt-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">เปลี่ยนรูปภาพประจำตัว (JPG, PNG, WEBP ไม่เกิน 5MB)</label>
                        <input type="file" id="edit-profile-photo" name="profile_photo" accept="image/jpeg,image/png,image/webp" class="w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-[#f15927] hover:file:bg-orange-100 transition-colors bg-slate-50 border border-slate-200 rounded-xl">
                    </div>
                </div>

                <!-- Section 5: การตั้งค่าระบบ -->
                <div class="pt-4 border-t border-slate-100">
                    <h4 class="text-xs font-bold text-slate-700 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                        <i class="ph-bold ph-gear"></i>
                        <span>5. การตั้งค่าระบบ & บทบาทคณะผู้ขับเคลื่อนเครือข่าย</span>
                    </h4>
                    <div class="mb-4 p-4 rounded-2xl bg-amber-50/70 border border-amber-200/80">
                        <label class="block text-xs font-bold text-amber-900 mb-1.5 flex items-center gap-1.5">
                            <i class="ph-fill ph-crown text-amber-500 text-base"></i>
                            <span>ตำแหน่งในชมรมศิษย์เก่า / คณะผู้ขับเคลื่อนเครือข่าย (จะแสดงป้ายกำกับพิเศษและปักหมุดขึ้นต้นทำเนียบ)</span>
                        </label>
                        <select id="edit-alumni-role" name="alumni_role" class="w-full px-3.5 py-2.5 bg-white border border-amber-300 rounded-xl text-sm font-semibold text-slate-800 focus:border-[#f15927] focus:outline-none">
                            <option value="">-- สมาชิกศิษย์เก่าทั่วไป (ไม่มีตำแหน่งพิเศษ) --</option>
                            <option value="president">👑 ประธานชมรมศิษย์เก่า (Alumni President)</option>
                            <option value="vice_president">⭐ รองประธานชมรมศิษย์เก่า (Vice President)</option>
                            <option value="committee">🛡️ กรรมการชมรมศิษย์เก่า (Committee Member)</option>
                            <option value="batch_rep">📌 ประธานรุ่น / แกนนำประสานงานสาขาวิชา (Batch / Major Rep)</option>
                            <option value="advisor">🎓 ที่ปรึกษาเครือข่ายศิษย์เก่า (Alumni Network Advisor)</option>
                        </select>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                        <div class="p-4 rounded-2xl bg-orange-50/60 border border-orange-200/80">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" id="edit-is-public" name="is_public" value="1" class="w-4 h-4 text-[#f15927] rounded border-slate-300 focus:ring-[#f15927]">
                                <div>
                                    <span class="text-sm font-bold text-[#333333]">เปิดเผยในหน้าทำเนียบสาธารณะ</span>
                                    <p class="text-xs text-slate-500">หากปิด ข้อมูลจะแสดงเฉพาะผู้ดูแลระบบเท่านั้น</p>
                                </div>
                            </label>
                        </div>
                        <div class="p-4 rounded-2xl bg-emerald-50/60 border border-emerald-200/80">
                            <label class="flex items-center gap-3 cursor-pointer">
                                <input type="checkbox" id="edit-is-verified" name="is_verified" value="1" class="w-4 h-4 text-emerald-600 rounded border-slate-300 focus:ring-emerald-500">
                                <div>
                                    <span class="text-sm font-bold text-[#333333]">ยืนยันตัวตนแล้ว (Verified Badge)</span>
                                    <p class="text-xs text-slate-500">ผ่านการตรวจสอบแล้วว่าสำเร็จการศึกษาจริง</p>
                                </div>
                            </label>
                        </div>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="pt-6 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeModal('modal-edit')" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-sm rounded-xl transition-colors">
                        ยกเลิก
                    </button>
                    <button type="submit" id="btn-save-alumni" class="px-6 py-2.5 bg-[#f15927] hover:bg-[#d94a1d] text-white font-semibold text-sm rounded-xl shadow-md shadow-[#f15927]/25 transition-all flex items-center gap-2">
                        <i class="ph-bold ph-floppy-disk text-base"></i>
                        <span>บันทึกข้อมูล</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Application Script -->
    <script>
        // State
        let currentPage = 1;
        let pageLimit = 15;
        let totalPages = 1;
        let totalCount = 0;
        let currentAlumniList = [];
        let searchDebounceTimer = null;
        let pillFilters = {
            can_mentor: false,
            has_job_vacancy: false,
            is_public: false
        };

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        // Status Map
        const STATUS_MAP = {
            employed: { label: 'พนักงานประจำ', bg: 'bg-emerald-50 text-emerald-700 border-emerald-200', icon: 'ph-buildings' },
            business: { label: 'ธุรกิจส่วนตัว', bg: 'bg-blue-50 text-blue-700 border-blue-200', icon: 'ph-storefront' },
            study: { label: 'ศึกษาต่อ', bg: 'bg-purple-50 text-purple-700 border-purple-200', icon: 'ph-graduation-cap' },
            freelance: { label: 'ฟรีแลนซ์/อิสระ', bg: 'bg-amber-50 text-amber-700 border-amber-200', icon: 'ph-laptop' },
            looking: { label: 'กำลังมองหางาน', bg: 'bg-slate-100 text-slate-600 border-slate-200', icon: 'ph-magnifying-glass' }
        };

        // Initialize on load
        document.addEventListener('DOMContentLoaded', () => {
            fetchAlumniList();
        });

        // Fetch paginated alumni list with current filters
        async function fetchAlumniList(page = 1) {
            currentPage = page;
            renderLoadingSkeleton();

            const search = document.getElementById('filter-search').value.trim();
            const workStatus = document.getElementById('filter-work-status').value;
            const major = document.getElementById('filter-major').value;
            const gradYear = document.getElementById('filter-grad-year').value;
            const isVerified = document.getElementById('filter-is-verified').value;

            const statusDeleted = document.getElementById('filter-status-deleted') ? document.getElementById('filter-status-deleted').value : 'active';

            const params = new URLSearchParams({
                action: 'adminGetAlumniList',
                page: currentPage,
                limit: pageLimit,
                search: search,
                work_status: workStatus,
                major: major,
                grad_year: gradYear,
                is_verified: isVerified,
                status_deleted: statusDeleted,
                is_public: pillFilters.is_public ? '1' : 'all',
                can_mentor: pillFilters.can_mentor ? '1' : 'all',
                has_job_vacancy: pillFilters.has_job_vacancy ? '1' : 'all'
            });

            try {
                const res = await fetch(`../../api/index.php?${params.toString()}`);
                const data = await res.json();

                if (!data.success) {
                    throw new Error(data.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล');
                }

                currentAlumniList = data.data || [];
                totalCount = data.total || 0;
                totalPages = data.total_pages || 1;

                updateMetricCards(data.stats);
                populateGradYearOptions(data.filter_options?.grad_years);
                renderAlumniTable(currentAlumniList);
                renderPagination();

                document.getElementById('filtered-count').textContent = totalCount.toLocaleString();

            } catch (err) {
                console.error(err);
                document.getElementById('alumni-table-body').innerHTML = `
                    <tr>
                        <td colspan="7" class="py-16 text-center text-red-500">
                            <i class="ph-bold ph-warning-circle text-4xl mb-2"></i>
                            <p class="font-semibold">${escapeHTML(err.message)}</p>
                            <button type="button" onclick="fetchAlumniList(currentPage)" class="mt-3 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-xl">ลองใหม่อีกครั้ง</button>
                        </td>
                    </tr>
                `;
            }
        }

        // Render skeleton placeholder
        function renderLoadingSkeleton() {
            const tbody = document.getElementById('alumni-table-body');
            let rows = '';
            for (let i = 0; i < 5; i++) {
                rows += `
                    <tr class="animate-pulse">
                        <td class="p-4 text-center"><div class="w-6 h-4 bg-slate-200 rounded mx-auto"></div></td>
                        <td class="p-4"><div class="flex items-center gap-3"><div class="w-10 h-10 bg-slate-200 rounded-full"></div><div class="space-y-1.5"><div class="w-32 h-4 bg-slate-200 rounded"></div><div class="w-20 h-3 bg-slate-200 rounded"></div></div></div></td>
                        <td class="p-4"><div class="space-y-1.5"><div class="w-28 h-4 bg-slate-200 rounded"></div><div class="w-36 h-3 bg-slate-200 rounded"></div></div></td>
                        <td class="p-4 text-center"><div class="w-16 h-6 bg-slate-200 rounded-full mx-auto"></div></td>
                        <td class="p-4 text-center"><div class="w-10 h-6 bg-slate-200 rounded-full mx-auto"></div></td>
                        <td class="p-4 text-center"><div class="w-10 h-6 bg-slate-200 rounded-full mx-auto"></div></td>
                        <td class="p-4 text-center"><div class="w-20 h-8 bg-slate-200 rounded-xl mx-auto"></div></td>
                    </tr>
                `;
            }
            tbody.innerHTML = rows;
        }

        // Render Alumni Table rows
        function renderAlumniTable(list) {
            const tbody = document.getElementById('alumni-table-body');

            if (!list || list.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="py-16 text-center text-slate-400">
                            <i class="ph-fill ph-student text-5xl mb-3 text-slate-300"></i>
                            <h4 class="text-base font-bold text-slate-600">ไม่พบข้อมูลศิษย์เก่า</h4>
                            <p class="text-xs text-slate-400 mt-1">ลองเปลี่ยนคำค้นหา หรือล้างตัวกรองเพื่อค้นหาใหม่ครับ</p>
                            <button type="button" onclick="resetFilters()" class="mt-4 px-4 py-2 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-xl text-xs font-semibold">ล้างตัวกรองทั้งหมด</button>
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';
            list.forEach((item, index) => {
                const rowNo = ((currentPage - 1) * pageLimit) + index + 1;
                const fullName = `${item.first_name || ''} ${item.last_name || ''}`.trim() || 'ไม่ระบุชื่อ';
                const nickname = item.nickname ? `(${item.nickname})` : '';
                const major = item.major || 'คณะเทคโนโลยีดิจิทัล';
                const gradYear = item.grad_year ? `รุ่นปี พ.ศ. ${item.grad_year}` : 'ไม่ระบุปีจบ';
                const statuses = (item.work_status || 'employed').split(',').map(s => s.trim()).filter(Boolean);
                const statusBadgesHtml = statuses.map(st => {
                    const sm = STATUS_MAP[st] || STATUS_MAP.employed;
                    return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold border ${sm.bg}"><i class="ph-bold ${sm.icon} text-[11px]"></i> ${sm.label}</span>`;
                }).join(' ');
                const company = item.company || 'ไม่ระบุหน่วยงาน';
                const position = item.position || '-';
                const province = item.work_province ? `• ${item.work_province}` : '';

                // Profile photo
                let photoSrc = '../../assets/images/default-avatar.png';
                if (item.display_image) {
                    if (item.display_image.startsWith('http')) {
                        photoSrc = item.display_image;
                    } else {
                        photoSrc = `../../uploads/profiles/${item.display_image}`;
                    }
                }

                const isItemDeleted = Number(item.is_deleted) === 1;
                const isStudentDeleted = Number(item.student_is_deleted) === 1;
                const isCancelled = isItemDeleted || isStudentDeleted;

                html += `
                    <tr class="hover:bg-slate-50/80 transition-colors group ${isCancelled ? 'bg-rose-50/20' : ''}">
                        <!-- ลำดับ -->
                        <td class="p-4 pl-6 text-center text-xs font-semibold text-slate-400" data-label="ลำดับ">
                            ${rowNo}
                        </td>

                        <!-- ข้อมูลศิษย์เก่า -->
                        <td class="p-4" data-label="ศิษย์เก่า">
                            <div class="flex items-center gap-3">
                                <div class="w-11 h-11 rounded-2xl bg-slate-100 border border-slate-200 overflow-hidden shrink-0 shadow-sm relative">
                                    <img src="${escapeHTML(photoSrc)}" alt="${escapeHTML(fullName)}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(fullName)}&background=3b82f6&color=fff';">
                                    ${item.is_verified == 1 ? '<span class="absolute bottom-0 right-0 w-3.5 h-3.5 bg-emerald-500 border-2 border-white rounded-full" title="ยืนยันตัวตนแล้ว"></span>' : ''}
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <button type="button" onclick="openDetailModal(${item.id})" class="text-sm font-bold text-slate-900 hover:text-blue-600 transition-colors text-left truncate">
                                            ${escapeHTML(fullName)}
                                        </button>
                                        <span class="text-xs text-slate-400 font-normal">${escapeHTML(nickname)}</span>
                                        ${isCancelled ? `<span class="inline-flex items-center gap-1 px-1.5 py-0.5 rounded text-[10px] font-bold bg-rose-100 text-rose-700 border border-rose-200 shrink-0"><i class="ph-bold ph-x-circle text-[11px]"></i> ${isStudentDeleted ? 'พ้นสภาพในระบบ' : 'ยกเลิกแล้ว'}</span>` : ''}
                                    </div>
                                    <div class="text-[11px] text-blue-600 font-medium truncate flex items-center gap-1 mt-0.5">
                                        <i class="ph-bold ph-identification-card text-slate-400"></i>
                                        <span>${escapeHTML(item.student_id)}</span>
                                        <span class="text-slate-300">•</span>
                                        <span class="text-slate-500 truncate">${escapeHTML(major)}</span>
                                    </div>
                                    <div class="text-[10px] text-slate-400 mt-0.5">
                                        ${escapeHTML(gradYear)}
                                    </div>
                                </div>
                            </div>
                        </td>

                        <!-- สถานะ & ที่ทำงาน -->
                        <td class="p-4" data-label="สถานะ & อาชีพ">
                            <div>
                                <div class="flex flex-wrap gap-1">
                                    ${statusBadgesHtml}
                                </div>
                                <div class="text-xs font-bold text-slate-800 mt-1.5 truncate">
                                    ${escapeHTML(position)}
                                </div>
                                <div class="text-[11px] text-slate-500 truncate flex items-center gap-1 mt-0.5">
                                    <i class="ph-bold ph-buildings text-slate-400"></i>
                                    <span class="truncate">${escapeHTML(company)}</span>
                                    <span class="text-slate-400">${escapeHTML(province)}</span>
                                    ${(item.company_lat && item.company_lng) ? `
                                        <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(item.company_lat + ',' + item.company_lng)}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" title="เปิดแผนที่ Google Maps (${escapeHTML(item.company_lat)}, ${escapeHTML(item.company_lng)})" class="text-rose-500 hover:text-rose-600 transition-colors ml-0.5 shrink-0">
                                            <i class="ph-bold ph-map-pin text-xs"></i>
                                        </a>
                                    ` : ''}
                                </div>
                            </div>
                        </td>

                        <!-- ช่วยเหลือน้อง -->
                        <td class="p-4 text-center" data-label="ช่วยเหลือน้อง">
                            <div class="flex flex-col items-center gap-1">
                                ${item.can_mentor == 1 ? '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-50 text-amber-700 border border-amber-200" title="ยินดีเป็นพี่เลี้ยง"><i class="ph-fill ph-hand-heart text-amber-500"></i> Mentor</span>' : ''}
                                ${item.has_job_vacancy == 1 ? '<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-purple-50 text-purple-700 border border-purple-200" title="มีงานว่างแนะนำ"><i class="ph-fill ph-buildings text-purple-500"></i> มีงานว่าง</span>' : ''}
                                ${item.can_mentor != 1 && item.has_job_vacancy != 1 ? '<span class="text-xs text-slate-400 font-light">-</span>' : ''}
                            </div>
                        </td>

                        <!-- Toggle แสดงผลสาธารณะ (is_public) -->
                        <td class="p-4 text-center" data-label="เปิดเผยสาธารณะ">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" onchange="toggleStatus(${item.id}, 'is_public', this.checked)" ${item.is_public == 1 ? 'checked' : ''} class="sr-only peer">
                                <div class="w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-blue-600"></div>
                            </label>
                        </td>

                        <!-- Toggle ยืนยันตัวตน (is_verified) -->
                        <td class="p-4 text-center" data-label="ยืนยันตัวตน">
                            <label class="relative inline-flex items-center cursor-pointer">
                                <input type="checkbox" onchange="toggleStatus(${item.id}, 'is_verified', this.checked)" ${item.is_verified == 1 ? 'checked' : ''} class="sr-only peer">
                                <div class="w-10 h-5 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-4 after:w-4 after:transition-all peer-checked:bg-emerald-600"></div>
                            </label>
                        </td>

                        <!-- จัดการ -->
                        <td class="p-4 pr-6 text-center" data-label="จัดการ">
                            <div class="flex items-center justify-center gap-1.5">
                                <button type="button" onclick="openDetailModal(${item.id})" class="p-2 bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 rounded-xl transition-colors shadow-sm" title="ดูรายละเอียด">
                                    <i class="ph-bold ph-eye text-base"></i>
                                </button>
                                ${!isItemDeleted ? `
                                    <button type="button" onclick="openEditAlumniModal(${item.id})" class="p-2 bg-slate-100 hover:bg-amber-50 text-slate-600 hover:text-amber-600 rounded-xl transition-colors shadow-sm" title="แก้ไขข้อมูล">
                                        <i class="ph-bold ph-note-pencil text-base"></i>
                                    </button>
                                    <button type="button" onclick="confirmDeleteAlumni(${item.id}, '${escapeHTML(fullName)}')" class="p-2 bg-slate-100 hover:bg-red-50 text-slate-600 hover:text-red-600 rounded-xl transition-colors shadow-sm" title="ยกเลิก/ย้ายลงถังขยะ">
                                        <i class="ph-bold ph-trash text-base"></i>
                                    </button>
                                ` : `
                                    <button type="button" onclick="confirmRestoreAlumni(${item.id}, '${escapeHTML(fullName)}')" class="p-2 bg-emerald-50 hover:bg-emerald-100 text-emerald-700 rounded-xl transition-colors shadow-sm" title="กู้คืนข้อมูล">
                                        <i class="ph-bold ph-arrow-counter-clockwise text-base"></i>
                                    </button>
                                    <button type="button" onclick="confirmPermanentDeleteAlumni(${item.id}, '${escapeHTML(fullName)}')" class="p-2 bg-rose-50 hover:bg-rose-100 text-rose-700 rounded-xl transition-colors shadow-sm" title="ลบถาวร">
                                        <i class="ph-bold ph-trash-simple text-base"></i>
                                    </button>
                                `}
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
        }

        // Render Pagination UI
        function renderPagination() {
            const rangeInfo = document.getElementById('page-range-info');
            const btnPrev = document.getElementById('btn-prev-page');
            const btnNext = document.getElementById('btn-next-page');
            const numbersContainer = document.getElementById('page-numbers-container');

            const startIdx = totalCount === 0 ? 0 : ((currentPage - 1) * pageLimit) + 1;
            const endIdx = Math.min(currentPage * pageLimit, totalCount);
            rangeInfo.textContent = `(${startIdx}-${endIdx} จาก ${totalCount.toLocaleString()})`;

            btnPrev.disabled = (currentPage <= 1);
            btnNext.disabled = (currentPage >= totalPages);

            let buttons = '';
            const maxVisible = 5;
            let startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
            let endPage = Math.min(totalPages, startPage + maxVisible - 1);

            if (endPage - startPage + 1 < maxVisible) {
                startPage = Math.max(1, endPage - maxVisible + 1);
            }

            for (let p = startPage; p <= endPage; p++) {
                if (p === currentPage) {
                    buttons += `<button type="button" class="w-8 h-8 rounded-xl bg-blue-600 text-white font-bold text-xs shadow-sm shadow-blue-500/30">${p}</button>`;
                } else {
                    buttons += `<button type="button" onclick="goToPage(${p})" class="w-8 h-8 rounded-xl bg-white hover:bg-slate-100 text-slate-700 font-semibold text-xs border border-slate-200 transition-colors">${p}</button>`;
                }
            }

            numbersContainer.innerHTML = buttons;
        }

        function goToPage(page) {
            if (page < 1 || page > totalPages) return;
            fetchAlumniList(page);
        }

        function changeLimit(newLimit) {
            pageLimit = parseInt(newLimit, 10);
            fetchAlumniList(1);
        }

        // Update Overview Cards
        function updateMetricCards(stats) {
            if (!stats) return;

            document.getElementById('stat-total-all').textContent = (stats.total_all || 0).toLocaleString();
            document.getElementById('stat-public-count').textContent = `เปิดเผย ${(stats.total_public || 0).toLocaleString()} คน`;

            const deletedCount = stats.total_deleted || 0;
            const statDeletedEl = document.getElementById('stat-deleted-count');
            if (statDeletedEl) {
                statDeletedEl.textContent = `ยกเลิก ${deletedCount.toLocaleString()} คน`;
            }
            const pillDeletedCountEl = document.getElementById('pill-deleted-count');
            if (pillDeletedCountEl) {
                pillDeletedCountEl.textContent = deletedCount.toLocaleString();
            }

            document.getElementById('stat-total-verified').textContent = (stats.total_verified || 0).toLocaleString();
            document.getElementById('stat-pending-count').textContent = `รอยืนยัน ${(stats.total_pending || 0).toLocaleString()} คน`;

            const totalWorking = (stats.total_employed || 0) + (stats.total_business || 0) + (stats.total_freelance || 0);
            document.getElementById('stat-total-working').textContent = totalWorking.toLocaleString();
            document.getElementById('stat-employed-breakdown').textContent = `ประจำ ${stats.total_employed || 0} | ธุรกิจ ${stats.total_business || 0} | ฟรีแลนซ์ ${stats.total_freelance || 0}`;

            document.getElementById('stat-total-mentors').textContent = (stats.total_mentors || 0).toLocaleString();
            document.getElementById('stat-total-vacancies').textContent = (stats.total_vacancies || 0).toLocaleString();
        }

        // Populate graduation year options
        function populateGradYearOptions(years) {
            const select = document.getElementById('filter-grad-year');
            const currentVal = select.value;
            if (select.children.length > 1) return; // Already populated

            if (years && Array.isArray(years)) {
                years.forEach(yr => {
                    const opt = document.createElement('option');
                    opt.value = yr;
                    opt.textContent = `พ.ศ. ${yr}`;
                    select.appendChild(opt);
                });
            }
            select.value = currentVal;
        }

        // Instant AJAX status toggle
        async function toggleStatus(id, field, isChecked) {
            const value = isChecked ? 1 : 0;
            const formData = new FormData();
            formData.append('action', 'adminToggleAlumniStatus');
            formData.append('id', id);
            formData.append('field', field);
            formData.append('value', value);
            formData.append('csrf_token', csrfToken);

            try {
                const res = await fetch('../../api/index.php?action=adminToggleAlumniStatus', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                const data = await res.json();

                if (!data.success) {
                    throw new Error(data.message || 'ไม่สามารถปรับสถานะได้');
                }

                // Show discreet toast
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 2000,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: data.message
                });

                // Update metric counters without full refresh
                if (field === 'is_public' || field === 'is_verified') {
                    // Soft reload stats in background
                    fetch('../../api/index.php?action=adminGetAlumniList&limit=1')
                        .then(r => r.json())
                        .then(d => { if (d.stats) updateMetricCards(d.stats); });
                }

            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message
                });
                fetchAlumniList(currentPage); // Revert switch visually
            }
        }

        function filterDeletedOnly() {
            const sel = document.getElementById('filter-status-deleted');
            if (sel) {
                sel.value = 'deleted';
                applyFilters();
            }
        }

        // Delete confirmation (Move to trash / Cancel)
        function confirmDeleteAlumni(id, name) {
            Swal.fire({
                title: 'ยืนยันยกเลิกข้อมูล?',
                html: `คุณต้องการยกเลิกและย้ายข้อมูลของ <b class="text-[#f15927]">${escapeHTML(name)}</b> ลงถังขยะหรือไม่?<br><span class="text-xs text-slate-500">(ข้อมูลจะไม่แสดงในทำเนียบสาธารณะ แต่สามารถกู้คืนได้)</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ยกเลิกและย้ายลงถังขยะ',
                cancelButtonText: 'ยกเลิก'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'adminDeleteAlumni');
                    formData.append('id', id);
                    formData.append('csrf_token', csrfToken);

                    try {
                        const res = await fetch('../../api/index.php?action=adminDeleteAlumni', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrfToken },
                            body: formData
                        });
                        const data = await res.json();

                        if (!data.success) {
                            throw new Error(data.message || 'ไม่สามารถยกเลิกข้อมูลได้');
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'ยกเลิกข้อมูลสำเร็จ',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });

                        fetchAlumniList(currentPage);

                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'เกิดข้อผิดพลาด',
                            text: err.message
                        });
                    }
                }
            });
        }

        // Restore confirmation
        function confirmRestoreAlumni(id, name) {
            Swal.fire({
                title: 'ยืนยันกู้คืนข้อมูล?',
                html: `คุณต้องการกู้คืนข้อมูลศิษย์เก่าของ <b class="text-[#f15927]">${escapeHTML(name)}</b> กลับมาแสดงผลหรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#10b981',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, กู้คืนข้อมูล',
                cancelButtonText: 'ยกเลิก'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'adminRestoreAlumni');
                    formData.append('id', id);
                    formData.append('csrf_token', csrfToken);

                    try {
                        const res = await fetch('../../api/index.php?action=adminRestoreAlumni', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrfToken },
                            body: formData
                        });
                        const data = await res.json();

                        if (!data.success) {
                            throw new Error(data.message || 'ไม่สามารถกู้คืนข้อมูลได้');
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'กู้คืนสำเร็จ',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });

                        fetchAlumniList(currentPage);

                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'เกิดข้อผิดพลาด',
                            text: err.message
                        });
                    }
                }
            });
        }

        // Permanent Delete confirmation
        function confirmPermanentDeleteAlumni(id, name) {
            Swal.fire({
                title: 'ยืนยันลบข้อมูลถาวร?',
                html: `การกระทำนี้จะลบข้อมูลของ <b class="text-red-600">${escapeHTML(name)}</b> ออกจากฐานข้อมูลอย่างถาวรและไม่สามารถกู้คืนได้!`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบถาวร',
                cancelButtonText: 'ยกเลิก'
            }).then(async (result) => {
                if (result.isConfirmed) {
                    const formData = new FormData();
                    formData.append('action', 'adminPermanentDeleteAlumni');
                    formData.append('id', id);
                    formData.append('csrf_token', csrfToken);

                    try {
                        const res = await fetch('../../api/index.php?action=adminPermanentDeleteAlumni', {
                            method: 'POST',
                            headers: { 'X-CSRF-TOKEN': csrfToken },
                            body: formData
                        });
                        const data = await res.json();

                        if (!data.success) {
                            throw new Error(data.message || 'ไม่สามารถลบถาวรได้');
                        }

                        Swal.fire({
                            icon: 'success',
                            title: 'ลบข้อมูลถาวรสำเร็จ',
                            text: data.message,
                            timer: 1500,
                            showConfirmButton: false
                        });

                        fetchAlumniList(currentPage);

                    } catch (err) {
                        Swal.fire({
                            icon: 'error',
                            title: 'เกิดข้อผิดพลาด',
                            text: err.message
                        });
                    }
                }
            });
        }

        // Filter handlers
        function debounceFilter() {
            clearTimeout(searchDebounceTimer);
            const val = document.getElementById('filter-search').value.trim();
            const btnClear = document.getElementById('btn-clear-search');
            if (val !== '') {
                btnClear.classList.remove('hidden');
            } else {
                btnClear.classList.add('hidden');
            }

            searchDebounceTimer = setTimeout(() => {
                fetchAlumniList(1);
            }, 350);
        }

        function clearSearchInput() {
            document.getElementById('filter-search').value = '';
            document.getElementById('btn-clear-search').classList.add('hidden');
            fetchAlumniList(1);
        }

        function applyFilters() {
            fetchAlumniList(1);
        }

        function togglePillFilter(filterKey) {
            pillFilters[filterKey] = !pillFilters[filterKey];
            const pillEl = document.getElementById(`pill-${filterKey.replace('can_', '').replace('has_', '')}`);
            if (pillEl) {
                if (pillFilters[filterKey]) {
                    pillEl.classList.add('bg-blue-50', 'border-blue-500', 'text-blue-700', 'shadow-sm');
                    pillEl.classList.remove('bg-white', 'text-slate-600');
                } else {
                    pillEl.classList.remove('bg-blue-50', 'border-blue-500', 'text-blue-700', 'shadow-sm');
                    pillEl.classList.add('bg-white', 'text-slate-600');
                }
            }
            fetchAlumniList(1);
        }

        function resetFilters() {
            document.getElementById('filter-search').value = '';
            document.getElementById('btn-clear-search').classList.add('hidden');
            document.getElementById('filter-work-status').value = '';
            document.getElementById('filter-major').value = '';
            document.getElementById('filter-grad-year').value = '';
            document.getElementById('filter-is-verified').value = 'all';
            if (document.getElementById('filter-status-deleted')) {
                document.getElementById('filter-status-deleted').value = 'active';
            }

            pillFilters = { can_mentor: false, has_job_vacancy: false, is_public: false };
            ['pill-mentor', 'pill-vacancy', 'pill-public'].forEach(id => {
                const el = document.getElementById(id);
                if (el) {
                    el.classList.remove('bg-blue-50', 'border-blue-500', 'text-blue-700', 'shadow-sm');
                    el.classList.add('bg-white', 'text-slate-600');
                }
            });

            fetchAlumniList(1);
        }

        // Export Excel with active filters
        function exportAlumniExcel() {
            const search = document.getElementById('filter-search').value.trim();
            const workStatus = document.getElementById('filter-work-status').value;
            const major = document.getElementById('filter-major').value;
            const gradYear = document.getElementById('filter-grad-year').value;
            const statusDeleted = document.getElementById('filter-status-deleted') ? document.getElementById('filter-status-deleted').value : 'active';

            const params = new URLSearchParams({
                search: search,
                work_status: workStatus,
                major: major,
                grad_year: gradYear,
                status_deleted: statusDeleted
            });

            window.location.href = `export.php?${params.toString()}`;
        }

        // Open Detail Modal
        async function openDetailModal(id) {
            const modal = document.getElementById('modal-detail');
            const card = document.getElementById('modal-detail-card');
            const container = document.getElementById('modal-detail-content');

            container.innerHTML = `
                <div class="py-12 text-center">
                    <i class="ph-duotone ph-circle-notch animate-spin text-4xl text-blue-500 mb-2"></i>
                    <p class="text-sm font-semibold text-slate-500">กำลังดึงข้อมูล...</p>
                </div>
            `;

            modal.classList.remove('hidden');
            setTimeout(() => { card.classList.add('modal-enter-active'); }, 10);

            try {
                const res = await fetch(`../../api/index.php?action=adminGetAlumniDetail&id=${id}`);
                const data = await res.json();

                if (!data.success || !data.data) {
                    throw new Error(data.message || 'ไม่พบข้อมูลศิษย์เก่า');
                }

                const item = data.data;
                const prefixStr = item.prefix ? `${item.prefix}` : '';
                const fullName = `${prefixStr}${item.first_name || ''} ${item.last_name || ''}`.trim() || 'ไม่ระบุชื่อ';
                const statuses = (item.work_status || 'employed').split(',').map(s => s.trim()).filter(Boolean);
                const statusBadgesHtml = statuses.map(st => {
                    const sm = STATUS_MAP[st] || STATUS_MAP.employed;
                    return `<span class="px-3 py-1 rounded-full text-xs font-semibold border ${sm.bg}"><i class="ph-bold ${sm.icon} mr-1"></i>${sm.label}</span>`;
                }).join(' ');

                let photoSrc = '../../assets/images/default-avatar.png';
                if (item.display_image) {
                    photoSrc = item.display_image.startsWith('http') ? item.display_image : `../../uploads/profiles/${item.display_image}`;
                }

                // Render detail content
                container.innerHTML = `
                    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-5 pb-6 border-b border-slate-100">
                        <div class="w-24 h-24 rounded-3xl bg-slate-100 border border-slate-200 overflow-hidden shadow-md shrink-0 relative">
                            <img src="${escapeHTML(photoSrc)}" alt="${escapeHTML(fullName)}" class="w-full h-full object-cover" onerror="this.onerror=null;this.src='https://ui-avatars.com/api/?name=${encodeURIComponent(fullName)}&background=3b82f6&color=fff';">
                        </div>
                        <div class="flex-1 text-center sm:text-left">
                            <div class="flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                                <h3 class="text-xl font-black text-slate-900">${escapeHTML(fullName)}</h3>
                                ${item.nickname ? `<span class="text-sm text-slate-500 font-medium">(${escapeHTML(item.nickname)})</span>` : ''}
                                ${item.is_verified == 1 ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700 flex items-center gap-1"><i class="ph-fill ph-check-circle"></i> ยืนยันแล้ว</span>' : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">รอยืนยัน</span>'}
                            </div>
                            <p class="text-xs text-blue-600 font-bold mt-1">
                                <span>รหัส: ${escapeHTML(item.student_id)} ${item.batch_gen ? `(${escapeHTML(item.batch_gen)})` : ''} • ${escapeHTML(item.major || 'คณะเทคโนโลยีดิจิทัล')}</span>
                                ${item.citizen_id ? `<span class="inline-flex items-center gap-1 text-slate-600 font-mono text-[11px] bg-slate-100 border border-slate-200 px-2 py-0.5 rounded-md ml-2 font-semibold"><i class="ph-bold ph-identification-card text-slate-400"></i> เลขบัตร: ${escapeHTML(item.citizen_id)}</span>` : ''}
                            </p>
                            <p class="text-xs text-slate-400 mt-0.5">หลักสูตร: ${escapeHTML(item.program_type || 'ภาคปกติ')} | สำเร็จการศึกษา: พ.ศ. ${escapeHTML(item.grad_year || '-')}</p>
                            ${item.higher_education ? `<p class="text-xs text-indigo-600 font-medium mt-1 flex items-center gap-1"><i class="ph-bold ph-graduation-cap"></i> ศึกษาต่อ: ${escapeHTML(item.higher_education)}</p>` : ''}
                            
                            <div class="mt-3 flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                                ${statusBadgesHtml}
                                ${item.can_mentor == 1 ? '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-amber-50 text-amber-700 border border-amber-200"><i class="ph-fill ph-hand-heart text-amber-500 mr-1"></i>ยินดีเป็น Mentor</span>' : ''}
                                ${item.can_speaker == 1 ? '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-200"><i class="ph-fill ph-microphone-stage text-sky-500 mr-1"></i>ยินดีเป็นวิทยากร</span>' : ''}
                                ${item.has_job_vacancy == 1 ? '<span class="px-3 py-1 rounded-full text-xs font-semibold bg-purple-50 text-purple-700 border border-purple-200"><i class="ph-fill ph-buildings text-purple-500 mr-1"></i>มีตำแหน่งงานว่าง</span>' : ''}
                            </div>
                        </div>
                    </div>

                    <!-- Career Details -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">ข้อมูลอาชีพและการทำงาน</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                                <span class="text-xs text-slate-400 block mb-0.5">ตำแหน่งงาน / สายอาชีพ</span>
                                <span class="font-bold text-slate-800">${escapeHTML(item.position || '-')}</span>
                                ${item.career_field ? `<span class="block text-[11px] text-blue-600 mt-0.5">กลุ่มสายงาน: ${escapeHTML(item.career_field)}</span>` : ''}
                            </div>
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                                <span class="text-xs text-slate-400 block mb-0.5">หน่วยงาน / บริษัท</span>
                                <span class="font-bold text-slate-800">${escapeHTML(item.company || '-')}</span>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                                <span class="text-xs text-slate-400 block mb-0.5">จังหวัด & รูปแบบการทำงาน</span>
                                <span class="font-bold text-slate-800">${escapeHTML(item.work_province || '-')} ${item.work_mode ? `(${escapeHTML(item.work_mode)})` : ''}</span>
                                ${item.experience_years ? `<span class="block text-[11px] text-slate-500 mt-0.5">ประสบการณ์: ${escapeHTML(item.experience_years)}</span>` : ''}
                            </div>
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                                <span class="text-xs text-slate-400 block mb-0.5">ช่วงเงินเดือน / รายได้ (ความลับ)</span>
                                <span class="font-bold text-slate-800">${escapeHTML(item.salary_range || 'ไม่ระบุ')}</span>
                            </div>
                            ${(item.company_lat && item.company_lng) ? `
                                <div class="p-3 bg-blue-50/70 rounded-2xl border border-blue-100 flex items-center justify-between flex-wrap gap-2 sm:col-span-2">
                                    <div>
                                        <span class="text-xs text-blue-600 font-semibold block mb-0.5 flex items-center gap-1">
                                            <i class="ph-bold ph-map-pin text-rose-500"></i> พิกัดที่ตั้งบริษัท / สถานที่ทำงาน (Lat, Lng)
                                        </span>
                                        <span class="font-mono text-sm text-slate-800 font-bold">${escapeHTML(item.company_lat)}, ${escapeHTML(item.company_lng)}</span>
                                    </div>
                                    <a href="https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(item.company_lat + ',' + item.company_lng)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-sm transition-all">
                                        <i class="ph-bold ph-arrow-square-out"></i> เปิดดูบน Google Maps
                                    </a>
                                </div>
                            ` : ''}
                        </div>
                        ${item.skills ? `
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100">
                                <span class="text-xs text-slate-400 block mb-1">ทักษะและความเชี่ยวชาญ</span>
                                <div class="flex flex-wrap gap-1.5">
                                    ${item.skills.split(',').map(s => `<span class="px-2.5 py-0.5 bg-white border border-slate-200 text-slate-700 rounded-lg text-xs font-medium">${escapeHTML(s.trim())}</span>`).join('')}
                                </div>
                            </div>
                        ` : ''}
                        ${item.achievements ? `
                            <div class="p-3 bg-amber-50/50 rounded-2xl border border-amber-100">
                                <span class="text-xs text-amber-700 font-bold block mb-0.5"><i class="ph-fill ph-trophy mr-1"></i>ผลงานเด่น / รางวัล / ใบรับรองวิชาชีพ</span>
                                <p class="text-sm text-slate-800">${escapeHTML(item.achievements)}</p>
                            </div>
                        ` : ''}
                        ${item.mentor_topics ? `
                            <div class="p-3 bg-amber-50/50 rounded-2xl border border-amber-100">
                                <span class="text-xs text-amber-700 font-bold block mb-0.5"><i class="ph-fill ph-hand-heart mr-1"></i>หัวข้อที่ยินดีให้คำปรึกษา (Mentor Topics)</span>
                                <p class="text-sm text-slate-800">${escapeHTML(item.mentor_topics)}</p>
                            </div>
                        ` : ''}
                    </div>

                    <!-- Quote -->
                    ${item.alumni_quote ? `
                        <div class="p-4 rounded-2xl bg-gradient-to-r from-blue-50/70 to-indigo-50/70 border border-blue-100">
                            <span class="text-xs font-bold text-blue-600 block mb-1 flex items-center gap-1">
                                <i class="ph-fill ph-chat-centered-text"></i> ข้อความฝากถึงน้องๆ
                            </span>
                            <p class="text-sm text-slate-700 italic">“${escapeHTML(item.alumni_quote)}”</p>
                        </div>
                    ` : ''}

                    <!-- Job Vacancy Detail -->
                    ${item.has_job_vacancy == 1 && item.job_vacancy_detail ? `
                        <div class="p-4 rounded-2xl bg-purple-50/70 border border-purple-100">
                            <span class="text-xs font-bold text-purple-700 block mb-1 flex items-center gap-1">
                                <i class="ph-bold ph-briefcase"></i> รายละเอียดตำแหน่งงานว่างที่แนะนำ
                            </span>
                            <p class="text-sm text-slate-800 whitespace-pre-line">${escapeHTML(item.job_vacancy_detail)}</p>
                        </div>
                    ` : ''}

                    <!-- Contact Details -->
                    <div class="space-y-3">
                        <h4 class="text-xs font-bold text-slate-400 uppercase tracking-wider">ช่องทางการติดต่อ</h4>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center gap-3">
                                <i class="ph-bold ph-phone text-emerald-600 text-lg"></i>
                                <div>
                                    <span class="text-xs text-slate-400 block">เบอร์โทรศัพท์</span>
                                    <span class="font-bold text-slate-800">${escapeHTML(item.contact_phone || '-')}</span>
                                </div>
                            </div>
                            <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center gap-3">
                                <i class="ph-bold ph-envelope text-blue-600 text-lg"></i>
                                <div>
                                    <span class="text-xs text-slate-400 block">อีเมล</span>
                                    <span class="font-bold text-slate-800">${escapeHTML(item.contact_email || '-')}</span>
                                </div>
                            </div>
                            ${item.address ? `
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-start gap-3 sm:col-span-2">
                                    <i class="ph-bold ph-house-line text-[#f15927] text-lg mt-0.5 shrink-0"></i>
                                    <div>
                                        <span class="text-xs text-slate-400 block">ที่อยู่ปัจจุบัน / ที่อยู่ติดต่อได้ (ความลับเฉพาะคณะ • PDPA)</span>
                                        <span class="font-bold text-slate-800 whitespace-pre-line">${escapeHTML(item.address)}</span>
                                    </div>
                                </div>
                            ` : ''}
                            ${item.portfolio_url ? `
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center gap-3">
                                    <i class="ph-bold ph-globe text-indigo-600 text-lg"></i>
                                    <div class="min-w-0">
                                        <span class="text-xs text-slate-400 block">Portfolio / GitHub</span>
                                        <a href="${escapeHTML(item.portfolio_url.startsWith('http') ? item.portfolio_url : 'https://' + item.portfolio_url)}" target="_blank" rel="noopener noreferrer" class="font-bold text-indigo-600 hover:underline truncate block">${escapeHTML(item.portfolio_url)}</a>
                                    </div>
                                </div>
                            ` : ''}
                            ${item.social_linkedin ? `
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center gap-3">
                                    <i class="ph-bold ph-linkedin-logo text-blue-700 text-lg"></i>
                                    <div class="min-w-0">
                                        <span class="text-xs text-slate-400 block">LinkedIn</span>
                                        <a href="${escapeHTML(item.social_linkedin.startsWith('http') ? item.social_linkedin : 'https://' + item.social_linkedin)}" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:underline truncate block">${escapeHTML(item.social_linkedin)}</a>
                                    </div>
                                </div>
                            ` : ''}
                            ${item.social_facebook ? `
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center gap-3">
                                    <i class="ph-bold ph-facebook-logo text-blue-600 text-lg"></i>
                                    <div class="min-w-0">
                                        <span class="text-xs text-slate-400 block">Facebook</span>
                                        <a href="${escapeHTML(item.social_facebook.startsWith('http') ? item.social_facebook : 'https://' + item.social_facebook)}" target="_blank" rel="noopener noreferrer" class="font-bold text-blue-600 hover:underline truncate block">${escapeHTML(item.social_facebook)}</a>
                                    </div>
                                </div>
                            ` : ''}
                            ${item.social_line ? `
                                <div class="p-3 bg-slate-50 rounded-2xl border border-slate-100 flex items-center gap-3">
                                    <i class="ph-bold ph-chat-circle-dots text-emerald-500 text-lg"></i>
                                    <div>
                                        <span class="text-xs text-slate-400 block">LINE ID</span>
                                        <span class="font-bold text-slate-800">${escapeHTML(item.social_line)}</span>
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                `;

                // Set edit button handler
                document.getElementById('btn-edit-from-detail').onclick = () => {
                    closeModal('modal-detail');
                    openEditAlumniModal(item.id);
                };

            } catch (err) {
                container.innerHTML = `<div class="p-8 text-center text-red-500">${escapeHTML(err.message)}</div>`;
            }
        }

        function formatEditBatchGenString(code, batch) {
            const parts = [];
            const cleanCode = (code || '').trim();
            const cleanBatch = (batch || '').trim();
            if (cleanCode) {
                const bareCode = cleanCode.replace(/^รหัส\s*/i, '').trim();
                parts.push(`รหัส ${bareCode}`);
            }
            if (cleanBatch) {
                const bareBatch = cleanBatch.replace(/^รุ่น(?:ที่)?\s*/i, '').trim();
                parts.push(`รุ่นที่ ${bareBatch}`);
            }
            return parts.join(' ');
        }

        function syncEditBatchGenInputs() {
            const codeEl = document.getElementById('edit-student-code');
            const batchEl = document.getElementById('edit-batch-number');
            const hiddenEl = document.getElementById('edit-batch-gen');
            if (codeEl && batchEl && hiddenEl) {
                hiddenEl.value = formatEditBatchGenString(codeEl.value, batchEl.value);
            }
        }

        function parseAndSetEditBatchGen(batchGenStr) {
            const codeEl = document.getElementById('edit-student-code');
            const batchEl = document.getElementById('edit-batch-number');
            const hiddenEl = document.getElementById('edit-batch-gen');
            if (!codeEl || !batchEl || !hiddenEl) return;

            if (!batchGenStr) {
                codeEl.value = '';
                batchEl.value = '';
                hiddenEl.value = '';
                return;
            }

            const str = String(batchGenStr).trim();
            hiddenEl.value = str;

            let extractedCode = '';
            let extractedBatch = '';

            const codeMatch = str.match(/(?:รหัส|code)\s*[:.-]?\s*([A-Za-z0-9/_-]+)/i);
            if (codeMatch) extractedCode = codeMatch[1].trim();

            const batchMatch = str.match(/(?:รุ่น|batch)(?:ที่)?\s*[:.-]?\s*([A-Za-z0-9/_-]+)/i);
            if (batchMatch) extractedBatch = batchMatch[1].trim();

            if (!codeMatch && !batchMatch) {
                if (/^\d{2}$/.test(str)) {
                    extractedCode = str;
                } else {
                    extractedCode = str;
                }
            }

            codeEl.value = extractedCode;
            batchEl.value = extractedBatch;
            hiddenEl.value = formatEditBatchGenString(extractedCode, extractedBatch) || str;
        }

        // Open Add Alumni Modal
        function openAddAlumniModal() {
            document.getElementById('form-alumni').reset();
            parseAndSetEditBatchGen('');
            document.getElementById('edit-id').value = '';
            document.getElementById('edit-modal-title').textContent = 'เพิ่มข้อมูลศิษย์เก่าใหม่';
            document.getElementById('edit-modal-icon').className = 'ph-bold ph-plus';
            document.getElementById('edit-student-id').readOnly = false;
            document.getElementById('edit-is-public').checked = true;
            document.getElementById('edit-is-verified').checked = true;
            if (document.getElementById('edit-alumni-role')) {
                document.getElementById('edit-alumni-role').value = '';
            }
            if (document.getElementById('edit-citizen-id')) {
                document.getElementById('edit-citizen-id').value = '';
            }
            document.getElementById('box-edit-job-vacancy-detail').classList.add('hidden');
            document.getElementById('edit-company-lat').value = '';
            document.getElementById('edit-company-lng').value = '';

            const modal = document.getElementById('modal-edit');
            const card = document.getElementById('modal-edit-card');
            modal.classList.remove('hidden');
            setTimeout(() => { card.classList.add('modal-enter-active'); }, 10);
        }

        // Open Edit Alumni Modal
        async function openEditAlumniModal(id) {
            document.getElementById('form-alumni').reset();
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-modal-title').textContent = 'แก้ไขข้อมูลศิษย์เก่า';
            document.getElementById('edit-modal-icon').className = 'ph-bold ph-note-pencil';

            const modal = document.getElementById('modal-edit');
            const card = document.getElementById('modal-edit-card');
            modal.classList.remove('hidden');
            setTimeout(() => { card.classList.add('modal-enter-active'); }, 10);

            try {
                const res = await fetch(`../../api/index.php?action=adminGetAlumniDetail&id=${id}`);
                const data = await res.json();

                if (!data.success || !data.data) {
                    throw new Error(data.message || 'ไม่สามารถโหลดข้อมูลศิษย์เก่าได้');
                }

                const d = data.data;
                document.getElementById('edit-student-id').value = d.student_id || '';
                if (document.getElementById('edit-citizen-id')) {
                    document.getElementById('edit-citizen-id').value = d.citizen_id || '';
                }
                document.getElementById('edit-prefix').value = d.prefix || '';
                document.getElementById('edit-first-name').value = d.first_name || '';
                document.getElementById('edit-last-name').value = d.last_name || '';
                document.getElementById('edit-nickname').value = d.nickname || '';
                document.getElementById('edit-major').value = d.major || 'คณะเทคโนโลยีดิจิทัล';
                document.getElementById('edit-program-type').value = d.program_type || 'ภาคปกติ';
                parseAndSetEditBatchGen(d.batch_gen || '');
                document.getElementById('edit-grad-year').value = d.grad_year || '';
                document.getElementById('edit-higher-education').value = d.higher_education || '';
                document.getElementById('edit-address').value = d.address || '';

                const editStatuses = (d.work_status || 'employed').split(',').map(s => s.trim());
                document.querySelectorAll('#box-edit-work-status input[name="work_status[]"]').forEach(cb => {
                    cb.checked = editStatuses.includes(cb.value);
                });
                document.getElementById('edit-career-field').value = d.career_field || '';
                document.getElementById('edit-company').value = d.company || '';
                document.getElementById('edit-position').value = d.position || '';
                document.getElementById('edit-work-province').value = d.work_province || '';
                document.getElementById('edit-work-mode').value = d.work_mode || '';
                document.getElementById('edit-experience-years').value = d.experience_years || '';
                document.getElementById('edit-company-lat').value = d.company_lat || '';
                document.getElementById('edit-company-lng').value = d.company_lng || '';
                document.getElementById('edit-salary-range').value = d.salary_range || '';
                document.getElementById('edit-skills').value = d.skills || '';
                document.getElementById('edit-portfolio-url').value = d.portfolio_url || '';
                document.getElementById('edit-achievements').value = d.achievements || '';

                document.getElementById('edit-can-mentor').checked = (d.can_mentor == 1);
                document.getElementById('edit-can-speaker').checked = (d.can_speaker == 1);
                document.getElementById('edit-mentor-topics').value = d.mentor_topics || '';
                document.getElementById('edit-has-job-vacancy').checked = (d.has_job_vacancy == 1);
                document.getElementById('edit-job-vacancy-detail').value = d.job_vacancy_detail || '';
                toggleJobVacancyDetail();

                document.getElementById('edit-alumni-quote').value = d.alumni_quote || '';
                document.getElementById('edit-contact-phone').value = d.contact_phone || '';
                document.getElementById('edit-contact-email').value = d.contact_email || '';
                document.getElementById('edit-social-linkedin').value = d.social_linkedin || '';
                document.getElementById('edit-social-facebook').value = d.social_facebook || '';
                document.getElementById('edit-social-line').value = d.social_line || '';

                document.getElementById('edit-is-public').checked = (d.is_public == 1);
                document.getElementById('edit-is-verified').checked = (d.is_verified == 1);
                if (document.getElementById('edit-alumni-role')) {
                    document.getElementById('edit-alumni-role').value = d.alumni_role || '';
                }

            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message
                });
                closeModal('modal-edit');
            }
        }

        // Toggle job vacancy detail input visibility
        function toggleJobVacancyDetail() {
            const isChecked = document.getElementById('edit-has-job-vacancy').checked;
            const box = document.getElementById('box-edit-job-vacancy-detail');
            if (isChecked) {
                box.classList.remove('hidden');
            } else {
                box.classList.add('hidden');
            }
        }

        // Save Alumni Form submission
        async function saveAlumniForm(e) {
            e.preventDefault();
            const btn = document.getElementById('btn-save-alumni');
            const originalText = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = `<i class="ph-duotone ph-circle-notch animate-spin text-lg"></i> <span>กำลังบันทึก...</span>`;

            syncEditBatchGenInputs();
            const form = document.getElementById('form-alumni');
            const formData = new FormData(form);
            formData.append('action', 'adminSaveAlumni');
            formData.append('csrf_token', csrfToken);
            formData.set('batch_gen', document.getElementById('edit-batch-gen')?.value || '');
            formData.set('student_code', document.getElementById('edit-student-code')?.value || '');
            formData.set('batch_number', document.getElementById('edit-batch-number')?.value || '');

            try {
                const res = await fetch('../../api/index.php?action=adminSaveAlumni', {
                    method: 'POST',
                    headers: { 'X-CSRF-TOKEN': csrfToken },
                    body: formData
                });
                const data = await res.json();

                if (!data.success) {
                    throw new Error(data.message || 'ไม่สามารถบันทึกข้อมูลได้');
                }

                Swal.fire({
                    icon: 'success',
                    title: 'บันทึกข้อมูลสำเร็จ',
                    text: data.message,
                    timer: 1500,
                    showConfirmButton: false
                });

                closeModal('modal-edit');
                fetchAlumniList(currentPage);

            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = originalText;
            }
        }

        // Modal utility
        function closeModal(modalId) {
            const modal = document.getElementById(modalId);
            const card = document.getElementById(`${modalId}-card`);
            card.classList.remove('modal-enter-active');
            card.classList.add('modal-exit-active');
            setTimeout(() => {
                modal.classList.add('hidden');
                card.classList.remove('modal-exit-active');
            }, 200);
        }

        // Admin Location utilities
        function getAdminCurrentLocation() {
            if (!navigator.geolocation) {
                Swal.fire('แจ้งเตือน', 'เบราว์เซอร์ไม่รองรับ Geolocation', 'info');
                return;
            }
            navigator.geolocation.getCurrentPosition(
                pos => {
                    const lat = pos.coords.latitude.toFixed(6);
                    const lng = pos.coords.longitude.toFixed(6);
                    document.getElementById('edit-company-lat').value = lat;
                    document.getElementById('edit-company-lng').value = lng;
                    Swal.fire({
                        icon: 'success',
                        title: 'ดึงพิกัดสำเร็จ',
                        text: `${lat}, ${lng}`,
                        timer: 1200,
                        showConfirmButton: false
                    });
                },
                err => {
                    Swal.fire('แจ้งเตือน', 'ไม่สามารถเข้าถึงพิกัดได้ กรุณาอนุญาต Location บนเบราว์เซอร์', 'warning');
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        function previewAdminCompanyMap() {
            const lat = document.getElementById('edit-company-lat')?.value.trim();
            const lng = document.getElementById('edit-company-lng')?.value.trim();
            const comp = document.getElementById('edit-company')?.value.trim();
            const prov = document.getElementById('edit-work-province')?.value.trim();

            if (lat && lng) {
                window.open(`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(lat + ',' + lng)}`, '_blank');
            } else if (comp) {
                const query = prov ? `${comp} ${prov}` : comp;
                window.open(`https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(query)}`, '_blank');
            } else {
                window.open('https://www.google.com/maps', '_blank');
            }
        }

        // Helper: Escape HTML string
        function escapeHTML(str) {
            if (str === null || str === undefined) return '';
            return String(str).replace(/[&<>'"`]/g, function (tag) {
                var charsToReplace = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;', '`': '&#x60;' };
                return charsToReplace[tag] || tag;
            });
        }
    </script>
</body>
</html>

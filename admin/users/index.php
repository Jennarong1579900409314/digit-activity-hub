<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

$perms = $_SESSION['admin_permissions'] ?? [];
$is_super = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
if (!$is_super && !empty($perms) && !in_array('all', $perms) && !in_array('settings', $perms)) {
    header("Location: ../dashboard.php");
    exit;
}

require_once __DIR__ . '/../../includes/admin_usage_log.php';
$isRootDeveloper = admin_usage_log_is_root_developer();
$usageLogUnlocked = $isRootDeveloper && admin_usage_log_is_unlocked();
$initialTab = ($isRootDeveloper && isset($_GET['tab']) && $_GET['tab'] === 'history') ? 'history' : 'users';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการผู้ใช้และสิทธิ์การเข้าถึง | DIGIT.ADMIN</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= time() ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600&display=swap');
        body { 
            font-family: 'Prompt', sans-serif; 
            background-color: #f8fafc;
            font-weight: 300;
        }
        /* Custom scrollbar for permission list & horizontal table */
        .custom-perm-scroll::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        .custom-perm-scroll::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 8px;
        }
        .custom-perm-scroll::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 8px;
        }
        .custom-perm-scroll::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
        /* Developer Usage History Tab & Components */
        .dev-tab-bar {
            display: inline-flex;
            align-items: center;
            gap: 0.375rem;
            padding: 0.3rem;
            background: #eef2f6;
            border: 1px solid #e2e8f0;
            border-radius: 0.9rem;
            flex-wrap: wrap;
        }
        .dev-tab-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            padding: 0.5rem 0.95rem;
            border-radius: 0.65rem;
            font-size: 0.8125rem;
            font-weight: 400;
            color: #475569;
            background: transparent;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.18s ease;
        }
        .dev-tab-btn:hover {
            color: #0f172a;
            background: rgba(255,255,255,0.65);
        }
        .dev-tab-btn.is-active {
            background: #ffffff;
            color: #1d4ed8;
            border-color: #dbeafe;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.08);
            font-weight: 500;
        }
        .dev-tab-btn.is-active-dev {
            background: #ffffff;
            color: #6d28d9;
            border-color: #ddd6fe;
            box-shadow: 0 1px 3px rgba(109, 40, 217, 0.12);
            font-weight: 500;
        }
        .dev-user-chip {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.35rem 0.75rem;
            border-radius: 9999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 0.75rem;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .dev-user-chip:hover {
            border-color: #a78bfa;
            background: #f5f3ff;
            color: #5b21b6;
        }
        .dev-user-chip.is-selected {
            border-color: #7c3aed;
            background: #7c3aed;
            color: #ffffff;
            box-shadow: 0 2px 6px rgba(124, 58, 237, 0.25);
        }
        .dev-user-chip .chip-count {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.6875rem;
            padding: 0.05rem 0.4rem;
            border-radius: 9999px;
            background: #f1f5f9;
            color: #475569;
        }
        .dev-user-chip.is-selected .chip-count {
            background: rgba(255,255,255,0.22);
            color: #ffffff;
        }
        .dev-event-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.18rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.6875rem;
            font-weight: 500;
            white-space: nowrap;
            border: 1px solid transparent;
        }
        .dev-event-login { background: #ecfdf5; color: #047857; border-color: #a7f3d0; }
        .dev-event-logout { background: #f1f5f9; color: #475569; border-color: #cbd5e1; }
        .dev-event-page_view { background: #eff6ff; color: #1d4ed8; border-color: #bfdbfe; }
        .dev-event-api_action { background: #f5f3ff; color: #6d28d9; border-color: #ddd6fe; }
        .dev-event-form_submit { background: #fffbeb; color: #b45309; border-color: #fde68a; }
        .dev-pin-card {
            max-width: 460px;
            margin: 1.5rem auto;
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 1.25rem;
            padding: 2rem 1.75rem;
            box-shadow: 0 10px 30px -12px rgba(15, 23, 42, 0.12);
            text-align: center;
        }
        .dev-pin-input {
            width: 100%;
            text-align: center;
            letter-spacing: 0.45em;
            font-size: 1.35rem;
            font-weight: 600;
            padding: 0.75rem 2.75rem;
            border-radius: 0.85rem;
            border: 1.5px solid #cbd5e1;
            background: #f8fafc;
            color: #0f172a;
            outline: none;
            transition: all 0.18s ease;
        }
        .dev-pin-input:focus {
            background: #ffffff;
            border-color: #7c3aed;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.14);
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-700 font-light antialiased">
    <?php include '../../includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col overflow-hidden relative">
        <!-- Mobile Header Bar -->
        <header class="md:hidden bg-slate-900 text-white p-4 flex justify-between items-center z-30">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-lg font-normal text-white tracking-wide">DIGIT<span class="text-blue-400">.ADMIN</span></h1>
            </div>
            <a href="../logout.php" class="p-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg transition-colors" title="ออกจากระบบ">
                <i class="ph-bold ph-sign-out text-lg"></i>
            </a>
        </header>

        <!-- Main Content Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3.5 sm:p-5 md:p-6 lg:p-8 2xl:p-10 bg-[#f8fafc]">
            <div class="w-full max-w-7xl 2xl:max-w-[1720px] mx-auto space-y-4 sm:space-y-6">

                <!-- Header & Action Bar -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 pb-4 border-b border-slate-200/80">
                    <div>
                        <!-- Breadcrumbs -->
                        <nav class="flex items-center gap-1.5 sm:gap-2 text-[11px] sm:text-xs font-light text-slate-400 mb-1 sm:mb-1.5 flex-wrap" aria-label="Breadcrumb">
                            <a href="../dashboard.php" class="hover:text-blue-600 transition-colors">Admin Dashboard</a>
                            <i class="ph-bold ph-caret-right text-[10px]"></i>
                            <a href="../settings/" class="hover:text-blue-600 transition-colors">การตั้งค่าระบบ</a>
                            <i class="ph-bold ph-caret-right text-[10px]"></i>
                            <span class="text-slate-700 font-normal">จัดการผู้ใช้และสิทธิ์</span>
                        </nav>
                        <h1 class="text-xl sm:text-2xl lg:text-3xl font-normal text-slate-900 tracking-tight flex items-center gap-2 sm:gap-2.5">
                            <span class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-blue-50 text-blue-600 border border-blue-200/80 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                <i class="ph-fill ph-user-gear"></i>
                            </span>
                            <span>จัดการผู้ใช้และสิทธิ์การเข้าถึง</span>
                        </h1>
                        <p class="text-xs sm:text-sm text-slate-500 font-light mt-1">
                            เพิ่ม แก้ไข ลบ และกำหนดสิทธิ์การเข้าถึงเมนูต่างๆ ของผู้ดูแลระบบอย่างโปร่งใส ปลอดภัย
                        </p>
                    </div>

                    <!-- Search & Add User Button Controls -->
                    <div id="usersHeaderControls" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2 sm:gap-2.5 w-full lg:w-auto">
                        <div class="relative flex-1 sm:w-56 md:w-64 xl:w-72 2xl:w-80">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                            <input type="text" id="userSearch" placeholder="ค้นหาชื่อ, username, อีเมล..." 
                                class="w-full pl-9 pr-8 py-2 rounded-xl border border-slate-200 bg-white shadow-2xs font-light text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                            <button type="button" id="clearSearchBtn" onclick="clearSearch()" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 text-sm">
                                <i class="ph-bold ph-x-circle"></i>
                            </button>
                        </div>

                        <select id="roleFilter" onchange="renderUsers()" class="w-full sm:w-auto px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-light text-slate-700 outline-none focus:border-blue-500 transition-colors shadow-2xs cursor-pointer">
                            <option value="">ทุกบทบาท (All Roles)</option>
                            <option value="superadmin">Super Admin</option>
                            <option value="admin">Admin ทั่วไป</option>
                        </select>

                        <select id="statusFilter" onchange="renderUsers()" class="w-full sm:w-auto px-3 py-2 rounded-xl border border-slate-200 bg-white text-xs sm:text-sm font-light text-slate-700 outline-none focus:border-blue-500 transition-colors shadow-2xs cursor-pointer">
                            <option value="">ทุกสถานะ (All Status)</option>
                            <option value="active">เปิดใช้งาน (Active)</option>
                            <option value="suspended">ระงับการใช้งาน (Suspended)</option>
                        </select>

                        <button type="button" onclick="openUserForm()" class="w-full sm:w-auto justify-center px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl font-normal text-xs sm:text-sm shadow-xs transition-colors flex items-center gap-1.5 shrink-0 cursor-pointer">
                            <i class="ph-bold ph-user-plus text-base"></i>
                            <span>เพิ่มผู้ใช้ใหม่</span>
                        </button>
                    </div>
                </div>

                <?php if ($isRootDeveloper): ?>
                <!-- Section Navigation Tabs: บัญชีผู้ใช้ vs เก็บประวัติการใช้งานรายไอดี (เฉพาะไอดี D.crru เท่านั้น) -->
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="dev-tab-bar" role="tablist">
                        <button type="button" id="tabBtnUsers" onclick="switchUsersTab('users')" class="dev-tab-btn is-active" role="tab">
                            <i class="ph-fill ph-users text-base"></i>
                            <span>รายการบัญชีผู้ใช้</span>
                        </button>
                        <button type="button" id="tabBtnHistory" onclick="switchUsersTab('history')" class="dev-tab-btn" role="tab">
                            <i class="ph-fill ph-clock-counter-clockwise text-base"></i>
                            <span>เก็บประวัติการใช้งาน (รายไอดี)</span>
                            <span id="historyLockBadge" class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium <?= $usageLogUnlocked ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-purple-50 text-purple-700 border border-purple-200' ?>">
                                <i class="ph-bold <?= $usageLogUnlocked ? 'ph-lock-open' : 'ph-lock-key' ?>"></i>
                                <span><?= $usageLogUnlocked ? 'ปลดล็อกแล้ว' : 'รหัสผู้พัฒนา' ?></span>
                            </span>
                        </button>
                    </div>

                    <div id="historyUnlockedQuickBar" class="<?= $usageLogUnlocked ? 'flex' : 'hidden' ?> items-center gap-2">
                        <button type="button" onclick="lockUsageLogs()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-100 text-slate-600 border border-slate-200 text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors shadow-2xs" title="ล็อกหน้าประวัติการใช้งานกลับทันที">
                            <i class="ph-bold ph-lock-simple text-sm"></i>
                            <span>ล็อกหน้าประวัติ</span>
                        </button>
                    </div>
                </div>
                <?php endif; ?>

                <!-- TAB 1: USERS MANAGEMENT SECTION -->
                <div id="usersMainSection" class="space-y-4 sm:space-y-6">

                <!-- Statistical Summary Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5 2xl:gap-5">
                    <div class="p-3.5 sm:p-4 2xl:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                        <div>
                            <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">ผู้ใช้ทั้งหมด</span>
                            <span id="statTotalUsers" class="text-xl sm:text-2xl 2xl:text-3xl font-normal text-slate-900 mt-0.5 block font-mono">-</span>
                        </div>
                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-11 2xl:h-11 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0">
                            <i class="ph-fill ph-users"></i>
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 2xl:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                        <div>
                            <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">Super Admin</span>
                            <span id="statSuperAdmins" class="text-xl sm:text-2xl 2xl:text-3xl font-normal text-amber-700 mt-0.5 block font-mono">-</span>
                        </div>
                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-11 2xl:h-11 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0">
                            <i class="ph-fill ph-crown"></i>
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 2xl:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                        <div>
                            <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">Admin ประจำสายงาน</span>
                            <span id="statStandardAdmins" class="text-xl sm:text-2xl 2xl:text-3xl font-normal text-slate-800 mt-0.5 block font-mono">-</span>
                        </div>
                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-11 2xl:h-11 rounded-xl bg-slate-100 text-slate-600 border border-slate-200 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0">
                            <i class="ph-fill ph-user-circle-gear"></i>
                        </div>
                    </div>

                    <div class="p-3.5 sm:p-4 2xl:p-5 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                        <div>
                            <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">สถานะเปิดใช้งาน</span>
                            <span id="statActiveUsers" class="text-xl sm:text-2xl 2xl:text-3xl font-normal text-emerald-700 mt-0.5 block font-mono">-</span>
                        </div>
                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-11 2xl:h-11 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0">
                            <i class="ph-fill ph-check-circle"></i>
                        </div>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- USER FORM PANEL (ADD / EDIT USER MODAL)                     -->
                <!-- Responsive across Mobile, Tablet, Notebook, Desktop, 2K/4K -->
                <!-- =========================================================== -->
                <div id="userFormPanel" class="hidden fixed inset-0 z-50 flex items-end sm:items-center justify-center p-0 sm:p-4 md:p-6 lg:p-8 bg-slate-900/60 backdrop-blur-2xs transition-all duration-200">
                    <div class="bg-white w-full h-full sm:h-auto sm:max-h-[92vh] max-w-full sm:max-w-xl md:max-w-3xl lg:max-w-4xl xl:max-w-5xl 2xl:max-w-6xl rounded-none sm:rounded-3xl shadow-2xl border-0 sm:border border-slate-200 overflow-hidden flex flex-col">
                        
                        <!-- Form Header (Always pinned at top) -->
                        <div class="px-4 py-3.5 sm:px-6 sm:py-4.5 bg-slate-900 text-white flex items-center justify-between shrink-0 border-b border-slate-800">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-500/20 text-blue-400 border border-blue-500/30 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i id="formHeaderIcon" class="ph-fill ph-user-plus"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <h2 id="formTitle" class="text-sm sm:text-base lg:text-lg font-normal text-white truncate">เพิ่มผู้ใช้ใหม่</h2>
                                    <p id="formHint" class="text-[11px] sm:text-xs text-slate-400 font-light truncate">กรอกข้อมูลผู้ดูแลระบบและกำหนดสิทธิ์การเข้าถึงเมนูต่างๆ</p>
                                </div>
                            </div>
                            <button type="button" onclick="closeUserForm()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition-colors shrink-0 ml-2" title="ปิดหน้าต่าง">
                                <i class="ph-bold ph-x text-sm"></i>
                            </button>
                        </div>

                        <!-- Form wrapping Scrollable Body and Pinned Footer -->
                        <form id="adminUserForm" onsubmit="handleFormSubmit(event)" class="flex-1 flex flex-col min-h-0 overflow-hidden">
                            <input type="hidden" id="editUserId">

                            <!-- Form Scrollable Body -->
                            <div class="p-4 sm:p-6 lg:p-7 overflow-y-auto space-y-4 sm:space-y-5 text-xs sm:text-sm custom-perm-scroll flex-1 min-h-0">
                                
                                <!-- Basic Info Grid -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4">
                                    <div>
                                        <label class="block text-xs font-normal text-slate-600 mb-1.5">
                                            ชื่อผู้ใช้งาน (Username) <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <i class="ph-bold ph-user absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <input type="text" id="usernameInput" required placeholder="เช่น pumipong หรือ staff_activity"
                                                class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-slate-800 text-xs sm:text-sm font-light outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                                        </div>
                                        <p id="usernameHint" class="text-[11px] text-slate-400 font-light mt-1">ใช้ตัวอักษรภาษาอังกฤษ ตัวเลข หรือขีดล่าง (_) เท่านั้น</p>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-normal text-slate-600 mb-1.5">
                                            ชื่อ-นามสกุล / ตำแหน่ง (Fullname)
                                        </label>
                                        <div class="relative">
                                            <i class="ph-bold ph-identification-card absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <input type="text" id="fullnameInput" placeholder="เช่น ผศ.ดร. ภูมิพงษ์ ดวงตั้ง (คณบดี)"
                                                class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-slate-800 text-xs sm:text-sm font-light outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-normal text-slate-600 mb-1.5">
                                            อีเมลติดต่อ (Email Address)
                                        </label>
                                        <div class="relative">
                                            <i class="ph-bold ph-envelope-simple absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <input type="email" id="emailInput" placeholder="เช่น pumipong@crru.ac.th"
                                                class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-slate-800 text-xs sm:text-sm font-light outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-normal text-slate-600 mb-1.5">
                                            ระดับบทบาท (Role Level) <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <i class="ph-bold ph-shield-star absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <select id="roleInput" onchange="handleRoleChange(this.value)" class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-slate-800 text-xs sm:text-sm font-light outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors cursor-pointer">
                                                <option value="admin">Admin ทั่วไป (กำหนดสิทธิ์รายเมนู)</option>
                                                <option value="superadmin">Super Admin (เข้าถึงได้ทุกเมนูอัตโนมัติ)</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs font-normal text-slate-600 mb-1.5">
                                            สถานะบัญชี (Account Status) <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <i class="ph-bold ph-power absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <select id="statusInput" class="w-full pl-9 pr-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-slate-800 text-xs sm:text-sm font-light outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors cursor-pointer">
                                                <option value="active">เปิดใช้งานปกติ (Active)</option>
                                                <option value="suspended">ระงับการใช้งานชั่วคราว (Suspended)</option>
                                            </select>
                                        </div>
                                        <p class="text-[11px] text-slate-400 font-light mt-1">หากระงับ บัญชีนี้จะไม่สามารถเข้าสู่ระบบ Dashboard ได้</p>
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label class="block text-xs font-normal text-slate-600 mb-1.5">
                                            รหัสผ่าน (Password) <span id="passwordRequiredStar" class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <i class="ph-bold ph-lock-key absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <input type="password" id="passwordInput" placeholder="กำหนดรหัสผ่านความยาวอย่างน้อย 6 ตัวอักษร" autocomplete="new-password"
                                                class="w-full pl-9 pr-10 py-2.5 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-slate-800 text-xs sm:text-sm font-light outline-none focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition-colors">
                                            <button type="button" onclick="togglePasswordVisibility('passwordInput')" class="absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                                <i id="togglePasswordIcon" class="ph-bold ph-eye text-base"></i>
                                            </button>
                                        </div>
                                        <p id="passwordHelp" class="text-[11px] text-slate-400 font-light mt-1 hidden">
                                            (เว้นว่างไว้หากไม่ต้องการเปลี่ยนแปลงรหัสผ่านเดิม)
                                        </p>
                                    </div>
                                </div>

                                <!-- Must Change Password Option -->
                                <div class="p-3 sm:p-3.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-2.5">
                                        <i class="ph-bold ph-key text-slate-500 text-base shrink-0"></i>
                                        <div>
                                            <span class="text-xs font-normal text-slate-800 block">บังคับเปลี่ยนรหัสผ่านเมื่อเข้าสู่ระบบครั้งถัดไป</span>
                                            <span class="text-[11px] text-slate-400 font-light block">ผู้ใช้จะต้องตั้งรหัสผ่านใหม่ด้วยตนเองก่อนเข้าสู่ Dashboard</span>
                                        </div>
                                    </div>
                                    <input type="checkbox" id="mustChangePasswordInput" class="w-4 h-4 rounded text-blue-600 focus:ring-blue-500 shrink-0 cursor-pointer">
                                </div>

                                <!-- =================================================== -->
                                <!-- MENU PERMISSIONS SELECTION (CATEGORIZED MATRIX)     -->
                                <!-- =================================================== -->
                                <div class="space-y-3 pt-2 border-t border-slate-200">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                        <div>
                                            <label class="block text-xs font-normal text-slate-700">
                                                กำหนดสิทธิ์การเข้าเมนูของผู้ดูแลระบบ (Menu Permissions)
                                            </label>
                                            <span class="text-[11px] text-slate-400 font-light">ทำเครื่องหมายเลือกเมนูที่ผู้ใช้รายนี้ได้รับอนุญาตให้เข้าถึง</span>
                                        </div>

                                        <!-- Quick Presets -->
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            <button type="button" onclick="applyPermissionPreset('all')" class="px-2.5 py-1 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 text-[11px] font-normal transition-colors cursor-pointer">
                                                เลือกทั้งหมด
                                            </button>
                                            <button type="button" onclick="applyPermissionPreset('clear')" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-600 text-[11px] font-normal transition-colors cursor-pointer">
                                                ล้างทั้งหมด
                                            </button>
                                            <button type="button" onclick="applyPermissionPreset('academic')" class="px-2.5 py-1 rounded-lg bg-orange-50 hover:bg-orange-100 text-orange-700 text-[11px] font-normal transition-colors cursor-pointer">
                                                สายวิชาการ
                                            </button>
                                            <button type="button" onclick="applyPermissionPreset('affairs')" class="px-2.5 py-1 rounded-lg bg-emerald-50 hover:bg-emerald-100 text-emerald-700 text-[11px] font-normal transition-colors cursor-pointer">
                                                สายกิจการ
                                            </button>
                                        </div>
                                    </div>

                                    <div id="superAdminNotice" class="hidden p-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-800 text-xs font-light flex items-center gap-2">
                                        <i class="ph-fill ph-crown text-amber-600 text-base shrink-0"></i>
                                        <span>บัญชีนี้อยู่ในระดับ <strong>Super Admin</strong> จะได้รับสิทธิ์เข้าถึงทุกเมนูของระบบโดยอัตโนมัติ</span>
                                    </div>

                                    <!-- Categorized Permission Grid Container (Injected via JS) -->
                                    <div id="permissionCategoriesContainer" class="space-y-3.5 sm:space-y-4 pt-1"></div>
                                </div>

                            </div>

                            <!-- Modal Footer (Always pinned at bottom of modal) -->
                            <div class="shrink-0 px-4 py-3 sm:px-6 sm:py-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between sm:justify-end gap-2.5 shadow-2xs">
                                <button type="button" onclick="closeUserForm()" class="flex-1 sm:flex-initial px-5 py-2.5 rounded-xl bg-white border border-slate-200 hover:bg-slate-100 text-slate-700 text-xs sm:text-sm font-normal transition-colors text-center cursor-pointer shadow-2xs">
                                    ยกเลิก
                                </button>
                                <button type="submit" id="btnSaveUser" class="flex-1 sm:flex-initial px-6 py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs sm:text-sm font-normal shadow-xs transition-colors flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="ph-bold ph-floppy-disk"></i>
                                    <span>บันทึกข้อมูล</span>
                                </button>
                            </div>

                        </form>
                    </div>
                </div>

                <!-- =========================================================== -->
                <!-- USERS TABLE CONTAINER                                       -->
                <!-- Responsive horizontal ergonomics & card layout on devices   -->
                <!-- =========================================================== -->
                <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                    
                    <div class="p-3.5 sm:p-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                        <div class="flex items-center gap-2 text-xs font-light text-slate-500">
                            <span>รายการบัญชีผู้ใช้ในระบบ</span>
                            <span id="filteredCountBadge" class="px-2 py-0.5 rounded-full bg-slate-100 text-slate-600 font-mono text-[11px] font-normal">
                                กำลังโหลด...
                            </span>
                        </div>
                        <div class="hidden sm:flex text-[11px] text-slate-400 font-light items-center gap-1">
                            <i class="ph-bold ph-info"></i>
                            <span>คลิกที่ปุ่มจัดการทางขวาเพื่อแก้ไขข้อมูลหรือลบบัญชี</span>
                        </div>
                    </div>

                    <!-- Mobile swipe hint bar -->
                    <div class="sm:hidden px-3.5 py-2 bg-slate-50/90 border-b border-slate-100 flex items-center justify-between text-[11px] text-slate-500 font-light">
                        <span class="flex items-center gap-1.5">
                            <i class="ph-bold ph-arrows-left-right text-blue-500"></i>
                            <span>เลื่อนแนวนอนเพื่อดูคอลัมน์เพิ่มเติม</span>
                        </span>
                        <span class="text-[10px] text-slate-400">ปัดซ้าย-ขวา</span>
                    </div>

                    <div class="overflow-x-auto custom-perm-scroll">
                        <table class="w-full min-w-[760px] lg:min-w-[900px] text-left">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] uppercase tracking-wider font-normal">
                                <tr>
                                    <th class="py-3.5 px-4 sm:px-5">ผู้ใช้ (Username & Fullname)</th>
                                    <th class="py-3.5 px-3 sm:px-4">อีเมล (Email)</th>
                                    <th class="py-3.5 px-3 sm:px-4">บทบาท (Role)</th>
                                    <th class="py-3.5 px-3 sm:px-4">สถานะบัญชี (Status)</th>
                                    <th class="py-3.5 px-3 sm:px-4">สิทธิ์การเข้าเมนู (Permissions)</th>
                                    <th class="py-3.5 px-3 sm:px-4">วันที่สร้าง</th>
                                    <th class="py-3.5 px-4 sm:px-5 text-right">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="usersTbody" class="text-xs sm:text-sm divide-y divide-slate-100 font-light">
                                <tr>
                                    <td colspan="7" class="p-10 text-center text-slate-400">
                                        <i class="ph-bold ph-spinner animate-spin text-2xl text-blue-500 mb-2 inline-block"></i>
                                        <p class="font-light">กำลังโหลดข้อมูลผู้ใช้...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                </div> <!-- /#usersMainSection -->

                <?php if ($isRootDeveloper): ?>
                <!-- =========================================================== -->
                <!-- TAB 2: DEVELOPER USAGE HISTORY SECTION (ONLY D.crru + PIN)  -->
                <!-- =========================================================== -->
                <div id="usageHistorySection" class="hidden space-y-4 sm:space-y-5">

                    <!-- PIN Gate (Visible when Locked) -->
                    <div id="usagePinGate" class="<?= $usageLogUnlocked ? 'hidden' : '' ?>">
                        <div class="dev-pin-card">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-purple-50 text-purple-600 border border-purple-200 flex items-center justify-center text-3xl mb-4 shadow-xs">
                                <i class="ph-fill ph-shield-key"></i>
                            </div>
                            <h2 class="text-lg sm:text-xl font-normal text-slate-900">เก็บประวัติการใช้งานรายไอดี</h2>
                            <p class="text-xs sm:text-sm text-slate-500 font-light mt-1.5 leading-relaxed">
                                ส่วนนี้สงวนสิทธิ์เฉพาะผู้พัฒนาระบบ กรุณากรอกรหัสการเข้าถึงเพื่อดูและจัดการประวัติการใช้งานของแต่ละไอดี
                            </p>

                            <form id="usagePinForm" onsubmit="submitUsagePin(event)" class="mt-5 space-y-3.5">
                                <div class="relative">
                                    <input type="password" id="usageAccessPinInput" inputmode="numeric" autocomplete="off" maxlength="12"
                                        placeholder="••••" required class="dev-pin-input">
                                    <button type="button" onclick="toggleUsagePinVisibility()" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600 p-1.5 cursor-pointer" title="แสดง/ซ่อนรหัส">
                                        <i id="usagePinEyeIcon" class="ph-bold ph-eye text-lg"></i>
                                    </button>
                                </div>
                                <p id="usagePinError" class="hidden text-xs text-rose-600 font-normal bg-rose-50 border border-rose-200 rounded-xl px-3 py-2"></p>
                                <button type="submit" id="btnUnlockUsageLog" class="w-full py-2.5 px-5 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-sm font-normal shadow-xs transition-colors inline-flex items-center justify-center gap-2 cursor-pointer">
                                    <i class="ph-bold ph-lock-open text-base"></i>
                                    <span>ยืนยันรหัสการเข้าถึง</span>
                                </button>
                            </form>
                        </div>
                    </div>

                    <!-- Unlocked Developer Usage History Dashboard -->
                    <div id="usageHistoryPanel" class="<?= $usageLogUnlocked ? '' : 'hidden' ?> space-y-4 sm:space-y-5">

                        <!-- Summary KPI Cards -->
                        <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5 sm:gap-3.5">
                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">ประวัติทั้งหมด</span>
                                    <span id="histStatTotal" class="text-xl sm:text-2xl font-normal text-slate-900 mt-0.5 block font-mono">-</span>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-indigo-50 text-indigo-600 border border-indigo-100 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-fill ph-clock-counter-clockwise"></i>
                                </div>
                            </div>

                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">การใช้งานวันนี้</span>
                                    <span id="histStatToday" class="text-xl sm:text-2xl font-normal text-blue-700 mt-0.5 block font-mono">-</span>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 text-blue-600 border border-blue-100 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-fill ph-calendar-check"></i>
                                </div>
                            </div>

                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                                <div>
                                    <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">ไอดีที่มีประวัติ</span>
                                    <span id="histStatUsers" class="text-xl sm:text-2xl font-normal text-emerald-700 mt-0.5 block font-mono">-</span>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-fill ph-identification-badge"></i>
                                </div>
                            </div>

                            <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs flex items-center justify-between">
                                <div class="min-w-0 pr-2">
                                    <span class="text-[10px] sm:text-[11px] font-light text-slate-400 uppercase tracking-wider block">อัปเดตล่าสุด</span>
                                    <span id="histStatLatest" class="text-xs sm:text-sm font-normal text-slate-800 mt-1 block font-mono truncate">-</span>
                                </div>
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-amber-50 text-amber-600 border border-amber-100 flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-fill ph-pulse"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Per-ID Quick Filter Chips -->
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-2.5">
                            <div class="flex items-center justify-between flex-wrap gap-2">
                                <span class="text-xs font-normal text-slate-600 flex items-center gap-1.5">
                                    <i class="ph-fill ph-users-three text-purple-600 text-base"></i>
                                    <span>เลือกดูประวัติแยกตามไอดีผู้ใช้</span>
                                </span>
                                <span class="text-[11px] text-slate-400 font-light">คลิกที่ไอดีเพื่อกรองประวัติการใช้งานทันที</span>
                            </div>
                            <div id="usageUserChips" class="flex flex-wrap items-center gap-2">
                                <span class="text-xs text-slate-400 font-light">กำลังโหลดรายชื่อไอดี...</span>
                            </div>
                        </div>

                        <!-- Filter & Delete Toolbar -->
                        <div class="p-3.5 sm:p-4 rounded-2xl bg-white border border-slate-200 shadow-2xs space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-2.5">
                                <div class="relative lg:col-span-2">
                                    <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                    <input type="text" id="histSearchInput" placeholder="ค้นหาไอดี, โมดูล, การทำงาน, URL, IP..."
                                        class="w-full pl-9 pr-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs sm:text-sm font-light text-slate-800 outline-none focus:border-blue-500 transition-colors">
                                </div>

                                <select id="histUserSelect" onchange="onHistUserFilterChange(this.value)" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs sm:text-sm font-light text-slate-700 outline-none focus:border-blue-500 cursor-pointer">
                                    <option value="">ทุกไอดีผู้ใช้ (All IDs)</option>
                                </select>

                                <select id="histEventSelect" onchange="loadUsageLogs(1)" class="px-3 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs sm:text-sm font-light text-slate-700 outline-none focus:border-blue-500 cursor-pointer">
                                    <option value="">ทุกประเภทกิจกรรม</option>
                                    <option value="login">เข้าสู่ระบบ (Login)</option>
                                    <option value="logout">ออกจากระบบ (Logout)</option>
                                    <option value="page_view">เปิดดูหน้าเว็บ (Page View)</option>
                                    <option value="api_action">ทำรายการ/API (Action)</option>
                                    <option value="form_submit">ส่งข้อมูลฟอร์ม (Submit)</option>
                                </select>

                                <div class="flex items-center gap-1.5">
                                    <input type="date" id="histDateFrom" onchange="loadUsageLogs(1)" title="ตั้งแต่วันที่"
                                        class="w-1/2 px-2 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-light text-slate-700 outline-none focus:border-blue-500">
                                    <input type="date" id="histDateTo" onchange="loadUsageLogs(1)" title="ถึงวันที่"
                                        class="w-1/2 px-2 py-2 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white text-xs font-light text-slate-700 outline-none focus:border-blue-500">
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" onclick="loadUsageLogs(histPage)" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <i class="ph-bold ph-arrows-clockwise"></i>
                                        <span>รีเฟรช</span>
                                    </button>
                                    <button type="button" onclick="resetHistFilters()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <i class="ph-bold ph-funnel-x"></i>
                                        <span>ล้างตัวกรอง</span>
                                    </button>
                                </div>

                                <!-- Delete Actions -->
                                <div class="flex items-center gap-2 flex-wrap">
                                    <button type="button" id="btnDeleteSelectedLogs" onclick="deleteSelectedUsageLogs()" class="hidden px-3 py-1.5 rounded-xl bg-amber-50 hover:bg-amber-100 text-amber-800 border border-amber-200 text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <i class="ph-bold ph-trash"></i>
                                        <span id="btnDeleteSelectedLogsLabel">ลบที่เลือก (0)</span>
                                    </button>
                                    <button type="button" id="btnClearUserLogs" onclick="clearFilteredUserLogs()" class="hidden px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors">
                                        <i class="ph-bold ph-user-minus"></i>
                                        <span id="btnClearUserLogsLabel">ลบประวัติของไอดีนี้</span>
                                    </button>
                                    <button type="button" onclick="clearAllUsageLogs()" class="px-3 py-1.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors shadow-2xs">
                                        <i class="ph-bold ph-trash"></i>
                                        <span>ล้างประวัติทั้งหมด</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Usage History Table -->
                        <div class="bg-white rounded-2xl border border-slate-200 overflow-hidden shadow-2xs">
                            <div class="p-3.5 sm:p-4 border-b border-slate-100 flex items-center justify-between flex-wrap gap-2">
                                <div class="flex items-center gap-2 text-xs font-light text-slate-500">
                                    <span>บันทึกประวัติการใช้งานระบบ</span>
                                    <span id="histCountBadge" class="px-2 py-0.5 rounded-full bg-purple-50 text-purple-700 border border-purple-200 font-mono text-[11px] font-normal">
                                        0 รายการ
                                    </span>
                                </div>
                                <div class="text-[11px] text-slate-400 font-light flex items-center gap-1">
                                    <i class="ph-bold ph-shield-check text-indigo-500"></i>
                                    <span>บันทึกอัตโนมัติทุกการเข้าสู่ระบบ เปิดหน้า และทำรายการของแต่ละไอดี</span>
                                </div>
                            </div>

                            <div class="overflow-x-auto custom-perm-scroll">
                                <table class="w-full min-w-[760px] lg:min-w-[900px] text-left">
                                    <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] uppercase tracking-wider font-normal">
                                        <tr>
                                            <th class="py-3 px-3.5 w-10 text-center">
                                                <input type="checkbox" id="histSelectAll" onchange="toggleSelectAllHistLogs(this.checked)" class="w-4 h-4 rounded text-indigo-600 cursor-pointer">
                                            </th>
                                            <th class="py-3 px-3 whitespace-nowrap">วัน-เวลา</th>
                                            <th class="py-3 px-3 whitespace-nowrap">ไอดีผู้ใช้ (ID)</th>
                                            <th class="py-3 px-3 whitespace-nowrap">ประเภท</th>
                                            <th class="py-3 px-3">โมดูล & รายละเอียดการใช้งาน</th>
                                            <th class="py-3 px-3 whitespace-nowrap">IP Address</th>
                                            <th class="py-3 px-3.5 text-right whitespace-nowrap">ลบ</th>
                                        </tr>
                                    </thead>
                                    <tbody id="usageLogsTbody" class="text-xs sm:text-sm divide-y divide-slate-100 font-light">
                                        <tr>
                                            <td colspan="7" class="p-10 text-center text-slate-400">
                                                <p class="font-light">กำลังเตรียมข้อมูลประวัติการใช้งาน...</p>
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Pagination Bar -->
                            <div id="histPaginationBar" class="p-3 sm:p-4 border-t border-slate-100 bg-slate-50/50 flex items-center justify-between flex-wrap gap-2 text-xs text-slate-500">
                                <span id="histPageInfo" class="font-light">หน้า 1 / 1</span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" id="btnHistPrev" onclick="loadUsageLogs(histPage - 1)" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                        <i class="ph-bold ph-caret-left"></i> ก่อนหน้า
                                    </button>
                                    <button type="button" id="btnHistNext" onclick="loadUsageLogs(histPage + 1)" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-slate-100 text-slate-600 disabled:opacity-40 disabled:cursor-not-allowed cursor-pointer">
                                        ถัดไป <i class="ph-bold ph-caret-right"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                    </div>
                </div> <!-- /#usageHistorySection -->
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- =================================================================== -->
    <!-- JAVASCRIPT: USER CRUD & CATEGORIZED PERMISSION MANAGEMENT           -->
    <!-- =================================================================== -->
    <script>
        const API_URL = '../../api/index.php';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
        const currentAdmin = <?= json_encode($_SESSION['admin_user'] ?? '') ?>;

        /**
         * รายการสิทธิ์เมนูทั้งหมดในระบบ จัดกลุ่มตามฟังก์ชันการทำงานอย่างเป็นระเบียบ
         */
        const permissionCategories = [
            {
                group: 'ระบบหลัก & การรับฟังเสียง (Core & Grievance)',
                items: [
                    { key: 'dashboard', label: 'ภาพรวมระบบ & ผลประเมิน', desc: 'หน้า Dashboard และสถิติภาพรวม' },
                    { key: 'grievance', label: 'รับฟังเสียง & อุทธรณ์ (ทุกหมวด)', desc: 'เข้าถึงข้อร้องเรียนทุกประเภท' },
                    { key: 'grievance_academic', label: 'อุทธรณ์เกรด & การสอน', desc: 'เฉพาะประเด็นผลการเรียนและวิชาการ' },
                    { key: 'grievance_coop', label: 'ฝึกงาน & สหกิจศึกษา', desc: 'เฉพาะประเด็นสถานที่ฝึกงาน' },
                    { key: 'grievance_it', label: 'ห้องแล็บ & IT', desc: 'เฉพาะคอมพิวเตอร์และระบบเครือข่าย' },
                    { key: 'grievance_student_affairs', label: 'กิจการนักศึกษา', desc: 'เฉพาะทุนและกิจกรรม' }
                ]
            },
            {
                group: 'กิจกรรมและบริการนักศึกษา (Activities & Student Events)',
                items: [
                    { key: 'activity', label: 'จัดการกิจกรรม & เช็คชื่อ', desc: 'สร้างกิจกรรมและคุมจุดลงทะเบียน' },
                    { key: 'shirt_orders', label: 'จัดการสั่งจองเสื้อคณะ', desc: 'ตรวจสอบสลิปและแจกจ่ายเสื้อ' },
                    { key: 'lucky_draw', label: 'สุ่มรางวัลรวม', desc: 'ระบบจับฉลากผู้โชคดี' }
                ]
            },
            {
                group: 'ข้อมูลนักศึกษาและเครือข่ายศิษย์เก่า (Students & Alumni Network)',
                items: [
                    { key: 'students', label: 'ข้อมูลนักศึกษา & รหัสผ่าน', desc: 'ประวัตินักศึกษาและคำขอรีเซ็ตรหัส' },
                    { key: 'history', label: 'ประวัติเข้าร่วมกิจกรรม', desc: 'สถิติการเช็คชื่อย้อนหลัง' },
                    { key: 'alumni', label: 'ทำเนียบศิษย์เก่า & นายจ้าง', desc: 'จัดการฐานข้อมูลบัณฑิตและ Mentorship' },
                    { key: 'jobs', label: 'ตำแหน่งงาน & ฝึกงาน', desc: 'ประกาศงานและบริษัทพันธมิตร' }
                ]
            },
            {
                group: 'รายงานและเอกสารทางการ (Reports & Documentation)',
                items: [
                    { key: 'evaluations', label: 'ผลประเมินกิจกรรม', desc: 'สรุปแบบสอบถามความพึงพอใจ' },
                    { key: 'reports', label: 'รายงานโครงการ & ผู้บริหาร', desc: 'สร้างรายงานสรุปผลการดำเนินงาน' },
                    { key: 'eligibility', label: 'สรุปสิทธิฝึกประสบการณ์', desc: 'ตรวจสอบความพร้อมก่อนฝึกงาน' },
                    { key: 'certificates', label: 'จัดการใบประกาศนียบัตร', desc: 'ออกแบบและอนุมัติ e-Certificate' }
                ]
            },
            {
                group: 'การจัดการระบบและเนื้อหา (System & Administration)',
                items: [
                    { key: 'news', label: 'จัดการข่าวสาร', desc: 'เผยแพร่ประกาศข่าวประชาสัมพันธ์' },
                    { key: 'trash', label: 'ถังขยะ & กู้คืนข้อมูล', desc: 'กู้คืนรายการที่ถูกลบชั่วคราว' },
                    { key: 'settings', label: 'ตั้งค่าระบบ & สิทธิ์ผู้ใช้', desc: 'จัดการผู้ใช้ แม่แบบประเมิน เกณฑ์กิจกรรม' }
                ]
            }
        ];

        let users = [];

        function escapeText(value) {
            return String(value ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        }

        // Toggle password visibility
        function togglePasswordVisibility(inputId) {
            const input = document.getElementById(inputId);
            const icon = document.getElementById('togglePasswordIcon');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) { icon.className = 'ph-bold ph-eye-slash text-base'; }
            } else {
                input.type = 'password';
                if (icon) { icon.className = 'ph-bold ph-eye text-base'; }
            }
        }

        // Render Categorized Permission Checkboxes
        function renderCategorizedPermissions(selected = []) {
            const container = document.getElementById('permissionCategoriesContainer');
            if (!container) return;

            const selectedSet = new Set(selected || []);
            const isFullAccess = selectedSet.has('all');

            let html = '';
            permissionCategories.forEach(cat => {
                html += `
                    <div class="p-3 sm:p-4 rounded-2xl border border-slate-200/90 bg-slate-50/60">
                        <div class="text-[11px] font-normal text-slate-500 uppercase tracking-wider mb-2.5 flex items-center gap-1.5">
                            <span class="w-1.5 h-1.5 rounded-full bg-blue-500 inline-block"></span>
                            <span>${cat.group}</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-2 sm:gap-2.5">
                `;

                cat.items.forEach(item => {
                    const isChecked = isFullAccess || selectedSet.has(item.key);
                    html += `
                        <label class="flex items-start gap-2.5 p-2.5 sm:p-3 rounded-xl border border-slate-200/90 bg-white cursor-pointer hover:border-blue-400 hover:bg-blue-50/20 transition-all select-none">
                            <input type="checkbox" value="${item.key}" ${isChecked ? 'checked' : ''} 
                                   class="perm-checkbox w-4 h-4 rounded text-blue-600 focus:ring-blue-500 mt-0.5 shrink-0">
                            <div class="leading-tight min-w-0">
                                <span class="text-xs font-normal text-slate-800 block truncate">${item.label}</span>
                                <span class="text-[10px] text-slate-400 font-light block mt-0.5 line-clamp-2">${item.desc}</span>
                            </div>
                        </label>
                    `;
                });

                html += `
                        </div>
                    </div>
                `;
            });

            container.innerHTML = html;
        }

        // Get array of checked permissions
        function getSelectedPermissions() {
            const role = document.getElementById('roleInput').value;
            if (role === 'superadmin') {
                return ['all'];
            }
            return Array.from(document.querySelectorAll('.perm-checkbox:checked')).map(cb => cb.value);
        }

        // Apply quick presets
        function applyPermissionPreset(preset) {
            const checkboxes = document.querySelectorAll('.perm-checkbox');
            if (preset === 'all') {
                checkboxes.forEach(cb => cb.checked = true);
            } else if (preset === 'clear') {
                checkboxes.forEach(cb => cb.checked = false);
            } else if (preset === 'academic') {
                const academicKeys = new Set(['dashboard', 'students', 'grievance_academic', 'grievance_coop', 'evaluations', 'reports', 'eligibility']);
                checkboxes.forEach(cb => cb.checked = academicKeys.has(cb.value));
            } else if (preset === 'affairs') {
                const affairsKeys = new Set(['dashboard', 'activity', 'students', 'history', 'shirt_orders', 'cards', 'lucky_draw', 'grievance_student_affairs', 'news']);
                checkboxes.forEach(cb => cb.checked = affairsKeys.has(cb.value));
            }
        }

        function handleRoleChange(role) {
            const notice = document.getElementById('superAdminNotice');
            const checkboxes = document.querySelectorAll('.perm-checkbox');
            if (role === 'superadmin') {
                if (notice) notice.classList.remove('hidden');
                checkboxes.forEach(cb => {
                    cb.checked = true;
                    cb.disabled = true;
                });
            } else {
                if (notice) notice.classList.add('hidden');
                checkboxes.forEach(cb => {
                    cb.disabled = false;
                });
            }
        }

        // Open Form (Add or Edit)
        function openUserForm(user = null) {
            const panel = document.getElementById('userFormPanel');
            const editId = document.getElementById('editUserId');
            const usernameInput = document.getElementById('usernameInput');
            const fullnameInput = document.getElementById('fullnameInput');
            const emailInput = document.getElementById('emailInput');
            const roleInput = document.getElementById('roleInput');
            const statusInput = document.getElementById('statusInput');
            const passwordInput = document.getElementById('passwordInput');
            const mustChangeInput = document.getElementById('mustChangePasswordInput');
            const formTitle = document.getElementById('formTitle');
            const formHint = document.getElementById('formHint');
            const formHeaderIcon = document.getElementById('formHeaderIcon');
            const passwordHelp = document.getElementById('passwordHelp');
            const passwordRequiredStar = document.getElementById('passwordRequiredStar');

            panel.classList.remove('hidden');

            if (user) {
                editId.value = user.id;
                usernameInput.value = user.username || '';
                fullnameInput.value = user.fullname || '';
                emailInput.value = user.email || '';
                roleInput.value = user.role || 'admin';
                statusInput.value = (user.status === 'suspended') ? 'suspended' : 'active';
                passwordInput.value = '';
                passwordInput.required = false;
                mustChangeInput.checked = (user.must_change_password == '1');

                formTitle.textContent = 'แก้ไขข้อมูลผู้ใช้: ' + user.username;
                formHint.textContent = 'แก้ไขชื่อ-สกุล อีเมล บทบาท สถานะ รหัสผ่าน หรือสิทธิ์การเข้าเมนู';
                formHeaderIcon.className = 'ph-fill ph-user-gear';
                passwordHelp.classList.remove('hidden');
                passwordRequiredStar.classList.add('hidden');

                // D.crru root protection
                usernameInput.disabled = (user.username === 'D.crru');
                if (user.username === 'D.crru') {
                    roleInput.disabled = true;
                    statusInput.disabled = true;
                } else {
                    roleInput.disabled = false;
                    statusInput.disabled = false;
                }

                renderCategorizedPermissions(user.permissions || []);
                handleRoleChange(user.role || 'admin');
            } else {
                editId.value = '';
                usernameInput.value = '';
                fullnameInput.value = '';
                emailInput.value = '';
                roleInput.value = 'admin';
                roleInput.disabled = false;
                statusInput.value = 'active';
                statusInput.disabled = false;
                passwordInput.value = '';
                passwordInput.required = true;
                mustChangeInput.checked = false;

                formTitle.textContent = 'เพิ่มผู้ใช้ใหม่';
                formHint.textContent = 'กรอกข้อมูลผู้ดูแลระบบและกำหนดสิทธิ์การเข้าถึงเมนูต่างๆ';
                formHeaderIcon.className = 'ph-fill ph-user-plus';
                passwordHelp.classList.add('hidden');
                passwordRequiredStar.classList.remove('hidden');
                usernameInput.disabled = false;

                renderCategorizedPermissions(['dashboard']);
                handleRoleChange('admin');
            }

            usernameInput.focus();
        }

        function closeUserForm() {
            document.getElementById('userFormPanel').classList.add('hidden');
            document.getElementById('adminUserForm').reset();
            document.getElementById('editUserId').value = '';
        }

        // API Caller Helper
        async function apiPost(payload) {
            const res = await fetch(API_URL, {
                method: 'POST',
                headers: {'Content-Type': 'application/json'},
                credentials: 'same-origin',
                body: JSON.stringify({...payload, csrf_token: csrfToken})
            });
            return res.json();
        }

        // Load users from API
        async function loadUsers() {
            try {
                const result = await apiPost({ action: 'getAdminUsers' });
                if (result.success) {
                    users = Array.isArray(result.data) ? result.data : [];
                    updateStats();
                    renderUsers();
                } else {
                    document.getElementById('usersTbody').innerHTML = `
                        <tr><td colspan="6" class="p-8 text-center text-rose-500 font-light">${escapeText(result.message || 'ไม่สามารถโหลดข้อมูลผู้ใช้ได้')}</td></tr>
                    `;
                }
            } catch (e) {
                document.getElementById('usersTbody').innerHTML = `
                    <tr><td colspan="6" class="p-8 text-center text-rose-500 font-light">เกิดข้อผิดพลาดในการเชื่อมต่อระบบ API</td></tr>
                `;
            }
        }

        function updateStats() {
            const total = users.length;
            const superCount = users.filter(u => u.role === 'superadmin' || u.username === 'D.crru').length;
            const standardCount = total - superCount;
            const suspendedCount = users.filter(u => u.status === 'suspended').length;
            const activeCount = total - suspendedCount;

            document.getElementById('statTotalUsers').textContent = total;
            document.getElementById('statSuperAdmins').textContent = superCount;
            document.getElementById('statStandardAdmins').textContent = standardCount;
            const statActiveElem = document.getElementById('statActiveUsers');
            if (statActiveElem) {
                statActiveElem.innerHTML = `${activeCount} <span class="text-xs text-rose-500 font-light font-sans">(${suspendedCount} ระงับ)</span>`;
            }
        }

        // Render Table Rows
        function renderUsers() {
            const query = (document.getElementById('userSearch').value || '').trim().toLowerCase();
            const roleFilter = (document.getElementById('roleFilter').value || '');
            const statusFilter = (document.getElementById('statusFilter')?.value || '');
            const tbody = document.getElementById('usersTbody');
            const countBadge = document.getElementById('filteredCountBadge');

            const filtered = users.filter(u => {
                const usernameMatch = (u.username || '').toLowerCase().includes(query);
                const fullnameMatch = (u.fullname || '').toLowerCase().includes(query);
                const emailMatch = (u.email || '').toLowerCase().includes(query);
                const textMatch = usernameMatch || fullnameMatch || emailMatch;

                let roleMatch = true;
                if (roleFilter === 'superadmin') {
                    roleMatch = (u.role === 'superadmin' || u.username === 'D.crru');
                } else if (roleFilter === 'admin') {
                    roleMatch = (u.role !== 'superadmin' && u.username !== 'D.crru');
                }

                let statusMatch = true;
                const userStatus = (u.status === 'suspended') ? 'suspended' : 'active';
                if (statusFilter === 'active') {
                    statusMatch = (userStatus === 'active');
                } else if (statusFilter === 'suspended') {
                    statusMatch = (userStatus === 'suspended');
                }

                return textMatch && roleMatch && statusMatch;
            });

            countBadge.textContent = `${filtered.length} / ${users.length} รายการ`;

            if (!filtered.length) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="p-10 text-center text-slate-400 font-light">
                            <i class="ph-bold ph-user-circle-gear text-3xl mb-1 inline-block text-slate-300"></i>
                            <p>ไม่พบรายการผู้ใช้ที่ตรงกับเงื่อนไข</p>
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = filtered.map(user => {
                const isSuper = (user.username === 'D.crru' || user.role === 'superadmin');
                const isCurrentUser = (user.username === currentAdmin);
                const isSuspended = (user.status === 'suspended');
                const perms = Array.isArray(user.permissions) ? user.permissions : [];
                
                let permBadgeHtml = '';
                if (isSuper) {
                    permBadgeHtml = `
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-normal bg-amber-50 text-amber-700 border border-amber-200/80 whitespace-nowrap">
                            <i class="ph-fill ph-crown text-xs"></i> เข้าถึงได้ทุกเมนู (Full Access)
                        </span>
                    `;
                } else if (perms.length === 0) {
                    permBadgeHtml = `
                        <span class="text-[11px] text-slate-400 font-light whitespace-nowrap">ยังไม่ได้รับสิทธิ์เมนู</span>
                    `;
                } else {
                    const firstFew = perms.slice(0, 3).join(', ');
                    const extraCount = perms.length > 3 ? `+${perms.length - 3}` : '';
                    permBadgeHtml = `
                        <div class="flex items-center gap-1.5 flex-wrap">
                            <span class="px-2 py-0.5 rounded-lg text-[11px] font-normal bg-slate-100 text-slate-700 font-mono whitespace-nowrap">
                                ${perms.length} เมนู
                            </span>
                            <span class="text-xs text-slate-500 font-light truncate max-w-xs" title="${escapeText(perms.join(', '))}">
                                (${escapeText(firstFew)} ${extraCount ? `<strong class="text-blue-600 font-normal">${extraCount}</strong>` : ''})
                            </span>
                        </div>
                    `;
                }

                let statusBadgeHtml = '';
                if (user.username === 'D.crru') {
                    statusBadgeHtml = `
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-normal bg-emerald-50 text-emerald-700 border border-emerald-200/80 shadow-2xs whitespace-nowrap">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                            <span>เปิดใช้งานถาวร</span>
                        </span>
                    `;
                } else if (isCurrentUser) {
                    statusBadgeHtml = `
                        <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-normal ${isSuspended ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-emerald-50 text-emerald-700 border border-emerald-200'} shadow-2xs whitespace-nowrap" title="บัญชีปัจจุบันที่คุณกำลังใช้งาน">
                            <span class="w-1.5 h-1.5 rounded-full ${isSuspended ? 'bg-rose-500' : 'bg-emerald-500'}"></span>
                            <span>${isSuspended ? 'ระงับการใช้งาน' : 'เปิดใช้งานปกติ'}</span>
                        </span>
                    `;
                } else if (isSuspended) {
                    statusBadgeHtml = `
                        <button type="button" onclick="toggleUserStatus(${Number(user.id)}, '${escapeText(user.username)}', 'active')"
                            class="group inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-normal bg-rose-50 text-rose-700 border border-rose-200 hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300 transition-all cursor-pointer shadow-2xs whitespace-nowrap"
                            title="คลิกเพื่อปลดระงับและเปิดใช้งาน">
                            <span class="w-1.5 h-1.5 rounded-full bg-rose-500 group-hover:bg-emerald-500 transition-colors"></span>
                            <span class="group-hover:hidden">ระงับการใช้งาน</span>
                            <span class="hidden group-hover:inline">คลิกเปิดใช้งาน</span>
                        </button>
                    `;
                } else {
                    statusBadgeHtml = `
                        <button type="button" onclick="toggleUserStatus(${Number(user.id)}, '${escapeText(user.username)}', 'suspended')"
                            class="group inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-normal bg-emerald-50 text-emerald-700 border border-emerald-200 hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 transition-all cursor-pointer shadow-2xs whitespace-nowrap"
                            title="คลิกเพื่อระงับการใช้งานชั่วคราว">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 group-hover:bg-rose-500 transition-colors"></span>
                            <span class="group-hover:hidden">เปิดใช้งานปกติ</span>
                            <span class="hidden group-hover:inline">คลิกระงับ</span>
                        </button>
                    `;
                }

                const createdAt = user.created_at ? escapeText(user.created_at.substring(0, 10)) : '-';

                return `
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <!-- User Column -->
                        <td class="py-3.5 sm:py-4 px-4 sm:px-5">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl ${isSuper ? 'bg-amber-100/70 text-amber-700 border border-amber-200' : (isSuspended ? 'bg-slate-100 text-slate-400 border border-slate-200' : 'bg-blue-50 text-blue-600 border border-blue-100')} flex items-center justify-center text-lg sm:text-xl shrink-0">
                                    <i class="ph-fill ${isSuper ? 'ph-crown' : 'ph-user'}"></i>
                                </div>
                                <div class="overflow-hidden">
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-normal text-slate-900 text-xs sm:text-sm ${isSuspended ? 'line-through text-slate-400' : ''}">${escapeText(user.username)}</span>
                                        ${isCurrentUser ? '<span class="text-[10px] px-1.5 py-0.2 rounded font-normal bg-blue-100 text-blue-700 whitespace-nowrap">คุณ</span>' : ''}
                                    </div>
                                    <p class="text-[11px] text-slate-500 font-light truncate max-w-[180px] sm:max-w-[240px]">
                                        ${user.fullname ? escapeText(user.fullname) : '<span class="text-slate-300">ไม่ได้ระบุชื่อ</span>'}
                                    </p>
                                </div>
                            </div>
                        </td>

                        <!-- Email Column -->
                        <td class="py-3.5 sm:py-4 px-3 sm:px-4 text-xs font-light text-slate-600 whitespace-nowrap">
                            ${user.email ? escapeText(user.email) : '<span class="text-slate-300">-</span>'}
                        </td>

                        <!-- Role Column -->
                        <td class="py-3.5 sm:py-4 px-3 sm:px-4 whitespace-nowrap">
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-normal inline-flex items-center gap-1 ${isSuper ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-slate-100 text-slate-600 border border-slate-200'}">
                                ${isSuper ? '<i class="ph-fill ph-shield-check"></i>' : '<i class="ph-bold ph-user"></i>'}
                                <span>${isSuper ? 'Super Admin' : 'Admin'}</span>
                            </span>
                        </td>

                        <!-- Status Column -->
                        <td class="py-3.5 sm:py-4 px-3 sm:px-4 whitespace-nowrap">
                            ${statusBadgeHtml}
                        </td>

                        <!-- Permissions Column -->
                        <td class="py-3.5 sm:py-4 px-3 sm:px-4 min-w-[200px]">
                            ${permBadgeHtml}
                        </td>

                        <!-- Created At Column -->
                        <td class="py-3.5 sm:py-4 px-3 sm:px-4 text-xs font-mono text-slate-400 whitespace-nowrap">
                            ${createdAt}
                        </td>

                        <!-- Actions Column -->
                        <td class="py-3.5 sm:py-4 px-4 sm:px-5 text-right whitespace-nowrap">
                            <div class="flex items-center justify-end gap-1.5">
                                ${isRootDeveloper ? `
                                <button type="button" onclick="openUserHistory('${escapeText(user.username)}')" 
                                    class="w-8 h-8 sm:w-8.5 sm:h-8.5 rounded-lg bg-slate-100 hover:bg-indigo-50 text-slate-600 hover:text-indigo-600 transition-colors flex items-center justify-center cursor-pointer shadow-2xs" 
                                    title="ดูประวัติการใช้งานของไอดีนี้ (รหัสผู้พัฒนา)">
                                    <i class="ph-bold ph-clock-counter-clockwise text-sm"></i>
                                </button>
                                ` : ''}

                                <button type="button" onclick="editUser(${Number(user.id)})" 
                                    class="w-8 h-8 sm:w-8.5 sm:h-8.5 rounded-lg bg-slate-100 hover:bg-blue-50 text-slate-600 hover:text-blue-600 transition-colors flex items-center justify-center cursor-pointer shadow-2xs" 
                                    title="แก้ไขข้อมูลและสิทธิ์">
                                    <i class="ph-bold ph-pencil-simple text-sm"></i>
                                </button>
                                
                                ${isSuper && user.username === 'D.crru' ? '' : `
                                <button type="button" onclick="deleteUser(${Number(user.id)}, '${escapeText(user.username)}')" 
                                    class="w-8 h-8 sm:w-8.5 sm:h-8.5 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-600 hover:text-rose-600 transition-colors flex items-center justify-center cursor-pointer shadow-2xs" 
                                    title="ลบบัญชีผู้ใช้">
                                    <i class="ph-bold ph-trash text-sm"></i>
                                </button>
                                `}
                            </div>
                        </td>
                    </tr>
                `;
            }).join('');
        }

        // Toggle User Status directly from table
        async function toggleUserStatus(id, username, targetStatus) {
            const isActivating = (targetStatus === 'active');
            const actionText = isActivating ? 'เปิดใช้งาน' : 'ระงับการใช้งาน';
            const actionColor = isActivating ? '#10b981' : '#ef4444';
            const desc = isActivating 
                ? `คุณต้องการเปิดใช้งานบัญชีผู้ใช้ "${username}" ใช่หรือไม่? ผู้ใช้จะสามารถเข้าสู่ระบบ Dashboard ได้ตามปกติ`
                : `คุณต้องการระงับการใช้งานบัญชีผู้ใช้ "${username}" ชั่วคราวใช่หรือไม่? บัญชีนี้จะไม่สามารถเข้าสู่ระบบ Dashboard ได้จนกว่าจะเปิดใช้งานอีกครั้ง`;

            const confirm = await Swal.fire({
                title: `ยืนยันการ${actionText}?`,
                text: desc,
                icon: isActivating ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: actionColor,
                cancelButtonColor: '#64748b',
                confirmButtonText: `ยืนยัน${actionText}`,
                cancelButtonText: 'ยกเลิก'
            });

            if (!confirm.isConfirmed) return;

            try {
                const res = await apiPost({ action: 'adminToggleUserStatus', id });
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ปรับสถานะสำเร็จ',
                        text: res.message || 'ปรับสถานะผู้ใช้เรียบร้อยแล้ว',
                        timer: 1600,
                        showConfirmButton: false
                    });
                    loadUsers();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่สามารถปรับสถานะได้',
                        text: res.message || 'เกิดข้อผิดพลาดในการปรับสถานะ',
                        confirmButtonColor: '#2563eb'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message || 'ไม่สามารถเชื่อมต่อระบบ API ได้',
                    confirmButtonColor: '#2563eb'
                });
            }
        }

        function clearSearch() {
            const input = document.getElementById('userSearch');
            if (input) {
                input.value = '';
                document.getElementById('clearSearchBtn').classList.add('hidden');
                renderUsers();
            }
        }

        document.getElementById('userSearch')?.addEventListener('input', function(e) {
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) {
                if (e.target.value.trim().length > 0) clearBtn.classList.remove('hidden');
                else clearBtn.classList.add('hidden');
            }
            renderUsers();
        });

        // Edit user trigger
        function editUser(id) {
            const user = users.find(u => Number(u.id) === Number(id));
            if (user) {
                openUserForm(user);
            }
        }

        // Form Submit Handler (Add / Edit)
        async function handleFormSubmit(e) {
            e.preventDefault();
            const btn = document.getElementById('btnSaveUser');
            const id = document.getElementById('editUserId').value;
            const username = document.getElementById('usernameInput').value.trim();
            const fullname = document.getElementById('fullnameInput').value.trim();
            const email = document.getElementById('emailInput').value.trim();
            const role = document.getElementById('roleInput').value;
            const status = document.getElementById('statusInput').value;
            const password = document.getElementById('passwordInput').value.trim();
            const mustChange = document.getElementById('mustChangePasswordInput').checked ? 1 : 0;
            const permissions = getSelectedPermissions();

            if (!username) {
                Swal.fire({ icon: 'warning', title: 'กรุณากรอก Username', confirmButtonColor: '#2563eb' });
                return;
            }
            if (!id && !password) {
                Swal.fire({ icon: 'warning', title: 'กรุณากำหนดรหัสผ่านสำหรับผู้ใช้ใหม่', confirmButtonColor: '#2563eb' });
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> <span>กำลังบันทึก...</span>';

            const payload = {
                action: id ? 'updateAdminUser' : 'addAdminUser',
                username,
                fullname,
                email,
                role,
                status,
                password,
                must_change_password: mustChange,
                permissions
            };
            if (id) payload.id = id;

            try {
                const res = await apiPost(payload);
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'บันทึกสำเร็จ',
                        text: res.message || 'บันทึกข้อมูลผู้ใช้เรียบร้อยแล้ว',
                        timer: 1800,
                        showConfirmButton: false
                    });
                    closeUserForm();
                    loadUsers();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ไม่สามารถบันทึกได้',
                        text: res.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล',
                        confirmButtonColor: '#2563eb'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message || 'ไม่สามารถเชื่อมต่อระบบ API ได้',
                    confirmButtonColor: '#2563eb'
                });
            } finally {
                btn.disabled = false;
                btn.innerHTML = '<i class="ph-bold ph-floppy-disk"></i> <span>บันทึกข้อมูล</span>';
            }
        }

        // Delete User Action
        async function deleteUser(id, username) {
            if (username === 'D.crru') {
                Swal.fire({ icon: 'error', title: 'ไม่อนุญาต', text: 'ไม่สามารถลบบัญชี Super Admin หลักของระบบได้' });
                return;
            }

            const confirm = await Swal.fire({
                title: 'ยืนยันการลบบัญชี?',
                text: `คุณต้องการลบบัญชีผู้ใช้ "${username}" ใช่หรือไม่? การกระทำนี้ไม่สามารถย้อนคืนได้`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ลบบัญชี',
                cancelButtonText: 'ยกเลิก'
            });

            if (!confirm.isConfirmed) return;

            try {
                const res = await apiPost({ action: 'deleteAdminUser', id });
                if (res.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลบเรียบร้อยแล้ว',
                        text: res.message || 'ลบบัญชีผู้ใช้เรียบร้อยแล้ว',
                        timer: 1800,
                        showConfirmButton: false
                    });
                    loadUsers();
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ลบไม่สำเร็จ',
                        text: res.message || 'เกิดข้อผิดพลาดในการลบผู้ใช้',
                        confirmButtonColor: '#ef4444'
                    });
                }
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: err.message,
                    confirmButtonColor: '#ef4444'
                });
            }
        }

        // ===================================================================
        // DEVELOPER USAGE HISTORY (ONLY D.crru + PIN 9999 + AUDIT LOG & DELETE)
        // ===================================================================
        const isRootDeveloper = <?= $isRootDeveloper ? 'true' : 'false' ?>;
        let usageLogUnlocked = <?= $usageLogUnlocked ? 'true' : 'false' ?>;
        const initialActiveTab = <?= json_encode($initialTab) ?>;
        let activeTab = 'users';
        let histPage = 1;
        let histTotalPages = 1;
        let histSelectedUsername = '';
        let histPendingUsername = '';
        let histByUser = [];
        let histSearchTimer = null;

        function updateHistoryLockUi() {
            if (!isRootDeveloper) return;
            const badge = document.getElementById('historyLockBadge');
            const quickBar = document.getElementById('historyUnlockedQuickBar');
            const pinGate = document.getElementById('usagePinGate');
            const panel = document.getElementById('usageHistoryPanel');

            if (badge) {
                if (usageLogUnlocked) {
                    badge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200';
                    badge.innerHTML = '<i class="ph-bold ph-lock-open"></i><span>ปลดล็อกแล้ว</span>';
                } else {
                    badge.className = 'inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-medium bg-purple-50 text-purple-700 border border-purple-200';
                    badge.innerHTML = '<i class="ph-bold ph-lock-key"></i><span>รหัสผู้พัฒนา</span>';
                }
            }
            if (quickBar) {
                quickBar.classList.toggle('hidden', !usageLogUnlocked);
                quickBar.classList.toggle('flex', usageLogUnlocked);
            }
            if (pinGate) pinGate.classList.toggle('hidden', usageLogUnlocked);
            if (panel) panel.classList.toggle('hidden', !usageLogUnlocked);
        }

        function switchUsersTab(tab) {
            if (!isRootDeveloper && tab === 'history') return;
            activeTab = (tab === 'history') ? 'history' : 'users';
            const usersSection = document.getElementById('usersMainSection');
            const usersHeaderControls = document.getElementById('usersHeaderControls');
            const histSection = document.getElementById('usageHistorySection');
            const tabBtnUsers = document.getElementById('tabBtnUsers');
            const tabBtnHistory = document.getElementById('tabBtnHistory');

            if (activeTab === 'history') {
                usersSection?.classList.add('hidden');
                usersHeaderControls?.classList.add('hidden');
                histSection?.classList.remove('hidden');
                tabBtnUsers?.classList.remove('is-active');
                tabBtnHistory?.classList.add('is-active-dev');
                updateHistoryLockUi();
                if (usageLogUnlocked) {
                    loadUsageLogs(1);
                } else {
                    setTimeout(() => document.getElementById('usageAccessPinInput')?.focus(), 60);
                }
            } else {
                usersSection?.classList.remove('hidden');
                usersHeaderControls?.classList.remove('hidden');
                histSection?.classList.add('hidden');
                tabBtnUsers?.classList.add('is-active');
                tabBtnHistory?.classList.remove('is-active-dev');
            }
        }

        function openUserHistory(username) {
            if (!isRootDeveloper) return;
            histPendingUsername = username || '';
            histSelectedUsername = username || '';
            const sel = document.getElementById('histUserSelect');
            if (sel) sel.value = histSelectedUsername;
            switchUsersTab('history');
            if (usageLogUnlocked) {
                loadUsageLogs(1);
            }
        }

        function toggleUsagePinVisibility() {
            const input = document.getElementById('usageAccessPinInput');
            const icon = document.getElementById('usagePinEyeIcon');
            if (!input) return;
            if (input.type === 'password') {
                input.type = 'text';
                if (icon) icon.className = 'ph-bold ph-eye-slash text-lg';
            } else {
                input.type = 'password';
                if (icon) icon.className = 'ph-bold ph-eye text-lg';
            }
        }

        async function submitUsagePin(e) {
            e.preventDefault();
            const input = document.getElementById('usageAccessPinInput');
            const errBox = document.getElementById('usagePinError');
            const btn = document.getElementById('btnUnlockUsageLog');
            const pin = (input?.value || '').trim();

            if (!pin) {
                if (errBox) {
                    errBox.textContent = 'กรุณากรอกรหัสการเข้าถึง';
                    errBox.classList.remove('hidden');
                }
                return;
            }

            if (errBox) errBox.classList.add('hidden');
            if (btn) {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> <span>กำลังตรวจสอบรหัส...</span>';
            }

            try {
                const res = await apiPost({ action: 'unlockAdminUsageLogs', access_code: pin });
                if (res.success && res.unlocked) {
                    usageLogUnlocked = true;
                    if (input) input.value = '';
                    updateHistoryLockUi();
                    if (histPendingUsername) {
                        histSelectedUsername = histPendingUsername;
                        histPendingUsername = '';
                    }
                    loadUsageLogs(1);
                } else {
                    if (errBox) {
                        errBox.textContent = res.message || 'รหัสการเข้าถึงไม่ถูกต้อง';
                        errBox.classList.remove('hidden');
                    }
                    if (input) {
                        input.value = '';
                        input.focus();
                    }
                }
            } catch (err) {
                if (errBox) {
                    errBox.textContent = 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์เพื่อตรวจสอบรหัสได้';
                    errBox.classList.remove('hidden');
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="ph-bold ph-lock-open text-base"></i> <span>ยืนยันรหัสการเข้าถึง</span>';
                }
            }
        }

        async function lockUsageLogs() {
            try {
                await apiPost({ action: 'lockAdminUsageLogs' });
            } catch (e) {}
            usageLogUnlocked = false;
            updateHistoryLockUi();
            const input = document.getElementById('usageAccessPinInput');
            if (input) {
                input.value = '';
                if (activeTab === 'history') input.focus();
            }
        }

        function onHistUserFilterChange(username) {
            histSelectedUsername = username || '';
            loadUsageLogs(1);
        }

        function selectHistUserChip(username) {
            histSelectedUsername = username || '';
            const sel = document.getElementById('histUserSelect');
            if (sel) sel.value = histSelectedUsername;
            loadUsageLogs(1);
        }

        function resetHistFilters() {
            histSelectedUsername = '';
            const s = document.getElementById('histSearchInput');
            const u = document.getElementById('histUserSelect');
            const ev = document.getElementById('histEventSelect');
            const df = document.getElementById('histDateFrom');
            const dt = document.getElementById('histDateTo');
            if (s) s.value = '';
            if (u) u.value = '';
            if (ev) ev.value = '';
            if (df) df.value = '';
            if (dt) dt.value = '';
            loadUsageLogs(1);
        }

        function renderUsageUserOptionsAndChips(byUserList, totalAll) {
            histByUser = Array.isArray(byUserList) ? byUserList : [];
            const map = new Map();

            // Merge known admin accounts so even IDs with 0 logs appear clearly
            (users || []).forEach(u => {
                if (u && u.username) {
                    map.set(u.username, {
                        username: u.username,
                        fullname: u.fullname || '',
                        total_count: 0,
                        today_count: 0,
                        last_active: null
                    });
                }
            });
            histByUser.forEach(item => {
                if (!item || !item.username) return;
                const prev = map.get(item.username) || {};
                map.set(item.username, {
                    username: item.username,
                    fullname: item.fullname || prev.fullname || '',
                    total_count: Number(item.total_count || 0),
                    today_count: Number(item.today_count || 0),
                    last_active: item.last_active || null
                });
            });

            const list = Array.from(map.values()).sort((a, b) => (b.total_count - a.total_count) || a.username.localeCompare(b.username));

            // Populate dropdown
            const sel = document.getElementById('histUserSelect');
            if (sel) {
                const prevVal = histSelectedUsername;
                sel.innerHTML = '<option value="">ทุกไอดีผู้ใช้ (All IDs)</option>' + list.map(u => {
                    const label = u.fullname ? `${u.username} — ${u.fullname} (${u.total_count})` : `${u.username} (${u.total_count})`;
                    return `<option value="${escapeText(u.username)}">${escapeText(label)}</option>`;
                }).join('');
                sel.value = prevVal;
            }

            // Populate quick chips
            const chipsBox = document.getElementById('usageUserChips');
            if (chipsBox) {
                let html = `
                    <button type="button" onclick="selectHistUserChip('')" class="dev-user-chip ${histSelectedUsername === '' ? 'is-selected' : ''}">
                        <i class="ph-bold ph-stack"></i>
                        <span>ทุกไอดี</span>
                        <span class="chip-count">${Number(totalAll || 0)}</span>
                    </button>
                `;
                list.forEach(u => {
                    const selected = (histSelectedUsername === u.username);
                    html += `
                        <button type="button" onclick="selectHistUserChip('${escapeText(u.username)}')" class="dev-user-chip ${selected ? 'is-selected' : ''}" title="${escapeText(u.fullname || u.username)}">
                            <i class="ph-fill ph-user-circle"></i>
                            <span>${escapeText(u.username)}</span>
                            <span class="chip-count">${u.total_count}</span>
                        </button>
                    `;
                });
                chipsBox.innerHTML = html;
            }

            // Update "Clear this ID" button visibility
            const btnClearUser = document.getElementById('btnClearUserLogs');
            const lblClearUser = document.getElementById('btnClearUserLogsLabel');
            if (btnClearUser && lblClearUser) {
                if (histSelectedUsername) {
                    btnClearUser.classList.remove('hidden');
                    lblClearUser.textContent = `ลบประวัติของ "${histSelectedUsername}"`;
                } else {
                    btnClearUser.classList.add('hidden');
                }
            }
        }

        function formatEventBadge(eventType) {
            const map = {
                login: { cls: 'dev-event-login', icon: 'ph-sign-in', label: 'เข้าสู่ระบบ' },
                logout: { cls: 'dev-event-logout', icon: 'ph-sign-out', label: 'ออกจากระบบ' },
                page_view: { cls: 'dev-event-page_view', icon: 'ph-browser', label: 'เปิดดูหน้า' },
                api_action: { cls: 'dev-event-api_action', icon: 'ph-lightning', label: 'ทำรายการ' },
                form_submit: { cls: 'dev-event-form_submit', icon: 'ph-paper-plane-tilt', label: 'ส่งฟอร์ม' }
            };
            const meta = map[eventType] || { cls: 'dev-event-logout', icon: 'ph-dot-outline', label: eventType || 'อื่นๆ' };
            return `<span class="dev-event-badge ${meta.cls}"><i class="ph-bold ${meta.icon}"></i><span>${escapeText(meta.label)}</span></span>`;
        }

        function updateSelectedLogsToolbar() {
            const checked = document.querySelectorAll('.hist-row-checkbox:checked');
            const btn = document.getElementById('btnDeleteSelectedLogs');
            const lbl = document.getElementById('btnDeleteSelectedLogsLabel');
            if (!btn || !lbl) return;
            if (checked.length > 0) {
                btn.classList.remove('hidden');
                lbl.textContent = `ลบที่เลือก (${checked.length})`;
            } else {
                btn.classList.add('hidden');
            }
        }

        function toggleSelectAllHistLogs(isChecked) {
            document.querySelectorAll('.hist-row-checkbox').forEach(cb => {
                cb.checked = !!isChecked;
            });
            updateSelectedLogsToolbar();
        }

        async function loadUsageLogs(page = 1) {
            if (!usageLogUnlocked) return;
            histPage = Math.max(1, Number(page) || 1);

            const tbody = document.getElementById('usageLogsTbody');
            const selectAll = document.getElementById('histSelectAll');
            if (selectAll) selectAll.checked = false;
            updateSelectedLogsToolbar();

            if (tbody) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="7" class="p-10 text-center text-slate-400">
                            <i class="ph-bold ph-spinner animate-spin text-2xl text-indigo-500 mb-2 inline-block"></i>
                            <p class="font-light">กำลังโหลดประวัติการใช้งาน...</p>
                        </td>
                    </tr>
                `;
            }

            try {
                const payload = {
                    action: 'getAdminUsageLogs',
                    username: histSelectedUsername,
                    event_type: document.getElementById('histEventSelect')?.value || '',
                    search: (document.getElementById('histSearchInput')?.value || '').trim(),
                    date_from: document.getElementById('histDateFrom')?.value || '',
                    date_to: document.getElementById('histDateTo')?.value || '',
                    page: histPage,
                    limit: 50
                };
                const res = await apiPost(payload);

                if (res.require_pin) {
                    usageLogUnlocked = false;
                    updateHistoryLockUi();
                    return;
                }
                if (!res.success) {
                    if (tbody) {
                        tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-rose-500 font-light">${escapeText(res.message || 'ไม่สามารถโหลดประวัติได้')}</td></tr>`;
                    }
                    return;
                }

                const summary = res.summary || {};
                document.getElementById('histStatTotal').textContent = Number(summary.total_all || 0).toLocaleString();
                document.getElementById('histStatToday').textContent = Number(summary.today_count || 0).toLocaleString();
                document.getElementById('histStatUsers').textContent = Number(summary.active_users_count || 0).toLocaleString();
                document.getElementById('histStatLatest').textContent = summary.latest_at ? summary.latest_at : 'ยังไม่มีข้อมูล';

                renderUsageUserOptionsAndChips(res.by_user || [], summary.total_all || 0);

                const total = Number(res.total || 0);
                histTotalPages = Math.max(1, Number(res.total_pages || 1));
                const badge = document.getElementById('histCountBadge');
                if (badge) badge.textContent = `${total.toLocaleString()} รายการ`;

                const pageInfo = document.getElementById('histPageInfo');
                if (pageInfo) pageInfo.textContent = `หน้า ${histPage} / ${histTotalPages} (ทั้งหมด ${total.toLocaleString()} รายการ)`;
                const prevBtn = document.getElementById('btnHistPrev');
                const nextBtn = document.getElementById('btnHistNext');
                if (prevBtn) prevBtn.disabled = (histPage <= 1);
                if (nextBtn) nextBtn.disabled = (histPage >= histTotalPages);

                const rows = Array.isArray(res.logs) ? res.logs : [];
                if (!rows.length) {
                    tbody.innerHTML = `
                        <tr>
                            <td colspan="7" class="p-10 text-center text-slate-400 font-light">
                                <i class="ph-bold ph-clock-counter-clockwise text-3xl text-slate-300 mb-1.5 inline-block"></i>
                                <p>ยังไม่มีประวัติการใช้งานที่ตรงกับเงื่อนไข</p>
                            </td>
                        </tr>
                    `;
                    return;
                }

                tbody.innerHTML = rows.map(row => {
                    const idNum = Number(row.id);
                    const detailsHtml = row.details
                        ? `<div class="mt-1 text-[11px] font-mono text-slate-500 bg-slate-50 border border-slate-200/80 rounded-lg px-2 py-1 break-all max-w-xl">${escapeText(row.details)}</div>`
                        : '';
                    return `
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="py-3 px-3.5 text-center align-top">
                                <input type="checkbox" value="${idNum}" onchange="updateSelectedLogsToolbar()" class="hist-row-checkbox w-4 h-4 rounded text-indigo-600 cursor-pointer mt-0.5">
                            </td>
                            <td class="py-3 px-3 text-xs font-mono text-slate-600 whitespace-nowrap align-top">
                                ${escapeText(row.created_at || '-')}
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap align-top">
                                <button type="button" onclick="selectHistUserChip('${escapeText(row.username)}')" class="text-left group cursor-pointer" title="กรองดูเฉพาะไอดีนี้">
                                    <div class="font-normal text-slate-900 hover:text-indigo-600 text-xs sm:text-sm">${escapeText(row.username || '-')}</div>
                                    <div class="text-[11px] text-slate-400 font-light truncate max-w-[160px]">${escapeText(row.fullname || row.role || '')}</div>
                                </button>
                            </td>
                            <td class="py-3 px-3 whitespace-nowrap align-top">
                                ${formatEventBadge(row.event_type)}
                            </td>
                            <td class="py-3 px-3 align-top">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    ${row.module ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-normal">${escapeText(row.module)}</span>` : ''}
                                    <span class="text-xs sm:text-sm text-slate-800 font-normal">${escapeText(row.action_label || '-')}</span>
                                </div>
                                ${row.request_path ? `<div class="text-[11px] font-mono text-slate-400 mt-0.5 truncate max-w-xl" title="${escapeText(row.request_path)}"><span class="uppercase font-semibold text-slate-500">${escapeText(row.method || 'GET')}</span> ${escapeText(row.request_path)}</div>` : ''}
                                ${detailsHtml}
                            </td>
                            <td class="py-3 px-3 text-xs font-mono text-slate-500 whitespace-nowrap align-top">
                                ${escapeText(row.ip_address || '-')}
                            </td>
                            <td class="py-3 px-3.5 text-right whitespace-nowrap align-top">
                                <button type="button" onclick="deleteSingleUsageLog(${idNum})"
                                    class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-rose-50 text-slate-500 hover:text-rose-600 transition-colors inline-flex items-center justify-center cursor-pointer shadow-2xs"
                                    title="ลบรายการประวัตินี้">
                                    <i class="ph-bold ph-trash text-sm"></i>
                                </button>
                            </td>
                        </tr>
                    `;
                }).join('');
            } catch (err) {
                if (tbody) {
                    tbody.innerHTML = `<tr><td colspan="7" class="p-8 text-center text-rose-500 font-light">เกิดข้อผิดพลาดในการเชื่อมต่อ API</td></tr>`;
                }
            }
        }

        async function deleteSingleUsageLog(id) {
            const confirm = await Swal.fire({
                title: 'ลบรายการประวัตินี้?',
                text: `ยืนยันการลบประวัติการใช้งานรายการ #${id} (ไม่สามารถกู้คืนได้)`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ลบรายการ',
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;

            try {
                const res = await apiPost({ action: 'deleteAdminUsageLog', id });
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'ลบสำเร็จ', text: res.message, timer: 1400, showConfirmButton: false });
                    loadUsageLogs(histPage);
                } else {
                    Swal.fire({ icon: 'error', title: 'ลบไม่สำเร็จ', text: res.message || 'เกิดข้อผิดพลาด' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
            }
        }

        async function deleteSelectedUsageLogs() {
            const ids = Array.from(document.querySelectorAll('.hist-row-checkbox:checked')).map(cb => Number(cb.value)).filter(v => v > 0);
            if (!ids.length) return;

            const confirm = await Swal.fire({
                title: `ลบประวัติที่เลือก (${ids.length} รายการ)?`,
                text: 'รายการที่ถูกลบจะไม่สามารถกู้คืนได้',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: `ยืนยันลบ ${ids.length} รายการ`,
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;

            try {
                const res = await apiPost({ action: 'deleteAdminUsageLog', ids });
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'ลบสำเร็จ', text: res.message, timer: 1500, showConfirmButton: false });
                    loadUsageLogs(histPage);
                } else {
                    Swal.fire({ icon: 'error', title: 'ลบไม่สำเร็จ', text: res.message || 'เกิดข้อผิดพลาด' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
            }
        }

        async function clearFilteredUserLogs() {
            if (!histSelectedUsername) return;
            const confirm = await Swal.fire({
                title: `ลบประวัติทั้งหมดของ "${histSelectedUsername}"?`,
                text: `ประวัติการใช้งานทั้งหมดของไอดี "${histSelectedUsername}" จะถูกลบถาวร`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ยืนยันลบประวัติไอดีนี้',
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;

            try {
                const res = await apiPost({ action: 'clearAdminUsageLogs', username: histSelectedUsername });
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'ลบสำเร็จ', text: res.message, timer: 1600, showConfirmButton: false });
                    loadUsageLogs(1);
                } else {
                    Swal.fire({ icon: 'error', title: 'ลบไม่สำเร็จ', text: res.message || 'เกิดข้อผิดพลาด' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
            }
        }

        async function clearAllUsageLogs() {
            const confirm = await Swal.fire({
                title: 'ล้างประวัติการใช้งานทั้งหมด?',
                text: 'ประวัติการใช้งานของทุกไอดีในระบบจะถูกลบถาวรทั้งหมด ไม่สามารถกู้คืนได้',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#dc2626',
                cancelButtonColor: '#64748b',
                confirmButtonText: 'ยืนยันล้างทั้งหมด',
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;

            try {
                const res = await apiPost({ action: 'clearAdminUsageLogs', username: '' });
                if (res.success) {
                    Swal.fire({ icon: 'success', title: 'ล้างประวัติสำเร็จ', text: res.message, timer: 1600, showConfirmButton: false });
                    loadUsageLogs(1);
                } else {
                    Swal.fire({ icon: 'error', title: 'ล้างไม่สำเร็จ', text: res.message || 'เกิดข้อผิดพลาด' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: err.message });
            }
        }

        document.getElementById('histSearchInput')?.addEventListener('input', () => {
            clearTimeout(histSearchTimer);
            histSearchTimer = setTimeout(() => loadUsageLogs(1), 320);
        });

        // Close on ESC key or backdrop click
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') closeUserForm();
        });
        document.getElementById('userFormPanel')?.addEventListener('click', (e) => {
            if (e.target.id === 'userFormPanel') closeUserForm();
        });

        // Initialize on DOM ready
        document.addEventListener('DOMContentLoaded', () => {
            renderCategorizedPermissions(['dashboard']);
            loadUsers();
            if (initialActiveTab === 'history') {
                switchUsersTab('history');
            } else {
                updateHistoryLockUi();
            }
        });
    </script>
</body>
</html>

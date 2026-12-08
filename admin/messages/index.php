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
    <title>ข้อความติดต่อ (Inbox) | DIGIT Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">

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

        <!-- Mobile Header -->
        <header class="md:hidden bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-xs">
            <div class="flex items-center gap-3">
                <button type="button"
                    onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')"
                    class="w-10 h-10 flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-blue-600 to-cyan-500 flex items-center justify-center text-white shadow-xs">
                        <i class="ph-bold ph-envelope-open text-base"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">ข้อความติดต่อ</span>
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
                            <i class="ph-bold ph-envelope-open"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">ข้อความติดต่อ (Inbox)</h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-blue-100 text-blue-700 font-bold text-[11px] border border-blue-200 hidden sm:inline-block">Admin Portal</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">การรับข้อความแจ้งปัญหาและสอบถามจากนักศึกษา</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-start sm:self-center shrink-0">
                        <button type="button" onclick="loadMessages(true)" class="px-4 py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-medium rounded-xl shadow-xs hover:border-slate-300 transition-all flex items-center gap-2">
                            <i class="ph-bold ph-arrows-clockwise text-blue-600" id="refreshIcon"></i>
                            <span>รีเฟรช</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Metric Summary Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <!-- Total -->
                    <div onclick="filterByStatus('all')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ข้อความทั้งหมด</span>
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-tray"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-bold text-slate-900 font-outfit" id="stat-total">0</span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </div>

                    <!-- Unread -->
                    <div onclick="filterByStatus('unread')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-red-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
                                <span>ยังไม่อ่าน</span>
                            </span>
                            <div class="w-8 h-8 rounded-xl bg-red-50 text-red-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-envelope"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-bold text-red-600 font-outfit" id="stat-unread">0</span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </div>

                    <!-- Read -->
                    <div onclick="filterByStatus('read')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">อ่านแล้ว</span>
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-envelope-open"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-bold text-emerald-600 font-outfit" id="stat-read">0</span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </div>

                    <!-- Students -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-slate-300 transition-all group">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">นักศึกษาที่ติดต่อ</span>
                            <div class="w-8 h-8 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-student"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-bold text-purple-600 font-outfit" id="stat-students">0</span>
                            <span class="text-xs text-slate-400">คน</span>
                        </div>
                    </div>
                </div>

                <!-- Filter & Search Toolbar Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                    <div class="flex flex-col md:flex-row items-stretch md:items-center justify-between gap-3">
                        <!-- Search Box -->
                        <div class="relative flex-1">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="searchInput" oninput="applyFilters()"
                                   placeholder="ค้นหาตามรหัสนักศึกษา, หัวข้อเรื่อง, หรือเนื้อหาข้อความ..."
                                   class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-blue-500 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all">
                            <button type="button" onclick="clearSearch()" id="clearSearchBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600">
                                <i class="ph-bold ph-x text-sm"></i>
                            </button>
                        </div>

                        <!-- Status Filter Tabs -->
                        <div class="flex items-center gap-1.5 bg-slate-100/80 p-1 rounded-xl shrink-0 overflow-x-auto text-xs">
                            <button type="button" onclick="filterByStatus('all')" id="tab-all"
                                    class="status-tab px-3 py-1.5 rounded-lg font-semibold transition-all bg-white text-blue-600 shadow-xs">
                                ทั้งหมด (<span id="count-tab-all">0</span>)
                            </button>
                            <button type="button" onclick="filterByStatus('unread')" id="tab-unread"
                                    class="status-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all">
                                ยังไม่อ่าน (<span id="count-tab-unread">0</span>)
                            </button>
                            <button type="button" onclick="filterByStatus('read')" id="tab-read"
                                    class="status-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all">
                                อ่านแล้ว (<span id="count-tab-read">0</span>)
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
                                    <th class="py-4 px-5 w-44">วันที่ / เวลา</th>
                                    <th class="py-4 px-5 w-40">รหัสนักศึกษา</th>
                                    <th class="py-4 px-5">หัวข้อเรื่อง & เนื้อหา</th>
                                    <th class="py-4 px-5 w-32 text-center">สถานะ</th>
                                    <th class="py-4 px-5 w-36 text-center">การดำเนินการ</th>
                                </tr>
                            </thead>
                            <tbody id="messages-tbody" class="text-sm divide-y divide-slate-100">
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400">
                                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500"></i>
                                        <p class="text-xs text-slate-500 mt-2">กำลังโหลดข้อความติดต่อ...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Mobile & Tablet Card View (md:hidden) -->
                <div id="messages-mobile-cards" class="md:hidden space-y-3">
                    <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500"></i>
                        <p class="text-xs text-slate-500 mt-2">กำลังโหลดข้อความติดต่อ...</p>
                    </div>
                </div>

                <!-- Empty State Block -->
                <div id="empty-state" class="hidden bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-blue-50 text-blue-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                        <i class="ph-bold ph-chat-circle-dots"></i>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบข้อความติดต่อ</h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1" id="empty-desc">
                        ยังไม่มีข้อความติดต่อ หรือไม่พบข้อมูลที่ตรงกับเงื่อนไขการค้นหา
                    </p>
                </div>

            </div>
        </main>
    </div>

    <!-- Read Message Modal -->
    <div id="readModal" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-5 sm:p-7 max-w-lg w-full relative shadow-2xl border border-slate-100 max-h-[92vh] flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="min-w-0 pr-2">
                    <div class="flex items-center gap-2 mb-1">
                        <span id="modal-status-badge" class="px-2.5 py-0.5 rounded-full text-[11px] font-bold">สถานะ</span>
                        <span class="text-xs text-slate-400 flex items-center gap-1">
                            <i class="ph-bold ph-clock"></i>
                            <span id="modal-date">-</span>
                        </span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug break-words" id="modal-topic">หัวข้อ</h3>
                </div>
                <button type="button" onclick="closeReadModal()"
                        class="w-9 h-9 bg-slate-100 hover:bg-slate-200 rounded-xl text-slate-600 flex items-center justify-center transition-colors shrink-0">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Modal Body (Scrollable) -->
            <div class="flex-1 overflow-y-auto py-4 space-y-4 custom-scrollbar">
                <!-- Student Info Card -->
                <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                            <i class="ph-bold ph-student"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">รหัสนักศึกษาผู้ส่ง</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 font-mono truncate" id="modal-student-id">xxxxxxxxx</p>
                        </div>
                    </div>
                    <button type="button" onclick="copyStudentId()" title="คัดลอกรหัสนักศึกษา"
                            class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 hover:bg-blue-50 hover:text-blue-600 hover:border-blue-200 text-slate-600 text-xs font-medium transition-all flex items-center gap-1 shrink-0">
                        <i class="ph-bold ph-copy"></i>
                        <span class="hidden sm:inline">คัดลอก</span>
                    </button>
                </div>

                <!-- Message Content -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">เนื้อหาข้อความ:</label>
                    <div class="p-4 bg-slate-50/70 border border-slate-200 rounded-2xl text-slate-800 text-xs sm:text-sm leading-relaxed whitespace-pre-wrap min-h-[120px] max-h-[300px] overflow-y-auto custom-scrollbar select-text"
                         id="modal-message">
                        กำลังโหลดเนื้อหาข้อความ...
                    </div>
                </div>
            </div>

            <!-- Modal Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5">
                <button type="button" onclick="closeReadModal()"
                        class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors">
                    ปิดหน้าต่าง
                </button>
                <button type="button" id="btn-modal-delete"
                        class="w-full sm:w-auto px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 font-semibold text-xs sm:text-sm rounded-xl transition-colors flex items-center justify-center gap-1.5">
                    <i class="ph-bold ph-trash"></i>
                    <span>ลบข้อความ</span>
                </button>
                <button type="button" id="btn-mark-read"
                        class="w-full sm:w-auto px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-semibold text-xs sm:text-sm rounded-xl transition-all shadow-md shadow-blue-500/20 flex items-center justify-center gap-1.5 hidden">
                    <i class="ph-bold ph-check"></i>
                    <span>รับทราบ (ทำเครื่องหมายว่าอ่านแล้ว)</span>
                </button>
            </div>
        </div>
    </div>

    <!-- JavaScript Interactive Logic -->
    <script>
        const API_URL = '../../api/index.php';
        let allMessages = [];
        let currentFilterStatus = 'all';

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

        // Load Messages from API
        async function loadMessages(isManualRefresh = false) {
            const tbody = document.getElementById('messages-tbody');
            const mobileCards = document.getElementById('messages-mobile-cards');
            const refreshIcon = document.getElementById('refreshIcon');

            if (refreshIcon) refreshIcon.classList.add('animate-spin');

            try {
                const fd = new FormData();
                fd.append('action', 'getContacts');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success && Array.isArray(result.data)) {
                    allMessages = result.data;
                    updateStats();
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
                    allMessages = [];
                    updateStats();
                    renderMessages([]);
                }
            } catch (e) {
                console.error(e);
                tbody.innerHTML = `<tr><td colspan="5" class="py-10 text-center text-rose-500"><i class="ph-bold ph-warning-circle text-2xl mb-1"></i><p class="text-xs">เกิดข้อผิดพลาดในการโหลดข้อความ</p></td></tr>`;
                mobileCards.innerHTML = `<div class="p-6 text-center text-rose-500 bg-white rounded-2xl border border-rose-200"><i class="ph-bold ph-warning-circle text-2xl mb-1"></i><p class="text-xs">เกิดข้อผิดพลาดในการโหลดข้อความ</p></div>`;
            } finally {
                if (refreshIcon) {
                    setTimeout(() => refreshIcon.classList.remove('animate-spin'), 400);
                }
            }
        }

        // Update Statistics Counters
        function updateStats() {
            const total = allMessages.length;
            const unread = allMessages.filter(m => m.status === 'unread').length;
            const read = total - unread;
            
            // Unique students
            const uniqueStudents = new Set(allMessages.map(m => m.student_id).filter(Boolean)).size;

            document.getElementById('stat-total').textContent = total;
            document.getElementById('stat-unread').textContent = unread;
            document.getElementById('stat-read').textContent = read;
            document.getElementById('stat-students').textContent = uniqueStudents;

            document.getElementById('count-tab-all').textContent = total;
            document.getElementById('count-tab-unread').textContent = unread;
            document.getElementById('count-tab-read').textContent = read;
        }

        // Apply Status Filter and Search Query
        function applyFilters() {
            const q = document.getElementById('searchInput').value.trim().toLowerCase();
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', q.length === 0);
            }

            let filtered = allMessages;

            if (currentFilterStatus === 'unread') {
                filtered = filtered.filter(m => m.status === 'unread');
            } else if (currentFilterStatus === 'read') {
                filtered = filtered.filter(m => m.status !== 'unread');
            }

            if (q) {
                filtered = filtered.filter(m => {
                    const sid = (m.student_id || '').toLowerCase();
                    const topic = (m.topic || '').toLowerCase();
                    const msg = (m.message || '').toLowerCase();
                    return sid.includes(q) || topic.includes(q) || msg.includes(q);
                });
            }

            renderMessages(filtered);
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            applyFilters();
            document.getElementById('searchInput').focus();
        }

        function filterByStatus(status) {
            currentFilterStatus = status;

            ['all', 'unread', 'read'].forEach(s => {
                const tab = document.getElementById(`tab-${s}`);
                if (!tab) return;
                if (s === status) {
                    tab.className = 'status-tab px-3 py-1.5 rounded-lg font-semibold transition-all bg-white text-blue-600 shadow-xs';
                } else {
                    tab.className = 'status-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all';
                }
            });

            applyFilters();
        }

        // Render Desktop Table and Mobile Cards
        function renderMessages(messages) {
            const tbody = document.getElementById('messages-tbody');
            const mobileContainer = document.getElementById('messages-mobile-cards');
            const emptyState = document.getElementById('empty-state');
            const desktopTableWrapper = document.getElementById('desktop-table-container');

            if (messages.length === 0) {
                tbody.innerHTML = '';
                mobileContainer.innerHTML = '';
                emptyState.classList.remove('hidden');
                if (desktopTableWrapper) desktopTableWrapper.classList.add('md:hidden');
                return;
            }

            emptyState.classList.add('hidden');
            if (desktopTableWrapper) desktopTableWrapper.classList.remove('md:hidden');

            let tableHtml = '';
            let mobileHtml = '';

            messages.forEach(m => {
                const dateObj = new Date(m.created_at);
                const dateStr = dateObj.toLocaleDateString('th-TH', { year: 'numeric', month: 'short', day: 'numeric' });
                const timeStr = dateObj.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
                const isUnread = (m.status === 'unread');

                // Status Badge
                const statusBadge = isUnread 
                    ? `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 text-rose-600 border border-rose-200">
                         <span class="w-1.5 h-1.5 rounded-full bg-rose-500 animate-pulse"></span>
                         <span>ยังไม่อ่าน</span>
                       </span>`
                    : `<span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                         <i class="ph-bold ph-check"></i>
                         <span>อ่านแล้ว</span>
                       </span>`;

                const rowBg = isUnread ? 'bg-blue-50/40 hover:bg-blue-50/80 font-medium' : 'bg-white hover:bg-slate-50/80';

                // Desktop Table Row
                tableHtml += `
                <tr class="${rowBg} transition-colors group">
                    <td class="py-4 px-5 text-xs text-slate-600">
                        <div class="font-medium text-slate-800">${escapeHTML(dateStr)}</div>
                        <div class="text-[11px] text-slate-400 font-mono mt-0.5">${escapeHTML(timeStr)} น.</div>
                    </td>
                    <td class="py-4 px-5">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-800 text-xs font-mono font-bold border border-slate-200">
                            ${escapeHTML(m.student_id || 'ไม่ระบุ')}
                        </span>
                    </td>
                    <td class="py-4 px-5">
                        <div class="font-bold text-slate-900 group-hover:text-blue-600 transition-colors cursor-pointer" onclick="viewMessage(${m.id})">
                            ${escapeHTML(m.topic)}
                        </div>
                        <div class="text-xs text-slate-500 truncate max-w-md mt-0.5">
                            ${escapeHTML(m.message)}
                        </div>
                    </td>
                    <td class="py-4 px-5 text-center">
                        ${statusBadge}
                    </td>
                    <td class="py-4 px-5 text-center">
                        <div class="flex items-center justify-center gap-1.5">
                            <button type="button" onclick="viewMessage(${m.id})"
                                    class="px-3 py-1.5 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white text-xs font-semibold transition-all shadow-2xs flex items-center gap-1"
                                    title="อ่านข้อความ">
                                <i class="ph-bold ph-eye"></i>
                                <span>เปิดอ่าน</span>
                            </button>
                            <button type="button" onclick="deleteMessage(${m.id})"
                                    class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-500 text-rose-500 hover:text-white text-xs transition-all flex items-center justify-center shadow-2xs"
                                    title="ลบข้อความ">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;

                // Mobile Card View
                mobileHtml += `
                <div class="bg-white rounded-2xl p-4 border ${isUnread ? 'border-blue-200 bg-blue-50/20' : 'border-slate-200'} shadow-xs hover:shadow-sm transition-all space-y-3">
                    <div class="flex items-center justify-between gap-2 text-xs">
                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-700 font-mono font-bold text-[11px] border border-slate-200">
                            <i class="ph-bold ph-student text-slate-400"></i>
                            <span>${escapeHTML(m.student_id || 'ไม่ระบุ')}</span>
                        </span>
                        <div class="flex items-center gap-2">
                            ${statusBadge}
                        </div>
                    </div>

                    <div onclick="viewMessage(${m.id})" class="cursor-pointer">
                        <h4 class="font-bold text-slate-900 text-sm leading-snug hover:text-blue-600 transition-colors">
                            ${escapeHTML(m.topic)}
                        </h4>
                        <p class="text-xs text-slate-500 line-clamp-2 mt-1 leading-relaxed">
                            ${escapeHTML(m.message)}
                        </p>
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                        <span class="text-[11px] text-slate-400 flex items-center gap-1">
                            <i class="ph-bold ph-clock"></i>
                            <span>${escapeHTML(dateStr)} ${escapeHTML(timeStr)}</span>
                        </span>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="viewMessage(${m.id})"
                                    class="px-3 py-1.5 rounded-xl bg-blue-600 text-white font-semibold text-xs shadow-xs hover:bg-blue-700 transition-all flex items-center gap-1">
                                <i class="ph-bold ph-eye"></i>
                                <span>เปิดอ่าน</span>
                            </button>
                            <button type="button" onclick="deleteMessage(${m.id})"
                                    class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-500 hover:text-white transition-all flex items-center justify-center"
                                    title="ลบข้อความ">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </div>
                </div>`;
            });

            tbody.innerHTML = tableHtml;
            mobileContainer.innerHTML = mobileHtml;
        }

        // View Message in Modal
        let activeModalMessageId = null;

        function viewMessage(id) {
            const msg = allMessages.find(m => m.id == id);
            if (!msg) return;

            activeModalMessageId = id;

            const isUnread = (msg.status === 'unread');
            const dateObj = new Date(msg.created_at);
            const dateStr = dateObj.toLocaleDateString('th-TH', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' });

            document.getElementById('modal-topic').textContent = msg.topic || 'ไม่มีหัวข้อ';
            document.getElementById('modal-date').textContent = dateStr + ' น.';
            document.getElementById('modal-student-id').textContent = msg.student_id || 'ไม่ระบุรหัสนักศึกษา';
            document.getElementById('modal-message').textContent = msg.message || '-';

            const statusBadge = document.getElementById('modal-status-badge');
            if (isUnread) {
                statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-100 text-rose-700 border border-rose-200';
                statusBadge.textContent = 'ยังไม่อ่าน';
            } else {
                statusBadge.className = 'px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 text-emerald-700 border border-emerald-200';
                statusBadge.textContent = 'อ่านแล้ว';
            }

            const btnRead = document.getElementById('btn-mark-read');
            if (isUnread) {
                btnRead.classList.remove('hidden');
                btnRead.onclick = () => markAsRead(id);
            } else {
                btnRead.classList.add('hidden');
            }

            const btnDelete = document.getElementById('btn-modal-delete');
            btnDelete.onclick = () => {
                closeReadModal();
                deleteMessage(id);
            };

            document.getElementById('readModal').classList.remove('hidden');
        }

        function closeReadModal() {
            document.getElementById('readModal').classList.add('hidden');
            activeModalMessageId = null;
        }

        // Copy student ID helper
        function copyStudentId() {
            const sid = document.getElementById('modal-student-id').textContent.trim();
            if (sid && sid !== 'xxxxxxxxx' && sid !== 'ไม่ระบุรหัสนักศึกษา') {
                navigator.clipboard.writeText(sid).then(() => {
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    Toast.fire({
                        icon: 'success',
                        title: `คัดลอกรหัส ${sid} เรียบร้อย`
                    });
                });
            }
        }

        // Mark as Read Action
        async function markAsRead(id) {
            try {
                const fd = new FormData();
                fd.append('action', 'markContactRead');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                fd.append('id', id);

                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success) {
                    closeReadModal();
                    loadMessages();
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    Toast.fire({
                        icon: 'success',
                        title: 'ทำเครื่องหมายว่าอ่านแล้วเรียบร้อย'
                    });
                }
            } catch (e) {
                console.error(e);
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถบันทึกสถานะได้',
                    confirmButtonColor: '#2563eb'
                });
            }
        }

        // Delete Message Action
        async function deleteMessage(id) {
            const confirmResult = await Swal.fire({
                title: 'ยืนยันการลบข้อความ?',
                text: 'เมื่อลบแล้ว ข้อความนี้จะไม่สามารถกู้คืนได้อีก',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ลบข้อความ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b'
            });

            if (!confirmResult.isConfirmed) return;

            try {
                const fd = new FormData();
                fd.append('action', 'deleteContact');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                fd.append('id', id);

                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();

                if (result.success) {
                    loadMessages();
                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    Toast.fire({
                        icon: 'success',
                        title: 'ลบข้อความเรียบร้อย'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ลบไม่สำเร็จ',
                        text: result.message || 'เกิดข้อผิดพลาดในการลบ',
                        confirmButtonColor: '#2563eb'
                    });
                }
            } catch (e) {
                console.error(e);
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ในขณะนี้',
                    confirmButtonColor: '#2563eb'
                });
            }
        }

        // Close modal on Escape key press or clicking backdrop
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !document.getElementById('readModal').classList.contains('hidden')) {
                closeReadModal();
            }
        });

        document.getElementById('readModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('readModal')) {
                closeReadModal();
            }
        });

        document.addEventListener('DOMContentLoaded', () => {
            loadMessages();
        });
    </script>
</body>

</html>

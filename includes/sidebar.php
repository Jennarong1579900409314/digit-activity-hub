<?php
require_once __DIR__ . '/../config/app.php';

// Admin Sidebar Navigation
$current_page = basename($_SERVER['PHP_SELF']);

// Mandatory Password Change Guard for First Login / Forced Password Reset
if (!empty($_SESSION['admin_must_change_password']) && $current_page !== 'change_password.php') {
    header("Location: " . app_url('admin/change_password.php?first_login=1'));
    exit;
}

$perms = $_SESSION['admin_permissions'] ?? [];
$hasAccess = function($menu) use ($perms) {
    if (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') return true;
    if (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru') return true;
    if (empty($perms) || in_array('all', $perms)) return true;
    return in_array($menu, $perms);
};

// Helper for active link styles
if (!function_exists('getLinkStyle')) {
    function getLinkStyle($menu_keyword) {
        $is_active = strpos($_SERVER['PHP_SELF'], $menu_keyword) !== false;
        if ($is_active) {
            return 'bg-blue-50/90 text-blue-600 font-semibold shadow-xs rounded-xl md:rounded-l-none md:rounded-r-xl border-l-4 border-blue-600';
        }
        return 'text-slate-600 hover:bg-slate-50 hover:text-blue-600 rounded-xl md:rounded-l-none md:rounded-r-xl border-l-4 border-transparent font-normal';
    }
}

// Fetch pending activities count
$pending_activities_count = 0;
try {
    global $pdo;
    if (!isset($pdo) && file_exists(__DIR__ . '/../config/database.php')) {
        require_once __DIR__ . '/../config/database.php';
    }
    if (!function_exists('get_cached_data') && file_exists(__DIR__ . '/../config/cache.php')) {
        require_once __DIR__ . '/../config/cache.php';
    }

    if (function_exists('get_cached_data')) {
        $pending_activities_count = get_cached_data('pending_activities_sidebar_count', 30, function() {
            global $pdo;
            if (isset($pdo) && is_object($pdo)) {
                return $pdo->query("SELECT COUNT(*) FROM activities WHERE approval_status = 'pending'")->fetchColumn();
            }
            return 0;
        });
    } elseif (isset($pdo) && is_object($pdo)) {
        $pending_activities_count = $pdo->query("SELECT COUNT(*) FROM activities WHERE approval_status = 'pending'")->fetchColumn();
    }
} catch (Throwable $e) {}

// Auto-record Admin Page Usage History (lightweight, deduplicated)
$usageLogPdo = (isset($pdo) && $pdo instanceof PDO) ? $pdo : (($GLOBALS['pdo'] ?? null) instanceof PDO ? $GLOBALS['pdo'] : null);
if (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true && $usageLogPdo instanceof PDO) {
    try {
        require_once __DIR__ . '/admin_usage_log.php';
        $reqMethod = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        $pageMeta = admin_usage_log_resolve_page_meta($_SERVER['PHP_SELF'] ?? $_SERVER['REQUEST_URI'] ?? '');
        $evtType = ($reqMethod === 'POST') ? 'form_submit' : 'page_view';
        $evtLabel = ($reqMethod === 'POST')
            ? ('ส่งข้อมูลในหน้า ' . $pageMeta['module'])
            : $pageMeta['label'];
        record_admin_usage($usageLogPdo, [
            'event_type' => $evtType,
            'module' => $pageMeta['module'],
            'action_label' => $evtLabel,
            'method' => $reqMethod,
            'request_path' => (string)($_SERVER['REQUEST_URI'] ?? $_SERVER['PHP_SELF'] ?? ''),
            'details' => ($reqMethod === 'POST' && !empty($_POST)) ? $_POST : null,
        ]);
    } catch (Throwable $e) {}
}
?>
<script>
function escapeHTML(str) {
    if (str === null || str === undefined) return '';
    return String(str).replace(/[&<>'"`]/g, function (tag) {
        var charsToReplace = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;', '`': '&#x60;' };
        return charsToReplace[tag] || tag;
    });
}
(function() {
    const adminCsrfToken = <?= json_encode(function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '')) ?>;
    if (adminCsrfToken && typeof window.fetch === 'function') {
        const origFetch = window.fetch.bind(window);
        window.fetch = function(input, init) {
            try {
                const url = (typeof input === 'string') ? input : (input && input.url ? input.url : '');
                const method = String((init && init.method) || (input && input.method) || 'GET').toUpperCase();
                if (method === 'POST' && (!/^https?:\/\//i.test(url) || url.startsWith(window.location.origin))) {
                    const nextInit = Object.assign({}, init || {});
                    const headers = new Headers(nextInit.headers || {});
                    if (!headers.has('X-CSRF-Token') && !headers.has('X-CSRF-TOKEN')) {
                        headers.set('X-CSRF-TOKEN', adminCsrfToken);
                    }
                    nextInit.headers = headers;
                    return origFetch(input, nextInit);
                }
            } catch (e) {}
            return origFetch(input, init);
        };
    }
})();
</script>
<link rel="stylesheet" href="<?= app_url('assets/css/kasalongkham.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/kasalongkham.css') ?: '1' ?>">
<style>
    /* CRRU Kasalongkham Font for all Headings & Titles in Admin */
    h1, h2, h3, h4, h5, h6,
    .sidebar-logo-text h2,
    .sidebar-section-title,
    .font-heading,
    .font-kasalongkham,
    .kasalongkham,
    .page-title,
    .section-title,
    .card-title,
    .modal-title {
        font-family: 'Kasalongkham', 'Prompt', 'Outfit', sans-serif !important;
        letter-spacing: -0.01em;
    }

    /* Ensure sidebar acts as flex container when unhidden on mobile */
    #admin-sidebar:not(.hidden) {
        display: flex !important;
    }
    
    @media (min-width: 768px) {
        /* Collapsed State Styles (Only apply when NOT hovered, on Desktop only) */
        #admin-sidebar:not(:hover) {
            width: 5.5rem !important; /* w-22 */
        }
        #admin-sidebar:not(:hover) .sidebar-text,
        #admin-sidebar:not(:hover) .sidebar-logo-text,
        #admin-sidebar:not(:hover) .sidebar-section-title,
        #admin-sidebar:not(:hover) .sidebar-user-info,
        #admin-sidebar:not(:hover) .sidebar-logout-btn,
        #admin-sidebar:not(:hover) .sidebar-search-container {
            display: none !important;
            opacity: 0;
        }
        #admin-sidebar:not(:hover) .sidebar-user-container {
            justify-content: center !important;
            padding: 0.5rem !important;
            background: transparent !important;
            border-color: transparent !important;
            box-shadow: none !important;
        }
        #admin-sidebar:not(:hover) .sidebar-header {
            padding-left: 0 !important;
            padding-right: 0 !important;
            justify-content: center !important;
        }
        #admin-sidebar:not(:hover) .nav-item {
            justify-content: center !important;
            padding-left: 0 !important;
            padding-right: 0 !important;
            border-radius: 0.75rem !important;
            margin: 0 0.5rem;
        }
        #admin-sidebar:not(:hover) .nav-item i {
            margin-right: 0 !important;
            font-size: 1.5rem !important;
        }
    }
    
    /* Ensure smooth transitions for texts and icons when hovering */
    .sidebar-text, .sidebar-logo-text, .sidebar-section-title, .sidebar-user-info, .sidebar-logout-btn {
        transition: opacity 0.3s ease;
    }
</style>
<!-- Mobile Overlay -->
<div id="admin-sidebar-overlay" class="fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-40 hidden md:hidden" onclick="document.getElementById('admin-sidebar').classList.add('hidden'); this.classList.add('hidden')"></div>

<aside id="admin-sidebar" class="w-72 bg-white text-slate-800 min-h-screen hidden md:flex flex-col flex-shrink-0 border-r border-slate-200 relative md:relative fixed inset-y-0 left-0 z-50 shadow-xl shadow-slate-200/50 transition-all duration-300 ease-in-out">
    
    <!-- Close Button (Mobile Only) -->
    <button type="button" onclick="document.getElementById('admin-sidebar').classList.add('hidden'); document.getElementById('admin-sidebar-overlay').classList.add('hidden')" class="md:hidden absolute top-6 right-4 w-8 h-8 flex items-center justify-center bg-slate-800 hover:bg-slate-700 text-white rounded-lg transition-colors z-20">
        <i class="ph-bold ph-x text-lg"></i>
    </button>
    <!-- Subtle Background Glow -->
    <div class="absolute top-0 left-0 w-full h-64 bg-gradient-to-b from-blue-600/10 to-transparent pointer-events-none"></div>

    <div class="p-8 pb-6 relative z-10 flex items-center sidebar-header transition-all duration-300">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 rounded-xl flex items-center justify-center shadow-lg shrink-0" style="background: linear-gradient(to bottom right, #2563eb, #06b6d4); box-shadow: 0 10px 15px -3px rgba(59, 130, 246, 0.3);">
                <i class="ph-bold ph-fingerprint text-xl text-white drop-shadow-md"></i>
            </div>
            <div class="sidebar-logo-text whitespace-nowrap overflow-hidden transition-all duration-300">
                <h2 class="text-xl font-black text-black tracking-tight leading-none">DIGIT<span class="text-blue-600">.CRRU</span></h2>
                <p class="text-[10px] text-slate-500 uppercase tracking-widest font-bold mt-1">Management System</p>
            </div>
        </div>
    </div>

    <!-- Digital Clock Widget (Global for all Admin Pages) -->
    <div class="px-5 pb-4 sidebar-text transition-all duration-300">
        <div class="bg-white rounded-2xl p-4 shadow-sm shadow-red-100/50 border border-red-200 flex flex-col items-center justify-center text-center relative overflow-hidden group">
            <!-- Decorative Glow -->
            <div class="absolute -top-6 -right-6 w-20 h-20 bg-red-50 rounded-full blur-xl pointer-events-none group-hover:scale-150 transition-transform duration-700"></div>
            
            <p id="global-digital-date" class="text-[11px] text-red-500 font-bold mb-1.5 relative z-10 uppercase tracking-wider">วันจันทร์ที่ 1 ม.ค. 67</p>
            <div class="flex items-center gap-2 relative z-10">
                <i class="ph-fill ph-clock text-red-500 text-[22px] animate-pulse"></i>
                <span id="global-digital-clock" class="text-3xl font-black text-red-600 tracking-widest leading-none font-outfit">00:00:00</span>
            </div>
        </div>
    </div>

    <script>
        function updateGlobalDigitalClock() {
            const now = new Date();
            const timeString = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
            const dateString = now.toLocaleDateString('th-TH', { weekday: 'short', year: '2-digit', month: 'short', day: 'numeric' });
            
            const clockEl = document.getElementById('global-digital-clock');
            const dateEl = document.getElementById('global-digital-date');
            
            if (clockEl) clockEl.innerText = timeString;
            if (dateEl) dateEl.innerText = 'วัน' + dateString;
        }
        setInterval(updateGlobalDigitalClock, 1000);
        updateGlobalDigitalClock();
    </script>
    
    <nav class="flex-1 px-2 md:px-4 space-y-1.5 overflow-y-auto custom-scrollbar relative z-10 mt-2">
        
        <!-- Sidebar Search -->
        <div class="px-2 mb-4 sidebar-search-container transition-all duration-300">
            <div class="relative">
                <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                <input type="text" id="sidebar-menu-search" placeholder="ค้นหาเมนู..." class="w-full bg-slate-50/80 border border-slate-200 text-slate-700 text-sm font-light rounded-xl pl-9 pr-3 py-2.5 focus:outline-none focus:border-blue-400 focus:bg-white focus:ring-2 focus:ring-blue-100 transition-all placeholder:font-light">
            </div>
        </div>

        <script>
            document.getElementById('sidebar-menu-search')?.addEventListener('input', function(e) {
                const term = e.target.value.toLowerCase().trim();
                const navItems = document.querySelectorAll('#admin-sidebar .nav-item');
                const sections = document.querySelectorAll('#admin-sidebar .sidebar-section-title');
                
                navItems.forEach(item => {
                    const text = item.textContent.toLowerCase();
                    if (text.includes(term)) {
                        item.style.display = 'flex';
                    } else {
                        item.style.display = 'none';
                    }
                });

                sections.forEach(sec => {
                    sec.style.display = term ? 'none' : 'block';
                });
            });
        </script>

        <!-- 1. ภาพรวมและข้อความ (Main & Overview) -->
        <?php if($hasAccess('dashboard') || $hasAccess('all') || $hasAccess('grievance') || $hasAccess('grievance_all') || $hasAccess('grievance_academic') || $hasAccess('grievance_coop') || $hasAccess('grievance_it') || $hasAccess('grievance_student_affairs')): ?>
        <div class="px-3 pt-3 pb-1 sidebar-section-title">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                <span class="flex items-center gap-1.5 text-slate-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                    <span>ภาพรวมและข้อความ</span>
                </span>
                <span class="text-[9.5px] font-semibold text-blue-600 bg-blue-50 px-1.5 py-0.5 rounded tracking-widest">MAIN</span>
            </div>
        </div>
        
        <?php if($hasAccess('dashboard') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/dashboard.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('dashboard.php') ?>" title="ภาพรวมระบบ">
            <i class="<?= strpos($_SERVER['PHP_SELF'], 'dashboard.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-squares-four text-xl shrink-0 text-blue-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ภาพรวมระบบ</span>
        </a>

        <a href="<?= app_url('admin/messages/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/messages/') ?>" title="ข้อความติดต่อ (Inbox)">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/messages/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-envelope-open text-xl shrink-0 text-sky-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ข้อความติดต่อ (Inbox)</span>
        </a>
        <a href="<?= app_url('admin/system_feedback/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/system_feedback/') ?>" title="ผลประเมินระบบ">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/system_feedback/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-star-half text-xl shrink-0 text-amber-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ผลประเมินระบบ</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('all') || $hasAccess('grievance') || $hasAccess('grievance_all') || $hasAccess('grievance_academic') || $hasAccess('grievance_coop') || $hasAccess('grievance_it') || $hasAccess('grievance_student_affairs')): ?>
        <a href="<?= app_url('admin/grievance/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/grievance/') ?>" title="รับฟังเสียง & ร้องทุกข์">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/grievance/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-megaphone text-xl shrink-0 text-amber-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">รับฟังเสียง & ร้องทุกข์</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <!-- 2. ศิษย์เก่า & ตลาดงาน (Alumni & Careers) -->
        <?php if($hasAccess('alumni') || $hasAccess('students') || $hasAccess('jobs') || $hasAccess('all')): ?>
        <div class="px-3 pt-4 pb-1 sidebar-section-title">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                <span class="flex items-center gap-1.5 text-slate-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500"></span>
                    <span>ศิษย์เก่า & ตลาดงาน</span>
                </span>
                <span class="text-[9.5px] font-semibold text-indigo-600 bg-indigo-50 px-1.5 py-0.5 rounded tracking-widest">CAREER</span>
            </div>
        </div>

        <?php if($hasAccess('students') || $hasAccess('alumni') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/alumni/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/alumni/index.php') ?>" title="จัดการทำเนียบศิษย์เก่า">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/alumni/index.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-student text-xl shrink-0 text-indigo-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการทำเนียบศิษย์เก่า</span>
        </a>
        <a href="<?= app_url('admin/alumni/graduate_survey.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('graduate_survey') ?>" title="ติดตามภาวะการมีงานทำของบัณฑิต">
            <i class="<?= strpos($_SERVER['PHP_SELF'], 'graduate_survey') !== false ? 'ph-fill' : 'ph-bold' ?> ph-chart-line-up text-xl shrink-0 text-orange-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ภาวะการมีงานทำบัณฑิต</span>
        </a>
        <a href="<?= app_url('admin/alumni/employer_survey.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('employer_survey') ?>" title="ประเมินความพึงพอใจนายจ้าง">
            <i class="<?= strpos($_SERVER['PHP_SELF'], 'employer_survey') !== false ? 'ph-fill' : 'ph-bold' ?> ph-buildings text-xl shrink-0 text-emerald-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ประเมินความพึงพอใจนายจ้าง</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('students') || $hasAccess('alumni') || $hasAccess('jobs') || $hasAccess('news') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/jobs/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/jobs/') ?>" title="จัดการตำแหน่งงาน & ฝึกงาน">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/jobs/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-briefcase text-xl shrink-0 text-blue-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการตำแหน่งงาน & ฝึกงาน</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <!-- 3. ข้อมูลนักศึกษา & ประวัติ (Students & Records) -->
        <?php if($hasAccess('students') || $hasAccess('history') || $hasAccess('eligibility') || $hasAccess('all')): ?>
        <div class="px-3 pt-4 pb-1 sidebar-section-title">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                <span class="flex items-center gap-1.5 text-slate-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-cyan-500"></span>
                    <span>ข้อมูลนักศึกษา & ประวัติ</span>
                </span>
                <span class="text-[9.5px] font-semibold text-cyan-600 bg-cyan-50 px-1.5 py-0.5 rounded tracking-widest">STUDENTS</span>
            </div>
        </div>

        <?php if($hasAccess('students') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/students/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/students/') ?>" title="จัดการข้อมูลนักศึกษา">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/students/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-users-three text-xl shrink-0 text-cyan-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการข้อมูลนักศึกษา</span>
        </a>
        <a href="<?= app_url('admin/students/reset_requests.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/students/reset_requests.php') ?>" title="ประวัติขอรหัสใหม่">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/students/reset_requests.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-key text-xl shrink-0 text-amber-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ประวัติขอรหัสใหม่</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('eligibility') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/reports/eligibility.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('eligibility.php') ?>" title="สรุปสิทธิฝึกประสบการณ์">
            <i class="<?= strpos($_SERVER['PHP_SELF'], 'eligibility.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-graduation-cap text-xl shrink-0 text-teal-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">สรุปสิทธิฝึกประสบการณ์</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('history') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/history/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/history/') ?>" title="ประวัติเข้าร่วมกิจกรรม">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/history/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-clock-counter-clockwise text-xl shrink-0 text-slate-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ประวัติเข้าร่วมกิจกรรม</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <!-- 4. กิจกรรมและโครงการ (Activities & Events) -->
        <?php if($hasAccess('activity') || $hasAccess('all')): ?>
        <div class="px-3 pt-4 pb-1 sidebar-section-title">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                <span class="flex items-center gap-1.5 text-slate-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                    <span>กิจกรรมและโครงการ</span>
                </span>
                <span class="text-[9.5px] font-semibold text-amber-600 bg-amber-50 px-1.5 py-0.5 rounded tracking-widest">EVENTS</span>
            </div>
        </div>

        <a href="<?= app_url('admin/activity/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/activity/') ?>" title="จัดการกิจกรรม">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/activity/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-calendar-star text-xl shrink-0 text-indigo-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการกิจกรรม</span>
        </a>
        <a href="<?= app_url('admin/shirt_orders/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/shirt_orders/') ?>" title="จัดการสั่งจองเสื้อ">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/shirt_orders/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-t-shirt text-xl shrink-0 text-blue-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการสั่งจองเสื้อ</span>
        </a>
        <a href="<?= app_url('admin/lucky_draw.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('lucky_draw.php') ?>" title="สุ่มรางวัลรวม">
            <i class="<?= strpos($_SERVER['PHP_SELF'], 'lucky_draw.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-gift text-xl shrink-0 text-pink-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">สุ่มรางวัลรวม</span>
        </a>
        <a href="<?= app_url('admin/lucky_draw_winners/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/lucky_draw_winners/') ?>" title="ประวัติผู้โชคดี">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/lucky_draw_winners/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-trophy text-xl shrink-0 text-amber-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ประวัติผู้โชคดี</span>
        </a>
        <?php endif; ?>

        <!-- 5. รายงานและประเมินผล (Reports & Evaluations) -->
        <?php if($hasAccess('reports') || $hasAccess('evaluations') || $hasAccess('certificates') || $hasAccess('all')): ?>
        <div class="px-3 pt-4 pb-1 sidebar-section-title">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                <span class="flex items-center gap-1.5 text-slate-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-purple-500"></span>
                    <span>รายงานและประเมินผล</span>
                </span>
                <span class="text-[9.5px] font-semibold text-purple-600 bg-purple-50 px-1.5 py-0.5 rounded tracking-widest">REPORTS</span>
            </div>
        </div>

        <?php if($hasAccess('reports') || $hasAccess('alumni') || $hasAccess('evaluations') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/reports/executive.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('executive.php') ?>" title="สรุปรายงานต่อผู้บริหาร">
            <i class="<?= strpos($_SERVER['PHP_SELF'], 'executive.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-presentation-chart text-xl shrink-0 text-[#f15927]"></i>
            <span class="text-sm sidebar-text whitespace-nowrap font-medium text-slate-800">สรุปรายงานต่อผู้บริหาร</span>
        </a>
        <a href="<?= app_url('admin/cast/') ?>" class="nav-item flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/cast/') ?>" title="นำเสนอขึ้นจอ TV / โปรเจกเตอร์ (Cast)">
            <span class="flex items-center gap-3 min-w-0">
                <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/cast/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-screencast text-xl shrink-0 text-indigo-600"></i>
                <span class="text-sm sidebar-text whitespace-nowrap font-medium text-slate-800">นำเสนอขึ้นจอ (Cast)</span>
            </span>
            <span class="sidebar-text text-[9.5px] font-bold px-1.5 py-0.5 rounded-md bg-indigo-100 text-indigo-700 tracking-wider shrink-0">TV</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('reports') || $hasAccess('evaluations') || $hasAccess('activity') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/reports/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/reports/') ?>" title="รายงานผลโครงการ">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/reports/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-file-text text-xl shrink-0 text-blue-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">รายงานผลโครงการ</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('evaluations') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/evaluations/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/evaluations/') ?>" title="ผลประเมินโครงการ">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/evaluations/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-chart-bar text-xl shrink-0 text-violet-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ผลประเมินโครงการ</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('certificates') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/certificates/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/certificates/') ?>" title="จัดการใบประกาศฯ">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/certificates/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-certificate text-xl shrink-0 text-emerald-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการใบประกาศฯ</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>

        <!-- 6. สื่อและตั้งค่าระบบ (Media & System Settings) -->
        <?php if($hasAccess('news') || $hasAccess('settings') || $hasAccess('trash') || $hasAccess('all')): ?>
        <div class="px-3 pt-4 pb-1 sidebar-section-title">
            <div class="flex items-center justify-between text-[11px] font-bold uppercase tracking-wider">
                <span class="flex items-center gap-1.5 text-slate-600">
                    <span class="w-1.5 h-1.5 rounded-full bg-slate-500"></span>
                    <span>สื่อและตั้งค่าระบบ</span>
                </span>
                <span class="text-[9.5px] font-semibold text-slate-600 bg-slate-100 px-1.5 py-0.5 rounded tracking-widest">SYSTEM</span>
            </div>
        </div>

        <?php if($hasAccess('news') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/news/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/news/') ?>" title="จัดการข่าวสาร">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/news/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-newspaper text-xl shrink-0 text-sky-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการข่าวสาร</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('settings') || $hasAccess('all')): ?>
        <?php
            $isRootDevSidebar = isset($_SESSION['admin_user']) && trim((string)$_SESSION['admin_user']) === 'D.crru';
            $isUsersHistoryActive = $isRootDevSidebar && strpos($_SERVER['PHP_SELF'], '/admin/users/') !== false && (($_GET['tab'] ?? '') === 'history');
            $isUsersMainActive = strpos($_SERVER['PHP_SELF'], '/admin/users/') !== false && !$isUsersHistoryActive;
        ?>
        <a href="<?= app_url('admin/users/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= $isUsersMainActive ? 'bg-blue-50/90 text-blue-600 font-semibold shadow-xs rounded-xl md:rounded-l-none md:rounded-r-xl border-l-4 border-blue-600' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600 rounded-xl md:rounded-l-none md:rounded-r-xl border-l-4 border-transparent font-normal' ?>" title="จัดการผู้ใช้งานระบบ">
            <i class="<?= $isUsersMainActive ? 'ph-fill' : 'ph-bold' ?> ph-user-gear text-xl shrink-0 text-indigo-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">จัดการผู้ใช้งานระบบ</span>
        </a>
        <?php if($isRootDevSidebar): ?>
        <a href="<?= app_url('admin/users/?tab=history') ?>" class="nav-item flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= $isUsersHistoryActive ? 'bg-blue-50/90 text-blue-600 font-semibold shadow-xs rounded-xl md:rounded-l-none md:rounded-r-xl border-l-4 border-blue-600' : 'text-slate-600 hover:bg-slate-50 hover:text-blue-600 rounded-xl md:rounded-l-none md:rounded-r-xl border-l-4 border-transparent font-normal' ?>" title="เก็บประวัติการใช้งานแต่ละไอดี (สำหรับผู้พัฒนา)">
            <span class="flex items-center gap-3 min-w-0">
                <i class="<?= $isUsersHistoryActive ? 'ph-fill' : 'ph-bold' ?> ph-clock-counter-clockwise text-xl shrink-0 text-purple-600"></i>
                <span class="text-sm sidebar-text whitespace-nowrap">เก็บประวัติการใช้งานไอดี</span>
            </span>
            <span class="sidebar-text text-[9.5px] font-bold px-1.5 py-0.5 rounded-md bg-purple-100 text-purple-700 tracking-wider shrink-0">DEV</span>
        </a>
        <a href="<?= app_url('admin/security_logs/') ?>" class="nav-item flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/security_logs/') ?>" title="ประวัติการโจมตี & ความปลอดภัย (เฉพาะ D.crru)">
            <span class="flex items-center gap-3 min-w-0">
                <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/security_logs/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-shield-warning text-xl shrink-0 text-rose-600"></i>
                <span class="text-sm sidebar-text whitespace-nowrap">ประวัติการโจมตี (WAF)</span>
            </span>
            <span class="sidebar-text text-[9.5px] font-bold px-1.5 py-0.5 rounded-md bg-rose-100 text-rose-700 tracking-wider shrink-0">SEC</span>
        </a>
        <a href="<?= app_url('admin/db_health/') ?>" class="nav-item flex items-center justify-between gap-2 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/db_health/') ?>" title="ตรวจสุขภาพฐานข้อมูลบนเซิร์ฟเวอร์จริง (เฉพาะ D.crru)">
            <span class="flex items-center gap-3 min-w-0">
                <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/db_health/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-database text-xl shrink-0 text-sky-600"></i>
                <span class="text-sm sidebar-text whitespace-nowrap">ตรวจสุขภาพฐานข้อมูล</span>
            </span>
            <span class="sidebar-text text-[9.5px] font-bold px-1.5 py-0.5 rounded-md bg-sky-100 text-sky-700 tracking-wider shrink-0">DB</span>
        </a>
        <?php endif; ?>
        <a href="<?= app_url('admin/settings/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/settings/') ?> relative" title="ตั้งค่าระบบ">
            <div class="relative shrink-0">
                <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/settings/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-gear text-xl text-slate-700"></i>
                <?php if ($pending_activities_count > 0): ?>
                    <span class="absolute -top-1 -right-1 flex h-3 w-3">
                        <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                        <span class="relative inline-flex rounded-full h-3 w-3 bg-red-500 border border-white"></span>
                    </span>
                <?php endif; ?>
            </div>
            <span class="sidebar-text whitespace-nowrap flex items-center justify-between w-full text-sm">
                ตั้งค่าระบบ
                <?php if ($pending_activities_count > 0): ?>
                    <span class="bg-red-500 text-white text-[11px] font-bold px-2 py-0.5 rounded-full ml-2 shadow-xs"><?= $pending_activities_count ?></span>
                <?php endif; ?>
            </span>
        </a>
        <a href="<?= app_url('admin/evaluation_settings/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/evaluation_settings/') ?>" title="แม่แบบประเมิน">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/evaluation_settings/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-list-numbers text-xl shrink-0 text-slate-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">แม่แบบประเมิน</span>
        </a>
        <a href="<?= app_url('admin/settings_requirements.php') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/settings_requirements.php') ?>" title="เกณฑ์กิจกรรม">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/settings_requirements.php') !== false ? 'ph-fill' : 'ph-bold' ?> ph-faders text-xl shrink-0 text-slate-600"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">เกณฑ์กิจกรรม</span>
        </a>
        <?php endif; ?>

        <?php if($hasAccess('trash') || $hasAccess('all')): ?>
        <a href="<?= app_url('admin/trash/') ?>" class="nav-item flex items-center gap-3 px-4 py-2.5 rounded-xl md:rounded-l-none md:rounded-r-xl transition-all duration-200 <?= getLinkStyle('/admin/trash/') ?>" title="ถังขยะ (กู้คืน)">
            <i class="<?= strpos($_SERVER['PHP_SELF'], '/admin/trash/') !== false ? 'ph-fill' : 'ph-bold' ?> ph-trash text-xl shrink-0 text-rose-500"></i>
            <span class="text-sm sidebar-text whitespace-nowrap">ถังขยะ (กู้คืน)</span>
        </a>
        <?php endif; ?>
        <?php endif; ?>
    </nav>

    <div class="p-6 relative z-10 transition-all duration-300">
        <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 flex items-center justify-between shadow-sm sidebar-user-container transition-all duration-300">
            <div class="flex items-center gap-3 overflow-hidden">
                <div class="w-10 h-10 rounded-xl bg-white text-blue-600 flex items-center justify-center font-black shrink-0 border border-slate-200 shadow-sm" title="<?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?>">
                    <?= substr($_SESSION['admin_user'] ?? 'A', 0, 1) ?>
                </div>
                <div class="truncate sidebar-user-info transition-all duration-300">
                    <p class="text-sm font-black text-black truncate"><?= htmlspecialchars($_SESSION['admin_user'] ?? 'Admin') ?></p>
                    <p class="text-[11px] font-bold text-blue-600 uppercase tracking-wide"><?= htmlspecialchars($_SESSION['admin_role'] ?? 'Role') ?></p>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <a href="<?= app_url('admin/change_password.php') ?>" class="w-9 h-9 rounded-xl bg-slate-100 hover:bg-orange-50 text-slate-500 hover:text-[#f15927] flex items-center justify-center transition-all shadow-2xs" title="เปลี่ยนรหัสผ่าน">
                    <i class="ph-bold ph-key text-base"></i>
                </a>
                <a href="<?= app_url('admin/logout.php') ?>" class="w-9 h-9 rounded-xl bg-red-50 text-red-500 hover:bg-red-500 hover:text-white flex items-center justify-center transition-all shrink-0 sidebar-logout-btn" title="ออกจากระบบ">
                    <i class="ph-bold ph-sign-out text-base"></i>
                </a>
            </div>
        </div>
    </div>
</aside>

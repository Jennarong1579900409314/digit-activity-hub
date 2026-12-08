<style>
@keyframes logoFadeIn {
    0% { opacity: 0; transform: scale(0.5); }
    100% { opacity: 1; transform: scale(1); }
}
.logo-animate {
    animation: logoFadeIn 1.2s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
.nav-brand-lockup {
    display: inline-flex;
    align-items: center;
    gap: 0;
    padding: 4px 10px 4px 6px;
    margin-left: -6px;
    border-radius: 14px;
    text-decoration: none;
    transition: background-color 0.18s ease, transform 0.18s ease;
}
.nav-brand-lockup:hover {
    background-color: rgba(15, 23, 42, 0.04);
}
html.dark .nav-brand-lockup:hover {
    background-color: rgba(255, 255, 255, 0.06);
}
.nav-digit-logo-light { display: block; height: 34px; width: auto; object-fit: contain; transition: transform 0.2s ease; }
.nav-digit-logo-dark  { display: none;  height: 34px; width: auto; object-fit: contain; transition: transform 0.2s ease; }
html.dark .nav-digit-logo-light { display: none; }
html.dark .nav-digit-logo-dark  { display: block; }
.nav-brand-lockup:hover .nav-digit-logo-light,
.nav-brand-lockup:hover .nav-digit-logo-dark {
    transform: translateY(-0.5px);
}
.nav-brand-divider {
    display: none;
    width: 1px;
    height: 26px;
    margin: 0 12px;
    background: linear-gradient(180deg, rgba(148, 163, 184, 0.08), rgba(148, 163, 184, 0.5), rgba(148, 163, 184, 0.08));
    flex-shrink: 0;
}
.nav-brand-meta {
    display: none;
    flex-direction: column;
    justify-content: center;
    gap: 1px;
    line-height: 1.15;
}
.nav-brand-title-row {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.nav-brand-dot {
    width: 6px;
    height: 6px;
    border-radius: 999px;
    background: #f97316;
    box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.16);
    flex-shrink: 0;
}
.nav-brand-product {
    font-family: 'Outfit', 'Prompt', sans-serif;
    font-size: 13.5px;
    font-weight: 700;
    letter-spacing: -0.015em;
    color: #0f172a;
    white-space: nowrap;
}
html.dark .nav-brand-product {
    color: #f8fafc;
}
.nav-brand-sub {
    font-family: 'Prompt', sans-serif;
    font-size: 10.5px;
    font-weight: 500;
    color: #64748b;
    letter-spacing: 0.01em;
    white-space: nowrap;
}
html.dark .nav-brand-sub {
    color: #94a3b8;
}
@media (min-width: 640px) {
    .nav-digit-logo-light, .nav-digit-logo-dark { height: 38px; }
    .nav-brand-divider { display: block; }
    .nav-brand-meta { display: flex; }
}
</style>
<?php
$current_page = basename($_SERVER['PHP_SELF']);
$req_url = isset($_GET['url']) ? trim($_GET['url'], '/') : '';
if (empty($req_url) && isset($_SERVER['REQUEST_URI'])) {
    $reqPath = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?? '';
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    if ($scriptDir !== '/' && $scriptDir !== '.' && !empty($scriptDir) && strpos($reqPath, $scriptDir) === 0) {
        $reqPath = substr($reqPath, strlen($scriptDir));
    }
    $req_url = trim($reqPath, '/');
}

// When accessed via Front Controller router (index.php?url=...)
if ($current_page === 'index.php' && !empty($req_url)) {
    $first_seg = explode('/', $req_url)[0];
    $page_alias_map = [
        'home' => 'index.php',
        'index' => 'index.php',
        'activity' => 'activity.php',
        'news' => 'news.php',
        'eligibility' => 'eligibility.php',
        'request-activity' => 'request_activity.php',
        'request_activity' => 'request_activity.php',
        'reports' => 'reports.php',
        'portfolio' => 'portfolio.php',
        'portfolio-login' => 'portfolio_login.php',
        'portfolio_login' => 'portfolio_login.php',
        'portfolio-register' => 'portfolio_register.php',
        'portfolio_register' => 'portfolio_register.php',
        'reset-password' => 'reset_password.php',
        'reset_password' => 'reset_password.php',
        'checkin' => 'checkin.php',
        'shirt-order' => 'shirt_order.php',
        'shirt_order' => 'shirt_order.php',
        'student-hub' => 'student_hub.php',
        'student_hub' => 'student_hub.php',
        'card' => 'freshman_card.php',
        'freshman_card' => 'freshman_card.php',
        'manual' => 'manual.php',
        'certificate' => 'certificate.php',
        'alumni' => 'alumni.php',
        'employment' => 'alumni.php',
        'graduate-employment' => 'alumni.php',
        'graduate_survey' => 'graduate_survey.php',
        'graduate-survey' => 'graduate_survey.php',
        'employer_survey' => 'employer_survey.php',
        'employer-survey' => 'employer_survey.php',
        'jobs' => 'jobs.php',
        'grievance' => 'grievance.php',
        'about' => 'about.php',
        'contact' => 'contact.php',
        'maintenance' => 'maintenance.php',
    ];
    $current_page = $page_alias_map[$first_seg] ?? ($first_seg . '.php');
}

// Check if there are any news articles (cached in session for 5 minutes)
$hasNews = false;
$has_public_reports = false;
try {
    if (isset($pdo)) {
        $now = time();
        if (isset($_SESSION['nav_counts_cache']) && ($now - ($_SESSION['nav_counts_cache']['ts'] ?? 0)) < 300) {
            $hasNews = $_SESSION['nav_counts_cache']['hasNews'] ?? false;
            $has_public_reports = $_SESSION['nav_counts_cache']['has_public_reports'] ?? false;
        } else {
            $newsCount = (int)$pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
            $hasNews = $newsCount > 0;
            
            $reportCount = (int)$pdo->query("SELECT COUNT(*) FROM project_operational_reports WHERE is_public = 1")->fetchColumn();
            $has_public_reports = $reportCount > 0;

            $_SESSION['nav_counts_cache'] = [
                'ts' => $now,
                'hasNews' => $hasNews,
                'has_public_reports' => $has_public_reports,
            ];
        }
    }
} catch (Exception $e) {}

// Define active states for navigation
$isHome = ($current_page == 'index.php');
$isAct = ($current_page == 'activity.php');
$isNews = ($current_page == 'news.php');
$isCriteria = ($current_page == 'eligibility.php');
$isReq = ($current_page == 'request_activity.php');
$isPort = in_array($current_page, ['portfolio_login.php', 'portfolio.php', 'certificate.php']);
$isReport = ($current_page == 'reports.php');
$isWalkinPage = ($current_page == 'checkin.php');
$isAlumni = ($current_page == 'alumni.php');
$isJobs = ($current_page == 'jobs.php');
$isGrievance = ($current_page == 'grievance.php');
$isGradSurvey = ($current_page == 'graduate_survey.php');

// Module Visibility Check (controlled from Admin Settings)
$isAdminLoggedIn = (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$isAlumniEnabled = function_exists('is_module_enabled') ? is_module_enabled('alumni', true) : true;
$isJobsEnabled = function_exists('is_module_enabled') ? is_module_enabled('jobs', true) : true;
$isGrievanceEnabled = function_exists('is_module_enabled') ? is_module_enabled('grievance', true) : true;

// When ordered to disable/close, completely hide from menu
$showAlumniMenu = $isAlumniEnabled;
$showJobsMenu = $isJobsEnabled;
$showGrievanceMenu = $isGrievanceEnabled;
?>
<!-- Navigation Bar: Minimalist Linear Pro (Solid High Contrast, 1px Borders, 5-Tier Responsive) -->
<header class="lp-header sticky top-0 z-50 print:hidden transition-colors duration-200">
    <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-3 sm:px-6 lg:px-8 xl:px-12 2xl:px-16 py-2.5 sm:py-3">
        <div class="flex items-center justify-between gap-x-2 lg:gap-6">
            
            <!-- Left: Logo & Brand -->
            <a href="<?= app_url('') ?>" aria-label="หน้าแรก DIGIT.CRRU Activity Hub" class="nav-brand-lockup cursor-pointer group shrink-0 select-none">
                <img src="<?= app_url('assets/images/digit_logo.png') ?>" alt="DIGIT.CRRU" class="nav-digit-logo-light">
                <img src="<?= app_url('assets/images/digit_logo_light.png') ?>" alt="DIGIT.CRRU" class="nav-digit-logo-dark">
                <span class="nav-brand-divider" aria-hidden="true"></span>
                <span class="nav-brand-meta">
                    <span class="nav-brand-title-row">
                        <span class="nav-brand-dot" aria-hidden="true"></span>
                        <span class="nav-brand-product">Activity Hub</span>
                    </span>
                    <span class="nav-brand-sub">กิจกรรมนักศึกษา • CRRU</span>
                </span>
            </a>
            
            <!-- Center: Desktop Menu Capsule (Minimalist Linear Pro 1px Solid Pill) -->
            <div class="hidden lg:flex flex-1 justify-center items-center">
                <nav class="lp-nav-capsule flex items-center gap-1 p-1 rounded-xl">
                    
                    <!-- หน้าแรก -->
                    <a href="<?= app_url('') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-lg transition-colors duration-200 <?= $isHome ? 'lp-nav-item-active' : 'lp-nav-item' ?>">
                        <i class="<?= $isHome ? 'ph-fill ph-house text-base' : 'ph ph-house text-base' ?>"></i>
                        <span class="text-xs lg:text-[13.5px] whitespace-nowrap">หน้าแรก</span>
                    </a>

                    <?php if (!$isWalkinPage): ?>
                    <!-- กิจกรรม -->
                    <a href="<?= app_url('activity.php') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-lg transition-colors duration-200 <?= $isAct ? 'lp-nav-item-active' : 'lp-nav-item' ?>">
                        <i class="<?= $isAct ? 'ph-fill ph-calendar-check text-base' : 'ph ph-calendar-check text-base' ?>"></i>
                        <span class="text-xs lg:text-[13.5px] whitespace-nowrap">กิจกรรม</span>
                    </a>
                    <?php endif; ?>

                    <!-- ข่าวสาร -->
                    <?php if($hasNews): ?>
                    <a href="<?= app_url('news.php') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-lg transition-colors duration-200 <?= $isNews ? 'lp-nav-item-active' : 'lp-nav-item' ?>">
                        <i class="<?= $isNews ? 'ph-fill ph-newspaper text-base' : 'ph ph-newspaper text-base' ?>"></i>
                        <span class="text-xs lg:text-[13.5px] whitespace-nowrap">ข่าวสาร</span>
                    </a>
                    <?php endif; ?>

                    <!-- เกณฑ์กิจกรรม (แสดงเสมอ ไม่ผูกกับจำนวนข่าวสาร) -->
                    <a href="<?= app_url('eligibility.php') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-lg transition-colors duration-200 <?= isset($isCriteria) && $isCriteria ? 'lp-nav-item-active' : 'lp-nav-item' ?>">
                        <i class="<?= isset($isCriteria) && $isCriteria ? 'ph-fill' : 'ph' ?> ph-book-open-text text-base"></i>
                        <span class="text-xs lg:text-[13.5px] whitespace-nowrap">เกณฑ์กิจกรรม</span>
                    </a>

                    <?php if (!$isWalkinPage): ?>
                    <!-- สำหรับนักศึกษา (Desktop, Tablet, Notebook & Large Screen) -->
                    <div class="relative" id="services-dropdown-container-desktop">
                        <button type="button" onclick="toggleServicesDropdown(event, 'services-dropdown-menu-mobile', 'services-caret-desktop')" class="lp-nav-item flex items-center gap-2 px-3.5 py-2 rounded-lg transition-colors duration-200 group cursor-pointer" title="บริการทั้งหมดสำหรับนักศึกษา">
                            <i class="ph ph-squares-four text-base group-hover:rotate-90 transition-transform duration-300"></i>
                            <span class="text-xs lg:text-[13.5px] whitespace-nowrap">บริการนักศึกษา</span>
                            <i id="services-caret-desktop" class="ph-bold ph-caret-down text-[10px] opacity-70 transition-colors"></i>
                        </button>
                    </div>
                    <?php endif; ?>

                    <!-- รายงานโครงการ -->
                    <?php if ($has_public_reports): ?>
                    <a href="<?= app_url('reports.php') ?>" class="flex items-center gap-2 px-3.5 py-2 rounded-lg transition-colors duration-200 <?= $isReport ? 'lp-nav-item-active' : 'lp-nav-item' ?> group">
                        <i class="<?= $isReport ? 'ph-fill ph-files text-base' : 'ph ph-files text-base' ?>"></i>
                        <span class="text-[13.5px] whitespace-nowrap">รายงานโครงการ</span>
                    </a>
                    <?php endif; ?>

                </nav>
            </div>

            <!-- Right: Action Buttons (5-Tier Responsive: Phone, Tablet, Notebook, Desktop, Large Screen) -->
            <div class="flex items-center gap-1 sm:gap-2 md:gap-3 shrink-0 relative">
                
                <?php if (!$isWalkinPage): ?>
                <!-- Services Dropdown Button (Mobile & Tablet <1024px) -->
                <div class="lg:hidden" id="services-dropdown-container-mobile">
                    <button type="button" id="services-dropdown-btn-mobile" onclick="toggleServicesDropdown(event, 'services-dropdown-menu-mobile', 'services-caret-mobile')" class="lp-btn-secondary group flex items-center gap-1.5 px-2.5 sm:px-3 py-1.5 sm:py-2 text-[11px] sm:text-xs rounded-xl transition-colors active:scale-95 whitespace-nowrap cursor-pointer">
                        <i class="ph-bold ph-squares-four text-[14px] sm:text-base text-indigo-600 dark:text-indigo-400"></i> 
                        <span class="tracking-tight inline font-semibold">บริการนักศึกษา</span>
                        <i id="services-caret-mobile" class="ph-bold ph-caret-down text-[9px] text-slate-400 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-transform duration-300"></i>
                    </button>
                </div>
                <?php endif; ?>

                <!-- PWA Install App Button -->
                <button type="button" id="pwa-install-btn" onclick="triggerPwaInstall()" class="hidden group items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3.5 py-1.5 sm:py-2 bg-slate-900 hover:bg-slate-800 text-white rounded-xl transition-colors border border-slate-700 shrink-0 whitespace-nowrap cursor-pointer" title="ติดตั้งแอป DIGIT.CRRU ลงหน้าจอโฮม">
                    <i class="ph-bold ph-device-mobile text-[15px] sm:text-[17px] text-indigo-400"></i>
                    <span class="text-[11px] sm:text-xs font-semibold tracking-tight hidden min-[380px]:inline">ติดตั้ง<span class="hidden sm:inline">แอป</span></span>
                </button>

                <?php if (!$isWalkinPage): ?>
                <!-- Auth Buttons -->
                <?php if (isset($_SESSION['portfolio_student_id'])): ?>
                    <a href="<?= app_url('portfolio.php') ?>" class="lp-btn-primary group flex items-center gap-1.5 px-3 py-1.5 sm:py-2 rounded-xl shrink-0 whitespace-nowrap">
                        <i class="ph-bold ph-user text-[15px] sm:text-base"></i>
                        <span class="text-[11px] sm:text-xs font-semibold tracking-tight inline">พอร์ตส่วนตัว</span>
                    </a>
                <?php else: ?>
                    <a href="<?= app_url('portfolio_login.php') ?>" class="group flex items-center justify-center w-[34px] h-[34px] sm:w-[38px] sm:h-[38px] lg:w-[40px] lg:h-[40px] bg-slate-900 hover:bg-indigo-600 text-white rounded-xl transition-colors border border-slate-700 shrink-0" title="เข้าสู่ระบบ e-Portfolio">
                        <i class="ph-bold ph-graduation-cap text-[18px] sm:text-[20px]"></i>
                    </a>
                <?php endif; ?>
                <?php endif; ?>
                
                <!-- Admin Access Button (Always accessible for staff; pending alert badge shown only when Admin is signed in) -->
                <?php
                $navbar_pending_count = 0;
                if ($isAdminLoggedIn) {
                    try {
                        global $pdo;
                        if (!isset($pdo) && file_exists(__DIR__ . '/../config/database.php')) {
                            require_once __DIR__ . '/../config/database.php';
                        }
                        if (!function_exists('get_cached_data') && file_exists(__DIR__ . '/../config/cache.php')) {
                            require_once __DIR__ . '/../config/cache.php';
                        }
                    
                        if (function_exists('get_cached_data')) {
                            $navbar_pending_count = get_cached_data('pending_activities_sidebar_count', 30, function() {
                                global $pdo;
                                if (isset($pdo) && is_object($pdo)) {
                                    return $pdo->query("SELECT COUNT(*) FROM activities WHERE approval_status = 'pending'")->fetchColumn();
                                }
                                return 0;
                            });
                        } elseif (isset($pdo) && is_object($pdo)) {
                            $navbar_pending_count = $pdo->query("SELECT COUNT(*) FROM activities WHERE approval_status = 'pending'")->fetchColumn();
                        }
                    } catch (Throwable $e) {}
                }
                ?>
                <a href="<?= app_url('admin/dashboard.php') ?>" aria-label="เข้าสู่ระบบผู้ดูแลระบบ (Admin)" class="relative group flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 bg-white dark:bg-slate-800 hover:bg-rose-50 dark:hover:bg-slate-700 text-rose-600 dark:text-rose-400 rounded-xl transition-colors border border-rose-300 dark:border-rose-800 shrink-0" title="<?= $isAdminLoggedIn ? 'จัดการระบบ (Admin)' : 'เข้าสู่ระบบ Admin' ?>">
                    <i class="ph-bold ph-shield-check text-[18px] sm:text-[20px]"></i>
                    <?php if ($isAdminLoggedIn && $navbar_pending_count > 0): ?>
                        <span class="absolute -top-1.5 -right-1.5 flex h-4 w-4">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-amber-400 opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-4 w-4 bg-amber-500 border-2 border-white dark:border-slate-900"></span>
                        </span>
                    <?php endif; ?>
                </a>

                <!-- Theme Toggle Button -->
                <button type="button" id="theme-toggle" class="lp-btn-secondary theme-toggle group flex items-center justify-center w-9 h-9 sm:w-10 sm:h-10 text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-400 rounded-xl transition-colors cursor-pointer" title="สลับโหมดสี">
                    <i id="theme-toggle-dark-icon" class="theme-toggle-dark-icon hidden ph-fill ph-moon text-[19px] sm:text-[20px]"></i>
                    <i id="theme-toggle-light-icon" class="theme-toggle-light-icon hidden ph-fill ph-sun text-[19px] sm:text-[20px]"></i>
                </button>
            </div>
        </div>
    </div>
</header>

<?php if (!$isWalkinPage): ?>
<!-- Backdrop Overlay (Fixed Full Screen, Dismisses On Tap) -->
<div id="services-backdrop-mobile" class="hidden fixed inset-0 bg-slate-950/75 transition-opacity duration-300" style="z-index: 9990;" onclick="closeAllServicesDropdowns()"></div>

<!-- Services Dropdown Menu -->
<div id="services-dropdown-menu-mobile" class="hidden fixed bottom-6 inset-x-0 mx-auto max-w-lg md:max-w-xl lg:max-w-3xl xl:max-w-4xl lp-surface rounded-2xl shadow-2xl flex flex-col overflow-hidden transition-all duration-200" style="z-index: 9999; top: 68px; width: calc(100vw - 1.5rem); max-height: calc(100dvh - 5.5rem);">
    
    <!-- Header inside dropdown -->
    <div class="flex items-center justify-between px-4 sm:px-6 py-3.5 border-b border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shrink-0 select-none">
        <div class="flex items-center gap-3">
            <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl lp-badge-indigo flex items-center justify-center text-lg shrink-0">
                <i class="ph-bold ph-squares-four"></i>
            </div>
            <div>
                <h3 class="text-sm sm:text-base font-bold lp-text-title">เมนูบริการดิจิทัล</h3>
                <p class="text-[11px] sm:text-xs lp-text-muted mt-0.5">บริการและระบบสารสนเทศ คณะเทคโนโลยีดิจิทัล</p>
            </div>
        </div>
        <button type="button" onclick="closeAllServicesDropdowns()" class="lp-btn-secondary w-8 h-8 rounded-lg flex items-center justify-center text-sm transition-colors cursor-pointer" title="ปิดเมนู">
            <i class="ph-bold ph-x"></i>
        </button>
    </div>

    <?php
    $isManualActive = ($current_page === 'manual.php');
    $isStudentHubActive = ($current_page === 'student_hub.php');
    $isCardActive = ($current_page === 'freshman_card.php');
    $isAboutActive = ($current_page === 'about.php');
    $isContactActive = ($current_page === 'contact.php');
    $isAlumniActive = (isset($isAlumni) && $isAlumni && (!isset($_GET['mode']) || !in_array($_GET['mode'], ['insights', 'employment'])));
    $isInsightsActive = (isset($isAlumni) && $isAlumni && (isset($_GET['mode']) && in_array($_GET['mode'], ['insights', 'employment'])));
    $isJobsActive = (isset($isJobs) && $isJobs);
    $isGrievanceActive = (isset($isGrievance) && $isGrievance);
    $isShirtActive = ($current_page === 'shirt_order.php');
    $isReqActive = (isset($isReq) && $isReq);
    $isReportActive = (isset($isReport) && $isReport);
    ?>

    <!-- Scrollable Services List: 1 Column Layout with Clear Category Dividers & Smooth Hover/Dark Mode -->
    <div class="p-3 sm:p-5 md:p-6 pb-8 flex-1 overflow-y-auto overscroll-contain flex flex-col gap-2.5" style="scrollbar-width: thin; -webkit-overflow-scrolling: touch;">
        
        <!-- ========================================== -->
        <!-- CATEGORY 1: บริการภายในคณะ (CORE SERVICES) -->
        <!-- ========================================== -->
        <div class="px-2 pt-1 pb-1 flex items-center justify-between select-none">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-indigo-600 ring-4 ring-indigo-500/15 shrink-0"></span>
                <span class="text-xs sm:text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">บริการภายในคณะ</span>
            </div>
            <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 hidden sm:inline">ระบบสารสนเทศภายในคณะ</span>
        </div>

        <!-- 1. คู่มือการใช้งานระบบ -->
        <a href="<?= app_url('manual.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isManualActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#d1fae5] dark:bg-emerald-950/60 text-[#10b981] dark:text-emerald-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-book-bookmark text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">คู่มือการใช้งานระบบ (User Manual)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">เรียนรู้วิธีการใช้งานฟังก์ชันต่างๆ ของระบบกิจกรรมนักศึกษา</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isManualActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>

        <?php if ($showAlumniMenu): ?>
        <!-- 2. ทำเนียบศิษย์เก่า -->
        <a href="<?= app_url('alumni.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isAlumniActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#e0e7ff] dark:bg-indigo-950/60 text-[#4f46e5] dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-student text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">ทำเนียบและเครือข่ายศิษย์เก่า (DIGIT Alumni Network)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ค้นหาทำเนียบศิษย์เก่า ขึ้นทะเบียน และเชื่อมโยงเครือข่ายวิชาชีพ</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isAlumniActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 3. ภาวะการมีงานทำของบัณฑิต -->
        <a href="<?= app_url('alumni.php?mode=insights') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isInsightsActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#d1fae5] dark:bg-emerald-950/60 text-[#059669] dark:text-emerald-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-chart-line-up text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">รายงานภาวะการมีงานทำและสถิติบัณฑิต (Employment Analytics)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">สถิติการมีงานทำ อัตราเงินเดือน และสถานที่ปฏิบัติงานตามเกณฑ์ AUN-QA</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isInsightsActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>
        <?php endif; ?>

        <?php if ($showJobsMenu): ?>
        <!-- 4. ประกาศงาน & ฝึกงาน -->
        <a href="<?= app_url('jobs.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isJobsActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#dbeafe] dark:bg-blue-950/60 text-[#2563eb] dark:text-blue-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-briefcase text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">บอร์ดประกาศรับสมัครงาน & ฝึกงาน (Career & Internship Hub)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ค้นหาตำแหน่งงานประจำ ฝึกงาน และสหกิจศึกษาจากสถานประกอบการชั้นนำ</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isJobsActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>
        <?php endif; ?>

        <?php if ($showGrievanceMenu): ?>
        <!-- 5. รับฟังเสียง & ร้องทุกข์วิชาการ -->
        <a href="<?= app_url('grievance.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isGrievanceActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#fef3c7] dark:bg-amber-950/60 text-[#d97706] dark:text-amber-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-megaphone-simple text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">รับฟังเสียง & ร้องทุกข์วิชาการ (Student Voice & Appeals)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ช่องทางเสนอความคิดเห็น ข้อร้องเรียนทางวิชาการ และติดตามผลอย่างโปร่งใส</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isGrievanceActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>
        <?php endif; ?>

        <!-- 6. สั่งจองเสื้อคณะ -->
        <a href="<?= app_url('shirt_order.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isShirtActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#ede9fe] dark:bg-violet-950/60 text-[#7c3aed] dark:text-violet-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-t-shirt text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">สั่งจองเสื้อคณะเทคโนโลยีดิจิทัล (Faculty Shirt)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ระบบสั่งจองเสื้อกิจกรรมและเสื้อรุ่นคณะออนไลน์ พร้อมตรวจสอบสถานะชำระเงิน</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isShirtActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 7. ยื่นคำร้องจัดกิจกรรม -->
        <a href="<?= app_url('request_activity.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isReqActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#e0e7ff] dark:bg-indigo-950/60 text-[#4f46e5] dark:text-indigo-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-file-text text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">ยื่นคำร้องจัดกิจกรรมนักศึกษา (Activity Proposal)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">เสนอโครงการและกิจกรรมพัฒนานักศึกษาระดับคณะต่อฝ่ายกิจการนักศึกษา</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isReqActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>

        <?php if ($has_public_reports): ?>
        <!-- 8. รายงานโครงการ -->
        <a href="<?= app_url('reports.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isReportActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#dbeafe] dark:bg-blue-950/60 text-[#2563eb] dark:text-blue-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-files text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">รายงานโครงการและกิจกรรม (Project Reports)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">สรุปผลการดำเนินงาน ภาพกิจกรรม และสถิติผู้เข้าร่วมโครงการ</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isReportActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>
        <?php endif; ?>

        <!-- 9. ศูนย์บริการนักศึกษา & บัตรประจำตัว (Student Hub) -->
        <a href="<?= app_url('student_hub.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isStudentHubActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#dbeafe] dark:bg-blue-950/60 text-[#2563eb] dark:text-blue-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-identification-card text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">ศูนย์รวมบริการนักศึกษา (Student Hub)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">เข้าถึงบริการบัตรแนะนำตัวนักศึกษาและการจองเสื้อคณะได้จากจุดเดียว</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isStudentHubActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 10. บัตรแนะนำตัวน้องใหม่ (Digital Card) -->
        <a href="<?= app_url('freshman_card.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item <?= $isCardActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30 shadow-xs' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#fef3c7] dark:bg-amber-950/60 text-[#d97706] dark:text-amber-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-sparkle text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-indigo-600 dark:group-hover/item:text-indigo-400 transition-colors truncate">สร้างบัตรแนะนำตัวนักศึกษา (Digital Card)</span>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ออกแบบและดาวน์โหลดนามบัตรออนไลน์สำหรับนักศึกษาใหม่</span>
                </div>
            </div>
            <div class="shrink-0 <?= $isCardActive ? 'text-indigo-500' : 'text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500' ?> group-hover/item:translate-x-0.5 transition-all">
                <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 11. เกี่ยวกับระบบ และ ติดต่อสอบถาม -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <a href="<?= app_url('about.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-2.5 p-3 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm group/item <?= $isAboutActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#e0e7ff] dark:bg-indigo-950/60 text-[#4f46e5] dark:text-indigo-400 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-info text-xl"></i>
                    </div>
                    <div class="min-w-0 text-left">
                        <span class="block text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate">เกี่ยวกับระบบ</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate">ภาพรวม DIGIT.CRRU</span>
                    </div>
                </div>
                <i class="ph-bold ph-caret-right text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500 shrink-0"></i>
            </a>
            <a href="<?= app_url('contact.php') ?>" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-2.5 p-3 rounded-2xl transition-all duration-200 shadow-2xs hover:shadow-sm group/item <?= $isContactActive ? 'border-2 border-indigo-500 bg-indigo-50/40 dark:bg-indigo-950/30' : 'border border-slate-200/90 dark:border-slate-700/80 bg-white dark:bg-slate-800/80 hover:bg-indigo-50/30 dark:hover:bg-slate-800 hover:border-indigo-300 dark:hover:border-slate-600' ?>">
                <div class="flex items-center gap-2.5 min-w-0">
                    <div class="w-10 h-10 rounded-xl bg-[#d1fae5] dark:bg-emerald-950/60 text-[#059669] dark:text-emerald-400 flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-chat-circle-dots text-xl"></i>
                    </div>
                    <div class="min-w-0 text-left">
                        <span class="block text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 truncate">ติดต่อสอบถาม</span>
                        <span class="block text-[11px] text-slate-500 dark:text-slate-400 truncate">แจ้งปัญหาถึงผู้ดูแลระบบ</span>
                    </div>
                </div>
                <i class="ph-bold ph-caret-right text-slate-300 dark:text-slate-600 group-hover/item:text-indigo-500 shrink-0"></i>
            </a>
        </div>

        <!-- ========================================== -->
        <!-- CLEAR CATEGORY DIVIDER (เส้นคั่นแบ่งหมวดหมู่บริการภายในคณะและระบบส่วนกลางมหาวิทยาลัย) -->
        <!-- ========================================== -->
        <div class="my-2 sm:my-3 border-t-2 border-dashed border-slate-200 dark:border-slate-800"></div>

        <div class="px-2 pt-1 pb-1 flex items-center justify-between select-none">
            <div class="flex items-center gap-2">
                <span class="w-2.5 h-2.5 rounded-full bg-blue-500 ring-4 ring-blue-500/10 shrink-0"></span>
                <span class="text-xs sm:text-sm font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">ระบบส่วนกลางมหาวิทยาลัย</span>
            </div>
            <span class="text-[11px] font-medium text-slate-400 dark:text-slate-500 hidden sm:inline">CRRU Central Portals</span>
        </div>

        <!-- 9. ตรวจสอบคอมฯ แรกเข้า -->
        <a href="https://students.digit.crru.ac.th/" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-blue-50/20 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-blue-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#dbeafe] dark:bg-blue-950/60 text-[#2563eb] dark:text-blue-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-database text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-blue-600 dark:group-hover/item:text-blue-400 transition-colors truncate">ตรวจสอบคอมพิวเตอร์แรกเข้า (Student Device System)</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ตรวจสอบสถานะการลงทะเบียนและส่งมอบอุปกรณ์คอมพิวเตอร์ก่อนสำเร็จการศึกษา</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-blue-600 dark:group-hover/item:text-blue-400 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 10. ระบบจัดการห้องและครุภัณฑ์ DiGi Room Asset Management -->
        <a href="https://asset.digit.crru.ac.th/" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-sky-50/20 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-sky-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#e0f2fe] dark:bg-sky-950/60 text-[#0284c7] dark:text-sky-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-cube text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-sky-600 dark:group-hover/item:text-sky-400 transition-colors truncate">ระบบจัดการห้องและครุภัณฑ์ (DiGi Room & Asset Management)</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">จองห้องแล็บ ยืมอุปกรณ์ และแจ้งซ่อมครุภัณฑ์</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-sky-600 dark:group-hover/item:text-sky-400 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 10. สถาบันภาษาฯ (LIGA) -->
        <a href="https://liga.crru.ac.th/liga/web/home" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-emerald-50/20 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-emerald-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#d1fae5] dark:bg-emerald-950/60 text-[#059669] dark:text-emerald-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-globe-hemisphere-west text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-[#059669] dark:group-hover/item:text-emerald-400 transition-colors truncate">สถาบันภาษาฯ มหาวิทยาลัยราชภัฏเชียงราย (LIGA)</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ระบบทดสอบวัดระดับมาตรฐานภาษาอังกฤษ CRRU-TEP และคอร์สอบรมภาษา</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-[#059669] dark:group-hover/item:text-emerald-400 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 11. ระบบ BIT-EIT -->
        <a href="https://bit-eit.crru.ac.th/" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-purple-50/20 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-purple-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#ede9fe] dark:bg-purple-950/60 text-[#7c3aed] dark:text-purple-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-desktop text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-purple-600 dark:group-hover/item:text-purple-400 transition-colors truncate">ระบบสารสนเทศและไอที BIT-EIT Services</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">บริการบัญชีอินเทอร์เน็ต เครือข่ายไร้สาย และดาวน์โหลดซอฟต์แวร์ลิขสิทธิ์</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-purple-600 dark:group-hover/item:text-purple-400 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 12. สโมสรนักศึกษา (SAO) -->
        <a href="https://sao.digit.crru.ac.th/" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-pink-50/20 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-pink-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#fce7f3] dark:bg-pink-950/60 text-[#db2777] dark:text-pink-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-users-three text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-pink-600 dark:group-hover/item:text-pink-400 transition-colors truncate">สโมสรนักศึกษา คณะเทคโนโลยีดิจิทัล (SAO DIGIT)</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">เว็บไซต์สโมสรนักศึกษา ข่าวสารกิจกรรม กีฬา และงานสร้างสรรค์นักศึกษา</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-pink-600 dark:group-hover/item:text-pink-400 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 13. ดาวน์โหลดแบบฟอร์ม -->
        <a href="https://sao.digit.crru.ac.th/downloads" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-teal-50/20 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-teal-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-[#ccfbf1] dark:bg-teal-950/60 text-[#0d9488] dark:text-teal-400 flex items-center justify-center shrink-0 shadow-2xs group-hover/item:scale-105 transition-transform">
                    <i class="ph-fill ph-file-arrow-down text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-teal-600 dark:group-hover/item:text-teal-400 transition-colors truncate">ดาวน์โหลดแบบฟอร์มเอกสารนักศึกษา (Student Downloads)</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">แบบฟอร์มคำร้องทั่วไป แบบฟอร์มขอเทียบโอน และเอกสารประกอบกิจกรรม</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-teal-600 dark:group-hover/item:text-teal-400 group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

        <!-- 14. เว็บไซต์คณะ DIGIT -->
        <a href="https://digit.crru.ac.th/" target="_blank" rel="noopener noreferrer" onclick="closeAllServicesDropdowns()" class="flex items-center justify-between gap-3 p-3 sm:p-3.5 rounded-2xl bg-white dark:bg-slate-800/80 hover:bg-slate-100/60 dark:hover:bg-slate-800 border border-slate-200/90 dark:border-slate-700/80 hover:border-slate-300 dark:hover:border-slate-600 transition-all duration-200 shadow-2xs hover:shadow-sm active:scale-[0.99] group/item">
            <div class="flex items-center gap-3.5 min-w-0">
                <div class="w-12 h-12 rounded-2xl bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-600 dark:text-slate-300 group-hover/item:scale-105 group-hover/item:bg-slate-900 group-hover/item:text-white dark:group-hover/item:bg-white dark:group-hover/item:text-slate-900 transition-all shrink-0 shadow-2xs">
                    <i class="ph-fill ph-buildings text-2xl"></i>
                </div>
                <div class="flex flex-col text-left min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-100 group-hover/item:text-slate-900 dark:group-hover/item:text-white transition-colors truncate">เว็บไซต์หลัก คณะเทคโนโลยีดิจิทัล (DIGIT Official Website)</span>
                    </div>
                    <span class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 mt-0.5 truncate">ข้อมูลหลักสูตร งานวิจัย ประชาสัมพันธ์ และบุคลากรคณะเทคโนโลยีดิจิทัล</span>
                </div>
            </div>
            <div class="shrink-0 text-slate-300 dark:text-slate-600 group-hover/item:text-slate-900 dark:group-hover/item:text-white group-hover/item:translate-x-0.5 group-hover/item:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-up-right text-base sm:text-lg"></i>
            </div>
        </a>

    </div>
</div>
<?php endif; ?>
<!-- Mobile & Tablet Bottom Tab Bar (Minimalist Linear Pro Solid Dock) -->
<div id="mobile-bottom-nav" class="lp-bottom-nav lg:hidden fixed bottom-3 inset-x-0 mx-auto w-[calc(100%-1.5rem)] max-w-lg sm:max-w-xl rounded-2xl pb-safe z-[100] px-1.5 py-1.5 flex items-center justify-around select-none transition-transform duration-300 ease-in-out">
    
    <!-- Home -->
    <a href="<?= app_url('') ?>" class="group relative flex flex-col items-center justify-center w-[60px] sm:w-[72px] py-1.5 rounded-xl transition-colors duration-200 active:scale-95 <?= $isHome ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
        <div class="relative mb-0.5">
            <i class="<?= $isHome ? 'ph-fill ph-house text-[20px]' : 'ph ph-house text-[20px]' ?>"></i>
        </div>
        <span class="text-[11px] font-semibold tracking-tight">หน้าแรก</span>
    </a>

    <!-- Activities -->
    <a href="<?= app_url('activity.php') ?>" class="group relative flex flex-col items-center justify-center w-[60px] sm:w-[72px] py-1.5 rounded-xl transition-colors duration-200 active:scale-95 <?= $isAct ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
        <div class="relative mb-0.5">
            <i class="<?= $isAct ? 'ph-fill ph-calendar-check text-[20px]' : 'ph ph-calendar-check text-[20px]' ?>"></i>
        </div>
        <span class="text-[11px] font-semibold tracking-tight">กิจกรรม</span>
    </a>

    <!-- Criteria -->
    <a href="<?= app_url('eligibility.php') ?>" class="group relative flex flex-col items-center justify-center w-[60px] sm:w-[72px] py-1.5 rounded-xl transition-colors duration-200 active:scale-95 <?= isset($isCriteria) && $isCriteria ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
        <div class="relative mb-0.5">
            <i class="<?= isset($isCriteria) && $isCriteria ? 'ph-fill ph-book-open-text text-[20px]' : 'ph ph-book-open-text text-[20px]' ?>"></i>
        </div>
        <span class="text-[11px] font-semibold tracking-tight">เกณฑ์จบ</span>
    </a>

    <!-- News -->
    <?php if($hasNews): ?>
    <a href="<?= app_url('news.php') ?>" class="group relative flex flex-col items-center justify-center w-[60px] sm:w-[72px] py-1.5 rounded-xl transition-colors duration-200 active:scale-95 <?= $isNews ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
        <div class="relative mb-0.5">
            <i class="<?= $isNews ? 'ph-fill ph-newspaper text-[20px]' : 'ph ph-newspaper text-[20px]' ?>"></i>
        </div>
        <span class="text-[11px] font-semibold tracking-tight">ข่าวสาร</span>
    </a>
    <?php endif; ?>

    <!-- e-Portfolio -->
    <?php
    $bottomPortUrl = isset($_SESSION['portfolio_student_id']) ? app_url('portfolio.php') : app_url('portfolio_login.php');
    ?>
    <a href="<?= $bottomPortUrl ?>" class="group relative flex flex-col items-center justify-center w-[60px] sm:w-[72px] py-1.5 rounded-xl transition-colors duration-200 active:scale-95 <?= $isPort ? 'text-indigo-600 dark:text-indigo-400 bg-indigo-50 dark:bg-indigo-950/60' : 'text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 hover:bg-slate-50 dark:hover:bg-slate-800' ?>">
        <div class="relative mb-0.5">
            <i class="<?= $isPort ? 'ph-fill ph-graduation-cap text-[20px]' : 'ph ph-graduation-cap text-[20px]' ?>"></i>
        </div>
        <span class="text-[11px] font-semibold tracking-tight">พอร์ต</span>
    </a>
</div>

<!-- Scripts for Dropdown & Mobile Menu & Responsiveness -->
<script>
function toggleServicesDropdown(e, menuId, caretId) {
    if (e) e.stopPropagation();
    const menu = document.getElementById('services-dropdown-menu-mobile');
    const carets = [
        document.getElementById('services-caret-desktop'),
        document.getElementById('services-caret-mobile')
    ];
    const backdrop = document.getElementById('services-backdrop-mobile');
    const feedbackWidget = document.getElementById('feedback-widget-container');
    if (!menu) return;
    const isHidden = menu.classList.contains('hidden');
    
    // Close other dropdowns first
    closeAllServicesDropdowns();

    if (isHidden) {
        menu.classList.remove('hidden');
        carets.forEach(c => { if (c) c.classList.add('rotate-180'); });
        if (backdrop) backdrop.classList.remove('hidden');
        if (feedbackWidget) feedbackWidget.classList.add('hidden');
        const cookieBanner = document.getElementById('cookie-banner');
        if (cookieBanner) cookieBanner.style.opacity = '0';
        const bottomNav = document.getElementById('mobile-bottom-nav');
        if (bottomNav) {
            bottomNav.style.transform = 'translateY(180%)';
            bottomNav.style.opacity = '0';
            bottomNav.style.pointerEvents = 'none';
        }
        document.body.classList.add('overflow-hidden');
    }
}

function closeAllServicesDropdowns() {
    const menu = document.getElementById('services-dropdown-menu-mobile');
    const carets = [
        document.getElementById('services-caret-desktop'), 
        document.getElementById('services-caret-mobile')
    ];
    const backdrop = document.getElementById('services-backdrop-mobile');
    const feedbackWidget = document.getElementById('feedback-widget-container');
    const bottomNav = document.getElementById('mobile-bottom-nav');
    
    if (menu && !menu.classList.contains('hidden')) {
        menu.classList.add('hidden');
    }
    carets.forEach(c => { if (c) c.classList.remove('rotate-180'); });

    if (backdrop) {
        backdrop.classList.add('hidden');
    }
    if (feedbackWidget) {
        feedbackWidget.classList.remove('hidden');
    }
    const cookieBanner = document.getElementById('cookie-banner');
    if (cookieBanner) cookieBanner.style.opacity = '1';
    if (bottomNav) {
        bottomNav.style.transform = 'translateY(0)';
        bottomNav.style.opacity = '1';
        bottomNav.style.pointerEvents = 'auto';
    }
    document.body.classList.remove('overflow-hidden');
}

// Close dropdowns on outside click
document.addEventListener('click', function(e) {
    const menu = document.getElementById('services-dropdown-menu-mobile');
    const deskContainer = document.getElementById('services-dropdown-container-desktop');
    const mobileBtn = document.getElementById('services-dropdown-btn-mobile');
    if (menu && !menu.classList.contains('hidden')) {
        const isClickInside = menu.contains(e.target) || 
                              (deskContainer && deskContainer.contains(e.target)) || 
                              (mobileBtn && mobileBtn.contains(e.target));
        if (!isClickInside) {
            closeAllServicesDropdowns();
        }
    }
});

// Close on ESC key
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeAllServicesDropdowns();
    }
});

// Theme Toggle Logic
const themeToggleBtns = document.querySelectorAll('#theme-toggle, .theme-toggle');

const isDarkTheme = document.documentElement.classList.contains('dark');

themeToggleBtns.forEach(btn => {
    // Change the icons inside the button based on previous settings
    const darkIcon = btn.querySelector('#theme-toggle-dark-icon, .theme-toggle-dark-icon, .ph-moon');
    const lightIcon = btn.querySelector('#theme-toggle-light-icon, .theme-toggle-light-icon, .ph-sun');
    
    if (isDarkTheme) {
        if (lightIcon) lightIcon.classList.remove('hidden');
        if (darkIcon) darkIcon.classList.add('hidden');
    } else {
        if (darkIcon) darkIcon.classList.remove('hidden');
        if (lightIcon) lightIcon.classList.add('hidden');
    }

    btn.addEventListener('click', function() {
        const isCurrentlyDark = document.documentElement.classList.contains('dark');
        
        if (isCurrentlyDark) {
            document.documentElement.classList.remove('dark');
            localStorage.setItem('theme', 'light');
        } else {
            document.documentElement.classList.add('dark');
            localStorage.setItem('theme', 'dark');
        }
        
        // Sync all buttons on the page
        themeToggleBtns.forEach(otherBtn => {
            const otherDark = otherBtn.querySelector('#theme-toggle-dark-icon, .theme-toggle-dark-icon, .ph-moon');
            const otherLight = otherBtn.querySelector('#theme-toggle-light-icon, .theme-toggle-light-icon, .ph-sun');
            
            if (isCurrentlyDark) { // switching to light
                if (otherDark) otherDark.classList.remove('hidden');
                if (otherLight) otherLight.classList.add('hidden');
            } else { // switching to dark
                if (otherLight) otherLight.classList.remove('hidden');
                if (otherDark) otherDark.classList.add('hidden');
            }
        });
    });
});


// Mobile Bottom Nav Auto-Hide Logic
const bottomNav = document.getElementById('mobile-bottom-nav');
let lastScrollY = window.scrollY;
if (bottomNav) {
    window.addEventListener('scroll', () => {
        if (window.innerWidth >= 1024) return; // Only run on mobile & tablet (<1024px)
        const currentScrollY = window.scrollY;
        
        // Hide when scrolling down past 100px, show when scrolling up
        if (currentScrollY > lastScrollY && currentScrollY > 150) {
            bottomNav.style.transform = 'translateY(150%)'; // Move down out of screen
        } else {
            bottomNav.style.transform = 'translateY(0)'; // Move back up
        }
        
        lastScrollY = currentScrollY;
    }, { passive: true });
}
</script>


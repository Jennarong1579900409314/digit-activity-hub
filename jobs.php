<?php
/**
 * ============================================================================
 * DIGIT Career & Internship Hub (ศูนย์รวมตำแหน่งงานและโอกาสฝึกงาน)
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 * ============================================================================
 */
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'config/app.php';
require_once 'includes/maintenance_check.php';

// Module Visibility & Sub-option checks
$isJobsModuleActive = function_exists('is_module_enabled')
    ? (is_module_enabled('enable_jobs_module', true) && is_module_enabled('jobs', true))
    : true;

$isJobsPostActive = function_exists('is_module_enabled')
    ? (is_module_enabled('enable_jobs_post', true) && is_module_enabled('jobs_post', true))
    : true;

$isAlumniModuleActive = function_exists('is_module_enabled')
    ? (is_module_enabled('enable_alumni_module', true) && is_module_enabled('alumni', true))
    : true;

$isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$isAdminPreview = ($isAdmin && isset($_GET['preview']));
$showFullJobsPage = $isJobsModuleActive || ($isAdmin && $isAdminPreview);

// Employer Session Detection
$isEmployerLoggedIn = (!empty($_SESSION['employer_logged_in']) && !empty($_SESSION['employer_id']));
$employerSessionData = null;
if ($isEmployerLoggedIn) {
    $employerSessionData = [
        'id' => (int) $_SESSION['employer_id'],
        'company_name' => $_SESSION['employer_company_name'] ?? '',
        'contact_name' => $_SESSION['employer_contact_name'] ?? '',
        'email' => $_SESSION['employer_email'] ?? '',
        'phone' => $_SESSION['employer_phone'] ?? '',
    ];
}

if (!$showFullJobsPage) {
    $page_title = 'โมดูลปิดปรับปรุงชั่วคราว • DIGIT.CRRU';
    include 'includes/header.php';
    include 'includes/navbar.php';
    echo '<div class="min-h-[calc(100vh-140px)] flex flex-col items-center justify-center text-center p-6 bg-slate-50 dark:bg-slate-900">';
    echo '<div class="max-w-md w-full bg-white dark:bg-slate-800 rounded-3xl p-8 border border-slate-200/80 dark:border-slate-700 shadow-xl text-center">';

    if ($isAdmin) {
        echo '<div class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-left">';
        echo '<div class="flex items-center gap-2 text-amber-800 dark:text-amber-300 font-bold text-xs mb-1"><i class="ph-bold ph-shield-check text-base text-amber-600"></i><span>สถานะระบบ (เฉพาะแอดมินเห็นกล่องนี้)</span></div>';
        echo '<p class="text-[11px] text-amber-700 dark:text-amber-400 font-light mb-3 leading-relaxed">ขณะนี้โมดูลศูนย์รวมงานและฝึกงานถูกตั้งค่า <strong>"ปิดการแสดงผล"</strong> บุคคลภายนอกจะเห็นหน้าแจ้งปิดนี้อย่างถูกต้องตามที่คุณตั้งค่าไว้</p>';
        echo '<div class="flex items-center gap-2 flex-wrap">';
        echo '<a href="jobs.php?preview=1" class="px-3 py-1.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold transition-all inline-flex items-center gap-1.5 shadow-sm"><i class="ph-bold ph-eye"></i> ดูหน้าเว็บจริง (Admin Preview)</a>';
        echo '<a href="' . app_url('admin/settings/') . '" class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-700 border border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-200 text-xs font-medium hover:bg-amber-100 transition-all inline-flex items-center gap-1.5"><i class="ph-bold ph-sliders"></i> ตั้งค่าเปิด/ปิด</a>';
        echo '</div>';
        echo '</div>';
    }

    echo '<div class="w-20 h-20 rounded-3xl bg-orange-50 dark:bg-orange-950/50 text-[#f15927] mx-auto flex items-center justify-center text-4xl mb-5 shadow-inner"><i class="ph-bold ph-briefcase"></i></div>';
    echo '<h1 class="text-2xl font-black text-slate-800 dark:text-white mb-2">ศูนย์รวมงานและฝึกงาน</h1>';
    echo '<p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-6 font-light">ขออภัยในความไม่สะดวก ระบบตำแหน่งงานและฝึกงาน (Career & Internship Hub) ปิดให้บริการชั่วคราวตามการตั้งค่าของผู้ดูแลระบบ กรุณากลับมาใหม่อีกครั้งในภายหลัง</p>';
    echo '<a href="' . app_url('') . '" class="inline-flex items-center justify-center gap-2 w-full py-3 px-6 rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-sm shadow-lg shadow-[#f15927]/25 transition-all"><i class="ph-bold ph-house"></i> <span>กลับสู่หน้าหลัก</span></a>';
    echo '</div>';
    echo '</div>';
    include 'includes/footer.php';
    exit;
}

$page_title = 'ศูนย์รวมตำแหน่งงานและโอกาสฝึกงาน • DIGIT.CRRU';
include 'includes/header.php';
include 'includes/navbar.php';
?>

<?php if (!$isJobsModuleActive && $isAdmin && $isAdminPreview): ?>
    <!-- Admin Preview Banner -->
    <div
        class="bg-gradient-to-r from-amber-500 to-orange-600 text-white px-4 py-3 shadow-md sticky top-[60px] sm:top-[72px] z-40">
        <div
            class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2.5 text-xs sm:text-sm font-medium">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-white animate-ping shrink-0"></span>
                <i class="ph-bold ph-shield-check text-lg"></i>
                <span><strong>โหมดทดสอบสำหรับผู้ดูแลระบบ (Admin Preview Mode):</strong>
                    ขณะนี้โมดูลศูนย์รวมงานและฝึกงานถูกตั้งค่า <strong>'ปิดการแสดงผล'</strong> สำหรับบุคคลทั่วไป
                    (บุคคลภายนอกจะเห็นหน้าแจ้งปิดระบบ)</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="jobs.php"
                    class="px-3.5 py-1.5 rounded-xl bg-orange-700 hover:bg-orange-600 text-white font-bold transition-all shrink-0 flex items-center gap-1.5 border border-white/30 shadow-xs">
                    <i class="ph-bold ph-lock-key"></i>
                    <span>ดูมุมมองบุคคลทั่วไป (หน้าปิดระบบ)</span>
                </a>
                <a href="<?= app_url('admin/settings/') ?>"
                    class="px-3.5 py-1.5 rounded-xl bg-orange-700 hover:bg-orange-600 text-white font-bold transition-all shrink-0 flex items-center gap-1.5 border border-white/30 shadow-xs">
                    <i class="ph-bold ph-sliders"></i>
                    <span>ไปที่หน้าตั้งค่าเปิด/ปิด</span>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>
<style>
    /* 3D Dimensional Solid White Hero KPI Numbers (Matching alumni.php) */
    .hero-kpi-num {
        color: #ffffff !important;
        text-shadow:
            0 1px 0 rgba(255, 255, 255, 0.4),
            0 2px 4px rgba(0, 0, 0, 0.6),
            0 4px 12px rgba(0, 0, 0, 0.7),
            0 8px 24px rgba(0, 0, 0, 0.5) !important;
        letter-spacing: -0.03em;
        font-variant-numeric: tabular-nums;
        will-change: transform;
    }
</style>

<!-- Main Container (5-Tier Responsive: Mobile, Tablet, Notebook, Desktop, Large Screen) -->
<div class="min-h-[calc(100vh-80px)] bg-[#f8f9fa] dark:bg-slate-900 pt-0 sm:pt-4 md:pt-6 pb-24 md:pb-16 font-sans overflow-x-hidden">

    <?php if (!$isJobsModuleActive && $isAdmin): ?>
        <div class="w-full max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 xl:px-10 2xl:px-12 pt-4">
            <!-- Admin Notice Banner (Visible only to Admin when module is disabled) -->
            <div
                class="mb-5 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm shadow-sm">
                <div class="flex items-center gap-2.5">
                    <span
                        class="w-8 h-8 rounded-xl bg-amber-500/20 text-amber-600 dark:text-amber-400 flex items-center justify-center text-lg shrink-0">
                        <i class="ph-bold ph-shield-warning"></i>
                    </span>
                    <div>
                        <span class="font-bold">โหมดผู้ดูแลระบบ (Preview):</span> หน้านี้ถูก
                        <u>ปิดการแสดงผลต่อบุคคลทั่วไป</u> ในระบบตั้งค่า (Admin Settings)
                        <span
                            class="block text-[11px] text-amber-700 dark:text-amber-400/80">บุคคลทั่วไปจะไม่เห็นเมนูและไม่สามารถเข้าถึงหน้านี้ได้จนกว่าจะเปิดใช้งาน</span>
                    </div>
                </div>
                <a href="<?= app_url('admin/settings/') ?>"
                    class="px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 text-white font-semibold transition-all shrink-0 self-start sm:self-auto flex items-center gap-1.5 shadow-sm">
                    <i class="ph-bold ph-sliders"></i>
                    <span>จัดการเปิด/ปิด</span>
                </a>
            </div>
        </div>
    <?php endif; ?>

    <!-- Hero Header: Edge-to-Edge 100% on Computer Screens (จอคอม) & Rounded Card on Mobile/Tablet -->
    <div class="w-full mb-5 sm:mb-6 md:mb-8 fade-in">
        <div class="w-full max-w-[1700px] lg:max-w-none 2xl:max-w-none px-3 sm:px-5 md:px-6 lg:px-0 mx-auto">
            <div id="jobs-hero-card" class="rounded-2xl sm:rounded-3xl md:rounded-[32px] lg:rounded-none relative overflow-hidden shadow-xl shadow-orange-950/20 border-y lg:border-y border-white/10"
                style="background: radial-gradient(circle at 85% 35%, rgba(241, 89, 39, 0.22) 0%, transparent 55%), linear-gradient(135deg, #090d16 0%, #1a162b 45%, #2a1105 100%);">

                <!-- Hero Right Building Graphic & Ambient Tech Glows (Clipped safely inside overflow-hidden) -->
                <div class="absolute inset-0 pointer-events-none overflow-hidden z-0 select-none">
                    <!-- Ambient Tech Glows -->
                    <div class="absolute -top-24 -left-24 w-60 sm:w-80 h-60 sm:h-80 bg-[#f15927]/20 rounded-full blur-3xl pointer-events-none"></div>
                    <div class="absolute -bottom-24 -right-24 w-72 sm:w-96 h-72 sm:h-96 bg-amber-500/20 rounded-full blur-3xl pointer-events-none"></div>

                    <img src="<?= app_url('assets/images/bg-splash.jpg') ?>"
                        alt="อาคารมหาวิทยาลัยราชภัฏเชียงราย คณะเทคโนโลยีดิจิทัล"
                        class="w-full h-full object-cover object-[62%_25%] sm:object-[64%_25%] md:object-[65%_25%] lg:object-[65%_25%] xl:object-[68%_25%] 2xl:object-[70%_25%] opacity-75 sm:opacity-90 lg:opacity-100 contrast-[1.03] transition-all duration-700"
                        style="mask-image: linear-gradient(110deg, transparent 0%, transparent 20%, rgba(0,0,0,0.35) 38%, rgba(0,0,0,0.85) 58%, black 72%, black 100%); -webkit-mask-image: linear-gradient(110deg, transparent 0%, transparent 20%, rgba(0,0,0,0.35) 38%, rgba(0,0,0,0.85) 58%, black 72%, black 100%);" />

                    <!-- Diagonal Gradient Fade: Smooth blend from bottom-left, fully clear on the right -->
                    <div class="absolute inset-0 pointer-events-none"
                        style="background: linear-gradient(110deg, #090d16 0%, #090d16 24%, rgba(26, 22, 43, 0.65) 42%, rgba(26, 22, 43, 0.05) 62%, transparent 72%);">
                    </div>

                    <!-- Mobile Specific Fade: Extra text protection on small vertical screens -->
                    <div
                        class="absolute inset-0 bg-gradient-to-t from-[#090d16]/95 via-[#090d16]/70 to-transparent sm:hidden pointer-events-none">
                    </div>

                    <!-- Bottom Gradient Blend: Fades gracefully into the stats bar -->
                    <div class="absolute inset-0 pointer-events-none"
                        style="background: linear-gradient(to top, #090d16 0%, rgba(26, 22, 43, 0.85) 18%, transparent 40%);">
                    </div>

                    <!-- Subtle warm brand accent glow -->
                    <div
                        class="absolute top-1/4 right-1/4 w-64 sm:w-96 2xl:w-[32rem] h-64 sm:h-96 2xl:h-[32rem] bg-[#f15927]/18 rounded-full blur-3xl mix-blend-screen pointer-events-none">
                    </div>
                </div>

                <!-- Inner Content Container aligned with site grid -->
                <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-6 sm:px-10 md:px-14 lg:px-20 xl:px-24 2xl:px-28 py-6 sm:py-8 md:py-9 lg:py-11 xl:py-12 relative z-10">
                    <div class="relative z-10">
                        <div class="max-w-xl lg:max-w-2xl xl:max-w-3xl 2xl:max-w-4xl">
                        <div
                            class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full bg-orange-500/15 border border-orange-400/30 text-orange-300 text-[10px] sm:text-xs font-semibold mb-2 sm:mb-3 shadow-sm max-w-full">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#f15927] animate-pulse shrink-0"></span>
                            <i class="ph-bold ph-buildings text-[#f15927] text-xs shrink-0"></i>
                            <span class="tracking-wide text-white/90 truncate">ศูนย์ฝึกงานและตำแหน่งงาน DIGIT</span>
                        </div>
                        <h1
                            class="text-lg min-[360px]:text-xl sm:text-2xl md:text-3xl lg:text-[1.85rem] xl:text-[2.15rem] 2xl:text-4xl 3xl:text-5xl font-black text-white tracking-tight mb-2 sm:mb-3 leading-tight sm:leading-snug">
                            <span class="block sm:whitespace-nowrap break-words">ศูนย์รวมตำแหน่งงานและโอกาสฝึกงาน</span>
                            <span class="text-[#f15927] font-black block mt-0.5"
                                style="color: #f15927;">คณะเทคโนโลยีดิจิทัล</span>
                        </h1>
                        <p
                            class="text-slate-200/90 text-xs sm:text-sm md:text-sm lg:text-base mb-3 sm:mb-5 leading-relaxed font-light max-w-lg md:max-w-xl lg:max-w-2xl 2xl:max-w-3xl">
                            แหล่งรวมงานและที่ฝึกงานสายไอที จากบริษัทพันธมิตรและเครือข่ายศิษย์เก่า สู่มือนักศึกษา DIGIT
                        </p>
                    </div>

                    <!-- Employer Session & Registration Card (Modern Solid UX/UI - Full Info Display) -->
                    <div class="mb-4 sm:mb-5 w-full flex justify-start">
                        <!-- State 1: Employer is Logged In -->
                        <div id="employer-status-logged-in"
                            class="<?= $isEmployerLoggedIn ? 'flex' : 'hidden' ?> flex-col gap-2.5 sm:gap-3 p-3.5 sm:p-4 rounded-2xl bg-slate-900/95 border border-emerald-500/40 shadow-xl shadow-black/25 w-full max-w-2xl lg:max-w-3xl">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <!-- Company Identity & Status -->
                                <div class="flex items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-emerald-500/15 border border-emerald-500/30 flex items-center justify-center text-emerald-400 shrink-0 shadow-xs">
                                        <i class="ph-bold ph-buildings text-lg sm:text-xl"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-emerald-500/15 text-emerald-300 border border-emerald-500/30 shrink-0 whitespace-nowrap">
                                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse shrink-0"></span>
                                                <span class="whitespace-nowrap">เข้าสู่ระบบแล้ว</span>
                                            </span>
                                            <span class="text-slate-500 text-xs hidden sm:inline">•</span>
                                            <span class="text-xs text-slate-300 whitespace-nowrap">บัญชีสถานประกอบการ</span>
                                        </div>
                                        <div class="flex items-center gap-1.5 mt-1 min-w-0">
                                            <span class="text-xs text-slate-400 shrink-0 whitespace-nowrap">บริษัท/หน่วยงาน:</span>
                                            <strong id="employer-badge-name"
                                                class="text-white font-bold text-xs sm:text-sm lg:text-base tracking-wide truncate">
                                                <?= htmlspecialchars($employerSessionData['company_name'] ?? '') ?>
                                            </strong>
                                        </div>
                                    </div>
                                </div>

                                <!-- Action Buttons -->
                                <div class="flex items-center gap-2 shrink-0 pt-1 sm:pt-0">
                                    <button type="button" onclick="openMyJobsModal()"
                                        class="flex-1 sm:flex-initial px-3.5 py-2 rounded-xl bg-orange-600/25 hover:bg-orange-600 text-orange-300 hover:text-white border border-orange-500/40 hover:border-orange-500 text-xs sm:text-sm font-semibold transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-xs active:scale-[0.98] whitespace-nowrap">
                                        <i class="ph-bold ph-files text-xs sm:text-sm shrink-0"></i>
                                        <span class="whitespace-nowrap">ประกาศงานของฉัน</span>
                                    </button>
                                    <button type="button" onclick="handleEmployerLogout()"
                                        class="px-3 py-2 rounded-xl bg-slate-800 hover:bg-rose-900/40 text-slate-300 hover:text-rose-200 border border-slate-700 hover:border-rose-700/60 text-xs sm:text-sm font-medium transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-xs active:scale-[0.98] shrink-0 whitespace-nowrap"
                                        title="ออกจากระบบสถานประกอบการ">
                                        <i class="ph-bold ph-sign-out text-xs sm:text-sm shrink-0"></i>
                                        <span class="hidden sm:inline whitespace-nowrap">ออกจากระบบ</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Footer Status Note (Complete Info) -->
                            <div class="pt-2 border-t border-slate-800 flex flex-wrap items-center justify-between gap-x-4 gap-y-1 text-[11px] text-slate-400">
                                <div class="flex items-center gap-1.5">
                                    <i class="ph-bold ph-shield-check text-emerald-400 shrink-0"></i>
                                    <span>ท่านสามารถลงประกาศงานและตรวจสอบสถานะการสมัครของนักศึกษาได้ทันที</span>
                                </div>
                                <button type="button" onclick="openJobPostModal()"
                                    class="text-[#f15927] hover:text-orange-400 font-semibold flex items-center gap-1 cursor-pointer transition-colors whitespace-nowrap">
                                    <i class="ph-bold ph-plus-circle text-xs shrink-0"></i>
                                    <span>+ ฝากประกาศงานใหม่</span>
                                </button>
                            </div>
                        </div>

                        <!-- State 2: Guest / Not Logged In -->
                        <div id="employer-status-guest"
                            class="<?= !$isEmployerLoggedIn ? 'flex' : 'hidden' ?> flex-col gap-2.5 sm:gap-3 p-3.5 sm:p-4 rounded-2xl bg-slate-900/95 border border-slate-700/90 shadow-xl shadow-black/25 w-full max-w-2xl lg:max-w-3xl">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <!-- Left: Icon & Employer Title & Description -->
                                <div class="flex items-start sm:items-center gap-3 min-w-0">
                                    <div class="w-10 h-10 sm:w-11 sm:h-11 rounded-xl bg-orange-500/15 border border-orange-500/30 flex items-center justify-center text-[#f15927] shrink-0 shadow-xs">
                                        <i class="ph-bold ph-buildings text-lg sm:text-xl"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-bold text-white text-xs sm:text-sm tracking-wide whitespace-nowrap">
                                                สำหรับสถานประกอบการ / บริษัทพันธมิตร
                                            </span>
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] sm:text-xs font-semibold bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 shrink-0 whitespace-nowrap">
                                                <i class="ph-bold ph-check text-[10px]"></i>
                                                <span class="whitespace-nowrap">บริการฟรี</span>
                                            </span>
                                        </div>
                                        <p class="text-slate-300 text-[11px] sm:text-xs font-normal leading-relaxed mt-0.5">
                                            เข้าสู่ระบบเพื่อลงประกาศรับสมัครงาน นักศึกษาฝึกงาน หรือสหกิจศึกษา
                                        </p>
                                    </div>
                                </div>

                                <!-- Right: Action Buttons Group -->
                                <div class="flex items-center gap-2 shrink-0 pt-1 sm:pt-0">
                                    <button type="button" onclick="openEmployerAuthModal('login')"
                                        class="flex-1 sm:flex-initial px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-700 text-white border border-slate-600 hover:border-slate-500 text-xs sm:text-sm font-semibold transition-all cursor-pointer flex items-center justify-center gap-1.5 shadow-xs active:scale-[0.98] whitespace-nowrap">
                                        <i class="ph-bold ph-sign-in text-xs sm:text-sm text-orange-400 shrink-0"></i>
                                        <span class="whitespace-nowrap">เข้าสู่ระบบ</span>
                                    </button>
                                    <button type="button" onclick="openEmployerAuthModal('register')"
                                        class="flex-1 sm:flex-initial px-3.5 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold transition-all shadow-md shadow-[#f15927]/25 hover:shadow-lg hover:shadow-[#f15927]/35 active:scale-[0.98] cursor-pointer flex items-center justify-center gap-1.5 whitespace-nowrap">
                                        <i class="ph-bold ph-user-plus text-xs sm:text-sm shrink-0"></i>
                                        <span class="whitespace-nowrap">สมัครสมาชิกใหม่</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Bottom Highlights (Complete Info) -->
                            <div class="pt-2 border-t border-slate-800 flex flex-wrap items-center gap-x-4 gap-y-1 text-[11px] text-slate-400">
                                <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                    <i class="ph-bold ph-check-circle text-orange-400 shrink-0"></i>
                                    <span>เข้าถึงนักศึกษาไอทีโดยตรง</span>
                                </span>
                                <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                    <i class="ph-bold ph-check-circle text-emerald-400 shrink-0"></i>
                                    <span>ไม่มีค่าใช้จ่าย</span>
                                </span>
                                <span class="inline-flex items-center gap-1 whitespace-nowrap">
                                    <i class="ph-bold ph-check-circle text-cyan-400 shrink-0"></i>
                                    <span>จัดการประกาศงานได้ 24 ชม.</span>
                                </span>
                            </div>
                        </div>
                    </div>

                    <!-- 5-Tier Responsive Action Bar: 2 Rows on Mobile/Tablet (<1024px), 1 Row on Large Screens / Notebook / Desktop (>=1024px) -->
                    <div class="flex flex-col lg:flex-row items-stretch lg:items-center gap-2 sm:gap-2.5 lg:gap-2 xl:gap-2.5 2xl:gap-3 pt-1 w-full max-w-full relative z-20">
                        <!-- Row 1 on Mobile/Tablet: Primary Job/Internship Post Button -->
                        <?php if ($isJobsPostActive || $isAdminPreview): ?>
                            <button type="button" onclick="openJobPostModal()" id="hero-btn-primary-jobpost"
                                class="w-full lg:w-auto shrink-0 px-3.5 sm:px-4 lg:px-3 xl:px-4 2xl:px-5 py-2.5 sm:py-3 lg:py-2.5 xl:py-3 rounded-xl sm:rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-xs sm:text-sm lg:text-xs xl:text-sm 2xl:text-base shadow-lg shadow-[#f15927]/25 hover:shadow-xl hover:shadow-[#f15927]/35 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer h-10 sm:h-11 lg:h-10 xl:h-11 2xl:h-12"
                                title="ฝากประกาศงาน / ฝึกงาน">
                                <i class="ph-bold ph-plus-circle text-sm sm:text-base lg:text-base xl:text-lg shrink-0"></i>
                                <span>ฝากประกาศงาน / ฝึกงาน</span>
                                <?php if (!$isJobsPostActive && $isAdminPreview): ?>
                                    <span class="text-[9px] sm:text-[10px] bg-black/40 px-1.5 py-0.5 rounded text-amber-200 font-normal">Preview</span>
                                <?php endif; ?>
                            </button>
                        <?php endif; ?>

                        <!-- Row 2 on Mobile/Tablet (3 equal columns): Unified Solid Actions -->
                        <div class="grid grid-cols-3 lg:flex lg:flex-nowrap items-center gap-1.5 sm:gap-2 lg:gap-2 xl:gap-2.5 2xl:gap-3 w-full lg:w-auto">
                            <!-- 2. ค้นหางาน / ฝึกงาน -->
                            <button type="button" onclick="scrollToJobList()"
                                class="w-full lg:w-auto shrink-0 px-1 sm:px-2.5 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 lg:py-2.5 xl:py-3 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 hover:border-slate-500 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm 2xl:text-base transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-10 xl:h-11 2xl:h-12 shadow-xs hover:shadow-md"
                                title="ค้นหางาน / ฝึกงาน">
                                <i class="ph-bold ph-magnifying-glass text-xs sm:text-sm lg:text-sm xl:text-base text-[#f15927] shrink-0"></i>
                                <span class="inline sm:hidden whitespace-nowrap">ค้นหา</span>
                                <span class="hidden sm:inline lg:hidden xl:inline whitespace-nowrap">ค้นหางาน / ฝึกงาน</span>
                                <span class="hidden lg:inline xl:hidden whitespace-nowrap">ค้นหางาน</span>
                            </button>

                            <!-- 3. ตำแหน่งงานภาครัฐ (กรมการจัดหางาน) -->
                            <a href="https://e-service.doe.go.th/"
                                target="_blank" rel="noopener noreferrer"
                                class="w-full lg:w-auto shrink-0 px-1 sm:px-2.5 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 lg:py-2.5 xl:py-3 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 hover:border-blue-400/60 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm 2xl:text-base transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-10 xl:h-11 2xl:h-12 shadow-xs hover:shadow-md"
                                title="บริการจัดหางานภาครัฐ กรมการจัดหางาน (e-Service DOE)">
                                <i class="ph-bold ph-bank text-cyan-300 text-xs sm:text-sm lg:text-sm xl:text-base shrink-0"></i>
                                <span class="inline sm:hidden whitespace-nowrap">งานภาครัฐ</span>
                                <span class="hidden sm:inline lg:hidden xl:inline whitespace-nowrap">ตำแหน่งงานภาครัฐ (DOE)</span>
                                <span class="hidden lg:inline xl:hidden whitespace-nowrap">งานภาครัฐ (DOE)</span>
                                <i class="ph-bold ph-arrow-up-right text-[9px] sm:text-[10px] xl:text-xs opacity-60 shrink-0 hidden sm:inline"></i>
                            </a>

                            <!-- 4. ทำเนียบศิษย์เก่า -->
                            <?php if ($isAlumniModuleActive): ?>
                                <a href="alumni.php"
                                    class="w-full lg:w-auto shrink-0 px-1 sm:px-2.5 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 lg:py-2.5 xl:py-3 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-600/80 hover:border-orange-400/60 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm 2xl:text-base transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-10 xl:h-11 2xl:h-12 shadow-xs hover:shadow-md"
                                    title="ทำเนียบและเครือข่ายศิษย์เก่า DIGIT">
                                    <i class="ph-bold ph-student text-[#f15927] text-xs sm:text-sm lg:text-sm xl:text-base shrink-0"></i>
                                    <span class="inline sm:hidden whitespace-nowrap">ศิษย์เก่า</span>
                                    <span class="hidden sm:inline lg:hidden xl:inline whitespace-nowrap">ทำเนียบศิษย์เก่า</span>
                                    <span class="hidden lg:inline xl:hidden whitespace-nowrap">ศิษย์เก่า</span>
                                    <i class="ph-bold ph-arrow-up-right text-[9px] sm:text-[10px] xl:text-xs opacity-60 shrink-0 hidden sm:inline"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Live Aggregate Metrics (Executive Divider Stat Strip) -->
                <!-- Responsive: Mobile 2-col, Tablet 2-col, Notebook / Desktop / Large Screen 4-col with vertical dividers -->
                <div
                    class="grid grid-cols-2 lg:grid-cols-4 gap-y-3 gap-x-3 sm:gap-y-4 sm:gap-x-5 lg:gap-0 lg:divide-x lg:divide-white/15 mt-4 sm:mt-7 2xl:mt-9 pt-4 sm:pt-6 2xl:pt-8 border-t border-white/15 relative z-10 text-white">
                    <!-- 1. Open Positions -->
                    <div onclick="scrollToJobList()"
                        class="cursor-pointer group lg:pr-3 xl:pr-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                        <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                            <span
                                class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                id="stat-total-jobs">0</span>
                            <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-[#f15927]">ตำแหน่ง</span>
                        </div>
                        <div
                            class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-orange-300 font-medium transition-colors min-w-0">
                            <i class="ph-fill ph-briefcase text-[#f15927] text-xs sm:text-sm md:text-base shrink-0"></i>
                            <span class="truncate">ตำแหน่งงานที่เปิดรับ</span>
                        </div>
                    </div>

                    <!-- 2. Internship Quotas -->
                    <div onclick="toggleQuickChip('internship'); scrollToJobList();"
                        class="cursor-pointer group lg:px-3 xl:px-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                        <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                            <span
                                class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                id="stat-total-internships">0</span>
                            <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-emerald-400">อัตรา</span>
                        </div>
                        <div
                            class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-emerald-300 font-medium transition-colors min-w-0">
                            <i class="ph-fill ph-graduation-cap text-emerald-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                            <span class="truncate">โควตานักศึกษาฝึกงาน</span>
                        </div>
                    </div>

                    <!-- 3. Partner Companies -->
                    <div onclick="scrollToJobList()"
                        class="cursor-pointer group lg:px-3 xl:px-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                        <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                            <span
                                class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                id="stat-total-companies">0</span>
                            <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-sky-400">แห่ง</span>
                        </div>
                        <div
                            class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-sky-300 font-medium transition-colors min-w-0">
                            <i class="ph-fill ph-buildings text-sky-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                            <span class="truncate">บริษัท / สถานประกอบการ</span>
                        </div>
                    </div>

                    <!-- 4. Remote / WFH Jobs -->
                    <div onclick="toggleQuickChip('remote'); scrollToJobList();"
                        class="cursor-pointer group lg:pl-3 xl:pl-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                        <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                            <span
                                class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                id="stat-total-remote">0</span>
                            <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-purple-400">ตำแหน่ง</span>
                        </div>
                        <div
                            class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-purple-300 font-medium transition-colors min-w-0">
                            <i class="ph-fill ph-laptop text-purple-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                            <span class="truncate">งาน Remote / WFH</span>
                        </div>
                    </div>
                </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Rest of Jobs Page: Contained in Standard Max-Width -->
    <div class="w-full max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 xl:px-10 2xl:px-12">

        <!-- ================= MAIN HUB SEGMENTED SWITCHER (Active Jobs vs Internship Network) ================= -->
        <!-- Mobile Hub Switcher Dropdown (sm:hidden) -->
        <div class="sm:hidden space-y-2.5 mb-5">
            <div class="relative">
                <select id="mobileJobsTabSelect" onchange="onMobileJobsTabChange(this.value)"
                    class="w-full appearance-none pl-4 pr-10 py-3 rounded-2xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-bold text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition shadow-xs cursor-pointer">
                    <option value="jobs" selected>💼 ตำแหน่งงาน & ฝึกงานเปิดรับสมัคร</option>
                    <option value="internships">🏢 สถานประกอบการฝึกประสบการณ์</option>
                    <option value="alumni">👥 ทำเนียบศิษย์เก่า (Alumni Directory)</option>
                </select>
                <div class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                    <i class="ph-bold ph-caret-down text-base"></i>
                </div>
            </div>

            <!-- Dynamic Mobile Jobs Hint Card -->
            <div id="mobileJobsHint"
                class="p-3.5 rounded-2xl bg-orange-50/70 dark:bg-slate-800/80 border border-orange-200/80 dark:border-slate-700/80 text-xs transition-all">
                <div class="flex items-center justify-between gap-2 mb-1">
                    <span id="mobileJobsBadge"
                        class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-orange-100 text-[#f15927] dark:bg-orange-950/60 dark:text-orange-300">ตำแหน่งงานเปิดรับ</span>
                    <span id="mobileJobsMeta"
                        class="text-[11px] font-medium text-slate-500 dark:text-slate-400 truncate">พร้อมยื่นใบสมัคร</span>
                </div>
                <p id="mobileJobsDesc"
                    class="text-slate-600 dark:text-slate-300 text-[11px] leading-relaxed">ตำแหน่งงานประจำ งานพาร์ทไทม์ และโควตานักศึกษาฝึกงานจากบริษัทพันธมิตรที่พร้อมรับสมัคร</p>
            </div>
        </div>

        <!-- Desktop Tabs Switcher (hidden sm:flex) -->
        <div class="hidden sm:flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 mb-5 sm:mb-7">
            <!-- Tabs Switcher (Solid Minimalist) -->
            <div
                class="inline-flex p-1.5 bg-slate-200/90 dark:bg-slate-800 rounded-2xl border border-slate-300/60 dark:border-slate-700 w-full sm:w-auto shadow-xs">
                <button type="button" id="hub-tab-btn-jobs" onclick="switchHubTab('jobs')"
                    class="flex-1 sm:flex-initial px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2 bg-white dark:bg-slate-700 text-[#f15927] shadow-sm cursor-pointer">
                    <i class="ph-bold ph-briefcase text-base"></i>
                    <span>ตำแหน่งงาน & ฝึกงานเปิดรับสมัคร</span>
                    <span id="hub-badge-jobs-count"
                        class="px-2 py-0.5 rounded-full text-[10px] bg-orange-100 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 font-bold">-</span>
                </button>
                <button type="button" id="hub-tab-btn-internships" onclick="switchHubTab('internships')"
                    class="flex-1 sm:flex-initial px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white cursor-pointer">
                    <i class="ph-bold ph-buildings text-base"></i>
                    <span>สถานประกอบการฝึกประสบการณ์</span>
                    <span id="hub-badge-internships-count"
                        class="px-2 py-0.5 rounded-full text-[10px] bg-slate-300/80 dark:bg-slate-600 text-slate-700 dark:text-slate-200 font-bold">-</span>
                </button>
            </div>
        </div>

        <!-- ================= PANE 1: ACTIVE JOBS & INTERNSHIP OPENINGS ================= -->
        <div id="hub-pane-jobs" class="transition-opacity duration-200">

            <!-- Search & Filter Controls (5-Tier Responsive: Mobile 1-Col, Tablet 2-Tier [12-Col + 5/5/2], Notebook/Desktop/Ultrawide Unified Row) -->
            <div id="job-search-section"
                class="scroll-mt-20 sm:scroll-mt-24 bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl p-3.5 sm:p-5 md:p-6 2xl:p-7 shadow-sm border border-slate-200/80 dark:border-slate-700/80 mb-6 sm:mb-8">
                <div class="grid grid-cols-1 sm:grid-cols-12 lg:grid-cols-12 gap-2.5 sm:gap-3.5 lg:gap-4 items-center">
                    <!-- Search Keyword (Mobile: 1-Col, Tablet: Full 12-Col, Notebook/Desktop: 5-Col) -->
                    <div class="sm:col-span-12 lg:col-span-5 relative flex items-center group">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 sm:pl-4 flex items-center text-slate-400 group-focus-within:text-[#f15927] transition-colors">
                            <i class="ph-bold ph-magnifying-glass text-lg leading-none"></i>
                        </div>
                        <input type="text" id="filter-search" oninput="debounceJobSearch()"
                            placeholder="ค้นหาชื่อตำแหน่ง, บริษัท, ทักษะที่ต้องการ หรือคำสำคัญ..."
                            class="w-full pl-10 sm:pl-11 pr-4 py-2.5 sm:py-3 bg-slate-50/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-700 rounded-xl sm:rounded-2xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/10 focus:bg-white dark:focus:bg-slate-900 transition-all placeholder:text-slate-400">
                    </div>

                    <!-- Job Type (Mobile: 1-Col, Tablet: 5-Col, Notebook/Desktop: 3-Col) -->
                    <div class="sm:col-span-5 lg:col-span-3 relative flex items-center group">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 group-focus-within:text-[#f15927] transition-colors">
                            <i class="ph-bold ph-briefcase text-base leading-none"></i>
                        </div>
                        <select id="filter-job-type" onchange="fetchJobList(1)"
                            class="w-full pl-10 pr-8 py-2.5 sm:py-3 bg-slate-50/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-700 rounded-xl sm:rounded-2xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/10 transition-all appearance-none cursor-pointer font-medium truncate">
                            <option value="">ทุกประเภทงาน (All Types)</option>
                            <option value="fulltime">งานประจำ (Full-time)</option>
                            <option value="internship">นักศึกษาฝึกงาน (Internship)</option>
                            <option value="parttime">พาร์ทไทม์ (Part-time)</option>
                            <option value="freelance">ฟรีแลนซ์ / โครงการ (Contract)</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                            <i class="ph-bold ph-caret-down text-xs leading-none"></i>
                        </div>
                    </div>

                    <!-- Target Major (Mobile: 1-Col, Tablet: 5-Col, Notebook/Desktop: 3-Col) -->
                    <div class="sm:col-span-5 lg:col-span-3 relative flex items-center group">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 group-focus-within:text-[#f15927] transition-colors">
                            <i class="ph-bold ph-graduation-cap text-base leading-none"></i>
                        </div>
                        <select id="filter-major" onchange="fetchJobList(1)"
                            class="w-full pl-10 pr-8 py-2.5 sm:py-3 bg-slate-50/90 dark:bg-slate-900/90 border border-slate-200 dark:border-slate-700 rounded-xl sm:rounded-2xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/10 transition-all appearance-none cursor-pointer font-medium truncate">
                            <option value="">ทุกสาขาวิชา</option>
                            <option value="วิศวกรรมคอมพิวเตอร์">วิศวกรรมคอมพิวเตอร์</option>
                            <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์</option>
                            <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ</option>
                            <option value="เทคโนโลยีสื่อดิจิทัล">เทคโนโลยีสื่อดิจิทัล</option>
                            <option value="สื่อศิลปะและการออกแบบ">สื่อศิลปะและการออกแบบ</option>
                            <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ">เทคโนโลยีดิจิทัลเพื่อธุรกิจ</option>
                            <option value="เทคโนโลยีปัญญาประดิษฐ์">เทคโนโลยีปัญญาประดิษฐ์</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                            <i class="ph-bold ph-caret-down text-xs leading-none"></i>
                        </div>
                    </div>

                    <!-- Reset Button (Mobile: 1-Col, Tablet: 2-Col, Notebook/Desktop: 1-Col) -->
                    <div class="sm:col-span-2 lg:col-span-1">
                        <button type="button" onclick="resetJobFilters()" title="ล้างตัวกรอง"
                            class="w-full py-2.5 sm:py-3 px-3 bg-slate-100 hover:bg-[#f15927] hover:text-white dark:bg-slate-700 dark:hover:bg-[#f15927] text-slate-600 dark:text-slate-300 rounded-xl sm:rounded-2xl transition-all flex items-center justify-center text-xs sm:text-sm font-semibold border border-slate-200/80 dark:border-slate-700 cursor-pointer shadow-2xs hover:shadow-sm group">
                            <i
                                class="ph-bold ph-arrow-counter-clockwise text-base group-hover:-rotate-90 transition-transform"></i>
                            <span class="lg:hidden text-xs ml-1.5 font-bold">ล้าง</span>
                        </button>
                    </div>
                </div>

                <!-- Quick Filter Chips (Horizontal Swipe on Mobile, Wrap on Tablet & Desktop) -->
                <div
                    class="flex flex-col md:flex-row md:items-center justify-between gap-2.5 mt-3.5 sm:mt-4 pt-3.5 sm:pt-4 border-t border-slate-100 dark:border-slate-700/60 text-xs min-w-0">
                    <div
                        class="flex items-center gap-1.5 sm:gap-2 overflow-x-auto no-scrollbar pb-1 sm:pb-0 sm:flex-wrap -mx-3 px-3 sm:mx-0 sm:px-0 min-w-0 flex-1">
                        <span class="text-slate-400 font-medium mr-1 text-xs shrink-0">แท็กด่วน:</span>

                        <button type="button" onclick="toggleQuickChip('internship')" id="chip-internship"
                            class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-emerald-400 transition-all text-xs">
                            <i class="ph-bold ph-graduation-cap text-emerald-500"></i>
                            <span>เฉพาะนักศึกษาฝึกงาน</span>
                        </button>

                        <button type="button" onclick="toggleQuickChip('remote')" id="chip-remote"
                            class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-purple-400 transition-all text-xs">
                            <i class="ph-bold ph-laptop text-purple-500"></i>
                            <span>Work from Home (Remote)</span>
                        </button>

                        <button type="button" onclick="toggleQuickChip('fulltime')" id="chip-fulltime"
                            class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-blue-400 transition-all text-xs">
                            <i class="ph-bold ph-briefcase text-blue-500"></i>
                            <span>งานประจำ (Full-time)</span>
                        </button>

                        <button type="button" onclick="toggleQuickChip('alumni')" id="chip-alumni"
                            class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-amber-300/80 dark:border-amber-700/80 bg-amber-50/60 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/40 transition-all text-xs font-semibold">
                            <i class="ph-bold ph-student text-amber-600 dark:text-amber-400"></i>
                            <span>👔 งานจากรุ่นพี่ศิษย์เก่า (<span id="chip-alumni-count">0</span>)</span>
                        </button>
                    </div>

                    <div
                        class="flex items-center justify-between gap-3 w-full sm:w-auto pt-2 sm:pt-0 border-t sm:border-t-0 border-slate-100 dark:border-slate-800">
                        <span class="text-slate-500 font-semibold text-xs shrink-0"
                            id="job-results-count">กำลังโหลดข้อมูล...</span>
                        <!-- View mode switcher: List vs Grid -->
                        <div
                            class="inline-flex items-center bg-slate-100 dark:bg-slate-800 p-0.5 rounded-xl border border-slate-200/80 dark:border-slate-700 shadow-2xs">
                            <button type="button" id="btn-job-view-list" onclick="setJobViewMode('list')"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-xs transition-all cursor-pointer"
                                title="แสดงแบบแถวรายการ (List View)">
                                <i class="ph-bold ph-list-dashes text-sm text-[#f15927]"></i>
                                <span class="hidden sm:inline">รายการ</span>
                            </button>
                            <button type="button" id="btn-job-view-grid" onclick="setJobViewMode('grid')"
                                class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white transition-all cursor-pointer"
                                title="แสดงแบบตารางการ์ด (Grid View)">
                                <i class="ph-bold ph-squares-four text-sm"></i>
                                <span class="hidden sm:inline">การ์ด</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Job Cards Grid / List Container (Default: List Row) -->
            <div id="jobs-grid" class="space-y-3 sm:space-y-3.5 mb-10">
                <!-- Dynamic Job Cards injected via JavaScript -->
            </div>

            <!-- Pagination -->
            <div id="jobs-pagination" class="flex justify-center items-center gap-2 mb-12"></div>

            <!-- Bottom Banner / CTA for Employers (Clean Solid UI - No Gradients) -->
            <?php if ($isJobsPostActive || $isAdminPreview): ?>
                <div id="employer-cta-banner"
                    class="p-6 sm:p-7 md:p-8 rounded-2xl sm:rounded-3xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 shadow-sm">
                    <div class="flex flex-col xl:flex-row items-stretch xl:items-center justify-between gap-5 sm:gap-6">
                        <!-- Left: Info & Badges -->
                        <div class="flex items-start gap-3.5 sm:gap-4 max-w-2xl xl:max-w-3xl 2xl:max-w-4xl">
                            <div
                                class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-[#f15927] text-white flex items-center justify-center text-2xl sm:text-3xl shrink-0 shadow-sm">
                                <i class="ph-bold ph-buildings"></i>
                            </div>
                            <div>
                                <div class="flex flex-wrap items-center gap-2 mb-2">
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-orange-50 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200 dark:border-orange-800/60">
                                        <i class="ph-bold ph-shield-check text-xs"></i>
                                        <span>สำหรับสถานประกอบการ</span>
                                    </span>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-lg text-xs font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60">
                                        <i class="ph-bold ph-check text-xs"></i>
                                        <span>ไม่มีค่าบริการ</span>
                                    </span>
                                    <?php if (!$isJobsPostActive && $isAdminPreview): ?>
                                        <span
                                            class="inline-block text-xs font-semibold px-2 py-0.5 rounded-lg bg-amber-50 text-amber-800 border border-amber-300">👁️
                                            แอดมินพรีวิว</span>
                                    <?php endif; ?>
                                </div>
                                <h3
                                    class="text-base sm:text-lg lg:text-xl font-bold leading-snug text-slate-900 dark:text-white">
                                    ท่านเป็นสถานประกอบการ หรือกำลังมองหานักศึกษาและบัณฑิต?
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-1 leading-relaxed">
                                    ร่วมเป็นพันธมิตรกับคณะเทคโนโลยีดิจิทัล มรภ.เชียงราย เปิดรับนักศึกษาฝึกงาน สหกิจศึกษา
                                    หรือประกาศรับสมัครงานโดยตรง
                                </p>
                                <div id="cta-guest-notice"
                                    class="<?= !$isEmployerLoggedIn ? 'flex' : 'hidden' ?> items-center gap-1.5 text-xs text-slate-500 dark:text-slate-400 mt-2.5 pt-2 border-t border-slate-100 dark:border-slate-700/60">
                                    <i class="ph-bold ph-info text-orange-500 text-sm shrink-0"></i>
                                    <span>กรุณาสมัครสมาชิกหรือเข้าสู่ระบบสถานประกอบการก่อนลงประกาศตำแหน่งงาน</span>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Action Buttons Group (Dynamic Guest vs Logged-In) -->
                        <div class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 shrink-0">

                            <!-- State A: Guest (Not Logged In) -> Direct Register & Login CTAs -->
                            <div id="cta-guest-state"
                                class="<?= !$isEmployerLoggedIn ? 'flex' : 'hidden' ?> flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 w-full sm:w-auto">
                                <button type="button" onclick="openEmployerAuthModal('register')"
                                    class="w-full sm:w-auto justify-center px-5 sm:px-6 py-3 bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm hover:scale-[1.02] active:scale-95 transition-all flex items-center gap-2 cursor-pointer">
                                    <i class="ph-bold ph-user-plus text-base sm:text-lg"></i>
                                    <span>สมัครสมาชิกสถานประกอบการ</span>
                                </button>
                                <button type="button" onclick="openEmployerAuthModal('login')"
                                    class="w-full sm:w-auto justify-center px-5 sm:px-6 py-3 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-white text-xs sm:text-sm font-bold rounded-xl border border-slate-200 dark:border-slate-600 shadow-sm hover:scale-[1.02] active:scale-95 transition-all flex items-center gap-2 cursor-pointer">
                                    <i class="ph-bold ph-sign-in text-base sm:text-lg text-[#f15927]"></i>
                                    <span>เข้าสู่ระบบ</span>
                                </button>
                            </div>

                            <!-- State B: Employer Logged In -> Post Job & Manage Jobs -->
                            <div id="cta-logged-state"
                                class="<?= $isEmployerLoggedIn ? 'flex' : 'hidden' ?> flex-col sm:flex-row items-stretch sm:items-center gap-2.5 sm:gap-3 w-full sm:w-auto">
                                <div class="hidden lg:flex flex-col text-right mr-1">
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">เข้าสู่ระบบในนาม</span>
                                    <strong id="cta-company-name"
                                        class="text-xs sm:text-sm font-bold text-slate-800 dark:text-white truncate max-w-[200px]"><?= htmlspecialchars($employerSessionData['company_name'] ?? '') ?></strong>
                                </div>
                                <button type="button" onclick="openJobPostModal()"
                                    class="w-full sm:w-auto justify-center px-5 sm:px-6 py-3 bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold rounded-xl shadow-sm hover:scale-[1.02] active:scale-95 transition-all flex items-center gap-2 cursor-pointer">
                                    <i class="ph-bold ph-plus-circle text-base sm:text-lg"></i>
                                    <span>ฝากประกาศรับสมัครงาน</span>
                                </button>
                                <button type="button" onclick="openMyJobsModal()"
                                    class="w-full sm:w-auto justify-center px-5 sm:px-6 py-3 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 dark:hover:bg-slate-600 text-slate-800 dark:text-white text-xs sm:text-sm font-bold rounded-xl border border-slate-200 dark:border-slate-600 shadow-sm hover:scale-[1.02] active:scale-95 transition-all flex items-center gap-2 cursor-pointer">
                                    <i class="ph-bold ph-files text-base sm:text-lg text-[#f15927]"></i>
                                    <span>ประกาศงานของฉัน</span>
                                </button>
                            </div>

                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div> <!-- End #hub-pane-jobs -->

        <!-- ================= PANE 2: INTERNSHIP & CO-OP PARTNERS DIRECTORY ================= -->
        <div id="hub-pane-internships" class="hidden transition-opacity duration-200">

            <!-- KPI Metric Cards (Solid Clean Minimalist) -->
            <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mb-6 sm:mb-8">
                <!-- 1. Total Partner Companies -->
                <div
                    class="bg-white dark:bg-slate-800 p-4 sm:p-5 rounded-2xl border border-slate-200/90 dark:border-slate-700 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-[11px] sm:text-xs font-semibold text-slate-500 dark:text-slate-400">
                            สถานประกอบการพันธมิตร</div>
                        <div class="text-2xl sm:text-3xl font-black text-slate-900 dark:text-white mt-1 tabular-nums"
                            id="intern-kpi-companies">0</div>
                        <div class="text-[10px] text-orange-600 dark:text-orange-400 font-medium mt-0.5">แห่งในเครือข่าย
                        </div>
                    </div>
                    <div
                        class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-orange-500 text-white flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                        <i class="ph-bold ph-buildings"></i>
                    </div>
                </div>

                <!-- 2. Total Students Placed -->
                <div
                    class="bg-white dark:bg-slate-800 p-4 sm:p-5 rounded-2xl border border-slate-200/90 dark:border-slate-700 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-[11px] sm:text-xs font-semibold text-slate-500 dark:text-slate-400">
                            นักศึกษาฝึกประสบการณ์</div>
                        <div class="text-2xl sm:text-3xl font-black text-emerald-600 dark:text-emerald-400 mt-1 tabular-nums"
                            id="intern-kpi-students">0</div>
                        <div class="text-[10px] text-emerald-600 dark:text-emerald-400 font-medium mt-0.5">คนสะสมตาม
                            ELOs</div>
                    </div>
                    <div
                        class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                        <i class="ph-bold ph-student"></i>
                    </div>
                </div>

                <!-- 3. Official MOU Partnerships -->
                <div
                    class="bg-white dark:bg-slate-800 p-4 sm:p-5 rounded-2xl border border-slate-200/90 dark:border-slate-700 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-[11px] sm:text-xs font-semibold text-slate-500 dark:text-slate-400">
                            บันทึกข้อตกลง MOU</div>
                        <div class="text-2xl sm:text-3xl font-black text-blue-600 dark:text-blue-400 mt-1 tabular-nums"
                            id="intern-kpi-mou">0</div>
                        <div class="text-[10px] text-blue-600 dark:text-blue-400 font-medium mt-0.5">
                            แห่งความร่วมมือทางการ</div>
                    </div>
                    <div
                        class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-blue-600 text-white flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                        <i class="ph-bold ph-handshake"></i>
                    </div>
                </div>

                <!-- 4. Geographic Provinces Distribution -->
                <div
                    class="bg-white dark:bg-slate-800 p-4 sm:p-5 rounded-2xl border border-slate-200/90 dark:border-slate-700 shadow-sm flex items-center justify-between">
                    <div>
                        <div class="text-[11px] sm:text-xs font-semibold text-slate-500 dark:text-slate-400">พื้นที่ /
                            จังหวัดที่รองรับ</div>
                        <div class="text-2xl sm:text-3xl font-black text-purple-600 dark:text-purple-400 mt-1 tabular-nums"
                            id="intern-kpi-provinces">0</div>
                        <div class="text-[10px] text-purple-600 dark:text-purple-400 font-medium mt-0.5">
                            จังหวัดทั่วประเทศ & WFH</div>
                    </div>
                    <div
                        class="w-11 h-11 sm:w-12 sm:h-12 rounded-xl bg-purple-600 text-white flex items-center justify-center text-xl sm:text-2xl shrink-0 shadow-sm">
                        <i class="ph-bold ph-map-pin"></i>
                    </div>
                </div>
            </div>

            <!-- Internship Filter & Search Bar (Solid Clean) -->
            <div
                class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl p-4 sm:p-5 md:p-6 border border-slate-200/90 dark:border-slate-700 shadow-sm mb-6 sm:mb-8">
                <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                    <!-- Search Input -->
                    <div class="sm:col-span-12 lg:col-span-4 relative flex items-center">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i class="ph-bold ph-magnifying-glass text-lg"></i>
                        </div>
                        <input type="text" id="intern-filter-search" oninput="debounceInternshipSearch()"
                            placeholder="ค้นหาชื่อสถานประกอบการ, ลักษณะงาน, ที่ตั้ง..."
                            class="w-full pl-10 pr-4 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927]">
                    </div>

                    <!-- Major Filter -->
                    <div class="sm:col-span-6 lg:col-span-3 relative flex items-center">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400">
                            <i class="ph-bold ph-graduation-cap text-base"></i>
                        </div>
                        <select id="intern-filter-major" onchange="fetchInternshipPlaces(1)"
                            class="w-full pl-10 pr-8 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927] appearance-none cursor-pointer truncate">
                            <option value="">ทุกสาขาวิชา</option>
                            <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์</option>
                            <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ</option>
                            <option value="นวัตกรรมดิจิทัล">นวัตกรรมดิจิทัล</option>
                            <option value="วิศวกรรมซอฟต์แวร์">วิศวกรรมซอฟต์แวร์</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400">
                            <i class="ph-bold ph-caret-down text-xs"></i>
                        </div>
                    </div>

                    <!-- Academic Year Filter -->
                    <div class="sm:col-span-3 lg:col-span-2 relative flex items-center">
                        <div
                            class="pointer-events-none absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400">
                            <i class="ph-bold ph-calendar-blank text-base"></i>
                        </div>
                        <select id="intern-filter-year" onchange="fetchInternshipPlaces(1)"
                            class="w-full pl-9 pr-7 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927] appearance-none cursor-pointer">
                            <option value="">ทุกปีการศึกษา</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400">
                            <i class="ph-bold ph-caret-down text-xs"></i>
                        </div>
                    </div>

                    <!-- Type Filter -->
                    <div class="sm:col-span-3 lg:col-span-2 relative flex items-center">
                        <select id="intern-filter-type" onchange="fetchInternshipPlaces(1)"
                            class="w-full px-3 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-[#f15927] appearance-none cursor-pointer">
                            <option value="">ทุกรูปแบบการฝึก</option>
                            <option value="coop">สหกิจศึกษา (Co-op)</option>
                            <option value="internship">ฝึกงานทั่วไป</option>
                        </select>
                        <div
                            class="pointer-events-none absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400">
                            <i class="ph-bold ph-caret-down text-xs"></i>
                        </div>
                    </div>

                    <!-- Reset & MOU quick toggle -->
                    <div class="sm:col-span-12 lg:col-span-1 flex items-center gap-1.5">
                        <button type="button" id="intern-btn-mou-toggle" onclick="toggleInternshipMouFilter()"
                            class="w-full py-2.5 px-3 bg-slate-100 hover:bg-orange-50 dark:bg-slate-700 dark:hover:bg-orange-950/40 text-slate-700 dark:text-slate-300 font-semibold rounded-xl text-xs border border-slate-200 dark:border-slate-600 transition-all flex items-center justify-center gap-1 cursor-pointer"
                            title="กรองเฉพาะที่มีบันทึกข้อตกลง MOU">
                            <i class="ph-bold ph-handshake text-base text-blue-600"></i>
                            <span class="lg:hidden">MOU</span>
                        </button>
                        <button type="button" onclick="resetInternshipFilters()"
                            class="p-2.5 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-xl transition-all cursor-pointer"
                            title="รีเซ็ตตัวกรองทั้งหมด">
                            <i class="ph-bold ph-arrow-counter-clockwise text-base"></i>
                        </button>
                    </div>
                </div>

                <!-- Active Filter Tags & Results Count -->
                <div
                    class="flex items-center justify-between flex-wrap gap-2 pt-3 mt-3 border-t border-slate-100 dark:border-slate-700/60 text-xs text-slate-500 dark:text-slate-400">
                    <div class="flex items-center gap-2">
                        <span>พบข้อมูลสถานประกอบการ:</span>
                        <strong id="intern-results-count" class="text-slate-800 dark:text-white font-bold">0</strong>
                        <span>แห่ง</span>
                    </div>
                    <div id="intern-active-mou-badge"
                        class="hidden items-center gap-1 px-2.5 py-0.5 rounded-full bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border border-blue-200 text-[11px] font-semibold">
                        <i class="ph-bold ph-check"></i>
                        <span>เฉพาะที่มี MOU</span>
                    </div>
                </div>
            </div>

            <!-- Internship Partner Directory Cards Grid (5-Tier Responsive) -->
            <div id="internship-grid" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4 sm:gap-5 2xl:gap-6 mb-8">
                <!-- Dynamic cards injected via JavaScript -->
            </div>

            <!-- Internship Pagination -->
            <div id="internship-pagination" class="flex justify-center items-center gap-2 mb-10"></div>

        </div> <!-- End #hub-pane-internships -->

    </div>
</div>

<!-- ================= MODAL: SUBMIT JOB POSTING (5-Tier Responsive Modal Form) ================= -->
<?php if ($isJobsPostActive || $isAdminPreview): ?>
    <div id="modal-submit-job"
        class="fixed inset-0 z-[10000] flex items-center justify-center p-2 sm:p-4 md:p-6 bg-slate-900/75 hidden opacity-0 transition-opacity duration-200">
        <div class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl max-w-2xl lg:max-w-3xl 2xl:max-w-4xl w-full max-h-[92vh] sm:max-h-[90vh] overflow-y-auto p-4 sm:p-6 md:p-8 shadow-2xl border border-slate-200 dark:border-slate-700 scale-95 transition-transform duration-200"
            id="modal-submit-job-box">
            <div
                class="flex items-center justify-between pb-3.5 sm:pb-4 border-b border-slate-100 dark:border-slate-700 mb-4 sm:mb-6">
                <div class="flex items-center gap-2.5 sm:gap-3">
                    <div
                        class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-100 dark:bg-orange-900/40 text-orange-600 dark:text-orange-400 flex items-center justify-center text-lg sm:text-xl shrink-0">
                        <i class="ph-bold ph-briefcase"></i>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white">ฝากประกาศรับสมัครงาน &
                            ฝึกงาน</h3>
                        <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">คณะเทคโนโลยีดิจิทัล
                            มหาวิทยาลัยราชภัฏเชียงราย</p>
                    </div>
                </div>
                <button type="button" onclick="closeJobPostModal()"
                    class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-500 hover:text-slate-700 flex items-center justify-center transition-all cursor-pointer">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <form id="form-submit-job" onsubmit="handleJobFormSubmit(event)" class="space-y-4">
                <!-- CSRF Token -->
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?? '' ?>">

                <!-- Section 1: Company Info -->
                <div
                    class="p-4 rounded-2xl bg-orange-50/50 dark:bg-orange-950/20 border border-orange-200/60 dark:border-orange-800/40 mb-2">
                    <h4 class="text-xs font-bold text-orange-950 dark:text-orange-200 mb-3 flex items-center gap-1.5">
                        <i class="ph-bold ph-buildings"></i> ข้อมูลสถานประกอบการ / บริษัท / ธุรกิจ
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="sm:col-span-2">
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ชื่อบริษัท /
                                สถานประกอบการ / องค์กร <span class="text-red-500">*</span></label>
                            <input type="text" id="post-company-name" required
                                placeholder="เช่น บจก. เทค อินโนเวชั่น, โรงแรม เฮอริเทจ, ร้าน IT Cafe"
                                class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ชื่อผู้ติดต่อ /
                                HR</label>
                            <input type="text" id="post-contact-name" placeholder="เช่น คุณสมใจ (ฝ่ายทรัพยากรบุคคล)"
                                class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1 flex items-center gap-1">
                                <i class="ph-bold ph-envelope text-blue-500"></i>
                                <span>อีเมลติดต่อ / รับสมัคร</span>
                                <span class="text-red-500">*</span>
                            </label>
                            <input type="email" id="post-contact-email" required placeholder="เช่น hr@company.com"
                                class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1 flex items-center gap-1">
                                <i class="ph-bold ph-phone text-slate-500"></i>
                                <span>เบอร์โทรศัพท์ติดต่อ</span>
                            </label>
                            <input type="tel" id="post-contact-phone" placeholder="เช่น 053-123456, 081-234-5678"
                                class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1 flex items-center gap-1">
                                <i class="ph-bold ph-arrow-square-out text-[#f15927]"></i>
                                <span>ลิงก์รับสมัครภายนอก (ถ้ามี)</span>
                            </label>
                            <input type="url" id="post-apply-url" placeholder="https://..."
                                class="w-full px-3.5 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                </div>

                <!-- Section 2: Job Details -->
                <div class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div class="sm:col-span-2">
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ชื่อตำแหน่งงานที่เปิดรับ
                                <span class="text-red-500">*</span></label>
                            <input type="text" id="post-job-title" required
                                placeholder="เช่น Full Stack Developer, นักศึกษาฝึกงาน IT Support, UI/UX"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ประเภทงาน <span
                                    class="text-red-500">*</span></label>
                            <select id="post-job-type" required
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                                <option value="fulltime">งานประจำ (Full-time)</option>
                                <option value="internship" selected>นักศึกษาฝึกงาน (Internship)</option>
                                <option value="parttime">พาร์ทไทม์ (Part-time)</option>
                                <option value="freelance">ฟรีแลนซ์ / โครงการ (Contract)</option>
                            </select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">สถานที่ทำงาน
                                (จังหวัด / พื้นที่)</label>
                            <input type="text" id="post-work-location" placeholder="เช่น เชียงราย, เชียงใหม่, กทม."
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">เงินเดือน /
                                เบี้ยเลี้ยง</label>
                            <input type="text" id="post-salary-display"
                                placeholder="เช่น 25,000 - 35,000 หรือ วันละ 400 บาท"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">จำนวนที่รับ
                                (อัตรา)</label>
                            <input type="number" id="post-positions" min="1" value="1"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">สาขาวิชาที่เปิดรับ</label>
                            <input type="text" id="post-target-majors"
                                placeholder="เช่น วิทยาการคอมพิวเตอร์, เทคโนโลยีสารสนเทศ หรือ ทุกสาขา"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">วันปิดรับสมัคร
                                (ถ้ามี)</label>
                            <input type="date" id="post-deadline"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <!-- Remote Checkbox -->
                    <label class="flex items-center gap-2.5 cursor-pointer py-1">
                        <input type="checkbox" id="post-is-remote"
                            class="w-4 h-4 text-orange-600 rounded border-slate-300 focus:ring-orange-500">
                        <span class="text-xs text-slate-700 dark:text-slate-300 font-medium">สามารถทำงานจากที่บ้านได้ (Work
                            from Home / Remote)</span>
                    </label>

                    <!-- Description -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">รายละเอียดงาน &
                            หน้าที่ความรับผิดชอบ <span class="text-red-500">*</span></label>
                        <textarea id="post-description" required rows="3"
                            placeholder="ระบุขอบเขตงาน หน้าที่ความรับผิดชอบ และสิ่งที่นักศึกษาจะได้ลงมือทำ..."
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>

                    <!-- Qualifications -->
                    <div>
                        <label
                            class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">คุณสมบัติผู้สมัคร</label>
                        <textarea id="post-qualifications" rows="3"
                            placeholder="เช่น ชั้นปีที่เปิดรับ, ทักษะโปรแกรมมิ่ง, ภาษาอังกฤษ หรือเครื่องมือที่ใช้..."
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>

                    <!-- Benefits -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">สวัสดิการ &
                            สิ่งที่ได้รับ</label>
                        <textarea id="post-benefits" rows="2"
                            placeholder="เช่น เบี้ยเลี้ยงรายวัน, โน้ตบุ๊กสำหรับทำงาน, ประกันอุบัติเหตุ, โอกาสบรรจุงานหลังฝึกจบ..."
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500"></textarea>
                    </div>
                </div>

                <!-- Submit Button (5-Tier Responsive: Mobile Full Width, Tablet/Desktop Inline) -->
                <div
                    class="pt-4 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5 sm:gap-3 border-t border-slate-100 dark:border-slate-700">
                    <button type="button" onclick="closeJobPostModal()"
                        class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50 dark:hover:bg-slate-700 text-center cursor-pointer">ยกเลิก</button>
                    <button type="submit" id="btn-submit-job"
                        class="w-full sm:w-auto justify-center px-6 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-bold shadow-md shadow-orange-600/30 flex items-center gap-1.5 transition-all cursor-pointer">
                        <i class="ph-bold ph-paper-plane-tilt"></i>
                        <span>ส่งประกาศรับสมัครงาน</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>

<!-- ================= MODAL: EMPLOYER AUTHENTICATION (Login & Register) ================= -->
<div id="modal-employer-auth"
    class="fixed inset-0 z-[10000] flex items-center justify-center p-2 sm:p-4 md:p-6 bg-slate-900/75 hidden opacity-0 transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl max-w-xl w-full max-h-[92vh] sm:max-h-[90vh] overflow-y-auto p-4 sm:p-6 md:p-8 shadow-2xl border border-slate-200 dark:border-slate-700 scale-95 transition-transform duration-200"
        id="modal-employer-auth-box">
        <!-- Header -->
        <div
            class="flex items-center justify-between pb-3.5 sm:pb-4 border-b border-slate-100 dark:border-slate-700 mb-4 sm:mb-6">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div
                    class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-100 dark:bg-orange-900/40 text-[#f15927] flex items-center justify-center text-lg sm:text-xl shrink-0">
                    <i class="ph-bold ph-buildings"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white">ระบบสมาชิกสถานประกอบการ
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">
                        สำหรับบริษัทและหน่วยงานที่ต้องการฝากประกาศงาน & สหกิจศึกษา</p>
                </div>
            </div>
            <button type="button" onclick="closeEmployerAuthModal()"
                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-500 hover:text-slate-700 flex items-center justify-center transition-all cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Segmented Tab Navigation -->
        <div
            class="flex rounded-xl bg-slate-100 dark:bg-slate-900/60 p-1 mb-5 border border-slate-200/80 dark:border-slate-700/60">
            <button type="button" id="tab-btn-emp-login" onclick="switchEmployerAuthTab('login')"
                class="flex-1 py-2 px-3 rounded-lg text-xs sm:text-sm font-bold transition-all text-center flex items-center justify-center gap-1.5 bg-white dark:bg-slate-800 text-[#f15927] shadow-sm cursor-pointer">
                <i class="ph-bold ph-sign-in text-base"></i>
                <span>เข้าสู่ระบบ</span><span class="hidden sm:inline"> (Sign In)</span>
            </button>
            <button type="button" id="tab-btn-emp-register" onclick="switchEmployerAuthTab('register')"
                class="flex-1 py-2 px-3 rounded-lg text-xs sm:text-sm font-bold transition-all text-center flex items-center justify-center gap-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white cursor-pointer">
                <i class="ph-bold ph-user-plus text-base"></i>
                <span>สมัครสมาชิกใหม่</span><span class="hidden sm:inline"> (Register)</span>
            </button>
        </div>

        <!-- TAB 1: LOGIN FORM -->
        <div id="tab-pane-emp-login" class="space-y-4">
            <div
                class="p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200/60 dark:border-amber-800/40 text-[11px] sm:text-xs text-amber-800 dark:text-amber-300 flex items-start gap-2">
                <i class="ph-bold ph-info text-amber-600 text-sm sm:text-base mt-0.5 shrink-0"></i>
                <span>เข้าสู่ระบบด้วยอีเมลและรหัสผ่าน เพื่อฝากประกาศงาน แก้ไข
                    หรือจัดการสถานะการรับสมัครของบริษัทท่าน</span>
            </div>

            <form id="form-emp-login" onsubmit="handleEmployerLogin(event)" class="space-y-4">
                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        อีเมลสถานประกอบการ <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <div
                            class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="ph-bold ph-envelope text-sm"></i>
                        </div>
                        <input type="email" id="emp-login-email" required placeholder="เช่น hr@yourcompany.com"
                            class="w-full pl-9 pr-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-orange-500">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                        รหัสผ่าน <span class="text-red-500">*</span>
                    </label>
                    <div class="relative">
                        <div
                            class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                            <i class="ph-bold ph-lock-key text-sm"></i>
                        </div>
                        <input type="password" id="emp-login-password" required placeholder="กรอกรหัสผ่านของท่าน"
                            class="w-full pl-9 pr-10 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs sm:text-sm focus:outline-none focus:border-orange-500">
                        <button type="button" onclick="togglePasswordVisibility('emp-login-password', this)"
                            class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer">
                            <i class="ph-bold ph-eye text-sm"></i>
                        </button>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" id="btn-emp-login"
                        class="w-full py-2.5 sm:py-3 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-xs sm:text-sm transition-all shadow-lg shadow-orange-600/30 flex items-center justify-center gap-2 cursor-pointer">
                        <i class="ph-bold ph-sign-in text-base"></i>
                        <span>เข้าสู่ระบบสถานประกอบการ</span>
                    </button>
                </div>

                <div class="text-center pt-2 border-t border-slate-100 dark:border-slate-700">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        ยังไม่มีบัญชีสถานประกอบการ?
                        <button type="button" onclick="switchEmployerAuthTab('register')"
                            class="text-[#f15927] hover:underline font-bold ml-1 cursor-pointer">สมัครสมาชิกที่นี่</button>
                    </p>
                </div>
            </form>
        </div>

        <!-- TAB 2: REGISTER FORM -->
        <div id="tab-pane-emp-register" class="space-y-4 hidden">
            <div
                class="p-3.5 rounded-xl bg-orange-50/60 dark:bg-orange-950/20 border border-orange-200/60 dark:border-orange-800/40 text-[11px] sm:text-xs text-orange-900 dark:text-orange-200 flex items-start gap-2">
                <i class="ph-bold ph-sparkle text-[#f15927] text-sm sm:text-base mt-0.5 shrink-0"></i>
                <span>กรอกข้อมูลสถานประกอบการเพียงครั้งเดียว
                    ระบบจะจำข้อมูลบริษัทของท่านและอนุญาตให้ฝากประกาศงานได้ทันที</span>
            </div>

            <form id="form-emp-register" onsubmit="handleEmployerRegister(event)" class="space-y-4">
                <!-- Group 1: Company Info -->
                <div class="space-y-3">
                    <h4
                        class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-1.5 pb-1 border-b border-slate-100 dark:border-slate-700">
                        <i class="ph-bold ph-buildings text-[#f15927]"></i> ข้อมูลสถานประกอบการ
                    </h4>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            ชื่อสถานประกอบการ / บริษัท / ร้านค้า <span class="text-red-500">*</span>
                        </label>
                        <input type="text" id="emp-reg-company-name" required
                            placeholder="เช่น บจก. เชียงราย ดิจิทัล ซิสเต็มส์, โรงแรมเฮอริเทจ"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ประเภทธุรกิจ</label>
                            <select id="emp-reg-business-type"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                                <option value="ไอทีและซอฟต์แวร์">ไอที / ซอฟต์แวร์ / คลาวด์</option>
                                <option value="มีเดียและดิจิทัลคอนเทนต์">ดิจิทัลมีเดีย / ออกแบบ / คอนเทนต์</option>
                                <option value="การตลาดและอีคอมเมิร์ซ">การตลาดดิจิทัล / อีคอมเมิร์ซ</option>
                                <option value="โทรคมนาคมและเครือข่าย">โทรคมนาคม / เน็ตเวิร์ก / ฮาร์ดแวร์</option>
                                <option value="โรงแรมและการท่องเที่ยว">โรงแรม / รีสอร์ต / ท่องเที่ยว</option>
                                <option value="การเงินและธนาคาร">การเงิน / ธนาคาร / ฟินเทค</option>
                                <option value="การศึกษาและวิจัย">การศึกษา / วิจัย / ฝึกอบรม</option>
                                <option value="โรงพยาบาลและสาธารณสุข">โรงพยาบาล / สาธารณสุข</option>
                                <option value="หน่วยงานภาครัฐ/รัฐวิสาหกิจ">หน่วยงานภาครัฐ / รัฐวิสาหกิจ</option>
                                <option value="อื่นๆ">อื่นๆ</option>
                            </select>
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">จังหวัดที่ตั้ง</label>
                            <input type="text" id="emp-reg-province" placeholder="เช่น เชียงราย, เชียงใหม่, กรุงเทพฯ"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">เว็บไซต์ / แฟนเพจ
                            (ถ้ามี)</label>
                        <input type="url" id="emp-reg-website" placeholder="https://www.yourcompany.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                    </div>
                </div>

                <!-- Group 2: Contact Person -->
                <div class="space-y-3 pt-2">
                    <h4
                        class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-1.5 pb-1 border-b border-slate-100 dark:border-slate-700">
                        <i class="ph-bold ph-user text-[#f15927]"></i> ข้อมูลผู้ติดต่อ / ประสานงาน
                    </h4>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                ชื่อ-นามสกุล ผู้ติดต่อ <span class="text-red-500">*</span>
                            </label>
                            <input type="text" id="emp-reg-contact-name" required placeholder="เช่น คุณสมศักดิ์ มั่นคง"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label
                                class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">ตำแหน่งในองค์กร</label>
                            <input type="text" id="emp-reg-contact-position"
                                placeholder="เช่น ผู้จัดการฝ่าย HR, ผู้จัดการทั่วไป"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            เบอร์โทรศัพท์ติดต่อ <span class="text-red-500">*</span>
                        </label>
                        <input type="tel" id="emp-reg-phone" required placeholder="เช่น 053-123456, 081-234-5678"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                    </div>
                </div>

                <!-- Group 3: Account Credentials -->
                <div class="space-y-3 pt-2">
                    <h4
                        class="text-xs font-bold text-slate-800 dark:text-white uppercase tracking-wider flex items-center gap-1.5 pb-1 border-b border-slate-100 dark:border-slate-700">
                        <i class="ph-bold ph-key text-[#f15927]"></i> บัญชีเข้าสู่ระบบและความปลอดภัย
                    </h4>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                            อีเมลสำหรับเข้าสู่ระบบ <span class="text-red-500">*</span>
                        </label>
                        <input type="email" id="emp-reg-email" required placeholder="เช่น hr@yourcompany.com"
                            class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                กำหนดรหัสผ่าน (ขั้นต่ำ 6 ตัว) <span class="text-red-500">*</span>
                            </label>
                            <input type="password" id="emp-reg-password" required minlength="6"
                                placeholder="รหัสผ่านอย่างน้อย 6 ตัว"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 dark:text-slate-300 mb-1">
                                ยืนยันรหัสผ่าน <span class="text-red-500">*</span>
                            </label>
                            <input type="password" id="emp-reg-confirm-password" required minlength="6"
                                placeholder="พิมพ์รหัสผ่านซ้ำอีกครั้ง"
                                class="w-full px-3.5 py-2.5 bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-slate-800 dark:text-white text-xs focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                </div>

                <!-- Anti-Bot Honeypot -->
                <div style="display:none !important;" aria-hidden="true">
                    <input type="text" id="emp-reg-website-url" name="website_url" value="" tabindex="-1" autocomplete="off">
                </div>

                <!-- ยืนยันความเป็นมนุษย์ (Human Verification / CAPTCHA) -->
                <div class="p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-slate-50 dark:bg-slate-900 border border-slate-200 dark:border-slate-700 space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="flex items-center gap-1.5 text-xs font-bold text-slate-700 dark:text-slate-300">
                            <i class="ph-bold ph-shield-check text-[#f15927] text-sm sm:text-base"></i>
                            <span>ยืนยันความเป็นมนุษย์ <span class="text-red-500">*</span></span>
                        </label>
                        <span class="text-[10px] sm:text-[11px] text-[#f15927] font-semibold bg-orange-100/60 dark:bg-orange-950/40 px-2 py-0.5 rounded-full border border-orange-200 dark:border-orange-900/50">
                            คำนวณผลลัพธ์ในภาพ
                        </span>
                    </div>
                    <div class="flex flex-col sm:flex-row items-center gap-2.5">
                        <div class="relative group w-full sm:w-auto flex-shrink-0">
                            <div class="w-full sm:w-44 h-11 bg-white dark:bg-slate-800 rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-inner flex items-center justify-center p-1">
                                <img src="admin/captcha.php" id="empRegCaptchaImage" alt="CAPTCHA"
                                     class="w-full h-full object-fill rounded-lg cursor-pointer hover:opacity-85 transition-opacity mix-blend-multiply filter contrast-125"
                                     title="คลิกเพื่อเปลี่ยนโจทย์คำนวณใหม่"
                                     onclick="refreshEmployerCaptcha()">
                            </div>
                            <button type="button" onclick="refreshEmployerCaptcha()"
                                    title="เปลี่ยนโจทย์คำนวณ"
                                    class="absolute -right-2 -top-2 w-6 h-6 bg-white dark:bg-slate-800 text-[#f15927] rounded-full border border-slate-200 dark:border-slate-700 flex items-center justify-center shadow-md transition-transform hover:rotate-180 duration-500 hover:scale-110">
                                <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                            </button>
                        </div>
                        <div class="w-full flex-1 relative group">
                            <i class="ph-bold ph-math-operations absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-[#f15927] transition-colors text-base"></i>
                            <input type="number" id="emp-reg-captcha" required
                                   class="w-full h-11 pl-9 pr-3.5 text-center text-base font-bold bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 focus:border-orange-500 rounded-xl text-slate-800 dark:text-white placeholder:text-slate-400 placeholder:text-xs placeholder:font-normal focus:outline-none transition-all"
                                   placeholder="กรอกผลลัพธ์ตัวเลข..."
                                   autocomplete="off">
                        </div>
                    </div>
                </div>

                <div class="pt-2">
                    <button type="submit" id="btn-emp-reg"
                        class="w-full py-2.5 sm:py-3 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-xs sm:text-sm transition-all shadow-lg shadow-orange-600/30 flex items-center justify-center gap-2 cursor-pointer">
                        <i class="ph-bold ph-check-circle text-base"></i>
                        <span>ยืนยันการสมัครสมาชิกสถานประกอบการ</span>
                    </button>
                </div>

                <div class="text-center pt-2 border-t border-slate-100 dark:border-slate-700">
                    <p class="text-xs text-slate-500 dark:text-slate-400">
                        มีบัญชีอยู่แล้ว?
                        <button type="button" onclick="switchEmployerAuthTab('login')"
                            class="text-[#f15927] hover:underline font-bold ml-1 cursor-pointer">เข้าสู่ระบบที่นี่</button>
                    </p>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- ================= MODAL: EMPLOYER MY JOBS MANAGEMENT ================= -->
<div id="modal-employer-my-jobs"
    class="fixed inset-0 z-[10000] flex items-center justify-center p-2 sm:p-4 md:p-6 bg-slate-900/75 hidden opacity-0 transition-opacity duration-200">
    <div class="bg-white dark:bg-slate-800 rounded-2xl sm:rounded-3xl max-w-3xl lg:max-w-4xl w-full max-h-[92vh] sm:max-h-[90vh] overflow-y-auto p-4 sm:p-6 md:p-8 shadow-2xl border border-slate-200 dark:border-slate-700 scale-95 transition-transform duration-200"
        id="modal-employer-my-jobs-box">
        <!-- Header -->
        <div
            class="flex items-center justify-between pb-3.5 sm:pb-4 border-b border-slate-100 dark:border-slate-700 mb-4 sm:mb-6">
            <div class="flex items-center gap-2.5 sm:gap-3">
                <div
                    class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-100 dark:bg-orange-900/40 text-[#f15927] flex items-center justify-center text-lg sm:text-xl shrink-0">
                    <i class="ph-bold ph-files"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800 dark:text-white">จัดการประกาศรับสมัครงาน &
                        ฝึกงานของฉัน</h3>
                    <p class="text-[11px] sm:text-xs text-slate-500 dark:text-slate-400">สถานประกอบการ: <strong
                            id="my-jobs-company-name" class="text-slate-700 dark:text-slate-200">-</strong></p>
                </div>
            </div>
            <button type="button" onclick="closeMyJobsModal()"
                class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-500 hover:text-slate-700 flex items-center justify-center transition-all cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Summary & Action Bar -->
        <div
            class="flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-900/60 border border-slate-200/80 dark:border-slate-700 mb-5">
            <div class="flex items-center gap-2 text-xs">
                <span
                    class="px-2.5 py-1 rounded-lg bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-300 font-semibold border border-slate-200 dark:border-slate-700 shadow-2xs">
                    ทั้งหมด: <span id="my-jobs-count-total" class="font-bold text-[#f15927]">0</span>
                </span>
                <span
                    class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-semibold border border-emerald-200/60 dark:border-emerald-800/40">
                    เปิดรับสมัคร: <span id="my-jobs-count-active" class="font-bold">0</span>
                </span>
                <span
                    class="px-2.5 py-1 rounded-lg bg-slate-200/70 dark:bg-slate-800 text-slate-600 dark:text-slate-400 font-semibold">
                    ปิดรับสมัคร: <span id="my-jobs-count-closed" class="font-bold">0</span>
                </span>
            </div>
            <button type="button" onclick="closeMyJobsModal(); openJobPostModal();"
                class="px-4 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold shadow-md shadow-orange-600/30 flex items-center justify-center gap-1.5 transition-all cursor-pointer">
                <i class="ph-bold ph-plus-circle text-base"></i>
                <span>ฝากประกาศงานใหม่</span>
            </button>
        </div>

        <!-- Jobs List Container -->
        <div id="my-jobs-list-container" class="space-y-3">
            <div class="py-12 text-center text-slate-400">
                <i class="ph-bold ph-spinner animate-spin text-2xl text-[#f15927] mb-2"></i>
                <p class="text-xs">กำลังโหลดรายการประกาศงานของท่าน...</p>
            </div>
        </div>
    </div>
</div>

<!-- ================= JAVASCRIPT ================= -->
<script>
    window.isJobsPostActive = <?= json_encode((bool) $isJobsPostActive) ?>;
    window.isAdminPreview = <?= json_encode((bool) $isAdminPreview) ?>;
    window.isAdmin = <?= json_encode((bool) $isAdmin) ?>;
    window.employerUser = <?= json_encode($employerSessionData, JSON_UNESCAPED_UNICODE) ?>;

    let currentJobPage = 1;
    let jobDebounceTimer = null;
    let activeJobType = '';
    let activeIsRemote = null;
    let activeAlumniOnly = 0;
    let currentJobViewMode = localStorage.getItem('digit_jobs_view_mode') || 'list';
    let currentJobsCache = [];

    function setJobViewMode(mode, triggerRender = true) {
        currentJobViewMode = mode;
        try {
            localStorage.setItem('digit_jobs_view_mode', mode);
        } catch (e) { }

        const btnList = document.getElementById('btn-job-view-list');
        const btnGrid = document.getElementById('btn-job-view-grid');
        const grid = document.getElementById('jobs-grid');

        const activeBtnCls = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 bg-white dark:bg-slate-700 text-slate-900 dark:text-white shadow-xs transition-all cursor-pointer";
        const inactiveBtnCls = "px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-white transition-all cursor-pointer";

        if (mode === 'list') {
            if (btnList) {
                btnList.className = activeBtnCls;
                const icon = btnList.querySelector('i');
                if (icon) icon.className = "ph-bold ph-list-dashes text-sm text-[#f15927]";
            }
            if (btnGrid) {
                btnGrid.className = inactiveBtnCls;
                const icon = btnGrid.querySelector('i');
                if (icon) icon.className = "ph-bold ph-squares-four text-sm";
            }
            if (grid) {
                grid.className = "space-y-3 sm:space-y-3.5 mb-10";
            }
        } else {
            if (btnGrid) {
                btnGrid.className = activeBtnCls;
                const icon = btnGrid.querySelector('i');
                if (icon) icon.className = "ph-bold ph-squares-four text-sm text-[#f15927]";
            }
            if (btnList) {
                btnList.className = inactiveBtnCls;
                const icon = btnList.querySelector('i');
                if (icon) icon.className = "ph-bold ph-list-dashes text-sm";
            }
            if (grid) {
                grid.className = "grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4 sm:gap-5 2xl:gap-6 mb-10";
            }
        }

        if (triggerRender && Array.isArray(currentJobsCache) && currentJobsCache.length > 0) {
            if (grid) {
                grid.innerHTML = currentJobsCache.map(j => (currentJobViewMode === 'list' ? renderJobRow(j) : renderJobCard(j))).join('');
            }
        }
    }

    // ================= INTERNSHIP DIRECTORY JAVASCRIPT =================
    let currentInternshipPage = 1;
    let internDebounceTimer = null;
    let internOnlyMou = false;
    let currentHubTab = 'jobs';
    let hasLoadedInternships = false;

    // Mobile Hub Switcher & Dynamic Hint Map
    const jobsInfoMap = {
        'jobs': {
            badge: 'ตำแหน่งงานเปิดรับ',
            badgeClass: 'bg-orange-100 text-[#f15927] dark:bg-orange-950/60 dark:text-orange-300',
            meta: 'พร้อมยื่นใบสมัคร',
            desc: 'ตำแหน่งงานประจำ งานพาร์ทไทม์ และโควตานักศึกษาฝึกงานจากบริษัทพันธมิตรที่พร้อมรับสมัคร'
        },
        'internships': {
            badge: 'สถานประกอบการฝึกงาน',
            badgeClass: 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300',
            meta: 'MOU & พันธมิตร',
            desc: 'ฐานข้อมูลหน่วยงานและสถานประกอบการที่ลงนามความร่วมมือ (MOU) เปิดรับนักศึกษาฝึกประสบการณ์วิชาชีพ'
        },
        'alumni': {
            badge: 'ทำเนียบศิษย์เก่า',
            badgeClass: 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300',
            meta: 'เครือข่ายรุ่นพี่',
            desc: 'เข้าสู่หน้าทำเนียบศิษย์เก่า ค้นหาคอนเนกชันและข้อมูลรุ่นพี่ตามสาขาและบริษัทชั้นนำ'
        }
    };

    function onMobileJobsTabChange(tabName) {
        if (tabName === 'alumni') {
            window.location.href = 'alumni.php';
            return;
        }
        switchHubTab(tabName);
    }

    function updateJobsHint(tabName) {
        const info = jobsInfoMap[tabName] || jobsInfoMap['jobs'];
        const badge = document.getElementById('mobileJobsBadge');
        const meta = document.getElementById('mobileJobsMeta');
        const desc = document.getElementById('mobileJobsDesc');
        const sel = document.getElementById('mobileJobsTabSelect');

        if (badge) {
            badge.textContent = info.badge;
            badge.className = `text-[10px] font-bold px-2 py-0.5 rounded-md ${info.badgeClass}`;
        }
        if (meta) {
            if (tabName === 'jobs') {
                const countBadge = document.getElementById('hub-badge-jobs-count');
                if (countBadge && countBadge.textContent && countBadge.textContent !== '-') {
                    meta.textContent = `${countBadge.textContent} ตำแหน่งเปิดรับ`;
                } else {
                    meta.textContent = info.meta;
                }
            } else if (tabName === 'internships') {
                const countBadge = document.getElementById('hub-badge-internships-count');
                if (countBadge && countBadge.textContent && countBadge.textContent !== '-') {
                    meta.textContent = `${countBadge.textContent} แห่งในเครือข่าย`;
                } else {
                    meta.textContent = info.meta;
                }
            } else {
                meta.textContent = info.meta;
            }
        }
        if (desc) desc.textContent = info.desc;
        if (sel && sel.value !== tabName && tabName !== 'alumni') {
            sel.value = tabName;
        }
    }

    function switchHubTab(tabName) {
        currentHubTab = tabName;
        const btnJobs = document.getElementById('hub-tab-btn-jobs');
        const btnIntern = document.getElementById('hub-tab-btn-internships');
        const paneJobs = document.getElementById('hub-pane-jobs');
        const paneIntern = document.getElementById('hub-pane-internships');

        if (tabName === 'jobs') {
            if (btnJobs) btnJobs.className = 'flex-1 sm:flex-initial px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2 bg-white dark:bg-slate-700 text-[#f15927] shadow-sm cursor-pointer';
            if (btnIntern) btnIntern.className = 'flex-1 sm:flex-initial px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white cursor-pointer';
            if (paneJobs) paneJobs.classList.remove('hidden');
            if (paneIntern) paneIntern.classList.add('hidden');
        } else {
            if (btnIntern) btnIntern.className = 'flex-1 sm:flex-initial px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-2 bg-white dark:bg-slate-700 text-[#f15927] shadow-sm cursor-pointer';
            if (btnJobs) btnJobs.className = 'flex-1 sm:flex-initial px-4 sm:px-5 py-2.5 rounded-xl text-xs sm:text-sm font-semibold transition-all flex items-center justify-center gap-2 text-slate-600 dark:text-slate-300 hover:text-slate-900 dark:hover:text-white cursor-pointer';
            if (paneJobs) paneJobs.classList.add('hidden');
            if (paneIntern) paneIntern.classList.remove('hidden');

            if (!hasLoadedInternships) {
                fetchInternshipPlaces(1);
                hasLoadedInternships = true;
            }
        }

        // Keep mobile dropdown & dynamic hint in sync
        updateJobsHint(tabName);
    }

    function debounceInternshipSearch() {
        clearTimeout(internDebounceTimer);
        internDebounceTimer = setTimeout(() => {
            fetchInternshipPlaces(1);
        }, 350);
    }

    function toggleInternshipMouFilter() {
        internOnlyMou = !internOnlyMou;
        const btn = document.getElementById('intern-btn-mou-toggle');
        const badge = document.getElementById('intern-active-mou-badge');
        if (internOnlyMou) {
            if (btn) {
                btn.classList.add('bg-blue-600', 'text-white', 'border-blue-600');
                btn.classList.remove('bg-slate-100', 'text-slate-700', 'border-slate-200');
            }
            if (badge) {
                badge.classList.remove('hidden');
                badge.classList.add('inline-flex');
            }
        } else {
            if (btn) {
                btn.classList.remove('bg-blue-600', 'text-white', 'border-blue-600');
                btn.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-200');
            }
            if (badge) {
                badge.classList.add('hidden');
                badge.classList.remove('inline-flex');
            }
        }
        fetchInternshipPlaces(1);
    }

    function resetInternshipFilters() {
        const s = document.getElementById('intern-filter-search');
        const m = document.getElementById('intern-filter-major');
        const y = document.getElementById('intern-filter-year');
        const t = document.getElementById('intern-filter-type');
        if (s) s.value = '';
        if (m) m.value = '';
        if (y) y.value = '';
        if (t) t.value = '';
        internOnlyMou = false;
        const btn = document.getElementById('intern-btn-mou-toggle');
        const badge = document.getElementById('intern-active-mou-badge');
        if (btn) {
            btn.classList.remove('bg-blue-600', 'text-white', 'border-blue-600');
            btn.classList.add('bg-slate-100', 'text-slate-700', 'border-slate-200');
        }
        if (badge) {
            badge.classList.add('hidden');
            badge.classList.remove('inline-flex');
        }
        fetchInternshipPlaces(1);
    }

    async function fetchInternshipPlaces(page = 1) {
        currentInternshipPage = page;
        const grid = document.getElementById('internship-grid');
        const resultsCount = document.getElementById('intern-results-count');
        if (!grid) return;

        // Skeleton loader
        grid.innerHTML = Array(6).fill(0).map(() => `
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200/80 dark:border-slate-700/80 animate-pulse space-y-3">
            <div class="flex items-center gap-3">
                <div class="w-11 h-11 bg-slate-200 dark:bg-slate-700 rounded-xl"></div>
                <div class="flex-1 space-y-2">
                    <div class="h-4 bg-slate-300 dark:bg-slate-600 rounded w-3/4"></div>
                    <div class="h-3 bg-slate-200 dark:bg-slate-700 rounded w-1/2"></div>
                </div>
            </div>
            <div class="h-3 bg-slate-100 dark:bg-slate-700/60 rounded w-full"></div>
            <div class="h-8 bg-slate-200 dark:bg-slate-700 rounded-xl w-full"></div>
        </div>
    `).join('');

        const search = document.getElementById('intern-filter-search')?.value || '';
        const major = document.getElementById('intern-filter-major')?.value || '';
        const year = document.getElementById('intern-filter-year')?.value || '';
        const type = document.getElementById('intern-filter-type')?.value || '';

        const params = new URLSearchParams({
            action: 'getInternshipPlaces',
            page: page,
            limit: 12,
            search: search,
            major: major,
            year: year,
            type: type
        });
        if (internOnlyMou) {
            params.append('has_mou', '1');
        }

        try {
            const res = await fetch(`api/index.php?${params.toString()}`);
            let json;
            const text = await res.text();
            try {
                json = JSON.parse(text);
            } catch (parseErr) {
                console.error("Non-JSON API response:", text);
                grid.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500 text-sm">การตอบกลับจากเซิร์ฟเวอร์ไม่ถูกต้อง (${res.status}): ${text.substring(0, 120).replace(/<[^>]+>/g, '')}</div>`;
                return;
            }

            if (json.success) {
                // Update stats
                if (json.stats) {
                    const elComp = document.getElementById('intern-kpi-companies');
                    const elStud = document.getElementById('intern-kpi-students');
                    const elMou = document.getElementById('intern-kpi-mou');
                    const elProv = document.getElementById('intern-kpi-provinces');
                    const elBadge = document.getElementById('hub-badge-internships-count');

                    if (elComp) elComp.textContent = Number(json.stats.total_companies || 0).toLocaleString();
                    if (elStud) elStud.textContent = Number(json.stats.total_students || 0).toLocaleString();
                    if (elMou) elMou.textContent = Number(json.stats.total_mou || 0).toLocaleString();
                    if (elProv) elProv.textContent = Number(json.stats.total_provinces || 0).toLocaleString();
                    if (elBadge) elBadge.textContent = Number(json.stats.total_companies || 0).toLocaleString();
                }

                // Populate Year dropdown if empty
                const yearSelect = document.getElementById('intern-filter-year');
                if (yearSelect && yearSelect.options.length <= 1 && json.filters?.years) {
                    json.filters.years.forEach(y => {
                        const opt = document.createElement('option');
                        opt.value = y;
                        opt.textContent = `ปีการศึกษา ${y}`;
                        yearSelect.appendChild(opt);
                    });
                }

                if (resultsCount) {
                    resultsCount.textContent = (json.pagination?.total || 0).toLocaleString();
                }

                if (!json.data || json.data.length === 0) {
                    grid.innerHTML = `
                    <div class="col-span-full py-14 text-center bg-white dark:bg-slate-800 rounded-2xl border border-slate-200 dark:border-slate-700">
                        <div class="w-16 h-16 rounded-2xl bg-orange-50 dark:bg-orange-950/40 text-orange-500 mx-auto flex items-center justify-center text-3xl mb-3">
                            <i class="ph-bold ph-magnifying-glass"></i>
                        </div>
                        <h4 class="text-base font-bold text-slate-800 dark:text-white mb-1">ไม่พบข้อมูลสถานประกอบการที่ตรงกับเงื่อนไข</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto mb-4">ลองปรับคำค้นหา หรือเลือกดูทุกสาขาวิชาและปีการศึกษา</p>
                        <button type="button" onclick="resetInternshipFilters()" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-200 rounded-xl text-xs font-semibold cursor-pointer">
                            ล้างตัวกรองทั้งหมด
                        </button>
                    </div>
                `;
                    const pag = document.getElementById('internship-pagination');
                    if (pag) pag.innerHTML = '';
                    return;
                }

                grid.innerHTML = json.data.map(renderInternshipCard).join('');
                renderInternshipPagination(json.pagination);
            } else {
                grid.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500 text-sm">${json.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล'}</div>`;
            }
        } catch (err) {
            console.error(err);
            grid.innerHTML = `<div class="col-span-full py-8 text-center text-rose-500 text-sm">ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้</div>`;
        }
    }

    function renderInternshipCard(item) {
        const isCoop = item.internship_type === 'coop';
        const typeLabel = isCoop ? 'สหกิจศึกษา (Co-op)' : 'ฝึกงานทั่วไป (Internship)';
        const typeBadgeClass = isCoop
            ? 'bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 border-blue-200 dark:border-blue-800/60'
            : 'bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/60';

        const mouBadge = item.has_mou == 1
            ? `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-bold bg-amber-50 dark:bg-amber-950/40 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/60 shrink-0">
             <i class="ph-bold ph-handshake text-xs"></i> <span>MOU พันธมิตร</span>
           </span>`
            : '';

        const firstLetter = (item.company_name || 'C').charAt(0).toUpperCase();

        const websiteBtn = item.website
            ? `<a href="${item.website}" target="_blank" rel="noopener noreferrer" class="px-2.5 py-1 rounded-lg bg-slate-100 hover:bg-slate-200 dark:bg-slate-700 text-slate-700 dark:text-slate-300 text-[11px] font-medium transition-all inline-flex items-center gap-1 shrink-0">
             <span>เว็บไซต์</span> <i class="ph-bold ph-arrow-up-right text-[10px]"></i>
           </a>`
            : '';

        return `
        <div class="bg-white dark:bg-slate-800 rounded-2xl p-5 border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow-md hover:border-orange-300 dark:hover:border-orange-500/50 transition-all flex flex-col justify-between">
            <div>
                <!-- Top Row: Icon, Name & MOU -->
                <div class="flex items-start gap-3 mb-3">
                    <div class="w-11 h-11 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-orange-600 dark:text-orange-400 flex items-center justify-center font-black text-lg shrink-0 border border-orange-200/60 dark:border-orange-800/40">
                        ${firstLetter}
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center gap-1.5 flex-wrap mb-1">
                            ${mouBadge}
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10px] font-semibold ${typeBadgeClass} border shrink-0">
                                ${typeLabel}
                            </span>
                        </div>
                        <h4 class="text-sm font-bold text-slate-900 dark:text-white leading-snug line-clamp-2" title="${escapeHtml(item.company_name)}">
                            ${escapeHtml(item.company_name)}
                        </h4>
                    </div>
                </div>

                <!-- Business Type & Location -->
                <div class="space-y-1.5 text-xs text-slate-600 dark:text-slate-300 mb-3.5">
                    ${item.business_type ? `
                    <div class="flex items-start gap-1.5">
                        <i class="ph-bold ph-briefcase text-slate-400 mt-0.5 shrink-0"></i>
                        <span class="line-clamp-1">${escapeHtml(item.business_type)}</span>
                    </div>` : ''}
                    <div class="flex items-center gap-1.5 text-slate-500 dark:text-slate-400 text-[11px]">
                        <i class="ph-bold ph-map-pin text-[#f15927] shrink-0"></i>
                        <span>${escapeHtml(item.province || 'เชียงราย')}</span>
                        <span class="text-slate-300 dark:text-slate-600">•</span>
                        <span>ปีการศึกษา ${escapeHtml(item.academic_year || '-')} (${escapeHtml(item.semester || '-')})</span>
                    </div>
                </div>

                <!-- Majors & Students Placement Chip -->
                <div class="p-2.5 rounded-xl bg-slate-50 dark:bg-slate-900/60 border border-slate-100 dark:border-slate-700/60 mb-3.5">
                    <div class="text-[10px] uppercase font-bold text-slate-400 tracking-wider mb-1 flex items-center justify-between">
                        <span>สาขาวิชาที่รองรับ</span>
                        <span class="text-emerald-600 dark:text-emerald-400 font-bold">${item.student_count || 1} อัตรา</span>
                    </div>
                    <div class="flex items-center gap-1.5 flex-wrap">
                        <span class="px-2 py-0.5 rounded-md bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 text-[11px] font-medium flex items-center gap-1">
                            <i class="ph-bold ph-graduation-cap text-orange-500"></i>
                            <span>${escapeHtml(item.major || 'ทุกสาขาวิชา')}</span>
                        </span>
                    </div>
                </div>

                ${item.notes ? `
                <p class="text-[11px] text-slate-500 dark:text-slate-400 italic line-clamp-2 mb-3">
                    "${escapeHtml(item.notes)}"
                </p>` : ''}
            </div>

            <!-- Footer: Contact & Website -->
            <div class="pt-2.5 border-t border-slate-100 dark:border-slate-700/60 flex items-center justify-between gap-2 text-xs">
                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">
                    ${item.contact_person ? `ผู้ดูแล: ${escapeHtml(item.contact_person)}` : 'สถานประกอบการพันธมิตร'}
                </div>
                ${websiteBtn}
            </div>
        </div>
    `;
    }

    function renderInternshipPagination(pagination) {
        const container = document.getElementById('internship-pagination');
        if (!container || !pagination || pagination.total_pages <= 1) {
            if (container) container.innerHTML = '';
            return;
        }

        const { page, total_pages } = pagination;
        let html = `
        <button type="button" onclick="fetchInternshipPlaces(${page - 1})" ${page <= 1 ? 'disabled class="opacity-40 cursor-not-allowed"' : 'class="cursor-pointer hover:bg-slate-200 dark:hover:bg-slate-700"'} class="w-9 h-9 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center transition-all">
            <i class="ph-bold ph-caret-left"></i>
        </button>
    `;

        for (let i = 1; i <= total_pages; i++) {
            if (i === 1 || i === total_pages || (i >= page - 1 && i <= page + 1)) {
                const active = i === page;
                html += `
                <button type="button" onclick="fetchInternshipPlaces(${i})" class="w-9 h-9 rounded-xl font-bold text-xs transition-all cursor-pointer ${active ? 'bg-[#f15927] text-white shadow-sm' : 'bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700'}">
                    ${i}
                </button>
            `;
            } else if (i === page - 2 || i === page + 2) {
                html += `<span class="px-1 text-slate-400">...</span>`;
            }
        }

        html += `
        <button type="button" onclick="fetchInternshipPlaces(${page + 1})" ${page >= total_pages ? 'disabled class="opacity-40 cursor-not-allowed"' : 'class="cursor-pointer hover:bg-slate-200 dark:hover:bg-slate-700"'} class="w-9 h-9 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center transition-all">
            <i class="ph-bold ph-caret-right"></i>
        </button>
    `;

        container.innerHTML = html;
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const qSearch = urlParams.get('search');
        const qAlumni = urlParams.get('alumni_only');
        const qView = urlParams.get('view');
        const qTab = urlParams.get('tab');

        if (qView === 'grid' || qView === 'list') {
            currentJobViewMode = qView;
        }

        if (qSearch) {
            document.getElementById('filter-search').value = qSearch;
        }
        if (qAlumni === '1') {
            activeAlumniOnly = 1;
            const chipAlumni = document.getElementById('chip-alumni');
            if (chipAlumni) {
                chipAlumni.className = "shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border border-amber-500 bg-amber-500 text-white font-bold text-xs shadow-md shadow-amber-500/20";
            }
        }

        const qAuth = urlParams.get('employer_auth');
        if (qAuth === 'login' || qAuth === 'register') {
            setTimeout(() => openEmployerAuthModal(qAuth), 200);
        }
        const qMyJobs = urlParams.get('my_jobs');
        if (qMyJobs === '1') {
            setTimeout(() => openMyJobsModal(), 200);
        }

        setJobViewMode(currentJobViewMode, false);
        fetchJobStats();
        fetchJobList(1);

        // Initial preload for internship count
        fetch('api/index.php?action=getInternshipPlaces&limit=1')
            .then(r => r.json())
            .then(j => {
                if (j.success && j.stats) {
                    const elBadge = document.getElementById('hub-badge-internships-count');
                    if (elBadge) elBadge.textContent = Number(j.stats.total_companies || 0).toLocaleString();
                    if (currentHubTab === 'internships') updateJobsHint('internships');
                }
            }).catch(() => { });

        // Check if initial tab is internships
        if (qTab === 'internships') {
            switchHubTab('internships');
        } else {
            updateJobsHint('jobs');
        }
    });

    function scrollToJobList() {
        document.getElementById('job-search-section').scrollIntoView({ behavior: 'smooth' });
    }

    function openJobPostModal() {
        if (!window.isJobsPostActive && !window.isAdminPreview) {
            Swal.fire({
                title: 'ปิดรับฝากประกาศงานชั่วคราว',
                text: 'ขณะนี้ระบบปิดรับฝากประกาศงานใหม่จากสถานประกอบการชั่วคราว ขออภัยในความไม่สะดวกครับ',
                icon: 'info',
                confirmButtonColor: '#f15927'
            });
            return;
        }

        // Require Employer authentication before posting
        if (!window.employerUser && !window.isAdminPreview && !window.isAdmin) {
            Swal.fire({
                icon: 'info',
                title: 'เข้าสู่ระบบสถานประกอบการ',
                text: 'สำหรับสถานประกอบการที่ต้องการฝากประกาศงานหรือรับนักศึกษาฝึกงาน กรุณาเข้าสู่ระบบหรือสมัครสมาชิกก่อนดำเนินการครับ',
                showCancelButton: true,
                confirmButtonText: '<i class="ph-bold ph-sign-in"></i> เข้าสู่ระบบ / สมัครสมาชิก',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#f15927',
                customClass: { popup: 'rounded-2xl', confirmButton: 'px-5 py-2.5 rounded-xl font-bold' }
            }).then((result) => {
                if (result.isConfirmed) {
                    openEmployerAuthModal('login');
                }
            });
            return;
        }

        // Auto-prefill employer profile info if available
        if (window.employerUser) {
            const cmp = document.getElementById('post-company-name');
            const cnt = document.getElementById('post-contact-name');
            const eml = document.getElementById('post-contact-email');
            const phn = document.getElementById('post-contact-phone');
            if (cmp && !cmp.value) cmp.value = window.employerUser.company_name || '';
            if (cnt && !cnt.value) cnt.value = window.employerUser.contact_name || '';
            if (eml && !eml.value) eml.value = window.employerUser.email || '';
            if (phn && !phn.value) phn.value = window.employerUser.phone || '';
        }

        const modal = document.getElementById('modal-submit-job');
        const box = document.getElementById('modal-submit-job-box');
        if (!modal || !box) return;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            box.classList.remove('scale-95');
            box.classList.add('scale-100');
        }, 10);
    }

    function closeJobPostModal() {
        const modal = document.getElementById('modal-submit-job');
        const box = document.getElementById('modal-submit-job-box');
        modal.classList.add('opacity-0');
        box.classList.remove('scale-100');
        box.classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    function toggleQuickChip(type) {
        const typeSelect = document.getElementById('filter-job-type');
        const chipIntern = document.getElementById('chip-internship');
        const chipRemote = document.getElementById('chip-remote');
        const chipFulltime = document.getElementById('chip-fulltime');
        const chipAlumni = document.getElementById('chip-alumni');
        const baseChipCls = "shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs transition-all";

        if (type === 'remote') {
            if (activeIsRemote === 1) {
                activeIsRemote = null;
                chipRemote.className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-purple-400`;
            } else {
                activeIsRemote = 1;
                chipRemote.className = `${baseChipCls} border-purple-500 bg-purple-50 dark:bg-purple-950/40 text-purple-600 dark:text-purple-300 font-bold`;
            }
        } else if (type === 'internship') {
            if (typeSelect.value === 'internship') {
                typeSelect.value = '';
                chipIntern.className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-emerald-400`;
            } else {
                typeSelect.value = 'internship';
                chipIntern.className = `${baseChipCls} border-emerald-500 bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 dark:text-emerald-300 font-bold`;
                chipFulltime.className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-blue-400`;
            }
        } else if (type === 'fulltime') {
            if (typeSelect.value === 'fulltime') {
                typeSelect.value = '';
                chipFulltime.className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-blue-400`;
            } else {
                typeSelect.value = 'fulltime';
                chipFulltime.className = `${baseChipCls} border-blue-500 bg-blue-50 dark:bg-blue-950/40 text-blue-600 dark:text-blue-300 font-bold`;
                chipIntern.className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-emerald-400`;
            }
        } else if (type === 'alumni') {
            if (activeAlumniOnly === 1) {
                activeAlumniOnly = 0;
                if (chipAlumni) chipAlumni.className = `${baseChipCls} border-amber-300/80 dark:border-amber-700/80 bg-amber-50/60 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/40 font-semibold`;
            } else {
                activeAlumniOnly = 1;
                if (chipAlumni) chipAlumni.className = `${baseChipCls} border-amber-500 bg-amber-500 text-white font-bold shadow-md shadow-amber-500/20`;
            }
        }

        fetchJobList(1);
    }

    function resetJobFilters() {
        document.getElementById('filter-search').value = '';
        document.getElementById('filter-job-type').value = '';
        document.getElementById('filter-major').value = '';
        activeIsRemote = null;
        activeAlumniOnly = 0;
        const baseChipCls = "shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full border text-xs transition-all";

        document.getElementById('chip-internship').className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-emerald-400`;
        document.getElementById('chip-remote').className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-purple-400`;
        document.getElementById('chip-fulltime').className = `${baseChipCls} border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 hover:border-blue-400`;
        const chipAlumni = document.getElementById('chip-alumni');
        if (chipAlumni) chipAlumni.className = `${baseChipCls} border-amber-300/80 dark:border-amber-700/80 bg-amber-50/60 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 hover:bg-amber-100 dark:hover:bg-amber-900/40 font-semibold`;

        fetchJobList(1);
    }

    function debounceJobSearch() {
        clearTimeout(jobDebounceTimer);
        jobDebounceTimer = setTimeout(() => {
            fetchJobList(1);
        }, 350);
    }

    async function fetchJobStats() {
        try {
            const res = await fetch('api/index.php?action=getJobStats');
            const json = await res.json();
            if (json.success && json.stats) {
                document.getElementById('stat-total-jobs').textContent = Number(json.stats.total_jobs || 0).toLocaleString();
                document.getElementById('stat-total-internships').textContent = Number(json.stats.total_internships || 0).toLocaleString();
                document.getElementById('stat-total-companies').textContent = Number(json.stats.total_companies || 0).toLocaleString();
                document.getElementById('stat-total-remote').textContent = Number(json.stats.total_remote || 0).toLocaleString();
                const elAlumniCnt = document.getElementById('chip-alumni-count');
                if (elAlumniCnt && json.stats.total_alumni_jobs !== undefined) {
                    elAlumniCnt.textContent = Number(json.stats.total_alumni_jobs || 0).toLocaleString();
                }
                const elHubBadgeJobs = document.getElementById('hub-badge-jobs-count');
                if (elHubBadgeJobs && json.stats.total_jobs !== undefined) {
                    elHubBadgeJobs.textContent = Number(json.stats.total_jobs || 0).toLocaleString();
                    if (currentHubTab === 'jobs') updateJobsHint('jobs');
                }
            }
        } catch (e) {
            console.error("Error fetching job stats:", e);
        }
    }

    async function fetchJobList(page = 1) {
        currentJobPage = page;
        const grid = document.getElementById('jobs-grid');
        const resultsCount = document.getElementById('job-results-count');

        // Skeleton loader (5-Tier Responsive Skeleton)
        if (currentJobViewMode === 'list') {
            grid.innerHTML = Array(4).fill(0).map(() => `
            <div class="bg-white dark:bg-slate-800/90 rounded-2xl sm:rounded-3xl p-4 sm:p-5 md:p-6 border border-slate-200/80 dark:border-slate-700/80 animate-pulse flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5 sm:gap-4 md:gap-5 min-w-0 flex-1">
                    <div class="w-14 h-14 sm:w-16 sm:h-16 md:w-20 md:h-20 bg-slate-200 dark:bg-slate-700 rounded-2xl shrink-0"></div>
                    <div class="flex-1 space-y-2.5 min-w-0">
                        <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-1/4"></div>
                        <div class="h-5 bg-slate-300 dark:bg-slate-600 rounded w-3/5"></div>
                        <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-2/5"></div>
                        <div class="h-3 bg-slate-100 dark:bg-slate-700/60 rounded w-4/5 hidden sm:block"></div>
                    </div>
                </div>
                <div class="flex flex-col sm:flex-row lg:flex-col items-start sm:items-center lg:items-end gap-3 shrink-0 lg:border-l lg:pl-6 border-slate-100 dark:border-slate-700">
                    <div class="h-8 w-32 bg-slate-200 dark:bg-slate-700 rounded-xl"></div>
                    <div class="h-9 w-36 bg-slate-200 dark:bg-slate-700 rounded-xl"></div>
                </div>
            </div>
        `).join('');
        } else {
            grid.innerHTML = Array(6).fill(0).map(() => `
            <div class="bg-white dark:bg-slate-800 rounded-3xl p-5 sm:p-6 shadow-sm border border-slate-100 dark:border-slate-700 animate-pulse flex flex-col justify-between">
                <div>
                    <div class="flex items-center gap-3.5 mb-4">
                        <div class="w-12 h-12 bg-slate-200 dark:bg-slate-700 rounded-2xl shrink-0"></div>
                        <div class="flex-1 space-y-2">
                            <div class="h-3.5 bg-slate-200 dark:bg-slate-700 rounded w-2/3"></div>
                            <div class="h-2.5 bg-slate-100 dark:bg-slate-700/60 rounded w-1/2"></div>
                        </div>
                    </div>
                    <div class="h-4 bg-slate-200 dark:bg-slate-700 rounded w-4/5 mb-3"></div>
                    <div class="h-3 bg-slate-100 dark:bg-slate-700/60 rounded w-full mb-2"></div>
                    <div class="h-3 bg-slate-100 dark:bg-slate-700/60 rounded w-3/4 mb-5"></div>
                </div>
                <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-between gap-2">
                    <div class="h-6 w-24 bg-slate-200 dark:bg-slate-700 rounded-lg"></div>
                    <div class="h-9 w-28 bg-slate-200 dark:bg-slate-700 rounded-xl"></div>
                </div>
            </div>
        `).join('');
        }

        const search = document.getElementById('filter-search').value.trim();
        const jobType = document.getElementById('filter-job-type').value;
        const major = document.getElementById('filter-major').value;

        const params = new URLSearchParams({
            action: 'getJobList',
            page: page,
            limit: 12
        });

        if (search) params.append('search', search);
        if (jobType) params.append('job_type', jobType);
        if (major) params.append('major', major);
        if (activeIsRemote !== null) params.append('is_remote', activeIsRemote);
        if (activeAlumniOnly === 1) params.append('alumni_only', '1');

        try {
            const res = await fetch(`api/index.php?${params.toString()}`);
            const json = await res.json();

            if (json.success && json.jobs) {
                currentJobsCache = json.jobs;
                resultsCount.textContent = `พบ ${Number(json.pagination.total).toLocaleString()} ตำแหน่งงาน`;

                if (json.jobs.length === 0) {
                    const postHint = (window.isJobsPostActive || window.isAdminPreview)
                        ? ' หรือฝากประกาศตำแหน่งงานใหม่ได้เลยครับ'
                        : '';
                    grid.innerHTML = `
                    <div class="col-span-full py-16 text-center">
                        <div class="w-20 h-20 rounded-3xl bg-orange-50 dark:bg-orange-950/40 text-orange-500 mx-auto flex items-center justify-center text-4xl mb-4">
                            <i class="ph-bold ph-briefcase"></i>
                        </div>
                        <h4 class="text-lg font-bold text-slate-800 dark:text-white mb-1">ยังไม่พบตำแหน่งงานที่ตรงกับเงื่อนไข</h4>
                        <p class="text-xs text-slate-500 dark:text-slate-400 mb-6 max-w-md mx-auto">
                            ลองปรับคำค้นหา หรือล้างตัวกรองเพื่อดูตำแหน่งงานทั้งหมด${postHint}
                        </p>
                        <button type="button" onclick="resetJobFilters()" class="px-5 py-2.5 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-xs font-bold transition-all shadow-md">
                            ล้างตัวกรองทั้งหมด
                        </button>
                    </div>`;
                    document.getElementById('jobs-pagination').innerHTML = '';
                    return;
                }

                grid.innerHTML = json.jobs.map(j => (currentJobViewMode === 'list' ? renderJobRow(j) : renderJobCard(j))).join('');
                renderJobPagination(json.pagination);
            } else {
                grid.innerHTML = `<div class="col-span-full text-center text-red-500 py-10">เกิดข้อผิดพลาดในการโหลดข้อมูลตำแหน่งงาน</div>`;
            }
        } catch (e) {
            console.error("Fetch job list error:", e);
            grid.innerHTML = `<div class="col-span-full text-center text-red-500 py-10">ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้</div>`;
        }
    }

    function sanitizeHttpUrl(rawUrl, fallback = '', allowRelativeUpload = false) {
        const val = String(rawUrl || '').trim();
        if (!val) return fallback;
        if (/^[\x00-\x1F\s]*(javascript|data|vbscript):/i.test(val)) return fallback;
        if (allowRelativeUpload && /^uploads\/[A-Za-z0-9._\/-]+$/.test(val) && !val.includes('..')) {
            return val;
        }
        if (/^https?:\/\//i.test(val)) {
            return val;
        }
        return fallback;
    }

    function renderJobRow(item) {
        const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(item.company_name.substring(0, 4))}&background=ea580c&color=fff&size=128`;
        const logo = escapeHtml(sanitizeHttpUrl(item.company_logo, defaultAvatar, true));
        const safeApplyUrl = sanitizeHttpUrl(item.apply_url);

        // Type Badge
        let typeBadge = '';
        if (item.job_type === 'internship') {
            typeBadge = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800 flex items-center gap-1 shrink-0"><i class="ph-bold ph-graduation-cap"></i> ฝึกงาน</span>`;
        } else if (item.job_type === 'parttime') {
            typeBadge = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800 flex items-center gap-1 shrink-0"><i class="ph-bold ph-clock"></i> พาร์ทไทม์</span>`;
        } else if (item.job_type === 'freelance') {
            typeBadge = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800 flex items-center gap-1 shrink-0"><i class="ph-bold ph-lightning"></i> สัญญาจ้าง/โปรเจกต์</span>`;
        } else {
            typeBadge = `<span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800 flex items-center gap-1 shrink-0"><i class="ph-bold ph-briefcase"></i> งานประจำ</span>`;
        }

        const remoteBadge = item.is_remote == 1
            ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-300 border border-purple-200 shrink-0"><i class="ph-bold ph-laptop"></i> WFH</span>`
            : '';

        const positionsBadge = item.positions_available > 1
            ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300 shrink-0">รับ ${item.positions_available} อัตรา</span>`
            : '';

        // Alumni recommendation badge if job is linked to alumni
        let alumniBadge = '';
        if (item.alumni_id && (item.alumni_first_name || item.alumni_nickname)) {
            const aName = (item.alumni_nickname ? 'พี่' + item.alumni_nickname + ' (' : '') + (item.alumni_first_name || '') + (item.alumni_nickname ? ')' : '');
            alumniBadge = `
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/40 border border-amber-200/90 dark:border-amber-800 text-[10px] text-amber-900 dark:text-amber-200 font-semibold shrink-0" title="งานแนะนำโดยศิษย์เก่า">
                <i class="ph-fill ph-student text-amber-600 dark:text-amber-400 shrink-0"></i>
                <span class="truncate">แนะนำโดย: ${escapeHtml(aName)}</span>
            </span>
        `;
        }

        // Target majors pills
        let majorsPillsHtml = '';
        if (item.target_majors) {
            const majorsList = item.target_majors.split(',').map(m => m.trim()).filter(Boolean);
            majorsPillsHtml = majorsList.slice(0, 3).map(m => `
            <span class="px-2 py-0.5 rounded-md bg-orange-50/80 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-900/60 text-[10px] sm:text-[11px] font-medium truncate max-w-[200px]">
                <i class="ph-bold ph-graduation-cap text-[#f15927] text-[10px] mr-0.5"></i>${escapeHtml(m)}
            </span>
        `).join('');
            if (majorsList.length > 3) {
                majorsPillsHtml += `<span class="text-[10px] text-slate-400 font-semibold">+${majorsList.length - 3}</span>`;
            }
        }

        // Deadline tag
        let deadlineHtml = '';
        if (item.days_left !== null) {
            if (item.days_left <= 7) {
                deadlineHtml = `<span class="text-[11px] font-bold text-rose-600 dark:text-rose-400 flex items-center gap-1"><i class="ph-bold ph-clock-countdown"></i> เหลืออีก ${item.days_left} วัน</span>`;
            } else {
                deadlineHtml = `<span class="text-[11px] text-slate-400 flex items-center gap-1"><i class="ph-regular ph-calendar"></i> ปิดรับ: ${escapeHtml(item.application_deadline)}</span>`;
            }
        }

        // Description snippet (clean plain text preview that enriches the card on all 5 device sizes)
        const descSnippet = item.description
            ? escapeHtml(item.description.replace(/(\r\n|\n|\r)/gm, " ").trim())
            : '';

        return `
        <div onclick="viewJobDetail(${item.id})" class="cursor-pointer bg-white dark:bg-slate-800/90 hover:bg-orange-50/20 dark:hover:bg-slate-800 rounded-2xl sm:rounded-3xl p-4 sm:p-5 md:p-6 2xl:p-7 border border-slate-200/80 dark:border-slate-700/80 hover:border-orange-400/80 dark:hover:border-orange-500/60 transition-all duration-200 shadow-2xs hover:shadow-lg flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 group">
            <!-- Left & Middle: Company Logo + Full Job Information -->
            <div class="flex flex-col sm:flex-row sm:items-start gap-2.5 sm:gap-4 md:gap-5 min-w-0 flex-1">
                <!-- Mobile Header: Logo + Badges + Title + Company -->
                <div class="flex items-start gap-3 min-w-0">
                    <!-- Company Logo -->
                    <div class="w-12 h-12 sm:w-16 sm:h-16 md:w-18 md:h-18 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 shrink-0 p-1 flex items-center justify-center shadow-xs overflow-hidden group-hover:scale-105 transition-transform">
                        <img src="${logo}" class="w-full h-full rounded-xl object-contain" onerror="this.src='https://ui-avatars.com/api/?name=JOB&background=ea580c&color=fff&size=128'">
                    </div>

                    <!-- Mobile Info Header -->
                    <div class="min-w-0 flex-1 sm:hidden">
                        <div class="flex items-center gap-1.5 flex-wrap mb-1">
                            ${typeBadge}
                            ${remoteBadge}
                            ${positionsBadge}
                            ${alumniBadge}
                        </div>
                        <h3 class="text-base font-bold text-slate-900 dark:text-white leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                            ${escapeHtml(item.title)}
                        </h3>
                        <div class="flex flex-col gap-0.5 text-xs text-slate-600 dark:text-slate-300 mt-1 font-medium">
                            <span class="font-bold text-slate-900 dark:text-white flex items-center gap-1 truncate">
                                <i class="ph-bold ph-buildings text-slate-400 shrink-0"></i> <span>${escapeHtml(item.company_name)}</span>
                            </span>
                            <span class="flex items-center gap-1 text-slate-500 dark:text-slate-400 text-[11px]">
                                <i class="ph-bold ph-map-pin text-rose-500 shrink-0"></i> <span>${escapeHtml(item.work_location || 'ไม่ระบุพื้นที่')}</span>
                            </span>
                        </div>
                    </div>
                </div>

                <!-- Info Column Body -->
                <div class="min-w-0 flex-1">
                    <!-- Desktop Header (Badges + Title + Company Row) -->
                    <div class="hidden sm:block">
                        <div class="flex items-center gap-2 flex-wrap mb-1.5">
                            ${typeBadge}
                            ${remoteBadge}
                            ${positionsBadge}
                            ${alumniBadge}
                        </div>
                        <h3 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 dark:text-white leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                            ${escapeHtml(item.title)}
                        </h3>
                        <div class="flex items-center gap-2.5 text-xs sm:text-sm text-slate-600 dark:text-slate-300 mt-1 font-medium">
                            <span class="font-bold text-slate-900 dark:text-white flex items-center gap-1 truncate">
                                <i class="ph-bold ph-buildings text-slate-400 shrink-0"></i> <span>${escapeHtml(item.company_name)}</span>
                            </span>
                            <span class="text-slate-300 dark:text-slate-600">•</span>
                            <span class="flex items-center gap-1 text-slate-500 dark:text-slate-400 text-xs">
                                <i class="ph-bold ph-map-pin text-rose-500 shrink-0"></i> <span>${escapeHtml(item.work_location || 'ไม่ระบุพื้นที่')}</span>
                            </span>
                        </div>
                    </div>

                    <!-- Description Snippet (Full width on mobile, sleek clamp) -->
                    ${descSnippet ? `
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1.5 sm:mt-2 line-clamp-2 md:line-clamp-1 leading-relaxed max-w-4xl">
                            ${descSnippet}
                        </p>
                    ` : ''}

                    <!-- Majors & Skills Tags -->
                    ${majorsPillsHtml ? `
                        <div class="flex items-center gap-1.5 flex-wrap mt-2 sm:mt-2.5">
                            <span class="text-[10px] font-bold text-slate-400 shrink-0">สาขาเป้าหมาย:</span>
                            ${majorsPillsHtml}
                        </div>
                    ` : ''}
                </div>
            </div>

            <!-- Right Column: Salary Card + Deadline + Action Buttons -->
            <div class="flex flex-col lg:items-end justify-between lg:justify-center gap-3 shrink-0 border-t lg:border-t-0 lg:border-l pt-3 lg:pt-0 lg:pl-6 border-slate-100 dark:border-slate-700/80 min-w-[200px] xl:min-w-[240px]">
                <!-- Salary & Deadline Group (Side-by-side on Mobile, stacked on Desktop) -->
                <div class="flex items-center justify-between lg:flex-col lg:items-end gap-2 w-full">
                    <div class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/80 text-emerald-700 dark:text-emerald-300 font-black text-xs sm:text-sm shadow-2xs">
                        <i class="ph-bold ph-money text-sm sm:text-base shrink-0"></i>
                        <span>${escapeHtml(item.salary_display || 'ตามตกลง')}</span>
                    </div>
                    ${deadlineHtml ? `<div class="text-[11px] text-slate-400 shrink-0">${deadlineHtml}</div>` : ''}
                </div>

                <!-- Action Buttons Group (Touch friendly on Mobile, inline on Desktop) -->
                <div class="flex items-center gap-2 w-full lg:w-auto lg:justify-end shrink-0">
                    ${safeApplyUrl ? `
                        <a href="${escapeHtml(safeApplyUrl)}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-orange-50 hover:bg-[#f15927] text-[#f15927] hover:text-white dark:bg-orange-950/40 dark:hover:bg-[#f15927] dark:text-orange-300 dark:hover:text-white border border-orange-200/80 dark:border-orange-800 flex items-center justify-center transition-all shadow-2xs shrink-0 cursor-pointer" title="ลิงก์รับสมัครภายนอก">
                            <i class="ph-bold ph-arrow-square-out text-base sm:text-lg leading-none"></i>
                        </a>
                    ` : ''}
                    ${item.contact_email ? `
                        <a href="mailto:${escapeHtml(item.contact_email)}?subject=สมัครงานตำแหน่ง ${encodeURIComponent(item.title)} จาก DIGIT Career Hub" onclick="event.stopPropagation()" class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white dark:bg-blue-950/40 dark:hover:bg-blue-600 dark:text-blue-300 dark:hover:text-white border border-blue-200/80 dark:border-blue-800 flex items-center justify-center transition-all shadow-2xs shrink-0 cursor-pointer" title="ส่งอีเมลสมัครงาน">
                            <i class="ph-bold ph-envelope text-base sm:text-lg leading-none"></i>
                        </a>
                    ` : ''}
                    <button type="button" onclick="event.stopPropagation(); viewJobDetail(${item.id})" class="flex-1 lg:flex-initial py-2.5 px-3.5 sm:px-4 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold transition-all flex items-center justify-center gap-1.5 shadow-md shadow-orange-600/25 group/btn cursor-pointer">
                        <span>ดูรายละเอียด & สมัครงาน</span>
                        <i class="ph-bold ph-arrow-right group-hover/btn:translate-x-1 transition-transform shrink-0"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    }

    function renderJobCard(item) {
        const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(item.company_name.substring(0, 4))}&background=ea580c&color=fff&size=128`;
        const logo = escapeHtml(sanitizeHttpUrl(item.company_logo, defaultAvatar, true));
        const safeApplyUrl = sanitizeHttpUrl(item.apply_url);

        // Type Badge
        let typeBadge = '';
        if (item.job_type === 'internship') {
            typeBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200/80 dark:border-emerald-800 flex items-center gap-1"><i class="ph-bold ph-graduation-cap"></i> ฝึกงาน</span>`;
        } else if (item.job_type === 'parttime') {
            typeBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 dark:bg-amber-950/60 text-amber-700 dark:text-amber-300 border border-amber-200/80 dark:border-amber-800 flex items-center gap-1"><i class="ph-bold ph-clock"></i> พาร์ทไทม์</span>`;
        } else if (item.job_type === 'freelance') {
            typeBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-purple-50 dark:bg-purple-950/60 text-purple-700 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800 flex items-center gap-1"><i class="ph-bold ph-lightning"></i> สัญญาจ้าง/โปรเจกต์</span>`;
        } else {
            typeBadge = `<span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200/80 dark:border-blue-800 flex items-center gap-1"><i class="ph-bold ph-briefcase"></i> งานประจำ</span>`;
        }

        const remoteBadge = item.is_remote == 1 ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-300 border border-purple-200"><i class="ph-bold ph-laptop"></i> WFH</span>` : '';

        // Alumni recommendation badge if job is linked to alumni
        let alumniBadge = '';
        if (item.alumni_id && (item.alumni_first_name || item.alumni_nickname)) {
            const aName = (item.alumni_nickname ? 'พี่' + item.alumni_nickname + ' (' : '') + (item.alumni_first_name || '') + (item.alumni_nickname ? ')' : '');
            alumniBadge = `
            <div class="mb-3 px-3 py-1.5 rounded-xl bg-gradient-to-r from-amber-50 to-orange-50 dark:from-amber-950/40 dark:to-orange-950/30 border border-amber-200/90 dark:border-amber-800 text-[11px] text-amber-900 dark:text-amber-200 flex items-center justify-between gap-1.5">
                <span class="inline-flex items-center gap-1.5 font-medium truncate">
                    <i class="ph-fill ph-student text-amber-600 dark:text-amber-400 shrink-0"></i>
                    <span class="truncate">งานแนะนำโดย: <strong>${escapeHtml(aName)}</strong> ${item.alumni_grad_year ? `(รุ่น ${escapeHtml(item.alumni_grad_year)})` : ''}</span>
                </span>
                <a href="alumni.php?search=${encodeURIComponent(item.alumni_first_name || '')}" target="_blank" rel="noopener noreferrer" class="text-amber-700 dark:text-amber-300 hover:underline font-bold shrink-0 text-[10px] inline-flex items-center gap-0.5 ml-1">
                    <span>ดูรุ่นพี่</span>
                    <i class="ph-bold ph-arrow-up-right text-[9px]"></i>
                </a>
            </div>
        `;
        }

        // Target majors pills
        let majorsPillsHtml = '';
        if (item.target_majors) {
            const majorsList = item.target_majors.split(',').map(m => m.trim()).filter(Boolean);
            majorsPillsHtml = majorsList.slice(0, 2).map(m => `
            <span class="px-2 py-0.5 rounded-md bg-orange-50/80 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300 border border-orange-200/60 dark:border-orange-900/60 text-[10px] font-medium truncate max-w-[140px]">
                ${escapeHtml(m)}
            </span>
        `).join('');
            if (majorsList.length > 2) {
                majorsPillsHtml += `<span class="text-[10px] text-slate-400 font-semibold">+${majorsList.length - 2}</span>`;
            }
        }

        // Deadline tag
        let deadlineHtml = '';
        if (item.days_left !== null) {
            if (item.days_left <= 7) {
                deadlineHtml = `<span class="text-[11px] font-bold text-rose-600 dark:text-rose-400 flex items-center gap-1"><i class="ph-bold ph-clock-countdown"></i> เหลืออีก ${item.days_left} วัน</span>`;
            } else {
                deadlineHtml = `<span class="text-[11px] text-slate-400 flex items-center gap-1"><i class="ph-regular ph-calendar"></i> ปิดรับสมัคร: ${escapeHtml(item.application_deadline)}</span>`;
            }
        }

        return `
        <div class="bg-white dark:bg-slate-800/90 rounded-3xl p-5 sm:p-6 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 border border-slate-200/70 dark:border-slate-700 flex flex-col justify-between group">
            <div>
                <!-- Top Row: Logo & Badges -->
                <div class="flex items-start justify-between gap-3 mb-3.5">
                    <div class="flex items-center gap-3">
                        <img src="${logo}" class="w-12 h-12 rounded-2xl object-cover border border-slate-200 dark:border-slate-700 shrink-0 shadow-2xs group-hover:scale-105 transition-transform">
                        <div>
                            <h4 class="text-xs font-bold text-slate-800 dark:text-white line-clamp-1">${escapeHtml(item.company_name)}</h4>
                            <div class="flex items-center gap-1.5 text-[11px] text-slate-400 mt-0.5">
                                <i class="ph-bold ph-map-pin text-rose-500"></i>
                                <span>${escapeHtml(item.work_location || 'ไม่ระบุพื้นที่')}</span>
                            </div>
                        </div>
                    </div>
                </div>

                ${alumniBadge}

                <!-- Job Title & Badges -->
                <div class="flex flex-wrap items-center gap-1.5 mb-2.5">
                    ${typeBadge}
                    ${remoteBadge}
                    ${item.positions_available > 1 ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-medium bg-slate-100 dark:bg-slate-700 text-slate-600 dark:text-slate-300">รับ ${item.positions_available} อัตรา</span>` : ''}
                </div>

                <h3 class="text-base font-bold text-slate-900 dark:text-white mb-2 leading-snug group-hover:text-orange-600 dark:group-hover:text-orange-400 transition-colors">
                    ${escapeHtml(item.title)}
                </h3>

                <p class="text-xs text-slate-500 dark:text-slate-400 line-clamp-2 leading-relaxed mb-4">
                    ${escapeHtml(item.description)}
                </p>

                ${majorsPillsHtml ? `
                    <div class="mb-4 flex items-center gap-1.5 flex-wrap">
                        <span class="text-[10px] font-bold text-slate-400">สาขา:</span>
                        ${majorsPillsHtml}
                    </div>
                ` : ''}
            </div>

            <div class="pt-3.5 border-t border-slate-100 dark:border-slate-700/60">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <div class="px-2.5 py-1 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200/80 dark:border-emerald-800/80 text-emerald-700 dark:text-emerald-300 text-xs font-black flex items-center gap-1">
                        <i class="ph-bold ph-money text-sm"></i>
                        <span>${escapeHtml(item.salary_display || 'ตามตกลง')}</span>
                    </div>
                    ${deadlineHtml}
                </div>

                <div class="flex items-center gap-2">
                    <div class="flex items-center gap-1.5 shrink-0">
                        ${safeApplyUrl ? `
                            <a href="${escapeHtml(safeApplyUrl)}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" class="w-9 h-9 rounded-xl bg-orange-50 hover:bg-[#f15927] text-[#f15927] hover:text-white dark:bg-orange-950/40 dark:hover:bg-[#f15927] dark:text-orange-300 dark:hover:text-white border border-orange-200/80 dark:border-orange-800 flex items-center justify-center transition-all shadow-2xs shrink-0 cursor-pointer" title="ลิงก์รับสมัครภายนอก">
                                <i class="ph-bold ph-arrow-square-out text-base leading-none"></i>
                            </a>
                        ` : ''}
                        ${item.contact_email ? `
                            <a href="mailto:${escapeHtml(item.contact_email)}?subject=สมัครงานตำแหน่ง ${encodeURIComponent(item.title)} จาก DIGIT Career Hub" onclick="event.stopPropagation()" class="w-9 h-9 rounded-xl bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white dark:bg-blue-950/40 dark:hover:bg-blue-600 dark:text-blue-300 dark:hover:text-white border border-blue-200/80 dark:border-blue-800 flex items-center justify-center transition-all shadow-2xs shrink-0 cursor-pointer" title="ส่งอีเมลสมัครงาน: ${escapeHtml(item.contact_email)}">
                                <i class="ph-bold ph-envelope text-base leading-none"></i>
                            </a>
                        ` : ''}
                    </div>
                    <button type="button" onclick="viewJobDetail(${item.id})" class="flex-1 py-2.5 px-3 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold transition-all flex items-center justify-center gap-1.5 shadow-md shadow-orange-600/20 group/btn cursor-pointer">
                        <span class="truncate">ดูรายละเอียด & สมัครงาน</span>
                        <i class="ph-bold ph-arrow-right group-hover/btn:translate-x-1 transition-transform shrink-0"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
    }

    function renderJobPagination(pag) {
        const container = document.getElementById('jobs-pagination');
        if (!pag || pag.total_pages <= 1) {
            container.innerHTML = '';
            return;
        }

        let html = '';
        if (pag.page > 1) {
            html += `<button type="button" onclick="fetchJobList(${pag.page - 1})" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:border-orange-500">&laquo; ก่อนหน้า</button>`;
        }

        for (let p = 1; p <= pag.total_pages; p++) {
            if (p === pag.page) {
                html += `<span class="px-3.5 py-2 rounded-xl bg-orange-600 text-white text-xs font-bold shadow-md shadow-orange-600/20">${p}</span>`;
            } else if (p === 1 || p === pag.total_pages || Math.abs(p - pag.page) <= 1) {
                html += `<button type="button" onclick="fetchJobList(${p})" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:border-orange-500">${p}</button>`;
            } else if (p === 2 && pag.page > 3) {
                html += `<span class="px-2 text-slate-400">...</span>`;
            } else if (p === pag.total_pages - 1 && pag.page < pag.total_pages - 2) {
                html += `<span class="px-2 text-slate-400">...</span>`;
            }
        }

        if (pag.page < pag.total_pages) {
            html += `<button type="button" onclick="fetchJobList(${pag.page + 1})" class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:border-orange-500">ถัดไป &raquo;</button>`;
        }

        container.innerHTML = html;
    }

    function formatJobBulletList(rawText, iconClass = 'ph-check', iconBg = 'bg-blue-100 text-blue-700 border-blue-200/80') {
        if (!rawText || !rawText.trim()) return '';
        const lines = rawText.split(/\r?\n/).map(l => l.trim()).filter(l => l.length > 0);

        const isBulletList = lines.some(l => /^[-*•·]\s+|\d+[\.)]\s+/.test(l));

        if (!isBulletList) {
            return lines.map(line => `<p class="mb-2 last:mb-0 text-slate-700 dark:text-slate-200 leading-relaxed text-left">${escapeHtml(line)}</p>`).join('');
        }

        const items = lines.map(line => {
            const cleanLine = line.replace(/^[-*•·]\s+|\d+[\.)]\s+/, '').trim();
            return `
            <li class="flex items-start gap-2.5 text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed text-left">
                <span class="w-5 h-5 rounded-lg ${iconBg} border flex items-center justify-center shrink-0 mt-0.5 text-xs shadow-2xs">
                    <i class="ph-bold ${iconClass} leading-none"></i>
                </span>
                <span class="flex-1">${escapeHtml(cleanLine)}</span>
            </li>
        `;
        });

        return `<ul class="space-y-2.5 my-1 text-left">${items.join('')}</ul>`;
    }

    async function viewJobDetail(id) {
        Swal.fire({
            title: 'กำลังโหลดรายละเอียด...',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading()
        });

        try {
            const res = await fetch(`api/index.php?action=getJobDetail&id=${id}`);
            const json = await res.json();

            if (json.success && json.job) {
                const j = json.job;
                const defaultAvatar = `https://ui-avatars.com/api/?name=${encodeURIComponent(j.company_name.substring(0, 4))}&background=ea580c&color=fff&size=128`;
                const logo = escapeHtml(sanitizeHttpUrl(j.company_logo, defaultAvatar, true));
                const safeApplyUrl = sanitizeHttpUrl(j.apply_url);

                let typeTitle = 'งานประจำ (Full-time)';
                if (j.job_type === 'internship') typeTitle = 'นักศึกษาฝึกงาน (Internship)';
                if (j.job_type === 'parttime') typeTitle = 'พาร์ทไทม์ (Part-time)';
                if (j.job_type === 'freelance') typeTitle = 'สัญญาจ้าง/โครงการ (Contract)';

                let actionsHtml = '';
                if (safeApplyUrl) {
                    actionsHtml += `
                    <a href="${escapeHtml(safeApplyUrl)}" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto px-4 sm:px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold shadow-md shadow-[#f15927]/25 flex items-center justify-center gap-1.5 transition-all">
                        <i class="ph-bold ph-arrow-square-out text-base"></i>
                        <span>ลิงก์รับสมัครภายนอก</span>
                    </a>
                `;
                }
                if (j.contact_email) {
                    if (safeApplyUrl) {
                        actionsHtml += `
                        <a href="mailto:${escapeHtml(j.contact_email)}?subject=สมัครงานตำแหน่ง ${encodeURIComponent(j.title)} จาก DIGIT Career Hub" class="w-full sm:w-10 h-10 px-3 sm:px-0 rounded-xl bg-blue-50 dark:bg-blue-950/60 hover:bg-blue-600 text-blue-600 hover:text-white dark:text-blue-400 dark:hover:text-white border border-blue-200/80 dark:border-blue-800 flex items-center justify-center transition-all shadow-2xs shrink-0" title="ส่งอีเมลสมัครงาน: ${escapeHtml(j.contact_email)}">
                            <i class="ph-bold ph-envelope text-lg leading-none"></i>
                            <span class="sm:hidden text-xs font-bold ml-1.5">ส่งอีเมลสมัครงาน</span>
                        </a>
                    `;
                    } else {
                        actionsHtml += `
                        <a href="mailto:${escapeHtml(j.contact_email)}?subject=สมัครงานตำแหน่ง ${encodeURIComponent(j.title)} จาก DIGIT Career Hub" class="w-full sm:w-auto px-4 sm:px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold shadow-md shadow-[#f15927]/25 flex items-center justify-center gap-1.5 transition-all">
                            <i class="ph-bold ph-envelope text-base"></i>
                            <span>ส่งอีเมลสมัครงาน</span>
                        </a>
                    `;
                    }
                }
                if (j.contact_phone) {
                    actionsHtml += `
                    <a href="tel:${escapeHtml(j.contact_phone)}" class="w-full sm:w-10 h-10 px-3 sm:px-0 rounded-xl bg-slate-100 dark:bg-slate-800 hover:bg-slate-200 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 border border-slate-200 dark:border-slate-700 flex items-center justify-center transition-all shadow-2xs shrink-0" title="โทรศัพท์ติดต่อ: ${escapeHtml(j.contact_phone)}">
                        <i class="ph-bold ph-phone text-lg leading-none text-slate-500 dark:text-slate-400"></i>
                        <span class="sm:hidden text-xs font-bold ml-1.5">โทร ${escapeHtml(j.contact_phone)}</span>
                    </a>
                `;
                }

                let alumniSectionHtml = '';
                if (json.alumni_info) {
                    const a = json.alumni_info;
                    const aName = (a.nickname ? 'พี่' + a.nickname + ' (' : '') + (a.first_name || '') + ' ' + (a.last_name || '') + (a.nickname ? ')' : '');
                    alumniSectionHtml = `
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-gradient-to-r from-amber-50 to-orange-50 dark:from-amber-950/40 dark:to-orange-950/30 border border-amber-200/90 dark:border-amber-800 mb-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-left">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-amber-500 text-white flex items-center justify-center text-lg shrink-0 shadow-md shadow-amber-500/20">
                                <i class="ph-fill ph-student leading-none"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-[11px] text-amber-700 dark:text-amber-300 font-bold flex items-center gap-1.5">
                                    <span>ศิษย์เก่า คณะเทคโนโลยีดิจิทัล</span>
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                </div>
                                <div class="text-xs sm:text-sm font-bold text-slate-800 dark:text-white truncate">${escapeHtml(aName)} ${a.position ? `&bull; ${escapeHtml(a.position)}` : ''}</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(a.major || '')} ${a.grad_year ? `(จบปี ${escapeHtml(a.grad_year)})` : ''}</div>
                            </div>
                        </div>
                        <a href="alumni.php?search=${encodeURIComponent(a.first_name || '')}" target="_blank" rel="noopener noreferrer" class="shrink-0 px-3.5 py-2 rounded-xl bg-amber-600 hover:bg-amber-500 text-white text-xs font-bold shadow-sm transition-all flex items-center justify-center gap-1.5">
                            <span>ดูโปรไฟล์รุ่นพี่</span>
                            <i class="ph-bold ph-arrow-up-right text-xs"></i>
                        </a>
                    </div>
                `;
                }

                Swal.fire({
                    title: null,
                    width: 'min(94vw, 840px)',
                    showCloseButton: true,
                    closeButtonHtml: '<i class="ph-bold ph-x text-lg leading-none"></i>',
                    customClass: {
                        popup: 'rounded-2xl sm:rounded-3xl !p-0 !overflow-hidden text-left shadow-2xl border border-slate-200/80 dark:border-slate-700 bg-white dark:bg-slate-900',
                        htmlContainer: '!text-left !p-0 !m-0 !overflow-visible',
                        closeButton: '!top-3 !right-3 sm:!top-5 sm:!right-5 !w-8 !h-8 sm:!w-9 sm:!h-9 !rounded-full !bg-slate-100 hover:!bg-slate-200 dark:!bg-slate-800 dark:hover:!bg-slate-700 !text-slate-500 hover:!text-slate-800 dark:!text-slate-300 !border-0 !transition-all !shadow-2xs'
                    },
                    html: `
                    <div class="text-left p-4 sm:p-7 2xl:p-8" style="text-align: left !important;">
                        <!-- Header (5-Tier Responsive: Mobile Avatar/Title Flex Stack, Tablet/Desktop/Ultrawide Side-by-Side) -->
                        <div class="flex flex-col min-[480px]:flex-row items-start gap-3.5 sm:gap-4 mb-4 sm:mb-5 pb-4 sm:pb-5 border-b border-slate-100 dark:border-slate-800">
                            <img src="${logo}" alt="${escapeHtml(j.company_name)}" class="w-14 h-14 sm:w-20 sm:h-20 rounded-2xl object-cover border-2 border-slate-200 dark:border-slate-700 shadow-sm shrink-0">
                            <div class="flex-1 min-w-0 pr-6 sm:pr-8">
                                <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap mb-1.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-orange-50 text-[#f15927] border border-orange-200/80">${typeTitle}</span>
                                    ${j.is_remote == 1 ? '<span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-purple-50 text-purple-700 dark:bg-purple-950/40 dark:text-purple-300 border border-purple-200/80 dark:border-purple-800">Remote / WFH</span>' : ''}
                                    ${j.positions_available > 1 ? `<span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-slate-100 text-slate-600 dark:bg-slate-800 dark:text-slate-300 border border-slate-200/80 dark:border-slate-700">รับ ${j.positions_available} อัตรา</span>` : ''}
                                </div>
                                <h2 class="text-base sm:text-xl md:text-2xl font-black text-slate-800 dark:text-white leading-snug mb-1 text-left">${escapeHtml(j.title)}</h2>
                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-bold flex items-center gap-1.5 text-left">
                                    <i class="ph-fill ph-buildings text-[#f15927] text-base leading-none"></i>
                                    <span>${escapeHtml(j.company_name)}</span>
                                </p>
                            </div>
                        </div>

                        ${alumniSectionHtml}

                        <!-- Highlights Bento Grid (5-Tier: Mobile 1-Col, Tablet 2-Col, Laptop/Desktop/Ultrawide 3 Cards) -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-2.5 sm:gap-3 mb-4 sm:mb-5 text-xs">
                            <!-- Work Location -->
                            <div class="p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 flex items-start gap-3 text-left">
                                <span class="w-9 h-9 rounded-xl bg-rose-50 dark:bg-rose-950/40 text-rose-600 border border-rose-100 dark:border-rose-900/60 flex items-center justify-center shrink-0 text-base shadow-2xs">
                                    <i class="ph-bold ph-map-pin leading-none"></i>
                                </span>
                                <div class="min-w-0">
                                    <span class="text-slate-400 dark:text-slate-400 block text-[11px] font-semibold">สถานที่ปฏิบัติงาน</span>
                                    <span class="font-bold text-slate-800 dark:text-white block mt-0.5 text-xs sm:text-sm leading-snug">
                                        ${escapeHtml(j.work_location || 'ไม่ระบุ')}
                                    </span>
                                </div>
                            </div>

                            <!-- Salary -->
                            <div class="p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 flex items-start gap-3 text-left">
                                <span class="w-9 h-9 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-600 border border-emerald-100 dark:border-emerald-900/60 flex items-center justify-center shrink-0 text-base shadow-2xs">
                                    <i class="ph-bold ph-money leading-none"></i>
                                </span>
                                <div class="min-w-0">
                                    <span class="text-slate-400 dark:text-slate-400 block text-[11px] font-semibold">เงินเดือน / ค่าตอบแทน</span>
                                    <span class="font-bold text-emerald-600 dark:text-emerald-400 block mt-0.5 text-xs sm:text-sm leading-snug">
                                        ${escapeHtml(j.salary_display || 'ตามตกลง')}
                                    </span>
                                </div>
                            </div>

                            <!-- Target Majors / Deadline -->
                            <div class="sm:col-span-2 md:col-span-1 p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 flex items-start gap-3 text-left">
                                <span class="w-9 h-9 rounded-xl bg-orange-50 dark:bg-orange-950/40 text-[#f15927] border border-orange-100 dark:border-orange-900/60 flex items-center justify-center shrink-0 text-base shadow-2xs">
                                    <i class="ph-bold ph-graduation-cap leading-none"></i>
                                </span>
                                <div class="min-w-0 flex-1">
                                    <span class="text-slate-400 dark:text-slate-400 block text-[11px] font-semibold">สาขาวิชาที่เปิดรับ</span>
                                    <span class="font-bold text-slate-800 dark:text-white block mt-0.5 text-xs sm:text-sm leading-snug truncate" title="${escapeHtml(j.target_majors || 'ทุกสาขาวิชา')}">
                                        ${escapeHtml(j.target_majors || 'ทุกสาขาวิชา')}
                                    </span>
                                    ${j.application_deadline ? `
                                        <span class="inline-flex items-center gap-1 text-[10px] text-rose-500 font-bold mt-1">
                                            <i class="ph-bold ph-clock"></i> ปิดรับ: ${escapeHtml(j.application_deadline)}
                                        </span>
                                    ` : ''}
                                </div>
                            </div>
                        </div>

                        <!-- Content Sections -->
                        <div class="space-y-4 mb-5 text-xs sm:text-sm leading-relaxed max-h-[50vh] sm:max-h-[55vh] overflow-y-auto pr-1 sm:pr-2 text-left" style="text-align: left !important;">
                            <!-- Job Description -->
                            <div class="text-left">
                                <h4 class="font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2 text-xs sm:text-sm">
                                    <span class="w-6 h-6 rounded-lg bg-orange-100 dark:bg-orange-950/50 text-[#f15927] flex items-center justify-center shrink-0 text-xs">
                                        <i class="ph-bold ph-file-text leading-none"></i>
                                    </span>
                                    <span>รายละเอียดงาน & ความรับผิดชอบ</span>
                                </h4>
                                <div class="text-slate-600 dark:text-slate-300 bg-slate-50/70 dark:bg-slate-800/40 p-4 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 text-left">
                                    ${formatJobBulletList(j.description, 'ph-arrow-right', 'bg-orange-100 text-orange-700 border-orange-200/80')}
                                </div>
                            </div>

                            <!-- Qualifications -->
                            ${j.qualifications ? `
                                <div class="text-left">
                                    <h4 class="font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2 text-xs sm:text-sm">
                                        <span class="w-6 h-6 rounded-lg bg-blue-100 dark:bg-blue-950/50 text-blue-600 flex items-center justify-center shrink-0 text-xs">
                                            <i class="ph-bold ph-check-circle leading-none"></i>
                                        </span>
                                        <span>คุณสมบัติผู้สมัคร</span>
                                    </h4>
                                    <div class="text-slate-600 dark:text-slate-300 bg-slate-50/70 dark:bg-slate-800/40 p-4 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 text-left">
                                        ${formatJobBulletList(j.qualifications, 'ph-check', 'bg-blue-100 text-blue-700 border-blue-200/80')}
                                    </div>
                                </div>
                            ` : ''}

                            <!-- Benefits -->
                            ${j.benefits ? `
                                <div class="text-left">
                                    <h4 class="font-bold text-slate-800 dark:text-white mb-2 flex items-center gap-2 text-xs sm:text-sm">
                                        <span class="w-6 h-6 rounded-lg bg-purple-100 dark:bg-purple-950/50 text-purple-600 flex items-center justify-center shrink-0 text-xs">
                                            <i class="ph-bold ph-gift leading-none"></i>
                                        </span>
                                        <span>สิทธิประโยชน์ & สวัสดิการ</span>
                                    </h4>
                                    <div class="text-slate-600 dark:text-slate-300 bg-slate-50/70 dark:bg-slate-800/40 p-4 rounded-2xl border border-slate-200/70 dark:border-slate-700/60 text-left">
                                        ${formatJobBulletList(j.benefits, 'ph-sparkle', 'bg-purple-100 text-purple-700 border-purple-200/80')}
                                    </div>
                                </div>
                            ` : ''}
                        </div>

                        <!-- Contact Channels Strip -->
                        ${(j.contact_email || j.contact_phone || j.apply_url) ? `
                            <div class="mb-5 p-3.5 rounded-2xl bg-slate-50/80 dark:bg-slate-800/60 border border-slate-200/70 dark:border-slate-700/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-left">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-8 h-8 rounded-xl bg-orange-100 dark:bg-orange-950/50 text-[#f15927] flex items-center justify-center text-sm font-bold shrink-0">
                                        <i class="ph-bold ph-address-book"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <div class="font-bold text-slate-800 dark:text-white text-xs">ข้อมูลผู้ประสานงาน / ติดต่อสมัครงาน</div>
                                        <div class="text-[11px] text-slate-500 dark:text-slate-400 truncate">${escapeHtml(j.contact_name ? j.contact_name + ' • ' + j.company_name : j.company_name)}</div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2 shrink-0">
                                    ${safeApplyUrl ? `
                                        <a href="${escapeHtml(safeApplyUrl)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-orange-100 dark:bg-orange-950/60 text-[#f15927] dark:text-orange-300 font-bold text-[11px] hover:bg-[#f15927] hover:text-white transition-colors">
                                            <i class="ph-bold ph-arrow-square-out"></i>
                                            <span>ลิงก์รับสมัครภายนอก</span>
                                        </a>
                                    ` : ''}
                                    ${j.contact_email ? `
                                        <a href="mailto:${escapeHtml(j.contact_email)}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-blue-50 dark:bg-blue-950/50 text-blue-600 dark:text-blue-300 font-bold text-[11px] hover:bg-blue-600 hover:text-white transition-colors">
                                            <i class="ph-bold ph-envelope"></i>
                                            <span class="truncate max-w-[170px]">${escapeHtml(j.contact_email)}</span>
                                        </a>
                                    ` : ''}
                                    ${j.contact_phone ? `
                                        <a href="tel:${escapeHtml(j.contact_phone)}" class="inline-flex items-center gap-1 px-3 py-1.5 rounded-xl bg-slate-100 dark:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-[11px] hover:bg-slate-200 transition-colors">
                                            <i class="ph-bold ph-phone"></i>
                                            <span>${escapeHtml(j.contact_phone)}</span>
                                        </a>
                                    ` : ''}
                                </div>
                            </div>
                        ` : ''}

                        <!-- Actions Footer (5-Tier Responsive: Mobile Full Width, Tablet/Desktop/Ultrawide Inline) -->
                        <div class="flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-between gap-2.5 sm:gap-3 pt-3.5 sm:pt-4 border-t border-slate-100 dark:border-slate-800 bg-slate-50/70 dark:bg-slate-900/60 -mx-4 sm:-mx-7 2xl:-mx-8 -mb-4 sm:-mb-7 2xl:-mb-8 px-4 sm:px-7 2xl:px-8 py-3 sm:py-4">
                            <button type="button" onclick="Swal.close()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 text-xs sm:text-sm font-bold hover:bg-slate-100 dark:hover:bg-slate-700 transition-colors flex items-center justify-center gap-1.5 shrink-0 cursor-pointer">
                                <i class="ph-bold ph-x leading-none"></i>
                                <span>ปิดหน้าต่าง</span>
                            </button>
                            <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-end gap-2 sm:gap-2.5 flex-1">
                                ${actionsHtml}
                            </div>
                        </div>
                    </div>
                `,
                    showConfirmButton: false
                });
            }
        } catch (e) {
            Swal.fire("ข้อผิดพลาด", "ไม่สามารถดึงข้อมูลตำแหน่งงานได้", "error");
        }
    }

    async function handleJobFormSubmit(e) {
        e.preventDefault();
        if (!window.isJobsPostActive && !window.isAdminPreview) {
            Swal.fire({
                title: 'ปิดรับฝากประกาศงานชั่วคราว',
                text: 'ขณะนี้ระบบปิดรับฝากประกาศงานใหม่จากสถานประกอบการชั่วคราว ขออภัยในความไม่สะดวกครับ',
                icon: 'info',
                confirmButtonColor: '#f15927'
            });
            return;
        }
        const btn = document.getElementById('btn-submit-job');
        btn.disabled = true;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-base"></i> กำลังบันทึกข้อมูล...';

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const fd = new FormData();
        fd.append('action', 'submitJobPosting');
        fd.append('csrf_token', csrfToken);
        fd.append('company_name', document.getElementById('post-company-name').value.trim());
        fd.append('contact_name', document.getElementById('post-contact-name').value.trim());
        fd.append('contact_email', document.getElementById('post-contact-email').value.trim());
        fd.append('contact_phone', document.getElementById('post-contact-phone').value.trim());
        fd.append('apply_url', document.getElementById('post-apply-url').value.trim());
        fd.append('title', document.getElementById('post-job-title').value.trim());
        fd.append('job_type', document.getElementById('post-job-type').value);
        fd.append('work_location', document.getElementById('post-work-location').value.trim());
        fd.append('salary_display', document.getElementById('post-salary-display').value.trim());
        fd.append('positions_available', document.getElementById('post-positions').value);
        fd.append('target_majors', document.getElementById('post-target-majors').value.trim());
        fd.append('application_deadline', document.getElementById('post-deadline').value);
        fd.append('is_remote', document.getElementById('post-is-remote').checked ? 1 : 0);
        fd.append('description', document.getElementById('post-description').value.trim());
        fd.append('qualifications', document.getElementById('post-qualifications').value.trim());
        fd.append('benefits', document.getElementById('post-benefits').value.trim());

        try {
            const res = await fetch('api/index.php?action=submitJobPosting', {
                method: 'POST',
                body: fd
            });
            const json = await res.json();

            if (json.success) {
                closeJobPostModal();
                document.getElementById('form-submit-job').reset();
                Swal.fire({
                    icon: 'success',
                    title: 'ลงประกาศเรียบร้อยแล้ว!',
                    text: json.message || 'ตำแหน่งงานของท่านได้ถูกเผยแพร่ในบอร์ดประกาศรับสมัครงานเรียบร้อยแล้วครับ',
                    confirmButtonText: 'ตกลง',
                    customClass: { popup: 'rounded-2xl', confirmButton: 'bg-orange-600 px-5 py-2 rounded-xl text-white font-bold' }
                });
                fetchJobStats();
                fetchJobList(1);
            } else {
                if (json.require_auth) {
                    closeJobPostModal();
                    openEmployerAuthModal('login');
                    Swal.fire({
                        icon: 'warning',
                        title: 'กรุณาเข้าสู่ระบบก่อน',
                        text: json.message,
                        confirmButtonColor: '#f15927'
                    });
                    return;
                }
                Swal.fire('ข้อผิดพลาด', json.message || 'ไม่สามารถลงประกาศได้', 'error');
            }
        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-paper-plane-tilt"></i> <span>ส่งประกาศรับสมัครงาน</span>';
        }
    }

    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // ================= EMPLOYER AUTHENTICATION & MANAGEMENT =================
    function openEmployerAuthModal(tab = 'login') {
        switchEmployerAuthTab(tab);
        const modal = document.getElementById('modal-employer-auth');
        const box = document.getElementById('modal-employer-auth-box');
        if (!modal || !box) return;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            box.classList.remove('scale-95');
            box.classList.add('scale-100');
        }, 10);
    }

    function closeEmployerAuthModal() {
        const modal = document.getElementById('modal-employer-auth');
        const box = document.getElementById('modal-employer-auth-box');
        if (!modal || !box) return;
        modal.classList.add('opacity-0');
        box.classList.remove('scale-100');
        box.classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    function switchEmployerAuthTab(tab) {
        const btnLogin = document.getElementById('tab-btn-emp-login');
        const btnRegister = document.getElementById('tab-btn-emp-register');
        const paneLogin = document.getElementById('tab-pane-emp-login');
        const paneRegister = document.getElementById('tab-pane-emp-register');

        const activeBtnCls = "flex-1 py-2 px-3 rounded-lg text-xs sm:text-sm font-bold transition-all text-center flex items-center justify-center gap-1.5 bg-white dark:bg-slate-800 text-[#f15927] shadow-sm cursor-pointer";
        const inactiveBtnCls = "flex-1 py-2 px-3 rounded-lg text-xs sm:text-sm font-bold transition-all text-center flex items-center justify-center gap-1.5 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-white cursor-pointer";

        if (tab === 'login') {
            if (btnLogin) btnLogin.className = activeBtnCls;
            if (btnRegister) btnRegister.className = inactiveBtnCls;
            if (paneLogin) paneLogin.classList.remove('hidden');
            if (paneRegister) paneRegister.classList.add('hidden');
        } else {
            if (btnLogin) btnLogin.className = inactiveBtnCls;
            if (btnRegister) btnRegister.className = activeBtnCls;
            if (paneLogin) paneLogin.classList.add('hidden');
            if (paneRegister) paneRegister.classList.remove('hidden');
            refreshEmployerCaptcha();
        }
    }

    function refreshEmployerCaptcha() {
        const img = document.getElementById('empRegCaptchaImage');
        if (img) img.src = 'admin/captcha.php?r=' + Date.now();
        const inp = document.getElementById('emp-reg-captcha');
        if (inp) inp.value = '';
    }

    function togglePasswordVisibility(inputId, btn) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPass = input.type === 'password';
        input.type = isPass ? 'text' : 'password';
        const icon = btn.querySelector('i');
        if (icon) {
            icon.className = isPass ? 'ph-bold ph-eye-slash text-sm' : 'ph-bold ph-eye text-sm';
        }
    }

    async function handleEmployerLogin(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-emp-login');
        const email = document.getElementById('emp-login-email').value.trim();
        const password = document.getElementById('emp-login-password').value;
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (!email || !password) {
            Swal.fire('ข้อผิดพลาด', 'กรุณากรอกอีเมลและรหัสผ่าน', 'warning');
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-base"></i> กำลังเข้าสู่ระบบ...';

        try {
            const fd = new FormData();
            fd.append('action', 'loginEmployer');
            fd.append('csrf_token', csrfToken);
            fd.append('email', email);
            fd.append('password', password);

            const res = await fetch('api/index.php?action=loginEmployer', {
                method: 'POST',
                body: fd
            });
            const json = await res.json();

            if (json.success && json.employer) {
                window.employerUser = json.employer;
                updateEmployerUI();
                closeEmployerAuthModal();
                document.getElementById('form-emp-login').reset();

                Swal.fire({
                    icon: 'success',
                    title: 'เข้าสู่ระบบสำเร็จ',
                    text: 'ยินดีต้อนรับ ' + (json.employer.company_name || ''),
                    confirmButtonColor: '#f15927',
                    confirmButtonText: 'ดำเนินการต่อ'
                }).then(() => {
                    openJobPostModal();
                });
            } else {
                Swal.fire('เข้าสู่ระบบไม่สำเร็จ', json.message || 'อีเมลหรือรหัสผ่านไม่ถูกต้อง', 'error');
            }
        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-sign-in text-base"></i> <span>เข้าสู่ระบบสถานประกอบการ</span>';
        }
    }

    async function handleEmployerRegister(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-emp-reg');
        const companyName = document.getElementById('emp-reg-company-name').value.trim();
        const businessType = document.getElementById('emp-reg-business-type').value;
        const province = document.getElementById('emp-reg-province').value.trim();
        const website = document.getElementById('emp-reg-website').value.trim();
        const contactName = document.getElementById('emp-reg-contact-name').value.trim();
        const contactPosition = document.getElementById('emp-reg-contact-position').value.trim();
        const phone = document.getElementById('emp-reg-phone').value.trim();
        const email = document.getElementById('emp-reg-email').value.trim();
        const password = document.getElementById('emp-reg-password').value;
        const confirmPassword = document.getElementById('emp-reg-confirm-password').value;
        const captcha = document.getElementById('emp-reg-captcha')?.value.trim() || '';
        const honeypot = document.getElementById('emp-reg-website-url')?.value.trim() || '';
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

        if (password.length < 6) {
            Swal.fire('ข้อผิดพลาด', 'รหัสผ่านต้องมีความยาวอย่างน้อย 6 ตัวอักษร', 'warning');
            return;
        }

        if (password !== confirmPassword) {
            Swal.fire('ข้อผิดพลาด', 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน', 'warning');
            return;
        }

        if (!captcha) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณายืนยันความเป็นมนุษย์',
                text: 'กรุณากรอกผลลัพธ์คำนวณเลขในภาพเพื่อยืนยันตัวตนครับ',
                confirmButtonColor: '#f15927'
            }).then(() => document.getElementById('emp-reg-captcha')?.focus());
            return;
        }

        btn.disabled = true;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-base"></i> กำลังบันทึกข้อมูล...';

        try {
            const fd = new FormData();
            fd.append('action', 'registerEmployer');
            fd.append('csrf_token', csrfToken);
            fd.append('company_name', companyName);
            fd.append('business_type', businessType);
            fd.append('province', province);
            fd.append('website', website);
            fd.append('contact_name', contactName);
            fd.append('contact_position', contactPosition);
            fd.append('phone', phone);
            fd.append('email', email);
            fd.append('password', password);
            fd.append('confirm_password', confirmPassword);
            fd.append('captcha', captcha);
            fd.append('website_url', honeypot);

            const res = await fetch('api/index.php?action=registerEmployer', {
                method: 'POST',
                body: fd
            });
            const json = await res.json();

            if (json.success && json.employer) {
                window.employerUser = json.employer;
                updateEmployerUI();
                closeEmployerAuthModal();
                document.getElementById('form-emp-register').reset();

                Swal.fire({
                    icon: 'success',
                    title: 'สมัครสมาชิกสำเร็จ!',
                    text: 'บัญชีสถานประกอบการของท่านพร้อมใช้งานแล้ว ท่านสามารถเริ่มฝากประกาศตำแหน่งงานได้ทันทีครับ',
                    confirmButtonColor: '#f15927',
                    confirmButtonText: 'ฝากประกาศงานทันที'
                }).then(() => {
                    openJobPostModal();
                });
            } else {
                refreshEmployerCaptcha();
                Swal.fire('สมัครสมาชิกไม่สำเร็จ', json.message || 'เกิดข้อผิดพลาดในการลงทะเบียน', 'error');
            }
        } catch (err) {
            console.error(err);
            refreshEmployerCaptcha();
            Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-check-circle text-base"></i> <span>ยืนยันการสมัครสมาชิกสถานประกอบการ</span>';
        }
    }

    async function handleEmployerLogout() {
        const confirm = await Swal.fire({
            title: 'ยืนยันการออกจากระบบ?',
            text: 'ท่านต้องการออกจากระบบสถานประกอบการใช่หรือไม่',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'ออกจากระบบ',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#f15927'
        });

        if (!confirm.isConfirmed) return;

        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'logoutEmployer');
            fd.append('csrf_token', csrfToken);

            const res = await fetch('api/index.php?action=logoutEmployer', {
                method: 'POST',
                body: fd
            });
            const json = await res.json();

            window.employerUser = null;
            updateEmployerUI();

            Swal.fire({
                icon: 'success',
                title: 'ออกจากระบบแล้ว',
                text: 'ท่านได้ออกจากระบบสถานประกอบการเรียบร้อยแล้ว',
                timer: 1500,
                showConfirmButton: false
            });
        } catch (err) {
            console.error(err);
        }
    }

    function updateEmployerUI() {
        const loggedBar = document.getElementById('employer-status-logged-in');
        const guestBar = document.getElementById('employer-status-guest');
        const badgeName = document.getElementById('employer-badge-name');

        // Bottom CTA Banner Elements
        const ctaGuest = document.getElementById('cta-guest-state');
        const ctaGuestNotice = document.getElementById('cta-guest-notice');
        const ctaLogged = document.getElementById('cta-logged-state');
        const ctaCompany = document.getElementById('cta-company-name');

        if (window.employerUser) {
            if (loggedBar) {
                loggedBar.classList.remove('hidden');
                loggedBar.classList.add('flex');
            }
            if (guestBar) {
                guestBar.classList.add('hidden');
                guestBar.classList.remove('flex');
            }
            if (badgeName) badgeName.textContent = window.employerUser.company_name || '';

            // Update Bottom CTA Banner
            if (ctaLogged) {
                ctaLogged.classList.remove('hidden');
                ctaLogged.classList.add('flex');
            }
            if (ctaGuest) {
                ctaGuest.classList.add('hidden');
                ctaGuest.classList.remove('flex');
            }
            if (ctaGuestNotice) {
                ctaGuestNotice.classList.add('hidden');
                ctaGuestNotice.classList.remove('flex');
            }
            if (ctaCompany) {
                ctaCompany.textContent = window.employerUser.company_name || '';
            }

            // Prefill form inputs if open
            const cmp = document.getElementById('post-company-name');
            const cnt = document.getElementById('post-contact-name');
            const eml = document.getElementById('post-contact-email');
            const phn = document.getElementById('post-contact-phone');
            if (cmp && !cmp.value) cmp.value = window.employerUser.company_name || '';
            if (cnt && !cnt.value) cnt.value = window.employerUser.contact_name || '';
            if (eml && !eml.value) eml.value = window.employerUser.email || '';
            if (phn && !phn.value) phn.value = window.employerUser.phone || '';
        } else {
            if (loggedBar) {
                loggedBar.classList.add('hidden');
                loggedBar.classList.remove('flex');
            }
            if (guestBar) {
                guestBar.classList.remove('hidden');
                guestBar.classList.add('flex');
            }

            // Update Bottom CTA Banner to Guest mode
            if (ctaLogged) {
                ctaLogged.classList.add('hidden');
                ctaLogged.classList.remove('flex');
            }
            if (ctaGuest) {
                ctaGuest.classList.remove('hidden');
                ctaGuest.classList.add('flex');
            }
            if (ctaGuestNotice) {
                ctaGuestNotice.classList.remove('hidden');
                ctaGuestNotice.classList.add('flex');
            }
        }
    }

    function openMyJobsModal() {
        if (!window.employerUser) {
            openEmployerAuthModal('login');
            return;
        }
        const modal = document.getElementById('modal-employer-my-jobs');
        const box = document.getElementById('modal-employer-my-jobs-box');
        const companyTitle = document.getElementById('my-jobs-company-name');
        if (companyTitle) {
            companyTitle.textContent = window.employerUser.company_name || '-';
        }
        if (!modal || !box) return;
        modal.classList.remove('hidden');
        setTimeout(() => {
            modal.classList.remove('opacity-0');
            box.classList.remove('scale-95');
            box.classList.add('scale-100');
        }, 10);
        fetchMyJobs();
    }

    function closeMyJobsModal() {
        const modal = document.getElementById('modal-employer-my-jobs');
        const box = document.getElementById('modal-employer-my-jobs-box');
        if (!modal || !box) return;
        modal.classList.add('opacity-0');
        box.classList.remove('scale-100');
        box.classList.add('scale-95');
        setTimeout(() => {
            modal.classList.add('hidden');
        }, 200);
    }

    async function fetchMyJobs() {
        const container = document.getElementById('my-jobs-list-container');
        const totalEl = document.getElementById('my-jobs-count-total');
        const activeEl = document.getElementById('my-jobs-count-active');
        const closedEl = document.getElementById('my-jobs-count-closed');
        if (!container) return;

        container.innerHTML = `
        <div class="py-12 text-center text-slate-400">
            <i class="ph-bold ph-spinner animate-spin text-2xl text-[#f15927] mb-2"></i>
            <p class="text-xs">กำลังโหลดรายการประกาศงานของท่าน...</p>
        </div>
    `;

        try {
            const res = await fetch('api/index.php?action=getMyJobs');
            const json = await res.json();

            if (!json.success || !Array.isArray(json.jobs)) {
                container.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs">${escapeHtml(json.message || 'ไม่สามารถดึงข้อมูลได้')}</div>`;
                return;
            }

            const jobs = json.jobs;
            const total = jobs.length;
            const activeCount = jobs.filter(j => j.status === 'approved').length;
            const closedCount = jobs.filter(j => j.status === 'closed').length;

            if (totalEl) totalEl.textContent = total;
            if (activeEl) activeEl.textContent = activeCount;
            if (closedEl) closedEl.textContent = closedCount;

            if (total === 0) {
                container.innerHTML = `
                <div class="py-12 text-center bg-slate-50 dark:bg-slate-900/40 rounded-2xl border border-dashed border-slate-200 dark:border-slate-700">
                    <div class="w-14 h-14 rounded-2xl bg-orange-100 dark:bg-orange-950/40 text-[#f15927] flex items-center justify-center text-2xl mx-auto mb-3">
                        <i class="ph-bold ph-briefcase"></i>
                    </div>
                    <h4 class="text-sm font-bold text-slate-800 dark:text-white mb-1">ยังไม่มีประกาศงาน</h4>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mb-4 max-w-sm mx-auto">ท่านยังไม่เคยฝากประกาศตำแหน่งงานหรือรับสมัครนักศึกษาฝึกงาน</p>
                    <button type="button" onclick="closeMyJobsModal(); openJobPostModal();" class="px-4 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-md transition-all inline-flex items-center gap-1.5 cursor-pointer">
                        <i class="ph-bold ph-plus-circle"></i>
                        <span>ฝากประกาศงานตำแหน่งแรก</span>
                    </button>
                </div>
            `;
                return;
            }

            container.innerHTML = jobs.map(j => {
                const isActive = (j.status === 'approved');
                const statusBadge = isActive
                    ? `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700"><span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>เปิดรับสมัคร</span>`
                    : `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-400 border border-slate-200 dark:border-slate-700"><span class="w-1.5 h-1.5 rounded-full bg-slate-400"></span>ปิดรับสมัครแล้ว</span>`;

                const toggleBtn = isActive
                    ? `<button type="button" onclick="toggleMyJobStatus(${j.id}, 'closed')" class="px-3 py-1.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:bg-rose-50 hover:border-rose-200 hover:text-rose-600 text-slate-600 dark:text-slate-300 text-xs font-medium transition-all flex items-center gap-1 cursor-pointer" title="เปลี่ยนเป็นปิดรับสมัคร"><i class="ph-bold ph-stop-circle text-rose-500"></i> ปิดรับสมัคร</button>`
                    : `<button type="button" onclick="toggleMyJobStatus(${j.id}, 'approved')" class="px-3 py-1.5 rounded-xl bg-emerald-600 hover:bg-emerald-500 text-white text-xs font-bold transition-all flex items-center gap-1 cursor-pointer" title="เปิดรับสมัครใหม่อีกครั้ง"><i class="ph-bold ph-play-circle"></i> เปิดรับสมัครใหม่</button>`;

                const jobTypeLabels = {
                    'internship': 'นักศึกษาฝึกงาน',
                    'fulltime': 'งานประจำ',
                    'parttime': 'พาร์ทไทม์',
                    'freelance': 'ฟรีแลนซ์ / โครงการ'
                };

                return `
                <div class="p-3.5 sm:p-4 rounded-2xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-700 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 hover:border-orange-300 dark:hover:border-orange-800 transition-all shadow-2xs">
                    <div class="space-y-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase bg-orange-100 dark:bg-orange-950/40 text-orange-700 dark:text-orange-300">
                                ${escapeHtml(jobTypeLabels[j.job_type] || j.job_type)}
                            </span>
                            ${statusBadge}
                            <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                <i class="ph-bold ph-eye"></i> ${j.views_count || 0} เข้าชม
                            </span>
                        </div>
                        <h4 class="text-sm sm:text-base font-bold text-slate-800 dark:text-white truncate">${escapeHtml(j.title)}</h4>
                        <div class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-3 flex-wrap">
                            <span><i class="ph-bold ph-map-pin text-[#f15927]"></i> ${escapeHtml(j.work_location || 'ไม่ระบุสถานที่')}</span>
                            ${j.salary_display ? `<span><i class="ph-bold ph-money text-emerald-500"></i> ${escapeHtml(j.salary_display)}</span>` : ''}
                            <span><i class="ph-bold ph-calendar"></i> ประกาศเมื่อ ${escapeHtml(j.created_at ? j.created_at.substring(0, 10) : '-')}</span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                        <button type="button" onclick="closeMyJobsModal(); viewJobDetail(${j.id});" class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold transition-all flex items-center gap-1 cursor-pointer">
                            <i class="ph-bold ph-arrow-square-out"></i> ดูประกาศ
                        </button>
                        ${toggleBtn}
                    </div>
                </div>
            `;
            }).join('');
        } catch (err) {
            console.error(err);
            container.innerHTML = `<div class="p-4 text-center text-rose-500 text-xs">เกิดข้อผิดพลาดในการโหลดประกาศงาน</div>`;
        }
    }

    async function toggleMyJobStatus(jobId, newStatus) {
        try {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'toggleMyJobStatus');
            fd.append('csrf_token', csrfToken);
            fd.append('id', jobId);
            fd.append('status', newStatus);

            const res = await fetch('api/index.php?action=toggleMyJobStatus', {
                method: 'POST',
                body: fd
            });
            const json = await res.json();

            if (json.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: json.message,
                    timer: 1500,
                    showConfirmButton: false
                });
                fetchMyJobs();
                fetchJobStats();
                fetchJobList(currentJobPage);
            } else {
                Swal.fire('ข้อผิดพลาด', json.message || 'ไม่สามารถเปลี่ยนสถานะได้', 'error');
            }
        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์', 'error');
        }
    }
</script>

<?php include 'includes/footer.php'; ?>
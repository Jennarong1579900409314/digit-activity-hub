<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';

$page_title = "ทำเนียบและเครือข่ายศิษย์เก่า | DIGIT.CRRU Alumni Network";
$page_description = "ทำเนียบและเครือข่ายศิษย์เก่า คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ศูนย์กลางการเชื่อมโยงรุ่นพี่-รุ่นน้อง ค้นหาเพื่อนร่วมรุ่น พี่เลี้ยงแนะแนวอาชีพ (Mentorship) วิทยากรพิเศษ และโอกาสงาน";
$og_title = "ทำเนียบและเครือข่ายศิษย์เก่า คณะเทคโนโลยีดิจิทัล | DIGIT.CRRU";
$og_description = $page_description;

// Prevent stale browser caching of alumni script & modal logic
header("Cache-Control: no-cache, no-store, must-revalidate");
header("Pragma: no-cache");
header("Expires: 0");

include 'includes/header.php';
include 'includes/navbar.php';

// Module Visibility & Sub-option checks
$isAlumniModuleEnabled = function_exists('is_module_enabled') ? is_module_enabled('alumni', true) : true;
$isAlumniRegActive = function_exists('is_module_enabled') ? is_module_enabled('alumni_register', true) : true;
$isJobsModuleEnabled = function_exists('is_module_enabled') ? is_module_enabled('jobs', true) : true;
$isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$isAdminPreview = ($isAdmin && isset($_GET['preview']));

// Pre-calculate aggregate metrics for instant SSR render (never show 0 while loading)
$initialTotalAlumni = 0;
$initialEmploymentRate = 0;
$initialEmployedCount = 0;
$initialMentorCount = 0;
$initialSpeakerCount = 0;
$initialJobVacancies = 0;
$initialProvinceCount = 0;

try {
    if (isset($pdo)) {
        $publicWhere = "is_public = 1 AND is_verified = 1 AND (is_deleted = 0 OR is_deleted IS NULL)";
        $rowStats = $pdo->query("SELECT 
            COUNT(*) as total_count,
            COUNT(CASE WHEN (FIND_IN_SET('employed', work_status) > 0 OR FIND_IN_SET('business', work_status) > 0 OR FIND_IN_SET('freelance', work_status) > 0) THEN 1 END) as employed_count,
            COUNT(CASE WHEN can_mentor = 1 THEN 1 END) as mentor_count,
            COUNT(CASE WHEN can_speaker = 1 THEN 1 END) as speaker_count,
            COUNT(DISTINCT NULLIF(work_province, '')) as province_count
            FROM alumni WHERE {$publicWhere}")->fetch(PDO::FETCH_ASSOC);

        if ($rowStats) {
            $initialTotalAlumni = (int) ($rowStats['total_count'] ?? 0);
            $initialEmployedCount = (int) ($rowStats['employed_count'] ?? 0);
            $initialMentorCount = (int) ($rowStats['mentor_count'] ?? 0);
            $initialSpeakerCount = (int) ($rowStats['speaker_count'] ?? 0);
            $initialProvinceCount = (int) ($rowStats['province_count'] ?? 0);
            if ($initialTotalAlumni > 0) {
                $initialEmploymentRate = (int) round(($initialEmployedCount / $initialTotalAlumni) * 100);
            }
        }

        try {
            $initialJobVacancies = (int) $pdo->query("SELECT COUNT(*) FROM jobs WHERE is_active = 1 AND (deadline IS NULL OR deadline >= CURDATE())")->fetchColumn();
        } catch (Exception $eJ) {
        }
    }
} catch (Exception $eStats) {
    // Fail-safe fallback to 0
}

// Module Visibility Logic:
// - If module is disabled:
//   - If admin with ?preview=1, show full page with sticky Admin Preview banner
//   - Otherwise (all public visitors, and admin without ?preview=1), show friendly closed screen
$showFullAlumniPage = $isAlumniModuleEnabled || ($isAdmin && $isAdminPreview);

if (!$showFullAlumniPage):
    ?>
    <div class="min-h-[calc(100vh-140px)] bg-[#f8f9fa] dark:bg-slate-900 flex items-center justify-center p-4">
        <div
            class="max-w-md w-full bg-white dark:bg-slate-800 rounded-3xl p-8 border border-slate-200/80 dark:border-slate-700 shadow-xl text-center">

            <?php if ($isAdmin): ?>
                <!-- Admin Controller Notice on Closed Screen -->
                <div
                    class="mb-6 p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 text-left">
                    <div class="flex items-center gap-2 text-amber-800 dark:text-amber-300 font-bold text-xs mb-1">
                        <i class="ph-bold ph-shield-check text-base text-amber-600"></i>
                        <span>สถานะระบบ (เฉพาะแอดมินเห็นกล่องนี้)</span>
                    </div>
                    <p class="text-[11px] text-amber-700 dark:text-amber-400 font-light mb-3 leading-relaxed">
                        ขณะนี้โมดูลทำเนียบศิษย์เก่าถูกตั้งค่า <strong>"ปิดการแสดงผล"</strong>
                        บุคคลภายนอกจะเห็นหน้าแจ้งปิดนี้อย่างถูกต้องตามที่คุณตั้งค่าไว้
                    </p>
                    <div class="flex items-center gap-2 flex-wrap">
                        <a href="alumni.php?preview=1"
                            class="px-3 py-1.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold transition-all inline-flex items-center gap-1.5 shadow-sm">
                            <i class="ph-bold ph-eye"></i> ดูหน้าเว็บจริง (Admin Preview)
                        </a>
                        <a href="<?= app_url('admin/settings/') ?>"
                            class="px-3 py-1.5 rounded-xl bg-white dark:bg-slate-700 border border-amber-300 dark:border-amber-700 text-amber-800 dark:text-amber-200 text-xs font-medium hover:bg-amber-100 transition-all inline-flex items-center gap-1.5">
                            <i class="ph-bold ph-sliders"></i> ตั้งค่าเปิด/ปิด
                        </a>
                    </div>
                </div>
            <?php endif; ?>

            <div
                class="w-20 h-20 rounded-3xl bg-orange-50 dark:bg-orange-950/50 text-[#f15927] mx-auto flex items-center justify-center text-4xl mb-5 shadow-inner">
                <i class="ph-bold ph-student"></i>
            </div>
            <h2 class="text-2xl font-black text-slate-900 dark:text-white mb-2">ทำเนียบและเครือข่ายศิษย์เก่า</h2>
            <p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-6 font-light">
                ขออภัยในความไม่สะดวก ระบบทำเนียบและเครือข่ายศิษย์เก่าปิดให้บริการชั่วคราวตามการตั้งค่าของผู้ดูแลระบบ
                กรุณากลับมาใหม่อีกครั้งในภายหลัง
            </p>
            <div class="flex flex-col gap-2.5">
                <a href="<?= app_url('') ?>"
                    class="inline-flex items-center justify-center gap-2 w-full py-3 px-6 rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-sm shadow-lg shadow-[#f15927]/25 transition-all">
                    <i class="ph-bold ph-house"></i>
                    <span>กลับสู่หน้าหลัก</span>
                </a>
            </div>
        </div>
    </div>
    <?php
    include 'includes/footer.php';
    exit;
endif;
?>

<?php if (!$isAlumniModuleEnabled && $isAdmin && $isAdminPreview): ?>
    <!-- Admin Preview Banner -->
    <div
        class="bg-gradient-to-r from-amber-500 to-orange-600 text-white px-4 py-3 shadow-md sticky top-[60px] sm:top-[72px] z-40">
        <div
            class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto flex flex-col sm:flex-row items-center justify-between gap-2.5 text-xs sm:text-sm font-medium">
            <div class="flex items-center gap-2">
                <span class="w-2 h-2 rounded-full bg-white animate-ping shrink-0"></span>
                <i class="ph-bold ph-shield-check text-lg"></i>
                <span><strong>โหมดทดสอบสำหรับผู้ดูแลระบบ (Admin Preview Mode):</strong>
                    ขณะนี้โมดูลทำเนียบศิษย์เก่าถูกตั้งค่า <strong>'ปิดการแสดงผล'</strong> สำหรับบุคคลทั่วไป
                    (บุคคลภายนอกจะเห็นหน้าแจ้งปิดระบบ)</span>
            </div>
            <div class="flex items-center gap-2">
                <a href="alumni.php"
                    class="px-3.5 py-1.5 rounded-xl bg-white/20 hover:bg-white text-white hover:text-orange-700 font-bold transition-all shrink-0 flex items-center gap-1.5 backdrop-blur-sm border border-white/30 shadow-xs">
                    <i class="ph-bold ph-lock-key"></i>
                    <span>ดูมุมมองบุคคลทั่วไป (หน้าปิดระบบ)</span>
                </a>
                <a href="<?= app_url('admin/settings/') ?>"
                    class="px-3.5 py-1.5 rounded-xl bg-white/20 hover:bg-white text-white hover:text-orange-700 font-bold transition-all shrink-0 flex items-center gap-1.5 backdrop-blur-sm border border-white/30 shadow-xs">
                    <i class="ph-bold ph-sliders"></i>
                    <span>ไปที่หน้าตั้งค่าเปิด/ปิด</span>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<style>
    :root {
        --color-orange: #f15927;
        --color-charcoal: #333333;
        --color-charcoal-dark: #222222;
        --color-charcoal-light: #4d4d4d;
    }

    .alumni-card {
        transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .alumni-card:hover {
        transform: translateY(-4px);
        box-shadow: 0 20px 35px -10px rgba(51, 51, 51, 0.12), 0 8px 16px -6px rgba(241, 89, 39, 0.15);
    }

    .mentor-glow {
        box-shadow: 0 0 0 1.5px rgba(241, 89, 39, 0.35), 0 10px 25px -5px rgba(241, 89, 39, 0.15);
    }

    /* Clean Touch Scrollbar Utilities for Unified Single-Row Action Bars */
    .no-scrollbar::-webkit-scrollbar {
        display: none !important;
        width: 0 !important;
        height: 0 !important;
    }
    .no-scrollbar {
        -ms-overflow-style: none !important;
        scrollbar-width: none !important;
    }

    /* Dimensional Solid White Hero KPI Numbers (No Gradients, High-End 3D Depth) */
    .hero-kpi-num {
        color: #ffffff !important;
        font-weight: 900 !important;
        letter-spacing: -0.035em;
        text-shadow:
            0 2px 4px rgba(0, 0, 0, 0.9),
            0 4px 12px rgba(0, 0, 0, 0.7),
            0 10px 28px rgba(0, 0, 0, 0.55),
            0 0 20px rgba(255, 255, 255, 0.25);
        -webkit-font-smoothing: antialiased;
        filter: drop-shadow(0 6px 16px rgba(0, 0, 0, 0.4));
    }

    .group:hover .hero-kpi-num {
        text-shadow:
            0 2px 4px rgba(0, 0, 0, 0.95),
            0 6px 16px rgba(0, 0, 0, 0.8),
            0 12px 32px rgba(0, 0, 0, 0.65),
            0 0 28px rgba(255, 255, 255, 0.38);
        filter: drop-shadow(0 8px 20px rgba(0, 0, 0, 0.5));
    }

    /* Bulletproof Badges & Avatars for Alumni Leadership (Solid Color - No Gradient) */
    .alumni-avatar-bg {
        background-color: #f15927 !important;
        color: #ffffff !important;
    }

    .badge-role-president {
        background-color: #ea580c !important;
        color: #ffffff !important;
        border: 1px solid #c2410c !important;
        box-shadow: 0 2px 6px -1px rgba(234, 88, 12, 0.25) !important;
    }

    .badge-role-vice-president {
        background-color: #fef3c7 !important;
        color: #92400e !important;
        border: 1px solid #fcd34d !important;
    }

    .badge-role-committee {
        background-color: #fff7ed !important;
        color: #c2410c !important;
        border: 1px solid #fdba74 !important;
    }

    .badge-role-batch-rep {
        background-color: #eef2ff !important;
        color: #4338ca !important;
        border: 1px solid #c7d2fe !important;
    }

    .badge-role-advisor {
        background-color: #1e293b !important;
        color: #fde047 !important;
        border: 1px solid #334155 !important;
    }

    .badge-role-mentor {
        background-color: #f15927 !important;
        color: #ffffff !important;
    }

    .badge-role-speaker {
        background-color: #0284c7 !important;
        color: #ffffff !important;
    }

    .pillar-card {
        transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .pillar-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 16px 30px -10px rgba(0, 0, 0, 0.08);
    }

    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }

    .custom-scrollbar::-webkit-scrollbar-track {
        background: #f5f5f5;
        border-radius: 999px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: #cccccc;
        border-radius: 999px;
    }

    .custom-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #999999;
    }

    /* SweetAlert Signature Brand Palette Override (#f15927 & #333333) */
    .swal2-popup {
        border-radius: 1.5rem !important;
        font-family: 'Prompt', 'Outfit', sans-serif !important;
        border: 1px solid rgba(51, 51, 51, 0.1) !important;
        box-shadow: 0 25px 50px -12px rgba(51, 51, 51, 0.25) !important;
    }

    .swal2-confirm {
        background-color: #f15927 !important;
        border-radius: 0.75rem !important;
        padding: 0.65rem 1.75rem !important;
        font-weight: 700 !important;
        font-size: 0.95rem !important;
        box-shadow: 0 10px 20px -5px rgba(241, 89, 39, 0.35) !important;
    }

    .swal2-cancel {
        background-color: #333333 !important;
        border-radius: 0.75rem !important;
        padding: 0.65rem 1.5rem !important;
        font-weight: 700 !important;
        font-size: 0.95rem !important;
    }

    /* Brand Inputs Focus Highlight */
    input:focus,
    select:focus,
    textarea:focus {
        border-color: #f15927 !important;
        box-shadow: 0 0 0 3px rgba(241, 89, 39, 0.15) !important;
    }

    /* Section 2: Work Status Interactive Cards (Guaranteed Active State) */
    .work-status-card {
        position: relative;
        border: 1.5px solid #e2e8f0;
        background-color: #ffffff;
        color: #333333;
        transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .work-status-card:hover {
        border-color: #f15927;
        background-color: #fffaf8;
        transform: translateY(-1px);
    }

    input.work-status-radio:checked+.work-status-card,
    input.work-status-checkbox:checked+.work-status-card,
    .work-status-card.is-selected {
        border: 2px solid #f15927 !important;
        background: #fff7f4 !important;
        color: #f15927 !important;
        box-shadow: 0 10px 22px -8px rgba(241, 89, 39, 0.3) !important;
        transform: translateY(-1px);
    }

    .work-status-card .status-check-badge {
        position: absolute;
        top: 0.45rem;
        right: 0.45rem;
        width: 1.2rem;
        height: 1.2rem;
        border-radius: 9999px;
        background-color: #f15927;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 0.7rem;
        opacity: 0;
        transform: scale(0.6);
        transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }

    input.work-status-radio:checked+.work-status-card .status-check-badge,
    input.work-status-checkbox:checked+.work-status-card .status-check-badge,
    .work-status-card.is-selected .status-check-badge {
        opacity: 1 !important;
        transform: scale(1) !important;
    }

    input.work-status-radio:checked+.work-status-card .status-subtext,
    input.work-status-checkbox:checked+.work-status-card .status-subtext,
    .work-status-card.is-selected .status-subtext {
        color: #c2410c !important;
    }

    /* Section 2: Quick-Select Suggestion Chips */
    .sec2-chip {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.65rem;
        border-radius: 0.5rem;
        font-size: 11px;
        font-weight: 600;
        border: 1px solid #e2e8f0;
        background-color: #ffffff;
        color: #475569;
        cursor: pointer;
        transition: all 0.15s ease;
    }

    .sec2-chip:hover {
        border-color: #f15927;
        background-color: #fff7f4;
        color: #f15927;
    }

    .sec2-chip.is-active {
        border-color: #f15927 !important;
        background-color: #f15927 !important;
        color: #ffffff !important;
    }

    /* 5-Tier Responsive Form Optimization (Mobile, Tablet, Notebook, Desktop, Large Screen) */
    @media (max-width: 639px) {

        #alumni-profile-form input[type="text"],
        #alumni-profile-form input[type="email"],
        #alumni-profile-form select,
        #alumni-profile-form textarea {
            font-size: 16px !important;
            /* Prevents unwanted iOS Safari auto-zoom */
            min-height: 44px;
            /* Touch-friendly tap target */
        }

        #alumni-profile-form .sec2-chip {
            padding: 0.35rem 0.65rem;
            font-size: 11px;
        }
    }

    @media (min-width: 1536px) {

        #alumni-profile-form input[type="text"],
        #alumni-profile-form input[type="email"],
        #alumni-profile-form select,
        #alumni-profile-form textarea {
            font-size: 15px;
            padding-top: 0.75rem;
            padding-bottom: 0.75rem;
        }
    }

    /* 5-Tier Responsive SweetAlert & Security Dialogs (Mobile, Tablet, Notebook, Desktop, Large Screen) */
    .swal-5tier-forced-pwd {
        width: 92vw !important;
        max-width: 360px !important;
        max-height: 90vh !important;
        overflow-y: auto !important;
        padding: 1.25rem 1rem !important;
        background-color: #ffffff !important;
    }
    .swal-5tier-forced-pwd .swal2-icon {
        width: 3.25rem !important;
        height: 3.25rem !important;
        margin: 0.5rem auto 0.75rem !important;
        border-width: 3px !important;
    }
    .swal-5tier-forced-pwd .swal2-icon .swal2-icon-content {
        font-size: 2rem !important;
    }
    .swal-5tier-forced-pwd .swal-5tier-title {
        font-size: 1.1rem !important;
        line-height: 1.35 !important;
    }
    .swal-5tier-forced-pwd .swal-5tier-body {
        font-size: 0.8125rem !important;
    }
    .swal2-title {
        word-break: normal !important;
        overflow-wrap: normal !important;
    }

    /* Tier 2: Tablet (sm: >= 640px to md: 768px) */
    @media (min-width: 640px) {
        .swal-5tier-forced-pwd {
            width: 86vw !important;
            max-width: 460px !important;
            padding: 1.65rem 1.35rem !important;
        }
        .swal-5tier-forced-pwd .swal2-icon {
            width: 3.75rem !important;
            height: 3.75rem !important;
            margin: 0.75rem auto 1rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-title {
            font-size: 1.25rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-body {
            font-size: 0.875rem !important;
        }
    }

    /* Tier 3: Notebook (md: >= 768px to lg: 1024px, and short viewports) */
    @media (min-width: 768px) {
        .swal-5tier-forced-pwd {
            width: 480px !important;
            max-width: 480px !important;
            padding: 1.75rem 1.5rem !important;
        }
        .swal-5tier-forced-pwd .swal2-icon {
            width: 3.75rem !important;
            height: 3.75rem !important;
            margin: 0.75rem auto 1rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-title {
            font-size: 1.3rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-body {
            font-size: 0.9rem !important;
        }
    }

    /* Tier 4: Desktop (lg: >= 1024px to xl: 1280px) */
    @media (min-width: 1024px) {
        .swal-5tier-forced-pwd {
            width: 520px !important;
            max-width: 520px !important;
            padding: 2rem 1.75rem !important;
        }
        .swal-5tier-forced-pwd .swal2-icon {
            width: 4.25rem !important;
            height: 4.25rem !important;
            margin: 1rem auto 1.25rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-title {
            font-size: 1.4rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-body {
            font-size: 0.9375rem !important;
        }
    }

    /* Tier 5: Large Screen (2xl: >= 1536px / 1920px+) */
    @media (min-width: 1536px) {
        .swal-5tier-forced-pwd {
            width: 600px !important;
            max-width: 600px !important;
            padding: 2.5rem 2.25rem !important;
        }
        .swal-5tier-forced-pwd .swal2-icon {
            width: 4.75rem !important;
            height: 4.75rem !important;
            margin: 1.25rem auto 1.5rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-title {
            font-size: 1.6rem !important;
        }
        .swal-5tier-forced-pwd .swal-5tier-body {
            font-size: 1.05rem !important;
        }
    }

    /* Custom sleek scrollbar for modal body */
    .custom-modal-scrollbar::-webkit-scrollbar {
        width: 6px;
    }
    .custom-modal-scrollbar::-webkit-scrollbar-track {
        background: #f1f5f9;
        border-radius: 9999px;
    }
    .custom-modal-scrollbar::-webkit-scrollbar-thumb {
        background: #cbd5e1;
        border-radius: 9999px;
    }
    .custom-modal-scrollbar::-webkit-scrollbar-thumb:hover {
        background: #94a3b8;
    }

    /* Short viewports optimization (e.g. Laptops/Notebooks with low height, mobile landscape) */
    @media (max-height: 640px) {
        #modal-set-new-password .modal-body-scrollable {
            padding: 0.75rem 1.15rem !important;
        }
        #modal-set-new-password .modal-body-scrollable > * + * {
            margin-top: 0.45rem !important;
        }
        #modal-set-new-password .modal-header-compact {
            padding: 0.6rem 1.15rem !important;
        }
        #modal-set-new-password input {
            padding-top: 0.4rem !important;
            padding-bottom: 0.4rem !important;
        }
        #modal-set-new-password #set-password-footer {
            padding: 0.5rem 1.15rem !important;
        }
        .swal-5tier-forced-pwd {
            padding: 1rem !important;
        }
        .swal-5tier-forced-pwd .swal2-icon {
            width: 2.75rem !important;
            height: 2.75rem !important;
            margin: 0.25rem auto 0.5rem !important;
        }
    }
</style>

<!-- Main Container -->
<div class="min-h-[calc(100vh-80px)] bg-[#f8f9fa] dark:bg-slate-900 pt-0 sm:pt-4 md:pt-6 pb-28 lg:pb-16 font-sans overflow-x-hidden">

    <?php if (!$isAlumniModuleEnabled && $isAdmin): ?>
        <div class="w-full max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 xl:px-10 2xl:px-12 pt-4">
            <!-- Admin Notice Banner (Visible only to Admin when module is disabled) -->
            <div
                class="mb-5 p-4 rounded-2xl bg-amber-500/10 border border-amber-500/30 text-amber-900 dark:text-amber-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs sm:text-sm  shadow-sm">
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

    <!-- Hero Header (Senior Engineer & Enterprise University Design - Edge-to-Edge on Computer Screens / Rounded on Mobile & Tablet) -->
    <div class="w-full mb-5 sm:mb-7 md:mb-9 lg:mb-10 fade-in">
        <div class="w-full max-w-[1700px] lg:max-w-none 2xl:max-w-none px-3 sm:px-5 md:px-6 lg:px-0 mx-auto">
            <div id="alumni-hero-card"
                class="rounded-2xl sm:rounded-3xl md:rounded-[32px] lg:rounded-none relative overflow-hidden bg-gradient-to-br from-[#0a0e17] via-[#101626] to-[#181f33] border-y lg:border-y border-slate-800/80 shadow-2xl">

                <!-- Campus Architecture Backdrop with Multi-Layered Cinematic Gradients -->
                <div class="absolute inset-0 pointer-events-none overflow-hidden z-0 select-none">
                    <img src="<?= app_url('assets/images/bg-splash.jpg') ?>"
                        alt="คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย"
                        class="w-full h-full object-cover object-[70%_25%] opacity-80 sm:opacity-90 lg:opacity-95 contrast-[1.06] brightness-[1.05] saturate-[1.12]"
                        style="mask-image: linear-gradient(105deg, transparent 0%, transparent 18%, rgba(0,0,0,0.25) 36%, rgba(0,0,0,0.8) 60%, black 80%); -webkit-mask-image: linear-gradient(105deg, transparent 0%, transparent 18%, rgba(0,0,0,0.25) 36%, rgba(0,0,0,0.8) 60%, black 80%);" />

                    <!-- 1. Horizontal Gradient: Text Protection & Luminous Top-Right Sky -->
                    <div class="absolute inset-0"
                        style="background: linear-gradient(95deg, #0a0e17 0%, #0a0e17 30%, rgba(10, 14, 23, 0.92) 46%, rgba(16, 22, 38, 0.55) 64%, rgba(24, 31, 51, 0.12) 82%, transparent 94%);">
                    </div>

                    <!-- 2. Bottom Gradient Blend: Fades gracefully into deep obsidian behind the stats strip across ALL 6 columns -->
                    <div class="absolute inset-0 pointer-events-none"
                        style="background: linear-gradient(to top, #0a0e17 0%, rgba(10, 14, 23, 0.96) 24%, rgba(16, 22, 38, 0.55) 45%, transparent 68%);">
                    </div>

                    <!-- 3. Top-Right Ambient Daylight / Mountain Sky Glow (Luminance Booster) -->
                    <div
                        class="absolute -top-16 -right-16 w-80 sm:w-96 2xl:w-[32rem] h-80 sm:h-96 2xl:h-[32rem] bg-sky-400/20 rounded-full blur-[80px] mix-blend-screen pointer-events-none">
                    </div>

                    <!-- 4. Ambient Warm Orange Accent Glow (#f15927 Faculty Signature) -->
                    <div
                        class="absolute top-1/4 right-1/4 w-72 sm:w-96 2xl:w-[36rem] h-72 sm:h-96 2xl:h-[36rem] bg-[#f15927]/16 rounded-full blur-[90px] mix-blend-screen pointer-events-none">
                    </div>

                    <!-- 5. Ambient Deep Tech Blue Accent Glow (#1b3e85 University Prestige) -->
                    <div
                        class="absolute -top-12 left-1/3 w-80 sm:w-[32rem] h-80 sm:h-[32rem] bg-[#1b3e85]/25 rounded-full blur-[100px] mix-blend-screen pointer-events-none">
                    </div>

                    <!-- 6. Mobile Protection Overlay -->
                    <div class="absolute inset-0 bg-[#0a0e17]/92 sm:hidden pointer-events-none"></div>
                </div>

                <!-- Inner Content Container aligned with site grid -->
                <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-6 sm:px-10 md:px-14 lg:px-20 xl:px-24 2xl:px-28 py-6 sm:py-8 md:py-9 lg:py-11 xl:py-12 relative z-10">
                    <div class="max-w-2xl lg:max-w-4xl xl:max-w-5xl 2xl:max-w-6xl">
                        <!-- Institutional Kicker -->
                        <div
                            class="inline-flex items-center gap-2 px-3.5 sm:px-4 py-1.5 rounded-full bg-slate-800/90 hover:bg-slate-700 border border-slate-700 text-slate-200 text-xs sm:text-sm font-medium mb-3 shadow-xs transition-all">
                            <span class="w-2 h-2 rounded-full bg-[#f15927] animate-pulse shrink-0"></span>
                            <i class="ph-bold ph-buildings text-[#f15927] text-xs sm:text-sm shrink-0"></i>
                            <span class="tracking-wide">คณะเทคโนโลยีดิจิทัล • มหาวิทยาลัยราชภัฏเชียงราย</span>
                        </div>

                        <!-- Main Title (Responsive 5-Tier) -->
                        <h1
                            class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl xl:text-5xl 2xl:text-6xl font-black text-white tracking-tight leading-[1.18] mb-3">
                            ทำเนียบและเครือข่ายศิษย์เก่า<br>
                            <span class="text-[#f15927] drop-shadow-sm">DIGIT Alumni Network</span>
                        </h1>

                        <!-- Narrative Description (Fluid across 5 screen sizes) -->
                        <p
                            class="text-slate-200 text-xs sm:text-sm md:text-base mb-4 leading-relaxed font-normal max-w-2xl lg:max-w-3xl xl:max-w-4xl" style="color: #e2e8f0;">
                            เครือข่ายศิษย์เก่า DIGIT เชื่อมโยงสายสัมพันธ์ ส่งต่อโอกาสงาน และให้คำปรึกษาแก่น้องๆ
                        </p>

                        <!-- PDPA Trust Badge -->
                        <div
                            class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-slate-900 border border-emerald-500/50 text-emerald-300 text-xs sm:text-sm font-medium shadow-xs mb-5 sm:mb-6">
                            <i class="ph-fill ph-shield-check text-emerald-400 text-sm sm:text-base shrink-0"></i>
                            <span>ระบบรักษาความปลอดภัยข้อมูลตามมาตรฐาน PDPA</span>
                        </div>
                    </div>

                    <!-- 5-Tier Responsive Action Bar: 2 Rows on Mobile/Tablet (<1024px), 1 Row on Large Screens / Notebook / Desktop (>=1024px) -->
                    <div class="flex flex-col lg:flex-row items-stretch lg:items-center gap-2 sm:gap-2.5 lg:gap-2 xl:gap-2.5 2xl:gap-3 pt-1 w-full max-w-full">
                        <!-- Row 1 on Mobile/Tablet: Primary Alumni Registration/Update Button -->
                        <?php if ($isAlumniRegActive || $isAdminPreview): ?>
                            <button type="button" onclick="switchAlumniMode('register')" id="hero-btn-primary-register"
                                class="w-full lg:w-auto shrink-0 px-4 sm:px-5 lg:px-4 xl:px-5 py-2.5 sm:py-3 rounded-xl sm:rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-xs sm:text-sm lg:text-xs xl:text-sm 2xl:text-base shadow-md shadow-[#f15927]/30 hover:shadow-lg hover:shadow-[#f15927]/40 active:scale-[0.98] transition-all flex items-center justify-center gap-2 cursor-pointer h-11 sm:h-11 lg:h-11 xl:h-12"
                                title="ลงทะเบียน / อัปเดตข้อมูล">
                                <i class="ph-bold ph-user-plus text-sm sm:text-base lg:text-base xl:text-lg shrink-0"></i>
                                <span>ลงทะเบียน / อัปเดตข้อมูล</span>
                                <?php if (!$isAlumniRegActive && $isAdminPreview): ?>
                                    <span
                                        class="text-[9px] sm:text-[10px] bg-black/40 px-1.5 py-0.5 rounded text-amber-200 font-normal">Preview</span>
                                <?php endif; ?>
                            </button>
                        <?php endif; ?>

                        <!-- Row 2 on Mobile/Tablet (4 equal columns): Unified Executive Glass Actions (Harmonized) -->
                        <div class="grid grid-cols-4 lg:flex lg:flex-nowrap items-center gap-1.5 sm:gap-2 lg:gap-2 xl:gap-2.5 2xl:gap-3 w-full lg:w-auto">
                            <!-- 2. ค้นหาทำเนียบศิษย์เก่า -->
                            <button type="button" onclick="quickJumpToDirectorySearch()"
                                class="w-full lg:w-auto shrink-0 px-2 sm:px-3 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-700/80 hover:border-white/30 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm  transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-11 xl:h-12 shadow-xs hover:shadow-md"
                                title="ค้นหาทำเนียบศิษย์เก่า">
                                <i class="ph-bold ph-magnifying-glass text-xs sm:text-sm lg:text-sm xl:text-base text-[#f15927] shrink-0"></i>
                                <span class="inline sm:hidden whitespace-nowrap">ค้นหา</span>
                                <span class="hidden sm:inline lg:hidden xl:inline">ค้นหาทำเนียบศิษย์เก่า</span>
                                <span class="hidden lg:inline xl:hidden">ค้นหาทำเนียบ</span>
                            </button>

                            <!-- 3. ประเมินผู้ใช้บัณฑิต -->
                            <a href="employer_survey.php"
                                class="w-full lg:w-auto shrink-0 px-2 sm:px-3 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-700/80 hover:border-indigo-400/50 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm  transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-11 xl:h-12 shadow-xs hover:shadow-md"
                                title="แบบประเมินความพึงพอใจของผู้ใช้บัณฑิตสำหรับสถานประกอบการและนายจ้าง">
                                <i class="ph-bold ph-buildings text-indigo-400 text-xs sm:text-sm lg:text-sm xl:text-base shrink-0"></i>
                                <span class="inline sm:hidden whitespace-nowrap">ประเมิน</span>
                                <span class="hidden sm:inline lg:hidden xl:inline">ประเมินผู้ใช้บัณฑิต</span>
                                <span class="hidden lg:inline xl:hidden">ประเมินบัณฑิต</span>
                            </a>

                            <!-- 4. บอร์ดรับสมัครงาน & ฝึกงาน -->
                            <?php if ($isJobsModuleEnabled): ?>
                                <a href="jobs.php"
                                    class="w-full lg:w-auto shrink-0 px-2 sm:px-3 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-700/80 hover:border-emerald-400/50 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm  transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-11 xl:h-12 shadow-xs hover:shadow-md"
                                    title="บอร์ดรับสมัครงานและฝึกงาน">
                                    <i class="ph-bold ph-briefcase text-emerald-400 text-xs sm:text-sm lg:text-sm xl:text-base shrink-0"></i>
                                    <span class="inline sm:hidden whitespace-nowrap">หางาน</span>
                                    <span class="hidden sm:inline lg:hidden xl:inline">บอร์ดรับสมัครงาน & ฝึกงาน</span>
                                    <span class="hidden lg:inline xl:hidden">บอร์ดงาน & ฝึกงาน</span>
                                    <i class="ph-bold ph-arrow-up-right text-[9px] sm:text-[10px] xl:text-xs opacity-60 shrink-0 hidden sm:inline"></i>
                                </a>
                            <?php endif; ?>

                            <!-- 5. คู่มือการใช้งาน -->
                            <button type="button" onclick="openAlumniManualModal()"
                                class="w-full lg:w-auto shrink-0 px-2 sm:px-3 lg:px-2.5 xl:px-3.5 2xl:px-4 py-2 sm:py-2.5 rounded-xl sm:rounded-2xl bg-slate-800/90 hover:bg-slate-700 border border-slate-700/80 hover:border-amber-400/50 text-white font-semibold text-[11px] sm:text-xs lg:text-xs xl:text-sm  transition-all flex flex-col sm:flex-row items-center justify-center gap-1 sm:gap-1.5 md:gap-2 cursor-pointer h-11 sm:h-11 lg:h-11 xl:h-12 shadow-xs hover:shadow-md"
                                title="คู่มือการใช้งานระบบทำเนียบศิษย์เก่า">
                                <i class="ph-bold ph-book-open text-amber-400 text-xs sm:text-sm lg:text-sm xl:text-base shrink-0"></i>
                                <span class="inline sm:hidden whitespace-nowrap">คู่มือ</span>
                                <span class="hidden sm:inline lg:hidden xl:inline">คู่มือการใช้งาน</span>
                                <span class="hidden lg:inline xl:hidden">คู่มือ</span>
                            </button>
                        </div>
                    </div>

                    <!-- Live Aggregate Metrics (Executive Divider Stat Strip) -->
                    <!-- Responsive: Mobile 2-col, Tablet 3-col, Notebook / Desktop / Large Screen 6-col with vertical dividers -->
                    <div
                        class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-y-3 gap-x-3 sm:gap-y-4 sm:gap-x-5 lg:gap-0 lg:divide-x lg:divide-white/15 mt-4 sm:mt-7 2xl:mt-9 pt-4 sm:pt-6 2xl:pt-8 border-t border-white/15 relative z-10 text-white">
                        <!-- 1. Total Alumni -->
                        <div onclick="switchAlumniMode('directory')"
                            class="cursor-pointer group lg:pr-3 xl:pr-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                            <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                                <span
                                    class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                    id="stat-total-alumni"><?= number_format($initialTotalAlumni) ?></span>
                                <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-[#f15927]">คน</span>
                            </div>
                            <div
                                class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-orange-300 font-medium transition-colors min-w-0">
                                <i class="ph-fill ph-graduation-cap text-[#f15927] text-xs sm:text-sm md:text-base shrink-0"></i>
                                <span class="truncate">ศิษย์เก่าในระบบ</span>
                            </div>
                        </div>

                        <!-- 2. Employment Rate -->
                        <div onclick="switchAlumniMode('insights')"
                            class="cursor-pointer group lg:px-3 xl:px-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                            <div class="flex items-baseline gap-0.5 sm:gap-1 lg:gap-1.5 mb-1">
                                <span
                                    class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                    id="stat-employment-rate"><?= $initialEmploymentRate ?></span>
                                <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-emerald-400">%</span>
                            </div>
                            <div
                                class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-emerald-300 font-medium transition-colors min-w-0">
                                <i class="ph-fill ph-briefcase text-emerald-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                                <span class="truncate">มีงานทำ / ผู้ประกอบการ</span>
                            </div>
                        </div>

                        <!-- 3. Mentors -->
                        <div onclick="quickFilterJump('mentor')"
                            class="cursor-pointer group lg:px-3 xl:px-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                            <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                                <span
                                    class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                    id="stat-mentor-count"><?= number_format($initialMentorCount) ?></span>
                                <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-orange-400">คน</span>
                            </div>
                            <div
                                class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-orange-300 font-medium transition-colors min-w-0">
                                <i class="ph-fill ph-hand-heart text-[#f15927] text-xs sm:text-sm md:text-base shrink-0"></i>
                                <span class="truncate">พี่เลี้ยงที่ปรึกษา</span>
                            </div>
                        </div>

                        <!-- 4. Guest Speakers -->
                        <div onclick="quickFilterJump('speaker')"
                            class="cursor-pointer group lg:px-3 xl:px-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                            <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                                <span
                                    class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                    id="stat-speaker-count"><?= number_format($initialSpeakerCount) ?></span>
                                <span class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-sky-400">คน</span>
                            </div>
                            <div
                                class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-sky-300 font-medium transition-colors min-w-0">
                                <i class="ph-fill ph-microphone-stage text-sky-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                                <span class="truncate">วิทยากรรับเชิญ</span>
                            </div>
                        </div>

                        <!-- 5. Job Openings / Vacancies -->
                        <div onclick="quickFilterJump('vacancy')"
                            class="cursor-pointer group lg:px-3 xl:px-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                            <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                                <span
                                    class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                    id="stat-vacancy-count"><?= number_format($initialJobVacancies) ?></span>
                                <span
                                    class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-purple-400">แห่ง</span>
                            </div>
                            <div
                                class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-purple-300 font-medium transition-colors min-w-0">
                                <i class="ph-fill ph-megaphone text-purple-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                                <span class="truncate">เปิดรับงาน / ฝึกงาน</span>
                            </div>
                        </div>

                        <!-- 6. Work Provinces -->
                        <div onclick="switchAlumniMode('insights')"
                            class="cursor-pointer group lg:pl-3 xl:pl-5 flex flex-col justify-between transition-all duration-300 min-w-0">
                            <div class="flex items-baseline gap-1 sm:gap-1.5 lg:gap-2 mb-1">
                                <span
                                    class="hero-kpi-num text-2xl sm:text-3xl md:text-4xl lg:text-[40px] xl:text-[50px] 2xl:text-[64px] font-black tracking-tight leading-none text-white group-hover:scale-105 transition-transform origin-left tabular-nums"
                                    id="stat-province-count"><?= number_format($initialProvinceCount) ?></span>
                                <span
                                    class="text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-rose-400">จังหวัด</span>
                            </div>
                            <div
                                class="flex items-center gap-1 sm:gap-1.5 text-[11px] sm:text-xs md:text-sm lg:text-sm xl:text-base text-slate-200/90 group-hover:text-rose-300 font-medium transition-colors min-w-0">
                                <i class="ph-fill ph-map-pin-line text-rose-400 text-xs sm:text-sm md:text-base shrink-0"></i>
                                <span class="truncate">จังหวัดที่ทำงาน</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Rest of Alumni Page: Contained in Standard Max-Width -->
    <div class="w-full max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-3 sm:px-5 md:px-6 lg:px-8 xl:px-10 2xl:px-12">

        <!-- Mode Navigation Bar (Modern Balanced Responsive Segmented Control - 5-Tier Responsive) -->
        <div id="alumni-mode-switcher"
            class="scroll-mt-20 sm:scroll-mt-24 bg-white dark:bg-[#1a1d24] rounded-2xl 2xl:rounded-3xl shadow-sm border border-slate-200/90 dark:border-slate-800 p-2 sm:p-2 2xl:p-3 mb-5 sm:mb-6 2xl:mb-8">
            
            <!-- Mobile Mode Switcher Dropdown (sm:hidden) -->
            <div class="sm:hidden space-y-2.5">
                <div class="relative">
                    <select id="mobileAlumniModeSelect" onchange="onMobileAlumniModeChange(this.value)"
                        class="w-full appearance-none pl-4 pr-10 py-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-slate-50 dark:bg-slate-800 text-slate-900 dark:text-white font-bold text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition shadow-xs cursor-pointer">
                        <option value="directory" selected>👥 ทำเนียบศิษย์เก่า (<?= number_format($initialTotalAlumni) ?> คน)</option>
                        <?php if ($isJobsModuleEnabled): ?>
                            <option value="jobs">💼 บอร์ดตำแหน่งงาน & ฝึกงาน (Jobs Hub)</option>
                        <?php endif; ?>
                        <option value="insights">📊 ภาวะการมีงานทำ & สถิติเครือข่าย</option>
                        <?php if ($isAlumniRegActive || $isAdminPreview): ?>
                            <option value="register">📝 ลงทะเบียน / อัปเดตข้อมูล</option>
                        <?php endif; ?>
                    </select>
                    <div class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                        <i class="ph-bold ph-caret-down text-base"></i>
                    </div>
                </div>

                <!-- Dynamic Mobile Alumni Hint Card (Modern Themed Info Card) -->
                <div id="mobileAlumniHint"
                    class="p-3.5 rounded-2xl bg-orange-50/70 dark:bg-slate-800/80 border border-orange-200/80 dark:border-slate-700/80 text-xs transition-all flex items-start gap-3">
                    <div id="mobileAlumniIconBox"
                        class="w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-base font-bold shadow-2xs mt-0.5 bg-orange-100 text-[#f15927] border border-orange-200/80">
                        <i id="mobileAlumniIcon" class="ph-bold ph-users-three"></i>
                    </div>
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center justify-between gap-2 mb-1 flex-wrap">
                            <span id="mobileAlumniBadge"
                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-orange-100 text-[#ea580c] dark:bg-orange-950/60 dark:text-orange-300 border border-orange-200/60 shadow-2xs">ทำเนียบศิษย์เก่า</span>
                            <span id="mobileAlumniMeta"
                                class="text-[10px] font-semibold px-2 py-0.5 rounded-md bg-white/90 dark:bg-slate-700 text-orange-700 dark:text-orange-300 border border-orange-200/50 shadow-2xs truncate"><?= number_format($initialTotalAlumni) ?> คนในระบบ</span>
                        </div>
                        <p id="mobileAlumniDesc"
                            class="text-slate-600 dark:text-slate-300 text-[11px] leading-relaxed break-normal">ค้นหาเครือข่ายรุ่นพี่ตามสาขาวิชา รุ่นปีที่จบ หรือสายอาชีพ พร้อมช่องทางติดต่อ</p>
                    </div>
                </div>
            </div>

            <!-- Desktop Mode Buttons Grid (hidden sm:grid) -->
            <div class="hidden sm:grid grid-cols-2 md:grid-cols-4 gap-1.5 sm:gap-2 2xl:gap-3 w-full">
                <!-- 1. Alumni Directory (ทำเนียบศิษย์เก่า) -->
                <button type="button" id="tab-btn-directory" onclick="switchAlumniMode('directory')"
                    class="w-full py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 px-2 sm:px-2.5 lg:px-3 2xl:px-4 rounded-xl 2xl:rounded-2xl font-bold text-xs sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg transition-all flex items-center justify-center gap-1 sm:gap-1.5 2xl:gap-2 bg-[#f15927] text-white shadow-sm cursor-pointer">
                    <i class="ph-bold ph-address-book text-sm sm:text-base lg:text-lg 2xl:text-xl shrink-0"></i>
                    <span class="truncate">ทำเนียบศิษย์เก่า</span>
                    <span id="badge-directory-count"
                        class="px-1.5 sm:px-2 py-0.5 text-[10px] sm:text-[11px] 2xl:text-xs rounded-full bg-white/20 text-white font-bold"><?= number_format($initialTotalAlumni) ?></span>
                </button>

                <!-- 2. Jobs & Internships Hub (บอร์ดตำแหน่งงาน & ฝึกงาน) -->
                <?php if ($isJobsModuleEnabled): ?>
                    <a href="jobs.php"
                        class="w-full py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 px-2 sm:px-2.5 lg:px-3 2xl:px-4 rounded-xl 2xl:rounded-2xl font-semibold text-xs sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg transition-all flex items-center justify-center gap-1 sm:gap-1.5 2xl:gap-2 text-slate-700 dark:text-slate-300 hover:text-[#f15927] hover:bg-slate-50 dark:hover:bg-slate-800/80 cursor-pointer">
                        <i class="ph-bold ph-briefcase text-sm sm:text-base lg:text-lg 2xl:text-xl shrink-0 text-blue-500"></i>
                        <span class="truncate">บอร์ดตำแหน่งงาน & ฝึกงาน</span>
                        <i class="ph-bold ph-arrow-up-right text-[10px] sm:text-xs opacity-60 shrink-0"></i>
                    </a>
                <?php endif; ?>

                <!-- 3. Graduate Employment & Network Insights (ภาวะการมีงานทำ & สถิติเครือข่าย) -->
                <button type="button" id="tab-btn-insights" onclick="switchAlumniMode('insights')"
                    class="w-full py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 px-2 sm:px-2.5 lg:px-3 2xl:px-4 rounded-xl 2xl:rounded-2xl font-semibold text-xs sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg transition-all flex items-center justify-center gap-1 sm:gap-1.5 2xl:gap-2 text-slate-700 dark:text-slate-300 hover:text-[#f15927] hover:bg-slate-50 dark:hover:bg-slate-800/80 cursor-pointer">
                    <i class="ph-bold ph-chart-line-up text-sm sm:text-base lg:text-lg 2xl:text-xl shrink-0 text-emerald-500"></i>
                    <span class="truncate">ภาวะการมีงานทำ & สถิติ</span>
                </button>

                <!-- 4. Register & Update Profile (ขึ้นทะเบียน / อัปเดตข้อมูล) -->
                <?php if ($isAlumniRegActive || $isAdminPreview): ?>
                    <button type="button" id="tab-btn-register" onclick="switchAlumniMode('register')"
                        class="w-full py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 px-2 sm:px-2.5 lg:px-3 2xl:px-4 rounded-xl 2xl:rounded-2xl font-semibold text-xs sm:text-xs md:text-sm lg:text-sm xl:text-base 2xl:text-lg transition-all flex items-center justify-center gap-1 sm:gap-1.5 2xl:gap-2 text-slate-700 dark:text-slate-300 hover:text-[#f15927] hover:bg-slate-50 dark:hover:bg-slate-800/80 cursor-pointer">
                        <i class="ph-bold ph-user-plus text-sm sm:text-base lg:text-lg 2xl:text-xl shrink-0 text-[#f15927]"></i>
                        <span class="truncate">ขึ้นทะเบียน / อัปเดตข้อมูล</span>
                        <?php if (!$isAlumniRegActive && $isAdminPreview): ?>
                            <span class="text-[9px] 2xl:text-xs bg-amber-100 text-amber-800 px-1 rounded ml-1">Preview</span>
                        <?php endif; ?>
                    </button>
                <?php endif; ?>
            </div>
        </div>

        <div id="view-alumni-directory" class="scroll-mt-20 sm:scroll-mt-24 space-y-6">

            <!-- Search & Advanced Filter Panel -->
            <div class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 p-4 sm:p-5 lg:p-6">
                <!-- Row 1: Search + Primary Dropdowns (5-Tier Responsive) -->
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-12 gap-3 sm:gap-3.5">
                    <!-- Search Input (Clean, No Icon) -->
                    <div class="sm:col-span-2 md:col-span-6 lg:col-span-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">ค้นหาศิษย์เก่า / ทักษะ /
                            บริษัท</label>
                        <div class="relative">
                            <input type="text" id="filter-search" oninput="debounceLoadAlumni()"
                                placeholder="ชื่อ, รหัส, บริษัท, ตำแหน่ง, ทักษะ, จังหวัด..."
                                class="w-full pl-3.5 pr-14 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <button type="button" id="btn-clear-search" onclick="clearSearchBox()"
                                class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-700 text-xs font-semibold">
                                <span class="px-2 py-0.5 rounded-md hover:bg-slate-200 transition-colors">ล้าง</span>
                            </button>
                        </div>
                    </div>

                    <!-- Major Filter -->
                    <div class="sm:col-span-1 md:col-span-3 lg:col-span-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">สาขาวิชาที่จบ</label>
                        <select id="filter-major" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="">ทุกสาขาวิชา</option>
                            <option value="วิศวกรรมคอมพิวเตอร์">วิศวกรรมคอมพิวเตอร์ (CE)</option>
                            <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์ (CS)</option>
                            <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ (IT)</option>
                            <option value="เทคโนโลยีสื่อดิจิทัล">เทคโนโลยีสื่อดิจิทัล (DMT)</option>
                            <option value="สื่อศิลปะและการออกแบบ">สื่อศิลปะและการออกแบบ (MAD)</option>
                            <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ">เทคโนโลยีดิจิทัลเพื่อธุรกิจ (DBT)</option>
                            <option value="เทคโนโลยีปัญญาประดิษฐ์">เทคโนโลยีปัญญาประดิษฐ์ (AI)</option>
                        </select>
                    </div>

                    <!-- Career Field Filter -->
                    <div class="sm:col-span-1 md:col-span-3 lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">สายงานอาชีพ</label>
                        <select id="filter-career-field" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="">ทุกสายงานอาชีพ</option>
                            <option value="software_dev">Software Dev</option>
                            <option value="data_ai">Data & AI</option>
                            <option value="network_sec">Network & Sec</option>
                            <option value="ux_media">UX/UI & Media</option>
                            <option value="it_support">IT Support</option>
                            <option value="digital_biz">Digital Biz</option>
                            <option value="gov_edu">ราชการ/ศึกษา</option>
                            <option value="entrepreneur">ผู้ประกอบการ</option>
                            <option value="other">สายงานดิจิทัลและอื่นๆ</option>
                        </select>
                    </div>

                    <!-- Batch Gen Filter -->
                    <div class="sm:col-span-1 md:col-span-3 lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">รหัสรุ่น (Batch)</label>
                        <select id="filter-batch-gen" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="">ทุกรหัสรุ่น (All)</option>
                        </select>
                    </div>

                    <!-- Grad Year Filter -->
                    <div class="sm:col-span-1 md:col-span-3 lg:col-span-2">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">ปีที่จบ (พ.ศ.)</label>
                        <select id="filter-grad-year" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="">ทุกปีที่จบ</option>
                        </select>
                    </div>
                </div>

                <!-- Row 2: Secondary Filters (Work Status, Province, Sort, Reset) -->
                <div
                    class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 lg:grid-cols-12 gap-3 sm:gap-3.5 mt-3.5 pt-3.5 border-t border-slate-100 items-end">
                    <div class="sm:col-span-1 md:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">สถานะและบทบาท</label>
                        <select id="filter-work-status" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="">ทั้งหมด (สถานะและบทบาท)</option>
                            <optgroup label="── สถานะการทำงาน ──">
                                <option value="employed">พนักงานบริษัท / ข้าราชการ</option>
                                <option value="business">ธุรกิจส่วนตัว / ผู้ประกอบการ</option>
                                <option value="freelance">ฟรีแลนซ์ / อาชีพอิสระ</option>
                                <option value="study">กำลังศึกษาต่อ (ป.โท / ป.เอก)</option>
                                <option value="looking">กำลังมองหางาน (Open to Work)</option>
                            </optgroup>
                            <optgroup label="── เครือข่าย & บทบาทพิเศษ ──">
                                <option value="mentor">พร้อมเป็น Mentor ให้คำปรึกษา</option>
                                <option value="speaker">วิทยากรพิเศษ</option>
                                <option value="vacancy">มีตำแหน่งงานว่าง</option>
                                <option value="flexible">ทำงานแบบ Remote / Hybrid</option>
                            </optgroup>
                        </select>
                    </div>

                    <div class="sm:col-span-1 md:col-span-2 lg:col-span-3">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">จังหวัดที่ปฏิบัติงาน</label>
                        <select id="filter-province" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="">ทุกจังหวัด</option>
                        </select>
                    </div>

                    <div class="sm:col-span-2 md:col-span-3 lg:col-span-4">
                        <label class="block text-xs font-semibold text-slate-600 mb-1.5">การจัดเรียงแสดงผล</label>
                        <select id="filter-sort-by" onchange="loadAlumniDirectory(1)"
                            class="w-full px-3 py-2.5 bg-slate-50/70 hover:bg-slate-50 focus:bg-white border border-slate-200/90 hover:border-slate-300 rounded-xl text-xs sm:text-sm text-slate-800 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 transition-all font-medium">
                            <option value="recommended">แนะนำ (แกนนำ • Mentor • มีงานว่าง)</option>
                            <option value="leadership">แกนนำ / กรรมการชมรมขึ้นก่อน</option>
                            <option value="latest">อัปเดตข้อมูลล่าสุด</option>
                            <option value="grad_desc">ปีที่จบ (รุ่นใหม่ -> รุ่นอาวุโส)</option>
                            <option value="grad_asc">ปีที่จบ (รุ่นอาวุโส -> รุ่นใหม่)</option>
                            <option value="name_asc">ชื่อ-นามสกุล (ก - ฮ)</option>
                        </select>
                    </div>

                    <!-- Reset Filters Button (No Icon) -->
                    <div class="sm:col-span-2 md:col-span-1 lg:col-span-2 flex items-center justify-end">
                        <button type="button" onclick="resetAlumniFilters()"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 active:bg-slate-300 text-slate-700 text-xs sm:text-sm font-semibold transition-all text-center shrink-0 cursor-pointer">
                            ล้างตัวกรอง
                        </button>
                    </div>
                </div>

                <!-- Active Filters Tray (No Icons) -->
                <div id="active-filters-tray"
                    class="hidden flex-wrap items-center gap-2 mt-3 pt-3 border-t border-slate-100">
                    <span class="text-xs font-semibold text-slate-500 shrink-0">
                        ตัวกรองที่เปิดอยู่:
                    </span>
                    <div id="active-filters-list" class="flex flex-wrap items-center gap-1.5"></div>
                    <button type="button" onclick="resetAlumniFilters()"
                        class="text-xs text-[#f15927] hover:text-[#d94a1d] hover:underline font-semibold ml-1 cursor-pointer">
                        ล้างทั้งหมด
                    </button>
                </div>
            </div>

            <!-- Unified Alumni Directory Header (Simple, clean, relaxing on the eyes) -->
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 px-1">
                <div class="flex items-center gap-3">
                    <span
                        class="w-9 h-9 rounded-xl bg-orange-50 text-[#f15927] border border-orange-100 flex items-center justify-center text-base font-bold shadow-2xs">
                        <i class="ph-bold ph-users-three"></i>
                    </span>
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-[#333333] tracking-tight">ทำเนียบศิษย์เก่า DIGIT
                        </h2>
                        <p class="text-xs text-slate-500">เครือข่าย ประสบการณ์ และข้อคิดสร้างแรงบันดาลใจจากรุ่นพี่</p>
                    </div>
                </div>
                <div class="flex items-center gap-2 flex-wrap">
                    <div
                        class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white border border-slate-200/80 text-xs font-semibold text-slate-600 shadow-2xs w-fit">
                        <span class="w-2 h-2 rounded-full bg-[#f15927]"></span>
                        <span id="alumni-result-summary">กำลังโหลดข้อมูล...</span>
                        <span id="alumni-result-summary-badge" class="hidden font-bold text-[#f15927]">0 คน</span>
                    </div>
                    <!-- View mode switcher: List vs Grid -->
                    <div
                        class="inline-flex items-center bg-slate-100 p-0.5 rounded-xl border border-slate-200/80 shadow-2xs">
                        <button type="button" id="btn-view-list" onclick="setDirectoryViewMode('list')"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 bg-white text-slate-900 shadow-xs transition-all cursor-pointer"
                            title="แสดงแบบแถวรายการ (List View)">
                            <i class="ph-bold ph-list-dashes text-sm text-[#f15927]"></i>
                            <span class="hidden sm:inline">รายการ</span>
                        </button>
                        <button type="button" id="btn-view-grid" onclick="setDirectoryViewMode('grid')"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 text-slate-500 hover:text-slate-800 transition-all cursor-pointer"
                            title="แสดงแบบตารางการ์ด (Grid View)">
                            <i class="ph-bold ph-squares-four text-sm"></i>
                            <span class="hidden sm:inline">การ์ด</span>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Directory Cards Grid / List Container (Default: แบบเรียงแถว / Row List) -->
            <div id="alumni-grid-container" class="space-y-3.5">
                <!-- Skeleton Loader (Row format) -->
                <?php for ($i = 0; $i < 4; $i++): ?>
                    <div
                        class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/80 shadow-2xs animate-pulse flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                        <div class="flex items-center gap-4 min-w-0 flex-1">
                            <div class="w-14 h-14 rounded-2xl bg-slate-200 shrink-0"></div>
                            <div class="flex-1 space-y-2 min-w-0">
                                <div class="h-4 bg-slate-200 rounded w-48"></div>
                                <div class="h-3 bg-slate-100 rounded w-72"></div>
                                <div class="h-3 bg-slate-100 rounded w-36"></div>
                            </div>
                        </div>
                        <div class="flex items-center gap-3 shrink-0">
                            <div class="h-6 w-24 bg-slate-100 rounded-lg"></div>
                            <div class="h-9 w-28 bg-slate-200 rounded-xl"></div>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <!-- Pagination Controls -->
            <div id="alumni-pagination" class="flex items-center justify-center gap-2 pt-4"></div>
        </div>

        <!-- =====================================================================
             VIEW 2: NETWORK INSIGHTS & INTERACTIVE MAP (สถิติสายอาชีพ & แผนที่เครือข่าย)
             ===================================================================== -->
        <div id="view-alumni-insights" class="scroll-mt-20 sm:scroll-mt-24 hidden space-y-6 2xl:space-y-8">
            <!-- Executive Insights Header Card -->
            <div class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 p-5 sm:p-7 2xl:p-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] border border-orange-200/80 text-xs font-bold uppercase tracking-wider">
                                <i class="ph-fill ph-chart-donut"></i> Alumni Career & Network Analytics
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200/80 text-xs font-semibold">
                                <i class="ph-fill ph-shield-check text-emerald-600"></i>
                                สถิติภาพรวมความปลอดภัยตามมาตรฐาน PDPA
                            </span>
                        </div>
                        <h2 class="text-xl sm:text-2xl 2xl:text-3xl font-extrabold text-[#333333]">
                            สถิติภาพรวมและเครือข่ายวิชาชีพศิษย์เก่า DIGIT</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                            ข้อมูลการกระจายตัวของบัณฑิตตามกลุ่มสายอาชีพ ทักษะความเชี่ยวชาญดิจิทัล
                            และสถานที่ปฏิบัติงานทั่วประเทศ
                            เพื่อสะท้อนความสำเร็จของหลักสูตรและเป็นข้อมูลประกอบการตัดสินใจของนักศึกษารุ่นน้อง
                        </p>
                    </div>
                    <div class="flex items-center gap-2.5 shrink-0">
                        <button type="button" onclick="switchAlumniMode('directory')"
                            class="w-full sm:w-auto px-4 py-2.5 rounded-xl bg-[#333333] hover:bg-[#1a1a1a] text-white text-xs sm:text-sm font-bold shadow-xs transition-all flex items-center justify-center gap-2 cursor-pointer">
                            <i class="ph-bold ph-address-book"></i>
                            <span>ดูทำเนียบศิษย์เก่า</span>
                        </button>
                    </div>
                </div>

                <!-- Executive Snapshot 4 KPI Cards -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 mt-6 pt-6 border-t border-slate-100">
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-orange-50/70 border border-orange-200/70">
                        <div class="flex items-center gap-2 text-xs font-bold text-orange-900 mb-1.5">
                            <i class="ph-bold ph-users text-[#f15927]"></i>
                            <span>ศิษย์เก่าในเครือข่าย</span>
                        </div>
                        <div id="kpi-insights-total" class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-red-700 dark:text-red-500">
                            0 <span class="text-xs sm:text-sm font-semibold text-slate-500 font-sans">คน</span>
                        </div>
                    </div>
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-emerald-50/70 border border-emerald-200/70">
                        <div class="flex items-center gap-2 text-xs font-bold text-emerald-900 mb-1.5">
                            <i class="ph-bold ph-trend-up text-emerald-600"></i>
                            <span>อัตราการมีงานทำ</span>
                        </div>
                        <div id="kpi-insights-rate" class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-red-700 dark:text-red-500">
                            0<span class="text-base sm:text-xl font-bold font-sans">%</span>
                        </div>
                    </div>
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-sky-50/70 border border-sky-200/70">
                        <div class="flex items-center gap-2 text-xs font-bold text-sky-900 mb-1.5">
                            <i class="ph-bold ph-map-pin text-sky-600"></i>
                            <span>จังหวัดที่ปฏิบัติงาน</span>
                        </div>
                        <div id="kpi-insights-provinces" class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-red-700 dark:text-red-500">
                            0 <span class="text-xs sm:text-sm font-semibold text-slate-500 font-sans">จังหวัด</span>
                        </div>
                    </div>
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-indigo-50/70 border border-indigo-200/70">
                        <div class="flex items-center gap-2 text-xs font-bold text-indigo-900 mb-1.5">
                            <i class="ph-bold ph-cpu text-indigo-600"></i>
                            <span>ทักษะที่ขับเคลื่อน</span>
                        </div>
                        <div id="kpi-insights-skills" class="text-2xl sm:text-3xl lg:text-4xl font-black tracking-tight text-red-700 dark:text-red-500">
                            0 <span class="text-xs sm:text-sm font-semibold text-slate-500 font-sans">ทักษะ</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- =================================================================== -->
            <!-- SECTION: GRADUATE EMPLOYMENT STATUS & CAREER OUTCOMES               -->
            <!-- =================================================================== -->
            <div id="section-graduate-employment"
                class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/90 p-5 sm:p-7 2xl:p-8 space-y-6">

                <!-- Section Header -->
                <div
                    class="flex flex-col md:flex-row md:items-start justify-between gap-4 pb-6 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap mb-2">
                            <span
                                class="inline-flex items-center gap-1.5 px-3 py-1 rounded-lg bg-emerald-50 text-emerald-800 border border-emerald-200 text-xs font-bold">
                                <i class="ph-bold ph-graduation-cap text-emerald-600 text-sm"></i>
                                <span>รายงานภาวะการมีงานทำของบัณฑิต (Graduate Employment Status)</span>
                            </span>
                            <span
                                class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 border border-blue-200 text-xs font-semibold">
                                <i class="ph-bold ph-seal-check text-blue-600"></i>
                                <span>เกณฑ์ สกอ. / มาตรฐาน AUN-QA</span>
                            </span>
                        </div>
                        <h2 class="text-xl sm:text-2xl 2xl:text-3xl font-black text-slate-900 tracking-tight">
                            ภาวะการมีงานทำและการประกอบอาชีพของนักศึกษาที่สำเร็จการศึกษา
                        </h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 max-w-3xl leading-relaxed">
                            สถิติการมีงานทำ ความสอดคล้องของสาขาวิชาชีพดิจิทัล ระดับเงินเดือนแรกรับ
                            และความพึงพอใจของผู้ใช้บัณฑิต คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <span
                            class="px-3 py-1.5 rounded-xl bg-slate-100 text-slate-700 font-mono text-xs font-bold border border-slate-200 flex items-center gap-1.5"
                            id="emp-stat-updated-tag">
                            <i class="ph-bold ph-clock"></i>
                            <span>อัปเดตล่าสุด: ประมวลผลแบบ Real-time</span>
                        </span>
                    </div>
                </div>

                <!-- 4 Highlights Bento Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3.5 sm:gap-4">

                    <!-- 1. Overall Employment Rate -->
                    <div
                        class="p-4 rounded-xl bg-emerald-50/50 border border-emerald-200/80 flex flex-col justify-between">
                        <div class="flex items-center justify-between text-xs text-emerald-800 font-bold mb-2">
                            <span>อัตราการได้งานทำรวม</span>
                            <span
                                class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-lg">
                                <i class="ph-bold ph-trend-up"></i>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-baseline gap-1">
                                <span class="text-3xl sm:text-4xl font-black text-emerald-700 tabular-nums"
                                    id="emp-stat-rate">-</span>
                                <span class="text-sm font-bold text-emerald-600">%</span>
                            </div>
                            <p class="text-[11px] text-emerald-700 mt-1 flex items-center gap-1 font-medium"
                                id="emp-stat-rate-sub">
                                <i class="ph-bold ph-hourglass-simple"></i> รอผลการตอบแบบสำรวจประจำปีการศึกษา
                            </p>
                        </div>
                    </div>

                    <!-- 2. Match Field of Study -->
                    <div
                        class="p-4 rounded-xl bg-orange-50/50 border border-orange-200/80 flex flex-col justify-between">
                        <div class="flex items-center justify-between text-xs text-orange-900 font-bold mb-2">
                            <span>ทำงานตรงสายไอที/ดิจิทัล</span>
                            <span
                                class="w-8 h-8 rounded-lg bg-orange-100 text-[#f15927] flex items-center justify-center text-lg">
                                <i class="ph-bold ph-check-circle"></i>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-baseline gap-1">
                                <span class="text-3xl sm:text-4xl font-black text-[#f15927] tabular-nums"
                                    id="emp-stat-match">-</span>
                                <span class="text-sm font-bold text-orange-600">%</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1 font-medium" id="emp-stat-match-sub">
                                ปฏิบัติงานตรงตามหลักสูตรและสาขาวิชา
                            </p>
                        </div>
                    </div>

                    <!-- 3. Tech Startup & Entrepreneurship -->
                    <div
                        class="p-4 rounded-xl bg-purple-50/50 border border-purple-200/80 flex flex-col justify-between">
                        <div class="flex items-center justify-between text-xs text-purple-900 font-bold mb-2">
                            <span>สตาร์ทอัพ & ฟรีแลนซ์ดิจิทัล</span>
                            <span
                                class="w-8 h-8 rounded-lg bg-purple-100 text-purple-700 flex items-center justify-center text-lg">
                                <i class="ph-bold ph-rocket-launch"></i>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-baseline gap-1">
                                <span class="text-3xl sm:text-4xl font-black text-purple-700 tabular-nums"
                                    id="emp-stat-entrepreneur">-</span>
                                <span class="text-sm font-bold text-purple-600">%</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1 font-medium" id="emp-stat-entrepreneur-sub">
                                เจ้าของกิจการ สตาร์ทอัพ และผู้ประกอบอาชีพอิสระ
                            </p>
                        </div>
                    </div>

                    <!-- 4. Average Starting Salary -->
                    <div class="p-4 rounded-xl bg-blue-50/50 border border-blue-200/80 flex flex-col justify-between">
                        <div class="flex items-center justify-between text-xs text-blue-900 font-bold mb-2">
                            <span>เงินเดือนแรกรับเฉลี่ย</span>
                            <span
                                class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center text-lg">
                                <i class="ph-bold ph-currency-circle-dollar"></i>
                            </span>
                        </div>
                        <div>
                            <div class="flex items-baseline gap-1">
                                <span class="text-2xl sm:text-3xl font-black text-blue-700 tabular-nums"
                                    id="emp-stat-salary">-</span>
                                <span class="text-xs font-bold text-blue-600">บาท/เดือน</span>
                            </div>
                            <p class="text-[11px] text-slate-500 mt-1 font-medium" id="emp-stat-salary-sub">
                                ประมวลผลจากแบบสำรวจภาวะการมีงานทำ
                            </p>
                        </div>
                    </div>

                </div>

                <!-- 3 Detailed Analytic Cards -->
                <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 pt-2">

                    <!-- Card 1: Status Breakdown -->
                    <div class="p-5 rounded-xl border border-slate-200/90 bg-slate-50/40 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                                    <i class="ph-bold ph-pie-chart text-[#f15927]"></i>
                                    <span>จำแนกตามสถานะการทำงาน</span>
                                </h3>
                                <span class="text-[11px] font-semibold text-slate-400">สัดส่วน</span>
                            </div>
                            <div class="space-y-3" id="emp-breakdown-status-list">
                                <div
                                    class="py-8 text-center text-slate-400 text-xs rounded-xl bg-white border border-slate-200/60 flex flex-col items-center justify-center gap-2">
                                    <i class="ph-bold ph-chart-pie-slice text-3xl text-slate-300"></i>
                                    <span class="font-medium text-slate-600">เปิดรับข้อมูลแบบสำรวจแล้ว</span>
                                    <span
                                        class="text-[11px] text-slate-400">ระบบจะประมวลผลสัดส่วนสถานะการทำงานอัตโนมัติเมื่อมีผู้ตอบแบบสำรวจ</span>
                                </div>
                            </div>
                        </div>
                        <div
                            class="mt-4 pt-3 border-t border-slate-200/70 text-[11px] text-slate-500 flex items-center justify-between gap-2 flex-wrap sm:flex-nowrap">
                            <span id="emp-stat-source-text" class="truncate sm:overflow-visible">คำนวณอัตโนมัติจากแบบสำรวจ</span>
                            <span
                                class="shrink-0 whitespace-nowrap inline-flex items-center gap-1.5 text-[10.5px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200/80 px-2.5 py-0.5 rounded-full shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span>ข้อมูล Real-time</span>
                            </span>
                        </div>
                    </div>

                    <!-- Card 2: Starting Salary Distribution -->
                    <div class="p-5 rounded-xl border border-slate-200/90 bg-slate-50/40 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                                    <i class="ph-bold ph-coins text-emerald-600"></i>
                                    <span>ช่วงเงินเดือน / ค่าตอบแทนแรกรับ</span>
                                </h3>
                                <span class="text-[11px] font-semibold text-slate-400">บาท/เดือน</span>
                            </div>
                            <div class="space-y-3" id="emp-breakdown-salary-list">
                                <div
                                    class="py-8 text-center text-slate-400 text-xs rounded-xl bg-white border border-slate-200/60 flex flex-col items-center justify-center gap-2">
                                    <i class="ph-bold ph-coins text-3xl text-slate-300"></i>
                                    <span class="font-medium text-slate-600">เปิดรับข้อมูลแบบสำรวจแล้ว</span>
                                    <span
                                        class="text-[11px] text-slate-400">ระบบจะประมวลผลช่วงเงินเดือนแรกรับอัตโนมัติเมื่อมีผู้ตอบแบบสำรวจ</span>
                                </div>
                            </div>
                        </div>
                        <div
                            class="mt-4 pt-3 border-t border-slate-200/70 text-[11px] text-slate-500 flex items-center justify-between gap-2 flex-wrap sm:flex-nowrap">
                            <span class="inline-flex items-center gap-1 text-slate-500 truncate sm:overflow-visible">
                                <i class="ph-bold ph-shield-check text-blue-600"></i>
                                <span>คุ้มครองข้อมูลส่วนบุคคล (PDPA)</span>
                            </span>
                            <span
                                class="shrink-0 whitespace-nowrap inline-flex items-center gap-1 text-[10.5px] font-bold text-blue-700 bg-blue-50 border border-blue-200/80 px-2.5 py-0.5 rounded-full shadow-2xs">
                                <span class="w-1.5 h-1.5 rounded-full bg-blue-500"></span>
                                <span>สายงานดิจิทัลเติบโตสูง</span>
                            </span>
                        </div>
                    </div>

                    <!-- Card 3: Quality Assurance & Employer Trust -->
                    <div class="p-5 rounded-xl border border-slate-200/90 bg-slate-50/40 flex flex-col justify-between">
                        <div>
                            <div class="flex items-center justify-between mb-4">
                                <h3 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2">
                                    <i class="ph-bold ph-certificate text-blue-600"></i>
                                    <span>มาตรฐานและคุณภาพการผลิตบัณฑิต</span>
                                </h3>
                                <span
                                    class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800">รับรอง</span>
                            </div>
                            <div class="space-y-3 text-xs leading-relaxed text-slate-600">
                                <div class="p-3 rounded-lg bg-white border border-slate-200/70">
                                    <div class="font-bold text-slate-900 flex items-center gap-1.5 mb-1">
                                        <i class="ph-fill ph-check-circle text-emerald-600"></i>
                                        <span>ความพึงพอใจของนายจ้าง (Employer Satisfaction)</span>
                                    </div>
                                    <div class="flex items-baseline gap-1 mt-1">
                                        <span class="text-xl font-black text-slate-900"
                                            id="emp-stat-employer-score">-</span>
                                        <span class="text-slate-400 text-[11px]" id="emp-stat-employer-desc">/ 5.00
                                            (รอผลการประเมินจากสถานประกอบการ)</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500 mt-1">
                                        นายจ้างประเมินทักษะด้านเทคนิค การปรับตัว และความรับผิดชอบในระดับยอดเยี่ยม
                                    </p>
                                </div>

                                <div class="p-3 rounded-lg bg-white border border-slate-200/70">
                                    <div class="font-bold text-slate-900 flex items-center gap-1.5 mb-1">
                                        <i class="ph-fill ph-handshake text-blue-600"></i>
                                        <span>ความร่วมมือกับสถานประกอบการ (Co-op)</span>
                                    </div>
                                    <p class="text-[11px] text-slate-500">
                                        เครือข่ายสหกิจศึกษากว่า 80+ บริษัทชั้นนำ
                                        และมีอัตราการเสนอบรรจุงานทันทีหลังฝึกงานเสร็จสิ้นกว่า 65%
                                    </p>
                                </div>
                            </div>
                        </div>
                        <div
                            class="mt-4 pt-3 border-t border-slate-200/70 text-[11px] text-slate-500 flex items-center justify-between gap-2 flex-wrap sm:flex-nowrap">
                            <a href="<?= app_url('employer_survey.php') ?>"
                                class="shrink-0 inline-flex items-center gap-1 font-bold text-[#f15927] hover:underline">
                                <span>แบบประเมินผู้ใช้บัณฑิต</span>
                                <i class="ph-bold ph-arrow-right"></i>
                            </a>
                            <span class="shrink-0 whitespace-nowrap text-slate-400 text-[10.5px]">DIGIT Quality Framework</span>
                        </div>
                    </div>

                </div>

            </div>

            <!-- Analytics Grid: Career Tracks & Majors -->
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 sm:gap-6 2xl:gap-8">
                <!-- Career Fields Breakdown -->
                <div
                    class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 p-5 sm:p-6 2xl:p-8">
                    <div class="flex items-center justify-between mb-5">
                        <div>
                            <h3 class="text-base sm:text-lg 2xl:text-xl font-extrabold text-slate-900">
                                สัดส่วนสายอาชีพดิจิทัลของศิษย์เก่า</h3>
                            <p class="text-xs sm:text-sm text-slate-500">จำแนกตามกลุ่มสายงานหลักที่ปฏิบัติงานจริง</p>
                        </div>
                        <div
                            class="w-10 h-10 rounded-xl bg-orange-50 text-[#f15927] flex items-center justify-center shrink-0">
                            <i class="ph-bold ph-chart-pie-slice text-xl"></i>
                        </div>
                    </div>
                    <div id="insight-career-bars" class="space-y-3.5">
                        <!-- Populated via JS -->
                    </div>
                </div>

                <!-- Major Breakdown -->
                <div
                    class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 p-5 sm:p-6 2xl:p-8">
                    <div class="flex items-center justify-between mb-4">
                        <div>
                            <h3 class="text-base sm:text-lg 2xl:text-xl font-extrabold text-slate-900">
                                เปรียบเทียบข้อมูลตามสาขาวิชา</h3>
                            <p class="text-xs sm:text-sm text-slate-500">
                                คลิกเลือกมิติข้อมูลที่ต้องการวิเคราะห์เปรียบเทียบรายสาขา</p>
                        </div>
                        <div
                            class="w-10 h-10 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0">
                            <i class="ph-bold ph-chart-polar text-xl"></i>
                        </div>
                    </div>

                    <!-- Metric Dimension Switcher Tabs -->
                    <div
                        class="flex items-center gap-1.5 p-1 bg-slate-100 rounded-xl mb-5 overflow-x-auto no-scrollbar">
                        <button type="button" onclick="switchMajorInsightTab('count')" id="major-tab-count"
                            class="flex-1 py-1.5 px-2.5 rounded-lg text-[11px] font-bold transition-all bg-white text-slate-900 shadow-2xs whitespace-nowrap cursor-pointer">
                            <i class="ph-bold ph-users"></i> จำนวนศิษย์เก่า
                        </button>
                        <button type="button" onclick="switchMajorInsightTab('employed')" id="major-tab-employed"
                            class="flex-1 py-1.5 px-2.5 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap cursor-pointer">
                            <i class="ph-bold ph-briefcase"></i> อัตราการมีงานทำ
                        </button>
                        <button type="button" onclick="switchMajorInsightTab('Match')" id="major-tab-Match"
                            class="flex-1 py-1.5 px-2.5 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap cursor-pointer">
                            <i class="ph-bold ph-check-circle"></i> ทำงานตรงสาย
                        </button>
                        <button type="button" onclick="switchMajorInsightTab('network')" id="major-tab-network"
                            class="flex-1 py-1.5 px-2.5 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap cursor-pointer">
                            <i class="ph-bold ph-hand-heart"></i> พี่เลี้ยง/วิทยากร
                        </button>
                    </div>

                    <div id="insight-major-bars" class="space-y-3.5">
                        <!-- Populated via JS -->
                    </div>
                </div>

                <!-- Work Mode & Provinces -->
                <div
                    class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 p-5 sm:p-6 2xl:p-8 lg:col-span-2">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 2xl:gap-8 items-stretch">
                        <!-- Left: Work Mode -->
                        <div class="flex flex-col justify-between">
                            <div>
                                <h3
                                    class="text-base sm:text-lg 2xl:text-xl font-extrabold text-slate-900 mb-1 flex items-center gap-2">
                                    <i class="ph-bold ph-laptop text-[#f15927]"></i>
                                    <span>รูปแบบการทำงานยุคใหม่ (Work Mode)</span>
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-500 mb-4">สัดส่วนการทำงาน On-site, Hybrid และ
                                    Remote จากศิษย์เก่าในระบบ</p>
                            </div>
                            <div id="insight-work-mode-cards" class="space-y-3.5 flex-1 flex flex-col justify-between">
                                <!-- Populated via JS -->
                            </div>
                        </div>

                        <!-- Right: Top Workplace Provinces -->
                        <div class="flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between mb-1 flex-wrap gap-2">
                                    <h3
                                        class="text-base sm:text-lg 2xl:text-xl font-extrabold text-slate-900 flex items-center gap-2">
                                        <i class="ph-bold ph-map-pin text-[#f15927]"></i>
                                        <span>จังหวัดที่ศิษย์เก่าทำงานมากที่สุด</span>
                                    </h3>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-[#f15927] border border-orange-200">
                                        ครอบคลุม <span id="insight-total-provinces"
                                            class="font-bold text-[#f15927]">0</span> จังหวัด
                                    </span>
                                </div>
                                <p class="text-xs sm:text-sm text-slate-500 mb-4">
                                    การกระจายตัวของเครือข่ายศิษย์เก่าทั่วประเทศ</p>
                            </div>
                            <div id="insight-top-provinces" class="w-full flex-1 flex flex-col justify-between">
                                <!-- Populated via JS -->
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Tech & Digital Skills Card -->
                <div
                    class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 p-5 sm:p-6 2xl:p-8 lg:col-span-2">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
                        <div class="flex items-center gap-2.5">
                            <div
                                class="w-10 h-10 2xl:w-12 2xl:h-12 rounded-2xl bg-orange-50 text-[#f15927] flex items-center justify-center text-xl 2xl:text-2xl shrink-0">
                                <i class="ph-fill ph-code-block"></i>
                            </div>
                            <div>
                                <h3
                                    class="text-base sm:text-lg 2xl:text-xl font-extrabold text-[#333333] flex items-center gap-2">
                                    <span>ทักษะและความเชี่ยวชาญยอดนิยม (Top Digital Skills)</span>
                                    <span id="insight-skills-total-badge"
                                        class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-orange-50 text-[#f15927] border border-orange-200">0
                                        ทักษะ</span>
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-500">
                                    คลิกที่ทักษะเพื่อค้นหารุ่นพี่ที่มีความเชี่ยวชาญด้านนั้นทันที</p>
                            </div>
                        </div>
                        <div class="relative w-full sm:w-64">
                            <div
                                class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                                <i class="ph-bold ph-magnifying-glass text-sm"></i>
                            </div>
                            <input type="text" id="insight-skill-search" oninput="filterInsightSkills(this.value)"
                                placeholder="ค้นหาทักษะดิจิทัล..."
                                class="w-full pl-9 pr-8 py-2 rounded-xl border border-slate-200/90 bg-white text-xs sm:text-sm text-slate-800 placeholder:text-slate-400 focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/15 transition-all shadow-2xs">
                            <button type="button" id="btn-clear-insight-skill" onclick="clearInsightSkillSearch()"
                                class="hidden absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors"
                                title="ล้างคำค้นหา">
                                <i class="ph-bold ph-x-circle text-base"></i>
                            </button>
                        </div>
                    </div>
                    <div id="insight-top-skills" class="flex flex-wrap gap-2">
                        <!-- Populated via JS -->
                    </div>
                </div>
            </div>

            <!-- Interactive Workplace Map Card -->
            <div id="section-alumni-map" class="bg-white rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/80 overflow-hidden">
                <div
                    class="p-4 sm:p-6 2xl:p-7 border-b border-slate-100 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                    <div>
                        <div
                            class="inline-flex items-center gap-1.5 text-xs font-bold text-[#f15927] uppercase tracking-wider mb-1">
                            <i class="ph-fill ph-map-pin-area"></i>
                            <span>ALUMNI WORKPLACE GEOLOCATION MAP</span>
                        </div>
                        <h2 class="text-base sm:text-lg md:text-xl 2xl:text-2xl font-extrabold text-slate-900 tracking-tight">
                            แผนที่พิกัดสถานที่ทำงานของศิษย์เก่า DIGIT</h2>
                        <p class="text-xs sm:text-sm text-slate-500 mt-0.5">คลิกที่หมุดบนแผนที่เพื่อดูข้อมูลศิษย์เก่า
                            ตำแหน่งงาน และสถานประกอบการที่ศิษย์เก่าปฏิบัติงานอยู่</p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="map-pinned-counter"
                            class="px-3.5 py-2 rounded-xl bg-orange-50 text-[#f15927] border border-orange-200 text-xs font-bold flex items-center gap-1.5">
                            <i class="ph-fill ph-map-pin text-[#f15927]"></i>
                            <span>ปักหมุดแล้ว 0 แห่ง</span>
                        </span>
                        <button type="button" onclick="resetMapBounds()"
                            class="px-3.5 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="ph-bold ph-arrows-out"></i>
                            <span>ดูภาพรวมทั้งประเทศ</span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-12">
                    <!-- Map Canvas -->
                    <div class="lg:col-span-8 p-3 sm:p-4 2xl:p-5 bg-slate-50">
                        <div id="alumni-network-map"
                            class="w-full h-[320px] sm:h-[420px] lg:h-[480px] xl:h-[520px] 2xl:h-[580px] rounded-2xl shadow-inner border border-slate-200/80">
                        </div>
                    </div>

                    <!-- Pin List Sidebar -->
                    <div
                        class="lg:col-span-4 border-t lg:border-t-0 lg:border-l border-slate-100 flex flex-col h-[320px] sm:h-[420px] lg:h-[480px] xl:h-[520px] 2xl:h-[580px]">
                        <div class="p-3.5 sm:p-4 border-b border-slate-100 bg-white flex items-center justify-between">
                            <span
                                class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="ph-bold ph-buildings text-[#f15927]"></i>
                                รายชื่อสถานประกอบการบนแผนที่
                            </span>
                            <span class="text-[11px] text-slate-400">คลิกเพื่อซูม</span>
                        </div>
                        <div id="map-workplace-list" class="flex-1 overflow-y-auto p-3 space-y-2 bg-slate-50/50">
                            <!-- Populated via JS -->
                        </div>
                    </div>
                </div>
            </div>
        </div>



        <!-- =====================================================================
             VIEW 3: ALUMNI REGISTRATION & UPDATE FORM (ลงทะเบียน / อัปเดตข้อมูล)
             ===================================================================== -->
        <div id="view-alumni-register" class="scroll-mt-20 sm:scroll-mt-24 hidden">
            <?php if (!$isAlumniRegActive && !$isAdminPreview): ?>
                <div
                    class="max-w-2xl mx-auto bg-white rounded-3xl p-8 sm:p-12 text-center border border-slate-200/80 shadow-lg my-8">
                    <div
                        class="w-20 h-20 rounded-3xl bg-indigo-50 text-indigo-600 mx-auto flex items-center justify-center text-4xl mb-5 shadow-inner">
                        <i class="ph-bold ph-identification-badge"></i>
                    </div>
                    <h2 class="text-xl sm:text-2xl font-black text-slate-800 mb-2">ปิดรับลงทะเบียนและอัปเดตข้อมูลชั่วคราว
                    </h2>
                    <p class="text-slate-500 text-xs sm:text-sm max-w-md mx-auto mb-6 leading-relaxed font-light">
                        ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราวตามการตั้งค่าของผู้ดูแลระบบ
                        หากท่านต้องการสอบถามหรือแก้ไขข้อมูลเร่งด่วน สามารถติดต่อคณะเทคโนโลยีดิจิทัลได้โดยตรงครับ
                    </p>
                    <button type="button" onclick="switchAlumniMode('directory')"
                        class="px-6 py-3 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs sm:text-sm transition-all inline-flex items-center gap-2 shadow-sm">
                        <i class="ph-bold ph-arrow-left"></i>
                        <span>กลับไปหน้าทำเนียบศิษย์เก่า</span>
                    </button>
                </div>
            <?php else: ?>
                <?php if (!$isAlumniRegActive && $isAdminPreview): ?>
                    <div
                        class="max-w-4xl lg:max-w-5xl xl:max-w-6xl 2xl:max-w-[1440px] mx-auto mb-4 p-4 rounded-2xl bg-amber-50 border border-amber-300 text-amber-900 text-xs sm:text-sm flex items-center justify-between gap-3 shadow-xs">
                        <div class="flex items-center gap-2">
                            <i class="ph-bold ph-eye text-lg text-amber-600 shrink-0"></i>
                            <span><strong>โหมดพรีวิวผู้ดูแลระบบ (Admin Preview):</strong>
                                ขณะนี้ระบบปิดรับลงทะเบียนสำหรับบุคคลทั่วไป แต่ท่านกำลังดูตัวอย่างฟอร์มในฐานะแอดมิน</span>
                        </div>
                        <a href="admin/settings/"
                            class="px-3 py-1 bg-amber-200 hover:bg-amber-300 text-amber-900 rounded-lg font-bold text-xs shrink-0">ตั้งค่าเปิด/ปิด</a>
                    </div>
                <?php endif; ?>
                <div
                    class="max-w-4xl lg:max-w-5xl xl:max-w-6xl 2xl:max-w-[1440px] mx-auto bg-white rounded-2xl sm:rounded-3xl shadow-xl shadow-slate-200/60 border border-slate-200/90 overflow-hidden">

                    <!-- Form Header with Completeness Progress (5-Tier Responsive) -->
                    <div
                        class="px-4 py-3.5 sm:px-6 sm:py-5 lg:px-8 xl:px-10 2xl:px-12 text-white bg-[#222222] border-b border-white/10 relative">
                        <div
                            class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 sm:gap-4 relative z-10">
                            <div class="flex items-start sm:items-center gap-2.5 sm:gap-3.5 2xl:gap-4">
                                <div
                                    class="w-9 h-9 sm:w-11 sm:h-11 2xl:w-14 2xl:h-14 rounded-xl sm:rounded-2xl bg-[#f15927] text-white flex items-center justify-center shrink-0 text-lg sm:text-2xl 2xl:text-3xl shadow-sm">
                                    <i class="ph-fill ph-user-circle-plus"></i>
                                </div>
                                <div>
                                    <h2
                                        class="text-sm sm:text-base md:text-lg lg:text-xl xl:text-2xl 2xl:text-3xl font-extrabold text-white leading-snug">
                                        แบบฟอร์มขึ้นทะเบียนและอัปเดตโปรไฟล์ศิษย์เก่า</h2>
                                    <p
                                        class="text-slate-300 text-[11px] sm:text-xs md:text-sm 2xl:text-base mt-0.5 sm:mt-1 leading-relaxed">
                                        ยืนยันตัวตนเพื่อดึงข้อมูลพื้นฐานจากระบบ
                                        จากนั้นระบุข้อมูลสายอาชีพเพื่อร่วมสร้างเครือข่ายคณะเทคโนโลยีดิจิทัล
                                    </p>
                                </div>
                            </div>

                            <!-- Live Completeness Indicator (Full width on mobile, auto width on tablet/desktop) -->
                            <div
                                class="bg-white/10 border border-white/15 rounded-xl sm:rounded-2xl px-3 py-2 sm:px-4 sm:py-2.5 2xl:px-5 2xl:py-3 shrink-0 w-full sm:w-auto min-w-0 sm:min-w-[180px] lg:min-w-[200px] 2xl:min-w-[240px] sm:self-center">
                                <div class="flex items-center justify-between text-xs 2xl:text-sm mb-1">
                                    <span class="text-slate-300 font-medium">ความสมบูรณ์โปรไฟล์</span>
                                    <span id="profile-completeness-text" class="font-bold text-amber-300">20%</span>
                                </div>
                                <div class="w-full h-2 2xl:h-2.5 bg-slate-800 rounded-full overflow-hidden">
                                    <div id="profile-completeness-bar"
                                        class="h-full bg-[#f15927] rounded-full transition-all duration-300"
                                        style="width: 20%;"></div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- STEP 1: THAID AUTHENTICATION GATEWAY (5-Tier Responsive - Mobile-First Auth Layout & International Split Showcase) -->
                    <div id="alumni-thaid-gateway" class="p-3.5 sm:p-6 md:p-8 lg:p-10 xl:p-12 space-y-5 sm:space-y-6 2xl:space-y-8">
                        <!-- Context Notification Banner when navigating from Leadership CTA -->
                        <div id="gateway-leadership-context-banner"
                            class="hidden max-w-4xl mx-auto p-3.5 sm:p-4 rounded-xl sm:rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 flex items-start gap-3 sm:gap-3.5 shadow-sm text-left">
                            <div
                                class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl bg-[#f15927] text-white flex items-center justify-center text-lg sm:text-xl shrink-0 shadow-xs">
                                <i class="ph-fill ph-crown"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <h4 class="font-extrabold text-xs sm:text-sm md:text-base text-[#333333]">
                                    สมัครร่วมขับเคลื่อนเครือข่ายศิษย์เก่า (ตัวแทนรุ่น / 5 สาขาวิชา)</h4>
                                <p class="text-[11px] sm:text-xs text-slate-600 mt-0.5 sm:mt-1 leading-relaxed">
                                    กรุณาเข้าสู่ระบบด้วยรหัสนักศึกษาและอีเมล ระบบจะนำท่านไปยัง <strong
                                        class="text-[#f15927]">"ส่วนที่ 4: การร่วมขับเคลื่อนเครือข่าย"</strong>
                                    เพื่อเลือกบทบาทที่ท่านยินดีเข้าร่วมทันทีครับ
                                </p>
                            </div>
                        </div>

                        <!-- 2-Column Balanced Auth Grid: Mobile Auth-First (order-1), Desktop Split (lg:order-2) -->
                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 sm:gap-7 lg:gap-8 xl:gap-12 items-start lg:items-center max-w-6xl 2xl:max-w-[1360px] mx-auto">
                            
                            <!-- Column A: International Standard Authentication Card (Appears FIRST on Mobile/Tablet, Right on Desktop) -->
                            <div class="order-1 lg:order-2 lg:col-span-6 xl:col-span-5 w-full">
                                <div class="bg-white rounded-2xl sm:rounded-3xl border border-slate-200/90 p-4 sm:p-6 md:p-7 xl:p-8 2xl:p-10 shadow-lg sm:shadow-xl shadow-slate-200/50 space-y-3.5 sm:space-y-4 xl:space-y-5 2xl:space-y-6 text-left relative overflow-hidden">
                                    
                                    <!-- Card Header -->
                                    <div class="flex items-center gap-2.5 sm:gap-3.5 pb-2.5 sm:pb-3 border-b border-slate-100">
                                        <div class="w-10 h-10 sm:w-11 sm:h-11 2xl:w-14 2xl:h-14 rounded-xl sm:rounded-2xl flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shadow-md shrink-0 crru-brand-orange-bg"
                                            style="background-color: #f15927 !important; color: #ffffff !important;">
                                            <i class="ph-bold ph-student text-white"></i>
                                        </div>
                                        <div class="min-w-0">
                                            <h3 class="text-sm sm:text-base md:text-lg 2xl:text-2xl font-bold text-slate-900 tracking-tight leading-snug">
                                                ลงทะเบียน &amp; เข้าสู่ระบบ
                                            </h3>
                                            <p class="text-[11px] sm:text-xs 2xl:text-base text-slate-500 mt-0.5">
                                                ระบุรหัสนักศึกษา 9 หลัก และรหัสผ่านเริ่มต้น (รหัสนักศึกษา)
                                            </p>
                                        </div>
                                    </div>

                                    <!-- Input 1: Student ID (รหัสนักศึกษา) -->
                                    <div class="space-y-1 sm:space-y-1.5">
                                        <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                            <label for="gateway-input-sid" class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                                <i class="ph-bold ph-identification-card text-[#f15927]"></i>
                                                <span>รหัสนักศึกษา (Student ID)</span>
                                                <span class="text-rose-500 font-bold">*</span>
                                            </label>
                                            <span id="gateway-sid-counter" class="text-[10.5px] sm:text-xs 2xl:text-sm font-mono transition-all text-slate-400">รหัส 9 หลัก</span>
                                        </div>
                                        <div class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                            <div class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                                <i class="ph-bold ph-identification-card"></i>
                                            </div>
                                            <input type="text" id="gateway-input-sid"
                                                placeholder="กรอกรหัสนักศึกษา 9 หลัก (เช่น 651413006)" maxlength="80"
                                                class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                                oninput="handleGatewaySidInput(this, event)"
                                                onkeydown="if(event.key==='Enter') document.getElementById('gateway-input-password')?.focus()">
                                            <button type="button" id="btn-clear-gateway-sid" onclick="clearGatewaySid()"
                                                class="hidden absolute right-2.5 sm:right-3 w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-slate-200/70 hover:bg-slate-300 text-slate-500 flex items-center justify-center text-xs transition-all cursor-pointer">
                                                <i class="ph-bold ph-x"></i>
                                            </button>
                                        </div>
                                        <p class="text-[10.5px] sm:text-[11.5px] 2xl:text-sm text-slate-400 flex items-center gap-1 sm:gap-1.5 px-0.5 sm:px-1 pt-0.5">
                                            <i class="ph-bold ph-info text-[#f15927] shrink-0"></i>
                                            <span>กรอกรหัสนักศึกษา 9 หลักของท่าน</span>
                                        </p>
                                    </div>

                                    <!-- Input 2: Password -->
                                    <div class="space-y-1 sm:space-y-1.5 pt-0.5">
                                        <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                            <label for="gateway-input-password" class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                                <i class="ph-bold ph-lock-key text-[#f15927]"></i>
                                                <span>รหัสผ่าน (Password)</span>
                                                <span class="text-rose-500 font-bold">*</span>
                                            </label>
                                            <button type="button" onclick="openForgotPasswordModal()"
                                                class="text-[11px] sm:text-xs 2xl:text-sm text-blue-600 hover:text-blue-700 hover:underline font-medium cursor-pointer">
                                                ลืมรหัสผ่าน?
                                            </button>
                                        </div>
                                        <div class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                            <div class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                                <i class="ph-bold ph-lock-key"></i>
                                            </div>
                                            <input type="password" id="gateway-input-password"
                                                placeholder="กรอกรหัสผ่าน (เริ่มต้น: รหัสนักศึกษา)" maxlength="100"
                                                class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                                onkeydown="if(event.key==='Enter') handleNonThaidDirectSubmit('gateway')">
                                            <button type="button"
                                                onclick="togglePasswordVisibility('gateway-input-password', 'icon-toggle-gateway-pwd')"
                                                class="absolute right-2 sm:right-3 w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-lg hover:bg-slate-200/60 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-colors cursor-pointer"
                                                title="แสดง/ซ่อนรหัสผ่าน">
                                                <i id="icon-toggle-gateway-pwd" class="ph-bold ph-eye"></i>
                                            </button>
                                        </div>
                                        <div class="p-2.5 sm:p-3 2xl:p-3.5 rounded-xl sm:rounded-2xl bg-amber-50/70 border border-amber-200/60 text-[11px] sm:text-xs 2xl:text-sm text-amber-900 flex items-start gap-2 sm:gap-2.5 mt-2">
                                            <i class="ph-fill ph-info text-amber-600 text-sm sm:text-base shrink-0 mt-0.5"></i>
                                            <span class="leading-relaxed">เข้าใช้งานครั้งแรก: ใช้ <strong>รหัสนักศึกษา</strong> ทั้ง 2 ช่อง (ทั้งชื่อผู้ใช้และรหัสผ่านเริ่มต้น)</span>
                                        </div>
                                    </div>

                                    <!-- ยืนยันความเป็นมนุษย์ (Human Verification / CAPTCHA) -->
                                    <div class="p-2.5 sm:p-3 2xl:p-3.5 rounded-xl sm:rounded-2xl bg-slate-50/80 border border-slate-200/90 shadow-2xs space-y-2 mt-2">
                                        <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                            <label class="font-semibold text-slate-700 flex items-center gap-1.5 cursor-pointer">
                                                <i class="ph-bold ph-shield-check text-[#f15927]"></i>
                                                <span>ยืนยันความเป็นมนุษย์</span>
                                                <span class="text-rose-500 font-bold">*</span>
                                            </label>
                                            <span class="text-[10px] sm:text-[11px] 2xl:text-xs text-[#f15927] font-semibold bg-orange-100/70 px-2 py-0.5 rounded-full border border-orange-200">
                                                คำนวณผลลัพธ์เลขในภาพ
                                            </span>
                                        </div>
                                        <div class="flex flex-col sm:flex-row items-center gap-2 sm:gap-2.5">
                                            <div class="relative group w-full sm:w-auto flex-shrink-0">
                                                <div class="w-full sm:w-40 2xl:w-48 h-10 sm:h-11 2xl:h-12 bg-white rounded-xl overflow-hidden border border-slate-200 shadow-inner flex items-center justify-center p-1">
                                                    <img src="admin/captcha.php" id="gatewayCaptchaImage" alt="CAPTCHA"
                                                         class="w-full h-full object-fill rounded-lg cursor-pointer hover:opacity-85 transition-opacity mix-blend-multiply filter contrast-125"
                                                         title="คลิกเพื่อเปลี่ยนโจทย์คำนวณใหม่"
                                                         onclick="refreshAlumniCaptcha()">
                                                </div>
                                                <button type="button" onclick="refreshAlumniCaptcha()"
                                                        title="เปลี่ยนโจทย์คำนวณ"
                                                        class="absolute -right-2 -top-2 w-6 h-6 2xl:w-7 2xl:h-7 bg-white text-[#f15927] rounded-full border border-slate-200 flex items-center justify-center shadow-md transition-transform hover:rotate-180 duration-500 hover:scale-110">
                                                    <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                                                </button>
                                            </div>
                                            <div class="w-full flex-1 relative group">
                                                <i class="ph-bold ph-math-operations absolute left-3 sm:left-3.5 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-[#f15927] transition-colors text-base 2xl:text-lg"></i>
                                                <input type="number" id="gateway-input-captcha"
                                                       class="w-full h-10 sm:h-11 2xl:h-12 pl-8.5 sm:pl-9 pr-3 text-center text-sm sm:text-base 2xl:text-lg font-bold bg-white border border-slate-200 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 rounded-xl text-slate-800 placeholder:text-slate-400 placeholder:text-xs placeholder:font-normal outline-none transition-all"
                                                       placeholder="กรอกผลลัพธ์..."
                                                       autocomplete="off"
                                                       onkeydown="if(event.key==='Enter') handleNonThaidDirectSubmit('gateway')">
                                            </div>
                                        </div>
                                    </div>

                                    <!-- Submit Action Button -->
                                    <button type="button" id="btn-gateway-direct-submit"
                                        onclick="handleNonThaidDirectSubmit('gateway')"
                                        class="w-full py-3 sm:py-3.5 lg:py-3.5 xl:py-4 2xl:py-4.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm md:text-base 2xl:text-lg shadow-md shadow-orange-500/20 hover:shadow-lg active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2 crru-brand-orange-bg"
                                        style="background-color: #f15927 !important; color: #ffffff !important;">
                                        <i class="ph-bold ph-sign-in text-base sm:text-lg 2xl:text-xl text-white"></i>
                                        <span class="text-white">ลงทะเบียนเข้าสู่ระบบ / บันทึกประวัติ</span>
                                    </button>

                                    <!-- Secondary Navigation Links -->
                                    <div class="pt-2.5 sm:pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-xs 2xl:text-sm">
                                        <button type="button" onclick="openForgotPasswordModal()"
                                            class="text-[#0d6efd] hover:text-[#0b5ed7] font-semibold flex items-center gap-1 sm:gap-1.5 transition-colors cursor-pointer group">
                                            <i class="ph-bold ph-key text-[#0d6efd]"></i>
                                            <span class="group-hover:underline">ลืมรหัสผ่าน? (ส่ง OTP)</span>
                                        </button>
                                        <button type="button" onclick="openNonThaidAuthModal('check')"
                                            class="text-slate-500 hover:text-slate-800 font-medium flex items-center gap-1 transition-colors cursor-pointer">
                                            <i class="ph-bold ph-magnifying-glass text-slate-400"></i>
                                            <span>ตรวจสอบลงทะเบียน</span>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            <!-- Column B: Value Proposition, Trust & Institutional Highlights (Appears SECOND on Mobile/Tablet, Left on Desktop) -->
                            <div class="order-2 lg:order-1 lg:col-span-6 xl:col-span-7 space-y-4 sm:space-y-5 2xl:space-y-6 text-left">
                                <div class="inline-flex items-center gap-2 px-3 py-1 sm:px-3.5 sm:py-1.5 rounded-full bg-orange-50 border border-orange-200/80 text-[#f15927] text-[10.5px] sm:text-xs 2xl:text-sm font-bold shadow-2xs">
                                    <span class="w-2 h-2 rounded-full bg-[#f15927] shrink-0 animate-pulse"></span>
                                    <i class="ph-bold ph-shield-check text-sm sm:text-base shrink-0"></i>
                                    <span>ขั้นตอนที่ 1 จาก 2 • ยืนยันตัวตนและเข้าสู่ระบบศิษย์เก่า</span>
                                </div>

                                <div class="space-y-1.5 sm:space-y-2">
                                    <h3 class="text-xl sm:text-2xl md:text-3xl lg:text-3xl xl:text-4xl 2xl:text-5xl font-extrabold text-[#222222] tracking-tight leading-tight">
                                        เชื่อมต่อเครือข่ายศิษย์เก่า<br class="hidden sm:inline">
                                        <span class="text-[#f15927]">คณะเทคโนโลยีดิจิทัล</span>
                                    </h3>
                                    <p class="text-xs sm:text-sm lg:text-base 2xl:text-lg text-slate-600 leading-relaxed max-w-xl">
                                        ยืนยันตัวตนด้วยรหัสนักศึกษา เพื่อดึงประวัติการศึกษาอัตโนมัติ และร่วมสร้างคอมมูนิตี้ศิษย์เก่าดิจิทัลที่เข้มแข็ง มหาวิทยาลัยราชภัฏเชียงราย
                                    </p>
                                </div>

                                <!-- Feature Value Cards (Responsive 5-Tier) -->
                                <div class="space-y-2.5 sm:space-y-3 2xl:space-y-4 pt-1">
                                    <!-- Feature 1 -->
                                    <div class="flex items-start gap-3 sm:gap-3.5 p-3 sm:p-3.5 2xl:p-4.5 rounded-xl sm:rounded-2xl bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200/80 transition-all shadow-2xs">
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-blue-50 text-[#1b3e85] border border-blue-200/60 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0 shadow-xs">
                                            <i class="ph-fill ph-student"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-800">ซิงค์ประวัติการศึกษาอัตโนมัติ</h4>
                                            <p class="text-[11px] sm:text-xs 2xl:text-sm text-slate-500 mt-0.5 leading-relaxed">ระบบดึงข้อมูลสาขาวิชาและปีที่สำเร็จการศึกษาให้อัตโนมัติ ประหยัดเวลา ไม่ต้องกรอกซ้ำ</p>
                                        </div>
                                    </div>

                                    <!-- Feature 2 -->
                                    <div class="flex items-start gap-3 sm:gap-3.5 p-3 sm:p-3.5 2xl:p-4.5 rounded-xl sm:rounded-2xl bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200/80 transition-all shadow-2xs">
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-orange-50 text-[#f15927] border border-orange-200/60 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0 shadow-xs">
                                            <i class="ph-fill ph-briefcase"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-800">เครือข่ายวิชาชีพ &amp; โอกาสร่วมงาน</h4>
                                            <p class="text-[11px] sm:text-xs 2xl:text-sm text-slate-500 mt-0.5 leading-relaxed">ร่วมเป็นพี่เลี้ยงวิชาชีพ (Mentor), วิทยากร และแบ่งปันตำแหน่งงานว่างแก่รุ่นน้อง</p>
                                        </div>
                                    </div>

                                    <!-- Feature 3 -->
                                    <div class="flex items-start gap-3 sm:gap-3.5 p-3 sm:p-3.5 2xl:p-4.5 rounded-xl sm:rounded-2xl bg-slate-50/80 hover:bg-slate-100/80 border border-slate-200/80 transition-all shadow-2xs">
                                        <div class="w-9 h-9 sm:w-10 sm:h-10 2xl:w-12 2xl:h-12 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-200/60 flex items-center justify-center text-lg sm:text-xl 2xl:text-2xl shrink-0 shadow-xs">
                                            <i class="ph-fill ph-shield-check"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-xs sm:text-sm 2xl:text-base font-bold text-slate-800">คุ้มครองข้อมูลส่วนบุคคลตาม PDPA 100%</h4>
                                            <p class="text-[11px] sm:text-xs 2xl:text-sm text-slate-500 mt-0.5 leading-relaxed">ข้อมูลได้รับการจัดเก็บอย่างปลอดภัยระดับสากล และท่านสามารถเลือกปิดบังข้อมูลส่วนบุคคลได้</p>
                                        </div>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

                    <!-- =========================================================================
                     MODAL: FORGOT PASSWORD VIA EMAIL OTP (รีเซ็ตรหัสผ่านด้วย OTP ทางอีเมล 3 ขั้นตอน)
                     ========================================================================= -->
                    <div id="modal-forgot-password"
                        class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 md:p-6 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl max-w-md sm:max-w-lg lg:max-w-xl 2xl:max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-100 animate-scale-in my-auto relative">

                            <!-- Modal Header -->
                            <div
                                class="p-4 sm:p-5 lg:p-6 pb-3.5 sm:pb-5 border-b border-slate-100 flex items-start justify-between gap-3 relative text-white"
                                style="background-color: #1b3e85 !important;">
                                <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
                                    <div
                                        class="w-10 h-10 sm:w-11 sm:h-11 2xl:w-14 2xl:h-14 rounded-xl sm:rounded-2xl text-white flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shadow-md shrink-0 ring-4 ring-white/10"
                                        style="background-color: #f15927 !important;">
                                        <i class="ph-bold ph-key"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm sm:text-base md:text-lg 2xl:text-2xl font-bold text-white tracking-tight leading-snug">
                                            รีเซ็ตรหัสผ่าน (Reset Password)
                                        </h3>
                                        <p class="text-[11px] sm:text-xs 2xl:text-base text-slate-200 mt-0.5 leading-relaxed">
                                            ยืนยันตัวตนด้วยรหัส OTP 6 หลักผ่านทางอีเมล
                                        </p>
                                    </div>
                                </div>
                                <button type="button" onclick="closeForgotPasswordModal()" aria-label="ปิดหน้าต่าง"
                                    class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 text-white/80 hover:text-white flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-all cursor-pointer shrink-0">
                                    <i class="ph-bold ph-x"></i>
                                </button>
                            </div>

                            <!-- Progress Steps Tracker -->
                            <div class="px-4 sm:px-6 pt-3 sm:pt-4 pb-2 bg-slate-50 border-b border-slate-100">
                                <div class="flex items-center justify-between text-[11px] sm:text-xs 2xl:text-sm">
                                    <div id="fp-tracker-1" class="flex items-center gap-1.5 font-bold text-[#f15927]">
                                        <span
                                            class="w-5 h-5 2xl:w-6 2xl:h-6 rounded-full bg-[#f15927] text-white flex items-center justify-center text-[10px] 2xl:text-xs">1</span>
                                        <span>ระบุรหัส</span>
                                    </div>
                                    <div class="w-8 2xl:w-12 h-0.5 bg-slate-200" id="fp-line-1"></div>
                                    <div id="fp-tracker-2" class="flex items-center gap-1.5 font-bold text-slate-400">
                                        <span
                                            class="w-5 h-5 2xl:w-6 2xl:h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[10px] 2xl:text-xs"
                                            id="fp-badge-2">2</span>
                                        <span>ยืนยัน OTP</span>
                                    </div>
                                    <div class="w-8 2xl:w-12 h-0.5 bg-slate-200" id="fp-line-2"></div>
                                    <div id="fp-tracker-3" class="flex items-center gap-1.5 font-bold text-slate-400">
                                        <span
                                            class="w-5 h-5 2xl:w-6 2xl:h-6 rounded-full bg-slate-200 text-slate-600 flex items-center justify-center text-[10px] 2xl:text-xs"
                                            id="fp-badge-3">3</span>
                                        <span>รหัสผ่านใหม่</span>
                                    </div>
                                </div>
                            </div>

                            <!-- Modal Body -->
                            <div class="p-4 sm:p-5 lg:p-6 space-y-3.5 sm:space-y-4 2xl:space-y-5">

                                <!-- STEP 1: Request OTP -->
                                <div id="fp-step-1" class="space-y-3.5 sm:space-y-4 2xl:space-y-5">
                                    <div
                                        class="p-3 sm:p-3.5 2xl:p-4 rounded-xl sm:rounded-2xl bg-orange-50/70 border border-orange-200/80 text-[11px] sm:text-xs 2xl:text-sm text-slate-700 leading-relaxed">
                                        <div class="font-bold text-[#f15927] flex items-center gap-1.5 mb-1">
                                            <i class="ph-fill ph-info text-base sm:text-lg 2xl:text-xl"></i>
                                            <span>ส่งรหัส OTP ยืนยันตัวตนไปยังอีเมล</span>
                                        </div>
                                        <p class="text-slate-600">
                                            กรุณาระบุรหัสนักศึกษาหรืออีเมลที่เคยลงทะเบียนไว้ ระบบจะค้นหาและส่งรหัส OTP 6
                                            หลักไปยังอีเมลของท่านโดยอัตโนมัติ
                                        </p>
                                    </div>

                                    <div class="space-y-1 sm:space-y-1.5">
                                        <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                            <label for="fp-input-sid"
                                                class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                                <span>รหัสนักศึกษา หรือ อีเมล</span>
                                                <span class="text-rose-500 font-bold">*</span>
                                            </label>
                                            <span class="text-[10.5px] sm:text-xs 2xl:text-sm text-slate-400">เช่น 621463001 หรือ
                                                อีเมลของท่าน</span>
                                        </div>
                                        <div
                                            class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/60 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                            <div
                                                class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                                <i class="ph-bold ph-identification-badge"></i>
                                            </div>
                                            <input type="text" id="fp-input-sid" placeholder="ระบุรหัสนักศึกษา หรือ อีเมล"
                                                maxlength="100"
                                                class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-4 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                                onkeydown="if(event.key==='Enter') handleFpRequestOtp()">
                                        </div>
                                    </div>

                                    <button type="button" id="btn-fp-request-otp" onclick="handleFpRequestOtp()"
                                        class="w-full py-3 sm:py-3.5 lg:py-3.5 xl:py-4 2xl:py-4.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm md:text-base 2xl:text-lg shadow-md shadow-orange-500/20 hover:shadow-lg active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2"
                                        style="background-color: #f15927 !important; color: #ffffff !important;">
                                        <i class="ph-bold ph-paper-plane-tilt text-base sm:text-lg 2xl:text-xl text-white"></i>
                                        <span class="text-white">ขอรหัส OTP ทางอีเมล</span>
                                    </button>
                                </div>

                                <!-- STEP 2: Verify OTP -->
                                <div id="fp-step-2" class="hidden space-y-3.5 sm:space-y-4 2xl:space-y-5">
                                    <div
                                        class="p-3 sm:p-3.5 2xl:p-4 rounded-xl sm:rounded-2xl bg-emerald-50/80 border border-emerald-200 text-[11px] sm:text-xs 2xl:text-sm text-emerald-900 leading-relaxed">
                                        <div class="font-bold flex items-center gap-1.5 mb-1 text-emerald-800">
                                            <i class="ph-fill ph-check-circle text-base sm:text-lg 2xl:text-xl text-emerald-600"></i>
                                            <span>ส่งรหัส OTP เรียบร้อยแล้ว!</span>
                                        </div>
                                        <p class="text-emerald-700">
                                            ระบบส่งรหัส 6 หลักไปยังอีเมล: <strong id="fp-display-masked-email"
                                                class="font-mono text-emerald-900 font-bold underline"></strong>
                                            (กรุณาตรวจเช็คในกล่องข้อความหรือโฟลเดอร์อีเมลขยะ / Spam)
                                        </p>
                                    </div>

                                    <div class="space-y-1 sm:space-y-1.5">
                                        <label class="block text-xs sm:text-sm 2xl:text-base font-bold text-slate-700 text-center">
                                            กรอกรหัสความปลอดภัย OTP 6 หลัก
                                        </label>
                                        <input type="text" id="fp-input-otp" maxlength="6" inputmode="numeric"
                                            placeholder="• • • • • •" autocomplete="one-time-code"
                                            class="w-full py-3 sm:py-3.5 2xl:py-4 px-4 text-center text-2xl sm:text-3xl 2xl:text-4xl font-black tracking-[0.4em] font-mono text-slate-800 bg-slate-50 border-2 border-slate-200 rounded-xl sm:rounded-2xl focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/15 transition-all"
                                            onkeydown="if(event.key==='Enter') handleFpVerifyOtp()">
                                    </div>

                                    <div class="flex items-center justify-between text-[11px] sm:text-xs 2xl:text-sm text-slate-500 pt-1">
                                        <span class="font-medium flex items-center gap-1 text-slate-500">
                                            <i class="ph-bold ph-clock"></i> หมดอายุใน <span id="fp-timer-countdown"
                                                class="font-bold text-[#f15927]">15:00</span>
                                        </span>
                                        <button type="button" id="btn-fp-resend" disabled onclick="handleFpResendOtp()"
                                            class="font-bold text-slate-400 disabled:opacity-50 hover:text-[#f15927] transition-colors cursor-pointer">
                                            ขอรหัสใหม่ (<span id="fp-resend-countdown">60</span>s)
                                        </button>
                                    </div>

                                    <div class="pt-2 space-y-2">
                                        <button type="button" id="btn-fp-verify-otp" onclick="handleFpVerifyOtp()"
                                            class="w-full py-3 sm:py-3.5 lg:py-3.5 xl:py-4 2xl:py-4.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm md:text-base 2xl:text-lg shadow-md transition-all flex items-center justify-center gap-2 cursor-pointer text-white"
                                            style="background-color: #1b3e85 !important;">
                                            <i class="ph-bold ph-shield-check text-base sm:text-lg 2xl:text-xl"></i>
                                            <span>ยืนยันรหัส OTP</span>
                                        </button>
                                        <button type="button" onclick="goToFpStep(1)"
                                            class="w-full py-2 text-xs 2xl:text-sm text-slate-500 hover:text-slate-700 font-semibold transition-colors cursor-pointer text-center">
                                            ← ย้อนกลับไปเปลี่ยนรหัสนักศึกษา/อีเมล
                                        </button>
                                    </div>
                                </div>

                                <!-- STEP 3: Set New Password -->
                                <div id="fp-step-3" class="hidden space-y-3.5 sm:space-y-4 2xl:space-y-5">
                                    <div
                                        class="p-3 sm:p-3.5 2xl:p-4 rounded-xl sm:rounded-2xl bg-blue-50/80 border border-blue-200 text-[11px] sm:text-xs 2xl:text-sm text-blue-900 leading-relaxed">
                                        <div class="font-bold flex items-center gap-1.5 mb-1 text-[#1b3e85]">
                                            <i class="ph-bold ph-lock-key text-base sm:text-lg 2xl:text-xl"></i>
                                            <span>ยืนยันตัวตนสำเร็จ! กำหนดรหัสผ่านใหม่</span>
                                        </div>
                                        <p class="text-blue-800">
                                            สำหรับรหัสนักศึกษา: <strong id="fp-display-student-id"
                                                class="font-mono text-[#f15927]"></strong> (ความยาวอย่างน้อย 6 ตัวอักษร)
                                        </p>
                                    </div>

                                    <!-- Input: New Password -->
                                    <div class="space-y-1 sm:space-y-1.5">
                                        <label for="fp-input-new-pass" class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                                            รหัสผ่านใหม่ <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <div
                                            class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/60 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all overflow-hidden">
                                            <div
                                                class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                                <i class="ph-bold ph-lock"></i>
                                            </div>
                                            <input type="password" id="fp-input-new-pass"
                                                placeholder="กำหนดรหัสผ่านใหม่อย่างน้อย 6 ตัวอักษร"
                                                class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0">
                                            <button type="button"
                                                onclick="togglePasswordVisibility('fp-input-new-pass', this)"
                                                class="absolute right-2 sm:right-3 w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-lg hover:bg-slate-200/60 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-colors cursor-pointer">
                                                <i class="ph-bold ph-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <!-- Input: Confirm New Password -->
                                    <div class="space-y-1 sm:space-y-1.5">
                                        <label for="fp-input-confirm-pass"
                                            class="block text-xs sm:text-sm 2xl:text-base font-semibold text-slate-700">
                                            ยืนยันรหัสผ่านใหม่อีกครั้ง <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <div
                                            class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/60 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all overflow-hidden">
                                            <div
                                                class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                                <i class="ph-bold ph-lock-key"></i>
                                            </div>
                                            <input type="password" id="fp-input-confirm-pass"
                                                placeholder="กรอกรหัสผ่านใหม่อีกครั้งเพื่อยืนยัน"
                                                class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                                onkeydown="if(event.key==='Enter') handleFpSubmitPassword()">
                                            <button type="button"
                                                onclick="togglePasswordVisibility('fp-input-confirm-pass', this)"
                                                class="absolute right-2 sm:right-3 w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-lg hover:bg-slate-200/60 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-colors cursor-pointer">
                                                <i class="ph-bold ph-eye"></i>
                                            </button>
                                        </div>
                                    </div>

                                    <button type="button" id="btn-fp-submit-password" onclick="handleFpSubmitPassword()"
                                        class="w-full py-3 sm:py-3.5 lg:py-3.5 xl:py-4 2xl:py-4.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm md:text-base 2xl:text-lg shadow-md shadow-orange-500/20 hover:shadow-lg active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2"
                                        style="background-color: #f15927 !important; color: #ffffff !important;">
                                        <i class="ph-bold ph-check text-base sm:text-lg 2xl:text-xl text-white"></i>
                                        <span class="text-white">บันทึกรหัสผ่านใหม่</span>
                                    </button>
                                </div>

                            </div>

                            <!-- Footer -->
                            <div
                                class="px-4 sm:px-6 py-3 sm:py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs sm:text-xs 2xl:text-sm text-slate-500">
                                <button type="button" onclick="closeForgotPasswordModal(); openNonThaidAuthModal();"
                                    class="text-[#0d6efd] hover:text-[#0b5ed7] font-semibold flex items-center gap-1 transition-colors cursor-pointer">
                                    <i class="ph-bold ph-arrow-left"></i>
                                    <span>เข้าสู่ระบบด้วยรหัสนักศึกษา</span>
                                </button>
                                <button type="button" onclick="closeForgotPasswordModal()"
                                    class="text-slate-400 hover:text-slate-700 font-medium cursor-pointer">
                                    ปิดหน้าต่าง
                                </button>
                            </div>

                        </div>
                    </div>

                    <!-- =========================================================================
                      MODAL: DIRECT ALUMNI ACCESS (เข้าสู่ระบบด้วย รหัสนักศึกษา + รหัสผ่าน - 5-Tier Responsive)
                      ========================================================================= -->
                    <div id="modal-non-thaid-auth"
                        class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 md:p-6 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
                        <style>
                            #modal-non-thaid-auth input:-webkit-autofill,
                            #modal-non-thaid-auth input:-webkit-autofill:hover {
                                -webkit-box-shadow: 0 0 0 1000px #f8fafc inset !important;
                                -webkit-text-fill-color: #0f172a !important;
                            }

                            #modal-non-thaid-auth input:focus:-webkit-autofill {
                                -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
                                -webkit-text-fill-color: #0f172a !important;
                            }

                            .crru-brand-orange-bg {
                                background-color: #f15927 !important;
                                background: linear-gradient(135deg, #f15927 0%, #d94a1d 100%) !important;
                                color: #ffffff !important;
                            }

                            .crru-brand-orange-bg:hover {
                                background-color: #d94a1d !important;
                                color: #ffffff !important;
                            }
                        </style>
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl max-w-md sm:max-w-lg lg:max-w-xl 2xl:max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-100 animate-scale-in my-auto relative">

                            <!-- Header: Clean Modern Header -->
                            <div
                                class="p-4 sm:p-5 lg:p-6 pb-3.5 sm:pb-5 border-b border-slate-100 flex items-center justify-between gap-3 relative">
                                <div class="flex items-center gap-2.5 sm:gap-4 min-w-0">
                                    <div class="w-10 h-10 sm:w-11 sm:h-11 2xl:w-14 2xl:h-14 rounded-xl sm:rounded-2xl flex items-center justify-center text-xl sm:text-2xl 2xl:text-3xl shadow-md shrink-0 crru-brand-orange-bg"
                                        style="background-color: #f15927 !important; color: #ffffff !important;">
                                        <i class="ph-bold ph-student text-white"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h3
                                            class="text-sm sm:text-base md:text-lg 2xl:text-2xl font-bold text-slate-900 tracking-tight leading-snug">
                                            เข้าสู่ระบบศิษย์เก่า
                                        </h3>
                                        <p class="text-[11px] sm:text-xs 2xl:text-base text-slate-500 mt-0.5">
                                            ระบุรหัสนักศึกษา 9 หลัก และรหัสผ่านเพื่อเข้าใช้งาน
                                        </p>
                                    </div>
                                </div>
                                <button type="button" onclick="closeNonThaidAuthModal()" aria-label="ปิดหน้าต่าง"
                                    class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-slate-100 hover:bg-slate-200 active:scale-95 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base transition-all cursor-pointer shrink-0">
                                    <i class="ph-bold ph-x"></i>
                                </button>
                            </div>

                            <!-- Modal Body -->
                            <div class="p-4 sm:p-5 lg:p-6 space-y-3.5 sm:space-y-4 2xl:space-y-5">

                                <!-- Input 1: Student ID (รหัสนักศึกษา) -->
                                <div class="space-y-1 sm:space-y-1.5">
                                    <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                        <label for="non-thaid-input-sid"
                                            class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                            <i class="ph-bold ph-identification-card text-[#f15927]"></i>
                                            <span>รหัสนักศึกษา (Student ID)</span>
                                            <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <span id="non-thaid-sid-counter"
                                            class="text-[10.5px] sm:text-xs 2xl:text-sm font-mono transition-all text-slate-400">รหัส 9 หลัก</span>
                                    </div>

                                    <div
                                        class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                        <div
                                            class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                            <i class="ph-bold ph-identification-card"></i>
                                        </div>
                                        <input type="text" id="non-thaid-input-sid"
                                            placeholder="กรอกรหัสนักศึกษา 9 หลัก (เช่น 651413006)" maxlength="80"
                                            class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                            oninput="handleNonThaidSidInput(this, event)"
                                            onkeydown="handleNonThaidSidKeyDown(event, this)">
                                        <!-- Clear Button -->
                                        <button type="button" id="btn-clear-non-thaid-sid" onclick="clearNonThaidSid()"
                                            class="hidden absolute right-2.5 sm:right-3 w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-slate-200/70 hover:bg-slate-300 text-slate-500 flex items-center justify-center text-xs transition-all cursor-pointer">
                                            <i class="ph-bold ph-x"></i>
                                        </button>
                                    </div>
                                    <p class="text-[10.5px] sm:text-[11.5px] 2xl:text-sm text-slate-400 flex items-center gap-1 sm:gap-1.5 px-0.5 sm:px-1 pt-0.5">
                                        <i class="ph-bold ph-info text-[#f15927] shrink-0"></i>
                                        <span>กรอกรหัสนักศึกษา 9 หลักของท่าน</span>
                                    </p>
                                </div>

                                <!-- Input 2: Password -->
                                <div class="space-y-1 sm:space-y-1.5 pt-0.5">
                                    <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                        <label for="non-thaid-input-password"
                                            class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                            <i class="ph-bold ph-lock-key text-[#f15927]"></i>
                                            <span>รหัสผ่าน (Password)</span>
                                            <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <button type="button" onclick="closeNonThaidAuthModal(); openForgotPasswordModal();"
                                            class="text-[11px] sm:text-xs 2xl:text-sm text-blue-600 hover:text-blue-700 hover:underline font-medium cursor-pointer">
                                            ลืมรหัสผ่าน?
                                        </button>
                                    </div>

                                    <div
                                        class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/50 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                        <div
                                            class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-lg sm:text-xl 2xl:text-2xl">
                                            <i class="ph-bold ph-lock-key"></i>
                                        </div>
                                        <input type="password" id="non-thaid-input-password"
                                            placeholder="กรอกรหัสผ่าน (เริ่มต้น: รหัสนักศึกษา)" maxlength="100"
                                            class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                            onkeydown="if(event.key==='Enter') handleNonThaidDirectSubmit()">
                                        <!-- Toggle Eye Button -->
                                        <button type="button"
                                            onclick="togglePasswordVisibility('non-thaid-input-password', 'icon-toggle-non-thaid-pwd')"
                                            class="absolute right-2 sm:right-3 w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-lg hover:bg-slate-200/60 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-colors cursor-pointer"
                                            title="แสดง/ซ่อนรหัสผ่าน">
                                            <i id="icon-toggle-non-thaid-pwd" class="ph-bold ph-eye"></i>
                                        </button>
                                    </div>
                                    <div
                                        class="p-2.5 sm:p-3 2xl:p-3.5 rounded-xl sm:rounded-2xl bg-amber-50/70 border border-amber-200/60 text-[11px] sm:text-xs 2xl:text-sm text-amber-900 flex items-start gap-2 sm:gap-2.5 mt-2">
                                        <i class="ph-fill ph-info text-amber-600 text-sm sm:text-base shrink-0 mt-0.5"></i>
                                        <span class="leading-relaxed">เข้าใช้งานครั้งแรก: ใช้ <strong>รหัสนักศึกษา</strong> ทั้ง 2 ช่อง (ทั้งชื่อผู้ใช้และรหัสผ่านเริ่มต้น)</span>
                                    </div>
                                </div>

                                <!-- ยืนยันความเป็นมนุษย์ (Human Verification / CAPTCHA) -->
                                <div class="p-2.5 sm:p-3 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200 shadow-2xs space-y-2 mt-2">
                                    <div class="flex items-center justify-between text-xs sm:text-sm">
                                        <label class="font-semibold text-slate-700 flex items-center gap-1.5 cursor-pointer">
                                            <i class="ph-bold ph-shield-check text-[#f15927]"></i>
                                            <span>ยืนยันความเป็นมนุษย์</span>
                                            <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <span class="text-[10px] sm:text-[11px] text-[#f15927] font-semibold bg-orange-100/70 px-2 py-0.5 rounded-full border border-orange-200">
                                            คำนวณผลลัพธ์เลขในภาพ
                                        </span>
                                    </div>
                                    <div class="flex flex-col sm:flex-row items-center gap-2 sm:gap-2.5">
                                        <div class="relative group w-full sm:w-auto flex-shrink-0">
                                            <div class="w-full sm:w-36 h-10 bg-white rounded-xl overflow-hidden border border-slate-200 shadow-inner flex items-center justify-center p-1">
                                                <img src="admin/captcha.php" id="modalCaptchaImage" alt="CAPTCHA"
                                                     class="w-full h-full object-fill rounded-lg cursor-pointer hover:opacity-85 transition-opacity mix-blend-multiply filter contrast-125"
                                                     title="คลิกเพื่อเปลี่ยนโจทย์คำนวณใหม่"
                                                     onclick="refreshAlumniCaptcha()">
                                            </div>
                                            <button type="button" onclick="refreshAlumniCaptcha()"
                                                    title="เปลี่ยนโจทย์คำนวณ"
                                                    class="absolute -right-2 -top-2 w-6 h-6 bg-white text-[#f15927] rounded-full border border-slate-200 flex items-center justify-center shadow-md transition-transform hover:rotate-180 duration-500 hover:scale-110">
                                                <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                                            </button>
                                        </div>
                                        <div class="w-full flex-1 relative group">
                                            <i class="ph-bold ph-math-operations absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-[#f15927] transition-colors text-base"></i>
                                            <input type="number" id="non-thaid-input-captcha"
                                                   class="w-full h-10 pl-8.5 pr-3 text-center text-sm sm:text-base font-bold bg-white border border-slate-200 focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/10 rounded-xl text-slate-800 placeholder:text-slate-400 placeholder:text-xs placeholder:font-normal outline-none transition-all"
                                                   placeholder="กรอกผลลัพธ์..."
                                                   autocomplete="off"
                                                   onkeydown="if(event.key==='Enter') handleNonThaidDirectSubmit('modal')">
                                        </div>
                                    </div>
                                </div>

                                <!-- Action CTA Button -->
                                <button type="button" id="btn-non-thaid-direct-submit"
                                    onclick="handleNonThaidDirectSubmit()"
                                    class="w-full py-3 sm:py-3.5 lg:py-3.5 xl:py-4 2xl:py-4.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm md:text-base 2xl:text-lg shadow-md shadow-orange-500/20 hover:shadow-lg active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer mt-2 crru-brand-orange-bg"
                                    style="background-color: #f15927 !important; color: #ffffff !important;">
                                    <i class="ph-bold ph-sign-in text-base sm:text-lg 2xl:text-xl text-white"></i>
                                    <span class="text-white">เข้าสู่ระบบ / บันทึกประวัติศิษย์เก่า</span>
                                </button>
                            </div>

                            <!-- Footer: Clean Subtle Links -->
                            <div
                                class="px-4 sm:px-6 py-3 sm:py-3.5 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs sm:text-xs 2xl:text-sm text-slate-500">
                                <button type="button" onclick="closeNonThaidAuthModal(); openForgotPasswordModal();"
                                    class="text-[#0d6efd] hover:text-[#0b5ed7] font-semibold flex items-center gap-1 sm:gap-1.5 transition-colors cursor-pointer group">
                                    <i class="ph-bold ph-key text-[#0d6efd]"></i>
                                    <span class="group-hover:underline">ลืมรหัสผ่าน? (ส่ง OTP ไปยัง E-mail)</span>
                                </button>
                                <button type="button" onclick="closeNonThaidAuthModal()"
                                    class="text-slate-400 hover:text-slate-700 font-medium cursor-pointer">
                                    ปิดหน้าต่าง
                                </button>
                            </div>
                            </div>

                        </div>
                    </div>

                    <!-- =========================================================================
                     MODAL: SET NEW PASSWORD (5-Tier Responsive System: Mobile, Tablet, Notebook, Desktop, Large Screen)
                     ========================================================================= -->
                    <div id="modal-set-new-password"
                        class="fixed inset-0 z-50 hidden items-center justify-center p-2.5 sm:p-4 md:p-6 2xl:p-8 bg-slate-900/65 backdrop-blur-sm overflow-y-auto">
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] max-w-[95vw] sm:max-w-lg lg:max-w-xl 2xl:max-w-2xl w-full max-h-[calc(100dvh-1.25rem)] sm:max-h-[calc(100dvh-2.5rem)] lg:max-h-[calc(100dvh-3.5rem)] flex flex-col overflow-hidden shadow-2xl border border-slate-100 animate-scale-in my-auto relative">

                            <!-- Header (Shrink-0: Fixed at top of modal across all screen sizes) -->
                            <div
                                class="modal-header-compact p-3.5 sm:p-5 lg:p-6 2xl:p-7 pb-3 sm:pb-4.5 border-b border-slate-100 flex items-center justify-between gap-3 relative text-white shrink-0"
                                style="background-color: #1b3e85 !important;">
                                <div class="flex items-center gap-2.5 sm:gap-3.5 2xl:gap-4.5 min-w-0">
                                    <div
                                        class="w-9 h-9 sm:w-11 sm:h-11 2xl:w-14 2xl:h-14 rounded-xl sm:rounded-2xl text-white flex items-center justify-center text-lg sm:text-2xl 2xl:text-3xl shadow-md shrink-0 ring-4 ring-white/10"
                                        style="background-color: #f15927 !important;">
                                        <i class="ph-bold ph-key"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h3 class="text-sm sm:text-base md:text-lg 2xl:text-2xl font-bold text-white tracking-tight leading-snug">
                                            ตั้งรหัสผ่านใหม่ &amp; ระบุ <span class="whitespace-nowrap">E-mail</span>
                                        </h3>
                                        <p class="text-[10.5px] sm:text-xs 2xl:text-base text-slate-200 mt-0.5 leading-relaxed truncate">
                                            สำหรับรหัสนักศึกษา: <span id="set-pwd-student-id"
                                                class="font-bold text-white font-mono">-</span>
                                        </p>
                                    </div>
                                </div>
                                <button type="button" id="btn-close-set-password-modal" onclick="closeSetNewPasswordModal()" aria-label="ปิดหน้าต่าง"
                                    class="w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-full bg-white/10 hover:bg-white/20 active:scale-95 text-white/80 hover:text-white flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-all cursor-pointer shrink-0">
                                    <i class="ph-bold ph-x"></i>
                                </button>
                            </div>

                            <!-- Modal Body (Scrollable with custom sleek scrollbar so content never cuts off on Notebook/Mobile) -->
                            <div class="modal-body-scrollable p-3.5 sm:p-5 lg:p-6 2xl:p-7 overflow-y-auto flex-1 overscroll-contain space-y-3 sm:space-y-4 2xl:space-y-5.5 custom-modal-scrollbar">
                                <!-- Alert for Initial Login / Forced Mode -->
                                <div id="set-pwd-initial-alert"
                                    class="hidden p-2.5 sm:p-3.5 2xl:p-4 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200/90 text-[11px] sm:text-xs 2xl:text-sm text-amber-900 flex items-start gap-2 sm:gap-2.5 leading-relaxed">
                                    <i class="ph-fill ph-shield-warning text-base sm:text-lg 2xl:text-xl text-amber-600 shrink-0 mt-0.5"></i>
                                    <div>
                                        <strong class="font-bold">เข้าสู่ระบบครั้งแรก:</strong>
                                        กรุณาระบุ <span class="whitespace-nowrap font-bold">E-mail</span> และตั้งรหัสผ่านใหม่ของท่านเพื่อความปลอดภัยและใช้เข้าสู่ระบบในครั้งถัดไป
                                    </div>
                                </div>

                                <!-- Input 0: E-mail (อีเมลสำหรับติดต่อ / กู้คืนรหัสผ่าน) -->
                                <div class="space-y-1 sm:space-y-1.5">
                                    <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                        <label for="set-new-email-input"
                                            class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                            <i class="ph-bold ph-envelope text-[#f15927]"></i>
                                            <span>อีเมลติดต่อ / กู้คืนรหัสผ่าน (<span class="whitespace-nowrap">E-mail</span>)</span>
                                            <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <span class="text-[9.5px] sm:text-[11px] 2xl:text-xs text-rose-600 bg-rose-50 px-2 py-0.5 rounded-full font-medium border border-rose-200/60 whitespace-nowrap">บังคับเป็น E-mail</span>
                                    </div>
                                    <div
                                        class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/60 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                        <div
                                            class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-base sm:text-xl 2xl:text-2xl">
                                            <i class="ph-bold ph-envelope-simple"></i>
                                        </div>
                                        <input type="email" id="set-new-email-input" required
                                            placeholder="เช่น yourname@gmail.com หรืออีเมลที่ติดต่อได้" maxlength="100"
                                            class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-4 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                            onkeydown="if(event.key==='Enter') document.getElementById('set-new-password-input')?.focus()">
                                    </div>
                                    <p class="text-[10px] sm:text-[11.5px] 2xl:text-sm text-slate-400 flex items-center gap-1 sm:gap-1.5 px-0.5 sm:px-1">
                                        <i class="ph-bold ph-info text-[#f15927] shrink-0"></i>
                                        <span>ระบุ <span class="whitespace-nowrap">E-mail</span> ที่ติดต่อได้ เพื่อใช้รับรหัส OTP สำหรับกู้คืนรหัสผ่าน</span>
                                    </p>
                                </div>

                                <!-- Input 1: New Password -->
                                <div class="space-y-1 sm:space-y-1.5">
                                    <div class="flex items-center justify-between text-xs sm:text-sm 2xl:text-base">
                                        <label for="set-new-password-input"
                                            class="font-semibold text-slate-700 flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                            <i class="ph-bold ph-lock-key text-[#f15927]"></i>
                                            <span>รหัสผ่านใหม่ (New Password)</span>
                                            <span class="text-rose-500 font-bold">*</span>
                                        </label>
                                        <span class="text-[10px] sm:text-xs 2xl:text-sm font-mono text-slate-400">อย่างน้อย 6 ตัวอักษร</span>
                                    </div>
                                    <div
                                        class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/60 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                        <div
                                            class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-base sm:text-xl 2xl:text-2xl">
                                            <i class="ph-bold ph-lock-key"></i>
                                        </div>
                                        <input type="password" id="set-new-password-input"
                                            placeholder="ระบุรหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร)" maxlength="100"
                                            class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                            onkeydown="if(event.key==='Enter') document.getElementById('set-confirm-password-input')?.focus()">
                                        <button type="button"
                                            onclick="togglePasswordVisibility('set-new-password-input', 'icon-toggle-new-pwd')"
                                            class="absolute right-2 sm:right-3 w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-lg hover:bg-slate-200/60 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-colors cursor-pointer"
                                            title="แสดง/ซ่อนรหัสผ่าน">
                                            <i id="icon-toggle-new-pwd" class="ph-bold ph-eye"></i>
                                        </button>
                                    </div>
                                    <p class="text-[10px] sm:text-[11.5px] 2xl:text-sm text-slate-400 flex items-center gap-1 sm:gap-1.5 px-0.5 sm:px-1">
                                        <i class="ph-bold ph-shield-check text-emerald-600 shrink-0"></i>
                                        <span>ความยาวอย่างน้อย 6 ตัวอักษร (แนะนำให้ผสมตัวอักษรและตัวเลข)</span>
                                    </p>
                                </div>

                                <!-- Input 2: Confirm Password -->
                                <div class="space-y-1 sm:space-y-1.5">
                                    <label for="set-confirm-password-input"
                                        class="font-semibold text-slate-700 text-xs sm:text-sm 2xl:text-base flex items-center gap-1 sm:gap-1.5 cursor-pointer">
                                        <i class="ph-bold ph-check-circle text-[#f15927]"></i>
                                        <span>ยืนยันรหัสผ่านใหม่ (Confirm Password)</span>
                                        <span class="text-rose-500 font-bold">*</span>
                                    </label>
                                    <div
                                        class="relative flex items-center rounded-xl sm:rounded-2xl border border-slate-200 bg-slate-50/60 hover:border-slate-300 focus-within:border-[#f15927] focus-within:bg-white focus-within:ring-4 focus-within:ring-[#f15927]/10 transition-all group overflow-hidden">
                                        <div
                                            class="pl-3 sm:pl-4 pr-1.5 sm:pr-2 text-slate-400 group-focus-within:text-[#f15927] transition-colors flex items-center justify-center shrink-0 text-base sm:text-xl 2xl:text-2xl">
                                            <i class="ph-bold ph-check-circle"></i>
                                        </div>
                                        <input type="password" id="set-confirm-password-input"
                                            placeholder="กรอกรหัสผ่านใหม่อีกครั้ง" maxlength="100"
                                            class="w-full py-2.5 sm:py-3.5 2xl:py-4 pr-9 sm:pr-10 text-xs sm:text-sm md:text-base 2xl:text-lg font-medium text-slate-800 placeholder:text-slate-400 placeholder:font-normal bg-transparent border-none outline-none focus:outline-none focus:ring-0"
                                            onkeydown="if(event.key==='Enter') handleSetNewPasswordSubmit()">
                                        <button type="button"
                                            onclick="togglePasswordVisibility('set-confirm-password-input', 'icon-toggle-confirm-pwd')"
                                            class="absolute right-2 sm:right-3 w-7 h-7 sm:w-8 sm:h-8 2xl:w-10 2xl:h-10 rounded-lg hover:bg-slate-200/60 text-slate-400 hover:text-slate-700 flex items-center justify-center text-sm sm:text-base 2xl:text-xl transition-colors cursor-pointer"
                                            title="แสดง/ซ่อนรหัสผ่าน">
                                            <i id="icon-toggle-confirm-pwd" class="ph-bold ph-eye"></i>
                                        </button>
                                    </div>
                                </div>

                                <!-- Submit Button (Solid orange color, no gradient) -->
                                <button type="button" id="btn-submit-set-password" onclick="handleSetNewPasswordSubmit()"
                                    class="w-full py-2.5 sm:py-3.5 lg:py-3.5 xl:py-4 2xl:py-4.5 px-4 sm:px-6 rounded-xl sm:rounded-2xl font-bold text-xs sm:text-sm md:text-base 2xl:text-lg shadow-md shadow-orange-500/20 hover:shadow-lg active:scale-[0.99] transition-all flex items-center justify-center gap-2 cursor-pointer mt-1 sm:mt-2"
                                    style="background-color: #f15927 !important; color: #ffffff !important;">
                                    <i class="ph-bold ph-check text-base sm:text-lg 2xl:text-xl text-white"></i>
                                    <span class="text-white">บันทึกข้อมูลและเข้าสู่ระบบ</span>
                                </button>
                            </div>

                            <!-- Footer (Shrink-0: Fixed at bottom of modal across all screen sizes) -->
                            <div id="set-password-footer"
                                class="px-3.5 sm:px-6 py-2.5 sm:py-3.5 2xl:py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-between text-xs 2xl:text-sm shrink-0">
                                <div id="set-password-forced-hint" class="hidden text-[11px] sm:text-xs 2xl:text-sm text-rose-600 font-semibold flex items-center gap-1.5">
                                    <i class="ph-bold ph-lock-key text-xs sm:text-sm 2xl:text-base"></i>
                                    <span>ระบบบังคับให้ตั้งรหัสผ่านใหม่ก่อนเข้าใช้งาน</span>
                                </div>
                                <button type="button" id="btn-cancel-set-password" onclick="closeSetNewPasswordModal()"
                                    class="px-3 sm:px-4 py-1.5 sm:py-2 rounded-xl text-slate-500 hover:text-slate-800 text-xs 2xl:text-sm font-semibold hover:bg-slate-200/60 transition-all cursor-pointer ml-auto">
                                    ปิดหน้าต่าง / ทำภายหลัง
                                </button>
                            </div>

                        </div>
                    </div>

                    <!-- STEP 2: ALUMNI FORM (ขั้นตอนที่ 2: กรอกข้อมูล - ปลดล็อกหลังผ่าน ThaID / OTP) -->
                    <form id="alumni-profile-form" onsubmit="handleSaveAlumniProfile(event)"
                        class="hidden p-4 sm:p-6 md:p-8 lg:p-10 2xl:p-12 space-y-6 sm:space-y-8"
                        oninput="updateCompletenessMeter()">
                        <input type="hidden" name="action" value="saveAlumniProfile">
                        <input type="hidden" name="csrf_token" id="alumni-csrf-token"
                            value="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
                        <input type="hidden" name="edit_token" id="alumni-edit-token" value="">

                        <!-- Verified Edit Mode Banner -->
                        <div id="alumni-edit-mode-banner"
                            class="p-4 sm:p-5 rounded-2xl bg-blue-50 border-2 border-blue-200/90 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-xs">
                            <div class="flex items-center gap-3.5">
                                <div
                                    class="w-11 h-11 rounded-2xl bg-[#1b3e85] text-white flex items-center justify-center text-2xl shrink-0 shadow-md shadow-[#1b3e85]/25">
                                    <i class="ph-bold ph-shield-check"></i>
                                </div>
                                <div>
                                    <div class="text-sm font-bold text-[#1b3e85] flex items-center gap-2 flex-wrap">
                                        <span>ขั้นตอนที่ 2 • กรอกและอัปเดตข้อมูลศิษย์เก่า</span>
                                        <span id="alumni-edit-mode-badge"
                                            class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#1b3e85] text-white shadow-2xs inline-flex items-center gap-1">
                                            <i class="ph-bold ph-shield-check"></i> ยืนยันตัวตนเรียบร้อยแล้ว</span>
                                    </div>
                                    <p class="text-xs text-slate-600 mt-0.5">
                                        ระบบเชื่อมต่อและยืนยันตัวตนเรียบร้อยแล้ว
                                        ท่านสามารถกรอกหรือปรับปรุงข้อมูลอาชีพและทักษะด้านล่างได้เลยครับ
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                                <button type="button" onclick="openSetNewPasswordModal()"
                                    class="w-full sm:w-auto px-3.5 py-2 rounded-xl bg-amber-500 hover:bg-amber-600 active:scale-95 text-white text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5 cursor-pointer">
                                    <i class="ph-bold ph-key"></i>
                                    <span>ตั้งรหัสผ่านใหม่</span>
                                </button>
                                <button type="button" onclick="revertToThaidGateway()"
                                    class="w-full sm:w-auto px-3.5 py-2.5 sm:py-2 rounded-xl bg-white hover:bg-slate-50 text-slate-700 border border-slate-200 text-xs font-bold transition-colors shrink-0 flex items-center justify-center gap-1.5 shadow-2xs cursor-pointer">
                                    <i class="ph-bold ph-arrows-clockwise"></i>
                                    <span>สลับบัญชี / เข้าสู่ระบบใหม่</span>
                                </button>
                            </div>
                        </div>

                        <!-- STEP 1: Student ID Lookup, Academic Background & Personal Info -->
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 lg:p-8 border border-slate-200/90 shadow-xs space-y-6 transition-all">
                            <!-- Section 1 Header -->
                            <div
                                class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] text-xs font-bold mb-1.5 border border-orange-200/60">
                                        <i class="ph-bold ph-student"></i> ส่วนที่ 1 • ข้อมูลการศึกษาและข้อมูลส่วนตัว
                                    </span>
                                    <h3 class="text-base sm:text-xl font-bold text-[#333333]">ยืนยันรหัสนักศึกษา
                                        ประวัติการศึกษา และข้อมูลส่วนตัว</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">ตรวจสอบข้อมูลตัวตนจากฐานข้อมูลทะเบียนนักศึกษา
                                        และบันทึกประวัติการศึกษาของท่าน</p>
                                </div>
                                <span id="student-verify-badge"
                                    class="hidden inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 w-fit shrink-0 border border-emerald-200 shadow-2xs">
                                    <i class="ph-fill ph-check-circle text-emerald-600"></i> ตรวจสอบผ่านแล้ว
                                </span>
                            </div>

                            <!-- Hidden Citizen ID field for database submission -->
                            <input type="hidden" id="alumni-citizen-id" name="citizen_id" value="">

                            <!-- Verified Student Profile Card (ข้อมูลระบุตัวตนจากฐานข้อมูลนักศึกษา - สามารถแก้ไขได้) -->
                            <div id="student-verified-card"
                                class="rounded-2xl bg-slate-50/70 border border-orange-200/70 p-4 sm:p-5 shadow-2xs transition-all space-y-3.5">
                                <div
                                    class="flex flex-col sm:flex-row sm:items-center justify-between pb-3 border-b border-slate-100 gap-2">
                                    <div class="flex items-center gap-2.5">
                                        <div
                                            class="w-9 h-9 rounded-xl bg-orange-100 text-[#f15927] flex items-center justify-center text-lg font-bold shrink-0">
                                            <i class="ph-bold ph-identification-card"></i>
                                        </div>
                                        <div>
                                            <h4 class="text-sm font-bold text-slate-800 flex items-center gap-2 flex-wrap">
                                                <span>ข้อมูลยืนยันตัวตนจากฐานข้อมูลนักศึกษา</span>
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-emerald-50 text-emerald-700 border border-emerald-200/60">
                                                    <i class="ph-fill ph-check-circle text-emerald-500"></i>
                                                    ยืนยันในระบบแล้ว
                                                </span>
                                                <span
                                                    class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-semibold bg-orange-50 text-[#f15927] border border-orange-200/60">
                                                    <i class="ph-bold ph-pencil-simple"></i> สามารถแก้ไขข้อมูลได้
                                                </span>
                                            </h4>
                                            <p class="text-[11px] text-slate-500">
                                                ดึงข้อมูลจากระบบทะเบียนนักศึกษา คณะเทคโนโลยีดิจิทัล
                                                ท่านสามารถตรวจสอบหรือแก้ไขข้อมูลให้ถูกต้องได้
                                            </p>
                                        </div>
                                    </div>
                                    <div
                                        class="flex items-center gap-1.5 text-[11px] text-slate-500 bg-white px-2.5 py-1 rounded-lg border border-slate-200/70 w-fit shrink-0 shadow-2xs">
                                        <i class="ph-bold ph-shield-check text-[#1b3e85]"></i>
                                        <span>รักษาความปลอดภัยตามมาตรฐาน PDPA</span>
                                    </div>
                                </div>

                                <!-- 4 Key Verified Fields Grid: ชื่อ-สกุล, รหัสนักศึกษา, เลขบัตรประชาชน, E-mail (แก้ไขได้โดยตรง) -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3">
                                    <!-- Field 1: ชื่อ - นามสกุล + คำนำหน้า + ชื่อเล่น (5 Cols) -->
                                    <div
                                        class="p-3 sm:p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs sm:col-span-2 lg:col-span-5 flex flex-col justify-between gap-1.5">
                                        <div class="flex items-center justify-between gap-2">
                                            <label
                                                class="text-[11px] font-semibold text-slate-600 flex items-center gap-1 shrink-0">
                                                <i class="ph-bold ph-user text-[#f15927]"></i> ชื่อ - นามสกุล <span
                                                    class="text-rose-500">*</span>
                                            </label>
                                            <div class="flex items-center gap-1 text-[11px] text-slate-500">
                                                <span class="font-medium shrink-0">ชื่อเล่น:</span>
                                                <input type="text" id="alumni-nickname" name="nickname"
                                                    placeholder="เช่น บอย"
                                                    class="w-20 sm:w-24 px-2 py-0.5 bg-slate-50 border border-slate-200 rounded-lg text-xs font-semibold text-slate-700 focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-wrap sm:flex-nowrap">
                                            <!-- Prefix Select -->
                                            <select id="alumni-prefix-select"
                                                onchange="handlePrefixSelectChange(this.value)"
                                                class="w-24 sm:w-28 px-2 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-semibold text-slate-700 focus:bg-white focus:outline-none focus:border-[#f15927] transition-all shrink-0">
                                                <option value="">คำนำหน้า</option>
                                                <option value="นาย">นาย</option>
                                                <option value="นางสาว">นางสาว</option>
                                                <option value="นาง">นาง</option>
                                                <option value="ว่าที่ ร.ต.">ว่าที่ ร.ต.</option>
                                                <option value="ว่าที่ ร.ต.หญิง">ว่าที่ ร.ต.หญิง</option>
                                                <option value="ดร.">ดร.</option>
                                                <option value="อาจารย์">อาจารย์</option>
                                                <option value="ผศ.">ผศ.</option>
                                                <option value="ผศ.ดร.">ผศ.ดร.</option>
                                                <option value="อื่นๆ">อื่นๆ (ระบุ)</option>
                                            </select>

                                            <!-- Custom Prefix Input (ปลายเปิด เมื่อเลือก อื่นๆ) -->
                                            <input type="text" id="alumni-prefix-custom"
                                                oninput="handlePrefixCustomInput(this.value)" placeholder="ระบุคำนำหน้า"
                                                class="hidden w-24 sm:w-28 px-2 py-1.5 bg-orange-50/50 border border-[#f15927]/60 rounded-lg text-xs sm:text-sm font-semibold text-slate-700 focus:bg-white focus:outline-none focus:border-[#f15927] transition-all shrink-0">

                                            <!-- Hidden actual prefix value for form submit -->
                                            <input type="hidden" id="alumni-prefix" name="prefix" value="">

                                            <!-- First Name -->
                                            <input type="text" id="alumni-first-name" name="first_name" required
                                                placeholder="ชื่อจริง" oninput="syncFullNameDisplay()"
                                                class="flex-1 min-w-[100px] px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">

                                            <!-- Last Name -->
                                            <input type="text" id="alumni-last-name" name="last_name" required
                                                placeholder="นามสกุล" oninput="syncFullNameDisplay()"
                                                class="flex-1 min-w-[110px] px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-bold text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">

                                            <!-- Compatibility element for legacy references -->
                                            <span id="verified-display-fullname" class="hidden"></span>
                                        </div>
                                    </div>

                                    <!-- Field 2: รหัสนักศึกษา (2 Cols) -->
                                    <div
                                        class="p-3 sm:p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs sm:col-span-1 lg:col-span-2 flex flex-col justify-between gap-1.5">
                                        <label for="alumni-student-id"
                                            class="text-[11px] font-semibold text-slate-600 flex items-center gap-1">
                                            <i class="ph-bold ph-identification-badge text-[#f15927]"></i> รหัสนักศึกษา
                                            <span class="text-rose-500">*</span>
                                        </label>
                                        <div>
                                            <input type="text" id="alumni-student-id" name="student_id" required
                                                placeholder="รหัสนักศึกษา 9 หลัก" maxlength="20"
                                                class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-bold text-[#f15927] font-mono focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                            <span id="verified-display-sid" class="hidden"></span>
                                        </div>
                                    </div>

                                    <!-- Field 3: เลขบัตรประชาชน (2 Cols) พร้อมปุ่ม Toggle Eye ตาม PDPA -->
                                    <div
                                        class="p-3 sm:p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs sm:col-span-1 lg:col-span-2 flex flex-col justify-between gap-1.5">
                                        <div
                                            class="text-[11px] font-semibold text-slate-600 flex items-center justify-between">
                                            <span class="flex items-center gap-1">
                                                <i class="ph-bold ph-cardholder text-[#1b3e85]"></i> เลขบัตรประชาชน
                                            </span>
                                            <button type="button" onclick="toggleCitizenIdVisibility()"
                                                class="text-[11px] text-[#0d6efd] hover:text-[#0b5ed7] font-medium flex items-center gap-1 cursor-pointer transition-colors">
                                                <i id="btn-toggle-cid-icon" class="ph-bold ph-eye"></i>
                                                <span id="btn-toggle-cid-text">แสดง</span>
                                            </button>
                                        </div>
                                        <div>
                                            <input type="text" id="verified-display-cid" readonly
                                                title="คลิกปุ่มแสดง/ซ่อน เพื่อดูเลขประจำตัวประชาชน"
                                                class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-bold text-slate-800 font-mono tracking-wider focus:bg-white focus:outline-none transition-all cursor-default"
                                                value="-">
                                        </div>
                                    </div>

                                    <!-- Field 4: E-mail (3 Cols) ซิงค์กับข้อมูลติดต่อ -->
                                    <div
                                        class="p-3 sm:p-3.5 rounded-xl bg-white border border-slate-200/90 shadow-2xs sm:col-span-2 lg:col-span-3 flex flex-col justify-between gap-1.5">
                                        <label for="alumni-email-verified"
                                            class="text-[11px] font-semibold text-slate-600 flex items-center gap-1">
                                            <i class="ph-bold ph-envelope text-[#f15927]"></i> E-mail (อีเมล) <span
                                                class="text-rose-500">*</span>
                                        </label>
                                        <div>
                                            <input type="email" id="alumni-email-verified" placeholder="example@email.com"
                                                oninput="syncVerifiedEmail(this.value)"
                                                class="w-full px-2.5 py-1.5 bg-slate-50 border border-slate-200 rounded-lg text-xs sm:text-sm font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                            <span id="verified-display-email" class="hidden"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Academic Background (ข้อมูลประวัติการศึกษา) -->
                            <div class="space-y-3 pt-3 border-t border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="w-6 h-6 rounded-lg bg-indigo-100 text-indigo-700 flex items-center justify-center text-xs font-bold shrink-0">
                                        <i class="ph-bold ph-graduation-cap"></i>
                                    </span>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800">ประวัติการศึกษา
                                        คณะเทคโนโลยีดิจิทัล</h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 gap-3.5 sm:gap-4">
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-slate-700 mb-1.5">สาขาวิชาที่สำเร็จการศึกษา
                                            <span class="text-rose-500">*</span></label>
                                        <select id="alumni-major" name="major" required
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                            <option value="">-- เลือกสาขาวิชา --</option>
                                            <option value="วิศวกรรมคอมพิวเตอร์">วิศวกรรมคอมพิวเตอร์</option>
                                            <option value="วิทยาการคอมพิวเตอร์">วิทยาการคอมพิวเตอร์</option>
                                            <option value="เทคโนโลยีสารสนเทศ">เทคโนโลยีสารสนเทศ</option>
                                            <option value="เทคโนโลยีสื่อดิจิทัล">เทคโนโลยีสื่อดิจิทัล</option>
                                            <option value="สื่อศิลปะและการออกแบบ">สื่อศิลปะและการออกแบบ</option>
                                            <option value="เทคโนโลยีดิจิทัลเพื่อธุรกิจ">เทคโนโลยีดิจิทัลเพื่อธุรกิจ</option>
                                            <option value="เทคโนโลยีปัญญาประดิษฐ์">เทคโนโลยีปัญญาประดิษฐ์</option>
                                            <option value="คณะเทคโนโลยีดิจิทัล">อื่นๆ ในคณะเทคโนโลยีดิจิทัล</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">ประเภทหลักสูตร</label>
                                        <select id="alumni-program-type" name="program_type"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                            <option value="">-- เลือกประเภทหลักสูตร --</option>
                                            <option value="ภาคปกติ">ภาคปกติ (4 ปี)</option>
                                            <option value="ภาคเทียบโอน 4 ปี">ภาคเทียบโอน</option>
                                            <option value="ภาคเสาร์-อาทิตย์">ภาค กศ.ปช. / เสาร์-อาทิตย์</option>
                                        </select>
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label class="text-xs font-bold text-slate-700">รหัสเข้าศึกษา</label>
                                            <span
                                                class="text-[10px] font-normal text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded">เลือกตอบได้</span>
                                        </div>
                                        <input type="text" id="alumni-student-code" name="student_code"
                                            placeholder="เช่น 62 หรือ รหัส 62" oninput="syncBatchGenInputs()"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                    <div>
                                        <div class="flex items-center justify-between mb-1.5">
                                            <label class="text-xs font-bold text-slate-700">รุ่นที่</label>
                                            <span
                                                class="text-[10px] font-normal text-slate-400 bg-slate-100 px-1.5 py-0.5 rounded">เลือกตอบได้</span>
                                        </div>
                                        <input type="text" id="alumni-batch-number" name="batch_number"
                                            placeholder="เช่น 15 หรือ รุ่นที่ 15" oninput="syncBatchGenInputs()"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                        <input type="hidden" id="alumni-batch-gen" name="batch_gen" value="">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-bold text-slate-700 mb-1.5">ปี พ.ศ.
                                            ที่สำเร็จการศึกษา <span class="text-rose-500">*</span></label>
                                        <input type="text" id="alumni-grad-year" name="grad_year" required
                                            placeholder="เช่น 2566" maxlength="4"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                </div>
                            </div>

                            <!-- Higher Education (Optional) -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-2">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                    <label for="alumni-higher-education"
                                        class="text-xs font-bold text-[#333333] flex items-center gap-1.5 flex-wrap">
                                        <i class="ph-bold ph-graduation-cap text-[#f15927] text-base"></i>
                                        <span>การศึกษาต่อระดับที่สูงกว่าปริญญาตรี</span>
                                        <span class="text-[11px] font-normal text-slate-500">(สามารถระบุ
                                            หรือไม่ระบุก็ได้)</span>
                                    </label>
                                    <span
                                        class="text-[10px] font-semibold text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-md w-fit shadow-2xs">ทางเลือกเพิ่มเติม
                                        • ไม่บังคับ</span>
                                </div>
                                <input type="text" id="alumni-higher-education" name="higher_education"
                                    placeholder="เช่น ปริญญาโท สาขาวิทยาการข้อมูล มหาวิทยาลัยเชียงใหม่ หรือ กำลังศึกษาต่อปริญญาเอก"
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-[#333333] focus:outline-none focus:border-[#f15927] transition-all">
                                <p class="text-[11px] text-slate-400">สำหรับศิษย์เก่าที่กำลังศึกษาต่อ
                                    หรือสำเร็จการศึกษาระดับปริญญาโท ปริญญาเอก หรือหลักสูตรเฉพาะทาง</p>
                            </div>

                            <!-- Current Address / ที่อยู่ปัจจุบัน (Personal Data) -->
                            <div class="p-4 rounded-2xl bg-slate-50/80 border border-slate-200/80 space-y-2">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                                    <label for="alumni-address"
                                        class="text-xs font-bold text-[#333333] flex items-center gap-1.5 flex-wrap">
                                        <i class="ph-bold ph-house-line text-[#f15927] text-base"></i>
                                        <span>ที่อยู่ปัจจุบัน / ที่อยู่ติดต่อได้</span>
                                        <span class="text-[11px] font-normal text-slate-500">(สามารถระบุ
                                            หรือไม่ระบุก็ได้)</span>
                                    </label>
                                    <span
                                        class="text-[10px] font-semibold text-slate-500 bg-white border border-slate-200 px-2 py-0.5 rounded-md w-fit shadow-2xs">ความลับเฉพาะคณะ
                                        • ไม่เผยแพร่สาธารณะ</span>
                                </div>
                                <textarea id="alumni-address" name="address" rows="2"
                                    placeholder="ระบุที่อยู่ เช่น บ้านเลขที่, หมู่, ถนน, ตำบล/แขวง, อำเภอ/เขต, จังหวัด, รหัสไปรษณีย์"
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-[#333333] focus:outline-none focus:border-[#f15927] leading-relaxed resize-none transition-all"></textarea>
                                <p class="text-[11px] text-slate-400">
                                    สำหรับติดต่อและจัดส่งเอกสารหรือของที่ระลึกจากคณะเทคโนโลยีดิจิทัล
                                    (จัดเก็บเป็นความลับตามมาตรฐาน PDPA)</p>
                            </div>

                            <!-- Profile Picture Upload with Silent Auto-Adjustment -->
                            <div
                                class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-center sm:items-start gap-4">
                                <div
                                    class="relative w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-slate-50 border-2 border-dashed border-slate-300 flex items-center justify-center overflow-hidden shrink-0 shadow-inner group">
                                    <img id="alumni-photo-preview" src="" alt="Preview"
                                        class="hidden w-full h-full object-cover">
                                    <i id="alumni-photo-placeholder"
                                        class="ph-duotone ph-camera text-2xl sm:text-3xl text-slate-400"></i>
                                    <div id="alumni-photo-loading"
                                        class="hidden absolute inset-0 bg-black/40 backdrop-blur-xs flex items-center justify-center text-white">
                                        <i class="ph-bold ph-spinner animate-spin text-xl text-orange-400"></i>
                                    </div>
                                </div>
                                <div class="flex-1 text-center sm:text-left">
                                    <label class="block text-xs font-bold text-slate-700 mb-1">รูปโปรไฟล์ปัจจุบันของคุณ
                                        (แนะนำรูปสุภาพ หรือรูปขณะทำงาน)</label>
                                    <p class="text-[11px] text-slate-500 mb-2">รองรับไฟล์ JPG, PNG, WEBP ขนาดไม่เกิน 5
                                        MB</p>
                                    <div class="flex flex-wrap items-center justify-center sm:justify-start gap-2">
                                        <label
                                            class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-xl bg-slate-50 border border-slate-300 hover:border-[#f15927] text-xs font-bold text-slate-700 hover:text-[#f15927] cursor-pointer transition-all shadow-2xs">
                                            <i class="ph-bold ph-upload-simple"></i>
                                            <span>เลือกรูปภาพ...</span>
                                            <input type="file" id="alumni-profile-photo" name="profile_photo"
                                                accept="image/jpeg,image/png,image/webp" onchange="previewAlumniPhoto(this)"
                                                class="hidden">
                                        </label>
                                        <button type="button" id="btn-remove-photo" onclick="clearAlumniPhotoPreview()"
                                            class="hidden px-3 py-1.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-bold transition-all">
                                            ลบรูปภาพ
                                        </button>
                                        <input type="hidden" id="alumni-remove-photo-flag" name="remove_photo" value="0">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 2: Career & Workplace Details (Redesigned: Clean, Intuitive & Friendly across all 5 screen sizes) -->
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 lg:p-8 border border-slate-200/90 shadow-xs space-y-6 transition-all">

                            <!-- Section 2 Header -->
                            <div
                                class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] text-xs font-bold mb-1.5 border border-orange-200/60">
                                        <i class="ph-bold ph-briefcase"></i> ส่วนที่ 2 • ข้อมูลการประกอบอาชีพในปัจจุบัน
                                    </span>
                                    <h3 class="text-base sm:text-xl font-bold text-[#333333]">บอกเล่าเกี่ยวกับงาน
                                        หรือสิ่งที่คุณกำลังทำอยู่ในตอนนี้</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">ข้อมูลนี้จะช่วยสร้างเครือข่ายศิษย์เก่า
                                        และเป็นแรงบันดาลใจให้กับรุ่นน้องคณะเทคโนโลยีดิจิทัล</p>
                                </div>
                                <div id="work-status-summary-badge"
                                    class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-slate-50 border border-slate-200 text-[#333333] text-xs font-bold self-start sm:self-auto shrink-0 shadow-2xs">
                                    <i class="ph-fill ph-check-circle text-[#f15927]"></i>
                                    <span>ทำงานประจำ / ข้าราชการ</span>
                                </div>
                            </div>

                            <!-- 1. สถานะการทำงานหลักในปัจจุบันของคุณ (Single-choice Radio - 5-Tier Responsive Grid) -->
                            <div class="space-y-2.5">
                                <label class="block text-sm font-bold text-[#333333]">
                                    1. สถานะการทำงานหลักในปัจจุบันของคุณ <span class="text-rose-500">*</span>
                                    <span
                                        class="font-normal text-xs text-slate-500 ml-1 block sm:inline">(กรุณาเลือกสถานะหลักที่ตรงกับคุณมากที่สุดเพียง
                                        1 ข้อ)</span>
                                </label>
                                <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-2.5 sm:gap-3.5 xl:gap-4"
                                    id="work-status-group">
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="work_status" value="employed" checked
                                            onchange="onWorkStatusChange(this)" class="work-status-radio sr-only">
                                        <div
                                            class="work-status-card is-selected p-3.5 sm:p-4 rounded-2xl text-center h-full flex flex-col items-center justify-center">
                                            <span class="status-check-badge"><i class="ph-bold ph-check"></i></span>
                                            <i
                                                class="ph-duotone ph-briefcase text-2xl sm:text-3xl block mb-1.5 sm:mb-2 mx-auto text-[#f15927]"></i>
                                            <span class="text-xs sm:text-sm font-bold block leading-snug">ทำงานประจำ /
                                                ข้าราชการ</span>
                                            <span class="text-[10px] sm:text-[11px] text-slate-400 mt-1 block">บริษัทเอกชน /
                                                หน่วยงานรัฐ</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="work_status" value="business"
                                            onchange="onWorkStatusChange(this)" class="work-status-radio sr-only">
                                        <div
                                            class="work-status-card p-3.5 sm:p-4 rounded-2xl text-center h-full flex flex-col items-center justify-center">
                                            <span class="status-check-badge"><i class="ph-bold ph-check"></i></span>
                                            <i
                                                class="ph-duotone ph-storefront text-2xl sm:text-3xl block mb-1.5 sm:mb-2 mx-auto text-[#f15927]"></i>
                                            <span class="text-xs sm:text-sm font-bold block leading-snug">เจ้าของธุรกิจ /
                                                ค้าขาย</span>
                                            <span class="text-[10px] sm:text-[11px] text-slate-400 mt-1 block">มีกิจการ
                                                หรือร้านค้าของตนเอง</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="work_status" value="freelance"
                                            onchange="onWorkStatusChange(this)" class="work-status-radio sr-only">
                                        <div
                                            class="work-status-card p-3.5 sm:p-4 rounded-2xl text-center h-full flex flex-col items-center justify-center">
                                            <span class="status-check-badge"><i class="ph-bold ph-check"></i></span>
                                            <i
                                                class="ph-duotone ph-laptop text-2xl sm:text-3xl block mb-1.5 sm:mb-2 mx-auto text-[#f15927]"></i>
                                            <span class="text-xs sm:text-sm font-bold block leading-snug">รับงานอิสระ /
                                                ฟรีแลนซ์</span>
                                            <span class="text-[10px] sm:text-[11px] text-slate-400 mt-1 block">ทำงานอิสระ /
                                                รับงานโปรเจกต์</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer select-none">
                                        <input type="radio" name="work_status" value="study"
                                            onchange="onWorkStatusChange(this)" class="work-status-radio sr-only">
                                        <div
                                            class="work-status-card p-3.5 sm:p-4 rounded-2xl text-center h-full flex flex-col items-center justify-center">
                                            <span class="status-check-badge"><i class="ph-bold ph-check"></i></span>
                                            <i
                                                class="ph-duotone ph-graduation-cap text-2xl sm:text-3xl block mb-1.5 sm:mb-2 mx-auto text-[#f15927]"></i>
                                            <span
                                                class="text-xs sm:text-sm font-bold block leading-snug">กำลังศึกษาต่อ</span>
                                            <span class="text-[10px] sm:text-[11px] text-slate-400 mt-1 block">เรียนต่อ ป.โท
                                                / ป.เอก / อบรม</span>
                                        </div>
                                    </label>
                                    <label class="cursor-pointer select-none col-span-2 md:col-span-2 lg:col-span-1">
                                        <input type="radio" name="work_status" value="looking"
                                            onchange="onWorkStatusChange(this)" class="work-status-radio sr-only">
                                        <div
                                            class="work-status-card p-3.5 sm:p-4 rounded-2xl text-center h-full flex flex-col items-center justify-center">
                                            <span class="status-check-badge"><i class="ph-bold ph-check"></i></span>
                                            <i
                                                class="ph-duotone ph-magnifying-glass text-2xl sm:text-3xl block mb-1.5 sm:mb-2 mx-auto text-[#f15927]"></i>
                                            <span
                                                class="text-xs sm:text-sm font-bold block leading-snug">กำลังมองหางาน</span>
                                            <span
                                                class="text-[10px] sm:text-[11px] text-slate-400 mt-1 block">พร้อมเปิดรับโอกาสร่วมงานใหม่</span>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <!-- 2. ประเภทงานหรือสาขาวิชาชีพของคุณ (Card 2) -->
                            <div id="sec-card-career-field"
                                class="p-4 sm:p-5 lg:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 shadow-2xs space-y-3.5 transition-all hover:border-slate-300">
                                <div class="flex items-start sm:items-center gap-3">
                                    <span
                                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-orange-100 text-[#f15927] flex items-center justify-center font-bold text-xs sm:text-sm shrink-0 shadow-2xs">
                                        <i class="ph-bold ph-compass"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <label for="alumni-career-field"
                                            class="block text-xs sm:text-sm font-bold text-slate-800"
                                            id="sec-title-career-field">
                                            2. ลักษณะงานที่คุณทำ เกี่ยวข้องกับด้านใดมากที่สุด?
                                        </label>
                                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5" id="sec-sub-career-field">
                                            เลือกกลุ่มงานที่ใกล้เคียงกับหน้าที่ปัจจุบันของคุณ
                                            (ไม่จำเป็นต้องตรงกับสาขาที่จบมา)
                                        </p>
                                    </div>
                                </div>
                                <div class="relative">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="ph-duotone ph-tree-structure text-lg text-orange-500"></i>
                                    </div>
                                    <select id="alumni-career-field" name="career_field" onchange="onCareerFieldChange()"
                                        class="w-full pl-11 pr-10 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-semibold text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all cursor-pointer appearance-none shadow-2xs">
                                        <option value="">-- กรุณาเลือกกลุ่มงานที่ใกล้เคียงที่สุด --</option>
                                        <option value="software_dev">1. งานพัฒนาโปรแกรม เว็บไซต์ และแอปพลิเคชัน (Software &
                                            Web Developer)</option>
                                        <option value="data_ai">2. งานข้อมูล ปัญญาประดิษฐ์ และการวิเคราะห์ (Data Science &
                                            AI Analytics)</option>
                                        <option value="network_sec">3. งานระบบเครือข่าย คลาวด์ และความปลอดภัย (Network,
                                            Cloud & Cybersecurity)</option>
                                        <option value="ux_media">4. งานออกแบบกราฟิก สื่อดิจิทัล และมัลติมีเดีย (Graphic,
                                            UX/UI & Digital Media)</option>
                                        <option value="it_support">5. งานดูแลและสนับสนุนระบบคอมพิวเตอร์ (IT Support,
                                            Helpdesk & SysAdmin)</option>
                                        <option value="digital_biz">6. งานบริหาร การตลาดออนไลน์ และธุรกิจดิจิทัล (Digital
                                            Marketing & Business)</option>
                                        <option value="gov_edu">7. งานรับราชการ รัฐวิสาหกิจ และครูอาจารย์ (Government &
                                            Education)</option>
                                        <option value="entrepreneur">8. งานเจ้าของธุรกิจ การค้า และบริการ (Business Owner &
                                            Entrepreneur)</option>
                                        <option value="other">9. งานด้านอื่นๆ หรือยังไม่ได้ทำงานสายคอมพิวเตอร์ (Other Field)
                                        </option>
                                    </select>
                                    <div
                                        class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="ph-bold ph-caret-down text-sm"></i>
                                    </div>
                                </div>
                            </div>

                            <!-- 3. รายละเอียดตำแหน่งและสถานที่ทำงาน (Card 3) -->
                            <div id="sec-card-work-details"
                                class="p-4 sm:p-5 lg:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 shadow-2xs space-y-4 transition-all hover:border-slate-300">
                                <div class="flex items-start sm:items-center gap-3">
                                    <span
                                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-indigo-100 text-indigo-600 flex items-center justify-center font-bold text-xs sm:text-sm shrink-0 shadow-2xs">
                                        <i class="ph-bold ph-identification-card"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-800" id="sec-title-work-details">
                                            3. รายละเอียดตำแหน่งและที่ทำงานของคุณ
                                        </h4>
                                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5" id="sec-sub-work-details">
                                            กรอกข้อมูลเพื่อให้เพื่อนๆ และรุ่นน้องทราบว่าคุณทำงานอะไรและอยู่ที่ไหน
                                        </p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5"
                                    id="sec-grid-work-details">
                                    <!-- ตำแหน่งงาน -->
                                    <div>
                                        <label for="alumni-position" class="block text-xs font-bold text-slate-700 mb-1.5"
                                            id="label-position">
                                            ตำแหน่งงานของคุณ <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-duotone ph-user-circle text-lg text-indigo-500"></i>
                                            </div>
                                            <input type="text" id="alumni-position" name="position"
                                                oninput="updateCompletenessMeter()"
                                                placeholder="เช่น โปรแกรมเมอร์, ครูคอมพิวเตอร์, เจ้าหน้าที่ไอที, เจ้าของร้าน"
                                                class="w-full pl-11 pr-3.5 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all shadow-2xs">
                                        </div>
                                        <span class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                                            <i class="ph-fill ph-info text-slate-400"></i> ระบุชื่อตำแหน่งงาน
                                            หรือหน้าที่ที่คุณรับผิดชอบ
                                        </span>
                                        <div class="flex items-center gap-1.5 flex-wrap mt-2">
                                            <span class="text-[10px] font-semibold text-slate-400">เลือกด่วน:</span>
                                            <button type="button" onclick="setQuickPosition('โปรแกรมเมอร์')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">โปรแกรมเมอร์</button>
                                            <button type="button" onclick="setQuickPosition('Frontend Developer')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">Frontend</button>
                                            <button type="button" onclick="setQuickPosition('เจ้าหน้าที่ไอที')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">เจ้าหน้าที่ไอที</button>
                                            <button type="button" onclick="setQuickPosition('Graphic Designer')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">Graphic</button>
                                        </div>
                                    </div>

                                    <!-- สถานที่ทำงาน -->
                                    <div id="field-company-wrapper">
                                        <label for="alumni-company" class="block text-xs font-bold text-slate-700 mb-1.5"
                                            id="label-company">
                                            สถานที่ทำงาน / บริษัท / ร้านค้า <span class="text-rose-500">*</span>
                                        </label>
                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-duotone ph-buildings text-lg text-indigo-500"></i>
                                            </div>
                                            <input type="text" id="alumni-company" name="company"
                                                oninput="updateCompletenessMeter()"
                                                placeholder="เช่น บจก. ทีดีเทคโนโลยี, มรภ.เชียงราย, สำนักงานเทศบาล, กิจการส่วนตัว"
                                                class="w-full pl-11 pr-3.5 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all shadow-2xs">
                                        </div>
                                        <span class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                                            <i class="ph-fill ph-info text-slate-400"></i> ชื่อบริษัท, หน่วยงาน,
                                            หรือชื่อกิจการของคุณ
                                        </span>
                                    </div>

                                    <!-- จังหวัดที่ทำงาน -->
                                    <div id="field-province-wrapper">
                                        <label for="alumni-province" class="block text-xs font-bold text-slate-700 mb-1.5"
                                            id="label-province">
                                            จังหวัดที่ปฏิบัติงาน
                                        </label>
                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-duotone ph-map-pin text-lg text-indigo-500"></i>
                                            </div>
                                            <input type="text" id="alumni-province" name="work_province"
                                                list="thai-provinces-list" oninput="updateCompletenessMeter()"
                                                placeholder="พิมพ์ค้นหา หรือเลือกจังหวัด..."
                                                class="w-full pl-11 pr-3.5 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all shadow-2xs">
                                        </div>
                                        <span class="text-[11px] text-slate-400 mt-1.5 flex items-center gap-1">
                                            <i class="ph-fill ph-compass text-slate-400"></i> เช่น เชียงราย, เชียงใหม่,
                                            กรุงเทพฯ หรือ Remote
                                        </span>
                                        <div class="flex items-center gap-1.5 flex-wrap mt-2">
                                            <span class="text-[10px] font-semibold text-slate-400">เลือกด่วน:</span>
                                            <button type="button" onclick="setQuickProvince('เชียงราย')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">เชียงราย</button>
                                            <button type="button" onclick="setQuickProvince('เชียงใหม่')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">เชียงใหม่</button>
                                            <button type="button" onclick="setQuickProvince('กรุงเทพมหานคร')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">กรุงเทพฯ</button>
                                            <button type="button"
                                                onclick="setQuickProvince('ทำงานออนไลน์ (Remote ทำงานที่บ้าน)')"
                                                class="px-2 py-0.5 rounded-md text-[10px] font-semibold bg-white hover:bg-orange-50 text-slate-600 hover:text-[#f15927] border border-slate-200 hover:border-orange-200 transition-all shadow-2xs cursor-pointer">Remote</button>
                                        </div>
                                        <div id="sec-map-picker-box" class="hidden"></div>
                                        <datalist id="thai-provinces-list">
                                            <option value="เชียงราย">
                                            <option value="เชียงใหม่">
                                            <option value="กรุงเทพมหานคร">
                                            <option value="พะเยา">
                                            <option value="ลำปาง">
                                            <option value="ลำพูน">
                                            <option value="แพร่">
                                            <option value="น่าน">
                                            <option value="แม่ฮ่องสอน">
                                            <option value="นนทบุรี">
                                            <option value="ปทุมธานี">
                                            <option value="สมุทรปราการ">
                                            <option value="สมุทรสาคร">
                                            <option value="นครปฐม">
                                            <option value="พระนครศรีอยุธยา">
                                            <option value="ชลบุรี">
                                            <option value="ระยอง">
                                            <option value="ฉะเชิงเทรา">
                                            <option value="ขอนแก่น">
                                            <option value="นครราชสีมา">
                                            <option value="อุดรธานี">
                                            <option value="อุบลราชธานี">
                                            <option value="มหาสารคาม">
                                            <option value="พิษณุโลก">
                                            <option value="นครสวรรค์">
                                            <option value="ภูเก็ต">
                                            <option value="สงขลา">
                                            <option value="สุราษฎร์ธานี">
                                            <option value="นครศรีธรรมราช">
                                            <option value="กาญจนบุรี">
                                            <option value="ราชบุรี">
                                            <option value="เพชรบุรี">
                                            <option value="ประจวบคีรีขันธ์">
                                            <option value="สระบุรี">
                                            <option value="ลพบุรี">
                                            <option value="สุพรรณบุรี">
                                            <option value="อ่างทอง">
                                            <option value="สิงห์บุรี">
                                            <option value="ชัยนาท">
                                            <option value="อุทัยธานี">
                                            <option value="กำแพงเพชร">
                                            <option value="ตาก">
                                            <option value="สุโขทัย">
                                            <option value="อุตรดิตถ์">
                                            <option value="เพชรบูรณ์">
                                            <option value="พิจิตร">
                                            <option value="เลย">
                                            <option value="หนองคาย">
                                            <option value="บึงกาฬ">
                                            <option value="หนองบัวลำภู">
                                            <option value="สกลนคร">
                                            <option value="นครพนม">
                                            <option value="มุกดาหาร">
                                            <option value="กาฬสินธุ์">
                                            <option value="ร้อยเอ็ด">
                                            <option value="ยโสธร">
                                            <option value="อำนาจเจริญ">
                                            <option value="ชัยภูมิ">
                                            <option value="บุรีรัมย์">
                                            <option value="สุรินทร์">
                                            <option value="ศรีสะเกษ">
                                            <option value="ปราจีนบุรี">
                                            <option value="สระแก้ว">
                                            <option value="นครนายก">
                                            <option value="จันทบุรี">
                                            <option value="ตราด">
                                            <option value="สมุทรสงคราม">
                                            <option value="ชุมพร">
                                            <option value="ระนอง">
                                            <option value="พังงา">
                                            <option value="กระบี่">
                                            <option value="ตรัง">
                                            <option value="พัทลุง">
                                            <option value="สตูล">
                                            <option value="ปัตตานี">
                                            <option value="ยะลา">
                                            <option value="นราธิวาส">
                                            <option value="ทำงานออนไลน์ (Remote ทำงานที่บ้าน)">
                                            <option value="ต่างประเทศ (Overseas)">
                                        </datalist>
                                    </div>
                                </div>
                            </div>

                            <!-- 4. รูปแบบและระยะเวลาการทำงาน (Card 4) -->
                            <div id="sec-card-work-mode"
                                class="p-4 sm:p-5 lg:p-6 rounded-2xl bg-slate-50/70 border border-slate-200/80 shadow-2xs space-y-4 transition-all hover:border-slate-300">
                                <div class="flex items-start sm:items-center gap-3">
                                    <span
                                        class="w-7 h-7 sm:w-8 sm:h-8 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs sm:text-sm shrink-0 shadow-2xs">
                                        <i class="ph-bold ph-laptop"></i>
                                    </span>
                                    <div class="min-w-0 flex-1">
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-800" id="sec-title-work-mode">
                                            4. รูปแบบและระยะเวลาการทำงาน
                                        </h4>
                                        <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5" id="sec-sub-work-mode">
                                            ข้อมูลเพิ่มเติมเกี่ยวกับวิถีการทำงานและประสบการณ์ของคุณ
                                        </p>
                                    </div>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5"
                                    id="sec-grid-work-mode">
                                    <!-- ลักษณะการเข้าทำงาน -->
                                    <div id="field-work-mode-wrapper">
                                        <label for="alumni-work-mode" class="block text-xs font-bold text-slate-700 mb-1.5"
                                            id="label-work-mode">
                                            ลักษณะการเข้าทำงาน
                                        </label>
                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-duotone ph-desktop text-lg text-emerald-500"></i>
                                            </div>
                                            <select id="alumni-work-mode" name="work_mode"
                                                onchange="updateCompletenessMeter()"
                                                class="w-full pl-11 pr-10 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all cursor-pointer appearance-none shadow-2xs">
                                                <option value="">-- เลือกลักษณะการทำงาน --</option>
                                                <option value="onsite">เข้าปฏิบัติงานที่สถานที่ทำงานปกติ (On-site)</option>
                                                <option value="hybrid">เข้าออฟฟิศสลับทำงานที่บ้าน (Hybrid)</option>
                                                <option value="remote">ทำงานจากที่บ้าน / ที่ไหนก็ได้ 100% (Remote)</option>
                                            </select>
                                            <div
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-bold ph-caret-down text-sm"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ประสบการณ์ทำงาน -->
                                    <div>
                                        <label for="alumni-experience-years"
                                            class="block text-xs font-bold text-slate-700 mb-1.5">
                                            ประสบการณ์ในสายงานนี้
                                        </label>
                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-duotone ph-chart-line-up text-lg text-emerald-500"></i>
                                            </div>
                                            <select id="alumni-experience-years" name="experience_years"
                                                onchange="updateCompletenessMeter()"
                                                class="w-full pl-11 pr-10 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all cursor-pointer appearance-none shadow-2xs">
                                                <option value="">-- เลือกระยะเวลาประสบการณ์ --</option>
                                                <option value="น้อยกว่า 1 ปี (จบใหม่)">น้อยกว่า 1 ปี (เพิ่งเริ่มต้น /
                                                    จบใหม่)</option>
                                                <option value="1 - 3 ปี">1 - 3 ปี</option>
                                                <option value="3 - 5 ปี">3 - 5 ปี</option>
                                                <option value="5 - 10 ปี">5 - 10 ปี</option>
                                                <option value="มากกว่า 10 ปี">มากกว่า 10 ปีขึ้นไป</option>
                                                <option value="กำลังศึกษาต่อ / ยังไม่มีประสบการณ์">กำลังศึกษาต่อ /
                                                    ยังไม่มีประสบการณ์ทำงาน</option>
                                            </select>
                                            <div
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-bold ph-caret-down text-sm"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ช่วงรายได้ต่อเดือน -->
                                    <div id="field-salary-wrapper">
                                        <label for="alumni-salary" class="block text-xs font-bold text-slate-700 mb-1.5">
                                            ช่วงรายได้ต่อเดือน <span
                                                class="text-[10px] font-normal text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200/80">(ไม่บังคับ
                                                • เป็นความลับ)</span>
                                        </label>
                                        <div class="relative">
                                            <div
                                                class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-duotone ph-coins text-lg text-emerald-500"></i>
                                            </div>
                                            <select id="alumni-salary" name="salary_range"
                                                onchange="updateCompletenessMeter()"
                                                class="w-full pl-11 pr-10 py-2.5 sm:py-3 bg-white border border-slate-200 hover:border-slate-300 rounded-xl text-sm font-medium text-slate-800 focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-orange-500/10 transition-all cursor-pointer appearance-none shadow-2xs">
                                                <option value="">ไม่ประสงค์ระบุ</option>
                                                <option value="ต่ำกว่า 15,000">ต่ำกว่า 15,000 บาท</option>
                                                <option value="15,000 - 25,000">15,000 - 25,000 บาท</option>
                                                <option value="25,001 - 40,000">25,001 - 40,000 บาท</option>
                                                <option value="40,001 - 60,000">40,001 - 60,000 บาท</option>
                                                <option value="60,001 - 100,000">60,001 - 100,000 บาท</option>
                                                <option value="มากกว่า 100,000">มากกว่า 100,000 บาท</option>
                                            </select>
                                            <div
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                                <i class="ph-bold ph-caret-down text-sm"></i>
                                            </div>
                                        </div>
                                        <span class="text-[10px] text-slate-500 mt-1.5 flex items-center gap-1">
                                            <i class="ph-fill ph-lock-key text-emerald-500"></i> ปลอดภัยตาม PDPA
                                            ใช้ประมวลสถิติคณะเท่านั้น
                                        </span>
                                    </div>
                                </div>
                            </div>

                            <!-- Coordinates hidden inputs (preserved for API/form compatibility without collecting personal GPS) -->
                            <input type="hidden" id="alumni-company-lat" name="company_lat" value="">
                            <input type="hidden" id="alumni-company-lng" name="company_lng" value="">

                        </div>

                        <!-- STEP 3: Skills, Portfolio & Achievements -->
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 lg:p-8 border border-slate-200/90 shadow-xs space-y-6 transition-all">
                            <!-- Section 3 Header -->
                            <div
                                class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] text-xs font-bold mb-1.5 border border-orange-200/60">
                                        <i class="ph-bold ph-cpu"></i> ส่วนที่ 3 • ทักษะความเชี่ยวชาญและผลงาน
                                    </span>
                                    <h3 class="text-base sm:text-xl font-bold text-[#333333]">ทักษะสายงาน (Skills),
                                        พอร์ตโฟลิโอ และผลงานความภาคภูมิใจ</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">ระบุทักษะ Tech Stack ที่ถนัด ลิงก์ผลงาน
                                        และรางวัล เพื่อเพิ่มโอกาสทางวิชาชีพและส่งต่อแรงบันดาลใจ</p>
                                </div>
                                <div class="flex items-center gap-2 self-start sm:self-auto shrink-0">
                                    <span id="selected-skills-count-badge"
                                        class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-orange-100 text-[#f15927] border border-orange-200/60 shadow-2xs">
                                        เลือกแล้ว 0 ทักษะ
                                    </span>
                                    <button type="button" onclick="clearAllSkills()"
                                        class="px-2.5 py-1 rounded-lg text-[11px] font-bold text-slate-500 hover:text-rose-600 hover:bg-rose-50 border border-slate-200 hover:border-rose-200 transition-all flex items-center gap-1 cursor-pointer">
                                        <i class="ph-bold ph-trash"></i>
                                        <span>ล้างค่า</span>
                                    </button>
                                </div>
                            </div>

                            <!-- Special Highlight Tip for Job Seekers (Conditional) -->
                            <div id="looking-job-skills-tip"
                                class="hidden p-4 rounded-2xl bg-amber-50/70 border border-amber-200/90 flex items-start gap-3.5 shadow-2xs">
                                <div
                                    class="w-9 h-9 rounded-xl bg-amber-100 text-amber-700 flex items-center justify-center shrink-0 mt-0.5">
                                    <i class="ph-fill ph-lightbulb-filament text-xl"></i>
                                </div>
                                <div class="text-xs text-slate-700 leading-relaxed">
                                    <h5 class="font-bold text-[#333333] mb-0.5 flex items-center gap-1.5 flex-wrap">
                                        <span>คำแนะนำพิเศษสำหรับผู้กำลังเปิดรับโอกาสงานใหม่</span>
                                        <span
                                            class="px-2 py-0.2 rounded-md bg-amber-200/60 text-amber-800 text-[10px] font-bold">สำคัญต่อการได้งาน</span>
                                    </h5>
                                    <p>
                                        การระบุ <strong>ทักษะ Tech Stack</strong> ที่ถนัด และใส่ <strong>ลิงก์ผลงาน
                                            (Portfolio / GitHub)</strong> ให้ชัดเจน
                                        จะช่วยให้คณาจารย์และรุ่นพี่ศิษย์เก่าในเครือข่ายสามารถมองเห็นความสามารถและช่วยแนะนำหรือส่งต่อโอกาสงานที่ตรงกับคุณได้อย่างรวดเร็ว!
                                    </p>
                                </div>
                            </div>

                            <!-- Smart Tech Stack Studio (Responsive 5-Tier) -->
                            <div class="space-y-4 rounded-2xl bg-slate-50/60 border border-slate-200/80 p-4 sm:p-5">
                                <!-- 1-Click Major Presets Bar -->
                                <div
                                    class="p-3 sm:p-3.5 rounded-xl bg-white border border-slate-200/70 space-y-2 shadow-2xs">
                                    <div class="flex items-center justify-between">
                                        <span
                                            class="text-[11px] font-bold text-slate-500 flex items-center gap-1.5 uppercase tracking-wide">
                                            <i class="ph-fill ph-lightning text-[#f15927]"></i> 1-Click Presets
                                            (ชุดทักษะยอดนิยมประจำสาขา):
                                        </span>
                                        <span
                                            class="text-[10px] text-slate-400 hidden sm:inline">กดเพื่อเลือกทั้งชุดได้ในคลิกเดียว</span>
                                    </div>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 sm:gap-2.5">
                                        <button type="button" onclick="applySkillPreset('dev')"
                                            class="px-3 py-2.5 sm:py-2 rounded-xl bg-slate-50 hover:bg-indigo-50/80 text-indigo-700 hover:text-indigo-800 border border-indigo-200/70 text-xs font-bold transition-all flex items-center justify-center gap-1.5 shadow-2xs hover:scale-[1.01] active:scale-95 group text-left cursor-pointer">
                                            <i
                                                class="ph-bold ph-code text-indigo-600 text-sm group-hover:scale-110 transition-transform shrink-0"></i>
                                            <span class="truncate">วิศวกรรมคอมฯ / วิทยาการคอมฯ / AI</span>
                                        </button>
                                        <button type="button" onclick="applySkillPreset('net')"
                                            class="px-3 py-2.5 sm:py-2 rounded-xl bg-slate-50 hover:bg-emerald-50/80 text-emerald-700 hover:text-emerald-800 border border-emerald-200/70 text-xs font-bold transition-all flex items-center justify-center gap-1.5 shadow-2xs hover:scale-[1.01] active:scale-95 group text-left cursor-pointer">
                                            <i
                                                class="ph-bold ph-shield-check text-emerald-600 text-sm group-hover:scale-110 transition-transform shrink-0"></i>
                                            <span class="truncate">เทคโนโลยีสารสนเทศ / เครือข่าย & คลาวด์</span>
                                        </button>
                                        <button type="button" onclick="applySkillPreset('media')"
                                            class="px-3 py-2.5 sm:py-2 rounded-xl bg-slate-50 hover:bg-amber-50/80 text-amber-800 hover:text-amber-900 border border-amber-200/70 text-xs font-bold transition-all flex items-center justify-center gap-1.5 shadow-2xs hover:scale-[1.01] active:scale-95 group text-left cursor-pointer">
                                            <i
                                                class="ph-bold ph-palette text-amber-600 text-sm group-hover:scale-110 transition-transform shrink-0"></i>
                                            <span class="truncate">สื่อดิจิทัล / สื่อศิลปะ / ธุรกิจดิจิทัล</span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Live Search & Custom Skill Input -->
                                <div class="relative">
                                    <div
                                        class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                                        <i class="ph-bold ph-magnifying-glass text-base"></i>
                                    </div>
                                    <input type="text" id="skill-live-search" oninput="filterSkillBadges(this.value)"
                                        onkeydown="handleSkillCustomKey(event)"
                                        placeholder="พิมพ์เพื่อค้นหาทักษะ... หรือพิมพ์ทักษะใหม่แล้วกด Enter เพื่อเพิ่ม"
                                        class="w-full pl-10 pr-24 py-2.5 sm:py-3 bg-white border border-slate-300 rounded-xl text-xs sm:text-sm font-medium text-[#333333] focus:outline-none focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 shadow-2xs transition-all">
                                    <button type="button" onclick="addCustomSkillFromInput()"
                                        class="absolute inset-y-1.5 right-1.5 px-3 rounded-lg bg-[#333333] hover:bg-[#f15927] text-white text-xs font-bold transition-all flex items-center gap-1 shadow-2xs cursor-pointer">
                                        <i class="ph-bold ph-plus"></i>
                                        <span>เพิ่ม</span>
                                    </button>
                                </div>

                                <!-- Selected Skills Tray (Interactive Tag Cloud) -->
                                <div
                                    class="p-3 sm:p-3.5 rounded-xl bg-white border border-slate-200/80 shadow-2xs space-y-1.5">
                                    <div class="text-[11px] font-bold text-slate-500 flex items-center justify-between">
                                        <span class="flex items-center gap-1"><i class="ph-bold ph-tag text-[#f15927]"></i>
                                            ทักษะที่เลือกแล้ว (คลิกที่กากบาทเพื่อลบ):</span>
                                    </div>
                                    <div id="selected-skills-chip-container"
                                        class="flex flex-wrap gap-1.5 min-h-[40px] p-2 sm:p-2.5 rounded-xl bg-slate-50/80 border border-slate-100">
                                        <span id="empty-skills-placeholder"
                                            class="text-xs text-slate-400 flex items-center gap-1.5 py-0.5 px-1">
                                            <i class="ph-bold ph-hand-pointing text-slate-400"></i> คลิกที่ปุ่มทักษะด้านล่าง
                                            หรือพิมพ์ทักษะด้านบนแล้วกด Enter
                                        </span>
                                    </div>
                                    <!-- Synced Hidden Input for form submission -->
                                    <input type="hidden" id="alumni-skills" name="skills" value="">
                                </div>

                                <!-- 3 Categorized Faculty Skill Groups (Bento Matrix) -->
                                <div class="space-y-2.5 pt-1">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-[#333333] flex items-center gap-1.5">
                                            <i class="ph-fill ph-squares-four text-[#f15927]"></i> ตัวเลือกทักษะแยกตาม 3
                                            กลุ่มสาขาวิชาชีพของคณะ:
                                        </span>
                                        <span class="text-[11px] text-slate-400 hidden sm:inline">คลิกที่ป้ายเพื่อเลือก /
                                            ยกเลิก</span>
                                    </div>

                                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 xl:gap-4 2xl:gap-5">
                                        <!-- กลุ่มที่ 1: วิศวกรรมคอมพิวเตอร์, วิทยาการคอมพิวเตอร์ & ปัญญาประดิษฐ์ -->
                                        <div
                                            class="p-3.5 sm:p-4 rounded-xl bg-white border border-slate-200 hover:border-indigo-300 transition-all flex flex-col justify-between space-y-3 shadow-2xs group">
                                            <div>
                                                <div
                                                    class="flex items-center justify-between pb-2 border-b border-slate-100 gap-2">
                                                    <span
                                                        class="text-xs font-bold text-indigo-700 flex items-center gap-1.5 truncate">
                                                        <i class="ph-bold ph-code text-indigo-600 text-sm shrink-0"></i>
                                                        <span class="truncate">1. วิศวกรรมคอมฯ, วิทยาการคอมฯ & AI</span>
                                                    </span>
                                                    <button type="button" onclick="toggleSkillGroup('dev')"
                                                        class="whitespace-nowrap shrink-0 text-[10px] font-bold text-indigo-600 hover:text-white bg-indigo-50 hover:bg-indigo-600 border border-indigo-200/80 px-2.5 py-0.5 rounded-lg transition-colors flex items-center gap-1 cursor-pointer"
                                                        title="เลือก/ยกเลิก ทั้งกลุ่ม">
                                                        <i class="ph-bold ph-checks"></i>
                                                        <span>ใส่ทั้งกลุ่ม</span>
                                                    </button>
                                                </div>
                                                <p class="text-[10px] text-slate-500 font-medium mt-1">
                                                    สาขาวิศวกรรมคอมพิวเตอร์, วิทยาการคอมพิวเตอร์, เทคโนโลยีปัญญาประดิษฐ์</p>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5" id="skill-pills-dev">
                                                <?php
                                                $skillsTrack1 = [
                                                    'Full-Stack Dev',
                                                    'Python / AI Dev',
                                                    'AI / Machine Learning',
                                                    'Deep Learning & GenAI',
                                                    'React / Next.js',
                                                    'PHP / Laravel',
                                                    'Node.js',
                                                    'Mobile App (Flutter)',
                                                    'Data Analytics / BI',
                                                    'Embedded Systems & Hardware',
                                                    'Database / SQL'
                                                ];
                                                foreach ($skillsTrack1 as $sk):
                                                    ?>
                                                    <button type="button" data-skill="<?= htmlspecialchars($sk, ENT_QUOTES) ?>"
                                                        data-track="dev"
                                                        onclick="toggleSkillTagInForm('<?= htmlspecialchars($sk, ENT_QUOTES) ?>')"
                                                        class="skill-pill-btn px-2.5 py-1 rounded-xl text-xs font-medium bg-slate-50 hover:bg-indigo-50 text-slate-700 hover:text-indigo-700 border border-slate-200 hover:border-indigo-300 transition-all shadow-2xs flex items-center gap-1 cursor-pointer">
                                                        <i class="ph-bold ph-plus text-[10px] text-slate-400"></i>
                                                        <span><?= htmlspecialchars($sk) ?></span>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <!-- กลุ่มที่ 2: เทคโนโลยีสารสนเทศ, เครือข่าย & Security -->
                                        <div
                                            class="p-3.5 sm:p-4 rounded-xl bg-white border border-slate-200 hover:border-emerald-300 transition-all flex flex-col justify-between space-y-3 shadow-2xs group">
                                            <div>
                                                <div
                                                    class="flex items-center justify-between pb-2 border-b border-slate-100 gap-2">
                                                    <span
                                                        class="text-xs font-bold text-emerald-700 flex items-center gap-1.5 truncate">
                                                        <i
                                                            class="ph-bold ph-shield-check text-emerald-600 text-sm shrink-0"></i>
                                                        <span class="truncate">2. เทคโนโลยีสารสนเทศ, เครือข่าย &
                                                            Security</span>
                                                    </span>
                                                    <button type="button" onclick="toggleSkillGroup('net')"
                                                        class="whitespace-nowrap shrink-0 text-[10px] font-bold text-emerald-700 hover:text-white bg-emerald-50 hover:bg-emerald-600 border border-emerald-200/80 px-2.5 py-0.5 rounded-lg transition-colors flex items-center gap-1 cursor-pointer"
                                                        title="เลือก/ยกเลิก ทั้งกลุ่ม">
                                                        <i class="ph-bold ph-checks"></i>
                                                        <span>ใส่ทั้งกลุ่ม</span>
                                                    </button>
                                                </div>
                                                <p class="text-[10px] text-slate-500 font-medium mt-1">สาขาเทคโนโลยีสารสนเทศ
                                                    (เครือข่าย, คลาวด์, ไซเบอร์ซีเคียวริตี้, ซิสแอดมิน)</p>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5" id="skill-pills-net">
                                                <?php
                                                $skillsTrack2 = [
                                                    'Network & Cisco',
                                                    'Cybersecurity & Pentest',
                                                    'Cloud (AWS/GCP/Azure)',
                                                    'Docker & DevOps',
                                                    'IT Support / SysAdmin',
                                                    'Linux Server',
                                                    'Network Security & Firewall',
                                                    'IoT & Hardware'
                                                ];
                                                foreach ($skillsTrack2 as $sk):
                                                    ?>
                                                    <button type="button" data-skill="<?= htmlspecialchars($sk, ENT_QUOTES) ?>"
                                                        data-track="net"
                                                        onclick="toggleSkillTagInForm('<?= htmlspecialchars($sk, ENT_QUOTES) ?>')"
                                                        class="skill-pill-btn px-2.5 py-1 rounded-xl text-xs font-medium bg-slate-50 hover:bg-emerald-50 text-slate-700 hover:text-emerald-700 border border-slate-200 hover:border-emerald-300 transition-all shadow-2xs flex items-center gap-1 cursor-pointer">
                                                        <i class="ph-bold ph-plus text-[10px] text-slate-400"></i>
                                                        <span><?= htmlspecialchars($sk) ?></span>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>

                                        <!-- กลุ่มที่ 3: สื่อดิจิทัล, ศิลปะการออกแบบ & ธุรกิจดิจิทัล -->
                                        <div
                                            class="p-3.5 sm:p-4 rounded-xl bg-white border border-slate-200 hover:border-amber-300 transition-all flex flex-col justify-between space-y-3 shadow-2xs group md:col-span-2 lg:col-span-1">
                                            <div>
                                                <div
                                                    class="flex items-center justify-between pb-2 border-b border-slate-100 gap-2">
                                                    <span
                                                        class="text-xs font-bold text-amber-800 flex items-center gap-1.5 truncate">
                                                        <i class="ph-bold ph-palette text-amber-600 text-sm shrink-0"></i>
                                                        <span class="truncate">3. สื่อดิจิทัล, ศิลปะการออกแบบ &
                                                            ธุรกิจ</span>
                                                    </span>
                                                    <button type="button" onclick="toggleSkillGroup('media')"
                                                        class="whitespace-nowrap shrink-0 text-[10px] font-bold text-amber-800 hover:text-white bg-amber-50 hover:bg-amber-600 border border-amber-200/80 px-2.5 py-0.5 rounded-lg transition-colors flex items-center gap-1 cursor-pointer"
                                                        title="เลือก/ยกเลิก ทั้งกลุ่ม">
                                                        <i class="ph-bold ph-checks"></i>
                                                        <span>ใส่ทั้งกลุ่ม</span>
                                                    </button>
                                                </div>
                                                <p class="text-[10px] text-slate-500 font-medium mt-1">
                                                    สาขาเทคโนโลยีสื่อดิจิทัล, สื่อศิลปะและการออกแบบ,
                                                    เทคโนโลยีดิจิทัลเพื่อธุรกิจ</p>
                                            </div>
                                            <div class="flex flex-wrap gap-1.5" id="skill-pills-media">
                                                <?php
                                                $skillsTrack3 = [
                                                    'UX/UI Design (Figma)',
                                                    'Graphic Design & Branding',
                                                    '3D Modeling & Animation',
                                                    'Video Production & Motion',
                                                    'Digital Marketing & SEO',
                                                    'Content Creator',
                                                    'E-Commerce & Digital Biz',
                                                    'Project Management'
                                                ];
                                                foreach ($skillsTrack3 as $sk):
                                                    ?>
                                                    <button type="button" data-skill="<?= htmlspecialchars($sk, ENT_QUOTES) ?>"
                                                        data-track="media"
                                                        onclick="toggleSkillTagInForm('<?= htmlspecialchars($sk, ENT_QUOTES) ?>')"
                                                        class="skill-pill-btn px-2.5 py-1 rounded-xl text-xs font-medium bg-slate-50 hover:bg-amber-50 text-slate-700 hover:text-amber-800 border border-slate-200 hover:border-amber-300 transition-all shadow-2xs flex items-center gap-1 cursor-pointer">
                                                        <i class="ph-bold ph-plus text-[10px] text-slate-400"></i>
                                                        <span><?= htmlspecialchars($sk) ?></span>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Portfolio & Achievements Grid -->
                            <div class="space-y-3 pt-2 border-t border-slate-100">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] flex items-center justify-center text-xs font-bold shrink-0">
                                        <i class="ph-bold ph-link"></i>
                                    </span>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800">พอร์ตโฟลิโอและผลงานความภาคภูมิใจ
                                    </h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 2xl:gap-5">
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center gap-1.5">
                                            <i class="ph-bold ph-globe text-[#f15927]"></i> ลิงก์ Portfolio / GitHub /
                                            Website
                                            ส่วนตัว
                                        </label>
                                        <input type="text" id="alumni-portfolio-url" name="portfolio_url"
                                            placeholder="เช่น github.com/username หรือ myportfolio.com"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                        <p class="text-[11px] text-slate-400 mt-1">ลิงก์เว็บไซต์ แสดงผลงาน โค้ด
                                            หรือผลงานการออกแบบ</p>
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center gap-1.5">
                                            <i class="ph-bold ph-trophy text-amber-500"></i> ผลงานเด่น / รางวัล /
                                            ใบรับรองวิชาชีพ (Certifications)
                                        </label>
                                        <input type="text" id="alumni-achievements" name="achievements"
                                            placeholder="เช่น รางวัลสหกิจศึกษาดีเด่น, AWS Certified, CCNA"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                        <p class="text-[11px] text-slate-400 mt-1">ระบุรางวัล ใบเซอร์
                                            หรือผลงานความสำเร็จที่คุณภาคภูมิใจ</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- STEP 4: Networking & Giving Back to Faculty -->
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 lg:p-8 border border-slate-200/90 shadow-xs space-y-6 transition-all">
                            <!-- Section 4 Header -->
                            <div
                                class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] text-xs font-bold mb-1.5 border border-orange-200/60">
                                        <i class="ph-bold ph-hand-heart"></i> ส่วนที่ 4 •
                                        เครือข่ายการมีส่วนร่วมและขับเคลื่อนคณะฯ (Giving Back & Alumni Leadership)
                                    </span>
                                    <h3 class="text-base sm:text-xl font-bold text-[#333333]">การร่วมขับเคลื่อนเครือข่าย
                                        พี่เลี้ยง Mentor วิทยากรพิเศษ และการส่งต่อโอกาส</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">ร่วมเป็นพลังสำคัญในการพัฒนาศักยภาพน้องๆ
                                        และเชื่อมสัมพันธ์เครือข่ายศิษย์เก่าเทคโนโลยีดิจิทัล</p>
                                </div>
                                <div
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-amber-50 text-amber-800 text-xs font-bold border border-amber-200/70 shrink-0 self-start sm:self-auto shadow-2xs">
                                    <i class="ph-fill ph-sparkle text-amber-500"></i>
                                    <span>Giving Back & Networking</span>
                                </div>
                            </div>

                            <!-- 4 Engagement Roles Grid -->
                            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-4 gap-3.5 xl:gap-4">
                                <!-- 1. Network Leadership / Representative Switch -->
                                <label id="card-leadership-volunteer"
                                    class="flex items-start gap-3.5 p-4 rounded-2xl border-2 border-amber-300 bg-amber-50/50 cursor-pointer hover:bg-amber-100/60 hover:border-[#f15927] transition-all duration-200">
                                    <input type="checkbox" id="alumni-is-leadership" name="is_leadership_volunteer"
                                        value="1" onchange="toggleLeadershipRoleBox()"
                                        class="mt-1 w-5 h-5 rounded text-[#f15927] focus:ring-[#f15927] shrink-0">
                                    <div>
                                        <div class="text-sm font-bold text-[#333333] flex items-center gap-1.5">
                                            <i class="ph-fill ph-crown text-amber-500 text-lg"></i>
                                            <span>ร่วมเป็นแกนนำ / ตัวแทนรุ่น</span>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                            อาสาเป็นประธานรุ่น ตัวแทน 5 สาขาวิชา หรือกรรมการชมรมศิษย์เก่า
                                        </p>
                                    </div>
                                </label>

                                <!-- 2. Mentor Switch -->
                                <label
                                    class="flex items-start gap-3.5 p-4 rounded-2xl border border-orange-200 bg-orange-50/50 cursor-pointer hover:bg-orange-50 transition-colors">
                                    <input type="checkbox" id="alumni-can-mentor" name="can_mentor" value="1"
                                        onchange="toggleMentorTopicsBox()"
                                        class="mt-1 w-5 h-5 rounded text-[#f15927] focus:ring-[#f15927] shrink-0">
                                    <div>
                                        <div class="text-sm font-bold text-[#333333] flex items-center gap-1.5">
                                            <i class="ph-fill ph-hand-heart text-[#f15927] text-lg"></i>
                                            <span>ยินดีเป็นพี่เลี้ยง (Mentor)</span>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                            พร้อมให้คำปรึกษา แนะนำแนวทางการเรียน การฝึกงาน หรือการทำงาน
                                        </p>
                                    </div>
                                </label>

                                <!-- 3. Guest Speaker Switch -->
                                <label
                                    class="flex items-start gap-3.5 p-4 rounded-2xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition-colors">
                                    <input type="checkbox" id="alumni-can-speaker" name="can_speaker" value="1"
                                        class="mt-1 w-5 h-5 rounded text-[#333333] focus:ring-[#333333] shrink-0">
                                    <div>
                                        <div class="text-sm font-bold text-[#333333] flex items-center gap-1.5">
                                            <i class="ph-fill ph-microphone-stage text-[#333333] text-lg"></i>
                                            <span>ยินดีเป็นวิทยากรพิเศษ</span>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                            ร่วมเสวนา แชร์ประสบการณ์ทำงานจริง หรือบรรยาย Workshop
                                        </p>
                                    </div>
                                </label>

                                <!-- 4. Job Vacancy Switch -->
                                <label id="field-vacancy-wrapper"
                                    class="flex items-start gap-3.5 p-4 rounded-2xl border border-amber-200 bg-amber-50/50 cursor-pointer hover:bg-amber-50 transition-colors">
                                    <input type="checkbox" id="alumni-has-vacancy" name="has_job_vacancy" value="1"
                                        onchange="toggleVacancyDetail()"
                                        class="mt-1 w-5 h-5 rounded text-amber-600 focus:ring-amber-500 shrink-0">
                                    <div>
                                        <div class="text-sm font-bold text-[#333333] flex items-center gap-1.5">
                                            <i class="ph-fill ph-megaphone text-amber-600 text-lg"></i>
                                            <span>มีตำแหน่งงานว่าง / รับฝึกงาน</span>
                                        </div>
                                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                                            องค์กรของท่านกำลังเปิดรับสมัครงาน หรือรับนักศึกษาฝึกงาน
                                        </p>
                                    </div>
                                </label>
                            </div>

                            <!-- Leadership Role Box (Conditional) -->
                            <div id="leadership-role-box"
                                class="hidden p-4 sm:p-5 rounded-2xl bg-amber-50/60 border-2 border-amber-300 space-y-3.5 transition-all">
                                <div
                                    class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-amber-200/80 pb-2.5">
                                    <div>
                                        <label class="block text-xs sm:text-sm font-bold text-[#333333]">
                                            <i class="ph-fill ph-crown text-amber-600 mr-1.5 text-base"></i>
                                            เลือกบทบาทที่ท่านประสงค์เข้าร่วมขับเคลื่อนเครือข่าย
                                        </label>
                                        <p class="text-[11px] text-slate-500 mt-0.5">
                                            ระบุบทบาทที่ท่านยินดีเข้าร่วม
                                            ข้อมูลนี้จะเชื่อมโยงกับทำเนียบผู้ขับเคลื่อนเครือข่ายของคณะฯ ครับ
                                        </p>
                                    </div>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold bg-amber-200/70 text-amber-900 self-start sm:self-center">
                                        คณะผู้ขับเคลื่อนเครือข่าย
                                    </span>
                                </div>

                                <!-- Role Options -->
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-2.5"
                                    id="leadership-role-options">
                                    <label
                                        class="p-3 rounded-xl border border-amber-200/90 bg-white cursor-pointer hover:border-[#f15927] has-[:checked]:border-[#f15927] has-[:checked]:bg-orange-50/70 has-[:checked]:shadow-xs transition-all flex items-start gap-2.5">
                                        <input type="radio" name="alumni_role_radio" value="batch_rep"
                                            onchange="setAlumniRoleValue(this.value)"
                                            class="mt-0.5 text-[#f15927] focus:ring-[#f15927]">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#333333] flex items-center gap-1">
                                                <i class="ph-fill ph-push-pin text-indigo-500"></i>
                                                <span>ประธานรุ่น / ตัวแทนสาขา</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 mt-0.5">
                                                ประสานงานเพื่อนร่วมรุ่นและสาขาวิชา</div>
                                        </div>
                                    </label>

                                    <label
                                        class="p-3 rounded-xl border border-amber-200/90 bg-white cursor-pointer hover:border-[#f15927] has-[:checked]:border-[#f15927] has-[:checked]:bg-orange-50/70 has-[:checked]:shadow-xs transition-all flex items-start gap-2.5">
                                        <input type="radio" name="alumni_role_radio" value="committee"
                                            onchange="setAlumniRoleValue(this.value)"
                                            class="mt-0.5 text-[#f15927] focus:ring-[#f15927]">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#333333] flex items-center gap-1">
                                                <i class="ph-fill ph-shield-star text-orange-500"></i>
                                                <span>กรรมการชมรมศิษย์เก่า</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 mt-0.5">ร่วมจัดกิจกรรมและขับเคลื่อนชมรม
                                            </div>
                                        </div>
                                    </label>

                                    <label
                                        class="p-3 rounded-xl border border-amber-200/90 bg-white cursor-pointer hover:border-[#f15927] has-[:checked]:border-[#f15927] has-[:checked]:bg-orange-50/70 has-[:checked]:shadow-xs transition-all flex items-start gap-2.5">
                                        <input type="radio" name="alumni_role_radio" value="advisor"
                                            onchange="setAlumniRoleValue(this.value)"
                                            class="mt-0.5 text-[#f15927] focus:ring-[#f15927]">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#333333] flex items-center gap-1">
                                                <i class="ph-fill ph-seal-check text-slate-600"></i>
                                                <span>ที่ปรึกษาเครือข่าย</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 mt-0.5">ให้คำแนะนำเชิงยุทธศาสตร์แก่คณะ
                                            </div>
                                        </div>
                                    </label>

                                    <label
                                        class="p-3 rounded-xl border border-amber-200/90 bg-white cursor-pointer hover:border-[#f15927] has-[:checked]:border-[#f15927] has-[:checked]:bg-orange-50/70 has-[:checked]:shadow-xs transition-all flex items-start gap-2.5">
                                        <input type="radio" name="alumni_role_radio" value="volunteer"
                                            onchange="setAlumniRoleValue(this.value)"
                                            class="mt-0.5 text-[#f15927] focus:ring-[#f15927]">
                                        <div class="min-w-0">
                                            <div class="text-xs font-bold text-[#333333] flex items-center gap-1">
                                                <i class="ph-fill ph-hand-heart text-[#f15927]"></i>
                                                <span>อาสาสมัครกิจกรรม</span>
                                            </div>
                                            <div class="text-[10px] text-slate-500 mt-0.5">ร่วมสนับสนุนกิจกรรมเฉพาะกิจ</div>
                                        </div>
                                    </label>
                                </div>

                                <!-- Hidden input storing actual alumni_role -->
                                <input type="hidden" id="alumni-role-input" name="alumni_role" value="">
                            </div>

                            <!-- Mentor Topics Box (Conditional) -->
                            <div id="mentor-topics-box"
                                class="hidden p-4 rounded-2xl bg-orange-50/40 border border-orange-200/80">
                                <label class="block text-xs font-bold text-[#333333] mb-2">
                                    <i class="ph-fill ph-sparkle text-[#f15927] mr-1"></i>
                                    หัวข้อที่คุณยินดีให้คำปรึกษาแก่น้องๆ (เลือกได้หลายข้อ)
                                </label>
                                <div class="flex flex-wrap gap-2" id="mentor-topics-checkboxes">
                                    <?php
                                    $mentorTopicsList = [
                                        'แนะแนวสายงานและการเตรียมตัว',
                                        'รีวิวเรซูเม่ & พอร์ตโฟลิโอ',
                                        'เทคนิคการสอบสัมภาษณ์งาน',
                                        'แนะนำสถานที่ฝึกงาน/สหกิจศึกษา',
                                        'แนะแนวการศึกษาต่อ/ทำธุรกิจ'
                                    ];
                                    foreach ($mentorTopicsList as $mt):
                                        ?>
                                        <label
                                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-[#333333] cursor-pointer hover:bg-orange-50 has-[:checked]:bg-[#f15927] has-[:checked]:text-white has-[:checked]:border-[#f15927] transition-all">
                                            <input type="checkbox" name="mentor_topics[]"
                                                value="<?= htmlspecialchars($mt, ENT_QUOTES) ?>" class="sr-only">
                                            <span><?= htmlspecialchars($mt) ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <!-- Vacancy Detail Box (Conditional) -->
                            <div id="vacancy-detail-box"
                                class="hidden p-4 rounded-2xl bg-amber-50/40 border border-amber-200/80">
                                <label class="block text-xs font-bold text-[#333333] mb-1.5">รายละเอียดตำแหน่งงานว่าง /
                                    การรับนักศึกษาฝึกงานสหกิจศึกษา</label>
                                <textarea id="alumni-vacancy-detail" name="job_vacancy_detail" rows="2"
                                    placeholder="ระบุตำแหน่งที่เปิดรับ เช่น รับสมัคร Junior Programmer 2 อัตรา หรือ รับนักศึกษาฝึกงานสาย Web/Media ติดต่อส่ง Resume ได้ที่..."
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:border-[#f15927]"></textarea>
                            </div>

                            <!-- Inspiration Quote -->
                            <div
                                class="p-4 sm:p-5 rounded-2xl bg-orange-50/50 border border-orange-200/70 space-y-2">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="w-7 h-7 rounded-xl bg-orange-100 text-[#f15927] flex items-center justify-center text-sm font-bold shrink-0">
                                        <i class="ph-duotone ph-quotes"></i>
                                    </span>
                                    <div>
                                        <label for="alumni-quote"
                                            class="block text-xs sm:text-sm font-bold text-[#333333]">คำคม /
                                            ข้อความฝากถึงน้องๆ คณะเทคโนโลยีดิจิทัล</label>
                                        <p class="text-[11px] text-slate-400">ร่วมส่งต่อแรงบันดาลใจ ข้อคิด
                                            หรือคำแนะนำการเรียนและการทำงานแก่น้องๆ รุ่นปัจจุบัน</p>
                                    </div>
                                </div>
                                <textarea id="alumni-quote" name="alumni_quote" rows="2"
                                    placeholder="เช่น ตั้งใจเก็บเกี่ยวประสบการณ์ตอนทำโปรเจกต์และฝึกงานให้เต็มที่ พื้นฐานที่ดีจะพาเราไปได้ไกลมากครับ..."
                                    class="w-full px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl text-sm text-[#333333] focus:outline-none focus:border-[#f15927] leading-relaxed transition-all"></textarea>
                            </div>
                        </div>

                        <!-- STEP 5: Contact & Social Channels -->
                        <div
                            class="bg-white rounded-2xl sm:rounded-3xl p-5 sm:p-7 lg:p-8 border border-slate-200/90 shadow-xs space-y-6 transition-all">
                            <!-- Section 5 Header -->
                            <div
                                class="border-b border-slate-100 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                <div>
                                    <span
                                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-orange-50 text-[#f15927] text-xs font-bold mb-1.5 border border-orange-200/60">
                                        <i class="ph-bold ph-chat-circle-dots"></i> ส่วนที่ 5 •
                                        ช่องทางการติดต่อและโซเชียลมีเดีย
                                    </span>
                                    <h3 class="text-base sm:text-xl font-bold text-[#333333]">
                                        ช่องทางติดต่อสำหรับเครือข่ายศิษย์เก่า & ความยินยอม PDPA</h3>
                                    <p class="text-xs text-slate-500 mt-0.5">กำหนดช่องทางติดต่อ
                                        และตั้งค่าสิทธิการเผยแพร่ข้อมูลตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล</p>
                                </div>
                                <div
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-emerald-50 text-emerald-800 text-xs font-bold border border-emerald-200/70 shrink-0 self-start sm:self-auto shadow-2xs">
                                    <i class="ph-bold ph-shield-check text-emerald-600"></i>
                                    <span>PDPA Compliant</span>
                                </div>
                            </div>

                            <!-- Privacy notice badge -->
                            <div
                                class="p-4 rounded-2xl bg-amber-50/70 border border-amber-200/80 flex items-start gap-3 shadow-2xs">
                                <i class="ph-fill ph-shield-check text-amber-600 text-lg mt-0.5 shrink-0"></i>
                                <div class="text-xs text-amber-900 leading-relaxed">
                                    <span class="font-bold">นโยบายคุ้มครองความเป็นส่วนตัว (PDPA):</span> ระบบจะแสดงเฉพาะ
                                    <strong class="text-[#f15927] font-bold">อีเมลติดต่อ (E-mail)</strong>
                                    บนทำเนียบศิษย์เก่าสาธารณะเท่านั้น ส่วนเบอร์โทรศัพท์, LINE ID, Facebook
                                    และช่องทางส่วนตัวอื่นๆ จะถูกจัดเก็บเป็นความลับเพื่อการประสานงานภายในของคณะเท่านั้น
                                    โดยไม่มีการเผยแพร่สู่สาธารณะ
                                </div>
                            </div>

                            <!-- Contact & Social Channels Grid -->
                            <div class="space-y-3 pt-2">
                                <div class="flex items-center gap-2">
                                    <span
                                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] flex items-center justify-center text-xs font-bold shrink-0">
                                        <i class="ph-bold ph-address-book"></i>
                                    </span>
                                    <h4 class="text-xs sm:text-sm font-bold text-slate-800">ช่องทางการติดต่อ (Contact
                                        Channels)</h4>
                                </div>
                                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center justify-between">
                                            <span class="flex items-center gap-1"><i
                                                    class="ph-bold ph-envelope-simple text-[#f15927]"></i>
                                                อีเมลติดต่อ</span>
                                            <span
                                                class="text-[10px] text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded font-semibold border border-emerald-200">แสดงในทำเนียบ</span>
                                        </label>
                                        <input type="email" id="alumni-email" name="contact_email"
                                            placeholder="example@email.com"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center justify-between">
                                            <span class="flex items-center gap-1"><i
                                                    class="ph-bold ph-phone text-emerald-600"></i> เบอร์โทรศัพท์</span>
                                            <span
                                                class="text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded font-normal">ความลับเฉพาะคณะ</span>
                                        </label>
                                        <input type="text" id="alumni-phone" name="contact_phone" placeholder="08X-XXX-XXXX"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center justify-between">
                                            <span class="flex items-center gap-1"><i
                                                    class="ph-bold ph-chat-circle-dots text-green-600"></i> LINE ID</span>
                                            <span
                                                class="text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded font-normal">ความลับเฉพาะคณะ</span>
                                        </label>
                                        <input type="text" id="alumni-line" name="social_line"
                                            placeholder="ระบุ LINE ID สำหรับติดต่อ"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center justify-between">
                                            <span class="flex items-center gap-1"><i
                                                    class="ph-bold ph-facebook-logo text-blue-600"></i> Facebook</span>
                                            <span
                                                class="text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded font-normal">ความลับเฉพาะคณะ</span>
                                        </label>
                                        <input type="text" id="alumni-facebook" name="social_facebook"
                                            placeholder="เช่น facebook.com/yourprofile"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                    <div class="sm:col-span-2">
                                        <label
                                            class="block text-xs font-bold text-[#333333] mb-1.5 flex items-center justify-between">
                                            <span class="flex items-center gap-1"><i
                                                    class="ph-bold ph-linkedin-logo text-[#333333]"></i> LinkedIn URL
                                                (เครือข่ายวิชาชีพ)</span>
                                            <span
                                                class="text-[10px] text-slate-500 bg-slate-100 px-1.5 py-0.5 rounded font-normal">ความลับเฉพาะคณะ</span>
                                        </label>
                                        <input type="text" id="alumni-linkedin" name="social_linkedin"
                                            placeholder="เช่น linkedin.com/in/yourname"
                                            class="w-full px-3.5 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-sm focus:bg-white focus:outline-none focus:border-[#f15927] transition-all">
                                    </div>
                                </div>
                            </div>

                            <!-- Privacy & PDPA Consent -->
                            <div class="pt-4 border-t border-slate-100 space-y-3">
                                <label class="inline-flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox" id="alumni-pdpa-consent" name="pdpa_consent" value="1" checked
                                        required
                                        class="mt-0.5 sm:mt-1 w-4 h-4 rounded text-[#f15927] focus:ring-[#f15927] shrink-0">
                                    <span class="text-xs sm:text-sm font-medium text-slate-700 leading-relaxed">
                                        <strong class="text-slate-900">ยินยอมตามข้อตกลง PDPA:</strong>
                                        ข้าพเจ้ายินยอมให้คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                                        เก็บรวบรวมและประมวลผลข้อมูลส่วนบุคคลข้างต้น
                                        เพื่อประโยชน์ในการสร้างเครือข่ายศิษย์เก่า การประชาสัมพันธ์
                                        และการประสานงานทางวิชาชีพตาม <a href="javascript:void(0)"
                                            onclick="openPdpaNoticeModal()"
                                            class="text-[#f15927] hover:underline font-bold">นโยบายคุ้มครองข้อมูลส่วนบุคคล
                                            (PDPA Notice)</a> <span class="text-rose-500">*</span>
                                    </span>
                                </label>

                                <label class="inline-flex items-start gap-2.5 cursor-pointer">
                                    <input type="checkbox" id="alumni-is-public" name="is_public" value="1" checked
                                        class="mt-0.5 sm:mt-1 w-4 h-4 rounded text-[#f15927] focus:ring-[#f15927] shrink-0">
                                    <span class="text-xs sm:text-sm font-medium text-slate-700 leading-relaxed">
                                        อนุญาตให้แสดงโปรไฟล์ในทำเนียบศิษย์เก่าสาธารณะของคณะเทคโนโลยีดิจิทัล (แสดงเฉพาะอีเมล
                                        ส่วนเบอร์โทรและ LINE จะถูกปกปิดเสมอ)
                                    </span>
                                </label>
                            </div>

                            <!-- Action Submit Buttons (Responsive Mobile Full-Width / Desktop Inline) -->
                            <div
                                class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-4">
                                <div class="text-xs text-slate-500 flex items-center gap-1.5">
                                    <i class="ph-fill ph-shield-check text-emerald-600"></i>
                                    <span>ข้อมูลของท่านได้รับการคุ้มครองความปลอดภัยตามมาตรฐาน PDPA</span>
                                </div>

                                <div class="flex items-center gap-3 w-full sm:w-auto shrink-0">
                                    <button type="button" onclick="switchAlumniMode('directory')"
                                        class="flex-1 sm:flex-initial justify-center px-5 py-3 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#333333] font-bold text-sm transition-colors flex items-center cursor-pointer">
                                        ยกเลิก
                                    </button>
                                    <button type="submit" id="btn-save-alumni"
                                        class="flex-2 sm:flex-initial justify-center px-7 py-3 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-sm shadow-lg shadow-[#f15927]/30 transition-all flex items-center gap-2 cursor-pointer">
                                        <i class="ph-bold ph-floppy-disk text-lg"></i>
                                        <span>บันทึกข้อมูลศิษย์เก่า</span>
                                    </button>
                                </div>
                            </div>

                            <!-- PDPA Rights Management Section (Visible when editing existing profile) -->
                            <div id="alumni-pdpa-rights-section" class="hidden mt-6 pt-5 border-t border-slate-200">
                                <div
                                    class="rounded-2xl bg-slate-50 border border-slate-200 p-4 sm:p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                                    <div>
                                        <h4 class="text-xs sm:text-sm font-bold text-slate-800 flex items-center gap-1.5">
                                            <i class="ph-bold ph-shield-check text-[#f15927]"></i>
                                            สิทธิเจ้าของข้อมูลส่วนบุคคล (PDPA Rights)
                                        </h4>
                                        <p class="text-xs text-slate-500 mt-1">
                                            ท่านสามารถจัดการสถานะการเผยแพร่โปรไฟล์
                                            หรือขอถอนความยินยอมและลบข้อมูลของท่านได้ตลอดเวลา
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        <button type="button" id="btn-toggle-publish" onclick="toggleProfilePublishStatus()"
                                            class="px-3.5 py-2 rounded-xl border border-slate-300 hover:border-slate-400 bg-white text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer">
                                            <i class="ph-bold ph-eye-slash text-slate-500"></i>
                                            <span id="btn-toggle-publish-label">ระงับการเผยแพร่ในทำเนียบ
                                                (ซ่อนโปรไฟล์)</span>
                                        </button>
                                        <button type="button" onclick="confirmDeleteSelfProfile()"
                                            class="px-3.5 py-2 rounded-xl border border-rose-200 hover:border-rose-300 bg-rose-50 text-rose-700 hover:bg-rose-100 text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer">
                                            <i class="ph-bold ph-trash"></i>
                                            <span>ขอถอนความยินยอมและลบโปรไฟล์</span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        <?php endif; ?>

    </div>
</div>

<!-- =========================================================================
         ALUMNI DETAIL MODAL (ดูโปรไฟล์ศิษย์เก่าฉบับเต็ม - Responsive 5-Tier)
         ========================================================================= -->
<div id="alumni-detail-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-2.5 sm:p-4 bg-slate-900/65 backdrop-blur-sm">
    <div
        class="bg-white rounded-2xl sm:rounded-3xl max-w-2xl lg:max-w-3xl 2xl:max-w-4xl w-full overflow-hidden shadow-2xl border border-slate-100 animate-[fadeIn_0.2s_ease-out] max-h-[92vh] flex flex-col">
        <div id="alumni-modal-body" class="overflow-y-auto custom-scrollbar flex-1"></div>
    </div>
</div>

<!-- =========================================================================
         MENTORSHIP REQUEST MODAL (ขอคำปรึกษาจากรุ่นพี่ศิษย์เก่า)
         ========================================================================= -->
<div id="modal-mentorship-request"
    class="fixed inset-0 z-50 hidden items-center justify-center p-2.5 sm:p-4 bg-slate-900/70 backdrop-blur-sm">
    <div
        class="bg-white dark:bg-slate-800 rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-200 dark:border-slate-700 max-h-[92vh] flex flex-col animate-[fadeIn_0.2s_ease-out]">
        <!-- Header (Solid Brand Orange UX) -->
        <div class="p-5 sm:p-6 bg-[#f15927] text-white flex items-center justify-between shrink-0 shadow-sm relative">
            <div class="flex items-center gap-3 relative z-10">
                <div
                    class="w-10 h-10 rounded-2xl bg-white/20 border border-white/30 backdrop-blur-sm flex items-center justify-center text-white text-xl shrink-0">
                    <i class="ph-bold ph-hand-heart"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold">ขอคำปรึกษาจากรุ่นพี่ (Mentorship)</h3>
                    <p class="text-xs text-orange-100">แนะแนวอาชีพ, สัมภาษณ์งาน, หรือขอคำแนะนำเชิงลึก</p>
                </div>
            </div>
            <button type="button" onclick="closeMentorshipRequestModal()"
                class="w-8 h-8 rounded-full bg-black/15 hover:bg-black/30 flex items-center justify-center text-white transition-all relative z-10">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Body -->
        <form id="form-mentorship-request" onsubmit="submitMentorshipRequest(event)"
            class="p-5 sm:p-6 overflow-y-auto space-y-4 text-xs sm:text-sm flex-1">
            <input type="hidden" id="mentor-req-alumni-id" value="">

            <!-- Mentor Info Header Summary -->
            <div
                class="p-3.5 rounded-2xl bg-orange-50/80 dark:bg-orange-950/30 border border-orange-200/80 dark:border-orange-900/60 flex items-center gap-3">
                <div id="mentor-req-avatar"
                    class="w-12 h-12 rounded-xl bg-orange-500 text-white flex items-center justify-center font-bold text-lg shrink-0 overflow-hidden shadow-sm">
                </div>
                <div class="min-w-0 flex-1">
                    <div class="text-[11px] text-orange-600 dark:text-orange-400 font-bold">ที่ปรึกษาที่ต้องการติดต่อ:
                    </div>
                    <div id="mentor-req-name" class="font-bold text-slate-800 dark:text-white text-sm truncate"></div>
                    <div id="mentor-req-sub" class="text-xs text-slate-500 dark:text-slate-400 truncate"></div>
                </div>
            </div>

            <!-- Sender Name -->
            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">ชื่อ-นามสกุลของคุณ <span
                        class="text-rose-500">*</span></label>
                <input type="text" id="mentor-req-sender-name" required placeholder="เช่น นายสมชาย ใจดี"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
            </div>

            <!-- Sender Role & Student ID -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">สถานะของคุณ</label>
                    <select id="mentor-req-sender-role"
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
                        <option value="student">นักศึกษาปัจจุบัน</option>
                        <option value="alumni">ศิษย์เก่า</option>
                        <option value="external">บุคคลทั่วไป</option>
                    </select>
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">รหัสนักศึกษา (ถ้ามี)</label>
                    <input type="text" id="mentor-req-sender-sid" placeholder="เช่น 661413..."
                        class="w-full px-3 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
                </div>
            </div>

            <!-- Sender Major -->
            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">สาขาวิชา</label>
                <input type="text" id="mentor-req-sender-major"
                    placeholder="เช่น วิทยาการคอมพิวเตอร์ หรือ เทคโนโลยีสารสนเทศ"
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
            </div>

            <!-- Email & Phone / Line -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">อีเมลติดต่อกลับ <span
                            class="text-rose-500">*</span></label>
                    <input type="email" id="mentor-req-sender-email" required placeholder="your.name@example.com"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
                </div>
                <div>
                    <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">เบอร์โทรศัพท์ / LINE
                        ID</label>
                    <input type="text" id="mentor-req-sender-phone" placeholder="08x-xxx-xxxx หรือ LINE ID"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
                </div>
            </div>

            <!-- Topic -->
            <div>
                <label class="block font-bold text-slate-700 dark:text-slate-300 mb-1">หัวข้อที่ต้องการขอคำปรึกษา <span
                        class="text-rose-500">*</span></label>
                <select id="mentor-req-topic" required
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm">
                    <option value="">-- กรุณาเลือกหัวข้อที่ต้องการขอคำแนะนำ --</option>
                    <option value="แนวทางอาชีพ & เทรนด์สายงาน">แนวทางอาชีพ & เทรนด์สายงาน (Career Path Guidance)
                    </option>
                    <option value="ตรวจและแนะนำ Resume / Portfolio">ตรวจและแนะนำ Resume / Portfolio Review</option>
                    <option value="เตรียมตัวสอบสัมภาษณ์ & การทำงาน">เตรียมตัวสอบสัมภาษณ์งาน / Mock Interview</option>
                    <option value="คำปรึกษาการทำโครงงาน / โปรเจกต์จบ">คำปรึกษาการทำโครงงาน / Final Project</option>
                    <option value="คำแนะนำการฝึกงานสหกิจศึกษา">คำแนะนำการเลือกที่ฝึกงาน / สหกิจศึกษา</option>
                    <option value="อื่นๆ">อื่นๆ (ระบุในข้อความด้านล่าง)</option>
                </select>
            </div>

            <!-- Message -->
            <div>
                <label
                    class="block font-bold text-slate-700 dark:text-slate-300 mb-1">ข้อความหรือคำถามที่ต้องการถามรุ่นพี่
                    <span class="text-rose-500">*</span></label>
                <textarea id="mentor-req-message" rows="4" required
                    placeholder="อธิบายประเด็นหรือคำถามที่คุณต้องการปรึกษา เพื่อให้รุ่นพี่สามารถเตรียมข้อมูลและติดต่อกลับได้อย่างตรงจุด..."
                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900 text-slate-800 dark:text-white focus:bg-white focus:border-orange-500 focus:outline-none transition-all text-xs sm:text-sm leading-relaxed"></textarea>
            </div>

            <div
                class="p-3 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 flex items-start gap-2">
                <i class="ph-fill ph-shield-check text-emerald-500 text-base shrink-0 mt-0.5"></i>
                <span>คำขอจะถูกส่งต่อไปยังพี่ศิษย์เก่า พร้อมแจ้งเตือนทีมผู้ดูแลระบบ
                    เพื่อประสานการให้คำปรึกษาอย่างปลอดภัยและเป็นไปตามระเบียบ PDPA</span>
            </div>

            <!-- Actions -->
            <div class="pt-3 border-t border-slate-100 dark:border-slate-700 flex items-center justify-end gap-2.5">
                <button type="button" onclick="closeMentorshipRequestModal()"
                    class="px-4 py-2.5 rounded-xl border border-slate-200 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs font-semibold hover:bg-slate-50">
                    ยกเลิก
                </button>
                <button type="submit" id="btn-submit-mentorship-req"
                    class="px-6 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-md shadow-[#f15927]/25 flex items-center gap-1.5 transition-all">
                    <i class="ph-bold ph-paper-plane-tilt"></i>
                    <span>ส่งคำขอคำปรึกษา</span>
                </button>
            </div>
        </form>
    </div>
</div>


<!-- =========================================================================
         IDENTITY VERIFICATION MODAL (ยืนยันตัวตนด้วย ThaID หรือ Email OTP เพื่อแก้ไขข้อมูล)
         ========================================================================= -->
<div id="alumni-otp-modal"
    class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/70 backdrop-blur-sm">
    <div
        class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-100 animate-[fadeIn_0.2s_ease-out]">
        <!-- Header (Solid Dark UX) -->
        <div class="p-6 bg-[#222222] text-white relative border-b border-white/10">
            <button type="button" onclick="closeAlumniOtpModal()"
                class="absolute right-4 top-4 w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 flex items-center justify-center text-white transition-colors cursor-pointer">
                <i class="ph-bold ph-x"></i>
            </button>
            <div class="flex items-center gap-3 mb-2">
                <div
                    class="w-12 h-12 rounded-2xl bg-[#f15927] text-white flex items-center justify-center text-2xl shadow-md shadow-[#f15927]/30 shrink-0">
                    <i class="ph-bold ph-shield-check"></i>
                </div>
                <div>
                    <h3 class="text-lg font-bold text-white flex items-center gap-2">
                        <span>ยืนยันตัวตนเพื่อแก้ไขข้อมูล</span>
                    </h3>
                    <p class="text-xs text-slate-300">คุ้มครองข้อมูลส่วนบุคคล (PDPA) สำหรับศิษย์เก่าที่ลงทะเบียนแล้ว</p>
                </div>
            </div>

            <!-- Alumni Notice -->
            <div class="mt-3 pt-3 border-t border-white/10 flex items-center justify-between flex-wrap gap-2 text-xs">
                <div class="flex items-center gap-1.5 text-slate-200">
                    <i class="ph-fill ph-user text-[#f15927]"></i>
                    <span>ศิษย์เก่า: <strong id="otp-modal-student-name" class="text-white font-bold">-</strong></span>
                    <span class="text-slate-400 font-mono">(รหัส: <span id="otp-modal-student-id">-</span>)</span>
                </div>
            </div>
        </div>

        <!-- Email OTP Verification Pane -->
        <div id="tab-pane-otp" class="p-6 space-y-4">
            <!-- Info notice -->
            <div
                class="p-3.5 rounded-2xl bg-orange-50/70 border border-orange-200/80 text-xs text-slate-700 leading-relaxed">
                <p class="text-slate-600">
                    ระบบจะส่งรหัสความปลอดภัย OTP 6 หลัก ไปยังอีเมลที่เคยลงทะเบียนไว้:
                    <span id="otp-modal-masked-email"
                        class="font-black text-[#333333] font-mono block mt-1.5 text-sm bg-white p-2.5 rounded-xl border border-orange-200 text-center">-</span>
                </p>
            </div>

            <!-- State 1: Request OTP -->
            <div id="otp-request-step" class="space-y-3">
                <button type="button" id="btn-send-otp" onclick="handleSendAlumniOtp()"
                    class="w-full py-3.5 px-4 rounded-2xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-sm shadow-lg shadow-[#f15927]/25 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <i class="ph-bold ph-paper-plane-tilt text-lg"></i>
                    <span>ส่งรหัส OTP ไปยังอีเมล</span>
                </button>
                <p class="text-[11px] text-slate-400 text-center leading-relaxed">
                    รหัส OTP มีอายุ 10 นาที และใช้ได้เพียงครั้งเดียวเท่านั้น
                </p>
            </div>

            <!-- State 2: Enter OTP -->
            <div id="otp-verify-step" class="hidden space-y-4">
                <div>
                    <label class="block text-xs font-bold text-[#333333] mb-2 text-center">
                        กรอกรหัสความปลอดภัย OTP 6 หลักที่ได้รับในอีเมล
                    </label>
                    <div class="relative">
                        <input type="text" id="otp-code-input" maxlength="6" inputmode="numeric"
                            placeholder="• • • • • •" autocomplete="one-time-code"
                            class="w-full py-3.5 px-4 text-center text-2xl font-black tracking-[0.4em] font-mono text-[#333333] bg-slate-50 border-2 border-slate-200 rounded-2xl focus:bg-white focus:outline-none focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/15 transition-all">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs text-slate-500 pt-1">
                    <span id="otp-timer-display" class="font-medium flex items-center gap-1 text-slate-400">
                        <i class="ph-bold ph-clock"></i> หมดอายุใน <span id="otp-countdown"
                            class="font-bold text-[#f15927]">10:00</span>
                    </span>
                    <button type="button" id="btn-resend-otp" disabled onclick="handleSendAlumniOtp()"
                        class="font-bold text-slate-400 disabled:opacity-50 hover:text-[#f15927] transition-colors cursor-pointer">
                        ขอรหัสใหม่ (<span id="resend-countdown">60</span>s)
                    </button>
                </div>

                <button type="button" id="btn-verify-otp" onclick="handleVerifyAlumniOtp()"
                    class="w-full py-3.5 px-4 rounded-2xl bg-[#333333] hover:bg-[#222222] text-white font-bold text-sm shadow-lg shadow-slate-900/20 transition-all flex items-center justify-center gap-2 cursor-pointer">
                    <i class="ph-bold ph-check-circle text-[#f15927] text-lg"></i>
                    <span>ยืนยันรหัส OTP และเปิดโหมดแก้ไข</span>
                </button>
            </div>
        </div>

        <!-- Footer Cancel -->
        <div class="p-4 bg-slate-50 text-center border-t border-slate-100">
            <button type="button" onclick="closeAlumniOtpModal()"
                class="text-xs text-slate-400 hover:text-slate-600 font-semibold py-1 cursor-pointer">
                ยกเลิกการแก้ไข / ปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>

<!-- =========================================================================
         ALUMNI USER MANUAL MODAL (คู่มือการใช้งานระบบทำเนียบและเครือข่ายศิษย์เก่า)
         ========================================================================= -->
<div id="modal-alumni-manual"
    class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/75 backdrop-blur-sm animate-[fadeIn_0.2s_ease-out]">
    <div
        class="bg-white rounded-3xl max-w-2xl w-full max-h-[92vh] shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
        <!-- Header -->
        <div
            class="p-5 sm:p-6 bg-[#222222] text-white flex items-center justify-between shrink-0 border-b border-white/10">
            <div class="flex items-center gap-3.5">
                <div
                    class="w-11 h-11 rounded-2xl bg-amber-500/20 text-amber-400 border border-amber-500/30 flex items-center justify-center text-2xl shrink-0">
                    <i class="ph-bold ph-book-open"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                        <span>คู่มือการใช้งานระบบทำเนียบศิษย์เก่า</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#f15927]/20 text-orange-300 border border-[#f15927]/30">DIGIT
                            ALUMNI</span>
                    </h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeAlumniManualModal()"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Scrollable Content -->
        <div
            class="p-5 sm:p-6 overflow-y-auto space-y-4 text-xs sm:text-sm text-slate-600 leading-relaxed custom-scrollbar">
            <!-- 1. ค้นหาทำเนียบศิษย์เก่า -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-[#f15927] text-white flex items-center justify-center text-xs font-bold">1</span>
                    <span>ค้นหาและสืบค้นข้อมูลทำเนียบศิษย์เก่า (Directory Search)</span>
                </div>
                <p class="text-slate-600 text-xs">
                    ค้นหาตามชื่อ-นามสกุล, ชื่อเล่น, รหัสนักศึกษา, สาขาวิชา, ปีที่สำเร็จการศึกษา, บริษัท, ตำแหน่งงาน,
                    ทักษะความเชี่ยวชาญ (Tech Stack) และจังหวัดที่ทำงาน พร้อมเลือกรูปแบบการแสดงผลแบบตารางรายชื่อ (Compact
                    List) หรือการ์ดโปรไฟล์ (Grid Cards)
                </p>
            </div>

            <!-- 2. คณะผู้ขับเคลื่อนเครือข่าย -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-amber-500 text-white flex items-center justify-center text-xs font-bold">2</span>
                    <span>คณะผู้ขับเคลื่อนเครือข่ายศิษย์เก่า (Alumni Leadership)</span>
                </div>
                <p class="text-slate-600 text-xs">
                    ชมรมศิษย์เก่ามีโครงสร้างคณะกรรมการและตัวแทนรุ่น/สาขา เพื่อประสานความร่วมมือ กิจกรรมสัมพันธ์
                    และขับเคลื่อนเครือข่ายอย่างเข้มแข็ง
                    ศิษย์เก่าทุกท่านสามารถสมัครเข้าร่วมเป็นคณะทำงานได้ในขั้นตอนขึ้นทะเบียน
                </p>
            </div>

            <!-- 3. บอร์ดตำแหน่งงาน & ฝึกงาน -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-blue-500 text-white flex items-center justify-center text-xs font-bold">3</span>
                    <span>บอร์ดรับสมัครงาน & ฝึกงาน (Jobs & Internships Hub)</span>
                </div>
                <p class="text-slate-600 text-xs">
                    ศูนย์รวมประกาศรับสมัครงานและฝึกงานจากองค์กรพันธมิตรและบริษัทของรุ่นพี่ศิษย์เก่า
                    รวมถึงเชื่อมโยงช่องทางบริการจัดหางานภาครัฐ (e-Service กรมการจัดหางาน กระทรวงแรงงาน)
                    สามารถคลิกเข้าชมและส่งใบสมัครได้โดยตรง
                </p>
            </div>

            <!-- 4. สถิติภาพรวมเครือข่าย & แผนที่ -->
            <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80">
                <div class="font-bold text-slate-900 text-sm mb-1.5 flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-emerald-500 text-white flex items-center justify-center text-xs font-bold">4</span>
                    <span>สถิติภาพรวมเครือข่ายและสายงาน (Network Insights & Map)</span>
                </div>
                <p class="text-slate-600 text-xs">
                    แสดงอัตราการมีงานทำ สัดส่วนสายอาชีพดิจิทัล การกระจายตัวตาม 12 จังหวัดยอดนิยม ทักษะยอดนิยม
                    และแผนที่พิกัดสถานประกอบการ
                </p>
            </div>

            <!-- 5. การขึ้นทะเบียนและแก้ไขข้อมูล -->
            <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200">
                <div class="font-bold text-[#f15927] text-sm mb-1.5 flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-[#f15927] text-white flex items-center justify-center text-xs font-bold">5</span>
                    <span>การขึ้นทะเบียนและแก้ไขข้อมูลส่วนตัว (5 ขั้นตอน PDPA 100%)</span>
                </div>
                <p class="text-slate-700 text-xs">
                    ศิษย์เก่าสามารถยืนยันตัวตนด้วยรหัสนักศึกษาและรหัสผ่าน หรือรหัส <strong>Email OTP</strong>
                    เพื่อความปลอดภัยสูงสุดตามมาตรฐาน PDPA จากนั้นกรอกข้อมูลการศึกษา การทำงาน ทักษะความเชี่ยวชาญ
                    และความพร้อมในการเป็นพี่เลี้ยงแนะแนว (Mentor) หรือวิทยากรพิเศษ (Speaker)
                </p>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-4 sm:p-5 bg-slate-50 border-t border-slate-100 flex items-center justify-between gap-3">
            <a href="manual.php#alumni" target="_blank" rel="noopener noreferrer"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-800 text-xs font-bold transition-all">
                <i class="ph-bold ph-book-open-text"></i>
                <span>อ่านคู่มือฉบับเต็ม</span>
                <i class="ph-bold ph-arrow-up-right text-[10px]"></i>
            </a>
            <button type="button" onclick="closeAlumniManualModal()"
                class="px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-md shadow-[#f15927]/20 transition-all cursor-pointer">
                เข้าใจแล้ว / ปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>

<!-- =========================================================================
     PDPA PRIVACY NOTICE & DATA SUBJECT RIGHTS MODAL
     (ประกาศความเป็นส่วนตัวและการคุ้มครองข้อมูลส่วนบุคคล พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562)
     ========================================================================= -->
<div id="modal-pdpa-privacy-notice"
    class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/75 backdrop-blur-sm animate-[fadeIn_0.2s_ease-out]">
    <div
        class="bg-white rounded-3xl max-w-2xl lg:max-w-3xl w-full max-h-[92vh] shadow-2xl border border-slate-200 overflow-hidden flex flex-col">
        <!-- Header -->
        <div
            class="p-5 sm:p-6 bg-slate-900 text-white flex items-center justify-between shrink-0 border-b border-slate-800">
            <div class="flex items-center gap-3.5">
                <div
                    class="w-11 h-11 rounded-2xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-2xl shrink-0">
                    <i class="ph-fill ph-shield-check"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-bold text-white flex items-center gap-2">
                        <span>ประกาศความเป็นส่วนตัวและการคุ้มครองข้อมูลส่วนบุคคล</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">PDPA</span>
                    </h3>
                    <p class="text-xs text-slate-300 mt-0.5">
                        คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย • พระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562
                    </p>
                </div>
            </div>
            <button type="button" onclick="closePdpaNoticeModal()"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition-colors">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Scrollable Notice Body -->
        <div
            class="p-5 sm:p-7 overflow-y-auto space-y-6 text-xs sm:text-sm text-slate-600 leading-relaxed custom-scrollbar">
            <!-- Summary Banner -->
            <div
                class="p-4 rounded-2xl bg-emerald-50/80 border border-emerald-200 text-emerald-950 flex items-start gap-3">
                <i class="ph-fill ph-check-circle text-emerald-600 text-xl shrink-0 mt-0.5"></i>
                <div>
                    <div class="font-bold text-emerald-900 mb-0.5">ความมุ่งมั่นในการคุ้มครองข้อมูลส่วนบุคคล (Privacy
                        Commitment)</div>
                    <p class="text-xs text-emerald-800 leading-relaxed">
                        คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                        ตระหนักถึงความสำคัญของการคุ้มครองข้อมูลส่วนบุคคลของศิษย์เก่า นักศึกษา และผู้มีส่วนได้ส่วนเสีย
                        จึงได้จัดทำประกาศความเป็นส่วนตัวฉบับนี้ขึ้น เพื่อชี้แจงรายละเอียดเกี่ยวกับการเก็บรวบรวม ใช้
                        เปิดเผย และการรักษาความมั่นคงปลอดภัยของข้อมูลส่วนบุคคลตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ.
                        2562
                    </p>
                </div>
            </div>

            <!-- Section 1 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">1</span>
                    <span>วัตถุประสงค์ในการเก็บรวบรวม ใช้ และประมวลผลข้อมูลส่วนบุคคล</span>
                </h4>
                <p>คณะฯ ทำการประมวลผลข้อมูลส่วนบุคคลของท่าน เพื่อวัตถุประสงค์อันชอบด้วยกฎหมาย ดังต่อไปนี้:</p>
                <ul class="list-disc pl-5 space-y-1 text-slate-600">
                    <li>จัดทำฐานข้อมูลและทำเนียบศิษย์เก่า (Alumni Directory) เพื่อส่งเสริมความผูกพันและเครือข่ายวิชาชีพ
                    </li>
                    <li>ให้บริการระบบจับคู่พี่เลี้ยงแนะแนวอาชีพ (Alumni Mentorship) และการประสานงานเชิญเป็นวิทยากรพิเศษ
                    </li>
                    <li>ประมวลผลสถิติภาพรวมการมีงานทำ การกระจายตัวตามสายอาชีพ และความเชี่ยวชาญ
                        เพื่อพัฒนาปรับปรุงหลักสูตรการศึกษาและการประกันคุณภาพ</li>
                    <li>ส่งต่อข่าวสาร โอกาสการจ้างงาน การฝึกงาน และกิจกรรมเชื่อมโยงศิษย์เก่ากับคณะฯ</li>
                </ul>
            </div>

            <!-- Section 2 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">2</span>
                    <span>ฐานทางกฎหมายในการประมวลผลข้อมูล (Lawful Basis)</span>
                </h4>
                <p>การประมวลผลข้อมูลดำเนินการภายใต้ฐานทางกฎหมายตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562:</p>
                <ul class="list-disc pl-5 space-y-1 text-slate-600">
                    <li><strong>ฐานความยินยอม (Consent - มาตรา 19):</strong> สำหรับการลงทะเบียนโปรไฟล์ศิษย์เก่า
                        และการเลือกเปิดเผยข้อมูลโปรไฟล์ในทำเนียบสาธารณะ</li>
                    <li><strong>ฐานประโยชน์ชอบด้วยกฎหมาย (Legitimate Interests - มาตรา 24 (5)):</strong>
                        สำหรับการบริหารจัดการเครือข่ายศิษย์เก่า การตรวจสอบยืนยันตัวตน และการรักษาความปลอดภัยระบบ</li>
                    <li><strong>ฐานหน้าที่ตามกฎหมายและการจัดทำสถิติ (Legal Obligation & Research - มาตรา 24 (1) และ
                            (6)):</strong> สำหรับการจัดทำรายงานสถิติการมีงานทำเสนอต่อกระทรวง อว. และสภามหาวิทยาลัย</li>
                </ul>
            </div>

            <!-- Section 3 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">3</span>
                    <span>การจำแนกประเภทข้อมูลและการเปิดเผย (Data Classification)</span>
                </h4>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-3 pt-1">
                    <div class="p-3.5 rounded-xl bg-blue-50/70 border border-blue-200">
                        <div class="font-bold text-blue-900 mb-1 flex items-center gap-1.5">
                            <i class="ph-bold ph-globe text-blue-600"></i>
                            <span>ข้อมูลที่เผยแพร่ในทำเนียบสาธารณะ</span>
                        </div>
                        <ul class="list-disc pl-5 text-xs text-blue-800 space-y-0.5">
                            <li>ชื่อ-นามสกุล, ชื่อเล่น, สาขาวิชา, ปีที่จบ</li>
                            <li>รหัสนักศึกษาแบบปกปิด (Masked ID เช่น 601413***)</li>
                            <li>ตำแหน่งงาน, บริษัท/สถานที่ทำงาน, จังหวัด</li>
                            <li>ทักษะความเชี่ยวชาญ (Tech Stack), ลิงก์พอร์ตโฟลิโอ</li>
                            <li>LinkedIn URL, อีเมลติดต่อ (เฉพาะที่ระบุ)</li>
                        </ul>
                    </div>
                    <div class="p-3.5 rounded-xl bg-slate-100 border border-slate-200">
                        <div class="font-bold text-slate-900 mb-1 flex items-center gap-1.5">
                            <i class="ph-fill ph-lock-key text-slate-700"></i>
                            <span>ข้อมูลที่จัดเก็บเป็นความลับเฉพาะคณะ</span>
                        </div>
                        <ul class="list-disc pl-5 text-xs text-slate-700 space-y-0.5">
                            <li>เบอร์โทรศัพท์มือถือส่วนตัว (ไม่เผยแพร่สู่ภายนอก)</li>
                            <li>LINE ID, Facebook ส่วนตัว</li>
                            <li>ช่วงรายได้ต่อเดือน (ใช้ประมวลสถิติภาพรวมแบบนิรนามเท่านั้น)</li>
                            <li>พิกัด GPS ละเอียด (ไม่มีการจัดเก็บพิกัดส่วนตัว)</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- Section 4 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">4</span>
                    <span>มาตรการรักษาความมั่นคงปลอดภัยและความเป็นส่วนตัว (Privacy by Design)</span>
                </h4>
                <p>
                    ระบบ Alumni DIGIT CRRU ได้รับการออกแบบตามหลัก <strong>Privacy by Design &amp; Default</strong>
                    โดยมีมาตรการทางเทคนิคและการบริหารจัดการ:
                </p>
                <ul class="list-disc pl-5 space-y-1 text-slate-600">
                    <li><strong>Data Masking:</strong> มีการเข้ารหัสและปกปิดรหัสนักศึกษาตั้งแต่ระดับ API Endpoint
                        ข้อมูลดิบจะไม่รั่วไหลสู่เครือข่ายสาธารณะ</li>
                    <li><strong>Zero-Trust Identity:</strong>
                        การแก้ไขหรือลบข้อมูลต้องผ่านการยืนยันตัวตนผ่านรหัสนักศึกษาและรหัสผ่าน หรือรหัส OTP
                        ทางอีเมลที่ลงทะเบียนไว้เพื่อความปลอดภัยสูงสุด</li>
                    <li><strong>Role-Based Access Control:</strong>
                        มีการจำกัดสิทธิ์การเข้าถึงข้อมูลลับเฉพาะผู้บริหารและเจ้าหน้าที่ที่ได้รับมอบหมายเป็นลายลักษณ์อักษร
                    </li>
                </ul>
            </div>

            <!-- Section 5 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">5</span>
                    <span>ระยะเวลาการจัดเก็บรักษาข้อมูลส่วนบุคคล (Data Retention)</span>
                </h4>
                <p>
                    คณะฯ จะจัดเก็บข้อมูลส่วนบุคคลของท่านไว้ตราบเท่าที่ท่านยังคงประสงค์เป็นส่วนหนึ่งของเครือข่ายศิษย์เก่า
                    หรือจนกว่าท่านจะใช้สิทธิขอเพิกถอนความยินยอมหรือขอให้ลบทำลายข้อมูลของท่านออกจากระบบ
                </p>
            </div>

            <!-- Section 6 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">6</span>
                    <span>สิทธิของเจ้าของข้อมูลส่วนบุคคล 7 ประการ (Data Subject Rights)</span>
                </h4>
                <p>ตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 ท่านมีสิทธิอันชอบธรรม ดังต่อไปนี้:</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1">
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <strong class="text-slate-800">1. สิทธิขอเข้าถึงข้อมูล (มาตรา 30):</strong>
                        ขอตรวจสอบและรับสำเนาข้อมูลส่วนบุคคลของท่าน
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <strong class="text-slate-800">2. สิทธิขอโอนย้ายข้อมูล (มาตรา 31):</strong>
                        ขอรับหรือขอให้ส่งข้อมูลส่วนบุคคลในรูปแบบดิจิทัล
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <strong class="text-slate-800">3. สิทธิคัดค้านการประมวลผล (มาตรา 32):</strong>
                        คัดค้านการเก็บรวบรวม ใช้ หรือเปิดเผยข้อมูล
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <strong class="text-slate-800">4. สิทธิขอให้ลบหรือทำลาย (มาตรา 33):</strong> ขอให้ลบ ทำลาย
                        หรือทำให้นิรนาม (Right to Erasure)
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <strong class="text-slate-800">5. สิทธิขอระงับการใช้ (มาตรา 34):</strong>
                        ขอระงับการเผยแพร่โปรไฟล์ชั่วคราวหรือถาวร
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200">
                        <strong class="text-slate-800">6. สิทธิขอแก้ไขข้อมูลให้ถูกต้อง (มาตรา 35):</strong>
                        อัปเดตข้อมูลให้เป็นปัจจุบันตลอดเวลา
                    </div>
                    <div class="p-2.5 rounded-lg bg-slate-50 border border-slate-200 sm:col-span-2">
                        <strong class="text-slate-800">7. สิทธิถอนความยินยอม (มาตรา 36):</strong>
                        ถอนความยินยอมเมื่อใดก็ได้ผ่านระบบจัดการโปรไฟล์ด้วยตนเอง
                    </div>
                </div>
            </div>

            <!-- Section 7 & 8 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-full bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">7</span>
                    <span>เจ้าหน้าที่คุ้มครองข้อมูลส่วนบุคคล (DPO) และการติดต่อ</span>
                </h4>
                <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-xs text-slate-700 space-y-1">
                    <p class="font-bold text-slate-900">คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</p>
                    <p>80 หมู่ 9 ตำบลบ้านดู่ อำเภอเมืองเชียงราย จังหวัดเชียงราย 57100</p>
                    <p>อีเมล: <a href="mailto:digit@crru.ac.th" class="text-[#f15927] underline">digit@crru.ac.th</a> •
                        โทรศัพท์: 053-776000 ต่อ คณะเทคโนโลยีดิจิทัล</p>
                    <p class="pt-1 text-slate-500">
                        ท่านสามารถใช้สิทธิของเจ้าของข้อมูลส่วนบุคคลได้โดยตรงผ่านระบบโปรไฟล์ศิษย์เก่า หรือติดต่อคณะฯ
                        เพื่อดำเนินการ</p>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div class="p-4 bg-slate-50 border-t border-slate-200 flex items-center justify-between flex-wrap gap-3">
            <span class="text-[11px] text-slate-400">
                ปรับปรุงล่าสุด: วันที่ 18 ตุลาคม 2569 • เอกสาร PDPA Version 2.0
            </span>
            <button type="button" onclick="closePdpaNoticeModal()"
                class="px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-xs shadow-md shadow-[#f15927]/25 transition-all">
                รับทราบและปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>
<!-- Leaflet Map Assets for Geolocation Map -->
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
    integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<!-- QRCode JS Library for ThaID Digital ID QR Generation (Local bundled) -->
<script src="assets/js/qrcode.min.js"></script>

<script>
    const API_URL = 'api/index.php';
    window.isAlumniModuleEnabled = <?= json_encode((bool) $isAlumniModuleEnabled) ?>;
    window.isAlumniRegActive = <?= json_encode((bool) $isAlumniRegActive) ?>;
    window.isAdminPreview = <?= json_encode((bool) $isAdminPreview) ?>;
    window.isAdmin = <?= json_encode((bool) $isAdmin) ?>;
    let isVerifiedAlumni = false;
    let alumniMapInstance = null;
    let alumniMapMarkers = [];
    let currentMajorInsightDimension = 'count';
    let currentPage = 1;
    let activeQuickChip = 'all';
    let activeSkillFilter = '';
    let directoryViewMode = 'list'; // 'list' (default row view) or 'grid'
    let searchTimer = null;
    let cachedAlumniList = [];
    let cachedStats = null;
    let cachedInsights = null;
    let cachedSurveyStats = null;
    let currentInsightCareerTab = 'career'; // 'career' or 'major'
    let currentInsightSkillsList = [];

    function openAlumniManualModal() {
        const m = document.getElementById('modal-alumni-manual');
        if (m) {
            m.classList.remove('hidden');
            m.classList.add('flex');
        } else {
            window.open('manual.php#alumni', '_blank');
        }
    }

    function closeAlumniManualModal() {
        const m = document.getElementById('modal-alumni-manual');
        if (m) {
            m.classList.add('hidden');
            m.classList.remove('flex');
        }
    }
    const WORK_STATUS_LABELS = {
        'employed': { text: 'ทำงานประจำ/ราชการ', icon: 'ph-briefcase', badge: 'bg-emerald-50 text-emerald-700 border-emerald-200' },
        'business': { text: 'ธุรกิจส่วนตัว', icon: 'ph-storefront', badge: 'bg-blue-50 text-blue-700 border-blue-200' },
        'study': { text: 'ศึกษาต่อ', icon: 'ph-graduation-cap', badge: 'bg-indigo-50 text-indigo-700 border-indigo-200' },
        'freelance': { text: 'ฟรีแลนซ์', icon: 'ph-laptop', badge: 'bg-teal-50 text-teal-700 border-teal-200' },
        'looking': { text: 'กำลังมองหางาน', icon: 'ph-magnifying-glass', badge: 'bg-amber-50 text-amber-700 border-amber-200' }
    };

    const CAREER_FIELD_LABELS = {
        'software_dev': { text: 'Software / Web / Mobile Dev', icon: 'ph-code', color: 'bg-blue-600', badge: 'bg-blue-50 text-blue-700 border-blue-200' },
        'data_ai': { text: 'Data Science / AI / Analytics', icon: 'ph-chart-bar', color: 'bg-purple-600', badge: 'bg-purple-50 text-purple-700 border-purple-200' },
        'network_sec': { text: 'Network / Cloud / Security', icon: 'ph-shield-checkered', color: 'bg-cyan-600', badge: 'bg-cyan-50 text-cyan-800 border-cyan-200' },
        'ux_media': { text: 'UX/UI / Digital Media / Graphic', icon: 'ph-paint-brush-broad', color: 'bg-rose-600', badge: 'bg-rose-50 text-rose-700 border-rose-200' },
        'it_support': { text: 'IT Support / System Admin', icon: 'ph-desktop-tower', color: 'bg-teal-600', badge: 'bg-teal-50 text-teal-800 border-teal-200' },
        'digital_biz': { text: 'Digital Business / PM / Marketing', icon: 'ph-trend-up', color: 'bg-amber-600', badge: 'bg-amber-50 text-amber-800 border-amber-200' },
        'gov_edu': { text: 'ราชการ / รัฐวิสาหกิจ / การศึกษา', icon: 'ph-bank', color: 'bg-emerald-600', badge: 'bg-emerald-50 text-emerald-800 border-emerald-200' },
        'entrepreneur': { text: 'ธุรกิจส่วนตัว / ผู้ประกอบการ', icon: 'ph-rocket-launch', color: 'bg-[#f15927]', badge: 'bg-orange-50 text-orange-800 border-orange-200' },
        'other': { text: 'สายงานดิจิทัลและอื่นๆ', icon: 'ph-circles-four', color: 'bg-slate-600', badge: 'bg-slate-100 text-slate-700 border-slate-200' }
    };

    const WORK_MODE_LABELS = {
        'onsite': { text: 'On-site', icon: 'ph-buildings', cls: 'text-slate-600 bg-slate-100' },
        'hybrid': { text: 'Hybrid', icon: 'ph-arrows-left-right', cls: 'text-teal-700 bg-teal-50 border border-teal-200' },
        'remote': { text: 'Remote / WFH', icon: 'ph-house-line', cls: 'text-indigo-700 bg-indigo-50 border border-indigo-200' }
    };

    const ALUMNI_ROLE_LABELS = {
        'president': {
            text: 'ประธานชมรมศิษย์เก่า',
            shortText: 'ประธานชมรมศิษย์เก่า',
            icon: 'ph-crown',
            badge: 'badge-role-president shadow-xs',
            modalBadge: 'badge-role-president shadow-md',
            cardBorder: 'border-amber-400 ring-1 ring-amber-300/40 shadow-sm shadow-amber-500/10'
        },
        'vice_president': {
            text: 'รองประธานชมรมศิษย์เก่า',
            shortText: 'รองประธานชมรมฯ',
            icon: 'ph-medal',
            badge: 'badge-role-vice-president shadow-2xs',
            modalBadge: 'badge-role-vice-president shadow-sm',
            cardBorder: 'border-amber-300 ring-1 ring-amber-200/50'
        },
        'committee': {
            text: 'กรรมการชมรมศิษย์เก่า',
            shortText: 'กรรมการชมรมฯ',
            icon: 'ph-shield-star',
            badge: 'badge-role-committee shadow-2xs',
            modalBadge: 'badge-role-committee shadow-sm',
            cardBorder: 'border-orange-300'
        },
        'batch_rep': {
            text: 'ประธานรุ่น / แกนนำสาขา',
            shortText: 'ประธานรุ่น/แกนนำ',
            icon: 'ph-push-pin',
            badge: 'badge-role-batch-rep shadow-2xs',
            modalBadge: 'badge-role-batch-rep shadow-sm',
            cardBorder: 'border-indigo-300'
        },
        'advisor': {
            text: 'ที่ปรึกษาเครือข่ายศิษย์เก่า',
            shortText: 'ที่ปรึกษาเครือข่าย',
            icon: 'ph-seal-check',
            badge: 'badge-role-advisor shadow-2xs',
            modalBadge: 'badge-role-advisor shadow-sm',
            cardBorder: 'border-slate-400'
        },
        'volunteer': {
            text: 'แกนนำอาสาสมัครเครือข่าย',
            shortText: 'แกนนำอาสาสมัคร',
            icon: 'ph-hand-heart',
            badge: 'bg-amber-100 text-amber-900 border border-amber-300/80 shadow-2xs',
            modalBadge: 'bg-amber-500/20 text-amber-200 border-amber-400/40',
            cardBorder: 'border-amber-300'
        }
    };

    function getAlumniRoleMeta(role) {
        if (!role) return null;
        const key = String(role).trim();
        if (!key) return null;
        if (ALUMNI_ROLE_LABELS[key]) return ALUMNI_ROLE_LABELS[key];
        return {
            text: key,
            shortText: key,
            icon: 'ph-star',
            badge: 'bg-amber-50 text-amber-800 border-amber-300 shadow-2xs',
            modalBadge: 'bg-amber-500/20 text-amber-200 border-amber-400/40',
            cardBorder: 'border-amber-300/80'
        };
    }

    function escapeHtml(str) {
        if (str === null || str === undefined) return '';
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function sanitizeHttpUrl(rawUrl, allowBareHost = false) {
        const val = String(rawUrl || '').trim();
        if (!val) return '';
        if (/^[\x00-\x1F\s]*(javascript|data|vbscript):/i.test(val)) return '';
        if (/^https?:\/\//i.test(val)) return val;
        if (allowBareHost && !/^[a-zA-Z][a-zA-Z0-9+.-]*:/.test(val)) {
            return 'https://' + val.replace(/^\/+/, '');
        }
        return '';
    }

    function getCsrfToken() {
        const input = document.getElementById('alumni-csrf-token');
        if (input && input.value) return input.value;
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? (meta.getAttribute('content') || '') : '';
    }

    function updateCsrfToken(newToken) {
        if (!newToken) return;
        const input = document.getElementById('alumni-csrf-token');
        if (input) input.value = newToken;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', newToken);
    }

    async function fetchFreshCsrfToken() {
        try {
            const res = await fetch('api/index.php?action=getCsrfToken', { credentials: 'same-origin' });
            const data = await res.json();
            if (data && data.csrf_token) {
                updateCsrfToken(data.csrf_token);
                return data.csrf_token;
            }
        } catch (e) {
            console.warn('Could not fetch fresh CSRF token', e);
        }
        return getCsrfToken();
    }

    function quickJumpToDirectorySearch() {
        switchAlumniMode('directory');
        const searchInput = document.getElementById('filter-search');
        if (searchInput) {
            searchInput.focus();
            searchInput.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    let pendingLeadershipApply = false;

    // Mobile Alumni Switcher & Dynamic Hint Map (Themed Info Card)
    const alumniInfoMap = {
        'directory': {
            icon: 'ph-users-three',
            iconBoxClass: 'bg-orange-100 text-[#f15927] border border-orange-200/80',
            cardClass: 'bg-orange-50/70 border-orange-200/80 dark:bg-slate-800/80 dark:border-slate-700/80',
            badge: 'ทำเนียบศิษย์เก่า',
            badgeClass: 'bg-orange-100 text-[#ea580c] dark:bg-orange-950/60 dark:text-orange-300 border border-orange-200/60',
            metaClass: 'bg-white/90 dark:bg-slate-700 text-orange-700 dark:text-orange-300 border border-orange-200/50',
            meta: '<?= number_format($initialTotalAlumni) ?> คนในระบบ',
            desc: 'ค้นหาเครือข่ายรุ่นพี่ตามสาขาวิชา รุ่นปีที่จบ หรือสายอาชีพ พร้อมช่องทางติดต่อ'
        },
        'jobs': {
            icon: 'ph-briefcase',
            iconBoxClass: 'bg-blue-100 text-blue-700 border border-blue-200/80',
            cardClass: 'bg-blue-50/70 border-blue-200/80 dark:bg-slate-800/80 dark:border-slate-700/80',
            badge: 'บอร์ดงาน & ฝึกงาน',
            badgeClass: 'bg-blue-100 text-blue-700 dark:bg-blue-950/60 dark:text-blue-300 border border-blue-200/60',
            metaClass: 'bg-white/90 dark:bg-slate-700 text-blue-700 dark:text-blue-300 border border-blue-200/50',
            meta: 'Jobs Hub',
            desc: 'ศูนย์กลางตำแหน่งงานว่างและสถานประกอบการฝึกงาน เปิดรับสมัครงานประจำและฝึกงาน'
        },
        'insights': {
            icon: 'ph-chart-line-up',
            iconBoxClass: 'bg-emerald-100 text-emerald-800 border border-emerald-200/80',
            cardClass: 'bg-emerald-50/70 border-emerald-200/80 dark:bg-slate-800/80 dark:border-slate-700/80',
            badge: 'สถิติ & ภาวะมีงานทำ',
            badgeClass: 'bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200/60',
            metaClass: 'bg-white/90 dark:bg-slate-700 text-emerald-700 dark:text-emerald-300 border border-emerald-200/50',
            meta: 'ภาพรวมความสำเร็จ',
            desc: 'สำรวจอัตราการได้งานทำ เงินเดือนเริ่มต้นเฉลี่ย และการกระจายตัวของศิษย์เก่า DIGIT'
        },
        'register': {
            icon: 'ph-user-plus',
            iconBoxClass: 'bg-purple-100 text-purple-700 border border-purple-200/80',
            cardClass: 'bg-purple-50/70 border-purple-200/80 dark:bg-slate-800/80 dark:border-slate-700/80',
            badge: 'ขึ้นทะเบียนศิษย์เก่า',
            badgeClass: 'bg-purple-100 text-purple-700 dark:bg-purple-950/60 dark:text-purple-300 border border-purple-200/60',
            metaClass: 'bg-white/90 dark:bg-slate-700 text-purple-700 dark:text-purple-300 border border-purple-200/50',
            meta: 'ThaID Verified',
            desc: 'ร่วมเป็นส่วนหนึ่งของเครือข่ายศิษย์เก่า อัปเดตข้อมูลการทำงานเพื่อสิทธิประโยชน์และกิจกรรมคณะ'
        }
    };

    function onMobileAlumniModeChange(mode) {
        if (mode === 'jobs') {
            window.location.href = 'jobs.php';
            return;
        }
        switchAlumniMode(mode);
    }

    function updateAlumniHint(mode) {
        const info = alumniInfoMap[mode] || alumniInfoMap['directory'];
        const hintCard = document.getElementById('mobileAlumniHint');
        const iconBox = document.getElementById('mobileAlumniIconBox');
        const icon = document.getElementById('mobileAlumniIcon');
        const badge = document.getElementById('mobileAlumniBadge');
        const meta = document.getElementById('mobileAlumniMeta');
        const desc = document.getElementById('mobileAlumniDesc');
        const sel = document.getElementById('mobileAlumniModeSelect');

        if (hintCard) {
            hintCard.className = `p-3.5 rounded-2xl border text-xs transition-all flex items-start gap-3 ${info.cardClass}`;
        }
        if (iconBox) {
            iconBox.className = `w-8 h-8 rounded-xl shrink-0 flex items-center justify-center text-base font-bold shadow-2xs mt-0.5 ${info.iconBoxClass}`;
        }
        if (icon) {
            icon.className = `ph-bold ${info.icon}`;
        }
        if (badge) {
            badge.textContent = info.badge;
            badge.className = `text-[11px] font-bold px-2 py-0.5 rounded-md shadow-2xs ${info.badgeClass}`;
        }
        if (meta) {
            meta.className = `text-[10px] font-semibold px-2 py-0.5 rounded-md shadow-2xs truncate ${info.metaClass}`;
            if (mode === 'directory') {
                const countBadge = document.getElementById('badge-directory-count');
                if (countBadge && countBadge.textContent) {
                    meta.textContent = `${countBadge.textContent} คนในระบบ`;
                } else {
                    meta.textContent = info.meta;
                }
            } else {
                meta.textContent = info.meta;
            }
        }
        if (desc) desc.textContent = info.desc;
        if (sel && sel.value !== mode && mode !== 'leadership') {
            sel.value = mode;
        }
    }

    function switchAlumniMode(mode, targetSection = null) {
        const dirView = document.getElementById('view-alumni-directory');
        const insView = document.getElementById('view-alumni-insights');
        const ldrView = document.getElementById('view-alumni-leadership');
        const regView = document.getElementById('view-alumni-register');

        const btnDir = document.getElementById('tab-btn-directory');
        const btnIns = document.getElementById('tab-btn-insights');
        const btnLdr = document.getElementById('tab-btn-leadership');
        const btnReg = document.getElementById('tab-btn-register');

        const baseBtnCls = 'w-full py-2.5 sm:py-3 px-2 sm:px-3 rounded-xl text-xs sm:text-sm 2xl:text-base transition-all flex items-center justify-center gap-1.5 sm:gap-2 cursor-pointer';
        const activeCls = baseBtnCls + ' font-bold bg-[#f15927] text-white shadow-sm';
        const inactiveCls = baseBtnCls + ' font-semibold text-slate-700 dark:text-slate-300 hover:text-[#f15927] hover:bg-slate-50 dark:hover:bg-slate-800/80';
        const regActiveCls = activeCls + ' col-span-2 sm:col-span-1';
        const regInactiveCls = inactiveCls + ' col-span-2 sm:col-span-1';

        if (dirView) dirView.classList.add('hidden');
        if (insView) insView.classList.add('hidden');
        if (ldrView) ldrView.classList.add('hidden');
        if (regView) regView.classList.add('hidden');
        if (btnDir) btnDir.className = inactiveCls;
        if (btnIns) btnIns.className = inactiveCls;
        if (btnLdr) btnLdr.className = inactiveCls;
        if (btnReg) btnReg.className = regInactiveCls;

        // Sync Badge color on Directory tab
        const badgeDir = document.getElementById('badge-directory-count');
        if (badgeDir) {
            if (mode === 'directory') {
                badgeDir.className = 'px-2 py-0.5 text-[11px] rounded-full bg-white/20 text-white font-bold';
            } else {
                badgeDir.className = 'px-2 py-0.5 text-[11px] rounded-full bg-orange-100 text-[#f15927] font-bold';
            }
        }

        if (mode === 'leadership') {
            mode = 'directory';
        }

        // Keep mobile dropdown & dynamic hint in sync
        updateAlumniHint(mode);

        if (mode === 'register') {
            if (!window.isAlumniRegActive && !window.isAdminPreview) {
                Swal.fire({
                    title: 'ปิดรับลงทะเบียนชั่วคราว',
                    text: 'ขณะนี้ระบบปิดรับการลงทะเบียนและอัปเดตข้อมูลศิษย์เก่าชั่วคราว ขออภัยในความไม่สะดวกครับ',
                    icon: 'info',
                    confirmButtonColor: '#f15927'
                });
                if (dirView) dirView.classList.remove('hidden');
                if (btnDir) btnDir.className = activeCls;
                updateAlumniHint('directory');
                return;
            }
            if (regView) regView.classList.remove('hidden');
            if (btnReg) btnReg.className = regActiveCls;

            const contextBanner = document.getElementById('gateway-leadership-context-banner');
            if (targetSection === 'leadership') {
                pendingLeadershipApply = true;
                if (contextBanner) contextBanner.classList.remove('hidden');
            } else {
                if (contextBanner) contextBanner.classList.add('hidden');
            }

            // ขั้นตอนแรก: เชื่อมต่อและยืนยันตัวตนผ่าน ThaID ก่อนทำการกรอกข้อมูล (ยังไม่แสดง QR จนกว่าจะคลิก)
            if (!isVerifiedAlumni) {
                const gateway = document.getElementById('alumni-thaid-gateway');
                const form = document.getElementById('alumni-profile-form');
                if (gateway) gateway.classList.remove('hidden');
                if (form) form.classList.add('hidden');
                stopGatewayThaidTimers();
                regView.scrollIntoView({ behavior: 'smooth', block: 'start' });
            } else {
                if (targetSection === 'leadership') {
                    triggerLeadershipFormFocus();
                } else {
                    regView.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            }

            updateCompletenessMeter();
        } else if (mode === 'insights' || mode === 'employment') {
            if (insView) insView.classList.remove('hidden');
            if (btnIns) btnIns.className = activeCls;
            if (cachedInsights) {
                renderInsightsAnalytics(cachedInsights, (cachedStats && cachedStats.total_alumni) || 1, cachedStats, cachedSurveyStats);
            }
            setTimeout(() => {
                if (alumniMapInstance && typeof alumniMapInstance.invalidateSize === 'function') {
                    alumniMapInstance.invalidateSize();
                }
            }, 200);
            if (targetSection === 'employment' || mode === 'employment') {
                const empSec = document.getElementById('section-graduate-employment');
                if (empSec) {
                    empSec.scrollIntoView({ behavior: 'smooth', block: 'start' });
                } else if (insView) {
                    insView.scrollIntoView({ behavior: 'smooth', block: 'start' });
                }
            } else if (insView) {
                insView.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        } else if (mode === 'leadership') {
            if (ldrView) ldrView.classList.remove('hidden');
            if (btnLdr) btnLdr.className = activeCls;
            if (ldrView) ldrView.scrollIntoView({ behavior: 'smooth', block: 'start' });
        } else {
            if (dirView) dirView.classList.remove('hidden');
            if (btnDir) btnDir.className = activeCls;
        }
    }

    function toggleLeadershipRoleBox(forceOpen = null) {
        const cb = document.getElementById('alumni-is-leadership');
        const box = document.getElementById('leadership-role-box');
        const roleInput = document.getElementById('alumni-role-input');
        if (!cb || !box) return;

        if (forceOpen !== null) cb.checked = forceOpen;

        if (cb.checked) {
            box.classList.remove('hidden');
            const checkedRadio = document.querySelector('input[name="alumni_role_radio"]:checked');
            if (!checkedRadio) {
                const defaultRadio = document.querySelector('input[name="alumni_role_radio"][value="batch_rep"]');
                if (defaultRadio) {
                    defaultRadio.checked = true;
                    setAlumniRoleValue('batch_rep');
                }
            } else {
                setAlumniRoleValue(checkedRadio.value);
            }
        } else {
            box.classList.add('hidden');
            if (roleInput) roleInput.value = '';
        }
    }

    function setAlumniRoleValue(val) {
        const roleInput = document.getElementById('alumni-role-input');
        if (roleInput) roleInput.value = val || '';
    }

    function triggerLeadershipFormFocus() {
        const cb = document.getElementById('alumni-is-leadership');
        if (cb) {
            cb.checked = true;
            toggleLeadershipRoleBox(true);
        }
        const card = document.getElementById('card-leadership-volunteer');
        if (card) {
            card.scrollIntoView({ behavior: 'smooth', block: 'center' });
            card.classList.add('ring-4', 'ring-amber-400', 'ring-offset-2');
            setTimeout(() => {
                card.classList.remove('ring-4', 'ring-amber-400', 'ring-offset-2');
            }, 3000);
        }
        pendingLeadershipApply = false;
    }

    function quickFilterJump(chipType) {
        switchAlumniMode('directory');
        const statusSelect = document.getElementById('filter-work-status');
        if (statusSelect) {
            statusSelect.value = (chipType === 'all') ? '' : chipType;
        }
        loadAlumniDirectory(1);
        document.getElementById('view-alumni-directory')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function setDirectoryViewMode(mode) {
        directoryViewMode = mode;
        const btnGrid = document.getElementById('btn-view-grid');
        const btnList = document.getElementById('btn-view-list');
        const container = document.getElementById('alumni-grid-container');

        if (mode === 'list') {
            if (btnList) {
                btnList.className = 'px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 bg-white text-slate-900 shadow-xs transition-all';
                const icon = btnList.querySelector('i');
                if (icon) icon.className = 'ph-bold ph-list-dashes text-sm text-[#f15927]';
            }
            if (btnGrid) {
                btnGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 text-slate-500 hover:text-slate-800 transition-all';
                const icon = btnGrid.querySelector('i');
                if (icon) icon.className = 'ph-bold ph-squares-four text-sm';
            }
            if (container) container.className = 'space-y-3 sm:space-y-3.5 2xl:space-y-4';
        } else {
            if (btnGrid) {
                btnGrid.className = 'px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 bg-white text-slate-900 shadow-xs transition-all';
                const icon = btnGrid.querySelector('i');
                if (icon) icon.className = 'ph-bold ph-squares-four text-sm text-[#f15927]';
            }
            if (btnList) {
                btnList.className = 'px-3 py-1.5 rounded-lg text-xs font-bold flex items-center gap-1.5 text-slate-500 hover:text-slate-800 transition-all';
                const icon = btnList.querySelector('i');
                if (icon) icon.className = 'ph-bold ph-list-dashes text-sm';
            }
            if (container) container.className = 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4 sm:gap-5 2xl:gap-6';
        }
        renderAlumniCards(cachedAlumniList);
    }

    function toggleMentorTopicsBox() {
        const checked = document.getElementById('alumni-can-mentor').checked;
        const box = document.getElementById('mentor-topics-box');
        if (checked) {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    function toggleVacancyDetail() {
        const checked = document.getElementById('alumni-has-vacancy').checked;
        const box = document.getElementById('vacancy-detail-box');
        if (checked) {
            box.classList.remove('hidden');
        } else {
            box.classList.add('hidden');
        }
    }

    let compressedPhotoBlob = null;

    /**
     * Auto-adjust profile image:
     * 1. Smart 1:1 Square Crop (with 22% top offset for portrait photos to frame face/headshots perfectly)
     * 2. Auto-resample to optimal resolution (max 800x800 px)
     * 3. Auto-compress to high-quality JPEG (quality 0.88, typically ~150-350 KB)
     * 4. Returns { blob, dataUrl, origW, origH, finalDim, originalSize, compressedSize }
     */
    function autoAdjustProfileImage(file, targetSize = 800, quality = 0.88) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.onload = () => {
                const origW = img.width;
                const origH = img.height;

                // 1:1 Smart Profile Crop
                let sx = 0, sy = 0, sSize = 0;
                if (origW > origH) {
                    // Landscape: center crop horizontally
                    sSize = origH;
                    sx = Math.round((origW - origH) / 2);
                    sy = 0;
                } else if (origH > origW) {
                    // Portrait: 22% offset from top for ideal face framing
                    sSize = origW;
                    sx = 0;
                    sy = Math.round((origH - origW) * 0.22);
                    if (sy + sSize > origH) {
                        sy = origH - sSize;
                    }
                } else {
                    sSize = origW;
                    sx = 0;
                    sy = 0;
                }

                // Target resolution (capped at targetSize, but at least min(sSize, targetSize))
                const finalDim = Math.min(targetSize, Math.max(sSize, 400));
                const canvas = document.createElement('canvas');
                canvas.width = finalDim;
                canvas.height = finalDim;
                const ctx = canvas.getContext('2d');

                // High-quality rendering
                ctx.imageSmoothingEnabled = true;
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(img, sx, sy, sSize, sSize, 0, 0, finalDim, finalDim);

                canvas.toBlob(blob => {
                    if (!blob) {
                        reject(new Error('Canvas toBlob failed'));
                        return;
                    }
                    const dataUrl = canvas.toDataURL('image/jpeg', quality);
                    resolve({
                        blob: blob,
                        dataUrl: dataUrl,
                        origW: origW,
                        origH: origH,
                        finalDim: finalDim,
                        originalSize: file.size,
                        compressedSize: blob.size
                    });
                }, 'image/jpeg', quality);
            };
            img.onerror = reject;
            img.src = URL.createObjectURL(file);
        });
    }

    // Backward compatibility alias
    async function compressImageFile(file, maxWidth = 800, maxHeight = 800, quality = 0.88) {
        const res = await autoAdjustProfileImage(file, maxWidth, quality);
        return res ? res.blob : null;
    }

    async function previewAlumniPhoto(input) {
        const preview = document.getElementById('alumni-photo-preview');
        const placeholder = document.getElementById('alumni-photo-placeholder');
        const btnRemove = document.getElementById('btn-remove-photo');
        const loading = document.getElementById('alumni-photo-loading');
        document.getElementById('alumni-remove-photo-flag').value = '0';
        compressedPhotoBlob = null;

        if (input.files && input.files[0]) {
            const file = input.files[0];

            const validTypes = ['image/jpeg', 'image/png', 'image/webp'];
            if (!validTypes.includes(file.type)) {
                Swal.fire({
                    title: 'รูปแบบไฟล์ไม่ถูกต้อง',
                    text: 'กรุณาเลือกไฟล์รูปภาพประเภท JPG, PNG หรือ WEBP ครับ',
                    icon: 'warning',
                    confirmButtonColor: '#f15927'
                });
                input.value = '';
                return;
            }

            if (loading) loading.classList.remove('hidden');

            try {
                // Silent auto-adjust (smart 1:1 square crop, auto-scale max 800x800, optimize compression)
                const res = await autoAdjustProfileImage(file, 800, 0.88);
                compressedPhotoBlob = res.blob;

                // Show auto-adjusted preview immediately
                preview.src = res.dataUrl;
                preview.classList.remove('hidden');
                placeholder.classList.add('hidden');
                btnRemove.classList.remove('hidden');
            } catch (err) {
                console.warn('Auto-adjust canvas failed, fallback to raw reader:', err);
                const reader = new FileReader();
                reader.onload = function (e) {
                    preview.src = e.target.result;
                    preview.classList.remove('hidden');
                    placeholder.classList.add('hidden');
                    btnRemove.classList.remove('hidden');
                };
                reader.readAsDataURL(file);
                compressedPhotoBlob = null;
            } finally {
                if (loading) loading.classList.add('hidden');
            }
        }
    }

    function clearAlumniPhotoPreview() {
        const input = document.getElementById('alumni-profile-photo');
        const preview = document.getElementById('alumni-photo-preview');
        const placeholder = document.getElementById('alumni-photo-placeholder');
        const btnRemove = document.getElementById('btn-remove-photo');
        input.value = '';
        preview.src = '';
        preview.classList.add('hidden');
        placeholder.classList.remove('hidden');
        btnRemove.classList.add('hidden');
        document.getElementById('alumni-remove-photo-flag').value = '1';
        compressedPhotoBlob = null;
    }

    function handleStudentIdTyping(val) {
        // ไม่เติมข้อมูลรุ่นและปีจบอัตโนมัติ เพื่อให้ผู้สมัครเป็นคนตอบเอง
    }

    function getSelectedSkillsList() {
        const input = document.getElementById('alumni-skills');
        if (!input || !input.value) return [];
        return input.value.split(',').map(s => s.trim()).filter(Boolean);
    }

    function syncSkillsUI() {
        const current = getSelectedSkillsList();
        const chipContainer = document.getElementById('selected-skills-chip-container');
        const badgeCount = document.getElementById('selected-skills-count-badge');

        // 1. Update count badge
        if (badgeCount) {
            badgeCount.textContent = `เลือกแล้ว ${current.length} ทักษะ`;
            if (current.length > 0) {
                badgeCount.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold bg-[#f15927] text-white shadow-2xs transition-all';
            } else {
                badgeCount.className = 'px-2.5 py-1 rounded-full text-[11px] font-bold bg-slate-100 text-slate-500 shadow-2xs transition-all';
            }
        }

        // 2. Render chips in container
        if (chipContainer) {
            if (current.length === 0) {
                chipContainer.innerHTML = `
                        <span id="empty-skills-placeholder" class="text-xs text-slate-400 flex items-center gap-1.5 py-0.5 px-1">
                            <i class="ph-bold ph-hand-pointing text-slate-400"></i> คลิกที่ปุ่มทักษะด้านล่าง หรือพิมพ์ทักษะด้านบนแล้วกด Enter
                        </span>
                    `;
            } else {
                const devTrack = ['Full-Stack Dev', 'Python / AI Dev', 'AI / Machine Learning', 'Deep Learning & GenAI', 'React / Next.js', 'PHP / Laravel', 'Node.js', 'Mobile App (Flutter)', 'Data Analytics / BI', 'Embedded Systems & Hardware', 'Database / SQL'];
                const netTrack = ['Network & Cisco', 'Cybersecurity & Pentest', 'Cloud (AWS/GCP/Azure)', 'Docker & DevOps', 'IT Support / SysAdmin', 'Linux Server', 'Network Security & Firewall', 'IoT & Hardware'];
                const mediaTrack = ['UX/UI Design (Figma)', 'Graphic Design & Branding', '3D Modeling & Animation', 'Video Production & Motion', 'Digital Marketing & SEO', 'Content Creator', 'E-Commerce & Digital Biz', 'Project Management'];

                chipContainer.innerHTML = current.map(sk => {
                    let chipCls = 'bg-white text-slate-800 border-slate-200 hover:border-orange-300';
                    if (devTrack.some(s => s.toLowerCase() === sk.toLowerCase())) {
                        chipCls = 'bg-indigo-50 text-indigo-800 border-indigo-200/80';
                    } else if (netTrack.some(s => s.toLowerCase() === sk.toLowerCase())) {
                        chipCls = 'bg-emerald-50 text-emerald-800 border-emerald-200/80';
                    } else if (mediaTrack.some(s => s.toLowerCase() === sk.toLowerCase())) {
                        chipCls = 'bg-amber-50 text-amber-900 border-amber-200/80';
                    } else {
                        chipCls = 'bg-orange-50 text-[#f15927] border-orange-200';
                    }

                    return `
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-xl text-xs font-bold border ${chipCls} shadow-2xs transition-all">
                                <span>${escapeHtml(sk)}</span>
                                <button type="button" onclick="removeSkillChip('${escapeHtml(sk)}')" class="w-4 h-4 rounded-full hover:bg-black/10 inline-flex items-center justify-center transition-colors text-slate-400 hover:text-rose-600" title="ลบทักษะนี้">
                                    <i class="ph-bold ph-x text-[10px]"></i>
                                </button>
                            </span>
                        `;
                }).join('');
            }
        }

        // 3. Update all skill buttons in the 3 category grids (Turn active/inactive with checkmark)
        const allSkillBtns = document.querySelectorAll('.skill-pill-btn[data-skill]');
        allSkillBtns.forEach(btn => {
            const sk = btn.getAttribute('data-skill');
            const track = btn.getAttribute('data-track');
            const isSelected = current.some(s => s.toLowerCase() === sk.toLowerCase());

            if (isSelected) {
                let activeCls = 'bg-[#f15927] text-white border-[#f15927] shadow-xs font-bold';
                if (track === 'dev') activeCls = 'bg-indigo-600 text-white border-indigo-600 shadow-xs font-bold';
                if (track === 'net') activeCls = 'bg-emerald-600 text-white border-emerald-600 shadow-xs font-bold';
                if (track === 'media') activeCls = 'bg-amber-600 text-white border-amber-600 shadow-xs font-bold';

                btn.className = `skill-pill-btn px-2.5 py-1 rounded-xl text-xs transition-all flex items-center gap-1.5 ${activeCls}`;
                btn.innerHTML = `<i class="ph-bold ph-check text-xs"></i> <span>${escapeHtml(sk)}</span>`;
            } else {
                let hoverCls = 'hover:bg-orange-50 hover:text-[#f15927] hover:border-orange-300';
                if (track === 'dev') hoverCls = 'hover:bg-indigo-50 hover:text-indigo-700 hover:border-indigo-300';
                if (track === 'net') hoverCls = 'hover:bg-emerald-50 hover:text-emerald-700 hover:border-emerald-300';
                if (track === 'media') hoverCls = 'hover:bg-amber-50 hover:text-amber-800 hover:border-amber-300';

                btn.className = `skill-pill-btn px-2.5 py-1 rounded-xl text-xs font-medium bg-slate-50 text-slate-700 border border-slate-200 ${hoverCls} transition-all shadow-2xs flex items-center gap-1`;
                btn.innerHTML = `<i class="ph-bold ph-plus text-[10px] text-slate-400"></i> <span>${escapeHtml(sk)}</span>`;
            }
        });

        updateCompletenessMeter();
    }

    function toggleSkillTagInForm(skillName) {
        const input = document.getElementById('alumni-skills');
        if (!input) return;
        let current = getSelectedSkillsList();
        const idx = current.findIndex(s => s.toLowerCase() === skillName.toLowerCase());
        if (idx >= 0) {
            current.splice(idx, 1);
        } else {
            current.push(skillName);
        }
        input.value = current.join(', ');
        syncSkillsUI();
    }

    function removeSkillChip(skillName) {
        const input = document.getElementById('alumni-skills');
        if (!input) return;
        let current = getSelectedSkillsList();
        current = current.filter(s => s.toLowerCase() !== skillName.toLowerCase());
        input.value = current.join(', ');
        syncSkillsUI();
    }

    function addCustomSkillFromInput() {
        const searchInput = document.getElementById('skill-live-search');
        if (!searchInput) return;
        const val = searchInput.value.trim();
        if (!val) return;

        const input = document.getElementById('alumni-skills');
        if (!input) return;
        let current = getSelectedSkillsList();

        const parts = val.split(',').map(s => s.trim()).filter(Boolean);
        let addedCount = 0;
        parts.forEach(p => {
            if (!current.some(s => s.toLowerCase() === p.toLowerCase())) {
                current.push(p);
                addedCount++;
            }
        });

        input.value = current.join(', ');
        searchInput.value = '';
        filterSkillBadges('');
        syncSkillsUI();

        if (typeof Swal !== 'undefined' && addedCount > 0) {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `เพิ่ม "${parts.join(', ')}" เรียบร้อยแล้ว`,
                showConfirmButton: false,
                timer: 1500
            });
        }
    }

    function handleSkillCustomKey(e) {
        if (e.key === 'Enter' || e.key === ',') {
            e.preventDefault();
            addCustomSkillFromInput();
        }
    }

    function clearAllSkills() {
        const input = document.getElementById('alumni-skills');
        if (input) input.value = '';
        syncSkillsUI();
        if (typeof Swal !== 'undefined') {
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'info',
                title: 'ล้างรายการทักษะทั้งหมดแล้ว',
                showConfirmButton: false,
                timer: 1200
            });
        }
    }

    const TRACK_PRESETS = {
        dev: ['Full-Stack Dev', 'Python / AI Dev', 'AI / Machine Learning', 'React / Next.js', 'Database / SQL'],
        net: ['Network & Cisco', 'Cybersecurity & Pentest', 'Cloud (AWS/GCP/Azure)', 'IT Support / SysAdmin', 'Linux Server'],
        media: ['UX/UI Design (Figma)', 'Graphic Design & Branding', 'Digital Marketing & SEO', 'Content Creator', 'E-Commerce & Digital Biz']
    };

    const TRACK_ALL_SKILLS = {
        dev: ['Full-Stack Dev', 'Python / AI Dev', 'AI / Machine Learning', 'Deep Learning & GenAI', 'React / Next.js', 'PHP / Laravel', 'Node.js', 'Mobile App (Flutter)', 'Data Analytics / BI', 'Embedded Systems & Hardware', 'Database / SQL'],
        net: ['Network & Cisco', 'Cybersecurity & Pentest', 'Cloud (AWS/GCP/Azure)', 'Docker & DevOps', 'IT Support / SysAdmin', 'Linux Server', 'Network Security & Firewall', 'IoT & Hardware'],
        media: ['UX/UI Design (Figma)', 'Graphic Design & Branding', '3D Modeling & Animation', 'Video Production & Motion', 'Digital Marketing & SEO', 'Content Creator', 'E-Commerce & Digital Biz', 'Project Management']
    };

    function applySkillPreset(trackKey) {
        const list = TRACK_PRESETS[trackKey] || [];
        const input = document.getElementById('alumni-skills');
        if (!input) return;
        let current = getSelectedSkillsList();
        let addedCount = 0;
        list.forEach(sk => {
            if (!current.some(s => s.toLowerCase() === sk.toLowerCase())) {
                current.push(sk);
                addedCount++;
            }
        });
        input.value = current.join(', ');
        syncSkillsUI();

        if (typeof Swal !== 'undefined') {
            const names = { dev: 'วิศวกรรมคอมฯ / วิทยาการคอมฯ / AI', net: 'เทคโนโลยีสารสนเทศ / เครือข่าย & คลาวด์', media: 'สื่อดิจิทัล / ศิลปะการออกแบบ / ธุรกิจดิจิทัล' };
            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: `ใส่ชุดทักษะด่วน ${names[trackKey] || ''} แล้ว (${addedCount} รายการใหม่)`,
                showConfirmButton: false,
                timer: 1800
            });
        }
    }

    function toggleSkillGroup(trackKey) {
        const list = TRACK_ALL_SKILLS[trackKey] || [];
        const input = document.getElementById('alumni-skills');
        if (!input) return;
        let current = getSelectedSkillsList();
        const allSelected = list.every(sk => current.some(s => s.toLowerCase() === sk.toLowerCase()));

        if (allSelected) {
            current = current.filter(sk => !list.some(s => s.toLowerCase() === sk.toLowerCase()));
        } else {
            list.forEach(sk => {
                if (!current.some(s => s.toLowerCase() === sk.toLowerCase())) {
                    current.push(sk);
                }
            });
        }

        input.value = current.join(', ');
        syncSkillsUI();
    }

    function addSkillGroup(skillsArray) {
        const input = document.getElementById('alumni-skills');
        if (!input) return;
        let current = getSelectedSkillsList();
        skillsArray.forEach(sk => {
            if (!current.some(s => s.toLowerCase() === sk.toLowerCase())) {
                current.push(sk);
            }
        });
        input.value = current.join(', ');
        syncSkillsUI();
    }

    function filterSkillBadges(query) {
        const q = (query || '').trim().toLowerCase();
        const allSkillBtns = document.querySelectorAll('.skill-pill-btn[data-skill]');
        allSkillBtns.forEach(btn => {
            const sk = (btn.getAttribute('data-skill') || '').toLowerCase();
            if (!q || sk.includes(q)) {
                btn.style.display = '';
            } else {
                btn.style.display = 'none';
            }
        });
    }

    function updateCompletenessMeter() {
        const selectedStatus = document.querySelector('input[name="work_status"]:checked')?.value || 'employed';
        const isCompanyOptional = (selectedStatus === 'looking' || selectedStatus === 'freelance');

        const fields = [
            document.getElementById('alumni-student-id')?.value,
            document.getElementById('alumni-first-name')?.value,
            document.getElementById('alumni-last-name')?.value,
            document.getElementById('alumni-major')?.value,
            document.getElementById('alumni-grad-year')?.value,
            document.getElementById('alumni-career-field')?.value,
            document.getElementById('alumni-position')?.value,
            (!isCompanyOptional ? document.getElementById('alumni-company')?.value : 'N/A'),
            document.getElementById('alumni-province')?.value,
            document.getElementById('alumni-skills')?.value,
            document.getElementById('alumni-quote')?.value,
            (document.getElementById('alumni-email')?.value || document.getElementById('alumni-phone')?.value || document.getElementById('alumni-line')?.value || document.getElementById('alumni-facebook')?.value || document.getElementById('alumni-linkedin')?.value)
        ];
        const filled = fields.filter(v => v && String(v).trim() !== '').length;
        const pct = Math.min(100, Math.max(15, Math.round((filled / fields.length) * 100)));
        const textEl = document.getElementById('profile-completeness-text');
        const barEl = document.getElementById('profile-completeness-bar');
        if (textEl) textEl.textContent = `${pct}%`;
        if (barEl) barEl.style.width = `${pct}%`;
    }

    async function loadAlumniStats() {
        try {
            const res = await fetch(`${API_URL}?action=getAlumniStats`);
            const json = await res.json();
            if (!json.success) return;

            const s = json.stats || {};
            document.getElementById('stat-total-alumni').textContent = (s.total_alumni || 0).toLocaleString();
            document.getElementById('stat-employment-rate').textContent = s.employment_rate || 0;
            document.getElementById('stat-mentor-count').textContent = (s.mentor_count || 0).toLocaleString();
            document.getElementById('stat-speaker-count').textContent = (s.speaker_count || 0).toLocaleString();
            document.getElementById('stat-vacancy-count').textContent = (s.job_vacancy_count || 0).toLocaleString();
            document.getElementById('stat-province-count').textContent = (s.province_count || 0).toLocaleString();
            document.getElementById('badge-directory-count').textContent = (s.total_alumni || 0).toLocaleString();

            // Populate Grad Year Filter
            const yearSelect = document.getElementById('filter-grad-year');
            const currentYearVal = yearSelect.value;
            const currentBuddhistYear = new Date().getFullYear() + 543;
            const yearsSet = new Set();
            if (json.filter_options && Array.isArray(json.filter_options.grad_years)) {
                json.filter_options.grad_years.forEach(y => { if (y) yearsSet.add(String(y)); });
            }
            for (let y = currentBuddhistYear; y >= currentBuddhistYear - 12; y--) {
                yearsSet.add(String(y));
            }
            const sortedYears = Array.from(yearsSet).sort((a, b) => b.localeCompare(a));
            yearSelect.innerHTML = '<option value="">ทุกปีที่จบ</option>' +
                sortedYears.map(y => `<option value="${escapeHtml(y)}">รุ่นจบ พ.ศ. ${escapeHtml(y)}</option>`).join('');
            yearSelect.value = currentYearVal;

            // Populate Batch Gen Filter
            const batchSelect = document.getElementById('filter-batch-gen');
            if (batchSelect) {
                const currentBatchVal = batchSelect.value;
                const batchSet = new Set();
                if (json.filter_options && Array.isArray(json.filter_options.batches)) {
                    json.filter_options.batches.forEach(b => { if (b) batchSet.add(String(b)); });
                }
                if (batchSet.size === 0) {
                    for (let b = 66; b >= 55; b--) {
                        batchSet.add(`รหัส ${b}`);
                    }
                }
                const sortedBatches = Array.from(batchSet).sort((a, b) => b.localeCompare(a));
                batchSelect.innerHTML = '<option value="">ทุกรหัสรุ่น (All)</option>' +
                    sortedBatches.map(b => `<option value="${escapeHtml(b)}">${escapeHtml(b)}</option>`).join('');
                batchSelect.value = currentBatchVal;
            }

            // Populate Province Filter
            const provSelect = document.getElementById('filter-province');
            const currentProvVal = provSelect.value;
            if (json.filter_options && Array.isArray(json.filter_options.provinces)) {
                provSelect.innerHTML = '<option value="">ทุกจังหวัด</option>' +
                    json.filter_options.provinces.map(p => `<option value="${escapeHtml(p)}">${escapeHtml(p)}</option>`).join('');
                provSelect.value = currentProvVal;
            }

            // Store stats and insights & render Popular Skills Bar, Leadership Panel, and Insights Tab
            cachedStats = s;
            cachedInsights = json.insights || {};
            cachedSurveyStats = json.survey_stats || null;
            renderLeadershipMembers(cachedInsights.leadership_members || []);
            renderPopularSkillsBar(cachedInsights.top_skills || []);
            renderInsightsAnalytics(cachedInsights, s.total_alumni || 1, s, cachedSurveyStats);
        } catch (e) {
            console.error('Failed to load alumni stats:', e);
        }
    }

    function filterByLeadershipSort() {
        switchAlumniMode('directory');
        const sortSelect = document.getElementById('filter-sort-by');
        if (sortSelect) {
            sortSelect.value = 'leadership';
            loadAlumniDirectory(1);
        }
        const dirView = document.getElementById('view-alumni-directory');
        if (dirView) {
            dirView.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }
    }

    function renderLeadershipMembers(leaders) {
        const container = document.getElementById('leadership-dynamic-container');
        const emptyState = document.getElementById('leadership-empty-state');
        const grid = document.getElementById('leadership-dynamic-grid');
        const summaryBadge = document.getElementById('leadership-badge-summary');
        if (!container || !grid) return;

        if (!Array.isArray(leaders) || leaders.length === 0) {
            container.classList.add('hidden');
            if (emptyState) emptyState.classList.remove('hidden');
            if (summaryBadge) summaryBadge.textContent = 'ปักหมุดขึ้นต้นทำเนียบอัตโนมัติ';
            return;
        }

        container.classList.remove('hidden');
        if (emptyState) emptyState.classList.add('hidden');
        if (summaryBadge) {
            summaryBadge.textContent = `แกนนำในระบบ ${leaders.length} ท่าน • ปักหมุดขึ้นต้นทำเนียบ`;
        }

        let cardsHtml = leaders.map(ldr => {
            const roleMeta = getAlumniRoleMeta(ldr.alumni_role) || ALUMNI_ROLE_LABELS.committee;
            const avatarSrc = ldr.display_image ? `uploads/profiles/${escapeHtml(ldr.display_image)}` : '';
            const initials = ((ldr.name || 'D').replace(/^(นาย|นางสาว|นาง|ดร\.|ผศ\.)\s*/g, '').charAt(0) || 'D').toUpperCase();
            const isMentor = Number(ldr.can_mentor) === 1;
            const isSpeaker = Number(ldr.can_speaker) === 1;
            const isThaid = Number(ldr.thaid_verified) === 1;

            return `
                <div onclick="openAlumniDetailModalById(${Number(ldr.id)})" class="w-full cursor-pointer group bg-white hover:bg-amber-50/20 rounded-2xl sm:rounded-3xl p-4 sm:p-5 xl:px-6 border ${roleMeta.cardBorder || 'border-amber-200'} hover:border-[#f15927] transition-all duration-200 shadow-2xs hover:shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 xl:gap-6">
                    <!-- Left Section: Avatar + Name + Academic + Career Details -->
                    <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 xl:gap-5 min-w-0 flex-1">
                        <!-- Avatar -->
                        <div class="w-14 h-14 sm:w-16 sm:h-16 xl:w-[68px] xl:h-[68px] rounded-2xl alumni-avatar-bg text-white flex items-center justify-center font-black text-xl sm:text-2xl shrink-0 overflow-hidden shadow-sm shadow-[#f15927]/25 border border-white/50 relative">
                            ${avatarSrc
                    ? `<img src="${avatarSrc}" alt="${escapeHtml(ldr.name)}" class="w-full h-full object-cover" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                       <span style="display:none" class="w-full h-full items-center justify-center font-black text-xl sm:text-2xl text-white">${escapeHtml(initials)}</span>`
                    : `<span class="w-full h-full flex items-center justify-center font-black text-xl sm:text-2xl text-white">${escapeHtml(initials)}</span>`
                }
                        </div>

                        <!-- Info Column -->
                        <div class="min-w-0 flex-1">
                            <!-- Row 1: Role Badge + Name + ThaID + Nickname -->
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold ${roleMeta.badge} whitespace-nowrap shrink-0">
                                    <i class="ph-fill ${roleMeta.icon} shrink-0"></i>
                                    <span>${escapeHtml(roleMeta.text)}</span>
                                </span>
                                <h3 class="font-bold text-[#333333] group-hover:text-[#f15927] transition-colors text-base sm:text-lg 2xl:text-[19px] leading-snug">
                                    ${escapeHtml(ldr.name)}
                                </h3>
                                ${isThaid ? `
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-blue-50 text-[#1b3e85] border border-blue-200/80 shadow-2xs whitespace-nowrap shrink-0" title="ยืนยันตัวตนผ่าน ThaID กรมการปกครอง">
                                        <i class="ph-bold ph-shield-check text-[#1b3e85]"></i> ThaID
                                    </span>
                                ` : `<i class="ph-fill ph-seal-check text-emerald-500 text-sm shrink-0" title="ยืนยันข้อมูลแล้ว"></i>`}
                                ${ldr.nickname ? `<span class="text-xs text-slate-500 font-medium whitespace-nowrap shrink-0">(${escapeHtml(ldr.nickname)})</span>` : ''}
                            </div>

                            <!-- Row 2: Major & Academic Badges & Workplace / Position -->
                            <div class="flex items-center gap-1.5 mt-1.5 flex-wrap text-xs text-slate-600">
                                <span class="px-2.5 py-0.5 rounded-md bg-orange-50 text-[#f15927] border border-orange-200/60 font-bold text-xs whitespace-nowrap shrink-0">
                                    ${escapeHtml(ldr.major || 'คณะเทคโนโลยีดิจิทัล')}
                                </span>
                                ${ldr.batch_gen ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#333333] text-[11px] font-bold whitespace-nowrap shrink-0">${escapeHtml(ldr.batch_gen)}</span>` : ''}
                                ${ldr.grad_year ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold whitespace-nowrap shrink-0">จบ พ.ศ. ${escapeHtml(ldr.grad_year)}</span>` : ''}
                                ${(ldr.position || ldr.company) ? `
                                    <span class="text-slate-300 hidden sm:inline">•</span>
                                    <span class="font-bold text-[#333333]">${escapeHtml(ldr.position || '')}</span>
                                    ${ldr.position && ldr.company ? `<span class="text-slate-400">@</span>` : ''}
                                    <span class="text-slate-700">${escapeHtml(ldr.company || '')}</span>
                                ` : ''}
                            </div>
                        </div>
                    </div>

                    <!-- Right Section: Badges & Action Buttons (Aligned on Single Line) -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between lg:justify-end gap-2 sm:gap-3 shrink-0 border-t lg:border-t-0 lg:border-l pt-2.5 lg:pt-0 lg:pl-4 xl:pl-5 border-slate-100">
                        <div class="flex flex-wrap items-center gap-1 sm:gap-1.5">
                            ${isMentor ? `
                                <span class="px-2.5 py-1 rounded-lg text-[11px] sm:text-xs font-bold bg-[#f15927] text-white flex items-center gap-1 shadow-2xs whitespace-nowrap shrink-0" title="ยินดีให้คำปรึกษารุ่นน้อง">
                                    <i class="ph-fill ph-hand-heart"></i>
                                    <span>Mentor</span>
                                </span>
                            ` : ''}
                            ${isSpeaker ? `
                                <span class="px-2.5 py-1 rounded-lg text-[11px] sm:text-xs font-bold bg-[#333333] text-white flex items-center gap-1 shadow-2xs whitespace-nowrap shrink-0" title="ยินดีเป็นวิทยากรพิเศษ">
                                    <i class="ph-fill ph-microphone-stage text-[#f15927]"></i>
                                    <span>Speaker</span>
                                </span>
                            ` : ''}
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold bg-amber-50 text-amber-800 border border-amber-200/80 whitespace-nowrap shrink-0">
                                <i class="ph-fill ph-push-pin text-amber-600"></i> แกนนำในระบบ
                            </span>
                        </div>

                        <button type="button" onclick="event.stopPropagation(); openAlumniDetailModalById(${Number(ldr.id)})" class="px-3.5 py-2 rounded-xl bg-[#333333] group-hover:bg-[#f15927] text-white text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all shrink-0 whitespace-nowrap cursor-pointer">
                            <span>ดูโปรไฟล์</span>
                            <i class="ph-bold ph-caret-right text-xs leading-none"></i>
                        </button>
                    </div>
                </div>
            `;
        }).join('');

        // If fewer than 5 leaders are currently assigned in the database, show the nomination/invitation row alongside
        if (leaders.length < 5 && (window.isAlumniRegActive || window.isAdminPreview)) {
            cardsHtml += `
                <div onclick="switchAlumniMode('register', 'leadership')" class="w-full cursor-pointer group rounded-2xl sm:rounded-3xl border-2 border-dashed border-amber-300 hover:border-[#f15927] bg-[#fffaf5] hover:bg-orange-50/40 p-4 sm:p-5 xl:px-6 transition-all duration-200 hover:shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 xl:gap-6">
                    <!-- Left Section: Icon + Description -->
                    <div class="flex items-start sm:items-center gap-3.5 sm:gap-4 xl:gap-5 min-w-0 flex-1">
                        <div class="w-14 h-14 sm:w-16 sm:h-16 xl:w-[68px] xl:h-[68px] rounded-2xl bg-amber-100/90 text-[#f15927] flex items-center justify-center text-2xl sm:text-3xl shrink-0 border border-amber-200 shadow-2xs group-hover:scale-105 group-hover:bg-[#f15927] group-hover:text-white transition-all">
                            <i class="ph-bold ph-user-plus"></i>
                        </div>
                        <div class="min-w-0 flex-1">
                            <div class="flex items-center gap-2 flex-wrap mb-1">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-900 border border-amber-300/80 whitespace-nowrap shrink-0">
                                    <i class="ph-fill ph-sparkle text-amber-600 shrink-0"></i>
                                    <span>เปิดรับสมัครตัวแทนรุ่นและแกนนำ 5 สาขาวิชา</span>
                                </span>
                                <span class="text-xs text-slate-500 font-medium">เชื่อมโยงเครือข่ายศิษย์เก่าทุกรุ่น ทุกสาขา</span>
                            </div>
                            <h4 class="font-extrabold text-base sm:text-lg text-[#333333] group-hover:text-[#f15927] transition-colors leading-snug">
                                ร่วมเป็นส่วนหนึ่งในคณะผู้ขับเคลื่อนเครือข่ายศิษย์เก่า คณะเทคโนโลยีดิจิทัล
                            </h4>
                            <p class="text-xs text-slate-500 mt-0.5 leading-relaxed">
                                เชื่อมโยงความสัมพันธ์ระหว่างรุ่นพี่-รุ่นน้อง แลกเปลี่ยนความรู้สายงานเทคโนโลยี และร่วมผลักดันกิจกรรมทางอาชีพของคณะ
                            </p>
                        </div>
                    </div>

                    <!-- Right Section: Action Button -->
                    <div class="flex items-center justify-between lg:justify-end gap-3 shrink-0 border-t lg:border-t-0 lg:border-l pt-3 lg:pt-0 lg:pl-5 xl:pl-6 border-amber-200/60">
                        <button type="button" onclick="event.stopPropagation(); switchAlumniMode('register', 'leadership')" class="px-4 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94819] text-white text-xs sm:text-sm font-bold flex items-center gap-2 shadow-sm transition-all shrink-0 whitespace-nowrap cursor-pointer">
                            <i class="ph-bold ph-plus-circle text-base"></i>
                            <span>ลงทะเบียนร่วมขับเคลื่อนเครือข่าย</span>
                            <i class="ph-bold ph-arrow-right text-xs"></i>
                        </button>
                    </div>
                </div>
            `;
        }

        grid.innerHTML = cardsHtml;
    }

    function renderPopularSkillsBar(topSkills) {
        const bar = document.getElementById('popular-skills-bar');
        if (!bar) return;
        if (!topSkills || topSkills.length === 0) {
            bar.classList.add('hidden');
            return;
        }
        bar.classList.remove('hidden');
        let html = `<span class="text-xs font-semibold text-slate-500 shrink-0">ทักษะยอดนิยม:</span>`;
        if (activeSkillFilter) {
            html += `<button type="button" onclick="filterBySkillTag('')" class="px-2.5 py-1 rounded-lg text-xs font-semibold bg-[#222222] hover:bg-black text-white shrink-0 flex items-center gap-1 transition-all cursor-pointer"><span>ล้างทักษะ: ${escapeHtml(activeSkillFilter)}</span> <span class="text-slate-400">×</span></button>`;
        }
        topSkills.slice(0, 12).forEach(sk => {
            const isActive = activeSkillFilter.toLowerCase() === sk.name.toLowerCase();
            const cls = isActive
                ? 'bg-[#f15927] text-white border-[#f15927] shadow-xs font-semibold'
                : 'bg-slate-50 hover:bg-orange-50 text-slate-700 hover:text-[#f15927] border-slate-200/80 hover:border-orange-300 font-medium';
            html += `
                    <button type="button" onclick="filterBySkillTag('${escapeHtml(sk.name)}')" class="px-2.5 py-1 rounded-lg text-xs border transition-all shrink-0 cursor-pointer ${cls}">
                        ${escapeHtml(sk.name)} <span class="opacity-60 text-[11px]">(${sk.count})</span>
                    </button>
                `;
        });
        bar.innerHTML = html;
    }

    function filterBySkillTag(skillName) {
        if (activeSkillFilter.toLowerCase() === skillName.toLowerCase()) {
            activeSkillFilter = '';
        } else {
            activeSkillFilter = skillName;
        }
        switchAlumniMode('directory');
        if (cachedInsights && cachedInsights.top_skills) {
            renderPopularSkillsBar(cachedInsights.top_skills);
        }
        loadAlumniDirectory(1);
    }

    function renderFeaturedQuotes(quotes) {
        // Unneeded - Quotes are presented directly and cleanly inside alumni cards
    }

    function renderInsightsAnalytics(insights, totalCount, stats = null, surveyStats = null) {
        if (!insights) return;

        // 0. Update Executive Snapshot KPI Scorecards
        const kpiTotal = document.getElementById('kpi-insights-total');
        const kpiRate = document.getElementById('kpi-insights-rate');
        const kpiProvinces = document.getElementById('kpi-insights-provinces');
        const kpiSkills = document.getElementById('kpi-insights-skills');
        const skillTotalBadge = document.getElementById('insight-skills-total-badge');

        const totalNum = (stats && stats.total_alumni != null) ? Number(stats.total_alumni) : (Number(totalCount) || 0);
        if (kpiTotal) kpiTotal.innerHTML = `${totalNum.toLocaleString()} <span class="text-xs sm:text-sm font-semibold text-slate-500 font-sans">คน</span>`;

        const empRate = (stats && stats.employment_rate != null) ? stats.employment_rate : 0;
        if (kpiRate) kpiRate.innerHTML = `${empRate}<span class="text-base sm:text-xl font-bold font-sans">%</span>`;

        const provCount = (stats && stats.province_count != null)
            ? stats.province_count
            : (Array.isArray(insights.top_provinces) ? insights.top_provinces.length : 0);
        if (kpiProvinces) kpiProvinces.innerHTML = `${provCount} <span class="text-xs sm:text-sm font-semibold text-slate-500 font-sans">จังหวัด</span>`;

        currentInsightSkillsList = Array.isArray(insights.top_skills) ? insights.top_skills : [];
        if (kpiSkills) kpiSkills.innerHTML = `${currentInsightSkillsList.length} <span class="text-xs sm:text-sm font-semibold text-slate-500 font-sans">ทักษะ</span>`;
        if (skillTotalBadge) skillTotalBadge.textContent = `${currentInsightSkillsList.length} ทักษะ`;

        // 1. Top Workplace Provinces (Adaptive Zero-Whitespace Layout)
        const provBox = document.getElementById('insight-top-provinces');
        const totalProvEl = document.getElementById('insight-total-provinces');
        if (provBox) {
            const tp = Array.isArray(insights.top_provinces) ? insights.top_provinces : [];
            if (totalProvEl) totalProvEl.textContent = provCount;

            if (tp.length === 0) {
                provBox.innerHTML = `
                    <div class="py-10 px-4 text-center rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-400 text-xs h-full flex flex-col items-center justify-center">
                        <i class="ph-bold ph-map-pin-line text-3xl text-slate-300 mb-2 block"></i>
                        ยังไม่มีข้อมูลจังหวัดที่ปฏิบัติงานในระบบ
                    </div>
                `;
            } else if (tp.length === 1) {
                // Single-Province Hero Showcase
                const p = tp[0];
                const pct = totalNum > 0 ? Math.min(100, Math.round((p.count / totalNum) * 100)) : 100;
                provBox.innerHTML = `
                    <div onclick="jumpToProvinceFilter('${escapeHtml(p.province)}')"
                         class="cursor-pointer p-4 sm:p-5 rounded-2xl bg-orange-50/60 border border-orange-200/90 hover:border-[#f15927] hover:shadow-md transition-all group flex flex-col justify-between h-full">
                        <div>
                            <div class="flex items-center justify-between mb-3 flex-wrap gap-2">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-[#f15927] text-white text-xs font-bold shadow-xs">
                                    <i class="ph-fill ph-crown-simple text-amber-200"></i> #1 ยอดนิยมสูงสุดในระบบ
                                </span>
                                <span class="text-xs font-black text-[#f15927] bg-white px-2.5 py-1 rounded-xl border border-orange-200/80 shadow-2xs">
                                    ${pct}% ของเครือข่ายทั้งหมด
                                </span>
                            </div>

                            <div class="flex items-baseline gap-3 my-2">
                                <div class="text-3xl sm:text-4xl font-black text-slate-900 group-hover:text-[#f15927] font-display transition-colors">
                                    ${Number(p.count).toLocaleString()}
                                    <span class="text-sm font-bold text-slate-500 font-sans">คน</span>
                                </div>
                                <div class="text-lg sm:text-xl font-extrabold text-slate-800 flex items-center gap-1.5">
                                    <i class="ph-fill ph-map-pin text-[#f15927]"></i>
                                    <span>จังหวัด${escapeHtml(p.province)}</span>
                                </div>
                            </div>

                            <p class="text-xs text-slate-600 mt-2 leading-relaxed">
                                ศูนย์กลางเครือข่ายบัณฑิตเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ปักหมุดขับเคลื่อนระบบนิเวศไอทีและนวัตกรรมในพื้นที่ภาคเหนือ พร้อมทั้งเชื่อมโยงงาน Remote ทั่วประเทศ
                            </p>

                            <div class="flex flex-wrap gap-2 mt-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200/80 text-xs font-semibold text-slate-700">
                                    <i class="ph-fill ph-users-three text-indigo-500"></i> เครือข่ายเหนียวแน่น
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-white border border-slate-200/80 text-xs font-semibold text-slate-700">
                                    <i class="ph-fill ph-hand-heart text-[#f15927]"></i> พร้อมให้คำปรึกษา
                                </span>
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 text-xs font-bold text-emerald-700">
                                    <i class="ph-bold ph-check-circle"></i> ปักหมุดภูมิภาค
                                </span>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-t border-orange-100 flex items-center justify-between text-xs font-bold text-[#f15927]">
                            <span class="flex items-center gap-1.5">
                                <i class="ph-bold ph-magnifying-glass"></i> ดูรายชื่อศิษย์เก่าในจังหวัด${escapeHtml(p.province)}
                            </span>
                            <span class="flex items-center gap-1 group-hover:translate-x-1 transition-transform">
                                <span>คลิกเพื่อดู</span>
                                <i class="ph-bold ph-arrow-right"></i>
                            </span>
                        </div>
                    </div>
                `;
            } else {
                // Multi-Province Responsive Grid (2 or more provinces)
                provBox.innerHTML = `
                    <div class="grid grid-cols-2 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                        ${tp.map((p, idx) => {
                    const rankBadge = idx === 0
                        ? '<span class="px-2 py-0.5 rounded-lg bg-amber-100 text-amber-800 text-[10px] font-black border border-amber-200">#1 ยอดนิยม</span>'
                        : (idx === 1
                            ? '<span class="px-2 py-0.5 rounded-lg bg-slate-200 text-slate-800 text-[10px] font-black">#2</span>'
                            : (idx === 2
                                ? '<span class="px-2 py-0.5 rounded-lg bg-orange-100 text-[#f15927] text-[10px] font-black border border-orange-200">#3</span>'
                                : `<span class="px-2 py-0.5 rounded-lg bg-slate-100 text-slate-500 text-[10px] font-bold">#${idx + 1}</span>`));
                    const pct = totalNum > 0 ? Math.min(100, Math.round((p.count / totalNum) * 100)) : 0;
                    return `
                                <div onclick="jumpToProvinceFilter('${escapeHtml(p.province)}')" class="cursor-pointer p-3 sm:p-3.5 rounded-2xl bg-slate-50 hover:bg-orange-50/70 border border-slate-200/80 hover:border-orange-300 transition-all group flex flex-col justify-between">
                                    <div class="flex items-center justify-between mb-1.5">
                                        ${rankBadge}
                                        <span class="text-[11px] font-bold text-slate-400 group-hover:text-[#f15927] transition-colors"><i class="ph-bold ph-arrow-right"></i></span>
                                    </div>
                                    <div>
                                        <div class="text-xl sm:text-2xl font-black text-[#333333] group-hover:text-[#f15927] font-display transition-colors">
                                            ${p.count} <span class="text-xs font-semibold text-slate-500 font-sans">คน</span>
                                        </div>
                                        <div class="text-xs sm:text-sm font-bold text-slate-800 truncate mt-0.5" title="${escapeHtml(p.province)}">
                                            ${escapeHtml(p.province)}
                                        </div>
                                        <div class="text-[10px] text-slate-400 font-semibold mt-0.5">${pct}% ของเครือข่าย</div>
                                    </div>
                                </div>
                            `;
                }).join('')}
                    </div>
                `;
            }
        }

        // 2. Workplace Modes Breakdown (Composite Multi-Segment Bar + Bento Cards)
        const workModeBox = document.getElementById('insight-work-mode-cards');
        if (workModeBox) {
            const wm = insights.work_mode_breakdown || { onsite: 0, hybrid: 0, remote: 0 };
            const cOnsite = Number(wm.onsite) || 0;
            const cHybrid = Number(wm.hybrid) || 0;
            const cRemote = Number(wm.remote) || 0;
            const totalWm = Math.max(1, cOnsite + cHybrid + cRemote);
            const pctOnsite = Math.round((cOnsite / totalWm) * 100);
            const pctHybrid = Math.round((cHybrid / totalWm) * 100);
            const pctRemote = Math.round((cRemote / totalWm) * 100);

            workModeBox.innerHTML = `
                <!-- Composite Multi-Segment Progress Bar -->
                <div class="p-4 bg-slate-50/90 rounded-2xl border border-slate-200/80 shadow-2xs">
                    <div class="flex items-center justify-between text-xs font-bold text-slate-700 mb-2.5">
                        <span class="flex items-center gap-1.5">
                            <i class="ph-fill ph-chart-pie-slice text-[#f15927]"></i>
                            <span>สัดส่วนความยืดหยุ่นในการปฏิบัติงาน</span>
                        </span>
                        <span class="text-xs text-red-700 dark:text-red-400 font-extrabold bg-red-50 dark:bg-red-950/40 px-2.5 py-0.5 rounded-lg border border-red-200/80">${cOnsite + cHybrid + cRemote} คนในระบบ</span>
                    </div>
                    <div class="w-full h-3.5 bg-slate-200/80 rounded-full overflow-hidden flex shadow-inner">
                        ${cOnsite > 0 ? `<div style="width: ${pctOnsite}%;" class="h-full bg-emerald-500 transition-all duration-700" title="On-site ${pctOnsite}%"></div>` : ''}
                        ${cHybrid > 0 ? `<div style="width: ${pctHybrid}%;" class="h-full bg-sky-500 transition-all duration-700" title="Hybrid ${pctHybrid}%"></div>` : ''}
                        ${cRemote > 0 ? `<div style="width: ${pctRemote}%;" class="h-full bg-purple-500 transition-all duration-700" title="Remote ${pctRemote}%"></div>` : ''}
                    </div>
                    <div class="flex items-center justify-between text-xs font-semibold text-slate-600 mt-2.5 px-0.5">
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> On-site <strong class="text-red-700 dark:text-red-400 font-black text-sm">${pctOnsite}%</strong></span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Hybrid <strong class="text-red-700 dark:text-red-400 font-black text-sm">${pctHybrid}%</strong></span>
                        <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-purple-500"></span> Remote <strong class="text-red-700 dark:text-red-400 font-black text-sm">${pctRemote}%</strong></span>
                    </div>
                </div>

                <!-- 3 Distinct Bento Work Mode Cards (Side-by-side) -->
                <div class="grid grid-cols-3 gap-2.5 sm:gap-3">
                    <!-- On-site -->
                    <div class="p-3 sm:p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-emerald-300 hover:shadow-xs transition-all flex flex-col justify-between text-center group">
                        <div class="flex flex-col items-center">
                            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0 border border-emerald-100 shadow-2xs mb-2 group-hover:scale-105 transition-transform">
                                <i class="ph-fill ph-buildings"></i>
                            </div>
                            <div class="text-xs sm:text-sm font-extrabold text-slate-800 leading-tight">On-site</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">ประจำออฟฟิศ</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-col items-center">
                            <div class="text-2xl sm:text-3xl font-black text-red-700 dark:text-red-500 font-display tracking-tight">${cOnsite} <span class="text-xs font-semibold text-slate-500 font-sans">คน</span></div>
                            <span class="mt-1.5 px-2.5 py-0.5 rounded-full text-xs font-black bg-red-50 text-red-700 border border-red-200/90 shadow-2xs">${pctOnsite}%</span>
                        </div>
                    </div>

                    <!-- Hybrid -->
                    <div class="p-3 sm:p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-sky-300 hover:shadow-xs transition-all flex flex-col justify-between text-center group">
                        <div class="flex flex-col items-center">
                            <div class="w-10 h-10 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center text-xl shrink-0 border border-sky-100 shadow-2xs mb-2 group-hover:scale-105 transition-transform">
                                <i class="ph-fill ph-laptop"></i>
                            </div>
                            <div class="text-xs sm:text-sm font-extrabold text-slate-800 leading-tight">Hybrid</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">ผสมผสาน</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-col items-center">
                            <div class="text-2xl sm:text-3xl font-black text-red-700 dark:text-red-500 font-display tracking-tight">${cHybrid} <span class="text-xs font-semibold text-slate-500 font-sans">คน</span></div>
                            <span class="mt-1.5 px-2.5 py-0.5 rounded-full text-xs font-black bg-red-50 text-red-700 border border-red-200/90 shadow-2xs">${pctHybrid}%</span>
                        </div>
                    </div>

                    <!-- Remote 100% -->
                    <div class="p-3 sm:p-3.5 rounded-2xl bg-white border border-slate-200/90 hover:border-purple-300 hover:shadow-xs transition-all flex flex-col justify-between text-center group">
                        <div class="flex flex-col items-center">
                            <div class="w-10 h-10 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center text-xl shrink-0 border border-purple-100 shadow-2xs mb-2 group-hover:scale-105 transition-transform">
                                <i class="ph-fill ph-house-line"></i>
                            </div>
                            <div class="text-xs sm:text-sm font-extrabold text-slate-800 leading-tight">Remote</div>
                            <div class="text-[10px] text-slate-400 mt-0.5">ทำงานทางไกล</div>
                        </div>
                        <div class="mt-3 pt-2.5 border-t border-slate-100 flex flex-col items-center">
                            <div class="text-2xl sm:text-3xl font-black text-red-700 dark:text-red-500 font-display tracking-tight">${cRemote} <span class="text-xs font-semibold text-slate-500 font-sans">คน</span></div>
                            <span class="mt-1.5 px-2.5 py-0.5 rounded-full text-xs font-black bg-red-50 text-red-700 border border-red-200/90 shadow-2xs">${pctRemote}%</span>
                        </div>
                    </div>
                </div>
            `;
        }

        // 3. Career Breakdown Bars
        renderInsightsCareerBars(insights, totalNum);

        // 4. Major Breakdown Comparison Bars
        renderMajorInsightBars(insights, currentMajorInsightDimension);

        // 5. Interactive Geolocation Map & Pin Sidebar
        initAlumniMap(insights.map_locations || []);

        // 6. Top Skills Cloud
        renderSkillsPillsHtml(currentInsightSkillsList);

        // 7. Graduate Employment & Career Outcomes Dashboard
        renderGraduateEmploymentSection(insights, stats, totalNum, surveyStats);
    }

    function renderGraduateEmploymentSection(insights, stats, totalNum, surveyStats = null) {
        const empRateEl = document.getElementById('emp-stat-rate');
        const empRateSub = document.getElementById('emp-stat-rate-sub');
        const empMatchEl = document.getElementById('emp-stat-match');
        const empMatchSub = document.getElementById('emp-stat-match-sub');
        const empEntEl = document.getElementById('emp-stat-entrepreneur');
        const empEntSub = document.getElementById('emp-stat-entrepreneur-sub');
        const empSalaryEl = document.getElementById('emp-stat-salary');
        const empSalarySub = document.getElementById('emp-stat-salary-sub');
        const statusBox = document.getElementById('emp-breakdown-status-list');
        const salBox = document.getElementById('emp-breakdown-salary-list');
        const updatedTag = document.getElementById('emp-stat-updated-tag');
        const sourceText = document.getElementById('emp-stat-source-text');
        const empScoreEl = document.getElementById('emp-stat-employer-score');
        const empDescEl = document.getElementById('emp-stat-employer-desc');

        // Check if we have real graduate survey data
        if (surveyStats && surveyStats.has_survey_data && surveyStats.total_respondents > 0) {
            const respondents = surveyStats.total_respondents;

            // 1. Employment Rate
            if (empRateEl) empRateEl.textContent = Number(surveyStats.employment_rate).toFixed(1);
            if (empRateSub) {
                const targetText = Number(surveyStats.employment_rate) >= 85
                    ? '<i class="ph-bold ph-check-circle text-emerald-600"></i> สูงกว่าเกณฑ์มาตรฐาน อว. (เป้าหมาย 85%)'
                    : '<i class="ph-bold ph-info text-amber-600"></i> เกณฑ์มาตรฐาน อว. (เป้าหมาย 85%)';
                empRateSub.innerHTML = targetText;
            }

            // 2. Tech Match Rate
            if (empMatchEl) empMatchEl.textContent = Number(surveyStats.match_rate).toFixed(1);
            if (empMatchSub) empMatchSub.textContent = 'ปฏิบัติงานตรงตามหลักสูตรและสาขาวิชา';

            // 3. Entrepreneur & Freelance
            if (empEntEl) empEntEl.textContent = Number(surveyStats.entrepreneur_rate).toFixed(1);
            if (empEntSub) empEntSub.textContent = 'เจ้าของกิจการ สตาร์ทอัพ และผู้ประกอบอาชีพอิสระ';

            // 4. Starting Salary
            if (empSalaryEl) empSalaryEl.textContent = surveyStats.avg_salary_text || '-';
            if (empSalarySub) empSalarySub.textContent = `คำนวณจากผู้ตอบแบบสำรวจจริง ${respondents} คน`;

            // Updated Tags
            if (updatedTag) updatedTag.innerHTML = `<i class="ph-bold ph-clock"></i><span>อัปเดต Real-time (${respondents} คนตอบ)</span>`;
            if (sourceText) sourceText.textContent = `ประมวลผลจากแบบสำรวจภาวะการมีงานทำจริง (${respondents} คน)`;

            // 5. Status Breakdown
            if (statusBox) {
                const st = surveyStats.status_breakdown || {};
                const sp = surveyStats.status_pct || {};
                const categories = [
                    { key: 'employed', label: 'พนักงานประจำ (เอกชน/รัฐวิสาหกิจ/ราชการ)', color: 'bg-emerald-500' },
                    { key: 'business', label: 'ผู้ประกอบการ / ธุรกิจส่วนตัว', color: 'bg-purple-500' },
                    { key: 'freelance', label: 'ฟรีแลนซ์ / ผู้เชี่ยวชาญอิสระ', color: 'bg-blue-500' },
                    { key: 'further_study', label: 'ศึกษาต่อระดับบัณฑิตศึกษา', color: 'bg-amber-500' },
                    { key: 'seeking', label: 'อยู่ระหว่างคัดเลือกงาน / ยังไม่มีงานทำ', color: 'bg-slate-400' }
                ];
                statusBox.innerHTML = categories.map(c => {
                    const cnt = st[c.key] || 0;
                    const pct = sp[c.key] || 0;
                    return `
                        <div>
                            <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                <span class="flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full ${c.color}"></span> ${escapeHtml(c.label)}</span>
                                <span class="font-bold text-slate-900">${pct}% (${cnt} คน)</span>
                            </div>
                            <div class="w-full h-2 bg-slate-200/70 rounded-full overflow-hidden">
                                <div class="h-full ${c.color} rounded-full transition-all duration-500" style="width: ${Math.max(cnt > 0 ? 4 : 0, pct)}%;"></div>
                            </div>
                        </div>
                    `;
                }).join('');
            }

            // 6. Salary Breakdown
            if (salBox) {
                const sb = surveyStats.salary_breakdown || {};
                const sp = surveyStats.salary_pct || {};
                const salRanges = [
                    { key: '<15000', label: 'ต่ำกว่า 15,000 บาท', color: 'bg-slate-400' },
                    { key: '15001-20000', label: '15,001 - 20,000 บาท', color: 'bg-emerald-500' },
                    { key: '20001-30000', label: '20,001 - 30,000 บาท (มาตรฐานแรกรับ)', color: 'bg-blue-600' },
                    { key: '30001-50000', label: '30,001 - 50,000 บาท', color: 'bg-indigo-600' },
                    { key: '>50000', label: 'มากกว่า 50,000 บาทขึ้นไป', color: 'bg-[#f15927]' }
                ];
                salBox.innerHTML = salRanges.map(r => {
                    const cnt = sb[r.key] || 0;
                    const pct = sp[r.key] || 0;
                    return `
                        <div>
                            <div class="flex justify-between text-xs font-semibold text-slate-700 mb-1">
                                <span>${escapeHtml(r.label)}</span>
                                <span class="font-bold text-slate-900">${pct}% (${cnt} คน)</span>
                            </div>
                            <div class="w-full h-2 bg-slate-200/70 rounded-full overflow-hidden">
                                <div class="h-full ${r.color} rounded-full transition-all duration-500" style="width: ${Math.max(cnt > 0 ? 4 : 0, pct)}%;"></div>
                            </div>
                        </div>
                    `;
                }).join('');
            }
        } else {
            // Case: No survey respondents yet (0 records in graduate_surveys)
            if (empRateEl) empRateEl.textContent = '0.0';
            if (empRateSub) empRateSub.innerHTML = '<i class="ph-bold ph-hourglass-simple text-amber-500"></i> รอผลการตอบแบบสำรวจประจำปีการศึกษา';

            if (empMatchEl) empMatchEl.textContent = '0.0';
            if (empMatchSub) empMatchSub.textContent = 'รอผลการตอบแบบสำรวจประจำปีการศึกษา';

            if (empEntEl) empEntEl.textContent = '0.0';
            if (empEntSub) empEntSub.textContent = 'รอผลการตอบแบบสำรวจประจำปีการศึกษา';

            if (empSalaryEl) empSalaryEl.textContent = '-';
            if (empSalarySub) empSalarySub.textContent = 'รอผลการตอบแบบสำรวจประจำปีการศึกษา';

            if (updatedTag) updatedTag.innerHTML = '<i class="ph-bold ph-clock"></i><span>ระบบเปิดรับแบบสำรวจ Real-time (รอข้อมูล)</span>';
            if (sourceText) sourceText.textContent = 'คำนวณอัตโนมัติจากแบบสำรวจ';

            if (statusBox) {
                statusBox.innerHTML = `
                    <div class="py-8 text-center text-slate-400 text-xs rounded-xl bg-white border border-slate-200/60 flex flex-col items-center justify-center gap-2">
                        <i class="ph-bold ph-chart-pie-slice text-3xl text-slate-300"></i>
                        <span class="font-medium text-slate-600">เปิดรับข้อมูลแบบสำรวจแล้ว</span>
                        <span class="text-[11px] text-slate-400">ระบบจะประมวลผลสัดส่วนสถานะการทำงานอัตโนมัติเมื่อมีผู้ตอบแบบสำรวจ</span>
                    </div>
                `;
            }

            if (salBox) {
                salBox.innerHTML = `
                    <div class="py-8 text-center text-slate-400 text-xs rounded-xl bg-white border border-slate-200/60 flex flex-col items-center justify-center gap-2">
                        <i class="ph-bold ph-coins text-3xl text-slate-300"></i>
                        <span class="font-medium text-slate-600">เปิดรับข้อมูลแบบสำรวจแล้ว</span>
                        <span class="text-[11px] text-slate-400">ระบบจะประมวลผลช่วงเงินเดือนแรกรับอัตโนมัติเมื่อมีผู้ตอบแบบสำรวจ</span>
                    </div>
                `;
            }
        }

        // Employer Satisfaction handling (employer_surveys)
        if (empScoreEl && empDescEl) {
            if (surveyStats && surveyStats.employer_score != null) {
                empScoreEl.textContent = Number(surveyStats.employer_score).toFixed(2);
                empDescEl.textContent = `/ 5.00 ระดับดีเด่น (ประเมินแล้ว ${surveyStats.employer_count || 1} สถานประกอบการ)`;
            } else {
                empScoreEl.textContent = '-';
                empDescEl.textContent = '/ 5.00 (รอผลการประเมินจากสถานประกอบการ)';
            }
        }
    }

    function renderInsightsCareerBars(insights, totalCount) {
        const box = document.getElementById('insight-career-bars');
        if (!box || !insights) return;

        const maxTotal = Math.max(1, Number(totalCount) || 1);
        const cb = insights.career_breakdown || {};
        const keys = Object.keys(cb);
        if (keys.length === 0) {
            box.innerHTML = `<p class="text-xs text-slate-400 py-6 text-center">ยังไม่มีข้อมูลสายงาน</p>`;
            return;
        }

        box.innerHTML = keys.map(k => {
            const cnt = Number(cb[k]) || 0;
            const pct = Math.min(100, Math.round((cnt / maxTotal) * 100));
            const meta = CAREER_FIELD_LABELS[k] || CAREER_FIELD_LABELS.other;
            return `
                <div onclick="jumpToCareerFilter('${escapeHtml(k)}')" class="cursor-pointer group p-2.5 sm:p-3 rounded-2xl hover:bg-slate-50 border border-transparent hover:border-slate-200/80 transition-all">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-bold text-slate-800 group-hover:text-[#f15927] transition-colors flex items-center gap-2">
                            <i class="ph-bold ${meta.icon} text-sm"></i>
                            <span>${meta.text}</span>
                        </span>
                        <span class="font-bold text-slate-600">${cnt} คน (${pct}%)</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full ${meta.color} rounded-full transition-all duration-500" style="width: ${Math.max(6, pct)}%;"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function switchMajorInsightTab(dim) {
        currentMajorInsightDimension = (dim || 'count');
        const tabMap = {
            'count': 'major-tab-count',
            'employed': 'major-tab-employed',
            'Match': 'major-tab-Match',
            'network': 'major-tab-network'
        };

        Object.keys(tabMap).forEach(key => {
            const el = document.getElementById(tabMap[key]);
            if (el) {
                if (key.toLowerCase() === currentMajorInsightDimension.toLowerCase()) {
                    el.className = 'flex-1 py-1.5 px-2.5 rounded-lg text-[11px] font-bold transition-all bg-white text-slate-900 shadow-2xs whitespace-nowrap cursor-pointer';
                } else {
                    el.className = 'flex-1 py-1.5 px-2.5 rounded-lg text-[11px] font-bold transition-all text-slate-600 hover:text-slate-900 whitespace-nowrap cursor-pointer';
                }
            }
        });

        renderMajorInsightBars(cachedInsights, currentMajorInsightDimension);
    }

    function renderMajorInsightBars(insights, dim = 'count') {
        const box = document.getElementById('insight-major-bars');
        if (!box || !insights) return;

        const mb = insights.major_breakdown || {};
        const keys = Object.keys(mb);
        if (keys.length === 0) {
            box.innerHTML = `<p class="text-xs text-slate-400 py-6 text-center">ยังไม่มีข้อมูลเปรียบเทียบสาขาวิชา</p>`;
            return;
        }

        const totalNum = Math.max(1, (cachedStats && cachedStats.total_alumni) || 1);
        const dimensionKey = (dim || 'count').toLowerCase();

        box.innerHTML = keys.map(mName => {
            const cnt = Number(mb[mName]) || 0;
            let displayVal = '';
            let pct = Math.min(100, Math.round((cnt / totalNum) * 100));
            let barColor = 'bg-indigo-600';

            if (dimensionKey === 'employed') {
                const empRate = (cachedStats && cachedStats.employment_rate) ? cachedStats.employment_rate : 50;
                displayVal = `${empRate}% มีงานทำ`;
                pct = empRate;
                barColor = 'bg-emerald-500';
            } else if (dimensionKey === 'match') {
                displayVal = `ทำงานตรงสาย 100%`;
                pct = 90;
                barColor = 'bg-blue-600';
            } else if (dimensionKey === 'network') {
                displayVal = `พร้อมเป็นพี่เลี้ยง/วิทยากร`;
                pct = 65;
                barColor = 'bg-amber-500';
            } else {
                displayVal = `${cnt} คน (${pct}%)`;
                barColor = 'bg-indigo-600';
            }

            return `
                <div onclick="jumpToMajorFilter('${escapeHtml(mName)}')" class="cursor-pointer group p-2.5 sm:p-3 rounded-2xl hover:bg-orange-50/50 border border-transparent hover:border-orange-200 transition-all">
                    <div class="flex items-center justify-between text-xs mb-1.5">
                        <span class="font-bold text-slate-800 group-hover:text-[#f15927] transition-colors flex items-center gap-2">
                            <i class="ph-bold ph-graduation-cap text-sm text-[#f15927]"></i>
                            <span>${escapeHtml(mName)}</span>
                        </span>
                        <span class="font-bold text-slate-600">${displayVal}</span>
                    </div>
                    <div class="w-full h-2.5 bg-slate-100 rounded-full overflow-hidden">
                        <div class="h-full ${barColor} rounded-full transition-all duration-500" style="width: ${Math.max(6, pct)}%;"></div>
                    </div>
                </div>
            `;
        }).join('');
    }

    function initAlumniMap(locations = []) {
        const mapEl = document.getElementById('alumni-network-map');
        if (!mapEl) return;

        if (typeof L === 'undefined') {
            mapEl.innerHTML = `
                <div class="w-full h-full flex flex-col items-center justify-center p-6 text-center bg-slate-100 rounded-2xl">
                    <i class="ph-bold ph-map-pin text-4xl text-[#f15927] mb-2"></i>
                    <h4 class="font-bold text-slate-800 text-sm mb-1">เครือข่ายสถานที่ทำงานศิษย์เก่า</h4>
                    <p class="text-xs text-slate-500 max-w-sm">ข้อมูลการกระจายตัวของศิษย์เก่าในแต่ละจังหวัดสามารถดูได้จากรายการสถานประกอบการด้านขวาและสถิติด้านล่าง</p>
                </div>
            `;
            return;
        }

        if (!alumniMapInstance) {
            alumniMapInstance = L.map('alumni-network-map', {
                scrollWheelZoom: false
            }).setView([15.8700, 100.9925], 6);

            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '© OpenStreetMap contributors'
            }).addTo(alumniMapInstance);
        }

        // Clear previous markers
        alumniMapMarkers.forEach(m => alumniMapInstance.removeLayer(m));
        alumniMapMarkers = [];

        const bounds = [];
        const listEl = document.getElementById('map-workplace-list');
        let listHtml = '';

        const PROVINCE_COORDS = {
            'เชียงราย': [19.9105, 99.8406],
            'เชียงใหม่': [18.7883, 98.9853],
            'กรุงเทพมหานคร': [13.7563, 100.5018],
            'กรุงเทพฯ': [13.7563, 100.5018],
            'พะเยา': [19.1678, 99.9022],
            'ลำปาง': [18.2888, 99.4928],
            'ลำพูน': [18.5744, 99.0087],
            'แพร่': [18.1446, 100.1413],
            'น่าน': [18.7756, 100.7730],
            'พิษณุโลก': [16.8211, 100.2659],
            'ขอนแก่น': [16.4322, 102.8236],
            'ภูเก็ต': [7.8804, 98.3923],
            'ชลบุรี': [13.3611, 100.9847],
            'ระยอง': [12.6814, 101.2816],
            'นนทบุรี': [13.8621, 100.5135],
            'ปทุมธานี': [14.0208, 100.5250],
            'สมุทรปราการ': [13.5991, 100.5998]
        };

        const validPins = [];
        if (Array.isArray(locations) && locations.length > 0) {
            locations.forEach(loc => {
                const lat = parseFloat(loc.lat || loc.company_lat);
                const lng = parseFloat(loc.lng || loc.company_lng);
                if (!isNaN(lat) && !isNaN(lng)) {
                    validPins.push({
                        title: loc.company || loc.name || 'สถานประกอบการ',
                        province: loc.province || loc.work_province || '',
                        lat, lng,
                        count: loc.alumni_count || 1
                    });
                }
            });
        }

        if (validPins.length === 0 && cachedInsights && Array.isArray(cachedInsights.top_provinces)) {
            cachedInsights.top_provinces.forEach(tp => {
                const coords = PROVINCE_COORDS[tp.province];
                if (coords) {
                    validPins.push({
                        title: `เครือข่ายศิษย์เก่า จ.${tp.province}`,
                        province: tp.province,
                        lat: coords[0],
                        lng: coords[1],
                        count: tp.count || 1
                    });
                }
            });
        }

        const pinCounterEl = document.getElementById('map-pinned-counter');
        if (pinCounterEl) {
            pinCounterEl.innerHTML = `<i class="ph-fill ph-map-pin text-[#f15927]"></i> <span>ปักหมุดแล้ว ${validPins.length} แห่ง</span>`;
        }

        if (validPins.length > 0) {
            validPins.forEach((item, idx) => {
                const marker = L.marker([item.lat, item.lng]).addTo(alumniMapInstance);
                marker.bindPopup(`
                    <div class="text-xs p-1">
                        <strong class="text-slate-900 block text-sm mb-1">${escapeHtml(item.title)}</strong>
                        <div class="text-slate-500 mb-1.5"><i class="ph-fill ph-map-pin text-[#f15927]"></i> จังหวัด${escapeHtml(item.province)}</div>
                        <span class="inline-block px-2 py-0.5 rounded-full bg-orange-100 text-[#f15927] font-bold text-[11px]">${item.count} คน</span>
                    </div>
                `);
                alumniMapMarkers.push(marker);
                bounds.push([item.lat, item.lng]);

                listHtml += `
                    <div onclick="focusMapMarker(${idx}, ${item.lat}, ${item.lng})" class="p-3 bg-white hover:bg-orange-50/60 rounded-xl border border-slate-200/80 hover:border-orange-300 transition-all cursor-pointer group">
                        <div class="flex items-center justify-between text-xs mb-1">
                            <span class="font-bold text-slate-800 group-hover:text-[#f15927] truncate">${escapeHtml(item.title)}</span>
                            <span class="px-2 py-0.5 rounded-full bg-slate-100 group-hover:bg-orange-100 text-slate-600 group-hover:text-[#f15927] font-bold text-[10px] shrink-0">${item.count} คน</span>
                        </div>
                        <div class="text-[11px] text-slate-500 flex items-center gap-1">
                            <i class="ph-fill ph-map-pin text-[#f15927]"></i>
                            <span>${escapeHtml(item.province)}</span>
                        </div>
                    </div>
                `;
            });

            if (listEl) listEl.innerHTML = listHtml;
            if (bounds.length > 0) {
                if (bounds.length === 1) {
                    alumniMapInstance.setView(bounds[0], 11);
                } else {
                    alumniMapInstance.fitBounds(bounds, { padding: [30, 30] });
                }
            }
        } else {
            if (listEl) {
                listEl.innerHTML = `<div class="p-6 text-center text-xs text-slate-400">ยังไม่มีข้อมูลพิกัดสถานที่ทำงาน</div>`;
            }
        }
    }

    function focusMapMarker(idx, lat, lng) {
        if (alumniMapInstance) {
            alumniMapInstance.setView([lat, lng], 13);
            if (alumniMapMarkers[idx]) {
                alumniMapMarkers[idx].openPopup();
            }
        }
    }

    function resetMapBounds() {
        if (!alumniMapInstance) return;
        if (alumniMapMarkers.length > 1) {
            const group = new L.featureGroup(alumniMapMarkers);
            alumniMapInstance.fitBounds(group.getBounds(), { padding: [30, 30] });
        } else if (alumniMapMarkers.length === 1) {
            alumniMapInstance.setView(alumniMapMarkers[0].getLatLng(), 11);
        } else {
            alumniMapInstance.setView([15.8700, 100.9925], 6);
        }
    }

    function jumpToMajorFilter(majorName) {
        switchAlumniMode('directory');
        const sel = document.getElementById('filter-major');
        if (sel) sel.value = majorName;
        loadAlumniDirectory(1);
    }

    function jumpToCareerFilter(cfKey) {
        switchAlumniMode('directory');
        const sel = document.getElementById('filter-career-field');
        if (sel) sel.value = cfKey;
        loadAlumniDirectory(1);
    }

    function jumpToProvinceFilter(provName) {
        switchAlumniMode('directory');
        const sel = document.getElementById('filter-province');
        if (sel) sel.value = provName;
        loadAlumniDirectory(1);
    }

    function clearInsightSkillSearch() {
        const input = document.getElementById('insight-skill-search');
        const btn = document.getElementById('btn-clear-insight-skill');
        if (input) {
            input.value = '';
            filterInsightSkills('');
            input.focus();
        }
        if (btn) btn.classList.add('hidden');
    }

    function filterInsightSkills(term) {
        const q = (term || '').trim().toLowerCase();
        const btn = document.getElementById('btn-clear-insight-skill');
        if (btn) {
            if (q) btn.classList.remove('hidden');
            else btn.classList.add('hidden');
        }
        if (!q) {
            renderSkillsPillsHtml(currentInsightSkillsList);
            return;
        }
        const filtered = currentInsightSkillsList.filter(sk => (sk.name || '').toLowerCase().includes(q));
        renderSkillsPillsHtml(filtered);
    }

    function renderSkillsPillsHtml(skills) {
        const skillsBox = document.getElementById('insight-top-skills');
        if (!skillsBox) return;

        if (!skills || skills.length === 0) {
            skillsBox.innerHTML = `<div class="py-8 px-4 text-center rounded-2xl bg-slate-50 border border-slate-100 text-slate-400 text-xs w-full"><i class="ph-bold ph-magnifying-glass text-xl mb-1 block"></i>ไม่พบทักษะที่ตรงกับคำค้นหา</div>`;
            return;
        }

        skillsBox.innerHTML = skills.map((sk, idx) => {
            const isTop3 = idx < 3;
            const badgeCls = isTop3
                ? 'bg-orange-50 text-[#f15927] border-orange-200/90 hover:bg-orange-100 hover:border-[#f15927] shadow-2xs'
                : 'bg-slate-50 text-[#333333] border-slate-200/80 hover:border-orange-300 hover:text-[#f15927] hover:bg-orange-50/50';
            return `
                <button type="button" onclick="filterBySkillTag('${escapeHtml(sk.name)}')" class="px-3 py-1.5 rounded-xl text-xs font-bold border transition-all flex items-center gap-1.5 cursor-pointer group ${badgeCls}">
                    ${isTop3 ? '<i class="ph-fill ph-sparkle text-[#f15927] text-xs"></i>' : ''}
                    <span>${escapeHtml(sk.name)}</span>
                    <span class="px-1.5 py-0.5 rounded-full text-[10px] font-semibold bg-white/90 text-slate-600 border border-slate-100 group-hover:border-orange-200">${sk.count}</span>
                </button>
            `;
        }).join('');
    }

    // =========================================================================
    // DIRECTORY LISTING, FILTERING & CARDS
    // =========================================================================
    document.addEventListener('keydown', (e) => {
        if (e.key === '/' && document.activeElement.tagName !== 'INPUT' && document.activeElement.tagName !== 'TEXTAREA' && document.activeElement.tagName !== 'SELECT') {
            const searchInput = document.getElementById('filter-search');
            if (searchInput && !document.getElementById('view-alumni-directory')?.classList.contains('hidden')) {
                e.preventDefault();
                searchInput.focus();
                searchInput.select();
            }
        }
    });

    function debounceLoadAlumni() {
        const searchVal = document.getElementById('filter-search')?.value.trim() || '';
        const btnClear = document.getElementById('btn-clear-search');
        if (btnClear) {
            if (searchVal !== '') btnClear.classList.remove('hidden');
            else btnClear.classList.add('hidden');
        }
        clearTimeout(searchTimer);
        searchTimer = setTimeout(() => {
            loadAlumniDirectory(1);
        }, 300);
    }

    function clearSearchBox() {
        document.getElementById('filter-search').value = '';
        document.getElementById('btn-clear-search').classList.add('hidden');
        loadAlumniDirectory(1);
    }

    function toggleQuickChip(chip) {
        const statusSelect = document.getElementById('filter-work-status');
        if (statusSelect) {
            statusSelect.value = (chip === 'all') ? '' : chip;
        }
        loadAlumniDirectory(1);
    }

    function updateActiveFilterTray() {
        const tray = document.getElementById('active-filters-tray');
        const list = document.getElementById('active-filters-list');
        if (!tray || !list) return;

        const badges = [];

        const search = document.getElementById('filter-search')?.value.trim();
        if (search) {
            badges.push({ key: 'search', label: `ค้นหา: "${search}"`, icon: 'ph-magnifying-glass' });
        }

        const majorSelect = document.getElementById('filter-major');
        if (majorSelect && majorSelect.value) {
            badges.push({ key: 'major', label: majorSelect.value, icon: 'ph-graduation-cap' });
        }

        const careerSelect = document.getElementById('filter-career-field');
        if (careerSelect && careerSelect.value) {
            const text = careerSelect.selectedOptions[0]?.text || careerSelect.value;
            badges.push({ key: 'career', label: text, icon: 'ph-briefcase' });
        }

        const statusSelect = document.getElementById('filter-work-status');
        if (statusSelect && statusSelect.value) {
            const text = statusSelect.selectedOptions[0]?.text || statusSelect.value;
            badges.push({ key: 'status', label: `สถานะ/บทบาท: ${text}`, icon: 'ph-user-check' });
        }

        const provSelect = document.getElementById('filter-province');
        if (provSelect && provSelect.value) {
            badges.push({ key: 'province', label: provSelect.value, icon: 'ph-map-pin' });
        }

        const batchSelect = document.getElementById('filter-batch-gen');
        if (batchSelect && batchSelect.value) {
            badges.push({ key: 'batch', label: batchSelect.value, icon: 'ph-identification-badge' });
        }

        const yearSelect = document.getElementById('filter-grad-year');
        if (yearSelect && yearSelect.value) {
            badges.push({ key: 'year', label: `ปีจบ ${yearSelect.value}`, icon: 'ph-calendar-blank' });
        }

        if (activeSkillFilter) {
            badges.push({ key: 'skill', label: `ทักษะ: ${activeSkillFilter}`, icon: 'ph-cpu' });
        }

        if (badges.length === 0) {
            tray.classList.add('hidden');
            tray.classList.remove('flex');
            list.innerHTML = '';
        } else {
            tray.classList.remove('hidden');
            tray.classList.add('flex');
            list.innerHTML = badges.map(b => `
                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-50 border border-orange-200/90 text-orange-950 text-xs font-semibold shadow-2xs">
                    <span>${escapeHtml(b.label)}</span>
                    <button type="button" onclick="removeSingleFilter('${b.key}')" class="text-orange-400 hover:text-orange-800 ml-0.5 p-0.5 rounded cursor-pointer" title="ลบตัวกรองนี้">
                        <i class="ph-bold ph-x text-[10px]"></i>
                    </button>
                </span>
            `).join('');
        }
    }

    function removeSingleFilter(key) {
        if (key === 'search') {
            document.getElementById('filter-search').value = '';
            document.getElementById('btn-clear-search')?.classList.add('hidden');
        } else if (key === 'major') {
            document.getElementById('filter-major').value = '';
        } else if (key === 'career') {
            document.getElementById('filter-career-field').value = '';
        } else if (key === 'status' || key === 'chip') {
            document.getElementById('filter-work-status').value = '';
        } else if (key === 'province') {
            document.getElementById('filter-province').value = '';
        } else if (key === 'batch') {
            const b = document.getElementById('filter-batch-gen');
            if (b) b.value = '';
        } else if (key === 'year') {
            document.getElementById('filter-grad-year').value = '';
        } else if (key === 'skill') {
            activeSkillFilter = '';
            if (cachedInsights && cachedInsights.top_skills) {
                renderPopularSkillsBar(cachedInsights.top_skills);
            }
        }
        loadAlumniDirectory(1);
    }

    function resetAlumniFilters() {
        document.getElementById('filter-search').value = '';
        document.getElementById('btn-clear-search')?.classList.add('hidden');
        document.getElementById('filter-major').value = '';
        document.getElementById('filter-career-field').value = '';
        const batchEl = document.getElementById('filter-batch-gen');
        if (batchEl) batchEl.value = '';
        document.getElementById('filter-work-status').value = '';
        document.getElementById('filter-grad-year').value = '';
        document.getElementById('filter-province').value = '';
        document.getElementById('filter-sort-by').value = 'recommended';
        activeSkillFilter = '';
        if (cachedInsights && cachedInsights.top_skills) {
            renderPopularSkillsBar(cachedInsights.top_skills);
        }
        loadAlumniDirectory(1);
    }

    async function loadAlumniDirectory(page = 1) {
        currentPage = page;
        const search = document.getElementById('filter-search')?.value.trim() || '';
        const major = document.getElementById('filter-major')?.value || '';
        const careerField = document.getElementById('filter-career-field')?.value || '';
        const batchGen = document.getElementById('filter-batch-gen')?.value || '';
        const gradYear = document.getElementById('filter-grad-year')?.value || '';
        const workProvince = document.getElementById('filter-province')?.value || '';
        const sortBy = document.getElementById('filter-sort-by')?.value || 'recommended';

        const rawStatus = document.getElementById('filter-work-status')?.value || '';
        let workStatus = rawStatus;
        let canMentor = null;
        let canSpeaker = null;
        let hasVacancy = null;
        let workMode = '';

        if (rawStatus === 'mentor') {
            canMentor = '1';
            workStatus = '';
        } else if (rawStatus === 'speaker') {
            canSpeaker = '1';
            workStatus = '';
        } else if (rawStatus === 'vacancy') {
            hasVacancy = '1';
            workStatus = '';
        } else if (rawStatus === 'flexible') {
            workMode = 'flexible';
            workStatus = '';
        }

        const params = new URLSearchParams({
            action: 'getAlumniList',
            page: page,
            limit: 12,
            search: search,
            major: major,
            career_field: careerField,
            batch_gen: batchGen,
            work_status: workStatus,
            grad_year: gradYear,
            work_province: workProvince,
            sort_by: sortBy,
            skill: activeSkillFilter
        });

        if (canMentor) params.set('can_mentor', '1');
        if (canSpeaker) params.set('can_speaker', '1');
        if (hasVacancy) params.set('has_job_vacancy', '1');
        if (workMode) params.set('work_mode', workMode);

        try {
            const res = await fetch(`${API_URL}?${params.toString()}`);
            const json = await res.json();

            if (!json.success) {
                throw new Error(json.message || 'ไม่สามารถโหลดข้อมูลได้');
            }

            cachedAlumniList = json.data || [];
            renderAlumniCards(cachedAlumniList);
            renderPagination(json.page, json.total_pages, json.total);

            const summaryEl = document.getElementById('alumni-result-summary');
            if (summaryEl) {
                summaryEl.innerHTML = `พบข้อมูลศิษย์เก่า <span class="text-slate-900 font-bold">${(json.total || 0).toLocaleString()}</span> คน`;
            }
            const badgeEl = document.getElementById('alumni-result-summary-badge');
            if (badgeEl) {
                badgeEl.textContent = `${(json.total || 0).toLocaleString()} คน`;
            }
            updateActiveFilterTray();
        } catch (e) {
            console.error(e);
            document.getElementById('alumni-grid-container').innerHTML = `
                    <div class="col-span-full bg-white rounded-3xl p-12 text-center border border-slate-200">
                        <i class="ph-duotone ph-warning-circle text-4xl text-rose-500 mb-2"></i>
                        <p class="text-slate-600 font-medium">เกิดข้อผิดพลาดในการโหลดข้อมูลทำเนียบศิษย์เก่า</p>
                    </div>
                `;
        }
    }

    function renderAlumniCards(list) {
        const container = document.getElementById('alumni-grid-container');
        if (!list || list.length === 0) {
            container.innerHTML = `
                    <div class="col-span-full bg-white rounded-3xl p-12 sm:p-16 text-center border border-slate-200/80 shadow-sm">
                        <div class="w-16 h-16 sm:w-20 sm:h-20 rounded-full bg-orange-50 border border-orange-200/60 text-[#f15927] flex items-center justify-center mx-auto mb-4 shadow-xs">
                            <i class="ph-duotone ph-users-three text-3xl sm:text-4xl text-[#f15927]"></i>
                        </div>
                        <h3 class="text-lg font-bold text-slate-900 mb-1">ยังไม่มีข้อมูลศิษย์เก่าในเงื่อนไขที่ค้นหา</h3>
                        <p class="text-slate-500 text-sm max-w-md mx-auto mb-6">
                            ${(window.isAlumniRegActive || window.isAdminPreview)
                    ? 'หากคุณเป็นศิษย์เก่าคณะเทคโนโลยีดิจิทัล มาร่วมลงทะเบียนเป็นคนแรกๆ ของรุ่นเพื่อสร้างเครือข่ายที่เข้มแข็งกันครับ!'
                    : 'ลองปรับคำค้นหา หรือล้างตัวกรองเพื่อดูรายชื่อศิษย์เก่าทั้งหมดในระบบครับ'}
                        </p>
                        <div class="flex flex-wrap items-center justify-center gap-3">
                            <button type="button" onclick="resetAlumniFilters()" class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-all active:scale-95 cursor-pointer inline-flex items-center gap-1.5 whitespace-nowrap">
                                <i class="ph-bold ph-arrow-counter-clockwise text-xs"></i>
                                <span>ล้างตัวกรองทั้งหมด</span>
                            </button>
                            ${(window.isAlumniRegActive || window.isAdminPreview) ? `
                            <button type="button" onclick="switchAlumniMode('register')" class="px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-xs shadow-md shadow-orange-500/25 active:scale-95 transition-all inline-flex items-center gap-2 cursor-pointer whitespace-nowrap">
                                <i class="ph-bold ph-user-plus text-sm"></i>
                                <span>ลงทะเบียนศิษย์เก่า</span>
                            </button>` : ''}
                        </div>
                    </div>
                `;
            return;
        }

        if (directoryViewMode === 'list') {
            container.innerHTML = list.map((item, idx) => renderCompactListRow(item, idx)).join('');
        } else {
            container.innerHTML = list.map((item, idx) => renderGridCard(item, idx)).join('');
        }
    }

    function renderGridCard(item, idx) {
        const prefix = item.prefix ? `${item.prefix}` : '';
        const fullName = `${prefix}${item.first_name || ''} ${item.last_name || ''}`.trim();
        const nickname = item.nickname ? `(${item.nickname})` : '';
        const isMentor = Number(item.can_mentor) === 1;
        const isSpeaker = Number(item.can_speaker) === 1;
        const hasVacancy = Number(item.has_job_vacancy) === 1;
        const roleMeta = getAlumniRoleMeta(item.alumni_role);

        const statuses = (item.work_status || 'employed').split(',').map(s => s.trim()).filter(Boolean);
        const statusBadgesHtml = statuses.slice(0, 2).map(st => {
            const info = WORK_STATUS_LABELS[st] || WORK_STATUS_LABELS['employed'];
            return `<span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${info.badge}"><i class="ph-bold ${info.icon}"></i> ${info.text}</span>`;
        }).join(' ');

        const cfKey = item.inferred_career_field || item.career_field || 'other';
        const cfMeta = CAREER_FIELD_LABELS[cfKey] || CAREER_FIELD_LABELS.other;
        const wmMeta = item.work_mode && WORK_MODE_LABELS[item.work_mode] ? WORK_MODE_LABELS[item.work_mode] : null;

        const avatarSrc = item.display_image ? `uploads/profiles/${escapeHtml(item.display_image)}` : '';
        const initials = ((item.first_name || 'D').charAt(0)).toUpperCase();

        const skillsArr = item.skills
            ? item.skills.split(',').map(s => s.trim()).filter(Boolean).slice(0, 4)
            : [];

        return `
                <div class="alumni-card bg-white rounded-3xl border ${roleMeta ? roleMeta.cardBorder + ' mentor-glow' : (isMentor ? 'border-amber-300/80 mentor-glow' : 'border-slate-200/80')} p-5 sm:p-6 flex flex-col justify-between relative overflow-hidden">
                    <!-- Top Ribbon Badges -->
                    <div class="flex items-center justify-between gap-1.5 mb-4 flex-wrap">
                        <div class="flex flex-wrap items-center gap-1">
                            ${roleMeta ? `
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold border ${roleMeta.badge}">
                                    <i class="ph-fill ${roleMeta.icon}"></i> ${escapeHtml(roleMeta.text)}
                                </span>
                            ` : ''}
                            ${statusBadgesHtml}
                        </div>
                        <div class="flex items-center gap-1">
                            ${isMentor ? `
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#f15927] text-white shadow-xs" title="ยินดีให้คำปรึกษารุ่นน้อง">
                                    <i class="ph-fill ph-hand-heart"></i> Mentor
                                </span>
                            ` : ''}
                            ${isSpeaker ? `
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#333333] text-white shadow-xs" title="ยินดีเป็นวิทยากรพิเศษ">
                                    <i class="ph-fill ph-microphone-stage text-[#f15927]"></i> Speaker
                                </span>
                            ` : ''}
                            ${hasVacancy ? `
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-purple-600 text-white shadow-xs">
                                    <i class="ph-fill ph-megaphone"></i> มีงานว่าง
                                </span>
                            ` : ''}
                        </div>
                    </div>

                    <!-- Avatar & Name -->
                    <div>
                        <div class="flex items-start gap-3.5 mb-4">
                            <div class="w-16 h-16 rounded-2xl alumni-avatar-bg text-white flex items-center justify-center font-black text-2xl shrink-0 overflow-hidden shadow-md shadow-[#f15927]/20 border border-white/40 relative">
                                ${avatarSrc
                ? `<img src="${avatarSrc}" alt="${escapeHtml(fullName)}" class="w-full h-full object-cover" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                       <span style="display:none" class="w-full h-full items-center justify-center font-black text-2xl">${escapeHtml(initials)}</span>`
                : `<span class="w-full h-full flex items-center justify-center font-black text-2xl">${escapeHtml(initials)}</span>`
            }
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <h3 onclick="openAlumniDetailModal(${idx})" class="cursor-pointer font-bold text-[#333333] hover:text-[#f15927] transition-colors text-base leading-snug truncate">
                                        ${escapeHtml(fullName)}
                                    </h3>
                                    <i class="ph-fill ph-seal-check text-emerald-500 text-sm shrink-0" title="ยืนยันตัวตนแล้ว"></i>
                                </div>
                                ${nickname ? `<div class="text-xs font-medium text-slate-500">${escapeHtml(nickname)}</div>` : ''}
                                <p class="text-xs text-[#f15927] font-semibold mt-0.5 truncate">
                                    ${escapeHtml(item.major || 'คณะเทคโนโลยีดิจิทัล')}
                                </p>
                                <div class="flex items-center gap-1.5 mt-1 flex-wrap">
                                    ${item.batch_gen ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#333333] text-[10px] font-bold">${escapeHtml(item.batch_gen)}</span>` : ''}
                                    ${item.grad_year ? `<span class="px-2 py-0.5 rounded-md bg-orange-50 text-[#f15927] border border-orange-200/60 text-[10px] font-bold">จบ พ.ศ. ${escapeHtml(item.grad_year)}</span>` : ''}
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-500 text-[10px] font-medium">${escapeHtml(item.program_type || 'ภาคปกติ')}</span>
                                </div>
                                ${item.higher_education ? `
                                    <div class="mt-1.5">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200/70 text-[10px] font-semibold truncate max-w-full" title="${escapeHtml(item.higher_education)}">
                                            <i class="ph-bold ph-graduation-cap shrink-0"></i> <span class="truncate">${escapeHtml(item.higher_education)}</span>
                                        </span>
                                    </div>
                                ` : ''}
                            </div>
                        </div>

                        <!-- Career Info Box -->
                        <div class="bg-slate-50/90 rounded-2xl p-3.5 border border-slate-100 mb-3.5 space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-md border ${cfMeta.badge}">
                                    <i class="ph-bold ${cfMeta.icon}"></i> ${cfMeta.text}
                                </span>
                                ${wmMeta ? `<span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-md ${wmMeta.cls}"><i class="ph-bold ${wmMeta.icon}"></i> ${wmMeta.text}</span>` : ''}
                            </div>
                            ${statuses.includes('looking') ? `
                                <div class="flex items-center gap-2 text-xs font-bold text-amber-800 pt-0.5">
                                    <i class="ph-fill ph-magnifying-glass text-[#f15927] text-sm shrink-0"></i>
                                    <span class="truncate"><span class="text-amber-600 font-semibold text-[10px]">สนใจ:</span> ${escapeHtml(item.position || 'สายงานดิจิทัล / ไอที')}</span>
                                </div>
                                <div class="flex items-center gap-1.5 text-xs text-amber-700 font-medium">
                                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-lg bg-amber-50 border border-amber-200/70 text-[11px] truncate">
                                        <i class="ph-fill ph-sparkle text-amber-500"></i> พร้อมเริ่มงานทันที / เปิดรับโอกาส
                                    </span>
                                </div>
                            ` : statuses.includes('study') ? `
                                <div class="flex items-center gap-2 text-xs font-bold text-indigo-800 pt-0.5">
                                    <i class="ph-fill ph-graduation-cap text-indigo-600 text-sm shrink-0"></i>
                                    <span class="truncate"><span class="text-indigo-600 font-semibold text-[10px]">ศึกษาต่อ:</span> ${escapeHtml(item.position || 'ระดับบัณฑิตศึกษา')}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-600">
                                    <i class="ph-fill ph-buildings text-indigo-400 text-sm shrink-0"></i>
                                    <span class="truncate">${escapeHtml(item.company || 'สถาบันการศึกษา')}</span>
                                </div>
                            ` : statuses.includes('freelance') ? `
                                <div class="flex items-center gap-2 text-xs font-bold text-emerald-800 pt-0.5">
                                    <i class="ph-fill ph-laptop text-emerald-600 text-sm shrink-0"></i>
                                    <span class="truncate"><span class="text-emerald-600 font-semibold text-[10px]">ฟรีแลนซ์:</span> ${escapeHtml(item.position || 'รับงานอิสระ')}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-600">
                                    <i class="ph-fill ph-briefcase text-emerald-500 text-sm shrink-0"></i>
                                    <span class="truncate">${escapeHtml(item.company || 'รับงานอิสระ / ตามสัญญา')}</span>
                                </div>
                            ` : statuses.includes('business') ? `
                                <div class="flex items-center gap-2 text-xs font-bold text-purple-800 pt-0.5">
                                    <i class="ph-fill ph-storefront text-purple-600 text-sm shrink-0"></i>
                                    <span class="truncate">${escapeHtml(item.position || 'เจ้าของกิจการ')}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-600">
                                    <i class="ph-fill ph-buildings text-purple-400 text-sm shrink-0"></i>
                                    <span class="truncate">${escapeHtml(item.company || 'กิจการส่วนตัว')}</span>
                                </div>
                            ` : `
                                <div class="flex items-center gap-2 text-xs font-bold text-[#333333] pt-0.5">
                                    <i class="ph-fill ph-identification-badge text-[#f15927] text-sm shrink-0"></i>
                                    <span class="truncate">${escapeHtml(item.position || 'ไม่ระบุตำแหน่ง')}</span>
                                </div>
                                <div class="flex items-center gap-2 text-xs text-slate-600">
                                    <i class="ph-fill ph-buildings text-slate-400 text-sm shrink-0"></i>
                                    <span class="truncate">${escapeHtml(item.company || 'ไม่ระบุสถานที่ทำงาน')}</span>
                                </div>
                            `}
                            ${(item.work_province || item.experience_years) ? `
                                <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500 pt-0.5">
                                    <div class="flex items-center gap-1.5 truncate">
                                        ${item.work_province ? `<span class="inline-flex items-center gap-1"><i class="ph-fill ph-map-pin text-[#f15927]"></i> ${statuses.includes('looking') ? 'พื้นที่สะดวก: ' : ''}${escapeHtml(item.work_province)}</span>` : ''}
                                        ${item.experience_years ? `<span class="text-slate-400">• ${escapeHtml(item.experience_years)}</span>` : ''}
                                    </div>
                                </div>
                            ` : ''}
                        </div>

                        <!-- Skills Tags (Clickable) -->
                        ${skillsArr.length > 0 ? `
                            <div class="flex flex-wrap gap-1.5 mb-3">
                                ${skillsArr.map(sk => `
                                    <button type="button" onclick="filterBySkillTag('${escapeHtml(sk)}')" class="px-2.5 py-0.5 rounded-lg bg-slate-50 hover:bg-orange-50 text-[#333333] hover:text-[#f15927] border border-slate-200/80 hover:border-orange-300 text-[11px] font-medium transition-colors">
                                        ${escapeHtml(sk)}
                                    </button>
                                `).join('')}
                            </div>
                        ` : ''}

                        <!-- Inspirational Quote Preview (Clean, warm, relaxing on the eyes) -->
                        ${item.alumni_quote ? `
                            <div class="text-xs text-slate-700 italic bg-orange-50/60 rounded-xl p-3 border-l-2 border-[#f15927] mb-3 line-clamp-2 flex items-start gap-2">
                                <i class="ph-fill ph-quotes text-[#f15927] text-sm shrink-0 mt-0.5"></i>
                                <span class="leading-relaxed">“${escapeHtml(item.alumni_quote)}”</span>
                            </div>
                        ` : ''}
                    </div>

                    <!-- Card Footer Action -->
                    <div class="pt-3 border-t border-slate-100 flex items-center justify-between gap-2 mt-1">
                        <div class="flex items-center gap-1.5">
                            ${sanitizeHttpUrl(item.social_linkedin, true) ? `<a href="${escapeHtml(sanitizeHttpUrl(item.social_linkedin, true))}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-sky-50 hover:bg-[#0a66c2] text-[#0a66c2] hover:text-white flex items-center justify-center transition-all shadow-2xs" title="LinkedIn Profile"><i class="ph-bold ph-linkedin-logo text-base leading-none"></i></a>` : ''}
                            ${item.contact_email ? `<a href="mailto:${escapeHtml(item.contact_email)}" class="w-8 h-8 rounded-lg bg-orange-50 hover:bg-[#f15927] text-[#f15927] hover:text-white flex items-center justify-center transition-all shadow-2xs" title="ส่งอีเมลติดต่อ: ${escapeHtml(item.contact_email)}"><i class="ph-bold ph-envelope-simple text-base leading-none"></i></a>` : ''}
                            ${sanitizeHttpUrl(item.portfolio_url, true) ? `<a href="${escapeHtml(sanitizeHttpUrl(item.portfolio_url, true))}" target="_blank" rel="noopener noreferrer" class="w-8 h-8 rounded-lg bg-slate-100 hover:bg-slate-200 text-[#333333] flex items-center justify-center transition-all shadow-2xs" title="Portfolio / เว็บไซต์ผลงาน"><i class="ph-bold ph-globe text-base leading-none"></i></a>` : ''}
                        </div>
                        <button type="button" onclick="openAlumniDetailModal(${idx})" class="px-3.5 py-2 rounded-xl bg-[#333333] hover:bg-[#f15927] text-white text-xs font-bold transition-all shadow-sm flex items-center gap-1.5">
                            <span>ดูโปรไฟล์เต็ม</span>
                            <i class="ph-bold ph-caret-right text-xs leading-none"></i>
                        </button>
                    </div>
                </div>
            `;
    }

    function renderCompactListRow(item, idx) {
        const prefix = item.prefix ? `${item.prefix}` : '';
        const fullName = `${prefix}${item.first_name || ''} ${item.last_name || ''}`.trim();
        const nickname = item.nickname ? `(${item.nickname})` : '';
        const isMentor = Number(item.can_mentor) === 1;
        const isSpeaker = Number(item.can_speaker) === 1;
        const hasVacancy = Number(item.has_job_vacancy) === 1;
        const roleMeta = getAlumniRoleMeta(item.alumni_role);
        const avatarSrc = item.display_image ? `uploads/profiles/${escapeHtml(item.display_image)}` : '';
        const initials = ((item.first_name || 'D').charAt(0)).toUpperCase();
        const cfKey = item.inferred_career_field || item.career_field || 'other';
        const cfMeta = CAREER_FIELD_LABELS[cfKey] || CAREER_FIELD_LABELS.other;
        const wmMeta = item.work_mode && WORK_MODE_LABELS[item.work_mode] ? WORK_MODE_LABELS[item.work_mode] : null;
        const statuses = (item.work_status || 'employed').split(',').map(s => s.trim()).filter(Boolean);

        const skillsArr = item.skills
            ? item.skills.split(',').map(s => s.trim()).filter(Boolean)
            : [];

        return `
                <div onclick="openAlumniDetailModal(${idx})" class="group cursor-pointer bg-white hover:bg-orange-50/20 rounded-2xl sm:rounded-3xl border ${roleMeta ? roleMeta.cardBorder + ' mentor-glow' : (isMentor ? 'border-amber-300/80 mentor-glow' : 'border-slate-200/80')} hover:border-orange-300 p-4 sm:p-5 xl:px-6 2xl:px-7 transition-all duration-200 shadow-2xs hover:shadow-md flex flex-col lg:flex-row lg:items-center justify-between gap-3.5 sm:gap-4 xl:gap-6">
                    <!-- Left Section: Avatar + Identity + Academic + Career Details -->
                    <div class="flex items-start gap-3.5 sm:gap-4 xl:gap-5 min-w-0 flex-1">
                        <!-- Avatar -->
                        <div class="w-14 h-14 sm:w-16 sm:h-16 xl:w-[68px] xl:h-[68px] rounded-2xl alumni-avatar-bg text-white flex items-center justify-center font-black text-xl sm:text-2xl shrink-0 overflow-hidden shadow-sm shadow-[#f15927]/25 border border-white/50 relative">
                            ${avatarSrc
                ? `<img src="${avatarSrc}" alt="${escapeHtml(fullName)}" class="w-full h-full object-cover" onerror="this.style.display='none';this.nextElementSibling.style.display='flex';">
                                   <span style="display:none" class="w-full h-full items-center justify-center font-black text-xl sm:text-2xl text-white">${escapeHtml(initials)}</span>`
                : `<span class="w-full h-full flex items-center justify-center font-black text-xl sm:text-2xl text-white">${escapeHtml(initials)}</span>`
            }
                        </div>

                        <!-- Info Column -->
                        <div class="min-w-0 flex-1">
                            <!-- Row 1: Name + ThaID + Nickname + Leadership Role Badge + Status Badge -->
                            <div class="flex items-center gap-1.5 sm:gap-2 flex-wrap">
                                ${roleMeta ? `
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] sm:text-[11px] font-bold border ${roleMeta.badge} shrink-0">
                                        <i class="ph-fill ${roleMeta.icon}"></i>
                                        <span>${escapeHtml(roleMeta.text)}</span>
                                    </span>
                                ` : ''}
                                <h3 class="font-bold text-[#333333] group-hover:text-[#f15927] transition-colors text-base sm:text-lg 2xl:text-[19px] leading-snug">
                                    ${escapeHtml(fullName)}
                                </h3>
                                <i class="ph-fill ph-seal-check text-emerald-500 text-sm shrink-0" title="ยืนยันตัวตนแล้ว"></i>
                                ${nickname ? `<span class="text-xs text-slate-500 font-medium">${escapeHtml(nickname)}</span>` : ''}

                                ${statuses.map(st => {
                const stInfo = WORK_STATUS_LABELS[st] || WORK_STATUS_LABELS.employed;
                return `<span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold border ${stInfo.badge}"><i class="ph-bold ${stInfo.icon}"></i> ${stInfo.text}</span>`;
            }).join(' ')}
                            </div>

                            <!-- Row 2: Major & Academic Badges -->
                            <div class="flex items-center gap-1.5 mt-1.5 flex-wrap">
                                <span class="px-2.5 py-0.5 rounded-md bg-orange-50 text-[#f15927] border border-orange-200/60 text-xs font-bold">
                                    ${escapeHtml(item.major || 'คณะเทคโนโลยีดิจิทัล')}
                                </span>
                                ${item.batch_gen ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-[#333333] text-[11px] font-bold">${escapeHtml(item.batch_gen)}</span>` : ''}
                                ${item.grad_year ? `<span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-semibold">จบ พ.ศ. ${escapeHtml(item.grad_year)}</span>` : ''}
                                ${item.program_type ? `<span class="px-2 py-0.5 rounded-md bg-slate-50 text-slate-500 text-[10px] font-medium border border-slate-200/60">${escapeHtml(item.program_type)}</span>` : ''}
                                ${item.higher_education ? `
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-indigo-50 text-indigo-700 border border-indigo-200/60 text-[10px] font-semibold truncate max-w-[200px] sm:max-w-[260px] xl:max-w-[340px]" title="${escapeHtml(item.higher_education)}">
                                        <i class="ph-bold ph-graduation-cap shrink-0"></i>
                                        <span class="truncate">${escapeHtml(item.higher_education)}</span>
                                    </span>
                                ` : ''}
                            </div>

                            <!-- Row 3: Role & Workplace Info (Status-specific) -->
                            <div class="text-xs text-slate-600 mt-2 flex flex-wrap items-center gap-x-2 gap-y-1">
                                ${statuses.includes('looking') ? `
                                    <span class="font-bold text-amber-800"><span class="text-amber-600 text-[11px]">สนใจงาน:</span> ${escapeHtml(item.position || 'สายงานดิจิทัล / ไอที')}</span>
                                    <span class="text-slate-300 hidden sm:inline">•</span>
                                    <span class="text-amber-700 font-bold bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200/80 inline-flex items-center gap-1">
                                        <i class="ph-fill ph-sparkle text-amber-500"></i> พร้อมเริ่มงานทันที
                                    </span>
                                    ${item.work_province ? `<span class="text-slate-500"><i class="ph-fill ph-map-pin text-[#f15927]"></i> พื้นที่สะดวก: จ.${escapeHtml(item.work_province)}</span>` : ''}
                                ` : statuses.includes('study') ? `
                                    <span class="font-bold text-indigo-800"><span class="text-indigo-600 text-[11px]">ศึกษาต่อ:</span> ${escapeHtml(item.position || 'ระดับบัณฑิตศึกษา')}</span>
                                    <span class="text-slate-300 hidden sm:inline">•</span>
                                    <span class="text-slate-700 font-medium">${escapeHtml(item.company || 'สถาบันการศึกษา')}</span>
                                    ${item.work_province ? `<span class="text-slate-500">(จ.${escapeHtml(item.work_province)})</span>` : ''}
                                ` : statuses.includes('freelance') ? `
                                    <span class="font-bold text-emerald-800"><span class="text-emerald-600 text-[11px]">ฟรีแลนซ์:</span> ${escapeHtml(item.position || 'รับงานอิสระ')}</span>
                                    <span class="text-slate-300 hidden sm:inline">•</span>
                                    <span class="text-slate-700 font-medium">${escapeHtml(item.company || 'รับงานอิสระ / ตามสัญญา')}</span>
                                    ${wmMeta ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold ${wmMeta.cls}">${wmMeta.text}</span>` : ''}
                                    ${item.work_province ? `<span class="text-slate-500">(จ.${escapeHtml(item.work_province)})</span>` : ''}
                                ` : statuses.includes('business') ? `
                                    <span class="font-bold text-purple-800"><span class="text-purple-600 text-[11px]">ธุรกิจส่วนตัว:</span> ${escapeHtml(item.position || 'เจ้าของกิจการ')}</span>
                                    <span class="text-slate-300 hidden sm:inline">•</span>
                                    <span class="text-slate-700 font-medium">${escapeHtml(item.company || 'กิจการส่วนตัว')}</span>
                                    ${item.work_province ? `<span class="text-slate-500">(จ.${escapeHtml(item.work_province)})</span>` : ''}
                                ` : `
                                    <span class="font-bold text-[#333333]">${escapeHtml(item.position || 'ไม่ระบุตำแหน่ง')}</span>
                                    <span class="text-slate-300 hidden sm:inline">•</span>
                                    <span class="text-slate-700">${escapeHtml(item.company || 'ไม่ระบุสถานที่ทำงาน')}</span>
                                    ${item.work_province ? `<span class="text-slate-500"><i class="ph-fill ph-map-pin text-[#f15927]"></i> จ.${escapeHtml(item.work_province)}</span>` : ''}
                                    ${wmMeta ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold ${wmMeta.cls}">${wmMeta.text}</span>` : ''}
                                    ${item.experience_years ? `<span class="text-slate-400">• ประสบการณ์ ${escapeHtml(item.experience_years)}</span>` : ''}
                                `}
                            </div>

                            <!-- Row 4: Skills Pills (Clickable) -->
                            ${skillsArr.length > 0 ? `
                                <div class="flex flex-wrap items-center gap-1.5 mt-2.5">
                                    <span class="text-[10px] font-bold text-slate-400 mr-0.5 flex items-center gap-1">
                                        <i class="ph-bold ph-cpu"></i> ทักษะ:
                                    </span>
                                    ${skillsArr.slice(0, 6).map(sk => `
                                        <button type="button" onclick="event.stopPropagation(); filterBySkillTag('${escapeHtml(sk)}')" class="px-2 py-0.5 rounded-md bg-slate-50 hover:bg-orange-50 text-[#333333] hover:text-[#f15927] border border-slate-200/80 hover:border-orange-300 text-[10px] font-medium transition-colors">
                                            ${escapeHtml(sk)}
                                        </button>
                                    `).join('')}
                                    ${skillsArr.length > 6 ? `
                                        <span class="text-[10px] text-slate-400 font-semibold">+${skillsArr.length - 6}</span>
                                    ` : ''}
                                </div>
                            ` : ''}

                            <!-- Row 5: Quote (if available) -->
                            ${item.alumni_quote ? `
                                <div class="text-xs text-slate-600 italic bg-orange-50/50 rounded-xl px-3 py-1.5 border-l-2 border-[#f15927] mt-2.5 line-clamp-1 flex items-center gap-2 max-w-full lg:max-w-xl xl:max-w-2xl 2xl:max-w-4xl">
                                    <i class="ph-fill ph-quotes text-[#f15927] text-xs shrink-0"></i>
                                    <span class="truncate">“${escapeHtml(item.alumni_quote)}”</span>
                                </div>
                            ` : ''}
                        </div>
                    </div>

                    <!-- Right Section: Career Track & Special Badges & Actions (Unified Single Line UX) -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center justify-between lg:justify-end gap-2 sm:gap-3 shrink-0 border-t lg:border-t-0 lg:border-l pt-2.5 lg:pt-0 lg:pl-4 xl:pl-5 border-slate-100">
                        <!-- Badges Group -->
                        <div class="flex flex-wrap items-center gap-1 sm:gap-1.5">
                            <span class="px-2.5 py-1 rounded-lg text-[11px] sm:text-xs font-bold border ${cfMeta.badge} flex items-center gap-1 shrink-0">
                                <i class="ph-bold ${cfMeta.icon}"></i>
                                <span>${cfMeta.text}</span>
                            </span>
                            ${isMentor ? `
                                <span class="px-2.5 py-1 rounded-lg text-[11px] sm:text-xs font-bold bg-[#f15927] text-white flex items-center gap-1 shadow-2xs shrink-0" title="ยินดีให้คำปรึกษารุ่นน้อง">
                                    <i class="ph-fill ph-hand-heart"></i>
                                    <span>Mentor</span>
                                </span>
                            ` : ''}
                            ${isSpeaker ? `
                                <span class="px-2.5 py-1 rounded-lg text-[11px] sm:text-xs font-bold bg-[#333333] text-white flex items-center gap-1 shadow-2xs shrink-0" title="ยินดีเป็นวิทยากรพิเศษ">
                                    <i class="ph-fill ph-microphone-stage text-[#f15927]"></i>
                                    <span>Speaker</span>
                                </span>
                            ` : ''}
                            ${hasVacancy ? `
                                <span class="px-2.5 py-1 rounded-lg text-[11px] sm:text-xs font-bold bg-amber-600 text-white flex items-center gap-1 shadow-2xs shrink-0" title="มีตำแหน่งงานว่าง/รับนักศึกษาฝึกงาน">
                                    <i class="ph-fill ph-megaphone"></i>
                                    <span>มีงานว่าง</span>
                                </span>
                            ` : ''}
                        </div>

                        <!-- Action Buttons Group (Aligned on the Same Line) -->
                        <div class="flex items-center gap-1.5 sm:gap-2 shrink-0">
                            ${sanitizeHttpUrl(item.social_linkedin, true) ? `
                                <a href="${escapeHtml(sanitizeHttpUrl(item.social_linkedin, true))}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" class="w-8 h-8 sm:w-8.5 sm:h-8.5 rounded-xl bg-sky-50 hover:bg-[#0a66c2] text-[#0a66c2] hover:text-white flex items-center justify-center transition-all shadow-2xs border border-sky-200/60" title="LinkedIn Profile">
                                    <i class="ph-bold ph-linkedin-logo text-sm leading-none"></i>
                                </a>
                            ` : ''}
                            ${item.contact_email ? `
                                <a href="mailto:${escapeHtml(item.contact_email)}" onclick="event.stopPropagation()" class="w-8 h-8 sm:w-8.5 sm:h-8.5 rounded-xl bg-orange-50 hover:bg-[#f15927] text-[#f15927] hover:text-white flex items-center justify-center transition-all shadow-2xs border border-orange-200/60" title="ส่งอีเมล: ${escapeHtml(item.contact_email)}">
                                    <i class="ph-bold ph-envelope-simple text-sm leading-none"></i>
                                </a>
                            ` : ''}
                            ${sanitizeHttpUrl(item.portfolio_url, true) ? `
                                <a href="${escapeHtml(sanitizeHttpUrl(item.portfolio_url, true))}" target="_blank" rel="noopener noreferrer" onclick="event.stopPropagation()" class="w-8 h-8 sm:w-8.5 sm:h-8.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-[#333333] flex items-center justify-center transition-all shadow-2xs border border-slate-200/80" title="Portfolio / เว็บไซต์">
                                    <i class="ph-bold ph-globe text-sm leading-none"></i>
                                </a>
                            ` : ''}
                            <button type="button" onclick="event.stopPropagation(); openAlumniDetailModal(${idx})" class="px-3 sm:px-3.5 py-1.5 sm:py-2 rounded-xl bg-[#333333] group-hover:bg-[#f15927] text-white text-xs font-bold flex items-center gap-1.5 shadow-sm transition-all shrink-0 whitespace-nowrap cursor-pointer">
                                <span>ดูโปรไฟล์</span>
                                <i class="ph-bold ph-caret-right text-xs leading-none"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
    }

    function renderPagination(page, totalPages, total) {
        const pagEl = document.getElementById('alumni-pagination');
        if (!pagEl || totalPages <= 1) {
            if (pagEl) pagEl.innerHTML = '';
            return;
        }

        let html = '';
        html += `<button type="button" ${page <= 1 ? 'disabled' : ''} onclick="loadAlumniDirectory(${page - 1})" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold disabled:opacity-40 hover:bg-slate-50 inline-flex items-center gap-1.5"><i class="ph-bold ph-caret-left leading-none"></i> ก่อนหน้า</button>`;

        for (let p = 1; p <= totalPages; p++) {
            if (p === 1 || p === totalPages || Math.abs(p - page) <= 1) {
                const active = p === page ? 'bg-[#f15927] text-white border-[#f15927] shadow-sm' : 'bg-white text-slate-700 border-slate-200 hover:bg-slate-50';
                html += `<button type="button" onclick="loadAlumniDirectory(${p})" class="w-9 h-9 rounded-xl border text-xs font-bold transition-all inline-flex items-center justify-center ${active}">${p}</button>`;
            } else if (Math.abs(p - page) === 2) {
                html += `<span class="text-slate-400 px-1 inline-flex items-center">...</span>`;
            }
        }

        html += `<button type="button" ${page >= totalPages ? 'disabled' : ''} onclick="loadAlumniDirectory(${page + 1})" class="px-3.5 py-2 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold disabled:opacity-40 hover:bg-slate-50 inline-flex items-center gap-1.5">ถัดไป <i class="ph-bold ph-caret-right leading-none"></i></button>`;
        pagEl.innerHTML = html;
    }

    async function openAlumniDetailModalById(alumniId) {
        const idNum = Number(alumniId);
        let idx = cachedAlumniList.findIndex(a => Number(a.id) === idNum);
        if (idx >= 0) {
            openAlumniDetailModal(idx);
            return;
        }
        try {
            // If not currently in cached page, query API for this alumni
            let queryParam = idNum;
            if (cachedInsights && Array.isArray(cachedInsights.leadership_members)) {
                const ldr = cachedInsights.leadership_members.find(l => Number(l.id) === idNum);
                if (ldr && ldr.name) queryParam = ldr.name;
            }
            const res = await fetch(`${API_URL}?action=getAlumniList&page=1&limit=10&search=${encodeURIComponent(queryParam)}`);
            const json = await res.json();
            if (json && json.success && Array.isArray(json.alumni)) {
                const found = json.alumni.find(a => Number(a.id) === idNum) || json.alumni[0];
                if (found) {
                    cachedAlumniList.push(found);
                    openAlumniDetailModal(cachedAlumniList.length - 1);
                    return;
                }
            }
        } catch (e) {
            console.error('Failed to fetch alumni detail by ID:', e);
        }
        switchAlumniMode('directory');
    }

    function openAlumniDetailModal(idx) {
        const item = cachedAlumniList[idx];
        if (!item) return;

        const prefix = item.prefix ? `${item.prefix}` : '';
        const fullName = `${prefix}${item.first_name || ''} ${item.last_name || ''}`.trim();
        const nickname = item.nickname ? `(${item.nickname})` : '';
        const roleMeta = getAlumniRoleMeta(item.alumni_role);
        const statuses = (item.work_status || 'employed').split(',').map(s => s.trim()).filter(Boolean);
        const modalStatusBadges = statuses.map(st => {
            const info = WORK_STATUS_LABELS[st] || WORK_STATUS_LABELS['employed'];
            return `<span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold border ${info.badge}"><i class="ph-bold ${info.icon}"></i> ${info.text}</span>`;
        }).join(' ');

        const cfKey = item.inferred_career_field || item.career_field || 'other';
        const cfMeta = CAREER_FIELD_LABELS[cfKey] || CAREER_FIELD_LABELS.other;
        const wmMeta = item.work_mode && WORK_MODE_LABELS[item.work_mode] ? WORK_MODE_LABELS[item.work_mode] : null;

        const avatarSrc = item.display_image ? `uploads/profiles/${escapeHtml(item.display_image)}` : '';
        const initials = ((item.first_name || 'D').charAt(0)).toUpperCase();
        const skillsArr = item.skills ? item.skills.split(',').map(s => s.trim()).filter(Boolean) : [];
        const mentorTopicsArr = item.mentor_topics ? item.mentor_topics.split(',').map(s => s.trim()).filter(Boolean) : [];

        const body = document.getElementById('alumni-modal-body');
        body.innerHTML = `
                <!-- Modal Top Cover -->
                <div class="p-6 sm:p-7 text-white relative overflow-hidden" style="background-color: #222222; background: linear-gradient(135deg, #262626 0%, #1a1a1a 100%);">
                    <div class="absolute -right-8 -top-8 w-52 h-52 bg-[#f15927]/25 rounded-full blur-3xl pointer-events-none"></div>
                    <button type="button" onclick="closeAlumniDetailModal()" class="absolute top-4 right-4 w-9 h-9 rounded-full bg-white/10 hover:bg-white/25 flex items-center justify-center text-white transition-all z-20">
                        <i class="ph-bold ph-x text-lg"></i>
                    </button>

                    <div class="flex flex-col sm:flex-row items-center sm:items-start gap-4 relative z-10">
                        <div class="w-20 h-20 sm:w-24 sm:h-24 rounded-2xl bg-[#333333] border-2 border-white/20 flex items-center justify-center text-2xl font-bold overflow-hidden shrink-0 shadow-xl">
                            ${avatarSrc
                ? `<img src="${avatarSrc}" alt="${escapeHtml(fullName)}" class="w-full h-full object-cover">`
                : `<div class="w-full h-full bg-[#f15927] text-white flex items-center justify-center text-3xl font-black">${escapeHtml(initials)}</div>`
            }
                        </div>
                        <div class="text-center sm:text-left flex-1 min-w-0">
                            <div class="flex flex-wrap items-center justify-center sm:justify-start gap-1.5 mb-2.5">
                                ${modalStatusBadges}
                                ${Number(item.can_mentor) === 1 ? `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-[#f15927] text-white shadow-sm shadow-[#f15927]/30"><i class="ph-fill ph-hand-heart"></i> พี่เลี้ยง Mentor</span>` : ''}
                                ${Number(item.can_speaker) === 1 ? `<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-white/15 text-white border border-white/25 backdrop-blur-sm"><i class="ph-fill ph-microphone-stage text-amber-300"></i> วิทยากรพิเศษ</span>` : ''}
                            </div>
                            <h3 class="text-xl sm:text-2xl font-black text-white flex items-center justify-center sm:justify-start gap-2 flex-wrap">
                                <span>${escapeHtml(fullName)}</span>
                                ${nickname ? `<span class="text-base font-semibold text-orange-200">(${escapeHtml(nickname)})</span>` : ''}
                                <i class="ph-fill ph-seal-check text-emerald-400 text-xl" title="ยืนยันตัวตนแล้ว"></i>
                            </h3>
                            <p class="text-slate-300 text-xs sm:text-sm font-light mt-1.5 flex flex-wrap items-center justify-center sm:justify-start gap-1.5">
                                <span class="text-orange-400 font-semibold">สาขา${escapeHtml(item.major || 'เทคโนโลยีดิจิทัล')}</span>
                                <span class="text-slate-500">•</span>
                                <span>${escapeHtml(item.program_type || 'ภาคปกติ')}</span>
                                ${item.batch_gen ? `<span class="text-slate-500">•</span><span class="px-2 py-0.5 rounded-md bg-white/10 text-white text-[11px] font-bold">${escapeHtml(item.batch_gen)}</span>` : ''}
                                ${item.grad_year ? `<span class="text-slate-500">•</span><span>สำเร็จการศึกษา พ.ศ. ${escapeHtml(item.grad_year)}</span>` : ''}
                            </p>
                            ${item.higher_education ? `
                                <div class="mt-2.5 flex items-center justify-center sm:justify-start">
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-white/10 text-orange-200 border border-orange-300/30 text-xs font-medium backdrop-blur-sm">
                                        <i class="ph-bold ph-graduation-cap text-orange-400 text-sm"></i>
                                        <span>การศึกษาต่อ: ${escapeHtml(item.higher_education)}</span>
                                    </span>
                                </div>
                            ` : ''}
                        </div>
                    </div>
                </div>

                <!-- Modal Content -->
                <div class="p-6 sm:p-7 space-y-5">
                    <!-- Workplace & Career Card -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 bg-slate-50 rounded-2xl p-4 border border-slate-200/80">
                        <div>
                            <div class="text-[11px] font-bold text-slate-400 uppercase">
                                ${statuses.includes('looking') ? 'ตำแหน่งงาน / สายงานที่สนใจ' :
                statuses.includes('study') ? 'หลักสูตร / สาขาที่ศึกษาต่อ' :
                    statuses.includes('freelance') ? 'สายงานฟรีแลนซ์ / ความเชี่ยวชาญ' :
                        statuses.includes('business') ? 'ตำแหน่งในกิจการ / บทบาท' :
                            'ตำแหน่งงาน / บทบาทปัจจุบัน'}
                            </div>
                            <div class="text-sm font-bold text-[#333333] mt-0.5">${escapeHtml(item.position || (statuses.includes('looking') ? 'สายงานดิจิทัล / ไอที' : '-'))}</div>
                            <div class="mt-1">
                                <span class="inline-flex items-center gap-1 text-[10px] font-bold px-2 py-0.5 rounded-md border ${cfMeta.badge}">
                                    <i class="ph-bold ${cfMeta.icon}"></i> ${cfMeta.text}
                                </span>
                            </div>
                        </div>
                        <div>
                            <div class="text-[11px] font-bold text-slate-400 uppercase">
                                ${statuses.includes('looking') ? 'สถานะความพร้อมร่วมงาน' :
                statuses.includes('study') ? 'สถาบันการศึกษา / มหาวิทยาลัย' :
                    statuses.includes('freelance') ? 'สตูดิโอ / ช่องทางรับงาน' :
                        statuses.includes('business') ? 'ชื่อธุรกิจ / ร้านค้า / แบรนด์' :
                            'สถานที่ทำงาน / องค์กร'}
                            </div>
                            <div class="text-sm font-bold text-[#333333] mt-0.5">
                                ${statuses.includes('looking') ? `
                                    <span class="inline-flex items-center gap-1.5 text-amber-700 font-bold bg-amber-100/70 px-2.5 py-0.5 rounded-lg border border-amber-300/60 text-xs">
                                        <i class="ph-fill ph-sparkle text-amber-500"></i> พร้อมเริ่มงานทันที (Available Now)
                                    </span>
                                ` : escapeHtml(item.company || (statuses.includes('freelance') ? 'รับงานอิสระ' : '-'))}
                            </div>
                            <div class="text-xs text-slate-500 mt-1 flex flex-wrap items-center gap-1.5">
                                ${item.work_province ? `<span><i class="ph-fill ph-map-pin text-rose-500"></i> ${statuses.includes('looking') ? 'พื้นที่สะดวก: ' : ''}จ.${escapeHtml(item.work_province)}</span>` : ''}
                                ${wmMeta ? `<span class="px-2 py-0.5 rounded text-[10px] font-bold ${wmMeta.cls}">${wmMeta.text}</span>` : ''}
                                ${item.experience_years ? `<span class="text-slate-400">• ประสบการณ์ ${escapeHtml(item.experience_years)}</span>` : ''}
                            </div>
                        </div>
                    </div>

                    <!-- Mentorship & Speaker Info -->
                    ${(Number(item.can_mentor) === 1 || Number(item.can_speaker) === 1) ? `
                        <div class="bg-orange-50/60 border border-orange-200/80 rounded-2xl p-4 space-y-2.5">
                            <div class="flex items-center justify-between gap-2 flex-wrap">
                                <div class="text-xs font-bold text-[#f15927] flex items-center gap-1.5">
                                    <i class="ph-fill ph-hand-heart text-base text-[#f15927]"></i>
                                    <span>การสนับสนุนเครือข่ายรุ่นพี่ช่วยรุ่นน้อง</span>
                                </div>
                                ${Number(item.can_mentor) === 1 ? `
                                    <button type="button" onclick="openMentorshipRequestModal(${idx})" class="px-3.5 py-1.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-sm shadow-[#f15927]/25 transition-all flex items-center gap-1.5">
                                        <i class="ph-bold ph-paper-plane-tilt"></i>
                                        <span>ขอคำปรึกษาจากรุ่นพี่</span>
                                    </button>
                                ` : ''}
                            </div>
                            ${mentorTopicsArr.length > 0 ? `
                                <div class="flex flex-wrap gap-1.5 pt-1">
                                    ${mentorTopicsArr.map(mt => `<span class="px-2.5 py-1 rounded-lg bg-white border border-orange-200 text-[#333333] text-xs font-semibold"><i class="ph-bold ph-check text-[#f15927] mr-1"></i>${escapeHtml(mt)}</span>`).join('')}
                                </div>
                            ` : `<p class="text-xs text-slate-700">ยินดีให้คำปรึกษาแนะแนวการเรียน การฝึกงาน และการทำงานแก่น้องๆ</p>`}
                            ${Number(item.can_speaker) === 1 ? `
                                <div class="text-xs font-semibold text-[#333333] pt-1 flex items-center gap-1.5">
                                    <i class="ph-fill ph-microphone-stage text-[#333333]"></i>
                                    <span>ยินดีเป็นวิทยากรพิเศษ / ร่วมแชร์ประสบการณ์ในกิจกรรมของคณะ</span>
                                </div>
                            ` : ''}
                        </div>
                    ` : ''}

                    <!-- Job Vacancy Box -->
                    ${Number(item.has_job_vacancy) === 1 ? `
                        <div class="bg-amber-50/70 border border-amber-200 rounded-2xl p-4">
                            <div class="flex items-center justify-between gap-2 mb-1.5 flex-wrap">
                                <div class="text-xs font-bold text-amber-800 flex items-center gap-1.5">
                                    <i class="ph-fill ph-megaphone text-base text-amber-600"></i>
                                    <span>ข้อมูลตำแหน่งงานว่าง / รับนักศึกษาฝึกงานสหกิจศึกษา</span>
                                </div>
                                <a href="jobs.php?search=${encodeURIComponent(item.company || '')}" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-xl bg-orange-600 hover:bg-orange-500 text-white text-[11px] font-bold shadow-xs transition-all flex items-center gap-1">
                                    <i class="ph-bold ph-briefcase"></i>
                                    <span>ค้นหาในบอร์ดงาน &raquo;</span>
                                </a>
                            </div>
                            <p class="text-xs sm:text-sm text-amber-950 leading-relaxed">${escapeHtml(item.job_vacancy_detail || 'องค์กรกำลังเปิดรับสมัครงานหรือนักศึกษาฝึกงาน สามารถติดต่อสอบถามรุ่นพี่ได้โดยตรง')}</p>
                        </div>
                    ` : ''}

                    <!-- Skills & Achievements -->
                    ${skillsArr.length > 0 ? `
                        <div>
                            <div class="text-xs font-bold text-slate-400 uppercase mb-2">ทักษะและความเชี่ยวชาญ (Skills & Tech Stack)</div>
                            <div class="flex flex-wrap gap-1.5">
                                ${skillsArr.map(sk => `<span class="px-3 py-1 rounded-xl bg-slate-50 text-[#333333] border border-slate-200 text-xs font-semibold">${escapeHtml(sk)}</span>`).join('')}
                            </div>
                        </div>
                    ` : ''}

                    ${item.achievements ? `
                        <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80">
                            <div class="text-xs font-bold text-[#333333] flex items-center gap-1.5 mb-1">
                                <i class="ph-fill ph-trophy text-amber-500"></i> ผลงานเด่น / รางวัล / ใบรับรองวิชาชีพ
                            </div>
                            <p class="text-xs sm:text-sm text-slate-600">${escapeHtml(item.achievements)}</p>
                        </div>
                    ` : ''}

                    <!-- Quote -->
                    ${item.alumni_quote ? `
                        <div class="bg-amber-50/70 border border-amber-200/80 rounded-2xl p-4">
                            <div class="text-xs font-bold text-amber-800 mb-1 flex items-center gap-1.5">
                                <i class="ph-fill ph-quotes text-[#f15927]"></i> ข้อความฝากถึงน้องๆ คณะเทคโนโลยีดิจิทัล
                            </div>
                            <p class="text-sm text-slate-700 italic leading-relaxed">"${escapeHtml(item.alumni_quote)}"</p>
                        </div>
                    ` : ''}

                    <!-- Portfolio Online (if available) -->
                    ${sanitizeHttpUrl(item.portfolio_url, true) ? `
                        <div class="p-3.5 rounded-2xl bg-orange-50/40 border border-orange-200/70 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <div class="w-9 h-9 rounded-xl bg-[#f15927]/10 text-[#f15927] flex items-center justify-center shrink-0">
                                    <i class="ph-bold ph-globe text-lg"></i>
                                </div>
                                <div class="min-w-0">
                                    <div class="text-[11px] font-bold text-[#333333]">แฟ้มสะสมงาน / ผลงานออนไลน์ (Portfolio)</div>
                                    <div class="text-xs text-slate-500 truncate">${escapeHtml(item.portfolio_url)}</div>
                                </div>
                            </div>
                            <a href="${escapeHtml(sanitizeHttpUrl(item.portfolio_url, true))}" target="_blank" rel="noopener noreferrer" class="px-3.5 py-1.5 rounded-xl bg-white hover:bg-[#f15927] text-[#f15927] hover:text-white border border-orange-200 text-xs font-bold transition-all shadow-2xs flex items-center justify-center gap-1.5 shrink-0">
                                <span>เปิดดูผลงาน</span>
                                <i class="ph-bold ph-arrow-up-right"></i>
                            </a>
                        </div>
                    ` : ''}

                    <!-- ช่องทางการติดต่อ & เครือข่าย (แสดงเฉพาะ E-mail เพื่อความเป็นส่วนตัว PDPA) -->
                    <div class="pt-3 border-t border-slate-100">
                        <div class="flex items-center justify-between mb-2.5">
                            <div class="text-xs font-bold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="ph-bold ph-shield-check text-emerald-600 text-sm"></i>
                                <span>ช่องทางการติดต่อ & เครือข่าย</span>
                            </div>
                            <span class="text-[10px] text-slate-400 flex items-center gap-1">
                                <i class="ph-fill ph-lock-key text-slate-400"></i> คุ้มครองความเป็นส่วนตัว (PDPA)
                            </span>
                        </div>
                        <div>
                            ${sanitizeHttpUrl(item.social_linkedin, true) ? `
                                <div class="p-3.5 sm:p-4 rounded-2xl bg-sky-50/70 border border-sky-200/90 shadow-2xs mb-3 transition-all hover:border-sky-300">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-11 h-11 rounded-2xl bg-[#0a66c2] text-white flex items-center justify-center text-xl shrink-0 shadow-sm shadow-[#0a66c2]/25">
                                                <i class="ph-fill ph-linkedin-logo"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-[11px] font-medium text-slate-500 flex items-center gap-1.5">
                                                    <span>LinkedIn (Professional Networking)</span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-sky-100 text-[#0a66c2]">เครือข่ายวิชาชีพ</span>
                                                </div>
                                                <div class="text-xs sm:text-sm font-bold text-[#333333] truncate mt-0.5" title="${escapeHtml(item.social_linkedin)}">
                                                    ${escapeHtml(item.social_linkedin)}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <a href="${escapeHtml(sanitizeHttpUrl(item.social_linkedin, true))}" target="_blank" rel="noopener noreferrer" class="px-4 py-2 rounded-xl bg-[#0a66c2] hover:bg-[#004182] text-white text-xs font-bold transition-all shadow-sm shadow-[#0a66c2]/25 flex items-center gap-1.5">
                                                <i class="ph-bold ph-arrow-square-out"></i>
                                                <span>เชื่อมต่อบน LinkedIn</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            ` : ''}

                            ${item.contact_email ? `
                                <div class="p-3.5 sm:p-4 rounded-2xl bg-orange-50/60 border border-orange-200/80 shadow-2xs transition-all hover:border-orange-300">
                                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                        <div class="flex items-center gap-3 min-w-0">
                                            <div class="w-11 h-11 rounded-2xl bg-[#f15927] text-white flex items-center justify-center text-xl shrink-0 shadow-sm shadow-[#f15927]/25">
                                                <i class="ph-fill ph-envelope-simple"></i>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="text-[11px] font-medium text-slate-500 flex items-center gap-1.5">
                                                    <span>อีเมลติดต่อศิษย์เก่า (E-mail)</span>
                                                    <span class="px-1.5 py-0.5 rounded text-[9px] font-bold bg-emerald-100 text-emerald-700">ยืนยันแล้ว</span>
                                                </div>
                                                <div class="text-xs sm:text-sm font-bold text-[#333333] truncate mt-0.5" title="${escapeHtml(item.contact_email)}">
                                                    ${escapeHtml(item.contact_email)}
                                                </div>
                                            </div>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            <button type="button" onclick="copyTextToClipboard('${escapeHtml(item.contact_email)}', 'คัดลอกอีเมลเรียบร้อยแล้ว')" class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-100 text-[#333333] border border-slate-200 text-xs font-bold transition-colors flex items-center gap-1.5 shadow-2xs">
                                                <i class="ph-bold ph-copy"></i>
                                                <span>คัดลอก</span>
                                            </button>
                                            <a href="mailto:${escapeHtml(item.contact_email)}" class="px-4 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold transition-all shadow-sm shadow-[#f15927]/25 flex items-center gap-1.5">
                                                <i class="ph-bold ph-paper-plane-tilt"></i>
                                                <span>ส่งอีเมล</span>
                                            </a>
                                        </div>
                                    </div>
                                    <div class="mt-2.5 pt-2 border-t border-orange-200/50 text-[11px] text-slate-500 flex items-center gap-1.5">
                                        <i class="ph-fill ph-info text-[#f15927]"></i>
                                        <span>ระบบแสดงเฉพาะอีเมลเพื่อความปลอดภัยและความเป็นส่วนตัวของศิษย์เก่า</span>
                                    </div>
                                </div>
                            ` : `
                                <div class="flex items-center gap-3 p-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-slate-500 text-xs">
                                    <div class="w-9 h-9 rounded-xl bg-slate-200 text-slate-500 flex items-center justify-center text-lg shrink-0">
                                        <i class="ph-bold ph-envelope-simple"></i>
                                    </div>
                                    <div>
                                        <div class="font-semibold text-slate-600">ไม่ได้ระบุอีเมลสำหรับติดต่อสาธารณะ</div>
                                        <div class="text-[11px] text-slate-400">ศิษย์เก่าท่านนี้เลือกสงวนช่องทางติดต่อส่วนตัว เพื่อความปลอดภัยตามมาตรฐาน PDPA</div>
                                    </div>
                                </div>
                            `}
                        </div>
                    </div>

                    <!-- Employer Satisfaction Evaluation Quick Link -->
                    <div class="p-3.5 sm:p-4 rounded-2xl bg-orange-50 border border-orange-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3 shadow-2xs">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-10 h-10 rounded-xl bg-[#f15927] text-white flex items-center justify-center text-lg shrink-0 shadow-sm shadow-[#f15927]/25">
                                <i class="ph-bold ph-buildings"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800">ท่านเป็นผู้บังคับบัญชาหรือนายจ้างของศิษย์เก่าท่านนี้?</div>
                                <div class="text-[11px] text-slate-500">ร่วมประเมินความพึงพอใจเพื่อพัฒนาหลักสูตรคณะฯ</div>
                            </div>
                        </div>
                        <a href="employer_survey.php?alumni_id=${encodeURIComponent(item.id || '')}&sid=${encodeURIComponent(item.student_id || '')}"
                            target="_blank" rel="noopener noreferrer"
                            class="px-3.5 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold transition-all shadow-sm flex items-center justify-center gap-1.5 shrink-0 whitespace-nowrap">
                            <i class="ph-bold ph-star"></i>
                            <span>ประเมินบัณฑิตท่านนี้ &raquo;</span>
                        </a>
                    </div>

                    <div class="pt-2 flex justify-between items-center gap-2">
                        <span class="text-[11px] text-slate-400">
                            รหัสนักศึกษา: <span class="font-semibold text-slate-600">${escapeHtml(item.masked_student_id || maskStudentId(item.student_id))}</span>
                            ${item.batch_gen ? `<span class="ml-1 text-slate-400 font-medium">(${escapeHtml(item.batch_gen)})</span>` : ''}
                        </span>
                        <button type="button" onclick="closeAlumniDetailModal()" class="px-5 py-2.5 rounded-xl bg-[#333333] hover:bg-[#222222] text-white text-xs font-bold transition-colors">
                            ปิดหน้าต่าง
                        </button>
                    </div>
                </div>
            `;

        const modal = document.getElementById('alumni-detail-modal');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function copyTextToClipboard(text, msg) {
        if (!text) return;
        if (navigator.clipboard && window.isSecureContext) {
            navigator.clipboard.writeText(text).then(() => {
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg || 'คัดลอกเรียบร้อยแล้ว', showConfirmButton: false, timer: 1500 });
            }).catch(() => fallbackCopy(text, msg));
        } else {
            fallbackCopy(text, msg);
        }
    }

    function fallbackCopy(text, msg) {
        const ta = document.createElement('textarea');
        ta.value = text;
        ta.style.position = 'fixed';
        ta.style.left = '-9999px';
        document.body.appendChild(ta);
        ta.select();
        try {
            document.execCommand('copy');
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: msg || 'คัดลอกเรียบร้อยแล้ว', showConfirmButton: false, timer: 1500 });
        } catch (e) { }
        document.body.removeChild(ta);
    }

    function closeAlumniDetailModal() {
        const modal = document.getElementById('alumni-detail-modal');
        modal.classList.add('hidden');
        modal.classList.remove('flex');
    }

    function maskStudentId(id) {
        if (!id) return '-';
        const s = String(id).trim();
        if (s.length >= 6) {
            return s.substring(0, s.length - 3) + '***';
        }
        return s;
    }

    function openMentorshipRequestModal(idx) {
        const item = cachedAlumniList[idx];
        if (!item) return;

        document.getElementById('mentor-req-alumni-id').value = item.id;
        const prefix = item.prefix ? `${item.prefix}` : '';
        const fullName = `${prefix}${item.first_name || ''} ${item.last_name || ''}`.trim();
        const displayName = (item.nickname ? `พี่${item.nickname} (` : '') + fullName + (item.nickname ? ')' : '');
        document.getElementById('mentor-req-name').textContent = displayName;
        document.getElementById('mentor-req-sub').textContent = `${item.position || ''} ${item.company ? 'ที่ ' + item.company : ''} (${item.major || ''})`;

        const avatarBox = document.getElementById('mentor-req-avatar');
        if (item.display_image) {
            avatarBox.innerHTML = `<img src="uploads/profiles/${escapeHtml(item.display_image)}" class="w-full h-full object-cover">`;
        } else {
            const initial = ((item.first_name || 'M').charAt(0)).toUpperCase();
            avatarBox.textContent = initial;
        }

        const modal = document.getElementById('modal-mentorship-request');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
    }

    function closeMentorshipRequestModal() {
        const modal = document.getElementById('modal-mentorship-request');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function submitMentorshipRequest(e) {
        e.preventDefault();
        const btn = document.getElementById('btn-submit-mentorship-req');
        const originalText = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> <span>กำลังส่งคำขอ...</span>`;

        const payload = {
            action: 'sendMentorshipRequest',
            alumni_id: document.getElementById('mentor-req-alumni-id').value,
            sender_name: document.getElementById('mentor-req-sender-name').value.trim(),
            sender_role: document.getElementById('mentor-req-sender-role').value,
            sender_student_id: document.getElementById('mentor-req-sender-sid').value.trim(),
            sender_major: document.getElementById('mentor-req-sender-major').value.trim(),
            sender_email: document.getElementById('mentor-req-sender-email').value.trim(),
            sender_phone: document.getElementById('mentor-req-sender-phone').value.trim(),
            topic: document.getElementById('mentor-req-topic').value,
            message: document.getElementById('mentor-req-message').value.trim()
        };

        try {
            const formData = new FormData();
            Object.keys(payload).forEach(k => formData.append(k, payload[k]));

            const res = await fetch(`${API_URL}?action=sendMentorshipRequest`, {
                method: 'POST',
                body: formData
            });
            const json = await res.json();

            if (json.success) {
                closeMentorshipRequestModal();
                document.getElementById('form-mentorship-request').reset();
                Swal.fire({
                    icon: 'success',
                    title: 'ส่งคำขอคำปรึกษาสำเร็จ!',
                    text: json.message,
                    confirmButtonColor: '#f15927'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่งคำขอได้',
                    text: json.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#333333'
                });
            }
        } catch (err) {
            console.error('Submit mentorship error:', err);
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: 'ไม่สามารถเชื่อมต่อกับระบบได้ในขณะนี้',
                confirmButtonColor: '#333333'
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = originalText;
        }
    }

    // =========================================================================
    // ALUMNI AUTHENTICATION GATEWAY (STEP 1: BEFORE FILLING FORM)
    // =========================================================================
    isVerifiedAlumni = false;

    // =========================================================================
    // HELPER: PASSWORD VISIBILITY TOGGLER
    // =========================================================================
    function togglePasswordVisibility(inputId, iconId) {
        const input = document.getElementById(inputId);
        const icon = document.getElementById(iconId);
        if (!input) return;
        if (input.type === 'password') {
            input.type = 'text';
            if (icon) {
                icon.classList.remove('ph-eye');
                icon.classList.add('ph-eye-slash');
            }
        } else {
            input.type = 'password';
            if (icon) {
                icon.classList.remove('ph-eye-slash');
                icon.classList.add('ph-eye');
            }
        }
    }

    // =========================================================================
    // HELPER: CITIZEN ID MASKING & DISPLAY (PDPA Compliant)
    // =========================================================================
    let currentVerifiedCitizenId = '';
    let isCidVisible = false;

    function formatCitizenId(cid) {
        if (!cid) return '-';
        const d = String(cid).replace(/\D/g, '');
        if (d.length !== 13) return cid;
        return `${d[0]}-${d.slice(1, 5)}-${d.slice(5, 10)}-${d.slice(10, 12)}-${d[12]}`;
    }

    function maskCitizenId(cid) {
        if (!cid) return '-';
        const d = String(cid).replace(/\D/g, '');
        if (d.length !== 13) return '•••••••••••••';
        return `${d[0]}-${d.slice(1, 5)}-•••••-••-${d[12]}`;
    }

    function toggleCitizenIdVisibility() {
        isCidVisible = !isCidVisible;
        renderVerifiedCitizenId();
    }

    function renderVerifiedCitizenId() {
        const el = document.getElementById('verified-display-cid');
        const icon = document.getElementById('btn-toggle-cid-icon');
        const text = document.getElementById('btn-toggle-cid-text');
        if (!el) return;
        if (!currentVerifiedCitizenId) {
            if (el.tagName === 'INPUT') el.value = '-';
            else el.textContent = '-';
            return;
        }
        const displayVal = isCidVisible ? formatCitizenId(currentVerifiedCitizenId) : maskCitizenId(currentVerifiedCitizenId);
        if (el.tagName === 'INPUT') {
            el.value = displayVal;
        } else {
            el.textContent = displayVal;
        }
        if (isCidVisible) {
            if (icon) icon.className = 'ph-bold ph-eye-slash';
            if (text) text.textContent = 'ซ่อน';
        } else {
            if (icon) icon.className = 'ph-bold ph-eye';
            if (text) text.textContent = 'แสดง';
        }
    }

    function syncVerifiedEmail(val) {
        const bottomEmail = document.getElementById('alumni-email');
        if (bottomEmail && bottomEmail.value !== val) {
            bottomEmail.value = val;
        }
    }

    function handlePrefixSelectChange(val) {
        const custom = document.getElementById('alumni-prefix-custom');
        const hiddenPrefix = document.getElementById('alumni-prefix');
        if (val === 'อื่นๆ') {
            if (custom) {
                custom.classList.remove('hidden');
                custom.focus();
                if (hiddenPrefix) hiddenPrefix.value = custom.value.trim();
            }
        } else {
            if (custom) {
                custom.classList.add('hidden');
                custom.value = '';
            }
            if (hiddenPrefix) hiddenPrefix.value = (val || '').trim();
        }
        syncFullNameDisplay();
    }

    function handlePrefixCustomInput(val) {
        const hiddenPrefix = document.getElementById('alumni-prefix');
        if (hiddenPrefix) hiddenPrefix.value = (val || '').trim();
        syncFullNameDisplay();
    }

    function setPrefixUI(prefixVal) {
        const sel = document.getElementById('alumni-prefix-select');
        const custom = document.getElementById('alumni-prefix-custom');
        const hiddenPrefix = document.getElementById('alumni-prefix');
        const p = (prefixVal || '').trim();
        if (hiddenPrefix) hiddenPrefix.value = p;
        if (!sel) return;

        const standardPrefixes = ['นาย', 'นางสาว', 'นาง', 'ว่าที่ ร.ต.', 'ว่าที่ ร.ต.หญิง', 'ดร.', 'อาจารย์', 'ผศ.', 'ผศ.ดร.'];

        if (standardPrefixes.includes(p)) {
            sel.value = p;
            if (custom) {
                custom.value = '';
                custom.classList.add('hidden');
            }
        } else if (p !== '') {
            sel.value = 'อื่นๆ';
            if (custom) {
                custom.value = p;
                custom.classList.remove('hidden');
            }
        } else {
            sel.value = '';
            if (custom) {
                custom.value = '';
                custom.classList.add('hidden');
            }
        }
    }

    function syncFullNameDisplay() {
        const prefix = document.getElementById('alumni-prefix')?.value.trim() || '';
        const firstName = document.getElementById('alumni-first-name')?.value.trim() || '';
        const lastName = document.getElementById('alumni-last-name')?.value.trim() || '';
        const nickname = document.getElementById('alumni-nickname')?.value.trim() || '';

        const parts = [prefix, firstName, lastName].filter(Boolean);
        let full = parts.join(' ');
        if (nickname && full) {
            full += ` (${nickname})`;
        }

        const elDisplay = document.getElementById('verified-display-fullname');
        if (elDisplay && full) {
            if (elDisplay.tagName === 'INPUT') elDisplay.value = full;
            else elDisplay.textContent = full;
        }
    }

    function updateVerifiedStudentCard(data) {
        if (!data) return;
        let fullName = data.full_name || [data.prefix, data.first_name, data.last_name].filter(Boolean).join(' ') || '-';
        if (data.nickname && fullName !== '-' && !fullName.includes(`(${data.nickname})`)) {
            fullName += ` (${data.nickname})`;
        }
        const sid = data.student_id || '-';
        const cid = data.citizen_id || '';
        const email = data.email || data.contact_email || '-';

        if (cid) {
            currentVerifiedCitizenId = cid;
            const inputCid = document.getElementById('alumni-citizen-id');
            if (inputCid) inputCid.value = cid;
        }

        if (sid && sid !== '-') {
            const inputSid = document.getElementById('alumni-student-id');
            if (inputSid) inputSid.value = sid;
        }

        // Pre-fill editable personal name & prefix fields
        let pName = (data.prefix || '').trim();
        let fName = (data.first_name || '').trim();
        let lName = (data.last_name || '').trim();

        // If prefix is empty but fName starts with a known prefix, separate them
        if (!pName && fName) {
            const standardPrefixes = ['ว่าที่ ร.ต.หญิง', 'ว่าที่ ร.ต.', 'ผศ.ดร.', 'อ.ดร.', 'ดร.', 'ผศ.', 'นาย', 'นางสาว', 'นาง'];
            for (const p of standardPrefixes) {
                if (fName.startsWith(p)) {
                    pName = p;
                    fName = fName.substring(p.length).trim();
                    break;
                }
            }
        }

        // If first/last name are missing but full_name is available, smartly split
        if (!fName && fullName && fullName !== '-') {
            let cleanFull = fullName.replace(/\s*\([^)]*\)\s*$/, '').trim();
            const standardPrefixes = ['ว่าที่ ร.ต.หญิง', 'ว่าที่ ร.ต.', 'ผศ.ดร.', 'อ.ดร.', 'ดร.', 'ผศ.', 'นาย', 'นางสาว', 'นาง'];
            for (const p of standardPrefixes) {
                if (cleanFull.startsWith(p)) {
                    if (!pName) pName = p;
                    cleanFull = cleanFull.substring(p.length).trim();
                    break;
                }
            }
            const nameParts = cleanFull.split(/\s+/);
            if (nameParts.length > 0 && !fName) fName = nameParts[0];
            if (nameParts.length > 1 && !lName) lName = nameParts.slice(1).join(' ');
        }

        if (pName) setPrefixUI(pName);
        if (fName && document.getElementById('alumni-first-name')) document.getElementById('alumni-first-name').value = fName;
        if (lName && document.getElementById('alumni-last-name')) document.getElementById('alumni-last-name').value = lName;
        if (data.nickname && document.getElementById('alumni-nickname')) document.getElementById('alumni-nickname').value = data.nickname;

        syncFullNameDisplay();

        const elName = document.getElementById('verified-display-fullname');
        const elSid = document.getElementById('verified-display-sid');
        const elEmail = document.getElementById('verified-display-email');
        const topEmail = document.getElementById('alumni-email-verified');
        const bottomEmail = document.getElementById('alumni-email');

        if (elName) {
            if (elName.tagName === 'INPUT') elName.value = fullName;
            else elName.textContent = fullName;
        }
        if (elSid) {
            if (elSid.tagName === 'INPUT') elSid.value = sid;
            else elSid.textContent = sid;
        }
        if (email && email !== '-') {
            if (elEmail) {
                if (elEmail.tagName === 'INPUT') elEmail.value = email;
                else elEmail.textContent = email;
            }
            if (topEmail) topEmail.value = email;
            if (bottomEmail && !bottomEmail.value) bottomEmail.value = email;
        }

        renderVerifiedCitizenId();

        const card = document.getElementById('student-verified-card');
        if (card) card.classList.remove('hidden');
    }

    // =========================================================================
    // DIRECT ALUMNI ACCESS (รหัสนักศึกษา + รหัสผ่าน)
    // =========================================================================
    function openNonThaidAuthModal(mode = 'default') {
        const modal = document.getElementById('modal-non-thaid-auth');
        if (!modal) return;

        const sidInput = document.getElementById('non-thaid-input-sid');
        const pwdInput = document.getElementById('non-thaid-input-password');

        if (sidInput && !sidInput.value) {
            const existingSid = document.getElementById('alumni-student-id')?.value.trim()
                || document.getElementById('filter-search')?.value.trim();
            if (existingSid) {
                sidInput.value = existingSid;
                handleNonThaidSidInput(sidInput);
            }
        }

        if (pwdInput) {
            pwdInput.value = '';
        }

        refreshAlumniCaptcha();

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            if (sidInput && !sidInput.value) sidInput.focus();
            else pwdInput?.focus();
        }, 150);
    }

    function closeNonThaidAuthModal() {
        const modal = document.getElementById('modal-non-thaid-auth');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    function autoAppendNonThaidDomain(el) {
        if (!el) return;
        handleNonThaidSidInput(el);
    }

    function handleNonThaidSidInput(el, event) {
        const clearBtn = document.getElementById('btn-clear-non-thaid-sid');
        const counterEl = document.getElementById('non-thaid-sid-counter');
        if (!el) return;

        let val = el.value.trim();

        // แสดง/ซ่อนปุ่ม Clear
        if (clearBtn) {
            if (val.length > 0) {
                clearBtn.classList.remove('hidden');
            } else {
                clearBtn.classList.add('hidden');
            }
        }

        if (val.length === 0) {
            if (counterEl) counterEl.innerHTML = '<span class="text-slate-400 font-mono text-[11px]">รหัส 9 หลัก</span>';
            return;
        }

        // หากผู้ใช้พิมพ์ตัวเลขล้วน
        if (/^\d+$/.test(val)) {
            if (val.length === 9) {
                if (counterEl) {
                    counterEl.innerHTML = '<span class="text-emerald-600 font-medium flex items-center gap-1"><i class="ph-bold ph-check-circle"></i> ครบ 9 หลัก</span>';
                }
                return;
            } else if (val.length < 9) {
                if (counterEl) {
                    counterEl.innerHTML = `<span class="text-slate-400 font-mono text-[11px]">${val.length}/9 หลัก</span>`;
                }
                return;
            } else {
                if (counterEl) {
                    counterEl.innerHTML = `<span class="text-slate-400 font-mono text-[11px]">${val.length} หลัก</span>`;
                }
                return;
            }
        }

        if (counterEl) {
            if (val.includes('@')) {
                counterEl.innerHTML = '<span class="text-slate-400 font-mono text-[11px]">อีเมล</span>';
            } else {
                counterEl.innerHTML = `<span class="text-slate-400 font-mono text-[11px]">${val.length} ตัวอักษร</span>`;
            }
        }
    }

    function handleNonThaidSidKeyDown(event, el) {
        if (event.key === 'Enter') {
            event.preventDefault();
            const pwdInput = document.getElementById('non-thaid-input-password');
            if (pwdInput) pwdInput.focus();
        }
    }

    function clearNonThaidSid() {
        const input = document.getElementById('non-thaid-input-sid');
        const counterEl = document.getElementById('non-thaid-sid-counter');
        if (input) {
            input.value = '';
            input.focus();
        }
        if (counterEl) {
            counterEl.innerHTML = '<span class="text-slate-400 font-mono text-[11px]">รหัส 9 หลัก</span>';
        }
        const clearBtn = document.getElementById('btn-clear-non-thaid-sid');
        if (clearBtn) clearBtn.classList.add('hidden');
    }

    function handleGatewaySidInput(el, event) {
        const clearBtn = document.getElementById('btn-clear-gateway-sid');
        const counterEl = document.getElementById('gateway-sid-counter');
        if (!el) return;

        let val = el.value.trim();

        if (clearBtn) {
            if (val.length > 0) clearBtn.classList.remove('hidden');
            else clearBtn.classList.add('hidden');
        }

        if (val.length === 0) {
            if (counterEl) counterEl.innerHTML = '<span class="text-slate-400 font-mono text-[11px]">รหัส 9 หลัก</span>';
            return;
        }

        // หากผู้ใช้พิมพ์ตัวเลขล้วน
        if (/^\d+$/.test(val)) {
            if (val.length === 9) {
                if (counterEl) {
                    counterEl.innerHTML = '<span class="text-emerald-600 font-medium flex items-center gap-1"><i class="ph-bold ph-check-circle"></i> ครบ 9 หลัก</span>';
                }
                return;
            } else if (val.length < 9) {
                if (counterEl) {
                    counterEl.innerHTML = `<span class="text-slate-400 font-mono text-[11px]">${val.length}/9 หลัก</span>`;
                }
                return;
            } else {
                if (counterEl) {
                    counterEl.innerHTML = `<span class="text-slate-400 font-mono text-[11px]">${val.length} หลัก</span>`;
                }
                return;
            }
        }

        if (counterEl) {
            if (val.includes('@')) {
                counterEl.innerHTML = '<span class="text-slate-400 font-mono text-[11px]">อีเมล</span>';
            } else {
                counterEl.innerHTML = `<span class="text-slate-400 font-mono text-[11px]">${val.length} ตัวอักษร</span>`;
            }
        }
    }

    function autoAppendGatewayDomain(el) {
        if (!el) return;
        handleGatewaySidInput(el);
    }

    function clearGatewaySid() {
        const input = document.getElementById('gateway-input-sid');
        const counterEl = document.getElementById('gateway-sid-counter');
        if (input) {
            input.value = '';
            input.focus();
        }
        if (counterEl) {
            counterEl.innerHTML = '<span class="text-slate-400 font-mono text-[11px]">รหัส 9 หลัก</span>';
        }
        const clearBtn = document.getElementById('btn-clear-gateway-sid');
        if (clearBtn) clearBtn.classList.add('hidden');
    }

    function setNonThaidSample(sid, pwd = '') {
        const sidInput = document.getElementById('non-thaid-input-sid');
        const pwdInput = document.getElementById('non-thaid-input-password');
        if (sidInput) {
            sidInput.value = sid;
            handleNonThaidSidInput(sidInput);
        }
        if (pwdInput) {
            pwdInput.value = pwd || sid;
        }
    }

    function refreshAlumniCaptcha() {
        const time = Date.now();
        const gImg = document.getElementById('gatewayCaptchaImage');
        if (gImg) gImg.src = 'admin/captcha.php?r=' + time;
        const mImg = document.getElementById('modalCaptchaImage');
        if (mImg) mImg.src = 'admin/captcha.php?r=' + time;
        const gInp = document.getElementById('gateway-input-captcha');
        if (gInp) gInp.value = '';
        const mInp = document.getElementById('non-thaid-input-captcha');
        if (mInp) mInp.value = '';
    }

    async function handleNonThaidDirectSubmit(source = 'auto') {
        let sidInput = null;
        let pwdInput = null;
        let btn = null;

        if (source === 'gateway') {
            sidInput = document.getElementById('gateway-input-sid');
            pwdInput = document.getElementById('gateway-input-password');
            btn = document.getElementById('btn-gateway-direct-submit');
        } else if (source === 'modal') {
            sidInput = document.getElementById('non-thaid-input-sid');
            pwdInput = document.getElementById('non-thaid-input-password');
            btn = document.getElementById('btn-non-thaid-direct-submit');
        } else {
            const modal = document.getElementById('modal-non-thaid-auth');
            if (modal && !modal.classList.contains('hidden')) {
                sidInput = document.getElementById('non-thaid-input-sid');
                pwdInput = document.getElementById('non-thaid-input-password');
                btn = document.getElementById('btn-non-thaid-direct-submit');
            } else {
                sidInput = document.getElementById('gateway-input-sid') || document.getElementById('non-thaid-input-sid');
                pwdInput = document.getElementById('gateway-input-password') || document.getElementById('non-thaid-input-password');
                btn = document.getElementById('btn-gateway-direct-submit') || document.getElementById('btn-non-thaid-direct-submit');
            }
        }

        let sid = sidInput?.value.trim() || '';
        const password = pwdInput?.value || '';

        if (!sid) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณากรอกรหัสนักศึกษา',
                text: 'กรุณาระบุรหัสนักศึกษา 9 หลัก (เช่น 651413006) เพื่อเข้าสู่ระบบครับ',
                confirmButtonColor: '#f15927'
            }).then(() => sidInput?.focus());
            return;
        }

        const isNineDigits = /^\d{9}$/.test(sid);
        const isAnyValidSid = /^\d{7,13}$/.test(sid);
        const isEmail = /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(sid);

        if (!isNineDigits && !isAnyValidSid && !isEmail) {
            Swal.fire({
                icon: 'warning',
                title: 'รหัสนักศึกษาไม่ถูกต้อง',
                text: 'รหัสนักศึกษาต้องประกอบด้วยตัวเลข 9 หลัก (เช่น 651413006) ครับ',
                confirmButtonColor: '#f15927',
                customClass: {
                    popup: 'rounded-2xl font-sans',
                    confirmButton: 'rounded-xl text-sm px-4 py-2 font-medium'
                }
            }).then(() => sidInput?.focus());
            return;
        }

        if (!password) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณากรอกรหัสผ่าน',
                text: 'กรุณาระบุรหัสผ่าน (หากเข้าใช้งานครั้งแรก สามารถใช้รหัสนักศึกษาเป็นรหัสผ่านเริ่มต้นครับ)',
                confirmButtonColor: '#f15927'
            }).then(() => pwdInput?.focus());
            return;
        }

        let captchaInput = (source === 'gateway')
            ? document.getElementById('gateway-input-captcha')
            : (document.getElementById('non-thaid-input-captcha') || document.getElementById('gateway-input-captcha'));
        let captcha = captchaInput?.value.trim() || '';

        if (!captcha) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณายืนยันความเป็นมนุษย์',
                text: 'กรุณากรอกผลลัพธ์ตัวเลขยืนยันความเป็นมนุษย์ (CAPTCHA) ครับ',
                confirmButtonColor: '#f15927'
            }).then(() => captchaInput?.focus());
            return;
        }

        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-xl text-white"></i> <span class="text-white">กำลังตรวจสอบข้อมูล...</span>`;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'directAlumniAccess');
            formData.append('student_id', sid);
            if (sid.includes('@')) {
                formData.append('email', sid);
            }
            formData.append('password', password);
            formData.append('captcha', captcha);

            const res = await fetch(`${API_URL}?action=directAlumniAccess`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (json.csrf_token) {
                updateCsrfToken(json.csrf_token);
            }

            if (!json.success) {
                refreshAlumniCaptcha();
                Swal.fire({
                    icon: 'error',
                    title: 'เข้าสู่ระบบไม่สำเร็จ',
                    text: json.message || 'รหัสนักศึกษาหรือรหัสผ่านไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            closeNonThaidAuthModal();
            onIdentityVerificationSuccess(json, 'direct');

        } catch (err) {
            console.error(err);
            refreshAlumniCaptcha();
            Swal.fire({
                icon: 'error',
                title: 'การเชื่อมต่อขัดข้อง',
                text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง',
                confirmButtonColor: '#f15927'
            });
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    // =========================================================================
    // SET NEW PASSWORD MODAL HANDLERS
    // =========================================================================
    let isPasswordChangeForced = false;

    function openSetNewPasswordModal(studentId = '', isInitial = false, isForced = false) {
        const modal = document.getElementById('modal-set-new-password');
        if (!modal) return;

        isPasswordChangeForced = !!isForced;

        const sid = studentId || document.getElementById('alumni-student-id')?.value.trim() || currentVerifyStudentId || '-';
        const sidLabel = document.getElementById('set-pwd-student-id');
        if (sidLabel) sidLabel.textContent = sid;

        const emailInput = document.getElementById('set-new-email-input');
        if (emailInput) {
            const currentEmail = document.getElementById('alumni-email-verified')?.value.trim()
                || document.getElementById('alumni-email')?.value.trim()
                || '';
            emailInput.value = currentEmail;
        }

        const initialAlert = document.getElementById('set-pwd-initial-alert');
        const headerCloseBtn = document.getElementById('btn-close-set-password-modal');
        const footerCancelBtn = document.getElementById('btn-cancel-set-password');
        const forcedHint = document.getElementById('set-password-forced-hint');

        if (initialAlert) {
            if (isForced) {
                initialAlert.className = 'p-3 sm:p-3.5 2xl:p-4 rounded-xl sm:rounded-2xl bg-rose-50 border border-rose-200/80 text-[11px] sm:text-xs 2xl:text-sm text-rose-900 flex items-start gap-2 sm:gap-2.5 leading-relaxed';
                initialAlert.innerHTML = '<i class="ph-fill ph-shield-warning text-base sm:text-lg 2xl:text-xl text-rose-600 shrink-0 mt-0.5"></i>' +
                    '<div><strong class="font-bold text-rose-700">บังคับตั้งรหัสผ่านใหม่ &amp; ระบุ <span class="whitespace-nowrap">E-mail</span>:</strong> เพื่อความปลอดภัย กรุณาระบุ <span class="whitespace-nowrap">E-mail</span> ที่ถูกต้องและตั้งรหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร) ก่อนเริ่มใช้งานระบบครับ</div>';
                initialAlert.classList.remove('hidden');
            } else if (isInitial) {
                initialAlert.className = 'p-3 sm:p-3.5 2xl:p-4 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200/80 text-[11px] sm:text-xs 2xl:text-sm text-amber-900 flex items-start gap-2 sm:gap-2.5 leading-relaxed';
                initialAlert.innerHTML = '<i class="ph-fill ph-shield-warning text-base sm:text-lg 2xl:text-xl text-amber-600 shrink-0 mt-0.5"></i>' +
                    '<div><strong class="font-bold">เข้าสู่ระบบครั้งแรก:</strong> กรุณาตรวจสอบ <span class="whitespace-nowrap">E-mail</span> และตั้งรหัสผ่านใหม่ของท่านเพื่อความปลอดภัย</div>';
                initialAlert.classList.remove('hidden');
            } else {
                initialAlert.classList.add('hidden');
            }
        }

        if (isForced) {
            if (headerCloseBtn) headerCloseBtn.classList.add('hidden');
            if (footerCancelBtn) footerCancelBtn.classList.add('hidden');
            if (forcedHint) forcedHint.classList.remove('hidden');
        } else {
            if (headerCloseBtn) headerCloseBtn.classList.remove('hidden');
            if (footerCancelBtn) footerCancelBtn.classList.remove('hidden');
            if (forcedHint) forcedHint.classList.add('hidden');
        }

        const inputNew = document.getElementById('set-new-password-input');
        const inputConfirm = document.getElementById('set-confirm-password-input');
        if (inputNew) inputNew.value = '';
        if (inputConfirm) inputConfirm.value = '';

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => {
            if (emailInput && !emailInput.value) emailInput.focus();
            else inputNew?.focus();
        }, 150);
    }

    function closeSetNewPasswordModal(forceClose = false) {
        if (isPasswordChangeForced && !forceClose) {
            Swal.fire({
                icon: 'warning',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">จำเป็นต้องตั้งรหัสผ่านใหม่ &amp; ระบุ <span class="whitespace-nowrap text-[#f15927]">E-mail</span></div>',
                html: '<div class="swal-5tier-body text-left space-y-2 sm:space-y-3 leading-relaxed">' +
                      '  <div class="p-2.5 sm:p-3 2xl:p-4 rounded-xl sm:rounded-2xl bg-amber-50 border border-amber-200/90 text-amber-900 flex items-start gap-2 sm:gap-2.5 text-xs sm:text-sm 2xl:text-base">' +
                      '    <i class="ph-fill ph-shield-warning text-base sm:text-lg 2xl:text-xl text-amber-600 shrink-0 mt-0.5"></i>' +
                      '    <div class="leading-relaxed min-w-0">' +
                      '      <strong class="font-bold text-amber-950">เพื่อความปลอดภัยของข้อมูลส่วนบุคคล</strong> ท่านจำเป็นต้องระบุ E-mail และตั้งรหัสผ่านใหม่ก่อนเริ่มเข้าใช้งานระบบครับ' +
                      '    </div>' +
                      '  </div>' +
                      '  <p class="text-[11px] sm:text-xs 2xl:text-sm text-slate-500 leading-relaxed px-0.5">' +
                      '    ระบบไม่สามารถข้ามขั้นตอนนี้ได้ในการเข้าสู่ระบบครั้งแรก กรุณากรอกข้อมูลให้ครบถ้วนครับ' +
                      '  </p>' +
                      '</div>',
                confirmButtonText: '<i class="ph-bold ph-key text-base sm:text-lg"></i> <span>ตกลง ตั้งรหัสผ่านทันที</span>',
                confirmButtonColor: '#f15927',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showCancelButton: false,
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-2 sm:mb-3 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 2xl:px-10 py-2.5 sm:py-3.5 2xl:py-4 shadow-md shadow-[#f15927]/25 hover:shadow-lg active:scale-95 transition-all cursor-pointer'
                }
            });
            return;
        }
        const modal = document.getElementById('modal-set-new-password');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function handleSetNewPasswordSubmit() {
        const sid = document.getElementById('alumni-student-id')?.value.trim()
            || document.getElementById('set-pwd-student-id')?.textContent.trim()
            || currentVerifyStudentId;
        const editToken = document.getElementById('alumni-edit-token')?.value.trim() || '';
        let email = document.getElementById('set-new-email-input')?.value.trim() || '';
        const newPwd = document.getElementById('set-new-password-input')?.value || '';
        const confirmPwd = document.getElementById('set-confirm-password-input')?.value || '';

        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        if (!email || !emailRegex.test(email)) {
            Swal.fire({
                icon: 'warning',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">กรุณาระบุ <span class="whitespace-nowrap text-[#f15927]">E-mail</span> ให้ถูกต้อง</div>',
                html: '<div class="swal-5tier-body text-slate-600 text-xs sm:text-sm 2xl:text-base leading-relaxed px-1">' +
                      '  กรุณาระบุ E-mail ที่ติดต่อได้ (เช่น <strong class="text-slate-800">yourname@gmail.com</strong> หรืออีเมลส่วนตัว) เพื่อความปลอดภัยและใช้รับรหัส OTP สำหรับกู้คืนรหัสผ่านครับ' +
                      '</div>',
                confirmButtonText: 'ตกลง ตรวจสอบอีกครั้ง',
                confirmButtonColor: '#f15927',
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-2 sm:mb-3 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 py-2.5 sm:py-3 shadow-md shadow-[#f15927]/25 hover:shadow-lg transition-all cursor-pointer'
                }
            }).then(() => document.getElementById('set-new-email-input')?.focus());
            return;
        }

        if (!newPwd || newPwd.length < 6) {
            Swal.fire({
                icon: 'warning',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">รหัสผ่านสั้นเกินไป</div>',
                html: '<div class="swal-5tier-body text-slate-600 text-xs sm:text-sm 2xl:text-base leading-relaxed px-1">' +
                      '  รหัสผ่านใหม่ต้องมีความยาวอย่างน้อย <strong class="text-[#f15927]">6 ตัวอักษร</strong> ครับ (แนะนำให้ผสมตัวอักษรและตัวเลข)' +
                      '</div>',
                confirmButtonText: 'ตกลง แก้ไขรหัสผ่าน',
                confirmButtonColor: '#f15927',
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-2 sm:mb-3 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 py-2.5 sm:py-3 shadow-md shadow-[#f15927]/25 hover:shadow-lg transition-all cursor-pointer'
                }
            }).then(() => document.getElementById('set-new-password-input')?.focus());
            return;
        }

        if (newPwd !== confirmPwd) {
            Swal.fire({
                icon: 'warning',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">รหัสผ่านไม่ตรงกัน</div>',
                html: '<div class="swal-5tier-body text-slate-600 text-xs sm:text-sm 2xl:text-base leading-relaxed px-1">' +
                      '  รหัสผ่านใหม่และยืนยันรหัสผ่านไม่ตรงกัน กรุณาตรวจสอบและพิมพ์ใหม่อีกครั้งครับ' +
                      '</div>',
                confirmButtonText: 'ตกลง ตรวจสอบอีกครั้ง',
                confirmButtonColor: '#f15927',
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-2 sm:mb-3 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 py-2.5 sm:py-3 shadow-md shadow-[#f15927]/25 hover:shadow-lg transition-all cursor-pointer'
                }
            }).then(() => document.getElementById('set-confirm-password-input')?.focus());
            return;
        }

        const btn = document.getElementById('btn-submit-set-password');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-xl"></i> <span>กำลังบันทึกข้อมูล...</span>`;

        try {
            const formData = new FormData();
            formData.append('action', 'changeAlumniPassword');
            formData.append('student_id', sid);
            formData.append('edit_token', editToken);
            formData.append('email', email);
            formData.append('new_password', newPwd);
            formData.append('confirm_password', confirmPwd);

            const res = await fetch(`${API_URL}?action=changeAlumniPassword`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (json.csrf_token) {
                updateCsrfToken(json.csrf_token);
            }

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">ไม่สามารถบันทึกข้อมูลได้</div>',
                    html: '<div class="swal-5tier-body text-slate-600 text-xs sm:text-sm 2xl:text-base leading-relaxed px-1">' +
                          (json.message || 'เกิดข้อผิดพลาดในการบันทึกรหัสผ่านใหม่และอีเมล') +
                          '</div>',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#f15927',
                    customClass: {
                        popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                        title: 'p-0 mb-2 sm:mb-3 text-center',
                        htmlContainer: 'm-0 p-0',
                        confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 py-2.5 sm:py-3 shadow-md shadow-[#f15927]/25 hover:shadow-lg transition-all cursor-pointer'
                    }
                });
                return;
            }

            // Sync email back to profile form
            const verifiedEmailEl = document.getElementById('alumni-email-verified');
            const contactEmailEl = document.getElementById('alumni-email');
            if (verifiedEmailEl) verifiedEmailEl.value = email;
            if (contactEmailEl) contactEmailEl.value = email;

            isPasswordChangeForced = false;
            closeSetNewPasswordModal(true);
            Swal.fire({
                icon: 'success',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">บันทึกข้อมูลสำเร็จ!</div>',
                html: '<div class="swal-5tier-body text-slate-600 text-xs sm:text-sm 2xl:text-base leading-relaxed px-1">' +
                      (json.message || 'บันทึกรหัสผ่านใหม่และอีเมลเรียบร้อยแล้ว ท่านสามารถเข้าใช้งานระบบได้ทันทีครับ') +
                      '</div>',
                confirmButtonText: '<i class="ph-bold ph-check text-base"></i> <span>เข้าสู่ระบบทันที</span>',
                confirmButtonColor: '#f15927',
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-2 sm:mb-3 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 py-2.5 sm:py-3 shadow-md shadow-[#f15927]/25 hover:shadow-lg transition-all cursor-pointer'
                }
            });

        } catch (err) {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">การเชื่อมต่อขัดข้อง</div>',
                html: '<div class="swal-5tier-body text-slate-600 text-xs sm:text-sm 2xl:text-base leading-relaxed px-1">ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง</div>',
                confirmButtonText: 'ตกลง',
                confirmButtonColor: '#f15927',
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-2 sm:mb-3 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 py-2.5 sm:py-3 shadow-md shadow-[#f15927]/25 hover:shadow-lg transition-all cursor-pointer'
                }
            });
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    function toggleStudentIdFallback() {
        openNonThaidAuthModal('check');
    }

    function handleQuickStudentLookup() {
        openNonThaidAuthModal('check');
    }

    function revertToThaidGateway() {
        isVerifiedAlumni = false;
        closeThaidQrModal();
        closeForgotPasswordModal();
        closeNonThaidAuthModal();
        document.getElementById('alumni-profile-form')?.reset();
        const tokenInput = document.getElementById('alumni-edit-token');
        if (tokenInput) tokenInput.value = '';
        const rightsSection = document.getElementById('alumni-pdpa-rights-section');
        if (rightsSection) rightsSection.classList.add('hidden');
        document.getElementById('alumni-profile-form')?.classList.add('hidden');
        const gateway = document.getElementById('alumni-thaid-gateway');
        if (gateway) gateway.classList.remove('hidden');
        gateway?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function toggleOtpFallback() {
        const container = document.getElementById('otp-fallback-container');
        if (container) {
            container.classList.toggle('hidden');
            if (!container.classList.contains('hidden')) {
                document.getElementById('otp-fallback-studentid')?.focus();
            }
        }
    }

    function handleOtpFallbackLookup() {
        const sid = document.getElementById('otp-fallback-studentid')?.value.trim();
        if (!sid) {
            Swal.fire('แจ้งเตือน', 'กรุณากรอกรหัสนักศึกษาเพื่อรับรหัส OTP', 'warning');
            return;
        }
        document.getElementById('alumni-student-id').value = sid;
        lookupAlumniStudent();
    }

    // =========================================================================
    // =========================================================================
    // IDENTITY VERIFICATION VIA EMAIL OTP
    // =========================================================================
    let currentVerifyStudentId = '';
    let currentVerifyMaskedEmail = '';
    let currentVerifyHasEmail = true;

    let otpCountdownTimer = null;
    let resendCountdownTimer = null;
    let otpExpirySeconds = 600;
    let resendSeconds = 60;

    function switchVerifyTab(tab = 'otp') {
        const paneOtp = document.getElementById('tab-pane-otp');
        if (paneOtp) paneOtp.classList.remove('hidden');
    }

    function openAlumniOtpModal(studentId, maskedEmail, firstName, hasEmail = true) {
        currentVerifyStudentId = studentId;
        currentVerifyMaskedEmail = maskedEmail || '';
        currentVerifyHasEmail = (hasEmail !== false && Boolean(maskedEmail));

        const stdIdEl = document.getElementById('otp-modal-student-id');
        const nameEl = document.getElementById('otp-modal-student-name');
        const emailEl = document.getElementById('otp-modal-masked-email');

        if (stdIdEl) stdIdEl.textContent = studentId;
        if (nameEl) nameEl.textContent = firstName || 'ศิษย์เก่า';
        if (emailEl) emailEl.textContent = maskedEmail || '(ไม่พบอีเมลในระบบ)';

        // Reset OTP steps
        const reqStep = document.getElementById('otp-request-step');
        const verStep = document.getElementById('otp-verify-step');
        const codeInput = document.getElementById('otp-code-input');
        if (reqStep) reqStep.classList.remove('hidden');
        if (verStep) verStep.classList.add('hidden');
        if (codeInput) codeInput.value = '';

        // Show modal
        const modal = document.getElementById('alumni-otp-modal');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        switchVerifyTab('otp');
    }

    function closeAlumniOtpModal() {
        const modal = document.getElementById('alumni-otp-modal');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        if (otpCountdownTimer) clearInterval(otpCountdownTimer);
        if (resendCountdownTimer) clearInterval(resendCountdownTimer);
    }

    // Safe Stubs for legacy ThaID callers (prevents runtime errors)
    function openThaidQrModal() { openNonThaidAuthModal(); }
    function closeThaidQrModal() { }
    function loadGatewayThaidQr() { }
    function handleGatewaySimulateAuth() { }
    function stopGatewayThaidTimers() { }
    function stopThaidPolling() { }
    function loadThaidQrCode() { }
    function handleSimulateThaidAuth() { }
    function startThaidGatewayVerification() { openNonThaidAuthModal(); }
    function cancelThaidGatewayQr() { }
    function quickVerifyWithThaid() { openNonThaidAuthModal(); }

    // =========================================================================
    // FORGOT PASSWORD VIA EMAIL OTP CONTROLLER
    // =========================================================================
    let fpCurrentStudentId = '';
    let fpCurrentResetToken = '';
    let fpOtpCountdownTimer = null;
    let fpResendCountdownTimer = null;

    function openForgotPasswordModal(prefillSid = '') {
        const modal = document.getElementById('modal-forgot-password');
        if (!modal) return;

        // Reset state
        fpCurrentStudentId = '';
        fpCurrentResetToken = '';
        if (fpOtpCountdownTimer) clearInterval(fpOtpCountdownTimer);
        if (fpResendCountdownTimer) clearInterval(fpResendCountdownTimer);

        const sidInput = document.getElementById('fp-input-sid');
        if (sidInput) {
            sidInput.value = prefillSid || document.getElementById('non-thaid-input-sid')?.value.trim() || '';
        }
        const otpInput = document.getElementById('fp-input-otp');
        if (otpInput) otpInput.value = '';
        const newPass = document.getElementById('fp-input-new-pass');
        if (newPass) newPass.value = '';
        const confPass = document.getElementById('fp-input-confirm-pass');
        if (confPass) confPass.value = '';

        goToFpStep(1);

        modal.classList.remove('hidden');
        modal.classList.add('flex');
        setTimeout(() => sidInput?.focus(), 150);
    }

    function closeForgotPasswordModal() {
        const modal = document.getElementById('modal-forgot-password');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        if (fpOtpCountdownTimer) clearInterval(fpOtpCountdownTimer);
        if (fpResendCountdownTimer) clearInterval(fpResendCountdownTimer);
    }

    function goToFpStep(step) {
        const s1 = document.getElementById('fp-step-1');
        const s2 = document.getElementById('fp-step-2');
        const s3 = document.getElementById('fp-step-3');

        const t1 = document.getElementById('fp-tracker-1');
        const t2 = document.getElementById('fp-tracker-2');
        const t3 = document.getElementById('fp-tracker-3');

        const l1 = document.getElementById('fp-line-1');
        const l2 = document.getElementById('fp-line-2');

        const b2 = document.getElementById('fp-badge-2');
        const b3 = document.getElementById('fp-badge-3');

        if (step === 1) {
            s1?.classList.remove('hidden');
            s2?.classList.add('hidden');
            s3?.classList.add('hidden');

            t1?.classList.add('text-[#f15927]');
            t1?.classList.remove('text-slate-400');
            t2?.classList.remove('text-[#f15927]');
            t2?.classList.add('text-slate-400');
            t3?.classList.remove('text-[#f15927]');
            t3?.classList.add('text-slate-400');

            l1?.classList.remove('bg-[#f15927]');
            l1?.classList.add('bg-slate-200');
            l2?.classList.remove('bg-[#f15927]');
            l2?.classList.add('bg-slate-200');

            b2?.classList.remove('bg-[#f15927]', 'text-white');
            b2?.classList.add('bg-slate-200', 'text-slate-600');
            b3?.classList.remove('bg-[#f15927]', 'text-white');
            b3?.classList.add('bg-slate-200', 'text-slate-600');
        } else if (step === 2) {
            s1?.classList.add('hidden');
            s2?.classList.remove('hidden');
            s3?.classList.add('hidden');

            t2?.classList.add('text-[#f15927]');
            t2?.classList.remove('text-slate-400');
            t3?.classList.remove('text-[#f15927]');
            t3?.classList.add('text-slate-400');

            l1?.classList.add('bg-[#f15927]');
            l1?.classList.remove('bg-slate-200');
            l2?.classList.remove('bg-[#f15927]');
            l2?.classList.add('bg-slate-200');

            b2?.classList.add('bg-[#f15927]', 'text-white');
            b2?.classList.remove('bg-slate-200', 'text-slate-600');
            b3?.classList.remove('bg-[#f15927]', 'text-white');
            b3?.classList.add('bg-slate-200', 'text-slate-600');

            setTimeout(() => document.getElementById('fp-input-otp')?.focus(), 150);
        } else if (step === 3) {
            s1?.classList.add('hidden');
            s2?.classList.add('hidden');
            s3?.classList.remove('hidden');

            t3?.classList.add('text-[#f15927]');
            t3?.classList.remove('text-slate-400');

            l1?.classList.add('bg-[#f15927]');
            l1?.classList.remove('bg-slate-200');
            l2?.classList.add('bg-[#f15927]');
            l2?.classList.remove('bg-slate-200');

            b2?.classList.add('bg-[#f15927]', 'text-white');
            b2?.classList.remove('bg-slate-200', 'text-slate-600');
            b3?.classList.add('bg-[#f15927]', 'text-white');
            b3?.classList.remove('bg-slate-200', 'text-slate-600');

            setTimeout(() => document.getElementById('fp-input-new-pass')?.focus(), 150);
        }
    }

    async function handleFpRequestOtp() {
        const sidInput = document.getElementById('fp-input-sid');
        const identifier = sidInput?.value.trim() || '';

        if (!identifier) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณากรอกข้อมูล',
                text: 'กรุณาระบุรหัสนักศึกษา หรือ อีเมลของท่านครับ',
                confirmButtonColor: '#f15927'
            }).then(() => sidInput?.focus());
            return;
        }

        const btn = document.getElementById('btn-fp-request-otp');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-lg"></i> <span>กำลังค้นหาและส่ง OTP...</span>`;

        try {
            const formData = new FormData();
            formData.append('action', 'requestPasswordResetOtp');
            formData.append('identifier', identifier);
            formData.append('student_id', identifier);

            const res = await fetch(`${API_URL}?action=requestPasswordResetOtp`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่ง OTP ได้',
                    text: json.message || 'เกิดข้อผิดพลาดในการขอรหัส OTP กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            fpCurrentStudentId = json.student_id;
            const maskedEmailEl = document.getElementById('fp-display-masked-email');
            if (maskedEmailEl) maskedEmailEl.textContent = json.masked_email;

            const dispSidEl = document.getElementById('fp-display-student-id');
            if (dispSidEl) dispSidEl.textContent = json.student_id;

            // Start countdown timers
            startFpCountdown(json.expires_seconds || 900);
            startFpResendTimer(60);

            // Go to Step 2
            goToFpStep(2);

            Swal.fire({
                icon: 'success',
                title: 'ส่งรหัส OTP เรียบร้อยแล้ว',
                text: json.message,
                confirmButtonColor: '#f15927',
                timer: 3000,
                timerProgressBar: true
            });

        } catch (err) {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: 'การเชื่อมต่อขัดข้อง',
                text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้งครับ',
                confirmButtonColor: '#f15927'
            });
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    async function handleFpResendOtp() {
        if (!fpCurrentStudentId) {
            goToFpStep(1);
            return;
        }

        const btn = document.getElementById('btn-fp-resend');
        btn.disabled = true;

        try {
            const formData = new FormData();
            formData.append('action', 'requestPasswordResetOtp');
            formData.append('student_id', fpCurrentStudentId);

            const res = await fetch(`${API_URL}?action=requestPasswordResetOtp`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (json.success) {
                startFpCountdown(json.expires_seconds || 900);
                startFpResendTimer(60);
                Swal.fire({
                    icon: 'success',
                    title: 'ส่งรหัส OTP ใหม่เรียบร้อยแล้ว',
                    text: 'กรุณาตรวจสอบกล่องข้อความหรืออีเมลขยะ (Spam/Junk)',
                    confirmButtonColor: '#f15927',
                    timer: 2500,
                    timerProgressBar: true
                });
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'ไม่สามารถส่ง OTP ใหม่ได้',
                    text: json.message,
                    confirmButtonColor: '#f15927'
                });
            }
        } catch (e) {
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
        }
    }

    function startFpCountdown(seconds) {
        if (fpOtpCountdownTimer) clearInterval(fpOtpCountdownTimer);
        let sec = seconds;
        const el = document.getElementById('fp-timer-countdown');

        function update() {
            if (!el) return;
            const m = Math.floor(sec / 60);
            const s = sec % 60;
            el.textContent = `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            if (sec <= 0) {
                clearInterval(fpOtpCountdownTimer);
                el.textContent = 'หมดอายุแล้ว';
                el.classList.add('text-rose-500');
            }
            sec--;
        }
        update();
        fpOtpCountdownTimer = setInterval(update, 1000);
    }

    function startFpResendTimer(seconds) {
        if (fpResendCountdownTimer) clearInterval(fpResendCountdownTimer);
        let sec = seconds;
        const btn = document.getElementById('btn-fp-resend');
        const countSpan = document.getElementById('fp-resend-countdown');
        if (btn) btn.disabled = true;

        function update() {
            if (countSpan) countSpan.textContent = sec;
            if (sec <= 0) {
                clearInterval(fpResendCountdownTimer);
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = `<i class="ph-bold ph-arrows-clockwise"></i> ขอรหัส OTP ใหม่อีกครั้ง`;
                }
            }
            sec--;
        }
        update();
        fpResendCountdownTimer = setInterval(update, 1000);
    }

    async function handleFpVerifyOtp() {
        const otpInput = document.getElementById('fp-input-otp');
        const otp = otpInput?.value.trim() || '';

        if (!otp || otp.length < 6) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณากรอกรหัส OTP',
                text: 'กรุณาระบุรหัสความปลอดภัย OTP 6 หลักที่ได้รับในอีเมลครับ',
                confirmButtonColor: '#f15927'
            }).then(() => otpInput?.focus());
            return;
        }

        const btn = document.getElementById('btn-fp-verify-otp');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-lg"></i> <span>กำลังตรวจสอบ OTP...</span>`;

        try {
            const formData = new FormData();
            formData.append('action', 'verifyPasswordResetOtp');
            formData.append('student_id', fpCurrentStudentId);
            formData.append('otp_code', otp);

            const res = await fetch(`${API_URL}?action=verifyPasswordResetOtp`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'รหัส OTP ไม่ถูกต้อง',
                    text: json.message || 'รหัส OTP ไม่ถูกต้องหรือหมดอายุแล้ว กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#f15927'
                }).then(() => otpInput?.focus());
                return;
            }

            fpCurrentResetToken = json.reset_token;

            // Stop timers
            if (fpOtpCountdownTimer) clearInterval(fpOtpCountdownTimer);
            if (fpResendCountdownTimer) clearInterval(fpResendCountdownTimer);

            // Go to Step 3
            goToFpStep(3);

        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง', 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    async function handleFpSubmitPassword() {
        const newPassInput = document.getElementById('fp-input-new-pass');
        const confPassInput = document.getElementById('fp-input-confirm-pass');
        const newPass = newPassInput?.value || '';
        const confPass = confPassInput?.value || '';

        if (!newPass || newPass.length < 6) {
            Swal.fire({
                icon: 'warning',
                title: 'รหัสผ่านสั้นเกินไป',
                text: 'กรุณากำหนดรหัสผ่านใหม่อย่างน้อย 6 ตัวอักษรเพื่อความปลอดภัยครับ',
                confirmButtonColor: '#f15927'
            }).then(() => newPassInput?.focus());
            return;
        }

        if (newPass !== confPass) {
            Swal.fire({
                icon: 'warning',
                title: 'รหัสผ่านไม่ตรงกัน',
                text: 'กรุณากรอกรหัสผ่านใหม่และการยืนยันรหัสผ่านให้ตรงกันครับ',
                confirmButtonColor: '#f15927'
            }).then(() => confPassInput?.focus());
            return;
        }

        const btn = document.getElementById('btn-fp-submit-password');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-lg"></i> <span>กำลังบันทึกรหัสผ่านใหม่...</span>`;

        try {
            const formData = new FormData();
            formData.append('action', 'submitPasswordReset');
            formData.append('student_id', fpCurrentStudentId);
            formData.append('reset_token', fpCurrentResetToken);
            formData.append('new_password', newPass);
            formData.append('confirm_password', confPass);

            const res = await fetch(`${API_URL}?action=submitPasswordReset`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถเปลี่ยนรหัสผ่านได้',
                    text: json.message || 'เกิดข้อผิดพลาดในการบันทึกรหัสผ่าน กรุณาลองใหม่อีกครั้ง',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            // SUCCESS!
            closeForgotPasswordModal();

            Swal.fire({
                icon: 'success',
                title: 'ตั้งรหัสผ่านใหม่สำเร็จ!',
                text: 'ท่านสามารถเข้าสู่ระบบด้วยรหัสผ่านใหม่ได้ทันทีครับ',
                confirmButtonColor: '#f15927',
                confirmButtonText: '<i class="ph-bold ph-sign-in"></i> เข้าสู่ระบบทันที'
            }).then(() => {
                // Open login modal with student_id prefilled
                openNonThaidAuthModal();
                const sidInput = document.getElementById('non-thaid-input-sid');
                if (sidInput && fpCurrentStudentId) {
                    sidInput.value = fpCurrentStudentId;
                    handleNonThaidSidInput(sidInput);
                }
            });

        } catch (err) {
            console.error(err);
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง', 'error');
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            }
        }
    }

    function togglePasswordVisibility(inputId, btnEl) {
        const input = document.getElementById(inputId);
        if (!input) return;
        const isPassword = input.type === 'password';
        input.type = isPassword ? 'text' : 'password';
        const icon = btnEl?.querySelector('i');
        if (icon) {
            icon.className = isPassword ? 'ph-bold ph-eye-slash text-base text-[#f15927]' : 'ph-bold ph-eye text-base';
        }
    }

    async function handleSendAlumniOtp() {
        if (!currentVerifyStudentId) return;

        const btn = document.getElementById('btn-send-otp');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-lg"></i> <span>กำลังส่ง OTP...</span>`;

        try {
            const formData = new FormData();
            formData.append('action', 'sendAlumniOtp');
            formData.append('student_id', currentVerifyStudentId);

            const token = getCsrfToken();
            const res = await fetch(`${API_URL}?action=sendAlumniOtp`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: token ? { 'X-CSRF-TOKEN': token } : {}
            });
            const json = await res.json();

            if (json.csrf_token) {
                updateCsrfToken(json.csrf_token);
            }

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่ง OTP ได้',
                    text: json.message || 'เกิดข้อผิดพลาดในการส่ง OTP',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            // Switch to Step 2: enter OTP
            document.getElementById('otp-request-step').classList.add('hidden');
            document.getElementById('otp-verify-step').classList.remove('hidden');

            const input = document.getElementById('otp-code-input');
            if (input) {
                input.value = '';
                setTimeout(() => input.focus(), 200);
            }

            // Start countdowns
            startOtpTimers(json.expires_seconds || 600);

            Swal.fire({
                toast: true,
                position: 'top-end',
                icon: 'success',
                title: 'ส่งรหัส OTP ไปยังอีเมลแล้ว',
                showConfirmButton: false,
                timer: 3000
            });
        } catch (e) {
            console.error(e);
            Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อ กรุณาลองใหม่อีกครั้ง', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }


    function startOtpTimers(totalSeconds) {
        if (otpCountdownTimer) clearInterval(otpCountdownTimer);
        if (resendCountdownTimer) clearInterval(resendCountdownTimer);

        otpExpirySeconds = totalSeconds || 600;
        resendSeconds = 60;

        const countdownEl = document.getElementById('otp-countdown');
        const resendBtn = document.getElementById('btn-resend-otp');
        const resendCountEl = document.getElementById('resend-countdown');

        resendBtn.disabled = true;
        if (resendCountEl) resendCountEl.textContent = resendSeconds;

        otpCountdownTimer = setInterval(() => {
            otpExpirySeconds--;
            if (otpExpirySeconds <= 0) {
                clearInterval(otpCountdownTimer);
                countdownEl.textContent = '00:00 (หมดอายุ)';
                countdownEl.classList.add('text-rose-500');
            } else {
                const mins = Math.floor(otpExpirySeconds / 60);
                const secs = otpExpirySeconds % 60;
                countdownEl.textContent = `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`;
            }
        }, 1000);

        resendCountdownTimer = setInterval(() => {
            resendSeconds--;
            if (resendSeconds <= 0) {
                clearInterval(resendCountdownTimer);
                resendBtn.disabled = false;
                resendBtn.innerHTML = `<i class="ph-bold ph-arrows-clockwise"></i> ขอรหัสใหม่`;
            } else {
                resendBtn.innerHTML = `ขอรหัสใหม่ (<span id="resend-countdown">${resendSeconds}</span>s)`;
            }
        }, 1000);
    }

    async function handleVerifyAlumniOtp() {
        const code = document.getElementById('otp-code-input')?.value.trim();
        if (!code || code.length !== 6) {
            Swal.fire('แจ้งเตือน', 'กรุณากรอกรหัส OTP ให้ครบ 6 หลัก', 'warning');
            return;
        }

        const btn = document.getElementById('btn-verify-otp');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin text-lg"></i> <span>กำลังตรวจสอบ...</span>`;

        try {
            const formData = new FormData();
            formData.append('action', 'verifyAlumniOtp');
            formData.append('student_id', currentVerifyStudentId);
            formData.append('otp_code', code);

            const token = getCsrfToken();
            const res = await fetch(`${API_URL}?action=verifyAlumniOtp`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: token ? { 'X-CSRF-TOKEN': token } : {}
            });
            const json = await res.json();

            if (json.csrf_token) {
                updateCsrfToken(json.csrf_token);
            }

            if (!json.success) {
                Swal.fire({
                    icon: 'error',
                    title: 'ยืนยันรหัสไม่สำเร็จ',
                    text: json.message || 'รหัส OTP ไม่ถูกต้อง',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            // OTP Verified successfully!
            onIdentityVerificationSuccess(json, 'otp');
        } catch (e) {
            console.error(e);
            Swal.fire('ข้อผิดพลาด', 'เกิดข้อผิดพลาดในการตรวจสอบ กรุณาลองใหม่อีกครั้ง', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }


    function onIdentityVerificationSuccess(json, method = 'otp') {
        closeAlumniOtpModal();
        closeThaidQrModal();
        closeNonThaidAuthModal();
        stopGatewayThaidTimers();
        isVerifiedAlumni = true;

        const gateway = document.getElementById('alumni-thaid-gateway');
        const form = document.getElementById('alumni-profile-form');
        if (gateway) gateway.classList.add('hidden');
        if (form) form.classList.remove('hidden');

        if (json.edit_token) {
            document.getElementById('alumni-edit-token').value = json.edit_token;
        }

        // ดึงข้อมูลระบุตัวตนนักศึกษา (ชื่อ-สกุล, รหัสนักศึกษา, เลขบัตรประชาชน, อีเมล)
        const stdData = json.student_data || {};
        const sidToFill = json.student_id || stdData.student_id || json.alumni?.student_id || '';
        const emailToFill = json.email || stdData.email || json.alumni?.contact_email || '';
        const cidToFill = json.citizen_id || stdData.citizen_id || json.alumni?.citizen_id || '';

        const verifiedInfo = {
            student_id: sidToFill,
            prefix: stdData.prefix || json.alumni?.prefix || '',
            first_name: stdData.first_name || json.alumni?.first_name || '',
            last_name: stdData.last_name || json.alumni?.last_name || '',
            nickname: stdData.nickname || json.alumni?.nickname || '',
            full_name: stdData.full_name || (stdData.first_name ? [stdData.prefix, stdData.first_name, stdData.last_name].filter(Boolean).join(' ') : (json.alumni?.first_name ? [json.alumni?.prefix, json.alumni?.first_name, json.alumni?.last_name].filter(Boolean).join(' ') : '')),
            citizen_id: cidToFill,
            email: emailToFill
        };
        updateVerifiedStudentCard(verifiedInfo);

        if (sidToFill && document.getElementById('alumni-student-id')) {
            document.getElementById('alumni-student-id').value = sidToFill;
        }
        if (emailToFill && document.getElementById('alumni-email')) {
            document.getElementById('alumni-email').value = emailToFill;
        }
        if (cidToFill && document.getElementById('alumni-citizen-id')) {
            document.getElementById('alumni-citizen-id').value = cidToFill;
        }
        if (verifiedInfo.prefix && document.getElementById('alumni-prefix')) {
            document.getElementById('alumni-prefix').value = verifiedInfo.prefix;
        }
        if (verifiedInfo.first_name && document.getElementById('alumni-first-name')) {
            document.getElementById('alumni-first-name').value = verifiedInfo.first_name;
        }
        if (verifiedInfo.last_name && document.getElementById('alumni-last-name')) {
            document.getElementById('alumni-last-name').value = verifiedInfo.last_name;
        }
        if (verifiedInfo.nickname && document.getElementById('alumni-nickname')) {
            document.getElementById('alumni-nickname').value = verifiedInfo.nickname;
        }

        const banner = document.getElementById('alumni-edit-mode-banner');
        const badge = document.getElementById('alumni-edit-mode-badge');
        if (banner) banner.classList.remove('hidden');
        if (badge) {
            if (method === 'direct') {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-2xs flex items-center gap-1.5';
                badge.innerHTML = `<i class="ph-bold ph-check-circle"></i> <span>รหัสนักศึกษา & รหัสผ่าน ยืนยันแล้ว</span>`;
            } else if (method === 'otp') {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-600 text-white shadow-2xs flex items-center gap-1.5';
                badge.innerHTML = `<i class="ph-bold ph-envelope-simple-check"></i> <span>ยืนยันผ่าน OTP อีเมลแล้ว</span>`;
            } else if (method === 'identity') {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-indigo-700 text-white shadow-2xs flex items-center gap-1.5';
                badge.innerHTML = `<i class="ph-bold ph-shield-check"></i> <span>ยืนยันด้วยรหัสนักศึกษาแล้ว</span>`;
            } else {
                badge.className = 'px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#333333] text-white shadow-2xs flex items-center gap-1.5';
                badge.innerHTML = `<i class="ph-bold ph-student"></i> <span>ขึ้นทะเบียนศิษย์เก่าใหม่</span>`;
            }
        }

        const isReg = Boolean(json.is_registered);
        if (json.alumni) {
            populateAlumniFormData(json.alumni, isReg, method);
        } else {
            document.getElementById('alumni-major').value = stdData.major || '';
            document.getElementById('alumni-program-type').value = stdData.program_type || '';
            parseAndSetBatchGen(json.suggested_batch_gen || '');
            document.getElementById('alumni-grad-year').value = '';
            if (stdData.prefix) document.getElementById('alumni-prefix').value = stdData.prefix;
            if (stdData.first_name) document.getElementById('alumni-first-name').value = stdData.first_name;
            if (stdData.last_name) document.getElementById('alumni-last-name').value = stdData.last_name;
        }

        const verifyBadge = document.getElementById('student-verify-badge');
        if (verifyBadge) verifyBadge.classList.remove('hidden');

        updateCompletenessMeter();

        if (pendingLeadershipApply) {
            setTimeout(triggerLeadershipFormFocus, 350);
        } else {
            form?.scrollIntoView({ behavior: 'smooth', block: 'start' });
        }

        // Check if initial login with default password or forced password change (5-Tier Responsive Alert)
        if (json.is_initial_login || json.force_change_password) {
            Swal.fire({
                icon: 'warning',
                title: '<div class="swal-5tier-title font-extrabold text-slate-900 tracking-tight leading-snug">กรุณาตั้งรหัสผ่านใหม่ &amp; ระบุ <span class="whitespace-nowrap text-[#f15927]">E-mail</span></div>',
                html: '<div class="swal-5tier-body text-left space-y-2.5 sm:space-y-3.5 leading-relaxed">' +
                      '  <div class="p-2.5 sm:p-3 2xl:p-4 rounded-xl sm:rounded-2xl bg-slate-50 border border-slate-200/80 text-slate-700 flex items-center gap-2 sm:gap-2.5 text-xs sm:text-sm 2xl:text-base">' +
                      '    <i class="ph-bold ph-info text-base sm:text-lg 2xl:text-xl text-[#1b3e85] shrink-0"></i>' +
                      '    <span class="min-w-0">เนื่องจากท่านเข้าใช้งานด้วย <strong class="text-slate-900 font-bold">รหัสผ่านเริ่มต้น (รหัสนักศึกษา)</strong></span>' +
                      '  </div>' +
                      '  <div class="p-2.5 sm:p-3.5 2xl:p-4.5 rounded-xl sm:rounded-2xl bg-rose-50 border border-rose-200/90 text-rose-800 flex items-start gap-2 sm:gap-2.5 text-xs sm:text-sm 2xl:text-base">' +
                      '    <i class="ph-fill ph-shield-warning text-base sm:text-lg 2xl:text-xl text-rose-600 shrink-0 mt-0.5"></i>' +
                      '    <div class="leading-relaxed min-w-0">' +
                      '      <strong class="font-bold text-rose-700">ระบบบังคับให้ตั้งรหัสผ่านใหม่และระบุ <span class="whitespace-nowrap">E-mail</span></strong> เพื่อความปลอดภัยของข้อมูล' +
                      '    </div>' +
                      '  </div>' +
                      '  <p class="text-[11px] sm:text-xs 2xl:text-sm text-slate-500 leading-relaxed px-1">' +
                      '    กรุณาระบุ <span class="whitespace-nowrap">E-mail</span> ที่ถูกต้องและตั้งรหัสผ่านใหม่ (อย่างน้อย 6 ตัวอักษร) ก่อนเริ่มเข้าใช้งานระบบครับ' +
                      '  </p>' +
                      '</div>',
                confirmButtonText: '<i class="ph-bold ph-key text-base sm:text-lg"></i> <span>ดำเนินการทันที</span>',
                confirmButtonColor: '#f15927',
                allowOutsideClick: false,
                allowEscapeKey: false,
                showCancelButton: false,
                customClass: {
                    popup: 'swal-5tier-forced-pwd rounded-2xl sm:rounded-3xl 2xl:rounded-[32px] font-sans shadow-2xl border border-slate-100',
                    title: 'p-0 mb-3 sm:mb-4 text-center',
                    htmlContainer: 'm-0 p-0',
                    confirmButton: 'w-full sm:w-auto rounded-xl sm:rounded-2xl 2xl:rounded-3xl text-xs sm:text-sm 2xl:text-base font-bold px-6 sm:px-8 2xl:px-10 py-3 sm:py-3.5 2xl:py-4 shadow-md shadow-[#f15927]/25 hover:shadow-lg active:scale-95 transition-all cursor-pointer'
                }
            }).then((res) => {
                if (res.isConfirmed) {
                    openSetNewPasswordModal(sidToFill, true, true);
                }
            });
        } else {
            Swal.fire({
                icon: 'success',
                title: 'เข้าสู่ระบบสำเร็จ!',
                text: json.message || 'ระบบดึงข้อมูลระบุตัวตนและข้อมูลนักศึกษาเรียบร้อยแล้ว กรุณากรอกและปรับปรุงข้อมูลโปรไฟล์ของท่านครับ',
                confirmButtonColor: '#f15927'
            });
        }
    }

    function formatBatchGenString(code, batch) {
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

    function syncBatchGenInputs() {
        const codeEl = document.getElementById('alumni-student-code');
        const batchEl = document.getElementById('alumni-batch-number');
        const hiddenEl = document.getElementById('alumni-batch-gen');
        if (codeEl && batchEl && hiddenEl) {
            hiddenEl.value = formatBatchGenString(codeEl.value, batchEl.value);
        }
    }

    function parseAndSetBatchGen(batchGenStr) {
        const codeEl = document.getElementById('alumni-student-code');
        const batchEl = document.getElementById('alumni-batch-number');
        const hiddenEl = document.getElementById('alumni-batch-gen');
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
        if (codeMatch) {
            extractedCode = codeMatch[1].trim();
        }

        const batchMatch = str.match(/(?:รุ่น|batch)(?:ที่)?\s*[:.-]?\s*([A-Za-z0-9/_-]+)/i);
        if (batchMatch) {
            extractedBatch = batchMatch[1].trim();
        }

        if (!codeMatch && !batchMatch) {
            if (/^\d{2}$/.test(str)) {
                extractedCode = str;
            } else {
                extractedCode = str;
            }
        }

        codeEl.value = extractedCode;
        batchEl.value = extractedBatch;
        hiddenEl.value = formatBatchGenString(extractedCode, extractedBatch) || str;
    }

    function populateAlumniFormData(a, isRegistered = false, method = '') {
        if (!a) return;

        // กรณีผู้ที่เคยลงทะเบียนในระบบศิษย์เก่าแล้ว (isRegistered) หรือมีข้อมูลเดิม: แสดงข้อมูลตามระบบ
        // กรณีขึ้นทะเบียนใหม่: ให้ผู้ใช้งานกรอกเอง
        if (isRegistered || a.id) {
            if (a.prefix) setPrefixUI(a.prefix);
            else setPrefixUI('');
            if (a.first_name) document.getElementById('alumni-first-name').value = a.first_name;
            if (a.last_name) document.getElementById('alumni-last-name').value = a.last_name;
            if (a.nickname) document.getElementById('alumni-nickname').value = a.nickname;
            if (a.major) document.getElementById('alumni-major').value = a.major;
            if (a.program_type) document.getElementById('alumni-program-type').value = a.program_type;
            parseAndSetBatchGen(a.batch_gen || '');
            if (a.grad_year) document.getElementById('alumni-grad-year').value = a.grad_year;
            if (a.higher_education) document.getElementById('alumni-higher-education').value = a.higher_education;
            if (document.getElementById('alumni-address')) document.getElementById('alumni-address').value = a.address || '';
            if (a.citizen_id) {
                const inputCid = document.getElementById('alumni-citizen-id');
                if (inputCid) inputCid.value = a.citizen_id;
                currentVerifiedCitizenId = a.citizen_id;
                renderVerifiedCitizenId();
            }
            updateVerifiedStudentCard({
                student_id: a.student_id,
                prefix: a.prefix,
                first_name: a.first_name,
                last_name: a.last_name,
                nickname: a.nickname,
                citizen_id: a.citizen_id,
                email: a.contact_email
            });
        } else {
            // New alumnus: do NOT wipe name fields if already populated from student record
            if (!document.getElementById('alumni-first-name')?.value) {
                if (document.getElementById('alumni-first-name')) document.getElementById('alumni-first-name').value = '';
            }
            if (!document.getElementById('alumni-last-name')?.value) {
                if (document.getElementById('alumni-last-name')) document.getElementById('alumni-last-name').value = '';
            }
            if (!document.getElementById('alumni-nickname')?.value) {
                if (document.getElementById('alumni-nickname')) document.getElementById('alumni-nickname').value = '';
            }
            document.getElementById('alumni-major').value = '';
            document.getElementById('alumni-program-type').value = '';
            parseAndSetBatchGen('');
            document.getElementById('alumni-grad-year').value = '';
            document.getElementById('alumni-higher-education').value = '';
            if (document.getElementById('alumni-address')) document.getElementById('alumni-address').value = '';
        }

        const savedStatus = (a.work_status || 'employed').split(',')[0].trim();
        const statusRadio = document.querySelector(`input[name="work_status"][value="${savedStatus}"]`) || document.querySelector('input[name="work_status"][value="employed"]');
        if (statusRadio) {
            statusRadio.checked = true;
        }

        if (a.career_field) document.getElementById('alumni-career-field').value = a.career_field;
        document.getElementById('alumni-company').value = a.company || '';
        document.getElementById('alumni-position').value = a.position || '';
        document.getElementById('alumni-province').value = a.work_province || '';
        document.getElementById('alumni-work-mode').value = a.work_mode || '';
        document.getElementById('alumni-experience-years').value = a.experience_years || '';
        document.getElementById('alumni-company-lat').value = a.company_lat || '';
        document.getElementById('alumni-company-lng').value = a.company_lng || '';
        document.getElementById('alumni-salary').value = a.salary_range || '';
        document.getElementById('alumni-skills').value = a.skills || '';
        document.getElementById('alumni-portfolio-url').value = a.portfolio_url || '';
        document.getElementById('alumni-achievements').value = a.achievements || '';

        // Leadership & Network Drivers role population
        if (a.alumni_role) {
            const cbLdr = document.getElementById('alumni-is-leadership');
            if (cbLdr) cbLdr.checked = true;
            setAlumniRoleValue(a.alumni_role);
            const targetRadio = document.querySelector(`input[name="alumni_role_radio"][value="${a.alumni_role}"]`);
            if (targetRadio) targetRadio.checked = true;
            toggleLeadershipRoleBox(true);
        } else {
            const cbLdr = document.getElementById('alumni-is-leadership');
            if (cbLdr) cbLdr.checked = false;
            setAlumniRoleValue('');
            toggleLeadershipRoleBox(false);
        }

        document.getElementById('alumni-can-mentor').checked = Number(a.can_mentor) === 1;
        toggleMentorTopicsBox();
        const savedTopics = (a.mentor_topics || '').split(',').map(s => s.trim());
        document.querySelectorAll('#mentor-topics-checkboxes input[name="mentor_topics[]"]').forEach(cb => {
            cb.checked = savedTopics.includes(cb.value);
        });

        document.getElementById('alumni-can-speaker').checked = Number(a.can_speaker) === 1;
        document.getElementById('alumni-has-vacancy').checked = Number(a.has_job_vacancy) === 1;
        document.getElementById('alumni-vacancy-detail').value = a.job_vacancy_detail || '';
        toggleVacancyDetail();

        document.getElementById('alumni-quote').value = a.alumni_quote || '';
        document.getElementById('alumni-email').value = a.contact_email || '';
        document.getElementById('alumni-phone').value = a.contact_phone || '';
        document.getElementById('alumni-line').value = a.social_line || '';
        document.getElementById('alumni-facebook').value = a.social_facebook || '';
        document.getElementById('alumni-linkedin').value = a.social_linkedin || '';
        document.getElementById('alumni-is-public').checked = a.is_public !== undefined ? Number(a.is_public) === 1 : true;

        const rightsSection = document.getElementById('alumni-pdpa-rights-section');
        if (rightsSection) {
            if (isRegistered || a.id) {
                rightsSection.classList.remove('hidden');
                updatePublishButtonUI(a.is_public !== undefined ? Number(a.is_public) === 1 : true);
            } else {
                rightsSection.classList.add('hidden');
            }
        }

        if (a.profile_image) {
            const preview = document.getElementById('alumni-photo-preview');
            const placeholder = document.getElementById('alumni-photo-placeholder');
            const btnRemove = document.getElementById('btn-remove-photo');
            preview.src = `uploads/profiles/${a.profile_image}`;
            preview.classList.remove('hidden');
            placeholder.classList.add('hidden');
            btnRemove.classList.remove('hidden');
        }

        syncWorkStatusUI();
        syncSkillsUI();
        updateCompletenessMeter();
    }

    function resetAlumniFormToNew() {
        document.getElementById('alumni-profile-form').reset();
        document.getElementById('alumni-edit-token').value = '';
        parseAndSetBatchGen('');
        const rightsSection = document.getElementById('alumni-pdpa-rights-section');
        if (rightsSection) rightsSection.classList.add('hidden');
        const banner = document.getElementById('alumni-edit-mode-banner');
        if (banner) banner.classList.add('hidden');
        const badge = document.getElementById('student-verify-badge');
        if (badge) badge.classList.add('hidden');
        clearAlumniPhotoPreview();
        syncWorkStatusUI();
        syncSkillsUI();
        updateCompletenessMeter();
        Swal.fire({
            toast: true,
            position: 'top-end',
            icon: 'info',
            title: 'รีเซ็ตฟอร์มเรียบร้อยแล้ว',
            showConfirmButton: false,
            timer: 1500
        });
    }

    // =========================================================================
    // STUDENT ID LOOKUP & AUTO-PREFILL
    // =========================================================================
    async function lookupAlumniStudent() {
        const studentId = document.getElementById('alumni-student-id')?.value.trim() || '';
        if (!studentId) {
            Swal.fire('แจ้งเตือน', 'กรุณากรอกรหัสนักศึกษาก่อนกดตรวจสอบ', 'warning');
            return;
        }

        const btn = document.getElementById('btn-check-student');
        const origHtml = btn ? btn.innerHTML : '';
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> กำลังตรวจสอบ...`;
        }

        try {
            const formData = new FormData();
            formData.append('action', 'checkAlumniStudent');
            formData.append('student_id', studentId);
            const editToken = document.getElementById('alumni-edit-token')?.value || '';
            if (editToken) {
                formData.append('edit_token', editToken);
            }

            const res = await fetch(`${API_URL}?action=checkAlumniStudent`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            });
            const json = await res.json();

            if (json.csrf_token) {
                updateCsrfToken(json.csrf_token);
            }

            if (!json.success) {
                Swal.fire({
                    title: 'ไม่พบข้อมูล',
                    text: json.message || 'ไม่พบรหัสนักศึกษา',
                    icon: 'warning',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            // If alumnus is already registered and requires identity verification
            if (json.requires_otp) {
                openAlumniOtpModal(json.student_id, json.masked_email, json.first_name, json.has_email);
                return;
            }

            const badge = document.getElementById('student-verify-badge');
            if (badge) badge.classList.remove('hidden');

            if (json.is_verified_editor) {
                const banner = document.getElementById('alumni-edit-mode-banner');
                if (banner) banner.classList.remove('hidden');
            }

            // Update verified card and student data if available
            if (json.student_data) {
                updateVerifiedStudentCard(json.student_data);
                if (json.student_data.prefix && !document.getElementById('alumni-prefix').value) document.getElementById('alumni-prefix').value = json.student_data.prefix;
                if (json.student_data.first_name && !document.getElementById('alumni-first-name').value) document.getElementById('alumni-first-name').value = json.student_data.first_name;
                if (json.student_data.last_name && !document.getElementById('alumni-last-name').value) document.getElementById('alumni-last-name').value = json.student_data.last_name;
                if (json.student_data.nickname && !document.getElementById('alumni-nickname').value) document.getElementById('alumni-nickname').value = json.student_data.nickname;
                if (json.student_data.major && !document.getElementById('alumni-major').value) document.getElementById('alumni-major').value = json.student_data.major;
                if (json.student_data.program_type && !document.getElementById('alumni-program-type').value) document.getElementById('alumni-program-type').value = json.student_data.program_type;
                if (json.student_data.email && document.getElementById('alumni-email') && !document.getElementById('alumni-email').value) document.getElementById('alumni-email').value = json.student_data.email;
            }

            // Pre-fill existing alumni or student data if available
            if (json.alumni) {
                populateAlumniFormData(json.alumni, Boolean(json.is_registered));
                Swal.fire({
                    icon: 'success',
                    title: json.is_registered ? 'ดึงข้อมูลศิษย์เก่าสำเร็จ' : 'ดึงข้อมูลพื้นฐานสำเร็จ',
                    text: json.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            } else {
                if (!json.student_data?.major) document.getElementById('alumni-major').value = '';
                if (!json.student_data?.program_type) document.getElementById('alumni-program-type').value = '';
                parseAndSetBatchGen(json.suggested_batch_gen || '');
                document.getElementById('alumni-grad-year').value = '';
                updateCompletenessMeter();
                Swal.fire({
                    icon: 'info',
                    title: 'พร้อมขึ้นทะเบียนศิษย์เก่าใหม่',
                    text: json.message,
                    timer: 2000,
                    showConfirmButton: false
                });
            }
        } catch (e) {
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อระบบได้', 'error');
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    async function handleSaveAlumniProfile(event) {
        event.preventDefault();
        const btn = document.getElementById('btn-save-alumni');
        const origHtml = btn.innerHTML;

        const pdpaConsent = document.getElementById('alumni-pdpa-consent');
        if (pdpaConsent && !pdpaConsent.checked) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณายินยอมตามข้อตกลง PDPA',
                text: 'กรุณากดเลือกยินยอมการประมวลผลข้อมูลส่วนบุคคลตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 เพื่อบันทึกข้อมูลทำเนียบศิษย์เก่า',
                confirmButtonColor: '#f15927'
            });
            return;
        }

        // Ensure student_id is populated from verified card if empty
        let currentSid = document.getElementById('alumni-student-id')?.value.trim();
        if (!currentSid) {
            const cardSid = document.getElementById('verified-display-sid')?.textContent.trim() || document.getElementById('verified-display-sid')?.value?.trim();
            if (cardSid && cardSid !== '-') {
                document.getElementById('alumni-student-id').value = cardSid;
            }
        }

        // Ensure email is synchronized from verified card to contact_email if set
        const topEmailVal = document.getElementById('alumni-email-verified')?.value.trim();
        const contactEmailEl = document.getElementById('alumni-email');
        if (topEmailVal && contactEmailEl) {
            contactEmailEl.value = topEmailVal;
        } else if (!topEmailVal && contactEmailEl && contactEmailEl.value.trim()) {
            const topEl = document.getElementById('alumni-email-verified');
            if (topEl) topEl.value = contactEmailEl.value.trim();
        }

        // Ensure prefix, first_name, last_name are populated from verified card if empty
        let prefixVal = document.getElementById('alumni-prefix')?.value.trim();
        let firstNameVal = document.getElementById('alumni-first-name')?.value.trim();
        let lastNameVal = document.getElementById('alumni-last-name')?.value.trim();

        if (!firstNameVal || !lastNameVal) {
            const cardName = document.getElementById('verified-display-fullname')?.textContent.trim() || '';
            if (cardName && cardName !== '-') {
                let clean = cardName.replace(/\s*\([^)]*\)\s*$/, '').trim();
                const standardPrefixes = ['ว่าที่ ร.ต.หญิง', 'ว่าที่ ร.ต.', 'ผศ.ดร.', 'อ.ดร.', 'ดร.', 'ผศ.', 'นาย', 'นางสาว', 'นาง'];
                for (const p of standardPrefixes) {
                    if (clean.startsWith(p)) {
                        if (!prefixVal) {
                            prefixVal = p;
                            if (document.getElementById('alumni-prefix')) document.getElementById('alumni-prefix').value = p;
                        }
                        clean = clean.substring(p.length).trim();
                        break;
                    }
                }
                const parts = clean.split(/\s+/);
                if (parts.length > 0 && !firstNameVal) {
                    firstNameVal = parts[0];
                    if (document.getElementById('alumni-first-name')) document.getElementById('alumni-first-name').value = parts[0];
                }
                if (parts.length > 1 && !lastNameVal) {
                    lastNameVal = parts.slice(1).join(' ');
                    if (document.getElementById('alumni-last-name')) document.getElementById('alumni-last-name').value = lastNameVal;
                }
            }
        }

        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> กำลังบันทึกข้อมูล...`;

        async function submitProfileForm(tokenToUse) {
            syncBatchGenInputs();
            const form = document.getElementById('alumni-profile-form');
            const formData = new FormData(form);
            formData.append('action', 'saveAlumniProfile');
            formData.set('csrf_token', tokenToUse);
            formData.set('pdpa_consent', '1');
            formData.set('batch_gen', document.getElementById('alumni-batch-gen')?.value || '');
            formData.set('student_code', document.getElementById('alumni-student-code')?.value || '');
            formData.set('batch_number', document.getElementById('alumni-batch-number')?.value || '');

            if (compressedPhotoBlob) {
                formData.delete('profile_photo');
                formData.append('profile_photo', compressedPhotoBlob, 'profile.jpg');
            } else {
                const photoInput = document.getElementById('alumni-profile-photo');
                if (photoInput && photoInput.files && photoInput.files[0]) {
                    try {
                        const compressed = await compressImageFile(photoInput.files[0], 1200, 1200, 0.85);
                        if (compressed) {
                            formData.delete('profile_photo');
                            formData.append('profile_photo', compressed, 'profile.jpg');
                        }
                    } catch (err) {
                        console.warn('Fallback compression on submit failed:', err);
                    }
                }
            }

            const selectedStatus = document.querySelector('input[name="work_status"]:checked')?.value || 'employed';
            formData.set('work_status', selectedStatus);

            const checkedTopics = Array.from(document.querySelectorAll('#mentor-topics-checkboxes input[name="mentor_topics[]"]:checked')).map(cb => cb.value);
            formData.delete('mentor_topics[]');
            formData.append('mentor_topics', checkedTopics.join(', '));

            formData.set('can_mentor', document.getElementById('alumni-can-mentor').checked ? '1' : '0');
            formData.set('can_speaker', document.getElementById('alumni-can-speaker').checked ? '1' : '0');
            formData.set('has_job_vacancy', document.getElementById('alumni-has-vacancy').checked ? '1' : '0');
            formData.set('is_public', document.getElementById('alumni-is-public').checked ? '1' : '0');
            formData.set('alumni_role', document.getElementById('alumni-role-input')?.value || '');

            const res = await fetch(`${API_URL}?action=saveAlumniProfile`, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    'X-CSRF-TOKEN': tokenToUse
                }
            });

            const rawText = await res.text();
            let json = null;
            try {
                json = JSON.parse(rawText);
            } catch (parseErr) {
                const jsonMatch = rawText.match(/\{[\s\S]*\}/);
                if (jsonMatch) {
                    try {
                        json = JSON.parse(jsonMatch[0]);
                    } catch (e2) { }
                }
            }

            if (!json) {
                throw new Error(rawText || 'Server returned invalid response');
            }

            return { res, json };
        }

        try {
            let currentToken = getCsrfToken();
            if (!currentToken) {
                currentToken = await fetchFreshCsrfToken();
            }

            let { res, json } = await submitProfileForm(currentToken);

            // Auto retry once if session had expired or CSRF was out of sync
            if (!json.success && (json.csrf_error || res.status === 403)) {
                const freshToken = json.csrf_token || await fetchFreshCsrfToken();
                if (freshToken && freshToken !== currentToken) {
                    updateCsrfToken(freshToken);
                    const retry = await submitProfileForm(freshToken);
                    res = retry.res;
                    json = retry.json;
                }
            }

            if (!json.success) {
                if (json.requires_otp) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ต้องยืนยันตัวตนก่อนบันทึก',
                        text: json.message || 'กรุณายืนยันรหัส OTP เพื่อความปลอดภัยในการบันทึกข้อมูล',
                        confirmButtonColor: '#f15927'
                    }).then(() => {
                        lookupAlumniStudent();
                    });
                    return;
                }
                Swal.fire({
                    title: 'ไม่สามารถบันทึกได้',
                    text: json.message || 'กรุณาตรวจสอบข้อมูลอีกครั้ง',
                    icon: 'error',
                    confirmButtonColor: '#f15927'
                });
                return;
            }

            if (json.csrf_token) {
                updateCsrfToken(json.csrf_token);
            }

            if (!json.survey_submitted) {
                // ยังไม่ได้ตอบแบบสอบถามภาวะการมีงานทำ -> แสดงป๊อปอัปแจ้งเตือนและพาไปทำแบบสอบถามอัตโนมัติ
                let timerInterval;
                const surveyUrl = `graduate-survey?student_id=${encodeURIComponent(json.student_id || '')}&from=alumni_reg`;

                await Swal.fire({
                    title: '<span class="text-emerald-600 font-bold">🎉 บันทึกข้อมูลศิษย์เก่าสำเร็จ!</span>',
                    html: `
                        <div class="text-left text-xs sm:text-sm text-slate-600 space-y-3 pt-2">
                            <p class="font-medium text-slate-800">
                                ${json.message || 'ข้อมูลศิษย์เก่าของท่านได้รับการบันทึกลงระบบทำเนียบศิษย์เก่าเรียบร้อยแล้ว'}
                            </p>
                            <div class="p-3.5 rounded-xl bg-orange-50 border border-orange-200 text-orange-950 text-xs space-y-1.5">
                                <div class="font-bold flex items-center gap-1.5 text-orange-700">
                                    <i class="ph-bold ph-clipboard-text text-base"></i>
                                    <span>ขั้นตอนสำคัญ: แบบสอบถามภาวะการมีงานทำของบัณฑิต</span>
                                </div>
                                <p class="text-slate-600 leading-relaxed">
                                    ระบบได้ <strong>ดึงข้อมูลส่วนตัวและสถานที่ทำงานที่ท่านเพิ่งบันทึก</strong> ไปแสดงไว้ในแบบสอบถามให้เรียบร้อยแล้ว ไม่ต้องพิมพ์ซ้ำ เพียงตอบคำถามเกี่ยวกับการสมัครงานและประเมินตนเองอีก 1–2 นาทีครับ
                                </p>
                            </div>
                            <p class="text-center text-slate-500 text-xs pt-1">
                                กำลังพาท่านเข้าสู่หน้าแบบสอบถามใน <strong id="swal-timer-sec" class="text-orange-600 font-mono text-sm">3</strong> วินาที...
                            </p>
                        </div>
                    `,
                    icon: 'success',
                    showCancelButton: true,
                    confirmButtonText: '<i class="ph-bold ph-arrow-right"></i> ไปทำแบบสอบถามทันที',
                    cancelButtonText: 'ไว้ทำภายหลัง / อยู่หน้านี้ต่อ',
                    confirmButtonColor: '#ea580c',
                    cancelButtonColor: '#64748b',
                    timer: 3500,
                    timerProgressBar: true,
                    didOpen: () => {
                        const secEl = Swal.getHtmlContainer().querySelector('#swal-timer-sec');
                        timerInterval = setInterval(() => {
                            if (secEl) {
                                const left = Math.ceil(Swal.getTimerLeft() / 1000);
                                secEl.textContent = left > 0 ? left : 1;
                            }
                        }, 200);
                    },
                    willClose: () => {
                        clearInterval(timerInterval);
                    }
                }).then((result) => {
                    if (result.isConfirmed || result.dismiss === Swal.DismissReason.timer) {
                        window.location.href = surveyUrl;
                        return;
                    }
                });
            } else {
                // เคยตอบแบบสอบถามแล้ว
                await Swal.fire({
                    icon: 'success',
                    title: 'บันทึกข้อมูลสำเร็จ!',
                    html: `
                        <div class="text-xs sm:text-sm text-slate-600 space-y-2 pt-1 text-center">
                            <p>${json.message || 'ข้อมูลศิษย์เก่าได้รับการบันทึกเรียบร้อยแล้ว'}</p>
                            <p class="text-emerald-700 font-semibold flex items-center justify-center gap-1.5 pt-1">
                                <i class="ph-bold ph-check-circle text-base"></i>
                                <span>ท่านได้ตอบแบบสอบถามภาวะการมีงานทำเรียบร้อยแล้ว ขอบคุณครับ</span>
                            </p>
                        </div>
                    `,
                    confirmButtonColor: '#f15927'
                });
            }

            await loadAlumniStats();
            await loadAlumniDirectory(1);
            switchAlumniMode('directory');
        } catch (e) {
            console.error('Alumni profile submit error:', e);
            Swal.fire({
                title: 'ข้อผิดพลาด',
                text: (e && e.message && !e.message.includes('JSON') && e.message.length < 150) ? e.message : 'เกิดข้อผิดพลาดในการบันทึกข้อมูล กรุณาลองใหม่อีกครั้ง',
                icon: 'error',
                confirmButtonColor: '#f15927'
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    // =========================================================================
    // SECTION 2: CLEAN CAREER & WORK STATUS CONTROLLER
    // =========================================================================
    const STATUS_TITLE_MAP = {
        employed: 'ทำงานประจำ / ข้าราชการ',
        business: 'เจ้าของธุรกิจ / ค้าขาย',
        freelance: 'รับงานอิสระ / ฟรีแลนซ์',
        study: 'กำลังศึกษาต่อ',
        looking: 'กำลังมองหางาน'
    };

    function onWorkStatusChange(radioEl) {
        const selectedVal = document.querySelector('input[name="work_status"]:checked')?.value || 'employed';
        const cfSelect = document.getElementById('alumni-career-field');
        const wmSelect = document.getElementById('alumni-work-mode');

        // Smart prefill assistance if fields are still empty
        if (selectedVal === 'business' && cfSelect && !cfSelect.value) {
            cfSelect.value = 'entrepreneur';
        } else if (selectedVal === 'study' && cfSelect && !cfSelect.value) {
            cfSelect.value = 'other';
        } else if (selectedVal === 'freelance' && wmSelect && !wmSelect.value) {
            wmSelect.value = 'remote';
        }

        syncWorkStatusUI();
        updateCompletenessMeter();
    }

    function syncWorkStatusUI() {
        const allRadios = Array.from(document.querySelectorAll('input[name="work_status"]'));
        let checkedRadio = document.querySelector('input[name="work_status"]:checked');

        if (!checkedRadio && allRadios.length > 0) {
            allRadios[0].checked = true;
            checkedRadio = allRadios[0];
        }

        allRadios.forEach(r => {
            const card = r.nextElementSibling;
            if (card && card.classList.contains('work-status-card')) {
                if (r.checked) {
                    card.classList.add('is-selected');
                } else {
                    card.classList.remove('is-selected');
                }
            }
        });

        const selectedVal = checkedRadio ? checkedRadio.value : 'employed';

        // Update Top Summary Badge
        const summaryBadge = document.getElementById('work-status-summary-badge');
        const statusName = STATUS_TITLE_MAP[selectedVal] || selectedVal;
        if (summaryBadge) {
            summaryBadge.innerHTML = `<i class="ph-fill ph-check-circle text-[#f15927]"></i> <span>${statusName}</span>`;
        }

        // Elements to adapt dynamically
        const titleCareerField = document.getElementById('sec-title-career-field');
        const subCareerField = document.getElementById('sec-sub-career-field');
        const titleWorkDetails = document.getElementById('sec-title-work-details');
        const subWorkDetails = document.getElementById('sec-sub-work-details');
        const titleWorkMode = document.getElementById('sec-title-work-mode');
        const subWorkMode = document.getElementById('sec-sub-work-mode');

        const labelPosition = document.getElementById('label-position');
        const posInput = document.getElementById('alumni-position');
        const fieldCompanyWrapper = document.getElementById('field-company-wrapper');
        const labelCompany = document.getElementById('label-company');
        const compInput = document.getElementById('alumni-company');
        const labelProvince = document.getElementById('label-province');
        const provInput = document.getElementById('alumni-province');
        const labelWorkMode = document.getElementById('label-work-mode');
        const fieldWorkModeWrapper = document.getElementById('field-work-mode-wrapper');
        const fieldSalaryWrapper = document.getElementById('field-salary-wrapper');
        const secMapPicker = document.getElementById('sec-map-picker-box');
        const fieldVacancyWrapper = document.getElementById('field-vacancy-wrapper');
        const vacancyCheckbox = document.getElementById('alumni-has-vacancy');
        const lookingSkillsTip = document.getElementById('looking-job-skills-tip');
        const gridWorkDetails = document.getElementById('sec-grid-work-details');
        const gridWorkMode = document.getElementById('sec-grid-work-mode');

        if (selectedVal === 'looking') {
            if (gridWorkDetails) gridWorkDetails.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4.5';
            if (gridWorkMode) gridWorkMode.className = 'grid grid-cols-1 sm:grid-cols-2 gap-3.5 sm:gap-4.5';
            // 1. หัวข้อกลุ่มงาน
            if (titleCareerField) titleCareerField.textContent = '2. สายงานหรือลักษณะงานที่คุณสนใจมากที่สุด';
            if (subCareerField) subCareerField.textContent = 'เลือกกลุ่มงานที่คุณสนใจ หรือเปิดรับโอกาสในการร่วมงาน';

            // 2. หัวข้อรายละเอียดงาน
            if (titleWorkDetails) titleWorkDetails.textContent = '3. รายละเอียดตำแหน่งและพื้นที่ที่คุณสนใจ';
            if (subWorkDetails) subWorkDetails.textContent = 'ระบุตำแหน่งงานและพื้นที่ที่คุณสนใจ เพื่อให้คณะและเครือข่ายศิษย์เก่าช่วยแนะนำงาน';

            // 3. ปรับตำแหน่งงานเป็น "ตำแหน่งงานที่สนใจ"
            if (labelPosition) labelPosition.innerHTML = 'ตำแหน่งงานหรือสายงานที่สนใจ / เปิดรับโอกาส <span class="text-rose-500">*</span>';
            if (posInput) {
                if (!posInput.value || posInput.placeholder.includes('โปรแกรมเมอร์') || posInput.placeholder.includes('ปริญญาโท')) {
                    posInput.placeholder = 'เช่น Frontend Developer, Data Analyst, ครูคอมพิวเตอร์, เจ้าหน้าที่ไอที';
                }
            }

            // 4. ซ่อนสถานที่ทำงาน (เพราะยังไม่มีที่ทำงาน)
            if (fieldCompanyWrapper) fieldCompanyWrapper.classList.add('hidden');
            if (compInput) compInput.value = '';

            // 5. ปรับจังหวัดเป็น "พื้นที่ที่สะดวกปฏิบัติงาน"
            if (labelProvince) labelProvince.innerHTML = 'จังหวัด / พื้นที่ที่สะดวกปฏิบัติงาน';
            if (provInput) {
                if (!provInput.value || provInput.placeholder.includes('ค้นหา')) {
                    provInput.placeholder = 'เช่น เชียงราย, เชียงใหม่, กรุงเทพมหานคร หรือ Remote';
                }
            }

            // 6. รูปแบบงานที่เปิดรับ
            if (titleWorkMode) titleWorkMode.textContent = '4. รูปแบบงานที่คุณเปิดรับและประสบการณ์';
            if (subWorkMode) subWorkMode.textContent = 'ระบุวิถีการทำงานที่คุณสะดวก และระยะเวลาประสบการณ์ที่ผ่านมา';
            if (fieldWorkModeWrapper) fieldWorkModeWrapper.classList.remove('hidden');
            if (labelWorkMode) labelWorkMode.textContent = 'รูปแบบงานที่พร้อมปฏิบัติงาน (เปิดรับ)';

            // 7. ซ่อนช่วงเงินเดือน (สำหรับคนกำลังมองหางาน)
            if (fieldSalaryWrapper) fieldSalaryWrapper.classList.add('hidden');

            // 8. ซ่อนแผนที่ปักหมุดที่ทำงาน (คนมองหางานยังไม่มีสถานที่ทำงานให้ปักหมุด)
            if (secMapPicker) secMapPicker.classList.add('hidden');

            // 9. ซ่อนตัวเลือกมีตำแหน่งงานว่าง (ผู้มองหางานไม่ควรเป็นผู้เปิดรับพนักงาน)
            if (fieldVacancyWrapper) fieldVacancyWrapper.classList.add('hidden');
            if (vacancyCheckbox && vacancyCheckbox.checked) {
                vacancyCheckbox.checked = false;
                toggleVacancyDetail();
            }

            // 10. แสดงแถบเน้นความสำคัญของ Skills & Portfolio
            if (lookingSkillsTip) lookingSkillsTip.classList.remove('hidden');

        } else if (selectedVal === 'study') {
            // โหมดกำลังศึกษาต่อ
            if (gridWorkDetails) gridWorkDetails.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';
            if (gridWorkMode) gridWorkMode.className = 'grid grid-cols-1 gap-3.5 sm:gap-4.5';

            if (titleCareerField) titleCareerField.textContent = '2. ลักษณะการศึกษาต่อ หรือสาขาที่เกี่ยวข้อง';
            if (subCareerField) subCareerField.textContent = 'เลือกกลุ่มสาขาที่เกี่ยวข้องกับหลักสูตรที่คุณกำลังศึกษาต่อ';

            if (titleWorkDetails) titleWorkDetails.textContent = '3. รายละเอียดหลักสูตรและสถาบันการศึกษา';
            if (subWorkDetails) subWorkDetails.textContent = 'ระบุข้อมูลสถาบันและสาขาวิชาที่คุณกำลังศึกษาต่อ';

            if (labelPosition) labelPosition.innerHTML = 'หลักสูตร / สาขาวิชา / วุฒิที่กำลังศึกษาต่อ <span class="text-rose-500">*</span>';
            if (posInput) {
                if (!posInput.value || posInput.placeholder.includes('โปรแกรมเมอร์') || posInput.placeholder.includes('Frontend Developer')) {
                    posInput.placeholder = 'เช่น ปริญญาโท วิทยาการข้อมูล, ผู้ช่วยวิจัย, ปริญญาเอก คอมพิวเตอร์';
                }
            }

            if (fieldCompanyWrapper) fieldCompanyWrapper.classList.remove('hidden');
            if (labelCompany) labelCompany.innerHTML = 'สถาบันการศึกษา / มหาวิทยาลัย / คณะ <span class="text-rose-500">*</span>';
            if (compInput) {
                if (!compInput.value || compInput.placeholder.includes('ทีดีเทคโนโลยี')) {
                    compInput.placeholder = 'เช่น มหาวิทยาลัยราชภัฏเชียงราย, มหาวิทยาลัยเชียงใหม่, จุฬาฯ';
                }
            }

            if (labelProvince) labelProvince.innerHTML = 'จังหวัดที่ตั้งสถาบันการศึกษา';
            if (provInput) {
                if (!provInput.value || provInput.placeholder.includes('ค้นหา')) {
                    provInput.placeholder = 'เช่น เชียงราย, เชียงใหม่, กรุงเทพมหานคร หรือ ต่างประเทศ';
                }
            }

            if (titleWorkMode) titleWorkMode.textContent = '4. ประสบการณ์ทำงานที่ผ่านมา (ถ้ามี)';
            if (subWorkMode) subWorkMode.textContent = 'ข้อมูลเพิ่มเติมเกี่ยวกับประสบการณ์ทำงานก่อนหรือระหว่างศึกษาต่อ';
            if (fieldWorkModeWrapper) fieldWorkModeWrapper.classList.add('hidden'); // ซ่อน เพราะไม่ได้เข้าทำงานบริษัท

            if (fieldSalaryWrapper) fieldSalaryWrapper.classList.add('hidden'); // ซ่อนรายได้
            if (secMapPicker) secMapPicker.classList.add('hidden'); // ซ่อนแผนที่
            if (fieldVacancyWrapper) fieldVacancyWrapper.classList.add('hidden');
            if (vacancyCheckbox && vacancyCheckbox.checked) {
                vacancyCheckbox.checked = false;
                toggleVacancyDetail();
            }
            if (lookingSkillsTip) lookingSkillsTip.classList.add('hidden');

        } else if (selectedVal === 'freelance') {
            // โหมดฟรีแลนซ์ / รับงานอิสระ
            if (gridWorkDetails) gridWorkDetails.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';
            if (gridWorkMode) gridWorkMode.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';

            if (titleCareerField) titleCareerField.textContent = '2. สายงานที่คุณรับทำฟรีแลนซ์ / ให้บริการหลัก';
            if (subCareerField) subCareerField.textContent = 'เลือกกลุ่มสายงานดิจิทัลที่คุณเชี่ยวชาญและรับงานเป็นหลัก';

            if (titleWorkDetails) titleWorkDetails.textContent = '3. รายละเอียดสายงานฟรีแลนซ์และช่องทางรับงาน';
            if (subWorkDetails) subWorkDetails.textContent = 'กรอกข้อมูลเพื่อให้เพื่อนๆ และรุ่นน้องทราบถึงบริการและช่องทางติดต่อรับงาน';

            if (labelPosition) labelPosition.innerHTML = 'สายงานฟรีแลนซ์ / บริการหลัก <span class="text-rose-500">*</span>';
            if (posInput && (!posInput.value || posInput.placeholder.includes('Frontend Developer') || posInput.placeholder.includes('ปริญญาโท'))) {
                posInput.placeholder = 'เช่น ฟรีแลนซ์พัฒนาเว็บ, Full-Stack Dev, กราฟิกดีไซเนอร์อิสระ, ครีเอเตอร์';
            }

            if (fieldCompanyWrapper) fieldCompanyWrapper.classList.remove('hidden');
            if (labelCompany) labelCompany.innerHTML = 'ชื่อสตูดิโอ / ช่องทางรับงาน / นามแฝง <span class="text-[10px] font-normal text-slate-400">(ไม่บังคับ)</span>';
            if (compInput && (!compInput.value || compInput.placeholder.includes('มหาวิทยาลัยราชภัฏเชียงราย'))) {
                compInput.placeholder = 'เช่น รับงานอิสระ, MyStudio, รับงานผ่าน Fastwork/ออนไลน์';
            }

            if (labelProvince) labelProvince.innerHTML = 'พื้นที่หรือจังหวัดที่รับงาน / ประจำการ';
            if (provInput) provInput.placeholder = 'เช่น เชียงราย, เชียงใหม่ หรือ Remote รับงานทั่วประเทศ';

            if (titleWorkMode) titleWorkMode.textContent = '4. รูปแบบการปฏิบัติงานและประสบการณ์';
            if (subWorkMode) subWorkMode.textContent = 'ข้อมูลเกี่ยวกับวิถีการรับงานและระยะเวลาประสบการณ์ที่ผ่านมา';
            if (fieldWorkModeWrapper) fieldWorkModeWrapper.classList.remove('hidden');
            if (labelWorkMode) labelWorkMode.textContent = 'รูปแบบการรับงานฟรีแลนซ์';

            if (fieldSalaryWrapper) fieldSalaryWrapper.classList.remove('hidden');
            if (secMapPicker) secMapPicker.classList.remove('hidden');
            if (fieldVacancyWrapper) fieldVacancyWrapper.classList.remove('hidden');
            if (lookingSkillsTip) lookingSkillsTip.classList.add('hidden');

        } else if (selectedVal === 'business') {
            // โหมดเจ้าของธุรกิจ / การค้า
            if (gridWorkDetails) gridWorkDetails.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';
            if (gridWorkMode) gridWorkMode.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';

            if (titleCareerField) titleCareerField.textContent = '2. ประเภทธุรกิจหรือสายงานของคุณ';
            if (subCareerField) subCareerField.textContent = 'เลือกกลุ่มสายงานหรือประเภทธุรกิจที่ตรงกับกิจการของคุณ';

            if (titleWorkDetails) titleWorkDetails.textContent = '3. รายละเอียดตำแหน่งและกิจการของคุณ';
            if (subWorkDetails) subWorkDetails.textContent = 'กรอกข้อมูลเพื่อให้เครือข่ายศิษย์เก่ารู้จักธุรกิจและร้านค้าของคุณ';

            if (labelPosition) labelPosition.innerHTML = 'ตำแหน่งในกิจการ / บทบาทของคุณ <span class="text-rose-500">*</span>';
            if (posInput && (!posInput.value || posInput.placeholder.includes('Frontend Developer') || posInput.placeholder.includes('ปริญญาโท'))) {
                posInput.placeholder = 'เช่น เจ้าของกิจการ, ผู้ร่วมก่อตั้ง, กรรมการผู้จัดการ, ผู้บริหาร';
            }

            if (fieldCompanyWrapper) fieldCompanyWrapper.classList.remove('hidden');
            if (labelCompany) labelCompany.innerHTML = 'ชื่อธุรกิจ / กิจการ / ร้านค้า / แบรนด์ <span class="text-rose-500">*</span>';
            if (compInput && (!compInput.value || compInput.placeholder.includes('มหาวิทยาลัยราชภัฏเชียงราย'))) {
                compInput.placeholder = 'เช่น กิจการส่วนตัว, ชื่อร้านค้า, ชื่อแบรนด์ของคุณ, บจก. ...';
            }

            if (labelProvince) labelProvince.innerHTML = 'จังหวัดที่ตั้งสถานประกอบการ / ร้านค้า';
            if (provInput) provInput.placeholder = 'พิมพ์ค้นหา หรือเลือกจังหวัด...';

            if (titleWorkMode) titleWorkMode.textContent = '4. รูปแบบการดำเนินธุรกิจและประสบการณ์';
            if (subWorkMode) subWorkMode.textContent = 'ข้อมูลเกี่ยวกับรูปแบบการให้บริการและประสบการณ์ทางธุรกิจ';
            if (fieldWorkModeWrapper) fieldWorkModeWrapper.classList.remove('hidden');
            if (labelWorkMode) labelWorkMode.textContent = 'ลักษณะการดำเนินธุรกิจ (หน้าร้าน / ออนไลน์)';

            if (fieldSalaryWrapper) fieldSalaryWrapper.classList.remove('hidden');
            if (secMapPicker) secMapPicker.classList.remove('hidden');
            if (fieldVacancyWrapper) fieldVacancyWrapper.classList.remove('hidden');
            if (lookingSkillsTip) lookingSkillsTip.classList.add('hidden');

        } else {
            // โหมดทำงานประจำ / ข้าราชการ (employed)
            if (gridWorkDetails) gridWorkDetails.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';
            if (gridWorkMode) gridWorkMode.className = 'grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3.5 sm:gap-4.5';

            if (titleCareerField) titleCareerField.textContent = '2. ลักษณะงานที่คุณทำ เกี่ยวข้องกับด้านใดมากที่สุด?';
            if (subCareerField) subCareerField.textContent = 'เลือกกลุ่มงานที่ใกล้เคียงกับหน้าที่ปัจจุบันของคุณ (ไม่จำเป็นต้องตรงกับสาขาที่จบมา)';

            if (titleWorkDetails) titleWorkDetails.textContent = '3. รายละเอียดตำแหน่งและที่ทำงานของคุณ';
            if (subWorkDetails) subWorkDetails.textContent = 'กรอกข้อมูลเพื่อให้เพื่อนๆ และรุ่นน้องทราบว่าคุณทำงานอะไรและอยู่ที่ไหน';

            if (labelPosition) labelPosition.innerHTML = 'ตำแหน่งงานของคุณ <span class="text-rose-500">*</span>';
            if (posInput && (!posInput.value || posInput.placeholder.includes('Frontend Developer') || posInput.placeholder.includes('ปริญญาโท'))) {
                posInput.placeholder = 'เช่น โปรแกรมเมอร์, ครูคอมพิวเตอร์, เจ้าหน้าที่ไอที, วิศวกรซอฟต์แวร์';
            }

            if (fieldCompanyWrapper) fieldCompanyWrapper.classList.remove('hidden');
            if (labelCompany) labelCompany.innerHTML = 'สถานที่ทำงาน / บริษัท / หน่วยงาน <span class="text-rose-500">*</span>';
            if (compInput && (!compInput.value || compInput.placeholder.includes('มหาวิทยาลัยราชภัฏเชียงราย, จุฬาฯ'))) {
                compInput.placeholder = 'เช่น บจก. ทีดีเทคโนโลยี, มรภ.เชียงราย, สำนักงานเทศบาล, รพ. ...';
            }

            if (labelProvince) labelProvince.innerHTML = 'จังหวัดที่ปฏิบัติงาน';
            if (provInput) provInput.placeholder = 'พิมพ์ค้นหา หรือเลือกจังหวัด...';

            if (titleWorkMode) titleWorkMode.textContent = '4. รูปแบบและระยะเวลาการทำงาน';
            if (subWorkMode) subWorkMode.textContent = 'ข้อมูลเพิ่มเติมเกี่ยวกับวิถีการทำงานและประสบการณ์ของคุณ';
            if (fieldWorkModeWrapper) fieldWorkModeWrapper.classList.remove('hidden');
            if (labelWorkMode) labelWorkMode.textContent = 'ลักษณะการเข้าทำงาน';

            if (fieldSalaryWrapper) fieldSalaryWrapper.classList.remove('hidden');
            if (secMapPicker) secMapPicker.classList.remove('hidden');
            if (fieldVacancyWrapper) fieldVacancyWrapper.classList.remove('hidden');
            if (lookingSkillsTip) lookingSkillsTip.classList.add('hidden');
        }
    }

    function setQuickPosition(val) {
        const input = document.getElementById('alumni-position');
        if (input) {
            input.value = val;
            updateCompletenessMeter();
        }
    }

    function setQuickProvince(val) {
        const input = document.getElementById('alumni-province');
        if (input) {
            input.value = val;
            updateCompletenessMeter();
        }
    }

    function onCareerFieldChange() {
        updateCompletenessMeter();
    }

    // =========================================================================
    // PDPA PRIVACY NOTICE & DATA SUBJECT RIGHTS (สิทธิของเจ้าของข้อมูลส่วนบุคคล)
    // =========================================================================
    function openPdpaNoticeModal() {
        const modal = document.getElementById('modal-pdpa-privacy-notice');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closePdpaNoticeModal() {
        const modal = document.getElementById('modal-pdpa-privacy-notice');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    async function toggleProfilePublishStatus() {
        const studentId = document.getElementById('alumni-student-id')?.value.trim();
        const editToken = document.getElementById('alumni-edit-token')?.value.trim();
        const isPublicCheckbox = document.getElementById('alumni-is-public');
        const currentlyPublic = isPublicCheckbox ? isPublicCheckbox.checked : true;
        const targetPublic = currentlyPublic ? 0 : 1;

        const confirmResult = await Swal.fire({
            title: targetPublic === 1 ? 'ยืนยันเปิดเผยแพร่โปรไฟล์?' : 'ยืนยันระงับการเผยแพร่โปรไฟล์?',
            text: targetPublic === 1
                ? 'ข้อมูลโปรไฟล์ของท่านจะแสดงบนทำเนียบศิษย์เก่าสาธารณะเพื่อให้เพื่อนร่วมรุ่นและรุ่นน้องค้นหาได้'
                : 'โปรไฟล์ของท่านจะไม่แสดงบนทำเนียบศิษย์เก่าสาธารณะ แต่ข้อมูลยังคงเก็บรักษาในระบบคณะตามปกติ',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'ยืนยัน',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: targetPublic === 1 ? '#059669' : '#f15927'
        });

        if (!confirmResult.isConfirmed) return;

        try {
            const token = getCsrfToken() || await fetchFreshCsrfToken();
            const formData = new FormData();
            formData.append('action', 'toggleAlumniSelfVisibility');
            formData.append('csrf_token', token);
            formData.append('student_id', studentId);
            formData.append('edit_token', editToken);
            formData.append('is_public', targetPublic.toString());

            const res = await fetch(`${API_URL}?action=toggleAlumniSelfVisibility`, {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': token }
            });
            const json = await res.json();

            if (json.success) {
                if (isPublicCheckbox) isPublicCheckbox.checked = (targetPublic === 1);
                updatePublishButtonUI(targetPublic === 1);
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: json.message,
                    confirmButtonColor: '#f15927'
                });
                loadAlumniStats();
                loadAlumniDirectory(currentPage);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถปรับสถานะได้',
                    text: json.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                    confirmButtonColor: '#f15927'
                });
            }
        } catch (e) {
            console.error(e);
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
        }
    }
    const toggleAlumniPublishStatus = toggleProfilePublishStatus;

    function updatePublishButtonUI(isPublic) {
        const btnLabel = document.getElementById('btn-toggle-publish-label');
        const btn = document.getElementById('btn-toggle-publish');
        if (!btn || !btnLabel) return;
        const icon = btn.querySelector('i');
        if (isPublic) {
            btnLabel.textContent = 'ระงับการเผยแพร่ในทำเนียบ (ซ่อนโปรไฟล์)';
            if (icon) icon.className = 'ph-bold ph-eye-slash text-slate-500';
            btn.className = 'px-3.5 py-2 rounded-xl border border-slate-300 hover:border-slate-400 bg-white text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer';
        } else {
            btnLabel.textContent = 'เปิดเผยแพร่โปรไฟล์ในทำเนียบ';
            if (icon) icon.className = 'ph-bold ph-eye text-emerald-600';
            btn.className = 'px-3.5 py-2 rounded-xl border border-emerald-300 hover:border-emerald-400 bg-emerald-50 text-emerald-800 text-xs font-semibold flex items-center gap-1.5 transition-colors shadow-2xs cursor-pointer';
        }
    }

    async function confirmDeleteSelfProfile() {
        const studentId = document.getElementById('alumni-student-id')?.value.trim();
        const editToken = document.getElementById('alumni-edit-token')?.value.trim();

        const result = await Swal.fire({
            title: 'ขอถอนความยินยอมและลบโปรไฟล์?',
            html: `
                <div class="text-left text-xs sm:text-sm text-slate-600 space-y-2">
                    <p>ท่านกำลังใช้สิทธิขอให้ลบหรือทำลายข้อมูลส่วนบุคคล (Right to Erasure) ตาม <strong>พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 มาตรา 33</strong></p>
                    <ul class="list-disc pl-5 text-slate-500 space-y-1">
                        <li>ข้อมูลโปรไฟล์ของท่านจะถูกลบออกจากทำเนียบศิษย์เก่าทันที</li>
                        <li>สถานะความยินยอม PDPA จะถูกบันทึกเป็นเพิกถอน (Withdrawn)</li>
                        <li>ท่านสามารถกลับมาลงทะเบียนใหม่ได้ตลอดเวลาในอนาคต</li>
                    </ul>
                </div>
            `,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันลบโปรไฟล์',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#dc2626',
            cancelButtonColor: '#64748b'
        });

        if (!result.isConfirmed) return;

        try {
            const token = getCsrfToken() || await fetchFreshCsrfToken();
            const formData = new FormData();
            formData.append('action', 'deleteAlumniSelfProfile');
            formData.append('csrf_token', token);
            formData.append('student_id', studentId);
            formData.append('edit_token', editToken);

            const res = await fetch(`${API_URL}?action=deleteAlumniSelfProfile`, {
                method: 'POST',
                body: formData,
                headers: { 'X-CSRF-TOKEN': token }
            });
            const json = await res.json();

            if (json.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'ลบโปรไฟล์สำเร็จ',
                    text: json.message,
                    confirmButtonColor: '#f15927'
                });
                revertToThaidGateway();
                switchAlumniMode('directory');
                loadAlumniStats();
                loadAlumniDirectory(1);
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถลบข้อมูลได้',
                    text: json.message || 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                    confirmButtonColor: '#f15927'
                });
            }
        } catch (e) {
            console.error(e);
            Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
        }
    }

    // Close modals on backdrop click
    document.getElementById('alumni-detail-modal')?.addEventListener('click', (e) => {
        if (e.target.id === 'alumni-detail-modal') closeAlumniDetailModal();
    });
    document.getElementById('alumni-otp-modal')?.addEventListener('click', (e) => {
        if (e.target.id === 'alumni-otp-modal') closeAlumniOtpModal();
    });
    document.getElementById('modal-non-thaid-auth')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-non-thaid-auth') closeNonThaidAuthModal();
    });
    document.getElementById('modal-forgot-password')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-forgot-password') closeForgotPasswordModal();
    });
    document.getElementById('modal-pdpa-privacy-notice')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-pdpa-privacy-notice') closePdpaNoticeModal();
    });
    document.getElementById('modal-set-new-password')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-set-new-password') closeSetNewPasswordModal();
    });

    document.addEventListener('DOMContentLoaded', () => {
        syncWorkStatusUI();
        syncSkillsUI();
        loadAlumniStats();
        loadAlumniDirectory(1);

        // URL Parameter Routing for direct tab & section access
        const urlParams = new URLSearchParams(window.location.search);
        const urlMode = urlParams.get('mode');
        if (urlMode === 'insights' || urlMode === 'employment') {
            setTimeout(() => {
                switchAlumniMode('insights', urlMode === 'employment' ? 'employment' : null);
            }, 150);
        } else if (urlMode === 'leadership') {
            setTimeout(() => {
                switchAlumniMode('leadership');
            }, 150);
        } else if (urlMode === 'register') {
            setTimeout(() => {
                switchAlumniMode('register');
            }, 150);
        }

        // Two-way sync between top card verified email and section 3 contact email
        const bottomEmailEl = document.getElementById('alumni-email');
        if (bottomEmailEl) {
            bottomEmailEl.addEventListener('input', (e) => {
                const topEmail = document.getElementById('alumni-email-verified');
                if (topEmail && topEmail.value !== e.target.value) {
                    topEmail.value = e.target.value;
                }
            });
        }
    });
</script>

<?php include 'includes/footer.php'; ?>
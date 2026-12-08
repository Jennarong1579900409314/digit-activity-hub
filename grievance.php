<?php
/**
 * ============================================================================
 * DIGIT Student Voice & Academic Grievance System
 * (ระบบคำร้องและร้องทุกข์นักศึกษา)
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 * ============================================================================
 */
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'config/app.php';
require_once 'includes/maintenance_check.php';

$isGrievanceActive = function_exists('is_module_enabled')
    ? (is_module_enabled('enable_grievance_module', true) && is_module_enabled('grievance', true))
    : true;

$isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$isAdminPreview = ($isAdmin && isset($_GET['preview']));
$showFullPage = $isGrievanceActive || ($isAdmin && $isAdminPreview);

if (!$showFullPage) {
    $page_title = 'โมดูลปิดปรับปรุงชั่วคราว • DIGIT.CRRU';
    include 'includes/header.php';
    include 'includes/navbar.php';
    echo '<div class="min-h-[calc(100vh-140px)] flex flex-col items-center justify-center text-center p-6 bg-slate-50 dark:bg-slate-900">';
    echo '<div class="max-w-md w-full bg-white dark:bg-slate-800 rounded-2xl p-8 border border-slate-200 dark:border-slate-700 shadow-sm text-center">';
    echo '<div class="w-16 h-16 rounded-xl bg-orange-50 dark:bg-orange-950/50 text-[#f15927] border border-orange-200/80 dark:border-orange-900/50 mx-auto flex items-center justify-center text-3xl mb-5"><i class="ph-fill ph-chat-teardrop-slash"></i></div>';
    echo '<h1 class="text-2xl font-bold text-slate-900 dark:text-white mb-2">รับฟังเสียงและเรื่องร้องทุกข์</h1>';
    echo '<p class="text-slate-500 dark:text-slate-400 text-sm leading-relaxed mb-6 font-normal">ขออภัยในความไม่สะดวก ระบบรับฟังเสียงนักศึกษาและเรื่องร้องทุกข์ทางวิชาการปิดให้บริการชั่วคราวตามการตั้งค่าของผู้ดูแลระบบ กรุณากลับมาใหม่อีกครั้งในภายหลัง</p>';
    echo '<a href="' . app_url('') . '" class="inline-flex items-center justify-center gap-2 w-full py-2.5 px-5 rounded-lg bg-[#f15927] hover:bg-[#d94a1d] text-white font-bold text-sm shadow-sm transition-colors"><i class="ph-bold ph-house-line"></i> <span>กลับสู่หน้าหลัก</span></a>';
    echo '</div>';
    echo '</div>';
    include 'includes/footer.php';
    exit;
}

$page_title = 'รับฟังเสียงนักศึกษา • DIGIT.CRRU';
$page_description = 'ช่องทางรับฟังความคิดเห็น ร้องทุกข์ และอุทธรณ์ผลการประเมินทางวิชาการอย่างเป็นธรรม โปร่งใส และปลอดภัย คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย';

include 'includes/header.php';
include 'includes/navbar.php';

// Session student info pre-fill if logged in
$studentLoggedIn = !empty($_SESSION['student_id']);
$defaultStudentId = $_SESSION['student_id'] ?? '';
$defaultStudentName = $_SESSION['student_name'] ?? '';
$defaultStudentEmail = $_SESSION['student_email'] ?? '';
$defaultStudentPhone = $_SESSION['student_phone'] ?? '';
$presetTicket = trim($_GET['ticket'] ?? '');
?>

<style>
    .crru-grievance-btn-primary {
        background-color: #f15927 !important;
        background-image: linear-gradient(135deg, #f15927 0%, #d94a1d 100%) !important;
        color: #ffffff !important;
    }

    .crru-grievance-btn-primary:hover {
        background-color: #d94a1d !important;
        background-image: linear-gradient(135deg, #e04818 0%, #c83d14 100%) !important;
    }

    .scrollbar-none::-webkit-scrollbar {
        display: none;
    }

    .scrollbar-none {
        -ms-overflow-style: none;
        scrollbar-width: none;
    }

    .custom-scrollbar::-webkit-scrollbar {
        width: 6px;
        height: 6px;
    }
    .custom-scrollbar::-webkit-scrollbar-track {
        background: transparent;
    }
    .custom-scrollbar::-webkit-scrollbar-thumb {
        background: rgba(148, 163, 184, 0.55);
        border-radius: 9999px;
    }

    /* 5-Tier Responsive Layout System (Mobile <640, Tablet 640-1023, Notebook 1024-1279, Desktop 1280-1535, Large 1536+) */
    .gv-main-wrap {
        width: 100%;
        max-width: 1700px;
        margin-left: auto;
        margin-right: auto;
        padding: 1rem 0.75rem 6.5rem;
    }
    .gv-hero-inner {
        width: 100%;
        max-width: 1700px;
        margin-left: auto;
        margin-right: auto;
        padding: 1.25rem 1rem;
    }
    .gv-section-card {
        padding: 0.875rem;
    }
    .gv-map-canvas-pad {
        padding: 0.625rem;
    }
    .gv-step-frame-pad {
        padding: 0.75rem;
    }
    @media (min-width: 640px) {
        .gv-main-wrap { padding: 1.5rem 1.5rem 7.5rem; }
        .gv-hero-inner { padding: 2rem 2rem; }
        .gv-section-card { padding: 1.5rem; }
        .gv-map-canvas-pad { padding: 1.25rem; }
        .gv-step-frame-pad { padding: 1.25rem; }
    }
    @media (min-width: 768px) {
        .gv-main-wrap { padding: 1.75rem 2rem 4rem; }
        .gv-hero-inner { padding: 2.25rem 2.75rem; }
        .gv-section-card { padding: 1.75rem; }
    }
    @media (min-width: 1024px) {
        .gv-main-wrap { padding: 2rem 2.5rem 4.5rem; }
        .gv-hero-inner { padding: 2.75rem 3.5rem; }
        .gv-section-card { padding: 2rem; }
        .gv-map-canvas-pad { padding: 1.5rem; }
        .gv-step-frame-pad { padding: 1.5rem; }
    }
    @media (min-width: 1280px) {
        .gv-main-wrap { padding: 2.25rem 4rem 5rem; }
        .gv-hero-inner { padding: 3rem 5rem; }
        .gv-section-card { padding: 2.5rem; }
    }
    @media (min-width: 1536px) {
        .gv-main-wrap { max-width: 1920px; padding: 2.5rem 6rem 6rem; }
        .gv-hero-inner { max-width: 1920px; padding: 3.5rem 7rem; }
        .gv-section-card { padding: 3rem; }
        .gv-map-canvas-pad { padding: 1.75rem; }
        .gv-step-frame-pad { padding: 1.75rem; }
        #gv-flow-matrix-grid { gap: 1.125rem; }
        .gv-route-card { padding: 1.125rem; }
    }

    /* Responsive Route Matrix Card (prevents narrow title squishing & SLA overflow across all tiers) */
    .gv-route-card {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        width: 100%;
        min-width: 0;
        overflow: hidden;
        transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
    }
    .gv-route-card-head {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: space-between;
        gap: 0.45rem 0.625rem;
        width: 100%;
        min-width: 0;
    }
    .gv-route-card-title {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        min-width: 0;
        flex: 1 1 auto;
        line-height: 1.35;
        word-break: keep-all;
    }
    .gv-route-sla-pill {
        display: inline-flex;
        align-items: center;
        gap: 0.25rem;
        padding: 0.25rem 0.625rem;
        border-radius: 9999px;
        font-size: 0.725rem;
        line-height: 1.25;
        white-space: nowrap;
        max-width: 100%;
        flex-shrink: 0;
    }

    /* 5-Tier User Manual Button & Responsive Step Guide Grid */
    .gv-hero-manual-btn {
        background-color: rgba(241, 89, 39, 0.18);
        color: #fed7aa;
        border: 1px solid rgba(251, 146, 60, 0.5);
    }
    .gv-hero-manual-btn:hover {
        background-color: rgba(241, 89, 39, 0.3);
        color: #ffffff;
    }
    .gv-manual-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
    }
    html.dark .gv-manual-box {
        background-color: rgba(15, 23, 42, 0.7);
        border-color: #334155;
    }
    .gv-manual-steps-grid {
        display: grid;
        grid-template-columns: minmax(0, 1fr);
        gap: 0.75rem;
    }
    .gv-manual-step-card {
        background-color: #ffffff;
        border: 1px solid #e2e8f0;
        min-width: 0;
        word-break: break-word;
    }
    html.dark .gv-manual-step-card {
        background-color: #0f172a;
        border-color: #334155;
    }
    @media (min-width: 640px) {
        .gv-manual-steps-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 0.875rem;
        }
    }
    @media (min-width: 1280px) {
        .gv-manual-steps-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1rem;
        }
    }
    @media (min-width: 1536px) {
        .gv-manual-steps-grid {
            gap: 1.25rem;
        }
    }

    /* 5-Tier Responsive Scaling for Ultra-wide / Large Screen (1920px+) */
    @media (min-width: 1920px) {
        .grievance-hero-container {
            max-width: 1920px !important;
        }
        .gv-main-wrap {
            padding: 3rem 7rem 6.5rem;
        }
        .gv-map-canvas-pad,
        .gv-step-frame-pad {
            padding: 2rem;
        }
        #gv-flow-matrix-grid {
            gap: 1.375rem;
        }
        .gv-route-card {
            padding: 1.25rem;
        }

        .grievance-hero-title {
            font-size: 2.75rem !important;
            line-height: 1.25 !important;
        }

        .grievance-hero-subtitle {
            font-size: 1.15rem !important;
        }

        .grievance-hero-desc {
            font-size: 1.125rem !important;
            max-width: 1150px !important;
            line-height: 1.8 !important;
        }

        .grievance-hero-icon {
            width: 4.5rem !important;
            height: 4.5rem !important;
            font-size: 2.5rem !important;
        }

        .grievance-hero-badge {
            font-size: 0.95rem !important;
            padding: 0.75rem 1.25rem !important;
        }

        .grievance-card-title {
            font-size: 2.25rem !important;
        }

        .grievance-card-subtitle {
            font-size: 1.05rem !important;
        }
    }

    /* Interactive Grievance Map Flowchart (Modern Architectural Canvas + Red Critical Hierarchy) */
    .gv-flow-svg {
        --gv-card: #ffffff;
        --gv-surface: #f8fafc;
        --gv-border: #cbd5e1;
        --gv-text: #0f172a;
        --gv-muted: #475569;
        --gv-connector: #64748b;
        --gv-red: #dc2626;
        --gv-red-soft: #fef2f2;
    }

    html.dark .gv-flow-svg {
        --gv-card: #0f172a;
        --gv-surface: #0b1120;
        --gv-border: #334155;
        --gv-text: #f8fafc;
        --gv-muted: #94a3b8;
        --gv-connector: #94a3b8;
        --gv-red: #ef4444;
        --gv-red-soft: #2a0f14;
    }

    .gv-map-canvas {
        background-color: #f8fafc;
        background-image: radial-gradient(#cbd5e1 1.15px, transparent 1.15px);
        background-size: 20px 20px;
        border: 1.5px solid #e2e8f0;
    }

    html.dark .gv-map-canvas {
        background-color: #070b14;
        background-image: radial-gradient(#1e293b 1.15px, transparent 1.15px);
        border-color: #1e293b;
    }

    .gv-critical-badge {
        background-color: #dc2626;
        color: #ffffff;
    }

    .gv-critical-soft {
        background-color: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fecaca;
    }

    html.dark .gv-critical-soft {
        background-color: rgba(220, 38, 38, 0.16);
        color: #fca5a5;
        border-color: rgba(248, 113, 113, 0.4);
    }

    .gv-live-dot {
        width: 8px;
        height: 8px;
        border-radius: 9999px;
        background-color: #dc2626;
        box-shadow: 0 0 0 3px rgba(220, 38, 38, 0.22);
        display: inline-block;
        flex-shrink: 0;
    }

    .gv-btn-red {
        background-color: #dc2626;
        color: #ffffff;
        border: 1px solid #b91c1c;
        box-shadow: 0 4px 12px rgba(220, 38, 38, 0.24);
        transition: transform 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
    }

    .gv-btn-red:hover {
        background-color: #b91c1c;
        transform: translateY(-1px);
        box-shadow: 0 8px 18px rgba(220, 38, 38, 0.32);
    }

    .gv-step-frame {
        background-color: #ffffff;
        border: 1.5px solid #cbd5e1;
        border-top: 4px solid #dc2626;
        box-shadow: 0 10px 26px -14px rgba(15, 23, 42, 0.18);
    }

    html.dark .gv-step-frame {
        background-color: #0f172a;
        border-color: #334155;
        border-top-color: #ef4444;
        box-shadow: 0 12px 28px -12px rgba(0, 0, 0, 0.6);
    }

    html.dark .gv-route-card {
        background-color: rgba(30, 41, 59, 0.55);
        border-color: #334155;
    }

    .gv-route-card:hover {
        transform: translateY(-2px);
        border-color: #f87171;
        box-shadow: 0 8px 20px -10px rgba(220, 38, 38, 0.22);
    }

    .gv-route-card[data-selected="true"] {
        background-color: #ffffff;
        border: 2px solid #dc2626;
        box-shadow: 0 0 0 4px rgba(220, 38, 38, 0.14), 0 10px 24px -10px rgba(220, 38, 38, 0.24);
    }

    html.dark .gv-route-card[data-selected="true"] {
        background-color: #0f172a;
        border: 2px solid #ef4444;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.2), 0 12px 26px -10px rgba(0, 0, 0, 0.55);
    }

    .gv-sla-urgent {
        background-color: #fef2f2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
    }

    html.dark .gv-sla-urgent {
        background-color: rgba(220, 38, 38, 0.2);
        color: #fca5a5;
        border-color: rgba(248, 113, 113, 0.45);
    }

    .gv-decision-card {
        background-color: #fef2f2;
        border: 2px solid #dc2626;
    }

    html.dark .gv-decision-card {
        background-color: rgba(220, 38, 38, 0.14);
        border-color: #ef4444;
    }

    .gv-dispute-box {
        background-color: #fef2f2;
        border: 2px dashed #dc2626;
    }

    html.dark .gv-dispute-box {
        background-color: rgba(220, 38, 38, 0.14);
        border-color: #ef4444;
    }

    .gv-guarantee-card {
        background-color: #fff5f5;
        border: 1px solid #fecaca;
        border-left: 4px solid #dc2626;
    }

    html.dark .gv-guarantee-card {
        background-color: rgba(220, 38, 38, 0.1);
        border-color: rgba(248, 113, 113, 0.35);
        border-left: 4px solid #ef4444;
    }

    .gv-highlight-red {
        color: #dc2626;
        font-weight: 700;
    }

    html.dark .gv-highlight-red {
        color: #f87171;
    }

    @keyframes gvPulseRing {
        0%, 100% {
            box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.25);
        }
        50% {
            box-shadow: 0 0 0 6px rgba(220, 38, 38, 0.08);
        }
    }

    @keyframes gvDashFlow {
        to {
            stroke-dashoffset: -24;
        }
    }

    @media (prefers-reduced-motion: no-preference) {
        .gv-live-dot {
            animation: gvPulseRing 2s ease-in-out infinite;
        }

        .gv-loop-animate {
            stroke-dasharray: 7 5;
            animation: gvDashFlow 1.2s linear infinite;
        }
    }
</style>

<div
    class="min-h-screen bg-[#f8f9fa] dark:bg-slate-950 text-slate-800 dark:text-slate-100 transition-colors duration-200 pb-20 font-sans overflow-x-hidden">

    <!-- Hero Header: Edge-to-Edge 100% on Computer Screens (จอคอม) & Rounded Card on Mobile/Tablet -->
    <div class="w-full mb-4 sm:mb-6 md:mb-8 fade-in">
        <div class="w-full max-w-[1700px] lg:max-w-none 2xl:max-w-none px-3 sm:px-6 md:px-8 lg:px-0 mx-auto">
            <div id="grievance-hero-card"
                class="rounded-2xl sm:rounded-3xl md:rounded-[32px] lg:rounded-none relative overflow-hidden shadow-xl shadow-orange-950/20 border-y lg:border-y border-white/10"
                style="background: radial-gradient(circle at 85% 35%, rgba(241, 89, 39, 0.22) 0%, transparent 55%), linear-gradient(135deg, #090d16 0%, #1a162b 45%, #2a1105 100%);">

                <!-- Hero Right Building Graphic & Ambient Tech Glows (Clipped safely inside overflow-hidden) -->
                <div class="absolute inset-0 pointer-events-none overflow-hidden z-0 select-none">
                    <!-- Ambient Tech Glows -->
                    <div
                        class="absolute -top-24 -left-24 w-60 sm:w-80 h-60 sm:h-80 bg-[#f15927]/20 rounded-full blur-3xl pointer-events-none">
                    </div>
                    <div
                        class="absolute -bottom-24 -right-24 w-72 sm:w-96 h-72 sm:h-96 bg-amber-500/20 rounded-full blur-3xl pointer-events-none">
                    </div>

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

                    <!-- Bottom Gradient Blend: Fades gracefully into the tabs bar -->
                    <div class="absolute inset-0 pointer-events-none"
                        style="background: linear-gradient(to top, #090d16 0%, rgba(26, 22, 43, 0.85) 18%, transparent 40%);">
                    </div>

                    <!-- Subtle warm brand accent glow -->
                    <div
                        class="absolute top-1/4 right-1/4 w-64 sm:w-96 2xl:w-[32rem] h-64 sm:h-96 2xl:h-[32rem] bg-[#f15927]/18 rounded-full blur-3xl mix-blend-screen pointer-events-none">
                    </div>
                </div>

                <!-- Inner Content Container aligned with site grid -->
                <div
                    class="gv-hero-inner relative z-10">

                    <!-- Breadcrumbs (5-Tier Responsive: Compact on Mobile, Full on Desktop) -->
                    <nav class="flex items-center gap-1 sm:gap-2 lg:gap-2.5 text-[10px] min-[360px]:text-[11px] sm:text-xs md:text-sm 2xl:text-base text-slate-400 mb-2 sm:mb-3 lg:mb-4 overflow-x-auto whitespace-nowrap scrollbar-none pb-0.5"
                        aria-label="Breadcrumb">
                        <a href="<?= app_url('') ?>"
                            class="hover:text-white flex items-center gap-1 sm:gap-1.5 transition-colors shrink-0">
                            <i class="ph-bold ph-house-line text-xs sm:text-sm md:text-base 2xl:text-lg"></i>
                            <span>หน้าหลัก</span>
                        </a>
                        <i
                            class="ph-bold ph-caret-right text-[8px] sm:text-[10px] md:text-xs 2xl:text-sm text-slate-500 shrink-0"></i>
                        <span class="hidden sm:inline text-slate-400 shrink-0">บริการและพัฒนานักศึกษา</span>
                        <i
                            class="hidden sm:inline ph-bold ph-caret-right text-[8px] sm:text-[10px] md:text-xs 2xl:text-sm text-slate-500 shrink-0"></i>
                        <span class="text-white font-semibold shrink-0">รับฟังเสียงและเรื่องร้องทุกข์</span>
                    </nav>

                    <!-- Title & Context Area (5-Tier Responsive Layout: Balanced Wrap on Mobile, Single Line on Desktop) -->
                    <div class="space-y-3 sm:space-y-4 max-w-xl lg:max-w-2xl xl:max-w-3xl 2xl:max-w-4xl">
                        <div class="flex items-start sm:items-center gap-3 sm:gap-4">
                            <div
                                class="grievance-hero-icon w-10 h-10 sm:w-12 sm:h-12 md:w-14 md:h-14 lg:w-16 lg:h-16 rounded-xl sm:rounded-2xl 2xl:rounded-3xl bg-orange-500/20 text-[#f15927] border border-orange-500/30 flex items-center justify-center text-xl sm:text-2xl md:text-3xl lg:text-3xl 2xl:text-4xl shrink-0 shadow-sm mt-0.5 sm:mt-0">
                                <i class="ph-fill ph-megaphone-simple"></i>
                            </div>
                            <div class="min-w-0 flex-1">
                                <!-- Responsive Title: Balanced 2-line break on Mobile, Single Line on Tablet/Notebook/Desktop/Large Screen -->
                                <h1
                                    class="grievance-hero-title text-lg min-[360px]:text-xl sm:text-2xl md:text-3xl lg:text-[1.85rem] xl:text-[2.15rem] 2xl:text-4xl 3xl:text-5xl font-black text-white tracking-tight leading-snug sm:leading-tight">
                                    <span>รับฟังเสียงและเรื่องร้องทุกข์</span><span
                                        class="inline sm:hidden"><br></span><span>นักศึกษา</span>
                                </h1>
                                <p
                                    class="grievance-hero-subtitle text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-300 mt-0.5 sm:mt-1 font-medium leading-relaxed">
                                    คณะเทคโนโลยีดิจิทัล | มหาวิทยาลัยราชภัฏเชียงราย
                                </p>
                            </div>
                        </div>

                        <!-- Paragraph Description with Seamless Continuing Trust Badges (5-Tier Responsive) -->
                        <div
                            class="grievance-hero-desc text-slate-200/90 text-xs sm:text-sm md:text-sm lg:text-base leading-relaxed pt-0.5">
                            พื้นที่ปลอดภัยเพื่อร่วมสะท้อนความคิดเห็นและพัฒนาคณะไปด้วยกัน
                            <div
                                class="flex flex-col sm:flex-row sm:inline-flex items-stretch sm:items-center gap-2 sm:gap-2.5 mt-2 sm:mt-1 align-middle sm:ml-2">
                                <button type="button" onclick="openPdpaNoticeModal()"
                                    class="grievance-hero-badge inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 lg:px-3.5 py-1.5 rounded-lg sm:rounded-xl text-[11px] sm:text-xs md:text-xs lg:text-sm font-bold bg-emerald-950/80 text-emerald-300 border border-emerald-700/60 hover:bg-emerald-900/80 transition-all cursor-pointer group shadow-2xs whitespace-nowrap">
                                    <i
                                        class="ph-fill ph-shield-check text-sm sm:text-base lg:text-lg text-emerald-400 group-hover:scale-110 transition-transform"></i>
                                    <span>ปลอดภัยตามมาตรฐาน PDPA</span>
                                    <i class="ph-bold ph-arrow-square-out text-[10px] sm:text-[11px] opacity-75"></i>
                                </button>
                                <span
                                    class="grievance-hero-badge inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 lg:px-3.5 py-1.5 rounded-lg sm:rounded-xl text-[11px] sm:text-xs md:text-xs lg:text-sm font-semibold bg-blue-950/80 text-blue-300 border border-blue-700/60 whitespace-nowrap">
                                    <i class="ph-fill ph-timer text-xs sm:text-sm lg:text-base text-blue-400"></i>
                                    <span>ทราบผลภายใน 3–7 วัน</span>
                                </span>
                                <button type="button" onclick="openGrievanceManualModal()"
                                    class="grievance-hero-badge gv-hero-manual-btn inline-flex items-center justify-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 lg:px-3.5 py-1.5 rounded-lg sm:rounded-xl text-[11px] sm:text-xs md:text-xs lg:text-sm font-bold transition-all cursor-pointer group shadow-2xs whitespace-nowrap">
                                    <i class="ph-fill ph-book-open-text text-sm sm:text-base lg:text-lg group-hover:scale-110 transition-transform"></i>
                                    <span>คู่มือการใช้งาน</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Modern Segmented Tab Navigation (5-Tier Responsive: Compact on Mobile, Expansive on Desktop) -->
                    <div
                        class="mt-4 sm:mt-6 lg:mt-7 2xl:mt-8 pt-3 sm:pt-4 lg:pt-5 border-t border-white/15 flex items-center justify-between flex-wrap gap-3">
                        <div class="inline-flex p-1 sm:p-1.5 2xl:p-2 bg-slate-900 rounded-xl sm:rounded-2xl 2xl:rounded-3xl border border-slate-700 gap-1 sm:gap-1.5 2xl:gap-2 overflow-x-auto max-w-full scrollbar-none w-full sm:w-auto"
                            style="background-color: #0f172a;">
                            <button type="button" onclick="switchGrievanceTab('submit')" id="tab-btn-submit"
                                class="flex-1 sm:flex-none px-2.5 sm:px-4 lg:px-5 xl:px-5.5 2xl:px-6 py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 rounded-lg sm:rounded-xl 2xl:rounded-2xl font-bold text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg transition-all flex items-center justify-center gap-1.5 sm:gap-2 2xl:gap-2.5 bg-[#f15927] text-white shadow-xs border border-orange-500 cursor-pointer whitespace-nowrap shrink-0">
                                <i class="ph-bold ph-note-pencil text-sm sm:text-base lg:text-lg 2xl:text-xl"></i>
                                <span class="sm:hidden">ส่งเรื่อง</span>
                                <span class="hidden sm:inline">ส่งเรื่อง / ข้อเสนอแนะ</span>
                            </button>
                            <button type="button" onclick="switchGrievanceTab('track')" id="tab-btn-track"
                                class="flex-1 sm:flex-none px-2.5 sm:px-4 lg:px-5 xl:px-5.5 2xl:px-6 py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 rounded-lg sm:rounded-xl 2xl:rounded-2xl font-semibold text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-300 hover:text-white hover:bg-slate-800/80 transition-all flex items-center justify-center gap-1.5 sm:gap-2 2xl:gap-2.5 cursor-pointer whitespace-nowrap shrink-0">
                                <i class="ph-bold ph-ticket text-sm sm:text-base lg:text-lg 2xl:text-xl"></i>
                                <span class="sm:hidden">ติดตามเรื่อง</span>
                                <span class="hidden sm:inline">ติดตามสถานะเรื่อง</span>
                            </button>
                            <button type="button" onclick="switchGrievanceTab('guide')" id="tab-btn-guide"
                                class="flex-1 sm:flex-none px-2.5 sm:px-4 lg:px-5 xl:px-5.5 2xl:px-6 py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 rounded-lg sm:rounded-xl 2xl:rounded-2xl font-semibold text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-300 hover:text-white hover:bg-slate-800/80 transition-all flex items-center justify-center gap-1.5 sm:gap-2 2xl:gap-2.5 cursor-pointer whitespace-nowrap shrink-0">
                                <i class="ph-bold ph-flow-arrow text-sm sm:text-base lg:text-lg 2xl:text-xl"></i>
                                <span class="sm:hidden">ขั้นตอน</span>
                                <span class="hidden sm:inline">ขั้นตอนและผู้รับผิดชอบ</span>
                            </button>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Area (5-Tier Responsive: Mobile, Tablet, Notebook, Desktop, Large Screen) -->
    <main
        class="grievance-hero-container gv-main-wrap">

        <!-- =================================================================== -->
        <!-- TAB 1: SUBMIT NEW VOICE / GRIEVANCE                                 -->
        <!-- =================================================================== -->
        <section id="tab-content-submit" class="tab-pane">
            <div
                class="gv-section-card bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200 dark:border-slate-800">

                <div
                    class="flex flex-col md:flex-row md:items-center justify-between gap-4 sm:gap-5 lg:gap-6 pb-4 sm:pb-6 lg:pb-7 2xl:pb-8 mb-5 sm:mb-6 lg:mb-8 border-b border-slate-100 dark:border-slate-800">
                    <div class="flex items-start sm:items-center gap-3 sm:gap-3.5 lg:gap-4 2xl:gap-5">
                        <span
                            class="w-10 h-10 sm:w-11 sm:h-11 md:w-12 md:h-12 lg:w-13 lg:h-13 2xl:w-16 2xl:h-16 rounded-xl sm:rounded-2xl 2xl:rounded-3xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 flex items-center justify-center shrink-0 text-xl sm:text-2xl lg:text-2xl 2xl:text-3xl shadow-2xs">
                            <i class="ph-fill ph-note-pencil"></i>
                        </span>
                        <div>
                            <h2
                                class="grievance-card-title text-base sm:text-lg md:text-xl lg:text-2xl xl:text-2xl 2xl:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight sm:leading-snug">
                                แบบฟอร์มส่งเรื่องและข้อเสนอแนะ
                            </h2>
                            <p
                                class="grievance-card-subtitle text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-500 dark:text-slate-400 mt-0.5 sm:mt-1 font-medium">
                                เรื่องของคุณจะถูกส่งตรงถึงผู้รับผิดชอบอย่างเป็นธรรมและเป็นความลับ
                            </p>
                        </div>
                    </div>

                    <!-- Anonymous Mode Toggle Modern Card (5-Tier Responsive) -->
                    <div
                        class="bg-slate-50 dark:bg-slate-800/60 p-3 sm:p-3.5 lg:p-4 2xl:p-5 rounded-xl sm:rounded-2xl 2xl:rounded-3xl border border-slate-200 dark:border-slate-700 flex items-center justify-between gap-3 sm:gap-4 2xl:gap-5 transition-all hover:border-slate-300 dark:hover:border-slate-600 w-full md:w-auto shrink-0 shadow-xs">
                        <div class="flex items-center gap-2.5 sm:gap-3 2xl:gap-3.5 pl-0.5">
                            <div
                                class="w-8 h-8 sm:w-9 sm:h-9 lg:w-10 lg:h-10 2xl:w-12 2xl:h-12 rounded-lg sm:rounded-xl 2xl:rounded-2xl bg-slate-200/70 dark:bg-slate-700 text-slate-700 dark:text-slate-200 flex items-center justify-center text-base sm:text-lg lg:text-xl 2xl:text-2xl shrink-0">
                                <i class="ph-fill ph-eye-slash"></i>
                            </div>
                            <div class="text-left">
                                <div
                                    class="text-xs sm:text-sm lg:text-sm xl:text-base 2xl:text-lg font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1.5 flex-wrap">
                                    <span>ไม่ระบุตัวตน (ส่งแบบนิรนาม)</span>
                                    <span
                                        class="text-[10px] sm:text-xs 2xl:text-sm font-bold px-1.5 sm:px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/60 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">ปลอดภัย</span>
                                </div>
                                <div
                                    class="text-[11px] sm:text-xs lg:text-xs xl:text-sm 2xl:text-base text-slate-500 dark:text-slate-400 mt-0.5">
                                    ไม่เก็บชื่อ รหัสนักศึกษา และ IP ปลอดภัย 100%</div>
                            </div>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer ml-2 shrink-0">
                            <input type="checkbox" id="toggleAnonymous" class="sr-only peer"
                                onchange="toggleAnonymousFields(this.checked)">
                            <div
                                class="w-11 h-6 sm:w-12 sm:h-6.5 lg:w-13 lg:h-7 2xl:w-14 2xl:h-8 bg-slate-300 peer-focus:outline-none rounded-full peer dark:bg-slate-700 peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-gray-300 after:border after:rounded-full after:h-5 after:w-5 sm:after:h-5.5 sm:after:w-5.5 lg:after:h-6 lg:after:w-6 2xl:after:h-7 2xl:after:w-7 after:transition-all dark:border-gray-600 peer-checked:bg-[#f15927]">
                            </div>
                        </label>
                    </div>
                </div>

                <!-- Comprehensive PDPA Compliance & Trust Banner (Prominent & Clear) -->
                <div
                    class="mb-8 p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80">
                    <div
                        class="flex flex-col md:flex-row md:items-center justify-between gap-3 pb-3 border-b border-slate-200/80 dark:border-slate-700">
                        <div class="flex items-center gap-2.5">
                            <span
                                class="w-8 h-8 rounded-lg bg-emerald-100 dark:bg-emerald-950/70 text-emerald-700 dark:text-emerald-400 flex items-center justify-center text-lg shrink-0 border border-emerald-200 dark:border-emerald-800">
                                <i class="ph-fill ph-shield-check"></i>
                            </span>
                            <div>
                                <h3
                                    class="text-sm font-bold text-slate-900 dark:text-white flex items-center gap-2 flex-wrap">
                                    <span>การคุ้มครองข้อมูลส่วนบุคคลตาม พ.ร.บ. PDPA พ.ศ. 2562</span>
                                    <span
                                        class="text-[10px] font-bold px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 dark:bg-emerald-950/80 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800">ความลับสูงสุด</span>
                                </h3>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5">
                                    คณะเทคโนโลยีดิจิทัลยึดมั่นในหลักธรรมาภิบาลทางวิชาการและมาตรฐานความปลอดภัยข้อมูลสากล
                                </p>
                            </div>
                        </div>
                        <button type="button" onclick="openPdpaNoticeModal()"
                            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white dark:bg-slate-700 hover:bg-slate-100 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold border border-slate-200 dark:border-slate-600 transition-colors shadow-2xs shrink-0 cursor-pointer">
                            <i class="ph-bold ph-shield-warning text-emerald-600 dark:text-emerald-400"></i>
                            <span>อ่านประกาศ PDPA ฉบับเต็ม</span>
                            <i class="ph-bold ph-caret-right text-[10px] text-slate-400"></i>
                        </button>
                    </div>

                    <!-- 3 Pillars Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 pt-3 text-xs">
                        <div
                            class="flex items-start gap-2.5 p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/60 shadow-2xs">
                            <span
                                class="w-6 h-6 rounded-md bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 text-sm mt-0.5">
                                <i class="ph-fill ph-lock-key"></i>
                            </span>
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">เป็นความลับสูงสุด
                                </div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                                    เข้าถึงได้เฉพาะคณะกรรมการที่เกี่ยวข้องเท่านั้น พร้อมระบบความปลอดภัยขั้นสูง</div>
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2.5 p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/60 shadow-2xs">
                            <span
                                class="w-6 h-6 rounded-md bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 flex items-center justify-center shrink-0 text-sm mt-0.5">
                                <i class="ph-fill ph-shield-star"></i>
                            </span>
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">ไม่มีผลต่อเกรดหรือการเรียน</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                                    คุ้มครองผู้ส่งเรื่อง ปลอดภัย 100% ไม่มีการเอาผิดย้อนหลัง</div>
                            </div>
                        </div>

                        <div
                            class="flex items-start gap-2.5 p-3 rounded-xl bg-white dark:bg-slate-800/80 border border-slate-200/70 dark:border-slate-700/60 shadow-2xs">
                            <span
                                class="w-6 h-6 rounded-md bg-purple-50 dark:bg-purple-950/60 text-purple-600 dark:text-purple-400 flex items-center justify-center shrink-0 text-sm mt-0.5">
                                <i class="ph-fill ph-eye-slash"></i>
                            </span>
                            <div>
                                <div class="font-bold text-slate-800 dark:text-slate-200">โหมดไม่เปิดเผยตัวตน 100%</div>
                                <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-0.5 leading-snug">
                                    เลือกไม่กรอกชื่อ/รหัสได้ ระบบไม่บันทึก IP หรือตัวตนลงในฐานข้อมูลเด็ดขาด</div>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="grievanceForm" onsubmit="handleGrievanceSubmit(event)" enctype="multipart/form-data"
                    class="space-y-8">

                    <!-- Anti-Spam Bot Honeypot (Invisible) -->
                    <div style="display:none !important;" aria-hidden="true">
                        <label for="griev_website_url">Website URL (leave blank)</label>
                        <input type="text" id="griev_website_url" name="website_url" value="" tabindex="-1"
                            autocomplete="off">
                    </div>

                    <!-- Anonymous Notice Banner (Dynamic) -->
                    <div id="anonymousNoticeBox"
                        class="hidden p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60 flex items-start gap-3">
                        <div
                            class="w-9 h-9 rounded-xl bg-amber-100 dark:bg-amber-900/50 text-amber-600 dark:text-amber-400 flex items-center justify-center shrink-0 text-xl">
                            <i class="ph-fill ph-shield-check"></i>
                        </div>
                        <div class="text-xs sm:text-sm text-amber-900 dark:text-amber-300 leading-relaxed">
                            <strong>คุณกำลังเปิดโหมดไม่เปิดเผยตัวตน (PDPA Zero-Knowledge Guarantee):</strong>
                            ระบบจะไม่จัดเก็บรหัสนักศึกษา, ชื่อ-นามสกุล หรือข้อมูลระบุตัวตนของคุณในฐานข้อมูลเด็ดขาด
                            คุณจะได้รับ <strong>รหัสติดตาม (Ticket Code)</strong> เมื่อส่งเรื่อง
                            เพื่อใช้ตรวจดูความคืบหน้าและข้อความชี้แจงด้วยตนเอง
                        </div>
                    </div>

                    <!-- Category Selection (Cards Grid) -->
                    <div>
                        <div class="flex items-center justify-between mb-3">
                            <label
                                class="block text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">
                                1. เลือกหมวดหมู่เรื่องที่ต้องการส่ง <span class="text-rose-500">*</span>
                            </label>
                            <span
                                class="text-xs text-slate-400 hidden sm:inline">เลือกลงหมวดเพื่อส่งตรงผู้รับผิดชอบ</span>
                        </div>
                        <!-- Category Selection: Mobile Dropdown (sm:hidden) -->
                        <div class="sm:hidden space-y-2.5">
                            <div class="relative">
                                <select id="mobileCategorySelect" onchange="syncMobileCategory(this.value)"
                                    class="w-full appearance-none pl-4 pr-10 py-3.5 rounded-2xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-900 dark:text-white font-bold text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition shadow-xs cursor-pointer">
                                    <option value="academic_grading" selected>⚖️ เรื่องเกรด / ข้อสอบ / การวัดผล</option>
                                    <option value="curriculum_teaching">👨‍🏫 หลักสูตร / การสอน / อาจารย์</option>
                                    <option value="internship_coop">🏢 การฝึกงาน / สหกิจศึกษา</option>
                                    <option value="facilities_it">💻 ห้องแล็บ / เครื่องคอมฯ / IT</option>
                                    <option value="student_affairs">🤝 ทุน / กิจกรรม / วินัยนักศึกษา</option>
                                    <option value="general_feedback">💡 ข้อเสนอแนะทั่วไปเพื่อพัฒนาคณะ</option>
                                </select>
                                <div
                                    class="pointer-events-none absolute right-3.5 top-1/2 -translate-y-1/2 text-slate-400">
                                    <i class="ph-bold ph-caret-down text-base"></i>
                                </div>
                            </div>

                            <!-- Dynamic Mobile Category Hint Card -->
                            <div id="mobileCategoryHint"
                                class="p-3.5 rounded-2xl bg-orange-50/70 dark:bg-slate-800/80 border border-orange-200/80 dark:border-slate-700/80 text-xs transition-all">
                                <div class="flex flex-wrap items-center justify-between gap-1.5 mb-1.5">
                                    <span id="mobileCategoryBadge"
                                        class="text-[10px] font-bold px-2 py-0.5 rounded-md bg-orange-100 text-[#f15927] dark:bg-orange-900/60 shrink-0">อุทธรณ์คะแนน</span>
                                    <span id="mobileCategoryOfficer"
                                        class="text-[11px] font-medium text-slate-500 dark:text-slate-400">ผู้วินิจฉัย:
                                        ประธานหลักสูตร & รองคณบดีวิชาการ</span>
                                </div>
                                <p id="mobileCategoryDesc"
                                    class="text-slate-600 dark:text-slate-300 text-[11px] leading-relaxed">คะแนนไม่ตรง,
                                    ขอตรวจกระดาษคำตอบ, การตัดเกรดไม่เป็นธรรม</p>
                            </div>
                        </div>

                        <!-- Category Selection: Desktop Cards Grid (hidden sm:grid) -->
                        <div class="hidden sm:grid sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">

                            <!-- Academic Grading -->
                            <label class="relative cursor-pointer group block">
                                <input type="radio" name="category" value="academic_grading" class="peer sr-only"
                                    checked
                                    onchange="updateCategoryContext('academic_grading'); updateCategoryHint('academic_grading')">
                                <div
                                    class="p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 peer-checked:border-[#f15927] peer-checked:ring-2 peer-checked:ring-[#f15927]/20 peer-checked:bg-orange-50/40 dark:peer-checked:bg-orange-950/20 group-hover:border-slate-300 dark:group-hover:border-slate-600 transition-all h-full flex flex-col justify-between shadow-xs">
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span
                                                class="w-10 h-10 rounded-xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 flex items-center justify-center text-xl shrink-0">
                                                <i class="ph-fill ph-scales"></i>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-orange-100 text-[#f15927] dark:bg-orange-900/60">อุทธรณ์คะแนน</span>
                                        </div>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">เรื่องเกรด /
                                            ข้อสอบ / การวัดผล</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            คะแนนไม่ตรง, ขอตรวจกระดาษคำตอบ, การตัดเกรดไม่เป็นธรรม</div>
                                    </div>
                                    <div
                                        class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                        <i class="ph-bold ph-user-circle-gear text-slate-400"></i>
                                        <span>ผู้วินิจฉัย: ประธานหลักสูตร & รองคณบดีวิชาการ</span>
                                    </div>
                                </div>
                            </label>

                            <!-- Curriculum & Teaching -->
                            <label class="relative cursor-pointer group block">
                                <input type="radio" name="category" value="curriculum_teaching" class="peer sr-only"
                                    onchange="updateCategoryContext('curriculum_teaching'); updateCategoryHint('curriculum_teaching')">
                                <div
                                    class="p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 peer-checked:border-[#f15927] peer-checked:ring-2 peer-checked:ring-[#f15927]/20 peer-checked:bg-orange-50/40 dark:peer-checked:bg-orange-950/20 group-hover:border-slate-300 dark:group-hover:border-slate-600 transition-all h-full flex flex-col justify-between shadow-xs">
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span
                                                class="w-10 h-10 rounded-xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 border border-blue-200/80 dark:border-blue-900/60 flex items-center justify-center text-xl shrink-0">
                                                <i class="ph-fill ph-chalkboard-teacher"></i>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-blue-100 text-blue-700 dark:bg-blue-900/60">การสอน</span>
                                        </div>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">หลักสูตร / การสอน
                                            / อาจารย์</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            เนื้อหาไม่ตรง มคอ., ภาระงานเกินเกณฑ์, การเข้าสอน, พฤติกรรมอาจารย์</div>
                                    </div>
                                    <div
                                        class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                        <i class="ph-bold ph-user-circle-gear text-slate-400"></i>
                                        <span>ผู้วินิจฉัย: ประธานหลักสูตร & กรรมการวิชาการ</span>
                                    </div>
                                </div>
                            </label>

                            <!-- Internship & Co-op -->
                            <label class="relative cursor-pointer group block">
                                <input type="radio" name="category" value="internship_coop" class="peer sr-only"
                                    onchange="updateCategoryContext('internship_coop'); updateCategoryHint('internship_coop')">
                                <div
                                    class="p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 peer-checked:border-[#f15927] peer-checked:ring-2 peer-checked:ring-[#f15927]/20 peer-checked:bg-orange-50/40 dark:peer-checked:bg-orange-950/20 group-hover:border-slate-300 dark:group-hover:border-slate-600 transition-all h-full flex flex-col justify-between shadow-xs">
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span
                                                class="w-10 h-10 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 border border-emerald-200/80 dark:border-emerald-900/60 flex items-center justify-center text-xl shrink-0">
                                                <i class="ph-fill ph-buildings"></i>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60">ฝึกงาน</span>
                                        </div>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">การฝึกงาน /
                                            สหกิจศึกษา</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            ปัญหาในสถานประกอบการ, การนิเทศก์, งานไม่ตรงสาย, ความไม่ปลอดภัย</div>
                                    </div>
                                    <div
                                        class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                        <i class="ph-bold ph-user-circle-gear text-slate-400"></i>
                                        <span>ผู้วินิจฉัย: หัวหน้างานสหกิจฯ & อาจารย์นิเทศก์</span>
                                    </div>
                                </div>
                            </label>

                            <!-- Facilities & IT -->
                            <label class="relative cursor-pointer group block">
                                <input type="radio" name="category" value="facilities_it" class="peer sr-only"
                                    onchange="updateCategoryContext('facilities_it'); updateCategoryHint('facilities_it')">
                                <div
                                    class="p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 peer-checked:border-[#f15927] peer-checked:ring-2 peer-checked:ring-[#f15927]/20 peer-checked:bg-orange-50/40 dark:peer-checked:bg-orange-950/20 group-hover:border-slate-300 dark:group-hover:border-slate-600 transition-all h-full flex flex-col justify-between shadow-xs">
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span
                                                class="w-10 h-10 rounded-xl bg-purple-50 dark:bg-purple-950/60 text-purple-600 border border-purple-200/80 dark:border-purple-900/60 flex items-center justify-center text-xl shrink-0">
                                                <i class="ph-fill ph-desktop-tower"></i>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-purple-100 text-purple-700 dark:bg-purple-900/60">โครงสร้างพื้นฐาน</span>
                                        </div>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">ห้องแล็บ /
                                            เครื่องคอมฯ / IT</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            สเปกเครื่อง, ซอฟต์แวร์ติดสิทธิ์, Wi-Fi ช้า, แอร์ห้องเรียน, โปรเจกเตอร์ชำรุด
                                        </div>
                                    </div>
                                    <div
                                        class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                        <i class="ph-bold ph-user-circle-gear text-slate-400"></i>
                                        <span>ผู้วินิจฉัย: ผู้ดูแลห้องแล็บ & สำนักงานคณบดี</span>
                                    </div>
                                </div>
                            </label>

                            <!-- Student Affairs -->
                            <label class="relative cursor-pointer group block">
                                <input type="radio" name="category" value="student_affairs" class="peer sr-only"
                                    onchange="updateCategoryContext('student_affairs'); updateCategoryHint('student_affairs')">
                                <div
                                    class="p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 peer-checked:border-[#f15927] peer-checked:ring-2 peer-checked:ring-[#f15927]/20 peer-checked:bg-orange-50/40 dark:peer-checked:bg-orange-950/20 group-hover:border-slate-300 dark:group-hover:border-slate-600 transition-all h-full flex flex-col justify-between shadow-xs">
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span
                                                class="w-10 h-10 rounded-xl bg-rose-50 dark:bg-rose-950/60 text-rose-600 border border-rose-200/80 dark:border-rose-900/60 flex items-center justify-center text-xl shrink-0">
                                                <i class="ph-fill ph-hand-heart"></i>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-rose-100 text-rose-700 dark:bg-rose-900/60">กิจการนักศึกษา</span>
                                        </div>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">ทุน / กิจกรรม /
                                            วินัยนักศึกษา</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            การจัดสรรทุนการศึกษา, ชี้แจงชั่วโมงกิจกรรม, การรังแกหรือพฤติกรรมไม่เหมาะสม
                                        </div>
                                    </div>
                                    <div
                                        class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                        <i class="ph-bold ph-user-circle-gear text-slate-400"></i>
                                        <span>ผู้วินิจฉัย: รองคณบดีฝ่ายพัฒนานักศึกษา</span>
                                    </div>
                                </div>
                            </label>

                            <!-- General Feedback -->
                            <label class="relative cursor-pointer group block">
                                <input type="radio" name="category" value="general_feedback" class="peer sr-only"
                                    onchange="updateCategoryContext('general_feedback'); updateCategoryHint('general_feedback')">
                                <div
                                    class="p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/60 peer-checked:border-[#f15927] peer-checked:ring-2 peer-checked:ring-[#f15927]/20 peer-checked:bg-orange-50/40 dark:peer-checked:bg-orange-950/20 group-hover:border-slate-300 dark:group-hover:border-slate-600 transition-all h-full flex flex-col justify-between shadow-xs">
                                    <div>
                                        <div class="flex items-center justify-between mb-3">
                                            <span
                                                class="w-10 h-10 rounded-xl bg-amber-50 dark:bg-amber-950/60 text-amber-600 border border-amber-200/80 dark:border-amber-900/60 flex items-center justify-center text-xl shrink-0">
                                                <i class="ph-fill ph-lightbulb"></i>
                                            </span>
                                            <span
                                                class="text-[11px] font-bold px-2 py-0.5 rounded-md bg-amber-100 text-amber-700 dark:bg-amber-900/60">ข้อเสนอแนะ</span>
                                        </div>
                                        <div class="text-sm font-bold text-slate-900 dark:text-white">
                                            ข้อเสนอแนะทั่วไปเพื่อพัฒนาคณะ</div>
                                        <div class="text-xs text-slate-500 dark:text-slate-400 mt-1 leading-relaxed">
                                            ไอเดียจัดกิจกรรม, การปรับปรุงบริการ, เสริมทักษะอาชีพยุคใหม่</div>
                                    </div>
                                    <div
                                        class="mt-3 pt-2.5 border-t border-slate-100 dark:border-slate-800 text-[11px] text-slate-500 dark:text-slate-400 flex items-center gap-1.5">
                                        <i class="ph-bold ph-user-circle-gear text-slate-400"></i>
                                        <span>ผู้รับเรื่อง: คณะกรรมการบริหารคณะ</span>
                                    </div>
                                </div>
                            </label>

                        </div>
                    </div>

                    <!-- Student Identity Fields (Hidden if Anonymous is enabled) -->
                    <div id="studentIdentitySection"
                        class="p-4 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1">
                            <span
                                class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider flex items-center gap-2">
                                <i class="ph-bold ph-identification-badge text-base text-[#f15927]"></i>
                                <span>2. ข้อมูลผู้ยื่นเรื่อง (เปิดเผยเฉพาะคณะกรรมการเพื่อประสานงาน)</span>
                            </span>
                            <span class="text-[11px] text-slate-400">จำเป็นสำหรับการอุทธรณ์เกรดเป็นทางการ</span>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">รหัสนักศึกษา</label>
                                <div>
                                    <input type="text" name="student_id" id="inputStudentId"
                                        value="<?= htmlspecialchars($defaultStudentId) ?>" placeholder="เช่น 6414630xx"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">ชื่อ -
                                    นามสกุล</label>
                                <div>
                                    <input type="text" name="student_name" id="inputStudentName"
                                        value="<?= htmlspecialchars($defaultStudentName) ?>"
                                        placeholder="ชื่อ-นามสกุลจริง"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">อีเมลติดต่อกลับ</label>
                                <div>
                                    <input type="email" name="student_email" id="inputStudentEmail"
                                        value="<?= htmlspecialchars($defaultStudentEmail) ?>"
                                        placeholder="example@crru.ac.th"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>
                            <div>
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">เบอร์โทรศัพท์
                                    (ถ้าสะดวก)</label>
                                <div>
                                    <input type="tel" name="student_phone" id="inputStudentPhone"
                                        value="<?= htmlspecialchars($defaultStudentPhone) ?>" placeholder="08X-XXX-XXXX"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Contextual Course / Instructor / Company fields -->
                    <div id="contextFieldsSection"
                        class="p-4 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700/80 space-y-4">
                        <span
                            class="text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider flex items-center gap-2">
                            <i class="ph-bold ph-clipboard-text text-base text-[#f15927]"></i>
                            <span>3. ข้อมูลบริบทที่เกี่ยวข้อง (ช่วยให้การสอบสวนรวดเร็วขึ้น)</span>
                        </span>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3 sm:gap-4">
                            <div id="groupRelatedCourse">
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">รหัสวิชา
                                    / ชื่อวิชาที่เกี่ยวข้อง</label>
                                <div>
                                    <input type="text" name="related_course" id="inputRelatedCourse"
                                        placeholder="เช่น DT1101 การเขียนโปรแกรมคอมพิวเตอร์"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>

                            <div id="groupRelatedInstructor">
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">อาจารย์ผู้สอน
                                    / ผู้รับผิดชอบ</label>
                                <div>
                                    <input type="text" name="related_instructor" id="inputRelatedInstructor"
                                        placeholder="ระบุชื่ออาจารย์ (ถ้ามี)"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>

                            <div id="groupRelatedCompany" class="hidden">
                                <label
                                    class="block text-xs font-semibold text-slate-700 dark:text-slate-300 mb-1.5">สถานประกอบการ
                                    / บริษัทฝึกงาน</label>
                                <div>
                                    <input type="text" name="related_company" id="inputRelatedCompany"
                                        placeholder="ระบุชื่อบริษัทหรือสถานที่ฝึกงาน"
                                        class="w-full px-3.5 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Subject & Description -->
                    <div class="space-y-4">
                        <div>
                            <label
                                class="block text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-2">
                                4. หัวข้อเรื่องร้องเรียน / ข้อเสนอแนะ <span class="text-rose-500">*</span>
                            </label>
                            <div>
                                <input type="text" name="subject" required
                                    placeholder="ระบุหัวข้อให้ชัดเจน เช่น ขออุทธรณ์คะแนนเก็บกลางภาควิชา..., เครื่องคอมพิวเตอร์ Lab 3 หน้าจอติดดับ"
                                    class="w-full px-4 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm font-medium focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                            </div>
                        </div>

                        <div>
                            <label
                                class="block text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-2">
                                5. รายละเอียดเหตุการณ์และข้อเท็จจริง <span class="text-rose-500">*</span>
                            </label>
                            <textarea name="description" rows="5" required placeholder="โปรดระบุรายละเอียดอย่างตรงไปตรงมา เช่น:
• วัน เวลา และสถานที่เกิดเหตุ
• พฤติการณ์หรือข้อเท็จจริงที่เกิดขึ้น
• ผลกระทบที่ได้รับ
• สิ่งที่ประสงค์ให้คณะหรือหลักสูตรดำเนินการช่วยเหลือหรือตรวจสอบ"
                                class="w-full px-4 py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm leading-relaxed focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors"></textarea>
                        </div>
                    </div>

                    <!-- File Evidence Upload -->
                    <div>
                        <label
                            class="block text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider mb-2">
                            6. แนบหลักฐานประกอบ (ถ้ามี เช่น ภาพถ่าย, แคปเจอร์หน้าจอ, ไฟล์ PDF)
                        </label>
                        <div
                            class="mt-1 flex justify-center px-4 sm:px-6 pt-6 pb-6 border-2 border-slate-300 dark:border-slate-700 border-dashed rounded-2xl hover:border-[#f15927] dark:hover:border-[#f15927] transition-colors bg-slate-50/50 dark:bg-slate-800/20">
                            <div class="space-y-2 text-center max-w-md">
                                <div
                                    class="w-12 h-12 rounded-xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/60 mx-auto flex items-center justify-center text-2xl">
                                    <i class="ph-bold ph-cloud-arrow-up"></i>
                                </div>
                                <div
                                    class="flex flex-wrap text-sm text-slate-600 dark:text-slate-300 justify-center gap-1">
                                    <label for="evidence_file"
                                        class="relative cursor-pointer font-bold text-[#f15927] hover:underline focus-within:outline-none">
                                        <span>คลิกเพื่อเลือกไฟล์</span>
                                        <input id="evidence_file" name="evidence_file" type="file"
                                            accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx" class="sr-only"
                                            onchange="previewUploadFileName(this)">
                                    </label>
                                    <span class="text-slate-500 dark:text-slate-400">หรือลากไฟล์มาวางที่นี่</span>
                                </div>
                                <p class="text-xs text-slate-400">รองรับไฟล์รูปภาพ (JPG, PNG, WEBP) หรือเอกสาร PDF, DOC,
                                    DOCX ขนาดไม่เกิน 10MB</p>
                                <div id="fileUploadPreview"
                                    class="hidden text-xs font-bold text-emerald-600 dark:text-emerald-400 mt-2 flex items-center justify-center gap-1.5 flex-wrap">
                                    <i class="ph-bold ph-file-arrow-up text-base shrink-0"></i>
                                    <span id="fileUploadName" class="break-all"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Human Verification (CAPTCHA) -->
                    <div
                        class="p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80 space-y-3">
                        <div class="flex items-center justify-between">
                            <label
                                class="flex items-center gap-2 text-xs sm:text-sm font-bold text-slate-800 dark:text-slate-200 uppercase tracking-wider">
                                <i class="ph-bold ph-shield-check text-[#f15927] text-lg"></i>
                                <span>ยืนยันความเป็นมนุษย์ <span class="text-rose-500">*</span></span>
                            </label>
                            <span
                                class="text-[11px] text-[#f15927] font-medium bg-orange-100/70 dark:bg-orange-950/60 px-2.5 py-0.5 rounded-full border border-orange-200 dark:border-orange-800/60">
                                คำนวณผลลัพธ์เลขในภาพ
                            </span>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-3">
                            <!-- Captcha Image Container -->
                            <div class="relative group w-full sm:w-auto shrink-0">
                                <div
                                    class="w-full sm:w-44 h-12 bg-white rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 shadow-inner flex items-center justify-center p-1">
                                    <img src="admin/captcha.php" id="grievanceCaptchaImg" alt="CAPTCHA"
                                        onclick="refreshGrievanceCaptcha()"
                                        class="w-full h-full object-fill rounded-lg cursor-pointer hover:opacity-85 transition-opacity mix-blend-multiply dark:mix-blend-normal filter contrast-125"
                                        title="คลิกเพื่อเปลี่ยนโจทย์คำนวณใหม่">
                                </div>
                                <button type="button" onclick="refreshGrievanceCaptcha()" title="เปลี่ยนโจทย์คำนวณ"
                                    class="absolute -right-2 -top-2 w-7 h-7 bg-white dark:bg-slate-700 text-[#f15927] rounded-full border border-slate-200 dark:border-slate-600 flex items-center justify-center shadow-md transition-transform hover:rotate-180 duration-500 hover:scale-110 cursor-pointer">
                                    <i class="ph-bold ph-arrows-clockwise text-xs"></i>
                                </button>
                            </div>

                            <!-- Captcha Input -->
                            <div class="w-full flex-1 relative group">
                                <i
                                    class="ph-bold ph-math-operations absolute left-4 top-1/2 -translate-y-1/2 text-slate-400 group-focus-within:text-[#f15927] transition-colors text-lg"></i>
                                <input type="number" name="captcha" id="grievanceCaptchaInput"
                                    class="w-full h-12 pl-11 pr-4 text-center text-lg font-bold rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 focus:border-[#f15927] dark:focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 outline-none text-slate-800 dark:text-slate-100 placeholder:text-slate-400 placeholder:font-light placeholder:text-sm shadow-xs transition-all"
                                    placeholder="กรอกผลลัพธ์เลขในภาพ..." required autocomplete="off">
                            </div>
                        </div>
                    </div>

                    <!-- Mandatory PDPA Consent Checkbox Card (Explicit Compliance) -->
                    <div
                        class="p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700/80">
                        <label class="flex items-start gap-3 cursor-pointer select-none">
                            <input type="checkbox" id="pdpaConsentCheckbox" required
                                class="mt-0.5 w-4 h-4 text-[#f15927] rounded border-slate-300 dark:border-slate-600 focus:ring-[#f15927] cursor-pointer shrink-0">
                            <div class="text-xs leading-relaxed text-slate-700 dark:text-slate-300">
                                <span class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                                    <i
                                        class="ph-fill ph-shield-check text-emerald-600 dark:text-emerald-400 text-sm shrink-0"></i>
                                    <span>ความยินยอมในการประมวลผลข้อมูลส่วนบุคคล (PDPA Consent) <span
                                            class="text-rose-500">*</span></span>
                                </span>
                                <p class="text-[11px] text-slate-500 dark:text-slate-400 mt-1">
                                    ข้าพเจ้ารับทราบประกาศคุ้มครองข้อมูลส่วนบุคคล (PDPA Privacy Notice)
                                    และยินยอมให้คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                                    จัดเก็บและประมวลผลข้อมูลในแบบฟอร์มนี้ เพื่อการตรวจสอบข้อเท็จจริง ประสานงาน
                                    และแก้ไขปัญหาทางวิชาการตามระเบียบมหาวิทยาลัย ข้อมูลจะถูกเก็บรักษาเป็นความลับสูงสุด
                                </p>
                            </div>
                        </label>
                    </div>

                    <!-- Submit Button Area -->
                    <div
                        class="pt-5 flex flex-col sm:flex-row items-center justify-between gap-4 border-t border-slate-100 dark:border-slate-800">
                        <div class="text-xs text-slate-500 dark:text-slate-400 flex items-center gap-2">
                            <i class="ph-fill ph-lock-key text-emerald-600 text-lg shrink-0"></i>
                            <span>ข้อมูลได้รับการคุ้มครองความปลอดภัยตาม พ.ร.บ. PDPA และระเบียบมหาวิทยาลัย</span>
                        </div>
                        <button type="submit" id="btnSubmitGrievance"
                            style="background-color: #f15927 !important; color: #ffffff !important;"
                            class="w-full sm:w-auto px-8 py-3.5 rounded-xl font-bold text-sm sm:text-base crru-grievance-btn-primary shadow-sm hover:shadow-md transition-all flex items-center justify-center gap-2.5 cursor-pointer">
                            <i class="ph-bold ph-paper-plane-right text-lg"></i>
                            <span>ส่งเรื่องร้องเรียน / ข้อเสนอแนะ</span>
                        </button>
                    </div>

                </form>

            </div>
        </section>

        <!-- =================================================================== -->
        <!-- TAB 2: TRACK TICKET STATUS                                          -->
        <!-- =================================================================== -->
        <section id="tab-content-track" class="tab-pane hidden">
            <div
                class="gv-section-card bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200 dark:border-slate-800">

                <div class="max-w-2xl lg:max-w-3xl 2xl:max-w-4xl mx-auto text-center mb-6 sm:mb-8 lg:mb-10 2xl:mb-12">
                    <span
                        class="w-10 h-10 sm:w-12 sm:h-12 md:w-13 md:h-13 2xl:w-16 2xl:h-16 rounded-xl sm:rounded-2xl 2xl:rounded-3xl bg-orange-50 dark:bg-orange-950/60 text-[#f15927] border border-orange-200/80 dark:border-orange-900/50 inline-flex items-center justify-center text-xl sm:text-2xl md:text-2xl 2xl:text-3xl mb-2.5 sm:mb-3 2xl:mb-4 shadow-2xs">
                        <i class="ph-fill ph-ticket"></i>
                    </span>
                    <h2
                        class="text-base sm:text-lg md:text-xl lg:text-2xl xl:text-2xl 2xl:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight sm:leading-snug">
                        ติดตามความคืบหน้าด้วยรหัส Ticket
                    </h2>
                    <p
                        class="text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-500 dark:text-slate-400 mt-1 sm:mt-1.5 2xl:mt-2 font-medium leading-relaxed">
                        กรอกรหัสติดตามที่คุณได้รับ (เช่น <code
                            class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[#f15927] font-mono text-xs sm:text-sm 2xl:text-base border border-slate-200 dark:border-slate-700">VOC-2569-XXXXX</code>)
                        เพื่อดูสถานะการดำเนินงานและข้อความชี้แจง
                    </p>

                    <!-- Search Input Box -->
                    <form onsubmit="handleTrackTicket(event)"
                        class="mt-6 flex flex-col sm:flex-row gap-2.5 max-w-lg mx-auto">
                        <div class="flex-1">
                            <input type="text" id="trackTicketInput" value="<?= htmlspecialchars($presetTicket) ?>"
                                required placeholder="รหัส Ticket เช่น VOC-2569-48215"
                                class="w-full px-4 py-2.5 sm:py-3 rounded-xl border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-slate-900 dark:text-slate-100 text-sm font-mono uppercase focus:border-[#f15927] focus:ring-2 focus:ring-[#f15927]/20 focus:outline-none transition-colors">
                        </div>
                        <button type="submit" id="btnTrackTicket"
                            style="background-color: #f15927 !important; color: #ffffff !important;"
                            class="w-full sm:w-auto px-6 py-2.5 sm:py-3 rounded-xl crru-grievance-btn-primary font-bold text-sm sm:text-base shadow-sm transition-all flex items-center justify-center gap-2 shrink-0 cursor-pointer">
                            <i class="ph-bold ph-magnifying-glass text-lg"></i>
                            <span>ตรวจสอบ Ticket</span>
                        </button>
                    </form>
                </div>

                <!-- Live Tracking Result Container (Injected via JS) -->
                <div id="trackResultContainer" class="hidden"></div>

            </div>
        </section>

        <!-- =================================================================== -->
        <!-- TAB 3: WORKFLOW, RESPONSIBLE AUTHORITIES & SLA GUIDE                -->
        <!-- =================================================================== -->
        <section id="tab-content-guide" class="tab-pane hidden">
            <div
                class="gv-section-card bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200 dark:border-slate-800 space-y-6 sm:space-y-10">

                <div class="text-center max-w-3xl lg:max-w-4xl 2xl:max-w-5xl mx-auto space-y-2.5">
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-bold gv-critical-soft">
                        <span class="gv-live-dot"></span>
                        <span>โปร่งใส ตรวจสอบได้ 24 ชม.</span>
                    </div>
                    <h2
                        class="text-base sm:text-lg md:text-xl lg:text-2xl xl:text-2xl 2xl:text-3xl font-extrabold text-slate-900 dark:text-white tracking-tight leading-tight sm:leading-snug">
                        กระบวนการรับเรื่องและผู้มีอำนาจหน้าที่
                    </h2>
                    <p
                        class="text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-500 dark:text-slate-400 font-medium leading-relaxed">
                        คลิกเลือกหมวดหมู่ในแผนผังเพื่อดูผู้รับผิดชอบ กรอบเวลา SLA และสิทธิ์การคัดค้านผล
                    </p>
                </div>

                <!-- Unified Interactive Map Flowchart + Embedded Responsible Authority Matrix -->
                <div class="space-y-4">
                    <!-- Compact Color Legend & Selected Route SLA Strip -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5">
                        <div class="flex flex-wrap items-center gap-3 text-xs text-slate-600 dark:text-slate-300">
                            <span class="inline-flex items-center gap-1.5 font-semibold text-red-600 dark:text-red-400">
                                <span class="gv-live-dot"></span>
                                <span>สีแดง = จุดสำคัญ / งานด่วน / ยื่นคัดค้าน</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-slate-500"></span>
                                <span>ขั้นตอนทั่วไป</span>
                            </span>
                            <span class="inline-flex items-center gap-1.5 text-emerald-700 dark:text-emerald-400 font-semibold">
                                <i class="ph-fill ph-check-circle"></i>
                                <span>ยุติเรื่อง</span>
                            </span>
                        </div>
                        <span id="gvFlowSlaBadge" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold w-fit shrink-0">
                            <i class="ph-fill ph-timer text-sm"></i>
                            <span>กรอบเวลา SLA: 3 - 7 วันทำการ</span>
                        </span>
                    </div>

                    <!-- Unified Connected Architectural Dot-Grid Flowchart Map Canvas -->
                    <div class="gv-map-canvas gv-map-canvas-pad rounded-2xl flex flex-col">

                        <!-- TIER 1 (Desktop >=1024px): Red Critical Start -> Triage -> Real-time LINE Alert -> 3-Column Splitter -->
                        <svg viewBox="0 0 980 156" class="gv-flow-svg hidden lg:block w-full h-auto select-none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="แผนผังขั้นตอนที่ 1 และ 2 ก่อนส่งต่อสายงาน">
                            <defs>
                                <marker id="gvT1ArrowRed" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#dc2626" />
                                </marker>
                                <marker id="gvT1ArrowSlate" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#64748b" />
                                </marker>
                            </defs>

                            <!-- Connector 01 -> 02 -->
                            <line x1="276" y1="53" x2="323" y2="53" stroke="#dc2626" stroke-width="2.5" marker-end="url(#gvT1ArrowRed)" />
                            <!-- Connector 02 -> LINE Real-time Alert -->
                            <line x1="651" y1="53" x2="703" y2="53" class="gv-loop-animate" stroke="#dc2626" stroke-width="2.5" marker-end="url(#gvT1ArrowRed)" />

                            <!-- 3-Way Splitter Bus feeding Step 03 Matrix Columns (160, 490, 820) -->
                            <line x1="490" y1="94" x2="490" y2="152" style="stroke: var(--gv-connector);" stroke-width="2.5" marker-end="url(#gvT1ArrowSlate)" />
                            <path d="M 490 122 L 172 122 Q 160 122 160 134 L 160 152" style="stroke: var(--gv-connector);" stroke-width="2.5" fill="none" marker-end="url(#gvT1ArrowSlate)" />
                            <path d="M 490 122 L 808 122 Q 820 122 820 134 L 820 152" style="stroke: var(--gv-connector);" stroke-width="2.5" fill="none" marker-end="url(#gvT1ArrowSlate)" />

                            <!-- NODE 01: CRITICAL RED START PILL -->
                            <rect x="20" y="10" width="256" height="86" rx="43" fill="none" stroke="#dc2626" stroke-opacity="0.22" stroke-width="4" />
                            <rect x="24" y="14" width="248" height="78" rx="39" fill="#dc2626" />
                            <text x="148" y="48" text-anchor="middle" fill="#ffffff" font-size="13.5" font-weight="700">01 • ยื่นเรื่องเข้าระบบ</text>
                            <text x="148" y="69" text-anchor="middle" fill="#fee2e2" font-size="12">เปิดเผยตัวตน หรือ นิรนาม 100%</text>

                            <!-- NODE 02: SYSTEM & SCREENING -->
                            <rect x="329" y="12" width="322" height="82" rx="14" style="fill: var(--gv-card); stroke: var(--gv-border);" stroke-width="2" />
                            <rect x="345" y="13" width="290" height="3.5" rx="1.75" fill="#dc2626" />
                            <text x="490" y="45" text-anchor="middle" style="fill: var(--gv-text);" font-size="13.5" font-weight="700">02 • ออก Ticket &amp; คัดกรอง</text>
                            <text x="490" y="69" text-anchor="middle" style="fill: var(--gv-red);" font-size="12" font-weight="700">ตรวจข้อมูลเบื้องต้นภายใน 1–2 วันทำการ</text>

                            <!-- CRITICAL REAL-TIME LINE ALERT -->
                            <rect x="709" y="14" width="246" height="78" rx="14" style="fill: var(--gv-red-soft); stroke: var(--gv-red);" stroke-width="2" />
                            <text x="832" y="46" text-anchor="middle" style="fill: var(--gv-red);" font-size="13.5" font-weight="700">● แจ้งเตือน LINE ทันที</text>
                            <text x="832" y="68" text-anchor="middle" style="fill: var(--gv-text);" font-size="12">ส่งตรงผู้รับผิดชอบอัตโนมัติ</text>
                        </svg>

                        <!-- TIER 1 (Tablet & Mobile <1024px): Compact Vertical Intake Connectors -->
                        <div class="lg:hidden space-y-2 mb-1">
                            <div class="gv-critical-badge rounded-full px-4 py-3 text-center shadow-sm">
                                <div class="text-xs font-bold">01 • ยื่นเรื่องเข้าระบบ</div>
                                <div class="text-xs text-white opacity-90 mt-0.5">เปิดเผยตัวตน หรือ นิรนาม 100%</div>
                            </div>

                            <div class="flex justify-center text-red-600 dark:text-red-400">
                                <svg class="block w-5 h-6" viewBox="0 0 20 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <line x1="10" y1="0" x2="10" y2="19" stroke="currentColor" stroke-width="2.5" />
                                    <path d="M4 14L10 21L16 14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>

                            <div class="rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 p-3.5 text-center space-y-2">
                                <div class="text-xs font-bold text-slate-900 dark:text-white">02 • ออก Ticket &amp; คัดกรองภายใน 1–2 วันทำการ</div>
                                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold gv-critical-soft">
                                    <span class="gv-live-dot"></span>
                                    <span>แจ้งเตือน LINE ผู้รับผิดชอบอัตโนมัติ</span>
                                </div>
                            </div>

                            <div class="flex justify-center text-slate-500 dark:text-slate-400">
                                <svg class="block w-5 h-6" viewBox="0 0 20 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <line x1="10" y1="0" x2="10" y2="19" stroke="currentColor" stroke-width="2.5" />
                                    <path d="M4 14L10 21L16 14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>
                        </div>

                        <!-- TIER 2: EMBEDDED STEP 03 — 6-CATEGORY RESPONSIBLE AUTHORITY MATRIX -->
                        <div class="gv-step-frame gv-step-frame-pad rounded-2xl space-y-3.5">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 pb-3 border-b border-slate-100 dark:border-slate-800">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="gv-critical-badge px-2.5 py-0.5 rounded-md text-xs font-bold">STEP 03</span>
                                    <span class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white">
                                        ผู้มีอำนาจหน้าที่ตอบข้อร้องเรียนตามประเภทเรื่อง (6 สายงาน)
                                    </span>
                                </div>
                                <span class="text-xs font-semibold text-red-600 dark:text-red-400 shrink-0">
                                    ป้ายแดง = แก้ไขด่วน (1–3 วันทำการ)
                                </span>
                            </div>

                            <div id="gv-flow-matrix-grid" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3"></div>
                        </div>

                        <!-- TIER 3 CONNECTOR (Desktop 3-Column Merge Bus -> Step 04) -->
                        <svg viewBox="0 0 980 58" class="gv-flow-svg hidden lg:block w-full h-auto select-none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <marker id="gvT3LgArrowSlate" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#64748b" />
                                </marker>
                            </defs>
                            <path d="M 160 0 L 160 14 Q 160 26 172 26 L 775 26" style="stroke: var(--gv-connector);" stroke-width="2.5" fill="none" />
                            <line x1="490" y1="0" x2="490" y2="26" style="stroke: var(--gv-connector);" stroke-width="2.5" />
                            <path d="M 820 0 L 820 14 Q 820 26 808 26 L 775 26" style="stroke: var(--gv-connector);" stroke-width="2.5" fill="none" />
                            <line x1="775" y1="26" x2="775" y2="54" style="stroke: var(--gv-connector);" stroke-width="2.5" marker-end="url(#gvT3LgArrowSlate)" />
                        </svg>

                        <!-- TIER 3 CONNECTOR (Tablet 2-Column Merge Bus -> Step 04) -->
                        <svg viewBox="0 0 980 58" class="gv-flow-svg hidden md:block lg:hidden w-full h-auto select-none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                            <defs>
                                <marker id="gvT3MdArrowSlate" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#64748b" />
                                </marker>
                            </defs>
                            <path d="M 245 0 L 245 14 Q 245 26 257 26 L 775 26" style="stroke: var(--gv-connector);" stroke-width="2.5" fill="none" />
                            <path d="M 735 0 L 735 14 Q 735 26 747 26 L 775 26" style="stroke: var(--gv-connector);" stroke-width="2.5" fill="none" />
                            <line x1="775" y1="26" x2="775" y2="54" style="stroke: var(--gv-connector);" stroke-width="2.5" marker-end="url(#gvT3MdArrowSlate)" />
                        </svg>

                        <!-- TIER 3 MAIN FLOW SVG (Desktop & Tablet >=768px): Step 04 -> Critical Decision Diamond -> Accept/Close vs Red Dispute Loopback -->
                        <svg viewBox="0 0 980 308" class="gv-flow-svg hidden md:block w-full h-auto select-none" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="แผนผังขั้นตอนที่ 4 การไต่สวน จุดตัดสินใจ และขั้นตอนที่ 5 การปิดเรื่อง">
                            <defs>
                                <marker id="gvT3ArrowSlate" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#64748b" />
                                </marker>
                                <marker id="gvT3ArrowEmerald" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#059669" />
                                </marker>
                                <marker id="gvT3ArrowRed" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
                                    <path d="M 0 1 L 10 5 L 0 9 z" fill="#dc2626" />
                                </marker>
                            </defs>

                            <!-- 04 -> Decision Diamond -->
                            <line x1="590" y1="68" x2="510" y2="68" style="stroke: var(--gv-connector);" stroke-width="2.5" marker-end="url(#gvT3ArrowSlate)" />

                            <!-- Accept Branch (Left from Diamond -> Down to Step 05 -> Right to Closed) -->
                            <path d="M 294 68 L 170 68 Q 150 68 150 88 L 150 206" stroke="#059669" stroke-width="2.5" fill="none" marker-end="url(#gvT3ArrowEmerald)" />
                            <line x1="322" y1="253" x2="395" y2="253" stroke="#059669" stroke-width="2.5" marker-end="url(#gvT3ArrowEmerald)" />

                            <!-- Critical Dispute Loopback Branch (Bottom of Diamond -> Animated Vivid Red -> Back Up into 04) -->
                            <path d="M 400 132 L 400 162 Q 400 176 416 176 L 759 176 Q 775 176 775 160 L 775 133"
                                class="gv-loop-animate" stroke="#dc2626" stroke-width="2.75" fill="none" marker-end="url(#gvT3ArrowRed)" />

                            <!-- NODE 04: CRITICAL INVESTIGATION & SLA -->
                            <rect x="590" y="8" width="370" height="120" rx="14" style="fill: var(--gv-card); stroke: var(--gv-red);" stroke-width="2" />
                            <rect x="606" y="9" width="338" height="3.5" rx="1.75" fill="#dc2626" />
                            <text x="775" y="31" text-anchor="middle" style="fill: var(--gv-red);" font-size="12.5" font-weight="700">04 • ไต่สวนข้อเท็จจริงและชี้แจงผล</text>
                            <text id="gv-flow-svg-cat" x="775" y="54" text-anchor="middle" style="fill: var(--gv-text);" font-size="13.5" font-weight="700">เรื่องเกรด / การวัดผล</text>
                            <text id="gv-flow-svg-committee" x="775" y="75" text-anchor="middle" style="fill: var(--gv-muted);" font-size="12" font-weight="600">กำกับดูแล: รองคณบดีฝ่ายวิชาการ</text>
                            <text id="gv-flow-svg-sla" x="775" y="95" text-anchor="middle" fill="#059669" font-size="12" font-weight="700">SLA: 3 - 7 วันทำการ</text>
                            <text x="775" y="116" text-anchor="middle" style="fill: var(--gv-red);" font-size="11.5" font-weight="700">★ บันทึกคำชี้แจงเป็นทางการลง Ticket</text>

                            <!-- DECISION DIAMOND -->
                            <polygon points="400,6 504,68 400,130 296,68" style="fill: var(--gv-red-soft); stroke: var(--gv-red);" stroke-width="2.5" />
                            <text x="400" y="63" text-anchor="middle" style="fill: var(--gv-text);" font-size="13" font-weight="700">นักศึกษาพึงพอใจ</text>
                            <text x="400" y="83" text-anchor="middle" style="fill: var(--gv-red);" font-size="13" font-weight="700">คำชี้แจงหรือไม่?</text>

                            <!-- ACCEPT BRANCH LABEL -->
                            <rect x="78" y="116" width="144" height="26" rx="13" fill="#059669" />
                            <text x="150" y="133" text-anchor="middle" fill="#ffffff" font-size="12" font-weight="700">✓ พอใจ / ยอมรับผล</text>

                            <!-- CRITICAL DISPUTE LOOPBACK LABEL -->
                            <rect x="444" y="163" width="292" height="26" rx="13" fill="#dc2626" />
                            <text x="590" y="180" text-anchor="middle" fill="#ffffff" font-size="12" font-weight="700">↺ ไม่พอใจผล / ยื่นคัดค้าน (พิจารณาใหม่)</text>

                            <!-- NODE 05: ACKNOWLEDGE & RATE -->
                            <rect x="36" y="212" width="286" height="82" rx="14" style="fill: var(--gv-card);" stroke="#059669" stroke-width="2" />
                            <text x="179" y="244" text-anchor="middle" fill="#059669" font-size="13" font-weight="700">05 • ยืนยันรับทราบ &amp; ให้ดาว (1–5★)</text>
                            <text x="179" y="266" text-anchor="middle" style="fill: var(--gv-muted);" font-size="12">เก็บสถิติประกันคุณภาพ (QA) คณะ</text>

                            <!-- END OVAL -->
                            <rect x="402" y="215" width="224" height="76" rx="38" fill="#059669" />
                            <text x="514" y="247" text-anchor="middle" fill="#ffffff" font-size="13.5" font-weight="700">ยุติเรื่อง (Closed)</text>
                            <text x="514" y="268" text-anchor="middle" fill="#d1fae5" font-size="12">เสร็จสิ้นกระบวนการ</text>
                        </svg>

                        <!-- TIER 3 MOBILE VERTICAL FLOW (md:hidden — Zero Horizontal Scroll) -->
                        <div class="md:hidden space-y-2 mt-2">
                            <div class="flex justify-center text-slate-500 dark:text-slate-400">
                                <svg class="block w-5 h-6" viewBox="0 0 20 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <line x1="10" y1="0" x2="10" y2="19" stroke="currentColor" stroke-width="2.5" />
                                    <path d="M4 14L10 21L16 14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>

                            <!-- Step 04 Dynamic Investigation -->
                            <div class="rounded-2xl bg-white dark:bg-slate-900 border-2 border-red-500 p-3.5 space-y-1.5">
                                <div class="flex items-center justify-between gap-2 flex-wrap">
                                    <span class="text-xs font-bold text-red-600 dark:text-red-400">04 • ไต่สวนข้อเท็จจริงและชี้แจงผล</span>
                                    <span id="gv-flow-mob-sla" class="text-xs font-bold text-emerald-700 dark:text-emerald-300">3 - 7 วันทำการ</span>
                                </div>
                                <div id="gv-flow-mob-cat" class="text-sm font-bold text-slate-900 dark:text-white">เรื่องเกรด / การวัดผล</div>
                                <div id="gv-flow-mob-committee" class="text-xs font-semibold text-slate-600 dark:text-slate-300">กำกับดูแล: รองคณบดีฝ่ายวิชาการ</div>
                                <div class="text-xs font-bold text-red-600 dark:text-red-400">★ บันทึกคำชี้แจงเป็นทางการลง Ticket</div>
                            </div>

                            <div class="flex justify-center text-red-600 dark:text-red-400">
                                <svg class="block w-5 h-6" viewBox="0 0 20 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                                    <line x1="10" y1="0" x2="10" y2="19" stroke="currentColor" stroke-width="2.5" />
                                    <path d="M4 14L10 21L16 14" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </div>

                            <!-- Critical Decision Split -->
                            <div class="gv-decision-card rounded-2xl p-3 text-center">
                                <div class="text-xs font-bold text-slate-900 dark:text-white">
                                    ◇ <span class="gv-highlight-red">นักศึกษาพึงพอใจคำชี้แจงหรือไม่?</span>
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 pt-1">
                                <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/60 border border-emerald-200 dark:border-emerald-800 p-3 space-y-1">
                                    <div class="text-xs font-bold text-emerald-700 dark:text-emerald-300">✓ พอใจ / ให้ดาว (1–5★)</div>
                                    <p class="text-xs text-slate-600 dark:text-slate-300">ยุติเรื่อง (Closed) และเก็บสถิติ QA คณะ</p>
                                </div>
                                <div class="gv-dispute-box rounded-xl p-3 space-y-1">
                                    <div class="text-xs font-bold text-red-600 dark:text-red-400">↺ ไม่พอใจผล / ยื่นคัดค้าน</div>
                                    <p class="text-xs text-slate-700 dark:text-slate-200 font-medium">แจ้งเตือน LINE และวนกลับขั้น 04 พิจารณาใหม่</p>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Unified Bottom Route Action Bar -->
                    <div class="rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 text-xs">
                        <div class="flex items-center gap-2">
                            <span class="gv-live-dot"></span>
                            <div>
                                <span class="font-bold text-red-600 dark:text-red-400">เส้นทางที่เลือก:</span>
                                <span id="gvFlowActiveRouteSummary" class="text-slate-800 dark:text-slate-200 font-semibold ml-1">เรื่องเกรด / การวัดผล • ประธานหลักสูตรวิชาการ → รองคณบดีฝ่ายวิชาการ</span>
                            </div>
                        </div>
                        <button type="button" onclick="jumpToSubmitWithCategory()" class="gv-btn-red inline-flex items-center gap-1.5 px-4 py-2 rounded-xl font-bold cursor-pointer shrink-0 w-fit">
                            <span>ส่งเรื่องในหมวดนี้เลย</span>
                            <i class="ph-bold ph-arrow-right text-xs"></i>
                        </button>
                    </div>
                </div>

                <!-- Step-by-Step User Manual Inside Guide Tab (5-Tier Responsive) -->
                <div class="gv-manual-box rounded-2xl p-4 sm:p-6 space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-200 dark:border-slate-700">
                        <div class="flex items-start sm:items-center gap-3 min-w-0">
                            <span class="w-10 h-10 rounded-xl bg-orange-100 dark:bg-orange-950/60 text-[#f15927] border border-orange-200 dark:border-orange-900/60 flex items-center justify-center text-xl shrink-0">
                                <i class="ph-fill ph-book-open-text"></i>
                            </span>
                            <div class="min-w-0">
                                <h3 class="text-sm sm:text-base font-extrabold text-slate-900 dark:text-white leading-snug">
                                    คู่มือการใช้งานระบบรับฟังเสียงและเรื่องร้องทุกข์ (4 ขั้นตอน)
                                </h3>
                                <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">
                                    สรุปวิธีส่งเรื่องอย่างถูกต้อง การเก็บรหัส Ticket การอุทธรณ์ผล และนโยบายคุ้มครองสิทธิ
                                </p>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <button type="button" onclick="openGrievanceManualModal()"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-800 hover:bg-slate-100 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-bold border border-slate-200 dark:border-slate-600 transition-colors cursor-pointer">
                                <i class="ph-bold ph-book-open-text text-[#f15927]"></i>
                                <span>เปิดคู่มือสรุปย่อ</span>
                            </button>
                            <a href="<?= app_url('manual.php#grievance') ?>"
                                class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-[#f15927] hover:bg-orange-600 text-white text-xs font-bold transition-colors">
                                <span>คู่มือระบบฉบับเต็ม</span>
                                <i class="ph-bold ph-arrow-square-out text-xs"></i>
                            </a>
                        </div>
                    </div>

                    <div class="gv-manual-steps-grid">
                        <div class="gv-manual-step-card rounded-2xl p-3.5 sm:p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-orange-100 dark:bg-orange-950/60 text-[#f15927] text-[11px] font-bold font-mono">STEP 01</span>
                                <i class="ph-fill ph-note-pencil text-lg text-[#f15927]"></i>
                            </div>
                            <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">กรอกเรื่อง & เลือกโหมด PDPA</h4>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                เลือกระหว่าง <strong>เปิดเผยตัวตน</strong> (เหมาะกับอุทธรณ์เกรด/ติดต่อกลับ) หรือเปิดสวิตช์ <strong>ไม่ระบุตัวตน</strong> เลือก 1 ใน 6 หมวด แนบหลักฐานได้สูงสุด 10MB (JPG/PNG/WEBP/PDF/DOC)
                            </p>
                        </div>

                        <div class="gv-manual-step-card rounded-2xl p-3.5 sm:p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-blue-100 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 text-[11px] font-bold font-mono">STEP 02</span>
                                <i class="ph-fill ph-ticket text-lg text-blue-600 dark:text-blue-400"></i>
                            </div>
                            <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">บันทึกรหัส Ticket ไว้เสมอ</h4>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                หลังส่งสำเร็จระบบจะออกรหัส เช่น <code class="font-mono text-[#f15927]">VOC-2569-XXXXX</code> และส่งแจ้งเตือน LINE ผู้รับผิดชอบอัตโนมัติ แนะนำให้กด <strong>คัดลอก</strong> หรือแคปภาพรหัสไว้
                            </p>
                        </div>

                        <div class="gv-manual-step-card rounded-2xl p-3.5 sm:p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-rose-100 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 text-[11px] font-bold font-mono">STEP 03</span>
                                <i class="ph-fill ph-magnifying-glass text-lg text-rose-600 dark:text-rose-400"></i>
                            </div>
                            <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">ติดตามผล & ยื่นข้อโต้แย้ง</h4>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                กรอกรหัส Ticket ในแท็บ <strong>ติดตามสถานะเรื่อง</strong> เพื่อดูความคืบหน้า 5 ขั้นตอน หากไม่พึงพอใจคำชี้แจงสามารถกด <strong>ยื่นข้อโต้แย้งเพิ่มเติม</strong> (แนบหลักฐานเสริมได้ 1 ครั้ง)
                            </p>
                        </div>

                        <div class="gv-manual-step-card rounded-2xl p-3.5 sm:p-4 space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <span class="px-2 py-0.5 rounded-md bg-emerald-100 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold font-mono">STEP 04</span>
                                <i class="ph-fill ph-star text-lg text-emerald-600 dark:text-emerald-400"></i>
                            </div>
                            <h4 class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white">ยืนยันรับทราบ & ประเมินดาว</h4>
                            <p class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed">
                                เมื่อพึงพอใจผลการแก้ไข กดปุ่ม <strong>ยืนยันการรับทราบข้อมูล</strong> เพื่อยุติเรื่อง (Closed) และให้คะแนน <strong>1–5 ดาว</strong> เพื่อนำไปพัฒนาคุณภาพบริการคณะ
                            </p>
                        </div>
                    </div>
                </div>

                <!-- Whistleblower Protection Guarantee Box (Non-Retaliation Policy with Red Focus) -->
                <div class="gv-guarantee-card p-5 sm:p-6 rounded-2xl flex flex-col md:flex-row items-start sm:items-center gap-4 sm:gap-6 shadow-xs">
                    <div class="w-12 h-12 rounded-xl gv-critical-badge flex items-center justify-center text-2xl shrink-0">
                        <i class="ph-fill ph-shield-check"></i>
                    </div>
                    <div class="space-y-1.5 text-left">
                        <h4 class="text-base font-bold text-slate-900 dark:text-white flex flex-wrap items-center gap-2">
                            <span class="gv-critical-badge px-2 py-0.5 rounded-md text-xs font-bold">คุ้มครองผู้ร้องเรียน 100%</span>
                            <span>นโยบายไม่ตอบโต้ (Non-Retaliation Policy)</span>
                        </h4>
                        <p class="text-xs sm:text-sm text-slate-700 dark:text-slate-300 leading-relaxed font-normal">
                            การแจ้งเรื่องหรืออุทธรณ์ผลการเรียน
                            <span class="gv-highlight-red">จะไม่ส่งผลกระทบต่อสถานะนักศึกษา การตัดเกรด หรือความสัมพันธ์กับคณาจารย์ทั้งสิ้น</span>
                            และสามารถเลือกส่งแบบ <span class="gv-highlight-red">"ไม่เปิดเผยตัวตน (Anonymous)"</span> ได้ตลอดเวลา
                        </p>
                    </div>
                </div>

            </div>
        </section>

    </main>

</div>

<!-- Submission Success Modal (Clean Solid Modal) -->
<div id="submitSuccessModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/70 hidden">
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl shadow-xl border border-slate-200 dark:border-slate-800 max-w-md w-full p-6 text-center">
        <div
            class="w-14 h-14 rounded-2xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-600 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800 mx-auto flex items-center justify-center text-3xl mb-4">
            <i class="ph-fill ph-check-circle"></i>
        </div>
        <h3 class="text-xl font-bold text-slate-900 dark:text-white mb-2">ส่งเรื่องสำเร็จแล้ว</h3>
        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mb-3">
            ข้อมูลของคุณได้รับการบันทึกเข้าสู่ระบบอย่างปลอดภัยแล้ว กรุณาบันทึก <strong>รหัสติดตาม Ticket</strong>
            ด้านล่างนี้ไว้:
        </p>
        <div
            class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-[11px] font-medium mb-5">
            <i class="ph-bold ph-bell-ringing text-emerald-600"></i>
            <span>ระบบได้ส่งการแจ้งเตือนไปยังผู้รับผิดชอบผ่าน LINE เรียบร้อยแล้ว</span>
        </div>

        <!-- Ticket Box -->
        <div
            class="p-4 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 mb-6 flex items-center justify-between">
            <div class="text-left">
                <span class="text-[10px] font-bold uppercase tracking-wider text-[#f15927]">รหัสติดตามของคุณ</span>
                <div id="modalTicketCode" class="text-lg sm:text-xl font-bold font-mono text-slate-900 dark:text-white">
                    VOC-2569-XXXXX</div>
            </div>
            <button type="button" onclick="copyModalTicket()"
                class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-700 text-slate-700 dark:text-slate-200 text-xs font-semibold border border-slate-200 dark:border-slate-600 hover:bg-slate-50 transition-colors flex items-center gap-1.5 shadow-xs cursor-pointer">
                <i class="ph-bold ph-copy-simple text-sm"></i>
                <span id="copyTicketBtnText">คัดลอก</span>
            </button>
        </div>

        <div class="flex flex-col sm:flex-row gap-2.5">
            <button type="button" onclick="goToTrackingFromModal()"
                style="background-color: #f15927 !important; color: #ffffff !important;"
                class="flex-1 py-3 px-4 rounded-xl crru-grievance-btn-primary text-xs sm:text-sm font-bold shadow-sm transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="ph-bold ph-magnifying-glass text-base"></i>
                <span>ติดตามเรื่องนี้ทันที</span>
            </button>
            <button type="button" onclick="closeSubmitModal()"
                class="py-3 px-4 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs sm:text-sm font-semibold hover:bg-slate-200 dark:hover:bg-slate-700 transition-colors cursor-pointer">
                ปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>

<!-- =================================================================== -->
<!-- PDPA PRIVACY NOTICE & COMPLIANCE MODAL                              -->
<!-- =================================================================== -->
<div id="modal-pdpa-privacy-notice"
    class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/75 backdrop-blur-sm">
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl max-w-2xl lg:max-w-3xl 2xl:max-w-4xl w-full max-h-[92vh] sm:max-h-[88vh] shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col">
        <!-- Header -->
        <div
            class="p-4 sm:p-6 bg-slate-900 text-white flex items-center justify-between shrink-0 border-b border-slate-800">
            <div class="flex items-center gap-3">
                <div
                    class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-emerald-500/20 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-xl sm:text-2xl shrink-0">
                    <i class="ph-fill ph-shield-check"></i>
                </div>
                <div>
                    <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2 flex-wrap">
                        <span>ประกาศความเป็นส่วนตัวและการคุ้มครองข้อมูลส่วนบุคคล</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono">PDPA
                            COMPLIANT</span>
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-0.5">
                        ระบบรับฟังเสียงนักศึกษาและข้อร้องเรียน • คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                    </p>
                </div>
            </div>
            <button type="button" onclick="closePdpaNoticeModal()"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Scrollable Body -->
        <div
            class="p-5 sm:p-7 overflow-y-auto space-y-6 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed custom-scrollbar">

            <!-- Summary Banner -->
            <div
                class="p-4 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/80 text-emerald-950 dark:text-emerald-200 flex items-start gap-3">
                <i class="ph-fill ph-shield-check text-emerald-600 dark:text-emerald-400 text-2xl shrink-0 mt-0.5"></i>
                <div>
                    <div class="font-bold text-emerald-900 dark:text-emerald-300 mb-0.5">
                        เจตนารมณ์ในการคุ้มครองสิทธิและความลับของผู้ยื่นเรื่อง (Confidentiality & Protection Commitment)
                    </div>
                    <p class="text-xs text-emerald-800 dark:text-emerald-400 leading-relaxed">
                        คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                        ตระหนักถึงความสำคัญของสิทธิในความเป็นส่วนตัวและความปลอดภัยของผู้ร้องเรียนทุกคน
                        ระบบนี้พัฒนาขึ้นตามพระราชบัญญัติคุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 (PDPA)
                        พร้อมหลักประกันว่าการสะท้อนความคิดเห็นจะได้รับการคุ้มครองสูงสุด
                        ปราศจากการตอบโต้หรือผลกระทบต่อสถานะทางวิชาการใดๆ ทั้งสิ้น
                    </p>
                </div>
            </div>

            <!-- Section 1 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">1</span>
                    <span>วัตถุประสงค์ในการประมวลผลข้อมูล (Purpose of Processing)</span>
                </h4>
                <p>คณะฯ เก็บรวบรวมและประมวลผลข้อมูลของท่านตามวัตถุประสงค์อันชอบด้วยกฎหมาย ดังนี้:</p>
                <ul class="list-disc pl-5 space-y-1">
                    <li>เพื่อรับฟัง ตรวจสอบ และไต่สวนข้อเท็จจริงเกี่ยวกับการอุทธรณ์ผลการเรียน เกรด ข้อสอบ
                        หรือประเด็นทางวิชาการ</li>
                    <li>เพื่อประสานงานแก้ไขปัญหาการจัดการเรียนการสอน คุณภาพหลักสูตร และการฝึกงาน/สหกิจศึกษา</li>
                    <li>เพื่อซ่อมบำรุงและจัดสรรทรัพยากรห้องปฏิบัติการคอมพิวเตอร์ อุปกรณ์เทคโนโลยี
                        และสิ่งแวดล้อมการเรียนรู้</li>
                    <li>เพื่อเป็นข้อมูลเชิงสถิติภาพรวม (Aggregated Data)
                        ในการประกันคุณภาพการศึกษาและการบริหารจัดการเชิงยุทธศาสตร์ โดยไม่มีการระบุตัวตน</li>
                </ul>
            </div>

            <!-- Section 2 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">2</span>
                    <span>ฐานความชอบด้วยกฎหมายในการประมวลผล (Lawful Basis)</span>
                </h4>
                <div class="space-y-2">
                    <div
                        class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <strong class="text-slate-900 dark:text-white">ฐานความยินยอม (Consent - มาตรา 19):</strong>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">ในกรณีที่ท่านเลือก "เปิดเผยตัวตน"
                            เพื่อประสงค์ให้เจ้าหน้าที่หรืออาจารย์ผู้รับผิดชอบติดต่อกลับ ชี้แจงผลการอุทธรณ์
                            หรือขอข้อมูลเอกสารเพิ่มเติมโดยตรง</p>
                    </div>
                    <div
                        class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <strong class="text-slate-900 dark:text-white">ฐานประโยชน์อันชอบธรรม (Legitimate Interests -
                            มาตรา 24 (5)):</strong>
                        <p class="text-xs text-slate-600 dark:text-slate-400 mt-0.5">
                            เพื่อประโยชน์ในการรักษามาตรฐานทางวิชาการ การสืบสวนข้อเท็จจริงอย่างเป็นธรรม
                            และการพัฒนาคุณภาพการศึกษาของคณะ</p>
                    </div>
                </div>
            </div>

            <!-- Section 3 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">3</span>
                    <span>โหมดไม่เปิดเผยตัวตนและหลักการลดทอนข้อมูล (Anonymous Mode & Data Minimization)</span>
                </h4>
                <p>
                    ท่านมีอิสระอย่างสมบูรณ์ในการเลือก <strong>"โหมดไม่เปิดเผยตัวตน (Anonymous)"</strong>
                    โดยระบบจะดำเนินมาตรการลดทอนข้อมูลทางเทคนิค:
                </p>
                <div
                    class="p-3.5 rounded-xl bg-orange-50/60 dark:bg-orange-950/30 border border-orange-200/80 dark:border-orange-900/40 text-xs">
                    <div class="font-bold text-orange-900 dark:text-orange-300 flex items-center gap-1.5 mb-1">
                        <i class="ph-fill ph-eye-slash text-base text-[#f15927]"></i>
                        <span>กลไก Zero-Knowledge สำหรับโหมดนิรนาม</span>
                    </div>
                    <p class="text-orange-950 dark:text-orange-200">
                        ระบบจะไม่บันทึกรหัสนักศึกษา, ชื่อ-สกุล, หรืออีเมลลงในตารางข้อร้องเรียน แต่จะออกรหัสลับ
                        <strong>Ticket Code (เช่น VOC-2569-XXXXX)</strong>
                        ให้ท่านใช้ติดตามความคืบหน้าและประเมินผลผ่านระบบได้ด้วยตนเอง
                    </p>
                </div>
            </div>

            <!-- Section 4 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">4</span>
                    <span>มาตรการรักษาความมั่นคงปลอดภัยและการรักษาความลับ (Security & Confidentiality)</span>
                </h4>
                <ul class="list-disc pl-5 space-y-1">
                    <li><strong>Role-Based Access Control (RBAC):</strong> มีเพียงประธานหลักสูตร หัวหน้างาน
                        หรือคณะกรรมการที่ได้รับแต่งตั้งเฉพาะเรื่องเท่านั้นที่มีสิทธิ์ตรวจสอบเนื้อหา</li>
                    <li><strong>Strict Non-Retaliation Policy:</strong> ห้ามมิให้ผู้มีอำนาจ คณาจารย์ หรือบุคลากร
                        นำข้อมูลการร้องเรียนไปเป็นเหตุในการลดทอนสิทธิ ตัดเกรด หรือเลือกปฏิบัติต่อนักศึกษาโดยเด็ดขาด
                        หากฝ่าฝืนถือเป็นความผิดทางวินัยร้ายแรง</li>
                    <li><strong>Access Logs & Audit Trail:</strong>
                        มีการเก็บบันทึกประวัติการเข้าถึงและการดำเนินงานของผู้ดูแลระบบ เพื่อป้องกันการละเมิดข้อมูล</li>
                </ul>
            </div>

            <!-- Section 5 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">5</span>
                    <span>ระยะเวลาการจัดเก็บข้อมูล (Data Retention Period)</span>
                </h4>
                <p>
                    ข้อมูลข้อร้องเรียนจะถูกจัดเก็บไว้ในระบบเป็นระยะเวลา <strong>1 ปีการศึกษา</strong>
                    นับจากวันที่สถานะเปลี่ยนเป็น "ยุติเรื่อง"
                    เพื่อประโยชน์ในการตรวจสอบย้อนหลังและการประกันคุณภาพการศึกษา
                    จากนั้นระบบจะทำการลบข้อมูลหลักฐานหรือทำลายความเชื่อมโยงให้เป็นข้อมูลนิรนามถาวร
                </p>
            </div>

            <!-- Section 6 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">6</span>
                    <span>สิทธิของเจ้าของข้อมูลส่วนบุคคล (Data Subject Rights)</span>
                </h4>
                <p>ตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล พ.ศ. 2562 ท่านมีสิทธิอันชอบธรรม:</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs pt-1">
                    <div
                        class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <strong class="text-slate-900 dark:text-white">1. สิทธิขอเข้าถึง (Right of Access):</strong>
                        ขอตรวจสอบและรับสำเนาข้อมูลที่เกี่ยวข้องกับตนเอง
                    </div>
                    <div
                        class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <strong class="text-slate-900 dark:text-white">2. สิทธิขอแก้ไข (Right to
                            Rectification):</strong> ขอแก้ไขข้อมูลข้อร้องเรียนให้ถูกต้องตรงตามข้อเท็จจริง
                    </div>
                    <div
                        class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <strong class="text-slate-900 dark:text-white">3. สิทธิขอให้ลบหรือทำลาย (Right to
                            Erasure):</strong> ขอให้ลบข้อมูลส่วนบุคคลหรือหลักฐานประกอบที่ยื่นไว้
                    </div>
                    <div
                        class="p-2.5 rounded-lg bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <strong class="text-slate-900 dark:text-white">4. สิทธิถอนความยินยอม (Right to
                            Withdraw):</strong> ถอนความยินยอมในการประมวลผลข้อมูลส่วนบุคคลเมื่อใดก็ได้
                    </div>
                </div>
            </div>

            <!-- Section 7 -->
            <div class="space-y-2">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span
                        class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">7</span>
                    <span>ช่องทางการติดต่อเจ้าหน้าที่คุ้มครองข้อมูลส่วนบุคคล (DPO Contact)</span>
                </h4>
                <div
                    class="p-4 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 text-xs space-y-1">
                    <p class="font-bold text-slate-900 dark:text-white">คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                    </p>
                    <p class="text-slate-600 dark:text-slate-400">80 หมู่ 9 ตำบลบ้านดู่ อำเภอเมืองเชียงราย
                        จังหวัดเชียงราย 57100</p>
                    <p class="text-slate-600 dark:text-slate-400">อีเมล: <a href="mailto:digit@crru.ac.th"
                            class="text-[#f15927] underline">digit@crru.ac.th</a> • โทรศัพท์: 053-776000 ต่อ
                        คณะเทคโนโลยีดิจิทัล</p>
                </div>
            </div>

        </div>

        <!-- Footer -->
        <div
            class="p-4 sm:p-5 bg-slate-50 dark:bg-slate-800/80 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-center justify-between gap-3">
            <span class="text-[11px] text-slate-500 dark:text-slate-400 text-center sm:text-left">
                ปรับปรุงล่าสุด: วันที่ 23 ตุลาคม 2569 • เอกสาร PDPA Version 2.0 (Academic Grievance)
            </span>
            <button type="button" onclick="closePdpaNoticeModal()"
                style="background-color: #f15927 !important; color: #ffffff !important;"
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl crru-grievance-btn-primary font-bold text-xs shadow-sm transition-all cursor-pointer">
                รับทราบและปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>

<!-- =================================================================== -->
<!-- GRIEVANCE USER MANUAL MODAL (5-TIER RESPONSIVE QUICK GUIDE)         -->
<!-- =================================================================== -->
<div id="modal-grievance-user-manual"
    class="fixed inset-0 z-50 hidden items-center justify-center p-3 sm:p-5 bg-slate-900/75 backdrop-blur-sm">
    <div
        class="bg-white dark:bg-slate-900 rounded-3xl max-w-2xl lg:max-w-3xl 2xl:max-w-4xl w-full max-h-[92vh] sm:max-h-[88vh] shadow-2xl border border-slate-200 dark:border-slate-800 overflow-hidden flex flex-col">
        <!-- Header -->
        <div
            class="p-4 sm:p-6 bg-slate-900 text-white flex items-center justify-between shrink-0 border-b border-slate-800 gap-3">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-10 h-10 sm:w-11 sm:h-11 rounded-2xl bg-orange-500/20 text-orange-300 border border-orange-500/30 flex items-center justify-center text-xl sm:text-2xl shrink-0">
                    <i class="ph-fill ph-book-open-text"></i>
                </div>
                <div class="min-w-0">
                    <h3 class="text-sm sm:text-base font-bold text-white flex items-center gap-2 flex-wrap">
                        <span>คู่มือการใช้งานระบบรับฟังเสียงและเรื่องร้องทุกข์</span>
                        <span
                            class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-orange-500/20 text-orange-300 border border-orange-500/30 font-mono">USER GUIDE</span>
                    </h3>
                    <p class="text-[11px] sm:text-xs text-slate-300 mt-0.5">
                        แนะนำวิธีส่งเรื่อง การเลือกโหมดนิรนาม ติดตาม Ticket และสิทธิ์การยื่นข้อโต้แย้ง
                    </p>
                </div>
            </div>
            <button type="button" onclick="closeGrievanceManualModal()" aria-label="ปิดคู่มือการใช้งาน"
                class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition-colors cursor-pointer shrink-0">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <!-- Scrollable Body -->
        <div
            class="p-4 sm:p-7 overflow-y-auto space-y-5 text-xs sm:text-sm text-slate-600 dark:text-slate-300 leading-relaxed custom-scrollbar">

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 space-y-1">
                    <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                        <i class="ph-fill ph-user-check text-blue-600 dark:text-blue-400"></i>
                        <span>แบบเปิดเผยตัวตน (แนะนำสำหรับอุทธรณ์)</span>
                    </div>
                    <p class="text-xs leading-relaxed">เหมาะกับการขอตรวจกระดาษคำตอบ/อุทธรณ์เกรด หรือเรื่องที่ต้องให้หลักสูตร/คณะติดต่อกลับชี้แจงเป็นรายบุคคล</p>
                </div>
                <div class="p-3.5 rounded-2xl bg-slate-50 dark:bg-slate-800/80 border border-slate-200 dark:border-slate-700 space-y-1">
                    <div class="font-bold text-slate-900 dark:text-white flex items-center gap-1.5">
                        <i class="ph-fill ph-eye-slash text-purple-600 dark:text-purple-400"></i>
                        <span>แบบไม่ระบุตัวตน (PDPA Anonymous)</span>
                    </div>
                    <p class="text-xs leading-relaxed">ระบบจะไม่เก็บชื่อ รหัส และ IP ลงฐานข้อมูล แต่ผู้ส่ง <strong>ต้องจด/คัดลอกรหัส Ticket</strong> เพื่อติดตามผลเอง</p>
                </div>
            </div>

            <div class="space-y-3">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">1</span>
                    <span>วิธีส่งเรื่องร้องเรียน / ข้อเสนอแนะ</span>
                </h4>
                <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm">
                    <li>เลือกหมวดหมู่ให้ตรงกับประเด็น (ทั้ง 6 สายงาน มีกรอบเวลา SLA ตอบกลับต่างกัน เช่น งานด่วน IT/ข้อเสนอแนะ 1–3 วัน, เกรด 3–7 วัน)</li>
                    <li>ระบุหัวข้อและรายละเอียดเหตุการณ์ (วัน-เวลา สถานที่ ผลกระทบ และสิ่งที่ต้องการให้ดำเนินการ)</li>
                    <li>แนบหลักฐานประกอบได้ (JPG, PNG, WEBP, GIF, PDF, DOC, DOCX ขนาดไม่เกิน 10MB) ตอบเลขยืนยัน CAPTCHA และติ๊กยินยอม PDPA</li>
                </ul>
            </div>

            <div class="space-y-3">
                <h4 class="font-bold text-slate-900 dark:text-white text-sm sm:text-base flex items-center gap-2">
                    <span class="w-6 h-6 rounded-lg bg-orange-100 text-[#f15927] font-bold text-xs flex items-center justify-center">2</span>
                    <span>การติดตามผล ยื่นข้อโต้แย้ง และให้คะแนนความพึงพอใจ</span>
                </h4>
                <ul class="list-disc pl-5 space-y-1.5 text-xs sm:text-sm">
                    <li>นำรหัส <code class="px-1.5 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-[#f15927] font-mono text-xs">VOC-2569-XXXXX</code> ไปตรวจสอบได้ที่แท็บ <strong>"ติดตามสถานะเรื่อง"</strong></li>
                    <li>หากเจ้าหน้าที่มีคำชี้แจงแล้วแต่ยังมีหลักฐานเพิ่มเติม สามารถกด <strong>"ยื่นข้อโต้แย้งเพิ่มเติม"</strong> เพื่อส่งให้พิจารณาใหม่ได้ 1 ครั้ง</li>
                    <li>เมื่อพอใจผลพิจารณาแล้ว กด <strong>"ยืนยันการรับทราบข้อมูล"</strong> เพื่อปิดเรื่องและให้คะแนนดาว (1–5★)</li>
                </ul>
            </div>

            <div class="p-3.5 rounded-2xl bg-emerald-50/80 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-xs flex items-start gap-2.5">
                <i class="ph-fill ph-shield-check text-emerald-600 dark:text-emerald-400 text-xl shrink-0 mt-0.5"></i>
                <div>
                    <strong class="text-emerald-900 dark:text-emerald-300 block">นโยบายคุ้มครองผู้ร้องเรียน 100% (Non-Retaliation Policy)</strong>
                    <span class="text-emerald-800 dark:text-emerald-400">การร้องเรียนหรืออุทธรณ์ผลการเรียนจะไม่ส่งผลกระทบต่อเกรด สถานะนักศึกษา หรือความสัมพันธ์กับคณาจารย์ทั้งสิ้น</span>
                </div>
            </div>
        </div>

        <!-- Footer -->
        <div
            class="p-4 sm:p-5 bg-slate-50 dark:bg-slate-800/80 border-t border-slate-200 dark:border-slate-800 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-2.5">
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" onclick="goToGrievanceTabFromManual('submit')"
                    class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-700 hover:bg-slate-100 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold border border-slate-200 dark:border-slate-600 transition-colors cursor-pointer">
                    ไปหน้าส่งเรื่อง
                </button>
                <button type="button" onclick="goToGrievanceTabFromManual('track')"
                    class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-700 hover:bg-slate-100 dark:hover:bg-slate-600 text-slate-700 dark:text-slate-200 text-xs font-bold border border-slate-200 dark:border-slate-600 transition-colors cursor-pointer">
                    ติดตาม Ticket
                </button>
                <a href="<?= app_url('manual.php#grievance') ?>"
                    class="px-3.5 py-2 rounded-xl bg-white dark:bg-slate-700 hover:bg-slate-100 dark:hover:bg-slate-600 text-[#f15927] text-xs font-bold border border-slate-200 dark:border-slate-600 transition-colors inline-flex items-center gap-1">
                    <span>คู่มือฉบับเต็ม</span>
                    <i class="ph-bold ph-arrow-square-out text-xs"></i>
                </a>
            </div>
            <button type="button" onclick="closeGrievanceManualModal()"
                style="background-color: #f15927 !important; color: #ffffff !important;"
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl crru-grievance-btn-primary font-bold text-xs shadow-sm transition-all cursor-pointer">
                เข้าใจแล้ว ปิดหน้าต่าง
            </button>
        </div>
    </div>
</div>

<script>
    // Helper to safely escape HTML
    function escapeHTML(str) {
        if (str === null || str === undefined) return '';
        return String(str).replace(/[&<>'"`]/g, function (tag) {
            const charsToReplace = { '&': '&amp;', '<': '&lt;', '>': '&gt;', "'": '&#39;', '"': '&quot;', '`': '&#x60;' };
            return charsToReplace[tag] || tag;
        });
    }

    // Tab Switcher
    function switchGrievanceTab(tabId) {
        const tabs = ['submit', 'track', 'guide'];
        tabs.forEach(t => {
            const content = document.getElementById('tab-content-' + t);
            const btn = document.getElementById('tab-btn-' + t);
            if (content && btn) {
                if (t === tabId) {
                    content.classList.remove('hidden');
                    btn.className = 'flex-1 sm:flex-none px-2.5 sm:px-4 lg:px-5 xl:px-5.5 2xl:px-6 py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 rounded-lg sm:rounded-xl 2xl:rounded-2xl font-bold text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg transition-all flex items-center justify-center gap-1.5 sm:gap-2 2xl:gap-2.5 bg-[#f15927] text-white shadow-xs border border-orange-500 cursor-pointer whitespace-nowrap shrink-0';
                } else {
                    content.classList.add('hidden');
                    btn.className = 'flex-1 sm:flex-none px-2.5 sm:px-4 lg:px-5 xl:px-5.5 2xl:px-6 py-2 sm:py-2.5 lg:py-3 2xl:py-3.5 rounded-lg sm:rounded-xl 2xl:rounded-2xl font-semibold text-xs sm:text-sm md:text-sm lg:text-base 2xl:text-lg text-slate-300 hover:text-white hover:bg-slate-800/80 transition-all flex items-center justify-center gap-1.5 sm:gap-2 2xl:gap-2.5 cursor-pointer whitespace-nowrap shrink-0';
                }
            }
        });
    }

    // Anonymous Toggle Logic
    function toggleAnonymousFields(isAnon) {
        const noticeBox = document.getElementById('anonymousNoticeBox');
        const identitySec = document.getElementById('studentIdentitySection');
        const inputStudentId = document.getElementById('inputStudentId');
        const inputStudentName = document.getElementById('inputStudentName');

        if (isAnon) {
            noticeBox.classList.remove('hidden');
            identitySec.classList.add('opacity-40', 'pointer-events-none');
            if (inputStudentId) inputStudentId.value = '';
            if (inputStudentName) inputStudentName.value = '';
        } else {
            noticeBox.classList.add('hidden');
            identitySec.classList.remove('opacity-40', 'pointer-events-none');
        }
    }

    // Category Context Field Updater
    function updateCategoryContext(category) {
        const groupCourse = document.getElementById('groupRelatedCourse');
        const groupInstructor = document.getElementById('groupRelatedInstructor');
        const groupCompany = document.getElementById('groupRelatedCompany');

        if (category === 'internship_coop') {
            if (groupCourse) groupCourse.classList.add('hidden');
            if (groupInstructor) groupInstructor.classList.remove('hidden');
            if (groupCompany) groupCompany.classList.remove('hidden');
        } else if (category === 'academic_grading' || category === 'curriculum_teaching') {
            if (groupCourse) groupCourse.classList.remove('hidden');
            if (groupInstructor) groupInstructor.classList.remove('hidden');
            if (groupCompany) groupCompany.classList.add('hidden');
        } else {
            if (groupCourse) groupCourse.classList.add('hidden');
            if (groupInstructor) groupInstructor.classList.add('hidden');
            if (groupCompany) groupCompany.classList.add('hidden');
        }
    }

    // Category Details Mapping & Mobile Dropdown Sync
    const categoryInfoMap = {
        'academic_grading': {
            badge: 'อุทธรณ์คะแนน',
            badgeClass: 'bg-orange-100 text-[#f15927] dark:bg-orange-900/60',
            officer: 'ผู้วินิจฉัย: ประธานหลักสูตร & รองคณบดีวิชาการ',
            desc: 'คะแนนไม่ตรง, ขอตรวจกระดาษคำตอบ, การตัดเกรดไม่เป็นธรรม'
        },
        'curriculum_teaching': {
            badge: 'การสอน',
            badgeClass: 'bg-blue-100 text-blue-700 dark:bg-blue-900/60',
            officer: 'ผู้วินิจฉัย: ประธานหลักสูตร & กรรมการวิชาการ',
            desc: 'เนื้อหาไม่ตรง มคอ., ภาระงานเกินเกณฑ์, การเข้าสอน, พฤติกรรมอาจารย์'
        },
        'internship_coop': {
            badge: 'ฝึกงาน',
            badgeClass: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-900/60',
            officer: 'ผู้วินิจฉัย: หัวหน้างานสหกิจฯ & อาจารย์นิเทศก์',
            desc: 'ปัญหาในสถานประกอบการ, การนิเทศก์, งานไม่ตรงสาย, ความไม่ปลอดภัย'
        },
        'facilities_it': {
            badge: 'โครงสร้างพื้นฐาน',
            badgeClass: 'bg-purple-100 text-purple-700 dark:bg-purple-900/60',
            officer: 'ผู้วินิจฉัย: ผู้ดูแลห้องแล็บ & สำนักงานคณบดี',
            desc: 'สเปกเครื่อง, ซอฟต์แวร์ติดสิทธิ์, Wi-Fi ช้า, แอร์ห้องเรียน, โปรเจกเตอร์ชำรุด'
        },
        'student_affairs': {
            badge: 'กิจการนักศึกษา',
            badgeClass: 'bg-rose-100 text-rose-700 dark:bg-rose-900/60',
            officer: 'ผู้วินิจฉัย: รองคณบดีฝ่ายพัฒนานักศึกษา',
            desc: 'การจัดสรรทุนการศึกษา, ชี้แจงชั่วโมงกิจกรรม, การรังแกหรือพฤติกรรมไม่เหมาะสม'
        },
        'general_feedback': {
            badge: 'ข้อเสนอแนะ',
            badgeClass: 'bg-amber-100 text-amber-700 dark:bg-amber-900/60',
            officer: 'ผู้รับเรื่อง: คณะกรรมการบริหารคณะ',
            desc: 'ไอเดียจัดกิจกรรม, การปรับปรุงบริการ, เสริมทักษะอาชีพยุคใหม่'
        }
    };

    function syncMobileCategory(val) {
        const radio = document.querySelector(`input[name="category"][value="${val}"]`);
        if (radio) radio.checked = true;
        updateCategoryContext(val);
        updateCategoryHint(val);
    }

    function updateCategoryHint(val) {
        const info = categoryInfoMap[val];
        if (!info) return;
        const badge = document.getElementById('mobileCategoryBadge');
        const officer = document.getElementById('mobileCategoryOfficer');
        const desc = document.getElementById('mobileCategoryDesc');
        if (badge) {
            badge.textContent = info.badge;
            badge.className = `text-[10px] font-bold px-2 py-0.5 rounded-md ${info.badgeClass}`;
        }
        if (officer) officer.textContent = info.officer;
        if (desc) desc.textContent = info.desc;

        const sel = document.getElementById('mobileCategorySelect');
        if (sel && sel.value !== val) {
            sel.value = val;
        }
    }

    // File Upload Preview
    function previewUploadFileName(input) {
        const preview = document.getElementById('fileUploadPreview');
        const nameSpan = document.getElementById('fileUploadName');
        if (input.files && input.files[0]) {
            nameSpan.textContent = input.files[0].name + ' (' + (input.files[0].size / 1024 / 1024).toFixed(2) + ' MB)';
            preview.classList.remove('hidden');
        } else {
            preview.classList.add('hidden');
        }
    }

    // PDPA Notice Modal Handlers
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

    // User Manual Modal Handlers
    function openGrievanceManualModal() {
        const modal = document.getElementById('modal-grievance-user-manual');
        if (modal) {
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
    }

    function closeGrievanceManualModal() {
        const modal = document.getElementById('modal-grievance-user-manual');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = '';
        }
    }

    function goToGrievanceTabFromManual(tabId) {
        closeGrievanceManualModal();
        switchGrievanceTab(tabId);
        const target = document.getElementById('tab-content-' + tabId);
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    let lastCreatedTicket = '';

    function refreshGrievanceCaptcha() {
        const img = document.getElementById('grievanceCaptchaImg');
        const input = document.getElementById('grievanceCaptchaInput');
        if (img) {
            img.src = 'admin/captcha.php?t=' + Date.now();
        }
        if (input) {
            input.value = '';
        }
    }

    // Handle Form Submission
    async function handleGrievanceSubmit(e) {
        e.preventDefault();

        // Enforce PDPA Consent Validation
        const pdpaConsent = document.getElementById('pdpaConsentCheckbox');
        if (pdpaConsent && !pdpaConsent.checked) {
            Swal.fire({
                icon: 'warning',
                title: 'โปรดยืนยันความยินยอม PDPA',
                text: 'กรุณาทำเครื่องหมายยอมรับข้อตกลงและนโยบายการคุ้มครองข้อมูลส่วนบุคคลก่อนส่งเรื่อง',
                confirmButtonColor: '#f15927'
            });
            pdpaConsent.focus();
            return;
        }

        // Enforce CAPTCHA Validation
        const captchaInput = document.getElementById('grievanceCaptchaInput');
        if (!captchaInput || !captchaInput.value.trim()) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณายืนยันความเป็นมนุษย์',
                text: 'กรุณากรอกผลลัพธ์การคำนวณตัวเลขในภาพ CAPTCHA ก่อนส่งเรื่อง',
                confirmButtonColor: '#f15927'
            });
            if (captchaInput) captchaInput.focus();
            return;
        }

        const btn = document.getElementById('btnSubmitGrievance');
        const form = document.getElementById('grievanceForm');
        const formData = new FormData(form);

        const isAnon = document.getElementById('toggleAnonymous').checked ? '1' : '0';
        formData.set('is_anonymous', isAnon);

        btn.disabled = true;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-lg"></i> กำลังบันทึกข้อมูล...';

        try {
            const res = await fetch('api/index.php?action=submitGrievance', {
                method: 'POST',
                body: formData
            });
            const result = await res.json();

            if (result.success) {
                lastCreatedTicket = result.ticket_code;
                document.getElementById('modalTicketCode').textContent = result.ticket_code;
                document.getElementById('submitSuccessModal').classList.remove('hidden');
                form.reset();
                refreshGrievanceCaptcha();
                document.getElementById('fileUploadPreview').classList.add('hidden');
                toggleAnonymousFields(false);
                document.getElementById('toggleAnonymous').checked = false;
            } else {
                refreshGrievanceCaptcha();
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่งเรื่องได้',
                    text: result.message || 'โปรดตรวจสอบข้อมูลอีกครั้ง',
                    confirmButtonColor: '#f15927'
                });
            }
        } catch (err) {
            refreshGrievanceCaptcha();
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                text: err.message,
                confirmButtonColor: '#f15927'
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-paper-plane-right text-lg"></i> <span>ส่งเรื่องร้องเรียน / ข้อเสนอแนะ</span>';
        }
    }

    function copyModalTicket() {
        if (!lastCreatedTicket) return;
        navigator.clipboard.writeText(lastCreatedTicket).then(() => {
            const btnText = document.getElementById('copyTicketBtnText');
            btnText.textContent = 'คัดลอกแล้ว!';
            setTimeout(() => { btnText.textContent = 'คัดลอก'; }, 2000);
        });
    }

    function closeSubmitModal() {
        document.getElementById('submitSuccessModal').classList.add('hidden');
    }

    function goToTrackingFromModal() {
        closeSubmitModal();
        switchGrievanceTab('track');
        document.getElementById('trackTicketInput').value = lastCreatedTicket;
        handleTrackTicket(new Event('submit'));
    }

    // Category Badge Helper
    function getCategoryBadge(cat) {
        const map = {
            'academic_grading': { label: 'เรื่องเกรด / ข้อสอบ', color: 'bg-orange-100 text-[#f15927] dark:bg-orange-950/60' },
            'curriculum_teaching': { label: 'หลักสูตร / การสอน', color: 'bg-blue-100 text-blue-700 dark:bg-blue-950/60' },
            'internship_coop': { label: 'ฝึกงาน / สหกิจฯ', color: 'bg-emerald-100 text-emerald-700 dark:bg-emerald-950/60' },
            'facilities_it': { label: 'ห้องแล็บ / IT', color: 'bg-purple-100 text-purple-700 dark:bg-purple-950/60' },
            'student_affairs': { label: 'กิจการนักศึกษา', color: 'bg-rose-100 text-rose-700 dark:bg-rose-950/60' },
            'general_feedback': { label: 'ข้อเสนอแนะทั่วไป', color: 'bg-amber-100 text-amber-700 dark:bg-amber-950/60' }
        };
        const c = map[cat] || { label: cat, color: 'bg-slate-100 text-slate-700' };
        return `<span class="px-2.5 py-1 rounded-lg text-xs font-bold ${c.color}">${c.label}</span>`;
    }

    // Status Timeline Helper
    function renderStatusTimeline(currentStatus) {
        const steps = [
            { key: 'submitted', label: 'ยื่นเรื่องแล้ว', desc: 'บันทึกเข้าระบบ' },
            { key: 'under_review', label: 'ส่งต่อตรวจสอบ', desc: 'คัดกรองส่งผู้รับผิดชอบ' },
            { key: 'investigating', label: 'ไต่สวนข้อเท็จจริง', desc: 'ตรวจสอบ/รวบรวมข้อมูล' },
            { key: 'resolved', label: 'ชี้แจง/แก้ไขแล้ว', desc: 'สรุปผลพิจารณาเป็นทางการ' },
            { key: 'closed', label: 'ยุติเรื่อง', desc: 'เสร็จสิ้นกระบวนการ' }
        ];

        const statusOrder = { 'submitted': 1, 'under_review': 2, 'investigating': 3, 'resolved': 4, 'closed': 5 };
        const currentOrder = statusOrder[currentStatus] || 1;

        let html = '<div class="py-2 my-4">';
        html += '<ol class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-5 gap-2.5 sm:gap-3">';

        steps.forEach((s, idx) => {
            const order = idx + 1;
            const isDone = order < currentOrder;
            const isCurrent = order === currentOrder;

            let circleClass = '';
            let iconContent = '';
            let badgeText = '';
            let badgeClass = '';
            let cardStyle = '';

            if (isDone || (isCurrent && s.key === 'closed')) {
                circleClass = 'bg-emerald-600 text-white';
                iconContent = '<i class="ph-bold ph-check text-sm"></i>';
                badgeText = 'เสร็จสิ้น';
                badgeClass = 'bg-emerald-50 text-emerald-700 dark:bg-emerald-950/60 dark:text-emerald-400 border border-emerald-200 dark:border-emerald-800';
                cardStyle = 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800/80';
            } else if (isCurrent) {
                circleClass = 'bg-[#f15927] text-white ring-4 ring-orange-100 dark:ring-orange-950/60';
                iconContent = '<i class="ph-bold ph-arrows-clockwise animate-spin text-sm"></i>';
                badgeText = 'กำลังดำเนินการ';
                badgeClass = 'bg-orange-50 text-[#f15927] dark:bg-orange-950/60 dark:text-orange-400 border border-orange-200 dark:border-orange-800 font-bold';
                cardStyle = 'border-[#f15927]/60 dark:border-[#f15927]/60 bg-orange-50/20 dark:bg-orange-950/20 shadow-xs';
            } else {
                circleClass = 'bg-slate-100 dark:bg-slate-800 text-slate-400 border border-slate-300 dark:border-slate-700';
                iconContent = `<span class="text-xs font-semibold font-mono">${order}</span>`;
                badgeText = 'รอดำเนินการ';
                badgeClass = 'bg-slate-100 text-slate-500 dark:bg-slate-800 dark:text-slate-400';
                cardStyle = 'border-slate-200/60 dark:border-slate-800 bg-slate-50/40 dark:bg-slate-800/40 opacity-70';
            }

            html += `
            <li class="p-3 sm:p-3.5 rounded-xl border ${cardStyle} flex flex-col justify-between transition-all min-h-[90px]">
                <div class="flex items-center justify-between gap-2 mb-2">
                    <span class="w-7 h-7 rounded-lg ${circleClass} flex items-center justify-center shrink-0">
                        ${iconContent}
                    </span>
                    <span class="text-[10px] px-1.5 py-0.5 rounded font-medium ${badgeClass}">
                        ${badgeText}
                    </span>
                </div>
                <div>
                    <div class="text-xs sm:text-sm font-bold text-slate-900 dark:text-white leading-tight">${s.label}</div>
                    <div class="text-[11px] text-slate-500 dark:text-slate-400 mt-1 leading-snug">${s.desc}</div>
                </div>
            </li>
        `;
        });

        html += '</ol></div>';
        return html;
    }

    // Handle Track Ticket Search
    async function handleTrackTicket(e) {
        if (e && e.preventDefault) e.preventDefault();
        const ticketCode = document.getElementById('trackTicketInput').value.trim();
        if (!ticketCode) return;

        const btn = document.getElementById('btnTrackTicket');
        const container = document.getElementById('trackResultContainer');
        btn.disabled = true;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i>';

        try {
            const res = await fetch(`api/index.php?action=trackGrievance&ticket_code=${encodeURIComponent(ticketCode)}`);
            const result = await res.json();

            if (result.success && result.data) {
                const d = result.data;
                container.classList.remove('hidden');

                const isResolved = (d.status === 'resolved' || d.status === 'closed');

                container.innerHTML = `
                <div class="p-3.5 sm:p-6 rounded-2xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-700 mt-6 space-y-5 sm:space-y-6">
                    
                    <!-- Header of Ticket -->
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-200 dark:border-slate-700">
                        <div class="min-w-0">
                            <div class="flex items-center gap-2 flex-wrap">
                                <span class="text-xs font-bold font-mono px-3 py-1 rounded-xl bg-slate-200 dark:bg-slate-700 text-slate-800 dark:text-slate-100">
                                    Ticket: ${d.ticket_code}
                                </span>
                                ${getCategoryBadge(d.category)}
                                ${d.is_anonymous == '1' ? '<span class="px-2 py-0.5 rounded text-[10px] font-bold bg-amber-100 text-amber-700 dark:bg-amber-950/60 inline-flex items-center gap-1"><i class="ph-fill ph-eye-slash"></i> ไม่เปิดเผยตัวตน (PDPA)</span>' : ''}
                            </div>
                            <h3 class="text-lg sm:text-xl font-black text-slate-800 dark:text-white mt-2 break-words">${escapeHTML(d.subject)}</h3>
                            <p class="text-xs text-slate-400 mt-1">ยื่นเรื่องเมื่อ: ${d.created_at}</p>
                        </div>
                        <div class="sm:text-right shrink-0">
                            <span class="text-xs text-slate-400">ผู้รับผิดชอบตามสายงาน:</span>
                            <div class="text-xs sm:text-sm font-bold text-slate-700 dark:text-slate-200 mt-0.5">
                                <i class="ph-bold ph-user-circle-gear text-[#f15927]"></i> ${escapeHTML(d.assigned_role || 'คณะกรรมการประจำคณะ')}
                            </div>
                        </div>
                    </div>

                    <!-- Stepper -->
                    ${renderStatusTimeline(d.status)}

                    <!-- Issue Description -->
                    <div class="p-4 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200/80 dark:border-slate-700 text-xs sm:text-sm leading-relaxed text-slate-700 dark:text-slate-200">
                        <strong class="block text-slate-900 dark:text-white mb-1.5 font-bold">รายละเอียดเรื่องที่ยื่น:</strong>
                        <div class="whitespace-pre-line font-light">${escapeHTML(d.description)}</div>
                        ${d.related_course ? `<div class="mt-2 text-xs text-slate-500"><strong>วิชาที่เกี่ยวข้อง:</strong> ${escapeHTML(d.related_course)}</div>` : ''}
                        ${d.related_instructor ? `<div class="text-xs text-slate-500"><strong>อาจารย์ผู้สอน:</strong> ${escapeHTML(d.related_instructor)}</div>` : ''}
                        ${d.related_company ? `<div class="text-xs text-slate-500"><strong>สถานที่ฝึกงาน:</strong> ${escapeHTML(d.related_company)}</div>` : ''}
                    </div>

                    <!-- Official Resolution Note -->
                    ${d.resolution_note ? `
                        <div class="p-5 rounded-2xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800/60 space-y-3">
                            <div class="flex items-center justify-between">
                                <span class="text-xs sm:text-sm font-bold text-emerald-800 dark:text-emerald-300 flex items-center gap-1.5">
                                    <i class="ph-fill ph-seal-check text-lg"></i>
                                    <span>คำชี้แจง / ผลการพิจารณาอย่างเป็นทางการ:</span>
                                </span>
                                <span class="text-[11px] text-emerald-600 dark:text-emerald-400 font-mono">${d.resolved_at || ''}</span>
                            </div>
                            <p class="text-xs sm:text-sm text-emerald-900 dark:text-emerald-200 leading-relaxed whitespace-pre-line font-light">
                                ${escapeHTML(d.resolution_note)}
                            </p>
                            ${d.resolved_by ? `<div class="text-[11px] text-emerald-700 dark:text-emerald-400 font-semibold pt-2 border-t border-emerald-200/60 dark:border-emerald-800/60">ลงชื่อชี้แจง: ${escapeHTML(d.resolved_by)}</div>` : ''}

                            ${(d.dispute_count > 0 && d.status === 'investigating') ? `
                                <div class="pt-3 border-t border-amber-200 dark:border-amber-800 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs sm:text-sm font-bold text-amber-900 dark:text-amber-200 flex items-center gap-1.5">
                                            <i class="ph-bold ph-warning-circle text-amber-600 text-base"></i>
                                            <span>ท่านได้ยื่นข้อโต้แย้ง / อุทธรณ์คำชี้แจงแล้ว</span>
                                        </span>
                                        <span class="text-[11px] text-amber-700 dark:text-amber-400 font-mono">${d.disputed_at ? d.disputed_at.substring(0, 16) : ''} น.</span>
                                    </div>
                                    <div class="p-3 bg-white/80 dark:bg-slate-800/80 rounded-xl border border-amber-200 dark:border-amber-700/60 text-xs sm:text-sm text-slate-700 dark:text-slate-200 leading-relaxed font-light whitespace-pre-line">
                                        <strong class="font-bold text-slate-900 dark:text-white">ข้อความโต้แย้งของท่าน:</strong><br>${escapeHTML(d.dispute_reason)}
                                    </div>
                                    ${d.dispute_attachment ? `
                                        <div class="text-xs">
                                            <a href="uploads/grievance/${encodeURIComponent(d.dispute_attachment)}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center gap-1 text-blue-600 dark:text-blue-400 hover:underline font-semibold">
                                                <i class="ph-bold ph-paperclip"></i> ดูเอกสารหลักฐานที่แนบไว้
                                            </a>
                                        </div>
                                    ` : ''}
                                    <p class="text-[11px] text-amber-800 dark:text-amber-300 flex items-center gap-1">
                                        <i class="ph-bold ph-info text-amber-600"></i> เจ้าหน้าที่/คณะกรรมการกำลังตรวจสอบข้อเท็จจริงเพิ่มเติมตามข้อโต้แย้งของท่าน
                                    </p>
                                </div>
                            ` : `
                                <!-- Acknowledgment Status / Action -->
                                <div class="pt-3 border-t border-emerald-200/80 dark:border-emerald-800/80 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        ${(d.is_acknowledged == '1' || d.status === 'closed') ? `
                                            <div class="flex items-center gap-2 text-emerald-800 dark:text-emerald-200 text-xs font-bold">
                                                <i class="ph-fill ph-check-circle text-base text-emerald-600 dark:text-emerald-400"></i>
                                                <span>ยืนยันการรับทราบข้อมูลและยุติเรื่องแล้ว</span>
                                                <span class="text-[11px] font-normal text-emerald-700 dark:text-emerald-400 font-mono">(${d.acknowledged_at ? d.acknowledged_at.substring(0, 16) : ''} น.)</span>
                                            </div>
                                        ` : `
                                            <div class="flex items-center gap-1.5 text-xs text-slate-600 dark:text-slate-300">
                                                <i class="ph-bold ph-info text-amber-500 text-sm"></i>
                                                <span>กรุณากดยืนยันรับทราบ หรือยื่นข้อโต้แย้งหากมีหลักฐานเพิ่มเติม</span>
                                            </div>
                                        `}
                                    </div>
                                    <div class="flex items-center gap-2 flex-wrap">
                                        ${(d.is_acknowledged == '1' || d.status === 'closed') ? `
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold shadow-xs">
                                                <i class="ph-bold ph-check text-xs"></i>
                                                <span>รับทราบและยุติเรื่องแล้ว</span>
                                            </span>
                                        ` : `
                                            ${(d.dispute_count == 0 || !d.dispute_count) ? `
                                                <button type="button" onclick="openDisputeModal('${d.ticket_code}')" id="btnDispute" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white hover:bg-rose-50 text-rose-600 hover:text-rose-700 border border-rose-300 hover:border-rose-400 text-xs font-bold shadow-2xs transition-all cursor-pointer">
                                                    <i class="ph-bold ph-warning text-sm"></i>
                                                    <span>ยื่นข้อโต้แย้งเพิ่มเติม</span>
                                                </button>
                                            ` : ''}
                                            <button type="button" onclick="confirmAcknowledge('${d.ticket_code}')" id="btnAcknowledge" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 active:bg-emerald-800 text-white text-xs font-bold shadow-xs transition-all cursor-pointer">
                                                <i class="ph-bold ph-check-circle text-base"></i>
                                                <span>ยืนยันการรับทราบข้อมูล</span>
                                            </button>
                                        `}
                                    </div>
                                </div>
                            `}
                        </div>
                    ` : `
                        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/20 border border-amber-200 dark:border-amber-800/40 text-xs sm:text-sm text-amber-800 dark:text-amber-300 flex items-center gap-2">
                            <i class="ph-bold ph-clock-countdown text-lg text-amber-600"></i>
                            <span>เรื่องนี้อยู่ระหว่างการประสานงานและตรวจสอบข้อเท็จจริงตามกรอบเวลามาตรฐาน (SLA 3-7 วันทำการ)</span>
                        </div>
                    `}

                    <!-- Rating Section if Resolved -->
                    ${isResolved ? `
                        <div class="p-5 rounded-2xl bg-white dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-center space-y-3">
                            <h4 class="text-sm font-bold text-slate-800 dark:text-white">ประเมินความพึงพอใจต่อการแก้ไขและชี้แจงเรื่องนี้</h4>
                            ${d.student_rating ? `
                                <div class="text-amber-500 text-xl font-bold flex items-center justify-center gap-1">
                                    ${'★'.repeat(d.student_rating)}${'☆'.repeat(5 - d.student_rating)}
                                    <span class="text-xs font-normal text-slate-500 ml-2">(${d.student_rating}/5 ดาว ขอบคุณสำหรับข้อเสนอแนะ)</span>
                                </div>
                            ` : `
                                <div class="flex items-center justify-center gap-2 sm:gap-3" id="starRatingBox">
                                    <button type="button" onclick="submitRating('${d.ticket_code}', 1)" class="w-10 h-10 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-2xl sm:text-3xl text-slate-300 hover:text-amber-400 transition-colors flex items-center justify-center cursor-pointer">★</button>
                                    <button type="button" onclick="submitRating('${d.ticket_code}', 2)" class="w-10 h-10 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-2xl sm:text-3xl text-slate-300 hover:text-amber-400 transition-colors flex items-center justify-center cursor-pointer">★</button>
                                    <button type="button" onclick="submitRating('${d.ticket_code}', 3)" class="w-10 h-10 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-2xl sm:text-3xl text-slate-300 hover:text-amber-400 transition-colors flex items-center justify-center cursor-pointer">★</button>
                                    <button type="button" onclick="submitRating('${d.ticket_code}', 4)" class="w-10 h-10 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-2xl sm:text-3xl text-slate-300 hover:text-amber-400 transition-colors flex items-center justify-center cursor-pointer">★</button>
                                    <button type="button" onclick="submitRating('${d.ticket_code}', 5)" class="w-10 h-10 rounded-xl hover:bg-slate-100 dark:hover:bg-slate-700 text-2xl sm:text-3xl text-slate-300 hover:text-amber-400 transition-colors flex items-center justify-center cursor-pointer">★</button>
                                </div>
                                <p class="text-[11px] text-slate-400">คลิกที่ดาวเพื่อส่งผลการประเมินให้คณะนำไปปรับปรุงบริการ</p>
                            `}
                        </div>
                    ` : ''}

                </div>
            `;
            } else {
                container.classList.remove('hidden');
                container.innerHTML = `
                <div class="p-6 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800 text-center text-xs sm:text-sm text-rose-700 dark:text-rose-300 mt-6">
                    <i class="ph-bold ph-warning-octagon text-2xl text-rose-500 mb-2"></i>
                    <p class="font-bold">ไม่พบข้อมูลสำหรับรหัส Ticket: ${escapeHTML(ticketCode)}</p>
                    <p class="text-[11px] text-rose-500 mt-1">กรุณาตรวจสอบตัวอักษรและหมายเลข หรือติดต่อเจ้าหน้าที่สำนักงานคณบดี</p>
                </div>
            `;
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: err.message,
                confirmButtonColor: '#f15927'
            });
        } finally {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-magnifying-glass text-lg"></i> <span>ตรวจสอบ Ticket</span>';
        }
    }

    // Acknowledge Official Resolution Action
    async function confirmAcknowledge(ticketCode) {
        const result = await Swal.fire({
            title: 'ยืนยันการรับทราบและยุติเรื่อง?',
            text: `คุณต้องการยืนยันว่าได้รับทราบคำชี้แจง และยุติเรื่อง (Closed) สำหรับ Ticket: ${ticketCode} เรียบร้อยแล้วใช่หรือไม่`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#059669',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="ph-bold ph-check-circle mr-1"></i> ยืนยันรับทราบและยุติเรื่อง',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true
        });

        if (!result.isConfirmed) return;

        const btn = document.getElementById('btnAcknowledge');
        if (btn) {
            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-sm"></i> <span>กำลังบันทึก...</span>';
        }

        try {
            const res = await fetch('api/index.php?action=acknowledgeGrievance', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_code: ticketCode })
            });
            const data = await res.json();

            if (data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'บันทึกการรับทราบเรียบร้อยแล้ว',
                    text: data.message || 'ระบบได้บันทึกการรับทราบและปรับสถานะเป็นยุติเรื่อง (Closed) เรียบร้อยแล้ว',
                    timer: 2000,
                    showConfirmButton: false
                });
                handleTrackTicket(new Event('submit'));
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: data.message || 'ไม่สามารถบันทึกข้อมูลได้',
                    confirmButtonColor: '#f15927'
                });
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="ph-bold ph-check-circle text-base"></i> <span>ยืนยันการรับทราบข้อมูล</span>';
                }
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาด',
                text: err.message,
                confirmButtonColor: '#f15927'
            });
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="ph-bold ph-check-circle text-base"></i> <span>ยืนยันการรับทราบข้อมูล</span>';
            }
        }
    }

    // Dispute / Appeal Action
    async function openDisputeModal(ticketCode) {
        const { value: formValues } = await Swal.fire({
            title: 'ยื่นข้อโต้แย้ง / อุทธรณ์คำชี้แจง',
            html: `
                <div class="text-left space-y-3 text-xs">
                    <p class="text-slate-600 leading-relaxed font-light">
                        หากท่านมีข้อเท็จจริงหรือหลักฐานเพิ่มเติมที่ไม่สอดคล้องกับคำชี้แจง สามารถระบุรายละเอียดเพื่อส่งให้คณะกรรมการ/เจ้าหน้าที่พิจารณาใหม่ได้ (จำกัดสิทธิ์ 1 ครั้ง)
                    </p>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">เหตุผลและข้อเท็จจริงที่ขอโต้แย้ง <span class="text-rose-500">*</span></label>
                        <textarea id="swalDisputeReason" rows="4" class="w-full p-2.5 rounded-xl border border-slate-300 text-xs focus:ring-2 focus:ring-[#f15927] focus:outline-none leading-relaxed" placeholder="ระบุเหตุผล ข้อเท็จจริง หรือสิ่งที่ต้องการให้ตรวจสอบใหม่..."></textarea>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">แนบไฟล์หลักฐานประกอบ (ถ้ามี: JPG, PNG, PDF ไม่เกิน 10MB)</label>
                        <input type="file" id="swalDisputeFile" accept=".jpg,.jpeg,.png,.pdf,.zip" class="w-full text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-orange-50 file:text-[#f15927] hover:file:bg-orange-100 cursor-pointer">
                    </div>
                </div>
            `,
            focusConfirm: false,
            showCancelButton: true,
            confirmButtonColor: '#f15927',
            cancelButtonColor: '#64748b',
            confirmButtonText: '<i class="ph-bold ph-paper-plane-tilt mr-1"></i> ส่งข้อโต้แย้ง',
            cancelButtonText: 'ยกเลิก',
            preConfirm: () => {
                const reasonEl = document.getElementById('swalDisputeReason');
                const reason = reasonEl ? reasonEl.value.trim() : '';
                const fileInput = document.getElementById('swalDisputeFile');
                const file = (fileInput && fileInput.files) ? fileInput.files[0] : null;

                if (reason.length < 10) {
                    Swal.showValidationMessage('กรุณาระบุเหตุผลในการโต้แย้งอย่างน้อย 10 ตัวอักษร');
                    return false;
                }
                if (file && file.size > 10 * 1024 * 1024) {
                    Swal.showValidationMessage('ไฟล์แนบต้องมีขนาดไม่เกิน 10MB');
                    return false;
                }
                return { reason, file };
            }
        });

        if (!formValues) return;

        Swal.fire({
            title: 'กำลังส่งข้อมูล...',
            allowOutsideClick: false,
            didOpen: () => { Swal.showLoading(); }
        });

        const formData = new FormData();
        formData.append('ticket_code', ticketCode);
        formData.append('dispute_reason', formValues.reason);
        if (formValues.file) {
            formData.append('dispute_file', formValues.file);
        }

        try {
            const res = await fetch('api/index.php?action=disputeGrievance', {
                method: 'POST',
                body: formData
            });
            const data = await res.json();

            if (data.success) {
                await Swal.fire({
                    icon: 'success',
                    title: 'ส่งข้อโต้แย้งสำเร็จ',
                    text: data.message,
                    confirmButtonColor: '#059669'
                });
                handleTrackTicket(new Event('submit'));
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'ไม่สามารถส่งข้อโต้แย้งได้',
                    text: data.message,
                    confirmButtonColor: '#f15927'
                });
            }
        } catch (err) {
            Swal.fire({
                icon: 'error',
                title: 'เชื่อมต่อล้มเหลว',
                text: err.message,
                confirmButtonColor: '#f15927'
            });
        }
    }

    // Rate Grievance Action
    async function submitRating(ticketCode, rating) {
        try {
            const res = await fetch('api/index.php?action=rateGrievance', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ticket_code: ticketCode, rating: rating })
            });
            const result = await res.json();
            if (result.success) {
                Swal.fire({
                    icon: 'success',
                    title: 'ขอบคุณสำหรับผลการประเมิน',
                    text: 'คณะจะนำเสียงสะท้อนของคุณไปพัฒนาการบริการต่อไป',
                    timer: 2000,
                    showConfirmButton: false
                });
                handleTrackTicket(new Event('submit'));
            }
        } catch (err) {
            console.error(err);
        }
    }

    // Global Modal & Key Event Listeners
    document.getElementById('modal-pdpa-privacy-notice')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-pdpa-privacy-notice') closePdpaNoticeModal();
    });
    document.getElementById('modal-grievance-user-manual')?.addEventListener('click', (e) => {
        if (e.target.id === 'modal-grievance-user-manual') closeGrievanceManualModal();
    });
    document.getElementById('submitSuccessModal')?.addEventListener('click', (e) => {
        if (e.target.id === 'submitSuccessModal') closeSubmitModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closePdpaNoticeModal();
            closeGrievanceManualModal();
            closeSubmitModal();
        }
    });

    // Interactive Grievance Flowchart Map + Embedded Authority Matrix Data
    const GRIEVANCE_FLOW_ROUTES = [
        {
            id: 'academic_grading',
            name: 'เรื่องเกรด / การวัดผล',
            icon: 'ph-scales',
            urgent: false,
            titleCls: 'text-orange-600 dark:text-orange-400',
            iconBoxCls: 'bg-orange-100 dark:bg-orange-950/80 border-orange-200 dark:border-orange-900/50 text-[#f15927]',
            userIconCls: 'text-red-600 dark:text-red-400',
            shieldIconCls: 'text-blue-500',
            owner: 'ประธานหลักสูตรวิชาการ',
            committee: 'รองคณบดีฝ่ายวิชาการ',
            sla: '3 - 7 วันทำการ',
            examples: 'คะแนนไม่ครบ, ขอเปิดดูกระดาษคำตอบ, ตัดเกรดคลาดเคลื่อน'
        },
        {
            id: 'curriculum_teaching',
            name: 'หลักสูตร & การสอน',
            icon: 'ph-chalkboard-teacher',
            urgent: false,
            titleCls: 'text-blue-600 dark:text-blue-400',
            iconBoxCls: 'bg-blue-100 dark:bg-blue-950/80 border-blue-200 dark:border-blue-900/50 text-blue-600',
            userIconCls: 'text-red-600 dark:text-red-400',
            shieldIconCls: 'text-blue-500',
            owner: 'ประธานหลักสูตร',
            committee: 'คณะกรรมการพัฒนาหลักสูตร',
            sla: '5 - 10 วันทำการ',
            examples: 'การเข้าสอน, การมอบหมายงาน, เนื้อหาไม่ตรง มคอ.'
        },
        {
            id: 'internship_coop',
            name: 'ฝึกงาน / สหกิจฯ',
            icon: 'ph-buildings',
            urgent: false,
            titleCls: 'text-emerald-600 dark:text-emerald-400',
            iconBoxCls: 'bg-emerald-100 dark:bg-emerald-950/80 border-emerald-200 dark:border-emerald-900/50 text-emerald-600',
            userIconCls: 'text-red-600 dark:text-red-400',
            shieldIconCls: 'text-emerald-500',
            owner: 'หัวหน้างานสหกิจศึกษา & อ.นิเทศก์',
            committee: 'คณะกรรมการสหกิจศึกษาคณะ',
            sla: '2 - 5 วันทำการ',
            examples: 'งานไม่ตรงสาย, ปัญหาในที่ทำงาน, ค่าตอบแทน, เบี้ยเลี้ยง'
        },
        {
            id: 'facilities_it',
            name: 'ห้องแล็บ & IT',
            icon: 'ph-desktop-tower',
            urgent: true,
            titleCls: 'text-purple-600 dark:text-purple-400',
            iconBoxCls: 'bg-purple-100 dark:bg-purple-950/80 border-purple-200 dark:border-purple-900/50 text-purple-600',
            userIconCls: 'text-red-600 dark:text-red-400',
            shieldIconCls: 'text-purple-500',
            owner: 'ผู้ดูแลห้องปฏิบัติการคอมพิวเตอร์',
            committee: 'หัวหน้าสำนักงานคณบดี',
            sla: '1 - 3 วันทำการ',
            examples: 'คอมพิวเตอร์ชำรุด, โปรแกรมใช้งานไม่ได้, Wi-Fi ดับ, แอร์เสีย'
        },
        {
            id: 'student_affairs',
            name: 'กิจการนักศึกษา',
            icon: 'ph-hand-heart',
            urgent: false,
            titleCls: 'text-rose-600 dark:text-rose-400',
            iconBoxCls: 'bg-rose-100 dark:bg-rose-950/80 border-rose-200 dark:border-rose-900/50 text-rose-600',
            userIconCls: 'text-red-600 dark:text-red-400',
            shieldIconCls: 'text-rose-500',
            owner: 'เจ้าหน้าที่งานพัฒนานักศึกษา',
            committee: 'รองคณบดีฝ่ายพัฒนานักศึกษา',
            sla: '3 - 7 วันทำการ',
            examples: 'ทุนการศึกษา, ชั่วโมงกิจกรรม, ความไม่เป็นธรรมในกิจกรรม'
        },
        {
            id: 'general_feedback',
            name: 'ข้อเสนอแนะทั่วไป',
            icon: 'ph-lightbulb',
            urgent: true,
            titleCls: 'text-amber-600 dark:text-amber-400',
            iconBoxCls: 'bg-amber-100 dark:bg-amber-950/80 border-amber-200 dark:border-amber-900/50 text-amber-600',
            userIconCls: 'text-red-600 dark:text-red-400',
            shieldIconCls: 'text-amber-500',
            owner: 'ทีมเลขานุการและประสานงานคณะ',
            committee: 'คณะกรรมการบริหารคณะ',
            sla: '1 - 3 วันทำการ',
            examples: 'บริการทั่วไป, สิ่งแวดล้อม, ข้อเสนอแนะพัฒนาคณะ'
        }
    ];
    let currentGrievanceFlowCat = 'academic_grading';

    function selectGrievanceFlowCategory(catId) {
        const route = GRIEVANCE_FLOW_ROUTES.find(r => r.id === catId) || GRIEVANCE_FLOW_ROUTES[0];
        currentGrievanceFlowCat = route.id;

        const matrixGrid = document.getElementById('gv-flow-matrix-grid');
        if (matrixGrid) {
            matrixGrid.innerHTML = GRIEVANCE_FLOW_ROUTES.map(r => {
                const isSelected = r.id === route.id;
                const innerBoxCls = isSelected
                    ? 'bg-slate-50 dark:bg-slate-950 border border-slate-200 dark:border-slate-800'
                    : 'bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800';
                const slaBadge = r.urgent
                    ? `<span class="gv-route-sla-pill gv-sla-urgent font-mono font-bold">
                           <i class="ph-fill ph-lightning shrink-0"></i><span>ด่วน ${r.sla}</span>
                       </span>`
                    : `<span class="gv-route-sla-pill font-mono font-bold bg-emerald-100 dark:bg-emerald-950/60 text-emerald-800 dark:text-emerald-300 border border-emerald-300/60 dark:border-emerald-800/60">
                           <i class="ph-fill ph-timer shrink-0"></i><span>${r.sla}</span>
                       </span>`;
                const selectedTag = isSelected
                    ? `<div class="flex items-center justify-end pt-1">
                           <span class="gv-critical-badge inline-flex items-center gap-1 px-2.5 py-0.5 rounded-md text-xs font-bold shrink-0">
                               <i class="ph-fill ph-check-circle"></i> กำลังเลือก
                           </span>
                       </div>`
                    : '';
                return `
                    <button type="button" data-route-id="${r.id}" data-selected="${isSelected}" onclick="selectGrievanceFlowCategory('${r.id}')"
                        class="gv-route-card text-left rounded-2xl p-3 sm:p-3.5 cursor-pointer flex flex-col justify-between gap-2.5">
                        <div class="space-y-2.5 min-w-0 w-full">
                            <div class="gv-route-card-head">
                                <div class="gv-route-card-title font-bold text-sm sm:text-[15px] ${r.titleCls}">
                                    <span class="w-7 h-7 sm:w-8 sm:h-8 rounded-lg border flex items-center justify-center shrink-0 ${r.iconBoxCls}">
                                        <i class="ph-fill ${r.icon} text-sm sm:text-base"></i>
                                    </span>
                                    <span class="min-w-0">${r.name}</span>
                                </div>
                                ${slaBadge}
                            </div>

                            <div class="text-xs text-slate-600 dark:text-slate-300 leading-relaxed p-2.5 rounded-xl break-words ${innerBoxCls}">
                                <span class="font-bold text-slate-500 dark:text-slate-400 block mb-0.5">ตัวอย่างประเด็น</span>
                                <span>${r.examples}</span>
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-2 border-t border-slate-200 dark:border-slate-700 text-xs min-w-0 w-full">
                            <div class="flex items-start gap-1.5 min-w-0">
                                <i class="ph-bold ph-user-circle ${r.userIconCls} shrink-0 text-sm mt-0.5"></i>
                                <div class="min-w-0 flex-1 break-words leading-relaxed">
                                    <span class="gv-highlight-red">ผู้รับผิดชอบ:</span>
                                    <span class="font-bold text-slate-900 dark:text-white ml-1">${r.owner}</span>
                                </div>
                            </div>
                            <div class="flex items-start gap-1.5 min-w-0">
                                <i class="ph-bold ph-shield-check ${r.shieldIconCls} shrink-0 text-sm mt-0.5"></i>
                                <div class="min-w-0 flex-1 break-words leading-relaxed">
                                    <span class="text-slate-500 dark:text-slate-400">กำกับดูแล:</span>
                                    <span class="font-semibold text-slate-700 dark:text-slate-300 ml-1">${r.committee}</span>
                                </div>
                            </div>
                            ${selectedTag}
                        </div>
                    </button>
                `;
            }).join('');
        }

        const setText = (id, val) => {
            const el = document.getElementById(id);
            if (el) el.textContent = val;
        };
        setText('gv-flow-svg-cat', route.name);
        setText('gv-flow-svg-committee', 'กำกับดูแล: ' + route.committee);
        setText('gv-flow-svg-sla', route.urgent ? ('ด่วน • SLA: ' + route.sla) : ('SLA: ' + route.sla));
        setText('gv-flow-mob-cat', route.name);
        setText('gv-flow-mob-committee', 'กำกับดูแล: ' + route.committee);
        setText('gv-flow-mob-sla', route.urgent ? ('ด่วน ' + route.sla) : route.sla);
        setText('gvFlowActiveRouteSummary', route.name + ' • ' + route.owner + ' → ' + route.committee);

        const slaBadgeEl = document.getElementById('gvFlowSlaBadge');
        if (slaBadgeEl) {
            slaBadgeEl.className = route.urgent
                ? 'gv-sla-urgent inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl text-xs font-bold w-fit shrink-0'
                : 'inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs font-bold w-fit shrink-0';
            const slaBadgeSpan = slaBadgeEl.querySelector('span');
            if (slaBadgeSpan) {
                slaBadgeSpan.textContent = (route.urgent ? 'ด่วน • กรอบเวลา SLA: ' : 'กรอบเวลา SLA: ') + route.sla;
            }
        }
    }

    function jumpToSubmitWithCategory() {
        switchGrievanceTab('submit');
        const radio = document.querySelector(`input[name="category"][value="${currentGrievanceFlowCat}"]`);
        if (radio) radio.checked = true;
        const mobSelect = document.getElementById('mobileCategorySelect');
        if (mobSelect) mobSelect.value = currentGrievanceFlowCat;
        if (typeof updateCategoryContext === 'function') updateCategoryContext(currentGrievanceFlowCat);
        if (typeof updateCategoryHint === 'function') updateCategoryHint(currentGrievanceFlowCat);
        const submitTab = document.getElementById('tab-content-submit');
        if (submitTab) submitTab.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    // Initialize Preset Ticket or Tab if present in URL
    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const ticketParam = urlParams.get('ticket');
        const tabParam = urlParams.get('tab');
        if (ticketParam) {
            switchGrievanceTab('track');
            document.getElementById('trackTicketInput').value = ticketParam;
            handleTrackTicket(new Event('submit'));
        } else if (tabParam === 'track') {
            switchGrievanceTab('track');
        } else if (tabParam === 'guide') {
            switchGrievanceTab('guide');
        }

        // Initialize category hint and flowchart map
        updateCategoryHint('academic_grading');
        selectGrievanceFlowCategory('academic_grading');
    });
</script>

<?php include 'includes/footer.php'; ?>
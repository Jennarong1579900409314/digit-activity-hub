<?php
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';

// Require student login (redirect back here after login)
if (!isset($_SESSION['portfolio_student_id'])) {
    header("Location: " . app_url("portfolio_login.php?redirect=request_activity.php"));
    exit;
}
$student_id = $_SESSION['portfolio_student_id'];
$stmt = $pdo->prepare("SELECT * FROM students WHERE student_id = ?");
$stmt->execute([$student_id]);
$current_student = $stmt->fetch(PDO::FETCH_ASSOC);
$student_major = $current_student['major'] ?? '';
$student_name = trim((string)($current_student['name'] ?? (($current_student['first_name'] ?? '') . ' ' . ($current_student['last_name'] ?? ''))));

$page_title = "ยื่นคำร้องขอเปิดกิจกรรม (ระดับคณะ) - DIGIT.CRRU";
include 'includes/header.php';
include 'includes/navbar.php';
?>

<!-- Scoped Custom CSS for 100% Bulletproof Responsiveness & Ultra-Clean White Theme -->
<style>
    .bento-page-wrap {
        padding: 18px 14px 48px 14px;
    }

    .bento-wrapper {
        width: 100%;
        max-width: 100%;
        margin-left: auto;
        margin-right: auto;
    }

    .bento-grid-container {
        display: flex;
        flex-direction: column;
        gap: 1.25rem;
        width: 100%;
    }

    .bento-gps-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
        width: 100%;
    }

    .bento-workflow-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.75rem;
        width: 100%;
    }

    @media (min-width: 480px) {
        .bento-gps-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    /* Tablet (640px - 1023px) */
    @media (min-width: 640px) {
        .bento-page-wrap {
            padding: 28px 24px 56px 24px;
        }
        .bento-grid-container {
            gap: 1.5rem;
        }
        .bento-workflow-grid {
            grid-template-columns: repeat(2, minmax(0, 1fr));
        }
    }

    /* Notebook (1024px - 1279px) */
    @media (min-width: 1024px) {
        .bento-page-wrap {
            padding: 32px 28px 64px 28px;
        }
        .bento-wrapper {
            max-width: 1180px;
        }
        .bento-grid-container {
            display: grid;
            grid-template-columns: 1.35fr 1fr;
            gap: 1.5rem;
            align-items: start;
        }
        .bento-workflow-grid {
            grid-template-columns: repeat(4, minmax(0, 1fr));
        }
    }

    /* Desktop (1280px - 1535px) */
    @media (min-width: 1280px) {
        .bento-page-wrap {
            padding: 36px 36px 68px 36px;
        }
        .bento-wrapper {
            max-width: 1400px;
        }
        .bento-grid-container {
            grid-template-columns: 1.4fr 1fr;
            gap: 1.75rem;
        }
    }

    /* Large Display & Ultrawide (>= 1536px) */
    @media (min-width: 1536px) {
        .bento-page-wrap {
            padding: 40px 44px 72px 44px;
        }
        .bento-wrapper {
            max-width: 1640px;
        }
        .bento-grid-container {
            grid-template-columns: 1.45fr 1fr;
            gap: 2rem;
        }
        .bento-workflow-grid {
            gap: 1rem;
        }
    }

    @media (max-width: 639px) {
        .bento-btn-submit {
            width: 100%;
        }
    }

    .bento-card-main {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 1.5rem;
        padding: 1.25rem;
        box-shadow: 0 10px 30px -10px rgba(0, 0, 0, 0.05), 0 4px 6px -2px rgba(0, 0, 0, 0.02);
        position: relative;
        overflow: hidden;
        width: 100%;
        transition: all 0.3s ease;
    }

    .bento-card-main:hover {
        box-shadow: 0 20px 35px -10px rgba(0, 0, 0, 0.08), 0 8px 10px -4px rgba(0, 0, 0, 0.03);
        border-color: #cbd5e1;
    }

    @media (min-width: 640px) {
        .bento-card-main {
            padding: 1.75rem;
            border-radius: 1.75rem;
        }
    }

    @media (min-width: 1280px) {
        .bento-card-main {
            padding: 2rem;
        }
    }

    /* Aspect Grid Responsiveness */
    .aspect-options-grid {
        display: grid;
        grid-template-columns: 1fr;
        gap: 0.625rem;
        width: 100%;
    }

    @media (min-width: 500px) {
        .aspect-options-grid {
            grid-template-columns: 1fr 1fr;
        }
    }

    /* 2-Column Responsive Row */
    .responsive-2col {
        display: grid;
        grid-template-columns: 1fr;
        gap: 1rem;
        width: 100%;
    }

    @media (min-width: 600px) {
        .responsive-2col {
            grid-template-columns: 1fr 1fr;
        }
    }

    /* Floating / Sticky bottom action bar */
    .bento-action-bar {
        background: rgba(255, 255, 255, 0.95);
        backdrop-filter: blur(20px);
        -webkit-backdrop-filter: blur(20px);
        border: 1px solid #e2e8f0;
        border-radius: 1.25rem;
        padding: 1rem 1.25rem;
        display: flex;
        flex-direction: column;
        gap: 1rem;
        box-shadow: 0 15px 35px -10px rgba(0, 0, 0, 0.08);
        width: 100%;
    }

    @media (min-width: 640px) {
        .bento-action-bar {
            flex-direction: row;
            align-items: center;
            justify-content: space-between;
            padding: 1.25rem 1.75rem;
            border-radius: 1.5rem;
        }
    }

    /* Input & Interactive Styles */
    .bento-input {
        width: 100%;
        background-color: #f8fafc;
        border: 1.5px solid #e2e8f0;
        color: #0f172a;
        border-radius: 0.85rem;
        padding: 0.75rem 1rem;
        font-size: 0.875rem;
        transition: all 0.2s ease-in-out;
        outline: none;
    }

    .bento-input.has-icon,
    .bento-input.pl-10 {
        padding-left: 2.75rem !important;
    }

    .bento-input-icon {
        position: absolute;
        top: 0;
        bottom: 0;
        left: 0;
        width: 2.75rem;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
        color: #94a3b8;
    }

    .bento-input-icon.icon-top {
        bottom: auto;
        height: 2.75rem;
    }

    .bento-input:focus {
        background-color: #ffffff;
        border-color: #f59e0b;
        box-shadow: 0 0 0 3.5px rgba(245, 158, 11, 0.15);
    }

    .bento-input::placeholder {
        color: #94a3b8;
    }

    .aspect-chip {
        background-color: #f8fafc;
        border: 1.5px solid #e2e8f0;
        color: #334155;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        cursor: pointer;
    }

    .aspect-chip:hover {
        background-color: #f1f5f9;
        border-color: #cbd5e1;
        color: #0f172a;
        transform: translateY(-1px);
    }

    /* Vibrant High-Contrast Solid Buttons (No Gradients) */
    .bento-btn-submit {
        background-color: #ea580c;
        color: #ffffff !important;
        font-weight: 500;
        border-radius: 0.85rem;
        padding: 0.85rem 2rem;
        box-shadow: 0 6px 18px rgba(234, 88, 12, 0.25);
        border: none;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.625rem;
        cursor: pointer;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        font-size: 0.95rem;
    }

    .bento-btn-submit:hover {
        background-color: #c2410c;
        box-shadow: 0 8px 22px rgba(234, 88, 12, 0.35);
        transform: translateY(-1px);
        color: #ffffff !important;
    }

    .bento-btn-submit:active {
        transform: translateY(0);
        box-shadow: 0 4px 10px rgba(234, 88, 12, 0.25);
    }

    .bento-btn-gps {
        background-color: #ea580c !important;
        color: #ffffff !important;
        font-weight: 500;
        border-radius: 0.65rem;
        padding: 0.45rem 0.9rem;
        box-shadow: 0 2px 8px rgba(234, 88, 12, 0.2);
        border: none;
        display: inline-flex;
        align-items: center;
        gap: 0.375rem;
        font-size: 0.75rem;
        cursor: pointer;
        transition: all 0.2s ease;
    }

    .bento-btn-gps:hover {
        background-color: #c2410c !important;
        transform: translateY(-1px);
        box-shadow: 0 4px 12px rgba(234, 88, 12, 0.3);
        color: #ffffff !important;
    }

    /* Dark Mode Overrides for Bento Request Activity UI */
    html.dark .bento-card-main {
        background: #111114;
        border-color: #27272a;
    }
    html.dark .bento-action-bar {
        background: rgba(17, 17, 20, 0.95);
        border-color: #27272a;
    }
    html.dark .bento-input {
        background-color: #18181b;
        border-color: #3f3f46;
        color: #f8fafc;
    }
    html.dark .bento-input:focus {
        background-color: #18181b;
        border-color: #f59e0b;
    }
    html.dark .aspect-chip:not(.is-selected) {
        background-color: #18181b;
        border-color: #3f3f46;
        color: #e2e8f0;
    }
    html.dark .aspect-chip.is-selected {
        background-color: rgba(245, 158, 11, 0.16);
        border-color: #f59e0b;
        color: #fbbf24;
    }
    html.dark .bento-card-main h2,
    html.dark .bento-card-main h4,
    html.dark .bento-wrapper h1,
    html.dark .bento-action-bar .text-slate-800 {
        color: #f8fafc;
    }
    html.dark .bento-card-main label,
    html.dark .bento-card-main .text-slate-700 {
        color: #cbd5e1;
    }
    html.dark .bento-card-main .text-slate-500,
    html.dark .bento-wrapper .text-slate-500,
    html.dark .bento-action-bar .text-slate-500 {
        color: #94a3b8;
    }
    html.dark .bento-card-main .bg-slate-50 {
        background-color: #18181b;
        border-color: #27272a;
    }
    html.dark .bento-card-main .border-slate-100 {
        border-color: #27272a;
    }
    .aspect-chip.is-selected {
        background-color: #fef3c7;
        border-color: #f59e0b;
        color: #92400e;
        box-shadow: 0 0 0 2px rgba(245, 158, 11, 0.2);
    }
</style>

<div
    class="bento-page-wrap min-h-screen bg-slate-50 dark:bg-slate-950 relative overflow-hidden text-slate-800 dark:text-slate-100 font-['Prompt',sans-serif]">
    <!-- Ambient Background Accent Glows -->
    <div
        class="absolute top-0 left-1/4 w-80 sm:w-96 h-80 sm:h-96 bg-amber-400/10 rounded-full blur-3xl pointer-events-none -z-0">
    </div>
    <div
        class="absolute bottom-10 right-10 w-80 sm:w-[32rem] h-80 sm:h-[32rem] bg-orange-400/10 rounded-full blur-3xl pointer-events-none -z-0">
    </div>
    <div
        class="absolute top-1/2 left-0 w-64 sm:w-80 h-64 sm:h-80 bg-blue-400/10 rounded-full blur-3xl pointer-events-none -z-0">
    </div>

    <div class="bento-wrapper relative z-10">

        <!-- Header & Navigation Bar -->
        <div class="mb-6 sm:mb-8 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <div class="flex items-center gap-2 text-xs font-light text-amber-700 mb-2 uppercase tracking-wider">
                    <span
                        class="px-2.5 py-0.5 rounded-full bg-amber-100/80 border border-amber-300/60 flex items-center gap-1.5 shadow-sm">
                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span> Student Activity
                        Portal
                    </span>
                    <span class="text-slate-300">•</span>
                    <span class="text-slate-500 text-[11px] sm:text-xs font-light">ระดับคณะเทคโนโลยีดิจิทัล</span>
                </div>
                <h1
                    class="text-xl sm:text-2xl lg:text-3xl font-light text-slate-900 tracking-tight flex items-center gap-3">
                    <div
                        class="w-10 h-10 sm:w-12 sm:h-12 bg-amber-600 rounded-2xl flex items-center justify-center text-white shadow-md shadow-orange-500/20 shrink-0">
                        <i class="ph-bold ph-sparkle text-xl sm:text-2xl"></i>
                    </div>
                    <span>ยื่นคำร้องขอเปิดกิจกรรม</span>
                </h1>
                <?php if ($student_name): ?>
                    <p class="text-slate-500 text-xs sm:text-sm mt-1.5 flex items-center gap-1.5">
                        <i class="ph-bold ph-user-circle text-amber-600 text-base"></i> ผู้เสนอ: <span
                            class="text-slate-800 font-light"><?= htmlspecialchars($student_name) ?></span> <span
                            class="text-slate-400 font-mono">(<?= htmlspecialchars($student_id) ?>)</span>
                    </p>
                <?php endif; ?>
            </div>

            <div class="self-start sm:self-auto">
                <a href="<?= app_url('portfolio.php') ?>"
                    class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 bg-white hover:bg-slate-50 text-slate-700 hover:text-slate-950 border border-slate-200 rounded-xl text-xs sm:text-sm font-light shadow-sm transition-all duration-200 hover:shadow hover:scale-105 active:scale-95">
                    <i class="ph-bold ph-arrow-left text-base text-amber-600"></i> กลับสู่ e-Portfolio
                </a>
            </div>
        </div>

        <!-- Bento Grid Form Layout -->
        <form id="addProjectForm" class="space-y-6">

            <div class="bento-grid-container">

                <!-- BENTO TILE 1: Left Column (General Info, Objective & Category) -->
                <div class="bento-card-main flex flex-col justify-between group">
                    <div
                        class="absolute -right-16 -top-16 w-32 h-32 bg-amber-500/5 rounded-full blur-2xl group-hover:bg-amber-500/10 transition-all duration-500 pointer-events-none">
                    </div>

                    <div>
                        <!-- Section Header -->
                        <div class="flex items-center gap-3 pb-4 border-b border-slate-100 mb-5 sm:mb-6">
                            <div
                                class="w-9 h-9 rounded-xl bg-amber-50 border border-amber-200 flex items-center justify-center text-amber-600 shrink-0 shadow-sm">
                                <i class="ph-bold ph-clipboard-text text-xl"></i>
                            </div>
                            <div>
                                <h2 class="text-base sm:text-lg font-light text-slate-900 leading-tight">1.
                                    รายละเอียดข้อมูลกิจกรรม</h2>
                                <p class="text-[11px] sm:text-xs text-slate-500 mt-0.5">กรอกข้อมูลเบื้องต้น วัตถุประสงค์
                                    และเลือกด้านที่เกี่ยวข้อง</p>
                            </div>
                        </div>

                        <div class="space-y-4 sm:space-y-5">
                            <!-- 1.1 ชื่อกิจกรรม -->
                            <div>
                                <label
                                    class="block text-xs sm:text-sm font-light text-slate-700 mb-1.5 flex items-center gap-1.5">
                                    <span>ชื่อกิจกรรม</span> <span class="text-amber-600 font-light">*</span>
                                </label>
                                <div class="relative">
                                    <div class="bento-input-icon">
                                        <i class="ph-bold ph-text-t text-lg text-slate-400"></i>
                                    </div>
                                    <input type="text" name="activity_name" required
                                        placeholder="ระบุชื่อกิจกรรมอย่างเป็นทางการ..."
                                        class="bento-input has-icon font-light">
                                </div>
                            </div>

                            <!-- 1.2 วัตถุประสงค์การจัดกิจกรรม -->
                            <div>
                                <label
                                    class="block text-xs sm:text-sm font-light text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span class="flex items-center gap-1.5">
                                        <span>วัตถุประสงค์การจัดกิจกรรม</span> <span
                                            class="text-amber-600 font-light">*</span>
                                    </span>
                                    <span
                                        class="text-[11px] text-slate-400 font-normal">ระบุเป้าหมายหรือประโยชน์ที่ได้รับ</span>
                                </label>
                                <div class="relative">
                                    <div class="bento-input-icon icon-top">
                                        <i class="ph-bold ph-target text-lg text-slate-400"></i>
                                    </div>
                                    <textarea name="objective" rows="3" required
                                        placeholder="ระบุวัตถุประสงค์ของกิจกรรม เช่น&#10;1. เพื่อส่งเสริมและพัฒนาทักษะความรู้ในวิชาชีพ&#10;2. เพื่อเสริมสร้างการทำงานร่วมกันเป็นทีม"
                                        class="bento-input has-icon resize-y min-h-[85px] leading-relaxed font-normal"></textarea>
                                </div>
                            </div>

                            <!-- 1.3 ด้านที่เกี่ยวข้อง (Visual Selector Pills + Hidden Input) -->
                            <div>
                                <label
                                    class="block text-xs sm:text-sm font-light text-slate-700 mb-1.5 flex items-center justify-between">
                                    <span class="flex items-center gap-1.5">
                                        <span>กิจกรรมนี้เกี่ยวข้องในด้านใด ?</span> <span
                                            class="text-amber-600 font-light">*</span>
                                    </span>
                                    <span class="text-[11px] text-slate-400 font-normal">คลิกเลือก 1 ด้าน</span>
                                </label>

                                <div class="aspect-options-grid mb-2">
                                    <?php
                                    $aspects = [
                                        ["val" => "ด้านวิชาการและทักษะวิชาชีพ", "icon" => "ph-student", "bg" => "bg-amber-100", "text" => "text-amber-700"],
                                        ["val" => "ด้านบำเพ็ญประโยชน์และรักษาสิ่งแวดล้อม", "icon" => "ph-plant", "bg" => "bg-emerald-100", "text" => "text-emerald-700"],
                                        ["val" => "ด้านพัฒนาคุณธรรมจริยธรรม", "icon" => "ph-heart", "bg" => "bg-blue-100", "text" => "text-blue-700"],
                                        ["val" => "ด้านกีฬาและนันทนาการ", "icon" => "ph-football", "bg" => "bg-rose-100", "text" => "text-rose-700"],
                                    ];
                                    foreach ($aspects as $asp):
                                        ?>
                                        <button type="button" onclick="selectAspect('<?= $asp['val'] ?>')"
                                            class="aspect-chip flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-left text-xs font-light"
                                            data-value="<?= $asp['val'] ?>">
                                            <div
                                                class="w-7 h-7 rounded-lg <?= $asp['bg'] ?> flex items-center justify-center <?= $asp['text'] ?> shrink-0 shadow-xs">
                                                <i class="ph-bold <?= $asp['icon'] ?> text-base"></i>
                                            </div>
                                            <span class="leading-snug break-words"><?= $asp['val'] ?></span>
                                        </button>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Aspect 5 full-width pill -->
                                <button type="button" onclick="selectAspect('ด้านศิลปวัฒนธรรม')"
                                    class="aspect-chip w-full flex items-center gap-2.5 px-3 py-2.5 rounded-xl text-left text-xs font-light"
                                    data-value="ด้านศิลปวัฒนธรรม">
                                    <div
                                        class="w-7 h-7 rounded-lg bg-purple-100 flex items-center justify-center text-purple-700 shrink-0 shadow-xs">
                                        <i class="ph-bold ph-palette text-base"></i>
                                    </div>
                                    <span>ด้านศิลปวัฒนธรรม</span>
                                </button>

                                <input type="hidden" name="activity_aspect" id="selected_aspect" required value="">
                            </div>

                            <!-- 1.4 สาขาวิชา & สถานที่จัดกิจกรรม -->
                            <div class="responsive-2col">
                                <div>
                                    <label
                                        class="block text-xs sm:text-sm font-light text-slate-700 mb-1.5 flex items-center gap-1.5">
                                        <span>สาขาวิชา</span> <span class="text-amber-600 font-light">*</span>
                                    </label>
                                    <div class="relative">
                                        <div class="bento-input-icon">
                                            <i class="ph-bold ph-graduation-cap text-lg text-slate-400"></i>
                                        </div>
                                        <select name="major" required
                                            class="bento-input has-icon pr-8 appearance-none cursor-pointer font-light">
                                            <option value="" disabled <?= empty($student_major) ? 'selected' : '' ?>>--
                                                เลือกสาขาวิชา --</option>
                                            <?php
                                            $majors = [
                                                "วิศวกรรมคอมพิวเตอร์",
                                                "วิทยาการคอมพิวเตอร์",
                                                "เทคโนโลยีสารสนเทศ",
                                                "เทคโนโลยีสื่อดิจิทัล",
                                                "สื่อศิลปะและการออกแบบ",
                                                "เทคโนโลยีดิจิทัลเพื่อธุรกิจ",
                                                "เทคโนโลยีปัญญาประดิษฐ์"
                                            ];
                                            foreach ($majors as $m):
                                                ?>
                                                <option value="<?= htmlspecialchars($m) ?>"
                                                    <?= (trim($student_major) === trim($m)) ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($m) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div
                                            class="absolute inset-y-0 right-0 flex items-center px-3 pointer-events-none text-slate-400">
                                            <i class="ph-bold ph-caret-down text-sm"></i>
                                        </div>
                                    </div>
                                </div>

                                <div>
                                    <label
                                        class="block text-xs sm:text-sm font-light text-slate-700 mb-1.5 flex items-center gap-1.5">
                                        <span>สถานที่จัดกิจกรรม</span> <span class="text-amber-600 font-light">*</span>
                                    </label>
                                    <div class="relative">
                                        <div class="bento-input-icon">
                                            <i class="ph-bold ph-buildings text-lg text-slate-400"></i>
                                        </div>
                                        <input type="text" name="location" required
                                            placeholder="เช่น ห้อง 214, หอประชุม..."
                                            class="bento-input has-icon font-light">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- BENTO RIGHT COLUMN (Tiles 2 & 3) -->
                <div class="flex flex-col gap-5 sm:gap-6 w-full">

                    <!-- BENTO TILE 2: GPS Location Card -->
                    <div class="bento-card-main group">
                        <div
                            class="absolute -right-10 -top-10 w-28 h-28 bg-orange-500/5 rounded-full blur-xl group-hover:bg-orange-500/10 transition-all duration-500 pointer-events-none">
                        </div>

                        <div
                            class="flex items-center justify-between pb-3 sm:pb-4 border-b border-slate-100 mb-3 sm:mb-4">
                            <div class="flex items-center gap-2">
                                <div
                                    class="w-8 h-8 rounded-xl bg-orange-100 border border-orange-200 flex items-center justify-center text-orange-600 shrink-0 shadow-sm">
                                    <i class="ph-fill ph-map-pin text-base sm:text-lg"></i>
                                </div>
                                <h2 class="text-sm sm:text-base font-light text-slate-900">2. พิกัดสถานที่ (GPS)</h2>
                            </div>
                            <button type="button" onclick="getGPSLocation()" id="btnGetGPS"
                                class="bento-btn-gps shrink-0">
                                <i class="ph-bold ph-crosshair text-sm"></i> <span>ดึงพิกัด</span>
                            </button>
                        </div>

                        <div class="bento-gps-grid">
                            <div>
                                <input type="text" name="latitude" id="gps-lat" placeholder="ละติจูด (Latitude)"
                                    class="bento-input text-xs font-mono">
                            </div>
                            <div>
                                <input type="text" name="longitude" id="gps-lng" placeholder="ลองจิจูด (Longitude)"
                                    class="bento-input text-xs font-mono">
                            </div>
                        </div>
                        <div id="gps-status-badge" class="mt-2 hidden">
                            <span
                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 text-[11px] font-light">
                                <i class="ph-bold ph-check-circle"></i> <span id="gps-status-text"></span>
                            </span>
                        </div>
                    </div>

                    <!-- BENTO TILE 3: Dates & Evaluation Window Card -->
                    <div class="bento-card-main group">
                        <div
                            class="absolute -right-10 -bottom-10 w-28 h-28 bg-blue-500/5 rounded-full blur-xl group-hover:bg-blue-500/10 transition-all duration-500 pointer-events-none">
                        </div>

                        <div class="flex items-center gap-2 pb-3 sm:pb-4 border-b border-slate-100 mb-3 sm:mb-4">
                            <div
                                class="w-8 h-8 rounded-xl bg-blue-100 border border-blue-200 flex items-center justify-center text-blue-600 shrink-0 shadow-sm">
                                <i class="ph-bold ph-calendar-blank text-base sm:text-lg"></i>
                            </div>
                            <h2 class="text-sm sm:text-base font-light text-slate-900">3. กำหนดการ & เวลาประเมิน</h2>
                        </div>

                        <!-- วันที่จัดกิจกรรม -->
                        <div class="space-y-3.5">
                            <div class="responsive-2col">
                                <div>
                                    <label class="block text-xs font-light text-slate-700 mb-1 flex items-center gap-1">
                                        <span>วันที่เริ่ม</span> <span class="text-amber-600 font-light">*</span>
                                    </label>
                                    <input type="date" name="start_date" value="<?= date('Y-m-d') ?>" required
                                        class="bento-input text-xs py-2 font-light">
                                </div>
                                <div>
                                    <label class="block text-xs font-light text-slate-700 mb-1 flex items-center gap-1">
                                        <span>วันที่สิ้นสุด</span> <span class="text-amber-600 font-light">*</span>
                                    </label>
                                    <input type="date" name="end_date" required
                                        class="bento-input text-xs py-2 font-light">
                                </div>
                            </div>

                            <!-- เวลาเปิด/ปิดรับแบบประเมิน -->
                            <div class="pt-3 border-t border-slate-100">
                                <label class="block text-xs font-light text-slate-700 mb-0.5 flex items-center gap-1.5">
                                    <i class="ph-fill ph-clock text-amber-600"></i> ช่วงเวลาเปิดรับประเมิน
                                </label>
                                <p class="text-[10px] sm:text-[11px] text-slate-400 mb-2">
                                    เว้นว่างไว้หากไม่ต้องการจำกัดเวลา</p>

                                <div class="responsive-2col">
                                    <div>
                                        <label
                                            class="block text-[10px] font-light text-slate-500 mb-1">เวลาเปิดรับ</label>
                                        <input type="datetime-local" name="open_time"
                                            class="bento-input text-xs py-1.5 font-light">
                                    </div>
                                    <div>
                                        <label
                                            class="block text-[10px] font-light text-slate-500 mb-1">เวลาปิดรับ</label>
                                        <input type="datetime-local" name="close_time"
                                            class="bento-input text-xs py-1.5 font-light">
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                </div>

            </div>

            <!-- BENTO TILE 4: Automated e-Approval Pipeline & Workflow (มุขชุดใหญ่) -->
            <div class="bento-card-main overflow-hidden relative">
                <div class="absolute -right-20 -top-20 w-48 h-48 bg-amber-500/5 rounded-full blur-3xl pointer-events-none"></div>

                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-4 border-b border-slate-100 mb-5">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-amber-600 flex items-center justify-center text-white shrink-0 shadow-md shadow-orange-500/20">
                            <i class="ph-bold ph-git-merge text-lg"></i>
                        </div>
                        <div>
                            <h2 class="text-sm sm:text-base font-light text-slate-900 flex items-center gap-2">
                                <span>เส้นทางการพิจารณาและอนุมัติคำร้อง</span>
                                <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold uppercase tracking-wide border border-amber-200">Smart e-Workflow</span>
                            </h2>
                            <p class="text-[11px] sm:text-xs text-slate-500">ระบบประมวลผลและส่งต่อข้อมูลแบบอัตโนมัติ 4 ขั้นตอน</p>
                        </div>
                    </div>

                    <button type="button" onclick="showWorkflowModal()" class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-light transition shadow-xs">
                        <i class="ph-bold ph-info text-amber-600"></i> ดูรายละเอียดระบบ
                    </button>
                </div>

                <!-- 4-Step Interactive Pipeline -->
                <div class="bento-workflow-grid relative">
                    
                    <!-- Step 1 -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 relative group/step hover:border-amber-400 hover:bg-amber-50/40 transition-all duration-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="w-6 h-6 rounded-full bg-amber-500 text-white font-light text-xs flex items-center justify-center shadow-xs">1</span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-light text-amber-700 bg-amber-100 px-2 py-0.5 rounded-md">
                                <i class="ph-bold ph-paper-plane-tilt"></i> ยื่นคำร้อง
                            </span>
                        </div>
                        <h4 class="text-xs font-light text-slate-900 mb-0.5">บันทึกข้อมูลเข้าสู่ระบบ</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">กรอกรายละเอียด พิกัด GPS และวัตถุประสงค์ครบถ้วน</p>
                    </div>

                    <!-- Step 2 -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 relative group/step hover:border-orange-400 hover:bg-orange-50/40 transition-all duration-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="w-6 h-6 rounded-full bg-orange-500 text-white font-light text-xs flex items-center justify-center shadow-xs">2</span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-light text-orange-700 bg-orange-100 px-2 py-0.5 rounded-md">
                                <i class="ph-bold ph-cpu"></i> ตรวจสอบ
                            </span>
                        </div>
                        <h4 class="text-xs font-light text-slate-900 mb-0.5">Auto-Validation</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">ระบบตรวจสอบความถูกต้องและจัดหมวดหมู่ด้านกิจกรรม</p>
                    </div>

                    <!-- Step 3 -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 relative group/step hover:border-blue-400 hover:bg-blue-50/40 transition-all duration-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="w-6 h-6 rounded-full bg-blue-500 text-white font-light text-xs flex items-center justify-center shadow-xs">3</span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-light text-blue-700 bg-blue-100 px-2 py-0.5 rounded-md">
                                <i class="ph-bold ph-seal-check"></i> คณะพิจารณา
                            </span>
                        </div>
                        <h4 class="text-xs font-light text-slate-900 mb-0.5">กรรมการคณะอนุมัติ</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">งานกิจการนักศึกษาและอาจารย์ที่ปรึกษาพิจารณาคำร้อง</p>
                    </div>

                    <!-- Step 4 -->
                    <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 relative group/step hover:border-emerald-400 hover:bg-emerald-50/40 transition-all duration-200">
                        <div class="flex items-center justify-between mb-2">
                            <span class="w-6 h-6 rounded-full bg-emerald-500 text-white font-light text-xs flex items-center justify-center shadow-xs">4</span>
                            <span class="inline-flex items-center gap-1 text-[10px] font-light text-emerald-700 bg-emerald-100 px-2 py-0.5 rounded-md">
                                <i class="ph-bold ph-broadcast"></i> เปิดใช้งาน
                            </span>
                        </div>
                        <h4 class="text-xs font-light text-slate-900 mb-0.5">Live & QR Code</h4>
                        <p class="text-[11px] text-slate-500 leading-relaxed">สร้าง QR เช็กชื่อ และพร้อมให้นักศึกษาทำแบบประเมิน</p>
                    </div>

                </div>

                <!-- Footer Guarantee Badges -->
                <div class="mt-4 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2 text-[11px] text-slate-500">
                    <div class="flex items-center gap-4 flex-wrap">
                        <span class="flex items-center gap-1 text-emerald-700 font-light">
                            <i class="ph-fill ph-shield-check text-emerald-600"></i> เข้ารหัสปลอดภัย SSL 256-bit
                        </span>
                        <span class="flex items-center gap-1 text-blue-700 font-light">
                            <i class="ph-fill ph-bell-ringing text-blue-600"></i> แจ้งเตือนผลผ่านระบบ
                        </span>
                        <span class="flex items-center gap-1 text-amber-700 font-light">
                            <i class="ph-fill ph-certificate text-amber-600"></i> สะสมชั่วโมงกิจกรรม e-Portfolio
                        </span>
                    </div>
                    <span class="text-slate-400">ระบบบริการคำร้องกิจกรรมนักศึกษา v2.5</span>
                </div>
            </div>

            <!-- Bottom Floating Action Bar -->
            <div class="bento-action-bar">
                <div class="flex items-center gap-3 text-xs text-slate-600">
                    <div class="w-9 h-9 rounded-xl bg-amber-100 border border-amber-200 flex items-center justify-center text-amber-700 shrink-0 shadow-xs">
                        <i class="ph-bold ph-info text-lg text-amber-600"></i>
                    </div>
                    <div>
                        <p class="font-light text-slate-800">เมื่อส่งคำร้องแล้ว ข้อมูลจะเข้าสู่ระบบการพิจารณาอนุมัติของคณะโดยอัตโนมัติ</p>
                        <p class="text-[11px] text-slate-500 hidden sm:block">คุณจะได้รับรหัสติดตามคำร้องทันที และสามารถตรวจสอบสถานะได้ที่หน้า e-Portfolio</p>
                    </div>
                </div>
                <button type="submit" class="bento-btn-submit w-full sm:w-auto shrink-0">
                    <i class="ph-bold ph-paper-plane-tilt"></i> ส่งคำร้องขอเปิดกิจกรรม
                </button>
            </div>

        </form>

    </div>
</div>

<!-- External Libraries: SweetAlert2 & Canvas Confetti -->
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
<script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.3/dist/confetti.browser.min.js" integrity="sha384-sPwMflxqfAN+Q5mvlkLmHiX3PORGbZSXHiSGPTXT9VHCD/AB+b+r+vJWsqprv+7k" crossorigin="anonymous"></script>

<script>
    // 🎵 Web Audio API - Success Chime Fanfare
    function playSuccessFanfare() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const notes = [523.25, 659.25, 783.99, 1046.50]; // C5, E5, G5, C6
            notes.forEach((freq, idx) => {
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'triangle';
                osc.frequency.value = freq;
                
                const startTime = ctx.currentTime + (idx * 0.1);
                gain.gain.setValueAtTime(0.01, startTime);
                gain.gain.exponentialRampToValueAtTime(0.25, startTime + 0.05);
                gain.gain.exponentialRampToValueAtTime(0.001, startTime + 0.6);

                osc.connect(gain);
                gain.connect(ctx.destination);

                osc.start(startTime);
                osc.stop(startTime + 0.6);
            });
        } catch (e) {
            // AudioContext not allowed or unsupported; safe to ignore
        }
    }

    // 🎉 Dual Cannon Confetti Celebration Effect
    function triggerCelebrationConfetti() {
        if (typeof confetti === 'function') {
            const count = 200;
            const defaults = { origin: { y: 0.7 } };

            function fire(particleRatio, opts) {
                confetti({
                    ...defaults,
                    ...opts,
                    particleCount: Math.floor(count * particleRatio)
                });
            }

            fire(0.25, { spread: 26, startVelocity: 55 });
            fire(0.2, { spread: 60 });
            fire(0.35, { spread: 100, decay: 0.91, scalar: 0.8 });
            fire(0.1, { spread: 120, startVelocity: 25, decay: 0.92, scalar: 1.2 });
            fire(0.1, { spread: 120, startVelocity: 45 });
        }
    }

    // Show Detailed Workflow Modal
    function showWorkflowModal() {
        Swal.fire({
            title: '<div class="flex items-center justify-center gap-2 text-slate-900 text-lg font-light"><i class="ph-bold ph-git-merge text-amber-500 text-2xl"></i> ขั้นตอนการพิจารณาคำร้อง</div>',
            html: `
                <div class="text-left space-y-3 pt-2 text-xs sm:text-sm font-['Prompt',sans-serif]">
                    <div class="p-3 bg-amber-50 rounded-xl border border-amber-200">
                        <div class="font-light text-amber-900 flex items-center gap-1.5 mb-1">
                            <span class="w-5 h-5 rounded-full bg-amber-500 text-white text-[11px] flex items-center justify-center font-light">1</span>
                            <span>ยื่นคำร้องขอเปิดกิจกรรม (Student Submission)</span>
                        </div>
                        <p class="text-slate-600 text-xs ml-6">ผู้จัดกิจกรรมกรอกข้อมูล วัตถุประสงค์ และระบุพิกัด GPS ของสถานที่จัดกิจกรรม</p>
                    </div>

                    <div class="p-3 bg-orange-50 rounded-xl border border-orange-200">
                        <div class="font-light text-orange-900 flex items-center gap-1.5 mb-1">
                            <span class="w-5 h-5 rounded-full bg-orange-500 text-white text-[11px] flex items-center justify-center font-light">2</span>
                            <span>ตรวจสอบความถูกต้องอัตโนมัติ</span>
                        </div>
                        <p class="text-slate-600 text-xs ml-6">ระบบตรวจสอบความถูกต้องของช่วงเวลา พิกัดสถานที่ และจัดหมวดหมู่ด้านกิจกรรม</p>
                    </div>

                    <div class="p-3 bg-blue-50 rounded-xl border border-blue-200">
                        <div class="font-light text-blue-900 flex items-center gap-1.5 mb-1">
                            <span class="w-5 h-5 rounded-full bg-blue-500 text-white text-[11px] flex items-center justify-center font-light">3</span>
                            <span>กรรมการคณะและฝ่ายพัฒนานักศึกษาอนุมัติ</span>
                        </div>
                        <p class="text-slate-600 text-xs ml-6">แจ้งเตือนไปยังผู้ดูแลระบบและคณะกรรมการเพื่อพิจารณาความเหมาะสม (ปกติภายใน 24 ชม.)</p>
                    </div>

                    <div class="p-3 bg-emerald-50 rounded-xl border border-emerald-200">
                        <div class="font-light text-emerald-900 flex items-center gap-1.5 mb-1">
                            <span class="w-5 h-5 rounded-full bg-emerald-500 text-white text-[11px] flex items-center justify-center font-light">4</span>
                            <span>เปิดใช้งาน & สร้าง Dynamic QR Code</span>
                        </div>
                        <p class="text-slate-600 text-xs ml-6">เมื่อได้รับอนุมัติ ระบบจะเปิดใช้งานกิจกรรม พร้อมออก QR Code เช็กชื่อและบันทึกคะแนนเข้า e-Portfolio</p>
                    </div>
                </div>
            `,
            showCloseButton: true,
            confirmButtonText: 'รับทราบขั้นตอน',
            confirmButtonColor: '#f59e0b',
            background: '#ffffff',
            customClass: {
                popup: 'rounded-2xl shadow-2xl border border-slate-200 p-4 sm:p-6',
                confirmButton: 'rounded-xl px-6 py-2.5 font-light shadow-md'
            }
        });
    }

    // Aspect selection chip handler
    function selectAspect(val) {
        document.getElementById('selected_aspect').value = val;
        const chips = document.querySelectorAll('.aspect-chip');
        chips.forEach(chip => {
            if (chip.getAttribute('data-value') === val) {
                chip.classList.add('is-selected');
            } else {
                chip.classList.remove('is-selected');
            }
        });
    }

    // Sync default end_date to start_date so form stays intuitive
    (function syncDefaultDates() {
        const startInp = document.querySelector('input[name="start_date"]');
        const endInp = document.querySelector('input[name="end_date"]');
        if (startInp && endInp) {
            if (!endInp.value && startInp.value) endInp.value = startInp.value;
            endInp.min = startInp.value || '';
            startInp.addEventListener('change', () => {
                endInp.min = startInp.value || '';
                if (!endInp.value || (startInp.value && endInp.value < startInp.value)) {
                    endInp.value = startInp.value;
                }
            });
        }
    })();

    // GPS Location handler
    function getGPSLocation() {
        if (navigator.geolocation) {
            const btn = document.getElementById('btnGetGPS');
            const origText = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-sm"></i> ค้นหาพิกัด...';
            btn.disabled = true;

            navigator.geolocation.getCurrentPosition(
                (position) => {
                    const lat = position.coords.latitude.toFixed(7);
                    const lng = position.coords.longitude.toFixed(7);
                    document.getElementById('gps-lat').value = lat;
                    document.getElementById('gps-lng').value = lng;

                    const badge = document.getElementById('gps-status-badge');
                    if (badge) {
                        document.getElementById('gps-status-text').innerText = `ดึงพิกัดสำเร็จ: ${lat}, ${lng}`;
                        badge.classList.remove('hidden');
                    }

                    btn.innerHTML = '<i class="ph-bold ph-check"></i> สำเร็จ!';
                    setTimeout(() => {
                        btn.innerHTML = origText;
                        btn.disabled = false;
                    }, 2500);
                },
                (error) => {
                    btn.innerHTML = origText;
                    btn.disabled = false;
                    Swal.fire({
                        title: 'ไม่สามารถดึงพิกัดได้',
                        text: 'กรุณากดยินยอมการเข้าถึงตำแหน่งที่ตั้ง (Location Permission) ในเบราว์เซอร์ของคุณ หรือกรอกพิกัดด้วยตนเอง',
                        icon: 'warning',
                        confirmButtonColor: '#f59e0b',
                        background: '#ffffff',
                        color: '#0f172a'
                    });
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        } else {
            Swal.fire({
                title: 'เบราว์เซอร์ไม่รองรับ',
                text: 'เบราว์เซอร์ของคุณไม่รองรับการระบุตำแหน่ง GPS',
                icon: 'info',
                confirmButtonColor: '#f59e0b',
                background: '#ffffff',
                color: '#0f172a'
            });
        }
    }

    // Form Submission with Full Celebration & Tracking Ticket
    document.getElementById('addProjectForm').addEventListener('submit', async function (e) {
        e.preventDefault();

        // Check if aspect is selected
        const aspect = document.getElementById('selected_aspect').value;
        if (!aspect) {
            Swal.fire({
                title: 'กรุณาเลือกด้านของกิจกรรม',
                text: 'โปรดคลิกเลือกด้านที่เกี่ยวข้องกับกิจกรรมอย่างน้อย 1 ด้าน',
                icon: 'warning',
                confirmButtonColor: '#f59e0b',
                background: '#ffffff',
                color: '#0f172a',
                customClass: { popup: 'rounded-2xl shadow-xl' }
            });
            return;
        }

        const formData = new FormData(this);
        formData.append('action', 'requestActivity');

        // Add CSRF token if present
        const csrfMeta = document.querySelector('meta[name="csrf-token"]');
        if (csrfMeta) {
            formData.append('csrf_token', csrfMeta.content);
        }

        const startVal = (formData.get('start_date') || '').trim();
        const endVal = (formData.get('end_date') || '').trim();
        if (startVal && endVal && endVal < startVal) {
            Swal.fire({
                title: 'วันที่ไม่ถูกต้อง',
                text: 'วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มกิจกรรม',
                icon: 'warning',
                confirmButtonColor: '#f59e0b',
                background: '#ffffff',
                color: '#0f172a',
                customClass: { popup: 'rounded-2xl shadow-xl' }
            });
            return;
        }

        // Show loading state
        const submitBtn = this.querySelector('button[type="submit"]');
        const originalText = submitBtn.innerHTML;
        submitBtn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-lg"></i> กำลังส่งคำร้องสู่ระบบ...';
        submitBtn.disabled = true;

        try {
            const response = await fetch('<?= app_url("api/index.php") ?>', {
                method: 'POST',
                credentials: 'same-origin',
                body: formData
            });

            const result = await response.json();
            if (result.csrf_token && csrfMeta) {
                csrfMeta.content = result.csrf_token;
            }

            if (result.success) {
                // Form submitted successfully
                const realId = result.activity_id ? String(result.activity_id).padStart(4, '0') : Math.floor(10000 + Math.random() * 90000);
                const ticketId = 'REQ-' + new Date().getFullYear() + '-' + realId;
                const actName = String(formData.get('activity_name') || 'คำขอเปิดกิจกรรมใหม่');
                const safeActName = escapeHtml(actName);

                if (typeof showPushNotification === 'function') {
                    showPushNotification('ยื่นคำขอเปิดกิจกรรมสำเร็จ', 'ระบบได้รับข้อมูลกิจกรรม ' + actName + ' แล้ว');
                }

                Swal.fire({
                    html: `
                        <div class="text-center font-['Prompt',sans-serif] pt-2 pb-1">
                            <div class="w-16 h-16 mx-auto mb-3 rounded-2xl bg-amber-600 flex items-center justify-center text-white text-3xl shadow-[0_8px_20px_-6px_rgba(249,115,22,0.5)]">
                                <i class="ph-bold ph-check"></i>
                            </div>
                            <h3 class="text-xl font-light text-slate-900 mb-1">ส่งคำร้องขอเปิดกิจกรรมสำเร็จ</h3>
                            <p class="text-xs text-slate-500 mb-4">ข้อมูลเข้าสู่ระบบการพิจารณาอนุมัติของคณะโดยอัตโนมัติเรียบร้อยแล้ว</p>
                            
                            <div class="p-3.5 bg-slate-50 border border-slate-200 rounded-xl text-left text-xs space-y-2 mb-4">
                                <div class="flex justify-between items-center pb-2 border-b border-slate-200">
                                    <span class="text-slate-500">รหัสติดตามคำร้อง:</span>
                                    <span class="font-mono font-light text-amber-700 bg-amber-100 px-2 py-0.5 rounded border border-amber-200">${ticketId}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500">ชื่อกิจกรรม:</span>
                                    <span class="font-light text-slate-800 truncate max-w-[180px]">${safeActName}</span>
                                </div>
                                <div class="flex justify-between items-center">
                                    <span class="text-slate-500">สถานะคำร้อง:</span>
                                    <span class="inline-flex items-center gap-1 font-light text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-ping"></span> รอการพิจารณาจากคณะ
                                    </span>
                                </div>
                            </div>

                            <p class="text-[11px] text-slate-400">ระบบจะแจ้งเตือนเมื่อคณะกรรมการดำเนินการพิจารณาเรียบร้อยแล้ว</p>
                        </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: '<i class="ph-bold ph-arrow-left"></i> กลับสู่ e-Portfolio',
                    cancelButtonText: '<i class="ph-bold ph-plus"></i> ยื่นคำร้องอื่นต่อ',
                    confirmButtonColor: '#ea580c',
                    cancelButtonColor: '#64748b',
                    background: '#ffffff',
                    reverseButtons: true,
                    customClass: {
                        popup: 'rounded-2xl shadow-2xl border border-slate-200 p-4 sm:p-6',
                        confirmButton: 'rounded-xl px-5 py-2.5 font-light shadow-md',
                        cancelButton: 'rounded-xl px-5 py-2.5 font-light'
                    }
                }).then((res) => {
                    if (res.isConfirmed) {
                        window.location.href = '<?= app_url("portfolio.php") ?>';
                    } else {
                        // Reset form for next request
                        document.getElementById('addProjectForm').reset();
                        document.getElementById('selected_aspect').value = '';
                        const chips = document.querySelectorAll('.aspect-chip');
                        chips.forEach(chip => chip.classList.remove('is-selected'));
                        const badge = document.getElementById('gps-status-badge');
                        if (badge) badge.classList.add('hidden');
                    }
                });
            } else {
                throw new Error(result.message || 'เกิดข้อผิดพลาดในการส่งคำร้อง');
            }
        } catch (error) {
            Swal.fire({
                title: 'เกิดข้อผิดพลาด',
                text: error.message,
                icon: 'error',
                confirmButtonColor: '#ea580c',
                background: '#ffffff',
                color: '#0f172a',
                customClass: { popup: 'rounded-2xl shadow-xl' }
            });
        } finally {
            submitBtn.innerHTML = originalText;
            submitBtn.disabled = false;
        }
    });

    function escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe
             .replace(/&/g, "&amp;")
             .replace(/</g, "&lt;")
             .replace(/>/g, "&gt;")
             .replace(/"/g, "&quot;")
             .replace(/'/g, "&#039;");
    }
</script>

<?php include 'includes/footer.php'; ?>
<?php
require_once 'config/database.php';
if (function_exists('ensure_secure_session_started')) {
    ensure_secure_session_started();
} elseif (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// --- AUTO UPDATE DATABASE FOR PDPA (Checked once via cache flag) ---
if (!is_file(__DIR__ . '/cache/pdpa_schema_v1.php')) {
    $pdpaColumns = [
        "ALTER TABLE students ADD COLUMN pdpa_accepted TINYINT(1) DEFAULT 0",
        "ALTER TABLE students ADD COLUMN pdpa_accepted_at DATETIME NULL",
        "ALTER TABLE checkins ADD COLUMN pdpa_accepted TINYINT(1) DEFAULT 0"
    ];
    foreach ($pdpaColumns as $sqlAlter) {
        try {
            $pdo->exec($sqlAlter);
        } catch (PDOException $e) {
            // Ignore duplicate column errors
        }
    }
    if (!is_dir(__DIR__ . '/cache')) {
        @mkdir(__DIR__ . '/cache', 0755, true);
    }
    @file_put_contents(__DIR__ . '/cache/pdpa_schema_v1.php', "<?php // PDPA schema checked\n");
}
// ------------------------------------------------------------------

require_once 'includes/maintenance_check.php';

$activity_id = $_GET['id'] ?? '';
$error = '';
$activity = null;
$is_activity_upcoming = false;
$is_activity_expired = false;
$is_activity_closed = false;
$is_activity_full = false;
$is_allow_external = false;

if (empty($activity_id)) {
    $error = 'ไม่พบรหัสกิจกรรม';
} else {
    try {
        $stmt = $pdo->prepare("SELECT * FROM activities WHERE id = ? AND COALESCE(is_deleted, 0) = 0");
        $stmt->execute([$activity_id]);
        $activity = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$activity) {
            $error = 'ไม่พบข้อมูลกิจกรรมนี้ในระบบ';
        } else {
            $now_ts = time();
            $openRaw = trim((string)($activity['open_time'] ?? ''));
            $closeRaw = trim((string)($activity['close_time'] ?? ''));
            $is_activity_upcoming = $openRaw !== '' && !str_starts_with($openRaw, '0000-00-00') && strtotime($openRaw) !== false && strtotime($openRaw) > $now_ts;
            $is_activity_expired = $closeRaw !== '' && !str_starts_with($closeRaw, '0000-00-00') && strtotime($closeRaw) !== false && strtotime($closeRaw) < $now_ts;
            $is_activity_closed = ($activity['status'] ?? 'closed') === 'closed';

            if (array_key_exists('allow_external', $activity) && $activity['allow_external'] !== null) {
                $is_allow_external = ((int)$activity['allow_external'] === 1);
            } elseif (!empty($activity['target_majors']) && (mb_stripos((string)$activity['target_majors'], 'บุคคลภายนอก', 0, 'UTF-8') !== false || mb_stripos((string)$activity['target_majors'], 'ต่างคณะ', 0, 'UTF-8') !== false)) {
                $is_allow_external = true;
            }

            if (!empty($activity['max_participants'])) {
                $stmtCnt = $pdo->prepare("SELECT COUNT(*) FROM checkins WHERE activity_id = ?");
                $stmtCnt->execute([$activity_id]);
                $is_activity_full = ((int)$stmtCnt->fetchColumn() >= (int)$activity['max_participants']);
            }
        }
    } catch (PDOException $e) {
        $error = 'เกิดข้อผิดพลาดในการดึงข้อมูล: ' . $e->getMessage();
    }
}

// Check if user is logged in
$is_logged_in = isset($_SESSION['portfolio_student_id']);
$student_id = $is_logged_in ? $_SESSION['portfolio_student_id'] : ($_GET['sid'] ?? '');
$student_name = '';
$student_major = '';
$student_program_type = '';

if ($is_logged_in) {
    try {
        $stmtUser = $pdo->prepare("SELECT first_name, last_name, major, program_type FROM students WHERE student_id = ?");
        $stmtUser->execute([$student_id]);
        $user = $stmtUser->fetch(PDO::FETCH_ASSOC);
        if ($user) {
            $student_name = trim(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? ''));
            $student_major = trim((string)($user['major'] ?? ($_SESSION['student_major'] ?? '')));
            $student_program_type = trim((string)($user['program_type'] ?? ''));
        }
    } catch (PDOException $e) {
        // Handle error silently
    }
}

include 'includes/header.php';
include 'includes/navbar.php';
?>
<style>
    /* -------------------------------------------------------------
       Responsive Design for 5 Device Categories:
       1. โทรศัพท์มือถือ (Mobile: 320px - 640px)
       2. Tablet (641px - 1024px)
       3. Notebook (1025px - 1280px)
       4. Desktop (1281px - 1536px)
       5. หน้าจอขนาดใหญ่ (Large Screen: > 1536px / 2K / 4K)
       ------------------------------------------------------------- */
    
    /* Global SweetAlert Container & Backdrop */
    .swal2-container {
        padding: 0.5rem !important;
        backdrop-filter: blur(4px) !important;
        -webkit-backdrop-filter: blur(4px) !important;
    }

    /* SweetAlert Dialog (Default Mobile) */
    .swal2-popup {
        font-family: 'Prompt', -apple-system, BlinkMacSystemFont, sans-serif !important;
        border-radius: 1.25rem !important;
        padding: 1.25rem 1rem !important;
        width: min(92vw, 24rem) !important;
        max-width: 92vw !important;
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 8px 10px -6px rgba(0, 0, 0, 0.05) !important;
        border: 1px solid #e2e8f0 !important;
    }

    .dark .swal2-popup {
        background: #0f172a !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }

    .swal2-title {
        font-size: 1.15rem !important;
        font-weight: 700 !important;
        color: #0f172a !important;
        padding: 0 0.5rem !important;
        line-height: 1.35 !important;
    }

    .dark .swal2-title {
        color: #f8fafc !important;
    }

    .swal2-html-container {
        font-size: 0.875rem !important;
        font-weight: 400 !important;
        color: #475569 !important;
        line-height: 1.6 !important;
        margin: 0.5rem 0 1rem 0 !important;
        padding: 0 0.5rem !important;
    }

    .dark .swal2-html-container {
        color: #94a3b8 !important;
    }

    .swal2-icon {
        transform: scale(0.8) !important;
        margin: 0.25rem auto 0.75rem auto !important;
    }

    .swal2-actions {
        margin-top: 1rem !important;
        width: 100% !important;
        gap: 0.5rem !important;
        padding: 0 0.5rem !important;
    }

    .swal2-confirm {
        background-color: #ea580c !important; /* Solid Orange */
        color: #ffffff !important;
        border-radius: 0.75rem !important;
        padding: 0.75rem 1.5rem !important;
        font-size: 0.925rem !important;
        font-weight: 600 !important;
        box-shadow: none !important;
        border: none !important;
        width: 100% !important;
        max-width: 220px !important;
        transition: background-color 0.15s ease !important;
        cursor: pointer !important;
    }

    .swal2-confirm:hover {
        background-color: #c2410c !important;
    }

    .swal2-cancel {
        background-color: #f1f5f9 !important;
        color: #475569 !important;
        border-radius: 0.75rem !important;
        padding: 0.75rem 1.25rem !important;
        font-size: 0.925rem !important;
        font-weight: 500 !important;
        border: none !important;
        width: 100% !important;
        max-width: 220px !important;
        cursor: pointer !important;
    }

    .dark .swal2-cancel {
        background-color: #1e293b !important;
        color: #cbd5e1 !important;
    }

    /* Breakpoint 2: Tablet (sm, md: 640px - 1024px) */
    @media (min-width: 640px) {
        .swal2-container {
            padding: 1.5rem !important;
        }
        .swal2-popup {
            border-radius: 1.5rem !important;
            padding: 1.75rem 1.5rem !important;
            width: 26rem !important;
        }
        .swal2-title {
            font-size: 1.3rem !important;
        }
        .swal2-html-container {
            font-size: 0.95rem !important;
        }
        .swal2-actions {
            width: auto !important;
        }
        .swal2-confirm, .swal2-cancel {
            width: auto !important;
        }
    }

    /* Breakpoint 3 & 4: Notebook & Desktop (lg, xl: 1024px - 1536px) */
    @media (min-width: 1024px) {
        .swal2-popup {
            width: 28rem !important;
            padding: 2rem 1.75rem !important;
        }
        .swal2-title {
            font-size: 1.4rem !important;
        }
        .swal2-html-container {
            font-size: 1rem !important;
        }
    }

    /* Breakpoint 5: Large Screen (2xl: > 1536px / 2K / 4K) */
    @media (min-width: 1536px) {
        .swal2-popup {
            width: 30rem !important;
            border-radius: 1.75rem !important;
            padding: 2.25rem 2rem !important;
        }
        .swal2-title {
            font-size: 1.5rem !important;
        }
        .swal2-html-container {
            font-size: 1.05rem !important;
        }
    }

    /* Specific Multi-column Evaluation Modal Popup */
    .eval-swal-popup {
        width: min(96vw, 36rem) !important;
        max-width: 96vw !important;
        padding: 1.25rem !important;
    }
    @media (min-width: 640px) {
        .eval-swal-popup {
            width: min(92vw, 44rem) !important;
            padding: 1.75rem !important;
        }
    }
    @media (min-width: 1024px) {
        .eval-swal-popup {
            width: min(90vw, 56rem) !important;
            padding: 2rem !important;
        }
    }
    @media (min-width: 1536px) {
        .eval-swal-popup {
            width: min(85vw, 68rem) !important;
            padding: 2.5rem !important;
        }
    }
    .walkin-pdpa-cb:checked + div {
        background-color: #4f46e5;
        border-color: #4f46e5;
    }
    .walkin-pdpa-cb:checked + div i {
        opacity: 1 !important;
    }
    html.dark .eval-swal-popup {
        background-color: #0f172a !important;
        border-color: #1e293b !important;
        color: #f1f5f9 !important;
    }
    html.dark .eval-swal-popup .swal2-title {
        color: #f8fafc !important;
    }
</style>

<!-- Full Page Background (Solid Flat) -->
<div class="fixed inset-0 z-0 bg-slate-50 dark:bg-slate-950 transition-colors duration-200"></div>

<!-- Responsive Container for all 5 device sizes -->
<div class="relative z-10 flex-1 w-full max-w-xl md:max-w-3xl lg:max-w-5xl xl:max-w-6xl 2xl:max-w-7xl mx-auto px-3 sm:px-6 md:px-8 lg:px-10 pt-3 sm:pt-6 md:pt-8 pb-16 lg:pb-24 transition-all duration-200">
    <!-- Main Card (Solid Modern Flat Aesthetic) -->
    <div class="bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl shadow-sm border border-slate-200/90 dark:border-slate-800 overflow-hidden transition-colors duration-200">
        
        <!-- Header Section (Clean Solid Branding) -->
        <div class="px-4 py-6 sm:px-6 sm:py-8 md:py-10 text-center border-b border-slate-100 dark:border-slate-800/80">
            <div class="flex flex-col items-center">
                <!-- Solid Icon Box -->
                <div class="w-14 h-14 sm:w-16 sm:h-16 md:w-20 md:h-20 bg-slate-900 dark:bg-slate-800 rounded-2xl flex items-center justify-center mb-3.5 sm:mb-4 text-white shadow-sm ring-1 ring-slate-200 dark:ring-slate-700/80">
                    <i class="ph-bold ph-calendar-check text-2xl sm:text-3xl md:text-4xl text-orange-500"></i>
                </div>
                <!-- Status Pill Badge (Solid) -->
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 text-xs sm:text-sm font-medium mb-2 sm:mb-2.5">
                    <?php if (!empty($is_activity_upcoming)): ?>
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span class="text-amber-700 dark:text-amber-300">ยังไม่ถึงเวลาเช็กชื่อ</span>
                    <?php elseif (!empty($is_activity_expired) || !empty($is_activity_closed)): ?>
                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                        <span class="text-slate-600 dark:text-slate-400">ปิดรับการเช็กชื่อแล้ว</span>
                    <?php else: ?>
                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                        <span class="text-emerald-700 dark:text-emerald-300">เปิดให้เช็กชื่อเข้าร่วม</span>
                    <?php endif; ?>
                </div>
                <h1 class="text-xl sm:text-2xl md:text-3xl lg:text-4xl font-bold lp-text-title tracking-tight">
                    เช็กชื่อเข้าร่วมกิจกรรม
                </h1>
                <p class="text-xs sm:text-sm md:text-base lp-text-muted mt-1 font-normal">
                    คณะเทคโนโลยีดิจิทัล • มหาวิทยาลัยราชภัฏเชียงราย
                </p>
            </div>
        </div>

        <div class="p-4 sm:p-6 md:p-8 lg:p-10">
            <?php if ($error): ?>
                <div class="bg-red-50 dark:bg-red-950/40 border-l-4 border-red-500 text-red-700 dark:text-red-300 p-4 sm:p-5 rounded-2xl flex items-center gap-4 mb-6 shadow-xs">
                    <i class="ph-fill ph-warning-circle text-2xl sm:text-3xl shrink-0 text-red-600 dark:text-red-400"></i>
                    <p class="font-normal text-xs sm:text-sm md:text-base leading-relaxed"><?= htmlspecialchars($error) ?></p>
                </div>
                <div class="text-center mt-6">
                    <a href="./" class="inline-flex items-center justify-center gap-2 px-6 py-3.5 bg-slate-900 hover:bg-slate-800 text-white font-medium rounded-xl shadow-xs transition-colors text-sm sm:text-base">
                        <i class="ph-bold ph-arrow-left"></i>
                        <span>กลับสู่หน้าหลัก</span>
                    </a>
                </div>
            <?php else: ?>

                <?php if (!empty($is_activity_upcoming)): ?>
                    <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 flex items-start gap-3.5 shadow-xs">
                        <i class="ph-bold ph-clock-countdown text-2xl text-amber-600 dark:text-amber-400 shrink-0 mt-0.5"></i>
                        <div>
                            <p class="font-bold text-sm sm:text-base">กิจกรรมนี้ยังไม่ถึงเวลาเปิดให้เช็กชื่อ</p>
                            <p class="text-xs sm:text-sm text-amber-800 dark:text-amber-300 mt-0.5 leading-relaxed">
                                ระบบจะเปิดให้เช็กชื่อ/ทำแบบประเมินในวันที่ <?= date('d/m/Y', strtotime($activity['open_time'])) ?> เวลา <?= date('H:i', strtotime($activity['open_time'])) ?> น.
                            </p>
                        </div>
                    </div>
                <?php elseif (!empty($is_activity_expired) || !empty($is_activity_closed)): ?>
                    <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-slate-100 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-200 flex items-start gap-3.5 shadow-xs">
                        <i class="ph-bold ph-lock-key text-2xl text-slate-500 shrink-0 mt-0.5"></i>
                        <div>
                            <p class="font-bold text-sm sm:text-base">กิจกรรมนี้ปิดการเช็กชื่อแล้ว</p>
                            <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mt-0.5 leading-relaxed">
                                หมดเวลาการเช็กชื่อหรือกิจกรรมนี้ถูกปิดรับเรียบร้อยแล้ว
                            </p>
                        </div>
                    </div>
                <?php elseif (!empty($is_activity_full)): ?>
                    <div class="mb-6 p-4 sm:p-5 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-800 text-rose-900 dark:text-rose-200 flex items-start gap-3.5 shadow-xs">
                        <i class="ph-bold ph-users-three text-2xl text-rose-600 dark:text-rose-400 shrink-0 mt-0.5"></i>
                        <div>
                            <p class="font-bold text-sm sm:text-base">กิจกรรมนี้มีผู้เข้าร่วมเต็มจำนวนแล้ว</p>
                            <p class="text-xs sm:text-sm text-rose-800 dark:text-rose-300 mt-0.5 leading-relaxed">
                                จำนวนผู้ลงทะเบียนครบตามที่กำหนด (<?= (int)$activity['max_participants'] ?> คน)
                            </p>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Responsive 2-Column Split: Left = Event Info (Sticky on PC), Right = Checkin Actions -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 lg:gap-8 xl:gap-10 items-start">
                    
                    <!-- Left Column: Activity Information (Always readable and in view on PC/Laptop) -->
                    <div class="lg:col-span-5 xl:col-span-5 lg:sticky lg:top-8">
                        <div class="bg-slate-50 dark:bg-slate-800/40 rounded-2xl p-4 sm:p-5 border border-slate-200/80 dark:border-slate-800">
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-orange-100 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 text-xs font-semibold mb-2">
                                <i class="ph-bold ph-ticket text-sm"></i>
                                <span>ข้อมูลกิจกรรม</span>
                            </div>
                            <h2 class="text-base sm:text-lg md:text-xl font-bold text-slate-900 dark:text-white leading-snug mb-4">
                                <?= htmlspecialchars($activity['title']) ?>
                            </h2>

                            <!-- Responsive Meta Grid -->
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-1 gap-3">
                                <!-- Date Box -->
                                <div class="flex items-center gap-3 p-3 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/80 dark:border-slate-800">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center shrink-0">
                                        <i class="ph-bold ph-calendar text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-medium text-slate-400 dark:text-slate-500 uppercase tracking-wider">วันที่จัดกิจกรรม</span>
                                        <span class="block text-sm sm:text-[15px] font-semibold text-slate-900 dark:text-white truncate">
                                            <?= date('d/m/Y', strtotime($activity['date'])) ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Time Box -->
                                <div class="flex items-center gap-3 p-3 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/80 dark:border-slate-800">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center shrink-0">
                                        <i class="ph-bold ph-clock text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-medium text-slate-400 dark:text-slate-500 uppercase tracking-wider">เวลาเช็กชื่อ</span>
                                        <span class="block text-sm sm:text-[15px] font-semibold text-slate-900 dark:text-white truncate">
                                            <?= !empty($activity['open_time']) ? date('H:i', strtotime($activity['open_time'])) : '-' ?> - <?= !empty($activity['close_time']) ? date('H:i', strtotime($activity['close_time'])) : '-' ?> น.
                                        </span>
                                    </div>
                                </div>

                                <!-- Location Box -->
                                <div class="sm:col-span-2 lg:col-span-1 flex items-start gap-3 p-3 bg-white dark:bg-slate-900 rounded-xl border border-slate-200/80 dark:border-slate-800">
                                    <div class="w-10 h-10 rounded-xl bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-300 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="ph-bold ph-map-pin text-xl"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-medium text-slate-400 dark:text-slate-500 uppercase tracking-wider">สถานที่</span>
                                        <span class="block text-sm sm:text-[15px] font-normal text-slate-900 dark:text-white leading-relaxed">
                                            <?= htmlspecialchars($activity['location']) ?>
                                        </span>
                                    </div>
                                </div>

                                <!-- Target Majors Notification (Solid Accent) -->
                                <?php if (!empty($activity['target_majors'])): ?>
                                <div class="sm:col-span-2 lg:col-span-1 flex items-start gap-3 p-3.5 rounded-xl bg-indigo-50 dark:bg-indigo-950/40 border border-indigo-200 dark:border-indigo-800/60">
                                    <div class="w-9 h-9 rounded-lg bg-indigo-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                        <i class="ph-bold ph-graduation-cap text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-bold text-indigo-700 dark:text-indigo-300 uppercase tracking-wider">เฉพาะสาขาวิชาที่เปิดรับลงทะเบียน</span>
                                        <span class="block text-sm font-medium text-indigo-950 dark:text-indigo-100 mt-0.5 leading-snug">
                                            <?= htmlspecialchars($activity['target_majors']) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- External Participant Status Badge -->
                                <?php if ($is_allow_external): ?>
                                <div class="sm:col-span-2 lg:col-span-1 flex items-start gap-3 p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800/60">
                                    <div class="w-9 h-9 rounded-lg bg-emerald-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                        <i class="ph-bold ph-globe-hemisphere-east text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-bold text-emerald-700 dark:text-emerald-300 uppercase tracking-wider">เปิดรับบุคคลภายนอก</span>
                                        <span class="block text-xs sm:text-sm font-normal text-emerald-900 dark:text-emerald-100 mt-0.5 leading-snug">
                                            นักศึกษาต่างคณะ และบุคคลทั่วไปสามารถลงทะเบียนเข้าร่วมได้
                                        </span>
                                    </div>
                                </div>
                                <?php else: ?>
                                <div class="sm:col-span-2 lg:col-span-1 flex items-start gap-3 p-3 rounded-xl bg-white dark:bg-slate-900 border border-slate-200/80 dark:border-slate-800">
                                    <div class="w-9 h-9 rounded-lg bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 flex items-center justify-center shrink-0 mt-0.5">
                                        <i class="ph-bold ph-lock-simple text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider">กลุ่มเป้าหมาย</span>
                                        <span class="block text-xs sm:text-sm font-medium text-slate-800 dark:text-slate-200 mt-0.5">
                                            เฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล
                                        </span>
                                    </div>
                                </div>
                                <?php endif; ?>

                                <!-- Remark Notification (Solid Accent) -->
                                <?php if (!empty($activity['remark'])): ?>
                                <div class="sm:col-span-2 lg:col-span-1 flex items-start gap-3 p-3.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800/60">
                                    <div class="w-9 h-9 rounded-lg bg-amber-600 text-white flex items-center justify-center shrink-0 mt-0.5 shadow-xs">
                                        <i class="ph-bold ph-info text-lg"></i>
                                    </div>
                                    <div class="min-w-0 flex-1">
                                        <span class="block text-[11px] font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider">หมายเหตุ / ระเบียบการ</span>
                                        <span class="block text-sm font-normal text-amber-950 dark:text-amber-100 mt-0.5 leading-relaxed">
                                            <?= htmlspecialchars($activity['remark']) ?>
                                        </span>
                                    </div>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Check-in / Registration Action Panel -->
                    <div class="lg:col-span-7 xl:col-span-7">
                        <?php if (!empty($is_activity_upcoming) || !empty($is_activity_expired) || !empty($is_activity_closed) || !empty($is_activity_full)): ?>
                            <div class="bg-slate-50 dark:bg-slate-800/40 p-6 sm:p-8 rounded-2xl border border-slate-200 dark:border-slate-800 text-center">
                                <div class="w-16 h-16 bg-slate-200 dark:bg-slate-800 text-slate-600 dark:text-slate-300 rounded-2xl flex items-center justify-center mx-auto mb-3">
                                    <i class="ph-bold <?= !empty($is_activity_upcoming) ? 'ph-clock-countdown' : (!empty($is_activity_full) ? 'ph-users-three' : 'ph-lock-key') ?> text-3xl"></i>
                                </div>
                                <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white mb-2">
                                    <?= !empty($is_activity_upcoming) ? 'ยังไม่เปิดให้ลงทะเบียนเช็กชื่อ' : (!empty($is_activity_full) ? 'จำนวนผู้เข้าร่วมเต็มแล้ว' : 'ปิดรับการเช็กชื่อแล้ว') ?>
                                </h3>
                                <p class="text-xs sm:text-sm text-slate-600 dark:text-slate-400 mb-6 leading-relaxed">
                                    <?php if (!empty($is_activity_upcoming)): ?>
                                        ระบบจะเปิดรับเช็กชื่อในวันที่ <?= date('d/m/Y', strtotime($activity['open_time'])) ?> เวลา <?= date('H:i', strtotime($activity['open_time'])) ?> น.
                                    <?php elseif (!empty($is_activity_full)): ?>
                                        กิจกรรมนี้รับผู้เข้าร่วมครบจำนวนที่กำหนดแล้ว หากท่านลงทะเบียนไปแล้วสามารถตรวจสอบบัตรคิวได้ในหน้าหลัก
                                    <?php else: ?>
                                        ขออภัย กิจกรรมนี้หมดเวลาหรือปิดรับการลงทะเบียนเช็กชื่อแล้ว
                                    <?php endif; ?>
                                </p>
                                <a href="./" class="inline-flex items-center justify-center gap-2 px-6 py-3 bg-slate-900 dark:bg-slate-700 hover:bg-slate-800 dark:hover:bg-slate-600 text-white font-medium rounded-xl shadow-xs transition-colors text-sm sm:text-base">
                                    <i class="ph-bold ph-arrow-left"></i>
                                    <span>กลับสู่หน้าหลัก</span>
                                </a>
                            </div>
                        <?php elseif ($is_logged_in): ?>
                            <!-- Internal Student Checkin (Logged In) -->
                            <div class="bg-slate-50 dark:bg-slate-800/40 p-6 sm:p-8 rounded-2xl border border-slate-200 dark:border-slate-800 text-center">
                                <div class="w-16 h-16 bg-indigo-600 text-white rounded-2xl flex items-center justify-center mx-auto mb-3 shadow-sm">
                                    <i class="ph-bold ph-user-check text-3xl"></i>
                                </div>
                                <p class="text-xs text-slate-500 dark:text-slate-400 uppercase tracking-wider mb-1">เข้าสู่ระบบในชื่อ</p>
                                <p class="text-lg sm:text-xl md:text-2xl font-bold text-slate-900 dark:text-white mb-6"><?= htmlspecialchars($student_name) ?></p>

                                <?php if ($student_program_type === ''): ?>
                                    <div class="mb-4 text-left">
                                        <label for="internal_program_type" class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-1.5 uppercase tracking-wide">
                                            ภาคการศึกษา
                                        </label>
                                        <select id="internal_program_type" class="w-full px-4 py-2.5 bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-xl text-sm text-slate-800 dark:text-slate-100 outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500">
                                            <option value="ภาคปกติ">ภาคปกติ</option>
                                            <option value="ภาค กศ.บป.">ภาค กศ.บป.</option>
                                        </select>
                                    </div>
                                <?php endif; ?>

                                <?php if (!empty($activity['lat']) && !empty($activity['lng'])): ?>
                                    <div id="gps-status-container-internal" class="mb-4 text-left">
                                        <label class="block text-xs font-semibold text-slate-600 dark:text-slate-300 mb-2 uppercase tracking-wide">
                                            พิกัดสถานที่ (GPS)
                                        </label>
                                        <button type="button"
                                            onclick="requestUserLocation(this, 'submitInternalBtn', 'gps-status-container-internal')"
                                            class="w-full flex items-center justify-center gap-2 py-3.5 px-4 bg-orange-50 dark:bg-orange-950/40 hover:bg-orange-100 dark:hover:bg-orange-900/60 text-orange-700 dark:text-orange-300 font-medium rounded-xl transition-colors border border-orange-200 dark:border-orange-800/60 cursor-pointer">
                                            <i class="ph-bold ph-crosshair text-xl"></i>
                                            <span class="text-base">ดึงพิกัดสถานที่ปัจจุบัน</span>
                                        </button>
                                    </div>
                                <?php endif; ?>

                                <button type="button" id="submitInternalBtn" onclick="handleInternalCheckin()"
                                    style="display: <?= (!empty($activity['lat']) && !empty($activity['lng'])) ? 'none' : 'flex' ?>;"
                                    class="w-full flex items-center justify-center gap-2 py-3.5 sm:py-4 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-semibold text-base sm:text-lg rounded-xl shadow-sm transition-colors cursor-pointer">
                                    <i class="ph-bold ph-check-circle text-2xl"></i>
                                    <span>ยืนยันการเช็กชื่อกิจกรรม</span>
                                </button>
                                
                                <p class="mt-4">
                                    <a href="./" class="inline-flex items-center gap-1.5 text-xs sm:text-sm font-medium text-slate-500 hover:text-slate-800 dark:text-slate-400 dark:hover:text-slate-200 transition-colors">
                                        <i class="ph-bold ph-arrow-left"></i>
                                        <span>กลับสู่หน้าหลัก</span>
                                    </a>
                                </p>
                            </div>
                        <?php else: ?>
                            <?php if ($is_allow_external): ?>
                            <!-- Not Logged In: Two Selection Cards (DIGIT + External) -->
                            <div id="selection-buttons" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                
                                <!-- Option 1: DIGIT Student (Orange Solid Accent) -->
                                <button type="button" onclick="openStudentCheckin()"
                                    class="group relative w-full flex flex-col items-center justify-between p-5 sm:p-6 bg-white dark:bg-slate-900 hover:bg-orange-50/40 dark:hover:bg-slate-800/70 rounded-2xl border-2 border-slate-200 dark:border-slate-800 hover:border-orange-500 dark:hover:border-orange-500 transition-all duration-200 hover:-translate-y-1 hover:shadow-md text-center cursor-pointer">
                                    <div class="flex flex-col items-center w-full">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-orange-100 dark:bg-orange-950/60 text-orange-700 dark:text-orange-300 text-[11px] font-semibold mb-3">
                                            <i class="ph-bold ph-check"></i> แนะนำ
                                        </span>
                                        <div class="w-14 h-14 bg-orange-600 text-white rounded-2xl flex items-center justify-center mb-3 shadow-xs">
                                            <i class="ph-bold ph-student text-2xl"></i>
                                        </div>
                                        <span class="font-bold text-base sm:text-lg text-slate-900 dark:text-white leading-tight">
                                            สำหรับนักศึกษา DIGIT
                                        </span>
                                        <span class="text-slate-500 dark:text-slate-400 font-normal text-xs sm:text-sm leading-relaxed mt-1.5">
                                            กรอกรหัสนักศึกษาเพื่อลงทะเบียนเข้าร่วมกิจกรรมได้ทันที
                                        </span>
                                    </div>
                                    <div class="w-full pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-center gap-1.5 text-xs font-semibold text-orange-600 dark:text-orange-400 group-hover:gap-2.5 transition-all">
                                        <span>กดเพื่อลงทะเบียน</span>
                                        <i class="ph-bold ph-arrow-right"></i>
                                    </div>
                                </button>

                                <!-- Option 2: External / Walk-in (Indigo Solid Accent) -->
                                <button type="button" onclick="openWalkinCheckin()"
                                    class="group relative w-full flex flex-col items-center justify-between p-5 sm:p-6 bg-white dark:bg-slate-900 hover:bg-indigo-50/40 dark:hover:bg-slate-800/70 rounded-2xl border-2 border-slate-200 dark:border-slate-800 hover:border-indigo-600 dark:hover:border-indigo-500 transition-all duration-200 hover:-translate-y-1 hover:shadow-md text-center cursor-pointer">
                                    <div class="flex flex-col items-center w-full">
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-indigo-100 dark:bg-indigo-950/60 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold mb-3">
                                            บุคคลภายนอก / ต่างคณะ
                                        </span>
                                        <div class="w-14 h-14 bg-indigo-600 text-white rounded-2xl flex items-center justify-center mb-3 shadow-xs">
                                            <i class="ph-bold ph-users text-2xl"></i>
                                        </div>
                                        <span class="font-bold text-base sm:text-lg text-slate-900 dark:text-white leading-tight">
                                            สำหรับบุคคลภายนอก / คนนอก
                                        </span>
                                        <span class="text-slate-500 dark:text-slate-400 font-normal text-xs sm:text-sm leading-relaxed mt-1.5">
                                            นักศึกษาต่างคณะ หรือบุคคลทั่วไป กรอกข้อมูลลงทะเบียนที่นี่
                                        </span>
                                    </div>
                                    <div class="w-full pt-4 mt-4 border-t border-slate-100 dark:border-slate-800 flex items-center justify-center gap-1.5 text-xs font-semibold text-indigo-600 dark:text-indigo-400 group-hover:gap-2.5 transition-all">
                                        <span>กดเพื่อกรอกข้อมูล</span>
                                        <i class="ph-bold ph-arrow-right"></i>
                                    </div>
                                </button>
                            </div>
                            <?php endif; ?>

                            <!-- DIGIT Student Inline Form (Solid Orange Accent) -->
                            <div id="studentCheckinSection" class="space-y-5" style="display: <?= $is_allow_external ? 'none' : 'block' ?>;">
                                <div class="bg-orange-50 dark:bg-orange-950/30 border border-orange-200 dark:border-orange-800/50 rounded-2xl p-5 text-center">
                                    <div class="w-12 h-12 bg-orange-600 text-white rounded-xl flex items-center justify-center mx-auto mb-2.5 shadow-xs">
                                        <i class="ph-bold ph-student text-2xl"></i>
                                    </div>
                                    <h3 class="text-base sm:text-lg font-bold text-slate-900 dark:text-white tracking-tight">
                                        เช็กชื่อกิจกรรม (นักศึกษา DIGIT)
                                    </h3>
                                    <p class="text-slate-600 dark:text-slate-400 font-normal text-xs sm:text-sm mt-0.5">
                                        กรอกรหัสนักศึกษาเพื่อตรวจสอบข้อมูลและลงเวลาเข้าร่วมกิจกรรม
                                    </p>
                                    <?php if (!empty($activity['target_majors'])): ?>
                                        <div class="mt-2.5 inline-flex items-center gap-1.5 px-3 py-1 bg-white dark:bg-slate-900 border border-orange-200 dark:border-orange-800 text-orange-800 dark:text-orange-300 text-xs font-semibold rounded-full shadow-2xs">
                                            <i class="ph-bold ph-graduation-cap text-orange-600 dark:text-orange-400"></i>
                                            <span>เฉพาะสาขาวิชา: <?= htmlspecialchars($activity['target_majors']) ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <form id="studentCheckinForm" onsubmit="handleStudentFormSubmit(event)" class="space-y-4">
                                    <div>
                                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-2 ml-1">
                                            รหัสนักศึกษา <span class="text-orange-600">*</span>
                                        </label>
                                        <div class="relative group">
                                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-orange-600 transition-colors">
                                                <i class="ph-bold ph-identification-card text-xl"></i>
                                            </div>
                                            <input type="text" id="internal_student_id" name="student_id" required inputmode="numeric" maxlength="15"
                                                class="block w-full pl-12 pr-4 py-3.5 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-orange-500/10 focus:border-orange-500 focus:outline-none transition-all font-mono text-slate-900 dark:text-white text-base sm:text-lg tracking-wider placeholder:text-slate-400 placeholder:font-normal placeholder:tracking-normal hover:border-slate-300 dark:hover:border-slate-700"
                                                placeholder="เช่น 661463001"
                                                value="<?= htmlspecialchars($student_id) ?>">
                                        </div>
                                    </div>

                                    <button type="submit" id="submitStudentCheckinBtn"
                                        class="w-full flex items-center justify-center gap-2 py-3.5 text-white font-semibold text-base rounded-xl shadow-xs bg-orange-600 hover:bg-orange-700 active:bg-orange-800 transition-colors cursor-pointer">
                                        <i class="ph-bold ph-check-circle text-2xl"></i>
                                        <span>ตรวจสอบข้อมูลและลงทะเบียน</span>
                                    </button>

                                    <?php if ($is_allow_external): ?>
                                    <button type="button" onclick="backToSelection()"
                                        class="w-full py-2.5 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                        <i class="ph-bold ph-arrow-left"></i>
                                        <span>ย้อนกลับไปเลือกประเภทผู้เข้าร่วม</span>
                                    </button>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <?php if ($is_allow_external): ?>
                            <!-- External / Walk-in Registration Form (Supports Other-Faculty CRRU Students & General Public) -->
                            <form id="walkinForm" class="space-y-5" style="display: none;" onsubmit="handleWalkin(event)">
                                <input type="hidden" name="activity_id" value="<?= htmlspecialchars($activity_id) ?>">
                                <input type="hidden" name="external_type" id="walkin_external_type" value="other_faculty">

                                <div class="bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-800/50 rounded-2xl p-4 text-center mb-4">
                                    <div class="w-11 h-11 bg-indigo-600 text-white rounded-xl flex items-center justify-center mx-auto mb-2 shadow-xs">
                                        <i class="ph-bold ph-users text-xl"></i>
                                    </div>
                                    <h3 class="text-base font-bold text-slate-900 dark:text-white tracking-tight">
                                        ลงทะเบียนบุคคลภายนอก / ต่างคณะ
                                    </h3>
                                    <p class="text-slate-600 dark:text-slate-400 font-normal text-xs mt-0.5">
                                        เลือกประเภทผู้เข้าร่วมและกรอกข้อมูลให้ครบถ้วน
                                    </p>
                                </div>

                                <!-- External Sub-type Switcher -->
                                <div class="grid grid-cols-2 gap-2 p-1.5 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                                    <button type="button" id="extTypeBtnOther" onclick="setWalkinExternalType('other_faculty')"
                                        class="py-2.5 px-3 rounded-lg text-xs sm:text-sm font-semibold bg-indigo-600 text-white shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5">
                                        <i class="ph-bold ph-graduation-cap text-base"></i>
                                        <span>นศ. ต่างคณะ มร.ชร.</span>
                                    </button>
                                    <button type="button" id="extTypeBtnGeneral" onclick="setWalkinExternalType('general')"
                                        class="py-2.5 px-3 rounded-lg text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-slate-700 transition-all cursor-pointer flex items-center justify-center gap-1.5">
                                        <i class="ph-bold ph-globe-hemisphere-east text-base"></i>
                                        <span>บุคคลทั่วไป / หน่วยงาน</span>
                                    </button>
                                </div>

                                <div>
                                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                        ชื่อ - นามสกุล <span class="text-indigo-600">*</span>
                                    </label>
                                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                        <input type="text" name="first_name" required
                                            class="block w-full px-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base placeholder:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700"
                                            placeholder="ชื่อ (เช่น นายสมชาย)">
                                        <input type="text" name="last_name" required
                                            class="block w-full px-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base placeholder:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700"
                                            placeholder="นามสกุล">
                                    </div>
                                </div>

                                <!-- Fields for Other Faculty CRRU Students -->
                                <div id="walkin-other-faculty-fields" class="space-y-4">
                                    <div>
                                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                            คณะ <span class="text-indigo-600">*</span>
                                        </label>
                                        <div class="relative">
                                            <select id="walkin_faculty_select" name="faculty" required onchange="toggleWalkinCustomOrg()"
                                                class="block w-full px-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base appearance-none hover:border-slate-300 dark:hover:border-slate-700 cursor-pointer">
                                                <option value="" disabled selected>-- กรุณาเลือกคณะ --</option>
                                                <option value="คณะวิทยาศาสตร์และเทคโนโลยี">คณะวิทยาศาสตร์และเทคโนโลยี</option>
                                                <option value="คณะเทคโนโลยีอุตสาหกรรม">คณะเทคโนโลยีอุตสาหกรรม</option>
                                                <option value="วิทยาลัยการแพทย์พื้นบ้านและการแพทย์ทางเลือก">วิทยาลัยการแพทย์พื้นบ้านและการแพทย์ทางเลือก</option>
                                                <option value="คณะสาธารณสุขศาสตร์">คณะสาธารณสุขศาสตร์</option>
                                                <option value="คณะพยาบาลศาสตร์">คณะพยาบาลศาสตร์</option>
                                                <option value="คณะครุศาสตร์">คณะครุศาสตร์</option>
                                                <option value="คณะมนุษยศาสตร์และสังคมศาสตร์">คณะมนุษยศาสตร์และสังคมศาสตร์</option>
                                                <option value="คณะวิทยาการจัดการ">คณะวิทยาการจัดการ</option>
                                                <option value="คณะการท่องเที่ยวและการโรงแรม">คณะการท่องเที่ยวและการโรงแรม</option>
                                                <option value="คณะบัญชี">คณะบัญชี</option>
                                                <option value="คณะสังคมศาสตร์">คณะสังคมศาสตร์</option>
                                                <option value="คณะนิติศาสตร์">คณะนิติศาสตร์</option>
                                                <option value="คณะรัฐศาสตร์และรัฐประศาสนศาสตร์">คณะรัฐศาสตร์และรัฐประศาสนศาสตร์</option>
                                                <option value="อื่นๆ">อื่นๆ (ระบุหน่วยงาน/คณะเอง)</option>
                                            </select>
                                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                                                <i class="ph-bold ph-caret-down text-lg"></i>
                                            </div>
                                        </div>
                                    </div>

                                    <div>
                                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                            สาขาวิชา <span class="text-indigo-600">*</span>
                                        </label>
                                        <input type="text" id="walkin_major_input" name="major" required
                                            class="block w-full px-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base placeholder:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700"
                                            placeholder="เช่น การจัดการ, นิติศาสตร์">
                                    </div>

                                    <div>
                                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                            รหัสนักศึกษา <span class="text-indigo-600">*</span>
                                        </label>
                                        <div class="relative group">
                                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                                                <i class="ph-bold ph-identification-card text-xl"></i>
                                            </div>
                                            <input type="text" id="walkin_student_id_input" name="student_id" required maxlength="20"
                                                class="block w-full pl-12 pr-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base tracking-wider placeholder:text-slate-400 placeholder:tracking-normal hover:border-slate-300 dark:hover:border-slate-700"
                                                placeholder="กรอกรหัสนักศึกษา">
                                        </div>
                                    </div>
                                </div>

                                <!-- Organization Field (for General Public OR Custom Faculty) -->
                                <div id="walkin-general-org-field" class="hidden">
                                    <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                        หน่วยงาน / สังกัด / สถานศึกษา <span class="text-slate-400 font-normal text-xs">(เว้นว่างได้หากเป็นบุคคลทั่วไป)</span>
                                    </label>
                                    <input type="text" id="walkin_organization_input" name="organization" maxlength="150"
                                        class="block w-full px-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base placeholder:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700"
                                        placeholder="เช่น บุคคลทั่วไป, โรงเรียน..., บริษัท...">
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                            เลขประจำตัวประชาชน (13 หลัก) <span class="text-indigo-600">*</span>
                                        </label>
                                        <div class="relative group">
                                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                                                <i class="ph-bold ph-user-focus text-xl"></i>
                                            </div>
                                            <input type="text" name="cid" required pattern="[0-9]{13}" maxlength="13" inputmode="numeric"
                                                class="block w-full pl-12 pr-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base font-mono tracking-widest placeholder:text-slate-400 placeholder:tracking-normal hover:border-slate-300 dark:hover:border-slate-700"
                                                placeholder="เลข 13 หลัก">
                                        </div>
                                    </div>
                                    <div>
                                        <label class="block text-xs sm:text-sm font-semibold text-slate-700 dark:text-slate-300 mb-1.5 ml-1">
                                            เบอร์โทรศัพท์ <span class="text-slate-400 font-normal text-xs">(ไม่บังคับ)</span>
                                        </label>
                                        <div class="relative group">
                                            <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none text-slate-400 group-focus-within:text-indigo-600 transition-colors">
                                                <i class="ph-bold ph-phone text-xl"></i>
                                            </div>
                                            <input type="tel" name="phone" maxlength="20"
                                                class="block w-full pl-12 pr-4 py-3 bg-white dark:bg-slate-950 border-2 border-slate-200 dark:border-slate-800 rounded-xl shadow-xs focus:ring-4 focus:ring-indigo-500/10 focus:border-indigo-600 focus:outline-none transition-all text-slate-900 dark:text-white text-sm sm:text-base placeholder:text-slate-400 hover:border-slate-300 dark:hover:border-slate-700"
                                                placeholder="08X-XXX-XXXX">
                                        </div>
                                    </div>
                                </div>

                                <div class="p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/40 border border-slate-200 dark:border-slate-800">
                                    <label class="flex items-start gap-3 cursor-pointer group">
                                        <div class="relative flex items-center justify-center shrink-0 mt-0.5">
                                            <input type="checkbox" name="walkin_pdpa" required class="peer sr-only walkin-pdpa-cb">
                                            <div class="w-5 h-5 bg-white dark:bg-slate-900 border-2 border-slate-300 dark:border-slate-700 rounded-md peer-checked:bg-indigo-600 peer-checked:border-indigo-600 transition-colors flex items-center justify-center">
                                                <i class="ph-bold ph-check text-white text-xs opacity-0 transition-opacity"></i>
                                            </div>
                                        </div>
                                        <div class="text-xs text-slate-600 dark:text-slate-400 leading-relaxed font-normal">
                                            ข้าพเจ้ายินยอมให้จัดเก็บข้อมูลส่วนบุคคล (ชื่อ-นามสกุล เลขประจำตัวประชาชน และข้อมูลอื่นๆ ที่เกี่ยวข้อง) เพื่อวัตถุประสงค์ในการลงทะเบียนเข้าร่วมกิจกรรม ตามพ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)
                                        </div>
                                    </label>
                                </div>

                                <?php if (!empty($activity['lat']) && !empty($activity['lng'])): ?>
                                    <div id="gps-status-container-walkin" class="text-left">
                                        <div class="lp-subcard border-dashed rounded-2xl p-4 text-center">
                                            <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                                            <p class="text-xs lp-text-muted">กำลังเตรียมตรวจสอบพิกัดสถานที่ (GPS)...</p>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <button type="submit" id="submitWalkinBtn"
                                    class="w-full flex items-center justify-center gap-2 py-3.5 text-white font-semibold text-base rounded-xl shadow-xs bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 transition-colors cursor-pointer">
                                    <i class="ph-bold ph-check-circle text-2xl"></i>
                                    <span>ลงทะเบียนและบันทึกข้อมูล</span>
                                </button>

                                <button type="button" onclick="backToSelection()"
                                    class="w-full py-2.5 text-slate-500 dark:text-slate-400 hover:text-slate-800 dark:hover:text-slate-200 font-medium text-xs sm:text-sm flex items-center justify-center gap-1.5 transition-colors cursor-pointer">
                                    <i class="ph-bold ph-arrow-left"></i>
                                    <span>ย้อนกลับไปเลือกประเภทผู้เข้าร่วม</span>
                                </button>
                            </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>

                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="assets/js/avatarGenerator.js"></script>

<script>
    // Global activity & GPS variables from PHP
    const actId = <?= json_encode($activity['id'] ?? '') ?>;
    const actTitle = <?= json_encode($activity['title'] ?? 'กิจกรรม') ?>;
    const actDate = <?= json_encode($activity['date'] ?? '') ?>;
    const actEndDate = <?= json_encode($activity['end_date'] ?? '') ?>;
    let actLat = <?= json_encode($activity['lat'] ?? null) ?>;
    let actLng = <?= json_encode($activity['lng'] ?? null) ?>;
    let actRadius = <?= json_encode($activity['radius'] ?? 500) ?>;
    let _activeWalkinGpsTask = null;
    let _activeInternalGpsTask = null;
    const actEvalEnabled = <?= json_encode($activity['eval_enabled'] ?? '1') ?>;
    const actTargetMajors = <?= json_encode($activity['target_majors'] ?? '') ?>;
    const actAllowExternal = <?= $is_allow_external ? 'true' : 'false' ?>;
    const loggedInStudentId = <?= json_encode($student_id ?? '') ?>;
    const loggedInStudentName = <?= json_encode($student_name ?? '') ?>;
    const loggedInStudentMajor = <?= json_encode($student_major ?? '') ?>;
    const loggedInStudentProgramType = <?= json_encode($student_program_type ?? '') ?>;
    const activityTitle = actTitle;
    window.DIGIT_CURRENT_ACTIVITY = {
        id: actId,
        title: actTitle,
        location: <?= json_encode($activity['location'] ?? 'มหาวิทยาลัยราชภัฏเชียงราย') ?>,
        hours: <?= json_encode($activity['hours'] ?? 3) ?>,
        points: <?= json_encode($activity['points'] ?? 0) ?>,
        status: <?= json_encode($activity['status'] ?? 'open') ?>
    };
    let userLat = null;
    let userLng = null;
    let userAccuracy = null;
    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
             .replace(/&/g, "&amp;")
             .replace(/</g, "&lt;")
             .replace(/>/g, "&gt;")
             .replace(/"/g, "&quot;")
             .replace(/'/g, "&#039;");
    }

</script>

<script>
    function formatThaiDate(dateStr, endDateStr) {
        if (!dateStr || !dateStr.includes('-')) return dateStr;
        const parts = dateStr.trim().split('-');
        if (parts.length === 3) {
            const year = parseInt(parts[0]) + 543;
            const month = parseInt(parts[1]);
            const day = parseInt(parts[2]);
            const thaiMonths = [
                '', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
                'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
            ];
            const startFormatted = `${day} ${thaiMonths[month]} ${year}`;
            if (endDateStr && endDateStr.includes('-') && endDateStr !== dateStr && endDateStr !== '0000-00-00') {
                const endParts = endDateStr.trim().split('-');
                if (endParts.length === 3) {
                    const endYear = parseInt(endParts[0]) + 543;
                    const endMonth = parseInt(endParts[1]);
                    const endDay = parseInt(endParts[2]);
                    if (year === endYear && month === endMonth) {
                        return `${day} - ${endDay} ${thaiMonths[month]} ${year}`;
                    } else if (year === endYear) {
                        return `${day} ${thaiMonths[month]} - ${endDay} ${thaiMonths[endMonth]} ${year}`;
                    } else {
                        return `${day} ${thaiMonths[month]} ${year} - ${endDay} ${thaiMonths[endMonth]} ${endYear}`;
                    }
                }
            }
            return startFormatted;
        }
        return dateStr;
    }

    function openStudentCheckin() {
        const sel = document.getElementById('selection-buttons');
        if (sel) sel.style.display = 'none';
        const walkin = document.getElementById('walkinForm');
        if (walkin) walkin.style.display = 'none';
        const sec = document.getElementById('studentCheckinSection');
        if (sec) {
            sec.style.display = 'block';
            const input = document.getElementById('internal_student_id');
            if (input) {
                const saved = localStorage.getItem('digit_last_student_id');
                if (saved && !input.value) {
                    input.value = saved;
                }
                setTimeout(() => {
                    input.focus();
                    input.scrollIntoView({ behavior: 'smooth', block: 'center' });
                }, 100);
            }
        }
    }

    function requestWalkinLocation(isManualRetry = false) {
        if (!hasCoordinateValue(actLat) || !hasCoordinateValue(actLng)) return;
        if (_activeWalkinGpsTask && typeof _activeWalkinGpsTask.cancel === 'function') {
            _activeWalkinGpsTask.cancel();
            _activeWalkinGpsTask = null;
        }
        const statusContainer = document.getElementById('gps-status-container-walkin');
        const submitBtn = document.getElementById('submitWalkinBtn');
        const defaultBtnClass = 'w-full flex items-center justify-center gap-2 py-3.5 text-white font-semibold text-base rounded-xl shadow-xs bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 transition-colors cursor-pointer';
        const defaultBtnHtml = '<i class="ph-bold ph-check-circle text-2xl"></i><span>ลงทะเบียนและบันทึกข้อมูล</span>';

        const setWalkinSubmitState = (canSubmit, checkResult, isRefining = false) => {
            if (!submitBtn) return;
            if (canSubmit) {
                submitBtn.disabled = false;
                submitBtn.className = defaultBtnClass;
                submitBtn.innerHTML = defaultBtnHtml;
            } else if (isRefining) {
                submitBtn.disabled = true;
                submitBtn.className = 'w-full flex items-center justify-center gap-2 py-3.5 px-4 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-not-allowed';
                submitBtn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-lg shrink-0"></i><span>กำลังปรับความแม่นยำสัญญาณ GPS...</span>';
            } else if (checkResult && checkResult.hasFix) {
                const distFmt = typeof formatDistanceMetrics === 'function'
                    ? formatDistanceMetrics(checkResult.distRounded).full
                    : `${checkResult.distRounded} ม.`;
                submitBtn.disabled = true;
                submitBtn.className = 'w-full flex items-center justify-center gap-2 py-3.5 px-4 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-not-allowed';
                submitBtn.innerHTML = `<i class="ph-bold ph-lock-simple text-lg shrink-0"></i><span>ลงเวลาไม่ได้ • อยู่นอกพิกัด (${distFmt})</span>`;
            } else {
                submitBtn.disabled = true;
                submitBtn.className = defaultBtnClass + ' opacity-60 cursor-not-allowed';
                submitBtn.innerHTML = '<i class="ph-bold ph-map-pin-line text-xl"></i><span>กรุณายืนยันพิกัด GPS ก่อนลงทะเบียน</span>';
            }
        };

        window._retryCheckinGps = () => {
            if (statusContainer) {
                statusContainer.innerHTML = `
                    <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                        <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                        <p class="text-xs lp-text-muted">กำลังจับสัญญาณดาวเทียม GPS ใหม่...</p>
                    </div>
                `;
            }
            requestWalkinLocation(true);
        };

        if (!navigator.geolocation) {
            if (statusContainer) statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, actRadius, '', { errorReason: 'unsupported' });
            setWalkinSubmitState(false, null, false);
            return;
        }

        if (!isManualRetry && userLat !== null && userLng !== null && Number(userAccuracy) > 0 && Number(userAccuracy) <= 150) {
            const existingCheck = evaluateGpsCheckinRadius(actLat, actLng, { lat: userLat, lng: userLng, accuracy: userAccuracy }, actRadius);
            if (existingCheck.allowed) {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(true, 'gps', userAccuracy, existingCheck.distRounded, existingCheck.allowedRadius, formatGpsTimeLabel(), {
                        usedAccuracyBuffer: existingCheck.usedAccuracyBuffer,
                        accuracyBuffer: existingCheck.accuracyBuffer
                    });
                }
                setWalkinSubmitState(true, null, false);
                return;
            }
        }

        setWalkinSubmitState(false, null, true);
        if (statusContainer && !isManualRetry) {
            statusContainer.innerHTML = `
                <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                    <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                    <p class="text-xs lp-text-muted">กำลังจับสัญญาณดาวเทียม GPS...</p>
                </div>
            `;
        }

        const applyWalkinCoords = (coords, isRefining) => {
            userLat = coords.lat;
            userLng = coords.lng;
            userAccuracy = coords.accuracy;
            const timeLabel = formatGpsTimeLabel(coords.ts);
            const check = evaluateGpsCheckinRadius(actLat, actLng, { lat: userLat, lng: userLng, accuracy: userAccuracy }, actRadius);
            if (!check.requiresGps || check.allowed) {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(true, 'gps', userAccuracy, check.distRounded, check.allowedRadius, timeLabel, {
                        usedAccuracyBuffer: check.usedAccuracyBuffer,
                        accuracyBuffer: check.accuracyBuffer
                    });
                }
                setWalkinSubmitState(true, null, false);
            } else if (isRefining) {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(false, 'gps', userAccuracy, check.distRounded, check.allowedRadius, timeLabel, {
                        isRefining: true
                    });
                }
                setWalkinSubmitState(false, check, true);
            } else {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(false, 'gps', userAccuracy, check.distRounded, check.allowedRadius, timeLabel, {
                        isRefining: false
                    });
                }
                setWalkinSubmitState(false, check, false);
                if (isManualRetry) showOutsideRadiusAlert(check, true);
            }
        };

        _activeWalkinGpsTask = acquireBestCheckinPosition({
            targetLat: actLat,
            targetLng: actLng,
            targetRadius: actRadius,
            isManualRetry,
            onProgress: (coords) => applyWalkinCoords(coords, true),
            onComplete: (coords) => {
                _activeWalkinGpsTask = null;
                applyWalkinCoords(coords, false);
            },
            onError: (errInfo) => {
                _activeWalkinGpsTask = null;
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, actRadius, '', {
                        errorReason: errInfo && errInfo.reason
                    });
                }
                setWalkinSubmitState(false, null, false);
            }
        });
    }

    function setWalkinExternalType(type) {
        const mode = type === 'general' ? 'general' : 'other_faculty';
        const hiddenType = document.getElementById('walkin_external_type');
        if (hiddenType) hiddenType.value = mode;

        const btnOther = document.getElementById('extTypeBtnOther');
        const btnGen = document.getElementById('extTypeBtnGeneral');
        const otherFields = document.getElementById('walkin-other-faculty-fields');
        const orgField = document.getElementById('walkin-general-org-field');
        const facSelect = document.getElementById('walkin_faculty_select');
        const majorInput = document.getElementById('walkin_major_input');
        const sidInput = document.getElementById('walkin_student_id_input');

        const activeCls = 'py-2.5 px-3 rounded-lg text-xs sm:text-sm font-semibold bg-indigo-600 text-white shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5';
        const idleCls = 'py-2.5 px-3 rounded-lg text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-slate-700 transition-all cursor-pointer flex items-center justify-center gap-1.5';

        if (mode === 'general') {
            if (btnOther) btnOther.className = idleCls;
            if (btnGen) btnGen.className = activeCls;
            if (otherFields) otherFields.classList.add('hidden');
            if (orgField) orgField.classList.remove('hidden');
            if (facSelect) { facSelect.required = false; facSelect.disabled = true; }
            if (majorInput) { majorInput.required = false; majorInput.disabled = true; }
            if (sidInput) { sidInput.required = false; sidInput.disabled = true; }
        } else {
            if (btnOther) btnOther.className = activeCls;
            if (btnGen) btnGen.className = idleCls;
            if (otherFields) otherFields.classList.remove('hidden');
            if (facSelect) { facSelect.disabled = false; facSelect.required = true; }
            if (majorInput) { majorInput.disabled = false; majorInput.required = true; }
            if (sidInput) { sidInput.disabled = false; sidInput.required = true; }
            toggleWalkinCustomOrg();
        }
    }

    function toggleWalkinCustomOrg() {
        const mode = document.getElementById('walkin_external_type')?.value || 'other_faculty';
        const facSelect = document.getElementById('walkin_faculty_select');
        const orgField = document.getElementById('walkin-general-org-field');
        if (!orgField) return;
        if (mode === 'general' || (facSelect && facSelect.value === 'อื่นๆ')) {
            orgField.classList.remove('hidden');
        } else {
            orgField.classList.add('hidden');
        }
    }

    function openWalkinCheckin(prefillId = '') {
        if (!actAllowExternal) {
            Swal.fire({
                icon: 'info',
                title: 'เฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล',
                text: 'กิจกรรมนี้ไม่ได้เปิดรับบุคคลภายนอก',
                confirmButtonColor: '#ea580c'
            });
            openStudentCheckin();
            return;
        }
        const sel = document.getElementById('selection-buttons');
        if (sel) sel.style.display = 'none';
        const sec = document.getElementById('studentCheckinSection');
        if (sec) sec.style.display = 'none';
        const walkin = document.getElementById('walkinForm');
        if (walkin) {
            if (prefillId) {
                setWalkinExternalType('other_faculty');
                const walkinIdInput = walkin.querySelector('input[name="student_id"]');
                if (walkinIdInput && !walkinIdInput.value) {
                    walkinIdInput.value = prefillId;
                }
            }
            walkin.style.display = 'block';
            setTimeout(() => {
                walkin.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }, 100);
        }
        if (hasCoordinateValue(actLat) && hasCoordinateValue(actLng)) {
            requestWalkinLocation(false);
        }
    }

    function backToSelection() {
        if (!actAllowExternal) {
            openStudentCheckin();
            return;
        }
        const sec = document.getElementById('studentCheckinSection');
        if (sec) sec.style.display = 'none';
        const walkin = document.getElementById('walkinForm');
        if (walkin) walkin.style.display = 'none';
        const sel = document.getElementById('selection-buttons');
        if (sel) {
            sel.style.display = 'grid';
            sel.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    }

    function handleStudentFormSubmit(e) {
        e.preventDefault();
        const input = document.getElementById('internal_student_id');
        const sid = input ? input.value.trim() : '';
        if (!sid) {
            Swal.fire({
                icon: 'warning',
                title: 'กรุณากรอกรหัสนักศึกษา',
                confirmButtonColor: '#ea580c'
            });
            return;
        }
        localStorage.setItem('digit_last_student_id', sid);
        registerActivity(actId, actTitle, actDate, actLat, actLng, actRadius, actEvalEnabled, actEndDate, actTargetMajors, sid);
    }

    document.addEventListener('DOMContentLoaded', () => {
        const urlParams = new URLSearchParams(window.location.search);
        const sidParam = (urlParams.get('sid') || '').trim();
        const notFoundParam = urlParams.get('not_found') === '1';
        const modeParam = (urlParams.get('mode') || '').trim().toLowerCase();

        if (modeParam === 'external' || modeParam === 'walkin') {
            if (actAllowExternal) {
                openWalkinCheckin(sidParam);
            } else {
                openStudentCheckin();
            }
            return;
        }

        if (notFoundParam) {
            if (sidParam) {
                const input = document.getElementById('internal_student_id');
                if (input) input.value = sidParam;
            }
            if (typeof Swal !== 'undefined') {
                if (actAllowExternal) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ไม่พบข้อมูลนักศึกษา',
                        html: `<p class="text-sm text-slate-600 dark:text-slate-300 mb-2">ไม่พบรหัสนักศึกษา <b>${escapeHtml(sidParam || '-')}</b> ในระบบคณะเทคโนโลยีดิจิทัล</p><p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">หากท่านเป็นบุคคลภายนอกหรือนักศึกษาต่างคณะ สามารถลงทะเบียนบุคคลภายนอกได้ทันทีครับ</p>`,
                        showCancelButton: true,
                        confirmButtonText: 'ลงทะเบียนบุคคลภายนอก',
                        cancelButtonText: 'ลองรหัสอื่น',
                        confirmButtonColor: '#4f46e5',
                        cancelButtonColor: '#ea580c'
                    }).then((r) => {
                        if (r.isConfirmed) {
                            openWalkinCheckin(sidParam);
                        } else {
                            openStudentCheckin();
                        }
                    });
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ไม่พบข้อมูลนักศึกษา',
                        html: `<p class="text-sm text-slate-600 dark:text-slate-300 mb-2">ไม่พบรหัสนักศึกษา <b>${escapeHtml(sidParam || '-')}</b> ในระบบคณะเทคโนโลยีดิจิทัล</p><p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">กิจกรรมนี้เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล กรุณาตรวจสอบรหัสนักศึกษาอีกครั้ง</p>`,
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ea580c'
                    }).then(() => openStudentCheckin());
                }
            } else if (actAllowExternal) {
                openWalkinCheckin(sidParam);
            } else {
                openStudentCheckin();
            }
            return;
        }

        if (sidParam || !actAllowExternal) {
            openStudentCheckin();
        }
    });

    async function registerActivity(id, title, date, actLat, actLng, actRadius = 500, evalEnabled = '1', endDate = '', targetMajors = '', directSid = '') {
        const quotes = [
            "การเรียนรู้ไม่มีที่สิ้นสุด",
            "ความพยายามอยู่ที่ไหน ความสำเร็จอยู่ที่นั่น",
            "ลงมือทำวันนี้ ดีกว่ารอพรุ่งนี้",
            "ทุกความสำเร็จ เริ่มต้นจากการลงมือทำ",
            "อนาคตที่ดี สร้างได้ด้วยตัวเราเอง"
        ];
        const randomQuote = quotes[Math.floor(Math.random() * quotes.length)];
        const formattedDateDisplay = typeof formatThaiDate === 'function' ? formatThaiDate(date, endDate) : date;

        async function verifyStudentWithBackend(sid) {
            try {
                const fd = new FormData();
                fd.append('action', 'getStudentData');
                fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                fd.append('student_id', sid);

                const res = await fetch('api/index.php', { method: 'POST', body: fd });
                const result = await res.json();
                if (!result.success || !result.data) {
                    if (result.code === 'student_not_found') {
                        if (actAllowExternal) {
                            Swal.fire({
                                icon: 'warning',
                                title: 'ไม่พบข้อมูลนักศึกษา',
                                html: `<p class="text-sm font-light text-slate-600 dark:text-slate-300 mb-2">ไม่พบรหัสนักศึกษา <b>${escapeHtml(sid)}</b> ในระบบคณะเทคโนโลยีดิจิทัล</p><p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">หากท่านเป็นบุคคลภายนอกหรือนักศึกษาต่างคณะ สามารถลงทะเบียนผ่านเมนูบุคคลภายนอกได้ครับ</p>`,
                                showCancelButton: true,
                                confirmButtonText: 'ลงทะเบียนบุคคลภายนอก',
                                cancelButtonText: 'ลองรหัสอื่น',
                                confirmButtonColor: '#4f46e5',
                                cancelButtonColor: '#64748b'
                            }).then((r) => {
                                if (r.isConfirmed) {
                                    openWalkinCheckin(sid);
                                } else {
                                    openStudentCheckin();
                                }
                            });
                        } else {
                            Swal.fire({
                                icon: 'warning',
                                title: 'ไม่พบข้อมูลนักศึกษา',
                                html: `<p class="text-sm font-light text-slate-600 dark:text-slate-300 mb-2">ไม่พบรหัสนักศึกษา <b>${escapeHtml(sid)}</b> ในระบบคณะเทคโนโลยีดิจิทัล</p><p class="text-xs text-slate-500 dark:text-slate-400 leading-relaxed">กิจกรรมนี้เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล กรุณาตรวจสอบรหัสนักศึกษาอีกครั้ง</p>`,
                                confirmButtonText: 'ตกลง',
                                confirmButtonColor: '#ea580c'
                            });
                        }
                        return null;
                    }
                    Swal.fire({
                        icon: 'error',
                        title: 'ข้อผิดพลาด',
                        text: result.message || 'ไม่พบข้อมูลนักศึกษารหัสนี้ในระบบ',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ef4444'
                    });
                    return null;
                }

                const canonicalStudentId = result.data.student?.id || result.data.student_id || sid;
                const fdStatus = new FormData();
                fdStatus.append('action', 'getCheckinStatus');
                fdStatus.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                fdStatus.append('activity_id', id);
                fdStatus.append('student_id', canonicalStudentId);

                const statusRes = await fetch('api/index.php', { method: 'POST', body: fdStatus });
                const statusResult = await statusRes.json();
                if (!statusResult.success) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ยังไม่สามารถเช็กชื่อได้',
                        text: statusResult.message || 'กิจกรรมยังไม่เปิดให้เช็กชื่อ',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ea580c'
                    });
                    return null;
                }
                const statusData = statusResult.data || {};

                if (statusData.has_checked_in) {
                    const savedSlip = localStorage.getItem('digit_slip_' + id);
                    if (savedSlip) {
                        try {
                            const parsed = JSON.parse(savedSlip);
                            if (parsed.student_id === canonicalStudentId) {
                                showDigitalSlipModal(parsed);
                                return null;
                            }
                        } catch(e) {}
                    }
                    Swal.fire({
                        icon: 'info',
                        title: 'ลงทะเบียนไปแล้ว',
                        text: 'คุณได้ลงทะเบียนเข้าร่วมกิจกรรมนี้เรียบร้อยแล้ว ไม่สามารถลงทะเบียนซ้ำได้',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ea580c'
                    });
                    return null;
                }

                if (statusData.has_evaluated) {
                    Swal.fire({
                        icon: 'info',
                        title: 'ทำแบบประเมินแล้ว',
                        text: 'คุณได้ทำแบบประเมินกิจกรรมนี้เรียบร้อยแล้ว',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ea580c'
                    });
                    return null;
                }

                return {
                    ...result.data,
                    checkin_status: statusData
                };
            } catch (error) {
                Swal.fire({
                    icon: 'error',
                    title: 'การเชื่อมต่อผิดพลาด',
                    text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ (' + error.message + ')',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#ef4444'
                });
                return null;
            }
        }

        // Direct registration flow if student ID is already provided
        if (directSid && directSid.trim()) {
            Swal.fire({
                title: '<div class="text-lg font-light text-slate-800">กำลังตรวจสอบข้อมูลนักศึกษา...</div>',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            const stuData = await verifyStudentWithBackend(directSid.trim());
            if (stuData) {
                showConfirmModal(stuData, id, title, actLat, actLng, actRadius, evalEnabled);
            }
            return;
        }

        const htmlContent = `
            <div class="text-center p-2" style="font-family: 'Prompt', sans-serif;">
                <div class="w-20 h-20 bg-orange-600 text-white rounded-2xl flex items-center justify-center mx-auto mb-6 shadow-sm">
                    <svg class="w-10 h-10 text-white" fill="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                        <path d="M19 4h-1V2h-2v2H8V2H6v2H5c-1.11 0-1.99.9-1.99 2L3 20c0 1.1.89 2 2 2h14c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 16H5V10h14v10zm-3-7.53l-1.06-1.06-5.4 5.4-2.47-2.47-1.06 1.06 3.53 3.54 6.46-6.47z"/>
                    </svg>
                </div>
                
                <h2 class="text-2xl sm:text-3xl font-medium text-slate-800 mb-2">ลงทะเบียนกิจกรรม</h2>
                <p class="text-slate-500 font-light text-lg mb-4">${escapeHtml(title)}</p>
                ${targetMajors ? `
                <div class="inline-flex items-center gap-1.5 px-3 py-1 bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-medium rounded-full mb-4">
                    <i class="ph-bold ph-graduation-cap"></i>
                    <span>เฉพาะสาขา: ${escapeHtml(targetMajors)}</span>
                </div>
                ` : ''}
                
                <div class="inline-flex items-center gap-2 text-slate-600 font-light bg-slate-100 px-5 py-2.5 rounded-xl mb-8 border border-slate-200 dark:border-slate-600">
                    <svg class="w-5 h-5 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                    <span>${escapeHtml(formattedDateDisplay)}</span>
                </div>
                
                <div class="text-left space-y-3 px-1 sm:px-2">
                    <label class="block text-[14px] font-medium text-slate-700">ระบุรหัสนักศึกษา</label>
                    <div class="relative group">
                        <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none text-slate-400 group-focus-within:text-slate-600 transition-colors">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                        </div>
                        <input type="text" id="student_id_input" class="block w-full pl-14 pr-5 py-3.5 bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-slate-400 transition-all outline-none text-slate-700 text-lg placeholder:text-slate-300" placeholder="กรุณากรอกรหัสนักศึกษา">
                    </div>
                </div>
                
                <div class="mt-5 sm:mt-8 pt-5 border-t border-slate-200 text-center">
                    <p class="text-[15px] font-light text-slate-900 tracking-wide">" ${randomQuote} "</p>
                </div>
            </div>
        `;

        const result = await Swal.fire({
            html: htmlContent,
            width: '48rem',
            showCancelButton: false,
            showConfirmButton: true,
            confirmButtonText: '<div class="flex items-center justify-center gap-2"><svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path></svg><span class="text-base sm:text-lg font-medium tracking-wide">ค้นหาข้อมูล</span></div>',
            background: '#ffffff',
            customClass: {
                popup: 'rounded-2xl p-4 sm:p-8 shadow-xl border border-slate-200',
                confirmButton: 'px-10 mt-6 bg-orange-600 hover:bg-orange-700 text-white font-medium py-3.5 rounded-xl flex items-center justify-center shadow-sm border-0 transition-colors',
                validationMessage: 'bg-red-50 text-red-600 text-xs sm:text-sm rounded-xl p-4 mt-6 border border-red-200 shadow-sm flex items-center justify-center'
            },
            buttonsStyling: false,
            didOpen: () => {
                const input = document.getElementById('student_id_input');
                const saved = localStorage.getItem('digit_last_student_id');
                if (saved && !input.value) input.value = saved;
                input.focus();
                input.addEventListener('keypress', (e) => {
                    if (e.key === 'Enter') {
                        Swal.clickConfirm();
                    }
                });
            },
            preConfirm: async () => {
                const sid = document.getElementById('student_id_input').value.trim();
                if (!sid) {
                    Swal.showValidationMessage('กรุณากรอกรหัสนักศึกษา');
                    return false;
                }
                Swal.showLoading();
                const stuData = await verifyStudentWithBackend(sid);
                if (!stuData) return false;
                return stuData;
            }
        });

        if (result.isConfirmed && result.value) {
            showConfirmModal(result.value, id, title, actLat, actLng, actRadius, evalEnabled);
        }
    }

    function renderGPSStatus(isAllowed, type, accuracy, distance, allowedRadius, updatedLabel, extraOptions) {
        return renderCheckinGpsStatusCard(isAllowed, type, accuracy, distance, allowedRadius, updatedLabel, extraOptions);
    }

    function dismissGpsAlertToast() {
        const t = document.getElementById('digit-gps-alert-toast');
        if (t) t.remove();
    }

    function showConfirmModal(student, actId, title, actLat, actLng, actRadius = 500, evalEnabled = '1') {
        const resolvedGps = resolveActivityGpsParams(student, actLat, actLng, actRadius);
        const targetLat = resolvedGps.lat;
        const targetLng = resolvedGps.lng;
        const targetRadius = resolvedGps.radius;
        const requiresGps = resolvedGps.requiresGps;
        let activeGpsTask = null;
        const stopActiveGpsTask = () => {
            if (activeGpsTask && typeof activeGpsTask.cancel === 'function') {
                activeGpsTask.cancel();
            }
            activeGpsTask = null;
        };
        const initialGpsHtml = !requiresGps
            ? renderGPSStatus(true, 'no_gps')
            : `
            <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                <p class="text-xs lp-text-muted">กำลังจับสัญญาณดาวเทียม GPS...</p>
            </div>
        `;

        Swal.fire({
            html: buildConfirmIdentityModalHtml(student, title, initialGpsHtml),
            showConfirmButton: false,
            customClass: { popup: 'digit-ci-popup' },
            willClose: () => {
                stopActiveGpsTask();
                dismissGpsAlertToast();
            },
            didOpen: () => {
                const statusContainer = document.getElementById('gps-status-container');
                const submitBtn = document.getElementById('confirmSubmitBtn');
                const radioInputs = document.querySelectorAll('input[name="program_type"]');
                let userCoords = null;
                let canSubmitGPS = false;
                let gpsBlockInfo = null;

                function updateSubmitBtn() {
                    updateConfirmSubmitBtnState(submitBtn, canSubmitGPS, gpsBlockInfo);
                }

                if (radioInputs) {
                    radioInputs.forEach(radio => radio.addEventListener('change', updateSubmitBtn));
                }
                const selectDropdown = document.querySelector('select[name="program_type"]');
                if (selectDropdown) {
                    selectDropdown.addEventListener('change', updateSubmitBtn);
                }

                function pulseGpsContainer() {
                    if (!statusContainer) return;
                    statusContainer.classList.remove('digit-ci-gps-refreshed');
                    void statusContainer.offsetWidth;
                    statusContainer.classList.add('digit-ci-gps-refreshed');
                }

                function applyPositionResult(coords, isManualRetry = false, meta = {}) {
                    const isRefining = Boolean(meta && meta.isRefining);
                    userCoords = coords;
                    const updatedLabel = formatGpsTimeLabel(coords && coords.ts);
                    const check = evaluateGpsCheckinRadius(targetLat, targetLng, userCoords, targetRadius);
                    if (!check.requiresGps) {
                        dismissGpsAlertToast();
                        canSubmitGPS = true;
                        gpsBlockInfo = null;
                        statusContainer.innerHTML = renderGPSStatus(true, 'no_gps');
                    } else if (check.allowed) {
                        dismissGpsAlertToast();
                        canSubmitGPS = true;
                        gpsBlockInfo = null;
                        statusContainer.innerHTML = renderGPSStatus(true, 'gps', userCoords.accuracy, check.distRounded, check.allowedRadius, updatedLabel, {
                            usedAccuracyBuffer: check.usedAccuracyBuffer,
                            accuracyBuffer: check.accuracyBuffer
                        });
                    } else if (check.hasFix && isRefining) {
                        dismissGpsAlertToast();
                        canSubmitGPS = false;
                        gpsBlockInfo = { reason: 'refining' };
                        statusContainer.innerHTML = renderGPSStatus(false, 'gps', userCoords.accuracy, check.distRounded, check.allowedRadius, updatedLabel, {
                            isRefining: true
                        });
                    } else if (check.hasFix) {
                        dismissGpsAlertToast();
                        canSubmitGPS = false;
                        gpsBlockInfo = {
                            reason: 'outside_radius',
                            distRounded: check.distRounded,
                            allowedRadius: check.allowedRadius
                        };
                        statusContainer.innerHTML = renderGPSStatus(false, 'gps', userCoords.accuracy, check.distRounded, check.allowedRadius, updatedLabel, {
                            isRefining: false
                        });
                        if (isManualRetry) {
                            pulseGpsContainer();
                        }
                    }
                    updateSubmitBtn();
                }

                function requestCheckinPosition(isManualRetry = false) {
                    stopActiveGpsTask();
                    if (!navigator.geolocation) {
                        if (!canSubmitGPS) {
                            gpsBlockInfo = { reason: 'error' };
                            statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, targetRadius, '', { errorReason: 'unsupported' });
                            updateSubmitBtn();
                        }
                        return;
                    }
                    if (!canSubmitGPS) {
                        gpsBlockInfo = { reason: 'refining' };
                        if (statusContainer) {
                            statusContainer.innerHTML = `
                                <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                                    <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                                    <p class="text-xs lp-text-muted">${isManualRetry ? 'กำลังจับสัญญาณดาวเทียม GPS ใหม่...' : 'กำลังจับสัญญาณดาวเทียม GPS...'}</p>
                                </div>
                            `;
                        }
                        updateSubmitBtn();
                    }
                    activeGpsTask = acquireBestCheckinPosition({
                        targetLat,
                        targetLng,
                        targetRadius,
                        isManualRetry,
                        onProgress: (coords, meta) => {
                            applyPositionResult(coords, isManualRetry, meta);
                        },
                        onComplete: (coords, meta) => {
                            activeGpsTask = null;
                            applyPositionResult(coords, isManualRetry, Object.assign({}, meta, { isRefining: false }));
                        },
                        onError: (errInfo) => {
                            activeGpsTask = null;
                            if (!canSubmitGPS) {
                                gpsBlockInfo = { reason: 'error' };
                                statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, targetRadius, '', {
                                    errorReason: errInfo && errInfo.reason
                                });
                                updateSubmitBtn();
                            }
                        }
                    });
                }

                window._retryCheckinGps = () => {
                    canSubmitGPS = false;
                    requestCheckinPosition(true);
                };

                // กรณีไม่ได้กำหนดพิกัดจุดหมายปลายทาง: แสดงผลและเปิดปุ่มทันที 0 วินาที โดยไม่ต้องรอ GPS
                if (!requiresGps) {
                    canSubmitGPS = true;
                    gpsBlockInfo = null;
                    statusContainer.innerHTML = renderGPSStatus(true, 'no_gps');
                    updateSubmitBtn();
                    if (navigator.geolocation) {
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy, ts: Date.now() };
                            },
                            () => {},
                            { enableHighAccuracy: false, timeout: 3000, maximumAge: 120000 }
                        );
                    }
                } else {
                    requestCheckinPosition(false);
                }


                submitBtn.addEventListener('click', async () => {
                    if (submitBtn.disabled) return;

                    let programType = '';
                    const programTypeRadio = document.querySelector('input[name="program_type"]:checked');
                    if (programTypeRadio) {
                        programType = programTypeRadio.value;
                    } else {
                        const selectEl = document.querySelector('select[name="program_type"]');
                        if (selectEl && selectEl.value) {
                            programType = selectEl.value;
                        }
                    }
                    if (!programType) return;

                    // --- CHECK PDPA ---
                    const pdpaCheck = await ensurePdpaConsent(student.student.id || student.student_id);
                    if (!pdpaCheck.ok) return;
                    if (pdpaCheck.consent === '1') {
                        student.pdpa_consent = '1';
                    }
                    // --- END PDPA ---

                    if (String(evalEnabled) === '0') {
                        await submitDirectCheckinWithoutEvaluation(student, actId, title, userCoords, programType);
                    } else {
                        showEvaluationModalInsideCheckin(student, actId, title, userCoords, programType);
                    }
                });

            }
        });
    }

    async function ensurePdpaConsent(studentId) {
        const pdpaFd = new FormData();
        pdpaFd.append('action', 'checkPdpa');
        pdpaFd.append('student_id', studentId);
        pdpaFd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

        try {
            const pdpaRes = await fetch('api/index.php', { method: 'POST', body: pdpaFd });
            const pdpaData = await pdpaRes.json();

            if (pdpaData.success && !pdpaData.accepted) {
                const pdpaResult = await Swal.fire({
                    html: `
                    <div class="text-left" style="font-family: 'Prompt', sans-serif;">
                        <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-5 border-b border-slate-100 dark:border-slate-800 pb-4">
                            <div class="w-12 h-12 bg-blue-100 dark:bg-slate-800 text-blue-600 dark:text-blue-400 rounded-2xl flex items-center justify-center shrink-0 shadow-inner">
                                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                            </div>
                            <div>
                                <h2 class="text-lg sm:text-2xl font-light text-slate-800 dark:text-white tracking-tight">นโยบายความเป็นส่วนตัว</h2>
                                <p class="text-slate-500 dark:text-slate-400 text-xs sm:text-sm font-light">Personal Data Protection Act (PDPA)</p>
                            </div>
                        </div>
                        
                        <div class="bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 rounded-[1.5rem] p-4 sm:p-6 text-sm sm:text-base text-slate-700 dark:text-slate-200 space-y-4 max-h-[55vh] overflow-y-auto" style="scrollbar-width: thin;">
                            <p class="font-light text-slate-800 dark:text-white text-base sm:text-lg">ความยินยอมในการจัดเก็บข้อมูล</p>
                            <p class="leading-relaxed text-sm">เราให้ความสำคัญกับการปกป้องข้อมูลส่วนบุคคลของคุณ เพื่อให้เป็นไปตาม <span class="font-light text-blue-600 dark:text-blue-400">พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)</span> เรามีความจำเป็นต้องจัดเก็บและประมวลผลข้อมูลที่ท่านให้เพื่อวัตถุประสงค์ในการลงทะเบียนเข้าร่วมกิจกรรม การบันทึกชั่วโมงกิจกรรม และการประเมินผล</p>
                            
                            <div class="bg-white dark:bg-slate-900 p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-sm mt-4">
                                <p class="font-light text-slate-800 dark:text-white mb-3 flex items-center gap-2">
                                    <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                    ข้อมูลที่เราจัดเก็บ:
                                </p>
                                <ul class="list-none space-y-2.5 text-slate-600 dark:text-slate-300 pl-1 text-[13px] sm:text-sm font-light">
                                    <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span>รหัสนักศึกษา / ชื่อ-นามสกุล / สาขาวิชา</span></li>
                                    <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span><strong class="text-slate-800 dark:text-white">อีเมล / เลขบัตรประจำตัวประชาชน 13 หลัก</strong></span></li>
                                    <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span>ข้อมูลตำแหน่ง (GPS) ในการเช็กอิน (หากมี)</span></li>
                                    <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span>ความคิดเห็นที่ได้จากการประเมินผลกิจกรรม</span></li>
                                </ul>
                            </div>
                            
                            <div class="flex items-start gap-3 p-4 bg-blue-50/80 dark:bg-slate-900 border border-blue-100 dark:border-slate-700 text-blue-800 dark:text-slate-200 rounded-2xl mt-4">
                                <svg class="w-5 h-5 shrink-0 mt-0.5 text-blue-600 dark:text-blue-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <p class="text-xs sm:text-[13px] font-light leading-relaxed">การกด <strong class="text-blue-900 dark:text-white font-light">"ข้าพเจ้าขอยอมรับ"</strong> ถือว่าท่านได้อ่านและยินยอมให้เราเก็บรวบรวมและประมวลผลข้อมูลส่วนบุคคลของท่านตามวัตถุประสงค์ดังกล่าว</p>
                            </div>
                        </div>
                    </div>
                    `,
                    showCancelButton: true,
                    confirmButtonText: 'ข้าพเจ้าขอยอมรับ',
                    cancelButtonText: 'ปฏิเสธ',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-[2rem] p-4 sm:p-6 w-full max-w-xl shadow-2xl',
                        confirmButton: 'bg-blue-600 hover:bg-blue-700 text-white font-light py-3.5 sm:py-4 px-6 rounded-2xl w-full sm:w-auto sm:flex-1 shadow-[0_8px_20px_rgba(37,99,235,0.2)] transition-all text-sm sm:text-base order-1 sm:order-2',
                        cancelButton: 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-light py-3.5 sm:py-4 px-6 rounded-2xl w-full sm:w-auto sm:w-1/3 mt-3 sm:mt-0 transition-all text-sm sm:text-base order-2 sm:order-1',
                        actions: 'flex flex-col sm:flex-row w-full gap-4 mt-6 sm:mt-8'
                    },
                    allowOutsideClick: false
                });

                if (!pdpaResult.isConfirmed) {
                    Swal.fire('การลงทะเบียนถูกยกเลิก', 'คุณต้องยอมรับเงื่อนไข PDPA เพื่อเข้าร่วมกิจกรรม', 'warning');
                    return { ok: false, consent: '0' };
                }
                return { ok: true, consent: '1' };
            }
        } catch (e) {
            console.error('PDPA Check Error', e);
        }
        return { ok: true, consent: '0' };
    }

    async function handleInternalCheckin() {
        const btn = document.getElementById('submitInternalBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-2xl"></i> <span>กำลังตรวจสอบ...</span>';
        btn.disabled = true;

        try {
            const fdStatus = new FormData();
            fdStatus.append('action', 'getCheckinStatus');
            fdStatus.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            fdStatus.append('activity_id', actId);
            fdStatus.append('student_id', loggedInStudentId);

            const statusRes = await fetch('api/index.php', { method: 'POST', body: fdStatus });
            const statusResult = await statusRes.json();

            if (!statusResult.success) {
                Swal.fire({
                        icon: 'warning',
                        title: 'ยังไม่สามารถเช็กชื่อได้',
                        text: statusResult.message || 'กิจกรรมยังไม่เปิดให้เช็กชื่อ',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ea580c'
                    });
                return;
            }

            const statusData = statusResult.data || {};
            // Sync latest coordinates & radius from server so admin updates apply without reloading
            if ('lat' in statusData && 'lng' in statusData) {
                actLat = statusData.lat;
                actLng = statusData.lng;
            }
            if (statusData.radius) {
                actRadius = normalizeCheckinRadius(statusData.radius);
            }

            if (hasCoordinateValue(actLat) && hasCoordinateValue(actLng)) {
                if (userLat !== null && userLng !== null) {
                    const check = evaluateGpsCheckinRadius(actLat, actLng, { lat: userLat, lng: userLng, accuracy: userAccuracy }, actRadius);
                    if (!check.allowed) {
                        showOutsideRadiusAlert(check, true);
                        return;
                    }
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'กรุณาดึงพิกัด GPS ก่อน',
                        text: 'กรุณากดปุ่ม "ดึงพิกัดสถานที่ปัจจุบัน" ก่อนยืนยันการเช็กชื่อ',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#e11d48'
                    });
                    return;
                }
            }
            if (statusData.has_checked_in) {
                const savedSlip = localStorage.getItem('digit_slip_' + actId);
                if (savedSlip) {
                    try {
                        const parsed = JSON.parse(savedSlip);
                        if (parsed.student_id === loggedInStudentId) {
                            showDigitalSlipModal(parsed);
                            return;
                        }
                    } catch(e) {}
                }
                Swal.fire({
                        icon: 'info',
                        title: 'ลงทะเบียนไปแล้ว',
                        text: 'คุณได้ลงทะเบียนเข้าร่วมกิจกรรมนี้เรียบร้อยแล้ว ไม่สามารถลงทะเบียนซ้ำได้',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#ea580c'
                    });
                return;
            }

            if (statusData.has_evaluated) {
                Swal.fire({
                    icon: 'info',
                    title: 'ทำแบบประเมินแล้ว',
                    text: 'คุณได้ทำแบบประเมินกิจกรรมนี้เรียบร้อยแล้ว',
                    confirmButtonText: 'ตกลง',
                    confirmButtonColor: '#ea580c'
                });
                return;
            }

            const programTypeSelect = document.getElementById('internal_program_type');
            const selectedProgramType = (programTypeSelect && programTypeSelect.value) ? programTypeSelect.value : (loggedInStudentProgramType || '');

            const studentObj = {
                student: {
                    id: loggedInStudentId,
                    name: loggedInStudentName,
                    faculty: 'คณะเทคโนโลยีดิจิทัล',
                    major: loggedInStudentMajor
                },
                student_id: loggedInStudentId,
                checkin_status: statusData
            };

            const pdpaCheck = await ensurePdpaConsent(loggedInStudentId);
            if (!pdpaCheck.ok) return;
            if (pdpaCheck.consent === '1') {
                studentObj.pdpa_consent = '1';
            }

            const userCoords = (userLat !== null && userLng !== null) ? {
                lat: userLat,
                lng: userLng,
                accuracy: userAccuracy
            } : null;

            if (String(actEvalEnabled) === '0') {
                await submitDirectCheckinWithoutEvaluation(studentObj, actId, activityTitle, userCoords, selectedProgramType);
            } else {
                showEvaluationModalInsideCheckin(studentObj, actId, activityTitle, userCoords, selectedProgramType);
            }
        } catch (error) {
            console.error(error);
            Swal.fire({
                icon: 'error',
                title: 'ข้อผิดพลาดระบบ',
                text: 'การเชื่อมต่อผิดพลาด หรือเซิร์ฟเวอร์ส่งข้อมูลไม่ถูกต้อง (' + error.message + ')',
                confirmButtonColor: '#ef4444'
            });
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }

    async function submitDirectCheckinWithoutEvaluation(student, actId, title, userCoords, programType) {
        const fdChk = new FormData();
        fdChk.append('action', 'checkin');
        fdChk.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
        fdChk.append('activity_id', actId);
        fdChk.append('student_id', student.student?.id || student.student_id);
        fdChk.append('student_major', student.student?.major || '');
        fdChk.append('program_type', programType || '');
        if (student.pdpa_consent === '1') fdChk.append('pdpa_consent', '1');

        if (userCoords) {
            fdChk.append('lat', userCoords.lat ?? '');
            fdChk.append('lng', userCoords.lng ?? '');
            if (userCoords.accuracy !== undefined) fdChk.append('accuracy', userCoords.accuracy);
        }

        try {
            Swal.fire({
                title: '<div class="text-base sm:text-lg font-light text-slate-800 dark:text-white">กำลังบันทึกข้อมูลเช็กชื่อ...</div>',
                allowOutsideClick: false,
                showConfirmButton: false,
                didOpen: () => Swal.showLoading()
            });
            const resChk = await fetch('api/index.php', { method: 'POST', body: fdChk });
            const resultChk = await resChk.json();

            if (resultChk.code === 'already_checked_in') {
                Swal.close();
                if (resultChk.slip_data) {
                    showDigitalSlipModal(resultChk.slip_data);
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'ลงทะเบียนไปแล้ว',
                        text: 'คุณได้ลงทะเบียนเข้าร่วมกิจกรรมนี้เรียบร้อยแล้ว ไม่สามารถลงทะเบียนซ้ำได้',
                        customClass: { popup: 'rounded-2xl p-6' }
                    });
                }
            } else if (resultChk.success) {
                Swal.close();
                if (resultChk.slip_data) {
                    setTimeout(() => showDigitalSlipModal(resultChk.slip_data), 300);
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลงทะเบียนสำเร็จ!',
                        text: 'คุณได้เข้าร่วมกิจกรรม ' + escapeHtml(title) + ' เรียบร้อยแล้ว',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#4f46e5'
                    }).then(() => window.location.reload());
                }
            } else {
                Swal.fire('เกิดข้อผิดพลาด', resultChk.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล', 'error');
            }
        } catch (e) {
            Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ (' + e.message + ')', 'error');
        }
    }

    async function showEvaluationModalInsideCheckin(student, actId, title, userCoords, programType) {
        Swal.fire({
            title: '<div class="text-lg sm:text-xl font-light text-slate-800 tracking-tight">กำลังโหลดแบบประเมิน...</div>',
            allowOutsideClick: false,
            didOpen: () => Swal.showLoading(),
            customClass: { popup: 'rounded-2xl p-6' }
        });

        try {
            const fd = new FormData();
            fd.append('action', 'getActivityQuestions');
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            fd.append('activity_id', actId);

            const res = await fetch('api/index.php', { method: 'POST', body: fd });
            const result = await res.json();

            if (!result.success || !result.data || result.data.length === 0) {
                await submitDirectCheckinWithoutEvaluation(student, actId, title, userCoords, programType);
                return;
            }

            const groups = {};
            result.data.forEach(q => {
                const cat = q.category || 'อื่นๆ ';
                if (!groups[cat]) groups[cat] = [];
                groups[cat].push(q);
            });

            const professionalMessages = [
                "กรุณาสละเวลาประเมินกิจกรรมเพื่อนำข้อมูลไปพัฒนาคุณภาพต่อไป",
                "ความคิดเห็นของท่านมีความสำคัญต่อการจัดกิจกรรมในครั้งหน้า",
                "การประเมินนี้ใช้เพื่อพัฒนาและปรับปรุงรูปแบบกิจกรรมให้ดียิ่งขึ้น",
                "โปรดให้คะแนนตามความเป็นจริง เพื่อประโยชน์ในการพัฒนาระบบการศึกษา"
            ];
            const randomMsg = professionalMessages[Math.floor(Math.random() * professionalMessages.length)];

            const totalQuestionsCount = result.data.length;
            const scoreLabels = { 5: 'มากสุด', 4: 'มาก', 3: 'ปานกลาง', 2: 'น้อย', 1: 'น้อยสุด' };

            let html = `
                <div class="text-left w-full font-light" style="font-family: 'Prompt', sans-serif;">
                    <div class="bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs sm:text-sm p-3 sm:p-4 rounded-2xl mb-3 sm:mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 font-light leading-relaxed">
                        <div class="text-center sm:text-left">
                            <span class="text-slate-700 dark:text-slate-100 font-medium">กิจกรรมนี้กำหนดให้ประเมินความพึงพอใจหลังเข้าร่วม</span><br class="sm:hidden">
                            <span class="hidden sm:inline"> • </span>
                            <span class="text-indigo-600 dark:text-indigo-400 font-light">${randomMsg}</span>
                        </div>
                        <div id="evalProgressBadge" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-indigo-100 dark:border-slate-700 text-indigo-700 dark:text-indigo-300 text-xs font-medium shrink-0 shadow-xs self-center sm:self-auto">
                            <i class="ph-fill ph-check-circle text-indigo-500"></i>
                            <span>ตอบแล้ว <b id="evalAnsweredCount">0</b>/${totalQuestionsCount} ข้อ</span>
                        </div>
                    </div>
                    
                    <div class="flex flex-wrap justify-center sm:justify-start gap-x-3 sm:gap-x-5 gap-y-1.5 mb-3 sm:mb-4 px-1 text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-light">
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-600 inline-block"></span>5 = มากสุด</span>
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500 inline-block"></span>4 = มาก</span>
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-400 inline-block"></span>3 = ปานกลาง</span>
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-400 inline-block"></span>2 = น้อย</span>
                        <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-300 inline-block"></span>1 = น้อยสุด</span>
                    </div>
                    
                    <form id="evalFormPopup" class="text-left w-full max-h-[54vh] sm:max-h-[58vh] lg:max-h-[60vh] 2xl:max-h-[64vh] overflow-y-auto px-1 sm:px-2 custom-scrollbar pb-4">
            `;

            let catIndex = 1;
            for (let cat in groups) {
                let displayNum = catIndex++;
                if (groups[cat] && groups[cat].length > 0) {
                    const firstQ = groups[cat][0].question_text || '';
                    const match = firstQ.match(/^(\d+)\./);
                    if (match) {
                        displayNum = match[1];
                    }
                }
                html += `
                <div class="mb-5 sm:mb-6">
                    <div class="flex items-center gap-2.5 sm:gap-3 mb-3 sm:mb-4 sticky top-0 bg-white dark:bg-slate-900 py-2.5 z-10 border-b border-slate-200 dark:border-slate-800">
                        <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-indigo-50 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-slate-700 flex items-center justify-center font-medium text-xs sm:text-sm shrink-0">${displayNum}</div>
                        <h3 class="font-medium text-slate-800 dark:text-slate-100 text-sm sm:text-base md:text-lg leading-snug">${escapeHtml(cat)}</h3>
                    </div>
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 2xl:gap-5">
                `;
                groups[cat].forEach(q => {
                    html += `
                        <div class="bg-white dark:bg-slate-800 p-3.5 sm:p-4 md:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xs q-item-popup flex flex-col justify-between transition-all hover:border-indigo-200" data-qid="${q.id}">
                            <p class="text-slate-700 dark:text-slate-200 font-normal mb-3.5 sm:mb-4 text-[13.5px] sm:text-sm md:text-base leading-relaxed">${escapeHtml(q.question_text)}</p>
                            <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                    `;
                    [5, 4, 3, 2, 1].forEach(v => {
                        html += `
                                <label class="relative cursor-pointer block">
                                    <input type="radio" name="q_${q.id}" value="${v}" class="peer sr-only" required>
                                    <div class="eval-score-btn w-full min-h-[50px] sm:min-h-[56px] py-1.5 px-1 rounded-xl sm:rounded-2xl flex flex-col items-center justify-center text-center">
                                        <span class="eval-score-num font-semibold text-base sm:text-lg leading-tight">${v}</span>
                                        <span class="eval-score-label text-[10px] sm:text-[11px] font-light leading-tight mt-0.5 whitespace-nowrap">${scoreLabels[v]}</span>
                                    </div>
                                </label>
                        `;
                    });
                    html += `
                            </div>
                        </div>
                    `;
                });
                html += `</div></div>`;
            }

            html += `
                        <div class="mt-2 mb-1">
                            <label class="block font-medium text-slate-700 dark:text-slate-200 mb-2 text-xs sm:text-sm">ข้อเสนอแนะเพิ่มเติม (ถ้ามี)</label>
                            <textarea id="suggestionPopup" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 rounded-xl p-3 text-xs sm:text-sm font-light focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition-all" rows="2" placeholder="พิมพ์ข้อเสนอแนะของคุณที่นี่..."></textarea>
                        </div>
                    </form>
                </div>
            `;

            Swal.fire({
                title: '<div class="text-lg sm:text-xl md:text-2xl font-medium text-slate-800 dark:text-white tracking-tight text-left leading-snug">ประเมิน: ' + escapeHtml(title) + '</div>',
                html: html,
                showConfirmButton: true,
                confirmButtonText: '<i class="ph-bold ph-check-circle text-lg"></i> <span>ตกลง</span>',
                showCancelButton: true,
                cancelButtonText: 'ยกเลิก',
                customClass: {
                    popup: 'eval-swal-popup shadow-2xl border border-slate-100 dark:border-slate-800',
                    confirmButton: 'bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-3 sm:py-3.5 px-6 rounded-xl sm:rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-indigo-200 transition-all !border-0 text-sm sm:text-base cursor-pointer',
                    cancelButton: 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-medium py-3 sm:py-3.5 px-6 rounded-xl sm:rounded-2xl transition-all text-sm sm:text-base cursor-pointer'
                },
                buttonsStyling: false,
                didOpen: () => {
                    const formEl = document.getElementById('evalFormPopup');
                    const countEl = document.getElementById('evalAnsweredCount');
                    if (formEl && countEl) {
                        formEl.addEventListener('change', () => {
                            const answered = document.querySelectorAll('.q-item-popup input[type="radio"]:checked').length;
                            countEl.textContent = String(answered);
                            Swal.resetValidationMessage();
                        });
                    }
                },
                preConfirm: async () => {
                    const answers = [];
                    const qItems = document.querySelectorAll('.q-item-popup');
                    for (let item of qItems) {
                        const qid = item.getAttribute('data-qid');
                        const selected = document.querySelector(`input[name="q_${qid}"]:checked`);
                        if (!selected) {
                            item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                            Swal.showValidationMessage('กรุณาตอบแบบประเมินให้ครบทุกข้อ');
                            return false;
                        }
                        answers.push({
                            question_id: qid,
                            score: parseInt(selected.value)
                        });
                    }
                    const suggestion = document.getElementById('suggestionPopup').value;

                    Swal.showLoading();

                    try {
                        const alreadyCheckedIn = !!(student.checkin_status && student.checkin_status.has_checked_in);
                        let lastSlipData = null;
                        if (!alreadyCheckedIn) {
                            const fdChk = new FormData();
                            fdChk.append('action', 'checkin');
                            fdChk.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                            fdChk.append('activity_id', actId);
                            fdChk.append('student_id', student.student?.id || student.student_id);
                            fdChk.append('student_major', student.student?.major || '');
                            fdChk.append('program_type', programType || '');
                            if (student.pdpa_consent === '1') fdChk.append('pdpa_consent', '1');

                            if (userCoords) {
                                fdChk.append('lat', userCoords.lat ?? '');
                                fdChk.append('lng', userCoords.lng ?? '');
                                if (userCoords.accuracy !== undefined) fdChk.append('accuracy', userCoords.accuracy);
                            }

                            const resChk = await fetch('api/index.php', { method: 'POST', body: fdChk });
                            const resultChk = await resChk.json();

                            if (!resultChk.success && resultChk.code !== 'already_checked_in') {
                                Swal.showValidationMessage(resultChk.message || 'เกิดข้อผิดพลาดในการเช็กชื่อ');
                                return false;
                            }
                            if (resultChk.slip_data) {
                                lastSlipData = resultChk.slip_data;
                            }
                        }

                        // Submit Eval
                        const fdEval = new FormData();
                        fdEval.append('action', 'submitEvaluation');
                        fdEval.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                        fdEval.append('activity_id', actId);
                        fdEval.append('student_id', student.student?.id || student.student_id);
                        fdEval.append('suggestion', suggestion);
                        fdEval.append('answers', JSON.stringify(answers));

                        const resEval = await fetch('api/index.php', { method: 'POST', body: fdEval });
                        const resultEval = await resEval.json();

                        if (!resultEval.success) {
                            Swal.showValidationMessage(resultEval.message || 'เกิดข้อผิดพลาดในการส่งแบบประเมิน');
                            return false;
                        }

                        return lastSlipData || true;

                    } catch (error) {
                        console.error('Network error:', error);
                        Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + (error.message || error));
                        return false;
                    }
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    if (result.value && typeof result.value === 'object') {
                        showDigitalSlipModal(result.value);
                    } else {
                        Swal.fire({
                            icon: 'success',
                            title: 'สำเร็จ!',
                            text: 'บันทึกข้อมูลการเข้าร่วมและแบบประเมินเรียบร้อยแล้ว',
                            confirmButtonText: 'ตกลง',
                            confirmButtonColor: '#4f46e5'
                        }).then(() => {
                            window.location.reload();
                        });
                    }
                }
            });

        } catch (e) {
            Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการโหลดแบบประเมิน', 'error');
        }
    }

    function saveActivitySlip(actId, slipData) {
        if (!actId || !slipData) return;
        try {
            localStorage.setItem('digit_slip_' + actId, JSON.stringify(slipData));
            let slipsList = [];
            try {
                slipsList = JSON.parse(localStorage.getItem('digit_slips_' + actId) || '[]');
                if (!Array.isArray(slipsList)) slipsList = [];
            } catch(e) { slipsList = []; }
            const existingIdx = slipsList.findIndex(s => s.student_id === slipData.student_id);
            if (existingIdx >= 0) {
                slipsList[existingIdx] = slipData;
            } else {
                slipsList.push(slipData);
            }
            localStorage.setItem('digit_slips_' + actId, JSON.stringify(slipsList));
        } catch (e) {
            // Silently ignore storage quota
        }
    }

    function showDigitalSlipModal(data) {
        if (!data) return;

        if (data.activity_id) {
            saveActivitySlip(data.activity_id, data);
        }

        const rawTitle = data.activity_title || activityTitle || '';
        let superTitle = '';
        let mainTitle = rawTitle;
        const prefixes = ['เปิดรับนักศึกษาเข้าร่วมกิจกรรม ', 'กิจกรรม ', 'โครงการ '];
        for (let p of prefixes) {
            if (rawTitle.startsWith(p)) {
                superTitle = p;
                mainTitle = rawTitle.substring(p.length);
                break;
            }
        }

        let displayTitle = '';
        if (superTitle) {
            displayTitle = `<span class="block text-[11px] font-medium text-indigo-500 dark:text-indigo-400 mb-0.5">${escapeHtml(superTitle)}</span><span class="block text-sm font-light text-slate-800 dark:text-slate-100 leading-snug">${escapeHtml(mainTitle)}</span>`;
        } else {
            displayTitle = `<span class="block text-sm font-light text-slate-800 dark:text-slate-100 leading-snug">${escapeHtml(mainTitle)}</span>`;
        }

        const checkinTime = data.checkin_time || data.timestamp || '-';
        const isPreReg = !!data.is_pre_registration;
        const modalHeaderTitle = isPreReg ? 'บัตรคิวลงทะเบียนล่วงหน้า' : 'บัตรเข้าร่วมกิจกรรม';
        const modalStatusTitle = isPreReg ? 'ลงทะเบียนล่วงหน้าสำเร็จ' : 'ลงทะเบียนสำเร็จ';
        const modalStatusIcon = isPreReg ? 'ph-bold ph-ticket' : 'ph ph-check';
        const modalTopColor = isPreReg ? 'bg-indigo-600' : 'bg-blue-600';
        const modalIconBg = isPreReg ? 'bg-purple-100 text-purple-700' : 'bg-green-100 text-green-700';

        Swal.fire({
            title: `<div class="text-xl font-medium text-slate-800 dark:text-white">${modalHeaderTitle}</div>`,
            html: `
                <div class="bg-slate-50 dark:bg-slate-800 rounded-2xl p-6 text-left border border-slate-200 dark:border-slate-700 shadow-inner relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-1.5 ${modalTopColor}"></div>
                    <div class="mb-4 text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 ${modalIconBg} rounded-full mb-2">
                            <i class="${modalStatusIcon} text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-slate-800 dark:text-white">${modalStatusTitle}</h3>
                        <p class="text-[11px] font-light text-slate-400 mt-1">Ref: ${escapeHtml(data.ref_no || '-')}</p>
                        ${isPreReg ? '<div class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 bg-purple-50 dark:bg-slate-900 border border-purple-200 dark:border-slate-700 text-purple-700 dark:text-purple-300 text-xs font-semibold rounded-full"><i class="ph-bold ph-check"></i> บันทึกสิทธิ์จองแล้ว ไม่ต้องกดซ้ำ</div>' : ''}
                    </div>
                    
                    <div class="space-y-4 mt-5 border-t border-dashed border-slate-300 dark:border-slate-700 pt-5">
                        <div>
                            <span class="block text-[10px] font-light text-slate-400 mb-0.5">กิจกรรม</span>
                            ${displayTitle}
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">${data.is_external ? 'รหัสผู้เข้าร่วม' : 'รหัสนักศึกษา'}</span>
                                <span class="block text-[13px] font-normal text-slate-700 dark:text-slate-200 font-mono">${escapeHtml(data.student_id)}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">ชื่อ-สกุล</span>
                                <span class="block text-[13px] font-normal text-slate-700 dark:text-slate-200 leading-tight">${escapeHtml(data.student_name)}</span>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">${data.is_external ? 'สังกัด / สาขา' : 'สาขา'}</span>
                                <span class="block text-[13px] font-normal text-slate-700 dark:text-slate-200 leading-tight">${escapeHtml(data.is_external && data.student_faculty ? (data.student_major && data.student_major !== 'บุคคลภายนอก' && data.student_major !== data.student_faculty ? `${data.student_faculty} (${data.student_major})` : data.student_faculty) : (data.student_major || data.student_faculty || '-'))}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">${isPreReg ? 'เวลาจองสิทธิ์' : 'วันที่ลงทะเบียน'}</span>
                                <span class="block text-[13px] font-normal text-slate-700 dark:text-slate-200">${checkinTime}</span>
                            </div>
                        </div>
                    </div>
                </div>
            `,
            confirmButtonText: 'ตกลง',
            customClass: {
                popup: 'rounded-[2rem] p-4 sm:p-6 shadow-2xl',
                title: 'pt-2 pb-4',
                confirmButton: 'bg-slate-800 text-white hover:bg-slate-700 rounded-xl px-8 py-3 font-light text-base w-full mt-4 transition-colors'
            },
            buttonsStyling: false
        });
    }


    function requestUserLocation(btn, submitBtnId, containerId, isManualRetry = false) {
        if (_activeInternalGpsTask && typeof _activeInternalGpsTask.cancel === 'function') {
            _activeInternalGpsTask.cancel();
            _activeInternalGpsTask = null;
        }
        const statusContainer = document.getElementById(containerId);
        const submitBtn = document.getElementById(submitBtnId);

        function setInternalSubmitEnabled(canSubmit, checkResult, isRefining = false) {
            if (!submitBtn) return;
            submitBtn.classList.remove('hidden');
            submitBtn.style.display = 'flex';
            if (canSubmit) {
                submitBtn.disabled = false;
                submitBtn.className = 'w-full flex items-center justify-center gap-2 py-3.5 sm:py-4 bg-indigo-600 hover:bg-indigo-700 active:bg-indigo-800 text-white font-semibold text-base sm:text-lg rounded-xl shadow-sm transition-colors cursor-pointer';
                submitBtn.innerHTML = '<i class="ph-bold ph-check-circle text-2xl"></i><span>ยืนยันการเช็กชื่อกิจกรรม</span>';
            } else if (isRefining) {
                submitBtn.disabled = true;
                submitBtn.className = 'w-full flex items-center justify-center gap-2 py-3.5 sm:py-4 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-not-allowed';
                submitBtn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-lg shrink-0"></i><span>กำลังปรับความแม่นยำสัญญาณ GPS...</span>';
            } else if (checkResult && checkResult.hasFix) {
                const distFmt = typeof formatDistanceMetrics === 'function'
                    ? formatDistanceMetrics(checkResult.distRounded).full
                    : `${checkResult.distRounded} ม.`;
                submitBtn.disabled = true;
                submitBtn.className = 'w-full flex items-center justify-center gap-2 py-3.5 sm:py-4 bg-slate-100 dark:bg-slate-800 text-slate-500 dark:text-slate-400 border border-slate-200 dark:border-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors cursor-not-allowed';
                submitBtn.innerHTML = `<i class="ph-bold ph-lock-simple text-lg shrink-0"></i><span>ลงเวลาไม่ได้ • อยู่นอกพิกัด (${distFmt})</span>`;
            } else {
                submitBtn.style.display = 'none';
                submitBtn.disabled = true;
            }
        }

        window._retryCheckinGps = () => {
            if (statusContainer) {
                statusContainer.innerHTML = `
                    <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                        <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                        <p class="text-xs lp-text-muted">กำลังจับสัญญาณดาวเทียม GPS ใหม่...</p>
                    </div>
                `;
            }
            requestUserLocation(null, submitBtnId, containerId, true);
        };

        if (!navigator.geolocation) {
            if (statusContainer) {
                statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, actRadius, '', { errorReason: 'unsupported' });
            }
            setInternalSubmitEnabled(false, null, false);
            return;
        }

        const originalText = btn ? btn.innerHTML : '';
        if (btn) {
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-xl sm:text-2xl"></i> <span>กำลังจับสัญญาณ GPS...</span>';
            btn.disabled = true;
        }
        setInternalSubmitEnabled(false, null, true);

        const applyInternalCoords = (coords, isRefining) => {
            userLat = coords.lat;
            userLng = coords.lng;
            userAccuracy = coords.accuracy;
            const timeLabel = formatGpsTimeLabel(coords.ts);

            const check = evaluateGpsCheckinRadius(actLat, actLng, { lat: userLat, lng: userLng, accuracy: userAccuracy }, actRadius);
            if (!check.requiresGps) {
                if (statusContainer) statusContainer.innerHTML = renderGPSStatus(true, 'no_gps');
                setInternalSubmitEnabled(true, null, false);
            } else if (check.allowed) {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(true, 'gps', userAccuracy, check.distRounded, check.allowedRadius, timeLabel, {
                        usedAccuracyBuffer: check.usedAccuracyBuffer,
                        accuracyBuffer: check.accuracyBuffer
                    });
                }
                setInternalSubmitEnabled(true, null, false);
            } else if (isRefining) {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(false, 'gps', userAccuracy, check.distRounded, check.allowedRadius, timeLabel, {
                        isRefining: true
                    });
                }
                setInternalSubmitEnabled(false, check, true);
            } else {
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(false, 'gps', userAccuracy, check.distRounded, check.allowedRadius, timeLabel, {
                        isRefining: false
                    });
                }
                setInternalSubmitEnabled(false, check, false);
                showOutsideRadiusAlert(check, true);
            }
            if (!isRefining && btn) {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }
        };

        _activeInternalGpsTask = acquireBestCheckinPosition({
            targetLat: actLat,
            targetLng: actLng,
            targetRadius: actRadius,
            isManualRetry: isManualRetry || Boolean(btn),
            onProgress: (coords) => applyInternalCoords(coords, true),
            onComplete: (coords) => {
                _activeInternalGpsTask = null;
                applyInternalCoords(coords, false);
            },
            onError: (errInfo) => {
                _activeInternalGpsTask = null;
                if (btn) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                }
                if (statusContainer) {
                    statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, actRadius, '', {
                        errorReason: errInfo && errInfo.reason
                    });
                }
                setInternalSubmitEnabled(false, null, false);
            }
        });
    }


    async function handleWalkin(e) {
        e.preventDefault();
        if (hasCoordinateValue(actLat) && hasCoordinateValue(actLng)) {
            if (userLat === null || userLng === null) {
                Swal.fire({
                    icon: 'warning',
                    title: 'กรุณายืนยันพิกัด GPS ก่อน',
                    text: 'กิจกรรมนี้ต้องยืนยันพิกัดสถานที่ กรุณาดึงพิกัด GPS ให้สำเร็จก่อนลงทะเบียน',
                    confirmButtonText: 'ดึงพิกัดอีกครั้ง',
                    confirmButtonColor: '#4f46e5'
                }).then(() => requestWalkinLocation(true));
                return;
            }
            const walkinGps = evaluateGpsCheckinRadius(actLat, actLng, { lat: userLat, lng: userLng, accuracy: userAccuracy }, actRadius);
            if (!walkinGps.allowed) {
                showOutsideRadiusAlert(walkinGps, true);
                return;
            }
        }
        const btn = document.getElementById('submitWalkinBtn');
        const originalText = btn.innerHTML;
        btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-xl sm:text-2xl"></i> <span>กำลังดำเนินการ...</span>';
        btn.disabled = true;

        try {
            const formData = new FormData(e.target);
            formData.append('action', 'walkinCheckin');
            formData.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

            if (userLat !== null && userLng !== null) {
                formData.append('lat', userLat);
                formData.append('lng', userLng);
            }
            if (userAccuracy !== null) {
                formData.append('accuracy', userAccuracy);
            }

            // Only require evaluation modal when activity has evaluation enabled
            if (String(actEvalEnabled) !== '0') {
                // Pre-validate external info, CID checksum, capacity & duplicate check BEFORE making user fill 13 evaluation questions
                const valFd = new FormData();
                for (const [k, v] of formData.entries()) {
                    valFd.append(k, v);
                }
                valFd.set('validate_only', '1');
                const valRes = await fetch('api/index.php', { method: 'POST', body: valFd });
                const valJson = await valRes.json();
                if (!valJson.success) {
                    if (valJson.code === 'already_checked_in' && valJson.slip_data) {
                        showDigitalSlipModal(valJson.slip_data);
                        return;
                    }
                    Swal.fire({
                        icon: 'warning',
                        title: 'ไม่สามารถลงทะเบียนได้',
                        text: valJson.message || 'กรุณาตรวจสอบข้อมูลที่กรอกอีกครั้ง',
                        confirmButtonText: 'ตรวจสอบข้อมูล',
                        confirmButtonColor: '#ef4444'
                    });
                    return;
                }

                const fdEvalCheck = new FormData();
                fdEvalCheck.append('action', 'getActivityQuestions');
                fdEvalCheck.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                fdEvalCheck.append('activity_id', actId);
                
                const resEvalCheck = await fetch('api/index.php', { method: 'POST', body: fdEvalCheck });
                const resultEvalCheck = await resEvalCheck.json();
                
                if (resultEvalCheck.success && resultEvalCheck.data && resultEvalCheck.data.length > 0) {
                    btn.innerHTML = originalText;
                    btn.disabled = false;
                    await showWalkinEvaluationModal(formData, actId, activityTitle, resultEvalCheck.data);
                    return;
                }
            }

            const response = await fetch('api/index.php', {
                method: 'POST',
                body: formData
            });

            const result = await response.json();

            if (result.code === 'already_checked_in' && result.slip_data) {
                showDigitalSlipModal(result.slip_data);
            } else if (result.success) {
                if (result.slip_data) {
                    showDigitalSlipModal(result.slip_data);
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลงทะเบียนสำเร็จ!',
                        text: 'บันทึกข้อมูลและเช็กชื่อเข้าร่วมกิจกรรมแล้ว',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#4f46e5'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: result.message || 'ไม่สามารถทำรายการเช็กชื่อได้',
                    confirmButtonText: 'ลองใหม่',
                    confirmButtonColor: '#ef4444'
                });
            }
        } catch (error) {
            console.error(error);
            Swal.fire({
                icon: 'error',
                title: 'ข้อผิดพลาดระบบ',
                text: 'การเชื่อมต่อผิดพลาด หรือเซิร์ฟเวอร์ส่งข้อมูลไม่ถูกต้อง (' + error.message + ')',
                confirmButtonColor: '#ef4444'
            });
        } finally {
            btn.innerHTML = originalText;
            btn.disabled = false;
        }
    }

    async function showWalkinEvaluationModal(formData, actId, title, questionsData) {
        const groups = {};
        questionsData.forEach(q => {
            const cat = q.category || 'อื่นๆ ';
            if (!groups[cat]) groups[cat] = [];
            groups[cat].push(q);
        });

        const professionalMessages = [
            "กรุณาสละเวลาประเมินกิจกรรมเพื่อนำข้อมูลไปพัฒนาคุณภาพต่อไป",
            "ความคิดเห็นของท่านมีความสำคัญต่อการจัดกิจกรรมในครั้งหน้า",
            "การประเมินนี้ใช้เพื่อพัฒนาและปรับปรุงรูปแบบกิจกรรมให้ดียิ่งขึ้น"
        ];
        const randomMsg = professionalMessages[Math.floor(Math.random() * professionalMessages.length)];

        const totalQuestionsCount = questionsData.length;
        const scoreLabels = { 5: 'มากสุด', 4: 'มาก', 3: 'ปานกลาง', 2: 'น้อย', 1: 'น้อยสุด' };

        let html = `
            <div class="text-left w-full font-light" style="font-family: 'Prompt', sans-serif;">
                <div class="bg-slate-50 dark:bg-slate-800 border border-slate-100 dark:border-slate-700 text-slate-600 dark:text-slate-300 text-xs sm:text-sm p-3 sm:p-4 rounded-2xl mb-3 sm:mb-4 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-2.5 font-light leading-relaxed">
                    <div class="text-center sm:text-left">
                        <span class="text-slate-700 dark:text-slate-100 font-medium">กิจกรรมนี้กำหนดให้ประเมินความพึงพอใจหลังเข้าร่วม</span><br class="sm:hidden">
                        <span class="hidden sm:inline"> • </span>
                        <span class="text-indigo-600 dark:text-indigo-400 font-light">${randomMsg}</span>
                    </div>
                    <div id="evalProgressBadge" class="inline-flex items-center justify-center gap-1.5 px-3 py-1.5 rounded-xl bg-white dark:bg-slate-900 border border-indigo-100 dark:border-slate-700 text-indigo-700 dark:text-indigo-300 text-xs font-medium shrink-0 shadow-xs self-center sm:self-auto">
                        <i class="ph-fill ph-check-circle text-indigo-500"></i>
                        <span>ตอบแล้ว <b id="evalAnsweredCount">0</b>/${totalQuestionsCount} ข้อ</span>
                    </div>
                </div>
                
                <div class="flex flex-wrap justify-center sm:justify-start gap-x-3 sm:gap-x-5 gap-y-1.5 mb-3 sm:mb-4 px-1 text-[11px] sm:text-xs text-slate-500 dark:text-slate-400 font-light">
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-600 inline-block"></span>5 = มากสุด</span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-500 inline-block"></span>4 = มาก</span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-indigo-400 inline-block"></span>3 = ปานกลาง</span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-400 inline-block"></span>2 = น้อย</span>
                    <span class="flex items-center gap-1.5"><span class="w-2 h-2 rounded-full bg-slate-300 inline-block"></span>1 = น้อยสุด</span>
                </div>
                
                <form id="evalFormPopup" class="text-left w-full max-h-[54vh] sm:max-h-[58vh] lg:max-h-[60vh] 2xl:max-h-[64vh] overflow-y-auto px-1 sm:px-2 custom-scrollbar pb-4">
        `;

        let catIndex = 1;
        for (let cat in groups) {
            let displayNum = catIndex++;
            if (groups[cat] && groups[cat].length > 0) {
                const firstQ = groups[cat][0].question_text || '';
                const match = firstQ.match(/^(\d+)\./);
                if (match) {
                    displayNum = match[1];
                }
            }
            html += `
            <div class="mb-5 sm:mb-6">
                <div class="flex items-center gap-2.5 sm:gap-3 mb-3 sm:mb-4 sticky top-0 bg-white dark:bg-slate-900 py-2.5 z-10 border-b border-slate-200 dark:border-slate-800">
                    <div class="w-7 h-7 sm:w-8 sm:h-8 rounded-full bg-indigo-50 dark:bg-slate-800 text-indigo-600 dark:text-indigo-400 border border-indigo-100 dark:border-slate-700 flex items-center justify-center font-medium text-xs sm:text-sm shrink-0">${displayNum}</div>
                    <h3 class="font-medium text-slate-800 dark:text-slate-100 text-sm sm:text-base md:text-lg leading-snug">${escapeHtml(cat)}</h3>
                </div>
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 sm:gap-4 2xl:gap-5">
            `;
            groups[cat].forEach(q => {
                html += `
                    <div class="bg-white dark:bg-slate-800 p-3.5 sm:p-4 md:p-5 rounded-2xl border border-slate-200/80 dark:border-slate-700 shadow-xs q-item-popup flex flex-col justify-between transition-all hover:border-indigo-200" data-qid="${q.id}">
                        <p class="text-slate-700 dark:text-slate-200 font-normal mb-3.5 sm:mb-4 text-[13.5px] sm:text-sm md:text-base leading-relaxed">${escapeHtml(q.question_text)}</p>
                        <div class="grid grid-cols-5 gap-1.5 sm:gap-2">
                `;
                [5, 4, 3, 2, 1].forEach(v => {
                    html += `
                            <label class="relative cursor-pointer block">
                                <input type="radio" name="q_${q.id}" value="${v}" class="peer sr-only" required>
                                <div class="eval-score-btn w-full min-h-[50px] sm:min-h-[56px] py-1.5 px-1 rounded-xl sm:rounded-2xl flex flex-col items-center justify-center text-center">
                                    <span class="eval-score-num font-semibold text-base sm:text-lg leading-tight">${v}</span>
                                    <span class="eval-score-label text-[10px] sm:text-[11px] font-light leading-tight mt-0.5 whitespace-nowrap">${scoreLabels[v]}</span>
                                </div>
                            </label>
                    `;
                });
                html += `
                        </div>
                    </div>
                `;
            });
            html += `</div></div>`;
        }

        html += `
                    <div class="mt-2 mb-1">
                        <label class="block font-medium text-slate-700 dark:text-slate-200 mb-2 text-xs sm:text-sm">ข้อเสนอแนะเพิ่มเติม (ถ้ามี)</label>
                        <textarea id="suggestionPopup" class="w-full bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 text-slate-800 dark:text-slate-100 focus:bg-white dark:focus:bg-slate-900 rounded-xl p-3 text-xs sm:text-sm font-light focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 outline-none transition-all" rows="2" placeholder="พิมพ์ข้อเสนอแนะของคุณที่นี่..."></textarea>
                    </div>
                </form>
            </div>
        `;

        let walkinCompleted = false;
        let lastWalkinSlipData = null;

        Swal.fire({
            title: '<div class="text-lg sm:text-xl md:text-2xl font-medium text-slate-800 dark:text-white tracking-tight text-left leading-snug">ประเมิน: ' + escapeHtml(title) + '</div>',
            html: html,
            showConfirmButton: true,
            confirmButtonText: '<i class="ph-bold ph-check-circle text-lg"></i> <span>ตกลง</span>',
            showCancelButton: true,
            cancelButtonText: 'ยกเลิก',
            customClass: {
                popup: 'eval-swal-popup shadow-2xl border border-slate-100 dark:border-slate-800',
                confirmButton: 'bg-indigo-600 hover:bg-indigo-700 text-white font-medium py-3 sm:py-3.5 px-6 rounded-xl sm:rounded-2xl flex items-center justify-center gap-2 shadow-lg shadow-indigo-200 transition-all !border-0 text-sm sm:text-base cursor-pointer',
                cancelButton: 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-600 dark:text-slate-300 font-medium py-3 sm:py-3.5 px-6 rounded-xl sm:rounded-2xl transition-all text-sm sm:text-base cursor-pointer'
            },
            buttonsStyling: false,
            didOpen: () => {
                const formEl = document.getElementById('evalFormPopup');
                const countEl = document.getElementById('evalAnsweredCount');
                if (formEl && countEl) {
                    formEl.addEventListener('change', () => {
                        const answered = document.querySelectorAll('.q-item-popup input[type="radio"]:checked').length;
                        countEl.textContent = String(answered);
                        Swal.resetValidationMessage();
                    });
                }
            },
            preConfirm: async () => {
                const answers = [];
                const qItems = document.querySelectorAll('.q-item-popup');
                for (let item of qItems) {
                    const qid = item.getAttribute('data-qid');
                    const selected = document.querySelector(`input[name="q_${qid}"]:checked`);
                    if (!selected) {
                        item.scrollIntoView({ behavior: 'smooth', block: 'center' });
                        Swal.showValidationMessage('กรุณาตอบแบบประเมินให้ครบทุกข้อ');
                        return false;
                    }
                    answers.push({
                        question_id: qid,
                        score: parseInt(selected.value)
                    });
                }
                const suggestion = document.getElementById('suggestionPopup').value;

                Swal.showLoading();

                try {
                    if (!walkinCompleted) {
                        // 1. Submit walkinCheckin FIRST (only once across retries)
                        const resChk = await fetch('api/index.php', { method: 'POST', body: formData });
                        const resultChk = await resChk.json();
                        
                        if (!resultChk.success && resultChk.code !== 'already_checked_in') {
                            Swal.showValidationMessage(resultChk.message || 'เกิดข้อผิดพลาดในการลงทะเบียน');
                            return false;
                        }
                        walkinCompleted = true;
                        if (resultChk.slip_data) {
                            lastWalkinSlipData = resultChk.slip_data;
                        }
                    }
                    
                    const student_id = lastWalkinSlipData ? lastWalkinSlipData.student_id : null;
                    if (!student_id) {
                        Swal.showValidationMessage('ไม่สามารถดึงรหัสผู้เข้าร่วมได้');
                        return false;
                    }
                    
                    // 2. Submit Eval
                    const fdEval = new FormData();
                    fdEval.append('action', 'submitEvaluation');
                    fdEval.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                    fdEval.append('activity_id', actId);
                    fdEval.append('student_id', student_id);
                    fdEval.append('suggestion', suggestion);
                    fdEval.append('answers', JSON.stringify(answers));

                    const resEval = await fetch('api/index.php', { method: 'POST', body: fdEval });
                    const resultEval = await resEval.json();

                    if (!resultEval.success) {
                        Swal.showValidationMessage(resultEval.message || 'เกิดข้อผิดพลาดในการบันทึกแบบประเมิน');
                        return false;
                    }
                    return lastWalkinSlipData || true;
                } catch (error) {
                    console.error('Network error:', error);
                    Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + (error.message || error));
                    return false;
                }
            }
        }).then((result) => {
            if (result.isConfirmed) {
                if (result.value && typeof result.value === 'object') {
                    showDigitalSlipModal(result.value);
                } else {
                    Swal.fire({
                        icon: 'success',
                        title: 'สำเร็จ!',
                        text: 'บันทึกข้อมูลการเข้าร่วมและแบบประเมินเรียบร้อยแล้ว',
                        confirmButtonText: 'ตกลง',
                        confirmButtonColor: '#4f46e5'
                    }).then(() => {
                        window.location.reload();
                    });
                }
            }
        });
    }
</script>

<?php include 'includes/footer.php'; ?>

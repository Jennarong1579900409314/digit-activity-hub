<?php
require_once __DIR__ . '/../config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';

// Fetch news directly via SSR (Instant render, SEO friendly & social link sharing)
$homeNewsList = [];
try {
    $stmtNews = $pdo->query("
        SELECT n.* 
        FROM (
            SELECT id FROM news ORDER BY CASE WHEN sort_order > 0 THEN sort_order ELSE 999999 END ASC, created_at DESC LIMIT 4
        ) tmp
        JOIN news n ON tmp.id = n.id
        ORDER BY CASE WHEN n.sort_order > 0 THEN n.sort_order ELSE 999999 END ASC, n.created_at DESC
    ");
    $homeNewsList = $stmtNews->fetchAll(PDO::FETCH_ASSOC);
    // Offload large inline Base64 news images (>20KB) to static files on disk so index.php drops from 14.5MB to ~85KB
    $newsCacheDir = __DIR__ . '/../uploads/news_cache';
    if (!is_dir($newsCacheDir)) {
        @mkdir($newsCacheDir, 0755, true);
    }
    foreach ($homeNewsList as &$newsItem) {
        if (!empty($newsItem['image']) && str_starts_with($newsItem['image'], 'data:image/') && strlen($newsItem['image']) > 20000) {
            if (preg_match('#^data:image/([a-zA-Z0-9+]+);base64,(.+)$#s', $newsItem['image'], $m)) {
                $ext = strtolower($m[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                if (!in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
                $hash = substr(md5($newsItem['id'] . '_' . strlen($newsItem['image'])), 0, 12);
                $relFile = 'uploads/news_cache/news_' . (int)$newsItem['id'] . '_' . $hash . '.' . $ext;
                $absFile = __DIR__ . '/../' . $relFile;
                if (!file_exists($absFile)) {
                    $decodedBin = base64_decode($m[2]);
                    if ($decodedBin !== false) {
                        @file_put_contents($absFile, $decodedBin);
                    }
                }
                if (file_exists($absFile)) {
                    $newsItem['image'] = $relFile;
                }
            }
        }
    }
    unset($newsItem);
} catch (Exception $e) {
    $homeNewsList = [];
}

// Fetch open activities & evaluation questions Server-Side (SSR) for 0ms instant rendering and Private DNS / offline resilience
require_once __DIR__ . '/../config/cloud_sync.php';
$homeActivitiesList = [];
$homeActivityQuestionsMap = [];
$homeCurrentStudent = null;
try {
    $ssrSnapshot = getDigitOpenActivitiesSnapshot($pdo);
    $homeActivitiesList = $ssrSnapshot['activities'] ?? [];
    $homeActivityQuestionsMap = $ssrSnapshot['questions'] ?? [];
    syncOpenActivitiesToCloud($pdo, false);
    $sessSid = $_SESSION['portfolio_student_id'] ?? $_SESSION['student_id'] ?? '';
    $myRegisteredActivityIds = [];
    if (!empty($sessSid)) {
        $stmtStuSsr = $pdo->prepare("SELECT student_id, first_name, last_name, major, faculty, program_type, pdpa_accepted FROM students WHERE student_id = ? LIMIT 1");
        $stmtStuSsr->execute([$sessSid]);
        $stuRowSsr = $stmtStuSsr->fetch(PDO::FETCH_ASSOC);
        if ($stuRowSsr) {
            $homeCurrentStudent = [
                'id' => $stuRowSsr['student_id'],
                'student_id' => $stuRowSsr['student_id'],
                'name' => trim(($stuRowSsr['first_name'] ?? '') . ' ' . ($stuRowSsr['last_name'] ?? '')),
                'major' => $stuRowSsr['major'] ?? '',
                'faculty' => $stuRowSsr['faculty'] ?? 'คณะเทคโนโลยีดิจิทัล',
                'program_type' => $stuRowSsr['program_type'] ?? '',
                'pdpa_accepted' => (int)($stuRowSsr['pdpa_accepted'] ?? 0)
            ];
        }
        try {
            $stmtRegActs = $pdo->prepare("
                SELECT activity_id FROM checkins WHERE student_id = ?
                UNION
                SELECT activity_id FROM registrations WHERE student_id = ?
            ");
            $stmtRegActs->execute([$sessSid, $sessSid]);
            $myRegisteredActivityIds = array_map('intval', $stmtRegActs->fetchAll(PDO::FETCH_COLUMN));
        } catch (Throwable $e) {}
    }
} catch (Exception $e) {
    $homeActivitiesList = [];
}

// Meta tags for SEO & Link Sharing
$page_title = "ระบบจัดการกิจกรรมและข่าวสารนักศึกษา | DIGIT.CRRU";
$page_description = "ระบบจัดการกิจกรรมนักศึกษา เช็คชื่อเข้าร่วมกิจกรรม สะสมชั่วโมงกิจกรรม และติดตามข่าวสารประชาสัมพันธ์ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย";
if (!empty($homeNewsList)) {
    $firstNews = $homeNewsList[0];
    $cleanText = strip_tags($firstNews['content']);
    $page_description = "ข่าวล่าสุด: " . $firstNews['title'] . " - " . mb_substr($cleanText, 0, 120) . "...";
    if (!empty($firstNews['image'])) {
        $og_image = $firstNews['image'];
    }
}
$og_title = "คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย | DIGIT.CRRU";
$og_description = $page_description;
?>

<?php include 'includes/header.php'; ?>

<?php include 'includes/navbar.php'; ?>

<style>
/* Activity Card Calendar Date Header — Classic Vivid Red */
.lp-date-header,
.lp-date-header.lp-date-header-open {
    background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%) !important;
    color: #ffffff !important;
    font-weight: 700;
    border-bottom: 1px solid rgba(185, 28, 28, 0.25);
    text-shadow: 0 1px 1px rgba(127, 29, 29, 0.2);
}
.dark .lp-date-header,
.dark .lp-date-header.lp-date-header-open {
    background: linear-gradient(135deg, #dc2626 0%, #b91c1c 100%) !important;
    color: #ffffff !important;
    border-bottom: 1px solid rgba(254, 202, 202, 0.14);
}

/* Activity Card Right Panel — Vivid Status, Countdown & Action Styling */
.act-stat-box {
    border-radius: 0.875rem;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
}
.act-stat-box--upcoming {
    background: linear-gradient(135deg, #eef2ff 0%, #e0e7ff 100%);
    border: 1.5px solid #a5b4fc;
    box-shadow: 0 3px 10px -4px rgba(79, 70, 229, 0.22);
}
.act-stat-box--upcoming .act-stat-dot {
    background-color: #4f46e5;
    box-shadow: 0 0 0 3.5px rgba(79, 70, 229, 0.2);
}
.act-stat-box--upcoming .act-stat-label { color: #3730a3; }
.act-stat-box--upcoming .act-stat-num { color: #312e81; }
.act-stat-box--upcoming .act-stat-unit { color: #4338ca; }

.act-stat-box--open {
    background: linear-gradient(135deg, #ecfdf5 0%, #d1fae5 100%);
    border: 1.5px solid #6ee7b7;
    box-shadow: 0 3px 10px -4px rgba(16, 185, 129, 0.25);
}
.act-stat-box--open .act-stat-dot {
    background-color: #10b981;
    box-shadow: 0 0 0 3.5px rgba(16, 185, 129, 0.22);
}
.act-stat-box--open .act-stat-label { color: #065f46; }
.act-stat-box--open .act-stat-num { color: #064e3b; }
.act-stat-box--open .act-stat-unit { color: #047857; }

.dark .act-stat-box--upcoming {
    background: linear-gradient(135deg, rgba(49, 46, 129, 0.52) 0%, rgba(30, 27, 75, 0.78) 100%);
    border-color: rgba(129, 140, 248, 0.5);
    box-shadow: 0 3px 12px -4px rgba(0, 0, 0, 0.45);
}
.dark .act-stat-box--upcoming .act-stat-dot {
    background-color: #818cf8;
    box-shadow: 0 0 0 3.5px rgba(129, 140, 248, 0.26);
}
.dark .act-stat-box--upcoming .act-stat-label { color: #c7d2fe; }
.dark .act-stat-box--upcoming .act-stat-num { color: #ffffff; }
.dark .act-stat-box--upcoming .act-stat-unit { color: #a5b4fc; }

.dark .act-stat-box--open {
    background: linear-gradient(135deg, rgba(6, 78, 59, 0.55) 0%, rgba(2, 44, 34, 0.78) 100%);
    border-color: rgba(52, 211, 153, 0.5);
    box-shadow: 0 3px 12px -4px rgba(0, 0, 0, 0.45);
}
.dark .act-stat-box--open .act-stat-dot {
    background-color: #34d399;
    box-shadow: 0 0 0 3.5px rgba(52, 211, 153, 0.25);
}
.dark .act-stat-box--open .act-stat-label { color: #a7f3d0; }
.dark .act-stat-box--open .act-stat-num { color: #ffffff; }
.dark .act-stat-box--open .act-stat-unit { color: #6ee7b7; }

/* Countdown Box States */
.act-countdown-box {
    border-radius: 0.875rem;
    transition: background 0.25s ease, border-color 0.25s ease, box-shadow 0.25s ease;
}
.act-countdown-box--waiting {
    background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
    border: 1.5px solid #fbbf24;
    box-shadow: 0 4px 12px -4px rgba(245, 158, 11, 0.28);
}
.act-countdown-box--waiting .act-countdown-time { color: #1e1b4b; }
.act-countdown-box--waiting .act-countdown-sep { color: #d97706; }
.act-countdown-box--waiting .act-countdown-sec { color: #ea580c; }
.act-countdown-box--waiting .act-countdown-unit { color: #92400e; }

.act-countdown-box--prereg {
    background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    border: 1.5px solid #60a5fa;
    box-shadow: 0 4px 12px -4px rgba(37, 99, 235, 0.24);
}
.act-countdown-box--prereg .act-countdown-time { color: #1e3a8a; }
.act-countdown-box--prereg .act-countdown-sep { color: #3b82f6; }
.act-countdown-box--prereg .act-countdown-sec { color: #4f46e5; }
.act-countdown-box--prereg .act-countdown-unit { color: #1d4ed8; }

.act-countdown-box--closing {
    background: linear-gradient(135deg, #fff1f2 0%, #ffe4e6 100%);
    border: 1.5px solid #fb7185;
    box-shadow: 0 4px 12px -4px rgba(225, 29, 72, 0.24);
}
.act-countdown-box--closing .act-countdown-time { color: #881337; }
.act-countdown-box--closing .act-countdown-sep { color: #f43f5e; }
.act-countdown-box--closing .act-countdown-sec { color: #e11d48; }
.act-countdown-box--closing .act-countdown-unit { color: #9f1239; }

.dark .act-countdown-box--waiting {
    background: linear-gradient(135deg, rgba(120, 53, 15, 0.42) 0%, rgba(69, 26, 3, 0.68) 100%);
    border-color: rgba(251, 191, 36, 0.52);
    box-shadow: 0 4px 14px -4px rgba(0, 0, 0, 0.5);
}
.dark .act-countdown-box--waiting .act-countdown-time { color: #fef3c7; }
.dark .act-countdown-box--waiting .act-countdown-sep { color: #f59e0b; }
.dark .act-countdown-box--waiting .act-countdown-sec { color: #fbbf24; }
.dark .act-countdown-box--waiting .act-countdown-unit { color: #fcd34d; }

.dark .act-countdown-box--prereg {
    background: linear-gradient(135deg, rgba(30, 58, 138, 0.48) 0%, rgba(23, 37, 84, 0.72) 100%);
    border-color: rgba(96, 165, 250, 0.5);
    box-shadow: 0 4px 14px -4px rgba(0, 0, 0, 0.5);
}
.dark .act-countdown-box--prereg .act-countdown-time { color: #dbeafe; }
.dark .act-countdown-box--prereg .act-countdown-sep { color: #60a5fa; }
.dark .act-countdown-box--prereg .act-countdown-sec { color: #93c5fd; }
.dark .act-countdown-box--prereg .act-countdown-unit { color: #93c5fd; }

.dark .act-countdown-box--closing {
    background: linear-gradient(135deg, rgba(136, 19, 55, 0.46) 0%, rgba(76, 5, 25, 0.72) 100%);
    border-color: rgba(251, 113, 133, 0.52);
    box-shadow: 0 4px 14px -4px rgba(0, 0, 0, 0.5);
}
.dark .act-countdown-box--closing .act-countdown-time { color: #ffe4e6; }
.dark .act-countdown-box--closing .act-countdown-sep { color: #fb7185; }
.dark .act-countdown-box--closing .act-countdown-sec { color: #fda4af; }
.dark .act-countdown-box--closing .act-countdown-unit { color: #fda4af; }

/* Countdown Top Pill */
.act-countdown-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.375rem;
    padding: 0.22rem 0.72rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 600;
    line-height: 1.25;
    color: #ffffff;
}
.act-countdown-pill--waiting {
    background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%);
    box-shadow: 0 2px 6px rgba(234, 88, 12, 0.3);
}
.act-countdown-pill--prereg {
    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    box-shadow: 0 2px 6px rgba(79, 70, 229, 0.3);
}
.act-countdown-pill--closing {
    background: linear-gradient(135deg, #f43f5e 0%, #e11d48 100%);
    box-shadow: 0 2px 6px rgba(225, 29, 72, 0.3);
}

/* Action Buttons */
.act-btn-waiting {
    background: linear-gradient(135deg, #e2e8f0 0%, #dbeafe 100%);
    border: 1.5px solid #94a3b8;
    color: #1e293b;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.8), 0 2px 6px -2px rgba(15, 23, 42, 0.08);
}
.dark .act-btn-waiting {
    background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
    border-color: #64748b;
    color: #e2e8f0;
    box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.06);
}
.act-btn-checkin {
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
    border: 1px solid #4338ca;
    color: #ffffff;
    font-weight: 600;
    box-shadow: 0 4px 14px -3px rgba(79, 70, 229, 0.45);
    transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
}
.act-btn-checkin:hover {
    filter: brightness(1.06);
    transform: translateY(-1px);
    box-shadow: 0 6px 16px -3px rgba(79, 70, 229, 0.55);
}
.act-btn-prereg {
    background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
    border: 1px solid #1d4ed8;
    color: #ffffff;
    font-weight: 600;
    box-shadow: 0 4px 14px -3px rgba(37, 99, 235, 0.42);
    transition: transform 0.15s ease, box-shadow 0.15s ease, filter 0.15s ease;
}
.act-btn-prereg:hover {
    filter: brightness(1.06);
    transform: translateY(-1px);
    box-shadow: 0 6px 16px -3px rgba(37, 99, 235, 0.52);
}
</style>

<!-- Main Container -->
<div class="lp-canvas min-h-[calc(100vh-80px)] bg-[#fafafa] dark:bg-slate-950 pt-6 md:pt-8 pb-28 md:pb-14 font-sans overflow-x-hidden">
    
    <!-- Top Header: Contained in standard max-width with padding -->
    <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-10">
        <!-- Header & Banner (Minimalist Linear Pro) -->
        <div class="mb-7 sm:mb-9 pb-6 border-b border-slate-200 dark:border-slate-800 flex flex-col md:flex-row md:items-end md:justify-between gap-4 sm:gap-6">
            <div class="relative z-10">
                <div class="inline-flex items-center gap-2 px-2.5 py-1 rounded-md bg-indigo-50 dark:bg-indigo-950/60 border border-indigo-200 dark:border-indigo-800/80 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold tracking-wider uppercase mb-3">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-600 dark:bg-indigo-400"></span>
                    <span>DiGiT Activity Hub</span>
                </div>
                <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold lp-text-title tracking-tight mb-1.5 flex items-center gap-2.5">
                    <span>กิจกรรมและเช็กชื่อเข้าร่วม</span>
                    <i class="ph-fill ph-seal-check text-indigo-600 dark:text-indigo-400 text-2xl sm:text-3xl hidden sm:inline-block"></i>
                </h1>
                <p class="text-sm sm:text-base lp-text-muted font-normal max-w-2xl leading-relaxed">
                    สแกน QR Code หรือเลือกกิจกรรมเพื่อเช็กชื่อเข้าร่วมและติดตามชั่วโมงกิจกรรมอย่างเป็นระบบ
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <a href="<?= app_url('activity.php') ?>" class="lp-btn-secondary px-4 py-2 rounded-xl text-xs sm:text-sm inline-flex items-center gap-2">
                    <i class="ph-bold ph-clock-counter-clockwise text-indigo-600 dark:text-indigo-400"></i>
                    <span>ประวัติ & ชั่วโมงของฉัน</span>
                </a>
                <a href="#eligibility-banner-card" class="lp-btn-secondary px-3.5 py-2 rounded-xl text-xs sm:text-sm inline-flex items-center gap-1.5">
                    <i class="ph-bold ph-graduation-cap text-slate-600 dark:text-slate-300"></i>
                    <span>เกณฑ์จบหลักสูตร</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Activities / Empty State Section (Allows Edge-to-Edge 100% Full Width on Desktop / จอคอม) -->
    <div id="activities-outer-wrapper" class="w-full">
        <div id="activities-grid" class="w-full">
            <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-10 grid grid-cols-1 gap-4 sm:gap-6 w-full">
                <?php
                $thaiMonthsSsr = [
                    '01' => 'ม.ค.', '02' => 'ก.พ.', '03' => 'มี.ค.', '04' => 'เม.ย.', '05' => 'พ.ค.', '06' => 'มิ.ย.',
                    '07' => 'ก.ค.', '08' => 'ส.ค.', '09' => 'ก.ย.', '10' => 'ต.ค.', '11' => 'พ.ย.', '12' => 'ธ.ค.'
                ];
                $nowTsSsr = time();
                foreach ($homeActivitiesList as $actSsr):
                    $actDateSsr = (string)($actSsr['date'] ?? '');
                    $datePartsSsr = explode('-', $actDateSsr);
                    $yearTextSsr = isset($datePartsSsr[0]) && is_numeric($datePartsSsr[0]) ? ((int)$datePartsSsr[0] + 543) : '-';
                    $monthKeySsr = $datePartsSsr[1] ?? '';
                    $formattedMonthSsr = $thaiMonthsSsr[$monthKeySsr] ?? $monthKeySsr;
                    $dayTextSsr = $datePartsSsr[2] ?? '-';
                    $calHeaderSsr = trim($formattedMonthSsr . ' ' . $yearTextSsr);

                    $openTimeStr = (string)($actSsr['open_time'] ?? '');
                    $closeTimeStr = (string)($actSsr['close_time'] ?? '');
                    $endDateStrSsr = (!empty($actSsr['end_date']) && $actSsr['end_date'] !== '0000-00-00') ? (string)$actSsr['end_date'] : $actDateSsr;
                    $openTsSsr = ($openTimeStr !== '' && $openTimeStr !== '0000-00-00 00:00:00') ? strtotime($openTimeStr) : strtotime($actDateSsr . ' 00:00:00');
                    $closeTsSsr = ($closeTimeStr !== '' && $closeTimeStr !== '0000-00-00 00:00:00')
                        ? strtotime($closeTimeStr)
                        : ($endDateStrSsr !== '' ? strtotime($endDateStrSsr . ' 23:59:59') : 0);
                    $isOpenNowSsr = ($openTsSsr <= $nowTsSsr) && ($closeTsSsr === 0 || $closeTsSsr >= $nowTsSsr);

                    $safeTitleSsr = htmlspecialchars((string)($actSsr['title'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $safeLocSsr = htmlspecialchars((string)($actSsr['location'] ?: 'ไม่ได้กำหนดสถานที่'), ENT_QUOTES, 'UTF-8');
                    $safeDateSsr = htmlspecialchars($actDateSsr, ENT_QUOTES, 'UTF-8');
                    $safeEndDateSsr = htmlspecialchars((string)($actSsr['end_date'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $safeLatSsr = htmlspecialchars((string)($actSsr['lat'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $safeLngSsr = htmlspecialchars((string)($actSsr['lng'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $safeRadiusSsr = (int)($actSsr['radius'] ?? 500);
                    $safeEvalSsr = (int)($actSsr['eval_enabled'] ?? 1);
                    $safeMajorsSsr = htmlspecialchars((string)($actSsr['target_majors'] ?? ''), ENT_QUOTES, 'UTF-8');
                    $allowExternalSsr = !empty($actSsr['allow_external']) || (mb_stripos((string)($actSsr['target_majors'] ?? ''), 'บุคคลภายนอก', 0, 'UTF-8') !== false);
                    $jsArgSsr = static fn($v): string => htmlspecialchars(
                        json_encode((string)$v, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT),
                        ENT_QUOTES,
                        'UTF-8'
                    );
                    $participantCountSsr = (int)($actSsr['participant_count'] ?? 0);
                ?>
                <div class="lp-card rounded-2xl p-4 sm:p-5 transition-all duration-200 <?= $isOpenNowSsr ? 'lp-card-open' : '' ?> flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5 relative overflow-hidden group w-full" data-act-id="<?= (int)$actSsr['id'] ?>" data-is-open="<?= $isOpenNowSsr ? '1' : '0' ?>">
                    <div class="flex flex-row gap-3.5 sm:gap-5 flex-1 min-w-0 w-full">
                        <div class="shrink-0 flex flex-col items-center justify-start gap-2 w-16 sm:w-20 md:w-24">
                            <div class="w-full flex flex-col items-center justify-start h-fit border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900">
                                <div class="<?= $isOpenNowSsr ? 'lp-date-header lp-date-header-open' : 'lp-date-header' ?> w-full py-1 sm:py-1.5 text-center">
                                    <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider"><?= htmlspecialchars($calHeaderSsr) ?></span>
                                </div>
                                <div class="py-2 sm:py-3 flex flex-col items-center justify-center w-full bg-white dark:bg-slate-900 min-h-[46px] sm:min-h-[56px]">
                                    <span class="text-2xl sm:text-3xl font-bold lp-text-title tabular-nums leading-none tracking-tight"><?= htmlspecialchars($dayTextSsr) ?></span>
                                </div>
                            </div>
                        </div>
                        <div class="flex-1 min-w-0 flex flex-col justify-center gap-2 py-0.5">
                            <div class="flex flex-col">
                                <?php if ($isOpenNowSsr): ?>
                                <div class="lp-badge-open inline-flex items-center gap-1.5 w-fit px-2.5 py-0.5 rounded-full text-[11px] mb-1.5">
                                    <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                    <span>เปิดระบบ • กำลังเช็กชื่อ</span>
                                </div>
                                <?php endif; ?>
                                <h2 class="text-base sm:text-lg font-bold lp-text-title leading-snug"><?= $safeTitleSsr ?></h2>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 text-xs">
                                <div class="lp-subcard inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium lp-text-body">
                                    <i class="ph-bold ph-map-pin text-indigo-600 dark:text-indigo-400"></i>
                                    <span><?= $safeLocSsr ?></span>
                                </div>
                                <?php if ($allowExternalSsr): ?>
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-semibold bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/80">
                                    <i class="ph-bold ph-globe-hemisphere-east text-sm shrink-0"></i>
                                    <span>เปิดรับคนนอก</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <div class="flex flex-col sm:items-end justify-center shrink-0 sm:w-48 md:w-52 lg:w-56 gap-2.5 w-full border-t sm:border-t-0 sm:border-l border-slate-200 dark:border-slate-800 pt-3.5 sm:pt-0 sm:pl-4 xl:pl-5 mt-1 sm:mt-0">
                        <div class="act-stat-box <?= $isOpenNowSsr ? 'act-stat-box--open' : 'act-stat-box--upcoming' ?> w-full px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="act-stat-dot w-2.5 h-2.5 rounded-full shrink-0"></span>
                                <span class="act-stat-label text-[11px] sm:text-xs font-semibold truncate">
                                    <?= (!empty($actSsr['reg_enabled'])) ? 'ลงทะเบียนแล้ว' : ($isOpenNowSsr ? 'เช็กชื่อแล้ว' : 'ผู้เข้าร่วม') ?>
                                </span>
                            </div>
                            <div class="flex items-baseline gap-1 shrink-0">
                                <span class="participant-count-num act-stat-num text-xl sm:text-2xl font-bold tabular-nums leading-none" data-target-count="<?= $participantCountSsr ?>"><?= $participantCountSsr ?></span>
                                <span class="act-stat-unit text-xs font-semibold">คน</span>
                            </div>
                        </div>
                        <?php if (!$isOpenNowSsr || ($closeTsSsr > 0 && $closeTsSsr > $nowTsSsr)): ?>
                        <div class="countdown-timer w-full flex items-center justify-center" 
                             data-start="<?= (int)(!empty($actSsr['created_at']) ? strtotime($actSsr['created_at']) : ($openTsSsr - 7*86400)) * 1000 ?>" 
                             data-target="<?= (int)($openTsSsr * 1000) ?>" 
                             data-close="<?= (int)($closeTsSsr > 0 ? $closeTsSsr * 1000 : 0) ?>" 
                             data-act-id="<?= (int)$actSsr['id'] ?>"
                             data-act-reg-enabled="<?= !empty($actSsr['reg_enabled']) ? '1' : '0' ?>"
                             data-act-title="<?= $safeTitleSsr ?>"
                             data-act-date="<?= $safeDateSsr ?>"
                             data-act-end-date="<?= $safeEndDateSsr ?>"
                             data-act-lat="<?= $safeLatSsr ?>"
                             data-act-lng="<?= $safeLngSsr ?>"
                             data-act-radius="<?= $safeRadiusSsr ?>"
                             data-act-eval-enabled="<?= $safeEvalSsr ?>"
                             data-act-target-majors="<?= $safeMajorsSsr ?>"
                             data-act-allow-external="<?= $allowExternalSsr ? '1' : '0' ?>">
                        </div>
                        <?php endif; ?>
                        <?php
                        $isRegisteredSsr = in_array((int)$actSsr['id'], $myRegisteredActivityIds ?? [], true);
                        $regEnabledSsr = !empty($actSsr['reg_enabled']);
                        ?>
                        <div class="action-btn-container w-full" data-act-id="<?= (int)$actSsr['id'] ?>">
                        <?php if ($isRegisteredSsr): ?>
                            <?php if ($regEnabledSsr && !$isOpenNowSsr): ?>
                                <div class="flex flex-col gap-1.5 w-full">
                                    <button type="button" onclick="viewMyRegistrationSlip('<?= (int)$actSsr['id'] ?>')" class="btn-registered w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-3.5 rounded-xl text-xs sm:text-[13px] transition-colors shadow-xs flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                                        <i class="ph-fill ph-ticket text-base shrink-0"></i>
                                        <span>ลงทะเบียนแล้ว • บัตรคิว</span>
                                    </button>
                                    <button type="button" onclick="registerForAnotherStudent('<?= (int)$actSsr['id'] ?>', <?= $jsArgSsr($actSsr['title'] ?? '') ?>, false)" class="lp-btn-secondary w-full py-2 px-3 rounded-xl text-xs transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                                        <i class="ph-bold ph-user-plus text-sm text-indigo-600 dark:text-indigo-400 shrink-0"></i>
                                        <span>ลงทะเบียนให้เพื่อน</span>
                                    </button>
                                </div>
                            <?php elseif ($isOpenNowSsr): ?>
                                <button type="button" onclick="registerForAnotherStudent('<?= (int)$actSsr['id'] ?>', <?= $jsArgSsr($actSsr['title'] ?? '') ?>, true)" class="btn-registered act-btn-checkin w-full text-center py-2.5 sm:py-3 px-4 rounded-xl text-xs sm:text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer">
                                    <span>ลงทะเบียนเข้าร่วมกิจกรรม</span>
                                    <i class="ph-bold ph-arrow-right text-sm shrink-0"></i>
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn-register act-btn-waiting w-full font-semibold py-2.5 px-4 rounded-xl text-xs sm:text-sm cursor-not-allowed flex items-center justify-center gap-1.5" disabled>
                                    <i class="ph-bold ph-clock text-sm text-indigo-600 dark:text-indigo-400"></i>
                                    <span>รอเปิดเช็กชื่อ</span>
                                </button>
                            <?php endif; ?>
                        <?php elseif ($isOpenNowSsr): ?>
                            <button type="button" onclick="registerActivity('<?= (int)$actSsr['id'] ?>', <?= $jsArgSsr($actSsr['title'] ?? '') ?>, <?= $jsArgSsr($actDateSsr) ?>, <?= $jsArgSsr($actSsr['lat'] ?? '') ?>, <?= $jsArgSsr($actSsr['lng'] ?? '') ?>, '<?= $safeRadiusSsr ?>', '<?= $safeEvalSsr ?>', <?= $jsArgSsr($actSsr['end_date'] ?? '') ?>, <?= $jsArgSsr($actSsr['target_majors'] ?? '') ?>)" class="btn-register act-btn-checkin w-full text-center py-2.5 sm:py-3 px-4 rounded-xl text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer">
                                <span>เช็กชื่อเข้าร่วมกิจกรรม</span>
                                <i class="ph-bold ph-arrow-right text-sm"></i>
                            </button>
                        <?php elseif ($regEnabledSsr): ?>
                            <button type="button" onclick="registerForActivity('<?= (int)$actSsr['id'] ?>', <?= $jsArgSsr($actSsr['title'] ?? '') ?>)" class="btn-pre-register act-btn-prereg w-full py-2.5 px-4 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer">
                                <i class="ph-bold ph-note-pencil text-base"></i>
                                <span>ลงทะเบียนล่วงหน้า</span>
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-register act-btn-waiting w-full font-semibold py-2.5 px-4 rounded-xl text-xs sm:text-sm cursor-not-allowed flex items-center justify-center gap-1.5 text-center" disabled>
                                <i class="ph-bold ph-clock text-sm text-indigo-600 dark:text-indigo-400"></i>
                                <span>รอเปิดเช็กชื่อ</span>
                            </button>
                        <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Eligibility Section -->
    <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-10">
        <!-- Eligibility Header -->
        <div id="eligibility-home-section" class="mt-12 sm:mt-16 mb-5 sm:mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 sm:gap-4 fade-in">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl lp-badge-indigo flex items-center justify-center shrink-0 shadow-sm">
                    <i class="ph-fill ph-graduation-cap text-lg sm:text-xl text-indigo-600 dark:text-indigo-400"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-xl sm:text-2xl lg:text-3xl font-bold lp-text-title tracking-tight leading-tight whitespace-nowrap">
                        เกณฑ์การฝึกประสบการณ์วิชาชีพ
                    </h2>
                    <p class="lp-text-muted font-medium text-xs sm:text-sm mt-0.5 truncate">
                        ข้อกำหนดและจำนวนกิจกรรมที่ต้องเข้าร่วมก่อนสำเร็จการศึกษา / ออกฝึกงาน
                    </p>
                </div>
            </div>
            <a href="<?= app_url('eligibility.php') ?>"
                class="shrink-0 inline-flex items-center gap-1 sm:gap-1.5 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors whitespace-nowrap py-1 group">
                <span>ดูเกณฑ์และกิจกรรมทั้งหมด</span>
                <i class="ph-bold ph-arrow-right text-xs sm:text-sm group-hover:translate-x-0.5 transition-transform"></i>
            </a>
        </div>

        <!-- Eligibility Banner Card -->
        <div id="eligibility-banner-card" class="rounded-2xl sm:rounded-3xl relative overflow-hidden bg-slate-900 dark:bg-[#111114] border border-slate-800 text-white shadow-xl shadow-slate-950/10 mb-14 sm:mb-16 fade-in">
            
            <!-- Top Solid Accent Line -->
            <div class="absolute top-0 left-0 right-0 h-1 bg-indigo-600"></div>

            <!-- Watermark Background Icon -->
            <div class="absolute -right-6 -bottom-8 pointer-events-none text-white select-none" style="opacity: 0.04;">
                <i class="ph-fill ph-student text-[200px] sm:text-[240px]"></i>
            </div>

            <!-- Card Content Container -->
            <style>
                .home-elig-grid {
                    display: grid;
                    grid-template-columns: minmax(0, 1fr);
                    gap: 16px;
                    align-items: stretch;
                }
                .home-elig-card {
                    height: 100%;
                    display: flex;
                    flex-direction: column;
                    justify-content: space-between;
                }
                .home-elig-desktop-only {
                    display: none;
                }
                @media (min-width: 640px) {
                    .home-elig-desktop-only {
                        display: flex;
                    }
                    .home-elig-grid {
                        grid-template-columns: repeat(2, minmax(0, 1fr));
                    }
                    .home-elig-selfcheck-wrap {
                        grid-column: span 2 / span 2;
                    }
                }
                @media (min-width: 1024px) {
                    .home-elig-grid {
                        grid-template-columns: repeat(3, minmax(0, 1fr));
                        gap: 20px;
                    }
                    .home-elig-selfcheck-wrap {
                        grid-column: span 1 / span 1;
                    }
                }
            </style>
            <div class="p-4 sm:p-7 lg:p-10 relative z-10">
                <!-- Top Header Row (Full Width so all 3 cards below align top-to-bottom evenly) -->
                <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 mb-4 sm:mb-6">
                    <div>
                        <div class="inline-flex items-center gap-1.5 sm:gap-2 px-2.5 sm:px-3 py-0.5 sm:py-1 rounded-full bg-slate-800 border border-slate-700 text-indigo-400 text-[11px] sm:text-xs font-semibold mb-2 sm:mb-3">
                            <i class="ph-fill ph-seal-check text-xs sm:text-sm text-indigo-400"></i>
                            <span>ข้อกำหนดสำคัญ • คณะเทคโนโลยีดิจิทัล</span>
                        </div>
                        
                        <h3 class="text-lg sm:text-2xl lg:text-3xl font-bold text-white mb-1.5 sm:mb-2 leading-snug tracking-tight">
                            คุณสมบัติของผู้มีสิทธิเข้ารับการฝึกประสบการณ์วิชาชีพ
                        </h3>
                        
                        <p class="text-slate-300 text-xs sm:text-sm leading-relaxed font-normal max-w-2xl">
                            นักศึกษาจะต้องเข้าร่วมกิจกรรมบังคับและกิจกรรมทางเลือกให้ครบตามเกณฑ์ที่กำหนด ภายในภาคเรียนก่อนที่จะเข้ารับการฝึกประสบการณ์วิชาชีพ
                        </p>
                    </div>

                    <!-- Secondary Action aligned cleanly with Header on Tablet/Desktop -->
                    <div class="hidden sm:flex items-center shrink-0">
                        <a href="<?= app_url('eligibility.php') ?>"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-slate-800 hover:bg-slate-700 text-slate-200 border border-slate-700 font-medium rounded-xl transition-colors text-xs sm:text-sm group whitespace-nowrap">
                            <span>ดูรายชื่อกิจกรรมแยกตามชั้นปี</span>
                            <i class="ph-bold ph-arrow-right text-indigo-400 group-hover:translate-x-0.5 transition-transform"></i>
                        </a>
                    </div>
                </div>

                <!-- Mobile Only: Ultra-compact Mini Stat Pills (< sm) -->
                <div class="grid grid-cols-2 gap-2.5 sm:hidden mb-4">
                    <!-- Mini Pill 1: 4-Year Regular -->
                    <div class="rounded-xl bg-[#14161f] border border-slate-700/80 p-2.5 flex items-center justify-between relative overflow-hidden">
                        <div class="absolute top-0 left-0 bottom-0 w-1 bg-indigo-500"></div>
                        <div class="pl-1.5 min-w-0">
                            <div class="flex items-center gap-1 text-indigo-400 text-xs font-bold leading-tight">
                                <i class="ph-fill ph-books text-xs shrink-0"></i>
                                <span class="truncate">หลักสูตร 4 ปี</span>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">สะสมครบ 3 ปี</p>
                        </div>
                        <div class="text-right shrink-0 pl-1">
                            <span class="text-base font-black text-white tabular-nums leading-none">41</span>
                            <span class="text-[9px] text-indigo-400 block font-semibold leading-tight">กิจกรรม</span>
                        </div>
                    </div>

                    <!-- Mini Pill 2: 4-Year Transfer -->
                    <div class="rounded-xl bg-[#1a1714] border border-slate-700/80 p-2.5 flex items-center justify-between relative overflow-hidden">
                        <div class="absolute top-0 left-0 bottom-0 w-1 bg-amber-500"></div>
                        <div class="pl-1.5 min-w-0">
                            <div class="flex items-center gap-1 text-amber-400 text-xs font-bold leading-tight">
                                <i class="ph-fill ph-student text-xs shrink-0"></i>
                                <span class="truncate">เทียบโอน</span>
                            </div>
                            <p class="text-[10px] text-slate-400 truncate mt-0.5">ก่อนออกฝึกงาน</p>
                        </div>
                        <div class="text-right shrink-0 pl-1">
                            <span class="text-base font-black text-white tabular-nums leading-none">18</span>
                            <span class="text-[9px] text-amber-400 block font-semibold leading-tight">กิจกรรม</span>
                        </div>
                    </div>
                </div>

                <!-- Equal-Height 3-Card Row (All 3 cards align flush top & bottom on Desktop) -->
                <div class="home-elig-grid">
                    <!-- Card 1: 4-Year Regular (Tablet & Desktop) -->
                    <div class="home-elig-card home-elig-desktop-only rounded-2xl bg-[#14161f] border border-slate-700/80 hover:border-indigo-500/60 p-5 transition-all duration-200 relative overflow-hidden group">
                        <div class="absolute top-0 left-0 right-0 h-1 bg-indigo-500"></div>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-indigo-950 border border-indigo-800 text-indigo-400 flex items-center justify-center shrink-0 text-lg">
                                        <i class="ph-fill ph-books"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-base font-bold text-white tracking-tight leading-tight">หลักสูตร 4 ปี</h4>
                                        <p class="text-[11px] text-slate-400">ภาคปกติ (ชั้นปี 1 - 3)</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-indigo-300 bg-indigo-950/80 px-2.5 py-0.5 rounded-md border border-indigo-800/80 shrink-0">
                                    4 ปีปกติ
                                </span>
                            </div>

                            <div class="py-3 px-3.5 rounded-xl bg-slate-900/90 border border-slate-800 flex items-baseline justify-between mb-3.5">
                                <span class="text-xs text-slate-400 font-medium">เกณฑ์สะสมขั้นต่ำ</span>
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-3xl font-extrabold text-white tabular-nums tracking-tight">41</span>
                                    <span class="text-xs font-semibold text-indigo-400">กิจกรรมขึ้นไป</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-3 border-t border-slate-800/80 text-xs">
                            <div class="flex items-center gap-2 text-slate-300">
                                <i class="ph-bold ph-check text-emerald-400 text-xs shrink-0"></i>
                                <span class="text-[11px] leading-snug">รวมกิจกรรมบังคับและกิจกรรมทางเลือก</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-400">
                                <i class="ph-bold ph-calendar text-indigo-400 text-xs shrink-0"></i>
                                <span class="text-[11px] leading-snug">สะสมครบตลอด 3 ปีการศึกษา</span>
                            </div>
                        </div>
                    </div>

                    <!-- Card 2: 4-Year Transfer (Tablet & Desktop) -->
                    <div class="home-elig-card home-elig-desktop-only rounded-2xl bg-[#1a1714] border border-slate-700/80 hover:border-amber-500/60 p-5 transition-all duration-200 relative overflow-hidden group">
                        <div class="absolute top-0 left-0 right-0 h-1 bg-amber-500"></div>
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3.5">
                                <div class="flex items-center gap-2.5 min-w-0">
                                    <div class="w-9 h-9 rounded-xl bg-amber-950 border border-amber-800 text-amber-400 flex items-center justify-center shrink-0 text-lg">
                                        <i class="ph-fill ph-student"></i>
                                    </div>
                                    <div class="min-w-0">
                                        <h4 class="text-base font-bold text-white tracking-tight leading-tight">หลักสูตรเทียบโอน</h4>
                                        <p class="text-[11px] text-slate-400">เทียบโอน (ปวส. ต่อเนื่อง)</p>
                                    </div>
                                </div>
                                <span class="text-[11px] font-semibold text-amber-300 bg-amber-950/80 px-2.5 py-0.5 rounded-md border border-amber-800/80 shrink-0">
                                    เทียบโอน
                                </span>
                            </div>

                            <div class="py-3 px-3.5 rounded-xl bg-slate-900/90 border border-slate-800 flex items-baseline justify-between mb-3.5">
                                <span class="text-xs text-slate-400 font-medium">เกณฑ์สะสมขั้นต่ำ</span>
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-3xl font-extrabold text-white tabular-nums tracking-tight">18</span>
                                    <span class="text-xs font-semibold text-amber-400">กิจกรรมขึ้นไป</span>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-1.5 pt-3 border-t border-slate-800/80 text-xs">
                            <div class="flex items-center gap-2 text-slate-300">
                                <i class="ph-bold ph-check text-emerald-400 text-xs shrink-0"></i>
                                <span class="text-[11px] leading-snug">รวมกิจกรรมบังคับและกิจกรรมทางเลือก</span>
                            </div>
                            <div class="flex items-center gap-2 text-slate-400">
                                <i class="ph-bold ph-clock text-amber-400 text-xs shrink-0"></i>
                                <span class="text-[11px] leading-snug">สะสมครบก่อนภาคเรียนออกฝึกงาน</span>
                            </div>
                        </div>
                    </div>

                    <!-- Card 3: Quick Student Eligibility Checker Card -->
                    <div class="home-elig-selfcheck-wrap">
                        <div class="home-elig-card bg-slate-800 dark:bg-[#18181b] border border-slate-700/80 hover:border-indigo-500/60 rounded-2xl p-4 sm:p-5 relative overflow-hidden transition-all duration-200">
                            <div class="absolute top-0 left-0 right-0 h-1 bg-indigo-500"></div>

                            <!-- Input Form View -->
                            <div id="home-eligibility-form-box">
                                <div class="flex items-center justify-between gap-2 mb-1.5 sm:mb-2">
                                    <div class="flex items-center gap-1.5 sm:gap-2 text-indigo-400 font-bold text-xs sm:text-sm">
                                        <i class="ph-bold ph-identification-card text-base sm:text-lg shrink-0"></i>
                                        <span>ตรวจสอบสิทธิ์ของฉัน</span>
                                    </div>
                                    <span class="text-[10px] sm:text-[11px] font-semibold text-slate-300 bg-slate-900 px-2 py-0.5 rounded-md border border-slate-700 tracking-wide shrink-0">
                                        Self Check
                                    </span>
                                </div>
                                <p class="text-[11px] sm:text-xs text-slate-300 leading-relaxed mb-3 sm:mb-4 font-normal">
                                    กรอกรหัสนักศึกษาเพื่อตรวจสอบประวัติและจำนวนกิจกรรมสะสมตามเกณฑ์ทันที
                                </p>

                                <?php $hasSessionStudent = !empty($homeCurrentStudent['student_id']); ?>
                                <?php if ($hasSessionStudent): ?>
                                <!-- Single Primary Quick Check Card for Logged-in Student -->
                                <div id="home-session-student-box" class="mb-2.5 p-3 rounded-xl bg-slate-900 border border-slate-700 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="min-w-0">
                                            <p class="text-xs sm:text-sm font-semibold text-white truncate"><?= htmlspecialchars($homeCurrentStudent['name']) ?></p>
                                            <p class="text-[11px] text-indigo-400 font-mono"><?= htmlspecialchars($homeCurrentStudent['student_id']) ?></p>
                                        </div>
                                        <span class="text-[10px] font-semibold text-emerald-300 bg-emerald-950/80 border border-emerald-800/80 px-2 py-0.5 rounded shrink-0">บัญชีของคุณ</span>
                                    </div>
                                    <button type="button" id="home-session-check-btn"
                                        onclick="runInstantHomeEligibilityCheck('<?= htmlspecialchars($homeCurrentStudent['student_id']) ?>', this)"
                                        class="w-full py-2 sm:py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer transition-colors shadow-sm">
                                        <i class="ph-bold ph-check-circle text-sm sm:text-base shrink-0"></i>
                                        <span>ตรวจสอบสิทธิ์ของฉันทันที</span>
                                    </button>
                                </div>
                                <div class="text-center mb-2">
                                    <button type="button" id="home-toggle-other-form-btn" onclick="toggleHomeOtherStudentForm()"
                                        class="text-[11px] text-slate-400 hover:text-indigo-400 transition cursor-pointer inline-flex items-center gap-1">
                                        <span>หรือค้นหารหัสนักศึกษาอื่น</span>
                                        <i class="ph-bold ph-caret-down text-[10px]"></i>
                                    </button>
                                </div>
                                <?php endif; ?>

                                <div id="home-other-student-form-wrap" class="<?= $hasSessionStudent ? 'hidden pt-1' : '' ?>">
                                    <form id="home-eligibility-quick-form" onsubmit="handleHomeEligibilitySubmit(event)" action="<?= app_url('eligibility.php') ?>" method="GET" class="space-y-2.5 sm:space-y-3">
                                        <div class="relative">
                                            <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-xs sm:text-sm"></i>
                                            <input type="text" id="home-eligibility-input" name="student_id" required inputmode="numeric" placeholder="กรอกรหัสนักศึกษา เช่น 651463..."
                                                value="<?= htmlspecialchars($homeCurrentStudent['student_id'] ?? '') ?>"
                                                class="w-full pl-9 pr-3 py-2 sm:py-2.5 rounded-xl bg-slate-900 border border-slate-700 text-white placeholder-slate-400 text-xs sm:text-sm font-mono focus:border-indigo-500 focus:outline-none transition">
                                        </div>
                                        <button type="submit" id="home-eligibility-btn"
                                            class="w-full py-2 sm:py-2.5 px-4 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer transition-colors shadow-sm">
                                            <i class="ph-bold ph-check-circle text-sm sm:text-base shrink-0"></i>
                                            <span>ตรวจสอบสิทธิ์กิจกรรม</span>
                                        </button>
                                    </form>
                                </div>
                                <div id="home-eligibility-error-msg" class="text-xs text-rose-400 mt-2 font-medium hidden"></div>
                            </div>

                            <!-- Live Inline Result Box (Rendered dynamically when checked!) -->
                            <div id="home-eligibility-result-box" class="hidden">
                                <div class="flex items-center justify-between gap-2 mb-2.5 pb-2 border-b border-slate-700/80">
                                    <div class="min-w-0">
                                        <h4 id="her-fullname" class="text-xs sm:text-sm font-bold text-white truncate">ชื่อ-นามสกุล</h4>
                                        <p id="her-subinfo" class="text-[11px] text-indigo-400 font-mono truncate">651463... • สาขา</p>
                                    </div>
                                    <button type="button" onclick="resetHomeEligibilityForm()" class="text-slate-400 hover:text-white p-1 rounded-lg text-xs cursor-pointer" title="ค้นหารหัสอื่น">
                                        <i class="ph-bold ph-arrow-counter-clockwise text-sm"></i>
                                    </button>
                                </div>

                                <div id="her-status-badge" class="mb-3 p-2.5 rounded-xl text-xs flex items-center gap-2 font-medium">
                                    <!-- Status filled dynamically -->
                                </div>

                                <div class="grid grid-cols-2 gap-2 mb-2 text-center">
                                    <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-700/80">
                                        <span class="text-[10px] text-slate-400 font-medium block">กิจกรรมบังคับ</span>
                                        <p class="mt-0.5 tabular-nums leading-tight">
                                            <span id="her-mandatory-count" class="text-lg sm:text-xl font-extrabold text-white">0</span>
                                            <span id="her-mandatory-req" class="text-[11px] font-medium text-slate-400">/ 0</span>
                                        </p>
                                    </div>
                                    <div class="p-2.5 rounded-xl bg-slate-900 border border-slate-700/80">
                                        <span class="text-[10px] text-slate-400 font-medium block">กิจกรรมทางเลือก</span>
                                        <p class="mt-0.5 tabular-nums leading-tight">
                                            <span id="her-elective-count" class="text-lg sm:text-xl font-extrabold text-white">0</span>
                                            <span id="her-elective-req" class="text-[11px] font-medium text-slate-400">/ 0</span>
                                        </p>
                                    </div>
                                </div>
                                <p id="her-sub-note" class="text-[10px] text-slate-400 text-center mb-3 hidden"></p>

                                <div class="space-y-2 mt-2.5">
                                    <a id="her-view-full-btn" href="<?= app_url('eligibility.php') ?>" class="w-full py-2.5 px-3 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white font-semibold text-xs flex items-center justify-center gap-1.5 transition shadow-sm">
                                        <span>ดูเช็คลิสต์กิจกรรมทั้งหมด (หน้ารวมเกณฑ์)</span>
                                        <i class="ph-bold ph-arrow-right text-xs"></i>
                                    </a>
                                    <button type="button" onclick="resetHomeEligibilityForm()" class="w-full py-1.5 text-center text-xs text-slate-400 hover:text-slate-200 transition cursor-pointer">
                                        ตรวจสอบรหัสนักศึกษาอื่น
                                    </button>
                                </div>
                            </div>

                            <div class="mt-4 pt-3 border-t border-slate-700/80 flex items-center justify-between gap-2 text-xs">
                                <span class="inline-flex items-center gap-1.5 text-slate-300 font-medium whitespace-nowrap text-[11px] sm:text-xs">
                                    <i class="ph-fill ph-check-circle text-emerald-400 text-sm shrink-0"></i>
                                    <span>ตรวจสอบสถานะเรียลไทม์</span>
                                </span>
                                <span class="text-[10px] sm:text-[11px] text-slate-400 whitespace-nowrap">
                                    2 ทางเลือก = 1 บังคับ
                                </span>
                            </div>
                        </div>
                    </div>

                </div>
            </div>

        </div>

        <script>
        function toggleHomeOtherStudentForm() {
            const wrap = document.getElementById('home-other-student-form-wrap');
            const input = document.getElementById('home-eligibility-input');
            if (!wrap) return;
            const isHidden = wrap.classList.contains('hidden');
            if (isHidden) {
                wrap.classList.remove('hidden');
                if (input) {
                    input.value = '';
                    input.focus();
                }
            } else {
                wrap.classList.add('hidden');
            }
        }

        async function handleHomeEligibilitySubmit(e) {
            if (e) e.preventDefault();
            const input = document.getElementById('home-eligibility-input');
            const errBox = document.getElementById('home-eligibility-error-msg');
            const btn = document.getElementById('home-eligibility-btn');
            const raw = (input ? input.value : '').trim();
            const sid = raw.replace(/[\s-]+/g, '');

            if (!sid || !/^\d{7,15}$/.test(sid)) {
                if (errBox) {
                    errBox.innerText = 'กรุณากรอกรหัสนักศึกษาเป็นตัวเลข 7–15 หลัก';
                    errBox.classList.remove('hidden');
                }
                if (input) input.focus();
                return;
            }
            if (input && input.value !== sid) input.value = sid;
            await runInstantHomeEligibilityCheck(sid, btn);
        }

        async function runInstantHomeEligibilityCheck(sid, activeBtnEl) {
            const btn = activeBtnEl || document.getElementById('home-eligibility-btn');
            const errBox = document.getElementById('home-eligibility-error-msg');
            const formBox = document.getElementById('home-eligibility-form-box');
            const resultBox = document.getElementById('home-eligibility-result-box');
            
            if (errBox) { errBox.classList.add('hidden'); errBox.innerText = ''; }
            
            let origBtnHtml = '';
            if (btn) {
                origBtnHtml = btn.innerHTML;
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-base"></i><span>กำลังตรวจสอบ...</span>';
            }

            try {
                let res = null;
                if (typeof window.apiCall === 'function') {
                    res = await window.apiCall('getMyActivities', { student_id: sid });
                } else {
                    const fd = new FormData();
                    fd.append('action', 'getMyActivities');
                    fd.append('student_id', sid);
                    const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
                    if (token) fd.append('csrf_token', token);
                    const r = await fetch('api/index.php', { method: 'POST', body: fd });
                    res = await r.json();
                }

                if (!res || !res.success || !res.student_info || !res.student_info.student_id) {
                    if (errBox) {
                        errBox.innerText = res?.message || 'ไม่พบข้อมูลนักศึกษารหัส ' + sid + ' ในระบบ';
                        errBox.classList.remove('hidden');
                    }
                    return;
                }

                const info = res.student_info;
                const summary = res.summary || {};
                const fname = (info.first_name || info.last_name) ? `${info.first_name || ''} ${info.last_name || ''}`.trim() : 'นักศึกษา';
                const major = info.major || 'คณะเทคโนโลยีดิจิทัล';
                const stuYear = parseInt(info.year_level || summary.year_level || 1, 10) || 1;
                const isTransfer = summary.year_level === 'transfer';
                const isPassed = Boolean(summary.is_passed);

                // Match exact equivalent & remaining metrics used in eligibility.php
                const mCount = summary.total_mandatory_equivalent ?? (res.categorized?.mandatory?.length || 0);
                const mReq = summary.mandatory_required ?? 0;
                const eCount = summary.elective_completed ?? (res.categorized?.elective?.length || 0);
                const eReq = summary.elective_required ?? 0;
                const subCount = Number(summary.substituted_mandatory || 0);
                const oCount = res.categorized?.other?.length || 0;

                document.getElementById('her-fullname').innerText = fname;
                document.getElementById('her-subinfo').innerText = `${info.student_id} • ${major}`;
                document.getElementById('her-mandatory-count').innerText = mCount;
                document.getElementById('her-mandatory-req').innerText = `/ ${mReq}`;
                document.getElementById('her-elective-count').innerText = eCount;
                document.getElementById('her-elective-req').innerText = `/ ${eReq}`;

                const subNoteEl = document.getElementById('her-sub-note');
                if (subNoteEl) {
                    const notes = [];
                    if (subCount > 0) notes.push(`เทียบโอนทางเลือกแทนบังคับแล้ว ${subCount} กิจกรรม`);
                    if (oCount > 0) notes.push(`กิจกรรมอื่นๆ เพิ่มเติม ${oCount} กิจกรรม`);
                    if (notes.length > 0) {
                        subNoteEl.innerText = '* ' + notes.join(' • ');
                        subNoteEl.classList.remove('hidden');
                    } else {
                        subNoteEl.innerText = '';
                        subNoteEl.classList.add('hidden');
                    }
                }
                
                const badgeEl = document.getElementById('her-status-badge');
                if (badgeEl) {
                    if (isPassed) {
                        badgeEl.className = 'mb-3 p-2.5 rounded-xl text-xs flex items-center gap-2 font-medium bg-emerald-950 text-emerald-300 border border-emerald-800';
                        badgeEl.innerHTML = '<i class="ph-bold ph-check-circle text-base text-emerald-400 shrink-0"></i><span>ผ่านเกณฑ์พร้อมออกฝึกประสบการณ์วิชาชีพ</span>';
                    } else if (!isTransfer && stuYear < 3) {
                        badgeEl.className = 'mb-3 p-2.5 rounded-xl text-xs flex items-center gap-2 font-medium bg-indigo-950 text-indigo-300 border border-indigo-800';
                        badgeEl.innerHTML = `<i class="ph-bold ph-info text-base text-indigo-400 shrink-0"></i><span>อยู่ระหว่างสะสมกิจกรรม (ชั้นปีที่ ${stuYear}) ดูรายการที่เหลือด้านล่าง</span>`;
                    } else {
                        badgeEl.className = 'mb-3 p-2.5 rounded-xl text-xs flex items-center gap-2 font-medium bg-amber-950 text-amber-300 border border-amber-800';
                        badgeEl.innerHTML = '<i class="ph-bold ph-warning-circle text-base text-amber-400 shrink-0"></i><span>ยังไม่ผ่านเกณฑ์ (ขาดกิจกรรมตามที่กำหนด)</span>';
                    }
                }

                const viewFullBtn = document.getElementById('her-view-full-btn');
                if (viewFullBtn) {
                    viewFullBtn.href = '<?= app_url("eligibility.php") ?>?student_id=' + encodeURIComponent(info.student_id);
                }

                if (formBox) formBox.classList.add('hidden');
                if (resultBox) resultBox.classList.remove('hidden');

            } catch (e) {
                console.error('Home eligibility check error:', e);
                if (errBox) {
                    errBox.innerText = 'เกิดข้อผิดพลาดในการเชื่อมต่อ กรุณาลองใหม่อีกครั้ง';
                    errBox.classList.remove('hidden');
                }
            } finally {
                if (btn) {
                    btn.disabled = false;
                    btn.innerHTML = origBtnHtml;
                }
            }
        }

        function resetHomeEligibilityForm() {
            const formBox = document.getElementById('home-eligibility-form-box');
            const resultBox = document.getElementById('home-eligibility-result-box');
            const errBox = document.getElementById('home-eligibility-error-msg');
            const otherWrap = document.getElementById('home-other-student-form-wrap');
            if (errBox) errBox.classList.add('hidden');
            if (resultBox) resultBox.classList.add('hidden');
            if (formBox) formBox.classList.remove('hidden');
            if (otherWrap) otherWrap.classList.remove('hidden');
            const input = document.getElementById('home-eligibility-input');
            if (input) {
                input.value = '';
                input.focus();
            }
        }
        </script>
        <!-- News Section -->
        <div id="home-news-section-header" class="mt-14 sm:mt-16 mb-6 sm:mb-8 flex items-center justify-between gap-3 sm:gap-4 fade-in">
            <div class="flex items-center gap-3 min-w-0">
                <div
                    class="w-9 h-9 sm:w-10 sm:h-10 rounded-xl lp-badge-indigo flex items-center justify-center shrink-0">
                    <i class="ph-fill ph-newspaper text-lg sm:text-xl"></i>
                </div>
                <div class="min-w-0">
                    <h2 class="text-xl sm:text-3xl font-bold lp-text-title tracking-tight leading-tight whitespace-nowrap">
                        ข่าวสารประชาสัมพันธ์</h2>
                    <p class="lp-text-muted font-medium text-xs sm:text-sm mt-0.5 truncate">ประกาศสำคัญคณะและสาขา</p>
                </div>
            </div>
            <a href="<?= app_url('news.php') ?>"
                class="shrink-0 inline-flex items-center gap-1 sm:gap-1.5 text-xs sm:text-sm font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors whitespace-nowrap py-1">
                <span>ดูทั้งหมด</span>
                <i class="ph-bold ph-arrow-right text-xs sm:text-sm"></i>
            </a>
        </div>



        <!-- News Grid (SSR) -->
        <div id="news-grid-container"
            class="flex md:grid md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 items-stretch overflow-x-auto md:overflow-visible gap-4 sm:gap-6 pb-6 snap-x md:snap-none snap-mandatory scroll-smooth mb-8"
            style="scrollbar-width: none; -ms-overflow-style: none;">
            <?php if (empty($homeNewsList)): ?>
                <div class="col-span-full text-center py-16 lp-text-muted font-medium">
                    <i class="ph-duotone ph-newspaper text-5xl mb-2 lp-text-muted inline-block"></i>
                    <p>ไม่มีข่าวสารใหม่ในขณะนี้</p>
                </div>
            <?php else: ?>
                <?php
                $homeColorMap = [
                    'ประกาศสำคัญ' => 'orange',
                    'กิจกรรม' => 'emerald',
                    'ทุนการศึกษา' => 'purple',
                    'ชมรม' => 'pink',
                    'ประกาศ' => 'blue'
                ];
                foreach ($homeNewsList as $n):
                    $cColor = $homeColorMap[$n['category']] ?? 'blue';
                    $createdDate = !empty($n['created_at']) ? explode(' ', $n['created_at'])[0] : '';
                    $cleanExcerpt = strip_tags($n['content']);
                    ?>
                    <article onclick="showNews(<?= (int) $n['id'] ?>)"
                        class="lp-card rounded-2xl overflow-hidden transition-all duration-200 group cursor-pointer fade-in shrink-0 snap-center sm:snap-start md:snap-none w-[85vw] sm:w-[320px] md:w-auto flex flex-col h-full">
                        <div class="h-48 overflow-hidden relative">
                            <?php if (!empty($n['image'])): ?>
                                <img src="<?= htmlspecialchars($n['image']) ?>"
                                    class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                    alt="<?= htmlspecialchars($n['title']) ?>" loading="lazy">
                            <?php else: ?>
                                <div
                                    class="w-full h-full bg-slate-900 dark:bg-[#111114] border-b border-slate-200 dark:border-slate-800 flex items-center justify-center">
                                    <i
                                        class="ph-duotone ph-newspaper text-6xl text-indigo-400/70 group-hover:scale-105 transition-transform duration-300"></i>
                                </div>
                            <?php endif; ?>
                            <div
                                class="lp-badge-indigo absolute top-3.5 left-3.5 px-2.5 py-1 rounded-md text-[11px] uppercase tracking-wider">
                                <?= htmlspecialchars($n['category']) ?>
                            </div>
                        </div>
                        <div class="p-5 flex flex-col flex-1">
                            <h3
                                class="text-base sm:text-lg font-bold lp-text-title mb-2.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors line-clamp-2 leading-snug">
                                <?= htmlspecialchars($n['title']) ?>
                            </h3>
                            <p class="lp-text-muted text-xs sm:text-sm line-clamp-3 mb-4 leading-relaxed font-normal">
                                <?= htmlspecialchars($cleanExcerpt) ?>
                            </p>
                            <div
                                class="flex items-center justify-between text-xs font-medium lp-text-muted mt-auto pt-3 border-t border-slate-100 dark:border-slate-800">
                                <span class="flex items-center tabular-nums">
                                    <i class="ph-fill ph-clock mr-1.5"></i> <?= htmlspecialchars($createdDate) ?>
                                </span>
                                <span
                                    class="text-indigo-600 dark:text-indigo-400 font-semibold flex items-center group-hover:translate-x-0.5 transition-transform">
                                    อ่านต่อ <i class="ph-bold ph-caret-right ml-1"></i>
                                </span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Student Grievance & Academic Voice Section Header -->
        <div id="grievance-home-section" class="mt-14 sm:mt-16 mb-5 sm:mb-6 fade-in">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    <div
                        class="w-9 h-9 rounded-xl lp-badge-indigo flex items-center justify-center shrink-0">
                        <i class="ph-fill ph-chat-teardrop-text text-xl"></i>
                    </div>
                    <div>
                        <h2 class="text-xl sm:text-3xl font-bold lp-text-title tracking-tight">
                            รับฟังเสียงนักศึกษา</h2>
                        <p class="lp-text-muted text-xs sm:text-sm font-medium mt-0.5">ศูนย์รับฟังความคิดเห็นและข้อเสนอแนะเพื่อพัฒนาคณะ</p>
                    </div>
                </div>
                <a href="<?= app_url('grievance.php') ?>"
                    class="hidden sm:inline-flex items-center gap-1.5 text-sm font-semibold text-indigo-600 hover:text-indigo-700 dark:text-indigo-400 dark:hover:text-indigo-300 transition-colors">
                    <span>ไปยังระบบรับเรื่อง</span>
                    <i class="ph-bold ph-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- Student Grievance Banner -->
    <div class="w-full mb-14 sm:mb-16 fade-in">
        <div class="w-full max-w-[1700px] lg:max-w-none 2xl:max-w-none px-4 sm:px-6 lg:px-0 mx-auto">
            <div id="grievance-banner-card" class="rounded-2xl lg:rounded-none relative overflow-hidden bg-slate-900 dark:bg-[#111114] text-white border-y border-slate-800">
                
                <!-- Linear Pro Clean Accent Border -->

                <!-- Watermark Background Icon (Fixed explicit opacity so it stays subtle behind text) -->
                <div class="absolute -right-8 -bottom-10 pointer-events-none text-white select-none" style="opacity: 0.04;">
                    <i class="ph-fill ph-chat-teardrop-dots text-[240px] lg:text-[320px]"></i>
                </div>

                <!-- Inner Content Container aligned with site grid -->
                <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-6 sm:px-10 md:px-14 lg:px-20 xl:px-24 2xl:px-28 py-8 sm:py-10 lg:py-12 relative z-10">
                    <div class="relative z-10 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-center">
                        <!-- Left: Description, Trust Badges, and Action Buttons -->
                        <div class="lg:col-span-7 xl:col-span-8 min-w-0">
                            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-md bg-emerald-950 border border-emerald-700 text-xs font-semibold mb-4" style="color: #6ee7b7;">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400 animate-pulse"></span>
                                <i class="ph-fill ph-shield-check text-sm text-emerald-400"></i>
                                <span>ปลอดภัย • คุ้มครองข้อมูลตามมาตรฐาน PDPA</span>
                            </div>
                            
                            <h3 class="text-2xl sm:text-3xl font-bold text-white mb-2 leading-tight tracking-tight">
                                ช่องทางรับเรื่องร้องเรียนและข้อเสนอแนะ
                            </h3>
                            <p class="text-indigo-400 font-semibold text-xs sm:text-sm mb-3.5">
                                Student Voice & Academic Grievance Portal
                            </p>
                            <p class="text-slate-300 text-xs sm:text-sm lg:text-base leading-relaxed mb-6 font-normal max-w-2xl">
                                คณะเทคโนโลยีดิจิทัล พร้อมรับฟังทุกเสียงสะท้อนจากนักศึกษาเพื่อร่วมพัฒนาคุณภาพการศึกษา
                                ส่งเรื่องแบบไม่ระบุตัวตน 100% พร้อมระบบติดตามความคืบหน้าคำร้องแบบเรียลไทม์
                            </p>

                            <!-- 3 Trust Highlights Pills -->
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 sm:gap-3 mb-6 max-w-2xl">
                                <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-xs text-slate-200">
                                    <div class="w-7 h-7 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center shrink-0">
                                        <i class="ph-bold ph-mask-happy text-sm"></i>
                                    </div>
                                    <div class="leading-tight">
                                        <div class="font-bold text-white text-[11px] sm:text-xs">ไม่ระบุตัวตน 100%</div>
                                        <div class="text-[10px] text-slate-400">ปลอดภัย ไร้กังวล</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-xs text-slate-200">
                                    <div class="w-7 h-7 rounded-lg bg-emerald-500/20 text-emerald-400 flex items-center justify-center shrink-0">
                                        <i class="ph-bold ph-shield-check text-sm"></i>
                                    </div>
                                    <div class="leading-tight">
                                        <div class="font-bold text-white text-[11px] sm:text-xs">คุ้มครองตาม PDPA</div>
                                        <div class="text-[10px] text-slate-400">ข้อมูลถูกเข้ารหัส</div>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2.5 px-3 py-2.5 rounded-xl bg-slate-800 border border-slate-700 text-xs text-slate-200">
                                    <div class="w-7 h-7 rounded-lg bg-sky-500/20 text-sky-400 flex items-center justify-center shrink-0">
                                        <i class="ph-bold ph-clock text-sm"></i>
                                    </div>
                                    <div class="leading-tight">
                                        <div class="font-bold text-white text-[11px] sm:text-xs">ตอบกลับใน 24-48 ชม.</div>
                                        <div class="text-[10px] text-slate-400">ดูแลโดยตรงจากคณะ</div>
                                    </div>
                                </div>
                            </div>

                            <!-- CTA Button (Primary Action) -->
                            <div class="flex justify-center sm:justify-start items-center">
                                <a href="<?= app_url('grievance.php') ?>"
                                    class="lp-btn-primary inline-flex items-center justify-center gap-2 px-6 sm:px-7 py-3 sm:py-3.5 rounded-xl text-xs sm:text-sm group">
                                    <i class="ph-bold ph-paper-plane-tilt text-base shrink-0"></i>
                                    <span class="whitespace-nowrap">ส่งข้อเสนอแนะ / ร้องทุกข์</span>
                                    <i class="ph-bold ph-arrow-right text-xs shrink-0 group-hover:translate-x-1 transition-transform"></i>
                                </a>
                            </div>
                        </div>

                        <!-- Right: Quick Tracking Box -->
                        <div class="lg:col-span-5 xl:col-span-4 min-w-0">
                            <div class="bg-[#111114] border border-slate-800 rounded-2xl p-5 sm:p-6 relative overflow-hidden flex flex-col justify-between">
                                <!-- Top Accent Line -->
                                <div class="absolute top-0 left-0 right-0 h-1 bg-indigo-600"></div>

                                <div>
                                    <div class="flex items-center justify-between gap-2 mb-2">
                                        <div class="flex items-center gap-2 text-indigo-400 font-bold text-sm">
                                            <i class="ph-bold ph-barcode text-lg shrink-0"></i>
                                            <span>ติดตามคำร้องด่วน</span>
                                        </div>
                                        <span class="text-[10px] sm:text-[11px] font-semibold text-slate-300 bg-slate-800 px-2.5 py-0.5 rounded-md border border-slate-700 tracking-wide shrink-0">
                                            Quick Track
                                        </span>
                                    </div>
                                    <p class="text-xs text-slate-300 leading-relaxed mb-4 font-normal">
                                        มีรหัส Ticket จากการส่งเรื่องไว้แล้วใช่ไหม? กรอกรหัสตรวจสอบสถานะได้ทันที
                                    </p>
                                    <form action="<?= app_url('grievance.php') ?>" method="GET" class="space-y-3">
                                        <div class="relative">
                                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm"></i>
                                            <input type="text" name="ticket" required placeholder="เช่น VOC-2569-XXXX"
                                                class="w-full pl-9 pr-3 py-3 rounded-xl bg-slate-900 border border-slate-700 text-white placeholder-slate-400 text-xs sm:text-sm font-mono uppercase focus:border-indigo-500 focus:outline-none transition">
                                        </div>
                                        <button type="submit"
                                            class="lp-btn-primary w-full py-3 px-4 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer">
                                            <i class="ph-bold ph-check-circle text-base shrink-0"></i>
                                            <span>ตรวจสอบสถานะ Ticket</span>
                                        </button>
                                    </form>
                                </div>
                                <div class="mt-4 pt-3.5 border-t border-slate-800/90 flex items-center justify-between gap-2 text-xs">
                                    <span class="inline-flex items-center gap-1.5 text-slate-300 font-medium whitespace-nowrap text-[11px] sm:text-xs">
                                        <i class="ph-fill ph-clock text-amber-400 text-sm shrink-0"></i>
                                        <span>ตอบกลับใน 24-48 ชม.</span>
                                    </span>
                                    <a href="<?= app_url('grievance.php?tab=guide') ?>"
                                        class="text-amber-400 hover:text-white transition inline-flex items-center gap-1 font-semibold whitespace-nowrap group/guide text-[11px] sm:text-xs">
                                        <span>ดูขั้นตอน</span>
                                        <i class="ph-bold ph-caret-right text-xs shrink-0 group-hover/guide:translate-x-0.5 transition-transform"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    window.addEventListener("error", function (e) { console.error("Unhandled Error:", e.message); });
    window.addEventListener("unhandledrejection", function (e) { console.error("Unhandled Rejection:", e.reason); });

    function getEmptyStateHTML() {
        return `
            <div class="w-full flex flex-col items-center justify-center">
                
                <!-- Massive Orange Box: Edge-to-Edge 100% on Computer Screens (จอคอม) & Rounded Card on Mobile/Tablet -->
                <div class="w-full max-w-[1700px] lg:max-w-none 2xl:max-w-none px-4 sm:px-6 lg:px-0">
                    <div class="bg-slate-900 dark:bg-[#111114] border-y border-slate-800 rounded-2xl lg:rounded-none px-4 py-10 sm:p-12 lg:py-16 2xl:py-20 w-full relative overflow-hidden group flex flex-col justify-center items-center min-h-[420px] lg:min-h-[480px]">

                        <!-- Clock Box -->
                        <div class="bg-[#18181b] border border-slate-800 rounded-2xl p-6 sm:p-8 lg:p-10 max-w-sm sm:max-w-md lg:max-w-xl mx-auto text-center mb-8 w-full relative z-10">
                            <div id="empty-state-clock" class="text-4xl sm:text-5xl md:text-6xl lg:text-7xl font-bold text-white tracking-widest font-mono drop-shadow-md mb-2 lg:mb-3">
                                00:00:00
                            </div>
                            <div class="flex items-center justify-center gap-1.5 text-white/90 text-sm sm:text-base lg:text-lg font-medium mb-5 lg:mb-6">
                                <i class="ph-bold ph-calendar-blank"></i>
                                <span id="empty-state-date">วัน...</span>
                            </div>
                            
                            <!-- Capsule -->
                            <div class="inline-flex items-center justify-center gap-3 sm:gap-4 lg:gap-6 bg-white/20 rounded-[2rem] px-5 sm:px-6 lg:px-8 py-2 sm:py-2.5 lg:py-3 text-white/90 text-[11px] sm:text-xs lg:text-sm shadow-inner">
                                <div class="flex flex-col items-center leading-snug">
                                    <span class="opacity-90">ผ่านมา</span>
                                    <span id="empty-state-passed-val" class="font-semibold tracking-wide">0/365 วัน</span>
                                </div>
                                
                                <div class="flex items-center gap-2 sm:gap-2.5 text-white/60">
                                    <div class="w-px h-6 lg:h-7 bg-white/30"></div>
                                    <i class="ph ph-hourglass-high text-sm sm:text-base lg:text-lg"></i>
                                </div>
                                
                                <div class="flex flex-col items-center leading-snug">
                                    <span id="empty-state-left-val" class="opacity-90">เหลืออีก 0 วัน</span>
                                    <span id="empty-state-left-hours" class="font-semibold tracking-wide">(0 ชม.)</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Text and Buttons Inside -->
                        <div class="text-center w-full max-w-lg lg:max-w-2xl mx-auto z-10 relative">
                            <h3 class="text-xl sm:text-2xl lg:text-3xl font-bold text-white mb-2 lg:mb-3 drop-shadow-sm">ยังไม่มีกิจกรรมในขณะนี้</h3>
                            <p class="text-white/80 mb-8 lg:mb-10 text-xs sm:text-sm lg:text-base font-light">ขณะนี้ยังไม่มีกิจกรรมที่เปิดให้ลงทะเบียนหรือเช็คชื่อเข้าร่วม โปรดตรวจสอบอีกครั้งในภายหลัง</p>
                            
                            <div class="flex flex-col sm:flex-row items-center justify-center gap-3 sm:gap-4 lg:gap-6">
                                <a href="<?= app_url('activity.php') ?>" class="lp-btn-primary w-full sm:w-auto px-7 lg:px-9 py-3 lg:py-3.5 rounded-xl flex items-center justify-center gap-2 text-sm lg:text-base">
                                    <i class="ph-bold ph-clock-counter-clockwise text-lg lg:text-xl"></i>
                                    ประวัติกิจกรรม
                                </a>
                                <a href="<?= app_url('request_activity.php') ?>" class="w-full sm:w-auto px-7 lg:px-9 py-3 lg:py-3.5 bg-slate-800 hover:bg-slate-700 text-white border border-slate-700 font-semibold rounded-xl transition-colors flex items-center justify-center gap-2 text-sm lg:text-base">
                                    <i class="ph-bold ph-file-text text-lg lg:text-xl"></i>
                                    ยื่นคำร้อง
                                </a>
                            </div>
                        </div>
                        
                    </div>
                </div>
            </div>
        `;
    }

    function showEmptyState(gridEl) {
        if (!gridEl) return;
        gridEl.className = 'w-full';
        gridEl.innerHTML = getEmptyStateHTML();
        if (window.countdownInterval) clearInterval(window.countdownInterval);
        updateEmptyStateClock();
        window.countdownInterval = setInterval(updateEmptyStateClock, 1000);
    }


    function escapeHtml(unsafe) {
        return (unsafe || '').toString()
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }

    // SSR News Data & Handler for Instant Modal Preview
    window.homeNewsData = <?= json_encode($homeNewsList, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?> || [];

    const homeNewsColorMap = {
        'ประกาศสำคัญ': 'orange',
        'กิจกรรม': 'emerald',
        'ทุนการศึกษา': 'purple',
        'ชมรม': 'pink',
        'ประกาศ': 'blue'
    };

    window.showNews = function (id) {
        const item = (window.homeNewsData || []).find(n => n.id == id);
        if (item) {
            const urlRegex = /(https?:\/\/[^\s&<>"']+)/g;
            const safeBody = escapeHtml(item.content || '');
            const formattedContent = safeBody.replace(urlRegex, function (url) {
                return '<a href="' + url + '" target="_blank" rel="noopener noreferrer" class="text-blue-500 font-bold underline hover:text-blue-700 break-all">' + url + '</a>';
            });

            Swal.fire({
                title: '<div class="text-2xl md:text-3xl font-black text-slate-800 dark:text-white tracking-tight text-left leading-tight break-words">' + escapeHtml(item.title) + '</div>',
                html: `
                    ${item.image ? `<div class="w-full bg-slate-50 dark:bg-slate-800 rounded-2xl mb-6 shadow-sm overflow-hidden flex items-center justify-center border border-slate-100 dark:border-slate-700"><img src="${escapeHtml(item.image)}" class="w-full max-h-[600px] object-contain"></div>` : ''}
                    <div class="text-left text-slate-700 dark:text-slate-200 text-base md:text-lg whitespace-pre-wrap leading-relaxed break-words overflow-hidden max-w-full" style="word-break: break-word;">${formattedContent}</div>
                    <div class="mt-8 pt-4 border-t border-slate-100 dark:border-slate-700 flex items-center text-sm text-slate-400 font-medium">
                        <i class="ph-fill ph-calendar-blank mr-2"></i> ${(item.created_at || '').split(' ')[0]}
                        <span class="mx-3">|</span>
                        <span class="text-${homeNewsColorMap[item.category] || 'blue'}-600 dark:text-${homeNewsColorMap[item.category] || 'blue'}-400 font-bold">${escapeHtml(item.category || '')}</span>
                    </div>
                `,
                showConfirmButton: true,
                confirmButtonText: '<i class="ph-bold ph-x"></i> ปิดหน้าต่าง',
                customClass: {
                    popup: 'rounded-3xl p-5 md:p-8 max-w-3xl w-[95%] overflow-hidden dark:bg-slate-900 dark:text-white',
                    confirmButton: 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold py-3 px-8 rounded-xl flex items-center justify-center gap-2 shadow-sm !border-0'
                },
                buttonsStyling: false
            });
        }
    };

    window.handleProgramTypeSelect = function (val) {
        const labelNormal = document.getElementById('label-normal');
        const labelTransfer = document.getElementById('label-transfer');
        const btnChange = document.getElementById('btn-change-program');
        if (!labelNormal || !labelTransfer) return;

        if (val === 'ภาคปกติ') {
            labelTransfer.style.display = 'none';
            labelNormal.classList.add('col-span-2');
            labelNormal.style.display = '';
        } else if (val === 'ภาคเทียบโอน') {
            labelNormal.style.display = 'none';
            labelTransfer.classList.add('col-span-2');
            labelTransfer.style.display = '';
        }
        if (btnChange) btnChange.classList.remove('hidden');
    };

    window.resetProgramType = function (e) {
        if (e) {
            e.preventDefault();
            e.stopPropagation();
        }
        const labelNormal = document.getElementById('label-normal');
        const labelTransfer = document.getElementById('label-transfer');
        const btnChange = document.getElementById('btn-change-program');
        if (labelNormal) {
            labelNormal.style.display = '';
            labelNormal.classList.remove('col-span-2');
            const radio = labelNormal.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        }
        if (labelTransfer) {
            labelTransfer.style.display = '';
            labelTransfer.classList.remove('col-span-2');
            const radio = labelTransfer.querySelector('input[type="radio"]');
            if (radio) radio.checked = false;
        }
        if (btnChange) btnChange.classList.add('hidden');
    };

    // Thai Month Names for parsing
    const thaiMonths = {
        "มกราคม": 0, "กุมภาพันธ์": 1, "มีนาคม": 2, "เมษายน": 3, "พฤษภาคม": 4, "มิถุนายน": 5,
        "กรกฎาคม": 6, "สิงหาคม": 7, "กันยายน": 8, "ตุลาคม": 9, "พฤศจิกายน": 10, "ธันวาคม": 11
    };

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

    function parseBangkokDateTimeMs(dateTimeStr) {
        if (!dateTimeStr || typeof dateTimeStr !== 'string') return NaN;
        const trimmed = dateTimeStr.trim();
        if (!trimmed || trimmed.startsWith('0000-00-00')) return NaN;
        const match = trimmed.match(/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?/);
        if (match) {
            const [, y, m, d, hh = '00', mm = '00', ss = '00'] = match;
            const parsed = Date.parse(`${y}-${m}-${d}T${hh}:${mm}:${ss}+07:00`);
            if (!isNaN(parsed)) return parsed;
        }
        return new Date(trimmed.replace(/-/g, '/')).getTime();
    }

    function getServerSyncedNowMs() {
        return Date.now() + (window._serverClockOffsetMs || 0);
    }

    function updateServerClockOffset(serverTs) {
        const tsNum = Number(serverTs || 0);
        if (tsNum > 0) {
            const offset = (tsNum * 1000) - Date.now();
            window._serverClockOffsetMs = Math.abs(offset) >= 3000 ? offset : 0;
        }
    }

    function formatCountdownParts(diffMs) {
        const safeMs = Math.max(0, diffMs);
        const days = Math.floor(safeMs / (1000 * 60 * 60 * 24));
        const hours = Math.floor((safeMs % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((safeMs % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((safeMs % (1000 * 60)) / 1000);
        return {
            days,
            hhStr: hours.toString().padStart(2, '0'),
            mmStr: minutes.toString().padStart(2, '0'),
            ssStr: seconds.toString().padStart(2, '0')
        };
    }

    function parseThaiDate(dateStr) {
        // Handle YYYY-MM-DD format
        if (dateStr && dateStr.includes('-')) {
            const ms = parseBangkokDateTimeMs(dateStr.trim() + ' 08:00:00');
            if (!isNaN(ms)) return new Date(ms);
        }

        // Handle format: "16 กรกฎาคม 2569" and default time to 08:00:00
        const parts = dateStr.trim().split(' ');
        if (parts.length >= 3) {
            const day = parseInt(parts[0]);
            const month = thaiMonths[parts[1]] !== undefined ? thaiMonths[parts[1]] : 0;
            const year = parseInt(parts[2]) - 543; // Convert Buddhist year to Gregorian
            return new Date(year, month, day, 8, 0, 0);
        }

        // Fallback to current time + 1 day if parsing fails
        const fallback = new Date();
        fallback.setDate(fallback.getDate() + 1);
        fallback.setHours(8, 0, 0, 0);
        return fallback;
    }

    function updateEmptyStateClock() {
        const clockEl = document.getElementById('empty-state-clock');
        if (!clockEl) return;

        const now = new Date();
        const h = String(now.getHours()).padStart(2, '0');
        const m = String(now.getMinutes()).padStart(2, '0');
        const s = String(now.getSeconds()).padStart(2, '0');
        clockEl.textContent = `${h}:${m}:${s}`;

        const days = ['อาทิตย์', 'จันทร์', 'อังคาร', 'พุธ', 'พฤหัสบดี', 'ศุกร์', 'เสาร์'];
        const months = ['มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];

        const dateEl = document.getElementById('empty-state-date');
        if (dateEl) {
            dateEl.textContent = `วัน${days[now.getDay()]}ที่ ${now.getDate()} ${months[now.getMonth()]} ${now.getFullYear() + 543}`;
        }

        const passedVal = document.getElementById('empty-state-passed-val');
        const leftVal = document.getElementById('empty-state-left-val');
        const leftHoursVal = document.getElementById('empty-state-left-hours');
        if (passedVal && leftVal && leftHoursVal) {
            const startOfYear = new Date(now.getFullYear(), 0, 1);
            const endOfYear = new Date(now.getFullYear() + 1, 0, 1);
            const passedMs = now - startOfYear;
            const leftMs = endOfYear - now;

            const passedDays = Math.floor(passedMs / (1000 * 60 * 60 * 24));
            const totalDays = Math.floor((endOfYear - startOfYear) / (1000 * 60 * 60 * 24));
            const leftDays = Math.floor(leftMs / (1000 * 60 * 60 * 24));
            const leftHours = Math.floor(leftMs / (1000 * 60 * 60));

            if (passedVal) passedVal.textContent = `${passedDays}/${totalDays} วัน`;
            if (leftVal) leftVal.textContent = `เหลืออีก ${leftDays} วัน`;
            if (leftHoursVal) leftHoursVal.textContent = `(${leftHours.toLocaleString()} ชม.)`;
        }
    }

    function updateCountdowns() {
        updateEmptyStateClock();
        document.querySelectorAll('.countdown-timer').forEach(el => {
            const targetTime = parseInt(el.getAttribute('data-target'));
            const startTime = parseInt(el.getAttribute('data-start'));
            const closeTime = parseInt(el.getAttribute('data-close') || 0);
            const now = getServerSyncedNowMs();

            // ตรวจสอบว่าถ้าตั้งเวลาปิดไว้ (closeTime > 0) แล้วปัจจุบันเลยเวลาปิดรับประเมินแล้ว ไม่ต้องแสดงการ์ดกิจกรรมนั้นบนหน้าหลัก
            if (closeTime > 0 && now >= closeTime) {
                const card = el.closest('.group');
                if (card) {
                    card.style.display = 'none';
                    const grid = document.getElementById('activities-grid');
                    const allCards = grid ? Array.from(grid.querySelectorAll('.group')) : [];
                    if (allCards.length > 0 && allCards.every(g => g.style.display === 'none')) {
                        showEmptyState(grid);
                    }
                }
                return;
            }

            const diff = targetTime - now;
            const container = el.closest('.flex-col');
            let progress = 100;
            if (diff > 0) {
                const total = targetTime - startTime;
                if (total > 0) {
                    const elapsed = now - startTime;
                    progress = Math.max(0, Math.min(100, (elapsed / total) * 100));
                } else {
                    progress = 0;
                }
            }

            if (container) {
                const bar = container.querySelector('.countdown-progress');
                const char = container.querySelector('.countdown-char');
                if (bar) bar.style.width = `${progress}%`;
                if (char) char.style.left = `${progress}%`;

                if (progress >= 100 && char) {
                    char.innerHTML = '<div class="text-4xl animate-bounce">🎉</div>';
                }
            }

            if (diff > 0) {
                const { days, hhStr, mmStr, ssStr } = formatCountdownParts(diff);
                const isPreReg = Number(el.getAttribute('data-act-reg-enabled') || 0) === 1;
                const boxThemeClass = isPreReg ? 'act-countdown-box--prereg' : 'act-countdown-box--waiting';

                let cardBox = el.querySelector('.countdown-card-inner');
                if (!cardBox) {
                    el.innerHTML = `
                    <div class="countdown-card-inner act-countdown-box ${boxThemeClass} w-full py-2.5 px-3 flex flex-col items-center justify-center text-center gap-2">
                        <div class="countdown-badge-wrapper"></div>
                        <div class="act-countdown-time flex items-baseline justify-center font-mono font-bold text-lg sm:text-xl tracking-widest leading-tight tabular-nums select-none">
                            <span class="countdown-hh">${hhStr}</span>
                            <span class="act-countdown-sep font-sans mx-0.5">:</span>
                            <span class="countdown-mm">${mmStr}</span>
                            <span class="act-countdown-sep font-sans mx-0.5">:</span>
                            <span class="countdown-ss act-countdown-sec transition-transform duration-150 inline-block">${ssStr}</span>
                            <span class="act-countdown-unit text-xs font-semibold font-sans ml-1">ชม.</span>
                        </div>
                    </div>
                    `;
                    cardBox = el.querySelector('.countdown-card-inner');
                } else {
                    cardBox.classList.remove('act-countdown-box--closing', 'act-countdown-box--waiting', 'act-countdown-box--prereg');
                    cardBox.classList.add(boxThemeClass);
                }

                // Smoothly update digits only without destroying the DOM
                const hhEl = cardBox.querySelector('.countdown-hh');
                const mmEl = cardBox.querySelector('.countdown-mm');
                const ssEl = cardBox.querySelector('.countdown-ss');

                if (hhEl && hhEl.textContent !== hhStr) hhEl.textContent = hhStr;
                if (mmEl && mmEl.textContent !== mmStr) mmEl.textContent = mmStr;
                if (ssEl) {
                    if (ssEl.textContent !== ssStr) {
                        ssEl.textContent = ssStr;
                        ssEl.style.transform = 'translateY(-1.5px)';
                        setTimeout(() => { if (ssEl) ssEl.style.transform = 'translateY(0)'; }, 150);
                    }
                }

                // Update badge only when changed
                const badgeWrapper = cardBox.querySelector('.countdown-badge-wrapper');
                if (badgeWrapper) {
                    const badgeKey = days > 0 ? `d-${days}-${isPreReg ? '1' : '0'}` : (isPreReg ? 'open-reg' : 'open-chk');
                    if (badgeWrapper.getAttribute('data-badge-key') !== badgeKey) {
                        badgeWrapper.setAttribute('data-badge-key', badgeKey);
                        if (days > 0) {
                            if (isPreReg) {
                                badgeWrapper.innerHTML = `
                                <div class="act-countdown-pill act-countdown-pill--prereg">
                                    <i class="ph-bold ph-calendar-check text-xs"></i>
                                    <span>เปิดรับสมัครในอีก <strong class="text-sm font-bold">${days}</strong> วัน</span>
                                </div>
                                `;
                            } else {
                                badgeWrapper.innerHTML = `
                                <div class="act-countdown-pill act-countdown-pill--waiting">
                                    <i class="ph-bold ph-hourglass-medium text-xs"></i>
                                    <span>เปิดให้เช็กชื่อในอีก <strong class="text-sm font-bold">${days}</strong> วัน</span>
                                </div>
                                `;
                            }
                        } else {
                            const openLabel = isPreReg ? 'เปิดรับสมัครในอีก' : 'เปิดให้เช็กชื่อในอีก';
                            const pillCls = isPreReg ? 'act-countdown-pill--prereg' : 'act-countdown-pill--waiting';
                            badgeWrapper.innerHTML = `
                            <div class="act-countdown-pill ${pillCls}">
                                <i class="ph-bold ph-clock text-xs"></i>
                                <span>${openLabel}</span>
                            </div>
                            `;
                        }
                    }
                }
            } else {
                // Activate the registration button only when transitioning from waiting to open
                const card = el.closest('.group');
                if (card && !el.hasAttribute('data-opened')) {
                    el.setAttribute('data-opened', '1');
                    if (card.getAttribute('data-is-open') !== '1') {
                        card.setAttribute('data-is-open', '1');
                        card.classList.add('lp-card-open');

                        const statBox = card.querySelector('.act-stat-box');
                        if (statBox) {
                            statBox.classList.remove('act-stat-box--upcoming');
                            statBox.classList.add('act-stat-box--open');
                        }

                        // ย้ายกิจกรรมที่เปิดระบบแล้วขึ้นมาแสดงไว้ด้านบนสุดทันที
                        const gridInner = card.parentElement;
                        if (gridInner && gridInner.firstElementChild !== card) {
                            gridInner.prepend(card);
                        }

                        const pill = card.querySelector('.status-pill');
                        if (pill) {
                            pill.className = 'status-pill lp-badge-open px-2.5 py-0.5 rounded-full text-[11px] flex items-center gap-1';
                            pill.innerHTML = '<i class="ph-fill ph-check-circle text-xs"></i> เปิดให้เช็กชื่อแล้ว';
                        }

                        const actId = el.getAttribute('data-act-id');
                        const btnContainer = card.querySelector('.action-btn-container');
                        if (typeof isStudentRegisteredForAct === 'function' && isStudentRegisteredForAct(actId, false, true)) {
                            if (btnContainer && !card.querySelector('.btn-registered')) {
                                updateActivityCardButtonToRegistered(actId);
                            }
                        } else if (btnContainer) {
                            btnContainer.innerHTML = `
                                <button type="button" class="btn-register act-btn-checkin w-full text-center py-2.5 sm:py-3 px-4 rounded-xl text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]">
                                    <span>เช็กชื่อเข้าร่วมกิจกรรม</span>
                                    <i class="ph-bold ph-arrow-right text-sm"></i>
                                </button>
                            `;
                            const btn = btnContainer.querySelector('.btn-register');
                            if (btn) {
                                btn.onclick = () => registerActivity(
                                    actId,
                                    el.getAttribute('data-act-title'),
                                    el.getAttribute('data-act-date'),
                                    el.getAttribute('data-act-lat'),
                                    el.getAttribute('data-act-lng'),
                                    el.getAttribute('data-act-radius'),
                                    el.getAttribute('data-act-eval-enabled') || '1',
                                    el.getAttribute('data-act-end-date') || '',
                                    el.getAttribute('data-act-target-majors') || ''
                                );
                            }
                        } else {
                            const btn = card.querySelector('.btn-register');
                            if (btn) {
                                btn.removeAttribute('disabled');
                                btn.innerHTML = '<span>เช็กชื่อเข้าร่วมกิจกรรม</span> <i class="ph-bold ph-arrow-right text-sm"></i>';
                                btn.className = 'btn-register act-btn-checkin w-full text-center py-2.5 sm:py-3 px-4 rounded-xl text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]';
                                btn.onclick = () => registerActivity(
                                    el.getAttribute('data-act-id'),
                                    el.getAttribute('data-act-title'),
                                    el.getAttribute('data-act-date'),
                                    el.getAttribute('data-act-lat'),
                                    el.getAttribute('data-act-lng'),
                                    el.getAttribute('data-act-radius'),
                                    el.getAttribute('data-act-eval-enabled') || '1',
                                    el.getAttribute('data-act-end-date') || '',
                                    el.getAttribute('data-act-target-majors') || ''
                                );
                            }
                        }
                    }
                }

                if (closeTime > 0 && now < closeTime) {
                    el.style.display = 'flex';
                    const { days: cDays, hhStr: c_hhStr, mmStr: c_mmStr, ssStr: c_ssStr } = formatCountdownParts(closeTime - now);
                    const isPreReg = Number(el.getAttribute('data-act-reg-enabled') || 0) === 1;

                    let cardBox = el.querySelector('.countdown-card-inner');
                    if (!cardBox) {
                        el.innerHTML = `
                        <div class="countdown-card-inner act-countdown-box act-countdown-box--closing w-full py-2.5 px-3 flex flex-col items-center justify-center text-center gap-1.5">
                            <div class="countdown-badge-wrapper"></div>
                            <div class="act-countdown-time flex items-baseline justify-center font-mono font-bold text-lg sm:text-xl tracking-widest leading-tight tabular-nums select-none">
                                <span class="countdown-hh">${c_hhStr}</span>
                                <span class="act-countdown-sep font-sans mx-0.5">:</span>
                                <span class="countdown-mm">${c_mmStr}</span>
                                <span class="act-countdown-sep font-sans mx-0.5">:</span>
                                <span class="countdown-ss act-countdown-sec transition-transform duration-150 inline-block">${c_ssStr}</span>
                                <span class="act-countdown-unit text-xs font-semibold font-sans ml-1">ชม.</span>
                            </div>
                        </div>
                        `;
                        cardBox = el.querySelector('.countdown-card-inner');
                    } else {
                        cardBox.classList.remove('act-countdown-box--waiting', 'act-countdown-box--prereg');
                        cardBox.classList.add('act-countdown-box--closing');
                        if (cardBox.style.display === 'none') {
                            cardBox.style.display = '';
                        }
                    }

                    const hhEl = cardBox.querySelector('.countdown-hh');
                    const mmEl = cardBox.querySelector('.countdown-mm');
                    const ssEl = cardBox.querySelector('.countdown-ss');

                    if (hhEl && hhEl.textContent !== c_hhStr) hhEl.textContent = c_hhStr;
                    if (mmEl && mmEl.textContent !== c_mmStr) mmEl.textContent = c_mmStr;
                    if (ssEl) {
                        if (ssEl.textContent !== c_ssStr) {
                            ssEl.textContent = c_ssStr;
                            ssEl.style.transform = 'translateY(-1.5px)';
                            setTimeout(() => { if (ssEl) ssEl.style.transform = 'translateY(0)'; }, 150);
                        }
                    }

                    const badgeWrapper = cardBox.querySelector('.countdown-badge-wrapper');
                    if (badgeWrapper) {
                        const badgeKey = cDays > 0 ? `close-d-${cDays}-${isPreReg ? '1' : '0'}` : (isPreReg ? 'close-reg' : 'close-chk');
                        if (badgeWrapper.getAttribute('data-badge-key') !== badgeKey) {
                            badgeWrapper.setAttribute('data-badge-key', badgeKey);
                            const closeLabel = isPreReg ? 'ปิดรับสมัครในอีก' : 'ปิดระบบในอีก';
                            if (cDays > 0) {
                                badgeWrapper.innerHTML = `
                                <div class="act-countdown-pill act-countdown-pill--closing">
                                    <i class="ph-bold ph-hourglass-high text-xs"></i>
                                    <span>${closeLabel} <strong class="text-xs font-bold">${cDays}</strong> วัน</span>
                                </div>
                                `;
                            } else {
                                badgeWrapper.innerHTML = `
                                <div class="act-countdown-pill act-countdown-pill--closing">
                                    <i class="ph-bold ph-clock-countdown text-xs"></i>
                                    <span>${closeLabel}</span>
                                </div>
                                `;
                            }
                        }
                    }
                } else {
                    const cardBox = el.querySelector('.countdown-card-inner');
                    if (cardBox) cardBox.style.display = 'none';
                    if (el.innerHTML !== '' && !cardBox) {
                        el.innerHTML = '';
                        el.style.display = 'none';
                    }
                }
            }
        });
    }

    // High-performance smooth CountUp number animation (60fps requestAnimationFrame with easeOutExpo)
    function runCountUp(element, targetVal, duration = 1100) {
        if (!element) return;
        const endVal = parseInt(targetVal, 10);
        if (isNaN(endVal)) return;

        if (element._countUpRaf) {
            cancelAnimationFrame(element._countUpRaf);
        }

        const currentText = (element.textContent || '').replace(/[^\d]/g, '');
        let startVal = parseInt(element.getAttribute('data-current-val') || currentText, 10);
        if (isNaN(startVal)) startVal = 0;

        if (startVal === endVal && element.textContent.trim() !== '') {
            element.textContent = endVal.toLocaleString('en-US');
            return;
        }

        const startTime = performance.now();

        function tick(now) {
            const elapsed = now - startTime;
            const progress = Math.min(1, elapsed / duration);
            const ease = progress === 1 ? 1 : 1 - Math.pow(2, -10 * progress);
            const currentVal = Math.round(startVal + (endVal - startVal) * ease);

            element.textContent = currentVal.toLocaleString('en-US');
            element.setAttribute('data-current-val', currentVal);

            if (progress < 1) {
                element._countUpRaf = requestAnimationFrame(tick);
            } else {
                element.textContent = endVal.toLocaleString('en-US');
                element.setAttribute('data-current-val', endVal);
                element._countUpRaf = null;
            }
        }

        element._countUpRaf = requestAnimationFrame(tick);
    }

    function triggerAllCountUps() {
        document.querySelectorAll('.participant-count-num[data-target-count]').forEach(el => {
            const target = parseInt(el.getAttribute('data-target-count'), 10) || 0;
            runCountUp(el, target, 1100);
        });
    }

    window._cachedUserCoords = null;
    function prewarmUserLocation() {
        if (!navigator.geolocation) return;
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                const candidate = {
                    lat: pos.coords.latitude,
                    lng: pos.coords.longitude,
                    accuracy: pos.coords.accuracy,
                    ts: Date.now()
                };
                // Only cache prewarmed coordinates when accuracy is reasonably tight (avoid caching ±2 km cell-tower noise)
                const acc = Number(candidate.accuracy);
                if (Number.isFinite(acc) && acc > 0 && acc <= 250) {
                    const prev = window._cachedUserCoords;
                    if (!prev || (Date.now() - (prev.ts || 0) > 15000) || acc <= (Number(prev.accuracy) || Infinity)) {
                        window._cachedUserCoords = candidate;
                    }
                }
            },
            () => { },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 15000 }
        );
    }

    
    window.isActivityCardOpen = function(actId) {
        const card = document.querySelector(`.group[data-act-id="${actId}"]`);
        return card ? (card.getAttribute('data-is-open') === '1') : false;
    };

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

            if (!Array.isArray(window.SSR_MY_REGISTERED_ACTS)) {
                window.SSR_MY_REGISTERED_ACTS = [];
            }
            const numId = parseInt(actId, 10);
            if (!window.SSR_MY_REGISTERED_ACTS.includes(numId)) {
                window.SSR_MY_REGISTERED_ACTS.push(numId);
            }
        } catch (e) {}
    }

    function getSavedActivitySlip(actId) {
        try {
            const raw = localStorage.getItem('digit_slip_' + actId);
            if (raw) return JSON.parse(raw);
        } catch (e) {}
        return null;
    }

    function isStudentRegisteredForAct(actId, isRegEnabled = false, isOpenNow = false) {
        if (!actId) return false;
        // หากกิจกรรมไม่ได้เปิดรับลงทะเบียนล่วงหน้า และยังไม่ถึงเวลาเปิดให้เช็กชื่อ -> สถานะต้องเป็นรอเปิดเสมอ
        if (!isRegEnabled && !isOpenNow) {
            return false;
        }
        const numId = parseInt(actId, 10);
        if (Array.isArray(window.SSR_MY_REGISTERED_ACTS) && window.SSR_MY_REGISTERED_ACTS.includes(numId)) {
            return true;
        }
        const slip = getSavedActivitySlip(actId);
        if (slip) {
            if (slip.is_pre_registration && !isRegEnabled && !isOpenNow) {
                return false;
            }
            const currentStuId = (window.SSR_CURRENT_STUDENT && window.SSR_CURRENT_STUDENT.student_id) || localStorage.getItem('digit_last_student_id');
            if (currentStuId && slip.student_id && String(slip.student_id).trim() === String(currentStuId).trim()) {
                return true;
            }
            if (!currentStuId && slip.student_id) {
                return true;
            }
        }
        return false;
    }

    function updateActivityCardButtonToRegistered(actId, slipData) {
        if (slipData) {
            saveActivitySlip(actId, slipData);
        }
        const containers = document.querySelectorAll(`.action-btn-container[data-act-id="${actId}"]`);
        containers.forEach(c => {
            const card = c.closest('.group');
            const isOpenNow = card ? (card.getAttribute('data-is-open') === '1') : false;
            const isPreReg = slipData?.is_pre_registration || false;
            c.innerHTML = buildRegisteredActivityButtonsHtml(actId, '', isOpenNow, isPreReg);
            if (card) {
                const countNum = card.querySelector('.participant-count-num');
                if (countNum) {
                    const currentCount = parseInt(countNum.getAttribute('data-target-count') || countNum.textContent.replace(/[^\d]/g, ''), 10) || 0;
                    const nextVal = currentCount + 1;
                    countNum.setAttribute('data-target-count', nextVal);
                    if (typeof runCountUp === 'function') {
                        runCountUp(countNum, nextVal, 700);
                        countNum.classList.add('scale-125', 'transition-transform');
                        setTimeout(() => countNum.classList.remove('scale-125'), 350);
                    } else {
                        countNum.textContent = nextVal.toLocaleString('en-US');
                    }
                }
            }
        });
    }

    async function viewMyRegistrationSlip(actId) {
        let slipsList = [];
        try {
            slipsList = JSON.parse(localStorage.getItem('digit_slips_' + actId) || '[]');
            if (!Array.isArray(slipsList)) slipsList = [];
        } catch(e) { slipsList = []; }

        if (slipsList.length > 1) {
            window[`_cachedSlips_${actId}`] = slipsList;
            const card = document.querySelector(`.action-btn-container[data-act-id="${actId}"]`);
            const isOpenNow = card && card.closest('.group') ? (card.closest('.group').getAttribute('data-is-open') === '1') : false;

            const optionsHtml = slipsList.map((s, idx) => `
                <button type="button" onclick="Swal.close(); showDigitalSlipModal(window._cachedSlips_${actId}[${idx}]);" class="w-full p-3.5 bg-slate-50 hover:bg-indigo-50 dark:bg-slate-800 dark:hover:bg-slate-700 rounded-2xl border border-slate-200 dark:border-slate-700 text-left transition-all flex items-center justify-between group">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-xl bg-indigo-100 dark:bg-indigo-900/40 text-indigo-600 dark:text-indigo-400 flex items-center justify-center font-bold text-sm">
                            ${idx + 1}
                        </div>
                        <div>
                            <p class="font-bold text-slate-800 dark:text-white text-sm group-hover:text-indigo-600">${escapeHtml(s.student_name || s.student_id)}</p>
                            <p class="text-xs text-slate-400 font-mono">รหัส: ${escapeHtml(s.student_id)}</p>
                        </div>
                    </div>
                    <i class="ph-bold ph-caret-right text-slate-400 group-hover:text-indigo-600 text-lg"></i>
                </button>
            `).join('');

            Swal.fire({
                title: '<div class="text-lg font-bold text-slate-800 dark:text-white">เลือกบัตรคิวที่ต้องการดู</div>',
                html: `
                    <p class="text-xs text-slate-500 mb-4">เครื่องนี้ได้ลงทะเบียนไว้ ${slipsList.length} คน</p>
                    <div class="space-y-2 max-h-60 overflow-y-auto pr-1">
                        ${optionsHtml}
                    </div>
                    <div class="mt-4 pt-3 border-t border-slate-200 dark:border-slate-700">
                        <button type="button" onclick="Swal.close(); registerForAnotherStudent('${actId}', '', ${isOpenNow});" class="w-full py-2.5 px-3 bg-indigo-600 hover:bg-indigo-700 text-white font-medium rounded-xl text-xs transition-colors flex items-center justify-center gap-1.5 shadow-sm">
                            <i class="ph-bold ph-user-plus text-sm"></i>
                            <span>+ ลงทะเบียนคนต่อไปเพิ่ม</span>
                        </button>
                    </div>
                `,
                showConfirmButton: false,
                showCloseButton: true,
                customClass: { popup: 'rounded-3xl p-5' }
            });
            return;
        }

        const savedSlip = getSavedActivitySlip(actId);
        if (savedSlip) {
            showDigitalSlipModal(savedSlip);
            return;
        }

        const sid = (window.SSR_CURRENT_STUDENT && window.SSR_CURRENT_STUDENT.student_id) ? window.SSR_CURRENT_STUDENT.student_id : '';
        if (sid) {
            Swal.fire({
                title: 'กำลังดึงข้อมูลบัตรคิว...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            try {
                const res = await window.apiCall('submitRegistration', {
                    activity_id: actId,
                    student_id: sid
                });
                Swal.close();
                if (res && res.slip_data) {
                    saveActivitySlip(actId, res.slip_data);
                    showDigitalSlipModal(res.slip_data);
                    return;
                }
            } catch (e) {
                Swal.close();
            }
        }

        Swal.fire({
            icon: 'info',
            title: 'ท่านได้ลงทะเบียนแล้ว',
            text: 'ระบบได้บันทึกสิทธิ์ของท่านเรียบร้อยแล้วครับ',
            confirmButtonColor: '#10b981'
        });
    }

    function registerForAnotherStudent(actId, title, isOpenNow) {
        let act = null;
        if (typeof openActivities !== 'undefined' && Array.isArray(openActivities)) {
            act = openActivities.find(a => String(a.id) === String(actId));
        }
        if (!act && window.SSR_ACTIVITIES && Array.isArray(window.SSR_ACTIVITIES)) {
            act = window.SSR_ACTIVITIES.find(a => String(a.id) === String(actId));
        }
        const actTitle = title || (act ? act.title : 'กิจกรรม');

        if (isOpenNow) {
            if (act) {
                registerActivity(
                    act.id,
                    act.title,
                    act.date,
                    act.lat,
                    act.lng,
                    act.radius || 500,
                    act.eval_enabled ?? 1,
                    act.end_date || '',
                    act.target_majors || ''
                );
            } else {
                registerActivity(actId, actTitle, '', '', '', 500, 1, '', '');
            }
        } else {
            if (act && Number(act.reg_enabled) !== 1) {
                Swal.fire({
                    icon: 'info',
                    title: 'ยังไม่ถึงเวลาเปิดให้เช็กชื่อ',
                    text: 'กิจกรรมนี้ยังไม่ถึงเวลาเปิดระบบเช็กชื่อ กรุณารอตามเวลาที่กำหนดครับ',
                    confirmButtonColor: '#6366f1'
                });
                return;
            }
            registerForActivity(actId, actTitle, true);
        }
    }

    function findHomeActivityById(actId) {
        let act = null;
        if (typeof openActivities !== 'undefined' && Array.isArray(openActivities)) {
            act = openActivities.find(a => String(a.id) === String(actId)) || null;
        }
        if (!act && Array.isArray(window.SSR_ACTIVITIES)) {
            act = window.SSR_ACTIVITIES.find(a => String(a.id) === String(actId)) || null;
        }
        return act;
    }

    function isActivityAllowExternalById(actId) {
        const act = findHomeActivityById(actId);
        if (act) {
            if (act.allow_external !== undefined && act.allow_external !== null) {
                return Number(act.allow_external) === 1;
            }
            const tm = String(act.target_majors || '');
            if (tm.includes('บุคคลภายนอก') || tm.includes('ต่างคณะ')) return true;
        }
        const timerEl = document.querySelector(`.countdown-timer[data-act-id="${actId}"]`);
        if (timerEl && timerEl.getAttribute('data-act-allow-external') === '1') {
            return true;
        }
        return false;
    }

    async function registerForActivity(id, title, forcePromptNew = false) {
        const allowExternal = isActivityAllowExternalById(id);

        if (!forcePromptNew && window.SSR_CURRENT_STUDENT && window.SSR_CURRENT_STUDENT.student_id) {
            const studentId = String(window.SSR_CURRENT_STUDENT.student_id).trim();
            localStorage.setItem('digit_last_student_id', studentId);
            Swal.fire({
                title: 'กำลังลงทะเบียนล่วงหน้า...',
                allowOutsideClick: false,
                didOpen: () => { Swal.showLoading(); }
            });
            try {
                const res = await window.apiCall('submitRegistration', {
                    activity_id: id,
                    student_id: studentId
                });
                if (res && res.success) {
                    Swal.close();
                    if (res.slip_data) {
                        saveActivitySlip(id, res.slip_data);
                        updateActivityCardButtonToRegistered(id, res.slip_data);
                        showDigitalSlipModal(res.slip_data);
                    } else {
                        updateActivityCardButtonToRegistered(id);
                        Swal.fire({ icon: 'success', title: 'ลงทะเบียนสำเร็จ', text: res.message || 'บันทึกข้อมูลการลงทะเบียนล่วงหน้าเรียบร้อยแล้ว' });
                    }
                } else {
                    Swal.fire({ icon: 'warning', title: 'ไม่สามารถลงทะเบียนได้', text: res?.message || 'เกิดข้อผิดพลาดในการลงทะเบียน กรุณาลองใหม่อีกครั้ง' });
                }
            } catch (err) {
                Swal.fire({ icon: 'error', title: 'การเชื่อมต่อผิดพลาด', text: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง' });
            }
            return;
        }

        const savedStuId = forcePromptNew ? '' : (localStorage.getItem('digit_last_student_id') || '');
        const facultyOptionsHtml = [
            'คณะวิทยาศาสตร์และเทคโนโลยี',
            'คณะเทคโนโลยีอุตสาหกรรม',
            'วิทยาลัยการแพทย์พื้นบ้านและการแพทย์ทางเลือก',
            'คณะสาธารณสุขศาสตร์',
            'คณะพยาบาลศาสตร์',
            'คณะครุศาสตร์',
            'คณะมนุษยศาสตร์และสังคมศาสตร์',
            'คณะวิทยาการจัดการ',
            'คณะการท่องเที่ยวและการโรงแรม',
            'คณะบัญชี',
            'คณะสังคมศาสตร์',
            'คณะนิติศาสตร์',
            'คณะรัฐศาสตร์และรัฐประศาสนศาสตร์',
            'อื่นๆ'
        ].map(f => `<option value="${escapeHtml(f)}">${escapeHtml(f === 'อื่นๆ' ? 'อื่นๆ (ระบุเอง)' : f)}</option>`).join('');

        let activeRegTab = 'student';
        let activeExtType = 'other_faculty';

        const modalHtml = `
            <div class="text-left text-sm text-slate-600 dark:text-slate-300 space-y-3" style="font-family: 'Prompt', sans-serif;">
                <div class="p-3 rounded-xl bg-indigo-50/80 dark:bg-indigo-950/40 border border-indigo-100 dark:border-indigo-900">
                    <p class="font-semibold text-slate-800 dark:text-white text-sm leading-snug">กิจกรรม: <span class="text-indigo-600 dark:text-indigo-400">${escapeHtml(title)}</span></p>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-0.5">${allowExternal ? 'กิจกรรมนี้เปิดรับทั้งนักศึกษา DIGIT และบุคคลภายนอก / ต่างคณะ' : (forcePromptNew ? 'กรุณากรอกรหัสนักศึกษาของคนที่ต้องการลงทะเบียน' : 'กรุณากรอกรหัสนักศึกษาเพื่อลงทะเบียนจองสิทธิ์ล่วงหน้า')}</p>
                </div>

                ${allowExternal ? `
                <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-100 dark:bg-slate-800 rounded-xl border border-slate-200 dark:border-slate-700">
                    <button type="button" id="prereg-tab-student" class="py-2 px-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-indigo-600 text-white shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5">
                        <i class="ph-bold ph-student"></i><span>นักศึกษา DIGIT</span>
                    </button>
                    <button type="button" id="prereg-tab-external" class="py-2 px-2.5 rounded-lg text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-slate-700 transition-all cursor-pointer flex items-center justify-center gap-1.5">
                        <i class="ph-bold ph-globe-hemisphere-east"></i><span>คนนอก / ต่างคณะ</span>
                    </button>
                </div>
                ` : ''}

                <div id="prereg-panel-student" class="space-y-2">
                    <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200">รหัสนักศึกษา <span class="text-rose-500">*</span></label>
                    <input type="text" id="prereg-student-id" value="${escapeHtml(savedStuId)}" maxlength="15" inputmode="numeric"
                        class="w-full px-4 py-3 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-center font-mono text-lg font-bold tracking-wider outline-none focus:border-indigo-500"
                        placeholder="กรอกรหัสนักศึกษา 9 หรือ 11 หลัก">
                </div>

                ${allowExternal ? `
                <div id="prereg-panel-external" class="hidden space-y-3 max-h-[52vh] overflow-y-auto pr-1">
                    <div class="grid grid-cols-2 gap-1.5 p-1 bg-slate-50 dark:bg-slate-800/70 rounded-xl border border-slate-200 dark:border-slate-700">
                        <button type="button" id="prereg-ext-other" class="py-1.5 px-2 rounded-lg text-xs font-semibold bg-emerald-600 text-white transition-all cursor-pointer">นศ. ต่างคณะ มร.ชร.</button>
                        <button type="button" id="prereg-ext-general" class="py-1.5 px-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 transition-all cursor-pointer">บุคคลทั่วไป / หน่วยงาน</button>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">ชื่อ <span class="text-rose-500">*</span></label>
                            <input type="text" id="prereg-ext-fname" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm outline-none focus:border-indigo-500" placeholder="เช่น นายสมชาย">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">นามสกุล <span class="text-rose-500">*</span></label>
                            <input type="text" id="prereg-ext-lname" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm outline-none focus:border-indigo-500" placeholder="นามสกุล">
                        </div>
                    </div>
                    <div id="prereg-ext-other-fields" class="space-y-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">คณะ <span class="text-rose-500">*</span></label>
                            <select id="prereg-ext-faculty" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm outline-none focus:border-indigo-500">
                                <option value="">-- กรุณาเลือกคณะ --</option>
                                ${facultyOptionsHtml}
                            </select>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">สาขาวิชา <span class="text-rose-500">*</span></label>
                                <input type="text" id="prereg-ext-major" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm outline-none focus:border-indigo-500" placeholder="เช่น นิติศาสตร์">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">รหัสนักศึกษา <span class="text-rose-500">*</span></label>
                                <input type="text" id="prereg-ext-sid" maxlength="20" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm font-mono outline-none focus:border-indigo-500" placeholder="รหัสนักศึกษา">
                            </div>
                        </div>
                    </div>
                    <div id="prereg-ext-org-wrap" class="hidden">
                        <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">หน่วยงาน / สังกัด / สถานศึกษา <span class="text-slate-400 font-normal">(เว้นว่างได้)</span></label>
                        <input type="text" id="prereg-ext-org" maxlength="150" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm outline-none focus:border-indigo-500" placeholder="เช่น บุคคลทั่วไป, โรงเรียน..., บริษัท...">
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">เลขบัตรประชาชน (13 หลัก) <span class="text-rose-500">*</span></label>
                            <input type="text" id="prereg-ext-cid" maxlength="13" inputmode="numeric" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm font-mono outline-none focus:border-indigo-500" placeholder="เลข 13 หลัก">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-slate-700 dark:text-slate-200 mb-1">เบอร์โทรศัพท์ <span class="text-slate-400 font-normal">(ไม่บังคับ)</span></label>
                            <input type="tel" id="prereg-ext-phone" maxlength="20" class="w-full px-3 py-2.5 rounded-xl border border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-900 text-slate-800 dark:text-white text-sm outline-none focus:border-indigo-500" placeholder="08X-XXX-XXXX">
                        </div>
                    </div>
                    <label class="flex items-start gap-2.5 p-2.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700 cursor-pointer">
                        <input type="checkbox" id="prereg-ext-pdpa" class="mt-0.5 h-4 w-4 rounded text-indigo-600 border-slate-300">
                        <span class="text-[11px] text-slate-600 dark:text-slate-300 leading-relaxed">ยินยอมให้จัดเก็บข้อมูลส่วนบุคคลเพื่อการลงทะเบียนเข้าร่วมกิจกรรมตาม พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)</span>
                    </label>
                </div>
                ` : ''}
            </div>
        `;

        const modalResult = await Swal.fire({
            title: '<div class="text-xl font-bold text-slate-800 dark:text-white">ลงทะเบียนล่วงหน้า</div>',
            html: modalHtml,
            width: allowExternal ? '36rem' : '28rem',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันลงทะเบียน',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#6366f1',
            cancelButtonColor: '#94a3b8',
            showLoaderOnConfirm: true,
            allowOutsideClick: () => !Swal.isLoading(),
            customClass: {
                popup: 'rounded-[2rem] p-5 sm:p-6 shadow-2xl'
            },
            didOpen: () => {
                const tabStu = document.getElementById('prereg-tab-student');
                const tabExt = document.getElementById('prereg-tab-external');
                const panelStu = document.getElementById('prereg-panel-student');
                const panelExt = document.getElementById('prereg-panel-external');
                const extOtherBtn = document.getElementById('prereg-ext-other');
                const extGenBtn = document.getElementById('prereg-ext-general');
                const extOtherFields = document.getElementById('prereg-ext-other-fields');
                const extOrgWrap = document.getElementById('prereg-ext-org-wrap');
                const extFacSelect = document.getElementById('prereg-ext-faculty');

                const switchTab = (tab) => {
                    activeRegTab = tab;
                    Swal.resetValidationMessage();
                    if (!tabStu || !tabExt || !panelStu || !panelExt) return;
                    if (tab === 'external') {
                        tabStu.className = 'py-2 px-2.5 rounded-lg text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-slate-700 transition-all cursor-pointer flex items-center justify-center gap-1.5';
                        tabExt.className = 'py-2 px-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-indigo-600 text-white shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5';
                        panelStu.classList.add('hidden');
                        panelExt.classList.remove('hidden');
                        document.getElementById('prereg-ext-fname')?.focus();
                    } else {
                        tabStu.className = 'py-2 px-2.5 rounded-lg text-xs sm:text-sm font-semibold bg-indigo-600 text-white shadow-xs transition-all cursor-pointer flex items-center justify-center gap-1.5';
                        tabExt.className = 'py-2 px-2.5 rounded-lg text-xs sm:text-sm font-medium text-slate-600 dark:text-slate-300 hover:bg-white/70 dark:hover:bg-slate-700 transition-all cursor-pointer flex items-center justify-center gap-1.5';
                        panelExt.classList.add('hidden');
                        panelStu.classList.remove('hidden');
                        document.getElementById('prereg-student-id')?.focus();
                    }
                };

                const switchExtSubType = (sub) => {
                    activeExtType = sub;
                    Swal.resetValidationMessage();
                    if (!extOtherBtn || !extGenBtn || !extOtherFields || !extOrgWrap) return;
                    if (sub === 'general') {
                        extOtherBtn.className = 'py-1.5 px-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 transition-all cursor-pointer';
                        extGenBtn.className = 'py-1.5 px-2 rounded-lg text-xs font-semibold bg-emerald-600 text-white transition-all cursor-pointer';
                        extOtherFields.classList.add('hidden');
                        extOrgWrap.classList.remove('hidden');
                    } else {
                        extOtherBtn.className = 'py-1.5 px-2 rounded-lg text-xs font-semibold bg-emerald-600 text-white transition-all cursor-pointer';
                        extGenBtn.className = 'py-1.5 px-2 rounded-lg text-xs font-medium text-slate-600 dark:text-slate-300 transition-all cursor-pointer';
                        extOtherFields.classList.remove('hidden');
                        extOrgWrap.classList.toggle('hidden', !(extFacSelect && extFacSelect.value === 'อื่นๆ'));
                    }
                };

                if (tabStu) tabStu.addEventListener('click', () => switchTab('student'));
                if (tabExt) tabExt.addEventListener('click', () => switchTab('external'));
                if (extOtherBtn) extOtherBtn.addEventListener('click', () => switchExtSubType('other_faculty'));
                if (extGenBtn) extGenBtn.addEventListener('click', () => switchExtSubType('general'));
                if (extFacSelect) {
                    extFacSelect.addEventListener('change', () => {
                        if (activeExtType === 'other_faculty' && extOrgWrap) {
                            extOrgWrap.classList.toggle('hidden', extFacSelect.value !== 'อื่นๆ');
                        }
                    });
                }

                const stuInput = document.getElementById('prereg-student-id');
                if (stuInput) {
                    stuInput.focus();
                    stuInput.addEventListener('keypress', (e) => {
                        if (e.key === 'Enter') Swal.clickConfirm();
                    });
                }
            },
            preConfirm: async () => {
                let payload = { activity_id: id };

                if (allowExternal && activeRegTab === 'external') {
                    const fname = (document.getElementById('prereg-ext-fname')?.value || '').trim();
                    const lname = (document.getElementById('prereg-ext-lname')?.value || '').trim();
                    const cid = (document.getElementById('prereg-ext-cid')?.value || '').replace(/\D+/g, '');
                    const phone = (document.getElementById('prereg-ext-phone')?.value || '').trim();
                    const org = (document.getElementById('prereg-ext-org')?.value || '').trim();
                    const pdpa = !!document.getElementById('prereg-ext-pdpa')?.checked;

                    if (!fname || !lname) {
                        Swal.showValidationMessage('กรุณากรอกชื่อและนามสกุลให้ครบถ้วน');
                        return false;
                    }
                    if (activeExtType === 'other_faculty') {
                        const fac = (document.getElementById('prereg-ext-faculty')?.value || '').trim();
                        const major = (document.getElementById('prereg-ext-major')?.value || '').trim();
                        const extSid = (document.getElementById('prereg-ext-sid')?.value || '').trim();
                        if (!fac || !major || !extSid) {
                            Swal.showValidationMessage('กรุณากรอกคณะ สาขาวิชา และรหัสนักศึกษาให้ครบถ้วน');
                            return false;
                        }
                        payload.faculty = fac;
                        payload.major = major;
                        payload.student_id = extSid;
                    }
                    if (cid.length !== 13) {
                        Swal.showValidationMessage('กรุณากรอกเลขประจำตัวประชาชน 13 หลักให้ครบถ้วน');
                        return false;
                    }
                    if (!pdpa) {
                        Swal.showValidationMessage('กรุณาติ๊กยินยอมเงื่อนไข PDPA ก่อนลงทะเบียน');
                        return false;
                    }

                    payload.participant_type = 'external';
                    payload.external_type = activeExtType;
                    payload.first_name = fname;
                    payload.last_name = lname;
                    payload.cid = cid;
                    payload.phone = phone;
                    payload.organization = org;
                    payload.pdpa_consent = '1';
                } else {
                    const studentId = (document.getElementById('prereg-student-id')?.value || '').trim();
                    if (!studentId) {
                        Swal.showValidationMessage('กรุณากรอกรหัสนักศึกษา');
                        return false;
                    }
                    localStorage.setItem('digit_last_student_id', studentId);
                    payload.participant_type = 'student';
                    payload.student_id = studentId;
                }

                try {
                    const res = await window.apiCall('submitRegistration', payload);
                    if (res && res.success) {
                        return res;
                    }
                    Swal.showValidationMessage(res?.message || 'ไม่สามารถลงทะเบียนได้ กรุณาตรวจสอบข้อมูลอีกครั้ง');
                    return false;
                } catch (err) {
                    Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กรุณาลองใหม่อีกครั้ง');
                    return false;
                }
            }
        });

        if (!modalResult.isConfirmed || !modalResult.value) return;

        const res = modalResult.value;
        if (res.slip_data) {
            if (res.slip_data.student_id) {
                localStorage.setItem('digit_last_student_id', res.slip_data.student_id);
            }
            saveActivitySlip(id, res.slip_data);
            updateActivityCardButtonToRegistered(id, res.slip_data);
            showDigitalSlipModal(res.slip_data);
        } else {
            updateActivityCardButtonToRegistered(id);
            Swal.fire({
                icon: 'success',
                title: 'ลงทะเบียนสำเร็จ',
                text: res.message || 'บันทึกข้อมูลการลงทะเบียนล่วงหน้าเรียบร้อยแล้ว'
            });
        }
    }

    function renderActivityActionButton(act, isOpenNow, safeTitle, safeDate, safeLat, safeLng, safeRadius, evalEnabled, endDate, targetMajors) {
        const isRegEnabled = Number(act.reg_enabled) === 1;

        // หากกิจกรรมยังไม่เปิด และไม่ได้เปิดลงทะเบียนล่วงหน้า -> ต้องแสดงปุ่มรอเปิดเสมอ
        if (!isOpenNow && !isRegEnabled) {
            return `
                <button type="button" class="btn-register act-btn-waiting w-full font-semibold py-2.5 px-4 rounded-xl text-xs sm:text-sm cursor-not-allowed flex items-center justify-center gap-1.5" disabled>
                    <i class="ph-bold ph-clock text-sm text-indigo-600 dark:text-indigo-400"></i>
                    <span>รอเปิดเช็กชื่อ</span>
                </button>
            `;
        }

        if (typeof isStudentRegisteredForAct === 'function' && isStudentRegisteredForAct(act.id, isRegEnabled, isOpenNow)) {
            return buildRegisteredActivityButtonsHtml(act.id, act.title || '', isOpenNow, isRegEnabled && !isOpenNow);
        }
        const jsArg = (v) => typeof escapeJsInlineArg === 'function'
            ? escapeJsInlineArg(v)
            : JSON.stringify(String(v ?? '')).replace(/</g, '\\u003c').replace(/>/g, '\\u003e').replace(/&/g, '\\u0026').replace(/'/g, '\\u0027').replace(/"/g, '&quot;');
        if (isOpenNow) {
            return `
                <button type="button" onclick="registerActivity(${jsArg(act.id)}, ${jsArg(act.title || '')}, ${jsArg(act.date || '')}, ${jsArg(act.lat ?? '')}, ${jsArg(act.lng ?? '')}, ${jsArg(act.radius ?? 500)}, ${jsArg(evalEnabled)}, ${jsArg(endDate)}, ${jsArg(act.target_majors || '')})" class="btn-register act-btn-checkin w-full text-center py-2.5 sm:py-3 px-4 rounded-xl text-xs sm:text-sm inline-flex items-center justify-center gap-2 cursor-pointer active:scale-[0.98]">
                    <span>เช็กชื่อเข้าร่วมกิจกรรม</span>
                    <i class="ph-bold ph-arrow-right text-sm"></i>
                </button>
            `;
        }
        if (isRegEnabled) {
            return `
                <button type="button" onclick="registerForActivity(${jsArg(act.id)}, ${jsArg(act.title || '')})" class="btn-pre-register act-btn-prereg w-full py-2.5 px-4 rounded-xl text-xs sm:text-sm flex items-center justify-center gap-2 cursor-pointer">
                    <i class="ph-bold ph-note-pencil text-base"></i>
                    <span>ลงทะเบียนล่วงหน้า</span>
                </button>
            `;
        }
        return `
            <button type="button" class="btn-register act-btn-waiting w-full font-semibold py-2.5 px-4 rounded-xl text-xs sm:text-sm cursor-not-allowed flex items-center justify-center gap-1.5" disabled>
                <i class="ph-bold ph-clock text-sm text-indigo-600 dark:text-indigo-400"></i>
                <span>รอเปิดเช็กชื่อ</span>
            </button>
        `;
    }

    async function registerActivity(id, title, date, actLat, actLng, actRadius = 500, evalEnabled = '1', endDate = '', targetMajors = '') {
        const allowExternal = isActivityAllowExternalById(id);
        if (hasCoordinateValue(actLat) && hasCoordinateValue(actLng)) {
            prewarmUserLocation();
        }
        const quotes = [
            "การเรียนรู้ไม่มีที่สิ้นสุด",
            "ความพยายามอยู่ที่ไหน ความสำเร็จอยู่ที่นั่น",
            "ลงมือทำวันนี้ ดีกว่ารอพรุ่งนี้",
            "ทุกความสำเร็จ เริ่มต้นจากการลงมือทำ",
            "อนาคตที่ดี สร้างได้ด้วยตัวเราเอง"
        ];
        const randomQuote = quotes[Math.floor(Math.random() * quotes.length)];
        const formattedDateDisplay = typeof formatThaiDate === 'function' ? formatThaiDate(date, endDate) : date;
        const htmlContent = `
            <div class="text-center p-1 sm:p-2" style="font-family: 'Prompt', sans-serif;">
                <div class="w-16 h-16 bg-indigo-600 text-white rounded-2xl flex items-center justify-center mx-auto mb-4 shadow-sm">
                    <i class="ph-bold ph-calendar-check text-3xl"></i>
                </div>
                
                <h2 class="text-xl sm:text-2xl font-bold lp-text-title mb-1.5">เช็กชื่อเข้าร่วมกิจกรรม</h2>
                <p class="lp-text-muted font-medium text-sm sm:text-base mb-3">${escapeHtml(title)}</p>
                ${targetMajors ? `
                <div class="inline-flex items-center gap-1.5 text-xs font-medium text-indigo-700 dark:text-indigo-300 bg-indigo-50 dark:bg-indigo-950/60 px-3 py-1 rounded-lg border border-indigo-200 dark:border-indigo-800 mb-3">
                    <i class="ph-bold ph-graduation-cap text-sm text-indigo-600 dark:text-indigo-400"></i>
                    <span>เฉพาะสาขา: ${escapeHtml(targetMajors)}</span>
                </div>
                ` : ''}
                
                <div class="inline-flex items-center gap-1.5 lp-text-muted text-xs sm:text-sm lp-subcard px-4 py-2 rounded-xl mb-5">
                    <i class="ph-bold ph-calendar-blank text-base text-indigo-600 dark:text-indigo-400"></i>
                    <span>${escapeHtml(formattedDateDisplay)}</span>
                </div>
                
                <div class="text-left space-y-2">
                    <label for="student_id_input" class="block text-xs sm:text-sm font-semibold lp-text-title">ระบุรหัสนักศึกษาเพื่อเช็กชื่อ</label>
                    <div class="relative">
                        <div class="absolute inset-y-0 left-0 pl-4 flex items-center pointer-events-none lp-text-muted">
                            <i class="ph-bold ph-student text-lg"></i>
                        </div>
                        <input type="text" id="student_id_input" inputmode="numeric" class="lp-input block w-full pl-11 pr-4 py-3.5 rounded-xl outline-none font-medium text-base sm:text-lg" placeholder="กรอกรหัสนักศึกษา">
                    </div>
                </div>

                ${allowExternal ? `
                <div class="mt-4">
                    <a href="checkin.php?id=${encodeURIComponent(id)}&mode=external"
                        class="w-full py-2.5 px-4 rounded-xl bg-emerald-50 hover:bg-emerald-100 dark:bg-emerald-950/50 dark:hover:bg-emerald-900/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800 text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-2 transition-colors">
                        <i class="ph-bold ph-globe-hemisphere-east text-base"></i>
                        <span>สำหรับบุคคลภายนอก / ต่างคณะ (ลงทะเบียนที่นี่)</span>
                        <i class="ph-bold ph-arrow-right text-xs"></i>
                    </a>
                </div>
                ` : ''}
                
                <div class="mt-5 pt-4 border-t border-slate-200 dark:border-slate-800 text-center">
                    <p class="text-xs lp-text-muted">" ${randomQuote} "</p>
                </div>
            </div>
        `;

        const result = await Swal.fire({
            html: htmlContent,
            width: '36rem',
            showCancelButton: false,
            showConfirmButton: true,
            confirmButtonText: '<div class="flex items-center justify-center gap-2"><i class="ph-bold ph-magnifying-glass text-lg"></i><span class="text-sm sm:text-base font-semibold">ค้นหาข้อมูลนักศึกษา</span></div>',
            customClass: {
                popup: 'lp-surface rounded-2xl p-5 sm:p-7 shadow-xl',
                confirmButton: 'lp-btn-primary w-full sm:w-auto px-10 mt-5 py-3.5 rounded-xl flex items-center justify-center cursor-pointer transition-colors',
                validationMessage: 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 text-xs sm:text-sm font-medium rounded-xl p-3 mt-4 border border-rose-200 dark:border-rose-800 flex items-center justify-center'
            },
            buttonsStyling: false,
            didOpen: () => {
                const input = document.getElementById('student_id_input');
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

                try {
                    const fd = new FormData();
                    fd.append('action', 'getStudentData');
                    fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                    fd.append('student_id', sid);

                    const res = await fetch('api/index.php', { method: 'POST', body: fd });
                    const result = await res.json();
                    if (!result.success || !result.data) {
                        if (result.code === 'student_not_found') {
                            if (allowExternal) {
                                Swal.close();
                                window.location.href = `checkin.php?id=${encodeURIComponent(id)}&sid=${encodeURIComponent(sid)}&not_found=1`;
                                return false;
                            }
                            Swal.showValidationMessage('<i class="ph-bold ph-warning-circle text-lg mr-1"></i> ไม่พบรหัสนักศึกษานี้ในระบบ (กิจกรรมนี้เปิดรับเฉพาะนักศึกษาคณะเทคโนโลยีดิจิทัล)');
                            return false;
                        }
                        Swal.showValidationMessage('<i class="ph-bold ph-warning-circle text-lg mr-1"></i> ' + (result.message || 'ไม่พบข้อมูลนักศึกษารหัสนี้ในระบบ'));
                        return false;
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
                        Swal.showValidationMessage('<i class="ph-bold ph-warning-circle text-lg mr-1"></i> ' + (statusResult.message || 'Activity is not open'));
                        return false;
                    }

                    if (statusResult.data && statusResult.data.has_checked_in) {
                        Swal.showValidationMessage('<i class="ph-bold ph-warning-circle text-lg mr-1"></i> คุณได้เช็กชื่อเข้าร่วมกิจกรรมนี้เรียบร้อยแล้ว ไม่สามารถเช็กชื่อซ้ำได้');
                        return false;
                    }

                    if (statusResult.data && statusResult.data.has_evaluated) {
                        Swal.showValidationMessage('<i class="ph-bold ph-warning-circle text-lg mr-1"></i> คุณประเมินกิจกรรมนี้ไปแล้ว');
                        return false;
                    }

                    return {
                        ...result.data,
                        checkin_status: statusResult.data || {}
                    };
                } catch (error) {
                    Swal.showValidationMessage('ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้');
                    return false;
                }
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
        const initialGpsHtml = requiresGps ? `
            <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                <p class="text-xs lp-text-muted">กำลังจับสัญญาณดาวเทียม GPS...</p>
            </div>
        ` : renderGPSStatus(true, 'no_gps');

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
                    const accNum = Number(coords && coords.accuracy);
                    if (coords && hasCoordinateValue(coords.lat) && hasCoordinateValue(coords.lng) && Number.isFinite(accNum) && accNum > 0 && accNum <= 250) {
                        window._cachedUserCoords = coords;
                    }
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
                        canSubmitGPS = false;
                        gpsBlockInfo = { reason: 'error' };
                        statusContainer.innerHTML = renderGPSStatus(false, 'error', 0, 0, targetRadius, '', { errorReason: 'unsupported' });
                        updateSubmitBtn();
                        return;
                    }
                    if (!canSubmitGPS) {
                        gpsBlockInfo = { reason: 'refining' };
                        statusContainer.innerHTML = `
                            <div class="lp-subcard border-dashed rounded-2xl p-4 text-center animate-pulse">
                                <i class="ph-bold ph-map-pin-line text-2xl lp-text-muted mb-1.5 block"></i>
                                <p class="text-xs lp-text-muted">${isManualRetry ? 'กำลังจับสัญญาณดาวเทียม GPS ใหม่...' : 'กำลังจับสัญญาณดาวเทียม GPS...'}</p>
                            </div>
                        `;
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
                                canSubmitGPS = false;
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
                    // ดึงพิกัดแบบไม่บล็อกหน้าจอ (ถ้ามี)
                    if (navigator.geolocation && !userCoords) {
                        navigator.geolocation.getCurrentPosition(
                            (pos) => {
                                userCoords = { lat: pos.coords.latitude, lng: pos.coords.longitude, accuracy: pos.coords.accuracy, ts: Date.now() };
                                if (Number(pos.coords.accuracy) > 0 && Number(pos.coords.accuracy) <= 250) {
                                    window._cachedUserCoords = userCoords;
                                }
                            },
                            () => { },
                            { enableHighAccuracy: false, timeout: 3000, maximumAge: 120000 }
                        );
                    }
                } else {
                    const cached = window._cachedUserCoords;
                    const cachedAcc = Number(cached && cached.accuracy);
                    const cachedFresh = Boolean(
                        cached &&
                        hasCoordinateValue(cached.lat) &&
                        hasCoordinateValue(cached.lng) &&
                        (Date.now() - (cached.ts || 0) < 15000) &&
                        Number.isFinite(cachedAcc) && cachedAcc > 0 && cachedAcc <= 150
                    );
                    if (cachedFresh && evaluateGpsCheckinRadius(targetLat, targetLng, cached, targetRadius).allowed) {
                        applyPositionResult(cached, false, { isRefining: false });
                    } else {
                        requestCheckinPosition(false);
                    }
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
                    const pdpaFd = new FormData();
                    pdpaFd.append('action', 'checkPdpa');
                    pdpaFd.append('student_id', student.student.id || student.student_id);
                    pdpaFd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');

                    try {
                        const pdpaRes = await fetch('api/index.php', { method: 'POST', body: pdpaFd });
                        const pdpaData = await pdpaRes.json();

                        if (pdpaData.success && !pdpaData.accepted) {
                            const pdpaResult = await Swal.fire({

                                html: `
                                <div class="text-left font-light" style="font-family: 'Prompt', sans-serif;">
                                    <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-5 border-b border-slate-100 pb-4">
                                        <div class="w-12 h-12 bg-blue-100 text-blue-600 rounded-2xl flex items-center justify-center shrink-0 shadow-inner">
                                            <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path></svg>
                                        </div>
                                        <div>
                                            <h2 class="text-lg sm:text-2xl font-light text-slate-800 tracking-tight">นโยบายความเป็นส่วนตัว</h2>
                                            <p class="text-slate-500 text-xs sm:text-sm font-light">Personal Data Protection Act (PDPA)</p>
                                        </div>
                                    </div>
                                    
                                    <div class="bg-slate-50 border border-slate-200 rounded-[1.5rem] p-4 sm:p-6 text-sm sm:text-base text-slate-700 space-y-4 max-h-[55vh] overflow-y-auto font-light" style="scrollbar-width: thin;">
                                        <p class="font-light text-slate-800 text-base sm:text-lg">ความยินยอมในการจัดเก็บข้อมูล</p>
                                        <p class="leading-relaxed text-sm font-light">เราให้ความสำคัญกับการปกป้องข้อมูลส่วนบุคคลของคุณ เพื่อให้เป็นไปตาม <span class="font-light text-blue-600">พ.ร.บ. คุ้มครองข้อมูลส่วนบุคคล (PDPA)</span> เรามีความจำเป็นต้องจัดเก็บและประมวลผลข้อมูลที่ท่านให้เพื่อวัตถุประสงค์ในการเช็กชื่อเข้าร่วมกิจกรรม การบันทึกชั่วโมงกิจกรรม และการประเมินผล</p>
                                        
                                        <div class="bg-white p-4 sm:p-5 rounded-2xl border border-slate-200 shadow-sm mt-4">
                                            <p class="font-light text-slate-800 mb-3 flex items-center gap-2">
                                                <svg class="w-5 h-5 text-blue-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 002-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                                                ข้อมูลที่เราจัดเก็บ:
                                            </p>
                                            <ul class="list-none space-y-2.5 text-slate-600 pl-1 text-[13px] sm:text-sm font-light">
                                                <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span>รหัสนักศึกษา / ชื่อ-นามสกุล / สาขาวิชา</span></li>
                                                <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span><span class="text-slate-800 font-light">อีเมล / เลขบัตรประจำตัวประชาชน 13 หลัก</span></span></li>
                                                <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span>ข้อมูลตำแหน่ง (GPS) ในการเช็คอิน (หากมี)</span></li>
                                                <li class="flex items-start gap-2"><div class="w-5 h-5 rounded-full bg-green-100 text-green-600 flex items-center justify-center shrink-0 mt-0.5"><i class="ph-bold ph-check text-xs"></i></div> <span>ความคิดเห็นที่ได้จากการประเมินผลกิจกรรม</span></li>
                                            </ul>
                                        </div>
                                        
                                        <div class="flex items-start gap-3 p-4 bg-blue-50/80 border border-blue-100 text-blue-800 rounded-2xl mt-4">
                                            <svg class="w-5 h-5 shrink-0 mt-0.5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                            <p class="text-xs sm:text-[13px] font-light leading-relaxed">การกด <span class="text-blue-900 font-light">"ข้าพเจ้าขอยอมรับ"</span> ถือว่าท่านได้อ่านและยินยอมให้เราเก็บรวบรวมและประมวลผลข้อมูลส่วนบุคคลของท่านตามวัตถุประสงค์ดังกล่าว</p>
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
                                    cancelButton: 'bg-slate-100 hover:bg-slate-200 text-slate-600 font-light py-3.5 sm:py-4 px-6 rounded-2xl w-full sm:w-auto sm:w-1/3 mt-3 sm:mt-0 transition-all text-sm sm:text-base order-2 sm:order-1',
                                    actions: 'flex flex-col sm:flex-row w-full gap-4 mt-6 sm:mt-8'
                                },
                                allowOutsideClick: false

                            });

                            if (!pdpaResult.isConfirmed) {
                                Swal.fire('การเช็กชื่อถูกยกเลิก', 'คุณต้องยอมรับเงื่อนไข PDPA เพื่อเช็กชื่อเข้าร่วมกิจกรรม', 'warning');
                                return;
                            }
                            student.pdpa_consent = '1';
                        }
                    } catch (e) {
                        console.error('PDPA Check Error', e);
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

    async function submitDirectCheckinWithoutEvaluation(student, actId, title, userCoords, programType) {
        const fdChk = new FormData();
        fdChk.append('action', 'checkin');
        fdChk.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
        fdChk.append('activity_id', actId);
        fdChk.append('student_id', student.student?.id || student.student?.student_id || student.student_id || '');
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
                    updateActivityCardButtonToRegistered(actId, resultChk.slip_data);
                    showDigitalSlipModal(resultChk.slip_data);
                } else {
                    updateActivityCardButtonToRegistered(actId);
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
                    updateActivityCardButtonToRegistered(actId, resultChk.slip_data);
                    showPushNotification('ลงทะเบียนกิจกรรมสำเร็จ', 'คุณได้เข้าร่วมกิจกรรม ' + escapeHtml(title) + ' เรียบร้อยแล้ว');
                    setTimeout(() => showDigitalSlipModal(resultChk.slip_data), 500);
                } else {
                    updateActivityCardButtonToRegistered(actId);
                    showPushNotification('ลงทะเบียนกิจกรรมสำเร็จ', 'คุณได้เข้าร่วมกิจกรรม ' + escapeHtml(title) + ' เรียบร้อยแล้ว');
                    setTimeout(() => window.location.reload(), 2000);
                }
            } else {
                Swal.fire('เกิดข้อผิดพลาด', resultChk.message || 'เกิดข้อผิดพลาดในการบันทึกข้อมูล', 'error');
            }
        } catch (e) {
            Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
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
                // No evaluation questions found, submit checkin directly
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
                    const match = firstQ.match(/^(\d+)\.\d+/);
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
                    popup: 'eval-swal-popup dark:bg-slate-900 dark:border-slate-800 shadow-2xl border border-slate-100',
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

                            // Submit Checkin
                            const fdChk = new FormData();
                            fdChk.append('action', 'checkin');
                            fdChk.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                            fdChk.append('activity_id', actId);
                            fdChk.append('student_id', student.student?.id || student.student?.student_id || student.student_id || '');
                            fdChk.append('student_major', student.student?.major || '');
                            fdChk.append('program_type', programType || '');
                            if (student.pdpa_consent === '1') fdChk.append('pdpa_consent', '1');

                            if (userCoords) {
                                fdChk.append('lat', userCoords.lat ?? '');
                                fdChk.append('lng', userCoords.lng ?? '');
                                if (userCoords.accuracy !== undefined) fdChk.append('accuracy', userCoords.accuracy);
                            }

                            const resChk = await fetch('api/index.php', { method: 'POST', body: fdChk });
                            const rawChkText = await resChk.text();
                            let resultChk;
                            try {
                                resultChk = JSON.parse(rawChkText);
                            } catch (e) {
                                console.error('Checkin Invalid JSON:', rawChkText);
                                Swal.showValidationMessage('เซิร์ฟเวอร์ตอบกลับผิดพลาด (เช็คชื่อ): ' + e.message);
                                return false;
                            }

                            if (!resultChk.success && resultChk.code !== 'already_checked_in') {
                                Swal.showValidationMessage(resultChk.message || 'เกิดข้อผิดพลาดในการเช็คชื่อ');
                                return false;
                            }
                            if (resultChk.slip_data) {
                                lastSlipData = resultChk.slip_data;
                            }
                        } // end if (!alreadyCheckedIn)

                        // Submit Eval
                        const fdEval = new FormData();
                        fdEval.append('action', 'submitEvaluation');
                        fdEval.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
                        fdEval.append('activity_id', actId);
                        fdEval.append('student_id', student.student?.id || student.student?.student_id || student.student_id || '');
                        fdEval.append('suggestion', suggestion);
                        fdEval.append('answers', JSON.stringify(answers));

                        const resEval = await fetch('api/index.php', { method: 'POST', body: fdEval });
                        const rawText = await resEval.text();
                        let resultEval;
                        try {
                            resultEval = JSON.parse(rawText);
                        } catch (e) {
                            console.error('Invalid JSON response:', rawText);
                            Swal.showValidationMessage('เซิร์ฟเวอร์ตอบกลับผิดพลาด (ตรวจสอบ Console)');
                            return false;
                        }

                        if (!resultEval.success) {
                            Swal.showValidationMessage(resultEval.message || 'Evaluation submit failed');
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
                        updateActivityCardButtonToRegistered(actId, result.value);
                        showPushNotification('ลงทะเบียนและประเมินสำเร็จ', 'คุณได้เข้าร่วมกิจกรรม ' + escapeHtml(title) + ' เรียบร้อยแล้ว');
                        setTimeout(() => showDigitalSlipModal(result.value), 350);
                    } else {
                        updateActivityCardButtonToRegistered(actId);
                        showPushNotification('ลงทะเบียนและประเมินสำเร็จ', 'คุณได้เข้าร่วมกิจกรรม ' + escapeHtml(title) + ' เรียบร้อยแล้ว');
                        setTimeout(() => window.location.reload(), 2000);
                    }
                }
            });

        } catch (e) {
            Swal.fire('เกิดข้อผิดพลาด', 'เกิดข้อผิดพลาดในการโหลดแบบประเมิน', 'error');
        }
    }

    function renderActivities(result) {
        const grid = document.getElementById('activities-grid');
        if (!grid) return;

        if (result.success && result.data && result.data.length > 0) {
            let html = '';

            const nowMs = getServerSyncedNowMs();
            const openActivities = result.data.filter(act => {
                if (act.status !== 'open') return false;
                if (act.close_time && act.close_time !== '0000-00-00 00:00:00') {
                    const closeMs = parseBangkokDateTimeMs(act.close_time);
                    if (closeMs > 0 && nowMs > closeMs) {
                        return false; // ไม่ต้องแสดงในหน้าหลักหลังจากเลยเวลาปิดรับประเมินแล้ว
                    }
                } else if (act.date) {
                    const effectiveEndDate = (act.end_date && act.end_date !== '0000-00-00') ? act.end_date : act.date;
                    const actEndMs = parseBangkokDateTimeMs(effectiveEndDate + ' 23:59:59');
                    if (actEndMs > 0 && nowMs > actEndMs) {
                        return false;
                    }
                }
                return true;
            }).map(act => {
                let targetTimeMs;
                if (act.open_time && act.open_time !== '0000-00-00 00:00:00') {
                    targetTimeMs = parseBangkokDateTimeMs(act.open_time);
                } else if (act.date && act.date.includes('-')) {
                    const parsedStart = parseBangkokDateTimeMs(act.date.trim() + ' 00:00:00');
                    targetTimeMs = !isNaN(parsedStart) ? parsedStart : parseThaiDate(act.date).getTime();
                } else {
                    targetTimeMs = parseThaiDate(act.date).getTime();
                }
                act.targetTimeMs = targetTimeMs;

                let closeDateMs = 0;
                if (act.close_time && act.close_time !== '0000-00-00 00:00:00') {
                    const parsedClose = parseBangkokDateTimeMs(act.close_time);
                    closeDateMs = !isNaN(parsedClose) ? parsedClose : 0;
                } else if (act.date) {
                    const effectiveEndDate = (act.end_date && act.end_date !== '0000-00-00') ? act.end_date : act.date;
                    const parsedFallbackClose = parseBangkokDateTimeMs(String(effectiveEndDate).trim() + ' 23:59:59');
                    closeDateMs = !isNaN(parsedFallbackClose) ? parsedFallbackClose : 0;
                }
                act.closeTimeMs = closeDateMs;
                return act;
            });

            // ตรวจสอบสถานะว่ากิจกรรมเปิดระบบแล้วหรือไม่ (เปิดรับสมัคร / กำลังเปิดให้เข้าร่วม)
            function checkIsActivityOpen(act, now) {
                if (act.status !== 'open') return false;
                if (act.closeTimeMs > 0 && now > act.closeTimeMs) return false; // เลยเวลาปิดแล้ว

                // กรณีกำหนดเวลาเปิด (open_time) ชัดเจน
                if (act.open_time && act.open_time !== '0000-00-00 00:00:00') {
                    if (now < act.targetTimeMs) return false; // ยังไม่ถึงเวลาเปิด (รอเปิด)
                    return true; // เปิดระบบแล้ว!
                }

                // กรณีไม่ได้ระบุ open_time ตรวจสอบตามวันที่จัดกิจกรรม
                if (act.date) {
                    const startDayMs = parseBangkokDateTimeMs(act.date + ' 00:00:00');
                    const effectiveEndDate = (act.end_date && act.end_date !== '0000-00-00') ? act.end_date : act.date;
                    const endDayMs = parseBangkokDateTimeMs(effectiveEndDate + ' 23:59:59');
                    if (now >= startDayMs && now <= endDayMs) return true;
                    if (now < startDayMs) return false;
                }

                return act.reg_enabled == 1;
            }

            // จัดเรียงกิจกรรม: กิจกรรมที่เปิดระบบแล้ว ให้ทำการแสดงไว้ด้านบนสุดทุกครั้ง
            openActivities.sort((a, b) => {
                const aIsOpen = checkIsActivityOpen(a, nowMs);
                const bIsOpen = checkIsActivityOpen(b, nowMs);

                // Priority 1: กิจกรรมที่เปิดระบบแล้ว (กำลังเปิดรับสมัคร) แสดงไว้ด้านบนสุดเสมอ
                if (aIsOpen && !bIsOpen) return -1;
                if (!aIsOpen && bIsOpen) return 1;

                // Priority 2: หากเปิดระบบพร้อมกันทั้งคู่ เรียงกิจกรรมที่ใกล้จะปิดรับมากที่สุดขึ้นก่อน (Urgency)
                if (aIsOpen && bIsOpen) {
                    const aHasClose = a.closeTimeMs > 0;
                    const bHasClose = b.closeTimeMs > 0;
                    if (aHasClose && bHasClose && a.closeTimeMs !== b.closeTimeMs) {
                        return a.closeTimeMs - b.closeTimeMs;
                    }
                    if (aHasClose && !bHasClose) return -1;
                    if (!aHasClose && bHasClose) return 1;
                    return a.id - b.id;
                }

                // Priority 3: หากยังไม่เปิดระบบทั้งคู่ (Upcoming / รอเปิด) เรียงตามเวลาเปิดที่ใกล้จะถึงที่สุดขึ้นก่อน
                if (a.targetTimeMs !== b.targetTimeMs) {
                    return a.targetTimeMs - b.targetTimeMs;
                }

                const dateA = a.date || '';
                const dateB = b.date || '';
                if (dateA !== dateB) {
                    return dateA.localeCompare(dateB);
                }

                return a.id - b.id;
            });

            // Clean up AI jokes and emojis

            openActivities.forEach((act, index) => {
                const isOpenNow = checkIsActivityOpen(act, nowMs);
                const targetTimeMs = act.targetTimeMs;
                const startTimeMs = (act.created_at && !act.created_at.startsWith('0000-00-00')) ? parseBangkokDateTimeMs(act.created_at) : (targetTimeMs - 7 * 24 * 60 * 60 * 1000);

                const participantCount = act.participant_count || 0;

                let timeText = '';
                if (act.open_time && act.open_time !== '0000-00-00 00:00:00' && act.close_time && act.close_time !== '0000-00-00 00:00:00') {
                    const oTime = new Date(parseBangkokDateTimeMs(act.open_time)).toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Bangkok' });
                    const cTime = new Date(parseBangkokDateTimeMs(act.close_time)).toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Bangkok' });
                    timeText = oTime + ' - ' + cTime + ' น.';
                } else if (act.open_time && act.open_time !== '0000-00-00 00:00:00') {
                    const oTime = new Date(parseBangkokDateTimeMs(act.open_time)).toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', timeZone: 'Asia/Bangkok' });
                    timeText = oTime + ' น.';
                }
                const loc = escapeHtml(act.location || 'ไม่ได้กำหนดสถานที่');
                const formattedDate = formatThaiDate(act.date);
                const rawTitle = act.title || '';
                let superTitle = '';
                let mainTitle = rawTitle;

                const prefixes = [
                    'เปิดรับนักศึกษาเข้าร่วมกิจกรรม ',
                    'เปิดรับสมัครนักศึกษาเข้าร่วมกิจกรรม ',
                    'กิจกรรม ',
                    'โครงการ '
                ];

                for (let p of prefixes) {
                    if (rawTitle.startsWith(p)) {
                        superTitle = p.trim();
                        mainTitle = rawTitle.substring(p.length).trim();
                        break;
                    }
                }

                const safeTitle = escapeHtml(rawTitle); // Keep full title for onclick attributes
                const safeSuperTitle = escapeHtml(superTitle);
                const safeMainTitle = escapeHtml(mainTitle);
                const safeDate = escapeHtml(act.date || '');
                const safeLat = escapeHtml(act.lat ?? '');
                const safeLng = escapeHtml(act.lng ?? '');
                const safeRadius = escapeHtml(act.radius ?? 500);

                let roundText = index + 1;
                let dayText = act.date ? act.date.split('-')[2] : '-';
                let monthText = act.date ? act.date.split('-')[1] : '-';

                const thaiMonths = {
                    '01': 'ม.ค.', '02': 'ก.พ.', '03': 'มี.ค.', '04': 'เม.ย.', '05': 'พ.ค.', '06': 'มิ.ย.',
                    '07': 'ก.ค.', '08': 'ส.ค.', '09': 'ก.ย.', '10': 'ต.ค.', '11': 'พ.ย.', '12': 'ธ.ค.'
                };
                let formattedMonth = thaiMonths[monthText] || monthText;
                let yearText = act.date ? parseInt(act.date.split('-')[0]) + 543 : '-';

                // Format multi-day / 2-day activity calendar badge
                let calHeaderHtml = `${formattedMonth} ${yearText}`;
                let calBodyHtml = `<span class="text-2xl sm:text-3xl font-bold lp-text-title tabular-nums leading-none tracking-tight">${dayText}</span>`;

                const hasEndDate = act.end_date && act.end_date !== '0000-00-00' && act.end_date !== act.date;
                if (hasEndDate) {
                    const endParts = act.end_date.split('-');
                    if (endParts.length === 3) {
                        const endYear = parseInt(endParts[0]) + 543;
                        const endMonth = thaiMonths[endParts[1]] || endParts[1];
                        const endDay = endParts[2];
                        const startDay = dayText;

                        if (endParts[0] === act.date.split('-')[0] && endParts[1] === act.date.split('-')[1]) {
                            // Same month & year: e.g. "07 - 08" with header "พ.ย. 2569"
                            calHeaderHtml = `${formattedMonth} ${yearText}`;
                            calBodyHtml = `
                                <div class="flex items-center justify-center font-bold lp-text-title tabular-nums tracking-tight px-1 whitespace-nowrap">
                                    <span class="text-lg sm:text-2xl font-bold leading-none">${startDay}</span>
                                    <span class="text-xs sm:text-sm mx-0.5 lp-text-muted font-semibold leading-none">-</span>
                                    <span class="text-lg sm:text-2xl font-bold leading-none">${endDay}</span>
                                </div>
                            `;
                        } else if (endParts[0] === act.date.split('-')[0]) {
                            // Same year, cross month: e.g. "31 ต.ค." - "01 พ.ย." with header "2569"
                            calHeaderHtml = `${yearText}`;
                            calBodyHtml = `
                                <div class="flex flex-col items-center justify-center text-center font-semibold lp-text-title tabular-nums px-0.5 leading-tight">
                                    <span class="text-[11px] sm:text-xs font-bold whitespace-nowrap">${startDay} ${formattedMonth}</span>
                                    <span class="text-[9px] lp-text-muted leading-none my-0.5">ถึง</span>
                                    <span class="text-[11px] sm:text-xs font-bold whitespace-nowrap">${endDay} ${endMonth}</span>
                                </div>
                            `;
                        } else {
                            calHeaderHtml = `ข้ามปี`;
                            calBodyHtml = `
                                <div class="flex flex-col items-center justify-center text-center font-semibold lp-text-title tabular-nums px-0.5 leading-tight">
                                    <span class="text-[10px] sm:text-xs font-bold whitespace-nowrap">${startDay}/${monthText}</span>
                                    <span class="text-[9px] lp-text-muted leading-none my-0.5">ถึง</span>
                                    <span class="text-[10px] sm:text-xs font-bold whitespace-nowrap">${endDay}/${endParts[1]}</span>
                                </div>
                            `;
                        }
                    }
                }

                html += `
                <div class="lp-card rounded-2xl p-4 sm:p-5 transition-all duration-200 ${isOpenNow ? 'lp-card-open' : ''} flex flex-col sm:flex-row sm:items-center gap-4 sm:gap-5 relative overflow-hidden group w-full" data-act-id="${act.id}" data-is-open="${isOpenNow ? '1' : '0'}">
                    
                    <div class="flex flex-row gap-3.5 sm:gap-5 flex-1 min-w-0 w-full">
                    <!-- Left: Date Column -->
                    <div class="shrink-0 flex flex-col items-center justify-start gap-2 w-16 sm:w-20 md:w-24">
                        <div class="w-full flex flex-col items-center justify-start h-fit border border-slate-200 dark:border-slate-800 rounded-xl overflow-hidden bg-white dark:bg-slate-900">
                            <div class="${isOpenNow ? 'lp-date-header lp-date-header-open' : 'lp-date-header'} w-full py-1 sm:py-1.5 text-center">
                                <span class="text-[10px] sm:text-[11px] font-bold uppercase tracking-wider">${calHeaderHtml}</span>
                            </div>
                            <div class="py-2 sm:py-3 flex flex-col items-center justify-center w-full bg-white dark:bg-slate-900 min-h-[46px] sm:min-h-[56px]">
                                ${calBodyHtml}
                            </div>
                        </div>
                    </div>

                    <!-- Middle: Details -->
                    <div class="flex-1 min-w-0 flex flex-col justify-center gap-2 py-0.5">
                        <div class="flex flex-col">
                            ${isOpenNow ? `
                            <div class="lp-badge-open inline-flex items-center gap-1.5 w-fit px-2.5 py-0.5 rounded-full text-[11px] mb-1.5">
                                <span class="w-1.5 h-1.5 rounded-full bg-white"></span>
                                <span>เปิดระบบ • กำลังเช็กชื่อ</span>
                            </div>
                            ` : ''}
                            ${safeSuperTitle ? `<span class="text-[11px] sm:text-xs font-bold text-indigo-600 dark:text-indigo-400 mb-0.5 tracking-wider uppercase">${safeSuperTitle}</span>` : ''}
                            <h2 class="text-base sm:text-lg font-bold lp-text-title leading-snug group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors" title="${safeTitle}">${safeMainTitle}</h2>
                        </div>
                        
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <div class="lp-subcard inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium lp-text-body">
                                <i class="ph-bold ph-map-pin text-indigo-600 dark:text-indigo-400"></i>
                                <span class="truncate max-w-[140px] sm:max-w-[200px] md:max-w-[260px]" title="${loc}">${loc}</span>
                                ${safeLat && safeLng ? `<a href="https://www.google.com/maps/search/?api=1&query=${safeLat},${safeLng}" target="_blank" rel="noopener noreferrer" aria-label="เปิดพิกัดกิจกรรมบน Google Maps" title="เปิดพิกัดกิจกรรมบน Google Maps" class="ml-1 text-indigo-600 dark:text-indigo-400 hover:underline flex items-center gap-1"><i class="ph-bold ph-navigation-arrow"></i></a>` : ''}
                            </div>
                            
                            ${timeText ? `
                            <div class="lp-subcard inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium lp-text-body">
                                <i class="ph-bold ph-clock text-indigo-600 dark:text-indigo-400"></i>
                                <span class="tabular-nums">${timeText}</span>
                            </div>
                            ` : ''}

                            ${act.target_majors ? `
                            <div class="lp-badge-indigo inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs">
                                <i class="ph-bold ph-graduation-cap text-sm shrink-0"></i>
                                <span><strong>เฉพาะสาขา :</strong> ${escapeHtml(act.target_majors)}</span>
                            </div>
                            ` : `
                            <div class="lp-subcard inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg font-medium lp-text-muted">
                                <i class="ph-bold ph-users-three text-sm shrink-0"></i>
                                <span>ทุกสาขาวิชา</span>
                            </div>
                            `}
                            ${Number(act.allow_external) === 1 ? `
                            <div class="inline-flex items-center gap-1.5 bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 px-2.5 py-1 rounded-lg border border-emerald-200 dark:border-emerald-800/80 font-semibold">
                                <i class="ph-bold ph-globe-hemisphere-east text-sm shrink-0"></i>
                                <span>เปิดรับคนนอก (บุคคลภายนอก/ต่างคณะ)</span>
                            </div>
                            ` : ''}
                            ${act.remark ? `
                            <div class="inline-flex items-center gap-1.5 bg-amber-50 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300 px-2.5 py-1 rounded-lg border border-amber-200 dark:border-amber-800/70 font-medium">
                                <i class="ph-bold ph-info text-amber-600 dark:text-amber-400 text-sm shrink-0"></i>
                                <span><strong class="font-semibold">หมายเหตุ :</strong> ${escapeHtml(act.remark)}</span>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                    
                    </div>
                    <!-- Right: Action & Countdown -->
                    <div class="flex flex-col sm:items-end justify-center shrink-0 sm:w-48 md:w-52 lg:w-56 gap-2.5 w-full border-t sm:border-t-0 sm:border-l border-slate-200 dark:border-slate-800 pt-3.5 sm:pt-0 sm:pl-4 xl:pl-5 mt-1 sm:mt-0">
                        
                        <div class="act-stat-box ${isOpenNow ? 'act-stat-box--open' : 'act-stat-box--upcoming'} w-full px-3.5 py-2.5 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <span class="act-stat-dot w-2.5 h-2.5 rounded-full shrink-0"></span>
                                <span class="act-stat-label text-[11px] sm:text-xs font-semibold truncate">${Number(act.reg_enabled) === 1 ? 'ลงทะเบียนแล้ว' : (isOpenNow ? 'เช็กชื่อแล้ว' : 'ผู้เข้าร่วม')}</span>
                            </div>
                            <div class="flex items-baseline gap-1 shrink-0">
                                <span class="participant-count-num act-stat-num text-xl sm:text-2xl font-bold tabular-nums leading-none" data-target-count="${participantCount}">${participantCount}</span>
                                <span class="act-stat-unit text-xs font-semibold">คน</span>
                            </div>
                        </div>

                        <div class="countdown-timer w-full flex items-center justify-center" data-start="${startTimeMs}" data-target="${targetTimeMs}" data-close="${act.closeTimeMs || 0}" data-act-id="${act.id}" data-act-reg-enabled="${act.reg_enabled || 0}" data-act-allow-external="${Number(act.allow_external) === 1 ? 1 : 0}" data-act-title="${safeTitle}" data-act-date="${safeDate}" data-act-end-date="${act.end_date || ''}" data-act-lat="${safeLat}" data-act-lng="${safeLng}" data-act-radius="${safeRadius}" data-act-eval-enabled="${act.eval_enabled ?? 1}" data-act-target-majors="${escapeHtml(act.target_majors || '')}"></div>
                        
                        <div class="action-btn-container w-full" data-act-id="${act.id}">
                            ${renderActivityActionButton(act, isOpenNow, safeTitle, safeDate, safeLat, safeLng, safeRadius, act.eval_enabled ?? 1, act.end_date || '', escapeHtml(act.target_majors || ''))}
                        </div>
                    </div>
                </div>
                `;
            });

            if (html !== '') {
                grid.className = 'w-full';
                grid.innerHTML = `
                    <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-10 grid grid-cols-1 gap-4 sm:gap-6 w-full">
                        ${html}
                    </div>
                `;
                // Start countdown loop
                updateCountdowns();
                // Clear existing interval if any
                if (window.countdownInterval) clearInterval(window.countdownInterval);
                window.countdownInterval = setInterval(updateCountdowns, 1000);
                if (typeof triggerAllCountUps === 'function') triggerAllCountUps();
            } else {
                showEmptyState(grid);
            }

        } else {
            showEmptyState(grid);
        }
    }

    window.SSR_SNAPSHOT_TS = <?= time() ?>;
    window.SSR_ACTIVITIES = <?= json_encode($homeActivitiesList, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.SSR_ACTIVITY_QUESTIONS = <?= json_encode($homeActivityQuestionsMap, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.SSR_CURRENT_STUDENT = <?= json_encode($homeCurrentStudent, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    window.SSR_MY_REGISTERED_ACTS = <?= json_encode($myRegisteredActivityIds ?? []) ?>;

    let _hasInitialActivitiesRendered = false;
    let _lastRenderedActivitiesSig = null;

    function computeActivitiesSignature(list) {
        if (!Array.isArray(list)) return '';
        return list.map(a => [
            a.id,
            a.status,
            a.title,
            a.date,
            a.end_date || '',
            a.open_time || '',
            a.close_time || '',
            a.participant_count || 0,
            a.reg_enabled ?? 0,
            a.allow_external ?? 0,
            a.target_majors || '',
            a.max_participants ?? '',
            a.eval_enabled ?? 1,
            a.location || '',
            a.remark || '',
            a.lat ?? '',
            a.lng ?? '',
            a.radius ?? ''
        ].join(':')).join('|');
    }

    window.applyLiveActivitiesUpdate = function (newList, serverTs) {
        if (!Array.isArray(newList)) return;
        window.SSR_ACTIVITIES = newList;
        try {
            localStorage.setItem('digit_cached_activities', JSON.stringify(newList));
            if (serverTs && Number(serverTs) > 0) {
                localStorage.setItem('digit_cached_activities_ts', String(serverTs));
            }
        } catch (e) {}

        const newSig = computeActivitiesSignature(newList);
        if (_lastRenderedActivitiesSig === null || newSig !== _lastRenderedActivitiesSig) {
            _lastRenderedActivitiesSig = newSig;
            renderActivities({ success: true, data: newList });
            _hasInitialActivitiesRendered = true;
        }
    };

    // Render SSR activities or cached activities IMMEDIATELY (0ms synchronous execution before DOMContentLoaded)
    (function renderInitialActivitiesSync() {
        try {
            if (window.SSR_CURRENT_STUDENT && window.SSR_CURRENT_STUDENT.id) {
                localStorage.setItem('digit_student_' + window.SSR_CURRENT_STUDENT.id, JSON.stringify(window.SSR_CURRENT_STUDENT));
                if (window.SSR_CURRENT_STUDENT.program_type) {
                    localStorage.setItem('digit_prog_' + window.SSR_CURRENT_STUDENT.id, window.SSR_CURRENT_STUDENT.program_type);
                }
            }
        } catch (e) {}

        const grid = document.getElementById('activities-grid');
        if (!grid) return;

        let initialActs = Array.isArray(window.SSR_ACTIVITIES) ? window.SSR_ACTIVITIES : null;
        try {
            const cachedTs = parseInt(localStorage.getItem('digit_cached_activities_ts') || '0', 10);
            const ssrTs = parseInt(window.SSR_SNAPSHOT_TS || '0', 10);
            const rawCached = localStorage.getItem('digit_cached_activities');
            const cachedActs = rawCached !== null ? JSON.parse(rawCached) : null;

            // Only prefer localStorage over SSR when loaded from Service Worker offline/Private-DNS cache AND localStorage has a newer server_ts
            if (window.__LOADED_FROM_SW_CACHE && Array.isArray(cachedActs) && cachedTs >= ssrTs) {
                initialActs = cachedActs;
                window.SSR_ACTIVITIES = cachedActs;
                const cachedQ = JSON.parse(localStorage.getItem('digit_cached_questions_map') || 'null');
                if (cachedQ && typeof cachedQ === 'object') {
                    window.SSR_ACTIVITY_QUESTIONS = cachedQ;
                }
            } else if (Array.isArray(initialActs)) {
                localStorage.setItem('digit_cached_activities', JSON.stringify(initialActs));
                localStorage.setItem('digit_cached_activities_ts', String(ssrTs));
                if (window.SSR_ACTIVITY_QUESTIONS && typeof window.SSR_ACTIVITY_QUESTIONS === 'object') {
                    localStorage.setItem('digit_cached_questions_map', JSON.stringify(window.SSR_ACTIVITY_QUESTIONS));
                }
            } else if (Array.isArray(cachedActs)) {
                initialActs = cachedActs;
            }
        } catch (e) {}

        if (Array.isArray(initialActs)) {
            if (!window.__LOADED_FROM_SW_CACHE && Number(window.SSR_SNAPSHOT_TS) > 0) {
                updateServerClockOffset(window.SSR_SNAPSHOT_TS);
            }
            window.applyLiveActivitiesUpdate(initialActs, window.SSR_SNAPSHOT_TS);
        }
    })();

    let _isRefreshingActivitiesLive = false;
    window.refreshActivitiesLive = async function (opts) {
        if (_isRefreshingActivitiesLive) return false;
        _isRefreshingActivitiesLive = true;
        try {
            const fd = new FormData();
            fd.append('action', 'getActivities');
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            const res = await fetch('api/index.php', { method: 'POST', body: fd });
            const result = await res.json();

            if (result && result.success && Array.isArray(result.data)) {
                const prevOffset = window._serverClockOffsetMs || 0;
                updateServerClockOffset(result.server_ts || 0);
                window.applyLiveActivitiesUpdate(result.data, result.server_ts || 0);
                if (Math.abs((window._serverClockOffsetMs || 0) - prevOffset) >= 3000) {
                    updateCountdowns();
                }
                return true;
            }
        } catch (e) {
        } finally {
            _isRefreshingActivitiesLive = false;
        }
        return false;
    };

    document.addEventListener('DOMContentLoaded', async () => {
        const grid = document.getElementById('activities-grid');
        let hasRenderedActivities = _hasInitialActivitiesRendered;

        if (!hasRenderedActivities && Array.isArray(window.SSR_ACTIVITIES)) {
            window.applyLiveActivitiesUpdate(window.SSR_ACTIVITIES, window.SSR_SNAPSHOT_TS);
            hasRenderedActivities = true;
        }

        if (typeof triggerAllCountUps === 'function') triggerAllCountUps();
        const loadedLive = await window.refreshActivitiesLive();
        if (loadedLive) {
            hasRenderedActivities = true;
        } else if (!hasRenderedActivities && grid) {
            showEmptyState(grid);
        }

        // News items are already Server-Side Rendered (SSR) for instant SEO, link sharing, and zero layout shift.
        // Fallback: only fetch dynamically if for any reason SSR had no data.
        const newsContainer = document.getElementById('news-grid-container');
        if (newsContainer && (!window.homeNewsData || window.homeNewsData.length === 0)) {
            try {
                const newsRes = await window.apiCall('getNews');
                if (newsRes && newsRes.success && newsRes.data && newsRes.data.length > 0) {
                    window.homeNewsData = newsRes.data.slice(0, 4);
                    let gridHtml = '';
                    window.homeNewsData.forEach(n => {
                        const cColor = homeNewsColorMap[n.category] || 'blue';
                        const imgHtml = n.image ?
                            `<img src="${escapeHtml(n.image)}" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" alt="${escapeHtml(n.title)}" loading="lazy">` :
                            `<div class="w-full h-full bg-slate-900 dark:bg-[#111114] border-b border-slate-200 dark:border-slate-800 flex items-center justify-center"><i class="ph-duotone ph-newspaper text-6xl text-indigo-400/70 group-hover:scale-105 transition-transform duration-300"></i></div>`;

                        gridHtml += `
                        <article onclick="showNews(${n.id})" class="lp-card rounded-2xl overflow-hidden transition-all duration-200 group cursor-pointer fade-in shrink-0 snap-center sm:snap-start md:snap-none w-[85vw] sm:w-[320px] md:w-auto flex flex-col h-full">
                            <div class="h-48 overflow-hidden relative">
                                ${imgHtml}
                                <div class="lp-badge-indigo absolute top-3.5 left-3.5 px-2.5 py-1 rounded-md text-[11px] uppercase tracking-wider">${escapeHtml(n.category)}</div>
                            </div>
                            <div class="p-5 flex flex-col flex-1">
                                <h3 class="text-base sm:text-lg font-bold lp-text-title mb-2.5 group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors line-clamp-2 leading-snug">${escapeHtml(n.title)}</h3>
                                <p class="lp-text-muted text-xs sm:text-sm line-clamp-3 mb-4 leading-relaxed font-normal">${escapeHtml(n.content)}</p>
                                <div class="flex items-center justify-between text-xs font-medium lp-text-muted mt-auto pt-3 border-t border-slate-100 dark:border-slate-800">
                                    <span class="flex items-center tabular-nums"><i class="ph-fill ph-clock mr-1.5"></i> ${(n.created_at || '').split(' ')[0]}</span>
                                    <span class="text-indigo-600 dark:text-indigo-400 font-semibold flex items-center group-hover:translate-x-0.5 transition-transform">อ่านต่อ <i class="ph-bold ph-caret-right ml-1"></i></span>
                                </div>
                            </div>
                        </article>`;
                    });
                    if (gridHtml) newsContainer.innerHTML = gridHtml;
                }
            } catch (e) {
                // Ignore fallback error
            }
        }

    });


    function showDigitalSlipModal(data) {
        if (!data) return;

        if (data.activity_id) {
            saveActivitySlip(data.activity_id, data);
        }

        const rawTitle = data.activity_title || '';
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
            displayTitle = `<span class="block text-[11px] font-medium text-indigo-500 mb-0.5">${escapeHtml(superTitle)}</span><span class="block text-sm font-light text-slate-800 leading-snug">${escapeHtml(mainTitle)}</span>`;
        } else {
            displayTitle = `<span class="block text-sm font-light text-slate-800 leading-snug">${escapeHtml(mainTitle)}</span>`;
        }

        // Format the time properly
        const checkinTime = data.checkin_time || data.timestamp || '-';
        const isPreReg = !!data.is_pre_registration;
        const modalHeaderTitle = isPreReg ? 'บัตรคิวลงทะเบียนล่วงหน้า' : 'บัตรเข้าร่วมกิจกรรม';
        const modalStatusTitle = isPreReg ? 'ลงทะเบียนล่วงหน้าสำเร็จ' : 'ลงทะเบียนสำเร็จ';
        const modalStatusIcon = isPreReg ? 'ph-bold ph-ticket' : 'ph ph-check';
        const modalTopGradient = isPreReg ? 'from-purple-500 to-indigo-600' : 'from-blue-500 to-indigo-500';
        const modalIconBg = isPreReg ? 'bg-purple-100 text-purple-600' : 'bg-green-100 text-green-600';

        Swal.fire({
            title: `<div class="text-xl font-light text-slate-800">${modalHeaderTitle}</div>`,
            html: `
                <div class="bg-slate-50 rounded-2xl p-6 text-left border border-slate-200 shadow-inner relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-1 bg-gradient-to-r ${modalTopGradient}"></div>
                    <div class="mb-4 text-center">
                        <div class="inline-flex items-center justify-center w-12 h-12 ${modalIconBg} rounded-full mb-2">
                            <i class="${modalStatusIcon} text-3xl"></i>
                        </div>
                        <h3 class="text-lg font-medium text-slate-800">${modalStatusTitle}</h3>
                        <p class="text-[11px] font-light text-slate-400 mt-1">Ref: ${escapeHtml(data.ref_no || '-')}</p>
                        ${isPreReg ? '<div class="mt-2 inline-flex items-center gap-1.5 px-3 py-1 bg-purple-50 border border-purple-200 text-purple-700 text-xs font-semibold rounded-full"><i class="ph-bold ph-check"></i> บันทึกสิทธิ์จองแล้ว ไม่ต้องกดซ้ำ</div>' : ''}
                    </div>
                    
                    <div class="space-y-4 mt-5 border-t border-dashed border-slate-300 pt-5">
                        <div>
                            <span class="block text-[10px] font-light text-slate-400 mb-0.5">กิจกรรม</span>
                            ${displayTitle}
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">${data.is_external ? 'รหัสผู้เข้าร่วม' : 'รหัสนักศึกษา'}</span>
                                <span class="block text-[13px] font-normal text-slate-700 font-mono">${escapeHtml(data.student_id)}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">ชื่อ-สกุล</span>
                                <span class="block text-[13px] font-normal text-slate-700 leading-tight">${escapeHtml(data.student_name)}</span>
                            </div>
                        </div>
                        
                        <div class="grid grid-cols-2 gap-4">
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">${data.is_external ? 'สังกัด / สาขา' : 'สาขา'}</span>
                                <span class="block text-[13px] font-normal text-slate-700 leading-tight">${escapeHtml(data.is_external && data.student_faculty ? (data.student_major && data.student_major !== 'บุคคลภายนอก' && data.student_major !== data.student_faculty ? `${data.student_faculty} (${data.student_major})` : data.student_faculty) : (data.student_major || data.student_faculty || '-'))}</span>
                            </div>
                            <div>
                                <span class="block text-[10px] font-light text-slate-400 mb-0.5">${isPreReg ? 'เวลาจองสิทธิ์' : 'วันที่ลงทะเบียน'}</span>
                                <span class="block text-[13px] font-normal text-slate-700">${checkinTime}</span>
                            </div>
                        </div>
                        ${isPreReg ? `
                        <div class="mt-3 p-3 bg-purple-50/70 border border-purple-100 rounded-xl text-center">
                            <p class="text-xs text-purple-800 font-medium leading-relaxed">
                                💡 ในวันจัดกิจกรรม ท่านสามารถเปิดบัตรคิวนี้แสดงต่อเจ้าหน้าที่เพื่อเข้าร่วมกิจกรรมได้ทันที
                            </p>
                        </div>
                        ` : ''}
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
</script>
<script>
<?php @readfile(__DIR__ . '/../assets/js/avatarGenerator.js'); ?>
</script>
<?php include 'includes/footer.php'; ?>

<style>
    #news-grid-container::-webkit-scrollbar {
        display: none;
    }
</style>
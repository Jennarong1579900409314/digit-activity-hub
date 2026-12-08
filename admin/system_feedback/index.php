<?php
/**
 * ============================================================================
 * DIGIT Admin: System Feedback & User Satisfaction Review
 * (ผลการประเมินความพึงพอใจการใช้งานระบบ DIGIT)
 * Faculty of Digital Technology, Chiang Rai Rajabhat University
 * ============================================================================
 */
require_once __DIR__ . '/../../config/security.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../config/app.php';

// Authentication Guard
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

// Granular RBAC Permission Synchronization & Verification
$currentUser = $_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? '';
$currentUserId = (int)($_SESSION['admin_id'] ?? 0);
if (isset($pdo) && ($currentUserId > 0 || $currentUser !== '')) {
    try {
        if ($currentUserId > 0) {
            $uStmt = $pdo->prepare("SELECT id, username, role, permissions FROM users WHERE id = ? LIMIT 1");
            $uStmt->execute([$currentUserId]);
        } else {
            $uStmt = $pdo->prepare("SELECT id, username, role, permissions FROM users WHERE username = ? LIMIT 1");
            $uStmt->execute([$currentUser]);
        }
        $uRow = $uStmt->fetch(PDO::FETCH_ASSOC);
        if ($uRow) {
            $_SESSION['admin_user'] = $uRow['username'];
            $_SESSION['admin_username'] = $uRow['username'];
            $_SESSION['admin_role'] = !empty($uRow['role']) ? $uRow['role'] : ($uRow['username'] === 'D.crru' ? 'superadmin' : 'admin');
            if (!empty($uRow['permissions'])) {
                $dec = json_decode($uRow['permissions'], true);
                if (is_array($dec)) {
                    $_SESSION['admin_permissions'] = $dec;
                }
            }
        }
    } catch (\Throwable $t) {
        // Fallback silently if user query fails
    }
}

$perms = $_SESSION['admin_permissions'] ?? [];
$isSuperAdmin = (isset($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin') || (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
$hasAccess = $isSuperAdmin || empty($perms) || in_array('all', $perms) || in_array('dashboard', $perms) || in_array('evaluations', $perms) || in_array('reports', $perms) || in_array('settings', $perms);

if (!$hasAccess) {
    $_SESSION['flash_error'] = "คุณไม่มีสิทธิ์เข้าถึงหน้ารายงานผลประเมินความพึงพอใจระบบ";
    header("Location: ../dashboard.php");
    exit;
}

// Default Stats Structure
$stats = [
    'total' => 0,
    'average' => 0.0,
    '5_stars' => 0,
    '4_stars' => 0,
    '3_stars' => 0,
    '2_stars' => 0,
    '1_star' => 0,
    'students_count' => 0,
    'guests_count' => 0,
    'with_comments' => 0,
];

// Self-Healing Table Structure & Data Aggregation
try {
    $pdo->exec("CREATE TABLE IF NOT EXISTS system_feedback (
        id INT AUTO_INCREMENT PRIMARY KEY,
        rating INT NOT NULL,
        comment TEXT DEFAULT NULL,
        student_id VARCHAR(20) DEFAULT NULL,
        ip_address VARCHAR(45) DEFAULT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_rating (rating),
        INDEX idx_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;");

    $stmt = $pdo->query("SELECT 
        COUNT(*) as total, 
        AVG(rating) as average,
        SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as '5_stars',
        SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as '4_stars',
        SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as '3_stars',
        SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as '2_stars',
        SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as '1_star',
        SUM(CASE WHEN student_id IS NOT NULL AND TRIM(student_id) != '' THEN 1 ELSE 0 END) as students_count,
        SUM(CASE WHEN student_id IS NULL OR TRIM(student_id) = '' THEN 1 ELSE 0 END) as guests_count,
        SUM(CASE WHEN comment IS NOT NULL AND TRIM(comment) != '' THEN 1 ELSE 0 END) as with_comments
        FROM system_feedback");
    
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($row && (int)$row['total'] > 0) {
        $stats = [
            'total' => (int)$row['total'],
            'average' => round((float)$row['average'], 1),
            '5_stars' => (int)($row['5_stars'] ?? 0),
            '4_stars' => (int)($row['4_stars'] ?? 0),
            '3_stars' => (int)($row['3_stars'] ?? 0),
            '2_stars' => (int)($row['2_stars'] ?? 0),
            '1_star' => (int)($row['1_star'] ?? 0),
            'students_count' => (int)($row['students_count'] ?? 0),
            'guests_count' => (int)($row['guests_count'] ?? 0),
            'with_comments' => (int)($row['with_comments'] ?? 0),
        ];
    }
} catch (\Throwable $e) {
    // Graceful fallback on DB query failure
}

// Fetch Feedback List
$feedbacks = [];
try {
    $feedbacks = $pdo->query("SELECT id, rating, comment, student_id, ip_address, created_at FROM system_feedback ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);
} catch (\Throwable $e) {
    $feedbacks = [];
}

$page_title = 'ผลประเมินความพึงพอใจระบบ | DIGIT Admin';
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0">
    <title><?= htmlspecialchars($page_title) ?></title>

    <!-- Base Stylesheet with Cache Busting -->
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= time() ?>">

    <!-- Modern Tailwind CSS Engine for 100% Cross-Device Parity -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif']
                    },
                    screens: {
                        'xs': '480px',
                        'sm': '640px',
                        'md': '768px',
                        'lg': '1024px',
                        'xl': '1280px',
                        '2xl': '1536px'
                    }
                }
            }
        }
    </script>

    <!-- Google Web Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Phosphor Icons & SweetAlert2 -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>

    <!-- CSRF Token Meta -->
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">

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
    <!-- Sidebar Component -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">

        <!-- Mobile Header (Sticky) -->
        <header class="md:hidden bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-xs">
            <div class="flex items-center gap-3">
                <button type="button"
                    onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')"
                    class="w-10 h-10 flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all"
                    aria-label="เปิดเมนูหลัก">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg flex items-center justify-center text-white shadow-xs shrink-0"
                         style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%) !important; color: #ffffff !important;">
                        <i class="ph-bold ph-star text-base text-white"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">ผลประเมินระบบ</span>
                </div>
            </div>
            <a href="../logout.php" class="w-9 h-9 flex items-center justify-center bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-xl transition-all" title="ออกจากระบบ">
                <i class="ph-bold ph-sign-out text-lg"></i>
            </a>
        </header>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-6 lg:p-8 xl:p-10 custom-scrollbar">
            <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto space-y-6">

                <!-- Page Header & Action Buttons -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-1">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl flex items-center justify-center text-xl sm:text-2xl shadow-md shadow-orange-500/25 shrink-0"
                             style="background: linear-gradient(135deg, #f59e0b 0%, #ea580c 100%) !important; color: #ffffff !important;">
                            <i class="ph-bold ph-star text-white"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">ผลประเมินความพึงพอใจระบบ</h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[11px] border border-amber-200 hidden sm:inline-block">System Feedback</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">คะแนนโหวตและข้อเสนอแนะจากผู้ใช้งานระบบ (นักศึกษาและบุคคลทั่วไป)</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 self-start sm:self-center shrink-0 flex-wrap">
                        <button type="button" onclick="exportFeedbackToCSV()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-medium rounded-xl shadow-xs hover:border-slate-300 transition-all flex items-center gap-1.5" title="ส่งออกข้อมูลเป็น CSV (Excel)">
                            <i class="ph-bold ph-download-simple text-emerald-600"></i>
                            <span>ส่งออก CSV</span>
                        </button>
                        <button type="button" onclick="refreshPageData()" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-medium rounded-xl shadow-xs hover:border-slate-300 transition-all flex items-center gap-1.5" title="รีเฟรชข้อมูลล่าสุด">
                            <i class="ph-bold ph-arrows-clockwise text-amber-600" id="refreshIcon"></i>
                            <span>รีเฟรชข้อมูล</span>
                        </button>
                    </div>
                </div>

                <!-- KPI Metrics & Star Distribution Grid -->
                <div class="flex flex-col lg:flex-row gap-4 items-stretch">
                    
                    <!-- Left: 3 Core Metric Cards (1 col on Mobile, 3 cols on Tablet & Desktop) -->
                    <div class="flex-1 grid grid-cols-1 sm:grid-cols-3 gap-3 sm:gap-4">
                        
                        <!-- 1. Average Rating Card -->
                        <div onclick="filterByRating('all')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-300 transition-all cursor-pointer group flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">คะแนนเฉลี่ย</span>
                                    <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                        <i class="ph-bold ph-star"></i>
                                    </div>
                                </div>
                                <div class="flex items-baseline gap-2">
                                    <span class="text-3xl sm:text-4xl font-extrabold text-amber-500 font-outfit" id="stat-average"><?= number_format($stats['average'], 1) ?></span>
                                    <span class="text-xs text-slate-400 font-medium">/ 5.0</span>
                                </div>
                                <div class="flex items-center gap-1 text-amber-400 text-base mt-2" id="stat-stars-icon">
                                    <?php 
                                    $avgRounded = round($stats['average']);
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo ($stats['total'] > 0 && $i <= $avgRounded) ? '<i class="ph-fill ph-star"></i>' : '<i class="ph ph-star text-slate-300"></i>';
                                    }
                                    ?>
                                </div>
                            </div>
                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                <span class="text-slate-400">ระดับความพึงพอใจ:</span>
                                <span class="font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200" id="stat-rating-badge">
                                    <?php
                                    if ($stats['total'] === 0) echo 'ยังไม่มีข้อมูล';
                                    elseif ($stats['average'] >= 4.5) echo 'ยอดเยี่ยม';
                                    elseif ($stats['average'] >= 3.5) echo 'ดีมาก';
                                    elseif ($stats['average'] >= 2.5) echo 'ปานกลาง';
                                    else echo 'ควรปรับปรุง';
                                    ?>
                                </span>
                            </div>
                        </div>

                        <!-- 2. Total Evaluators Card -->
                        <div onclick="filterByRating('all')" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all cursor-pointer group flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ผู้ประเมินทั้งหมด</span>
                                    <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                        <i class="ph-bold ph-users"></i>
                                    </div>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-3xl sm:text-4xl font-extrabold text-blue-600 font-outfit" id="stat-total"><?= number_format($stats['total']) ?></span>
                                    <span class="text-xs text-slate-400">คน</span>
                                </div>
                            </div>
                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px] text-slate-500">
                                <span class="flex items-center gap-1">
                                    <i class="ph-bold ph-student text-blue-500"></i>
                                    <span>นักศึกษา: <strong class="text-slate-700" id="stat-students"><?= $stats['students_count'] ?></strong></span>
                                </span>
                                <span class="flex items-center gap-1">
                                    <i class="ph-bold ph-user text-slate-400"></i>
                                    <span>ทั่วไป: <strong class="text-slate-700" id="stat-guests"><?= $stats['guests_count'] ?></strong></span>
                                </span>
                            </div>
                        </div>

                        <!-- 3. Written Comments Card -->
                        <div onclick="filterWithCommentOnly()" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all cursor-pointer group flex flex-col justify-between">
                            <div>
                                <div class="flex items-center justify-between gap-2 mb-2">
                                    <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">มีข้อเสนอแนะ</span>
                                    <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                        <i class="ph-bold ph-chat-centered-text"></i>
                                    </div>
                                </div>
                                <div class="flex items-baseline gap-1.5">
                                    <span class="text-3xl sm:text-4xl font-extrabold text-emerald-600 font-outfit" id="stat-comments"><?= number_format($stats['with_comments']) ?></span>
                                    <span class="text-xs text-slate-400">รายการ</span>
                                </div>
                            </div>
                            <div class="mt-3 pt-2.5 border-t border-slate-100 flex items-center justify-between text-[11px]">
                                <span class="text-slate-400">สัดส่วนที่มีข้อความ:</span>
                                <span class="font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200" id="stat-comment-pct">
                                    <?= $stats['total'] > 0 ? round(($stats['with_comments'] / $stats['total']) * 100) : 0 ?>%
                                </span>
                            </div>
                        </div>

                    </div>

                    <!-- Right: Rating Distribution Progress Bars (Full width on Mobile, Fixed w-80 on Desktop) -->
                    <div class="w-full lg:w-80 2xl:w-96 shrink-0 bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs flex flex-col justify-center">
                        <div class="flex items-center justify-between mb-2.5 pb-2 border-b border-slate-100">
                            <span class="text-xs font-bold text-slate-700 uppercase tracking-wider flex items-center gap-1.5">
                                <i class="ph-bold ph-chart-bar text-amber-500"></i>
                                <span>การแจกแจงระดับดาว</span>
                            </span>
                            <span class="text-[11px] text-slate-400 font-medium">คลิกแถวเพื่อกรอง</span>
                        </div>
                        <div class="space-y-1.5" id="star-distribution-bars">
                            <?php 
                            for ($i = 5; $i >= 1; $i--):
                                $key = "{$i}_star" . ($i == 1 ? '' : 's');
                                $count = $stats[$key] ?? 0;
                                $pct = $stats['total'] > 0 ? round(($count / $stats['total']) * 100) : 0;
                            ?>
                            <div onclick="filterByRating(<?= $i ?>)" class="group flex items-center gap-2.5 py-1 px-1.5 -mx-1.5 rounded-lg hover:bg-amber-50/60 transition-colors cursor-pointer" title="กรองเฉพาะ <?= $i ?> ดาว">
                                <span class="text-xs font-semibold text-slate-600 w-11 flex items-center justify-end gap-1 shrink-0">
                                    <span><?= $i ?></span>
                                    <i class="ph-fill ph-star text-amber-400 text-xs"></i>
                                </span>
                                <div class="flex-1 bg-slate-100 h-2.5 rounded-full overflow-hidden">
                                    <div class="h-full rounded-full transition-all duration-500" style="width: <?= $pct ?>%; background: linear-gradient(90deg, #f59e0b 0%, #ea580c 100%) !important;"></div>
                                </div>
                                <span class="text-xs font-mono font-medium text-slate-400 w-14 text-right group-hover:text-amber-700 transition-colors">
                                    <?= $count ?> <span class="text-[10px] text-slate-300">(<?= $pct ?>%)</span>
                                </span>
                            </div>
                            <?php endfor; ?>
                        </div>
                    </div>

                </div>

                <!-- Filter & Search Toolbar Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 shadow-xs">
                    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                        <!-- Search Box -->
                        <div class="relative flex-1">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" id="searchInput" oninput="applyFilters()"
                                   placeholder="ค้นหาตามรหัสนักศึกษา, ข้อความเสนอแนะ, หรือ IP Address..."
                                   class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100 transition-all">
                            <button type="button" onclick="clearSearch()" id="clearSearchBtn" class="hidden absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" title="ล้างคำค้นหา">
                                <i class="ph-bold ph-x text-sm"></i>
                            </button>
                        </div>

                        <!-- Rating & User Filter Tabs -->
                        <div class="flex items-center gap-1.5 bg-slate-100/80 p-1 rounded-xl shrink-0 overflow-x-auto text-xs custom-scrollbar">
                            <button type="button" onclick="filterByRating('all')" id="tab-rating-all"
                                    class="rating-tab px-3 py-1.5 rounded-lg font-semibold transition-all bg-white text-amber-700 shadow-xs flex items-center gap-1">
                                <span>ทั้งหมด</span> (<span id="count-tab-all"><?= count($feedbacks) ?></span>)
                            </button>
                            <button type="button" onclick="filterByRating(5)" id="tab-rating-5"
                                    class="rating-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1">
                                <span>5</span> <i class="ph-fill ph-star text-amber-400"></i>
                            </button>
                            <button type="button" onclick="filterByRating(4)" id="tab-rating-4"
                                    class="rating-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1">
                                <span>4</span> <i class="ph-fill ph-star text-amber-400"></i>
                            </button>
                            <button type="button" onclick="filterByRating(3)" id="tab-rating-3"
                                    class="rating-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1">
                                <span>3</span> <i class="ph-fill ph-star text-amber-400"></i>
                            </button>
                            <button type="button" onclick="filterByRating('low')" id="tab-rating-low"
                                    class="rating-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1" title="1 - 2 ดาว">
                                <span>1-2</span> <i class="ph-fill ph-star text-amber-400"></i>
                            </button>
                            <button type="button" onclick="filterByRating('comment')" id="tab-rating-comment"
                                    class="rating-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1">
                                <i class="ph-bold ph-chat-text text-emerald-600"></i>
                                <span>มีข้อความ</span>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Content Area: Dual-View (Table for Desktop / Cards for Mobile & Tablet) -->

                <!-- 1. Desktop & Notebook Table View (md:block) -->
                <div id="desktop-table-container" class="hidden md:block bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-5 w-44">วันที่ / เวลา</th>
                                    <th class="py-3.5 px-5 w-48">ผู้ประเมิน & IP</th>
                                    <th class="py-3.5 px-5 w-40">คะแนนดาว</th>
                                    <th class="py-3.5 px-5">ข้อเสนอแนะ</th>
                                    <th class="py-3.5 px-5 w-28 text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="feedback-tbody" class="text-sm divide-y divide-slate-100">
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-slate-400">
                                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-amber-500"></i>
                                        <p class="text-xs text-slate-500 mt-2">กำลังโหลดข้อมูลผลประเมิน...</p>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- 2. Mobile & Tablet Card View (md:hidden) -->
                <div id="feedback-mobile-cards" class="md:hidden space-y-3">
                    <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-amber-500"></i>
                        <p class="text-xs text-slate-500 mt-2">กำลังโหลดข้อมูลผลประเมิน...</p>
                    </div>
                </div>

                <!-- Empty State Block -->
                <div id="empty-state" class="hidden bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center">
                    <div class="w-16 h-16 mx-auto rounded-3xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                        <i class="ph-bold ph-chat-teardrop-slash"></i>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบข้อมูลการประเมิน</h3>
                    <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1" id="empty-desc">
                        ยังไม่มีข้อมูลการประเมินระบบ หรือไม่พบผลลัพธ์ที่ตรงกับเงื่อนไขการค้นหา
                    </p>
                </div>

            </div>
        </main>
    </div>

    <!-- Feedback Detail Modal -->
    <div id="detailModal" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-sm z-[100] flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl p-5 sm:p-7 max-w-lg w-full relative shadow-2xl border border-slate-100 max-h-[92vh] flex flex-col overflow-hidden">
            <!-- Modal Header -->
            <div class="flex items-start justify-between gap-3 pb-3 border-b border-slate-100">
                <div class="min-w-0 pr-2">
                    <div class="flex items-center gap-2 mb-1">
                        <div id="modal-stars" class="flex text-amber-400 text-lg"></div>
                        <span id="modal-rating-score" class="text-xs font-bold font-outfit text-amber-600 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200">5.0</span>
                    </div>
                    <h3 class="text-base sm:text-lg font-bold text-slate-900 leading-snug">รายละเอียดผลประเมิน</h3>
                </div>
                <button type="button" onclick="closeDetailModal()"
                        class="w-9 h-9 bg-slate-100 hover:bg-slate-200 rounded-xl text-slate-600 flex items-center justify-center transition-colors shrink-0"
                        title="ปิดหน้าต่าง">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div class="flex-1 overflow-y-auto py-4 space-y-4 custom-scrollbar">
                <!-- User Info Card -->
                <div class="bg-slate-50 rounded-2xl p-3.5 border border-slate-200/80 flex items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5 min-w-0">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-700 flex items-center justify-center font-bold text-xs shrink-0">
                            <i class="ph-bold ph-user"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">ผู้ประเมิน</p>
                            <p class="text-xs sm:text-sm font-bold text-slate-900 font-mono truncate" id="modal-user">นักศึกษา / บุคคลทั่วไป</p>
                        </div>
                    </div>
                    <div class="text-right shrink-0">
                        <p class="text-[10px] uppercase font-bold text-slate-400 tracking-wider">IP Address</p>
                        <p class="text-xs font-mono text-slate-600" id="modal-ip">127.0.0.1</p>
                    </div>
                </div>

                <!-- Date Info -->
                <div class="text-xs text-slate-400 flex items-center gap-1.5 px-1">
                    <i class="ph-bold ph-clock"></i>
                    <span>วันที่ทำรายการ: <strong class="text-slate-700 font-medium" id="modal-date">-</strong></span>
                </div>

                <!-- Comment Content -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">ข้อเสนอแนะ:</label>
                    <div class="p-4 bg-slate-50/70 border border-slate-200 rounded-2xl text-slate-800 text-xs sm:text-sm leading-relaxed whitespace-pre-wrap min-h-[120px] max-h-[260px] overflow-y-auto custom-scrollbar select-text"
                         id="modal-comment">
                        -
                    </div>
                </div>
            </div>

            <!-- Modal Footer Actions -->
            <div class="pt-3 border-t border-slate-100 flex flex-col-reverse sm:flex-row items-stretch sm:items-center justify-end gap-2.5">
                <button type="button" onclick="closeDetailModal()"
                        class="w-full sm:w-auto px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 font-semibold text-xs sm:text-sm rounded-xl transition-colors">
                    ปิดหน้าต่าง
                </button>
                <button type="button" id="btn-modal-delete"
                        class="w-full sm:w-auto px-4 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 font-semibold text-xs sm:text-sm rounded-xl transition-colors flex items-center justify-center gap-1.5">
                    <i class="ph-bold ph-trash"></i>
                    <span>ลบผลประเมิน</span>
                </button>
            </div>
        </div>
    </div>

    <!-- JavaScript Interactive Logic -->
    <script>
        const API_URL = '../../api/index.php';
        // Injected PHP Data
        let allFeedbacks = <?= json_encode($feedbacks, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?> || [];
        let currentRatingFilter = 'all';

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

        // Render Star Icons Helper
        function renderStars(rating, sizeClass = 'text-base') {
            const r = parseInt(rating, 10) || 0;
            let html = `<div class="flex items-center gap-0.5 text-amber-400 ${sizeClass}">`;
            for (let i = 1; i <= 5; i++) {
                if (i <= r) {
                    html += `<i class="ph-fill ph-star"></i>`;
                } else {
                    html += `<i class="ph ph-star text-slate-200"></i>`;
                }
            }
            html += `</div>`;
            return html;
        }

        // Refresh Data
        function refreshPageData() {
            const refreshIcon = document.getElementById('refreshIcon');
            if (refreshIcon) refreshIcon.classList.add('animate-spin');
            setTimeout(() => {
                location.reload();
            }, 300);
        }

        // Export Feedbacks to CSV (Excel Compatible with UTF-8 BOM)
        function exportFeedbackToCSV() {
            if (!allFeedbacks || allFeedbacks.length === 0) {
                Swal.fire({
                    icon: 'info',
                    title: 'ไม่มีข้อมูล',
                    text: 'ยังไม่มีข้อมูลผลประเมินในระบบที่จะส่งออก',
                    confirmButtonColor: '#f59e0b'
                });
                return;
            }

            let csvContent = '\uFEFF'; // UTF-8 BOM for Thai characters in Excel
            csvContent += 'ID,วันที่ประเมิน,เวลา,รหัสนักศึกษา/ประเภท,คะแนนดาว,ข้อเสนอแนะ,IP Address\r\n';

            allFeedbacks.forEach(fb => {
                const dateObj = new Date(fb.created_at);
                const dStr = dateObj.toLocaleDateString('th-TH');
                const tStr = dateObj.toLocaleTimeString('th-TH');
                const userType = (fb.student_id && fb.student_id.trim()) ? fb.student_id.trim() : 'บุคคลทั่วไป';
                const cleanComment = (fb.comment || '').replace(/"/g, '""').replace(/(\r\n|\n|\r)/gm, ' ');
                const ip = fb.ip_address || '-';

                csvContent += `"${fb.id}","${dStr}","${tStr}","${userType}","${fb.rating}","${cleanComment}","${ip}"\r\n`;
            });

            const blob = new Blob([csvContent], { type: 'text/csv;charset=utf-8;' });
            const link = document.createElement('a');
            const now = new Date();
            const filename = `system_feedback_${now.getFullYear()}${(now.getMonth()+1).toString().padStart(2, '0')}${now.getDate().toString().padStart(2, '0')}.csv`;
            
            link.href = URL.createObjectURL(blob);
            link.setAttribute('download', filename);
            document.body.appendChild(link);
            link.click();
            document.body.removeChild(link);
        }

        // Update Statistics Counters
        function updateStats() {
            const total = allFeedbacks.length;
            let sumRating = 0;
            let starCounts = { 5: 0, 4: 0, 3: 0, 2: 0, 1: 0 };
            let studentsCount = 0;
            let withComments = 0;

            allFeedbacks.forEach(f => {
                const r = parseInt(f.rating, 10) || 0;
                sumRating += r;
                if (starCounts[r] !== undefined) starCounts[r]++;
                if (f.student_id && f.student_id.trim() !== '') studentsCount++;
                if (f.comment && f.comment.trim() !== '') withComments++;
            });

            const avg = total > 0 ? (sumRating / total).toFixed(1) : '0.0';
            const avgNum = parseFloat(avg);
            const guestsCount = total - studentsCount;
            const commentPct = total > 0 ? Math.round((withComments / total) * 100) : 0;

            // Update DOM Elements
            const statAvgEl = document.getElementById('stat-average');
            if (statAvgEl) statAvgEl.textContent = avg;

            const statTotalEl = document.getElementById('stat-total');
            if (statTotalEl) statTotalEl.textContent = total.toLocaleString();

            const statStudentsEl = document.getElementById('stat-students');
            if (statStudentsEl) statStudentsEl.textContent = studentsCount.toLocaleString();

            const statGuestsEl = document.getElementById('stat-guests');
            if (statGuestsEl) statGuestsEl.textContent = guestsCount.toLocaleString();

            const statCommentsEl = document.getElementById('stat-comments');
            if (statCommentsEl) statCommentsEl.textContent = withComments.toLocaleString();

            const statCommentPctEl = document.getElementById('stat-comment-pct');
            if (statCommentPctEl) statCommentPctEl.textContent = commentPct + '%';

            // Star Icons in Average Card
            const starIconContainer = document.getElementById('stat-stars-icon');
            if (starIconContainer) {
                const avgRound = Math.round(avgNum);
                let starH = '';
                for (let i = 1; i <= 5; i++) {
                    if (total > 0 && i <= avgRound) {
                        starH += '<i class="ph-fill ph-star"></i>';
                    } else {
                        starH += '<i class="ph ph-star text-slate-300"></i>';
                    }
                }
                starIconContainer.innerHTML = starH;
            }

            // Qualitative Badge
            const badgeEl = document.getElementById('stat-rating-badge');
            if (badgeEl) {
                if (total === 0) {
                    badgeEl.textContent = 'ยังไม่มีข้อมูล';
                    badgeEl.className = 'font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-full border border-slate-200';
                } else if (avgNum >= 4.5) {
                    badgeEl.textContent = 'ยอดเยี่ยม';
                    badgeEl.className = 'font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded-full border border-emerald-200';
                } else if (avgNum >= 3.5) {
                    badgeEl.textContent = 'ดีมาก';
                    badgeEl.className = 'font-bold text-amber-700 bg-amber-50 px-2 py-0.5 rounded-full border border-amber-200';
                } else if (avgNum >= 2.5) {
                    badgeEl.textContent = 'ปานกลาง';
                    badgeEl.className = 'font-bold text-blue-700 bg-blue-50 px-2 py-0.5 rounded-full border border-blue-200';
                } else {
                    badgeEl.textContent = 'ควรปรับปรุง';
                    badgeEl.className = 'font-bold text-rose-700 bg-rose-50 px-2 py-0.5 rounded-full border border-rose-200';
                }
            }

            // Star Distribution Progress Bars
            const barsContainer = document.getElementById('star-distribution-bars');
            if (barsContainer) {
                let barsHtml = '';
                for (let i = 5; i >= 1; i--) {
                    const cnt = starCounts[i] || 0;
                    const pct = total > 0 ? Math.round((cnt / total) * 100) : 0;
                    barsHtml += `
                    <div onclick="filterByRating(${i})" class="group flex items-center gap-2.5 py-1 px-1.5 -mx-1.5 rounded-lg hover:bg-amber-50/60 transition-colors cursor-pointer" title="กรองเฉพาะ ${i} ดาว">
                        <span class="text-xs font-semibold text-slate-600 w-11 flex items-center justify-end gap-1 shrink-0">
                            <span>${i}</span>
                            <i class="ph-fill ph-star text-amber-400 text-xs"></i>
                        </span>
                        <div class="flex-1 bg-slate-100 h-2.5 rounded-full overflow-hidden">
                            <div class="h-full rounded-full transition-all duration-500" style="width: ${pct}%; background: linear-gradient(90deg, #f59e0b 0%, #ea580c 100%) !important;"></div>
                        </div>
                        <span class="text-xs font-mono font-medium text-slate-400 w-14 text-right group-hover:text-amber-700 transition-colors">
                            ${cnt} <span class="text-[10px] text-slate-300">(${pct}%)</span>
                        </span>
                    </div>`;
                }
                barsContainer.innerHTML = barsHtml;
            }

            // Tab count
            const countTabAll = document.getElementById('count-tab-all');
            if (countTabAll) countTabAll.textContent = total;
        }

        // Apply Filters (Search and Rating)
        function applyFilters() {
            const q = document.getElementById('searchInput').value.trim().toLowerCase();
            const clearBtn = document.getElementById('clearSearchBtn');
            if (clearBtn) {
                clearBtn.classList.toggle('hidden', q.length === 0);
            }

            let filtered = allFeedbacks;

            // Rating Filter
            if (currentRatingFilter === 5) {
                filtered = filtered.filter(f => parseInt(f.rating, 10) === 5);
            } else if (currentRatingFilter === 4) {
                filtered = filtered.filter(f => parseInt(f.rating, 10) === 4);
            } else if (currentRatingFilter === 3) {
                filtered = filtered.filter(f => parseInt(f.rating, 10) === 3);
            } else if (currentRatingFilter === 'low') {
                filtered = filtered.filter(f => {
                    const r = parseInt(f.rating, 10);
                    return r <= 2;
                });
            } else if (currentRatingFilter === 'comment') {
                filtered = filtered.filter(f => f.comment && f.comment.trim() !== '');
            }

            // Search Query Filter
            if (q) {
                filtered = filtered.filter(f => {
                    const sid = (f.student_id || '').toLowerCase();
                    const comment = (f.comment || '').toLowerCase();
                    const ip = (f.ip_address || '').toLowerCase();
                    return sid.includes(q) || comment.includes(q) || ip.includes(q);
                });
            }

            renderFeedbackList(filtered);
        }

        function clearSearch() {
            document.getElementById('searchInput').value = '';
            applyFilters();
            document.getElementById('searchInput').focus();
        }

        function filterByRating(val) {
            currentRatingFilter = val;

            const tabs = ['all', '5', '4', '3', 'low', 'comment'];
            tabs.forEach(t => {
                const btn = document.getElementById(`tab-rating-${t}`);
                if (!btn) return;
                if (String(t) === String(val)) {
                    btn.className = 'rating-tab px-3 py-1.5 rounded-lg font-semibold transition-all bg-white text-amber-700 shadow-xs flex items-center gap-1';
                } else {
                    btn.className = 'rating-tab px-3 py-1.5 rounded-lg font-medium text-slate-600 hover:text-slate-900 transition-all flex items-center gap-1';
                }
            });

            applyFilters();
        }

        function filterWithCommentOnly() {
            filterByRating('comment');
        }

        // Render Table & Mobile Cards
        function renderFeedbackList(list) {
            const tbody = document.getElementById('feedback-tbody');
            const mobileContainer = document.getElementById('feedback-mobile-cards');
            const emptyState = document.getElementById('empty-state');
            const desktopTableWrapper = document.getElementById('desktop-table-container');

            if (list.length === 0) {
                tbody.innerHTML = '';
                mobileContainer.innerHTML = '';
                emptyState.classList.remove('hidden');
                if (desktopTableWrapper) desktopTableWrapper.style.display = 'none';
                return;
            }

            emptyState.classList.add('hidden');
            if (desktopTableWrapper) desktopTableWrapper.style.display = '';

            let tableHtml = '';
            let mobileHtml = '';

            list.forEach(fb => {
                const dateObj = new Date(fb.created_at);
                const dateStr = dateObj.toLocaleDateString('th-TH', { year: 'numeric', month: 'short', day: 'numeric' });
                const timeStr = dateObj.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' });
                const rating = parseInt(fb.rating, 10) || 0;
                const hasComment = fb.comment && fb.comment.trim() !== '';

                // User Badge
                let userBadge = '';
                let mobileUserBadge = '';
                if (fb.student_id && fb.student_id.trim() !== '') {
                    userBadge = `
                        <div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-blue-50 text-blue-700 font-mono font-bold text-xs border border-blue-200">
                                <i class="ph-bold ph-student"></i>
                                <span>${escapeHTML(fb.student_id)}</span>
                            </span>
                            <div class="text-[11px] text-slate-400 font-mono mt-1">IP: ${escapeHTML(fb.ip_address || '-')}</div>
                        </div>`;
                    mobileUserBadge = `
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-blue-50 text-blue-700 font-mono font-bold text-[11px] border border-blue-200">
                            <i class="ph-bold ph-student"></i>
                            <span>${escapeHTML(fb.student_id)}</span>
                        </span>`;
                } else {
                    userBadge = `
                        <div>
                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-medium text-xs border border-slate-200">
                                <i class="ph-bold ph-user text-slate-400"></i>
                                <span>บุคคลทั่วไป</span>
                            </span>
                            <div class="text-[11px] text-slate-400 font-mono mt-1">IP: ${escapeHTML(fb.ip_address || '-')}</div>
                        </div>`;
                    mobileUserBadge = `
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-600 font-medium text-[11px] border border-slate-200">
                            <i class="ph-bold ph-user text-slate-400"></i>
                            <span>บุคคลทั่วไป</span>
                        </span>`;
                }

                // Desktop Table Row
                tableHtml += `
                <tr class="hover:bg-slate-50/80 transition-colors group">
                    <td class="py-3.5 px-5 text-xs text-slate-600">
                        <div class="font-medium text-slate-800">${escapeHTML(dateStr)}</div>
                        <div class="text-[11px] text-slate-400 font-mono mt-0.5">${escapeHTML(timeStr)} น.</div>
                    </td>
                    <td class="py-3.5 px-5">
                        ${userBadge}
                    </td>
                    <td class="py-3.5 px-5">
                        <div class="flex items-center gap-1.5">
                            ${renderStars(rating, 'text-base')}
                            <span class="text-xs font-bold font-outfit text-amber-600 ml-1">(${rating}.0)</span>
                        </div>
                    </td>
                    <td class="py-3.5 px-5">
                        ${hasComment ? `
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs text-slate-800 leading-relaxed whitespace-pre-wrap max-w-xl group-hover:border-amber-200 transition-colors">
                                ${escapeHTML(fb.comment)}
                            </div>
                        ` : `
                            <span class="text-xs text-slate-300 italic">- ไม่ได้ระบุข้อความ -</span>
                        `}
                    </td>
                    <td class="py-3.5 px-5 text-center">
                        <div class="flex items-center justify-center gap-1.5">
                            <button type="button" onclick="openDetailModal(${fb.id})"
                                    class="w-8 h-8 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs transition-all flex items-center justify-center shadow-2xs"
                                    title="ดูรายละเอียด">
                                <i class="ph-bold ph-eye"></i>
                            </button>
                            <button type="button" onclick="deleteFeedbackItem(${fb.id})"
                                    class="w-8 h-8 rounded-xl bg-rose-50 hover:bg-rose-500 text-rose-500 hover:text-white text-xs transition-all flex items-center justify-center shadow-2xs"
                                    title="ลบผลประเมิน">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </td>
                </tr>`;

                // Mobile Card View
                mobileHtml += `
                <div class="bg-white rounded-2xl p-4 border border-slate-200/90 shadow-xs hover:shadow-sm transition-all space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-1.5">
                            ${renderStars(rating, 'text-sm')}
                            <span class="text-xs font-bold font-outfit text-amber-600">(${rating}.0)</span>
                        </div>
                        <span class="text-[11px] text-slate-400 flex items-center gap-1">
                            <i class="ph-bold ph-clock"></i>
                            <span>${escapeHTML(dateStr)} ${escapeHTML(timeStr)}</span>
                        </span>
                    </div>

                    <div class="flex items-center justify-between gap-2 text-xs">
                        ${mobileUserBadge}
                        <span class="text-[10px] text-slate-400 font-mono">IP: ${escapeHTML(fb.ip_address || '-')}</span>
                    </div>

                    <div>
                        ${hasComment ? `
                            <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/80 text-xs text-slate-800 leading-relaxed whitespace-pre-wrap select-text">
                                ${escapeHTML(fb.comment)}
                            </div>
                        ` : `
                            <div class="p-2 bg-slate-50/50 rounded-xl text-center text-xs text-slate-400 italic">
                                - ไม่ได้ระบุข้อความ -
                            </div>
                        `}
                    </div>

                    <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                        <button type="button" onclick="openDetailModal(${fb.id})"
                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-medium transition-colors flex items-center gap-1">
                            <i class="ph-bold ph-eye"></i>
                            <span>ดูรายละเอียด</span>
                        </button>
                        <button type="button" onclick="deleteFeedbackItem(${fb.id})"
                                class="px-3 py-1.5 rounded-xl bg-rose-50 hover:bg-rose-500 text-rose-600 hover:text-white text-xs font-medium transition-colors flex items-center gap-1"
                                title="ลบผลประเมิน">
                            <i class="ph-bold ph-trash"></i>
                            <span>ลบ</span>
                        </button>
                    </div>
                </div>`;
            });

            tbody.innerHTML = tableHtml;
            mobileContainer.innerHTML = mobileHtml;
        }

        // Modal Controls
        function openDetailModal(id) {
            const fb = allFeedbacks.find(item => item.id == id);
            if (!fb) return;

            const dateObj = new Date(fb.created_at);
            const dateStr = dateObj.toLocaleDateString('th-TH', { year: 'numeric', month: 'long', day: 'numeric', hour: '2-digit', minute: '2-digit' }) + ' น.';
            const rating = parseInt(fb.rating, 10) || 0;

            document.getElementById('modal-stars').innerHTML = renderStars(rating, 'text-lg');
            document.getElementById('modal-rating-score').textContent = `${rating}.0 / 5.0`;
            document.getElementById('modal-date').textContent = dateStr;
            document.getElementById('modal-ip').textContent = fb.ip_address || '-';

            const userEl = document.getElementById('modal-user');
            if (fb.student_id && fb.student_id.trim() !== '') {
                userEl.textContent = `นักศึกษา (${fb.student_id})`;
            } else {
                userEl.textContent = 'บุคคลทั่วไป';
            }

            const commentEl = document.getElementById('modal-comment');
            if (fb.comment && fb.comment.trim() !== '') {
                commentEl.textContent = fb.comment;
            } else {
                commentEl.textContent = '- ไม่ได้ระบุข้อความเสนอแนะ -';
            }

            const btnDelete = document.getElementById('btn-modal-delete');
            btnDelete.onclick = () => {
                closeDetailModal();
                deleteFeedbackItem(id);
            };

            document.getElementById('detailModal').classList.remove('hidden');
        }

        function closeDetailModal() {
            document.getElementById('detailModal').classList.add('hidden');
        }

        // Delete Feedback Action
        async function deleteFeedbackItem(id) {
            const confirmResult = await Swal.fire({
                title: 'ยืนยันการลบผลประเมินนี้?',
                text: 'เมื่อลบแล้ว ข้อมูลจะไม่สามารถกู้คืนได้อีก',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ลบผลประเมิน',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b'
            });

            if (!confirmResult.isConfirmed) return;

            try {
                const fd = new FormData();
                fd.append('action', 'deleteFeedback');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                const csrfToken = csrfMeta ? csrfMeta.content : '';
                if (csrfToken) fd.append('csrf_token', csrfToken);
                fd.append('id', id);

                const res = await fetch(API_URL, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: fd
                });
                const result = await res.json();

                if (result.success) {
                    // Remove from array locally
                    allFeedbacks = allFeedbacks.filter(f => f.id != id);
                    updateStats();
                    applyFilters();

                    const Toast = Swal.mixin({
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    Toast.fire({
                        icon: 'success',
                        title: 'ลบผลประเมินเรียบร้อย'
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'ลบไม่สำเร็จ',
                        text: result.message || 'เกิดข้อผิดพลาดในการลบ',
                        confirmButtonColor: '#f59e0b'
                    });
                }
            } catch (e) {
                console.error(e);
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้ในขณะนี้',
                    confirmButtonColor: '#f59e0b'
                });
            }
        }

        // Keyboard & Backdrop event listeners for Modal
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && !document.getElementById('detailModal').classList.contains('hidden')) {
                closeDetailModal();
            }
        });

        document.getElementById('detailModal').addEventListener('click', (e) => {
            if (e.target === document.getElementById('detailModal')) {
                closeDetailModal();
            }
        });

        // Initialize on DOM Ready
        document.addEventListener('DOMContentLoaded', () => {
            updateStats();
            applyFilters();
        });
    </script>
</body>

</html>

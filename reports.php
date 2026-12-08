<?php
require_once __DIR__ . '/config/security.php';
require_once 'config/database.php';
require_once 'includes/maintenance_check.php';
require_once 'includes/header.php';
include 'includes/navbar.php';

// Pagination and Search settings
$limit = 5;
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$searchParam = "%{$search}%";

// Fetch total count for pagination
try {
    if (!empty($search)) {
        $countStmt = $pdo->prepare("
            SELECT COUNT(*) 
            FROM project_operational_reports r 
            JOIN activities a ON r.activity_id = a.id 
            WHERE r.is_public = 1 AND a.title LIKE :search
        ");
        $countStmt->execute([':search' => $searchParam]);
    } else {
        $countStmt = $pdo->query("
            SELECT COUNT(*) 
            FROM project_operational_reports r 
            JOIN activities a ON r.activity_id = a.id 
            WHERE r.is_public = 1
        ");
    }
    $totalRecords = $countStmt->fetchColumn();
    $totalPages = max(1, ceil($totalRecords / $limit));
} catch (PDOException $e) {
    $totalRecords = 0;
    $totalPages = 1;
}

// Fetch public reports
try {
    if (!empty($search)) {
        $publicReportsStmt = $pdo->prepare("
            SELECT a.id, a.title, a.date, a.location, r.fiscal_year, r.impact_actual, r.updated_at 
            FROM project_operational_reports r 
            JOIN activities a ON r.activity_id = a.id 
            WHERE r.is_public = 1 AND a.title LIKE :search
            ORDER BY r.updated_at DESC
            LIMIT :limit OFFSET :offset
        ");
        $publicReportsStmt->bindValue(':search', $searchParam, PDO::PARAM_STR);
    } else {
        $publicReportsStmt = $pdo->prepare("
            SELECT a.id, a.title, a.date, a.location, r.fiscal_year, r.impact_actual, r.updated_at 
            FROM project_operational_reports r 
            JOIN activities a ON r.activity_id = a.id 
            WHERE r.is_public = 1 
            ORDER BY r.updated_at DESC
            LIMIT :limit OFFSET :offset
        ");
    }
    $publicReportsStmt->bindValue(':limit', $limit, PDO::PARAM_INT);
    $publicReportsStmt->bindValue(':offset', $offset, PDO::PARAM_INT);
    $publicReportsStmt->execute();
    $publicReports = $publicReportsStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $publicReports = [];
}

if (!function_exists('formatThaiDate')) {
    function formatThaiDate($dateStr) {
        if (empty($dateStr) || $dateStr === '0000-00-00') return '-';
        $time = strtotime($dateStr);
        $thai_months = ["", "ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
        return date('j', $time) . ' ' . $thai_months[date('n', $time)] . ' ' . (date('Y', $time) + 543);
    }
}
?>

<div class="min-h-screen lp-canvas bg-slate-50 dark:bg-slate-950 relative pb-20 md:pb-0">
    <div class="max-w-[1000px] mx-auto px-4 sm:px-6 lg:px-8 py-8 sm:py-12">

        <!-- Page Header -->
        <div class="mb-8 flex flex-col md:flex-row md:items-start justify-between gap-6">
            <div>
                <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-800 dark:text-white tracking-tight flex items-center gap-4">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 rounded-2xl flex items-center justify-center shrink-0 shadow-sm border border-blue-100 dark:border-blue-800">
                        <i class="ph-fill ph-files text-2xl sm:text-3xl"></i>
                    </div>
                    รายงานผลการดำเนินโครงการ
                </h1>
                <p class="text-sm sm:text-base text-slate-500 dark:text-slate-400 font-medium mt-3 ml-2 max-w-3xl leading-relaxed">
                    รายงานสรุปผลการจัดกิจกรรมที่ได้รับการเผยแพร่ (สำหรับคณะกรรมการ/ผู้ที่สนใจ)
                </p>
            </div>
            <div class="shrink-0">
                <a href="./" class="inline-flex items-center gap-2 px-5 py-2.5 bg-white dark:bg-slate-800 hover:bg-slate-50 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold text-sm rounded-xl border border-slate-200 dark:border-slate-700 shadow-sm hover:shadow transition-all duration-300 hover:-translate-y-0.5">
                    <i class="ph-bold ph-house text-lg text-slate-400"></i> กลับหน้าหลัก
                </a>
            </div>
        </div>

        <!-- Search Box -->
        <div class="mb-10">
            <form method="GET" action="reports.php" class="relative max-w-lg">
                <div class="absolute inset-y-0 left-0 pl-5 flex items-center pointer-events-none">
                    <i class="ph-bold ph-magnifying-glass text-slate-400 text-xl"></i>
                </div>
                <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" placeholder="ค้นหาชื่อโครงการ..." class="w-full pl-12 pr-10 py-4 bg-white dark:bg-slate-900 border-0 ring-1 ring-slate-200/80 rounded-2xl text-slate-700 dark:text-slate-100 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500/50 shadow-sm transition-all text-base" />
                <?php if (!empty($search)): ?>
                    <a href="reports.php" class="absolute inset-y-0 right-0 pr-4 flex items-center text-slate-400 hover:text-red-500 transition-colors" title="ล้างการค้นหา">
                        <i class="ph-bold ph-x text-lg"></i>
                    </a>
                <?php endif; ?>
            </form>
        </div>

        <!-- List View -->
        <div class="space-y-4">
            <?php if (!empty($publicReports)): ?>
                <?php foreach ($publicReports as $report): ?>
                <div class="bg-white dark:bg-slate-900 rounded-2xl p-5 sm:p-6 shadow-[0_2px_15px_-3px_rgba(0,0,0,0.03)] border border-slate-100 dark:border-slate-800 hover:border-blue-300 hover:shadow-xl hover:shadow-blue-900/10 transition-all duration-300 group flex flex-col sm:flex-row sm:items-center justify-between gap-5 relative overflow-hidden">
                    <!-- Accent Line -->
                    <div class="absolute left-0 top-0 bottom-0 w-1.5 bg-blue-500 opacity-0 group-hover:opacity-100 transition-opacity"></div>
                    
                    <div class="flex items-start gap-4 sm:gap-6 flex-1 min-w-0 pl-1">
                        <div class="w-14 h-14 rounded-2xl bg-blue-50 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400 flex items-center justify-center shrink-0 border border-blue-200 dark:border-blue-800 group-hover:bg-blue-600 group-hover:text-white transition-all duration-300">
                            <i class="ph-fill ph-file-pdf text-3xl"></i>
                        </div>
                        <div class="flex flex-col min-w-0 justify-center py-1 w-full">
                            <div class="flex items-center gap-2 mb-1.5">
                                <span class="px-3 py-1 bg-amber-100/80 text-amber-700 text-xs font-black rounded-lg shrink-0 border border-amber-200/50">
                                    ปีงบฯ <?= htmlspecialchars($report['fiscal_year']) ?>
                                </span>
                            </div>
                            <h3 class="text-base sm:text-[17px] font-black text-slate-800 dark:text-white leading-tight group-hover:text-blue-700 dark:group-hover:text-blue-400 transition-colors truncate mb-1.5" title="<?= htmlspecialchars($report['title']) ?>">
                                <?= htmlspecialchars($report['title']) ?>
                            </h3>
                            <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-[13px] sm:text-sm text-slate-600 dark:text-slate-300 font-medium mt-0.5">
                                <div class="flex items-center gap-1.5">
                                    <i class="ph-fill ph-calendar-blank text-blue-500 text-lg"></i> จัดเมื่อ: <?= formatThaiDate($report['date']) ?>
                                </div>
                                <?php if (!empty($report['location'])): ?>
                                <div class="flex items-center gap-1.5 truncate max-w-[200px] sm:max-w-[300px]" title="<?= htmlspecialchars($report['location']) ?>">
                                    <i class="ph-fill ph-map-pin text-rose-500 text-lg"></i> <?= htmlspecialchars($report['location']) ?>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($report['impact_actual'])): ?>
                            <div class="mt-3 text-xs sm:text-[13px] text-slate-700 dark:text-slate-200 bg-blue-50/50 dark:bg-slate-800 border border-blue-100 dark:border-slate-700 rounded-xl p-3 leading-relaxed line-clamp-2 shadow-sm" title="<?= htmlspecialchars(strip_tags($report['impact_actual'])) ?>">
                                <span class="font-bold text-blue-700 dark:text-blue-400 mr-1">ผลประเมิน:</span> <?= htmlspecialchars(strip_tags($report['impact_actual'])) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <a href="admin/reports/print_report.php?id=<?= $report['id'] ?>" target="_blank" rel="noopener noreferrer" class="w-full sm:w-auto shrink-0 px-6 py-3 bg-slate-900 dark:bg-indigo-500 group-hover:bg-blue-600 text-white rounded-xl text-sm font-bold transition-all duration-300 text-center flex items-center justify-center gap-2 shadow-md hover:shadow-lg hover:shadow-blue-500/30 hover:-translate-y-1">
                        <i class="ph-bold ph-printer text-white/80 text-lg group-hover:text-white transition-colors"></i> เปิดดูเล่มรายงาน
                    </a>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <!-- Empty State -->
                <div class="flex flex-col items-center justify-center w-full py-16 bg-white/70 dark:bg-slate-900 backdrop-blur-2xl border border-white dark:border-slate-800 rounded-[2rem] shadow-sm">
                    <div class="w-20 h-20 bg-slate-100 dark:bg-slate-800 text-slate-400 rounded-full flex items-center justify-center mb-4">
                        <i class="ph-fill ph-folder-open text-3xl"></i>
                    </div>
                    <h3 class="text-lg font-bold text-slate-800 dark:text-white mb-1">ไม่พบข้อมูลรายงาน</h3>
                    <p class="text-slate-500 dark:text-slate-400 text-sm font-medium text-center">
                        <?php if (!empty($search)) echo 'ไม่พบรายงานที่ตรงกับคำค้นหาของคุณ'; else echo 'ยังไม่มีรายงานที่เผยแพร่ในขณะนี้'; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="mt-10 flex justify-center">
            <nav class="inline-flex items-center gap-1.5 bg-white px-3 py-2 rounded-2xl shadow-sm border border-slate-100">
                <?php 
                $queryString = '';
                if (!empty($search)) {
                    $queryString = '&search=' . urlencode($search);
                }
                ?>
                <!-- Previous Button -->
                <a href="reports.php?page=<?= max(1, $page - 1) ?><?= $queryString ?>" class="w-9 h-9 flex items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors <?= $page <= 1 ? 'opacity-50 pointer-events-none' : '' ?>">
                    <i class="ph-bold ph-caret-left"></i>
                </a>
                
                <!-- Page Numbers -->
                <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                    <?php if ($i == 1 || $i == $totalPages || abs($i - $page) <= 1): ?>
                        <a href="reports.php?page=<?= $i ?><?= $queryString ?>" class="w-9 h-9 flex items-center justify-center rounded-xl text-sm font-bold transition-all <?= $i == $page ? 'bg-blue-500 text-white shadow-md shadow-blue-500/20' : 'text-slate-600 hover:bg-slate-100' ?>">
                            <?= $i ?>
                        </a>
                    <?php elseif (abs($i - $page) == 2): ?>
                        <span class="w-9 h-9 flex items-center justify-center text-slate-400 text-sm">...</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <!-- Next Button -->
                <a href="reports.php?page=<?= min($totalPages, $page + 1) ?><?= $queryString ?>" class="w-9 h-9 flex items-center justify-center rounded-xl text-slate-500 hover:bg-slate-100 hover:text-slate-800 transition-colors <?= $page >= $totalPages ? 'opacity-50 pointer-events-none' : '' ?>">
                    <i class="ph-bold ph-caret-right"></i>
                </a>
            </nav>
        </div>
        <?php endif; ?>

    </div>
</div>

<?php include 'includes/footer.php'; ?>

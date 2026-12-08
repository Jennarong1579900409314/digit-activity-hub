<?php
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
require_once __DIR__ . '/config/security.php';

require_once 'config/database.php';
require_once 'includes/maintenance_check.php';

// Fetch news directly via SSR
$limit = 30;
$stmt = $pdo->query("
    SELECT n.* 
    FROM (
        SELECT id FROM news ORDER BY CASE WHEN sort_order > 0 THEN sort_order ELSE 999999 END ASC, created_at DESC LIMIT $limit
    ) tmp
    JOIN news n ON tmp.id = n.id
    ORDER BY CASE WHEN n.sort_order > 0 THEN n.sort_order ELSE 999999 END ASC, n.created_at DESC
");
$newsData = $stmt->fetchAll();

$featured = null;
$regulars = [];
foreach ($newsData as $n) {
    if (!$featured && $n['is_featured'] == 1) {
        $featured = $n;
    } else {
        $regulars[] = $n;
    }
}

$colorMap = [
    'ประกาศสำคัญ' => 'orange',
    'กิจกรรม' => 'emerald',
    'ทุนการศึกษา' => 'purple',
    'ชมรม' => 'pink',
    'ประกาศ' => 'blue'
];

$page_title = "ข่าวสารประชาสัมพันธ์ | DIGIT.CRRU";
$page_description = "ประกาศสำคัญ กิจกรรม ทุนการศึกษา และข่าวสารประชาสัมพันธ์ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย";
if ($featured) {
    $og_title = $featured['title'] . " | DIGIT.CRRU";
    $og_description = mb_substr(strip_tags($featured['content']), 0, 150) . "...";
    if (!empty($featured['image'])) {
        $og_image = $featured['image'];
    }
} elseif (!empty($regulars)) {
    $firstReg = $regulars[0];
    $og_title = $firstReg['title'] . " | DIGIT.CRRU";
    $og_description = mb_substr(strip_tags($firstReg['content']), 0, 150) . "...";
    if (!empty($firstReg['image'])) {
        $og_image = $firstReg['image'];
    }
}

include 'includes/header.php'; ?>
<?php include 'includes/navbar.php'; ?>

<div class="flex-1 w-full max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 md:pt-10 pb-28 md:pb-12 fade-in">
    <div class="flex justify-between items-end mb-10">
        <div>
            <h1 class="text-2xl sm:text-3xl md:text-4xl font-black text-slate-800 dark:text-white tracking-tight">ข่าวสารประชาสัมพันธ์</h1>
            <p class="text-slate-500 dark:text-slate-400 font-medium text-xs sm:text-sm mt-1 sm:mt-2">ประกาศสำคัญคณะและสาขา</p>
        </div>
    </div>

    <!-- Featured News -->
    <div id="featured-news-container" class="mb-12">
        <?php if ($featured): ?>
        <div onclick="showNews(<?= $featured['id'] ?>)" class="rounded-3xl overflow-hidden relative group cursor-pointer shadow-xl border border-slate-200/50 dark:border-slate-700/50">
            <div class="absolute inset-0 bg-gradient-to-t from-slate-950 via-slate-900/50 to-transparent z-10"></div>
            <img src="<?= !empty($featured['image']) ? htmlspecialchars($featured['image']) : 'https://images.unsplash.com/photo-1541339907198-e08756dedf3f?q=80&w=2070&auto=format&fit=crop' ?>" class="w-full h-[400px] object-cover group-hover:scale-105 transition-transform duration-700" alt="Featured News">
            <div class="absolute bottom-0 left-0 right-0 p-8 md:p-12 z-20">
                <span class="px-4 py-1.5 rounded-full bg-blue-600 text-white text-xs font-bold uppercase tracking-wider mb-4 inline-block shadow-lg"><?= htmlspecialchars($featured['category']) ?></span>
                <h2 class="text-3xl md:text-4xl font-black text-white mb-3 leading-tight group-hover:text-blue-200 transition-colors"><?= htmlspecialchars($featured['title']) ?></h2>
                <p class="text-slate-200 font-light line-clamp-2 max-w-3xl"><?= htmlspecialchars($featured['content']) ?></p>
                <div class="mt-6 flex items-center text-sm text-slate-300 font-light">
                    <i class="ph-fill ph-calendar-blank mr-2"></i> <?= !empty($featured['created_at']) ? explode(' ', $featured['created_at'])[0] : '' ?>
                    <span class="mx-4 text-slate-500">|</span>
                    <i class="ph-fill ph-user mr-2"></i> ผู้ดูแลระบบ
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>

    <!-- News Grid -->
    <div id="news-grid-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
        <?php if (empty($newsData)): ?>
            <div class="col-span-full text-center py-20 text-slate-400 dark:text-slate-500 font-light">ไม่พบข่าวสาร</div>
        <?php else: ?>
            <?php foreach ($regulars as $n): 
                $cColor = $colorMap[$n['category']] ?? 'blue';
            ?>
            <div onclick="showNews(<?= $n['id'] ?>)" class="glass bg-white/70 dark:bg-slate-800/80 rounded-[24px] border border-slate-200/50 dark:border-slate-700/50 overflow-hidden shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 group cursor-pointer fade-in flex flex-col h-full">
                <div class="h-48 overflow-hidden relative">
                    <?php if (!empty($n['image'])): ?>
                        <img src="<?= htmlspecialchars($n['image']) ?>" class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500" alt="News">
                    <?php else: ?>
                        <div class="w-full h-full bg-gradient-to-br from-<?= $cColor ?>-500 to-blue-600 flex items-center justify-center"><i class="ph-duotone ph-newspaper text-7xl text-white/50 group-hover:scale-110 transition-transform duration-500"></i></div>
                    <?php endif; ?>
                    <div class="absolute top-4 left-4 px-3 py-1 bg-white/90 dark:bg-slate-900/90 backdrop-blur-md rounded-lg text-xs font-bold text-<?= $cColor ?>-600 dark:text-<?= $cColor ?>-400 shadow-sm"><?= htmlspecialchars($n['category']) ?></div>
                </div>
                <div class="p-6 flex flex-col flex-1">
                    <h3 class="text-xl font-bold text-slate-800 dark:text-white mb-3 group-hover:text-blue-600 dark:group-hover:text-blue-400 transition-colors line-clamp-2"><?= htmlspecialchars($n['title']) ?></h3>
                    <p class="text-slate-500 dark:text-slate-400 font-light text-sm line-clamp-3 mb-4"><?= htmlspecialchars($n['content']) ?></p>
                    <div class="flex items-center justify-between text-xs font-medium text-slate-400 dark:text-slate-500 mt-auto">
                        <span class="flex items-center"><i class="ph-fill ph-clock mr-1.5"></i> <?= !empty($n['created_at']) ? explode(' ', $n['created_at'])[0] : '' ?></span>
                        <a href="javascript:void(0)" onclick="showNews(<?= $n['id'] ?>); event.stopPropagation();" class="text-blue-600 dark:text-blue-400 hover:text-blue-700 dark:hover:text-blue-300 font-bold flex items-center group-hover:translate-x-1 transition-transform">อ่านต่อ <i class="ph-bold ph-caret-right ml-1"></i></a>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
</div>

<script>
    const newsData = <?= json_encode($newsData) ?>;
    const colorMap = {
        'ประกาศสำคัญ': 'orange',
        'กิจกรรม': 'emerald',
        'ทุนการศึกษา': 'purple',
        'ชมรม': 'pink',
        'ประกาศ': 'blue'
    };

    window.showNews = function(id) {
        const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        const item = newsData.find(n => n.id == id);
        if(item) {
            const urlRegex = /(https?:\/\/[^\s&<>"']+)/g;
            const safeContent = esc(item.content || '');
            const formattedContent = safeContent.replace(urlRegex, function(url) {
                return '<a href="' + url + '" target="_blank" rel="noopener noreferrer" class="text-blue-500 dark:text-blue-400 font-bold underline hover:text-blue-700 break-all">' + url + '</a>';
            });
            
            Swal.fire({
                title: '<div class="text-2xl font-bold text-slate-800 dark:text-white tracking-tight text-left break-words">' + esc(item.title) + '</div>',
                html: `
                    ${item.image ? `<div class="w-full bg-slate-50 dark:bg-slate-800 rounded-2xl mb-6 shadow-sm overflow-hidden flex items-center justify-center border border-slate-100 dark:border-slate-700"><img src="${esc(item.image)}" class="w-full rounded-2xl object-cover max-h-[400px]" alt="${esc(item.title)}"></div>` : ''}
                    <div class="text-left text-slate-700 dark:text-slate-200 text-base md:text-lg whitespace-pre-wrap leading-relaxed break-words">${formattedContent}</div>
                    <div class="mt-8 pt-4 border-t border-slate-100 dark:border-slate-700 flex items-center text-sm text-slate-400 dark:text-slate-500 font-medium">
                        <i class="ph-fill ph-calendar-blank mr-2"></i> ${esc(item.created_at || '')}
                        <span class="mx-3">|</span>
                        <span class="text-${colorMap[item.category] || 'blue'}-600 dark:text-${colorMap[item.category] || 'blue'}-400 font-bold">${esc(item.category)}</span>
                    </div>
                `,
                showConfirmButton: true,
                confirmButtonText: '<i class="ph-bold ph-x"></i> ปิดหน้าต่าง',
                customClass: { 
                    popup: 'rounded-3xl p-6 sm:p-8 max-w-3xl dark:bg-slate-900 dark:text-white',
                    confirmButton: 'bg-slate-100 hover:bg-slate-200 dark:bg-slate-800 dark:hover:bg-slate-700 text-slate-700 dark:text-slate-200 font-bold py-3 px-8 rounded-xl flex items-center justify-center gap-2 shadow-sm !border-0'
                },
                buttonsStyling: false
            });
        }
    };
</script>

<?php include 'includes/footer.php'; ?>

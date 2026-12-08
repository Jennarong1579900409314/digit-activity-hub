<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ศูนย์รวมบริการนักศึกษาใหม่ | DIGIT.CRRU</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        .font-mono { font-family: 'Outfit', ui-monospace, SFMono-Regular, monospace; }
        .glass-card { background: rgba(255, 255, 255, 0.9); backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.5); }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center p-4 sm:py-8">

<div class="w-full max-w-4xl mx-auto">
    <!-- Top Nav -->
    <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
        <a href="./" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 text-xs sm:text-sm font-semibold shadow-sm transition-colors">
            <i class="ph-bold ph-arrow-left"></i>
            <span>กลับหน้าหลัก</span>
        </a>
        <a href="portfolio.php" class="inline-flex items-center gap-1.5 px-4 py-2 rounded-xl bg-white text-indigo-600 hover:bg-indigo-50 border border-slate-200 text-xs sm:text-sm font-semibold shadow-sm transition-colors">
            <i class="ph-bold ph-graduation-cap"></i>
            <span>e-Portfolio</span>
        </a>
    </div>

    <!-- Header -->
    <div class="text-center mb-10">
        <div class="inline-flex items-center gap-2 bg-white text-blue-600 px-5 py-2 rounded-full text-sm font-bold mb-4 shadow-sm border border-blue-100 font-mono tracking-wide">
            <i class="ph-bold ph-squares-four"></i>
            STUDENT HUB
        </div>
        <h1 class="text-3xl md:text-4xl font-bold text-slate-800 mb-2">ศูนย์รวมบริการนักศึกษา</h1>
        <p class="text-slate-500">คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</p>
    </div>

    <?php if (!$student_id || $error): ?>
    <!-- Search Form -->
    <div class="max-w-md mx-auto glass-card rounded-[2rem] p-8 shadow-xl relative overflow-hidden">
        <div class="absolute top-0 left-0 w-full h-2 bg-gradient-to-r from-blue-400 to-purple-500"></div>
        <h2 class="text-2xl font-bold text-center text-slate-800 mb-6">เข้าสู่ระบบบริการ</h2>
        
        <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 px-4 py-3 rounded-xl text-sm font-medium mb-6 flex items-center gap-2 border border-red-100">
            <i class="ph-fill ph-warning-circle text-lg"></i>
            <?= htmlspecialchars($error) ?>
        </div>
        <?php endif; ?>

        <form method="GET" action="">
            <div class="mb-6">
                <label class="text-slate-600 text-sm font-semibold mb-2 block">รหัสนักศึกษา</label>
                <input type="text" name="student_id" placeholder="กรอกรหัสนักศึกษา 10 หลัก"
                    value="<?= htmlspecialchars($student_id) ?>"
                    class="w-full px-4 py-3.5 rounded-2xl bg-slate-50 border border-slate-200 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 text-center text-lg font-bold font-mono tracking-wider transition-all">
            </div>
            <button type="submit" class="w-full py-3.5 bg-gradient-to-r from-blue-500 to-purple-600 text-white rounded-2xl font-bold text-lg hover:shadow-lg hover:shadow-blue-500/30 hover:-translate-y-0.5 transition-all">
                <i class="ph-bold ph-arrow-right mr-2"></i>เข้าสู่ระบบ
            </button>
        </form>
    </div>
    
    <?php else: ?>
    
    <!-- User Profile & Options -->
    <div class="max-w-3xl mx-auto">
        <?php
        $rawLast = trim((string)($student['last_name'] ?? ''));
        $displayHubLast = !empty($isHubOwnerOrAdmin)
            ? $rawLast
            : ($rawLast !== '' ? mb_substr($rawLast, 0, 1, 'UTF-8') . '***' : '');
        ?>
        <div class="glass-card rounded-[2rem] p-6 shadow-sm mb-8 flex items-center gap-4">
            <?php if (!empty($isHubOwnerOrAdmin) && !empty($student['profile_image']) && file_exists(dirname(__DIR__) . '/uploads/profiles/' . $student['profile_image'])): ?>
                <img src="<?= app_url('uploads/profiles/' . $student['profile_image']) ?>" class="w-16 h-16 rounded-full object-cover border-2 border-white shadow-md">
            <?php else: ?>
                <div class="w-16 h-16 rounded-full bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white text-2xl font-bold shadow-md">
                    <?= htmlspecialchars(mb_substr((string)($student['first_name'] ?? ''), 0, 1, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                </div>
            <?php endif; ?>
            <div>
                <div class="text-slate-500 text-sm font-medium mb-0.5">ยินดีต้อนรับ,</div>
                <div class="text-xl font-bold text-slate-800"><?= htmlspecialchars(trim(($student['first_name'] ?? '') . ' ' . $displayHubLast), ENT_QUOTES, 'UTF-8') ?></div>
                <div class="text-blue-600 font-mono text-sm font-semibold mt-0.5"><?= htmlspecialchars($student['student_id']) ?></div>
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            <!-- Card 1: Digital Card -->
            <a href="freshman_card.php?student_id=<?= urlencode($student_id) ?>" class="group block glass-card rounded-[2rem] p-8 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative overflow-hidden border border-orange-100 hover:border-orange-300">
                <div class="absolute -right-6 -top-6 w-32 h-32 bg-orange-500/10 rounded-full blur-2xl group-hover:bg-orange-500/20 transition-all"></div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-orange-400 to-orange-500 flex items-center justify-center text-white mb-6 shadow-md">
                    <i class="ph-fill ph-identification-card text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-800 mb-2 group-hover:text-orange-600 transition-colors">บัตรแนะนำตัว (Digital Card)</h3>
                <p class="text-slate-500 text-sm mb-6 leading-relaxed">สร้างนามบัตรออนไลน์ดิจิทัล เพื่อทำความรู้จักกับเพื่อนๆ ในสาขาและดาวน์โหลดเก็บไว้ในมือถือ</p>
                <div class="flex items-center text-orange-500 font-bold text-sm">
                    ไปที่สร้างบัตร <i class="ph-bold ph-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>

            <!-- Card 2: Shirt Order -->
            <a href="shirt_order.php?student_id=<?= urlencode($student_id) ?>" class="group block glass-card rounded-[2rem] p-8 shadow-sm hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative overflow-hidden border-blue-100 hover:border-blue-300">
                <div class="absolute -right-6 -top-6 w-32 h-32 bg-blue-500/10 rounded-full blur-2xl group-hover:bg-blue-500/20 transition-all"></div>
                <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-500 to-purple-600 flex items-center justify-center text-white mb-6 shadow-md">
                    <i class="ph-fill ph-t-shirt text-3xl"></i>
                </div>
                <h3 class="text-2xl font-bold text-slate-800 mb-2 group-hover:text-blue-600 transition-colors">สั่งจองชุดเสื้อคณะ</h3>
                <p class="text-slate-500 text-sm mb-6 leading-relaxed">ดูรายละเอียดรูปแบบเสื้อ ตารางไซส์ และทำรายการสั่งจองเสื้อคณะดิจิทัล อัปโหลดสลิปได้ที่นี่</p>
                <div class="flex items-center text-blue-600 font-bold text-sm">
                    ไปที่ระบบจองเสื้อ <i class="ph-bold ph-arrow-right ml-2 group-hover:translate-x-1 transition-transform"></i>
                </div>
            </a>
        </div>
        
        <div class="text-center mt-8">
            <a href="portfolio.php" class="inline-flex items-center text-slate-400 hover:text-slate-600 transition-colors text-sm font-medium">
                <i class="ph-bold ph-arrow-left mr-1.5"></i> กลับไปหน้า e-Portfolio
            </a>
        </div>
    </div>
    <?php endif; ?>
</div>

</body>
</html>

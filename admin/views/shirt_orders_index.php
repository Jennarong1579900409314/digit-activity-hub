<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? 'จัดการสั่งจองเสื้อ') ?> | DIGIT Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:ital,wght@0,300;0,400;0,500;0,600;0,700;1,300;1,400&family=Outfit:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Phosphor Icons -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <!-- SweetAlert2 -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>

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
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content Wrapper -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden relative">

        <!-- Mobile Header (Sticky) -->
        <header class="md:hidden bg-white/95 backdrop-blur-md border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-xs">
            <div class="flex items-center gap-3">
                <button type="button"
                    onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')"
                    class="w-10 h-10 flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all"
                    title="เปิดเมนู">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-cyan-600 to-blue-600 flex items-center justify-center text-white shadow-xs">
                        <i class="ph-bold ph-t-shirt text-base"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">สั่งจองเสื้อคณะ</span>
                </div>
            </div>
            <div class="flex items-center gap-2">
                <a href="scanner.php" target="_blank" rel="noopener noreferrer" class="w-9 h-9 flex items-center justify-center bg-slate-900 hover:bg-slate-800 text-cyan-400 rounded-xl transition-all" title="เปิดหน้าสแกนบาร์โค้ด">
                    <i class="ph-bold ph-barcode text-lg"></i>
                </a>
                <a href="../logout.php" class="w-9 h-9 flex items-center justify-center bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-xl transition-all" title="ออกจากระบบ">
                    <i class="ph-bold ph-sign-out text-lg"></i>
                </a>
            </div>
        </header>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3 sm:p-5 md:p-6 lg:p-8 xl:p-10 custom-scrollbar">
            <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto space-y-6">

                <!-- Desktop / Tablet Page Header Banner -->
                <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4 bg-white p-5 sm:p-6 rounded-2xl border border-slate-200 shadow-xs">
                    <div class="flex items-start sm:items-center gap-3 sm:gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-gradient-to-tr from-cyan-600 via-blue-600 to-indigo-600 flex items-center justify-center text-white shadow-md shadow-blue-500/20 shrink-0">
                            <i class="ph-bold ph-t-shirt text-2xl"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2 flex-wrap">
                                <h1 class="text-xl sm:text-2xl font-bold text-slate-900">ระบบจัดการสั่งจองเสื้อคณะ</h1>
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-medium <?= $isShirtShopOpen ? 'bg-emerald-50 text-emerald-700 border border-emerald-200' : 'bg-rose-50 text-rose-700 border border-rose-200' ?> flex items-center gap-1.5">
                                    <span class="w-2 h-2 rounded-full <?= $isShirtShopOpen ? 'bg-emerald-500 animate-pulse' : 'bg-rose-500' ?>"></span>
                                    <?= $isShirtShopOpen ? 'ระบบเปิดรับจอง' : 'ระบบปิดรับจอง' ?>
                                </span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-1">จัดการคำสั่งจองเสื้อโปโลและกิจกรรม เปลี่ยนสถานะ พิมพ์ใบเสร็จ และดูสรุปยอดผลิต</p>
                        </div>
                    </div>

                    <!-- Right Controls: Scanner & Shop Toggle -->
                    <div class="flex flex-wrap sm:flex-nowrap items-center gap-3 pt-2 lg:pt-0 border-t lg:border-t-0 border-slate-100">
                        <!-- Showcase Settings Button -->
                        <button type="button" onclick="openShowcaseSettingsModal()"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white rounded-xl text-xs sm:text-sm font-bold shadow-sm transition-all hover:shadow-md shrink-0 cursor-pointer active:scale-95">
                            <i class="ph-bold ph-sliders text-white text-base"></i>
                            <span>ตั้งค่าแบบเสื้อ & รูปภาพ</span>
                        </button>

                        <!-- Scanner Page Button -->
                        <a href="scanner.php" target="_blank" rel="noopener noreferrer"
                            class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-slate-900 hover:bg-slate-800 text-white rounded-xl text-xs sm:text-sm font-medium shadow-sm transition-all hover:shadow-md shrink-0">
                            <i class="ph-bold ph-barcode text-cyan-400 text-lg"></i>
                            <span>เปิดหน้าสแกน (Scanner)</span>
                            <i class="ph-bold ph-arrow-square-out text-slate-400 text-xs"></i>
                        </a>

                        <!-- Shop Switch Toggle Form -->
                        <div class="flex items-center justify-between gap-3 bg-slate-50 border border-slate-200 rounded-xl px-3.5 py-2 shrink-0">
                            <span class="text-xs sm:text-sm font-medium text-slate-700">เปิดรับจอง:</span>
                            <form method="POST" id="form-toggle-shop" class="inline-flex items-center m-0">
                                <input type="hidden" name="action" value="toggle_shop">
                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                <label class="relative inline-flex items-center cursor-pointer">
                                    <input type="checkbox" name="is_open" value="1" class="sr-only peer"
                                        <?= $isShirtShopOpen ? 'checked' : '' ?>
                                        onchange="confirmToggleShop(this)">
                                    <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                                </label>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Flash Messages -->
                <?php if (isset($_SESSION['flash_msg'])): ?>
                <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 px-4 py-3.5 rounded-2xl flex items-center justify-between gap-3 shadow-xs animate-fade-in">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                            <i class="ph-bold ph-check-circle text-lg"></i>
                        </div>
                        <span class="text-sm font-medium"><?= htmlspecialchars($_SESSION['flash_msg']); unset($_SESSION['flash_msg']); ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 text-lg">
                        <i class="ph-bold ph-x"></i>
                    </button>
                </div>
                <?php endif; ?>

                <?php if (isset($_SESSION['flash_error'])): ?>
                <div class="bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3.5 rounded-2xl flex items-center justify-between gap-3 shadow-xs animate-fade-in">
                    <div class="flex items-center gap-2.5">
                        <div class="w-8 h-8 rounded-lg bg-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                            <i class="ph-bold ph-warning-circle text-lg"></i>
                        </div>
                        <span class="text-sm font-medium"><?= htmlspecialchars($_SESSION['flash_error']); unset($_SESSION['flash_error']); ?></span>
                    </div>
                    <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 text-lg">
                        <i class="ph-bold ph-x"></i>
                    </button>
                </div>
                <?php endif; ?>

                <!-- Top KPI Stat Cards (Responsive 4 Grid: 2 cols on mobile, 4 cols on lg) -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4 md:gap-5">
                    <!-- Total Orders -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-blue-300 transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs sm:text-sm font-medium text-slate-500">ยอดจองทั้งหมด</span>
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0">
                                <i class="ph-bold ph-receipt text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl sm:text-3xl font-bold font-outfit text-slate-900"><?= number_format($stats['total_orders'] ?? 0) ?></div>
                            <div class="text-[11px] sm:text-xs text-slate-400 mt-1">คำสั่งจองทั้งหมดในระบบ</div>
                        </div>
                    </div>

                    <!-- Pending Payment -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-amber-300 transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs sm:text-sm font-medium text-slate-500">รอชำระเงิน</span>
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0">
                                <i class="ph-bold ph-wallet text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl sm:text-3xl font-bold font-outfit text-amber-600"><?= number_format($stats['pending'] ?? 0) ?></div>
                            <div class="text-[11px] sm:text-xs text-amber-500/80 mt-1">บิลรอนักศึกษาชำระเงิน</div>
                        </div>
                    </div>

                    <!-- Paid -->
                    <div class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200 shadow-xs hover:border-emerald-300 transition-all flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs sm:text-sm font-medium text-slate-500">ชำระแล้ว</span>
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0">
                                <i class="ph-bold ph-check-circle text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl sm:text-3xl font-bold font-outfit text-emerald-600"><?= number_format($stats['paid'] ?? 0) ?></div>
                            <div class="text-[11px] sm:text-xs text-emerald-600/80 mt-1">ชำระเงินแล้ว รอดำเนินการ</div>
                        </div>
                    </div>

                    <!-- Total Revenue -->
                    <div class="bg-gradient-to-br from-slate-900 to-slate-800 text-white rounded-2xl p-4 sm:p-5 border border-slate-700 shadow-md flex flex-col justify-between">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs sm:text-sm font-medium text-slate-300">รายได้สุทธิ (รับแล้ว)</span>
                            <div class="w-8 h-8 sm:w-9 sm:h-9 rounded-xl bg-cyan-500/20 text-cyan-300 flex items-center justify-center shrink-0">
                                <i class="ph-bold ph-coins text-lg"></i>
                            </div>
                        </div>
                        <div class="mt-3">
                            <div class="text-2xl sm:text-3xl font-bold font-outfit text-white">฿<?= number_format($stats['revenue'] ?? 0) ?></div>
                            <div class="text-[11px] sm:text-xs text-cyan-300/80 mt-1">เฉพาะบิลที่ชำระเงินแล้ว</div>
                        </div>
                    </div>
                </div>

                <!-- Main Content Layout (Orders on Left, Summaries on Right) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">

                    <!-- Left: Orders Section (Takes remaining space) -->
                    <div class="lg:col-span-8 space-y-6">
                        <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
                            <!-- Filter & Search Toolbar -->
                            <div class="p-4 sm:p-5 border-b border-slate-100 bg-slate-50/50 flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-2 h-5 rounded-full bg-blue-600"></div>
                                    <h2 class="font-bold text-base sm:text-lg text-slate-900">รายการสั่งจองเสื้อ</h2>
                                    <span class="px-2 py-0.5 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200">
                                        <?= count($orders) ?> รายการ
                                    </span>
                                </div>

                                <form method="GET" class="flex flex-wrap sm:flex-nowrap items-center gap-2 w-full md:w-auto">
                                    <!-- Search Input -->
                                    <div class="relative flex-1 sm:w-64">
                                        <i class="ph-bold ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400"></i>
                                        <input type="text" name="q" value="<?= htmlspecialchars($search) ?>"
                                            placeholder="ค้นหาชื่อ, รหัสนักศึกษา, เลขที่บิล..."
                                            class="w-full pl-9 pr-3 py-2 bg-white border border-slate-200 rounded-xl text-xs sm:text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                                    </div>

                                    <!-- Status Filter Select -->
                                    <select name="status"
                                        class="bg-white border border-slate-200 rounded-xl px-3 py-2 text-xs sm:text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500">
                                        <option value="">ทุกสถานะ</option>
                                        <option value="pending_payment" <?= $status_filter === 'pending_payment' ? 'selected' : '' ?>>รอรับเงิน</option>
                                        <option value="paid" <?= $status_filter === 'paid' ? 'selected' : '' ?>>ชำระแล้ว</option>
                                        <option value="producing" <?= $status_filter === 'producing' ? 'selected' : '' ?>>กำลังผลิต</option>
                                        <option value="ready" <?= $status_filter === 'ready' ? 'selected' : '' ?>>พร้อมรับ</option>
                                        <option value="completed" <?= $status_filter === 'completed' ? 'selected' : '' ?>>เสร็จสิ้น</option>
                                    </select>

                                    <!-- Submit Button -->
                                    <button type="submit"
                                        class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs sm:text-sm font-medium transition-all shadow-xs shrink-0">
                                        <i class="ph-bold ph-funnel"></i>
                                        <span>กรอง</span>
                                    </button>

                                    <!-- Reset Button (if filtering) -->
                                    <?php if ($search !== '' || $status_filter !== ''): ?>
                                    <a href="./"
                                        class="inline-flex items-center justify-center px-3 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs sm:text-sm transition-all shrink-0"
                                        title="ล้างการค้นหา">
                                        <i class="ph-bold ph-arrows-counter-clockwise"></i>
                                    </a>
                                    <?php endif; ?>
                                </form>
                            </div>

                            <!-- Desktop / Tablet Table View (hidden md:block) -->
                            <div class="hidden md:block overflow-x-auto">
                                <table class="w-full text-left border-collapse">
                                    <thead>
                                        <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-xs font-semibold uppercase tracking-wider">
                                            <th class="py-3.5 px-4 lg:px-5">หมายเลขบิล</th>
                                            <th class="py-3.5 px-4 lg:px-5">นักศึกษา</th>
                                            <th class="py-3.5 px-4 lg:px-5">รายการเสื้อ</th>
                                            <th class="py-3.5 px-4 lg:px-5 text-right">ยอดสุทธิ</th>
                                            <th class="py-3.5 px-4 lg:px-5 text-center">สถานะ</th>
                                            <th class="py-3.5 px-4 lg:px-5 text-center">การจัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100 text-sm">
                                        <?php if (empty($orders)): ?>
                                        <tr>
                                            <td colspan="6" class="py-12 text-center">
                                                <div class="flex flex-col items-center justify-center text-slate-400">
                                                    <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mb-3">
                                                        <i class="ph-bold ph-package text-2xl"></i>
                                                    </div>
                                                    <p class="font-medium text-slate-600">ไม่พบข้อมูลคำสั่งจองเสื้อ</p>
                                                    <p class="text-xs text-slate-400 mt-1">ลองเปลี่ยนคำค้นหา หรือล้างตัวกรองสถานะ</p>
                                                    <?php if ($search !== '' || $status_filter !== ''): ?>
                                                    <a href="./" class="mt-3 px-3.5 py-1.5 bg-blue-50 text-blue-600 hover:bg-blue-100 rounded-lg text-xs font-medium transition-all">ล้างตัวกรอง</a>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php else: foreach ($orders as $o): ?>
                                        <tr class="hover:bg-slate-50/80 transition-colors">
                                            <!-- Order No & Date -->
                                            <td class="py-3.5 px-4 lg:px-5 whitespace-nowrap">
                                                <div class="font-mono font-bold text-xs text-slate-800 bg-slate-100 px-2 py-1 rounded inline-block">
                                                    <?= htmlspecialchars($o['order_no']) ?>
                                                </div>
                                                <div class="text-[11px] text-slate-400 mt-1">
                                                    <?= !empty($o['created_at']) ? date('d/m/Y H:i', strtotime($o['created_at'])) : '-' ?>
                                                </div>
                                            </td>

                                            <!-- Student Info -->
                                            <td class="py-3.5 px-4 lg:px-5">
                                                <div class="font-medium text-slate-900">
                                                    <?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name']) ?>
                                                </div>
                                                <div class="flex items-center gap-1.5 mt-0.5 flex-wrap">
                                                    <span class="font-mono text-xs text-slate-600 bg-slate-100 px-1.5 py-0.2 rounded"><?= htmlspecialchars($o['student_id']) ?></span>
                                                    <span class="text-[11px] px-1.5 py-0.2 rounded bg-amber-50 text-amber-700 border border-amber-200"><?= htmlspecialchars($o['program_type'] ?: 'ภาคปกติ') ?></span>
                                                </div>
                                                <div class="text-xs text-slate-500 mt-0.5 truncate max-w-xs" title="<?= htmlspecialchars($o['major'] ?? '') ?>">
                                                    <?= htmlspecialchars($o['major'] ?? '-') ?>
                                                </div>
                                            </td>

                                            <!-- Shirt Items -->
                                            <td class="py-3.5 px-4 lg:px-5 whitespace-nowrap">
                                                <div class="space-y-1">
                                                    <?php if ($o['polo_qty'] > 0): ?>
                                                    <div class="flex items-center gap-1.5 text-xs text-slate-700">
                                                        <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                                        <span class="font-medium">โปโล:</span>
                                                        <span class="bg-blue-50 text-blue-700 font-semibold px-1.5 py-0.2 rounded text-[11px]">Size <?= htmlspecialchars($o['polo_size']) ?></span>
                                                        <span class="text-slate-500 font-outfit">×<?= (int)$o['polo_qty'] ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                    <?php if ($o['activity_qty'] > 0): ?>
                                                    <div class="flex items-center gap-1.5 text-xs text-slate-700">
                                                        <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                                                        <span class="font-medium">กิจกรรม:</span>
                                                        <span class="bg-orange-50 text-orange-700 font-semibold px-1.5 py-0.2 rounded text-[11px]">Size <?= htmlspecialchars($o['activity_size']) ?></span>
                                                        <span class="text-slate-500 font-outfit">×<?= (int)$o['activity_qty'] ?></span>
                                                    </div>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <!-- Total Amount -->
                                            <td class="py-3.5 px-4 lg:px-5 text-right whitespace-nowrap">
                                                <div class="flex items-center justify-end gap-1.5">
                                                    <span class="font-bold font-outfit text-slate-900 text-sm sm:text-base">฿<?= number_format($o['total_amount'], 2) ?></span>
                                                    <button type="button" 
                                                        onclick="openEditAmountModal(<?= htmlspecialchars(json_encode([
                                                            'id' => (int)$o['id'],
                                                            'order_no' => $o['order_no'],
                                                            'student_id' => $o['student_id'],
                                                            'student_name' => $o['first_name'] . ' ' . $o['last_name'],
                                                            'total_amount' => (float)$o['total_amount'],
                                                            'polo_size' => $o['polo_size'] ?? 'M',
                                                            'polo_qty' => (int)$o['polo_qty'],
                                                            'activity_size' => $o['activity_size'] ?? 'M',
                                                            'activity_qty' => (int)$o['activity_qty'],
                                                            'polo_price' => $polo_unit_price,
                                                            'act_price' => $act_unit_price
                                                        ], JSON_UNESCAPED_UNICODE)) ?>)"
                                                        class="w-7 h-7 flex items-center justify-center text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded-lg transition-colors cursor-pointer"
                                                        title="แก้ไขจำนวนเงินของบิลนี้">
                                                        <i class="ph-bold ph-pencil-simple text-sm"></i>
                                                    </button>
                                                </div>
                                            </td>

                                            <!-- Status Badge -->
                                            <td class="py-3.5 px-4 lg:px-5 text-center whitespace-nowrap">
                                                <?php
                                                    switch ($o['status']) {
                                                        case 'pending_payment':
                                                            echo '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-semibold border border-amber-200"><i class="ph-bold ph-clock"></i> รอรับเงิน</span>';
                                                            break;
                                                        case 'paid':
                                                            echo '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-emerald-50 text-emerald-700 rounded-lg text-xs font-semibold border border-emerald-200"><i class="ph-bold ph-check"></i> ชำระแล้ว</span>';
                                                            break;
                                                        case 'producing':
                                                            echo '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-blue-50 text-blue-700 rounded-lg text-xs font-semibold border border-blue-200"><i class="ph-bold ph-gear"></i> กำลังผลิต</span>';
                                                            break;
                                                        case 'ready':
                                                            echo '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-purple-50 text-purple-700 rounded-lg text-xs font-semibold border border-purple-200"><i class="ph-bold ph-package"></i> พร้อมรับ</span>';
                                                            break;
                                                        case 'completed':
                                                            echo '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-semibold border border-slate-200"><i class="ph-bold ph-check-circle"></i> เสร็จสิ้น</span>';
                                                            break;
                                                        default:
                                                            echo '<span class="inline-flex items-center gap-1 px-2.5 py-1 bg-slate-100 text-slate-600 rounded-lg text-xs font-semibold border border-slate-200">' . htmlspecialchars($o['status']) . '</span>';
                                                    }
                                                ?>
                                            </td>

                                            <!-- Actions -->
                                            <td class="py-3.5 px-4 lg:px-5 text-center whitespace-nowrap">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <!-- Status Action -->
                                                    <?php if ($o['status'] === 'pending_payment'): ?>
                                                    <form method="POST" class="inline-block m-0" onsubmit="return confirmQuickPay(this, '<?= htmlspecialchars($o['order_no']) ?>', '<?= htmlspecialchars($o['student_id']) ?>')">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                        <input type="hidden" name="status" value="paid">
                                                        <button type="submit"
                                                            class="inline-flex items-center gap-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-2.5 py-1.5 rounded-lg shadow-xs transition-all"
                                                            title="ยืนยันรับเงินสด">
                                                            <i class="ph-bold ph-money"></i>
                                                            <span>รับเงิน</span>
                                                        </button>
                                                    </form>
                                                    <?php else: ?>
                                                    <form method="POST" class="inline-block m-0">
                                                        <input type="hidden" name="action" value="update_status">
                                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                        <select name="status"
                                                            data-current="<?= $o['status'] ?>"
                                                            onchange="confirmStatusChange(this, '<?= htmlspecialchars($o['order_no']) ?>')"
                                                            class="bg-white border border-slate-300 text-xs rounded-lg px-2 py-1.5 focus:ring-2 focus:ring-blue-500 focus:outline-none cursor-pointer">
                                                            <option value="pending_payment" <?= $o['status'] == 'pending_payment' ? 'selected' : '' ?>>รอรับเงิน</option>
                                                            <option value="paid" <?= $o['status'] == 'paid' ? 'selected' : '' ?>>ชำระแล้ว</option>
                                                            <option value="producing" <?= $o['status'] == 'producing' ? 'selected' : '' ?>>กำลังผลิต</option>
                                                            <option value="ready" <?= $o['status'] == 'ready' ? 'selected' : '' ?>>พร้อมรับ</option>
                                                            <option value="completed" <?= $o['status'] == 'completed' ? 'selected' : '' ?>>เสร็จสิ้น</option>
                                                        </select>
                                                    </form>
                                                    <?php endif; ?>

                                                    <!-- Edit Amount Button -->
                                                    <button type="button" 
                                                        onclick="openEditAmountModal(<?= htmlspecialchars(json_encode([
                                                            'id' => (int)$o['id'],
                                                            'order_no' => $o['order_no'],
                                                            'student_id' => $o['student_id'],
                                                            'student_name' => $o['first_name'] . ' ' . $o['last_name'],
                                                            'total_amount' => (float)$o['total_amount'],
                                                            'polo_size' => $o['polo_size'] ?? 'M',
                                                            'polo_qty' => (int)$o['polo_qty'],
                                                            'activity_size' => $o['activity_size'] ?? 'M',
                                                            'activity_qty' => (int)$o['activity_qty'],
                                                            'polo_price' => $polo_unit_price,
                                                            'act_price' => $act_unit_price
                                                        ], JSON_UNESCAPED_UNICODE)) ?>)"
                                                        class="w-8 h-8 flex items-center justify-center bg-amber-50 hover:bg-amber-600 text-amber-600 hover:text-white rounded-lg transition-all cursor-pointer"
                                                        title="แก้ไขจำนวนเงิน / บิล">
                                                        <i class="ph-bold ph-currency-circle-dollar text-base"></i>
                                                    </button>

                                                    <!-- PDF Receipt Button -->
                                                    <a href="../../shirt_order.php?student_id=<?= urlencode($o['student_id']) ?>" target="_blank" rel="noopener noreferrer"
                                                        class="w-8 h-8 flex items-center justify-center bg-blue-50 hover:bg-blue-600 text-blue-600 hover:text-white rounded-lg transition-all"
                                                        title="พิมพ์ใบสั่งจอง / ใบเสร็จ PDF">
                                                        <i class="ph-bold ph-printer text-base"></i>
                                                    </a>

                                                    <!-- Delete Button -->
                                                    <form method="POST" class="inline-block m-0" onsubmit="return confirmDeleteOrder(this, '<?= htmlspecialchars($o['student_id']) ?>', '<?= htmlspecialchars($o['order_no']) ?>')">
                                                        <input type="hidden" name="action" value="delete_order">
                                                        <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                        <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                        <button type="submit"
                                                            class="w-8 h-8 flex items-center justify-center bg-rose-50 hover:bg-rose-600 text-rose-600 hover:text-white rounded-lg transition-all"
                                                            title="ลบคำสั่งจอง">
                                                            <i class="ph-bold ph-trash text-base"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Mobile Card View (md:hidden) -->
                            <div class="md:hidden divide-y divide-slate-100">
                                <?php if (empty($orders)): ?>
                                <div class="p-8 text-center">
                                    <div class="w-12 h-12 rounded-full bg-slate-100 flex items-center justify-center text-slate-400 mx-auto mb-3">
                                        <i class="ph-bold ph-package text-2xl"></i>
                                    </div>
                                    <p class="font-medium text-slate-600">ไม่พบข้อมูลคำสั่งจองเสื้อ</p>
                                    <p class="text-xs text-slate-400 mt-1">ลองเปลี่ยนคำค้นหา หรือล้างตัวกรองสถานะ</p>
                                    <?php if ($search !== '' || $status_filter !== ''): ?>
                                    <a href="./" class="inline-block mt-3 px-3.5 py-1.5 bg-blue-50 text-blue-600 rounded-lg text-xs font-medium">ล้างตัวกรอง</a>
                                    <?php endif; ?>
                                </div>
                                <?php else: foreach ($orders as $o): ?>
                                <div class="p-4 space-y-3 bg-white">
                                    <!-- Order Header -->
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex items-center gap-2">
                                            <span class="font-mono font-bold text-xs bg-slate-100 text-slate-800 px-2 py-0.5 rounded">
                                                #<?= htmlspecialchars($o['order_no']) ?>
                                            </span>
                                            <span class="text-[11px] text-slate-400">
                                                <?= !empty($o['created_at']) ? date('d/m/Y H:i', strtotime($o['created_at'])) : '-' ?>
                                            </span>
                                        </div>
                                        <div>
                                            <?php
                                                switch ($o['status']) {
                                                    case 'pending_payment':
                                                        echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 text-amber-700 rounded-md text-[11px] font-semibold border border-amber-200"><i class="ph-bold ph-clock"></i> รอรับเงิน</span>';
                                                        break;
                                                    case 'paid':
                                                        echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-emerald-50 text-emerald-700 rounded-md text-[11px] font-semibold border border-emerald-200"><i class="ph-bold ph-check"></i> ชำระแล้ว</span>';
                                                        break;
                                                    case 'producing':
                                                        echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-blue-50 text-blue-700 rounded-md text-[11px] font-semibold border border-blue-200"><i class="ph-bold ph-gear"></i> กำลังผลิต</span>';
                                                        break;
                                                    case 'ready':
                                                        echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-purple-50 text-purple-700 rounded-md text-[11px] font-semibold border border-purple-200"><i class="ph-bold ph-package"></i> พร้อมรับ</span>';
                                                        break;
                                                    case 'completed':
                                                        echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-700 rounded-md text-[11px] font-semibold border border-slate-200"><i class="ph-bold ph-check-circle"></i> เสร็จสิ้น</span>';
                                                        break;
                                                    default:
                                                        echo '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-slate-100 text-slate-600 rounded-md text-[11px] font-semibold border border-slate-200">' . htmlspecialchars($o['status']) . '</span>';
                                                }
                                            ?>
                                        </div>
                                    </div>

                                    <!-- Student Information -->
                                    <div class="bg-slate-50/70 p-3 rounded-xl border border-slate-100 space-y-1">
                                        <div class="font-medium text-slate-900 text-sm">
                                            <?= htmlspecialchars($o['first_name'] . ' ' . $o['last_name']) ?>
                                        </div>
                                        <div class="flex items-center gap-1.5 flex-wrap text-xs">
                                            <span class="font-mono text-slate-600 font-medium"><?= htmlspecialchars($o['student_id']) ?></span>
                                            <span class="text-slate-300">•</span>
                                            <span class="text-slate-600"><?= htmlspecialchars($o['major'] ?? '-') ?></span>
                                            <span class="px-1.5 py-0.2 rounded text-[10px] bg-amber-50 text-amber-700 border border-amber-200"><?= htmlspecialchars($o['program_type'] ?: 'ภาคปกติ') ?></span>
                                        </div>
                                    </div>

                                    <!-- Shirt Items Breakdown -->
                                    <div class="space-y-1.5">
                                        <?php if ($o['polo_qty'] > 0): ?>
                                        <div class="flex items-center justify-between text-xs bg-blue-50/50 border border-blue-100 px-3 py-1.5 rounded-lg">
                                            <div class="flex items-center gap-1.5 text-blue-900 font-medium">
                                                <i class="ph-bold ph-t-shirt text-blue-600"></i>
                                                <span>เสื้อโปโลคณะ</span>
                                                <span class="bg-blue-100 text-blue-800 font-bold px-1.5 py-0.2 rounded text-[10px]">Size <?= htmlspecialchars($o['polo_size']) ?></span>
                                            </div>
                                            <span class="font-outfit font-bold text-blue-800">×<?= (int)$o['polo_qty'] ?> ตัว</span>
                                        </div>
                                        <?php endif; ?>

                                        <?php if ($o['activity_qty'] > 0): ?>
                                        <div class="flex items-center justify-between text-xs bg-orange-50/50 border border-orange-100 px-3 py-1.5 rounded-lg">
                                            <div class="flex items-center gap-1.5 text-orange-900 font-medium">
                                                <i class="ph-bold ph-t-shirt text-orange-600"></i>
                                                <span>เสื้อกิจกรรมคณะ</span>
                                                <span class="bg-orange-100 text-orange-800 font-bold px-1.5 py-0.2 rounded text-[10px]">Size <?= htmlspecialchars($o['activity_size']) ?></span>
                                            </div>
                                            <span class="font-outfit font-bold text-orange-800">×<?= (int)$o['activity_qty'] ?> ตัว</span>
                                        </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Total & Actions -->
                                    <div class="pt-2 border-t border-slate-100 flex items-center justify-between gap-2">
                                        <div>
                                            <span class="text-[11px] text-slate-400 block">ยอดสุทธิ</span>
                                            <div class="flex items-center gap-1.5">
                                                <span class="font-bold font-outfit text-base text-slate-900">฿<?= number_format($o['total_amount'], 2) ?></span>
                                                <button type="button" 
                                                    onclick="openEditAmountModal(<?= htmlspecialchars(json_encode([
                                                        'id' => (int)$o['id'],
                                                        'order_no' => $o['order_no'],
                                                        'student_id' => $o['student_id'],
                                                        'student_name' => $o['first_name'] . ' ' . $o['last_name'],
                                                        'total_amount' => (float)$o['total_amount'],
                                                        'polo_size' => $o['polo_size'] ?? 'M',
                                                        'polo_qty' => (int)$o['polo_qty'],
                                                        'activity_size' => $o['activity_size'] ?? 'M',
                                                        'activity_qty' => (int)$o['activity_qty'],
                                                        'polo_price' => $polo_unit_price,
                                                        'act_price' => $act_unit_price
                                                    ], JSON_UNESCAPED_UNICODE)) ?>)"
                                                    class="p-1 text-slate-400 hover:text-amber-600 hover:bg-amber-50 rounded transition-colors"
                                                    title="แก้ไขจำนวนเงิน">
                                                    <i class="ph-bold ph-pencil-simple text-xs"></i>
                                                </button>
                                            </div>
                                        </div>

                                        <div class="flex items-center gap-1.5">
                                            <!-- Edit Amount Button -->
                                            <button type="button" 
                                                onclick="openEditAmountModal(<?= htmlspecialchars(json_encode([
                                                    'id' => (int)$o['id'],
                                                    'order_no' => $o['order_no'],
                                                    'student_id' => $o['student_id'],
                                                    'student_name' => $o['first_name'] . ' ' . $o['last_name'],
                                                    'total_amount' => (float)$o['total_amount'],
                                                    'polo_size' => $o['polo_size'] ?? 'M',
                                                    'polo_qty' => (int)$o['polo_qty'],
                                                    'activity_size' => $o['activity_size'] ?? 'M',
                                                    'activity_qty' => (int)$o['activity_qty'],
                                                    'polo_price' => $polo_unit_price,
                                                    'act_price' => $act_unit_price
                                                ], JSON_UNESCAPED_UNICODE)) ?>)"
                                                class="w-8 h-8 flex items-center justify-center bg-amber-50 text-amber-600 hover:bg-amber-600 hover:text-white rounded-lg transition-all"
                                                title="แก้ไขจำนวนเงิน">
                                                <i class="ph-bold ph-currency-circle-dollar text-base"></i>
                                            </button>
                                            <?php if ($o['status'] === 'pending_payment'): ?>
                                            <form method="POST" class="inline-block m-0" onsubmit="return confirmQuickPay(this, '<?= htmlspecialchars($o['order_no']) ?>', '<?= htmlspecialchars($o['student_id']) ?>')">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                <input type="hidden" name="status" value="paid">
                                                <button type="submit" class="inline-flex items-center gap-1 bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-medium px-2.5 py-1.5 rounded-lg shadow-xs">
                                                    <i class="ph-bold ph-money"></i> รับเงิน
                                                </button>
                                            </form>
                                            <?php else: ?>
                                            <form method="POST" class="inline-block m-0">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                <select name="status"
                                                    data-current="<?= $o['status'] ?>"
                                                    onchange="confirmStatusChange(this, '<?= htmlspecialchars($o['order_no']) ?>')"
                                                    class="bg-white border border-slate-300 text-xs rounded-lg px-2 py-1.5 focus:ring-2 focus:ring-blue-500">
                                                    <option value="pending_payment" <?= $o['status'] == 'pending_payment' ? 'selected' : '' ?>>รอรับเงิน</option>
                                                    <option value="paid" <?= $o['status'] == 'paid' ? 'selected' : '' ?>>ชำระแล้ว</option>
                                                    <option value="producing" <?= $o['status'] == 'producing' ? 'selected' : '' ?>>กำลังผลิต</option>
                                                    <option value="ready" <?= $o['status'] == 'ready' ? 'selected' : '' ?>>พร้อมรับ</option>
                                                    <option value="completed" <?= $o['status'] == 'completed' ? 'selected' : '' ?>>เสร็จสิ้น</option>
                                                </select>
                                            </form>
                                            <?php endif; ?>

                                            <a href="../../shirt_order.php?student_id=<?= urlencode($o['student_id']) ?>" target="_blank" rel="noopener noreferrer"
                                                class="w-8 h-8 flex items-center justify-center bg-blue-50 text-blue-600 rounded-lg hover:bg-blue-600 hover:text-white transition-all"
                                                title="ใบเสร็จ PDF">
                                                <i class="ph-bold ph-printer"></i>
                                            </a>

                                            <form method="POST" class="inline-block m-0" onsubmit="return confirmDeleteOrder(this, '<?= htmlspecialchars($o['student_id']) ?>', '<?= htmlspecialchars($o['order_no']) ?>')">
                                                <input type="hidden" name="action" value="delete_order">
                                                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                                                <input type="hidden" name="order_id" value="<?= $o['id'] ?>">
                                                <button type="submit" class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-600 rounded-lg hover:bg-rose-600 hover:text-white transition-all" title="ลบคำสั่งจอง">
                                                    <i class="ph-bold ph-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Summaries Sidebar (Stacked on mobile/tablet, right-side on lg+) -->
                    <div class="lg:col-span-4 space-y-6">

                        <!-- Size Summary Card (Manufacturing) -->
                        <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
                            <div class="bg-gradient-to-r from-blue-500/10 to-indigo-500/10 border-b border-blue-100 p-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="font-bold text-slate-800 text-sm sm:text-base flex items-center gap-2">
                                        <i class="ph-bold ph-list-numbers text-blue-600 text-lg"></i>
                                        <span>สรุปยอดผลิต (ตามไซส์)</span>
                                    </h3>
                                    <span class="text-[10px] bg-blue-100 text-blue-700 px-2 py-0.5 rounded-full font-medium">ไม่รวมยกเลิก</span>
                                </div>
                                <div class="text-xs text-slate-500 mt-1">ยอดรวมจำนวนเสื้อสำหรับส่งโรงงานผลิต</div>
                            </div>

                            <div class="p-4 space-y-5">
                                <?php
                                    $total_polo_qty = array_sum(array_column($polo_sizes, 'qty'));
                                    $total_act_qty = array_sum(array_column($act_sizes, 'qty'));
                                    $grand_total_shirts = $total_polo_qty + $total_act_qty;
                                ?>

                                <!-- Total Shirts Badge -->
                                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200/80 flex items-center justify-between">
                                    <span class="text-xs font-medium text-slate-600">ยอดรวมเสื้อทั้งหมด</span>
                                    <span class="font-outfit font-bold text-base text-blue-600"><?= number_format($grand_total_shirts) ?> <span class="text-xs font-normal text-slate-500">ตัว</span></span>
                                </div>

                                <!-- 1. Polo Shirts -->
                                <div>
                                    <div class="flex items-center justify-between mb-2 pb-1 border-b border-slate-100">
                                        <div class="text-xs font-bold text-blue-800 flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-blue-500"></span>
                                            <span>1. เสื้อโปโลคณะ</span>
                                        </div>
                                        <span class="text-[11px] font-outfit text-slate-500 font-semibold"><?= number_format($total_polo_qty) ?> ตัว</span>
                                    </div>

                                    <?php if (empty($polo_sizes)): ?>
                                        <div class="text-xs text-slate-400 italic text-center py-2">ยังไม่มียอดสั่ง</div>
                                    <?php else: ?>
                                        <div class="grid grid-cols-2 gap-2">
                                            <?php foreach ($polo_sizes as $sz): ?>
                                            <div class="flex items-center justify-between bg-blue-50/40 border border-blue-100/60 rounded-lg px-2.5 py-1.5 text-xs">
                                                <span class="font-semibold text-slate-700">Size <?= htmlspecialchars($sz['polo_size']) ?></span>
                                                <span class="font-outfit font-bold text-blue-700"><?= number_format($sz['qty']) ?> <span class="text-[10px] font-normal text-slate-400">ตัว</span></span>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- 2. Activity Shirts -->
                                <div>
                                    <div class="flex items-center justify-between mb-2 pb-1 border-b border-slate-100">
                                        <div class="text-xs font-bold text-orange-800 flex items-center gap-1.5">
                                            <span class="w-2 h-2 rounded-full bg-orange-500"></span>
                                            <span>2. เสื้อกิจกรรมคณะ</span>
                                        </div>
                                        <span class="text-[11px] font-outfit text-slate-500 font-semibold"><?= number_format($total_act_qty) ?> ตัว</span>
                                    </div>

                                    <?php if (empty($act_sizes)): ?>
                                        <div class="text-xs text-slate-400 italic text-center py-2">ยังไม่มียอดสั่ง</div>
                                    <?php else: ?>
                                        <div class="grid grid-cols-2 gap-2">
                                            <?php foreach ($act_sizes as $sz): ?>
                                            <div class="flex items-center justify-between bg-orange-50/40 border border-orange-100/60 rounded-lg px-2.5 py-1.5 text-xs">
                                                <span class="font-semibold text-slate-700">Size <?= htmlspecialchars($sz['activity_size']) ?></span>
                                                <span class="font-outfit font-bold text-orange-700"><?= number_format($sz['qty']) ?> <span class="text-[10px] font-normal text-slate-400">ตัว</span></span>
                                            </div>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Major Summary Card -->
                        <div class="bg-white rounded-2xl shadow-xs border border-slate-200 overflow-hidden">
                            <div class="bg-gradient-to-r from-amber-500/10 to-orange-500/10 border-b border-amber-100 p-4">
                                <div class="flex items-center justify-between">
                                    <h3 class="font-bold text-slate-800 text-sm sm:text-base flex items-center gap-2">
                                        <i class="ph-bold ph-users-three text-amber-600 text-lg"></i>
                                        <span>สรุปยอดจอง (แยกตามสาขา)</span>
                                    </h3>
                                    <span class="text-[10px] bg-amber-100 text-amber-800 px-2 py-0.5 rounded-full font-medium">ไม่รวมยกเลิก</span>
                                </div>
                                <div class="text-xs text-slate-500 mt-1">แบ่งตามประเภทหลักสูตรและสาขาวิชา</div>
                            </div>

                            <div class="p-4 max-h-[420px] overflow-y-auto custom-scrollbar space-y-4">
                                <?php
                                $current_type = '';
                                if (empty($major_summary)): ?>
                                    <div class="text-xs text-slate-400 italic text-center py-6">ยังไม่มียอดสั่งจอง</div>
                                <?php else:
                                    foreach ($major_summary as $ms):
                                        if ($current_type !== $ms['program_type']):
                                            $current_type = $ms['program_type'];
                                ?>
                                    <div class="text-xs font-bold text-amber-900 bg-amber-50/80 px-2.5 py-1 rounded-lg mt-3 first:mt-0 border border-amber-200/70 flex items-center justify-between">
                                        <span><?= htmlspecialchars($current_type) ?></span>
                                        <i class="ph-bold ph-graduation-cap text-amber-600"></i>
                                    </div>
                                <?php endif; ?>

                                    <div class="pl-2 border-l-2 border-slate-200 py-0.5">
                                        <div class="text-xs font-medium text-slate-800 mb-1 truncate" title="<?= htmlspecialchars($ms['major'] ?: 'ไม่ระบุ') ?>">
                                            <?= htmlspecialchars($ms['major'] ?: 'ไม่ระบุสาขา') ?>
                                        </div>
                                        <div class="flex items-center justify-between text-[11px] text-slate-500 bg-slate-50 px-2 py-1 rounded">
                                            <span>โปโล: <strong class="text-blue-700 font-outfit"><?= (int)$ms['total_polo'] ?></strong> ตัว</span>
                                            <span>กิจกรรม: <strong class="text-orange-700 font-outfit"><?= (int)$ms['total_activity'] ?></strong> ตัว</span>
                                        </div>
                                    </div>
                                <?php endforeach; endif; ?>
                            </div>
                        </div>

                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Scripts -->
    <script>
        // Toggle Shop Confirmation
        function confirmToggleShop(checkbox) {
            const willOpen = checkbox.checked;
            Swal.fire({
                title: willOpen ? 'เปิดรับจองเสื้อ?' : 'ปิดระบบรับจองเสื้อ?',
                text: willOpen ? 'นักศึกษาจะสามารถสั่งจองเสื้อผ่านระบบได้ตามปกติ' : 'นักศึกษาจะไม่สามารถทำรายการสั่งจองเสื้อใหม่ได้ชั่วคราว',
                icon: willOpen ? 'question' : 'warning',
                showCancelButton: true,
                confirmButtonColor: willOpen ? '#10b981' : '#f43f5e',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: willOpen ? 'ใช่, เปิดรับจอง' : 'ใช่, ปิดรับจอง',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl font-sans',
                    confirmButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium',
                    cancelButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    document.getElementById('form-toggle-shop').submit();
                } else {
                    checkbox.checked = !willOpen;
                }
            });
        }

        // Quick Pay Confirmation
        function confirmQuickPay(form, orderNo, studentId) {
            Swal.fire({
                title: 'ยืนยันการรับเงิน?',
                html: `ต้องการเปลี่ยนสถานะคำสั่งจอง <b>#${orderNo}</b> ของนักศึกษารหัส <b>${studentId}</b> เป็น <b>"ชำระแล้ว"</b> ใช่หรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#059669',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, บันทึกรับเงิน',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl font-sans',
                    confirmButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium',
                    cancelButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }

        // Status Change Confirmation
        function confirmStatusChange(selectElement, orderNo) {
            const newStatusText = selectElement.options[selectElement.selectedIndex].text;
            const currentStatus = selectElement.getAttribute('data-current');

            Swal.fire({
                title: 'ยืนยันการเปลี่ยนสถานะ?',
                html: `ต้องการเปลี่ยนสถานะคำสั่งซื้อ <b>#${orderNo}</b> เป็น <b>"${newStatusText}"</b> ใช่หรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ยืนยันเปลี่ยนสถานะ',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl font-sans',
                    confirmButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium',
                    cancelButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    selectElement.form.submit();
                } else {
                    selectElement.value = currentStatus;
                }
            });
        }

        // Delete Order Confirmation
        function confirmDeleteOrder(form, studentId, orderNo) {
            Swal.fire({
                title: 'ยืนยันการลบคำสั่งจอง?',
                html: `คุณกำลังจะลบคำสั่งจอง <b>#${orderNo}</b> ของรหัส <b>${studentId}</b><br><span class="text-xs text-rose-500 font-medium">ข้อมูลคำสั่งซื้อและประวัติจะหายไปอย่างถาวร!</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบคำสั่งจอง',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl font-sans',
                    confirmButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium',
                    cancelButton: 'rounded-xl text-xs sm:text-sm px-4 py-2 font-medium'
                }
            }).then((result) => {
                if (result.isConfirmed) {
                    form.submit();
                }
            });
            return false;
        }
    </script>

    <!-- ======================================================== -->
    <!-- MODAL: SETTINGS FOR SHIRT SHOWCASE & IMAGES (ADMIN)      -->
    <!-- ======================================================== -->
    <div id="showcaseSettingsModal" class="fixed inset-0 hidden items-center justify-center p-4 sm:p-6" style="z-index: 9999;" role="dialog" aria-modal="true">
        <div onclick="closeShowcaseSettingsModal()" class="fixed inset-0 bg-slate-900/75 transition-opacity" style="z-index: 9995;"></div>

        <div class="relative w-full max-w-3xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]" style="z-index: 10000;">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-bold ph-t-shirt"></i>
                    </div>
                    <div>
                        <h3 class="text-base sm:text-lg font-black text-slate-800 leading-tight">ตั้งค่าแบบเสื้อ & รูปภาพสินค้าจริง</h3>
                        <p class="text-xs text-slate-400">อัปโหลดภาพแบบเสื้อจริง (หน้า/หลัง/ดีเทล) และปรับราคาต่อตัว</p>
                    </div>
                </div>
                <button type="button" onclick="closeShowcaseSettingsModal()" class="w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-500 hover:bg-slate-100 flex items-center justify-center transition-all cursor-pointer">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Tab Switcher -->
            <div class="flex border-b border-slate-200 px-6 pt-3 bg-white shrink-0">
                <button type="button" onclick="switchShowcaseTab('polo')" id="tab_btn_polo" class="px-5 py-2.5 font-bold text-xs sm:text-sm border-b-2 border-orange-500 text-orange-600 flex items-center gap-2 cursor-pointer transition-colors">
                    <i class="ph-bold ph-t-shirt"></i>
                    <span>1. เสื้อโปโลคณะ</span>
                </button>
                <button type="button" onclick="switchShowcaseTab('activity')" id="tab_btn_activity" class="px-5 py-2.5 font-bold text-xs sm:text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 cursor-pointer transition-colors">
                    <i class="ph-bold ph-palette"></i>
                    <span>2. เสื้อกิจกรรม</span>
                </button>
            </div>

            <!-- Form Body -->
            <form action="./" method="POST" enctype="multipart/form-data" class="flex-1 overflow-y-auto p-6 space-y-6">
                <input type="hidden" name="action" value="save_showcase">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">

                <!-- TAB CONTENT 1: POLO -->
                <div id="tab_content_polo" class="space-y-5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ชื่อรายการเสื้อโปโล</label>
                            <input type="text" name="polo_name" value="<?= htmlspecialchars($shirtShowcase['polo']['name'] ?? '1. โปโลคณะ') ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-orange-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ราคาต่อตัว (บาท)</label>
                            <input type="number" step="0.5" name="polo_price" value="<?= htmlspecialchars($shirtShowcase['polo']['price'] ?? '250') ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-orange-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">คำอธิบายคุณสมบัติเนื้อผ้า & การตัดเย็บ</label>
                        <input type="text" name="polo_desc" value="<?= htmlspecialchars($shirtShowcase['polo']['desc'] ?? 'ผ้า Micro Polyester Dry-Tech นุ่ม เบา ระบายอากาศดีเยี่ยม') ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-orange-500">
                    </div>

                    <!-- Current Uploaded Photos -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">รูปภาพสินค้าจริงที่กำลังแสดง (Current Photos)</label>
                        <?php if (!empty($shirtShowcase['polo']['images'])): ?>
                            <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                                <?php foreach ($shirtShowcase['polo']['images'] as $img): ?>
                                    <div class="relative group border border-slate-200 rounded-2xl p-1 bg-white overflow-hidden shadow-2xs">
                                        <img src="../../<?= htmlspecialchars($img) ?>" class="w-full h-28 object-contain rounded-xl">
                                        <label class="absolute inset-0 bg-rose-900/80 text-white flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer p-2 text-center">
                                            <input type="checkbox" name="remove_images[polo][]" value="<?= htmlspecialchars($img) ?>" class="w-4 h-4 text-rose-600 rounded mb-1">
                                            <span class="text-[11px] font-bold">เลือกเพื่อลบ</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5">* เอาเมาส์ชี้ที่รูปแล้วติ๊กถูกเพื่อลบรูปที่ไม่ต้องการ</p>
                        <?php else: ?>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                                ยังไม่มีการอัปโหลดรูปภาพเสื้อโปโล (ระบบจะแสดงผลโมเดล 360° อัตโนมัติ)
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Upload New Photos -->
                    <div class="p-4 rounded-2xl bg-orange-50/50 border border-orange-200">
                        <label class="block text-xs font-bold text-orange-950 mb-1">อัปโหลดรูปภาพใหม่ (เลือกได้หลายรูป: หน้าตรง, ด้านหลัง, ซูมลายปัก)</label>
                        <input type="file" name="polo_images[]" multiple accept="image/png, image/jpeg, image/webp" class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-orange-500 file:text-white hover:file:bg-orange-600 file:cursor-pointer">
                        <p class="text-[11px] text-orange-700 mt-1.5">รองรับไฟล์ JPG, PNG, WEBP แนะนำขนาด 800x800px ขึ้นไป เพื่อความคมชัด</p>
                    </div>
                </div>

                <!-- TAB CONTENT 2: ACTIVITY -->
                <div id="tab_content_activity" class="space-y-5 hidden">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ชื่อรายการเสื้อกิจกรรม</label>
                            <input type="text" name="activity_name" value="<?= htmlspecialchars($shirtShowcase['activity']['name'] ?? '2. เสื้อกิจกรรม') ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-amber-500">
                        </div>
                        <div>
                            <label class="block text-xs font-bold text-slate-700 mb-1">ราคาต่อตัว (บาท)</label>
                            <input type="number" step="0.5" name="activity_price" value="<?= htmlspecialchars($shirtShowcase['activity']['price'] ?? '250') ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-amber-500">
                        </div>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">คำอธิบายคุณสมบัติเนื้อผ้า & การตัดเย็บ</label>
                        <input type="text" name="activity_desc" value="<?= htmlspecialchars($shirtShowcase['activity']['desc'] ?? 'ผ้า Cotton Comb สัมผัสนุ่ม ไม่ระคายเคือง สกรีนคมชัด') ?>" class="w-full px-3.5 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-800 focus:outline-none focus:border-amber-500">
                    </div>

                    <!-- Current Uploaded Photos -->
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-2">รูปภาพสินค้าจริงที่กำลังแสดง (Current Photos)</label>
                        <?php if (!empty($shirtShowcase['activity']['images'])): ?>
                            <div class="grid grid-cols-3 sm:grid-cols-4 gap-3">
                                <?php foreach ($shirtShowcase['activity']['images'] as $img): ?>
                                    <div class="relative group border border-slate-200 rounded-2xl p-1 bg-white overflow-hidden shadow-2xs">
                                        <img src="../../<?= htmlspecialchars($img) ?>" class="w-full h-28 object-contain rounded-xl">
                                        <label class="absolute inset-0 bg-rose-900/80 text-white flex flex-col items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity cursor-pointer p-2 text-center">
                                            <input type="checkbox" name="remove_images[activity][]" value="<?= htmlspecialchars($img) ?>" class="w-4 h-4 text-rose-600 rounded mb-1">
                                            <span class="text-[11px] font-bold">เลือกเพื่อลบ</span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <p class="text-[11px] text-slate-400 mt-1.5">* เอาเมาส์ชี้ที่รูปแล้วติ๊กถูกเพื่อลบรูปที่ไม่ต้องการ</p>
                        <?php else: ?>
                            <div class="p-4 rounded-2xl bg-slate-50 border border-dashed border-slate-200 text-center text-xs text-slate-400">
                                ยังไม่มีการอัปโหลดรูปภาพเสื้อกิจกรรม (ระบบจะแสดงผลโมเดล 360° อัตโนมัติ)
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Upload New Photos -->
                    <div class="p-4 rounded-2xl bg-amber-50/50 border border-amber-200">
                        <label class="block text-xs font-bold text-amber-950 mb-1">อัปโหลดรูปภาพใหม่ (เลือกได้หลายรูป: หน้าตรง, ด้านหลัง, ลายสกรีน)</label>
                        <input type="file" name="activity_images[]" multiple accept="image/png, image/jpeg, image/webp" class="block w-full text-xs text-slate-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-amber-500 file:text-white hover:file:bg-amber-600 file:cursor-pointer">
                        <p class="text-[11px] text-amber-700 mt-1.5">รองรับไฟล์ JPG, PNG, WEBP แนะนำขนาด 800x800px ขึ้นไป เพื่อความคมชัด</p>
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeShowcaseSettingsModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer">
                        ยกเลิก
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-slate-900 hover:bg-black text-white rounded-xl text-xs sm:text-sm font-bold shadow-md transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                        <i class="ph-bold ph-floppy-disk text-base text-emerald-400"></i>
                        <span>บันทึกการตั้งค่า</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ======================================================== -->
    <!-- MODAL: EDIT ORDER AMOUNT & ITEMS (CONNECTED TO RECEIPT)  -->
    <!-- ======================================================== -->
    <div id="editAmountModal" class="fixed inset-0 hidden items-center justify-center p-4 sm:p-6" style="z-index: 9999;" role="dialog" aria-modal="true">
        <div onclick="closeEditAmountModal()" class="fixed inset-0 bg-slate-900/75 transition-opacity" style="z-index: 9995;"></div>

        <div class="relative w-full max-w-lg bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]" style="z-index: 10000;">
            <!-- Modal Header -->
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50 shrink-0">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-amber-100 text-amber-700 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-bold ph-currency-circle-dollar"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-slate-800 text-base sm:text-lg">แก้ไขจำนวนเงินของบิล</h3>
                        <p class="text-xs text-slate-500">ปรับปรุงยอดเงินที่เรียกเก็บ พร้อมเชื่อมโยงกับใบเสร็จ (PDF) ทันที</p>
                    </div>
                </div>
                <button type="button" onclick="closeEditAmountModal()" class="w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-500 hover:bg-slate-100 flex items-center justify-center transition-all cursor-pointer">
                    <i class="ph-bold ph-x text-base"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <form method="POST" id="form-edit-amount" class="p-6 overflow-y-auto space-y-4">
                <input type="hidden" name="action" value="update_order_amount">
                <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                <input type="hidden" name="order_id" id="edit_modal_order_id" value="">

                <!-- Order Info Card -->
                <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200/80 space-y-2">
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500 font-medium">หมายเลขบิล</span>
                        <span class="font-mono font-bold text-xs text-slate-800 bg-white border border-slate-200 px-2 py-0.5 rounded" id="edit_modal_order_no">ORD-XX-XXXX</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-xs text-slate-500 font-medium">นักศึกษา</span>
                        <span class="font-bold text-xs text-slate-800 text-right truncate max-w-[200px]" id="edit_modal_student">-</span>
                    </div>
                    <div class="pt-2 border-t border-slate-200/60 flex items-center justify-between text-xs">
                        <span class="text-slate-500 font-medium">ยอดคำนวณมาตรฐาน (ตามแบบ)</span>
                        <span class="font-bold font-outfit text-slate-700" id="edit_modal_std_calc">฿0.00</span>
                    </div>
                </div>

                <!-- Main Amount Field -->
                <div>
                    <label class="block text-xs sm:text-sm font-bold text-slate-800 mb-1.5">
                        จำนวนเงินที่ต้องการเรียกเก็บ (บาท) <span class="text-rose-500">*</span>
                    </label>
                    <div class="relative">
                        <span class="absolute left-4 top-1/2 -translate-y-1/2 font-bold text-slate-400 text-lg">฿</span>
                        <input type="number" step="0.01" min="0" max="999999" name="total_amount" id="edit_modal_amount_input" required
                            class="w-full pl-9 pr-4 py-3 bg-white border-2 border-slate-200 focus:border-amber-500 rounded-xl text-xl font-bold font-outfit text-slate-900 focus:outline-none focus:ring-4 focus:ring-amber-500/10 transition-all">
                    </div>
                    <div class="flex items-center justify-between mt-2 flex-wrap gap-2">
                        <button type="button" onclick="setStandardAmountToInput()" class="text-xs text-blue-600 hover:text-blue-800 bg-blue-50 hover:bg-blue-100 px-2.5 py-1 rounded-lg font-semibold transition-colors inline-flex items-center gap-1 cursor-pointer">
                            <i class="ph-bold ph-arrow-counter-clockwise"></i> ใช้อัตราคำนวณมาตรฐาน (<span id="edit_modal_std_btn_amount">฿0.00</span>)
                        </button>
                        <span class="text-[11px] text-slate-400 font-mono" id="edit_modal_diff_text"></span>
                    </div>
                </div>

                <!-- Optional Order Items Adjustment (Accordion) -->
                <div class="border border-slate-200 rounded-2xl p-4 bg-slate-50/50">
                    <button type="button" onclick="toggleEditItemsSection()" class="w-full flex items-center justify-between text-left text-xs font-bold text-slate-700 hover:text-slate-900 cursor-pointer">
                        <span class="flex items-center gap-1.5">
                            <i class="ph-bold ph-t-shirt text-slate-500"></i> ปรับแก้ไซส์หรือจำนวนเสื้อ (ถ้ามี)
                        </span>
                        <i class="ph-bold ph-caret-down text-slate-400 transition-transform" id="edit_items_caret"></i>
                    </button>
                    <div id="edit_items_section" class="hidden mt-3 pt-3 border-t border-slate-200/80 space-y-3">
                        <!-- Polo -->
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">ไซส์เสื้อโปโล</label>
                                <select name="polo_size" id="edit_polo_size" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-medium focus:ring-2 focus:ring-blue-500">
                                    <option value="ไม่รับ">ไม่รับ</option>
                                    <option value="SS">SS</option>
                                    <option value="S">S</option>
                                    <option value="M">M</option>
                                    <option value="L">L</option>
                                    <option value="XL">XL</option>
                                    <option value="2XL">2XL</option>
                                    <option value="3XL">3XL</option>
                                    <option value="4XL">4XL</option>
                                    <option value="5XL">5XL</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">จำนวนโปโล (ตัว)</label>
                                <input type="number" min="0" max="99" name="polo_qty" id="edit_polo_qty" oninput="recalcStandardTotal()"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>

                        <!-- Activity -->
                        <div class="grid grid-cols-2 gap-2 text-xs">
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">ไซส์เสื้อกิจกรรม</label>
                                <select name="activity_size" id="edit_activity_size" class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-medium focus:ring-2 focus:ring-blue-500">
                                    <option value="ไม่รับ">ไม่รับ</option>
                                    <option value="SS">SS</option>
                                    <option value="S">S</option>
                                    <option value="M">M</option>
                                    <option value="L">L</option>
                                    <option value="XL">XL</option>
                                    <option value="2XL">2XL</option>
                                    <option value="3XL">3XL</option>
                                    <option value="4XL">4XL</option>
                                    <option value="5XL">5XL</option>
                                </select>
                            </div>
                            <div>
                                <label class="block text-[11px] font-semibold text-slate-600 mb-1">จำนวนกิจกรรม (ตัว)</label>
                                <input type="number" min="0" max="99" name="activity_qty" id="edit_activity_qty" oninput="recalcStandardTotal()"
                                    class="w-full bg-white border border-slate-200 rounded-lg px-2.5 py-1.5 text-xs font-bold text-slate-800 focus:ring-2 focus:ring-blue-500">
                            </div>
                        </div>

                        <div class="text-[11px] text-slate-500 bg-white p-2 rounded-lg border border-slate-100 flex items-center justify-between">
                            <span>ราคา: โปโล ฿<?= number_format($polo_unit_price) ?> / กิจกรรม ฿<?= number_format($act_unit_price) ?></span>
                            <button type="button" onclick="applyRecalculatedAmount()" class="text-blue-600 font-bold hover:underline cursor-pointer">นำยอดคำนวณมาใส่</button>
                        </div>
                    </div>
                </div>

                <!-- Info Notice -->
                <div class="p-3.5 bg-blue-50 border border-blue-200/70 rounded-2xl text-xs text-blue-900 flex items-start gap-2.5">
                    <i class="ph-fill ph-receipt text-lg shrink-0 text-blue-600 mt-0.5"></i>
                    <div>
                        <strong class="font-bold">เชื่อมต่อกับบิลและใบเสร็จอัตโนมัติ:</strong> ยอดเงินที่บันทึกจะแสดงในหน้ารายการ, หน้าสแกนบาร์โค้ด, และใน <strong>ใบเสร็จรับเงิน (บิล PDF)</strong> ทั้ง 2 สำเนา (Original/Copy) พร้อมแปลงเป็นตัวอักษรภาษาไทยโดยอัตโนมัติ
                    </div>
                </div>

                <!-- Modal Actions -->
                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-3">
                    <button type="button" onclick="closeEditAmountModal()" class="px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs sm:text-sm font-bold transition-all cursor-pointer">
                        ยกเลิก
                    </button>
                    <button type="submit" class="px-6 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs sm:text-sm font-bold shadow-md transition-all active:scale-95 flex items-center gap-1.5 cursor-pointer">
                        <i class="ph-bold ph-floppy-disk text-base"></i>
                        <span>บันทึกจำนวนเงิน</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentEditOrder = null;

        function openEditAmountModal(order) {
            currentEditOrder = order;
            document.getElementById('edit_modal_order_id').value = order.id;
            document.getElementById('edit_modal_order_no').innerText = order.order_no;
            document.getElementById('edit_modal_student').innerText = (order.student_name || '') + ' (' + order.student_id + ')';
            
            // Items
            document.getElementById('edit_polo_size').value = order.polo_size || 'M';
            document.getElementById('edit_polo_qty').value = Number(order.polo_qty || 0);
            document.getElementById('edit_activity_size').value = order.activity_size || 'M';
            document.getElementById('edit_activity_qty').value = Number(order.activity_qty || 0);
            
            // Calculate standard total
            recalcStandardTotal();
            
            // Set current amount in input
            const curAmount = Number(order.total_amount || 0);
            document.getElementById('edit_modal_amount_input').value = curAmount.toFixed(2);
            
            updateDiffText();
            
            const m = document.getElementById('editAmountModal');
            if (m) {
                m.classList.remove('hidden');
                m.classList.add('flex');
            }
        }

        function closeEditAmountModal() {
            const m = document.getElementById('editAmountModal');
            if (m) {
                m.classList.add('hidden');
                m.classList.remove('flex');
            }
        }

        function toggleEditItemsSection() {
            const sec = document.getElementById('edit_items_section');
            const caret = document.getElementById('edit_items_caret');
            if (sec.classList.contains('hidden')) {
                sec.classList.remove('hidden');
                caret.classList.add('rotate-180');
            } else {
                sec.classList.add('hidden');
                caret.classList.remove('rotate-180');
            }
        }

        function recalcStandardTotal() {
            if (!currentEditOrder) return 0;
            const poloPrice = Number(currentEditOrder.polo_price || 250);
            const actPrice = Number(currentEditOrder.act_price || 250);
            const poloQty = Number(document.getElementById('edit_polo_qty').value || 0);
            const actQty = Number(document.getElementById('edit_activity_qty').value || 0);
            const stdTotal = (poloQty * poloPrice) + (actQty * actPrice);
            
            document.getElementById('edit_modal_std_calc').innerText = '฿' + stdTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            document.getElementById('edit_modal_std_btn_amount').innerText = '฿' + stdTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            updateDiffText();
            return stdTotal;
        }

        function setStandardAmountToInput() {
            const std = recalcStandardTotal();
            document.getElementById('edit_modal_amount_input').value = std.toFixed(2);
            updateDiffText();
        }

        function applyRecalculatedAmount() {
            setStandardAmountToInput();
        }

        function updateDiffText() {
            if (!currentEditOrder) return;
            const poloPrice = Number(currentEditOrder.polo_price || 250);
            const actPrice = Number(currentEditOrder.act_price || 250);
            const poloQty = Number(document.getElementById('edit_polo_qty').value || 0);
            const actQty = Number(document.getElementById('edit_activity_qty').value || 0);
            const stdTotal = (poloQty * poloPrice) + (actQty * actPrice);
            const inputVal = Number(document.getElementById('edit_modal_amount_input').value || 0);
            const diff = inputVal - stdTotal;
            const diffEl = document.getElementById('edit_modal_diff_text');
            if (Math.abs(diff) < 0.01) {
                diffEl.innerText = '(ตรงตามราคามาตรฐาน)';
                diffEl.className = 'text-[11px] text-slate-400 font-mono';
            } else if (diff < 0) {
                diffEl.innerText = '(ส่วนลด -฿' + Math.abs(diff).toFixed(2) + ')';
                diffEl.className = 'text-[11px] text-rose-600 font-semibold font-mono';
            } else {
                diffEl.innerText = '(ปรับเพิ่ม +฿' + diff.toFixed(2) + ')';
                diffEl.className = 'text-[11px] text-blue-600 font-semibold font-mono';
            }
        }

        document.getElementById('edit_modal_amount_input')?.addEventListener('input', updateDiffText);
        function openShowcaseSettingsModal() {
            const m = document.getElementById('showcaseSettingsModal');
            if (m) {
                m.classList.remove('hidden');
                m.classList.add('flex');
            }
        }

        function closeShowcaseSettingsModal() {
            const m = document.getElementById('showcaseSettingsModal');
            if (m) {
                m.classList.add('hidden');
                m.classList.remove('flex');
            }
        }

        function switchShowcaseTab(tab) {
            const pTab = document.getElementById('tab_content_polo');
            const aTab = document.getElementById('tab_content_activity');
            const pBtn = document.getElementById('tab_btn_polo');
            const aBtn = document.getElementById('tab_btn_activity');

            if (tab === 'polo') {
                pTab.classList.remove('hidden');
                aTab.classList.add('hidden');
                pBtn.className = 'px-5 py-2.5 font-bold text-xs sm:text-sm border-b-2 border-orange-500 text-orange-600 flex items-center gap-2 cursor-pointer transition-colors';
                aBtn.className = 'px-5 py-2.5 font-bold text-xs sm:text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 cursor-pointer transition-colors';
            } else {
                pTab.classList.add('hidden');
                aTab.classList.remove('hidden');
                pBtn.className = 'px-5 py-2.5 font-bold text-xs sm:text-sm border-b-2 border-transparent text-slate-500 hover:text-slate-800 flex items-center gap-2 cursor-pointer transition-colors';
                aBtn.className = 'px-5 py-2.5 font-bold text-xs sm:text-sm border-b-2 border-amber-500 text-amber-700 flex items-center gap-2 cursor-pointer transition-colors';
            }
        }
    </script>

</body>

</html>

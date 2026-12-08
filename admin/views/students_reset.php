<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการคำร้องขอรีเซ็ตรหัสผ่าน | DIGIT Admin</title>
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
                    class="w-10 h-10 flex items-center justify-center bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl transition-all">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div class="flex items-center gap-2">
                    <div class="w-8 h-8 rounded-lg bg-gradient-to-tr from-amber-500 to-orange-500 flex items-center justify-center text-white shadow-xs">
                        <i class="ph-bold ph-key text-base"></i>
                    </div>
                    <span class="font-bold text-slate-900 text-base">คำร้องรหัสผ่าน</span>
                </div>
            </div>
            <a href="../logout.php" class="w-9 h-9 flex items-center justify-center bg-red-50 hover:bg-red-500 text-red-500 hover:text-white rounded-xl transition-all" title="ออกจากระบบ">
                <i class="ph-bold ph-sign-out text-lg"></i>
            </a>
        </header>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-6 lg:p-8 xl:p-10 custom-scrollbar">
            <div class="max-w-7xl 2xl:max-w-[1600px] mx-auto space-y-6">

                <!-- Page Header & Actions -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-1">
                    <div class="flex items-center gap-3">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 rounded-2xl bg-gradient-to-tr from-amber-500 to-orange-500 text-white flex items-center justify-center text-xl sm:text-2xl shadow-md shadow-orange-500/20 shrink-0">
                            <i class="ph-bold ph-key"></i>
                        </div>
                        <div>
                            <div class="flex items-center gap-2">
                                <h1 class="text-xl sm:text-2xl lg:text-3xl font-bold text-slate-900 tracking-tight">คำร้องขอรหัสผ่านใหม่</h1>
                                <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 font-bold text-[11px] border border-amber-200 hidden sm:inline-block">Password Reset Requests</span>
                            </div>
                            <p class="text-xs sm:text-sm text-slate-500 mt-0.5">จัดการคำร้องขอรีเซ็ตรหัสผ่านและส่งรหัสผ่านใหม่ให้นักศึกษา</p>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap sm:flex-nowrap shrink-0">
                        <a href="./" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-white hover:bg-slate-50 border border-slate-200 text-slate-700 text-xs sm:text-sm font-semibold rounded-xl shadow-xs transition-all flex items-center gap-2">
                            <i class="ph-bold ph-student text-blue-600"></i>
                            <span>จัดการนักศึกษา</span>
                        </a>
                        <a href="reset_requests.php" class="px-3.5 py-2 sm:px-4 sm:py-2.5 bg-amber-500 hover:bg-amber-600 text-white text-xs sm:text-sm font-semibold rounded-xl shadow-md shadow-amber-500/20 transition-all flex items-center gap-2">
                            <i class="ph-bold ph-arrows-clockwise"></i>
                            <span>รีเฟรช</span>
                        </a>
                    </div>
                </div>

                <!-- KPI Metric Summary Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <!-- 1. Total Requests -->
                    <a href="?status=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-blue-300 transition-all group block">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">คำร้องทั้งหมด</span>
                            <div class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-tray"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-blue-600 font-outfit"><?= number_format($stats['total']) ?></span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </a>

                    <!-- 2. Pending Requests -->
                    <a href="?status=pending<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-amber-300 transition-all group block">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider flex items-center gap-1.5">
                                <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                                <span>รอดำเนินการ</span>
                            </span>
                            <div class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-clock"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-amber-600 font-outfit"><?= number_format($stats['pending']) ?></span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </a>

                    <!-- 3. Resolved Requests -->
                    <a href="?status=resolved<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="bg-white rounded-2xl p-4 sm:p-5 border border-slate-200/90 shadow-xs hover:shadow-md hover:border-emerald-300 transition-all group block">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider">ดำเนินการเรียบร้อย</span>
                            <div class="w-8 h-8 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-check-circle"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-emerald-600 font-outfit"><?= number_format($stats['resolved']) ?></span>
                            <span class="text-xs text-slate-400">รายการ</span>
                        </div>
                    </a>

                    <!-- 4. Failed Verification Logs (Security Watch) -->
                    <a href="?status=failed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>" class="bg-white rounded-2xl p-4 sm:p-5 border <?= ($stats['failed'] ?? 0) > 0 ? 'border-rose-200/90 bg-rose-50/20' : 'border-slate-200/90' ?> shadow-xs hover:shadow-md hover:border-rose-300 transition-all group block">
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-semibold text-rose-600 uppercase tracking-wider flex items-center gap-1.5">
                                <?php if (($stats['failed'] ?? 0) > 0): ?>
                                    <span class="w-2 h-2 rounded-full bg-rose-500 animate-pulse"></span>
                                <?php endif; ?>
                                <span>ยืนยันไม่สำเร็จ (เฝ้าระวัง)</span>
                            </span>
                            <div class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-base group-hover:scale-110 transition-transform">
                                <i class="ph-bold ph-shield-warning"></i>
                            </div>
                        </div>
                        <div class="flex items-baseline gap-1.5">
                            <span class="text-2xl sm:text-3xl font-extrabold text-rose-600 font-outfit"><?= number_format($stats['failed'] ?? 0) ?></span>
                            <span class="text-xs text-slate-400">ครั้ง</span>
                        </div>
                    </a>
                </div>

                <!-- Alert Messages (Toast Notification trigger / Banner) -->
                <?php if (isset($_SESSION['success_msg'])): ?>
                    <div class="p-4 bg-emerald-50 border border-emerald-200 text-emerald-800 rounded-2xl flex items-start gap-3 shadow-xs">
                        <i class="ph-fill ph-check-circle text-2xl text-emerald-600 shrink-0 mt-0.5"></i>
                        <div class="flex-1 text-xs sm:text-sm font-medium leading-relaxed">
                            <?= htmlspecialchars($_SESSION['success_msg']) ?>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700">
                            <i class="ph-bold ph-x text-base"></i>
                        </button>
                    </div>
                    <?php unset($_SESSION['success_msg']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['error_msg'])): ?>
                    <div class="p-4 bg-rose-50 border border-rose-200 text-rose-800 rounded-2xl flex items-start gap-3 shadow-xs">
                        <i class="ph-fill ph-warning-circle text-2xl text-rose-600 shrink-0 mt-0.5"></i>
                        <div class="flex-1 text-xs sm:text-sm font-medium leading-relaxed">
                            <?= htmlspecialchars($_SESSION['error_msg']) ?>
                        </div>
                        <button type="button" onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700">
                            <i class="ph-bold ph-x text-base"></i>
                        </button>
                    </div>
                    <?php unset($_SESSION['error_msg']); ?>
                <?php endif; ?>

                <!-- Filter & Search Toolbar Card -->
                <div class="bg-white rounded-2xl border border-slate-200/90 p-4 shadow-xs">
                    <form method="GET" class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                        <input type="hidden" name="status" value="<?= htmlspecialchars($status) ?>">
                        
                        <!-- Search Box -->
                        <div class="relative flex-1">
                            <i class="ph-bold ph-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-slate-400"></i>
                            <input type="text" name="search" value="<?= htmlspecialchars($search) ?>"
                                   placeholder="ค้นหารหัสนักศึกษา, ชื่อ, นามสกุล หรืออีเมล..."
                                   class="w-full pl-10 pr-9 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm focus:outline-none focus:border-amber-500 focus:bg-white focus:ring-2 focus:ring-amber-100 transition-all">
                            <?php if (!empty($search)): ?>
                                <a href="?status=<?= urlencode($status) ?>" class="absolute right-3 top-1/2 -translate-y-1/2 text-slate-400 hover:text-slate-600" title="ล้างคำค้นหา">
                                    <i class="ph-bold ph-x text-sm"></i>
                                </a>
                            <?php endif; ?>
                        </div>

                        <!-- Status Filter Tabs -->
                        <div class="flex items-center gap-1.5 bg-slate-100/80 p-1 rounded-xl shrink-0 overflow-x-auto text-xs custom-scrollbar">
                            <a href="?status=all<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
                               class="px-3.5 py-1.5 rounded-lg font-semibold transition-all <?= $status === 'all' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                                ทั้งหมด (<?= $stats['total'] ?>)
                            </a>
                            <a href="?status=pending<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
                               class="px-3.5 py-1.5 rounded-lg font-semibold transition-all flex items-center gap-1 <?= $status === 'pending' ? 'bg-white text-amber-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                <span>รอดำเนินการ (<?= $stats['pending'] ?>)</span>
                            </a>
                            <a href="?status=resolved<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
                               class="px-3.5 py-1.5 rounded-lg font-semibold transition-all flex items-center gap-1 <?= $status === 'resolved' ? 'bg-white text-emerald-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                                <i class="ph-bold ph-check text-emerald-500"></i>
                                <span>ดำเนินการแล้ว (<?= $stats['resolved'] ?>)</span>
                            </a>
                            <a href="?status=failed<?= !empty($search) ? '&search=' . urlencode($search) : '' ?>"
                               class="px-3.5 py-1.5 rounded-lg font-semibold transition-all flex items-center gap-1 <?= $status === 'failed' ? 'bg-white text-rose-700 shadow-xs' : 'text-slate-600 hover:text-slate-900' ?>">
                                <i class="ph-bold ph-shield-warning text-rose-500"></i>
                                <span>ยืนยันไม่สำเร็จ (<?= $stats['failed'] ?? 0 ?>)</span>
                            </a>
                        </div>
                    </form>
                </div>

                <!-- Content Area: Dual-View (Table for Desktop / Cards for Mobile & Tablet) -->
                <?php if ($status === 'failed'): ?>
                    <?php if (empty($failed_logs)): ?>
                        <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
                            <div class="w-16 h-16 mx-auto rounded-3xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                                <i class="ph-bold ph-shield-check"></i>
                            </div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบประวัติการยืนยันตัวตนที่ผิดพลาด</h3>
                            <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1">
                                ระบบปลอดภัย ขณะนี้ยังไม่มีรายการที่กรอกเลขบัตรประชาชนหรือรหัสนักศึกษาผิดพลาด
                            </p>
                        </div>
                    <?php else: ?>
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-rose-50/70 border border-rose-200/80 rounded-2xl p-4">
                            <div class="flex items-start gap-2.5 text-xs sm:text-sm text-rose-800">
                                <i class="ph-fill ph-shield-warning text-rose-600 text-xl shrink-0 mt-0.5"></i>
                                <div>
                                    <span class="font-bold text-rose-950 block">บันทึกเฝ้าระวัง: รายการที่กรอกข้อมูลยืนยันตัวตนไม่ตรงกับฐานข้อมูล</span>
                                    <span class="text-xs text-rose-700">หากนักศึกษาถูกระงับชั่วคราวจากการกรอกผิดเกิน 5 ครั้ง แอดมินสามารถกดปุ่ม <b>"ปลดล็อก & ลบ"</b> เพื่อล้างสถานะบล็อกได้ทันที</span>
                                </div>
                            </div>
                            <button type="button" onclick="confirmClearAllFailedLogs()" class="px-3.5 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-xl text-xs font-semibold shadow-xs transition-all flex items-center justify-center gap-1.5 shrink-0">
                                <i class="ph-bold ph-trash"></i>
                                <span>ปลดล็อก & ล้างประวัติทั้งหมด</span>
                            </button>
                        </div>

                        <!-- Desktop Table for Failed Logs -->
                        <div class="hidden md:block bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                            <div class="overflow-x-auto">
                                <table class="w-full text-left">
                                    <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                                        <tr>
                                            <th class="py-4 px-5 w-40">วัน-เวลา</th>
                                            <th class="py-4 px-5">รหัสนักศึกษาเป้าหมาย</th>
                                            <th class="py-4 px-5">ข้อมูลที่กรอกเข้ามา</th>
                                            <th class="py-4 px-5">สาเหตุ & จำนวนครั้ง</th>
                                            <th class="py-4 px-4 w-36 text-center">IP Address</th>
                                            <th class="py-4 px-5 w-36 text-center">จัดการ</th>
                                        </tr>
                                    </thead>
                                    <tbody class="text-sm divide-y divide-slate-100">
                                        <?php foreach ($failed_logs as $flog): 
                                            $dateF = date('d/m/Y', strtotime($flog['created_at']));
                                            $timeF = date('H:i:s', strtotime($flog['created_at'])) . ' น.';
                                            $isBlockedRow = !empty($flog['is_blocked']);
                                        ?>
                                            <tr class="<?= $isBlockedRow ? 'bg-rose-50/40 hover:bg-rose-50/70' : 'bg-white hover:bg-slate-50/80' ?> transition-colors">
                                                <td class="py-4 px-5 text-xs text-slate-600">
                                                    <div class="font-medium text-slate-800"><?= $dateF ?></div>
                                                    <div class="text-[11px] text-slate-400 font-mono mt-0.5"><?= $timeF ?></div>
                                                </td>
                                                <td class="py-4 px-5">
                                                    <div class="font-bold text-slate-900 text-sm">
                                                        <?= !empty($flog['student_name']) ? htmlspecialchars($flog['student_name']) : '<span class="text-rose-600 italic">ไม่พบรหัสในระบบ</span>' ?>
                                                    </div>
                                                    <div class="mt-1">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono font-bold text-xs border border-slate-200">
                                                            <span><?= htmlspecialchars($flog['student_id']) ?></span>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-5 text-xs">
                                                    <div class="flex items-center gap-1.5 text-slate-700">
                                                        <i class="ph-bold ph-identification-card text-rose-500"></i>
                                                        <span class="font-mono font-semibold"><?= htmlspecialchars($flog['masked_cid_input'] ?: '-') ?></span>
                                                    </div>
                                                    <div class="flex items-center gap-1.5 text-slate-500 mt-1">
                                                        <i class="ph-bold ph-envelope text-blue-500"></i>
                                                        <span class="font-mono"><?= htmlspecialchars($flog['contact_info'] ?: '-') ?></span>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-5">
                                                    <div class="text-xs font-semibold text-rose-700"><?= htmlspecialchars($flog['reason']) ?></div>
                                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold <?= $isBlockedRow ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-800 border border-amber-200' ?>">
                                                            <i class="ph-bold <?= $isBlockedRow ? 'ph-lock-key' : 'ph-warning' ?>"></i>
                                                            <span>ครั้งที่ <?= (int)$flog['attempt_count'] ?>/5 <?= $isBlockedRow ? '(บล็อกชั่วคราว)' : '' ?></span>
                                                        </span>
                                                    </div>
                                                </td>
                                                <td class="py-4 px-4 text-center">
                                                    <span class="px-2.5 py-1 bg-slate-100 text-slate-700 rounded-lg text-xs font-mono border border-slate-200">
                                                        <?= htmlspecialchars($flog['ip_address'] ?: '-') ?>
                                                    </span>
                                                </td>
                                                <td class="py-4 px-5 text-center">
                                                    <button type="button" onclick="confirmDeleteFailedLog(<?= (int)$flog['id'] ?>, '<?= htmlspecialchars($flog['student_id'], ENT_QUOTES) ?>')"
                                                            class="px-3 py-1.5 bg-white hover:bg-rose-50 text-rose-600 border border-rose-200 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1" title="ปลดล็อกและลบประวัตินี้">
                                                        <i class="ph-bold ph-lock-key-open"></i>
                                                        <span>ปลดล็อก & ลบ</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>

                        <!-- Mobile & Tablet Card View for Failed Logs -->
                        <div class="md:hidden grid grid-cols-1 gap-3">
                            <?php foreach ($failed_logs as $flog): 
                                $dateF = date('d/m/Y H:i:s', strtotime($flog['created_at']));
                                $isBlockedRow = !empty($flog['is_blocked']);
                            ?>
                                <div class="bg-white rounded-2xl border <?= $isBlockedRow ? 'border-rose-300 bg-rose-50/20' : 'border-slate-200' ?> p-4 shadow-xs space-y-3">
                                    <div class="flex items-start justify-between gap-2">
                                        <div>
                                            <div class="font-bold text-slate-900 text-sm">
                                                <?= !empty($flog['student_name']) ? htmlspecialchars($flog['student_name']) : '<span class="text-rose-600 italic">ไม่พบรหัสในระบบ</span>' ?>
                                            </div>
                                            <div class="flex items-center gap-2 mt-1">
                                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono font-bold text-xs border border-slate-200">
                                                    <?= htmlspecialchars($flog['student_id']) ?>
                                                </span>
                                                <span class="text-[11px] text-slate-400 font-mono"><?= $dateF ?></span>
                                            </div>
                                        </div>
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold <?= $isBlockedRow ? 'bg-rose-600 text-white' : 'bg-amber-100 text-amber-800 border border-amber-200' ?>">
                                            <span>ครั้งที่ <?= (int)$flog['attempt_count'] ?>/5</span>
                                        </span>
                                    </div>
                                    <div class="p-3 bg-slate-50 rounded-xl border border-slate-200/70 text-xs space-y-1.5">
                                        <div class="font-semibold text-rose-700"><?= htmlspecialchars($flog['reason']) ?></div>
                                        <div class="text-slate-600 font-mono">เลขที่กรอก: <b><?= htmlspecialchars($flog['masked_cid_input'] ?: '-') ?></b></div>
                                        <div class="text-slate-600 font-mono">อีเมล: <?= htmlspecialchars($flog['contact_info'] ?: '-') ?></div>
                                        <div class="text-slate-500 font-mono">IP: <?= htmlspecialchars($flog['ip_address'] ?: '-') ?></div>
                                    </div>
                                    <div class="flex justify-end">
                                        <button type="button" onclick="confirmDeleteFailedLog(<?= (int)$flog['id'] ?>, '<?= htmlspecialchars($flog['student_id'], ENT_QUOTES) ?>')"
                                                class="px-3.5 py-2 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-xl text-xs font-semibold transition-all inline-flex items-center gap-1.5">
                                            <i class="ph-bold ph-lock-key-open"></i>
                                            <span>ปลดล็อก & ลบประวัติ</span>
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                <?php elseif (empty($requests)): ?>
                    <!-- Empty State Block -->
                    <div class="bg-white rounded-3xl border border-slate-200 p-8 sm:p-12 text-center shadow-xs">
                        <div class="w-16 h-16 mx-auto rounded-3xl bg-amber-50 text-amber-600 flex items-center justify-center text-3xl shadow-inner mb-3">
                            <i class="ph-bold ph-key"></i>
                        </div>
                        <h3 class="text-base sm:text-lg font-bold text-slate-800">ไม่พบคำร้องขอรหัสผ่านใหม่</h3>
                        <p class="text-xs sm:text-sm text-slate-500 max-w-sm mx-auto mt-1">
                            <?= !empty($search) ? 'ไม่พบข้อมูลที่ตรงกับคำค้นหา "' . htmlspecialchars($search) . '"' : 'ขณะนี้ยังไม่มีคำร้องขอรหัสผ่านใหม่ในหมวดที่เลือก' ?>
                        </p>
                        <?php if (!empty($search) || $status !== 'all'): ?>
                            <div class="mt-4">
                                <a href="reset_requests.php" class="px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold inline-flex items-center gap-1.5 transition-colors">
                                    <i class="ph-bold ph-arrow-counter-clockwise"></i>
                                    <span>ล้างตัวกรองทั้งหมด</span>
                                </a>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php else: ?>

                    <!-- 1. Desktop & Notebook Table View (md:block) -->
                    <div class="hidden md:block bg-white rounded-3xl border border-slate-200/90 shadow-sm overflow-hidden">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left">
                                <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-[11px] font-semibold uppercase tracking-wider">
                                    <tr>
                                        <th class="py-4 px-5 w-44">เวลาที่แจ้ง</th>
                                        <th class="py-4 px-5">นักศึกษา & สาขาวิชา</th>
                                        <th class="py-4 px-5 w-60">ช่องทางติดต่อ</th>
                                        <th class="py-4 px-4 w-36 text-center">สถานะ</th>
                                        <th class="py-4 px-5 w-44 text-center">การดำเนินการ</th>
                                    </tr>
                                </thead>
                                <tbody class="text-sm divide-y divide-slate-100">
                                    <?php foreach ($requests as $req): 
                                        $fullName = trim(($req['first_name'] ?? '') . ' ' . ($req['last_name'] ?? ''));
                                        $isResolved = ($req['status'] === 'resolved');
                                        $dateFormatted = date('d/m/Y', strtotime($req['created_at']));
                                        $timeFormatted = date('H:i', strtotime($req['created_at'])) . ' น.';
                                    ?>
                                        <tr class="<?= $isResolved ? 'bg-white hover:bg-slate-50/80' : 'bg-amber-50/30 hover:bg-amber-50/60 font-medium' ?> transition-colors group">
                                            <td class="py-4 px-5 text-xs text-slate-600">
                                                <div class="font-medium text-slate-800"><?= $dateFormatted ?></div>
                                                <div class="text-[11px] text-slate-400 font-mono mt-0.5"><?= $timeFormatted ?></div>
                                            </td>
                                            <td class="py-4 px-5">
                                                <div class="font-bold text-slate-900 text-sm"><?= htmlspecialchars($fullName) ?></div>
                                                <div class="flex items-center gap-2 mt-1">
                                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-mono font-bold text-xs border border-slate-200">
                                                        <span><?= htmlspecialchars($req['student_id']) ?></span>
                                                        <button type="button" onclick="copyText('<?= htmlspecialchars($req['student_id']) ?>', 'รหัสนักศึกษา')" class="hover:text-blue-600" title="คัดลอกรหัส">
                                                            <i class="ph-bold ph-copy text-[11px]"></i>
                                                        </button>
                                                    </span>
                                                    <span class="text-xs text-slate-500 truncate max-w-[200px]"><?= htmlspecialchars($req['major'] ?? '-') ?></span>
                                                </div>
                                                <?php if (!empty($req['is_verified']) || !empty($req['verified_by'])): ?>
                                                    <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="ยืนยันตัวตนเรียบร้อยแล้ว">
                                                            <i class="ph-bold ph-shield-check text-emerald-600"></i>
                                                            <span><?= ($req['verified_by'] ?? '') === 'exchange_id' ? 'ยืนยันรหัสแลกเปลี่ยนแล้ว' : 'ยืนยันตัวตนผ่านบัตร ปชช. แล้ว' ?></span>
                                                        </span>
                                                        <?php if (array_key_exists('mail_sent', $req) && !$isResolved): ?>
                                                            <?php if (!empty($req['mail_sent'])): ?>
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                                                    <i class="ph-bold ph-envelope-simple"></i> ส่งลิงก์เข้าเมลแล้ว
                                                                </span>
                                                            <?php else: ?>
                                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                                    <i class="ph-bold ph-warning"></i> ส่งเมลไม่สำเร็จ
                                                                </span>
                                                            <?php endif; ?>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-4 px-5">
                                                <div class="flex items-center gap-1.5">
                                                    <span class="px-2.5 py-1 bg-amber-50 text-amber-700 rounded-lg text-xs font-mono font-medium border border-amber-200">
                                                        <?= htmlspecialchars(maskContactInfo($req['contact_info'])) ?>
                                                    </span>
                                                    <button type="button" onclick="editContact(<?= $req['id'] ?>, '<?= htmlspecialchars($req['contact_info'] ?? '', ENT_QUOTES) ?>')" class="w-7 h-7 flex items-center justify-center rounded-lg text-slate-400 hover:bg-blue-50 hover:text-blue-600 transition-colors" title="แก้ไขช่องทางติดต่อ">
                                                        <i class="ph-bold ph-pencil-simple text-sm"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            <td class="py-4 px-4 text-center">
                                                <?php if ($isResolved): ?>
                                                    <div>
                                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                            <i class="ph-bold ph-check"></i>
                                                            <span>ดำเนินการแล้ว</span>
                                                        </span>
                                                        <?php if (!empty($req['resolved_at'])): ?>
                                                            <div class="text-[10px] text-slate-400 font-mono mt-1"><?= date('d/m/Y H:i', strtotime($req['resolved_at'])) ?></div>
                                                        <?php endif; ?>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                        <span>รอดำเนินการ</span>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="py-4 px-5 text-center">
                                                <div class="flex items-center justify-center gap-1.5">
                                                    <?php
                                                    $hasActiveLink = !$isResolved && !empty($req['token']) && !empty($req['expires_at']) && strtotime($req['expires_at']) > time();
                                                    $directResetLink = $hasActiveLink ? ('https://act.digit.crru.ac.th/reset_password.php?token=' . urlencode($req['token'])) : '';
                                                    ?>
                                                    <?php if ($hasActiveLink): ?>
                                                        <button type="button" onclick="copyText('<?= htmlspecialchars($directResetLink, ENT_QUOTES) ?>', 'ลิงก์ตั้งรหัสผ่าน (อายุ 15 นาที)')"
                                                                class="px-2.5 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 rounded-xl text-xs font-semibold transition-all flex items-center gap-1" title="คัดลอกลิงก์ตั้งรหัสผ่านส่งให้นักศึกษาโดยตรง">
                                                            <i class="ph-bold ph-link"></i>
                                                            <span>ลิงก์</span>
                                                        </button>
                                                    <?php endif; ?>
                                                    <?php if (!$isResolved): ?>
                                                        <button type="button" onclick="confirmReset(<?= $req['id'] ?>, '<?= htmlspecialchars($fullName, ENT_QUOTES) ?>', '<?= htmlspecialchars($req['student_id'], ENT_QUOTES) ?>')"
                                                                class="px-3 py-1.5 bg-emerald-600 hover:bg-emerald-700 text-white rounded-xl text-xs font-semibold shadow-xs transition-all flex items-center gap-1" title="รีเซ็ตรหัสผ่าน">
                                                            <i class="ph-bold ph-check"></i>
                                                            <span>รีเซ็ต</span>
                                                        </button>
                                                        <button type="button" onclick="confirmReject(<?= $req['id'] ?>, '<?= htmlspecialchars($fullName, ENT_QUOTES) ?>')"
                                                                class="px-2.5 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-semibold transition-all" title="ยกเลิกคำร้อง">
                                                            <span>ยกเลิก</span>
                                                        </button>
                                                    <?php endif; ?>
                                                    <button type="button" onclick="confirmDelete(<?= $req['id'] ?>)"
                                                            class="w-8 h-8 flex items-center justify-center bg-rose-50 hover:bg-rose-500 text-rose-500 hover:text-white rounded-xl transition-all shadow-2xs" title="ลบประวัติ">
                                                        <i class="ph-bold ph-trash text-sm"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- 2. Mobile & Tablet Card View (md:hidden) -->
                    <div class="md:hidden space-y-3">
                        <?php foreach ($requests as $req): 
                            $fullName = trim(($req['first_name'] ?? '') . ' ' . ($req['last_name'] ?? ''));
                            $isResolved = ($req['status'] === 'resolved');
                            $dateFormatted = date('d/m/Y H:i', strtotime($req['created_at'])) . ' น.';
                            $hasActiveLink = !$isResolved && !empty($req['token']) && !empty($req['expires_at']) && strtotime($req['expires_at']) > time();
                            $directResetLink = $hasActiveLink ? ('https://act.digit.crru.ac.th/reset_password.php?token=' . urlencode($req['token'])) : '';
                        ?>
                            <div class="bg-white rounded-2xl p-4 border <?= $isResolved ? 'border-slate-200' : 'border-amber-200 bg-amber-50/20' ?> shadow-xs space-y-3">
                                <div class="flex items-start justify-between gap-2">
                                    <div>
                                        <h4 class="font-bold text-slate-900 text-sm leading-snug"><?= htmlspecialchars($fullName) ?></h4>
                                        <div class="flex items-center gap-1.5 mt-1">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md bg-slate-100 text-slate-800 font-mono font-bold text-[11px] border border-slate-200">
                                                <span><?= htmlspecialchars($req['student_id']) ?></span>
                                                <button type="button" onclick="copyText('<?= htmlspecialchars($req['student_id']) ?>', 'รหัสนักศึกษา')" class="hover:text-blue-600">
                                                    <i class="ph-bold ph-copy text-[10px]"></i>
                                                </button>
                                            </span>
                                            <span class="text-xs text-slate-500 truncate max-w-[160px]"><?= htmlspecialchars($req['major'] ?? '-') ?></span>
                                        </div>
                                        <?php if (!empty($req['is_verified']) || !empty($req['verified_by'])): ?>
                                            <div class="mt-1 flex items-center gap-1.5 flex-wrap">
                                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200" title="ยืนยันตัวตนเรียบร้อยแล้ว">
                                                    <i class="ph-bold ph-shield-check text-emerald-600"></i>
                                                    <span><?= ($req['verified_by'] ?? '') === 'exchange_id' ? 'ยืนยันรหัสแลกเปลี่ยนแล้ว' : 'ยืนยันตัวตนผ่านบัตร ปชช. แล้ว' ?></span>
                                                </span>
                                                <?php if (array_key_exists('mail_sent', $req) && !$isResolved): ?>
                                                    <?php if (!empty($req['mail_sent'])): ?>
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-sky-50 text-sky-700 border border-sky-200">
                                                            <i class="ph-bold ph-envelope-simple"></i> ส่งลิงก์เข้าเมลแล้ว
                                                        </span>
                                                    <?php else: ?>
                                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                            <i class="ph-bold ph-warning"></i> ส่งเมลไม่สำเร็จ
                                                        </span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    <div class="shrink-0">
                                        <?php if ($isResolved): ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                <i class="ph-bold ph-check"></i>
                                                <span>เรียบร้อย</span>
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                                <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                                <span>รอดำเนินการ</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="p-3 bg-slate-50/80 rounded-xl border border-slate-200/70 flex items-center justify-between gap-2 text-xs">
                                    <div class="min-w-0">
                                        <span class="text-[10px] text-slate-400 uppercase font-bold tracking-wider block">ช่องทางติดต่อ</span>
                                        <span class="font-mono text-slate-700 font-medium truncate block"><?= htmlspecialchars(maskContactInfo($req['contact_info'])) ?></span>
                                    </div>
                                    <button type="button" onclick="editContact(<?= $req['id'] ?>, '<?= htmlspecialchars($req['contact_info'] ?? '', ENT_QUOTES) ?>')" class="px-2.5 py-1.5 bg-white hover:bg-slate-100 border border-slate-200 rounded-lg text-slate-600 text-xs font-semibold transition-colors flex items-center gap-1 shrink-0">
                                        <i class="ph-bold ph-pencil-simple"></i>
                                        <span>แก้ไข</span>
                                    </button>
                                </div>

                                <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100 text-xs">
                                    <span class="text-[11px] text-slate-400 flex items-center gap-1">
                                        <i class="ph-bold ph-clock"></i>
                                        <span><?= $dateFormatted ?></span>
                                    </span>
                                    <div class="flex items-center gap-1.5">
                                        <?php if ($hasActiveLink): ?>
                                            <button type="button" onclick="copyText('<?= htmlspecialchars($directResetLink, ENT_QUOTES) ?>', 'ลิงก์ตั้งรหัสผ่าน (อายุ 15 นาที)')"
                                                    class="px-2.5 py-1.5 bg-sky-50 text-sky-700 border border-sky-200 rounded-xl font-semibold text-xs transition-all flex items-center gap-1">
                                                <i class="ph-bold ph-link"></i>
                                                <span>ลิงก์</span>
                                            </button>
                                        <?php endif; ?>
                                        <?php if (!$isResolved): ?>
                                            <button type="button" onclick="confirmReset(<?= $req['id'] ?>, '<?= htmlspecialchars($fullName, ENT_QUOTES) ?>', '<?= htmlspecialchars($req['student_id'], ENT_QUOTES) ?>')"
                                                    class="px-3 py-1.5 bg-emerald-600 text-white rounded-xl font-semibold text-xs transition-all flex items-center gap-1 shadow-xs">
                                                <i class="ph-bold ph-check"></i>
                                                <span>รีเซ็ต</span>
                                            </button>
                                            <button type="button" onclick="confirmReject(<?= $req['id'] ?>, '<?= htmlspecialchars($fullName, ENT_QUOTES) ?>')"
                                                    class="px-2.5 py-1.5 bg-slate-100 text-slate-600 rounded-xl font-semibold text-xs transition-all">
                                                <span>ยกเลิก</span>
                                            </button>
                                        <?php endif; ?>
                                        <button type="button" onclick="confirmDelete(<?= $req['id'] ?>)"
                                                class="w-8 h-8 flex items-center justify-center bg-rose-50 text-rose-600 rounded-xl transition-all" title="ลบประวัติ">
                                            <i class="ph-bold ph-trash text-sm"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Pagination Controls -->
                <?php if ($total_pages > 1): 
                    $queryParams = [];
                    if (!empty($search)) $queryParams['search'] = $search;
                    if (!empty($status) && $status !== 'all') $queryParams['status'] = $status;
                    
                    $prevPageUrl = '?' . http_build_query(array_merge($queryParams, ['page' => $page - 1]));
                    $nextPageUrl = '?' . http_build_query(array_merge($queryParams, ['page' => $page + 1]));
                ?>
                    <div class="bg-white rounded-2xl border border-slate-200/90 p-3 sm:p-4 flex items-center justify-between shadow-xs">
                        <?php if ($page > 1): ?>
                            <a href="<?= htmlspecialchars($prevPageUrl) ?>" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 transition-colors flex items-center gap-1.5">
                                <i class="ph-bold ph-caret-left"></i>
                                <span>ก่อนหน้า</span>
                            </a>
                        <?php else: ?>
                            <button type="button" disabled class="px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-300 transition-colors opacity-50 cursor-not-allowed flex items-center gap-1.5">
                                <i class="ph-bold ph-caret-left"></i>
                                <span>ก่อนหน้า</span>
                            </button>
                        <?php endif; ?>

                        <span class="text-xs sm:text-sm font-semibold text-slate-600 font-mono">
                            หน้า <?= $page ?> / <?= $total_pages ?> (รวม <?= $total_items ?> รายการ)
                        </span>

                        <?php if ($page < $total_pages): ?>
                            <a href="<?= htmlspecialchars($nextPageUrl) ?>" class="px-4 py-2 bg-slate-50 hover:bg-slate-100 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-700 transition-colors flex items-center gap-1.5">
                                <span>ถัดไป</span>
                                <i class="ph-bold ph-caret-right"></i>
                            </a>
                        <?php else: ?>
                            <button type="button" disabled class="px-4 py-2 bg-slate-50 border border-slate-200 rounded-xl text-xs sm:text-sm font-semibold text-slate-300 transition-colors opacity-50 cursor-not-allowed flex items-center gap-1.5">
                                <span>ถัดไป</span>
                                <i class="ph-bold ph-caret-right"></i>
                            </button>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>

            </div>
        </main>
    </div>

    <!-- Interactive JavaScript -->
    <script>
        const currentUrl = <?= json_encode($_SERVER['REQUEST_URI'] ?? 'reset_requests.php') ?>;
        const csrfToken = <?= json_encode(function_exists('generate_csrf_token') ? generate_csrf_token() : '') ?>;

        function submitActionForm(action, requestId, extraFields = {}) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'reset_requests.php';

            const csrfInput = document.createElement('input');
            csrfInput.type = 'hidden';
            csrfInput.name = 'csrf_token';
            csrfInput.value = csrfToken;
            form.appendChild(csrfInput);

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'action';
            actionInput.value = action;
            form.appendChild(actionInput);

            const reqInput = document.createElement('input');
            reqInput.type = 'hidden';
            reqInput.name = 'request_id';
            reqInput.value = requestId;
            form.appendChild(reqInput);

            const returnUrlInput = document.createElement('input');
            returnUrlInput.type = 'hidden';
            returnUrlInput.name = 'return_url';
            returnUrlInput.value = currentUrl;
            form.appendChild(returnUrlInput);

            for (const [key, val] of Object.entries(extraFields)) {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = key;
                input.value = val;
                form.appendChild(input);
            }

            document.body.appendChild(form);
            form.submit();
        }

        // SweetAlert2 Confirmation for Password Reset
        async function confirmReset(requestId, studentName, studentId) {
            const result = await Swal.fire({
                title: 'ยืนยันการรีเซ็ตรหัสผ่าน?',
                html: `คุณกำลังจะรีเซ็ตรหัสผ่านของ <b>${studentName}</b> (${studentId})<br><span class="text-xs text-slate-500 mt-2 block">ระบบจะสุ่มรหัสผ่านใหม่ 8 หลัก และจัดส่งอีเมลแจ้งนักศึกษาทันที</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, รีเซ็ตรหัสผ่าน',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#059669',
                cancelButtonColor: '#64748b'
            });

            if (result.isConfirmed) {
                Swal.fire({
                    title: 'กำลังดำเนินการ...',
                    text: 'ระบบกำลังรีเซ็ตและส่งอีเมลแจ้งนักศึกษา',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });
                submitActionForm('resolve', requestId);
            }
        }

        // SweetAlert2 Confirmation for Reject
        async function confirmReject(requestId, studentName) {
            const result = await Swal.fire({
                title: 'ยืนยันการยกเลิกคำร้อง?',
                text: `ต้องการยกเลิกคำร้องของ ${studentName} ใช่หรือไม่?`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ยกเลิกคำร้อง',
                cancelButtonText: 'ปิด',
                confirmButtonColor: '#f59e0b',
                cancelButtonColor: '#64748b'
            });

            if (result.isConfirmed) {
                submitActionForm('reject', requestId);
            }
        }

        // SweetAlert2 Confirmation for Delete
        async function confirmDelete(requestId) {
            const result = await Swal.fire({
                title: 'ยืนยันการลบประวัตินี้?',
                text: 'เมื่อลบแล้วจะไม่สามารถกู้คืนได้อีก',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ลบประวัติ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b'
            });

            if (result.isConfirmed) {
                submitActionForm('delete', requestId);
            }
        }

        // SweetAlert2 Confirmation for Unlock & Delete Failed Log
        async function confirmDeleteFailedLog(logId, studentId) {
            const result = await Swal.fire({
                title: 'ปลดล็อก & ลบประวัตินี้?',
                html: `ระบบจะล้างสถานะการระงับชั่วคราว (Unlock) ของรหัส <b>${studentId}</b> และลบรายการนี้ออกจากประวัติเฝ้าระวัง`,
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ปลดล็อก & ลบ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b'
            });

            if (result.isConfirmed) {
                submitActionForm('delete_failed_log', logId);
            }
        }

        // SweetAlert2 Confirmation for Clearing All Failed Logs
        async function confirmClearAllFailedLogs() {
            const result = await Swal.fire({
                title: 'ล้างประวัติที่ยืนยันไม่สำเร็จทั้งหมด?',
                text: 'ระบบจะปลดล็อกทุกไอพี/รหัสนักศึกษาที่ถูกระงับชั่วคราว และล้างประวัติการยืนยันตัวตนไม่สำเร็จทั้งหมด',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ใช่, ล้างทั้งหมด',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48',
                cancelButtonColor: '#64748b'
            });

            if (result.isConfirmed) {
                submitActionForm('clear_all_failed_logs', 0);
            }
        }

        // SweetAlert2 Modal for Editing Contact
        async function editContact(requestId, currentContact) {
            const { value: newContact } = await Swal.fire({
                title: 'แก้ไขช่องทางติดต่อ',
                input: 'text',
                inputLabel: 'ระบุอีเมลหรือเบอร์โทรศัพท์ใหม่:',
                inputValue: currentContact,
                inputPlaceholder: 'เช่น student@crru.ac.th หรือ 08X-XXX-XXXX',
                showCancelButton: true,
                confirmButtonText: 'บันทึกช่องทางติดต่อ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#2563eb',
                cancelButtonColor: '#64748b',
                inputValidator: (val) => {
                    if (!val || val.trim() === '') {
                        return 'กรุณาระบุช่องทางติดต่อ';
                    }
                }
            });

            if (newContact && newContact.trim() !== currentContact) {
                submitActionForm('edit_contact', requestId, { new_contact: newContact.trim() });
            }
        }

        // Helper to copy text to clipboard
        function copyText(str, label = 'ข้อมูล') {
            if (!str) return;
            navigator.clipboard.writeText(str).then(() => {
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 1500
                });
                Toast.fire({
                    icon: 'success',
                    title: `คัดลอก${label}เรียบร้อย`
                });
            });
        }
    </script>
</body>

</html>

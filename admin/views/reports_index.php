<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>รายงานผลโครงการ | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; overflow: hidden; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .glass-panel { background: rgba(255, 255, 255, 0.8); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.5); }
    </style>
</head>
<body class="flex h-screen text-slate-800">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col relative w-full h-full">
        <!-- Abstract Background Blobs for modern UI -->
        <div class="absolute top-0 right-0 w-96 h-96 bg-blue-100 rounded-full mix-blend-multiply filter blur-3xl opacity-50 pointer-events-none z-0"></div>
        <div class="absolute -bottom-32 left-20 w-80 h-80 bg-teal-100 rounded-full mix-blend-multiply filter blur-3xl opacity-50 pointer-events-none z-0"></div>

        <header class="md:hidden bg-white/80 backdrop-blur-md border-b border-slate-100 p-4 flex justify-between items-center z-20 shadow-sm relative">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors mr-3">
                    <i class="ph-duotone ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light bg-clip-text text-transparent bg-gradient-to-r from-blue-600 to-indigo-600">DIGIT.ADMIN</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-duotone ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-8 z-10 relative">
            <div class="max-w-7xl mx-auto space-y-8">
                <!-- Header Section -->
                <div class="flex flex-col lg:flex-row lg:justify-between lg:items-end gap-6 relative">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-sm font-light mb-3">
                            <i class="ph-duotone ph-file-text"></i> ระบบรายงาน
                        </div>
                        <h1 class="text-4xl font-light text-slate-900 tracking-tight">รายงานผลโครงการ</h1>
                        <p class="text-slate-500 font-light mt-2 max-w-xl">จัดการและพิมพ์รายงานผลการดำเนินโครงการ/กิจกรรม</p>
                    </div>
                    
                    <div class="flex flex-wrap items-center gap-3">
    <!-- Fiscal Year Filter -->
    <form method="GET" class="m-0 flex items-center">
        <select name="year" onchange="this.form.submit()" class="px-4 py-3 bg-white border border-slate-200 rounded-2xl text-slate-700 font-light focus:outline-none focus:border-blue-500 shadow-sm cursor-pointer hover:border-blue-300 transition-colors">
            <option value="">ปีงบประมาณทั้งหมด</option>
            <?php foreach($fiscal_years as $y): ?>
                <option value="<?= htmlspecialchars($y) ?>" <?= $year == $y ? 'selected' : '' ?>>ปีงบประมาณ <?= htmlspecialchars($y) ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <a href="print_all_reports.php<?= $year ? '?year='.urlencode($year) : '' ?>" target="_blank" rel="noopener noreferrer" style="background: linear-gradient(to right, #14b8a6, #10b981); color: white;" class="px-5 py-3 text-white font-light rounded-2xl shadow-lg shadow-sm hover:shadow-teal-300 hover:-translate-y-1 transition-all flex items-center gap-2 whitespace-nowrap">
        <i class="ph-duotone ph-printer text-lg"></i> 
        พิมพ์รายงาน <?= $year ? 'ปี ' . htmlspecialchars($year) : 'ทั้งหมด' ?> (ฉบับสมบูรณ์)
    </a>
</div>
                </div>

                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
                    <div class="glass-panel p-6 rounded-3xl shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                        <div class="absolute -right-4 -top-4 w-24 h-24 bg-blue-50 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white shadow-lg ring-4 ring-white/50" style="background: linear-gradient(to bottom right, #3b82f6, #4f46e5); box-shadow: 0 8px 30px rgba(59,130,246,0.3); backdrop-blur-md transition-transform group-hover:scale-110">
                                <i class="ph-duotone ph-files text-3xl"></i>
                            </div>
                            <div>
                                <p class="text-xs font-light text-slate-400/90 uppercase tracking-[0.1em]">รายงานที่จัดทำแล้ว</p>
                                <div class="flex items-baseline gap-2">
                                    <h3 class="text-3xl leading-none font-light text-slate-800 mt-1"><?= number_format($completed_reports) ?></h3>
                                    <span class="text-sm font-light text-slate-400">/ <?= number_format($total_projects) ?> โครงการ</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="glass-panel p-6 rounded-3xl shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                        <div class="absolute -right-4 -top-4 w-24 h-24 bg-teal-50 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white shadow-lg ring-4 ring-white/50" style="background: linear-gradient(to bottom right, #2dd4bf, #10b981); box-shadow: 0 8px 30px rgba(20,184,166,0.3); backdrop-blur-md transition-transform group-hover:scale-110">
                                <i class="ph-duotone ph-users-three text-3xl"></i>
                            </div>
                            <div>
                                <p class="text-xs font-light text-slate-400/90 uppercase tracking-[0.1em]">ผู้เข้าร่วมรวม</p>
                                <h3 class="text-3xl leading-none font-light text-slate-800 mt-1"><?= number_format($total_attendees) ?> <span class="text-sm font-light text-slate-500">คน</span></h3>
                            </div>
                        </div>
                    </div>

                    <div class="glass-panel p-6 rounded-3xl shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                        <div class="absolute -right-4 -top-4 w-24 h-24 bg-amber-50 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white shadow-lg ring-4 ring-white/50" style="background: linear-gradient(to bottom right, #fbbf24, #f97316); box-shadow: 0 8px 30px rgba(245,158,11,0.3); backdrop-blur-md transition-transform group-hover:scale-110">
                                <i class="ph-duotone ph-coins text-3xl"></i>
                            </div>
                            <div>
                                <p class="text-xs font-light text-slate-400/90 uppercase tracking-[0.1em]">งบประมาณที่จัดสรร</p>
                                <h3 class="text-3xl leading-none font-light text-slate-800 mt-1">฿<?= number_format($total_allocated, 2) ?></h3>
                            </div>
                        </div>
                    </div>

                    <div class="glass-panel p-6 rounded-3xl shadow-sm relative overflow-hidden group hover:shadow-md transition-all">
                        <div class="absolute -right-4 -top-4 w-24 h-24 bg-rose-50 rounded-full group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="flex items-center gap-4 relative z-10">
                            <div class="w-16 h-16 rounded-2xl flex items-center justify-center text-white shadow-lg ring-4 ring-white/50" style="background: linear-gradient(to bottom right, #fb7185, #ef4444); box-shadow: 0 8px 30px rgba(244,63,94,0.3); backdrop-blur-md transition-transform group-hover:scale-110">
                                <i class="ph-duotone ph-receipt text-3xl"></i>
                            </div>
                            <div>
                                <p class="text-xs font-light text-slate-400/90 uppercase tracking-[0.1em]">เบิกจ่ายจริง</p>
                                <h3 class="text-3xl leading-none font-light text-slate-800 mt-1">฿<?= number_format($total_spent, 2) ?></h3>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Data Table -->
                <div class="bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden relative z-10">
                    <div class="p-6 border-b border-slate-100 flex justify-between items-center bg-slate-50/50">
                        <h2 class="text-lg font-light text-slate-800 flex items-center gap-2">
                            <i class="ph-duotone ph-list-dashes text-blue-500"></i> รายการโครงการทั้งหมด
                        </h2>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-200">
                                    <th class="p-4 font-light text-slate-600 text-sm w-16 text-center">ID</th>
                                    <th class="p-4 font-light text-slate-600 text-sm">ชื่อกิจกรรม/โครงการ</th>
                                    <th class="p-4 font-light text-slate-600 text-sm">วันที่จัด</th>
                                    <th class="p-4 font-light text-slate-600 text-sm text-center">สถานะรายงาน</th>
                                    <th class="p-4 font-light text-slate-600 text-sm text-right">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 text-sm">
                                <?php foreach ($activities as $act): 
                                    $has_report = !empty($act['report_id']);
                                ?>
                                <tr class="hover:bg-slate-50/80 transition-colors">
                                    <td class="p-4 text-center font-mono text-slate-400 font-light">#<?= $act['id'] ?></td>
                                    <td class="p-4">
                                        <div class="font-light text-slate-800 line-clamp-1 text-base"><?= htmlspecialchars($act['title']) ?></div>
                                        <div class="text-xs text-slate-500 mt-1 flex items-center gap-1.5">
                                            <i class="ph-duotone ph-map-pin text-slate-400"></i> <?= htmlspecialchars($act['location']) ?>
                                        </div>
                                    </td>
                                    <td class="p-4 text-slate-600">
                                        <div class="flex items-center gap-2">
                                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex flex-col items-center justify-center leading-none">
                                                <?php 
                                                $d = new DateTime($act['date']); 
                                                $t_m = ['Jan'=>'ม.ค.','Feb'=>'ก.พ.','Mar'=>'มี.ค.','Apr'=>'เม.ย.','May'=>'พ.ค.','Jun'=>'มิ.ย.','Jul'=>'ก.ค.','Aug'=>'ส.ค.','Sep'=>'ก.ย.','Oct'=>'ต.ค.','Nov'=>'พ.ย.','Dec'=>'ธ.ค.'];
                                                $m_str = $t_m[$d->format('M')] ?? $d->format('M');
                                                ?>
                                                <span class="text-[10px] font-light uppercase"><?= $m_str ?></span>
                                                <span class="text-sm font-light"><?= $d->format('d') ?></span>
                                            </div>
                                            <span class="font-light text-slate-500"><?= $d->format('Y') + 543 ?></span>
                                        </div>
                                    </td>
                                    <td class="p-4 text-center">
                                        <?php if ($has_report): ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-50 text-emerald-600 border border-emerald-100 text-xs font-light shadow-sm">
                                                <i class="ph-duotone ph-check-circle text-emerald-500 text-sm"></i> มีรายงานแล้ว
                                            </span>
                                        <?php else: ?>
                                            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-50 text-slate-500 border border-slate-200 text-xs font-light shadow-sm">
                                                <i class="ph-duotone ph-clock text-slate-400 text-sm"></i> รอดึงข้อมูล/บันทึก
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="p-4 text-right">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="edit.php?id=<?= $act['id'] ?>" class="p-2.5 rounded-xl text-blue-600 bg-blue-50 hover:bg-blue-600 hover:text-white transition-colors shadow-sm" title="จัดการข้อมูลรายงาน">
                                                <i class="ph-duotone ph-note-pencil text-lg"></i>
                                            </a>
                                            <?php if ($has_report): ?>
                                                <a href="print_report.php?id=<?= $act['id'] ?>" target="_blank" rel="noopener noreferrer" class="p-2.5 rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-700 hover:text-white transition-colors shadow-sm" title="พิมพ์รายงาน">
                                                    <i class="ph-duotone ph-printer text-lg"></i>
                                                </a>
                                            <?php else: ?>
                                                <button type="button" disabled class="p-2.5 rounded-xl text-slate-300 bg-slate-50 cursor-not-allowed border border-slate-100">
                                                    <i class="ph-duotone ph-printer text-lg"></i>
                                                </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if (empty($activities)): ?>
                                <tr>
                                    <td colspan="5" class="p-12 text-center text-slate-500">
                                        <div class="flex flex-col items-center justify-center">
                                            <div class="w-20 h-20 bg-slate-50 rounded-full flex items-center justify-center mb-4">
                                                <i class="ph-duotone ph-folder-open text-4xl text-slate-300"></i>
                                            </div>
                                            <p class="font-light text-lg">ยังไม่มีข้อมูลกิจกรรม</p>
                                        </div>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
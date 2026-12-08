<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | DIGIT.CRRU</title>
    <link rel="stylesheet" href="../assets/css/kasalongkham.css">
    <link rel="stylesheet" href="../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js">
    </script>
    <!-- Dependencies for iCal support (No API Key needed) -->
    <script src="https://cdn.jsdelivr.net/npm/ical.js@1.5.0/build/ical.min.js">
    </script>
    <script src="https://cdn.jsdelivr.net/npm/@fullcalendar/icalendar@6.1.10/index.global.min.js">
    </script>
    <script>
        if (window.tailwind) tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                        heading: ['Kasalongkham', 'Prompt', 'sans-serif'],
                        kasalongkham: ['Kasalongkham', 'Prompt', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif']
                    },
                    animation: {
                        'blob': "blob 7s infinite",
                        'fade-in': 'fadeIn 0.5s ease-out forwards'
                    },
                    keyframes: {
                        blob: {
                            "0%": { transform: "translate(0px, 0px) scale(1)" },
                            "33%": { transform: "translate(30px, -50px) scale(1.1)" },
                            "66%": { transform: "translate(-20px, 20px) scale(0.9)" },
                            "100%": { transform: "translate(0px, 0px) scale(1)" }
                        },
                        fadeIn: {
                            '0%': { opacity: '0', transform: 'translateY(10px)' },
                            '100%': { opacity: '1', transform: 'translateY(0)' }
                        }
                    }
                }
            }
        }
    
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800;900&family=Prompt:wght@300;400;500;600;700;800&display=swap');
        body { background-color: #f8fafc; overflow: hidden; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        .glass-card { background: rgba(255, 255, 255, 0.7); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); border: 1px solid rgba(255, 255, 255, 0.5); }
    </style>
</head>
<body class="flex h-screen text-slate-800">
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col relative w-full h-full overflow-hidden">
        <!-- Animated Background Blobs -->
        <div class="fixed top-0 left-0 w-full h-full overflow-hidden pointer-events-none z-0">
            <div class="absolute top-[-10%] left-[-10%] w-96 h-96 bg-purple-500/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob"></div>
            <div class="absolute top-[20%] right-[-10%] w-96 h-96 bg-blue-500/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob" style="animation-delay: 2s"></div>
            <div class="absolute bottom-[-20%] left-[20%] w-96 h-96 bg-pink-500/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob" style="animation-delay: 4s"></div>
        </div>
        
        <!-- Mobile Header -->
        <header class="md:hidden bg-white/80 backdrop-blur-md border-b border-slate-100 text-slate-800 p-4 flex justify-between items-center z-20 shadow-sm relative">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-3 bg-slate-100 text-slate-700 rounded-xl hover:bg-slate-200 transition-colors mr-4 shadow-sm">
                    <i class="ph-bold ph-list text-2xl"></i>
                </button>
                <h1 class="text-xl font-light text-slate-800">DIGIT.ADMIN</h1>
            </div>
            <a href="logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-8 md:p-10 z-10 custom-scrollbar relative">
            <div class="max-w-screen-2xl mx-auto animate-fade-in w-full">
                
                <!-- Header -->
                <div class="flex flex-col md:flex-row md:justify-between md:items-end gap-4 mb-10">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-sm font-light mb-3">
                            <i class="ph-fill ph-squares-four"></i> ภาพรวมระบบ
                        </div>
                        <h1 class="text-3xl sm:text-4xl md:text-5xl font-light text-slate-900 tracking-tight">Dashboard</h1>
                        <p class="text-slate-500 font-light mt-2">ยินดีต้อนรับกลับมา! นี่คือสถิติภาพรวมทั้งหมดของระบบ</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3">
                        <a href="cast/" class="px-5 py-3 bg-gradient-to-r from-indigo-600 to-blue-600 text-white font-light rounded-2xl shadow-lg shadow-indigo-500/20 hover:shadow-indigo-500/30 hover:-translate-y-0.5 transition-all flex items-center gap-2 border border-indigo-400/30">
                            <i class="ph-bold ph-screencast text-[22px]"></i> นำเสนอขึ้นจอ (Cast)
                        </a>
                        <a href="reports/" class="px-5 py-3 bg-gradient-to-r from-emerald-600 to-teal-600 text-white font-light rounded-2xl shadow-lg shadow-emerald-500/20 hover:shadow-emerald-500/30 hover:-translate-y-0.5 transition-all flex items-center gap-2 border border-emerald-400/30">
                            <i class="ph-duotone ph-file-text text-[22px]"></i> รายงานผลโครงการ
                        </a>
                        <a href="activity/?v=1787803184513" class="px-5 py-3 bg-white border border-slate-200 text-slate-700 font-light rounded-2xl hover:bg-slate-50 hover:-translate-y-0.5 transition-all shadow-sm flex items-center gap-2">
                            <i class="ph-duotone ph-calendar-star text-[22px] text-indigo-500"></i> จัดการกิจกรรม
                        </a>
                    </div>
                </div>

                <?php
                // Fetch pending password reset requests
                $pending_resets = 0;
                try {
                    $pending_resets = $pdo->query("SELECT COUNT(*) FROM password_reset_requests WHERE status = 'pending'")->fetchColumn();
                } catch(Exception $e) {}
                
                // Fetch pending activity requests
                $pending_activities = 0;
                try {
                    $pending_activities = $pdo->query("SELECT COUNT(*) FROM activities WHERE approval_status = 'pending'")->fetchColumn();
                } catch(Exception $e) {}
                
                if ($pending_resets > 0 || $pending_activities > 0):
                ?>
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-10">
                    <?php if ($pending_resets > 0): ?>
                    <a href="students/reset_requests.php" class="block p-5 bg-gradient-to-r from-orange-500 to-red-500 text-white rounded-3xl shadow-lg shadow-orange-500/30 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group h-full">
                        <div class="absolute right-0 top-0 h-full w-64 bg-white/10 skew-x-12 -translate-x-full group-hover:animate-[slideRight_1s_ease-in-out_infinite]"></div>
                        <div class="flex items-center justify-between relative z-10 h-full">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-white/20 rounded-full shadow-inner flex items-center justify-center backdrop-blur-md shrink-0">
                                    <i class="ph-fill ph-warning-circle text-2xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-light text-white drop-shadow-md mb-1">คำร้องลืมรหัสผ่านใหม่!</h3>
                                    <p class="text-white/80 font-light text-sm">รอดำเนินการ: <?= $pending_resets ?> รายการ</p>
                                </div>
                            </div>
                            <div class="hidden sm:flex items-center gap-2 bg-white/20 text-white px-4 py-2 rounded-xl font-light backdrop-blur-md shrink-0 shadow-inner">
                                จัดการ <i class="ph-bold ph-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                    <?php endif; ?>
                    
                    <?php if ($pending_activities > 0): ?>
                    <a href="activity/" class="block p-5 bg-gradient-to-r from-purple-500 to-pink-600 text-white rounded-3xl shadow-lg shadow-purple-500/30 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 relative overflow-hidden group h-full">
                        <div class="absolute right-0 top-0 h-full w-64 bg-white/10 skew-x-12 -translate-x-full group-hover:animate-[slideRight_1s_ease-in-out_infinite]"></div>
                        <div class="flex items-center justify-between relative z-10 h-full">
                            <div class="flex items-center gap-4">
                                <div class="w-12 h-12 bg-white/20 rounded-full shadow-inner flex items-center justify-center backdrop-blur-md shrink-0">
                                    <i class="ph-fill ph-lightbulb text-2xl"></i>
                                </div>
                                <div>
                                    <h3 class="text-xl font-light text-white drop-shadow-md mb-1">คำร้องขอเปิดกิจกรรมใหม่!</h3>
                                    <p class="text-white/80 font-light text-sm">รอดำเนินการ: <?= $pending_activities ?> รายการ</p>
                                </div>
                            </div>
                            <div class="hidden sm:flex items-center gap-2 bg-white/20 text-white px-4 py-2 rounded-xl font-light backdrop-blur-md shrink-0 shadow-inner">
                                จัดการ <i class="ph-bold ph-arrow-right"></i>
                            </div>
                        </div>
                    </a>
                    <?php endif; ?>
                </div>
                <style>
                    /* Custom Styles for FullCalendar List View */
        .fc-theme-standard .fc-list {
            border: 1px solid #f1f5f9;
            border-radius: 12px;
            overflow: hidden;
        }
        .fc-list-day-cushion {
            background-color: #f8fafc !important;
            padding: 12px 16px !important;
        }
        .fc-list-day-text, .fc-list-day-side-text {
            font-size: 1rem;
            font-weight: 300;
            color: #1e293b;
            text-decoration: none !important;
        }
        .fc-list-event-time {
            color: #64748b;
            font-weight: 300;
            padding: 14px 16px !important;
            width: 110px;
        }
        .fc-list-event-title {
            font-weight: 300;
            color: #334155;
            padding: 14px 16px !important;
        }
        .fc-list-event:hover td {
            background-color: #f1f5f9;
            cursor: pointer;
        }
        .fc-list-event-graphic {
            padding: 14px 0 14px 16px !important;
        }
        .fc-list-empty {
            background-color: #f8fafc !important;
            color: #94a3b8 !important;
        }
        
        @keyframes slideRight {
                        100% { transform: translateX(300%); }
                    }
                </style>
                <?php endif; ?>

                    </div>

                <!-- Calendar Section -->
                <div class="mb-12">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-5">
                        <div class="flex items-center gap-2.5 flex-wrap">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center shrink-0">
                                <i class="ph-bold ph-calendar-blank text-lg"></i>
                            </div>
                            <h2 class="text-xl sm:text-2xl font-light text-slate-800 tracking-tight">ปฏิทินกิจกรรมคณะ</h2>
                            <span id="gcalSyncBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-light bg-slate-100 text-slate-500 border border-slate-200/80">
                                <i class="ph-bold ph-spinner animate-spin text-indigo-500"></i>
                                <span>กำลังโหลดปฏิทิน...</span>
                            </span>
                        </div>

                        <div class="flex items-center gap-2.5 flex-wrap">
                            <div class="flex items-center gap-2.5 text-[11px] text-slate-500 font-light flex-wrap">
                                <span class="inline-flex items-center gap-1"><span style="width:9px;height:9px;border-radius:9999px;background:#f97316;display:inline-block;"></span>DIGIT</span>
                                <span class="inline-flex items-center gap-1"><span style="width:9px;height:9px;border-radius:9999px;background:#8e24aa;display:inline-block;"></span>คณบดี</span>
                                <span class="inline-flex items-center gap-1"><span style="width:9px;height:9px;border-radius:9999px;background:#7cb342;display:inline-block;"></span>กิจการฯ</span>
                                <span class="inline-flex items-center gap-1"><span style="width:9px;height:9px;border-radius:9999px;background:#d81b60;display:inline-block;"></span>วิชาการ</span>
                            </div>
                            <button type="button" id="btnRefreshFacultyCal" onclick="refreshFacultyCalendar()" class="px-3 py-1.5 rounded-xl bg-white hover:bg-slate-50 text-slate-600 border border-slate-200 text-xs font-normal inline-flex items-center gap-1.5 cursor-pointer transition-colors shadow-xs" title="ดึงข้อมูลปฏิทินล่าสุดจาก Google Calendar">
                                <i id="iconRefreshFacultyCal" class="ph-bold ph-arrows-clockwise text-sm text-indigo-600"></i>
                                <span>รีเฟรช</span>
                            </button>
                        </div>
                    </div>
                    <div class="glass-card p-4 sm:p-6 rounded-[28px] shadow-sm border border-slate-200/60 overflow-hidden relative bg-white">
                        <div id="dashboard-calendar"></div>
                    </div>
                </div>

                <!-- 6 Stat Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-6 gap-4 sm:gap-6 mb-12">
                    <div class="glass-card p-6 rounded-[28px] shadow-lg shadow-blue-500/10 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-center text-center group border-t border-l border-white/50 relative overflow-hidden">
                        <div class="absolute -right-6 -top-6 w-24 h-24 bg-gradient-to-br from-blue-400 to-indigo-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-blue-500 to-indigo-600 text-white flex items-center justify-center mb-4 shadow-lg shadow-blue-500/30 z-10">
                            <i class="ph-bold ph-globe-hemisphere-west text-2xl"></i>
                        </div>
                        <h3 class="text-4xl font-light text-slate-800 font-outfit mb-1 z-10"><?= number_format($system_visits) ?></h3>
                        <span class="text-xs font-light text-slate-500 uppercase tracking-wide z-10">จำนวนการเข้าชมเว็บ</span>
                    </div>
                    
                    <div class="glass-card p-6 rounded-[28px] shadow-lg shadow-purple-500/10 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-center text-center group border-t border-l border-white/50 relative overflow-hidden">
                        <div class="absolute -right-6 -top-6 w-24 h-24 bg-gradient-to-br from-purple-400 to-pink-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-purple-500 to-pink-600 text-white flex items-center justify-center mb-4 shadow-lg shadow-purple-500/30 z-10">
                            <i class="ph-bold ph-lightning text-2xl"></i>
                        </div>
                        <h3 class="text-4xl font-light text-slate-800 font-outfit mb-1 z-10"><?= number_format($total_activities) ?></h3>
                        <span class="text-xs font-light text-slate-500 uppercase tracking-wide z-10">กิจกรรมทั้งหมด</span>
                    </div>

                    <div class="glass-card p-6 rounded-[28px] shadow-lg shadow-emerald-500/10 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-center text-center group border-t border-l border-white/50 relative overflow-hidden">
                        <div class="absolute -right-6 -top-6 w-24 h-24 bg-gradient-to-br from-emerald-400 to-teal-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-emerald-500 to-teal-600 text-white flex items-center justify-center mb-4 shadow-lg shadow-emerald-500/30 z-10">
                            <i class="ph-bold ph-users-three text-2xl"></i>
                        </div>
                        <h3 class="text-4xl font-light text-slate-800 font-outfit mb-1 z-10"><?= number_format($total_registered) ?></h3>
                        <span class="text-xs font-light text-slate-500 uppercase tracking-wide z-10">นักศึกษาในระบบ</span>
                    </div>

                    <div class="glass-card p-6 rounded-[28px] shadow-lg shadow-amber-500/10 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-center text-center group border-t border-l border-white/50 relative overflow-hidden">
                        <div class="absolute -right-6 -top-6 w-24 h-24 bg-gradient-to-br from-amber-400 to-orange-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-amber-500 to-orange-600 text-white flex items-center justify-center mb-4 shadow-lg shadow-amber-500/30 z-10">
                            <i class="ph-bold ph-check-square-offset text-2xl"></i>
                        </div>
                        <h3 class="text-4xl font-light text-slate-800 font-outfit mb-1 z-10"><?= number_format($total_checkins) ?></h3>
                        <span class="text-xs font-light text-slate-500 uppercase tracking-wide z-10">การเช็กชื่อทั้งหมด</span>
                    </div>

                    <div class="glass-card p-6 rounded-[28px] shadow-lg shadow-sky-500/10 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-center text-center group border-t border-l border-white/50 relative overflow-hidden">
                        <div class="absolute -right-6 -top-6 w-24 h-24 bg-gradient-to-br from-sky-400 to-cyan-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-sky-500 to-cyan-600 text-white flex items-center justify-center mb-4 shadow-lg shadow-sky-500/30 z-10">
                            <i class="ph-bold ph-trend-up text-2xl"></i>
                        </div>
                        <h3 class="text-4xl font-light text-slate-800 font-outfit mb-1 z-10"><?= $participation_rate ?>%</h3>
                        <span class="text-xs font-light text-slate-500 uppercase tracking-wide z-10">อัตราการเข้าร่วมเฉลี่ย</span>
                    </div>
                    
                    <a href="shirt_orders/" class="block glass-card p-6 rounded-[28px] shadow-lg shadow-orange-500/10 hover:shadow-xl hover:-translate-y-1 transition-all duration-300 flex flex-col items-center justify-center text-center group border-t border-l border-white/50 relative overflow-hidden">
                        <div class="absolute -right-6 -top-6 w-24 h-24 bg-gradient-to-br from-orange-400 to-red-500 rounded-full opacity-20 group-hover:scale-150 transition-transform duration-500"></div>
                        <div class="w-14 h-14 rounded-2xl bg-gradient-to-br from-orange-500 to-red-600 text-white flex items-center justify-center mb-4 shadow-lg shadow-orange-500/30 z-10">
                            <i class="ph-bold ph-t-shirt text-2xl"></i>
                        </div>
                        <h3 class="text-4xl font-light text-slate-800 font-outfit mb-1 z-10"><?= number_format($total_shirt_orders) ?></h3>
                        <span class="text-xs font-light text-slate-500 uppercase tracking-wide z-10">ยอดสั่งจองเสื้อ</span>
                    </a>
                </div>

                <!-- Executive Charts Section -->
                <div class="grid grid-cols-1 xl:grid-cols-3 gap-6 sm:gap-8 mb-12">
                    <!-- Line Chart: Participation Trend (Takes 2 columns on lg) -->
                    <div class="glass-card p-5 sm:p-6 rounded-[28px] shadow-sm border border-slate-200/60 xl:col-span-2 relative flex flex-col h-full overflow-hidden">
                        <div class="flex items-center gap-2 mb-6">
                            <div class="w-8 h-8 rounded-lg bg-indigo-100 text-indigo-600 flex items-center justify-center">
                                <i class="ph-bold ph-chart-line-up text-lg"></i>
                            </div>
                            <h2 class="text-lg sm:text-xl font-light text-slate-800 tracking-tight">แนวโน้มการเข้าร่วมกิจกรรม</h2>
                        </div>
                        <div class="w-full h-[250px] sm:h-72">
                            <canvas id="trendChart"></canvas>
                        </div>
                    </div>

                    <!-- Doughnut Chart: Major Distribution -->
                    <div class="glass-card p-5 sm:p-6 rounded-[28px] shadow-sm border border-slate-200/60 relative overflow-hidden flex flex-col h-full">
                        <div class="flex items-center gap-2 mb-6">
                            <div class="w-8 h-8 rounded-lg bg-pink-100 text-pink-600 flex items-center justify-center">
                                <i class="ph-bold ph-chart-pie-slice text-lg"></i>
                            </div>
                            <h2 class="text-lg sm:text-xl font-light text-slate-800 tracking-tight">สัดส่วนนักศึกษาตามสาขา</h2>
                        </div>
                        <div class="w-full h-[250px] sm:h-72 flex justify-center relative">
                            <canvas id="majorChart"></canvas>
                        </div>
                    </div>

                    <!-- Bar Chart: Top 5 Popular Activities (Takes 2 columns) -->
                    <div class="glass-card p-5 sm:p-6 rounded-[28px] shadow-sm border border-slate-200/60 xl:col-span-2 relative flex flex-col h-full overflow-hidden">
                        <div class="flex items-center gap-2 mb-6">
                            <div class="w-8 h-8 rounded-lg bg-amber-100 text-amber-600 flex items-center justify-center">
                                <i class="ph-bold ph-trophy text-lg"></i>
                            </div>
                            <h2 class="text-lg sm:text-xl font-light text-slate-800 tracking-tight">5 อันดับกิจกรรมยอดฮิต</h2>
                        </div>
                        <div class="w-full h-[250px] sm:h-80">
                            <canvas id="topActChart"></canvas>
                        </div>
                    </div>

                    <!-- Bar Chart: Top 5 Highest Evaluated Activities (Takes 1 column) -->
                    <div class="glass-card p-5 sm:p-6 rounded-[28px] shadow-sm border border-slate-200/60 lg:col-span-1 relative overflow-hidden">
                        <div class="flex items-center gap-2 mb-6">
                            <div class="w-8 h-8 rounded-lg bg-emerald-100 text-emerald-600 flex items-center justify-center">
                                <i class="ph-bold ph-star text-lg"></i>
                            </div>
                            <h2 class="text-lg sm:text-xl font-light text-slate-800 tracking-tight">5 อันดับคะแนนประเมินสูงสุด</h2>
                        </div>
                        <div class="w-full h-[250px] sm:h-80">
                            <canvas id="topEvalChart"></canvas>
                        </div>
                    </div>
                </div>
                

                <!-- Latest Activities -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 mb-6">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-lg bg-blue-100 text-blue-600 flex items-center justify-center">
                            <i class="ph-bold ph-calendar-star text-lg"></i>
                        </div>
                        <h2 class="text-2xl font-light text-slate-800 tracking-tight">กิจกรรมล่าสุดที่เปิดให้ลงทะเบียน</h2>
                    </div>
                    <div class="relative w-full sm:w-80">
                        <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                        <input type="text" id="searchActivity" oninput="filterDashboardActivities()" placeholder="ค้นหาชื่อกิจกรรม..." class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all placeholder:text-slate-400 shadow-sm">
                    </div>
                </div>
                
                <div class="flex flex-col gap-4 mb-14" id="activity-list-container">
                    <?php foreach($activities as $index => $act): ?>
                        <?php 
                        $isOpen = $act['status'] == 'open';
                        $sideBg = $isOpen ? 'bg-indigo-600' : 'bg-slate-800';
                        $badgeBg = $isOpen ? 'bg-white/20 text-white border-white/30' : 'bg-slate-700 text-slate-300 border-slate-600';
                        ?>
                        <a href="activity/view.php?id=<?= $act['id'] ?>" class="bg-white rounded-2xl shadow-sm hover:shadow-lg transition-all duration-300 overflow-hidden border border-slate-200 flex flex-col sm:flex-row group relative activity-card block cursor-pointer hover:-translate-y-0.5">
                            <div class="sm:w-52 <?= $sideBg ?> relative p-6 flex flex-col justify-center items-center sm:items-start shrink-0">
                                <div class="z-10 text-center sm:text-left">
                                    <span class="<?= $badgeBg ?> text-[11px] font-medium px-3.5 py-1.5 rounded-full shadow-sm uppercase tracking-wider flex items-center gap-2 border">
                                        <span class="w-2 h-2 rounded-full <?= $isOpen ? 'bg-emerald-400 animate-pulse' : 'bg-slate-400' ?>"></span>
                                        <?= $isOpen ? 'เปิดรับสมัคร' : 'ปิดรับสมัคร' ?>
                                    </span>
                                </div>
                                <div class="absolute -right-6 -bottom-8 opacity-10 pointer-events-none transform transition-transform group-hover:scale-125 duration-500">
                                    <i class="ph-fill ph-ticket text-9xl text-white"></i>
                                </div>
                            </div>
                            
                            <div class="p-6 sm:p-7 flex-1 flex flex-col sm:flex-row sm:items-center justify-between gap-6 relative z-10 bg-white">
                                <div class="flex-1">
                                    <h3 class="font-medium text-xl text-slate-800 line-clamp-2 mb-3 group-hover:text-indigo-600 transition-colors leading-snug activity-title"><?= htmlspecialchars($act['title']) ?></h3>
                                    
                                      <div class="flex flex-wrap items-center gap-3">
                                          <div class="flex items-center gap-2 text-slate-600 text-sm bg-slate-50 px-3.5 py-1.5 rounded-xl border border-slate-200 shadow-xs">
                                              <i class="ph-fill ph-calendar-blank text-indigo-500 text-base"></i>
                                              <span><?= htmlspecialchars($act['date']) ?></span>
                                          </div>
                                          
                                          <?php if($act['checkin_count'] > 0): ?>
                                          <div class="flex flex-wrap items-center gap-2">
                                              <span class="flex items-center gap-1 bg-blue-50 text-blue-700 px-2.5 py-1 rounded-lg border border-blue-200 text-xs">
                                                  <i class="ph-bold ph-gender-male"></i> ชาย <?= $act['male_count'] ?>
                                              </span>
                                              <span class="flex items-center gap-1 bg-pink-50 text-pink-700 px-2.5 py-1 rounded-lg border border-pink-200 text-xs">
                                                  <i class="ph-bold ph-gender-female"></i> หญิง <?= $act['female_count'] ?>
                                              </span>
                                              
                                              <?php if($act['year1_count'] > 0): ?>
                                                  <span class="bg-slate-50 text-slate-600 px-2.5 py-1 rounded-lg border border-slate-200 text-xs">ปี 1: <?= $act['year1_count'] ?></span>
                                              <?php endif; ?>
                                              <?php if($act['year2_count'] > 0): ?>
                                                  <span class="bg-slate-50 text-slate-600 px-2.5 py-1 rounded-lg border border-slate-200 text-xs">ปี 2: <?= $act['year2_count'] ?></span>
                                              <?php endif; ?>
                                              <?php if($act['year3_count'] > 0): ?>
                                                  <span class="bg-slate-50 text-slate-600 px-2.5 py-1 rounded-lg border border-slate-200 text-xs">ปี 3: <?= $act['year3_count'] ?></span>
                                              <?php endif; ?>
                                              <?php if($act['year4_count'] > 0): ?>
                                                  <span class="bg-slate-50 text-slate-600 px-2.5 py-1 rounded-lg border border-slate-200 text-xs">ปี 4+: <?= $act['year4_count'] ?></span>
                                              <?php endif; ?>
                                          </div>
                                          <?php endif; ?>
                                      </div>
                                </div>
                                
                                <div class="sm:pl-8 sm:border-l border-slate-100 flex items-center justify-between sm:flex-col sm:items-end shrink-0 min-w-[140px]">
                                    <span class="text-[11px] font-medium text-slate-400 mb-2 uppercase tracking-wider bg-slate-50 px-3 py-1 rounded-full border border-slate-200">ยอดเช็กชื่อ</span>
                                    <div class="flex items-baseline gap-1.5 bg-slate-50 px-4 py-2.5 rounded-2xl border border-slate-200 group-hover:border-indigo-200 transition-colors">
                                        <span class="text-indigo-600 text-4xl font-semibold font-outfit tracking-tight"><?= $act['checkin_count'] ?></span>
                                        <span class="text-sm font-normal text-slate-500">คน</span>
                                    </div>
                                </div>
                            </div>
                        </a>
                    <?php endforeach; ?>
                    
                    <?php if(empty($activities)): ?>
                        <div class="py-16 text-center bg-white/80 backdrop-blur-md rounded-3xl border border-slate-200/60 shadow-sm flex flex-col items-center justify-center">
                            <i class="ph-duotone ph-calendar-x text-6xl text-slate-300 mb-4 drop-shadow-md"></i>
                            <p class="text-slate-600 font-light text-lg">ไม่มีกิจกรรมที่เปิดลงทะเบียน</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Pagination for Activities (Hidden if few) -->
                <div id="activityPagination" class="bg-white/80 backdrop-blur-md rounded-2xl p-4 border border-slate-200/60 shadow-sm flex justify-between items-center hidden mb-14 gap-4">
                    <span class="text-sm font-light text-slate-500 bg-slate-100 px-4 py-2 rounded-xl" id="actPageInfo">หน้า 1 / 1</span>
                    <div class="flex gap-2">
                        <button type="button" id="btn-act-prev" onclick="prevActPage()" class="px-5 py-2 bg-white border border-slate-200 rounded-xl text-sm font-light text-slate-600 hover:bg-slate-50 disabled:opacity-40 transition-all shadow-sm">ก่อนหน้า</button>
                        <button type="button" id="btn-act-next" onclick="nextActPage()" class="px-5 py-2 bg-slate-900 border border-slate-900 rounded-xl text-sm font-light text-white hover:bg-black disabled:opacity-40 transition-all shadow-sm">ถัดไป</button>
                    </div>
                </div>

                <!-- Section: ภาพรวมยอดสั่งซื้อ -->


            </div>
        </main>
    </div>

    <!-- Scripts -->
    <script>
        // Initialize FullCalendar with Instant DIGIT Render + Cached Parallel Google Calendar Batch
        let facultyCalendarInstance = null;
        let activeGoogleEventSources = [];
        let activeGoogleBlobUrls = [];
        const GCAL_SESSION_CACHE_KEY = 'digit_gcal_batch_v2';
        const GCAL_SESSION_TTL_MS = 5 * 60 * 1000; // 5 minutes instant browser cache

        const FC_LOCALE_TH = {
            code: 'th',
            week: { dow: 1, doy: 4 },
            buttonText: { prev: 'ก่อนหน้า', next: 'ถัดไป', prevYear: 'ปีก่อนหน้า', nextYear: 'ปีถัดไป', year: 'ปี', today: 'วันนี้', month: 'เดือน', week: 'สัปดาห์', day: 'วัน', list: 'กำหนดการ' },
            weekText: 'สัปดาห์',
            allDayText: 'ตลอดวัน',
            moreLinkText: 'เพิ่มเติม',
            noEventsText: 'ไม่มีกิจกรรมที่จะแสดง'
        };

        const GCAL_SOURCE_STYLES = [
            { key: 'dean',     color: '#8e24aa', textColor: '#ffffff' },
            { key: 'affairs',  color: '#7cb342', textColor: '#ffffff' },
            { key: 'academic', color: '#d81b60', textColor: '#ffffff' }
        ];

        function setGcalSyncBadge(state, text) {
            const badge = document.getElementById('gcalSyncBadge');
            if (!badge) return;
            if (state === 'loading') {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-light bg-indigo-50 text-indigo-600 border border-indigo-200/80';
                badge.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-indigo-500"></i><span>' + escapeHTML(text || 'กำลังซิงค์ปฏิทิน...') + '</span>';
            } else if (state === 'ok') {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-light bg-emerald-50 text-emerald-700 border border-emerald-200/80';
                badge.innerHTML = '<i class="ph-fill ph-check-circle text-emerald-500"></i><span>' + escapeHTML(text || 'ซิงค์แล้ว') + '</span>';
            } else {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-light bg-amber-50 text-amber-700 border border-amber-200/80';
                badge.innerHTML = '<i class="ph-bold ph-warning-circle text-amber-500"></i><span>' + escapeHTML(text || 'โหลดปฏิทิน Google ไม่สำเร็จ') + '</span>';
            }
        }

        function applyGoogleCalendarBatch(calendarsObj) {
            if (!facultyCalendarInstance || !calendarsObj) return;
            // Clean up any previous Google event sources & Blob URLs
            activeGoogleEventSources.forEach(src => {
                try { src.remove(); } catch (e) {}
            });
            activeGoogleEventSources = [];
            activeGoogleBlobUrls.forEach(u => {
                try { URL.revokeObjectURL(u); } catch (e) {}
            });
            activeGoogleBlobUrls = [];

            facultyCalendarInstance.batchRendering(() => {
                GCAL_SOURCE_STYLES.forEach(cfg => {
                    const icsText = calendarsObj[cfg.key];
                    if (typeof icsText === 'string' && icsText.indexOf('BEGIN:VCALENDAR') !== -1) {
                        const blob = new Blob([icsText], { type: 'text/calendar;charset=utf-8' });
                        const blobUrl = URL.createObjectURL(blob);
                        activeGoogleBlobUrls.push(blobUrl);
                        const added = facultyCalendarInstance.addEventSource({
                            url: blobUrl,
                            format: 'ics',
                            className: 'google-cal-event',
                            color: cfg.color,
                            textColor: cfg.textColor
                        });
                        if (added) activeGoogleEventSources.push(added);
                    }
                });
            });
        }

        async function loadFacultyGoogleCalendars(forceRefresh = false) {
            if (!facultyCalendarInstance) return;

            // 1. Instant browser sessionStorage cache hit (~0ms)
            if (!forceRefresh) {
                try {
                    const cachedRaw = sessionStorage.getItem(GCAL_SESSION_CACHE_KEY);
                    if (cachedRaw) {
                        const cached = JSON.parse(cachedRaw);
                        if (cached && cached.calendars && (Date.now() - Number(cached.savedAt || 0)) < GCAL_SESSION_TTL_MS) {
                            applyGoogleCalendarBatch(cached.calendars);
                            const tLabel = cached.cachedAt ? cached.cachedAt.substring(11, 16) : '';
                            setGcalSyncBadge('ok', tLabel ? ('พร้อมใช้งาน (อัปเดต ' + tLabel + ')') : 'พร้อมใช้งาน');
                            return;
                        }
                    }
                } catch (e) {}
            }

            const btn = document.getElementById('btnRefreshFacultyCal');
            const icon = document.getElementById('iconRefreshFacultyCal');
            if (btn) btn.disabled = true;
            if (icon) icon.classList.add('animate-spin');
            setGcalSyncBadge('loading', forceRefresh ? 'กำลังดึงปฏิทินล่าสุด...' : 'กำลังซิงค์ปฏิทิน...');

            try {
                const url = '../api/get_google_cal.php?mode=batch' + (forceRefresh ? '&refresh=1&t=' + Date.now() : '');
                const res = await fetch(url, { credentials: 'same-origin' });
                if (!res.ok) throw new Error('HTTP ' + res.status);
                const data = await res.json();
                if (data && data.success && data.calendars) {
                    applyGoogleCalendarBatch(data.calendars);
                    try {
                        sessionStorage.setItem(GCAL_SESSION_CACHE_KEY, JSON.stringify({
                            savedAt: Date.now(),
                            cachedAt: data.cached_at || '',
                            calendars: data.calendars
                        }));
                    } catch (e) {}
                    const tLabel = data.cached_at ? String(data.cached_at).substring(11, 16) : '';
                    setGcalSyncBadge('ok', tLabel ? ('พร้อมใช้งาน (อัปเดต ' + tLabel + ')') : 'พร้อมใช้งาน');
                } else {
                    setGcalSyncBadge('warn', 'ไม่สามารถโหลดปฏิทิน Google ได้');
                }
            } catch (err) {
                setGcalSyncBadge('warn', 'เชื่อมต่อปฏิทิน Google ไม่สำเร็จ');
            } finally {
                if (btn) btn.disabled = false;
                if (icon) icon.classList.remove('animate-spin');
            }
        }

        function refreshFacultyCalendar() {
            try { sessionStorage.removeItem(GCAL_SESSION_CACHE_KEY); } catch (e) {}
            loadFacultyGoogleCalendars(true);
        }

        document.addEventListener('DOMContentLoaded', function() {
            var calendarEl = document.getElementById('dashboard-calendar');
            if (calendarEl && typeof FullCalendar !== 'undefined') {
                var isMobileCal = window.innerWidth < 768;
                facultyCalendarInstance = new FullCalendar.Calendar(calendarEl, {
                    initialView: isMobileCal ? 'listMonth' : 'dayGridMonth',
                    locales: [FC_LOCALE_TH],
                    locale: 'th',
                    allDayText: 'ตลอดวัน',
                    
                    // Render DIGIT DB events immediately (0ms), then merge cached Google Calendar batch
                    eventSources: [
                        {
                            events: <?= $calendar_events_json ?>
                        }
                    ],
                    
                    headerToolbar: {
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,timeGridWeek,listMonth'
                    },
                    buttonText: {
                        today: 'วันนี้',
                        month: 'เดือน',
                        week: 'สัปดาห์',
                        list: 'กำหนดการ'
                    },
                    height: 'auto',
                    themeSystem: 'standard',
                    eventClick: function(info) {
                        info.jsEvent.preventDefault();

                        let isAllDay = info.event.allDay;
                        let options = { year: 'numeric', month: 'long', day: 'numeric' };
                        if (!isAllDay) {
                            options.hour = '2-digit';
                            options.minute = '2-digit';
                        }
                        
                        let start = info.event.start ? info.event.start.toLocaleDateString('th-TH', options) : '';
                        let end = '';
                        if (info.event.end) {
                            let endDate = info.event.end;
                            if (isAllDay) {
                                endDate = new Date(endDate.getTime() - 1);
                            }
                            if (info.event.start && endDate.getTime() > info.event.start.getTime() && endDate.getDate() !== info.event.start.getDate()) {
                                end = ' ถึง ' + endDate.toLocaleDateString('th-TH', options);
                            } else if (!isAllDay) {
                                end = ' ถึง ' + endDate.toLocaleDateString('th-TH', { hour: '2-digit', minute: '2-digit' });
                            }
                        }

                        let safeTitle = escapeHTML(info.event.title || '');
                        let desc = escapeHTML(info.event.extendedProps.description || '');
                        let loc = escapeHTML(info.event.extendedProps.location || '');
                        
                        let htmlContent = `
                            <div class="text-left mt-2 text-[14px]">
                                <p class="mb-2 text-slate-700"><strong><i class="ph-fill ph-calendar-blank text-indigo-500 mr-1"></i> วันเวลา:</strong> ${escapeHTML(start + end)}</p>
                                ${loc ? `<p class="mb-2 text-slate-700"><strong><i class="ph-fill ph-map-pin text-red-500 mr-1"></i> สถานที่:</strong> ${loc}</p>` : ''}
                                ${desc ? `<hr class="my-3 border-slate-100"><div class="text-slate-600 bg-slate-50 p-3 rounded-lg border border-slate-100 whitespace-pre-line">${desc}</div>` : ''}
                            </div>
                        `;

                        Swal.fire({
                            title: `<div class="font-light text-slate-800 text-lg leading-tight mt-2">${safeTitle}</div>`,
                            html: htmlContent,
                            showCancelButton: !!info.event.url,
                            showConfirmButton: true,
                            confirmButtonText: info.event.url ? '<i class="ph-bold ph-arrow-square-out mr-1"></i> ดูรายละเอียด' : 'ปิดหน้าต่าง',
                            confirmButtonColor: info.event.url ? (info.event.backgroundColor || '#f97316') : '#64748b',
                            cancelButtonText: 'ปิด',
                            cancelButtonColor: '#e2e8f0',
                            customClass: {
                                cancelButton: 'text-slate-600'
                            }
                        }).then((result) => {
                            if (result.isConfirmed && info.event.url) {
                                if (info.event.url.startsWith('http')) {
                                    window.open(info.event.url, '_blank', 'noopener,noreferrer');
                                } else {
                                    window.location.href = info.event.url;
                                }
                            }
                        });
                    }
                });
                facultyCalendarInstance.render();

                // Load cached Google Calendar batch right after first paint
                loadFacultyGoogleCalendars(false);
                
                // Only switch view when crossing the 768px breakpoint (avoid re-render on every pixel)
                window.addEventListener('resize', function() {
                    var nowMobile = window.innerWidth < 768;
                    if (nowMobile !== isMobileCal) {
                        isMobileCal = nowMobile;
                        facultyCalendarInstance.changeView(isMobileCal ? 'listMonth' : 'dayGridMonth');
                    }
                });
            }
        });

        // Pagination logic for activities
        let actAllCards = Array.from(document.querySelectorAll('.activity-card'));
        let actFilteredCards = [...actAllCards];
        const actItemsPerPage = 5;
        let actCurrentPage = 1;
        let actTotalPages = Math.ceil(actFilteredCards.length / actItemsPerPage) || 1;

        function filterDashboardActivities() {
            const term = document.getElementById('searchActivity').value.toLowerCase().trim();
            if(!term) {
                actFilteredCards = [...actAllCards];
            } else {
                actFilteredCards = actAllCards.filter(card => {
                    const title = card.querySelector('.activity-title').innerText.toLowerCase();
                    return title.includes(term);
                });
            }
            actCurrentPage = 1;
            actTotalPages = Math.ceil(actFilteredCards.length / actItemsPerPage) || 1;
            showActPage(1);
        }

        function showActPage(page) {
            if (actAllCards.length === 0) return;
            
            renderActivities();
        }

        function renderActivities() {
            actAllCards.forEach(card => card.style.display = 'none');
            const start = (actCurrentPage - 1) * actItemsPerPage;
            const end = start + actItemsPerPage;
            
            actFilteredCards.forEach((card, index) => {
                if(index >= start && index < end) {
                    card.style.display = 'flex';
                }
            });

            function renderPagination() {
                if (actTotalPages <= 1) {
                    document.getElementById('activityPagination').classList.add('hidden');
                    return;
                }
                document.getElementById('activityPagination').classList.remove('hidden');
                document.getElementById('actPageInfo').innerText = `หน้า ${actCurrentPage} / ${actTotalPages}`;
                document.getElementById('btn-act-prev').disabled = actCurrentPage === 1;
                document.getElementById('btn-act-next').disabled = actCurrentPage === actTotalPages;
            }

            renderPagination();
            
            // Handle empty search results
            const container = document.getElementById('activity-list-container');
            let emptyMsg = document.getElementById('act-empty-msg');
            if (actFilteredCards.length === 0 && actAllCards.length > 0) {
                if (!emptyMsg) {
                    emptyMsg = document.createElement('div');
                    emptyMsg.id = 'act-empty-msg';
                    emptyMsg.className = 'py-16 text-center bg-white/80 backdrop-blur-md rounded-3xl border border-slate-200/60 shadow-sm flex flex-col items-center justify-center';
                    emptyMsg.innerHTML = '<i class="ph-duotone ph-magnifying-glass text-6xl text-slate-300 mb-4 drop-shadow-md"></i><p class="text-slate-600 font-light text-lg">ไม่พบกิจกรรมที่ค้นหา</p>';
                    container.appendChild(emptyMsg);
                }
                document.getElementById('activityPagination').classList.add('hidden');
            } else {
                if (emptyMsg) emptyMsg.remove();
            }
        }

        function prevActPage() { if (actCurrentPage > 1) { actCurrentPage--; showActPage(actCurrentPage); } }
        function nextActPage() { if (actCurrentPage < actTotalPages) { actCurrentPage++; showActPage(actCurrentPage); } }

        showActPage(1);

        // -------------------------------------------------------------
        // Chart.js Executive Dashboard Initialization
        // -------------------------------------------------------------
        Chart.defaults.font.family = "'Prompt', sans-serif";
        Chart.defaults.color = '#64748b';
        Chart.defaults.scale.grid.color = 'rgba(226, 232, 240, 0.5)';
        
        // Data from PHP
        const trendLabels = <?= json_encode($trend_labels ?? []) ?>;
        const trendData = <?= json_encode($trend_data ?? []) ?>;
        
        const topActLabels = <?= json_encode($top_act_labels ?? []) ?>;
        const topActData = <?= json_encode($top_act_data ?? []) ?>;
        
        const majorLabels = <?= json_encode($major_labels ?? []) ?>;
        const majorData = <?= json_encode($major_data ?? []) ?>;

        // 1. Trend Chart (Line)
        const ctxTrend = document.getElementById('trendChart');
        if (ctxTrend) {
            const gradientTrend = ctxTrend.getContext('2d').createLinearGradient(0, 0, 0, 300);
            gradientTrend.addColorStop(0, 'rgba(99, 102, 241, 0.4)'); // Indigo-500
            gradientTrend.addColorStop(1, 'rgba(99, 102, 241, 0)');
            
            new Chart(ctxTrend, {
                type: 'line',
                data: {
                    labels: trendLabels,
                    datasets: [{
                        label: 'จำนวนคนเข้าเช็กชื่อ',
                        data: trendData,
                        borderColor: '#6366f1',
                        backgroundColor: gradientTrend,
                        borderWidth: 3,
                        pointBackgroundColor: '#ffffff',
                        pointBorderColor: '#6366f1',
                        pointBorderWidth: 2,
                        pointRadius: 4,
                        pointHoverRadius: 6,
                        fill: true,
                        tension: 0.4 // Smooth curve
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            titleFont: { size: 13, family: 'Prompt' },
                            bodyFont: { size: 14, family: 'Prompt', weight: 'bold' },
                            padding: 12,
                            cornerRadius: 12,
                            displayColors: false
                        }
                    },
                    scales: {
                        y: { beginAtZero: true, border: { display: false } },
                        x: { border: { display: false }, grid: { display: false } }
                    }
                }
            });
        }

        // 2. Major Distribution Chart (Doughnut)
        const ctxMajor = document.getElementById('majorChart');
        if (ctxMajor) {
            new Chart(ctxMajor, {
                type: 'doughnut',
                data: {
                    labels: majorLabels,
                    datasets: [{
                        data: majorData,
                        backgroundColor: [
                            '#ec4899', '#8b5cf6', '#3b82f6', '#10b981', '#f59e0b', '#64748b', '#ef4444'
                        ],
                        borderWidth: 0,
                        hoverOffset: 4
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    cutout: '70%',
                    plugins: {
                        legend: { 
                            position: 'right',
                            labels: {
                                usePointStyle: true,
                                padding: 20,
                                font: { size: 12, family: 'Prompt' }
                            }
                        },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.9)',
                            titleFont: { size: 13, family: 'Prompt' },
                            bodyFont: { size: 14, family: 'Prompt', weight: 'bold' },
                            padding: 12,
                            cornerRadius: 12,
                            callbacks: {
                                label: function(context) {
                                    let label = context.label || '';
                                    if (label) label += ': ';
                                    if (context.parsed !== null) label += context.parsed + ' คน';
                                    return label;
                                }
                            }
                        }
                    }
                }
            });
        }

        // 3. Top Activities Chart (Bar) - Modern Horizontal Design
        const ctxTopAct = document.getElementById('topActChart');
        if (ctxTopAct) {
            const gradientBar = ctxTopAct.getContext('2d').createLinearGradient(0, 0, 400, 0);
            gradientBar.addColorStop(0, '#f59e0b'); // Amber-500
            gradientBar.addColorStop(1, '#fde047'); // Yellow-300 (More vibrant gradient)
            
            new Chart(ctxTopAct, {
                type: 'bar',
                data: {
                    labels: topActLabels,
                    datasets: [{
                        label: 'จำนวนคนเช็กชื่อ',
                        data: topActData,
                        backgroundColor: gradientBar,
                        borderRadius: 12,
                        borderSkipped: false,
                        barThickness: 'flex',
                        maxBarThickness: 32
                    }]
                },
                options: {
                    indexAxis: 'y', // Make it horizontal
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            titleFont: { size: 14, family: 'Prompt' },
                            bodyFont: { size: 15, family: 'Prompt', weight: 'bold' },
                            padding: 14,
                            cornerRadius: 12,
                            displayColors: false,
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1
                        }
                    },
                    scales: {
                        x: { 
                            display: false, // Hide the bottom axis completely for a cleaner look
                            beginAtZero: true,
                            grid: { display: false }
                        },
                        y: { 
                            border: { display: false },
                            grid: { display: false },
                            ticks: { 
                                font: { size: 13, family: 'Prompt', weight: '600' },
                                color: '#475569',
                                padding: 10
                            }
                        }
                    },
                    animation: {
                        y: {
                            duration: 1000,
                            easing: 'easeOutQuart'
                        }
                    }
                }
            });
        }

        // 4. Top 5 Evaluated Activities Chart (Horizontal Bar)
        const ctxTopEval = document.getElementById('topEvalChart');
        if (ctxTopEval) {
            const topEvalLabels = <?= json_encode($top_eval_labels ?? []) ?>;
                    const topEvalData = <?= json_encode($top_eval_data ?? []) ?>;
        
        
        
        

            const gradientEval = ctxTopEval.getContext('2d').createLinearGradient(0, 0, 400, 0);
            gradientEval.addColorStop(0, '#10b981'); // Emerald-500
            gradientEval.addColorStop(1, '#6ee7b7'); // Emerald-300
            
            new Chart(ctxTopEval, {
                type: 'bar',
                data: {
                    labels: topEvalLabels,
                    datasets: [{
                        label: 'คะแนนประเมินเฉลี่ย',
                        data: topEvalData,
                        backgroundColor: gradientEval,
                        borderRadius: 12,
                        borderSkipped: false,
                        barThickness: 'flex',
                        maxBarThickness: 32
                    }]
                },
                options: {
                    indexAxis: 'y',
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: 'rgba(15, 23, 42, 0.95)',
                            titleFont: { size: 14, family: 'Prompt' },
                            bodyFont: { size: 15, family: 'Prompt', weight: 'bold' },
                            padding: 14,
                            cornerRadius: 12,
                            displayColors: false,
                            borderColor: 'rgba(255, 255, 255, 0.1)',
                            borderWidth: 1,
                            callbacks: {
                                label: function(context) {
                                    return 'คะแนนเฉลี่ย: ' + context.parsed.x + ' / 5.00';
                                }
                            }
                        }
                    },
                    scales: {
                        x: { 
                            display: false,
                            beginAtZero: true,
                            max: 5,
                            grid: { display: false }
                        },
                        y: { 
                            border: { display: false },
                            grid: { display: false },
                            ticks: { 
                                font: { size: 13, family: 'Prompt', weight: '600' },
                                color: '#475569',
                                padding: 10
                            }
                        }
                    },
                    animation: {
                        y: {
                            duration: 1200,
                            easing: 'easeOutQuart'
                        }
                    }
                }
            });
        }
    
    
        
</script>
    </body>









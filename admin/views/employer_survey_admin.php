<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <title><?= $pageTitle ?? 'ประเมินความพึงพอใจของผู้ใช้บัณฑิต | DIGIT Admin' ?></title>
    
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&family=Outfit:wght@400;600;700;800&display=swap" rel="stylesheet">
    
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Prompt', 'sans-serif'],
                        outfit: ['Outfit', 'sans-serif']
                    },
                    colors: {
                        brand: {
                            50: '#fff7ed',
                            100: '#ffedd5',
                            200: '#fed7aa',
                            500: '#f15927',
                            600: '#d94a1d',
                            700: '#b83b14',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        body { background-color: #f8fafc; font-family: 'Prompt', sans-serif; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: #f1f5f9; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
        
        .tab-btn.active {
            color: #f15927;
            border-bottom-color: #f15927;
            background-color: rgba(241, 89, 39, 0.04);
            font-weight: 700;
        }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800 antialiased">

    <!-- Admin Sidebar -->
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        
        <!-- Mobile Header -->
        <div class="md:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-30 shadow-xs">
            <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden')" class="w-9 h-9 rounded-xl bg-slate-100 flex items-center justify-center text-slate-600 hover:bg-slate-200">
                <i class="ph-bold ph-list text-xl"></i>
            </button>
            <div class="text-sm font-bold text-slate-800">ประเมินความพึงพอใจนายจ้าง</div>
            <a href="<?= app_url('employer_survey.php') ?>" target="_blank" rel="noopener noreferrer" class="w-9 h-9 rounded-xl bg-orange-50 text-[#f15927] flex items-center justify-center text-lg">
                <i class="ph-bold ph-arrow-square-out"></i>
            </a>
        </div>

        <!-- Desktop Page Header -->
        <div class="bg-white border-b border-slate-200/90 px-6 sm:px-8 py-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 sticky top-0 z-20 shadow-xs">
            <div>
                <div class="flex items-center gap-2.5">
                    <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl shrink-0">
                        <i class="ph-bold ph-buildings"></i>
                    </span>
                    <h1 class="text-xl sm:text-2xl font-bold text-slate-900 tracking-tight">
                        ระบบประเมินความพึงพอใจของผู้ใช้บัณฑิต
                    </h1>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 mt-1 pl-11">
                    (Employer Satisfaction Survey) คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                </p>
            </div>

            <div class="flex items-center gap-2.5 flex-wrap">
                <a href="<?= app_url('employer_survey.php') ?>" target="_blank" rel="noopener noreferrer"
                    class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs sm:text-sm font-semibold transition-all flex items-center gap-2">
                    <i class="ph-bold ph-eye text-base"></i>
                    <span>เปิดหน้าแบบประเมินจริง</span>
                </a>
                <button type="button" onclick="openAddQuestionModal()"
                    class="px-4 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs sm:text-sm font-bold shadow-md shadow-[#f15927]/20 transition-all flex items-center gap-2 cursor-pointer">
                    <i class="ph-bold ph-plus-circle text-base"></i>
                    <span>เพิ่มข้อคำถามใหม่</span>
                </button>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="bg-white border-b border-slate-200 px-6 sm:px-8 flex items-center gap-2 overflow-x-auto text-xs sm:text-sm font-medium">
            <button type="button" onclick="switchTab('dashboard')" id="tab-btn-dashboard"
                class="tab-btn active px-4 py-3.5 border-b-2 border-transparent hover:text-[#f15927] flex items-center gap-2 whitespace-nowrap transition-all cursor-pointer">
                <i class="ph-bold ph-chart-pie-slice text-base"></i>
                <span>สรุปผลการประเมิน (Analytics)</span>
            </button>
            <button type="button" onclick="switchTab('questions')" id="tab-btn-questions"
                class="tab-btn px-4 py-3.5 border-b-2 border-transparent hover:text-[#f15927] flex items-center gap-2 whitespace-nowrap transition-all cursor-pointer">
                <i class="ph-bold ph-sliders-horizontal text-base"></i>
                <span>จัดการข้อคำถาม (Question Management)</span>
                <span id="badge-total-q" class="px-2 py-0.5 rounded-full text-[11px] bg-slate-100 text-slate-600 font-bold font-outfit"><?= $totalQuestions ?></span>
            </button>
            <button type="button" onclick="switchTab('share')" id="tab-btn-share"
                class="tab-btn px-4 py-3.5 border-b-2 border-transparent hover:text-[#f15927] flex items-center gap-2 whitespace-nowrap transition-all cursor-pointer">
                <i class="ph-bold ph-share-network text-base"></i>
                <span>แชร์ลิงก์ & คำเชิญประเมิน</span>
            </button>
        </div>

        <!-- Main Body -->
        <div class="p-6 sm:p-8 space-y-6">

            <!-- =========================================================================
                 TAB 1: DASHBOARD & ANALYTICS
                 ========================================================================= -->
            <div id="tab-content-dashboard" class="space-y-6">

                <!-- 4 Top KPI Cards -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
                    <!-- Card 1: Total Surveys -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">สถานประกอบการที่ประเมิน</div>
                            <div id="stat-total-count" class="text-2xl sm:text-3xl font-extrabold text-slate-900 mt-1 font-outfit">
                                <?= $totalSurveys ?> <span class="text-xs font-normal text-slate-500">แห่ง</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                <i class="ph-bold ph-check-circle text-emerald-500"></i> ตอบแบบประเมินครบถ้วน
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl shrink-0">
                            <i class="ph-bold ph-buildings"></i>
                        </div>
                    </div>

                    <!-- Card 2: Overall Mean Score -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">คะแนนเฉลี่ยภาพรวม</div>
                            <div id="stat-overall-mean" class="text-2xl sm:text-3xl font-extrabold text-[#f15927] mt-1 font-outfit">
                                <?= number_format($overallMean, 2) ?> <span class="text-xs font-normal text-slate-400">/ 5.00</span>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                <i class="ph-bold ph-star text-amber-500"></i> สเกล Likert 5 ระดับ
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-orange-50 text-[#f15927] flex items-center justify-center text-2xl shrink-0">
                            <i class="ph-bold ph-medal"></i>
                        </div>
                    </div>

                    <!-- Card 3: Satisfaction Percent -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">ร้อยละความพึงพอใจ</div>
                            <div id="stat-satisfaction-percent" class="text-2xl sm:text-3xl font-extrabold text-emerald-600 mt-1 font-outfit">
                                <?= $totalSurveys > 0 ? number_format(($overallMean / 5.00) * 100, 1) : '0.0' ?>%
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                <i class="ph-bold ph-trend-up text-emerald-500"></i> เกณฑ์มาตรฐาน &ge; 80%
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl shrink-0">
                            <i class="ph-bold ph-chart-line-up"></i>
                        </div>
                    </div>

                    <!-- Card 4: Quality Level -->
                    <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-xs flex items-center justify-between">
                        <div>
                            <div class="text-xs font-semibold text-slate-400 uppercase tracking-wider">ระดับคุณภาพความพึงพอใจ</div>
                            <div id="stat-quality-level" class="text-lg sm:text-xl font-bold text-slate-900 mt-1">
                                <?= $overallMean >= 4.50 ? 'มากที่สุด' : ($overallMean >= 3.50 ? 'มาก' : ($overallMean >= 2.50 ? 'ปานกลาง' : ($totalSurveys > 0 ? 'น้อย' : 'รอข้อมูล'))) ?>
                            </div>
                            <div class="text-[11px] text-slate-500 mt-1 flex items-center gap-1">
                                <i class="ph-bold ph-certificate text-blue-500"></i> ตามเกณฑ์มาตรฐาน สกอ.
                            </div>
                        </div>
                        <div class="w-12 h-12 rounded-2xl bg-purple-50 text-purple-600 flex items-center justify-center text-2xl shrink-0">
                            <i class="ph-bold ph-seal-check"></i>
                        </div>
                    </div>
                </div>

                <!-- 2-Column: Category Breakdown & Skill Gap Ranking -->
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                    
                    <!-- Box 1: Category Mean Scores -->
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <i class="ph-bold ph-chart-bar text-xl text-[#f15927]"></i>
                                <h3 class="text-base font-bold text-slate-900">คะแนนเฉลี่ยแยกตาม 4 หมวดสมรรถนะ</h3>
                            </div>
                            <span class="text-xs text-slate-400 font-mono">เต็ม 5.00</span>
                        </div>
                        <div id="category-stats-container" class="space-y-4 pt-1">
                            <div class="text-center py-6 text-slate-400 text-xs">กำลังโหลดข้อมูล...</div>
                        </div>
                    </div>

                    <!-- Box 2: Skill Gap Ranking (Strengths vs Curricular Needs) -->
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                            <div class="flex items-center gap-2">
                                <i class="ph-bold ph-compass text-xl text-emerald-600"></i>
                                <h3 class="text-base font-bold text-slate-900">อันดับสมรรถนะเด่น & ทักษะที่ควรเสริม</h3>
                            </div>
                            <span class="text-xs text-slate-400 font-mono">Skill Gap</span>
                        </div>
                        <div id="skill-gap-container" class="space-y-4 pt-1">
                            <div class="text-center py-6 text-slate-400 text-xs">กำลังโหลดข้อมูล...</div>
                        </div>
                    </div>

                </div>

                <!-- Recent Qualitative Remarks (Strengths & Curricular Suggestions) -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex items-center justify-between pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <i class="ph-bold ph-chat-text text-xl text-amber-500"></i>
                            <h3 class="text-base font-bold text-slate-900">ข้อเสนอแนะเชิงคุณภาพล่าสุดจากสถานประกอบการ</h3>
                        </div>
                        <span class="text-xs text-slate-400">สำหรับนำไปปรับปรุงหลักสูตร</span>
                    </div>
                    <div id="recent-feedback-container" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3.5 pt-1">
                        <div class="col-span-full text-center py-6 text-slate-400 text-xs">กำลังโหลดข้อเสนอแนะ...</div>
                    </div>
                </div>

                <!-- All Survey Evaluations Table -->
                <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                        <div class="flex items-center gap-2">
                            <i class="ph-bold ph-table text-xl text-slate-700"></i>
                            <h3 class="text-base font-bold text-slate-900">รายการผลการประเมินรายสถานประกอบการ</h3>
                        </div>
                        <div class="flex items-center gap-2">
                            <div class="relative">
                                <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-slate-400 text-sm"></i>
                                <input type="text" id="survey-search-input" oninput="debounceSurveySearch()"
                                    placeholder="ค้นหาบริษัท, ผู้ประเมิน, บัณฑิต..."
                                    class="pl-9 pr-3 py-1.5 rounded-xl border border-slate-200 text-xs w-56 sm:w-64 focus:outline-none focus:border-[#f15927]">
                            </div>
                            <button type="button" onclick="exportSurveysCSV()"
                                class="px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer"
                                title="ส่งออกข้อมูลเป็น CSV">
                                <i class="ph-bold ph-download-simple"></i>
                                <span class="hidden sm:inline">Export CSV</span>
                            </button>
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs sm:text-sm">
                            <thead>
                                <tr class="text-[11px] font-bold text-slate-400 uppercase tracking-wider border-b border-slate-100">
                                    <th class="py-3 px-3">วันที่ประเมิน</th>
                                    <th class="py-3 px-3">สถานประกอบการ</th>
                                    <th class="py-3 px-3">ผู้ประเมิน</th>
                                    <th class="py-3 px-3">บัณฑิตที่ประเมิน</th>
                                    <th class="py-3 px-3 text-center">คะแนนเฉลี่ย</th>
                                    <th class="py-3 px-3 text-right">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="survey-table-body" class="divide-y divide-slate-100">
                                <tr>
                                    <td colspan="6" class="text-center py-8 text-slate-400">กำลังโหลดรายการ...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div id="survey-pagination" class="flex items-center justify-between pt-3 border-t border-slate-100 text-xs text-slate-500">
                        <div>แสดง <span id="pag-shown-count">0</span> จาก <span id="pag-total-count">0</span> รายการ</div>
                        <div class="flex items-center gap-1.5" id="pag-buttons"></div>
                    </div>
                </div>

            </div>

            <!-- =========================================================================
                 TAB 2: QUESTION MANAGEMENT (เพิ่ม / แก้ไข / ลบ / เรียงลำดับ)
                 ========================================================================= -->
            <div id="tab-content-questions" class="hidden space-y-6">

                <!-- Header Actions -->
                <div class="bg-orange-50 rounded-2xl sm:rounded-3xl p-5 sm:p-6 border border-orange-200 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-base sm:text-lg font-bold text-slate-900 flex items-center gap-2">
                            <i class="ph-bold ph-sliders-horizontal text-xl text-[#f15927]"></i>
                            <span>จัดการชุดข้อคำถามประเมินความพึงพอใจ</span>
                        </h2>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            ท่านสามารถ <strong>เพิ่มข้อคำถามใหม่, แก้ไขข้อความ, ลบ หรือเปิด/ปิดการใช้งาน</strong> ได้อย่างอิสระตามความต้องการของหลักสูตรและเกณฑ์ประกันคุณภาพการศึกษา
                        </p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <button type="button" onclick="confirmResetQuestions()"
                            class="px-3.5 py-2 rounded-xl bg-white hover:bg-slate-50 border border-slate-200 text-slate-600 text-xs font-semibold transition-all flex items-center gap-1.5 cursor-pointer shadow-2xs">
                            <i class="ph-bold ph-arrow-counter-clockwise text-amber-600"></i>
                            <span>คืนค่าคำถามมาตรฐาน (14 ข้อ)</span>
                        </button>
                        <button type="button" onclick="openAddQuestionModal()"
                            class="px-4 py-2 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-md shadow-[#f15927]/25 transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="ph-bold ph-plus-circle text-base"></i>
                            <span>เพิ่มข้อคำถามใหม่</span>
                        </button>
                    </div>
                </div>

                <!-- Questions List by Category -->
                <div id="admin-questions-container" class="space-y-5">
                    <div class="text-center py-10 text-slate-400 text-xs">กำลังโหลดรายการข้อคำถาม...</div>
                </div>

            </div>

            <!-- =========================================================================
                 TAB 3: SHARE & INVITATIONS
                 ========================================================================= -->
            <div id="tab-content-share" class="hidden space-y-6">

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">

                    <!-- Box 1: Public Link -->
                    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                            <div class="w-10 h-10 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-xl shrink-0">
                                <i class="ph-bold ph-globe"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">ลิงก์ประเมินทั่วไป (Public Survey Link)</h3>
                                <p class="text-xs text-slate-500">สำหรับส่งให้สถานประกอบการทั่วไปหรือโพสต์ประชาสัมพันธ์</p>
                            </div>
                        </div>

                        <div class="space-y-2">
                            <label class="text-xs font-semibold text-slate-700">URL แบบประเมินสาธารณะ:</label>
                            <div class="flex items-center gap-2">
                                <input type="text" id="share-public-url" readonly
                                    value="<?= app_url('employer_survey.php') ?>"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-mono text-xs text-slate-700 outline-none">
                                <button type="button" onclick="copyToClipboard('share-public-url')"
                                    class="px-4 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-700 text-white text-xs font-bold shrink-0 flex items-center gap-1.5 transition-all cursor-pointer">
                                    <i class="ph-bold ph-copy"></i>
                                    <span>คัดลอก</span>
                                </button>
                            </div>
                        </div>

                        <!-- Ready Invitation Template -->
                        <div class="space-y-2 pt-2">
                            <label class="text-xs font-semibold text-slate-700">ข้อความคำเชิญสำเร็จรูป (สำหรับส่งทาง LINE / Email):</label>
                            <textarea id="share-invitation-template" readonly rows="5"
                                class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-sans text-xs text-slate-700 outline-none leading-relaxed">เรียน ท่านผู้บริหารและฝ่ายทรัพยากรบุคคล (HR)
คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย ขอความอนุเคราะห์ร่วมประเมินความพึงพอใจต่อบัณฑิตผู้ร่วมงาน เพื่อนำข้อมูลไปใช้พัฒนาหลักสูตรและการเรียนการสอนให้ตอบโจทย์ตลาดแรงงานดิจิทัล
แบบประเมินออนไลน์: <?= app_url('employer_survey.php') ?> 
(ใช้เวลาประมาณ 3 นาที ขอขอบพระคุณเป็นอย่างยิ่งครับ)</textarea>
                            <button type="button" onclick="copyToClipboard('share-invitation-template')"
                                class="px-3.5 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold flex items-center gap-1.5 transition-all cursor-pointer">
                                <i class="ph-bold ph-copy text-sm"></i>
                                <span>คัดลอกข้อความคำเชิญ</span>
                            </button>
                        </div>
                    </div>

                    <!-- Box 2: Specific Graduate Invitation Generator -->
                    <div class="bg-white rounded-3xl p-6 sm:p-7 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center gap-3 pb-3 border-b border-slate-100">
                            <div class="w-10 h-10 rounded-2xl bg-orange-50 text-[#f15927] flex items-center justify-center text-xl shrink-0">
                                <i class="ph-bold ph-user-focus"></i>
                            </div>
                            <div>
                                <h3 class="text-base font-bold text-slate-900">สร้างลิงก์ประเมินเฉพาะบุคคล (Personalized Link)</h3>
                                <p class="text-xs text-slate-500">ระบุชื่อบัณฑิตลงในฟอร์มล่วงหน้าเพื่อความสะดวกของนายจ้าง</p>
                            </div>
                        </div>

                        <div class="space-y-3">
                            <div class="space-y-1.5">
                                <label for="select-alumni-invite" class="text-xs font-semibold text-slate-700">เลือกศิษย์เก่าในฐานข้อมูล:</label>
                                <select id="select-alumni-invite" onchange="generatePersonalizedLink()"
                                    class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 text-xs focus:bg-white focus:border-[#f15927] outline-none transition-all cursor-pointer">
                                    <option value="">-- เลือกศิษย์เก่า --</option>
                                    <?php foreach ($recentAlumni as $alm): ?>
                                    <option value="<?= $alm['id'] ?>" data-sid="<?= htmlspecialchars($alm['student_id'] ?? '') ?>" data-name="<?= htmlspecialchars(trim(($alm['prefix'] ?? '') . ' ' . ($alm['first_name'] ?? '') . ' ' . ($alm['last_name'] ?? ''))) ?>" data-comp="<?= htmlspecialchars($alm['company'] ?? '') ?>">
                                        <?= htmlspecialchars(trim(($alm['prefix'] ?? '') . ' ' . ($alm['first_name'] ?? '') . ' ' . ($alm['last_name'] ?? ''))) ?> (<?= htmlspecialchars($alm['student_id'] ?? '-') ?>) - <?= htmlspecialchars($alm['company'] ?? '-') ?>
                                    </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="space-y-1.5">
                                <label class="text-xs font-semibold text-slate-700">ลิงก์ประเมินบัณฑิตคนนี้:</label>
                                <div class="flex items-center gap-2">
                                    <input type="text" id="share-personalized-url" readonly
                                        placeholder="กรุณาเลือกศิษย์เก่าก่อนสร้างลิงก์"
                                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 bg-slate-50 font-mono text-xs text-slate-700 outline-none">
                                    <button type="button" onclick="copyToClipboard('share-personalized-url')"
                                        class="px-4 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shrink-0 flex items-center gap-1.5 transition-all cursor-pointer">
                                        <i class="ph-bold ph-copy"></i>
                                        <span>คัดลอก</span>
                                    </button>
                                </div>
                            </div>

                            <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 text-xs text-slate-600 leading-relaxed">
                                <strong class="text-slate-800">คำแนะนำ:</strong> เมื่อนายจ้างเปิดลิงก์นี้ ระบบจะระบุชื่อบัณฑิตและสาขาวิชาในแบบประเมินให้โดยอัตโนมัติ ช่วยลดภาระให้นายจ้างไม่ต้องพิมพ์ซ้ำ
                            </div>
                        </div>
                    </div>

                </div>

            </div>

        </div>
    </div>

    <!-- =========================================================================
         MODAL: ADD / EDIT QUESTION (เพิ่ม / แก้ไขข้อคำถาม)
         ========================================================================= -->
    <div id="modal-question-editor" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-lg w-full overflow-hidden shadow-2xl border border-slate-100 my-auto animate-scale-in">
            <!-- Header -->
            <div class="p-5 sm:p-6 border-b border-slate-100 flex items-center justify-between gap-3 bg-slate-900 text-white">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-[#f15927] text-white flex items-center justify-center text-xl shrink-0">
                        <i id="modal-q-icon" class="ph-bold ph-plus-circle"></i>
                    </div>
                    <div>
                        <h3 id="modal-q-title" class="text-base sm:text-lg font-bold">เพิ่มข้อคำถามใหม่</h3>
                        <p class="text-xs text-slate-300">แบบประเมินความพึงพอใจของผู้ใช้บัณฑิต</p>
                    </div>
                </div>
                <button type="button" onclick="closeQuestionModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white/80 hover:text-white flex items-center justify-center text-base transition-all cursor-pointer">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>

            <!-- Form -->
            <form id="form-question-editor" onsubmit="handleSaveQuestion(event)" class="p-5 sm:p-6 space-y-4">
                <input type="hidden" id="edit-q-id" name="id" value="">

                <!-- Category -->
                <div class="space-y-1.5">
                    <label for="edit-q-category" class="block text-xs sm:text-sm font-semibold text-slate-700">
                        หมวดหมู่สมรรถนะ (Category) <span class="text-rose-500">*</span>
                    </label>
                    <input type="text" id="edit-q-category" name="category" required list="category-datalist"
                        placeholder="เช่น ด้านความรู้และทักษะวิชาชีพดิจิทัล (Hard Skills)"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/10 outline-none transition-all">
                    <datalist id="category-datalist">
                        <option value="ด้านความรู้และทักษะวิชาชีพดิจิทัล (Hard Skills)">
                        <option value="ด้านทักษะทางอารมณ์และสังคม (Soft Skills)">
                        <option value="ด้านคุณธรรม จริยธรรม และจรรยาบรรณวิชาชีพ (Ethics & Responsibility)">
                        <option value="ด้านความสามารถในการเรียนรู้และการปรับตัว (Adaptability & Growth)">
                    </datalist>
                </div>

                <!-- Question Text -->
                <div class="space-y-1.5">
                    <label for="edit-q-text" class="block text-xs sm:text-sm font-semibold text-slate-700">
                        ข้อความคำถาม (Question Text) <span class="text-rose-500">*</span>
                    </label>
                    <textarea id="edit-q-text" name="question_text" required rows="2"
                        placeholder="เช่น ความสามารถในการนำเครื่องมือและเทคโนโลยีสมัยใหม่มาใช้ปฏิบัติงาน"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/10 outline-none transition-all"></textarea>
                </div>

                <!-- Description / Help Text -->
                <div class="space-y-1.5">
                    <label for="edit-q-desc" class="block text-xs sm:text-sm font-semibold text-slate-700">
                        คำอธิบายเพิ่มเติม / ตัวอย่างพฤติกรรมบ่งชี้ (Optional)
                    </label>
                    <textarea id="edit-q-desc" name="description" rows="2"
                        placeholder="เช่น สามารถเลือกใช้ซอฟต์แวร์ คลาวด์ หรือเครื่องมือได้อย่างเหมาะสมและคล่องแคล่ว"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-[#f15927] focus:ring-4 focus:ring-[#f15927]/10 outline-none transition-all"></textarea>
                </div>

                <!-- Order Number & Status -->
                <div class="grid grid-cols-2 gap-4">
                    <div class="space-y-1.5">
                        <label for="edit-q-order" class="block text-xs sm:text-sm font-semibold text-slate-700">
                            ลำดับที่แสดง (Order)
                        </label>
                        <input type="number" id="edit-q-order" name="order_num" min="1" max="99" value="1"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-[#f15927] outline-none">
                    </div>

                    <div class="space-y-1.5">
                        <label for="edit-q-status" class="block text-xs sm:text-sm font-semibold text-slate-700">
                            สถานะการใช้งาน
                        </label>
                        <select id="edit-q-status" name="is_active"
                            class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 text-sm focus:border-[#f15927] outline-none cursor-pointer">
                            <option value="1">เปิดใช้งาน (Active)</option>
                            <option value="0">ปิดชั่วคราว (Inactive)</option>
                        </select>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="pt-3 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeQuestionModal()"
                        class="px-4 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 text-xs font-semibold transition-all cursor-pointer">
                        ยกเลิก
                    </button>
                    <button type="submit" id="btn-save-q"
                        class="px-5 py-2.5 rounded-xl bg-[#f15927] hover:bg-[#d94a1d] text-white text-xs font-bold shadow-md shadow-[#f15927]/25 transition-all flex items-center gap-1.5 cursor-pointer">
                        <i class="ph-bold ph-check text-base"></i>
                        <span>บันทึกข้อคำถาม</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- =========================================================================
         MODAL: SURVEY DETAIL (ดูผลประเมินรายฉบับ)
         ========================================================================= -->
    <div id="modal-survey-detail" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-900/60 backdrop-blur-sm overflow-y-auto">
        <div class="bg-white rounded-3xl max-w-2xl w-full overflow-hidden shadow-2xl border border-slate-100 my-auto animate-scale-in">
            <!-- Header -->
            <div class="p-5 sm:p-6 border-b border-slate-100 flex items-start justify-between gap-3 bg-slate-900 text-white">
                <div>
                    <div class="inline-flex items-center gap-1 text-[11px] font-mono text-orange-300">
                        <i class="ph-bold ph-hash"></i>
                        <span id="detail-survey-token">-</span>
                    </div>
                    <h3 id="detail-company-name" class="text-base sm:text-lg font-bold text-white mt-0.5">-</h3>
                    <p id="detail-evaluator-meta" class="text-xs text-slate-400">-</p>
                </div>
                <button type="button" onclick="closeSurveyDetailModal()" class="w-8 h-8 rounded-full bg-white/10 hover:bg-white/20 text-white/80 hover:text-white flex items-center justify-center text-base transition-all cursor-pointer">
                    <i class="ph-bold ph-x"></i>
                </button>
            </div>

            <!-- Content -->
            <div class="p-5 sm:p-6 max-h-[70vh] overflow-y-auto space-y-5 text-xs sm:text-sm">
                <!-- Score Summary Box -->
                <div class="p-4 rounded-2xl bg-orange-50/70 border border-orange-200/80 flex items-center justify-between">
                    <div>
                        <div class="text-xs text-slate-500 font-semibold">คะแนนเฉลี่ยประเมินรวม</div>
                        <div id="detail-overall-score" class="text-2xl font-extrabold text-[#f15927] font-outfit mt-0.5">0.00 / 5.00</div>
                    </div>
                    <div id="detail-score-badge" class="px-3 py-1 rounded-xl text-xs font-bold bg-emerald-100 text-emerald-800">
                        ดีมาก
                    </div>
                </div>

                <!-- Answers List -->
                <div>
                    <h4 class="font-bold text-slate-800 mb-2">คะแนนรายข้อคำถาม (Ratings per Criteria)</h4>
                    <div id="detail-answers-list" class="space-y-2 divide-y divide-slate-100">
                        <!-- Loaded via JS -->
                    </div>
                </div>

                <!-- Qualitative Remarks -->
                <div class="space-y-3 pt-2">
                    <div class="p-3.5 rounded-2xl bg-emerald-50/50 border border-emerald-200/60">
                        <div class="font-bold text-emerald-900 text-xs flex items-center gap-1.5 mb-1">
                            <i class="ph-bold ph-thumbs-up text-emerald-600"></i> จุดเด่นของบัณฑิต (Strengths)
                        </div>
                        <p id="detail-strengths" class="text-xs text-slate-700 leading-relaxed">-</p>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-amber-50/50 border border-amber-200/60">
                        <div class="font-bold text-amber-900 text-xs flex items-center gap-1.5 mb-1">
                            <i class="ph-bold ph-lightbulb text-amber-600"></i> สิ่งที่ควรพัฒนา / ความต้องการของหลักสูตร (Improvements)
                        </div>
                        <p id="detail-improvements" class="text-xs text-slate-700 leading-relaxed">-</p>
                    </div>

                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/60">
                        <div class="font-bold text-slate-800 text-xs flex items-center gap-1.5 mb-1">
                            <i class="ph-bold ph-chat-circle-dots"></i> ข้อเสนอแนะอื่นๆ (General Feedback)
                        </div>
                        <p id="detail-feedback" class="text-xs text-slate-700 leading-relaxed">-</p>
                    </div>
                </div>
            </div>

            <!-- Footer -->
            <div class="p-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end">
                <button type="button" onclick="closeSurveyDetailModal()" class="px-4 py-2 rounded-xl bg-slate-200 hover:bg-slate-300 text-slate-700 text-xs font-semibold cursor-pointer">
                    ปิดหน้าต่าง
                </button>
            </div>
        </div>
    </div>

<script>
    const API_URL = '<?= app_url("api/index.php") ?>';
    const FALLBACK_URL = window.location.pathname;
    const ADMIN_CSRF_TOKEN = '<?= function_exists("generate_csrf_token") ? generate_csrf_token() : ($_SESSION["csrf_token"] ?? "") ?>';
    let currentTab = 'dashboard';
    let cachedStats = null;
    let cachedQuestions = [];
    let surveySearchTimer = null;
    let currentSurveyPage = 1;

    async function fetchAdminApi(actionWithQuery, options = {}) {
        const method = options.method || 'GET';
        let body = options.body;
        const headers = options.headers || {};
        headers['X-CSRF-Token'] = ADMIN_CSRF_TOKEN;

        const rootAction = actionWithQuery.split('&')[0];
        const queryParams = actionWithQuery.includes('&') ? '&' + actionWithQuery.substring(rootAction.length + 1) : '';

        if (method === 'POST' && body instanceof FormData) {
            if (!body.has('csrf_token')) body.append('csrf_token', ADMIN_CSRF_TOKEN);
            if (!body.has('action')) body.append('action', rootAction);
        }

        try {
            let res = await fetch(`${API_URL}?action=${encodeURIComponent(rootAction)}${queryParams}`, {
                method,
                body,
                headers
            });
            let json = await res.json();
            
            // If CSRF error or forbidden, auto-retry with direct controller fallback
            if (!json.success && (json.csrf_error || res.status === 403)) {
                console.warn('API CSRF failure, retrying with controller fallback...');
                res = await fetch(`${FALLBACK_URL}?action=${encodeURIComponent(rootAction)}${queryParams}`, {
                    method,
                    body,
                    headers
                });
                json = await res.json();
            }
            return json;
        } catch (e) {
            console.warn('API error, falling back to controller:', e);
            const res = await fetch(`${FALLBACK_URL}?action=${encodeURIComponent(rootAction)}${queryParams}`, {
                method,
                body,
                headers
            });
            return await res.json();
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        loadDashboardStats();
        loadSurveyList(1);
    });

    // =========================================================================
    // TAB NAVIGATION
    // =========================================================================
    function switchTab(tabId) {
        currentTab = tabId;
        document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
        document.getElementById(`tab-btn-${tabId}`)?.classList.add('active');

        document.getElementById('tab-content-dashboard').classList.toggle('hidden', tabId !== 'dashboard');
        document.getElementById('tab-content-questions').classList.toggle('hidden', tabId !== 'questions');
        document.getElementById('tab-content-share').classList.toggle('hidden', tabId !== 'share');

        if (tabId === 'questions') {
            loadAdminQuestions();
        } else if (tabId === 'dashboard') {
            loadDashboardStats();
            loadSurveyList(currentSurveyPage);
        }
    }

    // =========================================================================
    // TAB 1: DASHBOARD & ANALYTICS
    // =========================================================================
    async function loadDashboardStats() {
        try {
            const json = await fetchAdminApi('adminGetEmployerSurveyStats');
            if (!json || !json.success) return;

            cachedStats = json;
            const summary = json.summary || {};

            document.getElementById('stat-total-count').innerHTML = `${summary.total_count || 0} <span class="text-xs font-normal text-slate-500">แห่ง</span>`;
            document.getElementById('stat-overall-mean').innerHTML = `${Number(summary.overall_mean || 0).toFixed(2)} <span class="text-xs font-normal text-slate-400">/ 5.00</span>`;
            document.getElementById('stat-satisfaction-percent').textContent = `${Number(summary.satisfaction_percent || 0).toFixed(1)}%`;
            document.getElementById('stat-quality-level').textContent = summary.level_text || 'ไม่มีข้อมูล';

            // Render Category stats
            const catContainer = document.getElementById('category-stats-container');
            const cats = json.category_stats || [];
            if (cats.length === 0) {
                catContainer.innerHTML = `<div class="text-center py-6 text-slate-400 text-xs">ยังไม่มีข้อมูลผลการประเมิน</div>`;
            } else {
                catContainer.innerHTML = cats.map((c, idx) => `
                    <div class="space-y-1.5">
                        <div class="flex items-center justify-between text-xs sm:text-sm">
                            <span class="font-semibold text-slate-800 leading-snug">${escapeHTML(c.category)}</span>
                            <span class="font-bold text-[#f15927] font-outfit text-sm">${Number(c.mean).toFixed(2)} (${c.percent}%)</span>
                        </div>
                        <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden">
                            <div class="bg-[#f15927] h-2.5 rounded-full transition-all duration-500" style="width: ${c.percent}%"></div>
                        </div>
                    </div>
                `).join('');
            }

            // Render Skill Gap Ranking
            const gapContainer = document.getElementById('skill-gap-container');
            const qStats = [...(json.question_stats || [])];
            if (qStats.length === 0) {
                gapContainer.innerHTML = `<div class="text-center py-6 text-slate-400 text-xs">ยังไม่มีข้อมูลผลการประเมิน</div>`;
            } else {
                // Sort by mean score
                qStats.sort((a, b) => b.mean - a.mean);
                const topStrengths = qStats.slice(0, 3);
                const needsImprovement = [...qStats].reverse().slice(0, 3);

                gapContainer.innerHTML = `
                    <div class="space-y-3">
                        <div>
                            <div class="text-xs font-bold text-emerald-800 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                <i class="ph-fill ph-trophy text-amber-500 text-base"></i> 3 อันดับสมรรถนะสูงสุด (Top Strengths)
                            </div>
                            <div class="space-y-1.5">
                                ${topStrengths.map(q => `
                                    <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-200/60 flex items-center justify-between text-xs">
                                        <span class="font-medium text-slate-800 truncate pr-2">${escapeHTML(q.question_text)}</span>
                                        <span class="font-bold text-emerald-700 font-outfit shrink-0">${Number(q.mean).toFixed(2)}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>

                        <div class="pt-2">
                            <div class="text-xs font-bold text-rose-800 uppercase tracking-wider mb-2 flex items-center gap-1.5">
                                <i class="ph-fill ph-warning-circle text-rose-500 text-base"></i> 3 อันดับที่ควรเสริมทักษะในหลักสูตร (Needs Improvement)
                            </div>
                            <div class="space-y-1.5">
                                ${needsImprovement.map(q => `
                                    <div class="p-2.5 rounded-xl bg-rose-50/60 border border-rose-200/60 flex items-center justify-between text-xs">
                                        <span class="font-medium text-slate-800 truncate pr-2">${escapeHTML(q.question_text)}</span>
                                        <span class="font-bold text-rose-700 font-outfit shrink-0">${Number(q.mean).toFixed(2)}</span>
                                    </div>
                                `).join('')}
                            </div>
                        </div>
                    </div>
                `;
            }

            // Render Recent Feedback
            const feedContainer = document.getElementById('recent-feedback-container');
            const feeds = json.recent_feedback || [];
            if (feeds.length === 0) {
                feedContainer.innerHTML = `<div class="col-span-full text-center py-6 text-slate-400 text-xs">ยังไม่มีข้อเสนอแนะเพิ่มเติม</div>`;
            } else {
                feedContainer.innerHTML = feeds.map(f => `
                    <div class="p-4 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-2 text-xs">
                        <div class="font-bold text-slate-900 truncate">${escapeHTML(f.company_name)}</div>
                        <div class="text-[11px] text-slate-400 truncate">${escapeHTML(f.evaluator_name)} (${escapeHTML(f.evaluator_position || 'ไม่ระบุ')})</div>
                        ${f.strengths ? `<p class="text-emerald-900 bg-emerald-50/70 p-2 rounded-lg border border-emerald-100"><strong>จุดเด่น:</strong> ${escapeHTML(f.strengths)}</p>` : ''}
                        ${f.improvements ? `<p class="text-amber-900 bg-amber-50/70 p-2 rounded-lg border border-amber-100"><strong>ควรพัฒนา:</strong> ${escapeHTML(f.improvements)}</p>` : ''}
                        ${f.feedback ? `<p class="text-slate-600 italic">"${escapeHTML(f.feedback)}"</p>` : ''}
                    </div>
                `).join('');
            }

        } catch (err) {
            console.error(err);
        }
    }

    async function loadSurveyList(page = 1) {
        currentSurveyPage = page;
        const search = document.getElementById('survey-search-input')?.value.trim() || '';
        const tbody = document.getElementById('survey-table-body');
        if (!tbody) return;

        try {
            const json = await fetchAdminApi(`adminGetEmployerSurveyList&page=${page}&limit=15&search=${encodeURIComponent(search)}`);
            if (!json || !json.success) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-6 text-rose-500">${json.message || 'เกิดข้อผิดพลาด'}</td></tr>`;
                return;
            }

            const list = json.list || [];
            document.getElementById('pag-shown-count').textContent = list.length;
            document.getElementById('pag-total-count').textContent = json.total || 0;

            if (list.length === 0) {
                tbody.innerHTML = `<tr><td colspan="6" class="text-center py-8 text-slate-400">ยังไม่มีประวัติการประเมิน</td></tr>`;
                return;
            }

            tbody.innerHTML = list.map(item => `
                <tr class="hover:bg-slate-50/80 transition-colors">
                    <td class="py-3 px-3 text-slate-500 whitespace-nowrap">${formatDate(item.created_at)}</td>
                    <td class="py-3 px-3 font-semibold text-slate-900">
                        <div>${escapeHTML(item.company_name)}</div>
                        ${item.company_province ? `<div class="text-[11px] text-slate-400 font-normal">จ.${escapeHTML(item.company_province)}</div>` : ''}
                    </td>
                    <td class="py-3 px-3 text-slate-700">
                        <div>${escapeHTML(item.evaluator_name)}</div>
                        <div class="text-[11px] text-slate-400">${escapeHTML(item.evaluator_position || '-')}</div>
                    </td>
                    <td class="py-3 px-3 text-slate-700">
                        ${item.alumni_name ? `
                            <div class="font-medium text-slate-800">${escapeHTML(item.alumni_name)}</div>
                            ${item.student_id ? `<div class="text-[11px] text-slate-400 font-mono">${escapeHTML(item.student_id)}</div>` : ''}
                        ` : `<span class="text-slate-400 italic">ประเมินภาพรวม</span>`}
                    </td>
                    <td class="py-3 px-3 text-center">
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-bold font-outfit ${getScoreBadgeClass(item.overall_score)}">
                            <i class="ph-bold ph-star text-xs"></i>
                            ${Number(item.overall_score).toFixed(2)}
                        </span>
                    </td>
                    <td class="py-3 px-3 text-right whitespace-nowrap">
                        <button type="button" onclick="viewSurveyDetail(${item.id})"
                            class="px-2.5 py-1.5 rounded-lg bg-blue-50 text-blue-600 hover:bg-blue-100 font-semibold text-xs transition-all cursor-pointer mr-1">
                            ดูรายละเอียด
                        </button>
                        <button type="button" onclick="deleteSurvey(${item.id})"
                            class="px-2 py-1.5 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-100 font-semibold text-xs transition-all cursor-pointer">
                            <i class="ph-bold ph-trash"></i>
                        </button>
                    </td>
                </tr>
            `).join('');

            // Pagination buttons
            const pagBox = document.getElementById('pag-buttons');
            const totalPages = json.total_pages || 1;
            let pagHtml = '';
            if (page > 1) {
                pagHtml += `<button type="button" onclick="loadSurveyList(${page - 1})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">&laquo; ก่อนหน้า</button>`;
            }
            pagHtml += `<span class="px-3 py-1 font-bold text-[#f15927]">${page} / ${totalPages}</span>`;
            if (page < totalPages) {
                pagHtml += `<button type="button" onclick="loadSurveyList(${page + 1})" class="px-2.5 py-1 rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-100">ถัดไป &raquo;</button>`;
            }
            pagBox.innerHTML = pagHtml;

        } catch (err) {
            console.error(err);
        }
    }

    function debounceSurveySearch() {
        clearTimeout(surveySearchTimer);
        surveySearchTimer = setTimeout(() => loadSurveyList(1), 300);
    }

    async function viewSurveyDetail(id) {
        try {
            const json = await fetchAdminApi(`adminGetEmployerSurveyDetail&id=${id}`);
            if (!json || !json.success) {
                Swal.fire({ icon: 'error', title: 'ข้อผิดพลาด', text: json?.message || 'ไม่พบข้อมูล' });
                return;
            }

            const s = json.survey || {};
            const answers = json.answers || [];

            document.getElementById('detail-survey-token').textContent = `Token: ${s.token || '-'}`;
            document.getElementById('detail-company-name').textContent = s.company_name || '-';
            document.getElementById('detail-evaluator-meta').textContent = `ผู้ประเมิน: ${s.evaluator_name || '-'} (${s.evaluator_position || '-'}) • วันที่: ${formatDate(s.created_at)}`;
            document.getElementById('detail-overall-score').textContent = `${Number(s.overall_score || 0).toFixed(2)} / 5.00`;

            const badgeEl = document.getElementById('detail-score-badge');
            badgeEl.className = `px-3 py-1 rounded-xl text-xs font-bold ${getScoreBadgeClass(s.overall_score)}`;
            badgeEl.textContent = s.overall_score >= 4.5 ? 'มากที่สุด' : (s.overall_score >= 3.5 ? 'มาก' : (s.overall_score >= 2.5 ? 'ปานกลาง' : 'น้อย'));

            document.getElementById('detail-strengths').textContent = s.strengths || '-';
            document.getElementById('detail-improvements').textContent = s.improvements || '-';
            document.getElementById('detail-feedback').textContent = s.feedback || '-';

            const ansContainer = document.getElementById('detail-answers-list');
            ansContainer.innerHTML = answers.map((a, i) => `
                <div class="py-2 flex items-center justify-between gap-3 text-xs">
                    <div>
                        <div class="font-medium text-slate-800">${i + 1}. ${escapeHTML(a.question_text)}</div>
                        <div class="text-[10px] text-slate-400">${escapeHTML(a.category)}</div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg font-bold font-outfit text-xs ${getScoreBadgeClass(a.score)} shrink-0">
                        ${a.score} คะแนน
                    </span>
                </div>
            `).join('');

            const modal = document.getElementById('modal-survey-detail');
            modal.classList.remove('hidden');
            modal.classList.add('flex');

        } catch (err) {
            console.error(err);
        }
    }

    function closeSurveyDetailModal() {
        const modal = document.getElementById('modal-survey-detail');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function deleteSurvey(id) {
        const confirm = await Swal.fire({
            icon: 'warning',
            title: 'ยืนยันการลบผลการประเมิน?',
            text: 'การลบนี้จะไม่สามารถกู้คืนได้ และจะนำคะแนนออกจากสถิติภาพรวม',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันลบ',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#e11d48'
        });

        if (!confirm.isConfirmed) return;

        try {
            const formData = new FormData();
            formData.append('id', id);

            const json = await fetchAdminApi('adminDeleteEmployerSurvey', {
                method: 'POST',
                body: formData
            });
            if (json.success) {
                Swal.fire({ icon: 'success', title: 'ลบเรียบร้อย', text: json.message, timer: 1500, showConfirmButton: false });
                loadDashboardStats();
                loadSurveyList(currentSurveyPage);
            } else {
                Swal.fire({ icon: 'error', title: 'ลบไม่สำเร็จ', text: json.message });
            }
        } catch (err) {
            console.error(err);
        }
    }

    function exportSurveysCSV() {
        window.open(`${API_URL}?action=adminGetEmployerSurveyList&limit=5000&format=csv`, '_blank');
    }

    // =========================================================================
    // TAB 2: QUESTION MANAGEMENT (เพิ่ม / แก้ไข / ลบ / เรียงลำดับ)
    // =========================================================================
    async function loadAdminQuestions() {
        const container = document.getElementById('admin-questions-container');
        if (!container) return;

        try {
            const json = await fetchAdminApi('adminGetQuestions');
            if (!json || !json.success) {
                container.innerHTML = `<div class="text-center py-6 text-rose-500">${json?.message || 'เกิดข้อผิดพลาด'}</div>`;
                return;
            }

            cachedQuestions = json.questions || [];
            document.getElementById('badge-total-q').textContent = cachedQuestions.length;

            if (cachedQuestions.length === 0) {
                container.innerHTML = `<div class="text-center py-10 text-slate-400 text-sm">ยังไม่มีข้อคำถามในระบบ กรุณากดปุ่ม "+ เพิ่มข้อคำถามใหม่" หรือ "คืนค่าคำถามมาตรฐาน"</div>`;
                return;
            }

            // Group by category
            const grouped = {};
            cachedQuestions.forEach(q => {
                if (!grouped[q.category]) grouped[q.category] = [];
                grouped[q.category].push(q);
            });

            let html = '';
            let catIndex = 1;
            for (const [catName, qList] of Object.entries(grouped)) {
                html += `
                    <div class="bg-white rounded-3xl p-6 border border-slate-200/80 shadow-xs space-y-4">
                        <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
                            <div class="flex items-center gap-2.5">
                                <span class="w-7 h-7 rounded-xl bg-slate-900 text-white flex items-center justify-center font-bold text-xs font-outfit">
                                    ${catIndex++}
                                </span>
                                <h3 class="text-base font-bold text-slate-900">${escapeHTML(catName)}</h3>
                            </div>
                            <span class="text-xs text-slate-400 font-medium">${qList.length} ข้อคำถาม</span>
                        </div>

                        <div class="space-y-3">
                            ${qList.map(q => `
                                <div class="p-4 rounded-2xl ${q.is_active == 1 ? 'bg-slate-50/70 border-slate-200/80' : 'bg-slate-100/50 border-slate-200 opacity-60'} border flex flex-col sm:flex-row sm:items-center justify-between gap-3 transition-all">
                                    <div class="space-y-1 min-w-0">
                                        <div class="text-sm font-semibold text-slate-900 flex items-center gap-2">
                                            <span class="w-6 h-6 rounded-lg bg-white border border-slate-200 text-[#f15927] font-bold text-xs flex items-center justify-center shrink-0 font-outfit">${q.order_num}</span>
                                            <span class="leading-snug">${escapeHTML(q.question_text)}</span>
                                            ${q.is_active != 1 ? `<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-slate-200 text-slate-600">ปิดใช้งาน</span>` : ''}
                                        </div>
                                        ${q.description ? `<p class="text-xs text-slate-500 pl-8 leading-relaxed">${escapeHTML(q.description)}</p>` : ''}
                                    </div>

                                    <div class="flex items-center gap-1.5 shrink-0 pl-8 sm:pl-0">
                                        <!-- Toggle Status -->
                                        <button type="button" onclick="toggleQuestionStatus(${q.id})"
                                            class="px-2.5 py-1.5 rounded-xl text-xs font-semibold ${q.is_active == 1 ? 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' : 'bg-slate-200 text-slate-700 hover:bg-slate-300'} transition-all cursor-pointer"
                                            title="สลับสถานะเปิด/ปิด">
                                            <i class="ph-bold ${q.is_active == 1 ? 'ph-toggle-right text-base text-emerald-600' : 'ph-toggle-left text-base text-slate-400'}"></i>
                                            <span class="hidden sm:inline">${q.is_active == 1 ? 'เปิดอยู่' : 'ปิดอยู่'}</span>
                                        </button>

                                        <!-- Edit -->
                                        <button type="button" onclick="openEditQuestionModal(${q.id})"
                                            class="px-2.5 py-1.5 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-100 text-xs font-semibold transition-all flex items-center gap-1 cursor-pointer"
                                            title="แก้ไขคำถาม">
                                            <i class="ph-bold ph-pencil-simple"></i>
                                            <span>แก้ไข</span>
                                        </button>

                                        <!-- Delete -->
                                        <button type="button" onclick="deleteQuestion(${q.id})"
                                            class="px-2.5 py-1.5 rounded-xl bg-rose-50 text-rose-600 hover:bg-rose-100 text-xs font-semibold transition-all flex items-center gap-1 cursor-pointer"
                                            title="ลบคำถาม">
                                            <i class="ph-bold ph-trash"></i>
                                            <span>ลบ</span>
                                        </button>
                                    </div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            }

            container.innerHTML = html;

        } catch (err) {
            console.error(err);
        }
    }

    function openAddQuestionModal() {
        document.getElementById('edit-q-id').value = '';
        document.getElementById('modal-q-title').textContent = 'เพิ่มข้อคำถามใหม่';
        document.getElementById('modal-q-icon').className = 'ph-bold ph-plus-circle';
        document.getElementById('form-question-editor').reset();
        document.getElementById('edit-q-order').value = (cachedQuestions.length + 1);

        const modal = document.getElementById('modal-question-editor');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function openEditQuestionModal(id) {
        const q = cachedQuestions.find(item => item.id == id);
        if (!q) return;

        document.getElementById('edit-q-id').value = q.id;
        document.getElementById('modal-q-title').textContent = 'แก้ไขข้อคำถาม';
        document.getElementById('modal-q-icon').className = 'ph-bold ph-pencil-simple';

        document.getElementById('edit-q-category').value = q.category || '';
        document.getElementById('edit-q-text').value = q.question_text || '';
        document.getElementById('edit-q-desc').value = q.description || '';
        document.getElementById('edit-q-order').value = q.order_num || 1;
        document.getElementById('edit-q-status').value = q.is_active || 1;

        const modal = document.getElementById('modal-question-editor');
        modal.classList.remove('hidden');
        modal.classList.add('flex');
    }

    function closeQuestionModal() {
        const modal = document.getElementById('modal-question-editor');
        if (modal) {
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
    }

    async function handleSaveQuestion(e) {
        e.preventDefault();
        const form = document.getElementById('form-question-editor');
        const formData = new FormData(form);
        formData.append('action', 'adminSaveQuestion');

        const btn = document.getElementById('btn-save-q');
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = `<i class="ph-bold ph-spinner animate-spin"></i> บันทึก...`;

        try {
            const json = await fetchAdminApi('adminSaveQuestion', {
                method: 'POST',
                body: formData
            });
            if (json.success) {
                closeQuestionModal();
                Swal.fire({ icon: 'success', title: 'สำเร็จ', text: json.message, timer: 1500, showConfirmButton: false });
                loadAdminQuestions();
                loadDashboardStats();
            } else {
                Swal.fire({ icon: 'error', title: 'ไม่สำเร็จ', text: json.message });
            }
        } catch (err) {
            console.error(err);
        } finally {
            btn.disabled = false;
            btn.innerHTML = origHtml;
        }
    }

    async function deleteQuestion(id) {
        const confirm = await Swal.fire({
            icon: 'warning',
            title: 'ยืนยันการลบข้อคำถาม?',
            text: 'หากข้อคำถามนี้เคยถูกประเมินแล้ว ระบบจะปิดการใช้งานให้แทน เพื่อรักษาข้อมูลประวัติเดิม',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันลบ',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#e11d48'
        });

        if (!confirm.isConfirmed) return;

        try {
            const formData = new FormData();
            formData.append('id', id);

            const json = await fetchAdminApi('adminDeleteQuestion', {
                method: 'POST',
                body: formData
            });
            if (json.success) {
                Swal.fire({ icon: 'success', title: 'ดำเนินการแล้ว', text: json.message, timer: 1500, showConfirmButton: false });
                loadAdminQuestions();
                loadDashboardStats();
            } else {
                Swal.fire({ icon: 'error', title: 'เกิดข้อผิดพลาด', text: json.message });
            }
        } catch (err) {
            console.error(err);
        }
    }

    async function toggleQuestionStatus(id) {
        try {
            const formData = new FormData();
            formData.append('id', id);

            const json = await fetchAdminApi('adminToggleQuestionStatus', {
                method: 'POST',
                body: formData
            });
            if (json.success) {
                loadAdminQuestions();
                loadDashboardStats();
            }
        } catch (err) {
            console.error(err);
        }
    }

    async function confirmResetQuestions() {
        const confirm = await Swal.fire({
            icon: 'question',
            title: 'รีเซ็ตเป็นคำถามมาตรฐาน?',
            text: 'ระบบจะคืนค่าเป็นชุดคำถามมาตรฐานมหาวิทยาลัย 14 ข้อ (4 หมวดสมรรถนะ)',
            showCancelButton: true,
            confirmButtonText: 'ยืนยันรีเซ็ต',
            cancelButtonText: 'ยกเลิก',
            confirmButtonColor: '#f15927'
        });

        if (!confirm.isConfirmed) return;

        try {
            const formData = new FormData();

            const json = await fetchAdminApi('adminResetDefaultQuestions', {
                method: 'POST',
                body: formData
            });
            if (json.success) {
                Swal.fire({ icon: 'success', title: 'รีเซ็ตเรียบร้อย', text: json.message, timer: 1500, showConfirmButton: false });
                loadAdminQuestions();
                loadDashboardStats();
            }
        } catch (err) {
            console.error(err);
        }
    }

    // =========================================================================
    // TAB 3: SHARE & INVITATIONS
    // =========================================================================
    function generatePersonalizedLink() {
        const sel = document.getElementById('select-alumni-invite');
        const opt = sel.options[sel.selectedIndex];
        const input = document.getElementById('share-personalized-url');

        if (!opt || !opt.value) {
            input.value = '';
            input.placeholder = 'กรุณาเลือกศิษย์เก่าก่อนสร้างลิงก์';
            return;
        }

        const almId = opt.value;
        const sid = opt.getAttribute('data-sid') || '';
        const name = opt.getAttribute('data-name') || '';

        const fullUrl = `<?= app_url("employer_survey.php") ?>?alumni_id=${encodeURIComponent(almId)}&sid=${encodeURIComponent(sid)}`;
        input.value = fullUrl;
    }

    function copyToClipboard(elementId) {
        const el = document.getElementById(elementId);
        if (!el || !el.value) return;

        navigator.clipboard.writeText(el.value).then(() => {
            Swal.fire({
                icon: 'success',
                title: 'คัดลอกลิงก์แล้ว!',
                text: 'นำไปส่งให้นายจ้างหรือผู้บริหารผ่าน LINE / Email ได้ทันที',
                timer: 1500,
                showConfirmButton: false
            });
        }).catch(err => {
            el.select();
            document.execCommand('copy');
            Swal.fire({ icon: 'success', title: 'คัดลอกเรียบร้อย', timer: 1200, showConfirmButton: false });
        });
    }

    // Helpers
    function getScoreBadgeClass(score) {
        const sc = parseFloat(score);
        if (sc >= 4.5) return 'bg-emerald-100 text-emerald-800 border border-emerald-300';
        if (sc >= 3.5) return 'bg-blue-100 text-blue-800 border border-blue-300';
        if (sc >= 2.5) return 'bg-amber-100 text-amber-800 border border-amber-300';
        if (sc >= 1.5) return 'bg-orange-100 text-orange-800 border border-orange-300';
        return 'bg-rose-100 text-rose-800 border border-rose-300';
    }

    function formatDate(dtStr) {
        if (!dtStr) return '-';
        const d = new Date(dtStr);
        if (isNaN(d.getTime())) return dtStr;
        const thaiMonths = ["ม.ค.", "ก.พ.", "มี.ค.", "เม.ย.", "พ.ค.", "มิ.ย.", "ก.ค.", "ส.ค.", "ก.ย.", "ต.ค.", "พ.ย.", "ธ.ค."];
        return `${d.getDate()} ${thaiMonths[d.getMonth()]} ${d.getFullYear() + 543}`;
    }
</script>

</body>
</html>

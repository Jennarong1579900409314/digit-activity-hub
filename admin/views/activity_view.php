<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ข้อมูล <?= htmlspecialchars($activity_title) ?> | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        
        /* Foolproof Responsive Grid */
               /* Custom One-Line Card Layout */
        .custom-oneline-card {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }
        .custom-oneline-left { width: 100%; }
        .custom-oneline-middle { width: 100%; justify-content: flex-start; }
        .custom-oneline-right { width: 100%; justify-content: flex-start; }
        
        @media (min-width: 1280px) {
            .custom-oneline-card {
                flex-direction: row;
                align-items: center;
                justify-content: flex-start;
                gap: 2rem;
            }
            .custom-oneline-left { width: auto; min-width: 350px; flex-shrink: 0; }
            .custom-oneline-middle { width: auto; justify-content: flex-start; flex-shrink: 0; }
            .custom-oneline-right { width: auto; justify-content: flex-start; flex-shrink: 0; }
        }
       </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden relative">
        <header class="md:hidden bg-slate-900 text-white p-4 flex justify-between items-center">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light text-white">DIGIT.ADMIN</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-500 text-white rounded-lg"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6">
            <div class="w-full max-w-[1920px] mx-auto">
                <a href="./" class="inline-flex items-center text-sm font-light text-slate-500 hover:text-blue-600 mb-6 transition-colors"><i class="ph-bold ph-caret-left mr-1"></i> กลับไปหน้ารายการ</a>
                
                <div class="mb-8 border-b border-slate-200 pb-6 flex flex-col md:flex-row justify-between md:items-end gap-4">
                    <div>
                        <div id="activity-mode-badges" class="flex flex-wrap items-center gap-2 mb-2"></div>
                        <h1 class="text-3xl font-light text-slate-800" id="view-title"><?= htmlspecialchars($activity_title) ?></h1>
                        <p class="text-slate-500 font-light text-sm mt-1" id="view-date-loc"><?= htmlspecialchars($activity_date_loc) ?></p>
                    </div>
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <div id="reg-count-card" class="hidden bg-purple-50 text-purple-600 px-5 py-3 rounded-2xl flex flex-col items-center justify-center text-center shrink-0 min-w-[130px] border border-purple-100/60 shadow-sm">
                            <div class="text-xs font-light text-purple-500 mb-1 flex items-center gap-1.5 opacity-90">
                                <i class="ph-fill ph-note-pencil text-sm"></i> ลงทะเบียนล่วงหน้า
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span id="reg-count" class="text-3xl font-light leading-none tracking-tight">0</span>
                                <span class="text-sm font-light text-purple-400">คน</span>
                            </div>
                        </div>
                        <div class="bg-blue-50 text-blue-600 px-5 py-3 rounded-2xl flex flex-col items-center justify-center text-center shrink-0 min-w-[130px] border border-blue-100/50 shadow-sm">
                            <div class="text-xs font-light text-blue-500 mb-1 flex items-center gap-1.5 opacity-80">
                                <i class="ph-fill ph-users text-sm"></i> เช็คชื่อแล้ว
                            </div>
                            <div class="flex items-baseline gap-1.5">
                                <span id="checkin-count" class="text-3xl font-light leading-none tracking-tight">0</span>
                                <span class="text-sm font-light text-blue-400">คน</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Major Detailed Report Dashboard -->
                <div id="major-summary-dashboard" class="mb-8 flex flex-col gap-4 hidden">
                    <!-- JS will inject detailed report cards here -->
                </div>


                <!-- Check-in & Pre-Registration List -->
                <div class="flex justify-between items-center mb-4 flex-wrap gap-4">
                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        <button type="button" id="tab-btn-checkins" onclick="switchParticipantTab('checkins')" class="px-4 py-2 rounded-xl text-sm font-medium bg-blue-600 text-white shadow-xs transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="ph-fill ph-clock-counter-clockwise"></i>
                            <span>ประวัติการเช็กชื่อ (<span id="tab-checkins-badge">0</span>)</span>
                        </button>
                        <button type="button" id="tab-btn-registrations" onclick="switchParticipantTab('registrations')" class="hidden px-4 py-2 rounded-xl text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-purple-50 hover:text-purple-700 transition-all flex items-center gap-1.5 cursor-pointer">
                            <i class="ph-bold ph-note-pencil"></i>
                            <span>ลงทะเบียนล่วงหน้า (<span id="tab-regs-badge">0</span>)</span>
                        </button>
                    </div>
                    <div class="flex gap-2 items-center w-full md:w-auto overflow-x-auto pb-2 md:pb-0 no-scrollbar">
                        <div class="relative shrink-0">
                            <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-slate-400"></i>
                            <input type="text" id="searchInput" onkeyup="resetPageAndRender()" class="pl-9 pr-4 py-2 border border-slate-200 rounded-xl text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none w-48 lg:w-64 transition-all" placeholder="ค้นหา รหัส หรือ ชื่อ...">
                        </div>
                        <button type="button" onclick="luckyDraw()" class="px-3 py-2 bg-purple-600 hover:bg-purple-700 text-white font-light rounded-xl text-sm shadow-sm transition-colors flex items-center gap-1.5 shrink-0">
                            <i class="ph-bold ph-gift text-lg"></i> สุ่มรางวัล
                        </button>
                        <a href="../reports/edit.php?id=<?= $activity_id ?>" class="px-3 py-2 bg-gradient-to-r from-orange-500 to-amber-500 hover:from-orange-600 hover:to-amber-600 text-white font-light rounded-xl text-sm shadow-sm transition-all flex items-center gap-1.5 shrink-0">
                            <i class="ph-bold ph-file-text text-lg"></i> เล่มรายงานผลโครงการ
                        </a>
                        <a href="export_checkins.php?activity_id=<?= $activity_id ?>" class="px-3 py-2 bg-green-600 hover:bg-green-700 text-white font-light rounded-xl text-sm shadow-sm transition-colors flex items-center gap-1.5 shrink-0">
                            <i class="ph-bold ph-file-xls text-lg"></i> Export Excel
                        </a>
                        <a href="export_dsd.php?activity_id=<?= $activity_id ?>" class="px-3 py-2 bg-slate-800 hover:bg-slate-900 text-white font-light rounded-xl text-sm shadow-sm transition-colors flex items-center gap-1.5 shrink-0">
                            <i class="ph-bold ph-export text-lg text-orange-400"></i> ส่งข้อมูลเข้า DSD
                        </a>
                    </div>
                </div>
                <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <table class="w-full text-left">
                        <thead class="bg-slate-50 border-b border-slate-200 text-slate-500 text-xs uppercase">
                            <tr>
                                <th class="p-5 font-light">เวลา</th>
                                <th class="p-5 font-light">รหัสนักศึกษา</th>
                                <th class="p-5 font-light">ชื่อ-สกุล</th>
                                <th class="p-5 font-light">สาขาวิชา</th>
                                <th class="p-5 font-light text-center">จัดการ</th>
                            </tr>
                        </thead>
                        <tbody id="checkin-tbody" class="text-sm bg-white divide-y divide-slate-100">
                            <!-- JS injected rows -->
                        </tbody>
                    </table>
                </div>
                <!-- Pagination Controls -->
                <div id="paginationControls" class="p-4 border-t border-slate-200 flex justify-between items-center hidden">
                    <span class="text-sm text-slate-500" id="pageInfo">หน้า 1 / 1</span>
                    <div class="flex gap-2">
                        <button type="button" id="btn-prev" onclick="prevPage()" class="px-4 py-2 border border-slate-200 rounded-lg text-sm font-light text-slate-600 hover:bg-slate-50 disabled:opacity-50 transition-colors">ก่อนหน้า</button>
                        <button type="button" id="btn-next" onclick="nextPage()" class="px-4 py-2 border border-slate-200 rounded-lg text-sm font-light text-slate-600 hover:bg-slate-50 disabled:opacity-50 transition-colors">ถัดไป</button>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        const API_URL = '../../api/index.php';
        const ACTIVITY_ID = '<?= $activity_id ?>';
        let checkinHistory = [];
        let registrationHistory = [];
        let activeTab = 'checkins';

        let currentPage = 1;
        const itemsPerPage = 10;
        let activeMajorFilter = '';

        function switchParticipantTab(tab) {
            activeTab = tab === 'registrations' ? 'registrations' : 'checkins';
            currentPage = 1;
            activeMajorFilter = '';
            const btnChk = document.getElementById('tab-btn-checkins');
            const btnReg = document.getElementById('tab-btn-registrations');
            if (btnChk && btnReg) {
                if (activeTab === 'checkins') {
                    btnChk.className = 'px-4 py-2 rounded-xl text-sm font-medium bg-blue-600 text-white shadow-xs transition-all flex items-center gap-1.5 cursor-pointer';
                    btnReg.className = 'px-4 py-2 rounded-xl text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-purple-50 hover:text-purple-700 transition-all flex items-center gap-1.5 cursor-pointer';
                } else {
                    btnChk.className = 'px-4 py-2 rounded-xl text-sm font-medium bg-white border border-slate-200 text-slate-600 hover:bg-blue-50 hover:text-blue-700 transition-all flex items-center gap-1.5 cursor-pointer';
                    btnReg.className = 'px-4 py-2 rounded-xl text-sm font-medium bg-purple-600 text-white shadow-xs transition-all flex items-center gap-1.5 cursor-pointer';
                }
            }
            renderMajorSummary();
            renderTable();
        }

        function getActiveParticipantList() {
            return activeTab === 'registrations' ? registrationHistory : checkinHistory;
        }

        function toggleMajorFilter(major) {
            if (activeMajorFilter === major) {
                activeMajorFilter = ''; // Deselect
            } else {
                activeMajorFilter = major; // Select
            }
            renderMajorSummary();
            resetPageAndRender();
        }

        function escapeHTML(str) {
            if (typeof str !== 'string') return str;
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

        function normalizeMajor(major) {
            if (!major) return 'ไม่ระบุ';
            const m = String(major).trim();
            if (m.includes('วิศวกรรมคอมพิวเตอร์') || m.includes('วิศวกรรมคอม')) return 'วิศวกรรมคอมพิวเตอร์';
            if (m.includes('วิทยาการคอมพิวเตอร์') || m.includes('วิทยาการคอม')) return 'วิทยาการคอมพิวเตอร์';
            if (m.includes('เทคโนโลยีสารสนเทศ') || m.includes('เทคโนโลยีสานสนเทศ') || m.toUpperCase() === 'IT') return 'เทคโนโลยีสารสนเทศ';
            if (m.includes('เทคโนโลยีดิจิทัลเพื่อธุรกิจ') || m.includes('คอมพิวเตอร์ธุรกิจ')) return 'เทคโนโลยีดิจิทัลเพื่อธุรกิจ';
            if (m.includes('เทคโนโลยีสื่อดิจิทัล')) return 'เทคโนโลยีสื่อดิจิทัล';
            if (m.includes('สื่อศิลปะและการออกแบบ') || m.includes('ศิลปะและการออกแบบ') || m.includes('สื่อกราฟิกดีไซน์') || m.includes('กราฟิกดีไซน์')) return 'สื่อศิลปะและการออกแบบ';
            return m;
        }

        function renderMajorSummary() {
            const dashboard = document.getElementById('major-summary-dashboard');
            const summary = {};
            const sourceList = getActiveParticipantList();
            
            sourceList.forEach(log => {
                const major = log.is_external ? (log.faculty ? `บุคคลภายนอก (${log.faculty})` : 'บุคคลภายนอก') : normalizeMajor(log.major);
                if (!summary[major]) {
                    summary[major] = { total: 0, male: 0, female: 0, years: {} };
                }
                summary[major].total++;
                
                // Estimate Gender from Name Prefix
                const name = log.name || '';
                if (name.startsWith('นาย') || name.startsWith('Mr.')) {
                    summary[major].male++;
                } else if (name.startsWith('นางสาว') || name.startsWith('น.ส.') || name.startsWith('นาง') || name.startsWith('Ms.') || name.startsWith('Mrs.')) {
                    summary[major].female++;
                }
                
                // Estimate Year from Student ID Prefix
                const idStr = String(log.id).trim();
                if (idStr && idStr.length >= 2 && !isNaN(idStr.substring(0, 2))) {
                    const admissionYear = parseInt(idStr.substring(0, 2));
                    const now = new Date();
                    const thaiYear = now.getFullYear() + 543;
                    const academicYear = now.getMonth() < 5 ? thaiYear - 1 : thaiYear;
                    const currentYear = academicYear % 100;
                    let yearLevel = currentYear - admissionYear + 1;
                    if (yearLevel < 1) yearLevel = 1;
                    if (yearLevel > 4) yearLevel = "4+";
                    
                    const yLabel = "ชั้นปี " + yearLevel;
                    if (!summary[major].years[yLabel]) summary[major].years[yLabel] = 0;
                    summary[major].years[yLabel]++;
                }
            });
            
            const majors = Object.entries(summary).sort((a, b) => b[1].total - a[1].total);
            
            if (majors.length === 0) {
                dashboard.classList.add('hidden');
                return;
            }
            
            const colors = [
                { bg: 'bg-indigo-50', text: 'text-indigo-600', border: 'border-indigo-100', icon: 'ph-student', ring: 'ring-indigo-500' },
                { bg: 'bg-emerald-50', text: 'text-emerald-600', border: 'border-emerald-100', icon: 'ph-users-three', ring: 'ring-emerald-500' },
                { bg: 'bg-orange-50', text: 'text-orange-600', border: 'border-orange-100', icon: 'ph-users', ring: 'ring-orange-500' },
                { bg: 'bg-rose-50', text: 'text-rose-600', border: 'border-rose-100', icon: 'ph-user-list', ring: 'ring-rose-500' },
                { bg: 'bg-sky-50', text: 'text-sky-600', border: 'border-sky-100', icon: 'ph-user-focus', ring: 'ring-sky-500' }
            ];

            let html = '';
            majors.forEach(([major, data], index) => {
                const color = colors[index % colors.length];
                const isActive = activeMajorFilter === major;
                const isDimmed = activeMajorFilter !== '' && !isActive;
                const stateClasses = isActive ? `ring-2 ring-offset-2 ${color.ring} shadow-md` : (isDimmed ? 'opacity-40 grayscale-[30%]' : '');

                // Format Year Breakdown
                let yearsHtml = '';
                const sortedYears = Object.entries(data.years).sort((a, b) => a[0].localeCompare(b[0]));
                sortedYears.forEach(([y, c]) => {
                    yearsHtml += `<div class="flex flex-col items-center justify-center bg-slate-50/80 rounded-xl px-4 py-2 min-w-[75px] shrink-0 border border-slate-100 whitespace-nowrap">
                                    <div class="text-[11px] font-light text-slate-500 whitespace-nowrap">${y}</div>
                                    <div class="font-light text-slate-700 text-sm whitespace-nowrap">${c} <span class="text-[10px] font-light text-slate-400">คน</span></div>
                                  </div>`;
                });

                html += `
                    <div onclick="toggleMajorFilter('${major}')" class="cursor-pointer bg-white rounded-3xl border border-slate-200/70 shadow-sm p-4 md:p-5 transition-all hover:shadow-md hover:border-slate-300 ${stateClasses} custom-oneline-card group">
                        
                        <!-- Left: Major Info (Takes up 1/3 of space on large screens) -->
                        <div class="flex items-center gap-4 min-w-0 custom-oneline-left">
                            <div class="w-16 h-16 rounded-2xl ${color.bg} ${color.text} flex items-center justify-center shrink-0 transition-transform group-hover:scale-105">
                                <i class="ph-fill ${color.icon} text-3xl"></i>
                            </div>
                            <div class="flex flex-col justify-center min-w-0">
                                <p class="text-[10px] font-light text-slate-400 uppercase tracking-wide mb-0.5">สาขาวิชา</p>
                                <h4 class="font-light text-slate-800 text-lg leading-tight line-clamp-2" title="${major}">${major}</h4>
                                <div class="mt-1 flex items-baseline gap-1">
                                    <span class="text-xl font-light ${color.text} leading-none">${data.total}</span>
                                    <span class="text-[11px] font-light text-slate-400">คน</span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Middle: Gender Boxes (Centered on large screens) -->
                        <div class="flex items-center gap-3 overflow-x-auto no-scrollbar custom-oneline-middle">
                            <div class="flex items-center gap-3 bg-white rounded-xl px-3 sm:px-4 py-2 border border-slate-200 min-w-[110px]">
                                <div class="w-10 h-10 rounded-xl bg-blue-500 text-white flex items-center justify-center shrink-0 shadow-sm">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 256 256">
                                        <path d="M228,40V88a12,12,0,0,1-24,0V57l-49.33,49.33a84,84,0,1,1-17-17L187,40H156a12,12,0,0,1,0-24h52A20,20,0,0,1,228,40ZM104,204A60,60,0,1,0,44,144,60.07,60.07,0,0,0,104,204Z"></path>
                                    </svg>
                                </div>
                                <div class="flex flex-col leading-tight whitespace-nowrap">
                                    <span class="text-[11px] font-light text-slate-500">ชาย</span>
                                    <span class="font-light text-slate-800 text-sm">${data.male} <span class="font-light text-[10px] text-slate-400">คน</span></span>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 bg-white rounded-xl px-3 sm:px-4 py-2 border border-slate-200 min-w-[110px]">
                                <div class="w-10 h-10 rounded-xl text-white flex items-center justify-center shrink-0 shadow-sm" style="background-color: #ec4899;">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" fill="currentColor" viewBox="0 0 256 256">
                                        <path d="M212,104a84,84,0,1,0-96,83.13V204H92a12,12,0,0,0,0,24h24v20a12,12,0,0,0,24,0V228h24a12,12,0,0,0,0-24H140V187.13A84.15,84.15,0,0,0,212,104Zm-84,60a60,60,0,1,1,60-60A60.07,60.07,0,0,1,128,164Z"></path>
                                    </svg>
                                </div>
                                <div class="flex flex-col leading-tight whitespace-nowrap">
                                    <span class="text-[11px] font-light text-slate-500">หญิง</span>
                                    <span class="font-light text-slate-800 text-sm">${data.female} <span class="font-light text-[10px] text-slate-400">คน</span></span>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Right: Year Breakdown (Right-aligned on large screens) -->
                        <div class="flex items-center gap-2 overflow-x-auto no-scrollbar custom-oneline-right">
                            ${yearsHtml || '<div class="text-xs text-slate-400 py-2 whitespace-nowrap shrink-0">ไม่พบข้อมูลชั้นปี</div>'}
                        </div>
                    </div>
                `;
            });
            
            dashboard.innerHTML = html;
            dashboard.classList.remove('hidden');
        }

        async function loadActivityInfo() {
            // Data is already loaded via PHP!
        }

        async function loadCheckins() {
            const tbody = document.getElementById('checkin-tbody');
            try {
                const fd = new FormData();
                fd.append('action', 'getActivityCheckins');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                fd.append('activity_id', ACTIVITY_ID);
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                
                if(result.success) {
                    checkinHistory = Array.isArray(result.data) ? result.data : [];
                    registrationHistory = Array.isArray(result.registrations) ? result.registrations : [];
                    document.getElementById('checkin-count').textContent = checkinHistory.length;
                    const tabChkBadge = document.getElementById('tab-checkins-badge');
                    if (tabChkBadge) tabChkBadge.textContent = checkinHistory.length;
                    const regCountEl = document.getElementById('reg-count');
                    if (regCountEl) regCountEl.textContent = registrationHistory.length;
                    const tabRegBadge = document.getElementById('tab-regs-badge');
                    if (tabRegBadge) tabRegBadge.textContent = registrationHistory.length;

                    const meta = result.activity_meta || {};
                    const badgesEl = document.getElementById('activity-mode-badges');
                    if (badgesEl) {
                        let bHtml = '';
                        if (Number(meta.allow_external) === 1) {
                            bHtml += '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-teal-50 text-teal-700 border border-teal-200"><i class="ph-bold ph-globe-hemisphere-east"></i> เปิดรับคนนอก (บุคคลภายนอก/ต่างคณะ)</span>';
                        } else {
                            bHtml += '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-slate-100 text-slate-600 border border-slate-200"><i class="ph-bold ph-lock-simple"></i> เฉพาะ นศ. DIGIT</span>';
                        }
                        if (Number(meta.reg_enabled) === 1) {
                            bHtml += '<span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-medium bg-purple-50 text-purple-700 border border-purple-200"><i class="ph-bold ph-note-pencil"></i> เปิดลงทะเบียนล่วงหน้า</span>';
                        }
                        badgesEl.innerHTML = bHtml;
                    }

                    const showRegUi = Number(meta.reg_enabled) === 1 || registrationHistory.length > 0;
                    const regCard = document.getElementById('reg-count-card');
                    const regBtn = document.getElementById('tab-btn-registrations');
                    if (regCard) regCard.classList.toggle('hidden', !showRegUi);
                    if (regBtn) regBtn.classList.toggle('hidden', !showRegUi);

                    renderMajorSummary();
                    renderTable();
                } else {
                    tbody.innerHTML = `<tr><td colspan="5" class="p-10 text-center text-slate-400">ไม่สามารถโหลดข้อมูลได้</td></tr>`;
                    document.getElementById('paginationControls').classList.add('hidden');
                }
            } catch(e) {
                tbody.innerHTML = `<tr><td colspan="5" class="p-10 text-center text-slate-400">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>`;
                document.getElementById('paginationControls').classList.add('hidden');
            }
        }

        function resetPageAndRender() {
            currentPage = 1;
            renderTable();
        }

        function renderTable() {
            const tbody = document.getElementById('checkin-tbody');
            const searchInput = document.getElementById('searchInput');
            const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';
            const sourceList = getActiveParticipantList();
            
            const filteredData = sourceList.filter(log => {
                const matchesSearch = (log.id && String(log.id).toLowerCase().includes(searchTerm)) || 
                                      (log.name && String(log.name).toLowerCase().includes(searchTerm)) ||
                                      (log.faculty && String(log.faculty).toLowerCase().includes(searchTerm));
                
                const logMajor = log.is_external ? (log.faculty ? `บุคคลภายนอก (${log.faculty})` : 'บุคคลภายนอก') : normalizeMajor(log.major);
                const matchesMajor = activeMajorFilter === '' || logMajor === activeMajorFilter;

                return matchesSearch && matchesMajor;
            });

            const totalPages = Math.ceil(filteredData.length / itemsPerPage) || 1;
            if (currentPage > totalPages) currentPage = totalPages;
            
            document.getElementById('pageInfo').innerText = `หน้า ${currentPage} / ${totalPages}`;
            document.getElementById('btn-prev').disabled = currentPage === 1;
            document.getElementById('btn-next').disabled = currentPage === totalPages;
            document.getElementById('paginationControls').classList.remove('hidden');

            const start = (currentPage - 1) * itemsPerPage;
            const end = start + itemsPerPage;
            const paginatedData = filteredData.slice(start, end);

            if (paginatedData.length === 0) {
                tbody.innerHTML = `<tr><td colspan="5" class="p-10 text-center text-slate-400">${activeTab === 'registrations' ? 'ยังไม่มีผู้ลงทะเบียนล่วงหน้า' : 'ไม่พบข้อมูล หรือ ยังไม่มีประวัติการเช็กชื่อ'}</td></tr>`;
                return;
            }

            const delRecordType = activeTab === 'registrations' ? 'registration' : 'checkin';
            let html = '';
            paginatedData.forEach(log => {
                const extBadge = log.is_external
                    ? `<span class="inline-flex items-center gap-1 ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-teal-50 text-teal-700 border border-teal-200">คนนอก</span>`
                    : '';
                const regStatusBadge = (activeTab === 'registrations' && log.has_checked_in)
                    ? `<span class="inline-flex items-center gap-1 ml-1.5 px-2 py-0.5 rounded-full text-[10px] font-medium bg-emerald-50 text-emerald-700 border border-emerald-200">เช็กชื่อแล้ว</span>`
                    : '';
                const facultyLine = log.is_external && log.faculty
                    ? `<div class="text-[11px] text-teal-600 mt-0.5">${escapeHTML(log.faculty)}</div>`
                    : '';
                const phoneLine = log.phone
                    ? `<div class="text-[11px] text-slate-400 mt-0.5">โทร: ${escapeHTML(log.phone)}</div>`
                    : '';
                html += `
                    <tr class="hover:bg-slate-50 transition-colors group">
                        <td class="p-5 text-slate-500 font-light">${escapeHTML(log.time || '-')}</td>
                        <td class="p-5 font-light text-slate-700 font-mono">${escapeHTML(String(log.id || '-'))}</td>
                        <td class="p-5 font-light text-slate-700">${escapeHTML(log.name || 'ไม่ระบุชื่อ')}${extBadge}${regStatusBadge}${phoneLine}</td>
                        <td class="p-5 text-slate-500 font-light text-xs bg-slate-50"><span class="px-2 py-1 rounded-md bg-white border border-slate-200">${escapeHTML(normalizeMajor(log.major))}</span>${facultyLine}</td>
                        <td class="p-5 text-center">
                            <button type="button" onclick="deleteParticipant('${escapeHTML(String(log.id || ''))}', '${delRecordType}')" class="text-red-500 hover:text-red-700 transition-colors p-2 rounded-lg hover:bg-red-50" title="ลบข้อมูล">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </td>
                    </tr>
                `;
            });
            tbody.innerHTML = html;
        }

        async function deleteParticipant(studentId, recordType = 'checkin') {
            const label = recordType === 'registration' ? 'รายชื่อลงทะเบียนล่วงหน้า' : 'ข้อมูลการเข้าร่วม';
            const result = await Swal.fire({
                title: 'ยืนยันการลบข้อมูล?',
                text: `คุณต้องการลบ${label}ของรหัส ${studentId} ใช่หรือไม่? การกระทำนี้ไม่สามารถกู้คืนได้`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบข้อมูลเลย!',
                cancelButtonText: 'ยกเลิก'
            });

            if (result.isConfirmed) {
                try {
                    const formData = new FormData();
                    formData.append('activity_id', ACTIVITY_ID);
                    formData.append('student_id', studentId);
                    formData.append('record_type', recordType);
                    
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if (csrfMeta) formData.append('csrf_token', csrfMeta.content);

                    const res = await fetch('delete_participant.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    
                    if (data.success) {
                        await Swal.fire('สำเร็จ!', data.message, 'success');
                        await loadCheckins(); // Reload table
                    } else {
                        Swal.fire('ผิดพลาด!', data.message, 'error');
                    }
                } catch (err) {
                    Swal.fire('ผิดพลาด!', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }

        async function luckyDraw() {
            try {
                if (!checkinHistory || checkinHistory.length === 0) {
                    Swal.fire('ข้อผิดพลาด', 'ยังไม่มีผู้เข้าร่วมกิจกรรมนี้', 'error');
                    return;
                }

                const result = await Swal.fire({
                    title: 'สุ่มรายชื่อ (Lucky Draw)',
                    text: 'คลิกปุ่มด้านล่างเพื่อเริ่มสุ่มรายชื่อจากผู้ที่เช็คชื่อแล้ว',
                    icon: 'info',
                    showCancelButton: true,
                    confirmButtonText: 'เริ่มสุ่มเลย!',
                    cancelButtonText: 'ยกเลิก',
                    confirmButtonColor: '#9333ea',
                    customClass: {
                        confirmButton: 'bg-purple-600 hover:bg-purple-700 text-white font-light py-3 px-6 rounded-xl',
                        cancelButton: 'bg-slate-200 hover:bg-slate-300 text-slate-700 font-light py-3 px-6 rounded-xl ml-2'
                    },
                    buttonsStyling: false
                });

                if (result.isConfirmed) {
                    let counter = 0;
                    const maxSpins = 30;
                    
                    await Swal.fire({
                        title: 'กำลังสุ่ม...',
                        html: '<div id="lucky-draw-content" class="h-32 flex flex-col justify-center items-center"><div class="text-xl text-slate-500 font-light animate-pulse">เตรียมพร้อม...</div></div>',
                        showConfirmButton: false,
                        allowOutsideClick: false,
                        icon: 'question',
                        didOpen: () => {
                            const contentDiv = document.getElementById('lucky-draw-content');
                            
                            const interval = setInterval(() => {
                                const randomIndex = Math.floor(Math.random() * checkinHistory.length);
                                const randomPerson = checkinHistory[randomIndex];
                                
                                if (contentDiv) {
                                    contentDiv.innerHTML = `
                                        <div class="text-4xl font-light text-slate-600 my-2">${escapeHTML(randomPerson.id || '-')}</div>
                                        <div class="text-xl text-slate-500 font-light truncate w-full px-4">${escapeHTML(randomPerson.name || 'ไม่ระบุชื่อ')}</div>
                                    `;
                                }

                                counter++;
                                if (counter >= maxSpins) {
                                    clearInterval(interval);
                                    
                                    const finalIndex = Math.floor(Math.random() * checkinHistory.length);
                                    const winner = checkinHistory[finalIndex];
                                    
                                    // Save to lucky draw winners history
                                    const saveFd = new FormData();
                                    saveFd.append('action', 'saveLuckyDrawWinners');
                                    saveFd.append('winners', winner.id);
                                    saveFd.append('note', `กิจกรรม: <?= addslashes($activity_title ?? 'ไม่ทราบชื่อ') ?>`);
                                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                                    if (csrfMeta) saveFd.append('csrf_token', csrfMeta.content);
                                    fetch(API_URL, { method: 'POST', body: saveFd }).catch(e => console.error(e));

                                    setTimeout(() => {
                                        Swal.fire({
                                            title: 'ผลการสุ่มรายชื่อ',
                                            html: `<div class="text-slate-500 mb-2 font-light">รหัสนักศึกษาที่ได้รับการสุ่มคือ</div>
                                                   <div class="text-5xl font-light text-purple-600 my-4">${winner.id || '-'}</div>
                                                   <div class="text-2xl font-light text-slate-800">${winner.name || 'ไม่ระบุชื่อ'}</div>
                                                   <div class="text-md text-slate-500 mt-2">${winner.major || '-'}</div>`,
                                            confirmButtonText: 'ปิดหน้าต่าง',
                                            confirmButtonColor: '#9333ea',
                                            backdrop: `rgba(147, 51, 234, 0.4)`,
                                            customClass: {
                                                popup: 'rounded-[2rem] p-8',
                                                confirmButton: 'bg-purple-600 hover:bg-purple-700 text-white font-light py-3 px-8 rounded-xl mt-4 shadow-lg shadow-purple-500/30 transition-all'
                                            },
                                            buttonsStyling: false
                                        });
                                    }, 200);
                                }
                            }, 80);
                        }
                    });
                }
            } catch(e) {
                alert("พบข้อผิดพลาด: " + e.message);
                console.error(e);
            }
        }

        function prevPage() { if (currentPage > 1) { currentPage--; renderTable(); } }
        function nextPage() { const totalPages = Math.ceil(getActiveParticipantList().length / itemsPerPage) || 1; if (currentPage < totalPages) { currentPage++; renderTable(); } }

        document.addEventListener('DOMContentLoaded', () => {
            loadActivityInfo();
            loadCheckins();
        });
    </script>
</body>
</html>















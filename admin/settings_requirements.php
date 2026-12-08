<?php
require_once '../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}

$pageTitle = 'ตั้งค่าเกณฑ์กิจกรรม';
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars(generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
    <title><?= $pageTitle ?> - DIGIT</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Sarabun', sans-serif; }

        /* 5-Tier Responsive Architecture: Mobile -> Tablet -> Notebook -> Desktop -> Large Display */
        .req-main {
            padding: 14px 14px 36px 14px;
        }
        .req-shell {
            width: 100%;
            max-width: 100%;
            margin-left: auto;
            margin-right: auto;
        }
        .req-header-card {
            display: flex;
            flex-direction: column;
            gap: 16px;
            padding: 18px;
        }
        .req-tabs {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 6px;
            width: 100%;
        }
        .req-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
            align-items: start;
        }
        .req-card {
            padding: 18px;
        }
        .req-save-bar {
            position: sticky;
            bottom: 12px;
            z-index: 20;
            display: flex;
            flex-direction: column;
            gap: 10px;
            padding: 12px 16px;
            border-radius: 18px;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid #e2e8f0;
            box-shadow: 0 12px 30px -8px rgba(15, 23, 42, 0.14);
        }
        .req-save-btn {
            width: 100%;
            justify-content: center;
        }

        /* Tablet (640px - 1023px) */
        @media (min-width: 640px) {
            .req-main { padding: 20px 24px 40px 24px; }
            .req-header-card { padding: 24px; }
            .req-card { padding: 24px; }
            .req-tabs { display: inline-flex; width: auto; }
            .req-save-bar {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                padding: 14px 20px;
            }
            .req-save-btn { width: auto; }
        }

        /* Notebook (1024px - 1279px) */
        @media (min-width: 1024px) {
            .req-main { padding: 26px 28px 44px 28px; }
            .req-shell { max-width: 1180px; }
            .req-header-card {
                flex-direction: row;
                align-items: center;
                justify-content: space-between;
                padding: 26px 30px;
            }
            .req-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 20px;
            }
        }

        /* Desktop (1280px - 1535px) */
        @media (min-width: 1280px) {
            .req-main { padding: 30px 36px 48px 36px; }
            .req-shell { max-width: 1440px; }
            .req-grid { gap: 24px; }
            .req-card { padding: 28px; }
        }

        /* Large Display & Ultrawide (>= 1536px) */
        @media (min-width: 1536px) {
            .req-main { padding: 36px 44px 56px 44px; }
            .req-shell { max-width: 1720px; }
            .req-grid { gap: 28px; }
            .req-card { padding: 32px; }
        }
    </style>
</head>
<body class="bg-[#f8f9fc] text-slate-800 flex h-screen overflow-hidden selection:bg-blue-100 selection:text-blue-900">

    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col h-screen overflow-hidden relative transition-all duration-300 min-w-0" id="main-content">
        
        <!-- Top Navigation -->
        <header class="bg-white/80 backdrop-blur-md border-b border-slate-200/50 sticky top-0 z-30 h-16 sm:h-20 flex items-center justify-between px-4 sm:px-8 shadow-sm">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" onclick="toggleSidebar()" class="p-2 -ml-2 rounded-xl hover:bg-slate-100 text-slate-500 hover:text-blue-600 transition-colors md:hidden">
                    <i class="ph-bold ph-list text-2xl"></i>
                </button>
                <div class="min-w-0">
                    <h1 class="text-lg sm:text-2xl font-black text-slate-800 tracking-tight truncate">ตั้งค่าเกณฑ์กิจกรรม</h1>
                    <div class="hidden sm:flex items-center gap-2 text-sm text-slate-500 font-medium">
                        <span>ตั้งค่า</span>
                        <i class="ph-bold ph-caret-right text-xs"></i>
                        <span class="text-blue-600">เกณฑ์กิจกรรม</span>
                    </div>
                </div>
            </div>
            
            <div class="flex items-center gap-3 sm:gap-4 shrink-0">
                <a href="../" target="_blank" rel="noopener noreferrer" class="flex items-center justify-center w-10 h-10 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-600 transition-all hover:scale-105" title="ดูหน้าเว็บ">
                    <i class="ph-bold ph-browser text-lg"></i>
                </a>
            </div>
        </header>

        <!-- Main Scrollable Area -->
        <main class="flex-1 overflow-y-auto overflow-x-hidden scroll-smooth req-main">
            
            <div class="req-shell space-y-6 lg:space-y-8">
                
                <!-- Header -->
                <div class="req-header-card bg-white rounded-[24px] shadow-sm border border-slate-100">
                    <div class="min-w-0">
                        <h2 class="text-xl sm:text-2xl font-bold text-slate-800 flex items-center gap-2">
                            <i class="ph-fill ph-faders text-blue-500 shrink-0"></i>
                            <span>จัดการเกณฑ์และรายชื่อกิจกรรม</span>
                        </h2>
                        <p class="text-sm sm:text-base text-slate-500 mt-1.5">ตั้งค่ากิจกรรมบังคับและกิจกรรมทางเลือก สำหรับนักศึกษาแต่ละชั้นปี เพื่อใช้ในการคำนวณคุณสมบัติการออกฝึกประสบการณ์วิชาชีพ</p>
                    </div>
                    
                    <div class="req-tabs bg-slate-100 p-1 rounded-xl shrink-0">
                        <button type="button" onclick="switchTab('1')" id="tab-btn-1" class="tab-btn px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition-colors whitespace-nowrap bg-white text-blue-600 shadow-sm text-center">ปี 1</button>
                        <button type="button" onclick="switchTab('2')" id="tab-btn-2" class="tab-btn px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition-colors whitespace-nowrap text-slate-500 hover:text-slate-700 text-center">ปี 2</button>
                        <button type="button" onclick="switchTab('3')" id="tab-btn-3" class="tab-btn px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition-colors whitespace-nowrap text-slate-500 hover:text-slate-700 text-center">ปี 3</button>
                        <button type="button" onclick="switchTab('transfer')" id="tab-btn-transfer" class="tab-btn px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition-colors whitespace-nowrap text-slate-500 hover:text-slate-700 text-center">เทียบโอน</button>
                    </div>
                </div>

                <!-- Form Area (Dynamic) -->
                <div id="form-container" class="opacity-50 pointer-events-none transition-opacity duration-300">
                    <div class="text-center py-10">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-4xl text-blue-500"></i>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- Template for form -->
    <template id="req-form-template">
        <form onsubmit="saveRequirements(event)" class="space-y-6">
            <input type="hidden" id="current_program_type" value="">
            
            <div class="req-grid">
                
                <!-- Mandatory Activities -->
                <div class="req-card bg-white rounded-[24px] shadow-sm border border-slate-200 min-w-0">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-orange-100 flex items-center justify-center text-orange-600 shrink-0">
                            <i class="ph-fill ph-star text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-lg text-slate-800">กิจกรรมบังคับ</h3>
                            <p class="text-sm text-slate-500">กิจกรรมที่นักศึกษาทุกคนต้องผ่าน</p>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-bold text-slate-700 mb-2">จำนวนขั้นต่ำที่ต้องผ่าน</label>
                        <input type="number" id="mandatory_count" required min="0" class="w-full sm:w-36 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-sm font-bold text-slate-700">รายชื่อกิจกรรมบังคับ</label>
                            <button type="button" onclick="addActivityItem('mandatory')" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1 bg-orange-50 hover:bg-orange-100 px-3 py-1.5 rounded-lg transition-colors shrink-0">
                                <i class="ph-bold ph-plus"></i> เพิ่ม
                            </button>
                        </div>
                        <div id="mandatory_list_container" class="space-y-2.5">
                            <!-- Items injected here -->
                        </div>
                    </div>
                </div>

                <!-- Elective Activities -->
                <div class="req-card bg-white rounded-[24px] shadow-sm border border-slate-200 min-w-0">
                    <div class="flex items-center gap-3 mb-6 pb-4 border-b border-slate-100">
                        <div class="w-10 h-10 rounded-xl bg-blue-100 flex items-center justify-center text-blue-600 shrink-0">
                            <i class="ph-fill ph-squares-four text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <h3 class="font-bold text-lg text-slate-800">กิจกรรมทางเลือก</h3>
                            <p class="text-sm text-slate-500">กิจกรรมที่เลือกเข้าร่วมได้ตามความสนใจ</p>
                        </div>
                    </div>
                    
                    <div class="mb-6">
                        <label class="block text-sm font-bold text-slate-700 mb-2">จำนวนขั้นต่ำที่ต้องผ่าน</label>
                        <input type="number" id="elective_count" required min="0" class="w-full sm:w-36 px-4 py-2.5 bg-slate-50 border border-slate-200 rounded-xl text-slate-800 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all font-medium">
                    </div>
                    
                    <div class="space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="block text-sm font-bold text-slate-700">รายชื่อกิจกรรมทางเลือก</label>
                            <button type="button" onclick="addActivityItem('elective')" class="text-xs font-bold text-blue-600 hover:text-blue-700 flex items-center gap-1 bg-blue-50 hover:bg-blue-100 px-3 py-1.5 rounded-lg transition-colors shrink-0">
                                <i class="ph-bold ph-plus"></i> เพิ่ม
                            </button>
                        </div>
                        <div id="elective_list_container" class="space-y-2.5">
                            <!-- Items injected here -->
                        </div>
                    </div>
                </div>

            </div>

            <!-- Docked Sticky Save Action Bar (no overlap over text inputs) -->
            <div class="req-save-bar">
                <div class="flex items-center gap-2 text-xs sm:text-sm text-slate-500 font-medium">
                    <i class="ph-bold ph-info text-blue-500 text-base shrink-0"></i>
                    <span>ตรวจสอบจำนวนขั้นต่ำและรายชื่อกิจกรรมให้ครบถ้วนก่อนกดบันทึก</span>
                </div>
                <button type="submit" class="req-save-btn px-6 sm:px-8 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl shadow-[0_8px_16px_-6px_rgba(37,99,235,0.4)] transition-all hover:-translate-y-0.5 flex items-center gap-2 text-sm sm:text-base shrink-0 cursor-pointer">
                    <i class="ph-bold ph-floppy-disk text-lg"></i> บันทึกการเปลี่ยนแปลง
                </button>
            </div>
            
        </form>
    </template>

    <script>
        let reqData = {};
        let currentTab = '1';

        document.addEventListener('DOMContentLoaded', () => {
            fetchRequirements();
        });

        async function fetchRequirements() {
            try {
                const res = await fetch('api_requirements.php');
                const text = await res.text(); // Get raw text to debug
                try {
                    const json = JSON.parse(text);
                    if(json.success) {
                        reqData = json.data;
                        renderForm();
                    } else {
                        Swal.fire('ข้อผิดพลาด', json.message, 'error');
                    }
                } catch(e) {
                    Swal.fire('ข้อผิดพลาด (Invalid JSON)', text.substring(0, 500), 'error');
                    console.error("Raw response:", text);
                }
            } catch(e) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้: ' + e.message, 'error');
            }
        }

        function switchTab(tab) {
            currentTab = tab;
            // Update UI
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.className = 'tab-btn px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition-colors whitespace-nowrap text-slate-500 hover:text-slate-700 text-center';
            });
            const activeBtn = document.getElementById('tab-btn-' + tab);
            activeBtn.className = 'tab-btn px-3 sm:px-4 py-2 text-xs sm:text-sm font-bold rounded-lg transition-colors whitespace-nowrap bg-white text-blue-600 shadow-sm text-center';
            
            renderForm();
        }

        function renderForm() {
            const container = document.getElementById('form-container');
            const tmpl = document.getElementById('req-form-template');
            container.innerHTML = '';
            container.appendChild(tmpl.content.cloneNode(true));
            
            const data = reqData[currentTab] || {mandatory_count: 0, elective_count: 0, mandatory_list: [], elective_list: []};
            
            document.getElementById('current_program_type').value = currentTab;
            document.getElementById('mandatory_count').value = data.mandatory_count;
            document.getElementById('elective_count').value = data.elective_count;
            
            const mContainer = document.getElementById('mandatory_list_container');
            const eContainer = document.getElementById('elective_list_container');
            
            data.mandatory_list.forEach(item => mContainer.appendChild(createActivityItem('mandatory', item)));
            data.elective_list.forEach(item => eContainer.appendChild(createActivityItem('elective', item)));
            
            if(data.mandatory_list.length === 0) addActivityItem('mandatory');
            if(data.elective_list.length === 0) addActivityItem('elective');
            
            container.classList.remove('opacity-50', 'pointer-events-none');
        }

        function createActivityItem(type, value = '') {
            const div = document.createElement('div');
            div.className = 'flex items-start gap-2 group';
            
            const input = document.createElement('textarea');
            input.rows = 2;
            input.name = `${type}_list[]`;
            input.value = value;
            input.className = 'flex-1 px-3 py-2 bg-white border border-slate-200 rounded-lg text-sm text-slate-700 focus:outline-none focus:ring-2 focus:ring-blue-500/20 focus:border-blue-500 transition-all resize-none';
            input.placeholder = 'ชื่อกิจกรรม...';
            
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.innerHTML = '<i class="ph-bold ph-trash"></i>';
            btn.className = 'w-9 h-9 shrink-0 flex items-center justify-center rounded-lg text-slate-300 hover:text-red-500 hover:bg-red-50 transition-colors mt-0.5';
            btn.onclick = () => div.remove();
            
            div.appendChild(input);
            div.appendChild(btn);
            return div;
        }

        function addActivityItem(type) {
            document.getElementById(`${type}_list_container`).appendChild(createActivityItem(type));
        }

        async function saveRequirements(e) {
            e.preventDefault();
            const form = e.target;
            
            const mInputs = Array.from(form.querySelectorAll('textarea[name="mandatory_list[]"]')).map(el => el.value.trim()).filter(v => v);
            const eInputs = Array.from(form.querySelectorAll('textarea[name="elective_list[]"]')).map(el => el.value.trim()).filter(v => v);
            
            const payload = {
                program_type: document.getElementById('current_program_type').value,
                mandatory_count: parseInt(document.getElementById('mandatory_count').value),
                elective_count: parseInt(document.getElementById('elective_count').value),
                mandatory_list: mInputs,
                elective_list: eInputs
            };
            
            // Show loading
            Swal.fire({
                title: 'กำลังบันทึก...',
                allowOutsideClick: false,
                didOpen: () => Swal.showLoading()
            });
            
            try {
                const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';
                const res = await fetch('api_requirements.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, payload))
                });
                const json = await res.json();
                
                if(json.success) {
                    Swal.fire('สำเร็จ!', json.message, 'success');
                    reqData[payload.program_type] = {
                        mandatory_count: payload.mandatory_count,
                        elective_count: payload.elective_count,
                        mandatory_list: mInputs,
                        elective_list: eInputs
                    };
                } else {
                    Swal.fire('ข้อผิดพลาด', json.message, 'error');
                }
            } catch(err) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
            }
        }

        // Toggle Sidebar function (if missing from layout)
        function toggleSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const overlay = document.getElementById('admin-sidebar-overlay');
            if(sidebar) sidebar.classList.toggle('hidden');
            if(overlay) overlay.classList.toggle('hidden');
        }
    </script>
</body>
</html>

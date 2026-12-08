<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการข่าวสาร | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        .news-row.dragging { opacity: 0.45; background-color: #eff6ff !important; }
        .news-row.drag-over-top { border-top: 2.5px solid #2563eb !important; }
        .news-row.drag-over-bottom { border-bottom: 2.5px solid #2563eb !important; }
        .drag-handle { touch-action: none; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden relative w-full h-full min-w-0">
        <!-- Mobile & Tablet Header -->
        <header class="md:hidden bg-slate-900 text-white p-3.5 sm:p-4 flex justify-between items-center z-20 shadow-sm shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-800 text-slate-200 rounded-xl hover:bg-slate-700 transition-colors focus:outline-none" aria-label="Open Menu">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <div>
                    <h1 class="text-base sm:text-lg font-black text-white leading-tight">DIGIT<span class="text-blue-400">.ADMIN</span></h1>
                    <p class="text-[10px] text-slate-400 font-medium">จัดการข่าวสาร</p>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-500/90 hover:bg-red-600 text-white rounded-xl transition-colors flex items-center justify-center" title="ออกจากระบบ"><i class="ph-bold ph-sign-out text-base"></i></a>
        </header>

        <!-- Main Body -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3.5 sm:p-6 lg:p-8 2xl:p-10">
            <div class="max-w-7xl 2xl:max-w-[1600px] 3xl:max-w-[1800px] mx-auto space-y-5 sm:space-y-6 lg:space-y-8">
                
                <!-- Page Header -->
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-end gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-blue-50 border border-blue-100 text-blue-600 text-xs sm:text-sm font-bold mb-2">
                            <i class="ph-bold ph-newspaper"></i> News Management
                        </div>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight">จัดการข่าวสาร</h1>
                        <p class="text-slate-500 font-medium text-xs sm:text-sm lg:text-base mt-1">ระบบเพิ่มเติม/แก้ไข/ลบ ประกาศและข่าวสารบนเว็บไซต์</p>
                    </div>
                    <button type="button" class="w-full sm:w-auto px-5 py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl sm:rounded-2xl shadow-lg shadow-blue-500/20 hover:shadow-xl hover:shadow-blue-500/30 transition-all text-xs sm:text-sm flex items-center justify-center gap-2 active:scale-98" onclick="openNewsModal()">
                        <i class="ph-bold ph-plus text-base"></i> <span>สร้างข่าวใหม่</span>
                    </button>
                </div>

                <!-- 1. Mobile & Tablet Card View (md:hidden) -->
                <div id="news-mobile-cards" class="md:hidden space-y-3">
                    <div class="p-8 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500 mb-2"></i>
                        <p class="text-xs text-slate-500">กำลังโหลดข่าวสาร...</p>
                    </div>
                </div>

                <!-- 2. Desktop Table View (hidden md:block) -->
                <div class="hidden md:block bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left min-w-[800px]">
                            <thead class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-bold">
                                <tr>
                                    <th class="p-4 lg:p-5 text-center w-28">ย้ายลำดับ</th>
                                    <th class="p-4 lg:p-5">วันที่โพสต์</th>
                                    <th class="p-4 lg:p-5">หมวดหมู่</th>
                                    <th class="p-4 lg:p-5 w-2/5">หัวข้อข่าว</th>
                                    <th class="p-4 lg:p-5 text-center">ข่าวสารเด่น</th>
                                    <th class="p-4 lg:p-5 text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="news-tbody" class="text-sm bg-white divide-y divide-slate-100">
                                <tr><td colspan="6" class="p-10 text-center text-slate-400"><i class="ph-duotone ph-spinner-gap animate-spin text-2xl text-blue-500 mb-2"></i><br>กำลังโหลด...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- News Modal (Add / Edit) -->
    <div id="newsModal" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-md z-[100] flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white rounded-2xl sm:rounded-[32px] p-4 sm:p-6 lg:p-8 max-w-2xl lg:max-w-3xl w-full relative max-h-[92vh] flex flex-col shadow-2xl border border-slate-100 overflow-hidden">
            <!-- Modal Header -->
            <div class="flex items-center justify-between pb-4 border-b border-slate-100 shrink-0">
                <div>
                    <h3 id="newsModalTitle" class="text-lg sm:text-2xl font-black text-slate-800">สร้างข่าวใหม่</h3>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5">กรอกรายละเอียดเพื่อเผยแพร่ข่าวสารบนเว็บไซต์</p>
                </div>
                <button type="button" onclick="closeNewsModal()" class="w-9 h-9 sm:w-10 sm:h-10 bg-slate-100 hover:bg-slate-200 rounded-full text-slate-600 flex items-center justify-center transition-colors">
                    <i class="ph-bold ph-x text-lg"></i>
                </button>
            </div>
            
            <!-- Modal Scrollable Body -->
            <div class="flex-1 overflow-y-auto py-4 space-y-4 sm:space-y-5 custom-scrollbar pr-1">
                <!-- Auto-Fetch Section -->
                <div class="p-4 sm:p-5 bg-gradient-to-br from-blue-50 to-indigo-50 border border-blue-100 rounded-2xl relative overflow-hidden">
                    <div class="absolute top-0 right-0 -mt-4 -mr-4 w-24 h-24 bg-blue-500/10 rounded-full blur-xl pointer-events-none"></div>
                    <label class="block text-xs sm:text-sm font-bold text-blue-900 mb-2 flex items-center gap-2">
                        <i class="ph-fill ph-magic-wand text-blue-600 text-base sm:text-lg"></i> ดึงข้อมูลอัตโนมัติ (Auto-Fetch ลิงก์ข่าว)
                    </label>
                    <div class="flex flex-col sm:flex-row gap-2 relative z-10">
                        <input type="url" id="auto-fetch-url" placeholder="วางลิงก์ข่าว เช่น Facebook, สำนักข่าว..." class="flex-1 px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-xl border border-blue-200 focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none text-xs sm:text-sm bg-white shadow-2xs">
                        <button type="button" onclick="fetchOgData()" id="fetchBtn" class="px-5 py-2.5 sm:py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition-all shadow-md shadow-blue-500/20 flex items-center justify-center gap-2 active:scale-95 text-xs sm:text-sm whitespace-nowrap">
                            <i class="ph-bold ph-download-simple"></i> ดึงข้อมูล
                        </button>
                    </div>
                    <p class="text-[11px] text-blue-700/70 mt-2">ระบบจะดึงหัวข้อ, เนื้อหา และรูปภาพมาเติมในช่องด้านล่างให้อัตโนมัติ</p>
                </div>

                <form id="newsForm" onsubmit="submitNews(event)" class="space-y-4">
                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-1.5">หัวข้อข่าว <span class="text-red-500">*</span></label>
                        <input type="text" id="news-title" required class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-xs sm:text-sm font-medium">
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 sm:gap-4">
                        <div>
                            <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-1.5">หมวดหมู่ข่าว</label>
                            <select id="news-category" class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 outline-none transition-all text-xs sm:text-sm">
                                <option value="ประกาศ">ประกาศทั่วไป</option>
                                <option value="ประกาศสำนัก">ประกาศสำนัก</option>
                                <option value="กิจกรรม">กิจกรรม</option>
                                <option value="ทุนการศึกษา">ทุนการศึกษา</option>
                                <option value="ชมรม">ชมรม</option>
                            </select>
                        </div>
                        <div class="flex items-center sm:items-end pb-1 sm:pb-2.5">
                            <label class="flex items-center gap-2.5 cursor-pointer select-none">
                                <input type="checkbox" id="news-featured" class="w-5 h-5 text-blue-600 rounded border-slate-300 focus:ring-blue-500">
                                <span class="text-xs sm:text-sm font-bold text-slate-700">ปักหมุดเป็นข่าวเด่น (Featured)</span>
                            </label>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-1.5">เนื้อหาข่าวสาร <span class="text-red-500">*</span></label>
                        <textarea id="news-content" required rows="4" class="w-full px-3.5 sm:px-4 py-2.5 sm:py-3 rounded-xl border border-slate-200 bg-slate-50 focus:bg-white focus:border-blue-500 focus:ring-2 focus:ring-blue-100 outline-none transition-all text-xs sm:text-sm" placeholder="รายละเอียดข่าวสาร..."></textarea>
                    </div>

                    <div>
                        <label class="block text-xs sm:text-sm font-bold text-slate-700 mb-1.5">รูปภาพประกอบข่าว</label>
                        <div class="relative group">
                            <div id="upload-label-wrapper">
                                <input type="file" id="news-image" accept="image/*" class="hidden" onchange="previewImage(this)">
                                <label for="news-image" class="flex flex-col items-center justify-center w-full h-32 sm:h-40 border-2 border-slate-300 border-dashed rounded-xl cursor-pointer bg-slate-50 hover:bg-slate-100 transition-colors">
                                    <div class="flex flex-col items-center justify-center p-4">
                                        <i class="ph-duotone ph-image text-3xl sm:text-4xl text-slate-400 mb-1.5"></i>
                                        <p class="text-xs sm:text-sm text-slate-600 font-bold">แตะเพื่ออัปโหลดรูปภาพ</p>
                                        <p class="text-[11px] text-slate-400 mt-0.5">รองรับไฟล์ JPG, PNG, WebP</p>
                                    </div>
                                </label>
                            </div>
                            <div id="img-preview-container" class="hidden relative w-full min-h-[140px] flex items-center justify-center rounded-xl overflow-hidden bg-slate-100 border border-slate-200">
                                <img id="img-preview" class="w-full object-contain max-h-[280px] sm:max-h-[380px]" alt="News Preview" onerror="this.src='../../assets/images/placeholder.png'; this.onerror=null;">
                                <button type="button" onclick="removeImage()" class="absolute top-3 right-3 w-9 h-9 bg-red-500 hover:bg-red-600 text-white rounded-full flex items-center justify-center shadow-lg transition-colors" title="ลบรูปภาพ">
                                    <i class="ph-bold ph-trash text-base"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex gap-2.5 sm:gap-3">
                        <button type="button" onclick="closeNewsModal()" class="flex-1 py-2.5 sm:py-3 bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold rounded-xl transition-colors text-xs sm:text-sm">ยกเลิก</button>
                        <button type="submit" id="submitBtn" class="flex-1 py-2.5 sm:py-3 bg-blue-600 hover:bg-blue-700 text-white font-bold rounded-xl transition-colors text-xs sm:text-sm shadow-md shadow-blue-500/20">เผยแพร่ข่าวสาร</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        const API_URL = '../../api/index.php';
        let imgBase64 = '';
        let newsData = [];
        let editingNewsId = null;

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

        async function loadNews() {
            const tbody = document.getElementById('news-tbody');
            const mobileCards = document.getElementById('news-mobile-cards');
            try {
                const fd = new FormData(); 
                fd.append('action', 'getNews');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                if (!res.ok) {
                    throw new Error(`HTTP ${res.status}: ${res.statusText}`);
                }
                const result = await res.json();
                
                if (result.success && result.data && result.data.length > 0) {
                    newsData = result.data;
                    let tableHtml = '';
                    let cardHtml = '';

                    result.data.forEach((n, index) => {
                        const date = (n.created_at || '').split(' ')[0] || '-';
                        const isFeatured = n.is_featured == 1;
                        const starHtml = isFeatured ? '<i class="ph-fill ph-star text-amber-400 text-xl" title="ข่าวเด่น"></i>' : '<span class="text-slate-300">-</span>';
                        
                        // Desktop Row
                        tableHtml += `
                        <tr class="hover:bg-slate-50/80 transition-colors news-row select-none" data-id="${n.id}">
                            <td class="p-3 lg:p-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <span class="w-6 text-center text-xs font-bold text-slate-400">#${index + 1}</span>
                                    <div class="inline-flex items-center bg-slate-100 p-0.5 rounded-lg border border-slate-200/80">
                                        <button type="button" onclick="moveNewsItem('${n.id}', 'up')" class="w-7 h-7 rounded-md flex items-center justify-center transition-all ${index === 0 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-blue-600 hover:text-white cursor-pointer active:scale-90'}" title="เลื่อนขึ้นด้านบน" ${index === 0 ? 'disabled' : ''}>
                                            <i class="ph-bold ph-caret-up text-sm"></i>
                                        </button>
                                        <button type="button" onclick="moveNewsItem('${n.id}', 'down')" class="w-7 h-7 rounded-md flex items-center justify-center transition-all ${index === result.data.length - 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-600 hover:bg-blue-600 hover:text-white cursor-pointer active:scale-90'}" title="เลื่อนลงด้านล่าง" ${index === result.data.length - 1 ? 'disabled' : ''}>
                                            <i class="ph-bold ph-caret-down text-sm"></i>
                                        </button>
                                    </div>
                                    <span class="drag-handle w-7 h-7 rounded-md flex items-center justify-center text-slate-400 hover:text-blue-600 hover:bg-blue-50 cursor-grab active:cursor-grabbing transition-colors" title="ลากเพื่อสลับลำดับข่าวสาร">
                                        <i class="ph-bold ph-dots-six-vertical text-base"></i>
                                    </span>
                                </div>
                            </td>
                            <td class="p-4 lg:p-5 text-slate-500 font-mono text-xs">${date}</td>
                            <td class="p-4 lg:p-5">
                                <span class="px-2.5 py-1 bg-blue-50 text-blue-700 text-xs font-bold rounded-lg border border-blue-100">${escapeHTML(n.category || 'ทั่วไป')}</span>
                            </td>
                            <td class="p-4 lg:p-5">
                                <div class="font-bold text-slate-800 line-clamp-2">${escapeHTML(n.title)}</div>
                            </td>
                            <td class="p-4 lg:p-5 text-center">${starHtml}</td>
                            <td class="p-4 lg:p-5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    <button type="button" onclick="editNews('${n.id}')" class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 hover:bg-blue-600 hover:text-white transition-all flex items-center justify-center" title="แก้ไข">
                                        <i class="ph-bold ph-pencil-simple text-base"></i>
                                    </button>
                                    <button type="button" onclick="deleteNews('${n.id}')" class="w-9 h-9 rounded-xl bg-red-50 text-red-600 hover:bg-red-600 hover:text-white transition-all flex items-center justify-center" title="ลบ">
                                        <i class="ph-bold ph-trash text-base"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>`;

                        // Mobile Card
                        cardHtml += `
                        <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3 news-card" data-id="${n.id}">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="w-6 h-6 rounded-md bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center">#${index + 1}</span>
                                    <span class="px-2 py-0.5 bg-blue-50 text-blue-700 text-[11px] font-bold rounded-md border border-blue-100">${escapeHTML(n.category || 'ทั่วไป')}</span>
                                    ${isFeatured ? '<span class="inline-flex items-center gap-1 px-2 py-0.5 bg-amber-50 text-amber-700 text-[10px] font-bold rounded-md border border-amber-200"><i class="ph-fill ph-star text-amber-500"></i> ข่าวเด่น</span>' : ''}
                                </div>
                                <span class="text-[11px] text-slate-400 font-mono">${date}</span>
                            </div>
                            <h3 class="text-sm font-bold text-slate-900 leading-snug line-clamp-2">${escapeHTML(n.title)}</h3>
                            <div class="flex items-center justify-between gap-2 pt-2 border-t border-slate-100">
                                <div class="inline-flex items-center gap-1 bg-slate-100 p-0.5 rounded-lg border border-slate-200/60">
                                    <button type="button" onclick="moveNewsItem('${n.id}', 'up')" class="px-2.5 py-1 text-xs font-bold rounded-md transition-all ${index === 0 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 bg-white shadow-2xs hover:bg-blue-600 hover:text-white active:scale-95'}" ${index === 0 ? 'disabled' : ''} title="เลื่อนขึ้น">
                                        <i class="ph-bold ph-caret-up"></i> ขึ้น
                                    </button>
                                    <button type="button" onclick="moveNewsItem('${n.id}', 'down')" class="px-2.5 py-1 text-xs font-bold rounded-md transition-all ${index === result.data.length - 1 ? 'text-slate-300 cursor-not-allowed' : 'text-slate-700 bg-white shadow-2xs hover:bg-blue-600 hover:text-white active:scale-95'}" ${index === result.data.length - 1 ? 'disabled' : ''} title="เลื่อนลง">
                                        <i class="ph-bold ph-caret-down"></i> ลง
                                    </button>
                                </div>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" onclick="editNews('${n.id}')" class="px-3 py-1.5 bg-blue-50 text-blue-600 font-bold text-xs rounded-lg hover:bg-blue-100 transition-colors flex items-center gap-1">
                                        <i class="ph-bold ph-pencil-simple"></i> แก้ไข
                                    </button>
                                    <button type="button" onclick="deleteNews('${n.id}')" class="px-3 py-1.5 bg-red-50 text-red-600 font-bold text-xs rounded-lg hover:bg-red-100 transition-colors flex items-center gap-1">
                                        <i class="ph-bold ph-trash"></i> ลบ
                                    </button>
                                </div>
                            </div>
                        </div>`;
                    });

                    tbody.innerHTML = tableHtml;
                    mobileCards.innerHTML = cardHtml;
                    initDragAndDrop();
                } else {
                    const emptyMsg = `
                        <div class="py-12 text-center text-slate-400 bg-white rounded-2xl border border-slate-200 p-6">
                            <div class="w-14 h-14 mx-auto rounded-2xl bg-slate-50 flex items-center justify-center text-slate-400 text-3xl mb-3">
                                <i class="ph-duotone ph-newspaper"></i>
                            </div>
                            <h3 class="text-base font-bold text-slate-700">ยังไม่มีข่าวสารในระบบ</h3>
                            <p class="text-xs text-slate-400 mt-1">กดปุ่ม "สร้างข่าวใหม่" ด้านบนเพื่อเพิ่มข่าวสาร</p>
                        </div>`;
                    tbody.innerHTML = `<tr><td colspan="6" class="p-12 text-center">${emptyMsg}</td></tr>`;
                    mobileCards.innerHTML = emptyMsg;
                }
            } catch(e) {
                console.error(e);
                const errMsg = '<div class="p-6 text-center text-red-500 text-xs">เกิดข้อผิดพลาดในการโหลดข้อมูลข่าวสาร</div>';
                tbody.innerHTML = `<tr><td colspan="6" class="p-6 text-center">${errMsg}</td></tr>`;
                mobileCards.innerHTML = errMsg;
            }
        }

        async function moveNewsItem(id, direction) {
            const fd = new FormData();
            fd.append('action', 'moveNews');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('id', id);
            fd.append('direction', direction);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token) {
                    const _csrfEl = document.querySelector('meta[name="csrf-token"]');
                    if (_csrfEl) _csrfEl.content = result.csrf_token;
                }
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: result.message || 'ย้ายตำแหน่งข่าวสารเรียบร้อย',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    loadNews();
                } else {
                    Swal.fire('แจ้งเตือน', result.message || 'ไม่สามารถย้ายข่าวสารได้', 'warning');
                }
            } catch(err) {
                Swal.fire('ผิดพลาด', 'การเชื่อมต่อเซิร์ฟเวอร์ล้มเหลว', 'error');
            }
        }

        function initDragAndDrop() {
            const tbody = document.getElementById('news-tbody');
            if (!tbody) return;
            const rows = tbody.querySelectorAll('tr[data-id]');
            let draggedRow = null;

            rows.forEach(row => {
                row.setAttribute('draggable', 'true');
                
                row.addEventListener('dragstart', (e) => {
                    draggedRow = row;
                    e.dataTransfer.effectAllowed = 'move';
                    e.dataTransfer.setData('text/plain', row.getAttribute('data-id'));
                    row.classList.add('dragging');
                });

                row.addEventListener('dragend', () => {
                    row.classList.remove('dragging');
                    rows.forEach(r => r.classList.remove('drag-over-top', 'drag-over-bottom'));
                });

                row.addEventListener('dragover', (e) => {
                    e.preventDefault();
                    e.dataTransfer.dropEffect = 'move';
                    if (row === draggedRow) return;

                    const rect = row.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    
                    rows.forEach(r => r.classList.remove('drag-over-top', 'drag-over-bottom'));
                    if (next) {
                        row.classList.add('drag-over-bottom');
                    } else {
                        row.classList.add('drag-over-top');
                    }
                });

                row.addEventListener('dragleave', () => {
                    row.classList.remove('drag-over-top', 'drag-over-bottom');
                });

                row.addEventListener('drop', async (e) => {
                    e.preventDefault();
                    row.classList.remove('drag-over-top', 'drag-over-bottom');
                    if (!draggedRow || draggedRow === row) return;

                    const rect = row.getBoundingClientRect();
                    const next = (e.clientY - rect.top) / (rect.bottom - rect.top) > 0.5;
                    tbody.insertBefore(draggedRow, next ? row.nextSibling : row);

                    // Collect new IDs sequence
                    const newOrder = Array.from(tbody.querySelectorAll('tr[data-id]')).map(r => r.getAttribute('data-id'));
                    await saveNewOrder(newOrder);
                });
            });
        }

        async function saveNewOrder(orderIds) {
            const fd = new FormData();
            fd.append('action', 'reorderNews');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            orderIds.forEach((id) => {
                fd.append('order[]', id);
            });

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token) {
                    const _csrfEl = document.querySelector('meta[name="csrf-token"]');
                    if (_csrfEl) _csrfEl.content = result.csrf_token;
                }
                if (result.success) {
                    Swal.fire({
                        icon: 'success',
                        title: 'บันทึกลำดับข่าวสารเรียบร้อย',
                        toast: true,
                        position: 'top-end',
                        showConfirmButton: false,
                        timer: 1500
                    });
                    loadNews();
                } else {
                    Swal.fire('ผิดพลาด', result.message || 'ไม่สามารถบันทึกลำดับได้', 'error');
                    loadNews();
                }
            } catch(err) {
                Swal.fire('ผิดพลาด', 'การเชื่อมต่อเซิร์ฟเวอร์ล้มเหลว', 'error');
                loadNews();
            }
        }

        async function deleteNews(id) {
            const confirm = await Swal.fire({
                title: 'ยืนยันการลบข่าวสาร?',
                text: 'เมื่อลบแล้วจะไม่สามารถกู้คืนได้',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบข่าวสาร',
                cancelButtonText: 'ยกเลิก'
            });
            if (!confirm.isConfirmed) return;

            const fd = new FormData();
            fd.append('action', 'deleteNews');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('id', id);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token) {
                    const _csrfEl = document.querySelector('meta[name="csrf-token"]');
                    if (_csrfEl) _csrfEl.content = result.csrf_token;
                }
                if (result.success) {
                    Swal.fire({ icon: 'success', title: 'ลบข่าวสารเรียบร้อย', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
                    loadNews();
                } else {
                    Swal.fire('ผิดพลาด', result.message || 'ไม่สามารถลบข่าวสารได้', 'error');
                }
            } catch(err) {
                Swal.fire('ผิดพลาด', 'การเชื่อมต่อเซิร์ฟเวอร์ล้มเหลว', 'error');
            }
        }

        function openNewsModal() {
            editingNewsId = null;
            document.getElementById('newsModalTitle').innerText = 'สร้างข่าวใหม่';
            document.getElementById('submitBtn').innerHTML = 'เผยแพร่ข่าวสาร';
            document.getElementById('newsForm').reset();
            removeImage();
            document.getElementById('newsModal').classList.remove('hidden');
        }

        function editNews(id) {
            const news = newsData.find(n => n.id == id);
            if (!news) return;
            
            editingNewsId = id;
            document.getElementById('newsModalTitle').innerText = 'แก้ไขข่าวสาร';
            document.getElementById('submitBtn').innerHTML = 'บันทึกการแก้ไข';
            
            document.getElementById('news-title').value = news.title || '';
            document.getElementById('news-category').value = news.category || 'ประกาศ';
            document.getElementById('news-content').value = news.content || '';
            document.getElementById('news-featured').checked = (news.is_featured == 1);
            
            if (news.image) {
                imgBase64 = news.image;
                const imgSrc = (news.image.startsWith('http') || news.image.startsWith('data:')) 
                    ? news.image 
                    : '../../' + news.image;
                document.getElementById('img-preview').src = imgSrc;
                document.getElementById('img-preview-container').classList.remove('hidden');
                document.getElementById('upload-label-wrapper').classList.add('hidden');
            } else {
                removeImage();
            }
            
            document.getElementById('newsModal').classList.remove('hidden');
        }

        function closeNewsModal() {
            document.getElementById('newsModal').classList.add('hidden');
            document.getElementById('newsForm').reset();
            removeImage();
        }

        function previewImage(input) {
            if (input.files && input.files[0]) {
                const reader = new FileReader();
                reader.onload = function(e) {
                    imgBase64 = e.target.result;
                    document.getElementById('img-preview').src = e.target.result;
                    document.getElementById('img-preview-container').classList.remove('hidden');
                    document.getElementById('upload-label-wrapper').classList.add('hidden');
                }
                reader.readAsDataURL(input.files[0]);
            }
        }

        function removeImage() {
            document.getElementById('news-image').value = '';
            imgBase64 = '';
            document.getElementById('img-preview-container').classList.add('hidden');
            document.getElementById('upload-label-wrapper').classList.remove('hidden');
        }

        async function submitNews(e) {
            e.preventDefault();
            const btn = document.getElementById('submitBtn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin"></i> กำลังบันทึก...';
            btn.disabled = true;

            const fd = new FormData();
            fd.append('action', editingNewsId ? 'updateNews' : 'createNews');
            if (editingNewsId) fd.append('id', editingNewsId);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('title', document.getElementById('news-title').value);
            fd.append('category', document.getElementById('news-category').value);
            fd.append('content', document.getElementById('news-content').value);
            fd.append('is_featured', document.getElementById('news-featured').checked ? '1' : '0');
            if(imgBase64) fd.append('image', imgBase64);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token) {
                    const _csrfEl = document.querySelector('meta[name="csrf-token"]');
                    if (_csrfEl) _csrfEl.content = result.csrf_token;
                }

                if (result.success) {
                    closeNewsModal();
                    Swal.fire({ icon: 'success', title: editingNewsId ? 'แก้ไขข่าวสารสำเร็จ' : 'สร้างข่าวสารสำเร็จ', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
                    loadNews();
                } else {
                    Swal.fire('เกิดข้อผิดพลาด', result.message || 'ไม่สามารถบันทึกข่าวสารได้', 'error');
                }
            } catch(err) {
                Swal.fire('เกิดข้อผิดพลาด', 'การเชื่อมต่อเซิร์ฟเวอร์ล้มเหลว', 'error');
            }
            btn.innerHTML = originalText;
            btn.disabled = false;
        }

        async function fetchOgData() {
            const urlInput = document.getElementById('auto-fetch-url');
            const url = urlInput.value.trim();
            if (!url) {
                Swal.fire('แจ้งเตือน', 'กรุณาวางลิงก์ข่าวที่ต้องการดึงข้อมูลก่อนครับ', 'info');
                return;
            }

            const btn = document.getElementById('fetchBtn');
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="ph-bold ph-spinner-gap animate-spin"></i> กำลังดึง...';
            btn.disabled = true;

            try {
                const fd = new FormData();
                fd.append('action', 'fetchOgData');
                fd.append('url', url);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const res = await fetch(API_URL, { method: 'POST', body: fd, credentials: 'same-origin' });
                const result = await res.json();
                if (result.csrf_token) {
                    const _csrfEl = document.querySelector('meta[name="csrf-token"]');
                    if (_csrfEl) _csrfEl.content = result.csrf_token;
                }

                if (result.success && result.data) {
                    if (result.data.title) {
                        document.getElementById('news-title').value = result.data.title;
                    }
                    if (result.data.description) {
                        document.getElementById('news-content').value = result.data.description + '\n\n📍 อ่านรายละเอียดฉบับเต็มได้ที่:\n' + url;
                    } else {
                        document.getElementById('news-content').value = '📍 อ่านรายละเอียดฉบับเต็มได้ที่:\n' + url;
                    }
                    if (result.data.image) {
                        imgBase64 = result.data.image;
                        document.getElementById('img-preview').src = imgBase64;
                        document.getElementById('img-preview-container').classList.remove('hidden');
                        document.getElementById('upload-label-wrapper').classList.add('hidden');
                    }
                    
                    const form = document.getElementById('newsForm');
                    form.classList.add('ring-4', 'ring-green-400', 'ring-opacity-50', 'transition-all', 'duration-500');
                    setTimeout(() => form.classList.remove('ring-4', 'ring-green-400', 'ring-opacity-50'), 1000);
                } else {
                    Swal.fire('แจ้งเตือน', 'ดึงข้อมูลไม่สำเร็จ: ' + (result.message || 'ไม่พบข้อมูล Open Graph'), 'warning');
                }
            } catch (err) {
                Swal.fire('ผิดพลาด', 'เกิดข้อผิดพลาดในการเชื่อมต่อดึงข้อมูล', 'error');
                console.error(err);
            }

            btn.innerHTML = originalHtml;
            btn.disabled = false;
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', loadNews);
        } else {
            loadNews();
        }
    </script>
</body>
</html>

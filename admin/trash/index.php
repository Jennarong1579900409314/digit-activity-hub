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
    <title>ถังขยะกิจกรรม | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800;900&display=swap');
        body { background-color: #f8fafc; font-family: 'Prompt', sans-serif; overflow: hidden; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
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
                    <p class="text-[10px] text-slate-400 font-medium">ถังขยะกิจกรรม</p>
                </div>
            </div>
            <a href="../logout.php" class="p-2 bg-red-500/90 hover:bg-red-600 text-white rounded-xl transition-colors flex items-center justify-center" title="ออกจากระบบ"><i class="ph-bold ph-sign-out text-base"></i></a>
        </header>

        <!-- Main Body -->
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-3.5 sm:p-6 lg:p-8 2xl:p-10">
            <div class="max-w-7xl 2xl:max-w-[1600px] 3xl:max-w-[1800px] mx-auto space-y-5 sm:space-y-6 lg:space-y-8">
                
                <!-- Header -->
                <div class="flex flex-col sm:flex-row sm:justify-between sm:items-end gap-4">
                    <div>
                        <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red-50 border border-red-100 text-red-600 text-xs sm:text-sm font-bold mb-2">
                            <i class="ph-fill ph-trash"></i> ถังขยะ
                        </div>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-black text-slate-900 tracking-tight">ถังขยะกิจกรรม</h1>
                        <p class="text-slate-500 font-medium text-xs sm:text-sm lg:text-base mt-1">กู้คืนกิจกรรมที่ถูกลบไปแล้ว หรือลบทิ้งแบบถาวร</p>
                    </div>
                    
                    <div class="flex items-center gap-2 sm:gap-3">
                        <button type="button" onclick="emptyTrash()" class="w-full sm:w-auto px-5 py-3 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white font-bold rounded-xl sm:rounded-2xl transition-all flex items-center justify-center gap-2 border border-red-200 hover:border-red-600 text-xs sm:text-sm shadow-2xs active:scale-98">
                            <i class="ph-bold ph-trash text-base"></i> <span>ล้างถังขยะทั้งหมด</span>
                        </button>
                    </div>
                </div>

                <!-- 1. Mobile & Tablet Card View (md:hidden) -->
                <div id="trash-mobile-cards" class="md:hidden space-y-3">
                    <div class="p-8 text-center text-slate-400 bg-white rounded-2xl border border-slate-200">
                        <i class="ph-duotone ph-spinner-gap animate-spin text-3xl text-blue-500 mb-2"></i>
                        <p class="text-xs text-slate-500">กำลังโหลดรายการถังขยะ...</p>
                    </div>
                </div>

                <!-- 2. Desktop Table View (hidden md:block) -->
                <div class="hidden md:block bg-white rounded-3xl shadow-sm border border-slate-200 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse min-w-[750px]">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200 text-slate-500 text-xs uppercase tracking-wider font-bold">
                                    <th class="p-4 lg:p-5 w-2/5">ชื่อกิจกรรม</th>
                                    <th class="p-4 lg:p-5">วันที่จัดกิจกรรม</th>
                                    <th class="p-4 lg:p-5">สถานที่</th>
                                    <th class="p-4 lg:p-5 text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="trash-list" class="text-sm bg-white divide-y divide-slate-100">
                                <tr><td colspan="4" class="p-10 text-center text-slate-400"><i class="ph-duotone ph-spinner-gap animate-spin text-2xl text-blue-500 mb-2"></i><br>กำลังโหลด...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', loadTrash);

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

        async function loadTrash() {
            const tbody = document.getElementById('trash-list');
            const mobileCards = document.getElementById('trash-mobile-cards');
            try {
                const response = await fetch('../../api/index.php?action=getDeletedActivities');
                const result = await response.json();
                
                if (result.success && result.data && result.data.length > 0) {
                    let tableHtml = '';
                    let cardHtml = '';

                    result.data.forEach(act => {
                        const safeTitle = escapeHTML(act.title || '-');
                        const safeDate = escapeHTML(act.date || '-');
                        const safeLoc = escapeHTML(act.location || '-');

                        // Desktop Row
                        tableHtml += `
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="p-4 lg:p-5">
                                    <div class="font-bold text-slate-900 text-sm lg:text-base leading-snug line-clamp-2">${safeTitle}</div>
                                </td>
                                <td class="p-4 lg:p-5 text-slate-600 text-xs sm:text-sm font-medium whitespace-nowrap">
                                    <div class="flex items-center gap-1.5"><i class="ph-bold ph-calendar-blank text-slate-400"></i> ${safeDate}</div>
                                </td>
                                <td class="p-4 lg:p-5 text-slate-600 text-xs sm:text-sm">
                                    <div class="flex items-center gap-1.5"><i class="ph ph-map-pin text-slate-400"></i> ${safeLoc}</div>
                                </td>
                                <td class="p-4 lg:p-5 text-center">
                                    <div class="flex justify-center items-center gap-2">
                                        <button type="button" onclick="restoreActivity(${act.id})" class="px-3 py-1.5 bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 shadow-2xs active:scale-95" title="กู้คืนกิจกรรมนี้">
                                            <i class="ph-bold ph-arrow-counter-clockwise text-sm"></i> กู้คืน
                                        </button>
                                        <button type="button" onclick="permanentDelete(${act.id})" class="px-3 py-1.5 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 shadow-2xs active:scale-95" title="ลบถาวร">
                                            <i class="ph-bold ph-trash text-sm"></i> ลบถาวร
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        `;

                        // Mobile Card
                        cardHtml += `
                            <div class="bg-white rounded-2xl border border-slate-200 p-4 shadow-xs space-y-3">
                                <h3 class="text-sm font-bold text-slate-900 leading-snug">${safeTitle}</h3>
                                <div class="space-y-1.5 text-xs text-slate-500">
                                    <div class="flex items-center gap-1.5">
                                        <i class="ph-bold ph-calendar-blank text-slate-400"></i>
                                        <span>${safeDate}</span>
                                    </div>
                                    <div class="flex items-center gap-1.5">
                                        <i class="ph ph-map-pin text-slate-400"></i>
                                        <span>${safeLoc}</span>
                                    </div>
                                </div>
                                <div class="flex items-center justify-end gap-2 pt-2.5 border-t border-slate-100">
                                    <button type="button" onclick="restoreActivity(${act.id})" class="px-3.5 py-2 bg-emerald-50 text-emerald-700 hover:bg-emerald-600 hover:text-white rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 active:scale-95">
                                        <i class="ph-bold ph-arrow-counter-clockwise"></i> กู้คืน
                                    </button>
                                    <button type="button" onclick="permanentDelete(${act.id})" class="px-3.5 py-2 bg-red-50 text-red-600 hover:bg-red-600 hover:text-white rounded-xl font-bold text-xs transition-all flex items-center gap-1.5 active:scale-95">
                                        <i class="ph-bold ph-trash"></i> ลบถาวร
                                    </button>
                                </div>
                            </div>
                        `;
                    });

                    tbody.innerHTML = tableHtml;
                    mobileCards.innerHTML = cardHtml;
                } else {
                    const emptyMsg = `
                        <div class="p-8 sm:p-14 text-center bg-white rounded-2xl sm:rounded-3xl border border-slate-200">
                            <div class="inline-flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-slate-100/80 mb-3 text-slate-400 text-2xl sm:text-3xl">
                                <i class="ph-duotone ph-trash"></i>
                            </div>
                            <h3 class="text-base sm:text-lg font-bold text-slate-800 mb-1">ถังขยะว่างเปล่า</h3>
                            <p class="text-xs sm:text-sm text-slate-400">ไม่มีกิจกรรมที่ถูกลบในขณะนี้</p>
                        </div>
                    `;
                    tbody.innerHTML = `<tr><td colspan="4" class="p-8 sm:p-14 text-center">${emptyMsg}</td></tr>`;
                    mobileCards.innerHTML = emptyMsg;
                }
            } catch(e) {
                console.error(e);
                const errMsg = '<div class="p-6 text-center text-red-500 text-xs">เกิดข้อผิดพลาดในการโหลดข้อมูล</div>';
                tbody.innerHTML = `<tr><td colspan="4" class="p-6 text-center">${errMsg}</td></tr>`;
                mobileCards.innerHTML = errMsg;
            }
        }

        async function restoreActivity(id) {
            const fd = new FormData();
            fd.append('action', 'restoreActivity');
            fd.append('id', id);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch('../../api/index.php', { method: 'POST', body: fd });
                const result = await res.json();
                if (result.success) {
                    Swal.fire({ icon: 'success', title: 'กู้คืนกิจกรรมสำเร็จ', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
                    loadTrash();
                } else {
                    Swal.fire('ผิดพลาด', result.message || 'ไม่สามารถกู้คืนกิจกรรมได้', 'error');
                }
            } catch(e) {
                Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
            }
        }

        async function permanentDelete(id) {
            const confirm = await Swal.fire({
                title: 'ยืนยันการลบถาวร?',
                text: 'กิจกรรมและข้อมูลที่เกี่ยวข้องทั้งหมดจะถูกลบอย่างถาวรและไม่สามารถกู้คืนได้!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                cancelButtonText: 'ยกเลิก',
                confirmButtonText: 'ใช่, ลบถาวร'
            });

            if (confirm.isConfirmed) {
                const fd = new FormData();
                fd.append('action', 'permanentDeleteActivity');
                fd.append('id', id);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                try {
                    const res = await fetch('../../api/index.php', { method: 'POST', body: fd });
                    const result = await res.json();
                    if (result.success) {
                        Swal.fire({ icon: 'success', title: 'ลบถาวรเรียบร้อย', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
                        loadTrash();
                    } else {
                        Swal.fire('ผิดพลาด', result.message || 'ไม่สามารถลบกิจกรรมได้', 'error');
                    }
                } catch(e) {
                    Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }

        async function emptyTrash() {
            const confirm = await Swal.fire({
                title: 'ล้างถังขยะทั้งหมด?',
                text: 'กิจกรรมในถังขยะทั้งหมดจะถูกลบทิ้งอย่างถาวร และไม่สามารถกู้คืนได้!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                cancelButtonText: 'ยกเลิก',
                confirmButtonText: 'ใช่, ล้างถังขยะ'
            });

            if (confirm.isConfirmed) {
                const fd = new FormData();
                fd.append('action', 'emptyTrash');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                try {
                    const res = await fetch('../../api/index.php', { method: 'POST', body: fd });
                    const result = await res.json();
                    if (result.success) {
                        Swal.fire({ icon: 'success', title: 'ล้างถังขยะเรียบร้อยแล้ว', toast: true, position: 'top-end', showConfirmButton: false, timer: 2500 });
                        loadTrash();
                    } else {
                        Swal.fire('ผิดพลาด', result.message || 'ไม่สามารถล้างถังขยะได้', 'error');
                    }
                } catch(e) {
                    Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }
    </script>
</body>
</html>

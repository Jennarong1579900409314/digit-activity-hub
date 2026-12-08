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
    <title>ประวัติผู้โชคดี | Admin</title>
    <!-- Use the same styles -->
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= filemtime('../../assets/css/style.css') ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    <?php include '../../includes/sidebar.php'; ?>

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
            <div class="max-w-6xl mx-auto">
                <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div>
                        <h1 class="text-3xl font-light text-orange-500 flex items-center gap-3">
                            <i class="ph-fill ph-trophy"></i>
                            ประวัติผู้โชคดี
                        </h1>
                        <p class="text-slate-500 font-light text-sm mt-2">รายชื่อนักศึกษาที่ได้รับรางวัลจากการสุ่มรางวัลรวมและกิจกรรม</p>
                    </div>
                    <div class="flex gap-3 flex-wrap items-center">
                        <div class="relative">
                            <i class="ph-bold ph-magnifying-glass absolute left-3 top-2.5 text-slate-400"></i>
                            <input type="text" id="searchInput" onkeyup="renderTable()" class="pl-9 pr-4 py-2 border border-slate-200 rounded-xl text-sm focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 outline-none w-64 transition-all" placeholder="ค้นหา รหัส, ชื่อ, สาขา, กิจกรรม...">
                        </div>
                        <button type="button" onclick="clearAllWinners()" class="px-5 py-2.5 bg-red-50 text-red-600 hover:bg-red-500 hover:text-white rounded-xl font-light text-sm transition-colors flex items-center gap-2 shadow-sm">
                            <i class="ph-bold ph-trash"></i> ล้างประวัติทั้งหมด
                        </button>
                    </div>
                </div>

                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 text-sm">
                                    <th class="py-4 px-6 font-light w-16">ลำดับ</th>
                                    <th class="py-4 px-6 font-light w-32">รหัสนักศึกษา</th>
                                    <th class="py-4 px-6 font-light">ชื่อ - นามสกุล</th>
                                    <th class="py-4 px-6 font-light w-48">สาขาวิชา</th>
                                    <th class="py-4 px-6 font-light w-48">ได้รับจาก</th>
                                    <th class="py-4 px-6 font-light w-40 text-center">เวลาที่ได้รับรางวัล</th>
                                    <th class="py-4 px-6 font-light w-24 text-center">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="winners-tbody">
                                <tr>
                                    <td colspan="7" class="py-10 text-center text-slate-400">กำลังโหลดข้อมูล...</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        const API_URL = '../../api/index.php';
        let allWinners = [];

        async function fetchWinners() {
            try {
                const fd = new FormData();
                fd.append('action', 'getLuckyDrawWinners');
                
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                
                const tbody = document.getElementById('winners-tbody');
                
                if (result.success) {
                    allWinners = result.data;
                    renderTable();
                } else {
                    tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-red-400">เกิดข้อผิดพลาดในการโหลดข้อมูล</td></tr>';
                }
            } catch (e) {
                console.error(e);
            }
        }

        function renderTable() {
            const tbody = document.getElementById('winners-tbody');
            if (allWinners.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-slate-400 font-light">ยังไม่มีผู้ได้รับรางวัล</td></tr>';
                return;
            }

            const searchInput = document.getElementById('searchInput');
            const searchTerm = searchInput ? searchInput.value.toLowerCase() : '';

            const filteredData = allWinners.filter(w => {
                return (w.student_id && String(w.student_id).toLowerCase().includes(searchTerm)) || 
                       (w.first_name && w.first_name.toLowerCase().includes(searchTerm)) || 
                       (w.last_name && w.last_name.toLowerCase().includes(searchTerm)) || 
                       (w.major && w.major.toLowerCase().includes(searchTerm)) ||
                       (w.note && w.note.toLowerCase().includes(searchTerm));
            });

            if (filteredData.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="py-10 text-center text-slate-400 font-light">ไม่พบข้อมูลที่ค้นหา</td></tr>';
                return;
            }

            tbody.innerHTML = '';
            filteredData.forEach((w, idx) => {
                const tr = document.createElement('tr');
                tr.className = 'border-b border-slate-50 hover:bg-slate-50 transition-colors';
                
                const dateObj = new Date(w.won_at);
                const formattedDate = dateObj.toLocaleString('th-TH');

                let noteBadgeClass = w.note === 'สุ่มรางวัลรวม' ? 'bg-purple-100 text-purple-600' : 'bg-orange-100 text-orange-600';

                tr.innerHTML = `
                    <td class="py-4 px-6 text-sm text-slate-500 font-light">${idx + 1}</td>
                    <td class="py-4 px-6 font-light text-slate-800">${w.student_id}</td>
                    <td class="py-4 px-6 text-slate-600 font-light">${w.first_name || '-'} ${w.last_name || ''}</td>
                    <td class="py-4 px-6"><span class="px-3 py-1 bg-slate-100 text-slate-600 rounded-lg text-xs font-light">${w.major || '-'}</span></td>
                    <td class="py-4 px-6"><span class="px-3 py-1 ${noteBadgeClass} rounded-lg text-xs font-light leading-normal block whitespace-normal">${w.note || '-'}</span></td>
                    <td class="py-4 px-6 text-center text-sm text-slate-500">${formattedDate}</td>
                    <td class="py-4 px-6 text-center">
                        <button type="button" onclick="deleteWinner(${w.id})" class="w-8 h-8 flex items-center justify-center rounded-lg text-red-400 hover:text-white hover:bg-red-500 transition-colors" title="ลบรายชื่อนี้">
                            <i class="ph-bold ph-trash"></i>
                        </button>
                    </td>
                `;
                tbody.appendChild(tr);
            });
        }


        async function deleteWinner(id) {
            const res = await Swal.fire({
                title: 'ยืนยันการลบ?',
                text: "หากลบรายชื่อนี้ นักศึกษาจะมีสิทธิ์เข้าร่วมสุ่มรางวัลในครั้งถัดไป",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ลบรายชื่อ',
                cancelButtonText: 'ยกเลิก'
            });

            if (res.isConfirmed) {
                const fd = new FormData();
                fd.append('action', 'deleteLuckyDrawWinner');
                fd.append('id', id);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const response = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await response.json();
                
                if (result.success) {
                    Swal.fire({
                        title: 'ลบสำเร็จ!',
                        icon: 'success',
                        timer: 1500,
                        showConfirmButton: false
                    });
                    fetchWinners();
                } else {
                    Swal.fire('ข้อผิดพลาด', result.message || 'ไม่สามารถลบข้อมูลได้', 'error');
                }
            }
        }

        async function clearAllWinners() {
            const res = await Swal.fire({
                title: 'ล้างประวัติทั้งหมด?',
                text: "ทุกคนที่เคยได้รับรางวัลจะกลับมามีสิทธิ์ในการสุ่มรางวัลใหม่อีกครั้ง การกระทำนี้ไม่สามารถยกเลิกได้!",
                icon: 'error',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ล้างประวัติ',
                cancelButtonText: 'ยกเลิก'
            });

            if (res.isConfirmed) {
                const fd = new FormData();
                fd.append('action', 'clearLuckyDrawWinners');
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const response = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await response.json();
                
                if (result.success) {
                    Swal.fire({
                        title: 'ล้างประวัติสำเร็จ!',
                        text: 'นักศึกษาทุกคนมีสิทธิ์ในการสุ่มรางวัลใหม่แล้ว',
                        icon: 'success',
                        timer: 2000,
                        showConfirmButton: false
                    });
                    fetchWinners();
                } else {
                    Swal.fire('ข้อผิดพลาด', result.message || 'ไม่สามารถล้างข้อมูลได้', 'error');
                }
            }
        }

        document.addEventListener('DOMContentLoaded', fetchWinners);
    </script>
</body>
</html>

<?php
require_once __DIR__ . '/../../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: ../login.php");
    exit;
}

require_once '../../config/database.php';

// Pagination setup
// Fetch Activities (No limit for client-side pagination)
$stmt_act = $pdo->prepare("
    SELECT a.*, COUNT(c.id) as checkin_count 
    FROM activities a 
    LEFT JOIN checkins c ON a.id = c.activity_id 
    WHERE a.is_deleted = 0
    GROUP BY a.id 
    ORDER BY a.id DESC
");
$stmt_act->execute();
$activities = $stmt_act->fetchAll(PDO::FETCH_ASSOC);

?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการประกาศนียบัตร | Admin</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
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
            <div class="max-w-6xl mx-auto">
                <div class="mb-8 flex flex-col md:flex-row md:items-end justify-between gap-4">
                    <div>
                        <h1 class="text-3xl font-light">จัดการประกาศนียบัตร</h1>
                        <p class="text-slate-500 font-light text-sm mt-1">กำหนดสิทธิ์และออกแบบใบประกาศสำหรับผู้เข้าร่วมกิจกรรม</p>
                    </div>
                    <div class="relative w-full md:w-80">
                        <i class="ph-bold ph-magnifying-glass absolute left-4 top-1/2 -translate-y-1/2 text-slate-400"></i>
                        <input type="text" id="searchInput" onkeyup="filterActivities()" placeholder="ค้นหากิจกรรม..." class="w-full pl-11 pr-4 py-3 bg-white border border-slate-200 rounded-xl focus:outline-none focus:border-blue-500 focus:ring-4 focus:ring-blue-500/10 transition-all font-light text-sm shadow-sm placeholder:text-slate-400">
                    </div>
                </div>

                <!-- Activities List -->
                <div class="bg-white rounded-2xl shadow-sm border border-slate-100 overflow-hidden">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50 border-b border-slate-100 text-slate-500 text-sm">
                                    <th class="py-4 px-6 font-light">ชื่อกิจกรรม</th>
                                    <th class="py-4 px-6 font-light w-40">วันที่จัดกิจกรรม</th>
                                    <th class="py-4 px-6 font-light text-center w-32">ผู้ออกแบบ (คน)</th>
                                    <th class="py-4 px-6 font-light text-center w-32">เปิด/ปิดสิทธิ์</th>
                                    <th class="py-4 px-6 font-light text-center w-32">การจัดการ</th>
                                </tr>
                            </thead>
                            <tbody id="cert-tbody">
                                <?php foreach($activities as $act): ?>
                                <tr class="cert-row border-b border-slate-50 hover:bg-slate-50 transition-colors">
                                    <td class="py-4 px-6">
                                        <div class="flex items-center gap-3 group/title">
                                            <p class="font-light text-slate-800 transition-colors group-hover/title:text-blue-600"><?= htmlspecialchars($act['title']) ?></p>
                                            <button type="button" onclick="deleteActivity(<?= $act['id'] ?>)" class="opacity-0 group-hover/title:opacity-100 text-slate-400 hover:text-white hover:bg-red-500 w-8 h-8 rounded-lg flex items-center justify-center transition-all shadow-sm hover:shadow" title="ลบกิจกรรมนี้ (ย้ายไปถังขยะ)">
                                                <i class="ph-bold ph-trash text-base"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-sm text-slate-500">
                                        <?= htmlspecialchars($act['date']) ?>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <div class="flex items-center justify-center gap-2">
                                            <span class="inline-flex items-center justify-center w-8 h-8 rounded-full bg-blue-50 text-blue-600 font-light">
                                                <?= $act['checkin_count'] ?>
                                            </span>
                                            <?php if($act['checkin_count'] > 0): ?>
                                            <button type="button" onclick="deleteAllDesigners(<?= $act['id'] ?>)" class="text-red-500 hover:text-white bg-red-50 hover:bg-red-500 w-8 h-8 rounded-lg flex items-center justify-center transition-all shadow-sm hover:shadow" title="ลบข้อมูลผู้ออกแบบทั้งหมด">
                                                <i class="ph-bold ph-trash text-base"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <!-- Toggle Switch -->
                                        <label class="relative inline-flex items-center cursor-pointer">
                                            <input type="checkbox" class="sr-only peer" 
                                                onchange="toggleCertStatus(<?= $act['id'] ?>, this.checked)"
                                                <?= (isset($act['cert_status']) && $act['cert_status'] === 'open') ? 'checked' : '' ?>>
                                            <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-600"></div>
                                        </label>
                                    </td>
                                    <td class="py-4 px-6 text-center">
                                        <a href="manage.php?id=<?= $act['id'] ?>" class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-slate-900 text-white hover:bg-slate-800 transition-colors shadow-sm" title="แก้ไขแม่แบบ">
                                            <i class="ph-bold ph-gear text-lg"></i>
                                        </a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <tr id="no-data" class="hidden">
                                    <td colspan="5" class="py-10 text-center text-slate-400">ไม่พบกิจกรรมที่ค้นหา</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <!-- Pagination Controls -->
                    <div id="paginationControls" class="flex justify-between items-center px-6 py-4 border-t border-slate-100 hidden">
                        <button type="button" id="btn-prev" onclick="prevPage()" class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-light text-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                            <i class="ph-bold ph-caret-left"></i> ก่อนหน้า
                        </button>
                        <span id="pageInfo" class="text-sm font-light text-slate-500">หน้า 1 / 1</span>
                        <button type="button" id="btn-next" onclick="nextPage()" class="px-4 py-2 bg-slate-100 text-slate-600 rounded-lg hover:bg-slate-200 font-light text-sm transition-colors disabled:opacity-50 disabled:cursor-not-allowed flex items-center gap-2">
                            ถัดไป <i class="ph-bold ph-caret-right"></i>
                        </button>
                    </div>

                </div>

            </div>
        </main>
    </div>

    <script>
        async function deleteActivity(id) {
            const result = await Swal.fire({
                title: 'คุณแน่ใจหรือไม่?',
                text: "กิจกรรมนี้จะถูกย้ายไปที่ถังขยะ สามารถกู้คืนได้ในภายหลัง",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก',
                customClass: {
                    confirmButton: 'bg-red-500 hover:bg-red-600 text-white font-light py-2 px-6 rounded-xl',
                    cancelButton: 'bg-slate-200 hover:bg-slate-300 text-slate-700 font-light py-2 px-6 rounded-xl ml-2'
                },
                buttonsStyling: false
            });

            if (result.isConfirmed) {
                try {
                    const fd = new FormData();
                    fd.append('action', 'deleteActivity');
                    fd.append('id', id);
                    
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                    const response = await fetch('../../api/index.php', {
                        method: 'POST',
                        body: fd
                    });

                    const data = await response.json();
                    if (data.success) {
                        Swal.fire({
                            icon: 'success',
                            title: 'ลบสำเร็จ!',
                            text: 'กิจกรรมถูกย้ายไปที่ถังขยะเรียบร้อยแล้ว',
                            showConfirmButton: false,
                            timer: 1500
                        }).then(() => {
                            window.location.reload();
                        });
                    } else {
                        Swal.fire('ข้อผิดพลาด', data.message || 'ไม่สามารถลบกิจกรรมได้', 'error');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    Swal.fire('ข้อผิดพลาด', 'เกิดปัญหาในการเชื่อมต่อกับเซิร์ฟเวอร์', 'error');
                }
            }
        }

        async function deleteAllDesigners(activityId) {
            const result = await Swal.fire({
                title: 'ยืนยันการลบข้อมูล?',
                text: "คุณต้องการลบข้อมูลผู้ออกแบบ (การเช็คชื่อ) ทั้งหมดของกิจกรรมนี้ใช่หรือไม่? การกระทำนี้ไม่สามารถกู้คืนได้",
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
                    formData.append('activity_id', activityId);
                    
                    const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                    if (csrfMeta) formData.append('csrf_token', csrfMeta.content);

                    const res = await fetch('delete_all_designers.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    
                    if (data.success) {
                        await Swal.fire('สำเร็จ!', data.message, 'success');
                        window.location.reload();
                    } else {
                        Swal.fire('ผิดพลาด!', data.message, 'error');
                    }
                } catch (err) {
                    Swal.fire('ผิดพลาด!', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }

        async function toggleCertStatus(activityId, isChecked) {
            const status = isChecked ? 'open' : 'closed';
            try {
                const fd = new FormData();
                fd.append('action', 'toggle_cert_status');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                fd.append('activity_id', activityId);
                fd.append('status', status);

                const res = await fetch('../api/certificates.php', {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                
                if(!data.success) {
                    throw new Error(data.message || 'ข้อมูล');
                }
                
                // Show tiny toast success
                const Toast = Swal.mixin({
                    toast: true,
                    position: 'top-end',
                    showConfirmButton: false,
                    timer: 1500,
                    timerProgressBar: true
                });
                Toast.fire({
                    icon: 'success',
                    title: isChecked ? 'เปิดสิทธิ์ใบประกาศแล้ว' : 'ปิดสิทธิ์ใบประกาศแล้ว'
                });
                
            } catch (err) {
                Swal.fire({
                    icon: 'error',
                    title: 'ข้อผิดพลาด',
                    text: err.message,
                    customClass: { popup: 'rounded-2xl' }
                });
                // Revert toggle visually
                setTimeout(() => {
                    location.reload();
                }, 1000);
            }
        }
    </script>
    <script>
        // Client-side pagination & filtering
        let allRows = Array.from(document.querySelectorAll('.cert-row'));
        let filteredRows = [...allRows];
        let currentPage = 1;
        const itemsPerPage = 10;
        let totalPages = Math.ceil(filteredRows.length / itemsPerPage) || 1;

        function filterActivities() {
            const term = document.getElementById('searchInput').value.toLowerCase().trim();
            if(!term) {
                filteredRows = [...allRows];
            } else {
                filteredRows = allRows.filter(row => {
                    return row.innerText.toLowerCase().includes(term);
                });
            }
            currentPage = 1;
            totalPages = Math.ceil(filteredRows.length / itemsPerPage) || 1;
            renderTable();
        }

        function renderTable() {
            allRows.forEach(row => row.style.display = 'none');
            
            filteredRows.forEach((row, index) => {
                if (index >= (currentPage - 1) * itemsPerPage && index < currentPage * itemsPerPage) {
                    row.style.display = '';
                }
            });
            
            document.getElementById('pageInfo').innerText = `หน้า ${currentPage} / ${totalPages}`;
            document.getElementById('btn-prev').disabled = currentPage === 1;
            document.getElementById('btn-next').disabled = currentPage === totalPages;
            
            if(allRows.length > 0) {
                document.getElementById('paginationControls').classList.remove('hidden');
            }
            
            const tbody = document.getElementById('cert-tbody');
            let noResultRow = document.getElementById('no-result-row');
            
            if (filteredRows.length === 0) {
                if (!noResultRow) {
                    noResultRow = document.createElement('tr');
                    noResultRow.id = 'no-result-row';
                    noResultRow.innerHTML = '<td colspan="5" class="p-10 text-center text-slate-400 font-light">ไม่พบกิจกรรมที่ค้นหา</td>';
                    tbody.appendChild(noResultRow);
                }
            } else {
                if (noResultRow) {
                    noResultRow.remove();
                }
            }
        }

        function prevPage() { if (currentPage > 1) { currentPage--; renderTable(); } }
        function nextPage() { if (currentPage < totalPages) { currentPage++; renderTable(); } }

        document.addEventListener('DOMContentLoaded', () => {
            renderTable();
        });
    </script>
</body>
</html>















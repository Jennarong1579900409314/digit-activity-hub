<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ผลประเมินกิจกรรม | DIGIT.CRRU</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800;900&family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #f8fafc; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">
    
    <!-- Sidebar -->
    <?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col overflow-hidden relative">
        <header class="md:hidden bg-white/80 backdrop-blur-md border-b border-slate-100 text-slate-800 p-4 flex justify-between items-center z-20 shadow-sm relative">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light bg-clip-text text-transparent bg-gradient-to-r from-blue-600 to-indigo-600">DIGIT.ADMIN</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>
        <main class="flex-1 overflow-x-hidden overflow-y-auto bg-[#f8f9fc] p-6 lg:p-10">
            <div class="max-w-6xl mx-auto">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-8 gap-4">
                    <div>
                        <h1 class="text-3xl font-light text-slate-800 tracking-tight">สรุปผลประเมินกิจกรรม</h1>
                        <p class="text-slate-500 mt-1">เลือกกิจกรรมที่ต้องการดูผลการประเมิน หรือ นำเข้าข้อมูลประเมิน</p>
                    </div>
                        <div class="flex items-center gap-2 w-full justify-end flex-wrap">
                            <a href="export_raw.php" class="px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white font-light rounded-xl transition-colors flex items-center gap-2 shadow-sm text-sm">
                                <i class="ph-bold ph-download-simple text-lg"></i> โหลดข้อมูลดิบ (Excel)
                            </a>
                            <a href="../reports/" class="px-5 py-2.5 bg-emerald-600 hover:bg-emerald-700 text-white font-light rounded-xl transition-colors flex items-center gap-2 shadow-sm text-sm">
                                <i class="ph-bold ph-file-text text-lg"></i> เล่มรายงานผลโครงการ
                            </a>
                            <button type="button" onclick="toggleImportForm()" class="px-5 py-2.5 bg-green-600 hover:bg-green-700 text-white font-light rounded-xl transition-colors flex items-center gap-2 shadow-sm text-sm">
                                <i class="ph-bold ph-upload-simple text-lg"></i> นำเข้าข้อมูลประเมิน
                            </button>
                        </div>
                        <div class="relative w-full sm:w-80">
                            <i class="ph ph-magnifying-glass absolute left-3 top-1/2 -translate-y-1/2 text-slate-400 text-lg"></i>
                            <input type="text" id="searchInput" oninput="filterActivities()" placeholder="ค้นหาชื่อกิจกรรม หรือ สถานที่..." class="w-full pl-10 pr-4 py-2 bg-white border border-slate-200 rounded-xl text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500/20 focus:border-indigo-500 transition-all placeholder:text-slate-400">
                        </div>
                    </div>

                <!-- Import Form (Hidden by default) -->
                <div id="importContainer" class="hidden bg-white rounded-3xl border border-slate-200 shadow-sm mb-8 overflow-hidden transition-all duration-300">
                    <div class="p-6 border-b border-slate-100 flex items-center justify-between bg-green-50/50">
                        <div class="flex items-center gap-2">
                            <i class="ph-fill ph-file-xls text-green-600 text-2xl"></i>
                            <h2 class="text-xl font-light text-slate-800">นำเข้าข้อมูลการประเมิน (Excel)</h2>
                        </div>
                        <button type="button" onclick="toggleImportForm()" class="text-slate-400 hover:text-slate-600"><i class="ph-bold ph-x text-xl"></i></button>
                    </div>
                    <div class="p-6">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between mb-4 gap-4">
                            <p class="text-sm text-slate-500">รูปแบบไฟล์ข้อมูลแบบประเมิน (ปรับจำนวนข้ออัตโนมัติตามกิจกรรม):<br>
                            <code class="bg-slate-100 text-pink-600 px-2 py-1 rounded mt-1 inline-block text-[11px]">Timestamp, Student ID, Event ID, Event Name, [คะแนนคำถามแต่ละข้อ...], ข้อเสนอแนะ</code></p>
                            
                            <a href="download_template.php" id="btn-download-template" class="px-4 py-2 bg-blue-50 text-blue-600 hover:bg-blue-100 font-light rounded-xl text-sm transition-colors flex items-center gap-2 whitespace-nowrap shadow-sm border border-blue-100">
                                <i class="ph-bold ph-download-simple"></i> โหลดข้อมูลแม่แบบ
                            </a>
                        </div>
                        
                        <div class="flex items-center gap-4 flex-wrap">
                            <div class="flex items-center bg-slate-50 border border-slate-200 rounded-xl p-1 gap-2">
                                <input type="file" id="excelFile" accept=".xlsx,.xls,.xlsm" class="w-48 text-xs text-slate-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-light file:bg-green-100 file:text-green-700 hover:file:bg-green-200 transition-colors bg-white border border-slate-200 rounded-lg h-9">
                                <button type="button" onclick="processExcel()" id="btn-process-excel" class="px-4 h-9 bg-green-600 text-white font-light text-sm rounded-lg shadow-sm hover:bg-green-700 transition-colors flex items-center gap-2 whitespace-nowrap">
                                    ประมวลผลไฟล์
                                </button>
                            </div>
                        </div>
                        <div id="importStatus" class="mt-4 text-sm font-light hidden"></div>
                    </div>
                </div>
                <!-- End Import Container -->


                <div class="bg-white rounded-[24px] shadow-sm border border-slate-100 overflow-hidden mb-8">
                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse">
                            <thead>
                                <tr class="bg-slate-50/50 border-b border-slate-100">
                                    <th class="p-5 font-light text-slate-500 text-sm">ชื่อกิจกรรม</th>
                                    <th class="p-5 font-light text-slate-500 text-sm">วันที่จัดกิจกรรม</th>
                                    <th class="p-5 font-light text-slate-500 text-sm text-center">จำนวนผู้ประเมิน</th>
                                    <th class="p-5 font-light text-slate-500 text-sm text-center">การตอบกลับ</th>
                                </tr>
                            </thead>
                            <tbody id="eval-tbody">
                                <?php foreach($activities as $act): ?>
                                <tr class="hover:bg-slate-50 transition-colors eval-row">
                                    <td class="p-5 font-light text-slate-800">
                                        <div class="flex justify-between items-start">
                                            <div>
                                                <div class="text-base"><?= htmlspecialchars($act['title']) ?></div>
                                                <div class="text-xs text-slate-400 font-normal mt-1"><i class="ph ph-map-pin mr-1"></i><?= htmlspecialchars($act['location']) ?></div>
                                            </div>
                                            <button type="button" onclick="deleteActivity(<?= $act['id'] ?>)" class="text-slate-300 hover:text-red-600 p-1.5 rounded-lg hover:bg-red-50 transition-colors ml-2 flex-shrink-0" title="ลบกิจกรรมนี้ออกจากระบบ">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="p-5 text-slate-500"><?= htmlspecialchars($act['date']) ?></td>
                                    <td class="p-5 text-center relative group">
                                        <div class="flex items-center justify-center gap-2">
                                            <div>
                                                <span class="text-3xl font-light text-blue-600 font-outfit"><?= $act['eval_count'] ?></span>
                                                <span class="text-xs font-light text-slate-400">คน</span>
                                            </div>
                                            <button type="button" onclick="deleteEvaluations(<?= $act['id'] ?>)" class="text-red-400 hover:text-red-600 p-1.5 rounded-lg bg-red-50 hover:bg-red-100 transition-colors opacity-0 group-hover:opacity-100 absolute right-2" title="ลบข้อมูลประเมินทั้งหมดของกิจกรรมนี้">
                                                <i class="ph-bold ph-trash"></i>
                                            </button>
                                        </div>
                                    </td>
                                    <td class="p-5 text-center">
                                        <div class="flex items-center justify-center gap-2 flex-wrap">
                                            <?php if($act['eval_count'] > 0): ?>
                                                <a href="view.php?id=<?= $act['id'] ?>" class="inline-block px-3 py-1.5 rounded-lg bg-blue-50 text-blue-600 font-light text-xs hover:bg-blue-100 transition-colors">ดูผลประเมิน</a>
                                            <?php else: ?>
                                                <button type="button" onclick="toggleImportForm(<?= $act['id'] ?>)" class="inline-block px-3 py-1.5 rounded-lg bg-green-50 text-green-600 font-light text-xs hover:bg-green-100 transition-colors whitespace-nowrap">
                                                    <i class="ph-bold ph-upload-simple"></i> นำเข้า
                                                </button>
                                            <?php endif; ?>
                                            <a href="../reports/edit.php?id=<?= $act['id'] ?>" class="inline-block px-3 py-1.5 rounded-lg bg-emerald-50 text-emerald-600 font-light text-xs hover:bg-emerald-100 transition-colors whitespace-nowrap" title="เล่มรายงานผลโครงการ">
                                                <i class="ph-bold ph-file-text"></i> เล่มรายงาน
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <?php if(empty($activities)): ?>
                                <tr id="empty-db-row">
                                    <td colspan="4" class="p-10 text-center text-slate-400">ยังไม่มีข้อมูลการประเมินในระบบ</td>
                                </tr>
                                <?php endif; ?>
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

            </div>
        
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script>
        let targetActivityId = null;
        function toggleImportForm(activityId = null) {
            targetActivityId = activityId;
            const container = document.getElementById('importContainer');
            const dlBtn = document.getElementById('btn-download-template');
            if (activityId) {
                dlBtn.href = 'download_template.php?activity_id=' + activityId;
            } else {
                dlBtn.href = 'download_template.php';
            }
            if (container.classList.contains('hidden')) {
                container.classList.remove('hidden');
            } else {
                container.classList.add('hidden');
            }
        }

        async function processExcel(totp_code = null) {
            const fileInput = document.getElementById('excelFile');
            const file = fileInput.files[0];
            const statusDiv = document.getElementById('importStatus');
            const btn = document.getElementById('btn-process-excel');
            
            if (!file) {
                Swal.fire('แจ้งเตือน', 'กรุณาเลือกไฟล์ Excel ที่ต้องการ', 'info');
                return;
            }

            btn.disabled = true;
            btn.innerHTML = '<i class="ph-duotone ph-spinner-gap animate-spin text-lg"></i> กำลังอัปโหลด...';
            statusDiv.classList.remove('hidden');
            statusDiv.className = 'mt-4 text-sm font-light text-blue-600';
            statusDiv.innerText = 'กำลังประมวลผลข้อมูล...';

            const fd = new FormData();
            fd.append('action', 'importEvaluationsExcel');
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('excelFile', file);
            if (targetActivityId) {
                fd.append('activity_id', targetActivityId);
            }

            try {
                const res = await fetch('../../api/index.php', {
                    method: 'POST',
                    body: fd
                });
                const result = await res.json();
                if (result.success) {
                    statusDiv.className = 'mt-4 text-sm font-light text-emerald-600';
                    statusDiv.innerText = result.message;
                    setTimeout(() => location.reload(), 1500);
                } else {
                    statusDiv.className = 'mt-4 text-sm font-light text-red-600';
                    statusDiv.innerText = result.message || 'เกิดข้อผิดพลาดในการประมวลผลข้อมูล';
                    btn.disabled = false;
                    btn.innerHTML = 'อัปโหลดข้อมูล';
                }
            } catch (err) {
                statusDiv.className = 'mt-4 text-sm font-light text-red-600';
                statusDiv.innerText = 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้';
                btn.disabled = false;
                btn.innerHTML = 'อัปโหลดข้อมูล';
            }
        }

        async function deleteEvaluations(activityId) {
            const res = await Swal.fire({
                title: 'ยืนยันการลบข้อมูลประเมิน?',
                text: 'คุณต้องการลบข้อมูลผลประเมินทั้งหมดของกิจกรรมนี้ใช่หรือไม่? (ข้อมูลที่ลบแล้วไม่สามารถกู้คืนได้)',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบเลย!',
                cancelButtonText: 'ยกเลิก'
            });

            if (res.isConfirmed) {
                const fd = new FormData();
                fd.append('action', 'deleteEvaluationsByActivity');
                fd.append('activity_id', activityId);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                try {
                    const response = await fetch('../../api/index.php', {
                        method: 'POST',
                        body: fd
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        Swal.fire('สำเร็จ!', 'ลบข้อมูลประเมินเรียบร้อยแล้ว', 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('ผิดพลาด', result.message || 'ลบข้อมูลไม่สำเร็จ', 'error');
                    }
                } catch (err) {
                    Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }

        async function deleteActivity(id) {
            const res = await Swal.fire({
                title: 'ยืนยันการลบกิจกรรม?',
                text: 'คุณแน่ใจหรือไม่ว่าต้องการลบกิจกรรมนี้? ข้อมูลการเช็คชื่อและผลประเมินทั้งหมดที่เกี่ยวข้องจะถูกซ่อนไว้',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'ใช่, ลบเลย',
                cancelButtonText: 'ยกเลิก'
            });

            if (res.isConfirmed) {
                const fd = new FormData();
                fd.append('action', 'deleteActivity');
                fd.append('id', id);
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                try {
                    const response = await fetch('../../api/index.php', {
                        method: 'POST',
                        body: fd
                    });
                    const result = await response.json();
                    
                    if (result.success) {
                        Swal.fire('สำเร็จ', 'ลบกิจกรรมเรียบร้อยแล้ว', 'success').then(() => {
                            location.reload();
                        });
                    } else {
                        Swal.fire('ผิดพลาด', result.message || 'ลบกิจกรรมไม่สำเร็จ', 'error');
                    }
                } catch (err) {
                    Swal.fire('ผิดพลาด', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }
    </script>
</main>
    </div>

    <script>
        // Client-side pagination & filtering
        let allRows = Array.from(document.querySelectorAll('.eval-row'));
        let filteredRows = [...allRows];
        let currentPage = 1;
        const itemsPerPage = 5;
        let totalPages = Math.ceil(filteredRows.length / itemsPerPage) || 1;

        function filterActivities() {
            const term = document.getElementById('searchInput').value.toLowerCase().replace(/\s+/g, ' ').trim();
            if(!term) {
                filteredRows = [...allRows];
            } else {
                filteredRows = allRows.filter(row => {
                    return row.innerText.toLowerCase().replace(/\s+/g, ' ').includes(term);
                });
            }
            currentPage = 1;
            totalPages = Math.ceil(filteredRows.length / itemsPerPage) || 1;
            renderTable();
        }

        function renderTable() {
            // hide all
            allRows.forEach(row => row.style.display = 'none');
            
            // show paginated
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
            
            // Check for empty results
            const tbody = document.getElementById('eval-tbody');
            let noResultRow = document.getElementById('no-result-row');
            const emptyDbRow = document.getElementById('empty-db-row');
            
            if (filteredRows.length === 0 && !emptyDbRow) {
                if (!noResultRow) {
                    noResultRow = document.createElement('tr');
                    noResultRow.id = 'no-result-row';
                    noResultRow.innerHTML = '<td colspan="4" class="p-10 text-center text-slate-400">ไม่พบกิจกรรมที่ค้นหา</td>';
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

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= generate_csrf_token() ?>">
    <title><?= $pageTitle ?> | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Kanit', 'sans-serif'] } } } }
    </script>
    <style> body { background-color: #f8fafc; } </style>
</head>
<body class="flex h-screen overflow-hidden text-slate-800">

<?php include '../../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-y-auto">
        <header class="md:hidden bg-white/80 backdrop-blur-md border-b border-slate-100 p-4 flex justify-between items-center z-20 shadow-sm relative">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors mr-3">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-xl font-light text-slate-800">DIGIT.ADMIN</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 p-6 lg:p-8">
        <!-- Top Nav -->
        <div class="flex flex-col md:flex-row md:items-center justify-between mb-6 gap-4">
            <div>
                <h1 class="text-2xl font-light text-slate-900 flex items-center gap-2">
                    <i class="ph-bold ph-identification-card text-orange-500 text-3xl"></i>
                    จัดการบัตรแนะนำตัว
                </h1>
                <p class="text-slate-500 text-sm mt-1">ส่งออกเป็น PDF (Export to PDF) แยกตามสาขาวิชาเพื่อสั่งพิมพ์</p>
            </div>
            
            <div class="flex items-center bg-white px-4 py-3 rounded-xl shadow-sm border border-slate-200">
                <span class="mr-3 text-sm font-light <?= $isFreshmanServiceOpen ? 'text-blue-600' : 'text-slate-500' ?>">สถานะศูนย์บริการปี 1: <?= $isFreshmanServiceOpen ? 'เปิดอยู่' : 'ปิดแล้ว' ?></span>
                <form method="POST" class="inline-flex items-center">
                    <input type="hidden" name="action" value="toggle_freshman_service">
                    <input type="hidden" name="csrf_token" value="<?= generate_csrf_token() ?>">
                    <label class="relative inline-flex items-center cursor-pointer m-0">
                        <input type="checkbox" name="is_open" class="sr-only peer" onchange="this.form.submit()" <?= $isFreshmanServiceOpen ? 'checked' : '' ?>>
                        <div class="w-11 h-6 bg-slate-200 peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-blue-500"></div>
                    </label>
                </form>
            </div>
        </div>

        <?php if(isset($_SESSION['flash_msg'])): ?>
        <div class="bg-green-50 text-green-700 px-4 py-3 rounded-xl mb-6 font-light flex items-center gap-2 border border-green-200 shadow-sm">
            <i class="ph-bold ph-check-circle text-lg"></i>
            <?= $_SESSION['flash_msg']; unset($_SESSION['flash_msg']); ?>
        </div>
        <?php endif; ?>

        <?php if(isset($_SESSION['flash_error'])): ?>
        <div class="bg-red-50 text-red-700 px-4 py-3 rounded-xl mb-6 font-light flex items-center gap-2 border border-red-200 shadow-sm">
            <i class="ph-bold ph-warning-circle text-lg"></i>
            <?= $_SESSION['flash_error']; unset($_SESSION['flash_error']); ?>
        </div>
        <?php endif; ?>

    <?php 
    $current_type = '';
    if(empty($majors)): 
    ?>
        <div class="bg-white p-12 text-center rounded-2xl shadow-sm border border-slate-200">
            <i class="ph-fill ph-empty text-5xl text-slate-300 mb-4"></i>
            <h3 class="text-lg font-light text-slate-600">ยังไม่มีข้อมูลในระบบ</h3>
        </div>
    <?php else: foreach($majors as $m): 
        if ($current_type !== $m['program_type']) {
            if ($current_type !== '') echo '</div>'; // close previous grid
            $current_type = $m['program_type'];
            echo '<div class="mt-10 mb-6 flex items-center gap-4">';
            echo '  <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-orange-500 to-pink-500 rounded-xl shadow-md shadow-orange-500/20 text-white">';
            echo '      <i class="ph-bold ph-bookmark-simple text-lg"></i>';
            echo '      <h2 class="text-lg font-light tracking-wide">' . htmlspecialchars($current_type) . '</h2>';
            echo '  </div>';
            echo '  <div class="flex-1 h-[2px] bg-gradient-to-r from-slate-200 to-transparent rounded-full"></div>';
            echo '</div>';
            echo '<div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-6">';
        }
        $major_name = $m['major'] ?: 'ไม่ระบุสาขา';
    ?>
        <div id="card-group-<?= htmlspecialchars(md5($m['program_type'] . '_' . $m['major'])) ?>" class="bg-white rounded-[24px] shadow-sm border border-slate-200/60 overflow-hidden flex flex-col hover:-translate-y-1.5 hover:shadow-xl transition-all duration-300 group">
            <div class="p-6 md:p-8 flex-1 relative overflow-hidden">
                <!-- Decorative background elements -->
                <div class="absolute -top-12 -right-12 w-40 h-40 bg-gradient-to-br from-orange-400/20 to-pink-500/20 rounded-full blur-3xl group-hover:scale-110 transition-transform duration-500"></div>
                
                <div class="flex items-start justify-between mb-6 relative z-10">
                    <div class="w-14 h-14 bg-gradient-to-br from-orange-400 to-pink-500 text-white rounded-[1rem] flex items-center justify-center text-3xl shadow-lg shadow-orange-500/30">
                        <i class="ph-fill ph-graduation-cap"></i>
                    </div>
                    <div class="bg-slate-100 px-3 py-1.5 rounded-full text-xs font-light text-slate-500 flex items-center gap-1.5 border border-slate-200/60">
                        <i class="ph-bold ph-users"></i> <?= $m['total_students'] ?> ทั้งหมด
                    </div>
                </div>
                
                <h2 class="text-xl font-light text-slate-800 mb-1.5 leading-tight relative z-10 group-hover:text-transparent group-hover:bg-clip-text group-hover:bg-gradient-to-r group-hover:from-orange-500 group-hover:to-pink-600 transition-colors"><?= htmlspecialchars($major_name) ?></h2>
                <div class="text-sm font-light text-slate-500 mb-8 relative z-10">คณะเทคโนโลยีดิจิทัล</div>
                
                <?php 
                $percent = $m['total_students'] > 0 ? round(($m['ready_cards'] / $m['total_students']) * 100) : 0;
                ?>
                <div class="mt-auto relative z-10">
                    <div class="flex justify-between items-end mb-2.5">
                        <div class="text-[11px] font-light text-slate-400 uppercase tracking-wider bg-slate-100 px-2 py-1 rounded-md">สร้างบัตรแล้ว</div>
                        <div class="text-3xl font-light text-slate-800 leading-none">
                            <span class="count-ready font-light"><?= $m['ready_cards'] ?></span> 
                            <span class="text-sm text-slate-400 font-light">/ <?= $m['total_students'] ?></span>
                        </div>
                    </div>
                    <!-- Progress Bar -->
                    <div class="w-full bg-slate-100 rounded-full h-2 mb-1.5 overflow-hidden">
                        <div class="progress-bar-fill bg-gradient-to-r from-emerald-400 to-teal-500 h-2 rounded-full relative transition-all duration-500" style="width: <?= $percent ?>%">
                            <div class="absolute inset-0 bg-white/20 w-full"></div>
                        </div>
                    </div>
                    <div class="percent-label text-right text-[10px] font-light <?= $percent == 100 ? 'text-emerald-500' : 'text-slate-400' ?>"><?= $percent ?>% สำเร็จ</div>
                </div>
            </div>
            
            <div class="bg-slate-50/80 p-5 border-t border-slate-100 backdrop-blur-sm flex items-center gap-2">
                <a href="print.php?program_type=<?= urlencode($m['program_type']) ?>&major=<?= urlencode($m['major']) ?>" target="_blank" rel="noopener noreferrer" class="flex-1 flex items-center justify-center gap-2 bg-gradient-to-r from-slate-800 to-slate-900 hover:from-slate-700 hover:to-slate-800 text-white font-light py-3 px-4 rounded-[14px] transition-all duration-300 shadow-md hover:shadow-xl hover:-translate-y-0.5 text-sm">
                    <i class="ph-bold ph-identification-card text-lg"></i>
                    <span>ดูบัตร / Export เป็น PDF</span>
                </a>
                <button type="button" 
                        data-major="<?= htmlspecialchars($m['major']) ?>" 
                        data-program-type="<?= htmlspecialchars($m['program_type']) ?>" 
                        data-total-students="<?= (int)$m['total_students'] ?>"
                        data-ready-cards="<?= (int)$m['ready_cards'] ?>"
                        data-card-id="card-group-<?= htmlspecialchars(md5($m['program_type'] . '_' . $m['major'])) ?>"
                        onclick="deleteMajor(this)"
                        class="btn-delete-major p-3 rounded-[14px] transition-all duration-300 flex items-center justify-center border shadow-sm bg-red-50 hover:bg-red-500 text-red-500 hover:text-white border-red-100 hover:border-red-500 hover:shadow-red-500/20 hover:-translate-y-0.5 cursor-pointer"
                        title="ลบสาขา / ล้างข้อมูลบัตร">
                    <i class="ph-bold ph-trash text-lg pointer-events-none"></i>
                </button>
            </div>
        </div>
    <?php endforeach; echo '</div>'; endif; ?>
        </main>
    </div>

    <script>
    async function deleteMajor(btn) {
        const major = btn.dataset.major;
        const programType = btn.dataset.programType;
        const totalStudents = parseInt(btn.dataset.totalStudents) || 0;
        const readyCards = parseInt(btn.dataset.readyCards) || 0;
        const cardId = btn.dataset.cardId;

        let deleteType = 'delete_major';

        if (readyCards > 0) {
            const result = await Swal.fire({
                title: `จัดการลบข้อมูล: ${major}`,
                html: `
                    <p class="text-slate-600 text-sm mb-4">สาขาวิชานี้มีนักศึกษา <b>${totalStudents}</b> คน (สร้างบัตรแล้ว <b>${readyCards}</b> ใบ)</p>
                    <div class="space-y-3 text-left">
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-red-200 bg-red-50/40 hover:bg-red-50 cursor-pointer transition">
                            <input type="radio" name="swal_delete_action" value="delete_major" checked class="mt-1 text-red-600 focus:ring-red-500">
                            <div>
                                <div class="font-medium text-red-700 text-sm">🗑️ ลบสาขานี้ออกจากระบบ</div>
                                <div class="text-xs text-red-500 mt-0.5">ย้ายนักศึกษาทั้ง ${totalStudents} คนไปถังขยะ และการ์ดสาขานี้จะถูกลบออกจากระบบ</div>
                            </div>
                        </label>
                        <label class="flex items-start gap-3 p-3.5 rounded-xl border border-slate-200 hover:border-orange-300 hover:bg-orange-50/30 cursor-pointer transition">
                            <input type="radio" name="swal_delete_action" value="reset_cards" class="mt-1 text-orange-600 focus:ring-orange-500">
                            <div>
                                <div class="font-medium text-slate-800 text-sm">🔄 ล้างเฉพาะข้อมูลบัตรแนะนำตัว</div>
                                <div class="text-xs text-slate-500 mt-0.5">ลบรูปโปรไฟล์และชื่อเล่น ${readyCards} ใบ (นักศึกษายังอยู่ในระบบตามเดิม)</div>
                            </div>
                        </label>
                    </div>
                `,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: '<i class="ph-bold ph-trash mr-1"></i> ดำเนินการ',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                preConfirm: () => {
                    const selected = document.querySelector('input[name="swal_delete_action"]:checked');
                    return selected ? selected.value : 'delete_major';
                },
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl px-5 py-2.5 font-light text-sm shadow-md',
                    cancelButton: 'rounded-xl px-5 py-2.5 font-light text-sm'
                }
            });

            if (!result.isConfirmed) return;
            deleteType = result.value;
        } else {
            const result = await Swal.fire({
                title: 'ยืนยันการลบสาขานี้?',
                html: `ต้องการลบสาขา <b>${major}</b> (${programType}) ออกจากระบบใช่หรือไม่?<br><span class="text-xs text-red-500 mt-2 block font-normal">นักศึกษาในสาขานี้จำนวน <b>${totalStudents}</b> คน จะถูกย้ายไปถังขยะ (สามารถกู้คืนได้ที่เมนูถังขยะ)</span>`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: '<i class="ph-bold ph-trash mr-1"></i> ใช่, ลบสาขานี้',
                cancelButtonText: 'ยกเลิก',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-2xl',
                    confirmButton: 'rounded-xl px-5 py-2.5 font-light text-sm shadow-md',
                    cancelButton: 'rounded-xl px-5 py-2.5 font-light text-sm'
                }
            });

            if (!result.isConfirmed) return;
            deleteType = 'delete_major';
        }

        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        const fd = new FormData();
        fd.append('action', 'delete_major');
        fd.append('delete_type', deleteType);
        fd.append('major', major);
        fd.append('program_type', programType);
        fd.append('csrf_token', csrfToken);

        try {
            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-lg"></i>';

            const res = await fetch('./', {
                method: 'POST',
                body: fd
            });
            const data = await res.json();

            if (data.status === 'success') {
                Swal.fire({
                    icon: 'success',
                    title: 'สำเร็จ',
                    text: data.message,
                    timer: 1800,
                    showConfirmButton: false,
                    customClass: { popup: 'rounded-2xl' }
                });

                const cardElem = document.getElementById(cardId);
                if (cardElem) {
                    if (data.action_taken === 'delete_major') {
                        // Smoothly remove card from DOM
                        cardElem.style.transition = 'all 0.35s cubic-bezier(0.4, 0, 0.2, 1)';
                        cardElem.style.opacity = '0';
                        cardElem.style.transform = 'scale(0.85)';
                        setTimeout(() => {
                            const grid = cardElem.parentElement;
                            cardElem.remove();
                            if (grid && grid.children.length === 0) {
                                // If this program type section is empty, hide its header
                                const header = grid.previousElementSibling;
                                if (header) header.remove();
                                grid.remove();
                            }
                        }, 350);
                    } else {
                        // Reset card view
                        const countReady = cardElem.querySelector('.count-ready');
                        if (countReady) countReady.textContent = '0';

                        const progBar = cardElem.querySelector('.progress-bar-fill');
                        if (progBar) progBar.style.width = '0%';

                        const percentLabel = cardElem.querySelector('.percent-label');
                        if (percentLabel) {
                            percentLabel.textContent = '0% สำเร็จ';
                            percentLabel.className = 'percent-label text-right text-[10px] font-light text-slate-400';
                        }

                        btn.dataset.readyCards = '0';
                        btn.disabled = false;
                        btn.innerHTML = '<i class="ph-bold ph-trash text-lg pointer-events-none"></i>';
                    }
                }
            } else {
                btn.disabled = false;
                btn.innerHTML = '<i class="ph-bold ph-trash text-lg pointer-events-none"></i>';
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาด',
                    text: data.message || 'ไม่สามารถดำเนินการได้',
                    customClass: { popup: 'rounded-2xl' }
                });
            }
        } catch (err) {
            btn.disabled = false;
            btn.innerHTML = '<i class="ph-bold ph-trash text-lg pointer-events-none"></i>';
            Swal.fire({
                icon: 'error',
                title: 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                text: err.message,
                customClass: { popup: 'rounded-2xl' }
            });
        }
    }
    </script>
</body>
</html>

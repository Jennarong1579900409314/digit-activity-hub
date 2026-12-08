<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= generate_csrf_token() ?>">
    <title>Print Digital Cards - <?= htmlspecialchars($program_type . ' - ' . $major) ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script>
        tailwind.config = { theme: { extend: { fontFamily: { sans: ['Kanit', 'sans-serif'], mono: ['Outfit', 'sans-serif'] } } } }
    </script>
    <style>
        /* A4 print layout adjustments */
        @page { size: A4; margin: 10mm; }
        body { background: #f8fafc; -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
        @media print {
            body { background: white; }
            .no-print { display: none !important; }
            .page-break { page-break-after: always; }
        }
        .card-container {
            width: calc(100% / 2 - 20px); /* 2 columns */
            break-inside: avoid;
            page-break-inside: avoid;
        }
    </style>
</head>
<body class="p-8 print:p-0">

    <div class="no-print mb-8 flex justify-between items-center bg-white p-6 rounded-2xl shadow-sm border border-slate-200">
        <div>
            <h1 class="text-2xl font-light text-slate-800 mb-1">สาขา: <?= htmlspecialchars($major ?: 'ไม่ระบุ') ?></h1>
            <p class="text-slate-500">พบทั้งหมด <span id="student-count" class="font-medium text-slate-700"><?= count($students) ?></span> รายการ (ระบบแสดงเฉพาะนักศึกษาที่มีข้อมูลพร้อมพิมพ์)</p>
        </div>
        <div class="flex gap-4">
            <button type="button" onclick="window.close()" class="px-6 py-2 rounded-xl text-slate-600 bg-slate-100 font-light hover:bg-slate-200 transition">ปิดหน้าต่าง</button>
            <button type="button" onclick="window.print()" class="px-6 py-2 rounded-xl text-white bg-blue-600 font-light hover:bg-blue-700 transition flex items-center gap-2">
                <i class="ph-bold ph-printer text-lg"></i>
                สั่งพิมพ์ / บันทึก PDF
            </button>
        </div>
    </div>

    <!-- Printable Area -->
    <div id="cards-wrapper" class="flex flex-wrap gap-[40px] justify-start">
        
        <?php foreach ($students as $student): 
            $photo = (!empty($student['profile_image']) && file_exists('../../uploads/profiles/' . $student['profile_image'])) 
                     ? '../../uploads/profiles/' . $student['profile_image'] 
                     : 'https://ui-avatars.com/api/?name='.urlencode($student['first_name']).'&background=random&color=fff&size=512';
            $nickname = $student['nickname'] ?: $student['first_name'];
            $rand_comp = $compliments[array_rand($compliments)];
        ?>
        <div id="card-<?= htmlspecialchars($student['student_id']) ?>" class="card-container bg-white rounded-3xl p-6 border-2 border-slate-100 relative overflow-hidden group/card transition-all duration-300" style="box-shadow: 0 4px 20px rgba(0,0,0,0.05);">
            <!-- Delete Card Button (Hidden on print) -->
            <button type="button" 
                    data-student-id="<?= htmlspecialchars($student['student_id']) ?>"
                    data-student-name="<?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>"
                    onclick="deleteCardFromBtn(this)"
                    class="no-print absolute top-3.5 right-3.5 w-9 h-9 rounded-full bg-slate-100/90 hover:bg-red-500 text-slate-400 hover:text-white transition-all duration-200 flex items-center justify-center shadow-sm border border-slate-200/80 hover:border-red-500 z-20 hover:scale-110 active:scale-95" 
                    title="ลบบัตรแนะนำตัวนี้">
                <i class="ph-bold ph-trash text-base"></i>
            </button>

            <!-- Decorative bg elements -->
            <div class="absolute -right-16 -top-16 w-48 h-48 bg-orange-50 rounded-full blur-3xl -z-10"></div>
            <div class="absolute -left-16 -bottom-16 w-48 h-48 bg-blue-50 rounded-full blur-3xl -z-10"></div>
            
            <div class="text-center z-10">
                <div class="inline-flex items-center gap-1.5 bg-orange-50 text-orange-600 px-3 py-1 rounded-full text-[10px] font-light mb-4 border border-orange-100 uppercase tracking-widest font-mono">
                    DIGIT.CRRU
                </div>
                
                <div class="relative w-32 h-32 mx-auto mb-4">
                    <div class="absolute inset-0 bg-gradient-to-tr from-orange-400 to-orange-300 rounded-full blur opacity-40"></div>
                    <img src="<?= $photo ?>" alt="Profile" class="w-32 h-32 rounded-full object-cover border-4 border-white shadow-md relative z-10">
                </div>

                <div class="mb-1">
                    <span class="inline-block bg-orange-500 text-white px-4 py-1 rounded-full text-base font-light shadow-sm mb-2">
                        <?= htmlspecialchars($nickname) ?>
                    </span>
                </div>
                
                <h2 class="text-xl font-light text-slate-800 mb-1 leading-tight"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h2>
                <div class="text-blue-600 font-mono font-light tracking-wider mb-3 bg-blue-50/50 inline-block px-3 py-1 rounded-lg border border-blue-100">
                    <?= htmlspecialchars($student['student_id']) ?>
                </div>

                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-3 mt-2 shadow-sm">
                    <div class="text-[10px] font-light text-slate-400 uppercase tracking-wider mb-0.5">สาขาวิชา</div>
                    <div class="text-sm font-light text-slate-700 leading-tight">
                        <?= htmlspecialchars($student['major'] ?: 'เทคโนโลยีดิจิทัล') ?>
                    </div>
                </div>

                <div class="mt-4 text-xs font-light text-slate-500">
                    "<?= $rand_comp ?>"
                </div>
                
                <!-- Footnote -->
                <div class="mt-4 pt-4 border-t border-slate-100 text-[9px] text-slate-400 font-light tracking-wide">
                    ฝ่ายกิจการนักศึกษา คณะเทคโนโลยีดิจิทัล
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <?php if(empty($students)): ?>
        <div class="w-full text-center py-20 text-slate-500 font-light">ไม่พบข้อมูลนักศึกษาในสาขานี้</div>
        <?php endif; ?>

    </div>

    <script>
    async function deleteCardFromBtn(btn) {
        const studentId = btn.dataset.studentId;
        const studentName = btn.dataset.studentName;
        
        const result = await Swal.fire({
            title: 'ยืนยันการลบบัตรแนะนำตัว?',
            html: `ต้องการลบบัตรของ <b>${studentName}</b> (รหัส <code>${studentId}</code>) ใช่หรือไม่?<br><span class="text-xs text-red-500 mt-2 block font-normal">รูปภาพและชื่อเล่นจะถูกลบออก นักศึกษาจะสามารถส่งรูปสร้างบัตรใหม่ได้</span>`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#ef4444',
            cancelButtonColor: '#94a3b8',
            confirmButtonText: '<i class="ph-bold ph-trash mr-1"></i> ใช่, ลบบัตรนี้',
            cancelButtonText: 'ยกเลิก',
            reverseButtons: true,
            customClass: {
                popup: 'rounded-2xl',
                confirmButton: 'rounded-xl px-4 py-2.5 font-light text-sm shadow-md',
                cancelButton: 'rounded-xl px-4 py-2.5 font-light text-sm'
            }
        });
        
        if (result.isConfirmed) {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const fd = new FormData();
            fd.append('action', 'delete_card');
            fd.append('student_id', studentId);
            fd.append('csrf_token', csrfToken);
            
            try {
                btn.disabled = true;
                btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-sm"></i>';
                
                const res = await fetch('print.php', {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                
                if (data.status === 'success') {
                    Swal.fire({
                        icon: 'success',
                        title: 'ลบสำเร็จ',
                        text: data.message,
                        timer: 1500,
                        showConfirmButton: false,
                        customClass: { popup: 'rounded-2xl' }
                    });
                    
                    // Animate out card
                    const card = document.getElementById('card-' + studentId);
                    if (card) {
                        card.style.transition = 'all 0.3s cubic-bezier(0.4, 0, 0.2, 1)';
                        card.style.opacity = '0';
                        card.style.transform = 'scale(0.85)';
                        setTimeout(() => {
                            card.remove();
                            const countElem = document.getElementById('student-count');
                            if (countElem) {
                                let cnt = parseInt(countElem.textContent) - 1;
                                cnt = Math.max(0, cnt);
                                countElem.textContent = cnt;
                                if (cnt === 0) {
                                    document.getElementById('cards-wrapper').innerHTML = '<div class="w-full text-center py-20 text-slate-500 font-light">ไม่พบข้อมูลนักศึกษาในสาขานี้</div>';
                                }
                            }
                        }, 300);
                    }
                } else {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="ph-bold ph-trash text-base"></i>';
                    Swal.fire({
                        icon: 'error',
                        title: 'เกิดข้อผิดพลาด',
                        text: data.message || 'ไม่สามารถลบบัตรได้',
                        customClass: { popup: 'rounded-2xl' }
                    });
                }
            } catch (err) {
                btn.disabled = false;
                btn.innerHTML = '<i class="ph-bold ph-trash text-base"></i>';
                Swal.fire({
                    icon: 'error',
                    title: 'เกิดข้อผิดพลาดในการเชื่อมต่อ',
                    text: err.message,
                    customClass: { popup: 'rounded-2xl' }
                });
            }
        }
    }
    </script>
</body>
</html>

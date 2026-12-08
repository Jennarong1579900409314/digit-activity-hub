<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สรุป:ผลประเมิน | DIGIT.CRRU</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=1784622377.40217.88021">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;800;900&family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background-color: #ffffff; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="flex h-screen overflow-hidden text-[#1e293b]">
    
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
        <main class="flex-1 overflow-x-hidden overflow-y-auto p-6 lg:p-10">
            <div class="max-w-5xl mx-auto pb-20">
                <div class="flex justify-between items-center mb-6 print:hidden">
                    <a href="./" class="inline-flex items-center gap-2 text-slate-500 hover:text-slate-800 font-light transition-colors">
                        <i class="ph-bold ph-arrow-left"></i> ย้อนกลับ
                    </a>
                    <div class="flex items-center gap-3">
                        <button type="button" onclick="deleteEvaluations(<?= $activity_id ?>)" class="inline-flex items-center gap-2 bg-red-50 hover:bg-red-100 text-red-600 px-4 py-2 rounded-xl font-light transition-colors shadow-sm shadow-red-100">
                            <i class="ph-bold ph-trash"></i> ลบข้อมูลประเมิน
                        </button>
                        <a href="../reports/edit.php?id=<?= $activity_id ?>" class="inline-flex items-center gap-2 bg-emerald-600 hover:bg-emerald-700 text-white px-4 py-2 rounded-xl font-light transition-colors shadow-sm shadow-emerald-200">
                            <i class="ph-bold ph-file-text"></i> เล่มรายงานผลโครงการ
                        </a>
                        <a href="export_word.php?id=<?= $activity_id ?>" class="inline-flex items-center gap-2 bg-blue-600 hover:bg-blue-700 text-white px-4 py-2 rounded-xl font-light transition-colors shadow-sm shadow-blue-200">
                            <i class="ph-bold ph-file-doc"></i> Export to Word
                        </a>
                    </div>
                </div>
                
                <!-- Header Card -->
                <div class="bg-[#fff8f0] rounded-[24px] py-10 px-6 text-center mb-10 border border-[#fef0e3]">
                    <h3 class="text-lg font-light text-slate-800 mb-1">รายงานผลประเมิน</h3>
                    <h1 class="text-2xl font-light text-blue-600 mb-2"><?= htmlspecialchars($activity['title']) ?></h1>
                    <p class="text-slate-500 font-light mb-6 flex items-center justify-center gap-1.5"><i class="ph-bold ph-calendar-blank"></i> <?= getThaiDate($activity['date']) ?></p>
                    <p class="text-sm font-light text-slate-600">ผู้ตอบแบบสอบถามทั้งหมด <span class="text-lg font-light font-outfit mx-1 text-slate-800"><?= $total_evals ?></span> คน</p>
                </div>

                <div class="mb-8 bg-slate-50 p-6 rounded-xl border border-slate-200 text-sm flex flex-col items-center text-center">
                    <p class="font-light text-slate-700 mb-4 text-base">เกณฑ์ในการแปลความหมายของคะแนน คะแนนเฉลี่ย (แบ่งออกเป็น 5 ระดับ)</p>
                    <ul class="text-slate-600 space-y-2 text-left inline-block">
                        <li>คะแนนเฉลี่ย ระหว่าง <span class="font-light font-outfit mx-1 text-slate-700">4.51 - 5.00</span> หมายถึง มีความพึงพอใจ <span class="text-emerald-600 font-light ml-1">มากที่สุด</span></li>
                        <li>คะแนนเฉลี่ย ระหว่าง <span class="font-light font-outfit mx-1 text-slate-700">3.51 - 4.50</span> หมายถึง มีความพึงพอใจ <span class="text-blue-600 font-light ml-1">มาก</span></li>
                        <li>คะแนนเฉลี่ย ระหว่าง <span class="font-light font-outfit mx-1 text-slate-700">2.51 - 3.50</span> หมายถึง มีความพึงพอใจ <span class="text-amber-600 font-light ml-1">ปานกลาง</span></li>
                        <li>คะแนนเฉลี่ย ระหว่าง <span class="font-light font-outfit mx-1 text-slate-700">1.51 - 2.50</span> หมายถึง มีความพึงพอใจ <span class="text-orange-600 font-light ml-1">น้อย</span></li>
                        <li>คะแนนเฉลี่ย ระหว่าง <span class="font-light font-outfit mx-1 text-slate-700">1.00 - 1.50</span> หมายถึง มีความพึงพอใจ <span class="text-red-600 font-light ml-1">น้อยที่สุด</span></li>
                    </ul>
                </div>

                <!-- Part 1 -->
                <div class="mb-10">
                    <h2 class="text-xl font-light text-slate-800 mb-4">ตารางที่ 1 จำนวนและร้อยละของผู้ตอบแบบสอบถาม จำแนกตามลักษณะส่วนบุคคล</h2>
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                        <table class="w-full text-center">
                            <thead>
                                <tr class="bg-slate-50/50 border-b border-slate-200 text-slate-700">
                                    <th class="py-4 px-6 font-light text-left">เพศ</th>
                                    <th class="py-4 px-6 font-light">จำนวน (คน)</th>
                                    <th class="py-4 px-6 font-light">ร้อยละ (%)</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr class="border-b border-slate-100">
                                    <td class="py-4 px-6 font-light text-slate-700 text-left">ชาย</td>
                                    <td class="py-4 px-6 font-light font-outfit text-slate-800"><?= $male ?></td>
                                    <td class="py-4 px-6 font-light text-slate-600 font-outfit"><?= $male_percent ?>%</td>
                                </tr>
                                <tr class="border-b border-slate-100">
                                    <td class="py-4 px-6 font-light text-slate-700 text-left">หญิง</td>
                                    <td class="py-4 px-6 font-light font-outfit text-slate-800"><?= $female ?></td>
                                    <td class="py-4 px-6 font-light text-slate-600 font-outfit"><?= $female_percent ?>%</td>
                                </tr>
                                <tr class="bg-slate-50/50">
                                    <td class="py-4 px-6 font-light text-slate-800 text-left">รวม</td>
                                    <td class="py-4 px-6 font-light font-outfit text-slate-800 text-lg"><?= $total_evals ?></td>
                                    <td class="py-4 px-6 font-light text-slate-800 font-outfit text-lg">100.00%</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php if($total_evals > 0): ?>
                    <div class="mt-4 p-5 bg-blue-50/50 rounded-xl border border-blue-100">
                        <p class="text-slate-700 font-light leading-relaxed indent-8"><?= $table1_summary ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Part 2 -->
                <div class="mb-10">
                    <h2 class="text-xl font-light text-slate-800 mb-4">ตารางที่ 2 แสดงค่าเฉลี่ย และส่วนเบี่ยงเบนมาตรฐานความพึงพอใจในการจัดการกิจกรรม</h2>
                    
                    <div class="bg-white rounded-xl border border-slate-200 overflow-hidden">
                        <table class="w-full text-center">
                            <thead>
                                <tr class="bg-slate-50/50 text-slate-700">
                                    <th colspan="2" rowspan="2" class="py-4 px-6 font-light border border-slate-200 align-middle">ความพึงพอใจ การจัดการกิจกรรม</th>
                                    <th colspan="3" class="py-2 px-6 font-light border border-slate-200">ผลการประเมิน</th>
                                </tr>
                                <tr class="bg-slate-50/50 text-slate-700">
                                    <th class="py-2 px-6 font-light border border-slate-200">ค่าเฉลี่ย</th>
                                    <th class="py-2 px-6 font-light border border-slate-200">S.D.</th>
                                    <th class="py-2 px-6 font-light border border-slate-200">ระดับความคิดเห็น</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php 
                                $num = 1;
                                foreach($stats as $row): 
                                    $m = $row['m'] ?? 0;
                                    $sd = $row['sd'] ?? 0;
                                    $lvl = getLevel($m);
                                ?>
                                <tr class="border-b border-slate-100">
                                    <td class="py-4 px-6 font-light font-outfit text-slate-800"><?= $num++ ?></td>
                                    <td class="py-4 px-6 font-light text-slate-700 text-left">
                                        <span class="block text-xs font-light text-slate-400 mb-1"><?= htmlspecialchars($row['category']) ?></span>
                                        <?= htmlspecialchars($row['question_text']) ?>
                                    </td>
                                    <td class="py-4 px-6 font-light font-outfit text-slate-800"><?= number_format($m, 2) ?></td>
                                    <td class="py-4 px-6 font-light font-outfit text-slate-400"><?= number_format($sd, 2) ?></td>
                                    <td class="py-4 px-6">
                                        <span class="inline-flex px-3 py-1 bg-<?= $lvl['bg'] ?> text-<?= $lvl['color'] ?>-600 border border-<?= $lvl['color'] ?>-100 rounded-lg text-sm font-light">
                                            <?= $lvl['text'] ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                
                                <tr class="bg-[#fffaf0] border-t-2 border-orange-100">
                                    <td colspan="2" class="py-4 px-6 font-light text-blue-600 text-right">รวมเฉลี่ย</td>
                                    <td class="py-4 px-6 font-light font-outfit text-blue-600 text-lg"><?= number_format($overall_mean, 2) ?></td>
                                    <td class="py-4 px-6 font-light font-outfit text-slate-800"><?= number_format($overall_sd, 2) ?></td>
                                    <td class="py-4 px-6">
                                        <span class="inline-flex px-3 py-1 bg-<?= $overall_level['bg'] ?> text-<?= $overall_level['color'] ?>-600 border border-<?= $overall_level['color'] ?>-100 rounded-lg text-sm font-light">
                                            <?= $overall_level['text'] ?>
                                        </span>
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                    <?php if($total_evals > 0): ?>
                    <div class="mt-4 p-5 bg-blue-50/50 rounded-xl border border-blue-100">
                        <p class="text-slate-700 font-light leading-relaxed indent-8"><?= $table2_summary ?></p>
                    </div>
                    <?php endif; ?>
                </div>

                <!-- Part 3 -->
                <div>
                    <h2 class="text-xl font-light text-slate-800 mb-4">ส่วนที่ 3: ข้อเสนอแนะ</h2>
                    <div class="bg-[#f8fafc] rounded-[24px] border border-slate-100 p-6">
                        <?php if(!empty($suggestions)): ?>
                            <div class="space-y-4">
                                <?php foreach($suggestions as $sug): ?>
                                    <div class="bg-white p-4 rounded-xl border border-slate-200">
                                        <p class="text-slate-700 font-light text-[15px]"><?= nl2br(htmlspecialchars($sug['suggestion'])) ?></p>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="bg-white p-4 rounded-xl border border-slate-200 text-center text-slate-400 font-light">
                                - ผู้ที่มีข้อเสนอแนะเพิ่มเติม -
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <script>
        async function deleteEvaluations(activityId) {
            const result = await Swal.fire({
                title: 'ยืนยันการลบข้อมูล?',
                text: "คุณต้องการลบข้อมูลผลประเมินทั้งหมดของกิจกรรมนี้ใช่หรือไม่? การกระทำนี้ไม่สามารถกู้คืนได้",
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

                    const res = await fetch('delete_evals.php', {
                        method: 'POST',
                        body: formData
                    });
                    const data = await res.json();
                    
                    if (data.success) {
                        await Swal.fire('สำเร็จ!', data.message, 'success');
                        window.location.href = './';
                    } else {
                        Swal.fire('ผิดพลาด!', data.message, 'error');
                    }
                } catch (err) {
                    Swal.fire('ผิดพลาด!', 'ไม่สามารถเชื่อมต่อกับเซิร์ฟเวอร์ได้', 'error');
                }
            }
        }
    </script>
</body>
</html>

<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สร้างบัตรแนะนำตัวน้องใหม่ | DIGIT.CRRU</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="assets/js/html2canvas-pro.min.js"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700;800&family=Outfit:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Prompt', sans-serif; }
        .gradient-bg { background: linear-gradient(135deg, #1e3a8a 0%, #3730a3 40%, #6d28d9 70%, #7c3aed 100%); }
        .card-shine { background: linear-gradient(135deg, rgba(255,255,255,0.15) 0%, rgba(255,255,255,0.05) 100%); }
    </style>
</head>
<body class="min-h-screen bg-slate-50 flex flex-col items-center p-4 sm:py-8">
    <?php
    $compliments = [
        "น่ารักฝุดๆ ไปเลย! 💖", "รอยยิ้มละลายใจมาก 😊", "เฟรชชี่คนนี้น่ารักจัง",
        "สดใสกว่าพระอาทิตย์ก็คนนี้แหละ ☀️", "ออร่าความน่ารักกระจาย ✨", "สวยหล่อทะลุจอเลย!",
        "คนอะไรน่ารักไม่เกรงใจใคร", "พกความน่ารักมาเต็มกระเป๋า 🎒", "คิ้วท์ตี้เฟรชชี่ตัวท็อป 🌟",
        "หน้าตาดีแถมมีสไตล์ 😎"
    ];
    $random_compliment = $compliments[array_rand($compliments)];
    ?>
    <div class="w-full max-w-4xl mx-auto">
        <!-- Quick Navigation Header -->
        <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
            <a href="./" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-100 border border-slate-200 text-xs sm:text-sm font-semibold shadow-sm transition-colors">
                <i class="ph-bold ph-arrow-left"></i>
                <span>กลับหน้าหลัก</span>
            </a>
            <div class="flex items-center gap-2">
                <a href="student_hub.php<?= !empty($student['student_id']) ? ('?student_id=' . urlencode($student['student_id'])) : '' ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-slate-600 hover:text-indigo-600 border border-slate-200 text-xs sm:text-sm font-semibold shadow-sm transition-colors">
                    <i class="ph-bold ph-squares-four"></i>
                    <span>ศูนย์บริการนักศึกษา</span>
                </a>
                <a href="shirt_order.php<?= !empty($student['student_id']) ? ('?student_id=' . urlencode($student['student_id'])) : '' ?>" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white text-slate-600 hover:text-blue-600 border border-slate-200 text-xs sm:text-sm font-semibold shadow-sm transition-colors">
                    <i class="ph-bold ph-t-shirt"></i>
                    <span>จองเสื้อคณะ</span>
                </a>
            </div>
        </div>

        <!-- Title -->
        <div class="text-center mb-8">
            <div class="inline-flex items-center gap-2 bg-white text-orange-600 px-4 py-2 rounded-full text-sm font-bold mb-4 shadow-sm border border-orange-100 font-mono tracking-wide">
                <i class="ph-bold ph-identification-card"></i>
                DIGIT.CRRU
            </div>
            <h1 class="text-3xl sm:text-4xl font-black text-slate-800 mb-2">สร้างบัตรแนะนำตัว</h1>
            <p class="text-slate-500 text-sm">น้องใหม่ปี 1 สร้างบัตรดิจิทัลสวยๆ เพื่อแนะนำตัวกับรุ่นพี่และอาจารย์</p>
        </div>

        <?php if (!$student && !$success): ?>
        <!-- Search Form (API-Driven) -->
        <div class="bg-white rounded-[28px] border border-slate-200 p-8 shadow-lg max-w-md mx-auto" id="search-card">
            <h2 class="text-slate-800 text-xl font-bold mb-6 text-center">ค้นหาด้วยรหัสนักศึกษา</h2>
            
            <div id="error-box" class="hidden bg-red-50 border border-red-200 text-red-600 rounded-2xl px-4 py-3 text-sm mb-4 items-center gap-2 font-medium">
                <i class="ph-bold ph-warning-circle text-lg"></i> <span id="error-msg"></span>
            </div>
            
            <form id="api-search-form">
                <div class="mb-4">
                    <label class="text-slate-600 text-sm font-semibold mb-2 block">รหัสนักศึกษา</label>
                    <input type="text" id="student_id_input" placeholder="เช่น 691413001" required
                        class="w-full px-4 py-3 rounded-2xl bg-slate-50 border border-slate-300 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 text-center text-lg font-bold tracking-wider transition-all">
                </div>
                <button type="submit" id="search-btn" class="w-full py-3 bg-gradient-to-r from-orange-400 to-orange-500 text-white rounded-2xl font-bold text-lg hover:shadow-lg hover:shadow-orange-500/30 hover:-translate-y-0.5 transition-all flex items-center justify-center">
                    <i class="ph-bold ph-magnifying-glass mr-2" id="search-icon"></i><span id="search-text">ค้นหา</span>
                </button>
            </form>
        </div>

        <script>
        document.getElementById('api-search-form').addEventListener('submit', async function(e) {
            e.preventDefault();
            const sid = document.getElementById('student_id_input').value;
            const btn = document.getElementById('search-btn');
            const icon = document.getElementById('search-icon');
            const text = document.getElementById('search-text');
            const errorBox = document.getElementById('error-box');
            
            btn.disabled = true;
            icon.className = 'ph-bold ph-spinner animate-spin mr-2';
            text.innerText = 'กำลังตรวจสอบ...';
            errorBox.classList.add('hidden');
            errorBox.classList.remove('flex');
            
            try {
                let fd = new FormData();
                fd.append('student_id', sid);
                
                const response = await fetch('api/check_student_card.php', { method: 'POST', body: fd });
                const result = await response.json();
                
                if (result.success) {
                    btn.classList.remove('from-orange-400', 'to-orange-500');
                    btn.classList.add('bg-green-500');
                    icon.className = 'ph-bold ph-check-circle mr-2';
                    text.innerText = 'พบข้อมูล: ' + result.data.first_name;
                    
                    setTimeout(() => {
                        window.location.href = 'freshman_card.php?student_id=' + encodeURIComponent(sid);
                    }, 800);
                } else {
                    errorBox.classList.remove('hidden');
                    errorBox.classList.add('flex');
                    document.getElementById('error-msg').innerText = result.message;
                    btn.disabled = false;
                    icon.className = 'ph-bold ph-magnifying-glass mr-2';
                    text.innerText = 'ค้นหา';
                }
            } catch (err) {
                errorBox.classList.remove('hidden');
                errorBox.classList.add('flex');
                document.getElementById('error-msg').innerText = 'เกิดข้อผิดพลาดในการเชื่อมต่อเซิร์ฟเวอร์';
                btn.disabled = false;
                icon.className = 'ph-bold ph-magnifying-glass mr-2';
                text.innerText = 'ค้นหา';
            }
        });
        </script>

        <?php elseif ($student && !$success): ?>
        <!-- Edit Form -->
        <div class="grid sm:grid-cols-2 gap-6">
            <!-- Form -->
            <div class="bg-white rounded-[28px] border border-slate-200 p-6 shadow-lg">
                <h2 class="text-slate-800 text-lg font-bold mb-1">กรอกข้อมูล</h2>
                <p class="text-slate-500 text-sm mb-5">สวัสดี <?= htmlspecialchars($student['first_name']) ?>! กรอกข้อมูลด้านล่างนี้ครับ</p>
                <form method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(generate_csrf_token()) ?>">
                    <input type="hidden" name="student_id" value="<?= htmlspecialchars($student['student_id']) ?>">

                    <div class="space-y-4">
                        <!-- Photo Upload -->
                        <div>
                            <label class="text-slate-700 text-sm font-semibold mb-2 block">รูปถ่ายของคุณ</label>
                            <div class="relative border-2 border-dashed border-slate-300 bg-slate-50 rounded-2xl p-4 text-center cursor-pointer hover:border-orange-500 hover:bg-orange-50/50 transition-colors group" onclick="document.getElementById('photoInput').click()">
                                <div id="photoPreview" class="mb-2">
                                    <?php if (!empty($student['profile_image']) && file_exists(dirname(__DIR__) . '/uploads/profiles/' . $student['profile_image'])): ?>
                                    <img src="<?= app_url('uploads/profiles/' . $student['profile_image']) ?>?t=<?= time() ?>" class="w-24 h-24 rounded-full object-cover mx-auto border-4 border-orange-500/50 shadow-lg group-hover:border-orange-400">
                                    <?php else: ?>
                                    <div class="w-24 h-24 rounded-full bg-white flex items-center justify-center mx-auto border-4 border-slate-200 group-hover:border-orange-400/50 shadow-sm transition-colors">
                                        <i class="ph-bold ph-camera text-slate-400 text-3xl"></i>
                                    </div>
                                    <?php endif; ?>
                                </div>
                                <p class="text-slate-500 text-xs">คลิกเพื่อเลือกรูปภาพ</p>
                                <input type="file" id="photoInput" name="photo" accept="image/*" class="hidden" onchange="previewPhoto(this)">
                            </div>
                        </div>

                        <!-- Name (read-only) -->
                        <div>
                            <label class="text-slate-700 text-sm font-semibold mb-2 block">ชื่อ-นามสกุล</label>
                            <div class="px-4 py-3 rounded-2xl bg-slate-100 border border-slate-200 text-slate-700 font-semibold">
                                <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>
                            </div>
                        </div>

                        <!-- Nickname -->
                        <div>
                            <label class="text-slate-700 text-sm font-semibold mb-2 block">ชื่อเล่น</label>
                            <input type="text" name="nickname" placeholder="ชื่อเล่นของคุณ"
                                value="<?= htmlspecialchars($student['nickname'] ?? '') ?>"
                                class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all">
                        </div>

                        <?php
                        $isCardOwner = !empty($_SESSION['admin_logged_in'])
                            || (($_SESSION['student_id'] ?? '') === $student['student_id'])
                            || (($_SESSION['portfolio_student_id'] ?? '') === $student['student_id']);
                        if (!$isCardOwner):
                        ?>
                        <div>
                            <label class="text-slate-700 text-sm font-semibold mb-2 block">ยืนยันตัวตนก่อนบันทึก *</label>
                            <input type="password" name="verify_secret" required placeholder="รหัสผ่าน Portfolio หรือเลขบัตรประชาชน (4 หลักท้าย/13 หลัก)"
                                class="w-full px-4 py-3 rounded-2xl bg-white border border-slate-300 text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-orange-500 focus:border-orange-500 transition-all">
                        </div>
                        <?php endif; ?>

                        <!-- Major (read-only) -->
                        <div>
                            <label class="text-slate-700 text-sm font-semibold mb-2 block">สาขาวิชา</label>
                            <div class="px-4 py-3 rounded-2xl bg-slate-100 border border-slate-200 text-slate-700 font-semibold">
                                <?= htmlspecialchars($student['major'] ?: 'ไม่ระบุ') ?>
                            </div>
                        </div>

                        <button type="submit" class="w-full py-3 bg-gradient-to-r from-orange-400 to-orange-500 text-white rounded-2xl font-bold text-lg hover:shadow-lg hover:shadow-orange-500/30 hover:-translate-y-0.5 transition-all mt-2">
                            <i class="ph-bold ph-identification-card mr-2"></i>สร้างบัตรแนะนำตัว
                        </button>
                    </div>
                </form>
            </div>

            <!-- Preview -->
            <div class="flex flex-col items-center justify-center">
                <p class="text-slate-400 text-sm mb-3">ตัวอย่างบัตร</p>
                <div class="relative w-64 rounded-[24px] overflow-hidden shadow-xl bg-white border border-slate-200 isolate transform transition-all hover:scale-105">
                    <div class="absolute inset-0 bg-white z-0"></div>
                    <div class="absolute -top-12 -right-12 w-32 h-32 bg-orange-100/50 blur-xl rounded-full z-0"></div>
                    
                    <div class="relative z-10 p-6 flex flex-col items-center">
                        <div class="w-full flex justify-between items-center mb-3">
                            <div class="text-orange-600 font-black tracking-widest text-[13px] drop-shadow-sm font-mono">DIGIT.</div>
                            <div class="px-2 py-0.5 bg-orange-500 rounded text-[9px] font-bold text-white uppercase tracking-wider font-mono">Freshman</div>
                        </div>
                        
                        <div class="w-24 h-24 rounded-full p-1 bg-gradient-to-b from-orange-400 to-orange-500 mb-2 shadow-sm">
                            <div class="w-full h-full rounded-full bg-white border-[3px] border-white overflow-hidden flex items-center justify-center">
                                <?php if (!empty($student['profile_image']) && file_exists(dirname(__DIR__) . '/uploads/profiles/' . $student['profile_image'])): ?>
                                <img src="<?= app_url('uploads/profiles/' . $student['profile_image']) ?>?t=<?= time() ?>" crossorigin="anonymous" class="w-full h-full object-cover">
                                <?php else: ?>
                                <i class="ph-bold ph-user text-slate-300 text-3xl"></i>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="text-orange-500 text-[9px] font-medium mb-3 tracking-wide bg-orange-50 px-3 py-1 rounded-full border border-orange-100">
                            <?= $random_compliment ?>
                        </div>
                        
                        <div class="text-center w-full">
                            <h2 class="text-[16px] font-bold text-slate-800 mb-1.5 leading-normal truncate"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h2>
                            <div class="inline-block px-4 py-1 bg-orange-100 border border-orange-200 rounded-full text-orange-600 font-bold text-[14px] mb-4 shadow-sm truncate max-w-full">
                                "<?= htmlspecialchars($student['nickname'] ?: 'ชื่อเล่น') ?>"
                            </div>
                            
                            <div class="bg-slate-50 border border-slate-100 rounded-xl p-2 w-full text-left">
                                <div class="mb-2 bg-orange-50/50 border-l-[3px] border-orange-400 rounded-r-lg p-2">
                                    <div class="text-slate-400 text-[9px] uppercase font-semibold tracking-wider mb-0.5">Major</div>
                                    <div class="text-orange-600 font-bold text-[11px] leading-normal truncate"><?= htmlspecialchars($student['major'] ?: 'สาขาวิชา') ?></div>
                                </div>
                                
                                <div class="px-2 pb-1">
                                    <div class="text-slate-400 text-[9px] uppercase font-semibold tracking-wider mb-0.5">Student ID</div>
                                    <div class="text-orange-500 font-mono font-semibold text-[11px]"><?= htmlspecialchars($student['student_id']) ?></div>
                                </div>
                            </div>
                            
                            <div class="mt-3 text-slate-400 text-[8px] font-medium text-center w-full tracking-wide">
                                ฝ่ายกิจการนักศึกษา คณะเทคโนโลยีดิจิทัล
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <?php elseif ($success): ?>
        <!-- Success: Show Digital Card -->
        <div class="text-center mb-6">
            <div class="inline-flex items-center gap-2 bg-green-50 border border-green-200 text-green-600 px-4 py-2 rounded-full text-sm font-bold mb-2 shadow-sm">
                <i class="ph-fill ph-check-circle text-lg"></i> บันทึกสำเร็จแล้ว!
            </div>
            <p class="text-slate-800 font-bold mt-2 text-lg">บัตรแนะนำตัวของคุณพร้อมแล้ว</p>
        </div>

        <div class="flex flex-col items-center gap-6">
            <!-- Digital Card (for screenshot) -->
            <div id="digitalCard" class="relative w-[340px] rounded-[32px] overflow-hidden shadow-2xl bg-white border border-slate-200 isolate">
                <div class="absolute inset-0 bg-white z-0"></div>
                <div class="absolute -top-16 -right-16 w-48 h-48 bg-orange-100/50 blur-2xl rounded-full z-0"></div>
                
                <div class="relative z-10 p-8 flex flex-col items-center">
                    <div class="w-full flex justify-between items-center mb-5">
                        <div class="text-orange-600 font-black tracking-widest text-xl drop-shadow-sm font-mono">DIGIT.</div>
                        <div class="px-3 py-1 bg-orange-500 rounded-lg text-[10px] font-bold text-white uppercase tracking-wider shadow-sm font-mono">Freshman</div>
                    </div>
                    
                    <div class="w-36 h-36 rounded-full p-1.5 bg-gradient-to-b from-orange-400 to-orange-500 mb-3 shadow-md">
                        <div class="w-full h-full rounded-full bg-white border-[4px] border-white overflow-hidden flex items-center justify-center">
                            <?php if (!empty($student['profile_image']) && file_exists(dirname(__DIR__) . '/uploads/profiles/' . $student['profile_image'])): ?>
                            <img src="<?= app_url('uploads/profiles/' . $student['profile_image']) ?>?t=<?= time() ?>" crossorigin="anonymous" class="w-full h-full object-cover">
                            <?php else: ?>
                            <span class="text-slate-300 text-5xl font-black"><?= mb_substr($student['first_name'], 0, 1, 'UTF-8') ?></span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="text-orange-500 text-[10px] font-medium mb-4 tracking-wide bg-orange-50 px-4 py-1.5 rounded-full border border-orange-100">
                        <?= $random_compliment ?>
                    </div>
                    
                    <div class="text-center w-full">
                        <h2 class="text-xl font-bold text-slate-800 mb-1.5 leading-normal truncate"><?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?></h2>
                        <?php if ($student['nickname']): ?>
                        <div class="inline-block px-6 py-1.5 bg-orange-100 border border-orange-200 rounded-full text-orange-600 font-bold text-lg mb-6 shadow-sm truncate max-w-full">
                            "<?= htmlspecialchars($student['nickname']) ?>"
                        </div>
                        <?php endif; ?>
                        
                        <div class="bg-slate-50 border border-slate-100 rounded-2xl p-3 w-full text-left">
                            <div class="mb-3 bg-orange-50/50 border-l-[4px] border-orange-400 rounded-r-xl p-3">
                                <div class="text-slate-400 text-[10px] uppercase font-semibold tracking-wider mb-0.5">Major</div>
                                <div class="text-orange-600 font-bold text-[14px] leading-normal truncate"><?= htmlspecialchars($student['major'] ?: 'ไม่ระบุสาขา') ?></div>
                            </div>
                            
                            <div class="px-3 pb-1">
                                <div class="text-slate-400 text-[10px] uppercase font-semibold tracking-wider mb-0.5">Student ID</div>
                                <div class="text-orange-500 font-mono font-semibold text-[15px]"><?= htmlspecialchars($student['student_id']) ?></div>
                            </div>
                        </div>
                        
                        <div class="mt-4 text-slate-400 text-[10px] font-medium text-center w-full tracking-wide">
                            ฝ่ายกิจการนักศึกษา คณะเทคโนโลยีดิจิทัล
                        </div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons -->
            <div class="flex gap-3 flex-wrap justify-center">
                <button type="button" onclick="downloadCard()" class="inline-flex items-center gap-2 px-6 py-3 bg-gradient-to-r from-orange-400 to-orange-500 text-white rounded-2xl font-bold shadow-lg shadow-orange-500/20 hover:shadow-xl hover:shadow-orange-500/30 hover:-translate-y-0.5 transition-all">
                    <i class="ph-bold ph-download-simple"></i> ดาวน์โหลดบัตร
                </button>
                <a href="freshman_card.php" class="inline-flex items-center gap-2 px-6 py-3 bg-white text-slate-600 rounded-2xl font-bold border border-slate-200 hover:bg-slate-50 hover:text-orange-500 transition-all shadow-sm">
                    <i class="ph-bold ph-arrow-counter-clockwise"></i> ทำใหม่
                </a>
            </div>

            <p class="text-slate-500 text-xs text-center max-w-xs mt-2">
                กดดาวน์โหลดเพื่อเซฟรูปบัตรแนะนำตัว แล้วนำไปแชร์ใน Social Media ได้เลยครับ!
            </p>
        </div>
        <?php endif; ?>
    </div>

<script>
function previewPhoto(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => {
            document.getElementById('photoPreview').innerHTML = `<img src="${e.target.result}" class="w-24 h-24 rounded-full object-cover mx-auto border-4 border-white/50">`;
        };
        reader.readAsDataURL(input.files[0]);
    }
}

function downloadCard() {
    const card = document.getElementById('digitalCard');
    html2canvas(card, {
        scale: 2, // High resolution
        backgroundColor: null,
        useCORS: true,
        allowTaint: true
    }).then(canvas => {
        const link = document.createElement('a');
        link.download = 'DIGIT_Freshman_Card.png';
        link.href = canvas.toDataURL('image/png');
        link.click();
    });
}
</script>
</body>
</html>

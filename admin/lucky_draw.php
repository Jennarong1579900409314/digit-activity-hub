<?php
require_once __DIR__ . '/../config/security.php';
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สุ่มรางวัลรวม (Global Lucky Draw) | Admin</title>
    <link rel="stylesheet" href="../assets/css/style.css?v=<?= time() ?>">
    
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script>
        if (window.tailwind) tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['Prompt', 'sans-serif'] },
                    animation: {
                        'blob': "blob 7s infinite"
                    },
                    keyframes: {
                        blob: {
                            "0%": { transform: "translate(0px, 0px) scale(1)" },
                            "33%": { transform: "translate(30px, -50px) scale(1.1)" },
                            "66%": { transform: "translate(-20px, 20px) scale(0.9)" },
                            "100%": { transform: "translate(0px, 0px) scale(1)" }
                        }
                    }
                }
            }
        }
    </script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap');
        body { background-color: #f8fafc; overflow: hidden; }
        ::-webkit-scrollbar { width: 6px; height: 6px; }
        ::-webkit-scrollbar-track { background: transparent; }
        ::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 10px; }
        ::-webkit-scrollbar-thumb:hover { background: #94a3b8; }
    </style>
    
</head>
<body class="flex h-screen text-slate-800">
    <!-- Sidebar -->
    <?php include '../includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="flex-1 flex flex-col relative w-full h-full overflow-hidden">
        <!-- Animated Background Blobs -->
        <div class="fixed top-0 left-0 w-full h-full overflow-hidden pointer-events-none z-0 bg-slate-50">
            <div class="absolute top-[-10%] left-[-10%] w-64 h-64 md:w-96 md:h-96 bg-orange-500/10 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob"></div>
            <div class="absolute top-[20%] right-[-10%] w-64 h-64 md:w-96 md:h-96 bg-slate-400/20 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob" style="animation-delay: 2s"></div>
            <div class="absolute bottom-[-10%] left-[20%] w-64 h-64 md:w-96 md:h-96 bg-orange-400/10 rounded-full mix-blend-multiply filter blur-3xl opacity-70 animate-blob" style="animation-delay: 4s"></div>
        </div>
        
        <header class="md:hidden bg-white/80 backdrop-blur-md border-b border-slate-200 text-slate-800 p-3 sm:p-4 flex justify-between items-center z-20 shadow-sm relative">
            <div class="flex items-center">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl hover:bg-slate-200 transition-colors mr-3">
                    <i class="ph-light ph-list text-xl"></i>
                </button>
                <h1 class="text-lg sm:text-xl font-light text-slate-800 tracking-wider">DIGIT.ADMIN</h1>
            </div>
            <a href="logout.php" class="p-2 bg-red-50 text-red-500 rounded-xl hover:bg-red-100 transition-colors"><i class="ph-light ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-x-hidden overflow-y-auto p-4 sm:p-6 md:p-8 z-10 flex flex-col relative min-h-0">
            <div class="w-full max-w-sm sm:max-w-xl md:max-w-2xl lg:max-w-3xl mx-auto my-auto bg-white shadow-[0_20px_50px_rgba(0,0,0,0.05)] rounded-[2rem] sm:rounded-[2.5rem] md:rounded-[3rem] p-6 sm:p-8 md:p-10 lg:p-12 text-center relative border border-slate-100 transition-all duration-300 flex-shrink-0">
                
                <!-- Glowing Decoration -->
                
                

                <div class="inline-flex items-center justify-center w-16 h-16 sm:w-20 sm:h-20 md:w-24 md:h-24 rounded-2xl md:rounded-3xl bg-orange-50 text-orange-500 border border-orange-100 mb-4 sm:mb-6 shadow-sm relative z-20">
                    <i class="ph-light ph-gift text-3xl sm:text-4xl md:text-5xl"></i>
                </div>
                
                <h1 class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-light text-slate-800 mb-3 sm:mb-4 tracking-tight relative z-20 flex flex-wrap items-center justify-center gap-2">
                    สุ่มรางวัลรวม <span class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl">🎁</span>
                </h1>
                <p class="text-slate-500 text-sm sm:text-base md:text-lg font-light mb-5 sm:mb-6 md:mb-8 max-w-xs sm:max-w-md md:max-w-xl mx-auto leading-relaxed relative z-20 px-2 sm:px-4">
                    ค้นหาผู้โชคดีจากนักศึกษาที่เข้าร่วมกิจกรรมอย่างสม่ำเสมอ<br class="hidden sm:block">
                    คุณสามารถกำหนดเกณฑ์และชั้นปีที่ต้องการสุ่มได้ที่นี่
                </p>

                <div class="bg-slate-50 border border-slate-100 rounded-xl sm:rounded-2xl p-5 sm:p-6 mb-6 sm:mb-8 max-w-[100%] sm:max-w-sm md:max-w-md mx-auto relative z-20">
                    <label class="block text-slate-600 font-light text-sm sm:text-base mb-2 sm:mb-3 text-left">จำนวนกิจกรรมที่ต้องเข้าร่วมขั้นต่ำ:</label>
                    <div class="flex items-center gap-3 sm:gap-4 mb-4 sm:mb-6">
                        <input type="number" id="min-count" value="1" min="1" class="w-24 px-3 sm:px-4 py-2.5 sm:py-3 rounded-lg sm:rounded-xl border border-slate-200 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 outline-none transition-all font-light text-slate-800 text-base sm:text-lg text-center bg-white shadow-sm">
                        <span class="text-slate-500 font-light text-sm sm:text-base">ครั้งขึ้นไป</span>
                    </div>

                    <label class="block text-slate-600 font-light text-sm sm:text-base mb-2 sm:mb-3 text-left">ชั้นปี (รหัสนักศึกษา):</label>
                    <div class="relative">
                        <select id="year-level" class="w-full pl-4 pr-10 py-2.5 sm:py-3 rounded-lg sm:rounded-xl border border-slate-200 focus:border-orange-400 focus:ring-4 focus:ring-orange-500/10 outline-none transition-all font-light text-slate-800 text-base sm:text-lg text-left bg-white appearance-none cursor-pointer shadow-sm">
                            <option value="all">ทุกชั้นปี</option>
                            <option value="1">ชั้นปีที่ 1</option>
                            <option value="2">ชั้นปีที่ 2</option>
                            <option value="3">ชั้นปีที่ 3</option>
                            <option value="4">ชั้นปีที่ 4 ขึ้นไป</option>
                            <option value="4t">ชั้นปีที่ 4 ขึ้นไป (เทียบโอน)</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-4 text-slate-400">
                            <i class="ph-light ph-caret-down text-lg sm:text-xl"></i>
                        </div>
                    </div>
                </div>

                <button type="button" onclick="startGlobalLuckyDraw()" id="btn-draw" class="group relative px-6 sm:px-8 md:px-10 py-3 sm:py-4 md:py-5 bg-orange-500 text-white font-light text-lg sm:text-xl md:text-2xl rounded-xl sm:rounded-2xl shadow-lg shadow-orange-500/20 hover:bg-orange-600 hover:-translate-y-1 hover:shadow-orange-500/40 transition-all overflow-hidden w-full max-w-[100%] sm:max-w-sm md:max-w-md mx-auto z-20">
                    <span class="relative flex items-center justify-center gap-2 sm:gap-3">
                        <i class="ph-light ph-magic-wand text-xl sm:text-2xl md:text-3xl group-hover:animate-bounce"></i>
                        เริ่มสุ่มผู้โชคดี!
                    </span>
                </button>
            </div>
        </main>
    </div>

    <script>
        const API_URL = '../api/index.php';
        let currentWinners = [];

        function resolveLuckyDrawAvatarIndex(student) {
            const parsed = Number.parseInt(student?.avatar_index, 10);
            if (Number.isInteger(parsed) && parsed >= 0) return parsed;
            const source = String(student?.student_id || '');
            let hash = 0;
            for (let i = 0; i < source.length; i++) { hash = ((hash << 5) - hash) + source.charCodeAt(i); hash |= 0; }
            const variants = window.AvatarGenerator?.getVariantsCount?.() || 140;
            return Math.abs(hash) % variants;
        }

        async function startGlobalLuckyDraw() {
            const minCount = document.getElementById('min-count').value;
            const btnDraw = document.getElementById('btn-draw');
            
            btnDraw.disabled = true;
            btnDraw.innerHTML = '<span class="relative flex items-center justify-center gap-2 sm:gap-3"><i class="ph-light ph-spinner animate-spin text-xl sm:text-2xl md:text-3xl"></i> กำลังเตรียมข้อมูล...</span>';

            try {
                const yearLevel = document.getElementById('year-level').value || 'all';
                const fd = new FormData();
                fd.append('action', 'getEligibleLuckyDrawStudents');
                fd.append('min_count', minCount);
                fd.append('year_level', yearLevel);
                
                const csrfMeta = document.querySelector('meta[name="csrf-token"]');
                if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();

                if (!result.success) {
                    Swal.fire('ข้อผิดพลาด', result.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล', 'error');
                    resetBtn();
                    return;
                }

                const students = result.data || [];
                if (!students || students.length === 0) {
                    Swal.fire({
                        title: 'ไม่มีข้อมูล',
                        text: `ไม่พบนักศึกษาที่เข้าร่วมกิจกรรมครบ ${minCount} ครั้งขึ้นไป`,
                        icon: 'warning',
                        confirmButtonColor: '#9333ea'
                    });
                    resetBtn();
                    return;
                }

                if (students.length < 3) {
                    Swal.fire({
                        title: 'จำนวนผู้ผ่านเกณฑ์ไม่พอ',
                        text: `พบผู้ที่เข้าร่วมกิจกรรมครบ ${minCount} ครั้งขึ้นไปเพียง ${students.length} คน ต้องมีอย่างน้อย 3 คน`,
                        icon: 'warning',
                        confirmButtonColor: '#f97316'
                    });
                    resetBtn();
                    return;
                }

                let counter = 0;
                const maxSpins = 35;
                
                Swal.fire({
                    title: '<span class="font-light">กำลังสุ่ม...</span>',
                    html: `<div class="text-3xl md:text-4xl font-light text-slate-400 my-4" id="random-id">---</div>
                           <div class="text-lg md:text-xl text-slate-500 font-light" id="random-name">---</div>
                           <div class="text-xs md:text-sm text-purple-500 font-light mt-2" id="random-count"></div>`,
                    showConfirmButton: false,
                    allowOutsideClick: false,
                    icon: 'question',
                    backdrop: `rgba(0,0,0,0.8)`,
                    customClass: { popup: 'rounded-2xl md:rounded-[2rem] w-[90%] max-w-md' }
                });

                const interval = setInterval(() => {
                    const randomIndex = Math.floor(Math.random() * students.length);
                    const randomPerson = students[randomIndex];
                    
                    const avatarHtml = AvatarGenerator.renderStudentAvatar(randomPerson.student_id, 80);
                    document.getElementById('random-id').innerText = randomPerson.student_id;
                    document.getElementById('random-name').innerHTML = `<div class="flex justify-center mb-4 scale-75 md:scale-100">${avatarHtml}</div>${randomPerson.first_name} ${randomPerson.last_name}`;
                    document.getElementById('random-count').innerText = `(เข้าร่วม ${randomPerson.activity_count} ครั้ง)`;

                    counter++;
                    if (counter >= maxSpins) {
                        clearInterval(interval);
                        
                        const shuffled = [...students].sort(() => 0.5 - Math.random());
                        const winners = shuffled.slice(0, 3);

                        let winnersHtml = '<div class="grid grid-cols-1 md:grid-cols-3 gap-6 md:gap-4 lg:gap-6 mt-8 md:mt-10">';
                        const medals = ['🥇', '🥈', '🥉'];
                        
                        winners.forEach((winner, index) => {
                            winnersHtml += `
                                <div class="bg-white rounded-2xl md:rounded-3xl p-5 md:p-6 border border-slate-100 flex flex-col items-center shadow-sm hover:shadow-md relative transform hover:-translate-y-1 hover:scale-[1.02] transition-all duration-300">
                                    <div class="absolute -top-6 md:-top-8 text-5xl md:text-6xl filter drop-shadow-sm z-20 leading-none">${medals[index] || ''}</div>
                                    <div class="relative z-10 flex flex-col items-center w-full mt-3 md:mt-4">
                                        <div class="mb-2 scale-90 md:scale-100">
                                            ${AvatarGenerator.renderStudentAvatar(winner.student_id, 100)}
                                        </div>
                                        <div class="text-xl md:text-2xl lg:text-3xl font-light text-red-500 mb-1 md:mb-2 tracking-wide md:tracking-widest break-all leading-normal pt-2">${winner.student_id}</div>
                                        <div class="text-sm md:text-base lg:text-lg font-light text-slate-700 text-center leading-normal line-clamp-2 min-h-[2.5rem] md:min-h-[3rem] pt-1">${winner.first_name} ${winner.last_name}</div>
                                        <div class="text-[10px] md:text-xs text-slate-500 mt-2 font-light bg-slate-50 border border-slate-100 px-3 py-1 md:py-1.5 rounded-full line-clamp-1 w-full text-center leading-normal">${winner.major || '-'}</div>
                                        <div class="inline-flex items-center justify-center gap-1.5 bg-orange-50 text-orange-600 border border-orange-100 px-3 md:px-5 py-2 md:py-2.5 rounded-full text-xs md:text-sm font-light mt-4 md:mt-5 w-full leading-normal">
                                            <i class="ph-light ph-star text-yellow-500"></i>
                                            เข้าร่วม ${winner.activity_count} ครั้ง
                                        </div>
                                    </div>
                                </div>
                            `;
                        });
                        winnersHtml += '</div>';
                        
                        setTimeout(async () => {
                            const saved = await saveWinners(winners, minCount);
                            if (!saved) { resetBtn(); return; }

                            Swal.fire({
                                title: '<span class="text-2xl sm:text-3xl md:text-4xl lg:text-5xl font-light text-slate-800 drop-shadow-sm block mt-2 md:mt-4 leading-normal py-2">🎉 ขอแสดงความยินดี! 🎉</span>',
                                html: `<div class="text-slate-500 mb-4 md:mb-8 font-light text-sm sm:text-base md:text-lg mt-1 md:mt-2 leading-normal">นี่คือรายชื่อผู้โชคดีที่เข้าร่วมกิจกรรมอย่างสม่ำเสมอ</div>` + winnersHtml,
                                confirmButtonText: '<i class="ph-light ph-thumbs-up mr-2"></i> ยอดเยี่ยม!',
                                backdrop: 'rgba(15, 23, 42, 0.78)',
                                width: window.innerWidth < 768 ? '95%' : (window.innerWidth < 1024 ? '90%' : '1100px'),
                                customClass: {
                                    popup: 'rounded-[1.5rem] sm:rounded-[2rem] md:rounded-[3rem] p-4 sm:p-6 md:p-10 shadow-2xl border border-slate-100 bg-white/95 backdrop-blur-xl',
                                    confirmButton: 'bg-orange-500 text-white font-light py-2.5 sm:py-3 md:py-4 px-6 sm:px-8 md:px-12 rounded-xl sm:rounded-2xl mt-6 sm:mt-8 md:mt-10 shadow-lg shadow-orange-500/20 transition-all text-base sm:text-lg md:text-xl hover:bg-orange-600 hover:shadow-orange-500/40 hover:scale-105 leading-normal'
                                },
                                buttonsStyling: false
                            });
                            resetBtn();
                        }, 200);
                    }
                }, 80);

            } catch (e) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้', 'error');
                resetBtn();
            }
        }

        async function saveWinners(winners, minCount) {
            const fd = new FormData();
            fd.append('action', 'saveLuckyDrawWinners');
            fd.append('winners', winners.map(w => w.student_id).join(','));
            fd.append('note', `สุ่มรางวัลรวม - เข้าร่วมอย่างน้อย ${minCount} กิจกรรม`);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const result = await res.json();
                if (!result.success) {
                    Swal.fire('ข้อผิดพลาด', result.message || 'บันทึกประวัติผู้โชคดีไม่สำเร็จ', 'error');
                    return false;
                }
                return true;
            } catch (e) {
                Swal.fire('ข้อผิดพลาด', 'ไม่สามารถบันทึกประวัติผู้โชคดีได้', 'error');
                return false;
            }
        }

        function resetBtn() {
            const btnDraw = document.getElementById('btn-draw');
            btnDraw.disabled = false;
            btnDraw.innerHTML = `
                <span class="relative flex items-center justify-center gap-2 sm:gap-3">
                    <i class="ph-light ph-magic-wand text-xl sm:text-2xl md:text-3xl group-hover:animate-bounce"></i>
                    เริ่มสุ่มผู้โชคดี!
                </span>
            `;
        }
    </script>
    <script src="../assets/js/avatarGenerator.js?v=<?= time() ?>"></script>
    
</body>
</html>

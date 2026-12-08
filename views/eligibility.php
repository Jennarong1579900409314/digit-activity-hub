<?php
// Ensure this is included from eligibility.php
if (!defined('APP_URL') && !isset($pdo)) {
    die('Direct access not permitted');
}

include 'includes/header.php';
include 'includes/navbar.php';

$reqs = get_combined_activity_requirements('');
$mandatory_list = $reqs['mandatory_list'];
$elective_list = $reqs['elective_list'];
$defaultSid = trim($_GET['student_id'] ?? $_GET['sid'] ?? $_SESSION['portfolio_student_id'] ?? $_SESSION['student_id'] ?? '');
?>

<div class="min-h-[calc(100vh-80px)] lp-canvas bg-[#fafafa] dark:bg-slate-950 pt-5 sm:pt-8 md:pt-10 pb-28 md:pb-14 font-sans selection:bg-indigo-600 selection:text-white relative">
    <div class="elig-shell mx-auto">
        
        <!-- Header -->
        <div class="mb-8 sm:mb-10 text-center fade-in">
            <div class="inline-flex items-center justify-center w-14 h-14 sm:w-16 sm:h-16 rounded-2xl bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 mb-4 sm:mb-5 shadow-sm border border-indigo-200 dark:border-indigo-800">
                <i class="ph-fill ph-book-open-text text-3xl"></i>
            </div>
            
            <h1 class="text-2xl sm:text-4xl lg:text-5xl font-bold text-slate-900 dark:text-white tracking-tight mb-4 leading-tight">
                เกณฑ์คุณสมบัติก่อนออกฝึกงาน<br class="hidden sm:block">
                <span class="text-indigo-600 dark:text-indigo-400">คณะเทคโนโลยีดิจิทัล</span>
            </h1>
            
            <div class="w-full bg-white dark:bg-slate-900 rounded-2xl sm:rounded-3xl p-4 sm:p-6 lg:p-8 shadow-sm border border-slate-200 dark:border-slate-800 text-left relative overflow-hidden mb-6">
                <div class="relative z-10 elig-programs-grid">
                    <div class="flex items-start gap-3.5 sm:gap-4 p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/80 hover:border-indigo-400 dark:hover:border-indigo-600 transition-all border border-slate-200 dark:border-slate-700 group relative overflow-hidden">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 shrink-0 bg-indigo-50 dark:bg-indigo-950 text-indigo-600 dark:text-indigo-400 rounded-xl flex items-center justify-center text-2xl sm:text-3xl border border-indigo-200 dark:border-indigo-800"><i class="ph-fill ph-books"></i></div>
                        <div class="z-10 relative">
                            <h3 class="font-bold text-slate-800 dark:text-white text-base sm:text-lg mb-1.5 leading-tight">หลักสูตร 4 ปี</h3>
                            <p class="text-slate-600 dark:text-slate-300 text-xs sm:text-sm leading-relaxed">
                                ต้องเข้าร่วมกิจกรรมสะสมรวม
                                <span class="font-semibold text-indigo-700 dark:text-indigo-300 bg-indigo-100 dark:bg-indigo-950 px-2.5 py-0.5 rounded-md mx-1 border border-indigo-200 dark:border-indigo-800 inline-block">ไม่น้อยกว่า 41 กิจกรรม</span> 
                                ภายในภาคเรียนก่อนที่จะเข้ารับการฝึกประสบการณ์วิชาชีพ
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5 sm:gap-4 p-4 sm:p-5 rounded-2xl bg-slate-50 dark:bg-slate-800/80 hover:border-amber-400 dark:hover:border-amber-600 transition-all border border-slate-200 dark:border-slate-700 group relative overflow-hidden">
                        <div class="w-11 h-11 sm:w-12 sm:h-12 shrink-0 bg-amber-50 dark:bg-amber-950 text-amber-600 dark:text-amber-400 rounded-xl flex items-center justify-center text-2xl sm:text-3xl border border-amber-200 dark:border-amber-800"><i class="ph-fill ph-student"></i></div>
                        <div class="z-10 relative">
                            <h3 class="font-bold text-slate-800 dark:text-white text-base sm:text-lg mb-1.5 leading-tight">หลักสูตร 4 ปี เทียบโอน</h3>
                            <p class="text-slate-600 dark:text-slate-300 text-xs sm:text-sm leading-relaxed">
                                ต้องเข้าร่วมกิจกรรมสะสมรวม
                                <span class="font-semibold text-amber-700 dark:text-amber-300 bg-amber-100 dark:bg-amber-950 px-2.5 py-0.5 rounded-md mx-1 border border-amber-200 dark:border-amber-800 inline-block">ไม่น้อยกว่า 18 กิจกรรม</span> 
                                ภายในภาคเรียนก่อนที่จะเข้ารับการฝึกประสบการณ์วิชาชีพ
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Search Box -->
        <div class="mb-10 w-full max-w-2xl mx-auto fade-in" style="animation-delay: 0.1s;">
            <div class="relative">
                <div class="absolute left-1.5 top-1.5 bottom-1.5 w-10 sm:left-2 sm:top-2 sm:bottom-2 sm:w-12 bg-indigo-50 dark:bg-indigo-950 rounded-full flex items-center justify-center text-indigo-600 dark:text-indigo-400"><i class="ph-bold ph-magnifying-glass text-lg sm:text-xl"></i></div>
                <input type="text" id="eligibility-search-input" value="<?= htmlspecialchars($defaultSid) ?>" placeholder="ค้นหารหัสนักศึกษา..." class="w-full pl-[56px] pr-4 sm:pl-16 sm:pr-6 py-3 sm:py-4 bg-white dark:bg-slate-900 border-2 border-slate-200 dark:border-slate-700 rounded-full focus:outline-none focus:border-indigo-500 transition-all text-base sm:text-lg font-medium shadow-sm text-slate-800 dark:text-white placeholder-slate-400 text-center">
            </div>
            <div id="eligibility-search-msg" class="mt-3 text-center text-sm font-light text-slate-500 dark:text-slate-400"></div>
        </div>

        <!-- Lists by Year Level -->
        <div class="space-y-8 sm:space-y-12 lg:space-y-16 fade-in" style="animation-delay: 0.2s;">
            <?php for($y = 1; $y <= 3; $y++): 
                $y_req = get_activity_requirements($y);
            ?>
            <div id="year-box-<?= $y ?>" class="year-box elig-year-card bg-white/50 dark:bg-slate-800/50 rounded-2xl sm:rounded-[32px] border border-slate-200/80 dark:border-slate-700/80 shadow-sm relative overflow-hidden">
                <div class="absolute -right-6 -bottom-8 sm:-right-10 sm:-bottom-10 opacity-5 text-[110px] sm:text-[160px] lg:text-[200px] font-light pointer-events-none text-indigo-500">
                    <?= $y ?>
                </div>
                
                <div class="flex items-center gap-3.5 sm:gap-4 mb-6 sm:mb-8 relative z-10">
                    <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-indigo-600 dark:bg-indigo-500 text-white flex items-center justify-center font-light text-xl sm:text-2xl shadow-lg shadow-indigo-200 dark:shadow-indigo-900/50 shrink-0">
                        <?= $y ?>
                    </div>
                    <div class="min-w-0">
                        <h2 class="text-2xl sm:text-3xl font-light text-slate-800 dark:text-white tracking-tight">ชั้นปีที่ <?= $y ?></h2>
                        <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-light">บังคับ <?= $y_req['mandatory_count'] ?> กิจกรรม • ทางเลือก <?= $y_req['elective_count'] ?> กิจกรรม</p>
                    </div>
                </div>

                <div class="elig-year-split relative z-10">
                    <!-- Mandatory -->
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="ph-bold ph-target text-indigo-600 dark:text-indigo-400 text-lg"></i>
                            <h3 class="text-lg font-light text-slate-700 dark:text-slate-300">กิจกรรมบังคับ</h3>
                        </div>
                        <div class="space-y-3">
                            <?php foreach($y_req['mandatory_list'] as $index => $act_name): ?>
                            <div class="bg-white dark:bg-slate-800 p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-[0_2px_10px_-3px_rgba(0,0,0,0.02)] flex items-start gap-3 sm:gap-4 activity-card hover:-translate-y-0.5 hover:shadow-md hover:border-indigo-300 dark:hover:border-indigo-500/50 transition-all group">
                                <div class="w-8 h-8 rounded-lg bg-indigo-50 dark:bg-indigo-900/30 border border-indigo-100 dark:border-indigo-800 flex items-center justify-center shrink-0 font-light text-indigo-600 dark:text-indigo-400">
                                    <?= $index + 1 ?>
                                </div>
                                <div class="pt-1 font-light text-slate-700 dark:text-slate-200 text-sm sm:text-base group-hover:text-indigo-600 dark:group-hover:text-indigo-400 transition-colors min-w-0 break-words">
                                    <?= htmlspecialchars($act_name) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Elective -->
                    <div class="min-w-0">
                        <div class="flex items-center gap-2 mb-4">
                            <i class="ph-bold ph-star text-fuchsia-600 dark:text-fuchsia-400 text-lg"></i>
                            <h3 class="text-lg font-light text-slate-700 dark:text-slate-300">กิจกรรมทางเลือก</h3>
                        </div>
                        <div class="elig-elective-grid" id="elective-container-<?= $y ?>">
                            <?php foreach($y_req['elective_list'] as $index => $act_name): ?>
                            <div class="elective-item-<?= $y ?> bg-white dark:bg-slate-800 p-3.5 sm:p-4 rounded-2xl border border-slate-200 dark:border-slate-700 shadow-[0_2px_10px_-3px_rgba(0,0,0,0.02)] flex items-start gap-3 sm:gap-4 activity-card hover:-translate-y-0.5 hover:shadow-md hover:border-fuchsia-300 dark:hover:border-fuchsia-500/50 transition-all group" data-index="<?= $index ?>">
                                <div class="w-8 h-8 rounded-lg bg-fuchsia-50 dark:bg-fuchsia-900/30 border border-fuchsia-100 dark:border-fuchsia-800 flex items-center justify-center shrink-0 font-light text-fuchsia-600 dark:text-fuchsia-400">
                                    <?= $index + 1 ?>
                                </div>
                                <div class="pt-1 font-light text-slate-600 dark:text-slate-300 text-sm leading-snug group-hover:text-fuchsia-600 dark:group-hover:text-fuchsia-400 transition-colors min-w-0 break-words">
                                    <?= htmlspecialchars($act_name) ?>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <?php if (count($y_req['elective_list']) > 7): ?>
                        <div class="mt-6 flex flex-row justify-between items-center bg-white dark:bg-slate-800/80 p-1.5 sm:p-2 rounded-full border border-slate-200 dark:border-slate-700/80 shadow-[0_4px_15px_-3px_rgba(0,0,0,0.05)] w-full max-w-[320px] mx-auto">
                            <button onclick="changeElectivePage(<?= $y ?>, -1)" id="btn-prev-<?= $y ?>" class="px-3 sm:px-4 py-2 bg-slate-50 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-full shadow-sm border border-slate-200/60 dark:border-slate-600 text-[13px] sm:text-sm font-light hover:bg-fuchsia-50 hover:text-fuchsia-600 hover:border-fuchsia-200 dark:hover:bg-fuchsia-900/30 dark:hover:text-fuchsia-400 transition-all disabled:opacity-40 disabled:hover:bg-slate-50 disabled:cursor-not-allowed flex items-center group">
                                <i class="ph-bold ph-caret-left mr-1.5 group-hover:-translate-x-0.5 transition-transform"></i> ก่อนหน้า
                            </button>
                            <span class="text-[13px] sm:text-sm font-light text-slate-500 dark:text-slate-400 px-2" id="page-info-<?= $y ?>">หน้า 1</span>
                            <button onclick="changeElectivePage(<?= $y ?>, 1)" id="btn-next-<?= $y ?>" class="px-3 sm:px-4 py-2 bg-slate-50 dark:bg-slate-700 text-slate-600 dark:text-slate-300 rounded-full shadow-sm border border-slate-200/60 dark:border-slate-600 text-[13px] sm:text-sm font-light hover:bg-fuchsia-50 hover:text-fuchsia-600 hover:border-fuchsia-200 dark:hover:bg-fuchsia-900/30 dark:hover:text-fuchsia-400 transition-all disabled:opacity-40 disabled:hover:bg-slate-50 disabled:cursor-not-allowed flex items-center group">
                                ถัดไป <i class="ph-bold ph-caret-right ml-1.5 group-hover:translate-x-0.5 transition-transform"></i>
                            </button>
                        </div>
                        <script>
                            if (typeof electivePages === 'undefined') {
                                var electivePages = {};
                            }
                            electivePages[<?= $y ?>] = {
                                currentPage: 1,
                                totalItems: <?= count($y_req['elective_list']) ?>,
                                itemsPerPage: 7,
                                totalPages: Math.ceil(<?= count($y_req['elective_list']) ?> / 7)
                            };
                        </script>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

        <?php endfor; ?>
        </div>
    </div>
</div>

<style>
.fade-in { animation: fadeIn 0.5s ease-out forwards; opacity: 0; }
@keyframes fadeIn { from { opacity: 0; transform: translateY(10px); } to { opacity: 1; transform: translateY(0); } }

/* 5-Tier Responsive Architecture: Mobile -> Tablet -> Notebook -> Desktop -> Large Display */
.elig-shell {
    width: 100%;
    max-width: 100%;
    padding-left: 14px;
    padding-right: 14px;
}
.elig-programs-grid,
.elig-year-split,
.elig-elective-grid,
.elig-other-grid {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    gap: 14px;
}
.elig-year-card {
    padding: 18px;
}
.elig-summary-flex {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 20px;
}
.elig-summary-text {
    text-align: center;
    width: 100%;
}

/* Tablet (640px - 1023px) */
@media (min-width: 640px) {
    .elig-shell { padding-left: 24px; padding-right: 24px; }
    .elig-year-card { padding: 28px; }
    .elig-elective-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
}
@media (min-width: 768px) {
    .elig-programs-grid,
    .elig-other-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 16px; }
}

/* Notebook (1024px - 1279px) */
@media (min-width: 1024px) {
    .elig-shell { max-width: 1180px; padding-left: 28px; padding-right: 28px; }
    .elig-year-card { padding: 34px; }
    .elig-year-split { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 28px; align-items: start; }
    .elig-elective-grid { grid-template-columns: minmax(0, 1fr); }
    .elig-summary-flex { flex-direction: row; gap: 28px; }
    .elig-summary-text { text-align: left; width: auto; flex: 1; }
}

/* Desktop (1280px - 1535px) */
@media (min-width: 1280px) {
    .elig-shell { max-width: 1420px; padding-left: 36px; padding-right: 36px; }
    .elig-year-card { padding: 40px; }
    .elig-year-split { gap: 32px; }
}

/* Large Display & Ultrawide (>= 1536px) */
@media (min-width: 1536px) {
    .elig-shell { max-width: 1680px; padding-left: 44px; padding-right: 44px; }
    .elig-year-split { grid-template-columns: 1fr 1.25fr; gap: 36px; }
    .elig-elective-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 12px; }
    .elig-other-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 16px; }
}
</style>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.getElementById('eligibility-search-input');
    const msgContainer = document.getElementById('eligibility-search-msg');
    const cards = document.querySelectorAll('.activity-card');

    cards.forEach(card => {
        const iconBox = card.querySelector('div.rounded-lg');
        if(iconBox) {
            iconBox.dataset.origText = iconBox.innerHTML;
        }
    });

    function resetCardStyle(card) {
        card.classList.remove('bg-emerald-50', 'dark:bg-emerald-900/30', 'border-emerald-200', 'dark:border-emerald-800');
        card.classList.add('bg-white', 'dark:bg-slate-800', 'border-slate-200', 'dark:border-slate-700');
        const iconBox = card.querySelector('div.rounded-lg');
        if(iconBox && iconBox.dataset.origClass) {
            iconBox.className = iconBox.dataset.origClass;
            if (!iconBox.dataset.origText) iconBox.dataset.origText = iconBox.innerHTML;
            iconBox.innerHTML = iconBox.dataset.origText;
        } else if (iconBox && !iconBox.dataset.origText) {
             iconBox.dataset.origText = iconBox.innerHTML;
        }
    }

    async function executeEligibilityLookup(term, autoScroll = false) {
        const existingSummary = document.getElementById('eligibility-summary-box');
        if(existingSummary) { existingSummary.remove(); }
        const existingOtherBox = document.getElementById('eligibility-other-box');
        if(existingOtherBox) { existingOtherBox.remove(); }

        if (!term) {
            if (msgContainer) msgContainer.innerHTML = '';
            for(let y=1; y<=3; y++){
                const yb = document.getElementById("year-box-" + y);
                if(yb) yb.style.display = "block";
            }
            cards.forEach(card => {
                card.style.display = 'flex';
                resetCardStyle(card);
            });
            return;
        }

        if (!/^\d{7,15}$/.test(term)) {
            if (msgContainer) msgContainer.innerHTML = '';
            for(let y=1; y<=3; y++){
                const yb = document.getElementById("year-box-" + y);
                if(yb) yb.style.display = "block";
            }
            cards.forEach(card => {
                resetCardStyle(card);
                const text = card.textContent.toLowerCase();
                if (text.includes(term.toLowerCase())) {
                    card.style.display = 'flex';
                } else {
                    card.style.display = 'none';
                }
            });
            return;
        }

        if (msgContainer) {
            msgContainer.innerHTML = `<span class="text-indigo-600 dark:text-indigo-400 font-medium inline-flex items-center gap-1.5"><i class="ph-bold ph-spinner animate-spin"></i> กำลังตรวจสอบประวัติรหัสนักศึกษา ${term}...</span>`;
        }

        try {
            const fd = new FormData();
            fd.append('action', 'getMyActivities');
            fd.append('student_id', term);
            fd.append('csrf_token', document.querySelector('meta[name="csrf-token"]')?.content || '');
            
            const res = await fetch('api/index.php', { method: 'POST', body: fd });
            const result = await res.json();
            
            if (!result.success) {
                if (msgContainer) msgContainer.innerHTML = `<span class="text-red-500 font-medium inline-flex items-center gap-1.5"><i class="ph-bold ph-x-circle"></i> ${result.message || 'เกิดข้อผิดพลาดในการโหลดข้อมูล'}</span>`;
                cards.forEach(card => {
                    card.style.display = 'flex';
                    resetCardStyle(card);
                });
                return;
            }

            if (msgContainer) msgContainer.innerHTML = "";

            if (!result.student_info || !result.student_info.student_id) {
                if (msgContainer) msgContainer.innerHTML = `<span class="text-amber-500 font-medium inline-flex items-center gap-1.5"><i class="ph-bold ph-warning"></i> ไม่พบข้อมูลนักศึกษารหัส ${term} ในระบบ</span>`;
                cards.forEach(card => {
                    card.style.display = 'flex';
                    resetCardStyle(card);
                });
                return;
            }

            // Filter Year Boxes based on Student Program Level
            const stuYear = result.student_info.year_level || 1;
            const startYear = result.student_info.start_year || 1;
            for (let y = 1; y <= 3; y++) {
                const yBox = document.getElementById("year-box-" + y);
                if (yBox) {
                    if (y > stuYear || y < startYear) yBox.style.display = "none";
                    else yBox.style.display = "block";
                }
            }

            // Highlight logic for Joined Activities
            const allJoined = [...(result.categorized?.mandatory || []), ...(result.categorized?.elective || []), ...(result.categorized?.other || [])];
            const joinedNames = allJoined.map(a => (a.title || a.name || '').toLowerCase());

            cards.forEach(card => {
                const text = card.textContent.toLowerCase();
                const isJoined = joinedNames.some(name => text.includes(name));
                
                if (isJoined) {
                    card.classList.remove('bg-white', 'dark:bg-slate-800', 'border-slate-200', 'dark:border-slate-700');
                    card.classList.add('bg-emerald-50', 'dark:bg-emerald-900/30', 'border-emerald-200', 'dark:border-emerald-800');
                    const iconBox = card.querySelector('div.rounded-lg');
                    if(iconBox) {
                        if(!iconBox.dataset.origClass) {
                            iconBox.dataset.origClass = iconBox.className;
                        }
                        iconBox.className = 'w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0 font-light shadow-sm';
                        iconBox.innerHTML = '<i class="ph-bold ph-check"></i>';
                    }
                } else {
                    resetCardStyle(card);
                }
            });

            // Show Student Summary Box
            if (result.student_info) {
                const info = result.student_info;
                const escEl = (v) => String(v ?? '').replace(/[&<>"']/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                const fullname = (info.first_name || info.last_name) ? escEl(`${info.first_name || ''} ${info.last_name || ''}`.trim()) : 'ไม่พบชื่อ-นามสกุล';
                const major = escEl(info.major || 'ไม่ระบุสาขา');
                const safeStudentId = escEl(info.student_id || '');
                const mCount = result.categorized?.mandatory?.length || 0;
                const eCount = result.categorized?.elective?.length || 0;
                const oCount = result.categorized?.other?.length || 0;
                
                let infoHtml = `
                <div id="eligibility-summary-box" class="mb-8 sm:mb-10 w-full fade-in">
                    <div class="bg-slate-50 dark:bg-slate-900/50 rounded-3xl p-5 sm:p-8 border border-slate-200 dark:border-slate-700/50 shadow-sm elig-summary-flex">
                        <div class="w-20 h-20 rounded-[28px] bg-[#f15927] shadow-[0_10px_40px_-10px_rgba(241,89,39,0.5)] border-4 border-white dark:border-slate-800 flex items-center justify-center text-4xl sm:text-5xl text-white shrink-0 transform hover:scale-105 transition-transform rotate-3 hover:rotate-0">
                            <i class="ph-fill ph-student"></i>
                        </div>
                        <div class="elig-summary-text min-w-0">
                            <h2 class="text-xl sm:text-2xl font-bold text-slate-800 dark:text-white mb-1 break-words">${fullname}</h2>
                            <p class="text-orange-600 dark:text-orange-400 font-semibold mb-1">รหัส: ${safeStudentId}</p>
                            <p class="text-slate-500 dark:text-slate-400 font-medium text-sm sm:text-base break-words">สาขาวิชา: ${major}</p>
                        </div>
                        <div class="grid ${oCount > 0 ? 'grid-cols-3' : 'grid-cols-2'} gap-2 sm:gap-4 w-full lg:w-auto shrink-0">
                            <div class="bg-white dark:bg-slate-800/80 rounded-[20px] sm:rounded-[24px] p-2 sm:p-4 shadow-sm border border-slate-200 dark:border-slate-700/50 text-center relative overflow-hidden flex flex-col justify-between h-full">
                                <div class="absolute top-0 inset-x-0 h-1 bg-indigo-500"></div>
                                <div class="w-8 h-8 sm:w-12 sm:h-12 mx-auto bg-indigo-100 dark:bg-indigo-900/50 rounded-xl flex items-center justify-center text-indigo-700 dark:text-indigo-300 mt-1 mb-1 sm:mb-2 shadow-sm"><i class="ph-bold ph-target text-lg sm:text-2xl"></i></div>
                                <p class="text-[10px] sm:text-xs font-semibold text-indigo-500 dark:text-indigo-400 uppercase tracking-tight mb-1">กิจกรรมบังคับ</p>
                                <p class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white leading-none">${mCount}</p>
                            </div>
                            <div class="bg-white dark:bg-slate-800/80 rounded-[20px] sm:rounded-[24px] p-2 sm:p-4 shadow-sm border border-fuchsia-100 dark:border-fuchsia-800/50 text-center relative overflow-hidden flex flex-col justify-between h-full">
                                <div class="absolute top-0 inset-x-0 h-1 bg-fuchsia-500"></div>
                                <div class="w-8 h-8 sm:w-12 sm:h-12 mx-auto bg-fuchsia-100 dark:bg-fuchsia-900/50 rounded-xl flex items-center justify-center text-fuchsia-700 dark:text-fuchsia-300 mt-1 mb-1 sm:mb-2 shadow-sm"><i class="ph-bold ph-star text-lg sm:text-2xl"></i></div>
                                <p class="text-[10px] sm:text-xs font-semibold text-fuchsia-500 dark:text-fuchsia-400 uppercase tracking-tight mb-1">กิจกรรมทางเลือก</p>
                                <p class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white leading-none">${eCount}</p>
                            </div>
                            ${oCount > 0 ? `
                            <div class="bg-white dark:bg-slate-800/80 rounded-[20px] sm:rounded-[24px] p-2 sm:p-4 shadow-sm border border-slate-200 dark:border-slate-700 text-center relative overflow-hidden flex flex-col justify-between h-full">
                                <div class="absolute top-0 inset-x-0 h-1 bg-slate-500"></div>
                                <div class="w-8 h-8 sm:w-12 sm:h-12 mx-auto bg-slate-100 dark:bg-slate-800 rounded-xl flex items-center justify-center text-slate-600 dark:text-slate-400 mt-1 mb-1 sm:mb-2 shadow-sm"><i class="ph-bold ph-dots-three text-lg sm:text-2xl"></i></div>
                                <p class="text-[10px] sm:text-xs font-semibold text-slate-500 dark:text-slate-400 uppercase tracking-tight mb-1">กิจกรรมอื่นๆ</p>
                                <p class="text-2xl sm:text-3xl font-extrabold text-slate-800 dark:text-white leading-none">${oCount}</p>
                            </div>
                            ` : ''}
                        </div>
                    </div>
                    ${(result.summary && stuYear >= 3) ? `
                    <div class="${result.summary.is_passed ? 'bg-emerald-50 dark:bg-emerald-900/30 border-emerald-200 dark:border-emerald-800/50' : 'bg-amber-50 dark:bg-amber-900/30 border-amber-200 dark:border-amber-800/50'} mt-4 rounded-3xl p-5 sm:p-6 border shadow-sm flex items-center gap-5 relative overflow-hidden group">
                        ${result.summary.is_passed ? '<div class="absolute inset-y-0 left-0 w-2 bg-emerald-500"></div>' : '<div class="absolute inset-y-0 left-0 w-2 bg-amber-500"></div>'}
                        <div class="w-12 h-12 rounded-2xl ${result.summary.is_passed ? 'bg-emerald-100 text-emerald-600 dark:bg-emerald-800/50 dark:text-emerald-400' : 'bg-amber-100 text-amber-600 dark:bg-amber-800/50 dark:text-amber-400'} flex items-center justify-center text-3xl shrink-0 ml-2">
                            ${result.summary.is_passed ? '<i class="ph-bold ph-check-circle"></i>' : '<i class="ph-bold ph-warning-circle"></i>'}
                        </div>
                        <div class="flex-1">
                            <h3 class="${result.summary.is_passed ? 'text-emerald-800 dark:text-emerald-200' : 'text-amber-800 dark:text-amber-200'} text-lg sm:text-xl font-bold mb-1">${result.summary.is_passed ? 'ผ่านเกณฑ์พร้อมออกฝึกประสบการณ์วิชาชีพ' : 'ยังไม่ผ่านเกณฑ์ออกฝึกประสบการณ์วิชาชีพ'}</h3>
                            <p class="${result.summary.is_passed ? 'text-emerald-600 dark:text-emerald-400/80' : 'text-amber-700 dark:text-amber-400/80'} text-sm sm:text-base font-normal">
                                กิจกรรมบังคับ (รวมทดแทน): ${result.summary.total_mandatory_equivalent} / ${result.summary.mandatory_required} &nbsp;&bull;&nbsp; 
                                กิจกรรมทางเลือก (คงเหลือ): ${result.summary.elective_completed} / ${result.summary.elective_required}
                            </p>
                            <p class="${result.summary.is_passed ? 'text-emerald-600/70 dark:text-emerald-400/60' : 'text-amber-700/70 dark:text-amber-400/60'} text-[11px] sm:text-xs font-normal mt-1.5">
                                *หมายเหตุ: กิจกรรมทางเลือก/อื่นๆ 2 กิจกรรม สามารถใช้เทียบเท่ากิจกรรมบังคับได้ 1 กิจกรรม
                            </p>
                        </div>
                    </div>
                    ` : ''}
                </div>`;
                
                const yearsContainer = document.querySelector('#year-box-1')?.parentNode;
                if (yearsContainer) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = infoHtml;
                    yearsContainer.parentNode.insertBefore(tempDiv.firstElementChild, yearsContainer);
                }
            }

            // Display Other Activities
            if (result.categorized && result.categorized.other && result.categorized.other.length > 0) {
                let otherCardsHtml = result.categorized.other.map((act) => {
                    return `
                    <div class="bg-emerald-50 dark:bg-emerald-900/30 p-3.5 sm:p-4 rounded-2xl border border-emerald-200 dark:border-emerald-800 shadow-sm flex items-start gap-3 sm:gap-4 hover:-translate-y-0.5 hover:shadow-md transition-all group">
                        <div class="w-8 h-8 rounded-lg bg-emerald-500 text-white flex items-center justify-center shrink-0 font-medium shadow-sm">
                            <i class="ph-bold ph-check"></i>
                        </div>
                        <div class="pt-1 font-medium text-slate-700 dark:text-slate-200 text-sm sm:text-base group-hover:text-emerald-600 dark:group-hover:text-emerald-400 transition-colors min-w-0 break-words">
                            ${act.title || act.name}
                        </div>
                    </div>`;
                }).join('');

                let otherBoxHtml = `
                <div id="eligibility-other-box" class="mt-10 sm:mt-16 fade-in">
                    <div class="elig-year-card bg-white/50 dark:bg-slate-800/50 rounded-2xl sm:rounded-[32px] border border-slate-200/80 dark:border-slate-700/80 shadow-sm relative overflow-hidden">
                        <div class="flex items-center gap-3.5 sm:gap-4 mb-6 sm:mb-8 relative z-10">
                            <div class="w-12 h-12 sm:w-14 sm:h-14 rounded-2xl bg-amber-500 text-white flex items-center justify-center font-bold text-xl sm:text-2xl shadow-lg shadow-amber-200 dark:shadow-amber-900/50 shrink-0">
                                <i class="ph-bold ph-dots-three"></i>
                            </div>
                            <div class="min-w-0">
                                <h2 class="text-2xl sm:text-3xl font-bold text-slate-800 dark:text-white tracking-tight">กิจกรรมอื่นๆ</h2>
                                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 font-medium">กิจกรรมที่ไม่อยู่ในเกณฑ์บังคับหรือทางเลือกของชั้นปี</p>
                            </div>
                        </div>
                        <div class="elig-other-grid relative z-10">
                            ${otherCardsHtml}
                        </div>
                    </div>
                </div>`;

                const yearsContainer = document.querySelector('#year-box-1')?.parentNode;
                if (yearsContainer) {
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = otherBoxHtml;
                    yearsContainer.parentNode.insertBefore(tempDiv.firstElementChild, yearsContainer.nextSibling);
                }
            }

            if (autoScroll) {
                setTimeout(() => {
                    const summaryEl = document.getElementById('eligibility-summary-box');
                    if (summaryEl) {
                        summaryEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    }
                }, 100);
            }

        } catch (err) {
            if (msgContainer) msgContainer.innerHTML = `<span class="text-red-500 font-medium inline-flex items-center gap-1.5"><i class="ph-bold ph-x-circle"></i> เกิดข้อผิดพลาดในการเชื่อมต่อ</span>`;
        }
    }

    // Auto-search on page load if student_id is pre-filled from URL or session
    if (searchInput) {
        let debounceTimer;
        searchInput.addEventListener('input', (e) => {
            clearTimeout(debounceTimer);
            debounceTimer = setTimeout(() => {
                executeEligibilityLookup(e.target.value.trim(), false);
            }, 350);
        });

        const initialTerm = (searchInput.value || '').trim() || (new URLSearchParams(window.location.search)).get('student_id') || (new URLSearchParams(window.location.search)).get('sid');
        if (initialTerm && /^\d{7,15}$/.test(initialTerm)) {
            searchInput.value = initialTerm;
            executeEligibilityLookup(initialTerm, true);
        }
    }
});
</script>

<?php include 'includes/footer.php'; ?>

<script>
function changeElectivePage(year, direction) {
    if (!electivePages[year]) return;
    
    let config = electivePages[year];
    let newPage = config.currentPage + direction;
    
    if (newPage < 1 || newPage > config.totalPages) return;
    
    config.currentPage = newPage;
    
    let items = document.querySelectorAll('.elective-item-' + year);
    let startIndex = (config.currentPage - 1) * config.itemsPerPage;
    let endIndex = startIndex + config.itemsPerPage - 1;
    
    items.forEach((item, index) => {
        if (index >= startIndex && index <= endIndex) {
            item.style.display = 'flex';
        } else {
            item.style.display = 'none';
        }
    });
    
    document.getElementById('page-info-' + year).innerText = 'หน้า ' + config.currentPage + ' / ' + config.totalPages;
    document.getElementById('btn-prev-' + year).disabled = (config.currentPage === 1);
    document.getElementById('btn-next-' + year).disabled = (config.currentPage === config.totalPages);
}

document.addEventListener('DOMContentLoaded', () => {
    if (typeof electivePages !== 'undefined') {
        Object.keys(electivePages).forEach(year => {
            changeElectivePage(year, 0); // Initialize visibility
        });
    }
});
</script>

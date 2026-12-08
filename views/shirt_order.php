<?php 
require_once __DIR__ . '/../includes/thai_baht_helper.php'; 
$poloThumbImg = !empty($shirtShowcase['polo']['images']) ? $shirtShowcase['polo']['images'][0] : 'assets/images/polo_preview.svg';
$actThumbImg  = !empty($shirtShowcase['activity']['images']) ? $shirtShowcase['activity']['images'][0] : 'assets/images/activity_preview.svg';
?>
<!DOCTYPE html>
<html lang="th">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>สั่งจองเสื้อคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย|DIGIT.CRRU</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <!-- PDF Generation Engines (html2canvas-pro with OKLCH support + jsPDF) -->
    <script src="assets/js/html2canvas-pro.min.js"></script>
    <script src="assets/js/jspdf.umd.min.js"></script>
    <link
        href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700;800;900&family=Sarabun:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">
    <style>
        body {
            background-color: #f8fafc;
        }

        .solid-panel {
            background-color: #ffffff;
            border: 1px solid #e2e8f0;
            box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
            border-radius: 24px;
        }

        /* Senior Developer Apparel Studio & Size System */
        .studio-canvas {
            background-color: #0b111e;
            background-image: 
                radial-gradient(circle at 50% 25%, rgba(30, 41, 59, 0.7) 0%, rgba(11, 17, 30, 0.98) 100%),
                linear-gradient(to bottom, rgba(255,255,255,0.03) 0%, transparent 100%);
            box-shadow: inset 0 1px 0 rgba(255, 255, 255, 0.08);
        }

        .size-tile {
            transition: all 0.15s cubic-bezier(0.4, 0, 0.2, 1);
            user-select: none;
            cursor: pointer;
        }
        .size-tile:hover:not(.active-polo):not(.active-act) {
            border-color: #cbd5e1;
            background-color: #f8fafc;
            transform: translateY(-1px);
        }
        .size-tile:active {
            transform: scale(0.96);
        }
        .size-tile.active-polo {
            background-color: #ea580c !important;
            border-color: #ea580c !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            box-shadow: 0 4px 14px rgba(234, 88, 12, 0.35);
        }
        .size-tile.active-act {
            background-color: #d97706 !important;
            border-color: #d97706 !important;
            color: #ffffff !important;
            font-weight: 800 !important;
            box-shadow: 0 4px 14px rgba(217, 119, 6, 0.35);
        }

        /* Modern Scrollbar */
        .custom-scrollbar::-webkit-scrollbar {
            height: 8px;
        }

        .custom-scrollbar::-webkit-scrollbar-track {
            background: #f1f5f9;
            border-radius: 8px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 8px;
        }

        .custom-scrollbar::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>

<body class="text-slate-800 min-h-screen pb-20">

    <!-- Navbar -->
    <nav class="bg-white/80 backdrop-blur-md sticky top-0 z-40 border-b border-slate-200 shadow-sm no-print">
        <div class="max-w-4xl mx-auto px-4 h-16 flex items-center justify-between gap-3">
            <a href="./" class="flex items-center gap-3 text-slate-800 hover:opacity-80 transition-opacity">
                <i class="ph-fill ph-t-shirt text-2xl text-blue-600"></i>
                <span class="font-black text-lg tracking-tight">DIGIT<span class="text-blue-600">.</span>SHOP</span>
            </a>
            <div class="flex items-center gap-3 sm:gap-4 text-xs sm:text-sm font-medium">
                <a href="student_hub.php" class="text-slate-500 hover:text-blue-600 transition-colors hidden sm:inline">ศูนย์บริการนักศึกษา</a>
                <a href="activity.php" class="text-slate-500 hover:text-indigo-600 transition-colors hidden sm:inline">กิจกรรม</a>
                <a href="./" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition-colors">
                    <i class="ph-bold ph-arrow-left text-xs"></i>
                    <span>กลับหน้าแรก</span>
                </a>
            </div>
        </div>
    </nav>

    <?php if (!$student_id): ?>
        <!-- 1. LOGIN PAGE -->
        <div class="max-w-md mx-auto mt-16 px-4 no-print">
            <div class="text-center mb-8">
                <div
                    class="w-20 h-20 bg-blue-100 text-blue-600 rounded-full flex items-center justify-center mx-auto mb-4 text-4xl shadow-inner">
                    <i class="ph-fill ph-storefront"></i>
                </div>
                <h1 class="text-2xl font-light text-slate-600">ระบบสั่งจองเสื้อคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
                </h1>
                <p class="text-slate-500 mt-2">กรุณากรอกรหัสนักศึกษา หรือสแกนบัตรเพื่อดำเนินการ</p>
            </div>

            <?php if (!$isShirtShopOpen): ?>
                <div class="bg-red-50 text-red-600 p-4 rounded-xl border border-red-200 mb-6 flex gap-3 text-sm font-medium">
                    <i class="ph-fill ph-warning-circle text-lg shrink-0"></i>
                    ขณะนี้ระบบปิดรับการสั่งจองเสื้อใหม่แล้ว แต่คุณยังสามารถค้นหาประวัติการสั่งจองเดิมได้
                </div>
            <?php endif; ?>

            <?php if ($error): ?>
                <div class="bg-red-50 text-red-600 p-4 rounded-xl border border-red-200 mb-6 flex gap-3 text-sm font-medium">
                    <i class="ph-fill ph-warning-circle text-lg shrink-0"></i> <?= $error ?>
                </div>
            <?php endif; ?>

            <div class="glass-panel p-6 sm:p-8 relative overflow-hidden">
                <div class="absolute -top-10 -right-10 w-32 h-32 bg-blue-500/10 rounded-full blur-2xl"></div>

                <form id="api-order-search-form" class="relative z-10">
                    <div id="order-error-box"
                        class="hidden bg-red-50 text-red-600 p-4 rounded-xl border border-red-200 mb-4 items-center gap-3 text-sm font-medium">
                        <i class="ph-fill ph-warning-circle text-lg shrink-0"></i>
                        <span id="order-error-msg"></span>
                    </div>

                    <div class="mb-6">
                        <label class="block text-sm font-bold text-slate-700 mb-2">รหัสนักศึกษา</label>
                        <input type="text" id="order_search_input" required autofocus placeholder="xxxxxxxxx..."
                            class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3.5 focus:outline-none focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all text-lg font-medium text-slate-800 placeholder:text-slate-400">
                    </div>
                    <button type="submit" id="order-search-btn"
                        class="w-full bg-blue-600 hover:bg-blue-700 text-white font-bold py-3.5 rounded-xl transition-colors shadow-lg shadow-blue-600/20 flex items-center justify-center gap-2">
                        <i class="ph-bold ph-magnifying-glass" id="order-search-icon"></i> <span
                            id="order-search-text">ตรวจสอบข้อมูล</span>
                    </button>
                </form>

                <script>
                    document.getElementById('api-order-search-form').addEventListener('submit', async function (e) {
                        e.preventDefault();
                        const sid = document.getElementById('order_search_input').value;
                        const btn = document.getElementById('order-search-btn');
                        const icon = document.getElementById('order-search-icon');
                        const text = document.getElementById('order-search-text');
                        const errorBox = document.getElementById('order-error-box');

                        btn.disabled = true;
                        icon.className = 'ph-bold ph-spinner animate-spin';
                        text.innerText = 'กำลังตรวจสอบ...';
                        errorBox.classList.add('hidden');
                        errorBox.classList.remove('flex');

                        try {
                            let fd = new FormData();
                            fd.append('search_id', sid);

                            const response = await fetch('api/check_student_order.php', { method: 'POST', body: fd });
                            const result = await response.json();

                            if (result.success) {
                                btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                                btn.classList.add('bg-green-500');
                                icon.className = 'ph-bold ph-check-circle';
                                text.innerText = 'พบข้อมูล: ' + result.first_name;

                                setTimeout(() => {
                                    window.location.href = 'shirt_order.php?student_id=' + result.student_id;
                                }, 800);
                            } else {
                                errorBox.classList.remove('hidden');
                                errorBox.classList.add('flex');
                                document.getElementById('order-error-msg').innerText = result.message;
                                btn.disabled = false;
                                icon.className = 'ph-bold ph-magnifying-glass';
                                text.innerText = 'ตรวจสอบข้อมูล';
                            }
                        } catch (err) {
                            errorBox.classList.remove('hidden');
                            errorBox.classList.add('flex');
                            document.getElementById('order-error-msg').innerText = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                            btn.disabled = false;
                            icon.className = 'ph-bold ph-magnifying-glass';
                            text.innerText = 'ตรวจสอบข้อมูล';
                        }
                    });
                </script>
            </div>
        </div>

    <?php elseif (!$order && !$isShirtShopOpen): ?>
        <div class="max-w-md mx-auto mt-20 px-4 text-center no-print">
            <div
                class="w-24 h-24 bg-slate-100 text-slate-400 rounded-full flex items-center justify-center mx-auto mb-6 text-5xl">
                <i class="ph-fill ph-storefront"></i>
            </div>
            <h1 class="text-2xl font-black text-slate-900 mb-2">ปิดรับการสั่งจอง</h1>
            <p class="text-slate-500 mb-8">ขออภัย ขณะนี้ระบบปิดรับการสั่งจองเสื้อใหม่แล้ว</p>
            <a href="shirt_order.php"
                class="bg-slate-800 hover:bg-slate-900 text-white px-8 py-3 rounded-full font-bold transition-colors inline-block">กลับหน้าแรก</a>
        </div>

    <?php elseif (!$order): ?>
        <!-- 2. ORDER FORM PAGE -->
        <div class="max-w-4xl mx-auto mt-10 px-4 no-print">
            <div class="flex items-center gap-4 mb-8">
                <a href="shirt_order.php"
                    class="w-10 h-10 bg-white border border-slate-200 rounded-full flex items-center justify-center text-slate-500 hover:bg-slate-50 hover:text-slate-800 transition-colors shadow-sm"><i
                        class="ph-bold ph-arrow-left"></i></a>
                <div>
                    <h1 class="text-2xl font-black text-slate-900 leading-none mb-1">สั่งจองเสื้อคณะ</h1>
                    <p class="text-slate-500 text-sm">เลือกขนาดและจำนวนที่ต้องการ</p>
                </div>
            </div>

            <div
                class="bg-gradient-to-br from-slate-800 to-slate-900 rounded-3xl p-6 sm:p-8 shadow-xl shadow-slate-900/10 mb-8 flex items-center gap-5 sm:gap-6 text-white relative overflow-hidden border border-slate-700">
                <div
                    class="w-16 h-16 sm:w-20 sm:h-20 rounded-2xl bg-slate-700/80 border border-slate-600 flex items-center justify-center text-3xl font-black text-white shrink-0 shadow-sm relative z-10">
                    <?= mb_substr($student['first_name'], 0, 1) ?>
                </div>
                <div class="relative z-10">
                    <div class="text-slate-400 text-[10px] sm:text-xs font-bold mb-1 uppercase tracking-widest">ข้อมูลผู้จอง</div>
                    <h2 class="text-xl sm:text-3xl font-black text-white mb-2">
                        <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>
                    </h2>
                    <div class="text-slate-300 text-xs sm:text-sm flex flex-wrap items-center gap-x-3 gap-y-1 font-medium">
                        <span class="flex items-center gap-1.5"><i class="ph-fill ph-identification-card text-blue-400"></i>
                            <?= htmlspecialchars($student['student_id']) ?></span>
                        <?php if (!empty($student['major'])): ?>
                            <span class="w-1 h-1 rounded-full bg-slate-600 hidden sm:block"></span>
                            <span class="flex items-center gap-1.5"><i class="ph-fill ph-student text-emerald-400"></i>
                                <?= htmlspecialchars($student['major']) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <form method="POST" id="orderForm" class="mt-6" onsubmit="return validateForm()">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken ?? generate_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="student_id" value="<?= htmlspecialchars($student['student_id'], ENT_QUOTES, 'UTF-8') ?>">
                <!-- Profile Completion Step (if needed) -->
                <?php
                $has_valid_profile = !empty($student['program_type']) && in_array($student['program_type'], ['ภาคปกติ', 'ภาคเทียบโอน 4 ปี']) && !empty($student['major']);
                if ($has_valid_profile):
                    ?>
                    <input type="hidden" name="program_type" value="<?= htmlspecialchars($student['program_type']) ?>">
                    <input type="hidden" name="faculty" value="<?= htmlspecialchars($student['major']) ?>">
                    <div id="step2" class="">
                    <?php else: ?>
                        <div id="step1"
                            class="bg-white p-8 rounded-[2rem] shadow-sm border border-slate-200/60 relative overflow-hidden mb-8">
                            <div class="absolute -top-20 -right-20 w-40 h-40 bg-red-500/5 rounded-full blur-3xl"></div>

                            <h2 class="text-xl font-black mb-1">ข้อมูลเพิ่มเติมก่อนทำรายการ</h2>
                            <p class="text-slate-500 text-sm mb-6">กรุณาระบุข้อมูลคณะและสาขาให้ครบถ้วนเพื่อใช้ในการคัดแยกเสื้อ
                            </p>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-5 relative z-10">
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">ประเภทภาคเรียน <span
                                            class="text-red-500">*</span></label>
                                    <select name="program_type" id="program_type" required onchange="updateFaculties()"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all text-sm font-medium outline-none shadow-sm">
                                        <option value="">-- เลือกประเภท --</option>
                                        <option value="ภาคปกติ">ภาคปกติ</option>
                                        <option value="ภาคเทียบโอน 4 ปี">ภาคเทียบโอน 4 ปี</option>
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-sm font-bold text-slate-700 mb-2">คณะ/สาขา <span
                                            class="text-red-500">*</span></label>
                                    <select name="faculty" id="faculty" required
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all text-sm font-medium outline-none shadow-sm">
                                        <option value="">-- เลือกคณะ/สาขา --</option>
                                    </select>
                                </div>
                                <div id="other_faculty_wrap" class="hidden">
                                    <label class="block text-sm font-bold text-slate-700 mb-2">ระบุชื่อคณะ/หน่วยงาน <span
                                            class="text-red-500">*</span></label>
                                    <input type="text" name="other_faculty" id="other_faculty"
                                        class="w-full bg-slate-50 border border-slate-200 rounded-xl px-4 py-3 focus:ring-2 focus:ring-blue-500 focus:bg-white transition-all text-sm font-medium outline-none shadow-sm">
                                </div>
                            </div>

                            <div class="mt-8 pt-6 border-t border-slate-100 flex justify-end">
                                <button type="button" onclick="showStep2()"
                                    class="bg-slate-800 hover:bg-slate-900 text-white px-8 py-3 rounded-xl font-bold transition-colors shadow-lg shadow-slate-900/20 flex items-center gap-2 active:scale-95">ถัดไป
                                    <i class="ph-bold ph-arrow-right"></i></button>
                            </div>
                        </div>

                        <div id="step2" class="hidden">
                        <?php endif; ?>

                                                <!-- ======================================================== -->
                        <!-- 1. เสื้อโปโลคณะ: SENIOR STUDIO PRODUCT SHOWCASE           -->
                        <!-- ======================================================== -->
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 overflow-hidden mb-8 transition-all hover:shadow-md relative">
                            
                            <!-- Card Header Bar -->
                            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4 bg-white">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-11 h-11 rounded-2xl bg-orange-600 text-white flex items-center justify-center text-lg font-black shadow-md shadow-orange-600/20 shrink-0">
                                        01
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2.5">
                                            <h2 class="text-lg sm:text-xl font-black text-slate-900 leading-tight">
                                                <?= htmlspecialchars(preg_replace('/^\d+\.\s*/', '', $shirtShowcase['polo']['name'] ?? 'เสื้อโปโลคณะ (Official Polo)')) ?>
                                            </h2>
                                        </div>
                                        <p class="text-xs text-slate-500 font-medium mt-0.5">
                                            <?= htmlspecialchars($shirtShowcase['polo']['desc'] ?? 'เสื้อโปโลทางการ คณะเทคโนโลยีดิจิทัล • ผ้า Micro Dry-Tech 240gsm') ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-slate-900 text-white text-xs sm:text-sm font-black shadow-xs tracking-wide">
                                        ฿<?= number_format($polo_unit_price) ?> <span class="text-slate-300 font-medium text-[11px] ml-1">/ ตัว</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Main Body: Split-Screen on Laptop/Desktop, Stacked on Mobile/Tablet -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 min-h-0">
                                
                                <!-- LEFT: Dark Studio Showcase (Seamlessly presents real product photos) -->
                                <?php 
                                $poloPhotos = $shirtShowcase['polo']['images'] ?? []; 
                                $hasPoloPhotos = !empty($poloPhotos);
                                $poloHeroImg = $hasPoloPhotos ? $poloPhotos[0] : '';
                                ?>
                                <div class="lg:col-span-7 studio-canvas p-5 sm:p-7 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-slate-800 relative select-none">
                                    
                                    <!-- Top Status & Action Bar inside Studio -->
                                    <div class="flex items-center justify-between gap-2 mb-4 z-10 flex-wrap">
                                        <?php if ($hasPoloPhotos): ?>
                                            <div class="inline-flex items-center gap-2 bg-slate-900/90 border border-slate-700/80 rounded-full px-3.5 py-1.5 text-white shadow-xs">
                                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                                <span class="text-[11px] font-bold text-slate-200">ภาพถ่ายสินค้าจริงจากฝ่ายผลิต</span>
                                            </div>
                                            <button type="button" onclick="openPhotoLightbox(document.getElementById('polo_hero_photo').src)" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-orange-400 hover:text-orange-300 bg-slate-900/90 hover:bg-slate-800 border border-slate-700/80 rounded-full px-3.5 py-1.5 shadow-xs transition-all cursor-pointer">
                                                <i class="ph-bold ph-magnifying-glass-plus text-xs"></i>
                                                <span>คลิกดูภาพขยาย</span>
                                            </button>
                                        <?php else: ?>
                                            <div class="inline-flex items-center gap-2 bg-slate-900/90 border border-slate-700/80 rounded-full px-3.5 py-1.5 text-white shadow-xs">
                                                <span class="w-2 h-2 rounded-full bg-orange-400"></span>
                                                <span class="text-[11px] font-bold text-slate-200">แบบดีไซน์ทางการ (Official Artwork)</span>
                                            </div>
                                            <div class="inline-flex items-center p-0.5 bg-slate-900/90 border border-slate-700/80 rounded-full shadow-xs">
                                                <button type="button" onclick="toggleArtworkSide('polo', 'front')" id="polo_art_btn_front" class="px-3 py-1 rounded-full text-xs font-bold transition-all bg-orange-600 text-white cursor-pointer">ด้านหน้า</button>
                                                <button type="button" onclick="toggleArtworkSide('polo', 'back')" id="polo_art_btn_back" class="px-3 py-1 rounded-full text-xs font-bold transition-all text-slate-400 hover:text-white cursor-pointer">ด้านหลัง</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Hero Image Area -->
                                    <div class="relative w-full flex-1 flex items-center justify-center min-h-[300px] sm:min-h-[360px] md:min-h-[400px] p-2">
                                        <?php if ($hasPoloPhotos): ?>
                                            <div class="relative group cursor-zoom-in flex items-center justify-center w-full h-full" onclick="openPhotoLightbox(document.getElementById('polo_hero_photo').src)">
                                                <img id="polo_hero_photo" src="<?= htmlspecialchars($poloHeroImg) ?>" alt="รูปภาพเสื้อโปโล" class="max-h-[390px] w-auto max-w-full object-contain transition-all duration-300 drop-shadow-[0_20px_35px_rgba(0,0,0,0.6)] group-hover:scale-[1.02]">
                                                <div class="absolute bottom-2 right-2 bg-slate-900/90 text-white text-[11px] font-bold px-3 py-1.5 rounded-full border border-slate-700 opacity-80 group-hover:opacity-100 transition-opacity flex items-center gap-1.5 shadow-md pointer-events-none">
                                                    <i class="ph-bold ph-arrows-out-simple"></i>
                                                    <span>แตะเพื่อขยาย</span>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <!-- Vector Artwork Display (Clean SVG Front & Back) -->
                                            <div class="w-full flex items-center justify-center" id="polo_art_container">
                                                <div id="polo_art_front" class="w-full max-w-[340px] flex items-center justify-center transition-all duration-300">
                                                    <svg viewBox="0 0 400 410" class="w-full max-h-[380px] drop-shadow-[0_12px_24px_rgba(15,23,42,0.14)]" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="200" cy="392" rx="135" ry="12" fill="rgba(15, 23, 42, 0.15)"/>
    <ellipse cx="200" cy="392" rx="75" ry="6" fill="rgba(15, 23, 42, 0.22)"/>
    <path d="M78 82 L20 152 Q15 160 26 166 L68 186 Q76 190 84 178 L104 140 Z" fill="#1e293b"/>
    <path d="M322 82 L380 152 Q385 160 374 166 L332 186 Q324 190 316 178 L296 140 Z" fill="#1e293b"/>
    <path d="M22 154 L66 176 L62 188 L18 166 Z" fill="#ea580c"/>
    <line x1="20" y1="160" x2="64" y2="182" stroke="#ffffff" stroke-width="1.5"/>
    <path d="M378 154 L334 176 L338 188 L382 166 Z" fill="#ea580c"/>
    <line x1="380" y1="160" x2="336" y2="182" stroke="#ffffff" stroke-width="1.5"/>
    <path d="M125 58 Q160 68 200 68 Q240 68 275 58 L325 84 L300 368 Q200 376 100 368 L75 84 Z" fill="#1e293b"/>
    <path d="M125 58 L75 84 L100 368 Q150 372 200 372 L200 68 Q160 68 125 58 Z" fill="rgba(255,255,255,0.03)"/>
    <path d="M104 358 Q200 366 296 358" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" stroke-dasharray="4,3" fill="none"/>
    <rect x="185" y="66" width="30" height="105" rx="3" fill="#0f172a"/>
    <rect x="185" y="66" width="30" height="105" rx="3" stroke="rgba(255,255,255,0.18)" stroke-width="1" fill="none"/>
    <circle cx="200" cy="100" r="5" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1"/>
    <circle cx="200" cy="100" r="1.5" fill="#ea580c"/>
    <circle cx="200" cy="140" r="5" fill="#f1f5f9" stroke="#cbd5e1" stroke-width="1"/>
    <circle cx="200" cy="140" r="1.5" fill="#ea580c"/>
    <path d="M200 68 Q160 66 128 58 Q140 102 186 112 Q196 90 200 68 Z" fill="#ea580c" stroke="#ffedd5" stroke-width="1"/>
    <path d="M128 58 Q140 102 186 112" stroke="#ffffff" stroke-width="2.5" fill="none"/>
    <path d="M200 68 Q240 66 272 58 Q260 102 214 112 Q204 90 200 68 Z" fill="#f97316" stroke="#ffedd5" stroke-width="1"/>
    <path d="M272 58 Q260 102 214 112" stroke="#ffffff" stroke-width="2.5" fill="none"/>
    <g transform="translate(132, 138) scale(0.95)">
        <path d="M-15 -18 L15 -18 L15 4 Q15 18 0 24 Q-15 18 -15 4 Z" fill="#ea580c" stroke="#fef08a" stroke-width="1.8"/>
        <rect x="-7" y="-12" width="14" height="14" rx="2" fill="#ffffff"/>
        <text x="0" y="-1" font-family="system-ui, sans-serif" font-weight="900" font-size="10" fill="#1e293b" text-anchor="middle">D</text>
        <text x="0" y="15" font-family="system-ui, sans-serif" font-weight="800" font-size="6.5" fill="#ffffff" text-anchor="middle">DiGiT</text>
    </g>
</svg>
                                                </div>
                                                <div id="polo_art_back" class="w-full max-w-[340px] hidden items-center justify-center transition-all duration-300">
                                                    <svg viewBox="0 0 400 410" class="w-full max-h-[380px] drop-shadow-[0_12px_24px_rgba(15,23,42,0.14)]" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="200" cy="392" rx="135" ry="12" fill="rgba(15, 23, 42, 0.15)"/>
    <ellipse cx="200" cy="392" rx="75" ry="6" fill="rgba(15, 23, 42, 0.22)"/>
    <path d="M78 82 L20 152 Q15 160 26 166 L68 186 Q76 190 84 178 L104 140 Z" fill="#1e293b"/>
    <path d="M322 82 L380 152 Q385 160 374 166 L332 186 Q324 190 316 178 L296 140 Z" fill="#1e293b"/>
    <path d="M22 154 L66 176 L62 188 L18 166 Z" fill="#ea580c"/>
    <line x1="20" y1="160" x2="64" y2="182" stroke="#ffffff" stroke-width="1.5"/>
    <path d="M378 154 L334 176 L338 188 L382 166 Z" fill="#ea580c"/>
    <line x1="380" y1="160" x2="336" y2="182" stroke="#ffffff" stroke-width="1.5"/>
    <path d="M125 58 Q160 52 200 52 Q240 52 275 58 L325 84 L300 368 Q200 376 100 368 L75 84 Z" fill="#1e293b"/>
    <path d="M126 58 Q160 48 200 48 Q240 48 274 58 Q240 70 200 70 Q160 70 126 58 Z" fill="#ea580c" stroke="#ffedd5" stroke-width="1"/>
    <path d="M128 56 Q160 46 200 46 Q240 46 272 56" stroke="#ffffff" stroke-width="2.5" fill="none"/>
    <path d="M76 86 Q200 114 324 86" stroke="rgba(255,255,255,0.2)" stroke-width="1.5" stroke-dasharray="4,3" fill="none"/>
    <path d="M104 358 Q200 366 296 358" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" stroke-dasharray="4,3" fill="none"/>
    <g transform="translate(200, 195)" text-anchor="middle" font-family="system-ui, sans-serif">
        <text y="-20" font-weight="900" font-size="14.5" fill="#fdba74" letter-spacing="1.5">FACULTY OF DIGITAL TECHNOLOGY</text>
        <text y="4" font-weight="700" font-size="9.5" fill="#94a3b8" letter-spacing="0.8">CHIANG RAI RAJABHAT UNIVERSITY • CRRU</text>
        <text y="26" font-weight="800" font-size="9" fill="#f97316" letter-spacing="2">✦ EST. 2026 ✦</text>
    </g>
</svg>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Thumbnails Gallery Strip (Only if multiple photos) -->
                                    <?php if ($hasPoloPhotos && count($poloPhotos) > 1): ?>
                                        <div class="mt-4 pt-4 border-t border-slate-800">
                                            <div class="flex items-center justify-center gap-2.5 overflow-x-auto pb-1">
                                                <?php foreach ($poloPhotos as $idx => $img): ?>
                                                    <button type="button" onclick="selectShowcasePhoto('polo', '<?= htmlspecialchars($img) ?>', this)" class="polo-thumb-btn w-14 h-14 sm:w-16 sm:h-16 rounded-xl border-2 <?= $idx === 0 ? 'border-orange-500 shadow-sm' : 'border-slate-700 opacity-60 hover:opacity-100' ?> overflow-hidden bg-slate-900 p-0.5 transition-all cursor-pointer shrink-0">
                                                        <img src="<?= htmlspecialchars($img) ?>" class="w-full h-full object-contain rounded-lg">
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-3 pt-3 border-t border-slate-800/80 text-center">
                                            <p class="text-[11px] text-slate-400 font-medium">ภาพถ่ายสินค้าจริงความละเอียดสูง • คลิกภาพเพื่อตรวจสอบความประณีตของงานตัดเย็บ</p>
                                        </div>
                                    <?php endif; ?>

                                </div>

                                <!-- RIGHT: Fabric Specs, Size Grid & Quantity (5 Cols symmetrical) -->
                                <div class="lg:col-span-5 p-6 sm:p-7 flex flex-col justify-between bg-white">
                                    <div class="space-y-6">
                                        
                                        <!-- Unified Product Specifications Checklist -->
                                        <div class="rounded-2xl bg-slate-50 border border-slate-200/90 p-4 space-y-2.5">
                                            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">จุดเด่นของรุ่นนี้ (Product Specifications)</div>
                                            <div class="flex items-start gap-2.5 text-xs text-slate-700">
                                                <i class="ph-fill ph-check-circle text-orange-600 text-base shrink-0 mt-0.5"></i>
                                                <div><strong class="font-bold text-slate-900">เนื้อผ้า Micro Dry-Tech (240 gsm)</strong> — สัมผัสนุ่ม ไม่แนบเนื้อ ระบายเหงื่อได้รวดเร็ว</div>
                                            </div>
                                            <div class="flex items-start gap-2.5 text-xs text-slate-700">
                                                <i class="ph-fill ph-check-circle text-orange-600 text-base shrink-0 mt-0.5"></i>
                                                <div><strong class="font-bold text-slate-900">งานปักคอมพิวเตอร์พรีเมียม</strong> — ตราสัญลักษณ์อกซ้าย ความละเอียดสูง ไม่หลุดลุ่ย</div>
                                            </div>
                                            <div class="flex items-start gap-2.5 text-xs text-slate-700">
                                                <i class="ph-fill ph-check-circle text-orange-600 text-base shrink-0 mt-0.5"></i>
                                                <div><strong class="font-bold text-slate-900">ปกเสื้อทอ Anti-Curl</strong> — ขอบปกคืนรูปสวย ไม่ม้วนงอตลอดวัน</div>
                                            </div>
                                        </div>

                                        <!-- Size Selection Grid -->
                                        <div>
                                            <div class="flex items-center justify-between mb-2.5">
                                                <label class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                                    <span>เลือกขนาดไซส์</span>
                                                    <span class="text-slate-400 font-normal">(รอบอก 34" - 52")</span>
                                                </label>
                                                <button type="button" onclick="openSizeChartModal('polo')" class="text-xs font-bold text-orange-600 hover:text-orange-700 flex items-center gap-1 cursor-pointer bg-orange-50 hover:bg-orange-100 px-2.5 py-1 rounded-lg border border-orange-200 transition-colors">
                                                    <i class="ph-bold ph-ruler"></i>
                                                    <span>ตารางเทียบไซส์</span>
                                                </button>
                                            </div>

                                            <!-- Hidden real input for form submission -->
                                            <input type="hidden" name="polo_size" id="polo_size_input" value="M">

                                            <!-- Symmetrical 5-Column Grid (10 Real Sizes) -->
                                            <?php $apparelSizes = ['XS', 'S', 'M', 'L', 'XL', '2XL', '3XL', '4XL', '5XL', '6XL']; ?>
                                            <div class="grid grid-cols-5 gap-2">
                                                <?php foreach ($apparelSizes as $sz): ?>
                                                    <button type="button" onclick="selectShirtSize('polo', '<?= $sz ?>')" id="polo_size_btn_<?= $sz ?>" class="size-tile polo-size-btn py-2.5 px-1 rounded-xl border border-slate-200 bg-white text-slate-700 font-bold text-sm text-center shadow-xs <?= $sz === 'M' ? 'active-polo' : '' ?>">
                                                        <?= $sz ?>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Dedicated Opt-out Action Button -->
                                            <div class="mt-2.5">
                                                <button type="button" onclick="toggleOptOut('polo')" id="polo_optout_btn" class="w-full py-2.5 px-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 text-xs font-semibold text-slate-500 hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50/50 transition-all flex items-center justify-center gap-2 cursor-pointer">
                                                    <i class="ph-bold ph-prohibit text-sm"></i>
                                                    <span id="polo_optout_text">ไม่ต้องการรับเสื้อโปโล (ข้ามรายการนี้)</span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Quantity & Subtotal Bar -->
                                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                            <div>
                                                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">จำนวนที่สั่งจอง</div>
                                                <div class="inline-flex items-center bg-slate-50 rounded-xl p-1 border border-slate-200">
                                                    <button type="button" onclick="changeQty('polo', -1)" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 flex items-center justify-center font-bold transition-all active:scale-95 cursor-pointer shadow-xs">
                                                        <i class="ph-bold ph-minus text-sm"></i>
                                                    </button>
                                                    <input type="number" id="polo_qty" name="polo_qty" value="1" min="0" max="10" readonly class="w-12 text-center bg-transparent font-black text-lg text-slate-800 outline-none">
                                                    <button type="button" onclick="changeQty('polo', 1)" class="w-9 h-9 rounded-lg bg-orange-600 hover:bg-orange-700 text-white flex items-center justify-center font-bold transition-all active:scale-95 cursor-pointer shadow-xs">
                                                        <i class="ph-bold ph-plus text-sm"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">รวมรายการนี้</div>
                                                <div class="text-xl sm:text-2xl font-black text-slate-900" id="polo_subtotal_display">
                                                    ฿<?= number_format($polo_unit_price) ?>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                            </div>
                        </div>

                        <!-- ======================================================== -->
                        <!-- 2. เสื้อกิจกรรม: SENIOR STUDIO PRODUCT SHOWCASE          -->
                        <!-- ======================================================== -->
                        <div class="bg-white rounded-3xl shadow-sm border border-slate-200/90 overflow-hidden mb-8 transition-all hover:shadow-md relative mt-6 sm:mt-8">
                            
                            <!-- Card Header Bar -->
                            <div class="p-5 sm:p-6 border-b border-slate-100 flex flex-wrap items-center justify-between gap-4 bg-white">
                                <div class="flex items-center gap-3.5">
                                    <div class="w-11 h-11 rounded-2xl bg-amber-600 text-white flex items-center justify-center text-lg font-black shadow-md shadow-amber-600/20 shrink-0">
                                        02
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2.5">
                                            <h2 class="text-lg sm:text-xl font-black text-slate-900 leading-tight">
                                                <?= htmlspecialchars(preg_replace('/^\d+\.\s*/', '', $shirtShowcase['activity']['name'] ?? 'เสื้อกิจกรรมคณะ (Activity T-Shirt)')) ?>
                                            </h2>
                                        </div>
                                        <p class="text-xs text-slate-500 font-medium mt-0.5">
                                            <?= htmlspecialchars($shirtShowcase['activity']['desc'] ?? 'เสื้อยืดกิจกรรม คณะเทคโนโลยีดิจิทัล • ผ้า Cotton Comb 100%') ?>
                                        </p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-2">
                                    <span class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-slate-900 text-white text-xs sm:text-sm font-black shadow-xs tracking-wide">
                                        ฿<?= number_format($act_unit_price) ?> <span class="text-slate-300 font-medium text-[11px] ml-1">/ ตัว</span>
                                    </span>
                                </div>
                            </div>

                            <!-- Main Body: Split-Screen on Laptop/Desktop, Stacked on Mobile/Tablet -->
                            <div class="grid grid-cols-1 lg:grid-cols-12 min-h-0">
                                
                                <!-- LEFT: Dark Studio Showcase (Seamlessly presents real product photos) -->
                                <?php 
                                $actPhotos = $shirtShowcase['activity']['images'] ?? []; 
                                $hasActPhotos = !empty($actPhotos);
                                $actHeroImg = $hasActPhotos ? $actPhotos[0] : '';
                                ?>
                                <div class="lg:col-span-7 studio-canvas p-5 sm:p-7 flex flex-col justify-between border-b lg:border-b-0 lg:border-r border-slate-800 relative select-none">
                                    
                                    <!-- Top Status & Action Bar inside Studio -->
                                    <div class="flex items-center justify-between gap-2 mb-4 z-10 flex-wrap">
                                        <?php if ($hasActPhotos): ?>
                                            <div class="inline-flex items-center gap-2 bg-slate-900/90 border border-slate-700/80 rounded-full px-3.5 py-1.5 text-white shadow-xs">
                                                <span class="w-2 h-2 rounded-full bg-emerald-400 animate-pulse"></span>
                                                <span class="text-[11px] font-bold text-slate-200">ภาพถ่ายสินค้าจริงจากฝ่ายผลิต</span>
                                            </div>
                                            <button type="button" onclick="openPhotoLightbox(document.getElementById('act_hero_photo').src)" class="inline-flex items-center gap-1.5 text-[11px] font-bold text-amber-400 hover:text-amber-300 bg-slate-900/90 hover:bg-slate-800 border border-slate-700/80 rounded-full px-3.5 py-1.5 shadow-xs transition-all cursor-pointer">
                                                <i class="ph-bold ph-magnifying-glass-plus text-xs"></i>
                                                <span>คลิกดูภาพขยาย</span>
                                            </button>
                                        <?php else: ?>
                                            <div class="inline-flex items-center gap-2 bg-slate-900/90 border border-slate-700/80 rounded-full px-3.5 py-1.5 text-white shadow-xs">
                                                <span class="w-2 h-2 rounded-full bg-amber-400"></span>
                                                <span class="text-[11px] font-bold text-slate-200">แบบดีไซน์ทางการ (Official Artwork)</span>
                                            </div>
                                            <div class="inline-flex items-center p-0.5 bg-slate-900/90 border border-slate-700/80 rounded-full shadow-xs">
                                                <button type="button" onclick="toggleArtworkSide('act', 'front')" id="act_art_btn_front" class="px-3 py-1 rounded-full text-xs font-bold transition-all bg-amber-600 text-white cursor-pointer">ด้านหน้า</button>
                                                <button type="button" onclick="toggleArtworkSide('act', 'back')" id="act_art_btn_back" class="px-3 py-1 rounded-full text-xs font-bold transition-all text-slate-400 hover:text-white cursor-pointer">ด้านหลัง</button>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Hero Image Area -->
                                    <div class="relative w-full flex-1 flex items-center justify-center min-h-[300px] sm:min-h-[360px] md:min-h-[400px] p-2">
                                        <?php if ($hasActPhotos): ?>
                                            <div class="relative group cursor-zoom-in flex items-center justify-center w-full h-full" onclick="openPhotoLightbox(document.getElementById('act_hero_photo').src)">
                                                <img id="act_hero_photo" src="<?= htmlspecialchars($actHeroImg) ?>" alt="รูปภาพเสื้อกิจกรรม" class="max-h-[390px] w-auto max-w-full object-contain transition-all duration-300 drop-shadow-[0_20px_35px_rgba(0,0,0,0.6)] group-hover:scale-[1.02]">
                                                <div class="absolute bottom-2 right-2 bg-slate-900/90 text-white text-[11px] font-bold px-3 py-1.5 rounded-full border border-slate-700 opacity-80 group-hover:opacity-100 transition-opacity flex items-center gap-1.5 shadow-md pointer-events-none">
                                                    <i class="ph-bold ph-arrows-out-simple"></i>
                                                    <span>แตะเพื่อขยาย</span>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <!-- Vector Artwork Display (Clean SVG Front & Back) -->
                                            <div class="w-full flex items-center justify-center" id="act_art_container">
                                                <div id="act_art_front" class="w-full max-w-[340px] flex items-center justify-center transition-all duration-300">
                                                    <svg viewBox="0 0 400 410" class="w-full max-h-[380px] drop-shadow-[0_12px_24px_rgba(15,23,42,0.14)]" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="200" cy="392" rx="135" ry="12" fill="rgba(15, 23, 42, 0.15)"/>
    <ellipse cx="200" cy="392" rx="75" ry="6" fill="rgba(15, 23, 42, 0.22)"/>
    <path d="M78 82 L20 152 Q15 160 26 166 L68 186 Q76 190 84 178 L104 140 Z" fill="#0f172a"/>
    <path d="M322 82 L380 152 Q385 160 374 166 L332 186 Q324 190 316 178 L296 140 Z" fill="#0f172a"/>
    <path d="M22 154 L66 176 L62 188 L18 166 Z" fill="#f59e0b"/>
    <line x1="20" y1="160" x2="64" y2="182" stroke="#fef08a" stroke-width="1.2"/>
    <path d="M378 154 L334 176 L338 188 L382 166 Z" fill="#f59e0b"/>
    <line x1="380" y1="160" x2="336" y2="182" stroke="#fef08a" stroke-width="1.2"/>
    <path d="M130 54 Q160 62 200 62 Q240 62 270 54 L325 84 L300 368 Q200 376 100 368 L75 84 Z" fill="#0f172a"/>
    <path d="M130 54 L75 84 L100 368 Q150 372 200 372 L200 62 Q160 62 130 54 Z" fill="rgba(255,255,255,0.02)"/>
    <path d="M104 358 Q200 366 296 358" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" stroke-dasharray="4,3" fill="none"/>
    <path d="M136 56 Q165 92 200 92 Q235 92 264 56 Q235 78 200 78 Q165 78 136 56 Z" fill="#f59e0b" stroke="#fde68a" stroke-width="1"/>
    <g transform="translate(200, 190)" text-anchor="middle" font-family="system-ui, sans-serif">
        <text y="-24" font-weight="900" font-size="24" fill="#f59e0b" letter-spacing="2">DiGiT.CRRU</text>
        <text y="2" font-weight="800" font-size="11.5" fill="#f8fafc" letter-spacing="1.2">CREATIVE & INNOVATION</text>
        <text y="24" font-weight="700" font-size="9" fill="#94a3b8" letter-spacing="1">✦ 2026 OFFICIAL APPAREL ✦</text>
    </g>
</svg>
                                                </div>
                                                <div id="act_art_back" class="w-full max-w-[340px] hidden items-center justify-center transition-all duration-300">
                                                    <svg viewBox="0 0 400 410" class="w-full max-h-[380px] drop-shadow-[0_12px_24px_rgba(15,23,42,0.14)]" xmlns="http://www.w3.org/2000/svg">
    <ellipse cx="200" cy="392" rx="135" ry="12" fill="rgba(15, 23, 42, 0.15)"/>
    <ellipse cx="200" cy="392" rx="75" ry="6" fill="rgba(15, 23, 42, 0.22)"/>
    <path d="M78 82 L20 152 Q15 160 26 166 L68 186 Q76 190 84 178 L104 140 Z" fill="#0f172a"/>
    <path d="M322 82 L380 152 Q385 160 374 166 L332 186 Q324 190 316 178 L296 140 Z" fill="#0f172a"/>
    <path d="M22 154 L66 176 L62 188 L18 166 Z" fill="#f59e0b"/>
    <line x1="20" y1="160" x2="64" y2="182" stroke="#fef08a" stroke-width="1.2"/>
    <path d="M378 154 L334 176 L338 188 L382 166 Z" fill="#f59e0b"/>
    <line x1="380" y1="160" x2="336" y2="182" stroke="#fef08a" stroke-width="1.2"/>
    <path d="M130 54 Q160 48 200 48 Q240 48 270 54 L325 84 L300 368 Q200 376 100 368 L75 84 Z" fill="#0f172a"/>
    <path d="M134 54 Q165 44 200 44 Q235 44 266 54 Q235 64 200 64 Q165 64 134 54 Z" fill="#f59e0b" stroke="#fde68a" stroke-width="1"/>
    <path d="M76 86 Q200 114 324 86" stroke="rgba(255,255,255,0.2)" stroke-width="1.5" stroke-dasharray="4,3" fill="none"/>
    <path d="M104 358 Q200 366 296 358" stroke="rgba(255,255,255,0.15)" stroke-width="1.5" stroke-dasharray="4,3" fill="none"/>
    <g transform="translate(200, 192)" text-anchor="middle" font-family="system-ui, sans-serif">
        <text y="-24" font-weight="900" font-size="25" fill="#f59e0b" letter-spacing="2.5">DIGIT.CRRU</text>
        <text y="4" font-weight="800" font-size="12" fill="#f8fafc" letter-spacing="1.5">FACULTY OF DIGITAL TECHNOLOGY</text>
        <text y="26" font-weight="600" font-size="9" fill="#94a3b8" letter-spacing="0.8">CHIANG RAI RAJABHAT UNIVERSITY</text>
    </g>
</svg>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Thumbnails Gallery Strip (Only if multiple photos) -->
                                    <?php if ($hasActPhotos && count($actPhotos) > 1): ?>
                                        <div class="mt-4 pt-4 border-t border-slate-800">
                                            <div class="flex items-center justify-center gap-2.5 overflow-x-auto pb-1">
                                                <?php foreach ($actPhotos as $idx => $img): ?>
                                                    <button type="button" onclick="selectShowcasePhoto('act', '<?= htmlspecialchars($img) ?>', this)" class="act-thumb-btn w-14 h-14 sm:w-16 sm:h-16 rounded-xl border-2 <?= $idx === 0 ? 'border-amber-500 shadow-sm' : 'border-slate-700 opacity-60 hover:opacity-100' ?> overflow-hidden bg-slate-900 p-0.5 transition-all cursor-pointer shrink-0">
                                                        <img src="<?= htmlspecialchars($img) ?>" class="w-full h-full object-contain rounded-lg">
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                    <?php else: ?>
                                        <div class="mt-3 pt-3 border-t border-slate-800/80 text-center">
                                            <p class="text-[11px] text-slate-400 font-medium">ภาพถ่ายสินค้าจริงความละเอียดสูง • คลิกภาพเพื่อตรวจสอบความประณีตของงานตัดเย็บ</p>
                                        </div>
                                    <?php endif; ?>

                                </div>

                                <!-- RIGHT: Fabric Specs, Size Grid & Quantity (5 Cols symmetrical) -->
                                <div class="lg:col-span-5 p-6 sm:p-7 flex flex-col justify-between bg-white">
                                    <div class="space-y-6">
                                        
                                        <!-- Unified Product Specifications Checklist -->
                                        <div class="rounded-2xl bg-slate-50 border border-slate-200/90 p-4 space-y-2.5">
                                            <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">จุดเด่นของรุ่นนี้ (Product Specifications)</div>
                                            <div class="flex items-start gap-2.5 text-xs text-slate-700">
                                                <i class="ph-fill ph-check-circle text-amber-600 text-base shrink-0 mt-0.5"></i>
                                                <div><strong class="font-bold text-slate-900">เนื้อผ้า Cotton Comb 100%</strong> — สัมผัสนุ่ม อ่อนโยนต่อผิว ระบายความร้อนดีเยี่ยม</div>
                                            </div>
                                            <div class="flex items-start gap-2.5 text-xs text-slate-700">
                                                <i class="ph-fill ph-check-circle text-amber-600 text-base shrink-0 mt-0.5"></i>
                                                <div><strong class="font-bold text-slate-900">เทคโนโลยีสกรีนสีจม (Silk Screen)</strong> — ลายคมชัด สีสด ไม่แตก ไม่ลอก แม้ซักหลายครั้ง</div>
                                            </div>
                                            <div class="flex items-start gap-2.5 text-xs text-slate-700">
                                                <i class="ph-fill ph-check-circle text-amber-600 text-base shrink-0 mt-0.5"></i>
                                                <div><strong class="font-bold text-slate-900">แพทเทิร์นคอกลมสไตล์ Modern</strong> — ทรงมาตรฐาน สวมใส่สบาย เหมาะกับทุกกิจกรรม</div>
                                            </div>
                                        </div>

                                        <!-- Size Selection Grid -->
                                        <div>
                                            <div class="flex items-center justify-between mb-2.5">
                                                <label class="text-xs font-bold text-slate-800 uppercase tracking-wider flex items-center gap-1.5">
                                                    <span>เลือกขนาดไซส์</span>
                                                    <span class="text-slate-400 font-normal">(รอบอก 34" - 52")</span>
                                                </label>
                                                <button type="button" onclick="openSizeChartModal('act')" class="text-xs font-bold text-amber-700 hover:text-amber-800 flex items-center gap-1 cursor-pointer bg-amber-50 hover:bg-amber-100 px-2.5 py-1 rounded-lg border border-amber-200 transition-colors">
                                                    <i class="ph-bold ph-ruler"></i>
                                                    <span>ตารางเทียบไซส์</span>
                                                </button>
                                            </div>

                                            <!-- Hidden real input for form submission -->
                                            <input type="hidden" name="activity_size" id="activity_size_input" value="M">

                                            <!-- Symmetrical 5-Column Grid (10 Real Sizes) -->
                                            <div class="grid grid-cols-5 gap-2">
                                                <?php foreach ($apparelSizes as $sz): ?>
                                                    <button type="button" onclick="selectShirtSize('act', '<?= $sz ?>')" id="act_size_btn_<?= $sz ?>" class="size-tile act-size-btn py-2.5 px-1 rounded-xl border border-slate-200 bg-white text-slate-700 font-bold text-sm text-center shadow-xs <?= $sz === 'M' ? 'active-act' : '' ?>">
                                                        <?= $sz ?>
                                                    </button>
                                                <?php endforeach; ?>
                                            </div>

                                            <!-- Dedicated Opt-out Action Button -->
                                            <div class="mt-2.5">
                                                <button type="button" onclick="toggleOptOut('act')" id="act_optout_btn" class="w-full py-2.5 px-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 text-xs font-semibold text-slate-500 hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50/50 transition-all flex items-center justify-center gap-2 cursor-pointer">
                                                    <i class="ph-bold ph-prohibit text-sm"></i>
                                                    <span id="act_optout_text">ไม่ต้องการรับเสื้อกิจกรรม (ข้ามรายการนี้)</span>
                                                </button>
                                            </div>
                                        </div>

                                        <!-- Quantity & Subtotal Bar -->
                                        <div class="pt-4 border-t border-slate-100 flex items-center justify-between">
                                            <div>
                                                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1.5">จำนวนที่สั่งจอง</div>
                                                <div class="inline-flex items-center bg-slate-50 rounded-xl p-1 border border-slate-200">
                                                    <button type="button" onclick="changeQty('act', -1)" class="w-9 h-9 rounded-lg bg-white border border-slate-200 text-slate-600 hover:bg-slate-100 flex items-center justify-center font-bold transition-all active:scale-95 cursor-pointer shadow-xs">
                                                        <i class="ph-bold ph-minus text-sm"></i>
                                                    </button>
                                                    <input type="number" id="activity_qty" name="activity_qty" value="1" min="0" max="10" readonly class="w-12 text-center bg-transparent font-black text-lg text-slate-800 outline-none">
                                                    <button type="button" onclick="changeQty('act', 1)" class="w-9 h-9 rounded-lg bg-amber-600 hover:bg-amber-700 text-white flex items-center justify-center font-bold transition-all active:scale-95 cursor-pointer shadow-xs">
                                                        <i class="ph-bold ph-plus text-sm"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <div class="text-right">
                                                <div class="text-[11px] font-bold text-slate-400 uppercase tracking-wider mb-1">รวมรายการนี้</div>
                                                <div class="text-xl sm:text-2xl font-black text-slate-900" id="activity_subtotal_display">
                                                    ฿<?= number_format($act_unit_price) ?>
                                                </div>
                                            </div>
                                        </div>

                                    </div>
                                </div>

                            </div>
                        </div>
<div class="mt-8 pt-6 border-t border-slate-100/60 flex justify-end">
                            <button type="button" onclick="showStep3()"
                                class="bg-blue-600 hover:bg-blue-700 text-white px-8 py-3.5 rounded-xl font-bold transition-colors shadow-lg shadow-blue-600/20 flex items-center gap-2 active:scale-95">ถัดไป
                                <i class="ph-bold ph-arrow-right"></i></button>
                        </div>
                    </div>

                </div>

                <div id="step3" class="hidden">
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        <!-- Left Panel: Summary -->
                        <div class="bg-white rounded-[2rem] p-6 sm:p-8 shadow-sm border border-slate-200/60 relative">
                            <div class="flex justify-between items-center mb-8">
                                <h2 class="text-xl font-black text-slate-800 flex items-center gap-2"><i
                                        class="ph-fill ph-chat-text text-blue-500"></i> สรุปการจอง</h2>
                                <button type="button" onclick="showStep2From3()"
                                    class="text-xs font-bold text-slate-500 px-4 py-2 border border-slate-200 rounded-full hover:bg-slate-50 transition-colors active:scale-95">แก้ไข</button>
                            </div>
                            <div class="bg-blue-50/50 p-4 rounded-xl border border-blue-100 flex items-start gap-3 mb-6">
                                <div
                                    class="w-10 h-10 rounded-full bg-blue-100 flex items-center justify-center flex-shrink-0 text-blue-600">
                                    <i class="ph-bold ph-envelope-simple text-xl"></i>
                                </div>
                                <div>
                                    <h4 class="font-bold text-slate-800 text-sm">การจัดส่งใบเสร็จ</h4>
                                    <?php if (!empty($student['email'])): ?>
                                        <p class="text-xs text-slate-500 mt-0.5">ใบเสร็จจะถูกส่งไปที่อีเมล: <span
                                                class="font-bold text-blue-600"><?= htmlspecialchars($student['email']) ?></span>
                                        </p>
                                    <?php else: ?>
                                        <p class="text-xs text-red-500 mt-0.5 font-bold">ไม่พบข้อมูลอีเมล
                                            ระบบจะไม่สามารถส่งแจ้งเตือนได้ (สามารถอัปเดตได้ที่หน้าโปรไฟล์)</p>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="bg-slate-50 rounded-2xl p-6 border border-slate-100 mb-8">
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">ORDER ID
                                </div>
                                <div class="text-lg font-black text-slate-800 mb-4 tracking-wider">ระบบจะออกให้เมื่อยืนยัน
                                </div>
                                <div class="text-[10px] font-bold text-slate-400 uppercase tracking-wider mb-1">ผู้สั่งจอง
                                </div>
                                <div class="font-bold text-slate-800 text-sm">
                                    <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>
                                </div>
                                <div class="text-xs text-slate-500"><?= htmlspecialchars($student['student_id']) ?></div>
                            </div>

                            <div class="space-y-6 mb-8">
                                <div class="flex justify-between items-center border-b border-slate-100 pb-5" id="sumPolo">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl border border-slate-200 bg-slate-50 p-1 shrink-0 flex items-center justify-center overflow-hidden shadow-2xs">
                                            <img src="<?= htmlspecialchars($poloThumbImg) ?>" class="w-full h-full object-contain" alt="เสื้อโปโลคณะ">
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 text-sm">1. โปโลคณะ</div>
                                            <div class="text-xs text-slate-500 mt-0.5">ไซส์ <span
                                                    class="bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded font-bold"
                                                    id="sumPoloSize">M</span> x <span id="sumPoloQty">1</span> ตัว (@฿<span id="labelPoloPrice"><?= number_format($polo_unit_price ?? 250) ?></span>)</div>
                                        </div>
                                    </div>
                                    <div class="font-black text-slate-800 text-lg">฿<span id="sumPoloPrice"><?= number_format($polo_unit_price ?? 250) ?></span></div>
                                </div>
                                <div class="flex justify-between items-center border-b border-slate-100 pb-5" id="sumAct">
                                    <div class="flex items-center gap-3">
                                        <div class="w-12 h-12 rounded-xl border border-slate-200 bg-slate-50 p-1 shrink-0 flex items-center justify-center overflow-hidden shadow-2xs">
                                            <img src="<?= htmlspecialchars($actThumbImg) ?>" class="w-full h-full object-contain" alt="เสื้อกิจกรรมคณะ">
                                        </div>
                                        <div>
                                            <div class="font-bold text-slate-800 text-sm">2. เสื้อกิจกรรม</div>
                                            <div class="text-xs text-slate-500 mt-0.5">ไซส์ <span
                                                    class="bg-slate-100 text-slate-800 px-1.5 py-0.5 rounded font-bold"
                                                    id="sumActSize">M</span> x <span id="sumActQty">1</span> ตัว (@฿<span id="labelActPrice"><?= number_format($act_unit_price ?? 250) ?></span>)</div>
                                        </div>
                                    </div>
                                    <div class="font-black text-slate-800 text-lg">฿<span id="sumActPrice"><?= number_format($act_unit_price ?? 250) ?></span></div>
                                </div>
                            </div>

                            <div
                                class="bg-[#f97316] rounded-2xl p-6 flex justify-between items-center text-white shadow-lg shadow-orange-500/20">
                                <div class="font-bold">ยอดที่ต้องชำระ</div>
                                <div class="text-3xl font-black">฿<span id="totalPrice"><?= number_format(($polo_unit_price ?? 250) + ($act_unit_price ?? 250)) ?></span></div>
                            </div>
                        </div>

                        <!-- Right Panel: Instruction -->
                        <div
                            class="bg-white rounded-[2rem] p-6 sm:p-10 shadow-sm border border-slate-200/60 flex flex-col justify-center items-center text-center relative overflow-hidden">
                            <div class="absolute -top-32 -right-32 w-64 h-64 bg-slate-50 rounded-full blur-3xl"></div>
                            <div class="absolute -bottom-32 -left-32 w-64 h-64 bg-slate-50 rounded-full blur-3xl"></div>

                            <div
                                class="w-20 h-20 bg-white rounded-3xl flex items-center justify-center text-4xl text-orange-500 shadow-[0_10px_30px_-10px_rgba(249,115,22,0.3)] border border-orange-100 mb-6 relative z-10">
                                <i class="ph-fill ph-wallet"></i>
                            </div>
                            <h2 class="text-2xl font-black text-slate-800 mb-3 relative z-10">ชำระด้วยเงินสด</h2>
                            <p class="text-sm text-slate-500 mb-8 relative z-10 leading-relaxed">เมื่อกดยืนยัน ระบบจะออก
                                <span class="text-blue-600 font-bold">"ใบเสร็จรับเงิน"</span>
                                ให้ทันที<br>เพื่อใช้เป็นหลักฐานนำไปชำระเงินที่ห้องฝ่ายกิจการนักศึกษา
                            </p>

                            <div
                                class="w-full bg-slate-50/50 rounded-3xl p-6 sm:p-8 border border-slate-100 text-left mb-8 relative z-10">
                                <div class="flex items-center gap-2 font-bold text-slate-800 mb-4 text-sm">
                                    <div
                                        class="w-6 h-6 rounded-full bg-orange-100 text-orange-600 flex items-center justify-center text-xs">
                                        <i class="ph-bold ph-info"></i>
                                    </div>
                                    ขั้นตอนการชำระเงินสด:
                                </div>
                                <ul class="text-[13px] text-slate-600 space-y-3 font-medium">
                                    <li class="flex items-start gap-2.5">
                                        <div class="w-1.5 h-1.5 rounded-full bg-orange-500 mt-1.5 shrink-0"></div>
                                        กดยืนยันด้านล่าง เพื่อบันทึกและ <span
                                            class="font-bold text-slate-800 underline">รับใบเสร็จ (PDF)</span>
                                    </li>
                                    <li class="flex items-start gap-2.5">
                                        <div class="w-1.5 h-1.5 rounded-full bg-orange-500 mt-1.5 shrink-0"></div>
                                        นำใบเสร็จไปติดต่อชำระเงิน <span class="font-bold text-slate-800">ภายใน 3
                                            วันทำการ</span>
                                    </li>
                                    <li class="flex items-start gap-2.5">
                                        <div class="w-1.5 h-1.5 rounded-full bg-orange-500 mt-1.5 shrink-0"></div> เวลาทำการ
                                        09:00 - 16:30 น. <span class="text-slate-400">(ห้องฝ่ายกิจการนักศึกษา)</span>
                                    </li>
                                </ul>
                            </div>

                            <?php if (empty($isShirtOwnerVerified)): ?>
                            <div class="w-full bg-amber-50 border border-amber-200 rounded-2xl p-4 text-left mb-5 relative z-10">
                                <label for="verify_secret" class="block text-xs font-bold text-amber-900 mb-1.5">
                                    <i class="ph-fill ph-shield-check text-amber-600"></i>
                                    ยืนยันตัวตนเจ้าของสิทธิ์ก่อนสั่งจอง <span class="text-red-500">*</span>
                                </label>
                                <input type="password" id="verify_secret" name="verify_secret" required autocomplete="off"
                                    placeholder="<?= !empty($hasShirtPassword) ? 'กรอกรหัสผ่าน e-Portfolio หรือเลขบัตรประชาชน 13 หลัก' : 'กรอกเลขบัตรประชาชน 4 หลักสุดท้าย หรือ 13 หลัก' ?>"
                                    class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-amber-300 text-sm font-medium text-slate-800 outline-none focus:ring-2 focus:ring-amber-500">
                                <p class="text-[11px] text-amber-800 mt-1">เพื่อป้องกันผู้อื่นสวมสิทธิ์สั่งจองเสื้อแทนรหัสนักศึกษาของคุณ</p>
                            </div>
                            <?php endif; ?>

                            <button type="submit" id="submitBtn"
                                class="w-full bg-slate-800 hover:bg-slate-900 text-white font-bold py-4 rounded-xl text-sm transition-colors shadow-lg shadow-slate-900/20 flex items-center justify-center gap-2 active:scale-95 relative z-10">
                                <i class="ph-bold ph-receipt text-lg"></i> ยืนยันการสั่งจองและรับใบเสร็จ
                            </button>
                        </div>
                    </div>
                </div>
            </form>

            <script>
                // Master Data for Faculties
                const faculties = {
                    'คณะเทคโนโลยีดิจิทัล': ['สาขาวิชาวิทยาการคอมพิวเตอร์', 'สาขาวิชาเทคโนโลยีสารสนเทศ', 'สาขาวิชาคอมพิวเตอร์ธุรกิจ', 'สาขาวิชากราฟิกดีไซน์', 'สาขาวิชาแอนิเมชัน'],
                    'คณะอื่นๆ': ['ต่างคณะ/บุคคลภายนอก']
                };

                function populateFaculties() {
                    const fac = document.getElementById('faculty');
                    if (!fac) return;
                    fac.innerHTML = '<option value="">-- เลือกคณะ/สาขา --</option>';
                    for (const [group, majors] of Object.entries(faculties)) {
                        const optgroup = document.createElement('optgroup');
                        optgroup.label = group;
                        majors.forEach(m => {
                            optgroup.innerHTML += `<option value="${m}">${m}</option>`;
                        });
                        fac.appendChild(optgroup);
                    }
                }

                document.addEventListener('DOMContentLoaded', () => {
                    populateFaculties();
                    updateTotal();

                    const facObj = document.getElementById('faculty');
                    if (facObj) {
                        facObj.addEventListener('change', function () {
                            const w = document.getElementById('other_faculty_wrap');
                            const inp = document.getElementById('other_faculty');
                            if (this.value === 'ต่างคณะ/บุคคลภายนอก') {
                                w.classList.remove('hidden');
                                inp.required = true;
                            } else {
                                w.classList.add('hidden');
                                inp.required = false;
                            }
                        });
                    }
                });

                const POLO_PRICE = <?= json_encode($polo_unit_price ?? 250) ?>;
                const ACT_PRICE  = <?= json_encode($act_unit_price ?? 250) ?>;

                // Senior Developer Apparel System: Size Selection
                function selectShirtSize(type, size) {
                    const hiddenInput = document.getElementById(`${type}_size_input`);
                    if (hiddenInput) hiddenInput.value = size;

                    // Reset opt-out button
                    const optBtn = document.getElementById(`${type}_optout_btn`);
                    const optText = document.getElementById(`${type}_optout_text`);
                    if (optBtn) {
                        optBtn.className = "w-full py-2.5 px-3 rounded-xl border border-dashed border-slate-300 bg-slate-50/70 text-xs font-semibold text-slate-500 hover:text-rose-600 hover:border-rose-300 hover:bg-rose-50/50 transition-all flex items-center justify-center gap-2 cursor-pointer";
                        if (optText) optText.innerText = type === 'polo' ? 'ไม่ต้องการรับเสื้อโปโล (ข้ามรายการนี้)' : 'ไม่ต้องการรับเสื้อกิจกรรม (ข้ามรายการนี้)';
                    }

                    // Highlight active size tile
                    document.querySelectorAll(`.${type}-size-btn`).forEach(b => {
                        b.classList.remove(type === 'polo' ? 'active-polo' : 'active-act');
                    });
                    const targetBtn = document.getElementById(`${type}_size_btn_${size}`);
                    if (targetBtn) {
                        targetBtn.classList.add(type === 'polo' ? 'active-polo' : 'active-act');
                    }

                    // If quantity was 0, restore default 1
                    const qtyInput = document.getElementById(`${type}_qty`);
                    if (qtyInput && parseInt(qtyInput.value) <= 0) {
                        qtyInput.value = 1;
                    }

                    updateTotal();
                }

                // Opt-out Toggle
                function toggleOptOut(type) {
                    const hiddenInput = document.getElementById(`${type}_size_input`);
                    const isCurrentlyOptOut = hiddenInput && hiddenInput.value === 'ไม่รับ';

                    if (isCurrentlyOptOut) {
                        selectShirtSize(type, 'M');
                    } else {
                        if (hiddenInput) hiddenInput.value = 'ไม่รับ';

                        // Remove active class from all size tiles
                        document.querySelectorAll(`.${type}-size-btn`).forEach(b => {
                            b.classList.remove(type === 'polo' ? 'active-polo' : 'active-act');
                        });

                        // Set quantity to 0
                        const qtyInput = document.getElementById(`${type}_qty`);
                        if (qtyInput) qtyInput.value = 0;

                        // Highlight opt-out button
                        const optBtn = document.getElementById(`${type}_optout_btn`);
                        const optText = document.getElementById(`${type}_optout_text`);
                        if (optBtn) {
                            optBtn.className = "w-full py-2.5 px-3 rounded-xl border border-slate-800 bg-slate-800 text-xs font-bold text-white transition-all flex items-center justify-center gap-2 cursor-pointer shadow-xs";
                            if (optText) optText.innerText = type === 'polo' ? '✓ คุณเลือกไม่รับเสื้อโปโล (คลิกที่ไซส์ด้านบนหากเปลี่ยนใจ)' : '✓ คุณเลือกไม่รับเสื้อกิจกรรม (คลิกที่ไซส์ด้านบนหากเปลี่ยนใจ)';
                        }

                        updateTotal();
                    }
                }

                function changeQty(type, delta) {
                    const id = type === 'polo' ? 'polo_qty' : 'activity_qty';
                    const input = document.getElementById(id);
                    let val = parseInt(input.value) + delta;
                    if (val < 0) val = 0;
                    if (val > 10) val = 10;
                    input.value = val;

                    const hiddenInput = document.getElementById(`${type}_size_input`);
                    if (val === 0) {
                        if (hiddenInput) hiddenInput.value = 'ไม่รับ';
                        document.querySelectorAll(`.${type}-size-btn`).forEach(b => {
                            b.classList.remove(type === 'polo' ? 'active-polo' : 'active-act');
                        });
                        const optBtn = document.getElementById(`${type}_optout_btn`);
                        const optText = document.getElementById(`${type}_optout_text`);
                        if (optBtn) {
                            optBtn.className = "w-full py-2.5 px-3 rounded-xl border border-slate-800 bg-slate-800 text-xs font-bold text-white transition-all flex items-center justify-center gap-2 cursor-pointer shadow-xs";
                            if (optText) optText.innerText = type === 'polo' ? '✓ คุณเลือกไม่รับเสื้อโปโล (คลิกที่ไซส์ด้านบนหากเปลี่ยนใจ)' : '✓ คุณเลือกไม่รับเสื้อกิจกรรม (คลิกที่ไซส์ด้านบนหากเปลี่ยนใจ)';
                        }
                    } else {
                        if (hiddenInput && hiddenInput.value === 'ไม่รับ') {
                            selectShirtSize(type, 'M');
                        }
                    }

                    updateTotal();
                }

                function updateTotal() {
                    const pInput = document.getElementById('polo_size_input');
                    const aInput = document.getElementById('activity_size_input');
                    let pSize = pInput ? pInput.value : 'M';
                    let aSize = aInput ? aInput.value : 'M';

                    const pQtyInput = document.getElementById('polo_qty');
                    const aQtyInput = document.getElementById('activity_qty');
                    let pQty = (pSize === 'ไม่รับ' || !pQtyInput) ? 0 : parseInt(pQtyInput.value);
                    let aQty = (aSize === 'ไม่รับ' || !aQtyInput) ? 0 : parseInt(aQtyInput.value);

                    // Sync display inputs
                    if (pSize === 'ไม่รับ' && pQtyInput) pQtyInput.value = 0;
                    if (aSize === 'ไม่รับ' && aQtyInput) aQtyInput.value = 0;

                    // Update Subtotal Display on Cards
                    const pSubDisplay = document.getElementById('polo_subtotal_display');
                    if (pSubDisplay) {
                        if (pSize === 'ไม่รับ' || pQty === 0) {
                            pSubDisplay.innerHTML = '<span class="text-xs font-bold text-slate-400">ไม่รับรายการนี้ (฿0)</span>';
                        } else {
                            pSubDisplay.innerText = '฿' + (pQty * POLO_PRICE).toLocaleString();
                        }
                    }

                    const aSubDisplay = document.getElementById('activity_subtotal_display');
                    if (aSubDisplay) {
                        if (aSize === 'ไม่รับ' || aQty === 0) {
                            aSubDisplay.innerHTML = '<span class="text-xs font-bold text-slate-400">ไม่รับรายการนี้ (฿0)</span>';
                        } else {
                            aSubDisplay.innerText = '฿' + (aQty * ACT_PRICE).toLocaleString();
                        }
                    }

                    // Update Step 3 Summary
                    if (document.getElementById('sumPolo')) {
                        document.getElementById('sumPolo').style.display = pQty > 0 ? 'flex' : 'none';
                        document.getElementById('sumPoloSize').innerText = pSize;
                        document.getElementById('sumPoloQty').innerText = pQty;
                        document.getElementById('sumPoloPrice').innerText = (pQty * POLO_PRICE).toLocaleString();
                    }

                    if (document.getElementById('sumAct')) {
                        document.getElementById('sumAct').style.display = aQty > 0 ? 'flex' : 'none';
                        document.getElementById('sumActSize').innerText = aSize;
                        document.getElementById('sumActQty').innerText = aQty;
                        document.getElementById('sumActPrice').innerText = (aQty * ACT_PRICE).toLocaleString();
                    }

                    let total = (pQty * POLO_PRICE) + (aQty * ACT_PRICE);
                    if (document.getElementById('totalPrice')) {
                        document.getElementById('totalPrice').innerText = total.toLocaleString();
                    }

                    const btn = document.getElementById('submitBtn');
                    if (btn) {
                        if (total === 0) {
                            btn.disabled = true;
                            btn.classList.add('opacity-50', 'cursor-not-allowed');
                        } else {
                            btn.disabled = false;
                            btn.classList.remove('opacity-50', 'cursor-not-allowed');
                        }
                    }
                }

                function showStep2() {
                    const pt = document.getElementById('program_type');
                    const fac = document.getElementById('faculty');
                    if (pt && fac && (!pt.value || !fac.value)) {
                        alert('กรุณากรอกข้อมูลให้ครบถ้วน');
                        return;
                    }
                    const step1 = document.getElementById('step1');
                    if (step1) step1.classList.add('hidden');
                    document.getElementById('step2').classList.remove('hidden');
                    document.getElementById('step3').classList.add('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }

                function showStep1() {
                    document.getElementById('step2').classList.add('hidden');
                    document.getElementById('step3').classList.add('hidden');
                    const step1 = document.getElementById('step1');
                    if (step1) step1.classList.remove('hidden');
                }

                function showStep3() {
                    updateTotal(); // ensure values are fresh
                    const btn = document.getElementById('submitBtn');
                    if (btn.disabled) {
                        alert('คุณต้องเลือกเสื้ออย่างน้อย 1 ตัว');
                        return;
                    }
                    const step1 = document.getElementById('step1');
                    if (step1) step1.classList.add('hidden');
                    document.getElementById('step2').classList.add('hidden');
                    document.getElementById('step3').classList.remove('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }

                function showStep2From3() {
                    document.getElementById('step3').classList.add('hidden');
                    document.getElementById('step2').classList.remove('hidden');
                    window.scrollTo({ top: 0, behavior: 'smooth' });
                }

                function validateForm() {
                    const btn = document.getElementById('submitBtn');
                    if (btn.disabled) return false;
                    btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> กำลังดำเนินการ...';
                    return true;
                }
            </script>
        </div>

    <?php else: ?>
        <!-- 3. STATUS & RECEIPT PAGE -->
        <div class="max-w-4xl mx-auto mt-10 px-4">

            <?php if ($success): ?>
                <div
                    class="bg-green-50 text-green-700 p-4 rounded-xl border border-green-200 mb-8 flex gap-3 text-sm font-bold no-print">
                    <i class="ph-fill ph-check-circle text-xl shrink-0"></i> <?= $success ?>
                </div>
            <?php endif; ?>

            <h1 class="text-3xl font-black text-slate-900 mb-8 text-center no-print">สถานะการดำเนินการ</h1>

            <!-- Timeline -->
            <div class="glass-panel p-6 sm:p-10 mb-8 no-print">
                <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center relative">
                    <div
                        class="hidden sm:block absolute top-1/2 left-0 w-full h-1 bg-slate-100 -z-10 -translate-y-1/2 rounded-full">
                    </div>

                    <?php
                    $statuses = [
                        'pending_payment' => ['รอตรวจสอบ', 'ph-receipt'],
                        'paid' => ['ชำระแล้ว', 'ph-check-circle'],
                        'producing' => ['กำลังผลิต', 'ph-scissors'],
                        'ready' => ['พร้อมรับ', 'ph-package']
                    ];
                    $activeIdx = array_search($order['status'], array_keys($statuses));
                    if ($activeIdx === false)
                        $activeIdx = 0;
                    if ($order['status'] === 'completed')
                        $activeIdx = 4; // all active
                
                    $i = 0;
                    foreach ($statuses as $key => $data):
                        $isActive = $i <= $activeIdx;
                        $isCurrent = $i === $activeIdx;
                        ?>
                        <div
                            class="relative flex sm:flex-col items-center gap-4 sm:gap-3 bg-white/50 backdrop-blur-sm sm:bg-transparent p-2 sm:p-0 rounded-xl sm:rounded-none w-full sm:w-auto mb-4 sm:mb-0">
                            <div
                                class="w-12 h-12 rounded-full flex items-center justify-center text-xl font-bold transition-all <?= $isActive ? ($isCurrent ? 'bg-orange-500 text-white shadow-lg shadow-orange-500/30 scale-110' : 'bg-green-500 text-white') : 'bg-white border-2 border-slate-200 text-slate-400' ?>">
                                <i class="ph-bold <?= $data[1] ?>"></i>
                            </div>
                            <div class="text-left sm:text-center">
                                <div class="text-sm font-black <?= $isActive ? 'text-slate-800' : 'text-slate-400' ?>">
                                    <?= $data[0] ?>
                                </div>
                                <?php if ($isCurrent): ?>
                                    <div
                                        class="text-[10px] text-orange-500 font-bold bg-orange-50 px-2 py-0.5 rounded mt-1 inline-block">
                                        สถานะปัจจุบัน</div><?php endif; ?>
                            </div>
                        </div>
                        <?php $i++; endforeach; ?>
                </div>
            </div>

            <div class="text-center mb-8 no-print">
                <button type="button" onclick="downloadReceipt()"
                    class="bg-[#1e293b] hover:bg-slate-800 text-white px-8 py-3.5 rounded-xl font-bold transition-colors inline-flex items-center gap-2 shadow-lg shadow-slate-900/20">
                    <i class="ph-bold ph-printer"></i> บันทึกใบเสร็จ PDF
                </button>
                <p class="text-sm text-slate-500 mt-3 font-medium">โปรดบันทึกหรือแคปภาพใบเสร็จนี้เพื่อนำไปชำระเงิน</p>
            </div>

            <!-- Printable Receipt Area -->
            <div
                class="w-full overflow-x-auto pb-4 mb-4 rounded-xl bg-slate-50/50 border border-slate-200 flex justify-center custom-scrollbar">
                <div id="receiptArea" class="bg-white shadow-xl shrink-0 relative"
                    style="width: 794px; height: 1123px; font-family: 'Sarabun', sans-serif; box-sizing: border-box;">
                    <?php for ($copy = 0; $copy < 2; $copy++): ?>
                        <div class="relative flex flex-col justify-between <?= $copy === 1 ? 'border-t-2 border-dashed border-slate-400' : '' ?>"
                            style="height: 561px; padding: 75px 40px 25px 40px; box-sizing: border-box; overflow: hidden;">

                            <?php if ($copy === 1): ?>
                                <!-- WATERMARK -->
                                <div
                                    class="absolute inset-0 flex items-center justify-center pointer-events-none opacity-[0.03] z-0">
                                    <span class="text-[120px] font-black tracking-widest text-slate-900">COPY</span>
                                </div>
                                <!-- SCISSORS -->
                                <div
                                    class="absolute top-0 left-1/2 -translate-x-1/2 -translate-y-1/2 bg-white px-3 text-slate-400 text-[10px] flex items-center gap-1 z-20">
                                    <i class="ph-bold ph-scissors"></i> ตัดตามรอยประ
                                </div>
                            <?php endif; ?>

                            <div class="relative z-10 w-full">
                                <!-- Header -->
                                <div class="flex justify-between items-start mb-1">
                                    <div>
                                        <h2 class="text-sm font-black text-slate-900 leading-none mb-1">
                                            สโมสรนักศึกษาคณะเทคโนโลยีดิจิทัล</h2>
                                        <div class="text-[10px] text-slate-600">มหาวิทยาลัยราชภัฏเชียงราย เลขที่ 80 หมู่ 9
                                            ตำบลบ้านดู่ อำเภอเมือง จังหวัดเชียงราย เบอร์โทรศัพท์ : 053-776-000 ต่อ 1671</div>
                                    </div>
                                    <div class="text-right">
                                        <h2 class="text-base font-black text-slate-900 leading-none mb-1">ใบเสร็จรับเงิน</h2>
                                        <div
                                            class="inline-block border border-slate-800 text-slate-800 text-[8px] font-bold px-2 py-0.5 bg-white uppercase leading-none">
                                            <?= $copy === 0 ? 'ต้นฉบับ (Original)' : 'สำเนา (Copy)' ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Info -->
                                <div
                                    class="flex justify-between text-[11px] mb-1.5 pb-1 border-b border-slate-800 leading-snug">
                                    <div>
                                        <div><span class="font-bold text-slate-800 inline-block w-20">ได้รับเงินจาก:</span>
                                            <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?>
                                        </div>
                                        <div><span class="font-bold text-slate-800 inline-block w-20">รหัสนักศึกษา:</span>
                                            <?= htmlspecialchars($student['student_id']) ?>
                                        </div>
                                        <div><span class="font-bold text-slate-800 inline-block w-20">คณะ/สาขา:</span>
                                            คณะเทคโนโลยีดิจิทัล สาขา<?= htmlspecialchars($student['major'] ?: '-') ?></div>
                                    </div>
                                    <div class="text-right">
                                        <div><span class="font-bold text-slate-800">Order ID:</span>
                                            <?= htmlspecialchars($order['order_no']) ?>
                                        </div>
                                        <div><span class="font-bold text-slate-800">วันที่:</span>
                                            <?= formatDateThaiFull(strtotime($order['created_at'])) ?>
                                        </div>
                                    </div>
                                </div>

                                <!-- Table Redesign -->
                                <div class="mt-1 border border-slate-200 rounded-lg overflow-hidden">
                                    <!-- Table Header -->
                                    <div
                                        class="flex items-center text-[10px] font-bold text-slate-700 bg-blue-50/50 border-b-2 border-blue-600 py-1.5 px-2">
                                        <div class="w-8 text-center">#</div>
                                        <div class="flex-1">รายการสินค้า / รายละเอียด (Description)</div>
                                        <div class="w-16 text-center">จำนวน</div>
                                        <div class="w-16 text-center">ราคา/หน่วย</div>
                                        <div class="w-16 text-center">ส่วนลด</div>
                                        <div class="w-20 text-right pr-2">จำนวนเงิน</div>
                                    </div>

                                    <!-- Table Rows -->
                                    <div class="text-[10px] text-slate-800">
                                        <?php
                                        $p_unit_price = isset($polo_unit_price) && $polo_unit_price > 0 ? (float)$polo_unit_price : 250.0;
                                        $a_unit_price = isset($act_unit_price) && $act_unit_price > 0 ? (float)$act_unit_price : 250.0;
                                        $p_qty = (int)($order['polo_qty'] ?? 0);
                                        $a_qty = (int)($order['activity_qty'] ?? 0);
                                        $p_subtotal = $p_qty * $p_unit_price;
                                        $a_subtotal = $a_qty * $a_unit_price;
                                        $std_subtotal = $p_subtotal + $a_subtotal;
                                        $actual_total = (float)$order['total_amount'];
                                        $adjustment = $actual_total - $std_subtotal;
                                        $idx = 1;

                                        if ($p_qty > 0): ?>
                                            <div class="flex items-center border-b border-slate-200 py-1.5 px-2">
                                                <div class="w-8 text-center shrink-0"><?= $idx++ ?></div>
                                                <div class="flex-1 font-bold flex items-center gap-2">
                                                    <div class="w-8 h-8 rounded border border-slate-200 bg-slate-50 p-0.5 shrink-0 flex items-center justify-center overflow-hidden">
                                                        <img src="<?= htmlspecialchars($poloThumbImg) ?>" class="w-full h-full object-contain" alt="เสื้อโปโลคณะ">
                                                    </div>
                                                    <div class="leading-tight">
                                                        <div>เสื้อโปโลคณะ</div>
                                                        <div class="text-[9px] text-slate-500 font-normal">ไซส์: <span class="font-bold text-slate-700"><?= htmlspecialchars($order['polo_size']) ?></span></div>
                                                    </div>
                                                </div>
                                                <div class="w-16 text-center shrink-0"><?= $p_qty ?> ชิ้น</div>
                                                <div class="w-16 text-center shrink-0"><?= number_format($p_unit_price, 2) ?></div>
                                                <div class="w-16 text-center shrink-0">0.00</div>
                                                <div class="w-20 text-right pr-2 font-bold shrink-0">
                                                    <?= number_format($p_subtotal, 2) ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($a_qty > 0): ?>
                                            <div class="flex items-center border-b border-slate-200 py-1.5 px-2">
                                                <div class="w-8 text-center shrink-0"><?= $idx++ ?></div>
                                                <div class="flex-1 font-bold flex items-center gap-2">
                                                    <div class="w-8 h-8 rounded border border-slate-200 bg-slate-50 p-0.5 shrink-0 flex items-center justify-center overflow-hidden">
                                                        <img src="<?= htmlspecialchars($actThumbImg) ?>" class="w-full h-full object-contain" alt="เสื้อกิจกรรมคณะ">
                                                    </div>
                                                    <div class="leading-tight">
                                                        <div>เสื้อกิจกรรมคณะ</div>
                                                        <div class="text-[9px] text-slate-500 font-normal">ไซส์: <span class="font-bold text-slate-700"><?= htmlspecialchars($order['activity_size']) ?></span></div>
                                                    </div>
                                                </div>
                                                <div class="w-16 text-center shrink-0"><?= $a_qty ?> ชิ้น</div>
                                                <div class="w-16 text-center shrink-0"><?= number_format($a_unit_price, 2) ?></div>
                                                <div class="w-16 text-center shrink-0">0.00</div>
                                                <div class="w-20 text-right pr-2 font-bold shrink-0">
                                                    <?= number_format($a_subtotal, 2) ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>

                                        <?php if ($p_qty === 0 && $a_qty === 0): ?>
                                            <div class="flex items-center border-b border-slate-200 py-2 px-2">
                                                <div class="w-8 text-center"><?= $idx++ ?></div>
                                                <div class="flex-1 font-bold">ค่าสั่งจอง / คำสั่งซื้อพิเศษ</div>
                                                <div class="w-16 text-center">1 ชิ้น</div>
                                                <div class="w-16 text-center"><?= number_format($actual_total, 2) ?></div>
                                                <div class="w-16 text-center">0.00</div>
                                                <div class="w-20 text-right pr-2 font-bold">
                                                    <?= number_format($actual_total, 2) ?>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    </div>

                                    <!-- Footer Summary & Conditions -->
                                    <div class="flex justify-between items-start mt-2 gap-4 px-2 bg-white pb-2">
                                        <!-- Left: Conditions -->
                                        <div
                                            class="flex-1 border border-dashed border-slate-400 rounded-lg p-2.5 text-[9px] text-slate-700 bg-white">
                                            <div class="font-bold mb-1">เงื่อนไขการชำระเงิน</div>
                                            <ul class="list-disc pl-4 space-y-0.5">
                                                <li>ราคาสินค้านี้ยืนยันตามวันที่ระบุไว้ในเอกสารเท่านั้น</li>
                                                <li>นำใบเสร็จไปติดต่อชำระเงินสด ภายใน 3 วันทำการ</li>
                                                <li>เวลาทำการ 09:00 - 16:30 น. (ห้องฝ่ายกิจการนักศึกษา)</li>
                                                <li>หากมีข้อสงสัยประการใด กรุณาติดต่อสโมสรนักศึกษาโดยตรง</li>
                                            </ul>
                                        </div>

                                        <!-- Right: Totals -->
                                        <div class="w-52 text-[10px]">
                                            <?php if (abs($adjustment) < 0.01): ?>
                                                <div class="flex justify-between py-1 border-b border-slate-100">
                                                    <span class="text-slate-600">รวมเป็นเงิน (Subtotal)</span>
                                                    <span class="font-bold"><?= number_format($actual_total, 2) ?></span>
                                                </div>
                                                <div class="flex justify-between py-1 border-b border-slate-100">
                                                    <span class="text-slate-600">ภาษีมูลค่าเพิ่ม (VAT 0%)</span>
                                                    <span class="font-bold">0.00</span>
                                                </div>
                                            <?php elseif ($adjustment < 0): ?>
                                                <div class="flex justify-between py-1 border-b border-slate-100">
                                                    <span class="text-slate-600">รวมเป็นเงิน (Subtotal)</span>
                                                    <span class="font-bold"><?= number_format($std_subtotal, 2) ?></span>
                                                </div>
                                                <div class="flex justify-between py-1 border-b border-slate-100 text-rose-600 font-bold">
                                                    <span>ส่วนลดพิเศษ (Discount)</span>
                                                    <span>-<?= number_format(abs($adjustment), 2) ?></span>
                                                </div>
                                                <div class="flex justify-between py-1 border-b border-slate-100">
                                                    <span class="text-slate-600">ภาษีมูลค่าเพิ่ม (VAT 0%)</span>
                                                    <span class="font-bold">0.00</span>
                                                </div>
                                            <?php else: ?>
                                                <div class="flex justify-between py-1 border-b border-slate-100">
                                                    <span class="text-slate-600">รวมเป็นเงิน (Subtotal)</span>
                                                    <span class="font-bold"><?= number_format($std_subtotal, 2) ?></span>
                                                </div>
                                                <div class="flex justify-between py-1 border-b border-slate-100 text-blue-600 font-bold">
                                                    <span>ปรับปรุงยอด (Adjustment)</span>
                                                    <span>+<?= number_format($adjustment, 2) ?></span>
                                                </div>
                                                <div class="flex justify-between py-1 border-b border-slate-100">
                                                    <span class="text-slate-600">ภาษีมูลค่าเพิ่ม (VAT 0%)</span>
                                                    <span class="font-bold">0.00</span>
                                                </div>
                                            <?php endif; ?>
                                            <div
                                                class="flex justify-between py-1.5 mt-1 border-y-2 border-blue-600 text-blue-600 font-bold text-[11px]">
                                                <span>ยอดสุทธิ (Grand Total)</span>
                                                <span><?= number_format($actual_total, 2) ?></span>
                                            </div>
                                        </div>
                                    </div>

                                    <?php
                                    $thai_text = function_exists('thai_baht_text') ? thai_baht_text($actual_total) : (number_format($actual_total, 2) . ' บาทถ้วน');
                                    ?>
                                    <div class="text-center font-bold text-slate-800 text-[11px] mt-4 italic">
                                        ( <?= $thai_text ?> )
                                    </div>
                                </div>

                                <!-- Signatures and Barcode -->
                                <div class="relative z-10 mt-auto pb-4">
                                    <div class="flex justify-between items-end px-6 text-[9px]">
                                        <!-- Payer -->
                                        <div class="text-center w-32">
                                            <div class="border-b border-dotted border-slate-400 w-full mb-1 mx-auto"></div>
                                            <div class="font-bold text-slate-800 mb-0.5">ผู้จ่ายเงิน</div>
                                            <div class="text-slate-500">(
                                                <?= htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) ?> )
                                            </div>
                                            <div class="text-slate-400 mt-0.5">วันที่: ......./......./.......</div>
                                        </div>

                                        <!-- Middle Barcode -->
                                        <div class="text-center flex-1 px-2 flex flex-col items-center justify-end pb-1">
                                            <div
                                                class="text-[7px] text-slate-400 mb-1 font-bold uppercase tracking-widest text-center">
                                                For Office Use Only</div>
                                            <img src="https://bwipjs-api.metafloor.com/?bcid=code128&text=<?= urlencode($order['order_no']) ?>&scaleX=4&scaleY=2&includetext&textxalign=center"
                                                class="mx-auto block" style="height: 65px;" alt="Barcode"
                                                crossorigin="anonymous">
                                        </div>

                                        <!-- Payee -->
                                        <div class="text-center w-32">
                                            <div class="border-b border-dotted border-slate-400 w-full mb-1 mx-auto"></div>
                                            <div class="font-bold text-slate-800 mb-0.5">ผู้รับเงิน</div>
                                            <div class="text-slate-500"> ........................................... </div>
                                            <div class="text-slate-400 mt-0.5">วันที่: ......./......./.......</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endfor; ?>
                </div>

                <script>
                    async function downloadReceipt() {
                        const btn = (typeof event !== 'undefined' && event && event.target) ? event.target.closest('button') : null;
                        const originalText = btn ? btn.innerHTML : '';
                        if (btn) {
                            btn.innerHTML = '<i class="ph-bold ph-spinner animate-spin"></i> กำลังสร้าง PDF...';
                            btn.disabled = true;
                        }

                        const element = document.getElementById('receiptArea');
                        if (!element) return;

                        // Temporarily ensure receipt dimensions are exact A4 for crisp capture
                        const oldW = element.style.width;
                        const oldH = element.style.height;
                        const oldTrans = element.style.transform;

                        element.style.width = '794px';
                        element.style.height = '1123px';
                        element.style.transform = 'none';

                        try {
                            // html2canvas-pro with full OKLCH support
                            const h2c = window.html2canvas || (window.html2canvasExports && window.html2canvasExports.default);
                            if (!h2c) {
                                throw new Error('html2canvas library not loaded');
                            }
                            const canvas = await h2c(element, {
                                scale: 2,
                                useCORS: true,
                                width: 794,
                                height: 1123,
                                windowWidth: 794,
                                backgroundColor: '#ffffff'
                            });

                            const imgData = canvas.toDataURL('image/jpeg', 0.98);
                            const { jsPDF } = window.jspdf || {};
                            if (jsPDF) {
                                const pdf = new jsPDF({
                                    orientation: 'portrait',
                                    unit: 'px',
                                    format: [794, 1123]
                                });
                                pdf.addImage(imgData, 'JPEG', 0, 0, 794, 1123);
                                pdf.save('Receipt_<?= htmlspecialchars($order['order_no'] ?? 'ORD') ?>.pdf');
                            } else {
                                window.print();
                            }
                        } catch (err) {
                            console.error('PDF Generation Error:', err);
                            alert('เกิดข้อผิดพลาดในการสร้าง PDF กรุณาลองอีกครั้ง');
                        } finally {
                            element.style.width = oldW;
                            element.style.height = oldH;
                            element.style.transform = oldTrans;
                            if (btn) {
                                btn.innerHTML = originalText;
                                btn.disabled = false;
                            }
                        }
                    }
                </script>
            </div>
        <?php endif; ?>


<!-- ======================================================== -->
<!-- MODAL: SIZE CHART & MEASUREMENTS                         -->
<!-- ======================================================== -->
<div id="sizeChartModal" class="fixed inset-0 hidden items-center justify-center p-4 sm:p-6" style="z-index: 10000;" role="dialog" aria-modal="true">
    <div onclick="closeSizeChartModal()" class="fixed inset-0 bg-slate-900/75 transition-opacity" style="z-index: 9995;"></div>
    
    <div class="relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[90vh]" style="z-index: 10000;">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between bg-slate-50 shrink-0">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center text-xl shrink-0">
                    <i class="ph-bold ph-ruler"></i>
                </div>
                <div>
                    <h3 class="text-base sm:text-lg font-black text-slate-800 leading-tight">ตารางไซส์เสื้อ (Size Chart)</h3>
                    <p class="text-xs text-slate-400">ขนาดสัดส่วนมาตรฐาน คณะเทคโนโลยีดิจิทัล</p>
                </div>
            </div>
            <button type="button" onclick="closeSizeChartModal()" class="w-9 h-9 rounded-full bg-white border border-slate-200 text-slate-500 hover:bg-slate-100 flex items-center justify-center transition-all cursor-pointer">
                <i class="ph-bold ph-x text-base"></i>
            </button>
        </div>

        <div class="p-6 overflow-y-auto">
            <div class="overflow-x-auto rounded-2xl border border-slate-200 mb-6">
                <table class="w-full text-center text-xs sm:text-sm">
                    <thead>
                        <tr class="bg-slate-100/80 text-slate-700 font-bold border-b border-slate-200">
                            <th class="py-3 px-3">ไซส์</th>
                            <th class="py-3 px-3">รอบอก (นิ้ว)</th>
                            <th class="py-3 px-3">ความยาว (นิ้ว)</th>
                            <th class="py-3 px-3">ไหล่กว้าง (นิ้ว)</th>
                            <th class="py-3 px-3">แขนยาว (นิ้ว)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 font-medium text-slate-600">
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">XS</td><td>34"</td><td>25"</td><td>15.0"</td><td>7.5"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">S</td><td>36"</td><td>26"</td><td>16.0"</td><td>8.0"</td></tr>
                        <tr class="hover:bg-orange-50/50 bg-orange-50/20"><td class="py-2.5 px-3 font-black text-orange-600">M (ยอดนิยม)</td><td class="font-bold text-orange-600">38"</td><td class="font-bold text-orange-600">27"</td><td>17.0"</td><td>8.5"</td></tr>
                        <tr class="hover:bg-orange-50/50 bg-orange-50/20"><td class="py-2.5 px-3 font-black text-orange-600">L (ยอดนิยม)</td><td class="font-bold text-orange-600">40"</td><td class="font-bold text-orange-600">28"</td><td>18.0"</td><td>9.0"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">XL</td><td>42"</td><td>29"</td><td>19.0"</td><td>9.5"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">2XL</td><td>44"</td><td>30"</td><td>20.0"</td><td>10.0"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">3XL</td><td>46"</td><td>31"</td><td>21.0"</td><td>10.5"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">4XL</td><td>48"</td><td>32"</td><td>22.0"</td><td>11.0"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">5XL</td><td>50"</td><td>32"</td><td>23.0"</td><td>11.5"</td></tr>
                        <tr class="hover:bg-slate-50"><td class="py-2.5 px-3 font-bold text-slate-800">6XL</td><td>52"</td><td>33"</td><td>24.0"</td><td>12.0"</td></tr>
                    </tbody>
                </table>
            </div>

            <!-- Measurement Tips Box -->
            <div class="bg-amber-50 rounded-2xl p-4 border border-amber-200/80 flex items-start gap-3">
                <i class="ph-bold ph-lightbulb text-xl text-amber-600 shrink-0 mt-0.5"></i>
                <div class="text-xs text-amber-900 leading-relaxed">
                    <strong class="font-bold">คำแนะนำในการเลือกไซส์:</strong> ให้นำเสื้อยืดหรือเสื้อโปโลตัวโปรดที่ใส่สบาย วางราบบนพื้นเรียบ ใช้สายวัดวัดจากใต้รักแร้ซ้ายไปขวา แล้วนำมาคูณด้วย 2 จะได้ขนาดรอบอกที่แม่นยำที่สุด (หากชอบใส่พอดีตัวเลือกตามรอบอกจริง หากชอบใส่หลวมสบายแนะนำเผื่อ 1 ไซส์)
                </div>
            </div>
        </div>

        <div class="p-4 bg-slate-50 border-t border-slate-100 flex justify-end">
            <button type="button" onclick="closeSizeChartModal()" class="bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 px-6 rounded-xl text-xs transition-colors cursor-pointer">
                เข้าใจแล้ว / ปิด
            </button>
        </div>
    </div>
</div>

<!-- ======================================================== -->
<!-- ======================================================== -->
<!-- LIGHTBOX MODAL FOR REAL PHOTO ZOOM (LOUIS VUITTON STYLE) -->
<!-- ======================================================== -->
<div id="photoLightboxModal" class="fixed inset-0 hidden items-center justify-center p-4 sm:p-8" style="z-index: 10005;" role="dialog" aria-modal="true">
    <div onclick="closePhotoLightbox()" class="fixed inset-0 bg-slate-950/85 transition-opacity duration-300" style="z-index: 10004;"></div>
    
    <div class="relative max-w-4xl max-h-[92vh] bg-[#0a0e19] p-3 sm:p-5 rounded-3xl shadow-2xl border border-slate-800 flex flex-col items-center justify-center" style="z-index: 10006;">
        <button type="button" onclick="closePhotoLightbox()" class="absolute top-4 right-4 w-10 h-10 rounded-full bg-slate-800/90 hover:bg-slate-700 text-white border border-slate-700 flex items-center justify-center transition-all cursor-pointer shadow-md hover:scale-105 active:scale-95" title="ปิดหน้าต่าง">
            <i class="ph-bold ph-x text-lg"></i>
        </button>
        <img id="lightboxImg" src="" alt="ภาพสินค้าขยาย" class="max-h-[82vh] w-auto max-w-full object-contain rounded-2xl drop-shadow-2xl">
    </div>
</div>

<script>
// Showcase photo selection for thumbnails (Louis Vuitton style)
function selectShowcasePhoto(type, imgSrc, btnElement) {
    const hero = document.getElementById(`${type}_hero_photo`);
    if (hero) {
        hero.style.opacity = '0.3';
        hero.style.transform = 'scale(0.97)';
        setTimeout(() => {
            hero.src = imgSrc;
            hero.style.opacity = '1';
            hero.style.transform = 'scale(1)';
        }, 120);
    }
    document.querySelectorAll(`.${type}-thumb-btn`).forEach(b => {
        b.className = `${type}-thumb-btn w-14 h-14 sm:w-16 sm:h-16 rounded-2xl border-2 border-slate-200 hover:border-slate-300 opacity-60 hover:opacity-100 overflow-hidden bg-white p-1 transition-all cursor-pointer shrink-0`;
    });
    if (btnElement) {
        btnElement.className = `${type}-thumb-btn w-14 h-14 sm:w-16 sm:h-16 rounded-2xl border-2 ${type === 'polo' ? 'border-orange-500 ring-2 ring-orange-500/20 shadow-xs' : 'border-amber-500 ring-2 ring-amber-500/20 shadow-xs'} overflow-hidden bg-white p-1 transition-all cursor-pointer shrink-0 opacity-100`;
    }
}

// Lightbox Modal for Full-res Photo Inspection
function openPhotoLightbox(src) {
    if (!src) return;
    const m = document.getElementById('photoLightboxModal');
    const img = document.getElementById('lightboxImg');
    if (m && img) {
        img.src = src;
        m.classList.remove('hidden');
        m.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
}

function closePhotoLightbox() {
    const m = document.getElementById('photoLightboxModal');
    if (m) {
        m.classList.add('hidden');
        m.classList.remove('flex');
        document.body.style.overflow = '';
    }
}

// Artwork Side Switcher (Front / Back toggle for shirts without real photos)
function toggleArtworkSide(type, side) {
    const isPolo = type === 'polo';
    const activeColor = isPolo ? 'bg-orange-500 text-white shadow-xs' : 'bg-amber-500 text-white shadow-xs';
    const inactiveColor = 'text-slate-600 hover:text-slate-900';
    
    const frontEl = document.getElementById(`${type}_art_front`);
    const backEl  = document.getElementById(`${type}_art_back`);
    const btnF    = document.getElementById(`${type}_art_btn_front`);
    const btnB    = document.getElementById(`${type}_art_btn_back`);

    if (side === 'front') {
        if (frontEl) { frontEl.classList.remove('hidden'); frontEl.classList.add('flex'); }
        if (backEl)  { backEl.classList.add('hidden'); backEl.classList.remove('flex'); }
        if (btnF) btnF.className = `px-3.5 py-1 rounded-full text-xs font-bold transition-all cursor-pointer ${activeColor}`;
        if (btnB) btnB.className = `px-3.5 py-1 rounded-full text-xs font-bold transition-all cursor-pointer ${inactiveColor}`;
    } else {
        if (frontEl) { frontEl.classList.add('hidden'); frontEl.classList.remove('flex'); }
        if (backEl)  { backEl.classList.remove('hidden'); backEl.classList.add('flex'); }
        if (btnF) btnF.className = `px-3.5 py-1 rounded-full text-xs font-bold transition-all cursor-pointer ${inactiveColor}`;
        if (btnB) btnB.className = `px-3.5 py-1 rounded-full text-xs font-bold transition-all cursor-pointer ${activeColor}`;
    }
}

// Size Chart Modal
function openSizeChartModal(type) {
    const modal = document.getElementById('sizeChartModal');
    if (modal) {
        modal.classList.remove('hidden');
        modal.classList.add('flex');
        document.body.style.overflow = 'hidden';
    }
}

function closeSizeChartModal() {
    const modal = document.getElementById('sizeChartModal');
    if (modal) {
        modal.classList.add('hidden');
        modal.classList.remove('flex');
        document.body.style.overflow = '';
    }
}

document.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        closePhotoLightbox();
        closeSizeChartModal();
    }
});
</script>
</body>

</html>
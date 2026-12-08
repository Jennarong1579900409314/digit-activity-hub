    <!-- Footer Section (Minimalist Linear Pro) -->
    <footer class="w-full mt-auto relative z-10 pb-[100px] md:pb-12 pt-10 md:pt-12 border-t border-slate-200 dark:border-slate-800 print:hidden lp-canvas">
        <div class="max-w-[1700px] 2xl:max-w-[1920px] mx-auto px-4 sm:px-6 flex flex-col items-center justify-center text-center gap-3">
            <!-- Institutional Emblem & Status Pill -->
            <div class="flex flex-wrap items-center justify-center gap-2">
                <div class="w-8 h-8 rounded-lg bg-indigo-600 text-white flex items-center justify-center shadow-sm">
                    <i class="ph-bold ph-graduation-cap text-base"></i>
                </div>
                <div class="lp-badge-indigo inline-flex items-center gap-2 px-3.5 py-1 rounded-full text-xs sm:text-sm">
                    <span class="w-1.5 h-1.5 rounded-full bg-indigo-500 animate-pulse"></span>
                    <span>ระบบจัดการกิจกรรมนักศึกษา (DIGIT.CRRU)</span>
                </div>
            </div>

            <!-- Main Faculty Heading -->
            <h3 class="text-[11px] sm:text-sm md:text-base font-semibold lp-text-title tracking-tight leading-relaxed whitespace-nowrap">
                ฝ่ายกิจการนักศึกษา คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย
            </h3>

            <!-- Quick Links & Institutional Note -->
            <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-1 text-[11px] sm:text-xs lp-text-muted font-medium">
                <a href="<?= app_url('about.php') ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">เกี่ยวกับระบบ</a>
                <span class="opacity-40">•</span>
                <a href="<?= app_url('manual.php') ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">คู่มือใช้งาน</a>
                <span class="opacity-40">•</span>
                <a href="<?= app_url('eligibility.php') ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">เกณฑ์กิจกรรม</a>
                <span class="opacity-40">•</span>
                <a href="<?= app_url('contact.php') ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">ติดต่อสอบถาม</a>
                <span class="opacity-40">•</span>
                <a href="<?= app_url('admin/login.php') ?>" class="hover:text-indigo-600 dark:hover:text-indigo-400 transition-colors">สำหรับผู้ดูแลระบบ</a>
            </div>

            <!-- Subtle Copyright Note -->
            <p class="text-[11px] sm:text-xs lp-text-muted font-normal mt-0.5">
                © 2026 Faculty of Digital Technology, Chiang Rai Rajabhat University. All rights reserved.
            </p>
        </div>
    </footer>


    <!-- Load Main App JS (Inlined for 0ms execution & Private DNS resilience) -->
    <script>
<?php @readfile(__DIR__ . '/../assets/js/main.js'); ?>
    </script>


    <!-- Global Settings & Popup Script -->
    <style>
        .gp-header-row {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 0.85rem;
        }
        .gp-title {
            font-size: 1.125rem;
            line-height: 1.4;
            font-weight: 700;
            letter-spacing: -0.01em;
            color: #0f172a;
            margin: 0;
            word-break: break-word;
            text-wrap: balance;
        }
        .dark .gp-title { color: #f8fafc; }
        .gp-slide-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.22rem 0.65rem;
            border-radius: 9999px;
            font-size: 0.7rem;
            font-weight: 600;
            white-space: nowrap;
            background: #eef2ff;
            color: #4338ca;
            border: 1px solid #c7d2fe;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }
        .dark .gp-slide-pill {
            background: rgba(67, 56, 202, 0.25);
            color: #c7d2fe;
            border-color: rgba(129, 140, 248, 0.35);
        }
        .gp-msg-card {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-left: 3.5px solid #4f46e5;
            border-radius: 1rem;
            padding: 0.9rem 1rem;
            transition: opacity 0.2s ease;
        }
        .dark .gp-msg-card {
            background: rgba(30, 41, 59, 0.72);
            border-color: rgba(71, 85, 105, 0.65);
            border-left-color: #818cf8;
        }
        .gp-msg-headline {
            font-size: 0.94rem;
            line-height: 1.55;
            font-weight: 600;
            color: #1e293b;
            text-wrap: pretty;
            overflow-wrap: anywhere;
            margin: 0;
        }
        .dark .gp-msg-headline { color: #f1f5f9; }
        .gp-msg-body {
            font-size: 0.9rem;
            line-height: 1.72;
            font-weight: 400;
            color: #334155;
            white-space: pre-line;
            text-wrap: pretty;
            overflow-wrap: anywhere;
        }
        .dark .gp-msg-body { color: #cbd5e1; }
        .gp-meta-list {
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            margin-top: 0.7rem;
            padding-top: 0.65rem;
            border-top: 1px dashed #cbd5e1;
        }
        .dark .gp-meta-list { border-top-color: rgba(100, 116, 139, 0.45); }
        .gp-meta-item {
            display: flex;
            align-items: flex-start;
            gap: 0.5rem;
            font-size: 0.84rem;
            line-height: 1.5;
            color: #475569;
            text-wrap: pretty;
        }
        .dark .gp-meta-item { color: #cbd5e1; }
        .gp-meta-icon {
            width: 1.25rem;
            height: 1.25rem;
            border-radius: 0.4rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.78rem;
            flex-shrink: 0;
            margin-top: 0.1rem;
        }
        .gp-meta-icon-date { background: #eef2ff; color: #4f46e5; }
        .gp-meta-icon-loc  { background: #fef2f2; color: #dc2626; }
        .gp-meta-icon-time { background: #fffbeb; color: #d97706; }
        .dark .gp-meta-icon-date { background: rgba(79, 70, 229, 0.25); color: #a5b4fc; }
        .dark .gp-meta-icon-loc  { background: rgba(220, 38, 38, 0.22); color: #fca5a5; }
        .dark .gp-meta-icon-time { background: rgba(217, 119, 6, 0.22); color: #fcd34d; }
        .gp-tag-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.35rem;
            margin-bottom: 0.5rem;
        }
        .gp-tag-mandatory {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.18rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #fff1f2;
            color: #be123c;
            border: 1px solid #fecdd3;
        }
        .dark .gp-tag-mandatory {
            background: rgba(190, 18, 60, 0.22);
            color: #fda4af;
            border-color: rgba(251, 113, 133, 0.35);
        }
        .gp-tag-elective {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.18rem 0.6rem;
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
        }
        .dark .gp-tag-elective {
            background: rgba(4, 120, 87, 0.22);
            color: #6ee7b7;
            border-color: rgba(52, 211, 153, 0.35);
        }
        @media (min-width: 640px) {
            .gp-title { font-size: 1.25rem; }
            .gp-msg-card { padding: 1rem 1.15rem; }
            .gp-msg-headline { font-size: 0.98rem; }
        }
    </style>

    <div id="global-emergency-popup" class="hidden fixed inset-0 bg-slate-900/80 backdrop-blur-md z-[200] flex items-center justify-center p-3 sm:p-4">
        <div class="bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 rounded-3xl overflow-hidden max-w-lg w-full max-h-[92vh] flex flex-col relative shadow-2xl scale-0 transition-transform duration-300" id="global-popup-box">
            <button type="button" onclick="closeEmergencyPopup()" class="absolute top-3 right-3 w-8 h-8 sm:w-9 sm:h-9 bg-black/45 hover:bg-black/65 backdrop-blur-md rounded-full text-white flex items-center justify-center transition-colors z-20 cursor-pointer" aria-label="ปิดประกาศ"><i class="ph-bold ph-x text-sm sm:text-base"></i></button>
            
            <div class="overflow-y-auto flex-1">
                <div id="global-popup-img-container" class="w-full bg-slate-900/5 dark:bg-slate-950/60 hidden relative flex items-center justify-center select-none overflow-hidden group">
                    <img id="global-popup-img" src="" onclick="openStudentPopupLightbox()" class="w-full max-h-[52vh] object-contain transition-opacity duration-300 cursor-pointer" alt="Popup Image" title="คลิกเพื่อดูภาพขนาดเต็ม (Zoom)">
                    
                    <!-- Floating Zoom Badge -->
                    <button type="button" onclick="openStudentPopupLightbox()" class="absolute bottom-2.5 right-2.5 px-2.5 py-1 rounded-full bg-black/55 hover:bg-indigo-600 backdrop-blur-md text-white text-[11px] font-semibold flex items-center gap-1 transition-all shadow-md z-10 active:scale-95 cursor-pointer" title="คลิกเพื่อดูภาพขยาย">
                        <i class="ph-bold ph-magnifying-glass-plus text-xs"></i>
                        <span>ขยายภาพ</span>
                    </button>

                    <!-- Slide Counter Badge -->
                    <div id="global-popup-counter" class="hidden absolute top-3 left-3 px-2.5 py-0.5 rounded-full bg-black/50 backdrop-blur-md text-white text-[11px] font-bold z-10">
                        1 / 1
                    </div>

                    <!-- Prev / Next Buttons -->
                    <button type="button" id="global-popup-prev" onclick="stepGlobalPopupSlide(-1)" class="hidden absolute left-2.5 top-1/2 -translate-y-1/2 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/40 hover:bg-black/65 backdrop-blur-md text-white flex items-center justify-center transition-all z-10 cursor-pointer" aria-label="Previous Slide">
                        <i class="ph-bold ph-caret-left text-base sm:text-lg"></i>
                    </button>
                    <button type="button" id="global-popup-next" onclick="stepGlobalPopupSlide(1)" class="hidden absolute right-2.5 top-1/2 -translate-y-1/2 w-8 h-8 sm:w-9 sm:h-9 rounded-full bg-black/40 hover:bg-black/65 backdrop-blur-md text-white flex items-center justify-center transition-all z-10 cursor-pointer" aria-label="Next Slide">
                        <i class="ph-bold ph-caret-right text-base sm:text-lg"></i>
                    </button>

                    <!-- Pagination Dots -->
                    <div id="global-popup-dots" class="hidden absolute bottom-2.5 left-1/2 -translate-x-1/2 flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-black/45 backdrop-blur-xs z-10">
                    </div>
                </div>

                <div class="p-5 sm:p-6">
                    <div class="gp-header-row">
                        <h3 class="gp-title" id="global-popup-title">ประกาศจากระบบ</h3>
                        <span id="global-popup-slide-pill" class="gp-slide-pill hidden">
                            <i class="ph-fill ph-megaphone-simple"></i>
                            <span id="global-popup-slide-pill-text">สไลด์ 1 / 1</span>
                        </span>
                    </div>
                    
                    <div class="space-y-2.5 mb-5" id="global-popup-msg-list">
                        <!-- Messages will be injected here -->
                    </div>
                    
                    <button type="button" onclick="closeEmergencyPopup()" class="w-full py-3 sm:py-3.5 bg-indigo-600 hover:bg-indigo-700 text-white font-bold text-sm sm:text-base rounded-xl transition-colors shadow-sm cursor-pointer">รับทราบ</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        window.globalSettings = null;
        window._globalPopupSlides = [];
        window._globalPopupMessages = [];
        window._globalPopupSyncMessages = true;
        window._globalPopupIdx = 0;
        window._globalPopupTimer = null;
        window._globalPopupFadeTimer = null;
        window._globalPopupAutoLoop = true;
        window._globalPopupIntervalMs = 3500;

        window.isGlobalPopupPairedMode = function() {
            const slides = window._globalPopupSlides || [];
            const messages = (window._globalPopupMessages || []).filter(m => typeof m === 'string');
            const nonEmptyCount = messages.filter(m => m.trim() !== '').length;
            return Boolean(window._globalPopupSyncMessages) && slides.length > 1 && nonEmptyCount > 1;
        };

        window.getGlobalPopupCaptionForSlide = function(idx) {
            const messages = window._globalPopupMessages || [];
            const exact = (typeof messages[idx] === 'string') ? messages[idx].trim() : '';
            if (exact !== '') return exact;
            return '';
        };

        window._escapePopupText = function(str) {
            return String(str ?? '').replace(/[&<>"']/g, ch => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));
        };

        window.formatGlobalPopupMessageCard = function(rawMsg) {
            const cleanedLines = String(rawMsg || '')
                .replace(/\r\n/g, '\n')
                .split('\n')
                .map(l => l.trim().replace(/\s{2,}/g, ' '))
                .filter(l => l !== '');

            const card = document.createElement('div');
            card.className = 'gp-msg-card';
            if (cleanedLines.length === 0) return card;

            const joined = cleanedLines.join('\n');
            // If admin intentionally wrote HTML markup, keep it intact inside the clean card
            if (/<[a-z][\s\S]*>/i.test(joined)) {
                const body = document.createElement('div');
                body.className = 'gp-msg-body';
                body.innerHTML = joined;
                card.appendChild(body);
                return card;
            }

            // Extract standalone or trailing activity-type tags such as (กิจกรรมบังคับ) / (กิจกรรมทางเลือก)
            const tags = [];
            const bodyLines = [];
            cleanedLines.forEach(line => {
                if (/^\(?\s*กิจกรรมบังคับ\s*\)?$/.test(line)) {
                    tags.push({ type: 'mandatory', text: 'กิจกรรมบังคับ' });
                    return;
                }
                if (/^\(?\s*กิจกรรมทางเลือก\s*\)?$/.test(line)) {
                    tags.push({ type: 'elective', text: 'กิจกรรมทางเลือก' });
                    return;
                }
                let updated = line;
                if (/\(\s*กิจกรรมบังคับ\s*\)/.test(updated)) {
                    tags.push({ type: 'mandatory', text: 'กิจกรรมบังคับ' });
                    updated = updated.replace(/\(\s*กิจกรรมบังคับ\s*\)/g, '').trim();
                }
                if (/\(\s*กิจกรรมทางเลือก\s*\)/.test(updated)) {
                    tags.push({ type: 'elective', text: 'กิจกรรมทางเลือก' });
                    updated = updated.replace(/\(\s*กิจกรรมทางเลือก\s*\)/g, '').trim();
                }
                if (updated !== '') bodyLines.push(updated);
            });

            if (tags.length > 0) {
                const tagRow = document.createElement('div');
                tagRow.className = 'gp-tag-row';
                tags.forEach(t => {
                    const pill = document.createElement('span');
                    pill.className = t.type === 'mandatory' ? 'gp-tag-mandatory' : 'gp-tag-elective';
                    pill.innerHTML = t.type === 'mandatory'
                        ? `<i class="ph-fill ph-star"></i><span>${window._escapePopupText(t.text)}</span>`
                        : `<i class="ph-fill ph-check-circle"></i><span>${window._escapePopupText(t.text)}</span>`;
                    tagRow.appendChild(pill);
                });
                card.appendChild(tagRow);
            }

            const fullText = bodyLines.join(' ');
            // Smart structured extraction for Thai event announcements (Title + Date + Location + Time)
            let headline = '';
            let dateStr = '';
            let locStr = '';
            let timeStr = '';
            let extraNotes = [];

            const dateRe = /(ระหว่างวันที่|ในวันที่|วันที่)\s+(.+?)(?=\s+ณ\s+|\s+(?:เริ่มลงทะเบียน|เริ่มเวลา|เวลา|ตั้งแต่เวลา)\s+|$)/;
            const dateMatch = fullText.match(dateRe);
            if (dateMatch && dateMatch.index > 0) {
                headline = fullText.slice(0, dateMatch.index).trim();
                dateStr = (dateMatch[1] + ' ' + dateMatch[2]).trim();
                let rest = fullText.slice(dateMatch.index + dateMatch[0].length).trim();

                const locRe = /^ณ\s+(.+?)(?=\s+(?:เริ่มลงทะเบียน|เริ่มเวลา|เวลา|ตั้งแต่เวลา)\s+|$)/;
                const locMatch = rest.match(locRe);
                if (locMatch) {
                    locStr = locMatch[1].trim();
                    rest = rest.slice(locMatch[0].length).trim();
                }

                const timeRe = /^((?:เริ่มลงทะเบียน|เริ่มเวลา|เวลา|ตั้งแต่เวลา)\s+.+)$/;
                const timeMatch = rest.match(timeRe);
                if (timeMatch) {
                    timeStr = timeMatch[1].trim();
                    rest = '';
                }
                if (rest !== '') {
                    extraNotes.push(rest);
                }
            }

            if (headline && (dateStr || locStr || timeStr)) {
                const hEl = document.createElement('p');
                hEl.className = 'gp-msg-headline';
                hEl.textContent = headline;
                card.appendChild(hEl);

                const metaList = document.createElement('div');
                metaList.className = 'gp-meta-list';

                if (dateStr) {
                    metaList.innerHTML += `
                        <div class="gp-meta-item">
                            <span class="gp-meta-icon gp-meta-icon-date"><i class="ph-fill ph-calendar-blank"></i></span>
                            <span>${window._escapePopupText(dateStr)}</span>
                        </div>
                    `;
                }
                if (locStr) {
                    metaList.innerHTML += `
                        <div class="gp-meta-item">
                            <span class="gp-meta-icon gp-meta-icon-loc"><i class="ph-fill ph-map-pin"></i></span>
                            <span>${window._escapePopupText(locStr)}</span>
                        </div>
                    `;
                }
                if (timeStr) {
                    metaList.innerHTML += `
                        <div class="gp-meta-item">
                            <span class="gp-meta-icon gp-meta-icon-time"><i class="ph-fill ph-clock"></i></span>
                            <span>${window._escapePopupText(timeStr)}</span>
                        </div>
                    `;
                }
                extraNotes.forEach(note => {
                    metaList.innerHTML += `
                        <div class="gp-meta-item">
                            <span class="gp-meta-icon gp-meta-icon-date"><i class="ph-bold ph-info"></i></span>
                            <span>${window._escapePopupText(note)}</span>
                        </div>
                    `;
                });
                card.appendChild(metaList);
            } else {
                const body = document.createElement('div');
                body.className = 'gp-msg-body';
                body.textContent = bodyLines.join('\n');
                card.appendChild(body);
            }

            return card;
        };

        window.renderGlobalPopupMessages = function() {
            const msgList = document.getElementById('global-popup-msg-list');
            const slidePill = document.getElementById('global-popup-slide-pill');
            const slidePillText = document.getElementById('global-popup-slide-pill-text');
            if (!msgList) return;
            const slides = window._globalPopupSlides || [];
            const messages = window._globalPopupMessages || [];
            msgList.innerHTML = '';

            if (window.isGlobalPopupPairedMode()) {
                const idx = window._globalPopupIdx || 0;
                const matchedMsg = window.getGlobalPopupCaptionForSlide(idx);
                const fallbackMsg = matchedMsg || (messages.find(m => typeof m === 'string' && m.trim() !== '') || '').trim();

                if (slidePill && slidePillText) {
                    slidePillText.textContent = `สไลด์ ${idx + 1} / ${slides.length}`;
                    slidePill.classList.remove('hidden');
                }
                if (fallbackMsg !== '') {
                    msgList.appendChild(window.formatGlobalPopupMessageCard(fallbackMsg));
                }
            } else {
                if (slidePill) slidePill.classList.add('hidden');
                messages.forEach((msg) => {
                    if (typeof msg !== 'string' || msg.trim() === '') return;
                    msgList.appendChild(window.formatGlobalPopupMessageCard(msg));
                });
            }
        };

        window.renderGlobalPopupSlide = function(immediate = false) {
            const slides = window._globalPopupSlides || [];
            if (slides.length === 0) return;
            if (window._globalPopupIdx < 0 || window._globalPopupIdx >= slides.length) {
                window._globalPopupIdx = 0;
            }
            const targetIdx = window._globalPopupIdx;
            const targetSrc = slides[targetIdx];
            const imgEl = document.getElementById('global-popup-img');
            const counterEl = document.getElementById('global-popup-counter');
            const dotsEl = document.getElementById('global-popup-dots');

            if (window._globalPopupFadeTimer) {
                clearTimeout(window._globalPopupFadeTimer);
                window._globalPopupFadeTimer = null;
            }

            if (imgEl) {
                if (immediate) {
                    imgEl.src = targetSrc;
                    imgEl.style.opacity = '1';
                } else {
                    imgEl.style.opacity = '0.25';
                    window._globalPopupFadeTimer = setTimeout(() => {
                        imgEl.src = targetSrc;
                        imgEl.style.opacity = '1';
                        window._globalPopupFadeTimer = null;
                    }, 110);
                }
            }
            if (counterEl && slides.length > 1) {
                counterEl.textContent = `${targetIdx + 1} / ${slides.length}`;
            }
            if (dotsEl && slides.length > 1) {
                dotsEl.innerHTML = slides.map((_, i) => `
                    <button type="button" onclick="setGlobalPopupSlide(${i})" class="h-2 rounded-full transition-all ${i === targetIdx ? 'w-5 bg-white' : 'w-2 bg-white/50 hover:bg-white/80'}" aria-label="Slide ${i + 1}"></button>
                `).join('');
            }
            window.renderGlobalPopupMessages();
        };

        window.startGlobalPopupLoop = function() {
            if (window._globalPopupTimer) {
                clearInterval(window._globalPopupTimer);
                window._globalPopupTimer = null;
            }
            const slides = window._globalPopupSlides || [];
            if (slides.length <= 1 || !window._globalPopupAutoLoop) return;
            window._globalPopupTimer = setInterval(() => {
                window._globalPopupIdx = (window._globalPopupIdx + 1) % slides.length;
                window.renderGlobalPopupSlide();
            }, window._globalPopupIntervalMs || 3500);
        };

        window.stepGlobalPopupSlide = function(delta) {
            const slides = window._globalPopupSlides || [];
            if (slides.length <= 1) return;
            window._globalPopupIdx = (window._globalPopupIdx + delta + slides.length) % slides.length;
            window.renderGlobalPopupSlide();
            window.startGlobalPopupLoop();
        };

        window.setGlobalPopupSlide = function(idx) {
            const slides = window._globalPopupSlides || [];
            if (idx < 0 || idx >= slides.length) return;
            window._globalPopupIdx = idx;
            window.renderGlobalPopupSlide();
            window.startGlobalPopupLoop();
        };

        document.addEventListener('DOMContentLoaded', async () => {
            try {
                const res = await window.apiCall('getPublicSettings');
                if(res.success && res.data) {
                    window.globalSettings = res.data;
                    
                    // Show Popup if enabled and not seen yet in this session
                    if(window.globalSettings.settings && window.globalSettings.settings.popupSettings && window.globalSettings.settings.popupSettings.enabled) {
                        if(!sessionStorage.getItem('popup_seen')) {
                            const pSettings = window.globalSettings.settings.popupSettings;
                            
                            // Title
                            document.getElementById('global-popup-title').innerText = pSettings.title || 'ประกาศจากระบบ';
                            
                            // Images (Multi-slide & Auto-loop support)
                            let slides = [];
                            if (Array.isArray(pSettings.imageUrls) && pSettings.imageUrls.length > 0) {
                                slides = pSettings.imageUrls.filter(Boolean);
                            } else if (pSettings.imageUrl) {
                                slides = [pSettings.imageUrl];
                            }
                            window._globalPopupSlides = slides;
                            window._globalPopupMessages = Array.isArray(pSettings.messages) ? pSettings.messages : [];
                            window._globalPopupSyncMessages = pSettings.syncMessageWithSlide !== undefined ? Boolean(pSettings.syncMessageWithSlide) : true;
                            window._globalPopupIdx = 0;
                            window._globalPopupAutoLoop = pSettings.autoLoop !== undefined ? Boolean(pSettings.autoLoop) : true;
                            window._globalPopupIntervalMs = parseInt(pSettings.slideInterval, 10) || 3500;

                            const imgContainer = document.getElementById('global-popup-img-container');
                            const counterEl = document.getElementById('global-popup-counter');
                            const prevBtn = document.getElementById('global-popup-prev');
                            const nextBtn = document.getElementById('global-popup-next');
                            const dotsEl = document.getElementById('global-popup-dots');

                            if (slides.length > 0) {
                                document.getElementById('global-popup-img').src = slides[0];
                                imgContainer.classList.remove('hidden');

                                if (slides.length > 1) {
                                    counterEl.textContent = `1 / ${slides.length}`;
                                    counterEl.classList.remove('hidden');
                                    prevBtn.classList.remove('hidden');
                                    nextBtn.classList.remove('hidden');
                                    dotsEl.classList.remove('hidden');
                                    window.renderGlobalPopupSlide(true);
                                    window.startGlobalPopupLoop();

                                    // Pause on hover / touch & support swipe on mobile
                                    let touchStartX = 0;
                                    imgContainer.onmouseenter = () => { if (window._globalPopupTimer) clearInterval(window._globalPopupTimer); };
                                    imgContainer.onmouseleave = () => { window.startGlobalPopupLoop(); };
                                    imgContainer.ontouchstart = (e) => {
                                        if (window._globalPopupTimer) clearInterval(window._globalPopupTimer);
                                        if (e.touches && e.touches[0]) touchStartX = e.touches[0].clientX;
                                    };
                                    imgContainer.ontouchend = (e) => {
                                        if (e.changedTouches && e.changedTouches[0] && touchStartX) {
                                            const diffX = e.changedTouches[0].clientX - touchStartX;
                                            if (Math.abs(diffX) > 40) {
                                                window.stepGlobalPopupSlide(diffX < 0 ? 1 : -1);
                                            }
                                        }
                                        touchStartX = 0;
                                        window.startGlobalPopupLoop();
                                    };
                                } else {
                                    counterEl.classList.add('hidden');
                                    prevBtn.classList.add('hidden');
                                    nextBtn.classList.add('hidden');
                                    dotsEl.classList.add('hidden');
                                    window.renderGlobalPopupMessages();
                                }
                            } else {
                                imgContainer.classList.add('hidden');
                                window.renderGlobalPopupMessages();
                            }

                            const popup = document.getElementById('global-emergency-popup');
                            const box = document.getElementById('global-popup-box');
                            popup.classList.remove('hidden');
                            setTimeout(() => { box.classList.remove('scale-0'); box.classList.add('scale-100'); }, 10);
                        }
                    }

                    // Dispatch custom event when settings are ready
                    document.dispatchEvent(new Event('SettingsLoaded'));
                }
            } catch(e) { console.error("Could not fetch global settings", e); }
        });

        window.closeEmergencyPopup = function() {
            if (window._globalPopupTimer) {
                clearInterval(window._globalPopupTimer);
                window._globalPopupTimer = null;
            }
            if (window._globalPopupFadeTimer) {
                clearTimeout(window._globalPopupFadeTimer);
                window._globalPopupFadeTimer = null;
            }
            sessionStorage.setItem('popup_seen', 'true');
            const box = document.getElementById('global-popup-box');
            box.classList.remove('scale-100');
            box.classList.add('scale-0');
            setTimeout(() => {
                document.getElementById('global-emergency-popup').classList.add('hidden');
            }, 300);
        }

        /* Student-Facing Popup Lightbox Viewer */
        window.openStudentPopupLightbox = function(idx = -1) {
            const slides = window._globalPopupSlides || [];
            if (slides.length === 0) return;
            if (idx < 0) idx = window._globalPopupIdx || 0;
            if (window._globalPopupTimer) {
                clearInterval(window._globalPopupTimer);
                window._globalPopupTimer = null;
            }

            let lightbox = document.getElementById('student-popup-lightbox-modal');
            if (!lightbox) {
                lightbox = document.createElement('div');
                lightbox.id = 'student-popup-lightbox-modal';
                lightbox.className = 'fixed inset-0 z-[250] bg-slate-950/95 backdrop-blur-md flex flex-col justify-between p-3 sm:p-6 transition-all duration-300 select-none';
                document.body.appendChild(lightbox);
            }

            lightbox._currentIdx = idx;

            function renderStudentLightbox() {
                const curIdx = lightbox._currentIdx;
                const total = slides.length;
                const curSrc = slides[curIdx];
                const captionText = window.isGlobalPopupPairedMode() ? window.getGlobalPopupCaptionForSlide(curIdx) : '';

                lightbox.innerHTML = `
                    <!-- Top Bar -->
                    <div class="flex items-center justify-between text-white z-20 shrink-0 mb-2">
                        <div class="flex items-center gap-2 sm:gap-3">
                            <span class="px-3 py-1 rounded-full bg-white/10 border border-white/20 text-xs sm:text-sm font-bold backdrop-blur-xs flex items-center gap-1.5">
                                <i class="ph-bold ph-images text-blue-400"></i>
                                <span>รูปภาพ ${curIdx + 1} จาก ${total}</span>
                            </span>
                            <a href="${curSrc}" target="_blank" rel="noopener noreferrer" class="px-3 py-1 rounded-full bg-white/10 hover:bg-white/20 border border-white/20 text-xs sm:text-sm font-semibold transition-colors flex items-center gap-1.5" title="เปิดดูภาพต้นฉบับในแท็บใหม่">
                                <i class="ph-bold ph-arrow-square-out text-sm"></i>
                                <span>เปิดแท็บใหม่</span>
                            </a>
                        </div>
                        <button type="button" onclick="closeStudentPopupLightbox()" class="w-10 h-10 rounded-full bg-white/10 hover:bg-red-600 text-white flex items-center justify-center transition-colors shadow-lg active:scale-95" title="ปิดหน้าต่าง (Esc)">
                            <i class="ph-bold ph-x text-xl"></i>
                        </button>
                    </div>

                    <!-- Image Viewport -->
                    <div class="flex-1 flex items-center justify-center relative overflow-hidden my-auto w-full px-2" onclick="if(event.target===this) closeStudentPopupLightbox()">
                        ${total > 1 ? `
                        <button type="button" onclick="stepStudentPopupLightbox(-1)" class="absolute left-2 sm:left-4 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-13 sm:h-13 rounded-full bg-black/60 hover:bg-blue-600 text-white flex items-center justify-center transition-all z-20 shadow-xl active:scale-95" title="ภาพก่อนหน้า">
                            <i class="ph-bold ph-caret-left text-xl sm:text-2xl"></i>
                        </button>
                        <button type="button" onclick="stepStudentPopupLightbox(1)" class="absolute right-2 sm:right-4 top-1/2 -translate-y-1/2 w-11 h-11 sm:w-13 sm:h-13 rounded-full bg-black/60 hover:bg-blue-600 text-white flex items-center justify-center transition-all z-20 shadow-xl active:scale-95" title="ภาพถัดไป">
                            <i class="ph-bold ph-caret-right text-xl sm:text-2xl"></i>
                        </button>
                        ` : ''}
                        <img src="${curSrc}" class="max-h-[75vh] max-w-[94vw] object-contain rounded-2xl shadow-2xl transition-all duration-200" alt="Full Image">
                    </div>

                    <!-- Bottom Caption & Dots -->
                    <div class="flex flex-col items-center justify-center gap-2 pt-2 z-20 shrink-0">
                        ${captionText ? `<div class="max-w-2xl px-4 py-2 rounded-xl bg-black/60 border border-white/15 text-white/95 text-xs sm:text-sm text-center leading-relaxed whitespace-pre-wrap">${captionText}</div>` : ''}
                        ${total > 1 ? `
                        <div class="flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-black/50 backdrop-blur-xs border border-white/10">
                            ${slides.map((_, i) => `
                                <button type="button" onclick="setStudentPopupLightbox(${i})" class="h-2 rounded-full transition-all ${i === curIdx ? 'w-6 bg-blue-500' : 'w-2 bg-white/40 hover:bg-white/80'}" title="สไลด์ ${i + 1}"></button>
                            `).join('')}
                        </div>
                        ` : '<div class="text-[11px] text-white/60">แตะที่ว่างหรือกากบาทเพื่อปิด</div>'}
                    </div>
                `;
            }

            lightbox._render = renderStudentLightbox;
            renderStudentLightbox();
            lightbox.classList.remove('hidden');

            if (lightbox._keyHandler) {
                window.removeEventListener('keydown', lightbox._keyHandler);
            }
            lightbox._keyHandler = function(e) {
                if (e.key === 'Escape') closeStudentPopupLightbox();
                else if (e.key === 'ArrowLeft') stepStudentPopupLightbox(-1);
                else if (e.key === 'ArrowRight') stepStudentPopupLightbox(1);
            };
            window.addEventListener('keydown', lightbox._keyHandler);
        };

        window.stepStudentPopupLightbox = function(delta) {
            const lightbox = document.getElementById('student-popup-lightbox-modal');
            const slides = window._globalPopupSlides || [];
            if (!lightbox || !slides.length) return;
            lightbox._currentIdx = (lightbox._currentIdx + delta + slides.length) % slides.length;
            window._globalPopupIdx = lightbox._currentIdx;
            window.renderGlobalPopupSlide(true);
            lightbox._render();
        };

        window.setStudentPopupLightbox = function(idx) {
            const lightbox = document.getElementById('student-popup-lightbox-modal');
            const slides = window._globalPopupSlides || [];
            if (!lightbox || !slides.length) return;
            lightbox._currentIdx = idx;
            window._globalPopupIdx = idx;
            window.renderGlobalPopupSlide(true);
            lightbox._render();
        };

        window.closeStudentPopupLightbox = function() {
            const lightbox = document.getElementById('student-popup-lightbox-modal');
            if (lightbox) {
                lightbox.classList.add('hidden');
                if (lightbox._keyHandler) {
                    window.removeEventListener('keydown', lightbox._keyHandler);
                }
                window.startGlobalPopupLoop();
            }
        };

        // --- PWA Service Worker & Install App Logic ---
        let deferredPrompt = null;
        const isIos = () => {
            const userAgent = window.navigator.userAgent.toLowerCase();
            return /iphone|ipad|ipod/.test(userAgent);
        };
        const isInStandaloneMode = () => {
            return ('standalone' in window.navigator) && (window.navigator.standalone) ||
                   window.matchMedia('(display-mode: standalone)').matches;
        };

        if ('serviceWorker' in navigator) {
            // ลงทะเบียน Service Worker ทันทีโดยไม่รอ external script เพื่อป้องกันหน้า Splash ค้าง
            const registerAppServiceWorker = () => {
                navigator.serviceWorker.register('<?= app_url("OneSignalSDKWorker.js?v=21") ?>', { updateViaCache: 'none' })
                    .then(reg => {
                        reg.update().catch(() => {});
                    })
                    .catch(() => {
                        navigator.serviceWorker.register('<?= app_url("sw.js?v=21") ?>', { updateViaCache: 'none' })
                            .then(reg => reg.update().catch(() => {}))
                            .catch(() => {});
                    });
                if ('caches' in window && !window.location.pathname.includes('/admin/')) {
                    caches.open('digit-crru-static-v21').then(cache => {
                        cache.add('<?= app_url("") ?>').catch(() => {});
                        cache.add('<?= app_url("portfolio_login.php") ?>').catch(() => {});
                        cache.add('<?= app_url("eligibility.php") ?>').catch(() => {});
                        cache.add('<?= app_url("news.php") ?>').catch(() => {});
                    }).catch(() => {});
                }
            };
            registerAppServiceWorker();
        }

        const showPwaBanner = () => {
            if (sessionStorage.getItem('pwa_banner_dismissed') === 'true') return;
            const revealBanner = () => {
                if (sessionStorage.getItem('pwa_banner_dismissed') === 'true') return;
                const banner = document.getElementById('pwa-floating-banner');
                if (banner && !isInStandaloneMode()) {
                    setTimeout(() => {
                        banner.classList.remove('hidden');
                        banner.classList.add('flex');
                    }, 1200);
                }
            };
            // Defer PWA prompt until Cookie Banner is handled so overlays never stack on mobile
            if (!localStorage.getItem('cookie_consent_accepted') && sessionStorage.getItem('cookie_banner_dismissed') !== 'true') {
                window.addEventListener('digit:cookie-banner-closed', revealBanner, { once: true });
                return;
            }
            revealBanner();
        };

        window.dismissPwaBanner = function() {
            sessionStorage.setItem('pwa_banner_dismissed', 'true');
            const banner = document.getElementById('pwa-floating-banner');
            if (banner) {
                banner.classList.add('hidden');
                banner.classList.remove('flex');
            }
        };

        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredPrompt = e;
            const btn = document.getElementById('pwa-install-btn');
            if (btn && !isInStandaloneMode()) {
                btn.classList.remove('hidden');
                btn.classList.add('flex');
            }
            showPwaBanner();
        });

        document.addEventListener('DOMContentLoaded', () => {
            const btn = document.getElementById('pwa-install-btn');
            // Show button and banner on iOS if not installed
            if (isIos() && !isInStandaloneMode()) {
                if (btn) {
                    btn.classList.remove('hidden');
                    btn.classList.add('flex');
                }
                showPwaBanner();
            }
        });

        window.triggerPwaInstall = function() {
            dismissPwaBanner();
            if (deferredPrompt) {
                deferredPrompt.prompt();
                deferredPrompt.userChoice.then((choiceResult) => {
                    if (choiceResult.outcome === 'accepted') {
                        const btn = document.getElementById('pwa-install-btn');
                        if (btn) btn.classList.add('hidden');
                    }
                    deferredPrompt = null;
                });
            } else if (isIos()) {
                const modal = document.getElementById('ios-install-modal');
                if (modal) modal.classList.remove('hidden');
            } else {
                Swal.fire({
                    icon: 'info',
                    title: 'วิธีการติดตั้งแอป',
                    html: 'คลิกไอคอน <b class="text-indigo-600">ดาวน์โหลด / ติดตั้งแอป (Install)</b> ที่มุมขวาของแถบที่อยู่เว็บ (URL Bar) ด้านบนในเบราว์เซอร์ของคุณครับ',
                    confirmButtonText: 'รับทราบ',
                    confirmButtonColor: '#4f46e5'
                });
            }
        };

        window.closeIosInstallModal = function() {
            const modal = document.getElementById('ios-install-modal');
            if (modal) modal.classList.add('hidden');
        };
    </script>

    <!-- Floating Install App Banner (Positioned bottom-left so it never overlaps the right-side feedback widget) -->
    <div id="pwa-floating-banner" class="hidden fixed bottom-20 md:bottom-6 left-4 md:left-6 z-[90] max-w-[360px] w-[calc(100%-5rem)] md:w-auto bg-slate-900 dark:bg-[#111114] border border-slate-700 rounded-2xl p-3.5 sm:p-4 shadow-2xl transition-all duration-300">
        <div class="flex items-center justify-between gap-3 w-full">
            <div class="flex items-center gap-3 min-w-0">
                <div class="w-11 h-11 rounded-xl bg-indigo-600 flex items-center justify-center text-white shrink-0">
                    <i class="ph-fill ph-device-mobile-camera text-xl"></i>
                </div>
                <div class="flex flex-col min-w-0">
                    <div class="flex items-center gap-1.5">
                        <span class="font-bold text-white text-sm tracking-tight truncate">ติดตั้งแอป DIGIT.CRRU</span>
                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-indigo-950 text-indigo-300 border border-indigo-700">ฟรี</span>
                    </div>
                    <span class="text-xs text-slate-300 truncate">เข้าใช้งานรวดเร็ว ไม่เปลืองความจำ</span>
                </div>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
                <button type="button" onclick="triggerPwaInstall()" class="lp-btn-primary px-3.5 py-2 text-xs rounded-xl whitespace-nowrap cursor-pointer">
                    ติดตั้งแอป
                </button>
                <button type="button" onclick="dismissPwaBanner()" class="w-7 h-7 rounded-lg text-slate-400 hover:text-white hover:bg-slate-800 flex items-center justify-center transition-colors cursor-pointer" title="ปิดหน้าต่าง">
                    <i class="ph-bold ph-x text-sm"></i>
                </button>
            </div>
        </div>
    </div>

    <!-- iOS PWA Install Guide Modal -->
    <div id="ios-install-modal" class="hidden fixed inset-0 z-[200] flex items-end sm:items-center justify-center p-4 bg-slate-950/75 transition-all duration-300">
        <div class="lp-surface rounded-2xl max-w-md w-full p-6 sm:p-7 shadow-2xl relative overflow-hidden animate-fade-in">
            
            <!-- Top Accent Bar -->
            <div class="absolute top-0 left-0 right-0 h-1 bg-indigo-600"></div>

            <!-- Close Button -->
            <button type="button" onclick="closeIosInstallModal()" class="lp-btn-secondary absolute top-4 right-4 w-8 h-8 rounded-lg flex items-center justify-center transition-colors cursor-pointer" title="ปิดหน้าต่าง">
                <i class="ph-bold ph-x text-sm"></i>
            </button>
            
            <!-- App Header -->
            <div class="flex items-center gap-3.5 mb-5 pt-1">
                <img src="<?= app_url('assets/images/app-icon.svg') ?>" alt="DIGIT.CRRU" class="w-12 h-12 rounded-xl border border-slate-200 dark:border-slate-700 shrink-0 object-contain bg-indigo-600 p-1.5">
                <div class="flex flex-col">
                    <div class="flex items-center gap-1.5">
                        <h3 class="text-lg font-bold lp-text-title tracking-tight">ติดตั้งแอป DIGIT.CRRU</h3>
                        <span class="lp-badge-indigo px-1.5 py-0.5 rounded text-[10px] uppercase leading-none">iOS</span>
                    </div>
                    <p class="text-xs lp-text-muted mt-0.5">เพิ่มลงหน้าจอโฮม (Home Screen) บน iPhone / iPad</p>
                </div>
            </div>

            <!-- Steps List -->
            <div class="space-y-2.5 my-5 text-sm lp-text-body">
                
                <!-- Step 1 -->
                <div class="lp-subcard flex items-center justify-between gap-3 p-3 rounded-xl transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">1</span>
                        <p class="font-medium text-xs sm:text-sm lp-text-title leading-snug">
                            กดปุ่ม <span class="font-bold">แชร์ (Share)</span> ด้านล่างจอ Safari
                        </p>
                    </div>
                    <div class="lp-surface px-2.5 py-1 rounded-lg flex items-center gap-1.5 shrink-0 text-indigo-600 dark:text-indigo-400">
                        <i class="ph-bold ph-export text-base"></i>
                        <span class="text-[11px] font-bold">แชร์</span>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="lp-subcard flex items-center justify-between gap-3 p-3 rounded-xl transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">2</span>
                        <p class="font-medium text-xs sm:text-sm lp-text-title leading-snug">
                            เลื่อนลงมาแล้วเลือก <span class="font-bold">เพิ่มไปยังหน้าจอโฮม</span>
                        </p>
                    </div>
                    <div class="lp-surface px-2.5 py-1 rounded-lg flex items-center gap-1.5 shrink-0 lp-text-title">
                        <i class="ph-bold ph-plus-square text-base text-indigo-600 dark:text-indigo-400"></i>
                        <span class="text-[11px] font-bold">หน้าจอโฮม</span>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="lp-subcard flex items-center justify-between gap-3 p-3 rounded-xl transition-colors">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="w-6 h-6 rounded-lg bg-indigo-600 text-white font-bold text-xs flex items-center justify-center shrink-0">3</span>
                        <p class="font-medium text-xs sm:text-sm lp-text-title leading-snug">
                            กดคำว่า <span class="font-bold text-indigo-600 dark:text-indigo-400">"เพิ่ม (Add)"</span> ที่มุมขวาบน
                        </p>
                    </div>
                    <div class="px-3 py-1 bg-indigo-600 text-white rounded-lg flex items-center gap-1 shrink-0 font-bold text-[11px]">
                        เพิ่ม
                    </div>
                </div>

            </div>

            <!-- Confirm Button -->
            <button type="button" onclick="closeIosInstallModal()" class="lp-btn-primary w-full py-3 text-sm rounded-xl transition-colors flex items-center justify-center gap-2 cursor-pointer">
                <i class="ph-bold ph-check-circle text-lg"></i>
                เข้าใจแล้ว
            </button>
        </div>
    </div>

<script>
    function showPushNotification(title, message) {
        const esc = (str) => String(str ?? '').replace(/[&<>"']/g, (ch) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[ch]));
        const notif = document.createElement('div');
        const now = new Date();
        const timeString = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit' }) + ' น.';
        const dateString = now.toLocaleDateString('th-TH', { day: 'numeric', month: 'short', year: '2-digit' });

        notif.className = 'fixed top-0 left-0 right-0 z-[9999] flex justify-center pointer-events-none px-4 transition-all duration-500 transform -translate-y-full opacity-0';
        notif.innerHTML = `
            <div class="mt-4 sm:mt-6 max-w-md w-full bg-slate-900/95 dark:bg-slate-800/95 backdrop-blur-xl shadow-2xl rounded-[20px] p-4 flex items-start gap-4 pointer-events-auto border border-slate-700/50">
                <div class="flex-shrink-0 w-12 h-12 bg-emerald-500 rounded-full flex items-center justify-center shadow-lg shadow-emerald-500/30">
                    <i class="ph-bold ph-check text-2xl text-white"></i>
                </div>
                <div class="flex-1 pt-0.5">
                    <div class="flex justify-between items-start mb-1 gap-2">
                        <h4 class="font-bold text-white text-[15px] leading-tight">${esc(title)}</h4>
                        <span class="text-[11px] font-bold text-slate-400 mt-0.5 shrink-0">${esc(timeString)}</span>
                    </div>
                    <p class="text-[13px] text-slate-300 leading-snug line-clamp-2">${esc(message)}</p>
                    <div class="mt-2 text-[11px] text-slate-400 font-medium tracking-wide">วันที่ ${esc(dateString)}</div>
                </div>
            </div>
        `;
        
        document.body.appendChild(notif);
        
        setTimeout(() => {
            notif.classList.remove('-translate-y-full', 'opacity-0');
            notif.classList.add('translate-y-0', 'opacity-100');
        }, 50);
        
        setTimeout(() => {
            notif.classList.remove('translate-y-0', 'opacity-100');
            notif.classList.add('-translate-y-full', 'opacity-0');
            setTimeout(() => notif.remove(), 500);
        }, 5000);
    }
</script>

<?php include __DIR__ . '/feedback_widget.php'; ?>
<?php include __DIR__ . '/cookie_banner.php'; ?>
</body>
</html>


/**
 * Shared Check-in, GPS & UI Helpers (DIGIT.CRRU)
 * Centralizes common functions used across home.php, activity.php, and checkin.php
 */
(function (window) {
    'use strict';

    const THAI_MONTHS_FULL = [
        'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน',
        'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'
    ];

    const THAI_MONTHS_SHORT = [
        'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.',
        'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'
    ];

    function escapeHtml(unsafe) {
        return (unsafe ?? '').toString()
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function deg2rad(deg) {
        return deg * (Math.PI / 180);
    }

    /**
     * Calculate distance between two coordinates in kilometers (Haversine formula)
     */
    function getDistanceFromLatLonInKm(lat1, lon1, lat2, lon2) {
        const R = 6371; // Radius of the earth in km
        const dLat = deg2rad(lat2 - lat1);
        const dLon = deg2rad(lon2 - lon1);
        const a =
            Math.sin(dLat / 2) * Math.sin(dLat / 2) +
            Math.cos(deg2rad(lat1)) * Math.cos(deg2rad(lat2)) *
            Math.sin(dLon / 2) * Math.sin(dLon / 2);
        const c = 2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a));
        return R * c;
    }

    /**
     * Calculate distance between two coordinates in meters
     */
    function getDistanceInMeters(lat1, lon1, lat2, lon2) {
        return getDistanceFromLatLonInKm(lat1, lon1, lat2, lon2) * 1000;
    }

    function hasCoordinateValue(value) {
        if (value === null || value === undefined) return false;
        if (typeof value === 'string' && value.trim() === '') return false;
        const parsed = Number(value);
        return Number.isFinite(parsed);
    }

    function normalizeCheckinRadius(radius) {
        const value = Number(radius);
        return Number.isFinite(value) && value > 0 ? Math.round(value) : 500;
    }

    function formatDistanceMetrics(meters) {
        const num = Math.max(0, Math.round(Number(meters) || 0));
        if (num >= 1000) {
            const km = num / 1000;
            const digits = km >= 100 ? 1 : (Number.isInteger(km) ? 0 : 2);
            const kmText = km.toLocaleString('en-US', {
                minimumFractionDigits: km >= 100 ? 1 : 0,
                maximumFractionDigits: digits
            });
            return { value: kmText, unit: 'กม.', full: `${kmText} กม.` };
        }
        const mText = num.toLocaleString('en-US');
        return { value: mText, unit: 'ม.', full: `${mText} ม.` };
    }

    function getThaiNameInitials(fullName) {
        let cleaned = String(fullName || '').trim();
        if (!cleaned) return 'นศ';
        const prefixRegex = /^(?:ว่าที่ร้อยตรี|ว่าที่\s*ร\.ต\.|นางสาว|น\.ส\.|เด็กชาย|ด\.ช\.|เด็กหญิง|ด\.ญ\.|นาย|นาง|ผศ\.ดร\.|รศ\.ดร\.|ศ\.ดร\.|ดร\.|ผศ\.|รศ\.|ศ\.|Mr\.?|Mrs\.?|Ms\.?)\s*/i;
        cleaned = cleaned.replace(prefixRegex, '').trim();
        if (!cleaned) return 'นศ';
        const parts = cleaned.split(/\s+/).filter(Boolean);
        const pickConsonant = (word) => {
            const match = word.match(/[ก-ฮA-Za-z0-9]/);
            return match ? match[0].toUpperCase() : word.charAt(0);
        };
        if (parts.length >= 2) {
            return pickConsonant(parts[0]) + pickConsonant(parts[1]);
        }
        return parts[0].slice(0, 2);
    }

    /**
     * Detect in-app browsers (LINE, Facebook/Messenger, Instagram, TikTok) where GPS precision is frequently degraded.
     */
    function isInAppBrowser() {
        if (typeof navigator === 'undefined') return false;
        const ua = String(navigator.userAgent || '');
        return /(Line\/|FBAN|FBAV|FB_IAB|Messenger|Instagram|Musical_ly|BytedanceWebview)/i.test(ua);
    }

    function formatGpsTimeLabel(ts) {
        try {
            const d = ts ? new Date(ts) : new Date();
            return d.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit' });
        } catch (e) {
            return '';
        }
    }

    function copyCheckinPageLink(btnEl) {
        const url = (typeof window !== 'undefined' && window.location && window.location.href) ? window.location.href : '';
        if (!url) return;
        const markCopied = () => {
            if (!btnEl) return;
            const prev = btnEl.getAttribute('data-orig-html') || btnEl.innerHTML;
            btnEl.setAttribute('data-orig-html', prev);
            btnEl.innerHTML = '<i class="ph-bold ph-check text-sm"></i><span>คัดลอกลิงก์แล้ว • นำไปเปิดใน Chrome/Safari</span>';
            setTimeout(() => {
                if (btnEl && btnEl.getAttribute('data-orig-html')) {
                    btnEl.innerHTML = btnEl.getAttribute('data-orig-html');
                }
            }, 3500);
        };
        if (typeof navigator !== 'undefined' && navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
            navigator.clipboard.writeText(url).then(markCopied).catch(() => {
                try {
                    const ta = document.createElement('textarea');
                    ta.value = url;
                    ta.setAttribute('readonly', '');
                    ta.style.position = 'fixed';
                    ta.style.opacity = '0';
                    document.body.appendChild(ta);
                    ta.select();
                    document.execCommand('copy');
                    ta.remove();
                    markCopied();
                } catch (e) {}
            });
            return;
        }
        try {
            const ta = document.createElement('textarea');
            ta.value = url;
            ta.setAttribute('readonly', '');
            ta.style.position = 'fixed';
            ta.style.opacity = '0';
            document.body.appendChild(ta);
            ta.select();
            document.execCommand('copy');
            ta.remove();
            markCopied();
        } catch (e) {}
    }

    /**
     * Calculate safe, bounded GPS jitter buffer (matches backend ActivityController::validateCheckinWindowAndGps).
     * Only applies to genuine GPS accuracy (<= 500m), capped at min(150m, 30% of radius) to prevent remote spoofing.
     */
    function computeBoundedGpsAccuracyBuffer(accuracy, allowedRadius) {
        const acc = Number(accuracy);
        const rad = normalizeCheckinRadius(allowedRadius);
        if (!Number.isFinite(acc) || acc <= 0 || acc > 500) {
            return 0;
        }
        return Math.max(0, Math.round(Math.min(acc, 150, rad * 0.3)));
    }

    /**
     * Evaluate whether user coordinates fall within the activity's configured radius
     * (including a small bounded indoor GPS accuracy buffer matching server-side validation).
     */
    function evaluateGpsCheckinRadius(actLat, actLng, userCoords, actRadius) {
        const allowedRadius = normalizeCheckinRadius(actRadius);
        const requiresGps = hasCoordinateValue(actLat) && hasCoordinateValue(actLng);
        if (!requiresGps) {
            return {
                requiresGps: false,
                hasFix: false,
                allowed: true,
                distance: 0,
                distRounded: 0,
                allowedRadius,
                accuracyBuffer: 0,
                effectiveRadius: allowedRadius,
                usedAccuracyBuffer: false,
                overDistance: 0,
                accuracy: Math.round(Number(userCoords && userCoords.accuracy) || 0),
                warningMessage: ''
            };
        }
        if (!userCoords || !hasCoordinateValue(userCoords.lat) || !hasCoordinateValue(userCoords.lng)) {
            return {
                requiresGps: true,
                hasFix: false,
                allowed: false,
                distance: null,
                distRounded: null,
                allowedRadius,
                accuracyBuffer: 0,
                effectiveRadius: allowedRadius,
                usedAccuracyBuffer: false,
                overDistance: null,
                accuracy: Math.round(Number(userCoords && userCoords.accuracy) || 0),
                warningMessage: 'ไม่สามารถระบุตำแหน่ง GPS ปัจจุบันได้ กรุณาเปิดบริการตำแหน่ง (Location) แล้วลองใหม่อีกครั้ง'
            };
        }
        const distance = getDistanceInMeters(Number(actLat), Number(actLng), Number(userCoords.lat), Number(userCoords.lng));
        const distRounded = Math.round(distance);
        const accuracy = Math.round(Number(userCoords.accuracy) || 0);
        const accuracyBuffer = computeBoundedGpsAccuracyBuffer(accuracy, allowedRadius);
        const effectiveRadius = allowedRadius + accuracyBuffer;
        const allowed = distRounded <= effectiveRadius;
        const usedAccuracyBuffer = allowed && distRounded > allowedRadius && accuracyBuffer > 0;
        const overDistance = Math.max(0, distRounded - allowedRadius);
        const distFmt = formatDistanceMetrics(distRounded);
        const radFmt = formatDistanceMetrics(allowedRadius);
        const overFmt = formatDistanceMetrics(overDistance);
        const warningMessage = allowed
            ? ''
            : `คุณอยู่ห่างจากจุดจัดกิจกรรม ${distFmt.full} (อนุญาตไม่เกิน ${radFmt.full} • เกินระยะ ${overFmt.full})`;

        return {
            requiresGps: true,
            hasFix: true,
            allowed,
            distance,
            distRounded,
            allowedRadius,
            accuracyBuffer,
            effectiveRadius,
            usedAccuracyBuffer,
            overDistance,
            accuracy,
            warningMessage
        };
    }

    function isBetterGpsCandidate(candidate, currentBest, targetLat, targetLng, targetRadius) {
        if (!candidate || !hasCoordinateValue(candidate.lat) || !hasCoordinateValue(candidate.lng)) return false;
        if (!currentBest) return true;

        const candAcc = (Number.isFinite(Number(candidate.accuracy)) && Number(candidate.accuracy) > 0)
            ? Number(candidate.accuracy)
            : Infinity;
        const bestAcc = (Number.isFinite(Number(currentBest.accuracy)) && Number(currentBest.accuracy) > 0)
            ? Number(currentBest.accuracy)
            : Infinity;

        if (hasCoordinateValue(targetLat) && hasCoordinateValue(targetLng)) {
            const candEval = evaluateGpsCheckinRadius(targetLat, targetLng, candidate, targetRadius);
            const bestEval = evaluateGpsCheckinRadius(targetLat, targetLng, currentBest, targetRadius);
            if (candEval.allowed && !bestEval.allowed) return true;
            if (!candEval.allowed && bestEval.allowed) return false;
        }

        if (candAcc < bestAcc - 10) return true;
        if (candAcc <= bestAcc + 15) return true;
        return false;
    }

    /**
     * Acquire the best possible GPS fix using watchPosition (high-accuracy sampling window)
     * so mobile devices in rural areas or indoors can lock onto GPS satellites instead of
     * prematurely failing at 5s and falling back to stale 3-minute cell-tower caches (±2 km).
     */
    function acquireBestCheckinPosition(options) {
        const opts = options || {};
        const targetLat = opts.targetLat;
        const targetLng = opts.targetLng;
        const targetRadius = opts.targetRadius;
        const isManualRetry = Boolean(opts.isManualRetry);
        const maxWaitMs = Number(opts.maxWaitMs) > 0 ? Number(opts.maxWaitMs) : (isManualRetry ? 15000 : 12000);
        const goodAccuracyThreshold = Number(opts.goodAccuracyThreshold) > 0 ? Number(opts.goodAccuracyThreshold) : 80;
        const onProgress = typeof opts.onProgress === 'function' ? opts.onProgress : null;
        const onComplete = typeof opts.onComplete === 'function' ? opts.onComplete : null;
        const onError = typeof opts.onError === 'function' ? opts.onError : null;
        const hasTarget = hasCoordinateValue(targetLat) && hasCoordinateValue(targetLng);

        let finished = false;
        let cancelled = false;
        let watchId = null;
        let deadlineTimer = null;
        let bestCoords = null;
        let attemptCount = 0;
        const startedAt = Date.now();

        function cleanup() {
            if (deadlineTimer !== null) {
                clearTimeout(deadlineTimer);
                deadlineTimer = null;
            }
            if (watchId !== null && typeof navigator !== 'undefined' && navigator.geolocation && typeof navigator.geolocation.clearWatch === 'function') {
                try {
                    navigator.geolocation.clearWatch(watchId);
                } catch (e) {}
                watchId = null;
            }
        }

        function finishWithCoords(coords, meta) {
            if (finished || cancelled) return;
            finished = true;
            cleanup();
            if (onComplete) {
                onComplete(coords, Object.assign({
                    isRefining: false,
                    timedOut: false,
                    usedFallback: false,
                    attemptCount,
                    elapsedMs: Date.now() - startedAt
                }, meta || {}));
            }
        }

        function finishWithError(err) {
            if (finished || cancelled) return;
            finished = true;
            cleanup();
            const code = err && typeof err.code === 'number' ? err.code : 0;
            let reason = 'unavailable';
            if (code === 1) reason = 'permission_denied';
            else if (code === 3) reason = 'timeout';
            else if (err && err.reason) reason = err.reason;
            if (onError) {
                onError({
                    code,
                    reason,
                    message: (err && err.message) ? String(err.message) : ''
                });
            }
        }

        function runCoarseFallback(lastErr) {
            if (finished || cancelled) return;
            cleanup();
            if (bestCoords) {
                finishWithCoords(bestCoords, { timedOut: true, usedFallback: false });
                return;
            }
            if (typeof navigator === 'undefined' || !navigator.geolocation) {
                finishWithError({ code: 0, reason: 'unsupported' });
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    if (finished || cancelled) return;
                    const coords = {
                        lat: pos.coords.latitude,
                        lng: pos.coords.longitude,
                        accuracy: pos.coords.accuracy,
                        ts: Date.now()
                    };
                    finishWithCoords(coords, { timedOut: false, usedFallback: true });
                },
                (fallbackErr) => {
                    finishWithError(fallbackErr || lastErr || { code: 2, reason: 'unavailable' });
                },
                {
                    enableHighAccuracy: false,
                    timeout: 6000,
                    maximumAge: isManualRetry ? 0 : 30000
                }
            );
        }

        if (typeof navigator === 'undefined' || !navigator.geolocation) {
            setTimeout(() => finishWithError({ code: 0, reason: 'unsupported' }), 0);
            return { cancel: () => { cancelled = true; cleanup(); } };
        }

        const handleSample = (position) => {
            if (finished || cancelled || !position || !position.coords) return;
            const candidate = {
                lat: position.coords.latitude,
                lng: position.coords.longitude,
                accuracy: position.coords.accuracy,
                ts: Date.now()
            };
            if (!hasCoordinateValue(candidate.lat) || !hasCoordinateValue(candidate.lng)) return;

            attemptCount += 1;
            const elapsedMs = Date.now() - startedAt;
            if (isBetterGpsCandidate(candidate, bestCoords, targetLat, targetLng, targetRadius)) {
                bestCoords = candidate;
            }
            const acc = Number(bestCoords.accuracy) || Infinity;

            if (hasTarget) {
                const check = evaluateGpsCheckinRadius(targetLat, targetLng, bestCoords, targetRadius);
                if (!check.requiresGps || check.allowed) {
                    finishWithCoords(bestCoords, { timedOut: false, usedFallback: false });
                    return;
                }
                // If GPS has locked accurately and is clearly outside radius, finalize promptly instead of waiting full timeout
                if (acc <= goodAccuracyThreshold && (attemptCount >= 2 || (elapsedMs >= 3000 && acc <= 45))) {
                    finishWithCoords(bestCoords, { timedOut: false, usedFallback: false });
                    return;
                }
            } else {
                // Non-geofence mode (e.g. admin pin capture): stop as soon as we have a tight GPS lock
                if (acc <= 25 || (acc <= goodAccuracyThreshold && (attemptCount >= 2 || elapsedMs >= 3500))) {
                    finishWithCoords(bestCoords, { timedOut: false, usedFallback: false });
                    return;
                }
            }

            if (onProgress) {
                onProgress(bestCoords, {
                    isRefining: true,
                    attemptCount,
                    elapsedMs
                });
            }
        };

        const handleWatchError = (err) => {
            if (finished || cancelled) return;
            if (err && err.code === 1) {
                finishWithError(err);
                return;
            }
            if (bestCoords) {
                finishWithCoords(bestCoords, { timedOut: err && err.code === 3, usedFallback: false });
                return;
            }
            runCoarseFallback(err);
        };

        deadlineTimer = setTimeout(() => {
            if (finished || cancelled) return;
            if (bestCoords) {
                finishWithCoords(bestCoords, { timedOut: true, usedFallback: false });
            } else {
                runCoarseFallback({ code: 3, reason: 'timeout' });
            }
        }, maxWaitMs);

        const geoOpts = {
            enableHighAccuracy: true,
            timeout: maxWaitMs,
            maximumAge: isManualRetry ? 0 : 10000
        };

        if (typeof navigator.geolocation.watchPosition === 'function') {
            try {
                watchId = navigator.geolocation.watchPosition(handleSample, handleWatchError, geoOpts);
            } catch (e) {
                runCoarseFallback(e);
            }
        } else {
            navigator.geolocation.getCurrentPosition(handleSample, handleWatchError, geoOpts);
        }

        return {
            cancel: () => {
                cancelled = true;
                cleanup();
            }
        };
    }

    function resolveActivityGpsParams(student, fallbackLat, fallbackLng, fallbackRadius) {
        const liveStatus = (student && student.checkin_status && typeof student.checkin_status === 'object')
            ? student.checkin_status
            : null;
        const hasLiveCoords = Boolean(liveStatus && ('lat' in liveStatus) && ('lng' in liveStatus));
        const lat = hasLiveCoords ? liveStatus.lat : fallbackLat;
        const lng = hasLiveCoords ? liveStatus.lng : fallbackLng;
        const radius = (liveStatus && liveStatus.radius) ? liveStatus.radius : fallbackRadius;
        return {
            lat,
            lng,
            radius: normalizeCheckinRadius(radius),
            requiresGps: hasCoordinateValue(lat) && hasCoordinateValue(lng)
        };
    }

    /**
     * Sleek non-blocking toast notification (used when an inline GPS card isn't already highlighting the warning).
     */
    function notifyCheckinGpsWarning(title, detail) {
        if (typeof document === 'undefined' || !document.body) return;
        const prev = document.getElementById('digit-gps-alert-toast');
        if (prev) prev.remove();

        const toast = document.createElement('div');
        toast.id = 'digit-gps-alert-toast';
        toast.setAttribute('role', 'alert');
        toast.setAttribute('aria-live', 'assertive');
        toast.style.zIndex = '20000';
        toast.style.maxWidth = 'calc(100vw - 2rem)';
        toast.style.fontFamily = "'Prompt', sans-serif";
        toast.className = 'fixed top-4 right-4 sm:w-96 bg-slate-900 text-white rounded-2xl shadow-2xl border border-slate-700 p-3.5 flex items-start gap-3 text-left';
        toast.innerHTML = `
            <div class="w-8 h-8 rounded-xl bg-rose-500 text-white flex items-center justify-center shrink-0 mt-0.5">
                <i class="ph-bold ph-warning text-base"></i>
            </div>
            <div class="min-w-0 flex-1">
                <p class="text-xs sm:text-sm font-bold leading-snug">${escapeHtml(title || 'แจ้งเตือนพิกัด GPS')}</p>
                <p class="text-[11px] sm:text-xs text-slate-300 mt-0.5 leading-relaxed">${escapeHtml(detail || '')}</p>
            </div>
            <button type="button" aria-label="ปิดการแจ้งเตือน" class="shrink-0 p-1 rounded-lg text-slate-400 hover:text-white cursor-pointer" onclick="this.parentElement && this.parentElement.remove()">
                <i class="ph-bold ph-x text-sm"></i>
            </button>
        `;
        document.body.appendChild(toast);

        if (window._digitGpsToastTimer) {
            clearTimeout(window._digitGpsToastTimer);
        }
        window._digitGpsToastTimer = setTimeout(() => {
            if (toast && toast.parentElement) toast.remove();
        }, 5500);
    }

    function showOutsideRadiusAlert(evalResult, useSwalDialog) {
        if (!evalResult || evalResult.allowed) return;
        const distFmt = formatDistanceMetrics(evalResult.distRounded);
        const radFmt = formatDistanceMetrics(evalResult.allowedRadius);
        const overFmt = formatDistanceMetrics(evalResult.overDistance);
        const msg = evalResult.warningMessage || `อยู่ห่าง ${distFmt.full} (เกินระยะ ${overFmt.full})`;
        if (useSwalDialog && typeof window.Swal !== 'undefined' && typeof window.Swal.fire === 'function') {
            window.Swal.fire({
                icon: 'warning',
                title: 'อยู่นอกพิกัดที่กำหนด',
                html: `<div class="text-sm text-slate-600 leading-relaxed" style="font-family: 'Prompt', sans-serif;">
                    <p class="mb-2">ตำแหน่งของคุณอยู่ห่างจากจุดจัดกิจกรรม <strong class="text-rose-600">${distFmt.full}</strong></p>
                    <p class="text-xs text-slate-500">รัศมีที่กิจกรรมกำหนด: ไม่เกิน <strong>${radFmt.full}</strong> (เกินระยะ ${overFmt.full})<br>กรุณาเข้าใกล้สถานที่จัดงานแล้วกดดึงพิกัดใหม่อีกครั้ง</p>
                </div>`,
                confirmButtonText: 'รับทราบ',
                confirmButtonColor: '#4f46e5',
                customClass: { popup: 'digit-ci-popup' }
            });
            return;
        }
        notifyCheckinGpsWarning('อยู่นอกพิกัดที่กำหนด', msg);
    }

    function normalizeAvatarIndex(value) {
        const parsed = Number.parseInt(value, 10);
        if (!Number.isFinite(parsed) || parsed < 0) {
            return 0;
        }
        const variantsCount = (
            typeof window.AvatarGenerator !== 'undefined' &&
            typeof window.AvatarGenerator.getVariantsCount === 'function'
        ) ? window.AvatarGenerator.getVariantsCount() : 140;

        return variantsCount > 0 ? parsed % variantsCount : parsed;
    }

    function getActivityPoints(activity) {
        const parsed = Number.parseInt(activity?.points, 10);
        return Number.isFinite(parsed) ? parsed : 0;
    }

    function formatThaiDateStr(dateStr, useShortMonth = false) {
        if (!dateStr) return '-';
        const dateParts = String(dateStr).split(' ')[0].split('-');
        if (dateParts.length === 3) {
            const y = parseInt(dateParts[0], 10);
            const mIdx = parseInt(dateParts[1], 10) - 1;
            const d = parseInt(dateParts[2], 10);
            if (!isNaN(y) && mIdx >= 0 && mIdx < 12 && !isNaN(d)) {
                const thaiYear = y < 2400 ? y + 543 : y;
                const months = useShortMonth ? THAI_MONTHS_SHORT : THAI_MONTHS_FULL;
                return `${d} ${months[mIdx]} ${thaiYear}`;
            }
        }
        return dateStr;
    }

    // --- Automatic Private DNS / Campus Wi-Fi Resilience & Background Auto-Sync Engine ---
    const PENDING_QUEUE_KEY = 'digit_pending_api_queue_v1';
    const DEFAULT_EVAL_QUESTIONS = [
        { id: 1, category: 'ด้านการจัดกิจกรรมและเนื้อหา', question_text: '1.1 ความเหมาะสมของรูปแบบการจัดกิจกรรมและเนื้อหา', order_num: 1 },
        { id: 2, category: 'ด้านการจัดกิจกรรมและเนื้อหา', question_text: '1.2 ความเหมาะสมของระยะเวลาและสถานที่จัดกิจกรรม', order_num: 2 },
        { id: 3, category: 'ด้านประโยชน์ที่ได้รับ', question_text: '2.1 ความรู้และประสบการณ์ที่ได้รับจากการเข้าร่วมกิจกรรม', order_num: 3 },
        { id: 4, category: 'ด้านประโยชน์ที่ได้รับ', question_text: '2.2 การนำความรู้ไปประยุกต์ใช้ในการเรียนและการพัฒนาตนเอง', order_num: 4 },
        { id: 5, category: 'ด้านความพึงพอใจโดยรวม', question_text: '3.1 ความพึงพอใจโดยรวมต่อการเข้าร่วมกิจกรรมในครั้งนี้', order_num: 5 }
    ];

    function showDnsNetworkHelpModal() {
        // Silent no-op by default so automatic mode never interrupts the student
    }

    function openPortfolioAction(event, targetUrl) {
        if (targetUrl) {
            window.location.href = targetUrl;
        }
    }

    function openAdminAction(event, targetUrl) {
        if (targetUrl) {
            window.location.href = targetUrl;
        }
    }

    function extractRequestParams(urlStr, init) {
        const params = {};
        try {
            if (urlStr && urlStr.includes('?')) {
                const q = urlStr.split('?')[1];
                const usp = new URLSearchParams(q);
                usp.forEach((v, k) => { params[k] = v; });
            }
            const body = init && init.body;
            if (body) {
                if (typeof FormData !== 'undefined' && body instanceof FormData) {
                    body.forEach((v, k) => {
                        if (typeof v === 'string') params[k] = v;
                    });
                } else if (typeof URLSearchParams !== 'undefined' && body instanceof URLSearchParams) {
                    body.forEach((v, k) => { params[k] = v; });
                } else if (typeof body === 'string') {
                    const trimmed = body.trim();
                    if (trimmed.startsWith('{')) {
                        Object.assign(params, JSON.parse(trimmed));
                    } else {
                        const usp = new URLSearchParams(trimmed);
                        usp.forEach((v, k) => { params[k] = v; });
                    }
                }
            }
        } catch (e) {}
        return params;
    }

    const LOCAL_ACTIVITIES_SNAPSHOT_URL = 'uploads/news_cache/open_activities_sync.json';

    function applyCloudPayloadToLocalState(parsed, fallbackTime) {
        if (!parsed || !Array.isArray(parsed.activities)) return null;
        const serverTs = Number(parsed.ts || fallbackTime || 0);
        window.SSR_ACTIVITIES = parsed.activities;
        if (parsed.questions && typeof parsed.questions === 'object') {
            window.SSR_ACTIVITY_QUESTIONS = parsed.questions;
        }
        try {
            localStorage.setItem('digit_cached_activities', JSON.stringify(parsed.activities));
            if (serverTs > 0) {
                localStorage.setItem('digit_cached_activities_ts', String(serverTs));
            }
            if (parsed.questions && typeof parsed.questions === 'object') {
                localStorage.setItem('digit_cached_questions_map', JSON.stringify(parsed.questions));
            }
        } catch (e) {}
        if (typeof window.applyLiveActivitiesUpdate === 'function') {
            try {
                window.applyLiveActivitiesUpdate(parsed.activities, serverTs);
            } catch (e) {}
        }
        return parsed.activities;
    }

    async function fetchLiveActivitiesFromCloudRelay(fetchFn) {
        const fn = fetchFn || (window._nativeFetchRef || window.fetch.bind(window));
        try {
            const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const timer = controller ? setTimeout(() => controller.abort(), 3000) : null;
            try {
                const res = await fn(LOCAL_ACTIVITIES_SNAPSHOT_URL + '?_t=' + Date.now(), {
                    method: 'GET',
                    signal: controller ? controller.signal : undefined,
                    cache: 'no-store'
                });
                if (!res || !res.ok) return null;
                const parsed = await res.json();
                if (parsed && Array.isArray(parsed.activities)) {
                    return applyCloudPayloadToLocalState(parsed, Number(parsed.ts || 0));
                }
            } finally {
                if (timer) clearTimeout(timer);
            }
        } catch (e) {}
        return null;
    }

    function startRealtimeActivitySync(nativeFetchFn) {
        if (window._digitRealtimeSyncStarted) return;
        if (typeof window !== 'undefined' && window.location && window.location.pathname.includes('/admin/')) {
            return;
        }
        window._digitRealtimeSyncStarted = true;

        // Periodic lightweight same-origin refresh while page is visible (no external third-party SSE)
        setInterval(() => {
            if (typeof document !== 'undefined' && document.visibilityState !== 'visible') return;
            if (typeof window.refreshActivitiesLive === 'function') {
                window.refreshActivitiesLive({ silent: true });
            }
        }, 15000);
    }

    async function pushCheckinToCloudRelay(item, fetchFn) {
        // External ntfy relay disabled; offline queue syncs directly to api/index.php
        return;
    }

    function getPendingQueue() {
        try {
            const raw = localStorage.getItem(PENDING_QUEUE_KEY);
            const parsed = raw ? JSON.parse(raw) : [];
            return Array.isArray(parsed) ? parsed : [];
        } catch (e) {
            return [];
        }
    }

    function savePendingQueue(queue) {
        try {
            localStorage.setItem(PENDING_QUEUE_KEY, JSON.stringify(queue || []));
            window._hasPendingSyncQueue = Array.isArray(queue) && queue.length > 0;
        } catch (e) {}
    }

    function enqueuePendingWrite(params) {
        const queue = getPendingQueue();
        const item = Object.assign({}, params, {
            client_checkin_ts: params.client_checkin_ts || Date.now()
        });
        queue.push(item);
        savePendingQueue(queue);
        pushCheckinToCloudRelay(item);
        return item;
    }

    let isSyncingQueue = false;
    async function syncPendingApiQueue(nativeFetchFn) {
        if (isSyncingQueue) return;
        const fetchFn = nativeFetchFn || (window._nativeFetchRef || window.fetch.bind(window));
        const queue = getPendingQueue();
        if (!queue.length) return;

        isSyncingQueue = true;
        try {
            const remaining = [];
            let syncedAny = false;

            for (let i = 0; i < queue.length; i++) {
                const item = queue[i];
                try {
                    const fd = new FormData();
                    Object.keys(item).forEach((k) => {
                        if (item[k] !== undefined && item[k] !== null) {
                            fd.append(k, String(item[k]));
                        }
                    });
                    const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
                    const timer = controller ? setTimeout(() => controller.abort(), 8000) : null;
                    try {
                        const res = await fetchFn('api/index.php', {
                            method: 'POST',
                            body: fd,
                            signal: controller ? controller.signal : undefined
                        });
                        if (res && res.ok) {
                            let data = null;
                            try {
                                data = await res.json();
                            } catch (parseErr) {
                                // Keep queued if response was non-JSON (e.g. proxy error HTML)
                                remaining.push(item);
                                continue;
                            }
                            if (data && (data.success || data.code === 'already_checked_in' || (data.message && data.message.includes('ไปแล้ว')))) {
                                syncedAny = true;
                            }
                            // Drop from queue once server returns valid HTTP 200 JSON (including permanent business rejections)
                            continue;
                        }
                        if (res && res.status >= 400 && res.status < 500 && res.status !== 408 && res.status !== 429) {
                            // Drop permanent 4xx errors so the queue does not retry forever
                            continue;
                        }
                        remaining.push(item);
                    } finally {
                        if (timer) clearTimeout(timer);
                    }
                } catch (err) {
                    remaining.push(item);
                }
            }

            savePendingQueue(remaining);
            if (syncedAny && remaining.length === 0 && typeof window.showPushNotification === 'function') {
                window.showPushNotification('ซิงก์ข้อมูลเข้าฐานข้อมูลสำเร็จ', 'ระบบได้บันทึกข้อมูลการเช็กชื่อเข้าสู่ฐานข้อมูลเรียบร้อยแล้ว');
            }
        } finally {
            isSyncingQueue = false;
        }
    }

    function cacheSuccessfulApiResponse(action, reqParams, jsonRes) {
        if (!jsonRes || !jsonRes.success) return;
        try {
            if (action === 'getActivities' && Array.isArray(jsonRes.data)) {
                localStorage.setItem('digit_cached_activities', JSON.stringify(jsonRes.data));
                if (jsonRes.server_ts) {
                    localStorage.setItem('digit_cached_activities_ts', String(jsonRes.server_ts));
                }
            } else if (action === 'getPublicSettings' && jsonRes.data) {
                localStorage.setItem('digit_cached_settings', JSON.stringify(jsonRes.data));
            } else if (action === 'getStudentData' && jsonRes.data && jsonRes.data.student) {
                const sid = String(reqParams.student_id || jsonRes.data.student.id || jsonRes.data.student_id || '').trim();
                if (sid) {
                    localStorage.setItem('digit_student_' + sid, JSON.stringify(jsonRes.data.student));
                    if (jsonRes.data.student.program_type) {
                        localStorage.setItem('digit_prog_' + sid, jsonRes.data.student.program_type);
                    }
                }
            } else if (action === 'getActivityQuestions' && Array.isArray(jsonRes.data)) {
                const aid = String(reqParams.activity_id || '').trim();
                if (aid) {
                    localStorage.setItem('digit_questions_' + aid, JSON.stringify(jsonRes.data));
                }
            }
        } catch (e) {}
    }

    async function buildOfflineAutomaticResponse(action, reqParams, nativeFetchFn) {
        if (action === 'getPublicSettings') {
            let cached = { settings: {} };
            try {
                const raw = localStorage.getItem('digit_cached_settings');
                if (raw) cached = JSON.parse(raw);
            } catch (e) {}
            return { success: true, data: cached };
        }

        if (action === 'getActivities') {
            const liveCloudActs = await fetchLiveActivitiesFromCloudRelay(nativeFetchFn);
            if (Array.isArray(liveCloudActs)) {
                return { success: true, data: liveCloudActs };
            }
            let acts = null;
            try {
                const raw = localStorage.getItem('digit_cached_activities');
                if (raw !== null) acts = JSON.parse(raw);
            } catch (e) {}
            if (!Array.isArray(acts)) {
                acts = Array.isArray(window.SSR_ACTIVITIES) ? window.SSR_ACTIVITIES : [];
            }
            return { success: true, data: acts };
        }

        if (action === 'getNews') {
            return { success: true, data: Array.isArray(window.homeNewsData) ? window.homeNewsData : [] };
        }

        if (action === 'getStudentData') {
            const sid = String(reqParams.student_id || '').trim();
            let stu = null;
            try {
                const raw = localStorage.getItem('digit_student_' + sid);
                if (raw) stu = JSON.parse(raw);
            } catch (e) {}
            if (!stu && window.SSR_CURRENT_STUDENT && String(window.SSR_CURRENT_STUDENT.id) === sid) {
                stu = window.SSR_CURRENT_STUDENT;
            }
            const savedProg = localStorage.getItem('digit_prog_' + sid) || (stu && stu.program_type) || 'ภาคปกติ';
            const studentObj = stu || {
                id: sid,
                student_id: sid,
                name: 'รหัสนักศึกษา ' + sid,
                faculty: 'คณะเทคโนโลยีดิจิทัล',
                major: 'ตรวจสอบสาขาอัตโนมัติ',
                program_type: savedProg
            };
            if (!studentObj.program_type) {
                studentObj.program_type = savedProg;
            }
            return {
                success: true,
                data: {
                    student: studentObj,
                    student_id: sid
                }
            };
        }

        if (action === 'getCheckinStatus') {
            const aid = String(reqParams.activity_id || '').trim();
            const liveCloudActs = await fetchLiveActivitiesFromCloudRelay(nativeFetchFn);
            const activeList = Array.isArray(liveCloudActs) ? liveCloudActs : (Array.isArray(window.SSR_ACTIVITIES) ? window.SSR_ACTIVITIES : null);
            let foundOpen = null;
            if (aid && Array.isArray(activeList)) {
                foundOpen = activeList.find((a) => String(a.id) === aid && String(a.status || 'open') === 'open') || null;
                if (!foundOpen) {
                    return {
                        success: false,
                        message: 'กิจกรรมนี้ปิดรับลงทะเบียนแล้ว'
                    };
                }
            }
            const fallbackData = {
                has_checked_in: false,
                has_evaluated: false
            };
            if (foundOpen) {
                fallbackData.lat = foundOpen.lat ?? null;
                fallbackData.lng = foundOpen.lng ?? null;
                fallbackData.radius = normalizeCheckinRadius(foundOpen.radius);
            }
            return {
                success: true,
                data: fallbackData
            };
        }

        if (action === 'checkPdpa') {
            return {
                success: true,
                accepted: true
            };
        }

        if (action === 'getActivityQuestions') {
            const aid = String(reqParams.activity_id || '').trim();
            let qList = null;
            if (window.SSR_ACTIVITY_QUESTIONS && Array.isArray(window.SSR_ACTIVITY_QUESTIONS[aid]) && window.SSR_ACTIVITY_QUESTIONS[aid].length > 0) {
                qList = window.SSR_ACTIVITY_QUESTIONS[aid];
            }
            if (!qList) {
                try {
                    const rawQ = localStorage.getItem('digit_questions_' + aid);
                    if (rawQ) qList = JSON.parse(rawQ);
                } catch (e) {}
            }
            if (!qList) {
                try {
                    const rawMap = localStorage.getItem('digit_cached_questions_map');
                    if (rawMap) {
                        const mapObj = JSON.parse(rawMap);
                        if (mapObj && Array.isArray(mapObj[aid]) && mapObj[aid].length > 0) {
                            qList = mapObj[aid];
                        }
                    }
                } catch (e) {}
            }
            if (!Array.isArray(qList) || qList.length === 0) {
                qList = DEFAULT_EVAL_QUESTIONS;
            }
            return {
                success: true,
                data: qList
            };
        }

        const writeActions = ['checkin', 'submitCheckin', 'submitEvaluation', 'walkinCheckin', 'submitRegistration'];
        if (writeActions.includes(action)) {
            const sid = String(reqParams.student_id || '').trim();
            const aid = String(reqParams.activity_id || '').trim();
            if (sid && reqParams.program_type) {
                try {
                    localStorage.setItem('digit_prog_' + sid, String(reqParams.program_type));
                } catch (e) {}
            }
            enqueuePendingWrite(reqParams);
            setTimeout(() => syncPendingApiQueue(), 1200);

            const nowIso = new Date().toISOString().replace('T', ' ').substring(0, 19);
            let actObj = null;
            if (Array.isArray(window.SSR_ACTIVITIES)) {
                actObj = window.SSR_ACTIVITIES.find((a) => String(a.id) === aid) || null;
            }
            if (!actObj && window.DIGIT_CURRENT_ACTIVITY && (!aid || String(window.DIGIT_CURRENT_ACTIVITY.id) === aid)) {
                actObj = window.DIGIT_CURRENT_ACTIVITY;
            }
            let stuObj = null;
            try {
                const rawStu = localStorage.getItem('digit_student_' + sid);
                if (rawStu) stuObj = JSON.parse(rawStu);
            } catch (e) {}

            return {
                success: true,
                queued_auto_sync: true,
                message: 'เช็กชื่อเข้าร่วมกิจกรรมสำเร็จ',
                slip_data: {
                    ref_no: 'CHK-' + new Date().toISOString().slice(0, 10).replace(/-/g, '') + '-' + String(aid || '001').padStart(3, '0') + '-' + String(sid || '0000').slice(-4),
                    activity_id: aid,
                    activity_title: (actObj && actObj.title) ? actObj.title : 'กิจกรรมนักศึกษา',
                    student_id: sid,
                    student_name: (stuObj && stuObj.name) ? stuObj.name : (reqParams.walkin_fullname || ('รหัสนักศึกษา ' + sid)),
                    student_major: (stuObj && stuObj.major) ? stuObj.major : (reqParams.student_major || 'คณะเทคโนโลยีดิจิทัล'),
                    hours: (actObj && actObj.hours) ? actObj.hours : 3,
                    points: (actObj && actObj.points) ? actObj.points : 0,
                    checkin_time: nowIso,
                    location: (actObj && actObj.location) ? actObj.location : 'มหาวิทยาลัยราชภัฏเชียงราย'
                }
            };
        }

        return {
            success: true,
            data: []
        };
    }

    // Wrap same-origin api/index.php fetch calls only for resilient check-in/public-feed actions
    const CHECKIN_RESILIENT_BG_ACTIONS = new Set(['getPublicSettings', 'getActivities', 'getNews']);
    const CHECKIN_RESILIENT_LOOKUP_ACTIONS = new Set(['getStudentData', 'getCheckinStatus', 'checkPdpa', 'getActivityQuestions']);
    const CHECKIN_RESILIENT_WRITE_ACTIONS = new Set(['checkin', 'submitCheckin', 'submitEvaluation', 'walkinCheckin', 'submitRegistration']);

    if (typeof window.fetch === 'function' && !window._digitFetchWrapped) {
        window._digitFetchWrapped = true;
        const nativeFetch = window.fetch.bind(window);
        window._nativeFetchRef = nativeFetch;

        window.fetch = async function (input, init) {
            const urlStr = typeof input === 'string' ? input : (input && input.url ? input.url : '');
            const isApiIndex = urlStr.includes('api/index.php');

            if (!isApiIndex) {
                return nativeFetch(input, init);
            }

            const reqParams = extractRequestParams(urlStr, init);
            const action = String(reqParams.action || '').trim();

            let timeoutMs = 0;
            if (CHECKIN_RESILIENT_BG_ACTIONS.has(action)) {
                timeoutMs = 2500;
            } else if (CHECKIN_RESILIENT_LOOKUP_ACTIONS.has(action)) {
                timeoutMs = 6500;
            } else if (CHECKIN_RESILIENT_WRITE_ACTIONS.has(action)) {
                timeoutMs = 10000;
            } else {
                // Non-checkin API endpoints bypass offline interception & artificial short aborts
                return nativeFetch(input, init);
            }

            const attemptFetch = async (ms) => {
                if (typeof AbortController === 'undefined' || (init && init.signal)) {
                    return nativeFetch(input, init);
                }
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), ms);
                try {
                    const mergedInit = Object.assign({}, init || {}, { signal: controller.signal });
                    return await nativeFetch(input, mergedInit);
                } finally {
                    clearTimeout(timer);
                }
            };

            try {
                const response = await attemptFetch(timeoutMs);
                if (response && response.ok) {
                    const clone = response.clone();
                    clone.json().then((jsonRes) => {
                        cacheSuccessfulApiResponse(action, reqParams, jsonRes);
                        if (getPendingQueue().length > 0) {
                            syncPendingApiQueue(nativeFetch);
                        }
                    }).catch(() => {});
                }
                return response;
            } catch (err) {
                const fallbackPayload = await buildOfflineAutomaticResponse(action, reqParams, nativeFetch);
                return new Response(JSON.stringify(fallbackPayload), {
                    status: 200,
                    headers: { 'Content-Type': 'application/json; charset=utf-8' }
                });
            }
        };

        // Background Auto-Sync loop for any queued check-ins/evaluations
        setInterval(() => {
            if (getPendingQueue().length > 0) {
                syncPendingApiQueue(nativeFetch);
            }
        }, 2500);

        window.addEventListener('online', () => syncPendingApiQueue(nativeFetch));
        if (typeof document !== 'undefined') {
            document.addEventListener('visibilitychange', () => {
                if (document.visibilityState === 'visible') {
                    syncPendingApiQueue(nativeFetch);
                    if (typeof window.refreshActivitiesLive === 'function') {
                        window.refreshActivitiesLive();
                    }
                }
            });
            document.addEventListener('DOMContentLoaded', () => {
                startRealtimeActivitySync(nativeFetch);
                if (getPendingQueue().length > 0) {
                    setTimeout(() => syncPendingApiQueue(nativeFetch), 500);
                }
            });
            if (document.readyState !== 'loading') {
                startRealtimeActivitySync(nativeFetch);
            }
        }
    }

    function renderCheckinGpsStatusCard(isAllowed, type, accuracy, distance, allowedRadius, updatedLabel, extraOptions) {
        const extra = (extraOptions && typeof extraOptions === 'object') ? extraOptions : {};

        if (type === 'no_gps') {
            return `
            <div class="digit-ci-gps is-ok">
                <div class="digit-ci-gps-hero">
                    <div class="flex items-center gap-3 min-w-0">
                        <div class="digit-ci-pin-box is-ok">
                            <i class="ph-fill ph-check-circle text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="digit-ci-metric-label">ตรวจสอบตำแหน่ง</p>
                            <p class="text-sm font-bold lp-text-title leading-snug">พร้อมลงเวลาทันที</p>
                            <p class="text-xs lp-text-muted mt-0.5">กิจกรรมนี้ไม่จำกัดระยะพิกัด GPS</p>
                        </div>
                    </div>
                    <span class="digit-ci-status-pill is-ok">
                        <i class="ph-bold ph-check text-xs"></i>
                        <span>พร้อมเช็กชื่อ</span>
                    </span>
                </div>
            </div>`;
        }

        if (type === 'error') {
            const errReason = extra.errorReason || '';
            const inApp = isInAppBrowser();
            let errTitle = 'ไม่สามารถระบุพิกัด GPS ได้';
            let errDesc = 'กรุณาเปิดบริการตำแหน่ง (Location / GPS) ในเบราว์เซอร์แล้วกดดึงพิกัดใหม่';
            if (errReason === 'permission_denied') {
                errTitle = 'ไม่ได้รับอนุญาตให้เข้าถึงตำแหน่ง';
                errDesc = 'กรุณากดอนุญาตสิทธิ์ตำแหน่ง (Location) และเลือก "ตำแหน่งที่แม่นยำ (Precise)" ในการตั้งค่าเบราว์เซอร์ แล้วกดดึงพิกัดใหม่';
            } else if (errReason === 'timeout') {
                errTitle = 'สัญญาณ GPS ตอบสนองช้าเกินกำหนด';
                errDesc = 'กรุณาเปิด GPS บนมือถือ ขยับมาใกล้หน้าต่างหรือที่โล่ง แล้วกดดึงพิกัดใหม่อีกครั้ง';
            }
            const inAppBtn = inApp
                ? `<button type="button" onclick="window.copyCheckinPageLink && window.copyCheckinPageLink(this)" class="digit-ci-copy-btn">
                        <i class="ph-bold ph-copy text-sm"></i>
                        <span>คัดลอกลิงก์ไปเปิดใน Chrome / Safari</span>
                   </button>`
                : '';
            return `
            <div class="digit-ci-gps is-warn">
                <div class="digit-ci-gps-hero">
                    <div class="flex items-start gap-3 min-w-0">
                        <div class="digit-ci-pin-box is-warn">
                            <i class="ph-fill ph-warning-circle text-xl"></i>
                        </div>
                        <div class="min-w-0">
                            <p class="text-sm font-bold text-rose-700 leading-snug">${errTitle}</p>
                            <p class="text-xs lp-text-muted mt-0.5 leading-relaxed">${errDesc}</p>
                            ${inApp ? '<p class="text-[11px] text-amber-600 mt-1">ตรวจพบการเปิดผ่านแอปแชท (LINE / Messenger) แนะนำเปิดผ่าน Chrome หรือ Safari</p>' : ''}
                            ${inAppBtn}
                        </div>
                    </div>
                </div>
                <button type="button" onclick="window._retryCheckinGps && window._retryCheckinGps()" class="digit-ci-retry-btn">
                    <i class="ph-bold ph-arrows-clockwise text-sm"></i>
                    <span>ดึงพิกัดใหม่</span>
                </button>
            </div>`;
        }

        const isRefining = Boolean(extra.isRefining && !isAllowed);
        const distRounded = Math.round(Number(distance) || 0);
        const accRounded = Math.round(Number(accuracy) || 0);
        const allowedNum = normalizeCheckinRadius(allowedRadius);
        const overDistance = Math.max(0, distRounded - allowedNum);
        const distFmt = formatDistanceMetrics(distRounded);
        const accFmt = formatDistanceMetrics(accRounded);
        const radFmt = formatDistanceMetrics(allowedNum);
        const overFmt = formatDistanceMetrics(overDistance);
        const stateCls = isAllowed ? 'is-ok' : (isRefining ? 'is-refining' : 'is-warn');
        const pillIcon = isAllowed ? 'ph-check-circle' : (isRefining ? 'ph-spinner animate-spin' : 'ph-x-circle');
        const pillText = isAllowed ? 'อยู่ในพิกัด' : (isRefining ? 'กำลังจับดาวเทียม...' : 'อยู่นอกพิกัด');
        const inApp = isInAppBrowser();
        const isCoarseLocation = accRounded > 300;
        const usedBuffer = Boolean(extra.usedAccuracyBuffer && Number(extra.accuracyBuffer) > 0);
        const updatedHtml = updatedLabel
            ? `<span class="text-[11px] lp-text-muted font-normal">• อัปเดต ${escapeHtml(updatedLabel)}</span>`
            : '';

        let detailSectionHtml = '';
        if (isAllowed && usedBuffer) {
            const bufFmt = formatDistanceMetrics(extra.accuracyBuffer);
            detailSectionHtml = `
            <div class="digit-ci-tip-box" style="margin-top:0.5rem;">
                ผ่านการตรวจสอบโดยรวมค่าเผื่อความคลาดเคลื่อนสัญญาณ GPS (± ${bufFmt.full})
            </div>`;
        } else if (isRefining) {
            detailSectionHtml = `
            <div role="status" class="digit-ci-alert is-refining">
                <i class="ph-bold ph-spinner animate-spin text-base shrink-0 mt-0.5" style="color:#2563eb;"></i>
                <div class="min-w-0 flex-1">
                    <p class="digit-ci-alert-text">
                        กำลังปรับความแม่นยำสัญญาณ GPS จากดาวเทียม (ขณะนี้ ± ${accFmt.full}) กรุณารอสักครู่...
                    </p>
                </div>
            </div>`;
        } else if (!isAllowed) {
            const coarseTipHtml = isCoarseLocation ? `
                <div class="digit-ci-tip-box">
                    <strong>สัญญาณตำแหน่งคลาดเคลื่อนสูง (± ${accFmt.full})</strong> — มือถือกำลังใช้ตำแหน่งจากเสาสัญญาณแทนดาวเทียม GPS:
                    <ul class="digit-ci-tip-list">
                        <li>เปิด <strong>GPS / Location</strong> และตั้งค่าเป็น <strong>ตำแหน่งที่แม่นยำ (Precise)</strong></li>
                        ${inApp ? '<li><strong>ตรวจพบแอปแชท (Messenger / LINE):</strong> กดคัดลอกลิงก์ไปเปิดใน <strong>Chrome หรือ Safari</strong></li>' : '<li>หากเปิดจาก Messenger / LINE ให้ย้ายไปเปิดใน <strong>Chrome หรือ Safari</strong></li>'}
                        <li>ขยับมาใกล้หน้าต่างหรือที่โล่ง แล้วกด <strong>ดึงพิกัดใหม่</strong></li>
                    </ul>
                    ${inApp ? `<button type="button" onclick="window.copyCheckinPageLink && window.copyCheckinPageLink(this)" class="digit-ci-copy-btn">
                        <i class="ph-bold ph-copy text-sm"></i>
                        <span>คัดลอกลิงก์เพื่อเปิดใน Chrome / Safari</span>
                    </button>` : ''}
                </div>` : '';

            detailSectionHtml = `
            <div role="alert" class="digit-ci-alert">
                <i class="ph-fill ph-warning-circle text-rose-600 text-base shrink-0 mt-0.5"></i>
                <div class="min-w-0 flex-1">
                    <p class="digit-ci-alert-text">
                        อยู่เกินรัศมีกิจกรรม <strong class="tabular-nums">${overFmt.full}</strong> กรุณาเข้าใกล้พื้นที่จัดงานแล้วกดดึงพิกัดใหม่
                    </p>
                    ${coarseTipHtml}
                </div>
            </div>
            <button type="button" onclick="window._retryCheckinGps && window._retryCheckinGps()" class="digit-ci-retry-btn">
                <i class="ph-bold ph-arrows-clockwise text-sm"></i>
                <span>ดึงพิกัดใหม่</span>
            </button>`;
        }

        return `
        <div class="digit-ci-gps ${stateCls}">
            <div class="digit-ci-gps-hero">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="digit-ci-pin-box ${stateCls}">
                        <i class="ph-bold ph-map-pin-line text-xl"></i>
                    </div>
                    <div class="min-w-0">
                        <p class="digit-ci-metric-label">ระยะห่างจุดจัดงาน ${updatedHtml}</p>
                        <div class="flex items-baseline gap-1 mt-0.5">
                            <span class="text-xl sm:text-2xl font-bold lp-text-title tabular-nums leading-none">${distFmt.value}</span>
                            <span class="text-xs font-semibold lp-text-muted">${distFmt.unit}</span>
                        </div>
                    </div>
                </div>
                <span class="digit-ci-status-pill ${stateCls}">
                    <i class="ph-bold ${pillIcon} text-sm"></i>
                    <span>${pillText}</span>
                </span>
            </div>
            <div class="digit-ci-metrics">
                <div class="digit-ci-metric-tile">
                    <span class="digit-ci-metric-label">ความแม่นยำ GPS</span>
                    <span class="digit-ci-metric-val">± ${accFmt.full}</span>
                </div>
                <div class="digit-ci-metric-tile">
                    <span class="digit-ci-metric-label">รัศมีที่อนุญาต</span>
                    <span class="digit-ci-metric-val">ไม่เกิน ${radFmt.full}</span>
                </div>
            </div>
            ${detailSectionHtml}
        </div>`;
    }

    function buildConfirmIdentityModalHtml(student, actTitle, initialGpsHtml) {
        const stuObj = (student && student.student) ? student.student : (student || {});
        const stuId = String(stuObj.id || (student && student.student_id) || '').trim();
        const stuName = String(stuObj.name || 'นักศึกษา').trim();
        const stuFaculty = String(stuObj.faculty || '').trim();
        const stuMajor = String(stuObj.major || 'ไม่ระบุสาขา').trim();
        const avatarGen = (typeof window !== 'undefined' && window.AvatarGenerator)
            ? window.AvatarGenerator
            : (typeof AvatarGenerator !== 'undefined' ? AvatarGenerator : null);
        const avatarHtml = (avatarGen && typeof avatarGen.renderStudentAvatar === 'function')
            ? avatarGen.renderStudentAvatar(stuId || 'guest', 64)
            : escapeHtml(getThaiNameInitials(stuName));
        const subtitle = actTitle ? escapeHtml(actTitle) : 'ตรวจสอบความถูกต้องของนักศึกษาและตำแหน่ง';

        const programHtml = stuObj.program_type
            ? `<input type="radio" name="program_type" value="${escapeHtml(stuObj.program_type)}" class="sr-only" style="display:none !important;" hidden checked>`
            : `
            <div class="mb-3 bg-amber-50 border border-amber-200 rounded-2xl p-3 text-left" id="program-type-section">
                <label class="block font-semibold text-amber-800 text-xs sm:text-sm flex items-center gap-1.5 mb-2">
                    <i class="ph-fill ph-warning-circle text-base"></i>
                    <span>เลือกประเภทนักศึกษา <span class="text-rose-600">*</span></span>
                </label>
                <div class="relative">
                    <select id="program_type_dropdown" name="program_type" class="w-full appearance-none lp-input rounded-xl px-3.5 py-2.5 pr-9 text-sm cursor-pointer">
                        <option value="" disabled selected>-- กรุณาเลือกประเภทนักศึกษา --</option>
                        <option value="ภาคปกติ">ภาคปกติ</option>
                        <option value="ภาคเทียบโอน">ภาคเทียบโอน</option>
                    </select>
                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-3 text-slate-400">
                        <i class="ph-bold ph-caret-down text-sm"></i>
                    </div>
                </div>
            </div>`;

        return `
        <div class="digit-ci-shell">
            <div class="digit-ci-header">
                <div class="digit-ci-header-icon">
                    <i class="ph-bold ph-identification-badge text-xl"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <h2 class="digit-ci-title">ยืนยันตัวตนและเช็กชื่อ</h2>
                    <p class="digit-ci-act-pill">${subtitle}</p>
                </div>
                <button type="button" onclick="Swal.close()" class="digit-ci-close-btn" aria-label="ปิดหน้าต่าง">
                    <i class="ph-bold ph-x text-sm"></i>
                </button>
            </div>

            <div class="digit-ci-student">
                <div class="digit-ci-avatar" aria-hidden="true">
                    ${avatarHtml}
                </div>
                <div class="flex-1 min-w-0">
                    <div class="digit-ci-badges">
                        <span class="digit-ci-badge-ok">
                            <i class="ph-fill ph-check-circle text-xs"></i>
                            <span>ตัวบุคคลถูกต้อง</span>
                        </span>
                        ${stuId ? `<span class="digit-ci-id-chip">${escapeHtml(stuId)}</span>` : ''}
                    </div>
                    <div class="digit-ci-student-name">${escapeHtml(stuName)}</div>
                    <div class="digit-ci-student-major">
                        <i class="ph-fill ph-graduation-cap shrink-0 text-indigo-500"></i>
                        <span class="truncate">${stuFaculty ? escapeHtml(stuFaculty) + ' - ' : ''}${escapeHtml(stuMajor)}</span>
                    </div>
                </div>
            </div>

            ${programHtml}

            <div id="gps-status-container">${initialGpsHtml}</div>

            <button type="button" id="confirmSubmitBtn" class="digit-ci-submit is-blocked" style="display: none;" disabled>
                <i class="ph-bold ph-check-circle text-lg"></i>
                <span id="confirmBtnText">ยืนยันการลงเวลา</span>
            </button>

            <button type="button" class="digit-ci-cancel-btn" onclick="Swal.close()">
                <i class="ph-bold ph-arrow-u-up-left text-xs"></i>
                <span>ยกเลิกและเริ่มใหม่</span>
            </button>
        </div>`;
    }

    function updateConfirmSubmitBtnState(submitBtn, canSubmitGPS, gpsBlockInfo) {
        if (!submitBtn) return;
        const radioChecked = document.querySelector('input[name="program_type"]:checked');
        const selectEl = document.querySelector('select[name="program_type"]');
        const programTypeSelected = Boolean(radioChecked || (selectEl && selectEl.value));

        if (!canSubmitGPS) {
            if (gpsBlockInfo && gpsBlockInfo.reason === 'refining') {
                submitBtn.style.display = 'flex';
                submitBtn.style.background = '';
                submitBtn.style.opacity = '1';
                submitBtn.disabled = true;
                submitBtn.className = 'digit-ci-submit is-blocked';
                submitBtn.innerHTML = '<i class="ph-bold ph-spinner animate-spin text-base shrink-0"></i><span id="confirmBtnText">กำลังปรับความแม่นยำสัญญาณ GPS...</span>';
                return;
            }
            if (gpsBlockInfo && gpsBlockInfo.reason === 'outside_radius') {
                const distFmt = formatDistanceMetrics(gpsBlockInfo.distRounded);
                submitBtn.style.display = 'flex';
                submitBtn.style.background = '';
                submitBtn.style.opacity = '1';
                submitBtn.disabled = true;
                submitBtn.className = 'digit-ci-submit is-blocked';
                submitBtn.innerHTML = `<i class="ph-bold ph-lock-simple text-base shrink-0"></i><span id="confirmBtnText">ลงเวลาไม่ได้ • อยู่นอกพิกัด (${distFmt.full})</span>`;
                return;
            }
            if (gpsBlockInfo && gpsBlockInfo.reason === 'error') {
                submitBtn.style.display = 'flex';
                submitBtn.style.background = '';
                submitBtn.style.opacity = '1';
                submitBtn.disabled = true;
                submitBtn.className = 'digit-ci-submit is-blocked';
                submitBtn.innerHTML = '<i class="ph-bold ph-map-pin-line text-base shrink-0"></i><span id="confirmBtnText">ลงเวลาไม่ได้ • กรุณาเปิด GPS</span>';
                return;
            }
            submitBtn.style.display = 'none';
            submitBtn.disabled = true;
            return;
        }

        submitBtn.style.display = 'flex';
        submitBtn.style.background = '';
        submitBtn.style.opacity = '1';
        if (programTypeSelected) {
            submitBtn.disabled = false;
            submitBtn.className = 'digit-ci-submit is-ready';
            submitBtn.innerHTML = '<i class="ph-bold ph-check-circle text-xl"></i><span id="confirmBtnText">ยืนยันการลงเวลา</span>';
        } else {
            submitBtn.disabled = true;
            submitBtn.className = 'digit-ci-submit is-blocked';
            submitBtn.innerHTML = '<i class="ph-bold ph-warning-circle text-lg"></i><span id="confirmBtnText">กรุณาเลือกประเภทนักศึกษา</span>';
        }
    }

    function escapeJsInlineArg(val) {
        return JSON.stringify(String(val ?? ''))
            .replace(/</g, '\\u003c')
            .replace(/>/g, '\\u003e')
            .replace(/&/g, '\\u0026')
            .replace(/'/g, '\\u0027')
            .replace(/"/g, '&quot;');
    }

    function buildRegisteredActivityButtonsHtml(actId, rawTitle, isOpenNow, isPreReg) {
        const idExpr = escapeJsInlineArg(actId);
        const titleExpr = escapeJsInlineArg(rawTitle || '');
        if (isPreReg && !isOpenNow) {
            return `
                <div class="flex flex-col gap-1.5 w-full">
                    <button type="button" onclick="viewMyRegistrationSlip(${idExpr})" class="btn-registered w-full bg-emerald-600 hover:bg-emerald-700 text-white font-semibold py-2.5 px-3.5 rounded-xl text-xs sm:text-[13px] transition-colors shadow-xs flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="ph-fill ph-ticket text-base shrink-0"></i>
                        <span>ลงทะเบียนแล้ว • บัตรคิว</span>
                    </button>
                    <button type="button" onclick="registerForAnotherStudent(${idExpr}, ${titleExpr}, false)" class="lp-btn-secondary w-full py-2 px-3 rounded-xl text-xs transition-colors flex items-center justify-center gap-1.5 whitespace-nowrap cursor-pointer">
                        <i class="ph-bold ph-user-plus text-sm text-indigo-600 dark:text-indigo-400 shrink-0"></i>
                        <span>ลงทะเบียนให้เพื่อน</span>
                    </button>
                </div>
            `;
        }
        return `
            <button type="button" onclick="registerForAnotherStudent(${idExpr}, ${titleExpr}, true)" class="btn-registered lp-btn-primary w-full text-center py-2.5 sm:py-3 px-4 rounded-xl text-xs sm:text-sm inline-flex items-center justify-center gap-2 whitespace-nowrap cursor-pointer">
                <span>ลงทะเบียนเข้าร่วมกิจกรรม</span>
                <i class="ph-bold ph-arrow-right text-sm shrink-0"></i>
            </button>
        `;
    }

    // Expose globally if not already defined
    window.DigitCommon = {
        escapeHtml,
        escapeJsInlineArg,
        deg2rad,
        getDistanceFromLatLonInKm,
        getDistanceInMeters,
        hasCoordinateValue,
        normalizeCheckinRadius,
        formatDistanceMetrics,
        formatGpsTimeLabel,
        isInAppBrowser,
        copyCheckinPageLink,
        computeBoundedGpsAccuracyBuffer,
        isBetterGpsCandidate,
        acquireBestCheckinPosition,
        getThaiNameInitials,
        evaluateGpsCheckinRadius,
        resolveActivityGpsParams,
        notifyCheckinGpsWarning,
        showOutsideRadiusAlert,
        normalizeAvatarIndex,
        getActivityPoints,
        formatThaiDateStr,
        showDnsNetworkHelpModal,
        syncPendingApiQueue,
        renderCheckinGpsStatusCard,
        buildConfirmIdentityModalHtml,
        updateConfirmSubmitBtnState,
        buildRegisteredActivityButtonsHtml
    };

    window.showDnsNetworkHelpModal = showDnsNetworkHelpModal;
    window.openPortfolioAction = openPortfolioAction;
    window.openAdminAction = openAdminAction;
    window.hasCoordinateValue = hasCoordinateValue;
    window.normalizeCheckinRadius = normalizeCheckinRadius;
    window.formatDistanceMetrics = formatDistanceMetrics;
    window.formatGpsTimeLabel = formatGpsTimeLabel;
    window.isInAppBrowser = isInAppBrowser;
    window.copyCheckinPageLink = copyCheckinPageLink;
    window.computeBoundedGpsAccuracyBuffer = computeBoundedGpsAccuracyBuffer;
    window.isBetterGpsCandidate = isBetterGpsCandidate;
    window.acquireBestCheckinPosition = acquireBestCheckinPosition;
    window.getThaiNameInitials = getThaiNameInitials;
    window.evaluateGpsCheckinRadius = evaluateGpsCheckinRadius;
    window.resolveActivityGpsParams = resolveActivityGpsParams;
    window.notifyCheckinGpsWarning = notifyCheckinGpsWarning;
    window.showOutsideRadiusAlert = showOutsideRadiusAlert;
    window.renderCheckinGpsStatusCard = renderCheckinGpsStatusCard;
    window.buildConfirmIdentityModalHtml = buildConfirmIdentityModalHtml;
    window.updateConfirmSubmitBtnState = updateConfirmSubmitBtnState;
    window.buildRegisteredActivityButtonsHtml = buildRegisteredActivityButtonsHtml;
    window.escapeJsInlineArg = escapeJsInlineArg;
    if (typeof window.escapeHtml !== 'function') window.escapeHtml = escapeHtml;
    if (typeof window.deg2rad !== 'function') window.deg2rad = deg2rad;
    if (typeof window.getDistanceFromLatLonInKm !== 'function') window.getDistanceFromLatLonInKm = getDistanceFromLatLonInKm;
    if (typeof window.normalizeAvatarIndex !== 'function') window.normalizeAvatarIndex = normalizeAvatarIndex;
    if (typeof window.getActivityPoints !== 'function') window.getActivityPoints = getActivityPoints;
})(window);

(function (global) {
    'use strict';

    const pendingTimers = [];
    let focusRefreshBound = false;

    const THAI_MONTH_SHORT = {
        'มกราคม': 'ม.ค.',
        'กุมภาพันธ์': 'ก.พ.',
        'มีนาคม': 'มี.ค.',
        'เมษายน': 'เม.ย.',
        'พฤษภาคม': 'พ.ค.',
        'มิถุนายน': 'มิ.ย.',
        'กรกฎาคม': 'ก.ค.',
        'สิงหาคม': 'ส.ค.',
        'กันยายน': 'ก.ย.',
        'ตุลาคม': 'ต.ค.',
        'พฤศจิกายน': 'พ.ย.',
        'ธันวาคม': 'ธ.ค.'
    };

    function escapeHtml(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function toShortThaiDate(thaiDateStr) {
        const raw = String(thaiDateStr || '').trim();
        if (!raw || raw === '-') return '-';
        let out = raw;
        Object.keys(THAI_MONTH_SHORT).forEach(function (full) {
            if (out.indexOf(full) !== -1) {
                out = out.replace(full, THAI_MONTH_SHORT[full]);
            }
        });
        return out;
    }

    function clearPendingTimers() {
        while (pendingTimers.length > 0) {
            clearTimeout(pendingTimers.pop());
        }
    }

    function ensureStyles() {
        if (typeof document === 'undefined' || !document.head) return;
        if (document.getElementById('th-modern-styles')) return;

        const css = `
            .th-card {
                --th-bg: #ffffff;
                --th-border: rgba(226, 232, 240, 0.95);
                --th-shadow: 0 12px 36px -12px rgba(15, 23, 42, 0.08), 0 2px 8px -2px rgba(15, 23, 42, 0.04);
                --th-tile-bg: #f8fafc;
                --th-tile-border: #e2e8f0;
                --th-title: #0f172a;
                --th-text: #334155;
                --th-muted: #64748b;
                --th-divider: #f1f5f9;
                --th-row-hover: rgba(239, 246, 255, 0.6);
                --th-doc-bg: #eff6ff;
                --th-doc-fg: #1d4ed8;
                --th-doc-border: #bfdbfe;
                --th-info-bg: rgba(241, 245, 249, 0.85);
                --th-info-border: #e2e8f0;
                background: var(--th-bg);
                border: 1px solid var(--th-border);
                border-radius: 24px;
                box-shadow: var(--th-shadow);
                padding: 22px;
                color: var(--th-text);
                position: relative;
                overflow: hidden;
            }
            .th-card.th-theme-portfolio {
                margin-bottom: 2.5rem;
            }
            html.dark .th-card.th-theme-activity {
                --th-bg: #18181b;
                --th-border: rgba(63, 63, 70, 0.75);
                --th-shadow: 0 16px 40px -12px rgba(0, 0, 0, 0.45);
                --th-tile-bg: rgba(39, 39, 42, 0.6);
                --th-tile-border: rgba(63, 63, 70, 0.85);
                --th-title: #f8fafc;
                --th-text: #e2e8f0;
                --th-muted: #94a3b8;
                --th-divider: rgba(63, 63, 70, 0.6);
                --th-row-hover: rgba(39, 39, 42, 0.55);
                --th-doc-bg: rgba(49, 46, 129, 0.45);
                --th-doc-fg: #a5b4fc;
                --th-doc-border: rgba(99, 102, 241, 0.4);
                --th-info-bg: rgba(39, 39, 42, 0.45);
                --th-info-border: rgba(63, 63, 70, 0.7);
            }
            .th-accent-bar {
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                height: 3px;
                background: linear-gradient(90deg, #2563eb 0%, #6366f1 55%, #0ea5e9 100%);
            }
            .th-header {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                justify-content: space-between;
                gap: 14px;
                margin-bottom: 18px;
            }
            .th-header-left {
                display: flex;
                align-items: center;
                gap: 13px;
                min-width: 0;
                flex: 1 1 280px;
            }
            .th-icon-box {
                width: 44px;
                height: 44px;
                border-radius: 14px;
                background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
                color: #ffffff;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 21px;
                flex-shrink: 0;
                box-shadow: 0 8px 18px -6px rgba(37, 99, 235, 0.45);
            }
            .th-title-row {
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 8px;
            }
            .th-title {
                margin: 0;
                font-size: 16.5px;
                font-weight: 600 !important;
                color: var(--th-title);
                letter-spacing: -0.01em;
                line-height: 1.35;
            }
            .th-period-chip {
                display: inline-flex;
                align-items: center;
                padding: 2px 9px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 600 !important;
                background: rgba(37, 99, 235, 0.1);
                color: #2563eb;
                white-space: nowrap;
            }
            html.dark .th-theme-activity .th-period-chip {
                background: rgba(99, 102, 241, 0.22);
                color: #a5b4fc;
            }
            .th-subtitle {
                margin: 3px 0 0 0;
                font-size: 12.5px;
                font-weight: 400 !important;
                color: var(--th-muted);
                line-height: 1.4;
            }
            .th-cta-btn {
                display: inline-flex;
                align-items: center;
                justify-content: center;
                gap: 8px;
                padding: 10px 18px;
                border-radius: 14px;
                background: linear-gradient(135deg, #2563eb 0%, #4f46e5 100%);
                color: #ffffff !important;
                font-size: 13px;
                font-weight: 500 !important;
                text-decoration: none;
                white-space: nowrap;
                box-shadow: 0 8px 20px -6px rgba(37, 99, 235, 0.45);
                transition: transform 0.18s ease, box-shadow 0.18s ease, filter 0.18s ease;
                flex-shrink: 0;
                cursor: pointer;
            }
            .th-cta-btn:hover {
                transform: translateY(-1px);
                box-shadow: 0 12px 24px -6px rgba(37, 99, 235, 0.55);
                filter: brightness(1.04);
            }
            .th-bento-grid {
                display: grid;
                grid-template-columns: repeat(3, minmax(0, 1fr));
                gap: 12px;
                margin-bottom: 14px;
            }
            .th-bento-tile {
                background: var(--th-tile-bg);
                border: 1px solid var(--th-tile-border);
                border-radius: 16px;
                padding: 14px 16px;
                display: flex;
                flex-direction: column;
                justify-content: space-between;
                min-width: 0;
            }
            .th-bento-tile.th-tile-active {
                background: linear-gradient(135deg, #ecfdf5 0%, #f0fdfa 100%);
                border-color: #a7f3d0;
            }
            html.dark .th-theme-activity .th-bento-tile.th-tile-active {
                background: linear-gradient(135deg, rgba(6, 78, 59, 0.45) 0%, rgba(17, 94, 89, 0.35) 100%);
                border-color: rgba(16, 185, 129, 0.35);
            }
            .th-bento-tile.th-tile-warn {
                background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
                border-color: #fde68a;
            }
            html.dark .th-theme-activity .th-bento-tile.th-tile-warn {
                background: linear-gradient(135deg, rgba(120, 53, 15, 0.4) 0%, rgba(146, 64, 14, 0.25) 100%);
                border-color: rgba(245, 158, 11, 0.35);
            }
            .th-tile-label {
                display: flex;
                align-items: center;
                gap: 6px;
                font-size: 11.5px;
                font-weight: 500 !important;
                color: var(--th-muted);
                margin-bottom: 6px;
            }
            .th-tile-value {
                font-size: 20px;
                font-weight: 700 !important;
                color: var(--th-title);
                line-height: 1.25;
                font-variant-numeric: tabular-nums;
            }
            .th-tile-meta {
                margin-top: 6px;
                font-size: 12px;
                color: var(--th-muted);
                display: flex;
                flex-wrap: wrap;
                align-items: center;
                gap: 6px;
            }
            .th-progress-track {
                width: 100%;
                height: 5px;
                border-radius: 999px;
                background: rgba(15, 23, 42, 0.08);
                overflow: hidden;
                margin-top: 9px;
            }
            html.dark .th-theme-activity .th-progress-track {
                background: rgba(255, 255, 255, 0.1);
            }
            .th-progress-fill {
                height: 100%;
                border-radius: 999px;
                background: linear-gradient(90deg, #10b981 0%, #14b8a6 100%);
                transition: width 0.5s ease;
            }
            .th-progress-fill.is-warn {
                background: linear-gradient(90deg, #f59e0b 0%, #f97316 100%);
            }
            .th-doc-pill {
                display: inline-flex;
                align-items: center;
                gap: 5px;
                padding: 3px 9px;
                border-radius: 8px;
                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
                font-size: 12px;
                font-weight: 600 !important;
                background: var(--th-doc-bg);
                color: var(--th-doc-fg);
                border: 1px solid var(--th-doc-border);
                white-space: nowrap;
            }
            .th-status-pill {
                display: inline-flex;
                align-items: center;
                gap: 6px;
                padding: 4px 10px;
                border-radius: 999px;
                font-size: 11.5px;
                font-weight: 600 !important;
                white-space: nowrap;
            }
            .th-status-pill.is-active {
                background: rgba(16, 185, 129, 0.12);
                color: #047857;
                border: 1px solid rgba(16, 185, 129, 0.28);
            }
            html.dark .th-theme-activity .th-status-pill.is-active {
                background: rgba(16, 185, 129, 0.18);
                color: #6ee7b7;
                border-color: rgba(16, 185, 129, 0.35);
            }
            .th-status-pill.is-expired {
                background: rgba(100, 116, 139, 0.1);
                color: var(--th-muted);
                border: 1px solid rgba(100, 116, 139, 0.2);
            }
            .th-status-dot {
                width: 6px;
                height: 6px;
                border-radius: 999px;
                background: currentColor;
            }
            .th-notice-line {
                display: flex;
                align-items: center;
                gap: 8px;
                padding: 9px 13px;
                border-radius: 12px;
                background: var(--th-info-bg);
                border: 1px solid var(--th-info-border);
                font-size: 12px;
                color: var(--th-muted);
                margin-bottom: 14px;
                line-height: 1.45;
            }
            .th-table-wrap {
                border: 1px solid var(--th-tile-border);
                border-radius: 16px;
                overflow: hidden;
            }
            .th-table {
                width: 100%;
                border-collapse: collapse;
                text-align: left;
            }
            .th-table thead th {
                padding: 11px 14px;
                font-size: 11.5px;
                font-weight: 500 !important;
                color: var(--th-muted);
                background: var(--th-tile-bg);
                border-bottom: 1px solid var(--th-tile-border);
                white-space: nowrap;
            }
            .th-table tbody td {
                padding: 13px 14px;
                font-size: 13px;
                border-bottom: 1px solid var(--th-divider);
                vertical-align: middle;
            }
            .th-table tbody tr:last-child td {
                border-bottom: none;
            }
            .th-table tbody tr:hover {
                background: var(--th-row-hover);
            }
            .th-mobile-list {
                display: none;
                flex-direction: column;
                gap: 10px;
            }
            .th-mobile-item {
                background: var(--th-tile-bg);
                border: 1px solid var(--th-tile-border);
                border-radius: 16px;
                padding: 14px;
            }
            .th-empty-box {
                background: var(--th-tile-bg);
                border: 1px dashed var(--th-tile-border);
                border-radius: 16px;
                padding: 20px;
                display: flex;
                align-items: center;
                gap: 14px;
            }
            .th-empty-icon {
                width: 42px;
                height: 42px;
                border-radius: 12px;
                background: rgba(37, 99, 235, 0.1);
                color: #2563eb;
                display: flex;
                align-items: center;
                justify-content: center;
                font-size: 20px;
                flex-shrink: 0;
            }
            html.dark .th-theme-activity .th-empty-icon {
                background: rgba(99, 102, 241, 0.2);
                color: #a5b4fc;
            }
            .th-swal-wrap {
                text-align: left;
                font-family: 'Prompt', sans-serif;
            }
            .th-swal-card {
                background: #f8fafc;
                border: 1px solid #e2e8f0;
                border-radius: 16px;
                padding: 14px 16px;
                margin-bottom: 12px;
            }
            .th-swal-row {
                display: flex;
                justify-content: space-between;
                align-items: center;
                gap: 10px;
                padding: 6px 0;
                font-size: 13px;
                border-bottom: 1px dashed #e2e8f0;
            }
            .th-swal-row:last-child {
                border-bottom: none;
                padding-bottom: 0;
            }
            .th-swal-actions {
                display: flex;
                gap: 10px;
                margin-top: 14px;
            }
            .th-swal-cancel {
                padding: 10px 16px;
                border-radius: 14px;
                border: 1px solid #e2e8f0;
                background: #ffffff;
                color: #475569;
                font-size: 13px;
                font-weight: 500;
                cursor: pointer;
                transition: background 0.15s ease;
            }
            .th-swal-cancel:hover {
                background: #f1f5f9;
            }
            @media (max-width: 767px) {
                .th-card { padding: 16px; border-radius: 20px; }
                .th-bento-grid { grid-template-columns: 1fr; gap: 10px; }
                .th-cta-btn { width: 100%; }
                .th-table-wrap { display: none; }
                .th-mobile-list { display: flex; }
                .th-swal-actions { flex-direction: column; }
            }
        `;

        const style = document.createElement('style');
        style.id = 'th-modern-styles';
        style.textContent = css;
        document.head.appendChild(style);
    }

    function buildStatusPill(item, includeDays) {
        if (item.is_active) {
            const d = Number(item.days_remaining || 0);
            const daysLabel = d > 0 ? 'เหลือ ' + d + ' วัน' : 'วันสุดท้าย';
            return '<span class="th-status-pill is-active"><span class="th-status-dot"></span><span>ยังมีผลใช้งาน' + (includeDays ? ' • ' + escapeHtml(daysLabel) : '') + '</span></span>';
        }
        return '<span class="th-status-pill is-expired"><span class="th-status-dot"></span><span>หมดอายุแล้ว</span></span>';
    }

    function buildBentoSummary(historyData) {
        const totalRecent = Number(historyData.total_recent || 0);
        const activeCount = Number(historyData.active_count || 0);
        const totalAllTime = Number(historyData.total_all_time || 0);
        const windowDays = Number(historyData.window_days || ((Number(historyData.window_months || 3)) * 30));
        const target = historyData.latest_active || historyData.latest_request;

        if (totalRecent === 0 || !target) {
            const priorNote = totalAllTime > 0
                ? ' (มีประวัติก่อนหน้านี้อีก ' + totalAllTime + ' ครั้ง)'
                : '';
            return '<div class="th-empty-box">'
                + '<div class="th-empty-icon"><i class="ph-bold ph-file-text"></i></div>'
                + '<div style="min-width:0;flex:1">'
                + '<div style="font-size:13.5px;font-weight:600;color:var(--th-title)">ยังไม่พบประวัติการขอหนังสือรับรองในช่วง ' + windowDays + ' วันที่ผ่านมา' + escapeHtml(priorNote) + '</div>'
                + '<div style="font-size:12px;color:var(--th-muted);margin-top:2px">เมื่อกดปุ่มขอพิมพ์ PDF ระบบจะบันทึกวันที่ขอและเลขที่หนังสือไว้เป็นหลักฐานโดยอัตโนมัติ</div>'
                + '</div>'
                + '</div>';
        }

        const daysRemaining = Number(target.days_remaining || 0);
        const isActive = Boolean(target.is_active);
        const pct = isActive ? Math.max(4, Math.min(100, Math.round((daysRemaining / Math.max(1, windowDays)) * 100))) : 0;
        const isExpiringSoon = isActive && daysRemaining <= 14;
        const tileStateCls = isActive ? (isExpiringSoon ? 'th-tile-warn' : 'th-tile-active') : '';

        const tile1 = '<div class="th-bento-tile">'
            + '<div class="th-tile-label"><i class="ph-bold ph-files" style="color:#2563eb"></i><span>คำขอใน ' + windowDays + ' วัน</span></div>'
            + '<div class="th-tile-value">' + totalRecent + ' <span style="font-size:13px;font-weight:500;color:var(--th-muted)">ครั้ง</span></div>'
            + '<div class="th-tile-meta">'
            + (activeCount > 0
                ? '<span class="th-status-pill is-active"><span class="th-status-dot"></span><span>ใช้งานได้ ' + activeCount + ' ฉบับ</span></span>'
                : '<span class="th-status-pill is-expired"><span class="th-status-dot"></span><span>ไม่มีฉบับที่ยังใช้งาน</span></span>')
            + '</div>'
            + '</div>';

        const tile2 = '<div class="th-bento-tile">'
            + '<div class="th-tile-label"><i class="ph-bold ph-calendar-check" style="color:#4f46e5"></i><span>ขอครั้งล่าสุด</span></div>'
            + '<div class="th-tile-value" style="font-size:17px">' + escapeHtml(toShortThaiDate(target.issued_date_thai)) + '</div>'
            + '<div class="th-tile-meta">'
            + (target.issued_time_text ? '<span>' + escapeHtml(target.issued_time_text) + '</span><span>•</span>' : '')
            + '<span class="th-doc-pill">' + escapeHtml(target.doc_no) + '</span>'
            + '</div>'
            + '</div>';

        const expiryHeadline = isActive
            ? (daysRemaining > 0 ? 'เหลืออีก ' + daysRemaining + ' วัน' : 'วันสุดท้ายที่ใช้งาน')
            : 'หมดอายุแล้ว';
        const tile3 = '<div class="th-bento-tile ' + tileStateCls + '">'
            + '<div class="th-tile-label"><i class="ph-bold ph-shield-check" style="color:' + (isActive ? '#059669' : '#64748b') + '"></i><span>อายุใช้งานฉบับล่าสุด</span></div>'
            + '<div class="th-tile-value" style="font-size:17px">' + escapeHtml(expiryHeadline) + '</div>'
            + '<div class="th-tile-meta"><span>ใช้ได้ถึง ' + escapeHtml(toShortThaiDate(target.expires_date_thai)) + '</span></div>'
            + (isActive
                ? '<div class="th-progress-track"><div class="th-progress-fill' + (isExpiringSoon ? ' is-warn' : '') + '" style="width:' + pct + '%"></div></div>'
                : '')
            + '</div>';

        const noticeLine = '<div class="th-notice-line">'
            + '<i class="ph-bold ph-info" style="font-size:15px;color:#2563eb;flex-shrink:0"></i>'
            + '<span>หมายเหตุ : เอกสารนี้มีอายุไม่เกิน ' + windowDays + ' วัน นับแต่วันที่ออกเอกสาร หากต้องการใช้ฉบับใหม่หรือมีกิจกรรมเพิ่มเติม สามารถกดขอพิมพ์ฉบับใหม่ได้ตลอด</span>'
            + '</div>';

        return '<div class="th-bento-grid">' + tile1 + tile2 + tile3 + '</div>' + noticeLine;
    }

    function buildTableRows(items) {
        return items.map(function (item, idx) {
            const metaLine = (item.issued_time_text ? 'เวลา ' + escapeHtml(item.issued_time_text) + ' • ' : '')
                + escapeHtml(item.issued_by_label || 'นักศึกษาขอผ่านระบบ');

            return '<tr>'
                + '<td style="text-align:center;color:var(--th-muted);font-variant-numeric:tabular-nums">' + (idx + 1) + '</td>'
                + '<td>'
                + '<div style="font-weight:500;color:var(--th-title);white-space:nowrap">' + escapeHtml(item.issued_date_thai) + '</div>'
                + '<div style="font-size:11.5px;color:var(--th-muted);margin-top:2px">' + metaLine + '</div>'
                + '</td>'
                + '<td><span class="th-doc-pill">' + escapeHtml(item.doc_no) + '</span></td>'
                + '<td style="white-space:nowrap;color:var(--th-text)">' + escapeHtml(item.expires_date_thai) + '</td>'
                + '<td style="text-align:right">' + buildStatusPill(item, true) + '</td>'
                + '</tr>';
        }).join('');
    }

    function buildMobileCards(items) {
        return items.map(function (item) {
            const metaLine = (item.issued_time_text ? escapeHtml(item.issued_time_text) + ' • ' : '')
                + escapeHtml(item.issued_by_label || 'นักศึกษาขอผ่านระบบ');

            return '<div class="th-mobile-item">'
                + '<div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;margin-bottom:10px">'
                + '<span class="th-doc-pill">' + escapeHtml(item.doc_no) + '</span>'
                + buildStatusPill(item, true)
                + '</div>'
                + '<div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;font-size:12px">'
                + '<div><div style="color:var(--th-muted);font-size:11px">วันที่ขอ</div><div style="font-weight:600;color:var(--th-title)">' + escapeHtml(toShortThaiDate(item.issued_date_thai)) + '</div><div style="color:var(--th-muted);font-size:11px">' + metaLine + '</div></div>'
                + '<div><div style="color:var(--th-muted);font-size:11px">ใช้ได้ถึง</div><div style="font-weight:600;color:var(--th-title)">' + escapeHtml(toShortThaiDate(item.expires_date_thai)) + '</div></div>'
                + '</div>'
                + '</div>';
        }).join('');
    }

    function renderPanel(container, historyData, options) {
        if (!container) return;
        ensureStyles();

        const opts = options || {};
        const theme = opts.theme === 'activity' ? 'activity' : 'portfolio';

        if (!opts.isAuthenticated || !historyData) {
            container.innerHTML = '';
            container.classList.add('hidden');
            return;
        }

        container.classList.remove('hidden');

        const items = Array.isArray(historyData.items) ? historyData.items : [];
        const windowDays = Number(historyData.window_days || ((Number(historyData.window_months || 3)) * 30));
        const pdfUrl = opts.pdfUrl || '#';

        let recordsSection = '';
        if (items.length > 0) {
            recordsSection = '<div class="th-table-wrap">'
                + '<table class="th-table">'
                + '<thead><tr>'
                + '<th style="width:46px;text-align:center">#</th>'
                + '<th>วันที่ขอหนังสือรับรอง</th>'
                + '<th>เลขที่หนังสือ</th>'
                + '<th>ใช้ได้ถึงวันที่</th>'
                + '<th style="text-align:right">สถานะ</th>'
                + '</tr></thead>'
                + '<tbody>' + buildTableRows(items) + '</tbody>'
                + '</table>'
                + '</div>'
                + '<div class="th-mobile-list">' + buildMobileCards(items) + '</div>';
        }

        container.innerHTML = '<div class="th-card th-theme-' + theme + '">'
            + '<div class="th-accent-bar"></div>'
            + '<div class="th-header">'
            + '<div class="th-header-left">'
            + '<div class="th-icon-box"><i class="ph-bold ph-seal-check"></i></div>'
            + '<div style="min-width:0">'
            + '<div class="th-title-row">'
            + '<h3 class="th-title">ประวัติการขอหนังสือรับรองการเข้าร่วมกิจกรรม</h3>'
            + '<span class="th-period-chip">ย้อนหลัง ' + windowDays + ' วัน</span>'
            + '</div>'
            + '<p class="th-subtitle">ตั้งแต่ ' + escapeHtml(historyData.cutoff_date_thai || '-') + ' เป็นต้นมา • บันทึกเป็นหลักฐานอัตโนมัติ</p>'
            + '</div>'
            + '</div>'
            + '<a href="' + escapeHtml(pdfUrl) + '" target="_blank" rel="noopener noreferrer" data-transcript-print-btn="1" class="th-cta-btn">'
            + '<i class="ph-bold ph-printer" style="font-size:16px"></i>'
            + '<span>ขอ / พิมพ์หนังสือรับรอง (PDF)</span>'
            + '</a>'
            + '</div>'
            + buildBentoSummary(historyData)
            + recordsSection
            + '</div>';

        const cardBtn = container.querySelector('[data-transcript-print-btn="1"]');
        if (cardBtn && typeof opts.onTriggerPdf === 'function') {
            cardBtn.addEventListener('click', function (ev) {
                opts.onTriggerPdf(ev, cardBtn.getAttribute('href') || pdfUrl);
            });
        }
    }

    async function fetchHistory(config) {
        if (!config || !config.apiUrl || !config.studentId) return null;
        const fd = new FormData();
        fd.append('action', 'getMyTranscriptHistory');
        fd.append('student_id', config.studentId);
        if (config.csrfToken) {
            fd.append('csrf_token', config.csrfToken);
        }

        const res = await fetch(config.apiUrl, { method: 'POST', body: fd });
        if (!res.ok) return null;
        const json = await res.json();
        if (json && json.success && json.data) {
            if (typeof config.onUpdated === 'function') {
                config.onUpdated(json.data);
            }
            return json.data;
        }
        return null;
    }

    function scheduleRefresh(config) {
        if (!config || !config.apiUrl || !config.studentId) return;
        clearPendingTimers();

        [1600, 4200].forEach(function (delayMs) {
            pendingTimers.push(setTimeout(function () {
                fetchHistory(config).catch(function () {});
            }, delayMs));
        });

        if (!focusRefreshBound) {
            focusRefreshBound = true;
            const onFocus = function () {
                focusRefreshBound = false;
                window.removeEventListener('focus', onFocus);
                fetchHistory(config).catch(function () {});
            };
            window.addEventListener('focus', onFocus);
        }
    }

    function openPdfTab(pdfUrl, config) {
        window.open(pdfUrl, '_blank', 'noopener,noreferrer');
        scheduleRefresh(config);
    }

    function handleTrigger(config) {
        ensureStyles();
        const event = config.event || null;
        const pdfUrl = config.pdfUrl;
        const historyData = config.historyData || null;
        const recentCount = Number(historyData && historyData.total_recent ? historyData.total_recent : 0);
        const target = historyData ? (historyData.latest_active || historyData.latest_request) : null;

        if (!historyData || recentCount === 0 || !target) {
            if (event && !event.defaultPrevented && event.currentTarget && event.currentTarget.tagName === 'A') {
                scheduleRefresh(config);
                return true;
            }
            if (event) event.preventDefault();
            openPdfTab(pdfUrl, config);
            return false;
        }

        if (event) event.preventDefault();

        if (typeof global.Swal === 'undefined') {
            openPdfTab(pdfUrl, config);
            return false;
        }

        const timeLabel = target.issued_time_text ? ' (' + escapeHtml(target.issued_time_text) + ')' : '';
        const modalWindowDays = Number(historyData.window_days || ((Number(historyData.window_months || 3)) * 30));
        const html = '<div class="th-swal-wrap">'
            + '<p style="font-size:13px;color:#475569;margin:0 0 12px 0;line-height:1.5">'
            + 'ในช่วง <strong>' + modalWindowDays + ' วันที่ผ่านมา</strong> คุณได้ขอหนังสือรับรองแล้วทั้งหมด <strong>' + recentCount + ' ครั้ง</strong>'
            + '</p>'
            + '<div class="th-swal-card">'
            + '<div class="th-swal-row"><span style="color:#64748b">ครั้งล่าสุด</span><strong style="color:#0f172a">' + escapeHtml(target.issued_date_thai) + timeLabel + '</strong></div>'
            + '<div class="th-swal-row"><span style="color:#64748b">เลขที่หนังสือ</span><span class="th-doc-pill">' + escapeHtml(target.doc_no) + '</span></div>'
            + '<div class="th-swal-row"><span style="color:#64748b">สถานะอายุ</span>' + buildStatusPill(target, true) + '</div>'
            + '</div>'
            + '<p style="font-size:12px;color:#64748b;margin:0;line-height:1.45">'
            + 'หมายเหตุ : เอกสารนี้มีอายุไม่เกิน ' + modalWindowDays + ' วัน นับแต่วันที่ออกเอกสาร หากต้องการใช้ฉบับใหม่หรือมีกิจกรรมเพิ่มเติม สามารถกดดำเนินการพิมพ์ต่อได้ครับ'
            + '</p>'
            + '<div class="th-swal-actions">'
            + '<a id="swal-transcript-proceed-link" href="' + escapeHtml(pdfUrl) + '" target="_blank" rel="noopener noreferrer" class="th-cta-btn" style="flex:1">'
            + '<i class="ph-bold ph-printer"></i><span>ดำเนินการพิมพ์ / ขอฉบับใหม่</span>'
            + '</a>'
            + '<button id="swal-transcript-cancel-btn" type="button" class="th-swal-cancel">ปิด</button>'
            + '</div>'
            + '</div>';

        global.Swal.fire({
            icon: 'info',
            title: 'แจ้งเตือนประวัติการขอหนังสือรับรอง',
            html: html,
            showConfirmButton: false,
            showCancelButton: false,
            didOpen: function (popup) {
                const proceedLink = popup.querySelector('#swal-transcript-proceed-link');
                const cancelBtn = popup.querySelector('#swal-transcript-cancel-btn');
                if (proceedLink) {
                    proceedLink.addEventListener('click', function () {
                        global.Swal.close();
                        scheduleRefresh(config);
                    });
                }
                if (cancelBtn) {
                    cancelBtn.addEventListener('click', function () {
                        global.Swal.close();
                    });
                }
            }
        });

        return false;
    }

    global.TranscriptHistoryHelper = {
        renderPanel: renderPanel,
        fetchHistory: fetchHistory,
        scheduleRefresh: scheduleRefresh,
        handleTrigger: handleTrigger
    };
})(window);

<?php
require_once __DIR__ . '/config/security.php';
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/cast_helper.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$roomParam = digit_cast_normalize_room_code($_GET['room'] ?? '');
$isObsMode = (isset($_GET['obs']) && (string)$_GET['obs'] === '1') || (isset($_GET['ratio']) && (string)$_GET['ratio'] === '16:9');
$isAdminSession = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$initialRoom = ($roomParam !== '') ? digit_cast_get_room($roomParam) : null;

$canDisplay = ($initialRoom !== null) || ($roomParam === '' && $isAdminSession);
$initialError = '';
if ($roomParam !== '' && $initialRoom === null) {
    $initialError = 'ไม่พบรหัสห้อง ' . $roomParam . ' หรือห้องนำเสนอหมดอายุแล้ว กรุณากรอกรหัส 6 หลักใหม่จากหน้าควบคุมแอดมิน';
}

$initialState = $initialRoom
    ? ($initialRoom['state'] ?? digit_cast_default_state())
    : digit_cast_sanitize_state([
        'slide' => $_GET['slide'] ?? 'overview',
        'theme' => $_GET['theme'] ?? 'light',
        'activity_id' => $_GET['activity_id'] ?? 0,
        'year_filter' => $_GET['year'] ?? '',
    ], digit_cast_default_state());

$initialData = $canDisplay
    ? digit_cast_collect_executive_data(
        $pdo,
        (string)($initialState['year_filter'] ?? ''),
        (int)($initialState['activity_id'] ?? 0)
    )
    : null;

$checkinBaseUrl = app_absolute_url('checkin.php');
$homePublicUrl = rtrim((string)preg_replace('#/checkin\.php$#i', '', $checkinBaseUrl), '/') . '/';
if ($homePublicUrl === '/' && !empty($_SERVER['HTTP_HOST'])) {
    $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
    $homePublicUrl = $scheme . '://' . $_SERVER['HTTP_HOST'] . '/';
}
$logoUrl = app_url('assets/images/digit_logo.png');
$logoLightUrl = app_url('assets/images/digit_logo_light.png');
$buildingBgUrl = app_url('assets/images/bg-splash.jpg');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="DIGIT Cast">
    <title>DIGIT.CRRU Cast — จอนำเสนอผู้บริหารและประชาสัมพันธ์</title>
    <link rel="manifest" href="<?= app_url('manifest_cast.json') ?>?v=<?= @filemtime(__DIR__ . '/manifest_cast.json') ?: '1' ?>">
    <link rel="icon" type="image/x-icon" href="<?= app_url('assets/images/cast-app-icon.ico') ?>?v=<?= @filemtime(__DIR__ . '/assets/images/cast-app-icon.ico') ?: '1' ?>">
    <link rel="icon" type="image/png" href="<?= app_url('assets/images/cast-app-icon-192.png') ?>?v=<?= @filemtime(__DIR__ . '/assets/images/cast-app-icon-192.png') ?: '1' ?>">
    <link rel="apple-touch-icon" href="<?= app_url('assets/images/cast-app-icon-512.png') ?>?v=<?= @filemtime(__DIR__ . '/assets/images/cast-app-icon-512.png') ?: '1' ?>">
    <link rel="stylesheet" href="<?= app_url('assets/css/kasalongkham.css') ?>">
    <link rel="stylesheet" href="<?= app_url('assets/css/style.css') ?>?v=<?= @filemtime(__DIR__ . '/assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous"></script>
    <script src="<?= app_url('assets/js/qrcode.min.js') ?>"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@500;700;800;900&family=Prompt:wght@300;400;500;600;700;800&display=swap');

        /* Executive White Default Theme — Crisp, Airy, High-Contrast */
        :root {
            --cast-building-bg: url('<?= htmlspecialchars($buildingBgUrl, ENT_QUOTES, 'UTF-8') ?>');
            --bg-main: linear-gradient(155deg, #ffffff 0%, #f8fafc 52%, #f1f5f9 100%);
            --surface: #ffffff;
            --surface-header: rgba(255, 255, 255, 0.94);
            --surface-strong: #ffffff;
            --surface-border: #e2e8f0;
            --card-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 10px 28px -14px rgba(15, 23, 42, 0.10);
            --card-hover-shadow: 0 14px 32px -14px rgba(79, 70, 229, 0.22);
            --text-primary: #0f172a;
            --text-secondary: #334155;
            --text-muted: #64748b;
            --accent-indigo: #4f46e5;
            --accent-blue: #0284c7;
            --accent-emerald: #059669;
            --accent-amber: #d97706;
            --accent-purple: #7c3aed;
            --accent-rose: #e11d48;
            --bar-track: #e8eef6;
            --item-bg: #f8fafc;
            --item-border: #e2e8f0;
            --item-hover: #eef2ff;
            --pill-indigo-bg: #eef2ff;
            --pill-indigo-border: #c7d2fe;
            --pill-emerald-bg: #ecfdf5;
            --pill-emerald-border: #a7f3d0;
            --pill-blue-bg: #f0f9ff;
            --pill-blue-border: #bae6fd;
            --pill-amber-bg: #fffbeb;
            --pill-amber-border: #fde68a;
            --pill-rose-bg: #fff1f2;
            --pill-rose-border: #fecdd3;
            --svg-dot-stroke: #ffffff;
            --modal-overlay: rgba(15, 23, 42, 0.45);
            --modal-head-bg: #f8fafc;
            --input-bg: #f8fafc;
        }

        body.theme-dark {
            --bg-main: radial-gradient(circle at 12% 10%, #1e1b4b 0%, #0b1120 45%, #030712 100%);
            --surface: rgba(15, 23, 42, 0.80);
            --surface-header: rgba(15, 23, 42, 0.88);
            --surface-strong: rgba(30, 41, 59, 0.94);
            --surface-border: rgba(148, 163, 184, 0.18);
            --card-shadow: 0 12px 32px -14px rgba(0, 0, 0, 0.45);
            --card-hover-shadow: 0 14px 32px -14px rgba(99, 102, 241, 0.42);
            --text-primary: #f8fafc;
            --text-secondary: #cbd5e1;
            --text-muted: #94a3b8;
            --accent-indigo: #818cf8;
            --accent-blue: #38bdf8;
            --accent-emerald: #34d399;
            --accent-amber: #fbbf24;
            --accent-purple: #a78bfa;
            --accent-rose: #fb7185;
            --bar-track: rgba(148, 163, 184, 0.16);
            --item-bg: rgba(148, 163, 184, 0.07);
            --item-border: rgba(148, 163, 184, 0.18);
            --item-hover: rgba(99, 102, 241, 0.16);
            --pill-indigo-bg: rgba(99, 102, 241, 0.18);
            --pill-indigo-border: rgba(99, 102, 241, 0.36);
            --pill-emerald-bg: rgba(16, 185, 129, 0.14);
            --pill-emerald-border: rgba(16, 185, 129, 0.35);
            --pill-blue-bg: rgba(56, 189, 248, 0.14);
            --pill-blue-border: rgba(56, 189, 248, 0.32);
            --pill-amber-bg: rgba(245, 158, 11, 0.16);
            --pill-amber-border: rgba(245, 158, 11, 0.35);
            --pill-rose-bg: rgba(244, 63, 94, 0.16);
            --pill-rose-border: rgba(244, 63, 94, 0.36);
            --svg-dot-stroke: #0f172a;
            --modal-overlay: rgba(2, 6, 23, 0.74);
            --modal-head-bg: rgba(99, 102, 241, 0.08);
            --input-bg: rgba(15, 23, 42, 0.65);
        }

        * { box-sizing: border-box; }

        html, body {
            margin: 0;
            padding: 0;
            width: 100%;
            height: 100%;
            font-family: 'Prompt', sans-serif;
            background: var(--bg-main);
            color: var(--text-primary);
            overflow: hidden;
        }

        .font-outfit { font-family: 'Outfit', sans-serif; }
        .font-heading { font-family: 'Kasalongkham', 'Prompt', sans-serif; }
        .cast-brand-logo {
            display: block;
            width: auto;
            object-fit: contain;
            background: transparent;
        }
        body.theme-dark .cast-brand-logo {
            filter: drop-shadow(0 4px 16px rgba(0, 0, 0, 0.45));
        }

        .cast-stage {
            width: 100vw;
            height: 100vh;
            display: flex;
            flex-direction: column;
            position: relative;
            overflow: hidden;
        }

        .cast-stage.cast-fixed-res {
            zoom: 1 !important;
            max-width: none !important;
            min-height: 0 !important;
            overflow: hidden !important;
        }
        body.cast-obs-mode .cast-stage.cast-fixed-res {
            transform-origin: top left !important;
        }

        /* Ambient Orbs — whisper-soft pastel mist on Executive White */
        .cast-orb {
            position: fixed;
            border-radius: 9999px;
            filter: blur(110px);
            pointer-events: none;
            z-index: 0;
            opacity: 0.13;
        }
        body.theme-dark .cast-orb { opacity: 0.30; }

        .cast-header {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 10px 28px;
            background: var(--surface-header);
            border-bottom: 1px solid var(--surface-border);
            box-shadow: 0 1px 12px -6px rgba(15, 23, 42, 0.08);
            backdrop-filter: blur(16px);
            flex-shrink: 0;
        }

        .cast-banner {
            position: relative;
            z-index: 10;
            background: linear-gradient(90deg, #4f46e5 0%, #2563eb 52%, #0284c7 100%);
            color: #ffffff;
            padding: 6px 28px;
            font-size: clamp(0.82rem, 1.05vw, 1.02rem);
            font-weight: 600;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            flex-shrink: 0;
            box-shadow: 0 4px 16px -6px rgba(37, 99, 235, 0.35);
        }

        .cast-body {
            position: relative;
            z-index: 5;
            flex: 1;
            min-height: 0;
            min-width: 0;
            padding: clamp(12px, 1.4vh, 24px) clamp(18px, 2.2vw, 34px);
            overflow-x: hidden;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
        }

        .cast-card {
            background: var(--surface);
            border: 1px solid var(--surface-border);
            border-radius: 20px;
            backdrop-filter: blur(14px);
            box-shadow: var(--card-shadow);
            min-width: 0;
            overflow: hidden;
        }

        .cast-kpi {
            background: var(--surface);
            border: 1px solid var(--surface-border);
            border-radius: 18px;
            padding: clamp(11px, 1.25vw, 18px) clamp(13px, 1.4vw, 20px);
            position: relative;
            overflow: hidden;
            min-width: 0;
            box-shadow: var(--card-shadow);
        }

        .cast-kpi::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3.5px;
            background: var(--kpi-accent, linear-gradient(90deg, #4f46e5, #0ea5e9));
        }

        .kpi-icon-badge {
            width: 34px;
            height: 34px;
            border-radius: 11px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 18px;
        }

        .cast-footer {
            position: relative;
            z-index: 10;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 16px;
            padding: 8px 28px;
            background: var(--surface-header);
            border-top: 1px solid var(--surface-border);
            box-shadow: 0 -1px 12px -6px rgba(15, 23, 42, 0.06);
            font-size: 12px;
            color: var(--text-muted);
            flex-shrink: 0;
        }

        .slide-dots {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .slide-pill {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 5px 11px;
            border-radius: 9999px;
            background: var(--item-bg);
            border: 1px solid var(--item-border);
            color: var(--text-secondary);
            font-size: 11.5px;
            font-weight: 600;
            font-family: 'Prompt', sans-serif;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .slide-pill:hover {
            border-color: var(--accent-indigo);
            background: var(--item-hover);
            color: var(--accent-indigo);
            transform: translateY(-1px);
        }
        .slide-pill.active {
            background: linear-gradient(90deg, #4f46e5, #2563eb);
            border-color: transparent;
            color: #ffffff;
            box-shadow: 0 4px 14px -4px rgba(79, 70, 229, 0.52);
        }

        /* Interactive clickable affordances across all cards & rows */
        .cast-clickable {
            cursor: pointer;
            transition: transform 0.18s ease, border-color 0.18s ease, box-shadow 0.18s ease, background-color 0.18s ease;
        }
        .cast-clickable:hover {
            transform: translateY(-2px);
            border-color: var(--accent-indigo) !important;
            box-shadow: var(--card-hover-shadow);
        }
        .cast-row-click {
            cursor: pointer;
            border-radius: 12px;
            transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.15s ease;
        }
        .cast-row-click:hover {
            background: var(--item-hover) !important;
            border-color: var(--pill-indigo-border) !important;
            transform: translateX(2px);
        }
        .cast-title-link {
            cursor: pointer;
            transition: color 0.15s ease;
        }
        .cast-title-link:hover {
            color: var(--accent-indigo);
        }
        .cast-click-chip {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            font-size: 11px;
            font-weight: 600;
            color: var(--accent-indigo);
            opacity: 0.82;
            white-space: nowrap;
            flex-shrink: 0;
            transition: opacity 0.15s ease, transform 0.15s ease;
        }
        .cast-clickable:hover .cast-click-chip,
        .cast-row-click:hover .cast-click-chip {
            opacity: 1;
            transform: translateX(2px);
        }
        .cast-svg-dot {
            cursor: pointer;
            transition: r 0.15s ease, fill 0.15s ease;
        }
        .cast-svg-dot:hover {
            fill: #f59e0b;
        }

        /* Executive Drill-Down Modal */
        .cast-modal-overlay {
            position: fixed;
            inset: 0;
            z-index: 100;
            background: var(--modal-overlay);
            backdrop-filter: blur(8px);
            display: none;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .cast-modal-overlay.is-open {
            display: flex;
            animation: castModalFade 0.2s ease;
        }
        @keyframes castModalFade {
            from { opacity: 0; }
            to { opacity: 1; }
        }
        .cast-modal-dialog {
            width: min(1060px, 95vw);
            max-height: 88vh;
            background: var(--surface-strong);
            border: 1px solid var(--surface-border);
            border-radius: 24px;
            box-shadow: 0 28px 70px -18px rgba(15, 23, 42, 0.32);
            display: flex;
            flex-direction: column;
            overflow: hidden;
            color: var(--text-primary);
            animation: castModalPop 0.24s cubic-bezier(0.16, 1, 0.3, 1);
        }
        body.theme-dark .cast-modal-dialog {
            background: linear-gradient(180deg, rgba(15, 23, 42, 0.98) 0%, rgba(11, 17, 32, 0.98) 100%);
            box-shadow: 0 30px 80px -18px rgba(0, 0, 0, 0.68);
        }
        @keyframes castModalPop {
            from { opacity: 0; transform: translateY(14px) scale(0.98); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        .cast-modal-head {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            padding: 18px 24px;
            border-bottom: 1px solid var(--surface-border);
            background: var(--modal-head-bg);
            flex-shrink: 0;
        }
        .cast-modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow-y: auto;
            overflow-x: hidden;
            overscroll-behavior: contain;
            -webkit-overflow-scrolling: touch;
            padding: 20px 24px 26px;
            display: block;
            scrollbar-width: thin;
            scrollbar-color: rgba(99, 102, 241, 0.45) transparent;
        }
        .cast-modal-body::-webkit-scrollbar {
            width: 8px;
        }
        .cast-modal-body::-webkit-scrollbar-track {
            background: transparent;
        }
        .cast-modal-body::-webkit-scrollbar-thumb {
            background: rgba(99, 102, 241, 0.35);
            border-radius: 999px;
        }
        .cast-modal-body::-webkit-scrollbar-thumb:hover {
            background: rgba(99, 102, 241, 0.6);
        }
        .cast-modal-body > * + * {
            margin-top: 16px;
        }
        .cast-modal-body .cast-card {
            overflow: visible;
        }
        .cast-modal-body .cast-table-card {
            overflow-x: auto;
            overflow-y: visible;
        }
        .cast-modal-close {
            width: 36px;
            height: 36px;
            border-radius: 12px;
            border: 1px solid var(--surface-border);
            background: var(--surface);
            color: var(--text-primary);
            font-size: 18px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            transition: all 0.15s ease;
        }
        .cast-modal-close:hover {
            border-color: #ef4444;
            color: #f87171;
        }
        .cast-search-input {
            width: 100%;
            padding: 9px 14px;
            border-radius: 12px;
            border: 1px solid var(--surface-border);
            background: var(--surface);
            color: var(--text-primary);
            font-family: 'Prompt', sans-serif;
            font-size: 13px;
            outline: none;
        }
        .cast-search-input:focus {
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.2);
        }
        .cast-filter-btn {
            padding: 6px 12px;
            border-radius: 999px;
            border: 1px solid var(--surface-border);
            background: var(--surface);
            color: var(--text-secondary);
            font-family: 'Prompt', sans-serif;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .cast-filter-btn:hover { border-color: #6366f1; color: var(--text-primary); }
        .cast-filter-btn.active {
            background: linear-gradient(90deg, #4f46e5, #2563eb);
            border-color: transparent;
            color: #ffffff;
        }
        .cast-detail-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px;
        }
        .cast-detail-table th {
            text-align: left;
            padding: 9px 12px;
            font-size: 11.5px;
            font-weight: 700;
            color: var(--text-muted);
            border-bottom: 1px solid var(--surface-border);
            white-space: nowrap;
        }
        .cast-detail-table td {
            padding: 10px 12px;
            border-bottom: 1px solid var(--surface-border);
            vertical-align: middle;
        }
        .cast-detail-table tr.clickable-tr {
            cursor: pointer;
            transition: background-color 0.14s ease;
        }
        .cast-detail-table tr.clickable-tr:hover td {
            background: rgba(99, 102, 241, 0.12);
        }

        .cast-controls {
            display: flex;
            align-items: center;
            gap: 8px;
            opacity: 0.45;
            transition: opacity 0.2s ease;
        }
        .cast-controls:hover { opacity: 1; }
        .ctrl-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 5px;
            height: 30px;
            padding: 0 11px;
            border-radius: 9px;
            border: 1px solid var(--surface-border);
            background: var(--surface-strong);
            color: var(--text-primary);
            font-size: 12px;
            font-weight: 500;
            cursor: pointer;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .ctrl-btn:hover {
            border-color: #6366f1;
            transform: translateY(-1px);
        }

        .cast-fade {
            animation: castFadeIn 0.34s cubic-bezier(0.16, 1, 0.3, 1);
            min-width: 0;
        }
        .cast-no-fade {
            min-width: 0;
        }
        @keyframes castFadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .bar-track {
            width: 100%;
            height: 9px;
            border-radius: 9999px;
            background: var(--bar-track);
            overflow: hidden;
        }
        .bar-fill {
            height: 100%;
            border-radius: 9999px;
            transition: width 0.7s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .live-pulse {
            display: inline-block;
            width: 9px;
            height: 9px;
            border-radius: 9999px;
            background: #10b981;
            box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
            animation: livePulse 1.8s infinite;
        }
        @keyframes livePulse {
            0% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
            70% { box-shadow: 0 0 0 10px rgba(16, 185, 129, 0); }
            100% { box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
        }

        /* Autoplay progress strip */
        .autoplay-progress-wrap {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3px;
            background: transparent;
            z-index: 30;
            overflow: hidden;
        }
        .autoplay-progress-bar {
            height: 100%;
            width: 0%;
            background: linear-gradient(90deg, #6366f1, #06b6d4, #10b981);
            transition: width 0.25s linear;
        }

        /* Pairing screen */
        .pair-wrap {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            position: relative;
            z-index: 10;
        }
        .pair-card {
            width: 100%;
            max-width: 520px;
            background: var(--surface);
            border: 1px solid var(--surface-border);
            border-radius: 28px;
            padding: 36px 32px;
            text-align: center;
            backdrop-filter: blur(20px);
            box-shadow: 0 24px 60px -18px rgba(15, 23, 42, 0.16);
        }
        .pair-input {
            width: 100%;
            text-align: center;
            font-family: 'Outfit', monospace;
            font-size: 38px;
            font-weight: 800;
            letter-spacing: 0.35em;
            padding: 16px 16px 16px 26px;
            border-radius: 18px;
            border: 2px solid var(--pill-indigo-border);
            background: var(--input-bg);
            color: var(--text-primary);
            outline: none;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }
        .pair-input:focus {
            border-color: #4f46e5;
            box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.16);
        }

        /* Responsive Layout Grid Primitives (Mobile / Tablet / Notebook / Desktop / Large 4K TV) */
        .cast-grid-4 {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 14px;
        }
        .cast-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 12px;
        }
        .cast-grid-2-wide {
            display: grid;
            grid-template-columns: minmax(0, 1.12fr) minmax(0, 0.88fr);
            gap: 16px;
        }
        .cast-grid-2-bal {
            display: grid;
            grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr);
            gap: 16px;
        }
        .cast-grid-2-even {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 16px;
        }
        .cast-grid-2-tight {
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(0, 1fr);
            gap: 10px;
        }
        .cast-grid-2-modal {
            display: grid;
            grid-template-columns: minmax(0, 1.25fr) minmax(0, 0.75fr);
            gap: 14px;
        }
        .cast-grid-2-modal-rev {
            display: grid;
            grid-template-columns: minmax(0, 0.85fr) minmax(0, 1.15fr);
            gap: 14px;
        }
        .cast-ring-card {
            display: flex;
            align-items: center;
            gap: 18px;
        }
        .cast-qr-box-lg {
            width: 248px;
            height: 248px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .cast-qr-box-lg img,
        .cast-qr-box-lg canvas {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain;
        }
        .cast-header-brand {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 0;
            flex: 1;
        }
        .cast-header-meta {
            display: flex;
            align-items: center;
            gap: 16px;
            flex-shrink: 0;
        }
        .cast-footer-nav {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            min-width: 0;
        }

        /* Tablet & Portrait Devices (<= 1024px) */
        @media (max-width: 1024px) {
            html, body {
                height: auto;
                overflow-x: hidden;
                overflow-y: auto;
            }
            .cast-stage {
                width: 100%;
                max-width: 100vw;
                height: auto;
                min-height: 100dvh;
                overflow-x: clip;
                overflow-y: visible;
            }
            .cast-header {
                position: sticky;
                top: 0;
                padding: 10px 18px;
                flex-wrap: wrap;
                gap: 10px;
            }
            #castMainTitle {
                max-width: 100% !important;
            }
            .cast-body {
                overflow: visible;
                padding: 16px 18px 20px;
            }
            .cast-footer {
                position: sticky;
                bottom: 0;
                padding: 10px 18px;
                flex-wrap: wrap;
                gap: 10px;
            }
            .cast-grid-4 {
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 12px;
            }
            .cast-grid-2-wide,
            .cast-grid-2-bal,
            .cast-grid-2-even,
            .cast-grid-2-modal,
            .cast-grid-2-modal-rev {
                grid-template-columns: minmax(0, 1fr);
                gap: 14px;
            }
            .cast-desktop-hint {
                display: none !important;
            }
        }

        /* Mobile Phones (<= 640px) */
        @media (max-width: 640px) {
            .cast-header {
                padding: 10px 12px;
                gap: 8px;
            }
            .cast-header-brand {
                width: 100%;
                gap: 10px;
            }
            .cast-header-meta {
                width: 100%;
                justify-content: space-between;
                padding-top: 6px;
                border-top: 1px solid var(--surface-border);
                gap: 10px;
            }
            .cast-header-meta > div:first-child {
                text-align: left !important;
                display: flex;
                align-items: baseline;
                gap: 8px;
            }
            #castMainTitle {
                white-space: normal !important;
                font-size: 0.98rem !important;
                line-height: 1.25;
            }
            .cast-banner {
                padding: 7px 12px;
                font-size: 0.8rem;
                text-align: left;
                justify-content: flex-start;
            }
            .cast-body {
                padding: 12px 12px 16px;
            }
            .cast-card {
                border-radius: 16px;
                padding: 14px !important;
            }
            .cast-kpi {
                border-radius: 14px;
                padding: 11px 12px !important;
            }
            .cast-grid-4 {
                gap: 10px;
            }
            .cast-grid-3,
            .cast-grid-2-tight {
                grid-template-columns: minmax(0, 1fr);
                gap: 10px;
            }
            .cast-ring-card {
                flex-direction: column;
                text-align: center;
                gap: 12px !important;
            }
            .cast-qr-box-lg {
                width: min(215px, 64vw);
                height: min(215px, 64vw);
            }
            .cast-footer {
                padding: 8px 10px;
                flex-direction: column;
                align-items: stretch;
                gap: 8px;
            }
            .cast-footer-nav {
                width: 100%;
                max-width: 100%;
                flex-wrap: nowrap;
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                scrollbar-width: none;
                padding-bottom: 2px;
            }
            .cast-footer-nav::-webkit-scrollbar { display: none; }
            .slide-dots {
                flex-wrap: nowrap;
                min-width: max-content;
            }
            .slide-pill {
                padding: 6px 12px;
                font-size: 12px;
                flex-shrink: 0;
            }
            #castSyncMeta {
                display: none;
            }
            .cast-controls {
                width: 100%;
                justify-content: space-between;
                opacity: 1 !important;
            }
            .ctrl-btn {
                height: 36px;
                padding: 0 12px;
                font-size: 12.5px;
            }
            .cast-modal-overlay {
                padding: 8px;
                align-items: flex-end;
            }
            .cast-modal-dialog {
                width: 100%;
                max-height: 92dvh;
                border-radius: 20px;
            }
            .cast-modal-head {
                padding: 14px 16px;
            }
            .cast-modal-body {
                padding: 14px 14px 20px;
            }
            .pair-card {
                padding: 26px 20px;
                border-radius: 22px;
            }
            .pair-input {
                font-size: 30px;
                letter-spacing: 0.28em;
                padding: 13px 12px 13px 20px;
            }
        }

        /* Large Screens / Full HD+ Boardroom TVs (>= 1920px) */
        @media (min-width: 1920px) {
            .cast-header { padding: 14px 42px; }
            .cast-banner { padding: 8px 42px; font-size: 1.08rem; }
            .cast-body { padding: 20px 42px; }
            .cast-footer { padding: 12px 42px; font-size: 13.5px; }
            .cast-grid-4 { gap: 20px; }
            .cast-grid-2-wide, .cast-grid-2-bal, .cast-grid-2-even { gap: 22px; }
            .cast-card { border-radius: 24px; }
            .cast-kpi { border-radius: 22px; padding: 18px 22px; }
            .slide-pill { font-size: 13.5px; padding: 6px 15px; }
            .ctrl-btn { height: 36px; padding: 0 14px; font-size: 13.5px; }
            .bar-track { height: 11px; }
            .cast-qr-box-lg { width: 295px; height: 295px; }
            .cast-modal-dialog { width: min(1320px, 90vw); }
            .cast-detail-table { font-size: 14.5px; }
        }

        /* Ultra-Large / 4K Conference TVs & Auditorium Projectors (>= 2560px) */
        @media (min-width: 2560px) {
            .cast-stage { zoom: 1.25; }
            .cast-modal-dialog { width: min(1600px, 86vw); zoom: 1.18; }
        }

        /* =====================================================================
         * Slide 8: Event Signage / Digital Backdrop & Poster Stage
         * ===================================================================== */
        .cast-stage.cast-backdrop-clean #castHeader,
        .cast-stage.cast-backdrop-clean .autoplay-progress-wrap,
        .cast-stage.cast-backdrop-clean .signage-top-bar,
        body.cast-is-fullscreen .autoplay-progress-wrap,
        body.cast-is-fullscreen .signage-top-bar,
        body.cast-obs-mode .autoplay-progress-wrap,
        body.cast-obs-mode .signage-top-bar {
            display: none !important;
        }
        .cast-stage.cast-backdrop-clean .cast-body {
            padding: 0 !important;
        }
        .cast-stage.cast-backdrop-clean .cast-footer,
        body.cast-is-fullscreen .cast-footer {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            opacity: 0;
            pointer-events: none;
            transform: translateY(100%);
            transition: opacity 0.22s ease, transform 0.22s ease;
            z-index: 40;
        }
        body.cast-footer-peek .cast-stage.cast-backdrop-clean .cast-footer,
        body.cast-is-fullscreen.cast-footer-peek .cast-footer,
        .cast-stage.cast-backdrop-clean .cast-footer:focus-within,
        body.cast-is-fullscreen .cast-footer:focus-within {
            opacity: 1;
            pointer-events: auto;
            transform: translateY(0);
        }
        body.cast-is-fullscreen .cast-desktop-hint {
            display: none !important;
        }
        body.cast-is-fullscreen.cast-cursor-hidden,
        body.cast-is-fullscreen.cast-cursor-hidden * {
            cursor: none !important;
        }
        .signage-stage {
            position: relative;
            flex: 1;
            width: 100%;
            min-height: 0;
            border-radius: 22px;
            overflow: hidden;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: clamp(22px, 3.8vw, 54px);
            border: 1px solid var(--surface-border);
            box-shadow: var(--card-shadow);
        }
        .cast-stage.cast-backdrop-clean .signage-stage {
            border-radius: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }
        .signage-stage.signage-theme-white {
            background: radial-gradient(circle at 12% 14%, rgba(99, 102, 241, 0.09) 0%, transparent 44%),
                        radial-gradient(circle at 88% 84%, rgba(14, 165, 233, 0.09) 0%, transparent 46%),
                        linear-gradient(180deg, #ffffff 0%, #f8fafc 100%);
            color: #0f172a;
            --sg-title: #0f172a;
            --sg-sub: #475569;
            --sg-muted: #64748b;
            --sg-accent: #4f46e5;
            --sg-pill-bg: #eef2ff;
            --sg-pill-border: #c7d2fe;
            --sg-chip-bg: rgba(255, 255, 255, 0.9);
            --sg-chip-border: #e2e8f0;
            --sg-bar: linear-gradient(90deg, #4f46e5, #0284c7, #10b981);
        }
        .signage-stage.signage-theme-digit {
            background: radial-gradient(circle at 10% 15%, rgba(241, 89, 39, 0.12) 0%, transparent 46%),
                        radial-gradient(circle at 90% 85%, rgba(245, 158, 11, 0.11) 0%, transparent 48%),
                        linear-gradient(180deg, #ffffff 0%, #fffaf5 100%);
            color: #0f172a;
            --sg-title: #1e293b;
            --sg-sub: #475569;
            --sg-muted: #64748b;
            --sg-accent: #f15927;
            --sg-pill-bg: #fff1eb;
            --sg-pill-border: #fed7c3;
            --sg-chip-bg: rgba(255, 255, 255, 0.94);
            --sg-chip-border: #fde2d2;
            --sg-bar: linear-gradient(90deg, #f15927, #f97316, #fbbf24);
        }
        .signage-stage.signage-theme-royal {
            background: radial-gradient(circle at 15% 15%, rgba(56, 189, 248, 0.22) 0%, transparent 44%),
                        radial-gradient(circle at 85% 85%, rgba(99, 102, 241, 0.26) 0%, transparent 48%),
                        linear-gradient(135deg, #0b1120 0%, #1e1b4b 52%, #0f172a 100%);
            color: #f8fafc;
            --sg-title: #ffffff;
            --sg-sub: #cbd5e1;
            --sg-muted: #94a3b8;
            --sg-accent: #38bdf8;
            --sg-pill-bg: rgba(56, 189, 248, 0.16);
            --sg-pill-border: rgba(56, 189, 248, 0.36);
            --sg-chip-bg: rgba(15, 23, 42, 0.56);
            --sg-chip-border: rgba(148, 163, 184, 0.26);
            --sg-bar: linear-gradient(90deg, #38bdf8, #818cf8, #34d399);
        }
        .signage-stage.signage-theme-gala {
            background: radial-gradient(circle at 50% 0%, rgba(251, 191, 36, 0.18) 0%, transparent 52%),
                        radial-gradient(circle at 85% 90%, rgba(217, 119, 6, 0.14) 0%, transparent 46%),
                        linear-gradient(150deg, #090d1a 0%, #131b31 55%, #0c1222 100%);
            color: #fefce8;
            --sg-title: #ffffff;
            --sg-sub: #e2e8f0;
            --sg-muted: #cbd5e1;
            --sg-accent: #fbbf24;
            --sg-pill-bg: rgba(251, 191, 36, 0.15);
            --sg-pill-border: rgba(251, 191, 36, 0.42);
            --sg-chip-bg: rgba(15, 23, 42, 0.62);
            --sg-chip-border: rgba(251, 191, 36, 0.28);
            --sg-bar: linear-gradient(90deg, #d97706, #fbbf24, #fde68a, #d97706);
        }
        .signage-stage.signage-theme-building {
            background-image:
                linear-gradient(112deg, rgba(15, 23, 42, 0.86) 0%, rgba(15, 23, 42, 0.68) 54%, rgba(15, 23, 42, 0.42) 100%),
                linear-gradient(180deg, rgba(15, 23, 42, 0.22) 0%, rgba(15, 23, 42, 0.62) 100%),
                var(--cast-building-bg);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: #ffffff;
            --sg-title: #ffffff;
            --sg-sub: #e2e8f0;
            --sg-muted: #cbd5e1;
            --sg-accent: #fb923c;
            --sg-pill-bg: rgba(241, 89, 39, 0.28);
            --sg-pill-border: rgba(251, 146, 60, 0.62);
            --sg-chip-bg: rgba(15, 23, 42, 0.64);
            --sg-chip-border: rgba(255, 255, 255, 0.24);
            --sg-bar: linear-gradient(90deg, #f15927, #fb923c, #fbbf24);
        }
        .signage-stage.signage-theme-building h2,
        .signage-stage.signage-theme-building p {
            text-shadow: 0 3px 18px rgba(15, 23, 42, 0.55);
        }
        .signage-stage.signage-theme-building_light {
            background-image:
                linear-gradient(112deg, rgba(255, 255, 255, 0.93) 0%, rgba(255, 255, 255, 0.80) 52%, rgba(255, 255, 255, 0.46) 100%),
                linear-gradient(180deg, rgba(255, 255, 255, 0.28) 0%, rgba(255, 255, 255, 0.52) 100%),
                var(--cast-building-bg);
            background-size: cover;
            background-position: center;
            background-repeat: no-repeat;
            color: #0f172a;
            --sg-title: #0f172a;
            --sg-sub: #334155;
            --sg-muted: #475569;
            --sg-accent: #f15927;
            --sg-pill-bg: rgba(255, 255, 255, 0.90);
            --sg-pill-border: rgba(241, 89, 39, 0.35);
            --sg-chip-bg: rgba(255, 255, 255, 0.92);
            --sg-chip-border: rgba(226, 232, 240, 0.95);
            --sg-bar: linear-gradient(90deg, #f15927, #f97316, #fbbf24);
        }
        .signage-stage.signage-theme-building_light h2 {
            text-shadow: 0 2px 14px rgba(255, 255, 255, 0.85);
        }
        .signage-theme-royal .signage-logo,
        .signage-theme-gala .signage-logo,
        .signage-theme-building .signage-logo {
            filter: drop-shadow(0 6px 22px rgba(0, 0, 0, 0.58)) drop-shadow(0 2px 6px rgba(0, 0, 0, 0.42));
        }
        .signage-theme-building_light .signage-logo {
            filter: drop-shadow(0 2px 12px rgba(255, 255, 255, 0.94));
        }
        .signage-top-bar {
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 5px;
            background: var(--sg-bar);
        }
        .signage-gala-frame {
            position: absolute;
            inset: 14px;
            border-radius: 16px;
            border: 1px solid rgba(251, 191, 36, 0.30);
            pointer-events: none;
        }
        .signage-split {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: min(1560px, 95%);
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr);
            gap: clamp(22px, 3.2vw, 52px);
            align-items: center;
        }
        .signage-qr-box {
            width: clamp(300px, 44vh, 460px);
            height: clamp(300px, 44vh, 460px);
            margin: 0 auto;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .signage-qr-box img,
        .signage-qr-box canvas {
            width: 100% !important;
            height: 100% !important;
            object-fit: contain;
        }
        @media (max-width: 720px) {
            .signage-split {
                grid-template-columns: minmax(0, 1fr);
                text-align: center;
            }
            .signage-split-left {
                align-items: center !important;
                text-align: center !important;
            }
        }
        .signage-countdown-digits {
            font-family: 'Outfit', monospace;
            font-size: clamp(3.6rem, 9.2vw, 7rem);
            font-weight: 900;
            letter-spacing: 0.04em;
            line-height: 1;
            font-variant-numeric: tabular-nums;
            color: var(--sg-title);
        }
        .signage-poster-stage {
            position: relative;
            flex: 1;
            width: 100%;
            min-height: 0;
            border-radius: 22px;
            overflow: hidden;
            background: #0f172a;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--surface-border);
            box-shadow: var(--card-shadow);
        }
        body.theme-light .signage-poster-stage.fit-contain {
            background: #f8fafc;
        }
        .cast-stage.cast-backdrop-clean .signage-poster-stage,
        .cast-stage.cast-backdrop-clean .signage-video-stage {
            border-radius: 0 !important;
            border: none !important;
            box-shadow: none !important;
        }
        .signage-video-stage {
            position: relative;
            flex: 1;
            width: 100%;
            min-height: 0;
            border-radius: 22px;
            overflow: hidden;
            background: #020617;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 1px solid var(--surface-border);
            box-shadow: var(--card-shadow);
        }
        .signage-unmute-pill {
            position: absolute;
            top: 20px;
            right: 20px;
            z-index: 12;
            display: none;
            align-items: center;
            gap: 8px;
            padding: 10px 16px;
            border-radius: 999px;
            border: 1px solid rgba(255, 255, 255, 0.28);
            background: rgba(15, 23, 42, 0.82);
            backdrop-filter: blur(12px);
            color: #ffffff;
            font-family: 'Prompt', sans-serif;
            font-size: 13px;
            font-weight: 700;
            cursor: pointer;
            box-shadow: 0 12px 30px -10px rgba(0, 0, 0, 0.6);
        }
        .signage-unmute-pill.is-visible {
            display: inline-flex;
        }

        /* =====================================================================
         * Dedicated 16:9 OBS Studio / Broadcast Output Mode (?obs=1 or window.obsstudio)
         * Always fills 100% edge-to-edge (ZERO black borders) & hides nav chrome
         * ===================================================================== */
        html.cast-obs-html,
        body.cast-obs-mode {
            width: 100vw !important;
            height: 100vh !important;
            margin: 0 !important;
            padding: 0 !important;
            overflow: hidden !important;
            background: var(--bg-main) !important;
        }
        body.cast-obs-mode .cast-orb {
            display: none !important;
        }
        body.cast-obs-mode .cast-stage {
            position: fixed !important;
            top: 0 !important;
            left: 0 !important;
            width: 100vw !important;
            height: 100vh !important;
            max-width: none !important;
            min-height: 0 !important;
            margin: 0 !important;
            overflow: hidden !important;
            background: var(--bg-main) !important;
            transform-origin: top left !important;
            zoom: 1 !important;
        }
        body.cast-obs-mode .cast-footer,
        body.cast-obs-mode .cast-desktop-hint {
            display: none !important;
        }
        body.cast-obs-mode .cast-header {
            padding: 12px 32px !important;
            flex-wrap: nowrap !important;
        }
        body.cast-obs-mode .cast-body {
            padding: 16px 32px 20px !important;
            overflow: hidden !important;
        }
        body.cast-obs-mode .cast-stage.cast-backdrop-clean .cast-body {
            padding: 0 !important;
        }
        /* Keep crisp 16:9 desktop horizontal layout inside OBS regardless of Browser Source dimensions */
        body.cast-obs-mode .cast-grid-4 { grid-template-columns: repeat(4, minmax(0, 1fr)) !important; gap: 16px !important; }
        body.cast-obs-mode .cast-grid-3 { grid-template-columns: repeat(3, minmax(0, 1fr)) !important; gap: 14px !important; }
        body.cast-obs-mode .cast-grid-2-wide { grid-template-columns: minmax(0, 1.12fr) minmax(0, 0.88fr) !important; gap: 18px !important; }
        body.cast-obs-mode .cast-grid-2-bal { grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr) !important; gap: 18px !important; }
        body.cast-obs-mode .cast-grid-2-even { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important; gap: 18px !important; }
        body.cast-obs-mode .cast-grid-2-tight { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr) !important; gap: 12px !important; }
        body.cast-obs-mode .cast-ring-card { flex-direction: row !important; text-align: left !important; }
        body.cast-obs-mode .signage-split {
            grid-template-columns: minmax(0, 1.05fr) minmax(320px, 0.95fr) !important;
            text-align: left !important;
        }
        body.cast-obs-mode .signage-split-left {
            align-items: flex-start !important;
            text-align: left !important;
        }
        /* Crisp proportional upscale for Full HD 1920x1080+ OBS output */
        @media (min-width: 1700px) {
            body.cast-obs-mode .cast-header { padding: 18px 46px !important; }
            body.cast-obs-mode .cast-body { padding: 22px 46px 26px !important; }
            body.cast-obs-mode .cast-grid-4 { gap: 22px !important; }
            body.cast-obs-mode .cast-grid-2-wide,
            body.cast-obs-mode .cast-grid-2-bal,
            body.cast-obs-mode .cast-grid-2-even { gap: 24px !important; }
            body.cast-obs-mode .cast-kpi { padding: 20px 24px !important; border-radius: 22px !important; }
            body.cast-obs-mode .cast-card { border-radius: 24px !important; }
        }

        /* =====================================================================
         * Custom Right-Click Context Menu (Exit App / Switch Room / Fullscreen)
         * ===================================================================== */
        .cast-ctx-menu {
            position: fixed;
            top: 0;
            left: 0;
            min-width: 244px;
            max-width: min(300px, calc(100vw - 24px));
            padding: 8px;
            border-radius: 16px;
            background: rgba(15, 23, 42, 0.94);
            border: 1px solid rgba(255, 255, 255, 0.16);
            box-shadow: 0 24px 60px -12px rgba(2, 6, 23, 0.72), 0 0 0 1px rgba(15, 23, 42, 0.45);
            backdrop-filter: blur(18px);
            -webkit-backdrop-filter: blur(18px);
            color: #f8fafc;
            z-index: 9999;
            display: none;
            flex-direction: column;
            gap: 3px;
            user-select: none;
            animation: castCtxIn 0.12s cubic-bezier(0.16, 1, 0.3, 1);
        }
        .cast-ctx-menu.is-open {
            display: flex;
        }
        @keyframes castCtxIn {
            from { opacity: 0; transform: scale(0.96); }
            to { opacity: 1; transform: scale(1); }
        }
        .cast-ctx-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 6px 10px 8px;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 0.08em;
            color: #94a3b8;
            border-bottom: 1px solid rgba(148, 163, 184, 0.16);
            margin-bottom: 4px;
        }
        .cast-ctx-item {
            width: 100%;
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border: none;
            border-radius: 11px;
            background: transparent;
            color: #e2e8f0;
            font-family: 'Prompt', sans-serif;
            font-size: 13.5px;
            font-weight: 600;
            text-align: left;
            cursor: pointer;
            transition: background-color 0.14s ease, color 0.14s ease;
        }
        .cast-ctx-item:hover {
            background: rgba(99, 102, 241, 0.22);
            color: #ffffff;
        }
        .cast-ctx-item i {
            font-size: 17px;
            flex-shrink: 0;
        }
        .cast-ctx-sep {
            height: 1px;
            background: rgba(148, 163, 184, 0.18);
            margin: 4px 6px;
        }
        .cast-ctx-item.is-danger {
            color: #fda4af;
            background: rgba(225, 29, 72, 0.12);
        }
        .cast-ctx-item.is-danger:hover {
            background: #e11d48;
            color: #ffffff;
        }
        .cast-exit-toast {
            position: fixed;
            left: 50%;
            bottom: 28px;
            transform: translateX(-50%) translateY(16px);
            padding: 12px 20px;
            border-radius: 14px;
            background: rgba(15, 23, 42, 0.94);
            border: 1px solid rgba(251, 113, 133, 0.45);
            color: #f8fafc;
            font-size: 13.5px;
            font-weight: 600;
            box-shadow: 0 18px 42px -12px rgba(2, 6, 23, 0.65);
            backdrop-filter: blur(14px);
            z-index: 10000;
            opacity: 0;
            pointer-events: none;
            transition: opacity 0.2s ease, transform 0.2s ease;
            text-align: center;
            max-width: calc(100vw - 32px);
        }
        .cast-exit-toast.is-open {
            opacity: 1;
            transform: translateX(-50%) translateY(0);
        }
    </style>
</head>
<body class="<?= ($initialState['theme'] ?? 'light') === 'dark' ? 'theme-dark' : 'theme-light' ?><?= $isObsMode ? ' cast-obs-mode' : '' ?>">
    <div class="cast-orb" style="width:480px;height:480px;top:-140px;left:-120px;background:#6366f1;"></div>
    <div class="cast-orb" style="width:440px;height:440px;bottom:-150px;right:-90px;background:#0ea5e9;"></div>

    <?php if (!$canDisplay): ?>
    <!-- Pairing Screen for Smart TV / Projector PC -->
    <div class="pair-wrap">
        <div class="pair-card">
            <div style="display:inline-flex;align-items:center;justify-content:center;margin-bottom:18px;">
                <img src="<?= htmlspecialchars($logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="DIGIT.CRRU" class="cast-brand-logo" style="height:64px;max-width:240px;">
            </div>
            <div style="font-size:12px;font-weight:700;letter-spacing:0.16em;text-transform:uppercase;color:var(--accent-indigo);margin-bottom:6px;">DIGIT.CRRU CAST DISPLAY</div>
            <h1 class="font-heading" style="font-size:26px;font-weight:800;margin:0 0 8px 0;color:var(--text-primary);">เชื่อมต่อจอแสดงผลนำเสนอ</h1>
            <p style="font-size:14px;color:var(--text-muted);margin:0 0 24px 0;line-height:1.6;">
                กรอกรหัสห้อง 6 หลัก ที่แสดงบนหน้าควบคุม <strong style="color:var(--text-primary);">ศูนย์นำเสนอขึ้นจอ (Admin Cast Studio)</strong> เพื่อเริ่มฉายข้อมูลขึ้นจอทีวีหรือโปรเจกเตอร์
            </p>
            <?php if ($initialError !== ''): ?>
            <div style="background:#fef2f2;border:1px solid #fecaca;color:#b91c1c;border-radius:14px;padding:12px 14px;font-size:13px;margin-bottom:18px;">
                <i class="ph-bold ph-warning-circle" style="margin-right:4px;"></i><?= htmlspecialchars($initialError, ENT_QUOTES, 'UTF-8') ?>
            </div>
            <?php endif; ?>
            <div id="castResumeBox" style="display:none;margin-bottom:14px;">
                <a id="castResumeLink" href="#" style="width:100%;padding:12px 16px;border-radius:14px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);color:var(--accent-emerald);font-size:14px;font-weight:700;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:8px;">
                    <span class="live-pulse"></span>
                    <span id="castResumeLabel">เชื่อมต่อห้องล่าสุดอีกครั้ง</span>
                </a>
            </div>
            <form id="castPairForm" method="GET" action="cast.php" style="display:flex;flex-direction:column;gap:14px;">
                <input type="text" name="room" inputmode="numeric" maxlength="9" pattern="[0-9]{6}" autocomplete="off" autofocus placeholder="000000" class="pair-input" oninput="this.value=this.value.replace(/\D+/g,'').slice(0,6);" required>
                <button type="submit" style="width:100%;padding:15px 20px;border:none;border-radius:16px;background:linear-gradient(135deg,#4f46e5,#2563eb);color:#fff;font-size:16px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;box-shadow:0 10px 24px -8px rgba(79,70,229,0.55);">
                    <i class="ph-bold ph-broadcast" style="font-size:20px;"></i>
                    <span>เชื่อมต่อหน้าจอนี้</span>
                </button>
            </form>
            <div id="castPairInstallWrap" style="margin-top:16px;padding-top:16px;border-top:1px solid var(--surface-border);">
                <button type="button" id="castPairInstallBtn" onclick="triggerCastAppInstall()" style="width:100%;padding:11px 16px;border-radius:14px;border:1px solid var(--pill-indigo-border);background:var(--pill-indigo-bg);color:var(--accent-indigo);font-family:'Prompt',sans-serif;font-size:13.5px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:8px;transition:all 0.16s ease;">
                    <i class="ph-bold ph-download-simple" style="font-size:18px;"></i>
                    <span>ติดตั้งเป็นแอปลงคอมเครื่องนี้ (DIGIT Cast App)</span>
                </button>
                <div id="castInstallHint" style="display:none;margin-top:10px;padding:10px 12px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);font-size:12px;color:var(--text-secondary);text-align:left;line-height:1.55;"></div>
            </div>
            <div style="margin-top:18px;font-size:12px;color:var(--text-muted);display:flex;align-items:center;justify-content:center;gap:10px;flex-wrap:wrap;">
                <span>คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย</span>
                <span>•</span>
                <a href="<?= app_url('') ?>" style="color:var(--accent-indigo);text-decoration:none;font-weight:600;">กลับหน้าหลัก</a>
                <button type="button" id="castPairExitBtn" onclick="window.closeCastApp && window.closeCastApp()" style="display:none;align-items:center;gap:5px;padding:4px 11px;border-radius:999px;border:1px solid var(--pill-rose-border);background:var(--pill-rose-bg);color:var(--accent-rose);font-family:'Prompt',sans-serif;font-size:12px;font-weight:700;cursor:pointer;">
                    <i class="ph-bold ph-power"></i>
                    <span>ปิดโปรแกรม</span>
                </button>
            </div>
        </div>
    </div>
    <script>
    (function () {
        'use strict';
        if ('serviceWorker' in navigator) {
            navigator.serviceWorker.register('<?= app_url('sw.js') ?>').catch(() => {});
        }
        const pairUrlParams = new URLSearchParams(window.location.search);
        const isAppQuery = pairUrlParams.get('app') === '1';
        const isStandalone = window.matchMedia('(display-mode: standalone)').matches
            || window.matchMedia('(display-mode: fullscreen)').matches
            || window.navigator.standalone === true
            || isAppQuery;
        const installWrap = document.getElementById('castPairInstallWrap');
        if (isStandalone && installWrap) {
            installWrap.style.display = 'none';
        }
        const pairExitBtn = document.getElementById('castPairExitBtn');
        if (isStandalone && pairExitBtn) {
            pairExitBtn.style.display = 'inline-flex';
        }

        // Navigate via location.replace() so window.history.length stays 1 (allows window.close() cleanly in Desktop App / Kiosk)
        function navigateToRoomClean(code) {
            const clean = String(code || '').replace(/\D+/g, '').slice(0, 6);
            if (clean.length !== 6) return;
            const target = 'cast.php?room=' + encodeURIComponent(clean) + (isStandalone ? '&app=1' : '');
            window.location.replace(target);
        }
        const pairForm = document.getElementById('castPairForm');
        if (pairForm) {
            pairForm.addEventListener('submit', (e) => {
                e.preventDefault();
                const inp = pairForm.querySelector('input[name="room"]');
                const clean = inp ? inp.value.replace(/\D+/g, '').slice(0, 6) : '';
                if (inp) inp.value = clean;
                if (clean.length === 6) {
                    navigateToRoomClean(clean);
                }
            });
        }
        let deferredInstallPrompt = null;
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredInstallPrompt = e;
            if (installWrap) installWrap.style.display = 'block';
        });
        window.addEventListener('appinstalled', () => {
            deferredInstallPrompt = null;
            if (installWrap) installWrap.style.display = 'none';
        });
        window.triggerCastAppInstall = async function () {
            if (deferredInstallPrompt) {
                deferredInstallPrompt.prompt();
                try { await deferredInstallPrompt.userChoice; } catch (e) {}
                deferredInstallPrompt = null;
                return;
            }
            const hint = document.getElementById('castInstallHint');
            if (hint) {
                hint.style.display = 'block';
                hint.innerHTML = '<strong>วิธีติดตั้งเป็นแอปเดสก์ท็อป (Chrome / Edge):</strong><br>1. มองหาไอคอน <strong>ติดตั้งแอป (⊕ / รูปจอมีลูกศรลง)</strong> ที่มุมขวาของแถบที่อยู่เว็บด้านบน แล้วกด <strong>Install</strong><br>2. หรือกดเมนูจุด 3 จุด (⋮) → <strong>Cast, save, and share / Apps → Install DIGIT Cast</strong>';
            }
        };

        // Quick-resume last active room if still live on server
        try {
            const raw = localStorage.getItem('digit_cast_last_room');
            const parsed = raw ? JSON.parse(raw) : null;
            const code = parsed && /^\d{6}$/.test(String(parsed.code || '')) ? String(parsed.code) : '';
            if (code && (Date.now() - Number(parsed.ts || 0)) < 8 * 3600 * 1000) {
                fetch('api/cast_data.php?action=poll&room=' + encodeURIComponent(code) + '&state_only=1&mode=studio&_t=' + Date.now(), { cache: 'no-store' })
                    .then((r) => r.ok ? r.json() : null)
                    .then((json) => {
                        if (json && json.success && json.room_code === code) {
                            const box = document.getElementById('castResumeBox');
                            const link = document.getElementById('castResumeLink');
                            const lbl = document.getElementById('castResumeLabel');
                            if (link) {
                                link.href = 'cast.php?room=' + encodeURIComponent(code) + (isStandalone ? '&app=1' : '');
                                link.onclick = (ev) => { ev.preventDefault(); navigateToRoomClean(code); };
                            }
                            if (lbl) lbl.textContent = 'กลับเข้าห้องล่าสุดทันที (#' + code.slice(0, 3) + ' ' + code.slice(3, 6) + ')';
                            if (box) box.style.display = 'block';
                        }
                    }).catch(() => {});
            }
        } catch (e) {}
    })();
    </script>
    <?php else: ?>
    <!-- Main Executive Cast Stage -->
    <div class="cast-stage" id="castStage">
        <div class="autoplay-progress-wrap"><div class="autoplay-progress-bar" id="autoplayBar"></div></div>

        <header class="cast-header" id="castHeader">
            <div class="cast-header-brand">
                <button type="button" onclick="jumpToLocalSlide('cover')" title="กลับหน้าปกนำเสนอ" style="padding:2px 4px;border:none;background:transparent;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;cursor:pointer;">
                    <img id="castHeaderLogo" src="<?= htmlspecialchars(($initialState['theme'] ?? 'light') === 'dark' ? $logoLightUrl : $logoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="DIGIT.CRRU" class="cast-brand-logo cast-theme-logo" style="height:40px;" onerror="this.style.display='none'">
                </button>
                <div style="min-width:0;flex:1;">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span style="font-size:11px;font-weight:800;letter-spacing:0.12em;text-transform:uppercase;color:var(--accent-indigo);">DIGIT.CRRU EXECUTIVE CAST</span>
                        <span id="castSlideTag" style="font-size:11px;font-weight:700;padding:2px 10px;border-radius:999px;background:var(--pill-indigo-bg);color:var(--accent-indigo);border:1px solid var(--pill-indigo-border);">ภาพรวมคณะ</span>
                        <span id="castYearBadge" style="display:none;font-size:11px;font-weight:700;padding:2px 10px;border-radius:999px;background:var(--pill-amber-bg);color:var(--accent-amber);border:1px solid var(--pill-amber-border);"></span>
                        <span class="cast-desktop-hint" style="font-size:11px;font-weight:600;padding:2px 9px;border-radius:999px;background:var(--pill-blue-bg);color:var(--accent-blue);border:1px solid var(--pill-blue-border);display:inline-flex;align-items:center;gap:4px;"><i class="ph-bold ph-cursor-click"></i> คลิกดูรายละเอียดได้ทุกหัวข้อ</span>
                    </div>
                    <h1 id="castMainTitle" class="font-heading" style="margin:2px 0 0 0;font-size:clamp(1.02rem,1.45vw,1.42rem);font-weight:800;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:54vw;">
                        <?= htmlspecialchars($initialState['title'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>
                </div>
            </div>

            <div class="cast-header-meta">
                <div style="text-align:right;">
                    <div id="castClock" class="font-outfit" style="font-size:clamp(1.1rem,1.6vw,1.7rem);font-weight:800;line-height:1;letter-spacing:0.04em;color:var(--text-primary);">--:--:--</div>
                    <div id="castThaiDate" style="font-size:11.5px;color:var(--text-muted);margin-top:3px;">-</div>
                </div>
                <div id="castLivePill" style="display:flex;align-items:center;gap:7px;padding:6px 13px;border-radius:999px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);font-size:12px;font-weight:700;color:var(--accent-emerald);white-space:nowrap;">
                    <span id="castLiveDot" class="live-pulse"></span>
                    <span id="castLiveText">LIVE<?= $roomParam !== '' ? (' • #' . htmlspecialchars($roomParam, ENT_QUOTES, 'UTF-8')) : '' ?></span>
                </div>
            </div>
        </header>

        <div id="castBannerBar" class="cast-banner" style="display:none;">
            <i class="ph-fill ph-megaphone-simple" style="font-size:18px;flex-shrink:0;"></i>
            <span id="castBannerText"></span>
        </div>

        <main class="cast-body" id="castSlideRoot"></main>

        <footer class="cast-footer">
            <div class="cast-footer-nav">
                <div class="slide-dots" id="slideDots"></div>
                <span id="castSyncMeta" style="font-size:11px;color:var(--text-muted);white-space:nowrap;"></span>
            </div>
            <div class="cast-controls" style="opacity:0.92;">
                <button type="button" class="ctrl-btn" onclick="stepSlide(-1)" title="สไลด์ก่อนหน้า (←)"><i class="ph-bold ph-caret-left"></i></button>
                <button type="button" class="ctrl-btn" onclick="stepSlide(1)" title="สไลด์ถัดไป (→)"><i class="ph-bold ph-caret-right"></i></button>
                <button type="button" id="castInstallBtn" class="ctrl-btn" onclick="triggerCastAppInstall()" title="ติดตั้งเป็นแอปลงคอมเครื่องนี้" style="display:none;"><i class="ph-bold ph-download-simple"></i> <span>ติดตั้งแอป</span></button>
                <button type="button" id="castThemeBtn" class="ctrl-btn" onclick="toggleLocalTheme()" title="สลับโหมดขาว/มืด (T)"><i class="ph-bold ph-moon"></i> <span>โหมดมืด</span></button>
                <button type="button" id="castFullscreenBtn" class="ctrl-btn" onclick="toggleFullscreen()" title="เต็มจอไร้แถบ (F / F11 / ดับเบิลคลิก)"><i class="ph-bold ph-arrows-out"></i> <span>เต็มจอ</span></button>
                <button type="button" id="castFooterExitBtn" class="ctrl-btn" onclick="window.closeCastApp && window.closeCastApp()" title="ปิดโปรแกรม (คลิกขวา → ปิดโปรแกรม หรือ Alt+F4)" style="display:none;color:var(--accent-rose);border-color:var(--pill-rose-border);background:var(--pill-rose-bg);"><i class="ph-bold ph-power"></i> <span>ปิดโปรแกรม</span></button>
            </div>
        </footer>
    </div>

    <!-- Executive Interactive Drill-Down Modal (Zero-PII) -->
    <div id="castDetailModal" class="cast-modal-overlay" role="dialog" aria-modal="true" aria-labelledby="castModalTitle">
        <div class="cast-modal-dialog">
            <div class="cast-modal-head">
                <div style="min-width:0;flex:1;">
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;margin-bottom:4px;">
                        <button type="button" id="castModalBackBtn" onclick="stepModalBack()" class="ctrl-btn" style="display:none;height:26px;padding:0 10px;font-size:11.5px;">
                            <i class="ph-bold ph-arrow-left"></i> ย้อนกลับ
                        </button>
                        <span id="castModalBadge" style="font-size:11px;font-weight:700;padding:2px 10px;border-radius:999px;background:var(--pill-indigo-bg);color:var(--accent-indigo);border:1px solid var(--pill-indigo-border);">รายละเอียด</span>
                    </div>
                    <h2 id="castModalTitle" class="font-heading" style="margin:0;font-size:clamp(1.1rem,1.6vw,1.5rem);font-weight:800;line-height:1.25;">กำลังโหลด...</h2>
                    <p id="castModalSubtitle" style="margin:3px 0 0 0;font-size:12.5px;color:var(--text-muted);"></p>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex-shrink:0;">
                    <div id="castModalExtraActions" style="display:flex;align-items:center;gap:8px;"></div>
                    <button type="button" class="cast-modal-close" onclick="closeTopicDetail()" title="ปิดหน้าต่าง (ESC)">
                        <i class="ph-bold ph-x"></i>
                    </button>
                </div>
            </div>
            <div id="castModalBody" class="cast-modal-body"></div>
        </div>
    </div>

    <script>
    (function () {
        'use strict';

        const ROOM_CODE = <?= json_encode($roomParam, JSON_UNESCAPED_UNICODE) ?>;
        const URL_PARAMS = new URLSearchParams(window.location.search);
        const IS_PREVIEW = (URL_PARAMS.get('preview') === '1');
        const IS_OBS_MODE = (URL_PARAMS.get('obs') === '1') || (URL_PARAMS.get('ratio') === '16:9') || (typeof window.obsstudio !== 'undefined');

        const RES_OPTIONS = ['1280x720', '1920x1080', '2560x1440', '3840x2160'];
        function getEffectiveDisplayRes() {
            // Per-device override via ?res=1920x1080 takes priority over the room-wide setting from Cast Studio
            const qRes = URL_PARAMS.get('res') || '';
            if (RES_OPTIONS.includes(qRes)) return qRes;
            let sRes = 'auto';
            try { sRes = (currentState && currentState.display_res) ? String(currentState.display_res) : 'auto'; } catch (e) {}
            return RES_OPTIONS.includes(sRes) ? sRes : 'auto';
        }

        // Render the whole stage at a fixed virtual resolution (e.g. 1920x1080) and scale it to fit the real screen.
        function applyDisplayResolution() {
            const stage = document.getElementById('castStage');
            if (!stage) return;
            const res = getEffectiveDisplayRes();
            if (res === 'auto') {
                if (stage.classList.contains('cast-fixed-res')) {
                    stage.classList.remove('cast-fixed-res');
                    ['position', 'top', 'left', 'width', 'height', 'transform', 'transform-origin'].forEach((p) => stage.style.removeProperty(p));
                    if (IS_OBS_MODE) applyObs16x9Layout();
                }
                return;
            }
            const parts = res.split('x');
            const W = Number(parts[0]);
            const H = Number(parts[1]);
            const vw = window.innerWidth || document.documentElement.clientWidth || W;
            const vh = window.innerHeight || document.documentElement.clientHeight || H;
            const scale = Math.min(vw / W, vh / H);
            const offX = Math.max(0, (vw - W * scale) / 2);
            const offY = Math.max(0, (vh - H * scale) / 2);
            stage.classList.add('cast-fixed-res');
            stage.style.setProperty('position', 'fixed', 'important');
            stage.style.setProperty('top', '0', 'important');
            stage.style.setProperty('left', '0', 'important');
            stage.style.setProperty('width', W + 'px', 'important');
            stage.style.setProperty('height', H + 'px', 'important');
            stage.style.setProperty('transform-origin', 'top left', 'important');
            stage.style.setProperty('transform', `translate(${offX.toFixed(2)}px, ${offY.toFixed(2)}px) scale(${scale.toFixed(6)})`, 'important');
        }
        window.addEventListener('resize', applyDisplayResolution);

        function applyObs16x9Layout() {
            if (!IS_OBS_MODE) return;
            document.documentElement.classList.add('cast-obs-html');
            document.body.classList.add('cast-obs-mode');
            if (getEffectiveDisplayRes() !== 'auto') { applyDisplayResolution(); return; }
            const stage = document.getElementById('castStage');
            if (!stage) return;
            const vw = window.innerWidth || document.documentElement.clientWidth || 1920;
            const vh = window.innerHeight || document.documentElement.clientHeight || 1080;
            if (vw > 0 && vw < 1050) {
                // OBS Browser Source narrower than desktop (e.g., default 800x600):
                // render full 1280px wide desktop layout scaled edge-to-edge with ZERO black margins!
                const scale = vw / 1280;
                const virtualH = Math.ceil(vh / scale);
                stage.style.setProperty('width', '1280px', 'important');
                stage.style.setProperty('height', virtualH + 'px', 'important');
                stage.style.transform = `scale(${scale.toFixed(6)})`;
            } else {
                // Full HD / HD / 4K OBS Browser Source (e.g., 1920x1080, 1280x720, 1600x900):
                // 100% native edge-to-edge full-screen fill with ZERO black borders!
                stage.style.setProperty('width', '100vw', 'important');
                stage.style.setProperty('height', '100vh', 'important');
                stage.style.transform = 'none';
            }
        }
        if (IS_OBS_MODE) {
            applyObs16x9Layout();
            window.addEventListener('resize', applyObs16x9Layout);
            window.addEventListener('load', applyObs16x9Layout);
            setTimeout(applyObs16x9Layout, 150);
        }
        const CLIENT_ID = (() => {
            try {
                let cid = sessionStorage.getItem('digit_cast_cid');
                if (!cid) {
                    cid = 'd_' + Math.random().toString(36).slice(2, 10) + Date.now().toString(36).slice(-4);
                    sessionStorage.setItem('digit_cast_cid', cid);
                }
                return cid;
            } catch (e) {
                return 'd_' + Math.random().toString(36).slice(2, 10);
            }
        })();
        const CHECKIN_BASE_URL = <?= json_encode($checkinBaseUrl, JSON_UNESCAPED_UNICODE) ?>;
        const HOME_PUBLIC_URL = <?= json_encode($homePublicUrl, JSON_UNESCAPED_UNICODE) ?> || (window.location.origin + '/');
        const LOGO_URL = <?= json_encode($logoUrl, JSON_UNESCAPED_UNICODE) ?>;
        const LOGO_LIGHT_URL = <?= json_encode($logoLightUrl, JSON_UNESCAPED_UNICODE) ?>;
        const APP_ROOT_URL = <?= json_encode(rtrim(app_url(''), '/'), JSON_UNESCAPED_UNICODE) ?>;

        const SLIDE_ORDER = ['cover', 'overview', 'activities', 'eligibility', 'alumni', 'services', 'live_board', 'event_signage'];
        const SLIDE_LABELS = {
            cover: 'หน้าปกนำเสนอ',
            overview: 'ภาพรวมยุทธศาสตร์คณะ',
            activities: 'กิจกรรม & ผลประเมิน',
            eligibility: 'สรุปสิทธิฝึกประสบการณ์วิชาชีพ',
            alumni: 'ศิษย์เก่า & ตลาดแรงงาน',
            services: 'บริการดิจิทัล & เสียงนักศึกษา',
            live_board: 'จอ QR เช็กชื่อสด & ข่าวสาร',
            event_signage: 'ป้ายงาน & แบ็คดรอปดิจิทัล'
        };
        const SLIDE_SHORT_LABELS = {
            cover: '1. หน้าปก',
            overview: '2. ภาพรวม',
            activities: '3. กิจกรรม',
            eligibility: '4. สิทธิฝึกงาน',
            alumni: '5. ศิษย์เก่า',
            services: '6. บริการ',
            live_board: '7. QR สด',
            event_signage: '8. ป้ายงาน'
        };

        let currentState = <?= json_encode($initialState, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        let currentData = <?= json_encode($initialData, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        let serverClockOffsetMs = (<?= time() ?> * 1000) - Date.now();
        let lastRenderedSlideKey = '';
        let lastDataFetchTs = Date.now();
        let autoplayStartedAt = Date.now();
        let localSlideOverride = null;
        let localFocusActivity = null;
        let modalOpen = false;
        let modalHistory = [];
        let activeDetailState = null;

        function esc(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function fmtNum(v) {
            const n = Number(v || 0);
            return Number.isFinite(n) ? n.toLocaleString('th-TH') : '0';
        }

        function fmtThaiDateShort(iso) {
            if (!iso || iso === '0000-00-00') return '-';
            const p = String(iso).slice(0, 10).split('-');
            if (p.length !== 3) return iso;
            const mNames = ['', 'ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.', 'ก.ค.', 'ส.ค.', 'ก.ย.', 'ต.ค.', 'พ.ย.', 'ธ.ค.'];
            return `${parseInt(p[2], 10)} ${mNames[parseInt(p[1], 10)] || p[1]} ${parseInt(p[0], 10) + 543}`;
        }

        function updateClock() {
            const now = new Date();
            const clockEl = document.getElementById('castClock');
            const dateEl = document.getElementById('castThaiDate');
            if (clockEl) {
                clockEl.textContent = now.toLocaleTimeString('th-TH', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: false });
            }
            if (dateEl) {
                dateEl.textContent = now.toLocaleDateString('th-TH', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' });
            }
        }
        setInterval(updateClock, 1000);
        updateClock();

        function applyThemeAndChrome() {
            applyDisplayResolution();
            const isLight = (currentState.theme !== 'dark');
            document.body.classList.toggle('theme-light', isLight);
            document.body.classList.toggle('theme-dark', !isLight);

            const targetThemeLogo = isLight ? LOGO_URL : LOGO_LIGHT_URL;
            document.querySelectorAll('.cast-theme-logo').forEach((img) => {
                if (img.getAttribute('src') !== targetThemeLogo) {
                    img.setAttribute('src', targetThemeLogo);
                }
            });

            const themeBtn = document.getElementById('castThemeBtn');
            if (themeBtn) {
                themeBtn.innerHTML = isLight
                    ? '<i class="ph-bold ph-moon"></i> <span>โหมดมืด</span>'
                    : '<i class="ph-bold ph-sun"></i> <span>โหมดขาว</span>';
            }

            const activeSlide = currentState.blackout ? 'cover' : (localSlideOverride || currentState.slide || 'overview');
            const signageObj = (currentState && currentState.signage && typeof currentState.signage === 'object') ? currentState.signage : {};
            const isCleanBackdrop = (activeSlide === 'event_signage' && Boolean(signageObj.hide_chrome));
            const stageEl = document.getElementById('castStage');
            if (stageEl) {
                stageEl.classList.toggle('cast-backdrop-clean', isCleanBackdrop);
            }

            const titleEl = document.getElementById('castMainTitle');
            if (titleEl) titleEl.textContent = currentState.title || 'รายงานผลการดำเนินงาน คณะเทคโนโลยีดิจิทัล';

            const tagEl = document.getElementById('castSlideTag');
            if (tagEl) tagEl.textContent = currentState.blackout ? 'พักหน้าจอ (Standby)' : (SLIDE_LABELS[activeSlide] || activeSlide);

            const yearEl = document.getElementById('castYearBadge');
            if (yearEl) {
                if (currentState.year_filter) {
                    yearEl.style.display = 'inline-flex';
                    yearEl.textContent = 'ปี พ.ศ. ' + currentState.year_filter;
                } else {
                    yearEl.style.display = 'none';
                }
            }

            const bannerBar = document.getElementById('castBannerBar');
            const bannerText = document.getElementById('castBannerText');
            if (bannerBar && bannerText) {
                const txt = String(currentState.banner_text || '').trim();
                if (txt !== '') {
                    bannerBar.style.display = 'flex';
                    bannerText.textContent = txt;
                } else {
                    bannerBar.style.display = 'none';
                }
            }

            const dotsEl = document.getElementById('slideDots');
            if (dotsEl) {
                dotsEl.innerHTML = SLIDE_ORDER.map((key) => {
                    const isAct = key === activeSlide ? 'active' : '';
                    return `<button type="button" class="slide-pill ${isAct}" title="${esc(SLIDE_LABELS[key])}" onclick="jumpToLocalSlide('${key}')">${esc(SLIDE_SHORT_LABELS[key])}</button>`;
                }).join('');
            }
        }

        function buildRingSvg(percent, centerTop, centerSub, strokeColor, sizePx = 124) {
            const clamped = Math.max(0, Math.min(100, Number(percent || 0)));
            const r = 56;
            const c = 2 * Math.PI * r;
            const offset = c * (1 - clamped / 100);
            const topFont = sizePx <= 125 ? '27px' : '32px';
            return `
                <div style="position:relative;width:${sizePx}px;height:${sizePx}px;flex-shrink:0;">
                    <svg viewBox="0 0 140 140" style="width:100%;height:100%;transform:rotate(-90deg);">
                        <circle cx="70" cy="70" r="${r}" fill="none" stroke="var(--bar-track)" stroke-width="13" />
                        <circle cx="70" cy="70" r="${r}" fill="none" stroke="${strokeColor}" stroke-width="13" stroke-linecap="round"
                                stroke-dasharray="${c.toFixed(1)}" stroke-dashoffset="${offset.toFixed(1)}"
                                style="transition:stroke-dashoffset 0.8s ease;" />
                    </svg>
                    <div style="position:absolute;inset:0;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;">
                        <div class="font-outfit" style="font-size:${topFont};font-weight:900;line-height:1;color:var(--text-primary);">${esc(centerTop)}</div>
                        <div style="font-size:11.5px;font-weight:600;color:var(--text-muted);margin-top:3px;">${esc(centerSub)}</div>
                    </div>
                </div>
            `;
        }

        function buildTrendSvg(points) {
            if (!Array.isArray(points) || points.length === 0) {
                return `<div style="height:175px;display:flex;align-items:center;justify-content:center;color:var(--text-muted);font-size:14px;">ยังไม่มีข้อมูลแนวโน้มกิจกรรม</div>`;
            }
            const W = 620, H = 195, padL = 38, padR = 20, padT = 24, padB = 30;
            const maxVal = Math.max(10, ...points.map(p => Number(p.checkins || 0)));
            const innerW = W - padL - padR;
            const innerH = H - padT - padB;
            const stepX = points.length > 1 ? innerW / (points.length - 1) : 0;

            const coords = points.map((p, i) => {
                const x = points.length > 1 ? padL + i * stepX : padL + innerW / 2;
                const y = padT + innerH - (Number(p.checkins || 0) / maxVal) * innerH;
                return { id: Number(p.id || 0), x, y, val: Number(p.checkins || 0), label: p.label || '-', fullTitle: p.full_title || p.title || '' };
            });

            const linePath = coords.map((pt, i) => `${i === 0 ? 'M' : 'L'} ${pt.x.toFixed(1)} ${pt.y.toFixed(1)}`).join(' ');
            const areaPath = coords.length > 1
                ? `${linePath} L ${coords[coords.length - 1].x.toFixed(1)} ${(padT + innerH).toFixed(1)} L ${coords[0].x.toFixed(1)} ${(padT + innerH).toFixed(1)} Z`
                : '';

            const gridLines = [0, 0.5, 1].map(ratio => {
                const gy = padT + innerH * (1 - ratio);
                const gv = Math.round(maxVal * ratio);
                return `<line x1="${padL}" y1="${gy.toFixed(1)}" x2="${W - padR}" y2="${gy.toFixed(1)}" stroke="var(--surface-border)" stroke-dasharray="4 4" />
                        <text x="${padL - 8}" y="${(gy + 4).toFixed(1)}" text-anchor="end" fill="var(--text-muted)" font-size="11" font-family="Outfit,sans-serif">${gv}</text>`;
            }).join('');

            const dots = coords.map(pt => `
                <g ${pt.id > 0 ? `data-cast-topic="activity" data-cast-key="${pt.id}" style="cursor:pointer;"` : ''}>
                    <title>${esc(pt.fullTitle)} (${pt.val} คน — คลิกดูรายละเอียด)</title>
                    <circle cx="${pt.x.toFixed(1)}" cy="${pt.y.toFixed(1)}" r="12" fill="transparent" />
                    <circle class="cast-svg-dot" cx="${pt.x.toFixed(1)}" cy="${pt.y.toFixed(1)}" r="5.2" fill="#2563eb" stroke="var(--svg-dot-stroke)" stroke-width="2.4" />
                    <text x="${pt.x.toFixed(1)}" y="${(pt.y - 10).toFixed(1)}" text-anchor="middle" fill="var(--text-primary)" font-size="11.5" font-weight="700" font-family="Outfit,sans-serif">${pt.val}</text>
                    <text x="${pt.x.toFixed(1)}" y="${H - 8}" text-anchor="middle" fill="var(--text-muted)" font-size="11" font-family="Prompt,sans-serif">${esc(pt.label)}</text>
                </g>
            `).join('');

            return `
                <svg viewBox="0 0 ${W} ${H}" style="width:100%;height:clamp(165px,24vh,215px);display:block;">
                    <defs>
                        <linearGradient id="castAreaGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#3b82f6" stop-opacity="0.26" />
                            <stop offset="100%" stop-color="#6366f1" stop-opacity="0.01" />
                        </linearGradient>
                    </defs>
                    ${gridLines}
                    ${areaPath ? `<path d="${areaPath}" fill="url(#castAreaGrad)" />` : ''}
                    ${coords.length > 1 ? `<path d="${linePath}" fill="none" stroke="#2563eb" stroke-width="3.2" stroke-linecap="round" stroke-linejoin="round" />` : ''}
                    ${dots}
                </svg>
            `;
        }

        function formatCoverTitleHtml(rawTitle) {
            const safe = esc(rawTitle || 'รายงานผลการดำเนินงาน คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย');
            return safe
                .replace(/\r?\n/g, '<br>')
                .replace(/[ \t]+(มหาวิทยาลัยราชภัฏเชียงราย)/g, '<span style="display:block;margin-top:4px;">$1</span>');
        }

        function renderSlideCover(d) {
            const ov = d.overview || {};
            const ev = d.evaluations || {};
            return `
                <div class="cast-fade" style="flex:1;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:18px;padding:4px 0;min-height:0;">
                    <div style="display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <img src="${esc(currentState.theme === 'dark' ? LOGO_LIGHT_URL : LOGO_URL)}" alt="DIGIT.CRRU" class="cast-brand-logo cast-theme-logo" style="height:clamp(92px,13vh,128px);max-width:min(360px,78vw);" onerror="this.style.display='none'">
                    </div>
                    <div>
                        <div style="display:inline-flex;align-items:center;gap:8px;padding:5px 15px;border-radius:999px;background:var(--pill-indigo-bg);border:1px solid var(--pill-indigo-border);color:var(--accent-indigo);font-size:12px;font-weight:800;letter-spacing:0.14em;text-transform:uppercase;margin-bottom:10px;">
                            <i class="ph-fill ph-sparkle"></i>
                            <span>FACULTY OF DIGITAL TECHNOLOGY • CRRU</span>
                        </div>
                        <h2 class="font-heading" style="font-size:clamp(1.7rem,2.9vw,3rem);font-weight:800;margin:0 auto;line-height:1.24;max-width:1080px;text-wrap:balance;color:var(--text-primary);">
                            ${formatCoverTitleHtml(currentState.title)}
                        </h2>
                        <p style="font-size:clamp(0.95rem,1.25vw,1.25rem);color:var(--text-muted);margin:8px auto 0;max-width:760px;font-weight:400;">
                            ${esc(currentState.subtitle || 'ระบบบริหารจัดการกิจกรรมนักศึกษา ศิษย์เก่า และสารสนเทศผู้บริหาร')}
                        </p>
                    </div>
                    <div class="cast-grid-4" style="width:100%;max-width:920px;margin-top:4px;">
                        <div class="cast-kpi cast-clickable" data-cast-topic="students" style="--kpi-accent:linear-gradient(90deg,#4f46e5,#818cf8);text-align:center;" title="คลิกดูโครงสร้างนักศึกษาแยกสาขาและรุ่น">
                            <div style="font-size:12.5px;color:var(--text-muted);font-weight:600;">นักศึกษาในระบบ</div>
                            <div class="font-outfit" style="font-size:clamp(1.75rem,2.4vw,2.35rem);font-weight:900;margin-top:4px;line-height:1.1;color:var(--text-primary);">${fmtNum(ov.total_students)}</div>
                            <div style="font-size:11.5px;color:var(--accent-indigo);font-weight:600;margin-top:3px;">คน <span class="cast-click-chip">↗</span></div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="activities" style="--kpi-accent:linear-gradient(90deg,#0284c7,#38bdf8);text-align:center;" title="คลิกดูรายการโครงการและกิจกรรมทั้งหมด">
                            <div style="font-size:12.5px;color:var(--text-muted);font-weight:600;">โครงการ/กิจกรรม</div>
                            <div class="font-outfit" style="font-size:clamp(1.75rem,2.4vw,2.35rem);font-weight:900;margin-top:4px;line-height:1.1;color:var(--text-primary);">${fmtNum(ov.total_activities)}</div>
                            <div style="font-size:11.5px;color:var(--accent-blue);font-weight:600;margin-top:3px;">โครงการ <span class="cast-click-chip">↗</span></div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="activities" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);text-align:center;" title="คลิกดูสถิติผู้เข้าร่วมรายกิจกรรม">
                            <div style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ยอดเข้าร่วมสะสม</div>
                            <div class="font-outfit" style="font-size:clamp(1.75rem,2.4vw,2.35rem);font-weight:900;margin-top:4px;line-height:1.1;color:var(--text-primary);">${fmtNum(ov.total_checkins)}</div>
                            <div style="font-size:11.5px;color:var(--accent-emerald);font-weight:600;margin-top:3px;">ครั้ง <span class="cast-click-chip">↗</span></div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="evaluations" style="--kpi-accent:linear-gradient(90deg,#d97706,#fbbf24);text-align:center;" title="คลิกดูผลวิเคราะห์ความพึงพอใจ">
                            <div style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ความพึงพอใจเฉลี่ย</div>
                            <div class="font-outfit" style="font-size:clamp(1.75rem,2.4vw,2.35rem);font-weight:900;margin-top:4px;line-height:1.1;color:var(--text-primary);">${Number(ev.overall_mean || 0).toFixed(2)}</div>
                            <div style="font-size:11.5px;color:var(--accent-amber);font-weight:600;margin-top:3px;">เต็ม 5.00 (${esc(ev.overall_level || '-')}) <span class="cast-click-chip">↗</span></div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderSlideOverview(d) {
            const ov = d.overview || {};
            const ev = d.evaluations || {};
            const majors = Array.isArray(ov.major_breakdown) ? ov.major_breakdown.slice(0, 7) : [];
            const maxMaj = Math.max(1, ...majors.map(m => Number(m.count || 0)));
            const colors = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#e11d48', '#7c3aed', '#2563eb', '#0d9488'];

            const majorBarsHtml = majors.length > 0 ? majors.map((m, i) => {
                const pct = Math.max(5, Math.round((Number(m.count || 0) / maxMaj) * 100));
                const col = colors[i % colors.length];
                return `
                    <div class="cast-row-click" data-cast-topic="major" data-cast-key="${esc(m.major)}" title="คลิกดูเจาะลึกสาขา ${esc(m.major)}" style="min-width:0;padding:4px 8px;margin:-4px -8px;">
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;gap:10px;">
                            <span style="font-size:13px;font-weight:600;color:var(--text-secondary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;">${esc(m.major)}</span>
                            <span class="font-outfit" style="font-size:14px;font-weight:800;color:var(--text-primary);flex-shrink:0;">${fmtNum(m.count)} <span style="font-size:11px;font-weight:500;color:var(--text-muted);">คน</span></span>
                        </div>
                        <div class="bar-track"><div class="bar-fill" style="width:${pct}%;background:${col};"></div></div>
                    </div>
                `;
            }).join('') : '<div style="color:var(--text-muted);font-size:14px;">ยังไม่มีข้อมูลสาขาวิชา</div>';

            return `
                <div class="cast-fade" style="flex:1;display:flex;flex-direction:column;gap:14px;min-height:0;">
                    <div class="cast-grid-4" style="flex-shrink:0;">
                        <div class="cast-kpi cast-clickable" data-cast-topic="students" title="คลิกดูโครงสร้างนักศึกษาแยกสาขาและรุ่น" style="--kpi-accent:linear-gradient(90deg,#4f46e5,#818cf8);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">นักศึกษา DIGIT ทั้งหมด</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-indigo-bg);color:var(--accent-indigo);"><i class="ph-bold ph-users-three"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--text-primary);">${fmtNum(ov.total_students)}</div>
                            <div style="font-size:11.5px;color:var(--accent-emerald);font-weight:600;display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>ยืนยัน PDPA แล้ว ${fmtNum(ov.pdpa_accepted)} คน (${ov.pdpa_rate || 0}%)</span>
                                <span class="cast-click-chip">ดูเพิ่ม ↗</span>
                            </div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="activities" title="คลิกดูรายการโครงการและกิจกรรมทั้งหมด" style="--kpi-accent:linear-gradient(90deg,#0284c7,#38bdf8);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">โครงการ / กิจกรรมทั้งหมด</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-blue-bg);color:var(--accent-blue);"><i class="ph-bold ph-calendar-star"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--text-primary);">${fmtNum(ov.total_activities)}</div>
                            <div style="font-size:11.5px;color:var(--accent-blue);font-weight:600;display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>กำลังเปิดดำเนินการ ${fmtNum(ov.open_activities_count)} กิจกรรม</span>
                                <span class="cast-click-chip">ดูเพิ่ม ↗</span>
                            </div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="activities" data-cast-key="external" title="คลิกดูกิจกรรมและการเข้าร่วมรวม/คนนอก" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">ยอดการเข้าร่วมกิจกรรมสะสม</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-emerald-bg);color:var(--accent-emerald);"><i class="ph-bold ph-check-circle"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--text-primary);">${fmtNum(ov.total_checkins)}</div>
                            <div style="font-size:11.5px;color:var(--text-muted);font-weight:500;display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>เฉลี่ย ${ov.avg_checkins_per_activity || 0} คน/งาน • คนนอก ${fmtNum(ov.external_checkins)}</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="evaluations" title="คลิกดูผลวิเคราะห์ความพึงพอใจทุกกิจกรรม" style="--kpi-accent:linear-gradient(90deg,#d97706,#fbbf24);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">ความพึงพอใจเฉลี่ยรวม</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-amber-bg);color:var(--accent-amber);"><i class="ph-fill ph-star"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--text-primary);">${Number(ev.overall_mean || 0).toFixed(2)} <span style="font-size:14px;color:var(--text-muted);font-weight:600;">/ 5.00</span></div>
                            <div style="font-size:11.5px;color:var(--accent-amber);font-weight:600;display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>ระดับ "${esc(ev.overall_level || '-')}" (SD ${Number(ev.overall_sd || 0).toFixed(2)})</span>
                                <span class="cast-click-chip">ดูเพิ่ม ↗</span>
                            </div>
                        </div>
                    </div>

                    <div class="cast-grid-2-bal" style="flex:1;min-height:0;">
                        <div class="cast-card" style="padding:16px 20px;display:flex;flex-direction:column;justify-content:space-between;">
                            <div class="cast-title-link" data-cast-topic="students" title="คลิกดูโครงสร้างนักศึกษาทุกสาขา" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                                <h3 class="font-heading" style="margin:0;font-size:17.5px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                    <i class="ph-bold ph-graduation-cap" style="color:var(--accent-indigo);"></i>
                                    <span>จำนวนนักศึกษาแยกตามสาขาวิชา</span>
                                </h3>
                                <span style="font-size:11.5px;color:var(--accent-indigo);font-weight:600;flex-shrink:0;">คลิกดูรายสาขา ↗</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:9px;flex:1;justify-content:center;">
                                ${majorBarsHtml}
                            </div>
                        </div>
                        <div class="cast-card" style="padding:16px 20px;display:flex;flex-direction:column;justify-content:space-between;">
                            <div class="cast-title-link" data-cast-topic="activities" title="คลิกดูรายการกิจกรรมทั้งหมด" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                                <h3 class="font-heading" style="margin:0;font-size:17.5px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                    <i class="ph-bold ph-chart-line-up" style="color:var(--accent-blue);"></i>
                                    <span>แนวโน้มผู้เข้าร่วมกิจกรรมล่าสุด</span>
                                </h3>
                                <span style="font-size:11.5px;color:var(--accent-blue);font-weight:600;flex-shrink:0;">คลิกที่จุดกราฟ ↗</span>
                            </div>
                            <div style="flex:1;display:flex;align-items:center;">
                                ${buildTrendSvg(ov.trend_activities || [])}
                            </div>
                            <div style="display:flex;justify-content:space-between;padding-top:8px;border-top:1px solid var(--surface-border);font-size:12px;color:var(--text-muted);">
                                <span class="cast-title-link" data-cast-topic="activities" title="คลิกดูรายการลงทะเบียนทั้งหมด">ลงทะเบียนล่วงหน้าสะสม: <strong style="color:var(--text-primary);">${fmtNum(ov.total_registrations)}</strong> รายการ ↗</span>
                                <span class="cast-title-link" data-cast-topic="activities" data-cast-key="reports" title="คลิกดูโครงการที่มีรายงานผล">รายงานผลโครงการ: <strong style="color:var(--text-primary);">${fmtNum(ev.project_reports_count)}</strong> ฉบับ ↗</span>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderSlideActivities(d) {
            const ev = d.evaluations || {};
            const topActs = Array.isArray(ev.top_activities) ? ev.top_activities.slice(0, 5) : [];
            const topRated = Array.isArray(ev.top_rated_activities) ? ev.top_rated_activities.slice(0, 4) : [];
            const maxTop = Math.max(1, ...topActs.map(a => Number(a.checkins || 0)));
            const meanPct = Math.min(100, (Number(ev.overall_mean || 0) / 5) * 100);

            const topHtml = topActs.length > 0 ? topActs.map((a, i) => {
                const pct = Math.max(8, Math.round((Number(a.checkins || 0) / maxTop) * 100));
                return `
                    <div class="cast-row-click" data-cast-topic="activity" data-cast-key="${a.id}" title="คลิกดูรายละเอียดกิจกรรม ${esc(a.title)}" style="padding:10px 13px;border-radius:13px;background:var(--item-bg);border:1px solid var(--item-border);min-width:0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:6px;min-width:0;">
                            <div style="display:flex;align-items:center;gap:9px;min-width:0;flex:1;">
                                <span class="font-outfit" style="width:25px;height:25px;border-radius:8px;background:linear-gradient(135deg,#4f46e5,#0284c7);color:#fff;font-size:12.5px;font-weight:800;display:inline-flex;align-items:center;justify-content:center;flex-shrink:0;">${i + 1}</span>
                                <span style="font-size:13.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;">${esc(a.title)}</span>
                            </div>
                            <span class="font-outfit" style="font-size:16.5px;font-weight:900;color:var(--accent-blue);flex-shrink:0;">${fmtNum(a.checkins)} <span style="font-size:11px;font-weight:500;color:var(--text-muted);">คน ↗</span></span>
                        </div>
                        <div class="bar-track" style="height:7px;"><div class="bar-fill" style="width:${pct}%;background:linear-gradient(90deg,#4f46e5,#0ea5e9);"></div></div>
                    </div>
                `;
            }).join('') : '<div style="color:var(--text-muted);">ยังไม่มีข้อมูลกิจกรรม</div>';

            const ratedHtml = topRated.length > 0 ? topRated.map((r) => `
                <div class="cast-row-click" data-cast-topic="activity" data-cast-key="${r.id}" title="คลิกดูผลประเมินรายข้อของกิจกรรม ${esc(r.title)}" style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:9px 13px;border-radius:13px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);min-width:0;">
                    <div style="min-width:0;flex:1;">
                        <div style="font-size:13.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(r.title)}</div>
                        <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">ผู้ประเมิน ${fmtNum(r.respondents)} คน • ระดับ ${esc(r.level)}</div>
                    </div>
                    <div class="font-outfit" style="font-size:19px;font-weight:900;color:var(--accent-emerald);flex-shrink:0;">${Number(r.mean || 0).toFixed(2)}</div>
                </div>
            `).join('') : '<div style="color:var(--text-muted);font-size:14px;">ยังไม่มีข้อมูลคะแนนประเมินเพียงพอ</div>';

            return `
                <div class="cast-fade cast-grid-2-wide" style="flex:1;min-height:0;">
                    <div class="cast-card" style="padding:18px 20px;display:flex;flex-direction:column;min-height:0;">
                        <div class="cast-title-link" data-cast-topic="activities" title="คลิกดูโครงการและกิจกรรมทั้งหมด" style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:12px;flex-shrink:0;">
                            <h3 class="font-heading" style="margin:0;font-size:18.5px;font-weight:800;display:flex;align-items:center;gap:9px;min-width:0;color:var(--text-primary);">
                                <i class="ph-fill ph-trophy" style="color:var(--accent-amber);flex-shrink:0;"></i>
                                <span style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">5 อันดับกิจกรรมที่มีผู้เข้าร่วมสูงสุด</span>
                            </h3>
                            <span style="font-size:11.5px;color:var(--accent-indigo);font-weight:600;flex-shrink:0;">ดูทั้งหมด ↗</span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:9px;flex:1;justify-content:center;min-height:0;">
                            ${topHtml}
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:14px;min-width:0;min-height:0;">
                        <div class="cast-card cast-clickable cast-ring-card" data-cast-topic="evaluations" title="คลิกดูผลวิเคราะห์ความพึงพอใจแบบละเอียด" style="padding:14px 18px;flex-shrink:0;">
                            ${buildRingSvg(meanPct, Number(ev.overall_mean || 0).toFixed(2), 'เต็ม 5.00', '#059669', 114)}
                            <div style="min-width:0;flex:1;">
                                <div style="display:flex;justify-content:space-between;align-items:center;">
                                    <span style="font-size:11px;font-weight:800;color:var(--accent-emerald);text-transform:uppercase;letter-spacing:0.1em;">OVERALL SATISFACTION</span>
                                    <span class="cast-click-chip">วิเคราะห์ผล ↗</span>
                                </div>
                                <h3 class="font-heading" style="margin:3px 0 6px;font-size:19px;font-weight:800;color:var(--text-primary);">ระดับความพึงพอใจ: ${esc(ev.overall_level || '-')}</h3>
                                <div style="display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8px;font-size:12px;">
                                    <div style="padding:7px 10px;border-radius:11px;background:var(--item-bg);border:1px solid var(--item-border);">
                                        <div style="font-size:10.5px;color:var(--text-muted);">แบบประเมินทั้งหมด</div>
                                        <div class="font-outfit" style="font-size:16px;font-weight:800;color:var(--text-primary);">${fmtNum(ev.total_evaluations)} ชุด</div>
                                    </div>
                                    <div style="padding:7px 10px;border-radius:11px;background:var(--item-bg);border:1px solid var(--item-border);">
                                        <div style="font-size:10.5px;color:var(--text-muted);">ส่วนเบี่ยงเบน (SD)</div>
                                        <div class="font-outfit" style="font-size:16px;font-weight:800;color:var(--text-primary);">${Number(ev.overall_sd || 0).toFixed(2)}</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cast-card" style="padding:14px 18px;flex:1;display:flex;flex-direction:column;min-height:0;">
                            <div class="cast-title-link" data-cast-topic="evaluations" title="คลิกดูอันดับคะแนนประเมินทุกกิจกรรม" style="display:flex;align-items:center;justify-content:space-between;margin:0 0 10px;flex-shrink:0;">
                                <h3 class="font-heading" style="margin:0;font-size:17px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                    <i class="ph-fill ph-star" style="color:var(--accent-amber);"></i>
                                    <span>กิจกรรมที่ได้คะแนนประเมินสูงสุด</span>
                                </h3>
                                <span style="font-size:11.5px;color:var(--accent-emerald);font-weight:600;">อันดับทั้งหมด ↗</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:8px;flex:1;justify-content:center;min-height:0;">
                                ${ratedHtml}
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderSlideEligibility(d) {
            const el = d.eligibility || {};
            const majors = Array.isArray(el.by_major) ? el.by_major.slice(0, 6) : [];
            const years = Array.isArray(el.by_year) ? el.by_year : [];
            const reqs = Array.isArray(el.requirements) ? el.requirements : [];
            const activeCount = (Array.isArray(el.readiness_buckets) ? el.readiness_buckets : [])
                .filter(b => b.key === 'near_pass' || b.key === 'in_progress')
                .reduce((acc, b) => acc + Number(b.count || 0), 0);
            const activeRate = Number(el.total || 0) > 0 ? ((activeCount / Number(el.total)) * 100).toFixed(1) : '0.0';
            const barColors = ['#4f46e5', '#0284c7', '#059669', '#d97706', '#e11d48', '#7c3aed'];

            const majorRowsHtml = majors.length > 0 ? majors.map((m, i) => {
                const col = barColors[i % barColors.length];
                const barPct = m.pass_rate > 0 ? m.pass_rate : m.avg_progress;
                const activeMaj = Number(m.near_pass || 0) + Number(m.in_progress || 0);
                return `
                    <div class="cast-row-click" data-cast-topic="eligibility" data-cast-key="major:${esc(m.major)}" title="คลิกเจาะลึกสิทธิฝึกประสบการณ์ สาขา${esc(m.major)}" style="min-width:0;padding:5px 8px;margin:-3px -8px;">
                        <div style="display:flex;justify-content:space-between;align-items:baseline;margin-bottom:4px;gap:8px;">
                            <span style="font-size:13px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;min-width:0;">${esc(m.major)}</span>
                            <span class="font-outfit" style="font-size:12.5px;font-weight:800;flex-shrink:0;color:var(--text-primary);">
                                <span style="color:var(--accent-emerald);">ผ่าน ${fmtNum(m.passed)}</span>
                                <span style="color:var(--text-muted);font-weight:500;"> / ${fmtNum(m.total)} • สะสม ${fmtNum(activeMaj)} (${Number(m.avg_progress || 0).toFixed(1)}%) ↗</span>
                            </span>
                        </div>
                        <div class="bar-track"><div class="bar-fill" style="width:${Math.min(100, Math.max(barPct > 0 ? 4 : 0, barPct))}%;background:${col};"></div></div>
                    </div>
                `;
            }).join('') : '<div style="color:var(--text-muted);font-size:13px;">ยังไม่มีข้อมูลสาขาวิชา</div>';

            const yearRowsHtml = years.length > 0 ? years.map((y) => {
                const activeY = Number(y.near_pass || 0) + Number(y.in_progress || 0);
                const pct = y.pass_rate > 0 ? y.pass_rate : y.avg_progress;
                return `
                    <div class="cast-row-click" data-cast-topic="eligibility" data-cast-key="year:${esc(y.year)}" title="คลิกดูแยกสาขาของ${esc(y.year)}" style="padding:5px 8px;border-radius:10px;background:var(--item-bg);border:1px solid var(--item-border);min-width:0;">
                        <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;margin-bottom:4px;">
                            <span style="font-size:12.5px;font-weight:700;color:var(--text-primary);">${esc(y.year)} <span style="font-weight:500;color:var(--text-muted);">(${fmtNum(y.total)} คน)</span></span>
                            <span class="font-outfit" style="font-size:12px;font-weight:800;white-space:nowrap;">
                                <span style="color:var(--accent-emerald);">ผ่าน ${fmtNum(y.passed)}</span>
                                <span style="color:var(--accent-blue);margin-left:6px;">สะสม ${fmtNum(activeY)} (${Number(y.avg_progress || 0).toFixed(1)}%) ↗</span>
                            </span>
                        </div>
                        <div class="bar-track" style="height:6px;"><div class="bar-fill" style="width:${Math.min(100, Math.max(pct > 0 ? 4 : 0, pct))}%;background:linear-gradient(90deg,#0284c7,#059669);"></div></div>
                    </div>
                `;
            }).join('') : '<div style="color:var(--text-muted);font-size:13px;">ยังไม่มีข้อมูลชั้นปี</div>';

            const reqChipsHtml = reqs.map(r => `
                <div style="padding:6px 9px;border-radius:10px;background:var(--item-bg);border:1px solid var(--item-border);text-align:center;">
                    <div style="font-size:11px;font-weight:700;color:var(--text-primary);">${esc(r.label)}</div>
                    <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">บังคับ <strong style="color:var(--accent-indigo);">${r.mandatory}</strong> • เลือก <strong style="color:var(--accent-blue);">${r.elective}</strong></div>
                </div>
            `).join('');

            return `
                <div class="cast-fade" style="flex:1;display:flex;flex-direction:column;gap:14px;min-height:0;">
                    <div class="cast-grid-4" style="flex-shrink:0;">
                        <div class="cast-kpi cast-clickable" data-cast-topic="eligibility" title="คลิกดูสรุปสิทธิฝึกประสบการณ์ทั้งหมด" style="--kpi-accent:linear-gradient(90deg,#4f46e5,#818cf8);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">นักศึกษาที่ประเมินสิทธิ</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-indigo-bg);color:var(--accent-indigo);"><i class="ph-bold ph-certificate"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--text-primary);">${fmtNum(el.total)} <span style="font-size:13px;color:var(--text-muted);font-weight:600;">คน</span></div>
                            <div style="font-size:11.5px;color:var(--text-muted);display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>ครบทั้ง ${majors.length} สาขาวิชา</span>
                                <span class="cast-click-chip">เจาะลึก ↗</span>
                            </div>
                        </div>

                        <div class="cast-kpi cast-clickable" data-cast-topic="eligibility" title="คลิกดูรายละเอียดกลุ่มผ่านเกณฑ์" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">ผ่านเกณฑ์ / มีสิทธิฝึกงาน</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-emerald-bg);color:var(--accent-emerald);"><i class="ph-bold ph-check-circle"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--accent-emerald);">${fmtNum(el.passed)} <span style="font-size:13px;color:var(--text-muted);font-weight:600;">คน</span></div>
                            <div style="font-size:11.5px;color:var(--accent-emerald);font-weight:600;display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>อัตราผ่านเกณฑ์ ${Number(el.pass_rate || 0).toFixed(1)}%</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                        </div>

                        <div class="cast-kpi cast-clickable" data-cast-topic="eligibility" title="คลิกดูกลุ่มที่กำลังสะสมกิจกรรม" style="--kpi-accent:linear-gradient(90deg,#0284c7,#38bdf8);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">กำลังสะสมกิจกรรม</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-blue-bg);color:var(--accent-blue);"><i class="ph-bold ph-trend-up"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--accent-blue);">${fmtNum(activeCount)} <span style="font-size:13px;color:var(--text-muted);font-weight:600;">คน</span></div>
                            <div style="font-size:11.5px;color:var(--text-muted);display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>คิดเป็น ${activeRate}% • ยังไม่เริ่ม ${fmtNum(el.failed - activeCount)}</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                        </div>

                        <div class="cast-kpi cast-clickable" data-cast-topic="eligibility" title="คลิกดูความคืบหน้ากิจกรรมบังคับและทางเลือก" style="--kpi-accent:linear-gradient(90deg,#d97706,#fbbf24);">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                <span style="font-size:12.5px;font-weight:600;color:var(--text-muted);">ความคืบหน้ากิจกรรมบังคับ</span>
                                <span class="kpi-icon-badge" style="background:var(--pill-amber-bg);color:var(--accent-amber);"><i class="ph-bold ph-list-checks"></i></span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;line-height:1.1;margin:4px 0 3px;color:var(--accent-amber);">${Number(el.mandatory_progress_rate || 0).toFixed(1)}%</div>
                            <div style="font-size:11.5px;color:var(--text-muted);display:flex;justify-content:space-between;align-items:center;gap:6px;">
                                <span>ทางเลือก ${Number(el.elective_progress_rate || 0).toFixed(1)}% • รวม ${Number(el.avg_progress || 0).toFixed(1)}%</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                        </div>
                    </div>

                    <div class="cast-grid-2-bal" style="flex:1;min-height:0;">
                        <div class="cast-card" style="padding:16px 20px;display:flex;flex-direction:column;justify-content:space-between;">
                            <div class="cast-title-link" data-cast-topic="eligibility" title="คลิกดูสรุปสิทธิฝึกประสบการณ์ทุกสาขา" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:10px;">
                                <h3 class="font-heading" style="margin:0;font-size:17.5px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                    <i class="ph-bold ph-chart-pie-slice" style="color:var(--accent-indigo);"></i>
                                    <span>ความพร้อมสิทธิฝึกประสบการณ์ แยกตามสาขาวิชา</span>
                                </h3>
                                <span style="font-size:11.5px;color:var(--accent-indigo);font-weight:600;flex-shrink:0;">คลิกดูรายสาขา ↗</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:10px;flex:1;justify-content:center;">
                                ${majorRowsHtml}
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:12px;min-width:0;min-height:0;">
                            <div class="cast-card" style="padding:14px 18px;flex:1;display:flex;flex-direction:column;min-height:0;">
                                <div class="cast-title-link" data-cast-topic="eligibility" title="คลิกดูสรุปสิทธิฝึกประสบการณ์ทุกชั้นปี" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:8px;flex-shrink:0;">
                                    <h3 class="font-heading" style="margin:0;font-size:16.5px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                        <i class="ph-bold ph-student" style="color:var(--accent-blue);"></i>
                                        <span>สรุปแยกตามชั้นปี / หลักสูตร</span>
                                    </h3>
                                    <span style="font-size:11.5px;color:var(--accent-blue);font-weight:600;">ทั้งหมด ↗</span>
                                </div>
                                <div style="display:flex;flex-direction:column;gap:6px;flex:1;justify-content:center;min-height:0;">
                                    ${yearRowsHtml}
                                </div>
                            </div>

                            <div class="cast-card cast-clickable" data-cast-topic="eligibility" title="คลิกดูเกณฑ์การนับกิจกรรมออกฝึกประสบการณ์" style="padding:12px 16px;flex-shrink:0;">
                                <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:7px;">
                                    <span style="font-size:12.5px;font-weight:700;color:var(--text-primary);"><i class="ph-bold ph-scales" style="color:var(--accent-amber);margin-right:5px;"></i>เกณฑ์กิจกรรมออกฝึกประสบการณ์</span>
                                    <span style="font-size:11px;color:var(--text-muted);">2 ทางเลือกที่เกิน = 1 บังคับ</span>
                                </div>
                                <div class="cast-grid-4" style="gap:7px;">
                                    ${reqChipsHtml}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderSlideAlumni(d) {
            const al = d.alumni || {};
            const total = Math.max(1, Number(al.total || 0));
            const statusRows = [
                { key: 'employed', label: 'พนักงานประจำ / ข้าราชการ', val: Number(al.employed || 0), color: '#059669' },
                { key: 'business', label: 'เจ้าของกิจการ / ผู้ประกอบการ', val: Number(al.business || 0), color: '#d97706' },
                { key: 'freelance', label: 'อาชีพอิสระ / Freelance', val: Number(al.freelance || 0), color: '#0284c7' },
                { key: 'studying', label: 'กำลังศึกษาต่อระดับสูง', val: Number(al.studying || 0), color: '#4f46e5' },
                { key: 'looking', label: 'กำลังหางาน / รอสัมภาษณ์', val: Number(al.looking || 0), color: '#e11d48' },
            ];

            const statusBarsHtml = statusRows.map(r => {
                const pct = al.total > 0 ? Math.round((r.val / total) * 1000) / 10 : 0;
                return `
                    <div class="cast-row-click" data-cast-topic="alumni" data-cast-key="${r.key}" title="คลิกดูรายละเอียดกลุ่ม ${esc(r.label)}" style="min-width:0;padding:5px 8px;margin:-5px -8px;">
                        <div style="display:flex;justify-content:space-between;font-size:13.5px;margin-bottom:4px;gap:10px;">
                            <span style="color:var(--text-secondary);font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(r.label)}</span>
                            <span class="font-outfit" style="font-weight:800;flex-shrink:0;color:var(--text-primary);">${fmtNum(r.val)} คน <span style="font-size:11.5px;color:var(--text-muted);">(${pct}%) ↗</span></span>
                        </div>
                        <div class="bar-track"><div class="bar-fill" style="width:${Math.min(100, pct)}%;background:${r.color};"></div></div>
                    </div>
                `;
            }).join('');

            const skills = Array.isArray(al.top_skills) ? al.top_skills : [];
            const skillsHtml = skills.length > 0
                ? skills.map(s => `<span class="cast-row-click" data-cast-topic="alumni" data-cast-key="skill:${esc(s.skill)}" title="คลิกดูศิษย์เก่าที่มีทักษะ ${esc(s.skill)}" style="padding:5px 12px;border-radius:999px;background:var(--pill-indigo-bg);border:1px solid var(--pill-indigo-border);font-size:12.5px;font-weight:600;color:var(--text-primary);">${esc(s.skill)} <strong style="color:var(--accent-indigo);">(${s.count})</strong></span>`).join('')
                : '<span style="color:var(--text-muted);font-size:13px;">รอการอัปเดตข้อมูลทักษะจากเครือข่ายศิษย์เก่า</span>';

            return `
                <div class="cast-fade" style="flex:1;display:flex;flex-direction:column;gap:14px;min-height:0;">
                    <div class="cast-grid-4" style="flex-shrink:0;">
                        <div class="cast-kpi cast-clickable" data-cast-topic="alumni" title="คลิกดูสถิติเครือข่ายศิษย์เก่าทั้งหมด" style="--kpi-accent:linear-gradient(90deg,#ea580c,#fb923c);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ฐานข้อมูลศิษย์เก่า</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;margin:4px 0;line-height:1.1;color:var(--text-primary);">${fmtNum(al.total)} <span style="font-size:13px;color:var(--text-muted);">คน</span></div>
                            <div style="font-size:11.5px;color:#ea580c;font-weight:600;">Mentor ${fmtNum(al.mentors)} • วิทยากร ${fmtNum(al.speakers)}</div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="alumni" data-cast-key="employed" title="คลิกดูรายละเอียดภาวะการมีงานทำ" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">อัตราการมีงานทำ</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;color:var(--accent-emerald);margin:4px 0;line-height:1.1;">${Number(al.employment_rate || 0).toFixed(1)}%</div>
                            <div style="font-size:11.5px;color:var(--text-muted);">จากศิษย์เก่าที่อัปเดตข้อมูล</div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="internships" title="คลิกดูรายชื่อสถานประกอบการและแหล่งฝึกงานทั้งหมด" style="--kpi-accent:linear-gradient(90deg,#0284c7,#38bdf8);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">แหล่งฝึกประสบการณ์วิชาชีพ</span>
                                <span class="cast-click-chip">ดูรายชื่อ ↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;color:var(--accent-blue);margin:4px 0;line-height:1.1;">${fmtNum(al.internship_places)} <span style="font-size:13px;color:var(--text-muted);">แห่ง</span></div>
                            <div style="font-size:11.5px;color:var(--text-muted);">ตำแหน่งงานเปิดรับ ${fmtNum(al.active_jobs)} อัตรา</div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="employer_surveys" title="คลิกดูผลสำรวจความพึงพอใจผู้ใช้บัณฑิต" style="--kpi-accent:linear-gradient(90deg,#7c3aed,#a78bfa);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ความพึงพอใจผู้ใช้บัณฑิต</span>
                                <span class="cast-click-chip">ดูผล ↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;color:var(--accent-purple);margin:4px 0;line-height:1.1;">${Number(al.employer_mean || 0).toFixed(2)} <span style="font-size:13px;color:var(--text-muted);">/ 5.00</span></div>
                            <div style="font-size:11.5px;color:var(--text-muted);">จากแบบประเมินนายจ้าง ${fmtNum(al.employer_surveys)} แห่ง</div>
                        </div>
                    </div>

                    <div class="cast-grid-2-wide" style="flex:1;min-height:0;">
                        <div class="cast-card" style="padding:18px 20px;display:flex;flex-direction:column;justify-content:space-between;">
                            <div class="cast-title-link" data-cast-topic="alumni" title="คลิกดูข้อมูลศิษย์เก่าทั้งหมด" style="display:flex;align-items:center;justify-content:space-between;margin:0 0 10px;">
                                <h3 class="font-heading" style="margin:0;font-size:18px;font-weight:800;display:flex;align-items:center;gap:9px;color:var(--text-primary);">
                                    <i class="ph-bold ph-briefcase" style="color:var(--accent-emerald);"></i>
                                    <span>สัดส่วนสถานะการทำงานของศิษย์เก่า</span>
                                </h3>
                                <span style="font-size:11.5px;color:var(--accent-emerald);font-weight:600;">เจาะลึก ↗</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:12px;flex:1;justify-content:center;">
                                ${statusBarsHtml}
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:14px;min-width:0;min-height:0;">
                            <div class="cast-card cast-clickable cast-ring-card" data-cast-topic="internships" title="คลิกดูรายชื่อเครือข่ายสถานประกอบการทั้งหมด" style="padding:16px 20px;flex-shrink:0;">
                                ${buildRingSvg(Number(al.employment_rate || 0), Number(al.employment_rate || 0).toFixed(0) + '%', 'มีงานทำ', '#059669', 116)}
                                <div style="min-width:0;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <span style="font-size:11px;font-weight:800;color:var(--accent-blue);letter-spacing:0.1em;">CAREER OUTCOME</span>
                                        <span class="cast-click-chip">ดูแหล่งฝึกงาน ↗</span>
                                    </div>
                                    <h3 class="font-heading" style="margin:3px 0 6px;font-size:18px;font-weight:800;color:var(--text-primary);">เครือข่ายศิษย์เก่าและสถานประกอบการ</h3>
                                    <p style="margin:0;font-size:12.5px;color:var(--text-muted);line-height:1.5;">
                                        พร้อมสนับสนุนแหล่งฝึกงาน <strong style="color:var(--text-primary);">${fmtNum(al.internship_places)} แห่ง</strong> และเครือข่ายพี่ช่วยน้อง (Mentor / วิทยากร) เพื่อยกระดับสมรรถนะนักศึกษารุ่นใหม่
                                    </p>
                                </div>
                            </div>
                            <div class="cast-card" style="padding:16px 20px;flex:1;min-height:0;">
                                <div class="cast-title-link" data-cast-topic="alumni" title="คลิกดูทักษะดิจิทัลทั้งหมด" style="display:flex;align-items:center;justify-content:space-between;margin:0 0 10px;">
                                    <h3 class="font-heading" style="margin:0;font-size:17px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                        <i class="ph-bold ph-cpu" style="color:var(--accent-indigo);"></i>
                                        <span>ทักษะดิจิทัลที่ตลาดแรงงานต้องการ</span>
                                    </h3>
                                    <span style="font-size:11.5px;color:var(--accent-indigo);font-weight:600;">ทั้งหมด ↗</span>
                                </div>
                                <div style="display:flex;flex-wrap:wrap;gap:8px;">${skillsHtml}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderSlideServices(d) {
            const sv = d.services || {};
            const gTotal = Number(sv.grievance_total || 0);
            const gResolved = Number(sv.grievance_resolved || 0);
            const gPending = Number(sv.grievance_pending || 0);
            const gRate = gTotal > 0 ? Math.round((gResolved / gTotal) * 100) : 100;
            const gRecent = Array.isArray(sv.grievance_recent) ? sv.grievance_recent.slice(0, 3) : [];

            const recentGrievancesHtml = gRecent.length > 0 ? `
                <div style="display:flex;flex-direction:column;gap:7px;padding-top:10px;border-top:1px solid var(--surface-border);">
                    <div style="display:flex;justify-content:space-between;align-items:center;font-size:11.5px;font-weight:700;color:var(--text-muted);">
                        <span><i class="ph-bold ph-list-checks" style="color:var(--accent-amber);margin-right:4px;"></i>รายการร้องเรียนล่าสุด & สถานะ</span>
                        <span style="color:var(--accent-indigo);">คลิกดูทั้งหมด (${fmtNum(gTotal)}) ↗</span>
                    </div>
                    ${gRecent.map(g => `
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:7px 10px;border-radius:11px;background:var(--item-bg);border:1px solid var(--item-border);min-width:0;">
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:12.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(g.subject)}</div>
                                <div style="font-size:11px;color:var(--text-muted);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;margin-top:1px;">
                                    ${esc(g.category_label)}${g.created_date ? (' • ' + esc(fmtThaiDateShort(g.created_date))) : ''}
                                </div>
                            </div>
                            <span style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap;flex-shrink:0;padding:3px 9px;border-radius:999px;font-size:10.5px;font-weight:700;${grievanceToneStyle(g.status_tone)}">
                                <span style="width:6px;height:6px;border-radius:999px;background:currentColor;"></span>
                                ${esc(g.status_label)}
                            </span>
                        </div>
                    `).join('')}
                </div>
            ` : `
                <div style="padding-top:10px;border-top:1px solid var(--surface-border);display:flex;flex-direction:column;gap:8px;">
                    <p style="margin:0;font-size:12.5px;color:var(--text-muted);line-height:1.55;">
                        รองรับการส่งข้อเสนอแนะและเรื่องร้องทุกข์แบบปกปิดตัวตน แจ้งเตือนผู้รับผิดชอบอัตโนมัติ และติดตามสถานะแบบเรียลไทม์ (ปกปิดตัวตนผู้แจ้งตาม PDPA)
                    </p>
                    <div>
                        <span style="display:inline-flex;align-items:center;gap:6px;padding:4px 11px;border-radius:999px;font-size:11.5px;font-weight:700;background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);">
                            <i class="ph-bold ph-check-circle"></i> ยังไม่มีเรื่องร้องเรียนค้างดำเนินการ
                        </span>
                    </div>
                </div>
            `;

            return `
                <div class="cast-fade" style="flex:1;display:flex;flex-direction:column;gap:14px;min-height:0;">
                    <div class="cast-grid-4" style="flex-shrink:0;">
                        <div class="cast-kpi cast-clickable" data-cast-topic="transcripts" title="คลิกดูสถิติการออกหนังสือรับรองกิจกรรม PDF" style="--kpi-accent:linear-gradient(90deg,#2563eb,#60a5fa);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">หนังสือรับรองกิจกรรม (PDF)</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;margin:4px 0;line-height:1.1;color:var(--text-primary);">${fmtNum(sv.transcripts_issued)} <span style="font-size:13px;color:var(--text-muted);">ฉบับ</span></div>
                            <div style="font-size:11.5px;color:var(--accent-blue);font-weight:600;">ออกเลขทะเบียนคุมอัตโนมัติ (อายุ 90 วัน)</div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="grievances" title="คลิกดูรายการเรื่องร้องเรียนและสถานะทั้งหมด" style="--kpi-accent:linear-gradient(90deg,#d97706,#fbbf24);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">รับฟังเสียง & ร้องทุกข์</span>
                                <span class="cast-click-chip">ดูรายการ ↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;margin:4px 0;line-height:1.1;color:var(--text-primary);">${fmtNum(gTotal)} <span style="font-size:13px;color:var(--text-muted);">เรื่อง</span></div>
                            <div style="font-size:11.5px;color:var(--accent-emerald);font-weight:600;">ดำเนินการเสร็จสิ้น ${fmtNum(gResolved)} • รอดำเนินการ ${fmtNum(gPending)}</div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="feedback" title="คลิกดูสัดส่วนคะแนนความพึงพอใจระบบ" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ผลประเมินความพึงพอใจระบบ</span>
                                <span class="cast-click-chip">↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;color:var(--accent-emerald);margin:4px 0;line-height:1.1;">${Number(sv.system_feedback_avg || 0).toFixed(2)} <span style="font-size:13px;color:var(--text-muted);">/ 5.00</span></div>
                            <div style="font-size:11.5px;color:var(--text-muted);">จากผู้ประเมิน ${fmtNum(sv.system_feedback_count)} ครั้ง</div>
                        </div>
                        <div class="cast-kpi cast-clickable" data-cast-topic="news_list" title="คลิกดูข่าวประชาสัมพันธ์ทั้งหมดและสถิติเสื้อคณะ" style="--kpi-accent:linear-gradient(90deg,#e11d48,#f472b6);">
                            <div style="display:flex;justify-content:space-between;align-items:center;">
                                <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ข่าวสาร & ประชาสัมพันธ์</span>
                                <span class="cast-click-chip">อ่านข่าว ↗</span>
                            </div>
                            <div class="font-outfit" style="font-size:clamp(1.65rem,2.25vw,2.45rem);font-weight:900;margin:4px 0;line-height:1.1;color:var(--text-primary);">${fmtNum(sv.news_count)} <span style="font-size:13px;color:var(--text-muted);">ข่าว</span></div>
                            <div style="font-size:11.5px;color:var(--text-muted);">สั่งจองเสื้อคณะ ${fmtNum(sv.shirt_orders_count)} รายการ</div>
                        </div>
                    </div>

                    <div class="cast-grid-2-even" style="flex:1;min-height:0;">
                        <div class="cast-card cast-clickable" data-cast-topic="grievances" title="คลิกดูรายการเรื่องร้องเรียนและสถานะทั้งหมด" style="padding:18px 20px;display:flex;flex-direction:column;justify-content:space-between;gap:12px;min-width:0;">
                            <div class="cast-ring-card" style="gap:16px;">
                                ${buildRingSvg(gRate, gRate + '%', 'ปิดเคสแล้ว', '#d97706', gRecent.length > 0 ? 94 : 114)}
                                <div style="min-width:0;flex:1;">
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px;">
                                        <span style="font-size:11px;font-weight:800;color:var(--accent-amber);letter-spacing:0.1em;">STUDENT VOICE & GOVERNANCE</span>
                                        <span class="cast-click-chip">ดูรายการ ↗</span>
                                    </div>
                                    <h3 class="font-heading" style="margin:3px 0 4px;font-size:18.5px;font-weight:800;color:var(--text-primary);">ระบบรับฟังเสียงและติดตามเรื่องร้องเรียน</h3>
                                    <div style="font-size:12px;color:var(--text-secondary);">
                                        ทั้งหมด <strong style="color:var(--text-primary);">${fmtNum(gTotal)} เรื่อง</strong> • เสร็จสิ้น <strong style="color:var(--accent-emerald);">${fmtNum(gResolved)}</strong> • รอดำเนินการ <strong style="color:var(--accent-amber);">${fmtNum(gPending)}</strong>
                                    </div>
                                </div>
                            </div>
                            ${recentGrievancesHtml}
                        </div>

                        <div class="cast-card" style="padding:18px 20px;display:flex;flex-direction:column;justify-content:center;gap:11px;">
                            <h3 class="font-heading" style="margin:0;font-size:18px;font-weight:800;display:flex;align-items:center;gap:9px;color:var(--text-primary);">
                                <i class="ph-fill ph-devices" style="color:var(--accent-blue);"></i>
                                <span>บริการดิจิทัลหลักของแพลตฟอร์ม DIGIT.CRRU</span>
                            </h3>
                            <div class="cast-grid-2-tight">
                                <div class="cast-clickable" data-cast-topic="activities" data-cast-key="external" title="คลิกดูกิจกรรมที่เปิดรับคนนอกและระบบเช็กชื่อ" style="padding:12px 14px;border-radius:14px;background:var(--pill-indigo-bg);border:1px solid var(--pill-indigo-border);">
                                    <div style="font-weight:700;font-size:13.5px;margin-bottom:3px;color:var(--text-primary);display:flex;justify-content:space-between;align-items:center;"><span><i class="ph-bold ph-qr-code" style="color:var(--accent-indigo);margin-right:5px;"></i>เช็กชื่อ GPS + คนนอก</span><span class="cast-click-chip">↗</span></div>
                                    <div style="font-size:11.5px;color:var(--text-secondary);line-height:1.45;">ลงทะเบียนล่วงหน้าและหน้างาน พร้อมเปิดรับต่างคณะ/บุคคลภายนอกรายกิจกรรม</div>
                                </div>
                                <div class="cast-clickable" data-cast-topic="transcripts" title="คลิกดูสถิติหนังสือรับรอง Transcript PDF" style="padding:12px 14px;border-radius:14px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);">
                                    <div style="font-weight:700;font-size:13.5px;margin-bottom:3px;color:var(--text-primary);display:flex;justify-content:space-between;align-items:center;"><span><i class="ph-bold ph-file-pdf" style="color:var(--accent-emerald);margin-right:5px;"></i>Transcript PDF อัตโนมัติ</span><span class="cast-click-chip">↗</span></div>
                                    <div style="font-size:11.5px;color:var(--text-secondary);line-height:1.45;">ออกเลขหนังสือรับรองอัตโนมัติพร้อมทะเบียนคุมและอายุเอกสาร 90 วัน</div>
                                </div>
                                <div class="cast-clickable" data-cast-topic="evaluations" title="คลิกดูผลวิเคราะห์ความพึงพอใจอัตโนมัติ" style="padding:12px 14px;border-radius:14px;background:var(--pill-blue-bg);border:1px solid var(--pill-blue-border);">
                                    <div style="font-weight:700;font-size:13.5px;margin-bottom:3px;color:var(--text-primary);display:flex;justify-content:space-between;align-items:center;"><span><i class="ph-bold ph-chart-bar" style="color:var(--accent-blue);margin-right:5px;"></i>วิเคราะห์ผลประเมินอัตโนมัติ</span><span class="cast-click-chip">↗</span></div>
                                    <div style="font-size:11.5px;color:var(--text-secondary);line-height:1.45;">คำนวณค่าเฉลี่ย (Mean/SD) และส่งออกรายงานผลโครงการ Word/PDF ได้ทันที</div>
                                </div>
                                <div class="cast-clickable" data-cast-topic="security_pdpa" title="คลิกดูมาตรฐานความปลอดภัยและ PDPA" style="padding:12px 14px;border-radius:14px;background:var(--pill-amber-bg);border:1px solid var(--pill-amber-border);">
                                    <div style="font-weight:700;font-size:13.5px;margin-bottom:3px;color:var(--text-primary);display:flex;justify-content:space-between;align-items:center;"><span><i class="ph-bold ph-shield-check" style="color:var(--accent-amber);margin-right:5px;"></i>มาตรฐานความปลอดภัย & PDPA</span><span class="cast-click-chip">↗</span></div>
                                    <div style="font-size:11.5px;color:var(--text-secondary);line-height:1.45;">เข้ารหัสเลขบัตรประชาชน (AES-256) พร้อมรหัสผ่านยืนยันการแก้ไข/ลบข้อมูล</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function renderSlideLiveBoard(d) {
            const lb = d.live_board || {};
            const focusAct = localFocusActivity || lb.focus_activity || null;
            const openActs = Array.isArray(lb.open_activities) ? lb.open_activities : [];
            const recentActs = Array.isArray(lb.recent_activities) ? lb.recent_activities : [];
            const news = Array.isArray(lb.latest_news) ? lb.latest_news : [];

            if (focusAct) {
                const maxP = focusAct.max_participants ? ` / ${fmtNum(focusAct.max_participants)}` : '';
                const dateDisplay = focusAct.end_date && focusAct.end_date !== '0000-00-00' && focusAct.end_date !== focusAct.date
                    ? `${fmtThaiDateShort(focusAct.date)} – ${fmtThaiDateShort(focusAct.end_date)}`
                    : fmtThaiDateShort(focusAct.date);
                return `
                    <div class="cast-fade cast-grid-2-wide" style="flex:1;gap:24px;align-items:center;min-height:0;">
                        <div style="display:flex;flex-direction:column;gap:14px;min-width:0;">
                            <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                                <span style="display:inline-flex;align-items:center;gap:8px;padding:6px 14px;border-radius:999px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);color:var(--accent-emerald);font-size:13px;font-weight:700;">
                                    <span class="live-pulse"></span> เปิดสแกนเช็กชื่อเข้าร่วมกิจกรรม
                                </span>
                                ${Number(focusAct.allow_external) === 1 ? `
                                <span style="display:inline-flex;align-items:center;gap:6px;padding:6px 14px;border-radius:999px;background:var(--pill-blue-bg);border:1px solid var(--pill-blue-border);color:var(--accent-blue);font-size:13px;font-weight:700;">
                                    <i class="ph-bold ph-globe-hemisphere-east"></i> เปิดรับคนนอก / ต่างคณะ
                                </span>` : ''}
                                ${localFocusActivity ? `
                                <button type="button" onclick="clearLocalFocusActivity()" class="ctrl-btn" style="height:28px;font-size:11.5px;">
                                    <i class="ph-bold ph-arrow-left"></i> กลับกระดานรวม
                                </button>` : ''}
                            </div>
                            <h2 class="font-heading cast-title-link" data-cast-topic="activity" data-cast-key="${focusAct.id}" title="คลิกดูรายละเอียดและผลประเมินกิจกรรมนี้" style="margin:0;font-size:clamp(1.6rem,2.6vw,2.6rem);font-weight:800;line-height:1.25;color:var(--text-primary);">${esc(focusAct.title)}</h2>
                            <div style="display:flex;flex-wrap:wrap;gap:16px;font-size:15px;color:var(--text-secondary);">
                                <span><i class="ph-bold ph-calendar-blank" style="color:var(--accent-indigo);margin-right:6px;"></i>${esc(dateDisplay)}</span>
                                <span><i class="ph-bold ph-map-pin" style="color:var(--accent-blue);margin-right:6px;"></i>${esc(focusAct.location || 'มหาวิทยาลัยราชภัฏเชียงราย')}</span>
                            </div>

                            <div class="cast-grid-2-tight" style="gap:14px;margin-top:4px;">
                                <div class="cast-kpi cast-clickable" data-cast-topic="activity" data-cast-key="${focusAct.id}" title="คลิกดูรายละเอียดผู้เข้าร่วมแยกสาขาและผลประเมิน" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">เช็กชื่อเข้าร่วมแล้ว (สด)</span>
                                        <span class="cast-click-chip">รายละเอียด ↗</span>
                                    </div>
                                    <div id="castFocusCheckinVal" class="font-outfit" style="font-size:clamp(2.2rem,3.3vw,3.6rem);font-weight:900;color:var(--accent-emerald);line-height:1.05;margin-top:4px;">
                                        ${fmtNum(focusAct.checkin_count)}<span style="font-size:16px;color:var(--text-muted);font-weight:600;">${maxP} คน</span>
                                    </div>
                                </div>
                                <div class="cast-kpi cast-clickable" data-cast-topic="activity" data-cast-key="${focusAct.id}" title="คลิกดูรายละเอียดกิจกรรมนี้" style="--kpi-accent:linear-gradient(90deg,#4f46e5,#818cf8);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <span style="font-size:12.5px;color:var(--text-muted);font-weight:600;">ลงทะเบียนล่วงหน้า</span>
                                        <span class="cast-click-chip">รายละเอียด ↗</span>
                                    </div>
                                    <div id="castFocusRegVal" class="font-outfit" style="font-size:clamp(2.2rem,3.3vw,3.6rem);font-weight:900;color:var(--accent-indigo);line-height:1.05;margin-top:4px;">
                                        ${fmtNum(focusAct.reg_count)} <span style="font-size:16px;color:var(--text-muted);font-weight:600;">คน</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="cast-card cast-clickable" data-cast-topic="activity" data-cast-key="${focusAct.id}" title="คลิกดูรายละเอียดและผลประเมินกิจกรรมนี้" style="padding:22px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:14px;">
                            <div style="background:#ffffff;padding:16px;border-radius:22px;border:1px solid #e2e8f0;box-shadow:0 12px 30px -12px rgba(15,23,42,0.16);">
                                <div id="castFocusQr" class="cast-qr-box-lg"></div>
                            </div>
                            <div>
                                <div style="font-size:17px;font-weight:700;color:var(--text-primary);">สแกน QR Code เพื่อเช็กชื่อเข้าร่วม</div>
                                <div style="font-size:12px;color:var(--text-muted);margin-top:4px;word-break:break-all;">${esc(CHECKIN_BASE_URL + '?id=' + focusAct.id)}</div>
                            </div>
                        </div>
                    </div>
                `;
            }

            // Left column: Featured Open Activities + Recent Completed Activities (so screen is ALWAYS balanced & rich!)
            const openSectionHtml = openActs.length > 0
                ? openActs.slice(0, 3).map(a => `
                    <div class="cast-row-click" data-cast-topic="activity" data-cast-key="${a.id}" title="คลิกดูรายละเอียดและ QR เช็กชื่อกิจกรรม ${esc(a.title)}" style="padding:12px 15px;border-radius:15px;background:var(--pill-indigo-bg);border:1px solid var(--pill-indigo-border);display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;">
                        <div style="min-width:0;flex:1;">
                            <div style="display:flex;align-items:center;gap:7px;margin-bottom:3px;flex-wrap:wrap;">
                                <span style="display:inline-flex;align-items:center;gap:5px;padding:1px 8px;border-radius:999px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);color:var(--accent-emerald);font-size:10.5px;font-weight:700;"><span class="live-pulse" style="width:6px;height:6px;"></span> กำลังเปิดรับ</span>
                                ${Number(a.allow_external) === 1 ? '<span style="padding:1px 8px;border-radius:999px;background:var(--pill-blue-bg);border:1px solid var(--pill-blue-border);color:var(--accent-blue);font-size:10.5px;font-weight:700;">เปิดรับคนนอก</span>' : ''}
                            </div>
                            <div style="font-size:14.5px;font-weight:700;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(a.title)}</div>
                            <div style="font-size:12px;color:var(--text-secondary);margin-top:3px;display:flex;flex-wrap:wrap;gap:10px;">
                                <span><i class="ph-bold ph-calendar" style="margin-right:4px;color:var(--accent-indigo);"></i>${esc(fmtThaiDateShort(a.date))}</span>
                                <span><i class="ph-bold ph-map-pin" style="margin-right:4px;color:var(--accent-blue);"></i>${esc(a.location || '-')}</span>
                            </div>
                        </div>
                        <div style="display:flex;align-items:center;gap:10px;flex-shrink:0;">
                            <div style="text-align:right;">
                                <div class="font-outfit" style="font-size:21px;font-weight:900;color:var(--accent-indigo);line-height:1;">${fmtNum(Number(a.checkin_count || 0) + Number(a.reg_count || 0))}</div>
                                <div style="font-size:10.5px;color:var(--text-muted);margin-top:2px;">ผู้เข้าร่วม</div>
                            </div>
                            <button type="button" onclick="event.stopPropagation(); focusActivityOnLiveBoard(${a.id});" title="ฉาย QR เช็กชื่อกิจกรรมนี้เต็มจอ" style="padding:6px 10px;border-radius:10px;border:none;background:linear-gradient(135deg,#4f46e5,#2563eb);color:#fff;font-family:'Prompt',sans-serif;font-size:11px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;gap:4px;">
                                <i class="ph-bold ph-qr-code"></i> ฉาย QR
                            </button>
                        </div>
                    </div>
                `).join('')
                : '<div style="padding:14px;border-radius:14px;background:var(--item-bg);border:1px dashed var(--item-border);text-align:center;color:var(--text-muted);font-size:13px;">ขณะนี้ยังไม่มีกิจกรรมที่เปิดรับสมัครใหม่</div>';

            const showRecentCount = Math.max(0, 4 - Math.min(3, openActs.length));
            const recentSectionHtml = (showRecentCount > 0 && recentActs.length > 0) ? `
                <div style="margin-top:12px;padding-top:10px;border-top:1px solid var(--surface-border);display:flex;flex-direction:column;gap:8px;min-height:0;">
                    <div class="cast-title-link" data-cast-topic="activities" style="display:flex;align-items:center;justify-content:space-between;font-size:12px;font-weight:700;color:var(--text-muted);">
                        <span><i class="ph-bold ph-clock-counter-clockwise" style="color:var(--accent-blue);margin-right:5px;"></i>กิจกรรมที่จัดล่าสุด (คลิกดูสรุปและผลประเมิน)</span>
                        <span style="color:var(--accent-indigo);">ทั้งหมด ↗</span>
                    </div>
                    ${recentActs.slice(0, showRecentCount).map(ra => `
                        <div class="cast-row-click" data-cast-topic="activity" data-cast-key="${ra.id}" title="คลิกดูรายละเอียดและผลประเมิน ${esc(ra.title)}" style="padding:9px 13px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);display:flex;align-items:center;justify-content:space-between;gap:12px;min-width:0;">
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:13.5px;font-weight:600;color:var(--text-primary);white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(ra.title)}</div>
                                <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">${esc(fmtThaiDateShort(ra.date))} • ${esc(ra.location || 'มร.ชร.')}</div>
                            </div>
                            <span class="font-outfit" style="font-size:15px;font-weight:800;color:var(--accent-blue);flex-shrink:0;">${fmtNum(ra.checkin_count)} <span style="font-size:10.5px;font-weight:500;color:var(--text-muted);">คน ↗</span></span>
                        </div>
                    `).join('')}
                </div>
            ` : '';

            const newsHtml = news.length > 0 ? news.slice(0, 3).map(n => `
                <div class="cast-row-click" data-cast-topic="news" data-cast-key="${n.id}" title="คลิกอ่านข่าว: ${esc(n.title)}" style="padding:10px 13px;border-radius:13px;background:var(--item-bg);border:1px solid var(--item-border);min-width:0;">
                    <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:3px;">
                        <span style="font-size:10.5px;font-weight:700;color:var(--accent-blue);background:var(--pill-blue-bg);border:1px solid var(--pill-blue-border);padding:1px 9px;border-radius:999px;">${esc(n.category)}</span>
                        <span style="font-size:11px;color:var(--text-muted);">${esc(n.date)} ↗</span>
                    </div>
                    <div style="font-size:13.5px;font-weight:600;color:var(--text-primary);line-height:1.35;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(n.title)}</div>
                </div>
            `).join('') : '<div style="color:var(--text-muted);">ยังไม่มีข่าวประชาสัมพันธ์</div>';

            return `
                <div class="cast-fade cast-grid-2-wide" style="flex:1;min-height:0;">
                    <div class="cast-card" style="padding:18px 20px;display:flex;flex-direction:column;min-height:0;">
                        <div class="cast-title-link" data-cast-topic="activities" data-cast-key="open" title="คลิกดูกิจกรรมทั้งหมด" style="display:flex;align-items:center;justify-content:space-between;margin-bottom:12px;flex-shrink:0;">
                            <h3 class="font-heading" style="margin:0;font-size:18.5px;font-weight:800;display:flex;align-items:center;gap:9px;color:var(--text-primary);">
                                <i class="ph-fill ph-calendar-star" style="color:var(--accent-indigo);"></i>
                                <span>กิจกรรมคณะที่เปิดรับ / กำลังจะจัด</span>
                            </h3>
                            <span style="font-size:11.5px;color:var(--accent-emerald);font-weight:700;">ดูทั้งหมด ↗</span>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:9px;flex:1;justify-content:flex-start;min-height:0;">
                            ${openSectionHtml}
                            ${recentSectionHtml}
                        </div>
                    </div>

                    <div style="display:flex;flex-direction:column;gap:14px;min-width:0;min-height:0;">
                        <div class="cast-card" style="padding:16px 18px;flex:1;display:flex;flex-direction:column;min-height:0;">
                            <div class="cast-title-link" data-cast-topic="news_list" title="คลิกดูข่าวประชาสัมพันธ์ทั้งหมด" style="display:flex;align-items:center;justify-content:space-between;margin:0 0 10px;flex-shrink:0;">
                                <h3 class="font-heading" style="margin:0;font-size:17.5px;font-weight:800;display:flex;align-items:center;gap:8px;color:var(--text-primary);">
                                    <i class="ph-fill ph-newspaper" style="color:var(--accent-blue);"></i>
                                    <span>ข่าวประชาสัมพันธ์ล่าสุด</span>
                                </h3>
                                <span style="font-size:11.5px;color:var(--accent-blue);font-weight:600;">ทั้งหมด ↗</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:9px;flex:1;justify-content:flex-start;min-height:0;">
                                ${newsHtml}
                            </div>
                        </div>

                        <div class="cast-card cast-clickable" data-cast-topic="security_pdpa" title="คลิกดูข้อมูลแพลตฟอร์มและมาตรฐาน PDPA" style="padding:13px 16px;display:flex;align-items:center;gap:14px;flex-shrink:0;">
                            <div style="background:#ffffff;padding:7px;border-radius:13px;border:1px solid #e2e8f0;box-shadow:0 4px 12px -4px rgba(15,23,42,0.08);flex-shrink:0;">
                                <div id="castHomeQr" style="width:80px;height:80px;display:flex;align-items:center;justify-content:center;"></div>
                            </div>
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:14.5px;font-weight:700;color:var(--text-primary);">เข้าใช้งานระบบ DIGIT.CRRU Activity Hub</div>
                                <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">สแกน QR เพื่อเช็กชื่อ ดูประวัติกิจกรรม และดาวน์โหลด Transcript PDF</div>
                                <div style="font-size:11.5px;color:var(--accent-indigo);margin-top:3px;font-weight:700;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(HOME_PUBLIC_URL)}</div>
                            </div>
                        </div>
                    </div>
                </div>
            `;
        }

        function resolveSignageImageUrl(relPath) {
            const clean = String(relPath || '').trim().replace(/^\/+/, '');
            if (!clean) return '';
            if (/^https?:\/\//i.test(clean)) return clean;
            return (APP_ROOT_URL ? (APP_ROOT_URL + '/') : '') + clean;
        }

        function formatCountdownParts(targetTs, defaultMins) {
            const totalDurationSec = Math.max(60, Number(defaultMins || 15) * 60);
            if (!targetTs || Number(targetTs) <= 0) {
                const m = Math.floor(totalDurationSec / 60);
                const s = totalDurationSec % 60;
                const h = Math.floor(m / 60);
                const mm = String(m % 60).padStart(2, '0');
                const ss = String(s).padStart(2, '0');
                return {
                    text: h > 0 ? `${String(h).padStart(2, '0')}:${mm}:${ss}` : `${String(m).padStart(2, '0')}:${ss}`,
                    remainingSec: totalDurationSec,
                    progressPct: 100,
                    done: false,
                    idle: true
                };
            }
            const nowSec = Math.floor((Date.now() + serverClockOffsetMs) / 1000);
            const rem = Math.max(0, Number(targetTs) - nowSec);
            const h = Math.floor(rem / 3600);
            const m = Math.floor((rem % 3600) / 60);
            const s = rem % 60;
            const text = h > 0
                ? `${String(h).padStart(2, '0')}:${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
                : `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`;
            const pct = Math.max(0, Math.min(100, (rem / totalDurationSec) * 100));
            return { text, remainingSec: rem, progressPct: pct, done: rem === 0, idle: false };
        }

        function updateLiveCountdownDom() {
            const clk = document.getElementById('castCountdownClock');
            if (!clk) return;
            const sg = (currentState && currentState.signage) ? currentState.signage : {};
            const st = formatCountdownParts(sg.countdown_target_ts, sg.countdown_minutes);
            if (clk.textContent !== st.text) clk.textContent = st.text;
            const bar = document.getElementById('castCountdownBar');
            if (bar) bar.style.width = st.progressPct.toFixed(1) + '%';
            const badge = document.getElementById('castCountdownStatus');
            if (badge) {
                if (st.done) {
                    badge.textContent = 'ได้เวลาเริ่มกิจกรรมแล้ว!';
                    badge.style.display = 'inline-flex';
                } else if (st.idle) {
                    badge.textContent = 'พร้อมเริ่มนับถอยหลัง (กดเริ่มจากหน้าควบคุม)';
                    badge.style.display = 'inline-flex';
                } else {
                    badge.style.display = 'none';
                }
            }
        }
        setInterval(updateLiveCountdownDom, 250);

        function renderSlideEventSignage() {
            const sg = Object.assign({
                mode: 'text',
                style: 'digit',
                tag: 'ขอต้อนรับ • WELCOME',
                headline: 'ขอต้อนรับเข้าสู่กิจกรรม คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
                subheadline: 'Faculty of Digital Technology, Chiang Rai Rajabhat University',
                date_text: '',
                venue_text: '',
                footer_note: '',
                show_qr: false,
                qr_url: '',
                qr_label: 'สแกน QR Code เพื่อลงทะเบียน / ดูรายละเอียด',
                image_url: '',
                image_fit: 'contain',
                video_source: 'upload',
                video_url: '',
                youtube_id: '',
                video_fit: 'cover',
                video_loop: true,
                video_muted: true,
                video_paused: false,
                video_restart_ts: 0,
                countdown_minutes: 15,
                countdown_target_ts: 0,
                hide_chrome: false
            }, (currentState && currentState.signage) ? currentState.signage : {});

            const mode = ['text', 'poster', 'countdown', 'video', 'document'].includes(sg.mode) ? sg.mode : 'text';
            const style = ['white', 'digit', 'royal', 'gala', 'building', 'building_light'].includes(sg.style) ? sg.style : 'digit';
            const hasQr = Boolean(sg.show_qr && String(sg.qr_url || '').trim() !== '');
            const isDarkSignage = (style === 'building' || style === 'royal' || style === 'gala');
            const signageLogoUrl = isDarkSignage ? LOGO_LIGHT_URL : LOGO_URL;

            if (mode === 'document') {
                const dSrc = ['pdf', 'pptx', 'deck', 'embed'].includes(sg.doc_source) ? sg.doc_source : 'pdf';
                const dFit = sg.doc_fit === 'cover' ? 'cover' : 'contain';
                const overlayDocHtml = `
                    <div id="castDocFooterWrap" style="display:${sg.footer_note ? 'block' : 'none'};position:absolute;left:24px;right:${hasQr ? '310px' : '24px'};bottom:22px;z-index:8;padding:12px 20px;border-radius:16px;background:rgba(15,23,42,0.80);backdrop-filter:blur(12px);color:#ffffff;font-size:clamp(0.95rem,1.4vw,1.25rem);font-weight:600;border:1px solid rgba(255,255,255,0.18);box-shadow:0 12px 30px -10px rgba(0,0,0,0.48);">
                        <span id="castDocFooterText">${esc(sg.footer_note || '')}</span>
                    </div>
                    <div id="castDocQrWrap" style="display:${hasQr ? 'block' : 'none'};position:absolute;right:24px;bottom:22px;z-index:9;padding:16px;border-radius:22px;background:#ffffff;box-shadow:0 20px 48px -12px rgba(0,0,0,0.52);border:1px solid #e2e8f0;text-align:center;max-width:290px;">
                        <div id="castSignageQr" style="width:clamp(185px,24vh,250px);height:clamp(185px,24vh,250px);margin:0 auto;display:flex;align-items:center;justify-content:center;"></div>
                        <div id="castDocQrLabel" style="font-size:13px;font-weight:800;color:#0f172a;margin-top:8px;line-height:1.35;">${esc(sg.qr_label || 'สแกน QR Code')}</div>
                    </div>
                `;

                if (dSrc === 'pdf') {
                    const pdfUrl = resolveSignageImageUrl(sg.doc_url);
                    if (!pdfUrl || !/\.pdf$/i.test(pdfUrl)) {
                        return `
                            <div class="cast-fade signage-stage signage-theme-${style}">
                                <div class="signage-top-bar"></div>
                                <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:92px;margin-bottom:18px;">
                                <div class="font-heading" style="font-size:26px;font-weight:800;color:var(--sg-title);margin-bottom:8px;">ยังไม่ได้เลือกไฟล์ PDF สำหรับนำเสนอ</div>
                                <div style="font-size:14.5px;color:var(--sg-sub);max-width:560px;text-align:center;">
                                    อัปโหลดไฟล์ <strong>PDF</strong> (หรือ PowerPoint ที่บันทึกเป็น PDF) ใน <strong>Admin Cast Studio</strong> เพื่อนำเสนอเต็มจอและคุมเปลี่ยนหน้าสดได้ทันที
                                </div>
                            </div>
                        `;
                    }
                    const pageNow = Math.max(1, Number(sg.doc_page || 1));
                    const totalNow = Math.max(0, Number(sg.doc_total_pages || 0));
                    return `
                        <div class="cast-fade signage-video-stage" style="background:#0f172a;display:flex;align-items:center;justify-content:center;">
                            <canvas id="castSignagePdfCanvas" data-pdf-url="${esc(pdfUrl)}" style="max-width:100%;max-height:100%;width:${dFit === 'cover' ? '100%' : 'auto'};height:${dFit === 'cover' ? '100%' : 'auto'};object-fit:${dFit};display:block;background:#ffffff;box-shadow:0 24px 60px -18px rgba(0,0,0,0.65);"></canvas>
                            <div id="castDocPagePill" style="position:absolute;left:22px;top:18px;z-index:8;padding:6px 13px;border-radius:999px;background:rgba(15,23,42,0.72);backdrop-filter:blur(10px);color:#f8fafc;font-size:12px;font-weight:700;border:1px solid rgba(255,255,255,0.16);font-family:'Outfit','Prompt',sans-serif;">
                                หน้า ${pageNow}${totalNow > 0 ? ' / ' + totalNow : ''}
                            </div>
                            ${overlayDocHtml}
                        </div>
                    `;
                }

                if (dSrc === 'pptx') {
                    const pptUrl = resolveSignageImageUrl(sg.doc_url);
                    if (!pptUrl || !/\.pptx$/i.test(pptUrl)) {
                        return `
                            <div class="cast-fade signage-stage signage-theme-${style}">
                                <div class="signage-top-bar"></div>
                                <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:92px;margin-bottom:18px;">
                                <div class="font-heading" style="font-size:26px;font-weight:800;color:var(--sg-title);margin-bottom:8px;">ยังไม่ได้เลือกไฟล์ PowerPoint (.pptx)</div>
                                <div style="font-size:14.5px;color:var(--sg-sub);max-width:560px;text-align:center;">
                                    อัปโหลดไฟล์ <strong>.pptx</strong> ใน <strong>Admin Cast Studio</strong> เพื่อฉายผ่าน Office Web Viewer หรือบันทึกเป็น PDF เพื่อคุมเปลี่ยนหน้าสดได้ทันที
                                </div>
                            </div>
                        `;
                    }
                    const absUrl = /^https?:\/\//i.test(pptUrl) ? pptUrl : (window.location.origin + (pptUrl.startsWith('/') ? pptUrl : ('/' + pptUrl)));
                    const viewerUrl = 'https://view.officeapps.live.com/op/embed.aspx?src=' + encodeURIComponent(absUrl);
                    return `
                        <div class="cast-fade signage-video-stage" style="background:#0f172a;">
                            <iframe id="castSignageOfficeFrame" src="${esc(viewerUrl)}" title="DIGIT Cast PowerPoint" allowfullscreen style="width:100%;height:100%;border:0;display:block;background:#ffffff;"></iframe>
                            ${overlayDocHtml}
                        </div>
                    `;
                }

                if (dSrc === 'deck') {
                    const deck = Array.isArray(sg.deck_images) ? sg.deck_images : [];
                    if (deck.length === 0) {
                        return `
                            <div class="cast-fade signage-stage signage-theme-${style}">
                                <div class="signage-top-bar"></div>
                                <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:92px;margin-bottom:18px;">
                                <div class="font-heading" style="font-size:26px;font-weight:800;color:var(--sg-title);margin-bottom:8px;">ยังไม่ได้เพิ่มรูปในชุดสไลด์</div>
                                <div style="font-size:14.5px;color:var(--sg-sub);max-width:540px;text-align:center;">
                                    เลือกรูปสไลด์หลายภาพพร้อมกันใน <strong>Admin Cast Studio</strong> เพื่อฉายและสั่งเปลี่ยนหน้าสดขึ้นจอทีวีได้ทันที
                                </div>
                            </div>
                        `;
                    }
                    const idx = Math.max(0, Math.min(deck.length - 1, (Number(sg.doc_page || 1) - 1)));
                    const imgUrl = resolveSignageImageUrl(deck[idx]);
                    return `
                        <div class="cast-fade signage-poster-stage fit-${dFit}" style="background:#0f172a;">
                            <img id="castSignageDeckImg" src="${esc(imgUrl)}" alt="Slide ${idx + 1}" style="width:100%;height:100%;object-fit:${dFit};display:block;transition:opacity 0.2s ease;">
                            <div id="castDocPagePill" style="position:absolute;left:22px;top:18px;z-index:8;padding:6px 13px;border-radius:999px;background:rgba(15,23,42,0.72);backdrop-filter:blur(10px);color:#f8fafc;font-size:12px;font-weight:700;border:1px solid rgba(255,255,255,0.16);font-family:'Outfit','Prompt',sans-serif;">
                                สไลด์ ${idx + 1} / ${deck.length}
                            </div>
                            ${overlayDocHtml}
                        </div>
                    `;
                }

                // Online Embed (Google Slides / Canva / OneDrive)
                const embUrl = String(sg.doc_embed_url || '').trim();
                const embOk = /^https:\/\/(docs\.google\.com|www\.canva\.com|canva\.com|view\.officeapps\.live\.com|onedrive\.live\.com)\//i.test(embUrl);
                if (!embOk) {
                    return `
                        <div class="cast-fade signage-stage signage-theme-${style}">
                            <div class="signage-top-bar"></div>
                            <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:92px;margin-bottom:18px;">
                            <div class="font-heading" style="font-size:26px;font-weight:800;color:var(--sg-title);margin-bottom:8px;">ยังไม่ได้วางลิงก์นำเสนอออนไลน์</div>
                            <div style="font-size:14.5px;color:var(--sg-sub);max-width:540px;text-align:center;">
                                วางลิงก์แชร์จาก <strong>Google Slides</strong>, <strong>Canva</strong> หรือ <strong>OneDrive</strong> ใน <strong>Admin Cast Studio</strong> เพื่อฉายเต็มจอทันที
                            </div>
                        </div>
                    `;
                }
                return `
                    <div class="cast-fade signage-video-stage" style="background:#0f172a;">
                        <iframe id="castSignageEmbedFrame" src="${esc(embUrl)}" title="DIGIT Cast Presentation" allowfullscreen style="width:100%;height:100%;border:0;display:block;background:#000;"></iframe>
                        ${overlayDocHtml}
                    </div>
                `;
            }

            if (mode === 'video') {
                const vSource = sg.video_source === 'youtube' ? 'youtube' : 'upload';
                const vFit = sg.video_fit === 'contain' ? 'contain' : 'cover';
                const vLoop = sg.video_loop !== false;
                const vMuted = IS_PREVIEW ? true : (sg.video_muted !== false);
                const vPaused = Boolean(sg.video_paused);
                const ytId = /^[a-zA-Z0-9_-]{11}$/.test(String(sg.youtube_id || '').trim()) ? String(sg.youtube_id).trim() : '';
                const vUrl = vSource === 'upload' ? resolveSignageImageUrl(sg.video_url) : '';

                if ((vSource === 'upload' && !vUrl) || (vSource === 'youtube' && !ytId)) {
                    return `
                        <div class="cast-fade signage-stage signage-theme-${style}">
                            <div class="signage-top-bar"></div>
                            <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:92px;margin-bottom:18px;">
                            <div class="font-heading" style="font-size:26px;font-weight:800;color:var(--sg-title);margin-bottom:8px;">ยังไม่ได้เลือกวิดีโอสำหรับฉายขึ้นจอ</div>
                            <div style="font-size:14.5px;color:var(--sg-sub);max-width:540px;text-align:center;">
                                อัปโหลดไฟล์วิดีโอ (MP4 / WebM ไม่เกิน 150 MB) หรือวางลิงก์ YouTube จากหน้าควบคุม <strong>Admin Cast Studio</strong> เพื่อฉายเต็มจอทันที
                            </div>
                        </div>
                    `;
                }

                const overlayHtml = `
                    <div id="castVideoFooterWrap" style="display:${sg.footer_note ? 'block' : 'none'};position:absolute;left:24px;right:${hasQr ? '310px' : '24px'};bottom:22px;z-index:8;padding:12px 20px;border-radius:16px;background:rgba(15,23,42,0.78);backdrop-filter:blur(12px);color:#ffffff;font-size:clamp(0.95rem,1.4vw,1.25rem);font-weight:600;border:1px solid rgba(255,255,255,0.18);box-shadow:0 12px 30px -10px rgba(0,0,0,0.48);">
                        <span id="castVideoFooterText">${esc(sg.footer_note || '')}</span>
                    </div>
                    <div id="castVideoQrWrap" style="display:${hasQr ? 'block' : 'none'};position:absolute;right:24px;bottom:22px;z-index:9;padding:16px;border-radius:22px;background:#ffffff;box-shadow:0 20px 48px -12px rgba(0,0,0,0.52);border:1px solid #e2e8f0;text-align:center;max-width:290px;">
                        <div id="castSignageQr" style="width:clamp(185px,24vh,250px);height:clamp(185px,24vh,250px);margin:0 auto;display:flex;align-items:center;justify-content:center;"></div>
                        <div id="castVideoQrLabel" style="font-size:13px;font-weight:800;color:#0f172a;margin-top:8px;line-height:1.35;">${esc(sg.qr_label || 'สแกน QR Code')}</div>
                    </div>
                `;

                if (vSource === 'youtube') {
                    const ytParams = new URLSearchParams({
                        autoplay: vPaused ? '0' : '1',
                        mute: vMuted ? '1' : '0',
                        loop: vLoop ? '1' : '0',
                        playlist: ytId,
                        controls: '0',
                        modestbranding: '1',
                        rel: '0',
                        playsinline: '1',
                        iv_load_policy: '3'
                    });
                    const embedUrl = 'https://www.youtube-nocookie.com/embed/' + encodeURIComponent(ytId) + '?' + ytParams.toString();
                    return `
                        <div class="cast-fade signage-video-stage">
                            <iframe id="castSignageYoutube" src="${esc(embedUrl)}" title="DIGIT Cast Video" allow="autoplay; encrypted-media; picture-in-picture; fullscreen" allowfullscreen style="width:100%;height:100%;border:0;display:block;background:#000;"></iframe>
                            ${overlayHtml}
                        </div>
                    `;
                }

                return `
                    <div class="cast-fade signage-video-stage">
                        <video id="castSignageVideo" data-video-src="${esc(vUrl)}" src="${esc(vUrl)}" autoplay playsinline ${vMuted ? 'muted' : ''} ${vLoop ? 'loop' : ''} preload="auto" style="width:100%;height:100%;object-fit:${vFit};display:block;background:#000;"></video>
                        <button type="button" id="castVideoUnmutePill" class="signage-unmute-pill" onclick="unmuteSignageVideoFromGesture()">
                            <i class="ph-bold ph-speaker-high" style="font-size:17px;color:#fb923c;"></i>
                            <span>คลิกเพื่อเปิดเสียงวิดีโอ</span>
                        </button>
                        ${overlayHtml}
                    </div>
                `;
            }

            if (mode === 'poster') {
                const imgUrl = resolveSignageImageUrl(sg.image_url);
                const fit = sg.image_fit === 'cover' ? 'cover' : 'contain';
                if (!imgUrl) {
                    return `
                        <div class="cast-fade signage-stage signage-theme-${style}">
                            <div class="signage-top-bar"></div>
                            <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:92px;margin-bottom:18px;">
                            <div class="font-heading" style="font-size:26px;font-weight:800;color:var(--sg-title);margin-bottom:8px;">ยังไม่ได้เลือกรูปป้ายงาน / โปสเตอร์</div>
                            <div style="font-size:14.5px;color:var(--sg-sub);max-width:520px;text-align:center;">
                                อัปโหลดรูปภาพป้ายงาน (JPG / PNG / WebP ขนาดแนะนำ 1920×1080) จากหน้าควบคุม <strong>Admin Cast Studio</strong> เพื่อแสดงผลเต็มจอทันที
                            </div>
                        </div>
                    `;
                }
                return `
                    <div class="cast-fade signage-poster-stage fit-${fit}">
                        <img src="${esc(imgUrl)}" alt="${esc(sg.headline || 'Event Poster')}" style="width:100%;height:100%;object-fit:${fit};display:block;">
                        ${sg.footer_note ? `
                        <div style="position:absolute;left:24px;right:${hasQr ? '310px' : '24px'};bottom:22px;padding:12px 20px;border-radius:16px;background:rgba(15,23,42,0.76);backdrop-filter:blur(12px);color:#ffffff;font-size:clamp(0.95rem,1.4vw,1.25rem);font-weight:600;border:1px solid rgba(255,255,255,0.16);box-shadow:0 12px 30px -10px rgba(0,0,0,0.45);">
                            ${esc(sg.footer_note)}
                        </div>` : ''}
                        ${hasQr ? `
                        <div style="position:absolute;right:24px;bottom:22px;padding:16px;border-radius:22px;background:#ffffff;box-shadow:0 20px 48px -12px rgba(0,0,0,0.52);border:1px solid #e2e8f0;text-align:center;max-width:290px;">
                            <div id="castSignageQr" style="width:clamp(185px,24vh,250px);height:clamp(185px,24vh,250px);margin:0 auto;display:flex;align-items:center;justify-content:center;"></div>
                            <div style="font-size:13px;font-weight:800;color:#0f172a;margin-top:8px;line-height:1.35;">${esc(sg.qr_label || 'สแกน QR Code')}</div>
                        </div>` : ''}
                    </div>
                `;
            }

            if (mode === 'countdown') {
                const st = formatCountdownParts(sg.countdown_target_ts, sg.countdown_minutes);
                return `
                    <div class="cast-fade signage-stage signage-theme-${style}">
                        <div class="signage-top-bar"></div>
                        ${style === 'gala' ? '<div class="signage-gala-frame"></div>' : ''}
                        <div style="position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;text-align:center;gap:14px;width:100%;max-width:960px;">
                            <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:clamp(76px,10.5vh,108px);margin-bottom:4px;">
                            ${sg.tag ? `
                            <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 18px;border-radius:999px;background:var(--sg-pill-bg);border:1px solid var(--sg-pill-border);color:var(--sg-accent);font-size:13px;font-weight:800;letter-spacing:0.12em;">
                                <i class="ph-fill ph-timer"></i>
                                <span>${esc(sg.tag)}</span>
                            </div>` : ''}
                            <h2 class="font-heading" style="margin:0;font-size:clamp(1.7rem,3.1vw,3rem);font-weight:800;line-height:1.22;color:var(--sg-title);text-wrap:balance;">
                                ${formatCoverTitleHtml(sg.headline || 'พักรับประทานอาหารว่าง')}
                            </h2>
                            <div style="margin:6px 0;padding:18px 36px;border-radius:26px;background:var(--sg-chip-bg);border:1.5px solid var(--sg-chip-border);box-shadow:0 18px 42px -18px rgba(15,23,42,0.18);min-width:min(460px,90vw);">
                                <div id="castCountdownClock" class="signage-countdown-digits">${esc(st.text)}</div>
                                <div style="width:100%;height:8px;border-radius:999px;background:rgba(148,163,184,0.22);overflow:hidden;margin-top:14px;">
                                    <div id="castCountdownBar" style="height:100%;width:${st.progressPct.toFixed(1)}%;background:var(--sg-bar);border-radius:999px;transition:width 0.3s linear;"></div>
                                </div>
                                <div id="castCountdownStatus" style="display:${(st.done || st.idle) ? 'inline-flex' : 'none'};align-items:center;gap:6px;margin-top:10px;padding:4px 12px;border-radius:999px;background:var(--sg-pill-bg);color:var(--sg-accent);font-size:12.5px;font-weight:700;">
                                    ${st.done ? 'ได้เวลาเริ่มกิจกรรมแล้ว!' : 'พร้อมเริ่มนับถอยหลัง (กดเริ่มจากหน้าควบคุม)'}
                                </div>
                            </div>
                            ${sg.subheadline ? `<p style="margin:0;font-size:clamp(0.98rem,1.4vw,1.3rem);color:var(--sg-sub);max-width:760px;line-height:1.5;">${esc(sg.subheadline)}</p>` : ''}
                            ${(sg.date_text || sg.venue_text) ? `
                            <div style="display:flex;flex-wrap:wrap;justify-content:center;gap:10px;margin-top:4px;">
                                ${sg.date_text ? `<span style="display:inline-flex;align-items:center;gap:7px;padding:7px 16px;border-radius:999px;background:var(--sg-chip-bg);border:1px solid var(--sg-chip-border);color:var(--sg-title);font-size:13.5px;font-weight:600;"><i class="ph-bold ph-calendar-blank" style="color:var(--sg-accent);"></i>${esc(sg.date_text)}</span>` : ''}
                                ${sg.venue_text ? `<span style="display:inline-flex;align-items:center;gap:7px;padding:7px 16px;border-radius:999px;background:var(--sg-chip-bg);border:1px solid var(--sg-chip-border);color:var(--sg-title);font-size:13.5px;font-weight:600;"><i class="ph-bold ph-map-pin" style="color:var(--sg-accent);"></i>${esc(sg.venue_text)}</span>` : ''}
                            </div>` : ''}
                        </div>
                    </div>
                `;
            }

            // Default: mode === 'text' (Executive / Ceremonial Event Backdrop)
            const metaChipsHtml = (sg.date_text || sg.venue_text) ? `
                <div style="display:flex;flex-wrap:wrap;justify-content:${hasQr ? 'flex-start' : 'center'};gap:10px;margin-top:6px;">
                    ${sg.date_text ? `<span style="display:inline-flex;align-items:center;gap:8px;padding:8px 18px;border-radius:999px;background:var(--sg-chip-bg);border:1px solid var(--sg-chip-border);color:var(--sg-title);font-size:clamp(0.85rem,1.15vw,1.02rem);font-weight:600;"><i class="ph-bold ph-calendar-blank" style="color:var(--sg-accent);font-size:1.1em;"></i>${esc(sg.date_text)}</span>` : ''}
                    ${sg.venue_text ? `<span style="display:inline-flex;align-items:center;gap:8px;padding:8px 18px;border-radius:999px;background:var(--sg-chip-bg);border:1px solid var(--sg-chip-border);color:var(--sg-title);font-size:clamp(0.85rem,1.15vw,1.02rem);font-weight:600;"><i class="ph-bold ph-map-pin" style="color:var(--sg-accent);font-size:1.1em;"></i>${esc(sg.venue_text)}</span>` : ''}
                </div>
            ` : '';

            if (hasQr) {
                return `
                    <div class="cast-fade signage-stage signage-theme-${style}">
                        <div class="signage-top-bar"></div>
                        ${style === 'gala' ? '<div class="signage-gala-frame"></div>' : ''}
                        <div class="signage-split">
                            <div class="signage-split-left" style="display:flex;flex-direction:column;align-items:flex-start;text-align:left;gap:14px;min-width:0;">
                                <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:clamp(80px,11.5vh,118px);">
                                ${sg.tag ? `
                                <div style="display:inline-flex;align-items:center;gap:8px;padding:6px 16px;border-radius:999px;background:var(--sg-pill-bg);border:1px solid var(--sg-pill-border);color:var(--sg-accent);font-size:13px;font-weight:800;letter-spacing:0.12em;">
                                    <i class="ph-fill ph-sparkle"></i>
                                    <span>${esc(sg.tag)}</span>
                                </div>` : ''}
                                <h2 class="font-heading" style="margin:0;font-size:clamp(1.75rem,3vw,3.15rem);font-weight:800;line-height:1.22;color:var(--sg-title);text-wrap:balance;">
                                    ${formatCoverTitleHtml(sg.headline)}
                                </h2>
                                ${sg.subheadline ? `<p style="margin:0;font-size:clamp(0.98rem,1.35vw,1.32rem);color:var(--sg-sub);line-height:1.5;max-width:680px;">${esc(sg.subheadline)}</p>` : ''}
                                ${metaChipsHtml}
                                ${sg.footer_note ? `<div style="font-size:13px;color:var(--sg-muted);font-weight:500;margin-top:4px;">${esc(sg.footer_note)}</div>` : ''}
                            </div>
                            <div style="display:flex;flex-direction:column;align-items:center;justify-content:center;">
                                <div style="background:#ffffff;padding:clamp(20px,2.8vh,32px);border-radius:30px;box-shadow:0 28px 60px -18px rgba(15,23,42,0.36);border:1px solid #e2e8f0;text-align:center;">
                                    <div id="castSignageQr" class="signage-qr-box"></div>
                                    <div style="margin-top:14px;font-size:clamp(15px,2vh,20px);font-weight:800;color:#0f172a;max-width:440px;margin-left:auto;margin-right:auto;line-height:1.35;">${esc(sg.qr_label || 'สแกน QR Code')}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                `;
            }

            return `
                <div class="cast-fade signage-stage signage-theme-${style}">
                    <div class="signage-top-bar"></div>
                    ${style === 'gala' ? '<div class="signage-gala-frame"></div>' : ''}
                    <div style="position:relative;z-index:2;display:flex;flex-direction:column;align-items:center;text-align:center;gap:16px;width:100%;max-width:1080px;">
                        <img src="${esc(signageLogoUrl)}" alt="DIGIT.CRRU" class="cast-brand-logo signage-logo" style="height:clamp(92px,13vh,132px);margin-bottom:4px;">
                        ${sg.tag ? `
                        <div style="display:inline-flex;align-items:center;gap:8px;padding:7px 20px;border-radius:999px;background:var(--sg-pill-bg);border:1px solid var(--sg-pill-border);color:var(--sg-accent);font-size:13.5px;font-weight:800;letter-spacing:0.14em;">
                            <i class="ph-fill ph-sparkle"></i>
                            <span>${esc(sg.tag)}</span>
                        </div>` : ''}
                        <h2 class="font-heading" style="margin:0;font-size:clamp(1.9rem,3.6vw,3.75rem);font-weight:800;line-height:1.22;color:var(--sg-title);text-wrap:balance;max-width:1040px;">
                            ${formatCoverTitleHtml(sg.headline)}
                        </h2>
                        ${sg.subheadline ? `<p style="margin:0;font-size:clamp(1rem,1.45vw,1.42rem);color:var(--sg-sub);max-width:820px;line-height:1.52;font-weight:500;">${esc(sg.subheadline)}</p>` : ''}
                        ${metaChipsHtml}
                        ${sg.footer_note ? `<div style="margin-top:8px;padding-top:12px;border-top:1px solid var(--sg-chip-border);font-size:13.5px;color:var(--sg-muted);font-weight:500;min-width:260px;">${esc(sg.footer_note)}</div>` : ''}
                    </div>
                </div>
            `;
        }

        let lastRenderedSlideName = '';
        let lastRenderedFocusId = 0;
        let lastAppliedVideoRestartTs = 0;

        window.unmuteSignageVideoFromGesture = function () {
            const vid = document.getElementById('castSignageVideo');
            const pill = document.getElementById('castVideoUnmutePill');
            if (vid) {
                vid.muted = false;
                vid.play?.().catch(() => {});
            }
            if (pill) pill.classList.remove('is-visible');
        };

        function syncMountedSignageVideo(sg, isInitialMount = false) {
            const vid = document.getElementById('castSignageVideo');
            if (!vid || !sg) return;
            const pill = document.getElementById('castVideoUnmutePill');

            const wantFit = sg.video_fit === 'contain' ? 'contain' : 'cover';
            if (vid.style.objectFit !== wantFit) vid.style.objectFit = wantFit;
            vid.loop = (sg.video_loop !== false);

            const restartTs = Number(sg.video_restart_ts || 0);
            if (restartTs > 0 && restartTs !== lastAppliedVideoRestartTs) {
                lastAppliedVideoRestartTs = restartTs;
                if (!isInitialMount) {
                    try { vid.currentTime = 0; } catch (e) {}
                }
            }

            const wantMuted = IS_PREVIEW ? true : (sg.video_muted !== false);
            const wantPaused = Boolean(sg.video_paused);
            vid.muted = wantMuted;

            if (wantPaused) {
                try { vid.pause(); } catch (e) {}
                if (pill) pill.classList.remove('is-visible');
            } else {
                const playPromise = vid.play?.();
                if (playPromise && typeof playPromise.then === 'function') {
                    playPromise.then(() => {
                        if (pill) pill.classList.remove('is-visible');
                    }).catch(() => {
                        if (!wantMuted) {
                            // Autoplay with audio blocked before user gesture: play muted smoothly & show click-to-unmute pill
                            vid.muted = true;
                            vid.play?.().catch(() => {});
                            if (pill && !IS_PREVIEW && !IS_OBS_MODE) {
                                pill.classList.add('is-visible');
                            }
                        }
                    });
                }
            }

            // In-place overlay updates (zero video reload)
            const hasQr = Boolean(sg.show_qr && String(sg.qr_url || '').trim() !== '');
            const footWrap = document.getElementById('castVideoFooterWrap');
            const footText = document.getElementById('castVideoFooterText');
            const qrWrap = document.getElementById('castVideoQrWrap');
            const qrLbl = document.getElementById('castVideoQrLabel');
            if (footWrap && footText) {
                const fStr = String(sg.footer_note || '').trim();
                footWrap.style.display = fStr ? 'block' : 'none';
                footWrap.style.right = hasQr ? '310px' : '24px';
                if (footText.textContent !== fStr) footText.textContent = fStr;
            }
            if (qrWrap) {
                qrWrap.style.display = hasQr ? 'block' : 'none';
            }
            if (qrLbl) {
                const lStr = String(sg.qr_label || 'สแกน QR Code');
                if (qrLbl.textContent !== lStr) qrLbl.textContent = lStr;
            }
            if (hasQr) renderQrCodesIfNeeded();
        }

        function computeSlideDataFingerprint(activeSlide, d) {
            if (!d) return '';
            try {
                if (activeSlide === 'cover') {
                    return JSON.stringify({
                        s: d.overview ? [d.overview.total_students, d.overview.total_activities, d.overview.total_checkins] : null,
                        e: d.evaluations ? [d.evaluations.overall_mean, d.evaluations.overall_level] : null
                    });
                }
                if (activeSlide === 'overview') {
                    return JSON.stringify({
                        ov: d.overview || null,
                        e: d.evaluations ? [d.evaluations.overall_mean, d.evaluations.overall_sd, d.evaluations.overall_level, d.evaluations.total_evaluations, d.evaluations.project_reports_count] : null
                    });
                }
                if (activeSlide === 'activities') return JSON.stringify(d.evaluations || null);
                if (activeSlide === 'eligibility') return JSON.stringify(d.eligibility || null);
                if (activeSlide === 'alumni') return JSON.stringify(d.alumni || null);
                if (activeSlide === 'services') return JSON.stringify(d.services || null);
                if (activeSlide === 'live_board') {
                    const lb = d.live_board || {};
                    return JSON.stringify({
                        open: lb.open_activities || [],
                        recent: lb.recent_activities || [],
                        news: lb.latest_news || [],
                        focus: lb.focus_activity || null
                    });
                }
                if (activeSlide === 'event_signage') {
                    return JSON.stringify((currentState && currentState.signage) ? currentState.signage : null);
                }
            } catch (e) {}
            return '';
        }

        function renderQrCodesIfNeeded() {
            if (typeof QRCode === 'undefined') return;
            const signageQrEl = document.getElementById('castSignageQr');
            const sg = (currentState && currentState.signage) ? currentState.signage : null;
            if (signageQrEl && sg && sg.show_qr && sg.qr_url) {
                const targetUrl = String(sg.qr_url).trim();
                const qrSize = (sg.mode === 'poster' || sg.mode === 'video' || sg.mode === 'document') ? 260 : 460;
                if (signageQrEl.getAttribute('data-qr-url') !== targetUrl || signageQrEl.children.length === 0) {
                    signageQrEl.innerHTML = '';
                    signageQrEl.setAttribute('data-qr-url', targetUrl);
                    new QRCode(signageQrEl, {
                        text: targetUrl,
                        width: qrSize,
                        height: qrSize,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.H
                    });
                }
            }
            const focusEl = document.getElementById('castFocusQr');
            const focusAct = localFocusActivity || (currentData && currentData.live_board ? currentData.live_board.focus_activity : null);
            if (focusEl && focusAct) {
                const targetUrl = CHECKIN_BASE_URL + '?id=' + focusAct.id;
                if (focusEl.getAttribute('data-qr-url') !== targetUrl || focusEl.children.length === 0) {
                    focusEl.innerHTML = '';
                    focusEl.setAttribute('data-qr-url', targetUrl);
                    new QRCode(focusEl, {
                        text: targetUrl,
                        width: 244,
                        height: 244,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.H
                    });
                }
            }
            const homeEl = document.getElementById('castHomeQr');
            if (homeEl) {
                if (homeEl.getAttribute('data-qr-url') !== HOME_PUBLIC_URL || homeEl.children.length === 0) {
                    homeEl.innerHTML = '';
                    homeEl.setAttribute('data-qr-url', HOME_PUBLIC_URL);
                    new QRCode(homeEl, {
                        text: HOME_PUBLIC_URL,
                        width: 80,
                        height: 80,
                        colorDark: '#0f172a',
                        colorLight: '#ffffff',
                        correctLevel: QRCode.CorrectLevel.M
                    });
                }
            }
        }

        function renderCurrentSlide(force = false) {
            if (!currentData) return;
            applyThemeAndChrome();

            const syncMeta = document.getElementById('castSyncMeta');
            if (syncMeta && currentData.generated_at) {
                syncMeta.textContent = 'อัปเดต ' + currentData.generated_at.slice(11, 19);
            }

            const activeSlide = currentState.blackout ? 'cover' : (localSlideOverride || currentState.slide || 'overview');
            const activeFocus = localFocusActivity || (currentData.live_board ? currentData.live_board.focus_activity : null);
            const focusId = activeFocus ? Number(activeFocus.id || 0) : 0;

            // Zero-flicker in-place counter update when staying on the same Live QR activity
            if (!force && activeSlide === 'live_board' && lastRenderedSlideName === 'live_board' && focusId > 0 && focusId === lastRenderedFocusId) {
                const chkEl = document.getElementById('castFocusCheckinVal');
                const regEl = document.getElementById('castFocusRegVal');
                if (chkEl && regEl) {
                    const maxP = activeFocus.max_participants ? ` / ${fmtNum(activeFocus.max_participants)}` : '';
                    const nextChk = `${fmtNum(activeFocus.checkin_count)}<span style="font-size:16px;color:var(--text-muted);font-weight:600;">${maxP} คน</span>`;
                    const nextReg = `${fmtNum(activeFocus.reg_count)} <span style="font-size:16px;color:var(--text-muted);font-weight:600;">คน</span>`;
                    if (chkEl.innerHTML !== nextChk) chkEl.innerHTML = nextChk;
                    if (regEl.innerHTML !== nextReg) regEl.innerHTML = nextReg;
                    return;
                }
            }

            const dataSig = computeSlideDataFingerprint(activeSlide, currentData);
            const renderKey = [
                activeSlide,
                currentState.title,
                currentState.subtitle,
                currentState.year_filter,
                focusId,
                dataSig
            ].join('|');

            // Skip full DOM rebuild if actual slide content hasn't changed (prevents polling flicker!)
            if (!force && renderKey === lastRenderedSlideKey) return;

            // Zero-flicker in-place updates for Video, PDF, and Multi-Image Deck
            if (!force && activeSlide === 'event_signage' && lastRenderedSlideName === 'event_signage') {
                const sgNow = (currentState && currentState.signage) ? currentState.signage : {};
                if (sgNow.mode === 'video' && sgNow.video_source !== 'youtube') {
                    const targetVidUrl = resolveSignageImageUrl(sgNow.video_url);
                    const mountedVid = document.getElementById('castSignageVideo');
                    if (mountedVid && targetVidUrl && mountedVid.getAttribute('data-video-src') === targetVidUrl) {
                        lastRenderedSlideKey = renderKey;
                        syncMountedSignageVideo(sgNow, false);
                        return;
                    }
                }
                if (sgNow.mode === 'document' && sgNow.doc_source === 'pdf') {
                    const targetPdfUrl = resolveSignageImageUrl(sgNow.doc_url);
                    const mountedCanvas = document.getElementById('castSignagePdfCanvas');
                    if (mountedCanvas && targetPdfUrl && mountedCanvas.getAttribute('data-pdf-url') === targetPdfUrl) {
                        lastRenderedSlideKey = renderKey;
                        syncMountedSignageDocument(sgNow);
                        return;
                    }
                }
                if (sgNow.mode === 'document' && sgNow.doc_source === 'deck') {
                    const mountedDeckImg = document.getElementById('castSignageDeckImg');
                    const deckList = Array.isArray(sgNow.deck_images) ? sgNow.deck_images : [];
                    if (mountedDeckImg && deckList.length > 0) {
                        lastRenderedSlideKey = renderKey;
                        syncMountedSignageDocument(sgNow);
                        return;
                    }
                }
            }

            const isSlideSwitch = (activeSlide !== lastRenderedSlideName) || (activeSlide === 'live_board' && focusId !== lastRenderedFocusId);
            lastRenderedSlideKey = renderKey;
            lastRenderedSlideName = activeSlide;
            lastRenderedFocusId = focusId;

            const root = document.getElementById('castSlideRoot');
            if (!root) return;

            let html = '';
            if (activeSlide === 'cover') html = renderSlideCover(currentData);
            else if (activeSlide === 'activities') html = renderSlideActivities(currentData);
            else if (activeSlide === 'eligibility') html = renderSlideEligibility(currentData);
            else if (activeSlide === 'alumni') html = renderSlideAlumni(currentData);
            else if (activeSlide === 'services') html = renderSlideServices(currentData);
            else if (activeSlide === 'live_board') html = renderSlideLiveBoard(currentData);
            else if (activeSlide === 'event_signage') html = renderSlideEventSignage();
            else html = renderSlideOverview(currentData);

            // Only animate fade-in on actual slide transitions (never flash on silent data refresh)
            if (!isSlideSwitch) {
                html = html.replace('class="cast-fade"', 'class="cast-no-fade"');
            }

            root.innerHTML = html;
            renderQrCodesIfNeeded();
            if (activeSlide === 'event_signage' && currentState && currentState.signage && currentState.signage.mode === 'video') {
                syncMountedSignageVideo(currentState.signage, true);
            }
            if (activeSlide === 'event_signage' && currentState && currentState.signage && currentState.signage.mode === 'document') {
                syncMountedSignageDocument(currentState.signage);
            } else {
                stopDocAutoplayTimer();
            }
        }

        /* =====================================================================
         * Zero-Flicker PDF.js & Multi-Image Slide Deck Renderer + Auto-Play
         * ===================================================================== */
        if (window.pdfjsLib && window.pdfjsLib.GlobalWorkerOptions) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }
        let cachedPdfUrl = '';
        let cachedPdfDoc = null;
        let pdfRenderTask = null;
        let docAutoplayTimer = null;
        let docLocalPage = 1;

        function stopDocAutoplayTimer() {
            if (docAutoplayTimer) {
                clearInterval(docAutoplayTimer);
                docAutoplayTimer = null;
            }
        }

        function updateDocOverlaysInPlace(sg) {
            const hasQr = Boolean(sg && sg.show_qr && sg.qr_url && String(sg.qr_url).trim() !== '');
            const footWrap = document.getElementById('castDocFooterWrap');
            const footText = document.getElementById('castDocFooterText');
            if (footWrap && footText) {
                footText.textContent = sg.footer_note || '';
                footWrap.style.display = sg.footer_note ? 'block' : 'none';
                footWrap.style.right = hasQr ? '310px' : '24px';
            }
            const qrWrap = document.getElementById('castDocQrWrap');
            const qrLbl = document.getElementById('castDocQrLabel');
            if (qrWrap) qrWrap.style.display = hasQr ? 'block' : 'none';
            if (qrLbl) qrLbl.textContent = sg.qr_label || 'สแกน QR Code';
            if (hasQr) renderQrCodesIfNeeded();
        }

        async function renderPdfPageOnCanvas(pdfUrl, pageNum, fitMode) {
            const canvas = document.getElementById('castSignagePdfCanvas');
            if (!canvas || !window.pdfjsLib || !pdfUrl) return;
            try {
                if (cachedPdfUrl !== pdfUrl || !cachedPdfDoc) {
                    if (cachedPdfDoc) { try { cachedPdfDoc.destroy(); } catch (e) {} }
                    cachedPdfUrl = pdfUrl;
                    cachedPdfDoc = await window.pdfjsLib.getDocument(pdfUrl).promise;
                }
                const total = cachedPdfDoc.numPages || 1;
                const safePage = Math.max(1, Math.min(total, Number(pageNum || 1)));
                docLocalPage = safePage;
                const page = await cachedPdfDoc.getPage(safePage);

                const parent = canvas.parentElement;
                const boxW = (parent && parent.clientWidth > 100) ? parent.clientWidth : window.innerWidth;
                const boxH = (parent && parent.clientHeight > 100) ? parent.clientHeight : window.innerHeight;
                const baseVp = page.getViewport({ scale: 1 });
                const scaleX = boxW / Math.max(1, baseVp.width);
                const scaleY = boxH / Math.max(1, baseVp.height);
                const cssScale = (fitMode === 'cover') ? Math.max(scaleX, scaleY) : Math.min(scaleX, scaleY);
                const dpr = Math.min(2, window.devicePixelRatio || 1);
                const viewport = page.getViewport({ scale: Math.max(0.25, cssScale * dpr) });

                if (pdfRenderTask) {
                    try { pdfRenderTask.cancel(); } catch (e) {}
                }
                canvas.width = Math.round(viewport.width);
                canvas.height = Math.round(viewport.height);
                canvas.style.width = Math.round(viewport.width / dpr) + 'px';
                canvas.style.height = Math.round(viewport.height / dpr) + 'px';
                canvas.style.objectFit = fitMode === 'cover' ? 'cover' : 'contain';

                const ctx = canvas.getContext('2d', { alpha: false });
                pdfRenderTask = page.render({ canvasContext: ctx, viewport });
                await pdfRenderTask.promise;
                pdfRenderTask = null;

                const pill = document.getElementById('castDocPagePill');
                if (pill) pill.textContent = `หน้า ${safePage} / ${total}`;
            } catch (err) {
                if (err && err.name === 'RenderingCancelledException') return;
            }
        }

        function syncMountedSignageDocument(sg) {
            if (!sg || sg.mode !== 'document') {
                stopDocAutoplayTimer();
                return;
            }
            updateDocOverlaysInPlace(sg);
            const dSrc = sg.doc_source || 'pdf';
            const dFit = sg.doc_fit === 'cover' ? 'cover' : 'contain';
            const targetPage = Math.max(1, Number(sg.doc_page || 1));
            docLocalPage = targetPage;

            if (dSrc === 'pdf') {
                const pdfUrl = resolveSignageImageUrl(sg.doc_url);
                renderPdfPageOnCanvas(pdfUrl, targetPage, dFit);
                stopDocAutoplayTimer();
                if (sg.doc_autoplay && !IS_PREVIEW) {
                    const sec = Math.max(3, Math.min(120, Number(sg.doc_interval || 10)));
                    docAutoplayTimer = setInterval(() => {
                        if (!cachedPdfDoc || !document.getElementById('castSignagePdfCanvas')) {
                            stopDocAutoplayTimer();
                            return;
                        }
                        const tot = cachedPdfDoc.numPages || 1;
                        if (tot <= 1) return;
                        const nextP = (docLocalPage >= tot) ? 1 : (docLocalPage + 1);
                        renderPdfPageOnCanvas(pdfUrl, nextP, dFit);
                    }, sec * 1000);
                }
            } else if (dSrc === 'deck') {
                const deck = Array.isArray(sg.deck_images) ? sg.deck_images : [];
                const applyDeckPage = (p) => {
                    const imgEl = document.getElementById('castSignageDeckImg');
                    const pill = document.getElementById('castDocPagePill');
                    if (!imgEl || deck.length === 0) return;
                    const safeP = Math.max(1, Math.min(deck.length, p));
                    docLocalPage = safeP;
                    const nextUrl = resolveSignageImageUrl(deck[safeP - 1]);
                    if (imgEl.getAttribute('src') !== nextUrl) {
                        imgEl.setAttribute('src', nextUrl);
                    }
                    imgEl.style.objectFit = dFit;
                    if (pill) pill.textContent = `สไลด์ ${safeP} / ${deck.length}`;
                };
                applyDeckPage(targetPage);
                stopDocAutoplayTimer();
                if (sg.doc_autoplay && deck.length > 1 && !IS_PREVIEW) {
                    const sec = Math.max(3, Math.min(120, Number(sg.doc_interval || 10)));
                    docAutoplayTimer = setInterval(() => {
                        if (!document.getElementById('castSignageDeckImg')) {
                            stopDocAutoplayTimer();
                            return;
                        }
                        const nextP = (docLocalPage >= deck.length) ? 1 : (docLocalPage + 1);
                        applyDeckPage(nextP);
                    }, sec * 1000);
                }
            } else {
                stopDocAutoplayTimer();
            }
        }

        /* =====================================================================
         * Interactive Executive Drill-Down Modal (Zero-PII)
         * ===================================================================== */
        const TOPIC_BADGES = {
            students: 'โครงสร้างนักศึกษา',
            major: 'เจาะลึกสาขาวิชา',
            activities: 'โครงการและกิจกรรม',
            activity: 'รายละเอียดกิจกรรม',
            evaluations: 'วิเคราะห์ผลประเมิน',
            eligibility: 'สิทธิฝึกประสบการณ์วิชาชีพ',
            alumni: 'ศิษย์เก่า & การมีงานทำ',
            internships: 'แหล่งฝึกงาน & ตำแหน่งงาน',
            employer_surveys: 'ความพึงพอใจนายจ้าง',
            transcripts: 'Transcript PDF (90 วัน)',
            grievances: 'รับฟังเสียงนักศึกษา',
            feedback: 'ความพึงพอใจระบบ',
            news_list: 'ข่าวสาร & เสื้อคณะ',
            news: 'ข่าวประชาสัมพันธ์',
            security_pdpa: 'ความปลอดภัย & PDPA'
        };

        function buildMiniBarList(rows, labelField, countField, color, clickTopic) {
            if (!Array.isArray(rows) || rows.length === 0) {
                return '<div style="color:var(--text-muted);font-size:13px;padding:10px 0;">ยังไม่มีข้อมูลในหมวดนี้</div>';
            }
            const maxVal = Math.max(1, ...rows.map(r => Number(r[countField] || 0)));
            return rows.map((r) => {
                const label = r[labelField] || '-';
                const cnt = Number(r[countField] || 0);
                const pct = Math.max(4, Math.round((cnt / maxVal) * 100));
                const extraPct = (r.percent !== undefined) ? ` (${r.percent}%)` : '';
                const clickAttrs = clickTopic ? `class="cast-row-click" data-cast-topic="${clickTopic}" data-cast-key="${esc(label)}"` : '';
                return `
                    <div ${clickAttrs} style="padding:5px 8px;border-radius:10px;">
                        <div style="display:flex;justify-content:space-between;gap:10px;font-size:13px;margin-bottom:4px;">
                            <span style="color:var(--text-secondary);font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(label)}</span>
                            <span class="font-outfit" style="font-weight:800;flex-shrink:0;">${fmtNum(cnt)}<span style="font-size:11px;color:var(--text-muted);font-weight:500;">${esc(extraPct)}${clickTopic ? ' ↗' : ''}</span></span>
                        </div>
                        <div class="bar-track" style="height:7px;"><div class="bar-fill" style="width:${pct}%;background:${color};"></div></div>
                    </div>
                `;
            }).join('');
        }

        function grievanceToneStyle(tone) {
            if (tone === 'emerald') return 'background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);';
            if (tone === 'amber') return 'background:var(--pill-amber-bg);color:var(--accent-amber);border:1px solid var(--pill-amber-border);';
            if (tone === 'blue') return 'background:var(--pill-blue-bg);color:var(--accent-blue);border:1px solid var(--pill-blue-border);';
            if (tone === 'indigo') return 'background:var(--pill-indigo-bg);color:var(--accent-indigo);border:1px solid var(--pill-indigo-border);';
            if (tone === 'rose') return 'background:var(--pill-rose-bg);color:var(--accent-rose);border:1px solid var(--pill-rose-border);';
            return 'background:var(--item-bg);color:var(--text-muted);border:1px solid var(--item-border);';
        }

        function renderDetailContent(detail) {
            const t = detail.topic || '';

            if (t === 'students' || t === 'major') {
                const sm = detail.summary || {};
                const topActs = Array.isArray(detail.top_activities) ? detail.top_activities : [];
                return `
                    <div class="cast-grid-4" style="gap:12px;">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#6366f1,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">จำนวนนักศึกษา</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;margin-top:4px;">${fmtNum(sm.total)} <span style="font-size:13px;color:var(--text-muted);">คน</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#10b981,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">ยืนยัน PDPA แล้ว</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#10b981;margin-top:4px;">${sm.pdpa_rate || 0}%</div>
                            <div style="font-size:11px;color:var(--text-muted);">${fmtNum(sm.pdpa_accepted)} คน</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#06b6d4,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">จำนวนรุ่นรหัส</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#38bdf8;margin-top:4px;">${fmtNum(sm.cohort_count)} <span style="font-size:13px;color:var(--text-muted);">รุ่น</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#f59e0b,#fbbf24);">
                            <div style="font-size:12px;color:var(--text-muted);">สาขาวิชาที่แสดง</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#fbbf24;margin-top:4px;">${fmtNum(sm.major_count)} <span style="font-size:13px;color:var(--text-muted);">สาขา</span></div>
                        </div>
                    </div>

                    <div class="cast-grid-2-wide" style="gap:14px;">
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:15px;margin-bottom:10px;display:flex;justify-content:space-between;align-items:center;">
                                <span><i class="ph-bold ph-graduation-cap" style="color:#818cf8;margin-right:6px;"></i>${t === 'major' ? 'จำนวนแยกตามรุ่นรหัสนักศึกษา' : 'นักศึกษาแยกตามสาขาวิชา (คลิกสาขาเพื่อเจาะลึก)'}</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:4px;">
                                ${t === 'major'
                                    ? buildMiniBarList(detail.cohorts || [], 'cohort', 'count', 'linear-gradient(90deg,#6366f1,#38bdf8)', '')
                                    : buildMiniBarList(detail.majors || [], 'major', 'count', 'linear-gradient(90deg,#6366f1,#38bdf8)', 'major')}
                            </div>
                        </div>

                        <div style="display:flex;flex-direction:column;gap:14px;min-width:0;">
                            ${t !== 'major' ? `
                            <div class="cast-card" style="padding:16px 18px;">
                                <div style="font-weight:700;font-size:15px;margin-bottom:8px;"><i class="ph-bold ph-users" style="color:#38bdf8;margin-right:6px;"></i>แยกตามรุ่นรหัสนักศึกษา</div>
                                <div style="display:flex;flex-direction:column;gap:4px;">
                                    ${buildMiniBarList((detail.cohorts || []).slice(0, 7), 'cohort', 'count', '#06b6d4', '')}
                                </div>
                            </div>` : ''}
                            <div class="cast-card" style="padding:16px 18px;">
                                <div style="font-weight:700;font-size:15px;margin-bottom:10px;"><i class="ph-bold ph-books" style="color:#10b981;margin-right:6px;"></i>ประเภทหลักสูตร & สัญชาติ</div>
                                <div style="display:flex;flex-wrap:wrap;gap:8px;margin-bottom:10px;">
                                    ${(detail.programs || []).map(p => `<span style="padding:5px 12px;border-radius:999px;background:rgba(99,102,241,0.14);border:1px solid rgba(99,102,241,0.3);font-size:12.5px;font-weight:600;">${esc(p.program)}: <strong>${fmtNum(p.count)}</strong> (${p.percent}%)</span>`).join('')}
                                </div>
                                <div style="display:flex;flex-wrap:wrap;gap:8px;">
                                    ${(detail.nationalities || []).map(n => `<span style="padding:5px 12px;border-radius:999px;background:rgba(16,185,129,0.14);border:1px solid rgba(16,185,129,0.3);font-size:12.5px;font-weight:600;">${esc(n.label)}: <strong>${fmtNum(n.count)}</strong> (${n.percent}%)</span>`).join('')}
                                </div>
                            </div>
                            ${t === 'major' && topActs.length > 0 ? `
                            <div class="cast-card" style="padding:16px 18px;">
                                <div style="font-weight:700;font-size:15px;margin-bottom:8px;"><i class="ph-bold ph-trophy" style="color:#f59e0b;margin-right:6px;"></i>กิจกรรมที่นักศึกษาสาขานี้เข้าร่วมสูงสุด</div>
                                <div style="display:flex;flex-direction:column;gap:6px;">
                                    ${topActs.map(a => `
                                        <div class="cast-row-click" data-cast-topic="activity" data-cast-key="${a.id}" style="display:flex;justify-content:space-between;align-items:center;gap:10px;padding:7px 10px;background:rgba(148,163,184,0.08);border:1px solid var(--surface-border);">
                                            <span style="font-size:13px;font-weight:500;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(a.title)}</span>
                                            <span class="font-outfit" style="font-weight:800;color:#38bdf8;flex-shrink:0;">${fmtNum(a.checkins)} คน ↗</span>
                                        </div>
                                    `).join('')}
                                </div>
                            </div>` : ''}
                        </div>
                    </div>
                `;
            }

            if (t === 'activities') {
                const sm = detail.summary || {};
                const curFilter = detail.filter || '';
                const items = Array.isArray(detail.items) ? detail.items : [];
                return `
                    <div class="cast-grid-4" style="gap:12px;">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#6366f1,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">จำนวนโครงการ</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;margin-top:3px;">${fmtNum(sm.total)}</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#10b981,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">ยอดเช็กชื่อรวม</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;color:#10b981;margin-top:3px;">${fmtNum(sm.checkins)}</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#06b6d4,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">ลงทะเบียนล่วงหน้า</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;color:#38bdf8;margin-top:3px;">${fmtNum(sm.registrations)}</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#f59e0b,#fbbf24);">
                            <div style="font-size:12px;color:var(--text-muted);">เปิดรับคนนอก / รายงานผล</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;color:#fbbf24;margin-top:3px;">${fmtNum(sm.external_allowed)} / ${fmtNum(sm.reports)}</div>
                        </div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                        <div style="display:flex;flex-wrap:wrap;gap:7px;">
                            <button type="button" class="cast-filter-btn ${curFilter === '' ? 'active' : ''}" onclick="openTopicDetail('activities', '', false)">ทั้งหมด</button>
                            <button type="button" class="cast-filter-btn ${curFilter === 'open' ? 'active' : ''}" onclick="openTopicDetail('activities', 'open', false)">กำลังเปิดรับ</button>
                            <button type="button" class="cast-filter-btn ${curFilter === 'external' ? 'active' : ''}" onclick="openTopicDetail('activities', 'external', false)">เปิดรับคนนอก</button>
                            <button type="button" class="cast-filter-btn ${curFilter === 'reports' ? 'active' : ''}" onclick="openTopicDetail('activities', 'reports', false)">มีรายงานผล</button>
                        </div>
                        <div style="width:min(280px,100%);">
                            <input type="text" class="cast-search-input" placeholder="ค้นหาชื่อกิจกรรมหรือสถานที่..." oninput="filterModalRows(this.value)">
                        </div>
                    </div>

                    <div class="cast-card cast-table-card">
                        <table class="cast-detail-table">
                            <thead>
                                <tr>
                                    <th>ชื่อโครงการ / กิจกรรม</th>
                                    <th>วันที่จัด</th>
                                    <th style="text-align:right;">เช็กชื่อ</th>
                                    <th style="text-align:right;">ลงทะเบียน</th>
                                    <th style="text-align:right;">ผลประเมิน</th>
                                    <th style="text-align:center;">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody id="castModalFilterBody">
                                ${items.length > 0 ? items.map(a => `
                                    <tr class="clickable-tr" data-cast-topic="activity" data-cast-key="${a.id}" data-search="${esc((a.title + ' ' + a.location).toLowerCase())}">
                                        <td>
                                            <div style="font-weight:600;color:var(--text-primary);">${esc(a.title)}</div>
                                            <div style="font-size:11.5px;color:var(--text-muted);margin-top:2px;">
                                                ${esc(a.location || '-')}
                                                ${a.allow_external ? ' • <span style="color:var(--accent-blue);font-weight:600;">เปิดรับคนนอก</span>' : ''}
                                                ${a.has_report ? ' • <span style="color:var(--accent-emerald);font-weight:600;">มีรายงานผล</span>' : ''}
                                            </div>
                                        </td>
                                        <td style="white-space:nowrap;font-size:12px;color:var(--text-secondary);">${esc(fmtThaiDateShort(a.date))}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:var(--accent-blue);">${fmtNum(a.checkins)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:700;color:var(--text-secondary);">${fmtNum(a.registrations)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:${a.mean_score > 0 ? 'var(--accent-emerald)' : 'var(--text-muted)'};">${a.mean_score > 0 ? a.mean_score.toFixed(2) : '-'}</td>
                                        <td style="text-align:center;white-space:nowrap;">
                                            <span style="display:inline-flex;align-items:center;white-space:nowrap;padding:3px 10px;border-radius:999px;font-size:11px;font-weight:700;${a.status === 'open' ? 'background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);' : 'background:var(--item-bg);color:var(--text-muted);border:1px solid var(--item-border);'}">
                                                ${a.status === 'open' ? 'เปิดรับ' : 'ปิดแล้ว'}
                                            </span>
                                        </td>
                                    </tr>
                                `).join('') : '<tr><td colspan="6" style="text-align:center;color:var(--text-muted);padding:24px;">ไม่พบรายการกิจกรรมในเงื่อนไขนี้</td></tr>'}
                            </tbody>
                        </table>
                    </div>
                `;
            }

            if (t === 'activity') {
                const a = detail.activity || {};
                const pt = detail.participation || {};
                const ev = detail.evaluation || {};
                const rep = detail.report || null;
                const qs = Array.isArray(ev.questions) ? ev.questions : [];
                const dateText = a.end_date && a.end_date !== '0000-00-00' && a.end_date !== a.date
                    ? `${fmtThaiDateShort(a.date)} – ${fmtThaiDateShort(a.end_date)}`
                    : fmtThaiDateShort(a.date);

                return `
                    <div style="display:flex;flex-wrap:wrap;gap:8px;align-items:center;">
                        <span style="padding:4px 11px;border-radius:999px;font-size:12px;font-weight:700;${a.status === 'open' ? 'background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);' : 'background:var(--item-bg);color:var(--text-secondary);border:1px solid var(--item-border);'}">
                            ${a.status === 'open' ? '🟢 กำลังเปิดดำเนินการ' : '⚪ สิ้นสุดกิจกรรมแล้ว'}
                        </span>
                        <span style="padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;background:var(--pill-indigo-bg);color:var(--accent-indigo);border:1px solid var(--pill-indigo-border);">
                            <i class="ph-bold ph-calendar-blank"></i> ${esc(dateText)}
                        </span>
                        <span style="padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;background:var(--pill-blue-bg);color:var(--accent-blue);border:1px solid var(--pill-blue-border);">
                            <i class="ph-bold ph-map-pin"></i> ${esc(a.location || 'มหาวิทยาลัยราชภัฏเชียงราย')}
                        </span>
                        ${a.hours > 0 ? `<span style="padding:4px 11px;border-radius:999px;font-size:12px;font-weight:600;background:var(--pill-amber-bg);color:var(--accent-amber);border:1px solid var(--pill-amber-border);">${a.hours} ชั่วโมง</span>` : ''}
                        ${a.allow_external ? `<span style="padding:4px 11px;border-radius:999px;font-size:12px;background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);font-weight:700;">เปิดรับคนนอก / ต่างคณะ</span>` : ''}
                    </div>

                    <div class="cast-grid-4" style="gap:12px;">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">เช็กชื่อเข้าร่วมทั้งหมด</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:var(--accent-emerald);margin-top:3px;">${fmtNum(pt.checkins)}</div>
                            <div style="font-size:11px;color:var(--text-muted);">ในคณะ ${fmtNum(pt.internal)} • คนนอก ${fmtNum(pt.external)}</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#4f46e5,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">ลงทะเบียนล่วงหน้า</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:var(--accent-indigo);margin-top:3px;">${fmtNum(pt.registrations)}</div>
                            <div style="font-size:11px;color:var(--text-muted);">${a.max_participants ? ('จำกัด ' + fmtNum(a.max_participants) + ' คน') : 'ไม่จำกัดจำนวน'}</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#d97706,#fbbf24);">
                            <div style="font-size:12px;color:var(--text-muted);">ความพึงพอใจเฉลี่ย</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:var(--accent-amber);margin-top:3px;">${ev.mean > 0 ? ev.mean.toFixed(2) : '-'} <span style="font-size:13px;color:var(--text-muted);">/ 5.00</span></div>
                            <div style="font-size:11px;color:var(--text-muted);">ระดับ ${esc(ev.level || '-')} (SD ${Number(ev.sd || 0).toFixed(2)})</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#0284c7,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">ผู้ตอบแบบประเมิน</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:var(--accent-blue);margin-top:3px;">${fmtNum(ev.respondents)}</div>
                            <div style="font-size:11px;color:var(--text-muted);">ชุดข้อมูล</div>
                        </div>
                    </div>

                    <div class="cast-grid-2-modal">
                        <div style="display:flex;flex-direction:column;gap:14px;min-width:0;">
                            <div class="cast-card" style="padding:16px 18px;">
                                <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;"><i class="ph-bold ph-users-three" style="color:var(--accent-indigo);margin-right:6px;"></i>ผู้เข้าร่วมแยกตามสาขาวิชา</div>
                                ${buildMiniBarList(pt.majors || [], 'major', 'count', 'linear-gradient(90deg,#4f46e5,#0ea5e9)', '')}
                            </div>

                            ${rep ? `
                            <div class="cast-card" style="padding:16px 18px;">
                                <div style="font-weight:700;font-size:14.5px;margin-bottom:10px;"><i class="ph-bold ph-file-text" style="color:var(--accent-emerald);margin-right:6px;"></i>สรุปรายงานผลการดำเนินงานโครงการ ${rep.fiscal_year ? ('(ปีงบ ' + esc(rep.fiscal_year) + ')') : ''}</div>
                                <div class="cast-grid-3" style="gap:10px;font-size:12.5px;">
                                    <div style="padding:10px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);">
                                        <div style="color:var(--text-muted);font-size:11px;">เป้า / เข้าร่วมจริง</div>
                                        <div class="font-outfit" style="font-size:17px;font-weight:800;margin-top:2px;">${rep.kpi_target_attendees ?? '-'} / ${rep.kpi_actual_attendees ?? pt.checkins} คน</div>
                                    </div>
                                    <div style="padding:10px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);">
                                        <div style="color:var(--text-muted);font-size:11px;">เป้า / ผลความพึงพอใจ</div>
                                        <div class="font-outfit" style="font-size:17px;font-weight:800;margin-top:2px;">${rep.kpi_target_satisfaction ?? '-'} / ${rep.kpi_actual_satisfaction ?? (ev.mean || '-')}</div>
                                    </div>
                                    <div style="padding:10px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);">
                                        <div style="color:var(--text-muted);font-size:11px;">งบจัดสรร / ใช้จ่ายจริง</div>
                                        <div class="font-outfit" style="font-size:16px;font-weight:800;margin-top:2px;">${rep.budget_allocated !== null ? fmtNum(rep.budget_allocated) : '-'} / ${rep.budget_spent !== null ? fmtNum(rep.budget_spent) : '-'} ฿</div>
                                    </div>
                                </div>
                            </div>` : ''}
                        </div>

                        <div class="cast-card" style="padding:18px;display:flex;flex-direction:column;align-items:center;justify-content:center;text-align:center;gap:12px;">
                            <div style="background:#ffffff;padding:12px;border-radius:18px;border:1px solid #e2e8f0;box-shadow:0 8px 20px -10px rgba(15,23,42,0.12);">
                                <div id="castModalActivityQr" style="width:168px;height:168px;"></div>
                            </div>
                            <div style="font-size:13.5px;font-weight:700;">QR Code เช็กชื่อกิจกรรมนี้</div>
                            <button type="button" onclick="focusActivityOnLiveBoard(${a.id})" style="width:100%;padding:10px 14px;border:none;border-radius:12px;background:linear-gradient(135deg,#4f46e5,#2563eb);color:#fff;font-family:'Prompt',sans-serif;font-size:13px;font-weight:700;cursor:pointer;display:inline-flex;align-items:center;justify-content:center;gap:6px;box-shadow:0 8px 18px -6px rgba(79,70,229,0.5);">
                                <i class="ph-bold ph-screencast"></i> ฉาย QR ขึ้นจอใหญ่ (สไลด์ 7)
                            </button>
                        </div>
                    </div>

                    ${qs.length > 0 ? `
                    <div class="cast-card" style="padding:16px 18px;">
                        <div style="font-weight:700;font-size:14.5px;margin-bottom:10px;"><i class="ph-fill ph-star" style="color:var(--accent-amber);margin-right:6px;"></i>ผลคะแนนประเมินความพึงพอใจแยกรายข้อ (${qs.length} ข้อ)</div>
                        <div style="display:flex;flex-direction:column;gap:8px;">
                            ${qs.map((q, idx) => `
                                <div style="padding:9px 12px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);">
                                    <div style="display:flex;justify-content:space-between;align-items:center;gap:12px;margin-bottom:4px;">
                                        <div style="min-width:0;">
                                            <span style="font-size:10.5px;color:var(--accent-indigo);font-weight:700;">${esc(q.category)}</span>
                                            <div style="font-size:13px;font-weight:500;">${idx + 1}. ${esc(q.question)}</div>
                                        </div>
                                        <div style="text-align:right;flex-shrink:0;">
                                            <span class="font-outfit" style="font-size:17px;font-weight:900;color:var(--accent-emerald);">${Number(q.mean || 0).toFixed(2)}</span>
                                            <div style="font-size:10.5px;color:var(--text-muted);">SD ${Number(q.sd || 0).toFixed(2)} • ${esc(q.level)}</div>
                                        </div>
                                    </div>
                                    <div class="bar-track" style="height:6px;"><div class="bar-fill" style="width:${Math.min(100, (Number(q.mean || 0) / 5) * 100)}%;background:linear-gradient(90deg,#059669,#0ea5e9);"></div></div>
                                </div>
                            `).join('')}
                        </div>
                    </div>` : ''}
                `;
            }

            if (t === 'evaluations') {
                const sm = detail.summary || {};
                const dist = Array.isArray(detail.distribution) ? detail.distribution : [];
                const ranked = Array.isArray(detail.ranked_activities) ? detail.ranked_activities : [];
                const rep = detail.reports_summary || {};
                const meanPct = Math.min(100, (Number(sm.overall_mean || 0) / 5) * 100);

                return `
                    <div class="cast-grid-2-modal-rev">
                        <div class="cast-card cast-ring-card" style="padding:18px;">
                            ${buildRingSvg(meanPct, Number(sm.overall_mean || 0).toFixed(2), 'เต็ม 5.00', '#10b981', 120)}
                            <div>
                                <div style="font-size:11.5px;font-weight:700;color:#10b981;">ระดับความพึงพอใจรวม</div>
                                <div class="font-heading" style="font-size:22px;font-weight:800;margin:2px 0 8px;">${esc(sm.overall_level || '-')}</div>
                                <div style="font-size:12.5px;color:var(--text-secondary);">แบบประเมิน: <strong>${fmtNum(sm.total_evaluations)} ชุด</strong></div>
                                <div style="font-size:12.5px;color:var(--text-secondary);">คำตอบทั้งหมด: <strong>${fmtNum(sm.total_answers)} ข้อ</strong></div>
                                <div style="font-size:12.5px;color:var(--text-secondary);">SD รวม: <strong>${Number(sm.overall_sd || 0).toFixed(2)}</strong> • รายงานผล: <strong>${fmtNum(rep.count)} ฉบับ</strong></div>
                            </div>
                        </div>

                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;"><i class="ph-bold ph-chart-bar" style="color:#fbbf24;margin-right:6px;"></i>การกระจายตัวของระดับคะแนน (1–5)</div>
                            <div style="display:flex;flex-direction:column;gap:4px;">
                                ${buildMiniBarList(dist, 'label', 'count', 'linear-gradient(90deg,#f59e0b,#10b981)', '')}
                            </div>
                        </div>
                    </div>

                    <div class="cast-card cast-table-card">
                        <div style="padding:12px 16px;border-bottom:1px solid var(--surface-border);font-weight:700;font-size:14.5px;">
                            อันดับคะแนนความพึงพอใจรายกิจกรรม (คลิกเพื่อดูคะแนนแยกรายข้อ)
                        </div>
                        <table class="cast-detail-table">
                            <thead>
                                <tr>
                                    <th style="width:46px;">#</th>
                                    <th>ชื่อกิจกรรม</th>
                                    <th style="text-align:right;">ผู้ประเมิน</th>
                                    <th style="text-align:right;">คะแนนเฉลี่ย</th>
                                    <th style="text-align:right;">SD</th>
                                    <th>ระดับ</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${ranked.map((r, i) => `
                                    <tr class="clickable-tr" data-cast-topic="activity" data-cast-key="${r.id}">
                                        <td class="font-outfit" style="font-weight:800;color:var(--text-muted);">${i + 1}</td>
                                        <td style="font-weight:600;">${esc(r.title)}</td>
                                        <td class="font-outfit" style="text-align:right;white-space:nowrap;">${fmtNum(r.respondents)} คน</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:900;color:var(--accent-emerald);">${Number(r.mean || 0).toFixed(2)}</td>
                                        <td class="font-outfit" style="text-align:right;color:var(--text-muted);">${Number(r.sd || 0).toFixed(2)}</td>
                                        <td style="white-space:nowrap;"><span style="display:inline-flex;white-space:nowrap;padding:2px 9px;border-radius:999px;font-size:11px;font-weight:700;background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);">${esc(r.level)}</span></td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>
                `;
            }

            if (t === 'alumni') {
                const sm = detail.summary || {};
                const skills = Array.isArray(detail.skills) ? detail.skills : [];
                return `
                    <div class="cast-grid-4" style="gap:12px;">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#f97316,#fb923c);">
                            <div style="font-size:12px;color:var(--text-muted);">ศิษย์เก่าในกลุ่มที่เลือก</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;margin-top:3px;">${fmtNum(sm.total)} <span style="font-size:13px;color:var(--text-muted);">คน</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#10b981,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">อัตราการมีงานทำ</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#10b981;margin-top:3px;">${Number(sm.employment_rate || 0).toFixed(1)}%</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#6366f1,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">พร้อมเป็น Mentor / วิทยากร</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#818cf8;margin-top:3px;">${fmtNum(sm.mentors)} / ${fmtNum(sm.speakers)}</div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#06b6d4,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">แจ้งตำแหน่งงานว่าง</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#38bdf8;margin-top:3px;">${fmtNum(sm.vacancies)}</div>
                        </div>
                    </div>

                    <div class="cast-grid-2-even" style="gap:14px;">
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">สถานะการทำงาน</div>
                            ${buildMiniBarList(detail.statuses || [], 'label', 'count', '#10b981', '')}
                        </div>
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">แยกตามรุ่นปี / สาขา / จังหวัด</div>
                            ${buildMiniBarList([...(detail.by_major || []), ...(detail.by_year || [])], 'label', 'count', '#6366f1', '')}
                            ${(detail.by_province || []).length > 0 ? `<div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:6px;">${detail.by_province.map(p => `<span style="padding:4px 10px;border-radius:999px;background:rgba(56,189,248,0.14);font-size:12px;">${esc(p.label)} (${p.count})</span>`).join('')}</div>` : ''}
                        </div>
                    </div>

                    ${skills.length > 0 ? `
                    <div class="cast-card" style="padding:16px 18px;">
                        <div style="font-weight:700;font-size:14.5px;margin-bottom:10px;">ทักษะดิจิทัลของศิษย์เก่า (คลิกเพื่อกรองตามทักษะ)</div>
                        <div style="display:flex;flex-wrap:wrap;gap:8px;">
                            ${skills.map(s => `<span class="cast-row-click" data-cast-topic="alumni" data-cast-key="skill:${esc(s.skill)}" style="padding:5px 12px;border-radius:999px;background:rgba(99,102,241,0.16);border:1px solid rgba(99,102,241,0.35);font-size:12.5px;font-weight:600;">${esc(s.skill)} (${s.count})</span>`).join('')}
                        </div>
                    </div>` : ''}
                `;
            }

            if (t === 'internships') {
                const sm = detail.summary || {};
                const places = Array.isArray(detail.places) ? detail.places : [];
                const jobs = Array.isArray(detail.jobs) ? detail.jobs : [];
                return `
                    <div class="cast-grid-4" style="gap:12px;">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#06b6d4,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">แหล่งฝึกงานทั้งหมด</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#38bdf8;margin-top:3px;">${fmtNum(sm.total_places)} <span style="font-size:13px;color:var(--text-muted);">แห่ง</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#10b981,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">มีบันทึกข้อตกลง (MOU)</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#10b981;margin-top:3px;">${fmtNum(sm.mou_count)} <span style="font-size:13px;color:var(--text-muted);">แห่ง</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#6366f1,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">ยอดรับนักศึกษาฝึกงาน</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#818cf8;margin-top:3px;">${fmtNum(sm.total_student_slots)} <span style="font-size:13px;color:var(--text-muted);">คน</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#f59e0b,#fbbf24);">
                            <div style="font-size:12px;color:var(--text-muted);">ตำแหน่งงานเปิดรับ</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:#fbbf24;margin-top:3px;">${fmtNum(sm.active_jobs)} <span style="font-size:13px;color:var(--text-muted);">ตำแหน่ง</span></div>
                        </div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px;">
                        <div style="display:flex;flex-wrap:wrap;gap:6px;">
                            ${(detail.by_province || []).map(p => `<span style="padding:4px 10px;border-radius:999px;background:rgba(56,189,248,0.14);border:1px solid rgba(56,189,248,0.28);font-size:12px;font-weight:600;">${esc(p.label)}: ${p.count}</span>`).join('')}
                        </div>
                        <div style="width:min(280px,100%);">
                            <input type="text" class="cast-search-input" placeholder="ค้นหาชื่อหน่วยงาน / จังหวัด / สาขา..." oninput="filterModalRows(this.value)">
                        </div>
                    </div>

                    <div class="cast-card cast-table-card">
                        <table class="cast-detail-table">
                            <thead>
                                <tr>
                                    <th>ชื่อสถานประกอบการ / หน่วยงาน</th>
                                    <th>จังหวัด</th>
                                    <th>ประเภทธุรกิจ / สาขา</th>
                                    <th style="text-align:right;">รับ นศ.</th>
                                    <th style="text-align:center;">MOU</th>
                                </tr>
                            </thead>
                            <tbody id="castModalFilterBody">
                                ${places.map(p => `
                                    <tr data-search="${esc((p.company_name + ' ' + p.province + ' ' + p.business_type + ' ' + p.major).toLowerCase())}">
                                        <td style="font-weight:600;">${esc(p.company_name)}</td>
                                        <td style="white-space:nowrap;font-size:12.5px;color:var(--text-secondary);">${esc(p.province)}</td>
                                        <td style="font-size:12px;color:var(--text-muted);">${esc(p.business_type)}${p.major ? (' • ' + esc(p.major)) : ''}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:var(--accent-blue);">${fmtNum(p.student_count)}</td>
                                        <td style="text-align:center;white-space:nowrap;">${p.has_mou ? '<span style="display:inline-flex;white-space:nowrap;padding:2px 8px;border-radius:999px;font-size:11px;font-weight:700;background:var(--pill-emerald-bg);color:var(--accent-emerald);border:1px solid var(--pill-emerald-border);">MOU</span>' : '<span style="color:var(--text-muted);">-</span>'}</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>

                    ${jobs.length > 0 ? `
                    <div class="cast-card" style="padding:16px 18px;">
                        <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">ตำแหน่งงานที่เปิดรับสมัคร</div>
                        <div class="cast-grid-2-tight">
                            ${jobs.map(j => `
                                <div style="padding:12px;border-radius:12px;background:rgba(99,102,241,0.08);border:1px solid var(--surface-border);">
                                    <div style="font-weight:700;font-size:13.5px;">${esc(j.title)}</div>
                                    <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">${esc(j.company_name)} • ${esc(j.work_location || '-')}</div>
                                </div>
                            `).join('')}
                        </div>
                    </div>` : ''}
                `;
            }

            if (t === 'employer_surveys') {
                const sm = detail.summary || {};
                const pct = Math.min(100, (Number(sm.overall_mean || 0) / 5) * 100);
                return `
                    <div class="cast-grid-2-even" style="gap:14px;">
                        <div class="cast-card cast-ring-card" style="padding:18px;">
                            ${buildRingSvg(pct, Number(sm.overall_mean || 0).toFixed(2), 'เต็ม 5.00', '#8b5cf6', 120)}
                            <div>
                                <div style="font-size:11.5px;font-weight:700;color:#a78bfa;">ความพึงพอใจผู้ใช้บัณฑิต</div>
                                <div class="font-heading" style="font-size:21px;font-weight:800;margin:2px 0 6px;">ระดับ ${esc(sm.overall_level || '-')}</div>
                                <div style="font-size:12.5px;color:var(--text-muted);">จำนวนแบบประเมินนายจ้าง: <strong>${fmtNum(sm.total_surveys)} แห่ง</strong></div>
                            </div>
                        </div>
                        <div class="cast-grid-2-tight" style="gap:12px;">
                            <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#10b981,#34d399);">
                                <div style="font-size:12px;color:var(--text-muted);">ยินดีรับบัณฑิต DIGIT เข้าทำงานอีก</div>
                                <div class="font-outfit" style="font-size:32px;font-weight:900;color:#10b981;margin-top:6px;">${sm.hire_again_rate || 0}%</div>
                            </div>
                            <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#06b6d4,#38bdf8);">
                                <div style="font-size:12px;color:var(--text-muted);">สนใจรับนักศึกษาสหกิจศึกษา</div>
                                <div class="font-outfit" style="font-size:32px;font-weight:900;color:#38bdf8;margin-top:6px;">${sm.coop_interest_rate || 0}%</div>
                            </div>
                        </div>
                    </div>
                    <div class="cast-grid-2-even" style="gap:14px;">
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">แยกตามจังหวัดสถานประกอบการ</div>
                            ${buildMiniBarList(detail.by_province || [], 'label', 'count', '#8b5cf6', '')}
                        </div>
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">แยกตามสาขาวิชาของบัณฑิต</div>
                            ${buildMiniBarList(detail.by_major || [], 'label', 'count', '#06b6d4', '')}
                        </div>
                    </div>
                `;
            }

            if (t === 'transcripts') {
                const sm = detail.summary || {};
                return `
                    <div class="cast-grid-3">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#2563eb,#60a5fa);">
                            <div style="font-size:12px;color:var(--text-muted);">ออกหนังสือรับรองแล้วทั้งหมด</div>
                            <div class="font-outfit" style="font-size:30px;font-weight:900;margin-top:4px;">${fmtNum(sm.total_issued)} <span style="font-size:13px;color:var(--text-muted);">ฉบับ</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#10b981,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">ค่าเฉลี่ยกิจกรรมต่อฉบับ</div>
                            <div class="font-outfit" style="font-size:30px;font-weight:900;color:#10b981;margin-top:4px;">${sm.avg_activities || 0} <span style="font-size:13px;color:var(--text-muted);">กิจกรรม</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#f59e0b,#fbbf24);">
                            <div style="font-size:12px;color:var(--text-muted);">อายุการใช้งานเอกสาร</div>
                            <div class="font-outfit" style="font-size:30px;font-weight:900;color:#fbbf24;margin-top:4px;">${sm.validity_days || 90} <span style="font-size:13px;color:var(--text-muted);">วัน</span></div>
                        </div>
                    </div>
                    <div class="cast-grid-2-even" style="gap:14px;">
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">จำนวนการออกเอกสารแยกตามสาขาวิชา</div>
                            ${buildMiniBarList(detail.by_major || [], 'label', 'count', '#3b82f6', '')}
                        </div>
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">แยกตามปี พ.ศ. และช่องทางการออกเอกสาร</div>
                            ${buildMiniBarList([...(detail.by_year || []), ...(detail.by_role || [])], 'label', 'count', '#10b981', '')}
                        </div>
                    </div>
                `;
            }

            if (t === 'grievances') {
                const sm = detail.summary || {};
                const curFilter = String(detail.filter || '');
                const byCat = Array.isArray(detail.by_category) ? detail.by_category : [];
                const bySt = Array.isArray(detail.by_status) ? detail.by_status : [];
                const items = Array.isArray(detail.items) ? detail.items : [];
                const maxCat = Math.max(1, ...byCat.map(c => Number(c.count || 0)));

                const catBarsHtml = byCat.length > 0 ? byCat.map(c => {
                    const pct = Math.max(5, Math.round((Number(c.count || 0) / maxCat) * 100));
                    const isSelected = curFilter === ('cat:' + c.key);
                    return `
                        <div data-grievance-cat="${esc(c.key)}" onclick="openTopicDetail('grievances', 'cat:' + this.getAttribute('data-grievance-cat'), false)" title="คลิกเพื่อกรองรายการในหมวด ${esc(c.label)}" style="cursor:pointer;padding:6px 8px;border-radius:10px;transition:background 0.15s ease;${isSelected ? 'background:var(--pill-amber-bg);border:1px solid var(--pill-amber-border);' : 'border:1px solid transparent;'}">
                            <div style="display:flex;justify-content:space-between;gap:10px;font-size:13px;margin-bottom:4px;">
                                <span style="color:var(--text-primary);font-weight:${isSelected ? '700' : '500'};white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">${esc(c.label)}</span>
                                <span class="font-outfit" style="font-weight:800;flex-shrink:0;color:var(--text-primary);">${fmtNum(c.count)} <span style="font-size:11px;color:var(--text-muted);font-weight:500;">เรื่อง ↗</span></span>
                            </div>
                            <div class="bar-track" style="height:7px;"><div class="bar-fill" style="width:${pct}%;background:#f59e0b;"></div></div>
                        </div>
                    `;
                }).join('') : '<div style="color:var(--text-muted);font-size:13px;padding:10px 0;">ยังไม่มีข้อมูลหมวดหมู่เรื่องร้องเรียน</div>';

                const statusPillsHtml = bySt.length > 0 ? `
                    <div style="display:flex;flex-wrap:wrap;gap:6px;margin-top:8px;">
                        ${bySt.map(s => `
                            <span style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;${grievanceToneStyle(s.tone)}">
                                <span style="width:6px;height:6px;border-radius:999px;background:currentColor;"></span>
                                ${esc(s.label)}: ${fmtNum(s.count)}
                            </span>
                        `).join('')}
                    </div>
                ` : '';

                return `
                    <div class="cast-grid-2-modal-rev">
                        <div class="cast-card cast-ring-card" style="padding:18px;">
                            ${buildRingSvg(Number(sm.resolve_rate || 100), Number(sm.resolve_rate || 100).toFixed(0) + '%', 'ปิดเคสแล้ว', '#d97706', 118)}
                            <div style="min-width:0;flex:1;">
                                <div style="font-size:12px;color:var(--text-muted);font-weight:600;">เรื่องร้องเรียน/ข้อเสนอแนะทั้งหมด</div>
                                <div class="font-outfit" style="font-size:28px;font-weight:900;margin:2px 0;color:var(--text-primary);">${fmtNum(sm.total)} <span style="font-size:14px;color:var(--text-muted);font-weight:600;">เรื่อง</span></div>
                                <div style="font-size:12.5px;font-weight:600;color:var(--accent-emerald);">ดำเนินการเสร็จสิ้น ${fmtNum(sm.resolved)} • <span style="color:var(--accent-amber);">รอดำเนินการ ${fmtNum(sm.pending)}</span></div>
                                ${statusPillsHtml}
                            </div>
                        </div>
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px;margin-bottom:8px;">
                                <div style="font-weight:700;font-size:14.5px;color:var(--text-primary);">สถิติแยกตามหมวดหมู่</div>
                                <span style="font-size:11px;color:var(--text-muted);">คลิกหมวดเพื่อกรอง</span>
                            </div>
                            <div style="display:flex;flex-direction:column;gap:4px;">${catBarsHtml}</div>
                        </div>
                    </div>

                    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:10px;">
                        <div style="display:flex;flex-wrap:wrap;gap:7px;align-items:center;">
                            <button type="button" class="cast-filter-btn ${curFilter === '' ? 'active' : ''}" onclick="openTopicDetail('grievances', '', false)">ทั้งหมด (${fmtNum(sm.total)})</button>
                            <button type="button" class="cast-filter-btn ${curFilter === 'pending' ? 'active' : ''}" onclick="openTopicDetail('grievances', 'pending', false)">รอดำเนินการ (${fmtNum(sm.pending)})</button>
                            <button type="button" class="cast-filter-btn ${curFilter === 'resolved' ? 'active' : ''}" onclick="openTopicDetail('grievances', 'resolved', false)">ปิดเคสแล้ว (${fmtNum(sm.resolved)})</button>
                            ${detail.filter_category_label ? `
                            <button type="button" class="cast-filter-btn active" onclick="openTopicDetail('grievances', '', false)" title="คลิกล้างตัวกรองหมวดหมู่">หมวด: ${esc(detail.filter_category_label)} ✕</button>` : ''}
                        </div>
                        <div style="width:min(300px,100%);">
                            <input type="text" class="cast-search-input" placeholder="ค้นหาหัวข้อเรื่อง หมวดหมู่ หรือสถานะ..." oninput="filterModalRows(this.value)">
                        </div>
                    </div>

                    <div class="cast-card cast-table-card">
                        <div style="padding:12px 16px;border-bottom:1px solid var(--surface-border);display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
                            <span style="font-weight:700;font-size:14.5px;color:var(--text-primary);">
                                <i class="ph-bold ph-megaphone" style="color:var(--accent-amber);margin-right:6px;"></i>รายการเรื่องร้องเรียนและสถานะการดำเนินการ (${fmtNum(items.length)} รายการ)
                            </span>
                            <span style="font-size:11.5px;color:var(--text-muted);display:inline-flex;align-items:center;gap:5px;">
                                <i class="ph-bold ph-shield-check" style="color:var(--accent-emerald);"></i> ปกปิดตัวตนผู้แจ้งตาม PDPA
                            </span>
                        </div>
                        <table class="cast-detail-table">
                            <thead>
                                <tr>
                                    <th style="width:46px;text-align:center;">#</th>
                                    <th>รายการเรื่องร้องเรียน / หมวดหมู่</th>
                                    <th style="text-align:center;white-space:nowrap;">ความเร่งด่วน</th>
                                    <th style="white-space:nowrap;">วันที่แจ้ง / ปิดเรื่อง</th>
                                    <th style="text-align:center;white-space:nowrap;">สถานะ</th>
                                </tr>
                            </thead>
                            <tbody id="castModalFilterBody">
                                ${items.length > 0 ? items.map(g => `
                                    <tr data-search="${esc((g.subject + ' ' + g.category_label + ' ' + g.status_label + ' ' + g.priority_label + ' ' + (g.resolution_summary || '')).toLowerCase())}">
                                        <td class="font-outfit" style="text-align:center;font-weight:700;color:var(--text-muted);">${g.case_no}</td>
                                        <td>
                                            <div style="font-weight:600;color:var(--text-primary);line-height:1.4;">${esc(g.subject)}</div>
                                            <div style="font-size:11.5px;color:var(--text-muted);margin-top:3px;display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
                                                <span style="padding:1px 8px;border-radius:999px;background:var(--item-bg);border:1px solid var(--item-border);color:var(--text-secondary);font-weight:600;">${esc(g.category_label)}</span>
                                                ${g.is_acknowledged ? '<span style="color:var(--accent-emerald);font-weight:600;">• ผู้แจ้งรับทราบผลแล้ว</span>' : ''}
                                                ${g.dispute_count > 0 ? `<span style="color:var(--accent-rose);font-weight:600;">• โต้แย้งผล ${fmtNum(g.dispute_count)} ครั้ง</span>` : ''}
                                            </div>
                                            ${g.resolution_summary ? `
                                            <div style="font-size:11.5px;color:var(--text-secondary);margin-top:5px;padding:5px 9px;border-radius:8px;background:var(--pill-emerald-bg);border:1px solid var(--pill-emerald-border);line-height:1.45;">
                                                <strong style="color:var(--accent-emerald);">ผลการดำเนินการ:</strong> ${esc(g.resolution_summary)}
                                            </div>` : ''}
                                        </td>
                                        <td style="text-align:center;white-space:nowrap;">
                                            <span style="display:inline-flex;align-items:center;white-space:nowrap;padding:3px 9px;border-radius:999px;font-size:11px;font-weight:700;${grievanceToneStyle(g.priority_tone)}">
                                                ${esc(g.priority_label)}
                                            </span>
                                        </td>
                                        <td style="white-space:nowrap;font-size:12px;color:var(--text-secondary);">
                                            <div>${esc(fmtThaiDateShort(g.created_date))}</div>
                                            ${g.resolved_date ? `<div style="font-size:11px;color:var(--accent-emerald);margin-top:2px;">ปิด: ${esc(fmtThaiDateShort(g.resolved_date))}</div>` : ''}
                                        </td>
                                        <td style="text-align:center;white-space:nowrap;">
                                            <span style="display:inline-flex;align-items:center;gap:5px;white-space:nowrap;padding:4px 11px;border-radius:999px;font-size:11.5px;font-weight:700;${grievanceToneStyle(g.status_tone)}">
                                                <span style="width:6px;height:6px;border-radius:999px;background:currentColor;"></span>
                                                ${esc(g.status_label)}
                                            </span>
                                        </td>
                                    </tr>
                                `).join('') : `
                                    <tr>
                                        <td colspan="5" style="text-align:center;padding:28px 16px;color:var(--text-muted);">
                                            <i class="ph-bold ph-check-circle" style="font-size:26px;color:var(--accent-emerald);display:block;margin-bottom:6px;"></i>
                                            ${curFilter ? 'ไม่พบรายการเรื่องร้องเรียนตามเงื่อนไขที่เลือก' : 'ยังไม่มีรายการเรื่องร้องเรียนในระบบ'}
                                        </td>
                                    </tr>
                                `}
                            </tbody>
                        </table>
                    </div>
                `;
            }

            if (t === 'feedback') {
                const sm = detail.summary || {};
                const pct = Math.min(100, (Number(sm.avg_rating || 0) / 5) * 100);
                return `
                    <div class="cast-grid-2-modal-rev">
                        <div class="cast-card cast-ring-card" style="padding:18px;">
                            ${buildRingSvg(pct, Number(sm.avg_rating || 0).toFixed(2), 'เต็ม 5.00', '#10b981', 120)}
                            <div>
                                <div style="font-size:12px;color:var(--text-muted);">ความพึงพอใจการใช้งานระบบ</div>
                                <div class="font-heading" style="font-size:22px;font-weight:800;margin:2px 0;">ระดับ ${esc(sm.level || '-')}</div>
                                <div style="font-size:12.5px;color:var(--text-muted);">จำนวนผู้ประเมินทั้งหมด ${fmtNum(sm.total)} ครั้ง</div>
                            </div>
                        </div>
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:8px;">สัดส่วนคะแนน 1–5 ดาว</div>
                            ${buildMiniBarList(detail.distribution || [], 'label', 'count', '#10b981', '')}
                        </div>
                    </div>
                `;
            }

            if (t === 'news_list') {
                const newsList = Array.isArray(detail.news) ? detail.news : [];
                const sh = detail.shirts || {};
                return `
                    <div class="cast-grid-3">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#ec4899,#f472b6);">
                            <div style="font-size:12px;color:var(--text-muted);">ข่าวประชาสัมพันธ์ทั้งหมด</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;margin-top:3px;">${fmtNum(newsList.length)} <span style="font-size:13px;color:var(--text-muted);">ข่าว</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#6366f1,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">ยอดสั่งจองเสื้อคณะ</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;margin-top:3px;">${fmtNum(sh.total_orders)} <span style="font-size:13px;color:var(--text-muted);">รายการ</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#06b6d4,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">จำนวนเสื้อโปโล / เสื้อกิจกรรม</div>
                            <div class="font-outfit" style="font-size:26px;font-weight:900;margin-top:3px;">${fmtNum(sh.total_polo)} / ${fmtNum(sh.total_activity)} <span style="font-size:13px;color:var(--text-muted);">ตัว</span></div>
                        </div>
                    </div>
                    <div style="display:flex;flex-direction:column;gap:8px;">
                        ${newsList.length > 0 ? newsList.map(n => `
                            <div class="cast-row-click" data-cast-topic="news" data-cast-key="${n.id}" style="padding:12px 15px;border-radius:14px;background:var(--item-bg);border:1px solid var(--item-border);">
                                <div style="display:flex;justify-content:space-between;align-items:center;gap:10px;margin-bottom:4px;">
                                    <span style="font-size:11px;font-weight:700;padding:2px 9px;border-radius:999px;background:var(--pill-blue-bg);color:var(--accent-blue);border:1px solid var(--pill-blue-border);">${esc(n.category)}</span>
                                    <span style="font-size:11.5px;color:var(--text-muted);">${esc(n.date)} • อ่านเต็ม ↗</span>
                                </div>
                                <div style="font-weight:700;font-size:14.5px;color:var(--text-primary);">${esc(n.title)}</div>
                                ${n.excerpt ? `<div style="font-size:12.5px;color:var(--text-muted);margin-top:4px;line-height:1.45;">${esc(n.excerpt)}</div>` : ''}
                            </div>
                        `).join('') : '<div style="text-align:center;color:var(--text-muted);padding:20px;">ยังไม่มีข่าวประชาสัมพันธ์</div>'}
                    </div>
                `;
            }

            if (t === 'news') {
                const n = detail.news || {};
                return `
                    ${n.image ? `<div style="border-radius:16px;overflow:hidden;max-height:280px;background:var(--item-bg);border:1px solid var(--item-border);display:flex;align-items:center;justify-content:center;"><img src="${esc(n.image)}" alt="${esc(n.title)}" style="max-width:100%;max-height:280px;object-fit:contain;" onerror="this.parentElement.style.display='none'"></div>` : ''}
                    <div class="cast-card" style="padding:18px 20px;font-size:14.5px;line-height:1.75;white-space:pre-line;color:var(--text-secondary);">
                        ${esc(n.content || 'ไม่มีรายละเอียดเนื้อหาเพิ่มเติม')}
                    </div>
                `;
            }

            if (t === 'eligibility') {
                const el = detail.eligibility || {};
                const buckets = Array.isArray(el.readiness_buckets) ? el.readiness_buckets : [];
                const majors = Array.isArray(el.by_major) ? el.by_major : [];
                const years = Array.isArray(el.by_year) ? el.by_year : [];
                const reqs = Array.isArray(el.requirements) ? el.requirements : [];
                const activeCount = buckets
                    .filter(b => b.key === 'near_pass' || b.key === 'in_progress')
                    .reduce((acc, b) => acc + Number(b.count || 0), 0);

                return `
                    <div class="cast-grid-4" style="gap:12px;">
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#4f46e5,#818cf8);">
                            <div style="font-size:12px;color:var(--text-muted);">นักศึกษาในกลุ่มที่ดู</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;margin-top:3px;color:var(--text-primary);">${fmtNum(el.total)} <span style="font-size:13px;color:var(--text-muted);">คน</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#059669,#34d399);">
                            <div style="font-size:12px;color:var(--text-muted);">ผ่านเกณฑ์ / มีสิทธิฝึกงาน</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:var(--accent-emerald);margin-top:3px;">${fmtNum(el.passed)} <span style="font-size:13px;color:var(--text-muted);">คน (${Number(el.pass_rate || 0).toFixed(1)}%)</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#0284c7,#38bdf8);">
                            <div style="font-size:12px;color:var(--text-muted);">กำลังสะสมกิจกรรม</div>
                            <div class="font-outfit" style="font-size:28px;font-weight:900;color:var(--accent-blue);margin-top:3px;">${fmtNum(activeCount)} <span style="font-size:13px;color:var(--text-muted);">คน</span></div>
                        </div>
                        <div class="cast-kpi" style="--kpi-accent:linear-gradient(90deg,#d97706,#fbbf24);">
                            <div style="font-size:12px;color:var(--text-muted);">ความคืบหน้าบังคับ / ทางเลือก</div>
                            <div class="font-outfit" style="font-size:24px;font-weight:900;color:var(--accent-amber);margin-top:5px;">${Number(el.mandatory_progress_rate || 0).toFixed(1)}% / ${Number(el.elective_progress_rate || 0).toFixed(1)}%</div>
                        </div>
                    </div>

                    <div class="cast-grid-2-even" style="gap:14px;">
                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:10px;"><i class="ph-bold ph-chart-bar" style="color:var(--accent-indigo);margin-right:6px;"></i>สัดส่วนระดับความพร้อมของนักศึกษา</div>
                            <div style="display:flex;flex-direction:column;gap:8px;">
                                ${buckets.map(b => `
                                    <div>
                                        <div style="display:flex;justify-content:space-between;font-size:12.5px;margin-bottom:4px;gap:8px;">
                                            <span style="color:var(--text-secondary);font-weight:600;">${esc(b.label)}</span>
                                            <span class="font-outfit" style="font-weight:800;flex-shrink:0;">${fmtNum(b.count)} คน <span style="color:var(--text-muted);font-weight:500;">(${b.percent}%)</span></span>
                                        </div>
                                        <div class="bar-track" style="height:8px;"><div class="bar-fill" style="width:${Math.min(100, b.percent)}%;background:${b.color};"></div></div>
                                    </div>
                                `).join('')}
                            </div>
                        </div>

                        <div class="cast-card" style="padding:16px 18px;">
                            <div style="font-weight:700;font-size:14.5px;margin-bottom:10px;"><i class="ph-bold ph-scales" style="color:var(--accent-amber);margin-right:6px;"></i>เกณฑ์การนับกิจกรรมออกฝึกประสบการณ์วิชาชีพ</div>
                            <div class="cast-grid-2-tight" style="gap:8px;margin-bottom:10px;">
                                ${reqs.map(r => `
                                    <div style="padding:9px 11px;border-radius:12px;background:var(--item-bg);border:1px solid var(--item-border);">
                                        <div style="font-weight:700;font-size:13px;color:var(--text-primary);">${esc(r.label)}</div>
                                        <div style="font-size:12px;color:var(--text-muted);margin-top:2px;">บังคับ <strong style="color:var(--accent-indigo);">${r.mandatory}</strong> • ทางเลือก <strong style="color:var(--accent-blue);">${r.elective}</strong></div>
                                    </div>
                                `).join('')}
                            </div>
                            <div style="font-size:11.5px;color:var(--text-muted);line-height:1.5;padding:8px 10px;border-radius:10px;background:var(--pill-amber-bg);border:1px solid var(--pill-amber-border);color:var(--text-secondary);">
                                <strong>หมายเหตุเกณฑ์เทียบโอน:</strong> กิจกรรมทางเลือกที่เกินจากเกณฑ์กำหนดสามารถนำมาเทียบโอนแทนกิจกรรมบังคับได้ในอัตรา <strong>2 กิจกรรมทางเลือก = 1 กิจกรรมบังคับ</strong> (หน้าจอนี้แสดงเฉพาะสถิติภาพรวมตาม PDPA)
                            </div>
                        </div>
                    </div>

                    ${majors.length > 0 ? `
                    <div class="cast-card cast-table-card">
                        <div style="padding:12px 16px;border-bottom:1px solid var(--surface-border);font-weight:700;font-size:14.5px;">
                            สรุปสิทธิฝึกประสบการณ์ แยกตามสาขาวิชา ${detail.filter_major ? '' : '(คลิกสาขาเพื่อเจาะลึกรายชั้นปี)'}
                        </div>
                        <table class="cast-detail-table">
                            <thead>
                                <tr>
                                    <th>สาขาวิชา</th>
                                    <th style="text-align:right;">ทั้งหมด</th>
                                    <th style="text-align:right;">ผ่านเกณฑ์</th>
                                    <th style="text-align:right;">กำลังสะสม</th>
                                    <th style="text-align:right;">ยังไม่เริ่ม</th>
                                    <th style="text-align:right;">ความคืบหน้าเฉลี่ย</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${majors.map(m => `
                                    <tr class="${detail.filter_major ? '' : 'clickable-tr'}" ${detail.filter_major ? '' : `data-cast-topic="eligibility" data-cast-key="major:${esc(m.major)}"`}>
                                        <td style="font-weight:600;">${esc(m.major)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:700;">${fmtNum(m.total)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:var(--accent-emerald);">${fmtNum(m.passed)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:700;color:var(--accent-blue);">${fmtNum(Number(m.near_pass || 0) + Number(m.in_progress || 0))}</td>
                                        <td class="font-outfit" style="text-align:right;color:var(--text-muted);">${fmtNum(m.not_started)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:var(--accent-indigo);">${Number(m.avg_progress || 0).toFixed(1)}%</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>` : ''}

                    ${years.length > 0 ? `
                    <div class="cast-card cast-table-card">
                        <div style="padding:12px 16px;border-bottom:1px solid var(--surface-border);font-weight:700;font-size:14.5px;">
                            สรุปสิทธิฝึกประสบการณ์ แยกตามชั้นปี / ประเภทหลักสูตร ${detail.filter_year ? '' : '(คลิกชั้นปีเพื่อเจาะลึกรายสาขา)'}
                        </div>
                        <table class="cast-detail-table">
                            <thead>
                                <tr>
                                    <th>ชั้นปี / หลักสูตร</th>
                                    <th style="text-align:right;">ทั้งหมด</th>
                                    <th style="text-align:right;">ผ่านเกณฑ์</th>
                                    <th style="text-align:right;">กำลังสะสม</th>
                                    <th style="text-align:right;">ยังไม่เริ่ม</th>
                                    <th style="text-align:right;">ความคืบหน้าเฉลี่ย</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${years.map(y => `
                                    <tr class="${detail.filter_year ? '' : 'clickable-tr'}" ${detail.filter_year ? '' : `data-cast-topic="eligibility" data-cast-key="year:${esc(y.year)}"`}>
                                        <td style="font-weight:600;">${esc(y.year)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:700;">${fmtNum(y.total)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:var(--accent-emerald);">${fmtNum(y.passed)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:700;color:var(--accent-blue);">${fmtNum(Number(y.near_pass || 0) + Number(y.in_progress || 0))}</td>
                                        <td class="font-outfit" style="text-align:right;color:var(--text-muted);">${fmtNum(y.not_started)}</td>
                                        <td class="font-outfit" style="text-align:right;font-weight:800;color:var(--accent-indigo);">${Number(y.avg_progress || 0).toFixed(1)}%</td>
                                    </tr>
                                `).join('')}
                            </tbody>
                        </table>
                    </div>` : ''}
                `;
            }

            if (t === 'security_pdpa') {
                const sm = detail.summary || {};
                const ctrls = Array.isArray(detail.controls) ? detail.controls : [];
                return `
                    <div class="cast-grid-2-modal-rev">
                        <div class="cast-card cast-ring-card" style="padding:18px;">
                            ${buildRingSvg(Number(sm.pdpa_rate || 0), Number(sm.pdpa_rate || 0).toFixed(1) + '%', 'ยืนยัน PDPA', '#059669', 120)}
                            <div>
                                <div style="font-size:12px;color:var(--text-muted);">นักศึกษา DIGIT ยืนยันความยินยอม PDPA</div>
                                <div class="font-outfit" style="font-size:26px;font-weight:900;margin:4px 0;color:var(--text-primary);">${fmtNum(sm.pdpa_accepted)} / ${fmtNum(sm.total_students)}</div>
                                <div style="font-size:12px;color:var(--accent-blue);font-weight:600;">ป้องกันข้อมูลเลขบัตร ปชช. เข้ารหัสแล้ว ${fmtNum(sm.cid_protected)} รายการ</div>
                            </div>
                        </div>
                        <div class="cast-grid-2-tight" style="gap:10px;">
                            ${ctrls.map(c => `
                                <div class="cast-card" style="padding:13px 15px;">
                                    <div style="font-weight:700;font-size:13.5px;color:var(--accent-amber);margin-bottom:4px;"><i class="ph-bold ph-shield-check" style="margin-right:5px;"></i>${esc(c.title)}</div>
                                    <div style="font-size:12px;color:var(--text-muted);line-height:1.45;">${esc(c.desc)}</div>
                                </div>
                            `).join('')}
                        </div>
                    </div>
                `;
            }

            return '<div style="color:var(--text-muted);text-align:center;padding:24px;">ไม่พบรายละเอียดเพิ่มเติม</div>';
        }

        window.filterModalRows = function (query) {
            const q = String(query || '').trim().toLowerCase();
            const tbody = document.getElementById('castModalFilterBody');
            if (!tbody) return;
            Array.from(tbody.querySelectorAll('tr')).forEach((tr) => {
                const hay = (tr.getAttribute('data-search') || tr.textContent || '').toLowerCase();
                tr.style.display = (!q || hay.includes(q)) ? '' : 'none';
            });
        };

        window.openTopicDetail = async function (topic, key = '', pushHistory = true) {
            if (!topic) return;
            const overlay = document.getElementById('castDetailModal');
            const titleEl = document.getElementById('castModalTitle');
            const subEl = document.getElementById('castModalSubtitle');
            const badgeEl = document.getElementById('castModalBadge');
            const bodyEl = document.getElementById('castModalBody');
            const backBtn = document.getElementById('castModalBackBtn');
            const extraEl = document.getElementById('castModalExtraActions');
            if (!overlay || !bodyEl) return;

            if (pushHistory && activeDetailState && (activeDetailState.topic !== topic || activeDetailState.key !== String(key || ''))) {
                modalHistory.push({ topic: activeDetailState.topic, key: activeDetailState.key });
            }
            activeDetailState = { topic, key: String(key || '') };
            modalOpen = true;
            overlay.classList.add('is-open');

            if (backBtn) backBtn.style.display = modalHistory.length > 0 ? 'inline-flex' : 'none';
            if (badgeEl) badgeEl.textContent = TOPIC_BADGES[topic] || 'รายละเอียดหัวข้อ';
            if (titleEl) titleEl.textContent = 'กำลังโหลดข้อมูล...';
            if (subEl) subEl.textContent = '';
            if (extraEl) extraEl.innerHTML = '';
            bodyEl.innerHTML = '<div style="padding:48px 0;text-align:center;color:var(--text-muted);font-size:14px;"><i class="ph-bold ph-spinner" style="font-size:26px;display:block;margin-bottom:8px;"></i>กำลังดึงข้อมูลล่าสุดจากระบบ...</div>';

            const qs = new URLSearchParams({ action: 'detail', topic: topic, key: String(key || '') });
            if (ROOM_CODE) qs.set('room', ROOM_CODE);
            if (currentState.year_filter) qs.set('year', currentState.year_filter);

            try {
                const res = await fetch('api/cast_data.php?' + qs.toString(), { cache: 'no-store' });
                const json = await res.json();
                if (!res.ok || !json || !json.success || !json.detail) {
                    if (titleEl) titleEl.textContent = 'ไม่สามารถโหลดข้อมูลได้';
                    bodyEl.innerHTML = `<div style="padding:28px;text-align:center;color:#f87171;">${esc((json && json.message) || 'เกิดข้อผิดพลาดในการเชื่อมต่อ')}</div>`;
                    return;
                }
                const detail = json.detail;
                if (titleEl) titleEl.textContent = detail.title || TOPIC_BADGES[topic] || 'รายละเอียด';
                if (subEl) subEl.textContent = detail.subtitle || '';
                bodyEl.innerHTML = renderDetailContent(detail);
                bodyEl.scrollTop = 0;

                // Render activity QR inside modal if present
                if (detail.topic === 'activity' && detail.activity && typeof QRCode !== 'undefined') {
                    const qrBox = document.getElementById('castModalActivityQr');
                    if (qrBox) {
                        qrBox.innerHTML = '';
                        new QRCode(qrBox, {
                            text: CHECKIN_BASE_URL + '?id=' + detail.activity.id,
                            width: 168,
                            height: 168,
                            colorDark: '#0f172a',
                            colorLight: '#ffffff',
                            correctLevel: QRCode.CorrectLevel.H
                        });
                    }
                }
            } catch (e) {
                if (titleEl) titleEl.textContent = 'เกิดข้อผิดพลาดในการเชื่อมต่อ';
                bodyEl.innerHTML = '<div style="padding:28px;text-align:center;color:#f87171;">ไม่สามารถเชื่อมต่อ API ได้ กรุณาลองใหม่อีกครั้ง</div>';
            }
        };

        window.stepModalBack = function () {
            if (modalHistory.length === 0) {
                window.closeTopicDetail();
                return;
            }
            const prev = modalHistory.pop();
            activeDetailState = null;
            window.openTopicDetail(prev.topic, prev.key, false);
        };

        window.closeTopicDetail = function () {
            const overlay = document.getElementById('castDetailModal');
            if (overlay) overlay.classList.remove('is-open');
            modalOpen = false;
            modalHistory = [];
            activeDetailState = null;
            autoplayStartedAt = Date.now();
        };

        window.focusActivityOnLiveBoard = async function (activityId) {
            const id = Number(activityId || 0);
            if (!id) return;
            window.closeTopicDetail();
            const qs = new URLSearchParams({ action: 'detail', topic: 'activity', key: String(id) });
            if (ROOM_CODE) qs.set('room', ROOM_CODE);
            try {
                const res = await fetch('api/cast_data.php?' + qs.toString(), { cache: 'no-store' });
                const json = await res.json();
                if (json && json.success && json.detail && json.detail.activity) {
                    const a = json.detail.activity;
                    const pt = json.detail.participation || {};
                    localFocusActivity = {
                        id: a.id,
                        title: a.title,
                        date: a.date,
                        end_date: a.end_date,
                        location: a.location,
                        allow_external: a.allow_external,
                        max_participants: a.max_participants,
                        checkin_count: pt.checkins || 0,
                        reg_count: pt.registrations || 0
                    };
                }
            } catch (e) {}
            currentState.blackout = false;
            localSlideOverride = 'live_board';
            renderCurrentSlide(true);
        };

        window.clearLocalFocusActivity = function () {
            localFocusActivity = null;
            renderCurrentSlide(true);
        };

        // Backdrop click closes modal (without blocking clicks inside dialog from bubbling to document)
        const modalOverlayEl = document.getElementById('castDetailModal');
        if (modalOverlayEl) {
            modalOverlayEl.addEventListener('click', (e) => {
                if (e.target === modalOverlayEl) window.closeTopicDetail();
            });
        }

        // Unified event delegation for ALL clickable cards, rows, bars, SVG points, and pills
        document.addEventListener('click', (e) => {
            const target = e.target && e.target.closest ? e.target.closest('[data-cast-topic]') : null;
            if (!target) return;
            const topic = target.getAttribute('data-cast-topic') || '';
            const key = target.getAttribute('data-cast-key') || '';
            if (topic) {
                e.stopPropagation();
                window.openTopicDetail(topic, key, true);
            }
        });

        let pollInFlight = false;
        let consecutivePollErrors = 0;
        let lastBroadcastTs = 0;
        let roomExpired = false;

        function setConnectionStatus(status) {
            const pill = document.getElementById('castLivePill');
            const dot = document.getElementById('castLiveDot');
            const txt = document.getElementById('castLiveText');
            if (!pill || !txt) return;
            if (status === 'ok') {
                pill.style.background = 'var(--pill-emerald-bg)';
                pill.style.borderColor = 'var(--pill-emerald-border)';
                pill.style.color = 'var(--accent-emerald)';
                pill.style.cursor = 'default';
                pill.onclick = null;
                if (dot) { dot.style.background = '#10b981'; dot.style.animation = ''; }
                txt.textContent = 'LIVE' + (ROOM_CODE ? (' • #' + ROOM_CODE) : '');
            } else if (status === 'reconnecting') {
                pill.style.background = 'var(--pill-amber-bg)';
                pill.style.borderColor = 'var(--pill-amber-border)';
                pill.style.color = 'var(--accent-amber)';
                pill.style.cursor = 'pointer';
                pill.onclick = () => pollServer(true);
                if (dot) { dot.style.background = '#f59e0b'; dot.style.animation = 'none'; }
                txt.textContent = 'กำลังเชื่อมต่อใหม่...';
            } else if (status === 'expired') {
                pill.style.background = 'var(--pill-rose-bg)';
                pill.style.borderColor = 'var(--pill-rose-border)';
                pill.style.color = 'var(--accent-rose)';
                pill.style.cursor = 'pointer';
                pill.title = 'คลิกเพื่อกรอกรหัสห้อง 6 หลักใหม่';
                pill.onclick = () => { window.location.replace('cast.php' + (URL_PARAMS.get('app') === '1' ? '?app=1' : '')); };
                if (dot) { dot.style.background = '#e11d48'; dot.style.animation = 'none'; }
                txt.textContent = 'ห้องหมดอายุ • กรอกรหัสใหม่';
            }
        }

        function applyIncomingState(newState, newData, fromBroadcast = false) {
            const prevYear = currentState.year_filter || '';
            const prevAct = Number(currentState.activity_id || 0);
            const prevSlide = currentState.slide || 'overview';
            const prevAuto = Boolean(currentState.autoplay);

            if (fromBroadcast) {
                lastBroadcastTs = Date.now();
            }

            currentState = Object.assign({}, currentState, newState || {});
            localSlideOverride = null; // Remote command takes priority
            if (prevAct !== Number(currentState.activity_id || 0)) {
                localFocusActivity = null;
            }

            if (newData) {
                currentData = newData;
                lastDataFetchTs = Date.now();
            }

            if (prevSlide !== currentState.slide || prevAuto !== Boolean(currentState.autoplay)) {
                autoplayStartedAt = Date.now();
            }

            renderCurrentSlide(false);

            if (!newData && (prevYear !== (currentState.year_filter || '') || prevAct !== Number(currentState.activity_id || 0))) {
                setTimeout(() => pollServer(true), 0);
            }
        }

        async function pollServer(forceData = false) {
            if (roomExpired && !forceData) return;
            if (!ROOM_CODE && !forceData) return;
            if (pollInFlight && !forceData) return;

            pollInFlight = true;
            const activeSlide = currentState.blackout ? 'cover' : (localSlideOverride || currentState.slide || 'overview');
            const refreshIntervalMs = activeSlide === 'live_board' ? 4000 : 15000;
            const needData = forceData || (Date.now() - lastDataFetchTs >= refreshIntervalMs);

            const qs = new URLSearchParams({ action: 'poll', _t: String(Date.now()) });
            if (ROOM_CODE) {
                qs.set('room', ROOM_CODE);
                qs.set('cid', CLIENT_ID);
                qs.set('mode', IS_PREVIEW ? 'preview' : 'display');
            } else {
                qs.set('slide', currentState.slide || 'overview');
                qs.set('year', currentState.year_filter || '');
                qs.set('activity_id', String(currentState.activity_id || 0));
            }
            if (!needData) qs.set('state_only', '1');

            try {
                const res = await fetch('api/cast_data.php?' + qs.toString(), { cache: 'no-store' });
                if (res.status === 404) {
                    roomExpired = true;
                    setConnectionStatus('expired');
                    return;
                }
                if (!res.ok) {
                    consecutivePollErrors++;
                    if (consecutivePollErrors >= 2) setConnectionStatus('reconnecting');
                    return;
                }
                const json = await res.json();
                if (!json || !json.success) {
                    if (json && json.code === 'room_not_found') {
                        roomExpired = true;
                        setConnectionStatus('expired');
                    }
                    return;
                }
                roomExpired = false;
                consecutivePollErrors = 0;
                setConnectionStatus('ok');

                if (json.server_ts) {
                    serverClockOffsetMs = (Number(json.server_ts) * 1000) - Date.now();
                }

                const remoteState = json.state || null;
                const remoteVersion = Number(remoteState && remoteState.version ? remoteState.version : 0);
                const localVersion = Number(currentState.version || 0);
                const remoteUpdated = Number(remoteState && remoteState.updated_at ? remoteState.updated_at : 0);
                const localUpdated = Number(currentState.updated_at || 0);
                const withinBroadcastGrace = (Date.now() - lastBroadcastTs) < 2500;

                const stateChanged = Boolean(ROOM_CODE && remoteState && (
                    (remoteVersion > localVersion) ||
                    (remoteVersion < localVersion && !withinBroadcastGrace) ||
                    (remoteVersion === localVersion && remoteUpdated > localUpdated)
                ));

                if (stateChanged) {
                    applyIncomingState(remoteState, json.data || null, false);
                } else if (json.data) {
                    currentData = json.data;
                    lastDataFetchTs = Date.now();
                    renderCurrentSlide(false);
                }
            } catch (e) {
                consecutivePollErrors++;
                if (consecutivePollErrors >= 2) setConnectionStatus('reconnecting');
            } finally {
                pollInFlight = false;
            }
        }

        // Autoplay loop (pauses cleanly while detail modal is open)
        setInterval(() => {
            const bar = document.getElementById('autoplayBar');
            if (!currentState.autoplay || currentState.blackout || modalOpen) {
                if (bar && !modalOpen) bar.style.width = '0%';
                if (modalOpen) autoplayStartedAt = Date.now();
                return;
            }
            const intervalMs = Math.max(8, Number(currentState.interval_sec || 20)) * 1000;
            const elapsed = Date.now() - autoplayStartedAt;
            if (bar) bar.style.width = Math.min(100, (elapsed / intervalMs) * 100).toFixed(1) + '%';
            if (elapsed >= intervalMs) {
                autoplayStartedAt = Date.now();
                const cur = localSlideOverride || currentState.slide || 'overview';
                const playable = ['overview', 'activities', 'eligibility', 'alumni', 'services', 'live_board'];
                const nextIdx = (playable.indexOf(cur) + 1) % playable.length;
                localSlideOverride = playable[nextIdx];
                renderCurrentSlide(true);
            }
        }, 250);

        // Fast 1.2s polling for smooth cross-device TV/Projector sync + immediate heartbeat on open
        setInterval(() => pollServer(false), 1200);
        if (ROOM_CODE) {
            setTimeout(() => pollServer(false), 250);
        }
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && ROOM_CODE) {
                pollServer(true);
            }
        });
        window.addEventListener('online', () => {
            if (ROOM_CODE) pollServer(true);
        });

        // Instant 0ms sync via BroadcastChannel (same-device second monitor / popup window)
        if (ROOM_CODE && typeof BroadcastChannel !== 'undefined') {
            try {
                const bc = new BroadcastChannel('digit_cast_room_' + ROOM_CODE);
                bc.onmessage = (ev) => {
                    if (ev && ev.data && ev.data.type === 'state_update' && ev.data.state) {
                        applyIncomingState(ev.data.state, null, true);
                    }
                };
            } catch (e) {}
        }

        // W3C Presentation API Receiver Side (when launched via Chrome Cast / 2nd Display API)
        if (navigator.presentation && navigator.presentation.receiver) {
            navigator.presentation.receiver.connectionList.then((list) => {
                const bindConn = (conn) => {
                    conn.addEventListener('message', (ev) => {
                        try {
                            const msg = JSON.parse(ev.data);
                            if (msg && msg.type === 'state_update' && msg.state) {
                                applyIncomingState(msg.state, null, true);
                            }
                        } catch (e) {}
                    });
                };
                list.connections.forEach(bindConn);
                list.addEventListener('connectionavailable', (e) => bindConn(e.connection));
            }).catch(() => {});
        }

        // Local keyboard & button helpers
        window.stepSlide = function (delta) {
            if (modalOpen) window.closeTopicDetail();
            const cur = currentState.blackout ? 'cover' : (localSlideOverride || currentState.slide || 'overview');
            const idx = SLIDE_ORDER.indexOf(cur);
            const next = SLIDE_ORDER[(idx + delta + SLIDE_ORDER.length) % SLIDE_ORDER.length];
            currentState.blackout = false;
            localSlideOverride = next;
            autoplayStartedAt = Date.now();
            renderCurrentSlide(true);
        };
        window.jumpToLocalSlide = function (key) {
            if (!SLIDE_ORDER.includes(key)) return;
            if (modalOpen) window.closeTopicDetail();
            currentState.blackout = false;
            localSlideOverride = key;
            autoplayStartedAt = Date.now();
            renderCurrentSlide(true);
        };
        window.toggleLocalTheme = function () {
            currentState.theme = (currentState.theme === 'dark') ? 'light' : 'dark';
            applyThemeAndChrome();
        };
        function isTrueFullscreenActive() {
            if (IS_PREVIEW) return false;
            if (document.fullscreenElement || document.webkitFullscreenElement) return true;
            if (window.matchMedia && window.matchMedia('(display-mode: fullscreen)').matches) return true;
            if (window.screen && window.screen.width > 0 && window.screen.height > 0) {
                if (Math.abs(window.innerWidth - window.screen.width) <= 4 && Math.abs(window.innerHeight - window.screen.height) <= 4) {
                    return true;
                }
            }
            return false;
        }

        let footerPeekTimer = null;
        let cursorHideTimer = null;

        function syncFullscreenState() {
            const isFs = isTrueFullscreenActive();
            document.body.classList.toggle('cast-is-fullscreen', isFs);
            if (isFs) {
                document.body.classList.remove('cast-footer-peek');
                scheduleIdleCursorHide();
            } else {
                document.body.classList.remove('cast-cursor-hidden');
                if (cursorHideTimer) { clearTimeout(cursorHideTimer); cursorHideTimer = null; }
            }
            const fsBtn = document.getElementById('castFullscreenBtn');
            if (fsBtn) {
                fsBtn.innerHTML = isFs
                    ? '<i class="ph-bold ph-arrows-in"></i> <span>ออกเต็มจอ</span>'
                    : '<i class="ph-bold ph-arrows-out"></i> <span>เต็มจอ</span>';
            }
        }

        function scheduleIdleCursorHide() {
            if (cursorHideTimer) clearTimeout(cursorHideTimer);
            document.body.classList.remove('cast-cursor-hidden');
            if (!document.body.classList.contains('cast-is-fullscreen') || modalOpen || IS_OBS_MODE) return;
            cursorHideTimer = setTimeout(() => {
                const ctxMenu = document.getElementById('castContextMenu');
                const ctxOpen = Boolean(ctxMenu && ctxMenu.classList.contains('is-open'));
                if (document.body.classList.contains('cast-is-fullscreen') && !modalOpen && !ctxOpen && !document.body.classList.contains('cast-footer-peek')) {
                    document.body.classList.add('cast-cursor-hidden');
                }
            }, 3000);
        }

        window.toggleFullscreen = function () {
            if (!document.fullscreenElement && !document.webkitFullscreenElement) {
                const req = document.documentElement.requestFullscreen || document.documentElement.webkitRequestFullscreen;
                if (req) req.call(document.documentElement)?.catch?.(() => {});
            } else {
                const ex = document.exitFullscreen || document.webkitExitFullscreen;
                if (ex) ex.call(document)?.catch?.(() => {});
            }
        };

        document.addEventListener('fullscreenchange', syncFullscreenState);
        document.addEventListener('webkitfullscreenchange', syncFullscreenState);
        window.addEventListener('resize', syncFullscreenState);
        syncFullscreenState();

        // Double-click any empty area of the Cast stage to toggle true borderless fullscreen (hides OS titlebar)
        const stageRootEl = document.getElementById('castStage');
        if (stageRootEl && !IS_PREVIEW && !IS_OBS_MODE) {
            stageRootEl.addEventListener('dblclick', (e) => {
                if (modalOpen) return;
                if (e.target && e.target.closest && e.target.closest('button, a, input, select, textarea, [data-cast-topic], .cast-footer, .cast-modal-dialog')) {
                    return;
                }
                window.toggleFullscreen();
            });
        }

        // In Fullscreen / Clean Backdrop mode: zero visible bars by default; reveal bottom controls only when hovering the bottom 24px edge
        if (!IS_PREVIEW && !IS_OBS_MODE) {
            const footerEl = document.querySelector('.cast-footer');
            document.addEventListener('mousemove', (e) => {
                scheduleIdleCursorHide();
                const stage = document.getElementById('castStage');
                const autoHideActive = document.body.classList.contains('cast-is-fullscreen') || (stage && stage.classList.contains('cast-backdrop-clean'));
                if (!autoHideActive) {
                    document.body.classList.remove('cast-footer-peek');
                    return;
                }
                const nearBottom = e.clientY >= (window.innerHeight - 24);
                const overFooter = Boolean(footerEl && e.target && footerEl.contains(e.target));
                if (nearBottom || overFooter) {
                    document.body.classList.add('cast-footer-peek');
                    if (footerPeekTimer) clearTimeout(footerPeekTimer);
                    footerPeekTimer = setTimeout(() => {
                        document.body.classList.remove('cast-footer-peek');
                    }, 2600);
                } else if (e.clientY < (window.innerHeight - 76)) {
                    document.body.classList.remove('cast-footer-peek');
                    if (footerPeekTimer) { clearTimeout(footerPeekTimer); footerPeekTimer = null; }
                }
            }, { passive: true });
        }

        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape' && modalOpen) {
                e.preventDefault();
                window.closeTopicDetail();
                return;
            }
            if (modalOpen) return;
            if (e.key === 'ArrowRight' || e.key === ' ') { e.preventDefault(); window.stepSlide(1); }
            else if (e.key === 'ArrowLeft') { e.preventDefault(); window.stepSlide(-1); }
            else if (e.key === 'f' || e.key === 'F') { window.toggleFullscreen(); }
            else if (e.key === 't' || e.key === 'T') { window.toggleLocalTheme(); }
            else if (e.key === 'b' || e.key === 'B') {
                currentState.blackout = !currentState.blackout;
                renderCurrentSlide(true);
            }
        });

        // Touch swipe left/right to navigate slides on Mobile & Tablet
        let swipeStartX = 0;
        let swipeStartY = 0;
        const slideRootEl = document.getElementById('castSlideRoot');
        if (slideRootEl) {
            slideRootEl.addEventListener('touchstart', (e) => {
                if (modalOpen || !e.touches || e.touches.length !== 1) return;
                swipeStartX = e.touches[0].clientX;
                swipeStartY = e.touches[0].clientY;
            }, { passive: true });
            slideRootEl.addEventListener('touchend', (e) => {
                if (modalOpen || !e.changedTouches || e.changedTouches.length !== 1) return;
                const dx = e.changedTouches[0].clientX - swipeStartX;
                const dy = e.changedTouches[0].clientY - swipeStartY;
                if (Math.abs(dx) >= 65 && Math.abs(dy) < 48) {
                    window.stepSlide(dx < 0 ? 1 : -1);
                }
            }, { passive: true });
        }

        // Desktop App (PWA) Support: remember last room, register SW for installability, & Screen Wake Lock
        if (ROOM_CODE && !IS_PREVIEW) {
            try {
                localStorage.setItem('digit_cast_last_room', JSON.stringify({ code: ROOM_CODE, ts: Date.now() }));
            } catch (e) {}
        }
        if ('serviceWorker' in navigator && !IS_PREVIEW && !IS_OBS_MODE) {
            navigator.serviceWorker.register('<?= app_url('sw.js') ?>').catch(() => {});
        }
        let deferredStageInstallPrompt = null;
        const stageInstallBtn = document.getElementById('castInstallBtn');
        const isStageStandalone = window.matchMedia('(display-mode: standalone)').matches
            || window.matchMedia('(display-mode: fullscreen)').matches
            || window.navigator.standalone === true
            || URL_PARAMS.get('app') === '1';
        const footerExitBtn = document.getElementById('castFooterExitBtn');
        if (footerExitBtn && !IS_PREVIEW && !IS_OBS_MODE && isStageStandalone) {
            footerExitBtn.style.display = 'inline-flex';
        }
        window.addEventListener('beforeinstallprompt', (e) => {
            e.preventDefault();
            deferredStageInstallPrompt = e;
            if (stageInstallBtn && !IS_PREVIEW && !IS_OBS_MODE && !isStageStandalone) {
                stageInstallBtn.style.display = 'inline-flex';
            }
        });
        window.addEventListener('appinstalled', () => {
            deferredStageInstallPrompt = null;
            if (stageInstallBtn) stageInstallBtn.style.display = 'none';
        });
        window.triggerCastAppInstall = async function () {
            if (!deferredStageInstallPrompt) return;
            deferredStageInstallPrompt.prompt();
            try { await deferredStageInstallPrompt.userChoice; } catch (e) {}
            deferredStageInstallPrompt = null;
            if (stageInstallBtn) stageInstallBtn.style.display = 'none';
        };

        // Screen Wake Lock — keep TV / projector / laptop display awake while casting
        let castWakeLock = null;
        async function requestCastWakeLock() {
            if (IS_PREVIEW || IS_OBS_MODE || !('wakeLock' in navigator)) return;
            try {
                castWakeLock = await navigator.wakeLock.request('screen');
                castWakeLock.addEventListener('release', () => { castWakeLock = null; });
            } catch (e) {}
        }
        requestCastWakeLock();
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible' && !castWakeLock) {
                requestCastWakeLock();
            }
        });

        renderCurrentSlide(true);
    })();
    </script>
    <?php endif; ?>

    <!-- Custom Right-Click Context Menu (Exit App / Switch Room / Fullscreen) -->
    <div id="castContextMenu" class="cast-ctx-menu" role="menu" aria-label="เมนูควบคุมโปรแกรม DIGIT Cast">
        <div class="cast-ctx-head">
            <span>DIGIT.CRRU CAST</span>
            <?php if ($roomParam !== ''): ?>
            <span class="font-outfit" style="color:#818cf8;">#<?= htmlspecialchars($roomParam, ENT_QUOTES, 'UTF-8') ?></span>
            <?php endif; ?>
        </div>
        <?php if ($canDisplay): ?>
        <button type="button" class="cast-ctx-item" data-ctx-action="switch_room" role="menuitem">
            <i class="ph-bold ph-plugs-connected" style="color:#38bdf8;"></i>
            <span>เปลี่ยนรหัสห้องนำเสนอ</span>
        </button>
        <button type="button" class="cast-ctx-item" data-ctx-action="fullscreen" role="menuitem">
            <i class="ph-bold ph-arrows-out" style="color:#a78bfa;"></i>
            <span id="castCtxFsLabel">เข้า / ออกโหมดเต็มจอ (F)</span>
        </button>
        <?php endif; ?>
        <button type="button" class="cast-ctx-item" data-ctx-action="reload" role="menuitem">
            <i class="ph-bold ph-arrows-clockwise" style="color:#34d399;"></i>
            <span>รีเฟรชหน้าจอ</span>
        </button>
        <div class="cast-ctx-sep"></div>
        <button type="button" class="cast-ctx-item is-danger" data-ctx-action="exit_app" role="menuitem">
            <i class="ph-bold ph-power"></i>
            <span>ปิดโปรแกรม (ออกจากระบบ)</span>
        </button>
    </div>
    <div id="castExitToast" class="cast-exit-toast" role="status" aria-live="polite"></div>

    <script>
    (function () {
        'use strict';
        const qs = new URLSearchParams(window.location.search);
        const isPreview = (qs.get('preview') === '1');
        const isObs = (qs.get('obs') === '1') || (qs.get('ratio') === '16:9') || (typeof window.obsstudio !== 'undefined');
        const isAppFlag = (qs.get('app') === '1')
            || (window.matchMedia && (window.matchMedia('(display-mode: standalone)').matches || window.matchMedia('(display-mode: fullscreen)').matches))
            || window.navigator.standalone === true;

        const menuEl = document.getElementById('castContextMenu');
        const toastEl = document.getElementById('castExitToast');
        let toastTimer = null;
        let lastCtxAt = 0;

        function showExitToast(msg) {
            if (!toastEl) return;
            toastEl.textContent = msg;
            toastEl.classList.add('is-open');
            if (toastTimer) clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toastEl.classList.remove('is-open');
            }, 4600);
        }

        function hideCastContextMenu() {
            if (menuEl) menuEl.classList.remove('is-open');
        }

        function openCastContextMenu(clientX, clientY) {
            if (!menuEl || isPreview || isObs) return;
            document.body.classList.remove('cast-cursor-hidden');

            const fsLabel = document.getElementById('castCtxFsLabel');
            if (fsLabel) {
                const isFs = Boolean(document.fullscreenElement || document.webkitFullscreenElement);
                fsLabel.textContent = isFs ? 'ออกจากโหมดเต็มจอ (F)' : 'เข้าโหมดเต็มจอ (F)';
            }

            menuEl.classList.add('is-open');
            const rect = menuEl.getBoundingClientRect();
            const pad = 10;
            const left = Math.max(pad, Math.min(clientX, window.innerWidth - rect.width - pad));
            const top = Math.max(pad, Math.min(clientY, window.innerHeight - rect.height - pad));
            menuEl.style.left = left + 'px';
            menuEl.style.top = top + 'px';
        }

        window.closeCastApp = function () {
            hideCastContextMenu();
            try { window.close(); } catch (e) {}
            try { window.open('', '_self'); window.close(); } catch (e) {}
            setTimeout(() => {
                if (!window.closed) {
                    if (document.fullscreenElement || document.webkitFullscreenElement) {
                        const ex = document.exitFullscreen || document.webkitExitFullscreen;
                        if (ex) ex.call(document)?.catch?.(() => {});
                    }
                    showExitToast('หากหน้าต่างไม่ปิดอัตโนมัติ กรุณากด Alt + F4 (หรือ Ctrl + W) เพื่อปิดโปรแกรม');
                }
            }, 320);
        };

        if (!isPreview && !isObs && menuEl) {
            // Primary right-click handler
            document.addEventListener('contextmenu', (e) => {
                if (e.target && e.target.closest && e.target.closest('input, textarea')) return;
                e.preventDefault();
                lastCtxAt = Date.now();
                openCastContextMenu(e.clientX, e.clientY);
            });

            // Fallback for locked-down Edge Kiosk builds where native contextmenu event may be suppressed
            document.addEventListener('mouseup', (e) => {
                if (e.button !== 2) return;
                if (e.target && e.target.closest && e.target.closest('input, textarea')) return;
                const cx = e.clientX;
                const cy = e.clientY;
                setTimeout(() => {
                    if ((Date.now() - lastCtxAt) > 150) {
                        openCastContextMenu(cx, cy);
                    }
                }, 40);
            });

            // Dismiss menu on left-click outside, Escape, or blur
            document.addEventListener('mousedown', (e) => {
                if (e.button === 0 && menuEl.classList.contains('is-open') && !menuEl.contains(e.target)) {
                    hideCastContextMenu();
                }
            });
            document.addEventListener('keydown', (e) => {
                if (e.key === 'Escape' && menuEl.classList.contains('is-open')) {
                    e.preventDefault();
                    hideCastContextMenu();
                }
            });
            window.addEventListener('blur', hideCastContextMenu);

            menuEl.addEventListener('click', (e) => {
                const btn = e.target && e.target.closest ? e.target.closest('[data-ctx-action]') : null;
                if (!btn) return;
                const act = btn.getAttribute('data-ctx-action');
                hideCastContextMenu();
                if (act === 'exit_app') {
                    window.closeCastApp();
                } else if (act === 'switch_room') {
                    window.location.replace('cast.php' + (isAppFlag ? '?app=1' : ''));
                } else if (act === 'fullscreen') {
                    if (typeof window.toggleFullscreen === 'function') {
                        window.toggleFullscreen();
                    }
                } else if (act === 'reload') {
                    window.location.replace(window.location.href);
                }
            });
        }
    })();
    </script>
</body>
</html>

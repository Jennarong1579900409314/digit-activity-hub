<?php
require_once __DIR__ . '/../../config/security.php';
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/cast_helper.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$initialOverrides = [];
if (!empty($_GET['slide']) && in_array((string)$_GET['slide'], digit_cast_allowed_slides(), true)) {
    $initialOverrides['slide'] = (string)$_GET['slide'];
}
if (!empty($_GET['activity_id'])) {
    $initialOverrides['activity_id'] = (int)$_GET['activity_id'];
    if (empty($initialOverrides['slide'])) {
        $initialOverrides['slide'] = 'live_board';
    }
}
if (!empty($_GET['year'])) {
    $initialOverrides['year_filter'] = (string)$_GET['year'];
}

// Reuse requested ?room=XXXXXX or admin's existing active session room, else create a fresh 6-digit room
$requestedRoomCode = digit_cast_normalize_room_code($_GET['room'] ?? '');
$sessionRoomCode = digit_cast_normalize_room_code($_SESSION['digit_cast_room_code'] ?? '');
$room = ($requestedRoomCode !== '') ? digit_cast_get_room($requestedRoomCode) : null;
if (!$room && $sessionRoomCode !== '') {
    $room = digit_cast_get_room($sessionRoomCode);
}
if ($room && !empty($initialOverrides)) {
    $room = digit_cast_update_room($room['code'], $initialOverrides) ?: $room;
}
if (!$room) {
    $room = digit_cast_create_room($initialOverrides, (string)($_SESSION['admin_user'] ?? 'admin'));
}
$_SESSION['digit_cast_room_code'] = $room['code'];

$roomCode = $room['code'];
$state = $room['state'];
$state['signage'] = digit_cast_sanitize_signage($state['signage'] ?? []);
$connectedDisplaysInit = digit_cast_count_display_clients($roomCode);
$castUrl = app_absolute_url('cast.php?room=' . $roomCode);
$pairUrl = app_absolute_url('cast.php');
$checkinBaseUrl = app_absolute_url('checkin.php');
$currentTheme = (($state['theme'] ?? 'light') === 'dark') ? 'dark' : 'light';

$signagePresets = digit_cast_load_signage_presets();
$signageImages = digit_cast_list_signage_images();
$signageVideos = digit_cast_list_signage_videos();
$signageDocs = digit_cast_list_signage_docs();
$ffmpegAvailable = (digit_cast_ffmpeg_path() !== '');

// Load activities list & available years for dropdowns
$activitiesOptions = [];
$yearOptions = [];
try {
    $stmtAct = $pdo->query("
        SELECT id, title, date, end_date, location, status, COALESCE(allow_external, 0) AS allow_external,
               (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = activities.id) AS checkin_count
        FROM activities
        WHERE is_deleted = 0
        ORDER BY CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC, date DESC, id DESC
        LIMIT 30
    ");
    $activitiesOptions = $stmtAct ? $stmtAct->fetchAll(PDO::FETCH_ASSOC) : [];

    $stmtYr = $pdo->query("SELECT DISTINCT YEAR(date) AS y FROM activities WHERE is_deleted = 0 AND date IS NOT NULL AND date >= '2020-01-01' ORDER BY y DESC");
    foreach (($stmtYr ? $stmtYr->fetchAll(PDO::FETCH_COLUMN) : []) as $yAd) {
        if (is_numeric($yAd) && (int)$yAd >= 2020) {
            $yearOptions[] = (string)((int)$yAd + 543);
        }
    }
} catch (Throwable $e) {}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ศูนย์นำเสนอขึ้นจอ (Executive Cast Studio) | DIGIT.ADMIN</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous"></script>
    <script src="../../assets/js/qrcode.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@500;700;800;900&family=Prompt:wght@300;400;500;600;700;800&display=swap');

        body {
            font-family: 'Prompt', sans-serif;
            background: linear-gradient(180deg, #f8fafc 0%, #f1f5f9 100%);
            overflow: hidden;
        }
        .font-outfit { font-family: 'Outfit', sans-serif; }

        /* Studio Container & Cards */
        .studio-shell {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            flex-direction: column;
            gap: 18px;
        }
        .studio-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 22px;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04), 0 10px 28px -18px rgba(15, 23, 42, 0.14);
        }

        /* Hero Top Bar */
        .studio-hero {
            position: relative;
            overflow: hidden;
            padding: 20px 24px;
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 16px 24px;
        }
        .studio-hero::before {
            content: '';
            position: absolute;
            top: 0; left: 0; right: 0;
            height: 3.5px;
            background: linear-gradient(90deg, #4f46e5 0%, #0284c7 52%, #f15927 100%);
        }
        .studio-hero-title {
            font-size: clamp(1.22rem, 1.75vw, 1.62rem);
            font-weight: 800;
            color: #0f172a;
            line-height: 1.25;
            letter-spacing: -0.01em;
            margin: 0;
        }
        .studio-hero-actions {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .studio-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            height: 42px;
            padding: 0 16px;
            border-radius: 13px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            border: 1px solid transparent;
            transition: transform 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease, border-color 0.16s ease;
            white-space: nowrap;
        }
        .studio-btn:hover { transform: translateY(-1px); }
        .studio-btn-hero {
            background: linear-gradient(135deg, #4f46e5 0%, #2563eb 100%);
            color: #ffffff;
            padding: 0 18px;
            box-shadow: 0 10px 22px -10px rgba(79, 70, 229, 0.65);
        }
        .studio-btn-hero:hover { filter: brightness(1.05); }
        .studio-btn-hero.is-casting {
            background: linear-gradient(135deg, #059669 0%, #0d9488 100%);
            box-shadow: 0 10px 22px -10px rgba(5, 150, 105, 0.6);
        }
        .studio-btn-orange {
            background: linear-gradient(135deg, #f15927 0%, #ea580c 100%);
            color: #ffffff;
            box-shadow: 0 10px 22px -10px rgba(241, 89, 39, 0.6);
        }
        .studio-btn-orange:hover { filter: brightness(1.05); }
        .studio-btn-emerald {
            background: linear-gradient(135deg, #059669 0%, #10b981 100%);
            color: #ffffff;
            box-shadow: 0 10px 20px -10px rgba(5, 150, 105, 0.55);
        }
        .studio-btn-dark {
            background: #0f172a;
            color: #ffffff;
            box-shadow: 0 8px 18px -10px rgba(15, 23, 42, 0.45);
        }
        .studio-btn-dark:hover { background: #1e293b; }
        .studio-btn-soft {
            background: #f8fafc;
            border-color: #e2e8f0;
            color: #334155;
        }
        .studio-btn-soft:hover {
            background: #eef2ff;
            border-color: #c7d2fe;
            color: #3730a3;
        }

        /* Main Stage + Right Studio Panel Grid */
        .studio-main-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
            align-items: stretch;
        }
        @media (min-width: 1120px) {
            .studio-main-grid {
                grid-template-columns: minmax(0, 1.72fr) minmax(320px, 1fr);
            }
        }

        /* Live Stage Monitor Card */
        .studio-monitor-card {
            padding: 16px 18px 14px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            min-width: 0;
        }
        .studio-stage-bar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
        }
        .studio-transport {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px;
            border-radius: 13px;
            background: #f8fafc;
            border: 1px solid #e2e8f0;
        }
        .transport-btn {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            height: 31px;
            padding: 0 11px;
            border-radius: 9px;
            font-size: 12px;
            font-weight: 600;
            border: 1px solid transparent;
            cursor: pointer;
            transition: all 0.15s ease;
            white-space: nowrap;
        }
        .transport-btn-ghost {
            background: #ffffff;
            border-color: #e2e8f0;
            color: #334155;
        }
        .transport-btn-ghost:hover { border-color: #818cf8; color: #4338ca; }
        .transport-btn-primary {
            background: #4f46e5;
            color: #ffffff;
        }
        .transport-btn-primary:hover { background: #4338ca; }
        .transport-btn-amber {
            background: #fffbeb;
            border-color: #fde68a;
            color: #b45309;
        }
        .transport-btn-amber:hover { background: #fef3c7; }
        .transport-btn-amber.is-paused {
            background: #f59e0b;
            border-color: #f59e0b;
            color: #ffffff;
        }

        .cast-preview-shell {
            position: relative;
            width: 100%;
            aspect-ratio: 16 / 9;
            border-radius: 16px;
            overflow: hidden;
            background: #f8fafc;
            border: 1.5px solid #cbd5e1;
            box-shadow: 0 16px 34px -18px rgba(15, 23, 42, 0.25);
        }
        .cast-preview-iframe {
            width: 1280px;
            height: 720px;
            border: 0;
            transform-origin: top left;
            pointer-events: auto;
            display: block;
        }

        /* Right Panel: Pairing + Quick Display Setup */
        .studio-side-card {
            padding: 18px;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 16px;
            min-width: 0;
        }
        .pair-box {
            display: flex;
            align-items: center;
            gap: 14px;
            padding: 14px;
            border-radius: 16px;
            background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
            border: 1px solid #dbeafe;
        }
        .pair-qr-wrap {
            background: #ffffff;
            padding: 7px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
            flex-shrink: 0;
        }
        .pair-code-num {
            font-family: 'Outfit', monospace;
            font-size: clamp(1.5rem, 2vw, 1.9rem);
            font-weight: 900;
            letter-spacing: 0.12em;
            color: #3730a3;
            line-height: 1.1;
            font-variant-numeric: tabular-nums;
            white-space: nowrap;
        }

        /* Segmented Control */
        .theme-segmented {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 4px;
            padding: 4px;
            border-radius: 12px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
        }
        .theme-seg-btn {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            height: 34px;
            border-radius: 9px;
            border: 0;
            background: transparent;
            color: #64748b;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .theme-seg-btn.is-active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.14);
        }

        /* Form Inputs */
        .studio-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #475569;
            margin-bottom: 5px;
        }
        .studio-input {
            width: 100%;
            height: 39px;
            padding: 0 12px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Prompt', sans-serif;
            font-size: 13px;
            font-weight: 500;
            outline: none;
            transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
        }
        .studio-textarea {
            width: 100%;
            padding: 9px 12px;
            border-radius: 12px;
            border: 1px solid #e2e8f0;
            background: #f8fafc;
            color: #0f172a;
            font-family: 'Prompt', sans-serif;
            font-size: 13px;
            font-weight: 500;
            outline: none;
            resize: vertical;
            min-height: 64px;
            line-height: 1.45;
            transition: border-color 0.16s ease, background-color 0.16s ease, box-shadow 0.16s ease;
        }
        .studio-input:focus,
        .studio-textarea:focus {
            background: #ffffff;
            border-color: #6366f1;
            box-shadow: 0 0 0 3px rgba(99, 102, 241, 0.15);
        }

        /* Symmetric 8-Slide Deck Grid (Exact 4x2 on Desktop, 2x4 on Tablet, 1-col Mobile!) */
        .studio-deck-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
        @media (min-width: 640px) {
            .studio-deck-grid {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1024px) {
            .studio-deck-grid {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }

        .slide-tile {
            position: relative;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            border-radius: 16px;
            padding: 14px 15px;
            text-align: left;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            gap: 8px;
            min-width: 0;
            transition: border-color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease, background 0.18s ease;
        }
        .slide-tile:hover {
            border-color: #818cf8;
            transform: translateY(-2px);
            box-shadow: 0 10px 24px -14px rgba(79, 70, 229, 0.28);
        }
        .slide-tile.is-active {
            border-color: #4f46e5;
            background: linear-gradient(135deg, #eef2ff 0%, #f5f3ff 100%);
            box-shadow: 0 10px 24px -12px rgba(79, 70, 229, 0.36);
        }
        .slide-tile .slide-active-dot {
            display: none;
            align-items: center;
            gap: 4px;
            padding: 2px 8px;
            border-radius: 999px;
            background: #4f46e5;
            color: #ffffff;
            font-size: 10.5px;
            font-weight: 700;
        }
        .slide-tile.is-active .slide-active-dot {
            display: inline-flex;
        }
        .slide-tile.is-active .slide-num-pill {
            display: none;
        }
        .slide-tile-signage {
            border-color: #fed7c3;
            background: linear-gradient(135deg, #ffffff 0%, #fff7ed 100%);
        }
        .slide-tile-signage:hover {
            border-color: #f15927;
        }
        .slide-tile-signage.is-active {
            border-color: #f15927;
            background: linear-gradient(135deg, #fff1eb 0%, #ffedd5 100%);
            box-shadow: 0 10px 24px -12px rgba(241, 89, 39, 0.36);
        }
        .slide-tile-signage.is-active .slide-active-dot {
            background: #f15927;
        }

        /* Event Signage Studio Editor */
        .signage-studio-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 18px;
            align-items: start;
        }
        @media (min-width: 1040px) {
            .signage-studio-grid {
                grid-template-columns: minmax(0, 1.48fr) minmax(310px, 1fr);
            }
        }
        .signage-mode-tabs {
            display: inline-flex;
            flex-wrap: wrap;
            gap: 5px;
            padding: 4px;
            border-radius: 14px;
            background: #f1f5f9;
            border: 1px solid #e2e8f0;
        }
        .signage-mode-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 7px 14px;
            border-radius: 10px;
            border: 0;
            background: transparent;
            color: #64748b;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.16s ease;
        }
        .signage-mode-btn.is-active {
            background: #ffffff;
            color: #0f172a;
            box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.14);
        }
        .signage-form-2col {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 12px;
        }
        @media (min-width: 640px) {
            .signage-form-2col {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        .signage-swatch-grid {
            display: grid;
            grid-template-columns: repeat(2, minmax(0, 1fr));
            gap: 8px;
        }
        @media (min-width: 640px) {
            .signage-swatch-grid {
                grid-template-columns: repeat(3, minmax(0, 1fr));
            }
        }
        .swatch-btn {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 8px 10px;
            border-radius: 12px;
            border: 1.5px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
            text-align: left;
        }
        .swatch-btn:hover { border-color: #94a3b8; }
        .swatch-btn.is-active {
            border-color: #f15927;
            background: #fff7ed;
            color: #9a3412;
            box-shadow: 0 4px 12px -6px rgba(241, 89, 39, 0.35);
        }
        .swatch-dot {
            width: 18px;
            height: 18px;
            border-radius: 999px;
            flex-shrink: 0;
            border: 1.5px solid rgba(15, 23, 42, 0.15);
        }
        .signage-gallery-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(126px, 1fr));
            gap: 10px;
        }
        .signage-thumb {
            position: relative;
            aspect-ratio: 16 / 9;
            border-radius: 12px;
            overflow: hidden;
            border: 2px solid #e2e8f0;
            background: #0f172a;
            cursor: pointer;
            transition: border-color 0.15s ease, transform 0.15s ease;
        }
        .signage-thumb:hover { transform: translateY(-1px); border-color: #818cf8; }
        .signage-thumb.is-selected { border-color: #f15927; box-shadow: 0 0 0 3px rgba(241, 89, 39, 0.22); }
        .signage-thumb img,
        .signage-thumb video { width: 100%; height: 100%; object-fit: cover; display: block; }
        .signage-vid-badge {
            position: absolute;
            left: 5px;
            bottom: 5px;
            padding: 2px 7px;
            border-radius: 999px;
            background: rgba(15, 23, 42, 0.82);
            color: #ffffff;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.03em;
            pointer-events: none;
        }
        .video-progress-track {
            width: 100%;
            height: 8px;
            border-radius: 999px;
            background: #e2e8f0;
            overflow: hidden;
        }
        .video-progress-bar {
            height: 100%;
            width: 0%;
            border-radius: 999px;
            background: linear-gradient(90deg, #4f46e5, #f15927);
            transition: width 0.18s ease;
        }
        .signage-thumb-del {
            position: absolute;
            top: 5px;
            right: 5px;
            width: 24px;
            height: 24px;
            border-radius: 999px;
            border: 0;
            background: rgba(15, 23, 42, 0.78);
            color: #ffffff;
            font-size: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
        }
        .signage-thumb-del:hover { background: #dc2626; }
        .signage-preset-list {
            display: flex;
            flex-direction: column;
            gap: 9px;
            max-height: 440px;
            overflow-y: auto;
            padding-right: 2px;
        }
        .signage-preset-card {
            padding: 12px 13px;
            border-radius: 15px;
            border: 1.5px solid #e2e8f0;
            background: #f8fafc;
            display: flex;
            flex-direction: column;
            gap: 8px;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }
        .signage-preset-card.is-active {
            border-color: #f15927;
            background: #fff7ed;
        }
        .preset-mini-btn {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 5px 10px;
            border-radius: 9px;
            font-size: 11.5px;
            font-weight: 600;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .preset-mini-btn:hover { border-color: #6366f1; color: #4338ca; }
        .preset-mini-btn-cast {
            background: #f15927;
            border-color: #f15927;
            color: #ffffff;
        }
        .preset-mini-btn-cast:hover { background: #dc4b1b; border-color: #dc4b1b; color: #ffffff; }

        .countdown-chip {
            padding: 6px 12px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #334155;
            font-size: 12px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.14s ease;
        }
        .countdown-chip:hover { border-color: #f15927; color: #c2410c; background: #fff7ed; }

        /* Announcement & Title Bar Grid */
        .studio-announce-grid {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 14px;
            align-items: end;
        }
        @media (min-width: 900px) {
            .studio-announce-grid {
                grid-template-columns: minmax(0, 1fr) minmax(0, 1.35fr);
            }
        }
        .announce-input-row {
            display: flex;
            flex-wrap: wrap;
            gap: 8px;
            align-items: center;
        }
        .announce-input-row .studio-input {
            flex: 1 1 220px;
            min-width: 0;
        }

        /* Mobile Refinements */
        @media (max-width: 640px) {
            .studio-hero {
                padding: 16px;
                border-radius: 18px;
            }
            .studio-hero-actions {
                width: 100%;
            }
            .studio-hero-actions .studio-btn-hero {
                flex: 1 1 100%;
            }
            .studio-hero-actions .studio-btn-dark,
            .studio-hero-actions .studio-btn-soft {
                flex: 1 1 calc(50% - 4px);
            }
            .studio-monitor-card,
            .studio-side-card {
                padding: 14px;
                border-radius: 18px;
            }
            .pair-box {
                padding: 12px;
                gap: 12px;
            }
        }
    </style>
</head>
<body class="flex h-screen text-slate-800">
    <?php include '../../includes/sidebar.php'; ?>

    <div class="flex-1 flex flex-col min-w-0 h-screen overflow-hidden">
        <!-- Mobile Header -->
        <header class="md:hidden bg-white border-b border-slate-200 p-4 flex items-center justify-between z-20 shrink-0">
            <div class="flex items-center gap-3">
                <button type="button" onclick="document.getElementById('admin-sidebar').classList.remove('hidden'); document.getElementById('admin-sidebar-overlay').classList.remove('hidden')" class="p-2 bg-slate-100 text-slate-600 rounded-xl">
                    <i class="ph-bold ph-list text-xl"></i>
                </button>
                <h1 class="text-base font-bold text-slate-900">นำเสนอขึ้นจอ (Cast Studio)</h1>
            </div>
            <a href="../logout.php" class="p-2 bg-red-50 text-red-600 rounded-xl"><i class="ph-bold ph-sign-out text-lg"></i></a>
        </header>

        <main class="flex-1 overflow-y-auto p-4 sm:p-6">
            <div class="studio-shell">

                <!-- 1. Executive Studio Header Bar -->
                <section class="studio-card studio-hero">
                    <div style="min-width:0;flex:1 1 360px;">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-bold tracking-wide">
                                <i class="ph-bold ph-screencast text-sm"></i>
                                <span>EXECUTIVE CAST STUDIO</span>
                            </span>
                            <button type="button" onclick="copyRoomCode()" title="คลิกเพื่อคัดลอกรหัสห้อง 6 หลัก" class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full bg-emerald-50 hover:bg-emerald-100 border border-emerald-200 text-emerald-700 text-[11px] font-bold cursor-pointer transition-colors">
                                <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                <span>ห้อง #<span id="heroRoomCodePill" class="font-outfit"><?= htmlspecialchars($roomCode) ?></span></span>
                                <i class="ph-bold ph-copy text-xs"></i>
                            </button>
                            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px] font-semibold">
                                <i class="ph-bold ph-shield-check text-emerald-600"></i> ปลอดภัยตาม PDPA
                            </span>
                        </div>
                        <h1 class="studio-hero-title">นำเสนอผู้บริหารและประชาสัมพันธ์ขึ้นจอ TV / โปรเจกเตอร์</h1>
                        <p class="text-xs sm:text-sm text-slate-500 mt-1 mb-0">
                            ควบคุมสไลด์สถิติผู้บริหาร สิทธิฝึกประสบการณ์ รายการร้องเรียน จอ QR เช็กชื่อสด และป้ายงาน/แบ็คดรอปดิจิทัลได้แบบเรียลไทม์
                        </p>
                    </div>

                    <div class="studio-hero-actions">
                        <button type="button" id="btnNativeCast" onclick="startNativeCast()" class="studio-btn studio-btn-hero">
                            <i class="ph-bold ph-screencast text-lg"></i>
                            <span id="btnNativeCastLabel">Cast ขึ้นจอ TV / โปรเจกเตอร์</span>
                        </button>
                        <button type="button" onclick="openDisplayWindow()" class="studio-btn studio-btn-dark">
                            <i class="ph-bold ph-monitor-play text-base"></i>
                            <span>เปิดเต็มหน้าจอ</span>
                        </button>
                        <button type="button" onclick="openObsExportModal()" class="studio-btn studio-btn-soft" style="border-color:#c7d2fe;background:#eef2ff;color:#3730a3;" title="คัดลอกลิงก์โหมดออกอากาศ 16:9 สำหรับ OBS Studio">
                            <i class="ph-bold ph-video-camera text-base"></i>
                            <span>OBS (16:9)</span>
                        </button>
                        <button type="button" onclick="openDesktopAppInstallerModal()" class="studio-btn studio-btn-soft" style="border-color:#a7f3d0;background:#ecfdf5;color:#047857;" title="ติดตั้งแอป DIGIT Cast ลงคอมพิวเตอร์เครื่องที่ 2">
                            <i class="ph-bold ph-desktop text-base"></i>
                            <span>ติดตั้งแอป (PC)</span>
                        </button>
                        <button type="button" onclick="copyCastUrl()" class="studio-btn studio-btn-soft" title="คัดลอกลิงก์เปิดจอแสดงผล">
                            <i class="ph-bold ph-link text-base"></i>
                            <span>คัดลอกลิงก์</span>
                        </button>
                    </div>
                </section>

                <!-- 2. Main Studio Stage (Left: 16:9 Live Monitor | Right: Pairing & Quick Setup) -->
                <section class="studio-main-grid">

                    <!-- Left: 16:9 Live Monitor -->
                    <div class="studio-card studio-monitor-card">
                        <div class="studio-stage-bar">
                            <div class="flex flex-wrap items-center gap-2 min-w-0">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold">
                                    <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                    <span>แสดงผลสด</span>
                                </span>
                                <span id="activeSlideIndicator" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-700 text-xs font-semibold">
                                    สไลด์ 2/8 • ภาพรวมยุทธศาสตร์คณะ
                                </span>
                                <span id="connectedDisplaysBadge" class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-500 text-xs font-semibold" title="จำนวนหน้าจอเครื่องที่ 2 (TV/โปรเจกเตอร์/แท็บเล็ต) ที่เชื่อมต่อห้องนี้อยู่">
                                    <i class="ph-bold ph-television"></i>
                                    <span id="connectedDisplaysText">รอจอที่ 2 เชื่อมต่อ</span>
                                </span>
                                <span id="castConnBadge" class="hidden inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold">
                                    <i class="ph-fill ph-screencast"></i> เชื่อมต่อจอ Cast แล้ว
                                </span>
                            </div>

                            <div class="studio-transport">
                                <button type="button" onclick="stepSlide(-1)" class="transport-btn transport-btn-ghost" title="สไลด์ก่อนหน้า (ลูกศรซ้าย)">
                                    <i class="ph-bold ph-caret-left"></i> ก่อนหน้า
                                </button>
                                <button type="button" onclick="stepSlide(1)" class="transport-btn transport-btn-primary" title="สไลด์ถัดไป (ลูกศรขวา)">
                                    ถัดไป <i class="ph-bold ph-caret-right"></i>
                                </button>
                                <button type="button" id="btnStandby" onclick="toggleStandby()" class="transport-btn transport-btn-amber" title="สลับไปหน้าพักจอ (Cover)">
                                    <i class="ph-bold ph-pause-circle"></i> <span>พักจอ</span>
                                </button>
                            </div>
                        </div>

                        <div class="cast-preview-shell" id="previewShell">
                            <iframe id="castPreviewFrame" src="../../cast.php?room=<?= urlencode($roomCode) ?>&amp;preview=1" class="cast-preview-iframe" title="Live Cast Preview"></iframe>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-slate-400 pt-0.5">
                            <span class="inline-flex items-center gap-1.5">
                                <i class="ph-bold ph-cursor-click text-indigo-500"></i>
                                คลิกที่การ์ดหรือตัวเลขบนพรีวิวเพื่อเปิดดูรายละเอียดได้เหมือนหน้าจอจริง
                            </span>
                            <span class="hidden sm:inline-flex items-center gap-1 text-slate-400">
                                คีย์ลัด: <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-semibold text-[11px]">←</kbd> <kbd class="px-1.5 py-0.5 rounded bg-slate-100 border border-slate-200 text-slate-600 font-semibold text-[11px]">→</kbd> เปลี่ยนสไลด์
                            </span>
                        </div>
                    </div>

                    <!-- Right: Smart TV Pairing + Quick Display Setup -->
                    <aside class="studio-card studio-side-card">
                        <div>
                            <div class="flex items-center justify-between gap-2 mb-3">
                                <h2 class="text-xs font-bold uppercase tracking-wider text-indigo-600 flex items-center gap-1.5 m-0">
                                    <i class="ph-bold ph-television text-base"></i>
                                    <span>จับคู่ Smart TV / คอมห้องประชุม</span>
                                </h2>
                                <div class="flex items-center gap-2.5 shrink-0">
                                    <button type="button" onclick="joinExistingRoom()" class="text-xs text-slate-500 hover:text-indigo-600 inline-flex items-center gap-1 cursor-pointer font-semibold transition-colors" title="กรอกรหัสห้อง 6 หลักที่มีอยู่แล้วเพื่อร่วมควบคุมจอเดียวกัน">
                                        <i class="ph-bold ph-plugs-connected"></i> เชื่อมห้องเดิม
                                    </button>
                                    <button type="button" onclick="regenerateRoom()" class="text-xs text-slate-500 hover:text-indigo-600 inline-flex items-center gap-1 cursor-pointer font-semibold transition-colors" title="สร้างรหัสห้อง 6 หลักใหม่">
                                        <i class="ph-bold ph-arrows-clockwise"></i> เปลี่ยนรหัส
                                    </button>
                                </div>
                            </div>

                            <div class="pair-box">
                                <div class="pair-qr-wrap">
                                    <div id="pairQrBox" style="width:86px;height:86px;"></div>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-[11px] font-semibold text-slate-500">รหัสห้องนำเสนอ (อายุ 8 ชม.)</div>
                                    <div id="roomCodeDisplay" class="pair-code-num mt-0.5"><?= htmlspecialchars(substr($roomCode, 0, 3) . ' ' . substr($roomCode, 3, 3)) ?></div>
                                    <div class="flex items-center gap-2 mt-2">
                                        <button type="button" onclick="copyRoomCode()" class="px-2.5 py-1 rounded-lg bg-white hover:bg-indigo-50 border border-indigo-200 text-indigo-700 text-[11px] font-bold inline-flex items-center gap-1 cursor-pointer transition-colors">
                                            <i class="ph-bold ph-copy"></i> คัดลอกรหัส
                                        </button>
                                        <span class="text-[11px] text-slate-500 truncate" title="<?= htmlspecialchars($pairUrl) ?>">/cast.php</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="space-y-3.5 pt-3 border-t border-slate-100">
                            <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                <i class="ph-bold ph-sliders-horizontal text-indigo-600 text-base"></i>
                                <span>ตั้งค่าการแสดงผล (อัปเดตสดทันที)</span>
                            </div>

                            <div>
                                <label class="studio-label">ธีมสีหน้าจอนำเสนอหลัก</label>
                                <input type="hidden" id="ctrlTheme" value="<?= htmlspecialchars($currentTheme) ?>">
                                <div class="theme-segmented" role="group" aria-label="เลือกธีมสีหน้าจอ">
                                    <button type="button" id="themeBtnLight" onclick="setThemeMode('light')" class="theme-seg-btn <?= $currentTheme !== 'dark' ? 'is-active' : '' ?>">
                                        <i class="ph-fill ph-sun text-amber-500 text-base"></i>
                                        <span>สีขาว (White)</span>
                                    </button>
                                    <button type="button" id="themeBtnDark" onclick="setThemeMode('dark')" class="theme-seg-btn <?= $currentTheme === 'dark' ? 'is-active' : '' ?>">
                                        <i class="ph-fill ph-moon-stars text-indigo-500 text-base"></i>
                                        <span>สีเข้ม (Dark)</span>
                                    </button>
                                </div>
                            </div>

                            <div>
                                <label for="ctrlYear" class="studio-label">ตัวกรองปี พ.ศ. ของข้อมูลกิจกรรม</label>
                                <select id="ctrlYear" onchange="pushControlState()" class="studio-input">
                                    <option value="">ทุกปีการศึกษา (ภาพรวมสะสม)</option>
                                    <?php foreach ($yearOptions as $yr): ?>
                                    <option value="<?= htmlspecialchars($yr) ?>" <?= ($state['year_filter'] ?? '') === $yr ? 'selected' : '' ?>>ปี พ.ศ. <?= htmlspecialchars($yr) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div>
                                <label for="ctrlDisplayRes" class="studio-label">ความละเอียดการแสดงผลหน้าจอ Cast (ทุกจอในห้องนี้)</label>
                                <select id="ctrlDisplayRes" onchange="pushControlState(true)" class="studio-input">
                                    <?php
                                    $resOptions = [
                                        'auto' => 'อัตโนมัติ (ตามขนาดหน้าจอจริง)',
                                        '1280x720' => 'HD 1280×720 (16:9) — ตัวอักษรใหญ่ เหมาะจอเล็ก/OBS เบา',
                                        '1920x1080' => 'Full HD 1920×1080 (16:9) — มาตรฐานทีวี/โปรเจกเตอร์',
                                        '2560x1440' => 'QHD 2560×1440 (16:9) — รายละเอียดละเอียดขึ้น',
                                        '3840x2160' => '4K 3840×2160 (16:9) — ทีวีจอใหญ่ / ห้องประชุมใหญ่',
                                    ];
                                    $curRes = (string)($state['display_res'] ?? 'auto');
                                    foreach ($resOptions as $rv => $rl): ?>
                                    <option value="<?= htmlspecialchars($rv) ?>" <?= $curRes === $rv ? 'selected' : '' ?>><?= htmlspecialchars($rl) ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <div class="text-[11px] text-slate-500 mt-1 leading-relaxed">
                                    ล็อกขนาดเลย์เอาต์เป็นความละเอียดที่เลือกแล้วย่อ/ขยายพอดีจอ (สัดส่วน 16:9) — หากต้องการตั้งเฉพาะบางเครื่อง ให้ต่อท้ายลิงก์ด้วย <code class="text-indigo-600 font-semibold">&amp;res=1920x1080</code>
                                </div>
                            </div>

                            <div class="p-3 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-3">
                                <label class="flex items-center gap-2.5 cursor-pointer select-none min-w-0">
                                    <input type="checkbox" id="ctrlAutoplay" onchange="pushControlState()" <?= !empty($state['autoplay']) ? 'checked' : '' ?> class="w-4 h-4 rounded text-indigo-600 border-slate-300 shrink-0">
                                    <div class="min-w-0">
                                        <div class="text-xs font-bold text-slate-800 truncate">สลับสไลด์อัตโนมัติ (Signage)</div>
                                        <div class="text-[11px] text-slate-500 truncate">เหมาะเปิดประชาสัมพันธ์หน้าคณะ</div>
                                    </div>
                                </label>
                                <select id="ctrlInterval" onchange="pushControlState()" class="px-2.5 py-1.5 rounded-lg border border-slate-200 bg-white text-xs font-bold text-slate-700 outline-none shrink-0">
                                    <?php foreach ([10, 15, 20, 30, 45, 60] as $sec): ?>
                                    <option value="<?= $sec ?>" <?= (int)($state['interval_sec'] ?? 20) === $sec ? 'selected' : '' ?>><?= $sec ?> วิ</option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        </div>

                        <p class="text-[11px] text-slate-500 leading-relaxed m-0 pt-2 border-t border-slate-100">
                            <i class="ph-bold ph-info text-indigo-500 mr-1"></i>
                            เปิด <code class="text-indigo-600 font-semibold"><?= htmlspecialchars($pairUrl) ?></code> บนทีวีหรือสแกน QR แล้วกรอกรหัส 6 หลัก หรือกด <strong class="text-slate-700">Cast ขึ้นจอ</strong> ด้านบน
                        </p>
                    </aside>
                </section>

                <!-- 3. Full-Width Symmetric 8-Slide Deck (Perfect 4x2 Grid!) -->
                <section class="studio-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                        <h2 class="text-sm sm:text-base font-bold text-slate-900 flex items-center gap-2 m-0">
                            <i class="ph-bold ph-slideshow text-indigo-600 text-xl"></i>
                            <span>ชุดสไลด์นำเสนอ 8 หน้า (คลิกสลับขึ้นจอทันที)</span>
                        </h2>
                        <span class="text-xs text-slate-400">ครบทั้งรายงานผู้บริหาร + จอ QR เช็กชื่อสด + ป้ายงาน/แบ็คดรอปดิจิทัล</span>
                    </div>

                    <div class="studio-deck-grid" id="slideDeckGrid">
                        <button type="button" class="slide-tile" data-slide="cover" onclick="selectSlide('cover')">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-sparkle text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">01</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">หน้าปกนำเสนอผู้บริหาร</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">ปกต้อนรับ โลโก้ DiGiT และ 4 ตัวเลขสำคัญ</div>
                            </div>
                        </button>

                        <button type="button" class="slide-tile" data-slide="overview" onclick="selectSlide('overview')">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-chart-bar text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">02</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">ภาพรวมยุทธศาสตร์คณะ</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">KPI หลัก, นศ.แยกสาขา และแนวโน้มกิจกรรม</div>
                            </div>
                        </button>

                        <button type="button" class="slide-tile" data-slide="activities" onclick="selectSlide('activities')">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-trophy text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">03</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">กิจกรรม & ผลประเมิน</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">Top 5 กิจกรรม และคะแนน Mean / SD รวม</div>
                            </div>
                        </button>

                        <button type="button" class="slide-tile" data-slide="eligibility" onclick="selectSlide('eligibility')">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-certificate text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">04</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">สรุปสิทธิฝึกประสบการณ์</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">ผ่านเกณฑ์, ความคืบหน้าแยกสาขา/ชั้นปี</div>
                            </div>
                        </button>

                        <button type="button" class="slide-tile" data-slide="alumni" onclick="selectSlide('alumni')">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-briefcase text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">05</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">ศิษย์เก่า & ตลาดแรงงาน</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">อัตราการมีงานทำ, สถานประกอบการ, นายจ้าง</div>
                            </div>
                        </button>

                        <button type="button" class="slide-tile" data-slide="services" onclick="selectSlide('services')">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-purple-50 text-purple-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-megaphone text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">06</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">บริการดิจิทัล & ร้องเรียน</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">รายการร้องเรียนและสถานะ, Transcript PDF</div>
                            </div>
                        </button>

                        <!-- Slide 7: Live QR Board with inline selector -->
                        <div role="button" tabindex="0" class="slide-tile" data-slide="live_board" onclick="selectSlide('live_board')" onkeydown="if(event.key==='Enter'||event.key===' '){event.preventDefault();selectSlide('live_board');}">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-teal-50 text-teal-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-qr-code text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-slate-400 font-outfit">07</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">จอ QR เช็กชื่อสด & ข่าวสาร</div>
                                <div class="pt-1.5" onclick="event.stopPropagation()">
                                    <select id="ctrlActivityId" onchange="onSelectLiveActivity()" aria-label="เลือกกิจกรรมสำหรับฉาย QR เช็กชื่อสด" class="studio-input" style="height:32px;font-size:11.5px;padding:0 8px;">
                                        <option value="0">📢 บอร์ดกิจกรรม + ข่าวรวม</option>
                                        <?php foreach ($activitiesOptions as $act): ?>
                                        <option value="<?= (int)$act['id'] ?>" <?= (int)($state['activity_id'] ?? 0) === (int)$act['id'] ? 'selected' : '' ?>>
                                            <?= ($act['status'] === 'open' ? '🟢 ' : '⚪ ') . htmlspecialchars(mb_substr($act['title'], 0, 34, 'UTF-8')) ?> (<?= (int)$act['checkin_count'] ?>)
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Slide 8: Custom Event Signage / Digital Backdrop -->
                        <button type="button" class="slide-tile slide-tile-signage" data-slide="event_signage" onclick="selectSlide('event_signage'); scrollToSignageStudio();">
                            <div class="flex items-center justify-between gap-2 w-full">
                                <span class="w-9 h-9 rounded-xl bg-orange-100 text-orange-600 flex items-center justify-center shrink-0"><i class="ph-bold ph-presentation-chart text-lg"></i></span>
                                <span class="slide-num-pill text-[11px] font-bold text-orange-600 font-outfit">08</span>
                                <span class="slide-active-dot"><i class="ph-fill ph-check-circle"></i> กำลังฉาย</span>
                            </div>
                            <div>
                                <div class="text-sm font-bold text-slate-900">ป้ายงาน & แบ็คดรอปดิจิทัล</div>
                                <div class="text-xs text-slate-500 mt-0.5 leading-snug">ป้ายข้อความ, โปสเตอร์เต็มจอ, นับถอยหลัง</div>
                            </div>
                        </button>
                    </div>
                </section>

                <!-- 4. Event Signage & Digital Backdrop Studio (Slide 8 Editor + Presets) -->
                <section id="signageStudioSection" class="studio-card p-5">
                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 mb-4 border-b border-slate-100">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-8 h-8 rounded-xl bg-orange-100 text-orange-600 inline-flex items-center justify-center shrink-0">
                                    <i class="ph-fill ph-presentation-chart text-lg"></i>
                                </span>
                                <h2 class="text-base font-bold text-slate-900 m-0">สตูดิโอป้ายงาน & แบ็คดรอปดิจิทัล (สไลด์ 8 — ปรับแก้สดขึ้นจอได้ทันที)</h2>
                            </div>
                            <p class="text-xs text-slate-500 mt-1 mb-0">
                                สร้างป้ายต้อนรับ ป้ายงานอบรม/พิธีเปิด โปสเตอร์เต็มจอ วิดีโอ/ฉากหลังเคลื่อนไหว (MP4/WebM/YouTube) หรือนาฬิกานับถอยหลังพักเบรก
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <button type="button" onclick="saveCurrentSignagePreset()" class="studio-btn studio-btn-soft" style="height:38px;padding:0 14px;font-size:12.5px;">
                                <i class="ph-bold ph-floppy-disk"></i>
                                <span>บันทึกเป็นป้ายเก็บไว้</span>
                            </button>
                            <button type="button" onclick="applySignageToScreen(true, true)" class="studio-btn studio-btn-orange" style="height:38px;padding:0 16px;font-size:12.5px;">
                                <i class="ph-bold ph-broadcast"></i>
                                <span>ฉายป้ายงานขึ้นจอ (สไลด์ 8)</span>
                            </button>
                        </div>
                    </div>

                    <div class="signage-studio-grid">
                        <!-- Left: Interactive Editor Form -->
                        <div class="space-y-4 min-w-0">
                            <!-- Mode Switcher + Clean Backdrop Toggle -->
                            <div class="flex flex-wrap items-center justify-between gap-3">
                                <div class="signage-mode-tabs" role="tablist" aria-label="โหมดป้ายงาน">
                                    <button type="button" class="signage-mode-btn" data-sg-mode="text" onclick="setSignageMode('text')">
                                        <i class="ph-bold ph-text-aa"></i> ป้ายข้อความ / พิธีการ
                                    </button>
                                    <button type="button" class="signage-mode-btn" data-sg-mode="poster" onclick="setSignageMode('poster')">
                                        <i class="ph-bold ph-image"></i> โปสเตอร์เต็มจอ
                                    </button>
                                    <button type="button" class="signage-mode-btn" data-sg-mode="video" onclick="setSignageMode('video')">
                                        <i class="ph-bold ph-film-strip"></i> วิดีโอ / เคลื่อนไหว
                                    </button>
                                    <button type="button" class="signage-mode-btn" data-sg-mode="document" onclick="setSignageMode('document')">
                                        <i class="ph-bold ph-presentation-chart"></i> เอกสาร / สไลด์ (PDF/PPTX)
                                    </button>
                                    <button type="button" class="signage-mode-btn" data-sg-mode="countdown" onclick="setSignageMode('countdown')">
                                        <i class="ph-bold ph-timer"></i> พักเบรก / นับถอยหลัง
                                    </button>
                                </div>

                                <label class="inline-flex items-center gap-2 px-3 py-2 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-700 cursor-pointer select-none">
                                    <input type="checkbox" id="sgHideChrome" onchange="onSignageFieldLiveChange()" class="w-4 h-4 rounded text-orange-600 border-slate-300">
                                    <span>เต็มจอแบ็คดรอป (ซ่อนแถบหัวด้านบน)</span>
                                </label>
                            </div>

                            <!-- Color Theme Swatches (for Text & Countdown modes) -->
                            <div id="sgStyleWrap">
                                <label class="studio-label">โทนสี / ฉากหลังป้ายงาน (รวมฉากหลังตึกคณะแบบหน้าล็อกอิน)</label>
                                <div class="signage-swatch-grid">
                                    <button type="button" class="swatch-btn" data-sg-style="building" onclick="setSignageStyle('building')">
                                        <span class="swatch-dot" style="background:linear-gradient(rgba(15,23,42,0.55),rgba(15,23,42,0.55)),url('../../assets/images/bg-splash.jpg') center/cover;"></span>
                                        <span>ตึกคณะ (แบบล็อกอิน)</span>
                                    </button>
                                    <button type="button" class="swatch-btn" data-sg-style="building_light" onclick="setSignageStyle('building_light')">
                                        <span class="swatch-dot" style="background:linear-gradient(rgba(255,255,255,0.55),rgba(255,255,255,0.55)),url('../../assets/images/bg-splash.jpg') center/cover;"></span>
                                        <span>ตึกคณะ (โทนสว่าง)</span>
                                    </button>
                                    <button type="button" class="swatch-btn" data-sg-style="digit" onclick="setSignageStyle('digit')">
                                        <span class="swatch-dot" style="background:linear-gradient(135deg,#f15927,#fbbf24);"></span>
                                        <span>อัตลักษณ์ DiGiT</span>
                                    </button>
                                    <button type="button" class="swatch-btn" data-sg-style="white" onclick="setSignageStyle('white')">
                                        <span class="swatch-dot" style="background:linear-gradient(135deg,#ffffff,#e0e7ff);"></span>
                                        <span>ขาวคลีน Executive</span>
                                    </button>
                                    <button type="button" class="swatch-btn" data-sg-style="royal" onclick="setSignageStyle('royal')">
                                        <span class="swatch-dot" style="background:linear-gradient(135deg,#1e1b4b,#38bdf8);"></span>
                                        <span>น้ำเงินทางการ</span>
                                    </button>
                                    <button type="button" class="swatch-btn" data-sg-style="gala" onclick="setSignageStyle('gala')">
                                        <span class="swatch-dot" style="background:linear-gradient(135deg,#0f172a,#fbbf24);"></span>
                                        <span>กรมท่า–ทองพิธีการ</span>
                                    </button>
                                </div>
                            </div>

                            <!-- 1-Click Autofill from Existing Activity (Text mode) -->
                            <div id="sgAutofillWrap" class="p-3 rounded-2xl bg-indigo-50/70 border border-indigo-200/80 flex flex-wrap items-center gap-2.5">
                                <span class="text-xs font-bold text-indigo-800 inline-flex items-center gap-1.5 shrink-0">
                                    <i class="ph-bold ph-magic-wand text-base"></i> ดึงข้อมูลจากกิจกรรม:
                                </span>
                                <select id="sgImportActivity" onchange="autofillSignageFromActivity()" class="studio-input" style="flex:1 1 220px;height:34px;font-size:12px;background:#ffffff;">
                                    <option value="">-- เลือกกิจกรรมเพื่อเติมชื่อ วัน สถานที่ และ QR อัตโนมัติ --</option>
                                    <?php foreach ($activitiesOptions as $act): ?>
                                    <option value="<?= (int)$act['id'] ?>"><?= htmlspecialchars(mb_substr($act['title'], 0, 68, 'UTF-8')) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Countdown Controls (Countdown mode) -->
                            <div id="sgCountdownPanel" class="hidden p-4 rounded-2xl bg-amber-50/80 border border-amber-200 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-amber-900 inline-flex items-center gap-1.5">
                                        <i class="ph-bold ph-timer text-base"></i> ตั้งเวลานับถอยหลัง (ซิงก์ตรงกันทุกหน้าจอ)
                                    </span>
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button" class="countdown-chip" onclick="startCountdownMinutes(5)">5 นาที</button>
                                        <button type="button" class="countdown-chip" onclick="startCountdownMinutes(10)">10 นาที</button>
                                        <button type="button" class="countdown-chip" onclick="startCountdownMinutes(15)">15 นาที</button>
                                        <button type="button" class="countdown-chip" onclick="startCountdownMinutes(20)">20 นาที</button>
                                        <button type="button" class="countdown-chip" onclick="startCountdownMinutes(30)">30 นาที</button>
                                    </div>
                                </div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <div style="width:130px;">
                                        <input type="number" id="sgCountdownMinutes" min="1" max="240" value="15" class="studio-input" style="height:36px;background:#ffffff;" placeholder="นาที">
                                    </div>
                                    <button type="button" onclick="startCountdownFromInput()" class="studio-btn studio-btn-emerald" style="height:36px;padding:0 14px;font-size:12.5px;">
                                        <i class="ph-fill ph-play"></i> เริ่มนับถอยหลังทันที
                                    </button>
                                    <button type="button" onclick="resetCountdownTimer()" class="studio-btn studio-btn-soft" style="height:36px;padding:0 12px;font-size:12.5px;">
                                        <i class="ph-bold ph-arrow-counter-clockwise"></i> รีเซ็ต
                                    </button>
                                </div>
                            </div>

                            <!-- Poster Upload & Gallery (Poster mode) -->
                            <div id="sgPosterPanel" class="hidden space-y-3 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-3">
                                    <div>
                                        <div class="text-xs font-bold text-slate-800">อัปโหลดรูปป้ายงาน / โปสเตอร์ (แนะนำ 16:9 เช่น 1920×1080)</div>
                                        <div class="text-[11px] text-slate-500">รองรับไฟล์ JPG, PNG, WebP ขนาดไม่เกิน 8 MB</div>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <input type="file" id="sgPosterFileInput" accept="image/jpeg,image/png,image/webp" class="hidden" onchange="uploadSignagePoster(this)">
                                        <button type="button" id="btnUploadPoster" onclick="document.getElementById('sgPosterFileInput').click()" class="studio-btn studio-btn-hero" style="height:36px;padding:0 14px;font-size:12.5px;">
                                            <i class="ph-bold ph-upload-simple"></i> อัปโหลดรูปป้ายใหม่
                                        </button>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-semibold text-slate-600">การแสดงภาพ:</span>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                        <input type="radio" name="sgImageFit" value="contain" onchange="onSignageFieldLiveChange()" checked> แสดงครบทั้งภาพ (ไม่ตัดขอบ)
                                    </label>
                                    <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                        <input type="radio" name="sgImageFit" value="cover" onchange="onSignageFieldLiveChange()"> เต็มจอไร้ขอบ (16:9 Fill)
                                    </label>
                                </div>

                                <div id="sgImageGallery" class="signage-gallery-grid"></div>
                            </div>

                            <!-- Video / Motion Backdrop Upload, YouTube & Live Controls (Video mode) -->
                            <div id="sgVideoPanel" class="hidden space-y-3.5 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="inline-flex p-1 rounded-xl bg-slate-200/80 gap-1">
                                        <button type="button" class="signage-mode-btn" data-sg-vsrc="upload" onclick="setSignageVideoSource('upload')" style="padding:6px 12px;font-size:12px;">
                                            <i class="ph-bold ph-upload-simple"></i> อัปโหลดไฟล์ MP4 / WebM
                                        </button>
                                        <button type="button" class="signage-mode-btn" data-sg-vsrc="youtube" onclick="setSignageVideoSource('youtube')" style="padding:6px 12px;font-size:12px;">
                                            <i class="ph-bold ph-youtube-logo"></i> ลิงก์ YouTube
                                        </button>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-500">แนะนำ 16:9 Full HD (MP4 H.264 ไม่เกิน 150 MB)</span>
                                </div>

                                <!-- Local Video Upload Box -->
                                <div id="sgVideoUploadBox" class="space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <div class="text-xs font-bold text-slate-800">คลังวิดีโอป้ายงาน & ฉากหลังเคลื่อนไหว</div>
                                            <div class="text-[11px] text-slate-500">อัปโหลดแบบแบ่งชิ้นอัตโนมัติ รองรับไฟล์ใหญ่สูงสุด 150 MB (MP4 / WebM)</div>
                                        </div>
                                        <div>
                                            <input type="file" id="sgVideoFileInput" accept="video/mp4,video/webm,.mp4,.webm" class="hidden" onchange="uploadSignageVideo(this)">
                                            <button type="button" id="btnUploadVideo" onclick="document.getElementById('sgVideoFileInput').click()" class="studio-btn studio-btn-hero" style="height:36px;padding:0 14px;font-size:12.5px;">
                                                <i class="ph-bold ph-video-camera"></i> อัปโหลดวิดีโอใหม่
                                            </button>
                                        </div>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2 p-3 rounded-xl bg-white border border-slate-200">
                                        <label for="sgVideoTargetHeight" class="text-xs font-bold text-slate-700 shrink-0"><i class="ph-bold ph-monitor-play text-indigo-600"></i> ความละเอียดวิดีโอตอนอัปโหลด:</label>
                                        <select id="sgVideoTargetHeight" class="studio-input" style="width:auto;min-width:225px;height:34px;font-size:12px;background:#ffffff;">
                                            <option value="0">ต้นฉบับ (ไม่ย่อ — อัปโหลดไวสุด)</option>
                                            <option value="1080" selected>ย่อไม่เกิน Full HD 1080p (แนะนำ)</option>
                                            <option value="720">ย่อไม่เกิน HD 720p (ไฟล์เล็ก โหลดไว)</option>
                                            <option value="480">ย่อไม่เกิน 480p (เน็ตช้า / จอเล็ก)</option>
                                        </select>
                                        <span id="sgVideoEngineHint" class="text-[11px] text-emerald-700 font-semibold">
                                            ย่อความละเอียดอัตโนมัติในเบราว์เซอร์ (ไม่ต้องพึ่ง ffmpeg บนเซิร์ฟเวอร์) — ไฟล์ที่สูงกว่าค่าที่เลือกจะถูกย่อก่อนอัปโหลดทันที
                                        </span>
                                    </div>

                                    <div id="sgVideoProgressWrap" class="hidden p-3 rounded-xl bg-white border border-indigo-200 space-y-1.5">
                                        <div class="flex items-center justify-between gap-2 text-xs font-bold text-indigo-700">
                                            <span id="sgVideoProgressText">กำลังอัปโหลดวิดีโอ...</span>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <span id="sgVideoProgressPct" class="font-outfit">0%</span>
                                                <button type="button" id="btnCancelVideoTranscode" onclick="cancelBrowserVideoTranscode()" class="hidden px-2 py-0.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white text-[11px] font-bold cursor-pointer">
                                                    ยกเลิก
                                                </button>
                                            </div>
                                        </div>
                                        <div class="video-progress-track">
                                            <div id="sgVideoProgressBar" class="video-progress-bar"></div>
                                        </div>
                                    </div>

                                    <div id="sgVideoGallery" class="signage-gallery-grid"></div>
                                </div>

                                <!-- YouTube URL Box -->
                                <div id="sgVideoYoutubeBox" class="hidden space-y-2">
                                    <label for="sgYoutubeInput" class="studio-label">ลิงก์วิดีโอ YouTube (วาง URL ปกติ, youtu.be หรือ Shorts ได้เลย)</label>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" id="sgYoutubeInput" placeholder="https://www.youtube.com/watch?v=... หรือ https://youtu.be/..." class="studio-input" style="flex:1 1 240px;background:#ffffff;" oninput="onYoutubeInputChanged()">
                                        <button type="button" onclick="applySignageYoutube()" class="studio-btn studio-btn-orange" style="height:38px;padding:0 14px;font-size:12.5px;">
                                            <i class="ph-bold ph-play-circle"></i> ฉาย YouTube ขึ้นจอ
                                        </button>
                                    </div>
                                    <div id="sgYoutubeStatus" class="text-[11px] font-semibold text-slate-500"></div>
                                </div>

                                <!-- Live Remote Playback Controls -->
                                <div class="p-3 rounded-xl bg-white border border-slate-200 space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" id="btnVidPlayPause" onclick="toggleSignageVideoPause()" class="studio-btn studio-btn-emerald" style="height:34px;padding:0 12px;font-size:12px;">
                                            <i class="ph-fill ph-pause"></i> <span>กำลังเล่น (กดพัก)</span>
                                        </button>
                                        <button type="button" onclick="restartSignageVideo()" class="studio-btn studio-btn-soft" style="height:34px;padding:0 12px;font-size:12px;">
                                            <i class="ph-bold ph-arrow-counter-clockwise"></i> <span>เริ่มใหม่ 0:00</span>
                                        </button>
                                        <button type="button" id="btnVidMuteToggle" onclick="toggleSignageVideoMute()" class="studio-btn studio-btn-soft" style="height:34px;padding:0 12px;font-size:12px;">
                                            <i class="ph-bold ph-speaker-slash"></i> <span>ปิดเสียงอยู่</span>
                                        </button>
                                        <label class="inline-flex items-center gap-1.5 ml-auto text-xs font-semibold text-slate-700 cursor-pointer select-none">
                                            <input type="checkbox" id="sgVideoLoop" onchange="onSignageFieldLiveChange()" class="w-4 h-4 rounded text-indigo-600 border-slate-300" checked>
                                            <span>เล่นวนซ้ำ (Loop)</span>
                                        </label>
                                    </div>
                                    <div id="sgVideoFitWrap" class="flex flex-wrap items-center gap-3 pt-1 border-t border-slate-100">
                                        <span class="text-xs font-semibold text-slate-600">สัดส่วนวิดีโอ:</span>
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                            <input type="radio" name="sgVideoFit" value="cover" onchange="onSignageFieldLiveChange()" checked> เต็มจอไร้ขอบ (16:9 Fill)
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                            <input type="radio" name="sgVideoFit" value="contain" onchange="onSignageFieldLiveChange()"> แสดงครบทั้งเฟรม (ไม่ตัดขอบ)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Document / Presentation Panel (PDF, PowerPoint .pptx, Multi-Image Slide Deck, Google Slides / Canva) -->
                            <div id="sgDocumentPanel" class="hidden space-y-3 p-4 rounded-2xl bg-slate-50 border border-slate-200">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div class="inline-flex flex-wrap items-center gap-1 p-1 rounded-xl bg-white border border-slate-200">
                                        <button type="button" class="signage-mode-btn" data-sg-dsrc="pdf" onclick="setSignageDocSource('pdf')" style="padding:6px 11px;font-size:12px;">
                                            <i class="ph-bold ph-file-pdf"></i> ไฟล์ PDF (คุมหน้าสด)
                                        </button>
                                        <button type="button" class="signage-mode-btn" data-sg-dsrc="pptx" onclick="setSignageDocSource('pptx')" style="padding:6px 11px;font-size:12px;">
                                            <i class="ph-bold ph-file-ppt"></i> PowerPoint (.pptx)
                                        </button>
                                        <button type="button" class="signage-mode-btn" data-sg-dsrc="deck" onclick="setSignageDocSource('deck')" style="padding:6px 11px;font-size:12px;">
                                            <i class="ph-bold ph-images"></i> ชุดรูปสไลด์ (หลายภาพ)
                                        </button>
                                        <button type="button" class="signage-mode-btn" data-sg-dsrc="embed" onclick="setSignageDocSource('embed')" style="padding:6px 11px;font-size:12px;">
                                            <i class="ph-bold ph-link"></i> Google Slides / Canva
                                        </button>
                                    </div>
                                </div>

                                <!-- Sub-mode 1 & 2: PDF / PPTX Upload + Library -->
                                <div id="sgDocFileBox" class="space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <div id="sgDocUploadTitle" class="text-xs font-bold text-slate-800">อัปโหลดไฟล์ PDF (แนะนำ: บันทึก PowerPoint เป็น PDF ฟอนต์ตรง 100%)</div>
                                            <div id="sgDocUploadSub" class="text-[11px] text-slate-500">รองรับขนาดไม่เกิน 60 MB • แอดมินสั่งเปลี่ยนหน้า ◀ / ▶ ขึ้นจอทีวีได้ทันที</div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="file" id="sgDocFileInput" accept=".pdf,.pptx,application/pdf,application/vnd.openxmlformats-officedocument.presentationml.presentation" class="hidden" onchange="uploadSignageDoc(this)">
                                            <button type="button" id="btnUploadDoc" onclick="document.getElementById('sgDocFileInput').click()" class="studio-btn studio-btn-hero" style="height:36px;padding:0 14px;font-size:12.5px;">
                                                <i class="ph-bold ph-upload-simple"></i> <span id="btnUploadDocLabel">อัปโหลด PDF / PPTX</span>
                                            </button>
                                        </div>
                                    </div>

                                    <div id="sgDocPptxTip" class="hidden p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-[11px] text-amber-900 leading-relaxed">
                                        <strong>หมายเหตุสำหรับไฟล์ .pptx:</strong> ระบบจะแสดงผลผ่าน Microsoft Office Web Viewer บนเว็บจริง (ต้องออนไลน์และเข้าผ่านโดเมนจริง `act.digit.crru.ac.th`) — หากต้องการ<strong>กดเปลี่ยนสไลด์สดจากเครื่องแอดมินและฟอนต์ไทยตรง 100%</strong> แนะนำใน PowerPoint กด <strong>Save As → PDF</strong> แล้วใช้แท็บ <strong>ไฟล์ PDF</strong> ครับ
                                    </div>

                                    <div id="sgDocProgressWrap" class="hidden p-3 rounded-xl bg-white border border-indigo-200 space-y-1.5">
                                        <div class="flex items-center justify-between text-xs font-bold text-indigo-700">
                                            <span id="sgDocProgressText">กำลังอัปโหลดเอกสาร...</span>
                                            <span id="sgDocProgressPct" class="font-outfit">0%</span>
                                        </div>
                                        <div class="video-progress-track">
                                            <div id="sgDocProgressBar" class="video-progress-bar"></div>
                                        </div>
                                    </div>

                                    <div id="sgDocGallery" class="space-y-1.5"></div>
                                </div>

                                <!-- Sub-mode 3: Multi-Image Slide Deck -->
                                <div id="sgDocDeckBox" class="hidden space-y-3">
                                    <div class="flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <div class="text-xs font-bold text-slate-800">ชุดรูปสไลด์หลายภาพ (Multi-Slide Carousel)</div>
                                            <div class="text-[11px] text-slate-500">เลือกหลายรูปพร้อมกันได้ (เช่นส่งออกสไลด์จาก Canva / PowerPoint เป็น PNG/JPG) สูงสุด 40 สไลด์</div>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="file" id="sgDeckFilesInput" accept="image/jpeg,image/png,image/webp" multiple class="hidden" onchange="uploadSignageDeckImages(this)">
                                            <button type="button" id="btnUploadDeck" onclick="document.getElementById('sgDeckFilesInput').click()" class="studio-btn studio-btn-hero" style="height:36px;padding:0 14px;font-size:12.5px;">
                                                <i class="ph-bold ph-images"></i> เพิ่มรูปเข้าชุดสไลด์ (เลือกหลายไฟล์)
                                            </button>
                                            <button type="button" onclick="clearSignageDeck()" class="studio-btn studio-btn-soft" style="height:36px;padding:0 12px;font-size:12px;">
                                                ล้างชุดสไลด์
                                            </button>
                                        </div>
                                    </div>
                                    <div id="sgDeckTray" class="signage-gallery-grid"></div>
                                </div>

                                <!-- Sub-mode 4: Online Embed (Google Slides / Canva / OneDrive) -->
                                <div id="sgDocEmbedBox" class="hidden space-y-2">
                                    <label for="sgDocEmbedInput" class="studio-label">วางลิงก์แชร์ Google Slides / Canva / Microsoft OneDrive (เปิดแชร์สาธารณะไว้)</label>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <input type="text" id="sgDocEmbedInput" placeholder="https://docs.google.com/presentation/d/... หรือ https://www.canva.com/design/..." class="studio-input" style="flex:1 1 260px;background:#ffffff;">
                                        <button type="button" onclick="applySignageDocEmbed()" class="studio-btn studio-btn-orange" style="height:38px;padding:0 14px;font-size:12.5px;">
                                            <i class="ph-bold ph-broadcast"></i> ฉายสไลด์ออนไลน์ขึ้นจอ
                                        </button>
                                    </div>
                                    <div id="sgDocEmbedStatus" class="text-[11px] font-semibold text-slate-500">ระบบจะแปลงลิงก์ Google Slides / Canva เป็นโหมดเต็มจอ (Embed) ให้อัตโนมัติ</div>
                                </div>

                                <!-- Live Slide Remote Control Bar (PDF & Multi-Image Deck) -->
                                <div id="sgDocRemoteBar" class="p-3 rounded-xl bg-white border border-slate-200 space-y-2.5">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <button type="button" onclick="stepSignageDocPage(-1)" class="studio-btn studio-btn-soft" style="height:34px;padding:0 12px;font-size:12px;">
                                            <i class="ph-bold ph-caret-left"></i> หน้าก่อนหน้า
                                        </button>
                                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-xl bg-indigo-50 border border-indigo-200 text-xs font-extrabold text-indigo-800">
                                            <span>หน้า</span>
                                            <input type="number" id="sgDocPageInput" min="1" max="500" value="1" onchange="jumpSignageDocPage(this.value)" style="width:52px;height:24px;text-align:center;border-radius:6px;border:1px solid #c7d2fe;background:#fff;font-weight:800;">
                                            <span id="sgDocTotalPagesLabel">/ -</span>
                                        </div>
                                        <button type="button" onclick="stepSignageDocPage(1)" class="studio-btn studio-btn-hero" style="height:34px;padding:0 12px;font-size:12px;">
                                            หน้าถัดไป <i class="ph-bold ph-caret-right"></i>
                                        </button>
                                        <button type="button" onclick="jumpSignageDocPage(1)" class="studio-btn studio-btn-soft" style="height:34px;padding:0 10px;font-size:12px;" title="กลับหน้าแรก">
                                            <i class="ph-bold ph-skip-back"></i> หน้า 1
                                        </button>
                                        <label class="inline-flex items-center gap-1.5 ml-auto text-xs font-semibold text-slate-700 cursor-pointer select-none">
                                            <input type="checkbox" id="sgDocAutoplay" onchange="onSignageFieldLiveChange()" class="w-4 h-4 rounded text-indigo-600 border-slate-300">
                                            <span>วนสไลด์อัตโนมัติ</span>
                                        </label>
                                        <select id="sgDocInterval" onchange="onSignageFieldLiveChange()" class="studio-input" style="width:auto;min-width:86px;height:32px;font-size:11.5px;background:#fff;">
                                            <option value="5">ทุก 5 วิ</option>
                                            <option value="8">ทุก 8 วิ</option>
                                            <option value="10" selected>ทุก 10 วิ</option>
                                            <option value="15">ทุก 15 วิ</option>
                                            <option value="20">ทุก 20 วิ</option>
                                            <option value="30">ทุก 30 วิ</option>
                                        </select>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-3 pt-1 border-t border-slate-100">
                                        <span class="text-xs font-semibold text-slate-600">การจัดวางหน้าสไลด์:</span>
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                            <input type="radio" name="sgDocFit" value="contain" onchange="onSignageFieldLiveChange()" checked> แสดงครบทั้งหน้า (ไม่ตัดขอบ)
                                        </label>
                                        <label class="inline-flex items-center gap-1.5 text-xs font-medium text-slate-700 cursor-pointer">
                                            <input type="radio" name="sgDocFit" value="cover" onchange="onSignageFieldLiveChange()"> เต็มจอไร้ขอบ (16:9 Fill)
                                        </label>
                                    </div>
                                </div>
                            </div>

                            <!-- Text Fields (Text & Countdown modes) -->
                            <div id="sgTextFieldsPanel" class="space-y-3">
                                <div class="signage-form-2col">
                                    <div>
                                        <label for="sgTag" class="studio-label">ป้ายกำกับด้านบน (Tag / ประเภทงาน)</label>
                                        <input type="text" id="sgTag" placeholder="เช่น ขอต้อนรับ • WELCOME / WORKSHOP" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="sgDateText" class="studio-label">วัน–เวลาจัดงาน</label>
                                        <input type="text" id="sgDateText" placeholder="เช่น 30 พฤศจิกายน 2569 • เวลา 09.00–16.00 น." class="studio-input">
                                    </div>
                                </div>

                                <div>
                                    <label for="sgHeadline" class="studio-label">ชื่องาน / หัวข้อหลักบนป้าย (กด Enter เพื่อขึ้นบรรทัดใหม่ได้)</label>
                                    <textarea id="sgHeadline" rows="2" placeholder="เช่น ยินดีต้อนรับคณะกรรมการประเมินคุณภาพการศึกษา..." class="studio-textarea"></textarea>
                                </div>

                                <div class="signage-form-2col">
                                    <div>
                                        <label for="sgSubheadline" class="studio-label">คำบรรยายรอง / ชื่อวิทยากร / หน่วยงาน</label>
                                        <input type="text" id="sgSubheadline" placeholder="เช่น วิทยากรผู้ทรงคุณวุฒิ • คณะเทคโนโลยีดิจิทัล" class="studio-input">
                                    </div>
                                    <div>
                                        <label for="sgVenueText" class="studio-label">สถานที่จัดงาน</label>
                                        <input type="text" id="sgVenueText" placeholder="เช่น ห้องประชุมคณะเทคโนโลยีดิจิทัล มรภ.เชียงราย" class="studio-input">
                                    </div>
                                </div>
                            </div>

                            <!-- Footer Note (All modes — optional caption on Poster too) -->
                            <div>
                                <label for="sgFooterNote" class="studio-label" id="sgFooterNoteLabel">ข้อความเสริมด้านล่างป้าย (ไม่บังคับ)</label>
                                <input type="text" id="sgFooterNote" placeholder="เช่น Faculty of Digital Technology • Chiang Rai Rajabhat University" class="studio-input">
                            </div>

                            <!-- Optional QR Code Box (Text & Poster modes) -->
                            <div id="sgQrBox" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 space-y-2.5">
                                <label class="inline-flex items-center gap-2 text-xs font-bold text-slate-800 cursor-pointer select-none">
                                    <input type="checkbox" id="sgShowQr" onchange="toggleSignageQrInputs()" class="w-4 h-4 rounded text-indigo-600 border-slate-300">
                                    <span>แสดง QR Code ประกอบบนป้ายงาน (สำหรับสแกนเช็กชื่อ / กำหนดการ / เอกสาร)</span>
                                </label>
                                <div id="sgQrInputs" class="hidden signage-form-2col pt-1">
                                    <div>
                                        <label for="sgQrUrl" class="studio-label">ลิงก์ปลายทาง QR Code (https://...)</label>
                                        <input type="url" id="sgQrUrl" placeholder="https://act.digit.crru.ac.th/..." class="studio-input" style="background:#ffffff;">
                                    </div>
                                    <div>
                                        <label for="sgQrLabel" class="studio-label">คำอธิบายใต้ QR Code</label>
                                        <input type="text" id="sgQrLabel" placeholder="สแกนเพื่อลงทะเบียน / ดูรายละเอียด" class="studio-input" style="background:#ffffff;">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Right: Saved Signage Presets Library -->
                        <div class="space-y-3 min-w-0">
                            <div class="flex items-center justify-between gap-2">
                                <div class="text-xs font-bold text-slate-800 flex items-center gap-1.5">
                                    <i class="ph-bold ph-bookmarks text-orange-600 text-base"></i>
                                    <span>ป้ายงานที่บันทึกไว้ (คลิกสลับฉายได้ทันที)</span>
                                </div>
                                <button type="button" onclick="startNewSignageDraft()" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 inline-flex items-center gap-1 cursor-pointer">
                                    <i class="ph-bold ph-plus-circle"></i> ป้ายใหม่
                                </button>
                            </div>
                            <div id="sgPresetsList" class="signage-preset-list"></div>
                        </div>
                    </div>
                </section>

                <!-- 5. Full-Width Presentation Title & Live Announcement Banner -->
                <section class="studio-card p-5">
                    <div class="flex items-center gap-2 mb-3.5">
                        <i class="ph-bold ph-broadcast text-indigo-600 text-lg"></i>
                        <h2 class="text-sm font-bold text-slate-900 m-0">หัวข้อการประชุม & แถบประกาศพิเศษขึ้นจอสด (แถบบนสุดของสไลด์หลัก)</h2>
                    </div>

                    <div class="studio-announce-grid">
                        <div>
                            <label for="ctrlTitle" class="studio-label">หัวข้อการนำเสนอ (แสดงแถบบนสุด & หน้าปก)</label>
                            <input type="text" id="ctrlTitle" value="<?= htmlspecialchars($state['title'] ?? '') ?>" class="studio-input">
                        </div>
                        <div>
                            <label for="ctrlBanner" class="studio-label">ข้อความประกาศพิเศษ (แบนเนอร์เด่นด้านบนจอ)</label>
                            <div class="announce-input-row">
                                <input type="text" id="ctrlBanner" value="<?= htmlspecialchars($state['banner_text'] ?? '') ?>" placeholder="เช่น ยินดีต้อนรับคณะกรรมการประเมินคุณภาพการศึกษา..." class="studio-input">
                                <button type="button" onclick="pushControlState(true)" class="studio-btn studio-btn-hero" style="height:39px;padding:0 16px;font-size:13px;">
                                    <i class="ph-bold ph-paper-plane-tilt"></i>
                                    <span>ส่งขึ้นจอทันที</span>
                                </button>
                                <button type="button" onclick="clearBanner()" class="studio-btn studio-btn-soft" style="height:39px;padding:0 14px;font-size:13px;" title="ล้างข้อความประกาศ">
                                    ล้าง
                                </button>
                            </div>
                        </div>
                    </div>
                </section>

            </div>
        </main>
    </div>

    <script>
    (function () {
        'use strict';

        const API_URL = '../../api/cast_data.php';
        const CHECKIN_BASE_URL = <?= json_encode($checkinBaseUrl, JSON_UNESCAPED_UNICODE) ?>;
        const ACTIVITIES_LIST = <?= json_encode($activitiesOptions, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;

        const SLIDE_ORDER = ['cover', 'overview', 'activities', 'eligibility', 'alumni', 'services', 'live_board', 'event_signage'];
        const SLIDE_LABELS = {
            cover: 'สไลด์ 1/8 • หน้าปกนำเสนอผู้บริหาร',
            overview: 'สไลด์ 2/8 • ภาพรวมยุทธศาสตร์คณะ',
            activities: 'สไลด์ 3/8 • กิจกรรม & ผลประเมิน',
            eligibility: 'สไลด์ 4/8 • สรุปสิทธิฝึกประสบการณ์',
            alumni: 'สไลด์ 5/8 • ศิษย์เก่า & ตลาดแรงงาน',
            services: 'สไลด์ 6/8 • บริการดิจิทัล & ร้องเรียน',
            live_board: 'สไลด์ 7/8 • จอ QR เช็กชื่อสด & ข่าวสาร',
            event_signage: 'สไลด์ 8/8 • ป้ายงาน & แบ็คดรอปดิจิทัล'
        };

        let roomCode = <?= json_encode($roomCode, JSON_UNESCAPED_UNICODE) ?>;
        let castUrl = <?= json_encode($castUrl, JSON_UNESCAPED_UNICODE) ?>;
        let state = <?= json_encode($state, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        let signagePresets = <?= json_encode($signagePresets, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        let signageImages = <?= json_encode($signageImages, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        let signageVideos = <?= json_encode($signageVideos, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        let signageDocs = <?= json_encode($signageDocs, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?>;
        const FFMPEG_AVAILABLE = <?= $ffmpegAvailable ? 'true' : 'false' ?>;
        if (window.pdfjsLib && window.pdfjsLib.GlobalWorkerOptions) {
            window.pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
        }

        let signageDraft = Object.assign({
            mode: 'text',
            style: 'digit',
            tag: 'ขอต้อนรับ • WELCOME',
            headline: 'ขอต้อนรับเข้าสู่กิจกรรม คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
            subheadline: 'Faculty of Digital Technology, Chiang Rai Rajabhat University',
            date_text: '',
            venue_text: 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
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
            doc_source: 'pdf',
            doc_url: '',
            doc_name: '',
            doc_embed_url: '',
            doc_page: 1,
            doc_total_pages: 0,
            doc_fit: 'contain',
            doc_autoplay: false,
            doc_interval: 10,
            deck_images: [],
            countdown_minutes: 15,
            countdown_target_ts: 0,
            hide_chrome: false,
            preset_id: ''
        }, (state && state.signage) ? state.signage : {});

        let presentationConnection = null;
        let displayPopup = null;
        let broadcastChannel = null;
        let serverClockOffsetMs = (<?= time() ?> * 1000) - Date.now();
        let syncInFlight = false;
        let pendingSyncQueue = null;
        let localMutationSeq = 0;

        function updateConnectedDisplaysBadge(count) {
            const n = Math.max(0, Number(count || 0));
            const badge = document.getElementById('connectedDisplaysBadge');
            const text = document.getElementById('connectedDisplaysText');
            if (!badge || !text) return;
            if (n > 0) {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200 text-emerald-700 text-xs font-bold';
                text.textContent = `จอที่ 2 เชื่อมต่อแล้ว (${n} จอ)`;
            } else {
                badge.className = 'inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-slate-100 border border-slate-200 text-slate-500 text-xs font-semibold';
                text.textContent = 'รอจอที่ 2 เชื่อมต่อ';
            }
        }

        function escapeHTML(str) {
            return String(str == null ? '' : str)
                .replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;').replace(/'/g, '&#39;');
        }

        function fmtThaiDateLong(iso) {
            if (!iso || iso === '0000-00-00') return '';
            const p = String(iso).slice(0, 10).split('-');
            if (p.length !== 3) return iso;
            const m = ['', 'มกราคม', 'กุมภาพันธ์', 'มีนาคม', 'เมษายน', 'พฤษภาคม', 'มิถุนายน', 'กรกฎาคม', 'สิงหาคม', 'กันยายน', 'ตุลาคม', 'พฤศจิกายน', 'ธันวาคม'];
            return `${parseInt(p[2], 10)} ${m[parseInt(p[1], 10)] || p[1]} ${parseInt(p[0], 10) + 543}`;
        }

        function bindBroadcastChannel() {
            if (broadcastChannel) {
                try { broadcastChannel.close(); } catch (e) {}
            }
            if (typeof BroadcastChannel !== 'undefined' && roomCode) {
                broadcastChannel = new BroadcastChannel('digit_cast_room_' + roomCode);
            }
        }

        function renderPairQr() {
            const box = document.getElementById('pairQrBox');
            if (!box || typeof QRCode === 'undefined') return;
            box.innerHTML = '';
            new QRCode(box, {
                text: castUrl,
                width: 86,
                height: 86,
                colorDark: '#0f172a',
                colorLight: '#ffffff',
                correctLevel: QRCode.CorrectLevel.M
            });
        }

        function scalePreviewIframe() {
            const shell = document.getElementById('previewShell');
            const frame = document.getElementById('castPreviewFrame');
            if (!shell || !frame) return;
            const scale = shell.clientWidth / 1280;
            frame.style.transform = `scale(${scale})`;
        }
        window.addEventListener('resize', scalePreviewIframe);
        if (typeof ResizeObserver !== 'undefined') {
            const shellEl = document.getElementById('previewShell');
            if (shellEl) {
                new ResizeObserver(scalePreviewIframe).observe(shellEl);
            }
        }

        function syncThemeButtons() {
            const isDark = (state.theme || 'light') === 'dark';
            const input = document.getElementById('ctrlTheme');
            const btnL = document.getElementById('themeBtnLight');
            const btnD = document.getElementById('themeBtnDark');
            if (input) input.value = isDark ? 'dark' : 'light';
            if (btnL) btnL.classList.toggle('is-active', !isDark);
            if (btnD) btnD.classList.toggle('is-active', isDark);
        }

        function refreshActiveSlideUI() {
            const cur = state.slide || 'overview';
            document.querySelectorAll('#slideDeckGrid .slide-tile').forEach(btn => {
                btn.classList.toggle('is-active', btn.getAttribute('data-slide') === cur);
            });
            const ind = document.getElementById('activeSlideIndicator');
            if (ind) {
                ind.textContent = state.blackout ? 'พักหน้าจอ (Cover Standby)' : (SLIDE_LABELS[cur] || cur);
            }
            const standbyBtn = document.getElementById('btnStandby');
            if (standbyBtn) {
                if (state.blackout) {
                    standbyBtn.className = 'transport-btn transport-btn-amber is-paused';
                    standbyBtn.innerHTML = '<i class="ph-fill ph-play-circle"></i> <span>กลับมาฉาย</span>';
                } else {
                    standbyBtn.className = 'transport-btn transport-btn-amber';
                    standbyBtn.innerHTML = '<i class="ph-bold ph-pause-circle"></i> <span>พักจอ</span>';
                }
            }
            syncThemeButtons();
        }

        function broadcastImmediate() {
            const payload = { type: 'state_update', state };
            if (broadcastChannel) {
                try { broadcastChannel.postMessage(payload); } catch (e) {}
            }
            if (presentationConnection && presentationConnection.state === 'connected') {
                try { presentationConnection.send(JSON.stringify(payload)); } catch (e) {}
            }
        }

        function syncStateToServer(patch, showToast = false, toastMsg = 'อัปเดตหน้าจอนำเสนอเรียบร้อยแล้ว') {
            localMutationSeq++;
            state = Object.assign({}, state, patch, {
                version: Number(state.version || 0) + 1,
                updated_at: Math.floor((Date.now() + serverClockOffsetMs) / 1000)
            });
            refreshActiveSlideUI();
            broadcastImmediate();

            // Coalesce rapid clicks into a strict sequential FIFO flush (prevents 2-device out-of-order race!)
            pendingSyncQueue = {
                seq: localMutationSeq,
                showToast: Boolean(showToast || (pendingSyncQueue && pendingSyncQueue.showToast)),
                toastMsg: showToast ? toastMsg : ((pendingSyncQueue && pendingSyncQueue.toastMsg) || toastMsg)
            };
            if (!syncInFlight) {
                flushSyncQueue();
            }
        }

        async function flushSyncQueue() {
            if (syncInFlight || !pendingSyncQueue) return;
            const job = pendingSyncQueue;
            pendingSyncQueue = null;
            syncInFlight = true;

            const snapshotState = Object.assign({}, state);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'update_room');
            fd.append('room', roomCode);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            Object.keys(snapshotState).forEach(k => {
                if (k === 'signage' && snapshotState[k] && typeof snapshotState[k] === 'object') {
                    fd.append('signage_json', JSON.stringify(snapshotState[k]));
                } else if (typeof snapshotState[k] === 'boolean') {
                    fd.append(k, snapshotState[k] ? '1' : '0');
                } else if (snapshotState[k] !== undefined && snapshotState[k] !== null && typeof snapshotState[k] !== 'object') {
                    fd.append(k, String(snapshotState[k]));
                }
            });

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, cache: 'no-store' });
                if (res.status === 401 || res.status === 403) {
                    if (typeof Swal !== 'undefined') {
                        Swal.fire('เซสชันหมดอายุ', 'ไม่สามารถซิงก์ไปยังจอที่ 2 ได้ กรุณารีเฟรชหน้าควบคุมแอดมินและเข้าสู่ระบบใหม่', 'warning');
                    }
                    return;
                }
                const json = await res.json();
                if (json && json.success && json.room) {
                    if (json.server_ts) {
                        serverClockOffsetMs = (Number(json.server_ts) * 1000) - Date.now();
                    }
                    if (typeof json.connected_displays !== 'undefined') {
                        updateConnectedDisplaysBadge(json.connected_displays);
                    }
                    const prevCode = roomCode;
                    // Only overwrite local state if no newer clicks happened while this request was in flight
                    if (job.seq === localMutationSeq && !pendingSyncQueue) {
                        state = json.room.state;
                        refreshActiveSlideUI();
                    }
                    if (json.room.code && json.room.code !== roomCode) {
                        roomCode = json.room.code;
                        castUrl = json.cast_url || castUrl;
                        updateRoomUI();
                    }
                    if (prevCode !== roomCode) {
                        broadcastImmediate();
                    }
                    if (job.showToast && typeof Swal !== 'undefined') {
                        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: job.toastMsg, showConfirmButton: false, timer: 1600 });
                    }
                } else if (typeof Swal !== 'undefined') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: (json && json.message) || 'ซิงก์คำสั่งไม่สำเร็จ', showConfirmButton: false, timer: 2500 });
                }
            } catch (e) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire({ toast: true, position: 'top-end', icon: 'error', title: 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ได้ กำลังลองใหม่เมื่อกดอีกครั้ง', showConfirmButton: false, timer: 2600 });
                }
            } finally {
                syncInFlight = false;
                if (pendingSyncQueue) {
                    flushSyncQueue();
                }
            }
        }

        async function pollStudioPresence() {
            if (!roomCode || syncInFlight || pendingSyncQueue) return;
            try {
                const qs = new URLSearchParams({
                    action: 'poll',
                    room: roomCode,
                    state_only: '1',
                    mode: 'studio',
                    _t: String(Date.now())
                });
                const res = await fetch(API_URL + '?' + qs.toString(), { cache: 'no-store' });
                if (!res.ok) return;
                const json = await res.json();
                if (!json || !json.success) return;
                if (json.server_ts) {
                    serverClockOffsetMs = (Number(json.server_ts) * 1000) - Date.now();
                }
                if (typeof json.connected_displays !== 'undefined') {
                    updateConnectedDisplaysBadge(json.connected_displays);
                }
                // Co-control sync: if a 2nd admin device changed the active slide/theme on this room, reflect it here!
                if (json.state && Number(json.state.version || 0) > Number(state.version || 0) && !syncInFlight && !pendingSyncQueue) {
                    state = json.state;
                    refreshActiveSlideUI();
                }
            } catch (e) {}
        }

        function updateRoomUI() {
            const disp = document.getElementById('roomCodeDisplay');
            if (disp && roomCode.length === 6) {
                disp.textContent = roomCode.slice(0, 3) + ' ' + roomCode.slice(3, 6);
            }
            const heroPill = document.getElementById('heroRoomCodePill');
            if (heroPill) {
                heroPill.textContent = roomCode;
            }
            const frame = document.getElementById('castPreviewFrame');
            if (frame) {
                frame.src = '../../cast.php?room=' + encodeURIComponent(roomCode) + '&preview=1';
            }
            bindBroadcastChannel();
            renderPairQr();
        }

        /* =====================================================================
         * Event Signage & Digital Backdrop Studio Logic
         * ===================================================================== */
        function extractYoutubeId(raw) {
            const val = String(raw || '').trim();
            if (!val) return '';
            if (/^[a-zA-Z0-9_-]{11}$/.test(val)) return val;
            const m = val.match(/(?:youtube\.com\/(?:watch\?(?:.*&)?v=|embed\/|shorts\/|live\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/i);
            return m ? m[1] : '';
        }

        function readSignageFormIntoDraft() {
            const fitChecked = document.querySelector('input[name="sgImageFit"]:checked');
            const vFitChecked = document.querySelector('input[name="sgVideoFit"]:checked');
            const dFitChecked = document.querySelector('input[name="sgDocFit"]:checked');
            signageDraft.tag = document.getElementById('sgTag')?.value || '';
            signageDraft.headline = document.getElementById('sgHeadline')?.value || '';
            signageDraft.subheadline = document.getElementById('sgSubheadline')?.value || '';
            signageDraft.date_text = document.getElementById('sgDateText')?.value || '';
            signageDraft.venue_text = document.getElementById('sgVenueText')?.value || '';
            signageDraft.footer_note = document.getElementById('sgFooterNote')?.value || '';
            signageDraft.show_qr = Boolean(document.getElementById('sgShowQr')?.checked);
            signageDraft.qr_url = document.getElementById('sgQrUrl')?.value || '';
            signageDraft.qr_label = document.getElementById('sgQrLabel')?.value || '';
            signageDraft.hide_chrome = Boolean(document.getElementById('sgHideChrome')?.checked);
            signageDraft.image_fit = fitChecked ? fitChecked.value : 'contain';
            signageDraft.video_fit = vFitChecked ? vFitChecked.value : 'cover';
            signageDraft.video_loop = document.getElementById('sgVideoLoop') ? Boolean(document.getElementById('sgVideoLoop').checked) : true;
            signageDraft.doc_fit = dFitChecked ? dFitChecked.value : 'contain';
            signageDraft.doc_autoplay = Boolean(document.getElementById('sgDocAutoplay')?.checked);
            signageDraft.doc_interval = Math.max(3, Math.min(120, Number(document.getElementById('sgDocInterval')?.value || 10)));
            signageDraft.doc_page = Math.max(1, Math.min(500, Number(document.getElementById('sgDocPageInput')?.value || signageDraft.doc_page || 1)));
            const ytRaw = document.getElementById('sgYoutubeInput')?.value || '';
            if (ytRaw.trim() !== '') {
                const ytId = extractYoutubeId(ytRaw);
                if (ytId) signageDraft.youtube_id = ytId;
            }
            signageDraft.countdown_minutes = Math.max(1, Math.min(240, Number(document.getElementById('sgCountdownMinutes')?.value || 15)));
            return Object.assign({}, signageDraft);
        }

        function updateVideoControlButtonsUI() {
            const ppBtn = document.getElementById('btnVidPlayPause');
            if (ppBtn) {
                const paused = Boolean(signageDraft.video_paused);
                ppBtn.className = 'studio-btn ' + (paused ? 'studio-btn-orange' : 'studio-btn-emerald');
                ppBtn.innerHTML = paused
                    ? '<i class="ph-fill ph-play"></i> <span>หยุดพักอยู่ (กดเล่นต่อ)</span>'
                    : '<i class="ph-fill ph-pause"></i> <span>กำลังเล่น (กดพัก)</span>';
            }
            const mBtn = document.getElementById('btnVidMuteToggle');
            if (mBtn) {
                const muted = signageDraft.video_muted !== false;
                mBtn.className = 'studio-btn ' + (muted ? 'studio-btn-soft' : 'studio-btn-hero');
                mBtn.innerHTML = muted
                    ? '<i class="ph-bold ph-speaker-slash"></i> <span>ปิดเสียงอยู่ (Autoplay 100%)</span>'
                    : '<i class="ph-bold ph-speaker-high"></i> <span>เปิดเสียงอยู่</span>';
            }
            const ytStatus = document.getElementById('sgYoutubeStatus');
            if (ytStatus) {
                const ytId = signageDraft.youtube_id || '';
                ytStatus.innerHTML = ytId
                    ? `<span style="color:#059669;">พร้อมฉาย YouTube ID: <strong class="font-mono">${escapeHTML(ytId)}</strong></span>`
                    : 'วางลิงก์วิดีโอ YouTube ที่เปิดสาธารณะ (Public / Unlisted) แล้วกดปุ่มฉายขึ้นจอ';
            }
        }

        function populateSignageFormFromDraft() {
            const setVal = (id, val) => { const el = document.getElementById(id); if (el) el.value = val == null ? '' : String(val); };
            const setChk = (id, val) => { const el = document.getElementById(id); if (el) el.checked = Boolean(val); };

            setVal('sgTag', signageDraft.tag);
            setVal('sgHeadline', signageDraft.headline);
            setVal('sgSubheadline', signageDraft.subheadline);
            setVal('sgDateText', signageDraft.date_text);
            setVal('sgVenueText', signageDraft.venue_text);
            setVal('sgFooterNote', signageDraft.footer_note);
            setChk('sgShowQr', signageDraft.show_qr);
            setVal('sgQrUrl', signageDraft.qr_url);
            setVal('sgQrLabel', signageDraft.qr_label);
            setChk('sgHideChrome', signageDraft.hide_chrome);
            setVal('sgCountdownMinutes', signageDraft.countdown_minutes || 15);
            setChk('sgVideoLoop', signageDraft.video_loop !== false);
            if (signageDraft.youtube_id) {
                const ytEl = document.getElementById('sgYoutubeInput');
                if (ytEl && extractYoutubeId(ytEl.value) !== signageDraft.youtube_id) {
                    ytEl.value = 'https://youtu.be/' + signageDraft.youtube_id;
                }
            }

            document.querySelectorAll('input[name="sgImageFit"]').forEach(r => {
                r.checked = (r.value === (signageDraft.image_fit || 'contain'));
            });
            document.querySelectorAll('input[name="sgVideoFit"]').forEach(r => {
                r.checked = (r.value === (signageDraft.video_fit || 'cover'));
            });
            document.querySelectorAll('input[name="sgDocFit"]').forEach(r => {
                r.checked = (r.value === (signageDraft.doc_fit || 'contain'));
            });
            setChk('sgDocAutoplay', Boolean(signageDraft.doc_autoplay));
            setVal('sgDocInterval', String(signageDraft.doc_interval || 10));
            setVal('sgDocPageInput', String(signageDraft.doc_page || 1));
            if (signageDraft.doc_embed_url) {
                const emEl = document.getElementById('sgDocEmbedInput');
                if (emEl && !emEl.value) emEl.value = signageDraft.doc_embed_url;
            }

            // Mode tab UI & panels
            const mode = signageDraft.mode || 'text';
            const vSrc = signageDraft.video_source === 'youtube' ? 'youtube' : 'upload';
            const dSrc = ['pdf', 'pptx', 'deck', 'embed'].includes(signageDraft.doc_source) ? signageDraft.doc_source : 'pdf';
            document.querySelectorAll('[data-sg-mode]').forEach(btn => {
                btn.classList.toggle('is-active', btn.getAttribute('data-sg-mode') === mode);
            });
            document.querySelectorAll('[data-sg-style]').forEach(btn => {
                btn.classList.toggle('is-active', btn.getAttribute('data-sg-style') === (signageDraft.style || 'digit'));
            });
            document.querySelectorAll('[data-sg-vsrc]').forEach(btn => {
                btn.classList.toggle('is-active', btn.getAttribute('data-sg-vsrc') === vSrc);
            });
            document.querySelectorAll('[data-sg-dsrc]').forEach(btn => {
                btn.classList.toggle('is-active', btn.getAttribute('data-sg-dsrc') === dSrc);
            });

            const toggleEl = (id, show) => { const el = document.getElementById(id); if (el) el.classList.toggle('hidden', !show); };
            const isMediaMode = (mode === 'poster' || mode === 'video' || mode === 'document');
            toggleEl('sgStyleWrap', !isMediaMode);
            toggleEl('sgAutofillWrap', mode === 'text');
            toggleEl('sgCountdownPanel', mode === 'countdown');
            toggleEl('sgPosterPanel', mode === 'poster');
            toggleEl('sgVideoPanel', mode === 'video');
            toggleEl('sgDocumentPanel', mode === 'document');
            toggleEl('sgVideoUploadBox', vSrc === 'upload');
            toggleEl('sgVideoYoutubeBox', vSrc === 'youtube');
            toggleEl('sgVideoFitWrap', vSrc === 'upload');
            toggleEl('sgDocFileBox', dSrc === 'pdf' || dSrc === 'pptx');
            toggleEl('sgDocPptxTip', dSrc === 'pptx');
            toggleEl('sgDocDeckBox', dSrc === 'deck');
            toggleEl('sgDocEmbedBox', dSrc === 'embed');
            toggleEl('sgDocRemoteBar', dSrc === 'pdf' || dSrc === 'deck');
            toggleEl('sgTextFieldsPanel', !isMediaMode);
            toggleEl('sgQrBox', mode !== 'countdown');
            toggleEl('sgQrInputs', Boolean(signageDraft.show_qr));

            const docUpTitle = document.getElementById('sgDocUploadTitle');
            const docUpSub = document.getElementById('sgDocUploadSub');
            if (docUpTitle && docUpSub) {
                if (dSrc === 'pptx') {
                    docUpTitle.textContent = 'อัปโหลดไฟล์ PowerPoint (.pptx)';
                    docUpSub.textContent = 'รองรับขนาดไม่เกิน 60 MB • แสดงผลผ่าน Office Web Viewer บนโดเมนจริง';
                } else {
                    docUpTitle.textContent = 'อัปโหลดไฟล์ PDF (แนะนำ: บันทึก PowerPoint เป็น PDF ฟอนต์ตรง 100%)';
                    docUpSub.textContent = 'รองรับขนาดไม่เกิน 60 MB • แอดมินสั่งเปลี่ยนหน้า ◀ / ▶ ขึ้นจอทีวีได้ทันที';
                }
            }

            const totalLabel = document.getElementById('sgDocTotalPagesLabel');
            if (totalLabel) {
                const tot = dSrc === 'deck'
                    ? (Array.isArray(signageDraft.deck_images) ? signageDraft.deck_images.length : 0)
                    : Number(signageDraft.doc_total_pages || 0);
                totalLabel.textContent = tot > 0 ? (`/ ${tot}`) : '/ -';
            }

            const footLbl = document.getElementById('sgFooterNoteLabel');
            if (footLbl) {
                footLbl.textContent = mode === 'document'
                    ? 'แถบข้อความทับด้านล่างสไลด์/เอกสาร (เว้นว่างไว้เพื่อแสดงสไลด์ล้วนเต็มจอ)'
                    : (mode === 'video'
                        ? 'แถบข้อความทับด้านล่างวิดีโอ (เว้นว่างไว้เพื่อฉายวิดีโอล้วนเต็มจอ)'
                        : (mode === 'poster'
                            ? 'แถบข้อความทับด้านล่างภาพ (เว้นว่างไว้เพื่อแสดงรูปโปสเตอร์ล้วนๆ)'
                            : 'ข้อความเสริมด้านล่างป้าย (ไม่บังคับ)'));
            }

            updateVideoControlButtonsUI();
            renderSignageGallery();
            renderSignageVideoGallery();
            renderSignageDocGallery();
            renderSignageDeckTray();
            renderSignagePresetsList();
        }

        function renderSignageGallery() {
            const box = document.getElementById('sgImageGallery');
            if (!box) return;
            if (!Array.isArray(signageImages) || signageImages.length === 0) {
                box.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:18px 12px;border-radius:12px;border:1.5px dashed #cbd5e1;color:#64748b;font-size:12px;">ยังไม่มีรูปป้ายที่อัปโหลด — กดปุ่ม <strong>อัปโหลดรูปป้ายใหม่</strong> ด้านบนได้เลย</div>';
                return;
            }
            box.innerHTML = signageImages.map(img => {
                const isSel = signageDraft.image_url === img.rel_path;
                return `
                    <div class="signage-thumb ${isSel ? 'is-selected' : ''}" data-img-rel="${escapeHTML(img.rel_path)}" onclick="selectSignagePoster(this.getAttribute('data-img-rel'))" title="คลิกเพื่อใช้รูปนี้">
                        <img src="${escapeHTML(img.url)}" alt="${escapeHTML(img.name)}" loading="lazy">
                        <button type="button" class="signage-thumb-del" data-img-rel="${escapeHTML(img.rel_path)}" onclick="event.stopPropagation(); deleteSignagePoster(this.getAttribute('data-img-rel'))" title="ลบรูปนี้">
                            <i class="ph-bold ph-x"></i>
                        </button>
                    </div>
                `;
            }).join('');
        }

        function renderSignageVideoGallery() {
            const box = document.getElementById('sgVideoGallery');
            if (!box) return;
            if (!Array.isArray(signageVideos) || signageVideos.length === 0) {
                box.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:18px 12px;border-radius:12px;border:1.5px dashed #cbd5e1;color:#64748b;font-size:12px;">ยังไม่มีไฟล์วิดีโอในคลัง — กดปุ่ม <strong>อัปโหลดวิดีโอใหม่</strong> ด้านบนได้เลย (MP4 / WebM สูงสุด 150 MB)</div>';
                return;
            }
            box.innerHTML = signageVideos.map(v => {
                const isSel = signageDraft.video_source !== 'youtube' && signageDraft.video_url === v.rel_path;
                const extTag = String(v.ext || 'MP4').toUpperCase();
                const mbTag = v.size_mb ? `${v.size_mb} MB` : '';
                return `
                    <div class="signage-thumb ${isSel ? 'is-selected' : ''}" data-vid-rel="${escapeHTML(v.rel_path)}" onclick="selectSignageVideo(this.getAttribute('data-vid-rel'))" title="คลิกเพื่อฉายวิดีโอนี้ขึ้นจอทันที">
                        <video src="${escapeHTML(v.url)}#t=0.5" muted preload="metadata" playsinline></video>
                        <span class="signage-vid-badge"><i class="ph-fill ph-play" style="margin-right:3px;"></i>${escapeHTML(extTag)}${mbTag ? ' • ' + escapeHTML(mbTag) : ''}</span>
                        <button type="button" class="signage-thumb-del" data-vid-rel="${escapeHTML(v.rel_path)}" onclick="event.stopPropagation(); deleteSignageVideo(this.getAttribute('data-vid-rel'))" title="ลบวิดีโอนี้">
                            <i class="ph-bold ph-x"></i>
                        </button>
                    </div>
                `;
            }).join('');
        }

        function renderSignageDocGallery() {
            const box = document.getElementById('sgDocGallery');
            if (!box) return;
            const dSrc = signageDraft.doc_source || 'pdf';
            const filtered = Array.isArray(signageDocs) ? signageDocs.filter(d => d.ext === dSrc) : [];
            if (filtered.length === 0) {
                const label = dSrc === 'pptx' ? 'ไฟล์ PowerPoint (.pptx)' : 'ไฟล์ PDF (.pdf)';
                box.innerHTML = `<div style="text-align:center;padding:16px 12px;border-radius:12px;border:1.5px dashed #cbd5e1;color:#64748b;font-size:12px;">ยังไม่มี${label}ในคลัง — กดปุ่ม <strong>อัปโหลด PDF / PPTX</strong> ด้านบนได้เลย (สูงสุด 60 MB)</div>`;
                return;
            }
            box.innerHTML = filtered.map(d => {
                const isSel = signageDraft.doc_url === d.rel_path;
                const isPdf = d.ext === 'pdf';
                return `
                    <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl border cursor-pointer transition-colors ${isSel ? 'bg-indigo-50 border-indigo-400' : 'bg-white border-slate-200 hover:border-slate-300'}"
                        data-doc-rel="${escapeHTML(d.rel_path)}" data-doc-ext="${escapeHTML(d.ext)}"
                        onclick="selectSignageDoc(this.getAttribute('data-doc-rel'), this.getAttribute('data-doc-ext'))">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="w-9 h-9 rounded-lg flex items-center justify-center shrink-0 ${isPdf ? 'bg-rose-50 text-rose-600 border border-rose-200' : 'bg-orange-50 text-orange-600 border border-orange-200'}">
                                <i class="ph-fill ${isPdf ? 'ph-file-pdf' : 'ph-file-ppt'} text-lg"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-slate-800 truncate">${escapeHTML(d.name)}</div>
                                <div class="text-[11px] text-slate-500">${escapeHTML(String(d.ext).toUpperCase())} • ${escapeHTML(String(d.size_mb || 0))} MB ${isSel ? '• กำลังใช้งานอยู่' : ''}</div>
                            </div>
                        </div>
                        <div class="flex items-center gap-1.5 shrink-0">
                            <span class="px-2 py-1 rounded-lg text-[11px] font-bold ${isSel ? 'bg-indigo-600 text-white' : 'bg-slate-100 text-slate-700'}">${isSel ? 'กำลังฉาย' : 'เลือกฉาย'}</span>
                            <button type="button" data-doc-rel="${escapeHTML(d.rel_path)}" onclick="event.stopPropagation(); deleteSignageDoc(this.getAttribute('data-doc-rel'))" class="w-7 h-7 rounded-lg bg-rose-50 text-rose-600 hover:bg-rose-600 hover:text-white border border-rose-200 flex items-center justify-center cursor-pointer" title="ลบเอกสารนี้">
                                <i class="ph-bold ph-trash text-xs"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        function renderSignageDeckTray() {
            const box = document.getElementById('sgDeckTray');
            if (!box) return;
            const deck = Array.isArray(signageDraft.deck_images) ? signageDraft.deck_images : [];
            if (deck.length === 0) {
                box.innerHTML = '<div style="grid-column:1/-1;text-align:center;padding:18px 12px;border-radius:12px;border:1.5px dashed #cbd5e1;color:#64748b;font-size:12px;">ยังไม่มีรูปในชุดสไลด์ — กดปุ่ม <strong>เพิ่มรูปเข้าชุดสไลด์ (เลือกหลายไฟล์)</strong> เพื่อนำเข้าภาพสไลด์ได้สูงสุด 40 หน้า</div>';
                return;
            }
            const curPage = Math.max(1, Math.min(deck.length, Number(signageDraft.doc_page || 1)));
            box.innerHTML = deck.map((rel, i) => {
                const pageNo = i + 1;
                const isSel = pageNo === curPage;
                const url = '../../' + rel.replace(/^\/+/, '');
                return `
                    <div class="signage-thumb ${isSel ? 'is-selected' : ''}" onclick="jumpSignageDocPage(${pageNo})" title="คลิกเพื่อฉายสไลด์หน้า ${pageNo}">
                        <img src="${escapeHTML(url)}" alt="Slide ${pageNo}" loading="lazy">
                        <span class="signage-vid-badge">หน้า ${pageNo}</span>
                        <button type="button" class="signage-thumb-del" onclick="event.stopPropagation(); removeDeckSlideIndex(${i})" title="ลบหน้านี้ออกจากชุด">
                            <i class="ph-bold ph-x"></i>
                        </button>
                    </div>
                `;
            }).join('');
        }

        async function inspectPdfPageCount(fileOrUrl) {
            if (!window.pdfjsLib) return 0;
            try {
                let src = fileOrUrl;
                let revokeUrl = '';
                if (fileOrUrl instanceof Blob) {
                    revokeUrl = URL.createObjectURL(fileOrUrl);
                    src = revokeUrl;
                }
                const task = window.pdfjsLib.getDocument(src);
                const pdf = await task.promise;
                const n = Number(pdf.numPages || 0);
                try { pdf.destroy(); } catch (e) {}
                if (revokeUrl) { try { URL.revokeObjectURL(revokeUrl); } catch (e) {} }
                return n;
            } catch (e) {
                return 0;
            }
        }

        window.setSignageDocSource = function (src) {
            readSignageFormIntoDraft();
            signageDraft.mode = 'document';
            signageDraft.doc_source = ['pdf', 'pptx', 'deck', 'embed'].includes(src) ? src : 'pdf';
            signageDraft.hide_chrome = true;
            populateSignageFormFromDraft();
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.stepSignageDocPage = function (delta) {
            readSignageFormIntoDraft();
            const dSrc = signageDraft.doc_source || 'pdf';
            const total = dSrc === 'deck'
                ? (Array.isArray(signageDraft.deck_images) ? signageDraft.deck_images.length : 0)
                : Number(signageDraft.doc_total_pages || 0);
            let next = Number(signageDraft.doc_page || 1) + Number(delta || 0);
            if (next < 1) next = total > 0 ? total : 1;
            if (total > 0 && next > total) next = 1;
            signageDraft.doc_page = next;
            populateSignageFormFromDraft();
            applySignageToScreen(true, false);
        };

        window.jumpSignageDocPage = function (pageNum) {
            readSignageFormIntoDraft();
            const dSrc = signageDraft.doc_source || 'pdf';
            const total = dSrc === 'deck'
                ? (Array.isArray(signageDraft.deck_images) ? signageDraft.deck_images.length : 0)
                : Number(signageDraft.doc_total_pages || 0);
            let p = Math.max(1, parseInt(pageNum, 10) || 1);
            if (total > 0 && p > total) p = total;
            signageDraft.doc_page = p;
            populateSignageFormFromDraft();
            applySignageToScreen(true, false);
        };

        window.selectSignageDoc = async function (relPath, ext) {
            if (!relPath) return;
            readSignageFormIntoDraft();
            signageDraft.mode = 'document';
            signageDraft.doc_source = (ext === 'pptx') ? 'pptx' : 'pdf';
            signageDraft.doc_url = relPath;
            signageDraft.doc_page = 1;
            signageDraft.hide_chrome = true;
            if (signageDraft.doc_source === 'pdf') {
                const nPages = await inspectPdfPageCount('../../' + relPath.replace(/^\/+/, ''));
                signageDraft.doc_total_pages = nPages;
            } else {
                signageDraft.doc_total_pages = 0;
            }
            populateSignageFormFromDraft();
            applySignageToScreen(true, true);
        };

        window.uploadSignageDoc = async function (inputEl) {
            const file = inputEl && inputEl.files ? inputEl.files[0] : null;
            if (!file) return;
            const maxBytes = 60 * 1024 * 1024;
            const isPdf = /\.pdf$/i.test(file.name || '') || file.type === 'application/pdf';
            const isPptx = /\.pptx$/i.test(file.name || '') || file.type === 'application/vnd.openxmlformats-officedocument.presentationml.presentation';
            if (!isPdf && !isPptx) {
                Swal.fire('รองรับเฉพาะ PDF / PPTX', 'กรุณาเลือกไฟล์ .pdf หรือ .pptx เท่านั้น (สำหรับ PowerPoint แนะนำบันทึกเป็น PDF เพื่อคุมเปลี่ยนหน้าสดได้ทันที)', 'warning');
                inputEl.value = '';
                return;
            }
            if (file.size <= 0 || file.size > maxBytes) {
                Swal.fire('ขนาดไฟล์เกินกำหนด', 'ไฟล์เอกสารต้องมีขนาดไม่เกิน 60 MB', 'warning');
                inputEl.value = '';
                return;
            }

            const btn = document.getElementById('btnUploadDoc');
            const progWrap = document.getElementById('sgDocProgressWrap');
            const progText = document.getElementById('sgDocProgressText');
            const progPct = document.getElementById('sgDocProgressPct');
            const progBar = document.getElementById('sgDocProgressBar');
            if (btn) btn.disabled = true;
            if (progWrap) progWrap.classList.remove('hidden');

            const pdfPages = isPdf ? await inspectPdfPageCount(file) : 0;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const chunkSize = 1536 * 1024;
            const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
            const randBytes = new Uint8Array(12);
            if (window.crypto && window.crypto.getRandomValues) window.crypto.getRandomValues(randBytes);
            const uploadId = Array.from(randBytes).map(b => b.toString(16).padStart(2, '0')).join('');

            try {
                let lastJson = null;
                for (let idx = 0; idx < totalChunks; idx++) {
                    const start = idx * chunkSize;
                    const end = Math.min(file.size, start + chunkSize);
                    const blob = file.slice(start, end);
                    if (progText) progText.textContent = `กำลังอัปโหลดเอกสาร (${idx + 1}/${totalChunks})...`;
                    const pct = Math.round((idx / totalChunks) * 100);
                    if (progPct) progPct.textContent = pct + '%';
                    if (progBar) progBar.style.width = pct + '%';

                    const fd = new FormData();
                    fd.append('action', 'upload_signage_doc_chunk');
                    fd.append('upload_id', uploadId);
                    fd.append('chunk_index', String(idx));
                    fd.append('total_chunks', String(totalChunks));
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                    fd.append('chunk', blob, 'doc_chunk_' + idx + '.part');

                    const res = await fetch(API_URL, { method: 'POST', body: fd });
                    const json = await res.json();
                    if (!res.ok || !json || !json.success) {
                        throw new Error((json && json.message) || 'อัปโหลดเอกสารไม่สำเร็จ');
                    }
                    lastJson = json;
                    const donePct = Math.round(((idx + 1) / totalChunks) * 100);
                    if (progPct) progPct.textContent = donePct + '%';
                    if (progBar) progBar.style.width = donePct + '%';
                }

                if (lastJson && lastJson.done && lastJson.doc) {
                    signageDocs = Array.isArray(lastJson.docs) ? lastJson.docs : signageDocs;
                    readSignageFormIntoDraft();
                    signageDraft.mode = 'document';
                    signageDraft.doc_source = lastJson.doc.ext === 'pptx' ? 'pptx' : 'pdf';
                    signageDraft.doc_url = lastJson.doc.rel_path;
                    signageDraft.doc_name = file.name || lastJson.doc.name;
                    signageDraft.doc_page = 1;
                    signageDraft.doc_total_pages = pdfPages;
                    signageDraft.hide_chrome = true;
                    populateSignageFormFromDraft();
                    applySignageToScreen(true, true);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: `อัปโหลดและฉาย ${lastJson.doc.ext.toUpperCase()} ขึ้นจอแล้ว` + (pdfPages > 0 ? ` (${pdfPages} หน้า)` : ''), showConfirmButton: false, timer: 3200 });
                } else {
                    throw new Error('เซิร์ฟเวอร์ประกอบไฟล์เอกสารไม่สมบูรณ์');
                }
            } catch (err) {
                Swal.fire('อัปโหลดเอกสารไม่สำเร็จ', (err && err.message) || 'กรุณาตรวจสอบไฟล์ PDF/PPTX แล้วลองใหม่', 'error');
            } finally {
                if (inputEl) inputEl.value = '';
                if (btn) btn.disabled = false;
                setTimeout(() => {
                    if (progWrap) progWrap.classList.add('hidden');
                    if (progBar) progBar.style.width = '0%';
                }, 700);
            }
        };

        window.deleteSignageDoc = async function (relPath) {
            if (!relPath) return;
            const c = await Swal.fire({
                title: 'ลบไฟล์เอกสารนี้?',
                text: 'ไฟล์จะถูกลบออกจากคลังสื่อบนเซิร์ฟเวอร์',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ลบไฟล์',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48'
            });
            if (!c.isConfirmed) return;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'delete_signage_doc');
            fd.append('rel_path', relPath);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const json = await res.json();
                if (json && json.success) {
                    signageDocs = Array.isArray(json.docs) ? json.docs : [];
                    if (signageDraft.doc_url === relPath) {
                        signageDraft.doc_url = '';
                        signageDraft.doc_page = 1;
                        signageDraft.doc_total_pages = 0;
                    }
                    populateSignageFormFromDraft();
                    if (state.slide === 'event_signage') applySignageToScreen(false, false);
                }
            } catch (e) {}
        };

        window.uploadSignageDeckImages = async function (inputEl) {
            const files = inputEl && inputEl.files ? Array.from(inputEl.files) : [];
            if (!files.length) return;
            const btn = document.getElementById('btnUploadDeck');
            if (btn) btn.disabled = true;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const currentDeck = Array.isArray(signageDraft.deck_images) ? [...signageDraft.deck_images] : [];
            let uploaded = 0;

            try {
                for (const f of files) {
                    if (currentDeck.length >= 40) break;
                    const fd = new FormData();
                    fd.append('action', 'upload_signage_image');
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                    fd.append('image', f);
                    const res = await fetch(API_URL, { method: 'POST', body: fd });
                    const json = await res.json();
                    if (json && json.success && json.image && json.image.rel_path) {
                        signageImages = Array.isArray(json.images) ? json.images : signageImages;
                        currentDeck.push(json.image.rel_path);
                        uploaded++;
                    }
                }
                if (uploaded > 0) {
                    readSignageFormIntoDraft();
                    signageDraft.mode = 'document';
                    signageDraft.doc_source = 'deck';
                    signageDraft.deck_images = currentDeck;
                    signageDraft.doc_page = Math.max(1, Math.min(currentDeck.length, Number(signageDraft.doc_page || 1)));
                    signageDraft.doc_total_pages = currentDeck.length;
                    signageDraft.hide_chrome = true;
                    populateSignageFormFromDraft();
                    applySignageToScreen(true, true);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: `เพิ่ม ${uploaded} สไลด์เข้าชุดสไลด์และฉายขึ้นจอแล้ว`, showConfirmButton: false, timer: 2800 });
                } else {
                    Swal.fire('อัปโหลดไม่สำเร็จ', 'กรุณาเลือกไฟล์รูป JPG, PNG หรือ WebP ขนาดไม่เกิน 8 MB', 'warning');
                }
            } catch (e) {
                Swal.fire('เกิดข้อผิดพลาด', 'ไม่สามารถอัปโหลดรูปเข้าชุดสไลด์ได้', 'error');
            } finally {
                if (inputEl) inputEl.value = '';
                if (btn) btn.disabled = false;
            }
        };

        window.removeDeckSlideIndex = function (idx) {
            const deck = Array.isArray(signageDraft.deck_images) ? [...signageDraft.deck_images] : [];
            if (idx < 0 || idx >= deck.length) return;
            deck.splice(idx, 1);
            signageDraft.deck_images = deck;
            signageDraft.doc_total_pages = deck.length;
            if (signageDraft.doc_page > deck.length) signageDraft.doc_page = Math.max(1, deck.length);
            populateSignageFormFromDraft();
            if (state.slide === 'event_signage') applySignageToScreen(false, false);
        };

        window.clearSignageDeck = function () {
            signageDraft.deck_images = [];
            signageDraft.doc_page = 1;
            signageDraft.doc_total_pages = 0;
            populateSignageFormFromDraft();
            if (state.slide === 'event_signage') applySignageToScreen(false, false);
        };

        window.applySignageDocEmbed = function () {
            const raw = (document.getElementById('sgDocEmbedInput')?.value || '').trim();
            if (!raw) {
                Swal.fire('กรุณาวางลิงก์สไลด์', 'รองรับลิงก์แชร์จาก Google Slides, Canva หรือ OneDrive / Office Online', 'warning');
                return;
            }
            const okHost = /https:\/\/(docs\.google\.com\/presentation|www\.canva\.com\/design|canva\.com\/design|view\.officeapps\.live\.com|onedrive\.live\.com)/i.test(raw);
            if (!okHost) {
                Swal.fire('ลิงก์ไม่รองรับ', 'เพื่อความปลอดภัย รองรับเฉพาะลิงก์ HTTPS จาก Google Slides, Canva หรือ Microsoft OneDrive / Office Online เท่านั้น', 'warning');
                return;
            }
            readSignageFormIntoDraft();
            signageDraft.mode = 'document';
            signageDraft.doc_source = 'embed';
            signageDraft.doc_embed_url = raw;
            signageDraft.hide_chrome = true;
            populateSignageFormFromDraft();
            applySignageToScreen(true, true);
        };

        function renderSignagePresetsList() {
            const box = document.getElementById('sgPresetsList');
            if (!box) return;
            if (!Array.isArray(signagePresets) || signagePresets.length === 0) {
                box.innerHTML = '<div style="text-align:center;padding:24px 12px;color:#94a3b8;font-size:12.5px;border:1.5px dashed #e2e8f0;border-radius:14px;">ยังไม่มีป้ายงานที่บันทึกไว้</div>';
                return;
            }
            const modeMeta = {
                text: { label: 'ป้ายข้อความ', cls: 'background:#eef2ff;color:#4338ca;' },
                poster: { label: 'โปสเตอร์', cls: 'background:#ecfdf5;color:#047857;' },
                video: { label: 'วิดีโอ', cls: 'background:#fdf2f8;color:#be185d;' },
                countdown: { label: 'นับถอยหลัง', cls: 'background:#fffbeb;color:#b45309;' }
            };
            const dotColors = {
                building: '#ea580c',
                building_light: '#38bdf8',
                digit: '#f15927',
                white: '#6366f1',
                royal: '#1e3a8a',
                gala: '#d97706'
            };
            box.innerHTML = signagePresets.map(p => {
                const sg = p.signage || {};
                const mm = modeMeta[sg.mode] || modeMeta.text;
                const dot = sg.mode === 'video' ? '#db2777' : (dotColors[sg.style] || '#64748b');
                const isAct = signageDraft.preset_id && signageDraft.preset_id === p.id;
                const previewLine = sg.mode === 'poster'
                    ? (sg.image_url ? 'รูปป้ายโปสเตอร์เต็มจอ' : 'ยังไม่ได้เลือกรูป')
                    : (sg.mode === 'video'
                        ? (sg.video_source === 'youtube'
                            ? (sg.youtube_id ? ('YouTube • ' + sg.youtube_id) : 'ยังไม่ได้ใส่ลิงก์ YouTube')
                            : (sg.video_url ? 'วิดีโอเต็มจอ / ฉากหลังเคลื่อนไหว' : 'ยังไม่ได้เลือกไฟล์วิดีโอ'))
                        : String(sg.headline || sg.tag || '').replace(/\s+/g, ' ').slice(0, 65));
                return `
                    <div class="signage-preset-card ${isAct ? 'is-active' : ''}">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center gap-1.5 mb-1">
                                    <span style="width:9px;height:9px;border-radius:999px;background:${dot};flex-shrink:0;"></span>
                                    <span class="text-xs font-bold text-slate-900 truncate">${escapeHTML(p.name)}</span>
                                </div>
                                <div class="text-[11px] text-slate-500 truncate">${escapeHTML(previewLine || '-')}</div>
                            </div>
                            <span style="padding:2px 8px;border-radius:999px;font-size:10px;font-weight:700;white-space:nowrap;${mm.cls}">${mm.label}</span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <button type="button" class="preset-mini-btn preset-mini-btn-cast" data-pid="${escapeHTML(p.id)}" onclick="loadSignagePreset(this.getAttribute('data-pid'), true)">
                                <i class="ph-bold ph-broadcast"></i> ฉายขึ้นจอ
                            </button>
                            <button type="button" class="preset-mini-btn" data-pid="${escapeHTML(p.id)}" onclick="loadSignagePreset(this.getAttribute('data-pid'), false)">
                                <i class="ph-bold ph-pencil-simple"></i> แก้ไข
                            </button>
                            <button type="button" class="preset-mini-btn" style="margin-left:auto;color:#dc2626;" data-pid="${escapeHTML(p.id)}" onclick="deleteSignagePreset(this.getAttribute('data-pid'))" title="ลบป้ายนี้">
                                <i class="ph-bold ph-trash"></i>
                            </button>
                        </div>
                    </div>
                `;
            }).join('');
        }

        window.scrollToSignageStudio = function () {
            const el = document.getElementById('signageStudioSection');
            if (el) el.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        };

        window.setSignageMode = function (mode) {
            readSignageFormIntoDraft();
            signageDraft.mode = ['text', 'poster', 'countdown', 'video', 'document'].includes(mode) ? mode : 'text';
            if (signageDraft.mode === 'video' || signageDraft.mode === 'document') {
                signageDraft.hide_chrome = true;
            }
            populateSignageFormFromDraft();
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.setSignageVideoSource = function (src) {
            readSignageFormIntoDraft();
            signageDraft.video_source = (src === 'youtube') ? 'youtube' : 'upload';
            populateSignageFormFromDraft();
        };

        window.onYoutubeInputChanged = function () {
            const raw = document.getElementById('sgYoutubeInput')?.value || '';
            const ytId = extractYoutubeId(raw);
            const st = document.getElementById('sgYoutubeStatus');
            if (!st) return;
            if (!raw.trim()) {
                st.textContent = 'วางลิงก์วิดีโอ YouTube ที่เปิดสาธารณะ (Public / Unlisted) แล้วกดปุ่มฉายขึ้นจอ';
            } else if (ytId) {
                st.innerHTML = `<span style="color:#059669;">พบวิดีโอ YouTube ID: <strong class="font-mono">${escapeHTML(ytId)}</strong> พร้อมฉายขึ้นจอ</span>`;
            } else {
                st.innerHTML = '<span style="color:#dc2626;">รูปแบบลิงก์ YouTube ไม่ถูกต้อง กรุณาคัดลอกลิงก์จากช่องที่อยู่เว็บ YouTube</span>';
            }
        };

        window.applySignageYoutube = function () {
            const raw = document.getElementById('sgYoutubeInput')?.value || '';
            const ytId = extractYoutubeId(raw);
            if (!ytId) {
                Swal.fire('ลิงก์ YouTube ไม่ถูกต้อง', 'กรุณาวางลิงก์ YouTube เช่น https://www.youtube.com/watch?v=... หรือ https://youtu.be/...', 'warning');
                return;
            }
            readSignageFormIntoDraft();
            signageDraft.mode = 'video';
            signageDraft.video_source = 'youtube';
            signageDraft.youtube_id = ytId;
            signageDraft.video_paused = false;
            signageDraft.hide_chrome = true;
            populateSignageFormFromDraft();
            applySignageToScreen(true, true);
        };

        window.selectSignageVideo = function (relPath) {
            readSignageFormIntoDraft();
            signageDraft.mode = 'video';
            signageDraft.video_source = 'upload';
            signageDraft.video_url = relPath || '';
            signageDraft.video_paused = false;
            signageDraft.hide_chrome = true;
            populateSignageFormFromDraft();
            applySignageToScreen(true, true);
        };

        window.toggleSignageVideoPause = function () {
            readSignageFormIntoDraft();
            signageDraft.video_paused = !Boolean(signageDraft.video_paused);
            updateVideoControlButtonsUI();
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.toggleSignageVideoMute = function () {
            readSignageFormIntoDraft();
            signageDraft.video_muted = (signageDraft.video_muted === false);
            updateVideoControlButtonsUI();
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.restartSignageVideo = function () {
            readSignageFormIntoDraft();
            signageDraft.video_paused = false;
            signageDraft.video_restart_ts = Math.floor(Date.now() / 1000);
            updateVideoControlButtonsUI();
            applySignageToScreen(true, false);
        };

        let activeVideoTranscodeAbort = null;

        window.cancelBrowserVideoTranscode = function () {
            if (activeVideoTranscodeAbort && typeof activeVideoTranscodeAbort.abort === 'function') {
                activeVideoTranscodeAbort.abort();
            }
        };

        function canBrowserTranscodeVideo() {
            return (typeof window.MediaRecorder !== 'undefined')
                && (typeof HTMLCanvasElement !== 'undefined')
                && (typeof HTMLCanvasElement.prototype.captureStream === 'function');
        }

        function pickBestRecorderMime() {
            if (typeof window.MediaRecorder === 'undefined' || typeof MediaRecorder.isTypeSupported !== 'function') {
                return '';
            }
            const candidates = [
                'video/webm;codecs=vp9,opus',
                'video/webm;codecs=vp8,opus',
                'video/webm;codecs=vp9',
                'video/webm;codecs=vp8',
                'video/webm',
                'video/mp4;codecs=avc1.42E01E,mp4a.40.2',
                'video/mp4'
            ];
            for (const c of candidates) {
                try {
                    if (MediaRecorder.isTypeSupported(c)) return c;
                } catch (e) {}
            }
            return '';
        }

        function inspectVideoFileSize(file) {
            return new Promise((resolve) => {
                let done = false;
                const url = URL.createObjectURL(file);
                const v = document.createElement('video');
                const finish = (w, h, dur) => {
                    if (done) return;
                    done = true;
                    try { URL.revokeObjectURL(url); } catch (e) {}
                    v.removeAttribute('src');
                    resolve({ w: w || 0, h: h || 0, duration: Number.isFinite(dur) ? dur : 0 });
                };
                v.preload = 'metadata';
                v.muted = true;
                v.onloadedmetadata = () => finish(v.videoWidth, v.videoHeight, v.duration);
                v.onerror = () => finish(0, 0, 0);
                setTimeout(() => finish(0, 0, 0), 6000);
                v.src = url;
            });
        }

        function transcodeVideoInBrowser(file, targetHeight, srcDim, onProgress, abortCtrl) {
            return new Promise((resolve, reject) => {
                if (!canBrowserTranscodeVideo()) {
                    reject(new Error('เบราว์เซอร์นี้ไม่รองรับการย่อวิดีโออัตโนมัติ'));
                    return;
                }
                const mimeType = pickBestRecorderMime();
                if (!mimeType) {
                    reject(new Error('ไม่พบตัวเข้ารหัสวิดีโอที่รองรับในเบราว์เซอร์นี้'));
                    return;
                }

                const scale = targetHeight / Math.max(1, srcDim.h);
                const outW = Math.max(2, Math.round((srcDim.w * scale) / 2) * 2);
                const outH = Math.max(2, Math.round(targetHeight / 2) * 2);
                const videoBps = targetHeight >= 1080 ? 6500000 : (targetHeight >= 720 ? 3500000 : 1800000);

                const objUrl = URL.createObjectURL(file);
                const video = document.createElement('video');
                video.src = objUrl;
                video.playsInline = true;
                video.preload = 'auto';
                video.crossOrigin = 'anonymous';
                // Keep hidden offscreen while decoding
                video.style.position = 'fixed';
                video.style.left = '-9999px';
                video.style.top = '-9999px';
                video.style.width = '1px';
                video.style.height = '1px';
                video.style.opacity = '0';
                document.body.appendChild(video);

                const canvas = document.createElement('canvas');
                canvas.width = outW;
                canvas.height = outH;
                const ctx = canvas.getContext('2d', { alpha: false });
                if (ctx) {
                    ctx.imageSmoothingEnabled = true;
                    ctx.imageSmoothingQuality = 'high';
                }

                let settled = false;
                let rafId = 0;
                let vfcId = 0;
                let recorder = null;
                let audioCtx = null;
                let combinedStream = null;
                const chunks = [];

                const cleanup = () => {
                    if (rafId) cancelAnimationFrame(rafId);
                    if (vfcId && typeof video.cancelVideoFrameCallback === 'function') {
                        try { video.cancelVideoFrameCallback(vfcId); } catch (e) {}
                    }
                    try { video.pause(); } catch (e) {}
                    try { video.removeAttribute('src'); video.load(); } catch (e) {}
                    try { if (video.parentNode) video.parentNode.removeChild(video); } catch (e) {}
                    try { URL.revokeObjectURL(objUrl); } catch (e) {}
                    try {
                        if (combinedStream) combinedStream.getTracks().forEach(t => t.stop());
                    } catch (e) {}
                    try {
                        if (audioCtx && audioCtx.state !== 'closed') audioCtx.close();
                    } catch (e) {}
                };

                const fail = (msg) => {
                    if (settled) return;
                    settled = true;
                    try { if (recorder && recorder.state !== 'inactive') recorder.stop(); } catch (e) {}
                    cleanup();
                    reject(new Error(msg));
                };

                if (abortCtrl) {
                    abortCtrl.abort = () => fail('USER_CANCELLED');
                }

                video.onerror = () => fail('ไม่สามารถอ่านไฟล์วิดีโอเพื่อย่อความละเอียดได้');

                video.onloadedmetadata = async () => {
                    try {
                        const canvasStream = canvas.captureStream(30);
                        const tracks = [...canvasStream.getVideoTracks()];

                        // Capture original audio silently (without playing to speakers) via Web Audio API
                        try {
                            const AudioCtx = window.AudioContext || window.webkitAudioContext;
                            if (AudioCtx) {
                                audioCtx = new AudioCtx();
                                if (audioCtx.state === 'suspended') {
                                    await audioCtx.resume();
                                }
                                const srcNode = audioCtx.createMediaElementSource(video);
                                const destNode = audioCtx.createMediaStreamDestination();
                                srcNode.connect(destNode);
                                const audioTracks = destNode.stream.getAudioTracks();
                                if (audioTracks.length > 0) {
                                    tracks.push(audioTracks[0]);
                                }
                                video.muted = false;
                                video.volume = 1.0;
                            } else {
                                video.muted = true;
                            }
                        } catch (audioErr) {
                            video.muted = true;
                        }

                        combinedStream = new MediaStream(tracks);
                        const recOpts = { mimeType, videoBitsPerSecond: videoBps };
                        recorder = new MediaRecorder(combinedStream, recOpts);
                        recorder.ondataavailable = (ev) => {
                            if (ev.data && ev.data.size > 0) chunks.push(ev.data);
                        };
                        recorder.onerror = () => fail('เกิดข้อผิดพลาดระหว่างเข้ารหัสวิดีโอในเบราว์เซอร์');
                        recorder.onstop = () => {
                            if (settled) return;
                            const blobType = mimeType.split(';')[0] || 'video/webm';
                            const outBlob = new Blob(chunks, { type: blobType });
                            cleanup();
                            if (!outBlob || outBlob.size < 1024) {
                                settled = true;
                                reject(new Error('ไฟล์ที่ย่อมีขนาดไม่ถูกต้อง'));
                                return;
                            }
                            const outExt = blobType.includes('mp4') ? 'mp4' : 'webm';
                            const baseName = String(file.name || 'backdrop').replace(/\.[^.]+$/, '');
                            const outFile = new File([outBlob], `${baseName}_${outH}p.${outExt}`, { type: blobType });
                            settled = true;
                            resolve({ file: outFile, width: outW, height: outH, mime: blobType });
                        };

                        const drawFrame = () => {
                            if (settled || video.ended) return;
                            if (ctx && video.readyState >= 2) {
                                ctx.drawImage(video, 0, 0, outW, outH);
                            }
                            if (onProgress && video.duration > 0) {
                                const pct = Math.min(99, Math.max(0, Math.round((video.currentTime / video.duration) * 100)));
                                onProgress(pct, video.currentTime, video.duration, outW, outH);
                            }
                            if (typeof video.requestVideoFrameCallback === 'function') {
                                vfcId = video.requestVideoFrameCallback(drawFrame);
                            } else {
                                rafId = requestAnimationFrame(drawFrame);
                            }
                        };

                        video.onended = () => {
                            if (settled) return;
                            if (ctx) {
                                try { ctx.drawImage(video, 0, 0, outW, outH); } catch (e) {}
                            }
                            if (onProgress) onProgress(100, video.duration || 0, video.duration || 0, outW, outH);
                            setTimeout(() => {
                                try {
                                    if (recorder && recorder.state !== 'inactive') recorder.stop();
                                } catch (e) {
                                    fail('หยุดการบันทึกวิดีโอไม่สำเร็จ');
                                }
                            }, 120);
                        };

                        recorder.start(250);
                        await video.play();
                        drawFrame();
                    } catch (startErr) {
                        fail((startErr && startErr.message) || 'ไม่สามารถเริ่มย่อวิดีโอในเบราว์เซอร์ได้');
                    }
                };
            });
        }

        window.uploadSignageVideo = async function (inputEl) {
            const origFile = inputEl && inputEl.files ? inputEl.files[0] : null;
            if (!origFile) return;
            const maxBytes = 150 * 1024 * 1024;
            const extOk = /\.(mp4|webm)$/i.test(origFile.name || '') || origFile.type === 'video/mp4' || origFile.type === 'video/webm';
            if (!extOk) {
                Swal.fire('รองรับเฉพาะ MP4 / WebM', 'กรุณาเลือกไฟล์วิดีโอนามสกุล .mp4 หรือ .webm เท่านั้น', 'warning');
                inputEl.value = '';
                return;
            }

            const dim = await inspectVideoFileSize(origFile);
            const targetSel = document.getElementById('sgVideoTargetHeight');
            const targetHeight = targetSel ? Number(targetSel.value || 0) : 0;
            const needsDownscale = (targetHeight > 0 && dim.h > targetHeight);

            const btn = document.getElementById('btnUploadVideo');
            const progWrap = document.getElementById('sgVideoProgressWrap');
            const progText = document.getElementById('sgVideoProgressText');
            const progPct = document.getElementById('sgVideoProgressPct');
            const progBar = document.getElementById('sgVideoProgressBar');
            const cancelBtn = document.getElementById('btnCancelVideoTranscode');

            let fileToUpload = origFile;
            let browserTranscodeNote = '';

            if (needsDownscale && !FFMPEG_AVAILABLE && canBrowserTranscodeVideo()) {
                let doBrowserTranscode = true;
                if (dim.duration > 90) {
                    const estSec = Math.ceil(dim.duration);
                    const choice = await Swal.fire({
                        title: `ย่อความละเอียดเป็น ${targetHeight}p?`,
                        html: `ไฟล์ต้นฉบับมีขนาด <strong>${dim.w}×${dim.h}</strong> (ยาวประมาณ ${estSec} วินาที)<br>การย่อในเบราว์เซอร์จะใช้เวลาประมาณ <strong>${estSec} วินาที</strong> แล้วอัปโหลดให้อัตโนมัติ`,
                        icon: 'question',
                        showDenyButton: true,
                        showCancelButton: true,
                        confirmButtonText: `ย่อเป็น ${targetHeight}p แล้วอัปโหลด`,
                        denyButtonText: 'อัปโหลดต้นฉบับแทน',
                        cancelButtonText: 'ยกเลิก',
                        confirmButtonColor: '#4f46e5',
                        denyButtonColor: '#475569'
                    });
                    if (choice.isDismissed) {
                        inputEl.value = '';
                        return;
                    }
                    doBrowserTranscode = choice.isConfirmed;
                }

                if (doBrowserTranscode) {
                    if (btn) btn.disabled = true;
                    if (progWrap) progWrap.classList.remove('hidden');
                    if (cancelBtn) cancelBtn.classList.remove('hidden');
                    if (progBar) progBar.style.width = '0%';
                    if (progPct) progPct.textContent = '0%';
                    if (progText) progText.textContent = `กำลังเตรียมย่อวิดีโอจาก ${dim.w}×${dim.h} เป็น ${targetHeight}p...`;

                    activeVideoTranscodeAbort = { abort: null };
                    try {
                        const out = await transcodeVideoInBrowser(
                            origFile,
                            targetHeight,
                            dim,
                            (pct, curSec, totalSec, outW, outH) => {
                                if (progText) {
                                    progText.textContent = `กำลังย่อวิดีโอในเบราว์เซอร์ (${dim.w}×${dim.h} → ${outW}×${outH}) • ${curSec.toFixed(1)}/${totalSec.toFixed(1)} วิ`;
                                }
                                if (progPct) progPct.textContent = pct + '%';
                                if (progBar) progBar.style.width = pct + '%';
                            },
                            activeVideoTranscodeAbort
                        );
                        fileToUpload = out.file;
                        const origMb = (origFile.size / (1024 * 1024)).toFixed(1);
                        const newMb = (fileToUpload.size / (1024 * 1024)).toFixed(1);
                        browserTranscodeNote = `ย่อเป็น ${out.width}×${out.height} เรียบร้อย (${origMb} MB → ${newMb} MB)`;
                    } catch (tcErr) {
                        if (cancelBtn) cancelBtn.classList.add('hidden');
                        activeVideoTranscodeAbort = null;
                        if (tcErr && tcErr.message === 'USER_CANCELLED') {
                            if (btn) btn.disabled = false;
                            if (progWrap) progWrap.classList.add('hidden');
                            inputEl.value = '';
                            Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'ยกเลิกการย่อและอัปโหลดวิดีโอแล้ว', showConfirmButton: false, timer: 2200 });
                            return;
                        }
                        // Graceful fallback to original file if browser encoder fails
                        Swal.fire({
                            toast: true, position: 'top-end', icon: 'warning', timer: 3800, showConfirmButton: false,
                            title: 'ย่อในเบราว์เซอร์ไม่สำเร็จ — กำลังอัปโหลดไฟล์ต้นฉบับแทน'
                        });
                    } finally {
                        if (cancelBtn) cancelBtn.classList.add('hidden');
                        activeVideoTranscodeAbort = null;
                    }
                }
            }

            if (fileToUpload.size <= 0 || fileToUpload.size > maxBytes) {
                Swal.fire('ขนาดไฟล์เกินกำหนด', 'ไฟล์วิดีโอหลังประมวลผลต้องมีขนาดไม่เกิน 150 MB (แนะนำเลือกลดความละเอียดเป็น 1080p หรือ 720p)', 'warning');
                if (btn) btn.disabled = false;
                if (progWrap) progWrap.classList.add('hidden');
                inputEl.value = '';
                return;
            }

            if (btn) btn.disabled = true;
            if (progWrap) progWrap.classList.remove('hidden');

            const file = fileToUpload;
            const willServerDownscale = FFMPEG_AVAILABLE && browserTranscodeNote === '' && needsDownscale;
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const chunkSize = 1536 * 1024; // 1.5 MB per chunk (safely below strict 2 MB PHP upload_max_filesize)
            const totalChunks = Math.max(1, Math.ceil(file.size / chunkSize));
            const randBytes = new Uint8Array(12);
            if (window.crypto && window.crypto.getRandomValues) {
                window.crypto.getRandomValues(randBytes);
            } else {
                for (let i = 0; i < randBytes.length; i++) randBytes[i] = Math.floor(Math.random() * 256);
            }
            const uploadId = Array.from(randBytes).map(b => b.toString(16).padStart(2, '0')).join('');

            try {
                let lastJson = null;
                for (let idx = 0; idx < totalChunks; idx++) {
                    const start = idx * chunkSize;
                    const end = Math.min(file.size, start + chunkSize);
                    const blob = file.slice(start, end);

                    if (progText) progText.textContent = `กำลังอัปโหลดวิดีโอ (${idx + 1}/${totalChunks})...`;
                    const pct = Math.round(((idx) / totalChunks) * 100);
                    if (progPct) progPct.textContent = pct + '%';
                    if (progBar) progBar.style.width = pct + '%';

                    const fd = new FormData();
                    fd.append('action', 'upload_signage_video_chunk');
                    fd.append('upload_id', uploadId);
                    fd.append('chunk_index', String(idx));
                    fd.append('total_chunks', String(totalChunks));
                    fd.append('target_height', willServerDownscale ? String(targetHeight) : '0');
                    fd.append('src_height', String(dim.h || 0));
                    if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
                    fd.append('chunk', blob, 'chunk_' + idx + '.part');

                    const res = await fetch(API_URL, { method: 'POST', body: fd });
                    const json = await res.json();
                    if (!res.ok || !json || !json.success) {
                        throw new Error((json && json.message) || 'อัปโหลดชิ้นส่วนวิดีโอไม่สำเร็จ');
                    }
                    lastJson = json;
                    const donePct = Math.round(((idx + 1) / totalChunks) * 100);
                    if (progPct) progPct.textContent = donePct + '%';
                    if (progBar) progBar.style.width = donePct + '%';
                    if (idx === totalChunks - 1 && willServerDownscale && progText) {
                        progText.textContent = `เซิร์ฟเวอร์กำลังย่อความละเอียดเป็น ${targetHeight}p...`;
                    }
                }

                if (lastJson && lastJson.done && lastJson.video) {
                    signageVideos = Array.isArray(lastJson.videos) ? lastJson.videos : signageVideos;
                    readSignageFormIntoDraft();
                    signageDraft.mode = 'video';
                    signageDraft.video_source = 'upload';
                    signageDraft.video_url = lastJson.video.rel_path;
                    signageDraft.video_paused = false;
                    signageDraft.hide_chrome = true;
                    populateSignageFormFromDraft();
                    applySignageToScreen(true, true);
                    const finalNote = browserTranscodeNote || lastJson.note || (dim.w && dim.h ? `ความละเอียด ${dim.w}×${dim.h}` : '');
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'อัปโหลดและฉายวิดีโอขึ้นจอแล้ว' + (finalNote ? ' — ' + finalNote : ''), showConfirmButton: false, timer: 4200 });
                } else {
                    throw new Error('เซิร์ฟเวอร์ประกอบไฟล์วิดีโอไม่สมบูรณ์');
                }
            } catch (err) {
                Swal.fire('อัปโหลดวิดีโอไม่สำเร็จ', (err && err.message) || 'กรุณาตรวจสอบไฟล์ MP4/WebM และลองใหม่อีกครั้ง', 'error');
            } finally {
                if (inputEl) inputEl.value = '';
                if (btn) btn.disabled = false;
                if (cancelBtn) cancelBtn.classList.add('hidden');
                setTimeout(() => {
                    if (progWrap) progWrap.classList.add('hidden');
                    if (progBar) progBar.style.width = '0%';
                }, 800);
            }
        };

        window.deleteSignageVideo = async function (relPath) {
            if (!relPath) return;
            const confirm = await Swal.fire({
                title: 'ลบไฟล์วิดีโอนี้?',
                text: 'ไฟล์วิดีโอจะถูกลบออกจากคลังสื่อบนเซิร์ฟเวอร์',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ลบวิดีโอ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#dc2626'
            });
            if (!confirm.isConfirmed) return;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'delete_signage_video');
            fd.append('rel_path', relPath);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const json = await res.json();
                if (json && json.success) {
                    signageVideos = Array.isArray(json.videos) ? json.videos : [];
                    if (signageDraft.video_url === relPath) {
                        signageDraft.video_url = signageVideos[0] ? signageVideos[0].rel_path : '';
                    }
                    renderSignageVideoGallery();
                }
            } catch (e) {}
        };

        window.setSignageStyle = function (style) {
            readSignageFormIntoDraft();
            signageDraft.style = ['white', 'digit', 'royal', 'gala', 'building', 'building_light'].includes(style) ? style : 'digit';
            populateSignageFormFromDraft();
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.toggleSignageQrInputs = function () {
            readSignageFormIntoDraft();
            const wrap = document.getElementById('sgQrInputs');
            if (wrap) wrap.classList.toggle('hidden', !signageDraft.show_qr);
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.onSignageFieldLiveChange = function () {
            readSignageFormIntoDraft();
            if (state.slide === 'event_signage') {
                applySignageToScreen(false, false);
            }
        };

        window.applySignageToScreen = function (switchToSlide8 = true, showToast = true) {
            const nextSignage = readSignageFormIntoDraft();
            const patch = { signage: nextSignage };
            if (switchToSlide8) {
                patch.slide = 'event_signage';
                patch.blackout = false;
            }
            syncStateToServer(patch, showToast, 'ส่งป้ายงานขึ้นหน้าจอเรียบร้อยแล้ว');
        };

        window.autofillSignageFromActivity = function () {
            const sel = document.getElementById('sgImportActivity');
            const aid = Number(sel?.value || 0);
            if (!aid) return;
            const act = ACTIVITIES_LIST.find(a => Number(a.id) === aid);
            if (!act) return;
            readSignageFormIntoDraft();
            signageDraft.mode = 'text';
            signageDraft.tag = 'กิจกรรมคณะเทคโนโลยีดิจิทัล • DIGIT.CRRU';
            signageDraft.headline = act.title || '';
            const d1 = fmtThaiDateLong(act.date);
            const d2 = (act.end_date && act.end_date !== '0000-00-00' && act.end_date !== act.date) ? fmtThaiDateLong(act.end_date) : '';
            signageDraft.date_text = d2 ? `${d1} – ${d2}` : d1;
            signageDraft.venue_text = act.location || 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย';
            signageDraft.show_qr = true;
            signageDraft.qr_url = CHECKIN_BASE_URL + '?id=' + aid;
            signageDraft.qr_label = 'สแกน QR Code เพื่อเช็กชื่อเข้าร่วมกิจกรรม';
            populateSignageFormFromDraft();
            if (sel) sel.value = '';
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'ดึงข้อมูลกิจกรรมมาเติมในป้ายแล้ว กด "ฉายป้ายงานขึ้นจอ" ได้เลย', showConfirmButton: false, timer: 2000 });
        };

        window.startCountdownMinutes = function (mins) {
            const m = Math.max(1, Math.min(240, Number(mins || 15)));
            const inp = document.getElementById('sgCountdownMinutes');
            if (inp) inp.value = String(m);
            readSignageFormIntoDraft();
            signageDraft.mode = 'countdown';
            signageDraft.countdown_minutes = m;
            signageDraft.countdown_target_ts = Math.floor((Date.now() + serverClockOffsetMs) / 1000) + (m * 60);
            populateSignageFormFromDraft();
            applySignageToScreen(true, true);
        };

        window.startCountdownFromInput = function () {
            const m = Number(document.getElementById('sgCountdownMinutes')?.value || 15);
            window.startCountdownMinutes(m);
        };

        window.resetCountdownTimer = function () {
            readSignageFormIntoDraft();
            signageDraft.countdown_target_ts = 0;
            populateSignageFormFromDraft();
            applySignageToScreen(state.slide === 'event_signage', true);
        };

        window.selectSignagePoster = function (relPath) {
            readSignageFormIntoDraft();
            signageDraft.mode = 'poster';
            signageDraft.image_url = relPath || '';
            populateSignageFormFromDraft();
            applySignageToScreen(true, true);
        };

        window.uploadSignagePoster = async function (inputEl) {
            const file = inputEl && inputEl.files ? inputEl.files[0] : null;
            if (!file) return;
            const btn = document.getElementById('btnUploadPoster');
            if (btn) btn.disabled = true;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'upload_signage_image');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('image', file);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const json = await res.json();
                if (json && json.success && json.image) {
                    signageImages = Array.isArray(json.images) ? json.images : signageImages;
                    readSignageFormIntoDraft();
                    signageDraft.mode = 'poster';
                    signageDraft.image_url = json.image.rel_path;
                    populateSignageFormFromDraft();
                    applySignageToScreen(true, true);
                } else {
                    Swal.fire('อัปโหลดไม่สำเร็จ', (json && json.message) || 'กรุณาตรวจสอบไฟล์รูปภาพ (JPG/PNG/WebP ไม่เกิน 8 MB)', 'error');
                }
            } catch (e) {
                Swal.fire('เชื่อมต่อไม่สำเร็จ', 'ไม่สามารถอัปโหลดรูปภาพได้', 'error');
            } finally {
                if (inputEl) inputEl.value = '';
                if (btn) btn.disabled = false;
            }
        };

        window.deleteSignagePoster = async function (relPath) {
            if (!relPath) return;
            const confirm = await Swal.fire({
                title: 'ลบรูปป้ายงานนี้?',
                text: 'ไฟล์รูปภาพนี้จะถูกลบออกจากคลังป้ายงาน',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ลบรูปภาพ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#dc2626'
            });
            if (!confirm.isConfirmed) return;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'delete_signage_image');
            fd.append('rel_path', relPath);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const json = await res.json();
                if (json && json.success) {
                    signageImages = Array.isArray(json.images) ? json.images : [];
                    if (signageDraft.image_url === relPath) {
                        signageDraft.image_url = signageImages[0] ? signageImages[0].rel_path : '';
                    }
                    renderSignageGallery();
                }
            } catch (e) {}
        };

        window.startNewSignageDraft = function () {
            signageDraft = {
                mode: 'text',
                style: 'digit',
                tag: 'กิจกรรมคณะเทคโนโลยีดิจิทัล • DIGIT.CRRU',
                headline: '',
                subheadline: '',
                date_text: '',
                venue_text: 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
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
                hide_chrome: false,
                preset_id: ''
            };
            populateSignageFormFromDraft();
            const hl = document.getElementById('sgHeadline');
            if (hl) hl.focus();
        };

        window.loadSignagePreset = function (presetId, castImmediately = false) {
            const p = signagePresets.find(x => x.id === presetId);
            if (!p || !p.signage) return;
            signageDraft = Object.assign({}, signageDraft, p.signage, { preset_id: p.id });
            const nowServerSec = Math.floor((Date.now() + serverClockOffsetMs) / 1000);
            if (castImmediately && signageDraft.mode === 'countdown' && (!signageDraft.countdown_target_ts || Number(signageDraft.countdown_target_ts) <= nowServerSec)) {
                const mins = Math.max(1, Number(signageDraft.countdown_minutes || 15));
                signageDraft.countdown_target_ts = nowServerSec + (mins * 60);
            }
            populateSignageFormFromDraft();
            if (castImmediately) {
                applySignageToScreen(true, true);
            } else {
                Swal.fire({ toast: true, position: 'top-end', icon: 'info', title: 'โหลดป้าย "' + p.name + '" เข้าสู่ช่องแก้ไขแล้ว', showConfirmButton: false, timer: 1600 });
            }
        };

        window.saveCurrentSignagePreset = async function () {
            const draft = readSignageFormIntoDraft();
            const existing = signagePresets.find(x => x.id === draft.preset_id);
            const defaultName = existing
                ? existing.name
                : (String(draft.headline || draft.tag || '').replace(/\s+/g, ' ').trim().slice(0, 48) || 'ป้ายงานใหม่');

            const resPrompt = await Swal.fire({
                title: 'บันทึกป้ายงานเก็บไว้ใช้งาน',
                input: 'text',
                inputLabel: 'ตั้งชื่อป้ายงาน (สำหรับคลิกเลือกสลับฉายภายหลัง)',
                inputValue: defaultName,
                showCancelButton: true,
                confirmButtonText: 'บันทึกป้ายงาน',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#f15927',
                inputValidator: (v) => !String(v || '').trim() ? 'กรุณาระบุชื่อป้ายงาน' : null
            });
            if (!resPrompt.isConfirmed) return;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'save_signage_preset');
            fd.append('name', String(resPrompt.value || '').trim());
            if (existing && String(resPrompt.value || '').trim() === existing.name) {
                fd.append('preset_id', existing.id);
            }
            fd.append('signage_json', JSON.stringify(draft));
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const json = await res.json();
                if (json && json.success) {
                    signagePresets = Array.isArray(json.presets) ? json.presets : signagePresets;
                    if (json.preset && json.preset.id) {
                        signageDraft.preset_id = json.preset.id;
                    }
                    renderSignagePresetsList();
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'บันทึกป้ายงานเรียบร้อยแล้ว', showConfirmButton: false, timer: 1600 });
                }
            } catch (e) {
                Swal.fire('บันทึกไม่สำเร็จ', 'ไม่สามารถบันทึกป้ายงานได้', 'error');
            }
        };

        window.deleteSignagePreset = async function (presetId) {
            const p = signagePresets.find(x => x.id === presetId);
            if (!p) return;
            const confirm = await Swal.fire({
                title: 'ลบป้ายงานที่บันทึกไว้?',
                text: `ยืนยันการลบ "${p.name}"`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ลบป้ายงาน',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#dc2626'
            });
            if (!confirm.isConfirmed) return;

            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'delete_signage_preset');
            fd.append('preset_id', presetId);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd });
                const json = await res.json();
                if (json && json.success) {
                    signagePresets = Array.isArray(json.presets) ? json.presets : [];
                    if (signageDraft.preset_id === presetId) signageDraft.preset_id = '';
                    renderSignagePresetsList();
                }
            } catch (e) {}
        };

        /* =====================================================================
         * Core Cast Studio Controls
         * ===================================================================== */
        window.selectSlide = function (slideKey) {
            syncStateToServer({ slide: slideKey, blackout: false });
        };

        window.stepSlide = function (delta) {
            const idx = SLIDE_ORDER.indexOf(state.slide || 'overview');
            const next = SLIDE_ORDER[(idx + delta + SLIDE_ORDER.length) % SLIDE_ORDER.length];
            syncStateToServer({ slide: next, blackout: false });
        };

        window.toggleStandby = function () {
            syncStateToServer({ blackout: !state.blackout });
        };

        window.setThemeMode = function (mode) {
            const nextTheme = mode === 'dark' ? 'dark' : 'light';
            const input = document.getElementById('ctrlTheme');
            if (input) input.value = nextTheme;
            syncStateToServer({ theme: nextTheme });
        };

        window.pushControlState = function (showToast = false) {
            syncStateToServer({
                theme: document.getElementById('ctrlTheme')?.value || 'light',
                year_filter: document.getElementById('ctrlYear')?.value || '',
                autoplay: Boolean(document.getElementById('ctrlAutoplay')?.checked),
                interval_sec: Number(document.getElementById('ctrlInterval')?.value || 20),
                activity_id: Number(document.getElementById('ctrlActivityId')?.value || 0),
                title: document.getElementById('ctrlTitle')?.value || '',
                banner_text: document.getElementById('ctrlBanner')?.value || '',
                display_res: document.getElementById('ctrlDisplayRes')?.value || 'auto'
            }, showToast);
        };

        window.onSelectLiveActivity = function () {
            const aid = Number(document.getElementById('ctrlActivityId')?.value || 0);
            syncStateToServer({ activity_id: aid, slide: 'live_board', blackout: false }, true);
        };

        window.clearBanner = function () {
            const el = document.getElementById('ctrlBanner');
            if (el) el.value = '';
            syncStateToServer({ banner_text: '' }, true);
        };

        window.openDisplayWindow = function () {
            displayPopup = window.open(castUrl, 'digit_cast_display', 'width=1280,height=720,menubar=no,toolbar=no,location=no,status=no');
            if (displayPopup) {
                displayPopup.focus();
            }
        };

        window.downloadWindowsCastLauncher = function () {
            const pairBase = castUrl.split('?')[0];
            const appUrl = pairBase + '?app=1';
            const iconUrl = pairBase.replace(/\/cast\.php$/i, '') + '/assets/images/cast-app-icon.ico?v=2';
            const safeUrl = appUrl.replace(/[^a-zA-Z0-9:\/.?=&_-]/g, '');
            const safeIconUrl = iconUrl.replace(/[^a-zA-Z0-9:\/.?=&_-]/g, '');
            const lines = [
                '@echo off',
                'title DIGIT.CRRU Cast Desktop App Installer',
                'echo ======================================================',
                'echo   DIGIT.CRRU Cast - Borderless Fullscreen App Setup',
                'echo ======================================================',
                'echo.',
                'set "TARGET_URL=' + safeUrl + '"',
                'set "ICON_URL=' + safeIconUrl + '"',
                'set "PROFILE_DIR=%LocalAppData%\\DIGIT_Cast_App"',
                'set "ICON_FILE=%LocalAppData%\\DIGIT_Cast_App\\digit_cast.ico"',
                'set "BROWSER="',
                'set "EDGE_FLAG="',
                'if exist "%ProgramFiles(x86)%\\Microsoft\\Edge\\Application\\msedge.exe" (',
                '  set "BROWSER=%ProgramFiles(x86)%\\Microsoft\\Edge\\Application\\msedge.exe"',
                '  set "EDGE_FLAG=--edge-kiosk-type=fullscreen "',
                ')',
                'if not defined BROWSER if exist "%ProgramFiles%\\Microsoft\\Edge\\Application\\msedge.exe" (',
                '  set "BROWSER=%ProgramFiles%\\Microsoft\\Edge\\Application\\msedge.exe"',
                '  set "EDGE_FLAG=--edge-kiosk-type=fullscreen "',
                ')',
                'if not defined BROWSER if exist "%ProgramFiles%\\Google\\Chrome\\Application\\chrome.exe" set "BROWSER=%ProgramFiles%\\Google\\Chrome\\Application\\chrome.exe"',
                'if not defined BROWSER if exist "%ProgramFiles(x86)%\\Google\\Chrome\\Application\\chrome.exe" set "BROWSER=%ProgramFiles(x86)%\\Google\\Chrome\\Application\\chrome.exe"',
                'if not defined BROWSER if exist "%LocalAppData%\\Google\\Chrome\\Application\\chrome.exe" set "BROWSER=%LocalAppData%\\Google\\Chrome\\Application\\chrome.exe"',
                'if not defined BROWSER (',
                '  echo [ERROR] Chrome or Microsoft Edge not found on this PC.',
                '  pause',
                '  exit /b 1',
                ')',
                'echo Found browser: %BROWSER%',
                'echo Downloading DiGiT App Icon & creating Desktop shortcut...',
                'powershell -NoProfile -ExecutionPolicy Bypass -Command "$q=[char]34; $prof=$env:PROFILE_DIR; $ico=$env:ICON_FILE; $icoUrl=$env:ICON_URL; New-Item -ItemType Directory -Force -Path $prof | Out-Null; try { [Net.ServicePointManager]::SecurityProtocol=[Net.SecurityProtocolType]::Tls12; (New-Object Net.WebClient).DownloadFile($icoUrl, $ico) } catch {}; $hasIco=(Test-Path $ico) -and ((Get-Item $ico).Length -gt 200); $ws=New-Object -ComObject WScript.Shell; $desk=[Environment]::GetFolderPath(\'Desktop\'); $edge=$env:EDGE_FLAG; $url=$env:TARGET_URL; $kioskArgs=\'--kiosk \' + $q + $url + $q + \' \' + $edge + \'--no-first-run --no-default-browser-check --user-data-dir=\' + $q + $prof + $q; Remove-Item -Force -ErrorAction SilentlyContinue (Join-Path $desk \'DIGIT Cast (Fullscreen TV).lnk\'), (Join-Path $desk \'DIGIT Cast (Windowed).lnk\'); $s1=$ws.CreateShortcut((Join-Path $desk \'DIGIT Cast.lnk\')); $s1.TargetPath=$env:BROWSER; $s1.Arguments=$kioskArgs; if($hasIco){ $s1.IconLocation=$ico + \',0\' }; $s1.Description=\'DIGIT.CRRU Cast (Borderless Fullscreen - Alt+F4 to close)\'; $s1.Save();"',
                'ie4uinit.exe -show >nul 2>&1',
                'echo.',
                'echo [SUCCESS] Created Desktop shortcut: DIGIT Cast (Borderless Fullscreen, press Alt+F4 to close)',
                'echo.',
                'start "" "%BROWSER%" --kiosk "%TARGET_URL%" %EDGE_FLAG%--no-first-run --no-default-browser-check --user-data-dir="%PROFILE_DIR%"',
                'timeout /t 3 >nul',
                'exit /b 0'
            ];
            const blob = new Blob([lines.join('\r\n')], { type: 'application/octet-stream' });
            const a = document.createElement('a');
            a.href = URL.createObjectURL(blob);
            a.download = 'Install_DIGIT_Cast_App.bat';
            document.body.appendChild(a);
            a.click();
            setTimeout(() => { URL.revokeObjectURL(a.href); a.remove(); }, 1000);
            Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'ดาวน์โหลดไฟล์ Install_DIGIT_Cast_App.bat แล้ว', showConfirmButton: false, timer: 2400 });
        };

        window.openDesktopAppInstallerModal = async function () {
            const pairBase = castUrl.split('?')[0];
            const res = await Swal.fire({
                title: 'ติดตั้งแอป DIGIT Cast ลงคอมพิวเตอร์เครื่องที่ 2',
                width: 640,
                html: `
                    <div class="text-left text-xs sm:text-sm text-slate-600 space-y-3">
                        <p class="m-0">ทำให้คอมห้องประชุมหรือจอทีวีเปิด <strong>DIGIT Cast</strong> ได้จากไอคอนบนหน้า Desktop ทันทีแบบ <strong>เต็มจอไร้ขอบ 100% ไม่มีแถบชื่อหน้าต่างหรือแถบควบคุม</strong> อัปเดตอัตโนมัติ และกันหน้าจอดับระหว่างฉายงาน:</p>
                        <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-950 text-xs space-y-1.5">
                            <div class="font-bold text-emerald-800">วิธีที่ 1 (แนะนำสำหรับคอมจอทีวี Windows — เต็มจอไร้แถบ 100% ตั้งแต่เปิด):</div>
                            <div>1. กดปุ่ม <strong>"ดาวน์โหลดตัวติดตั้ง Windows (.bat)"</strong> ด้านล่าง แล้วนำไปดับเบิลคลิกบนคอมเครื่องที่ 2</div>
                            <div>2. จะสร้างไอคอน <strong>DIGIT Cast</strong> แบบ <strong>Borderless Fullscreen</strong> (ไม่มีแถบชื่อหน้าต่างด้านบน ไม่มีแถบสี ไม่มีปุ่มด้านล่าง) บนหน้า Desktop ให้ทันที</div>
                            <div>3. เมื่อต้องการปิดแอปเต็มจอ ให้ <strong>คลิกขวาที่หน้าจอ → ปิดโปรแกรม (ออกจากระบบ)</strong> หรือกดคีย์บอร์ด <strong><code>Alt + F4</code></strong></div>
                        </div>
                        <div class="p-3.5 rounded-xl bg-slate-50 border border-slate-200 text-slate-800 text-xs space-y-1.5">
                            <div class="font-bold text-slate-900">วิธีที่ 2 (ติดตั้งเป็นแอป PWA ผ่าน Chrome / Edge):</div>
                            <div>1. เปิดเว็บ <span class="font-mono font-bold text-indigo-700">${escapeHTML(pairBase)}</span> บนคอมเครื่องที่ 2 แล้วกด <strong>ติดตั้งเป็นแอป (Install)</strong></div>
                            <div>2. หากยังเห็นแถบชื่อหน้าต่างสีดำด้านบน ให้ <strong>ดับเบิลคลิกบนหน้าจอ</strong> หรือกดปุ่ม <strong><code>F11</code></strong> / <strong><code>F</code></strong> เพื่อซ่อนแถบทั้งหมดทันที</div>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                showDenyButton: true,
                confirmButtonText: 'ดาวน์โหลดตัวติดตั้ง Windows (.bat)',
                denyButtonText: 'คัดลอกลิงก์หน้าติดตั้งแอป',
                cancelButtonText: 'ปิด',
                confirmButtonColor: '#059669',
                denyButtonColor: '#4f46e5'
            });
            if (res.isConfirmed) {
                window.downloadWindowsCastLauncher();
            } else if (res.isDenied) {
                try {
                    await navigator.clipboard.writeText(pairBase);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกลิงก์หน้าติดตั้งแอปแล้ว', showConfirmButton: false, timer: 1800 });
                } catch (e) {
                    Swal.fire('ลิงก์หน้าติดตั้งแอป', pairBase, 'info');
                }
            }
        };

        window.openObsExportModal = async function () {
            const obsUrl = castUrl + (castUrl.includes('?') ? '&' : '?') + 'obs=1';
            const res = await Swal.fire({
                title: 'ส่งออกหน้าจอ 16:9 สำหรับ OBS Studio',
                width: 600,
                html: `
                    <div class="text-left text-xs sm:text-sm text-slate-600 space-y-3">
                        <p class="m-0">ลิงก์โหมด <strong>OBS Broadcast (16:9)</strong> จะล็อกสัดส่วนหน้าจอเป็น 16:9 อัตโนมัติ ซ่อนปุ่มควบคุมด้านล่าง และไม่ตัดขอบ QR Code:</p>
                        <div class="p-3 rounded-xl bg-slate-100 border border-slate-200 font-mono text-xs text-indigo-700 break-all select-all">${escapeHTML(obsUrl)}</div>
                        <div class="p-3.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-950 text-xs space-y-1.5">
                            <div class="font-bold text-indigo-800">ตั้งค่า Browser Source ใน OBS Studio ให้เต็มจอ 16:9 ไร้ขอบดำ:</div>
                            <div>1. ดับเบิลคลิกที่ Source <strong>Browser</strong> → วางลิงก์ด้านบนในช่อง <strong>URL</strong></div>
                            <div>2. เปลี่ยนขนาดจากค่าเดิม 800×600 เป็น <strong>Width: <code>1920</code></strong> และ <strong>Height: <code>1080</code></strong> (หรือ 1280×720)</div>
                            <div>3. กด <strong>OK</strong> แล้วคลิกที่กรอบ Browser ในหน้าจอ OBS กด <strong><code>Ctrl + F</code></strong> (Fit to Screen) จะเต็มจอ 16:9 พอดี</div>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'คัดลอกลิงก์ OBS (16:9)',
                cancelButtonText: 'ปิด',
                confirmButtonColor: '#4f46e5'
            });
            if (res.isConfirmed) {
                try {
                    await navigator.clipboard.writeText(obsUrl);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกลิงก์ OBS (16:9) แล้ว', showConfirmButton: false, timer: 1800 });
                } catch (e) {
                    Swal.fire('ลิงก์ OBS (16:9)', obsUrl, 'info');
                }
            }
        };

        window.copyCastUrl = async function () {
            try {
                await navigator.clipboard.writeText(castUrl);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกลิงก์หน้าจอ Cast แล้ว', showConfirmButton: false, timer: 1800 });
            } catch (e) {
                Swal.fire('ลิงก์หน้าจอ Cast', castUrl, 'info');
            }
        };

        window.copyRoomCode = async function () {
            try {
                await navigator.clipboard.writeText(roomCode);
                Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'คัดลอกรหัสห้องแล้ว: ' + roomCode, showConfirmButton: false, timer: 1600 });
            } catch (e) {
                Swal.fire('รหัสห้องนำเสนอ 6 หลัก', roomCode, 'info');
            }
        };

        window.joinExistingRoom = async function () {
            const resPrompt = await Swal.fire({
                title: 'เชื่อมต่อรหัสห้องที่มีอยู่แล้ว',
                input: 'text',
                inputLabel: 'กรอกรหัสห้อง 6 หลัก (สำหรับใช้เครื่องที่ 2 เป็นรีโมตควบคุมจอเดียวกัน)',
                inputPlaceholder: 'เช่น 123456',
                showCancelButton: true,
                confirmButtonText: 'เชื่อมต่อห้องนี้',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#4f46e5',
                inputValidator: (v) => {
                    const digits = String(v || '').replace(/\D+/g, '');
                    return digits.length !== 6 ? 'กรุณากรอกตัวเลขให้ครบ 6 หลัก' : null;
                }
            });
            if (!resPrompt.isConfirmed) return;
            const code = String(resPrompt.value || '').replace(/\D+/g, '').slice(0, 6);
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'join_room');
            fd.append('room', code);
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, cache: 'no-store' });
                const json = await res.json();
                if (json && json.success && json.room) {
                    roomCode = json.room.code;
                    state = json.room.state;
                    castUrl = json.cast_url;
                    if (state.signage) {
                        signageDraft = Object.assign({}, signageDraft, state.signage);
                        populateSignageFormFromDraft();
                    }
                    updateRoomUI();
                    refreshActiveSlideUI();
                    updateConnectedDisplaysBadge(json.connected_displays || 0);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'เชื่อมต่อห้อง #' + roomCode + ' แล้ว', showConfirmButton: false, timer: 1800 });
                } else {
                    Swal.fire('ไม่พบห้องนี้', (json && json.message) || 'รหัสห้องไม่ถูกต้องหรือหมดอายุแล้ว', 'warning');
                }
            } catch (e) {
                Swal.fire('เชื่อมต่อไม่สำเร็จ', 'ไม่สามารถติดต่อเซิร์ฟเวอร์ได้', 'error');
            }
        };

        window.regenerateRoom = async function () {
            const csrfMeta = document.querySelector('meta[name="csrf-token"]');
            const fd = new FormData();
            fd.append('action', 'create_room');
            if (csrfMeta) fd.append('csrf_token', csrfMeta.content);
            fd.append('slide', state.slide || 'overview');
            fd.append('theme', state.theme || 'light');
            fd.append('title', state.title || '');
            fd.append('banner_text', state.banner_text || '');
            fd.append('activity_id', String(state.activity_id || 0));
            fd.append('year_filter', state.year_filter || '');
            fd.append('signage_json', JSON.stringify(readSignageFormIntoDraft()));

            try {
                const res = await fetch(API_URL, { method: 'POST', body: fd, cache: 'no-store' });
                const json = await res.json();
                if (json && json.success && json.room) {
                    roomCode = json.room.code;
                    state = json.room.state;
                    castUrl = json.cast_url;
                    updateRoomUI();
                    updateConnectedDisplaysBadge(0);
                    Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'สร้างรหัสห้องใหม่แล้ว: ' + roomCode, showConfirmButton: false, timer: 2000 });
                }
            } catch (e) {}
        };

        function updateCastBtnState(connected) {
            const btn = document.getElementById('btnNativeCast');
            const label = document.getElementById('btnNativeCastLabel');
            const badge = document.getElementById('castConnBadge');
            if (btn) btn.classList.toggle('is-casting', connected);
            if (label) label.textContent = connected ? 'หยุดการ Cast ขึ้นจอ' : 'Cast ขึ้นจอ TV / โปรเจกเตอร์';
            if (badge) badge.classList.toggle('hidden', !connected);
        }

        window.startNativeCast = async function () {
            if (presentationConnection && presentationConnection.state === 'connected') {
                try { presentationConnection.terminate(); } catch (e) {}
                presentationConnection = null;
                updateCastBtnState(false);
                return;
            }

            if (typeof PresentationRequest !== 'undefined') {
                try {
                    const req = new PresentationRequest([castUrl]);
                    const conn = await req.start();
                    presentationConnection = conn;
                    updateCastBtnState(true);
                    conn.addEventListener('connect', () => {
                        updateCastBtnState(true);
                        broadcastImmediate();
                    });
                    conn.addEventListener('close', () => {
                        presentationConnection = null;
                        updateCastBtnState(false);
                    });
                    conn.addEventListener('terminate', () => {
                        presentationConnection = null;
                        updateCastBtnState(false);
                    });
                    broadcastImmediate();
                    return;
                } catch (err) {
                    if (err && err.name === 'AbortError') {
                        return;
                    }
                }
            }

            const res = await Swal.fire({
                icon: 'info',
                title: 'ส่งหน้าจอนำเสนอขึ้น TV / โปรเจกเตอร์',
                html: `
                    <div class="text-left text-sm text-slate-600 space-y-2.5">
                        <p>ไม่พบอุปกรณ์ Chromecast / จอไร้สายบนเครือข่ายนี้ หรือเบราว์เซอร์ยังไม่รองรับการส่งตรง คุณสามารถเลือกวิธีนำเสนอได้ 2 แบบ:</p>
                        <div class="p-3 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 text-xs">
                            <strong>วิธีที่ 1 (HDMI / 2 หน้าจอ / Chrome Cast Tab):</strong> กดเปิดหน้าจอแสดงผลเต็มจอแล้วลากไปจอโปรเจกเตอร์ หรือกดเมนู Chrome → Cast, save, and share → Cast
                        </div>
                        <div class="p-3 rounded-xl bg-slate-100 border border-slate-200 text-slate-800 text-xs">
                            <strong>วิธีที่ 2 (Smart TV / คอมห้องประชุม):</strong> เปิดเว็บ <span class="font-mono font-bold">${escapeHTML(castUrl.split('?')[0])}</span> แล้วกรอกรหัส 6 หลัก <strong class="font-mono text-indigo-700 text-sm">${escapeHTML(roomCode)}</strong>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'เปิดหน้าจอแสดงผลเต็มจอ',
                cancelButtonText: 'ปิด',
                confirmButtonColor: '#4f46e5'
            });
            if (res.isConfirmed) {
                window.openDisplayWindow();
            }
        };

        // Keyboard slide navigation (ignored when typing inside inputs/textareas)
        document.addEventListener('keydown', (e) => {
            const tag = (e.target && e.target.tagName) ? e.target.tagName.toUpperCase() : '';
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT') return;
            if (e.key === 'ArrowRight') { e.preventDefault(); window.stepSlide(1); }
            else if (e.key === 'ArrowLeft') { e.preventDefault(); window.stepSlide(-1); }
        });

        bindBroadcastChannel();
        renderPairQr();
        populateSignageFormFromDraft();
        refreshActiveSlideUI();
        updateConnectedDisplaysBadge(<?= (int)$connectedDisplaysInit ?>);
        setTimeout(scalePreviewIframe, 50);
        setInterval(pollStudioPresence, 3000);
    })();
    </script>
</body>
</html>

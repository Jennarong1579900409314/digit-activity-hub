<?php 
require_once __DIR__ . '/../config/app.php'; 
require_once __DIR__ . '/../config/database.php'; 
require_once __DIR__ . '/../config/security.php'; 
global $pdo;
// Check maintenance mode
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    // Exclude if already on maintenance page to prevent infinite loop
    $reqPathCheck = trim(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?? '', '/');
    if (basename($_SERVER['PHP_SELF']) !== 'maintenance.php' && $reqPathCheck !== 'maintenance') {
        $res_maint = null;
        try {
            $stmt_maint = $pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
            if ($stmt_maint) {
                $res_maint = $stmt_maint->fetchColumn();
            }
        } catch (PDOException $e) {
            // Table might not exist yet, ignore
        }
        if ($res_maint) {
            $maintSettings = json_decode($res_maint, true);
            $isMaintenance = isset($maintSettings['isMaintenanceMode']) ? filter_var($maintSettings['isMaintenanceMode'], FILTER_VALIDATE_BOOLEAN) : false;
            
            // Allow API calls to pass through, handled separately or ignored depending on requirements.
            // Since this is in header.php, API calls don't include this file anyway.
            if ($isMaintenance) {
                header("Location: " . app_url('maintenance.php'));
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= function_exists('generate_csrf_token') ? generate_csrf_token() : '' ?>">
    <link rel="icon" href="<?= app_url('assets/images/app-icon.svg') ?>" type="image/svg+xml">
    <link rel="alternate icon" href="<?= app_url('assets/images/app-icon-192.png') ?>" type="image/png">
    <!-- PWA & iOS App Config -->
    <link rel="manifest" href="<?= app_url('manifest.json') ?>">
    <meta name="theme-color" content="#4f46e5">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="black-translucent">
    <meta name="apple-mobile-web-app-title" content="DIGIT CRRU">
    <link rel="apple-touch-icon" href="<?= app_url('assets/images/app-icon-192.png') ?>">
    <title><?= isset($page_title) && !empty($page_title) ? htmlspecialchars($page_title) : 'ระบบจัดการกิจกรรมนักศึกษา | DIGIT.CRRU' ?></title>
    
    <!-- SEO & Social Sharing Meta Tags -->
    <meta name="description" content="<?= htmlspecialchars($page_description ?? 'ระบบจัดการกิจกรรมนักศึกษาและข่าวสารประชาสัมพันธ์ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย') ?>">
    
    <!-- Open Graph / Facebook / LINE -->
    <meta property="og:type" content="<?= htmlspecialchars($og_type ?? 'website') ?>">
    <meta property="og:url" content="<?= htmlspecialchars($og_url ?? (function_exists('app_absolute_url') ? app_absolute_url($_SERVER['REQUEST_URI'] ?? '') : '')) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($og_title ?? $page_title ?? 'ระบบจัดการกิจกรรมนักศึกษา | DIGIT.CRRU') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($og_description ?? $page_description ?? 'ระบบจัดการกิจกรรมนักศึกษาและข่าวสารประชาสัมพันธ์ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย') ?>">
    <?php 
    $raw_og_img = $og_image ?? 'assets/images/bg-splash.jpg';
    if (empty($raw_og_img) || str_starts_with($raw_og_img, 'data:')) {
        $raw_og_img = 'assets/images/bg-splash.jpg';
    }
    $final_og_img = function_exists('app_absolute_url') ? app_absolute_url($raw_og_img) : $raw_og_img;
    ?>
    <meta property="og:image" content="<?= htmlspecialchars($final_og_img) ?>">

    <!-- Twitter Card -->
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="<?= htmlspecialchars($og_title ?? $page_title ?? 'ระบบจัดการกิจกรรมนักศึกษา | DIGIT.CRRU') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($og_description ?? $page_description ?? 'ระบบจัดการกิจกรรมนักศึกษาและข่าวสารประชาสัมพันธ์ คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย') ?>">
    <meta name="twitter:image" content="<?= htmlspecialchars($final_og_img) ?>">
    
    <!-- Precompiled Production CSS (Tailwind JIT CDN eliminated for instant mobile performance) -->
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>

    
    <script>
        window.IS_CAMPUS_WIFI = <?= (function_exists('is_campus_network_request') && is_campus_network_request()) ? 'true' : 'false' ?>;
        // Apply theme based on localStorage to prevent FOUC
        if (localStorage.theme === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        } else {
            document.documentElement.classList.remove('dark');
        }

        if (typeof tailwind !== 'undefined') {
            tailwind.config = { 
                darkMode: 'class',
                theme: { 
                    extend: { 
                        colors: { 
                            primary: '#2563eb', /* Modern Tech Blue */
                            primary_hover: '#1d4ed8', 
                            secondary: '#475569', 
                            admin: '#0f172a', 
                            admin_hover: '#1e293b',
                            brand: {
                                50: '#fff5f2',
                                100: '#ffe8e0',
                                200: '#ffd5c7',
                                300: '#ffb59e',
                                400: '#ff8866',
                                500: '#f15927',
                                600: '#de3f0e',
                                700: '#b83009',
                                800: '#972a0d',
                                900: '#7c2610',
                            },
                            charcoal: {
                                50: '#f7f7f7',
                                100: '#ededed',
                                200: '#e0e0e0',
                                300: '#cccccc',
                                400: '#999999',
                                500: '#666666',
                                600: '#4d4d4d',
                                700: '#3d3d3d',
                                800: '#333333',
                                900: '#222222',
                                950: '#171717',
                            }
                        },
                        fontFamily: {
                            sans: ['"Prompt"', '"Outfit"', 'sans-serif'],
                            display: ['"Kasalongkham"', '"Outfit"', '"Prompt"', 'sans-serif'],
                            heading: ['"Kasalongkham"', '"Prompt"', 'sans-serif'],
                            kasalongkham: ['"Kasalongkham"', '"Prompt"', 'sans-serif'],
                        }
                    } 
                } 
            }
        }
    </script>

<?php
$styleCssVer = @filemtime(__DIR__ . '/../assets/css/style.css') ?: '1';
$commonJsVer = @filemtime(__DIR__ . '/../assets/js/checkin-common.js') ?: '1';
?>
<link rel="stylesheet" href="<?= app_url('assets/css/kasalongkham.css') ?>?v=<?= @filemtime(__DIR__ . '/../assets/css/kasalongkham.css') ?: '1' ?>">
<link rel="stylesheet" href="<?= app_url('assets/css/style.css') ?>?v=<?= $styleCssVer ?>">
<script>
<?php @readfile(__DIR__ . '/../assets/js/checkin-common.js'); ?>
</script>
<style id="digit-ci-modal-styles">
/* Modern Check-in & Identity Verification Modal UI */
.swal2-popup.digit-ci-popup {
    font-family: 'Prompt', -apple-system, BlinkMacSystemFont, sans-serif !important;
    background: #ffffff !important;
    border: 1px solid #e2e8f0 !important;
    border-radius: 1.5rem !important;
    padding: 1.125rem !important;
    width: min(94vw, 27rem) !important;
    max-width: 94vw !important;
    box-shadow: 0 24px 48px -12px rgba(15, 23, 42, 0.18), 0 0 0 1px rgba(15, 23, 42, 0.04) !important;
}
.dark .swal2-popup.digit-ci-popup {
    background: #141417 !important;
    border-color: #27272a !important;
    box-shadow: 0 24px 48px -12px rgba(0, 0, 0, 0.6) !important;
}
.swal2-popup.digit-ci-popup .swal2-html-container {
    margin: 0 !important;
    padding: 0 !important;
    overflow: visible !important;
}
@media (min-width: 640px) {
    .swal2-popup.digit-ci-popup {
        padding: 1.5rem !important;
    }
}
.digit-ci-shell {
    text-align: left;
    width: 100%;
    font-family: 'Prompt', sans-serif;
}
.digit-ci-header {
    display: flex;
    align-items: flex-start;
    gap: 0.75rem;
    padding-bottom: 0.875rem;
    margin-bottom: 0.875rem;
    border-bottom: 1px solid #f1f5f9;
}
.dark .digit-ci-header {
    border-bottom-color: #27272a;
}
.digit-ci-header-icon {
    width: 2.625rem;
    height: 2.625rem;
    border-radius: 0.875rem;
    background: linear-gradient(135deg, #4f46e5 0%, #6366f1 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 6px 16px -4px rgba(79, 70, 229, 0.42);
}
.digit-ci-title {
    margin: 0;
    font-size: 1.0625rem;
    font-weight: 700;
    line-height: 1.25;
    color: #0f172a;
}
.dark .digit-ci-title {
    color: #fafafa;
}
.digit-ci-act-pill {
    display: inline-block;
    margin-top: 0.2rem;
    font-size: 0.75rem;
    font-weight: 500;
    line-height: 1.35;
    color: #64748b;
    word-break: break-word;
}
.dark .digit-ci-act-pill {
    color: #a1a1aa;
}
.digit-ci-close-btn {
    width: 2rem;
    height: 2rem;
    border-radius: 9999px;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #64748b;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease, transform 0.15s ease;
}
.digit-ci-close-btn:hover {
    background: #e2e8f0;
    color: #0f172a;
}
.dark .digit-ci-close-btn {
    background: #27272a;
    border-color: #3f3f46;
    color: #a1a1aa;
}
.dark .digit-ci-close-btn:hover {
    background: #3f3f46;
    color: #fafafa;
}
.digit-ci-student {
    display: flex;
    align-items: center;
    gap: 0.875rem;
    padding: 0.875rem;
    margin-bottom: 0.875rem;
    border-radius: 1.125rem;
    background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
    border: 1px solid #e0e7ff;
}
.dark .digit-ci-student {
    background: linear-gradient(135deg, #18181b 0%, #1e1b4b 100%);
    border-color: #312e81;
}
.digit-ci-avatar {
    width: 3.5rem;
    height: 3.5rem;
    border-radius: 1rem;
    background: #ffffff;
    border: 1.5px solid #c7d2fe;
    box-shadow: 0 4px 12px -4px rgba(79, 70, 229, 0.22);
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    overflow: hidden;
    padding: 0.25rem;
    color: #4f46e5;
    font-weight: 700;
    font-size: 1.125rem;
}
.digit-ci-avatar svg {
    width: 100%;
    height: 100%;
    display: block;
}
.dark .digit-ci-avatar {
    background: #09090b;
    border-color: #4338ca;
    color: #818cf8;
}
.digit-ci-badges {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    gap: 0.375rem;
    margin-bottom: 0.25rem;
}
.digit-ci-badge-ok {
    display: inline-flex;
    align-items: center;
    gap: 0.25rem;
    padding: 0.15rem 0.5rem;
    border-radius: 9999px;
    font-size: 0.6875rem;
    font-weight: 600;
    background: #dcfce7;
    color: #15803d;
}
.dark .digit-ci-badge-ok {
    background: rgba(16, 185, 129, 0.16);
    color: #6ee7b7;
}
.digit-ci-id-chip {
    padding: 0.15rem 0.5rem;
    border-radius: 9999px;
    font-size: 0.6875rem;
    font-weight: 600;
    font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
    background: rgba(255, 255, 255, 0.85);
    border: 1px solid #cbd5e1;
    color: #334155;
}
.dark .digit-ci-id-chip {
    background: #27272a;
    border-color: #3f3f46;
    color: #e4e4e7;
}
.digit-ci-student-name {
    font-size: 0.975rem;
    font-weight: 700;
    color: #0f172a;
    line-height: 1.3;
    word-break: break-word;
}
.dark .digit-ci-student-name {
    color: #fafafa;
}
.digit-ci-student-major {
    display: flex;
    align-items: center;
    gap: 0.35rem;
    margin-top: 0.15rem;
    font-size: 0.75rem;
    color: #475569;
}
.dark .digit-ci-student-major {
    color: #a1a1aa;
}
.digit-ci-gps {
    border-radius: 1.125rem;
    padding: 0.75rem;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    transition: box-shadow 0.25s ease, border-color 0.25s ease;
}
.dark .digit-ci-gps {
    background: #18181b;
    border-color: #27272a;
}
.digit-ci-gps.is-ok {
    background: #f0fdf4;
    border-color: #bbf7d0;
}
.dark .digit-ci-gps.is-ok {
    background: rgba(6, 78, 59, 0.22);
    border-color: #065f46;
}
.digit-ci-gps.is-warn {
    background: #fff1f2;
    border-color: #fecdd3;
}
.dark .digit-ci-gps.is-warn {
    background: rgba(136, 19, 55, 0.2);
    border-color: #881337;
}
.digit-ci-gps.is-refining {
    background: #eff6ff;
    border-color: #bfdbfe;
}
.dark .digit-ci-gps.is-refining {
    background: rgba(30, 58, 138, 0.22);
    border-color: #1d4ed8;
}
.digit-ci-gps-hero {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.875rem;
    padding: 0.75rem 0.875rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.625rem;
    box-shadow: 0 2px 8px -2px rgba(15, 23, 42, 0.05);
}
.dark .digit-ci-gps-hero {
    background: #09090b;
    border-color: #27272a;
}
.digit-ci-pin-box {
    width: 2.5rem;
    height: 2.5rem;
    border-radius: 0.75rem;
    display: flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
.digit-ci-pin-box.is-ok {
    background: #dcfce7;
    color: #059669;
}
.dark .digit-ci-pin-box.is-ok {
    background: rgba(16, 185, 129, 0.16);
    color: #34d399;
}
.digit-ci-pin-box.is-warn {
    background: #ffe4e6;
    color: #e11d48;
}
.dark .digit-ci-pin-box.is-warn {
    background: rgba(244, 63, 94, 0.16);
    color: #fb7185;
}
.digit-ci-pin-box.is-refining {
    background: #dbeafe;
    color: #2563eb;
}
.dark .digit-ci-pin-box.is-refining {
    background: rgba(59, 130, 246, 0.18);
    color: #60a5fa;
}
.digit-ci-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
    padding: 0.35rem 0.7rem;
    border-radius: 9999px;
    font-size: 0.75rem;
    font-weight: 700;
    white-space: nowrap;
    flex-shrink: 0;
}
.digit-ci-status-pill.is-ok {
    background: #059669;
    color: #ffffff;
}
.digit-ci-status-pill.is-warn {
    background: #e11d48;
    color: #ffffff;
}
.digit-ci-status-pill.is-refining {
    background: #2563eb;
    color: #ffffff;
}
.digit-ci-metrics {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 0.5rem;
    margin-top: 0.5rem;
}
.digit-ci-metric-tile {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 0.75rem;
    padding: 0.55rem 0.75rem;
    display: flex;
    flex-direction: column;
    gap: 0.15rem;
}
.dark .digit-ci-metric-tile {
    background: #09090b;
    border-color: #27272a;
}
.digit-ci-metric-label {
    font-size: 0.6875rem;
    font-weight: 500;
    color: #64748b;
    line-height: 1.25;
}
.dark .digit-ci-metric-label {
    color: #a1a1aa;
}
.digit-ci-metric-val {
    font-size: 0.8125rem;
    font-weight: 700;
    color: #0f172a;
    font-variant-numeric: tabular-nums;
}
.dark .digit-ci-metric-val {
    color: #fafafa;
}
.digit-ci-alert {
    margin-top: 0.5rem;
    padding: 0.625rem 0.75rem;
    border-radius: 0.75rem;
    background: #ffffff;
    border: 1px solid #fecdd3;
    display: flex;
    align-items: flex-start;
    gap: 0.5rem;
}
.dark .digit-ci-alert {
    background: #141417;
    border-color: #881337;
}
.digit-ci-alert.is-refining {
    border-color: #bfdbfe;
}
.dark .digit-ci-alert.is-refining {
    background: #141417;
    border-color: #1d4ed8;
}
.digit-ci-alert-text {
    font-size: 0.75rem;
    line-height: 1.55;
    color: #9f1239;
}
.dark .digit-ci-alert-text {
    color: #fda4af;
}
.digit-ci-alert.is-refining .digit-ci-alert-text {
    color: #1e40af;
}
.dark .digit-ci-alert.is-refining .digit-ci-alert-text {
    color: #93c5fd;
}
.digit-ci-tip-box {
    margin-top: 0.45rem;
    padding: 0.5rem 0.625rem;
    border-radius: 0.625rem;
    background: #fffbeb;
    border: 1px solid #fde68a;
    color: #92400e;
    font-size: 0.7rem;
    line-height: 1.55;
}
.dark .digit-ci-tip-box {
    background: rgba(120, 53, 15, 0.25);
    border-color: #92400e;
    color: #fcd34d;
}
.digit-ci-tip-list {
    margin: 0.25rem 0 0 0;
    padding-left: 1rem;
    list-style: disc;
}
.digit-ci-copy-btn {
    margin-top: 0.45rem;
    width: 100%;
    padding: 0.45rem 0.7rem;
    border-radius: 0.625rem;
    background: #fef3c7;
    border: 1px solid #f59e0b;
    color: #78350f;
    font-size: 0.72rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    cursor: pointer;
}
.dark .digit-ci-copy-btn {
    background: rgba(245, 158, 11, 0.16);
    border-color: #d97706;
    color: #fde68a;
}
.digit-ci-retry-btn {
    margin-top: 0.5rem;
    width: 100%;
    padding: 0.625rem 0.875rem;
    border-radius: 0.75rem;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    color: #0f172a;
    font-size: 0.8125rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    cursor: pointer;
    box-shadow: 0 1px 2px rgba(15, 23, 42, 0.05);
    transition: background-color 0.15s ease, border-color 0.15s ease, transform 0.12s ease;
}
.digit-ci-retry-btn:hover {
    background: #f1f5f9;
    border-color: #94a3b8;
}
.digit-ci-retry-btn:active {
    transform: scale(0.985);
}
.dark .digit-ci-retry-btn {
    background: #27272a;
    border-color: #3f3f46;
    color: #fafafa;
}
.dark .digit-ci-retry-btn:hover {
    background: #3f3f46;
}
.digit-ci-submit {
    width: 100%;
    margin-top: 0.875rem;
    padding: 0.875rem 1rem;
    border-radius: 0.875rem;
    font-size: 0.9375rem;
    font-weight: 700;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    border: 1px solid transparent;
    transition: transform 0.12s ease, box-shadow 0.18s ease, background-color 0.18s ease;
}
.digit-ci-submit.is-ready {
    background: linear-gradient(135deg, #4f46e5 0%, #4338ca 100%);
    color: #ffffff;
    cursor: pointer;
    box-shadow: 0 10px 22px -6px rgba(79, 70, 229, 0.48);
}
.digit-ci-submit.is-ready:hover {
    background: linear-gradient(135deg, #4338ca 0%, #3730a3 100%);
}
.digit-ci-submit.is-ready:active {
    transform: scale(0.99);
}
.digit-ci-submit.is-blocked {
    background: #f1f5f9;
    border-color: #e2e8f0;
    color: #64748b;
    font-size: 0.8125rem;
    font-weight: 600;
    cursor: not-allowed;
}
.dark .digit-ci-submit.is-blocked {
    background: #27272a;
    border-color: #3f3f46;
    color: #a1a1aa;
}
.digit-ci-cancel-btn {
    width: 100%;
    margin-top: 0.5rem;
    padding: 0.55rem 0.75rem;
    border-radius: 0.75rem;
    background: transparent;
    border: none;
    color: #64748b;
    font-size: 0.75rem;
    font-weight: 500;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.35rem;
    cursor: pointer;
    transition: background-color 0.15s ease, color 0.15s ease;
}
.digit-ci-cancel-btn:hover {
    background: #f1f5f9;
    color: #0f172a;
}
.dark .digit-ci-cancel-btn {
    color: #a1a1aa;
}
.dark .digit-ci-cancel-btn:hover {
    background: #27272a;
    color: #fafafa;
}
@keyframes digitCiRefreshFlash {
    0% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.35); }
    70% { box-shadow: 0 0 0 6px rgba(79, 70, 229, 0); }
    100% { box-shadow: 0 0 0 0 rgba(79, 70, 229, 0); }
}
.digit-ci-gps-refreshed {
    animation: digitCiRefreshFlash 0.7s ease-out;
}
</style>
</head>
<body class="lp-canvas bg-[#fafafa] dark:bg-slate-950 text-slate-900 dark:text-slate-100 antialiased selection:bg-indigo-600 selection:text-white transition-colors duration-200" style="font-family: 'Prompt', 'Outfit', sans-serif;">


    


<?php
/**
 * Executive Cast & Presentation Sync API
 * - GET ?action=poll&room=XXXXXX (or admin session): returns room state + aggregate executive metrics (ZERO PII)
 * - POST (Admin + CSRF required): create_room, update_room, close_room
 */
require_once __DIR__ . '/../config/security.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/cast_helper.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$action = trim((string)($_GET['action'] ?? $_POST['action'] ?? ''));

$isAdmin = (!empty($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true);
$clientIp = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');

if ($method === 'GET' && $action === 'detail') {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (!$isAdmin && function_exists('check_api_rate_limit') && !check_api_rate_limit($clientIp, 'cast_detail', 120)) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'มีการเรียกดูข้อมูลถี่เกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $roomCode = digit_cast_normalize_room_code($_GET['room'] ?? '');
    $yearFilter = '';

    if ($roomCode !== '') {
        $room = digit_cast_get_room($roomCode);
        if (!$room) {
            if (!$isAdmin && function_exists('check_api_rate_limit') && !check_api_rate_limit($clientIp, 'cast_bad_room', 15)) {
                if (function_exists('auto_ban_attacking_ip')) {
                    auto_ban_attacking_ip('สุ่มรหัสห้อง Cast ผิดถี่เกินกำหนด (>15 ครั้ง/นาที)', 60, true);
                }
                http_response_code(429);
                echo json_encode(['success' => false, 'code' => 'rate_limited', 'message' => 'กรอกรหัสห้องผิดหลายครั้งเกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'code' => 'room_not_found',
                'message' => 'ไม่พบรหัสห้องนำเสนอนี้ หรือห้องหมดอายุแล้ว',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $yearFilter = (string)($room['state']['year_filter'] ?? '');
    } elseif (!$isAdmin) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'code' => 'pairing_required',
            'message' => 'กรุณากรอกรหัสห้อง 6 หลักเพื่อเชื่อมต่อหน้าจอแสดงผล',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if (isset($_GET['year'])) {
        $yr = preg_replace('/\D+/', '', (string)$_GET['year']);
        if (strlen($yr) === 4 || $yr === '') {
            $yearFilter = $yr;
        }
    }

    $topic = trim((string)($_GET['topic'] ?? ''));
    $key = trim((string)($_GET['key'] ?? ''));
    $detail = digit_cast_collect_detail($pdo, $topic, $key, $yearFilter);

    if (!empty($detail['error'])) {
        http_response_code(404);
        echo json_encode([
            'success' => false,
            'message' => (string)$detail['error'],
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    echo json_encode([
        'success' => true,
        'year_filter' => $yearFilter,
        'detail' => $detail,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($method === 'GET' && ($action === '' || $action === 'poll')) {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (!$isAdmin && function_exists('check_api_rate_limit') && !check_api_rate_limit($clientIp, 'cast_poll', 240)) {
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'มีการเชื่อมต่อถี่เกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
        exit;
    }
    $roomCode = digit_cast_normalize_room_code($_GET['room'] ?? '');
    $includeData = !isset($_GET['state_only']) || $_GET['state_only'] !== '1';
    $clientId = trim((string)($_GET['cid'] ?? ''));
    $clientMode = trim((string)($_GET['mode'] ?? 'display')); // display | preview | studio
    $room = null;

    if ($roomCode !== '') {
        $room = digit_cast_get_room($roomCode);
        if (!$room) {
            if (!$isAdmin && function_exists('check_api_rate_limit') && !check_api_rate_limit($clientIp, 'cast_bad_room', 15)) {
                if (function_exists('auto_ban_attacking_ip')) {
                    auto_ban_attacking_ip('สุ่มรหัสห้อง Cast ผิดถี่เกินกำหนด (>15 ครั้ง/นาที)', 60, true);
                }
                http_response_code(429);
                echo json_encode(['success' => false, 'code' => 'rate_limited', 'message' => 'กรอกรหัสห้องผิดหลายครั้งเกินไป กรุณารอสักครู่'], JSON_UNESCAPED_UNICODE);
                exit;
            }
            http_response_code(404);
            echo json_encode([
                'success' => false,
                'code' => 'room_not_found',
                'message' => 'ไม่พบรหัสห้องนำเสนอนี้ หรือห้องหมดอายุแล้ว กรุณาตรวจสอบรหัส 6 หลักจากหน้าควบคุมแอดมิน',
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    } elseif ($isAdmin) {
        // Direct preview mode for logged-in admin without room code
        $previewState = digit_cast_sanitize_state([
            'slide' => $_GET['slide'] ?? 'overview',
            'theme' => $_GET['theme'] ?? 'light',
            'activity_id' => $_GET['activity_id'] ?? 0,
            'year_filter' => $_GET['year'] ?? '',
        ], digit_cast_default_state());
        $room = [
            'code' => '',
            'expires_at' => time() + 3600,
            'state' => $previewState,
        ];
    } else {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'code' => 'pairing_required',
            'message' => 'กรุณากรอกรหัสห้อง 6 หลักเพื่อเชื่อมต่อหน้าจอแสดงผล',
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    $state = $room['state'] ?? digit_cast_default_state();
    $connectedDisplays = 0;
    if (!empty($room['code'])) {
        if ($clientMode === 'display' && $clientId !== '') {
            $connectedDisplays = digit_cast_touch_display_client((string)$room['code'], $clientId);
        } else {
            $connectedDisplays = digit_cast_count_display_clients((string)$room['code']);
        }
    }
    $resp = [
        'success' => true,
        'room_code' => $room['code'] ?? '',
        'expires_at' => (int)($room['expires_at'] ?? 0),
        'connected_displays' => $connectedDisplays,
        'state' => $state,
        'server_ts' => time(),
    ];

    if ($includeData) {
        $resp['data'] = digit_cast_collect_executive_data(
            $pdo,
            (string)($state['year_filter'] ?? ''),
            (int)($state['activity_id'] ?? 0)
        );
    }

    echo json_encode($resp, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if ($method === 'POST') {
    require_admin_post_csrf();

    $rawBody = file_get_contents('php://input');
    $jsonBody = is_string($rawBody) && $rawBody !== '' ? (json_decode($rawBody, true) ?: []) : [];
    $input = array_merge($_POST, $jsonBody);
    $action = trim((string)($input['action'] ?? $action));
    $adminUser = (string)($_SESSION['admin_user'] ?? 'admin');

    $castLogLabels = [
        'create_room' => 'สร้างห้องนำเสนอจอ Cast',
        'close_room' => 'ปิดห้องนำเสนอจอ Cast',
        'upload_signage_media' => 'อัปโหลดสื่อโปสเตอร์/วิดีโอขึ้นจอ Cast',
        'upload_signage_video_finalize' => 'อัปโหลดวิดีโอขึ้นจอ Cast สำเร็จ',
        'upload_signage_document_finalize' => 'อัปโหลดเอกสาร PDF/PPTX ขึ้นจอ Cast สำเร็จ',
        'upload_signage_deck_image' => 'เพิ่มภาพสไลด์ขึ้นจอ Cast',
        'clear_signage_media' => 'ลบสื่อออกจากจอ Cast',
        'clear_signage_document' => 'ลบเอกสาร/สไลด์ออกจากจอ Cast',
    ];
    if (isset($castLogLabels[$action]) && file_exists(__DIR__ . '/../includes/admin_usage_log.php')) {
        try {
            require_once __DIR__ . '/../includes/admin_usage_log.php';
            record_admin_usage($pdo, [
                'event_type' => 'api_action',
                'module' => 'จอ Cast',
                'action_label' => $castLogLabels[$action],
                'method' => 'POST',
                'request_path' => '/api/cast_data.php?action=' . $action,
                'details' => [
                    'room' => $input['room'] ?? '',
                    'filename' => $input['filename'] ?? ($_FILES['file']['name'] ?? ''),
                ],
                'force' => true,
            ]);
        } catch (\Throwable $e) {}
    }

    if ($action === 'create_room') {
        $room = digit_cast_create_room($input, $adminUser);
        $_SESSION['digit_cast_room_code'] = $room['code'];
        echo json_encode([
            'success' => true,
            'room' => $room,
            'connected_displays' => 0,
            'server_ts' => time(),
            'cast_url' => app_absolute_url('cast.php?room=' . $room['code']),
            'pair_url' => app_absolute_url('cast.php'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'join_room') {
        $code = digit_cast_normalize_room_code($input['room'] ?? '');
        $room = ($code !== '') ? digit_cast_get_room($code) : null;
        if (!$room) {
            http_response_code(404);
            echo json_encode(['success' => false, 'message' => 'ไม่พบรหัสห้องนำเสนอนี้ หรือห้องหมดอายุแล้ว'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $_SESSION['digit_cast_room_code'] = $room['code'];
        echo json_encode([
            'success' => true,
            'room' => $room,
            'connected_displays' => digit_cast_count_display_clients($room['code']),
            'server_ts' => time(),
            'cast_url' => app_absolute_url('cast.php?room=' . $room['code']),
            'pair_url' => app_absolute_url('cast.php'),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'update_room') {
        $code = digit_cast_normalize_room_code($input['room'] ?? '');
        if ($code === '') {
            echo json_encode(['success' => false, 'message' => 'รหัสห้องไม่ถูกต้อง'], JSON_UNESCAPED_UNICODE);
            exit;
        }
        $updated = digit_cast_update_room($code, $input);
        if (!$updated) {
            // Auto-recreate cleanly if room expired while presenter still had tab open
            $updated = digit_cast_create_room($input, $adminUser);
        }
        $_SESSION['digit_cast_room_code'] = $updated['code'];
        echo json_encode([
            'success' => true,
            'room' => $updated,
            'connected_displays' => digit_cast_count_display_clients($updated['code']),
            'server_ts' => time(),
            'cast_url' => app_absolute_url('cast.php?room=' . $updated['code']),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'close_room') {
        $code = digit_cast_normalize_room_code($input['room'] ?? '');
        $closed = digit_cast_close_room($code);
        echo json_encode([
            'success' => true,
            'closed' => $closed,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    if ($action === 'list_activities') {
        $stmt = $pdo->query("
            SELECT id, title, date, end_date, location, status, COALESCE(allow_external, 0) AS allow_external, reg_enabled,
                   (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = activities.id) AS checkin_count
            FROM activities
            WHERE is_deleted = 0
            ORDER BY CASE WHEN status = 'open' THEN 0 ELSE 1 END ASC, date DESC, id DESC
            LIMIT 30
        ");
        echo json_encode([
            'success' => true,
            'activities' => $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'list_signage_assets') {
        echo json_encode([
            'success' => true,
            'presets' => digit_cast_load_signage_presets(),
            'images' => digit_cast_list_signage_images(),
            'videos' => digit_cast_list_signage_videos(),
            'docs' => digit_cast_list_signage_docs(),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'save_signage_preset') {
        $name = (string)($input['name'] ?? '');
        $presetId = (string)($input['preset_id'] ?? '');
        $signageRaw = $input['signage'] ?? ($input['signage_json'] ?? []);
        $saved = digit_cast_upsert_signage_preset($name, $signageRaw, $presetId);
        echo json_encode([
            'success' => true,
            'preset' => $saved['preset'],
            'presets' => $saved['presets'],
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'delete_signage_preset') {
        $presetId = (string)($input['preset_id'] ?? '');
        $presets = digit_cast_delete_signage_preset($presetId);
        echo json_encode([
            'success' => true,
            'presets' => $presets,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'upload_signage_image') {
        $res = digit_cast_store_signage_upload($_FILES['image'] ?? []);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'delete_signage_image') {
        $relPath = (string)($input['rel_path'] ?? '');
        $images = digit_cast_delete_signage_image($relPath);
        echo json_encode([
            'success' => true,
            'images' => $images,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'upload_signage_video_chunk') {
        $uploadId = (string)($input['upload_id'] ?? '');
        $chunkIndex = (int)($input['chunk_index'] ?? -1);
        $totalChunks = (int)($input['total_chunks'] ?? 0);
        $targetHeight = (int)($input['target_height'] ?? 0);
        $srcHeight = (int)($input['src_height'] ?? 0);
        $res = digit_cast_store_signage_video_chunk($_FILES['chunk'] ?? [], $uploadId, $chunkIndex, $totalChunks, $targetHeight, $srcHeight);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'delete_signage_video') {
        $relPath = (string)($input['rel_path'] ?? '');
        $videos = digit_cast_delete_signage_video($relPath);
        echo json_encode([
            'success' => true,
            'videos' => $videos,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'upload_signage_doc_chunk') {
        $uploadId = (string)($input['upload_id'] ?? '');
        $chunkIndex = (int)($input['chunk_index'] ?? -1);
        $totalChunks = (int)($input['total_chunks'] ?? 0);
        $res = digit_cast_store_signage_doc_chunk($_FILES['chunk'] ?? [], $uploadId, $chunkIndex, $totalChunks);
        echo json_encode($res, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($action === 'delete_signage_doc') {
        $relPath = (string)($input['rel_path'] ?? '');
        $docs = digit_cast_delete_signage_doc($relPath);
        echo json_encode([
            'success' => true,
            'docs' => $docs,
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    echo json_encode(['success' => false, 'message' => 'Unknown action'], JSON_UNESCAPED_UNICODE);
    exit;
}

http_response_code(405);
echo json_encode(['success' => false, 'message' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);

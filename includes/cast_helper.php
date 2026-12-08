<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

/**
 * DIGIT.CRRU Executive Cast & Presentation Helper
 * - Manages ephemeral 6-digit Cast Rooms stored in cache/cast_rooms.json (TTL 8 hours)
 * - Aggregates strictly non-PII executive statistics, charts, and live activity signage
 */

define('DIGIT_CAST_ROOMS_FILE', dirname(__DIR__) . '/cache/cast_rooms.json');
define('DIGIT_CAST_PRESENCE_FILE', dirname(__DIR__) . '/cache/cast_presence.json');
define('DIGIT_CAST_PRESETS_FILE', dirname(__DIR__) . '/cache/cast_signage_presets.json');
define('DIGIT_CAST_UPLOAD_DIR', dirname(__DIR__) . '/uploads/cast_signage');
define('DIGIT_CAST_VIDEO_TMP_DIR', dirname(__DIR__) . '/cache/cast_video_tmp');
define('DIGIT_CAST_VIDEO_MAX_BYTES', 150 * 1024 * 1024); // 150 MB max video via chunked upload
define('DIGIT_CAST_DOC_MAX_BYTES', 60 * 1024 * 1024); // 60 MB max PDF/PPTX via chunked upload
define('DIGIT_CAST_ROOM_TTL_SECONDS', 28800); // 8 hours
define('DIGIT_CAST_CLIENT_TTL_SECONDS', 15); // Display heartbeat window (seconds)

function digit_cast_allowed_slides(): array {
    return ['cover', 'overview', 'activities', 'eligibility', 'alumni', 'services', 'live_board', 'event_signage'];
}

function digit_cast_default_signage(): array {
    return [
        'mode' => 'text', // text | poster | countdown | video | document
        'style' => 'digit', // white | digit | royal | gala | building | building_light
        'tag' => 'ขอต้อนรับ • WELCOME',
        'headline' => 'ขอต้อนรับเข้าสู่กิจกรรม คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
        'subheadline' => 'Faculty of Digital Technology, Chiang Rai Rajabhat University',
        'date_text' => '',
        'venue_text' => 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
        'footer_note' => '',
        'show_qr' => false,
        'qr_url' => '',
        'qr_label' => 'สแกน QR Code เพื่อลงทะเบียน / ดูรายละเอียด',
        'image_url' => '',
        'image_fit' => 'contain', // contain | cover
        'video_source' => 'upload', // upload | youtube
        'video_url' => '',
        'youtube_id' => '',
        'video_fit' => 'cover', // cover | contain
        'video_loop' => true,
        'video_muted' => true,
        'video_paused' => false,
        'video_restart_ts' => 0,
        'doc_source' => 'pdf', // pdf | pptx | deck | embed
        'doc_url' => '',
        'doc_name' => '',
        'doc_embed_url' => '',
        'doc_page' => 1,
        'doc_total_pages' => 0,
        'doc_fit' => 'contain', // contain | cover
        'doc_autoplay' => false,
        'doc_interval' => 10,
        'deck_images' => [],
        'countdown_minutes' => 15,
        'countdown_target_ts' => 0,
        'hide_chrome' => false,
        'preset_id' => '',
    ];
}

function digit_cast_default_state(): array {
    return [
        'slide' => 'overview',
        'theme' => 'light', // light (Executive White default) | dark
        'autoplay' => false,
        'interval_sec' => 20,
        'blackout' => false,
        'title' => 'รายงานผลการดำเนินงาน คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
        'subtitle' => 'DIGIT.CRRU Executive Dashboard & Campus Presentation',
        'banner_text' => '',
        'display_res' => 'auto', // auto | 1280x720 | 1920x1080 | 2560x1440 | 3840x2160
        'activity_id' => 0,
        'year_filter' => '',
        'signage' => digit_cast_default_signage(),
        'version' => 1,
        'updated_at' => time(),
    ];
}

function digit_cast_normalize_room_code(?string $code): string {
    $digits = preg_replace('/\D+/', '', (string)$code);
    return (strlen($digits) === 6) ? $digits : '';
}

function digit_cast_prune_rooms(array $decoded): array {
    $now = time();
    $active = [];
    foreach ($decoded as $code => $room) {
        if (!is_array($room)) continue;
        $exp = (int)($room['expires_at'] ?? 0);
        if ($exp > $now) {
            $active[(string)$code] = $room;
        }
    }
    return $active;
}

function digit_cast_hydrate_room(array $room): array {
    $st = is_array($room['state'] ?? null) ? $room['state'] : [];
    $room['state'] = array_merge(digit_cast_default_state(), $st);
    $room['state']['signage'] = digit_cast_sanitize_signage($st['signage'] ?? []);
    return $room;
}

function digit_cast_load_rooms(): array {
    $file = DIGIT_CAST_ROOMS_FILE;
    if (!is_file($file)) {
        return [];
    }
    $fp = @fopen($file, 'rb');
    if (!$fp) {
        return [];
    }
    $raw = '';
    if (@flock($fp, LOCK_SH)) {
        $raw = (string)@stream_get_contents($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    $decoded = $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($decoded)) {
        return [];
    }
    return digit_cast_prune_rooms($decoded);
}

function digit_cast_mutate_rooms(callable $mutator) {
    $file = DIGIT_CAST_ROOMS_FILE;
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $fp = @fopen($file, 'c+b');
    if (!$fp) {
        $rooms = digit_cast_load_rooms();
        $result = $mutator($rooms);
        @file_put_contents($file, json_encode($rooms, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
        return $result;
    }
    $result = null;
    if (@flock($fp, LOCK_EX)) {
        @rewind($fp);
        $raw = (string)@stream_get_contents($fp);
        $decoded = $raw !== '' ? json_decode($raw, true) : [];
        $rooms = is_array($decoded) ? digit_cast_prune_rooms($decoded) : [];
        $result = $mutator($rooms);
        $encoded = json_encode($rooms, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (is_string($encoded)) {
            @rewind($fp);
            @ftruncate($fp, 0);
            @fwrite($fp, $encoded);
            @fflush($fp);
        }
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    return $result;
}

function digit_cast_save_rooms(array $rooms): void {
    digit_cast_mutate_rooms(static function (array &$stored) use ($rooms): void {
        $stored = $rooms;
    });
}

function digit_cast_create_room(array $initialOverrides = [], string $createdBy = 'admin'): array {
    return digit_cast_mutate_rooms(static function (array &$rooms) use ($initialOverrides, $createdBy): array {
        $code = '';
        for ($i = 0; $i < 20; $i++) {
            try {
                $cand = (string)random_int(100000, 999999);
            } catch (Throwable $e) {
                $cand = (string)mt_rand(100000, 999999);
            }
            if (!isset($rooms[$cand])) {
                $code = $cand;
                break;
            }
        }
        if ($code === '') {
            $code = substr((string)time(), -6);
        }

        $state = digit_cast_sanitize_state($initialOverrides, digit_cast_default_state());
        $now = time();
        $room = [
            'code' => $code,
            'created_by' => $createdBy,
            'created_at' => $now,
            'expires_at' => $now + DIGIT_CAST_ROOM_TTL_SECONDS,
            'state' => $state,
        ];
        $rooms[$code] = $room;
        return $room;
    });
}

function digit_cast_get_room(string $code): ?array {
    $clean = digit_cast_normalize_room_code($code);
    if ($clean === '') {
        return null;
    }
    $rooms = digit_cast_load_rooms();
    if (!isset($rooms[$clean]) || !is_array($rooms[$clean])) {
        return null;
    }
    return digit_cast_hydrate_room($rooms[$clean]);
}

function digit_cast_touch_display_client(string $roomCode, string $clientId): int {
    $cleanRoom = digit_cast_normalize_room_code($roomCode);
    $cleanCid = preg_replace('/[^a-zA-Z0-9_-]/', '', substr($clientId, 0, 48));
    if ($cleanRoom === '') {
        return 0;
    }
    $file = DIGIT_CAST_PRESENCE_FILE;
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    $now = time();
    $cutoff = $now - DIGIT_CAST_CLIENT_TTL_SECONDS;
    $fp = @fopen($file, 'c+b');
    if (!$fp) {
        return 0;
    }
    $count = 0;
    if (@flock($fp, LOCK_EX)) {
        @rewind($fp);
        $raw = (string)@stream_get_contents($fp);
        $data = $raw !== '' ? json_decode($raw, true) : [];
        if (!is_array($data)) {
            $data = [];
        }
        $dirty = false;
        foreach ($data as $rc => $clients) {
            if (!is_array($clients)) {
                unset($data[$rc]);
                $dirty = true;
                continue;
            }
            foreach ($clients as $cid => $ts) {
                if ((int)$ts < $cutoff) {
                    unset($data[$rc][$cid]);
                    $dirty = true;
                }
            }
            if (empty($data[$rc])) {
                unset($data[$rc]);
                $dirty = true;
            }
        }
        if ($cleanCid !== '') {
            $prevTs = (int)($data[$cleanRoom][$cleanCid] ?? 0);
            if ($now - $prevTs >= 3) {
                $data[$cleanRoom][$cleanCid] = $now;
                $dirty = true;
            }
        }
        $count = isset($data[$cleanRoom]) && is_array($data[$cleanRoom]) ? count($data[$cleanRoom]) : 0;
        if ($dirty) {
            $encoded = json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if (is_string($encoded)) {
                @rewind($fp);
                @ftruncate($fp, 0);
                @fwrite($fp, $encoded);
                @fflush($fp);
            }
        }
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    return $count;
}

function digit_cast_count_display_clients(string $roomCode): int {
    $cleanRoom = digit_cast_normalize_room_code($roomCode);
    if ($cleanRoom === '') {
        return 0;
    }
    $file = DIGIT_CAST_PRESENCE_FILE;
    if (!is_file($file)) {
        return 0;
    }
    $fp = @fopen($file, 'rb');
    if (!$fp) {
        return 0;
    }
    $raw = '';
    if (@flock($fp, LOCK_SH)) {
        $raw = (string)@stream_get_contents($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    $data = $raw !== '' ? json_decode($raw, true) : null;
    if (!is_array($data) || !isset($data[$cleanRoom]) || !is_array($data[$cleanRoom])) {
        return 0;
    }
    $cutoff = time() - DIGIT_CAST_CLIENT_TTL_SECONDS;
    $count = 0;
    foreach ($data[$cleanRoom] as $ts) {
        if ((int)$ts >= $cutoff) {
            $count++;
        }
    }
    return $count;
}

function digit_cast_extract_youtube_id(string $raw): string {
    $val = trim($raw);
    if ($val === '') {
        return '';
    }
    if (preg_match('/^[a-zA-Z0-9_-]{11}$/', $val)) {
        return $val;
    }
    if (preg_match('#(?:youtube\.com/(?:watch\?(?:.*&)?v=|embed/|shorts/|live/)|youtu\.be/)([a-zA-Z0-9_-]{11})#i', $val, $m)) {
        return $m[1];
    }
    return '';
}

function digit_cast_normalize_embed_url(string $raw): string {
    $val = trim($raw);
    if ($val === '') return '';
    // Allow pasting full <iframe src="..."> snippet from Google Slides / Canva / OneDrive
    if (preg_match('/<iframe[^>]+src=["\']([^"\']+)["\']/i', $val, $mIframe)) {
        $val = html_entity_decode(trim($mIframe[1]), ENT_QUOTES, 'UTF-8');
    }
    $parts = @parse_url($val);
    if (!is_array($parts)) return '';
    $scheme = strtolower((string)($parts['scheme'] ?? ''));
    $host = strtolower((string)($parts['host'] ?? ''));
    if ($scheme !== 'https' || $host === '') return '';

    // 1. Google Slides -> normalize to clean /embed URL
    if ($host === 'docs.google.com') {
        $path = (string)($parts['path'] ?? '');
        if (preg_match('#^/presentation/d/e/([a-zA-Z0-9_-]+)/(?:pub|embed)#i', $path, $m)) {
            return 'https://docs.google.com/presentation/d/e/' . $m[1] . '/embed?start=false&loop=true&delayms=10000';
        }
        if (preg_match('#^/presentation/d/([a-zA-Z0-9_-]+)#i', $path, $m)) {
            return 'https://docs.google.com/presentation/d/' . $m[1] . '/embed?start=false&loop=true&delayms=10000';
        }
        return '';
    }

    // 2. Canva Presentation -> ensure ?embed query flag
    if ($host === 'www.canva.com' || $host === 'canva.com') {
        $path = (string)($parts['path'] ?? '');
        if (preg_match('#^/design/([a-zA-Z0-9_-]+)(?:/([a-zA-Z0-9_-]+))?(?:/(?:view|watch|edit))?#i', $path, $m)) {
            $base = 'https://www.canva.com/design/' . $m[1] . (!empty($m[2]) ? '/' . $m[2] : '') . '/view?embed';
            return $base;
        }
        return '';
    }

    // 3. Microsoft Office Online / OneDrive embed
    if ($host === 'view.officeapps.live.com' || $host === 'onedrive.live.com') {
        return substr($val, 0, 900);
    }

    return '';
}

function digit_cast_sanitize_signage($raw, array $base = []): array {
    $next = array_merge(digit_cast_default_signage(), $base);
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $raw = $decoded;
        }
    }
    if (!is_array($raw)) {
        return $next;
    }

    if (isset($raw['mode']) && in_array((string)$raw['mode'], ['text', 'poster', 'countdown', 'video', 'document'], true)) {
        $next['mode'] = (string)$raw['mode'];
    }
    if (isset($raw['doc_source']) && in_array((string)$raw['doc_source'], ['pdf', 'pptx', 'deck', 'embed'], true)) {
        $next['doc_source'] = (string)$raw['doc_source'];
    }
    if (isset($raw['doc_fit']) && in_array((string)$raw['doc_fit'], ['contain', 'cover'], true)) {
        $next['doc_fit'] = (string)$raw['doc_fit'];
    }
    if (isset($raw['style']) && in_array((string)$raw['style'], ['white', 'digit', 'royal', 'gala', 'building', 'building_light'], true)) {
        $next['style'] = (string)$raw['style'];
    }
    if (isset($raw['image_fit']) && in_array((string)$raw['image_fit'], ['contain', 'cover'], true)) {
        $next['image_fit'] = (string)$raw['image_fit'];
    }
    if (isset($raw['video_source']) && in_array((string)$raw['video_source'], ['upload', 'youtube'], true)) {
        $next['video_source'] = (string)$raw['video_source'];
    }
    if (isset($raw['video_fit']) && in_array((string)$raw['video_fit'], ['contain', 'cover'], true)) {
        $next['video_fit'] = (string)$raw['video_fit'];
    }

    $strLimits = [
        'tag' => 90,
        'headline' => 240,
        'subheadline' => 260,
        'date_text' => 140,
        'venue_text' => 180,
        'footer_note' => 200,
        'qr_label' => 140,
        'preset_id' => 64,
    ];
    foreach ($strLimits as $field => $limit) {
        if (array_key_exists($field, $raw)) {
            $val = trim((string)$raw[$field]);
            $next[$field] = function_exists('mb_substr') ? mb_substr($val, 0, $limit, 'UTF-8') : substr($val, 0, $limit);
        }
    }

    if (array_key_exists('show_qr', $raw)) {
        $next['show_qr'] = filter_var($raw['show_qr'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('hide_chrome', $raw)) {
        $next['hide_chrome'] = filter_var($raw['hide_chrome'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('qr_url', $raw)) {
        $u = trim((string)$raw['qr_url']);
        if ($u === '' || preg_match('#^https?://#i', $u)) {
            $next['qr_url'] = substr($u, 0, 500);
        }
    }
    if (array_key_exists('image_url', $raw)) {
        $img = ltrim(str_replace('\\', '/', trim((string)$raw['image_url'])), '/');
        if ($img === '') {
            $next['image_url'] = '';
        } elseif (preg_match('#^uploads/cast_signage/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp)$#i', $img) && strpos($img, '..') === false) {
            $next['image_url'] = $img;
        }
    }
    if (array_key_exists('video_url', $raw)) {
        $vid = ltrim(str_replace('\\', '/', trim((string)$raw['video_url'])), '/');
        if ($vid === '') {
            $next['video_url'] = '';
        } elseif (preg_match('#^uploads/cast_signage/vid_[a-zA-Z0-9._-]+\.(mp4|webm)$#i', $vid) && strpos($vid, '..') === false) {
            $next['video_url'] = $vid;
        }
    }
    if (array_key_exists('youtube_id', $raw)) {
        $next['youtube_id'] = digit_cast_extract_youtube_id((string)$raw['youtube_id']);
    }
    if (array_key_exists('video_loop', $raw)) {
        $next['video_loop'] = filter_var($raw['video_loop'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('video_muted', $raw)) {
        $next['video_muted'] = filter_var($raw['video_muted'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('video_paused', $raw)) {
        $next['video_paused'] = filter_var($raw['video_paused'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('video_restart_ts', $raw)) {
        $rts = (int)$raw['video_restart_ts'];
        $next['video_restart_ts'] = $rts > 0 ? $rts : 0;
    }
    if (array_key_exists('countdown_minutes', $raw)) {
        $next['countdown_minutes'] = max(1, min(240, (int)$raw['countdown_minutes']));
    }
    if (array_key_exists('countdown_target_ts', $raw)) {
        $ts = (int)$raw['countdown_target_ts'];
        $next['countdown_target_ts'] = $ts > 0 ? $ts : 0;
    }
    if (array_key_exists('doc_url', $raw)) {
        $doc = ltrim(str_replace('\\', '/', trim((string)$raw['doc_url'])), '/');
        if ($doc === '') {
            $next['doc_url'] = '';
        } elseif (preg_match('#^uploads/cast_signage/doc_[a-zA-Z0-9._-]+\.(pdf|pptx)$#i', $doc) && strpos($doc, '..') === false) {
            $next['doc_url'] = $doc;
        }
    }
    if (array_key_exists('doc_name', $raw)) {
        $dn = trim((string)$raw['doc_name']);
        $next['doc_name'] = function_exists('mb_substr') ? mb_substr($dn, 0, 140, 'UTF-8') : substr($dn, 0, 140);
    }
    if (array_key_exists('doc_embed_url', $raw)) {
        $next['doc_embed_url'] = digit_cast_normalize_embed_url((string)$raw['doc_embed_url']);
    }
    if (array_key_exists('doc_page', $raw)) {
        $next['doc_page'] = max(1, min(500, (int)$raw['doc_page']));
    }
    if (array_key_exists('doc_total_pages', $raw)) {
        $next['doc_total_pages'] = max(0, min(500, (int)$raw['doc_total_pages']));
    }
    if (array_key_exists('doc_autoplay', $raw)) {
        $next['doc_autoplay'] = filter_var($raw['doc_autoplay'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('doc_interval', $raw)) {
        $next['doc_interval'] = max(3, min(120, (int)$raw['doc_interval']));
    }
    if (array_key_exists('deck_images', $raw) && is_array($raw['deck_images'])) {
        $cleanDeck = [];
        foreach ($raw['deck_images'] as $dImg) {
            $img = ltrim(str_replace('\\', '/', trim((string)$dImg)), '/');
            if ($img !== '' && preg_match('#^uploads/cast_signage/[a-zA-Z0-9._-]+\.(jpg|jpeg|png|webp)$#i', $img) && strpos($img, '..') === false) {
                $cleanDeck[] = $img;
                if (count($cleanDeck) >= 40) break;
            }
        }
        $next['deck_images'] = array_values($cleanDeck);
    }

    return $next;
}

function digit_cast_starter_signage_presets(): array {
    return [
        [
            'id' => 'tpl_building',
            'name' => 'ป้ายงานฉากหลังตึกคณะ (แบบหน้าล็อกอิน)',
            'signage' => digit_cast_sanitize_signage([
                'mode' => 'text',
                'style' => 'building',
                'tag' => 'กิจกรรมคณะเทคโนโลยีดิจิทัล • DIGIT.CRRU',
                'headline' => "ขอต้อนรับเข้าสู่กิจกรรม คณะเทคโนโลยีดิจิทัล\nมหาวิทยาลัยราชภัฏเชียงราย",
                'subheadline' => 'Faculty of Digital Technology, Chiang Rai Rajabhat University',
                'date_text' => '',
                'venue_text' => 'อาคารคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
                'footer_note' => 'DIGIT.CRRU • Chiang Rai Rajabhat University',
                'show_qr' => false,
                'hide_chrome' => true,
            ]),
            'updated_at' => time(),
        ],
        [
            'id' => 'tpl_welcome',
            'name' => 'ป้ายต้อนรับคณะกรรมการ / แขกผู้มีเกียรติ',
            'signage' => digit_cast_sanitize_signage([
                'mode' => 'text',
                'style' => 'royal',
                'tag' => 'ขอต้อนรับ • WELCOME',
                'headline' => "ยินดีต้อนรับคณะกรรมการประเมินคุณภาพการศึกษา\nมหาวิทยาลัยราชภัฏเชียงราย",
                'subheadline' => 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย (DIGIT.CRRU)',
                'date_text' => '',
                'venue_text' => 'ห้องประชุมคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
                'footer_note' => 'Faculty of Digital Technology • Chiang Rai Rajabhat University',
                'show_qr' => false,
                'hide_chrome' => true,
            ]),
            'updated_at' => time(),
        ],
        [
            'id' => 'tpl_workshop',
            'name' => 'ป้ายงานอบรมเชิงปฏิบัติการ / สัมมนา',
            'signage' => digit_cast_sanitize_signage([
                'mode' => 'text',
                'style' => 'digit',
                'tag' => 'การอบรมเชิงปฏิบัติการ • WORKSHOP',
                'headline' => "โครงการพัฒนาสมรรถนะด้านเทคโนโลยีดิจิทัล\nคณะเทคโนโลยีดิจิทัล",
                'subheadline' => 'วิทยากรผู้ทรงคุณวุฒิ • ยกระดับทักษะดิจิทัลสู่การทำงานยุคใหม่',
                'date_text' => 'เวลา 09.00 – 16.00 น.',
                'venue_text' => 'อาคารคณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
                'footer_note' => '',
                'show_qr' => false,
                'hide_chrome' => false,
            ]),
            'updated_at' => time(),
        ],
        [
            'id' => 'tpl_gala',
            'name' => 'ป้ายพิธีเปิด / พิธีการระดับผู้บริหาร',
            'signage' => digit_cast_sanitize_signage([
                'mode' => 'text',
                'style' => 'gala',
                'tag' => 'พิธีเปิด • OPENING CEREMONY',
                'headline' => "พิธีเปิดโครงการวิชาการ คณะเทคโนโลยีดิจิทัล\nมหาวิทยาลัยราชภัฏเชียงราย",
                'subheadline' => 'ก้าวสู่นวัตกรรมดิจิทัลเพื่อการพัฒนาท้องถิ่นอย่างยั่งยืน',
                'date_text' => '',
                'venue_text' => 'หอประชุมใหญ่มหาวิทยาลัยราชภัฏเชียงราย',
                'footer_note' => 'DIGIT.CRRU • Faculty of Digital Technology',
                'show_qr' => false,
                'hide_chrome' => true,
            ]),
            'updated_at' => time(),
        ],
        [
            'id' => 'tpl_break',
            'name' => 'ป้ายพักเบรก / นับถอยหลัง 15 นาที',
            'signage' => digit_cast_sanitize_signage([
                'mode' => 'countdown',
                'style' => 'white',
                'tag' => 'พักรับประทานอาหารว่าง • COFFEE BREAK',
                'headline' => 'พักรับประทานอาหารว่าง',
                'subheadline' => 'กรุณากลับเข้าห้องประชุมก่อนเวลาเริ่มกิจกรรมช่วงถัดไป',
                'venue_text' => 'คณะเทคโนโลยีดิจิทัล มหาวิทยาลัยราชภัฏเชียงราย',
                'countdown_minutes' => 15,
                'countdown_target_ts' => 0,
                'hide_chrome' => false,
            ]),
            'updated_at' => time(),
        ],
    ];
}

function digit_cast_load_signage_presets(): array {
    $file = DIGIT_CAST_PRESETS_FILE;
    if (!is_file($file)) {
        return digit_cast_starter_signage_presets();
    }
    $raw = @file_get_contents($file);
    $decoded = is_string($raw) ? json_decode($raw, true) : null;
    if (!is_array($decoded)) {
        return digit_cast_starter_signage_presets();
    }
    $clean = [];
    foreach ($decoded as $p) {
        if (!is_array($p) || empty($p['id']) || empty($p['name'])) continue;
        $clean[] = [
            'id' => preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$p['id']),
            'name' => mb_substr(trim((string)$p['name']), 0, 120, 'UTF-8'),
            'signage' => digit_cast_sanitize_signage($p['signage'] ?? []),
            'updated_at' => (int)($p['updated_at'] ?? time()),
        ];
    }
    return $clean;
}

function digit_cast_save_signage_presets(array $presets): void {
    $dir = dirname(DIGIT_CAST_PRESETS_FILE);
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
    @file_put_contents(
        DIGIT_CAST_PRESETS_FILE,
        json_encode(array_values($presets), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        LOCK_EX
    );
}

function digit_cast_upsert_signage_preset(string $name, $signageRaw, string $presetId = ''): array {
    $presets = digit_cast_load_signage_presets();
    $cleanName = mb_substr(trim($name), 0, 120, 'UTF-8');
    if ($cleanName === '') {
        $cleanName = 'ป้ายงาน ' . date('d/m H:i');
    }
    $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', $presetId);
    if ($cleanId === '') {
        try {
            $cleanId = 'pst_' . bin2hex(random_bytes(5));
        } catch (Throwable $e) {
            $cleanId = 'pst_' . uniqid();
        }
    }
    $cleanSignage = digit_cast_sanitize_signage($signageRaw);
    $cleanSignage['preset_id'] = $cleanId;
    $entry = [
        'id' => $cleanId,
        'name' => $cleanName,
        'signage' => $cleanSignage,
        'updated_at' => time(),
    ];

    $found = false;
    foreach ($presets as $idx => $existing) {
        if (($existing['id'] ?? '') === $cleanId) {
            $presets[$idx] = $entry;
            $found = true;
            break;
        }
    }
    if (!$found) {
        array_unshift($presets, $entry);
    }
    $presets = array_slice($presets, 0, 30);
    digit_cast_save_signage_presets($presets);
    return ['preset' => $entry, 'presets' => $presets];
}

function digit_cast_delete_signage_preset(string $presetId): array {
    $cleanId = preg_replace('/[^a-zA-Z0-9_-]/', '', $presetId);
    $presets = digit_cast_load_signage_presets();
    $filtered = [];
    foreach ($presets as $p) {
        if (($p['id'] ?? '') !== $cleanId) {
            $filtered[] = $p;
        }
    }
    digit_cast_save_signage_presets($filtered);
    return $filtered;
}

function digit_cast_ensure_signage_upload_dir(): string {
    $dir = DIGIT_CAST_UPLOAD_DIR;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $ht = $dir . '/.htaccess';
    if (!is_file($ht)) {
        $rules = "Options -Indexes -ExecCGI\n<IfModule mod_php.c>\n    php_flag engine off\n</IfModule>\n<FilesMatch \"\\.(php|phtml|php3|php4|php5|phar|cgi|pl|py|sh)$\">\n    Require all denied\n</FilesMatch>\n";
        @file_put_contents($ht, $rules, LOCK_EX);
    }
    return $dir;
}

function digit_cast_list_signage_images(): array {
    $dir = DIGIT_CAST_UPLOAD_DIR;
    if (!is_dir($dir)) {
        return [];
    }
    $items = [];
    $files = @scandir($dir) ?: [];
    foreach ($files as $f) {
        if (!preg_match('/^signage_[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $f)) continue;
        $abs = $dir . '/' . $f;
        if (!is_file($abs)) continue;
        $rel = 'uploads/cast_signage/' . $f;
        $items[] = [
            'name' => $f,
            'rel_path' => $rel,
            'url' => function_exists('app_url') ? app_url($rel) : ('/' . $rel),
            'size' => (int)@filesize($abs),
            'mtime' => (int)@filemtime($abs),
        ];
    }
    usort($items, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return array_slice($items, 0, 24);
}

function digit_cast_store_signage_upload(array $file): array {
    if (empty($file) || !isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์รูปภาพหรือเกิดข้อผิดพลาดระหว่างอัปโหลด'];
    }
    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > 8 * 1024 * 1024) {
        return ['success' => false, 'message' => 'ขนาดรูปภาพต้องไม่เกิน 8 MB'];
    }
    $tmp = (string)($file['tmp_name'] ?? '');
    if ($tmp === '' || !is_uploaded_file($tmp)) {
        return ['success' => false, 'message' => 'ไฟล์อัปโหลดไม่ถูกต้อง'];
    }

    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = @finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $mime = (string)@finfo_file($fi, $tmp);
            @finfo_close($fi);
        }
    }
    $imgInfo = @getimagesize($tmp);
    if ($mime === '' && is_array($imgInfo) && !empty($imgInfo['mime'])) {
        $mime = (string)$imgInfo['mime'];
    }
    $mimeToExt = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];
    if (!isset($mimeToExt[$mime]) || !is_array($imgInfo)) {
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์รูปภาพ JPG, PNG หรือ WebP เท่านั้น'];
    }

    $ext = $mimeToExt[$mime];
    try {
        $rand = bin2hex(random_bytes(5));
    } catch (Throwable $e) {
        $rand = substr(md5(uniqid('', true)), 0, 10);
    }
    $filename = 'signage_' . date('Ymd_His') . '_' . $rand . '.' . $ext;
    $dir = digit_cast_ensure_signage_upload_dir();
    $dest = $dir . '/' . $filename;
    if (!@move_uploaded_file($tmp, $dest)) {
        return ['success' => false, 'message' => 'ไม่สามารถบันทึกไฟล์รูปภาพลงเซิร์ฟเวอร์ได้'];
    }
    @chmod($dest, 0644);
    $rel = 'uploads/cast_signage/' . $filename;

    return [
        'success' => true,
        'image' => [
            'name' => $filename,
            'rel_path' => $rel,
            'url' => function_exists('app_url') ? app_url($rel) : ('/' . $rel),
            'size' => $size,
            'mtime' => time(),
        ],
        'images' => digit_cast_list_signage_images(),
    ];
}

function digit_cast_delete_signage_image(string $relPath): array {
    $cleanBase = basename(str_replace('\\', '/', trim($relPath)));
    if (preg_match('/^signage_[a-zA-Z0-9_-]+\.(jpg|jpeg|png|webp)$/i', $cleanBase)) {
        $abs = DIGIT_CAST_UPLOAD_DIR . '/' . $cleanBase;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }
    return digit_cast_list_signage_images();
}

function digit_cast_list_signage_videos(): array {
    $dir = DIGIT_CAST_UPLOAD_DIR;
    if (!is_dir($dir)) {
        return [];
    }
    $items = [];
    $files = @scandir($dir) ?: [];
    foreach ($files as $f) {
        if (!preg_match('/^vid_[a-zA-Z0-9_-]+\.(mp4|webm)$/i', $f, $m)) continue;
        $abs = $dir . '/' . $f;
        if (!is_file($abs)) continue;
        $rel = 'uploads/cast_signage/' . $f;
        $sz = (int)@filesize($abs);
        $items[] = [
            'name' => $f,
            'ext' => strtolower($m[1]),
            'rel_path' => $rel,
            'url' => function_exists('app_url') ? app_url($rel) : ('/' . $rel),
            'size' => $sz,
            'size_mb' => round($sz / (1024 * 1024), 2),
            'mtime' => (int)@filemtime($abs),
        ];
    }
    usort($items, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return array_slice($items, 0, 24);
}

function digit_cast_detect_video_ext(string $filePath): string {
    if (!is_file($filePath) || @filesize($filePath) < 16) {
        return '';
    }
    $fp = @fopen($filePath, 'rb');
    if (!$fp) {
        return '';
    }
    $head = (string)@fread($fp, 32);
    @fclose($fp);

    $mime = '';
    if (function_exists('finfo_open')) {
        $fi = @finfo_open(FILEINFO_MIME_TYPE);
        if ($fi) {
            $mime = strtolower((string)@finfo_file($fi, $filePath));
            @finfo_close($fi);
        }
    }

    // Strict MP4 ISO Base Media signature: bytes 4..7 == 'ftyp'
    $isMp4Sig = (strlen($head) >= 12 && substr($head, 4, 4) === 'ftyp');
    if ($isMp4Sig && ($mime === '' || in_array($mime, ['video/mp4', 'video/x-m4v', 'application/octet-stream', 'video/quicktime'], true))) {
        return 'mp4';
    }

    // Strict WebM EBML header: 0x1A 0x45 0xDF 0xA3
    $isWebmSig = (strlen($head) >= 4 && substr($head, 0, 4) === "\x1A\x45\xDF\xA3");
    if ($isWebmSig && ($mime === '' || in_array($mime, ['video/webm', 'video/x-matroska', 'application/octet-stream'], true))) {
        return 'webm';
    }

    return '';
}

function digit_cast_ffmpeg_path(): string {
    // Disabled intentionally: avoids invoking proc_open() which can trigger hosting security scanners
    return '';
}

function digit_cast_transcode_video(string $src, string $dst, int $targetHeight, int $timeoutSec = 240): bool {
    return false;
}

function digit_cast_store_signage_video_chunk(array $file, string $uploadId, int $chunkIndex, int $totalChunks, int $targetHeight = 0, int $srcHeight = 0): array {
    $cleanId = preg_replace('/[^a-f0-9]/', '', strtolower(trim($uploadId)));
    if (strlen($cleanId) < 16 || strlen($cleanId) > 40) {
        return ['success' => false, 'message' => 'รหัสชุดอัปโหลดวิดีโอไม่ถูกต้อง'];
    }
    if ($totalChunks < 1 || $totalChunks > 200 || $chunkIndex < 0 || $chunkIndex >= $totalChunks) {
        return ['success' => false, 'message' => 'ลำดับชิ้นส่วนวิดีโอไม่ถูกต้อง'];
    }
    if (empty($file) || !isset($file['error']) || (int)$file['error'] !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'ไม่พบชิ้นส่วนไฟล์วิดีโอหรือเกิดข้อผิดพลาดระหว่างส่งข้อมูล'];
    }
    $chunkSize = (int)($file['size'] ?? 0);
    if ($chunkSize <= 0 || $chunkSize > 8 * 1024 * 1024) {
        return ['success' => false, 'message' => 'ขนาดชิ้นส่วนไฟล์วิดีโอเกินกำหนด'];
    }
    $tmpUpload = (string)($file['tmp_name'] ?? '');
    if ($tmpUpload === '' || !is_uploaded_file($tmpUpload)) {
        return ['success' => false, 'message' => 'ไฟล์อัปโหลดไม่ถูกต้อง'];
    }

    $tmpDir = DIGIT_CAST_VIDEO_TMP_DIR;
    if (!is_dir($tmpDir)) {
        @mkdir($tmpDir, 0775, true);
    }
    // Prune stale incomplete uploads older than 2 hours
    $now = time();
    foreach ((@scandir($tmpDir) ?: []) as $entry) {
        if (!preg_match('/^vidpart_[a-f0-9]+\.part$/', $entry)) continue;
        $p = $tmpDir . '/' . $entry;
        if (is_file($p) && ($now - (int)@filemtime($p)) > 7200) {
            @unlink($p);
        }
    }

    $partPath = $tmpDir . '/vidpart_' . $cleanId . '.part';
    if ($chunkIndex === 0) {
        @unlink($partPath);
    } elseif (!is_file($partPath)) {
        return ['success' => false, 'message' => 'ไม่พบชิ้นส่วนเริ่มต้นของวิดีโอ กรุณาอัปโหลดใหม่อีกครั้ง'];
    }

    $existingSize = is_file($partPath) ? (int)@filesize($partPath) : 0;
    if (($existingSize + $chunkSize) > DIGIT_CAST_VIDEO_MAX_BYTES) {
        @unlink($partPath);
        return ['success' => false, 'message' => 'ขนาดไฟล์วิดีโอรวมต้องไม่เกิน 150 MB'];
    }

    $inFp = @fopen($tmpUpload, 'rb');
    $outFp = @fopen($partPath, $chunkIndex === 0 ? 'wb' : 'ab');
    if (!$inFp || !$outFp) {
        if ($inFp) @fclose($inFp);
        if ($outFp) @fclose($outFp);
        return ['success' => false, 'message' => 'ไม่สามารถเขียนไฟล์ชั่วคราวบนเซิร์ฟเวอร์ได้'];
    }
    if (@flock($outFp, LOCK_EX)) {
        @stream_copy_to_stream($inFp, $outFp);
        @fflush($outFp);
        @flock($outFp, LOCK_UN);
    }
    @fclose($inFp);
    @fclose($outFp);

    if ($chunkIndex < ($totalChunks - 1)) {
        return [
            'success' => true,
            'done' => false,
            'chunk_index' => $chunkIndex,
            'received_bytes' => (int)@filesize($partPath),
        ];
    }

    // Final chunk received: verify genuine MP4/WebM container signature & MIME
    $ext = digit_cast_detect_video_ext($partPath);
    if ($ext === '') {
        @unlink($partPath);
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์วิดีโอ MP4 หรือ WebM ที่ถูกต้องเท่านั้น'];
    }

    // Optional server-side resolution downscale (only when ffmpeg exists and source is taller than target)
    $note = '';
    $transcoded = false;
    if (in_array($targetHeight, [480, 720, 1080], true) && $srcHeight > $targetHeight) {
        if (digit_cast_ffmpeg_path() === '') {
            $note = 'เซิร์ฟเวอร์ไม่มี ffmpeg จึงใช้ไฟล์ต้นฉบับ (แนะนำย่อไฟล์ก่อนอัปโหลด)';
        } else {
            $outTmp = $tmpDir . '/vidout_' . $cleanId . '.mp4';
            if (digit_cast_transcode_video($partPath, $outTmp, $targetHeight)) {
                @unlink($partPath);
                $partPath = $outTmp;
                $ext = 'mp4';
                $transcoded = true;
                $note = 'ย่อความละเอียดเป็น ' . $targetHeight . 'p เรียบร้อยแล้ว';
            } else {
                @unlink($outTmp);
                $note = 'ย่อความละเอียดไม่สำเร็จ จึงใช้ไฟล์ต้นฉบับแทน';
            }
        }
    }

    try {
        $rand = bin2hex(random_bytes(5));
    } catch (Throwable $e) {
        $rand = substr(md5(uniqid('', true)), 0, 10);
    }
    $filename = 'vid_' . date('Ymd_His') . '_' . $rand . '.' . $ext;
    $dir = digit_cast_ensure_signage_upload_dir();
    $dest = $dir . '/' . $filename;
    if (!@rename($partPath, $dest)) {
        if (!@copy($partPath, $dest)) {
            @unlink($partPath);
            return ['success' => false, 'message' => 'ไม่สามารถบันทึกไฟล์วิดีโอลงคลังสื่อได้'];
        }
        @unlink($partPath);
    }
    @chmod($dest, 0644);
    $finalSize = (int)@filesize($dest);
    $rel = 'uploads/cast_signage/' . $filename;

    return [
        'success' => true,
        'done' => true,
        'video' => [
            'name' => $filename,
            'ext' => $ext,
            'rel_path' => $rel,
            'url' => function_exists('app_url') ? app_url($rel) : ('/' . $rel),
            'size' => $finalSize,
            'size_mb' => round($finalSize / (1024 * 1024), 2),
            'mtime' => time(),
        ],
        'videos' => digit_cast_list_signage_videos(),
        'transcoded' => $transcoded,
        'note' => $note,
    ];
}

function digit_cast_delete_signage_video(string $relPath): array {
    $cleanBase = basename(str_replace('\\', '/', trim($relPath)));
    if (preg_match('/^vid_[a-zA-Z0-9_-]+\.(mp4|webm)$/i', $cleanBase)) {
        $abs = DIGIT_CAST_UPLOAD_DIR . '/' . $cleanBase;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }
    return digit_cast_list_signage_videos();
}

function digit_cast_list_signage_docs(): array {
    $dir = DIGIT_CAST_UPLOAD_DIR;
    if (!is_dir($dir)) {
        return [];
    }
    $items = [];
    $files = @scandir($dir) ?: [];
    foreach ($files as $f) {
        if (!preg_match('/^doc_[a-zA-Z0-9_-]+\.(pdf|pptx)$/i', $f, $m)) continue;
        $abs = $dir . '/' . $f;
        if (!is_file($abs)) continue;
        $rel = 'uploads/cast_signage/' . $f;
        $sz = (int)@filesize($abs);
        $items[] = [
            'name' => $f,
            'ext' => strtolower($m[1]),
            'rel_path' => $rel,
            'url' => function_exists('app_url') ? app_url($rel) : ('/' . $rel),
            'size' => $sz,
            'size_mb' => round($sz / (1024 * 1024), 2),
            'mtime' => (int)@filemtime($abs),
        ];
    }
    usort($items, static fn($a, $b) => $b['mtime'] <=> $a['mtime']);
    return array_slice($items, 0, 20);
}

function digit_cast_detect_doc_ext(string $path): string {
    if (!is_file($path) || !is_readable($path)) {
        return '';
    }
    $head = (string)@file_get_contents($path, false, null, 0, 4096);
    if ($head === '' || preg_match('/<\?(?:php|=)\b/i', $head)) {
        return '';
    }
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = strtolower(trim((string)$finfo->file($path)));
    }

    // 1. Strict PDF signature: %PDF-
    if (strpos($head, '%PDF-') === 0) {
        if ($mime === '' || in_array($mime, ['application/pdf', 'application/x-pdf', 'application/octet-stream'], true)) {
            return 'pdf';
        }
    }

    // 2. Strict PPTX signature: ZIP PK\x03\x04 containing ppt/presentation.xml & [Content_Types].xml
    if (strlen($head) >= 4 && substr($head, 0, 4) === "PK\x03\x04" && class_exists('ZipArchive')) {
        $zip = new ZipArchive();
        if ($zip->open($path) === true) {
            $hasPres = ($zip->locateName('ppt/presentation.xml') !== false);
            $hasCt = ($zip->locateName('[Content_Types].xml') !== false);
            $zip->close();
            if ($hasPres && $hasCt) {
                return 'pptx';
            }
        }
    }

    return '';
}

function digit_cast_store_signage_doc_chunk(array $file, string $uploadId, int $chunkIndex, int $totalChunks): array {
    $cleanId = preg_replace('/[^a-f0-9]/', '', strtolower(trim($uploadId)));
    if (strlen($cleanId) < 16 || strlen($cleanId) > 40) {
        return ['success' => false, 'message' => 'รหัสชุดอัปโหลดเอกสารไม่ถูกต้อง'];
    }
    if ($chunkIndex < 0 || $totalChunks < 1 || $totalChunks > 60 || $chunkIndex >= $totalChunks) {
        return ['success' => false, 'message' => 'ลำดับชิ้นส่วนเอกสารไม่ถูกต้อง'];
    }
    if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
        return ['success' => false, 'message' => 'ไม่พบชิ้นส่วนไฟล์เอกสารที่อัปโหลด'];
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        return ['success' => false, 'message' => 'อัปโหลดชิ้นส่วนเอกสารไม่สำเร็จ (รหัส ' . (int)$file['error'] . ')'];
    }

    $chunkBytes = (int)($file['size'] ?? @filesize($file['tmp_name']));
    if ($chunkBytes <= 0 || $chunkBytes > (8 * 1024 * 1024)) {
        return ['success' => false, 'message' => 'ขนาดชิ้นส่วนไฟล์ไม่ถูกต้อง'];
    }

    $tmpDir = DIGIT_CAST_VIDEO_TMP_DIR;
    if (!is_dir($tmpDir)) {
        @mkdir($tmpDir, 0755, true);
    }

    $partPath = $tmpDir . '/docpart_' . $cleanId . '.bin';
    if ($chunkIndex === 0 && is_file($partPath)) {
        @unlink($partPath);
    }
    if ($chunkIndex > 0 && !is_file($partPath)) {
        return ['success' => false, 'message' => 'ไม่พบไฟล์ชั่วคราวสำหรับต่อชิ้นส่วน กรุณาลองอัปโหลดใหม่'];
    }
    $existingSize = is_file($partPath) ? (int)@filesize($partPath) : 0;
    if (($existingSize + $chunkBytes) > DIGIT_CAST_DOC_MAX_BYTES) {
        @unlink($partPath);
        return ['success' => false, 'message' => 'ไฟล์เอกสารมีขนาดใหญ่เกิน 60 MB'];
    }

    $in = @fopen($file['tmp_name'], 'rb');
    $out = @fopen($partPath, $chunkIndex === 0 ? 'wb' : 'ab');
    if (!$in || !$out) {
        if ($in) @fclose($in);
        if ($out) @fclose($out);
        return ['success' => false, 'message' => 'ไม่สามารถบันทึกชิ้นส่วนไฟล์เอกสารบนเซิร์ฟเวอร์ได้'];
    }
    @stream_copy_to_stream($in, $out);
    @fclose($in);
    @fclose($out);

    if ($chunkIndex < ($totalChunks - 1)) {
        return ['success' => true, 'done' => false, 'chunk_index' => $chunkIndex];
    }

    // Final chunk received: verify genuine PDF or PPTX signature
    $ext = digit_cast_detect_doc_ext($partPath);
    if ($ext === '') {
        @unlink($partPath);
        return ['success' => false, 'message' => 'รองรับเฉพาะไฟล์ PDF (.pdf) หรือ PowerPoint (.pptx) ที่ถูกต้องเท่านั้น'];
    }

    $dir = DIGIT_CAST_UPLOAD_DIR;
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $filename = 'doc_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $dest = $dir . '/' . $filename;
    if (!@rename($partPath, $dest)) {
        if (!@copy($partPath, $dest)) {
            @unlink($partPath);
            return ['success' => false, 'message' => 'ไม่สามารถย้ายไฟล์เอกสารเข้าคลังสื่อได้'];
        }
        @unlink($partPath);
    }

    $finalSize = (int)@filesize($dest);
    $rel = 'uploads/cast_signage/' . $filename;
    return [
        'success' => true,
        'done' => true,
        'doc' => [
            'name' => $filename,
            'ext' => $ext,
            'rel_path' => $rel,
            'url' => function_exists('app_url') ? app_url($rel) : ('/' . $rel),
            'size' => $finalSize,
            'size_mb' => round($finalSize / (1024 * 1024), 2),
            'mtime' => time(),
        ],
        'docs' => digit_cast_list_signage_docs(),
    ];
}

function digit_cast_delete_signage_doc(string $relPath): array {
    $cleanBase = basename(str_replace('\\', '/', trim($relPath)));
    if (preg_match('/^doc_[a-zA-Z0-9_-]+\.(pdf|pptx)$/i', $cleanBase)) {
        $abs = DIGIT_CAST_UPLOAD_DIR . '/' . $cleanBase;
        if (is_file($abs)) {
            @unlink($abs);
        }
    }
    return digit_cast_list_signage_docs();
}

function digit_cast_sanitize_state(array $input, array $base): array {
    $next = $base;
    if (!isset($next['signage']) || !is_array($next['signage'])) {
        $next['signage'] = digit_cast_default_signage();
    }
    if (isset($input['slide']) && in_array((string)$input['slide'], digit_cast_allowed_slides(), true)) {
        $next['slide'] = (string)$input['slide'];
    }
    if (isset($input['theme']) && in_array((string)$input['theme'], ['dark', 'light'], true)) {
        $next['theme'] = (string)$input['theme'];
    }
    if (array_key_exists('autoplay', $input)) {
        $next['autoplay'] = filter_var($input['autoplay'], FILTER_VALIDATE_BOOLEAN);
    }
    if (isset($input['interval_sec'])) {
        $sec = (int)$input['interval_sec'];
        $next['interval_sec'] = max(8, min(120, $sec));
    }
    if (array_key_exists('blackout', $input)) {
        $next['blackout'] = filter_var($input['blackout'], FILTER_VALIDATE_BOOLEAN);
    }
    if (array_key_exists('title', $input)) {
        $t = trim((string)$input['title']);
        if ($t !== '') {
            $next['title'] = mb_substr($t, 0, 180, 'UTF-8');
        }
    }
    if (array_key_exists('subtitle', $input)) {
        $next['subtitle'] = mb_substr(trim((string)$input['subtitle']), 0, 200, 'UTF-8');
    }
    if (array_key_exists('banner_text', $input)) {
        $next['banner_text'] = mb_substr(trim((string)$input['banner_text']), 0, 240, 'UTF-8');
    }
    if (isset($input['display_res']) && in_array((string)$input['display_res'], ['auto', '1280x720', '1920x1080', '2560x1440', '3840x2160'], true)) {
        $next['display_res'] = (string)$input['display_res'];
    }
    if (array_key_exists('activity_id', $input)) {
        $next['activity_id'] = max(0, (int)$input['activity_id']);
    }
    if (array_key_exists('year_filter', $input)) {
        $yr = preg_replace('/\D+/', '', (string)$input['year_filter']);
        $next['year_filter'] = (strlen($yr) === 4) ? $yr : '';
    }
    if (array_key_exists('signage', $input)) {
        $next['signage'] = digit_cast_sanitize_signage($input['signage'], $next['signage']);
    } elseif (array_key_exists('signage_json', $input)) {
        $next['signage'] = digit_cast_sanitize_signage($input['signage_json'], $next['signage']);
    }
    $next['version'] = ((int)($base['version'] ?? 0)) + 1;
    $next['updated_at'] = time();
    return $next;
}

function digit_cast_update_room(string $code, array $patch): ?array {
    $clean = digit_cast_normalize_room_code($code);
    if ($clean === '') {
        return null;
    }
    return digit_cast_mutate_rooms(static function (array &$rooms) use ($clean, $patch): ?array {
        if (!isset($rooms[$clean]) || !is_array($rooms[$clean])) {
            return null;
        }
        $hydrated = digit_cast_hydrate_room($rooms[$clean]);
        $hydrated['state'] = digit_cast_sanitize_state($patch, $hydrated['state']);
        $hydrated['expires_at'] = time() + DIGIT_CAST_ROOM_TTL_SECONDS;
        $rooms[$clean] = $hydrated;
        return $hydrated;
    });
}

function digit_cast_close_room(string $code): bool {
    $clean = digit_cast_normalize_room_code($code);
    if ($clean === '') {
        return false;
    }
    return (bool)digit_cast_mutate_rooms(static function (array &$rooms) use ($clean): bool {
        if (!isset($rooms[$clean])) {
            return false;
        }
        unset($rooms[$clean]);
        return true;
    });
}

function digit_cast_satisfaction_level(float $mean): string {
    if ($mean >= 4.50) return 'มากที่สุด';
    if ($mean >= 3.50) return 'มาก';
    if ($mean >= 2.50) return 'ปานกลาง';
    if ($mean >= 1.50) return 'น้อย';
    if ($mean > 0) return 'น้อยที่สุด';
    return '-';
}

function digit_cast_grievance_category_label(string $category): string {
    $map = [
        'academic_grading' => 'เรื่องเกรด / ข้อสอบ / การวัดผล',
        'curriculum_teaching' => 'หลักสูตร / การสอน / อาจารย์',
        'internship_coop' => 'ฝึกงาน / สหกิจศึกษา',
        'facilities_it' => 'ห้องแล็บ / เครื่องคอมฯ / IT',
        'student_affairs' => 'ทุน / กิจกรรม / วินัยนักศึกษา',
        'general_feedback' => 'ข้อเสนอแนะทั่วไป',
    ];
    $key = trim($category);
    if ($key === '') {
        return 'ข้อเสนอแนะทั่วไป';
    }
    return $map[$key] ?? $key;
}

function digit_cast_grievance_status_meta(string $status): array {
    $map = [
        'submitted' => ['label' => 'รอตรวจสอบ', 'tone' => 'amber', 'is_resolved' => false],
        'under_review' => ['label' => 'กำลังพิจารณา', 'tone' => 'blue', 'is_resolved' => false],
        'investigating' => ['label' => 'กำลังตรวจสอบข้อเท็จจริง', 'tone' => 'indigo', 'is_resolved' => false],
        'resolved' => ['label' => 'ดำเนินการแก้ไขแล้ว', 'tone' => 'emerald', 'is_resolved' => true],
        'closed' => ['label' => 'ปิดเรื่องแล้ว', 'tone' => 'emerald', 'is_resolved' => true],
        'completed' => ['label' => 'ดำเนินการเสร็จสิ้น', 'tone' => 'emerald', 'is_resolved' => true],
    ];
    $key = strtolower(trim($status));
    return $map[$key] ?? ['label' => 'รอดำเนินการ', 'tone' => 'amber', 'is_resolved' => false];
}

function digit_cast_grievance_priority_meta(string $priority): array {
    $map = [
        'critical' => ['label' => 'วิกฤต', 'tone' => 'rose'],
        'urgent' => ['label' => 'เร่งด่วน', 'tone' => 'amber'],
        'normal' => ['label' => 'ปกติ', 'tone' => 'muted'],
    ];
    $key = strtolower(trim($priority));
    return $map[$key] ?? ['label' => 'ปกติ', 'tone' => 'muted'];
}

function digit_cast_grievance_clean_excerpt(?string $text, int $maxLen = 150): string {
    $clean = trim(preg_replace('/\s+/u', ' ', strip_tags((string)$text)));
    if ($clean === '') {
        return '';
    }
    if (function_exists('mb_strlen') && function_exists('mb_substr')) {
        return mb_strlen($clean, 'UTF-8') > $maxLen ? (mb_substr($clean, 0, $maxLen, 'UTF-8') . '...') : $clean;
    }
    return strlen($clean) > $maxLen ? (substr($clean, 0, $maxLen) . '...') : $clean;
}

/**
 * Fast, cached, Zero-PII Internship Eligibility summary matching official rules
 * in includes/activity_summary_helpers.php & admin/reports/api_eligibility.php.
 */
function digit_cast_collect_eligibility(PDO $pdo, string $filterMajor = '', string $filterYear = ''): array {
    require_once __DIR__ . '/activity_summary_helpers.php';
    require_once __DIR__ . '/student_profile_helpers.php';

    // Load activity_requirements once into memory (1 query instead of N*6)
    $reqByType = [
        '1' => ['mandatory_count' => 0, 'elective_count' => 0, 'mandatory_list' => [], 'elective_list' => []],
        '2' => ['mandatory_count' => 0, 'elective_count' => 0, 'mandatory_list' => [], 'elective_list' => []],
        '3' => ['mandatory_count' => 0, 'elective_count' => 0, 'mandatory_list' => [], 'elective_list' => []],
        'transfer' => ['mandatory_count' => 0, 'elective_count' => 0, 'mandatory_list' => [], 'elective_list' => []],
    ];
    try {
        foreach ($pdo->query("SELECT program_type, mandatory_count, elective_count, mandatory_list, elective_list FROM activity_requirements")->fetchAll(PDO::FETCH_ASSOC) as $rq) {
            $pt = (string)($rq['program_type'] ?? '');
            $reqByType[$pt] = [
                'mandatory_count' => (int)($rq['mandatory_count'] ?? 0),
                'elective_count' => (int)($rq['elective_count'] ?? 0),
                'mandatory_list' => json_decode((string)($rq['mandatory_list'] ?? '[]'), true) ?: [],
                'elective_list' => json_decode((string)($rq['elective_list'] ?? '[]'), true) ?: [],
            ];
        }
    } catch (Throwable $e) {}

    $students = [];
    $bySid = [];
    $byCid = [];
    try {
        $students = $pdo->query("
            SELECT student_id, major, faculty, program_type, cid, allow_other_as_elective
            FROM students
            WHERE is_deleted = 0
              AND (faculty IS NULL OR faculty = '' OR faculty LIKE '%เทคโนโลยีดิจิทัล%')
              AND student_id NOT LIKE 'EXT-%'
              AND student_id NOT LIKE 'WALKIN-%'
        ")->fetchAll(PDO::FETCH_ASSOC);

        $chkRows = $pdo->query("
            SELECT c.student_id AS c_sid, c.student_cid AS c_cid, a.id AS activity_id, a.title
            FROM checkins c
            INNER JOIN activities a ON c.activity_id = a.id
            WHERE a.is_deleted = 0
        ")->fetchAll(PDO::FETCH_ASSOC);

        foreach ($chkRows as $c) {
            $act = ['id' => (int)$c['activity_id'], 'title' => (string)$c['title']];
            $cs = trim((string)($c['c_sid'] ?? ''));
            $cc = trim((string)($c['c_cid'] ?? ''));
            if ($cs !== '') $bySid[$cs][] = $act;
            if ($cc !== '') $byCid[$cc][] = $act;
        }
    } catch (Throwable $e) {}

    $total = 0;
    $passed = 0;
    $failed = 0;
    $mandatoryPassedCnt = 0;
    $electivePassedCnt = 0;
    $nearPassCnt = 0;     // >= 60% progress, not yet passed
    $inProgressCnt = 0;   // 1..59% progress
    $notStartedCnt = 0;   // 0% progress
    $sumProgressPct = 0.0;
    $sumMandatoryDone = 0;
    $sumMandatoryReq = 0;
    $sumElectiveDone = 0;
    $sumElectiveReq = 0;

    $byMajor = [];
    $byYear = [];
    $yearOrder = ['ปี 1', 'ปี 2', 'ปี 3', 'ปี 4 ขึ้นไป', 'เทียบโอน'];
    foreach ($yearOrder as $yl) {
        $byYear[$yl] = [
            'year' => $yl,
            'total' => 0,
            'passed' => 0,
            'failed' => 0,
            'near_pass' => 0,
            'in_progress' => 0,
            'not_started' => 0,
            'progress_sum' => 0.0,
        ];
    }

    // Pre-cache combined requirements per (isTransfer, prefixBucket, yearLevel)
    $combinedCache = [];
    $getCombined = static function (bool $isTransfer, int $prefix, int $yearLevel) use (&$combinedCache, $reqByType): array {
        if ($isTransfer) {
            return $reqByType['transfer'];
        }
        $startYear = 1;
        if ($prefix === 68) $startYear = 2;
        elseif ($prefix <= 67 && $prefix > 0) $startYear = 3;

        $ck = $startYear . ':' . $yearLevel;
        if (isset($combinedCache[$ck])) return $combinedCache[$ck];

        $mCnt = 0; $eCnt = 0; $mList = []; $eList = [];
        for ($y = 1; $y <= 3; $y++) {
            if ($startYear <= $y && $yearLevel >= $y) {
                $r = $reqByType[(string)$y];
                $mCnt += $r['mandatory_count'];
                $eCnt += $r['elective_count'];
                $mList = array_merge($mList, $r['mandatory_list']);
                $eList = array_merge($eList, $r['elective_list']);
            }
        }
        return $combinedCache[$ck] = [
            'mandatory_count' => $mCnt,
            'elective_count' => $eCnt,
            'mandatory_list' => array_values(array_unique($mList)),
            'elective_list' => array_values(array_unique($eList)),
        ];
    };

    foreach ($students as $s) {
        $sid = trim((string)($s['student_id'] ?? ''));
        $cid = trim((string)($s['cid'] ?? ''));
        $prog = (string)($s['program_type'] ?? '');
        $allowOther = !empty($s['allow_other_as_elective']);
        $rawMaj = trim((string)($s['major'] ?? ''));
        $maj = ($rawMaj !== '' && $rawMaj !== 'ไม่ระบุ') ? normalize_student_major($rawMaj) : 'อื่นๆ/ไม่ระบุ';
        if ($maj === '' || $maj === 'บุคคลภายนอก' || $maj === 'ต่างคณะ/บุคคลภายนอก') continue;

        $isTransfer = (mb_strpos($prog, 'เทียบโอน', 0, 'UTF-8') !== false);
        $yNum = calculate_student_year($sid);
        $yearLabel = $isTransfer ? 'เทียบโอน' : ($yNum >= 4 ? 'ปี 4 ขึ้นไป' : ('ปี ' . $yNum));

        if ($filterMajor !== '' && $maj !== $filterMajor) continue;
        if ($filterYear !== '' && $yearLabel !== $filterYear) continue;

        $acts = [];
        if ($sid !== '' && isset($bySid[$sid])) $acts = array_merge($acts, $bySid[$sid]);
        if ($cid !== '' && isset($byCid[$cid])) $acts = array_merge($acts, $byCid[$cid]);
        if (function_exists('decrypt_cid') && $cid !== '') {
            $dec = decrypt_cid($cid);
            if ($dec !== '' && isset($byCid[$dec])) $acts = array_merge($acts, $byCid[$dec]);
        }

        $seen = [];
        $prefix = strlen($sid) >= 2 ? (int)substr($sid, 0, 2) : 0;
        $reqs = $getCombined($isTransfer, $prefix, $yNum);

        $compMand = 0;
        $compElec = 0;
        $compOther = 0;
        foreach ($acts as $a) {
            if (isset($seen[$a['id']])) continue;
            $seen[$a['id']] = true;
            if (is_activity_match($a['title'], $reqs['mandatory_list'])) {
                $compMand++;
            } elseif (is_activity_match($a['title'], $reqs['elective_list'])) {
                $compElec++;
            } else {
                $compOther++;
            }
        }

        $usableElec = $compElec + ($allowOther ? $compOther : 0);
        $mandMissing = max(0, $reqs['mandatory_count'] - $compMand);
        $subMand = 0;
        $excessElec = max(0, $usableElec - $reqs['elective_count']);
        if ($mandMissing > 0 && $excessElec > 0) {
            $subMand = min($mandMissing, (int)floor($excessElec / 2));
            $usableElec -= ($subMand * 2);
        }

        $mandEq = $compMand + $subMand;
        $mandReq = (int)$reqs['mandatory_count'];
        $elecReq = (int)$reqs['elective_count'];
        $mandOk = ($mandEq >= $mandReq);
        $elecOk = ($usableElec >= $elecReq);
        $isPassed = $mandOk && $elecOk;

        $totalReq = max(1, $mandReq + $elecReq);
        $cappedDone = min($mandReq, $mandEq) + min($elecReq, $usableElec);
        $progPct = $isPassed ? 100.0 : round(($cappedDone / $totalReq) * 100, 1);

        $total++;
        $sumProgressPct += $progPct;
        $sumMandatoryDone += min($mandReq, $mandEq);
        $sumMandatoryReq += $mandReq;
        $sumElectiveDone += min($elecReq, $usableElec);
        $sumElectiveReq += $elecReq;

        if ($mandOk) $mandatoryPassedCnt++;
        if ($elecOk) $electivePassedCnt++;

        $bucket = 'not_started';
        if ($isPassed) {
            $passed++;
            $bucket = 'passed';
        } else {
            $failed++;
            if ($progPct >= 60.0) { $nearPassCnt++; $bucket = 'near_pass'; }
            elseif ($progPct > 0.0) { $inProgressCnt++; $bucket = 'in_progress'; }
            else { $notStartedCnt++; $bucket = 'not_started'; }
        }

        if (!isset($byMajor[$maj])) {
            $byMajor[$maj] = [
                'major' => $maj,
                'total' => 0,
                'passed' => 0,
                'failed' => 0,
                'near_pass' => 0,
                'in_progress' => 0,
                'not_started' => 0,
                'progress_sum' => 0.0,
            ];
        }
        $byMajor[$maj]['total']++;
        $byMajor[$maj]['progress_sum'] += $progPct;
        if ($isPassed) $byMajor[$maj]['passed']++;
        else {
            $byMajor[$maj]['failed']++;
            $byMajor[$maj][$bucket]++;
        }

        if (!isset($byYear[$yearLabel])) {
            $byYear[$yearLabel] = [
                'year' => $yearLabel,
                'total' => 0,
                'passed' => 0,
                'failed' => 0,
                'near_pass' => 0,
                'in_progress' => 0,
                'not_started' => 0,
                'progress_sum' => 0.0,
            ];
        }
        $byYear[$yearLabel]['total']++;
        $byYear[$yearLabel]['progress_sum'] += $progPct;
        if ($isPassed) $byYear[$yearLabel]['passed']++;
        else {
            $byYear[$yearLabel]['failed']++;
            $byYear[$yearLabel][$bucket]++;
        }
    }

    $majorList = [];
    foreach ($byMajor as $m) {
        $t = max(1, $m['total']);
        $majorList[] = [
            'major' => $m['major'],
            'total' => $m['total'],
            'passed' => $m['passed'],
            'failed' => $m['failed'],
            'near_pass' => $m['near_pass'],
            'in_progress' => $m['in_progress'],
            'not_started' => $m['not_started'],
            'pass_rate' => round(($m['passed'] / $t) * 100, 1),
            'avg_progress' => round($m['progress_sum'] / $t, 1),
        ];
    }
    usort($majorList, static fn($a, $b) => ($b['pass_rate'] <=> $a['pass_rate']) ?: ($b['avg_progress'] <=> $a['avg_progress']) ?: ($b['total'] <=> $a['total']));

    $yearList = [];
    foreach ($byYear as $y) {
        if ($y['total'] === 0 && ($filterMajor !== '' || $filterYear !== '')) continue;
        $t = max(1, $y['total']);
        $yearList[] = [
            'year' => $y['year'],
            'total' => $y['total'],
            'passed' => $y['passed'],
            'failed' => $y['failed'],
            'near_pass' => $y['near_pass'],
            'in_progress' => $y['in_progress'],
            'not_started' => $y['not_started'],
            'pass_rate' => $y['total'] > 0 ? round(($y['passed'] / $t) * 100, 1) : 0.0,
            'avg_progress' => $y['total'] > 0 ? round($y['progress_sum'] / $t, 1) : 0.0,
        ];
    }

    return [
        'total' => $total,
        'passed' => $passed,
        'failed' => $failed,
        'pass_rate' => $total > 0 ? round(($passed / $total) * 100, 1) : 0.0,
        'avg_progress' => $total > 0 ? round($sumProgressPct / $total, 1) : 0.0,
        'mandatory_passed' => $mandatoryPassedCnt,
        'elective_passed' => $electivePassedCnt,
        'mandatory_progress_rate' => $sumMandatoryReq > 0 ? round(($sumMandatoryDone / $sumMandatoryReq) * 100, 1) : 0.0,
        'elective_progress_rate' => $sumElectiveReq > 0 ? round(($sumElectiveDone / $sumElectiveReq) * 100, 1) : 0.0,
        'readiness_buckets' => [
            ['key' => 'passed', 'label' => 'ผ่านเกณฑ์แล้ว (มีสิทธิออกฝึกงาน)', 'count' => $passed, 'percent' => $total > 0 ? round(($passed / $total) * 100, 1) : 0.0, 'color' => '#059669'],
            ['key' => 'near_pass', 'label' => 'ใกล้ผ่านเกณฑ์ (สะสม ≥ 60%)', 'count' => $nearPassCnt, 'percent' => $total > 0 ? round(($nearPassCnt / $total) * 100, 1) : 0.0, 'color' => '#0284c7'],
            ['key' => 'in_progress', 'label' => 'กำลังสะสมกิจกรรม (1–59%)', 'count' => $inProgressCnt, 'percent' => $total > 0 ? round(($inProgressCnt / $total) * 100, 1) : 0.0, 'color' => '#d97706'],
            ['key' => 'not_started', 'label' => 'ยังไม่เริ่มเข้าร่วมกิจกรรม (0%)', 'count' => $notStartedCnt, 'percent' => $total > 0 ? round(($notStartedCnt / $total) * 100, 1) : 0.0, 'color' => '#e11d48'],
        ],
        'by_major' => $majorList,
        'by_year' => $yearList,
        'requirements' => [
            ['label' => 'ชั้นปีที่ 1', 'mandatory' => $reqByType['1']['mandatory_count'], 'elective' => $reqByType['1']['elective_count']],
            ['label' => 'ชั้นปีที่ 2', 'mandatory' => $reqByType['2']['mandatory_count'], 'elective' => $reqByType['2']['elective_count']],
            ['label' => 'ชั้นปีที่ 3', 'mandatory' => $reqByType['3']['mandatory_count'], 'elective' => $reqByType['3']['elective_count']],
            ['label' => 'ภาคเทียบโอน', 'mandatory' => $reqByType['transfer']['mandatory_count'], 'elective' => $reqByType['transfer']['elective_count']],
        ],
    ];
}

/**
 * Build strictly aggregate (zero-PII) executive presentation dataset.
 */
function digit_cast_collect_executive_data(PDO $pdo, string $yearFilter = '', int $focusActivityId = 0): array {
    require_once __DIR__ . '/student_profile_helpers.php';

    $adYearFilter = '';
    if (strlen($yearFilter) === 4 && ctype_digit($yearFilter)) {
        $yNum = (int)$yearFilter;
        $adYearFilter = (string)($yNum >= 2400 ? ($yNum - 543) : $yNum);
    }

    // 1. Students Overview & Major Distribution
    $totalStudents = 0;
    $pdpaAcceptedStudents = 0;
    $majorBreakdown = [];
    try {
        $stmtStu = $pdo->query("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN pdpa_accepted = 1 THEN 1 ELSE 0 END) AS pdpa_ok
            FROM students
            WHERE is_deleted = 0
              AND (faculty IS NULL OR faculty = '' OR faculty LIKE '%เทคโนโลยีดิจิทัล%')
              AND student_id NOT LIKE 'EXT-%'
              AND student_id NOT LIKE 'WALKIN-%'
        ");
        $stuRow = $stmtStu ? $stmtStu->fetch(PDO::FETCH_ASSOC) : null;
        if ($stuRow) {
            $totalStudents = (int)($stuRow['total'] ?? 0);
            $pdpaAcceptedStudents = (int)($stuRow['pdpa_ok'] ?? 0);
        }

        $stmtMaj = $pdo->query("
            SELECT major, COUNT(*) AS cnt
            FROM students
            WHERE is_deleted = 0
              AND (faculty IS NULL OR faculty = '' OR faculty LIKE '%เทคโนโลยีดิจิทัล%')
              AND student_id NOT LIKE 'EXT-%'
              AND student_id NOT LIKE 'WALKIN-%'
            GROUP BY major
        ");
        $grouped = [];
        foreach (($stmtMaj ? $stmtMaj->fetchAll(PDO::FETCH_ASSOC) : []) as $m) {
            $raw = trim((string)($m['major'] ?? ''));
            $canon = ($raw !== '' && $raw !== 'ไม่ระบุ') ? normalize_student_major($raw) : 'อื่นๆ/ไม่ระบุ';
            if ($canon === '' || $canon === 'บุคคลภายนอก' || $canon === 'ต่างคณะ/บุคคลภายนอก') continue;
            $grouped[$canon] = ($grouped[$canon] ?? 0) + (int)$m['cnt'];
        }
        arsort($grouped);
        foreach ($grouped as $label => $cnt) {
            $majorBreakdown[] = ['major' => $label, 'count' => $cnt];
        }
    } catch (Throwable $e) {}

    // 2. Activities, Check-ins, Trend & Top 5
    $totalActivities = 0;
    $openActivitiesCount = 0;
    $totalCheckins = 0;
    $totalRegistrations = 0;
    $externalCheckins = 0;
    $topActivities = [];
    $trendActivities = [];
    $openActivitiesList = [];
    $focusActivity = null;
    $availableYears = [];

    try {
        $yrStmt = $pdo->query("SELECT DISTINCT YEAR(date) AS y FROM activities WHERE is_deleted = 0 AND date IS NOT NULL AND date >= '2020-01-01' ORDER BY y DESC");
        foreach (($yrStmt ? $yrStmt->fetchAll(PDO::FETCH_COLUMN) : []) as $yAd) {
            if (is_numeric($yAd) && (int)$yAd >= 2020) {
                $availableYears[] = (string)((int)$yAd + 543);
            }
        }
    } catch (Throwable $e) {}

    try {
        $actWhere = "a.is_deleted = 0";
        $actParams = [];
        if ($adYearFilter !== '') {
            $actWhere .= " AND YEAR(a.date) = ?";
            $actParams[] = (int)$adYearFilter;
        }

        $stmtActs = $pdo->prepare("
            SELECT a.id, a.title, a.date, a.end_date, a.location, a.status,
                   a.reg_enabled, a.eval_enabled, a.max_participants, a.open_time, a.close_time,
                   a.target_majors,
                   COALESCE(a.allow_external, 0) AS allow_external,
                   COUNT(DISTINCT c.id) AS checkin_count,
                   (SELECT COUNT(*) FROM registrations r WHERE r.activity_id = a.id) AS reg_count
            FROM activities a
            LEFT JOIN checkins c ON a.id = c.activity_id
            WHERE {$actWhere}
            GROUP BY a.id
            ORDER BY a.date DESC, a.id DESC
        ");
        $stmtActs->execute($actParams);
        $actRows = $stmtActs->fetchAll(PDO::FETCH_ASSOC);

        $totalActivities = count($actRows);
        foreach ($actRows as $row) {
            $chk = (int)$row['checkin_count'];
            $reg = (int)$row['reg_count'];
            $totalCheckins += $chk;
            $totalRegistrations += $reg;
            if (($row['status'] ?? '') === 'open' && empty($row['is_history'])) {
                $openActivitiesCount++;
            }
        }

        // Top 5 by participation
        $sortedTop = $actRows;
        usort($sortedTop, static fn($a, $b) => ((int)$b['checkin_count']) <=> ((int)$a['checkin_count']));
        foreach (array_slice($sortedTop, 0, 5) as $r) {
            $topActivities[] = [
                'id' => (int)$r['id'],
                'title' => (string)$r['title'],
                'date' => (string)($r['date'] ?? ''),
                'checkins' => (int)$r['checkin_count'],
                'registrations' => (int)$r['reg_count'],
            ];
        }

        // Trend: latest 10 activities ascending by date
        $trendSlice = array_reverse(array_slice($actRows, 0, 10));
        foreach ($trendSlice as $r) {
            $shortTitle = mb_strlen((string)$r['title'], 'UTF-8') > 24
                ? mb_substr((string)$r['title'], 0, 24, 'UTF-8') . '…'
                : (string)$r['title'];
            $trendActivities[] = [
                'id' => (int)$r['id'],
                'label' => !empty($r['date']) ? date('d/m', strtotime((string)$r['date'])) : '-',
                'title' => $shortTitle,
                'full_title' => (string)$r['title'],
                'checkins' => (int)$r['checkin_count'],
            ];
        }

        // External checkins count
        try {
            $stmtExt = $pdo->query("
                SELECT COUNT(*) FROM checkins c
                LEFT JOIN students s ON c.student_id = s.student_id
                WHERE c.student_id LIKE 'EXT-%'
                   OR c.student_id LIKE 'WALKIN-%'
                   OR (s.faculty IS NOT NULL AND s.faculty != '' AND s.faculty NOT LIKE '%เทคโนโลยีดิจิทัล%')
            ");
            $externalCheckins = (int)($stmtExt ? $stmtExt->fetchColumn() : 0);
        } catch (Throwable $e) {}

        // Recent completed/closed activities (for balanced Slide 6 board when open list is short)
        $recentActivitiesList = [];
        foreach (array_slice($actRows, 0, 8) as $ra) {
            if (($ra['status'] ?? '') === 'open') continue;
            $recentActivitiesList[] = [
                'id' => (int)$ra['id'],
                'title' => (string)$ra['title'],
                'date' => (string)($ra['date'] ?? ''),
                'location' => (string)($ra['location'] ?? ''),
                'checkin_count' => (int)($ra['checkin_count'] ?? 0),
                'reg_count' => (int)($ra['reg_count'] ?? 0),
            ];
            if (count($recentActivitiesList) >= 4) break;
        }

        // Open activities list (unfiltered by year so live board always reflects current campus state)
        $stmtOpen = $pdo->query("
            SELECT a.id, a.title, a.date, a.end_date, a.location, a.status,
                   a.reg_enabled, a.eval_enabled, a.max_participants, a.open_time, a.close_time,
                   a.target_majors, a.remark,
                   COALESCE(a.allow_external, 0) AS allow_external,
                   (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = a.id) AS checkin_count,
                   (SELECT COUNT(*) FROM registrations r WHERE r.activity_id = a.id) AS reg_count
            FROM activities a
            WHERE a.status = 'open' AND a.is_deleted = 0 AND (a.is_history = 0 OR a.is_history IS NULL)
            ORDER BY a.date ASC, a.id DESC
            LIMIT 8
        ");
        foreach (($stmtOpen ? $stmtOpen->fetchAll(PDO::FETCH_ASSOC) : []) as $oa) {
            $item = [
                'id' => (int)$oa['id'],
                'title' => (string)$oa['title'],
                'date' => (string)($oa['date'] ?? ''),
                'end_date' => (string)($oa['end_date'] ?? ''),
                'location' => (string)($oa['location'] ?? ''),
                'reg_enabled' => (int)($oa['reg_enabled'] ?? 0),
                'allow_external' => (int)($oa['allow_external'] ?? 0),
                'max_participants' => $oa['max_participants'] !== null ? (int)$oa['max_participants'] : null,
                'open_time' => (string)($oa['open_time'] ?? ''),
                'close_time' => (string)($oa['close_time'] ?? ''),
                'checkin_count' => (int)($oa['checkin_count'] ?? 0),
                'reg_count' => (int)($oa['reg_count'] ?? 0),
            ];
            $openActivitiesList[] = $item;
            if ($focusActivityId > 0 && $item['id'] === $focusActivityId) {
                $focusActivity = $item;
            }
        }

        // If focusActivityId was selected but activity is closed or outside open list, still fetch its basic live info
        if ($focusActivityId > 0 && $focusActivity === null) {
            $stmtFoc = $pdo->prepare("
                SELECT a.id, a.title, a.date, a.end_date, a.location, a.status,
                       a.reg_enabled, a.max_participants, a.open_time, a.close_time,
                       COALESCE(a.allow_external, 0) AS allow_external,
                       (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = a.id) AS checkin_count,
                       (SELECT COUNT(*) FROM registrations r WHERE r.activity_id = a.id) AS reg_count
                FROM activities a
                WHERE a.id = ? AND a.is_deleted = 0
                LIMIT 1
            ");
            $stmtFoc->execute([$focusActivityId]);
            if ($fa = $stmtFoc->fetch(PDO::FETCH_ASSOC)) {
                $focusActivity = [
                    'id' => (int)$fa['id'],
                    'title' => (string)$fa['title'],
                    'date' => (string)($fa['date'] ?? ''),
                    'end_date' => (string)($fa['end_date'] ?? ''),
                    'location' => (string)($fa['location'] ?? ''),
                    'status' => (string)($fa['status'] ?? ''),
                    'reg_enabled' => (int)($fa['reg_enabled'] ?? 0),
                    'allow_external' => (int)($fa['allow_external'] ?? 0),
                    'max_participants' => $fa['max_participants'] !== null ? (int)$fa['max_participants'] : null,
                    'open_time' => (string)($fa['open_time'] ?? ''),
                    'close_time' => (string)($fa['close_time'] ?? ''),
                    'checkin_count' => (int)($fa['checkin_count'] ?? 0),
                    'reg_count' => (int)($fa['reg_count'] ?? 0),
                ];
            }
        }
    } catch (Throwable $e) {}

    // 3. Evaluations & Satisfaction Statistics
    $totalEvaluations = 0;
    $overallMean = 0.0;
    $overallSd = 0.0;
    $projectReportsCount = 0;
    $topRatedActivities = [];

    try {
        if ($adYearFilter !== '') {
            $stmtEv = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) AS eval_cnt,
                       AVG(ea.score) AS avg_score,
                       STDDEV_POP(ea.score) AS sd_score
                FROM evaluations e
                INNER JOIN activities a ON e.activity_id = a.id
                LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
                WHERE a.is_deleted = 0 AND YEAR(a.date) = ?
            ");
            $stmtEv->execute([(int)$adYearFilter]);
        } else {
            $stmtEv = $pdo->query("
                SELECT COUNT(DISTINCT e.id) AS eval_cnt,
                       AVG(ea.score) AS avg_score,
                       STDDEV_POP(ea.score) AS sd_score
                FROM evaluations e
                INNER JOIN activities a ON e.activity_id = a.id
                LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
                WHERE a.is_deleted = 0
            ");
        }
        $evRow = $stmtEv ? $stmtEv->fetch(PDO::FETCH_ASSOC) : null;
        if ($evRow) {
            $totalEvaluations = (int)($evRow['eval_cnt'] ?? 0);
            $overallMean = round((float)($evRow['avg_score'] ?? 0), 2);
            $overallSd = round((float)($evRow['sd_score'] ?? 0), 2);
        }

        $stmtTopEv = $pdo->query("
            SELECT a.id, a.title, COUNT(DISTINCT e.id) AS respondents, ROUND(AVG(ea.score), 2) AS mean_score
            FROM activities a
            INNER JOIN evaluations e ON a.id = e.activity_id
            INNER JOIN evaluation_answers ea ON e.id = ea.evaluation_id
            WHERE a.is_deleted = 0
            GROUP BY a.id
            HAVING respondents >= 3
            ORDER BY mean_score DESC, respondents DESC
            LIMIT 5
        ");
        foreach (($stmtTopEv ? $stmtTopEv->fetchAll(PDO::FETCH_ASSOC) : []) as $tr) {
            $topRatedActivities[] = [
                'id' => (int)$tr['id'],
                'title' => (string)$tr['title'],
                'respondents' => (int)$tr['respondents'],
                'mean' => (float)$tr['mean_score'],
                'level' => digit_cast_satisfaction_level((float)$tr['mean_score']),
            ];
        }
    } catch (Throwable $e) {}

    try {
        $projectReportsCount = (int)$pdo->query("SELECT COUNT(*) FROM project_operational_reports")->fetchColumn();
    } catch (Throwable $e) {}

    // 4. Alumni, Career, Partners & Employer Satisfaction
    $alumniStats = [
        'total' => 0,
        'employment_rate' => 0.0,
        'employed' => 0,
        'business' => 0,
        'freelance' => 0,
        'studying' => 0,
        'looking' => 0,
        'mentors' => 0,
        'speakers' => 0,
        'vacancies' => 0,
        'internship_places' => 0,
        'active_jobs' => 0,
        'employer_surveys' => 0,
        'employer_mean' => 0.0,
        'top_skills' => [],
    ];
    try {
        $alRows = $pdo->query("SELECT work_status, can_mentor, can_speaker, has_job_vacancy, skills FROM alumni WHERE (is_deleted = 0 OR is_deleted IS NULL)")->fetchAll(PDO::FETCH_ASSOC);
        $alumniStats['total'] = count($alRows);
        $workingCount = 0;
        $skillMap = [];
        foreach ($alRows as $al) {
            $ws = array_map('trim', explode(',', (string)($al['work_status'] ?? '')));
            $worked = false;
            if (in_array('employed', $ws, true)) { $alumniStats['employed']++; $worked = true; }
            if (in_array('business', $ws, true)) { $alumniStats['business']++; $worked = true; }
            if (in_array('freelance', $ws, true)) { $alumniStats['freelance']++; $worked = true; }
            if (in_array('studying', $ws, true)) { $alumniStats['studying']++; }
            if (in_array('looking', $ws, true)) { $alumniStats['looking']++; }
            if ($worked) $workingCount++;
            if (!empty($al['can_mentor'])) $alumniStats['mentors']++;
            if (!empty($al['can_speaker'])) $alumniStats['speakers']++;
            if (!empty($al['has_job_vacancy'])) $alumniStats['vacancies']++;
            foreach (explode(',', (string)($al['skills'] ?? '')) as $sk) {
                $sk = trim($sk);
                if ($sk !== '') $skillMap[$sk] = ($skillMap[$sk] ?? 0) + 1;
            }
        }
        $alumniStats['employment_rate'] = $alumniStats['total'] > 0 ? round(($workingCount / $alumniStats['total']) * 100, 1) : 0.0;
        arsort($skillMap);
        foreach (array_slice($skillMap, 0, 8, true) as $k => $v) {
            $alumniStats['top_skills'][] = ['skill' => $k, 'count' => $v];
        }
    } catch (Throwable $e) {}

    try {
        $alumniStats['internship_places'] = (int)$pdo->query("SELECT COUNT(*) FROM internship_places")->fetchColumn();
    } catch (Throwable $e) {}
    try {
        $alumniStats['active_jobs'] = (int)$pdo->query("SELECT COUNT(*) FROM jobs WHERE status = 'approved' OR status = 'open' OR status = 'active'")->fetchColumn();
    } catch (Throwable $e) {}
    try {
        $empRow = $pdo->query("SELECT COUNT(DISTINCT es.id) AS cnt, AVG(esa.score) AS avg_s FROM employer_surveys es LEFT JOIN employer_survey_answers esa ON es.id = esa.survey_id")->fetch(PDO::FETCH_ASSOC);
        if ($empRow) {
            $alumniStats['employer_surveys'] = (int)($empRow['cnt'] ?? 0);
            $alumniStats['employer_mean'] = round((float)($empRow['avg_s'] ?? 0), 2);
        }
    } catch (Throwable $e) {}

    // 5. Student Voice, Transcripts & Digital Services (Strictly Zero Complainant PII)
    $serviceStats = [
        'grievance_total' => 0,
        'grievance_resolved' => 0,
        'grievance_pending' => 0,
        'grievance_recent' => [],
        'transcripts_issued' => 0,
        'system_feedback_count' => 0,
        'system_feedback_avg' => 0.0,
        'shirt_orders_count' => 0,
        'news_count' => 0,
    ];
    try {
        $gRow = $pdo->query("
            SELECT COUNT(*) AS total,
                   SUM(CASE WHEN status IN ('resolved', 'closed', 'completed') THEN 1 ELSE 0 END) AS resolved
            FROM student_grievances
        ")->fetch(PDO::FETCH_ASSOC);
        if ($gRow) {
            $serviceStats['grievance_total'] = (int)($gRow['total'] ?? 0);
            $serviceStats['grievance_resolved'] = (int)($gRow['resolved'] ?? 0);
            $serviceStats['grievance_pending'] = max(0, $serviceStats['grievance_total'] - $serviceStats['grievance_resolved']);
        }
        $gRecentRows = $pdo->query("
            SELECT category, subject, priority, status, created_at, resolved_at
            FROM student_grievances
            ORDER BY CASE WHEN status IN ('resolved', 'closed', 'completed') THEN 1 ELSE 0 END ASC,
                     created_at DESC
            LIMIT 3
        ")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($gRecentRows as $gr) {
            $catKey = trim((string)($gr['category'] ?? '')) ?: 'general_feedback';
            $stKey = strtolower(trim((string)($gr['status'] ?? 'submitted')));
            $stMeta = digit_cast_grievance_status_meta($stKey);
            $prioKey = strtolower(trim((string)($gr['priority'] ?? 'normal')));
            $prioMeta = digit_cast_grievance_priority_meta($prioKey);
            $serviceStats['grievance_recent'][] = [
                'subject' => digit_cast_grievance_clean_excerpt((string)($gr['subject'] ?? ''), 85) ?: 'ข้อเสนอแนะ / เรื่องร้องเรียน',
                'category' => $catKey,
                'category_label' => digit_cast_grievance_category_label($catKey),
                'priority' => $prioKey,
                'priority_label' => $prioMeta['label'],
                'priority_tone' => $prioMeta['tone'],
                'status' => $stKey,
                'status_label' => $stMeta['label'],
                'status_tone' => $stMeta['tone'],
                'is_resolved' => $stMeta['is_resolved'],
                'created_date' => !empty($gr['created_at']) ? substr((string)$gr['created_at'], 0, 10) : '',
            ];
        }
    } catch (Throwable $e) {}
    try {
        $serviceStats['transcripts_issued'] = (int)$pdo->query("SELECT COUNT(*) FROM transcript_cert_numbers")->fetchColumn();
    } catch (Throwable $e) {}
    try {
        $sfRow = $pdo->query("SELECT COUNT(*) AS cnt, AVG(rating) AS avg_r FROM system_feedback")->fetch(PDO::FETCH_ASSOC);
        if ($sfRow) {
            $serviceStats['system_feedback_count'] = (int)($sfRow['cnt'] ?? 0);
            $serviceStats['system_feedback_avg'] = round((float)($sfRow['avg_r'] ?? 0), 2);
        }
    } catch (Throwable $e) {}
    try {
        $serviceStats['shirt_orders_count'] = (int)$pdo->query("SELECT COUNT(*) FROM shirt_orders WHERE status != 'cancelled'")->fetchColumn();
    } catch (Throwable $e) {}

    // 6. Recent Public News (for Campus Signage Slide)
    $latestNews = [];
    try {
        $serviceStats['news_count'] = (int)$pdo->query("SELECT COUNT(*) FROM news")->fetchColumn();
        $stmtN = $pdo->query("SELECT id, title, category, created_at FROM news ORDER BY CASE WHEN sort_order > 0 THEN sort_order ELSE 999999 END ASC, created_at DESC LIMIT 4");
        foreach (($stmtN ? $stmtN->fetchAll(PDO::FETCH_ASSOC) : []) as $n) {
            $latestNews[] = [
                'id' => (int)$n['id'],
                'title' => (string)$n['title'],
                'category' => (string)($n['category'] ?? 'ประชาสัมพันธ์'),
                'date' => !empty($n['created_at']) ? date('d/m/Y', strtotime((string)$n['created_at'])) : '',
            ];
        }
    } catch (Throwable $e) {}

    return [
        'generated_at' => date('Y-m-d H:i:s'),
        'year_filter' => $yearFilter,
        'available_years' => $availableYears,
        'overview' => [
            'total_students' => $totalStudents,
            'pdpa_accepted' => $pdpaAcceptedStudents,
            'pdpa_rate' => $totalStudents > 0 ? round(($pdpaAcceptedStudents / $totalStudents) * 100, 1) : 0.0,
            'total_activities' => $totalActivities,
            'open_activities_count' => $openActivitiesCount,
            'total_checkins' => $totalCheckins,
            'total_registrations' => $totalRegistrations,
            'external_checkins' => $externalCheckins,
            'avg_checkins_per_activity' => $totalActivities > 0 ? round($totalCheckins / $totalActivities, 1) : 0.0,
            'major_breakdown' => $majorBreakdown,
            'trend_activities' => $trendActivities,
        ],
        'evaluations' => [
            'total_evaluations' => $totalEvaluations,
            'overall_mean' => $overallMean,
            'overall_sd' => $overallSd,
            'overall_level' => digit_cast_satisfaction_level($overallMean),
            'project_reports_count' => $projectReportsCount,
            'top_activities' => $topActivities,
            'top_rated_activities' => $topRatedActivities,
        ],
        'eligibility' => digit_cast_collect_eligibility($pdo),
        'alumni' => $alumniStats,
        'services' => $serviceStats,
        'live_board' => [
            'open_activities' => $openActivitiesList,
            'recent_activities' => $recentActivitiesList ?? [],
            'focus_activity' => $focusActivity,
            'latest_news' => $latestNews,
        ],
    ];
}

/**
 * Fetch rich, strictly Zero-PII executive drill-down details for any clicked topic/card on cast.php.
 * Allowed topics: students, major, activities, activity, evaluations, alumni, internships,
 *                 employer_surveys, transcripts, grievances, feedback, news_list, news, security_pdpa
 */
function digit_cast_collect_detail(PDO $pdo, string $topic, string $key = '', string $yearFilter = ''): array {
    require_once __DIR__ . '/student_profile_helpers.php';

    $topic = strtolower(trim($topic));
    $key = trim($key);
    $adYearFilter = '';
    if (strlen($yearFilter) === 4 && ctype_digit($yearFilter)) {
        $yNum = (int)$yearFilter;
        $adYearFilter = (string)($yNum >= 2400 ? ($yNum - 543) : $yNum);
    }

    // 1. Students & Major Drill-Down (Zero-PII aggregate cohorts & majors)
    if ($topic === 'students' || $topic === 'major') {
        $targetMajor = ($topic === 'major') ? $key : '';
        $rows = [];
        try {
            $stmt = $pdo->query("
                SELECT student_id, major, program_type, nationality_type, status, pdpa_accepted
                FROM students
                WHERE is_deleted = 0
                  AND (faculty IS NULL OR faculty = '' OR faculty LIKE '%เทคโนโลยีดิจิทัล%')
                  AND student_id NOT LIKE 'EXT-%'
                  AND student_id NOT LIKE 'WALKIN-%'
            ");
            $rows = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
        } catch (Throwable $e) {}

        $total = 0;
        $pdpaOk = 0;
        $majorCounts = [];
        $cohortCounts = [];
        $programCounts = [];
        $natCounts = [];
        $matchedStudentIds = [];

        foreach ($rows as $r) {
            $rawMaj = trim((string)($r['major'] ?? ''));
            $canonMaj = ($rawMaj !== '' && $rawMaj !== 'ไม่ระบุ') ? normalize_student_major($rawMaj) : 'อื่นๆ/ไม่ระบุ';
            if ($canonMaj === '' || $canonMaj === 'บุคคลภายนอก' || $canonMaj === 'ต่างคณะ/บุคคลภายนอก') continue;

            if ($targetMajor !== '' && $canonMaj !== $targetMajor) continue;

            $total++;
            if (!empty($r['pdpa_accepted'])) $pdpaOk++;
            $majorCounts[$canonMaj] = ($majorCounts[$canonMaj] ?? 0) + 1;

            $sid = trim((string)($r['student_id'] ?? ''));
            if (preg_match('/^(\d{2})/', $sid, $m)) {
                $cohortLabel = 'รหัส ' . $m[1];
            } else {
                $cohortLabel = 'อื่นๆ';
            }
            $cohortCounts[$cohortLabel] = ($cohortCounts[$cohortLabel] ?? 0) + 1;

            $prog = trim((string)($r['program_type'] ?? ''));
            if ($prog === '') $prog = 'ภาคปกติ';
            $programCounts[$prog] = ($programCounts[$prog] ?? 0) + 1;

            $nat = trim((string)($r['nationality_type'] ?? ''));
            if ($nat === '' || strtolower($nat) === 'thai') $natLabel = 'นักศึกษาไทย';
            elseif (strtolower($nat) === 'foreign' || strtolower($nat) === 'international') $natLabel = 'นักศึกษาต่างชาติ';
            else $natLabel = $nat;
            $natCounts[$natLabel] = ($natCounts[$natLabel] ?? 0) + 1;

            if ($targetMajor !== '' && $sid !== '') {
                $matchedStudentIds[] = $sid;
            }
        }

        arsort($majorCounts);
        krsort($cohortCounts);
        arsort($programCounts);
        arsort($natCounts);

        $majorsList = [];
        foreach ($majorCounts as $label => $cnt) {
            $majorsList[] = [
                'major' => $label,
                'count' => $cnt,
                'percent' => $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0,
            ];
        }
        $cohortsList = [];
        foreach ($cohortCounts as $label => $cnt) {
            $cohortsList[] = [
                'cohort' => $label,
                'count' => $cnt,
                'percent' => $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0,
            ];
        }
        $programsList = [];
        foreach ($programCounts as $label => $cnt) {
            $programsList[] = [
                'program' => $label,
                'count' => $cnt,
                'percent' => $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0,
            ];
        }
        $natList = [];
        foreach ($natCounts as $label => $cnt) {
            $natList[] = [
                'label' => $label,
                'count' => $cnt,
                'percent' => $total > 0 ? round(($cnt / $total) * 100, 1) : 0.0,
            ];
        }

        // Top participated activities by this major (if specific major selected)
        $majorTopActivities = [];
        if ($targetMajor !== '' && !empty($matchedStudentIds)) {
            try {
                $placeholders = implode(',', array_fill(0, count($matchedStudentIds), '?'));
                $sql = "
                    SELECT a.id, a.title, a.date, COUNT(DISTINCT c.id) AS cnt
                    FROM checkins c
                    INNER JOIN activities a ON c.activity_id = a.id
                    WHERE a.is_deleted = 0 AND c.student_id IN ({$placeholders})
                    GROUP BY a.id
                    ORDER BY cnt DESC, a.date DESC
                    LIMIT 8
                ";
                $stmtM = $pdo->prepare($sql);
                $stmtM->execute($matchedStudentIds);
                foreach ($stmtM->fetchAll(PDO::FETCH_ASSOC) as $ma) {
                    $majorTopActivities[] = [
                        'id' => (int)$ma['id'],
                        'title' => (string)$ma['title'],
                        'date' => (string)($ma['date'] ?? ''),
                        'checkins' => (int)$ma['cnt'],
                    ];
                }
            } catch (Throwable $e) {}
        }

        return [
            'topic' => $topic,
            'title' => $targetMajor !== '' ? ('เจาะลึกสาขาวิชา: ' . $targetMajor) : 'เจาะลึกโครงสร้างนักศึกษา คณะเทคโนโลยีดิจิทัล',
            'subtitle' => $targetMajor !== '' ? 'สถิตินักศึกษาตามรุ่นรหัส ประเภทหลักสูตร และกิจกรรมที่เข้าร่วมมากที่สุด (ไม่แสดงข้อมูลส่วนบุคคล)' : 'สรุปจำนวนนักศึกษาแยกตามสาขาวิชา รุ่นรหัส และประเภทหลักสูตร (Zero-PII)',
            'summary' => [
                'total' => $total,
                'pdpa_accepted' => $pdpaOk,
                'pdpa_rate' => $total > 0 ? round(($pdpaOk / $total) * 100, 1) : 0.0,
                'major_count' => count($majorsList),
                'cohort_count' => count($cohortsList),
            ],
            'target_major' => $targetMajor,
            'majors' => $majorsList,
            'cohorts' => $cohortsList,
            'programs' => $programsList,
            'nationalities' => $natList,
            'top_activities' => $majorTopActivities,
        ];
    }

    // 2. All Activities Directory (with optional filter key: open | external | reports)
    if ($topic === 'activities') {
        $actWhere = "a.is_deleted = 0";
        $params = [];
        if ($adYearFilter !== '') {
            $actWhere .= " AND YEAR(a.date) = ?";
            $params[] = (int)$adYearFilter;
        }
        if ($key === 'open') {
            $actWhere .= " AND a.status = 'open' AND (a.is_history = 0 OR a.is_history IS NULL)";
        } elseif ($key === 'external') {
            $actWhere .= " AND COALESCE(a.allow_external, 0) = 1";
        } elseif ($key === 'reports') {
            $actWhere .= " AND EXISTS (SELECT 1 FROM project_operational_reports pr WHERE pr.activity_id = a.id)";
        }

        $items = [];
        $sumCheckins = 0;
        $sumRegs = 0;
        $openCnt = 0;
        $extAllowedCnt = 0;
        $reportCnt = 0;

        try {
            $stmt = $pdo->prepare("
                SELECT a.id, a.title, a.date, a.end_date, a.location, a.status, a.hours, a.points,
                       a.reg_enabled, a.eval_enabled, a.max_participants,
                       COALESCE(a.allow_external, 0) AS allow_external,
                       (SELECT COUNT(*) FROM checkins c WHERE c.activity_id = a.id) AS checkin_count,
                       (SELECT COUNT(*) FROM registrations r WHERE r.activity_id = a.id) AS reg_count,
                       (SELECT COUNT(DISTINCT e.id) FROM evaluations e WHERE e.activity_id = a.id) AS eval_count,
                       (SELECT ROUND(AVG(ea.score), 2)
                        FROM evaluations e2
                        INNER JOIN evaluation_answers ea ON e2.id = ea.evaluation_id
                        WHERE e2.activity_id = a.id) AS mean_score,
                       (SELECT COUNT(*) FROM project_operational_reports pr WHERE pr.activity_id = a.id) AS has_report
                FROM activities a
                WHERE {$actWhere}
                ORDER BY CASE WHEN a.status = 'open' THEN 0 ELSE 1 END ASC, a.date DESC, a.id DESC
                LIMIT 100
            ");
            $stmt->execute($params);
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $r) {
                $chk = (int)$r['checkin_count'];
                $reg = (int)$r['reg_count'];
                $mean = $r['mean_score'] !== null ? (float)$r['mean_score'] : 0.0;
                $sumCheckins += $chk;
                $sumRegs += $reg;
                if (($r['status'] ?? '') === 'open') $openCnt++;
                if ((int)$r['allow_external'] === 1) $extAllowedCnt++;
                if ((int)$r['has_report'] > 0) $reportCnt++;

                $items[] = [
                    'id' => (int)$r['id'],
                    'title' => (string)$r['title'],
                    'date' => (string)($r['date'] ?? ''),
                    'end_date' => (string)($r['end_date'] ?? ''),
                    'location' => (string)($r['location'] ?? ''),
                    'status' => (string)($r['status'] ?? 'closed'),
                    'hours' => (float)($r['hours'] ?? 0),
                    'allow_external' => (int)$r['allow_external'],
                    'max_participants' => $r['max_participants'] !== null ? (int)$r['max_participants'] : null,
                    'checkins' => $chk,
                    'registrations' => $reg,
                    'eval_count' => (int)$r['eval_count'],
                    'mean_score' => $mean,
                    'level' => digit_cast_satisfaction_level($mean),
                    'has_report' => ((int)$r['has_report']) > 0,
                ];
            }
        } catch (Throwable $e) {}

        $titleMap = [
            'open' => 'รายการกิจกรรมที่กำลังเปิดรับสมัคร / ดำเนินการ',
            'external' => 'กิจกรรมที่เปิดรับบุคคลภายนอกและต่างคณะ',
            'reports' => 'โครงการที่มีรายงานผลการดำเนินงานในระบบ',
        ];

        return [
            'topic' => 'activities',
            'filter' => $key,
            'title' => $titleMap[$key] ?? 'รายการโครงการและกิจกรรมทั้งหมด',
            'subtitle' => 'คลิกที่ชื่อกิจกรรมใดก็ได้เพื่อดูรายละเอียดเชิงลึก ผลประเมินแยกข้อ และคิวอาร์โค้ดเช็กชื่อ',
            'summary' => [
                'total' => count($items),
                'open' => $openCnt,
                'checkins' => $sumCheckins,
                'registrations' => $sumRegs,
                'external_allowed' => $extAllowedCnt,
                'reports' => $reportCnt,
            ],
            'items' => $items,
        ];
    }

    // 3. Single Activity Deep Executive Detail (with Question Mean/SD, Major Breakdown, Report KPI, QR)
    if ($topic === 'activity') {
        $actId = (int)$key;
        if ($actId <= 0) {
            return ['topic' => 'activity', 'error' => 'ไม่พบรหัสกิจกรรม'];
        }
        $act = null;
        try {
            $stmt = $pdo->prepare("
                SELECT id, title, date, end_date, location, hours, points, status,
                       reg_enabled, eval_enabled, max_participants, open_time, close_time,
                       target_majors, remark, `desc`, COALESCE(allow_external, 0) AS allow_external
                FROM activities
                WHERE id = ? AND is_deleted = 0
                LIMIT 1
            ");
            $stmt->execute([$actId]);
            $act = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {}

        if (!$act) {
            return ['topic' => 'activity', 'error' => 'ไม่พบข้อมูลกิจกรรมนี้'];
        }

        // Check-ins breakdown (internal vs external + by major)
        $checkinTotal = 0;
        $internalCheckins = 0;
        $externalCheckins = 0;
        $regCount = 0;
        $majorMap = [];

        try {
            $stmtReg = $pdo->prepare("SELECT COUNT(*) FROM registrations WHERE activity_id = ?");
            $stmtReg->execute([$actId]);
            $regCount = (int)$stmtReg->fetchColumn();

            $stmtChk = $pdo->prepare("
                SELECT c.student_id, s.major, s.faculty
                FROM checkins c
                LEFT JOIN students s ON c.student_id = s.student_id
                WHERE c.activity_id = ?
            ");
            $stmtChk->execute([$actId]);
            foreach ($stmtChk->fetchAll(PDO::FETCH_ASSOC) as $c) {
                $checkinTotal++;
                $sid = (string)($c['student_id'] ?? '');
                $fac = trim((string)($c['faculty'] ?? ''));
                $isExt = str_starts_with($sid, 'EXT-') || str_starts_with($sid, 'WALKIN-')
                    || ($fac !== '' && mb_stripos($fac, 'เทคโนโลยีดิจิทัล', 0, 'UTF-8') === false);
                if ($isExt) {
                    $externalCheckins++;
                    $majLabel = 'ต่างคณะ / บุคคลภายนอก';
                } else {
                    $internalCheckins++;
                    $rawMaj = trim((string)($c['major'] ?? ''));
                    $majLabel = ($rawMaj !== '' && $rawMaj !== 'ไม่ระบุ') ? normalize_student_major($rawMaj) : 'ไม่ระบุสาขา';
                }
                $majorMap[$majLabel] = ($majorMap[$majLabel] ?? 0) + 1;
            }
            arsort($majorMap);
        } catch (Throwable $e) {}

        $majorBreakdown = [];
        foreach (array_slice($majorMap, 0, 8, true) as $mLabel => $cnt) {
            $majorBreakdown[] = [
                'major' => $mLabel,
                'count' => $cnt,
                'percent' => $checkinTotal > 0 ? round(($cnt / $checkinTotal) * 100, 1) : 0.0,
            ];
        }

        // Evaluation summary + question breakdown
        $evalRespondents = 0;
        $evalMean = 0.0;
        $evalSd = 0.0;
        $questions = [];
        try {
            $stmtEv = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) AS resp, AVG(ea.score) AS mean_s, STDDEV_POP(ea.score) AS sd_s
                FROM evaluations e
                LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
                WHERE e.activity_id = ?
            ");
            $stmtEv->execute([$actId]);
            if ($er = $stmtEv->fetch(PDO::FETCH_ASSOC)) {
                $evalRespondents = (int)($er['resp'] ?? 0);
                $evalMean = round((float)($er['mean_s'] ?? 0), 2);
                $evalSd = round((float)($er['sd_s'] ?? 0), 2);
            }

            $stmtQ = $pdo->prepare("
                SELECT q.category, q.question_text,
                       COUNT(ea.id) AS ans_cnt,
                       ROUND(AVG(ea.score), 2) AS mean_s,
                       ROUND(STDDEV_POP(ea.score), 2) AS sd_s
                FROM evaluation_questions q
                LEFT JOIN evaluation_answers ea ON q.id = ea.question_id
                WHERE q.activity_id = ?
                GROUP BY q.id
                ORDER BY q.order_num ASC, q.id ASC
                LIMIT 20
            ");
            $stmtQ->execute([$actId]);
            foreach ($stmtQ->fetchAll(PDO::FETCH_ASSOC) as $qr) {
                $ms = (float)($qr['mean_s'] ?? 0);
                $questions[] = [
                    'category' => (string)($qr['category'] ?? 'ประเมินความพึงพอใจ'),
                    'question' => (string)($qr['question_text'] ?? ''),
                    'count' => (int)($qr['ans_cnt'] ?? 0),
                    'mean' => $ms,
                    'sd' => (float)($qr['sd_s'] ?? 0),
                    'level' => digit_cast_satisfaction_level($ms),
                ];
            }
        } catch (Throwable $e) {}

        // Operational Report (Zero-PII KPI & Budget summary only)
        $reportSummary = null;
        try {
            $stmtRep = $pdo->prepare("
                SELECT fiscal_year, kpi_target_attendees, kpi_actual_attendees,
                       kpi_target_satisfaction, kpi_actual_satisfaction,
                       budget_allocated, budget_spent, updated_at
                FROM project_operational_reports
                WHERE activity_id = ?
                ORDER BY id DESC
                LIMIT 1
            ");
            $stmtRep->execute([$actId]);
            if ($rep = $stmtRep->fetch(PDO::FETCH_ASSOC)) {
                $reportSummary = [
                    'fiscal_year' => (string)($rep['fiscal_year'] ?? ''),
                    'kpi_target_attendees' => $rep['kpi_target_attendees'] !== null ? (int)$rep['kpi_target_attendees'] : null,
                    'kpi_actual_attendees' => $rep['kpi_actual_attendees'] !== null ? (int)$rep['kpi_actual_attendees'] : null,
                    'kpi_target_satisfaction' => $rep['kpi_target_satisfaction'] !== null ? (float)$rep['kpi_target_satisfaction'] : null,
                    'kpi_actual_satisfaction' => $rep['kpi_actual_satisfaction'] !== null ? (float)$rep['kpi_actual_satisfaction'] : null,
                    'budget_allocated' => $rep['budget_allocated'] !== null ? (float)$rep['budget_allocated'] : null,
                    'budget_spent' => $rep['budget_spent'] !== null ? (float)$rep['budget_spent'] : null,
                ];
            }
        } catch (Throwable $e) {}

        return [
            'topic' => 'activity',
            'title' => (string)$act['title'],
            'subtitle' => 'รายละเอียดโครงการ สถิติผู้เข้าร่วมแยกสาขา และผลการประเมินความพึงพอใจ',
            'activity' => [
                'id' => (int)$act['id'],
                'title' => (string)$act['title'],
                'date' => (string)($act['date'] ?? ''),
                'end_date' => (string)($act['end_date'] ?? ''),
                'location' => (string)($act['location'] ?? ''),
                'hours' => (float)($act['hours'] ?? 0),
                'points' => (float)($act['points'] ?? 0),
                'status' => (string)($act['status'] ?? ''),
                'open_time' => (string)($act['open_time'] ?? ''),
                'close_time' => (string)($act['close_time'] ?? ''),
                'allow_external' => (int)($act['allow_external'] ?? 0),
                'reg_enabled' => (int)($act['reg_enabled'] ?? 0),
                'max_participants' => $act['max_participants'] !== null ? (int)$act['max_participants'] : null,
                'target_majors' => (string)($act['target_majors'] ?? ''),
                'remark' => (string)($act['remark'] ?? ''),
                'description' => mb_substr(trim(strip_tags((string)($act['desc'] ?? ''))), 0, 500, 'UTF-8'),
            ],
            'participation' => [
                'checkins' => $checkinTotal,
                'internal' => $internalCheckins,
                'external' => $externalCheckins,
                'registrations' => $regCount,
                'majors' => $majorBreakdown,
            ],
            'evaluation' => [
                'respondents' => $evalRespondents,
                'mean' => $evalMean,
                'sd' => $evalSd,
                'level' => digit_cast_satisfaction_level($evalMean),
                'questions' => $questions,
            ],
            'report' => $reportSummary,
        ];
    }

    // 4. Evaluations & Satisfaction Analytics
    if ($topic === 'evaluations') {
        $whereYr = "a.is_deleted = 0";
        $params = [];
        if ($adYearFilter !== '') {
            $whereYr .= " AND YEAR(a.date) = ?";
            $params[] = (int)$adYearFilter;
        }

        $totalEval = 0;
        $totalAnswers = 0;
        $overallMean = 0.0;
        $overallSd = 0.0;
        $scoreDist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        $ranked = [];
        $reportsSummary = ['count' => 0, 'budget_allocated' => 0.0, 'budget_spent' => 0.0];

        try {
            $stmt = $pdo->prepare("
                SELECT COUNT(DISTINCT e.id) AS eval_cnt, COUNT(ea.id) AS ans_cnt,
                       AVG(ea.score) AS avg_s, STDDEV_POP(ea.score) AS sd_s
                FROM evaluations e
                INNER JOIN activities a ON e.activity_id = a.id
                LEFT JOIN evaluation_answers ea ON e.id = ea.evaluation_id
                WHERE {$whereYr}
            ");
            $stmt->execute($params);
            if ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                $totalEval = (int)($row['eval_cnt'] ?? 0);
                $totalAnswers = (int)($row['ans_cnt'] ?? 0);
                $overallMean = round((float)($row['avg_s'] ?? 0), 2);
                $overallSd = round((float)($row['sd_s'] ?? 0), 2);
            }

            $stmtDist = $pdo->prepare("
                SELECT ROUND(ea.score) AS s, COUNT(*) AS cnt
                FROM evaluation_answers ea
                INNER JOIN evaluations e ON ea.evaluation_id = e.id
                INNER JOIN activities a ON e.activity_id = a.id
                WHERE {$whereYr} AND ea.score BETWEEN 1 AND 5
                GROUP BY ROUND(ea.score)
            ");
            $stmtDist->execute($params);
            foreach ($stmtDist->fetchAll(PDO::FETCH_ASSOC) as $dr) {
                $sc = (int)$dr['s'];
                if (isset($scoreDist[$sc])) $scoreDist[$sc] = (int)$dr['cnt'];
            }

            $stmtRank = $pdo->prepare("
                SELECT a.id, a.title, a.date,
                       COUNT(DISTINCT e.id) AS respondents,
                       ROUND(AVG(ea.score), 2) AS mean_s,
                       ROUND(STDDEV_POP(ea.score), 2) AS sd_s
                FROM activities a
                INNER JOIN evaluations e ON a.id = e.activity_id
                INNER JOIN evaluation_answers ea ON e.id = ea.evaluation_id
                WHERE {$whereYr}
                GROUP BY a.id
                ORDER BY mean_s DESC, respondents DESC
                LIMIT 50
            ");
            $stmtRank->execute($params);
            foreach ($stmtRank->fetchAll(PDO::FETCH_ASSOC) as $rk) {
                $ms = (float)$rk['mean_s'];
                $ranked[] = [
                    'id' => (int)$rk['id'],
                    'title' => (string)$rk['title'],
                    'date' => (string)($rk['date'] ?? ''),
                    'respondents' => (int)$rk['respondents'],
                    'mean' => $ms,
                    'sd' => (float)($rk['sd_s'] ?? 0),
                    'level' => digit_cast_satisfaction_level($ms),
                ];
            }

            $repRow = $pdo->query("SELECT COUNT(*) AS cnt, COALESCE(SUM(budget_allocated),0) AS alloc, COALESCE(SUM(budget_spent),0) AS spent FROM project_operational_reports")->fetch(PDO::FETCH_ASSOC);
            if ($repRow) {
                $reportsSummary = [
                    'count' => (int)$repRow['cnt'],
                    'budget_allocated' => round((float)$repRow['alloc'], 2),
                    'budget_spent' => round((float)$repRow['spent'], 2),
                ];
            }
        } catch (Throwable $e) {}

        $distRows = [];
        $distLabels = [5 => 'มากที่สุด (5)', 4 => 'มาก (4)', 3 => 'ปานกลาง (3)', 2 => 'น้อย (2)', 1 => 'น้อยที่สุด (1)'];
        $distTotal = max(1, array_sum($scoreDist));
        foreach ([5, 4, 3, 2, 1] as $sc) {
            $distRows[] = [
                'score' => $sc,
                'label' => $distLabels[$sc],
                'count' => $scoreDist[$sc],
                'percent' => round(($scoreDist[$sc] / $distTotal) * 100, 1),
            ];
        }

        return [
            'topic' => 'evaluations',
            'title' => 'วิเคราะห์ผลประเมินความพึงพอใจโครงการภาพรวม',
            'subtitle' => 'สัดส่วนระดับคะแนนทุกข้อคำถาม และอันดับผลประเมินรายกิจกรรม (คลิกที่กิจกรรมเพื่อดูคะแนนรายข้อ)',
            'summary' => [
                'total_evaluations' => $totalEval,
                'total_answers' => $totalAnswers,
                'overall_mean' => $overallMean,
                'overall_sd' => $overallSd,
                'overall_level' => digit_cast_satisfaction_level($overallMean),
            ],
            'distribution' => $distRows,
            'ranked_activities' => $ranked,
            'reports_summary' => $reportsSummary,
        ];
    }

    // 5. Alumni & Skills Drill-Down (Zero-PII)
    if ($topic === 'alumni') {
        $filterSkill = '';
        $filterStatus = '';
        if (str_starts_with($key, 'skill:')) {
            $filterSkill = trim(substr($key, 6));
        } elseif (in_array($key, ['employed', 'business', 'freelance', 'studying', 'looking'], true)) {
            $filterStatus = $key;
        }

        $alRows = [];
        try {
            $alRows = $pdo->query("
                SELECT major, grad_year, work_status, work_province, work_mode, salary_range,
                       skills, can_mentor, can_speaker, has_job_vacancy
                FROM alumni
                WHERE (is_deleted = 0 OR is_deleted IS NULL)
            ")->fetchAll(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {}

        $total = 0;
        $working = 0;
        $mentors = 0;
        $speakers = 0;
        $vacancies = 0;
        $statusCounts = ['employed' => 0, 'business' => 0, 'freelance' => 0, 'studying' => 0, 'looking' => 0];
        $byYear = [];
        $byMajor = [];
        $byProvince = [];
        $byWorkMode = [];
        $skillMap = [];

        foreach ($alRows as $al) {
            $ws = array_map('trim', explode(',', (string)($al['work_status'] ?? '')));
            $skillsArr = array_values(array_filter(array_map('trim', explode(',', (string)($al['skills'] ?? '')))));

            if ($filterStatus !== '' && !in_array($filterStatus, $ws, true)) continue;
            if ($filterSkill !== '' && !in_array($filterSkill, $skillsArr, true)) continue;

            $total++;
            $worked = false;
            foreach (['employed', 'business', 'freelance', 'studying', 'looking'] as $st) {
                if (in_array($st, $ws, true)) {
                    $statusCounts[$st]++;
                    if (in_array($st, ['employed', 'business', 'freelance'], true)) $worked = true;
                }
            }
            if ($worked) $working++;
            if (!empty($al['can_mentor'])) $mentors++;
            if (!empty($al['can_speaker'])) $speakers++;
            if (!empty($al['has_job_vacancy'])) $vacancies++;

            $gy = trim((string)($al['grad_year'] ?? ''));
            $gyLabel = $gy !== '' ? ('รุ่นปี ' . $gy) : 'ไม่ระบุรุ่น';
            $byYear[$gyLabel] = ($byYear[$gyLabel] ?? 0) + 1;

            $mj = trim((string)($al['major'] ?? ''));
            $mjLabel = $mj !== '' ? normalize_student_major($mj) : 'ไม่ระบุสาขา';
            $byMajor[$mjLabel] = ($byMajor[$mjLabel] ?? 0) + 1;

            $pv = trim((string)($al['work_province'] ?? ''));
            if ($pv !== '') $byProvince[$pv] = ($byProvince[$pv] ?? 0) + 1;

            $wm = trim((string)($al['work_mode'] ?? ''));
            if ($wm !== '') $byWorkMode[$wm] = ($byWorkMode[$wm] ?? 0) + 1;

            foreach ($skillsArr as $sk) {
                $skillMap[$sk] = ($skillMap[$sk] ?? 0) + 1;
            }
        }

        krsort($byYear);
        arsort($byMajor);
        arsort($byProvince);
        arsort($skillMap);

        $statusLabelMap = [
            'employed' => 'พนักงานประจำ / ข้าราชการ',
            'business' => 'เจ้าของกิจการ / ผู้ประกอบการ',
            'freelance' => 'อาชีพอิสระ / Freelance',
            'studying' => 'กำลังศึกษาต่อระดับสูง',
            'looking' => 'กำลังหางาน / รอสัมภาษณ์',
        ];
        $title = 'เจาะลึกเครือข่ายศิษย์เก่าและภาวะการมีงานทำ';
        if ($filterSkill !== '') $title = 'ศิษย์เก่าที่มีทักษะ: ' . $filterSkill;
        elseif ($filterStatus !== '') $title = 'ศิษย์เก่ากลุ่ม: ' . ($statusLabelMap[$filterStatus] ?? $filterStatus);

        return [
            'topic' => 'alumni',
            'title' => $title,
            'subtitle' => 'ข้อมูลสถิติภาพรวมศิษย์เก่าแยกตามรุ่น สาขา จังหวัด และทักษะดิจิทัล (Zero-PII)',
            'summary' => [
                'total' => $total,
                'employment_rate' => $total > 0 ? round(($working / $total) * 100, 1) : 0.0,
                'mentors' => $mentors,
                'speakers' => $speakers,
                'vacancies' => $vacancies,
            ],
            'statuses' => array_map(static fn($k, $v) => [
                'key' => $k,
                'label' => $statusLabelMap[$k],
                'count' => $v,
                'percent' => $total > 0 ? round(($v / $total) * 100, 1) : 0.0,
            ], array_keys($statusCounts), array_values($statusCounts)),
            'by_year' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byYear), array_values($byYear)),
            'by_major' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byMajor), array_values($byMajor)),
            'by_province' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys(array_slice($byProvince, 0, 10, true)), array_values(array_slice($byProvince, 0, 10, true))),
            'skills' => array_map(static fn($k, $v) => ['skill' => $k, 'count' => $v], array_keys(array_slice($skillMap, 0, 20, true)), array_values(array_slice($skillMap, 0, 20, true))),
        ];
    }

    // 6. Internship Places & Active Jobs (Zero-PII — strictly organizational info only)
    if ($topic === 'internships') {
        $places = [];
        $jobs = [];
        $byProvince = [];
        $byType = [];
        $mouCount = 0;
        $totalSlots = 0;

        try {
            $stmt = $pdo->query("
                SELECT id, company_name, business_type, province, internship_type, major,
                       student_count, has_mou, academic_year, status
                FROM internship_places
                ORDER BY has_mou DESC, student_count DESC, company_name ASC
                LIMIT 100
            ");
            foreach (($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : []) as $p) {
                $sc = (int)($p['student_count'] ?? 0);
                $mou = !empty($p['has_mou']);
                if ($mou) $mouCount++;
                $totalSlots += $sc;

                $pv = trim((string)($p['province'] ?? '')) ?: 'ไม่ระบุจังหวัด';
                $byProvince[$pv] = ($byProvince[$pv] ?? 0) + 1;

                $bt = trim((string)($p['business_type'] ?? '')) ?: 'ทั่วไป';
                $byType[$bt] = ($byType[$bt] ?? 0) + 1;

                $places[] = [
                    'company_name' => (string)($p['company_name'] ?? ''),
                    'business_type' => $bt,
                    'province' => $pv,
                    'internship_type' => (string)($p['internship_type'] ?? ''),
                    'major' => (string)($p['major'] ?? ''),
                    'student_count' => $sc,
                    'has_mou' => $mou,
                    'academic_year' => (string)($p['academic_year'] ?? ''),
                ];
            }
            arsort($byProvince);
            arsort($byType);
        } catch (Throwable $e) {}

        try {
            $stmtJ = $pdo->query("
                SELECT id, company_name, title, job_type, work_location, is_remote,
                       salary_display, positions_available, application_deadline
                FROM jobs
                WHERE status IN ('approved', 'open', 'active')
                ORDER BY created_at DESC
                LIMIT 30
            ");
            foreach (($stmtJ ? $stmtJ->fetchAll(PDO::FETCH_ASSOC) : []) as $j) {
                $jobs[] = [
                    'company_name' => (string)($j['company_name'] ?? ''),
                    'title' => (string)($j['title'] ?? ''),
                    'job_type' => (string)($j['job_type'] ?? ''),
                    'work_location' => (string)($j['work_location'] ?? ''),
                    'is_remote' => !empty($j['is_remote']),
                    'salary_display' => (string)($j['salary_display'] ?? ''),
                    'positions_available' => (int)($j['positions_available'] ?? 1),
                    'deadline' => (string)($j['application_deadline'] ?? ''),
                ];
            }
        } catch (Throwable $e) {}

        return [
            'topic' => 'internships',
            'title' => 'เครือข่ายสถานประกอบการ แหล่งฝึกประสบการณ์ และตำแหน่งงาน',
            'subtitle' => 'รายชื่อหน่วยงานพันธมิตร แยกตามจังหวัด ประเภทธุรกิจ และสถานะความร่วมมือ MOU',
            'summary' => [
                'total_places' => count($places),
                'mou_count' => $mouCount,
                'total_student_slots' => $totalSlots,
                'active_jobs' => count($jobs),
            ],
            'by_province' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys(array_slice($byProvince, 0, 8, true)), array_values(array_slice($byProvince, 0, 8, true))),
            'by_type' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys(array_slice($byType, 0, 6, true)), array_values(array_slice($byType, 0, 6, true))),
            'places' => $places,
            'jobs' => $jobs,
        ];
    }

    // 7. Employer Satisfaction Surveys (Strictly Anonymized Aggregate)
    if ($topic === 'employer_surveys') {
        $total = 0;
        $mean = 0.0;
        $hireAgain = 0;
        $coopInterest = 0;
        $byProvince = [];
        $byMajor = [];

        try {
            $rows = $pdo->query("
                SELECT alumni_major, company_province, overall_score, willing_to_hire_again, coop_interest
                FROM employer_surveys
            ")->fetchAll(PDO::FETCH_ASSOC);
            $total = count($rows);
            foreach ($rows as $r) {
                if (!empty($r['willing_to_hire_again']) && strtolower((string)$r['willing_to_hire_again']) !== 'no' && (string)$r['willing_to_hire_again'] !== '0') {
                    $hireAgain++;
                }
                if (!empty($r['coop_interest']) && strtolower((string)$r['coop_interest']) !== 'no' && (string)$r['coop_interest'] !== '0') {
                    $coopInterest++;
                }
                $pv = trim((string)($r['company_province'] ?? '')) ?: 'ไม่ระบุจังหวัด';
                $byProvince[$pv] = ($byProvince[$pv] ?? 0) + 1;
                $mj = trim((string)($r['alumni_major'] ?? '')) ?: 'ไม่ระบุสาขา';
                $byMajor[$mj] = ($byMajor[$mj] ?? 0) + 1;
            }
            $avgScore = $pdo->query("SELECT AVG(score) FROM employer_survey_answers")->fetchColumn();
            $mean = round((float)$avgScore, 2);
            arsort($byProvince);
            arsort($byMajor);
        } catch (Throwable $e) {}

        return [
            'topic' => 'employer_surveys',
            'title' => 'ผลสำรวจความพึงพอใจผู้ใช้บัณฑิต (สถานประกอบการ)',
            'subtitle' => 'สรุปภาพรวมความพึงพอใจของนายจ้างและความสนใจร่วมรับนักศึกษาสหกิจศึกษา (Zero-PII)',
            'summary' => [
                'total_surveys' => $total,
                'overall_mean' => $mean,
                'overall_level' => digit_cast_satisfaction_level($mean),
                'hire_again_rate' => $total > 0 ? round(($hireAgain / $total) * 100, 1) : 0.0,
                'coop_interest_rate' => $total > 0 ? round(($coopInterest / $total) * 100, 1) : 0.0,
            ],
            'by_province' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byProvince), array_values($byProvince)),
            'by_major' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byMajor), array_values($byMajor)),
        ];
    }

    // 8. Activity Transcript PDF Issuance Stats (Zero-PII)
    if ($topic === 'transcripts') {
        $total = 0;
        $avgActivities = 0.0;
        $byYear = [];
        $byMajor = [];
        $byRole = [];
        try {
            $rows = $pdo->query("
                SELECT buddhist_year, major, total_activities, issued_by_role
                FROM transcript_cert_numbers
            ")->fetchAll(PDO::FETCH_ASSOC);
            $total = count($rows);
            $sumAct = 0;
            foreach ($rows as $r) {
                $sumAct += (int)($r['total_activities'] ?? 0);
                $by = trim((string)($r['buddhist_year'] ?? '')) ?: 'ไม่ระบุ';
                $byYear['พ.ศ. ' . $by] = ($byYear['พ.ศ. ' . $by] ?? 0) + 1;
                $mj = trim((string)($r['major'] ?? ''));
                $mjLabel = $mj !== '' ? normalize_student_major($mj) : 'ไม่ระบุสาขา';
                $byMajor[$mjLabel] = ($byMajor[$mjLabel] ?? 0) + 1;
                $rl = trim((string)($r['issued_by_role'] ?? '')) ?: 'student';
                $rlLabel = $rl === 'admin' ? 'ออกโดยเจ้าหน้าที่/แอดมิน' : 'นักศึกษากดออกด้วยตนเอง';
                $byRole[$rlLabel] = ($byRole[$rlLabel] ?? 0) + 1;
            }
            $avgActivities = $total > 0 ? round($sumAct / $total, 1) : 0.0;
            krsort($byYear);
            arsort($byMajor);
        } catch (Throwable $e) {}

        return [
            'topic' => 'transcripts',
            'title' => 'สถิติการออกหนังสือรับรองกิจกรรม (Activity Transcript PDF)',
            'subtitle' => 'ระบบออกเลขทะเบียนคุมอัตโนมัติพร้อมตรวจสอบความถูกต้องด้วย Hash (เอกสารมีอายุ 90 วัน)',
            'summary' => [
                'total_issued' => $total,
                'avg_activities' => $avgActivities,
                'validity_days' => 90,
            ],
            'by_year' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byYear), array_values($byYear)),
            'by_major' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byMajor), array_values($byMajor)),
            'by_role' => array_map(static fn($k, $v) => ['label' => $k, 'count' => $v], array_keys($byRole), array_values($byRole)),
        ];
    }

    // 9. Student Voice & Grievances (Anonymized Subject & Live Status — Zero Complainant PII)
    if ($topic === 'grievances') {
        $filterKey = trim($key);
        $filterCategory = '';
        $filterMode = '';
        if ($filterKey === 'pending' || $filterKey === 'resolved') {
            $filterMode = $filterKey;
        } elseif (strpos($filterKey, 'cat:') === 0) {
            $filterCategory = trim(substr($filterKey, 4));
        }

        $total = 0;
        $resolved = 0;
        $pending = 0;
        $avgRating = 0.0;
        $byCategoryMap = [];
        $byStatusMap = [];
        $items = [];
        try {
            $rows = $pdo->query("
                SELECT category, subject, priority, status, resolution_note,
                       student_rating, is_acknowledged, dispute_count, created_at, resolved_at
                FROM student_grievances
                ORDER BY CASE WHEN status IN ('resolved', 'closed', 'completed') THEN 1 ELSE 0 END ASC,
                         FIELD(priority, 'critical', 'urgent', 'normal') ASC,
                         created_at DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            $total = count($rows);
            $rSum = 0.0;
            $rCnt = 0;
            $caseSeq = 0;

            foreach ($rows as $r) {
                $stKey = strtolower(trim((string)($r['status'] ?? 'submitted')));
                $stMeta = digit_cast_grievance_status_meta($stKey);
                if ($stMeta['is_resolved']) {
                    $resolved++;
                } else {
                    $pending++;
                }
                $byStatusMap[$stKey] = ($byStatusMap[$stKey] ?? 0) + 1;

                $catKey = trim((string)($r['category'] ?? '')) ?: 'general_feedback';
                $catLabel = digit_cast_grievance_category_label($catKey);
                $byCategoryMap[$catKey] = ($byCategoryMap[$catKey] ?? 0) + 1;

                if ($r['student_rating'] !== null && (float)$r['student_rating'] > 0) {
                    $rSum += (float)$r['student_rating'];
                    $rCnt++;
                }

                // Apply optional filter for displayed list while preserving overall totals
                if ($filterMode === 'pending' && $stMeta['is_resolved']) {
                    continue;
                }
                if ($filterMode === 'resolved' && !$stMeta['is_resolved']) {
                    continue;
                }
                if ($filterCategory !== '' && $catKey !== $filterCategory) {
                    continue;
                }

                if (count($items) >= 120) {
                    continue;
                }

                $caseSeq++;
                $prioKey = strtolower(trim((string)($r['priority'] ?? 'normal')));
                $prioMeta = digit_cast_grievance_priority_meta($prioKey);

                $items[] = [
                    'case_no' => $caseSeq,
                    'subject' => digit_cast_grievance_clean_excerpt((string)($r['subject'] ?? ''), 140) ?: 'ข้อเสนอแนะ / เรื่องร้องเรียน',
                    'category' => $catKey,
                    'category_label' => $catLabel,
                    'priority' => $prioKey,
                    'priority_label' => $prioMeta['label'],
                    'priority_tone' => $prioMeta['tone'],
                    'status' => $stKey,
                    'status_label' => $stMeta['label'],
                    'status_tone' => $stMeta['tone'],
                    'is_resolved' => $stMeta['is_resolved'],
                    'resolution_summary' => digit_cast_grievance_clean_excerpt((string)($r['resolution_note'] ?? ''), 160),
                    'is_acknowledged' => !empty($r['is_acknowledged']),
                    'dispute_count' => (int)($r['dispute_count'] ?? 0),
                    'created_date' => !empty($r['created_at']) ? substr((string)$r['created_at'], 0, 10) : '',
                    'resolved_date' => !empty($r['resolved_at']) ? substr((string)$r['resolved_at'], 0, 10) : '',
                ];
            }

            $avgRating = $rCnt > 0 ? round($rSum / $rCnt, 2) : 0.0;
            arsort($byCategoryMap);
        } catch (Throwable $e) {}

        $byCategory = [];
        foreach ($byCategoryMap as $ck => $cnt) {
            $byCategory[] = [
                'key' => $ck,
                'label' => digit_cast_grievance_category_label($ck),
                'count' => $cnt,
            ];
        }

        $statusOrder = ['submitted', 'under_review', 'investigating', 'resolved', 'closed', 'completed'];
        $byStatus = [];
        foreach ($statusOrder as $sk) {
            if (!isset($byStatusMap[$sk])) continue;
            $sm = digit_cast_grievance_status_meta($sk);
            $byStatus[] = [
                'key' => $sk,
                'label' => $sm['label'],
                'tone' => $sm['tone'],
                'is_resolved' => $sm['is_resolved'],
                'count' => $byStatusMap[$sk],
            ];
            unset($byStatusMap[$sk]);
        }
        foreach ($byStatusMap as $sk => $cnt) {
            $sm = digit_cast_grievance_status_meta($sk);
            $byStatus[] = [
                'key' => $sk,
                'label' => $sm['label'],
                'tone' => $sm['tone'],
                'is_resolved' => $sm['is_resolved'],
                'count' => $cnt,
            ];
        }

        return [
            'topic' => 'grievances',
            'title' => 'รายการรับฟังเสียงและข้อร้องเรียนนักศึกษา',
            'subtitle' => 'แสดงรายการหัวข้อเรื่องร้องเรียน หมวดหมู่ และสถานะการดำเนินการล่าสุด (ปกปิดตัวตนผู้แจ้งตาม PDPA)',
            'filter' => $filterKey,
            'filter_category_label' => $filterCategory !== '' ? digit_cast_grievance_category_label($filterCategory) : '',
            'summary' => [
                'total' => $total,
                'resolved' => $resolved,
                'pending' => $pending,
                'resolve_rate' => $total > 0 ? round(($resolved / $total) * 100, 1) : 100.0,
                'avg_student_rating' => $avgRating,
            ],
            'by_category' => $byCategory,
            'by_status' => $byStatus,
            'items' => $items,
        ];
    }

    // 10. System Satisfaction Feedback (Aggregate Star Distribution)
    if ($topic === 'feedback') {
        $total = 0;
        $avg = 0.0;
        $dist = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];
        try {
            $rows = $pdo->query("SELECT rating FROM system_feedback")->fetchAll(PDO::FETCH_COLUMN);
            $total = count($rows);
            $sum = 0;
            foreach ($rows as $rt) {
                $rInt = max(1, min(5, (int)round((float)$rt)));
                $dist[$rInt]++;
                $sum += (float)$rt;
            }
            $avg = $total > 0 ? round($sum / $total, 2) : 0.0;
        } catch (Throwable $e) {}

        $distTotal = max(1, $total);
        return [
            'topic' => 'feedback',
            'title' => 'ผลประเมินความพึงพอใจการใช้งานระบบ DIGIT.CRRU',
            'subtitle' => 'ภาพรวมคะแนนการใช้งานระบบจากนักศึกษาและบุคลากร (1–5 ดาว)',
            'summary' => [
                'total' => $total,
                'avg_rating' => $avg,
                'level' => digit_cast_satisfaction_level($avg),
            ],
            'distribution' => array_map(static fn($s) => [
                'score' => $s,
                'label' => $s . ' ดาว',
                'count' => $dist[$s],
                'percent' => $total > 0 ? round(($dist[$s] / $distTotal) * 100, 1) : 0.0,
            ], [5, 4, 3, 2, 1]),
        ];
    }

    // 11. News List + Shirt Orders Aggregate Summary
    if ($topic === 'news_list') {
        $newsItems = [];
        $shirtStats = ['total_orders' => 0, 'total_polo' => 0, 'total_activity' => 0, 'by_status' => []];
        try {
            $stmt = $pdo->query("
                SELECT id, title, category, content, image, is_featured, created_at
                FROM news
                ORDER BY CASE WHEN sort_order > 0 THEN sort_order ELSE 999999 END ASC, created_at DESC
                LIMIT 30
            ");
            foreach (($stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : []) as $n) {
                $plain = trim(preg_replace('/\s+/u', ' ', strip_tags((string)($n['content'] ?? ''))));
                $newsItems[] = [
                    'id' => (int)$n['id'],
                    'title' => (string)$n['title'],
                    'category' => (string)($n['category'] ?? 'ประชาสัมพันธ์'),
                    'excerpt' => mb_substr($plain, 0, 140, 'UTF-8') . (mb_strlen($plain, 'UTF-8') > 140 ? '…' : ''),
                    'is_featured' => !empty($n['is_featured']),
                    'date' => !empty($n['created_at']) ? date('d/m/Y', strtotime((string)$n['created_at'])) : '',
                ];
            }
        } catch (Throwable $e) {}

        try {
            $sRows = $pdo->query("SELECT status, polo_qty, activity_qty FROM shirt_orders WHERE status != 'cancelled'")->fetchAll(PDO::FETCH_ASSOC);
            $shirtStats['total_orders'] = count($sRows);
            $stMap = [];
            foreach ($sRows as $sr) {
                $shirtStats['total_polo'] += (int)($sr['polo_qty'] ?? 0);
                $shirtStats['total_activity'] += (int)($sr['activity_qty'] ?? 0);
                $st = trim((string)($sr['status'] ?? 'pending'));
                $stMap[$st] = ($stMap[$st] ?? 0) + 1;
            }
            foreach ($stMap as $k => $v) {
                $shirtStats['by_status'][] = ['label' => $k, 'count' => $v];
            }
        } catch (Throwable $e) {}

        return [
            'topic' => 'news_list',
            'title' => 'ข่าวประชาสัมพันธ์คณะ & สรุปการสั่งจองเสื้อคณะ',
            'subtitle' => 'คลิกที่หัวข้อข่าวใดก็ได้เพื่ออ่านรายละเอียดฉบับเต็มบนหน้าจอ',
            'news' => $newsItems,
            'shirts' => $shirtStats,
        ];
    }

    // 12. Single News Article Reader
    if ($topic === 'news') {
        $nid = (int)$key;
        $n = null;
        try {
            $stmt = $pdo->prepare("SELECT id, title, category, content, image, is_featured, created_at FROM news WHERE id = ? LIMIT 1");
            $stmt->execute([$nid]);
            $n = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {}

        if (!$n) {
            return ['topic' => 'news', 'error' => 'ไม่พบข่าวประชาสัมพันธ์นี้'];
        }
        $img = trim((string)($n['image'] ?? ''));
        $safeImg = '';
        if ($img !== '' && !preg_match('#^(javascript|data):#i', $img)) {
            $safeImg = $img;
        }
        return [
            'topic' => 'news',
            'title' => (string)$n['title'],
            'subtitle' => (string)($n['category'] ?? 'ประชาสัมพันธ์') . (!empty($n['created_at']) ? ' • ' . date('d/m/Y H:i', strtotime((string)$n['created_at'])) : ''),
            'news' => [
                'id' => (int)$n['id'],
                'title' => (string)$n['title'],
                'category' => (string)($n['category'] ?? 'ประชาสัมพันธ์'),
                'date' => !empty($n['created_at']) ? date('d/m/Y H:i', strtotime((string)$n['created_at'])) : '',
                'image' => $safeImg,
                'content' => trim(strip_tags(str_replace(['<br>', '<br/>', '<br />', '</p>'], "\n", (string)($n['content'] ?? '')))),
            ],
        ];
    }

    // 13. Security & PDPA Compliance Posture
    if ($topic === 'security_pdpa') {
        $totalStu = 0;
        $pdpaOk = 0;
        $cidEncrypted = 0;
        try {
            $row = $pdo->query("
                SELECT COUNT(*) AS total,
                       SUM(CASE WHEN pdpa_accepted = 1 THEN 1 ELSE 0 END) AS pdpa_ok,
                       SUM(CASE WHEN cid_hash IS NOT NULL AND cid_hash != '' THEN 1 ELSE 0 END) AS enc_cnt
                FROM students
                WHERE is_deleted = 0
                  AND (faculty IS NULL OR faculty = '' OR faculty LIKE '%เทคโนโลยีดิจิทัล%')
                  AND student_id NOT LIKE 'EXT-%'
                  AND student_id NOT LIKE 'WALKIN-%'
            ")->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $totalStu = (int)($row['total'] ?? 0);
                $pdpaOk = (int)($row['pdpa_ok'] ?? 0);
                $cidEncrypted = (int)($row['enc_cnt'] ?? 0);
            }
        } catch (Throwable $e) {}

        return [
            'topic' => 'security_pdpa',
            'title' => 'มาตรฐานความปลอดภัยสารสนเทศและการคุ้มครองข้อมูลส่วนบุคคล (PDPA)',
            'subtitle' => 'สถาปัตยกรรมความปลอดภัยของแพลตฟอร์ม DIGIT.CRRU Activity Hub',
            'summary' => [
                'total_students' => $totalStu,
                'pdpa_accepted' => $pdpaOk,
                'pdpa_rate' => $totalStu > 0 ? round(($pdpaOk / $totalStu) * 100, 1) : 0.0,
                'cid_protected' => $cidEncrypted,
            ],
            'controls' => [
                ['title' => 'การเข้ารหัสข้อมูลสำคัญ (AES-256 + Hash)', 'desc' => 'เข้ารหัสเลขประจำตัวประชาชนและเก็บค่าแฮชสำหรับค้นหา ไม่จัดเก็บข้อมูลอ่อนไหวแบบเปิดเผย'],
                ['title' => 'Zero-PII Executive Cast', 'desc' => 'หน้าจอนำเสนอขึ้นทีวี/โปรเจกเตอร์ส่งออกเฉพาะสถิติภาพรวม ไม่เปิดเผยชื่อ-สกุล รหัสนักศึกษา หรือเบอร์โทรศัพท์'],
                ['title' => 'CSRF, CSP & Session Security', 'desc' => 'ป้องกัน Cross-Site Request Forgery, Content Security Policy และจำกัดสิทธิ์คำสั่งแก้ไข/ลบข้อมูลด้วยรหัสยืนยัน'],
                ['title' => 'ทะเบียนคุมหนังสือรับรองอายุ 90 วัน', 'desc' => 'ออกเลขที่เอกสารอัตโนมัติพร้อมรหัสตรวจสอบความถูกต้อง (Content Hash) ป้องกันการปลอมแปลง'],
            ],
        ];
    }

    // 14. Internship Eligibility Summary & Major/Year Drill-Down (Strictly Zero-PII)
    if ($topic === 'eligibility') {
        $filterMajor = '';
        $filterYear = '';
        if (str_starts_with($key, 'major:')) {
            $filterMajor = trim(substr($key, 6));
        } elseif (str_starts_with($key, 'year:')) {
            $filterYear = trim(substr($key, 5));
        }
        $el = digit_cast_collect_eligibility($pdo, $filterMajor, $filterYear);

        $title = 'สรุปสิทธิฝึกประสบการณ์วิชาชีพ คณะเทคโนโลยีดิจิทัล';
        $subtitle = 'วิเคราะห์ความพร้อมและสถานะการเข้าร่วมกิจกรรมบังคับ/ทางเลือกของนักศึกษา (Zero-PII ไม่แสดงรายชื่อส่วนบุคคล)';
        if ($filterMajor !== '') {
            $title = 'สรุปสิทธิฝึกประสบการณ์: สาขา' . $filterMajor;
            $subtitle = 'เจาะลึกความพร้อมรายชั้นปีและสัดส่วนกิจกรรมบังคับ/ทางเลือกของสาขานี้';
        } elseif ($filterYear !== '') {
            $title = 'สรุปสิทธิฝึกประสบการณ์: ' . $filterYear;
            $subtitle = 'เจาะลึกความพร้อมแยกตามสาขาวิชาของนักศึกษากลุ่ม' . $filterYear;
        }

        return [
            'topic' => 'eligibility',
            'filter_major' => $filterMajor,
            'filter_year' => $filterYear,
            'title' => $title,
            'subtitle' => $subtitle,
            'eligibility' => $el,
        ];
    }

    return ['topic' => $topic, 'error' => 'ไม่พบหัวข้อที่ต้องการดูรายละเอียด'];
}

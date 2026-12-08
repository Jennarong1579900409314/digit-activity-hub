<?php
// High-speed cached Google Calendar iCal proxy (supports single ?cal_id=... and parallel ?mode=batch)
require_once __DIR__ . '/../config/security.php';

// Release PHP session lock immediately so concurrent calendar & admin page requests never queue behind each other
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

header('X-Content-Type-Options: nosniff');

$ip = function_exists('resolve_client_ip') ? (resolve_client_ip() ?: 'unknown') : ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
$forceRefresh = !empty($_GET['refresh']) && $_GET['refresh'] === '1';

if (function_exists('check_api_rate_limit')) {
    if (!check_api_rate_limit($ip, 'google_cal', 60)) {
        http_response_code(429);
        exit('Too many requests');
    }
    if ($forceRefresh && !check_api_rate_limit($ip, 'google_cal_refresh', 10)) {
        $forceRefresh = false; // Fall back to cache if refresh is spammed
    }
}

$CACHE_DIR = __DIR__ . '/../cache';
if (!is_dir($CACHE_DIR)) {
    @mkdir($CACHE_DIR, 0755, true);
}

$FRESH_TTL = 600;   // 10 minutes fresh cache
$STALE_TTL = 86400; // 24 hours stale-while-revalidate window

$FACULTY_CALENDARS = [
    'dean'     => '573d1e9075187211409e508edd67631a45b4e3868f6f310d6be7d9ba4bcfd019@group.calendar.google.com',
    'affairs'  => '37b27tov1tsou6h7oa2fv70k60@group.calendar.google.com',
    'academic' => 'dc0ebq6lcc5c12rf9i8tdljn0o@group.calendar.google.com',
];

function gcal_apply_tls_opts($ch): void {
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    $bundledCa = __DIR__ . '/../config/cacert.pem';
    if (@is_file($bundledCa) && @is_readable($bundledCa)) {
        curl_setopt($ch, CURLOPT_CAINFO, $bundledCa);
    } elseif (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA') && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile'))) {
        curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    } elseif (PHP_OS_FAMILY !== 'Windows' && empty(ini_get('curl.cainfo')) && empty(ini_get('openssl.cafile'))) {
        foreach (['/etc/ssl/certs/ca-certificates.crt', '/etc/pki/tls/certs/ca-bundle.crt', '/etc/ssl/ca-bundle.pem'] as $caPath) {
            if (@is_readable($caPath)) {
                curl_setopt($ch, CURLOPT_CAINFO, $caPath);
                break;
            }
        }
    }
}

/**
 * Trim ancient non-recurring VEVENT blocks (>12 months old) while preserving
 * all VTIMEZONE headers, all recurring events (RRULE), and all events within [-12m, +24m].
 * Shrinks multi-year 2MB Google Calendar feeds by ~85-90% for instant browser parsing.
 */
function gcal_prune_ics(string $ics, int $monthsBack = 12, int $monthsForward = 24): string {
    if ($ics === '' || strpos($ics, 'BEGIN:VCALENDAR') === false) {
        return $ics;
    }
    $cutoffPast   = (int)date('Ymd', strtotime("-{$monthsBack} months"));
    $cutoffFuture = (int)date('Ymd', strtotime("+{$monthsForward} months"));

    $out = [];
    $offset = 0;
    $len = strlen($ics);

    while (($pos = strpos($ics, 'BEGIN:VEVENT', $offset)) !== false) {
        $out[] = substr($ics, $offset, $pos - $offset);
        $endPos = strpos($ics, 'END:VEVENT', $pos);
        if ($endPos === false) {
            $out[] = substr($ics, $pos);
            $offset = $len;
            break;
        }
        $endPos += 10; // strlen('END:VEVENT')
        while ($endPos < $len && ($ics[$endPos] === "\r" || $ics[$endPos] === "\n")) {
            $endPos++;
        }
        $block = substr($ics, $pos, $endPos - $pos);
        $offset = $endPos;

        // Always keep recurring rules & overrides
        if (stripos($block, "\nRRULE:") !== false || stripos($block, "\rRRULE:") !== false) {
            $out[] = $block;
            continue;
        }

        $startYmd = 0;
        $endYmd = 0;
        if (preg_match('/^DTSTART(?:;[^:\r\n]+)?:(\d{8})/m', $block, $m)) {
            $startYmd = (int)$m[1];
        }
        if (preg_match('/^DTEND(?:;[^:\r\n]+)?:(\d{8})/m', $block, $m)) {
            $endYmd = (int)$m[1];
        }
        $refEnd = $endYmd > 0 ? $endYmd : $startYmd;
        if ($startYmd === 0 || ($refEnd >= $cutoffPast && $startYmd <= $cutoffFuture)) {
            $out[] = $block;
        }
    }

    if ($offset < $len) {
        $out[] = substr($ics, $offset);
    }
    return implode('', $out);
}

function gcal_cache_path(string $cacheDir, string $calId): string {
    return $cacheDir . '/gcal_v2_' . md5(strtolower($calId)) . '.ics';
}

function gcal_write_cache(string $path, string $content): void {
    if ($content === '' || strpos($content, 'BEGIN:VCALENDAR') === false) {
        return;
    }
    $tmp = $path . '.tmp.' . getmypid();
    if (@file_put_contents($tmp, $content, LOCK_EX) !== false) {
        @rename($tmp, $path);
    } else {
        @unlink($tmp);
    }
}

/**
 * Fetch one or more Google Calendar ICS feeds in parallel using curl_multi.
 * @param array<string,string> $calMap key => cal_id
 * @return array<string,string> key => pruned ics
 */
function gcal_fetch_parallel(array $calMap, string $cacheDir): array {
    $results = [];
    if (empty($calMap)) {
        return $results;
    }

    $mh = curl_multi_init();
    $handles = [];
    foreach ($calMap as $key => $calId) {
        $url = 'https://calendar.google.com/calendar/ical/' . urlencode($calId) . '/public/basic.ics';
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 3);
        curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 3);
        curl_setopt($ch, CURLOPT_TIMEOUT, 7);
        curl_setopt($ch, CURLOPT_ENCODING, ''); // Accept gzip/deflate from Google
        curl_setopt($ch, CURLOPT_USERAGENT, 'DIGIT-CRRU-CalendarCache/2.0');
        gcal_apply_tls_opts($ch);
        curl_multi_add_handle($mh, $ch);
        $handles[$key] = ['ch' => $ch, 'calId' => $calId];
    }

    do {
        $status = curl_multi_exec($mh, $active);
        if ($active) {
            curl_multi_select($mh, 0.15);
        }
    } while ($active && $status === CURLM_OK);

    foreach ($handles as $key => $info) {
        $ch = $info['ch'];
        $calId = $info['calId'];
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $raw = curl_multi_getcontent($ch);
        curl_multi_remove_handle($mh, $ch);
        curl_close($ch);

        $cacheFile = gcal_cache_path($cacheDir, $calId);
        if ($httpCode >= 200 && $httpCode < 300 && is_string($raw) && strpos($raw, 'BEGIN:VCALENDAR') !== false) {
            $pruned = gcal_prune_ics($raw, 12, 24);
            gcal_write_cache($cacheFile, $pruned);
            $results[$key] = $pruned;
        } elseif (@is_file($cacheFile)) {
            // Graceful fallback to last known cached version if Google times out
            $results[$key] = (string)@file_get_contents($cacheFile);
        } else {
            $results[$key] = '';
        }
    }
    curl_multi_close($mh);
    return $results;
}

// =============================================================================
// MODE 1: PARALLEL BATCH JSON (?mode=batch) — 1 single gzipped request for all 3 faculty calendars
// =============================================================================
$mode = trim((string)($_GET['mode'] ?? ''));
if ($mode === 'batch') {
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: private, max-age=300');

    $now = time();
    $calendarsOut = [];
    $toFetchNow = [];
    $toRefreshBg = [];
    $oldestMtime = $now;

    foreach ($FACULTY_CALENDARS as $key => $calId) {
        $cacheFile = gcal_cache_path($CACHE_DIR, $calId);
        $hasFile = @is_file($cacheFile) && @filesize($cacheFile) > 30;
        $mtime = $hasFile ? (int)@filemtime($cacheFile) : 0;
        $age = $hasFile ? ($now - $mtime) : PHP_INT_MAX;

        if (!$forceRefresh && $hasFile && $age <= $FRESH_TTL) {
            $calendarsOut[$key] = (string)@file_get_contents($cacheFile);
            if ($mtime < $oldestMtime) $oldestMtime = $mtime;
        } elseif (!$forceRefresh && $hasFile && $age <= $STALE_TTL) {
            // Serve instant stale cache now, refresh in background after response flush!
            $calendarsOut[$key] = (string)@file_get_contents($cacheFile);
            $toRefreshBg[$key] = $calId;
            if ($mtime < $oldestMtime) $oldestMtime = $mtime;
        } else {
            $toFetchNow[$key] = $calId;
        }
    }

    if (!empty($toFetchNow)) {
        $fetched = gcal_fetch_parallel($toFetchNow, $CACHE_DIR);
        foreach ($fetched as $k => $ics) {
            $calendarsOut[$k] = $ics;
        }
        $oldestMtime = time();
    }

    $cacheStatus = !empty($toFetchNow) ? 'MISS' : (!empty($toRefreshBg) ? 'STALE' : 'HIT');
    header('X-Cache: ' . $cacheStatus);

    $payload = json_encode([
        'success'   => true,
        'cache'     => $cacheStatus,
        'cached_at' => date('Y-m-d H:i:s', $oldestMtime),
        'calendars' => $calendarsOut,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $etag = '"' . md5($payload) . '"';
    header('ETag: ' . $etag);

    if (!$forceRefresh && isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
        http_response_code(304);
        if (!empty($toRefreshBg) && function_exists('fastcgi_finish_request')) {
            fastcgi_finish_request();
            gcal_fetch_parallel($toRefreshBg, $CACHE_DIR);
        }
        exit;
    }

    // Send gzipped JSON when client supports gzip
    $acceptEnc = (string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '');
    if (stripos($acceptEnc, 'gzip') !== false && function_exists('gzencode') && !headers_sent()) {
        $gz = gzencode($payload, 6);
        if ($gz !== false) {
            header('Content-Encoding: gzip');
            header('Vary: Accept-Encoding');
            header('Content-Length: ' . strlen($gz));
            echo $gz;
        } else {
            echo $payload;
        }
    } else {
        echo $payload;
    }

    // Background Stale-While-Revalidate (Nginx/PHP-FPM returns response to browser immediately, then refreshes silently)
    if (!empty($toRefreshBg) && function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
        gcal_fetch_parallel($toRefreshBg, $CACHE_DIR);
    }
    exit;
}

// =============================================================================
// MODE 2: SINGLE CALENDAR ICS (?cal_id=...) — Backwards-compatible, cached & pruned
// =============================================================================
header('Content-Type: text/calendar; charset=utf-8');
header('Cache-Control: private, max-age=300');

$cal_id = trim((string)($_GET['cal_id'] ?? $FACULTY_CALENDARS['dean']));
if (!preg_match('/^[a-zA-Z0-9._%+-]+@(?:group\.calendar\.google\.com|gmail\.com|crru\.ac\.th)$/i', $cal_id)) {
    http_response_code(400);
    exit('Invalid Calendar ID');
}

$cacheFile = gcal_cache_path($CACHE_DIR, $cal_id);
$now = time();
$hasFile = @is_file($cacheFile) && @filesize($cacheFile) > 30;
$age = $hasFile ? ($now - (int)@filemtime($cacheFile)) : PHP_INT_MAX;
$refreshInBg = false;
$data = '';

if (!$forceRefresh && $hasFile && $age <= $FRESH_TTL) {
    $data = (string)@file_get_contents($cacheFile);
    header('X-Cache: HIT');
} elseif (!$forceRefresh && $hasFile && $age <= $STALE_TTL) {
    $data = (string)@file_get_contents($cacheFile);
    $refreshInBg = true;
    header('X-Cache: STALE');
} else {
    $fetched = gcal_fetch_parallel(['single' => $cal_id], $CACHE_DIR);
    $data = (string)($fetched['single'] ?? '');
    header('X-Cache: MISS');
}

$etag = '"' . md5($data) . '"';
header('ETag: ' . $etag);
if (!$forceRefresh && isset($_SERVER['HTTP_IF_NONE_MATCH']) && trim((string)$_SERVER['HTTP_IF_NONE_MATCH']) === $etag) {
    http_response_code(304);
    if ($refreshInBg && function_exists('fastcgi_finish_request')) {
        fastcgi_finish_request();
        gcal_fetch_parallel(['single' => $cal_id], $CACHE_DIR);
    }
    exit;
}

$acceptEnc = (string)($_SERVER['HTTP_ACCEPT_ENCODING'] ?? '');
if ($data !== '' && stripos($acceptEnc, 'gzip') !== false && function_exists('gzencode') && !headers_sent()) {
    $gz = gzencode($data, 6);
    if ($gz !== false) {
        header('Content-Encoding: gzip');
        header('Vary: Accept-Encoding');
        header('Content-Length: ' . strlen($gz));
        echo $gz;
    } else {
        echo $data;
    }
} else {
    echo $data;
}

if ($refreshInBg && function_exists('fastcgi_finish_request')) {
    fastcgi_finish_request();
    gcal_fetch_parallel(['single' => $cal_id], $CACHE_DIR);
}
?>

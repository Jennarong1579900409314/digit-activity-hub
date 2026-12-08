<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
// security_monitor.php
// Web Application Firewall (WAF), Real-IP Resolver & Persistent Attack Audit Logger

date_default_timezone_set('Asia/Bangkok');

if (file_exists(__DIR__ . '/env.php')) {
    require_once __DIR__ . '/env.php';
}
if (!defined('BANNED_IPS_FILE')) {
    define('BANNED_IPS_FILE', __DIR__ . '/banned_ips.php');
}
if (!defined('SECURITY_ATTACK_LOGS_FILE')) {
    define('SECURITY_ATTACK_LOGS_FILE', __DIR__ . '/security_attack_logs.php');
}
if (!defined('SECURITY_ATTACK_LOGS_MAX')) {
    define('SECURITY_ATTACK_LOGS_MAX', 1000);
}

// Helper: Check if an IP is private/loopback (RFC1918 / loopback)
if (!function_exists('digit_is_private_or_loopback_ip')) {
    function digit_is_private_or_loopback_ip(string $ip): bool {
        $ip = trim($ip);
        if ($ip === '') return false;
        if (in_array($ip, ['127.0.0.1', '::1'], true)) return true;
        return filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false;
    }
}

// Helper: Return full client IP diagnostics (Real IP, raw TCP REMOTE_ADDR, and Proxy Forwarded headers)
if (!function_exists('get_client_ip_diagnostics')) {
    function get_client_ip_diagnostics(): array {
        $remoteAddr = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $trustedRaw = trim((string)($_ENV['TRUSTED_PROXIES'] ?? getenv('TRUSTED_PROXIES') ?: ''));
        $trustedList = $trustedRaw !== '' ? array_filter(array_map('trim', explode(',', $trustedRaw))) : [];

        $cfIp = trim((string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        $xRealIp = trim((string)($_SERVER['HTTP_X_REAL_IP'] ?? ''));
        $xClientIp = trim((string)($_SERVER['HTTP_CLIENT_IP'] ?? ''));
        $xffRaw = trim((string)($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''));

        $headerParts = [];
        if ($cfIp !== '') $headerParts[] = 'CF:' . $cfIp;
        if ($xRealIp !== '') $headerParts[] = 'X-Real-IP:' . $xRealIp;
        if ($xffRaw !== '') $headerParts[] = 'XFF:' . $xffRaw;
        if ($xClientIp !== '') $headerParts[] = 'Client-IP:' . $xClientIp;
        $forwardedSummary = substr(implode(' | ', $headerParts), 0, 220);

        // Trust forwarding headers ONLY when TCP peer is explicitly trusted OR is a local/private reverse proxy.
        // Priority is hardened against spoofing behind Nginx reverse proxies:
        //   1. X-Real-IP (overwritten directly by Nginx proxy_set_header; cannot be spoofed by remote client)
        //   2. CF-Connecting-IP (ONLY when CF-Ray header is also present, indicating genuine Cloudflare edge)
        //   3. X-Forwarded-For walked RIGHT-TO-LEFT (picks proxy-appended client IP, ignores client-prepended fakes)
        //   (Never trust HTTP_CLIENT_IP, which is non-standard and trivially spoofable.)
        $isExplicitTrusted = ($remoteAddr !== '' && !empty($trustedList) && in_array($remoteAddr, $trustedList, true));
        $isLocalProxyPeer = ($remoteAddr !== '' && digit_is_private_or_loopback_ip($remoteAddr));
        $hasCfRay = !empty($_SERVER['HTTP_CF_RAY']);
        $realIp = $remoteAddr;

        if ($isExplicitTrusted || $isLocalProxyPeer) {
            $picked = '';
            if ($xRealIp !== '' && filter_var($xRealIp, FILTER_VALIDATE_IP) && !in_array($xRealIp, $trustedList, true)) {
                $picked = $xRealIp;
            } elseif ($hasCfRay && $cfIp !== '' && filter_var($cfIp, FILTER_VALIDATE_IP) && !in_array($cfIp, $trustedList, true)) {
                $picked = $cfIp;
            } elseif ($xffRaw !== '') {
                $hops = array_values(array_filter(array_map('trim', explode(',', $xffRaw))));
                // Walk RIGHT-TO-LEFT so client-prepended fake IPs on the left cannot spoof real_ip or evade bans
                foreach (array_reverse($hops) as $hop) {
                    if (filter_var($hop, FILTER_VALIDATE_IP) && !in_array($hop, $trustedList, true) && $hop !== $remoteAddr) {
                        $picked = $hop;
                        break;
                    }
                }
            }
            if ($picked !== '') {
                $realIp = $picked;
            }
        }

        return [
            'real_ip' => $realIp !== '' ? $realIp : 'unknown',
            'remote_addr' => $remoteAddr !== '' ? $remoteAddr : 'unknown',
            'forwarded_for' => $forwardedSummary,
            'cf_ip' => $cfIp,
            'x_real_ip' => $xRealIp,
            'xff' => $xffRaw,
            'via_proxy' => ($realIp !== '' && $remoteAddr !== '' && $realIp !== $remoteAddr),
        ];
    }
}

// Helper: Get verified client IP candidates
if (!function_exists('get_client_ip_candidates')) {
    function get_client_ip_candidates(): array {
        $diag = get_client_ip_diagnostics();
        return ($diag['real_ip'] !== '' && $diag['real_ip'] !== 'unknown') ? [$diag['real_ip']] : [];
    }
}

// Helper: Return canonical single client IP (Real IP aware of Reverse Proxy / Cloudflare / TRUSTED_PROXIES)
if (!function_exists('resolve_client_ip')) {
    function resolve_client_ip(): string {
        $diag = get_client_ip_diagnostics();
        return $diag['real_ip'];
    }
}

// Helper: Check if a given IP belongs to Campus Wi-Fi / LAN / CRRU UniNet
if (!function_exists('is_campus_network_ip')) {
    function is_campus_network_ip(string $ip): bool {
        $ip = trim($ip);
        if ($ip === '') return false;
        if (in_array($ip, ['127.0.0.1', '::1'], true)) return true;

        if (
            strpos($ip, '10.') === 0 ||
            strpos($ip, '192.168.') === 0 ||
            preg_match('/^172\.(1[6-9]|2[0-9]|3[0-1])\./', $ip)
        ) {
            return true;
        }

        // CRRU / UniNet University Public NAT Gateways (202.28.x.x, 202.29.x.x)
        if (strpos($ip, '202.28.') === 0 || strpos($ip, '202.29.') === 0) {
            return true;
        }

        $customPrefixes = getenv('CAMPUS_WIFI_IP_PREFIXES') ?: ($_ENV['CAMPUS_WIFI_IP_PREFIXES'] ?? '');
        if (!empty($customPrefixes)) {
            foreach (explode(',', (string)$customPrefixes) as $prefix) {
                $prefix = trim($prefix);
                if ($prefix !== '' && strpos($ip, $prefix) === 0) {
                    return true;
                }
            }
        }

        return false;
    }
}

// Helper: Check if the resolved real client IP comes from Campus Wi-Fi / Network
if (!function_exists('is_campus_network_request')) {
    function is_campus_network_request(): bool {
        $ip = resolve_client_ip();
        return ($ip !== '' && $ip !== 'unknown') ? is_campus_network_ip($ip) : false;
    }
}

// Persistent Attack Log Storage (PHP-guarded JSON file with atomic flock)
if (!function_exists('read_security_attack_logs')) {
    function read_security_attack_logs(): array {
        if (!is_file(SECURITY_ATTACK_LOGS_FILE)) {
            return [];
        }
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'rb');
        if (!$fp) {
            return [];
        }
        $raw = '';
        if (@flock($fp, LOCK_SH)) {
            $raw = (string)@stream_get_contents($fp);
            @flock($fp, LOCK_UN);
        }
        @fclose($fp);
        if ($raw === '') {
            return [];
        }
        $json = preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw);
        $decoded = json_decode((string)$json, true);
        return is_array($decoded) ? $decoded : [];
    }
}

if (!function_exists('record_security_event')) {
    function record_security_event(string $type, string $details, string $severity = 'high', string $actionTaken = 'BLOCKED 403', array $extra = []): array {
        $diag = get_client_ip_diagnostics();
        $now = time();
        $ua = trim((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Device'));
        $url = trim((string)($_SERVER['REQUEST_URI'] ?? '/'));
        $method = strtoupper(trim((string)($_SERVER['REQUEST_METHOD'] ?? 'GET')));

        try {
            $evtId = 'sec_' . date('YmdHis', $now) . '_' . bin2hex(random_bytes(3));
        } catch (\Throwable $t) {
            $evtId = 'sec_' . date('YmdHis', $now) . '_' . substr(md5(uniqid('', true)), 0, 6);
        }

        $entry = [
            'id' => $evtId,
            'ts' => $now,
            'time_th' => date('Y-m-d H:i:s', $now),
            'type' => substr(trim($type), 0, 64),
            'severity' => in_array($severity, ['critical', 'high', 'medium', 'low'], true) ? $severity : 'high',
            'action_taken' => substr(trim($actionTaken), 0, 48),
            'real_ip' => !empty($extra['target_ip']) && filter_var((string)$extra['target_ip'], FILTER_VALIDATE_IP) ? (string)$extra['target_ip'] : $diag['real_ip'],
            'remote_addr' => !empty($extra['target_ip']) && filter_var((string)$extra['target_ip'], FILTER_VALIDATE_IP) ? '' : $diag['remote_addr'],
            'forwarded_for' => !empty($extra['target_ip']) ? ('ดำเนินการโดยแอดมินจาก IP: ' . $diag['real_ip']) : $diag['forwarded_for'],
            'via_proxy' => !empty($extra['target_ip']) ? false : (bool)$diag['via_proxy'],
            'is_campus' => is_campus_network_ip(!empty($extra['target_ip']) && filter_var((string)$extra['target_ip'], FILTER_VALIDATE_IP) ? (string)$extra['target_ip'] : $diag['real_ip']),
            'method' => substr($method, 0, 12),
            'url' => substr($url, 0, 320),
            'details' => function_exists('mb_substr') ? mb_substr(trim($details), 0, 400, 'UTF-8') : substr(trim($details), 0, 400),
            'user_agent' => substr($ua, 0, 220),
        ];
        if (!empty($extra['filename'])) {
            $entry['filename'] = substr(trim((string)$extra['filename']), 0, 160);
        }
        if (!empty($extra['username'])) {
            $entry['username'] = substr(trim((string)$extra['username']), 0, 100);
        }
        if (!empty($extra['source'])) {
            $entry['source'] = substr(trim((string)$extra['source']), 0, 40);
        }
        if (!empty($extra['line_source'])) {
            $entry['line_source'] = substr(trim((string)$extra['line_source']), 0, 80);
        }
        if (array_key_exists('line_notified', $extra)) {
            $entry['line_notified'] = (bool)$extra['line_notified'];
            $entry['line_http_code'] = (int)($extra['line_http_code'] ?? 0);
        }

        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (!is_array($list)) {
                    $list = [];
                }
                array_unshift($list, $entry);
                if (count($list) > SECURITY_ATTACK_LOGS_MAX) {
                    $list = array_slice($list, 0, SECURITY_ATTACK_LOGS_MAX);
                }
                $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                @ftruncate($fp, 0);
                @rewind($fp);
                @fwrite($fp, $out);
                @fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }

        return $entry;
    }
}

if (!function_exists('deduplicate_security_events')) {
    function deduplicate_security_events(array $events): array {
        if (count($events) <= 1) {
            return array_values($events);
        }

        // Normalize newest-first order before deduplicating
        usort($events, static fn($a, $b) => ((int)($b['ts'] ?? 0)) <=> ((int)($a['ts'] ?? 0)));

        $scoreEvent = static function (array $e): int {
            $score = 0;
            $realIp = trim((string)($e['real_ip'] ?? ''));
            $remoteIp = trim((string)($e['remote_addr'] ?? ''));
            $fwd = trim((string)($e['forwarded_for'] ?? ''));
            $src = (string)($e['source'] ?? $e['source_key'] ?? '');
            $isLegacyProxyOnly = (strpos($fwd, 'ก่อนเปิดระบบดึง Real IP') !== false && $realIp === $remoteIp);

            if ($realIp !== '' && filter_var($realIp, FILTER_VALIDATE_IP) && !$isLegacyProxyOnly) {
                $score += 3;
                if (!empty($e['via_proxy']) && $remoteIp !== '' && $realIp !== $remoteIp) {
                    $score += 4;
                }
            }
            if (!empty($e['line_notified'])) {
                $score += 3;
            }
            if ($fwd !== '') {
                $score += 2;
            }
            if ($src === 'waf' || $src === 'line_hook') {
                $score += 2;
            }
            $rev = (string)($e['review_status'] ?? 'pending');
            if ($rev === 'reported_it') {
                $score += 2;
            } elseif ($rev === 'verified_safe') {
                $score += 1;
            }
            if (strlen((string)($e['details'] ?? '')) >= 60) {
                $score += 1;
            }
            return $score;
        };

        $normUrl = static function (string $u): string {
            $u = trim($u);
            if ($u === '') return '/';
            $u = preg_replace('/\?.*$/', '', $u);
            return strtolower(rtrim($u, '/') ?: '/');
        };

        $kept = [];
        foreach ($events as $cand) {
            if (!is_array($cand)) continue;
            $cId = (string)($cand['id'] ?? '');
            $cTs = (int)($cand['ts'] ?? 0);
            $cTime = trim((string)($cand['time_th'] ?? ''));
            $cType = strtoupper(trim((string)($cand['type'] ?? '')));
            $cUrl = $normUrl((string)($cand['url'] ?? '/'));
            $cReal = trim((string)($cand['real_ip'] ?? ''));
            $cRemote = trim((string)($cand['remote_addr'] ?? ''));

            $matchIdx = -1;
            foreach ($kept as $idx => $existing) {
                $eId = (string)($existing['id'] ?? '');
                if ($cId !== '' && $eId !== '' && $cId === $eId) {
                    $matchIdx = $idx;
                    break;
                }
                $eTs = (int)($existing['ts'] ?? 0);
                $eTime = trim((string)($existing['time_th'] ?? ''));
                $eType = strtoupper(trim((string)($existing['type'] ?? '')));
                $eUrl = $normUrl((string)($existing['url'] ?? '/'));
                $eReal = trim((string)($existing['real_ip'] ?? ''));
                $eRemote = trim((string)($existing['remote_addr'] ?? ''));

                $sameTime = ($cTime !== '' && $eTime !== '' && $cTime === $eTime)
                    || ($cTs > 0 && $eTs > 0 && abs($cTs - $eTs) <= 5);
                if (!$sameTime) continue;

                $loginFailTypes = ['ADMIN LOGIN FAILED', 'LOGIN FAILED ATTEMPT'];
                $loginLockTypes = ['ADMIN LOGIN LOCKED', 'BRUTE-FORCE LOCKED'];
                $sameType = ($cType === $eType)
                    || (in_array($cType, $loginFailTypes, true) && in_array($eType, $loginFailTypes, true))
                    || (in_array($cType, $loginLockTypes, true) && in_array($eType, $loginLockTypes, true));
                if (!$sameType) continue;

                $sameUrl = ($cUrl === $eUrl);
                $sameIp = ($cReal !== '' && ($cReal === $eReal || $cReal === $eRemote))
                    || ($cRemote !== '' && ($cRemote === $eReal || $cRemote === $eRemote))
                    || (!filter_var($cReal, FILTER_VALIDATE_IP) || !filter_var($eReal, FILTER_VALIDATE_IP));

                if ($sameUrl && $sameIp) {
                    $matchIdx = $idx;
                    break;
                }
            }

            if ($matchIdx === -1) {
                $kept[] = $cand;
                continue;
            }

            $existing = $kept[$matchIdx];
            if ($scoreEvent($cand) > $scoreEvent($existing)) {
                $winner = $cand;
                $loser = $existing;
            } else {
                $winner = $existing;
                $loser = $cand;
            }

            // Preserve valuable metadata from the merged duplicate
            if (!array_key_exists('line_notified', $winner) && array_key_exists('line_notified', $loser)) {
                $winner['line_notified'] = $loser['line_notified'];
                if (isset($loser['line_http_code'])) $winner['line_http_code'] = $loser['line_http_code'];
                if (!empty($loser['line_source'])) $winner['line_source'] = $loser['line_source'];
            }
            if (($winner['review_status'] ?? 'pending') === 'pending' && !empty($loser['review_status']) && $loser['review_status'] !== 'pending') {
                $winner['review_status'] = $loser['review_status'];
            }
            if (empty($winner['forwarded_for']) && !empty($loser['forwarded_for'])) {
                $winner['forwarded_for'] = $loser['forwarded_for'];
            }
            if (empty($winner['editable_review']) && !empty($loser['editable_review'])) {
                $winner['editable_review'] = true;
            }
            $kept[$matchIdx] = $winner;
        }

        usort($kept, static fn($a, $b) => ((int)($b['ts'] ?? 0)) <=> ((int)($a['ts'] ?? 0)));
        return array_values($kept);
    }
}

if (!function_exists('cleanup_duplicate_security_attack_logs')) {
    function cleanup_duplicate_security_attack_logs(): int {
        if (!is_file(SECURITY_ATTACK_LOGS_FILE)) {
            return 0;
        }
        $removed = 0;
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (is_array($list) && count($list) > 1) {
                    $deduped = deduplicate_security_events($list);
                    $removed = count($list) - count($deduped);
                    if ($removed > 0) {
                        $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($deduped, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        @ftruncate($fp, 0);
                        @rewind($fp);
                        @fwrite($fp, $out);
                        @fflush($fp);
                    }
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        return $removed;
    }
}

if (!function_exists('delete_security_event')) {
    function delete_security_event(string $evtId): bool {
        $evtId = trim($evtId);
        if ($evtId === '' || !is_file(SECURITY_ATTACK_LOGS_FILE)) {
            return false;
        }
        $deleted = false;
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (is_array($list)) {
                    $newList = [];
                    foreach ($list as $item) {
                        if (($item['id'] ?? '') === $evtId) {
                            $deleted = true;
                            continue;
                        }
                        $newList[] = $item;
                    }
                    if ($deleted) {
                        $out = "<?php http_response_code(403); exit; ?>\n" . json_encode(array_values($newList), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        @ftruncate($fp, 0);
                        @rewind($fp);
                        @fwrite($fp, $out);
                        @fflush($fp);
                    }
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        return $deleted;
    }
}

if (!function_exists('clear_security_attack_logs')) {
    function clear_security_attack_logs(): void {
        $out = "<?php http_response_code(403); exit; ?>\n[]";
        @file_put_contents(SECURITY_ATTACK_LOGS_FILE, $out, LOCK_EX);
        @file_put_contents(dirname(SECURITY_ATTACK_LOGS_FILE) . '/.security_logs_seeded.flag', 'cleared:' . time(), LOCK_EX);
    }
}

if (!function_exists('ensure_historical_security_seed')) {
    function ensure_historical_security_seed(): void {
        $flagFile = dirname(SECURITY_ATTACK_LOGS_FILE) . '/.security_logs_seeded.flag';
        if (is_file($flagFile)) {
            return;
        }
        $existing = read_security_attack_logs();
        $seedId = 'hist_20261201191745_waf_php';
        $ts = strtotime('2026-12-01 19:17:45') ?: 1796127465;
        foreach ($existing as $item) {
            $itTs = (int)($item['ts'] ?? 0);
            $itType = strtoupper(trim((string)($item['type'] ?? '')));
            if (($item['id'] ?? '') === $seedId || ($itType === 'DANGEROUS FILE UPLOAD' && abs($itTs - $ts) <= 60)) {
                cleanup_duplicate_security_attack_logs();
                @file_put_contents($flagFile, 'seeded:' . time(), LOCK_EX);
                return;
            }
        }
        $seedEntry = [
            'id' => $seedId,
            'ts' => $ts,
            'time_th' => '2026-12-01 19:17:45',
            'type' => 'DANGEROUS FILE UPLOAD',
            'severity' => 'critical',
            'action_taken' => 'BLOCKED 403',
            'real_ip' => '10.1.161.30',
            'remote_addr' => '10.1.161.30',
            'forwarded_for' => 'ก่อนเปิดระบบดึง Real IP (10.1.161.30 = Reverse Proxy มรภ.)',
            'via_proxy' => false,
            'is_campus' => true,
            'method' => 'POST',
            'url' => '/',
            'details' => 'พยายามอัปโหลดไฟล์อันตราย นามสกุล: .php (บันทึกย้อนหลัง — WAF ตัดการเชื่อมต่อทันที ปลอดภัยไม่มีไฟล์หลุดขึ้นเซิร์ฟเวอร์)',
            'user_agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/...',
            'source' => 'historical',
            'line_source' => 'WAF:DANGEROUS FILE UPLOAD',
            'line_notified' => true,
            'line_http_code' => 200,
            'review_status' => 'verified_safe',
        ];
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (!is_array($list)) $list = [];
                $already = false;
                foreach ($list as $it) {
                    if (($it['id'] ?? '') === $seedId) { $already = true; break; }
                }
                if (!$already) {
                    $list[] = $seedEntry;
                    $list = deduplicate_security_events($list);
                    $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                    @ftruncate($fp, 0);
                    @rewind($fp);
                    @fwrite($fp, $out);
                    @fflush($fp);
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        @file_put_contents($flagFile, 'seeded:' . time(), LOCK_EX);
    }
}

if (!function_exists('append_historical_security_event')) {
    function append_historical_security_event(array $input): array {
        $ts = isset($input['ts']) && (int)$input['ts'] > 0 ? (int)$input['ts'] : time();
        $timeTh = trim((string)($input['time_th'] ?? '')) ?: date('Y-m-d H:i:s', $ts);
        $realIp = trim((string)($input['real_ip'] ?? 'unknown'));
        $remoteAddr = trim((string)($input['remote_addr'] ?? $realIp));
        try {
            $evtId = 'hist_' . date('YmdHis', $ts) . '_' . bin2hex(random_bytes(3));
        } catch (\Throwable $t) {
            $evtId = 'hist_' . date('YmdHis', $ts) . '_' . substr(md5(uniqid('', true)), 0, 6);
        }
        $sevIn = (string)($input['severity'] ?? 'critical');
        $revIn = (string)($input['review_status'] ?? 'verified_safe');
        $entry = [
            'id' => $evtId,
            'ts' => $ts,
            'time_th' => substr($timeTh, 0, 32),
            'type' => substr(trim((string)($input['type'] ?? 'DANGEROUS FILE UPLOAD')), 0, 64),
            'severity' => in_array($sevIn, ['critical', 'high', 'medium', 'low'], true) ? $sevIn : 'critical',
            'action_taken' => substr(trim((string)($input['action_taken'] ?? 'BLOCKED 403')), 0, 48),
            'real_ip' => substr($realIp, 0, 64),
            'remote_addr' => substr($remoteAddr, 0, 64),
            'forwarded_for' => substr(trim((string)($input['forwarded_for'] ?? '')), 0, 220),
            'via_proxy' => ($remoteAddr !== '' && $realIp !== '' && $remoteAddr !== $realIp) || !empty($input['via_proxy']),
            'is_campus' => is_campus_network_ip($realIp),
            'method' => strtoupper(substr(trim((string)($input['method'] ?? 'POST')), 0, 12)),
            'url' => substr(trim((string)($input['url'] ?? '/')), 0, 320),
            'details' => function_exists('mb_substr') ? mb_substr(trim((string)($input['details'] ?? '')), 0, 400, 'UTF-8') : substr(trim((string)($input['details'] ?? '')), 0, 400),
            'user_agent' => substr(trim((string)($input['user_agent'] ?? 'Unknown Device')), 0, 220),
            'source' => 'historical',
            'review_status' => in_array($revIn, ['pending', 'verified_safe', 'reported_it'], true) ? $revIn : 'verified_safe',
        ];

        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (!is_array($list)) $list = [];
                array_unshift($list, $entry);
                $list = deduplicate_security_events($list);
                if (count($list) > SECURITY_ATTACK_LOGS_MAX) {
                    $list = array_slice($list, 0, SECURITY_ATTACK_LOGS_MAX);
                }
                $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                @ftruncate($fp, 0);
                @rewind($fp);
                @fwrite($fp, $out);
                @fflush($fp);
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        return $entry;
    }
}

if (!function_exists('update_security_event_review_status')) {
    function update_security_event_review_status(string $evtId, string $reviewStatus): bool {
        $allowed = ['pending', 'verified_safe', 'reported_it'];
        if ($evtId === '' || !in_array($reviewStatus, $allowed, true) || !is_file(SECURITY_ATTACK_LOGS_FILE)) {
            return false;
        }
        $updated = false;
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (is_array($list)) {
                    foreach ($list as &$item) {
                        if (($item['id'] ?? '') === $evtId) {
                            $item['review_status'] = $reviewStatus;
                            $updated = true;
                            break;
                        }
                    }
                    unset($item);
                    if ($updated) {
                        $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        @ftruncate($fp, 0);
                        @rewind($fp);
                        @fwrite($fp, $out);
                        @fflush($fp);
                    }
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        return $updated;
    }
}

if (!function_exists('update_security_event_real_ip')) {
    function update_security_event_real_ip(string $evtId, string $newRealIp): bool {
        $newRealIp = trim($newRealIp);
        if ($evtId === '' || !filter_var($newRealIp, FILTER_VALIDATE_IP) || !is_file(SECURITY_ATTACK_LOGS_FILE)) {
            return false;
        }
        $updated = false;
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (is_array($list)) {
                    foreach ($list as &$item) {
                        if (($item['id'] ?? '') === $evtId) {
                            $prevRemote = trim((string)($item['remote_addr'] ?? ''));
                            if ($prevRemote === '') {
                                $prevRemote = trim((string)($item['real_ip'] ?? ''));
                                $item['remote_addr'] = $prevRemote;
                            }
                            $item['real_ip'] = $newRealIp;
                            $item['via_proxy'] = ($prevRemote !== '' && $prevRemote !== $newRealIp);
                            $item['is_campus'] = is_campus_network_ip($newRealIp);
                            $item['forwarded_for'] = 'อัปเดต IP จริงจาก Proxy Log (' . $newRealIp . ')';
                            $updated = true;
                            break;
                        }
                    }
                    unset($item);
                    if ($updated) {
                        $list = deduplicate_security_events($list);
                        $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        @ftruncate($fp, 0);
                        @rewind($fp);
                        @fwrite($fp, $out);
                        @fflush($fp);
                    }
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        return $updated;
    }
}

if (!function_exists('update_security_event_line_status')) {
    function update_security_event_line_status(string $evtId, bool $ok, int $httpCode = 0, string $lineSource = ''): bool {
        if ($evtId === '' || !is_file(SECURITY_ATTACK_LOGS_FILE)) {
            return false;
        }
        $updated = false;
        $fp = @fopen(SECURITY_ATTACK_LOGS_FILE, 'c+b');
        if ($fp) {
            if (@flock($fp, LOCK_EX)) {
                $raw = (string)@stream_get_contents($fp);
                $json = $raw !== '' ? preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw) : '';
                $list = ($json !== '') ? json_decode((string)$json, true) : [];
                if (is_array($list)) {
                    foreach ($list as &$item) {
                        if (($item['id'] ?? '') === $evtId) {
                            $item['line_notified'] = $ok;
                            $item['line_http_code'] = $httpCode;
                            if ($lineSource !== '') {
                                $item['line_source'] = substr($lineSource, 0, 80);
                            }
                            $updated = true;
                            break;
                        }
                    }
                    unset($item);
                    if ($updated) {
                        $out = "<?php http_response_code(403); exit; ?>\n" . json_encode($list, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                        @ftruncate($fp, 0);
                        @rewind($fp);
                        @fwrite($fp, $out);
                        @fflush($fp);
                    }
                }
                @flock($fp, LOCK_UN);
            }
            @fclose($fp);
        }
        return $updated;
    }
}

function send_security_alert($type, $details, $severity = 'high', $actionTaken = 'BLOCKED 403', array $extra = []) {
    $entry = record_security_event((string)$type, (string)$details, (string)$severity, (string)$actionTaken, $extra);
    $GLOBALS['__digit_last_waf_event_id'] = $entry['id'];
    $GLOBALS['__digit_last_waf_event_ts'] = time();

    $notifyFile = __DIR__ . '/line_notify.php';
    if (!file_exists($notifyFile)) {
        return false;
    }
    require_once $notifyFile;
    if (!function_exists('sendLineAlert')) {
        return false;
    }

    $ipLine = $entry['real_ip'];
    if (!empty($entry['via_proxy']) && $entry['remote_addr'] !== '' && $entry['remote_addr'] !== $entry['real_ip']) {
        $ipLine .= " (ผ่าน Proxy: {$entry['remote_addr']})";
    } elseif (!empty($entry['forwarded_for'])) {
        $ipLine .= " ({$entry['forwarded_for']})";
    }

    $message = "⚠️ SECURITY ALERT! ⚠️\n\n"
             . "🔴 ประเภท: " . $entry['type'] . "\n"
             . "🛡️ การจัดการ: " . $entry['action_taken'] . "\n"
             . "📝 รายละเอียด: " . $entry['details'] . "\n"
             . "🌐 IP จริง: " . $ipLine . "\n"
             . "🔗 URL: " . $entry['method'] . " " . $entry['url'] . "\n"
             . "🕒 เวลา (ไทย): " . $entry['time_th'] . "\n"
             . "💻 เครื่อง: " . substr($entry['user_agent'], 0, 60) . "...";

    $sent = sendLineAlert($message, 'WAF:' . $entry['type']);
    unset($GLOBALS['__digit_last_waf_event_id'], $GLOBALS['__digit_last_waf_event_ts']);
    return $sent;
}

function read_banned_ips(): array {
    if (!file_exists(BANNED_IPS_FILE)) return [];
    $fp = @fopen(BANNED_IPS_FILE, 'rb');
    if (!$fp) return [];
    $raw = '';
    if (@flock($fp, LOCK_SH)) {
        $raw = (string)@stream_get_contents($fp);
        @flock($fp, LOCK_UN);
    }
    @fclose($fp);
    $json = preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $raw);
    $decoded = json_decode((string)$json, true);
    return is_array($decoded) ? $decoded : [];
}

function write_banned_ips(array $bans): void {
    $raw = "<?php http_response_code(403); exit; ?>\n" . json_encode($bans, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    @file_put_contents(BANNED_IPS_FILE, $raw, LOCK_EX);
}

function normalize_ban_entry($val): array {
    if (is_array($val)) {
        return [
            'banned_at' => (int)($val['banned_at'] ?? time()),
            'expires_at' => (int)($val['expires_at'] ?? (time() + 86400)),
            'reason' => (string)($val['reason'] ?? 'Suspicious activity'),
            'manual' => !empty($val['manual']),
            'offense_count' => max(1, (int)($val['offense_count'] ?? 1)),
            'blocked_hits' => max(0, (int)($val['blocked_hits'] ?? 0)),
            'last_blocked_at' => (int)($val['last_blocked_at'] ?? 0),
            'remote_addr' => (string)($val['remote_addr'] ?? ''),
            'url' => (string)($val['url'] ?? ''),
        ];
    }
    $ts = (int)$val;
    return [
        'banned_at' => $ts,
        'expires_at' => $ts + 86400,
        'reason' => 'WAF Auto-Ban (24 ชั่วโมง)',
        'manual' => false,
        'offense_count' => 1,
        'blocked_hits' => 0,
        'last_blocked_at' => 0,
        'remote_addr' => '',
        'url' => '',
    ];
}

// Protect ONLY core infrastructure IPs (loopback, server itself, and reverse proxy peer) from auto-ban.
// All real attacking IPs (external public IPs AND individual campus LAN machines) WILL be auto-banned!
if (!function_exists('digit_is_protected_infrastructure_ip')) {
    function digit_is_protected_infrastructure_ip(string $ip, array $diag = []): bool {
        $ip = trim($ip);
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return true;
        }
        if (in_array($ip, ['127.0.0.1', '::1'], true)) {
            return true;
        }
        $serverAddr = trim((string)($_SERVER['SERVER_ADDR'] ?? ''));
        if ($serverAddr !== '' && $ip === $serverAddr) {
            return true;
        }
        $trustedRaw = trim((string)($_ENV['TRUSTED_PROXIES'] ?? getenv('TRUSTED_PROXIES') ?: ''));
        if ($trustedRaw !== '') {
            $trustedList = array_filter(array_map('trim', explode(',', $trustedRaw)));
            if (in_array($ip, $trustedList, true)) {
                return true;
            }
        }
        // Protect CRRU internal Reverse Proxy IP so proxy outage can never happen
        if ($ip === '10.1.161.30') {
            return true;
        }
        if (!empty($diag['via_proxy']) && !empty($diag['remote_addr']) && $ip === $diag['remote_addr']) {
            return true;
        }
        return false;
    }
}

function get_active_banned_ips(): array {
    $bans = read_banned_ips();
    $now = time();
    $active = [];
    $changed = false;
    foreach ($bans as $ip => $val) {
        $norm = normalize_ban_entry($val);
        if ($norm['expires_at'] === 0 || $norm['expires_at'] > $now) {
            $active[(string)$ip] = $norm;
        } else {
            $changed = true;
        }
    }
    if ($changed) {
        write_banned_ips($active);
    }
    return $active;
}

if (!function_exists('auto_ban_attacking_ip')) {
    function auto_ban_attacking_ip(string $reason, int $baseMinutes = 1440, bool $notifyLine = true): bool {
        $diag = get_client_ip_diagnostics();
        $ip = $diag['real_ip'];
        if (digit_is_protected_infrastructure_ip($ip, $diag)) {
            return false;
        }

        // Count prior bans for this IP to escalate duration: 1st = 24h (or base), 2nd = 7d, 3rd+ = Permanent
        $priorBans = 0;
        foreach (read_security_attack_logs() as $ev) {
            if (($ev['real_ip'] ?? '') === $ip) {
                $evType = strtoupper((string)($ev['type'] ?? ''));
                if ($evType === 'AUTO IP BAN' || $evType === 'BANNED IP' || $evType === 'MANUAL IP BAN') {
                    $priorBans++;
                }
            }
        }
        $offenseCount = $priorBans + 1;
        if ($offenseCount >= 3) {
            $banMinutes = 0; // Permanent
            $durLabel = 'ถาวร';
            $actionTag = 'BANNED PERMANENT';
        } elseif ($offenseCount === 2) {
            $banMinutes = max($baseMinutes, 10080); // 7 days
            $durLabel = ($banMinutes >= 1440) ? (round($banMinutes / 1440) . ' วัน') : ($banMinutes . ' นาที');
            $actionTag = 'BANNED 7d';
        } else {
            $banMinutes = max(15, $baseMinutes); // Default 24 hours for WAF attacks
            $durLabel = ($banMinutes >= 1440) ? (round($banMinutes / 1440) . ' วัน (24 ชม.)') : ($banMinutes >= 60 ? (round($banMinutes / 60) . ' ชม.') : ($banMinutes . ' นาที'));
            $actionTag = ($banMinutes >= 1440) ? 'BANNED 24h' : ('BANNED ' . $banMinutes . 'm');
        }

        $bans = get_active_banned_ips();
        $now = time();
        $existingHits = isset($bans[$ip]) ? (int)($bans[$ip]['blocked_hits'] ?? 0) : 0;
        $cleanReason = function_exists('mb_substr') ? mb_substr(trim($reason), 0, 160, 'UTF-8') : substr(trim($reason), 0, 160);

        $bans[$ip] = [
            'banned_at' => $now,
            'expires_at' => ($banMinutes <= 0) ? 0 : ($now + ($banMinutes * 60)),
            'reason' => $cleanReason,
            'manual' => false,
            'offense_count' => $offenseCount,
            'blocked_hits' => $existingHits,
            'last_blocked_at' => 0,
            'remote_addr' => $diag['remote_addr'],
            'url' => substr((string)($_SERVER['REQUEST_URI'] ?? '/'), 0, 200),
        ];
        write_banned_ips($bans);

        $logDetail = "แบน IP {$ip} อัตโนมัติ ({$durLabel} • ทำผิดครั้งที่ {$offenseCount}) สาเหตุ: {$cleanReason}";
        if ($notifyLine) {
            send_security_alert("AUTO IP BAN", $logDetail, 'critical', $actionTag);
        } else {
            record_security_event("AUTO IP BAN", $logDetail, 'critical', $actionTag);
        }
        return true;
    }
}

function manual_ban_ip(string $ip, int $minutes = 60, string $reason = 'แบนโดยผู้ดูแลระบบ'): bool {
    $ip = trim($ip);
    if (!filter_var($ip, FILTER_VALIDATE_IP) || in_array($ip, ['127.0.0.1', '::1'], true)) {
        return false;
    }
    $bans = get_active_banned_ips();
    $now = time();
    $bans[$ip] = [
        'banned_at' => $now,
        'expires_at' => ($minutes <= 0) ? 0 : ($now + ($minutes * 60)),
        'reason' => function_exists('mb_substr') ? mb_substr(trim($reason), 0, 160, 'UTF-8') : substr(trim($reason), 0, 160),
        'manual' => true,
        'offense_count' => 1,
        'blocked_hits' => 0,
        'last_blocked_at' => 0,
        'remote_addr' => '',
        'url' => '',
    ];
    write_banned_ips($bans);
    return true;
}

function unban_ip(string $ip): bool {
    $ip = trim($ip);
    $bans = read_banned_ips();
    if (!isset($bans[$ip])) {
        return false;
    }
    unset($bans[$ip]);
    write_banned_ips($bans);
    return true;
}

// Whitelisted IPs Bypass: ONLY raw TCP loopback REMOTE_ADDR (NEVER forwarded headers, preventing 127.0.0.1 header spoof bypass!)
function is_whitelisted_ip(): bool {
    $rawRemote = trim((string)($_SERVER['REMOTE_ADDR'] ?? ''));
    return in_array($rawRemote, ['127.0.0.1', '::1'], true);
}

if (PHP_SAPI === 'cli' || is_whitelisted_ip()) {
    return; // Skip live WAF execution on CLI or loopback localhost
}

// 1. IP Ban Check (Enforces ALL bans — external AND internal attacker IPs, exempting only protected proxy/loopback)
function is_ip_banned(): bool {
    $diag = get_client_ip_diagnostics();
    $ip = $diag['real_ip'];
    if ($ip === '' || $ip === 'unknown' || digit_is_protected_infrastructure_ip($ip, $diag)) {
        return false;
    }

    $bans = read_banned_ips();
    if (!isset($bans[$ip])) {
        return false;
    }
    $entry = normalize_ban_entry($bans[$ip]);
    if ($entry['expires_at'] > 0 && time() >= $entry['expires_at']) {
        unset($bans[$ip]);
        write_banned_ips($bans);
        return false;
    }
    // Track repeat blocked attempts while banned
    $entry['blocked_hits'] = (int)$entry['blocked_hits'] + 1;
    $entry['last_blocked_at'] = time();
    $bans[$ip] = $entry;
    write_banned_ips($bans);
    return true;
}

function ban_ip($reason) {
    return auto_ban_attacking_ip((string)$reason, 1440, true);
}

if (is_ip_banned()) {
    http_response_code(403);
    die('<h1>403 Forbidden</h1><p>Your IP address has been temporarily banned due to suspicious activity. Please try again later.</p>');
}

// 2. WAF - Detect SQLi, XSS, LFI, WebShell Probes (GET, POST, COOKIE, JSON body & REQUEST_URI)
function check_suspicious_uri(): void {
    $rawUri = (string)($_SERVER['REQUEST_URI'] ?? '');
    if ($rawUri === '') return;
    $decodedUri = rawurldecode($rawUri);
    $probePatterns = [
        '/(?:^|\/)\.(?:env|git|htaccess|htpasswd)(?:$|[\/?#])/i' => 'Sensitive Dotfile Probe',
        '/(?:etc\/passwd|windows\/win\.ini|proc\/self\/environ)/i' => 'Local File Inclusion (LFI) Probe',
        '/(?:wp-login\.php|xmlrpc\.php|eval-stdin\.php|vendor\/phpunit|alfa\.php|c99\.php|r57\.php|webshell\.php)/i' => 'Automated Exploit / WebShell Scanner',
        '/(?:\.\.[\/\\\\]){2,}/' => 'Directory Path Traversal Probe',
    ];
    foreach ($probePatterns as $rx => $label) {
        if (preg_match($rx, $decodedUri)) {
            send_security_alert("INTRUSION DETECTED (WAF)", "{$label} ใน URL: " . substr($decodedUri, 0, 180), 'critical', 'BLOCKED 403');
            ban_ip("สแกนช่องโหว่ / {$label}");
            http_response_code(403);
            die('<h1>403 Forbidden</h1><p>Suspicious request detected.</p>');
        }
    }
}

function check_suspicious_payload($data, bool $isJsonBody = false) {
    $bad_patterns = [
        '/<script\b[^>]*>/is',                                         // XSS script tag
        '/\bon(?:error|load|mouseover|focus|mouseenter)\s*=/is',        // XSS event handler
        '/javascript\s*:/is',                                           // XSS javascript: scheme
        '/UNION\s+(?:ALL\s+)?SELECT\b/i',                               // SQLi
        '/DROP\s+TABLE\b/i',                                            // SQLi
        '/(?:\'|\")\s+OR\s+[\'"]?1[\'"]?\s*=\s*[\'"]?1/i',             // SQLi
        '/<iframe\b.*?<\/iframe>/is',                                   // XSS iframe
        '/(?:\.\.[\/\\\\]){2,}(?:etc\/passwd|windows\/win\.ini|config\/(?:database|env)\.php)/i', // LFI / Traversal
    ];
    if ($isJsonBody) {
        $bad_patterns[] = '/<\?(?:php|=)\b/i';                          // Embedded PHP tag inside JSON payload
    }

    foreach ($data as $key => $value) {
        if (is_array($value)) {
            check_suspicious_payload($value, $isJsonBody);
        } elseif (is_string($value)) {
            // Skip pure base64 image data URIs when checking JSON payloads to avoid false positives on photo uploads
            if ($isJsonBody && strlen($value) > 256 && preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,[A-Za-z0-9+\/=]+$/', $value)) {
                continue;
            }
            foreach ($bad_patterns as $pattern) {
                if (preg_match($pattern, $value)) {
                    $preview = function_exists('mb_substr') ? mb_substr($value, 0, 180, 'UTF-8') : substr($value, 0, 180);
                    $srcTag = $isJsonBody ? 'JSON:' . $key : (string)$key;
                    send_security_alert("INTRUSION DETECTED (WAF)", "ตรวจพบ Payload อันตรายในพารามิเตอร์: {$srcTag} | ข้อมูล: {$preview}", 'critical', 'BLOCKED 403');
                    ban_ip("ส่งข้อมูลอันตราย (WAF Triggered)");
                    http_response_code(403);
                    die('<h1>403 Forbidden</h1><p>Suspicious request detected.</p>');
                }
            }
        }
    }
}

// Run WAF on URI, GET, POST, COOKIE & JSON bodies
check_suspicious_uri();
check_suspicious_payload($_GET);
check_suspicious_payload($_POST);
check_suspicious_payload($_COOKIE);
$wafContentType = (string)($_SERVER['CONTENT_TYPE'] ?? '');
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && stripos($wafContentType, 'application/json') !== false) {
    $contentLen = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
    if ($contentLen >= 0 && $contentLen <= 262144) {
        $rawJsonBody = @file_get_contents('php://input');
        if (is_string($rawJsonBody) && $rawJsonBody !== '') {
            $parsedJsonBody = json_decode($rawJsonBody, true);
            if (is_array($parsedJsonBody)) {
                check_suspicious_payload($parsedJsonBody, true);
            }
        }
    }
}

// 3. File Upload Monitor (Blocks dangerous extensions, double extensions, and embedded <?php tags)
function digit_waf_inspect_upload(string $rawName, string $tmpPath = ''): void {
    $cleanName = trim(str_replace("\0", '', $rawName));
    if ($cleanName === '') return;

    $bad_extensions = [
        'php', 'php2', 'php3', 'php4', 'php5', 'php7', 'php8', 'phtml', 'phps', 'phar', 'pht',
        'inc', 'pl', 'py', 'cgi', 'shtml', 'asp', 'aspx', 'jsp', 'jspx', 'svg', 'exe', 'dll', 'sh', 'bat', 'cmd', 'htaccess'
    ];

    // Inspect EVERY dot-separated segment to catch double extensions (e.g. shell.php.jpg, shell.php.)
    $trimmed = rtrim($cleanName, ". \t\r\n");
    $parts = explode('.', strtolower(basename(str_replace('\\', '/', $trimmed))));
    $foundBadExt = '';
    if (count($parts) >= 2) {
        // Check all extensions after the base filename (parts[1..n])
        for ($i = 1; $i < count($parts); $i++) {
            $seg = trim($parts[$i]);
            if ($seg !== '' && in_array($seg, $bad_extensions, true)) {
                $foundBadExt = $seg;
                break;
            }
        }
    }
    if ($foundBadExt !== '') {
        send_security_alert(
            "DANGEROUS FILE UPLOAD",
            "พยายามอัปโหลดไฟล์อันตราย นามสกุล: .{$foundBadExt} (ไฟล์: {$cleanName})",
            'critical',
            'BLOCKED 403',
            ['filename' => $cleanName]
        );
        ban_ip("พยายามอัปโหลดไฟล์อันตราย (.{$foundBadExt})");
        http_response_code(403);
        die('Upload blocked.');
    }

    // Scan first 4KB of uploaded file for embedded PHP code tags (polyglot webshell protection)
    if ($tmpPath !== '' && is_file($tmpPath) && is_readable($tmpPath)) {
        $head = (string)@file_get_contents($tmpPath, false, null, 0, 4096);
        if ($head !== '' && preg_match('/<\?(?:php|=)\b/i', $head)) {
            send_security_alert(
                "DANGEROUS FILE UPLOAD",
                "ตรวจพบโค้ด PHP แฝงภายในไฟล์ที่อัปโหลด (ไฟล์: {$cleanName})",
                'critical',
                'BLOCKED 403',
                ['filename' => $cleanName]
            );
            ban_ip("พยายามอัปโหลดไฟล์แฝงโค้ด PHP");
            http_response_code(403);
            die('Upload blocked.');
        }
    }
}

if (!empty($_FILES)) {
    foreach ($_FILES as $file) {
        if (!is_array($file) || !isset($file['name'])) continue;
        if (is_array($file['name'])) {
            foreach ($file['name'] as $idx => $name) {
                $tmp = is_array($file['tmp_name'] ?? null) ? (string)($file['tmp_name'][$idx] ?? '') : '';
                digit_waf_inspect_upload((string)$name, $tmp);
            }
        } else {
            digit_waf_inspect_upload((string)$file['name'], (string)($file['tmp_name'] ?? ''));
        }
    }
}

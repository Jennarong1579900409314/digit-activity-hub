<?php
require_once __DIR__ . '/../../config/security.php';
if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: ../login.php');
    exit;
}

$currentAdminUser = trim((string)($_SESSION['admin_user'] ?? $_SESSION['admin_username'] ?? ''));
$canAccessSecurity = ($currentAdminUser === 'D.crru');

if (!$canAccessSecurity) {
    http_response_code(403);
    exit('คุณไม่มีสิทธิ์เข้าถึงหน้าศูนย์เฝ้าระวังและบันทึกการโจมตี (สงวนสิทธิ์เฉพาะไอดี D.crru เท่านั้น)');
}

require_once __DIR__ . '/../../config/database.php';

header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$myDiag = function_exists('get_client_ip_diagnostics')
    ? get_client_ip_diagnostics()
    : ['real_ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown', 'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? 'unknown', 'forwarded_for' => '', 'via_proxy' => false];

// Handle POST Actions (Manual Ban, Unban, Add Historical LINE Incident, Review Status, Clear Logs)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_admin_post_csrf();
    $act = trim((string)($_POST['action'] ?? ''));
    $flash = ['type' => 'success', 'msg' => 'ดำเนินการเรียบร้อยแล้ว'];

    if ($act === 'manual_ban') {
        $targetIp = trim((string)($_POST['ip'] ?? ''));
        $minutes = (int)($_POST['minutes'] ?? 60);
        $reason = trim((string)($_POST['reason'] ?? 'แบนโดยผู้ดูแลระบบ'));
        if ($targetIp === '' || !filter_var($targetIp, FILTER_VALIDATE_IP)) {
            $flash = ['type' => 'error', 'msg' => 'รูปแบบ IP Address ไม่ถูกต้อง'];
        } elseif ($targetIp === $myDiag['real_ip'] || in_array($targetIp, ['127.0.0.1', '::1'], true)) {
            $flash = ['type' => 'error', 'msg' => 'ไม่สามารถแบน IP ของเครื่องที่กำลังใช้งานอยู่ได้'];
        } elseif (!empty($myDiag['via_proxy']) && $targetIp === $myDiag['remote_addr']) {
            $flash = ['type' => 'error', 'msg' => "ไม่สามารถแบน IP {$targetIp} ได้ เนื่องจากเป็น Reverse Proxy กลางของเซิร์ฟเวอร์ (จะกระทบผู้ใช้ทุกคน)"];
        } else {
            if (manual_ban_ip($targetIp, $minutes, $reason !== '' ? $reason : 'แบนโดยผู้ดูแลระบบ')) {
                $durText = $minutes <= 0 ? 'ถาวร' : ($minutes >= 1440 ? round($minutes / 1440, 1) . ' วัน' : ($minutes >= 60 ? round($minutes / 60, 1) . ' ชั่วโมง' : $minutes . ' นาที'));
                record_security_event('MANUAL IP BAN', "แบน IP {$targetIp} ({$durText}) โดย " . ($_SESSION['admin_user'] ?? 'admin') . " — เหตุผล: " . ($reason ?: '-'), 'high', 'BANNED', ['target_ip' => $targetIp]);
                $flash = ['type' => 'success', 'msg' => "แบน IP {$targetIp} ({$durText}) เรียบร้อยแล้ว"];
            } else {
                $flash = ['type' => 'error', 'msg' => 'ไม่สามารถแบน IP นี้ได้'];
            }
        }
    } elseif ($act === 'unban_ip') {
        $targetIp = trim((string)($_POST['ip'] ?? ''));
        if ($targetIp !== '' && unban_ip($targetIp)) {
            if (function_exists('record_security_event')) {
                record_security_event('MANUAL IP UNBAN', "ปลดแบน IP {$targetIp} โดย " . ($_SESSION['admin_user'] ?? 'admin'), 'low', 'UNBANNED', ['target_ip' => $targetIp]);
            }
            $flash = ['type' => 'success', 'msg' => "ปลดแบน IP {$targetIp} เรียบร้อยแล้ว"];
        } else {
            $flash = ['type' => 'warning', 'msg' => 'ไม่พบ IP นี้ในรายการแบน'];
        }
    } elseif ($act === 'delete_event') {
        $evtId = trim((string)($_POST['event_id'] ?? ''));
        $srcKey = trim((string)($_POST['source_key'] ?? 'waf'));
        $delKey = trim((string)($_POST['delete_key'] ?? ''));
        $tIp = trim((string)($_POST['target_ip'] ?? ''));
        $eType = strtoupper(trim((string)($_POST['event_type'] ?? '')));
        $deleted = false;

        if (in_array($srcKey, ['waf', 'line_hook', 'historical'], true) && $evtId !== '' && function_exists('delete_security_event')) {
            $deleted = delete_security_event($evtId);
            // If deleting a login-attempt event, also clear its companion rate-limit key so it won't reappear
            if ($deleted && $tIp !== '' && strpos($eType, 'LOGIN') !== false && defined('LOGIN_ATTEMPTS_FILE') && function_exists('read_secure_json')) {
                $la = read_secure_json(LOGIN_ATTEMPTS_FILE);
                if (is_array($la) && isset($la[$tIp])) {
                    unset($la[$tIp]);
                    write_secure_json(LOGIN_ATTEMPTS_FILE, $la);
                }
            }
        } elseif ($srcKey === 'login_attempts' && defined('LOGIN_ATTEMPTS_FILE') && function_exists('read_secure_json')) {
            $la = read_secure_json(LOGIN_ATTEMPTS_FILE);
            if (is_array($la)) {
                if ($delKey !== '' && isset($la[$delKey])) {
                    unset($la[$delKey]);
                    write_secure_json(LOGIN_ATTEMPTS_FILE, $la);
                    $deleted = true;
                } elseif ($tIp !== '' && isset($la[$tIp])) {
                    unset($la[$tIp]);
                    write_secure_json(LOGIN_ATTEMPTS_FILE, $la);
                    $deleted = true;
                }
            }
        } elseif ($srcKey === 'db_reset' && preg_match('/^db_reset_(\d+)$/', $evtId, $mDb)) {
            try {
                $stmtDel = $pdo->prepare('DELETE FROM password_reset_failed_logs WHERE id = ?');
                $stmtDel->execute([(int)$mDb[1]]);
                $deleted = ($stmtDel->rowCount() > 0);
            } catch (Throwable $e) {}
        } elseif ($srcKey === 'bans_line') {
            if (strpos($evtId, 'ban_') === 0 && $tIp !== '' && function_exists('unban_ip')) {
                $deleted = unban_ip($tIp);
            } elseif (strpos($evtId, 'line_last_') === 0) {
                $lineLastFile = __DIR__ . '/../../cache/line_last_status.php';
                if (is_file($lineLastFile) && @unlink($lineLastFile)) {
                    $deleted = true;
                }
            }
        }

        $flash = $deleted
            ? ['type' => 'success', 'msg' => 'ลบรายการออกจากประวัติเรียบร้อยแล้ว']
            : ['type' => 'warning', 'msg' => 'ไม่พบรายการที่ต้องการลบ หรือรายการถูกลบไปแล้ว'];
    } elseif ($act === 'add_historical') {
        $timeRaw = trim((string)($_POST['time_th'] ?? date('Y-m-d H:i:s')));
        $tsParsed = strtotime($timeRaw) ?: time();
        $ipRaw = trim((string)($_POST['real_ip'] ?? '10.1.161.30'));
        $proxyRaw = trim((string)($_POST['remote_addr'] ?? '10.1.161.30'));
        append_historical_security_event([
            'ts' => $tsParsed,
            'time_th' => date('Y-m-d H:i:s', $tsParsed),
            'type' => trim((string)($_POST['type'] ?? 'DANGEROUS FILE UPLOAD')),
            'severity' => trim((string)($_POST['severity'] ?? 'critical')),
            'action_taken' => trim((string)($_POST['action_taken'] ?? 'BLOCKED 403')),
            'real_ip' => $ipRaw,
            'remote_addr' => $proxyRaw !== '' ? $proxyRaw : $ipRaw,
            'via_proxy' => ($proxyRaw !== '' && $proxyRaw !== $ipRaw),
            'method' => trim((string)($_POST['method'] ?? 'POST')),
            'url' => trim((string)($_POST['url'] ?? '/')),
            'details' => trim((string)($_POST['details'] ?? '')),
            'user_agent' => trim((string)($_POST['user_agent'] ?? 'Unknown Device')),
            'review_status' => trim((string)($_POST['review_status'] ?? 'verified_safe')),
        ]);
        $flash = ['type' => 'success', 'msg' => 'บันทึกเหตุการณ์การโจมตีย้อนหลังเข้าสู่ประวัติเรียบร้อยแล้ว'];
    } elseif ($act === 'set_review_status') {
        $evtId = trim((string)($_POST['event_id'] ?? ''));
        $rStatus = trim((string)($_POST['review_status'] ?? 'verified_safe'));
        if (update_security_event_review_status($evtId, $rStatus)) {
            $flash = ['type' => 'success', 'msg' => 'อัปเดตสถานะการตรวจสอบเหตุการณ์เรียบร้อยแล้ว'];
        } else {
            $flash = ['type' => 'warning', 'msg' => 'ไม่สามารถอัปเดตสถานะรายการนี้ได้'];
        }
    } elseif ($act === 'update_real_ip') {
        $evtId = trim((string)($_POST['event_id'] ?? ''));
        $newIp = trim((string)($_POST['real_ip'] ?? ''));
        if ($newIp === '' || !filter_var($newIp, FILTER_VALIDATE_IP)) {
            $flash = ['type' => 'error', 'msg' => 'รูปแบบ IP จริงไม่ถูกต้อง (กรุณากรอก IPv4/IPv6 ที่ถูกต้อง)'];
        } elseif (function_exists('update_security_event_real_ip') && update_security_event_real_ip($evtId, $newIp)) {
            $flash = ['type' => 'success', 'msg' => "อัปเดต IP ที่ใช้งานจริง ({$newIp}) เรียบร้อยแล้ว"];
        } else {
            $flash = ['type' => 'warning', 'msg' => 'ไม่สามารถอัปเดต IP จริงสำหรับรายการนี้ได้'];
        }
    } elseif ($act === 'clear_logs') {
        clear_security_attack_logs();
        $flash = ['type' => 'success', 'msg' => 'ล้างประวัติบันทึก WAF สดเรียบร้อยแล้ว (ข้อมูลในฐานข้อมูลยังคงอยู่)'];
    } elseif ($act === 'harden_perms') {
        if (DIRECTORY_SEPARATOR === '\\') {
            $flash = ['type' => 'success', 'msg' => 'เครื่องนี้เป็น Windows (WAMP) — ปุ่มล็อกสิทธิ์ chmod 600 จะทำงานจริงเมื่ออัปโหลดขึ้นเซิร์ฟเวอร์ Linux'];
        } else {
            $targets = [
                '.env' => __DIR__ . '/../../.env',
                'config/security_attack_logs.php' => __DIR__ . '/../../config/security_attack_logs.php',
                'config/banned_ips.php' => __DIR__ . '/../../config/banned_ips.php',
                'config/login_attempts.php' => __DIR__ . '/../../config/login_attempts.php',
                'config/api_rate_limits.php' => __DIR__ . '/../../config/api_rate_limits.php',
            ];
            $okList = [];
            $failList = [];
            foreach ($targets as $label => $path) {
                if (!is_file($path)) continue;
                if (@chmod($path, 0600)) {
                    $okList[] = $label;
                } else {
                    $failList[] = $label;
                }
            }
            if (!empty($okList) && empty($failList)) {
                $flash = ['type' => 'success', 'msg' => 'ล็อกสิทธิ์ไฟล์เป็น 0600 เรียบร้อยแล้ว (' . implode(', ', $okList) . ')'];
            } elseif (!empty($okList)) {
                $flash = ['type' => 'warning', 'msg' => 'ล็อกได้บางไฟล์ (' . implode(', ', $okList) . ') — กรุณาตั้งค่า chmod 600 เพิ่มเติมที่: ' . implode(', ', $failList)];
            } else {
                $flash = ['type' => 'error', 'msg' => 'PHP ไม่มีสิทธิ์เปลี่ยน chmod ไฟล์เหล่านี้ (เจ้าของไฟล์ต่าง user) กรุณาตั้งค่า chmod 600 .env ผ่าน cPanel / SSH'];
            }
        }
    }

    digit_prg_redirect('index.php', 'security_logs_flash', $flash);
}

// =========================================================================
// Aggregate Attack & Security Records from ALL Server Sources
// 1. Live WAF & Attack Log (config/security_attack_logs.php)
// 2. Database Failed Password Reset / Identity Brute-Force (password_reset_failed_logs)
// 3. Active Login Attempts & Lockouts (config/login_attempts.php)
// 4. Active Banned IPs (config/banned_ips.php) & LINE Last WAF Status
// =========================================================================
if (function_exists('ensure_historical_security_seed')) {
    ensure_historical_security_seed();
}
if (function_exists('cleanup_duplicate_security_attack_logs')) {
    cleanup_duplicate_security_attack_logs();
}
$wafLogs = function_exists('read_security_attack_logs') ? read_security_attack_logs() : [];
$activeBans = function_exists('get_active_banned_ips') ? get_active_banned_ips() : [];
$mergedLogs = [];
$sourceCounts = ['waf' => 0, 'line_hook' => 0, 'db_reset' => 0, 'login_attempts' => 0, 'bans_line' => 0];

// Source 1: WAF Real-time, LINE-Intercepted & Historical logs
foreach ($wafLogs as $w) {
    $rawSrc = (string)($w['source'] ?? '');
    if ($rawSrc === 'line_hook') {
        $w['source_key'] = 'line_hook';
        $w['source_label'] = 'ระบบแจ้งเตือนอัตโนมัติ' . (!empty($w['line_source']) ? (' (' . $w['line_source'] . ')') : '');
        $sourceCounts['line_hook']++;
    } elseif ($rawSrc === 'historical') {
        $w['source_key'] = 'historical';
        $w['source_label'] = 'บันทึกย้อนหลัง';
        $sourceCounts['waf']++;
    } else {
        $w['source_key'] = 'waf';
        $w['source_label'] = 'WAF อัตโนมัติ';
        $sourceCounts['waf']++;
    }
    $w['editable_review'] = true;
    $mergedLogs[] = $w;
}

// Source 2: Historical DB table password_reset_failed_logs
try {
    $stmtReset = $pdo->query("
        SELECT id, student_id, student_name, masked_cid_input, reason, attempt_count, is_blocked, ip_address, user_agent, created_at
        FROM password_reset_failed_logs
        ORDER BY id DESC
        LIMIT 200
    ");
    if ($stmtReset) {
        foreach ($stmtReset->fetchAll(PDO::FETCH_ASSOC) as $r) {
            $ts = strtotime((string)($r['created_at'] ?? '')) ?: 0;
            $ipAddr = trim((string)($r['ip_address'] ?? 'unknown')) ?: 'unknown';
            $isBlocked = !empty($r['is_blocked']);
            $attCount = (int)($r['attempt_count'] ?? 1);
            $sid = trim((string)($r['student_id'] ?? '-'));
            $reason = trim((string)($r['reason'] ?? 'ยืนยันตัวตนขอรีเซ็ตรหัสผ่านไม่ผ่าน'));
            $mergedLogs[] = [
                'id' => 'db_reset_' . (int)$r['id'],
                'ts' => $ts,
                'time_th' => (string)($r['created_at'] ?? '-'),
                'type' => $isBlocked ? 'PASSWORD RESET LOCKED' : 'PASSWORD RESET FAILED',
                'severity' => $isBlocked ? 'high' : 'medium',
                'action_taken' => $isBlocked ? 'LOCKED 429' : 'DENIED',
                'real_ip' => $ipAddr,
                'remote_addr' => $ipAddr,
                'forwarded_for' => '',
                'via_proxy' => false,
                'is_campus' => function_exists('is_campus_network_ip') ? is_campus_network_ip($ipAddr) : false,
                'method' => 'POST',
                'url' => '/api/request_password_reset.php',
                'details' => "รหัส นศ.: {$sid} | เหตุผล: {$reason} (ผิดครั้งที่ {$attCount})",
                'user_agent' => (string)($r['user_agent'] ?? '-'),
                'source_key' => 'db_reset',
                'source_label' => 'DB รีเซ็ตรหัสผ่าน',
                'editable_review' => false,
                'review_status' => $isBlocked ? 'verified_safe' : 'pending',
            ];
            $sourceCounts['db_reset']++;
        }
    }
} catch (Throwable $e) {}

// Source 3: Active failed login attempts file (config/login_attempts.php)
if (defined('LOGIN_ATTEMPTS_FILE') && function_exists('read_secure_json')) {
    $loginData = read_secure_json(LOGIN_ATTEMPTS_FILE);
    if (is_array($loginData)) {
        $maxAtt = defined('LOGIN_MAX_FAILED_ATTEMPTS') ? LOGIN_MAX_FAILED_ATTEMPTS : 5;
        foreach ($loginData as $lKey => $lVal) {
            if (!is_array($lVal)) continue;
            $att = (int)($lVal['attempts'] ?? 0);
            $lts = (int)($lVal['lockout_time'] ?? 0);
            if ($att <= 0 || $lts <= 0) continue;
            // Extract IP from key formats: "1.2.3.4", "login_1.2.3.4_66123", "pwd_reset_ip_1.2.3.4", "1.2.3.4|alumni_login"
            $parsedIp = 'unknown';
            if (preg_match('/(\d{1,3}(?:\.\d{1,3}){3}|[0-9a-f:]{4,})/i', (string)$lKey, $mIp) && filter_var($mIp[1], FILTER_VALIDATE_IP)) {
                $parsedIp = $mIp[1];
            }
            $isLocked = ($att >= $maxAtt) && ((time() - $lts) < (defined('LOGIN_LOCKOUT_DURATION_SECONDS') ? LOGIN_LOCKOUT_DURATION_SECONDS : 180));
            $mergedLogs[] = [
                'id' => 'la_' . md5((string)$lKey . '_' . $lts),
                'ts' => $lts,
                'time_th' => date('Y-m-d H:i:s', $lts),
                'type' => $isLocked ? 'BRUTE-FORCE LOCKED' : 'LOGIN FAILED ATTEMPT',
                'severity' => $isLocked ? 'high' : 'medium',
                'action_taken' => $isLocked ? 'LOCKED 429' : 'MONITORED',
                'real_ip' => $parsedIp,
                'remote_addr' => $parsedIp,
                'forwarded_for' => '',
                'via_proxy' => false,
                'is_campus' => function_exists('is_campus_network_ip') ? is_campus_network_ip($parsedIp) : false,
                'method' => 'POST',
                'url' => '/admin/login.php',
                'details' => "พยายามเข้าสู่ระบบผิดพลาด {$att} ครั้ง (Key: {$lKey})",
                'user_agent' => 'บันทึกจากระบบจำกัดความถี่ล็อกอิน',
                'source_key' => 'login_attempts',
                'source_label' => 'Login Rate Limit',
                'delete_key' => (string)$lKey,
                'editable_review' => false,
                'review_status' => $isLocked ? 'verified_safe' : 'pending',
            ];
            $sourceCounts['login_attempts']++;
        }
    }
}

// Source 4: Active Banned IPs not yet listed in WAF log + LINE last WAF status
$existingWafIps = [];
foreach ($wafLogs as $w) {
    if (!empty($w['real_ip'])) $existingWafIps[(string)$w['real_ip']] = true;
}
foreach ($activeBans as $bip => $binfo) {
    if (isset($existingWafIps[(string)$bip])) continue;
    $bts = (int)($binfo['banned_at'] ?? time());
    $mergedLogs[] = [
        'id' => 'ban_' . md5((string)$bip . '_' . $bts),
        'ts' => $bts,
        'time_th' => date('Y-m-d H:i:s', $bts),
        'type' => !empty($binfo['manual']) ? 'MANUAL IP BAN' : 'BANNED IP',
        'severity' => 'critical',
        'action_taken' => 'BANNED',
        'real_ip' => (string)$bip,
        'remote_addr' => (string)$bip,
        'forwarded_for' => '',
        'via_proxy' => false,
        'is_campus' => function_exists('is_campus_network_ip') ? is_campus_network_ip((string)$bip) : false,
        'method' => 'ALL',
        'url' => '/',
        'details' => (string)($binfo['reason'] ?? 'ถูกแบนโดย WAF'),
        'user_agent' => 'ระบบแบน IP อัตโนมัติ',
        'source_key' => 'bans_line',
        'source_label' => 'รายการแบน IP',
        'editable_review' => false,
        'review_status' => 'verified_safe',
    ];
    $sourceCounts['bans_line']++;
}

// Check cache/line_last_status.php for last LINE WAF alert if not yet in WAF log
$lineLastFile = __DIR__ . '/../../cache/line_last_status.php';
if (is_file($lineLastFile)) {
    $rawLine = (string)@file_get_contents($lineLastFile);
    $jsonLine = preg_replace('/^<\?php\b[^?]*\?>\s*/i', '', $rawLine);
    $lineInfo = json_decode((string)$jsonLine, true);
    if (is_array($lineInfo) && stripos((string)($lineInfo['source'] ?? ''), 'WAF:') === 0) {
        $lTime = (string)($lineInfo['time'] ?? '');
        $lTs = strtotime($lTime) ?: 0;
        $alreadyLogged = false;
        foreach ($wafLogs as $w) {
            if (abs(((int)($w['ts'] ?? 0)) - $lTs) <= 120) {
                $alreadyLogged = true;
                break;
            }
        }
        if (!$alreadyLogged && $lTs > 0) {
            $wafType = substr((string)$lineInfo['source'], 4);
            $mergedLogs[] = [
                'id' => 'line_last_' . $lTs,
                'ts' => $lTs,
                'time_th' => $lTime,
                'type' => $wafType ?: 'WAF ALERT',
                'severity' => 'critical',
                'action_taken' => 'BLOCKED 403',
                'real_ip' => 'ดูรายละเอียดในประวัติเดิม',
                'remote_addr' => '',
                'forwarded_for' => '',
                'via_proxy' => false,
                'is_campus' => false,
                'method' => 'POST',
                'url' => '/',
                'details' => 'เหตุการณ์ WAF ล่าสุดก่อนอัปเดตตัวเก็บ Log (' . (string)$lineInfo['source'] . ')',
                'user_agent' => 'System Security Status',
                'source_key' => 'bans_line',
                'source_label' => 'บันทึกระบบล่าสุด',
                'editable_review' => false,
                'review_status' => 'verified_safe',
            ];
            $sourceCounts['bans_line']++;
        }
    }
}

// Automatically deduplicate across all merged sources & sort newest-first
if (function_exists('deduplicate_security_events')) {
    $mergedLogs = deduplicate_security_events($mergedLogs);
} else {
    usort($mergedLogs, static fn($a, $b) => ((int)($b['ts'] ?? 0)) <=> ((int)($a['ts'] ?? 0)));
}

// Recalculate source counts after deduplication so KPIs match the table 100%
$sourceCounts = ['waf' => 0, 'line_hook' => 0, 'db_reset' => 0, 'login_attempts' => 0, 'bans_line' => 0];
foreach ($mergedLogs as $ml) {
    $sk = (string)($ml['source_key'] ?? 'waf');
    if ($sk === 'line_hook') $sourceCounts['line_hook']++;
    elseif ($sk === 'db_reset') $sourceCounts['db_reset']++;
    elseif ($sk === 'login_attempts') $sourceCounts['login_attempts']++;
    elseif ($sk === 'bans_line') $sourceCounts['bans_line']++;
    else $sourceCounts['waf']++;
}

// Helper: Detect legacy records that only captured the server's Reverse Proxy IP (before Real-IP logging was enabled)
function digit_is_proxy_only_record(array $row, array $myDiag): bool {
    $realIp = trim((string)($row['real_ip'] ?? ''));
    $remoteIp = trim((string)($row['remote_addr'] ?? ''));
    $fwd = (string)($row['forwarded_for'] ?? '');
    if ($realIp === '') return false;
    if (strpos($fwd, 'ก่อนเปิดระบบดึง Real IP') !== false && ($remoteIp === '' || $realIp === $remoteIp)) {
        return true;
    }
    if (!empty($myDiag['via_proxy']) && !empty($myDiag['remote_addr']) && $realIp === $myDiag['remote_addr'] && ($remoteIp === '' || $remoteIp === $realIp)) {
        return true;
    }
    return false;
}

// Helper: Determine clear Thai Defense Status Badge for each row
function digit_sec_status_badge(array $row, array $activeBans): array {
    $realIp = (string)($row['real_ip'] ?? '');
    $act = strtoupper((string)($row['action_taken'] ?? ''));
    $type = strtoupper((string)($row['type'] ?? ''));
    $rev = (string)($row['review_status'] ?? 'pending');

    if ($realIp !== '' && isset($activeBans[$realIp])) {
        return ['label' => 'ถูกแบนอยู่ (Blocked IP)', 'cls' => 'sec-status-banned', 'icon' => 'ph-prohibit', 'desc' => 'IP นี้ถูกบล็อกการเข้าถึงอยู่'];
    }
    if (strpos($act, '403') !== false || strpos($act, 'BLOCK') !== false || strpos($type, 'UPLOAD') !== false || strpos($type, 'WAF') !== false) {
        return ['label' => 'ป้องกันสำเร็จ (บล็อก 403)', 'cls' => 'sec-status-blocked', 'icon' => 'ph-shield-check', 'desc' => 'สกัดกั้นก่อนเข้าระบบ ไม่มีไฟล์/คำสั่งหลุด'];
    }
    if (strpos($act, '429') !== false || strpos($act, 'LOCK') !== false || strpos($type, 'LOCKED') !== false || strpos($type, 'RATE') !== false) {
        return ['label' => 'ระงับชั่วคราว (ล็อก 429)', 'cls' => 'sec-status-locked', 'icon' => 'ph-lock-key', 'desc' => 'ล็อกชั่วคราวป้องกันการสุ่มรหัส/ยิงถี่'];
    }
    if (strpos($act, 'LOGGED IN') !== false) {
        return ['label' => 'เข้าสู่ระบบสำเร็จ (Audit)', 'cls' => 'sec-badge-medium', 'icon' => 'ph-sign-in', 'desc' => 'บันทึกการเข้าสู่ระบบอัตโนมัติ'];
    }
    if (strpos($act, 'UNBAN') !== false || strpos($type, 'UNBAN') !== false) {
        return ['label' => 'ปลดแบนโดยแอดมิน (Audit)', 'cls' => 'sec-badge-medium', 'icon' => 'ph-lock-open', 'desc' => 'ผู้ดูแลปลดแบน IP นี้แล้ว'];
    }
    if (strpos($act, 'BAN') !== false) {
        return ['label' => 'ประวัติการแบน (บันทึกแล้ว)', 'cls' => 'sec-status-warn', 'icon' => 'ph-clock-countdown', 'desc' => 'เคยถูกแบนและบันทึกประวัติไว้ในระบบแล้ว'];
    }
    if ($rev === 'verified_safe') {
        return ['label' => 'ตรวจสอบแล้ว / ปลอดภัย', 'cls' => 'sec-status-blocked', 'icon' => 'ph-check-circle', 'desc' => 'ผู้ดูแลตรวจสอบแล้วไม่พบผลกระทบ'];
    }
    return ['label' => 'ปฏิเสธคำขอ (เฝ้าระวัง)', 'cls' => 'sec-status-warn', 'icon' => 'ph-warning-circle', 'desc' => 'ปฏิเสธคำขอแล้ว ระบบกำลังเฝ้าระวัง'];
}

// Export CSV for IT Center / Forensic Report
if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="digit_security_attack_logs_' . date('Ymd_His') . '.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['เวลา (ไทย)', 'แหล่งข้อมูล', 'ประเภทเหตุการณ์', 'สถานะการป้องกัน', 'การจัดการ', 'IP จริง (Real IP)', 'TCP / Proxy IP', 'Proxy Headers', 'Method', 'URL', 'รายละเอียด', 'อุปกรณ์ (User-Agent)']);
    $safeCsv = static function ($v): string {
        $s = (string)$v;
        if ($s !== '' && in_array($s[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'" . $s;
        }
        return $s;
    };
    foreach ($mergedLogs as $row) {
        $stBadge = digit_sec_status_badge($row, $activeBans);
        $isProxyOnly = digit_is_proxy_only_record($row, $myDiag);
        $csvRealIp = $isProxyOnly ? 'ยังไม่ทราบ IP จริง (บันทึกก่อนเปิดระบบดึง Real IP)' : (string)($row['real_ip'] ?? '');
        $csvProxyIp = $isProxyOnly ? (string)($row['remote_addr'] ?: ($row['real_ip'] ?? '')) : (string)($row['remote_addr'] ?? '');
        fputcsv($out, [
            $safeCsv($row['time_th'] ?? ''),
            $safeCsv($row['source_label'] ?? ''),
            $safeCsv($row['type'] ?? ''),
            $safeCsv($stBadge['label']),
            $safeCsv($row['action_taken'] ?? ''),
            $safeCsv($csvRealIp),
            $safeCsv($csvProxyIp),
            $safeCsv($row['forwarded_for'] ?? ''),
            $safeCsv($row['method'] ?? ''),
            $safeCsv($row['url'] ?? ''),
            $safeCsv($row['details'] ?? ''),
            $safeCsv($row['user_agent'] ?? ''),
        ]);
    }
    fclose($out);
    exit;
}

$flash = digit_prg_pull_flash('security_logs_flash');
$csrfToken = generate_csrf_token();

// Aggregate KPI stats across all merged logs
$now = time();
$totalEvents = count($mergedLogs);
$last24hCount = 0;
$blockedCount = 0;
$banHistoryCount = 0;
$uniqueIps = [];
foreach ($mergedLogs as $row) {
    $ts = (int)($row['ts'] ?? 0);
    if ($ts >= ($now - 86400)) {
        $last24hCount++;
    }
    $act = strtoupper((string)($row['action_taken'] ?? ''));
    $rType = strtoupper((string)($row['type'] ?? ''));
    if (strpos($act, 'BLOCK') !== false || strpos($act, '403') !== false || strpos($act, 'LOCK') !== false || (strpos($act, 'BAN') !== false && strpos($act, 'UNBAN') === false)) {
        $blockedCount++;
    }
    if (in_array($rType, ['AUTO IP BAN', 'BANNED IP', 'MANUAL IP BAN'], true)) {
        $banHistoryCount++;
    }
    $rip = (string)($row['real_ip'] ?? '');
    if ($rip !== '' && filter_var($rip, FILTER_VALIDATE_IP) && !digit_is_proxy_only_record($row, $myDiag)) {
        $uniqueIps[$rip] = true;
    }
}
$activeBanCount = count($activeBans);

// =========================================================================
// Server Security Hardening Health Checks (Zero-Risk Inspection)
// =========================================================================
$isWindowsHost = (DIRECTORY_SEPARATOR === '\\');
$envFilePath = __DIR__ . '/../../.env';
$envExists = is_file($envFilePath);
$envPermOctal = $envExists ? substr(sprintf('%o', @fileperms($envFilePath)), -4) : 'N/A';
$envWorldReadable = (!$isWindowsHost && $envExists && ((@fileperms($envFilePath) & 0x0004) !== 0));
$envPermOk = !$envExists || $isWindowsHost || !$envWorldReadable;

$rootHtContent = is_file(__DIR__ . '/../../.htaccess') ? (string)@file_get_contents(__DIR__ . '/../../.htaccess') : '';
$rootHtOk = ($rootHtContent !== '' && strpos($rootHtContent, 'api/controllers') !== false && stripos($rootHtContent, '.env') !== false && stripos($rootHtContent, 'Require all denied') !== false);

$uploadsHtContent = is_file(__DIR__ . '/../../uploads/.htaccess') ? (string)@file_get_contents(__DIR__ . '/../../uploads/.htaccess') : '';
$uploadsHtOk = ($uploadsHtContent !== '' && stripos($uploadsHtContent, 'php_flag engine off') !== false && stripos($uploadsHtContent, 'Require all denied') !== false);

$configHtContent = is_file(__DIR__ . '/../../config/.htaccess') ? (string)@file_get_contents(__DIR__ . '/../../config/.htaccess') : '';
$configHtOk = ($configHtContent !== '' && stripos($configHtContent, 'Require all denied') !== false);

$dispErrRaw = strtolower(trim((string)ini_get('display_errors')));
$dispErrOff = ($dispErrRaw === '' || $dispErrRaw === '0' || $dispErrRaw === 'off' || $dispErrRaw === 'false');

$wafFileContent = is_file(__DIR__ . '/../../config/security_monitor.php') ? (string)@file_get_contents(__DIR__ . '/../../config/security_monitor.php') : '';
$lineFileContent = is_file(__DIR__ . '/../../config/line_notify.php') ? (string)@file_get_contents(__DIR__ . '/../../config/line_notify.php') : '';
$wafHardenedOk = ($wafFileContent !== '' && strpos($wafFileContent, 'check_suspicious_uri') !== false && strpos($wafFileContent, 'array_reverse($hops)') !== false)
    && ($lineFileContent !== '' && strpos($lineFileContent, 'captureSecurityEventFromLineAlert') !== false);

$secHealthChecks = [
    [
        'title' => 'สิทธิ์ไฟล์ความลับ (.env)',
        'ok' => $envPermOk,
        'warn_only' => false,
        'status' => !$envExists ? 'ไม่พบไฟล์ใน webroot' : ($isWindowsHost ? 'Windows Dev (' . $envPermOctal . ')' : ($envPermOk ? 'ปลอดภัย (' . $envPermOctal . ')' : 'เปิดอ่านได้ (' . $envPermOctal . ')')),
        'detail' => $envWorldReadable ? 'ไฟล์ .env มีสิทธิ์ world-readable — กดปุ่มล็อกเป็น 600 ด้านขวา' : 'จำกัดสิทธิ์อ่านเฉพาะเจ้าของไฟล์ / ไม่เปิดเผยต่อผู้ใช้ระบบอื่น',
    ],
    [
        'title' => 'เกราะ .htaccess หลัก (.env & API)',
        'ok' => $rootHtOk,
        'warn_only' => false,
        'status' => $rootHtOk ? 'พร้อมทำงาน' : 'ไม่สมบูรณ์',
        'detail' => 'บล็อกการเข้าถึง .env, .git, config/, api/controllers/ และปิด Directory Indexing',
    ],
    [
        'title' => 'เกราะโฟลเดอร์ uploads/',
        'ok' => $uploadsHtOk,
        'warn_only' => false,
        'status' => $uploadsHtOk ? 'ปิดรัน PHP แล้ว' : 'ไม่สมบูรณ์',
        'detail' => 'เปิดใช้ php_flag engine off + บล็อกไฟล์ .php/.phtml/.svg/.html ในทุกโฟลเดอร์อัปโหลด',
    ],
    [
        'title' => 'เกราะโฟลเดอร์ config/',
        'ok' => $configHtOk,
        'warn_only' => false,
        'status' => $configHtOk ? 'บล็อก 403 ทั้งโฟลเดอร์' : 'ไม่สมบูรณ์',
        'detail' => 'ปฏิเสธคำขอ HTTP ตรงเข้าไฟล์ตั้งค่า Log และฐานข้อมูลทุกไฟล์',
    ],
    [
        'title' => 'ปิดการแสดง PHP Error (display_errors)',
        'ok' => $dispErrOff,
        'warn_only' => false,
        'status' => $dispErrOff ? 'ปิดแล้ว (Off)' : 'เปิดอยู่ (On)',
        'detail' => 'ป้องกันการรั่วไหลของพาธเซิร์ฟเวอร์และสแต็กเทรซต่อผู้โจมตี',
    ],
    [
        'title' => 'WAF เชิงลึก + บันทึกอัตโนมัติ + Anti-Spoof IP',
        'ok' => $wafHardenedOk,
        'warn_only' => false,
        'status' => $wafHardenedOk ? 'เวอร์ชันป้องกันเต็มรูปแบบ' : 'ยังไม่ครบชุด',
        'detail' => 'ตรวจจับ Dotfile/JSON/Double-Ext Upload, กันปลอม IP และบันทึกเหตุการณ์ความปลอดภัยอัตโนมัติ',
    ],
];
$secHealthPassCount = count(array_filter($secHealthChecks, static fn($c) => !empty($c['ok'])));
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
    <title>ประวัติการโจมตี &amp; ความปลอดภัย | DIGIT.ADMIN</title>
    <link rel="stylesheet" href="../../assets/css/style.css?v=<?= @filemtime(__DIR__ . '/../../assets/css/style.css') ?: '1' ?>">
    <script src="https://unpkg.com/@phosphor-icons/web@2.1.2/src/index.js" integrity="sha384-J7cw2fbG1T4C5MirTVUxsZGaMfw2m0XsCgOQEqUvB1OF9VIsHWuZF1GmyVRzs7eu" crossorigin="anonymous"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11.26.26/dist/sweetalert2.all.min.js" integrity="sha384-YSynQEAHJheMtXcWX0UbcX9moVoO5lqUapIunmQ0nJIYuYW3CdpHh4ckF/Loiasx" crossorigin="anonymous"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Outfit:wght@600;700;800&family=Prompt:wght@300;400;500;600;700&display=swap');
        body { font-family: 'Prompt', sans-serif; background: #f8fafc; color: #0f172a; }
        .font-outfit { font-family: 'Outfit', sans-serif; }
        .sec-kpi-grid {
            display: grid;
            grid-template-columns: repeat(1, minmax(0, 1fr));
            gap: 14px;
        }
        @media (min-width: 640px) { .sec-kpi-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
        @media (min-width: 1100px) { .sec-kpi-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
        .sec-top-split {
            display: grid;
            grid-template-columns: minmax(0, 1fr);
            gap: 16px;
        }
        @media (min-width: 1024px) { .sec-top-split { grid-template-columns: minmax(0, 1.05fr) minmax(0, 0.95fr); } }
        .sec-card {
            background: #ffffff;
            border: 1px solid #e2e8f0;
            border-radius: 20px;
            box-shadow: 0 2px 10px -4px rgba(15, 23, 42, 0.05);
        }
        .sec-chip {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 13px;
            border-radius: 999px;
            border: 1px solid #e2e8f0;
            background: #ffffff;
            color: #475569;
            font-size: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .sec-chip:hover { border-color: #94a3b8; color: #0f172a; }
        .sec-chip.is-active { background: #0f172a; border-color: #0f172a; color: #ffffff; }
        .sec-table { width: 100%; border-collapse: collapse; font-size: 13px; }
        .sec-table th {
            text-align: left;
            padding: 11px 14px;
            font-size: 11.5px;
            font-weight: 700;
            color: #64748b;
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            white-space: nowrap;
        }
        .sec-table td {
            padding: 11px 14px;
            border-bottom: 1px solid #f1f5f9;
            vertical-align: top;
        }
        .sec-table tbody tr:hover td { background: #f8fafc; }
        .sec-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 3px 9px;
            border-radius: 999px;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
        }
        .sec-badge-critical { background: #fff1f2; color: #be123c; border: 1px solid #fecdd3; }
        .sec-badge-high { background: #fff7ed; color: #c2410c; border: 1px solid #fed7aa; }
        .sec-badge-medium { background: #eff6ff; color: #1d4ed8; border: 1px solid #bfdbfe; }
        .sec-badge-ok { background: #ecfdf5; color: #047857; border: 1px solid #a7f3d0; }
        .sec-badge-muted { background: #f1f5f9; color: #475569; border: 1px solid #e2e8f0; }

        /* Clear Defense Status Pills */
        .sec-status-blocked { background: #ecfdf5; color: #047857; border: 1px solid #6ee7b7; }
        .sec-status-banned { background: #fef2f2; color: #b91c1c; border: 1px solid #fca5a5; }
        .sec-status-locked { background: #fff7ed; color: #c2410c; border: 1px solid #fdba74; }
        .sec-status-warn { background: #fefce8; color: #a16207; border: 1px solid #fde047; }

        .sec-input {
            width: 100%;
            height: 38px;
            padding: 0 12px;
            border-radius: 11px;
            border: 1px solid #cbd5e1;
            background: #ffffff;
            color: #0f172a;
            font-size: 13px;
            outline: none;
        }
        .sec-input:focus { border-color: #4f46e5; box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.12); }
    </style>
</head>
<body class="bg-slate-50 text-slate-900 min-h-screen flex">
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="flex-1 min-w-0 flex flex-col">
        <main class="flex-1 p-4 sm:p-6 lg:p-8 max-w-[1560px] w-full mx-auto space-y-5">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="flex items-center gap-3.5 min-w-0">
                    <div class="w-12 h-12 rounded-2xl bg-gradient-to-br from-rose-600 to-orange-500 text-white flex items-center justify-center shadow-md shrink-0">
                        <i class="ph-fill ph-shield-warning text-2xl"></i>
                    </div>
                    <div class="min-w-0">
                        <h1 class="text-xl sm:text-2xl font-extrabold text-slate-900 m-0 leading-tight">ศูนย์เฝ้าระวังและบันทึกการโจมตี (Security &amp; Attack Logs)</h1>
                        <p class="text-xs sm:text-sm text-slate-500 m-0 mt-0.5">
                            บันทึกอัตโนมัติทุกครั้งที่ <strong>WAF ทำงาน</strong> หรือ <strong>ตรวจพบความผิดปกติ</strong> + ฐานข้อมูลรีเซ็ตรหัส พร้อมแสดง <strong>IP จริง</strong> และ <strong>สถานะกำกับ</strong>
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2">
                    <button type="button" onclick="openImportIncidentModal()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-amber-50 border border-amber-200 text-xs font-bold text-amber-800 hover:bg-amber-100 cursor-pointer">
                        <i class="ph-bold ph-plus-circle"></i> บันทึกเหตุการณ์ย้อนหลัง
                    </button>
                    <a href="index.php" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-bold text-slate-700 hover:bg-slate-50 no-underline">
                        <i class="ph-bold ph-arrows-clockwise"></i> รีเฟรช
                    </a>
                    <a href="index.php?export=csv" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-indigo-600 text-white text-xs font-bold hover:bg-indigo-700 no-underline shadow-sm">
                        <i class="ph-bold ph-file-csv"></i> ส่งออก CSV (ส่งศูนย์คอมฯ)
                    </a>
                    <?php if (count($wafLogs) > 0): ?>
                    <form method="POST" id="clearLogsForm" class="inline">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="clear_logs">
                        <button type="button" onclick="confirmClearLogs()" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-rose-50 border border-rose-200 text-xs font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                            <i class="ph-bold ph-trash"></i> ล้างบันทึก WAF
                        </button>
                    </form>
                    <?php endif; ?>
                </div>
            </div>

            <?php if (!empty($flash['msg'])): ?>
            <div class="px-4 py-3 rounded-2xl border text-sm font-semibold flex items-center gap-2.5 <?= ($flash['type'] ?? '') === 'error' ? 'bg-rose-50 border-rose-200 text-rose-700' : 'bg-emerald-50 border-emerald-200 text-emerald-700' ?>">
                <i class="ph-fill <?= ($flash['type'] ?? '') === 'error' ? 'ph-warning-circle' : 'ph-check-circle' ?> text-lg"></i>
                <span><?= htmlspecialchars((string)$flash['msg'], ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <?php endif; ?>

            <!-- KPI Cards -->
            <div class="sec-kpi-grid">
                <div class="sec-card p-4">
                    <div class="text-xs font-semibold text-slate-500">เหตุการณ์ที่ดึงมาทั้งหมด</div>
                    <div class="font-outfit text-3xl font-extrabold text-slate-900 mt-1"><?= number_format($totalEvents) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">
                        WAF / ระบบอัตโนมัติ <?= $sourceCounts['waf'] + $sourceCounts['line_hook'] ?> • DB <?= $sourceCounts['db_reset'] ?> (<?= count($uniqueIps) ?> IP จริง)
                    </div>
                </div>
                <div class="sec-card p-4">
                    <div class="text-xs font-semibold text-slate-500">เหตุการณ์ใน 24 ชม. ล่าสุด</div>
                    <div class="font-outfit text-3xl font-extrabold text-amber-600 mt-1"><?= number_format($last24hCount) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">อัปเดตอัตโนมัติแบบ Real-time ตามเวลาไทย</div>
                </div>
                <div class="sec-card p-4">
                    <div class="text-xs font-semibold text-slate-500">สกัดกั้น / ป้องกันสำเร็จ</div>
                    <div class="font-outfit text-3xl font-extrabold text-emerald-600 mt-1"><?= number_format($blockedCount) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">บล็อก 403 / ล็อก 429 / แบน IP อัตโนมัติ</div>
                </div>
                <div class="sec-card p-4">
                    <div class="text-xs font-semibold text-slate-500">IP ที่ถูกแบนอยู่ตอนนี้</div>
                    <div class="font-outfit text-3xl font-extrabold text-rose-600 mt-1"><?= number_format($activeBanCount) ?></div>
                    <div class="text-[11px] text-slate-500 mt-1">ประวัติแบนสะสม <?= number_format($banHistoryCount) ?> ครั้ง • แบนอัตโนมัติทุกการโจมตี</div>
                </div>
            </div>

            <!-- Diagnostics + Banned IPs -->
            <div class="sec-top-split">
                <!-- Real IP & Proxy Diagnostics -->
                <section class="sec-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h2 class="text-sm font-extrabold text-slate-900 m-0 flex items-center gap-2">
                            <i class="ph-bold ph-globe-hemisphere-east text-indigo-600 text-lg"></i>
                            <span>การตรวจจับ IP จริงของเซิร์ฟเวอร์ (Proxy Diagnostics)</span>
                        </h2>
                        <?php if (!empty($myDiag['via_proxy'])): ?>
                        <span class="sec-badge sec-badge-ok"><i class="ph-fill ph-check-circle"></i> ตรวจพบ Proxy และดึง IP จริงแล้ว</span>
                        <?php else: ?>
                        <span class="sec-badge sec-badge-muted"><i class="ph-bold ph-plug"></i> เชื่อมต่อตรง / ไม่พบ Proxy Header</span>
                        <?php endif; ?>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
                        <div class="p-3 rounded-xl bg-indigo-50/70 border border-indigo-200">
                            <div class="text-slate-500 font-semibold">IP จริงของคุณที่ระบบอ่านได้ (Real IP)</div>
                            <div class="font-outfit text-base font-extrabold text-indigo-700 mt-0.5"><?= htmlspecialchars((string)$myDiag['real_ip'], ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                        <div class="p-3 rounded-xl bg-slate-50 border border-slate-200">
                            <div class="text-slate-500 font-semibold">TCP Peer / Proxy IP (REMOTE_ADDR)</div>
                            <div class="font-outfit text-base font-extrabold text-slate-800 mt-0.5"><?= htmlspecialchars((string)$myDiag['remote_addr'], ENT_QUOTES, 'UTF-8') ?></div>
                        </div>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11.5px] text-slate-600 break-all">
                        <strong>Forwarded Headers:</strong>
                        <?= $myDiag['forwarded_for'] !== '' ? '<code class="text-indigo-700">' . htmlspecialchars((string)$myDiag['forwarded_for'], ENT_QUOTES, 'UTF-8') . '</code>' : '<span class="text-slate-400">ไม่มี (ไม่มี Reverse Proxy ส่งต่อ X-Forwarded-For)</span>' ?>
                    </div>
                    <p class="text-[11px] text-slate-500 m-0 leading-relaxed">
                        <i class="ph-bold ph-info text-indigo-500"></i>
                        ระบบดึง <strong>Real IP</strong> จาก <code class="font-semibold">CF-Connecting-IP / X-Real-IP / X-Forwarded-For</code> อัตโนมัติเมื่อผ่าน Reverse Proxy ภายใน และบันทึกทั้ง <strong>IP จริง</strong> คู่กับ <strong>Proxy IP</strong> ทุกครั้งที่เกิดเหตุ
                    </p>
                </section>

                <!-- Active Banned IPs + Manual Ban -->
                <section class="sec-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2 flex-wrap">
                        <h2 class="text-sm font-extrabold text-slate-900 m-0 flex items-center gap-2">
                            <i class="ph-bold ph-prohibit text-rose-600 text-lg"></i>
                            <span>จัดการ IP ที่ถูกแบน (Active Bans: <?= $activeBanCount ?>)</span>
                        </h2>
                        <span class="sec-badge sec-badge-ok" style="font-size:10.5px;">
                            <i class="ph-fill ph-shield-check"></i> แบนอัตโนมัติเปิดอยู่ (24 ชม. → 7 วัน → ถาวร)
                        </span>
                    </div>

                    <div class="p-2.5 rounded-xl bg-emerald-50/60 border border-emerald-200 text-[11px] text-emerald-900 leading-relaxed">
                        <strong>โหมดแบนทุกครั้งที่พบการโจมตี:</strong> หากตรวจพบอัปโหลดไฟล์อันตราย / SQLi / XSS / สแกนช่องโหว่ / สุ่มรหัสแอดมิน ระบบจะ<strong>แบน IP จริงทันที</strong> (ครั้งที่ 1: 24 ชม. • ครั้งที่ 2: 7 วัน • ครั้งที่ 3+: ถาวร) และเก็บประวัติการแบนไว้ตลอดไป (ยกเว้นเฉพาะ IP Proxy กลาง)
                    </div>

                    <form method="POST" class="flex flex-wrap items-center gap-2">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="manual_ban">
                        <input type="text" name="ip" placeholder="กรอก IP เช่น 203.0.113.50" required class="sec-input" style="flex:1 1 160px;">
                        <select name="minutes" class="sec-input" style="width:auto;min-width:118px;">
                            <option value="15">15 นาที</option>
                            <option value="60" selected>1 ชั่วโมง</option>
                            <option value="1440">24 ชั่วโมง</option>
                            <option value="10080">7 วัน</option>
                            <option value="0">ถาวร</option>
                        </select>
                        <input type="text" name="reason" placeholder="เหตุผล (ไม่บังคับ)" class="sec-input" style="flex:1 1 140px;">
                        <button type="submit" class="inline-flex items-center gap-1 px-3.5 h-[38px] rounded-xl bg-rose-600 text-white text-xs font-bold hover:bg-rose-700 border-0 cursor-pointer shrink-0">
                            <i class="ph-bold ph-prohibit"></i> แบน IP
                        </button>
                    </form>

                    <div class="max-h-[168px] overflow-y-auto space-y-1.5 pr-1">
                        <?php if (empty($activeBans)): ?>
                        <div class="text-center py-5 text-xs text-slate-400 border border-dashed border-slate-200 rounded-xl">
                            ขณะนี้ไม่มี IP ที่ถูกแบนค้างอยู่
                        </div>
                        <?php else: ?>
                        <?php foreach ($activeBans as $bip => $binfo):
                            $remSec = ((int)$binfo['expires_at'] === 0) ? -1 : max(0, (int)$binfo['expires_at'] - $now);
                            $remLabel = $remSec < 0 ? 'ถาวร' : ($remSec >= 86400 ? ceil($remSec / 86400) . ' วัน' : ($remSec >= 3600 ? ceil($remSec / 3600) . ' ชม.' : ceil($remSec / 60) . ' นาที'));
                            $offCnt = max(1, (int)($binfo['offense_count'] ?? 1));
                            $blkHits = max(0, (int)($binfo['blocked_hits'] ?? 0));
                        ?>
                        <div class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-rose-50/70 border border-rose-200 text-xs">
                            <div class="min-w-0">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <span class="font-outfit font-extrabold text-rose-800"><?= htmlspecialchars((string)$bip, ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="sec-badge <?= !empty($binfo['manual']) ? 'sec-badge-high' : 'sec-badge-critical' ?>"><?= !empty($binfo['manual']) ? 'แบนโดยแอดมิน' : ('WAF อัตโนมัติ (ครั้งที่ ' . $offCnt . ')') ?> • เหลือ <?= $remLabel ?></span>
                                    <?php if ($blkHits > 0): ?>
                                    <span class="sec-badge sec-badge-muted" style="font-size:10px;">กันซ้ำ <?= number_format($blkHits) ?> ครั้ง</span>
                                    <?php endif; ?>
                                </div>
                                <div class="text-[11px] text-slate-600 truncate mt-0.5"><?= htmlspecialchars((string)($binfo['reason'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                            </div>
                            <form method="POST" class="shrink-0">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="unban_ip">
                                <input type="hidden" name="ip" value="<?= htmlspecialchars((string)$bip, ENT_QUOTES, 'UTF-8') ?>">
                                <button type="submit" class="px-2.5 py-1.5 rounded-lg bg-white border border-slate-200 text-slate-700 hover:bg-slate-100 text-[11px] font-bold cursor-pointer">
                                    ปลดแบน
                                </button>
                            </form>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </section>
            </div>

            <!-- Server Security Health & .env Hardening Panel -->
            <section class="sec-card p-5 space-y-3.5">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div class="flex items-center gap-2.5">
                        <h2 class="text-sm font-extrabold text-slate-900 m-0 flex items-center gap-2">
                            <i class="ph-bold ph-shield-check text-emerald-600 text-lg"></i>
                            <span>ตรวจสุขภาพความปลอดภัยเซิร์ฟเวอร์ &amp; สิทธิ์ไฟล์ .env (Server Hardening)</span>
                        </h2>
                        <span class="sec-badge <?= $secHealthPassCount === count($secHealthChecks) ? 'sec-badge-ok' : 'sec-badge-high' ?>">
                            ผ่าน <?= $secHealthPassCount ?>/<?= count($secHealthChecks) ?> รายการ
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <form method="POST" class="inline" onsubmit="return confirm('ยืนยันตั้งค่าสิทธิ์ chmod 0600 ให้ไฟล์ .env และไฟล์บันทึกความปลอดภัยบนเซิร์ฟเวอร์ Linux?');">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="action" value="harden_perms">
                            <button type="submit" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-emerald-600 text-white text-xs font-bold hover:bg-emerald-700 border-0 cursor-pointer shadow-sm">
                                <i class="ph-bold ph-lock-simple"></i> ล็อกสิทธิ์ .env &amp; Log (chmod 600)
                            </button>
                        </form>
                        <button type="button" id="btnRunHttpProbe" onclick="runLiveHttpSecurityProbe()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 text-white text-xs font-bold hover:bg-slate-800 border-0 cursor-pointer shadow-sm">
                            <i class="ph-bold ph-magnifying-glass"></i> ทดสอบยิงตรวจ 403 (.env / config / API / uploads)
                        </button>
                        <button type="button" onclick="openNginxHardeningModal()" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-700 text-xs font-bold hover:bg-indigo-100 cursor-pointer">
                            <i class="ph-bold ph-code"></i> กฎ Nginx (aaPanel)
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5">
                    <?php foreach ($secHealthChecks as $chk): ?>
                    <div class="p-3 rounded-xl border <?= !empty($chk['ok']) ? 'bg-emerald-50/40 border-emerald-200' : 'bg-rose-50/60 border-rose-200' ?>">
                        <div class="flex items-center justify-between gap-2">
                            <span class="text-xs font-bold text-slate-800"><?= htmlspecialchars($chk['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="sec-badge <?= !empty($chk['ok']) ? 'sec-badge-ok' : 'sec-badge-critical' ?>" style="font-size:10px;padding:2px 7px;">
                                <i class="ph-fill <?= !empty($chk['ok']) ? 'ph-check-circle' : 'ph-warning-circle' ?>"></i>
                                <?= htmlspecialchars($chk['status'], ENT_QUOTES, 'UTF-8') ?>
                            </span>
                        </div>
                        <div class="text-[11px] text-slate-600 mt-1 leading-relaxed"><?= htmlspecialchars($chk['detail'], ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>

                <div id="liveHttpProbeResult" class="hidden p-3 rounded-xl bg-slate-50 border border-slate-200 text-xs space-y-2"></div>
            </section>

            <!-- Attack Log Table -->
            <section class="sec-card overflow-hidden">
                <div class="p-4 sm:p-5 border-b border-slate-200 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex flex-wrap items-center gap-1.5" id="secFilterBar">
                        <button type="button" class="sec-chip is-active" data-filter="all" onclick="setSecFilter('all')">ทั้งหมด (<?= $totalEvents ?>)</button>
                        <button type="button" class="sec-chip" data-filter="upload" onclick="setSecFilter('upload')">ไฟล์อันตราย</button>
                        <button type="button" class="sec-chip" data-filter="waf" onclick="setSecFilter('waf')">WAF (SQLi/XSS)</button>
                        <button type="button" class="sec-chip" data-filter="login" onclick="setSecFilter('login')">ล็อกอิน / รีเซ็ตรหัส</button>
                        <button type="button" class="sec-chip" data-filter="rate" onclick="setSecFilter('rate')">ยิงถี่ / Rate Limit</button>
                        <button type="button" class="sec-chip" data-filter="ban" onclick="setSecFilter('ban')">แบน IP</button>
                    </div>
                    <div style="width:min(300px,100%);">
                        <input type="text" id="secSearchInput" class="sec-input" placeholder="ค้นหา IP, สถานะ, URL, ชื่อไฟล์..." oninput="applySecFilters()">
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="sec-table">
                        <thead>
                            <tr>
                                <th>วัน–เวลา (ไทย)</th>
                                <th>สถานะการป้องกัน</th>
                                <th>ประเภท &amp; แหล่งข้อมูล</th>
                                <th>IP ที่ใช้งานจริง (Real IP)</th>
                                <th>URL เป้าหมาย</th>
                                <th>รายละเอียด / ไฟล์ / Payload</th>
                                <th style="text-align:center;">จัดการ / ติดตาม</th>
                            </tr>
                        </thead>
                        <tbody id="secLogTbody">
                            <?php if (empty($mergedLogs)): ?>
                            <tr>
                                <td colspan="7" class="text-center py-12 text-slate-400">
                                    <i class="ph-bold ph-shield-check text-4xl text-emerald-500 block mb-2"></i>
                                    <div class="font-bold text-slate-700">ยังไม่พบข้อมูลการโจมตีใหม่ในระบบ</div>
                                    <div class="text-xs mt-1 max-w-xl mx-auto leading-relaxed">
                                        ระบบ WAF กำลังเฝ้าระวังและบันทึกอัตโนมัติตั้งแต่นี้เป็นต้นไป — หากต้องการเก็บเหตุการณ์ย้อนหลังเพิ่มเติมไว้เป็นหลักฐานในตารางนี้ สามารถกดปุ่ม <strong>"บันทึกเหตุการณ์ย้อนหลัง"</strong> ด้านบนได้เลยครับ
                                    </div>
                                </td>
                            </tr>
                            <?php else: ?>
                            <?php foreach ($mergedLogs as $row):
                                $typeStr = (string)($row['type'] ?? 'SECURITY EVENT');
                                $typeUpper = strtoupper($typeStr);
                                $cat = 'other';
                                if (strpos($typeUpper, 'UPLOAD') !== false) $cat = 'upload';
                                elseif (strpos($typeUpper, 'WAF') !== false || strpos($typeUpper, 'INTRUSION') !== false) $cat = 'waf';
                                elseif (strpos($typeUpper, 'LOGIN') !== false || strpos($typeUpper, 'RESET') !== false || strpos($typeUpper, 'BRUTE') !== false) $cat = 'login';
                                elseif (strpos($typeUpper, 'RATE') !== false || strpos($typeUpper, 'CAST') !== false) $cat = 'rate';
                                elseif (strpos($typeUpper, 'BAN') !== false) $cat = 'ban';

                                $sev = (string)($row['severity'] ?? 'high');
                                $badgeCls = $sev === 'critical' ? 'sec-badge-critical' : ($sev === 'high' ? 'sec-badge-high' : 'sec-badge-medium');
                                $stBadge = digit_sec_status_badge($row, $activeBans);
                                $realIp = (string)($row['real_ip'] ?? 'unknown');
                                $remoteIp = (string)($row['remote_addr'] ?? '');
                                $fwd = (string)($row['forwarded_for'] ?? '');
                                $isCampus = !empty($row['is_campus']);
                                $isProxyOnly = digit_is_proxy_only_record($row, $myDiag);
                                $isServerProxyIp = (!empty($myDiag['via_proxy']) && !empty($myDiag['remote_addr']) && $realIp === $myDiag['remote_addr']);
                                $canBan = !$isProxyOnly && !$isServerProxyIp && filter_var($realIp, FILTER_VALIDATE_IP) && $realIp !== $myDiag['real_ip'] && !in_array($realIp, ['127.0.0.1', '::1'], true);
                                $isCurrentlyBanned = !$isProxyOnly && !$isServerProxyIp && isset($activeBans[$realIp]);
                                $revStatus = (string)($row['review_status'] ?? 'pending');
                                $revLabels = [
                                    'pending' => ['รอตรวจสอบ', 'sec-badge-muted'],
                                    'verified_safe' => ['ตรวจแล้ว • ปลอดภัย', 'sec-badge-ok'],
                                    'reported_it' => ['ส่งศูนย์คอมฯ แล้ว', 'sec-badge-medium'],
                                ];
                                $revInfo = $revLabels[$revStatus] ?? $revLabels['pending'];
                                $searchBlob = strtolower($typeStr . ' ' . $stBadge['label'] . ' ' . ($row['source_label'] ?? '') . ' ' . $realIp . ' ' . $remoteIp . ' ' . $fwd . ' ' . ($row['url'] ?? '') . ' ' . ($row['details'] ?? '') . ' ' . ($row['user_agent'] ?? ''));
                            ?>
                            <tr data-sec-cat="<?= htmlspecialchars($cat, ENT_QUOTES, 'UTF-8') ?>" data-sec-line="<?= (array_key_exists('line_notified', $row) || ($row['source_key'] ?? '') === 'line_hook') ? '1' : '0' ?>" data-sec-search="<?= htmlspecialchars($searchBlob, ENT_QUOTES, 'UTF-8') ?>">
                                <td class="whitespace-nowrap">
                                    <div class="font-outfit font-bold text-slate-900"><?= htmlspecialchars((string)($row['time_th'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <div class="mt-1">
                                        <span class="sec-badge <?= $revInfo[1] ?>" style="font-size:10px;padding:1px 7px;"><?= $revInfo[0] ?></span>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div>
                                        <span class="sec-badge <?= $stBadge['cls'] ?>">
                                            <i class="ph-fill <?= $stBadge['icon'] ?>"></i>
                                            <span><?= htmlspecialchars($stBadge['label'], ENT_QUOTES, 'UTF-8') ?></span>
                                        </span>
                                    </div>
                                    <div class="text-[11px] text-slate-500 mt-1" style="white-space:normal;max-width:190px;"><?= htmlspecialchars($stBadge['desc'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <div><span class="sec-badge <?= $badgeCls ?>"><?= htmlspecialchars($typeStr, ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <div class="text-[11px] font-semibold text-slate-500 mt-1 flex items-center gap-1.5 flex-wrap">
                                        <span>แหล่ง: <?= htmlspecialchars((string)($row['source_label'] ?? 'WAF'), ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                </td>
                                <td style="min-width:215px;">
                                    <?php if ($isProxyOnly): ?>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="sec-badge sec-status-warn" style="font-size:10.5px;">
                                            <i class="ph-fill ph-warning-circle"></i> ยังไม่ทราบ IP จริง
                                        </span>
                                    </div>
                                    <div class="text-[11.5px] text-slate-700 font-semibold mt-1">
                                        Proxy IP: <span class="font-outfit font-bold text-slate-900"><?= htmlspecialchars($remoteIp ?: $realIp, ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <div class="text-[10.5px] text-slate-500 mt-0.5 leading-snug" style="max-width:240px;">
                                        บันทึกก่อนเปิดระบบดึง Real IP — ตรวจ IP จริงย้อนหลังได้ที่ Nginx Proxy Log (<?= htmlspecialchars($remoteIp ?: $realIp, ENT_QUOTES, 'UTF-8') ?>)
                                    </div>
                                    <?php else: ?>
                                    <div class="flex items-center gap-1.5 flex-wrap">
                                        <span class="font-outfit font-extrabold text-slate-900 text-sm"><?= htmlspecialchars($realIp, ENT_QUOTES, 'UTF-8') ?></span>
                                        <?php if (filter_var($realIp, FILTER_VALIDATE_IP)): ?>
                                        <span class="sec-badge sec-badge-ok" style="font-size:10px;padding:1px 6px;">IP จริง</span>
                                        <span class="sec-badge <?= $isCampus ? 'sec-badge-muted' : 'sec-badge-high' ?>" style="font-size:10px;padding:1px 6px;">
                                            <?= $isCampus ? 'วง มรภ./LAN' : 'ภายนอก' ?>
                                        </span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($remoteIp !== '' && $remoteIp !== $realIp): ?>
                                    <div class="text-[11px] text-slate-500 mt-0.5">ผ่าน Proxy: <span class="font-mono"><?= htmlspecialchars($remoteIp, ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endif; ?>
                                    <?php if ($fwd !== ''): ?>
                                    <div class="text-[10.5px] text-indigo-600 mt-0.5 max-w-[230px] truncate" title="<?= htmlspecialchars($fwd, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($fwd, ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <?php endif; ?>
                                </td>
                                <td style="max-width:200px;">
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-slate-100 text-slate-700 font-mono text-[10.5px] font-bold mr-1"><?= htmlspecialchars((string)($row['method'] ?? 'GET'), ENT_QUOTES, 'UTF-8') ?></span>
                                    <span class="font-mono text-xs text-indigo-700 break-all"><?= htmlspecialchars((string)($row['url'] ?? '/'), ENT_QUOTES, 'UTF-8') ?></span>
                                </td>
                                <td style="max-width:330px;">
                                    <div class="text-xs text-slate-700 break-words leading-relaxed"><?= htmlspecialchars((string)($row['details'] ?? '-'), ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php if (!empty($row['user_agent'])): ?>
                                    <div class="text-[10.5px] text-slate-400 mt-1 truncate" title="<?= htmlspecialchars((string)$row['user_agent'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="ph-bold ph-laptop"></i> <?= htmlspecialchars(mb_substr((string)$row['user_agent'], 0, 75, 'UTF-8'), ENT_QUOTES, 'UTF-8') ?>
                                    </div>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align:center;white-space:nowrap;">
                                    <div class="flex flex-col items-center gap-1.5">
                                        <div class="flex items-center justify-center gap-1 flex-wrap">
                                            <?php if ($isProxyOnly): ?>
                                            <span class="sec-badge sec-badge-muted" style="font-size:10px;" title="ห้ามแบน Reverse Proxy กลางของมหาวิทยาลัย">IP Proxy (ห้ามแบน)</span>
                                            <?php if (!empty($row['editable_review']) && !empty($row['id'])): ?>
                                            <button type="button" onclick="editEventRealIp('<?= htmlspecialchars((string)$row['id'], ENT_QUOTES, 'UTF-8') ?>', '')" class="px-2 py-1 rounded-lg bg-indigo-50 border border-indigo-200 text-indigo-700 hover:bg-indigo-600 hover:text-white text-[11px] font-bold cursor-pointer transition-colors">
                                                <i class="ph-bold ph-pencil-simple"></i> ระบุ IP จริง
                                            </button>
                                            <?php endif; ?>
                                            <?php elseif ($isCurrentlyBanned): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('ยืนยันปลดแบน IP <?= htmlspecialchars($realIp, ENT_QUOTES, 'UTF-8') ?> ทันที?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="action" value="unban_ip">
                                                <input type="hidden" name="ip" value="<?= htmlspecialchars($realIp, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-300 text-emerald-700 hover:bg-emerald-600 hover:text-white text-[11px] font-bold cursor-pointer transition-colors">
                                                    <i class="ph-bold ph-lock-open"></i> ปลดแบน
                                                </button>
                                            </form>
                                            <?php elseif ($canBan): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('ยืนยันแบน IP <?= htmlspecialchars($realIp, ENT_QUOTES, 'UTF-8') ?> เป็นเวลา 24 ชั่วโมง?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="action" value="manual_ban">
                                                <input type="hidden" name="ip" value="<?= htmlspecialchars($realIp, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="minutes" value="1440">
                                                <input type="hidden" name="reason" value="แบนจากบันทึกการโจมตี (<?= htmlspecialchars($typeStr, ENT_QUOTES, 'UTF-8') ?>)">
                                                <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 hover:bg-rose-600 hover:text-white text-[11px] font-bold cursor-pointer transition-colors">
                                                    แบน 24 ชม.
                                                </button>
                                            </form>
                                            <?php endif; ?>

                                            <?php if (!empty($row['id'])): ?>
                                            <form method="POST" class="inline" onsubmit="return confirm('ยืนยันลบรายการนี้ออกจากประวัติ?');">
                                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="action" value="delete_event">
                                                <input type="hidden" name="event_id" value="<?= htmlspecialchars((string)$row['id'], ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="source_key" value="<?= htmlspecialchars((string)($row['source_key'] ?? 'waf'), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="delete_key" value="<?= htmlspecialchars((string)($row['delete_key'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="target_ip" value="<?= htmlspecialchars($realIp, ENT_QUOTES, 'UTF-8') ?>">
                                                <input type="hidden" name="event_type" value="<?= htmlspecialchars($typeStr, ENT_QUOTES, 'UTF-8') ?>">
                                                <button type="submit" title="ลบรายการนี้" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-slate-100 border border-slate-200 text-slate-600 hover:bg-rose-600 hover:text-white hover:border-rose-600 text-[11px] font-bold cursor-pointer transition-colors">
                                                    <i class="ph-bold ph-trash"></i> ลบ
                                                </button>
                                            </form>
                                            <?php endif; ?>
                                        </div>

                                        <?php if (!empty($row['editable_review']) && !empty($row['id'])): ?>
                                        <form method="POST" class="inline">
                                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
                                            <input type="hidden" name="action" value="set_review_status">
                                            <input type="hidden" name="event_id" value="<?= htmlspecialchars((string)$row['id'], ENT_QUOTES, 'UTF-8') ?>">
                                            <select name="review_status" onchange="this.form.submit()" class="text-[11px] font-semibold px-2 py-1 rounded-lg border border-slate-200 bg-white text-slate-700 cursor-pointer">
                                                <option value="pending" <?= $revStatus === 'pending' ? 'selected' : '' ?>>รอตรวจสอบ</option>
                                                <option value="verified_safe" <?= $revStatus === 'verified_safe' ? 'selected' : '' ?>>ตรวจแล้ว • ปลอดภัย</option>
                                                <option value="reported_it" <?= $revStatus === 'reported_it' ? 'selected' : '' ?>>ส่งศูนย์คอมฯ แล้ว</option>
                                            </select>
                                        </form>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- Hidden Form for Updating Real IP from IT Center / Proxy Logs -->
    <form method="POST" id="updateRealIpForm" style="display:none;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="update_real_ip">
        <input type="hidden" name="event_id" id="uriEventId">
        <input type="hidden" name="real_ip" id="uriRealIp">
    </form>

    <!-- Hidden Form for Historical LINE Incident Import -->
    <form method="POST" id="histImportForm" style="display:none;">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="add_historical">
        <input type="hidden" name="time_th" id="hiTime">
        <input type="hidden" name="type" id="hiType">
        <input type="hidden" name="severity" id="hiSeverity" value="critical">
        <input type="hidden" name="action_taken" id="hiAction" value="BLOCKED 403">
        <input type="hidden" name="real_ip" id="hiRealIp">
        <input type="hidden" name="remote_addr" id="hiRemoteAddr">
        <input type="hidden" name="method" id="hiMethod" value="POST">
        <input type="hidden" name="url" id="hiUrl">
        <input type="hidden" name="details" id="hiDetails">
        <input type="hidden" name="user_agent" id="hiUa">
        <input type="hidden" name="review_status" id="hiReview" value="verified_safe">
    </form>

    <script>
    (function () {
        'use strict';
        let activeFilter = 'all';

        window.setSecFilter = function (cat) {
            activeFilter = cat || 'all';
            document.querySelectorAll('#secFilterBar [data-filter]').forEach((btn) => {
                btn.classList.toggle('is-active', btn.getAttribute('data-filter') === activeFilter);
            });
            window.applySecFilters();
        };

        window.applySecFilters = function () {
            const q = String(document.getElementById('secSearchInput')?.value || '').trim().toLowerCase();
            document.querySelectorAll('#secLogTbody tr[data-sec-cat]').forEach((tr) => {
                const cat = tr.getAttribute('data-sec-cat') || 'other';
                const isLine = tr.getAttribute('data-sec-line') === '1';
                const hay = tr.getAttribute('data-sec-search') || '';
                const okCat = (activeFilter === 'all') || (activeFilter === 'line_hook' ? isLine : (cat === activeFilter));
                const okQ = !q || hay.includes(q);
                tr.style.display = (okCat && okQ) ? '' : 'none';
            });
        };

        window.openImportIncidentModal = async function () {
            const res = await Swal.fire({
                title: 'บันทึกเหตุการณ์ย้อนหลัง',
                width: 600,
                html: `
                    <div class="text-left text-xs space-y-2.5 text-slate-700">
                        <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900">
                            เติมข้อมูลเหตุการณ์เดิม (ก่อนเปิดระบบบันทึกอัตโนมัติ) เพื่อเก็บเป็นหลักฐานและส่งออก CSV ได้ในหน้าเดียว:
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="font-bold block mb-1">วัน–เวลา (ไทย)</label>
                                <input id="swHiTime" class="sec-input" value="2026-12-01 19:17:45">
                            </div>
                            <div>
                                <label class="font-bold block mb-1">ประเภท</label>
                                <input id="swHiType" class="sec-input" value="DANGEROUS FILE UPLOAD">
                            </div>
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="font-bold block mb-1">IP ที่พบ (Real IP / Proxy)</label>
                                <input id="swHiIp" class="sec-input" value="10.1.161.30">
                            </div>
                            <div>
                                <label class="font-bold block mb-1">URL เป้าหมาย</label>
                                <input id="swHiUrl" class="sec-input" value="/">
                            </div>
                        </div>
                        <div>
                            <label class="font-bold block mb-1">รายละเอียด</label>
                            <input id="swHiDetails" class="sec-input" value="พยายามอัปโหลดไฟล์อันตราย นามสกุล: .php (ผ่าน Reverse Proxy 10.1.161.30 — WAF บล็อกสำเร็จก่อนเข้าระบบ)">
                        </div>
                        <div class="grid grid-cols-2 gap-2">
                            <div>
                                <label class="font-bold block mb-1">อุปกรณ์ (User-Agent)</label>
                                <input id="swHiUa" class="sec-input" value="Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/...">
                            </div>
                            <div>
                                <label class="font-bold block mb-1">สถานะการตรวจสอบ</label>
                                <select id="swHiRev" class="sec-input">
                                    <option value="verified_safe" selected>ตรวจแล้ว • ปลอดภัย (บล็อกสำเร็จ)</option>
                                    <option value="reported_it">ส่งศูนย์คอมฯ ตรวจสอบแล้ว</option>
                                    <option value="pending">รอตรวจสอบเพิ่มเติม</option>
                                </select>
                            </div>
                        </div>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'บันทึกเข้าตารางประวัติ',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#4f46e5',
                preConfirm: () => ({
                    time_th: document.getElementById('swHiTime')?.value || '',
                    type: document.getElementById('swHiType')?.value || 'DANGEROUS FILE UPLOAD',
                    real_ip: document.getElementById('swHiIp')?.value || '10.1.161.30',
                    url: document.getElementById('swHiUrl')?.value || '/',
                    details: document.getElementById('swHiDetails')?.value || '',
                    user_agent: document.getElementById('swHiUa')?.value || '',
                    review_status: document.getElementById('swHiRev')?.value || 'verified_safe'
                })
            });
            if (!res.isConfirmed || !res.value) return;
            document.getElementById('hiTime').value = res.value.time_th;
            document.getElementById('hiType').value = res.value.type;
            document.getElementById('hiRealIp').value = res.value.real_ip;
            document.getElementById('hiRemoteAddr').value = res.value.real_ip;
            document.getElementById('hiUrl').value = res.value.url;
            document.getElementById('hiDetails').value = res.value.details;
            document.getElementById('hiUa').value = res.value.user_agent;
            document.getElementById('hiReview').value = res.value.review_status;
            document.getElementById('histImportForm').submit();
        };

        window.editEventRealIp = async function (eventId, currentIp) {
            const res = await Swal.fire({
                title: 'ระบุ IP ที่ใช้งานจริง (Real IP)',
                text: 'กรอก IP จริงของผู้โจมตีที่ได้จาก Nginx Proxy Log (10.1.161.30) เพื่อบันทึกแทนสถานะรอตรวจสอบ',
                input: 'text',
                inputValue: currentIp || '',
                inputPlaceholder: 'เช่น 203.0.113.50 หรือ 10.1.x.x',
                showCancelButton: true,
                confirmButtonText: 'บันทึก IP จริง',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#4f46e5',
                inputValidator: (v) => {
                    const s = String(v || '').trim();
                    if (!s) return 'กรุณากรอก IP Address';
                    return null;
                }
            });
            if (!res.isConfirmed || !res.value) return;
            document.getElementById('uriEventId').value = eventId;
            document.getElementById('uriRealIp').value = String(res.value).trim();
            document.getElementById('updateRealIpForm').submit();
        };

        window.openNginxHardeningModal = async function () {
            const snippet = [
                '# 1. บันทึก Real IP จริงใน Nginx Log หลัง Proxy 10.1.161.30',
                'set_real_ip_from 10.1.161.30;',
                'set_real_ip_from 127.0.0.1;',
                'real_ip_header X-Real-IP;',
                'real_ip_recursive on;',
                '',
                '# 2. บล็อกเข้าถึงไฟล์ความลับและโฟลเดอร์ระบบภายใน (403)',
                'location ~* ^/(cache|config|backups|controllers|models|views|includes|api/controllers|admin/controllers|admin/views|\\.git)(/|$) {',
                '    return 403;',
                '}',
                'location ~* /\\.(?!well-known) {',
                '    return 403;',
                '}',
                'location ~* \\.(env|log|sql|bak|old|dist|ini|sh|bat|ps1)$ {',
                '    return 403;',
                '}',
                '',
                '# 3. ห้ามรันไฟล์ PHP/สคริปต์ ใน /uploads/ เด็ดขาด (สำคัญมากสำหรับ Nginx)',
                'location ~* ^/uploads/.*\\.(php|phtml|php3|php4|php5|php7|php8|phps|phar|inc|shtml|asp|aspx|cgi|pl|py|sh|bat|cmd|bash|exe|jsp|svg|html|htm)$ {',
                '    return 403;',
                '}',
                '',
                '# 4. ปิด Error log ของ favicon',
                'location = /favicon.ico {',
                '    log_not_found off;',
                '    access_log off;',
                '}'
            ].join('\n');

            const escHtml = (s) => String(s).replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const res = await Swal.fire({
                title: 'ชุดกฎ Nginx ความปลอดภัยสูงสุด (aaPanel)',
                width: 720,
                html: `
                    <div class="text-left text-xs space-y-2.5 text-slate-700">
                        <div class="p-2.5 rounded-xl bg-indigo-50 border border-indigo-200 text-indigo-900 leading-relaxed">
                            เปิด <strong>aaPanel &rarr; Website &rarr; act.digit.crru.ac.th &rarr; Settings &rarr; Config</strong> แล้ววางโค้ดด้านล่างไว้ในบล็อก <code>server { ... }</code> ก่อนบรรทัด <code>location ~ \\.php$</code> จากนั้นกด <strong>Save</strong> แล้วมากดปุ่ม <strong>ทดสอบยิงตรวจ 403</strong> ยืนยันได้เลยครับ
                        </div>
                        <pre class="p-3 rounded-xl bg-slate-900 text-emerald-300 text-[11px] font-mono overflow-x-auto leading-relaxed max-h-[300px]">${escHtml(snippet)}</pre>
                    </div>
                `,
                showCancelButton: true,
                confirmButtonText: 'คัดลอกโค้ด Nginx',
                cancelButtonText: 'ปิด',
                confirmButtonColor: '#4f46e5'
            });
            if (res.isConfirmed && navigator.clipboard) {
                try {
                    await navigator.clipboard.writeText(snippet);
                    Swal.fire({ icon: 'success', title: 'คัดลอกโค้ด Nginx แล้ว', text: 'นำไปวางใน aaPanel -> Website -> Config แล้วกด Save ได้เลยครับ', timer: 2400, showConfirmButton: false });
                } catch (e) {}
            }
        };

        window.runLiveHttpSecurityProbe = async function () {
            const box = document.getElementById('liveHttpProbeResult');
            const btn = document.getElementById('btnRunHttpProbe');
            if (!box || !btn) return;
            const origHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<i class="ph-bold ph-spinner"></i> กำลังทดสอบ...';
            box.classList.remove('hidden');
            box.innerHTML = '<div class="text-slate-500 font-semibold">กำลังยิงทดสอบสิทธิ์การเข้าถึง HTTP จริงบนเซิร์ฟเวอร์...</div>';

            const targets = [
                { label: 'ไฟล์ความลับ /.env', url: '../../.env', strict403: false },
                { label: 'ไฟล์ตั้งค่าฐานข้อมูล /config/database.php', url: '../../config/database.php', strict403: false },
                { label: 'คลาสภายใน /api/controllers/AuthController.php', url: '../../api/controllers/AuthController.php', strict403: false },
                { label: 'เกราะกันรัน PHP ใน /uploads/ (กฎ Nginx)', url: '../../uploads/_sec_probe_test.php', strict403: true }
            ];

            const rows = [];
            for (const t of targets) {
                try {
                    const resp = await fetch(t.url, { method: 'HEAD', cache: 'no-store', credentials: 'omit' });
                    const st = resp.status;
                    const safe = t.strict403 ? (st === 403) : (st === 403 || st === 404);
                    const badgeCls = safe ? 'sec-badge-ok' : (t.strict403 && st === 404 ? 'sec-badge-high' : 'sec-badge-critical');
                    let text = '';
                    if (safe) {
                        text = `HTTP ${st} (บล็อกสำเร็จ • ปลอดภัย)`;
                    } else if (t.strict403 && st === 404) {
                        text = 'HTTP 404 (ยังไม่พบกฎบล็อก /uploads/*.php ใน aaPanel Nginx — กดปุ่ม "กฎ Nginx (aaPanel)" ด้านบน)';
                    } else {
                        text = `HTTP ${st} (อันตราย! เปิดอ่านได้ — กรุณาเพิ่มกฎ deny ใน Nginx)`;
                    }
                    rows.push(`<div class="flex flex-wrap items-center justify-between gap-2 py-1 border-b border-slate-200/70 last:border-0">
                        <span class="font-semibold text-slate-700">${t.label}</span>
                        <span class="sec-badge ${badgeCls}">${text}</span>
                    </div>`);
                } catch (err) {
                    rows.push(`<div class="flex flex-wrap items-center justify-between gap-2 py-1 border-b border-slate-200/70 last:border-0">
                        <span class="font-semibold text-slate-700">${t.label}</span>
                        <span class="sec-badge sec-badge-ok">ถูกปฏิเสธการเชื่อมต่อ (Blocked)</span>
                    </div>`);
                }
            }
            box.innerHTML = `<div class="font-bold text-slate-800 mb-1">ผลการทดสอบยิงตรวจ HTTP 403 จากเบราว์เซอร์จริง:</div>${rows.join('')}`;
            btn.disabled = false;
            btn.innerHTML = origHtml;
        };

        window.confirmClearLogs = function () {
            Swal.fire({
                title: 'ล้างประวัติบันทึก WAF สดทั้งหมด?',
                text: 'แนะนำให้กดส่งออก CSV เก็บไว้เป็นหลักฐานก่อนล้างประวัติ (ข้อมูลในฐานข้อมูลจะไม่ถูกลบ)',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'ยืนยันล้างประวัติ WAF',
                cancelButtonText: 'ยกเลิก',
                confirmButtonColor: '#e11d48'
            }).then((res) => {
                if (res.isConfirmed) {
                    const f = document.getElementById('clearLogsForm');
                    if (f) f.submit();
                }
            });
        };
    })();
    </script>
</body>
</html>

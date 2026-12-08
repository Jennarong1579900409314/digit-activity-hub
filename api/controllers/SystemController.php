<?php
if (PHP_SAPI !== 'cli' && isset($_SERVER['SCRIPT_FILENAME']) && realpath($_SERVER['SCRIPT_FILENAME']) === realpath(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}
class SystemController {
    private $pdo;
    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function requireAdmin() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
            http_response_code(401);
            echo json_encode(["success" => false, "message" => "Unauthorized: Admin access required."]);
            exit;
        }
    }

    private function requireSuperAdmin() {
        $this->requireAdmin();
        $isSuperAdmin = (!empty($_SESSION['admin_role']) && $_SESSION['admin_role'] === 'superadmin')
            || (!empty($_SESSION['admin_user']) && $_SESSION['admin_user'] === 'D.crru');
        if (!$isSuperAdmin) {
            http_response_code(403);
            echo json_encode(["success" => false, "message" => "Forbidden: Super Admin access required."]);
            exit;
        }
    }

    private function requireSettingsAccess() {
        $this->requireAdmin();
        $role = $_SESSION['admin_role'] ?? '';
        $user = $_SESSION['admin_user'] ?? '';
        $perms = $_SESSION['admin_permissions'] ?? [];
        if ($role === 'superadmin' || $user === 'D.crru' || empty($perms) || in_array('all', $perms, true) || in_array('settings', $perms, true)) {
            return;
        }
        http_response_code(403);
        echo json_encode(["success" => false, "message" => "Forbidden: System settings permission required."]);
        exit;
    }

    private const SENSITIVE_SETTINGS_PASSCODE = '9999';

    private function getUnlockSessionKey(string $scope): string {
        if ($scope === 'line') return 'settings_unlocked_line';
        if ($scope === 'mail') return 'settings_unlocked_mail';
        return '';
    }

    private function verifySensitivePasscodeOrFail($requestData, string $sessionKey = '', string $freshToken = ''): bool {
        $token = $freshToken !== '' ? $freshToken : (function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? ''));
        $provided = trim((string)($requestData['security_pin'] ?? $requestData['passcode'] ?? ''));

        $isUnlockedInSession = ($sessionKey !== '' && !empty($_SESSION[$sessionKey]));
        $isProvidedValid = ($provided !== '' && hash_equals(self::SENSITIVE_SETTINGS_PASSCODE, $provided));

        if ($isUnlockedInSession || $isProvidedValid) {
            return true;
        }

        http_response_code(403);
        echo json_encode([
            "success" => false,
            "requires_passcode" => true,
            "message" => ($provided === '') ? "กรุณากรอกรหัสผ่านยืนยันเพื่อทำรายการ" : "รหัสผ่านยืนยันไม่ถูกต้อง",
            "csrf_token" => $token,
        ]);
        return false;
    }

    public function unlockSensitiveSettings($requestData) {
        $this->requireSettingsAccess();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        $scope = trim((string)($requestData['scope'] ?? ''));
        $sessionKey = $this->getUnlockSessionKey($scope);
        if ($sessionKey === '') {
            http_response_code(400);
            echo json_encode([
                "success" => false,
                "message" => "ขอบเขตการปลดล็อกไม่ถูกต้อง",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        if (!$this->verifySensitivePasscodeOrFail($requestData, '', $freshToken)) {
            return;
        }

        $_SESSION[$sessionKey] = true;
        echo json_encode([
            "success" => true,
            "scope" => $scope,
            "unlocked" => true,
            "message" => "ปลดล็อกการตั้งค่าเรียบร้อยแล้ว",
            "csrf_token" => $freshToken,
        ]);
    }

    public function lockSensitiveSettings($requestData) {
        $this->requireSettingsAccess();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        $scope = trim((string)($requestData['scope'] ?? 'all'));
        if ($scope === 'all') {
            $_SESSION['settings_unlocked_line'] = false;
            $_SESSION['settings_unlocked_mail'] = false;
        } else {
            $sessionKey = $this->getUnlockSessionKey($scope);
            if ($sessionKey !== '') {
                $_SESSION[$sessionKey] = false;
            }
        }
        echo json_encode([
            "success" => true,
            "message" => "ล็อกส่วนการตั้งค่าแล้ว",
            "csrf_token" => $freshToken,
        ]);
    }

    public function getNews($requestData) {
        // ACTION: getNews
        $this->ensureNewsSortOrderColumn();
        $limit = isset($requestData['limit']) ? (int)$requestData['limit'] : 0;
        if ($limit <= 0) { $limit = (isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true) ? 100 : 30; }
        $stmt = $this->pdo->query("
            SELECT n.* 
            FROM (
                SELECT id FROM news ORDER BY CASE WHEN sort_order > 0 THEN sort_order ELSE 999999 END ASC, created_at DESC LIMIT $limit
            ) tmp
            JOIN news n ON tmp.id = n.id
            ORDER BY CASE WHEN n.sort_order > 0 THEN n.sort_order ELSE 999999 END ASC, n.created_at DESC
        ");
        $newsList = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Offload large Base64 news images (>20KB) to static files on disk so payload drops from 14MB+ to ~15KB
        $newsCacheDir = dirname(__DIR__, 2) . '/uploads/news_cache';
        if (!is_dir($newsCacheDir)) {
            @mkdir($newsCacheDir, 0755, true);
        }
        foreach ($newsList as &$newsItem) {
            if (!empty($newsItem['image']) && str_starts_with($newsItem['image'], 'data:image/') && strlen($newsItem['image']) > 20000) {
                if (preg_match('#^data:image/([a-zA-Z0-9+]+);base64,(.+)$#s', $newsItem['image'], $m)) {
                    $ext = strtolower($m[1]);
                    if ($ext === 'jpeg') $ext = 'jpg';
                    if (!in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
                    $hash = substr(md5($newsItem['id'] . '_' . strlen($newsItem['image'])), 0, 12);
                    $relFile = 'uploads/news_cache/news_' . (int)$newsItem['id'] . '_' . $hash . '.' . $ext;
                    $absFile = dirname(__DIR__, 2) . '/' . $relFile;
                    if (!file_exists($absFile)) {
                        $decodedBin = base64_decode($m[2]);
                        if ($decodedBin !== false) {
                            @file_put_contents($absFile, $decodedBin);
                        }
                    }
                    if (file_exists($absFile)) {
                        $newsItem['image'] = $relFile;
                        // Also persist file path to database to eliminate base64 permanently
                        try {
                            $this->pdo->prepare("UPDATE news SET image = ? WHERE id = ?")->execute([$relFile, $newsItem['id']]);
                        } catch (Throwable $e) {}
                    }
                }
            }
        }
        unset($newsItem);

        echo json_encode(["success" => true, "data" => $newsList]);
        return;
    }

    /**
     * SSRF Protection: Validate that a URL is a safe public HTTP/HTTPS URL.
     * Rejects private, reserved, loopback, link-local, and cloud metadata addresses.
     */
    private function isSafeExternalUrl($url) {
        if (empty($url) || !filter_var($url, FILTER_VALIDATE_URL)) {
            return false;
        }

        $parts = parse_url($url);
        if (!$parts || empty($parts['scheme']) || empty($parts['host'])) {
            return false;
        }

        $scheme = strtolower($parts['scheme']);
        if (!in_array($scheme, ['http', 'https'], true)) {
            return false;
        }

        if (isset($parts['port']) && !in_array((int)$parts['port'], [80, 443, 8080, 8443], true)) {
            return false;
        }

        $host = strtolower($parts['host']);

        // Block localhost, local domains, onion
        $blockedHosts = ['localhost', 'localhost.localdomain', 'ip6-localhost', 'ip6-loopback', 'local'];
        if (in_array($host, $blockedHosts, true)
            || str_ends_with($host, '.local') || str_ends_with($host, '.internal')
            || str_ends_with($host, '.lan') || str_ends_with($host, '.onion')) {
            return false;
        }

        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips[] = $host;
        } else {
            $recordsA = @dns_get_record($host, DNS_A);
            if (is_array($recordsA)) {
                foreach ($recordsA as $r) {
                    if (!empty($r['ip'])) $ips[] = $r['ip'];
                }
            }
            $recordsAAAA = @dns_get_record($host, DNS_AAAA);
            if (is_array($recordsAAAA)) {
                foreach ($recordsAAAA as $r) {
                    if (!empty($r['ipv6'])) $ips[] = $r['ipv6'];
                }
            }
            if (empty($ips)) {
                $resolved = @gethostbynamel($host);
                if (is_array($resolved)) {
                    $ips = array_merge($ips, $resolved);
                }
            }
        }

        if (empty($ips)) {
            return false;
        }

        foreach ($ips as $ip) {
            // Reject private and reserved IP ranges
            if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }

            // Explicit blocks for loopback (127.0.0.0/8, ::1), cloud metadata (169.254.0.0/16), 0.0.0.0/8
            if (str_starts_with($ip, '127.') || str_starts_with($ip, '169.254.') || str_starts_with($ip, '0.') || $ip === '::1') {
                return false;
            }
        }

        return true;
    }

    /**
     * Resolve relative or protocol-relative URL against a base URL.
     */
    private function resolveRelativeUrl(string $targetUrl, string $baseUrl): string {
        $targetUrl = trim($targetUrl);
        if ($targetUrl === '') return '';
        if (preg_match('/^https?:\/\//i', $targetUrl)) {
            return $targetUrl;
        }
        $parts = parse_url($baseUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';
        $port = isset($parts['port']) ? ':' . $parts['port'] : '';
        if ($host === '') return $targetUrl;
        if (strpos($targetUrl, '//') === 0) {
            return $scheme . ':' . $targetUrl;
        }
        $base = $scheme . '://' . $host . $port;
        if (strpos($targetUrl, '/') === 0) {
            return $base . $targetUrl;
        }
        return $base . '/' . ltrim($targetUrl, '/');
    }

    /**
     * Safe cURL fetch with manual redirect checking (SSRF-safe on every hop),
     * bundled CA verification, IPv4 preference, and gzip/browser headers.
     */
    private function safeCurlFetch($url, $timeout = 12, $maxRedirects = 6, &$contentType = null, &$lastError = null, array $options = []) {
        $currentUrl = trim((string)$url);
        $redirects = 0;
        $lastError = '';
        $isImage = !empty($options['is_image']);
        $userAgent = $options['user_agent'] ?? 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';
        $referer = trim((string)($options['referer'] ?? ''));

        $bundledCa = dirname(__DIR__, 2) . '/config/cacert.pem';
        $hasBundledCa = is_file($bundledCa) && is_readable($bundledCa);

        $headers = $isImage
            ? [
                'Accept: image/avif,image/webp,image/apng,image/*,*/*;q=0.8',
                'Accept-Language: th-TH,th;q=0.9,en-US;q=0.8,en;q=0.7',
            ]
            : [
                'Accept: text/html,application/xhtml+xml,application/xml;q=0.9,*/*;q=0.8',
                'Accept-Language: th-TH,th;q=0.9,en-US;q=0.8,en;q=0.7',
                'Sec-Fetch-Dest: document',
                'Sec-Fetch-Mode: navigate',
                'Sec-Fetch-Site: none',
                'Upgrade-Insecure-Requests: 1',
            ];
        if ($referer !== '') {
            $headers[] = 'Referer: ' . $referer;
        }

        while ($redirects <= $maxRedirects) {
            if (!$this->isSafeExternalUrl($currentUrl)) {
                $lastError = 'URL ไม่อนุญาตหรือปลายทางไม่ปลอดภัย';
                return false;
            }

            $locationHeader = '';
            $ch = curl_init($currentUrl);
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_FOLLOWLOCATION, false);
            curl_setopt($ch, CURLOPT_PROTOCOLS, CURLPROTO_HTTP | CURLPROTO_HTTPS);
            curl_setopt($ch, CURLOPT_USERAGENT, $userAgent);
            curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
            curl_setopt($ch, CURLOPT_ENCODING, '');
            curl_setopt($ch, CURLOPT_TIMEOUT, $timeout);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 6);
            curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
            curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
            if (defined('CURL_IPRESOLVE_V4')) {
                curl_setopt($ch, CURLOPT_IPRESOLVE, CURL_IPRESOLVE_V4);
            }
            if ($hasBundledCa) {
                curl_setopt($ch, CURLOPT_CAINFO, $bundledCa);
            }
            curl_setopt($ch, CURLOPT_HEADERFUNCTION, static function ($chObj, $headerLine) use (&$locationHeader) {
                if (stripos($headerLine, 'Location:') === 0) {
                    $locationHeader = trim(substr($headerLine, 9));
                }
                return strlen($headerLine);
            });

            $response = curl_exec($ch);
            $curlErrno = curl_errno($ch);
            $curlErr = curl_error($ch);
            $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $redirectUrl = trim((string)curl_getinfo($ch, CURLINFO_REDIRECT_URL));
            $contentType = (string)curl_getinfo($ch, CURLINFO_CONTENT_TYPE);
            curl_close($ch);

            if ($redirectUrl === '' && $locationHeader !== '') {
                $redirectUrl = $locationHeader;
            }

            if (in_array($httpCode, [301, 302, 303, 307, 308], true) && $redirectUrl !== '') {
                $redirects++;
                $currentUrl = $this->resolveRelativeUrl($redirectUrl, $currentUrl);
                continue;
            }

            if ($curlErrno !== 0) {
                if ($curlErrno === 28) {
                    $lastError = 'หมดเวลาเชื่อมต่อเว็บปลายทาง (Timeout)';
                } elseif (in_array($curlErrno, [51, 58, 60, 77], true)) {
                    $lastError = 'ตรวจสอบใบรับรอง SSL ของเว็บปลายทางไม่ผ่าน (' . $curlErr . ')';
                } else {
                    $lastError = 'เชื่อมต่อไม่สำเร็จ (cURL #' . $curlErrno . ')';
                }
                return false;
            }

            if ($httpCode >= 200 && $httpCode < 400 && $response !== false) {
                return $response;
            }

            if ($httpCode === 401 || $httpCode === 403) {
                $lastError = 'เว็บปลายทางจำกัดสิทธิ์การเข้าถึงหรือต้องล็อกอินก่อน (HTTP ' . $httpCode . ')';
            } elseif ($httpCode === 404) {
                $lastError = 'ไม่พบหน้าเว็บปลายทาง (HTTP 404)';
            } elseif ($httpCode >= 400) {
                $lastError = 'เว็บปลายทางตอบกลับข้อผิดพลาด (HTTP ' . $httpCode . ')';
            } else {
                $lastError = 'ไม่สามารถดึงข้อมูลจาก URL ได้';
            }
            return false;
        }

        $lastError = 'ลิงก์มีการเปลี่ยนเส้นทาง (Redirect) หลายชั้นเกินกำหนด';
        return false;
    }

    private function extractFacebookFallbackMetadata(string $html): array {
        $result = ['title' => '', 'description' => '', 'image' => ''];

        // Extract post caption from embedded public JSON if available
        if (preg_match('/"message"\s*:\s*\{[^{}]*"text"\s*:\s*"((?:\\\\.|[^"\\\\])+)"/u', $html, $m)) {
            $decoded = json_decode('"' . $m[1] . '"');
            if (is_string($decoded) && trim($decoded) !== '') {
                $caption = trim($decoded);
                $result['description'] = $caption;
                $firstLine = trim(preg_split('/\r\n|\r|\n/', $caption)[0] ?? '');
                if ($firstLine !== '') {
                    $result['title'] = mb_strlen($firstLine, 'UTF-8') > 120
                        ? mb_substr($firstLine, 0, 120, 'UTF-8') . '...'
                        : $firstLine;
                }
            }
        }

        // Extract high-resolution public image URI from embedded JSON
        if (preg_match('/"image"\s*:\s*\{\s*"uri"\s*:\s*"(https:\\\\\/\\\\\/scontent[^"]+)"/u', $html, $im)) {
            $decodedUri = json_decode('"' . $im[1] . '"');
            if (is_string($decodedUri) && filter_var($decodedUri, FILTER_VALIDATE_URL)) {
                $result['image'] = $decodedUri;
            }
        }

        return $result;
    }

    public function fetchOgData($requestData) {
        $this->requireAdmin();
        error_reporting(0); // Suppress warnings to prevent JSON corruption
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        
        $url = trim((string)($requestData['url'] ?? ''));
        if ($url !== '' && !preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }
        if (!$this->isSafeExternalUrl($url)) {
            echo json_encode(['success' => false, 'message' => 'URL ไม่ถูกต้องหรือไม่อนุญาตการเข้าถึง', 'csrf_token' => $freshToken]);
            return;
        }

        $fetchError = '';
        $respType = null;
        $html = $this->safeCurlFetch($url, 12, 6, $respType, $fetchError);
        if (!$html) {
            // Secondary attempt with standard link-preview User-Agent for public Open Graph tags
            $retryError = '';
            $html = $this->safeCurlFetch($url, 10, 6, $respType, $retryError, [
                'user_agent' => 'facebookexternalhit/1.1 (+http://www.facebook.com/externalhit_uatext.php)',
            ]);
            if (!$html) {
                $reason = $fetchError !== '' ? $fetchError : ($retryError !== '' ? $retryError : 'ไม่สามารถดึงข้อมูลจาก URL ได้');
                echo json_encode([
                    'success' => false,
                    'message' => $reason . ' (หากเป็นโพสต์ Facebook ส่วนตัวหรือถูกจำกัดสิทธิ์ แนะนำคัดลอกข้อความและอัปโหลดรูปภาพด้วยตนเอง)',
                    'csrf_token' => $freshToken,
                ]);
                return;
            }
        }

        libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();

        $ogData = [
            'title' => '',
            'description' => '',
            'image' => ''
        ];

        // Fallback to standard title tag
        $titleTags = $doc->getElementsByTagName('title');
        if ($titleTags->length > 0) {
            $ogData['title'] = trim(html_entity_decode((string)$titleTags->item(0)->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        }

        $metas = $doc->getElementsByTagName('meta');
        $imgUrl = '';
        for ($i = 0; $i < $metas->length; $i++) {
            $meta = $metas->item($i);
            $property = strtolower(trim($meta->getAttribute('property')));
            $name = strtolower(trim($meta->getAttribute('name')));
            $content = trim(html_entity_decode((string)$meta->getAttribute('content'), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
            if ($content === '') continue;

            if ($property === 'og:title' || ($name === 'twitter:title' && $ogData['title'] === '')) {
                $ogData['title'] = $content;
            }
            if ($property === 'og:description' || ($name === 'twitter:description' && $ogData['description'] === '')) {
                $ogData['description'] = $content;
            }
            if ($name === 'description' && $ogData['description'] === '') {
                $ogData['description'] = $content;
            }
            if ($property === 'og:image' && $imgUrl === '') {
                $imgUrl = $content;
            }
            if (($name === 'twitter:image' || $property === 'og:image:secure_url') && $imgUrl === '') {
                $imgUrl = $content;
            }
        }

        // Facebook public HTML fallback for real caption & high-res photo URI
        $hostLower = strtolower((string)(parse_url($url, PHP_URL_HOST) ?? ''));
        if (strpos($hostLower, 'facebook.com') !== false || strpos($hostLower, 'fb.watch') !== false) {
            $fbFallback = $this->extractFacebookFallbackMetadata($html);
            if ($fbFallback['title'] !== '' && ($ogData['title'] === '' || strcasecmp($ogData['title'], 'Facebook') === 0)) {
                $ogData['title'] = $fbFallback['title'];
            }
            if ($fbFallback['description'] !== '') {
                $ogData['description'] = $fbFallback['description'];
            }
            if ($imgUrl === '' && $fbFallback['image'] !== '') {
                $imgUrl = $fbFallback['image'];
            }
            if (strcasecmp($ogData['title'], 'Facebook') === 0 && $ogData['description'] !== '') {
                $parts = preg_split('/[\r\n•·]+|\.\s+/u', $ogData['description']);
                $candidateTitle = trim((string)($parts[0] ?? ''));
                if ($candidateTitle !== '') {
                    $ogData['title'] = mb_strlen($candidateTitle, 'UTF-8') > 100
                        ? mb_substr($candidateTitle, 0, 100, 'UTF-8') . '...'
                        : $candidateTitle;
                }
            }
        }

        // Fallback: If no og:image, grab the first non-icon image from the body
        if (empty($imgUrl)) {
            $imgs = $doc->getElementsByTagName('img');
            foreach ($imgs as $img) {
                $src = trim((string)$img->getAttribute('src'));
                if ($src !== '' && strpos($src, 'data:image') === false && !preg_match('/(favicon|logo|icon|pixel|tracking|spinner)/i', $src)) {
                    $imgUrl = $src;
                    break;
                }
            }
        }

        // Fetch image and convert to base64 to avoid frontend CORS issues
        if (!empty($imgUrl)) {
            $imgUrl = $this->resolveRelativeUrl($imgUrl, $url);
            $ogData['image'] = $imgUrl;

            $imgType = null;
            $imgErr = '';
            if ($this->isSafeExternalUrl($imgUrl)) {
                $parsedOrigin = parse_url($url);
                $originReferer = (!empty($parsedOrigin['scheme']) && !empty($parsedOrigin['host']))
                    ? ($parsedOrigin['scheme'] . '://' . $parsedOrigin['host'] . '/')
                    : '';
                $img_data = $this->safeCurlFetch($imgUrl, 8, 4, $imgType, $imgErr, [
                    'is_image' => true,
                    'referer' => $originReferer,
                ]);
                if ($img_data && strlen($img_data) > 100) {
                    $imgInfo = @getimagesizefromstring($img_data);
                    $mime = is_array($imgInfo) && !empty($imgInfo['mime'])
                        ? $imgInfo['mime']
                        : (strpos((string)$imgType, 'image/') === 0 ? trim(explode(';', (string)$imgType)[0]) : '');
                    if ($mime !== '' && strpos($mime, 'image/') === 0) {
                        $ogData['image'] = 'data:' . $mime . ';base64,' . base64_encode($img_data);
                    }
                }
            }
        }

        if (ob_get_length()) ob_clean(); // Clear any warnings that were accidentally printed
        echo json_encode(['success' => true, 'data' => $ogData, 'csrf_token' => $freshToken]);
    }

    public function fetchWebImages($requestData) {
        $this->requireAdmin();
        error_reporting(0);
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        $url = trim((string)($requestData['url'] ?? ''));
        if ($url !== '' && !preg_match('/^https?:\/\//i', $url)) {
            $url = 'https://' . $url;
        }
        if (!$this->isSafeExternalUrl($url)) {
            echo json_encode(['success' => false, 'message' => 'URL ไม่ถูกต้องหรือไม่อนุญาตการเข้าถึง', 'csrf_token' => $freshToken]);
            return;
        }

        $fetchError = '';
        $respType = null;
        $html = $this->safeCurlFetch($url, 12, 6, $respType, $fetchError);
        if (!$html) {
            echo json_encode(['success' => false, 'message' => ($fetchError !== '' ? $fetchError : 'ไม่สามารถดึงข้อมูลจาก URL ได้'), 'csrf_token' => $freshToken]);
            return;
        }

        libxml_use_internal_errors(true);
        $doc = new DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">' . $html);
        libxml_clear_errors();

        $rawUrls = [];

        // Extract og:image and twitter:image first
        $metas = $doc->getElementsByTagName('meta');
        for ($i = 0; $i < $metas->length; $i++) {
            $meta = $metas->item($i);
            $prop = strtolower($meta->getAttribute('property'));
            $name = strtolower($meta->getAttribute('name'));
            $content = trim($meta->getAttribute('content'));
            if (($prop === 'og:image' || $name === 'twitter:image') && !empty($content)) {
                $rawUrls[] = $content;
            }
        }

        // Extract embedded Facebook scontent image URIs if present
        if (preg_match_all('/"uri"\s*:\s*"(https:\\\\\/\\\\\/scontent[^"]+)"/u', $html, $fbMatches)) {
            foreach (array_slice(array_unique($fbMatches[1]), 0, 12) as $escUri) {
                $decUri = json_decode('"' . $escUri . '"');
                if (is_string($decUri) && filter_var($decUri, FILTER_VALIDATE_URL)) {
                    $rawUrls[] = $decUri;
                }
            }
        }

        // Extract all img tags (src, data-src, data-original, etc.)
        $imgs = $doc->getElementsByTagName('img');
        foreach ($imgs as $img) {
            foreach (['src', 'data-src', 'data-original', 'data-url'] as $attr) {
                $val = trim($img->getAttribute($attr));
                if (!empty($val) && strpos($val, 'data:image') === false) {
                    $rawUrls[] = $val;
                    break;
                }
            }
        }

        // Regex scan for any direct JPG/PNG/WEBP links in the HTML source (e.g. scripts/galleries)
        if (preg_match_all('/(?:https?:\/\/|\/)[^\s"\'<>\\\\]+?\.(?:jpg|jpeg|png|webp)(?:\?[^\s"\'<>\\\\]*)?/i', $html, $matches)) {
            foreach ($matches[0] as $matchUrl) {
                $rawUrls[] = $matchUrl;
            }
        }

        // Remove duplicates & filter out tiny icons/logos
        $rawUrls = array_unique($rawUrls);
        $images = [];
        $count = 0;
        $parsedOrigin = parse_url($url);
        $originReferer = (!empty($parsedOrigin['scheme']) && !empty($parsedOrigin['host']))
            ? ($parsedOrigin['scheme'] . '://' . $parsedOrigin['host'] . '/')
            : '';

        foreach ($rawUrls as $imgUrl) {
            if ($count >= 16) break;
            if (empty($imgUrl)) continue;
            if (preg_match('/(favicon|logo|icon|tracking|pixel|widget|badge|spinner|avatar)/i', $imgUrl)) continue;

            $imgUrl = $this->resolveRelativeUrl($imgUrl, $url);
            if (!$this->isSafeExternalUrl($imgUrl)) {
                continue;
            }

            $imgType = null;
            $imgErr = '';
            $img_data = $this->safeCurlFetch($imgUrl, 6, 3, $imgType, $imgErr, [
                'is_image' => true,
                'referer' => $originReferer,
            ]);

            $info = ($img_data && strlen($img_data) > 100) ? @getimagesizefromstring($img_data) : false;
            if ($info !== false && !empty($info['mime']) && strpos($info['mime'], 'image/') === 0) {
                $images[] = 'data:' . $info['mime'] . ';base64,' . base64_encode($img_data);
                $count++;
            }
        }

        if (ob_get_length()) ob_clean();
        echo json_encode(['success' => true, 'images' => $images, 'count' => count($images), 'csrf_token' => $freshToken]);
        return;
    }

    private function saveNewsImageIfBase64($image) {
        if (!empty($image) && str_starts_with($image, 'data:image/') && preg_match('#^data:image/([a-zA-Z0-9+]+);base64,(.+)$#s', $image, $m)) {
            $ext = strtolower($m[1]);
            if ($ext === 'jpeg') $ext = 'jpg';
            if (!in_array($ext, ['jpg', 'png', 'webp', 'gif'], true)) $ext = 'jpg';
            $newsCacheDir = dirname(__DIR__, 2) . '/uploads/news_cache';
            if (!is_dir($newsCacheDir)) {
                @mkdir($newsCacheDir, 0755, true);
            }
            $filename = 'news_' . time() . '_' . substr(md5($image), 0, 8) . '.' . $ext;
            $savePath = $newsCacheDir . '/' . $filename;
            $bin = base64_decode($m[2], true);
            if ($bin !== false && @getimagesizefromstring($bin) !== false && @file_put_contents($savePath, $bin) !== false) {
                return 'uploads/news_cache/' . $filename;
            }
        }
        return $image;
    }

    public function createNews($requestData) {
        // ACTION: createNews
        $this->requireAdmin();
        $this->ensureNewsSortOrderColumn();
        $title = $requestData['title'] ?? '';
        $category = $requestData['category'] ?? 'ประกาศ';
        $content = $requestData['content'] ?? '';
        $image = $this->saveNewsImageIfBase64($requestData['image'] ?? '');
        $is_featured = isset($requestData['is_featured']) && $requestData['is_featured'] ? 1 : 0;
        
        if ($title && $content) {
            $this->pdo->exec("UPDATE news SET sort_order = sort_order + 1 WHERE sort_order > 0");
            $stmt = $this->pdo->prepare("INSERT INTO news (title, category, content, image, is_featured, sort_order) VALUES (?, ?, ?, ?, ?, 1)");
            $stmt->execute([$title, $category, $content, $image, $is_featured]);
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false, "message" => "Missing required fields"]);
        }
        return;
    }

    public function updateNews($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? '';
        $title = $requestData['title'] ?? '';
        $category = $requestData['category'] ?? 'ประกาศ';
        $content = $requestData['content'] ?? '';
        $image = $this->saveNewsImageIfBase64($requestData['image'] ?? '');
        $is_featured = isset($requestData['is_featured']) && ($requestData['is_featured'] == '1' || $requestData['is_featured'] === true) ? 1 : 0;
        
        if ($id && $title && $content) {
            if ($image) {
                $stmt = $this->pdo->prepare("UPDATE news SET title=?, category=?, content=?, image=?, is_featured=? WHERE id=?");
                $stmt->execute([$title, $category, $content, $image, $is_featured, $id]);
            } else {
                $stmt = $this->pdo->prepare("UPDATE news SET title=?, category=?, content=?, is_featured=? WHERE id=?");
                $stmt->execute([$title, $category, $content, $is_featured, $id]);
            }
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false, "message" => "Missing required fields"]);
        }
        return;
    }

    public function deleteNews($requestData) {
        // ACTION: deleteNews
        $this->requireAdmin();
        $id = $requestData['id'] ?? '';
        if ($id) {
            $stmt = $this->pdo->prepare("DELETE FROM news WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false, "message" => "Missing ID"]);
        }
        return;
    }

    public function moveNews($requestData) {
        $this->requireAdmin();
        $this->ensureNewsSortOrderColumn();
        $id = (int)($requestData['id'] ?? 0);
        $direction = strtolower(trim((string)($requestData['direction'] ?? '')));
        if (!$id || !in_array($direction, ['up', 'down'], true)) {
            echo json_encode(['success' => false, 'message' => 'พารามิเตอร์ไม่ถูกต้อง']);
            return;
        }

        // Fetch all news in current order
        $stmt = $this->pdo->query("SELECT id, sort_order FROM news ORDER BY CASE WHEN sort_order > 0 THEN sort_order ELSE 999999 END ASC, created_at DESC");
        $all = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $currentIndex = -1;
        for ($i = 0; $i < count($all); $i++) {
            if ((int)$all[$i]['id'] === $id) {
                $currentIndex = $i;
                break;
            }
        }

        if ($currentIndex === -1) {
            echo json_encode(['success' => false, 'message' => 'ไม่พบข่าวสารที่ระบุ']);
            return;
        }

        $targetIndex = ($direction === 'up') ? $currentIndex - 1 : $currentIndex + 1;
        if ($targetIndex < 0 || $targetIndex >= count($all)) {
            echo json_encode(['success' => true, 'message' => 'ข่าวสารอยู่ที่ตำแหน่งนี้แล้ว']);
            return;
        }

        // Swap
        $temp = $all[$currentIndex];
        $all[$currentIndex] = $all[$targetIndex];
        $all[$targetIndex] = $temp;

        // Save new sequence in transaction
        $this->pdo->beginTransaction();
        try {
            $u = $this->pdo->prepare("UPDATE news SET sort_order = ? WHERE id = ?");
            for ($i = 0; $i < count($all); $i++) {
                $u->execute([$i + 1, (int)$all[$i]['id']]);
            }
            $this->pdo->commit();
            echo json_encode(['success' => true, 'message' => 'ย้ายตำแหน่งข่าวสารเรียบร้อย']);
        } catch (Exception $e) {
            $this->pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
        return;
    }

    public function reorderNews($requestData) {
        $this->requireAdmin();
        $this->ensureNewsSortOrderColumn();
        $order = $requestData['order'] ?? [];
        if (is_string($order)) {
            $order = json_decode($order, true);
        }
        if (!is_array($order) || empty($order)) {
            echo json_encode(['success' => false, 'message' => 'ไม่มีข้อมูลลำดับข่าวสาร']);
            return;
        }

        $this->pdo->beginTransaction();
        try {
            $u = $this->pdo->prepare("UPDATE news SET sort_order = ? WHERE id = ?");
            $pos = 1;
            foreach ($order as $nid) {
                $nid = (int)$nid;
                if ($nid > 0) {
                    $u->execute([$pos++, $nid]);
                }
            }
            $this->pdo->commit();
            echo json_encode(['success' => true, 'message' => 'บันทึกลำดับข่าวสารเรียบร้อย']);
        } catch (Exception $e) {
            $this->pdo->rollBack();
            echo json_encode(['success' => false, 'message' => 'เกิดข้อผิดพลาด: ' . $e->getMessage()]);
        }
        return;
    }

    private function ensureNewsSortOrderColumn() {
        static $checked = false;
        if ($checked) return;
        $checked = true;
        try {
            $cols = $this->pdo->query("SHOW COLUMNS FROM news LIKE 'sort_order'")->fetchAll();
            if (empty($cols)) {
                $this->pdo->exec("ALTER TABLE news ADD COLUMN sort_order INT DEFAULT 0");
                $news = $this->pdo->query("SELECT id FROM news ORDER BY created_at DESC")->fetchAll(PDO::FETCH_COLUMN);
                $order = 1;
                $stmt = $this->pdo->prepare("UPDATE news SET sort_order = ? WHERE id = ?");
                foreach ($news as $nid) {
                    $stmt->execute([$order++, $nid]);
                }
            }
        } catch (Throwable $e) {}
    }

    public function submitContact($requestData) {
        // ACTION: submitContact
        $student_id = $_SESSION['student_id'] ?? $requestData['student_id'] ?? '';
                $topic = $requestData['topic'] ?? '';
                $message = $requestData['message'] ?? '';
                if ($topic && $message) {
                    $stmt = $this->pdo->prepare("INSERT INTO contacts (student_id, topic, message) VALUES (?, ?, ?)");
                    $stmt->execute([$student_id, $topic, $message]);
                    echo json_encode(["success" => true]);
                } else {
                    echo json_encode(["success" => false, "message" => "Missing required fields"]);
                }
                return;
    }

    public function getContacts($requestData) {
        // ACTION: getContacts
        $this->requireAdmin();
        $stmt = $this->pdo->query("SELECT * FROM contacts ORDER BY created_at DESC");
                echo json_encode(["success" => true, "data" => $stmt->fetchAll()]);
                return;
    }

    public function markContactRead($requestData) {
        // ACTION: markContactRead
        $this->requireAdmin();
        $id = $requestData['id'] ?? '';
                if ($id) {
                    $stmt = $this->pdo->prepare("UPDATE contacts SET status = 'read' WHERE id = ?");
                    $stmt->execute([$id]);
                    echo json_encode(["success" => true]);
                } else {
                    echo json_encode(["success" => false, "message" => "Missing ID"]);
                }
                return;
    }

    public function getSettings($requestData) {
        // ACTION: getSettings
        $this->requireSettingsAccess();
        $stmt = $this->pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
        $row = $stmt->fetch();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
        if ($row) {
            echo json_encode(["success" => true, "data" => json_decode($row['setting_value'], true), "csrf_token" => $freshToken]);
        } else {
            echo json_encode(["success" => false, "message" => "Settings not found", "csrf_token" => $freshToken]);
        }
        return;
    }

    public function getPublicSettings($requestData) {
        $stmt = $this->pdo->query("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
        $row = $stmt->fetch();

        if (!$row) {
            echo json_encode(["success" => false, "message" => "Settings not found"]);
            return;
        }

        $settings = json_decode($row['setting_value'], true);
        if (!is_array($settings)) {
            $settings = [];
        }

        $popupSettings = $settings['popupSettings'] ?? [];
        if (!is_array($popupSettings)) {
            $popupSettings = [];
        }

        $rawImageUrls = [];
        if (!empty($popupSettings['imageUrls']) && is_array($popupSettings['imageUrls'])) {
            foreach ($popupSettings['imageUrls'] as $u) {
                $u = trim((string)$u);
                if ($u !== '') $rawImageUrls[] = $u;
            }
        }
        if (empty($rawImageUrls) && !empty($popupSettings['imageUrl'])) {
            $rawImageUrls[] = trim((string)$popupSettings['imageUrl']);
        }

        echo json_encode([
            "success" => true,
            "data" => [
                "settings" => [
                    "popupSettings" => [
                        "enabled" => !empty($popupSettings['enabled']),
                        "title" => (string)($popupSettings['title'] ?? ''),
                        "messages" => is_array($popupSettings['messages'] ?? null) ? $popupSettings['messages'] : [],
                        "imageUrl" => (string)($rawImageUrls[0] ?? ($popupSettings['imageUrl'] ?? '')),
                        "imageUrls" => $rawImageUrls,
                        "autoLoop" => isset($popupSettings['autoLoop']) ? (bool)$popupSettings['autoLoop'] : true,
                        "slideInterval" => isset($popupSettings['slideInterval']) ? max(1500, (int)$popupSettings['slideInterval']) : 3500,
                        "syncMessageWithSlide" => isset($popupSettings['syncMessageWithSlide']) ? (bool)$popupSettings['syncMessageWithSlide'] : true
                    ],
                    "enable_alumni_module" => isset($settings['enable_alumni_module']) ? (bool)$settings['enable_alumni_module'] : true,
                    "enable_alumni_register" => isset($settings['enable_alumni_register']) ? (bool)$settings['enable_alumni_register'] : true,
                    "enable_jobs_module" => isset($settings['enable_jobs_module']) ? (bool)$settings['enable_jobs_module'] : true,
                    "enable_jobs_post" => isset($settings['enable_jobs_post']) ? (bool)$settings['enable_jobs_post'] : true
                ]
            ]
        ]);
        return;
    }

    private function persistPopupImageIfBase64($rawImg) {
        if (!is_string($rawImg)) return '';
        $rawImg = trim($rawImg);
        if ($rawImg === '') return '';
        if (preg_match('/^data:image\/(jpeg|jpg|png|webp|gif);base64,(.+)$/i', $rawImg, $m)) {
            $imgBin = base64_decode($m[2], true);
            if ($imgBin !== false && strlen($imgBin) > 64 && @getimagesizefromstring($imgBin) !== false) {
                $ext = strtolower($m[1]);
                if ($ext === 'jpeg') $ext = 'jpg';
                $uploadDir = __DIR__ . '/../../uploads/popup';
                if (!is_dir($uploadDir)) {
                    @mkdir($uploadDir, 0755, true);
                }
                $fileName = 'popup_' . time() . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
                $filePath = $uploadDir . '/' . $fileName;
                if (@file_put_contents($filePath, $imgBin) !== false) {
                    return 'uploads/popup/' . $fileName;
                }
            }
        }
        return $rawImg;
    }

    public function saveSettings($requestData) {
        // ACTION: saveSettings
        $this->requireSettingsAccess();
        try {
            $incoming = $requestData['settings'] ?? [];
            if (!is_array($incoming)) {
                echo json_encode(["success" => false, "message" => "รูปแบบข้อมูลการตั้งค่าไม่ถูกต้อง"]);
                return;
            }

            if (isset($incoming['adminUsers'])) {
                unset($incoming['adminUsers']);
            }

            // Handle single & multiple base64 image uploads in popupSettings
            if (isset($incoming['popupSettings']) && is_array($incoming['popupSettings'])) {
                $cleanUrls = [];
                if (isset($incoming['popupSettings']['imageUrls']) && is_array($incoming['popupSettings']['imageUrls'])) {
                    foreach ($incoming['popupSettings']['imageUrls'] as $imgItem) {
                        $savedUrl = $this->persistPopupImageIfBase64($imgItem);
                        if ($savedUrl !== '') {
                            $cleanUrls[] = $savedUrl;
                        }
                    }
                } elseif (!empty($incoming['popupSettings']['imageUrl'])) {
                    $savedUrl = $this->persistPopupImageIfBase64($incoming['popupSettings']['imageUrl']);
                    if ($savedUrl !== '') {
                        $cleanUrls[] = $savedUrl;
                    }
                }
                $incoming['popupSettings']['imageUrls'] = $cleanUrls;
                $incoming['popupSettings']['imageUrl'] = $cleanUrls[0] ?? '';
            }

            // Fetch existing global settings to preserve any other keys
            $stmt = $this->pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'global_settings'");
            $stmt->execute();
            $row = $stmt->fetch();
            $existing = [];
            if ($row && !empty($row['setting_value'])) {
                $decoded = json_decode($row['setting_value'], true);
                if (is_array($decoded)) {
                    $existing = $decoded;
                }
            }

            $merged = array_merge($existing, $incoming);
            $settings_json = json_encode($merged, JSON_UNESCAPED_UNICODE);

            $upsertStmt = $this->pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES ('global_settings', ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)");
            $upsertStmt->execute([$settings_json]);

            if (function_exists('get_system_settings')) {
                get_system_settings(null, null, true);
            }

            $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
            echo json_encode(["success" => true, "data" => $merged, "csrf_token" => $freshToken]);
            return;
        } catch (\Exception $e) {
            echo json_encode(["success" => false, "message" => "เกิดข้อผิดพลาดในการบันทึก: " . $e->getMessage()]);
            return;
        }
    }

    private function ensureUserColumns() {
        try {
            $cols = $this->pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
            if (!in_array('email', $cols)) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN `email` VARCHAR(150) NULL AFTER `username`");
                $this->pdo->exec("CREATE INDEX idx_user_email ON users (`email`)");
            }
            if (!in_array('fullname', $cols)) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN `fullname` VARCHAR(255) NULL AFTER `email`");
            }
            if (!in_array('status', $cols)) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN `status` VARCHAR(20) NOT NULL DEFAULT 'active' AFTER `role`");
            }
            if (!in_array('must_change_password', $cols)) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `permissions`");
            }
            if (!in_array('password_changed_at', $cols)) {
                $this->pdo->exec("ALTER TABLE users ADD COLUMN `password_changed_at` DATETIME NULL AFTER `must_change_password`");
            }
        } catch (\Throwable $t) {}
    }

    public function getAdminUsers($requestData) {
        // ACTION: getAdminUsers / adminGetUsers
        $this->requireSuperAdmin();
        $this->ensureUserColumns();
        $stmt = $this->pdo->query("SELECT id, username, email, fullname, role, status, permissions, must_change_password, password_changed_at, created_at FROM users ORDER BY id ASC");
        $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as &$user) {
            $user['status'] = (!empty($user['status']) && strtolower($user['status']) === 'suspended') ? 'suspended' : 'active';
            if (!empty($user['permissions'])) {
                $decoded = json_decode($user['permissions'], true);
                $user['permissions'] = is_array($decoded) ? $decoded : [];
            } else {
                $user['permissions'] = [];
            }
        }
        echo json_encode(["success" => true, "data" => $users]);
        return;
    }

    public function addAdminUser($requestData) {
        // ACTION: addAdminUser / adminAddUser
        $this->requireSuperAdmin();
        $this->ensureUserColumns();
        $username = trim($requestData['username'] ?? '');
        $email = trim($requestData['email'] ?? '') ?: null;
        $fullname = trim($requestData['fullname'] ?? '') ?: null;
        $password = trim($requestData['password'] ?? '');
        $permissions = $requestData['permissions'] ?? [];
        $mustChange = !empty($requestData['must_change_password']) ? 1 : 0;
        $statusInput = trim($requestData['status'] ?? 'active');
        $status = (strtolower($statusInput) === 'suspended') ? 'suspended' : 'active';

        if (empty($username) || empty($password)) {
            echo json_encode(["success" => false, "message" => "กรุณากรอกชื่อผู้ใช้และรหัสผ่าน"]);
            return;
        }

        // Check duplicate username or non-empty email
        if (!empty($email)) {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ? OR (email IS NOT NULL AND email <> '' AND email = ?)");
            $stmt->execute([$username, $email]);
        } else {
            $stmt = $this->pdo->prepare("SELECT id FROM users WHERE username = ?");
            $stmt->execute([$username]);
        }
        if ($stmt->fetch()) {
            echo json_encode(["success" => false, "message" => "ชื่อผู้ใช้งานหรืออีเมลนี้มีในระบบแล้ว"]);
            return;
        }

        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
        $roleInput = trim($requestData['role'] ?? '');
        $role = ($username === 'D.crru' || $roleInput === 'superadmin') ? 'superadmin' : 'admin';
        $permsJson = json_encode(is_array($permissions) ? $permissions : []);

        $insertStmt = $this->pdo->prepare("INSERT INTO users (username, email, fullname, password, role, status, permissions, must_change_password) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $insertStmt->execute([$username, $email, $fullname, $hashedPassword, $role, $status, $permsJson, $mustChange]);

        echo json_encode(["success" => true, "message" => "เพิ่มบัญชีผู้ดูแลเรียบร้อยแล้ว"]);
        return;
    }

    public function updateAdminUser($requestData) {
        // ACTION: updateAdminUser / adminUpdateUser
        $this->requireSuperAdmin();
        $this->ensureUserColumns();
        $id = (int)($requestData['id'] ?? 0);
        $username = trim($requestData['username'] ?? '');
        $email = trim($requestData['email'] ?? '') ?: null;
        $fullname = trim($requestData['fullname'] ?? '') ?: null;
        $password = trim($requestData['password'] ?? '');
        $permissions = $requestData['permissions'] ?? [];
        $mustChange = !empty($requestData['must_change_password']) ? 1 : 0;
        $statusInput = trim($requestData['status'] ?? 'active');
        $status = (strtolower($statusInput) === 'suspended') ? 'suspended' : 'active';

        if ($id <= 0 || empty($username)) {
            echo json_encode(["success" => false, "message" => "ข้อมูลผู้ใช้ไม่ครบ"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT id, username, role, status FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$existing) {
            echo json_encode(["success" => false, "message" => "ไม่พบผู้ใช้นี้"]);
            return;
        }

        if ($existing['username'] === 'D.crru') {
            if ($username !== 'D.crru') {
                echo json_encode(["success" => false, "message" => "ไม่สามารถเปลี่ยนชื่อ Super Admin หลักได้"]);
                return;
            }
            if ($status === 'suspended') {
                echo json_encode(["success" => false, "message" => "ไม่สามารถระงับการใช้งาน Super Admin หลักของระบบได้"]);
                return;
            }
        }

        if (!empty($email)) {
            $dup = $this->pdo->prepare("SELECT id FROM users WHERE (username = ? OR (email IS NOT NULL AND email <> '' AND email = ?)) AND id <> ?");
            $dup->execute([$username, $email, $id]);
        } else {
            $dup = $this->pdo->prepare("SELECT id FROM users WHERE username = ? AND id <> ?");
            $dup->execute([$username, $id]);
        }
        if ($dup->fetch()) {
            echo json_encode(["success" => false, "message" => "ชื่อผู้ใช้หรืออีเมลนี้มีในระบบแล้ว"]);
            return;
        }

        $roleInput = trim($requestData['role'] ?? '');
        if ($username === 'D.crru') {
            $role = 'superadmin';
        } elseif ($roleInput === 'superadmin' || $roleInput === 'admin') {
            $role = $roleInput;
        } else {
            $role = ($existing['role'] === 'superadmin') ? 'superadmin' : 'admin';
        }
        $permsJson = json_encode(is_array($permissions) ? $permissions : []);

        if ($password !== '') {
            $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
            $updateStmt = $this->pdo->prepare("UPDATE users SET username = ?, email = ?, fullname = ?, password = ?, role = ?, status = ?, permissions = ?, must_change_password = ? WHERE id = ?");
            $updateStmt->execute([$username, $email, $fullname, $hashedPassword, $role, $status, $permsJson, $mustChange, $id]);
        } else {
            $updateStmt = $this->pdo->prepare("UPDATE users SET username = ?, email = ?, fullname = ?, role = ?, status = ?, permissions = ?, must_change_password = ? WHERE id = ?");
            $updateStmt->execute([$username, $email, $fullname, $role, $status, $permsJson, $mustChange, $id]);
        }

        if (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === $existing['username']) {
            $_SESSION['admin_user'] = $username;
            $_SESSION['admin_username'] = $username;
            $_SESSION['admin_email'] = $email ?? '';
            $_SESSION['admin_fullname'] = $fullname ?? $username;
            $_SESSION['admin_role'] = $role;
            $_SESSION['admin_permissions'] = is_array($permissions) ? $permissions : [];
        }

        echo json_encode(["success" => true, "message" => "บันทึกข้อมูลผู้ใช้เรียบร้อยแล้ว"]);
        return;
    }

    public function adminToggleUserStatus($requestData) {
        // ACTION: adminToggleUserStatus / toggleAdminUserStatus
        $this->requireSuperAdmin();
        $this->ensureUserColumns();
        $id = (int)($requestData['id'] ?? 0);
        if ($id <= 0) {
            echo json_encode(["success" => false, "message" => "ไม่พบรหัสผู้ใช้"]);
            return;
        }

        $stmt = $this->pdo->prepare("SELECT id, username, role, status FROM users WHERE id = ?");
        $stmt->execute([$id]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$user) {
            echo json_encode(["success" => false, "message" => "ไม่พบบัญชีผู้ใช้ในระบบ"]);
            return;
        }

        if ($user['username'] === 'D.crru') {
            echo json_encode(["success" => false, "message" => "ไม่สามารถปรับเปลี่ยนสถานะของ Super Admin หลัก (D.crru) ได้"]);
            return;
        }

        if (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === $user['username']) {
            echo json_encode(["success" => false, "message" => "ไม่สามารถระงับสถานะบัญชีที่กำลังใช้งานอยู่ได้"]);
            return;
        }

        $currentStatus = (!empty($user['status']) && strtolower($user['status']) === 'suspended') ? 'suspended' : 'active';
        $newStatus = ($currentStatus === 'active') ? 'suspended' : 'active';

        $up = $this->pdo->prepare("UPDATE users SET status = ? WHERE id = ?");
        $up->execute([$newStatus, $id]);

        $statusText = ($newStatus === 'active') ? 'เปิดใช้งานปกติ (Active)' : 'ระงับการใช้งาน (Suspended)';
        echo json_encode([
            "success" => true,
            "status" => $newStatus,
            "message" => "ปรับสถานะผู้ใช้ \"{$user['username']}\" เป็น {$statusText} เรียบร้อยแล้ว"
        ]);
        return;
    }

    public function deleteAdminUser($requestData) {
        // ACTION: deleteAdminUser / adminDeleteUser
        $this->requireSuperAdmin();
        $this->ensureUserColumns();
        $username = trim($requestData['username'] ?? '');
        $id = $requestData['id'] ?? null;

        if (empty($username) && empty($id)) {
            echo json_encode(["success" => false, "message" => "ระบุผู้ใช้ที่ต้องการลบ"]);
            return;
        }

        if ($username === 'D.crru') {
            echo json_encode(["success" => false, "message" => "ไม่สามารถลบบัญชี Super Admin หลักได้"]);
            return;
        }

        if ($id) {
            $chk = $this->pdo->prepare("SELECT username FROM users WHERE id = ?");
            $chk->execute([$id]);
            $u = $chk->fetch();
            if ($u && $u['username'] === 'D.crru') {
                echo json_encode(["success" => false, "message" => "ไม่สามารถลบบัญชี Super Admin หลักได้"]);
                return;
            }
            if ($u && isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === $u['username']) {
                echo json_encode(["success" => false, "message" => "ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้"]);
                return;
            }
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$id]);
        } else {
            if (isset($_SESSION['admin_user']) && $_SESSION['admin_user'] === $username) {
                echo json_encode(["success" => false, "message" => "ไม่สามารถลบบัญชีที่กำลังใช้งานอยู่ได้"]);
                return;
            }
            $stmt = $this->pdo->prepare("DELETE FROM users WHERE username = ?");
            $stmt->execute([$username]);
        }

        echo json_encode(["success" => true, "message" => "ลบบัญชีผู้ดูแลเรียบร้อยแล้ว"]);
        return;
    }
    public function deleteContact($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? '';
        if ($id) {
            $stmt = $this->pdo->prepare("DELETE FROM contacts WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false, "message" => "ID required"]);
        }
    }

    public function deleteFeedback($requestData) {
        $this->requireAdmin();
        $id = $requestData['id'] ?? '';
        if ($id) {
            $stmt = $this->pdo->prepare("DELETE FROM system_feedback WHERE id = ?");
            $stmt->execute([$id]);
            echo json_encode(["success" => true]);
        } else {
            echo json_encode(["success" => false, "message" => "ID required"]);
        }
    }

    private function formatLineErrorThai(array $result): string {
        $reason = $result['reason'] ?? '';
        if ($reason === 'missing_config') {
            return 'ยังไม่ได้ตั้งค่า LINE Channel Access Token หรือ LINE User ID (สามารถกรอกบันทึกในฟอร์มด้านล่างได้เลย)';
        }
        if ($reason === 'curl_missing') {
            return 'เซิร์ฟเวอร์ยังไม่ได้เปิดใช้งาน PHP cURL extension';
        }
        if ($reason === 'curl_error' || (!empty($result['curl_errno']) && empty($result['http_code']))) {
            return 'เชื่อมต่อเซิร์ฟเวอร์ LINE ไม่สำเร็จ (cURL #' . (int)($result['curl_errno'] ?? 0) . '): ' . ($result['curl_error'] ?? 'Unknown error');
        }
        $code = (int)($result['http_code'] ?? 0);
        $apiMsg = (string)($result['api_message'] ?? '');
        $httpMap = [
            401 => 'LINE Channel Access Token ไม่ถูกต้องหรือถูกยกเลิก/หมดอายุแล้ว (HTTP 401)',
            400 => 'รูปแบบคำขอหรือ LINE User ID ไม่ถูกต้อง (HTTP 400)',
            403 => 'ไม่มีสิทธิ์ส่งข้อความด้วย Token นี้ (HTTP 403)',
            429 => 'เกินโควต้าส่งข้อความรายเดือนของ LINE Messaging API (HTTP 429)',
        ];
        if (isset($httpMap[$code])) {
            return $httpMap[$code] . ($apiMsg !== '' ? ': ' . $apiMsg : '');
        }
        if ($code > 0) {
            return 'LINE API ตอบกลับผิดพลาด (HTTP ' . $code . ')' . ($apiMsg !== '' ? ': ' . $apiMsg : '');
        }
        return 'ไม่สามารถเชื่อมต่อ LINE API ได้';
    }

    private function loadLineNotifyHelperOrFail(): string {
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
        $notifyFile = __DIR__ . '/../../config/line_notify.php';
        if (!file_exists($notifyFile)) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่พบไฟล์ config/line_notify.php",
                "csrf_token" => $freshToken,
            ]);
            exit;
        }
        require_once $notifyFile;
        return $freshToken;
    }

    public function getLineNotifyStatus($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadLineNotifyHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, $this->getUnlockSessionKey('line'), $freshToken)) {
            return;
        }
        $status = function_exists('getLineNotifyConfigStatus') ? getLineNotifyConfigStatus($this->pdo) : [];
        echo json_encode([
            "success" => true,
            "data" => $status,
            "csrf_token" => $freshToken,
        ]);
    }

    public function saveLineConfig($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadLineNotifyHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, $this->getUnlockSessionKey('line'), $freshToken)) {
            return;
        }

        if (!function_exists('saveLineNotifyCredentials') || !function_exists('resolveLineNotifyCredentials')) {
            echo json_encode([
                "success" => false,
                "message" => "ไฟล์ config/line_notify.php ยังเป็นเวอร์ชันเก่า กรุณาอัปเดตไฟล์ล่าสุด",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $existing = resolveLineNotifyCredentials($this->pdo);
        $rawToken = trim((string)($requestData['line_token'] ?? ''));
        $rawUserId = trim((string)($requestData['line_user_id'] ?? ''));

        $tokenToSave = ($rawToken !== '') ? $rawToken : (string)$existing['token'];
        $userIdToSave = ($rawUserId !== '') ? $rawUserId : (string)$existing['user_id'];

        if ($tokenToSave === '' || $userIdToSave === '') {
            echo json_encode([
                "success" => false,
                "message" => "กรุณากรอกทั้ง LINE Channel Access Token และ LINE User ID ให้ครบถ้วน",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        // Verify token directly against LINE API before persisting
        $verify = verifyLineBotCredentials($tokenToSave, $userIdToSave);
        if (empty($verify['ok'])) {
            echo json_encode([
                "success" => false,
                "message" => "ตรวจสอบ Token กับ LINE ไม่ผ่าน — " . $this->formatLineErrorThai($verify),
                "data" => ["verify" => $verify],
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $saveRes = saveLineNotifyCredentials($tokenToSave, $userIdToSave, $this->pdo);
        if (empty($saveRes['ok'])) {
            echo json_encode([
                "success" => false,
                "message" => $saveRes['message'] ?? "ไม่สามารถบันทึกการตั้งค่า LINE ได้",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $botLabel = trim(($verify['bot_name'] ?? '') . (!empty($verify['basic_id']) ? ' (' . $verify['basic_id'] . ')' : ''));
        $msg = 'บันทึกการตั้งค่า LINE เรียบร้อยแล้ว' . ($botLabel !== '' ? ' • บอท: ' . $botLabel : '');
        if ($verify['profile_ok'] === false) {
            $msg .= ' (คำเตือน: บอทยังไม่พบผู้รับรายนี้ในรายชื่อเพื่อน กรุณากด Add Friend บอทก่อนทดสอบส่ง)';
        }

        $testResult = null;
        if (!empty($requestData['test_after_save'])) {
            $adminUser = $_SESSION['admin_user'] ?? 'admin';
            $host = $_SERVER['HTTP_HOST'] ?? 'server';
            $testResult = sendLineAlertDetailed(
                "\n🔔 บันทึกและทดสอบแจ้งเตือน LINE สำเร็จ (DIGIT.CRRU)\n👤 ผู้บันทึก: {$adminUser}\n🌐 เซิร์ฟเวอร์: {$host}\n⏰ เวลา: " . date('Y-m-d H:i:s'),
                'admin_settings_test',
                $this->pdo
            );
            if (!empty($testResult['ok'])) {
                $msg .= ' • ส่งข้อความทดสอบสำเร็จ!';
            } else {
                $msg .= ' • บันทึกค่าแล้ว แต่ทดสอบส่งไม่สำเร็จ: ' . $this->formatLineErrorThai($testResult);
            }
        }

        echo json_encode([
            "success" => ($testResult === null) ? true : !empty($testResult['ok']),
            "message" => $msg,
            "data" => [
                "env_written" => !empty($saveRes['env_written']),
                "db_saved" => !empty($saveRes['db_saved']),
                "bot_name" => $verify['bot_name'] ?? '',
                "basic_id" => $verify['basic_id'] ?? '',
                "profile_ok" => $verify['profile_ok'],
                "test_result" => $testResult,
                "diagnostics" => getLineNotifyConfigStatus($this->pdo),
            ],
            "csrf_token" => $freshToken,
        ]);
    }

    public function testLineNotify($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadLineNotifyHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, $this->getUnlockSessionKey('line'), $freshToken)) {
            return;
        }

        if (!function_exists('sendLineAlertDetailed')) {
            echo json_encode([
                "success" => false,
                "message" => "ไฟล์ config/line_notify.php ยังเป็นเวอร์ชันเก่า กรุณาอัปเดตไฟล์ล่าสุด",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $adminUser = $_SESSION['admin_user'] ?? 'admin';
        $host = $_SERVER['HTTP_HOST'] ?? 'server';
        $now = date('Y-m-d H:i:s');
        $testMsg = "\n🔔 ทดสอบการแจ้งเตือน LINE (DIGIT.CRRU)\n👤 ผู้ทดสอบ: {$adminUser}\n🌐 เซิร์ฟเวอร์: {$host}\n⏰ เวลา: {$now}";
        $result = sendLineAlertDetailed($testMsg, 'admin_settings_test', $this->pdo);

        $thaiMessage = !empty($result['ok'])
            ? 'ส่งข้อความทดสอบ LINE สำเร็จแล้ว! กรุณาตรวจสอบแอป LINE'
            : $this->formatLineErrorThai($result);

        echo json_encode([
            "success" => !empty($result['ok']),
            "message" => $thaiMessage,
            "data" => $result,
            "csrf_token" => $freshToken,
        ]);
    }

    private function loadMailHelperOrFail(): string {
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : '';
        $mailFile = __DIR__ . '/../../includes/mail_helper.php';
        if (!is_file($mailFile)) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่พบไฟล์ includes/mail_helper.php",
                "csrf_token" => $freshToken,
            ]);
            exit;
        }
        require_once $mailFile;
        return $freshToken;
    }

    private function formatSmtpErrorThai(string $err): string {
        if (stripos($err, 'authenticate') !== false || stripos($err, '535') !== false || stripos($err, 'Username and Password not accepted') !== false) {
            return 'ยืนยันตัวตนกับเซิร์ฟเวอร์อีเมลไม่ผ่าน (App Password / รหัสผ่าน SMTP ไม่ถูกต้อง หรือถูกยกเลิกแล้ว) — กรุณาสร้าง Gmail App Password 16 หลักใหม่ใน Google Account แล้วกรอกบันทึกด้านล่าง';
        }
        if (stripos($err, 'certificate') !== false || stripos($err, 'ssl') !== false || stripos($err, 'tls') !== false) {
            return 'การเชื่อมต่อ TLS/SSL มีปัญหา (' . mb_substr($err, 0, 160, 'UTF-8') . ')';
        }
        if (stripos($err, 'connect') !== false || stripos($err, 'timed out') !== false) {
            return 'ไม่สามารถเชื่อมต่อเซิร์ฟเวอร์ SMTP ได้ (พอร์ต 587/465 อาจถูกไฟร์วอลล์โฮสต์บล็อก): ' . mb_substr($err, 0, 160, 'UTF-8');
        }
        return 'ส่งอีเมลไม่สำเร็จ: ' . mb_substr($err, 0, 180, 'UTF-8');
    }

    public function getMailConfigStatus($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadMailHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, $this->getUnlockSessionKey('mail'), $freshToken)) {
            return;
        }
        $status = function_exists('digit_get_mail_config_status') ? digit_get_mail_config_status($this->pdo) : [];
        echo json_encode([
            "success" => true,
            "data" => $status,
            "csrf_token" => $freshToken,
        ]);
    }

    public function saveMailConfig($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadMailHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, $this->getUnlockSessionKey('mail'), $freshToken)) {
            return;
        }

        $host = trim((string)($requestData['mail_host'] ?? ''));
        $port = (int)($requestData['mail_port'] ?? 0);
        $user = trim((string)($requestData['mail_user'] ?? ''));
        $pass = (string)($requestData['mail_pass'] ?? '');

        $saveRes = digit_save_mail_credentials([
            'host' => $host,
            'port' => $port > 0 ? $port : 587,
            'user' => $user,
            'pass' => $pass,
        ], $this->pdo);

        if (empty($saveRes['ok'])) {
            echo json_encode([
                "success" => false,
                "message" => $saveRes['message'] ?? 'ไม่สามารถบันทึกการตั้งค่าอีเมลได้',
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $msg = 'บันทึกการตั้งค่า SMTP เรียบร้อยแล้ว';
        $testOk = true;
        $testErr = '';

        if (!empty($requestData['test_after_save'])) {
            $testTo = trim((string)($requestData['test_recipient'] ?? ''));
            if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
                $cred = digit_resolve_mail_credentials($this->pdo);
                $testTo = $cred['user'];
            }
            $sendRes = $this->runDiagnosticTestEmail($testTo);
            $testOk = $sendRes['ok'];
            $testErr = $sendRes['error'];
            if ($testOk) {
                $msg .= " • ทดสอบส่งไปยัง {$testTo} สำเร็จ! (พอร์ต {$sendRes['port']})";
            } else {
                $msg .= ' • บันทึกค่าแล้ว แต่ทดสอบส่งไม่สำเร็จ: ' . $this->formatSmtpErrorThai($testErr);
            }
        }

        echo json_encode([
            "success" => $testOk,
            "message" => $msg,
            "data" => [
                "env_written" => !empty($saveRes['env_written']),
                "db_saved" => !empty($saveRes['db_saved']),
                "diagnostics" => digit_get_mail_config_status($this->pdo),
                "raw_error" => $testErr,
            ],
            "csrf_token" => $freshToken,
        ]);
    }

    public function testMailSend($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadMailHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, $this->getUnlockSessionKey('mail'), $freshToken)) {
            return;
        }

        $testTo = trim((string)($requestData['test_recipient'] ?? ''));
        if ($testTo === '') {
            $cred = digit_resolve_mail_credentials($this->pdo);
            $testTo = $cred['user'];
        }
        if (!filter_var($testTo, FILTER_VALIDATE_EMAIL)) {
            echo json_encode([
                "success" => false,
                "message" => "กรุณาระบุอีเมลผู้รับทดสอบให้ถูกต้อง (เช่น yourname@gmail.com หรือ @crru.ac.th)",
                "csrf_token" => $freshToken,
            ]);
            return;
        }

        $sendRes = $this->runDiagnosticTestEmail($testTo);
        $diag = digit_get_mail_config_status($this->pdo);

        echo json_encode([
            "success" => $sendRes['ok'],
            "message" => $sendRes['ok']
                ? "ส่งอีเมลทดสอบไปยัง {$testTo} สำเร็จแล้ว! (ผ่านพอร์ต {$sendRes['port']})"
                : $this->formatSmtpErrorThai($sendRes['error']),
            "data" => [
                "diagnostics" => $diag,
                "port" => $sendRes['port'],
                "raw_error" => $sendRes['error'],
            ],
            "csrf_token" => $freshToken,
        ]);
    }

    private function runDiagnosticTestEmail(string $toEmail): array {
        $adminUser = $_SESSION['admin_user'] ?? 'admin';
        $host = $_SERVER['HTTP_HOST'] ?? 'server';
        $now = date('d/m/Y H:i:s');
        try {
            $sentMailer = digit_send_smtp_mail('Admin DIGIT.CRRU', function ($mail) use ($toEmail, $adminUser, $host, $now) {
                $mail->addAddress($toEmail);
                $mail->Subject = 'ทดสอบส่งอีเมลระบบกิจกรรม DIGIT.CRRU (' . date('H:i:s') . ')';
                $mail->isHTML(true);
                $mail->Body = "<div style='font-family:sans-serif;padding:20px;border:1px solid #e2e8f0;border-radius:12px;'><h3 style='color:#f15927;margin-top:0;'>ทดสอบส่งอีเมลสำเร็จ</h3><p>ระบบส่งอีเมลของ DIGIT.CRRU พร้อมใช้งาน</p><p><b>ผู้ทดสอบ:</b> " . htmlspecialchars((string)$adminUser) . "<br><b>เซิร์ฟเวอร์:</b> " . htmlspecialchars((string)$host) . "<br><b>เวลา:</b> {$now}</p></div>";
                $mail->AltBody = "ทดสอบส่งอีเมลระบบ DIGIT.CRRU สำเร็จ\nผู้ทดสอบ: {$adminUser}\nเซิร์ฟเวอร์: {$host}\nเวลา: {$now}";
            }, 6, ['pdo' => $this->pdo, 'capture_debug' => true]);
            return ['ok' => true, 'port' => (int)$sentMailer->Port, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'port' => 0, 'error' => $e->getMessage()];
        }
    }

    private function loadTranscriptNumberHelperOrFail(): string {
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        $helperPath = dirname(__DIR__, 2) . '/includes/transcript_number_helper.php';
        if (!file_exists($helperPath)) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่พบไฟล์ includes/transcript_number_helper.php",
                "csrf_token" => $freshToken,
            ]);
            exit;
        }
        require_once $helperPath;
        return $freshToken;
    }

    public function getTranscriptNumberRegister($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadTranscriptNumberHelperOrFail();
        try {
            $data = transcript_number_list_register($this->pdo, [
                'buddhist_year' => isset($requestData['buddhist_year']) ? (int)$requestData['buddhist_year'] : ((int)date('Y') + 543),
                'search' => (string)($requestData['search'] ?? ''),
                'limit' => isset($requestData['limit']) ? (int)$requestData['limit'] : 50,
            ]);
            echo json_encode([
                "success" => true,
                "data" => $data,
                "csrf_token" => $freshToken,
            ]);
        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถโหลดทะเบียนคุมเลขหนังสือได้: " . $e->getMessage(),
                "csrf_token" => $freshToken,
            ]);
        }
    }

    public function saveTranscriptNumberConfig($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadTranscriptNumberHelperOrFail();
        try {
            $res = transcript_number_save_config($this->pdo, is_array($requestData) ? $requestData : []);
            echo json_encode([
                "success" => !empty($res['ok']),
                "message" => $res['message'] ?? (!empty($res['ok']) ? 'บันทึกเรียบร้อย' : 'บันทึกไม่สำเร็จ'),
                "data" => [
                    "config" => $res['config'] ?? transcript_number_get_config($this->pdo),
                ],
                "csrf_token" => $freshToken,
            ]);
        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถบันทึกการตั้งค่าเลขหนังสือได้: " . $e->getMessage(),
                "csrf_token" => $freshToken,
            ]);
        }
    }

    public function deleteTranscriptNumberRecord($requestData) {
        $this->requireSettingsAccess();
        $freshToken = $this->loadTranscriptNumberHelperOrFail();
        if (!$this->verifySensitivePasscodeOrFail($requestData, '', $freshToken)) {
            return;
        }
        $recordId = isset($requestData['id']) ? (int)$requestData['id'] : 0;
        if ($recordId <= 0) {
            echo json_encode([
                "success" => false,
                "message" => "รหัสรายการไม่ถูกต้อง",
                "csrf_token" => $freshToken,
            ]);
            return;
        }
        try {
            $res = transcript_number_delete_record($this->pdo, $recordId);
            echo json_encode([
                "success" => !empty($res['ok']),
                "message" => $res['message'] ?? (!empty($res['ok']) ? 'ลบรายการสำเร็จ' : 'ลบรายการไม่สำเร็จ'),
                "data" => $res,
                "csrf_token" => $freshToken,
            ]);
        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถลบรายการเลขหนังสือได้: " . $e->getMessage(),
                "csrf_token" => $freshToken,
            ]);
        }
    }

    // =========================================================================
    // DEVELOPER ADMIN USAGE HISTORY (ONLY D.crru + PIN-PROTECTED: 9999)
    // =========================================================================
    private function loadAdminUsageLogHelper() {
        require_once __DIR__ . '/../../includes/admin_usage_log.php';
        admin_usage_log_ensure_table($this->pdo);
    }

    private function requireRootDeveloper() {
        $this->requireAdmin();
        require_once __DIR__ . '/../../includes/admin_usage_log.php';
        if (!admin_usage_log_is_root_developer()) {
            http_response_code(403);
            echo json_encode([
                "success" => false,
                "message" => "Forbidden: สงวนสิทธิ์เฉพาะบัญชีผู้พัฒนาระบบ (D.crru) เท่านั้น",
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }

    public function unlockAdminUsageLogs($requestData) {
        $this->requireRootDeveloper();
        $this->loadAdminUsageLogHelper();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');

        $pin = trim((string)($requestData['access_code'] ?? $requestData['security_pin'] ?? $requestData['pin'] ?? ''));
        $res = admin_usage_log_verify_pin($pin);
        if (!$res['ok']) {
            http_response_code(!empty($res['locked']) ? 429 : 403);
            echo json_encode([
                "success" => false,
                "unlocked" => false,
                "locked" => !empty($res['locked']),
                "message" => $res['message'],
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        echo json_encode([
            "success" => true,
            "unlocked" => true,
            "message" => $res['message'],
            "csrf_token" => $freshToken,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function lockAdminUsageLogs($requestData) {
        $this->requireRootDeveloper();
        $this->loadAdminUsageLogHelper();
        admin_usage_log_lock();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');
        echo json_encode([
            "success" => true,
            "unlocked" => false,
            "message" => "ล็อกหน้าประวัติการใช้งานเรียบร้อยแล้ว",
            "csrf_token" => $freshToken,
        ], JSON_UNESCAPED_UNICODE);
    }

    public function getAdminUsageLogs($requestData) {
        $this->requireRootDeveloper();
        $this->loadAdminUsageLogHelper();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');

        if (!admin_usage_log_is_unlocked()) {
            http_response_code(403);
            echo json_encode([
                "success" => false,
                "unlocked" => false,
                "require_pin" => true,
                "message" => "กรุณากรอกรหัสการเข้าถึงสำหรับผู้พัฒนาระบบก่อนดูประวัติการใช้งาน",
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $username   = trim((string)($requestData['username'] ?? ''));
            $eventType  = trim((string)($requestData['event_type'] ?? ''));
            $search     = trim((string)($requestData['search'] ?? ''));
            $dateFrom   = trim((string)($requestData['date_from'] ?? ''));
            $dateTo     = trim((string)($requestData['date_to'] ?? ''));
            $page       = max(1, (int)($requestData['page'] ?? 1));
            $limit      = max(10, min(200, (int)($requestData['limit'] ?? 50)));
            $offset     = ($page - 1) * $limit;

            $where = [];
            $params = [];

            if ($username !== '') {
                $where[] = "username = ?";
                $params[] = $username;
            }
            if ($eventType !== '' && in_array($eventType, ['login', 'logout', 'page_view', 'api_action', 'form_submit'], true)) {
                $where[] = "event_type = ?";
                $params[] = $eventType;
            }
            if ($search !== '') {
                $where[] = "(username LIKE ? OR fullname LIKE ? OR module LIKE ? OR action_label LIKE ? OR request_path LIKE ? OR details LIKE ? OR ip_address LIKE ?)";
                $like = '%' . $search . '%';
                for ($i = 0; $i < 7; $i++) {
                    $params[] = $like;
                }
            }
            if ($dateFrom !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom)) {
                $where[] = "created_at >= ?";
                $params[] = $dateFrom . ' 00:00:00';
            }
            if ($dateTo !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)) {
                $where[] = "created_at <= ?";
                $params[] = $dateTo . ' 23:59:59';
            }

            $whereSql = !empty($where) ? ('WHERE ' . implode(' AND ', $where)) : '';

            $countStmt = $this->pdo->prepare("SELECT COUNT(*) FROM admin_usage_logs {$whereSql}");
            $countStmt->execute($params);
            $total = (int)$countStmt->fetchColumn();

            $sql = "
                SELECT id, admin_id, username, fullname, role, event_type, module, action_label, method, request_path, details, ip_address, user_agent, created_at
                FROM admin_usage_logs
                {$whereSql}
                ORDER BY id DESC
                LIMIT {$limit} OFFSET {$offset}
            ";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            $logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Global summary + per-user breakdown (Thailand date boundary)
            $todayStart = date('Y-m-d') . ' 00:00:00';
            $sumStmt = $this->pdo->prepare("
                SELECT
                    COUNT(*) AS total_all,
                    SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS today_count,
                    COUNT(DISTINCT username) AS active_users_count,
                    MAX(created_at) AS latest_at
                FROM admin_usage_logs
            ");
            $sumStmt->execute([$todayStart]);
            $sumRow = $sumStmt->fetch(PDO::FETCH_ASSOC) ?: [];

            $byUserStmt = $this->pdo->prepare("
                SELECT
                    username,
                    MAX(fullname) AS fullname,
                    MAX(role) AS role,
                    COUNT(*) AS total_count,
                    SUM(CASE WHEN created_at >= ? THEN 1 ELSE 0 END) AS today_count,
                    MAX(created_at) AS last_active
                FROM admin_usage_logs
                GROUP BY username
                ORDER BY last_active DESC, username ASC
            ");
            $byUserStmt->execute([$todayStart]);
            $byUser = $byUserStmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode([
                "success" => true,
                "unlocked" => true,
                "logs" => $logs,
                "total" => $total,
                "page" => $page,
                "limit" => $limit,
                "total_pages" => max(1, (int)ceil($total / $limit)),
                "summary" => [
                    "total_all" => (int)($sumRow['total_all'] ?? 0),
                    "today_count" => (int)($sumRow['today_count'] ?? 0),
                    "active_users_count" => (int)($sumRow['active_users_count'] ?? 0),
                    "latest_at" => $sumRow['latest_at'] ?? null,
                ],
                "by_user" => $byUser,
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถดึงประวัติการใช้งานได้: " . $e->getMessage(),
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    public function deleteAdminUsageLog($requestData) {
        $this->requireRootDeveloper();
        $this->loadAdminUsageLogHelper();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');

        if (!admin_usage_log_is_unlocked()) {
            http_response_code(403);
            echo json_encode([
                "success" => false,
                "require_pin" => true,
                "message" => "กรุณายืนยันรหัสการเข้าถึง (ผู้พัฒนา) ก่อนลบประวัติการใช้งาน",
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $ids = [];
        if (!empty($requestData['ids']) && is_array($requestData['ids'])) {
            foreach ($requestData['ids'] as $rawId) {
                $iv = (int)$rawId;
                if ($iv > 0) $ids[] = $iv;
            }
        } elseif (!empty($requestData['id'])) {
            $iv = (int)$requestData['id'];
            if ($iv > 0) $ids[] = $iv;
        }
        $ids = array_values(array_unique($ids));

        if (empty($ids)) {
            echo json_encode([
                "success" => false,
                "message" => "กรุณาเลือกรายการประวัติที่ต้องการลบ",
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        try {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            $stmt = $this->pdo->prepare("DELETE FROM admin_usage_logs WHERE id IN ({$placeholders})");
            $stmt->execute($ids);
            $deleted = $stmt->rowCount();

            echo json_encode([
                "success" => true,
                "deleted" => $deleted,
                "message" => "ลบประวัติการใช้งานเรียบร้อยแล้ว ({$deleted} รายการ)",
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถลบประวัติการใช้งานได้: " . $e->getMessage(),
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
        }
    }

    public function clearAdminUsageLogs($requestData) {
        $this->requireRootDeveloper();
        $this->loadAdminUsageLogHelper();
        $freshToken = function_exists('generate_csrf_token') ? generate_csrf_token() : ($_SESSION['csrf_token'] ?? '');

        if (!admin_usage_log_is_unlocked()) {
            http_response_code(403);
            echo json_encode([
                "success" => false,
                "require_pin" => true,
                "message" => "กรุณายืนยันรหัสการเข้าถึง (ผู้พัฒนา) ก่อนล้างประวัติการใช้งาน",
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
            return;
        }

        $username = trim((string)($requestData['username'] ?? ''));

        try {
            if ($username !== '') {
                $stmt = $this->pdo->prepare("DELETE FROM admin_usage_logs WHERE username = ?");
                $stmt->execute([$username]);
                $deleted = $stmt->rowCount();
                $msg = "ลบประวัติการใช้งานทั้งหมดของไอดี \"{$username}\" เรียบร้อยแล้ว ({$deleted} รายการ)";
            } else {
                $deleted = (int)$this->pdo->exec("DELETE FROM admin_usage_logs");
                $msg = "ล้างประวัติการใช้งานทั้งหมดเรียบร้อยแล้ว ({$deleted} รายการ)";
            }

            echo json_encode([
                "success" => true,
                "deleted" => $deleted,
                "message" => $msg,
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
        } catch (\Throwable $e) {
            echo json_encode([
                "success" => false,
                "message" => "ไม่สามารถล้างประวัติการใช้งานได้: " . $e->getMessage(),
                "csrf_token" => $freshToken,
            ], JSON_UNESCAPED_UNICODE);
        }
    }
}


